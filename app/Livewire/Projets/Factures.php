<?php

namespace App\Livewire\Projets;

use App\Livewire\Concerns\Exportable;
use App\Models\Facture;
use App\Models\Partenaire;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Factures extends Component
{
    use Exportable;
    use WithPagination;

    public string $search     = '';
    public string $statut     = '';
    public string $partenaire = '';
    public string $dateMin    = '';
    public string $dateMax    = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statut', 'partenaire', 'dateMin', 'dateMax'], true)) {
            $this->resetPage();
        }
    }

    #[On('facture-reglee')]
    public function render()
    {
        Gate::authorize('Facturer Projet');

        // Totaux des factures filtrées, hors brouillons et annulées.
        $totaux = $this->requete()
            ->whereIn('statut', ['emise', 'payee'])
            ->reorder()
            ->toBase()
            ->selectRaw('COALESCE(SUM(total_ht), 0) as ht, COALESCE(SUM(montant_tva), 0) as tva, COALESCE(SUM(total_ttc), 0) as ttc')
            ->selectRaw("COALESCE(SUM(CASE WHEN statut = 'emise' THEN total_ttc ELSE 0 END), 0) as a_recevoir")
            ->first();

        return view('livewire.projets.factures', [
            'factures'    => $this->requete()->with(['partenaire:id,nom', 'projet:id,numero,nom'])->paginate(20),
            'partenaires' => Partenaire::orderBy('nom')->get(['id', 'nom']),
            'totaux'      => $totaux,
            'pageHeader'  => [
                'title'       => 'Factures',
                'subtitle'    => 'Factures des projets',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Projets', 'url' => route('projets.index')],
                    ['label' => 'Factures'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Factures']);
    }

    /** Factures selon la recherche et les filtres (liste, totaux et export). La période porte sur la date d'émission. */
    private function requete(): Builder
    {
        return Facture::query()
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->partenaire !== '', fn ($q) => $q->where('partenaire_id', $this->partenaire))
            ->when($this->dateMin !== '', fn ($q) => $q->whereDate('date_emission', '>=', $this->dateMin))
            ->when($this->dateMax !== '', fn ($q) => $q->whereDate('date_emission', '<=', $this->dateMax))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('numero', 'like', "%{$this->search}%")
                ->orWhere('objet', 'like', "%{$this->search}%")
                ->orWhereHas('partenaire', fn ($p) => $p->where('nom', 'like', "%{$this->search}%"))
                ->orWhereHas('projet', fn ($p) => $p->where('numero', 'like', "%{$this->search}%"))))
            ->orderByRaw('date_emission IS NULL DESC')
            ->orderByDesc('date_emission')
            ->orderByDesc('id');
    }

    protected function export(): Export
    {
        Gate::authorize('Facturer Projet');

        $lignes = $this->requete()
            ->with(['partenaire:id,nom', 'projet:id,numero,nom'])
            ->lazy(500)
            ->map(fn (Facture $f) => [
                $f->libelle(),
                $f->date_emission,
                $f->date_echeance,
                $f->partenaire?->nom,
                $f->projet?->numero,
                $f->objet,
                (float) $f->total_ht,
                (float) $f->montant_tva,
                (float) $f->total_ttc,
                Facture::STATUTS[$f->statut][0] ?? $f->statut,
                Facture::MODES[$f->mode_paiement] ?? null,
                $f->paye_le,
                $f->reference,
            ]);

        return new Export('Factures', [
            new Tableau([
                'N°'         => 'texte',
                'Émise le'   => 'date',
                'Échéance'   => 'date',
                'Partenaire' => 'texte',
                'Projet'     => 'texte',
                'Objet'      => 'texte',
                'HT'         => 'montant',
                'TVA'        => 'montant',
                'TTC'        => 'montant',
                'Statut'     => 'texte',
                'Règlement'  => 'texte',
                'Réglée le'  => 'date',
                'Référence'  => 'texte',
            ], $lignes),
        ], Export::filtres([
            'Recherche'  => $this->search,
            'Statut'     => Facture::STATUTS[$this->statut][0] ?? null,
            'Partenaire' => $this->partenaire !== '' ? Partenaire::withTrashed()->find($this->partenaire)?->nom : null,
            'Du'         => Export::date($this->dateMin),
            'Au'         => Export::date($this->dateMax),
        ]));
    }
}
