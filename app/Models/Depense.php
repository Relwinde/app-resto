<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Depense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'caisse_id', 'session_caisse_id', 'projet_id', 'user_id', 'valide_par', 'paye_par',
        'montant', 'motif', 'beneficiaire', 'note', 'statut', 'valide_le', 'paye_le',
        'hors_caisse', 'mode_paiement', 'reference',
    ];

    protected $casts = [
        'montant'     => 'decimal:2',
        'valide_le'   => 'datetime',
        'paye_le'     => 'datetime',
        'hors_caisse' => 'boolean',
    ];

    /** Projet auquel la dépense est rattachée (null pour une dépense de l'activité quotidienne). */
    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class)->withTrashed();
    }

    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function payePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paye_par');
    }

    public function mouvement(): HasOne
    {
        return $this->hasOne(MouvementCaisse::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    public function estEdite(): bool     { return $this->statut === 'edite'; }
    public function estEnAttente(): bool { return $this->statut === 'en_attente'; }
    public function estValide(): bool    { return $this->statut === 'valide'; }
    public function estPaye(): bool      { return $this->statut === 'paye'; }
}
