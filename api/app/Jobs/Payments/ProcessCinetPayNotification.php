<?php

namespace App\Jobs\Payments;

use App\Services\Payments\PaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Contre-vérifie un paiement auprès de CinetPay (file Redis, jamais dans la requête HTTP). */
class ProcessCinetPayNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public int $paymentId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    public function handle(PaymentService $payments): void
    {
        $payments->reconcile($this->paymentId);
    }
}
