<?php

namespace App\Livewire\Personnel\Modals;

use App\Models\Employe;
use App\Services\Paie\CalculPaie;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use App\Services\Notifications\Alertes;

/**
 * Crée en une fois les paies brouillons de tous les employés actifs d'un type de rémunération.
 * Mensuels : un mois entier. Journaliers : une période libre (semaine, quinzaine, mois…).
 */
class PreparerPaie extends ModalComponent
{
    public string $type  = 'mensuel';
    public string $mois  = '';
    public string $debut = '';
    public string $fin   = '';

    /** Résultat affiché après préparation. */
    public ?array $resultat = null;

    public function mount(): void
    {
        Gate::authorize('Préparer Paie');
        $this->mois  = now()->format('Y-m');
        $this->debut = now()->startOfWeek()->toDateString();
        $this->fin   = now()->endOfWeek()->toDateString();
    }

    public function preparer(CalculPaie $calcul): void
    {
        Gate::authorize('Préparer Paie');

        $this->validate([
            'type'  => ['required', Rule::in(array_keys(Employe::TYPES))],
            'mois'  => ['required_if:type,mensuel', 'nullable', 'date_format:Y-m'],
            'debut' => ['required_if:type,journalier', 'nullable', 'date'],
            'fin'   => ['required_if:type,journalier', 'nullable', 'date', 'after_or_equal:debut'],
        ], [
            'mois.required_if'      => 'Choisissez le mois.',
            'debut.required_if'     => 'Choisissez le début de période.',
            'fin.required_if'       => 'Choisissez la fin de période.',
            'fin.after_or_equal'    => 'La fin doit suivre le début.',
        ]);

        if ($this->type === 'mensuel') {
            $debut = CarbonImmutable::createFromFormat('Y-m-d', $this->mois.'-01')->startOfDay();
            $fin   = $debut->endOfMonth()->startOfDay();
        } else {
            $debut = CarbonImmutable::parse($this->debut)->startOfDay();
            $fin   = CarbonImmutable::parse($this->fin)->startOfDay();
            if ($debut->diffInDays($fin) > 62) {
                $this->addError('fin', 'La période ne peut pas dépasser deux mois.');
                return;
            }
        }

        $employes = Employe::actifs()
            ->where('type_remuneration', $this->type)
            ->where(fn ($q) => $q->whereNull('date_embauche')->orWhereDate('date_embauche', '<=', $fin->toDateString()))
            ->orderBy('nom')->orderBy('prenom')
            ->get();

        $crees = 0;
        $ignores = [];
        foreach ($employes as $employe) {
            if ($calcul->chevauchement($employe->id, $debut, $fin)) {
                $ignores[] = $employe->nom_complet;
                continue;
            }
            $calcul->preparer($employe, $debut, $fin);
            $crees++;
        }

        $this->resultat = [
            'crees'   => $crees,
            'ignores' => $ignores,
            'aucun'   => $employes->isEmpty(),
            'periode' => $debut->format('d/m/Y').' → '.$fin->format('d/m/Y'),
        ];

        Alertes::paiesPreparees($crees, $this->resultat['periode']);

        $this->dispatch('paies-preparees');
    }

    public function render()
    {
        return view('livewire.personnel.modals.preparer-paie');
    }
}
