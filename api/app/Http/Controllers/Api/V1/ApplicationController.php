<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ApplicationStatus;
use App\Enums\ListingStatus;
use App\Enums\PricePeriod;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Applications\DecideApplicationRequest;
use App\Http\Requests\Applications\StoreApplicationRequest;
use App\Http\Resources\ApplicationOwnerResource;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use App\Services\Applications\ApplicationDocumentRequirements;
use App\Services\Applications\ApplicationDocumentStorage;
use App\Services\Applications\ApplicationStateMachine;
use App\Services\Chat\ConversationService;
use App\Services\Chat\PhoneVisibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationController extends Controller
{
    public function __construct(
        private readonly ApplicationStateMachine $stateMachine,
        private readonly ApplicationDocumentStorage $documentStorage,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $applications = Application::query()
            ->when($user->role === 'seeker', fn ($q) => $q->where('seeker_id', $user->id))
            // Un agent publie aussi des annonces : il a la même vue restreinte qu'un propriétaire.
            ->when($this->seesAsPublisher($user), fn ($q) => $q->whereHas(
                'listing',
                fn ($q) => $q->where('owner_id', $user->id)
            )->whereIn('status', [
                ApplicationStatus::ForwardedToOwner->value,
                ApplicationStatus::Accepted->value,
                ApplicationStatus::Rejected->value,
                ApplicationStatus::LeaseSigned->value,
            ]))
            ->with(['listing', 'seeker'])
            ->latest()
            ->paginate(20);

        $resourceClass = $this->seesAsPublisher($user) ? ApplicationOwnerResource::class : ApplicationResource::class;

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

        if ($listing->status !== ListingStatus::Published) {
            return $this->unavailable();
        }

        $documents = $this->documentStorage->store($user->id, [
            ApplicationDocumentRequirements::ID_DOCUMENT => $request->file('documents.id_document'),
            ApplicationDocumentRequirements::INCOME_PROOF => $request->file('documents.income_proof'),
        ]);

        if ($documents === null) {
            return $this->error('INFECTED_DOCUMENT', 'Une des pièces a été refusée par le contrôle antivirus.', 422);
        }

        $replacedDocuments = [];
        $application = DB::transaction(function () use ($request, $user, $listing, $documents, &$replacedDocuments) {
            // Verrou sur le compte : un double appui ne crée pas deux dossiers.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $existing = Application::query()
                ->where('listing_id', $listing->id)
                ->where('seeker_id', $user->id)
                ->whereNotIn('status', [ApplicationStatus::Rejected->value, ApplicationStatus::Withdrawn->value])
                ->get();

            if ($existing->contains(fn (Application $other): bool => $other->status !== ApplicationStatus::Draft)) {
                return null;
            }

            // Un brouillon jamais envoyé est remplacé par le nouveau.
            foreach ($existing as $draft) {
                $replacedDocuments = [...$replacedDocuments, ...array_values($draft->documents ?? [])];
                $draft->delete();
            }

            return Application::create([
                'listing_id' => $listing->id,
                'seeker_id' => $user->id,
                'status' => ApplicationStatus::Draft,
                'is_diaspora' => $request->boolean('is_diaspora'),
                'documents' => $documents,
                'guarantor_info' => $request->validated('guarantor_info'),
                'desired_start_date' => $request->input('desired_start_date'),
                'lease_duration_months' => $request->input('lease_duration_months', 12),
                'security_deposit_months' => $request->input('security_deposit_months'),
            ]);
        });

        if ($application === null) {
            $this->documentStorage->delete($documents);

            return $this->error('ALREADY_APPLIED', 'Un dossier est déjà en cours pour cette annonce.', 409);
        }

        $this->documentStorage->delete($replacedDocuments);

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

        $resource = $request->user()->id === $application->listing?->owner_id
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

        if ($application->listing?->status !== ListingStatus::Published) {
            return $this->unavailable();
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

    public function decide(
        DecideApplicationRequest $request,
        Application $application,
        ConversationService $conversations,
        PhoneVisibilityService $phoneVisibility,
    ): JsonResponse {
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

        if ($target === ApplicationStatus::Accepted) {
            // Même règle qu'une réservation confirmée (décision 0025) : les deux
            // parties peuvent s'appeler une fois le dossier accepté.
            $phoneVisibility->revealForConversation($conversations->findOrCreate(
                $application->listing_id,
                $request->user()->id,
                $application->seeker_id,
            ));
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

    private function seesAsPublisher(User $user): bool
    {
        return in_array($user->role, ['owner', 'agent'], true);
    }

    private function forbidden(): JsonResponse
    {
        return $this->error('FORBIDDEN', 'Action non autorisée.', 403);
    }

    private function unavailable(): JsonResponse
    {
        return $this->error('LISTING_UNAVAILABLE', "Cette annonce n'est plus disponible.", 422);
    }

    private function transitionError(InvalidApplicationTransitionException $e): JsonResponse
    {
        return $this->error('INVALID_TRANSITION', $e->getMessage(), 422);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
        ], $status);
    }
}
