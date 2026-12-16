<?php

namespace App\Support;

use App\Models\Boutique;
use App\Models\Fournisseur;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

/**
 * Produits à réapprovisionner et message WhatsApp pour les commander à un fournisseur.
 *
 * Le message part par un lien « wa.me » qui ouvre WhatsApp avec le texte déjà écrit :
 * rien n'est envoyé automatiquement, l'utilisateur relit puis appuie sur Envoyer.
 */
final class Reapprovisionnement
{
    /**
     * Produits suivis en stock : épuisés (stock ≤ 0) et en stock bas (stock > 0 et ≤ seuil d'alerte).
     * Stock en une requête, même règle que Product::stock_actuel.
     *
     * @return array{epuises: Collection<int, Product>, bas: Collection<int, Product>}
     */
    public static function produits(): array
    {
        $produits = Product::query()
            ->where('is_suppliable', true)
            ->withSum('stockMovements as entrees', 'quantite')
            ->withSum(['commandeItems as vendus' => fn ($q) => $q->whereHas('commande', fn ($c) => $c->where('statut', 'payee'))], 'quantite')
            ->orderBy('name')
            ->get()
            ->each(function (Product $produit) {
                $produit->stock = (float) $produit->entrees - (float) $produit->vendus;
            });

        return [
            'epuises' => $produits->filter(fn (Product $p) => $p->stock <= 0)->values(),
            'bas'     => $produits->filter(fn (Product $p) => $p->stock > 0
                && $p->seuil_alerte !== null && $p->stock <= (float) $p->seuil_alerte)->values(),
        ];
    }

    /** Fournisseur qui a le plus souvent livré ces produits (approvisionnements passés), ou null. */
    public static function fournisseurHabituel(Collection $produits): ?Fournisseur
    {
        if ($produits->isEmpty()) {
            return null;
        }

        $id = StockMovement::query()
            ->whereIn('product_id', $produits->pluck('id'))
            ->whereNotNull('fournisseur_id')
            ->whereHas('fournisseur')
            ->selectRaw('fournisseur_id, count(*) as livraisons')
            ->groupBy('fournisseur_id')
            ->orderByDesc('livraisons')
            ->value('fournisseur_id');

        return $id ? Fournisseur::find($id) : null;
    }

    /**
     * Message à partir du modèle des Paramètres de la boutique, variables remplacées.
     *
     * @param  array{epuises: Collection, bas: Collection}  $produits
     */
    public static function message(?Fournisseur $fournisseur, array $produits): string
    {
        $boutique = Boutique::current();

        // {ruptures} et {stock_bas} : la liste seule ; {produits} : les deux listes avec leur titre.
        $ruptures = $produits['epuises']
            ->map(fn (Product $p) => '- '.$p->name)
            ->implode("\n");

        $stockBas = $produits['bas']
            ->map(fn (Product $p) => '- '.$p->name.' : '.self::quantite($p->stock).' '.$p->unite
                .' restant'.($p->stock > 1 ? 's' : '').' (seuil '.self::quantite($p->seuil_alerte).')')
            ->implode("\n");

        $listes = trim(($ruptures !== '' ? "En rupture :\n".$ruptures : '')."\n\n".($stockBas !== '' ? "Stock bas :\n".$stockBas : ''));

        $texte = strtr($boutique->modeleWhatsapp(), [
            '{fournisseur}' => $fournisseur?->name ?? '',
            '{produits}'    => $listes,
            '{ruptures}'    => $ruptures,
            '{stock_bas}'   => $stockBas,
            '{boutique}'    => (string) $boutique->nom,
            '{telephone}'   => (string) $boutique->telephone,
            '{date}'        => now()->format('d/m/Y'),
        ]);

        // Variables vides : « Bonjour , » → « Bonjour, », tiret final orphelin, lignes vides en trop.
        $texte = str_replace("\r\n", "\n", $texte);
        $texte = preg_replace('/[ \t]+,/u', ',', $texte); // pas « ! » ni « ? » : l'espace avant est de règle en français
        $texte = preg_replace('/[ \t]+[—-][ \t]*$/mu', '', $texte);
        $texte = preg_replace("/\n{3,}/", "\n\n", $texte);

        return trim($texte);
    }

    /**
     * Numéro au format WhatsApp (chiffres, avec l'indicatif pays) : « 70 12 34 56 » → « 22670123456 ».
     * Un numéro déjà international (+226…, 00226…) est gardé tel quel ; null si aucun chiffre.
     */
    public static function numeroWhatsApp(?string $telephone): ?string
    {
        $telephone = trim((string) $telephone);
        $chiffres  = preg_replace('/\D/', '', $telephone);

        if ($chiffres === '') {
            return null;
        }
        if (str_starts_with($telephone, '+')) {
            return $chiffres;
        }
        if (str_starts_with($chiffres, '00')) {
            return substr($chiffres, 2);
        }

        $indicatif = Boutique::current()->indicatif();
        if (str_starts_with($chiffres, $indicatif) && strlen($chiffres) > 9) {
            return $chiffres; // indicatif déjà saisi sans « + »
        }

        return $indicatif.ltrim($chiffres, '0');
    }

    public static function lien(string $numero, string $texte): string
    {
        return 'https://wa.me/'.$numero.'?text='.rawurlencode($texte);
    }

    /** 3 → « 3 », 2.5 → « 2,5 ». */
    private static function quantite($valeur): string
    {
        return rtrim(rtrim(number_format((float) $valeur, 2, ',', ' '), '0'), ',');
    }
}
