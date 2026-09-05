<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Resources\ListingResource;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Services\Listings\RiskScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints Tome III 5.2 / Prompt Maître Étape 2. Statut : draft ->
 * pending_moderation -> (published | rejected) -> archived. submit()
 * calcule désormais le score de risque (Lot 2D, RiskScoreService) — ce
 * score est un signal de priorisation pour la modération (Étape 8), pas
 * une porte de contournement : Tome I 7.4 est non négociable, toute
 * annonce passe par la modération humaine sans exception (docs/decisions/0017).
 */
class ListingController extends Controller
{
    public function __construct(
        private readonly RiskScoreService $riskScoreService,
    ) {}

    public function store(StoreListingRequest $request): JsonResponse
    {
        $listing = Listing::create([
            ...$request->validated(),
            'owner_id' => $request->user()->id,
            'status' => ListingStatus::Draft->value,
        ]);

        return ApiResponse::success(new ListingResource($listing), 'Annonce créée en brouillon.', 201);
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        $isPublic = $listing->status === ListingStatus::Published;
        $isViewableByOwner = $request->user('sanctum')?->can('view', $listing) ?? false;

        if (! $isPublic && ! $isViewableByOwner) {
            return ApiResponse::error('Annonce introuvable.', status: 404);
        }

        return ApiResponse::success(new ListingResource($listing));
    }

    public function update(UpdateListingRequest $request, Listing $listing): JsonResponse
    {
        $listing->update($request->validated());

        return ApiResponse::success(new ListingResource($listing->fresh()), 'Annonce mise à jour.');
    }

    public function indexMine(Request $request): JsonResponse
    {
        $listings = Listing::query()
            ->where('owner_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return ApiResponse::success(
            $listings->through(fn (Listing $listing) => new ListingResource($listing)),
        );
    }

    public function submit(Request $request, Listing $listing): JsonResponse
    {
        if (! $request->user()?->can('submit', $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        if (! in_array($listing->status, [ListingStatus::Draft, ListingStatus::Rejected], true)) {
            return ApiResponse::error(
                'Seule une annonce en brouillon ou rejetée peut être soumise à modération.',
                status: 409,
            );
        }

        $riskScore = $this->riskScoreService->calculate($listing);

        $listing->forceFill([
            'status' => ListingStatus::PendingModeration,
            'risk_score' => $riskScore,
        ])->save();

        return ApiResponse::success(new ListingResource($listing->fresh()), 'Annonce envoyée en modération.');
    }
}
