<?php

namespace App\Livewire\Personnel;

use App\Livewire\Concerns\Exportable;
use App\Models\Conge;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\Notifications\Alertes;

class Conges extends Component
{
    use Exportable;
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
        Alertes::congeTraite($conge);
        $this->dispatch('notify', message: 'Demande annulée.', type: 'success');
    }

    #[On('conge-enregistre')]
    public function render()
    {
        Gate::authorize('Voir Congés');

        $conges = $this->requete()
            ->with(['employe' => fn ($q) => $q->withTrashed(), 'demandePar:id,name', 'traitePar:id,name'])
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

    /** Congés selon la recherche et le statut (liste et export). */
    private function requete(): Builder
    {
        return Conge::query()
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->search !== '', fn ($q) => $q->whereHas('employe', fn ($e) => $e->where(fn ($n) => $n
                ->where('nom', 'like', "%{$this->search}%")->orWhere('prenom', 'like', "%{$this->search}%"))))
            ->latest('date_debut')
            ->latest('id');
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Congés');

        $lignes = $this->requete()
            ->with(['employe' => fn ($q) => $q->withTrashed(), 'demandePar:id,name', 'traitePar:id,name'])
            ->lazy(500)
            ->map(fn (Conge $c) => [
                $c->employe?->nom_complet,
                Conge::TYPES[$c->type] ?? $c->type,
                $c->date_debut,
                $c->date_fin,
                (float) $c->nb_jours,
                $c->motif,
                Conge::STATUTS[$c->statut][0] ?? $c->statut,
                $c->demandePar?->name,
                $c->traitePar?->name,
                $c->traite_le,
                $c->note_decision,
            ]);

        return new Export('Congés et absences', [
            new Tableau([
                'Employé'   => 'texte',
                'Type'      => 'texte',
                'Du'        => 'date',
                'Au'        => 'date',
                'Jours'     => 'nombre',
                'Motif'     => 'texte',
                'Statut'    => 'texte',
                'Demandé par' => 'texte',
                'Traité par'  => 'texte',
                'Traité le'   => 'dateheure',
                'Décision'    => 'texte',
            ], $lignes, sommer: ['Jours']),
        ], Export::filtres([
            'Recherche' => $this->search,
            'Statut'    => Conge::STATUTS[$this->statut][0] ?? null,
        ]));
    }
}
