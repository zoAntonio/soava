<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// La demande de devis devient une commande : ramassage au Canada, preuves, paiement, suivi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn('zone');
            // Nullables : les demandes enregistrées avant n'ont ni adresse ni photos.
            $table->string('exp_rue', 200)->nullable();
            $table->string('exp_ville', 100)->nullable();
            $table->string('exp_province', 2)->nullable();
            $table->string('exp_code_postal', 7)->nullable();
            $table->string('langue', 2)->default('fr');
            $table->json('photos')->nullable();
            $table->string('numero_dhl', 40)->nullable();
        });

        Schema::create('evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devis_id')->constrained('devis')->cascadeOnDelete();
            $table->string('statut', 20);
            $table->timestamps();
        });

        // Créée seulement après un paiement réussi. Montants en cents.
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devis_id')->unique()->constrained('devis')->restrictOnDelete();
            $table->string('stripe_session_id')->unique();
            $table->string('stripe_payment_intent')->nullable();
            $table->unsignedBigInteger('montant');
            $table->integer('commission')->nullable();
            $table->bigInteger('net')->nullable();
            $table->char('devise', 3);
            $table->timestamp('paye_le');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('evenements');
        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn(['exp_rue', 'exp_ville', 'exp_province', 'exp_code_postal', 'langue', 'photos', 'numero_dhl']);
            $table->unsignedTinyInteger('zone')->default(0);
        });
    }
};
