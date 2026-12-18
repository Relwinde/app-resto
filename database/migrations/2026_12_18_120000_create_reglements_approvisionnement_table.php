<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paiements d'un approvisionnement : le comptant (un seul règlement du total), l'acompte et les règlements
     * d'un approvisionnement à crédit. Espèces / Mobile Money sortent de la caisse du même type (mouvement lié) ;
     * virement / chèque sont hors caisse.
     */
    public function up(): void
    {
        Schema::create('reglements_approvisionnement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approvisionnement_id')->constrained('approvisionnements')->cascadeOnDelete();
            $table->decimal('montant', 12, 2);
            $table->enum('mode_paiement', ['especes', 'mobile_money', 'virement', 'cheque']);
            $table->foreignId('caisse_id')->nullable()->constrained('caisses')->nullOnDelete();
            $table->foreignId('session_caisse_id')->nullable()->constrained('sessions_caisse')->nullOnDelete();
            $table->foreignId('mouvement_caisse_id')->nullable()->constrained('mouvements_caisse')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->date('paye_le');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglements_approvisionnement');
    }
};
