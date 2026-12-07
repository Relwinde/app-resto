{{-- jQuery + Bootstrap : chargés une seule fois. Les ré-exécuter à chaque wire:navigate empile
     les gestionnaires de clic des dropdowns sur document, qui s'ouvrent puis se referment aussitôt. --}}
<script src="{{ asset('assets/js/oneui.core.min.js') }}" data-navigate-once></script>
{{-- Ré-exécuté à chaque navigation : ré-attache le layout (sidebar, SimpleBar) au nouveau DOM. --}}
<script src="{{ asset('assets/js/oneui.app.min.js') }}"></script>
