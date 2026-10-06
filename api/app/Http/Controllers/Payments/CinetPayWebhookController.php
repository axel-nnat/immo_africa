<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notification de paiement CinetPay. Route publique (pas d'authentification possible),
 * donc protégée par la signature et un limiteur dédié. Aucune redirection ici (doc CinetPay).
 */
class CinetPayWebhookController extends Controller
{
    public function handle(Request $request, PaymentService $payments): JsonResponse
    {
        $result = $payments->handleWebhook(
            $request->post(),
            $request->header('x-token'),
            $request->ip(),
        );

        return response()->json(['status' => $result->outcome], $result->httpStatus);
    }

    /** Test d'URL de notification (GET) prévu par CinetPay. */
    public function ping(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }
}
