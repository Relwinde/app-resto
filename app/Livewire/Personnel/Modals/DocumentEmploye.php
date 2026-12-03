<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Employe;
use Illuminate\Support\Facades\Gate;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;

class DocumentEmploye extends ModalComponent
{
    use WithFileUploads;

    public int $employeId = 0;
    public $fichier = null;

    public function mount(int $employeId): void
    {
        Gate::authorize('Modifier Employé');
        $this->employeId = Employe::findOrFail($employeId)->id;
    }

    public function attach(): void
    {
        Gate::authorize('Modifier Employé');

        $this->validate([
            'fichier' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'fichier.required' => 'Veuillez sélectionner un fichier.',
            'fichier.mimes'    => 'Le fichier doit être un PDF ou une image (jpg, jpeg, png).',
            'fichier.max'      => 'Le fichier ne doit pas dépasser 10 Mo.',
        ]);

        $employe = Employe::findOrFail($this->employeId);

        $nom  = $this->fichier->getClientOriginalName();
        $path = $this->fichier->storeAs("files/employes/{$employe->id}", now()->format('YmdHis').'-'.$nom, 'local');

        $employe->files()->create([
            'original_name' => $nom,
            'path'          => $path,
            'mime_type'     => $this->fichier->getMimeType(),
            'size'          => $this->fichier->getSize(),
        ]);

        $this->dispatch('document-ajoute');
        $this->dispatch('notify', message: 'Document ajouté.', type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        return view('livewire.personnel.modals.document-employe', [
            'employe' => Employe::find($this->employeId),
        ]);
    }
}
