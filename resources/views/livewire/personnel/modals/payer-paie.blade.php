<div>
    <form wire:submit.prevent="payer">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Enregistrer le paiement</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-success" wire:loading.attr="disabled">Confirmer</button>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>
            <div class="block-content">
                @if ($paie)
                    <div class="bg-body-light rounded p-3 mb-3">
                        <div class="font-w600">{{ $paie->employe?->nom_complet }} · {{ $paie->periodeLibelle() }}</div>
                        <div class="font-size-h4 font-w700 mb-0">{{ number_format((float) $paie->net_a_payer, 0, ',', ' ') }} FCFA</div>
                    </div>
                @endif
                <p class="font-size-sm text-muted">Paiement hors caisse : les soldes et le journal de caisse ne sont pas modifiés.</p>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="mode_paiement">Mode de paiement</label>
                        <select wire:model="mode_paiement" id="mode_paiement" class="form-control form-control-alt">
                            @foreach (\App\Models\Paie::MODES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="paye_le">Date du paiement</label>
                        <input wire:model="paye_le" type="date" max="{{ today()->toDateString() }}" id="paye_le" class="form-control form-control-alt">
                        @error('paye_le') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="reference">Référence</label>
                        <input wire:model="reference" type="text" id="reference" class="form-control form-control-alt" placeholder="N° de virement, de chèque ou de transaction">
                        @error('reference') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
