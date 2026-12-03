<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Avance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employe_id', 'montant', 'date', 'motif', 'mode_paiement', 'reference',
        'statut', 'paie_id', 'cree_par',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date'    => 'date',
    ];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function paie(): BelongsTo
    {
        return $this->belongsTo(Paie::class);
    }

    public function creePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /** Supprimable tant qu'elle n'est rattachée à aucune paie. */
    public function estSupprimable(): bool
    {
        return $this->statut === 'en_cours' && $this->paie_id === null;
    }
}
