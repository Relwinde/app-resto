<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Approvisionnement extends Model
{
    use SoftDeletes;

    /** Statut de paiement => [libellé, couleur du badge]. */
    public const STATUTS_PAIEMENT = [
        'paye'    => ['Payé', 'success'],
        'partiel' => ['Partiel', 'warning'],
        'a_payer' => ['À payer', 'danger'],
    ];

    /** Jours avant l'échéance où l'alerte « échéance proche » est envoyée. */
    public const JOURS_ALERTE_ECHEANCE = 3;

    protected $fillable = [
        'numero', 'fournisseur_id', 'caisse_id', 'session_caisse_id', 'user_id',
        'montant_total', 'montant_paye', 'date_echeance', 'alerte_echeance', 'note',
    ];

    protected $casts = [
        'montant_total' => 'decimal:2',
        'montant_paye'  => 'decimal:2',
        'date_echeance' => 'date',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Approvisionnement $approvisionnement) {
            $approvisionnement->lignes()->delete();
        });
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    public function sessionCaisse(): BelongsTo
    {
        return $this->belongsTo(SessionCaisse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mouvement(): HasOne
    {
        return $this->hasOne(MouvementCaisse::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function reglements(): HasMany
    {
        return $this->hasMany(ReglementApprovisionnement::class);
    }

    /** Montant restant dû au fournisseur. */
    protected function resteAPayer(): Attribute
    {
        return Attribute::get(fn () => max(0, round((float) $this->montant_total - (float) $this->montant_paye, 2)));
    }

    /** « paye », « partiel » ou « a_payer » (clé de STATUTS_PAIEMENT). */
    protected function statutPaiement(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->reste_a_payer <= 0       => 'paye',
            (float) $this->montant_paye > 0 => 'partiel',
            default                         => 'a_payer',
        });
    }

    /** Reste dû et échéance dépassée. */
    protected function enRetard(): Attribute
    {
        return Attribute::get(fn () => $this->reste_a_payer > 0 && $this->date_echeance !== null && $this->date_echeance->lt(today()));
    }

    /** Approvisionnements dont il reste quelque chose à payer. */
    public function scopeAvecReste(Builder $query): Builder
    {
        return $query->whereColumn('montant_paye', '<', 'montant_total');
    }

    /** Reste dû et échéance dépassée (requête ; l'attribut en_retard dit la même chose pour un approvisionnement chargé). */
    public function scopeEcheanceDepassee(Builder $query): Builder
    {
        return $query->avecReste()->whereNotNull('date_echeance')->whereDate('date_echeance', '<', today());
    }

    public function recalculerTotal(): void
    {
        $this->update(['montant_total' => $this->lignes()->sum('prix_achat')]);
    }

    public static function genererNumero(): string
    {
        $date     = now()->format('Ymd');
        $derniere = static::whereDate('created_at', today())->count() + 1;
        return sprintf('APP-%s-%04d', $date, $derniere);
    }
}
