<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\AdminLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Membres de l'équipe (rôle admin), gérés depuis l'administration : plus
 * besoin de passer par l'hébergeur pour ajouter quelqu'un.
 */
class TeamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $main = config('immoafrica.admin_phone');

        $members = User::query()
            ->where('role', 'admin')
            ->orderBy('created_at')
            ->get(['id', 'name', 'phone', 'created_at'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'created_at' => $user->created_at?->toIso8601String(),
                'is_me' => $user->id === $request->user()?->id,
                'is_main' => $user->phone === $main,
            ]);

        return ApiResponse::success(['items' => $members]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^\+237[0-9]{9}$/'],
            'password' => ['required', 'string', 'min:12', 'max:200'],
        ], [
            'name.required' => 'Indiquez le nom.',
            'name.min' => 'Indiquez le nom.',
            'phone.required' => 'Indiquez le numéro.',
            'phone.regex' => 'Le numéro doit comporter 9 chiffres et commencer par 6.',
            'password.required' => 'Choisissez un mot de passe.',
            'password.min' => 'Le mot de passe doit faire au moins 12 caractères.',
        ]);

        $user = User::withTrashed()->firstOrNew(['phone' => $data['phone']]);
        if ($user->exists && ! $user->trashed() && $user->role === 'admin') {
            return ApiResponse::error('Ce numéro fait déjà partie de l’équipe.', ['phone' => ['Ce numéro fait déjà partie de l’équipe.']], 422);
        }

        $user->forceFill([
            'name' => trim($data['name']),
            'role' => 'admin',
            'password' => $data['password'],
            'phone_verified_at' => $user->phone_verified_at ?? now(),
        ]);
        if ($user->trashed()) {
            $user->restore();
        }
        $user->save();

        AdminLog::create([
            'admin_id' => $request->user()?->id,
            'action' => 'team.member_added',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        return ApiResponse::success(['id' => $user->id], 'Membre ajouté. Il se connecte avec son numéro et ce mot de passe.', 201);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->role !== 'admin') {
            return ApiResponse::error('Ce compte ne fait pas partie de l’équipe.', status: 404);
        }
        if ($user->id === $request->user()?->id) {
            return ApiResponse::error('Vous ne pouvez pas vous retirer vous-même.', status: 422);
        }
        if ($user->phone === config('immoafrica.admin_phone')) {
            return ApiResponse::error('Le compte principal ne peut pas être retiré.', status: 422);
        }

        $user->forceFill(['role' => null, 'password' => null])->save();
        $user->tokens()->delete();

        AdminLog::create([
            'admin_id' => $request->user()?->id,
            'action' => 'team.member_removed',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        return ApiResponse::success(message: 'Membre retiré de l’équipe.');
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'max:200', 'confirmed'],
        ], [
            'current_password.required' => 'Indiquez votre mot de passe actuel.',
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.min' => 'Le nouveau mot de passe doit faire au moins 12 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ]);

        /** @var User $user */
        $user = $request->user();
        if (! is_string($user->password) || ! Hash::check($data['current_password'], $user->password)) {
            return ApiResponse::error('Mot de passe actuel incorrect.', ['current_password' => ['Mot de passe actuel incorrect.']], 422);
        }

        $user->forceFill(['password' => $data['password']])->save();
        // Les autres appareils connectés avec l'ancien mot de passe sont déconnectés.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current !== null && isset($current->id), fn ($query) => $query->whereKeyNot($current->id))->delete();

        return ApiResponse::success(message: 'Mot de passe modifié.');
    }
}
