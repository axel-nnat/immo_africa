<?php

namespace App\Listeners;

use App\Events\InstallmentPlanCompleted;
use App\Services\Commission\CommissionService;

/**
 * Sans effet tant qu'aucun CommissionContextResolver réel n'est branché (Lot 6C-3) : le résolveur par défaut
 * répond « pas d'agent ». C'est volontaire : on peut installer ce lot sans rien changer au comportement actuel.
 */
class AccrueCommissionOnPlanCompleted
{
    public function handle(InstallmentPlanCompleted $event): void
    {
        app(CommissionService::class)->accrue($event->plan);
    }
}
