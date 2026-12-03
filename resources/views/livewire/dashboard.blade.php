@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
    $statuts = [
        'en_attente'     => ['warning', 'En attente'],
        'en_preparation' => ['info', 'En préparation'],
        'servie'         => ['primary', 'Servie'],
        'payee'          => ['success', 'Payée'],
        'annulee'        => ['danger', 'Annulée'],
    ];
@endphp

<div>
    @include('partials.pages.header')

    <div class="content">

        @if ($aucunBloc)
            <div class="block block-rounded">
                <div class="block-content block-content-full text-center py-5">
                    <i class="si si-home fa-3x text-primary mb-3"></i>
                    <h2 class="h4 mb-1">Bienvenue, {{ auth()->user()->name }}</h2>
                    <p class="text-muted mb-0">Utilisez le menu pour accéder à vos rubriques.</p>
                </div>
            </div>
        @else

        <!-- Sélecteur de période -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="btn-group btn-group-sm" role="group" aria-label="Période">
                @foreach ($periodes as $cle => $libelle)
                    <button type="button" wire:click="$set('periode', '{{ $cle }}')"
                        class="btn {{ $periode === $cle ? 'btn-primary' : 'btn-alt-primary' }}">
                        {{ $libelle }}
                    </button>
                @endforeach
            </div>
            <div wire:loading class="spinner-border spinner-border-sm text-primary" role="status">
                <span class="sr-only">Chargement...</span>
            </div>
        </div>

        {{-- ============================ VENTES ============================ --}}
        @if ($ventes)
            @php
                $tuiles = [
                    ['valeur' => $fcfa($ventes['ca']), 'libelle' => "Chiffre d'affaires", 'icone' => 'fa fa-coins', 'variation' => $ventes['variation']['ca']],
                    ['valeur' => number_format($ventes['nb'], 0, ',', ' '), 'libelle' => 'Ventes encaissées', 'icone' => 'fa fa-receipt', 'variation' => $ventes['variation']['nb']],
                    ['valeur' => $fcfa($ventes['panier']), 'libelle' => 'Panier moyen', 'icone' => 'fa fa-shopping-basket', 'variation' => $ventes['variation']['panier']],
                ];
            @endphp
            <div class="row">
                @foreach ($tuiles as $tuile)
                    <div class="col-md-6 col-xl-3">
                        <div class="block block-rounded d-flex flex-column">
                            <div class="block-content block-content-full flex-grow-1 d-flex justify-content-between align-items-center">
                                <dl class="mb-0">
                                    <dt class="font-size-h3 font-w700">{{ $tuile['valeur'] }}</dt>
                                    <dd class="text-muted mb-0">{{ $tuile['libelle'] }}</dd>
                                </dl>
                                <div class="ml-3">
                                    <span class="item item-rounded-lg bg-body">
                                        <i class="{{ $tuile['icone'] }} fa-2x text-primary"></i>
                                    </span>
                                </div>
                            </div>
                            <div class="block-content block-content-full block-content-sm bg-body-light font-size-sm">
                                @if ($tuile['variation'] === null)
                                    <span class="text-muted">— {{ $comparaison }}</span>
                                @elseif ($tuile['variation'] >= 0)
                                    <span class="text-success font-w600"><i class="fa fa-caret-up"></i> {{ number_format($tuile['variation'], 1, ',', ' ') }} %</span>
                                    <span class="text-muted">{{ $comparaison }}</span>
                                @else
                                    <span class="text-danger font-w600"><i class="fa fa-caret-down"></i> {{ number_format(abs($tuile['variation']), 1, ',', ' ') }} %</span>
                                    <span class="text-muted">{{ $comparaison }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="col-md-6 col-xl-3">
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
                </div>
            </div>
        @endif

        {{-- ============================ GRAPHIQUES ============================ --}}
        @if ($graphiques)
            <div class="row">
                <div class="col-xl-8">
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
                </div>
                <div class="col-xl-4">
                    <div class="block block-rounded">
                        <div class="block-header block-header-default">
                            <h3 class="block-title">Paiements</h3>
                        </div>
                        <div class="block-content block-content-full">
                            @if (array_sum($graphiques['paiements']) > 0)
                                <div wire:key="graph-paiements-{{ $periode }}" style="height: 200px;"
                                    x-data
                                    x-init="
                                        const p = @js($graphiques['paiements']);
                                        new Chart($refs.canvas, {
                                            type: 'doughnut',
                                            data: {
                                                labels: Object.keys(p),
                                                datasets: [{ data: Object.values(p), backgroundColor: ['#82b54b', '#f3b760'] }]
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
                            @php $totalPaiements = array_sum($graphiques['paiements']); @endphp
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
                </div>
            </div>
        @endif

        {{-- ============================ TOP PRODUITS / DERNIÈRES COMMANDES ============================ --}}
        @if ($topProduits !== null)
            <div class="row">
                <div class="col-xl-6">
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
                </div>
                <div class="col-xl-6">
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
                </div>
            </div>
        @endif

        {{-- ============================ CAISSES / DÉPENSES / PERTES ============================ --}}
        @if ($caisses !== null || $depenses !== null || $pertes !== null)
            <div class="row">
                @if ($caisses !== null)
                    <div class="col-xl-{{ $depenses !== null || $pertes !== null ? 6 : 12 }}">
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
                    </div>
                @endif

                @if ($depenses !== null || $pertes !== null)
                    <div class="col-xl-{{ $caisses !== null ? 6 : 12 }}">
                        <div class="row">
                            @if ($depenses !== null)
                                <div class="col-md-{{ $pertes !== null ? 7 : 12 }}">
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
                                </div>
                            @endif
                            @if ($pertes !== null)
                                <div class="col-md-{{ $depenses !== null ? 5 : 12 }}">
                                    <div class="block block-rounded">
                                        <div class="block-header block-header-default">
                                            <h3 class="block-title">Pertes</h3>
                                            <div class="block-options">
                                                <a href="{{ route('pertes') }}" wire:navigate class="btn-block-option"><i class="fa fa-arrow-right"></i></a>
                                            </div>
                                        </div>
                                        <div class="block-content font-size-sm">
                                            <dl class="mb-3">
                                                <dt class="font-size-h4 font-w700 {{ $pertes['total'] > 0 ? 'text-danger' : '' }}">{{ $fcfa($pertes['total']) }}</dt>
                                                <dd class="text-muted mb-0">{{ $pertes['nb'] }} perte(s) déclarée(s)</dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- ============================ PRODUITS ÉPUISÉS ============================ --}}
        @if ($produitsEpuises !== null)
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">
                        Produits épuisés <small>à l'instant</small>
                        @if ($produitsEpuises->isNotEmpty())
                            <span class="badge badge-danger ml-1">{{ $produitsEpuises->count() }}</span>
                        @endif
                    </h3>
                    <div class="block-options">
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
                </div>
            </div>
        @endif

        @endif
    </div>
</div>
