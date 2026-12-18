<?php

namespace App\Livewire\Comptabilite;

use App\Livewire\Comptabilite\Concerns\AvecPeriode;
use App\Livewire\Concerns\Exportable;
use App\Support\Comptabilite\CompteResultat;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Compte de résultat de la période, comparé à la période précédente. */
class Resultat extends Component
{
    use AvecPeriode;
    use Exportable;

    public function render()
    {
        Gate::authorize('Voir Compte de Résultat');

        [$actuel, $precedent] = $this->donnees();

        return view('livewire.comptabilite.resultat', [
            'actuel'     => $actuel,
            'precedent'  => $precedent,
            'postes'     => CompteResultat::POSTES,
            'pageHeader' => [
                'title'       => 'Compte de résultat',
                'subtitle'    => $this->libellePeriode(),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Comptabilité'],
                    ['label' => 'Compte de résultat'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Compte de résultat']);
    }

    /** Variation en % par rapport à la période précédente (null si elle vaut 0). */
    public static function variation(float $actuel, float $precedent): ?float
    {
        return $precedent != 0.0 ? ($actuel - $precedent) / abs($precedent) * 100 : null;
    }

    private function donnees(): array
    {
        [$debut, $fin]         = $this->intervalle();
        [$precDebut, $precFin] = $this->intervallePrecedent();

        return [CompteResultat::calculer($debut, $fin), CompteResultat::calculer($precDebut, $precFin)];
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Compte de Résultat');

        [$actuel, $precedent] = $this->donnees();

        $lignes = [];
        foreach (CompteResultat::POSTES as $cle => [$libelle]) {
            $variation = self::variation($actuel[$cle], $precedent[$cle]);
            $lignes[]  = [$libelle, $actuel[$cle], $precedent[$cle], $variation !== null ? round($variation, 1) : null];
        }

        return new Export('Compte de résultat', [
            new Tableau([
                'Poste'               => 'texte',
                'Période'             => 'montant',
                'Période précédente'  => 'montant',
                'Variation (%)'       => 'nombre',
            ], $lignes),
        ], $this->libellePeriode());
    }
}
