<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingEvaluationRequest;
use App\Http\Resources\ListingEvaluationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Models\ListingEvaluation;
use App\Services\Inspection\IndiceImmoAfricaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tome II, chapitre 2 : inspection à 47 critères -> Indice ImmoAfrica.
 * show() est volontairement public (hors auth:sanctum) quand l'annonce
 * est publiée : Tome II 2.3 précise que le détail complet, pas seulement
 * le chiffre, doit être consultable "pour qui souhaite l'examiner
 * catégorie par catégorie" — c'est le locataire potentiel, pas seulement
 * le propriétaire. Utilise $request->user('sanctum') explicitement (leçon
 * du Lot 2A : $request->user() seul ne se résout pas de façon fiable hors
 * groupe auth:sanctum).
 */
class ListingInspectionController extends Controller
{
    public function __construct(
        private readonly IndiceImmoAfricaService $indiceService,
    ) {}

    public function store(StoreListingEvaluationRequest $request, Listing $listing): JsonResponse
    {
        $evaluation = ListingEvaluation::create([
            'listing_id' => $listing->id,
            'inspector_id' => $request->user()->id,
            'category_scores' => [], // rempli immédiatement ci-dessous par le service
            'risk_flags' => $request->input('risk_flags', []),
            'inspected_at' => now(),
        ]);

        $evaluation = $this->indiceService->recordScores(
            $evaluation,
            array_map('intval', $request->input('scores')),
        );

        return ApiResponse::success(
            new ListingEvaluationResource($evaluation),
            'Inspection enregistrée, Indice ImmoAfrica recalculé.',
            201,
        );
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        $isPublic = $listing->status === ListingStatus::Published;
        $isOwner = $request->user('sanctum')?->id === $listing->owner_id;

        if (! $isPublic && ! $isOwner) {
            return ApiResponse::error('Annonce introuvable.', status: 404);
        }

        $evaluation = $listing->evaluations()->latest('inspected_at')->first();

        if ($evaluation === null) {
            return ApiResponse::error('Aucune inspection enregistrée pour cette annonce.', status: 404);
        }

        return ApiResponse::success(new ListingEvaluationResource($evaluation));
    }
}
