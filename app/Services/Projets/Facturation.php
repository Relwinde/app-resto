<?php

namespace App\Services\Projets;

use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Facture;
use App\Models\Projet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cycle de vie de la facture d'un projet.
 *
 * Brouillon (lignes modifiables) → émise (numéro FAC-AAAA-NNNN attribué) → payée (un seul règlement).
 * HT = Σ lignes ; TVA = HT × taux, arrondie au franc ; TTC = HT + TVA.
 * Règlement en espèces ou mobile money : mouvement « facture » dans la caisse du même type.
 * Virement ou chèque : enregistré sur la facture, sans mouvement de caisse.
 */
class Facturation
{
    public function creerBrouillon(Projet $projet): Facture
    {
        return DB::transaction(function () use ($projet) {
            $projet = Projet::lockForUpdate()->findOrFail($projet->id);

            if ($projet->statut === 'annule') {
                throw new RuntimeException('Un projet annulé ne peut pas être facturé.');
            }
            if ($projet->factureActive()->exists()) {
                throw new RuntimeException('Ce projet a déjà une facture : annulez-la pour en créer une nouvelle.');
            }

            return $projet->factures()->create([
                'partenaire_id' => $projet->partenaire_id,
                'objet'         => $projet->nom,
                'taux_tva'      => (float) Boutique::current()->taux_tva,
                'statut'        => 'brouillon',
                'cree_par'      => auth()->id(),
            ]);
        });
    }

    /** @param array{objet: string, taux_tva: float|string, date_echeance?: ?string, note?: ?string} $entete */
    public function modifierEntete(Facture $facture, array $entete): void
    {
        $this->exigerBrouillon($facture);

        $facture->update([
            'objet'         => $entete['objet'],
            'taux_tva'      => $entete['taux_tva'],
            'date_echeance' => ($entete['date_echeance'] ?? null) ?: null,
            'note'          => ($entete['note'] ?? null) ?: null,
        ]);

        $this->recalculer($facture);
    }

    public function ajouterLigne(Facture $facture, string $designation, float $quantite, float $prixUnitaire): void
    {
        $this->exigerBrouillon($facture);

        $facture->lignes()->create([
            'designation'   => $designation,
            'quantite'      => $quantite,
            'prix_unitaire' => $prixUnitaire,
            'montant'       => round($quantite * $prixUnitaire, 2),
            'ordre'         => (int) $facture->lignes()->max('ordre') + 1,
        ]);

        $this->recalculer($facture);
    }

    /** Corrige une ligne du brouillon ; elle garde sa place (ordre inchangé). */
    public function modifierLigne(Facture $facture, int $ligneId, string $designation, float $quantite, float $prixUnitaire): void
    {
        $this->exigerBrouillon($facture);

        $ligne = $facture->lignes()->whereKey($ligneId)->first()
            ?? throw new RuntimeException('Cette ligne n\'existe plus.');

        $ligne->update([
            'designation'   => $designation,
            'quantite'      => $quantite,
            'prix_unitaire' => $prixUnitaire,
            'montant'       => round($quantite * $prixUnitaire, 2),
        ]);

        $this->recalculer($facture);
    }

    public function supprimerLigne(Facture $facture, int $ligneId): void
    {
        $this->exigerBrouillon($facture);

        $facture->lignes()->whereKey($ligneId)->delete();
        $this->recalculer($facture);
    }

    public function recalculer(Facture $facture): void
    {
        $ht  = (float) $facture->lignes()->sum('montant');
        $tva = round($ht * (float) $facture->taux_tva / 100);

        $facture->update([
            'total_ht'    => $ht,
            'montant_tva' => $tva,
            'total_ttc'   => $ht + $tva,
        ]);
    }

    /** Émet la facture : elle n'est plus modifiable et reçoit son numéro définitif. */
    public function emettre(Facture $facture, ?string $dateEmission = null): void
    {
        DB::transaction(function () use ($facture, $dateEmission) {
            $facture = Facture::lockForUpdate()->findOrFail($facture->id);
            $this->exigerBrouillon($facture);

            if (! $facture->lignes()->exists()) {
                throw new RuntimeException('Ajoutez au moins une ligne avant d\'émettre la facture.');
            }
            $this->recalculer($facture);
            if ((float) $facture->total_ttc <= 0) {
                throw new RuntimeException('Le montant de la facture doit être supérieur à zéro.');
            }

            $date = $dateEmission ? now()->parse($dateEmission) : now();

            $facture->update([
                'numero'        => $this->prochainNumero((int) $date->format('Y')),
                'date_emission' => $date->toDateString(),
                'statut'        => 'emise',
                'emise_par'     => auth()->id(),
            ]);
        });
    }

    /** Enregistre l'unique règlement de la facture. */
    public function encaisser(Facture $facture, string $mode, ?string $reference, string $payeLe): void
    {
        if (! array_key_exists($mode, Facture::MODES)) {
            throw new RuntimeException('Mode de règlement invalide.');
        }

        DB::transaction(function () use ($facture, $mode, $reference, $payeLe) {
            $facture = Facture::lockForUpdate()->findOrFail($facture->id);

            if (! $facture->estEmise()) {
                throw new RuntimeException('Seule une facture émise et non réglée peut être encaissée.');
            }

            $caisseId = null;

            if (in_array($mode, Facture::MODES_CAISSE, true)) {
                if (! Caisse::sessionOuverte()) {
                    throw new RuntimeException('Aucune session de caisse ouverte : impossible d\'encaisser en '.Facture::MODES[$mode].'.');
                }

                $caisse = Caisse::where('type', $mode)->where('statut', 'active')->lockForUpdate()->first();
                if (! $caisse) {
                    throw new RuntimeException('Aucune caisse '.Facture::MODES[$mode].' active.');
                }

                $caisse->encaisserFacture($facture, $reference);
                $caisseId = $caisse->id;
            }

            $facture->update([
                'statut'        => 'payee',
                'mode_paiement' => $mode,
                'reference'     => $reference ?: null,
                'paye_le'       => $payeLe,
                'paye_par'      => auth()->id(),
                'caisse_id'     => $caisseId,
            ]);
        });
    }

    /** Annule un brouillon ou une facture émise non réglée. Le numéro est conservé (pas de trou). */
    public function annuler(Facture $facture): void
    {
        if ($facture->estPayee()) {
            throw new RuntimeException('Une facture réglée ne peut pas être annulée.');
        }
        if ($facture->estAnnulee()) {
            throw new RuntimeException('Cette facture est déjà annulée.');
        }

        $facture->update(['statut' => 'annulee']);
    }

    /** FAC-AAAA-NNNN, continu sur l'année (factures annulées comprises). Appelé dans une transaction. */
    private function prochainNumero(int $annee): string
    {
        $prefixe = 'FAC-'.$annee.'-';

        $dernier = Facture::withTrashed()
            ->where('numero', 'like', $prefixe.'%')
            ->lockForUpdate()
            ->orderByDesc('numero')
            ->value('numero');

        $suivant = $dernier ? (int) substr($dernier, strlen($prefixe)) + 1 : 1;

        return $prefixe.sprintf('%04d', $suivant);
    }

    private function exigerBrouillon(Facture $facture): void
    {
        if (! $facture->refresh()->estBrouillon()) {
            throw new RuntimeException('Cette facture est émise : elle n\'est plus modifiable.');
        }
    }
}
