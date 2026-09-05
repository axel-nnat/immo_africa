<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BoostPlan;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBoostOrderRequest;
use App\Http\Resources\BoostOrderResource;
use App\Http\Responses\ApiResponse;
use App\Models\BoostOrder;
use App\Models\Listing;
use App\Services\Listings\BoostOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tome III 1.2/1.7. store() crée la commande en `pending` — l'activation
 * (starts_at/ends_at, notification par quartier) est le point d'extension
 * de l'Étape 6 (webhook CinetPay confirmé), volontairement pas exposée
 * par un endpoint ici (docs/decisions/0018).
 */
class BoostOrderController extends Controller
{
    public function __construct(
        private readonly BoostOrderService $boostOrderService,
    ) {}

    public function store(StoreBoostOrderRequest $request, Listing $listing): JsonResponse
    {
        $plan = BoostPlan::from($request->validated('plan'));
        $order = $this->boostOrderService->createOrder($listing, $plan);

        return ApiResponse::success(
            new BoostOrderResource($order),
            sprintf('Commande de boost créée (%s), en attente de paiement.', $plan->label()),
            201,
        );
    }

    public function show(Request $request, BoostOrder $boostOrder): JsonResponse
    {
        if ($boostOrder->owner_id !== $request->user()->id) {
            return ApiResponse::error('Commande introuvable.', status: 404);
        }

        return ApiResponse::success(new BoostOrderResource($boostOrder));
    }
}
