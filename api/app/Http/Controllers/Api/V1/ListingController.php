<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Exceptions\ListingModerationConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Resources\ListingResource;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Models\SiteEvent;
use App\Services\Listings\ListingModerationService;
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
    public function __construct(private readonly ListingModerationService $moderation) {}

    public function store(StoreListingRequest $request): JsonResponse
    {
        $listing = Listing::create([
            ...$request->listingData(),
            'owner_id' => $request->user()->id,
            'status' => ListingStatus::Draft->value,
        ]);

        return ApiResponse::success(new ListingResource($listing), 'Annonce créée en brouillon.', 201);
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        $isPublic = $listing->status === ListingStatus::Published;
        // Bien loué depuis moins de 30 jours : la page reste visible avec « Déjà loué » (liens déjà partagés).
        $isRecentlyRented = $listing->status === ListingStatus::Archived
            && $listing->rented_at !== null && $listing->rented_at->gt(now()->subDays(30));
        $isViewableByOwner = $request->user('sanctum')?->can('view', $listing) ?? false;

        if (! $isPublic && ! $isRecentlyRented && ! $isViewableByOwner) {
            return ApiResponse::error('Annonce introuvable.', status: 404);
        }

        $data = (new ListingResource($listing->load(['owner', 'ownerContact'])))->resolve($request);
        // Preuve sociale : visiteurs différents sur la page ces 7 derniers jours.
        $data['views_7d'] = SiteEvent::query()
            ->where('type', 'view')
            ->where('day', '>=', now('Africa/Douala')->subDays(6)->toDateString())
            ->where('path', '/annonce/'.$listing->id)
            ->distinct()
            ->count('visitor');

        return ApiResponse::success($data);
    }

    public function update(UpdateListingRequest $request, Listing $listing): JsonResponse
    {
        $listing = $this->moderation->updateOwnerContent($listing, $request->listingData());

        return ApiResponse::success(new ListingResource($listing), 'Annonce mise à jour.');
    }

    public function indexMine(Request $request): JsonResponse
    {
        $listings = Listing::query()
            ->where('owner_id', $request->user()->id)
            ->with('ownerContact')
            ->latest()
            ->paginate(20);

        return ApiResponse::success(
            $listings->through(fn (Listing $listing) => new ListingResource($listing)),
        );
    }

    /**
     * Supprime une annonce : elle quitte tout de suite la recherche et sa
     * page n'existe plus. Suppression douce : les réservations, dossiers et
     * paiements qui la citent restent lisibles dans l'historique.
     */
    public function destroy(Request $request, Listing $listing): JsonResponse
    {
        if (! $request->user()?->can('delete', $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        $listing->unsearchable();
        $listing->delete();

        return ApiResponse::success(message: 'Annonce supprimée.');
    }

    public function submit(Request $request, Listing $listing): JsonResponse
    {
        if (! $request->user()?->can('submit', $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }
        // Une annonce archivée ne compte plus dans la limite : la remettre en ligne la recompte.
        if ($listing->status === ListingStatus::Archived && ! $request->user()->can('create', Listing::class)) {
            return ApiResponse::error('Vous avez atteint le nombre d’annonces gratuites en ligne.', status: 403);
        }

        try {
            $updated = $this->moderation->publishIfTeamListing($this->moderation->submit($listing));
        } catch (ListingModerationConflict $exception) {
            return ApiResponse::error(
                $exception->getMessage(),
                status: 409,
            );
        }

        $message = $updated->status === ListingStatus::Published
            ? 'Annonce publiée.'
            : 'Annonce envoyée en modération.';

        return ApiResponse::success(new ListingResource($updated), $message);
    }
}
