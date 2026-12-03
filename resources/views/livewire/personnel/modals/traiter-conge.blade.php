<div>
    <div class="block block-rounded mb-0">
        <div class="block-header block-header-default">
            <h3 class="block-title">Traiter la demande</h3>
            <div class="block-options">
                <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Fermer</button>
            </div>
        </div>
        <div class="block-content">
            @if ($conge)
                <div class="bg-body-light rounded p-3 mb-3 font-size-sm">
                    <div class="font-w600">{{ $conge->employe?->nom_complet }}</div>
                    <div>{{ \App\Models\Conge::TYPES[$conge->type] }} · du {{ $conge->date_debut->format('d/m/Y') }} au {{ $conge->date_fin->format('d/m/Y') }} ({{ $conge->nb_jours }} j)</div>
                    @if ($conge->motif) <div class="text-muted">{{ $conge->motif }}</div> @endif
                </div>
                <p class="font-size-sm text-muted">En cas d'approbation, chaque jour de la période est pointé « Congé », sauf les jours déjà pointés présents.</p>
                <div class="form-group">
                    <label for="note">Note de décision</label>
                    <input wire:model="note" type="text" id="note" class="form-control form-control-alt" placeholder="Facultatif">
                    @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="d-flex justify-content-end pb-3">
                    <button type="button" wire:click="refuser" class="btn btn-alt-danger mr-2" wire:loading.attr="disabled">
                        <i class="fa fa-times mr-1"></i> Refuser
                    </button>
                    <button type="button" wire:click="approuver" class="btn btn-success" wire:loading.attr="disabled">
                        <i class="fa fa-check mr-1"></i> Approuver
                    </button>
                </div>
            @endif
        </div>
    </div>
</div>
