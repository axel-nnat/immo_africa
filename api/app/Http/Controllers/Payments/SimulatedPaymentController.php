<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\Payments\PaymentAvailability;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SimulatedPaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Réponse du payeur à un paiement simulé. N'existe pas là où la simulation est interdite. */
class SimulatedPaymentController extends Controller
{
    public function __invoke(Request $request, Payment $payment, SimulatedPaymentGateway $gateway, PaymentService $payments): JsonResponse
    {
        abort_unless(PaymentAvailability::simulated() && $payment->isSimulated(), 404);
        if (! $request->user()->can('view', $payment)) {
            return response()->json(['message' => 'Ce paiement ne vous concerne pas.'], 403);
        }
        $data = $request->validate(['accepted' => ['required', 'boolean']]);

        $gateway->answer((string) $payment->provider_reference, (bool) $data['accepted']);

        return response()->json(new PaymentResource($payments->reconcile($payment)));
    }
}
