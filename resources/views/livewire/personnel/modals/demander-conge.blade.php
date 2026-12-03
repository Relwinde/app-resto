<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Demande de congé / absence</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status"><span class="sr-only">Chargement...</span></div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>
            <div class="block-content">
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label for="employe_id">Employé <span class="text-danger">*</span></label>
                        <select wire:model="employe_id" id="employe_id" class="form-control form-control-alt">
                            <option value="">Choisir…</option>
                            @foreach ($employes as $employe)
                                <option value="{{ $employe->id }}">{{ $employe->nom_complet }}</option>
                            @endforeach
                        </select>
                        @error('employe_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="type">Type</label>
                        <select wire:model="type" id="type" class="form-control form-control-alt">
                            @foreach (\App\Models\Conge::TYPES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="date_debut">Du <span class="text-danger">*</span></label>
                        <input wire:model="date_debut" type="date" id="date_debut" class="form-control form-control-alt">
                        @error('date_debut') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="date_fin">Au (inclus) <span class="text-danger">*</span></label>
                        <input wire:model="date_fin" type="date" id="date_fin" class="form-control form-control-alt">
                        @error('date_fin') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="motif">Motif</label>
                        <input wire:model="motif" type="text" id="motif" class="form-control form-control-alt">
                        @error('motif') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
