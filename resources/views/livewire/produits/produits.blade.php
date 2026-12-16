<div>

    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    {{-- Étiquettes à code-barres des produits de la recherche en cours, dans un nouvel onglet. --}}
                    <a href="{{ route('produits.etiquettes', array_filter(['recherche' => $search])) }}" target="_blank"
                        class="btn btn-sm btn-alt-secondary">
                        <i class="fa fa-barcode"></i> Étiquettes
                    </a>
                    @can('Créer Produit')
                    <button wire:click="$dispatch('openModal', { component: 'produits.modals.import-produits' })"
                        class="btn btn-sm btn-alt-primary">
                        <i class="fa fa-file-import"></i> Importer
                    </button>
                    <button wire:click="$dispatch('openModal', { component: 'produits.modals.create-produit' })"
                        class="btn btn-sm btn-primary">
                        <i class="fa fa-plus"></i> Ajouter un produit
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
                        placeholder="Recherche par nom ou code-barres..." id="search-input" name="search-input">
                </div>

                <table class="table table-bordered table-striped table-vcenter table-responsive-md">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Catégorie</th>
                            <th>Prix vente</th>
                            <th>Prix achat</th>
                            <th>Stock</th>
                            <th>Unité</th>
                            <th class="text-center">Approvisionnable</th>
                            <th class="text-center" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($produits as $produit)
                            <tr>
                                <td>{{ $produit->name }}</td>
                                <td>{{ $produit->category?->name ?? '-' }}</td>
                                <td>{{ number_format($produit->prix_vente, 0, ',', ' ') }}</td>
                                <td>{{ $produit->prix_achat ? number_format($produit->prix_achat, 0, ',', ' ') : '-' }}</td>
                                @php($stock = $produit->stock_actuel)
                                <td class="{{ $stock <= 0 ? 'text-danger font-w600' : ($produit->is_suppliable && $produit->seuil_alerte !== null && $stock <= (float) $produit->seuil_alerte ? 'text-warning font-w600' : '') }}"
                                    @if ($produit->is_suppliable && $produit->seuil_alerte !== null) title="Seuil d'alerte : {{ (float) $produit->seuil_alerte }}" @endif>
                                    {{ number_format($stock, 2, ',', ' ') }}
                                </td>
                                <td>{{ $produit->unite }}</td>
                                <td class="text-center">
                                    @if ($produit->is_suppliable)
                                        <span class="badge badge-success">Oui</span>
                                    @else
                                        <span class="badge badge-secondary">Non</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        @if ($produit->code)
                                        <a href="{{ route('produits.etiquettes', ['produit' => $produit->id]) }}" target="_blank"
                                            class="btn btn-sm btn-light" title="Étiquette code-barres">
                                            <i class="fa fa-fw fa-barcode"></i>
                                        </a>
                                        @endif
                                        @can('Modifier Produit')
                                        <button
                                            wire:click="$dispatch('openModal', { component: 'produits.modals.edit-produit', arguments: { produit: {{ $produit }} } })"
                                            type="button" class="btn btn-sm btn-light" title="Modifier">
                                            <i class="fa fa-fw fa-pencil-alt"></i>
                                        </button>
                                        @endcan
                                        @can('Supprimer Produit')
                                        <a wire:click.prevent="delete({{ $produit->id }})"
                                            wire:confirm="Êtes-vous sûr de vouloir supprimer ce produit ?"
                                            type="button" class="btn btn-sm btn-light" title="Supprimer">
                                            <i class="fa fa-fw fa-trash"></i>
                                        </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">
                                    Aucun produit enregistré
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div>
                    {{ $produits->links() }}
                </div>
            </div>
        </div>
    </div>

</div>
