<?php

namespace App\Livewire\Comptabilite;

use App\Livewire\Comptabilite\Concerns\AvecPeriode;
use App\Livewire\Concerns\Exportable;
use App\Support\Comptabilite\Tresorerie as Calcul;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Trésorerie de la période : flux de chaque caisse et paiements hors caisse. */
class Tresorerie extends Component
{
    use AvecPeriode;
    use Exportable;

    public function render()
    {
        Gate::authorize('Voir Trésorerie');

        [$debut, $fin] = $this->intervalle();

        return view('livewire.comptabilite.tresorerie', [
            'tresorerie' => Calcul::calculer($debut, $fin),
            'pageHeader' => [
                'title'       => 'Trésorerie',
                'subtitle'    => $this->libellePeriode(),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Comptabilité'],
                    ['label' => 'Trésorerie'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Trésorerie']);
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Trésorerie');

        [$debut, $fin] = $this->intervalle();
        $donnees       = Calcul::calculer($debut, $fin);

        $lignes = [];
        foreach ($donnees['caisses'] as $c) {
            $nom      = $c['caisse']->nom;
            $lignes[] = [$nom, 'Solde de début', null, $c['debut']];
            foreach ($c['entrees'] as $libelle => $montant) {
                $lignes[] = [$nom, $libelle, 'Entrée', $montant];
            }
            foreach ($c['sorties'] as $libelle => $montant) {
                $lignes[] = [$nom, $libelle, 'Sortie', -$montant];
            }
            $lignes[] = [$nom, 'Solde de fin', null, $c['fin']];
        }

        $horsCaisse = [];
        foreach (['entrees' => 'Entrée', 'sorties' => 'Sortie'] as $sens => $libelleSens) {
            foreach ($donnees['hors_caisse'][$sens] as $l) {
                $horsCaisse[] = [$l['libelle'], $l['mode'], $libelleSens, $sens === 'sorties' ? -$l['montant'] : $l['montant']];
            }
        }

        return new Export('Trésorerie', [
            new Tableau(['Caisse' => 'texte', 'Poste' => 'texte', 'Sens' => 'texte', 'Montant' => 'montant'], $lignes, 'Caisses'),
            new Tableau(['Nature' => 'texte', 'Mode' => 'texte', 'Sens' => 'texte', 'Montant' => 'montant'], $horsCaisse, 'Hors caisse', ['Montant']),
        ], $this->libellePeriode());
    }
}
