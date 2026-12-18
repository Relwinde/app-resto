<?php

namespace App\Support\Import;

use App\Models\Employe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import d'une liste d'employés depuis un fichier Excel (.xlsx) ou CSV.
 *
 * Même fonctionnement que l'import des fournisseurs : lire(), analyser() sans rien écrire (aperçu), puis importer().
 * Un employé existant est reconnu par son matricule (deux employés peuvent porter le même nom) :
 * matricule connu = mise à jour des colonnes présentes ; matricule vide = création avec un matricule généré.
 * Une ligne sans matricule dont le nom + prénom est déjà enregistré est refusée, pour ne pas créer de doublon.
 * Le statut, le compte utilisateur lié et la date de départ ne sont jamais modifiés par l'import.
 */
final class ImportEmployes
{
    public const MAX_LIGNES = 2000;

    /** Colonnes du modèle, dans l'ordre : champ => libellé. */
    public const COLONNES = [
        'matricule'         => 'Matricule',
        'nom'               => 'Nom',
        'prenom'            => 'Prénom',
        'telephone'         => 'Téléphone',
        'poste'             => 'Poste',
        'date_embauche'     => "Date d'embauche",
        'type_remuneration' => 'Type de rémunération',
        'salaire_base'      => 'Salaire',
        'note'              => 'Note',
    ];

    /** En-tête (Str::slug) => champ. */
    private const ENTETES = [
        'matricule'            => 'matricule',
        'nom'                  => 'nom',
        'nom-de-famille'       => 'nom',
        'prenom'               => 'prenom',
        'prenoms'              => 'prenom',
        'telephone'            => 'telephone',
        'tel'                  => 'telephone',
        'phone'                => 'telephone',
        'poste'                => 'poste',
        'fonction'             => 'poste',
        'date-dembauche'       => 'date_embauche', // « Date d'embauche » : Str::slug retire l'apostrophe
        'date-d-embauche'      => 'date_embauche',
        'date-embauche'        => 'date_embauche',
        'embauche'             => 'date_embauche',
        'embauche-le'          => 'date_embauche',
        'type-de-remuneration' => 'type_remuneration',
        'remuneration'         => 'type_remuneration',
        'type'                 => 'type_remuneration',
        'salaire'              => 'salaire_base',
        'salaire-de-base'      => 'salaire_base',
        'salaire-base'         => 'salaire_base',
        'note'                 => 'note',
        'remarque'             => 'note',
        'remarques'            => 'note',
    ];

    /** Mêmes règles que le formulaire employé (FormEmploye). */
    private const REGLES = [
        'nom'               => ['required', 'string', 'max:255'],
        'prenom'            => ['nullable', 'string', 'max:255'],
        'telephone'         => ['nullable', 'string', 'max:50'],
        'poste'             => ['nullable', 'string', 'max:255'],
        'date_embauche'     => ['nullable', 'date'],
        'type_remuneration' => ['required', 'in:mensuel,journalier'],
        'salaire_base'      => ['bail', 'required', 'numeric', 'gt:0', 'max:999999999'],
        'note'              => ['nullable', 'string', 'max:2000'],
    ];

    private const MESSAGES = [
        'required' => ':attribute est obligatoire.',
        'string'   => ':attribute doit être un texte.',
        'numeric'  => ':attribute doit être un nombre.',
        'date'     => ':attribute doit être une date (jj/mm/aaaa).',
        'in'       => ':attribute doit être « Mensuel » ou « Journalier ».',
        'gt'       => ['numeric' => ':attribute doit être supérieur à 0.'],
        'max'      => ['string' => ':attribute dépasse :max caractères.', 'numeric' => ':attribute est trop élevé.'],
    ];

    private const ATTRIBUTS = [
        'nom'               => 'Le nom',
        'prenom'            => 'Le prénom',
        'telephone'         => 'Le téléphone',
        'poste'             => 'Le poste',
        'date_embauche'     => "La date d'embauche",
        'type_remuneration' => 'Le type de rémunération',
        'salaire_base'      => 'Le salaire',
        'note'              => 'La note',
    ];

    /**
     * @return array{colonnes: list<string>, lignes: array<int, array<string, mixed>>}
     *
     * @throws FichierInvalide
     */
    public static function lire(string $chemin, string $extension): array
    {
        return Tableur::lire($chemin, $extension, self::ENTETES, 'nom', 'Nom', self::MAX_LIGNES, 'employés');
    }

