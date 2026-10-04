<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ListingModerationDecision;
use App\Enums\ListingStatus;
use App\Exceptions\ListingModerationConflict;
use App\Http\Controllers\Controller;
use App\Http\Resources\ListingModerationResource;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Models\User;
use App\Services\Listings\ListingModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ListingModerationController extends Controller
{
    public function __construct(private readonly ListingModerationService $moderation) {}

    public function index(Request $request): JsonResponse
    {
        if ($this->admin($request) === null) {
            return $this->forbiddenResponse();
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 50);
        $listings = Listing::query()
            ->with('owner')
            ->where('status', ListingStatus::PendingModeration)
            ->orderByRaw('COALESCE(moderation_submitted_at, created_at) asc')
            ->orderBy('id')
            ->paginate($perPage);

        return ApiResponse::success(
            $listings->through(
                fn (Listing $listing): array => (new ListingModerationResource($listing))->resolve($request),
            ),
            'File de modération.',
        );
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        if ($this->admin($request) === null) {
            return $this->forbiddenResponse();
        }

        if ($listing->status !== ListingStatus::PendingModeration) {
            return ApiResponse::error('Cette annonce n’est pas dans la file de modération.', status: 404);
        }

        return ApiResponse::success(
            new ListingModerationResource($listing->load('owner')),
            'Détail de l’annonce à modérer.',
        );
    }

    public function approve(Request $request, Listing $listing): JsonResponse
    {
        return $this->decide($request, $listing, ListingModerationDecision::Approve);
    }

    public function reject(Request $request, Listing $listing): JsonResponse
    {
        $admin = $this->admin($request);
        if ($admin === null) {
            return $this->forbiddenResponse();
        }

        $validator = Validator::make($request->all(), [
            'reason_code' => [
                'required',
                'string',
                'in:fraud_suspected,title_unverifiable,incomplete_information,inappropriate_content,duplicate_listing,unrealistic_price,other',
            ],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return ApiResponse::error('Les données fournies sont invalides.', $validator->errors(), 422);
        }
        $data = $validator->validated();

        return $this->applyDecision(
            $listing,
            $admin,
            ListingModerationDecision::Reject,
            $data['reason_code'],
            $data['message'],
        );
    }

    public function requestCorrection(Request $request, Listing $listing): JsonResponse
    {
        $admin = $this->admin($request);
        if ($admin === null) {
            return $this->forbiddenResponse();
        }

        $validator = Validator::make($request->all(), [
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return ApiResponse::error('Les données fournies sont invalides.', $validator->errors(), 422);
        }
        $data = $validator->validated();

        return $this->applyDecision(
            $listing,
            $admin,
            ListingModerationDecision::RequestCorrection,
            null,
            $data['message'],
        );
    }

    private function decide(
        Request $request,
        Listing $listing,
        ListingModerationDecision $decision,
    ): JsonResponse {
        $admin = $this->admin($request);
        if ($admin === null) {
            return $this->forbiddenResponse();
        }

        return $this->applyDecision($listing, $admin, $decision);
    }

    private function applyDecision(
        Listing $listing,
        User $admin,
        ListingModerationDecision $decision,
        ?string $reasonCode = null,
        ?string $message = null,
    ): JsonResponse {
        try {
            $updated = $this->moderation->decide(
                $listing,
                $admin,
                $decision,
                $reasonCode,
                $message,
            );
        } catch (ListingModerationConflict $exception) {
            return ApiResponse::error(
                $exception->getMessage(),
                $exception->conflictCode === null ? null : ['code' => $exception->conflictCode],
                409,
            );
        }

        return ApiResponse::success(
            new ListingModerationResource($updated->load('owner')),
            'La décision de modération a été enregistrée.',
        );
    }

    private function admin(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User && $user->can('access-admin') ? $user : null;
    }

    private function forbiddenResponse(): JsonResponse
    {
        return ApiResponse::error('Action non autorisée.', status: 403);
    }
}
