<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Conge;
use App\Models\Employe;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

class DemanderConge extends ModalComponent
{
    public string $employe_id = '';
    public string $type       = 'conge';
    public string $date_debut = '';
    public string $date_fin   = '';
    public string $motif      = '';

    public function mount(): void
    {
        Gate::authorize('Demander Congé');
        $this->date_debut = $this->date_fin = today()->toDateString();
    }

    public function save(): void
    {
        Gate::authorize('Demander Congé');

        $this->validate([
            'employe_id' => ['required', Rule::exists('employes', 'id')->where('statut', 'actif')->whereNull('deleted_at')],
            'type'       => ['required', Rule::in(array_keys(Conge::TYPES))],
            'date_debut' => ['required', 'date'],
            'date_fin'   => ['required', 'date', 'after_or_equal:date_debut'],
            'motif'      => ['nullable', 'string', 'max:255'],
        ], [
            'employe_id.required'     => 'Choisissez un employé.',
            'date_fin.after_or_equal' => 'La date de fin doit suivre la date de début.',
        ]);

        $debut = Carbon::parse($this->date_debut)->startOfDay();
        $fin   = Carbon::parse($this->date_fin)->startOfDay();

        if ($debut->diffInDays($fin) > 365) {
            $this->addError('date_fin', 'Une demande ne peut pas dépasser un an.');
            return;
        }

        $chevauche = Conge::query()
            ->where('employe_id', $this->employe_id)
            ->whereIn('statut', ['en_attente', 'approuve'])
            ->whereDate('date_debut', '<=', $fin->toDateString())
            ->whereDate('date_fin', '>=', $debut->toDateString())
            ->exists();

        if ($chevauche) {
            $this->addError('date_debut', 'Une demande en attente ou approuvée couvre déjà une partie de cette période.');
            return;
        }

        $conge = Conge::create([
            'employe_id'  => $this->employe_id,
            'type'        => $this->type,
            'date_debut'  => $debut->toDateString(),
            'date_fin'    => $fin->toDateString(),
            'nb_jours'    => (int) $debut->diffInDays($fin) + 1,
            'motif'       => trim($this->motif) ?: null,
            'statut'      => 'en_attente',
            'demande_par' => auth()->id(),
        ]);

        Alertes::congeDemande($conge);

        $this->dispatch('conge-enregistre');
        $this->dispatch('notify', message: 'Demande enregistrée.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.personnel.modals.demander-conge', [
            'employes' => Employe::actifs()->orderBy('nom')->orderBy('prenom')->get(),
        ]);
    }
}
