<?php

namespace App\Support\Recherche;

use App\Livewire\Caisses\Depenses;
use App\Livewire\Commandes\Commandes;
use App\Models\Approvisionnement;
use App\Models\Commande;
use App\Models\Depense;
use App\Models\Employe;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\Partenaire;
use App\Models\Product;
use App\Models\Projet;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Recherche globale du header : pages du menu et enregistrements, groupés par type.
 *
 * Un groupe n'est proposé que si l'utilisateur a la permission de voir la page correspondante.
 * Un résultat mène soit à une page (url), soit à une fenêtre ouverte sur la page courante (modal).
 * Comparaison LIKE : la collation MySQL ignore la casse et les accents.
 */
final class RechercheGlobale
{
    public const MIN_CARACTERES = 2;

    /** Résultats au plus par groupe. */
    private const PAR_GROUPE = 5;

    /**
     * @return list<array{titre: string, icone: string, resultats: list<array{titre: string, detail: ?string, url?: string, modal?: array{component: string, arguments: array}}>}>
     */
    public static function rechercher(string $terme, User $user): array
    {
        $terme = trim($terme);
        if (mb_strlen($terme) < self::MIN_CARACTERES) {
            return [];
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $terme).'%';
        $peut = fn (string ...$permissions) => collect($permissions)->contains(fn ($p) => $user->can($p));

        $groupes = [
            ['Pages', 'fa fa-compass', self::pages($terme, $peut)],
            ['Produits', 'fa fa-box', $peut('Voir Produits') ? self::produits($like) : []],
            ['Commandes', 'fa fa-receipt', $peut('Voir Commandes') ? self::commandes($like, $peut('Voir Détail Commande')) : []],
            ['Approvisionnements', 'fa fa-truck', $peut('Voir Approvisionnements') ? self::approvisionnements($like) : []],
            ['Dépenses', 'fa fa-file-invoice-dollar', $peut('Voir Dépenses') ? self::depenses($like) : []],
            ['Factures', 'fa fa-file-invoice-dollar', $peut('Facturer Projet') ? self::factures($like) : []],
            ['Projets', 'fa fa-briefcase', $peut('Initier Projet', 'Facturer Projet') ? self::projets($like) : []],
            ['Employés', 'fa fa-id-badge', $peut('Voir Personnel') ? self::employes($like) : []],
            ['Partenaires', 'fa fa-handshake', $peut('Initier Projet', 'Facturer Projet') ? self::partenaires($like) : []],
            ['Fournisseurs', 'fa fa-store', $peut('Voir Fournisseurs') ? self::fournisseurs($like) : []],
            ['Utilisateurs', 'fa fa-users', $peut('Voir Utilisateurs') ? self::utilisateurs($like) : []],
        ];

        return collect($groupes)
            ->filter(fn ($g) => $g[2] !== [])
            ->map(fn ($g) => ['titre' => $g[0], 'icone' => $g[1], 'resultats' => $g[2]])
            ->values()
            ->all();
    }

