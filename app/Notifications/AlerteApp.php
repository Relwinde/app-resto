<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notification affichée dans la cloche du header (canal « database » seulement).
 * Les destinataires sont choisis par App\Services\Notifications\Alertes.
 */
class AlerteApp extends Notification
{
    /** catégorie => [libellé, icône Font Awesome, couleur] */
    public const CATEGORIES = [
        'caisse'    => ['Caisse', 'fa-cash-register', 'primary'],
        'stock'     => ['Stock', 'fa-boxes', 'warning'],
        'personnel' => ['Personnel', 'fa-users', 'info'],
        'projets'   => ['Projets', 'fa-project-diagram', 'success'],
    ];

    /**
     * @param string      $evenement     clé de l'événement, ex. « depense.soumise » (colonne type)
     * @param string      $categorie     clé de self::CATEGORIES
     * @param string|null $url           lien relatif vers l'écran concerné
     * @param string|null $permissionUrl permission exigée par cet écran : sans elle, le destinataire reçoit la notification sans lien
     * @param string|null $couleur       couleur du badge, sinon celle de la catégorie
     */
    public function __construct(
        public string $evenement,
        public string $categorie,
        public string $titre,
        public string $message,
        public ?string $url = null,
        public ?string $permissionUrl = null,
        public ?string $couleur = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->evenement;
    }

    public function toArray(object $notifiable): array
    {
        [, $icone, $couleur] = self::CATEGORIES[$this->categorie] ?? [null, 'fa-bell', 'secondary'];

        $lienAutorise = $this->permissionUrl === null || $notifiable->can($this->permissionUrl);

        return [
            'categorie' => $this->categorie,
            'titre'     => $this->titre,
            'message'   => $this->message,
            'url'       => $lienAutorise ? $this->url : null,
            'icone'     => $icone,
            'couleur'   => $this->couleur ?? $couleur,
        ];
    }
}
