{{-- Sélecteur de période commun aux écrans de comptabilité (trait AvecPeriode). --}}
<div class="d-flex flex-wrap align-items-center mb-3">
    <div class="btn-group btn-group-sm mr-3 mb-2" role="group" aria-label="Type de période">
        @foreach (\App\Livewire\Comptabilite\Resultat::PERIODES as $cle => $libelle)
            <button type="button" wire:click="$set('periode', '{{ $cle }}')"
                class="btn {{ $periode === $cle ? 'btn-primary' : 'btn-alt-secondary' }}">{{ $libelle }}</button>
        @endforeach
    </div>

    <div class="d-flex align-items-center mb-2">
        <button type="button" wire:click="decaler(-1)" class="btn btn-sm btn-alt-secondary" title="Période précédente" aria-label="Période précédente">
            <i class="fa fa-chevron-left"></i>
        </button>
        @if ($periode === 'libre')
            <input type="date" wire:model.live="du" class="form-control form-control-sm mx-2" style="width: 150px;" aria-label="Du">
            <span class="text-muted">au</span>
            <input type="date" wire:model.live="au" class="form-control form-control-sm mx-2" style="width: 150px;" aria-label="Au">
        @else
            <span class="font-w600 mx-3" style="min-width: 120px; text-align: center;">{{ $this->libellePeriode() }}</span>
        @endif
        <button type="button" wire:click="decaler(1)" class="btn btn-sm btn-alt-secondary" title="Période suivante" aria-label="Période suivante">
            <i class="fa fa-chevron-right"></i>
        </button>
    </div>
</div>
