<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Mon profil</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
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
                                <label for="profil-name">Nom <span class="text-danger">*</span></label>
                                <input wire:model="name" type="text" class="form-control form-control-alt" id="profil-name">
                                @error('name') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="profil-email">Email <span class="text-danger">*</span></label>
                                <input wire:model.blur="email" type="email" class="form-control form-control-alt" id="profil-email">
                                @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="custom-control custom-switch mt-2 mb-3">
                        <input wire:model.live="changerMotDePasse" type="checkbox"
                               class="custom-control-input" id="profil-changer-mot-de-passe">
                        <label class="custom-control-label" for="profil-changer-mot-de-passe">Changer le mot de passe</label>
                    </div>

                    @if ($changerMotDePasse)
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="profil-current-password">Mot de passe actuel <span class="text-danger">*</span></label>
                                <input wire:model="current_password" type="password" autocomplete="current-password" class="form-control form-control-alt" id="profil-current-password">
                                @error('current_password') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="profil-password">Nouveau mot de passe <span class="text-danger">*</span></label>
                                <input wire:model="password" type="password" autocomplete="new-password" class="form-control form-control-alt" id="profil-password">
                                @error('password') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="profil-password-confirmation">Confirmation <span class="text-danger">*</span></label>
                                <input wire:model="password_confirmation" type="password" autocomplete="new-password" class="form-control form-control-alt" id="profil-password-confirmation">
                            </div>
                        </div>
                    </div>
                    @elseif ($email !== auth()->user()->email)
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="profil-current-password">Mot de passe actuel <span class="text-danger">*</span></label>
                                <input wire:model="current_password" type="password" autocomplete="current-password" class="form-control form-control-alt" id="profil-current-password">
                                @error('current_password') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </form>
</div>
