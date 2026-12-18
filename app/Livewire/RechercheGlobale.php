<?php

namespace App\Livewire;

use App\Support\Recherche\RechercheGlobale as Recherche;
use Illuminate\Support\HtmlString;
use Livewire\Component;

/**
 * Champ de recherche du header : pages et enregistrements dans une liste déroulante (voir App\Support\Recherche\RechercheGlobale).
 * $mobile : instance de l'overlay plein écran des petits écrans (sans raccourci clavier, liste pleine largeur).
 */
class RechercheGlobale extends Component
{
    public string $terme = '';

    public bool $mobile = false;

    public function vider(): void
    {
        $this->terme = '';
    }

    public function render()
    {
        $groupes = auth()->check() ? Recherche::rechercher($this->terme, auth()->user()) : [];

        return view('livewire.recherche-globale', [
            'groupes'   => $groupes,
            'assezLong' =>mb_strlen(trim($this->terme)) >= Recherche::MIN_CARACTERES,
        ]);
    }

    /** Texte échappé, partie correspondant au terme surlignée (sans tenir compte de la casse). */
    public function surligner(?string $texte): HtmlString
    {
        $texte = (string) $texte;
        $terme = trim($this->terme);
        $debut = $terme === '' ? false : mb_stripos($texte, $terme);

        if ($debut === false) {
            return new HtmlString(e($texte));
        }

        $longueur = mb_strlen($terme);

        return new HtmlString(
            e(mb_substr($texte, 0, $debut))
            .'<mark class="p-0 bg-warning-light">'.e(mb_substr($texte, $debut, $longueur)).'</mark>'
            .e(mb_substr($texte, $debut + $longueur))
        );
    }
}
