<?php

namespace App\Livewire\Projets\Modals;

use App\Models\Partenaire;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;

/** Ajout (partenaireId = 0) ou modification d'un partenaire. */
class FormPartenaire extends ModalComponent
{
    public int $partenaireId = 0;

    public string $nom         = '';
    public string $contact_nom = '';
    public string $telephone   = '';
    public string $email       = '';
    public string $adresse     = '';
    public string $ifu         = '';
    public string $rccm        = '';
    public string $regime_imposition = '';
    public string $note        = '';

    /** Champs du formulaire, enregistrés tels quels (une chaîne vide devient null). */
    private const CHAMPS = ['nom', 'contact_nom', 'telephone', 'email', 'adresse', 'ifu', 'rccm', 'regime_imposition', 'note'];

    public function mount(int $partenaireId = 0): void
    {
        Gate::authorize('Initier Projet');

        if ($partenaireId) {
            $partenaire = Partenaire::findOrFail($partenaireId);
            $this->partenaireId = $partenaire->id;
            foreach (self::CHAMPS as $champ) {
                $this->{$champ} = (string) $partenaire->{$champ};
            }
        }
    }

    public function save(): void
    {
        Gate::authorize('Initier Projet');

        $this->validate([
            'nom'         => ['required', 'string', 'max:255',
                Rule::unique('partenaires', 'nom')->ignore($this->partenaireId ?: null)->whereNull('deleted_at')],
            'contact_nom' => ['nullable', 'string', 'max:255'],
            'telephone'   => ['nullable', 'string', 'max:50'],
            'email'       => ['nullable', 'email', 'max:255'],
            'adresse'     => ['nullable', 'string', 'max:1000'],
            'ifu'         => ['nullable', 'string', 'max:100'],
            'rccm'        => ['nullable', 'string', 'max:100'],
            'regime_imposition' => ['nullable', 'string', 'max:1000'],
            'note'        => ['nullable', 'string', 'max:2000'],
        ], [
            'nom.required' => 'Le nom du partenaire est obligatoire.',
            'nom.unique'   => 'Ce partenaire existe déjà.',
            'email.email'  => "L'adresse e-mail n'est pas valide.",
        ]);

        $data = [];
        foreach (self::CHAMPS as $champ) {
            $data[$champ] = trim($this->{$champ}) ?: null;
        }

        if ($this->partenaireId) {
            Partenaire::findOrFail($this->partenaireId)->update($data);
        } else {
            Partenaire::create($data);
        }

        $this->dispatch('partenaire-enregistre');
        $this->dispatch('notify', message: 'Partenaire enregistré.', type: 'success');
        $this->closeModal();
    }

    public static function modalMaxWidth(): string
    {
        return '2xl';
    }

    public function render()
    {
        return view('livewire.projets.modals.form-partenaire');
    }
}
