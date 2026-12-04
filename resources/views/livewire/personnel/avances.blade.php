@php $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA'; @endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'personnel.modals.create-avance' })" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus mr-1"></i> Nouvelle avance
                    </button>
                </div>
            </div>
            <div class="block-content">
                <div class="row mb-3 align-items-center">
                    <div class="col-md-5 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt" placeholder="Rechercher un employé...">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="en_cours">En cours</option>
                            <option value="deduite">Déduites</option>
                            <option value="">Toutes</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2 text-md-right font-size-sm">
                        Total : <span class="font-w700">{{ $fcfa($total) }}</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Employé</th>
                                <th class="text-right">Montant</th>
                                <th>Motif</th>
                                <th>Mode</th>
                                <th>Statut</th>
                                <th class="text-center" style="width: 70px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($avances as $avance)
                                <tr>
                                    <td>{{ $avance->date->format('d/m/Y') }}</td>
                                    <td class="font-w600">{{ $avance->employe?->nom_complet ?? '—' }}</td>
                                    <td class="text-right font-w600">{{ $fcfa($avance->montant) }}</td>
                                    <td>{{ $avance->motif ?? '—' }}</td>
                                    <td>
                                        {{ \App\Models\Paie::MODES[$avance->mode_paiement] ?? $avance->mode_paiement }}
                                        @if ($avance->reference) <div class="text-muted small">{{ $avance->reference }}</div> @endif
                                    </td>
                                    <td>
                                        @if ($avance->statut === 'deduite')
                                            <span class="badge badge-success">Déduite</span>
                                        @elseif ($avance->paie)
                                            <span class="badge badge-info">Sur {{ $avance->paie->numero }}</span>
                                        @else
                                            <span class="badge badge-warning">En cours</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($avance->estSupprimable())
                                            <button type="button" class="btn btn-sm btn-light" title="Supprimer"
                                                wire:click="delete({{ $avance->id }})" wire:confirm="Supprimer cette avance ?">
                                                <i class="fa fa-fw fa-trash"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Aucune avance.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $avances->links() }}</div>
            </div>
        </div>
    </div>
</div>
