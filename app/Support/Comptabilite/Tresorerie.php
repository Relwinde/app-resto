<?php

namespace App\Support\Comptabilite;

use App\Livewire\Caisses\Mouvements;
use App\Models\Avance;
use App\Models\Caisse;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paie;
use App\Models\ReglementApprovisionnement;
use Carbon\CarbonImmutable;

/**
 * Trésorerie d'une période : flux de chaque caisse (depuis ses mouvements) et paiements hors caisse.
 *
 * Solde de début : solde après le dernier mouvement avant la période. Solde de fin calculé
 * (début + entrées − sorties) et contrôlé contre le solde après le dernier mouvement de la période :
 * une différence signale un écart dans les mouvements.
 */
final class Tresorerie
{
    /** Types de mouvement qui font entrer de l'argent dans la caisse. */
    public const ENTREES = ['encaissement', 'facture', 'depot', 'remboursement'];

    /** Types de mouvement qui font sortir de l'argent de la caisse. */
    public const SORTIES = ['depense', 'approvisionnement', 'retrait'];

    public static function calculer(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        return [
            'caisses'     => self::caisses($debut, $fin),
            'hors_caisse' => self::horsCaisse($debut, $fin),
        ];
    }

    /** @return list<array{caisse: Caisse, debut: float, entrees: array<string, float>, sorties: array<string, float>, fin: float, controle: float, ecart: float}> */
    private static function caisses(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $resultat = [];

        foreach (Caisse::orderBy('type')->orderBy('nom')->get() as $caisse) {
            $mouvements = MouvementCaisse::where('caisse_id', $caisse->id);

            $avant    = (clone $mouvements)->where('created_at', '<', $debut)->orderByDesc('created_at')->orderByDesc('id')->first();
            $premier  = (clone $mouvements)->orderBy('created_at')->orderBy('id')->first();
            $soldeDebut = match (true) {
                $avant !== null                                        => (float) $avant->solde_apres,
                $premier !== null && $premier->created_at->lte($fin)   => (float) $premier->solde_avant,
                default                                                => (float) $caisse->solde_actuel,
            };

            $parType = (clone $mouvements)
                ->whereBetween('created_at', [$debut, $fin])
                ->toBase()
                ->selectRaw('type, SUM(montant) as total')
                ->groupBy('type')
                ->pluck('total', 'type');

            $entrees = self::filtrer($parType, self::ENTREES);
            $sorties = self::filtrer($parType, self::SORTIES);

            $soldeFin = $soldeDebut + array_sum($entrees) - array_sum($sorties);

            $dernier  = (clone $mouvements)->where('created_at', '<=', $fin)->orderByDesc('created_at')->orderByDesc('id')->first();
            $controle = $dernier !== null ? (float) $dernier->solde_apres : $soldeDebut;

            // Caisse sans aucun mouvement ni solde : rien à montrer.
            if ($premier === null && (float) $caisse->solde_actuel == 0.0) {
                continue;
            }

            $resultat[] = [
                'caisse'   => $caisse,
                'debut'    => $soldeDebut,
                'entrees'  => $entrees,
                'sorties'  => $sorties,
                'fin'      => $soldeFin,
                'controle' => $controle,
                'ecart'    => round($controle - $soldeFin, 2),
            ];
        }

        return $resultat;
    }

    /** Montants par libellé de type, pour les types donnés qui ont des mouvements. */
    private static function filtrer($parType, array $types): array
    {
        $lignes = [];
        foreach ($types as $type) {
            if ((float) ($parType[$type] ?? 0) != 0.0) {
                $lignes[Mouvements::TYPES[$type] ?? $type] = (float) $parType[$type];
            }
        }

        return $lignes;
    }

    /**
     * Paiements qui ne passent pas par une caisse, par nature et par mode.
     *
     * @return array{entrees: list<array{libelle: string, mode: string, montant: float}>, sorties: list<array{libelle: string, mode: string, montant: float}>}
     */
    private static function horsCaisse(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $jours = [$debut->toDateString(), $fin->toDateString()];
        $modes = Facture::MODES;

        $grouper = fn ($requete, string $colonne) => $requete->toBase()
            ->selectRaw("mode_paiement, SUM({$colonne}) as total")
            ->groupBy('mode_paiement')
            ->pluck('total', 'mode_paiement');

        $lignes = function (string $libelle, $totaux) use ($modes) {
            $resultat = [];
            foreach ($totaux as $mode => $total) {
                if ((float) $total != 0.0) {
                    $resultat[] = ['libelle' => $libelle, 'mode' => $modes[$mode] ?? (string) $mode, 'montant' => (float) $total];
                }
            }

            return $resultat;
        };

        $entrees = $lignes('Règlements de factures', $grouper(
            Facture::where('statut', 'payee')->whereNotIn('mode_paiement', Facture::MODES_CAISSE)->whereBetween('paye_le', $jours),
            'total_ttc'
        ));

        $sorties = array_merge(
            $lignes('Dépenses de projet hors caisse', $grouper(
                Depense::where('statut', 'paye')->where('hors_caisse', true)->whereBetween('paye_le', [$debut, $fin]),
                'montant'
            )),
            $lignes('Règlements fournisseurs hors caisse', $grouper(
                ReglementApprovisionnement::whereNotIn('mode_paiement', ReglementApprovisionnement::MODES_CAISSE)
                    ->whereHas('approvisionnement')
                    ->whereBetween('paye_le', $jours),
                'montant'
            )),
            // Paies et avances : enregistrées sans mouvement de caisse, quel que soit leur mode.
            $lignes('Paies payées', $grouper(
                Paie::where('statut', 'payee')->whereBetween('paye_le', $jours),
                'net_a_payer'
            )),
            $lignes('Avances au personnel', $grouper(
                Avance::whereBetween('date', $jours),
                'montant'
            )),
        );

        return ['entrees' => $entrees, 'sorties' => $sorties];
    }
}
