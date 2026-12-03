<div>
    <form wire:submit.prevent="attach">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Ajouter un document</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="fichier, attach">
                        <i class="fa fa-paperclip mr-1"></i> Joindre
                    </button>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-secondary">Annuler</button>
                </div>
            </div>
            <div class="block-content pb-3">
                <p class="font-w600 mb-3">{{ $employe?->nom_complet }}</p>
                <div class="form-group mb-0">
                    <label for="fichier">Fichier <span class="text-danger">*</span> <small class="text-muted">(PDF ou image, 10 Mo max.)</small></label>
                    <input wire:model="fichier" type="file" id="fichier" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                    <div wire:loading wire:target="fichier" class="text-muted small mt-1">Envoi en cours…</div>
                    @error('fichier') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>
    </form>
</div>
