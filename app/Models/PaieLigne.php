<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaieLigne extends Model
{
    protected $table = 'paie_lignes';

    protected $fillable = ['paie_id', 'type', 'libelle', 'montant'];

    protected $casts = [
        'montant' => 'decimal:2',
    ];

    public function paie(): BelongsTo
    {
        return $this->belongsTo(Paie::class);
    }
}
