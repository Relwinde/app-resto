<?php

namespace App\Livewire\Caisses;

use App\Livewire\Concerns\Exportable;
use App\Models\Depense;
use App\Models\Projet;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use App\Services\Notifications\Alertes;

class Depenses extends Component
{
    use Exportable;
    use WithPagination;

    public const STATUTS = [
        'edite'      => 'Édité',
        'en_attente' => 'En attente',
        'valide'     => 'Validé',
        'paye'       => 'Payé',
    ];

    /** Dans l'URL (?recherche=) : la recherche globale du header ouvre la liste filtrée. */
    #[Url(as: 'recherche', except: '')]
    public string $search = '';
    public string $statut = '';

    /** '' : toutes ; 'aucun' : activité courante ; sinon l'id du projet. */
    #[Url(as: 'projet')]
    public string $projet = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatut(): void { $this->resetPage(); }
    public function updatingProjet(): void { $this->resetPage(); }

    public function soumettre(int $id): void
    {
        Gate::authorize('Soumettre Dépense');

        $depense = Depense::findOrFail($id);

        if (! $depense->estEdite()) {
            $this->dispatch('notify', message: 'Ce bon ne peut pas être soumis dans son état actuel.', type: 'error');
            return;
        }

        $depense->update(['statut' => 'en_attente']);
        Alertes::depenseSoumise($depense);
        $this->dispatch('depense-soumise');
        $this->dispatch('notify', message: 'Bon soumis pour validation.', type: 'success');
    }

    public function valider(int $id): void
    {
        Gate::authorize('Valider Dépense');

        $depense = Depense::findOrFail($id);

        if (! $depense->estEnAttente()) {
            $this->dispatch('notify', message: 'Ce bon ne peut pas être validé dans son état actuel.', type: 'error');
            return;
        }

        $depense->update([
            'statut'     => 'valide',
            'valide_par' => auth()->id(),
            'valide_le'  => now(),
        ]);
        Alertes::depenseValidee($depense);

        $this->dispatch('depense-validee');
        $this->dispatch('notify', message: 'Bon validé avec succès.', type: 'success');
    }

    public function delete(int $id): void
    {
        Gate::authorize('Supprimer Dépense');

        $depense = Depense::findOrFail($id);

        if (! $depense->estEdite()) {
            $this->dispatch('notify', message: 'Seuls les bons en état « Édité » peuvent être supprimés.', type: 'error');
            return;
        }

        $depense->delete();
        $this->dispatch('depense-supprimee');
        $this->dispatch('notify', message: 'Bon supprimé.', type: 'success');
    }

    #[On('depense-created')]
    #[On('depense-modifiee')]
    #[On('depense-soumise')]
    #[On('depense-validee')]
    #[On('depense-payee')]
    #[On('depense-supprimee')]
    public function render()
    {
        Gate::authorize('Voir Dépenses');

        $depenses = $this->requete()->with(['caisse', 'user', 'validePar', 'payePar', 'files', 'projet:id,numero,nom'])->paginate(20);
        $projets  = Projet::whereHas('depenses')->orderByDesc('date_debut')->get(['id', 'numero', 'nom']);

        $pageHeader = [
            'title'       => 'Dépenses',
            'subtitle'    => 'Bons de caisse',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Caisse', 'url' => route('caisse')],
                ['label' => 'Dépenses'],
            ],
        ];

        return view('livewire.caisses.depenses', compact('depenses', 'projets', 'pageHeader'))
            ->layout('components.layouts.app', ['title' => 'Dépenses']);
    }

    /**
     * Dépenses selon la recherche et le statut (liste et export).
     * La recherche est groupée : sinon son orWhere annulait le filtre de statut et l'exclusion des bons supprimés.
     */
    private function requete(): Builder
    {
        return Depense::query()
            ->when($this->search, fn ($q) => $q->where(fn ($q2) => $q2
                ->where('motif', 'like', "%{$this->search}%")
                ->orWhere('beneficiaire', 'like', "%{$this->search}%")))
            ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
            ->when($this->projet === 'aucun', fn ($q) => $q->whereNull('projet_id'))
            ->when($this->projet !== '' && $this->projet !== 'aucun', fn ($q) => $q->where('projet_id', $this->projet))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Dépenses');

        $lignes = $this->requete()
            ->with(['caisse:id,nom', 'user:id,name', 'validePar:id,name', 'payePar:id,name', 'projet:id,numero'])
            ->lazy(500)
            ->map(fn (Depense $d) => [
                $d->created_at,
                $d->motif,
                $d->beneficiaire,
                (float) $d->montant,
                self::STATUTS[$d->statut] ?? $d->statut,
                $d->projet?->numero,
                $d->user?->name,
                $d->validePar?->name,
                $d->valide_le,
                $d->hors_caisse
                    ? 'Hors caisse'.($d->mode_paiement ? ' · '.(\App\Models\Facture::MODES[$d->mode_paiement] ?? $d->mode_paiement) : '')
                    : $d->caisse?->nom,
                $d->payePar?->name,
                $d->paye_le,
                $d->note,
            ]);

        return new Export('Dépenses', [
            new Tableau([
                'Date'         => 'dateheure',
                'Motif'        => 'texte',
                'Bénéficiaire' => 'texte',
                'Montant'      => 'montant',
                'Statut'       => 'texte',
                'Projet'       => 'texte',
                'Créé par'     => 'texte',
                'Validé par'   => 'texte',
                'Validé le'    => 'dateheure',
                'Caisse'       => 'texte',
                'Payé par'     => 'texte',
                'Payé le'      => 'dateheure',
                'Note'         => 'texte',
            ], $lignes, sommer: ['Montant']),
        ], Export::filtres([
            'Recherche' => $this->search,
            'Statut'    => self::STATUTS[$this->statut] ?? null,
            'Projet'    => match ($this->projet) {
                ''      => null,
                'aucun' => 'Activité courante (hors projets)',
                default => Projet::withTrashed()->find($this->projet)?->numero,
            },
        ]));
    }
}
