<?php

namespace App\Services\Paie;

use App\Models\Avance;
use App\Models\Employe;
use App\Models\Paie;
use App\Models\Presence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Règles de calcul et cycle de vie des paies (paiements hors caisse).
 *
 * Net = brut + primes − retenues − avances
 *  - journalier : brut = jours travaillés (présent = 1, ½ journée = 0,5) × taux journalier
 *  - mensuel    : brut = salaire mensuel ; prorata et absences se saisissent en retenues
 */
class CalculPaie
{
    /**
     * Jours pointés sur la période.
     *
     * @return array{travailles: float, absence: float, conge: float}
     */
    public function joursPointes(int $employeId, CarbonInterface $debut, CarbonInterface $fin): array
    {
        $parStatut = Presence::query()
            ->where('employe_id', $employeId)
            ->whereBetween('date', [$debut->toDateString(), $fin->toDateString()])
            ->selectRaw('statut, COUNT(*) as nb')
            ->groupBy('statut')
            ->pluck('nb', 'statut');

        return [
            'travailles' => (float) ($parStatut['present'] ?? 0) + 0.5 * (float) ($parStatut['demi'] ?? 0),
            'absence'    => (float) ($parStatut['absent'] ?? 0),
            'conge'      => (float) ($parStatut['conge'] ?? 0),
        ];
    }

    /** Une paie non annulée existe-t-elle déjà pour cet employé sur une période qui chevauche ? */
    public function chevauchement(int $employeId, CarbonInterface $debut, CarbonInterface $fin, ?int $saufPaieId = null): bool
    {
        return Paie::query()
            ->where('employe_id', $employeId)
            ->where('statut', '!=', 'annulee')
            ->when($saufPaieId, fn ($q) => $q->where('id', '!=', $saufPaieId))
            ->whereDate('periode_debut', '<=', $fin->toDateString())
            ->whereDate('periode_fin', '>=', $debut->toDateString())
            ->exists();
    }

    /**
     * Crée la paie brouillon d'un employé et y rattache ses avances en cours.
     *
     * @throws RuntimeException si une paie chevauche déjà la période
     */
    public function preparer(Employe $employe, CarbonInterface $debut, CarbonInterface $fin): Paie
    {
        if ($this->chevauchement($employe->id, $debut, $fin)) {
            throw new RuntimeException("Une paie existe déjà pour {$employe->nom_complet} sur cette période.");
        }

        return DB::transaction(function () use ($employe, $debut, $fin) {
            $paie = Paie::create([
                'numero'            => Paie::genererNumero($debut),
                'employe_id'        => $employe->id,
                'periode_debut'     => $debut->toDateString(),
                'periode_fin'       => $fin->toDateString(),
                'type_remuneration' => $employe->type_remuneration,
                'taux'              => $employe->salaire_base,
                'statut'            => 'brouillon',
            ]);

            $this->rattacherAvances($paie);
            $this->recalculer($paie);

            return $paie;
        });
    }

    /** Rattache à un brouillon les avances en cours de l'employé, datées jusqu'à la fin de période. */
    public function rattacherAvances(Paie $paie): int
    {
        $this->exigerBrouillon($paie);

        $nb = Avance::query()
            ->where('employe_id', $paie->employe_id)
            ->where('statut', 'en_cours')
            ->whereNull('paie_id')
            ->whereDate('date', '<=', $paie->periode_fin->toDateString())
            ->update(['paie_id' => $paie->id]);

        $this->recalculer($paie);

        return $nb;
    }

    public function detacherAvance(Paie $paie, Avance $avance): void
    {
        $this->exigerBrouillon($paie);

        if ($avance->paie_id === $paie->id) {
            $avance->update(['paie_id' => null]);
        }

        $this->recalculer($paie);
    }

    /** Recalcule jours, brut et totaux d'un brouillon (après pointage, lignes ou avances modifiés). */
    public function recalculer(Paie $paie): Paie
    {
        $this->exigerBrouillon($paie);

        $jours = $this->joursPointes($paie->employe_id, $paie->periode_debut, $paie->periode_fin);
        $taux  = (float) $paie->taux;
        $brut  = $paie->type_remuneration === 'journalier' ? $jours['travailles'] * $taux : $taux;

        $lignes   = $paie->lignes()->get();
        $primes   = (float) $lignes->where('type', 'prime')->sum('montant');
        $retenues = (float) $lignes->where('type', 'retenue')->sum('montant');
        $avances  = (float) $paie->avances()->sum('montant');

        $paie->update([
            'jours_travailles' => $jours['travailles'],
            'jours_absence'    => $jours['absence'],
            'jours_conge'      => $jours['conge'],
            'salaire_brut'     => round($brut, 2),
            'total_primes'     => $primes,
            'total_retenues'   => $retenues,
            'total_avances'    => $avances,
            'net_a_payer'      => round($brut + $primes - $retenues - $avances, 2),
        ]);

        return $paie;
    }

    public function valider(Paie $paie): void
    {
        $this->recalculer($paie);

        if ((float) $paie->net_a_payer < 0) {
            throw new RuntimeException('Le net à payer est négatif : retirez une avance ou ajustez les retenues avant de valider.');
        }

        $paie->update([
            'statut'     => 'validee',
            'valide_par' => auth()->id(),
            'valide_le'  => now(),
        ]);
    }

    /**
     * Enregistre le paiement (hors caisse) : aucun mouvement de caisse n'est créé.
     *
     * @param array{mode_paiement: string, reference?: ?string, paye_le: string} $paiement
     */
    public function payer(Paie $paie, array $paiement): void
    {
        if (! $paie->estValidee()) {
            throw new RuntimeException('Seule une paie validée peut être payée.');
        }

        DB::transaction(function () use ($paie, $paiement) {
            $paie->update([
                'statut'        => 'payee',
                'mode_paiement' => $paiement['mode_paiement'],
                'reference'     => $paiement['reference'] ?? null,
                'paye_le'       => $paiement['paye_le'],
                'paye_par'      => auth()->id(),
            ]);

            $paie->avances()->update(['statut' => 'deduite']);
        });
    }

    /** Annule un brouillon ou une paie validée : les avances redeviennent disponibles. */
    public function annuler(Paie $paie): void
    {
        if (! $paie->estBrouillon() && ! $paie->estValidee()) {
            throw new RuntimeException('Une paie payée ou déjà annulée ne peut pas être annulée.');
        }

        DB::transaction(function () use ($paie) {
            $paie->avances()->update(['paie_id' => null, 'statut' => 'en_cours']);
            $paie->update(['statut' => 'annulee']);
        });
    }

    private function exigerBrouillon(Paie $paie): void
    {
        if (! $paie->estBrouillon()) {
            throw new RuntimeException('Cette paie n\'est plus modifiable.');
        }
    }
}
