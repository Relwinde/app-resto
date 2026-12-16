<?php

namespace App\Livewire\Utilisateurs\Modals;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;
use Spatie\Permission\Models\Role;

class EditUtilisateur extends ModalComponent
{
    public User   $utilisateur;
    public string $name     = '';
    public string $email    = '';
    public string $role     = '';

    public function mount(): void
    {
        Gate::authorize('Modifier Utilisateur');

        $this->name  = $this->utilisateur->name;
        $this->email = $this->utilisateur->email;
        $this->role  = $this->utilisateur->roles->first()?->name ?? '';
    }

    #[On('role-created')]
    public function roleCree(string $name): void
    {
        $this->role = $name;
    }

    public function render()
    {
        return view('livewire.utilisateurs.modals.edit-utilisateur', [
            'roles' => Role::where('name', '!=', 'super-admin')->orderBy('name')->get(),
        ]);
    }

    public function save(): void
    {
        Gate::authorize('Modifier Utilisateur');

        $this->validate(
            [
                'name'     => ['required', 'string', 'max:255'],
                'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($this->utilisateur->id)],
                'role'     => ['required', 'exists:roles,name'],
            ],
            [
                'name.required'  => 'Le nom est obligatoire.',
                'email.required' => 'L\'email est obligatoire.',
                'email.unique'   => 'Cet email est déjà utilisé.',
                'role.required'  => 'Le rôle est obligatoire.',
            ]
        );

        $this->utilisateur->update(['name' => $this->name, 'email' => $this->email]);
        $this->utilisateur->syncRoles([$this->role]);

        $this->dispatch('utilisateur-updated');
        $this->closeModal();
    }

    public function resetPassword(): void
    {
        Gate::authorize('Modifier Utilisateur');

        $this->utilisateur->update(['password' => Hash::make('password')]);

        $this->dispatch('notify', message: 'Mot de passe réinitialisé à « password ».', type: 'success');
    }
}
