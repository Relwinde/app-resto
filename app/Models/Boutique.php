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
        'indicatif_telephone' => '226',
    ];

    /** Message WhatsApp de réapprovisionnement utilisé tant qu'aucun n'est saisi dans les Paramètres. */
    public const MESSAGE_WHATSAPP_DEFAUT = "Bonjour {fournisseur},\n\nNous souhaitons nous réapprovisionner.\n\n{produits}\n\nMerci de nous indiquer vos disponibilités et vos prix.\n{boutique} — {telephone}";

    /** Variables du message WhatsApp : variable => description (affichée dans les Paramètres). */
    public const VARIABLES_WHATSAPP = [
        '{fournisseur}' => 'nom du fournisseur choisi',
        '{produits}'    => 'produits en rupture puis en stock bas, avec leurs titres',
        '{ruptures}'    => 'liste des produits en rupture (sans titre)',
        '{stock_bas}'   => 'liste des produits en stock bas (sans titre)',
        '{boutique}'    => 'nom de la boutique',
        '{telephone}'   => 'téléphone de la boutique',
        '{date}'        => 'date du jour',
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
        'indicatif_telephone',
        'email',
        'ifu',
        'rccm',
        'regime_imposition',
        'message_recu',
        'format_recu',
        'message_whatsapp',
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

    /** Modèle du message WhatsApp : celui des Paramètres, ou le message par défaut. */
    public function modeleWhatsapp(): string
    {
        return trim((string) $this->message_whatsapp) !== '' ? $this->message_whatsapp : self::MESSAGE_WHATSAPP_DEFAUT;
    }

    /** Indicatif pays ajouté devant les numéros locaux (226 si non réglé). */
    public function indicatif(): string
    {
        return preg_replace('/\D/', '', (string) $this->indicatif_telephone) ?: '226';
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
