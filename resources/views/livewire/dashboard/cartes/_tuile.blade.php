{{-- Tuile d'indicateur : $valeur, $libelle, $icone, $variation (en %, ou null), $detail (optionnel) --}}
<div class="block block-rounded d-flex flex-column">
    <div class="block-content block-content-full flex-grow-1 d-flex justify-content-between align-items-center">
        <dl class="mb-0">
            <dt class="font-size-h3 font-w700">{{ $valeur }}</dt>
            <dd class="text-muted mb-0">{{ $libelle }}</dd>
            @if (! empty($detail))
                <dd class="font-size-sm text-muted mb-0">{{ $detail }}</dd>
            @endif
        </dl>
        <div class="ml-3">
            <span class="item item-rounded-lg bg-body">
                <i class="{{ $icone }} fa-2x text-primary"></i>
            </span>
        </div>
    </div>
    <div class="block-content block-content-full block-content-sm bg-body-light font-size-sm">
        @if ($variation === null)
            <span class="text-muted">— {{ $comparaison }}</span>
        @elseif ($variation >= 0)
            <span class="text-success font-w600"><i class="fa fa-caret-up"></i> {{ number_format($variation, 1, ',', ' ') }} %</span>
            <span class="text-muted">{{ $comparaison }}</span>
        @else
            <span class="text-danger font-w600"><i class="fa fa-caret-down"></i> {{ number_format(abs($variation), 1, ',', ' ') }} %</span>
            <span class="text-muted">{{ $comparaison }}</span>
        @endif
    </div>
</div>
