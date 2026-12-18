@php
    $montant = fn ($v) => (float) $v != 0.0 ? number_format((float) $v, 0, ',', ' ') : '';
    $solde   = fn ($v) => number_format(abs((float) $v), 0, ',', ' ').((float) $v > 0 ? ' D' : ((float) $v < 0 ? ' C' : ''));
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="d-flex flex-wrap justify-content-between align-items-start">
            @include('livewire.comptabilite.partials.periode')
            <div class="mb-3">@include('partials.export')</div>
        </div>

        <div class="block block-rounded">
            <ul class="nav nav-tabs nav-tabs-block" role="tablist">
                @foreach (\App\Livewire\Comptabilite\Journal::ONGLETS as $cle => $libelle)
                    <li class="nav-item">
                        <a class="nav-link {{ $onglet === $cle ? 'active' : '' }}" href="#" wire:click.prevent="$set('onglet', '{{ $cle }}')">{{ $libelle }}</a>
                    </li>
                @endforeach
            </ul>

            <div class="block-content">
                @if ($onglet !== 'balance')
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <select wire:model.live="compte" class="form-control form-control-sm form-control-alt" aria-label="Compte">
                                <option value="">Tous les comptes</option>
                                @foreach ($comptes as $numero => $intitule)
                                    <option value="{{ $numero }}">{{ $numero }} — {{ $intitule }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif

                {{-- ── Journal ─────────────────────────────────────────────── --}}
                @if ($onglet === 'journal')
                    <div class="table-responsive">
                        <table class="table table-sm table-vcenter font-size-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Pièce</th>
                                    <th>Compte</th>
                                    <th>Libellé</th>
                                    <th class="text-right">Débit</th>
                                    <th class="text-right">Crédit</th>
                                </tr>
                            </thead>
                            @forelse ($ecritures as $i => $ecriture)
                                <tbody wire:key="ecriture-{{ $ecritures->currentPage() }}-{{ $i }}" class="border-top">
                                    @foreach ($ecriture['lignes'] as $ligne)
                                        <tr>
                                            @if ($loop->first)
                                                <td class="text-nowrap align-top" rowspan="{{ count($ecriture['lignes']) }}">{{ $ecriture['date']->format('d/m/Y') }}</td>
                                                <td class="text-nowrap align-top" rowspan="{{ count($ecriture['lignes']) }}">{{ $ecriture['piece'] }}</td>
                                            @endif
                                            <td class="text-nowrap {{ $ligne['credit'] > 0 ? 'pl-4' : '' }}" title="{{ $ligne['intitule'] }}">
                                                <span class="font-w600">{{ $ligne['compte'] }}</span>
                                                <span class="text-muted">{{ $ligne['intitule'] }}</span>
                                            </td>
                                            <td>
                                                @if ($loop->first){{ $ecriture['libelle'] }}@endif
                                                @if ($ligne['tiers'])<span class="text-muted">{{ $loop->first ? ' — ' : '' }}{{ $ligne['tiers'] }}</span>@endif
                                            </td>
                                            <td class="text-right text-nowrap">{{ $montant($ligne['debit']) }}</td>
                                            <td class="text-right text-nowrap">{{ $montant($ligne['credit']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @empty
                                <tbody><tr><td colspan="6" class="text-center text-muted py-4">Aucune écriture sur la période.</td></tr></tbody>
                            @endforelse
                        </table>
                    </div>
                    <div class="mb-3">{{ $ecritures->links() }}</div>
                @endif

                {{-- ── Grand livre ─────────────────────────────────────────── --}}
                @if ($onglet === 'grand-livre')
                    @forelse ($grandLivre as $c)
                        <h4 class="h6 font-w700 mt-3 mb-2">{{ $c['compte'] }} — {{ $c['intitule'] }}</h4>
                        <div class="table-responsive">
                            <table class="table table-sm table-vcenter font-size-sm mb-4">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 100px;">Date</th>
                                        <th style="width: 160px;">Pièce</th>
                                        <th>Libellé</th>
                                        <th class="text-right">Débit</th>
                                        <th class="text-right">Crédit</th>
                                        <th class="text-right">Solde</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="text-muted">
                                        <td colspan="5">Solde d'ouverture</td>
                                        <td class="text-right text-nowrap">{{ $solde($c['ouverture']) }}</td>
                                    </tr>
                                    @foreach ($c['lignes'] as $l)
                                        <tr>
                                            <td class="text-nowrap">{{ $l['date']->format('d/m/Y') }}</td>
                                            <td class="text-nowrap">{{ $l['piece'] }}</td>
                                            <td>{{ $l['libelle'] }}</td>
                                            <td class="text-right text-nowrap">{{ $montant($l['debit']) }}</td>
                                            <td class="text-right text-nowrap">{{ $montant($l['credit']) }}</td>
                                            <td class="text-right text-nowrap">{{ $solde($l['solde']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="font-w700 bg-body-light">
                                        <td colspan="3">Total de la période et solde final</td>
                                        <td class="text-right text-nowrap">{{ $montant($c['debit']) }}</td>
                                        <td class="text-right text-nowrap">{{ $montant($c['credit']) }}</td>
                                        <td class="text-right text-nowrap">{{ $solde($c['solde']) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    @empty
                        <p class="text-center text-muted py-4">Aucun mouvement.</p>
                    @endforelse
                @endif

                {{-- ── Balance ─────────────────────────────────────────────── --}}
                @if ($onglet === 'balance')
                    @php
                        $totalDebit  = array_sum(array_column($balance, 'debit'));
                        $totalCredit = array_sum(array_column($balance, 'credit'));
                        $soldesD     = array_sum(array_map(fn ($b) => max($b['solde'], 0), $balance));
                        $soldesC     = array_sum(array_map(fn ($b) => max(-$b['solde'], 0), $balance));
                        $equilibree  = abs($totalDebit - $totalCredit) < 0.01 && abs($soldesD - $soldesC) < 0.01;
                    @endphp
                    <div class="table-responsive">
                        <table class="table table-sm table-vcenter font-size-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th>Compte</th>
                                    <th>Intitulé</th>
                                    <th class="text-right">Solde d'ouverture</th>
                                    <th class="text-right">Débit</th>
                                    <th class="text-right">Crédit</th>
                                    <th class="text-right">Solde débiteur</th>
                                    <th class="text-right">Solde créditeur</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($balance as $b)
                                    <tr>
                                        <td class="font-w600">
                                            <a href="#" wire:click.prevent="voirCompte('{{ $b['compte'] }}')" title="Voir le grand livre">{{ $b['compte'] }}</a>
                                        </td>
                                        <td>{{ $b['intitule'] }}</td>
                                        <td class="text-right text-nowrap text-muted">{{ $solde($b['ouverture']) }}</td>
                                        <td class="text-right text-nowrap">{{ $montant($b['debit']) }}</td>
                                        <td class="text-right text-nowrap">{{ $montant($b['credit']) }}</td>
                                        <td class="text-right text-nowrap">{{ $b['solde'] > 0 ? $montant($b['solde']) : '' }}</td>
                                        <td class="text-right text-nowrap">{{ $b['solde'] < 0 ? $montant(-$b['solde']) : '' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun mouvement.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="font-w700 bg-body-light">
                                    <td colspan="3">Totaux</td>
                                    <td class="text-right text-nowrap">{{ $montant($totalDebit) }}</td>
                                    <td class="text-right text-nowrap">{{ $montant($totalCredit) }}</td>
                                    <td class="text-right text-nowrap">{{ $montant($soldesD) }}</td>
                                    <td class="text-right text-nowrap">{{ $montant($soldesC) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="font-size-sm {{ $equilibree ? 'text-success' : 'text-danger' }}">
                        <i class="fa {{ $equilibree ? 'fa-check-circle' : 'fa-exclamation-triangle' }} mr-1"></i>
                        {{ $equilibree ? 'Balance équilibrée : total des débits = total des crédits.' : 'Balance déséquilibrée : signalez-le.' }}
                    </p>
                @endif

                <p class="font-size-sm text-muted"><i class="fa fa-info-circle mr-1"></i>
                    Écritures calculées depuis les opérations de l'application (plan de comptes : config/comptabilite.php).
                    Les achats sont passés en charges (601) : la variation de stock (6031) est à constater à l'inventaire.
                </p>
            </div>
        </div>
    </div>
</div>
