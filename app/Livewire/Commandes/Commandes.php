<?php

namespace App\Livewire\Commandes;

use App\Livewire\Concerns\Exportable;
use App\Models\Commande;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Commandes extends Component
{
    use Exportable;
    use WithPagination;

    public const STATUTS = [
        'en_attente'     => 'En attente',
        'en_preparation' => 'En préparation',
        'servie'         => 'Servie',
        'payee'          => 'Payée',
        'annulee'        => 'Annulée',
    ];

    /** Dans l'URL (?recherche=) : la recherche globale du header ouvre la liste filtrée. */
    #[Url(as: 'recherche', except: '')]
    public string $search  = '';
    public string $statut  = '';
    public string $dateMin = '';
    public string $dateMax = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatut(): void { $this->resetPage(); }

    public function clear_search(): void
    {
        $this->search  = '';
        $this->statut  = '';
        $this->dateMin = '';
        $this->dateMax = '';
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('Voir Commandes');

        $commandes = $this->requete()->with(['caisse', 'user', 'items'])->paginate(15);

        $pageHeader = [
            'title'       => 'Commandes',
            'subtitle'    => 'Historique des commandes',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Commandes'],
            ],
        ];

        return view('livewire.commandes.commandes', compact('commandes', 'pageHeader'))
            ->layout('components.layouts.app', ['title' => 'Commandes']);
    }

    /** Commandes selon la recherche et les filtres de l'écran (liste et export). */
    private function requete(): Builder
    {
        return Commande::query()
            ->when($this->search, function ($q) {
                $q->where(function ($q2) {
                    $q2->where('numero', 'like', "%{$this->search}%")
                       ->orWhere('client_nom', 'like', "%{$this->search}%")
                       ->orWhere('table_numero', 'like', "%{$this->search}%");
                });
            })
            ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
            ->when($this->dateMin, fn ($q) => $q->whereDate('created_at', '>=', $this->dateMin))
            ->when($this->dateMax, fn ($q) => $q->whereDate('created_at', '<=', $this->dateMax))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Commandes');

        $lignes = $this->requete()
            ->with(['user:id,name', 'mouvements:id,commande_id,mode_paiement'])
            ->withSum('items as nb_articles', 'quantite')
            ->lazy(500)
            ->map(fn (Commande $c) => [
                $c->numero,
                $c->created_at,
                self::STATUTS[$c->statut] ?? $c->statut,
                $c->table_numero,
                $c->client_nom,
                $c->user?->name,
                (float) $c->nb_articles,
                (float) $c->montant_total,
                (float) $c->remise_montant,
                $c->montant_net,
                $c->modes_paiement,
            ]);

        return new Export('Commandes', [
            new Tableau([
                'N°'         => 'texte',
                'Date'       => 'dateheure',
                'Statut'     => 'texte',
                'Table'      => 'texte',
                'Client'     => 'texte',
                'Serveur'    => 'texte',
                'Articles'   => 'nombre',
                'Sous-total' => 'montant',
                'Remise'     => 'montant',
                'Net'        => 'montant',
                'Paiement'   => 'texte',
            ], $lignes, sommer: ['Sous-total', 'Remise', 'Net']),
        ], Export::filtres([
            'Recherche' => $this->search,
            'Statut'    => self::STATUTS[$this->statut] ?? null,
            'Du'        => Export::date($this->dateMin),
            'Au'        => Export::date($this->dateMax),
        ]));
    }

    #[On('commande-annulee')]
    public function refresh(): void {}
}
