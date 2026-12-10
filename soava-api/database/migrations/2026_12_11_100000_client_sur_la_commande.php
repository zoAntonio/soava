<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Pas de compte client sur le site : les coordonnées appartiennent à la commande, pour la communication.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $t) {
            $t->string('client_nom', 120)->default('');
            $t->string('client_courriel', 200)->default('')->index();
            $t->string('client_telephone', 40)->default('');
        });

        foreach (DB::table('clients')->lazyById() as $c) {
            DB::table('devis')->where('client_id', $c->id)->update([
                'client_nom' => $c->nom, 'client_courriel' => $c->courriel, 'client_telephone' => $c->telephone,
            ]);
        }

        Schema::table('devis', fn (Blueprint $t) => $t->dropConstrainedForeignId('client_id'));
        Schema::drop('clients');
    }

    public function down(): void
    {
        throw new RuntimeException('Pas de retour automatique : restaurez la sauvegarde de la base.');
    }
};
