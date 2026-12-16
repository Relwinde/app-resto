<?php

namespace App\Livewire\Dashboard\Modals;

use App\Models\Fournisseur;
use App\Support\Reapprovisionnement;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;

/**
 * Message WhatsApp de réapprovisionnement (produits épuisés et en stock bas) pour un fournisseur.
 * Le message est prérempli à partir du modèle des Paramètres, puis modifiable avant d'ouvrir WhatsApp.
 */
class CommanderWhatsapp extends ModalComponent
{
    public $fournisseur_id = '';
    public string $numero  = '';
    public string $message = '';

    public function mount(): void
    {
        Gate::authorize('Voir Produits');

        // Présélection : le fournisseur qui livre habituellement ces produits, s'il a un numéro.
        $produits = Reapprovisionnement::produits();
        $habituel = Reapprovisionnement::fournisseurHabituel($produits['epuises']->concat($produits['bas']));
        if ($habituel && Reapprovisionnement::numeroWhatsApp($habituel->phone)) {
            $this->fournisseur_id = $habituel->id;
        }

        $this->preparer();
    }

    /** Changer de fournisseur réécrit le message (nom dans « Bonjour … ») et le numéro. */
    public function updatedFournisseurId(): void
    {
        $this->preparer();
    }

    public function render()
    {
        $produits = Reapprovisionnement::produits();

        return view('livewire.dashboard.modals.commander-whatsapp', [
            'fournisseurs' => Fournisseur::orderBy('name')->get(['id', 'name', 'phone']),
            'nbEpuises'    => $produits['epuises']->count(),
            'nbBas'        => $produits['bas']->count(),
        ]);
    }

    private function preparer(): void
    {
        $fournisseur = $this->fournisseur_id ? Fournisseur::find($this->fournisseur_id) : null;

        $this->numero  = Reapprovisionnement::numeroWhatsApp($fournisseur?->phone) ?? '';
        $this->message = Reapprovisionnement::message($fournisseur, Reapprovisionnement::produits());
    }
}
