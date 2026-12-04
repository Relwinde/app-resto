<div>
    <form wire:submit.prevent="encaisser">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Règlement de la facture</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-success" wire:loading.attr="disabled">Confirmer</button>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>
            <div class="block-content">
                @if ($facture)
                    <div class="bg-body-light rounded p-3 mb-3">
                        <div class="font-w600">{{ $facture->numero }} · {{ $facture->partenaire?->nom }}</div>
                        <div class="font-size-h4 font-w700 mb-0">{{ number_format((float) $facture->total_ttc, 0, ',', ' ') }} FCFA <small class="text-muted font-size-sm">TTC</small></div>
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="mode_paiement">Mode de règlement</label>
                        <select wire:model.live="mode_paiement" id="mode_paiement" class="form-control form-control-alt">
                            @foreach (\App\Models\Facture::MODES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="paye_le">Date du règlement</label>
                        <input wire:model="paye_le" type="date" max="{{ today()->toDateString() }}" id="paye_le" class="form-control form-control-alt">
                        @error('paye_le') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="reference">Référence</label>
                        <input wire:model="reference" type="text" id="reference" class="form-control form-control-alt" placeholder="N° de virement, de chèque ou de transaction">
                        @error('reference') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if (in_array($mode_paiement, \App\Models\Facture::MODES_CAISSE, true))
                    <div class="alert {{ $sessionOuverte ? 'alert-info' : 'alert-warning' }} font-size-sm">
                        @if ($sessionOuverte)
                            Le montant entrera dans la caisse {{ \App\Models\Facture::MODES[$mode_paiement] }} (mouvement « Règlement facture »). Il ne compte pas dans les ventes du restaurant.
                        @else
                            Aucune session de caisse ouverte : ouvrez la caisse pour encaisser en {{ \App\Models\Facture::MODES[$mode_paiement] }}, ou choisissez virement ou chèque.
                        @endif
                    </div>
                @else
                    <p class="font-size-sm text-muted">Règlement hors caisse : les soldes et le journal de caisse ne sont pas modifiés.</p>
                @endif

                @error('mode_paiement')
                    <div class="alert alert-danger font-size-sm">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </form>
</div>
