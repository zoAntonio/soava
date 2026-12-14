<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', fn (Blueprint $t) => $t->string('receipt_url', 500)->nullable()->after('net'));
    }

    public function down(): void
    {
        Schema::table('paiements', fn (Blueprint $t) => $t->dropColumn('receipt_url'));
    }
};
