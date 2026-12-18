<?php

namespace App\Livewire\Comptabilite;

use App\Livewire\Comptabilite\Concerns\AvecPeriode;
use App\Livewire\Concerns\Exportable;
use App\Support\Comptabilite\CreancesDettes;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Créances clients et dettes fournisseurs (balances âgées à la date du jour) et TVA collectée de la période.
 * La période ne concerne que la TVA.
 */
class Creances extends Component
{
    use AvecPeriode;
    use Exportable;

    public function render()
    {
        Gate::authorize('Voir Créances et Dettes');

        [$debut, $fin] = $this->intervalle();

        return view('livewire.comptabilite.creances', [
            'creances'   => CreancesDettes::creances(),
            'dettes'     => CreancesDettes::dettes(),
            'tva'        => CreancesDettes::tva($debut, $fin),
            'pageHeader' => [
                'title'       => 'Créances, dettes & TVA',
                'subtitle'    => 'Au '.today()->format('d/m/Y'),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Comptabilité'],
                    ['label' => 'Créances, dettes & TVA'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Créances, dettes & TVA']);
    }

    protected function export(): Export
    {
        Gate::authorize('Voir Créances et Dettes');

        [$debut, $fin] = $this->intervalle();

        $balance = function (array $donnees, string $titre, string $tiers) {
            $colonnes = [$tiers => 'texte'];
            foreach ($donnees['tranches'] as $libelle) {
                $colonnes[$libelle] = 'montant';
            }
            $colonnes['Total'] = 'montant';

            $lignes = array_map(fn ($t) => array_merge([$t['nom']], array_values($t['tranches']), [$t['total']]), $donnees['tiers']);

            return new Tableau($colonnes, $lignes, $titre, array_slice(array_keys($colonnes), 1));
        };

        return new Export('Créances, dettes et TVA', [
            $balance(CreancesDettes::creances(), 'Créances clients (factures émises non réglées)', 'Partenaire'),
            $balance(CreancesDettes::dettes(), 'Dettes fournisseurs (approvisionnements à payer)', 'Fournisseur'),
            new Tableau(
                ['Mois' => 'texte', 'Factures' => 'nombre', 'Base HT' => 'montant', 'TVA collectée' => 'montant', 'TTC' => 'montant'],
                array_map(fn ($m) => [$m['mois'], $m['nb'], $m['ht'], $m['tva'], $m['ttc']], CreancesDettes::tva($debut, $fin)),
                'TVA collectée — '.$this->libellePeriode(),
                ['Factures', 'Base HT', 'TVA collectée', 'TTC'],
            ),
        ], 'Balances âgées au '.today()->format('d/m/Y'));
    }
}
