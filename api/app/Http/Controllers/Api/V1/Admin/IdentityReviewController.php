<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CniReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** CNI en attente de relecture. La décision passe par CniReviewController. */
class IdentityReviewController extends Controller
{
    private const SIDES = ['recto' => 0, 'verso' => 1];

    public function index(): JsonResponse
    {
        $pending = User::query()
            ->where('cni_review_status', CniReviewStatus::PendingManualReview->value)
            ->orderBy('cni_submitted_at')
            ->orderBy('id');

        return ApiResponse::success([
            'total' => $pending->count(),
            'identities' => $pending->limit(50)->get()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'city' => $user->city,
                'role' => $user->role,
                'phone' => $user->phone,
                'submitted_at' => $user->cni_submitted_at?->toIso8601String(),
                'files' => collect(self::SIDES)
                    ->map(fn (int $index): ?string => $this->fileType($user, $index))
                    ->all(),
            ]),
        ]);
    }

    /** Chaque consultation est journalisée au nom de l'administrateur. */
    public function file(Request $request, User $user, string $side): Response
    {
        $path = $user->cni_document_paths[self::SIDES[$side] ?? -1] ?? null;
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return ApiResponse::error('Ce fichier n’est plus disponible.', status: 404);
        }

        AdminLog::create([
            'admin_id' => $request->user()->id,
            'action' => 'cni.viewed',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['side' => $side],
        ]);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }

    /** « image », « pdf », ou null si le fichier manque. */
    private function fileType(User $user, int $index): ?string
    {
        $path = $user->cni_document_paths[$index] ?? null;
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return str_ends_with(strtolower($path), '.pdf') ? 'pdf' : 'image';
    }
}
