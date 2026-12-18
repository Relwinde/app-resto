<?php

namespace App\Livewire\Approvisionnements;

use App\Livewire\Concerns\Exportable;
use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\StockMovement;
use App\Services\Approvisionnements\Reglements;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Approvisionnements extends Component
{
    use Exportable;
    use WithPagination;

    /** Filtres du paiement : '' tous, sinon clé de cette liste. */
    public const FILTRES_PAIEMENT = [
        'a_payer'   => 'À payer',
        'en_retard' => 'En retard',
        'payes'     => 'Payés',
    ];

    /** Dans l'URL (?recherche=) : la recherche globale et la liste des fournisseurs ouvrent la liste filtrée. */
    #[Url(as: 'recherche', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $paiement = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPaiement(): void
    {
        $this->resetPage();
    }

    public function clear_search(): void
    {
        $this->search = '';
    }

    public function delete(int $id, Reglements $reglements): void
    {
        Gate::authorize('Supprimer Approvisionnement');

        $appro = Approvisionnement::find($id);
        if (! $appro) {
            return;
        }

        DB::transaction(function () use ($appro, $reglements) {
            // Chaque paiement fait depuis une caisse y est remboursé ; les règlements hors caisse sont simplement annulés.
            $reglements->annulerTout($appro);

            $appro->delete(); // cascade sur les lignes stock_movements
        });

        $this->dispatch('approvisionnement-deleted');
    }

    #[On('approvisionnement-created')]
    #[On('approvisionnement-updated')]
    #[On('approvisionnement-deleted')]
    #[On('approvisionnement-regle')]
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
                ->where('numero', 'like', "%{$this->search}%")
                ->orWhereHas('fournisseur', fn ($f) => $f->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('lignes.product', fn ($p) => $p->where('name', 'like', "%{$this->search}%"))))
            ->when($this->paiement === 'a_payer', fn ($q) => $q->avecReste())
            ->when($this->paiement === 'en_retard', fn ($q) => $q->echeanceDepassee())
            ->when($this->paiement === 'payes', fn ($q) => $q->whereColumn('montant_paye', '>=', 'montant_total'))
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
                // prix_achat est le prix TOTAL de la ligne (somme = montant de l'approvisionnement) :
                // prix unitaire = total / quantité, montant = total.
                $l->prix_achat !== null && (float) $l->quantite > 0 ? round((float) $l->prix_achat / (float) $l->quantite, 2) : null,
                $l->prix_achat !== null ? (float) $l->prix_achat : null,
                $l->numero_lot,
                $l->date_peremption,
                $a->caisse?->nom,
                Approvisionnement::STATUTS_PAIEMENT[$a->statut_paiement][0],
                $a->reste_a_payer,
                $a->date_echeance,
            ]));

        return new Export('Approvisionnements', [
            new Tableau([
                'N°'           => 'texte',
                'Date'         => 'dateheure',
                'Fournisseur'  => 'texte',
                'Produit'      => 'texte',
                'Quantité'     => 'nombre',
                'Unité'        => 'texte',
                'Prix unitaire' => 'montant',
                'Montant'      => 'montant',
                'Lot'          => 'texte',
                'Péremption'   => 'date',
                'Payé par'     => 'texte',
                'Paiement'     => 'texte',
                // Reste dû de l'approvisionnement, répété sur chacune de ses lignes.
                'Reste à payer' => 'montant',
                'Échéance'     => 'date',
            ], $lignes, sommer: ['Montant']),
        ], Export::filtres(['Recherche' => $this->search, 'Paiement' => self::FILTRES_PAIEMENT[$this->paiement] ?? '']));
    }
}
