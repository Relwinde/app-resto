<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * seuil_alerte         : stock à partir duquel on prévient (null : alerte à la rupture, stock ≤ 0).
 * alerte_stock_envoyee : l'alerte est déjà partie ; remis à faux quand le stock repasse au-dessus du seuil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('seuil_alerte', 12, 2)->nullable()->after('unite');
            $table->boolean('alerte_stock_envoyee')->default(false)->after('seuil_alerte');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['seuil_alerte', 'alerte_stock_envoyee']);
        });
    }
};
