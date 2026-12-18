@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        @include('livewire.comptabilite.partials.periode')

        {{-- Indicateurs principaux --}}
        <div class="row">
            @foreach ([
                ["Chiffre d'affaires", $actuel['chiffre_affaires'], ''],
                ['Marge commerciale', $actuel['marge'], $actuel['taux_marge'] !== null ? number_format($actuel['taux_marge'], 1, ',', ' ').' % des ventes' : ''],
                ['Charges', $actuel['charges'], ''],
                ['Résultat', $actuel['resultat'], $actuel['resultat'] >= 0 ? 'Bénéfice' : 'Perte'],
            ] as [$titre, $valeur, $detail])
                <div class="col-6 col-lg-3">
                    <div class="block block-rounded">
                        <div class="block-content block-content-full">
                            <div class="font-size-sm font-w600 text-uppercase text-muted">{{ $titre }}</div>
                            <div class="font-size-h4 font-w700 {{ $titre === 'Résultat' ? ($valeur >= 0 ? 'text-success' : 'text-danger') : '' }}">{{ $fcfa($valeur) }} FCFA</div>
                            @if ($detail)<div class="font-size-sm text-muted">{{ $detail }}</div>@endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Compte de résultat — {{ $this->libellePeriode() }}</h3>
                <div class="block-options">
                    @include('partials.export')
                </div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-vcenter">
                        <thead class="thead-light">
                            <tr>
                                <th>Poste</th>
                                <th class="text-right text-nowrap">Période (FCFA)</th>
                                <th class="text-right text-nowrap">Période précédente</th>
                                <th class="text-right">Variation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($postes as $cle => [$libelle, $nature])
                                @php($variation = \App\Livewire\Comptabilite\Resultat::variation($actuel[$cle], $precedent[$cle]))
                                <tr class="{{ $nature === 'total' ? 'bg-body-light font-w700 font-size-lg' : ($nature === 'sous-total' ? 'font-w600 bg-body-light' : '') }}">
                                    <td class="{{ in_array($nature, ['produit', 'charge'], true) ? 'pl-4' : '' }}">
                                        {{ $libelle }}
                                        @if ($cle === 'marge' && $actuel['taux_marge'] !== null)
                                            <span class="font-w400 text-muted font-size-sm">({{ number_format($actuel['taux_marge'], 1, ',', ' ') }} %)</span>
                                        @endif
                                    </td>
                                    <td class="text-right text-nowrap {{ $cle === 'resultat' ? ($actuel[$cle] >= 0 ? 'text-success' : 'text-danger') : '' }}">
                                        {{ $nature === 'charge' && $actuel[$cle] > 0 ? '− ' : '' }}{{ $fcfa($actuel[$cle]) }}
                                    </td>
                                    <td class="text-right text-nowrap text-muted">{{ $fcfa($precedent[$cle]) }}</td>
                                    <td class="text-right text-nowrap font-size-sm">
                                        @if ($variation === null)
                                            <span class="text-muted">—</span>
                                        @else
                                            {{-- Une hausse est favorable pour un produit ou un résultat, défavorable pour une charge. --}}
                                            @php($favorable = $nature === 'charge' || $cle === 'charges' ? $variation <= 0 : $variation >= 0)
                                            <span class="{{ $favorable ? 'text-success' : 'text-danger' }}">
                                                <i class="fa fa-caret-{{ $variation >= 0 ? 'up' : 'down' }}"></i>
                                                {{ number_format(abs($variation), 1, ',', ' ') }} %
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="font-size-sm text-muted pb-3">
                    <p class="mb-1"><i class="fa fa-info-circle mr-1"></i>
                        Ventes : encaissements de la période. Prestations : factures de projet émises dans la période (HT).
                        Coût des ventes : quantités vendues × coût moyen pondéré des approvisionnements du produit (à défaut, son prix d'achat).
                        Salaires : paies validées ou payées dont la période se termine dans la période choisie.
                    </p>
                    @if ($actuel['produits_sans_cout'])
                        <p class="mb-0 text-warning"><i class="fa fa-exclamation-triangle mr-1"></i>
                            Produits vendus sans coût d'achat connu (non comptés dans le coût des ventes) : {{ implode(', ', $actuel['produits_sans_cout']) }}.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
