<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Partners\AssignPartnerRequest;
use App\Http\Requests\Partners\StorePartnerRequest;
use App\Http\Resources\PartnerResource;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\Partner;
use App\Models\PartnerAssignment;
use App\Models\User;
use App\Notifications\PartnerAssignedNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class PartnerController extends Controller
{
    public function index(Request $request): mixed
    {
        return PartnerResource::collection(Partner::query()->where('status', 'active')->get());
    }

    public function store(StorePartnerRequest $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => new PartnerResource(Partner::create($request->validated()))], 201);
    }

    public function update(StorePartnerRequest $request, Partner $partner): PartnerResource
    {
        $partner->update($request->validated());

        return new PartnerResource($partner);
    }

    public function assign(AssignPartnerRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $classes = ['lease' => Lease::class, 'booking' => Booking::class, 'dispute' => Dispute::class];
        $assignable = $classes[$validated['assignable_type']]::query()->findOrFail($validated['assignable_id']);
        $partner = Partner::query()->whereKey($validated['partner_id'])->where('status', 'active')->firstOrFail();
        if ($partner->type === 'bank' && PartnerAssignment::query()->whereHas('partner', fn ($query) => $query->where('type', 'bank'))->exists()) {
            return response()->json(['success' => false, 'error' => ['code' => 'ESCROW_PARTNER_ALREADY_CONFIGURED', 'message' => 'Un seul partenaire bancaire séquestre est autorisé.']], 422);
        }

        $assignment = PartnerAssignment::create([
            'partner_id' => $partner->id,
            'assignable_type' => $assignable->getMorphClass(),
            'assignable_id' => $assignable->id,
            'assigned_by' => $request->user()->id,
        ]);
        $recipientIds = match (true) {
            $assignable instanceof Lease => [$assignable->tenant_id, $assignable->landlord_id],
            $assignable instanceof Booking => [$assignable->seeker_id, $assignable->listing->owner_id],
            $assignable instanceof Dispute => [$assignable->claimant_id, $assignable->respondent_id],
            default => [],
        };
        $recipients = User::query()->whereIn('id', array_filter($recipientIds))->get();
        Notification::send($recipients, new PartnerAssignedNotification($partner));

        return response()->json(['success' => true, 'data' => $assignment->load('partner')], 201);
    }
}
