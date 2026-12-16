<?php

namespace App\Support\Import;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Notifications\Alertes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import d'une liste de produits depuis un fichier Excel (.xlsx) ou CSV.
 *
 * Trois temps : lire() le fichier, analyser() chaque ligne sans rien écrire (aperçu),
 * puis importer() les lignes valides. Une ligne en erreur est ignorée, les autres sont importées.
 * Un produit déjà existant (même nom) est mis à jour avec les colonnes présentes dans le fichier.
 */
final class ImportProduits
{
    public const MAX_LIGNES = 2000;

    /** Colonnes du modèle, dans l'ordre : champ => libellé. */
    public const COLONNES = [
        'name'          => 'Nom',
        'categorie'     => 'Catégorie',
        'unite'         => 'Unité',
        'prix_vente'    => 'Prix de vente',
        'prix_achat'    => "Prix d'achat",
        'is_suppliable' => 'Approvisionnable',
        'seuil_alerte'  => "Seuil d'alerte",
        'stock_initial' => 'Stock initial',
    ];

    /** En-tête (Str::slug) => champ. Les alias permettent de ré-importer l'export de la page Produits. */
    private const ENTETES = [
        'nom'              => 'name',
        'produit'          => 'name',
        'nom-du-produit'   => 'name',
        'categorie'        => 'categorie',
        'unite'            => 'unite',
        'unite-de-mesure'  => 'unite',
        'prix-de-vente'    => 'prix_vente',
        'prix-vente'       => 'prix_vente',
        'prix-dachat'      => 'prix_achat',
        'prix-d-achat'     => 'prix_achat',
        'prix-achat'       => 'prix_achat',
        'approvisionnable' => 'is_suppliable',
        'suivi-en-stock'   => 'is_suppliable',
        'seuil-dalerte'    => 'seuil_alerte',
        'seuil-d-alerte'   => 'seuil_alerte',
        'seuil-alerte'     => 'seuil_alerte',
        'stock-initial'    => 'stock_initial',
    ];

    private const NOMBRES = ['prix_vente', 'prix_achat', 'seuil_alerte', 'stock_initial'];

    /** Champs enregistrés sur le produit (les autres servent à la catégorie et au stock). */
    private const CHAMPS_PRODUIT = ['name', 'unite', 'prix_vente', 'prix_achat', 'is_suppliable', 'seuil_alerte'];

    private const REGLES = [
        'name'          => ['required', 'string', 'max:255'],
        'categorie'     => ['nullable', 'string', 'max:255'],
        'unite'         => ['required', 'string', 'max:50'],
        'prix_vente'    => ['required', 'numeric', 'min:0', 'max:99999999'],
        'prix_achat'    => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        'is_suppliable' => ['boolean'],
        'seuil_alerte'  => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        'stock_initial' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
    ];

    private const MESSAGES = [
        'required' => ':attribute est obligatoire.',
        'string'   => ':attribute doit être un texte.',
        'numeric'  => ':attribute doit être un nombre.',
        'boolean'  => ':attribute doit valoir Oui ou Non.',
        'min'      => ['numeric' => ':attribute ne peut pas être négatif.'],
        'gt'       => ['numeric' => ':attribute doit être supérieur à 0.'],
        'max'      => ['numeric' => ':attribute est trop grand.', 'string' => ':attribute dépasse :max caractères.'],
    ];

    private const ATTRIBUTS = [
        'name'          => 'Le nom',
        'categorie'     => 'La catégorie',
        'unite'         => "L'unité",
        'prix_vente'    => 'Le prix de vente',
        'prix_achat'    => "Le prix d'achat",
        'is_suppliable' => 'Approvisionnable',
        'seuil_alerte'  => "Le seuil d'alerte",
        'stock_initial' => 'Le stock initial',
    ];

    /**
     * Lit la première feuille du fichier.
     *
     * @return array{colonnes: list<string>, lignes: array<int, array<string, mixed>>} lignes indexées par leur numéro dans le fichier
     *
     * @throws FichierInvalide
     */
    public static function lire(string $chemin, string $extension): array
    {
        return Tableur::lire($chemin, $extension, self::ENTETES, 'name', 'Nom', self::MAX_LIGNES, 'produits');
    }

