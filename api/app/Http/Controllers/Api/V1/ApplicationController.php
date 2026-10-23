<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\PricePeriod;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Applications\DecideApplicationRequest;
use App\Http\Requests\Applications\StoreApplicationRequest;
use App\Http\Resources\ApplicationOwnerResource;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Listing;
use App\Services\Applications\ApplicationStateMachine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $applications = Application::query()
            ->when($user->role === 'seeker', fn ($q) => $q->where('seeker_id', $user->id))
            ->when($user->role === 'owner', fn ($q) => $q->whereHas(
                'listing',
                fn ($q) => $q->where('owner_id', $user->id)
            )->whereIn('status', [
                ApplicationStatus::ForwardedToOwner->value,
                ApplicationStatus::Accepted->value,
                ApplicationStatus::Rejected->value,
                ApplicationStatus::LeaseSigned->value,
            ]))
            ->with('listing')
            ->latest()
            ->paginate(20);

        $resourceClass = $user->role === 'owner' ? ApplicationOwnerResource::class : ApplicationResource::class;

        return response()->json([
            'success' => true,
            'data' => $resourceClass::collection($applications),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'total' => $applications->total(),
            ],
        ]);
    }

    public function store(StoreApplicationRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->can('create', Application::class)) {
            return $this->forbidden();
        }

        $listing = Listing::findOrFail($request->integer('listing_id'));

        // Garde-fou : une candidature longue durée ne s'applique qu'à une
        // annonce en tarification mensuelle. On s'appuie sur `price_period`
        // (valeur "month" confirmée) plutôt que sur les valeurs exactes de
        // l'enum `usage_class`, non confirmées à ce stade — voir MANIFEST.md.
        if ($listing->price_period !== PricePeriod::Month) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_LISTING_PRICE_PERIOD',
                    'message' => "Cette annonce n'est pas en tarification mensuelle — utilise le parcours de réservation courte durée (classe Évènement) pour ce bien.",
                ],
            ], 422);
        }

        $application = Application::create([
            'listing_id' => $listing->id,
            'seeker_id' => $user->id,
            'status' => ApplicationStatus::Draft,
            'is_diaspora' => $request->boolean('is_diaspora'),
            'documents' => $request->input('documents'),
            'guarantor_info' => $request->input('guarantor_info'),
            'desired_start_date' => $request->input('desired_start_date'),
            'lease_duration_months' => $request->input('lease_duration_months', 12),
            'security_deposit_months' => $request->input('security_deposit_months'),
        ]);

        return response()->json([
            'success' => true,
            'data' => new ApplicationResource($application),
        ], 201);
    }

    public function show(Request $request, Application $application): JsonResponse
    {
        if (! $request->user()->can('view', $application)) {
            return $this->forbidden();
        }

        $resource = $request->user()->id === $application->listing->owner_id
            ? new ApplicationOwnerResource($application)
            : new ApplicationResource($application);

        return response()->json(['success' => true, 'data' => $resource]);
    }

    /**
     * Soumission : draft -> submitted -> under_review, puis bascule
     * automatiquement vers forwarded_to_owner si le dossier est complet.
     * Tome II §3.4 ne décrit pas de modération humaine manuelle pour les
     * candidatures (contrairement aux annonces, Tome II §2.5) : la
     * vérification interne est donc automatisée ici, pas un endpoint admin
     * séparé.
     */
    public function submit(Request $request, Application $application): JsonResponse
    {
        if (! $request->user()->can('submit', $application)) {
            return $this->forbidden();
        }

        try {
            $this->stateMachine->transition($application, ApplicationStatus::Submitted);
            $this->stateMachine->transition($application, ApplicationStatus::UnderReview);

            if ($this->stateMachine->canTransition($application, ApplicationStatus::ForwardedToOwner)) {
                $this->stateMachine->transition($application, ApplicationStatus::ForwardedToOwner);
            }
        } catch (InvalidApplicationTransitionException $e) {
            return $this->transitionError($e);
        }

        return response()->json(['success' => true, 'data' => new ApplicationResource($application)]);
    }

    public function decide(DecideApplicationRequest $request, Application $application): JsonResponse
    {
        if (! $request->user()->can('decide', $application)) {
            return $this->forbidden();
        }

        $target = $request->string('decision')->toString() === 'accepted'
            ? ApplicationStatus::Accepted
            : ApplicationStatus::Rejected;

        try {
            $this->stateMachine->transition($application, $target, ['note' => $request->input('note')]);
        } catch (InvalidApplicationTransitionException $e) {
            return $this->transitionError($e);
        }

        return response()->json(['success' => true, 'data' => new ApplicationOwnerResource($application)]);
    }

    public function withdraw(Request $request, Application $application): JsonResponse
    {
        if (! $request->user()->can('withdraw', $application)) {
            return $this->forbidden();
        }

        try {
            $this->stateMachine->transition($application, ApplicationStatus::Withdrawn);
        } catch (InvalidApplicationTransitionException $e) {
            return $this->transitionError($e);
        }

        return response()->json(['success' => true, 'data' => new ApplicationResource($application)]);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => 'FORBIDDEN', 'message' => 'Action non autorisée.'],
        ], 403);
    }

    private function transitionError(InvalidApplicationTransitionException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => 'INVALID_TRANSITION', 'message' => $e->getMessage()],
        ], 422);
    }
}
