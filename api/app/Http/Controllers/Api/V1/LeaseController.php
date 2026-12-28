<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DepositStatus;
use App\Enums\LeaseStatus;
use App\Enums\RentEscrowStatus;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Exceptions\LeaseActionNotAllowedException;
use App\Exceptions\LeaseCreationNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leases\ConfirmKeyHandoverRequest;
use App\Http\Resources\LeaseResource;
use App\Models\Application;
use App\Models\Lease;
use App\Services\Escrow\EscrowService;
use App\Services\Leases\LeaseCreationService;
use App\Services\Leases\LeasePdfService;
use App\Support\PrivatePhotoStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class LeaseController extends Controller
{
    private const RELATIONS = [
        'listing', 'tenant', 'landlord', 'termination', 'paymentPlan.installments', 'rentPayments.paymentPlan.installments',
    ];

    public function __construct(
        private readonly LeaseCreationService $leaseCreationService,
        private readonly EscrowService $escrowService,
        private readonly PrivatePhotoStorage $photoStorage,
    ) {}

    /** Mes baux, comme locataire ou comme propriétaire. */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $leases = Lease::query()
            ->where(fn ($query) => $query->where('tenant_id', $userId)->orWhere('landlord_id', $userId))
            ->with(self::RELATIONS)
            // Les baux terminés passent après ceux en cours.
            ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [LeaseStatus::Terminated->value])
            ->latest('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => LeaseResource::collection($leases),
            'meta' => [
                'current_page' => $leases->currentPage(),
                'last_page' => $leases->lastPage(),
                'total' => $leases->total(),
            ],
        ]);
    }

    /**
     * Le propriétaire s'est engagé en acceptant le dossier ; le bail naît
     * quand le candidat le signe.
     */
    public function createFromApplication(Request $request, Application $application): JsonResponse
    {
        if ($request->user()->id !== $application->seeker_id || ! $request->user()->can('createLease', $application)) {
            return $this->forbidden();
        }

        try {
            $lease = $this->leaseCreationService->createFromAcceptedApplication($application);
        } catch (LeaseActionNotAllowedException $e) {
            return $this->error('LISTING_ALREADY_RENTED', $e->getMessage(), 409);
        } catch (LeaseCreationNotAllowedException $e) {
            return $this->error('LEASE_CREATION_NOT_ALLOWED', $e->getMessage(), 422);
        } catch (InvalidApplicationTransitionException $e) {
            return $this->error('INVALID_TRANSITION', $e->getMessage(), 422);
        }

        return $this->leaseResponse($lease, 201);
    }

    public function show(Request $request, Lease $lease): JsonResponse
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }

        return $this->leaseResponse($lease);
    }

    public function downloadPdf(Request $request, Lease $lease, LeasePdfService $pdfs): SymfonyResponse
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }

        // Le disque d'une démo peut être effacé : le contrat se refait à l'identique depuis la base.
        if (! $lease->pdf_path || ! Storage::disk('local')->exists($lease->pdf_path)) {
            $lease->update(['pdf_path' => $pdfs->generate($lease)]);
        }

        return Storage::disk('local')->download($lease->pdf_path, "bail-{$lease->id}.pdf");
    }

    /** Remise des clés, avec l'état des lieux d'entrée. */
    public function confirmKeyHandover(ConfirmKeyHandoverRequest $request, Lease $lease): JsonResponse
    {
        if ($request->user()->id !== $lease->landlord_id) {
            return $this->forbidden();
        }
        if ($lease->keys_handed_over_at !== null) {
            return $this->error('KEYS_ALREADY_HANDED_OVER', 'La remise des clés est déjà confirmée.', 409);
        }
        // Décision 0035 (P1) : caution et premier loyer réglés en totalité avant les clés.
        if ($lease->deposit_status !== DepositStatus::Held || $lease->first_rent_status !== RentEscrowStatus::Held) {
            return $this->error('PAYMENTS_REQUIRED', 'La caution et le premier loyer doivent être payés avant la remise des clés.', 409);
        }

        $photos = $this->photoStorage->store($request->file('photos', []), "leases/{$lease->id}/entree");
        if ($photos === null) {
            return $this->error('INFECTED_FILE', 'Une des photos a été refusée par le contrôle antivirus.', 422);
        }
        $lease->update(['move_in_photos' => $photos, 'move_in_notes' => $request->validated('notes')]);

        return $this->leaseResponse($this->escrowService->confirmKeyHandover($lease));
    }

    /** État des lieux d'entrée, en PDF. */
    public function downloadMoveInReport(Request $request, Lease $lease): SymfonyResponse
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }
        if ($lease->keys_handed_over_at === null) {
            return $this->error('NOT_FOUND', 'L’état des lieux d’entrée n’est pas encore fait.', 404);
        }

        $photos = [];
        foreach (array_keys($lease->move_in_photos ?? []) as $index) {
            $contents = $this->photoStorage->contents($lease->move_in_photos, $index);
            if ($contents !== null) {
                $photos[] = 'data:image/jpeg;base64,'.base64_encode($contents);
            }
        }

        return Pdf::loadView('pdf.move-in', [
            'lease' => $lease,
            'photos' => $photos,
            'missing_photos' => count($lease->move_in_photos ?? []) - count($photos),
        ])->download("etat-des-lieux-entree-{$lease->id}.pdf");
    }

    /** Photo d'état des lieux de sortie, réservée aux deux parties et à l'administration. */
    public function moveOutPhoto(Request $request, Lease $lease, int $index): SymfonyResponse
    {
        if (! $this->canViewLease($request, $lease)) {
            return $this->forbidden();
        }
        $contents = $this->photoStorage->contents($lease->termination?->move_out_photos, $index);
        if ($contents === null) {
            return $this->error('NOT_FOUND', 'Photo introuvable.', 404);
        }

        return new Response($contents, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store']);
    }

    private function leaseResponse(Lease $lease, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new LeaseResource($lease->fresh(self::RELATIONS)),
        ], $status);
    }

    private function canViewLease(Request $request, Lease $lease): bool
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
