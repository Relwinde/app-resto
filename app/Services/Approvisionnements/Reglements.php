<?php

namespace App\Services\Approvisionnements;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\ReglementApprovisionnement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Paiements des approvisionnements : comptant, acompte et règlements d'un crédit.
 *
 * Seul point d'écriture des règlements et de approvisionnements.montant_paye.
 * Depuis une caisse : session ouverte, solde suffisant, mouvement « approvisionnement » dans cette caisse.
 * Hors caisse (virement, chèque) : aucun mouvement de caisse.
 * Les erreurs métier sont des RuntimeException au message affichable.
 */
final class Reglements
{
    /** Paiement depuis une caisse (espèces ou Mobile Money selon le type de la caisse). */
    public function depuisCaisse(Approvisionnement $appro, float $montant, Caisse $caisse, ?string $note = null): ReglementApprovisionnement
    {
        return DB::transaction(function () use ($appro, $montant, $caisse, $note) {
            $appro  = $this->verrouiller($appro, $montant);
            $caisse = Caisse::whereKey($caisse->id)->where('statut', 'active')->lockForUpdate()->first()
                ?? throw new RuntimeException('Cette caisse n\'est pas active.');

            if (! Caisse::sessionOuverte()) {
                throw new RuntimeException('Aucune session de caisse ouverte : réglez hors caisse (virement, chèque) ou ouvrez une session.');
            }
            if ($montant > (float) $caisse->solde_actuel) {
                throw new RuntimeException('Solde insuffisant dans la caisse « '.$caisse->nom.' » ('
                    .number_format((float) $caisse->solde_actuel, 0, ',', ' ').' FCFA disponible).');
            }

            $mouvement = $caisse->retirer($montant, $note ?? $appro->note, null, null, 'approvisionnement', $appro->id);

            return $this->enregistrer($appro, $montant, [
                'mode_paiement'       => $caisse->type === 'mobile_money' ? 'mobile_money' : 'especes',
                'caisse_id'           => $caisse->id,
                'session_caisse_id'   => $mouvement->session_caisse_id,
                'mouvement_caisse_id' => $mouvement->id,
                'paye_le'             => today()->toDateString(),
                'note'                => $note,
            ], $caisse->id);
        });
    }

    /** Paiement hors caisse : virement ou chèque. */
    public function horsCaisse(Approvisionnement $appro, float $montant, string $mode, ?string $reference, string $payeLe, ?string $note = null): ReglementApprovisionnement
    {
        if (! array_key_exists($mode, ReglementApprovisionnement::MODES) || in_array($mode, ReglementApprovisionnement::MODES_CAISSE, true)) {
            throw new RuntimeException('Mode de règlement hors caisse invalide.');
        }

        return DB::transaction(function () use ($appro, $montant, $mode, $reference, $payeLe, $note) {
            $appro = $this->verrouiller($appro, $montant);

            return $this->enregistrer($appro, $montant, [
                'mode_paiement' => $mode,
                'reference'     => $reference ?: null,
                'paye_le'       => $payeLe,
                'note'          => $note,
            ]);
        });
    }

    /**
     * Avant suppression de l'approvisionnement : rembourse chaque règlement fait depuis une caisse dans cette caisse,
     * puis supprime les règlements. Appelé dans la transaction de la suppression.
     */
    public function annulerTout(Approvisionnement $appro): void
    {
        $reglements = $appro->reglements()->get();

        foreach ($reglements as $reglement) {
            if ($reglement->estEnCaisse() && $reglement->caisse_id && ($caisse = Caisse::lockForUpdate()->find($reglement->caisse_id))) {
                $caisse->rembourser(
                    (float) $reglement->montant,
                    "Remboursement suite à suppression de l'approvisionnement {$appro->numero}",
                    $appro->id
                );
            }
            $reglement->delete();
        }

        // Approvisionnement payé sans règlement enregistré (cas de reprise imprévu) : comme avant, remboursé dans sa caisse.
        if ($reglements->isEmpty() && $appro->caisse_id && (float) $appro->montant_paye > 0 && ($caisse = Caisse::lockForUpdate()->find($appro->caisse_id))) {
            $caisse->rembourser(
                (float) $appro->montant_paye,
                "Remboursement suite à suppression de l'approvisionnement {$appro->numero}",
                $appro->id
            );
        }

        $appro->update(['montant_paye' => 0]);
    }

    /**
     * Reste à payer arrondi au franc supérieur : le franc CFA n'a pas de centimes, alors qu'un prix de ligne peut en avoir
     * (ex. reste 939 999,88 → 940 000). C'est le maximum d'un règlement, et le payer solde l'approvisionnement.
     */
    public static function resteArrondi(Approvisionnement $appro): float
    {
        return (float) ceil(round($appro->reste_a_payer, 2));
    }

    /** Relit l'approvisionnement verrouillé et contrôle le montant : 0 < montant ≤ reste arrondi au franc. */
    private function verrouiller(Approvisionnement $appro, float $montant): Approvisionnement
    {
        $appro = Approvisionnement::lockForUpdate()->findOrFail($appro->id);
        $reste = self::resteArrondi($appro);

        if ($montant <= 0) {
            throw new RuntimeException('Le montant du règlement doit être supérieur à 0.');
        }
        if ($montant > $reste + 0.001) {
            throw new RuntimeException('Le montant dépasse le reste à payer ('.number_format($reste, 0, ',', ' ').' FCFA).');
        }

        return $appro;
    }

    private function enregistrer(Approvisionnement $appro, float $montant, array $donnees, ?int $caisseId = null): ReglementApprovisionnement
    {
        $reglement = $appro->reglements()->create($donnees + [
            'montant' => $montant,
            'user_id' => auth()->id(),
        ]);

        // Plafonné au total : payer le reste arrondi au franc (940 000 pour 939 999,88) solde exactement.
        $paye = min(round((float) $appro->montant_paye + $montant, 2), (float) $appro->montant_total);

        $appro->update([
            'montant_paye'    => $paye,
            // « Caisse débitée » de l'approvisionnement : la première caisse qui l'a payé.
            'caisse_id'       => $appro->caisse_id ?? $caisseId,
            // Soldé : plus d'alerte d'échéance.
            'alerte_echeance' => $paye >= (float) $appro->montant_total ? null : $appro->alerte_echeance,
        ]);

        return $reglement;
    }
}
