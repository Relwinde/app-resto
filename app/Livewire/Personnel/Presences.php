<?php

namespace App\Livewire\Personnel;

use App\Livewire\Concerns\Exportable;
use App\Models\Employe;
use App\Support\Export\Export;
use App\Support\Export\Tableau;
use App\Models\Presence;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Presences extends Component
{
    use Exportable;

    /** Statuts saisissables à la main ; « congé » vient d'une demande approuvée. */
    private const MANUELS = ['present', 'demi', 'absent'];

    #[Url]
    public string $date = '';

    public function mount(): void
    {
        Gate::authorize('Gérer Présences');
        $this->date = $this->jour()->toDateString();
    }

    public function pointer(int $employeId, string $statut): void
    {
        Gate::authorize('Gérer Présences');

        if (! in_array($statut, self::MANUELS, true) || ! $this->employes()->contains('id', $employeId)) {
            return;
        }

        $presence = Presence::firstOrNew(['employe_id' => $employeId, 'date' => $this->jour()->toDateString()]);
        if ($presence->statut === 'conge') {
            $this->dispatch('notify', message: 'Ce jour est couvert par un congé approuvé.', type: 'error');
            return;
        }

        $presence->fill(['statut' => $statut, 'saisi_par' => auth()->id()])->save();
    }

    public function effacer(int $employeId): void
    {
        Gate::authorize('Gérer Présences');

        Presence::where('employe_id', $employeId)
            ->whereDate('date', $this->jour()->toDateString())
            ->where('statut', '!=', 'conge')
            ->delete();
    }

    /** Pointe « présent » tous les employés actifs encore sans pointage ce jour-là. */
    public function toutPresent(): void
    {
        Gate::authorize('Gérer Présences');

        $jour        = $this->jour()->toDateString();
        $dejaPointes = Presence::whereDate('date', $jour)->pluck('employe_id');

        $nb = 0;
        foreach ($this->employes()->whereNotIn('id', $dejaPointes) as $employe) {
            Presence::create(['employe_id' => $employe->id, 'date' => $jour, 'statut' => 'present', 'saisi_par' => auth()->id()]);
            $nb++;
        }

        $this->dispatch('notify', message: "{$nb} employé(s) pointé(s) présent(s).", type: 'success');
    }

    public function render()
    {
        Gate::authorize('Gérer Présences');

        $jour      = $this->jour();
        $this->date = $jour->toDateString();
        $employes  = $this->employes();
        $pointages = Presence::whereDate('date', $jour->toDateString())->get()->keyBy('employe_id');

        // Récapitulatif du mois du jour choisi.
        $debutMois = $jour->startOfMonth();
        $finMois   = $jour->endOfMonth();
        $recap = Presence::query()
            ->whereBetween('date', [$debutMois->toDateString(), $finMois->toDateString()])
            ->selectRaw('employe_id, statut, COUNT(*) as nb')
            ->groupBy('employe_id', 'statut')
            ->get()
            ->groupBy('employe_id')
            ->map(fn ($lignes) => $lignes->pluck('nb', 'statut'));

        return view('livewire.personnel.presences', [
            'jour'       => $jour,
            'employes'   => $employes,
            'pointages'  => $pointages,
            'recap'      => $recap,
            'moisLibelle'=> ucfirst($debutMois->locale('fr')->translatedFormat('F Y')),
            'estAujourdhui' => $jour->isToday(),
            'pageHeader' => [
                'title'       => 'Présences',
                'subtitle'    => ucfirst($jour->locale('fr')->translatedFormat('l j F Y')),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Personnel'],
                    ['label' => 'Présences'],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Présences']);
    }

    /** Jour choisi, jamais dans le futur ; aujourd'hui par défaut ou si la date est invalide. */
    private function jour(): CarbonImmutable
    {
        try {
            $jour = $this->date !== '' ? CarbonImmutable::createFromFormat('Y-m-d', $this->date)->startOfDay() : null;
        } catch (\Throwable) {
            $jour = null;
        }

        return ($jour === null || $jour->isFuture()) ? CarbonImmutable::today() : $jour;
    }

    /** Employés actifs ce jour-là (embauchés au plus tard ce jour). */
    private function employes()
    {
        $jour = $this->jour()->toDateString();

        return Employe::actifs()
            ->where(fn ($q) => $q->whereNull('date_embauche')->orWhereDate('date_embauche', '<=', $jour))
            ->orderBy('nom')->orderBy('prenom')
            ->get();
    }

    /** Récapitulatif du mois du jour affiché : une ligne par employé actif ou pointé ce mois-là. */
    protected function export(): Export
    {
        Gate::authorize('Gérer Présences');

        $jour  = $this->jour();
        $debut = $jour->startOfMonth()->toDateString();
        $fin   = $jour->endOfMonth()->toDateString();

        $recap = Presence::query()
            ->whereBetween('date', [$debut, $fin])
            ->selectRaw('employe_id, statut, COUNT(*) as nb')
            ->groupBy('employe_id', 'statut')
            ->get()
            ->groupBy('employe_id')
            ->map(fn ($lignes) => $lignes->pluck('nb', 'statut'));

        $employes = Employe::withTrashed()
            ->where(fn ($q) => $q->whereIn('id', $recap->keys())->orWhere(fn ($a) => $a->where('statut', 'actif')->whereNull('deleted_at')))
            ->orderBy('nom')->orderBy('prenom')
            ->get();

        $lignes = $employes->map(function (Employe $e) use ($recap) {
            $nb = $recap->get($e->id, collect());
            $present = (int) ($nb['present'] ?? 0);
            $demi    = (int) ($nb['demi'] ?? 0);

            return [
                $e->matricule,
                $e->nom_complet,
                $e->poste,
                (float) $present,
                (float) $demi,
                (float) ($nb['absent'] ?? 0),
                (float) ($nb['conge'] ?? 0),
                $present + $demi / 2,
            ];
        });

        $mois = ucfirst($jour->locale('fr')->translatedFormat('F Y'));

        return new Export('Présences · '.$mois, [
            new Tableau([
                'Matricule'       => 'texte',
                'Employé'         => 'texte',
                'Poste'           => 'texte',
                'Présent'         => 'nombre',
                'Demi-journée'    => 'nombre',
                'Absent'          => 'nombre',
                'Congé'           => 'nombre',
                'Jours travaillés' => 'nombre',
            ], $lignes, sommer: ['Jours travaillés']),
        ], 'Récapitulatif du mois de '.$jour->locale('fr')->translatedFormat('F Y'));
    }
}
