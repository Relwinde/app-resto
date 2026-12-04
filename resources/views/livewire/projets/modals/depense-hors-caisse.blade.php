<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Dépense hors caisse</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled">Enregistrer</button>
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Chargement...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>

            <div class="block-content">
                @if ($projet)
                    <p class="font-size-sm text-muted">
                        Projet <strong>{{ $projet->numero }} · {{ $projet->nom }}</strong>.
                        La dépense est enregistrée comme payée : les soldes et le journal de caisse ne sont pas modifiés.
                    </p>
                @endif
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label for="motif">Motif <span class="text-danger">*</span></label>
                        <input wire:model="motif" type="text" id="motif" class="form-control form-control-alt" placeholder="Ex : Location de matériel">
                        @error('motif') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="montant">Montant (FCFA) <span class="text-danger">*</span></label>
                        <input wire:model="montant" type="number" min="1" step="1" id="montant" class="form-control form-control-alt">
                        @error('montant') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="beneficiaire">Bénéficiaire</label>
                        <input wire:model="beneficiaire" type="text" id="beneficiaire" class="form-control form-control-alt">
                        @error('beneficiaire') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="paye_le">Payée le <span class="text-danger">*</span></label>
                        <input wire:model="paye_le" type="date" max="{{ today()->toDateString() }}" id="paye_le" class="form-control form-control-alt">
                        @error('paye_le') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="mode_paiement">Mode de paiement</label>
                        <select wire:model="mode_paiement" id="mode_paiement" class="form-control form-control-alt">
                            @foreach (\App\Models\Facture::MODES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                        @error('mode_paiement') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="reference">Référence</label>
                        <input wire:model="reference" type="text" id="reference" class="form-control form-control-alt" placeholder="N° de virement, de chèque, de transaction">
                        @error('reference') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="note">Note</label>
                        <textarea wire:model="note" id="note" rows="2" class="form-control form-control-alt"></textarea>
                        @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="fichier">Justificatif <small class="text-muted">(PDF ou image — max 10 Mo)</small></label>
                        <input wire:model="fichier" type="file" id="fichier" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                        <div wire:loading wire:target="fichier" class="text-muted small mt-1"><i class="fa fa-spinner fa-spin"></i> Chargement...</div>
                        @error('fichier') <div class="text-danger small">{{ $message }}</div> @enderror
                        @if ($fichier)
                            <div class="small mt-1">
                                <i class="fa fa-paperclip"></i> {{ $fichier->getClientOriginalName() }}
                                <button type="button" wire:click="removeFile" class="btn btn-sm btn-link text-danger p-0 ml-1">Retirer</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
