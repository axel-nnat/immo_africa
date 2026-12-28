<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CniReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminCniReviewRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Reliability\ReliabilityScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Relecture manuelle de la CNI après échec de l'OCR automatique (Tome II
 * 1.3, étape 6). Action ponctuelle et minimale — pas l'interface de
 * modération complète (Étape 8), juste ce point d'entrée précis.
 *
 * Journalisée dans `admin_logs` (Tome III 6.1 : "journalisation de toute
 * action administrative, horodatée et attribuée"). Schéma confirmé :
 * admin_id, action, subject_type/subject_id (nullableMorphs), metadata
 * (json nullable), timestamps, index composite (admin_id, action) —
 * écriture en DB::table() plutôt que via le modèle Eloquent AdminLog
 * (dont je ne connais pas le $fillable), pour ne dépendre que du schéma de
 * colonnes confirmé.
 */
class CniReviewController extends Controller
{
    public function review(AdminCniReviewRequest $request, User $user): JsonResponse
    {
        $approve = (bool) $request->validated('approve');

        $user->forceFill([
            'cni_verified_at' => $approve ? now() : null,
            'cni_review_status' => $approve ? CniReviewStatus::Verified : CniReviewStatus::Rejected,
            'cni_review_note' => $approve ? null : $request->validated('note'),
        ])->save();

        $this->reliabilityScoreService->refreshAndPersist($user);

        DB::table('admin_logs')->insert([
            'admin_id' => $request->user()->id,
            'action' => $approve ? 'cni.approved' : 'cni.rejected',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => json_encode(['note' => $request->validated('note')]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ApiResponse::success(new UserResource($user->fresh()));
    }

    public function __construct(
        private readonly ReliabilityScoreService $reliabilityScoreService,
    ) {}
}
