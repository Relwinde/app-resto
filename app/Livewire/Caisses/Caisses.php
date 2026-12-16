<?php

namespace App\Livewire\Caisses;

use App\Models\Caisse;
use App\Models\Category;
use App\Models\Commande;
use App\Models\CommandeProduit;
use App\Models\Product;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;

class Caisses extends Component
{
    public string $vue         = 'commandes';
    public array  $panier      = [];
    public int    $categorieId = 0;
    public string $search      = '';
    public string $table_numero = '';
    public string $client_nom   = '';

    /** Filtre de l'onglet « Commandes en cours » : toutes, ou un statut. */
    public string $filtreStatut = 'toutes';

    /** Statuts affichés dans l'onglet « Commandes en cours », dans l'ordre des filtres. */
    public const STATUTS = [
        'en_attente'     => 'En attente',
        'en_preparation' => 'En préparation',
        'servie'         => 'Servies',
        'payee'          => 'Payées',
    ];

    /** Quantité maximale d'un article saisie au pavé numérique. */
    public const QUANTITE_MAX = 999;

    public function mount(): void
    {
        // Qui peut vendre arrive directement sur le catalogue.
        $this->vue = Gate::allows('Enregistrer Commande') ? 'produits' : 'commandes';
    }

    #[On('session-ouverte')]
    #[On('depense-payee')]
    #[On('commande-encaissee')]
    #[On('session-fermee')]
    #[On('depot-enregistre')]
    public function render()
    {
        Gate::authorize('Voir Caisse');

        $caisseEspeces = Caisse::where('type', 'especes')->where('statut', 'active')->first();
        $caisseMobile  = Caisse::where('type', 'mobile_money')->where('statut', 'active')->first();
        $sessionActive = $caisseEspeces?->sessionActive();

        // Commandes à traiter d'abord (plus récentes en premier), payées ensuite.
        $commandes = Commande::with(['items.produit', 'user'])
            ->whereIn('statut', array_keys(self::STATUTS))
            ->when($sessionActive, fn ($q) => $q->where('session_caisse_id', $sessionActive->id))
            ->orderByRaw("statut = 'payee'")
            ->orderBy('created_at', 'desc')
            ->get();

        $compteurs          = $commandes->countBy('statut');
        $aTraiter           = $commandes->where('statut', '!=', 'payee')->count();
        $commandesAffichees = $this->filtreStatut === 'toutes'
            ? $commandes
            : $commandes->where('statut', $this->filtreStatut);

        // Stock en une requête (même règle que Product::stock_actuel) au lieu de deux requêtes par produit.
        $produits = Product::with('category:id,name')
            ->when($this->categorieId, fn ($q) => $q->where('category_id', $this->categorieId))
            ->when($this->search, fn ($q) => $this->filtrerRecherche($q, $this->search))
            ->whereNotNull('prix_vente')
            ->withSum('stockMovements as entrees', 'quantite')
            ->withSum(['commandeItems as vendus' => fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('statut', 'payee'))], 'quantite')
            ->orderBy('name')
            ->get()
            ->each(function (Product $p) {
                $p->stock_dispo = $p->is_suppliable ? (float) $p->entrees - (float) $p->vendus : null;
            });

        // Catégories ayant au moins un produit vendable, avec leur nombre de produits.
        $categories = Category::withCount(['products' => fn ($q) => $q->whereNotNull('prix_vente')])
            ->orderBy('name')
            ->get()
            ->where('products_count', '>', 0);

        $total    = collect($this->panier)->sum('sous_total');
        $articles = (int) collect($this->panier)->sum('quantite');

