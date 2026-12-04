<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // montant_total reste le total brut des lignes ; le net payé = montant_total - remise_montant.
        Schema::table('commandes', function (Blueprint $table) {
            $table->enum('remise_type', ['pourcentage', 'montant'])->nullable()->after('montant_total');
            $table->decimal('remise_valeur', 10, 2)->nullable()->after('remise_type');
            $table->decimal('remise_montant', 10, 2)->default(0)->after('remise_valeur');
            $table->foreignId('remise_par')->nullable()->after('remise_montant')->constrained('users')->nullOnDelete();
        });

        Schema::table('boutiques', function (Blueprint $table) {
            $table->decimal('remise_max_pourcentage', 5, 2)->default(100)->after('message_recu');
        });
    }

    public function down(): void
    {
        Schema::table('commandes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('remise_par');
            $table->dropColumn(['remise_type', 'remise_valeur', 'remise_montant']);
        });

        Schema::table('boutiques', function (Blueprint $table) {
            $table->dropColumn('remise_max_pourcentage');
        });
    }
};
