<?php

namespace App\Livewire\Caisses\Modals;

use App\Models\Depense;
use App\Models\Projet;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;

class CreateDepense extends ModalComponent
{
    use WithFileUploads;

    public string $motif        = '';
    public string $montant      = '';
    public string $beneficiaire = '';
    public string $note         = '';
    public $fichier             = null;

    /** Projet de rattachement (vide : dépense de l'activité quotidienne). */
    public string $projet_id = '';
    /** Ouvert depuis la fiche d'un projet : le projet n'est pas modifiable. */
    public bool $projetFixe = false;

    public function mount(?int $projetId = null): void
    {
        if ($projetId) {
            Gate::authorize('Initier Projet');
            $projet = Projet::findOrFail($projetId);

            if (! $projet->accepteDepenses()) {
                $this->dispatch('notify', message: Projet::MESSAGE_DEPENSES_FERMEES, type: 'error');
                $this->closeModal();
                return;
            }

            $this->projet_id  = (string) $projet->id;
            $this->projetFixe = true;
        }
    }

    public function removeFile(): void
    {
        $this->fichier = null;
    }

    public function create(): void
    {
        Gate::authorize('Créer Dépense');
        if ($this->projet_id !== '') {
            Gate::authorize('Initier Projet');
        }

        $this->validate([
            'motif'        => ['required', 'string', 'max:255'],
            'montant'      => ['required', 'numeric', 'min:1'],
            'beneficiaire' => ['nullable', 'string', 'max:255'],
            'note'         => ['nullable', 'string', 'max:1000'],
            'fichier'      => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            // Seul un projet en cours reçoit de nouvelles dépenses.
            'projet_id'    => ['nullable', Rule::exists('projets', 'id')->where('statut', 'en_cours')->whereNull('deleted_at')],
        ], [
            'motif.required'   => 'Le motif est obligatoire.',
            'montant.required' => 'Le montant est obligatoire.',
            'montant.min'      => 'Le montant doit être supérieur à 0.',
            'fichier.mimes'    => 'Le fichier doit être un PDF ou une image (jpg, jpeg, png).',
            'fichier.max'      => 'Le fichier ne doit pas dépasser 10 Mo.',
            'projet_id.exists' => Projet::MESSAGE_DEPENSES_FERMEES,
        ]);

        $depense = Depense::create([
            'projet_id'    => $this->projet_id !== '' ? (int) $this->projet_id : null,
            'user_id'      => auth()->id(),
            'montant'      => $this->montant,
            'motif'        => $this->motif,
            'beneficiaire' => $this->beneficiaire ?: null,
            'note'         => $this->note ?: null,
            'statut'       => 'edite',
        ]);

        if ($this->fichier) {
            $path = $this->fichier->storeAs(
                "files/depenses/{$depense->id}",
                $this->fichier->getClientOriginalName(),
                'local'
            );
            $depense->files()->create([
                'original_name' => $this->fichier->getClientOriginalName(),
                'path'          => $path,
                'mime_type'     => $this->fichier->getMimeType(),
                'size'          => $this->fichier->getSize(),
            ]);
        }

        $this->dispatch('depense-created');
        $this->reset();
        $this->closeModal();
    }

    public function render()
    {
        // Projets proposés au rattachement (seulement pour qui peut initier un projet).
        $projets = ! $this->projetFixe && Gate::allows('Initier Projet')
            ? Projet::where('statut', 'en_cours')->orderByDesc('date_debut')->get(['id', 'numero', 'nom'])
            : collect();

        return view('livewire.caisses.modals.create-depense', [
            'projets'      => $projets,
            'projetChoisi' => $this->projetFixe ? Projet::find($this->projet_id) : null,
        ]);
    }
}
