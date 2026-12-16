<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Code-barres EAN-13 des produits : calcul du code et dessin en SVG (sans bibliothèque).
 *
 * Les codes commençant par « 20 » sont réservés à l'usage interne des magasins :
 * ils ne peuvent pas entrer en conflit avec le code-barres d'un fabricant.
 * Code d'un produit : 20 + id sur 10 chiffres + chiffre de contrôle (produit n° 4 → 2000000000046).
 */
final class CodeBarre
{
    /** Motifs des chiffres (7 modules, 1 = barre) : jeux L et G à gauche, R à droite. */
    private const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    private const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    private const R = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];

    /** Le 1er chiffre n'est pas dessiné : il fixe l'alternance L / G des 6 chiffres de gauche. */
    private const PARITES = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    /** Marges blanches de part et d'autre des barres, en modules (le 1er chiffre s'écrit dans celle de gauche). */
    private const MARGE_GAUCHE = 9;
    private const MARGE_DROITE = 7;

    public static function pourProduit(int $id): string
    {
        $base = '20'.str_pad((string) $id, 10, '0', STR_PAD_LEFT);

        if (strlen($base) !== 12) {
            throw new InvalidArgumentException("Identifiant de produit trop grand pour un code EAN-13 : {$id}.");
        }

        return $base.self::controle($base);
    }

    /** Chiffre de contrôle EAN-13 de 12 chiffres : poids 1 et 3 en alternance. */
    public static function controle(string $douzeChiffres): int
    {
        $somme = 0;
        foreach (str_split($douzeChiffres) as $i => $chiffre) {
            $somme += (int) $chiffre * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $somme % 10) % 10;
    }

    public static function estValide(string $code): bool
    {
        return preg_match('/^\d{13}$/', $code) === 1
            && self::controle(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Dessin SVG du code-barres, avec les chiffres en dessous ; s'adapte à la largeur de son conteneur. */
    public static function svg(string $code, int $hauteurBarres = 50): string
    {
        if (! self::estValide($code)) {
            throw new InvalidArgumentException("Code EAN-13 invalide : {$code}.");
        }

        $chiffres = array_map('intval', str_split($code));
        $parites  = self::PARITES[$chiffres[0]];

        // 95 modules : garde 101, 6 chiffres de gauche, garde centrale 01010, 6 chiffres de droite, garde 101.
        $modules = '101';
        for ($i = 1; $i <= 6; $i++) {
            $modules .= $parites[$i - 1] === 'L' ? self::L[$chiffres[$i]] : self::G[$chiffres[$i]];
        }
        $modules .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $modules .= self::R[$chiffres[$i]];
        }
        $modules .= '101';

        // Les gardes descendent plus bas que les autres barres, comme sur les codes du commerce.
        $estGarde = fn (int $m) => $m < 3 || ($m >= 45 && $m < 50) || $m >= 92;

        $barres = '';
        $longueur = strlen($modules);
        for ($m = 0; $m < $longueur; $m++) {
            if ($modules[$m] !== '1') {
                continue;
            }
            // Barres contiguës de même hauteur regroupées en un seul rectangle.
            $debut = $m;
            while ($m + 1 < $longueur && $modules[$m + 1] === '1' && $estGarde($m + 1) === $estGarde($debut)) {
                $m++;
            }
            $hauteur = $estGarde($debut) ? $hauteurBarres + 5 : $hauteurBarres;
            $barres .= sprintf('<rect x="%d" y="0" width="%d" height="%d"/>', self::MARGE_GAUCHE + $debut, $m - $debut + 1, $hauteur);
        }

        $yTexte = $hauteurBarres + 9;
        $texte = sprintf('<text x="%d" y="%d" text-anchor="middle">%s</text>', self::MARGE_GAUCHE - 4, $yTexte, $chiffres[0])
            .sprintf('<text x="%d" y="%d" text-anchor="middle">%s</text>', self::MARGE_GAUCHE + 24, $yTexte, substr($code, 1, 6))
            .sprintf('<text x="%d" y="%d" text-anchor="middle">%s</text>', self::MARGE_GAUCHE + 71, $yTexte, substr($code, 7, 6));

        $largeur = self::MARGE_GAUCHE + 95 + self::MARGE_DROITE;
        $hauteur = $hauteurBarres + 11;

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="100%%" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Code-barres %s">'
            .'<rect width="100%%" height="100%%" fill="#fff"/><g fill="#000">%s</g>'
            .'<g font-family="monospace" font-size="9" fill="#000">%s</g></svg>',
            $largeur, $hauteur, $code, $barres, $texte
        );
    }
}
