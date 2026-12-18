@php($fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA')
<div>
    <form wire:submit.prevent="regler">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Régler {{ $appro?->numero }}</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-success" wire:loading.attr="disabled" wire:target="regler">
                        <i class="fa fa-check mr-1"></i> Enregistrer le règlement
                    </button>
                    <button type="button" wire:click="$dispatch('closeModal')" class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>

            @if ($appro)
                <div class="block-content">
                    {{-- Récapitulatif de la dette --}}
                    <div class="row text-center mb-3">
                        <div class="col-4">
                            <div class="font-size-sm text-muted">Total</div>
                            <div class="font-w600">{{ $fcfa($appro->montant_total) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="font-size-sm text-muted">Déjà réglé</div>
                            <div class="font-w600">{{ $fcfa($appro->montant_paye) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="font-size-sm text-muted">Reste à payer</div>
                            <div class="font-w700 text-danger">{{ $fcfa($appro->reste_a_payer) }}</div>
                        </div>
                    </div>
                    <p class="font-size-sm text-muted text-center">
                        {{ $appro->fournisseur?->name ?? 'Sans fournisseur' }}
                        @if ($appro->date_echeance)
                            · échéance le {{ $appro->date_echeance->format('d/m/Y') }}
                            @if ($appro->en_retard) <span class="badge badge-danger">en retard</span> @endif
                        @endif
                    </p>

                    <div class="form-group">
                        <label for="montant">Montant <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input wire:model="montant" type="number" min="1" step="1" max="{{ (int) \App\Services\Approvisionnements\Reglements::resteArrondi($appro) }}"
                                class="form-control @error('montant') is-invalid @enderror" id="montant">
                            <div class="input-group-append"><span class="input-group-text">FCFA</span></div>
                        </div>
                        @error('montant') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-group">
                        <label class="d-block">Mode de règlement <span class="text-danger">*</span></label>
                        <div class="btn-group btn-group-toggle flex-wrap" role="group">
                            @foreach (\App\Models\ReglementApprovisionnement::MODES as $mode => $libelle)
                                @php($enCaisse = in_array($mode, \App\Models\ReglementApprovisionnement::MODES_CAISSE, true))
                                <button type="button" wire:click="$set('mode_paiement', '{{ $mode }}')"
                                    class="btn btn-sm {{ $mode_paiement === $mode ? 'btn-primary' : 'btn-alt-secondary' }}"
                                    @disabled($enCaisse && (! $sessionOuverte || ! isset($caisses[$mode])))>
                                    {{ $libelle }}
                                </button>
                            @endforeach
                        </div>
                        <div class="font-size-sm text-muted mt-1">
                            @if (in_array($mode_paiement, \App\Models\ReglementApprovisionnement::MODES_CAISSE, true))
                                @if (isset($caisses[$mode_paiement]))
                                    Déduit de « {{ $caisses[$mode_paiement]->nom }} » (solde {{ $fcfa($caisses[$mode_paiement]->solde_actuel) }}).
                                @endif
                            @else
                                Hors caisse : aucun mouvement de caisse.
                            @endif
                            @unless ($sessionOuverte)
                                Aucune session de caisse ouverte : seuls le virement et le chèque sont possibles.
                            @endunless
                        </div>
                    </div>

                    @unless (in_array($mode_paiement, \App\Models\ReglementApprovisionnement::MODES_CAISSE, true))
                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label for="paye_le">Date <span class="text-danger">*</span></label>
                                <input wire:model="paye_le" type="date" max="{{ today()->toDateString() }}"
                                    class="form-control @error('paye_le') is-invalid @enderror" id="paye_le">
                                @error('paye_le') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-sm-6 form-group">
                                <label for="reference">Référence <small class="text-muted">(n° de virement, de chèque…)</small></label>
                                <input wire:model="reference" type="text" class="form-control" id="reference">
                                @error('reference') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    @endunless

                    <div class="form-group">
                        <label for="note">Note</label>
                        <input wire:model="note" type="text" class="form-control" id="note" placeholder="Facultatif">
                        @error('note') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endif
        </div>
    </form>
</div>
