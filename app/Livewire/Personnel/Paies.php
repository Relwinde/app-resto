<?php

namespace App\Livewire\Personnel;

use App\Models\Paie;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Paies extends Component
{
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

        $base = Paie::query()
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
}
