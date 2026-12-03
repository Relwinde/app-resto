<div class="block block-rounded d-flex flex-column">
    <div class="block-content block-content-full flex-grow-1 d-flex justify-content-between align-items-center">
        <dl class="mb-0">
            <dt class="font-size-h3 font-w700">{{ $ventes['enCours']['nb'] }}</dt>
            <dd class="text-muted mb-0">Commandes en cours</dd>
        </dl>
        <div class="ml-3">
            <span class="item item-rounded-lg bg-body">
                <i class="fa fa-hourglass-half fa-2x text-warning"></i>
            </span>
        </div>
    </div>
    <div class="block-content block-content-full block-content-sm bg-body-light font-size-sm">
        <span class="text-muted">Non payées :</span>
        <span class="font-w600">{{ $fcfa($ventes['enCours']['total']) }}</span>
    </div>
</div>
