<?php

namespace App\Livewire\Comptabilite;

use App\Livewire\Comptabilite\Concerns\AvecPeriode;
use App\Livewire\Concerns\Exportable;
use App\Support\Comptabilite\Journal as Generateur;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Journal SYSCOHADA de la période, grand livre et balance (écritures calculées depuis les opérations). */
class Journal extends Component
{
    use AvecPeriode {
        decaler as decalerPeriode;
    }
    use Exportable;
    use WithPagination;

    public const ONGLETS = ['journal' => 'Journal', 'grand-livre' => 'Grand livre', 'balance' => 'Balance'];

    private const PAR_PAGE = 30;

    #[Url(except: 'journal')]
    public string $onglet = 'journal';

    /** Filtre par compte (journal et grand livre). */
    #[Url(except: '')]
    public string $compte = '';

    public function updated(string $propriete): void
    {
        if (in_array($propriete, ['onglet', 'compte', 'periode', 'du', 'au'], true)) {
            $this->resetPage();
        }
    }

    /** Depuis la balance : grand livre du compte cliqué. */
    public function voirCompte(string $compte): void
    {
        $this->compte = $compte;
        $this->onglet = 'grand-livre';
        $this->resetPage();
    }

    public function decaler(int $sens): void
    {
        $this->resetPage();
        $this->decalerPeriode($sens);
    }

    public function render()
    {
        Gate::authorize('Voir Journal Comptable');

        if (! array_key_exists($this->onglet, self::ONGLETS)) {
            $this->onglet = 'journal';
        }

        [$ecritures, $ouverture, $balance] = $this->donnees();

        $vue = [
            'balance'    => $balance,
            'comptes'    => collect($balance)->pluck('intitule', 'compte'),
            'pageHeader' => [
                'title'       => 'Journal comptable',
                'subtitle'    => $this->libellePeriode(),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Comptabilité'],
                    ['label' => 'Journal comptable'],
                ],
            ],
        ];

        if ($this->onglet === 'journal') {
            $filtrees = $this->filtrer($ecritures);
            $page     = $this->getPage();
            $vue['ecritures'] = new LengthAwarePaginator(
                $filtrees->forPage($page, self::PAR_PAGE)->values(),
                $filtrees->count(),
                self::PAR_PAGE,
                $page,
            );
        }

        if ($this->onglet === 'grand-livre') {
            $vue['grandLivre'] = $this->grandLivre($ecritures, $ouverture);
        }

