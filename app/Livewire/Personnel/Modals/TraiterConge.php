<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Conge;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

class TraiterConge extends ModalComponent
{
    public int $congeId = 0;
    public string $note = '';

    public function mount(int $congeId): void
    {
        Gate::authorize('Traiter Congé');
        $this->congeId = Conge::findOrFail($congeId)->id;
    }

    public function approuver(): void
    {
        $this->decider('approuver');
    }

    public function refuser(): void
    {
        $this->decider('refuser');
    }

    private function decider(string $decision): void
    {
        Gate::authorize('Traiter Congé');
        $this->validate(['note' => ['nullable', 'string', 'max:255']]);

        $conge = Conge::findOrFail($this->congeId);
        if ($conge->statut !== 'en_attente') {
            $this->dispatch('notify', message: 'Cette demande a déjà été traitée.', type: 'error');
            $this->closeModal();
            return;
        }

        $conge->{$decision}(trim($this->note) ?: null);
        Alertes::congeTraite($conge);

        $this->dispatch('conge-enregistre');
        $this->dispatch('notify', message: $decision === 'approuver' ? 'Congé approuvé.' : 'Demande refusée.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.personnel.modals.traiter-conge', [
            'conge' => Conge::with(['employe' => fn ($q) => $q->withTrashed()])->find($this->congeId),
        ]);
    }
}