    /** Pages du menu : libellé, rubrique et mots-clés, comparés sans casse ni accents. Même liste et permissions que le menu. */
    private static function pages(string $terme, callable $peut): array
    {
        // [libellé, rubrique, route, permissions (une suffit, aucune = tout le monde), mots-clés]
        $pages = [
            ['Accueil', 'Tableau de bord', 'dashboard', [], 'dashboard tableau de bord statistiques'],
            ['Caisse', 'Ventes', 'caisse', ['Voir Caisse'], 'vente encaisser panier commande'],
            ['Sessions', 'Ventes', 'caisse.sessions', ['Voir Sessions Caisse'], 'session ouverture fermeture caisse'],
            ['Journal', 'Ventes', 'caisse.mouvements', ['Voir Journal Caisse'], 'mouvements caisse entrees sorties'],
            ['Dépenses', 'Ventes', 'caisse.depenses', ['Voir Dépenses'], 'bon depense achat'],
            ['Commandes', 'Ventes', 'commandes', ['Voir Commandes'], 'ventes historique'],
            ['Produits', 'Stock', 'produits', ['Voir Produits'], 'articles stock etiquettes code barre'],
            ['Catégories', 'Stock', 'categories', ['Voir Catégories'], 'familles'],
            ['Approvisionnements', 'Stock', 'approvisionnements', ['Voir Approvisionnements'], 'achats entrees stock livraison'],
            ['Pertes', 'Stock', 'pertes', ['Voir Pertes'], 'casse perime'],
            ['Fournisseurs', 'Stock', 'fournisseurs', ['Voir Fournisseurs'], ''],
            ['Employés', 'Personnel', 'personnel.employes', ['Voir Personnel'], 'personnel salaries'],
            ['Présences', 'Personnel', 'personnel.presences', ['Gérer Présences'], 'pointage absences'],
            ['Congés', 'Personnel', 'personnel.conges', ['Voir Congés'], 'vacances absence'],
            ['Avances', 'Personnel', 'personnel.avances', ['Gérer Avances'], 'acompte pret'],
            ['Paies', 'Personnel', 'personnel.paies', ['Voir Paies'], 'salaire bulletin paie'],
            ['Projets', 'Projets', 'projets.index', ['Initier Projet', 'Facturer Projet'], 'chantier prestation'],
            ['Factures', 'Projets', 'projets.factures', ['Facturer Projet'], 'facturation'],
            ['Partenaires', 'Projets', 'projets.partenaires', ['Initier Projet'], 'clients'],
            ['Compte de résultat', 'Comptabilité', 'comptabilite.resultat', ['Voir Compte de Résultat'], 'benefice perte marge chiffre affaires charges'],
            ['Trésorerie', 'Comptabilité', 'comptabilite.tresorerie', ['Voir Trésorerie'], 'flux soldes caisses banque'],
            ['Créances, dettes & TVA', 'Comptabilité', 'comptabilite.creances', ['Voir Créances et Dettes'], 'balance agee impayes fournisseurs clients tva'],
            ['Journal comptable', 'Comptabilité', 'comptabilite.journal', ['Voir Journal Comptable'], 'syscohada ecritures grand livre balance comptes'],
            ['Utilisateurs', 'Administration', 'utilisateurs', ['Voir Utilisateurs'], 'comptes'],
            ['Rôles', 'Administration', 'roles', ['Voir Rôles'], 'permissions droits'],
            ['Paramètres', 'Administration', 'parametres.boutique', ['Gérer Paramètres'], 'boutique configuration tva logo'],
            ['Notifications', 'Compte', 'notifications', [], 'alertes'],
        ];

        $cle = Str::slug($terme, ' ');

        return collect($pages)
            ->filter(fn ($p) => $p[3] === [] || $peut(...$p[3]))
            ->filter(fn ($p) => str_contains(Str::slug($p[0].' '.$p[1].' '.$p[4], ' '), $cle))
            // Libellé qui commence par le terme d'abord.
            ->sortBy(fn ($p) => str_starts_with(Str::slug($p[0], ' '), $cle) ? 0 : 1)
            ->take(self::PAR_GROUPE)
            ->map(fn ($p) => ['titre' => $p[0], 'detail' => $p[1], 'url' => route($p[2])])
            ->values()
            ->all();
    }

