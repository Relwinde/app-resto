<?php

namespace App\Livewire\Comptabilite\Concerns;

use Carbon\CarbonImmutable;
use Livewire\Attributes\Url;

/**
 * Période d'un écran de comptabilité : mois, trimestre, année ou dates libres, gardée dans l'URL.
 * $du est la date de référence (n'importe quel jour du mois, du trimestre ou de l'année affichés).
 */
trait AvecPeriode
{
    public const PERIODES = ['mois' => 'Mois', 'trimestre' => 'Trimestre', 'annee' => 'Année', 'libre' => 'Dates'];

    #[Url(except: 'mois')]
    public string $periode = 'mois';

    #[Url(except: '')]
    public string $du = '';

    #[Url(except: '')]
    public string $au = '';

    /** Changement de type de période : on garde la date de référence, la fin libre suit. */
    public function updatedPeriode(): void
    {
        if (! array_key_exists($this->periode, self::PERIODES)) {
            $this->periode = 'mois';
        }
        if ($this->periode === 'libre') {
            [$debut, $fin] = $this->intervalle();
            $this->du = $debut->toDateString();
            $this->au = $fin->toDateString();
        }
    }

    /** Période précédente (-1) ou suivante (+1), de même durée. */
    public function decaler(int $sens): void
    {
        [$debut, $fin] = $this->intervalle();

        if ($this->periode === 'libre') {
            $jours    = $debut->diffInDays($fin) + 1;
            $this->du = $debut->addDays($sens * $jours)->toDateString();
            $this->au = $fin->addDays($sens * $jours)->toDateString();

            return;
        }

        $nouveauDebut = match ($this->periode) {
            'annee'     => $debut->addYearsNoOverflow($sens),
            'trimestre' => $debut->addMonthsNoOverflow(3 * $sens),
            default     => $debut->addMonthsNoOverflow($sens),
        };

        $this->du = $nouveauDebut->toDateString();
    }

    /** @return array{CarbonImmutable, CarbonImmutable} début (00:00) et fin (23:59:59) */
    public function intervalle(): array
    {
        $reference = $this->date($this->du) ?? CarbonImmutable::today();

        return match ($this->periode) {
            'annee'     => [$reference->startOfYear(), $reference->endOfYear()],
            'trimestre' => [$reference->startOfQuarter(), $reference->endOfQuarter()],
            'libre'     => $this->intervalleLibre($reference),
            default     => [$reference->startOfMonth(), $reference->endOfMonth()],
        };
    }

    /** Période précédente de même durée (comparaison du compte de résultat). */
    public function intervallePrecedent(): array
    {
        [$debut, $fin] = $this->intervalle();

        return match ($this->periode) {
            'annee'     => [$debut->subYearNoOverflow(), $fin->subYearNoOverflow()->endOfYear()],
            'trimestre' => [$debut->subMonthsNoOverflow(3), $debut->subDay()->endOfDay()],
            'libre'     => [$debut->subDays($debut->diffInDays($fin) + 1), $debut->subDay()->endOfDay()],
            default     => [$debut->subMonthNoOverflow(), $debut->subDay()->endOfDay()],
        };
    }

    public function libellePeriode(): string
    {
        [$debut, $fin] = $this->intervalle();

        return match ($this->periode) {
            'annee'     => (string) $debut->year,
            'trimestre' => 'T'.$debut->quarter.' '.$debut->year,
            'libre'     => 'Du '.$debut->format('d/m/Y').' au '.$fin->format('d/m/Y'),
            default     => ucfirst($debut->locale('fr')->translatedFormat('F Y')),
        };
    }

    private function intervalleLibre(CarbonImmutable $reference): array
    {
        $fin = $this->date($this->au) ?? $reference->endOfMonth();
        if ($fin->lt($reference)) {
            $fin = $reference;
        }

        return [$reference->startOfDay(), $fin->endOfDay()];
    }

    private function date(string $valeur): ?CarbonImmutable
    {
        if ($valeur === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $valeur) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
