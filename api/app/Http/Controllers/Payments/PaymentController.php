<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Consultation du statut d'un paiement (l'app l'interroge au retour de la page CinetPay).
 * Volontairement AUCUN endpoint de création ici : les montants sont dérivés côté serveur
 * depuis le bail ou la candidature (Lot 6B), jamais fournis par le client.
 */
class PaymentController extends Controller
{
    public function show(Request $request, Payment $payment): JsonResponse
    {
        // Contrôle manuel plutôt que $this->authorize() : format d'erreur JSON homogène.
        if (! $request->user()->can('view', $payment)) {
            return response()->json(['message' => 'Vous n\'avez pas accès à ce paiement.'], 403);
        }

        return response()->json((new PaymentResource($payment))->response()->getData(true));
    }
}
