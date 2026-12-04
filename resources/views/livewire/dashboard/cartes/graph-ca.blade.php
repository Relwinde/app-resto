<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">
            Chiffre d'affaires <small>par {{ $graphiques['unite'] }}</small>
        </h3>
    </div>
    <div class="block-content block-content-full">
        <div wire:key="graph-ca-{{ $periode }}" style="height: 280px;"
            x-data
            x-init="
                const d = @js($graphiques);
                // Ventes du restaurant et factures de projets réglées (HT), empilées.
                const avecProjets = d.valeursProjets.some(v => v > 0);
                new Chart($refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: d.labels,
                        datasets: [{
                            label: 'Ventes',
                            data: d.valeurs,
                            backgroundColor: 'rgba(6, 101, 208, .75)',
                            hoverBackgroundColor: 'rgba(6, 101, 208, 1)',
                        }, {
                            label: 'Projets (HT)',
                            data: d.valeursProjets,
                            backgroundColor: 'rgba(130, 181, 75, .8)',
                            hoverBackgroundColor: 'rgba(130, 181, 75, 1)',
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        legend: { display: avecProjets, position: 'bottom' },
                        scales: {
                            xAxes: [{ stacked: true, gridLines: { display: false } }],
                            yAxes: [{ stacked: true, ticks: { beginAtZero: true, callback: v => v.toLocaleString('fr-FR') } }]
                        },
                        tooltips: {
                            mode: 'index',
                            filter: i => i.yLabel > 0,
                            callbacks: { label: (i, data) => data.datasets[i.datasetIndex].label + ' : ' + i.yLabel.toLocaleString('fr-FR') + ' FCFA' }
                        }
                    }
                });
            ">
            <canvas x-ref="canvas"></canvas>
        </div>
    </div>
</div>
