<?php

namespace App\Support\Comptabilite;

use App\Models\Approvisionnement;
use App\Models\Avance;
use App\Models\Caisse;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paie;
use App\Models\ReglementApprovisionnement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Journal comptable SYSCOHADA, calculé à la volée depuis les opérations (aucune écriture stockée).
 *
 * Chaque opération donne une écriture équilibrée (Σ débit = Σ crédit), comptes pris dans config/comptabilite.php :
 * ventes encaissées, factures émises et leurs règlements, approvisionnements (achat à crédit fournisseur) et
 * leurs règlements, dépenses payées, paies payées, avances, dépôts et retraits de caisse, solde initial et
 * écarts de caisse. Les approvisionnements supprimés sont ignorés (leurs paiement et remboursement s'annulent).
 */
final class Journal
{
    /**
     * Écritures datées dans la période (toutes celles jusqu'à $fin si $debut est null), dans l'ordre chronologique.
     *
     * @return Collection<int, array{date: CarbonImmutable, piece: string, libelle: string, lignes: list<array{compte: string, intitule: string, tiers: ?string, debit: float, credit: float}>}>
     */
    public static function ecritures(?CarbonImmutable $debut, CarbonImmutable $fin): Collection
    {
        $ecritures = collect();
        $ajouter   = function ($date, string $piece, string $libelle, array $lignes) use ($ecritures) {
            $lignes = array_values(array_filter($lignes, fn ($l) => round($l[1], 2) != 0.0 || round($l[2], 2) != 0.0));
            if ($lignes === []) {
                return;
            }
            $ecritures->push([
                'date'    => CarbonImmutable::parse($date),
                'piece'   => $piece,
                'libelle' => $libelle,
                'lignes'  => array_map(fn ($l) => [
                    'compte'   => $l[0],
                    'intitule' => self::intitule($l[0]),
                    'tiers'    => $l[3] ?? null,
                    'debit'    => round((float) $l[1], 2),
                    'credit'   => round((float) $l[2], 2),
                ], $lignes),
            ]);
        };

        // Filtre de période : colonne horodatée ou colonne date.
        $periode = function ($requete, string $colonne, bool $date = false) use ($debut, $fin) {
            $borneFin = $date ? $fin->toDateString() : $fin;
            if ($debut === null) {
                return $requete->where($colonne, '<=', $borneFin);
            }

            return $requete->whereBetween($colonne, [$date ? $debut->toDateString() : $debut, $borneFin]);
        };

        $op = fn (string $cle) => (string) config("comptabilite.operations.{$cle}");

        // Ventes encaissées (une écriture par encaissement : une commande payée en mixte en a deux).
        foreach ($periode(MouvementCaisse::with(['caisse:id,type', 'commande:id,numero'])->where('type', 'encaissement'), 'created_at')->get() as $m) {
            $ajouter($m->created_at, $m->commande?->numero ?? 'MVT-'.$m->id, 'Vente '.($m->commande?->numero ?? ''), [
                [self::tresorerie($m->caisse?->type), $m->montant, 0],
                [$op('ventes'), 0, $m->montant],
            ]);
        }

        // Dépôts et retraits de caisse.
        foreach ($periode(MouvementCaisse::with('caisse:id,type')->whereIn('type', ['depot', 'retrait']), 'created_at')->get() as $m) {
            $tresorerie = self::tresorerie($m->caisse?->type);
            $depot      = $m->type === 'depot';
            $ajouter($m->created_at, 'MVT-'.$m->id, ($depot ? 'Dépôt en caisse' : 'Retrait de caisse').($m->note ? ' — '.$m->note : ''), [
                [$depot ? $tresorerie : $op('virements_fonds'), $m->montant, 0],
                [$depot ? $op('virements_fonds') : $tresorerie, 0, $m->montant],
            ]);
        }

        // Factures émises (créance client) puis leurs règlements.
        foreach ($periode(Facture::with('partenaire:id,nom')->whereIn('statut', ['emise', 'payee']), 'date_emission', true)->get() as $f) {
            $ajouter($f->date_emission, $f->numero ?? 'FAC-'.$f->id, 'Facture '.$f->objet, [
                [$op('clients'), $f->total_ttc, 0, $f->partenaire?->nom],
                [$op('prestations'), 0, $f->total_ht],
                [$op('tva_collectee'), 0, $f->montant_tva],
            ]);
        }
        foreach ($periode(Facture::with('partenaire:id,nom')->where('statut', 'payee'), 'paye_le', true)->get() as $f) {
            $ajouter($f->paye_le, $f->numero ?? 'FAC-'.$f->id, 'Règlement facture '.$f->numero, [
                [self::tresorerie($f->mode_paiement), $f->total_ttc, 0],
                [$op('clients'), 0, $f->total_ttc, $f->partenaire?->nom],
            ]);
        }

        // Approvisionnements : achat (dette fournisseur) puis règlements (comptant, acompte, crédit).
        foreach ($periode(Approvisionnement::with('fournisseur:id,name')->where('montant_total', '>', 0), 'created_at')->get() as $a) {
            $ajouter($a->created_at, $a->numero, 'Achat '.$a->numero, [
                [$op('achats'), $a->montant_total, 0],
                [$op('fournisseurs'), 0, $a->montant_total, $a->fournisseur?->name],
            ]);
        }
        foreach ($periode(ReglementApprovisionnement::with('approvisionnement.fournisseur:id,name', 'caisse:id,type')->whereHas('approvisionnement'), 'paye_le', true)->get() as $r) {
            $mode = $r->caisse?->type ?? $r->mode_paiement;
            $ajouter($r->paye_le, $r->approvisionnement->numero, 'Règlement fournisseur '.$r->approvisionnement->numero, [
                [$op('fournisseurs'), $r->montant, 0, $r->approvisionnement->fournisseur?->name],
                [self::tresorerie($mode), 0, $r->montant],
            ]);
        }

        // Dépenses payées (depuis une caisse ou hors caisse).
        foreach ($periode(Depense::with('caisse:id,type')->where('statut', 'paye'), 'paye_le')->get() as $d) {
            $mode = $d->hors_caisse ? $d->mode_paiement : ($d->caisse?->type ?? $d->mode_paiement);
            $ajouter($d->paye_le, 'DEP-'.$d->id, 'Dépense : '.$d->motif, [
                [$op('charges_externes'), $d->montant, 0, $d->beneficiaire],
                [self::tresorerie($mode), 0, $d->montant],
            ]);
        }

        // Paies payées : charge = net versé + avances retenues (toujours équilibré).
        foreach ($periode(Paie::with('employe:id,nom,prenom')->where('statut', 'payee'), 'paye_le', true)->get() as $p) {
            $employe = $p->employe?->nom_complet;
            $ajouter($p->paye_le, $p->numero, 'Paie '.$p->numero.($employe ? ' — '.$employe : ''), [
                [$op('salaires'), (float) $p->net_a_payer + (float) $p->total_avances, 0, $employe],
                [$op('avances_personnel'), 0, $p->total_avances, $employe],
                [self::tresorerie($p->mode_paiement), 0, $p->net_a_payer],
            ]);
        }

        // Avances versées au personnel.
        foreach ($periode(Avance::with('employe:id,nom,prenom'), 'date', true)->get() as $av) {
            $employe = $av->employe?->nom_complet;
            $ajouter($av->date, 'AV-'.$av->id, 'Avance'.($employe ? ' — '.$employe : ''), [
                [$op('avances_personnel'), $av->montant, 0, $employe],
                [self::tresorerie($av->mode_paiement), 0, $av->montant],
            ]);
        }

        // Solde initial de chaque caisse et écarts entre mouvements successifs.
        foreach (Caisse::all() as $caisse) {
            self::soldeInitialEtEcarts($caisse, $debut, $fin, $ajouter, $op);
        }

        return $ecritures->sortBy(fn ($e) => $e['date']->format('Y-m-d H:i:s').'|'.$e['piece'])->values();
    }

    /**
     * Écritures de la période et soldes des comptes avant la période (pour le grand livre et la balance).
     *
     * @return array{ecritures: Collection, ouverture: array<string, float>}
     */
    public static function periode(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $toutes = self::ecritures(null, $fin);

        $ouverture = [];
        foreach ($toutes->filter(fn ($e) => $e['date']->lt($debut)) as $ecriture) {
            foreach ($ecriture['lignes'] as $ligne) {
                $ouverture[$ligne['compte']] = ($ouverture[$ligne['compte']] ?? 0) + $ligne['debit'] - $ligne['credit'];
            }
        }

        return [
            'ecritures' => $toutes->filter(fn ($e) => $e['date']->gte($debut))->values(),
            'ouverture' => $ouverture,
        ];
    }

    /**
     * Balance : par compte, solde d'ouverture, mouvements de la période et solde final.
     *
     * @return list<array{compte: string, intitule: string, ouverture: float, debit: float, credit: float, solde: float}>
     */
    public static function balance(Collection $ecritures, array $ouverture): array
    {
        $comptes = [];
        foreach ($ouverture as $compte => $solde) {
            $comptes[$compte] = ['ouverture' => $solde, 'debit' => 0.0, 'credit' => 0.0];
        }
        foreach ($ecritures as $ecriture) {
            foreach ($ecriture['lignes'] as $ligne) {
                $comptes[$ligne['compte']] ??= ['ouverture' => 0.0, 'debit' => 0.0, 'credit' => 0.0];
                $comptes[$ligne['compte']]['debit']  += $ligne['debit'];
                $comptes[$ligne['compte']]['credit'] += $ligne['credit'];
            }
        }
        ksort($comptes, SORT_STRING);

        $balance = [];
        foreach ($comptes as $compte => $c) {
            $balance[] = [
                'compte'    => (string) $compte,
                'intitule'  => self::intitule((string) $compte),
                'ouverture' => round($c['ouverture'], 2),
                'debit'     => round($c['debit'], 2),
                'credit'    => round($c['credit'], 2),
                'solde'     => round($c['ouverture'] + $c['debit'] - $c['credit'], 2),
            ];
        }

        return $balance;
    }

    public static function intitule(string $compte): string
    {
        return (string) (config("comptabilite.comptes.{$compte}") ?? $compte);
    }

    /** Compte de trésorerie d'un mode de paiement (ou du type d'une caisse). */
    public static function tresorerie(?string $mode): string
    {
        return (string) (config("comptabilite.tresorerie.{$mode}") ?? config('comptabilite.tresorerie.especes'));
    }

    /**
     * Solde d'une caisse avant son premier mouvement (contrepartie : capital) et écarts entre un mouvement
     * et le précédent (solde_avant ≠ solde_apres précédent), qui ne devraient pas exister.
     */
    private static function soldeInitialEtEcarts(Caisse $caisse, ?CarbonImmutable $debut, CarbonImmutable $fin, callable $ajouter, callable $op): void
    {
        $tresorerie = self::tresorerie($caisse->type);
        $dansPeriode = fn ($date) => ($debut === null || $date->gte($debut)) && $date->lte($fin);
        $precedent   = null;

        $mouvements = MouvementCaisse::where('caisse_id', $caisse->id)
            ->where('created_at', '<=', $fin)
            ->orderBy('created_at')->orderBy('id')
            ->get(['id', 'created_at', 'solde_avant', 'solde_apres']);

        foreach ($mouvements as $m) {
            $ecart = $precedent === null ? (float) $m->solde_avant : round((float) $m->solde_avant - (float) $precedent->solde_apres, 2);

            if ($ecart != 0.0 && $dansPeriode($m->created_at)) {
                if ($precedent === null) {
                    $ajouter($m->created_at, 'MVT-'.$m->id, 'Solde initial — '.$caisse->nom, [
                        [$tresorerie, max($ecart, 0), max(-$ecart, 0)],
                        [$op('solde_initial'), max(-$ecart, 0), max($ecart, 0)],
                    ]);
                } else {
                    $ajouter($m->created_at, 'MVT-'.$m->id, 'Écart de caisse — '.$caisse->nom, $ecart > 0
                        ? [[$tresorerie, $ecart, 0], [$op('produits_ecarts'), 0, $ecart]]
                        : [[$op('charges_ecarts'), -$ecart, 0], [$tresorerie, 0, -$ecart]]);
                }
            }

            $precedent = $m;
        }
    }
}
