<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Modifier le produit</h3>
                <div class="block-options">
                    @can('Modifier Produit')
                    <button type="submit" class="btn btn-sm btn-primary">
                        Enregistrer
                    </button>
                    @endcan
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">
                        Annuler
                    </button>
                </div>
            </div>

            <div class="block-content">
                <div class="py-sm-3 py-md-5">

                    {{-- Code-barres généré à la création : non modifiable. --}}
                    @if ($produit->code)
                        <div class="d-flex align-items-center justify-content-between bg-body-light rounded p-2 mb-3">
                            <div>
                                <div class="text-muted font-size-sm">Code-barres</div>
                                <div class="font-w600" style="font-family: monospace;">{{ $produit->code }}</div>
                            </div>
                            <div style="width: 150px;">{!! \App\Support\CodeBarre::svg($produit->code, 30) !!}</div>
                            <a href="{{ route('produits.etiquettes', ['produit' => $produit->id]) }}" target="_blank" class="btn btn-sm btn-alt-secondary">
                                <i class="fa fa-barcode mr-1"></i> Étiquette
                            </a>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="name">Nom du produit <span class="text-danger">*</span></label>
                                <input wire:model="name" type="text" class="form-control form-control-alt"
                                    id="name" placeholder="Nom du produit...">
                                @error('name')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="unite">Unité de mesure <span class="text-danger">*</span></label>
                                <input wire:model="unite" type="text" class="form-control form-control-alt"
                                    id="unite" placeholder="kg, litre, pièce...">
                                @error('unite')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="prix_vente">Prix de vente <span class="text-danger">*</span></label>
                                <input wire:model="prix_vente" type="number" step="0.01" min="0"
                                    class="form-control form-control-alt" id="prix_vente" placeholder="0.00">
                                @error('prix_vente')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="prix_achat">Prix d'achat</label>
                                <input wire:model="prix_achat" type="number" step="0.01" min="0"
                                    class="form-control form-control-alt" id="prix_achat" placeholder="0.00">
                                @error('prix_achat')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="category_id">Catégorie</label>
                                <div class="input-group">
                                    <select wire:model="category_id" class="form-control form-control-alt" id="category_id">
                                        <option value="">-- Aucune catégorie --</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @can('Créer Catégorie')
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-alt-primary" title="Nouvelle catégorie"
                                            wire:click="$dispatch('openModal', { component: 'categories.modals.create-categorie' })">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                    @endcan
                                </div>
                                @error('category_id')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="d-block">Approvisionnable</label>
                                <div class="custom-control custom-switch mt-2">
                                    <input wire:model="is_suppliable" type="checkbox"
                                        class="custom-control-input" id="is_suppliable">
                                    <label class="custom-control-label" for="is_suppliable">Oui</label>
                                </div>
                                @error('is_suppliable')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row" x-data x-show="$wire.is_suppliable">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="seuil_alerte">Seuil d'alerte de stock</label>
                                <input wire:model="seuil_alerte" type="number" step="0.01" min="0"
                                    class="form-control form-control-alt" id="seuil_alerte" placeholder="Vide : alerte à la rupture">
                                <small class="form-text text-muted">Une notification est envoyée quand le stock descend à ce niveau.</small>
                                @error('seuil_alerte')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>
