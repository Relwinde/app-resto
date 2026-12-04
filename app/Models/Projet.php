<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Projet : activité ponctuelle, indépendante de l'activité quotidienne.
 * Il engage des dépenses et donne lieu à une facture adressée au partenaire.
 */
class Projet extends Model
{
    use SoftDeletes;

    /** statut => [libellé, couleur du badge] */
    public const STATUTS = [
        'en_cours' => ['En cours', 'primary'],
        'termine'  => ['Terminé', 'success'],
        'annule'   => ['Annulé', 'danger'],
    ];

    public const MESSAGE_DEPENSES_FERMEES = "Ce projet n'est plus en cours : aucune nouvelle dépense ne peut y être rattachée.";

    protected $fillable = [
        'numero', 'nom', 'partenaire_id', 'description', 'date_debut', 'date_fin', 'budget', 'statut', 'cree_par',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin'   => 'date',
        'budget'     => 'decimal:2',
    ];

    public function partenaire(): BelongsTo
    {
        return $this->belongsTo(Partenaire::class)->withTrashed();
    }

    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }

    /** La facture en cours du projet (au plus une non annulée). */
    public function factureActive(): HasOne
    {
        return $this->hasOne(Facture::class)->where('statut', '!=', 'annulee')->latest('id');
    }

    public function estEnCours(): bool { return $this->statut === 'en_cours'; }

    /**
     * Seul un projet en cours reçoit de nouvelles dépenses (bon ou hors caisse).
     * Les bons créés avant la fin du projet suivent leur circuit jusqu'au paiement.
     */
    public function accepteDepenses(): bool { return $this->estEnCours(); }

    /**
     * Indicateurs de rentabilité.
     *
     * @return array{depenses_payees: float, depenses_engagees: float, facture_ht: float, marge: float, ecart_budget: ?float}
     */
    public function bilan(): array
    {
        $parStatut = $this->depenses()
            ->toBase()
            ->selectRaw("SUM(CASE WHEN statut = 'paye' THEN montant ELSE 0 END) as payees")
            ->selectRaw("SUM(CASE WHEN statut <> 'paye' THEN montant ELSE 0 END) as engagees")
            ->first();

        $payees  = (float) ($parStatut->payees ?? 0);
        $facture = $this->factureActive()->whereIn('statut', ['emise', 'payee'])->first();
        $ht      = (float) ($facture?->total_ht ?? 0);

        return [
            'depenses_payees'   => $payees,
            'depenses_engagees' => (float) ($parStatut->engagees ?? 0),
            'facture_ht'        => $ht,
            'marge'             => $ht - $payees,
            'ecart_budget'      => $this->budget !== null ? (float) $this->budget - $payees : null,
        ];
    }

    public static function genererNumero(): string
    {
        $prefixe = 'PRJ-'.now()->format('Y').'-';
        $suivant = static::withTrashed()->where('numero', 'like', $prefixe.'%')->count() + 1;

        return $prefixe.sprintf('%04d', $suivant);
    }
}
