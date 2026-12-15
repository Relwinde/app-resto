<?php

namespace App\Livewire\Personnel;

use App\Models\Avance;
use App\Models\Paie;
use App\Services\Paie\CalculPaie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;
use App\Services\Notifications\Alertes;

class DetailPaie extends Component
{
    public Paie $paie;

    // Nouvelle ligne de prime ou de retenue
    public string $ligneType    = 'prime';
    public string $ligneLibelle = '';
    public string $ligneMontant = '';

    public function mount(Paie $paie, CalculPaie $calcul): void
    {
        Gate::authorize('Voir Paies');
        $this->paie = $paie;

        // Le pointage a pu changer depuis la préparation.
        if ($paie->estBrouillon()) {
            $calcul->recalculer($paie);
        }
    }

    public function ajouterLigne(CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');

        $this->validate([
            'ligneType'    => ['required', Rule::in(['prime', 'retenue'])],
            'ligneLibelle' => ['required', 'string', 'max:255'],
            'ligneMontant' => ['required', 'numeric', 'gt:0', 'max:999999999'],
        ], [
            'ligneLibelle.required' => 'Indiquez un libellé.',
            'ligneMontant.required' => 'Indiquez un montant.',
            'ligneMontant.gt'       => 'Le montant doit être supérieur à 0.',
        ]);

        $this->action(function () use ($calcul) {
            $this->exigerBrouillon();
            $this->paie->lignes()->create([
                'type'    => $this->ligneType,
                'libelle' => trim($this->ligneLibelle),
                'montant' => $this->ligneMontant,
            ]);
            $calcul->recalculer($this->paie);
            $this->reset('ligneLibelle', 'ligneMontant');
        });
    }

    public function supprimerLigne(int $ligneId, CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');

        $this->action(function () use ($ligneId, $calcul) {
            $this->exigerBrouillon();
            $this->paie->lignes()->whereKey($ligneId)->delete();
            $calcul->recalculer($this->paie);
        });
    }

    public function detacherAvance(int $avanceId, CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');

        $this->action(function () use ($avanceId, $calcul) {
            $avance = Avance::where('paie_id', $this->paie->id)->findOrFail($avanceId);
            $calcul->detacherAvance($this->paie, $avance);
        }, 'Avance retirée de cette paie : elle sera déduite plus tard.');
    }

    public function rattacherAvances(CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');

        $this->action(function () use ($calcul) {
            $nb = $calcul->rattacherAvances($this->paie);
            $this->dispatch('notify', message: "{$nb} avance(s) rattachée(s).", type: 'success');
        });
    }

    public function recalculer(CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');
        $this->action(fn () => $calcul->recalculer($this->paie), 'Paie recalculée.');
    }

    public function valider(CalculPaie $calcul): void
    {
        Gate::authorize('Valider Paie');
        $this->action(function () use ($calcul) {
            $calcul->valider($this->paie);
            Alertes::paieValidee($this->paie);
        }, 'Paie validée.');
    }

    public function annuler(CalculPaie $calcul): void
    {
        Gate::authorize($this->paie->estValidee() ? 'Valider Paie' : 'Préparer Paie');
        $this->action(fn () => $calcul->annuler($this->paie), 'Paie annulée : les avances sont de nouveau disponibles.');
    }

    #[On('paie-modifiee')]
    public function render()
    {
        Gate::authorize('Voir Paies');

        $this->paie->refresh()->load(['employe', 'lignes', 'avances', 'validePar:id,name', 'payePar:id,name']);

        return view('livewire.personnel.detail-paie', [
            'pageHeader' => [
                'title'       => 'Paie '.$this->paie->numero,
                'subtitle'    => ($this->paie->employe?->nom_complet ?? '').' · '.$this->paie->periodeLibelle(),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Paies', 'url' => route('personnel.paies')],
                    ['label' => $this->paie->numero],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Paie '.$this->paie->numero]);
    }

    private function exigerBrouillon(): void
    {
        if (! $this->paie->refresh()->estBrouillon()) {
            throw new RuntimeException("Cette paie n'est plus modifiable.");
        }
    }

    /** Exécute une action métier et affiche son message, ou l'erreur métier rencontrée. */
    private function action(callable $faire, ?string $succes = null): void
    {
        try {
            $faire();
            if ($succes) {
                $this->dispatch('notify', message: $succes, type: 'success');
            }
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }
}
