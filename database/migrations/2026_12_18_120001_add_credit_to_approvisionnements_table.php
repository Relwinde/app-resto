<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Approvisionnement à crédit : montant déjà réglé, échéance, étape de l'alerte d'échéance déjà envoyée.
     * Reprise : jusqu'ici tout approvisionnement était payé en entier depuis une caisse à l'enregistrement.
     */
    public function up(): void
    {
        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->decimal('montant_paye', 12, 2)->default(0)->after('montant_total');
            $table->date('date_echeance')->nullable()->after('montant_paye');
            // null : aucune alerte ; « proche » : échéance dans 3 jours signalée ; « depassee » : retard signalé.
            $table->string('alerte_echeance', 20)->nullable()->after('date_echeance');
        });

        // Tous les approvisionnements existants sont réputés payés.
        DB::table('approvisionnements')->update(['montant_paye' => DB::raw('montant_total')]);

        // Un règlement par approvisionnement existant payé depuis une caisse, rattaché à son mouvement de caisse.
        $existants = DB::table('approvisionnements')
            ->join('caisses', 'caisses.id', '=', 'approvisionnements.caisse_id')
            ->whereNull('approvisionnements.deleted_at')
            ->where('approvisionnements.montant_total', '>', 0)
            ->get([
                'approvisionnements.id', 'approvisionnements.caisse_id', 'approvisionnements.session_caisse_id',
                'approvisionnements.user_id', 'approvisionnements.montant_total', 'approvisionnements.created_at',
                'caisses.type as type_caisse',
            ]);

        foreach ($existants as $appro) {
            $mouvementId = DB::table('mouvements_caisse')
                ->where('approvisionnement_id', $appro->id)
                ->where('type', 'approvisionnement')
                ->orderBy('id')
                ->value('id');

            DB::table('reglements_approvisionnement')->insert([
                'approvisionnement_id' => $appro->id,
                'montant'              => $appro->montant_total,
                'mode_paiement'        => $appro->type_caisse === 'mobile_money' ? 'mobile_money' : 'especes',
                'caisse_id'            => $appro->caisse_id,
                'session_caisse_id'    => $appro->session_caisse_id,
                'mouvement_caisse_id'  => $mouvementId,
                'paye_le'              => substr((string) $appro->created_at, 0, 10),
                'user_id'              => $appro->user_id,
                'created_at'           => $appro->created_at,
                'updated_at'           => $appro->created_at,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('reglements_approvisionnement')->delete();

        Schema::table('approvisionnements', function (Blueprint $table) {
            $table->dropColumn(['montant_paye', 'date_echeance', 'alerte_echeance']);
        });
    }
};
