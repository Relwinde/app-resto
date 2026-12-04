<?php

namespace App\Support\Export;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Page imprimable (ou à enregistrer en PDF depuis le navigateur) d'un export.
 *
 * Les données sont préparées dans l'action Livewire, qui connaît les filtres de l'écran,
 * puis gardées 15 minutes dans le cache sous une clé aléatoire liée à l'utilisateur.
 */
final class Impression
{
    /** Au-delà, la page imprimable est tronquée : Excel reste disponible pour tout exporter. */
    public const MAX_LIGNES = 2000;

    private const DUREE = 900;

    public static function preparer(Export $export): string
    {
        $cle = Str::random(40);

        Cache::put(self::cleCache($cle), [
            'user_id' => auth()->id(),
            'document' => self::document($export),
        ], self::DUREE);

        return route('impression', $cle);
    }

    /** Document préparé pour l'utilisateur connecté, ou null (clé inconnue, expirée ou d'un autre utilisateur). */
    public static function recuperer(string $cle): ?array
    {
        $donnees = Cache::get(self::cleCache($cle));

        if (! is_array($donnees) || $donnees['user_id'] !== auth()->id()) {
            return null;
        }

        return $donnees['document'];
    }

    private static function cleCache(string $cle): string
    {
        return 'impression:'.$cle;
    }

    /** Matérialise l'export : valeurs mises en forme, lignes limitées, totaux calculés sur toutes les lignes. */
    private static function document(Export $export): array
    {
        $tableaux = [];

        foreach ($export->tableaux as $tableau) {
            $types    = $tableau->types();
            $aSommer  = $tableau->positionsASommer();
            $totaux   = array_fill_keys($aSommer, 0.0);
            $lignes   = [];
            $nombre   = 0;

            foreach ($tableau->lignes as $ligne) {
                $ligne = array_values($ligne);
                foreach ($aSommer as $i) {
                    $totaux[$i] += (float) ($ligne[$i] ?? 0);
                }
                if (++$nombre <= self::MAX_LIGNES) {
                    $lignes[] = array_map(fn ($valeur, $type) => Format::texte($valeur, $type), $ligne, $types);
                }
            }

            $tableaux[] = [
                'titre'    => $tableau->titre,
                'libelles' => $tableau->libelles(),
                'types'    => $types,
                'lignes'   => $lignes,
                'nombre'   => $nombre,
                'tronque'  => $nombre > self::MAX_LIGNES,
                'totaux'   => $tableau->aDesTotaux()
                    ? collect($types)->map(fn ($type, $i) => array_key_exists($i, $totaux) ? Format::texte($totaux[$i], $type) : null)->all()
                    : null,
            ];
        }

        return [
            'titre'     => $export->titre,
            'sousTitre' => $export->sousTitre,
            'edite_le'  => now()->format('d/m/Y à H:i'),
            'edite_par' => auth()->user()?->name,
            'tableaux'  => $tableaux,
        ];
    }
}
