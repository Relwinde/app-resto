<?php

namespace App\Livewire\Pertes;

use App\Livewire\Concerns\Exportable;
use App\Models\Perte;
use App\Models\StockMovement;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class Pertes extends Component
{
    use Exportable;
    use WithPagination;

    public string $search = '';

    public array $motifs = [
        'perime' => 'Périmé',
        'casse'  => 'Casse / destruction accidentelle',
        'vol'    => 'Vol',
        'autre'  => 'Autre',
    ];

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
        Gate::authorize('Supprimer Perte');

        $perte = Perte::find($id);
        if ($perte) {
            $perte->delete(); // cascade sur les lignes stock_movements
            $this->dispatch('perte-deleted');
        }
    }

    #[On('perte-created')]
    #[On('perte-updated')]
    #[On('perte-deleted')]
    public function render()
    {
        Gate::authorize('Voir Pertes');

        $pertes = $this->requete()->with(['user', 'lignes.product'])->paginate(10);

        $pageHeader = [
            'title'       => 'Pertes',
            'subtitle'    => 'Produits périmés, cassés ou détruits',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Pertes'],
            ],
        ];

        return view('livewire.pertes.pertes', [
            'pertes'     => $pertes,
            'pageHeader' => $pageHeader,
        ])->layout('components.layouts.app', ['title' => 'Pertes']);
    }

    /** Pertes selon la recherche (liste et export). */
    private function requete(): Builder
    {
        return Perte::query()
            ->when($this->search, function ($query) {
                $query->whereHas('lignes.product', fn ($q) => $q->where('name', 'like', "%{$this->search}%"));
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    /** Une ligne par perte : la valeur est estimée pour l'ensemble de la perte, pas par produit. */
    protected function export(): Export
    {
        Gate::authorize('Voir Pertes');

        $lignes = $this->requete()
            ->with(['user:id,name', 'lignes.product' => fn ($q) => $q->withTrashed()])
            ->lazy(200)
            ->map(fn (Perte $p) => [
                $p->numero,
                $p->created_at,
                $this->motifs[$p->motif] ?? $p->motif,
                $p->lignes
                    ->map(fn (StockMovement $l) => ($l->product?->name ?? '—').' × '.rtrim(rtrim(number_format(abs((float) $l->quantite), 2, ',', ' '), '0'), ','))
                    ->implode(', '),
                (float) $p->lignes->sum(fn (StockMovement $l) => abs((float) $l->quantite)),
                (float) $p->valeur_estimee,
                $p->user?->name,
                $p->note,
            ]);

        return new Export('Pertes', [
            new Tableau([
                'N°'             => 'texte',
                'Date'           => 'dateheure',
                'Motif'          => 'texte',
                'Produits'       => 'texte',
                'Quantité'       => 'nombre',
                'Valeur estimée' => 'montant',
                'Déclarée par'   => 'texte',
                'Note'           => 'texte',
            ], $lignes, sommer: ['Valeur estimée']),
        ], Export::filtres(['Recherche' => $this->search]));
    }
}
