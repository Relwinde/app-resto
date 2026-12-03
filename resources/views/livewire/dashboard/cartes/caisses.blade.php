<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Caisses <small>à l'instant</small></h3>
    </div>
    <div class="block-content">
        @if ($caisses->isEmpty())
            <p class="text-muted text-center py-3">Aucune caisse active.</p>
        @else
            <table class="table table-sm table-vcenter font-size-sm">
                <tbody>
                    @foreach ($caisses as $caisse)
                        @php $session = $caisse->sessions->first(); @endphp
                        <tr>
                            <td>
                                <i class="fa fa-fw {{ $caisse->type === 'mobile_money' ? 'fa-mobile-alt' : 'fa-money-bill-wave' }} text-muted"></i>
                                <span class="font-w600">{{ $caisse->nom }}</span>
                            </td>
                            <td>
                                @if ($session)
                                    <span class="badge badge-success">Ouverte</span>
                                    <span class="text-muted">{{ $session->user?->name }}, depuis {{ $session->created_at->format('d/m H:i') }}</span>
                                @else
                                    <span class="badge badge-secondary">Fermée</span>
                                @endif
                            </td>
                            <td class="text-right font-w600">{{ $fcfa($caisse->solde_actuel) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
