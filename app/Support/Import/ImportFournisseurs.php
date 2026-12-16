<?php

namespace App\Support\Import;

use App\Models\Fournisseur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import d'une liste de fournisseurs depuis un fichier Excel (.xlsx) ou CSV.
 *
 * Même fonctionnement que l'import des produits : lire(), analyser() sans rien écrire (aperçu), puis importer().
 * Un fournisseur déjà existant (même nom) est mis à jour avec les colonnes présentes dans le fichier.
 */
final class ImportFournisseurs
{
    public const MAX_LIGNES = 2000;

    /** Colonnes du modèle, dans l'ordre : champ => libellé. */
    public const COLONNES = [
        'name'  => 'Nom',
        'phone' => 'Téléphone',
    ];

    /** En-tête (Str::slug) => champ. */
    private const ENTETES = [
        'nom'                   => 'name',
        'fournisseur'           => 'name',
        'nom-du-fournisseur'    => 'name',
        'telephone'             => 'phone',
        'tel'                   => 'phone',
        'phone'                 => 'phone',
        'numero-de-telephone'   => 'phone',
    ];

    private const REGLES = [
        'name'  => ['required', 'string', 'max:255'],
        'phone' => ['nullable', 'string', 'max:50'],
    ];

    private const MESSAGES = [
        'required' => ':attribute est obligatoire.',
        'string'   => ':attribute doit être un texte.',
        'max'      => ['string' => ':attribute dépasse :max caractères.'],
    ];

    private const ATTRIBUTS = [
        'name'  => 'Le nom',
        'phone' => 'Le téléphone',
    ];

    /**
     * @return array{colonnes: list<string>, lignes: array<int, array<string, mixed>>}
     *
     * @throws FichierInvalide
     */
    public static function lire(string $chemin, string $extension): array
    {
        return Tableur::lire($chemin, $extension, self::ENTETES, 'name', 'Nom', self::MAX_LIGNES, 'fournisseurs');
    }

    /**
     * Classe chaque ligne (création, mise à jour ou erreur) sans rien écrire en base.
     *
     * @return array{creations: list<array>, mises_a_jour: list<array>, erreurs: list<array{ligne: int, nom: ?string, messages: list<string>}>, avertissements: list<array>}
     */
    public static function analyser(array $fichier, bool $peutModifier): array
    {
        $colonnes = $fichier['colonnes'];

        // Les fournisseurs supprimés sont triés en premier : à nom égal, keyBy garde celui qui ne l'est pas.
        $fournisseurs = Fournisseur::withTrashed()->get(['id', 'name', 'deleted_at'])
            ->sortBy(fn (Fournisseur $f) => $f->deleted_at === null)
            ->keyBy(fn (Fournisseur $f) => Tableur::cle($f->name));

        $resultat = ['creations' => [], 'mises_a_jour' => [], 'erreurs' => [], 'avertissements' => []];
        $vus      = [];

        foreach ($fichier['lignes'] as $numero => $brut) {
            $valeurs = [];
            foreach (array_keys(self::COLONNES) as $champ) {
                $valeurs[$champ] = Tableur::texte($brut[$champ] ?? null);
            }

            $nom      = $valeurs['name'];
            $cle      = $nom !== null ? Tableur::cle($nom) : null;
            $existant = $cle !== null ? $fournisseurs->get($cle) : null;
            $action   = $existant ? 'mise_a_jour' : 'creation';
            $messages = [];

            if ($existant?->trashed()) {
                $messages[] = "Ce nom est celui d'un fournisseur supprimé.";
            }

            if ($cle !== null && isset($vus[$cle])) {
                $messages[] = "Ce fournisseur apparaît déjà à la ligne {$vus[$cle]}.";
            } elseif ($cle !== null) {
                $vus[$cle] = $numero;
            }

            if ($action === 'mise_a_jour' && ! $peutModifier) {
                $messages[] = "Ce fournisseur existe déjà et vous n'avez pas la permission de le modifier.";
            }

            // Mise à jour : seules les colonnes présentes dans le fichier sont modifiées.
            $champs = $action === 'creation'
                ? array_keys(self::COLONNES)
                : array_values(array_filter(array_keys(self::COLONNES), fn ($champ) => $champ === 'name' || in_array($champ, $colonnes, true)));

            $validateur = Validator::make($valeurs, array_intersect_key(self::REGLES, array_flip($champs)), self::MESSAGES, self::ATTRIBUTS);
            array_push($messages, ...$validateur->errors()->all());

            if ($messages !== []) {
                $resultat['erreurs'][] = ['ligne' => $numero, 'nom' => $nom, 'messages' => array_values(array_unique($messages))];
                continue;
            }

            $resultat[$action === 'creation' ? 'creations' : 'mises_a_jour'][] = [
                'ligne'          => $numero,
                'nom'            => $nom,
                'fournisseur_id' => $existant?->id,
                'donnees'        => array_intersect_key($valeurs, array_flip($champs)),
            ];
        }

        return $resultat;
    }

    /**
     * Enregistre les lignes valides d'une analyse, en une transaction.
     *
     * @return array{crees: int, mis_a_jour: int}
     */
    public static function importer(array $analyse): array
    {
        $crees = $modifies = 0;

        DB::transaction(function () use ($analyse, &$crees, &$modifies) {
            foreach ($analyse['creations'] as $entree) {
                Fournisseur::create($entree['donnees']);
                $crees++;
            }

            foreach ($analyse['mises_a_jour'] as $entree) {
                $fournisseur = Fournisseur::find($entree['fournisseur_id']);
                if ($fournisseur) {
                    $fournisseur->update($entree['donnees']);
                    $modifies++;
                }
            }
        });

        return ['crees' => $crees, 'mis_a_jour' => $modifies];
    }

    /** Fichier modèle : la ligne d'en-têtes seule. */
    public static function modele(): StreamedResponse
    {
        return Tableur::modele(self::COLONNES, 'modele-import-fournisseurs.xlsx');
    }
}
