<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presence extends Model
{
    /** statut => [libellé, couleur du badge, jours travaillés] */
    public const STATUTS = [
        'present' => ['Présent', 'success', 1.0],
        'demi'    => ['½ journée', 'info', 0.5],
        'absent'  => ['Absent', 'danger', 0.0],
        'conge'   => ['Congé', 'warning', 0.0],
    ];

    protected $fillable = ['employe_id', 'date', 'statut', 'note', 'saisi_par'];

    protected $casts = [
        'date' => 'date',
    ];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par');
    }
}
