<?php

namespace App\Support\Export;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Conversion des valeurs d'un export selon le type de leur colonne.
 */
final class Format
{
    /** Valeur pour une cellule Excel : nombres en float, dates en DateTimeImmutable, le reste en texte. */
    public static function cellule(mixed $valeur, string $type): mixed
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        return match ($type) {
            'nombre', 'montant' => is_numeric($valeur) ? (float) $valeur : (string) $valeur,
            'date', 'dateheure' => self::dateTime($valeur) ?? (string) $valeur,
            default             => is_bool($valeur) ? ($valeur ? 'Oui' : 'Non') : (string) $valeur,
        };
    }

    /** Valeur affichée sur la page imprimable. */
    public static function texte(mixed $valeur, string $type): string
    {
        if ($valeur === null || $valeur === '') {
            return '';
        }

        return match ($type) {
            'montant'   => is_numeric($valeur) ? number_format((float) $valeur, 0, ',', ' ') : (string) $valeur,
            'nombre'    => is_numeric($valeur) ? self::nombre((float) $valeur) : (string) $valeur,
            'date'      => self::dateTime($valeur)?->format('d/m/Y') ?? (string) $valeur,
            'dateheure' => self::dateTime($valeur)?->format('d/m/Y H:i') ?? (string) $valeur,
            default     => is_bool($valeur) ? ($valeur ? 'Oui' : 'Non') : (string) $valeur,
        };
    }

    private static function nombre(float $valeur): string
    {
        $decimales = floor($valeur) == $valeur ? 0 : 2;

        return number_format($valeur, $decimales, ',', ' ');
    }

    private static function dateTime(mixed $valeur): ?\DateTimeImmutable
    {
        if ($valeur instanceof DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($valeur);
        }

        try {
            return is_string($valeur) ? CarbonImmutable::parse($valeur)->toDateTimeImmutable() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
