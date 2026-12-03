<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Dernières commandes</h3>
        <div class="block-options">
            <a href="{{ route('commandes') }}" wire:navigate class="btn-block-option">Tout voir <i class="fa fa-arrow-right ml-1"></i></a>
        </div>
    </div>
    <div class="block-content">
        @if ($dernieresCommandes->isEmpty())
            <p class="text-muted text-center py-3">Aucune commande.</p>
        @else
            <table class="table table-sm table-striped table-vcenter font-size-sm">
                <tbody>
                    @foreach ($dernieresCommandes as $commande)
                        @php [$couleur, $libelle] = $statuts[$commande->statut] ?? ['secondary', $commande->statut]; @endphp
                        <tr>
                            <td>
                                @can('Voir Détail Commande')
                                    <a href="{{ route('commandes.recu', $commande) }}" target="_blank" class="font-w600">{{ $commande->numero }}</a>
                                @else
                                    <span class="font-w600">{{ $commande->numero }}</span>
                                @endcan
                            </td>
                            <td class="text-muted">{{ $commande->created_at->format('d/m H:i') }}</td>
                            <td class="text-right">{{ $fcfa($commande->montant_total) }}</td>
                            <td class="text-right"><span class="badge badge-{{ $couleur }}">{{ $libelle }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
