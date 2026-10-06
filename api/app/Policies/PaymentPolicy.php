<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /** Seul le payeur voit son paiement (l'accès administrateur sera ajouté au Lot 6B). */
    public function view(User $user, Payment $payment): bool
    {
        return $payment->payer_id !== null && (int) $payment->payer_id === (int) $user->getKey();
    }
}
