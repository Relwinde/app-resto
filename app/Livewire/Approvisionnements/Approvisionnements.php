<?php

namespace App\Livewire\Approvisionnements;

use App\Livewire\Concerns\Exportable;
use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\StockMovement;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Approvisionnements extends Component
{
    use Exportable;
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function clear_search(): void
    {
        $this->search = '';
    }

    public function delete(int $id): void
    {
        Gate::authorize('Supprimer Approvisionnement');

        $appro = Approvisionnement::find($id);
        if (! $appro) {
            return;
        }

        DB::transaction(function () use ($appro) {
            if ($appro->caisse_id && (float) $appro->montant_total > 0) {
                $caisse = Caisse::find($appro->caisse_id);
                if ($caisse) {
                    $caisse->rembourser(
                        (float) $appro->montant_total,
                        "Remboursement suite à suppression de l'approvisionnement {$appro->numero}",
                        $appro->id
                    );
                }
            }

            $appro->delete(); // cascade sur les lignes stock_movements
        });

        $this->dispatch('approvisionnement-deleted');
    }

    #[On('approvisionnement-created')]
    #[On('approvisionnement-updated')]
    #[On('approvisionnement-deleted')]
    public function render()
    {
        Gate::authorize('Voir Approvisionnements');

        $approvisionnements = $this->requete()->with(['fournisseur', 'caisse', 'lignes.product'])->paginate(10);

        $pageHeader = [
            'title'       => 'Approvisionnements',
            'subtitle'    => 'Historique des entrées de stock',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Approvisionnements'],
            ],
        ];

        return view('livewire.approvisionnements.approvisionnements', [
            'approvisionnements' => $approvisionnements,
            'pageHeader'         => $pageHeader,
            'sessionOuverte'     => Caisse::sessionOuverte(),
        ])->layout('components.layouts.app', ['title' => 'Approvisionnements']);
    }

    /**
     * Approvisionnements selon la recherche (liste et export).
     * La recherche est groupée : sinon son orWhereHas faisait réapparaître des approvisionnements supprimés.
     */
    private function requete(): Builder
    {
        return Approvisionnement::query()
            ->when($this->search, fn ($query) => $query->where(fn ($q) => $q
                ->whereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('lignes.product', fn ($p) => $p->where('name', 'like', "%{$this->search}%"))))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    /** Une ligne par produit reçu. */
    protected function export(): Export
    {
        Gate::authorize('Voir Approvisionnements');

        $lignes = $this->requete()
            ->with(['fournisseur:id,name', 'caisse:id,nom', 'lignes.product' => fn ($q) => $q->withTrashed()])
            ->lazy(200)
            ->flatMap(fn (Approvisionnement $a) => $a->lignes->map(fn (StockMovement $l) => [
                $a->numero,
                $a->created_at,
                $a->fournisseur?->name,
                $l->product?->name,
                (float) $l->quantite,
                $l->product?->unite,
                $l->prix_achat !== null ? (float) $l->prix_achat : null,
                $l->prix_achat !== null ? (float) $l->quantite * (float) $l->prix_achat : null,
                $l->numero_lot,
                $l->date_peremption,
                $a->caisse?->nom,
            ]));

        return new Export('Approvisionnements', [
            new Tableau([
                'N°'           => 'texte',
                'Date'         => 'dateheure',
                'Fournisseur'  => 'texte',
                'Produit'      => 'texte',
                'Quantité'     => 'nombre',
                'Unité'        => 'texte',
                "Prix d'achat" => 'montant',
                'Montant'      => 'montant',
                'Lot'          => 'texte',
                'Péremption'   => 'date',
                'Payé par'     => 'texte',
            ], $lignes, sommer: ['Montant']),
        ], Export::filtres(['Recherche' => $this->search]));
    }
}
