<?php

namespace App\Support\Comptabilite;

use App\Models\CommandeProduit;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paie;
use App\Models\Perte;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;

/**
 * Compte de résultat de gestion d'une période (comptabilité d'engagement), calculé depuis les opérations.
 *
 * Ventes caisse : encaissements de la période (même règle que le tableau de bord).
 * Prestations : factures de projet émises dans la période (HT).
 * Coût des ventes : quantités vendues (commandes payées encaissées dans la période) × coût moyen pondéré
 * des approvisionnements du produit, à défaut son prix d'achat. Charges : dépenses payées, salaires, pertes.
 */
final class CompteResultat
{
    /** Postes affichés, dans l'ordre : clé => [libellé, nature]. Nature : produit, charge, sous-total, total. */
    public const POSTES = [
        'ventes'             => ['Ventes encaissées (caisse)', 'produit'],
        'prestations'        => ['Prestations facturées (HT)', 'produit'],
        'chiffre_affaires'   => ["Chiffre d'affaires", 'sous-total'],
        'cout_ventes'        => ["Coût d'achat des marchandises vendues", 'charge'],
        'marge'              => ['Marge commerciale (ventes − coût des ventes)', 'sous-total'],
        'depenses_courantes' => ['Dépenses de l\'activité courante', 'charge'],
        'depenses_projets'   => ['Dépenses des projets', 'charge'],
        'salaires'           => ['Salaires (brut + primes − retenues)', 'charge'],
        'pertes'             => ['Pertes de stock (valeur estimée)', 'charge'],
        'charges'            => ['Total des charges', 'sous-total'],
        'resultat'           => ['Résultat', 'total'],
    ];

    /**
     * @return array<string, mixed> montants par poste (clés de POSTES) + taux_marge (en %, ou null)
     *                              + produits_sans_cout (noms des produits vendus sans coût connu)
     */
    public static function calculer(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $ventes = (float) MouvementCaisse::query()
            ->where('type', 'encaissement')
            ->whereBetween('created_at', [$debut, $fin])
            ->sum('montant');

        $prestations = (float) Facture::query()
            ->whereIn('statut', ['emise', 'payee'])
            ->whereBetween('date_emission', [$debut->toDateString(), $fin->toDateString()])
            ->sum('total_ht');

        [$coutVentes, $sansCout] = self::coutDesVentes($debut, $fin);

        $depenses = Depense::query()
            ->where('statut', 'paye')
            ->whereBetween('paye_le', [$debut, $fin])
            ->toBase()
            ->selectRaw('COALESCE(SUM(CASE WHEN projet_id IS NULL THEN montant ELSE 0 END), 0) as courantes')
            ->selectRaw('COALESCE(SUM(CASE WHEN projet_id IS NOT NULL THEN montant ELSE 0 END), 0) as projets')
            ->first();

        $salaires = (float) Paie::query()
            ->whereIn('statut', ['validee', 'payee'])
            ->whereBetween('periode_fin', [$debut->toDateString(), $fin->toDateString()])
            ->toBase()
            ->selectRaw('COALESCE(SUM(salaire_brut + total_primes - total_retenues), 0) as total')
            ->first()
            ->total;

        $pertes = (float) Perte::query()->whereBetween('created_at', [$debut, $fin])->sum('valeur_estimee');

        $chiffreAffaires = $ventes + $prestations;
        $marge           = $ventes - $coutVentes;
        $charges         = $coutVentes + (float) $depenses->courantes + (float) $depenses->projets + $salaires + $pertes;

        return [
            'ventes'             => $ventes,
            'prestations'        => $prestations,
            'chiffre_affaires'   => $chiffreAffaires,
            'cout_ventes'        => $coutVentes,
            'marge'              => $marge,
            'taux_marge'         => $ventes > 0 ? $marge / $ventes * 100 : null,
            'depenses_courantes' => (float) $depenses->courantes,
            'depenses_projets'   => (float) $depenses->projets,
            'salaires'           => $salaires,
            'pertes'             => $pertes,
            'charges'            => $charges,
            'resultat'           => $chiffreAffaires - $charges,
            'produits_sans_cout' => $sansCout,
        ];
    }

    /**
     * Coût d'achat des quantités vendues dans la période.
     *
     * @return array{float, list<string>} coût total, produits vendus sans coût connu
     */
    private static function coutDesVentes(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $vendus = CommandeProduit::query()
            ->join('commandes', 'commandes.id', '=', 'commande_produits.commande_id')
            ->whereNull('commandes.deleted_at')
            ->where('commandes.statut', 'payee')
            // whereExists et non join : une commande payée en mixte a deux encaissements.
            ->whereExists(fn ($q) => $q->selectRaw('1')
                ->from('mouvements_caisse')
                ->whereColumn('mouvements_caisse.commande_id', 'commandes.id')
                ->where('mouvements_caisse.type', 'encaissement')
                ->whereNull('mouvements_caisse.deleted_at')
                ->whereBetween('mouvements_caisse.created_at', [$debut, $fin]))
            ->groupBy('commande_produits.product_id')
            ->selectRaw('commande_produits.product_id, SUM(commande_produits.quantite) as quantite')
            ->pluck('quantite', 'product_id');

        if ($vendus->isEmpty()) {
            return [0.0, []];
        }

        $couts = self::coutsUnitaires($vendus->keys()->all());
        $total = 0.0;
        $sans  = [];

        foreach ($vendus as $produitId => $quantite) {
            $cout = $couts[$produitId] ?? null;
            if ($cout === null) {
                $sans[] = $produitId;
                continue;
            }
            $total += (float) $quantite * $cout;
        }

        $noms = $sans === [] ? [] : Product::withTrashed()->whereKey($sans)->orderBy('name')->pluck('name')->all();

        return [round($total, 2), $noms];
    }

    /**
     * Coût unitaire par produit : moyenne pondérée de ses lignes d'approvisionnement (prix_achat = prix total de la ligne),
     * à défaut le prix d'achat du produit.
     *
     * @param  list<int>  $produitIds
     * @return array<int, float>
     */
    public static function coutsUnitaires(array $produitIds): array
    {
        $approvisionnes = StockMovement::query()
            ->whereIn('product_id', $produitIds)
            ->whereNotNull('approvisionnement_id')
            ->whereHas('approvisionnement')
            ->whereNotNull('prix_achat')
            ->where('quantite', '>', 0)
            ->groupBy('product_id')
            ->selectRaw('product_id, SUM(prix_achat) as total, SUM(quantite) as quantite')
            ->get()
            ->mapWithKeys(fn ($l) => [(int) $l->product_id => (float) $l->total / (float) $l->quantite]);

        $prixProduits = Product::withTrashed()
            ->whereKey($produitIds)
            ->whereNotNull('prix_achat')
            ->where('prix_achat', '>', 0)
            ->pluck('prix_achat', 'id');

        $couts = [];
        foreach ($produitIds as $id) {
            if (isset($approvisionnes[$id])) {
                $couts[$id] = $approvisionnes[$id];
            } elseif (isset($prixProduits[$id])) {
                $couts[$id] = (float) $prixProduits[$id];
            }
        }

        return $couts;
    }
}
