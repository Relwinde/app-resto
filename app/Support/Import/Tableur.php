<?php

namespace App\Support\Import;

use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Comment\TextRun;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Options as WriterOptions;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Lecture d'un fichier Excel (.xlsx) ou CSV pour les imports, et fichier modèle.
 *
 * La ligne d'en-têtes est la première qui contient la colonne obligatoire (un export a quelques lignes de titre avant).
 * Les en-têtes sont comparés sans casse ni accents (Str::slug) ; les colonnes inconnues sont ignorées.
 */
final class Tableur
{
    /** Lignes parcourues au plus pour trouver la ligne d'en-têtes. */
    private const LIGNES_AVANT_ENTETES = 20;

    /**
     * Lit la première feuille du fichier.
     *
     * @param  array<string, string>  $entetes  en-tête (Str::slug) => champ
     * @param  string  $obligatoire  champ dont la colonne signale la ligne d'en-têtes
     * @param  string  $elements  « produits », « fournisseurs »… pour le message de limite
     * @return array{colonnes: list<string>, lignes: array<int, array<string, mixed>>} lignes indexées par leur numéro dans le fichier
     *
     * @throws FichierInvalide
     */
    public static function lire(string $chemin, string $extension, array $entetes, string $obligatoire, string $libelleObligatoire, int $max, string $elements): array
    {
        $reader = match (strtolower($extension)) {
            'xlsx'       => new XlsxReader(new XlsxOptions(SHOULD_PRESERVE_EMPTY_ROWS: true)),
            'csv', 'txt' => new CsvReader(self::optionsCsv($chemin)),
            default      => throw new FichierInvalide('Format non pris en charge : utilisez un fichier Excel (.xlsx) ou CSV.'),
        };

        try {
            $reader->open($chemin);
        } catch (Throwable) {
            throw new FichierInvalide("Le fichier ne peut pas être lu : vérifiez qu'il s'agit bien d'un fichier Excel (.xlsx) ou CSV.");
        }

        $colonnes = null; // position => champ
        $lignes   = [];

        try {
            foreach ($reader->getSheetIterator() as $feuille) {
                $numero = 0;

                foreach ($feuille->getRowIterator() as $row) {
                    $numero++;
                    $valeurs = array_map(self::valeurCellule(...), $row->toArray());

                    if ($colonnes === null) {
                        $colonnes = self::entetes($valeurs, $entetes, $obligatoire);
                        if ($colonnes === null && $numero >= self::LIGNES_AVANT_ENTETES) {
                            break;
                        }
                        continue;
                    }

                    $ligne = [];
                    foreach ($colonnes as $position => $champ) {
                        $ligne[$champ] = $valeurs[$position] ?? null;
                    }

                    if (collect($ligne)->every(fn ($valeur) => $valeur === null || (is_string($valeur) && trim($valeur) === ''))) {
                        continue;
                    }

                    if (count($lignes) >= $max) {
                        throw new FichierInvalide('Le fichier contient plus de '.number_format($max, 0, ',', ' ')." {$elements} : découpez-le en plusieurs fichiers.");
                    }

                    $lignes[$numero] = $ligne;
                }

                break; // première feuille seulement
            }
        } catch (FichierInvalide $e) {
            throw $e;
        } catch (Throwable) {
            throw new FichierInvalide("Le fichier ne peut pas être lu : vérifiez qu'il s'agit bien d'un fichier Excel (.xlsx) ou CSV.");
        } finally {
            $reader->close();
        }

        if ($colonnes === null) {
            throw new FichierInvalide("Ligne d'en-têtes introuvable : elle doit contenir au moins la colonne « {$libelleObligatoire} ». Partez du modèle à télécharger.");
        }

        return ['colonnes' => array_values($colonnes), 'lignes' => $lignes];
    }

