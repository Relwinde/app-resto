<?php

namespace App\Livewire;

use App\Livewire\Concerns\Exportable;
use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\Commande;
use App\Models\CommandeProduit;
use App\Models\Conge;
use App\Models\Depense;
use App\Models\Employe;
use App\Models\Facture;
use App\Models\MouvementCaisse;
use App\Models\Paie;
use App\Models\Perte;
use App\Models\Presence;
use App\Models\Product;
use App\Support\Comptabilite\CompteResultat;
use App\Support\Reapprovisionnement;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    use Exportable;

    public const PERIODES = [
        'jour' => "Aujourd'hui",
        '7j'   => '7 jours',
        '30j'  => '30 jours',
        'mois' => 'Ce mois',
        'annee' => 'Cette année',
    ];

    private const COMPARAISONS = [
        'jour' => 'vs hier',
        '7j'   => 'vs 7 j précédents',
        '30j'  => 'vs 30 j précédents',
        'mois' => 'vs mois précédent',
        'annee' => 'vs même période N-1',
    ];

    private const STATUTS_EN_COURS = ['en_attente', 'en_preparation', 'servie'];

    /**
     * Cartes du tableau de bord, dans l'ordre par défaut :
     * id => [titre, permission, largeur par défaut (colonnes sur 12)].
     */
    public const WIDGETS = [
        'ca'                  => ["Chiffre d'affaires", 'Voir Commandes', 3],
        'ventes'              => ['Ventes encaissées', 'Voir Commandes', 3],
        'panier'              => ['Panier moyen', 'Voir Commandes', 3],
        'en-cours'            => ['Commandes en cours', 'Voir Commandes', 3],
        'graph-ca'            => ["Graphique du chiffre d'affaires", 'Voir Commandes', 8],
        'paiements'           => ['Paiements', 'Voir Commandes', 4],
        'top-produits'        => ['Top 5 des produits', 'Voir Commandes', 6],
        'dernieres-commandes' => ['Dernières commandes', 'Voir Commandes', 6],
        'caisses'             => ['Caisses', 'Voir Journal Caisse', 6],
        'depenses'            => ['Dépenses', 'Voir Dépenses', 3],
        'pertes'              => ['Pertes', 'Voir Pertes', 3],
        'produits-epuises'    => ['Produits épuisés', 'Voir Produits', 12],
        'personnel'           => ['Personnel', 'Voir Personnel', 4],
        'dettes-fournisseurs' => ['Dettes fournisseurs', 'Voir Approvisionnements', 4],
        'resultat-mois'       => ['Résultat du mois', 'Voir Compte de Résultat', 4],
    ];

    /** Largeurs permises (colonnes sur 12) et leur libellé. */
    public const LARGEURS = [3 => '¼', 4 => '⅓', 6 => '½', 8 => '⅔', 12 => 'Plein'];

    #[Url]
    public string $periode = 'jour';

    /** Mode personnalisation : poignées, largeurs et masquage visibles. */
    public bool $personnaliser = false;

    public function render()
    {
        if (! array_key_exists($this->periode, self::PERIODES)) {
            $this->periode = 'jour';
        }

        [$debut, $fin, $precDebut, $precFin] = $this->intervalle();

        $autorisees = collect($this->disposition())->filter(fn (array $carte) => $this->autorisee($carte['id']));
        $cartes     = $autorisees->reject(fn (array $carte) => $carte['hidden'])->values();
        $masquees   = $autorisees->filter(fn (array $carte) => $carte['hidden'])->values();

        // On ne calcule un bloc que si une de ses cartes est affichée.
        $affichee = fn (string ...$ids) => $cartes->contains(fn (array $carte) => in_array($carte['id'], $ids, true));

        // Épuisés et stock bas en une seule requête (carte « Produits épuisés » + message WhatsApp).
        $stock = $affichee('produits-epuises') ? Reapprovisionnement::produits() : null;

        $donnees = [
            'ventes'             => $affichee('ca', 'ventes', 'panier', 'en-cours') ? $this->ventes($debut, $fin, $precDebut, $precFin) : null,
            'graphiques'         => $affichee('graph-ca', 'paiements') ? $this->graphiques($debut, $fin) : null,
            'topProduits'        => $affichee('top-produits') ? $this->topProduits($debut, $fin) : null,
            'dernieresCommandes' => $affichee('dernieres-commandes') ? $this->dernieresCommandes() : null,
            'caisses'            => $affichee('caisses') ? $this->caisses() : null,
            'depenses'           => $affichee('depenses') ? $this->depenses($debut, $fin) : null,
            'pertes'             => $affichee('pertes') ? $this->pertes($debut, $fin) : null,
            'produitsEpuises'    => $stock['epuises'] ?? null,
            'produitsStockBas'   => $stock['bas'] ?? null,
            'personnel'          => $affichee('personnel') ? $this->personnel() : null,
            'dettesFournisseurs' => $affichee('dettes-fournisseurs') ? $this->dettesFournisseurs() : null,
            'resultatMois'       => $affichee('resultat-mois') ? $this->resultatMois() : null,
        ];

        $sousTitre = $this->periode === 'jour'
            ? "Aujourd'hui, ".$debut->locale('fr')->translatedFormat('j F Y')
            : 'Du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y');

        return view('livewire.dashboard', $donnees + [
            'pageHeader' => [
                'title'       => 'Tableau de bord',
                'subtitle'    => $sousTitre,
                'breadcrumbs' => [['label' => 'Accueil']],
            ],
            'periodes'       => self::PERIODES,
            'comparaison'    => self::COMPARAISONS[$this->periode],
            'cartes'         => $cartes,
            'masquees'       => $masquees,
            'aucunBloc'      => $autorisees->isEmpty(),
            'toutesMasquees' => $autorisees->isNotEmpty() && $cartes->isEmpty(),
        ])->layout('components.layouts.app', ['title' => 'Accueil']);
    }

    // ------------------------------------------------------------------
    // Export : chiffres de la période, pour les blocs autorisés (affichés ou masqués)
    // ------------------------------------------------------------------

    protected function export(): Export
    {
        if (! array_key_exists($this->periode, self::PERIODES)) {
            $this->periode = 'jour';
        }

        $autorise = fn (string ...$ids) => collect($ids)->contains(fn (string $id) => $this->autorisee($id));
        abort_unless($autorise(...array_keys(self::WIDGETS)), 403);

        [$debut, $fin, $precDebut, $precFin] = $this->intervalle();
        $tableaux = [];

        if ($autorise('ca', 'ventes', 'panier', 'en-cours')) {
            $v = $this->ventes($debut, $fin, $precDebut, $precFin);
            $tableaux[] = new Tableau(
                ['Indicateur' => 'texte', 'Valeur' => 'montant', 'Variation (%) '.self::COMPARAISONS[$this->periode] => 'nombre'],
                [
                    ["Chiffre d'affaires (FCFA)", $v['ca'], self::arrondi($v['variation']['ca'])],
                    ['dont factures de projets (HT)', $v['ca_projets'], null],
                    ['Ventes encaissées', $v['nb'], self::arrondi($v['variation']['nb'])],
                    ['Panier moyen (FCFA)', round($v['panier']), self::arrondi($v['variation']['panier'])],
                    ['Commandes en cours', $v['enCours']['nb'], null],
                    ['Montant des commandes en cours (FCFA)', $v['enCours']['total'], null],
                ],
                'Indicateurs de vente',
            );
        }

        if ($autorise('graph-ca', 'paiements')) {
            $g = $this->graphiques($debut, $fin);
            $unite = ['heure' => 'Heure', 'jour' => 'Jour', 'mois' => 'Mois'][$g['unite']];
            $tableaux[] = new Tableau(
                [$unite => 'texte', 'Ventes' => 'montant', 'Projets (HT)' => 'montant', 'Total' => 'montant'],
                array_map(
                    fn ($label, $ventes, $projets) => [$label, $ventes, $projets, $ventes + $projets],
                    $g['labels'], $g['valeurs'], $g['valeursProjets'],
                ),
                "Chiffre d'affaires par ".mb_strtolower($unite),
                ['Ventes', 'Projets (HT)', 'Total'],
            );
            $tableaux[] = new Tableau(
                ['Mode de paiement' => 'texte', 'Montant' => 'montant'],
                collect($g['paiements'])->map(fn ($montant, $mode) => [$mode, $montant])->values()->all(),
                'Paiements par mode',
                ['Montant'],
            );
        }

        if ($autorise('top-produits')) {
            $tableaux[] = new Tableau(
                ['Produit' => 'texte', 'Quantité vendue' => 'nombre', 'Montant' => 'montant'],
                $this->topProduits($debut, $fin)->map(fn ($l) => [$l->produit?->name ?? '—', (float) $l->quantite_vendue, (float) $l->montant_vendu])->all(),
                'Top 5 des produits',
            );
        }

        if ($autorise('caisses')) {
            $tableaux[] = new Tableau(
                ['Caisse' => 'texte', 'Session ouverte par' => 'texte', 'Depuis' => 'dateheure', 'Solde' => 'montant'],
                $this->caisses()->map(function (Caisse $c) {
                    $session = $c->sessions->first();
                    return [$c->nom, $session?->user?->name, $session?->created_at, (float) $c->solde_actuel];
                })->all(),
                'Caisses (à l\'instant)',
                ['Solde'],
            );
        }

        if ($autorise('depenses')) {
            $d = $this->depenses($debut, $fin);
            $tableaux[] = new Tableau(
                ['Dépenses' => 'texte', 'Nombre' => 'nombre', 'Montant' => 'montant'],
                [
                    ['Payées sur la période', null, $d['payees']],
                    ['À valider', $d['aValider']['nb'], $d['aValider']['total']],
                    ['Validées, à payer', $d['aPayer']['nb'], $d['aPayer']['total']],
                ],
                'Dépenses',
            );
        }

        if ($autorise('pertes')) {
            $p = $this->pertes($debut, $fin);
            $tableaux[] = new Tableau(
                ['Pertes' => 'texte', 'Nombre' => 'nombre', 'Valeur estimée' => 'montant'],
                [['Déclarées sur la période', $p['nb'], $p['total']]],
                'Pertes',
            );
        }

        if ($autorise('produits-epuises')) {
            $tableaux[] = new Tableau(
                ['Produit' => 'texte', 'Stock' => 'nombre', 'Unité' => 'texte'],
                $this->produitsEpuises()->map(fn (Product $p) => [$p->name, $p->stock, $p->unite])->all(),
                'Produits épuisés (à l\'instant)',
            );
        }

        if ($autorise('personnel')) {
            $pe = $this->personnel();
            $tableaux[] = new Tableau(
                ['Personnel' => 'texte', 'Valeur' => 'nombre', 'Montant' => 'montant'],
                [
                    ['Employés actifs', $pe['actifs'], null],
                    ["Présents aujourd'hui", $pe['presents'], null],
                    ['Congés à traiter', $pe['congesAttente'], null],
                    ['Paies validées à payer', $pe['aPayer']['nb'], $pe['aPayer']['total']],
                ],
                'Personnel (à l\'instant)',
            );
        }

        if ($autorise('resultat-mois')) {
            $rm = $this->resultatMois();
            $tableaux[] = new Tableau(
                ['Résultat du mois' => 'texte', 'Mois en cours' => 'montant', 'Même période du mois précédent' => 'montant'],
                array_map(fn ($cle) => [CompteResultat::POSTES[$cle][0], $rm['actuel'][$cle], $rm['precedent'][$cle]],
                    ['chiffre_affaires', 'marge', 'charges', 'resultat']),
                'Résultat du mois ('.$rm['libelle'].')',
            );
        }

        if ($autorise('dettes-fournisseurs')) {
            $df = $this->dettesFournisseurs();
            $tableaux[] = new Tableau(
                ['Dettes fournisseurs' => 'texte', 'Nombre' => 'nombre', 'Montant' => 'montant'],
                [
                    ['Reste à payer', $df['nb'], $df['total']],
                    ['Dont échéance dépassée', $df['retard']['nb'], $df['retard']['total']],
                ],
                'Dettes fournisseurs (à l\'instant)',
            );
        }

        return new Export(
            'Tableau de bord · '.self::PERIODES[$this->periode],
            $tableaux,
            'Période : du '.$debut->format('d/m/Y H:i').' au '.$fin->format('d/m/Y H:i'),
        );
    }

    private static function arrondi(?float $valeur): ?float
    {
        return $valeur === null ? null : round($valeur, 1);
    }

    // ------------------------------------------------------------------
    // Disposition des cartes (mémorisée par utilisateur)
    // ------------------------------------------------------------------

    /** Nouvel ordre des cartes affichées, envoyé par le glisser-déposer. */
    public function reordonner(array $ids): void
    {
        $disposition = $this->disposition();

        $nouvelle = [];
        foreach ($ids as $id) {
            if (is_string($id) && $this->autorisee($id) && ! $disposition[$id]['hidden']) {
                $nouvelle[$id] = $disposition[$id];
            }
        }
        // Cartes masquées, non autorisées ou absentes de la liste : ordre relatif conservé, à la suite.
        $this->enregistrer($nouvelle + $disposition);
    }

    public function largeur(string $id, int $largeur): void
    {
        if (! $this->autorisee($id) || ! array_key_exists($largeur, self::LARGEURS)) {
            return;
        }

        $disposition = $this->disposition();
        $disposition[$id]['w'] = $largeur;
        $this->enregistrer($disposition);
    }

    public function masquer(string $id): void
    {
        if (! $this->autorisee($id)) {
            return;
        }

        $disposition = $this->disposition();
        $disposition[$id]['hidden'] = true;
        $this->enregistrer($disposition);
    }

    /** Réaffiche une carte masquée, en fin de grille. */
    public function afficher(string $id): void
    {
        if (! $this->autorisee($id)) {
            return;
        }

        $disposition = $this->disposition();
        $carte = $disposition[$id];
        unset($disposition[$id]);
        $carte['hidden'] = false;
        $disposition[$id] = $carte;
        $this->enregistrer($disposition);
    }

    public function reinitialiser(): void
    {
        auth()->user()->forceFill(['dashboard_layout' => null])->save();
    }

    /**
     * Disposition de l'utilisateur, indexée par id et dans l'ordre d'affichage.
     * Tolère des données anciennes ou corrompues : ids inconnus ou en double ignorés,
     * largeurs invalides ramenées à la valeur par défaut, cartes manquantes ajoutées à la fin.
     *
     * @return array<string, array{id: string, w: int, hidden: bool}>
     */
    private function disposition(): array
    {
        $enregistree = auth()->user()?->dashboard_layout;
        $disposition = [];

        foreach (is_array($enregistree) ? $enregistree : [] as $entree) {
            $id = is_array($entree) ? ($entree['id'] ?? null) : null;
            if (! is_string($id) || ! isset(self::WIDGETS[$id]) || isset($disposition[$id])) {
                continue;
            }

            $largeur = (int) ($entree['w'] ?? 0);
            $disposition[$id] = [
                'id'     => $id,
                'w'      => array_key_exists($largeur, self::LARGEURS) ? $largeur : self::WIDGETS[$id][2],
                'hidden' => (bool) ($entree['hidden'] ?? false),
            ];
        }

        foreach (self::WIDGETS as $id => [, , $largeur]) {
            $disposition[$id] ??= ['id' => $id, 'w' => $largeur, 'hidden' => false];
        }

        return $disposition;
    }

    private function enregistrer(array $disposition): void
    {
        auth()->user()->forceFill(['dashboard_layout' => array_values($disposition)])->save();
    }

    private function autorisee(string $id): bool
    {
        return isset(self::WIDGETS[$id]) && Gate::allows(self::WIDGETS[$id][1]);
    }

    /**
     * Période choisie et même portion de la période précédente
     * (ex. aujourd'hui jusqu'à maintenant vs hier jusqu'à la même heure).
     *
     * @return array{CarbonImmutable, CarbonImmutable, CarbonImmutable, CarbonImmutable}
     */
    private function intervalle(): array
    {
        $fin = CarbonImmutable::now();

        [$debut, $decaler] = match ($this->periode) {
            '7j'    => [$fin->startOfDay()->subDays(6), fn (CarbonImmutable $d) => $d->subDays(7)],
            '30j'   => [$fin->startOfDay()->subDays(29), fn (CarbonImmutable $d) => $d->subDays(30)],
            'mois'  => [$fin->startOfMonth(), fn (CarbonImmutable $d) => $d->subMonthNoOverflow()],
            'annee' => [$fin->startOfYear(), fn (CarbonImmutable $d) => $d->subYearNoOverflow()],
            default => [$fin->startOfDay(), fn (CarbonImmutable $d) => $d->subDay()],
        };

        return [$debut, $fin, $decaler($debut), $decaler($fin)];
    }

    private function encaissements(CarbonImmutable $debut, CarbonImmutable $fin)
    {
        return MouvementCaisse::query()
            ->where('type', 'encaissement')
            ->whereBetween('created_at', [$debut, $fin]);
    }

    /**
     * Factures de projet réglées sur la période, comptées dans le CA pour leur montant HT.
     * paye_le n'a pas d'heure : le dernier jour, seules comptent celles enregistrées avant $fin
     * (sinon « hier » serait compté en entier face à « aujourd'hui » en cours).
     */
    private function facturesReglees(CarbonImmutable $debut, CarbonImmutable $fin)
    {
        return Facture::query()
            ->where('statut', 'payee')
            ->whereBetween('paye_le', [$debut->toDateString(), $fin->toDateString()])
            ->where(fn ($q) => $q->where('paye_le', '<', $fin->toDateString())->orWhere('updated_at', '<=', $fin));
    }

    private function ventes(CarbonImmutable $debut, CarbonImmutable $fin, CarbonImmutable $precDebut, CarbonImmutable $precFin): array
    {
        $agreger = function (CarbonImmutable $d, CarbonImmutable $f): array {
            $ligne = $this->encaissements($d, $f)
                ->toBase()
                // Une commande payée en mixte a un encaissement par mode : on compte les commandes.
                ->selectRaw('COUNT(DISTINCT commande_id) as nb, COALESCE(SUM(montant), 0) as total')
                ->first();

            $nb      = (int) $ligne->nb;
            $total   = (float) $ligne->total;
            $projets = (float) $this->facturesReglees($d, $f)->sum('total_ht');

            // Nombre de ventes et panier moyen : restaurant seul. CA : ventes + factures de projets (HT).
            return [
                'nb'      => $nb,
                'ventes'  => $total,
                'projets' => $projets,
                'total'   => $total + $projets,
                'panier'  => $nb > 0 ? $total / $nb : 0.0,
            ];
        };

        $actuel    = $agreger($debut, $fin);
        $precedent = $agreger($precDebut, $precFin);

        $enCours = Commande::query()
            ->whereIn('statut', self::STATUTS_EN_COURS)
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(montant_total), 0) as total')
            ->first();

        return [
            'ca'         => $actuel['total'],
            'ca_projets' => $actuel['projets'],
            'nb'        => $actuel['nb'],
            'panier'    => $actuel['panier'],
            'variation' => [
                'ca'     => self::variation($actuel['total'], $precedent['total']),
                'nb'     => self::variation($actuel['nb'], $precedent['nb']),
                'panier' => self::variation($actuel['panier'], $precedent['panier']),
            ],
            'enCours'   => ['nb' => (int) $enCours->nb, 'total' => (float) $enCours->total],
        ];
    }

    /** Variation en % par rapport à la période précédente, null si elle vaut 0. */
    private static function variation(float $actuel, float $precedent): ?float
    {
        return $precedent > 0 ? ($actuel - $precedent) / $precedent * 100 : null;
    }

    private function graphiques(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        // Unité du graphique : par heure sur une journée, par mois sur l'année, par jour sinon.
        $unite = match ($this->periode) {
            'jour'  => 'heure',
            'annee' => 'mois',
            default => 'jour',
        };

        $cle = match ($unite) {
            'heure' => 'HOUR(created_at)',
            'mois'  => "DATE_FORMAT(created_at, '%Y-%m')",
            default => 'DATE(created_at)',
        };

        // Factures de projets : regroupées par date de règlement. Par heure, paye_le n'en ayant pas,
        // on prend l'heure d'enregistrement du règlement (une facture réglée n'est plus modifiée).
        $cleProjets = match ($unite) {
            'heure' => 'HOUR(updated_at)',
            'mois'  => "DATE_FORMAT(paye_le, '%Y-%m')",
            default => 'DATE(paye_le)',
        };

        $totaux = $this->encaissements($debut, $fin)
            ->toBase()
            ->selectRaw($cle.' as cle, SUM(montant) as total')
            ->groupBy('cle')
            ->pluck('total', 'cle');

        $totauxProjets = $this->facturesReglees($debut, $fin)
            ->toBase()
            ->selectRaw($cleProjets.' as cle, SUM(total_ht) as total')
            ->groupBy('cle')
            ->pluck('total', 'cle');

        $labels  = [];
        $cles    = [];
        if ($unite === 'heure') {
            for ($h = 0; $h <= $fin->hour; $h++) {
                $labels[] = sprintf('%02dh', $h);
                $cles[]   = $h;
            }
        } elseif ($unite === 'mois') {
            for ($mois = $debut->startOfMonth(); $mois->lte($fin); $mois = $mois->addMonthNoOverflow()) {
                $labels[] = ucfirst($mois->locale('fr')->translatedFormat('M'));
                $cles[]   = $mois->format('Y-m');
            }
        } else {
            for ($jour = $debut; $jour->lte($fin); $jour = $jour->addDay()) {
                $labels[] = $jour->format('d/m');
                $cles[]   = $jour->toDateString();
            }
        }

        $valeurs        = array_map(fn ($c) => (float) ($totaux[$c] ?? 0), $cles);
        $valeursProjets = array_map(fn ($c) => (float) ($totauxProjets[$c] ?? 0), $cles);

        // Répartition du CA par mode : ventes (montant encaissé) + factures de projets (HT).
        $paiements = $this->encaissements($debut, $fin)
            ->toBase()
            ->selectRaw('mode_paiement, SUM(montant) as total')
            ->groupBy('mode_paiement')
            ->pluck('total', 'mode_paiement');

        $paiementsProjets = $this->facturesReglees($debut, $fin)
            ->toBase()
            ->selectRaw('mode_paiement, SUM(total_ht) as total')
            ->groupBy('mode_paiement')
            ->pluck('total', 'mode_paiement');

        $parMode = [];
        foreach (Facture::MODES as $mode => $libelle) {
            $montant = (float) ($paiements[$mode] ?? 0) + (float) ($paiementsProjets[$mode] ?? 0);
            // Espèces et Mobile Money toujours affichés ; virement et chèque seulement s'il y en a.
            if ($montant > 0 || in_array($mode, Facture::MODES_CAISSE, true)) {
                $parMode[$libelle] = $montant;
            }
        }

        return [
            'unite'          => $unite,
            'labels'         => $labels,
            'valeurs'        => $valeurs,
            'valeursProjets' => $valeursProjets,
            'paiements'      => $parMode,
        ];
    }

    private function topProduits(CarbonImmutable $debut, CarbonImmutable $fin): Collection
    {
        return CommandeProduit::query()
            ->join('commandes', 'commandes.id', '=', 'commande_produits.commande_id')
            ->whereNull('commandes.deleted_at')
            ->where('commandes.statut', 'payee')
            // whereExists et non join : une commande payée en mixte a deux encaissements,
            // une jointure doublerait ses quantités.
            ->whereExists(function ($q) use ($debut, $fin) {
                $q->selectRaw('1')
                    ->from('mouvements_caisse')
                    ->whereColumn('mouvements_caisse.commande_id', 'commandes.id')
                    ->where('mouvements_caisse.type', 'encaissement')
                    ->whereNull('mouvements_caisse.deleted_at')
                    ->whereBetween('mouvements_caisse.created_at', [$debut, $fin]);
            })
            ->groupBy('commande_produits.product_id')
            ->selectRaw('commande_produits.product_id, SUM(commande_produits.quantite) as quantite_vendue, SUM(commande_produits.sous_total) as montant_vendu')
            ->orderByDesc('montant_vendu')
            ->limit(5)
            ->with(['produit' => fn ($q) => $q->withTrashed()])
            ->get();
    }

    private function dernieresCommandes(): Collection
    {
        return Commande::query()
            ->latest()
            ->limit(6)
            ->get(['id', 'numero', 'statut', 'montant_total', 'remise_montant', 'created_at']);
    }

    private function caisses(): Collection
    {
        return Caisse::query()
            ->where('statut', 'active')
            ->with(['sessions' => fn ($q) => $q->where('statut', 'ouverte')->latest()->with('user:id,name')])
            ->orderBy('nom')
            ->get();
    }

    private function depenses(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $compter = fn (string $statut) => Depense::query()
            ->where('statut', $statut)
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(montant), 0) as total')
            ->first();

        $aValider = $compter('en_attente');
        $aPayer   = $compter('valide');

        return [
            // Activité quotidienne : les dépenses de projet sont suivies sur leur projet.
            'payees'   => (float) Depense::query()->where('statut', 'paye')->whereNull('projet_id')->whereBetween('paye_le', [$debut, $fin])->sum('montant'),
            'aValider' => ['nb' => (int) $aValider->nb, 'total' => (float) $aValider->total],
            'aPayer'   => ['nb' => (int) $aPayer->nb, 'total' => (float) $aPayer->total],
        ];
    }

    private function pertes(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $ligne = Perte::query()
            ->whereBetween('created_at', [$debut, $fin])
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(valeur_estimee), 0) as total')
            ->first();

        return ['nb' => (int) $ligne->nb, 'total' => (float) $ligne->total];
    }

    /**
     * Résultat du mois en cours (quelle que soit la période choisie), comparé à la même portion du mois précédent
     * (ex. du 1er au 18 décembre vs du 1er au 18 novembre). Même calcul que l'écran Compte de résultat.
     */
    private function resultatMois(): array
    {
        $fin   = CarbonImmutable::now();
        $debut = $fin->startOfMonth();

        $actuel    = CompteResultat::calculer($debut, $fin);
        $precedent = CompteResultat::calculer($debut->subMonthNoOverflow(), $fin->subMonthNoOverflow());

        return [
            'actuel'    => $actuel,
            'precedent' => $precedent,
            'variation' => self::variation($actuel['resultat'], $precedent['resultat']),
            'libelle'   => ucfirst($debut->locale('fr')->translatedFormat('F Y')),
        ];
    }

    /** Dettes fournisseurs à l'instant : reste dû des approvisionnements, dont en retard, et prochaines échéances. */
    private function dettesFournisseurs(): array
    {
        $agreger = fn ($requete) => $requete
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(montant_total - montant_paye), 0) as total')
            ->first();

        $tout   = $agreger(Approvisionnement::query()->avecReste());
        $retard = $agreger(Approvisionnement::query()->echeanceDepassee());

        return [
            'nb'         => (int) $tout->nb,
            'total'      => (float) $tout->total,
            'retard'     => ['nb' => (int) $retard->nb, 'total' => (float) $retard->total],
            'prochaines' => Approvisionnement::query()
                ->avecReste()
                ->whereNotNull('date_echeance')
                ->with('fournisseur:id,name')
                ->orderBy('date_echeance')
                ->limit(3)
                ->get(['id', 'numero', 'fournisseur_id', 'montant_total', 'montant_paye', 'date_echeance']),
        ];
    }

    /** Personnel à l'instant : présents aujourd'hui, congés à traiter, paies validées à payer. */
    private function personnel(): array
    {
        $aPayer = Paie::query()
            ->where('statut', 'validee')
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(net_a_payer), 0) as total')
            ->first();

        return [
            'actifs'        => Employe::actifs()->count(),
            'presents'      => Presence::whereDate('date', today())->whereIn('statut', ['present', 'demi'])
                ->whereHas('employe', fn ($q) => $q->where('statut', 'actif'))->count(),
            'congesAttente' => Conge::where('statut', 'en_attente')->count(),
            'aPayer'        => ['nb' => (int) $aPayer->nb, 'total' => (float) $aPayer->total],
        ];
    }

    /** Produits suivis en stock dont le stock (même règle que Product::stock_actuel) est ≤ 0. */
    private function produitsEpuises(): Collection
    {
        return Reapprovisionnement::produits()['epuises'];
    }
}
