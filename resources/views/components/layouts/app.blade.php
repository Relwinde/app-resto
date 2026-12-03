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

    @livewireStyles
    @stack('css')
</head>

<body>
    <div id="page-container" class="sidebar-o sidebar-dark enable-page-overlay side-scroll page-header-fixed main-content-narrow">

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
    <script src="{{ asset('assets/js/plugins/bootstrap-notify/bootstrap-notify.min.js') }}"></script>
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
