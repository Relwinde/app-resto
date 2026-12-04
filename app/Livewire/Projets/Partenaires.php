<?php

namespace App\Livewire\Projets;

use App\Livewire\Concerns\Exportable;
use App\Models\Partenaire;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Partenaires extends Component
{
    use Exportable;
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Gate::authorize('Initier Projet');

        $partenaire = Partenaire::withCount('projets')->find($id);
        if (! $partenaire) {
            return;
        }

        if ($partenaire->projets_count > 0) {
            $this->dispatch('notify', message: "{$partenaire->nom} a des projets : il ne peut pas être supprimé.", type: 'error');
            return;
        }

        $partenaire->delete();
        $this->dispatch('notify', message: 'Partenaire supprimé.', type: 'success');
    }

    #[On('partenaire-enregistre')]
    public function render()
    {
        Gate::authorize('Initier Projet');

        return view('livewire.projets.partenaires', [
            'partenaires' => $this->requete()->paginate(15),
            'pageHeader'  => [
                'title'       => 'Partenaires',
                'subtitle'    => 'Structures clientes des projets',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Projets', 'url' => route('projets.index')],
                    ['label' => 'Partenaires'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Partenaires']);
    }

    /** Partenaires selon la recherche, avec leurs projets et le total facturé (factures émises ou réglées). */
    private function requete(): Builder
    {
        return Partenaire::query()
            ->withCount('projets')
            ->withSum(['factures as total_facture' => fn ($q) => $q->whereIn('statut', ['emise', 'payee'])], 'total_ttc')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nom', 'like', "%{$this->search}%")
                ->orWhere('contact_nom', 'like', "%{$this->search}%")
                ->orWhere('telephone', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->orderBy('nom')
            ->orderBy('id');
    }

    protected function export(): Export
    {
        Gate::authorize('Initier Projet');

        $lignes = $this->requete()->lazy(500)->map(fn (Partenaire $p) => [
            $p->nom,
            $p->contact_nom,
            $p->telephone,
            $p->email,
            $p->adresse,
            $p->ifu,
            $p->rccm,
            $p->regime_imposition,
            (float) $p->projets_count,
            (float) $p->total_facture,
        ]);

        return new Export('Partenaires', [
            new Tableau([
                'Nom'             => 'texte',
                'Contact'         => 'texte',
                'Téléphone'       => 'texte',
                'E-mail'          => 'texte',
                'Adresse'         => 'texte',
                'IFU'             => 'texte',
                'RCCM'            => 'texte',
                'Régime d\'imposition' => 'texte',
                'Projets'         => 'nombre',
                'Facturé (TTC)'   => 'montant',
            ], $lignes, sommer: ['Facturé (TTC)']),
        ], Export::filtres(['Recherche' => $this->search]));
    }
}
