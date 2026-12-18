<div>

    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @can('Créer Fournisseur')
                    <button wire:click="$dispatch('openModal', { component: 'fournisseurs.modals.import-fournisseurs' })"
                        class="btn btn-sm btn-alt-primary">
                        <i class="fa fa-file-import"></i> Importer
                    </button>
                    <button wire:click="$dispatch('openModal', { component: 'fournisseurs.modals.create-fournisseur' })"
                        class="btn btn-sm btn-primary">
                        <i class="fa fa-plus"></i> Ajouter un fournisseur
                    </button>
                    @endcan
                </div>
            </div>

            <div class="block-content block-content-full">
                <div class="input-group p-3">
                    @if ($search != null && $search != '')
                        <div class="input-group-prepend">
                            <button wire:click="clear_search" type="button" class="btn btn-alt-danger">
                                <i class="fa fa-fw fa-times-circle"></i>
                            </button>
                        </div>
                    @endif
                    <input wire:model.live.debounce.500ms="search" type="text" class="form-control"
                        placeholder="Recherche par nom ou téléphone..." id="search-input">
                </div>

                <div class="px-3 pb-3">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="avec-dette" wire:model.live="avecDette">
                        <label class="custom-control-label" for="avec-dette">Seulement les fournisseurs à payer</label>
                    </div>
                </div>

                <table class="table table-bordered table-striped table-vcenter table-responsive-md">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Téléphone</th>
                            <th class="text-center">Nb. approvisionnements</th>
                            <th class="text-right">Dette</th>
                            <th class="text-center" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($fournisseurs as $fournisseur)
                            <tr>
                                <td>{{ $fournisseur->name }}</td>
                                <td>{{ $fournisseur->phone ?? '—' }}</td>
                                <td class="text-center">
                                    <span class="badge badge-primary">{{ $fournisseur->stock_movements_count }}</span>
                                </td>
                                <td class="text-right text-nowrap">
                                    {{-- Reste dû ; lien vers ses approvisionnements à payer. --}}
                                    @if ((float) $fournisseur->dette > 0)
                                        @php($lienDette = route('approvisionnements', ['recherche' => $fournisseur->name, 'paiement' => 'a_payer']))
                                        @can('Voir Approvisionnements')
                                            <a href="{{ $lienDette }}" wire:navigate class="{{ $fournisseur->en_retard ? 'text-danger' : '' }} font-w600">
                                                {{ number_format($fournisseur->dette, 0, ',', ' ') }} FCFA
                                            </a>
                                        @else
                                            <span class="{{ $fournisseur->en_retard ? 'text-danger' : '' }} font-w600">{{ number_format($fournisseur->dette, 0, ',', ' ') }} FCFA</span>
                                        @endcan
                                        @if ($fournisseur->en_retard)
                                            <div class="font-size-sm text-danger">{{ $fournisseur->en_retard }} en retard</div>
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @canany(['Modifier Fournisseur', 'Supprimer Fournisseur'])
                                    <div class="btn-group">
                                        @can('Modifier Fournisseur')
                                        <button
                                            wire:click="$dispatch('openModal', { component: 'fournisseurs.modals.edit-fournisseur', arguments: { fournisseur: {{ $fournisseur }} } })"
                                            type="button" class="btn btn-sm btn-light" title="Modifier">
                                            <i class="fa fa-fw fa-pencil-alt"></i>
                                        </button>
                                        @endcan
                                        @can('Supprimer Fournisseur')
                                        <a wire:click.prevent="delete({{ $fournisseur->id }})"
                                            wire:confirm="Êtes-vous sûr de vouloir supprimer ce fournisseur ?"
                                            type="button" class="btn btn-sm btn-light" title="Supprimer">
                                            <i class="fa fa-fw fa-trash"></i>
                                        </a>
                                        @endcan
                                    </div>
                                    @endcanany
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    Aucun fournisseur enregistré
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div>
                    {{ $fournisseurs->links() }}
                </div>
            </div>
        </div>
    </div>

</div>
