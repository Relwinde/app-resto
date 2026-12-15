<?php

namespace App\Livewire\Projets\Modals;

use App\Models\Partenaire;
use App\Models\Projet;
use Illuminate\Support\Facades\Gate;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

/** Création (projetId = 0) ou modification d'un projet. */
class FormProjet extends ModalComponent
{
    public int $projetId = 0;

    public string $nom           = '';
    public string $partenaire_id = '';
    public string $description   = '';
    public string $date_debut    = '';
    public string $date_fin      = '';
    public string $budget        = '';

    public function mount(int $projetId = 0): void
    {
        Gate::authorize('Initier Projet');

        $this->date_debut = today()->toDateString();

        if ($projetId) {
            $projet = Projet::findOrFail($projetId);
            $this->projetId      = $projet->id;
            $this->nom           = $projet->nom;
            $this->partenaire_id = (string) $projet->partenaire_id;
            $this->description   = (string) $projet->description;
            $this->date_debut    = $projet->date_debut->toDateString();
            $this->date_fin      = (string) $projet->date_fin?->toDateString();
            $this->budget        = $projet->budget !== null ? (string) (float) $projet->budget : '';
        }
    }

    public function save(): void
    {
        Gate::authorize('Initier Projet');

        $this->validate([
            'nom'           => ['required', 'string', 'max:255'],
            'partenaire_id' => ['required', 'exists:partenaires,id'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'date_debut'    => ['required', 'date'],
            'date_fin'      => ['nullable', 'date', 'after_or_equal:date_debut'],
            'budget'        => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
        ], [
            'nom.required'            => 'Le nom du projet est obligatoire.',
            'partenaire_id.required'  => 'Choisissez le partenaire qui demande le projet.',
            'date_debut.required'     => 'La date de début est obligatoire.',
            'date_fin.after_or_equal' => 'La date de fin doit suivre la date de début.',
        ]);

        $data = [
            'nom'           => trim($this->nom),
            'partenaire_id' => (int) $this->partenaire_id,
            'description'   => trim($this->description) ?: null,
            'date_debut'    => $this->date_debut,
            'date_fin'      => $this->date_fin ?: null,
            'budget'        => $this->budget !== '' ? $this->budget : null,
        ];

        if ($this->projetId) {
            $projet = Projet::findOrFail($this->projetId);
            $projet->update($data);
            // La facture encore en brouillon suit le changement de partenaire.
            $projet->factureActive()->where('statut', 'brouillon')->update(['partenaire_id' => $data['partenaire_id']]);
            $this->dispatch('notify', message: 'Projet enregistré.', type: 'success');
            $this->dispatch('projet-enregistre');
            $this->closeModal();
            return;
        }

        $projet = Projet::create($data + [
            'numero'   => Projet::genererNumero(),
            'statut'   => 'en_cours',
            'cree_par' => auth()->id(),
        ]);

        Alertes::projetCree($projet);

        $this->dispatch('notify', message: "Projet {$projet->numero} créé.", type: 'success');
        $this->closeModal();
        $this->redirectRoute('projets.fiche', $projet, navigate: true);
    }

    public static function modalMaxWidth(): string
    {
        return '2xl';
    }

    public function render()
    {
        return view('livewire.projets.modals.form-projet', [
            'partenaires' => Partenaire::orderBy('nom')->get(['id', 'nom']),
        ]);
    }
}
