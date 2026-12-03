<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Nouvelle avance</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status"><span class="sr-only">Chargement...</span></div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>
            <div class="block-content">
                <p class="font-size-sm text-muted">Versée hors caisse ; elle sera déduite de la prochaine paie de l'employé.</p>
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
                        <label for="montant">Montant (FCFA) <span class="text-danger">*</span></label>
                        <input wire:model="montant" type="number" min="0" step="1" id="montant" class="form-control form-control-alt">
                        @error('montant') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="date">Date <span class="text-danger">*</span></label>
                        <input wire:model="date" type="date" max="{{ today()->toDateString() }}" id="date" class="form-control form-control-alt">
                        @error('date') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="mode_paiement">Mode</label>
                        <select wire:model="mode_paiement" id="mode_paiement" class="form-control form-control-alt">
                            @foreach (\App\Models\Paie::MODES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="reference">Référence</label>
                        <input wire:model="reference" type="text" id="reference" class="form-control form-control-alt" placeholder="N° transaction, chèque…">
                        @error('reference') <div class="text-danger small">{{ $message }}</div> @enderror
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
