<?php

namespace App\Livewire\Approvisionnements\Modals;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\ReglementApprovisionnement;
use App\Services\Approvisionnements\Reglements;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;
use RuntimeException;

/**
 * Règlement (total ou partiel) du reste dû d'un approvisionnement à crédit.
 * Espèces / Mobile Money : depuis la caisse active du même type ; virement / chèque : hors caisse.
 */
class ReglerApprovisionnement extends ModalComponent
{
    public int $approvisionnementId = 0;

    public string $montant       = '';
    public string $mode_paiement = 'especes';
    public string $reference     = '';
    public string $paye_le       = '';
    public string $note          = '';

    public function mount(int $approvisionnement): void
    {
        Gate::authorize('Régler Approvisionnement');

        $appro = Approvisionnement::findOrFail($approvisionnement);

        if ($appro->reste_a_payer <= 0) {
            $this->dispatch('notify', message: "L'approvisionnement {$appro->numero} est déjà payé.", type: 'info');
            $this->closeModal();
            return;
        }

        $this->approvisionnementId = $appro->id;
        // Franc CFA sans centimes : reste arrondi au franc supérieur (939 999,88 → 940 000).
        $this->montant             = (string) (int) Reglements::resteArrondi($appro);
        $this->paye_le             = today()->toDateString();

        // Sans session ouverte, seuls les règlements hors caisse sont possibles.
        if (! Caisse::sessionOuverte()) {
            $this->mode_paiement = 'virement';
        }
    }

    public function regler(Reglements $reglements): void
    {
        Gate::authorize('Régler Approvisionnement');

        $appro    = Approvisionnement::findOrFail($this->approvisionnementId);
        $enCaisse = in_array($this->mode_paiement, ReglementApprovisionnement::MODES_CAISSE, true);
        $maximum  = Reglements::resteArrondi($appro);

        $this->validate([
            'montant'       => ['required', 'numeric', 'gt:0', 'max:'.$maximum],
            'mode_paiement' => ['required', Rule::in(array_keys(ReglementApprovisionnement::MODES))],
            'reference'     => ['nullable', 'string', 'max:100'],
            'paye_le'       => [$enCaisse ? 'nullable' : 'required', 'date', 'before_or_equal:today'],
            'note'          => ['nullable', 'string', 'max:500'],
        ], [
            'montant.required'        => 'Indiquez le montant.',
            'montant.gt'              => 'Le montant doit être supérieur à 0.',
            'montant.max'             => 'Le montant dépasse le reste à payer ('.number_format($maximum, 0, ',', ' ').' FCFA).',
            'paye_le.required'        => 'Indiquez la date du règlement.',
            'paye_le.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ]);

        try {
            if ($enCaisse) {
                $caisse = Caisse::where('type', $this->mode_paiement)->where('statut', 'active')->first()
                    ?? throw new RuntimeException('Aucune caisse '.ReglementApprovisionnement::MODES[$this->mode_paiement].' active.');

                $reglements->depuisCaisse($appro, (float) $this->montant, $caisse, trim($this->note) ?: null);
            } else {
                $reglements->horsCaisse($appro, (float) $this->montant, $this->mode_paiement, trim($this->reference) ?: null, $this->paye_le, trim($this->note) ?: null);
            }
        } catch (RuntimeException $e) {
            $this->addError('montant', $e->getMessage());
            return;
        }

        $appro->refresh();
        $message = $appro->reste_a_payer > 0
            ? "Règlement enregistré. Reste à payer sur {$appro->numero} : ".number_format($appro->reste_a_payer, 0, ',', ' ').' FCFA.'
            : "Approvisionnement {$appro->numero} soldé.";

        $this->dispatch('approvisionnement-regle');
        $this->dispatch('notify', message: $message, type: 'success');
        $this->closeModal();
    }

    public function render()
    {
        $appro = Approvisionnement::with('fournisseur:id,name')->find($this->approvisionnementId);

        return view('livewire.approvisionnements.modals.regler-approvisionnement', [
            'appro'          => $appro,
            'caisses'        => Caisse::where('statut', 'active')->get(['id', 'nom', 'type', 'solde_actuel'])->keyBy('type'),
            'sessionOuverte' => Caisse::sessionOuverte(),
        ]);
    }
}