    /**
     * Classe chaque ligne (création, mise à jour ou erreur) sans rien écrire en base.
     *
     * @param  array{colonnes: list<string>, lignes: array<int, array<string, mixed>>}  $fichier  résultat de lire()
     * @return array{creations: list<array>, mises_a_jour: list<array>, erreurs: list<array{ligne: int, nom: ?string, messages: list<string>}>, avertissements: list<array{ligne: int, nom: ?string, message: string}>}
     */
    public static function analyser(array $fichier, bool $peutModifier, bool $peutCreerCategorie): array
    {
        $colonnes = $fichier['colonnes'];
        $present  = fn (string $champ): bool => in_array($champ, $colonnes, true);

        // Les éléments supprimés sont triés en premier : à nom égal, keyBy garde celui qui ne l'est pas.
        $produits = Product::withTrashed()->get(['id', 'name', 'is_suppliable', 'deleted_at'])
            ->sortBy(fn (Product $p) => $p->deleted_at === null)
            ->keyBy(fn (Product $p) => self::cle($p->name));
        $categories = Category::withTrashed()->get(['id', 'name', 'deleted_at'])
            ->sortBy(fn (Category $c) => $c->deleted_at === null)
            ->keyBy(fn (Category $c) => self::cle($c->name));

        $resultat = ['creations' => [], 'mises_a_jour' => [], 'erreurs' => [], 'avertissements' => []];
        $vus      = []; // clé du nom => n° de la première ligne

        foreach ($fichier['lignes'] as $numero => $brut) {
            $valeurs = self::normaliser($brut);
            $nom     = is_string($valeurs['name']) ? $valeurs['name'] : null;
            $cle     = $nom !== null ? self::cle($nom) : null;

            // Ligne « Total » de l'export de la page Produits.
            if ($cle === 'total' && $valeurs['unite'] === null && $valeurs['prix_vente'] === null) {
                continue;
            }

            $messages = [];
            $existant = $cle !== null ? $produits->get($cle) : null;

            if ($existant?->trashed()) {
                $messages[] = 'Ce nom est celui d\'un produit supprimé.';
            }
            $action = $existant ? 'mise_a_jour' : 'creation';

            if ($cle !== null && isset($vus[$cle])) {
                $messages[] = "Ce produit apparaît déjà à la ligne {$vus[$cle]}.";
            } elseif ($cle !== null) {
                $vus[$cle] = $numero;
            }

            if ($action === 'mise_a_jour' && ! $peutModifier) {
                $messages[] = "Ce produit existe déjà et vous n'avez pas la permission de le modifier.";
            }

            // Création : tout est validé (les colonnes obligatoires absentes sont en erreur).
            // Mise à jour : seules les colonnes présentes dans le fichier sont validées et modifiées.
            $champs = $action === 'creation'
                ? array_keys(self::COLONNES)
                : array_values(array_filter(array_keys(self::COLONNES), fn ($champ) => $champ === 'name' || $present($champ)));

            $validateur = Validator::make($valeurs, array_intersect_key(self::REGLES, array_flip($champs)), self::MESSAGES, self::ATTRIBUTS);
            array_push($messages, ...$validateur->errors()->all());

            $approvisionnable = $present('is_suppliable') ? $valeurs['is_suppliable'] : (bool) ($existant?->is_suppliable ?? false);

            $stock = $valeurs['stock_initial'];
            if ($stock !== null) {
                if ($action === 'mise_a_jour') {
                    $resultat['avertissements'][] = ['ligne' => $numero, 'nom' => $nom, 'message' => 'Stock initial ignoré : le produit existe déjà (passez par un approvisionnement).'];
                    $stock = null;
                } elseif ($approvisionnable !== true) {
                    $messages[] = "Un stock initial n'est possible que pour un produit approvisionnable.";
                }
            }

            $categorieId = null;
            $categorieACreer = null;
            if ($present('categorie') && is_string($valeurs['categorie'])) {
                $categorie = $categories->get(self::cle($valeurs['categorie']));

                if ($categorie && ! $categorie->trashed()) {
                    $categorieId = $categorie->id;
                } elseif ($categorie) {
                    $messages[] = "La catégorie « {$valeurs['categorie']} » a été supprimée.";
                } elseif (! $peutCreerCategorie) {
                    $messages[] = "La catégorie « {$valeurs['categorie']} » n'existe pas et vous n'avez pas la permission de la créer.";
                } else {
                    $categorieACreer = $valeurs['categorie'];
                }
            }

            if ($messages !== []) {
                $resultat['erreurs'][] = ['ligne' => $numero, 'nom' => $nom, 'messages' => array_values(array_unique($messages))];
                continue;
            }

            $donnees = [];
            foreach (self::CHAMPS_PRODUIT as $champ) {
                if (in_array($champ, $champs, true)) {
                    $donnees[$champ] = $valeurs[$champ];
                }
            }
            // Comme dans les formulaires : pas de seuil d'alerte pour un produit non suivi en stock.
            if (! $approvisionnable && (array_key_exists('is_suppliable', $donnees) || array_key_exists('seuil_alerte', $donnees))) {
                $donnees['seuil_alerte'] = null;
            }

            $resultat[$action === 'creation' ? 'creations' : 'mises_a_jour'][] = [
                'ligne'              => $numero,
                'nom'                => $nom,
                'produit_id'         => $existant?->id,
                'donnees'            => $donnees,
                'categorie_presente' => $present('categorie'),
                'categorie_id'       => $categorieId,
                'categorie_a_creer'  => $categorieACreer,
                'stock_initial'      => $stock,
            ];
        }

        return $resultat;
    }

