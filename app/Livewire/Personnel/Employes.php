<?php

namespace App\Livewire\Personnel;

use App\Models\Employe;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Employes extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statut = 'actif';
    public string $type   = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        Gate::authorize('Supprimer Employé');

        $employe = Employe::withCount(['paies', 'avances'])->find($id);
        if (! $employe) {
            return;
        }

        if ($employe->paies_count > 0 || $employe->avances_count > 0) {
            $this->dispatch('notify', message: "{$employe->nom_complet} a des paies ou des avances : marquez-le plutôt comme parti.", type: 'error');
            return;
        }

        $employe->delete();
        $this->dispatch('notify', message: 'Employé supprimé.', type: 'success');
    }

    #[On('employe-enregistre')]
    public function render()
    {
        Gate::authorize('Voir Personnel');

        $employes = Employe::query()
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->type !== '', fn ($q) => $q->where('type_remuneration', $this->type))
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('nom', 'like', "%{$this->search}%")
                      ->orWhere('prenom', 'like', "%{$this->search}%")
                      ->orWhere('matricule', 'like', "%{$this->search}%")
                      ->orWhere('poste', 'like', "%{$this->search}%")
                      ->orWhere('telephone', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('nom')->orderBy('prenom')
            ->paginate(15);

        return view('livewire.personnel.employes', [
            'employes'   => $employes,
            'pageHeader' => [
                'title'       => 'Employés',
                'subtitle'    => 'Fiches du personnel',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Personnel'],
                    ['label' => 'Employés'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Employés']);
    }
}
