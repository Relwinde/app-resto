<?php

namespace App\Services\Notifications;

use App\Models\Approvisionnement;
use App\Models\Avance;
use App\Models\Commande;
use App\Models\Conge;
use App\Models\Depense;
use App\Models\Facture;
use App\Models\Paie;
use App\Models\Perte;
use App\Models\Product;
use App\Models\Projet;
use App\Models\User;
use App\Notifications\AlerteApp;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Qui est prévenu de quoi : un événement métier par méthode.
 *
 * Destinataires : les utilisateurs qui ont la permission liée à l'action (par un rôle ou directement),
 * les super-admins (qui passent par Gate::before, sans permission en base) et les personnes concernées
 * (auteur d'un bon, employé…). L'auteur de l'action n'est jamais prévenu de ce qu'il vient de faire.
 *
 * Une notification ne doit jamais faire échouer l'action métier : les erreurs sont journalisées et ignorées.
 */
class Alertes
{
    // ── Caisse ──────────────────────────────────────────────────────────────

    public static function sessionOuverte(float $fondEspeces, float $fondMobile): void
    {
        self::envoyer(['Voir Sessions Caisse'], [], new AlerteApp(
            'caisse.session_ouverte', 'caisse',
            'Caisse ouverte',
            self::auteur().' a ouvert la caisse. Fonds : espèces '.self::fcfa($fondEspeces).', mobile money '.self::fcfa($fondMobile).'.',
            route('caisse.sessions', absolute: false), 'Voir Sessions Caisse',
        ));
    }

    public static function sessionFermee(?float $soldeEspeces, ?float $soldeMobile): void
    {
        $soldes = collect([
            $soldeEspeces !== null ? 'espèces '.self::fcfa($soldeEspeces) : null,
            $soldeMobile !== null ? 'mobile money '.self::fcfa($soldeMobile) : null,
        ])->filter()->implode(', ');

        self::envoyer(['Voir Sessions Caisse'], [], new AlerteApp(
            'caisse.session_fermee', 'caisse',
            'Caisse fermée',
            self::auteur().' a fermé la caisse. Soldes : '.$soldes.'.',
            route('caisse.sessions', absolute: false), 'Voir Sessions Caisse', 'secondary',
        ));
    }

    public static function depenseSoumise(Depense $depense): void
    {
        self::envoyer(['Valider Dépense'], [], new AlerteApp(
            'depense.soumise', 'caisse',
            'Bon de caisse à valider',
            self::auteur().' a soumis « '.$depense->motif.' » ('.self::fcfa($depense->montant).').',
            route('caisse.depenses', absolute: false), 'Voir Dépenses', 'warning',
        ));
    }

    public static function depenseValidee(Depense $depense): void
    {
        self::envoyer(['Payer Dépense'], [$depense->user_id], new AlerteApp(
            'depense.validee', 'caisse',
            'Bon de caisse validé',
            '« '.$depense->motif.' » ('.self::fcfa($depense->montant).') a été validé par '.self::auteur().' : il peut être payé.',
            route('caisse.depenses', absolute: false), 'Voir Dépenses', 'success',
        ));
    }

    public static function depensePayee(Depense $depense): void
    {
        self::envoyer([], [$depense->user_id, $depense->valide_par], new AlerteApp(
            'depense.payee', 'caisse',
            'Bon de caisse payé',
            '« '.$depense->motif.' » ('.self::fcfa($depense->montant).') a été payé par '.self::auteur().'.',
            route('caisse.depenses', absolute: false), 'Voir Dépenses', 'success',
        ));
    }

    public static function commandeAnnulee(Commande $commande): void
    {
        self::envoyer(['Annuler Commande'], [$commande->user_id], new AlerteApp(
            'commande.annulee', 'caisse',
            'Commande annulée',
            'La commande '.$commande->numero.' ('.self::fcfa($commande->montant_total).') a été annulée par '.self::auteur().'.',
            route('commandes', absolute: false), 'Voir Commandes', 'danger',
        ));
    }

    // ── Stock ───────────────────────────────────────────────────────────────

    /**
     * Prévient une seule fois quand un produit suivi en stock passe sous son seuil (ou en rupture sans seuil),
     * et réarme l'alerte quand le stock repasse au-dessus.
     *
     * @param iterable<int> $produitIds
     */
    public static function verifierStock(iterable $produitIds): void
    {
        rescue(function () use ($produitIds) {
            $ids = collect($produitIds)->filter()->unique()->values();
            if ($ids->isEmpty()) {
                return;
            }

            // Stock : même règle que Product::stock_actuel, en une requête.
            $produits = Product::query()
                ->whereIn('id', $ids)
                ->where('is_suppliable', true)
                ->withSum('stockMovements as entrees', 'quantite')
                ->withSum(['commandeItems as vendus' => fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('statut', 'payee'))], 'quantite')
                ->get();

            foreach ($produits as $produit) {
                $stock = (float) $produit->entrees - (float) $produit->vendus;
                $seuil = $produit->seuil_alerte !== null ? (float) $produit->seuil_alerte : 0.0;
                $sous  = $stock <= $seuil;

                if ($sous && ! $produit->alerte_stock_envoyee) {
                    Product::whereKey($produit->id)->update(['alerte_stock_envoyee' => true]);
                    self::stockBas($produit, $stock);
                } elseif (! $sous && $produit->alerte_stock_envoyee) {
                    Product::whereKey($produit->id)->update(['alerte_stock_envoyee' => false]);
                }
            }
        }, report: true);
    }

    private static function stockBas(Product $produit, float $stock): void
    {
        $rupture = $stock <= 0;
        $reste   = self::quantite($stock).' '.$produit->unite;

        self::envoyer(['Créer Approvisionnement'], [], new AlerteApp(
            'stock.seuil', 'stock',
            $rupture ? 'Rupture de stock' : 'Stock bas',
            $rupture
                ? $produit->name.' est en rupture de stock ('.$reste.').'
                : $produit->name.' : il reste '.$reste.' (seuil '.self::quantite((float) $produit->seuil_alerte).').',
            route('approvisionnements', absolute: false), 'Voir Approvisionnements', $rupture ? 'danger' : 'warning',
        ), sansAuteur: false);
    }

    public static function approvisionnementEnregistre(Approvisionnement $appro): void
    {
        $fournisseur = $appro->fournisseur?->name;
        $credit      = $appro->reste_a_payer > 0
            ? ', à crédit (reste '.self::fcfa($appro->reste_a_payer).($appro->date_echeance ? ', échéance le '.$appro->date_echeance->format('d/m/Y') : '').')'
            : '';

        self::envoyer(['Voir Approvisionnements'], [], new AlerteApp(
            'approvisionnement.enregistre', 'stock',
            'Approvisionnement reçu',
            self::auteur().' a enregistré '.$appro->numero.($fournisseur ? ' ('.$fournisseur.')' : '').' pour '.self::fcfa($appro->montant_total).$credit.'.',
            route('approvisionnements', absolute: false), 'Voir Approvisionnements', 'success',
        ));
    }

    /**
     * Échéances des approvisionnements à crédit : une alerte quand l'échéance approche (3 jours),
     * une autre quand elle est dépassée — une seule fois par étape (colonne alerte_echeance).
     * Appelée chaque jour (commande planifiée et première ouverture de la cloche du jour).
     */
    public static function echeancesApprovisionnements(): void
    {
        rescue(function () {
            $aujourdhui = today();

            $appros = Approvisionnement::query()
                ->avecReste()
                ->whereNotNull('date_echeance')
                ->whereDate('date_echeance', '<=', $aujourdhui->copy()->addDays(Approvisionnement::JOURS_ALERTE_ECHEANCE))
                ->where(fn ($q) => $q->whereNull('alerte_echeance')->orWhere('alerte_echeance', '!=', 'depassee'))
                ->with('fournisseur:id,name')
                ->get();

            foreach ($appros as $appro) {
                $depassee = $appro->date_echeance->lt($aujourdhui);
                $etape    = $depassee ? 'depassee' : 'proche';

                if ($appro->alerte_echeance === $etape) {
                    continue; // déjà signalé à cette étape
                }

                Approvisionnement::whereKey($appro->id)->update(['alerte_echeance' => $etape]);

                $quiQuoi = $appro->numero.($appro->fournisseur ? ' ('.$appro->fournisseur->name.')' : '')
                    .' : reste '.self::fcfa($appro->reste_a_payer);

                self::envoyer(['Régler Approvisionnement'], [], new AlerteApp(
                    'approvisionnement.echeance', 'stock',
                    $depassee ? 'Échéance fournisseur dépassée' : 'Échéance fournisseur proche',
                    $quiQuoi.($depassee
                        ? ', échéance dépassée depuis le '.$appro->date_echeance->format('d/m/Y').'.'
                        : ', à payer avant le '.$appro->date_echeance->format('d/m/Y').'.'),
                    route('approvisionnements', ['paiement' => $depassee ? 'en_retard' : 'a_payer'], absolute: false),
                    'Voir Approvisionnements', $depassee ? 'danger' : 'warning',
                ), sansAuteur: false);
            }
        }, report: true);
    }

    public static function perteDeclaree(Perte $perte, string $motif): void
    {
        self::envoyer(['Voir Pertes'], [], new AlerteApp(
            'perte.declaree', 'stock',
            'Perte déclarée',
            self::auteur().' a déclaré la perte '.$perte->numero.' ('.$motif.')'
                .($perte->valeur_estimee > 0 ? ', valeur estimée '.self::fcfa($perte->valeur_estimee) : '').'.',
            route('pertes', absolute: false), 'Voir Pertes', 'danger',
        ));
    }

    // ── Personnel ───────────────────────────────────────────────────────────

    public static function congeDemande(Conge $conge): void
    {
        $conge->loadMissing('employe');

        self::envoyer(['Traiter Congé'], [], new AlerteApp(
            'conge.demande', 'personnel',
            'Demande de congé à traiter',
            ($conge->employe?->nom_complet ?? 'Un employé').' : '.mb_strtolower(Conge::TYPES[$conge->type] ?? $conge->type)
                .' du '.$conge->date_debut->format('d/m/Y').' au '.$conge->date_fin->format('d/m/Y').' ('.$conge->nb_jours.' j).',
            route('personnel.conges', absolute: false), 'Voir Congés', 'warning',
        ));
    }

    public static function congeTraite(Conge $conge): void
    {
        $conge->loadMissing('employe');
        [$libelle, $couleur] = Conge::STATUTS[$conge->statut] ?? [$conge->statut, 'secondary'];

        self::envoyer([], [$conge->demande_par, $conge->employe?->user_id], new AlerteApp(
            'conge.'.$conge->statut, 'personnel',
            'Congé '.mb_strtolower($libelle),
            'La demande de '.($conge->employe?->nom_complet ?? 'l\'employé').' du '.$conge->date_debut->format('d/m/Y')
                .' au '.$conge->date_fin->format('d/m/Y').' : '.mb_strtolower($libelle).' par '.self::auteur().'.'
                .($conge->note_decision ? ' « '.$conge->note_decision.' »' : ''),
            route('personnel.conges', absolute: false), 'Voir Congés', $couleur,
        ));
    }

    public static function avanceEnregistree(Avance $avance): void
    {
        $avance->loadMissing('employe');

        self::envoyer(['Préparer Paie'], [$avance->employe?->user_id], new AlerteApp(
            'avance.enregistree', 'personnel',
            'Avance sur salaire',
            'Avance de '.self::fcfa($avance->montant).' versée à '.($avance->employe?->nom_complet ?? 'un employé')
                .' le '.$avance->date->format('d/m/Y').' : elle sera déduite de sa prochaine paie.',
            route('personnel.avances', absolute: false), 'Gérer Avances',
        ));
    }

    public static function paiesPreparees(int $nombre, string $periode): void
    {
        if ($nombre === 0) {
            return;
        }

        self::envoyer(['Valider Paie'], [], new AlerteApp(
            'paie.preparee', 'personnel',
            'Paies à valider',
            self::auteur().' a préparé '.$nombre.' paie(s) pour la période '.$periode.'.',
            route('personnel.paies', absolute: false), 'Voir Paies', 'warning',
        ));
    }

    public static function paieValidee(Paie $paie): void
    {
        $paie->loadMissing('employe');

        self::envoyer(['Payer Paie'], [], new AlerteApp(
            'paie.validee', 'personnel',
            'Paie à payer',
            'La paie '.$paie->numero.' de '.($paie->employe?->nom_complet ?? 'l\'employé').' ('.self::fcfa($paie->net_a_payer).') a été validée par '.self::auteur().'.',
            route('personnel.paies.detail', $paie, absolute: false), 'Voir Paies', 'success',
        ));
    }

    public static function paiePayee(Paie $paie): void
    {
        $paie->loadMissing('employe');

        self::envoyer([], [$paie->employe?->user_id, $paie->valide_par], new AlerteApp(
            'paie.payee', 'personnel',
            'Salaire payé',
            'La paie '.$paie->numero.' de '.($paie->employe?->nom_complet ?? 'l\'employé').' ('.$paie->periodeLibelle().') a été payée : '.self::fcfa($paie->net_a_payer).'.',
            route('personnel.paies.detail', $paie, absolute: false), 'Voir Paies', 'success',
        ));
    }

    // ── Projets ─────────────────────────────────────────────────────────────

    public static function projetCree(Projet $projet): void
    {
        $projet->loadMissing('partenaire');

        self::envoyer(['Initier Projet', 'Facturer Projet'], [], new AlerteApp(
            'projet.cree', 'projets',
            'Nouveau projet',
            self::auteur().' a créé le projet '.$projet->numero.' « '.$projet->nom.' »'
                .($projet->partenaire ? ' pour '.$projet->partenaire->nom : '').'.',
            self::urlProjet($projet), null,
        ));
    }

    public static function projetTermine(Projet $projet): void
    {
        self::envoyer(['Facturer Projet'], [$projet->cree_par], new AlerteApp(
            'projet.termine', 'projets',
            'Projet terminé',
            'Le projet '.$projet->numero.' « '.$projet->nom.' » a été terminé par '.self::auteur().' : il peut être facturé.',
            self::urlProjet($projet), null, 'success',
        ));
    }

    public static function projetAnnule(Projet $projet): void
    {
        self::envoyer(['Initier Projet', 'Facturer Projet'], [$projet->cree_par], new AlerteApp(
            'projet.annule', 'projets',
            'Projet annulé',
            'Le projet '.$projet->numero.' « '.$projet->nom.' » a été annulé par '.self::auteur().'.',
            self::urlProjet($projet), null, 'danger',
        ));
    }

    public static function factureEmise(Facture $facture): void
    {
        $facture->loadMissing('projet');

        self::envoyer(['Initier Projet'], [$facture->projet?->cree_par], new AlerteApp(
            'facture.emise', 'projets',
            'Facture émise',
            'La facture '.$facture->numero.' ('.self::fcfa($facture->total_ttc).') du projet '.($facture->projet?->numero ?? '').' a été émise.',
            $facture->projet ? self::urlProjet($facture->projet) : null, null, 'primary',
        ));
    }

    public static function factureReglee(Facture $facture): void
    {
        $facture->loadMissing('projet');

        self::envoyer(['Initier Projet', 'Facturer Projet'], [$facture->projet?->cree_par], new AlerteApp(
            'facture.reglee', 'projets',
            'Facture réglée',
            'La facture '.$facture->numero.' ('.self::fcfa($facture->total_ttc).') du projet '.($facture->projet?->numero ?? '').' a été réglée.',
            $facture->projet ? self::urlProjet($facture->projet) : null, null, 'success',
        ));
    }

    public static function depenseHorsCaisse(Depense $depense, Projet $projet): void
    {
        self::envoyer(['Initier Projet', 'Facturer Projet'], [$projet->cree_par], new AlerteApp(
            'depense.hors_caisse', 'projets',
            'Dépense de projet',
            self::auteur().' a enregistré une dépense hors caisse de '.self::fcfa($depense->montant).' sur le projet '.$projet->numero.' : « '.$depense->motif.' ».',
            self::urlProjet($projet), null, 'warning',
        ));
    }

    // ── Envoi ───────────────────────────────────────────────────────────────

    /**
     * @param string[]           $permissions l'une d'elles suffit
     * @param array<int|null>    $userIds     personnes concernées, en plus des permissions
     * @param bool               $sansAuteur  faux pour une alerte qui ne décrit pas l'action de l'auteur (stock bas)
     */
    private static function envoyer(array $permissions, array $userIds, AlerteApp $notification, bool $sansAuteur = true): void
    {
        rescue(function () use ($permissions, $userIds, $notification, $sansAuteur) {
            $destinataires = self::destinataires($permissions, $userIds);

            if ($sansAuteur && auth()->id()) {
                $destinataires = $destinataires->reject(fn (User $u) => $u->id === auth()->id());
            }

            if ($destinataires->isNotEmpty()) {
                Notification::send($destinataires, $notification);
            }
        }, report: true);
    }

    /** @return Collection<int, User> */
    private static function destinataires(array $permissions, array $userIds): Collection
    {
        $userIds = array_values(array_filter($userIds));

        if ($permissions === [] && $userIds === []) {
            return new Collection();
        }

        return User::query()
            ->where(function ($q) use ($permissions, $userIds) {
                if ($permissions !== []) {
                    // Permission donnée directement ou par un rôle ; le super-admin les a toutes.
                    $q->orWhereHas('roles', fn ($r) => $r->where('name', 'super-admin'))
                      ->orWhereHas('permissions', fn ($p) => $p->whereIn('name', $permissions))
                      ->orWhereHas('roles.permissions', fn ($p) => $p->whereIn('name', $permissions));
                }

                if ($userIds !== []) {
                    $q->orWhereIn('id', $userIds);
                }
            })
            ->get();
    }

    private static function urlProjet(Projet $projet): string
    {
        return route('projets.fiche', $projet, absolute: false);
    }

    private static function auteur(): string
    {
        return auth()->user()?->name ?? 'Le système';
    }

    private static function fcfa(float|string|null $montant): string
    {
        return number_format((float) $montant, 0, ',', ' ').' FCFA';
    }

    private static function quantite(float $quantite): string
    {
        return rtrim(rtrim(number_format($quantite, 2, ',', ' '), '0'), ',');
    }
}
