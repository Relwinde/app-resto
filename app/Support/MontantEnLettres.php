<?php

namespace App\Support;

/**
 * Montant en toutes lettres, en français, pour les factures (« Arrêtée la présente facture à la somme de… »).
 * Orthographe traditionnelle : traits d'union sous cent, « et un », « quatre-vingts », « cents » accordés.
 * L'extension intl n'étant pas disponible, la conversion est faite ici.
 */
final class MontantEnLettres
{
    private const UNITES = [
        'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
        'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize',
    ];

    private const DIZAINES = [2 => 'vingt', 3 => 'trente', 4 => 'quarante', 5 => 'cinquante', 6 => 'soixante'];

    /** « Un million cent quatre-vingt mille francs CFA » */
    public static function fcfa(float $montant): string
    {
        return ucfirst(self::nombre((int) round($montant))).' francs CFA';
    }

    public static function nombre(int $n): string
    {
        if ($n === 0) {
            return 'zéro';
        }
        if ($n < 0) {
            return 'moins '.self::nombre(-$n);
        }

        $parties = [];

        foreach ([1_000_000_000 => 'milliard', 1_000_000 => 'million'] as $valeur => $nom) {
            $quantite = intdiv($n, $valeur);
            if ($quantite > 0) {
                // milliard et million sont des noms : ils s'accordent, et « quatre-vingts » garde son s.
                $parties[] = self::moinsDeMille($quantite, true).' '.$nom.($quantite > 1 ? 's' : '');
                $n %= $valeur;
            }
        }

        $milliers = intdiv($n, 1000);
        if ($milliers > 0) {
            // mille est invariable, et « deux cents » ou « quatre-vingts » perdent leur s devant lui.
            $parties[] = $milliers === 1 ? 'mille' : self::moinsDeMille($milliers, false).' mille';
            $n %= 1000;
        }

        if ($n > 0) {
            $parties[] = self::moinsDeMille($n, true);
        }

        return implode(' ', $parties);
    }

    private static function moinsDeMille(int $n, bool $final): string
    {
        $centaines = intdiv($n, 100);
        $reste     = $n % 100;
        $mots      = [];

        if ($centaines === 1) {
            $mots[] = 'cent';
        } elseif ($centaines > 1) {
            $mots[] = self::UNITES[$centaines].' cent'.($reste === 0 && $final ? 's' : '');
        }

        if ($reste > 0) {
            $mots[] = self::moinsDeCent($reste, $final);
        }

        return implode(' ', $mots);
    }

    private static function moinsDeCent(int $n, bool $final): string
    {
        if ($n < 17) {
            return self::UNITES[$n];
        }
        if ($n < 20) {
            return 'dix-'.self::UNITES[$n - 10];
        }
        if ($n < 70) {
            $dizaine = self::DIZAINES[intdiv($n, 10)];
            $unite   = $n % 10;

            return match ($unite) {
                0       => $dizaine,
                1       => $dizaine.' et un',
                default => $dizaine.'-'.self::UNITES[$unite],
            };
        }
        if ($n < 80) {
            return $n === 71 ? 'soixante et onze' : 'soixante-'.self::moinsDeCent($n - 60, $final);
        }
        if ($n === 80) {
            return $final ? 'quatre-vingts' : 'quatre-vingt';
        }

        return 'quatre-vingt-'.self::moinsDeCent($n - 80, $final);
    }
}
