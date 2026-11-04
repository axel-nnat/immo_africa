<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CniReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadCniDocumentsRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Reliability\ReliabilityScoreService;
use App\Services\Security\AntivirusScannerContract;
use App\Services\Verification\OcrServiceContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Tome II 1.3, étape 6. Stockage sur le disque 'local' — privé par défaut
 * dans Laravel 11/12 (storage/app/private), pas Cloudflare R2 à ce stade
 * (voir docs/decisions/0009).
 */
class DocumentController extends Controller
{
    public function __construct(
        private readonly OcrServiceContract $ocrService,
        private readonly AntivirusScannerContract $antivirusScanner,
        private readonly ReliabilityScoreService $reliabilityScoreService,
    ) {}

    public function store(UploadCniDocumentsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->cni_review_status === CniReviewStatus::Verified) {
            return ApiResponse::error('La CNI est déjà vérifiée.', status: 409);
        }

        $frontFile = $request->file('cni_front');
        $backFile = $request->file('cni_back');
        $previousPaths = $user->cni_document_paths ?? [];

        $frontPath = $frontFile->storeAs("cni/{$user->id}", $frontFile->getClientOriginalName(), 'local');
        $backPath = $backFile->storeAs("cni/{$user->id}", $backFile->getClientOriginalName(), 'local');

        foreach ([$frontPath, $backPath] as $path) {
            if (! $this->antivirusScanner->scan(Storage::disk('local')->path($path))) {
                Storage::disk('local')->delete([$frontPath, $backPath]);

                return ApiResponse::error('Un des fichiers a été refusé par le contrôle antivirus.', status: 422);
            }
        }

        $result = $this->ocrService->extract(
            Storage::disk('local')->path($frontPath),
            Storage::disk('local')->path($backPath),
        );

        $user->forceFill(['cni_document_paths' => [$frontPath, $backPath]]);

        if ($result->successful) {
            $user->forceFill([
                'cni_number' => $result->extractedCniNumber,
                'cni_verified_at' => now(),
                'cni_review_status' => CniReviewStatus::Verified,
            ]);
        } else {
            $user->forceFill([
                'cni_review_status' => CniReviewStatus::PendingManualReview,
            ]);
        }

        $user->save();
        Storage::disk('local')->delete($previousPaths);
        $this->reliabilityScoreService->refreshAndPersist($user);

        $message = $result->successful
            ? 'CNI vérifiée automatiquement.'
            : 'Lecture automatique impossible : ta CNI est en attente de relecture manuelle.';

        return ApiResponse::success(new UserResource($user->fresh()), $message);
    }
}
