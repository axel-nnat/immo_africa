<?php

namespace App\Events;

use App\Models\InstallmentPlan;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis UNE seule fois, quand 100 % du montant est reçu. C'est ce signal (et non le premier versement)
 * qui déclenchera EscrowService au Lot 6B-3 : une caution ou un loyer ne sont « reçus » qu'en totalité.
 */
class InstallmentPlanCompleted
{
    use Dispatchable;

    public function __construct(public InstallmentPlan $plan) {}
}
