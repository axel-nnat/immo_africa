<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\InstallmentPlan;
use App\Models\PaymentInstallment;
use App\Services\Payments\Installments\InstallmentPlanService;
use App\Services\Payments\PaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InstallmentPlanController extends Controller
{
    public function show(Request $request, InstallmentPlan $plan): JsonResponse
    {
        if (! $request->user()->can('view', $plan)) {
            return response()->json(['message' => 'Vous n\'avez pas accès à cet échéancier.'], 403);
        }

        return response()->json($this->present($plan->load('installments')));
    }

    public function pay(Request $request, PaymentInstallment $installment, InstallmentPlanService $plans, PaymentService $payments): JsonResponse
    {
        if (! $request->user()->can('pay', $installment)) {
            return response()->json(['message' => 'Ce versement ne vous concerne pas.'], 403);
        }

        try {
            $payment = $plans->startPayment($installment, $request->user(), $payments);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json((new PaymentResource($payment))->response()->getData(true), 201);
    }

    /** @return array<string, mixed> */
    private function present(InstallmentPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'purpose' => $plan->purpose->value,
            'purpose_label' => $plan->purpose->label(),
            'total_amount' => $plan->total_amount,
            'installments_count' => $plan->installments_count,
            'status' => $plan->status->value,
            'completed_at' => $plan->completed_at,
            // Transparence (Tome I 7.3) : les règles de retard sont visibles AVANT tout paiement.
            'rules' => [
                'late_penalty_percent' => (float) config('payments.installments.late_penalty_percent'),
                'grace_days' => (int) config('payments.installments.grace_days'),
                'penalty_applied_once' => true,
            ],
            'installments' => $plan->installments->map(fn (PaymentInstallment $i) => [
                'id' => $i->id,
                'sequence' => $i->sequence,
                'amount' => $i->amount,
                'penalty_amount' => $i->penalty_amount,
                'total_due' => $i->totalDue(),
                'due_on' => $i->due_on->format('Y-m-d'),
                'status' => $i->status->value,
                'paid_at' => $i->paid_at,
            ])->values()->all(),
        ];
    }
}
