<?php

namespace App\Support\Export;

use Illuminate\Support\Str;

/**
 * Description d'un export, indépendante du format (Excel ou page imprimable).
 */
final class Export
{
    /**
     * @param  array<int, Tableau>  $tableaux
     */
    public function __construct(
        public readonly string $titre,
        public readonly array $tableaux,
        public readonly ?string $sousTitre = null,
    ) {}

    public function nomFichier(string $extension = 'xlsx'): string
    {
        return Str::slug($this->titre).'-'.now()->format('Y-m-d').'.'.$extension;
    }

    /**
     * Libellé des filtres actifs : « Statut : Payée · Du 01/12/2026 ».
     *
     * @param  array<string, mixed>  $filtres  libellé => valeur affichée (les valeurs vides sont ignorées)
     */
    public static function filtres(array $filtres): ?string
    {
        $parties = collect($filtres)
            ->filter(fn ($valeur) => $valeur !== null && $valeur !== '')
            ->map(fn ($valeur, $libelle) => "{$libelle} : {$valeur}");

        return $parties->isEmpty() ? null : $parties->implode(' · ');
    }

    /** Date Y-m-d d'un filtre, affichée en d/m/Y (ou null si vide ou invalide). */
    public static function date(?string $valeur): ?string
    {
        if (! $valeur) {
            return null;
        }

        try {
            return \Carbon\CarbonImmutable::createFromFormat('Y-m-d', $valeur)->format('d/m/Y');
        } catch (\Throwable) {
            return null;
        }
    }
}
