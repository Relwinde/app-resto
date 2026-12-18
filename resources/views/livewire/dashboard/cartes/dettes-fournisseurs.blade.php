<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Dettes fournisseurs</h3>
        <div class="block-options">
            <a href="{{ route('approvisionnements', ['paiement' => 'a_payer']) }}" wire:navigate class="btn-block-option"><i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="block-content font-size-sm">
        <div class="d-flex justify-content-between mb-2">
            <span>Reste à payer <span class="badge badge-secondary">{{ $dettesFournisseurs['nb'] }}</span></span>
            <span class="font-w600">{{ $fcfa($dettesFournisseurs['total']) }}</span>
        </div>
        <div class="d-flex justify-content-between mb-3">
            <a href="{{ route('approvisionnements', ['paiement' => 'en_retard']) }}" wire:navigate class="{{ $dettesFournisseurs['retard']['nb'] ? 'text-danger' : 'text-body' }}">
                Échéance dépassée <span class="badge {{ $dettesFournisseurs['retard']['nb'] ? 'badge-danger' : 'badge-secondary' }}">{{ $dettesFournisseurs['retard']['nb'] }}</span>
            </a>
            <span class="{{ $dettesFournisseurs['retard']['nb'] ? 'text-danger font-w600' : '' }}">{{ $fcfa($dettesFournisseurs['retard']['total']) }}</span>
        </div>

        @if ($dettesFournisseurs['prochaines']->isNotEmpty())
            <p class="text-muted text-uppercase font-size-xs font-w600 mb-1">Prochaines échéances</p>
            @foreach ($dettesFournisseurs['prochaines'] as $appro)
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-truncate mr-2">
                        <span class="{{ $appro->en_retard ? 'text-danger font-w600' : '' }}">{{ $appro->date_echeance->format('d/m') }}</span>
                        · {{ $appro->fournisseur?->name ?? $appro->numero }}
                    </span>
                    <span class="text-nowrap">{{ $fcfa($appro->reste_a_payer) }}</span>
                </div>
            @endforeach
        @endif
    </div>
</div>
