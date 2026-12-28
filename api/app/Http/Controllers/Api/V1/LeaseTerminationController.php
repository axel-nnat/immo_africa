<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TerminationInitiator;
use App\Exceptions\LeaseActionNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leases\RecordMoveOutInspectionRequest;
use App\Http\Resources\LeaseTerminationResource;
use App\Models\Lease;
use App\Models\LeaseTermination;
use App\Services\Leases\LeaseTerminationService;
use App\Support\PrivatePhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaseTerminationController extends Controller
{
    public function __construct(
        private readonly LeaseTerminationService $terminationService,
        private readonly PrivatePhotoStorage $photoStorage,
    ) {}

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

        try {
            $termination = $this->terminationService->giveNotice(
                $lease,
                $isTenant ? TerminationInitiator::Tenant : TerminationInitiator::Landlord
            );
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('NOT_ALLOWED', $e->getMessage(), 409);
        }

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($termination)], 201);
    }

    public function recordMoveOutInspection(RecordMoveOutInspectionRequest $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->landlord_id && $request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        // Une nouvelle proposition sans nouvelle photo garde celles déjà prises.
        $photos = $request->input('photos', $leaseTermination->move_out_photos ?? []);
        if ($request->hasFile('uploads')) {
            $photos = $this->photoStorage->store($request->file('uploads'), "leases/{$leaseTermination->lease_id}/sortie");
            if ($photos === null) {
                return $this->error('INFECTED_FILE', 'Une des photos a été refusée par le contrôle antivirus.', 422);
            }
        }

        try {
            $updated = $this->terminationService->recordMoveOutInspection(
                $leaseTermination,
                $photos,
                (int) $request->input('deduction_amount', 0),
                $request->input('deduction_reason')
            );
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('NOT_ALLOWED', $e->getMessage(), 409);
        }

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

        $isAdmin = $request->user()->role === 'admin';
        if (! $isAdmin && $leaseTermination->deposit_deduction_amount > 0) {
            return $this->error('TENANT_AGREEMENT_REQUIRED', 'Avec une retenue, la caution est rendue dès l’accord du locataire.', 409);
        }

        try {
            $updated = $this->terminationService->finalizeReturn($leaseTermination, $isAdmin);
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('NOT_ALLOWED', $e->getMessage(), 409);
        }

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    /** Le locataire accepte la retenue proposée : la caution est rendue. */
    public function accept(Request $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->tenant_id) {
            return $this->forbidden();
        }
        // L'accord porte sur le montant affiché, pas sur une proposition modifiée entre-temps.
        $data = $request->validate(['deduction_amount' => ['required', 'integer', 'min:0']]);
        if ((int) $data['deduction_amount'] !== $leaseTermination->deposit_deduction_amount) {
            return $this->error('PROPOSAL_CHANGED', 'La proposition a changé. Rechargez la page pour la relire.', 409);
        }

        try {
            $updated = $this->terminationService->finalizeReturn($leaseTermination);
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('NOT_ALLOWED', $e->getMessage(), 409);
        }

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    /** Le locataire conteste : la caution reste bloquée. */
    public function dispute(Request $request, LeaseTermination $leaseTermination): JsonResponse
    {
        if ($request->user()->id !== $leaseTermination->lease->tenant_id) {
            return $this->forbidden();
        }

        try {
            $updated = $this->terminationService->markDisputed($leaseTermination);
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('NOT_ALLOWED', $e->getMessage(), 409);
        }

        return response()->json(['success' => true, 'data' => new LeaseTerminationResource($updated)]);
    }

    private function forbidden(): JsonResponse
    {
        return $this->error('FORBIDDEN', 'Action non autorisée.', 403);
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'error' => ['code' => $code, 'message' => $message]], $status);
    }
}
