<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">
            Chiffre d'affaires <small>{{ $periode === 'jour' ? 'par heure' : 'par jour' }}</small>
        </h3>
    </div>
    <div class="block-content block-content-full">
        <div wire:key="graph-ca-{{ $periode }}" style="height: 280px;"
            x-data
            x-init="
                const d = @js($graphiques);
                new Chart($refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: d.labels,
                        datasets: [{
                            label: 'Chiffre d\'affaires',
                            data: d.valeurs,
                            backgroundColor: 'rgba(6, 101, 208, .75)',
                            hoverBackgroundColor: 'rgba(6, 101, 208, 1)',
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        legend: { display: false },
                        scales: {
                            xAxes: [{ gridLines: { display: false } }],
                            yAxes: [{ ticks: { beginAtZero: true, callback: v => v.toLocaleString('fr-FR') } }]
                        },
                        tooltips: { callbacks: { label: i => i.yLabel.toLocaleString('fr-FR') + ' FCFA' } }
                    }
                });
            ">
            <canvas x-ref="canvas"></canvas>
        </div>
    </div>
</div>
