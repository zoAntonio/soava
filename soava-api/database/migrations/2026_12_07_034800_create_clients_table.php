<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une personne = un courriel ; ses demandes successives se rattachent à la même fiche.
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('courriel', 200)->unique();
            $table->string('telephone', 40);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
