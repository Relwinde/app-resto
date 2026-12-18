{{-- Résultat du mois en cours (indépendant de la période choisie), comparé à la même portion du mois précédent. --}}
@php
    $rm       = $resultatMois;
    $resultat = $rm['actuel']['resultat'];
@endphp
<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Résultat du mois <small class="text-muted">{{ $rm['libelle'] }}</small></h3>
        <div class="block-options">
            <a href="{{ route('comptabilite.resultat') }}" wire:navigate class="btn-block-option" title="Compte de résultat"><i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="block-content font-size-sm">
        <div class="d-flex justify-content-between align-items-baseline mb-3">
            <div>
                <div class="font-size-h3 font-w700 {{ $resultat >= 0 ? 'text-success' : 'text-danger' }}">{{ $fcfa($resultat) }}</div>
                <div class="text-muted">{{ $resultat >= 0 ? 'Bénéfice' : 'Perte' }} depuis le 1er du mois</div>
            </div>
            @if ($rm['variation'] !== null)
                <span class="font-w600 {{ $rm['variation'] >= 0 ? 'text-success' : 'text-danger' }}" title="Par rapport à la même période du mois précédent">
                    <i class="fa fa-caret-{{ $rm['variation'] >= 0 ? 'up' : 'down' }}"></i>
                    {{ number_format(abs($rm['variation']), 1, ',', ' ') }} %
                </span>
            @endif
        </div>

        <div class="d-flex justify-content-between mb-2">
            <span>Chiffre d'affaires</span>
            <span class="font-w600">{{ $fcfa($rm['actuel']['chiffre_affaires']) }}</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span>
                Marge commerciale
                @if ($rm['actuel']['taux_marge'] !== null)
                    <span class="text-muted">({{ number_format($rm['actuel']['taux_marge'], 1, ',', ' ') }} %)</span>
                @endif
            </span>
            <span>{{ $fcfa($rm['actuel']['marge']) }}</span>
        </div>
        <div class="d-flex justify-content-between mb-3">
            <span>Charges</span>
            <span class="text-danger">− {{ $fcfa($rm['actuel']['charges']) }}</span>
        </div>
    </div>
</div>
