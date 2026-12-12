<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Nouveau scénario : les photos viennent après le paiement ; le ramassage reçoit une date saisie dans l'admin.
return new class extends Migration
{
    private const ORDRES = [
        'en_attente_paiement' => 1, 'paye' => 2, 'photos_recues' => 3, 'ramassage_planifie' => 4,
        'ramasse' => 5, 'en_transit' => 6, 'arrive' => 7,
    ];

    public function up(): void
    {
        foreach (['photos_recues' => 'Photos reçues, à saisir dans DHL', 'ramassage_planifie' => 'Ramassage planifié'] as $code => $nom) {
            DB::table('statuts')->insert(['code' => $code, 'nom' => $nom, 'ordre' => 0]);
        }
        DB::table('statuts')->where('code', 'paye')->update(['nom' => 'Payé, photos à recevoir']);
        foreach (self::ORDRES as $code => $ordre) {
            DB::table('statuts')->where('code', $code)->update(['ordre' => $ordre]);
        }

        Schema::table('ramassages', function (Blueprint $t) {
            $t->string('appartement', 40)->nullable();
            $t->string('acces', 300)->nullable(); // code, sonnette, notes utiles au ramassage
        });
        Schema::table('devis', function (Blueprint $t) {
            $t->string('packing_slip')->nullable(); // chemin sur le disque privé
            $t->date('date_ramassage')->nullable();
        });

        // Anciennes commandes payées qui ont déjà leurs photos : elles passent à l'étape suivante.
        $ids = DB::table('statuts')->pluck('id', 'code');
        DB::table('devis')->where('statut_id', $ids['paye'])->whereExists(fn ($q) => $q->selectRaw(1)->from('photos')->whereColumn('photos.devis_id', 'devis.id'))
            ->update(['statut_id' => $ids['photos_recues']]);
    }

    public function down(): void
    {
        throw new RuntimeException('Pas de retour automatique : restaurez la sauvegarde de la base.');
    }
};
