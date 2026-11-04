<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TerminationInitiator;
use App\Exceptions\DepositReturnBlockedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leases\RecordMoveOutInspectionRequest;
use App\Http\Resources\LeaseTerminationResource;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Services\Leases\LeaseTerminationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaseTerminationController extends Controller
{
    public function __construct(private readonly LeaseTerminationService $terminationService) {}

    public function giveNotice(Request $request, Lease $lease): JsonResponse
    {
        $isTenant = $request->user()->id === $lease->tenant_id;
        $isLandlord = $request->user()->id === $lease->landlord_id;

        if (! $isTenant && ! $isLandlord) {
            return $this->forbidden();
        }

        if ($lease->termination()->exists()) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'TERMINATION_ALREADY_STARTED', 'message' => 'Un préavis a déjà été donné pour ce bail.'],
            ], 422);
        }

        $termination = $this->terminationService->giveNotice(
            $lease,
            $isTenant ? TerminationInitiator::Tenant : TerminationInitiator::Landlord
        );

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($termination)], 201);
    }

    public function recordMoveOutInspection(RecordMoveOutInspectionRequest $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->landlord_id && $request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        $updated = $this->terminationService->recordMoveOutInspection(
            $leaseTermination,
            $request->input('photos'),
            (int) $request->input('deduction_amount', 0),
            $request->input('deduction_reason')
        );

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    public function finalizeReturn(Request $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->landlord_id && $request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        if (! $leaseTermination->move_out_inspected_at) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INSPECTION_REQUIRED', 'message' => "L'état des lieux de sortie doit être enregistré avant la restitution de la caution."],
            ], 422);
        }

        try {
            $updated = $this->terminationService->finalizeReturn($leaseTermination);
        } catch (DepositReturnBlockedException $exception) {
            return DisputeController::blockedResponse($exception);
        }

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    public function dispute(Request $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->tenant_id) {
            return $this->forbidden();
        }

        $updated = $this->terminationService->markDisputed($leaseTermination);

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => 'FORBIDDEN', 'message' => 'Action non autorisée.'],
        ], 403);
    }
}
