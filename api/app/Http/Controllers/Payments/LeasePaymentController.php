<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payments;

use App\Enums\InstallmentPlanStatus;
use App\Enums\InstallmentStatus;
use App\Enums\LeaseStatus;
use App\Enums\PaymentPurpose;
use App\Enums\RentPaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leases\StorePaymentPlanRequest;
use App\Http\Resources\PaymentResource;
use App\Models\InstallmentPlan;
use App\Models\Lease;
use App\Models\RentPayment;
use App\Models\User;
use App\Services\Payments\Installments\InstallmentPlanService;
use App\Services\Payments\PaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Ouvre le paiement de la caution ou d'un loyer. L'échéancier est créé au
 * premier paiement ; les versements suivants passent par InstallmentPlanController.
 */
class LeasePaymentController extends Controller
{
    public function __construct(
        private readonly InstallmentPlanService $plans,
        private readonly PaymentService $payments,
    ) {}

    public function deposit(Request $request, Lease $lease): JsonResponse
    {
        return $this->open($request->user(), $lease, $lease, PaymentPurpose::Deposit, $lease->deposit_amount, 1);
    }

    public function rent(StorePaymentPlanRequest $request, RentPayment $rentPayment): JsonResponse
    {
        if ($rentPayment->status === RentPaymentStatus::Paid) {
            return $this->conflict('Ce loyer est déjà payé.');
        }

        return $this->open(
            $request->user(),
            $rentPayment->lease,
            $rentPayment,
            $rentPayment->month_number === 1 ? PaymentPurpose::FirstRent : PaymentPurpose::MonthlyRent,
            $rentPayment->rent_amount + (int) $rentPayment->charges_amount,
            $request->integer('installments'),
        );
    }

    private function open(User $user, Lease $lease, Lease|RentPayment $payable, PaymentPurpose $purpose, int $total, int $count): JsonResponse
    {
        if ($user->id !== $lease->tenant_id) {
            return response()->json(['message' => 'Ce paiement ne vous concerne pas.'], 403);
        }
        if ($lease->status === LeaseStatus::Terminated) {
            return $this->conflict('Ce bail est terminé.');
        }

        try {
            $payment = DB::transaction(function () use ($user, $lease, $payable, $purpose, $total, $count) {
                // Verrou : un double appui n'ouvre pas deux échéanciers.
                Lease::query()->whereKey($lease->id)->lockForUpdate()->first();
                $plan = $this->planFor($user, $payable, $purpose, $total, $count);
                $next = $plan->installments()->where('status', InstallmentStatus::Pending->value)->first();
                if ($next === null) {
                    throw new DomainException('Ce paiement est déjà réglé.');
                }

                return $this->plans->startPayment($next, $user, $this->payments);
            });
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->conflict($e->getMessage());
        }

        return response()->json(new PaymentResource($payment), 201);
    }

    /** Garde l'échéancier entamé ; en refait un si le nombre de versements change avant le premier paiement. */
    private function planFor(User $user, Lease|RentPayment $payable, PaymentPurpose $purpose, int $total, int $count): InstallmentPlan
    {
        $plan = $payable->paymentPlan()->first();
        if ($plan instanceof InstallmentPlan) {
            $started = $plan->installments->contains(fn ($installment) => $installment->status === InstallmentStatus::Paid
                || $this->plans->inFlightPayment($installment) !== null
                || $installment->penalty_applied_at !== null);
            if ($started || $plan->installments_count === $count) {
                return $plan;
            }
            $plan->update(['status' => InstallmentPlanStatus::Cancelled]);
        }

        $today = now()->toImmutable()->startOfDay();
        $dueOn = $payable instanceof RentPayment ? $payable->due_date->toImmutable()->startOfDay() : $today;

        return $this->plans->create($user, $payable, $purpose, $total, $count, $dueOn->max($today));
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 409);
    }
}
