<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    @can('Créer Employé')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'personnel.modals.import-employes' })"
                        class="btn btn-sm btn-alt-primary">
                        <i class="fa fa-file-import mr-1"></i> Importer
                    </button>
                    <button type="button" wire:click="$dispatch('openModal', { component: 'personnel.modals.form-employe' })"
                        class="btn btn-sm btn-primary">
                        <i class="fa fa-plus mr-1"></i> Ajouter un employé
                    </button>
                    @endcan
                </div>
            </div>

            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt"
                            placeholder="Rechercher nom, matricule, poste, téléphone...">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="actif">Actifs</option>
                            <option value="parti">Partis</option>
                            <option value="">Tous</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <select wire:model.live="type" class="form-control form-control-alt">
                            <option value="">Toutes rémunérations</option>
                            @foreach (\App\Models\Employe::TYPES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Matricule</th>
                                <th>Nom</th>
                                <th>Poste</th>
                                <th>Téléphone</th>
                                <th>Rémunération</th>
                                <th>Statut</th>
                                <th class="text-center" style="width: 130px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($employes as $employe)
                                <tr>
                                    <td class="text-muted">{{ $employe->matricule }}</td>
                                    <td>
                                        <a href="{{ route('personnel.employes.fiche', $employe) }}" wire:navigate class="font-w600">{{ $employe->nom_complet }}</a>
                                    </td>
                                    <td>{{ $employe->poste ?? '—' }}</td>
                                    <td>{{ $employe->telephone ?? '—' }}</td>
                                    <td>{{ $employe->salaire_libelle }}</td>
                                    <td>
                                        @if ($employe->statut === 'actif')
                                            <span class="badge badge-success">Actif</span>
                                        @else
                                            <span class="badge badge-secondary">Parti</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <a href="{{ route('personnel.employes.fiche', $employe) }}" wire:navigate class="btn btn-sm btn-light" title="Fiche">
                                                <i class="fa fa-fw fa-id-card"></i>
                                            </a>
                                            @can('Modifier Employé')
                                            <button type="button" class="btn btn-sm btn-light" title="Modifier"
                                                wire:click="$dispatch('openModal', { component: 'personnel.modals.form-employe', arguments: { employeId: {{ $employe->id }} } })">
                                                <i class="fa fa-fw fa-pencil-alt"></i>
                                            </button>
                                            @endcan
                                            @can('Supprimer Employé')
                                            <button type="button" class="btn btn-sm btn-light" title="Supprimer"
                                                wire:click="delete({{ $employe->id }})"
                                                wire:confirm="Supprimer {{ $employe->nom_complet }} ?">
                                                <i class="fa fa-fw fa-trash"></i>
                                            </button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Aucun employé.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $employes->links() }}</div>
            </div>
        </div>
    </div>
</div>
