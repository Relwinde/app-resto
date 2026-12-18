<?php

namespace App\Livewire\Utilisateurs;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Utilisateurs extends Component
{
    use WithPagination;

    /** Dans l'URL (?recherche=) : la recherche globale du header ouvre la liste filtrée. */
    #[Url(as: 'recherche', except: '')]
    public string $search = '';

    public function updatingSearch(): void { $this->resetPage(); }

    public function clear_search(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Gate::authorize('Supprimer Utilisateur');

        if ($id === auth()->id()) {
            return;
        }

        User::find($id)?->delete();
        $this->dispatch('utilisateur-deleted');
    }

    #[On('utilisateur-created')]
    #[On('utilisateur-updated')]
    #[On('utilisateur-deleted')]
    public function render()
    {
        Gate::authorize('Voir Utilisateurs');

        $utilisateurs = User::with('roles')
            ->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%");
            })
            ->orderBy('name')
            ->paginate(15);

        $pageHeader = [
            'title'       => 'Utilisateurs',
            'subtitle'    => 'Gestion des utilisateurs',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Utilisateurs'],
            ],
        ];

        return view('livewire.utilisateurs.utilisateurs', compact('utilisateurs', 'pageHeader'))
            ->layout('components.layouts.app', ['title' => 'Utilisateurs']);
    }
}
