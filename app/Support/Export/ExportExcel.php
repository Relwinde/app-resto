<?php

namespace App\Support\Export;

use App\Models\Boutique;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fichier Excel (.xlsx) d'un export, écrit au fil de l'eau (les lignes ne sont pas toutes chargées en mémoire).
 * Les montants et les nombres sont de vrais nombres, les dates de vraies dates : on peut trier et faire des sommes.
 */
final class ExportExcel
{
    private const LARGEURS = [
        'texte'     => 24,
        'nombre'    => 11,
        'montant'   => 15,
        'date'      => 12,
        'dateheure' => 17,
    ];

    private const FORMATS = [
        'nombre'    => '# ##0.##',
        'montant'   => '# ##0',
        'date'      => 'dd/mm/yyyy',
        'dateheure' => 'dd/mm/yyyy hh:mm',
    ];

    public static function telecharger(Export $export): StreamedResponse
    {
        return response()->streamDownload(
            fn () => self::ecrire($export, 'php://output'),
            $export->nomFichier(),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /** Écrit l'export dans un fichier (ou un flux PHP comme php://output). */
    public static function ecrire(Export $export, string $chemin): void
    {
        $options = new Options();
        foreach (self::largeurs($export) as $colonne => $largeur) {
            $options->setColumnWidth($largeur, $colonne + 1);
        }

        $writer = new Writer($options);
        $writer->openToFile($chemin);

        $gras   = (new Style())->withFontBold(true);
        $grand  = (new Style())->withFontBold(true)->withFontSize(14);
        $discret = (new Style())->withFontItalic(true)->withFontColor('6B7280');
        $entete = (new Style())->withFontBold(true)->withBackgroundColor('E5E7EB');

        // En-tête du document.
        $writer->addRow(Row::fromValuesWithStyle([Boutique::current()->nom], $gras));
        $writer->addRow(Row::fromValuesWithStyle([$export->titre], $grand));
        if ($export->sousTitre) {
            $writer->addRow(Row::fromValuesWithStyle([$export->sousTitre], $discret));
        }
        $writer->addRow(Row::fromValuesWithStyle(['Exporté le '.now()->format('d/m/Y à H:i')], $discret));

        foreach ($export->tableaux as $tableau) {
            $writer->addRow(Row::fromValues([]));
            if ($tableau->titre) {
                $writer->addRow(Row::fromValuesWithStyle([$tableau->titre], $gras));
            }
            $writer->addRow(Row::fromValuesWithStyle($tableau->libelles(), $entete));

            $types   = $tableau->types();
            $styles  = array_map(fn (string $type) => isset(self::FORMATS[$type]) ? (new Style())->withFormat(self::FORMATS[$type]) : null, $types);
            $aSommer = $tableau->positionsASommer();
            $totaux  = array_fill_keys($aSommer, 0.0);
            $nombre  = 0;

            foreach ($tableau->lignes as $ligne) {
                $ligne = array_values($ligne);
                $cellules = [];
                foreach ($types as $i => $type) {
                    $valeur = Format::cellule($ligne[$i] ?? null, $type);
                    $cellules[] = Cell::fromValue($valeur, $styles[$i]);
                    if (array_key_exists($i, $totaux) && is_float($valeur)) {
                        $totaux[$i] += $valeur;
                    }
                }
                $writer->addRow(new Row($cellules));
                $nombre++;
            }

            if ($nombre === 0) {
                $writer->addRow(Row::fromValuesWithStyle(['Aucune donnée.'], $discret));
            } elseif ($aSommer !== []) {
                $cellules = [];
                foreach ($types as $i => $type) {
                    $cellules[] = array_key_exists($i, $totaux)
                        ? Cell::fromValue($totaux[$i], $gras->withFormat(self::FORMATS[$type] ?? '# ##0'))
                        : Cell::fromValue($i === 0 ? 'Total' : null, $gras);
                }
                $writer->addRow(new Row($cellules));
            }
        }

        $writer->close();
    }

    /** Largeur de chaque colonne : la plus large des types rencontrés à cette position dans les tableaux. */
    private static function largeurs(Export $export): array
    {
        $largeurs = [];
        foreach ($export->tableaux as $tableau) {
            foreach ($tableau->types() as $i => $type) {
                $largeurs[$i] = max($largeurs[$i] ?? 0, self::LARGEURS[$type]);
            }
        }

        return $largeurs;
    }
}
