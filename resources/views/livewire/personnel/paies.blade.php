@php $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA'; @endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    @can('Préparer Paie')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'personnel.modals.preparer-paie' })" class="btn btn-sm btn-primary">
                        <i class="fa fa-calculator mr-1"></i> Préparer la paie
                    </button>
                    @endcan
                </div>
            </div>
            <div class="block-content">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-4 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt" placeholder="Employé ou n° de paie...">
                    </div>
                    <div class="col-md-3 mb-2">
                        <input wire:model.live="mois" type="month" class="form-control form-control-alt" aria-label="Mois">
                    </div>
                    <div class="col-md-2 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="">Tous statuts</option>
                            @foreach (\App\Models\Paie::STATUTS as $cle => [$libelle])
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2 text-md-right font-size-sm">
                        Net : <span class="font-w700">{{ $fcfa($totalNet) }}</span><br>
                        dont payé : <span class="font-w700 text-success">{{ $fcfa($totalPaye) }}</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Employé</th>
                                <th>Période</th>
                                <th class="text-right">Brut</th>
                                <th class="text-right">Avances</th>
                                <th class="text-right">Net</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paies as $paie)
                                @php [$libelle, $couleur] = \App\Models\Paie::STATUTS[$paie->statut]; @endphp
                                <tr>
                                    <td><a href="{{ route('personnel.paies.detail', $paie) }}" wire:navigate class="font-w600">{{ $paie->numero }}</a></td>
                                    <td>{{ $paie->employe?->nom_complet ?? '—' }}</td>
                                    <td>{{ $paie->periodeLibelle() }}</td>
                                    <td class="text-right">{{ $fcfa($paie->salaire_brut) }}</td>
                                    <td class="text-right">{{ (float) $paie->total_avances > 0 ? '−'.$fcfa($paie->total_avances) : '—' }}</td>
                                    <td class="text-right font-w600 {{ (float) $paie->net_a_payer < 0 ? 'text-danger' : '' }}">{{ $fcfa($paie->net_a_payer) }}</td>
                                    <td><span class="badge badge-{{ $couleur }}">{{ $libelle }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Aucune paie.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $paies->links() }}</div>
            </div>
        </div>
    </div>
</div>
