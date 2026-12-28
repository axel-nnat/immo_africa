<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Resources\InstallmentPlanResource;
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

        return response()->json(new InstallmentPlanResource($plan->load('installments')));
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
}
