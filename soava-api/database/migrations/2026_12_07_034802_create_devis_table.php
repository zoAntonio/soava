<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devis', function (Blueprint $table) {
            $table->id();
            // Numéro communiqué au client et à l'équipe ; la clé évite d'enregistrer deux fois un double envoi.
            $table->string('reference', 20)->unique();
            $table->uuid('cle_idempotence')->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            // demande → (valide → paye → expedie → clos) : seule « demande » est utilisée avant Stripe.
            $table->string('statut', 20)->default('demande')->index();

            $table->string('dest_nom', 120);
            $table->string('dest_telephone', 40);
            $table->string('dest_rue', 200);
            $table->string('dest_ville', 100);
            $table->string('dest_code', 40);
            $table->char('pays', 2);
            $table->unsignedTinyInteger('zone');

            $table->decimal('poids', 8, 2);
            $table->unsignedSmallInteger('longueur');
            $table->unsignedSmallInteger('largeur');
            $table->unsignedSmallInteger('hauteur');
            $table->decimal('poids_volumetrique', 10, 3);
            $table->decimal('poids_facture', 10, 3);

            // Photo du calcul au moment de la demande (Ar) : la grille peut changer ensuite.
            $table->decimal('transport', 14, 2);
            $table->decimal('carburant', 14, 2);
            $table->decimal('marge', 14, 2);
            $table->unsignedBigInteger('total');

            $table->string('motif', 20);
            $table->string('remarque', 500)->nullable();
            $table->json('articles');
            $table->decimal('valeur_declaree', 12, 2);

            $table->timestamp('alerte_envoyee_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devis');
    }
};
