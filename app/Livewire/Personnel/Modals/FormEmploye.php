<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Employe;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;

/** Ajout (employeId = 0) ou modification d'un employé. */
class FormEmploye extends ModalComponent
{
    public int $employeId = 0;

    public string $nom               = '';
    public string $prenom            = '';
    public string $telephone         = '';
    public string $poste             = '';
    public string $date_embauche     = '';
    public string $type_remuneration = 'mensuel';
    public string $salaire_base      = '';
    public string $user_id           = '';
    public string $statut            = 'actif';
    public string $date_depart       = '';
    public string $note              = '';

    public function mount(int $employeId = 0): void
    {
        Gate::authorize($employeId ? 'Modifier Employé' : 'Créer Employé');

        if ($employeId) {
            $employe = Employe::findOrFail($employeId);
            $this->employeId         = $employe->id;
            $this->nom               = $employe->nom;
            $this->prenom            = (string) $employe->prenom;
            $this->telephone         = (string) $employe->telephone;
            $this->poste             = (string) $employe->poste;
            $this->date_embauche     = (string) $employe->date_embauche?->toDateString();
            $this->type_remuneration = $employe->type_remuneration;
            $this->salaire_base      = (string) (float) $employe->salaire_base;
            $this->user_id           = (string) $employe->user_id;
            $this->statut            = $employe->statut;
            $this->date_depart       = (string) $employe->date_depart?->toDateString();
            $this->note              = (string) $employe->note;
        }
    }

    public function save(): void
    {
        Gate::authorize($this->employeId ? 'Modifier Employé' : 'Créer Employé');

        $this->validate([
            'nom'               => ['required', 'string', 'max:255'],
            'prenom'            => ['nullable', 'string', 'max:255'],
            'telephone'         => ['nullable', 'string', 'max:50'],
            'poste'             => ['nullable', 'string', 'max:255'],
            'date_embauche'     => ['nullable', 'date'],
            'type_remuneration' => ['required', Rule::in(array_keys(Employe::TYPES))],
            'salaire_base'      => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'user_id'           => ['nullable', 'exists:users,id',
                Rule::unique('employes', 'user_id')->ignore($this->employeId ?: null)->whereNull('deleted_at')],
            'statut'            => ['required', Rule::in(['actif', 'parti'])],
            'date_depart'       => ['nullable', 'date', 'after_or_equal:date_embauche'],
            'note'              => ['nullable', 'string', 'max:2000'],
        ], [
            'nom.required'               => 'Le nom est obligatoire.',
            'salaire_base.required'      => 'Le salaire est obligatoire.',
            'salaire_base.gt'            => 'Le salaire doit être supérieur à 0.',
            'user_id.unique'             => 'Ce compte est déjà lié à un autre employé.',
            'date_depart.after_or_equal' => "La date de départ doit suivre la date d'embauche.",
        ]);

        $data = [
            'nom'               => trim($this->nom),
            'prenom'            => trim($this->prenom) ?: null,
            'telephone'         => trim($this->telephone) ?: null,
            'poste'             => trim($this->poste) ?: null,
            'date_embauche'     => $this->date_embauche ?: null,
            'type_remuneration' => $this->type_remuneration,
            'salaire_base'      => $this->salaire_base,
            'user_id'           => $this->user_id ?: null,
            'statut'            => $this->statut,
            'date_depart'       => $this->statut === 'parti' ? ($this->date_depart ?: today()->toDateString()) : null,
            'note'              => trim($this->note) ?: null,
        ];

        if ($this->employeId) {
            Employe::findOrFail($this->employeId)->update($data);
        } else {
            Employe::create($data + ['matricule' => Employe::genererMatricule()]);
        }

        $this->dispatch('employe-enregistre');
        $this->dispatch('notify', message: 'Employé enregistré.', type: 'success');
        $this->closeModal();
    }

    public static function modalMaxWidth(): string
    {
        return '3xl';
    }

    public function render()
    {
        return view('livewire.personnel.modals.form-employe', [
            'utilisateurs' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }
}
