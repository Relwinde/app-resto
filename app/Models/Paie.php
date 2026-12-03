<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paie extends Model
{
    use SoftDeletes;

    /** statut => [libellé, couleur du badge] */
    public const STATUTS = [
        'brouillon' => ['Brouillon', 'secondary'],
        'validee'   => ['Validée', 'primary'],
        'payee'     => ['Payée', 'success'],
        'annulee'   => ['Annulée', 'danger'],
    ];

    /** Modes de paiement (hors caisse). */
    public const MODES = [
        'especes'      => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'virement'     => 'Virement',
        'cheque'       => 'Chèque',
    ];

    protected $fillable = [
        'numero', 'employe_id', 'periode_debut', 'periode_fin', 'type_remuneration', 'taux',
        'jours_travailles', 'jours_absence', 'jours_conge',
        'salaire_brut', 'total_primes', 'total_retenues', 'total_avances', 'net_a_payer',
        'statut', 'valide_par', 'valide_le', 'mode_paiement', 'reference', 'paye_par', 'paye_le', 'note',
    ];

    protected $casts = [
        'periode_debut'    => 'date',
        'periode_fin'      => 'date',
        'taux'             => 'decimal:2',
        'jours_travailles' => 'decimal:1',
        'jours_absence'    => 'decimal:1',
        'jours_conge'      => 'decimal:1',
        'salaire_brut'     => 'decimal:2',
        'total_primes'     => 'decimal:2',
        'total_retenues'   => 'decimal:2',
        'total_avances'    => 'decimal:2',
        'net_a_payer'      => 'decimal:2',
        'valide_le'        => 'datetime',
        'paye_le'          => 'date',
    ];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class)->withTrashed();
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(PaieLigne::class);
    }

    public function avances(): HasMany
    {
        return $this->hasMany(Avance::class);
    }

    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function payePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paye_par');
    }

    public function estBrouillon(): bool { return $this->statut === 'brouillon'; }
    public function estValidee(): bool   { return $this->statut === 'validee'; }
    public function estPayee(): bool     { return $this->statut === 'payee'; }
    public function estAnnulee(): bool   { return $this->statut === 'annulee'; }

    /** Libellé de la période : « Décembre 2026 » pour un mois entier, sinon « du … au … ». */
    public function periodeLibelle(): string
    {
        $debut = $this->periode_debut;
        $fin   = $this->periode_fin;

        if ($debut->isSameDay($debut->copy()->startOfMonth()) && $fin->isSameDay($debut->copy()->endOfMonth())) {
            return ucfirst($debut->locale('fr')->translatedFormat('F Y'));
        }

        return 'Du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y');
    }

    public static function genererNumero(\DateTimeInterface $periode): string
    {
        $prefixe = 'PAIE-'.$periode->format('Ym').'-';
        $suivant = static::withTrashed()->where('numero', 'like', $prefixe.'%')->count() + 1;

        return $prefixe.sprintf('%04d', $suivant);
    }
}
