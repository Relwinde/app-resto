<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Partenaire : structure qui demande un projet et reçoit sa facture. */
class Partenaire extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nom', 'contact_nom', 'telephone', 'email', 'adresse', 'ifu', 'rccm', 'regime_imposition', 'note',
    ];

    public function projets(): HasMany
    {
        return $this->hasMany(Projet::class);
    }

    public function factures(): HasMany
    {
        return $this->hasMany(Facture::class);
    }
}
