<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    @can('Demander Congé')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'personnel.modals.demander-conge' })" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus mr-1"></i> Nouvelle demande
                    </button>
                    @endcan
                </div>
            </div>
            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt" placeholder="Rechercher un employé...">
                    </div>
                    <div class="col-md-4 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="">Tous les statuts</option>
                            @foreach (\App\Models\Conge::STATUTS as $cle => [$libelle])
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                <th>Type</th>
                                <th>Période</th>
                                <th class="text-center">Jours</th>
                                <th>Motif</th>
                                <th>Statut</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($conges as $conge)
                                @php [$libelle, $couleur] = \App\Models\Conge::STATUTS[$conge->statut]; @endphp
                                <tr>
                                    <td class="font-w600">{{ $conge->employe?->nom_complet ?? '—' }}</td>
                                    <td>{{ \App\Models\Conge::TYPES[$conge->type] }}</td>
                                    <td>{{ $conge->date_debut->format('d/m/Y') }} → {{ $conge->date_fin->format('d/m/Y') }}</td>
                                    <td class="text-center">{{ $conge->nb_jours }}</td>
                                    <td>{{ $conge->motif ?? '—' }}</td>
                                    <td>
                                        <span class="badge badge-{{ $couleur }}">{{ $libelle }}</span>
                                        @if ($conge->traitePar)
                                            <div class="text-muted small">par {{ $conge->traitePar->name }}@if ($conge->note_decision) : {{ $conge->note_decision }}@endif</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @can('Traiter Congé')
                                        <div class="btn-group">
                                            @if ($conge->statut === 'en_attente')
                                                <button type="button" class="btn btn-sm btn-light" title="Approuver ou refuser"
                                                    wire:click="$dispatch('openModal', { component: 'personnel.modals.traiter-conge', arguments: { congeId: {{ $conge->id }} } })">
                                                    <i class="fa fa-fw fa-gavel"></i>
                                                </button>
                                            @endif
                                            @if (in_array($conge->statut, ['en_attente', 'approuve'], true))
                                                <button type="button" class="btn btn-sm btn-light" title="Annuler"
                                                    wire:click="annuler({{ $conge->id }})"
                                                    wire:confirm="Annuler cette demande ? Les jours de congé déjà posés seront retirés du pointage.">
                                                    <i class="fa fa-fw fa-ban"></i>
                                                </button>
                                            @endif
                                        </div>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Aucune demande.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div>{{ $conges->links() }}</div>
            </div>
        </div>
    </div>
</div>
