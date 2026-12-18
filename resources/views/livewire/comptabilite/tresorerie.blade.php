@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-start">
            @include('livewire.comptabilite.partials.periode')
            <div class="mb-3">@include('partials.export')</div>
        </div>

        {{-- Une carte par caisse : solde de début, entrées et sorties par type, solde de fin. --}}
        <div class="row">
            @forelse ($tresorerie['caisses'] as $c)
                <div class="col-lg-6">
                    <div class="block block-rounded">
                        <div class="block-header block-header-default">
                            <h3 class="block-title">
                                <i class="fa {{ $c['caisse']->type === 'mobile_money' ? 'fa-mobile-alt text-primary' : 'fa-coins text-warning' }} mr-1"></i>
                                {{ $c['caisse']->nom }}
                            </h3>
                        </div>
                        <div class="block-content">
                            <table class="table table-sm table-vcenter">
                                <tbody>
                                    <tr class="bg-body-light font-w600">
                                        <td>Solde de début</td>
                                        <td class="text-right text-nowrap">{{ $fcfa($c['debut']) }}</td>
                                    </tr>
                                    @foreach ($c['entrees'] as $libelle => $montant)
                                        <tr>
                                            <td class="pl-4">{{ $libelle }}</td>
                                            <td class="text-right text-nowrap text-success">+ {{ $fcfa($montant) }}</td>
                                        </tr>
                                    @endforeach
                                    @foreach ($c['sorties'] as $libelle => $montant)
                                        <tr>
                                            <td class="pl-4">{{ $libelle }}</td>
                                            <td class="text-right text-nowrap text-danger">− {{ $fcfa($montant) }}</td>
                                        </tr>
                                    @endforeach
                                    @if (! $c['entrees'] && ! $c['sorties'])
                                        <tr><td colspan="2" class="pl-4 text-muted">Aucun mouvement sur la période.</td></tr>
                                    @endif
                                    <tr class="bg-body-light font-w700">
                                        <td>Solde de fin</td>
                                        <td class="text-right text-nowrap">{{ $fcfa($c['fin']) }} FCFA</td>
                                    </tr>
                                </tbody>
                            </table>
                            @if ($c['ecart'] != 0)
                                <div class="alert alert-warning py-2 font-size-sm">
                                    <i class="fa fa-exclamation-triangle mr-1"></i>
                                    Écart de {{ $fcfa($c['ecart']) }} FCFA avec le solde du dernier mouvement ({{ $fcfa($c['controle']) }} FCFA) : vérifiez le journal de caisse.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="block block-rounded"><div class="block-content py-4 text-center text-muted">Aucune caisse avec des mouvements.</div></div>
                </div>
            @endforelse
        </div>

        {{-- Paiements qui ne passent par aucune caisse. --}}
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Hors caisse <small class="text-muted">(virements, chèques, paies, avances)</small></h3>
            </div>
            <div class="block-content">
                @if (! $tresorerie['hors_caisse']['entrees'] && ! $tresorerie['hors_caisse']['sorties'])
                    <p class="text-muted text-center py-2">Aucun paiement hors caisse sur la période.</p>
                @else
                    <table class="table table-sm table-vcenter">
                        <thead class="thead-light">
                            <tr><th>Nature</th><th>Mode</th><th class="text-right">Montant (FCFA)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($tresorerie['hors_caisse']['entrees'] as $l)
                                <tr>
                                    <td>{{ $l['libelle'] }}</td>
                                    <td>{{ $l['mode'] }}</td>
                                    <td class="text-right text-nowrap text-success">+ {{ $fcfa($l['montant']) }}</td>
                                </tr>
                            @endforeach
                            @foreach ($tresorerie['hors_caisse']['sorties'] as $l)
                                <tr>
                                    <td>{{ $l['libelle'] }}</td>
                                    <td>{{ $l['mode'] }}</td>
                                    <td class="text-right text-nowrap text-danger">− {{ $fcfa($l['montant']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                <p class="font-size-sm text-muted"><i class="fa fa-info-circle mr-1"></i>
                    Les paies et les avances sont enregistrées sans mouvement de caisse, quel que soit leur mode de paiement.
                </p>
            </div>
        </div>
    </div>
</div>
