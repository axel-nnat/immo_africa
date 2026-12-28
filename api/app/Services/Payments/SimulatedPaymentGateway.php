<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Data\GatewayInitResult;
use App\Services\Payments\Data\GatewayStatusResult;
use App\Services\Payments\Data\PaymentIntent;
use Illuminate\Support\Facades\Cache;

/**
 * Passerelle sans argent réel : le payeur confirme ou refuse lui-même sur le
 * site. Voir PaymentAvailability pour les environnements où elle est admise.
 */
final class SimulatedPaymentGateway implements PaymentGateway
{
    public function initiate(PaymentIntent $intent): GatewayInitResult
    {
        return new GatewayInitResult(paymentUrl: '', paymentToken: $intent->reference);
    }

    public function checkStatus(string $reference): GatewayStatusResult
    {
        $payment = Payment::query()->where('provider_reference', $reference)->firstOrFail();

        return new GatewayStatusResult(
            status: PaymentStatus::fromValue(Cache::get(self::key($reference))) ?? PaymentStatus::Pending,
            amount: (int) $payment->amount,
            currency: (string) $payment->currency,
            paymentMethod: 'SIMULATION',
        );
    }

    public function answer(string $reference, bool $accepted): void
    {
        Cache::put(
            self::key($reference),
            ($accepted ? PaymentStatus::Succeeded : PaymentStatus::Failed)->value,
            now()->addHour(),
        );
    }

    private static function key(string $reference): string
    {
        return 'payments.simulated.'.$reference;
    }
}
