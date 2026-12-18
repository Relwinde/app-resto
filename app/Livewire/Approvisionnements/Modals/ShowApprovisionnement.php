<?php

namespace App\Livewire\Approvisionnements\Modals;

use App\Models\Approvisionnement;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;

class ShowApprovisionnement extends ModalComponent
{
    public Approvisionnement $approvisionnement;

    /** Après un règlement fait depuis cette fenêtre : statut et liste des règlements à jour. */
    #[On('approvisionnement-regle')]
    public function rafraichir(): void
    {
        $this->approvisionnement->refresh()->unsetRelation('reglements');
    }

    public function render()
    {
        $this->approvisionnement->loadMissing(['lignes.product', 'fournisseur', 'caisse', 'user', 'files', 'reglements.caisse', 'reglements.user']);
        return view('livewire.approvisionnements.modals.show-approvisionnement');
    }
}
