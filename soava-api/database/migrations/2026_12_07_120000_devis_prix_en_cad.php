<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Passage au prix fixe au kilo en CAD : le détail transport / carburant / marge (en Ar) disparaît,
// on garde le prix au kilo appliqué (photo du calcul) ; `total` est désormais en CAD.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn(['transport', 'carburant', 'marge']);
            $table->decimal('prix_kg', 8, 2)->nullable()->after('poids_facture');
        });
    }

    public function down(): void
    {
        Schema::table('devis', function (Blueprint $table) {
            $table->dropColumn('prix_kg');
            $table->decimal('transport', 14, 2)->default(0);
            $table->decimal('carburant', 14, 2)->default(0);
            $table->decimal('marge', 14, 2)->default(0);
        });
    }
};
