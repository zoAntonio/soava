<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// La table devis est découpée ; les états deviennent une table référencée par identifiant.
return new class extends Migration
{
    private const STATUTS = [
        // code => [nom, ordre] ; « demande » ne concerne que les anciennes lignes.
        'demande' => ['Ancienne demande', 0],
        'en_attente_paiement' => ['En attente de paiement', 1],
        'paye' => ['Payé, ramassage à venir', 2],
        'ramasse' => ['Ramassé', 3],
        'en_transit' => ['En transit', 4],
        'arrive' => ['Arrivé à Madagascar', 5],
        'annule' => ['Annulé', 9],
    ];

    private const ANCIENNES = [
        'statut', 'dest_nom', 'dest_telephone', 'dest_rue', 'dest_ville', 'dest_code', 'pays',
        'exp_rue', 'exp_ville', 'exp_province', 'exp_code_postal',
        'poids', 'longueur', 'largeur', 'hauteur', 'poids_volumetrique', 'poids_facture', 'prix_kg', 'total',
        'articles', 'photos',
    ];

    public function up(): void
    {
        Schema::create('statuts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('nom', 60);
            $t->unsignedTinyInteger('ordre');
        });
        foreach (self::STATUTS as $code => [$nom, $ordre]) {
            DB::table('statuts')->insert(compact('code', 'nom', 'ordre'));
        }

        // Une table liée à la commande ; `$unique` pour les relations une-à-une.
        $liee = function (string $nom, bool $unique, Closure $colonnes) {
            Schema::create($nom, function (Blueprint $t) use ($unique, $colonnes) {
                $t->id();
                $cle = $t->foreignId('devis_id')->constrained('devis')->cascadeOnDelete();
                if ($unique) {
                    $cle->unique();
                }
                $colonnes($t);
            });
        };

        $liee('ramassages', true, function (Blueprint $t) {
            $t->string('rue', 200);
            $t->string('ville', 100);
            $t->string('province', 2);
            $t->string('code_postal', 7);
        });
        $liee('destinataires', true, function (Blueprint $t) {
            $t->string('nom', 120);
            $t->string('telephone', 40);
            $t->string('rue', 200);
            $t->string('ville', 100);
            $t->string('code', 40);
            $t->char('pays', 2);
        });
        $liee('colis', true, function (Blueprint $t) {
            $t->decimal('poids', 8, 2);
            $t->unsignedSmallInteger('longueur');
            $t->unsignedSmallInteger('largeur');
            $t->unsignedSmallInteger('hauteur');
            $t->decimal('poids_volumetrique', 10, 3);
            $t->decimal('poids_facture', 10, 3);
            $t->decimal('prix_kg', 8, 2)->nullable();
            $t->unsignedBigInteger('total');
        });
        $liee('articles', false, function (Blueprint $t) {
            $t->string('description', 200);
            $t->unsignedSmallInteger('quantite');
            $t->decimal('valeur', 12, 2);
        });
        $liee('photos', false, fn (Blueprint $t) => $t->string('chemin'));
        $liee('modifications', false, function (Blueprint $t) {
            $t->string('champ', 60);
            $t->text('ancienne')->nullable();
            $t->text('nouvelle')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at');
        });

        Schema::table('devis', fn (Blueprint $t) => $t->foreignId('statut_id')->nullable()->constrained('statuts'));
        Schema::table('evenements', function (Blueprint $t) {
            $t->foreignId('statut_id')->nullable()->constrained('statuts');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });

        $this->copier();

        Schema::table('evenements', fn (Blueprint $t) => $t->dropColumn('statut'));
        Schema::table('devis', fn (Blueprint $t) => $t->dropIndex(['statut']));
        Schema::table('devis', fn (Blueprint $t) => $t->dropColumn(self::ANCIENNES));
    }

    private function copier(): void
    {
        $ids = DB::table('statuts')->pluck('id', 'code');
        $prendre = fn (object $l, array $colonnes) => array_map(fn ($c) => $l->$c, $colonnes);

        foreach (DB::table('devis')->lazyById() as $d) {
            $cle = ['devis_id' => $d->id];
            DB::table('devis')->where('id', $d->id)->update(['statut_id' => $ids[$d->statut] ?? $ids['demande']]);

            if ($d->exp_rue !== null) {
                DB::table('ramassages')->insert($cle + $prendre($d, ['rue' => 'exp_rue', 'ville' => 'exp_ville', 'province' => 'exp_province', 'code_postal' => 'exp_code_postal']));
            }
            DB::table('destinataires')->insert($cle + $prendre($d, ['nom' => 'dest_nom', 'telephone' => 'dest_telephone', 'rue' => 'dest_rue', 'ville' => 'dest_ville', 'code' => 'dest_code', 'pays' => 'pays']));
            $mesures = ['poids', 'longueur', 'largeur', 'hauteur', 'poids_volumetrique', 'poids_facture', 'prix_kg', 'total'];
            DB::table('colis')->insert($cle + $prendre($d, array_combine($mesures, $mesures)));
            foreach (json_decode($d->articles ?? '[]', true) as $a) {
                DB::table('articles')->insert($cle + ['description' => $a['description'], 'quantite' => $a['quantite'], 'valeur' => $a['valeur']]);
            }
            foreach (json_decode($d->photos ?? '[]', true) as $chemin) {
                DB::table('photos')->insert($cle + ['chemin' => $chemin]);
            }
        }
        foreach (DB::table('evenements')->lazyById() as $e) {
            DB::table('evenements')->where('id', $e->id)->update(['statut_id' => $ids[$e->statut] ?? $ids['demande']]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Pas de retour automatique : restaurez la sauvegarde de la base.');
    }
};
