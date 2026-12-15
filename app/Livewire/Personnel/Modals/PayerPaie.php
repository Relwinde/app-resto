<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Paie;
use App\Services\Paie\CalculPaie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use RuntimeException;
use App\Services\Notifications\Alertes;

/** Enregistre le paiement d'une paie validée, hors caisse. */
class PayerPaie extends ModalComponent
{
    public int $paieId = 0;
    public string $mode_paiement = 'especes';
    public string $reference     = '';
    public string $paye_le       = '';

    public function mount(int $paieId): void
    {
        Gate::authorize('Payer Paie');
        $this->paieId  = Paie::findOrFail($paieId)->id;
        $this->paye_le = today()->toDateString();
    }

    public function payer(CalculPaie $calcul): void
    {
        Gate::authorize('Payer Paie');

        $this->validate([
            'mode_paiement' => ['required', Rule::in(array_keys(Paie::MODES))],
            'reference'     => ['nullable', 'string', 'max:255'],
            'paye_le'       => ['required', 'date', 'before_or_equal:today'],
        ], [
            'paye_le.before_or_equal' => 'La date de paiement ne peut pas être dans le futur.',
        ]);

        try {
            $calcul->payer($paie = Paie::findOrFail($this->paieId), [
                'mode_paiement' => $this->mode_paiement,
                'reference'     => trim($this->reference) ?: null,
                'paye_le'       => $this->paye_le,
            ]);
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
            $this->closeModal();
            return;
        }

        Alertes::paiePayee($paie);

        $this->dispatch('paie-modifiee');
        $this->dispatch('notify', message: 'Paiement enregistré.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.personnel.modals.payer-paie', [
            'paie' => Paie::with('employe')->find($this->paieId),
        ]);
    }
}
