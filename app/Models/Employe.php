<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employe extends Model
{
    use SoftDeletes;

    public const TYPES = ['mensuel' => 'Mensuel', 'journalier' => 'Journalier'];

    protected $fillable = [
        'matricule', 'nom', 'prenom', 'telephone', 'poste',
        'date_embauche', 'date_depart', 'type_remuneration', 'salaire_base',
        'user_id', 'statut', 'note',
    ];

    protected $casts = [
        'date_embauche' => 'date',
        'date_depart'   => 'date',
        'salaire_base'  => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class);
    }

    public function conges(): HasMany
    {
        return $this->hasMany(Conge::class);
    }

    public function avances(): HasMany
    {
        return $this->hasMany(Avance::class);
    }

    public function paies(): HasMany
    {
        return $this->hasMany(Paie::class);
    }

    public function files(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    protected function nomComplet(): Attribute
    {
        return Attribute::get(fn () => trim($this->nom.' '.($this->prenom ?? '')));
    }

    /** Libellé du salaire : « 60 000 FCFA / mois » ou « 2 000 FCFA / jour ». */
    protected function salaireLibelle(): Attribute
    {
        return Attribute::get(fn () => number_format((float) $this->salaire_base, 0, ',', ' ').' FCFA / '
            .($this->type_remuneration === 'journalier' ? 'jour' : 'mois'));
    }

    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif');
    }

    public static function genererMatricule(): string
    {
        return sprintf('EMP-%04d', ((int) static::withTrashed()->max('id')) + 1);
    }
}
