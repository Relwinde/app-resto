<?php

namespace App\Console\Commands;

use App\Services\Notifications\Alertes;
use Illuminate\Console\Command;

/** Alertes d'échéance des approvisionnements à crédit (planifiée chaque matin, voir Console\Kernel). */
class EcheancesApprovisionnements extends Command
{
    protected $signature = 'approvisionnements:echeances';

    protected $description = "Prévient des échéances proches ou dépassées des approvisionnements à crédit";

    public function handle(): int
    {
        Alertes::echeancesApprovisionnements();
        $this->info('Échéances des approvisionnements vérifiées.');

        return self::SUCCESS;
    }
}
