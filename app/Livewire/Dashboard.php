<?php

namespace App\Livewire;

use App\Models\Caisse;
use App\Models\Commande;
use App\Models\CommandeProduit;
use App\Models\Depense;
use App\Models\MouvementCaisse;
use App\Models\Perte;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    public const PERIODES = [
        'jour' => "Aujourd'hui",
        '7j'   => '7 jours',
        '30j'  => '30 jours',
        'mois' => 'Ce mois',
    ];

    private const COMPARAISONS = [
        'jour' => 'vs hier',
        '7j'   => 'vs 7 j précédents',
        '30j'  => 'vs 30 j précédents',
        'mois' => 'vs mois précédent',
    ];

    private const STATUTS_EN_COURS = ['en_attente', 'en_preparation', 'servie'];

    #[Url]
    public string $periode = 'jour';

    public function render()
    {
        if (! array_key_exists($this->periode, self::PERIODES)) {
            $this->periode = 'jour';
        }

        [$debut, $fin, $precDebut, $precFin] = $this->intervalle();

        $voirCommandes = Gate::allows('Voir Commandes');

        $donnees = [
            'ventes'             => $voirCommandes ? $this->ventes($debut, $fin, $precDebut, $precFin) : null,
            'graphiques'         => $voirCommandes ? $this->graphiques($debut, $fin) : null,
            'topProduits'        => $voirCommandes ? $this->topProduits($debut, $fin) : null,
            'dernieresCommandes' => $voirCommandes ? $this->dernieresCommandes() : null,
            'caisses'            => Gate::allows('Voir Journal Caisse') ? $this->caisses() : null,
            'depenses'           => Gate::allows('Voir Dépenses') ? $this->depenses($debut, $fin) : null,
            'pertes'             => Gate::allows('Voir Pertes') ? $this->pertes($debut, $fin) : null,
            'produitsEpuises'    => Gate::allows('Voir Produits') ? $this->produitsEpuises() : null,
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
            'periodes'    => self::PERIODES,
            'comparaison' => self::COMPARAISONS[$this->periode],
            'aucunBloc'   => collect($donnees)->every(fn ($bloc) => $bloc === null),
        ])->layout('components.layouts.app', ['title' => 'Accueil']);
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

    private function ventes(CarbonImmutable $debut, CarbonImmutable $fin, CarbonImmutable $precDebut, CarbonImmutable $precFin): array
    {
        $agreger = function (CarbonImmutable $d, CarbonImmutable $f): array {
            $ligne = $this->encaissements($d, $f)
                ->toBase()
                ->selectRaw('COUNT(*) as nb, COALESCE(SUM(montant), 0) as total')
                ->first();

            $nb    = (int) $ligne->nb;
            $total = (float) $ligne->total;

            return ['nb' => $nb, 'total' => $total, 'panier' => $nb > 0 ? $total / $nb : 0.0];
        };

        $actuel    = $agreger($debut, $fin);
        $precedent = $agreger($precDebut, $precFin);

        $enCours = Commande::query()
            ->whereIn('statut', self::STATUTS_EN_COURS)
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(montant_total), 0) as total')
            ->first();

        return [
            'ca'        => $actuel['total'],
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
        $parHeure = $this->periode === 'jour';

        $totaux = $this->encaissements($debut, $fin)
            ->toBase()
            ->selectRaw(($parHeure ? 'HOUR(created_at)' : 'DATE(created_at)').' as cle, SUM(montant) as total')
            ->groupBy('cle')
            ->pluck('total', 'cle');

        $labels  = [];
        $valeurs = [];
        if ($parHeure) {
            for ($h = 0; $h <= $fin->hour; $h++) {
                $labels[]  = sprintf('%02dh', $h);
                $valeurs[] = (float) ($totaux[$h] ?? 0);
            }
        } else {
            for ($jour = $debut; $jour->lte($fin); $jour = $jour->addDay()) {
                $labels[]  = $jour->format('d/m');
                $valeurs[] = (float) ($totaux[$jour->toDateString()] ?? 0);
            }
        }

        $paiements = $this->encaissements($debut, $fin)
            ->toBase()
            ->selectRaw('mode_paiement, SUM(montant) as total')
            ->groupBy('mode_paiement')
            ->pluck('total', 'mode_paiement');

        return [
            'labels'    => $labels,
            'valeurs'   => $valeurs,
            'paiements' => [
                'Espèces'      => (float) ($paiements['especes'] ?? 0),
                'Mobile Money' => (float) ($paiements['mobile_money'] ?? 0),
            ],
        ];
    }

    private function topProduits(CarbonImmutable $debut, CarbonImmutable $fin): Collection
    {
        return CommandeProduit::query()
            ->join('commandes', 'commandes.id', '=', 'commande_produits.commande_id')
            ->join('mouvements_caisse', function ($join) {
                $join->on('mouvements_caisse.commande_id', '=', 'commandes.id')
                    ->where('mouvements_caisse.type', 'encaissement')
                    ->whereNull('mouvements_caisse.deleted_at');
            })
            ->whereNull('commandes.deleted_at')
            ->where('commandes.statut', 'payee')
            ->whereBetween('mouvements_caisse.created_at', [$debut, $fin])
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
            ->get(['id', 'numero', 'statut', 'montant_total', 'created_at']);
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
            'payees'   => (float) Depense::query()->where('statut', 'paye')->whereBetween('paye_le', [$debut, $fin])->sum('montant'),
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

    /** Produits suivis en stock dont le stock (même règle que Product::stock_actuel) est ≤ 0. */
    private function produitsEpuises(): Collection
    {
        return Product::query()
            ->where('is_suppliable', true)
            ->withSum('stockMovements as entrees', 'quantite')
            ->withSum(['commandeItems as vendus' => fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('statut', 'payee'))], 'quantite')
            ->orderBy('name')
            ->get()
            ->map(function (Product $produit) {
                $produit->stock = (float) $produit->entrees - (float) $produit->vendus;
                return $produit;
            })
            ->filter(fn (Product $produit) => $produit->stock <= 0)
            ->values();
    }
}
