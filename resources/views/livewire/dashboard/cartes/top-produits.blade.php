<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Top 5 des produits vendus</h3>
    </div>
    <div class="block-content">
        @if ($topProduits->isEmpty())
            <p class="text-muted text-center py-3">Aucune vente sur la période.</p>
        @else
            <table class="table table-sm table-striped table-vcenter font-size-sm">
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th class="text-right">Quantité</th>
                        <th class="text-right">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topProduits as $ligne)
                        <tr>
                            <td>{{ $ligne->produit?->name ?? '—' }}</td>
                            <td class="text-right">{{ number_format($ligne->quantite_vendue, 0, ',', ' ') }} {{ $ligne->produit?->unite }}</td>
                            <td class="text-right font-w600">{{ $fcfa($ligne->montant_vendu) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
