<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis UNE seule fois par paiement, après contre-vérification CinetPay.
 * Le Lot 6B y branche EscrowService (caution, premier loyer, frais).
 */
class PaymentSucceeded
{
    use Dispatchable;

    public function __construct(public Payment $payment) {}
}