    /** Fichier modèle : la ligne d'en-têtes seule. */
    public static function modele(array $libelles, string $nomFichier): StreamedResponse
    {
        return response()->streamDownload(function () use ($libelles) {
            $options = new WriterOptions();
            foreach (array_keys(array_values($libelles)) as $i) {
                $options->setColumnWidth(18, $i + 1);
            }

            $writer = new Writer($options);
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValuesWithStyle(
                array_values($libelles),
                (new Style())->withFontBold(true)->withBackgroundColor('E5E7EB'),
            ));
            $writer->close();
        }, $nomFichier, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Clé de comparaison d'un nom : sans casse ni espaces superflus. */
    public static function cle(string $nom): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($nom)));
    }

    /** Texte d'une cellule, null si vide (un nombre entier lu par Excel redevient « 12 », pas « 12.0 »). */
    public static function texte(mixed $valeur): ?string
    {
        if ($valeur === null || is_bool($valeur)) {
            return $valeur === null ? null : ($valeur ? 'Oui' : 'Non');
        }
        if (is_float($valeur) && floor($valeur) === $valeur) {
            $valeur = (int) $valeur;
        }
        $texte = trim((string) $valeur);

        return $texte === '' ? null : $texte;
    }

    /** Nombre d'une cellule (accepte « 1 500,50 ») ; une valeur illisible est gardée telle quelle pour que la validation la signale. */
    public static function nombre(mixed $valeur): mixed
    {
        if (is_int($valeur) || is_float($valeur)) {
            return (float) $valeur;
        }
        if (! is_string($valeur)) {
            return $valeur;
        }

        $texte = trim($valeur);
        if ($texte === '') {
            return null;
        }

        $chiffres = str_replace([' ', "\u{00A0}", "\u{202F}"], '', $texte);
        $chiffres = str_replace(',', '.', $chiffres);

        return is_numeric($chiffres) ? (float) $chiffres : $texte;
    }

    /**
     * Date d'une cellule au format Y-m-d (accepte jj/mm/aaaa, jj-mm-aaaa, jj.mm.aaaa et aaaa-mm-jj ; une cellule date
     * d'Excel arrive déjà en jj/mm/aaaa). Vide = null ; une valeur illisible est gardée telle quelle pour que la validation la signale.
     */
    public static function date(mixed $valeur): mixed
    {
        $texte = self::texte($valeur);
        if ($texte === null) {
            return null;
        }

        foreach (['d/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d'] as $format) {
            $date    = \DateTimeImmutable::createFromFormat('!'.$format, $texte);
            $erreurs = \DateTimeImmutable::getLastErrors();
            $propre  = $erreurs === false || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0);

            // Année sur 4 chiffres seulement : « 15/03/24 » serait lu comme l'an 24.
            if ($date && $propre && (int) $date->format('Y') >= 1900) {
                return $date->format('Y-m-d');
            }
        }

        return $texte;
    }

    /** Oui/Non d'une cellule (vide = Non) ; une valeur illisible est gardée telle quelle pour que la validation la signale. */
    public static function booleen(mixed $valeur): mixed
    {
        if ($valeur === null || is_bool($valeur)) {
            return (bool) $valeur;
        }
        if (is_int($valeur) || is_float($valeur)) {
            return match ((float) $valeur) {
                1.0     => true,
                0.0     => false,
                default => (string) $valeur,
            };
        }

        $texte = Str::slug((string) $valeur);

        return match (true) {
            $texte === ''                                                              => false,
            in_array($texte, ['oui', 'o', 'yes', 'y', '1', 'vrai', 'true', 'x'], true) => true,
            in_array($texte, ['non', 'n', 'no', '0', 'faux', 'false'], true)           => false,
            default                                                                    => (string) $valeur,
        };
    }

    /** Position => champ si la ligne est la ligne d'en-têtes (elle contient la colonne obligatoire), sinon null. */
    private static function entetes(array $valeurs, array $entetes, string $obligatoire): ?array
    {
        $colonnes = [];
        foreach ($valeurs as $position => $valeur) {
            if (! is_string($valeur)) {
                continue;
            }
            $champ = $entetes[Str::slug($valeur)] ?? null;
            if ($champ !== null && ! in_array($champ, $colonnes, true)) {
                $colonnes[$position] = $champ;
            }
        }

        return in_array($obligatoire, $colonnes, true) ? $colonnes : null;
    }

    /** Séparateur (Excel en français écrit des « ; ») et encodage (Excel écrit souvent en Windows-1252). */
    private static function optionsCsv(string $chemin): CsvOptions
    {
        $contenu = (string) file_get_contents($chemin);
        $debut   = substr(preg_replace('/^\xEF\xBB\xBF/', '', $contenu), 0, 4096);

        $comptes = [';' => substr_count($debut, ';'), ',' => substr_count($debut, ','), "\t" => substr_count($debut, "\t")];
        arsort($comptes);
        $separateur = max($comptes) > 0 ? array_key_first($comptes) : ',';

        return new CsvOptions(
            SHOULD_PRESERVE_EMPTY_ROWS: true,
            FIELD_DELIMITER: $separateur,
            ENCODING: mb_check_encoding($contenu, 'UTF-8') ? 'UTF-8' : 'Windows-1252',
        );
    }

    private static function valeurCellule(mixed $valeur): mixed
    {
        return match (true) {
            is_array($valeur)                    => implode('', array_map(fn ($morceau) => $morceau instanceof TextRun ? $morceau->text : (string) $morceau, $valeur)),
            $valeur instanceof DateTimeInterface => $valeur->format('d/m/Y'),
            $valeur instanceof DateInterval      => null,
            default                              => $valeur,
        };
    }
}
