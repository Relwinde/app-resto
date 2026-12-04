<?php

namespace App\Livewire\Caisses;

use App\Livewire\Concerns\Exportable;
use App\Models\Caisse;
use App\Models\MouvementCaisse;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Mouvements extends Component
{
    use Exportable;
    use WithPagination;

    public const TYPES = [
        'encaissement'      => 'Encaissement',
        'ouverture'         => 'Ouverture',
        'fermeture'         => 'Fermeture',
        'depot'             => 'Dépôt',
        'retrait'           => 'Retrait',
        'depense'           => 'Dépense',
        'approvisionnement' => 'Approvisionnement',
        'remboursement'     => 'Remboursement',
        'facture'           => 'Règlement facture',
    ];

    /** Types qui font sortir de l'argent de la caisse (affichés en négatif). */
    public const SORTIES = ['retrait', 'depense', 'approvisionnement'];

    public string $caisse_id = '';
    public string $type      = '';
    public string $dateMin   = '';
    public string $dateMax   = '';

    public function updatingCaisseId(): void { $this->resetPage(); }
    public function updatingType(): void { $this->resetPage(); }

    public function clear_filtres(): void
    {
        $this->caisse_id = '';
        $this->type      = '';
        $this->dateMin   = '';
        $this->dateMax   = '';
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('Voir Journal Caisse');

        $caisse = $this->caisse_id
            ? Caisse::find($this->caisse_id)
            : Caisse::where('statut', 'active')->first();

        $mouvements = $this->requete()->with(['caisse', 'commande', 'facture:id,numero,projet_id', 'user'])->paginate(20);

        $caisses       = Caisse::orderBy('nom')->get();
        $caisseEspeces = Caisse::where('type', 'especes')->where('statut', 'active')->first();
        $caisseMobile  = Caisse::where('type', 'mobile_money')->where('statut', 'active')->first();

        $pageHeader = [
            'title'       => 'Journal de caisse',
            'subtitle'    => 'Mouvements de caisse',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Caisse', 'url' => route('caisse')],
                ['label' => 'Journal'],
            ],
        ];

        return view('livewire.caisses.mouvements', compact('mouvements', 'caisses', 'caisse', 'caisseEspeces', 'caisseMobile', 'pageHeader'))
            ->layout('components.layouts.app', ['title' => 'Journal de caisse']);
    }

    /** Mouvements selon les filtres de l'écran (liste et export). */
    private function requete(): Builder
    {
        return MouvementCaisse::query()
            ->when($this->caisse_id, fn ($q) => $q->where('caisse_id', $this->caisse_id))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->dateMin, fn ($q) => $q->whereDate('created_at', '>=', $this->dateMin))
            ->when($this->dateMax, fn ($q) => $q->whereDate('created_at', '<=', $this->dateMax))
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Journal Caisse');

        $lignes = $this->requete()
            ->with(['caisse:id,nom', 'commande:id,numero', 'facture:id,numero', 'user:id,name'])
            ->lazy(500)
            ->map(function (MouvementCaisse $m) {
                $sortie = in_array($m->type, self::SORTIES, true);

                return [
                    $m->created_at,
                    $m->caisse?->nom,
                    self::TYPES[$m->type] ?? $m->type,
                    $m->commande?->numero ?? $m->facture?->numero,
                    ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money'][$m->mode_paiement] ?? null,
                    (float) $m->solde_avant,
                    $sortie ? null : (float) $m->montant,
                    $sortie ? (float) $m->montant : null,
                    (float) $m->solde_apres,
                    $m->user?->name,
                    $m->note,
                ];
            });

        return new Export('Journal de caisse', [
            new Tableau([
                'Date'        => 'dateheure',
                'Caisse'      => 'texte',
                'Type'        => 'texte',
                'Référence'   => 'texte',
                'Mode'        => 'texte',
                'Solde avant' => 'montant',
                'Entrée'      => 'montant',
                'Sortie'      => 'montant',
                'Solde après' => 'montant',
                'Caissier'    => 'texte',
                'Note'        => 'texte',
            ], $lignes, sommer: ['Entrée', 'Sortie']),
        ], Export::filtres([
            'Caisse' => $this->caisse_id ? Caisse::find($this->caisse_id)?->nom : null,
            'Type'   => self::TYPES[$this->type] ?? null,
            'Du'     => Export::date($this->dateMin),
            'Au'     => Export::date($this->dateMax),
        ]));
    }
}
