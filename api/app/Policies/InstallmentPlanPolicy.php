<?php

namespace App\Policies;

use App\Models\InstallmentPlan;
use App\Models\User;

class InstallmentPlanPolicy
{
    /** Seul le payeur voit son échéancier (l'accès administrateur sera ajouté au Lot 6B-3). */
    public function view(User $user, InstallmentPlan $plan): bool
    {
        return (int) $plan->payer_id === (int) $user->getKey();
    }
}
