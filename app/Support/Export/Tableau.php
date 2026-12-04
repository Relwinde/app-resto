<?php

namespace App\Support\Export;

/**
 * Un tableau d'un export : colonnes typées, lignes (de préférence paresseuses) et colonnes à totaliser.
 *
 * Types de colonne : texte, nombre, montant, date, dateheure.
 */
final class Tableau
{
    public const TYPES = ['texte', 'nombre', 'montant', 'date', 'dateheure'];

    /**
     * @param  array<string, string>  $colonnes  libellé => type
     * @param  iterable<int, array<int, mixed>>  $lignes  valeurs dans l'ordre des colonnes
     * @param  array<int, string>  $sommer  libellés des colonnes à totaliser
     */
    public function __construct(
        public readonly array $colonnes,
        public readonly iterable $lignes,
        public readonly ?string $titre = null,
        public readonly array $sommer = [],
    ) {
        foreach ($colonnes as $libelle => $type) {
            if (! in_array($type, self::TYPES, true)) {
                throw new \InvalidArgumentException("Type de colonne inconnu « {$type} » pour « {$libelle} ».");
            }
        }
    }

    /** @return array<int, string> */
    public function libelles(): array
    {
        return array_keys($this->colonnes);
    }

    /** @return array<int, string> */
    public function types(): array
    {
        return array_values($this->colonnes);
    }

    /** Positions des colonnes à totaliser. @return array<int, int> */
    public function positionsASommer(): array
    {
        return array_values(array_keys(array_intersect($this->libelles(), $this->sommer)));
    }

    public function aDesTotaux(): bool
    {
        return $this->positionsASommer() !== [];
    }
}
