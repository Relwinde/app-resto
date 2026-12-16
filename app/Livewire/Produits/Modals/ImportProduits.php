<?php

namespace App\Livewire\Produits\Modals;

use App\Support\Import\FichierInvalide;
use App\Support\Import\ImportProduits as Import;
use Illuminate\Support\Facades\Gate;
use Livewire\WithFileUploads;
use LivewireUI\Modal\ModalComponent;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportProduits extends ModalComponent
{
    use WithFileUploads;

    /** Nombre maximum d'erreurs et d'avertissements affichés dans l'aperçu. */
    private const AFFICHES = 100;

    public $fichier = null;

    /** Résumé de l'analyse affiché avant de confirmer (null tant qu'aucun fichier valide n'est déposé). */
    public ?array $apercu = null;

    public function mount(): void
    {
        Gate::authorize('Créer Produit');
    }

    public function render()
    {
        return view('livewire.produits.modals.import-produits', [
            'colonnes' => Import::COLONNES,
        ]);
    }

    public function telechargerModele(): StreamedResponse
    {
        Gate::authorize('Créer Produit');

        return Import::modele();
    }

    public function updatedFichier(): void
    {
        $this->apercu = null;

        $analyse = $this->analyser();
        if ($analyse === null) {
            return;
        }

        $valides = array_merge(
            array_map(fn ($l) => $l + ['action' => 'creation'], $analyse['creations']),
            array_map(fn ($l) => $l + ['action' => 'mise_a_jour'], $analyse['mises_a_jour']),
        );
        usort($valides, fn ($a, $b) => $a['ligne'] <=> $b['ligne']);

        $this->apercu = [
            'creations'         => count($analyse['creations']),
            'mises_a_jour'      => count($analyse['mises_a_jour']),
            'nb_erreurs'        => count($analyse['erreurs']),
            'erreurs'           => array_slice($analyse['erreurs'], 0, self::AFFICHES),
            'nb_avertissements' => count($analyse['avertissements']),
            'avertissements'    => array_slice($analyse['avertissements'], 0, self::AFFICHES),
            'exemples'          => array_map(fn ($l) => [
                'ligne'      => $l['ligne'],
                'nom'        => $l['nom'],
                'action'     => $l['action'],
                'categorie'  => $l['categorie_a_creer'] ?? null,
                'prix_vente' => $l['donnees']['prix_vente'] ?? null,
                'stock'      => $l['stock_initial'],
            ], array_slice($valides, 0, 10)),
        ];
    }

    public function retirerFichier(): void
    {
        $this->reset('fichier', 'apercu');
        $this->resetErrorBag();
    }

    public function importer(): void
    {
        Gate::authorize('Créer Produit');

        // Le fichier est relu et ré-analysé ici : l'aperçu côté navigateur ne fait pas foi.
        $analyse = $this->analyser();
        if ($analyse === null) {
            return;
        }

        if ($analyse['creations'] === [] && $analyse['mises_a_jour'] === []) {
            $this->addError('fichier', 'Aucune ligne valide à importer.');
            return;
        }

        $total = Import::importer($analyse);

        $message = collect([
            $total['crees'] ? $total['crees'].' produit(s) créé(s)' : null,
            $total['mis_a_jour'] ? $total['mis_a_jour'].' mis à jour' : null,
            $total['categories'] ? $total['categories'].' catégorie(s) créée(s)' : null,
            $analyse['erreurs'] ? count($analyse['erreurs']).' ligne(s) ignorée(s)' : null,
        ])->filter()->implode(', ');

        $this->dispatch('produit-created');
        $this->dispatch('notify', message: "Import terminé : {$message}.", type: 'success');
        $this->reset();
        $this->closeModal();
    }

    /** Valide le fichier déposé, le lit et l'analyse ; null (avec l'erreur affichée) s'il est illisible. */
    private function analyser(): ?array
    {
        $this->resetErrorBag();

        $this->validate(
            ['fichier' => ['required', 'file', 'extensions:xlsx,csv,txt', 'max:5120']],
            [
                'fichier.required'   => 'Choisissez un fichier.',
                'fichier.extensions' => 'Le fichier doit être un fichier Excel (.xlsx) ou CSV.',
                'fichier.max'        => 'Le fichier ne doit pas dépasser 5 Mo.',
            ]
        );

        try {
            $contenu = Import::lire($this->fichier->getRealPath(), $this->fichier->getClientOriginalExtension());
        } catch (FichierInvalide $e) {
            $this->addError('fichier', $e->getMessage());
            return null;
        }

        if ($contenu['lignes'] === []) {
            $this->addError('fichier', 'Le fichier ne contient aucun produit sous la ligne d\'en-têtes.');
            return null;
        }

        return Import::analyser($contenu, Gate::allows('Modifier Produit'), Gate::allows('Créer Catégorie'));
    }
}