    private static function produits(string $like): array
    {
        return Product::query()
            ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('code', 'like', $like))
            ->orderBy('name')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'name', 'code', 'prix_vente'])
            ->map(fn (Product $p) => [
                'titre'  => $p->name,
                'detail' => self::joindre([self::fcfa($p->prix_vente), $p->code]),
                'url'    => route('produits', ['recherche' => $p->name]),
            ])
            ->all();
    }

    private static function commandes(string $like, bool $detail): array
    {
        return Commande::query()
            ->where(fn (Builder $q) => $q->where('numero', 'like', $like)
                ->orWhere('client_nom', 'like', $like)
                ->orWhere('table_numero', 'like', $like))
            ->latest('id')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'numero', 'client_nom', 'table_numero', 'statut', 'montant_total', 'remise_montant', 'created_at'])
            ->map(fn (Commande $c) => [
                'titre'  => $c->numero,
                'detail' => self::joindre([
                    Commandes::STATUTS[$c->statut] ?? $c->statut,
                    self::fcfa($c->montant_net),
                    $c->client_nom,
                    $c->table_numero ? 'Table '.$c->table_numero : null,
                    $c->created_at?->format('d/m/Y'),
                ]),
            ] + ($detail
                ? ['modal' => ['component' => 'commandes.modals.show-commande', 'arguments' => ['commande' => $c->id]]]
                : ['url' => route('commandes', ['recherche' => $c->numero])]))
            ->all();
    }

    /** Par numéro, note, fournisseur ou produit reçu (comme la recherche de la liste) ; ouvre la fenêtre de détail. */
    private static function approvisionnements(string $like): array
    {
        return Approvisionnement::query()
            ->with('fournisseur:id,name')
            ->where(fn (Builder $q) => $q->where('numero', 'like', $like)
                ->orWhere('note', 'like', $like)
                ->orWhereHas('fournisseur', fn (Builder $f) => $f->where('name', 'like', $like))
                ->orWhereHas('lignes.product', fn (Builder $p) => $p->where('name', 'like', $like)))
            ->latest('id')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'numero', 'fournisseur_id', 'montant_total', 'created_at'])
            ->map(fn (Approvisionnement $a) => [
                'titre'  => $a->numero,
                'detail' => self::joindre([$a->fournisseur?->name, self::fcfa($a->montant_total), $a->created_at?->format('d/m/Y')]),
                'modal'  => ['component' => 'approvisionnements.modals.show-approvisionnement', 'arguments' => ['approvisionnement' => $a->id]],
            ])
            ->all();
    }

    /** Bons de caisse par motif, bénéficiaire ou référence ; ouvre la liste des dépenses filtrée sur le motif. */
    private static function depenses(string $like): array
    {
        return Depense::query()
            ->where(fn (Builder $q) => $q->where('motif', 'like', $like)
                ->orWhere('beneficiaire', 'like', $like)
                ->orWhere('reference', 'like', $like))
            ->latest('id')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'motif', 'beneficiaire', 'montant', 'statut', 'created_at'])
            ->map(fn (Depense $d) => [
                'titre'  => $d->motif,
                'detail' => self::joindre([
                    Depenses::STATUTS[$d->statut] ?? $d->statut,
                    self::fcfa($d->montant),
                    $d->beneficiaire,
                    $d->created_at?->format('d/m/Y'),
                ]),
                'url'    => route('caisse.depenses', ['recherche' => $d->motif]),
            ])
            ->all();
    }

    private static function factures(string $like): array
    {
        return Facture::query()
            ->with('partenaire:id,nom')
            ->where(fn (Builder $q) => $q->where('numero', 'like', $like)
                ->orWhere('objet', 'like', $like)
                ->orWhereHas('partenaire', fn (Builder $p) => $p->where('nom', 'like', $like)))
            ->latest('id')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'numero', 'objet', 'statut', 'total_ttc', 'projet_id', 'partenaire_id'])
            ->map(fn (Facture $f) => [
                'titre'  => $f->numero ?? 'Brouillon — '.$f->objet,
                'detail' => self::joindre([Facture::STATUTS[$f->statut][0] ?? $f->statut, self::fcfa($f->total_ttc), $f->partenaire?->nom]),
                'url'    => route('projets.fiche', $f->projet_id),
            ])
            ->all();
    }

    private static function projets(string $like): array
    {
        return Projet::query()
            ->with('partenaire:id,nom')
            ->where(fn (Builder $q) => $q->where('numero', 'like', $like)->orWhere('nom', 'like', $like))
            ->latest('id')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'numero', 'nom', 'statut', 'partenaire_id'])
            ->map(fn (Projet $p) => [
                'titre'  => $p->nom,
                'detail' => self::joindre([$p->numero, $p->partenaire?->nom, Projet::STATUTS[$p->statut][0] ?? $p->statut]),
                'url'    => route('projets.fiche', $p->id),
            ])
            ->all();
    }

    private static function employes(string $like): array
    {
        return Employe::query()
            ->where(fn (Builder $q) => $q->where('nom', 'like', $like)
                ->orWhere('prenom', 'like', $like)
                ->orWhere('matricule', 'like', $like)
                ->orWhere('telephone', 'like', $like)
                ->orWhereRaw("CONCAT(nom, ' ', COALESCE(prenom, '')) LIKE ?", [$like]))
            ->orderBy('nom')
            ->orderBy('prenom')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'matricule', 'nom', 'prenom', 'poste', 'statut'])
            ->map(fn (Employe $e) => [
                'titre'  => $e->nom_complet,
                'detail' => self::joindre([$e->matricule, $e->poste, $e->statut === 'parti' ? 'Parti' : null]),
                'url'    => route('personnel.employes.fiche', $e->id),
            ])
            ->all();
    }

    private static function partenaires(string $like): array
    {
        return Partenaire::query()
            ->where(fn (Builder $q) => $q->where('nom', 'like', $like)
                ->orWhere('contact_nom', 'like', $like)
                ->orWhere('telephone', 'like', $like)
                ->orWhere('email', 'like', $like))
            ->orderBy('nom')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'nom', 'contact_nom', 'telephone'])
            ->map(fn (Partenaire $p) => [
                'titre'  => $p->nom,
                'detail' => self::joindre([$p->contact_nom, $p->telephone]),
                'modal'  => ['component' => 'projets.modals.show-partenaire', 'arguments' => ['partenaireId' => $p->id]],
            ])
            ->all();
    }

    private static function fournisseurs(string $like): array
    {
        return Fournisseur::query()
            ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like))
            ->orderBy('name')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'name', 'phone'])
            ->map(fn (Fournisseur $f) => [
                'titre'  => $f->name,
                'detail' => $f->phone,
                'url'    => route('fournisseurs', ['recherche' => $f->name]),
            ])
            ->all();
    }

    private static function utilisateurs(string $like): array
    {
        return User::query()
            ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
            ->orderBy('name')
            ->limit(self::PAR_GROUPE)
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u) => [
                'titre'  => $u->name,
                'detail' => $u->email,
                'url'    => route('utilisateurs', ['recherche' => $u->name]),
            ])
            ->all();
    }

    private static function fcfa(mixed $montant): string
    {
        return number_format((float) $montant, 0, ',', ' ').' FCFA';
    }

    /** Éléments non vides séparés par « · ». */
    private static function joindre(array $elements): ?string
    {
        $texte = implode(' · ', array_filter($elements, fn ($e) => $e !== null && $e !== ''));

        return $texte === '' ? null : $texte;
    }
}
