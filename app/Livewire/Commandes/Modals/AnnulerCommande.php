<?php

namespace App\Livewire\Commandes\Modals;

use App\Models\Commande;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

class AnnulerCommande extends ModalComponent
{
    public Commande $commande;
    public string   $motif = '';

    public function render()
    {
        return view('livewire.commandes.modals.annuler-commande');
    }

    public function annuler(): void
    {
        Gate::authorize('Annuler Commande');

        if (! $this->commande->estModifiable()) {
            $this->addError('motif', 'Cette commande ne peut plus être annulée.');
            return;
        }

        $this->validate(
            ['motif' => ['nullable', 'string', 'max:500']],
        );

        $this->commande->update([
            'statut' => 'annulee',
            'note'   => $this->motif ?: $this->commande->note,
        ]);

        Alertes::commandeAnnulee($this->commande);

        $this->dispatch('commande-annulee');
        $this->closeModal();
    }
}
