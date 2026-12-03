<?php

namespace App\Livewire\Personnel;

use App\Models\Conge;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Conges extends Component
{
    use WithPagination;

    public string $statut = 'en_attente';
    public string $search = '';

    public function updating($name): void
    {
        if (in_array($name, ['statut', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function annuler(int $id): void
    {
        Gate::authorize('Traiter Congé');

        $conge = Conge::find($id);
        if (! $conge || ! in_array($conge->statut, ['en_attente', 'approuve'], true)) {
            $this->dispatch('notify', message: 'Cette demande ne peut plus être annulée.', type: 'error');
            return;
        }

        $conge->annuler();
        $this->dispatch('notify', message: 'Demande annulée.', type: 'success');
    }

    #[On('conge-enregistre')]
    public function render()
    {
        Gate::authorize('Voir Congés');

        $conges = Conge::query()
            ->with(['employe' => fn ($q) => $q->withTrashed(), 'demandePar:id,name', 'traitePar:id,name'])
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->search !== '', fn ($q) => $q->whereHas('employe', fn ($e) => $e->where(fn ($n) => $n
                ->where('nom', 'like', "%{$this->search}%")->orWhere('prenom', 'like', "%{$this->search}%"))))
            ->latest('date_debut')
            ->paginate(15);

        return view('livewire.personnel.conges', [
            'conges'     => $conges,
            'pageHeader' => [
                'title'       => 'Congés et absences',
                'subtitle'    => 'Demandes et décisions',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Personnel'],
                    ['label' => 'Congés'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Congés']);
    }
}
