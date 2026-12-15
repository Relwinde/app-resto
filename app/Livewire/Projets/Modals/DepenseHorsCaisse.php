<?php

namespace App\Livewire\Projets\Modals;

use App\Models\Depense;
use App\Models\Facture;
use App\Models\Projet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

/**
 * Dépense de projet réglée hors caisse (virement, chèque, payée par un tiers…) :
 * enregistrée directement comme payée, sans mouvement ni effet sur les soldes de caisse.
 */
class DepenseHorsCaisse extends ModalComponent
{
    use WithFileUploads;

    public int $projetId = 0;

    public string $motif         = '';
    public string $montant       = '';
    public string $beneficiaire  = '';
    public string $mode_paiement = 'virement';
    public string $reference     = '';
    public string $paye_le       = '';
    public string $note          = '';
    public $fichier              = null;

    public function mount(int $projetId): void
    {
        $this->autoriser();
        $projet = Projet::findOrFail($projetId);

        if (! $projet->accepteDepenses()) {
            $this->dispatch('notify', message: Projet::MESSAGE_DEPENSES_FERMEES, type: 'error');
            $this->closeModal();
            return;
        }

        $this->projetId = $projet->id;
        $this->paye_le  = today()->toDateString();
    }

    public function save(): void
    {
        $this->autoriser();

        // Le projet a pu être terminé pendant la saisie.
        $projet = Projet::findOrFail($this->projetId);
        if (! $projet->accepteDepenses()) {
            $this->dispatch('notify', message: Projet::MESSAGE_DEPENSES_FERMEES, type: 'error');
            $this->closeModal();
            return;
        }

        $this->validate([
            'motif'         => ['required', 'string', 'max:255'],
            'montant'       => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'beneficiaire'  => ['nullable', 'string', 'max:255'],
            'mode_paiement' => ['required', Rule::in(array_keys(Facture::MODES))],
            'reference'     => ['nullable', 'string', 'max:255'],
            'paye_le'       => ['required', 'date', 'before_or_equal:today'],
            'note'          => ['nullable', 'string', 'max:1000'],
            'fichier'       => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'motif.required'          => 'Le motif est obligatoire.',
            'montant.required'        => 'Le montant est obligatoire.',
            'montant.gt'              => 'Le montant doit être supérieur à 0.',
            'paye_le.before_or_equal' => 'La date de paiement ne peut pas être dans le futur.',
            'fichier.mimes'           => 'Le fichier doit être un PDF ou une image (jpg, jpeg, png).',
            'fichier.max'             => 'Le fichier ne doit pas dépasser 10 Mo.',
        ]);

        $depense = DB::transaction(function () use ($projet) {
            $depense = Depense::create([
                'projet_id'     => $projet->id,
                'user_id'       => auth()->id(),
                'montant'       => $this->montant,
                'motif'         => trim($this->motif),
                'beneficiaire'  => trim($this->beneficiaire) ?: null,
                'note'          => trim($this->note) ?: null,
                'statut'        => 'paye',
                'hors_caisse'   => true,
                'mode_paiement' => $this->mode_paiement,
                'reference'     => trim($this->reference) ?: null,
                'paye_par'      => auth()->id(),
                'paye_le'       => $this->paye_le,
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

            return $depense;
        });

        Alertes::depenseHorsCaisse($depense, $projet);

        $this->dispatch('depense-hors-caisse');
        $this->dispatch('notify', message: 'Dépense enregistrée.', type: 'success');
        $this->closeModal();
    }

    public function removeFile(): void
    {
        $this->fichier = null;
    }

    public function render()
    {
        return view('livewire.projets.modals.depense-hors-caisse', [
            'projet' => Projet::find($this->projetId),
        ]);
    }

    private function autoriser(): void
    {
        Gate::authorize('Initier Projet');
        Gate::authorize('Payer Dépense');
    }
}
