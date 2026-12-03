<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Dépenses</h3>
        <div class="block-options">
            <a href="{{ route('caisse.depenses') }}" wire:navigate class="btn-block-option"><i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="block-content font-size-sm">
        <div class="d-flex justify-content-between mb-2">
            <span>Payées sur la période</span>
            <span class="font-w600">{{ $fcfa($depenses['payees']) }}</span>
        </div>
        <div class="d-flex justify-content-between mb-2">
            <span>À valider <span class="badge badge-warning">{{ $depenses['aValider']['nb'] }}</span></span>
            <span>{{ $fcfa($depenses['aValider']['total']) }}</span>
        </div>
        <div class="d-flex justify-content-between mb-3">
            <span>À payer <span class="badge badge-info">{{ $depenses['aPayer']['nb'] }}</span></span>
            <span>{{ $fcfa($depenses['aPayer']['total']) }}</span>
        </div>
    </div>
</div>
