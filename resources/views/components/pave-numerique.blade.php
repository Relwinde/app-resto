{{--
    Pavé numérique tactile. Agit sur la variable « saisie » (texte de chiffres) du x-data Alpine parent,
    sans requête au serveur par touche : le parent décide quoi en faire (entangle, bouton Valider…).

    <div x-data="{ saisie: '' }"> … <x-pave-numerique :max="3" /> </div>
--}}
@props(['max' => 9])

<div {{ $attributes->merge(['class' => 'pave-numerique']) }}>
    @foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '00', '0'] as $touche)
        {{-- Zéros de tête retirés ; au-delà de :max chiffres, la touche est sans effet. --}}
        <button type="button" class="btn btn-alt-secondary"
            @click="saisie = (String(saisie ?? '') + '{{ $touche }}').replace(/^0+(?=\d)/, '').slice(0, {{ (int) $max }})">{{ $touche }}</button>
    @endforeach
    <button type="button" class="btn btn-alt-warning" @click="saisie = String(saisie ?? '').slice(0, -1)" aria-label="Effacer le dernier chiffre">
        <i class="fa fa-backspace"></i>
    </button>
</div>

@once
    <style>
        .pave-numerique { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; }
        .pave-numerique .btn {
            min-height: 56px; font-size: 1.35rem; font-weight: 600;
            touch-action: manipulation; user-select: none; -webkit-tap-highlight-color: transparent;
        }
        .pave-numerique .btn:active { transform: scale(.96); }
    </style>
@endonce
