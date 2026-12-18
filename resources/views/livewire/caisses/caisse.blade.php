{{--
    pave / saisie : état du pavé numérique de quantité (ouvert depuis le panier, affiché à la fin de la vue).
    Lecteur de code-barres : il « tape » le code très vite puis Entrée, n'importe où sur la page (écran tactile :
    aucun champ n'a le focus). Des chiffres à moins de 50 ms d'écart suivis d'Entrée = un scan ; une saisie humaine,
    plus lente, est ignorée. Dans un champ de saisie on laisse faire (la recherche reconnaît elle-même un code exact).
    On lit la position physique de la touche (e.code : Digit0-9 / Numpad0-9) et non le caractère : un lecteur réglé
    en QWERTY sur un PC en AZERTY envoie les symboles de la rangée du haut au lieu des chiffres.
    Attention : le code de x-data est dans un attribut HTML entre guillemets doubles, il ne doit contenir aucun guillemet double.
--}}
<div class="caisse-tactile"
    x-data="{
        pave: null, saisie: '',
        peutScanner: @js(auth()->user()->can('Enregistrer Commande')),
        scan: '', dernierAppui: 0,
        fenetreOuverte() {
            const fenetre = document.getElementById('modal-container');
            return this.pave !== null || (fenetre !== null && fenetre.getClientRects().length > 0);
        },
        ecouterScanner(e) {
            if (! this.peutScanner || e.ctrlKey || e.altKey || e.metaKey) return;
            if (e.target.closest && e.target.closest('input, textarea, select, [contenteditable]')) { this.scan = ''; return; }
            const maintenant = performance.now();
            const rapide = maintenant - this.dernierAppui < 50;
            const chiffre = (e.code || '').match(/^(?:Digit|Numpad)([0-9])$/);
            if (e.key === 'Enter') {
                if (this.scan.length >= 8 && maintenant - this.dernierAppui < 100 && ! this.fenetreOuverte()) {
                    e.preventDefault();
                    this.$wire.scanner(this.scan);
                }
                this.scan = '';
                return;
            }
            if (chiffre) {
                this.scan = (rapide ? this.scan : '') + chiffre[1];
                this.dernierAppui = maintenant;
            } else if (e.key.length === 1) {
                this.scan = '';
            }
        },
    }"
    @keydown.window="ecouterScanner($event)">
    <style>
        /* Écran tactile : pas de zoom au double appui ni de sélection de texte, retour visuel à l'appui (pas de survol au doigt). */
        /* .caisse-entete : la barre de caisse, téléportée dans le header (hors de .caisse-tactile). */
        .caisse-tactile .btn, .caisse-tactile .nav-link, .caisse-entete .btn {
            touch-action: manipulation; -webkit-tap-highlight-color: transparent; user-select: none;
        }
        .caisse-tactile .btn:active, .caisse-entete .btn:active { transform: scale(.97); }
        /* Spécificité volontairement basse : tuiles (100 px) et touches du pavé (56 px) l'emportent. */
        .caisse-tactile .btn, .caisse-entete .btn { min-height: 44px; }
        .caisse-tactile .min-w-0, .caisse-entete.min-w-0, .caisse-entete .min-w-0 { min-width: 0; }
        /* Barre de caisse dans le header : blocs sur deux lignes serrées, soldes séparés par un filet. */
        .caisse-entete .caisse-entete-bloc { display: flex; flex-direction: column; justify-content: center; line-height: 1.25; }
        .caisse-entete .caisse-entete-bloc .badge { align-self: flex-start; }
        .caisse-entete .caisse-entete-bloc small { font-size: .78rem; }
        .caisse-entete .caisse-entete-solde { border-left: 1px solid #e4e7ed; padding-left: 1rem; }
        [x-cloak] { display: none !important; }
        .caisse-tactile .nav-tabs-block .nav-link { padding-top: .85rem; padding-bottom: .85rem; }
        .caisse-tactile .form-control { min-height: 44px; }

        /* Bootstrap 4 (OneUI) n'a pas les utilitaires gap-* : on leur donne leur effet ici. */
        .gap-1 { gap: .25rem; }
        .gap-2 { gap: .5rem; }
        .gap-3 { gap: 1rem; }

        /* Commandes en cours : autant de cartes par ligne que la largeur le permet (300 px minimum). */
        .caisse-commandes {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1rem;
        }
        .caisse-commandes .commande-actions .btn-action { flex: 1 1 auto; white-space: nowrap; }
        .caisse-commandes .min-w-0 { min-width: 0; }

        /* Catégories : toutes visibles (retour à la ligne) ; sur mobile, une ligne qui défile. */
        .caisse-categories { display: flex; flex-wrap: wrap; gap: .25rem; }
        @media (max-width: 767.98px) {
            .caisse-categories { flex-wrap: nowrap; overflow-x: auto; padding-bottom: .25rem; }
            .caisse-categories .btn { flex: 0 0 auto; white-space: nowrap; }
        }

        /* Tuiles produits : grandes pour le doigt ; le badge indique la quantité déjà au panier. */
        .caisse-tuile { border: 1px solid #e4e7ed; }
        .caisse-tactile .caisse-tuile { min-height: 100px; }
        .caisse-tuile .caisse-tuile-nom { font-size: 1rem; line-height: 1.25; }
        .caisse-tuile .caisse-tuile-prix { font-size: 1rem; }
        .caisse-tuile-active { border-color: #0665d0; box-shadow: inset 0 0 0 1px #0665d0; }
        /* Sélecteur à deux classes pour l'emporter sur Bootstrap (.btn .badge { position: relative }). */
        .caisse-tuile .caisse-tuile-qte { position: absolute; top: -.45rem; right: -.45rem; min-width: 1.6rem; font-size: .8rem; z-index: 1; }

        /* Panier (téléphone / tablette) : « Voir le panier » s'y arrête sous le header fixe. */
        #panier-caisse { scroll-margin-top: 5rem; }

        /* Panier : boutons − / + / × carrés de 44 px, liste à la hauteur de l'écran. */
        .caisse-panier-liste { max-height: 45vh; overflow-y: auto; }
        .caisse-panier-liste td { padding-top: .5rem; padding-bottom: .5rem; }
        .caisse-tactile .btn-carre, .caisse-entete .btn-carre { width: 44px; height: 44px; min-height: 44px; padding: 0; display: inline-flex; align-items: center; justify-content: center; }
        .caisse-quantite { min-width: 52px; font-size: 1.1rem; font-weight: 700; }

        /* Grand écran : la fenêtre de caisse ne défile pas (hauteur fixée par le layout en mode caisse).
           Seules défilent la grille de produits, la liste des commandes et les articles du panier ;
           barre de caisse, onglets, recherche, catégories, filtres, total et boutons restent visibles. */
        @media (min-width: 992px) {
            .caisse-tactile { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; }
            .caisse-tactile > *,
            .caisse-tactile .caisse-colonne > *,
            .caisse-tactile .caisse-panel > *,
            .caisse-tactile .caisse-panel-contenu > * { flex-shrink: 0; }
            .caisse-tactile .caisse-zone { flex: 1 1 auto; min-height: 0; flex-wrap: nowrap; }
            .caisse-tactile .caisse-colonne { display: flex; flex-direction: column; min-height: 0; }
            .caisse-tactile .caisse-panel,
            .caisse-tactile .caisse-panel-contenu { flex: 1 1 auto; min-height: 0; display: flex; flex-direction: column; margin-bottom: 0; }
            /* Zones défilantes : un peu de marge pour ne pas rogner les badges de quantité des tuiles ;
               overscroll-behavior évite qu'un défilement au doigt arrivé au bout ne « tire » la page. */
            .caisse-tactile .caisse-defile {
                flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden;
                overscroll-behavior: contain; -webkit-overflow-scrolling: touch;
                padding: .5rem .5rem 0; margin: -.5rem -.5rem 0;
            }
            .caisse-tactile .caisse-commandes { align-content: start; }
            .caisse-tactile .caisse-panier-liste {
                flex: 0 1 auto; min-height: 0; max-height: none; overscroll-behavior: contain;
            }
        }

        /* Panneau de saisie de quantité (pavé numérique). */
        .caisse-pave-fond { position: fixed; inset: 0; z-index: 1050; background: rgba(0, 0, 0, .45); display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .caisse-pave-panneau { background: #fff; border-radius: .5rem; width: 100%; max-width: 340px; padding: 1.25rem; box-shadow: 0 10px 40px rgba(0, 0, 0, .3); }
        .caisse-pave-affichage { font-size: 2rem; font-weight: 700; text-align: right; border: 1px solid #e4e7ed; border-radius: .375rem; padding: .25rem .75rem; min-height: 3.25rem; margin-bottom: .75rem; }

        /* Barre du panier en bas d'écran (téléphone / tablette). */
        .caisse-barre-mobile {
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 1031;
            display: flex; align-items: center; justify-content: space-between; gap: .5rem;
            padding: .6rem 1rem; background: #fff; box-shadow: 0 -.125rem .5rem rgba(0, 0, 0, .12);
        }
    </style>

    {{-- Barre de caisse, placée dans le header (#header-caisse, voir partials/header) pour libérer de la hauteur.
         @teleport la garde dans ce composant : soldes, session et boutons restent à jour comme avant.
         Le header est étroit : libellés secondaires masqués selon la largeur, nom complet en infobulle. --}}
    @teleport('#header-caisse')
        <div class="caisse-entete d-flex align-items-center flex-grow-1 gap-3 min-w-0">
            @if (! $caisseEspeces && ! $caisseMobile)
                <span class="text-warning font-w600 text-truncate">
                    <i class="fa fa-exclamation-triangle mr-1"></i> Aucune caisse active configurée.
                </span>
            @else
                {{-- Session : badge, et en petit dessous depuis quand / par qui. --}}
                <div class="caisse-entete-bloc min-w-0">
                    @if ($sessionActive)
                        @php
                            $depuis = $sessionActive->created_at->isToday() ? $sessionActive->created_at->format('H:i') : $sessionActive->created_at->format('d/m H:i');
                        @endphp
                        <span class="badge badge-success" title="Depuis {{ $depuis }} · {{ $sessionActive->user->name }}">Session ouverte</span>
                        <small class="d-none d-lg-block text-muted text-truncate">depuis {{ $depuis }} · {{ $sessionActive->user->name }}</small>
                    @else
                        <span class="badge badge-secondary">Aucune session</span>
                    @endif
                </div>

                {{-- Soldes : nom de la caisse en petit au-dessus du montant. --}}
                @foreach ([[$caisseEspeces, 'fa-coins text-warning'], [$caisseMobile, 'fa-mobile-alt text-primary']] as [$caisse, $icone])
                    @if ($caisse)
                        <div class="caisse-entete-solde d-none d-md-flex align-items-center flex-shrink-0" title="{{ $caisse->nom }}">
                            <i class="fa fa-fw {{ $icone }} mr-2"></i>
                            <div class="caisse-entete-bloc">
                                <small class="d-none d-lg-block text-muted">{{ $caisse->nom }}</small>
                                <strong class="text-nowrap">{{ number_format($caisse->solde_actuel, 0, ',', ' ') }} FCFA</strong>
                            </div>
                        </div>
                    @endif
                @endforeach

                <div class="ml-auto d-flex gap-1 flex-shrink-0">
                    @if ($sessionActive)
                        @can('Enregistrer Dépôt')
                            <button type="button"
                                wire:click="$dispatch('openModal', { component: 'caisses.modals.creer-depot' })"
                                class="btn btn-alt-info" title="Dépôt" aria-label="Dépôt">
                                <i class="fa fa-fw fa-plus"></i><span class="d-none d-lg-inline ml-1">Dépôt</span>
                            </button>
                        @endcan
                        @can('Fermer Session Caisse')
                            <button type="button"
                                wire:click="$dispatch('openModal', { component: 'caisses.modals.fermer-session' })"
                                class="btn btn-alt-danger" title="Fermer la session" aria-label="Fermer la session">
                                <i class="fa fa-fw fa-lock"></i><span class="d-none d-lg-inline ml-1">Fermer</span>
                            </button>
                        @endcan
                    @else
                        @can('Ouvrir Session Caisse')
                            <button type="button"
                                wire:click="$dispatch('openModal', { component: 'caisses.modals.ouvrir-session' })"
                                class="btn btn-warning text-nowrap">
                                <i class="fa fa-fw fa-unlock"></i> Ouvrir la session
                            </button>
                        @endcan
                    @endif
                </div>
            @endif

            {{-- Plein écran (comme une borne) ; conservé en changeant de page, Échap ou ce bouton le quittent. --}}
            <button type="button" wire:ignore class="btn btn-alt-secondary btn-carre flex-shrink-0 {{ ! $caisseEspeces && ! $caisseMobile ? 'ml-auto' : '' }}"
                x-data="{ plein: !! document.fullscreenElement }"
                x-show="document.fullscreenEnabled"
                x-on:fullscreenchange.document="plein = !! document.fullscreenElement"
                @click="plein ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
                :aria-label="plein ? 'Quitter le plein écran' : 'Plein écran'">
                <i class="fa fa-fw" :class="plein ? 'fa-compress' : 'fa-expand'"></i>
            </button>
        </div>
    @endteleport

    <div class="row caisse-zone">

        {{-- Colonne gauche --}}
        <div class="col-lg-8 col-xl-9 caisse-colonne">

            {{-- Onglets --}}
            <ul class="nav nav-tabs nav-tabs-block mb-0" style="border-bottom: none;">
                @can('Enregistrer Commande')
                <li class="nav-item">
                    <a class="nav-link {{ $vue === 'produits' ? 'active' : '' }}"
                        wire:click.prevent="$set('vue', 'produits')"
                        href="#" role="tab">
                        <i class="fa fa-plus-circle mr-1"></i>
                        Nouvelle commande
                    </a>
                </li>
                @endcan
                @can('Voir Activité Caisse')
                <li class="nav-item">
                    <a class="nav-link {{ $vue === 'commandes' ? 'active' : '' }}"
                        wire:click.prevent="$set('vue', 'commandes')"
                        href="#" role="tab">
                        <i class="fa fa-list-ul mr-1"></i>
                        Commandes en cours
                        @if ($aTraiter > 0)
                            <span class="badge badge-warning ml-1">{{ $aTraiter }}</span>
                        @endif
                    </a>
                </li>
                @endcan
            </ul>

            {{-- Panel : Commandes en cours --}}
            @can('Voir Activité Caisse')
            @if ($vue === 'commandes')
            <div wire:poll.10s class="pt-3 caisse-panel">
                @if ($commandes->isEmpty())
                    <div class="block block-rounded">
                        <div class="block-content py-5 text-center text-muted">
                            <i class="fa fa-clipboard-list fa-3x mb-3 d-block opacity-50"></i>
                            <h5>Aucune commande en cours</h5>
                            <p class="mb-3">Créez une nouvelle commande depuis l'onglet ci-dessus.</p>
                            @can('Enregistrer Commande')
                            <button type="button" wire:click="$set('vue', 'produits')"
                                class="btn btn-alt-primary">
                                <i class="fa fa-plus mr-1"></i> Nouvelle commande
                            </button>
                            @endcan
                        </div>
                    </div>
                @else
                    {{-- Filtres par statut --}}
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <button type="button" wire:click="$set('filtreStatut', 'toutes')"
                            class="btn {{ $filtreStatut === 'toutes' ? 'btn-primary' : 'btn-alt-secondary' }}">
                            Toutes <span class="badge badge-light ml-1">{{ $commandes->count() }}</span>
                        </button>
                        @foreach (\App\Livewire\Caisses\Caisses::STATUTS as $statut => $libelle)
                            <button type="button" wire:click="$set('filtreStatut', '{{ $statut }}')"
                                class="btn {{ $filtreStatut === $statut ? 'btn-primary' : 'btn-alt-secondary' }}">
                                {{ $libelle }} <span class="badge badge-light ml-1">{{ $compteurs[$statut] ?? 0 }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($commandesAffichees->isEmpty())
                        <div class="block block-rounded">
                            <div class="block-content py-4 text-center text-muted">Aucune commande avec ce statut.</div>
                        </div>
                    @else
                    <div class="caisse-defile">
                    <div class="caisse-commandes mb-4">
                        @foreach ($commandesAffichees as $commande)
                            @php
                                $badgeClass = match($commande->statut) {
                                    'en_attente'     => 'badge-warning',
                                    'en_preparation' => 'badge-info',
                                    'servie'         => 'badge-primary',
                                    'payee'          => 'badge-success',
                                    default          => 'badge-secondary',
                                };
                                $borderColor = match($commande->statut) {
                                    'en_attente'     => '#f0a30a',
                                    'en_preparation' => '#70b9eb',
                                    'servie'         => '#375a7f',
                                    'payee'          => '#2d7d46',
                                    default          => '#e4e7ed',
                                };
                                $libelleStatut = match($commande->statut) {
                                    'en_attente'     => 'En attente',
                                    'en_preparation' => 'En préparation',
                                    'servie'         => 'Servie',
                                    'payee'          => 'Payée',
                                    default          => $commande->statut,
                                };
                            @endphp
                            <div wire:key="commande-{{ $commande->id }}">
                                <div class="block block-rounded h-100 mb-0 d-flex flex-column"
                                    style="border-top: 3px solid {{ $borderColor }};">
                                    <div class="block-content pt-3 pb-0 flex-grow-1">

                                        {{-- En-tête --}}
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div class="min-w-0">
                                                <div class="font-w700 text-dark text-truncate" title="{{ $commande->numero }}">{{ $commande->numero }}</div>
                                                <span class="badge {{ $badgeClass }}">{{ $libelleStatut }}</span>
                                            </div>
                                            <small class="text-muted text-nowrap"
                                                title="{{ $commande->created_at->format('d/m/Y H:i:s') }}">
                                                {{ $commande->created_at->locale('fr')->diffForHumans() }}
                                            </small>
                                        </div>

                                        {{-- Table / client / serveur --}}
                                        <div class="mb-2 font-size-sm">
                                            @if ($commande->table_numero || $commande->client_nom)
                                                <div class="text-truncate">
                                                    @if ($commande->table_numero)
                                                        <i class="fa fa-utensils text-muted mr-1"></i>
                                                        <span>Table {{ $commande->table_numero }}</span>
                                                    @endif
                                                    @if ($commande->client_nom)
                                                        <span class="text-muted ml-1">— {{ $commande->client_nom }}</span>
                                                    @endif
                                                </div>
                                            @endif
                                            <div class="d-flex justify-content-between gap-2 text-muted">
                                                <span class="text-truncate"><i class="fa fa-user mr-1"></i>{{ $commande->user->name }}</span>
                                                <span class="text-nowrap"><i class="fa fa-clock mr-1"></i>{{ $commande->created_at->format('H:i') }}</span>
                                            </div>
                                        </div>

                                        {{-- Articles --}}
                                        <div class="mb-3">
                                            <ul class="list-unstyled mb-0 font-size-sm">
                                                @foreach ($commande->items as $item)
                                                    <li class="d-flex justify-content-between align-items-start gap-2 py-1 border-bottom">
                                                        <span class="d-flex align-items-start min-w-0">
                                                            <span class="badge badge-secondary mr-1 mt-1">×{{ (int) $item->quantite }}</span>
                                                            <span>{{ $item->produit?->name ?? '—' }}</span>
                                                        </span>
                                                        <span class="text-muted text-nowrap">
                                                            {{ number_format($item->sous_total, 0, ',', ' ') }}
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <div class="d-flex justify-content-between align-items-baseline mt-2 font-w700">
                                                <span>Total</span>
                                                <span class="text-success font-size-lg text-nowrap">
                                                    @if ((float) $commande->remise_montant > 0)
                                                        <del class="text-muted font-w400 font-size-sm mr-1">{{ number_format($commande->montant_total, 0, ',', ' ') }}</del>
                                                    @endif
                                                    {{ number_format($commande->montant_net, 0, ',', ' ') }} FCFA
                                                </span>
                                            </div>
                                        </div>

                                    </div>

                                    {{-- Actions --}}
                                    <div class="block-content block-content-full pt-0">
                                        <div class="commande-actions d-flex flex-wrap gap-1">

                                            @can('Changer Statut Commande')
                                                @if ($commande->statut === 'en_attente')
                                                    <button type="button"
                                                        wire:click="changerStatut({{ $commande->id }}, 'en_preparation')"
                                                        class="btn btn-alt-info btn-action">
                                                        <i class="fa fa-fw fa-fire"></i> En préparation
                                                    </button>
                                                @elseif ($commande->statut === 'en_preparation')
                                                    <button type="button"
                                                        wire:click="changerStatut({{ $commande->id }}, 'servie')"
                                                        class="btn btn-alt-primary btn-action">
                                                        <i class="fa fa-fw fa-check-circle"></i> Servie
                                                    </button>
                                                @endif
                                            @endcan

                                            @if ($commande->statut !== 'payee')
                                                @can('Encaisser Commande')
                                                    @if ($sessionActive)
                                                        <button type="button"
                                                            wire:click="$dispatch('openModal', { component: 'caisses.modals.encaisser-commande', arguments: { commande: {{ $commande->id }} } })"
                                                            class="btn btn-success btn-action">
                                                            <i class="fa fa-fw fa-money-bill-wave"></i> Encaisser
                                                        </button>
                                                    @endif
                                                @endcan

                                                @can('Annuler Commande')
                                                    <button type="button"
                                                        wire:click="$dispatch('openModal', { component: 'commandes.modals.annuler-commande', arguments: { commande: {{ $commande->id }} } })"
                                                        class="btn btn-alt-danger"
                                                        aria-label="Annuler la commande">
                                                        <i class="fa fa-fw fa-ban"></i> Annuler
                                                    </button>
                                                @endcan
                                            @endif

                                            @can('Voir Détail Commande')
                                                <button type="button"
                                                    onclick="window.open('{{ route('commandes.recu', $commande->id) }}', '_blank', '{{ \App\Models\Boutique::current()->fenetreRecu() }},toolbar=0,menubar=0,location=0,scrollbars=yes')"
                                                    class="btn btn-alt-secondary"
                                                    aria-label="Imprimer le reçu">
                                                    <i class="fa fa-fw fa-print"></i> Reçu
                                                </button>
                                            @endcan

                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    </div>
                    @endif
                @endif
            </div>
            @endif
            @endcan

            {{-- Panel : Nouvelle commande (catalogue produits) --}}
            @can('Enregistrer Commande')
            @if ($vue === 'produits')
            <div class="block block-rounded mt-0 caisse-panel" style="border-top-left-radius: 0;">
                <div class="block-content pb-2 caisse-panel-contenu">

                    {{-- Recherche : × pour effacer au doigt. Avec un clavier physique, Entrée ajoute le produit
                         s'il est seul à correspondre et Échap efface. Le curseur ne s'y place seul qu'avec une souris
                         (sur écran tactile, cela ouvrirait le clavier virtuel). --}}
                    <div class="input-group mb-2">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fa fa-search"></i></span>
                        </div>
                        <input wire:model.live.debounce.250ms="search" type="text"
                            wire:keydown.enter.prevent="ajouterRecherche"
                            wire:keydown.escape="$set('search', '')"
                            x-data x-init="if (window.matchMedia('(pointer: fine)').matches) $nextTick(() => $el.focus())"
                            class="form-control form-control-alt"
                            placeholder="Rechercher un produit…">
                        @if ($search !== '')
                            <div class="input-group-append">
                                <button type="button" wire:click="$set('search', '')" class="btn btn-alt-secondary btn-carre" aria-label="Effacer la recherche">
                                    <i class="fa fa-times"></i>
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Catégories --}}
                    <div class="caisse-categories mb-3">
                        <button type="button" wire:click="$set('categorieId', 0)"
                            class="btn {{ $categorieId === 0 ? 'btn-primary' : 'btn-alt-secondary' }}">
                            Tout
                        </button>
                        @foreach ($categories as $cat)
                            <button type="button" wire:click="$set('categorieId', {{ $cat->id }})"
                                class="btn {{ $categorieId === $cat->id ? 'btn-primary' : 'btn-alt-secondary' }}">
                                {{ $cat->name }}
                                <span class="badge {{ $categorieId === $cat->id ? 'badge-light' : 'badge-secondary' }} ml-1">{{ $cat->products_count }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="caisse-defile">
                    <div class="row row-deck">
                        @forelse ($produits as $produit)
                            @php
                                $epuise   = $produit->stock_dispo !== null && $produit->stock_dispo <= 0;
                                $quantite = $panier[$produit->id]['quantite'] ?? 0;
                            @endphp
                            <div class="col-6 col-md-4 col-lg-3 col-xl-2 mb-3" wire:key="produit-{{ $produit->id }}">
                                <button type="button"
                                    wire:click="ajouterProduit({{ $produit->id }})"
                                    class="btn btn-block btn-alt-secondary text-left p-2 h-100 position-relative caisse-tuile {{ $quantite ? 'caisse-tuile-active' : '' }}"
                                    @if ($epuise) style="opacity: 0.5;" @endif
                                    @disabled($epuise)>
                                    @if ($quantite)
                                        <span class="badge badge-pill badge-primary caisse-tuile-qte">{{ $quantite }}</span>
                                    @endif
                                    <div class="caisse-tuile-nom font-w600 text-dark mb-1">{{ $produit->name }}</div>
                                    <div class="caisse-tuile-prix text-success font-w600">
                                        {{ number_format($produit->prix_vente, 0, ',', ' ') }} FCFA
                                    </div>
                                    @if ($categorieId === 0 && $produit->category)
                                        <div class="text-muted font-size-sm">{{ $produit->category->name }}</div>
                                    @endif
                                    @if ($produit->stock_dispo !== null)
                                        @if ($epuise)
                                            <div class="text-danger font-size-sm font-w600">Épuisé</div>
                                        @else
                                            <div class="text-muted font-size-sm">
                                                Stock : {{ number_format($produit->stock_dispo, 0, ',', ' ') }} {{ $produit->unite }}
                                            </div>
                                        @endif
                                    @endif
                                </button>
                            </div>
                        @empty
                            <div class="col-12 text-center text-muted py-4">Aucun produit trouvé.</div>
                        @endforelse
                    </div>
                    </div>
                </div>
            </div>
            @endif
            @endcan

        </div>

        {{-- Colonne droite : Panier (toujours visible) --}}
        <div class="col-lg-4 col-xl-3 caisse-colonne">
            <div class="block block-rounded caisse-panel" id="panier-caisse">
                <div class="block-header block-header-default">
                    <h3 class="block-title">
                        <i class="fa fa-shopping-cart mr-2"></i> Panier
                        @if ($articles > 0)
                            <span class="badge badge-primary ml-1">{{ $articles }}</span>
                        @endif
                    </h3>
                    @if (! empty($panier))
                        <div class="block-options">
                            <button type="button" wire:click="vider"
                                class="btn btn-alt-danger" aria-label="Vider le panier">
                                <i class="fa fa-fw fa-trash"></i> Vider
                            </button>
                        </div>
                    @endif
                </div>
                <div class="block-content caisse-panel-contenu">

                    <div class="row mb-3">
                        <div class="col-6">
                            <input wire:model="table_numero" type="text"
                                class="form-control form-control-alt"
                                placeholder="Table n°">
                        </div>
                        <div class="col-6">
                            <input wire:model="client_nom" type="text"
                                class="form-control form-control-alt"
                                placeholder="Nom client">
                        </div>
                    </div>

                    @if (empty($panier))
                        <p class="text-center text-muted py-3 small">
                            <i class="fa fa-shopping-cart fa-2x d-block mb-2 opacity-50"></i>
                            @if ($vue === 'commandes')
                                @can('Enregistrer Commande')
                                <button type="button" wire:click="$set('vue', 'produits')"
                                    class="btn btn-alt-primary mt-2">
                                    <i class="fa fa-plus mr-1"></i> Ajouter des produits
                                </button>
                                @endcan
                            @else
                                Cliquez sur un produit pour l'ajouter
                            @endif
                        </p>
                    @else
                        {{-- Chaque article sur deux lignes : nom et ×, puis − quantité + et sous-total.
                             Toucher la quantité ouvre le pavé numérique. --}}
                        <div class="caisse-panier-liste mb-3">
                            @foreach ($panier as $id => $item)
                                <div class="py-2 border-bottom" wire:key="panier-{{ $id }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <div class="font-w600">{{ $item['nom'] }}</div>
                                            <div class="text-muted font-size-sm">{{ number_format($item['prix_unitaire'], 0, ',', ' ') }} FCFA</div>
                                        </div>
                                        <button type="button" wire:click="retirer({{ $id }})"
                                            class="btn btn-alt-danger btn-carre flex-shrink-0" aria-label="Retirer {{ $item['nom'] }}">
                                            <i class="fa fa-times"></i>
                                        </button>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button" wire:click="decrementer({{ $id }})"
                                                class="btn btn-alt-secondary btn-carre" aria-label="Diminuer">
                                                <i class="fa fa-minus"></i>
                                            </button>
                                            <button type="button" class="btn btn-light caisse-quantite"
                                                @click="pave = { id: {{ $id }}, nom: @js($item['nom']) }; saisie = '{{ $item['quantite'] }}'"
                                                aria-label="Saisir la quantité">
                                                {{ $item['quantite'] }}
                                            </button>
                                            <button type="button" wire:click="incrementer({{ $id }})"
                                                class="btn btn-alt-secondary btn-carre" aria-label="Augmenter">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                        </div>
                                        <span class="font-w700">{{ number_format($item['sous_total'], 0, ',', ' ') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-3">
                            <span class="font-w700 font-size-h5">TOTAL</span>
                            <span class="font-w700 font-size-h5 text-success">
                                {{ number_format($total, 0, ',', ' ') }} FCFA
                            </span>
                        </div>

                        @can('Enregistrer Commande')
                        <button type="button" wire:click="enregistrerCommande"
                            wire:loading.attr="disabled" wire:target="enregistrerCommande"
                            class="btn btn-primary btn-block btn-lg mb-2"
                            {{ ! $sessionActive ? 'disabled' : '' }}>
                            <span wire:loading.remove wire:target="enregistrerCommande">
                                <i class="fa fa-fw fa-check"></i> Enregistrer la commande
                            </span>
                            <span wire:loading wire:target="enregistrerCommande">
                                <i class="fa fa-fw fa-spinner fa-spin"></i> Enregistrement...
                            </span>
                        </button>
                        @can('Encaisser Commande')
                            @if ($sessionActive)
                                <button type="button" wire:click="enregistrerCommande(true)"
                                    wire:loading.attr="disabled" wire:target="enregistrerCommande"
                                    class="btn btn-success btn-block mb-3"
                                    title="Enregistre la commande puis ouvre directement l'encaissement">
                                    <i class="fa fa-fw fa-money-bill-wave"></i> Enregistrer et encaisser
                                </button>
                            @endif
                        @endcan
                        @endcan
                    @endif

                </div>
            </div>
        </div>

    </div>

    {{-- Pavé numérique de la quantité. Placé hors du panier, à la racine de la vue, pour passer
         au-dessus de tout l'écran de caisse (tuiles et badges compris). --}}
    <div class="caisse-pave-fond" x-show="pave" x-cloak x-transition.opacity
        @click.self="pave = null" @keydown.escape.window="pave = null">
        <div class="caisse-pave-panneau" x-show="pave">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="min-w-0">
                    <div class="text-muted font-size-sm">Quantité</div>
                    <div class="font-w700 text-truncate" x-text="pave?.nom"></div>
                </div>
                <button type="button" class="btn btn-alt-secondary btn-carre flex-shrink-0" @click="pave = null" aria-label="Fermer">
                    <i class="fa fa-times"></i>
                </button>
            </div>
            <div class="caisse-pave-affichage" x-text="saisie === '' ? '0' : saisie"></div>
            <x-pave-numerique :max="3" />
            <div class="d-flex gap-2 mt-3">
                <button type="button" class="btn btn-alt-secondary btn-lg flex-fill" @click="pave = null">Annuler</button>
                <button type="button" class="btn btn-primary btn-lg flex-fill"
                    @click="$wire.definirQuantite(pave.id, parseInt(saisie || '0', 10)); pave = null">
                    Valider
                </button>
            </div>
            <div class="text-muted font-size-sm text-center mt-2">0 retire l'article du panier.</div>
        </div>
    </div>

    {{-- Barre du panier en bas d'écran (téléphone / tablette) --}}
    @if (! empty($panier))
        {{-- Posée juste au-dessus du pied de page fixe, dont la hauteur varie avec la largeur d'écran. --}}
        <div class="caisse-barre-mobile d-lg-none"
            x-data="{ placer() { $el.style.bottom = (document.getElementById('page-footer')?.offsetHeight || 0) + 'px'; } }"
            x-init="placer()" @resize.window="placer()">
            <div class="font-size-sm">
                <i class="fa fa-shopping-cart mr-1"></i>
                {{ $articles }} article{{ $articles > 1 ? 's' : '' }} ·
                <strong class="text-success">{{ number_format($total, 0, ',', ' ') }} FCFA</strong>
            </div>
            <button type="button" class="btn btn-primary"
                onclick="document.getElementById('panier-caisse').scrollIntoView({ behavior: 'smooth', block: 'start' })">
                Voir le panier
            </button>
        </div>
        {{-- Réserve la place de la barre pour ne rien masquer en bas de page. --}}
        <div class="d-lg-none" style="height: 4rem;"></div>
    @endif

</div>
