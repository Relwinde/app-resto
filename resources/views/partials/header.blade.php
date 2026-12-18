<div class="content-header">
    <!-- Left Section -->
    <div class="d-flex align-items-center {{ ($modeCaisse ?? false) ? 'flex-grow-1 mr-2' : '' }}" @if ($modeCaisse ?? false) style="min-width: 0;" @endif>
        <!-- Toggle Sidebar -->
        {{-- ☰ : petits écrans (menu par-dessus la page). En mode caisse, à toutes les tailles et en grand pour le doigt. --}}
        <button type="button" class="btn {{ ($modeCaisse ?? false) ? '' : 'btn-sm d-lg-none' }} btn-dual mr-2" data-toggle="layout" data-action="sidebar_toggle" aria-label="Menu" title="Menu">
            <i class="fa fa-fw fa-bars"></i>
        </button>
        <!-- END Toggle Sidebar -->

        <!-- Verrouillage du menu (grand écran) -->
        @unless ($modeCaisse ?? false)
        {{--
            ⋮ (bouton du template) : verrouille le menu ouvert, ou le déverrouille (réduit aux icônes, ouvert au survol).
            Le choix est gardé dans le cookie « menu_epingle », lu par le layout à chaque page (wire:navigate compris).
        --}}
        <button type="button" class="btn btn-sm btn-dual mr-2 d-none d-lg-inline-block"
            x-data="{ verrouille: @js($menuEpingle ?? false) }"
            :title="verrouille ? 'Déverrouiller le menu (icônes, ouvert au survol)' : 'Verrouiller le menu ouvert'"
            :aria-pressed="verrouille ? 'true' : 'false'"
            aria-label="Verrouiller le menu"
            @click="
                verrouille = ! verrouille;
                document.cookie = 'menu_epingle=' + (verrouille ? '1' : '0') + '; path=/; max-age=31536000; SameSite=Lax';
                document.getElementById('page-container').classList.toggle('sidebar-mini', ! verrouille);
            ">
            <i class="fa fa-fw fa-ellipsis-v"></i>
        </button>
        @endunless
        <!-- END Verrouillage du menu -->

        @if ($modeCaisse ?? false)
        {{-- Mode caisse : la page Caisse y place sa barre (session, soldes, Dépôt, Fermer la session) avec @teleport,
             pour laisser toute la hauteur de l'écran au catalogue et au panier. Pas de recherche ici. --}}
        <div id="header-caisse" class="d-flex align-items-center flex-grow-1" style="min-width: 0;"></div>
        @else
        <!-- Open Search Section (visible on smaller screens) -->
        <button type="button" class="btn btn-sm btn-dual d-md-none" data-toggle="layout" data-action="header_search_on">
            <i class="fa fa-fw fa-search"></i>
        </button>
        <!-- END Open Search Section -->

        <!-- Recherche globale (grands écrans) : pages et enregistrements, Ctrl+K ou « / » -->
        <div class="d-none d-md-inline-block" style="width: 280px;">
            <livewire:recherche-globale />
        </div>
        <!-- END Recherche globale -->
        @endif
    </div>
    <!-- END Left Section -->

    <!-- Right Section -->
    <div class="d-flex align-items-center">
        <!-- Notifications -->
        <livewire:notifications.cloche />
        <!-- END Notifications -->

        <!-- User Dropdown -->
        <div class="dropdown d-inline-block ml-2">
            <button type="button" class="btn btn-sm btn-dual d-flex align-items-center" id="page-header-user-dropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <img class="rounded-circle" src="{{ asset('assets/media/avatars/avatar10.jpg') }}" alt="Avatar" style="width: 21px;">
                {{-- Mode caisse : avatar seul (le nom est dans le menu), la barre de caisse occupe le header. --}}
                @unless ($modeCaisse ?? false)
                <span class="d-none d-sm-inline-block ml-2">{{ Auth::user()->name }}</span>
                <i class="fa fa-fw fa-angle-down d-none d-sm-inline-block ml-1 mt-1"></i>
                @endunless
            </button>
            <div class="dropdown-menu dropdown-menu-md dropdown-menu-right p-0 border-0" aria-labelledby="page-header-user-dropdown">
                <div class="p-3 text-center bg-primary-dark rounded-top">
                    <img class="img-avatar img-avatar48 img-avatar-thumb" src="{{ asset('assets/media/avatars/avatar10.jpg') }}" alt="">
                    <p class="mt-2 mb-0 text-white font-w500">{{ Auth::user()->name }}</p>
                    <p class="mb-0 text-white-50 font-size-sm">{{ Auth::user()->email }}</p>
                </div>
                <div class="p-2">
                    <a class="dropdown-item d-flex align-items-center justify-content-between" href="javascript:void(0)"
                       onclick="Livewire.dispatch('openModal', { component: 'utilisateurs.modals.update-profile' })">
                        <span class="font-size-sm font-w500">Mon profil</span>
                        <i class="fa fa-fw fa-user-edit"></i>
                    </a>
                    <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('logout') }}">
                        <span class="font-size-sm font-w500">Se Déconnecter</span>
                    </a>
                </div>
            </div>
        </div>
        <!-- END User Dropdown -->
    </div>
    <!-- END Right Section -->
</div>
<!-- END Header Content -->

<!-- Header Search -->
@unless ($modeCaisse ?? false)
<div id="page-header-search" class="overlay-header bg-white">
    <div class="content-header">
        {{-- Petits écrans : la même recherche, ouverte par la loupe du header (le ✕ la referme). --}}
        <livewire:recherche-globale :mobile="true" />
    </div>
</div>
@endunless
<!-- END Header Search -->

<!-- Header Loader -->
<div id="page-header-loader" class="overlay-header bg-white">
    <div class="content-header">
        <div class="w-100 text-center">
            <i class="fa fa-fw fa-circle-notch fa-spin"></i>
        </div>
    </div>
</div>
<!-- END Header Loader -->
