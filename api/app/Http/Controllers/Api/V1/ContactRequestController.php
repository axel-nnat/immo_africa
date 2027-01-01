<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequestRequest;
use App\Http\Responses\ApiResponse;
use App\Jobs\NotifyTeamOfContactRequest;
use App\Models\ContactRequest;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * « Être rappelé » : un visiteur sans compte laisse son nom et son numéro,
 * l'équipe le retrouve dans l'administration.
 */
class ContactRequestController extends Controller
{
    public function store(StoreContactRequestRequest $request): JsonResponse
    {
        $data = $request->validated();
        $listingId = $data['listing_id'] ?? null;

        // On ne rattache la demande qu'à une annonce visible publiquement.
        if ($listingId !== null) {
            $listing = Listing::find($listingId);
            if ($listing === null || $listing->status !== ListingStatus::Published) {
                $listingId = null;
            }
        }

        $contact = ContactRequest::create([
            'listing_id' => $listingId,
            'name' => trim((string) $data['name']),
            'phone' => $data['phone'],
            'message' => isset($data['message']) ? trim((string) $data['message']) : null,
        ]);

        // Alerte Telegram de l'équipe, envoyée après la réponse : le visiteur n'attend pas.
        dispatch(new NotifyTeamOfContactRequest($contact->id))->afterResponse();

        return ApiResponse::success(message: 'Merci ! Nous vous rappelons très vite.', status: 201);

    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 30), 1), 100);
        $status = (string) $request->query('status', 'open');

        $page = ContactRequest::query()
            ->with('listing:id,title,city')
            ->when($status === 'open', fn ($query) => $query->whereIn('status', ContactRequest::OPEN_STATUSES))
            ->when($status === 'closed', fn ($query) => $query->whereNotIn('status', ContactRequest::OPEN_STATUSES))
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return ApiResponse::success([
            'items' => collect($page->items())->map(fn (ContactRequest $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'phone' => $item->phone,
                'message' => $item->message,
                'created_at' => $item->created_at->toIso8601String(),
                'handled_at' => $item->handled_at?->toIso8601String(),
                'status' => $item->status,
                'note' => $item->note,
                'listing' => $item->listing === null ? null : [
                    'id' => $item->listing->id,
                    'title' => $item->listing->title,
                    'city' => $item->listing->city,
                ],
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function markHandled(ContactRequest $contactRequest): JsonResponse
    {
        if ($contactRequest->handled_at === null) {
            $contactRequest->forceFill([
                'handled_at' => now(),
                'status' => $contactRequest->status === 'to_call' ? 'called' : $contactRequest->status,
            ])->save();
        }

        return ApiResponse::success(message: 'Demande marquée comme traitée.');
    }

    /** Suivi : étape (à rappeler, rappelé, visite prévue, loué, pas intéressé) et note libre. */
    public function update(Request $request, ContactRequest $contactRequest): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:'.implode(',', ContactRequest::STATUSES)],
            'note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $contactRequest->fill($data);
        if ($contactRequest->status !== 'to_call' && $contactRequest->handled_at === null) {
            $contactRequest->handled_at = now();
        }
        $contactRequest->save();

        return ApiResponse::success([
            'id' => $contactRequest->id,
            'status' => $contactRequest->status,
            'note' => $contactRequest->note,
        ], 'Suivi enregistré.');
    }
}
