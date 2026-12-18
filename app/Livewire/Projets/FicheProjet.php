<?php

namespace App\Livewire\Projets;

use App\Models\Facture;
use App\Models\Projet;
use App\Services\Projets\Facturation;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\Component;
use RuntimeException;
use App\Services\Notifications\Alertes;

/**
 * Fiche d'un projet : bilan, dépenses rattachées et facture.
 * « Initier Projet » gère le projet et ses dépenses ; « Facturer Projet » gère la facture.
 */
class FicheProjet extends Component
{
    public Projet $projet;

    // En-tête de la facture en brouillon
    public string $objet         = '';
    public string $taux_tva      = '';
    public string $date_echeance = '';
    public string $note_facture  = '';
    public string $date_emission = '';

    // Nouvelle ligne de facture
    public string $ligneDesignation = '';
    public string $ligneQuantite    = '1';
    public string $lignePrix        = '';

    // Ligne de facture en cours de modification (null : aucune)
    public ?int $ligneEditee       = null;
    public string $editDesignation = '';
    public string $editQuantite    = '';
    public string $editPrix        = '';

    public function mount(Projet $projet): void
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);

        $this->projet        = $projet;
        $this->date_emission = today()->toDateString();
        $this->chargerEntete();
    }

    // ── Projet ──────────────────────────────────────────────────────────────

    public function terminer(): void
    {
        Gate::authorize('Initier Projet');
        $this->action(function () {
            $this->exigerStatut('en_cours', 'Seul un projet en cours peut être terminé.');
            $this->projet->update(['statut' => 'termine', 'date_fin' => $this->projet->date_fin ?? today()]);
            Alertes::projetTermine($this->projet);
        }, 'Projet terminé.');
    }

    public function reouvrir(): void
    {
        Gate::authorize('Initier Projet');
        $this->action(function () {
            $this->exigerStatut('termine', 'Seul un projet terminé peut être rouvert.');
            $this->projet->update(['statut' => 'en_cours']);
        }, 'Projet rouvert.');
    }

    public function annulerProjet(Facturation $facturation): void
    {
        Gate::authorize('Initier Projet');
        $this->action(function () use ($facturation) {
            if ($this->projet->refresh()->statut === 'annule') {
                throw new RuntimeException('Ce projet est déjà annulé.');
            }

            $facture = $this->projet->factureActive;
            if ($facture && ! $facture->estBrouillon()) {
                throw new RuntimeException('Ce projet a une facture émise ou réglée : annulez d\'abord la facture (si elle n\'est pas réglée).');
            }
            if ($facture) {
                $facturation->annuler($facture);
            }

            $this->projet->update(['statut' => 'annule']);
            Alertes::projetAnnule($this->projet);
        }, 'Projet annulé.');
    }

    // ── Facture ─────────────────────────────────────────────────────────────

    public function creerFacture(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');
        $this->action(function () use ($facturation) {
            $facturation->creerBrouillon($this->projet);
            $this->chargerEntete();
        }, 'Facture créée en brouillon : ajoutez les lignes, puis émettez-la.');
    }

    public function enregistrerEntete(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');
        $this->validerEntete();
        $this->action(fn () => $facturation->modifierEntete($this->factureBrouillon(), $this->entete()), 'Facture enregistrée.');
    }

    public function ajouterLigne(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');

        $this->validerLigne('ligneDesignation', 'ligneQuantite', 'lignePrix');

        $this->action(function () use ($facturation) {
            $facturation->ajouterLigne(
                $this->factureBrouillon(),
                trim($this->ligneDesignation),
                (float) $this->ligneQuantite,
                (float) $this->lignePrix,
            );
            $this->reset('ligneDesignation', 'lignePrix');
            $this->ligneQuantite = '1';
        });
    }

    /** Passe une ligne en modification : ses valeurs sont chargées dans les champs de la ligne. */
    public function editerLigne(int $ligneId): void
    {
        Gate::authorize('Facturer Projet');
        $this->action(function () use ($ligneId) {
            $ligne = $this->factureBrouillon()->lignes()->whereKey($ligneId)->first()
                ?? throw new RuntimeException('Cette ligne n\'existe plus.');

            $this->ligneEditee     = $ligne->id;
            $this->editDesignation = (string) $ligne->designation;
            $this->editQuantite    = (string) (float) $ligne->quantite;
            $this->editPrix        = (string) (float) $ligne->prix_unitaire;
            $this->resetErrorBag();
        });
    }

    public function annulerEdition(): void
    {
        $this->ligneEditee = null;
        $this->resetErrorBag(['editDesignation', 'editQuantite', 'editPrix']);
    }

    public function enregistrerLigne(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');

        if ($this->ligneEditee === null) {
            return;
        }

        $this->validerLigne('editDesignation', 'editQuantite', 'editPrix');

        $this->action(function () use ($facturation) {
            $facturation->modifierLigne(
                $this->factureBrouillon(),
                $this->ligneEditee,
                trim($this->editDesignation),
                (float) $this->editQuantite,
                (float) $this->editPrix,
            );
            $this->ligneEditee = null;
        }, 'Ligne modifiée.');
    }

    public function supprimerLigne(int $ligneId, Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');
        $this->action(function () use ($facturation, $ligneId) {
            $facturation->supprimerLigne($this->factureBrouillon(), $ligneId);
            if ($this->ligneEditee === $ligneId) {
                $this->annulerEdition();
            }
        });
    }

    public function emettre(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');
        $this->validerEntete();
        $this->validate(['date_emission' => ['required', 'date']], ['date_emission.required' => "Indiquez la date d'émission."]);

        $this->action(function () use ($facturation) {
            $facture = $this->factureBrouillon();
            $facturation->modifierEntete($facture, $this->entete());
            $facturation->emettre($facture, $this->date_emission);
            $this->ligneEditee = null;
            Alertes::factureEmise($facture->refresh());
        }, 'Facture émise.');
    }

    public function annulerFacture(Facturation $facturation): void
    {
        Gate::authorize('Facturer Projet');
        $this->action(function () use ($facturation) {
            $facture = $this->projet->factureActive ?? throw new RuntimeException('Aucune facture à annuler.');
            $facturation->annuler($facture);
            $this->ligneEditee = null;
            $this->chargerEntete();
        }, 'Facture annulée.');
    }

    #[On('depense-created')]
    #[On('depense-hors-caisse')]
    #[On('facture-reglee')]
    #[On('projet-enregistre')]
    public function render()
    {
        abort_unless(Gate::any(['Initier Projet', 'Facturer Projet']), 403);

        $this->projet->refresh()->load(['partenaire', 'creePar:id,name']);

        $facture = $this->projet->factureActive()
            ->with(['lignes', 'emisePar:id,name', 'payePar:id,name', 'caisse:id,nom'])
            ->first();

        return view('livewire.projets.fiche-projet', [
            'facture'   => $facture,
            'annulees'  => $this->projet->factures()->where('statut', 'annulee')->whereNotNull('numero')->orderByDesc('id')->get(['id', 'numero', 'total_ttc']),
            'depenses'  => $this->projet->depenses()
                ->with(['user:id,name', 'caisse:id,nom', 'payePar:id,name', 'files'])
                ->orderByDesc('created_at')->orderByDesc('id')
                ->get(),
            'bilan'      => $this->projet->bilan(),
            'pageHeader' => [
                'title'       => $this->projet->nom,
                'subtitle'    => $this->projet->numero.' · '.($this->projet->partenaire?->nom ?? ''),
                'breadcrumbs' => [
                    ['label' => 'Accueil', 'url' => route('dashboard')],
                    ['label' => 'Projets', 'url' => route('projets.index')],
                    ['label' => $this->projet->numero],
                ],
            ],
        ])->layout('components.layouts.app', ['title' => 'Projet '.$this->projet->numero]);
    }

    /** Recharge les champs d'en-tête depuis la facture en brouillon (ou les vide). */
    private function chargerEntete(): void
    {
        $facture = $this->projet->factureActive()->first();

        $this->objet         = (string) ($facture?->objet ?? '');
        $this->taux_tva      = $facture ? (string) (float) $facture->taux_tva : '';
        $this->date_echeance = (string) $facture?->date_echeance?->toDateString();
        $this->note_facture  = (string) ($facture?->note ?? '');
        $this->resetErrorBag();
    }

    private function validerEntete(): void
    {
        $this->validate([
            'objet'         => ['required', 'string', 'max:255'],
            'taux_tva'      => ['required', 'numeric', 'min:0', 'max:100'],
            'date_echeance' => ['nullable', 'date'],
            'note_facture'  => ['nullable', 'string', 'max:2000'],
        ], [
            'objet.required'    => "Indiquez l'objet de la facture.",
            'taux_tva.required' => 'Indiquez le taux de TVA (0 si non applicable).',
            'taux_tva.max'      => 'Le taux de TVA ne peut pas dépasser 100 %.',
        ]);
    }

    /** Règles d'une ligne de facture, communes à l'ajout et à la modification (noms des champs en paramètres). */
    private function validerLigne(string $designation, string $quantite, string $prix): void
    {
        $this->validate([
            $designation => ['required', 'string', 'max:255'],
            $quantite    => ['required', 'numeric', 'gt:0', 'max:99999999'],
            $prix        => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ], [
            "{$designation}.required" => 'Indiquez la désignation.',
            "{$quantite}.required"    => 'Indiquez la quantité.',
            "{$quantite}.gt"          => 'La quantité doit être supérieure à 0.',
            "{$prix}.required"        => 'Indiquez le prix unitaire.',
        ]);
    }

    private function entete(): array
    {
        return [
            'objet'         => trim($this->objet),
            'taux_tva'      => $this->taux_tva,
            'date_echeance' => $this->date_echeance ?: null,
            'note'          => trim($this->note_facture) ?: null,
        ];
    }

    private function factureBrouillon(): Facture
    {
        $facture = $this->projet->factureActive()->first();

        if (! $facture || ! $facture->estBrouillon()) {
            throw new RuntimeException("Cette facture n'est plus modifiable.");
        }

        return $facture;
    }

    private function exigerStatut(string $statut, string $message): void
    {
        if ($this->projet->refresh()->statut !== $statut) {
            throw new RuntimeException($message);
        }
    }

    /** Exécute une action métier et affiche son message, ou l'erreur métier rencontrée. */
    private function action(callable $faire, ?string $succes = null): void
    {
        try {
            $faire();
            if ($succes) {
                $this->dispatch('notify', message: $succes, type: 'success');
            }
        } catch (RuntimeException $e) {
            $this->dispatch('notify', message: $e->getMessage(), type: 'error');
        }
    }
}
