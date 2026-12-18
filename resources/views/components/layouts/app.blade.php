<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">

    <title>{{ $boutique->nom }} ● {{ $title ?? 'Dashboard' }}</title>

    <meta name="description" content="{{ $boutique->nom }} - Application de gestion">
    <meta name="author" content="Relwindé">
    <meta name="robots" content="noindex, nofollow">

    <!-- Icons -->
    <link rel="shortcut icon" href="{{ asset('assets/media/favicons/favicon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/media/favicons/favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/media/favicons/apple-touch-icon-180x180.png') }}">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    <link rel="stylesheet" id="css-main" href="{{ asset('assets/css/oneui.min.css') }}">
    <!-- END Stylesheets -->

    <style>
        /* Footer fixe en bas de l'écran, aligné sur le header fixe (décalé de la largeur du menu latéral). */
        #page-container #page-footer {
            position: fixed;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 1030;
            min-width: 320px;
            box-shadow: 0 -.125rem .375rem rgba(0, 0, 0, .02);
        }
        /* Réserve la place du footer pour que la fin du contenu ne soit pas masquée. */
        #page-container #main-container { padding-bottom: 7rem; }
        @media (min-width: 576px) {
            #page-container #main-container { padding-bottom: 4.5rem; }
        }
        @media (min-width: 992px) {
            #page-container.sidebar-o #page-footer { padding-left: 240px; }
            #page-container.sidebar-o.sidebar-mini #page-footer { padding-left: 60px; }
        }
        /* Mode caisse : moins de marge en haut du contenu. */
        #page-container.mode-caisse #main-container > .content { padding-top: .75rem; }
        /* Mode caisse sur grand écran : la page ne défile pas, le contenu occupe la hauteur entre le header
           et le footer fixes (déjà réservés par les paddings de #main-container) ; seules les zones internes défilent. */
        @media (min-width: 992px) {
            #page-container.mode-caisse #main-container {
                height: 100vh; height: 100dvh; min-height: 0;
                display: flex; flex-direction: column; overflow: hidden;
            }
            #page-container.mode-caisse #main-container > .content {
                flex: 1 1 auto; min-height: 0; padding-bottom: .75rem;
                display: flex; flex-direction: column;
            }
        }
    </style>

    @livewireStyles
    @stack('css')
</head>

<body>
    {{--
        Menu latéral (grand écran) : par défaut réduit à ses icônes et ouvert au survol (« sidebar-mini » du template).
        Verrouillé ouvert avec le bouton ⋮ du header : cookie « menu_epingle » = 1, lu ici à chaque rendu
        (wire:navigate compris), donc le choix tient d'une page à l'autre.
        Mode caisse (écran tactile) : toujours sans menu, ouvert par ☰ ; pleine largeur.
    --}}
    @php
        $modeCaisse  = $modeCaisse ?? false;
        $menuEpingle = ! $modeCaisse && request()->cookie('menu_epingle') === '1';
    @endphp
    <div id="page-container" class="sidebar-dark enable-page-overlay side-scroll page-header-fixed {{ $modeCaisse ? 'mode-caisse' : 'sidebar-o main-content-narrow'.($menuEpingle ? '' : ' sidebar-mini') }}">

        <!-- Sidebar -->
        @include('partials.sidebar-left')
        <!-- END Sidebar -->

        <!-- Header -->
        <header id="page-header">
            @include('partials.header')
        </header>
        <!-- END Header -->

        <!-- Main Container -->
        <main id="main-container">
            <div class="content">
                {{ $slot }}
            </div>
        </main>
        <!-- END Main Container -->

        <!-- Footer -->
        <footer id="page-footer" class="bg-body-light">
            @include('partials.footer')
        </footer>
        <!-- END Footer -->

    </div>
    <!-- END Page Container -->

    @include('partials.scripts')
    <script src="{{ asset('assets/js/plugins/bootstrap-notify/bootstrap-notify.min.js') }}" data-navigate-once></script>
    <script src="{{ asset('assets/js/plugins/chart.js/Chart.min.js') }}" data-navigate-once></script>
    <script src="{{ asset('assets/js/plugins/sortablejs/Sortable.min.js') }}" data-navigate-once></script>
    @livewireScripts
    <script data-navigate-once>
        // wire:navigate remplace le menu latéral à chaque page : on garde sa position de défilement,
        // sinon il remonte en haut quand on clique sur un élément du bas du menu.
        (() => {
            const zone = () => document.querySelector('#sidebar .simplebar-content-wrapper')
                || document.querySelector('#sidebar .js-sidebar-scroll')
                || document.querySelector('#sidebar');
            let position = 0;

            document.addEventListener('livewire:navigating', () => {
                position = zone()?.scrollTop ?? 0;
            });

            document.addEventListener('livewire:navigated', () => {
                const restaurer = () => { const el = zone(); if (el) el.scrollTop = position; };
                // Les scripts OneUI recréent la zone de défilement (SimpleBar) après le remplacement.
                restaurer();
                requestAnimationFrame(restaurer);
                setTimeout(restaurer, 60);
            });
        })();
    </script>
    @livewire('wire-elements-modal')
    @stack('js')
    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('notify', ({ message, type }) => {
                $.notify({ message }, {
                    type: type === 'error' ? 'danger' : (type || 'info'),
                    placement: { from: 'top', align: 'right' },
                    delay: 4000,
                    animate: { enter: 'animated fadeInDown', exit: 'animated fadeOutUp' },
                });
            });
        });
    </script>
</body>

</html>
