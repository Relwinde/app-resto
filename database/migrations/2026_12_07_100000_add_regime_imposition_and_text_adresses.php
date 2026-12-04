<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables qui portent une adresse et un régime d'imposition. */
    private const TABLES = ['boutiques', 'partenaires'];

    public function up(): void
    {
        foreach (self::TABLES as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                // Adresses saisies sur plusieurs lignes.
                $table->text('adresse')->nullable()->change();
                $table->text('regime_imposition')->nullable()->after('rccm');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $nom) {
            Schema::table($nom, function (Blueprint $table) {
                $table->dropColumn('regime_imposition');
                $table->string('adresse')->nullable()->change();
            });
        }
    }
};
