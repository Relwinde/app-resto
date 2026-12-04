<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MODES = ['especes', 'mobile_money', 'virement', 'cheque'];

    public function up(): void
    {
        // Partenaires : clients des projets (structures qui commandent un service).
        Schema::create('partenaires', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('contact_nom')->nullable();
            $table->string('telephone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('adresse')->nullable();
            $table->string('ifu', 100)->nullable();
            $table->string('rccm', 100)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Projets : activités ponctuelles, hors activité quotidienne.
        Schema::create('projets', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->string('nom');
            $table->foreignId('partenaire_id')->constrained('partenaires')->restrictOnDelete();
            $table->text('description')->nullable();
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->decimal('budget', 14, 2)->nullable();
            $table->enum('statut', ['en_cours', 'termine', 'annule'])->default('en_cours');
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Factures : une seule facture non annulée par projet (règle applicative).
        // Le numéro est attribué à l'émission, pour une numérotation continue.
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->nullable()->unique();
            $table->foreignId('projet_id')->constrained('projets')->restrictOnDelete();
            $table->foreignId('partenaire_id')->constrained('partenaires')->restrictOnDelete();
            $table->string('objet');
            $table->date('date_emission')->nullable();
            $table->date('date_echeance')->nullable();
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('total_ht', 14, 2)->default(0);
            $table->decimal('montant_tva', 14, 2)->default(0);
            $table->decimal('total_ttc', 14, 2)->default(0);
            $table->enum('statut', ['brouillon', 'emise', 'payee', 'annulee'])->default('brouillon');
            $table->foreignId('emise_par')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('mode_paiement', self::MODES)->nullable();
            $table->string('reference')->nullable();
            $table->date('paye_le')->nullable();
            $table->foreignId('paye_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('caisse_id')->nullable()->constrained('caisses')->nullOnDelete();
            $table->text('note')->nullable();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('facture_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_id')->constrained('factures')->cascadeOnDelete();
            $table->string('designation');
            $table->decimal('quantite', 10, 2);
            $table->decimal('prix_unitaire', 14, 2);
            $table->decimal('montant', 14, 2);
            $table->unsignedInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Dépenses rattachées à un projet : bon de caisse classique ou dépense hors caisse.
        Schema::table('depenses', function (Blueprint $table) {
            $table->foreignId('projet_id')->nullable()->after('session_caisse_id')->constrained('projets')->nullOnDelete();
            $table->boolean('hors_caisse')->default(false)->after('statut');
            $table->enum('mode_paiement', self::MODES)->nullable()->after('hors_caisse');
            $table->string('reference')->nullable()->after('mode_paiement');
        });

        // Règlement de facture en espèces ou mobile money : mouvement de type « facture »,
        // distinct de « encaissement » pour ne pas compter comme une vente.
        Schema::table('mouvements_caisse', function (Blueprint $table) {
            $table->foreignId('facture_id')->nullable()->after('approvisionnement_id')->constrained('factures')->nullOnDelete();
        });
        DB::statement("ALTER TABLE mouvements_caisse MODIFY COLUMN type ENUM('encaissement','ouverture','fermeture','retrait','depot','depense','approvisionnement','remboursement','facture') NOT NULL");

        Schema::table('boutiques', function (Blueprint $table) {
            $table->decimal('taux_tva', 5, 2)->default(18)->after('remise_max_pourcentage');
        });
    }

    public function down(): void
    {
        Schema::table('boutiques', fn (Blueprint $table) => $table->dropColumn('taux_tva'));

        DB::table('mouvements_caisse')->where('type', 'facture')->delete();
        DB::statement("ALTER TABLE mouvements_caisse MODIFY COLUMN type ENUM('encaissement','ouverture','fermeture','retrait','depot','depense','approvisionnement','remboursement') NOT NULL");
        Schema::table('mouvements_caisse', fn (Blueprint $table) => $table->dropConstrainedForeignId('facture_id'));

        Schema::table('depenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('projet_id');
            $table->dropColumn(['hors_caisse', 'mode_paiement', 'reference']);
        });

        Schema::dropIfExists('facture_lignes');
        Schema::dropIfExists('factures');
        Schema::dropIfExists('projets');
        Schema::dropIfExists('partenaires');
    }
};
