<?php

namespace App\Livewire\Approvisionnements\Modals;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;
use App\Services\Approvisionnements\Reglements;
use App\Services\Notifications\Alertes;
use RuntimeException;

class CreateApprovisionnement extends ModalComponent
{
    use WithFileUploads;

    public $fournisseur_id = '';
    public $caisse_id      = '';
    public $note           = '';
    public $fichier        = null;

    /** « comptant » : total payé depuis une caisse ; « credit » : acompte facultatif, le reste se règle plus tard. */
    public string $paiement = 'comptant';
    public $date_echeance   = '';
    public $acompte         = '';

    public array $lignes = [];

    /**
     * $produits : ids cochés dans la liste des produits, une ligne pré-remplie par produit approvisionnable.
     * Sans session de caisse ouverte, seul un approvisionnement à crédit sans acompte est possible.
     */
    public function mount(array $produits = []): void
    {
        if (! Caisse::sessionOuverte()) {
            $this->paiement = 'credit';
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $produits))));
        if ($ids !== []) {
            $approvisionnables = Product::whereKey($ids)->where('is_suppliable', true)->orderBy('name')->pluck('id');

            foreach ($approvisionnables as $id) {
                $this->ajouterLigne();
                $this->lignes[array_key_last($this->lignes)]['product_id'] = $id;
            }

            $ignores = count($ids) - $approvisionnables->count();
            if ($ignores > 0) {
                $this->dispatch('notify', type: 'warning', message: $ignores > 1
                    ? "{$ignores} produits non approvisionnables ont été ignorés."
                    : '1 produit non approvisionnable a été ignoré.');
            }
        }

        if ($this->lignes === []) {
            $this->ajouterLigne();
        }
    }

    public function render()
    {
        return view('livewire.approvisionnements.modals.create-approvisionnement', [
            'produits'     => Product::where('is_suppliable', true)->orderBy('name')->get(),
            'fournisseurs' => Fournisseur::orderBy('name')->get(),
            'caisses'      => Caisse::where('statut', 'active')->orderBy('nom')->get(),
            'sessionOuverte' => Caisse::sessionOuverte(),
        ]);
    }

    #[On('fournisseur-created')]
    public function fournisseurCree(int $id): void
    {
        $this->fournisseur_id = $id;
    }

    #[On('produit-created')]
    public function produitCree(int $id): void
    {
        $produit = Product::find($id);

        if (! $produit) {
            return;
        }

        if (! $produit->is_suppliable) {
            $this->dispatch('notify', message: "Le produit « {$produit->name} » a été créé mais n'est pas approvisionnable.", type: 'warning');
            return;
        }

        // Remplit la première ligne vide, sinon ajoute une ligne
        foreach ($this->lignes as $index => $ligne) {
            if (($ligne['product_id'] ?? '') === '') {
                $this->lignes[$index]['product_id'] = $produit->id;
                return;
            }
        }

        $this->ajouterLigne();
        $this->lignes[array_key_last($this->lignes)]['product_id'] = $produit->id;
    }

    public function removeFile(): void
    {
        $this->fichier = null;
    }

    public function ajouterLigne(): void
    {
        $this->lignes[] = [
            'product_id'      => '',
            'quantite'        => '',
            'prix_achat'      => '',
            'date_peremption' => '',
            'numero_lot'      => '',
        ];
    }

    public function retirerLigne(int $index): void
    {
        unset($this->lignes[$index]);
        $this->lignes = array_values($this->lignes);
    }

    public function getMontantTotalProperty(): float
    {
        return round(
            collect($this->lignes)->sum(fn ($ligne) => (float) ($ligne['prix_achat'] ?: 0)),
            2
        );
    }

    /** Montant payé à l'enregistrement : le total au comptant, l'acompte à crédit. */
    public function getMontantPayeMaintenantProperty(): float
    {
        return $this->paiement === 'comptant'
            ? $this->montantTotal
            : round(max(0, (float) ($this->acompte ?: 0)), 2);
    }

    public function create(Reglements $reglements): void
    {
        Gate::authorize('Créer Approvisionnement');

        $credit       = $this->paiement === 'credit';
        $montantTotal = $this->montantTotal;

        $this->validate(
            [
                'paiement'                     => ['required', 'in:comptant,credit'],
                // À crédit, le fournisseur est indispensable pour suivre la dette.
                'fournisseur_id'               => [$credit ? 'required' : 'nullable', 'exists:fournisseurs,id'],
                'date_echeance'                => ['nullable', 'date', 'after_or_equal:today'],
                'acompte'                      => ['nullable', 'integer', 'min:0', 'max:'.$montantTotal],
                // Caisse : au comptant, ou pour verser un acompte.
                'caisse_id'                    => [$this->montantPayeMaintenant > 0 ? 'required' : 'nullable', 'exists:caisses,id'],
                'note'                         => ['nullable', 'string', 'max:500'],
                'fichier'                      => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
                'lignes'                       => ['required', 'array', 'min:1'],
                'lignes.*.product_id'          => ['required', 'exists:products,id'],
                'lignes.*.quantite'            => ['required', 'numeric', 'min:0.01'],
                // Francs entiers : le franc CFA n'a pas de centimes.
                'lignes.*.prix_achat'          => ['required', 'integer', 'min:1'],
                'lignes.*.date_peremption'     => ['nullable', 'date'],
                'lignes.*.numero_lot'          => ['nullable', 'string', 'max:100'],
            ],
            [
                'caisse_id.required'            => 'La caisse à débiter est obligatoire.',
                'fournisseur_id.required'       => 'Le fournisseur est obligatoire pour un approvisionnement à crédit.',
                'date_echeance.after_or_equal'  => "L'échéance ne peut pas être passée.",
                'acompte.max'                   => "L'acompte ne peut pas dépasser le montant total.",
                'acompte.integer'               => "L'acompte doit être un nombre entier de francs (sans centimes).",
                'fichier.required'               => 'Un fichier joint (bon de livraison ou facture) est obligatoire.',
                'fichier.mimes'                  => 'Le fichier doit être un PDF ou une image (jpg, jpeg, png).',
                'fichier.max'                    => 'Le fichier ne doit pas dépasser 10 Mo.',
                'lignes.required'                => 'Ajoutez au moins un produit.',
                'lignes.min'                     => 'Ajoutez au moins un produit.',
                'lignes.*.product_id.required'   => 'Le produit est obligatoire.',
                'lignes.*.product_id.exists'     => 'Produit invalide.',
                'lignes.*.quantite.required'     => 'La quantité est obligatoire.',
                'lignes.*.quantite.min'          => 'La quantité doit être supérieure à 0.',
                'lignes.*.prix_achat.required'   => 'Le prix total est obligatoire.',
                'lignes.*.prix_achat.min'        => 'Le prix total doit être supérieur à 0.',
                'lignes.*.prix_achat.integer'    => 'Le prix total doit être un nombre entier de francs (sans centimes).',
            ]
        );

        // Paiement immédiat (comptant ou acompte) : session et solde vérifiés avant toute écriture.
        $aPayer = $this->montantPayeMaintenant;
        $caisse = $aPayer > 0 ? Caisse::findOrFail($this->caisse_id) : null;

        if ($caisse && ! Caisse::sessionOuverte()) {
            $this->addError('caisse_id', 'Aucune session de caisse ouverte : enregistrez-le à crédit sans acompte, ou ouvrez une session.');
            return;
        }
        if ($caisse && $aPayer > (float) $caisse->solde_actuel) {
            $this->addError(
                'caisse_id',
                'Solde insuffisant dans la caisse « ' . $caisse->nom . ' » ('
                    . number_format($caisse->solde_actuel, 0, ',', ' ') . ' FCFA disponible).'
            );
            return;
        }

        try {
            $approvisionnement = DB::transaction(function () use ($caisse, $montantTotal, $aPayer, $credit, $reglements) {
                $approvisionnement = Approvisionnement::create([
                    'numero'            => Approvisionnement::genererNumero(),
                    'fournisseur_id'    => $this->fournisseur_id ?: null,
                    'caisse_id'         => $caisse?->id,
                    'session_caisse_id' => $caisse?->sessionActive()?->id,
                    'user_id'           => auth()->id(),
                    'montant_total'     => $montantTotal,
                    'montant_paye'      => 0,
                    'date_echeance'     => $credit && $this->date_echeance ? $this->date_echeance : null,
                    'note'              => $this->note ?: null,
                ]);

                foreach ($this->lignes as $ligne) {
                    StockMovement::create([
                        'approvisionnement_id' => $approvisionnement->id,
                        'product_id'           => $ligne['product_id'],
                        'fournisseur_id'       => $this->fournisseur_id ?: null,
                        'caisse_id'            => $caisse?->id,
                        'quantite'             => $ligne['quantite'],
                        'prix_achat'           => $ligne['prix_achat'] ?: null,
                        'date_peremption'      => $ligne['date_peremption'] ?: null,
                        'numero_lot'           => $ligne['numero_lot'] ?: null,
                        'note'                 => $this->note ?: null,
                    ]);
                }

                if ($this->fichier) {
                    $path = $this->fichier->storeAs(
                        "files/approvisionnements/{$approvisionnement->id}",
                        $this->fichier->getClientOriginalName(),
                        'local'
                    );
                    $approvisionnement->files()->create([
                        'original_name' => $this->fichier->getClientOriginalName(),
                        'path'          => $path,
                        'mime_type'     => $this->fichier->getMimeType(),
                        'size'          => $this->fichier->getSize(),
                    ]);
                }

                // Comptant : un règlement du total ; à crédit : l'acompte éventuel.
                if ($caisse && $aPayer > 0) {
                    $reglements->depuisCaisse($approvisionnement, $aPayer, $caisse, $approvisionnement->note);
                }

                return $approvisionnement->refresh();
            });
        } catch (RuntimeException $e) {
            $this->addError('caisse_id', $e->getMessage());
            return;
        }

        Alertes::approvisionnementEnregistre($approvisionnement);
        Alertes::verifierStock(array_column($this->lignes, 'product_id'));

        $this->dispatch('notify', message: "Approvisionnement {$approvisionnement->numero} enregistré.", type: 'success');
        $this->dispatch('approvisionnement-created');
        $this->reset();
        $this->closeModal();
    }
}
