<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Paiement d'un approvisionnement (comptant, acompte ou règlement d'un crédit).
 * Écrit uniquement par App\Services\Approvisionnements\Reglements.
 */
class ReglementApprovisionnement extends Model
{
    use SoftDeletes;

    protected $table = 'reglements_approvisionnement';

    public const MODES = [
        'especes'      => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'virement'     => 'Virement',
        'cheque'       => 'Chèque',
    ];

    /** Modes payés depuis la caisse du même type ; les autres sont hors caisse. */
    public const MODES_CAISSE = ['especes', 'mobile_money'];

    protected $fillable = [
        'approvisionnement_id', 'montant', 'mode_paiement', 'caisse_id', 'session_caisse_id',
        'mouvement_caisse_id', 'reference', 'paye_le', 'user_id', 'note',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'paye_le' => 'date',
    ];

    public function approvisionnement(): BelongsTo
    {
        return $this->belongsTo(Approvisionnement::class);
    }

    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    public function mouvementCaisse(): BelongsTo
    {
        return $this->belongsTo(MouvementCaisse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estEnCaisse(): bool
    {
        return in_array($this->mode_paiement, self::MODES_CAISSE, true);
    }
}
