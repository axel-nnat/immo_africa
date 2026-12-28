<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\BoostOrderStatus;
use App\Enums\DepositStatus;
use App\Enums\PaymentPurpose;
use App\Enums\RentEscrowStatus;
use App\Enums\RentPaymentStatus;
use App\Events\InstallmentPlanCompleted;
use App\Events\PaymentSucceeded;
use App\Models\BoostOrder;
use App\Models\Lease;
use App\Models\RentPayment;
use App\Services\Escrow\EscrowService;
use App\Services\Leases\RentScheduleService;
use App\Services\Listings\BoostOrderService;

/** Donne son effet à un paiement confirmé : caution, loyer ou mise en avant. */
class ApplySettledPayment
{
    public function __construct(
        private readonly EscrowService $escrow,
        private readonly RentScheduleService $rents,
        private readonly BoostOrderService $boosts,
    ) {}

    public function handlePlan(InstallmentPlanCompleted $event): void
    {
        $payable = $event->plan->payable;

        if ($payable instanceof Lease
            && $event->plan->purpose === PaymentPurpose::Deposit
            && $payable->deposit_status === DepositStatus::Pending) {
            $this->escrow->markDepositReceived($payable);
        }

        if ($payable instanceof RentPayment && $payable->status !== RentPaymentStatus::Paid) {
            $this->rents->markAsPaid($payable);

            if ($event->plan->purpose === PaymentPurpose::FirstRent
                && $payable->lease->first_rent_status === RentEscrowStatus::Pending) {
                $this->escrow->markFirstRentReceived($payable->lease);
            }
        }
    }

    public function handlePayment(PaymentSucceeded $event): void
    {
        $order = $event->payment->payable;

        if ($order instanceof BoostOrder && $order->status === BoostOrderStatus::Pending) {
            $this->boosts->activate($order);
        }
    }
}
