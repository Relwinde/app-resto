<?php

namespace App\Livewire\Personnel;

use App\Models\Employe;
use App\Models\File;
use App\Models\Presence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class FicheEmploye extends Component
{
    public const ONGLETS = [
        'infos'     => 'Informations',
        'presences' => 'Présences',
        'conges'    => 'Congés',
        'avances'   => 'Avances',
        'paies'     => 'Paies',
        'documents' => 'Documents',
    ];

    public Employe $employe;

    #[Url]
    public string $onglet = 'infos';

    #[Url]
    public string $mois = '';

    public function mount(Employe $employe): void
    {
        Gate::authorize('Voir Personnel');
        $this->employe = $employe;
        $this->mois = $this->mois ?: now()->format('Y-m');
    }

    public function supprimerDocument(int $fileId): void
    {
        Gate::authorize('Modifier Employé');

        $file = $this->employe->files()->find($fileId);
        if ($file instanceof File) {
            Storage::disk('local')->delete($file->path);
            $file->delete();
            $this->dispatch('notify', message: 'Document supprimé.', type: 'success');
        }
    }

    #[On('employe-enregistre')]
    #[On('document-ajoute')]
    public function render()
    {
        Gate::authorize('Voir Personnel');

        if (! array_key_exists($this->onglet, self::ONGLETS)) {
            $this->onglet = 'infos';
        }

        $this->employe->refresh()->load('user');

        $donnees = match ($this->onglet) {
            'presences' => $this->presences(),
            'conges'    => ['conges' => $this->employe->conges()->latest('date_debut')->get()],
            'avances'   => ['avances' => $this->employe->avances()->with('paie')->latest('date')->get()],
            'paies'     => ['paies' => $this->employe->paies()->latest('periode_debut')->get()],
            'documents' => ['documents' => $this->employe->files()->latest()->get()],
            default     => [],
        };

        return view('livewire.personnel.fiche-employe', $donnees + [
            'onglets'    => self::ONGLETS,
            'pageHeader' => [
                'title'       => $this->employe->nom_complet,
                'subtitle'    => $this->employe->matricule.($this->employe->poste ? ' · '.$this->employe->poste : ''),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Employés', 'url' => route('personnel.employes')],
                    ['label' => $this->employe->nom_complet],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => $this->employe->nom_complet]);
    }

    /** Calendrier du mois choisi et totaux par statut. */
    private function presences(): array
    {
        try {
            $debut = CarbonImmutable::createFromFormat('Y-m-d', $this->mois.'-01')->startOfDay();
        } catch (\Throwable) {
            $debut = CarbonImmutable::now()->startOfMonth();
            $this->mois = $debut->format('Y-m');
        }
        $fin = $debut->endOfMonth();

        $pointages = $this->employe->presences()
            ->whereBetween('date', [$debut->toDateString(), $fin->toDateString()])
            ->get()
            ->keyBy(fn (Presence $p) => $p->date->toDateString());

        $jours = [];
        for ($jour = $debut; $jour->lte($fin); $jour = $jour->addDay()) {
            $jours[] = ['date' => $jour, 'presence' => $pointages[$jour->toDateString()] ?? null];
        }

        $totaux = [];
        foreach (Presence::STATUTS as $statut => [$libelle, $couleur]) {
            $totaux[$statut] = ['libelle' => $libelle, 'couleur' => $couleur, 'nb' => $pointages->where('statut', $statut)->count()];
        }

        return ['jours' => $jours, 'totaux' => $totaux, 'decalage' => $debut->dayOfWeekIso - 1];
    }
}
