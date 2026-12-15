<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Avance;
use App\Models\Employe;
use App\Models\Paie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

/** Avance versée hors caisse : aucun mouvement de caisse n'est créé. */
class CreateAvance extends ModalComponent
{
    public string $employe_id    = '';
    public string $montant       = '';
    public string $date          = '';
    public string $motif         = '';
    public string $mode_paiement = 'especes';
    public string $reference     = '';

    public function mount(): void
    {
        Gate::authorize('Gérer Avances');
        $this->date = today()->toDateString();
    }

    public function save(): void
    {
        Gate::authorize('Gérer Avances');

        $this->validate([
            'employe_id'    => ['required', Rule::exists('employes', 'id')->where('statut', 'actif')->whereNull('deleted_at')],
            'montant'       => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'date'          => ['required', 'date', 'before_or_equal:today'],
            'motif'         => ['nullable', 'string', 'max:255'],
            'mode_paiement' => ['required', Rule::in(array_keys(Paie::MODES))],
            'reference'     => ['nullable', 'string', 'max:255'],
        ], [
            'employe_id.required'  => 'Choisissez un employé.',
            'montant.required'     => 'Le montant est obligatoire.',
            'montant.gt'           => 'Le montant doit être supérieur à 0.',
            'date.before_or_equal' => "La date ne peut pas être dans le futur.",
        ]);

        $avance = Avance::create([
            'employe_id'    => $this->employe_id,
            'montant'       => $this->montant,
            'date'          => $this->date,
            'motif'         => trim($this->motif) ?: null,
            'mode_paiement' => $this->mode_paiement,
            'reference'     => trim($this->reference) ?: null,
            'statut'        => 'en_cours',
            'cree_par'      => auth()->id(),
        ]);

        Alertes::avanceEnregistree($avance);

        $this->dispatch('avance-enregistree');
        $this->dispatch('notify', message: 'Avance enregistrée.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.personnel.modals.create-avance', [
            'employes' => Employe::actifs()->orderBy('nom')->orderBy('prenom')->get(),
        ]);
    }
}
