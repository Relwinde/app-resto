<?php

namespace App\Livewire\Projets\Modals;

use App\Models\Caisse;
use App\Models\Facture;
use App\Services\Projets\Facturation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use RuntimeException;
use App\Services\Notifications\Alertes;

/** Enregistre l'unique règlement d'une facture émise. */
class EncaisserFacture extends ModalComponent
{
    public int $factureId = 0;

    public string $mode_paiement = 'virement';
    public string $reference     = '';
    public string $paye_le       = '';

    public function mount(int $factureId): void
    {
        Gate::authorize('Facturer Projet');
        $this->factureId = Facture::findOrFail($factureId)->id;
        $this->paye_le   = today()->toDateString();
    }

    public function encaisser(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');

        $this->validate([
            'mode_paiement' => ['required', Rule::in(array_keys(Facture::MODES))],
            'reference'     => ['nullable', 'string', 'max:255'],
            'paye_le'       => ['required', 'date', 'before_or_equal:today'],
        ], [
            'paye_le.before_or_equal' => 'La date du règlement ne peut pas être dans le futur.',
        ]);

        try {
            $facturation->encaisser($facture = Facture::findOrFail($this->factureId), $this->mode_paiement, trim($this->reference) ?: null, $this->paye_le);
        } catch (RuntimeException $e) {
            $this->addError('mode_paiement', $e->getMessage());
            return;
        }

        Alertes::factureReglee($facture->refresh());

        $this->dispatch('facture-reglee');
        $this->dispatch('notify', message: 'Règlement enregistré.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.projets.modals.encaisser-facture', [
            'facture'        => Facture::with('partenaire:id,nom')->find($this->factureId),
            'sessionOuverte' => Caisse::sessionOuverte(),
        ]);
    }
}
