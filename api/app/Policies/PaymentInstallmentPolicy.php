<?php

namespace App\Policies;

use App\Models\PaymentInstallment;
use App\Models\User;

class PaymentInstallmentPolicy
{
    public function pay(User $user, PaymentInstallment $installment): bool
    {
        return (int) $installment->plan->payer_id === (int) $user->getKey();
    }
}
