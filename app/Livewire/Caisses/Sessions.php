<?php

namespace App\Livewire\Caisses;

use App\Livewire\Concerns\Exportable;
use App\Models\Caisse;
use App\Models\SessionCaisse;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Sessions extends Component
{
    use Exportable;
    use WithPagination;

    #[On('session-ouverte')]
    #[On('session-fermee')]
    public function render()
    {
        Gate::authorize('Voir Sessions Caisse');

        $sessions = SessionCaisse::with(['caisse', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $caisse         = Caisse::where('statut', 'active')->first();
        $sessionActive  = $caisse?->sessionActive();

        $pageHeader = [
            'title'       => 'Sessions de Caisse',
            'subtitle'    => 'Ouverture et fermeture des sessions',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Caisse', 'url' => route('caisse')],
                ['label' => 'Sessions'],
            ],
        ];

        return view('livewire.caisses.sessions', compact('sessions', 'caisse', 'sessionActive', 'pageHeader'))
            ->layout('components.layouts.app', ['title' => 'Sessions de caisse']);
    }

    #[On('session-ouverte')]
    #[On('session-fermee')]
    public function refresh(): void {}

    protected function export(): Export
    {
        Gate::authorize('Voir Sessions Caisse');

        $lignes = SessionCaisse::query()
            ->with(['caisse:id,nom', 'user:id,name'])
            ->withSum(['mouvements as total_encaisse' => fn ($q) => $q->where('type', 'encaissement')], 'montant')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->lazy(500)
            ->map(fn (SessionCaisse $s) => [
                $s->caisse?->nom,
                $s->user?->name,
                $s->created_at,
                (float) $s->fond_ouverture,
                $s->ferme_le,
                $s->fond_fermeture !== null ? (float) $s->fond_fermeture : null,
                (float) $s->total_encaisse,
                $s->statut === 'ouverte' ? 'Ouverte' : 'Fermée',
            ]);

        return new Export('Sessions de caisse', [
            new Tableau([
                'Caisse'         => 'texte',
                'Caissier'       => 'texte',
                'Ouverture'      => 'dateheure',
                'Fond ouverture' => 'montant',
                'Fermeture'      => 'dateheure',
                'Fond fermeture' => 'montant',
                'Total encaissé' => 'montant',
                'Statut'         => 'texte',
            ], $lignes, sommer: ['Total encaissé']),
        ]);
    }
}
