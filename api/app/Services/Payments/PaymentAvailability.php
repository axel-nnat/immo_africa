<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * Dit si un paiement peut être ouvert, et s'il est simulé (décision 0042).
 *
 * Simulation : seulement sans clé CinetPay, sur un poste de développement ou
 * en test ; sur une démo (`staging`), seulement si elle a été autorisée ; en
 * production, jamais.
 */
final class PaymentAvailability
{
    public static function simulated(): bool
    {
        if (self::hasGatewayKeys()) {
            return false;
        }

        return app()->environment('local', 'testing')
            || (app()->environment('staging') && config('payments.simulated_on_staging') === true);
    }

    public static function open(): bool
    {
        return self::hasGatewayKeys() || self::simulated();
    }

    private static function hasGatewayKeys(): bool
    {
        return (string) config('cinetpay.api_key') !== '' && (string) config('cinetpay.site_id') !== '';
    }
}
