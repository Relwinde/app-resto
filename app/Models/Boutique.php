<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Boutique extends Model
{
    /** Valeurs utilisées tant qu'aucune ligne n'existe en base. */
    public const DEFAUTS = [
        'nom'          => 'Le Sénévé',
        'slogan'       => 'Restaurant',
        'message_recu' => 'Merci de votre visite !',
        'remise_max_pourcentage' => 100,
        'taux_tva'     => 18,
    ];

    protected $fillable = [
        'nom',
        'slogan',
        'adresse',
        'ville',
        'telephone',
        'telephone_2',
        'email',
        'ifu',
        'rccm',
        'regime_imposition',
        'message_recu',
        'remise_max_pourcentage',
        'taux_tva',
    ];

    protected $casts = [
        'remise_max_pourcentage' => 'decimal:2',
        'taux_tva'               => 'decimal:2',
    ];

    /**
     * Identité de la boutique (une seule ligne), lue une fois par requête.
     */
    public static function current(): self
    {
        return once(fn () => static::query()->first() ?? new static(self::DEFAUTS));
    }

    /** « Restaurant Le Sénévé » : slogan suivi du nom. */
    protected function nomComplet(): Attribute
    {
        return Attribute::get(fn () => trim(($this->slogan ? $this->slogan.' ' : '').$this->nom));
    }

    /** URL publique du logo, changée à chaque mise à jour pour contourner le cache. */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->logo_path
            ? route('boutique.logo', ['v' => $this->updated_at?->timestamp])
            : null);
    }
}
