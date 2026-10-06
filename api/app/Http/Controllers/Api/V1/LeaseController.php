<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\InvalidApplicationTransitionException;
use App\Exceptions\LeaseCreationNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Resources\LeaseResource;
use App\Models\Application;
use App\Models\Lease;
use App\Services\Escrow\EscrowService;
use App\Services\Leases\LeaseCreationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LeaseController extends Controller
{
    public function __construct(
        private readonly LeaseCreationService $leaseCreationService,
        private readonly EscrowService $escrowService,
    ) {
    }

    public function createFromApplication(Request $request, Application $application): JsonResponse
    {
        if (! $request->user()->can('createLease', $application)) {
            return $this->forbidden();
        }

        try {
            $lease = $this->leaseCreationService->createFromAcceptedApplication($application);
        } catch (LeaseCreationNotAllowedException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'LEASE_CREATION_NOT_ALLOWED', 'message' => $e->getMessage()],
            ], 422);
        } catch (InvalidApplicationTransitionException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_TRANSITION', 'message' => $e->getMessage()],
            ], 422);
        }

        return response()->json(['success' => true, 'data' => new LeaseResource($lease)], 201);
    }

    public function show(Request $request, Lease $lease): JsonResponse
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }

        return response()->json(['success' => true, 'data' => new LeaseResource($lease)]);
    }

    public function downloadPdf(Request $request, Lease $lease)
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }

        if (! $lease->pdf_path || ! Storage::disk('local')->exists($lease->pdf_path)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'PDF_NOT_FOUND', 'message' => 'Le PDF du bail est introuvable.'],
            ], 404);
        }

        return Storage::disk('local')->download($lease->pdf_path, "bail-{$lease->id}.pdf");
    }

    /**
     * Ces trois endpoints simulent les webhooks CinetPay qui les
     * remplaceront à l'Étape 6. Réservés à l'admin (deposit/rent reçus) ou
     * au propriétaire (remise des clés) en attendant l'intégration réelle.
     */
    public function markDepositReceived(Request $request, Lease $lease): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        return response()->json(['success' => true, 'data' => new LeaseResource($this->escrowService->markDepositReceived($lease))]);
    }

    public function markFirstRentReceived(Request $request, Lease $lease): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        return response()->json(['success' => true, 'data' => new LeaseResource($this->escrowService->markFirstRentReceived($lease))]);
    }

    public function confirmKeyHandover(Request $request, Lease $lease): JsonResponse
    {
        if ($request->user()->id !== $lease->landlord_id) {
            return $this->forbidden();
        }

        return response()->json(['success' => true, 'data' => new LeaseResource($this->escrowService->confirmKeyHandover($lease))]);
    }

    private function canViewLease(Request $request, Lease $lease): bool
    {
        return in_array($request->user()->id, [$lease->tenant_id, $lease->landlord_id], true)
            || $request->user()->role === 'admin';
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => ['code' => 'FORBIDDEN', 'message' => 'Action non autorisée.'],
        ], 403);
    }
}
