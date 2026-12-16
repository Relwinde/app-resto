<?php

namespace App\Livewire\Produits\Modals;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use LivewireUI\Modal\ModalComponent;

class CreateProduit extends ModalComponent
{
    public string $name = '';
    public $category_id = '';
    public $prix_vente = '';
    public $prix_achat = '';
    public string $unite = '';
    public bool $is_suppliable = false;
    public $seuil_alerte = '';

    public function mount(bool $suppliable = false): void
    {
        // Ouvert depuis un approvisionnement : le produit doit être approvisionnable pour apparaître dans la liste.
        $this->is_suppliable = $suppliable;
    }

    #[On('categorie-created')]
    public function categorieCreee(int $id): void
    {
        $this->category_id = $id;
    }

    public function render()
    {
        return view('livewire.produits.modals.create-produit', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): void
    {
        Gate::authorize('Créer Produit');

        $this->validate(
            [
                'name'         => ['required', 'string', 'max:255', 'unique:products,name'],
                'category_id'  => ['nullable', 'exists:categories,id'],
                'prix_vente'   => ['required', 'numeric', 'min:0'],
                'prix_achat'   => ['nullable', 'numeric', 'min:0'],
                'unite'        => ['required', 'string', 'max:50'],
                'is_suppliable' => ['boolean'],
                'seuil_alerte'  => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            ],
            [
                'name.required'      => 'Le nom du produit est obligatoire.',
                'name.unique'        => 'Ce produit existe déjà.',
                'prix_vente.required' => 'Le prix de vente est obligatoire.',
                'prix_vente.numeric' => 'Le prix de vente doit être un nombre.',
                'unite.required'     => "L'unité de mesure est obligatoire.",
            ]
        );

        $produit = Product::create([
            'name'          => $this->name,
            'category_id'   => $this->category_id ?: null,
            'prix_vente'    => $this->prix_vente,
            'prix_achat'    => $this->prix_achat ?: null,
            'unite'         => $this->unite,
            'is_suppliable' => $this->is_suppliable,
            'seuil_alerte'  => $this->is_suppliable && $this->seuil_alerte !== '' && $this->seuil_alerte !== null ? $this->seuil_alerte : null,
        ]);

        // Un produit suivi en stock part de zéro : pas d'alerte de rupture à chaque création, elle est armée au premier approvisionnement.
        if ($produit->is_suppliable) {
            Product::whereKey($produit->id)->update(['alerte_stock_envoyee' => true]);
        }

        $this->dispatch('produit-created', id: $produit->id);
        $this->reset();
        $this->closeModal();
    }
}