        return view('livewire.caisses.caisse', compact(
            'caisseEspeces', 'caisseMobile', 'sessionActive', 'commandes', 'commandesAffichees', 'compteurs', 'aTraiter',
            'produits', 'categories', 'total', 'articles'
        ))->layout('components.layouts.app', ['title' => 'Caisse', 'modeCaisse' => true]);
    }

    // ── Panier ────────────────────────────────────────────────────────────────

    public function ajouterProduit(int $id): void
    {
        $this->ajouter($id);
    }

    /** Entrée dans la recherche : ajoute le produit s'il n'y a pas d'ambiguïté, puis vide la recherche. */
    public function ajouterRecherche(): void
    {
        $terme = trim($this->search);
        if ($terme === '') {
            return;
        }

        // Code-barres tapé ou scanné dans la recherche : le produit est ajouté directement.
        // Un lecteur réglé en QWERTY sur un PC en AZERTY écrit « &é"'(-è_çà » à la place des chiffres.
        $code = strtr($terme, ['&' => '1', 'é' => '2', '"' => '3', "'" => '4', '(' => '5', '-' => '6', 'è' => '7', '_' => '8', 'ç' => '9', 'à' => '0']);
        if (ctype_digit($code) && ($parCode = $this->produitParCode($code))) {
            if ($this->ajouter($parCode->id)) {
                $this->search = '';
            }
            return;
        }

        $candidats = $this->filtrerRecherche(Product::whereNotNull('prix_vente'), $terme)
            ->when($this->categorieId, fn ($q) => $q->where('category_id', $this->categorieId))
            ->get(['id', 'name']);

        $produit = $candidats->first(fn (Product $p) => mb_strtolower($p->name) === mb_strtolower($terme))
            ?? ($candidats->count() === 1 ? $candidats->first() : null);

        if (! $produit) {
            $this->dispatch('notify', type: 'warning', message: $candidats->isEmpty()
                ? 'Aucun produit ne correspond.'
                : 'Plusieurs produits correspondent : précisez la recherche ou cliquez sur le produit.');
            return;
        }

        if ($this->ajouter($produit->id)) {
            $this->search = '';
        }
    }

    /**
     * Scan d'un code-barres (lecteur USB, n'importe où sur la page) : le produit s'ajoute au panier,
     * qui démarre s'il est vide ; un produit déjà présent passe à la quantité suivante.
     */
    public function scanner(string $code): void
    {
        Gate::authorize('Enregistrer Commande');

        $code    = trim($code);
        $produit = $this->produitParCode($code);

        if (! $produit) {
            $this->dispatch('notify', message: "Code-barres inconnu : {$code}.", type: 'error');
            return;
        }

        $this->vue = 'produits';
        $this->ajouter($produit->id);
    }

    /** Recherche de la caisse : par nom ou par code-barres (même partiel), comme sur la page Produits. */
    private function filtrerRecherche($requete, string $terme)
    {
        $terme = trim($terme);

        return $requete->where(fn ($q) => $q->where('name', 'like', "%{$terme}%")->orWhere('code', 'like', "%{$terme}%"));
    }

    private function produitParCode(string $code): ?Product
    {
        return $code === '' ? null : Product::whereNotNull('prix_vente')->where('code', $code)->first();
    }

    /** Ajoute une unité du produit au panier ; false si le stock ne le permet pas. */
    private function ajouter(int $id): bool
    {
        $produit = Product::find($id);
        if (! $produit) {
            return false;
        }

        $quantiteCible = ($this->panier[$id]['quantite'] ?? 0) + 1;

        if ($produit->is_suppliable && $quantiteCible > $produit->stock_actuel) {
            $this->dispatch('notify', message: "Stock insuffisant pour {$produit->name}.", type: 'error');
            return false;
        }

        if (isset($this->panier[$id])) {
            $this->panier[$id]['quantite']++;
            $this->panier[$id]['sous_total'] = $this->panier[$id]['quantite'] * $this->panier[$id]['prix_unitaire'];
        } else {
            $this->panier[$id] = [
                'product_id'    => $produit->id,
                'nom'           => $produit->name,
                'prix_unitaire' => (float) $produit->prix_vente,
                'quantite'      => 1,
                'sous_total'    => (float) $produit->prix_vente,
            ];
        }

        return true;
    }

    public function incrementer(int $id): void
    {
        if (! isset($this->panier[$id])) {
            return;
        }

        $produit = Product::find($id);

        if ($produit && $produit->is_suppliable && ($this->panier[$id]['quantite'] + 1) > $produit->stock_actuel) {
            $this->dispatch('notify', message: "Stock insuffisant pour {$produit->name}.", type: 'error');
            return;
        }

        $this->panier[$id]['quantite']++;
        $this->panier[$id]['sous_total'] = $this->panier[$id]['quantite'] * $this->panier[$id]['prix_unitaire'];
    }

    /** Quantité saisie au pavé numérique : 0 retire l'article ; refusée au-delà du stock disponible. */
    public function definirQuantite(int $id, int $quantite): void
    {
        if (! isset($this->panier[$id])) {
            return;
        }

        if ($quantite <= 0) {
            unset($this->panier[$id]);
            return;
        }

        if ($quantite > self::QUANTITE_MAX) {
            $this->dispatch('notify', message: 'Quantité maximale : '.self::QUANTITE_MAX.'.', type: 'error');
            return;
        }

        $produit = Product::find($id);
        if ($produit && $produit->is_suppliable && $quantite > $produit->stock_actuel) {
            $stock = rtrim(rtrim(number_format((float) $produit->stock_actuel, 2, ',', ' '), '0'), ',');
            $this->dispatch('notify', message: "Stock insuffisant pour {$produit->name} (disponible : {$stock}).", type: 'error');
            return;
        }

        $this->panier[$id]['quantite']   = $quantite;
        $this->panier[$id]['sous_total'] = $quantite * $this->panier[$id]['prix_unitaire'];
    }

    public function decrementer(int $id): void
    {
        if (! isset($this->panier[$id])) {
            return;
        }
        if ($this->panier[$id]['quantite'] > 1) {
            $this->panier[$id]['quantite']--;
            $this->panier[$id]['sous_total'] = $this->panier[$id]['quantite'] * $this->panier[$id]['prix_unitaire'];
        } else {
            unset($this->panier[$id]);
        }
    }

    public function retirer(int $id): void
    {
        unset($this->panier[$id]);
    }

    public function vider(): void
    {
        $this->panier       = [];
        $this->table_numero = '';
        $this->client_nom   = '';
    }

    // ── Enregistrement commande ───────────────────────────────────────────────

    /** Enregistre le panier en commande ; avec $encaisser, ouvre ensuite l'encaissement (vente au comptoir). */
    public function enregistrerCommande(bool $encaisser = false): void
    {
        Gate::authorize('Enregistrer Commande');

        if (empty($this->panier)) {
            return;
        }

        $caisse        = Caisse::where('type', 'especes')->where('statut', 'active')->first();
        $sessionActive = $caisse?->sessionActive();
        $total         = collect($this->panier)->sum('sous_total');

        $commande = Commande::create([
            'numero'            => Commande::genererNumero(),
            'caisse_id'         => $caisse?->id,
            'session_caisse_id' => $sessionActive?->id,
            'user_id'           => auth()->id(),
            'table_numero'      => $this->table_numero ?: null,
            'client_nom'        => $this->client_nom ?: null,
            'statut'            => 'en_attente',
            'montant_total'     => $total,
        ]);

        foreach ($this->panier as $item) {
            CommandeProduit::create([
                'commande_id'   => $commande->id,
                'product_id'    => $item['product_id'],
                'quantite'      => $item['quantite'],
                'prix_unitaire' => $item['prix_unitaire'],
                'sous_total'    => $item['sous_total'],
            ]);
        }

        // On reste sur le catalogue pour le client suivant.
        $this->vider();
        $this->dispatch('commande-enregistree');

        if ($encaisser && $sessionActive && Gate::allows('Encaisser Commande')) {
            $this->dispatch('openModal', component: 'caisses.modals.encaisser-commande', arguments: ['commande' => $commande->id]);
        } else {
            $this->dispatch('notify', message: "Commande {$commande->numero} enregistrée.", type: 'success');
        }
    }

    // ── Gestion statuts ───────────────────────────────────────────────────────

    public function changerStatut(int $commandeId, string $statut): void
    {
        Gate::authorize('Changer Statut Commande');

        $transitions = [
            'en_attente'     => 'en_preparation',
            'en_preparation' => 'servie',
        ];

        $commande = Commande::findOrFail($commandeId);

        if (! isset($transitions[$commande->statut]) || $transitions[$commande->statut] !== $statut) {
            return;
        }

        $commande->update(['statut' => $statut]);
    }

    // ── Event listeners ───────────────────────────────────────────────────────

    #[On('commande-enregistree')]
    #[On('commande-statut-change')]
    #[On('commande-encaissee')]
    #[On('commande-annulee')]
    public function onRefresh(): void {}
}
