<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">
            Produits épuisés <small>à l'instant</small>
            @if ($produitsEpuises->isNotEmpty())
                <span class="badge badge-danger ml-1">{{ $produitsEpuises->count() }}</span>
            @endif
        </h3>
        <div class="block-options">
            {{-- Message WhatsApp prérempli pour commander les produits épuisés et en stock bas à un fournisseur. --}}
            @if ($produitsEpuises->isNotEmpty() || $produitsStockBas->isNotEmpty())
                <button type="button" class="btn btn-sm btn-success mr-1"
                    wire:click="$dispatch('openModal', { component: 'dashboard.modals.commander-whatsapp' })">
                    <i class="fab fa-whatsapp mr-1"></i> Commander
                </button>
            @endif
            <a href="{{ route('produits') }}" wire:navigate class="btn-block-option">Produits <i class="fa fa-arrow-right ml-1"></i></a>
        </div>
    </div>
    <div class="block-content">
        @if ($produitsEpuises->isEmpty())
            <p class="text-success text-center py-3"><i class="fa fa-check-circle mr-1"></i> Aucun produit en rupture.</p>
        @else
            <div class="row font-size-sm pb-3">
                @foreach ($produitsEpuises->take(10) as $produit)
                    <div class="col-sm-6 col-lg-4 py-1">
                        <i class="fa fa-exclamation-circle text-danger mr-1"></i>
                        {{ $produit->name }}
                        <span class="text-muted">({{ number_format($produit->stock, 0, ',', ' ') }} {{ $produit->unite }})</span>
                    </div>
                @endforeach
            </div>
            @if ($produitsEpuises->count() > 10)
                <p class="text-muted font-size-sm">… et {{ $produitsEpuises->count() - 10 }} autre(s).</p>
            @endif
        @endif
        @if ($produitsStockBas->isNotEmpty())
            <p class="text-warning font-size-sm mb-3" title="{{ $produitsStockBas->pluck('name')->implode(', ') }}">
                <i class="fa fa-exclamation-triangle mr-1"></i>
                + {{ $produitsStockBas->count() }} produit{{ $produitsStockBas->count() > 1 ? 's' : '' }} en stock bas
                ({{ $produitsStockBas->take(3)->pluck('name')->implode(', ') }}{{ $produitsStockBas->count() > 3 ? '…' : '' }})
            </p>
        @endif
    </div>
</div>
