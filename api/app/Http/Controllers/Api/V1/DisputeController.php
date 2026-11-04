<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DisputeStatus;
use App\Exceptions\DepositReturnBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Disputes\TransitionDisputeRequest;
use App\Http\Requests\Disputes\UploadDisputeEvidenceRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Models\Listing;
use App\Services\Disputes\DisputeService;
use App\Services\Security\AntivirusScannerContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DisputeController extends Controller
{
    public function __construct(
        private readonly DisputeService $disputes,
        private readonly AntivirusScannerContract $antivirusScanner,
    ) {}

    public function show(Request $request, Dispute $dispute): DisputeResource|JsonResponse
    {
        if (! $request->user()->can('view', $dispute)) {
            return $this->forbidden();
        }

        return new DisputeResource($dispute->load(['audits', 'disputable']));
    }

    public function openForTermination(Request $request, LeaseTermination $leaseTermination): JsonResponse
    {
        /** @var Lease $lease */
        $lease = $leaseTermination->lease;
        if (! in_array($request->user()->id, [$lease->tenant_id, $lease->landlord_id], true)) {
            return $this->forbidden();
        }

        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $dispute = $this->disputes->open($leaseTermination, $request->user(), $request->string('reason')->toString());

        return response()->json(['success' => true, 'data' => new DisputeResource($dispute)], 201);
    }

    public function openForBooking(Request $request, Booking $booking): JsonResponse
    {
        /** @var Listing $listing */
        $listing = $booking->listing;
        if (! in_array($request->user()->id, [$booking->seeker_id, $listing->owner_id], true)) {
            return $this->forbidden();
        }

        $request->validate(['reason' => ['required', 'string', 'min:10', 'max:2000']]);
        $dispute = $this->disputes->open($booking, $request->user(), $request->string('reason')->toString());

        return response()->json(['success' => true, 'data' => new DisputeResource($dispute)], 201);
    }

    public function transition(TransitionDisputeRequest $request, Dispute $dispute): DisputeResource|JsonResponse
    {
        if (! $request->user()->can('transition', $dispute)) {
            return $this->forbidden();
        }

        $updated = $this->disputes->transition(
            $dispute,
            $request->user(),
            DisputeStatus::from($request->string('status')->toString()),
            $request->input('resolution_outcome'),
            $request->has('retained_amount') ? $request->integer('retained_amount') : null,
        );

        return response()->json([
            'success' => true,
            'data' => new DisputeResource($updated),
        ]);
    }

    public function uploadEvidence(UploadDisputeEvidenceRequest $request, Booking $booking): JsonResponse
    {
        /** @var Listing $listing */
        $listing = $booking->listing;
        if (! in_array($request->user()->id, [$booking->seeker_id, $listing->owner_id], true)) {
            return $this->forbidden();
        }

        $local = Storage::disk('local');
        $file = $request->file('photo');
        $stagedPath = $file->storeAs('tmp/dispute-evidence', $file->getClientOriginalName(), 'local');

        if (! $this->antivirusScanner->scan($local->path($stagedPath))) {
            $local->delete($stagedPath);

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'EVIDENCE_REJECTED',
                    'message' => 'La preuve a été refusée par le contrôle antivirus.',
                ],
            ], 422);
        }

        $evidenceId = (string) Str::uuid();
        $storageKey = "disputes/bookings/{$booking->id}/evidence/{$evidenceId}.{$file->extension()}";
        $local->put($storageKey, $local->get($stagedPath));
        $local->delete($stagedPath);

        $evidence = [
            'id' => $evidenceId,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'storage_key' => $storageKey,
            'uploaded_by' => $request->user()->id,
        ];
        $photos = $booking->dispute_evidence_photos ?? [];
        $photos[] = $evidence;
        $booking->forceFill(['dispute_evidence_photos' => $photos])->save();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $evidenceId,
                'original_name' => $evidence['original_name'],
                'mime_type' => $evidence['mime_type'],
                'size' => $evidence['size'],
            ],
        ], 201);
    }

    public static function blockedResponse(DepositReturnBlockedException $exception): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => 'DEPOSIT_RETURN_BLOCKED_BY_DISPUTE',
                'message' => $exception->getMessage(),
            ],
        ], 422);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => 'FORBIDDEN', 'message' => 'Action non autorisée.'],
        ], 403);
    }
}
