<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Modifier l'utilisateur</h3>
                <div class="block-options">
                    @can('Modifier Utilisateur')
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    @endcan
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-secondary">Annuler</button>
                </div>
            </div>
            <div class="block-content">
                <div class="py-sm-3 py-md-4">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="name">Nom <span class="text-danger">*</span></label>
                                <input wire:model="name" type="text" class="form-control form-control-alt" id="name">
                                @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email <span class="text-danger">*</span></label>
                                <input wire:model="email" type="email" class="form-control form-control-alt" id="email">
                                @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Mot de passe</label>
                                <div>
                                    @can('Modifier Utilisateur')
                                    <button type="button" wire:click="resetPassword"
                                            wire:confirm="Réinitialiser le mot de passe de cet utilisateur à « password » ?"
                                            class="btn btn-alt-warning">
                                        <i class="fa fa-key mr-1"></i> Réinitialiser le mot de passe
                                    </button>
                                    @endcan
                                    <div wire:loading wire:target="resetPassword" class="spinner-border spinner-border-sm text-warning" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="role">Rôle <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select wire:model="role" class="form-control form-control-alt" id="role">
                                        <option value="">-- Sélectionner un rôle --</option>
                                        @foreach ($roles as $r)
                                            <option value="{{ $r->name }}">{{ $r->name }}</option>
                                        @endforeach
                                    </select>
                                    @can('Créer Rôle')
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-alt-primary" title="Nouveau rôle"
                                            wire:click="$dispatch('openModal', { component: 'roles.modals.create-role' })">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                    @endcan
                                </div>
                                @can('Créer Rôle')
                                <small class="form-text text-muted">Un nouveau rôle n'a aucune permission : définissez-les ensuite dans la page Rôles.</small>
                                @endcan
                                @error('role') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>