        return view('livewire.comptabilite.journal', $vue)
            ->layout('components.layouts.app', ['title' => 'Journal comptable']);
    }

    /** @return array{Collection, array<string, float>, list<array>} écritures de la période, soldes d'ouverture, balance */
    private function donnees(): array
    {
        [$debut, $fin] = $this->intervalle();
        $periode       = Generateur::periode($debut, $fin);

        return [$periode['ecritures'], $periode['ouverture'], Generateur::balance($periode['ecritures'], $periode['ouverture'])];
    }

    /** Écritures qui mouvementent le compte filtré (toutes sinon). */
    private function filtrer(Collection $ecritures): Collection
    {
        if ($this->compte === '') {
            return $ecritures;
        }

        return $ecritures->filter(fn ($e) => collect($e['lignes'])->contains('compte', $this->compte))->values();
    }

    /**
     * Par compte (ou le compte filtré) : solde d'ouverture, lignes de la période avec solde progressif, solde final.
     *
     * @return list<array{compte: string, intitule: string, ouverture: float, lignes: list<array>, debit: float, credit: float, solde: float}>
     */
    private function grandLivre(Collection $ecritures, array $ouverture): array
    {
        $comptes = [];
        foreach ($ecritures as $ecriture) {
            foreach ($ecriture['lignes'] as $ligne) {
                $comptes[$ligne['compte']][] = [
                    'date'    => $ecriture['date'],
                    'piece'   => $ecriture['piece'],
                    'libelle' => $ecriture['libelle'].($ligne['tiers'] ? ' — '.$ligne['tiers'] : ''),
                    'debit'   => $ligne['debit'],
                    'credit'  => $ligne['credit'],
                ];
            }
        }
        foreach (array_keys($ouverture) as $compte) {
            $comptes[$compte] ??= [];
        }
        ksort($comptes, SORT_STRING);

        $resultat = [];
        foreach ($comptes as $compte => $lignes) {
            $compte = (string) $compte;
            if ($this->compte !== '' && $compte !== $this->compte) {
                continue;
            }

            $solde = round($ouverture[$compte] ?? 0, 2);
            $depart = $solde;
            foreach ($lignes as $i => $ligne) {
                $solde += $ligne['debit'] - $ligne['credit'];
                $lignes[$i]['solde'] = round($solde, 2);
            }

            $resultat[] = [
                'compte'    => $compte,
                'intitule'  => Generateur::intitule($compte),
                'ouverture' => $depart,
                'lignes'    => $lignes,
                'debit'     => array_sum(array_column($lignes, 'debit')),
                'credit'    => array_sum(array_column($lignes, 'credit')),
                'solde'     => round($solde, 2),
            ];
        }

        return $resultat;
    }

    /** Export de l'onglet affiché. */
    protected function export(): Export
    {
        Gate::authorize('Voir Journal Comptable');

        [$ecritures, $ouverture, $balance] = $this->donnees();
        $sousTitre = $this->libellePeriode().($this->compte !== '' ? ' · Compte '.$this->compte : '');

        if ($this->onglet === 'balance') {
            return new Export('Balance', [new Tableau(
                ['Compte' => 'texte', 'Intitulé' => 'texte', 'Solde d\'ouverture' => 'montant', 'Débit' => 'montant', 'Crédit' => 'montant', 'Solde débiteur' => 'montant', 'Solde créditeur' => 'montant'],
                array_map(fn ($b) => [$b['compte'], $b['intitule'], $b['ouverture'], $b['debit'], $b['credit'], max($b['solde'], 0), max(-$b['solde'], 0)], $balance),
                null,
                ['Débit', 'Crédit', 'Solde débiteur', 'Solde créditeur'],
            )], $this->libellePeriode());
        }

        if ($this->onglet === 'grand-livre') {
            $tableaux = [];
            foreach ($this->grandLivre($ecritures, $ouverture) as $c) {
                $lignes = [[null, null, 'Solde d\'ouverture', null, null, $c['ouverture']]];
                foreach ($c['lignes'] as $l) {
                    $lignes[] = [$l['date']->toDateString(), $l['piece'], $l['libelle'], $l['debit'], $l['credit'], $l['solde']];
                }
                $tableaux[] = new Tableau(
                    ['Date' => 'date', 'Pièce' => 'texte', 'Libellé' => 'texte', 'Débit' => 'montant', 'Crédit' => 'montant', 'Solde' => 'montant'],
                    $lignes,
                    $c['compte'].' — '.$c['intitule'],
                    ['Débit', 'Crédit'],
                );
            }

            return new Export('Grand livre', $tableaux, $sousTitre);
        }

        // Journal : une ligne par ligne d'écriture.
        $lignes = [];
        foreach ($this->filtrer($ecritures) as $e) {
            foreach ($e['lignes'] as $l) {
                $lignes[] = [$e['date']->toDateString(), $e['piece'], $e['libelle'], $l['compte'], $l['intitule'], $l['tiers'], $l['debit'], $l['credit']];
            }
        }

        return new Export('Journal comptable', [new Tableau(
            ['Date' => 'date', 'Pièce' => 'texte', 'Libellé' => 'texte', 'Compte' => 'texte', 'Intitulé' => 'texte', 'Tiers' => 'texte', 'Débit' => 'montant', 'Crédit' => 'montant'],
            $lignes,
            null,
            ['Débit', 'Crédit'],
        )], $sousTitre);
    }
}
