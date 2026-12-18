@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <style>[x-cloak] { display: none !important; }</style>

        <div class="d-flex justify-content-end mb-3">@include('partials.export')</div>

        <div class="row">
            <div class="col-6">
                <div class="block block-rounded">
                    <div class="block-content block-content-full">
                        <div class="font-size-sm font-w600 text-uppercase text-muted">À recevoir des clients</div>
                        <div class="font-size-h4 font-w700">{{ $fcfa($creances['total']) }} FCFA</div>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="block block-rounded">
                    <div class="block-content block-content-full">
                        <div class="font-size-sm font-w600 text-uppercase text-muted">À payer aux fournisseurs</div>
                        <div class="font-size-h4 font-w700 {{ $dettes['total'] > 0 ? 'text-danger' : '' }}">{{ $fcfa($dettes['total']) }} FCFA</div>
                    </div>
                </div>
            </div>
        </div>

        @include('livewire.comptabilite.partials.balance-agee', [
            'donnees' => $creances, 'titre' => 'Créances clients — factures émises non réglées',
            'tiers' => 'Partenaire', 'vide' => 'Aucune facture en attente de règlement.',
        ])

        @include('livewire.comptabilite.partials.balance-agee', [
            'donnees' => $dettes, 'titre' => 'Dettes fournisseurs — approvisionnements à payer',
            'tiers' => 'Fournisseur', 'vide' => 'Aucune dette fournisseur.',
        ])

        {{-- TVA collectée : seule partie de l'écran qui dépend de la période. --}}
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">TVA collectée</h3>
            </div>
            <div class="block-content">
                @include('livewire.comptabilite.partials.periode')

                @if (! $tva)
                    <p class="text-muted text-center py-2">Aucune facture émise sur la période.</p>
                @else
                    <table class="table table-sm table-vcenter">
                        <thead class="thead-light">
                            <tr>
                                <th>Mois</th>
                                <th class="text-right">Factures</th>
                                <th class="text-right">Base HT</th>
                                <th class="text-right">TVA collectée</th>
                                <th class="text-right">TTC</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tva as $m)
                                <tr>
                                    <td>{{ $m['mois'] }}</td>
                                    <td class="text-right">{{ $m['nb'] }}</td>
                                    <td class="text-right text-nowrap">{{ $fcfa($m['ht']) }}</td>
                                    <td class="text-right text-nowrap font-w600">{{ $fcfa($m['tva']) }}</td>
                                    <td class="text-right text-nowrap">{{ $fcfa($m['ttc']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="font-w700 bg-body-light">
                                <td>Total</td>
                                <td class="text-right">{{ array_sum(array_column($tva, 'nb')) }}</td>
                                <td class="text-right text-nowrap">{{ $fcfa(array_sum(array_column($tva, 'ht'))) }}</td>
                                <td class="text-right text-nowrap">{{ $fcfa(array_sum(array_column($tva, 'tva'))) }}</td>
                                <td class="text-right text-nowrap">{{ $fcfa(array_sum(array_column($tva, 'ttc'))) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
                <p class="font-size-sm text-muted"><i class="fa fa-info-circle mr-1"></i>
                    Factures de projet émises ou réglées, à leur date d'émission. La TVA déductible sur les achats n'est pas enregistrée dans l'application : la déduction reste à faire par le comptable.
                </p>
            </div>
        </div>
    </div>
</div>
