<?php

namespace App\Livewire\Caisses\Modals;

use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Commande;
use App\Services\Caisse\EncaissementCommande;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;
use RuntimeException;

class EncaisserCommande extends ModalComponent
{
    public Commande $commande;

    /** especes, mobile_money ou mixte (une part de chaque). */
    public string $mode_paiement    = 'especes';
    public string $montant_recu     = '';
    public string $montant_mobile   = '';
    public string $reference_mobile = '';
    public string $note             = '';

    /** pourcentage ou montant */
    public string $remise_type   = 'pourcentage';
    public string $remise_valeur = '';

    public function mount(): void
    {
        if (! Caisse::sessionOuverte()) {
            $this->dispatch('notify', message: 'Aucune session de caisse ouverte.', type: 'error');
            $this->closeModal();
            return;
        }
        Gate::authorize('Encaisser Commande');
        $this->commande->loadMissing(['items.produit', 'caisse']);
    }

    /** Bouton « Montant exact » : le client donne exactement la part à payer en espèces (remise comprise). */
    public function montantExact(): void
    {
        $this->montant_recu = (string) round($this->montants()['partEspeces'], 2);
    }

    public function updatedRemiseType(): void
    {
        $this->remise_valeur = '';
    }

    public function render()
    {
        return view('livewire.caisses.modals.encaisser-commande', $this->montants() + [
            'remiseMax' => (float) Boutique::current()->remise_max_pourcentage,
        ]);
    }

    public function encaisser(EncaissementCommande $service): void
    {
        Gate::authorize('Encaisser Commande');

        if (! Caisse::sessionOuverte()) {
            $this->dispatch('notify', message: 'Aucune session de caisse ouverte.', type: 'error');
            $this->closeModal();
            return;
        }

        $m = $this->montants();

        $rules = [
            'mode_paiement'    => ['required', 'in:especes,mobile_money,mixte'],
            'reference_mobile' => ['nullable', 'string', 'max:100'],
            'note'             => ['nullable', 'string', 'max:255'],
        ];

        if ($this->remise_valeur !== '' && Gate::allows('Appliquer Remise')) {
            $rules['remise_valeur'] = ['nullable', 'numeric', 'min:0'];
            if ($this->remise_type === 'pourcentage') {
                $rules['remise_valeur'][] = 'max:100';
            }
        }

        if ($this->mode_paiement === 'mixte') {
            $rules['montant_mobile'] = ['required', 'numeric', 'gt:0', 'lt:' . $m['net']];
        }

        if ($m['partEspeces'] > 0) {
            $rules['montant_recu'] = ['required', 'numeric', 'min:' . $m['partEspeces']];
        }

        $this->validate($rules, [
            'montant_recu.required'   => 'Le montant reçu est obligatoire.',
            'montant_recu.min'        => 'Le montant reçu est insuffisant (minimum ' . $this->fcfa($m['partEspeces']) . ' FCFA).',
            'montant_mobile.required' => 'Indiquez la part payée en Mobile Money.',
            'montant_mobile.gt'       => 'La part Mobile Money doit être supérieure à 0.',
            'montant_mobile.lt'       => 'La part Mobile Money doit être inférieure au net à payer (' . $this->fcfa($m['net']) . ' FCFA). Sinon, choisissez « Mobile Money ».',
            'remise_valeur.max'       => 'Une remise ne peut pas dépasser 100 %.',
        ]);

        $parts = [];
        if ($m['partEspeces'] > 0) {
            $parts['especes'] = ['montant' => $m['partEspeces'], 'montant_recu' => (float) $this->montant_recu];
        }
        if ($m['partMobile'] > 0) {
            $parts['mobile_money'] = ['montant' => $m['partMobile'], 'reference_mobile' => $this->reference_mobile];
        }

        try {
            $service->encaisser(
                $this->commande,
                ['type' => $this->remise_type, 'valeur' => $this->valeurRemise()],
                $parts,
                $this->note ?: null,
            );
        } catch (RuntimeException $e) {
            $this->addError('paiement', $e->getMessage());
            return;
        }

        $this->dispatch('commande-encaissee');
        $this->closeModal();
    }

    /**
     * Sous-total, remise, net et répartition par mode, recalculés à chaque saisie.
     *
     * @return array{brut: float, remise: float, net: float, partEspeces: float, partMobile: float, monnaie: float}
     */
    private function montants(): array
    {
        $brut   = (float) $this->commande->montant_total;
        $remise = min($brut, EncaissementCommande::montantRemise($brut, $this->remise_type, $this->valeurRemise()));
        $net    = $brut - $remise;

        [$partEspeces, $partMobile] = match ($this->mode_paiement) {
            'mobile_money' => [0.0, $net],
            'mixte'        => [
                max(0, $net - min($net, (float) $this->montant_mobile)),
                min($net, max(0, (float) $this->montant_mobile)),
            ],
            default        => [$net, 0.0],
        };

        $monnaie = $partEspeces > 0 && is_numeric($this->montant_recu)
            ? max(0, (float) $this->montant_recu - $partEspeces)
            : 0.0;

        return compact('brut', 'remise', 'net', 'partEspeces', 'partMobile', 'monnaie');
    }

    /** La remise saisie n'est prise en compte que pour qui a le droit d'en faire. */
    private function valeurRemise(): float
    {
        return Gate::allows('Appliquer Remise') && is_numeric($this->remise_valeur)
            ? max(0, (float) $this->remise_valeur)
            : 0.0;
    }

    private function fcfa(float $montant): string
    {
        return number_format($montant, 0, ',', ' ');
    }
}
