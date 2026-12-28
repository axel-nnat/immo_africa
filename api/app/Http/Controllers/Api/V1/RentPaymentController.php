<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RentPaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RentPaymentResource;
use App\Models\Lease;
use App\Models\RentPayment;
use App\Notifications\RentReminderNotification;
use App\Services\Leases\QuittancePdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class RentPaymentController extends Controller
{
    public function __construct(private readonly QuittancePdfService $quittances) {}

    public function downloadQuittance(Request $request, RentPayment $rentPayment): Response
    {
        if (! $this->canView($request, $rentPayment->lease)) {
            return $this->forbidden();
        }

        if ($rentPayment->status !== RentPaymentStatus::Paid) {
            return $this->error('QUITTANCE_NOT_FOUND', 'Quittance introuvable : ce mois n’est pas encore payé.', 404);
        }

        // Le disque d'une démo peut être effacé : la quittance se refait à l'identique depuis la base.
        if (! $rentPayment->quittance_pdf_path || ! Storage::disk('local')->exists($rentPayment->quittance_pdf_path)) {
            $rentPayment->update(['quittance_pdf_path' => $this->quittances->generate($rentPayment)]);
        }

        return Storage::disk('local')->download(
            $rentPayment->quittance_pdf_path,
            "quittance-mois-{$rentPayment->month_number}.pdf"
        );
    }

    /** Rappel envoyé par le propriétaire, au plus une fois par jour. */
    public function remind(Request $request, RentPayment $rentPayment): JsonResponse
    {
        if ($request->user()->id !== $rentPayment->lease->landlord_id) {
            return $this->forbidden();
        }
        if ($rentPayment->status === RentPaymentStatus::Paid || $rentPayment->due_date->gt(today()->addDays(3))) {
            return $this->error('REMINDER_NOT_NEEDED', 'Ce loyer n’est pas encore à relancer.', 409);
        }
        if ($rentPayment->reminder_sent_at?->isToday()) {
            return $this->error('ALREADY_REMINDED', 'Un rappel est déjà parti aujourd’hui.', 409);
        }

        $rentPayment->lease->tenant->notify(new RentReminderNotification($rentPayment));
        $rentPayment->update(['reminder_sent_at' => now()]);

        return response()->json(['success' => true, 'data' => new RentPaymentResource($rentPayment)]);
    }

    private function canView(Request $request, Lease $lease): bool
    {
        return in_array($request->user()->id, [$lease->tenant_id, $lease->landlord_id], true)
            || $request->user()->role === 'admin';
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
