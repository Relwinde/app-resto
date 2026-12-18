<div class="js-sidebar-scroll">
    <!-- Side Navigation -->
    <div class="content-side">
        <ul class="nav-main">

            <!-- ACCUEIL -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" wire:navigate>
                    <i class="nav-main-link-icon si si-home"></i>
                    <span class="nav-main-link-name">Accueil</span>
                </a>
            </li>
            <!-- SÉPARATEUR -->
            <li class="nav-main-heading">Ventes</li>

            @canany(['Voir Caisse', 'Voir Activité Caisse', 'Voir Sessions Caisse', 'Voir Journal Caisse', 'Voir Dépenses', 'Voir Commandes'])
                <!-- CAISSE -->
                @can('Voir Caisse')
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('caisse') ? 'active' : '' }}" href="{{ route('caisse') }}" wire:navigate>
                        <i class="nav-main-link-icon fa fa-desktop"></i>
                        <span class="nav-main-link-name">Caisse</span>
                    </a>
                </li>
                @endcan
                @can('Voir Sessions Caisse')
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('caisse.sessions') ? 'active' : '' }}" href="{{ route('caisse.sessions') }}" wire:navigate>
                        <i class="nav-main-link-icon fa fa-clock"></i>
                        <span class="nav-main-link-name">Sessions</span>
                    </a>
                </li>
                @endcan
                @can('Voir Journal Caisse')
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('caisse.mouvements') ? 'active' : '' }}" href="{{ route('caisse.mouvements') }}" wire:navigate>
                        <i class="nav-main-link-icon fa fa-list-alt"></i>
                        <span class="nav-main-link-name">Journal</span>
                    </a>
                </li>
                @endcan
                @can('Voir Dépenses')
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('caisse.depenses') ? 'active' : '' }}" href="{{ route('caisse.depenses') }}" wire:navigate>
                        <i class="nav-main-link-icon fa fa-file-invoice-dollar"></i>
                        <span class="nav-main-link-name">Dépenses</span>
                    </a>
                </li>
                @endcan
            @endcanany

            @canany(['Voir Produits', 'Voir Catégories', 'Voir Fournisseurs', 'Voir Approvisionnements', 'Voir Pertes'])
            <li class="nav-main-heading">Stock</li>

            @can('Voir Produits')
                <!-- PRODUITS -->
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs('produits') ? 'active' : '' }}" href="{{ route('produits') }}" wire:navigate>
                        <i class="nav-main-link-icon fa fa-box"></i>
                        <span class="nav-main-link-name">Produits</span>
                    </a>
                </li>
            @endcan

            @can('Voir Catégories')
            <!-- CATÉGORIES -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('categories') ? 'active' : '' }}" href="{{ route('categories') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-tags"></i>
                    <span class="nav-main-link-name">Catégories</span>
                </a>
            </li>
            @endcan

            @can('Voir Approvisionnements')
            <!-- APPROVISIONNEMENTS -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('approvisionnements') ? 'active' : '' }}" href="{{ route('approvisionnements') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-truck"></i>
                    <span class="nav-main-link-name">Approvisionnements</span>
                </a>
            </li>
            @endcan

            @can('Voir Pertes')
            <!-- PERTES -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('pertes') ? 'active' : '' }}" href="{{ route('pertes') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-exclamation-triangle"></i>
                    <span class="nav-main-link-name">Pertes</span>
                </a>
            </li>
            @endcan

            @can('Voir Fournisseurs')
            <!-- FOURNISSEURS -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('fournisseurs') ? 'active' : '' }}" href="{{ route('fournisseurs') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-store"></i>
                    <span class="nav-main-link-name">Fournisseurs</span>
                </a>
            </li>
            @endcan
            @endcanany

            @canany(['Voir Caisse', 'Voir Activité Caisse', 'Voir Sessions Caisse', 'Voir Journal Caisse', 'Voir Commandes'])

            @can('Voir Commandes')
            <!-- COMMANDES -->
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('commandes') ? 'active' : '' }}" href="{{ route('commandes') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-receipt"></i>
                    <span class="nav-main-link-name">Commandes</span>
                </a>
            </li>
            @endcan
            @endcanany

            @canany(['Voir Personnel', 'Gérer Présences', 'Voir Congés', 'Gérer Avances', 'Voir Paies'])
            <!-- PERSONNEL -->
            <li class="nav-main-heading">Personnel</li>
            @php
                $entreesPersonnel = [
                    ['Voir Personnel', 'personnel.employes', 'personnel.employes*', 'fa fa-id-badge', 'Employés'],
                    ['Gérer Présences', 'personnel.presences', 'personnel.presences', 'fa fa-calendar-check', 'Présences'],
                    ['Voir Congés', 'personnel.conges', 'personnel.conges', 'fa fa-umbrella-beach', 'Congés'],
                    ['Gérer Avances', 'personnel.avances', 'personnel.avances', 'fa fa-hand-holding-usd', 'Avances'],
                    ['Voir Paies', 'personnel.paies', 'personnel.paies*', 'fa fa-money-check-alt', 'Paies'],
                ];
            @endphp
            @foreach ($entreesPersonnel as [$permission, $route, $motif, $icone, $libelle])
                @can($permission)
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs($motif) ? 'active' : '' }}" href="{{ route($route) }}" wire:navigate>
                        <i class="nav-main-link-icon {{ $icone }}"></i>
                        <span class="nav-main-link-name">{{ $libelle }}</span>
                    </a>
                </li>
                @endcan
            @endforeach
            @endcanany

            @canany(['Initier Projet', 'Facturer Projet'])
            <!-- PROJETS -->
            <li class="nav-main-heading">Projets</li>
            @php
                $entreesProjets = [
                    [['Initier Projet', 'Facturer Projet'], 'projets.index', ['projets.index', 'projets.fiche'], 'fa fa-briefcase', 'Projets'],
                    [['Facturer Projet'], 'projets.factures', ['projets.factures*'], 'fa fa-file-invoice-dollar', 'Factures'],
                    [['Initier Projet'], 'projets.partenaires', ['projets.partenaires'], 'fa fa-handshake', 'Partenaires'],
                ];
            @endphp
            @foreach ($entreesProjets as [$permissions, $route, $motifs, $icone, $libelle])
                @canany($permissions)
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs(...$motifs) ? 'active' : '' }}" href="{{ route($route) }}" wire:navigate>
                        <i class="nav-main-link-icon {{ $icone }}"></i>
                        <span class="nav-main-link-name">{{ $libelle }}</span>
                    </a>
                </li>
                @endcanany
            @endforeach
            @endcanany

            @canany(['Voir Compte de Résultat', 'Voir Trésorerie', 'Voir Créances et Dettes', 'Voir Journal Comptable'])
            <!-- COMPTABILITÉ -->
            <li class="nav-main-heading">Comptabilité</li>
            @php
                $entreesComptabilite = [
                    ['Voir Compte de Résultat', 'comptabilite.resultat', 'fa fa-chart-line', 'Compte de résultat'],
                    ['Voir Trésorerie', 'comptabilite.tresorerie', 'fa fa-wallet', 'Trésorerie'],
                    ['Voir Créances et Dettes', 'comptabilite.creances', 'fa fa-balance-scale', 'Créances, dettes & TVA'],
                    ['Voir Journal Comptable', 'comptabilite.journal', 'fa fa-book', 'Journal comptable'],
                ];
            @endphp
            @foreach ($entreesComptabilite as [$permission, $route, $icone, $libelle])
                @can($permission)
                <li class="nav-main-item">
                    <a class="nav-main-link {{ request()->routeIs($route) ? 'active' : '' }}" href="{{ route($route) }}" wire:navigate>
                        <i class="nav-main-link-icon {{ $icone }}"></i>
                        <span class="nav-main-link-name">{{ $libelle }}</span>
                    </a>
                </li>
                @endcan
            @endforeach
            @endcanany

            @canany(['Voir Utilisateurs', 'Voir Rôles', 'Gérer Paramètres'])
            <!-- ADMINISTRATION -->
            <li class="nav-main-heading">Administration</li>

            @can('Voir Utilisateurs')
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('utilisateurs') ? 'active' : '' }}" href="{{ route('utilisateurs') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-users"></i>
                    <span class="nav-main-link-name">Utilisateurs</span>
                </a>
            </li>
            @endcan

            @can('Voir Rôles')
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('roles') ? 'active' : '' }}" href="{{ route('roles') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-user-shield"></i>
                    <span class="nav-main-link-name">Rôles</span>
                </a>
            </li>
            @endcan

            @can('Gérer Paramètres')
            <li class="nav-main-item">
                <a class="nav-main-link {{ request()->routeIs('parametres.*') ? 'active' : '' }}" href="{{ route('parametres.boutique') }}" wire:navigate>
                    <i class="nav-main-link-icon fa fa-cog"></i>
                    <span class="nav-main-link-name">Paramètres</span>
                </a>
            </li>
            @endcan
            @endcanany

        </ul>
    </div>
</div>
