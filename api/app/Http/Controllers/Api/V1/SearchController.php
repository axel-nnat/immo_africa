<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchListingsRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Search\ListingSearchService;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/search (Étape 3, Lot 3A — Tome III 1.3). Public,
 * volontairement hors du groupe auth:sanctum (Mode Découverte,
 * Tome III 2.1) : un visiteur non connecté doit pouvoir chercher
 * librement, sans distinction de visibilité au-delà du statut publié
 * déjà appliqué par le service.
 */
class SearchController extends Controller
{
    public function __construct(
        private readonly ListingSearchService $searchService,
    ) {}

    public function index(SearchListingsRequest $request): JsonResponse
    {
        $result = $this->searchService->search($request->validated());

        return ApiResponse::success($result);
    }
}
