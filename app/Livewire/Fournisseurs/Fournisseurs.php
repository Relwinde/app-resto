<?php

namespace App\Livewire\Fournisseurs;

use App\Models\Fournisseur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Fournisseurs extends Component
{
    use WithPagination;

    /** Dans l'URL (?recherche=) : la recherche globale du header ouvre la liste filtrée. */
    #[Url(as: 'recherche', except: '')]
    public string $search = '';

    /** Seulement les fournisseurs à qui il reste quelque chose à payer. */
    #[Url(as: 'dette', except: false)]
    public bool $avecDette = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAvecDette(): void
    {
        $this->resetPage();
    }

    public function clear_search(): void
    {
        $this->search = '';
    }

    public function delete(int $id): void
    {
        Gate::authorize('Supprimer Fournisseur');
        $fournisseur = Fournisseur::find($id);
        if ($fournisseur) {
            $fournisseur->delete();
            $this->dispatch('fournisseur-deleted');
        }
    }

    #[On('fournisseur-created')]
    #[On('fournisseur-updated')]
    #[On('fournisseur-deleted')]
    #[On('approvisionnement-regle')]
    public function render()
    {
        Gate::authorize('Voir Fournisseurs');

        // Dette : reste dû sur ses approvisionnements ; en retard : ceux dont l'échéance est passée.
        $fournisseurs = Fournisseur::withCount('stockMovements')
            ->withSum(['approvisionnements as dette' => fn ($q) => $q->avecReste()], DB::raw('montant_total - montant_paye'))
            ->withCount(['approvisionnements as en_retard' => fn ($q) => $q->echeanceDepassee()])
            ->where(function ($query) {
                $query->where('name', 'like', "%{$this->search}%")
                      ->orWhere('phone', 'like', "%{$this->search}%");
            })
            ->when($this->avecDette, fn ($q) => $q->whereHas('approvisionnements', fn ($a) => $a->avecReste()))
            ->orderBy('name')
            ->paginate(10);

        $pageHeader = [
            'title'       => 'Fournisseurs',
            'subtitle'    => 'Liste des fournisseurs',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Fournisseurs'],
            ],
        ];

        return view('livewire.fournisseurs.fournisseurs', [
            'fournisseurs' => $fournisseurs,
            'pageHeader'   => $pageHeader,
        ])->layout('components.layouts.app', ['title' => 'Fournisseurs']);
    }
}
