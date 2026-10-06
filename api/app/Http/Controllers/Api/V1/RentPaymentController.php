<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RentPaymentResource;
use App\Models\Lease;
use App\Models\RentPayment;
use App\Services\Leases\RentScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RentPaymentController extends Controller
{
    public function __construct(private readonly RentScheduleService $rentScheduleService)
    {
    }

    public function index(Request $request, Lease $lease): JsonResponse
    {
        if (! $this->canView($request, $lease)) {
            return $this->forbidden();
        }

        $payments = $lease->rentPayments()->orderBy('month_number')->get();

        return response()->json(['success' => true, 'data' => RentPaymentResource::collection($payments)]);
    }

    public function downloadQuittance(Request $request, RentPayment $rentPayment)
    {
        if (! $this->canView($request, $rentPayment->lease)) {
            return $this->forbidden();
        }

        if (! $rentPayment->quittance_pdf_path || ! Storage::disk('local')->exists($rentPayment->quittance_pdf_path)) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'QUITTANCE_NOT_FOUND', 'message' => 'Quittance introuvable — ce mois n\'est pas encore payé.'],
            ], 404);
        }

        return Storage::disk('local')->download(
            $rentPayment->quittance_pdf_path,
            "quittance-mois-{$rentPayment->month_number}.pdf"
        );
    }

    /**
     * Endpoint temporaire — simule un paiement reçu (webhook CinetPay réel
     * à l'Étape 6). Réservé à l'admin en attendant l'intégration réelle,
     * même logique que les endpoints de simulation du Lot 5B.
     */
    public function markPaid(Request $request, RentPayment $rentPayment): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return $this->forbidden();
        }

        $updated = $this->rentScheduleService->markAsPaid($rentPayment);

        return response()->json(['success' => true, 'data' => new RentPaymentResource($updated)]);
    }

    private function canView(Request $request, Lease $lease): bool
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
