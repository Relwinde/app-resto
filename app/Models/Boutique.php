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
        'format_recu'  => '80mm',
    ];

    /** Formats de papier du reçu de caisse : valeur => libellé. */
    public const FORMATS_RECU = [
        '58mm' => 'Ticket 58 mm',
        '80mm' => 'Ticket 80 mm',
        'a5'   => 'A5 (148 × 210 mm)',
        'a4'   => 'A4 (210 × 297 mm)',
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
        'format_recu',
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

    /** Format du reçu de caisse, « 80mm » si non réglé ou inconnu. */
    public function formatRecu(): string
    {
        return array_key_exists((string) $this->format_recu, self::FORMATS_RECU) ? $this->format_recu : '80mm';
    }

    /** Reçu sur ticket (imprimante thermique) plutôt que sur une feuille A5 / A4. */
    public function recuEstTicket(): bool
    {
        return in_array($this->formatRecu(), ['58mm', '80mm'], true);
    }

    /** Taille de la fenêtre qui ouvre le reçu (window.open) : étroite pour un ticket, large pour A5 / A4. */
    public function fenetreRecu(): string
    {
        return $this->recuEstTicket() ? 'width=420,height=640' : 'width=900,height=800';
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
