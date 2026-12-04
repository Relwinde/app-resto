<?php

namespace App\Livewire\Projets;

use App\Livewire\Concerns\Exportable;
use App\Models\Facture;
use App\Models\Partenaire;
use App\Models\Projet;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Projets extends Component
{
    use Exportable;
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    #[Url(as: 'partenaire')]
    public string $partenaire = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'partenaire'], true)) {
            $this->resetPage();
        }
    }

    #[On('projet-enregistre')]
    public function render()
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);

        return view('livewire.projets.projets', [
            'projets'     => $this->requete()->with(['partenaire:id,nom', 'factureActive'])->paginate(15),
            'partenaires' => Partenaire::orderBy('nom')->get(['id', 'nom']),
            'pageHeader'  => [
                'title'       => 'Projets',
                'subtitle'    => 'Activités hors exploitation, facturées aux partenaires',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Projets'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Projets']);
    }

    /** Projets selon la recherche et les filtres (liste et export), avec leurs dépenses payées. */
    private function requete(): Builder
    {
        return Projet::query()
            ->withSum(['depenses as depenses_payees' => fn ($q) => $q->where('statut', 'paye')], 'montant')
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->partenaire !== '', fn ($q) => $q->where('partenaire_id', $this->partenaire))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('numero', 'like', "%{$this->search}%")
                ->orWhere('nom', 'like', "%{$this->search}%")
                ->orWhereHas('partenaire', fn ($p) => $p->where('nom', 'like', "%{$this->search}%"))))
            ->orderByDesc('date_debut')
            ->orderByDesc('id');
    }

    protected function export(): Export
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);

        $lignes = $this->requete()
            ->with(['partenaire:id,nom', 'factureActive'])
            ->lazy(500)
            ->map(function (Projet $p) {
                $facture  = $p->factureActive;
                $factureHt = $facture && ! $facture->estBrouillon() ? (float) $facture->total_ht : 0.0;

                return [
                    $p->numero,
                    $p->nom,
                    $p->partenaire?->nom,
                    $p->date_debut,
                    $p->date_fin,
                    Projet::STATUTS[$p->statut][0] ?? $p->statut,
                    $p->budget !== null ? (float) $p->budget : null,
                    (float) $p->depenses_payees,
                    $facture?->numero,
                    $facture ? (Facture::STATUTS[$facture->statut][0] ?? $facture->statut) : null,
                    $factureHt,
                    $facture && ! $facture->estBrouillon() ? (float) $facture->total_ttc : 0.0,
                    $factureHt - (float) $p->depenses_payees,
                ];
            });

        return new Export('Projets', [
            new Tableau([
                'N°'              => 'texte',
                'Projet'          => 'texte',
                'Partenaire'      => 'texte',
                'Début'           => 'date',
                'Fin'             => 'date',
                'Statut'          => 'texte',
                'Budget'          => 'montant',
                'Dépenses payées' => 'montant',
                'Facture'         => 'texte',
                'État facture'    => 'texte',
                'Facturé HT'      => 'montant',
                'Facturé TTC'     => 'montant',
                'Marge'           => 'montant',
            ], $lignes, sommer: ['Budget', 'Dépenses payées', 'Facturé HT', 'Facturé TTC', 'Marge']),
        ], Export::filtres([
            'Recherche'  => $this->search,
            'Statut'     => Projet::STATUTS[$this->statut][0] ?? null,
            'Partenaire' => $this->partenaire !== '' ? Partenaire::withTrashed()->find($this->partenaire)?->nom : null,
        ]));
    }
}
