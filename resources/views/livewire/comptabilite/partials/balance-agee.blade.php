{{-- Balance âgée : $donnees (CreancesDettes::creances() ou dettes()), $titre, $tiers (libellé de la colonne), $vide, $fcfa. --}}
<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">{{ $titre }}</h3>
        <div class="block-options font-w700">{{ $fcfa($donnees['total']) }} FCFA</div>
    </div>
    <div class="block-content">
        @if (! $donnees['tiers'])
            <p class="text-muted text-center py-2">{{ $vide }}</p>
        @else
            @php($nbColonnes = count($donnees['tranches']) + 2)
            <div class="table-responsive">
                <table class="table table-sm table-vcenter font-size-sm mb-2">
                    <thead class="thead-light">
                        <tr>
                            <th>{{ $tiers }}</th>
                            @foreach ($donnees['tranches'] as $libelle)
                                <th class="text-right text-nowrap">{{ $libelle }}</th>
                            @endforeach
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    {{-- Un tbody par tiers : cliquer sur sa ligne déplie le détail de ses pièces. --}}
                    @foreach ($donnees['tiers'] as $t)
                        <tbody x-data="{ ouvert: false }" wire:key="{{ md5($titre.$t['nom']) }}">
                            <tr @click="ouvert = ! ouvert" style="cursor: pointer;">
                                <td class="font-w600 text-nowrap">
                                    <i class="fa fa-fw fa-caret-right text-muted" :class="ouvert && 'fa-rotate-90'"></i>{{ $t['nom'] }}
                                    <span class="badge badge-secondary ml-1">{{ count($t['pieces']) }}</span>
                                </td>
                                @foreach ($donnees['tranches'] as $cle => $libelle)
                                    <td class="text-right text-nowrap {{ $t['tranches'][$cle] > 0 && in_array($cle, ['31_60', '61_90', 'plus_90'], true) ? 'text-danger font-w600' : '' }}">
                                        {{ $t['tranches'][$cle] > 0 ? $fcfa($t['tranches'][$cle]) : '—' }}
                                    </td>
                                @endforeach
                                <td class="text-right text-nowrap font-w700">{{ $fcfa($t['total']) }}</td>
                            </tr>
                            <tr x-show="ouvert" x-cloak>
                                <td colspan="{{ $nbColonnes }}" class="bg-body-light p-0">
                                    <table class="table table-sm mb-0 font-size-sm">
                                        @foreach ($t['pieces'] as $piece)
                                            <tr>
                                                <td class="pl-5 text-nowrap"><a href="{{ $piece['url'] }}" wire:navigate>{{ $piece['piece'] ?? '—' }}</a></td>
                                                <td>{{ $piece['libelle'] }}</td>
                                                <td class="text-nowrap text-muted">du {{ $piece['date']?->format('d/m/Y') }}</td>
                                                <td class="text-nowrap {{ in_array($piece['tranche'], ['0_30', '31_60', '61_90', 'plus_90'], true) ? 'text-danger' : 'text-muted' }}">
                                                    {{ $piece['echeance'] ? 'échéance '.$piece['echeance']->format('d/m/Y') : 'sans échéance' }}
                                                </td>
                                                <td class="text-right text-nowrap">{{ $fcfa($piece['montant']) }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                    <tfoot>
                        <tr class="font-w700 bg-body-light">
                            <td>Total</td>
                            @foreach ($donnees['tranches'] as $cle => $libelle)
                                <td class="text-right text-nowrap">{{ $donnees['totaux'][$cle] > 0 ? $fcfa($donnees['totaux'][$cle]) : '—' }}</td>
                            @endforeach
                            <td class="text-right text-nowrap">{{ $fcfa($donnees['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
