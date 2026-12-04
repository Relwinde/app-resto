{{--
    Bouton « Exporter » d'un écran Livewire qui utilise App\Livewire\Concerns\Exportable.
    L'export reprend la recherche et les filtres de l'écran.
    « Imprimer » ouvre la fenêtre dès le clic (sinon le navigateur la bloquerait), puis y charge la page préparée.
--}}
<div class="btn-group" x-data>
    <button type="button" class="btn btn-sm btn-alt-secondary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"
        wire:loading.attr="disabled" wire:target="exporterExcel, imprimer">
        <span wire:loading.remove wire:target="exporterExcel, imprimer"><i class="fa fa-download mr-1"></i></span>
        <span wire:loading wire:target="exporterExcel, imprimer" class="spinner-border spinner-border-sm mr-1" role="status"></span>
        Exporter
    </button>
    <div class="dropdown-menu dropdown-menu-right font-size-sm">
        <button type="button" class="dropdown-item" wire:click="exporterExcel">
            <i class="fa fa-fw fa-file-excel text-success mr-1"></i> Excel (.xlsx)
        </button>
        <button type="button" class="dropdown-item"
            x-on:click="
                const fenetre = window.open('', '_blank');
                $wire.imprimer()
                    .then(url => { if (url && fenetre) { fenetre.location.href = url; } else if (fenetre) { fenetre.close(); } })
                    .catch(() => fenetre && fenetre.close());
            ">
            <i class="fa fa-fw fa-print mr-1"></i> Imprimer / PDF
        </button>
    </div>
</div>
