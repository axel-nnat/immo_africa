<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\HasListingCriteriaRules;
use App\Http\Requests\SavedSearches\StoreSavedSearchRequest;
use App\Http\Requests\SavedSearches\UpdateSavedSearchRequest;
use App\Http\Resources\SavedSearchResource;
use App\Http\Responses\ApiResponse;
use App\Models\SavedSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Étape 3, Lot 3B (Tome III 1.3). Toutes les routes sont authentifiées
 * (auth:sanctum, cf. routes/api.php) — une alerte appartient toujours à
 * un utilisateur connecté, contrairement à /search qui reste public.
 *
 * Autorisation vérifiée manuellement via ->can() + ApiResponse::error(),
 * pas $this->authorize() — cohérent avec ListingController::submit() et
 * BoostOrderController::store() (Étape 2), pour garantir le même format
 * JSON standard sur un refus, sans dépendre de la façon dont le
 * gestionnaire d'exceptions global traiterait une AuthorizationException.
 */
class SavedSearchController extends Controller
{
    use HasListingCriteriaRules;

    public function index(Request $request): JsonResponse
    {
        $savedSearches = $request->user()->savedSearches()->latest()->get();

        return ApiResponse::success(SavedSearchResource::collection($savedSearches));
    }

    public function store(StoreSavedSearchRequest $request): JsonResponse
    {
        if (! $request->user()->can('create', SavedSearch::class)) {
            return ApiResponse::error(
                'Limite de 5 alertes actives atteinte. Désactivez-en une avant d\'en créer une nouvelle.',
                status: 403,
            );
        }

        $savedSearch = $request->user()->savedSearches()->create([
            'name' => $request->validated('name'),
            'criteria' => Arr::only($request->validated(), self::listingCriteriaKeys()),
            'is_active' => true,
        ]);

        return ApiResponse::success(new SavedSearchResource($savedSearch), 'Alerte créée.', 201);
    }

    public function update(UpdateSavedSearchRequest $request, SavedSearch $savedSearch): JsonResponse
    {
        if (! $request->user()->can('update', $savedSearch)) {
            return ApiResponse::error('Alerte introuvable.', status: 404);
        }

        $validated = $request->validated();

        $attributes = Arr::only($validated, ['name', 'is_active']);

        // Fusion, pas un écrasement complet (cf. UpdateSavedSearchRequest) :
        // seuls les critères réellement fournis remplacent leur clé dans
        // le JSON existant, le reste des critères déjà enregistrés reste
        // intact.
        $providedCriteria = Arr::only($validated, self::listingCriteriaKeys());
        if ($providedCriteria !== []) {
            $attributes['criteria'] = array_merge($savedSearch->criteria ?? [], $providedCriteria);
        }

        $savedSearch->update($attributes);

        return ApiResponse::success(new SavedSearchResource($savedSearch->fresh()), 'Alerte mise à jour.');
    }

    public function destroy(Request $request, SavedSearch $savedSearch): JsonResponse
    {
        if (! $request->user()->can('delete', $savedSearch)) {
            return ApiResponse::error('Alerte introuvable.', status: 404);
        }

        $savedSearch->delete();

        return ApiResponse::success(null, 'Alerte supprimée.');
    }
}