    /**
     * Classe chaque ligne (création, mise à jour ou erreur) sans rien écrire en base.
     *
     * @return array{creations: list<array>, mises_a_jour: list<array>, erreurs: list<array{ligne: int, nom: ?string, messages: list<string>}>, avertissements: list<array>}
     */
    public static function analyser(array $fichier, bool $peutModifier): array
    {
        $colonnes = $fichier['colonnes'];

        $employes     = Employe::withTrashed()->get(['id', 'matricule', 'nom', 'prenom', 'deleted_at']);
        $parMatricule = $employes->keyBy(fn (Employe $e) => Tableur::cle((string) $e->matricule));
        $parNom       = $employes->whereNull('deleted_at')->keyBy(fn (Employe $e) => self::cleNom($e->nom, $e->prenom));

        $resultat      = ['creations' => [], 'mises_a_jour' => [], 'erreurs' => [], 'avertissements' => []];
        $vusMatricules = [];
        $vusNoms       = [];
        $champsDonnees = array_values(array_diff(array_keys(self::COLONNES), ['matricule']));

        foreach ($fichier['lignes'] as $numero => $brut) {
            $valeurs = [
                'nom'               => Tableur::texte($brut['nom'] ?? null),
                'prenom'            => Tableur::texte($brut['prenom'] ?? null),
                'telephone'         => Tableur::texte($brut['telephone'] ?? null),
                'poste'             => Tableur::texte($brut['poste'] ?? null),
                'date_embauche'     => Tableur::date($brut['date_embauche'] ?? null),
                'type_remuneration' => self::type($brut['type_remuneration'] ?? null),
                'salaire_base'      => Tableur::nombre($brut['salaire_base'] ?? null),
                'note'              => Tableur::texte($brut['note'] ?? null),
            ];

            $matricule  = Tableur::texte($brut['matricule'] ?? null);
            $nomComplet =trim(($valeurs['nom'] ?? '').' '.($valeurs['prenom'] ?? '')) ?: null;
            $cleNom     = $valeurs['nom'] !== null ? self::cleNom($valeurs['nom'], $valeurs['prenom']) : null;
            $messages   = [];
            $existant   = null;

            if ($matricule !== null) {
                $cleMatricule = Tableur::cle($matricule);
                $existant     = $parMatricule->get($cleMatricule);

                if (! $existant) {
                    $messages[] = "Matricule « {$matricule} » inconnu : laissez la colonne vide pour créer l'employé.";
                } elseif ($existant->trashed()) {
                    $messages[] = "Le matricule « {$matricule} » est celui d'un employé supprimé.";
                }

                if (isset($vusMatricules[$cleMatricule])) {
                    $messages[] = "Ce matricule apparaît déjà à la ligne {$vusMatricules[$cleMatricule]}.";
                } else {
                    $vusMatricules[$cleMatricule] = $numero;
                }
            } elseif ($cleNom !== null && ($homonyme = $parNom->get($cleNom))) {
                $messages[] = "Un employé de ce nom existe déjà ({$homonyme->matricule}) : indiquez son matricule pour le mettre à jour.";
            }

            if ($cleNom !== null && isset($vusNoms[$cleNom])) {
                $messages[] = "Cet employé apparaît déjà à la ligne {$vusNoms[$cleNom]}.";
            } elseif ($cleNom !== null) {
                $vusNoms[$cleNom] = $numero;
            }

            $action = $matricule !== null ? 'mise_a_jour' : 'creation';

            if ($action === 'mise_a_jour' && $existant && ! $peutModifier) {
                $messages[] = "Cet employé existe déjà et vous n'avez pas la permission de le modifier.";
            }

            if ($action === 'creation') {
                // Type vide = mensuel, comme dans le formulaire.
                $valeurs['type_remuneration'] ??= 'mensuel';
                $champs = $champsDonnees;
            } else {
                // Mise à jour : seules les colonnes présentes dans le fichier sont modifiées ; un type vide ne change rien.
                $champs = array_values(array_filter($champsDonnees, fn ($champ) => $champ === 'nom' || in_array($champ, $colonnes, true)));
                if ($valeurs['type_remuneration'] === null) {
                    $champs = array_values(array_diff($champs, ['type_remuneration']));
                }
            }

            $validateur = Validator::make($valeurs, array_intersect_key(self::REGLES, array_flip($champs)), self::MESSAGES, self::ATTRIBUTS);
            array_push($messages, ...$validateur->errors()->all());

            if ($messages !== []) {
                $resultat['erreurs'][] = ['ligne' => $numero, 'nom' => $nomComplet, 'messages' => array_values(array_unique($messages))];
                continue;
            }

            $resultat[$action === 'creation' ? 'creations' : 'mises_a_jour'][] = [
                'ligne'      => $numero,
                'nom'        => $nomComplet,
                'matricule'  => $existant?->matricule,
                'employe_id' => $existant?->id,
                'donnees'    => array_intersect_key($valeurs, array_flip($champs)),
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
                // Matricule calculé à chaque création (max id + 1) : les créations s'enchaînent dans la transaction.
                Employe::create($entree['donnees'] + ['statut' => 'actif', 'matricule' => Employe::genererMatricule()]);
                $crees++;
            }

            foreach ($analyse['mises_a_jour'] as $entree) {
                $employe = Employe::find($entree['employe_id']);
                if ($employe) {
                    $employe->update($entree['donnees']);
                    $modifies++;
                }
            }
        });

        return ['crees' => $crees, 'mis_a_jour' => $modifies];
    }

    /** Fichier modèle : la ligne d'en-têtes seule. */
    public static function modele(): StreamedResponse
    {
        return Tableur::modele(self::COLONNES, 'modele-import-employes.xlsx');
    }

    private static function cleNom(string $nom, ?string $prenom): string
    {
        return Tableur::cle(trim($nom.' '.($prenom ?? '')));
    }

    /** « Mensuel » / « Journalier » (sans casse ni accents) ; vide = null ; autre valeur gardée pour que la validation la signale. */
    private static function type(mixed $valeur): ?string
    {
        $texte = Tableur::texte($valeur);
        if ($texte === null) {
            return null;
        }

        return match (Str::slug($texte)) {
            'mensuel', 'mensuelle', 'mois'               => 'mensuel',
            'journalier', 'journaliere', 'jour', 'jours' => 'journalier',
            default                                      => $texte,
        };
    }
}
