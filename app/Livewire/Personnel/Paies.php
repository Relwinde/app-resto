<?php

namespace App\Livewire\Personnel;

use App\Livewire\Concerns\Exportable;
use App\Models\Paie;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Paies extends Component
{
    use Exportable;
    use WithPagination;

    #[Url]
    public string $mois = '';

    public string $statut = '';
    public string $search = '';

    public function updating($name): void
    {
        if (in_array($name, ['mois', 'statut', 'search'], true)) {
            $this->resetPage();
        }
    }

    #[On('paies-preparees')]
    #[On('paie-modifiee')]
    public function render()
    {
        Gate::authorize('Voir Paies');

        $base = $this->requete();

        $totaux = (clone $base)->where('statut', '!=', 'annulee')
            ->toBase()
            ->selectRaw("COALESCE(SUM(net_a_payer), 0) as net, COALESCE(SUM(CASE WHEN statut = 'payee' THEN net_a_payer ELSE 0 END), 0) as paye")
            ->first();

        return view('livewire.personnel.paies', [
            'paies'      => $base->with('employe')->latest('periode_debut')->latest('id')->paginate(20),
            'totalNet'   => (float) $totaux->net,
            'totalPaye'  => (float) $totaux->paye,
            'pageHeader' => [
                'title'       => 'Paies',
                'subtitle'    => 'Salaires des employés (payés hors caisse)',
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Personnel'],
                    ['label' => 'Paies'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Paies']);
    }

    /** Paies selon le mois, le statut et la recherche (liste et export), sans tri. */
    private function requete(): Builder
    {
        return Paie::query()
            ->when(preg_match('/^\d{4}-\d{2}$/', $this->mois) === 1, function ($q) {
                $debut = $this->mois.'-01';
                $fin   = date('Y-m-t', strtotime($debut));
                $q->whereDate('periode_debut', '<=', $fin)->whereDate('periode_fin', '>=', $debut);
            })
            ->when($this->statut !== '', fn ($q) => $q->where('statut', $this->statut))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($s) => $s
                ->where('numero', 'like', "%{$this->search}%")
                ->orWhereHas('employe', fn ($e) => $e->where(fn ($n) => $n
                    ->where('nom', 'like', "%{$this->search}%")->orWhere('prenom', 'like', "%{$this->search}%")))));
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Paies');

        $lignes = $this->requete()
            ->with(['employe' => fn ($q) => $q->withTrashed()])
            ->latest('periode_debut')->latest('id')
            ->lazy(500)
            ->map(fn (Paie $p) => [
                $p->numero,
                $p->employe?->matricule,
                $p->employe?->nom_complet,
                $p->periodeLibelle(),
                (float) $p->jours_travailles,
                (float) $p->salaire_brut,
                (float) $p->total_primes,
                (float) $p->total_retenues,
                (float) $p->total_avances,
                (float) $p->net_a_payer,
                Paie::STATUTS[$p->statut][0] ?? $p->statut,
                Paie::MODES[$p->mode_paiement] ?? $p->mode_paiement,
                $p->reference,
                $p->paye_le,
            ]);

        $mois = preg_match('/^\d{4}-\d{2}$/', $this->mois) === 1
            ? ucfirst(\Carbon\CarbonImmutable::createFromFormat('Y-m-d', $this->mois.'-01')->locale('fr')->translatedFormat('F Y'))
            : null;

        return new Export('Paies', [
            new Tableau([
                'N°'          => 'texte',
                'Matricule'   => 'texte',
                'Employé'     => 'texte',
                'Période'     => 'texte',
                'Jours'       => 'nombre',
                'Brut'        => 'montant',
                'Primes'      => 'montant',
                'Retenues'    => 'montant',
                'Avances'     => 'montant',
                'Net à payer' => 'montant',
                'Statut'      => 'texte',
                'Mode'        => 'texte',
                'Référence'   => 'texte',
                'Payée le'    => 'date',
            ], $lignes, sommer: ['Brut', 'Primes', 'Retenues', 'Avances', 'Net à payer']),
        ], Export::filtres([
            'Mois'      => $mois,
            'Statut'    => Paie::STATUTS[$this->statut][0] ?? null,
            'Recherche' => $this->search,
        ]));
    }
}
