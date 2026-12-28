<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\InspectionCategory;
use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationListingSummary;
use App\Http\Responses\ApiResponse;
use App\Models\InspectionCriterion;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InspectionQueueController extends Controller
{
    /** Annonces en ligne : d'abord celles que personne n'a encore visitées. */
    public function index(Request $request): JsonResponse
    {
        $listings = Listing::query()
            ->where('status', ListingStatus::Published->value)
            ->orderByRaw('CASE WHEN indice_immoafrica IS NULL THEN 0 ELSE 1 END')
            ->orderBy('published_at')
            ->orderBy('id')
            ->paginate(20);

        return ApiResponse::success([
            'listings' => $listings->getCollection()->map($this->summary(...)),
            'last_page' => $listings->lastPage(),
            'total' => $listings->total(),
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Listing $listing): array
    {
        return [
            ...(array) ApplicationListingSummary::from($listing),
            'landmark' => $listing->landmark,
            'indice_immoafrica' => $listing->indice_immoafrica,
        ];
    }

    /** La grille : six rubriques pondérées et leurs critères, notés de 0 à 5. */
    public function criteria(): JsonResponse
    {
        $criteria = InspectionCriterion::query()->orderBy('display_order')->get(['id', 'category', 'label'])
            ->groupBy(fn (InspectionCriterion $criterion): string => $criterion->category->value);

        return ApiResponse::success(collect(InspectionCategory::cases())->map(fn (InspectionCategory $category): array => [
            'code' => $category->value,
            'label' => $category->label(),
            'weight' => $category->weight(),
            'criteria' => $criteria->get($category->value, collect())
                ->map(fn (InspectionCriterion $criterion): array => ['id' => $criterion->id, 'label' => $criterion->label])
                ->values(),
        ]));
    }
}
