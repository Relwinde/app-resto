<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Facture d'un projet, adressée au partenaire.
 * Cycle : brouillon → émise (numéro attribué) → payée ; brouillon ou émise → annulée.
 */
class Facture extends Model
{
    use SoftDeletes;

    /** statut => [libellé, couleur du badge] */
    public const STATUTS = [
        'brouillon' => ['Brouillon', 'secondary'],
        'emise'     => ['Émise', 'primary'],
        'payee'     => ['Payée', 'success'],
        'annulee'   => ['Annulée', 'danger'],
    ];

    /** Modes de règlement : espèces et mobile money entrent dans la caisse du même type. */
    public const MODES = [
        'especes'      => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'virement'     => 'Virement',
        'cheque'       => 'Chèque',
    ];

    public const MODES_CAISSE = ['especes', 'mobile_money'];

    protected $fillable = [
        'numero', 'projet_id', 'partenaire_id', 'objet', 'date_emission', 'date_echeance',
        'taux_tva', 'total_ht', 'montant_tva', 'total_ttc', 'statut', 'emise_par',
        'mode_paiement', 'reference', 'paye_le', 'paye_par', 'caisse_id', 'note', 'cree_par',
    ];

    protected $casts = [
        'date_emission' => 'date',
        'date_echeance' => 'date',
        'paye_le'       => 'date',
        'taux_tva'      => 'decimal:2',
        'total_ht'      => 'decimal:2',
        'montant_tva'   => 'decimal:2',
        'total_ttc'     => 'decimal:2',
    ];

    public function projet(): BelongsTo
    {
        return $this->belongsTo(Projet::class)->withTrashed();
    }

    public function partenaire(): BelongsTo
    {
        return $this->belongsTo(Partenaire::class)->withTrashed();
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(FactureLigne::class)->orderBy('ordre')->orderBy('id');
    }

    public function mouvement(): HasOne
    {
        return $this->hasOne(MouvementCaisse::class)->where('type', 'facture');
    }

    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class);
    }

    public function emisePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emise_par');
    }

    public function payePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paye_par');
    }

    public function estBrouillon(): bool { return $this->statut === 'brouillon'; }
    public function estEmise(): bool     { return $this->statut === 'emise'; }
    public function estPayee(): bool     { return $this->statut === 'payee'; }
    public function estAnnulee(): bool   { return $this->statut === 'annulee'; }

    /** TVA facturée (taux > 0) ; sinon la facture n'affiche ni HT, ni TVA, ni TTC, seulement un total. */
    public function avecTva(): bool      { return (float) $this->taux_tva > 0; }

    /** Numéro affiché : celui de la facture, ou « Brouillon » tant qu'elle n'est pas émise. */
    public function libelle(): string
    {
        return $this->numero ?? 'Brouillon';
    }
}
