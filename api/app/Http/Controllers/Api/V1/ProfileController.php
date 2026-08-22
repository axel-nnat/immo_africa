<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->fill($request->validated())->save();

        $this->maybeMarkProfileCompleted($user);

        return ApiResponse::success(new UserResource($user->fresh()));
    }

    /**
     * Complétion de profil (Tome II 1.3, étape 5) : "facultative au
     * démarrage mais obligatoire avant toute transaction". On la marque dès
     * que le minimum utile est réuni — nom, rôle, numéro WhatsApp (1.6).
     * Le titre foncier et les coordonnées bancaires ne sont volontairement
     * pas exigés ici (hors périmètre de cette étape, voir
     * docs/decisions/0009 : coordonnées bancaires rattachées au séquestre,
     * Étape 6).
     */
    private function maybeMarkProfileCompleted(User $user): void
    {
        if ($user->profile_completed_at !== null) {
            return;
        }

        if ($user->name && $user->role && $user->whatsapp_number) {
            $user->forceFill(['profile_completed_at' => now()])->save();
        }
    }
}
