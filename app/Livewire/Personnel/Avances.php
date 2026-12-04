<?php

namespace App\Livewire\Personnel;

use App\Livewire\Concerns\Exportable;
use App\Models\Avance;
use App\Models\Paie;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Avances extends Component
{
    use Exportable;
    use WithPagination;

    public string $statut = 'en_cours';
    public string $search = '';

    public function updating($name): void
    {
        if (in_array($name, ['statut', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function delete(int $id): void
    {
        Gate::authorize('Gérer Avances');

        $avance = Avance::find($id);
        if (! $avance || ! $avance->estSupprimable()) {
            $this->dispatch('notify', message: 'Cette avance est rattachée à une paie : elle ne peut plus être supprimée.', type: 'error');
            return;
        }

        $avance->delete();
        $this->dispatch('notify', message: 'Avance supprimée.', type: 'success');
    }

    #[On('avance-enregistree')]
    public function render()
    {
        Gate::authorize('Gérer Avances');

        $base = $this->requete();

        return view('livewire.personnel.avances', [
            'total'      => (float) (clone $base)->sum('montant'),
            'avances'    => $base->with(['employe' => fn ($q) => $q->withTrashed(), 'paie:id,numero,statut', 'creePar:id,name'])
                ->latest('date')->latest('id')->paginate(15),
            'pageHeader' => [
                'title'       => 'Avances sur salaire',
                'subtitle'    => 'Déduites automatiquement de la paie suivante',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Personnel'],
                    ['label' => 'Avances'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Avances']);
    }

    /** Avances selon la recherche et le statut (liste et export), sans tri. */
    private function requete(): Builder
    {
        return Avance::query()
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->search !== '', fn ($q) => $q->whereHas('employe', fn ($e) => $e->where(fn ($n) => $n
                ->where('nom', 'like', "%{$this->search}%")->orWhere('prenom', 'like', "%{$this->search}%"))));
    }

    protected function export(): Export
    {
        Gate::authorize('Gérer Avances');

        $lignes = $this->requete()
            ->with(['employe' => fn ($q) => $q->withTrashed(), 'paie:id,numero', 'creePar:id,name'])
            ->latest('date')->latest('id')
            ->lazy(500)
            ->map(fn (Avance $a) => [
                $a->date,
                $a->employe?->nom_complet,
                (float) $a->montant,
                $a->motif,
                Paie::MODES[$a->mode_paiement] ?? $a->mode_paiement,
                $a->reference,
                $a->statut === 'deduite' ? 'Déduite' : 'En cours',
                $a->paie?->numero,
                $a->creePar?->name,
            ]);

        return new Export('Avances sur salaire', [
            new Tableau([
                'Date'      => 'date',
                'Employé'   => 'texte',
                'Montant'   => 'montant',
                'Motif'     => 'texte',
                'Mode'      => 'texte',
                'Référence' => 'texte',
                'Statut'    => 'texte',
                'Paie'      => 'texte',
                'Saisie par' => 'texte',
            ], $lignes, sommer: ['Montant']),
        ], Export::filtres([
            'Recherche' => $this->search,
            'Statut'    => ['en_cours' => 'En cours', 'deduite' => 'Déduites'][$this->statut] ?? null,
        ]));
    }
}
