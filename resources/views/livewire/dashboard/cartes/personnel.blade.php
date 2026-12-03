<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Personnel <small>à l'instant</small></h3>
        <div class="block-options">
            <a href="{{ route('personnel.employes') }}" wire:navigate class="btn-block-option"><i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="block-content font-size-sm">
        <div class="d-flex justify-content-between mb-2">
            <span>Présents aujourd'hui</span>
            <span class="font-w600">{{ $personnel['presents'] }} / {{ $personnel['actifs'] }}</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span>Congés à traiter</span>
            <span class="badge badge-{{ $personnel['congesAttente'] > 0 ? 'warning' : 'light' }}">{{ $personnel['congesAttente'] }}</span>
        </div>
        <div class="d-flex justify-content-between mb-3">
            <span>Paies validées à payer <span class="badge badge-primary">{{ $personnel['aPayer']['nb'] }}</span></span>
            <span class="font-w600">{{ $fcfa($personnel['aPayer']['total']) }}</span>
        </div>
    </div>
</div>
