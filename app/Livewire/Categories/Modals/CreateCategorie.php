<?php

namespace App\Livewire\Categories\Modals;

use App\Models\Category;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;

class CreateCategorie extends ModalComponent
{
    public string $name = '';

    public function render()
    {
        return view('livewire.categories.modals.create-categorie');
    }

    public function create(): void
    {
        Gate::authorize('Créer Catégorie');

        $this->validate(
            ['name' => ['required', 'string', 'max:255', 'unique:categories,name']],
            [
                'name.required' => 'Le nom de la catégorie est obligatoire.',
                'name.unique'   => 'Cette catégorie existe déjà.',
            ]
        );

        $categorie = Category::create(['name' => $this->name]);

        $this->dispatch('categorie-created', id: $categorie->id);
        $this->reset();
        $this->closeModal();
    }
}
