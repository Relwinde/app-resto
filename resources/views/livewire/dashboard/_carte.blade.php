{{-- Barre d'édition d'une carte (mode personnalisation) : poignée, largeur, masquer. --}}
<div class="carte-barre">
    <span class="carte-poignee" title="Glisser pour déplacer"><i class="fa fa-grip-vertical"></i></span>
    <span class="font-w600 text-truncate flex-grow-1">{{ $widgets[$carte['id']][0] }}</span>
    <div class="btn-group btn-group-sm" role="group" aria-label="Largeur">
        @foreach ($largeurs as $valeur => $libelle)
            <button type="button" wire:click="largeur('{{ $carte['id'] }}', {{ $valeur }})"
                class="btn btn-sm {{ $carte['w'] === $valeur ? 'btn-primary' : 'btn-alt-secondary' }}"
                title="Largeur {{ $libelle }}">{{ $libelle }}</button>
        @endforeach
    </div>
    <button type="button" wire:click="masquer('{{ $carte['id'] }}')" class="btn btn-sm btn-alt-danger" title="Masquer">
        <i class="fa fa-times"></i>
    </button>
</div>
