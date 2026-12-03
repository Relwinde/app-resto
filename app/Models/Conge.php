<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Conge extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'conge'      => 'Congé',
        'maladie'    => 'Maladie',
        'permission' => 'Permission',
        'autre'      => 'Autre',
    ];

    /** statut => [libellé, couleur du badge] */
    public const STATUTS = [
        'en_attente' => ['En attente', 'warning'],
        'approuve'   => ['Approuvé', 'success'],
        'refuse'     => ['Refusé', 'danger'],
        'annule'     => ['Annulé', 'secondary'],
    ];

    protected $fillable = [
        'employe_id', 'type', 'date_debut', 'date_fin', 'nb_jours', 'motif',
        'statut', 'demande_par', 'traite_par', 'traite_le', 'note_decision',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin'   => 'date',
        'traite_le'  => 'datetime',
    ];

    public function employe(): BelongsTo
    {
        return $this->belongsTo(Employe::class);
    }

    public function demandePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'demande_par');
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traite_par');
    }

    /**
     * Approuve la demande : chaque jour devient une présence « congé »,
     * sauf les jours déjà pointés présent ou demi-journée.
     */
    public function approuver(?string $note = null): void
    {
        DB::transaction(function () use ($note) {
            $this->update([
                'statut'        => 'approuve',
                'traite_par'    => auth()->id(),
                'traite_le'     => now(),
                'note_decision' => $note,
            ]);

            foreach (CarbonPeriod::create($this->date_debut, $this->date_fin) as $jour) {
                $presence = Presence::firstOrNew(['employe_id' => $this->employe_id, 'date' => $jour->toDateString()]);
                if (! $presence->exists || $presence->statut === 'absent') {
                    $presence->fill(['statut' => 'conge', 'saisi_par' => auth()->id()])->save();
                }
            }
        });
    }

    public function refuser(?string $note = null): void
    {
        $this->terminer('refuse', $note);
    }

    public function annuler(?string $note = null): void
    {
        $this->terminer('annule', $note);
    }

    /** Refus ou annulation : retire les présences « congé » posées par une approbation. */
    private function terminer(string $statut, ?string $note): void
    {
        DB::transaction(function () use ($statut, $note) {
            $etaitApprouve = $this->statut === 'approuve';

            $this->update([
                'statut'        => $statut,
                'traite_par'    => auth()->id(),
                'traite_le'     => now(),
                'note_decision' => $note ?? $this->note_decision,
            ]);

            if ($etaitApprouve) {
                Presence::where('employe_id', $this->employe_id)
                    ->whereBetween('date', [$this->date_debut->toDateString(), $this->date_fin->toDateString()])
                    ->where('statut', 'conge')
                    ->delete();
            }
        });
    }
}
