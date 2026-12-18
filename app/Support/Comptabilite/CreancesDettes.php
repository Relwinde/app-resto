<?php

namespace App\Support\Comptabilite;

use App\Models\Approvisionnement;
use App\Models\Facture;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * Balances âgées à la date du jour (créances clients, dettes fournisseurs) et TVA collectée d'une période.
 *
 * Ancienneté : jours de retard depuis l'échéance (à défaut, pour une facture, sa date d'émission).
 */
final class CreancesDettes
{
    /** Tranches d'ancienneté : clé => libellé. */
    public const TRANCHES = [
        'sans_echeance' => 'Sans échéance',
        'non_echu'      => 'Non échu',
        '0_30'          => '1 – 30 j',
        '31_60'         => '31 – 60 j',
        '61_90'         => '61 – 90 j',
        'plus_90'       => '+ 90 j',
    ];

    /** Factures émises non réglées, par partenaire. */
    public static function creances(): array
    {
        $factures = Facture::query()
            ->where('statut', 'emise')
            ->with('partenaire:id,nom')
            ->orderBy('date_emission')
            ->get(['id', 'numero', 'projet_id', 'partenaire_id', 'objet', 'date_emission', 'date_echeance', 'total_ttc']);

        return self::balance($factures->map(fn (Facture $f) => [
            'tiers'    => $f->partenaire?->nom ?? 'Sans partenaire',
            'piece'    => $f->numero,
            'libelle'  => $f->objet,
            'date'     => $f->date_emission,
            'echeance' => $f->date_echeance,
            'tranche'  => self::tranche($f->date_echeance ?? $f->date_emission),
            'montant'  => (float) $f->total_ttc,
            'url'      => route('projets.fiche', $f->projet_id),
        ]), false);
    }

    /** Approvisionnements avec un reste à payer, par fournisseur. */
    public static function dettes(): array
    {
        $appros = Approvisionnement::query()
            ->avecReste()
            ->with('fournisseur:id,name')
            ->orderBy('created_at')
            ->get(['id', 'numero', 'fournisseur_id', 'date_echeance', 'montant_total', 'montant_paye', 'created_at']);

        return self::balance($appros->map(fn (Approvisionnement $a) => [
            'tiers'    => $a->fournisseur?->name ?? 'Sans fournisseur',
            'piece'    => $a->numero,
            'libelle'  => 'Approvisionnement',
            'date'     => $a->created_at,
            'echeance' => $a->date_echeance,
            'tranche'  => $a->date_echeance ? self::tranche($a->date_echeance) : 'sans_echeance',
            'montant'  => $a->reste_a_payer,
            'url'      => route('approvisionnements', ['recherche' => $a->numero]),
        ]), true);
    }

    /**
     * TVA collectée par mois : factures émises ou réglées, à leur date d'émission.
     *
     * @return list<array{mois: string, nb: int, ht: float, tva: float, ttc: float}>
     */
    public static function tva(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        return Facture::query()
            ->whereIn('statut', ['emise', 'payee'])
            ->whereBetween('date_emission', [$debut->toDateString(), $fin->toDateString()])
            ->toBase()
            ->selectRaw("DATE_FORMAT(date_emission, '%Y-%m') as mois, COUNT(*) as nb, SUM(total_ht) as ht, SUM(montant_tva) as tva, SUM(total_ttc) as ttc")
            ->groupBy('mois')
            ->orderBy('mois')
            ->get()
            ->map(fn ($l) => [
                'mois' => ucfirst(Carbon::createFromFormat('Y-m-d', $l->mois.'-01')->locale('fr')->translatedFormat('F Y')),
                'nb'   => (int) $l->nb,
                'ht'   => (float) $l->ht,
                'tva'  => (float) $l->tva,
                'ttc'  => (float) $l->ttc,
            ])
            ->all();
    }

    /** Tranche d'ancienneté d'une échéance à la date du jour. */
    public static function tranche(Carbon|CarbonImmutable $echeance): string
    {
        $retard = (int) $echeance->copy()->startOfDay()->diffInDays(today(), false);

        return match (true) {
            $retard <= 0  => 'non_echu',
            $retard <= 30 => '0_30',
            $retard <= 60 => '31_60',
            $retard <= 90 => '61_90',
            default       => 'plus_90',
        };
    }

    /**
     * Regroupe des pièces par tiers et par tranche.
     *
     * @return array{tranches: array<string, string>, tiers: list<array{nom: string, tranches: array<string, float>, total: float, pieces: list<array>}>, totaux: array<string, float>, total: float}
     */
    private static function balance($pieces, bool $avecSansEcheance): array
    {
        $tranches = $avecSansEcheance ? self::TRANCHES : array_diff_key(self::TRANCHES, ['sans_echeance' => true]);
        $vide     = array_fill_keys(array_keys($tranches), 0.0);

        $tiers = $pieces
            ->groupBy('tiers')
            ->map(function ($lignes, $nom) use ($vide) {
                $parTranche = $vide;
                foreach ($lignes as $ligne) {
                    $parTranche[$ligne['tranche']] += $ligne['montant'];
                }

                return [
                    'nom'      => $nom,
                    'tranches' => $parTranche,
                    'total'    => array_sum($parTranche),
                    'pieces'   => $lignes->values()->all(),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        $totaux = $vide;
        foreach ($tiers as $t) {
            foreach ($t['tranches'] as $cle => $montant) {
                $totaux[$cle] += $montant;
            }
        }

        return ['tranches' => $tranches, 'tiers' => $tiers, 'totaux' => $totaux, 'total' => array_sum($totaux)];
    }
}
