@php $totalPaiements = array_sum($graphiques['paiements']); @endphp
<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Paiements</h3>
    </div>
    <div class="block-content block-content-full">
        @if ($totalPaiements > 0)
            <div wire:key="graph-paiements-{{ $periode }}" style="height: 200px;"
                x-data
                x-init="
                    const p = @js($graphiques['paiements']);
                    new Chart($refs.canvas, {
                        type: 'doughnut',
                        data: {
                            labels: Object.keys(p),
                            datasets: [{ data: Object.values(p), backgroundColor: ['#82b54b', '#f3b760', '#0665d0', '#6f42c1'] }]
                        },
                        options: {
                            maintainAspectRatio: false,
                            cutoutPercentage: 65,
                            legend: { position: 'bottom' },
                            tooltips: { callbacks: { label: (i, data) => data.labels[i.index] + ' : ' + data.datasets[0].data[i.index].toLocaleString('fr-FR') + ' FCFA' } }
                        }
                    });
                ">
                <canvas x-ref="canvas"></canvas>
            </div>
        @else
            <p class="text-muted text-center py-5 mb-0">Aucun encaissement sur la période.</p>
        @endif
        <table class="table table-sm table-borderless font-size-sm mt-3 mb-0">
            @foreach ($graphiques['paiements'] as $mode => $montant)
                <tr>
                    <td>{{ $mode }}</td>
                    <td class="text-right font-w600">{{ $fcfa($montant) }}</td>
                    <td class="text-right text-muted" style="width: 60px;">
                        {{ $totalPaiements > 0 ? number_format($montant / $totalPaiements * 100, 0) : 0 }} %
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
