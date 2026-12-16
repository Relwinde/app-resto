<?php

namespace App\Livewire\Produits;

use App\Livewire\Concerns\Exportable;
use App\Models\Product;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Produits extends Component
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
        Gate::authorize('Supprimer Produit');
        $produit = Product::find($id);
        if ($produit) {
            $produit->delete();
            $this->dispatch('produit-deleted');
        }
    }

    #[On('produit-created')]
    #[On('produit-updated')]
    #[On('produit-deleted')]
    public function render()
    {
        Gate::authorize('Voir Produits');

        $produits = $this->requete()->with('category')->paginate(10);

        $pageHeader = [
            'title'       => 'Produits',
            'subtitle'    => 'Liste des produits',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Produits'],
            ],
        ];

        return view('livewire.produits.produits', [
            'produits'   => $produits,
            'pageHeader' => $pageHeader,
        ])->layout('components.layouts.app', ['title' => 'Produits']);
    }

    /** Produits selon la recherche (liste, export et étiquettes) : par nom ou par code-barres. */
    private function requete(): Builder
    {
        return self::recherche($this->search);
    }

    public static function recherche(string $terme): Builder
    {
        return Product::query()
            ->where(fn (Builder $q) => $q->where('name', 'like', "%{$terme}%")->orWhere('code', 'like', "%{$terme}%"))
            ->orderBy('name')
            ->orderBy('id');
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Produits');

        // Stock : même règle que Product::stock_actuel (entrées et sorties de stock − ventes payées), en une requête.
        $lignes = $this->requete()
            ->with('category:id,name')
            ->withSum('stockMovements as entrees', 'quantite')
            ->withSum(['commandeItems as vendus' => fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('statut', 'payee'))], 'quantite')
            ->lazy(500)
            ->map(function (Product $p) {
                $stock  = $p->is_suppliable ? (float) $p->entrees - (float) $p->vendus : null;
                $valeur = $stock !== null && $p->prix_achat !== null ? max($stock, 0) * (float) $p->prix_achat : null;

                return [
                    $p->code,
                    $p->name,
                    $p->category?->name,
                    $p->unite,
                    $p->prix_achat !== null ? (float) $p->prix_achat : null,
                    (float) $p->prix_vente,
                    $p->is_suppliable ? 'Oui' : 'Non',
                    $stock,
                    $valeur,
                ];
            });

        return new Export('Produits', [
            new Tableau([
                'Code'              => 'texte',
                'Produit'           => 'texte',
                'Catégorie'         => 'texte',
                'Unité'             => 'texte',
                "Prix d'achat"      => 'montant',
                'Prix de vente'     => 'montant',
                'Suivi en stock'    => 'texte',
                'Stock'             => 'nombre',
                'Valeur du stock'   => 'montant',
            ], $lignes, sommer: ['Valeur du stock']),
        ], Export::filtres(['Recherche' => $this->search]));
    }
}
