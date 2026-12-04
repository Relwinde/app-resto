<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $partenaireId ? 'Modifier le partenaire' : 'Nouveau partenaire' }}</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Chargement...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>

            <div class="block-content">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="nom">Nom de la structure <span class="text-danger">*</span></label>
                        <input wire:model="nom" type="text" id="nom" class="form-control form-control-alt" placeholder="Ex : ONG Avenir, Mairie de…">
                        @error('nom') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="contact_nom">Personne à contacter</label>
                        <input wire:model="contact_nom" type="text" id="contact_nom" class="form-control form-control-alt">
                        @error('contact_nom') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="telephone">Téléphone</label>
                        <input wire:model="telephone" type="text" id="telephone" class="form-control form-control-alt">
                        @error('telephone') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="email">E-mail</label>
                        <input wire:model="email" type="email" id="email" class="form-control form-control-alt">
                        @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="adresse">Adresse</label>
                        <textarea wire:model="adresse" id="adresse" rows="3" class="form-control form-control-alt"
                            placeholder="Ex : Avenue Kwame Nkrumah&#10;01 BP 1234 Ouagadougou 01"></textarea>
                        @error('adresse') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="ifu">N° IFU</label>
                        <input wire:model="ifu" type="text" id="ifu" class="form-control form-control-alt">
                        @error('ifu') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="rccm">N° RCCM</label>
                        <input wire:model="rccm" type="text" id="rccm" class="form-control form-control-alt">
                        @error('rccm') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="regime_imposition">Régime d'imposition</label>
                        <textarea wire:model="regime_imposition" id="regime_imposition" rows="2" class="form-control form-control-alt"
                            placeholder="Ex : Réel normal d'imposition (RNI)&#10;Division fiscale du centre"></textarea>
                        @error('regime_imposition') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="note">Note</label>
                        <textarea wire:model="note" id="note" rows="2" class="form-control form-control-alt"></textarea>
                        @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
