<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Commande extends Model
{
    use SoftDeletes;

    public const MODES = ['especes' => 'Espèces', 'mobile_money' => 'Mobile Money'];

    protected $fillable = [
        'numero', 'caisse_id', 'session_caisse_id', 'user_id',
        'table_numero', 'client_nom', 'statut', 'note', 'montant_total',
        'remise_type', 'remise_valeur', 'remise_montant', 'remise_par',
    ];

    protected $casts = [
        'montant_total'  => 'decimal:2',
        'remise_valeur'  => 'decimal:2',
        'remise_montant' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Commande $commande) {
            $commande->items()->delete();
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(CommandeProduit::class);
    }

    /** Encaissements de la commande : un par mode de paiement (paiement mixte possible). */
    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementCaisse::class)->where('type', 'encaissement');
    }

    public function remisePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remise_par');
    }

    /** Montant à payer : total brut des lignes moins la remise. */
    protected function montantNet(): Attribute
    {
        return Attribute::get(fn () => max(0, (float) $this->montant_total - (float) $this->remise_montant));
    }

    /** « Espèces + Mobile Money », d'après les encaissements de la commande. */
    protected function modesPaiement(): Attribute
    {
        return Attribute::get(fn () => $this->mouvements
            ->pluck('mode_paiement')
            ->unique()
            ->map(fn ($m) => self::MODES[$m] ?? $m)
            ->implode(' + ') ?: null);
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

    public function recalculerTotal(): void
    {
        $this->update(['montant_total' => $this->items()->sum('sous_total')]);
    }

    public function estModifiable(): bool
    {
        return in_array($this->statut, ['en_attente', 'en_preparation', 'servie']);
    }

    public static function genererNumero(): string
    {
        $date     = now()->format('Ymd');
        $derniere = static::whereDate('created_at', today())->count() + 1;
        return sprintf('CMD-%s-%04d', $date, $derniere);
    }
}
