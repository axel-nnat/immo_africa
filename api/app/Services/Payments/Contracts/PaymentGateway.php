<?php

namespace App\Services\Payments\Contracts;

use App\Services\Payments\Data\GatewayInitResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Data\PaymentIntent;
use App\Services\Payments\Exceptions\PaymentGatewayException;

/**
 * Point d'extension : CinetPay aujourd'hui, une autre passerelle demain,
 * sans réécrire le code métier (même logique que AIService à l'Étape 10).
 */
interface PaymentGateway
{
    /** @throws PaymentGatewayException */
    public function initiate(PaymentIntent $intent): GatewayInitResult;

    /** @throws PaymentGatewayException */
    public function checkStatus(string $reference): GatewayStatusResult;
}