    /**
     * Enregistre les lignes valides d'une analyse, en une transaction.
     *
     * @return array{crees: int, mis_a_jour: int, categories: int}
     */
    public static function importer(array $analyse): array
    {
        $crees = $modifies = $avecStock = [];
        $categoriesCreees = 0;

        DB::transaction(function () use ($analyse, &$crees, &$modifies, &$avecStock, &$categoriesCreees) {
            $nouvellesCategories = []; // clé du nom => id

            $categorieId = function (array $entree) use (&$nouvellesCategories, &$categoriesCreees): ?int {
                if ($entree['categorie_a_creer'] === null) {
                    return $entree['categorie_id'];
                }

                $cle = self::cle($entree['categorie_a_creer']);
                if (! isset($nouvellesCategories[$cle])) {
                    $nouvellesCategories[$cle] = Category::create(['name' => $entree['categorie_a_creer']])->id;
                    $categoriesCreees++;
                }

                return $nouvellesCategories[$cle];
            };

            $note = 'Stock initial — import du '.now()->format('d/m/Y');

            foreach ($analyse['creations'] as $entree) {
                $produit = Product::create($entree['donnees'] + ['category_id' => $categorieId($entree)]);

                // Comme à la création manuelle : pas d'alerte de rupture tant que le produit n'a pas reçu de stock.
                if ($produit->is_suppliable) {
                    Product::whereKey($produit->id)->update(['alerte_stock_envoyee' => true]);
                }

                if ($entree['stock_initial'] !== null) {
                    StockMovement::create([
                        'product_id' => $produit->id,
                        'quantite'   => $entree['stock_initial'],
                        'note'       => $note,
                    ]);
                    $avecStock[] = $produit->id;
                }

                $crees[] = $produit->id;
            }

            foreach ($analyse['mises_a_jour'] as $entree) {
                $donnees = $entree['donnees'];
                if ($entree['categorie_presente']) {
                    $donnees['category_id'] = $categorieId($entree);
                }

                $produit = Product::find($entree['produit_id']);
                if ($produit) {
                    $produit->update($donnees);
                    $modifies[] = $produit->id;
                }
            }
        });

        // Le stock initial ou un nouveau seuil peut déclencher (ou réarmer) l'alerte de stock bas.
        Alertes::verifierStock(array_merge($avecStock, $modifies));

        return ['crees' => count($crees), 'mis_a_jour' => count($modifies), 'categories' => $categoriesCreees];
    }

    /** Fichier modèle : la ligne d'en-têtes seule. */
    public static function modele(): StreamedResponse
    {
        return Tableur::modele(self::COLONNES, 'modele-import-produits.xlsx');
    }

    private static function cle(string $nom): string
    {
        return Tableur::cle($nom);
    }

    /** Valeurs typées : texte (null si vide), nombre (accepte « 1 500,50 »), Oui/Non. */
    private static function normaliser(array $brut): array
    {
        $valeurs = [];
        foreach (array_keys(self::COLONNES) as $champ) {
            $valeur = $brut[$champ] ?? null;

            $valeurs[$champ] = match (true) {
                in_array($champ, self::NOMBRES, true) => Tableur::nombre($valeur),
                $champ === 'is_suppliable'            => Tableur::booleen($valeur),
                default                               => Tableur::texte($valeur),
            };
        }

        return $valeurs;
    }
}
