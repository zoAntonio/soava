<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// La valeur est saisie une seule fois pour tout le colis (devis.valeur_declaree) : plus de prix par article.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', fn (Blueprint $t) => $t->decimal('valeur', 12, 2)->nullable()->change());
    }

    public function down(): void
    {
        // Les nouveaux articles n'ont pas de valeur : on ne peut pas remettre « obligatoire ».
    }
};
