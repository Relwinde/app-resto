<?php

namespace App\Livewire\Approvisionnements\Modals;

use App\Models\Approvisionnement;
use App\Models\Fournisseur;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;

class EditApprovisionnement extends ModalComponent
{
    public Approvisionnement $approvisionnement;

    public $fournisseur_id = '';
    public $note           = '';
    public $date_echeance  = '';

    public array $lignes = []; // [ ['id' => 12, 'nom_produit' => ..., 'unite' => ..., 'quantite' => ..., 'prix_achat' => ..., 'date_peremption' => ..., 'numero_lot' => ...], ... ]

    public function mount(): void
    {
        Gate::authorize('Modifier Approvisionnement');

        $this->approvisionnement->loadMissing('lignes.product');

        $this->fournisseur_id = $this->approvisionnement->fournisseur_id;
        $this->note           = $this->approvisionnement->note;
        $this->date_echeance  = (string) $this->approvisionnement->date_echeance?->toDateString();

        $this->lignes = $this->approvisionnement->lignes->map(fn (StockMovement $ligne) => [
            'id'              => $ligne->id,
            'nom_produit'     => $ligne->product?->name,
            'unite'           => $ligne->product?->unite,
            'quantite'        => (string) $ligne->quantite,
            // Prix arrondi au franc (les anciennes saisies pouvaient avoir des centimes, ex. 54 999,88 → 55 000).
            'prix_achat'      => $ligne->prix_achat !== null ? (string) (int) round((float) $ligne->prix_achat) : '',
            'date_peremption' => $ligne->date_peremption?->format('Y-m-d'),
            'numero_lot'      => $ligne->numero_lot,
        ])->all();
    }

    #[On('fournisseur-created')]
    public function fournisseurCree(int $id): void
    {
        $this->fournisseur_id = $id;
    }

    public function render()
    {
        return view('livewire.approvisionnements.modals.edit-approvisionnement', [
            'fournisseurs' => Fournisseur::orderBy('name')->get(),
        ]);
    }

    public function save(): void
    {
        Gate::authorize('Modifier Approvisionnement');

        $this->validate(
            [
                'fournisseur_id'               => ['nullable', 'exists:fournisseurs,id'],
                'note'                          => ['nullable', 'string', 'max:500'],
                'date_echeance'                 => ['nullable', 'date'],
                'lignes.*.quantite'             => ['required', 'numeric', 'min:0.01'],
                // Francs entiers : le franc CFA n'a pas de centimes.
                'lignes.*.prix_achat'           => ['required', 'integer', 'min:1'],
                'lignes.*.date_peremption'      => ['nullable', 'date'],
                'lignes.*.numero_lot'           => ['nullable', 'string', 'max:100'],
            ],
            [
                'lignes.*.quantite.required'   => 'La quantité est obligatoire.',
                'lignes.*.quantite.min'        => 'La quantité doit être supérieure à 0.',
                'lignes.*.prix_achat.required' => 'Le prix total est obligatoire.',
                'lignes.*.prix_achat.min'      => 'Le prix total doit être supérieur à 0.',
                'lignes.*.prix_achat.integer'  => 'Le prix total doit être un nombre entier de francs (sans centimes).',
            ]
        );

        // Le total ne peut pas descendre sous ce qui a déjà été payé au fournisseur (une hausse augmente le reste dû).
        $nouveauTotal = round(collect($this->lignes)->sum(fn ($ligne) => (float) ($ligne['prix_achat'] ?: 0)), 2);
        $dejaPaye     = (float) $this->approvisionnement->montant_paye;
        if ($nouveauTotal < $dejaPaye) {
            $this->addError('lignes', 'Le nouveau total ('.number_format($nouveauTotal, 0, ',', ' ').' FCFA) est inférieur au montant déjà réglé ('
                .number_format($dejaPaye, 0, ',', ' ').' FCFA). Supprimez et ressaisissez l\'approvisionnement si nécessaire.');
            return;
        }

        foreach ($this->lignes as $ligne) {
            StockMovement::find($ligne['id'])?->update([
                'quantite'        => $ligne['quantite'],
                'prix_achat'      => $ligne['prix_achat'] ?: null,
                'date_peremption' => $ligne['date_peremption'] ?: null,
                'numero_lot'      => $ligne['numero_lot'] ?: null,
                'note'            => $this->note ?: null,
            ]);
        }

        $echeance = $this->date_echeance ?: null;

        $this->approvisionnement->update([
            'fournisseur_id'  => $this->fournisseur_id ?: null,
            'note'            => $this->note ?: null,
            'date_echeance'   => $echeance,
            // Nouvelle échéance : les alertes pourront repartir pour elle.
            'alerte_echeance' => $echeance === $this->approvisionnement->date_echeance?->toDateString()
                ? $this->approvisionnement->alerte_echeance
                : null,
        ]);

        // Volontaire : l'édition ne modifie jamais le solde de caisse, cf. décision produit —
        // seule la suppression déclenche un remboursement. Un total plus élevé augmente le reste à payer.
        $this->approvisionnement->recalculerTotal();

        $this->approvisionnement->refresh();
        $reste = $this->approvisionnement->reste_a_payer;

        $this->dispatch('notify', type: 'success', message: "Approvisionnement {$this->approvisionnement->numero} modifié."
            .($reste > 0 ? ' Reste à payer : '.number_format($reste, 0, ',', ' ').' FCFA.' : ''));
        $this->dispatch('approvisionnement-updated');
        $this->closeModal();
    }
}
