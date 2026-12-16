<?php

use App\Support\CodeBarre;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Code-barres EAN-13 généré pour chaque produit (scanné à la caisse, imprimé sur les étiquettes).
        Schema::table('products', function (Blueprint $table) {
            $table->string('code', 13)->nullable()->unique()->after('id');
        });

        // Produits existants, supprimés compris (leur code reste réservé).
        DB::table('products')->orderBy('id')->select('id')->each(function ($produit) {
            DB::table('products')->where('id', $produit->id)->update(['code' => CodeBarre::pourProduit($produit->id)]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
