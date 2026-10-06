<?php

namespace App\Jobs\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\Exceptions\PaymentGatewayException;
use App\Services\Payments\PaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Filet de sécurité planifié (toutes les 5 minutes) :
 *  a) re-vérifie les paiements « pending » dont la notification ne serait jamais arrivée,
 *     et expire ceux qui dépassent le délai ;
 *  b) relance l'initiation des paiements dont l'appel à CinetPay avait échoué (panne, 5xx).
 * Une passerelle qui répond « refusé » n'est JAMAIS relancée automatiquement.
 */
class RetryPendingPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(PaymentService $payments): void
    {
        $pollAfter = (int) config('cinetpay.retry.poll_after_minutes', 5);
        $expireAfter = (int) config('cinetpay.retry.expire_after_minutes', 60);

        Payment::query()
            ->where('provider', 'cinetpay')
            ->where('status', PaymentStatus::Pending->value)
            ->whereNotNull('provider_reference')
            ->where('updated_at', '<=', now()->subMinutes($pollAfter))
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->each(function (Payment $payment) use ($payments, $expireAfter) {
                try {
                    $fresh = $payments->reconcile($payment);
                } catch (PaymentGatewayException $e) {
                    Log::warning('payments.poll_failed', ['payment_id' => $payment->getKey(), 'message' => $e->getMessage()]);

                    return;
                }

                if (
                    $fresh !== null
                    && PaymentStatus::fromValue($fresh->status) === PaymentStatus::Pending
                    && $fresh->created_at !== null
                    && $fresh->created_at->lte(now()->subMinutes($expireAfter))
                ) {
                    $payments->expire($fresh);
                }
            });

        Payment::query()
            ->where('provider', 'cinetpay')
            ->where('status', PaymentStatus::Failed->value)
            ->where('failure_reason', 'gateway_unavailable')
            ->whereNotNull('next_retry_at')
            ->where('next_retry_at', '<=', now())
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->each(fn (Payment $payment) => $payments->retryInitiation($payment));
    }
}
