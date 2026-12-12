<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Les photos vivent dans la base (sauvegardée avec le reste) : plus de dépendance à un disque persistant.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos', function (Blueprint $t) {
            $t->binary('contenu')->nullable();
            $t->string('mime', 40)->nullable();
        });
        // binary() = BLOB (64 Ko) sur MariaDB : trop petit pour une photo d'1 Mo.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE photos MODIFY contenu LONGBLOB NULL');
        }

        // Reprise des fichiers déjà déposés ; un fichier manquant laisse la ligne vide (affichée « introuvable »).
        foreach (DB::table('photos')->select('id', 'chemin')->get() as $p) {
            if (Storage::disk('local')->exists($p->chemin)) {
                DB::table('photos')->where('id', $p->id)->update([
                    'contenu' => Storage::disk('local')->get($p->chemin),
                    'mime' => Storage::disk('local')->mimeType($p->chemin),
                ]);
            }
        }

        Schema::table('photos', fn (Blueprint $t) => $t->dropColumn('chemin'));
    }

    public function down(): void
    {
        throw new RuntimeException('Pas de retour automatique : restaurez la sauvegarde de la base.');
    }
};
