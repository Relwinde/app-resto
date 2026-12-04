<?php

namespace App\Livewire\Projets\Modals;

use App\Models\Partenaire;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;

/** Fiche complète d'un partenaire : coordonnées, mentions fiscales, facturation et projets. */
class ShowPartenaire extends ModalComponent
{
    public int $partenaireId = 0;

    public function mount(int $partenaireId): void
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);
        $this->partenaireId = Partenaire::withTrashed()->findOrFail($partenaireId)->id;
    }

    public static function modalMaxWidth(): string
    {
        return '4xl';
    }

    #[On('partenaire-enregistre')]
    public function render()
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);

        $partenaire = Partenaire::withTrashed()->findOrFail($this->partenaireId);

        // Facturation : factures émises (à recevoir) et réglées ; brouillons et annulées exclus.
        $facturation = $partenaire->factures()
            ->whereIn('statut', ['emise', 'payee'])
            ->toBase()
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(total_ht), 0) as ht, COALESCE(SUM(total_ttc), 0) as ttc')
            ->selectRaw("COALESCE(SUM(CASE WHEN statut = 'payee' THEN total_ttc ELSE 0 END), 0) as regle")
            ->selectRaw("COALESCE(SUM(CASE WHEN statut = 'emise' THEN total_ttc ELSE 0 END), 0) as a_recevoir")
            ->first();

        return view('livewire.projets.modals.show-partenaire', [
            'partenaire'  => $partenaire,
            'facturation' => $facturation,
            'projets'     => $partenaire->projets()
                ->with('factureActive')
                ->orderByDesc('date_debut')
                ->orderByDesc('id')
                ->get(),
        ]);
    }
}
