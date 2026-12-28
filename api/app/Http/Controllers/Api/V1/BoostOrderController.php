<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BoostOrderStatus;
use App\Enums\BoostPlan;
use App\Enums\ListingStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBoostOrderRequest;
use App\Http\Resources\BoostOrderResource;
use App\Http\Resources\PaymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\BoostOrder;
use App\Models\Listing;
use App\Models\Payment;
use App\Services\Listings\BoostOrderService;
use App\Services\Payments\PaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tome III 1.2/1.7. store() crée la commande en `pending` ; elle n'est
 * activée que par un paiement confirmé, jamais par un endpoint
 * (docs/decisions/0018).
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

    /** Ouvre le paiement ; la mise en avant démarre quand il est confirmé (ApplySettledPayment). */
    public function pay(Request $request, BoostOrder $boostOrder, PaymentService $payments): JsonResponse
    {
        if ($boostOrder->owner_id !== $request->user()->id) {
            return ApiResponse::error('Commande introuvable.', status: 404);
        }
        if ($boostOrder->listing?->status !== ListingStatus::Published) {
            return ApiResponse::error('Cette annonce n’est plus en ligne.', status: 409);
        }

        try {
            $payment = DB::transaction(function () use ($request, $boostOrder, $payments): Payment {
                $order = BoostOrder::query()->whereKey($boostOrder->id)->lockForUpdate()->firstOrFail();
                if ($order->status !== BoostOrderStatus::Pending) {
                    throw new DomainException('Cette mise en avant est déjà payée.');
                }

                // Un double appui retrouve le paiement déjà ouvert.
                return $order->payments()->where('status', PaymentStatus::Pending->value)->latest('id')->first()
                    ?? $payments->initiate($request->user(), PaymentPurpose::Boost, $order->amount, $order);
            });
        } catch (DomainException $exception) {
            return ApiResponse::error($exception->getMessage(), status: 409);
        }

        return ApiResponse::success(new PaymentResource($payment), status: 201);
    }
}
