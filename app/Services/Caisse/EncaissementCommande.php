<?php

namespace App\Services\Caisse;

use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Commande;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use App\Services\Notifications\Alertes;

/**
 * Encaissement d'une commande : remise éventuelle puis paiement, en un seul mode ou mixte.
 *
 * Net à payer = montant_total (brut des lignes) − remise.
 * Chaque mode de paiement crée son mouvement dans la caisse de son type : en paiement mixte,
 * la commande a donc un encaissement « especes » et un encaissement « mobile_money ».
 */
class EncaissementCommande
{
    /** Écart toléré entre la somme des parts et le net (arrondis). */
    private const TOLERANCE = 0.01;

    /** Montant de la remise, arrondi au franc pour un pourcentage. */
    public static function montantRemise(float $brut, ?string $type, float $valeur): float
    {
        if (! $type || $valeur <= 0) {
            return 0.0;
        }

        return $type === 'pourcentage'
            ? round($brut * $valeur / 100)
            : round($valeur, 2);
    }

    /**
     * @param array{type?: ?string, valeur?: float|int|string|null} $remise
     * @param array<string, array{montant: float, montant_recu?: float|null, reference_mobile?: string|null}> $parts
     *        indexées par mode de paiement (especes, mobile_money)
     */
    public function encaisser(Commande $commande, array $remise, array $parts, ?string $note = null): void
    {
        DB::transaction(function () use ($commande, $remise, $parts, $note) {
            // Verrou : deux caissiers ne peuvent pas encaisser la même commande en même temps.
            $commande = Commande::lockForUpdate()->findOrFail($commande->id);

            if (! $commande->estModifiable()) {
                throw new RuntimeException('Cette commande est déjà payée ou annulée.');
            }

            $brut       = (float) $commande->montant_total;
            $type       = $remise['type'] ?? null;
            $valeur     = (float) ($remise['valeur'] ?? 0);
            $montantRem = self::montantRemise($brut, $type, $valeur);

            if ($montantRem > 0) {
                $this->verifierRemise($brut, $type, $valeur, $montantRem);
            }

            $net   = $brut - $montantRem;
            $parts = array_filter($parts, fn ($p) => (float) ($p['montant'] ?? 0) > 0);

            if ($parts === []) {
                throw new RuntimeException('Aucun montant à encaisser.');
            }

            $somme = array_sum(array_map(fn ($p) => (float) $p['montant'], $parts));
            if (abs($somme - $net) > self::TOLERANCE) {
                throw new RuntimeException(sprintf(
                    'La somme des paiements (%s FCFA) ne correspond pas au net à payer (%s FCFA).',
                    self::fcfa($somme), self::fcfa($net)
                ));
            }

            $commande->update([
                'remise_type'    => $montantRem > 0 ? $type : null,
                'remise_valeur'  => $montantRem > 0 ? $valeur : null,
                'remise_montant' => $montantRem,
                'remise_par'     => $montantRem > 0 ? auth()->id() : null,
            ]);

            foreach ($parts as $mode => $part) {
                $this->encaisserPart($commande, $mode, $part, $note);
            }

            $commande->update(['statut' => 'payee']);
        });

        Alertes::verifierStock($commande->items()->pluck('product_id'));
    }

    private function verifierRemise(float $brut, ?string $type, float $valeur, float $montant): void
    {
        if (! Gate::allows('Appliquer Remise')) {
            throw new RuntimeException('Vous n\'êtes pas autorisé à appliquer une remise.');
        }

        if (! in_array($type, ['pourcentage', 'montant'], true)) {
            throw new RuntimeException('Type de remise invalide.');
        }

        if ($montant >= $brut) {
            throw new RuntimeException('La remise ne peut pas couvrir la totalité de la commande.');
        }

        $plafond    = (float) Boutique::current()->remise_max_pourcentage;
        $pourcentage = $type === 'pourcentage' ? $valeur : $montant / $brut * 100;

        if ($pourcentage > $plafond + self::TOLERANCE) {
            throw new RuntimeException(sprintf(
                'La remise dépasse le maximum autorisé (%s %%).',
                rtrim(rtrim(number_format($plafond, 2, ',', ''), '0'), ',')
            ));
        }
    }

    private function encaisserPart(Commande $commande, string $mode, array $part, ?string $note): void
    {
        if (! array_key_exists($mode, Commande::MODES)) {
            throw new RuntimeException('Mode de paiement invalide.');
        }

        $caisse = Caisse::where('type', $mode)->where('statut', 'active')->lockForUpdate()->first();
        if (! $caisse) {
            throw new RuntimeException('Aucune caisse ' . Commande::MODES[$mode] . ' active.');
        }

        $montant = (float) $part['montant'];
        $paiement = [
            'mode_paiement' => $mode,
            'montant'       => $montant,
            'note'          => $note,
        ];

        if ($mode === 'especes') {
            $recu = (float) ($part['montant_recu'] ?? 0);
            if ($recu + self::TOLERANCE < $montant) {
                throw new RuntimeException('Le montant reçu en espèces est insuffisant (minimum ' . self::fcfa($montant) . ' FCFA).');
            }
            $paiement['montant_recu']   = $recu;
            $paiement['monnaie_rendue'] = max(0, $recu - $montant);
        } else {
            $paiement['reference_mobile'] = ($part['reference_mobile'] ?? null) ?: null;
        }

        $caisse->encaisser($commande, $paiement);
    }

    private static function fcfa(float $montant): string
    {
        return number_format($montant, 0, ',', ' ');
    }
}
