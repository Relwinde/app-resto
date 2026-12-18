{{-- Caisse qui paie un approvisionnement (comptant ou acompte) : $caisses, $libelle. --}}
<div class="form-group">
    <label for="caisse_id">
        <i class="fa fa-cash-register mr-1"></i>
        {{ $libelle }} <span class="text-danger">*</span>
    </label>
    <select wire:model.live="caisse_id" class="form-control form-control-alt @error('caisse_id') is-invalid @enderror" id="caisse_id">
        <option value="">-- Sélectionner une caisse --</option>
        @foreach ($caisses as $caisse)
            <option value="{{ $caisse->id }}">
                {{ $caisse->nom }}
                ({{ number_format($caisse->solde_actuel, 0, ',', ' ') }} FCFA)
            </option>
        @endforeach
    </select>
    @error('caisse_id')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
