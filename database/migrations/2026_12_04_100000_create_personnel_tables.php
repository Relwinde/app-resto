<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employes', function (Blueprint $table) {
            $table->id();
            $table->string('matricule')->unique();
            $table->string('nom');
            $table->string('prenom')->nullable();
            $table->string('telephone', 50)->nullable();
            $table->string('poste')->nullable();
            $table->date('date_embauche')->nullable();
            $table->date('date_depart')->nullable();
            $table->enum('type_remuneration', ['mensuel', 'journalier'])->default('mensuel');
            $table->decimal('salaire_base', 12, 2)->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('statut', ['actif', 'parti'])->default('actif');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('presences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes')->cascadeOnDelete();
            $table->date('date');
            $table->enum('statut', ['present', 'demi', 'absent', 'conge']);
            $table->string('note')->nullable();
            $table->foreignId('saisi_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employe_id', 'date']);
        });

        Schema::create('conges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes')->cascadeOnDelete();
            $table->enum('type', ['conge', 'maladie', 'permission', 'autre'])->default('conge');
            $table->date('date_debut');
            $table->date('date_fin');
            $table->unsignedSmallInteger('nb_jours');
            $table->string('motif')->nullable();
            $table->enum('statut', ['en_attente', 'approuve', 'refuse', 'annule'])->default('en_attente');
            $table->foreignId('demande_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('traite_le')->nullable();
            $table->string('note_decision')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('paies', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('employe_id')->constrained('employes')->restrictOnDelete();
            $table->date('periode_debut');
            $table->date('periode_fin');
            $table->enum('type_remuneration', ['mensuel', 'journalier']);
            $table->decimal('taux', 12, 2);
            $table->decimal('jours_travailles', 5, 1)->default(0);
            $table->decimal('jours_absence', 5, 1)->default(0);
            $table->decimal('jours_conge', 5, 1)->default(0);
            $table->decimal('salaire_brut', 12, 2)->default(0);
            $table->decimal('total_primes', 12, 2)->default(0);
            $table->decimal('total_retenues', 12, 2)->default(0);
            $table->decimal('total_avances', 12, 2)->default(0);
            $table->decimal('net_a_payer', 12, 2)->default(0);
            $table->enum('statut', ['brouillon', 'validee', 'payee', 'annulee'])->default('brouillon');
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
            $table->enum('mode_paiement', ['especes', 'mobile_money', 'virement', 'cheque'])->nullable();
            $table->string('reference')->nullable();
            $table->foreignId('paye_par')->nullable()->constrained('users')->nullOnDelete();
            $table->date('paye_le')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['employe_id', 'periode_debut', 'periode_fin']);
        });

        Schema::create('paie_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paie_id')->constrained('paies')->cascadeOnDelete();
            $table->enum('type', ['prime', 'retenue']);
            $table->string('libelle');
            $table->decimal('montant', 12, 2);
            $table->timestamps();
        });

        Schema::create('avances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employe_id')->constrained('employes')->restrictOnDelete();
            $table->decimal('montant', 12, 2);
            $table->date('date');
            $table->string('motif')->nullable();
            $table->enum('mode_paiement', ['especes', 'mobile_money', 'virement', 'cheque'])->default('especes');
            $table->string('reference')->nullable();
            $table->enum('statut', ['en_cours', 'deduite'])->default('en_cours');
            $table->foreignId('paie_id')->nullable()->constrained('paies')->nullOnDelete();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avances');
        Schema::dropIfExists('paie_lignes');
        Schema::dropIfExists('paies');
        Schema::dropIfExists('conges');
        Schema::dropIfExists('presences');
        Schema::dropIfExists('employes');
    }
};
