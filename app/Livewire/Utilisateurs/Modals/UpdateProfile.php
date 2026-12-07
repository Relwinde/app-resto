<?php

namespace App\Livewire\Utilisateurs\Modals;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;

/**
 * Mise à jour de son propre compte (nom, email, mot de passe) par l'utilisateur connecté.
 * Agit toujours sur auth()->user() : aucune permission requise.
 */
class UpdateProfile extends ModalComponent
{
    public string $name                  = '';
    public string $email                 = '';
    public string $current_password      = '';
    public string $password              = '';
    public string $password_confirmation = '';
    public bool   $changerMotDePasse     = false;

    public function mount(): void
    {
        $user = Auth::user();

        $this->name  = $user->name;
        $this->email = $user->email;
    }

    // Désactiver le switch efface les mots de passe saisis et leurs erreurs.
    public function updatedChangerMotDePasse(bool $active): void
    {
        if (! $active) {
            $this->reset('current_password', 'password', 'password_confirmation');
            $this->resetValidation(['current_password', 'password']);
        }
    }

    public function render()
    {
        return view('livewire.utilisateurs.modals.update-profile');
    }

    public function save(): void
    {
        $user = Auth::user();

        // Changer d'email ou de mot de passe exige le mot de passe actuel.
        $sensible = $this->changerMotDePasse || $this->email !== $user->email;

        $this->validate(
            [
                'name'             => ['required', 'string', 'max:255'],
                'email'            => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
                'password'         => [Rule::requiredIf($this->changerMotDePasse), 'nullable', 'string', 'min:8', 'confirmed'],
                'current_password' => [Rule::requiredIf($sensible), 'nullable', 'current_password'],
            ],
            [
                'name.required'                     => 'Le nom est obligatoire.',
                'email.required'                    => 'L\'email est obligatoire.',
                'email.email'                       => 'L\'email n\'est pas valide.',
                'email.unique'                      => 'Cet email est déjà utilisé.',
                'password.required'                 => 'Le nouveau mot de passe est obligatoire.',
                'password.min'                    => 'Le mot de passe doit comporter au moins 8 caractères.',
                'password.confirmed'                => 'La confirmation ne correspond pas au nouveau mot de passe.',
                'current_password.required'         => 'Le mot de passe actuel est obligatoire pour changer l\'email ou le mot de passe.',
                'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            ]
        );

        $donnees = ['name' => $this->name, 'email' => $this->email];
        if ($this->changerMotDePasse) {
            $donnees['password'] = Hash::make($this->password);
        }
        $user->update($donnees);

        $this->closeModal();
        // Le nom et l'email affichés dans le header sont rendus côté serveur : on recharge la page.
        $this->js('window.location.reload()');
    }
}
