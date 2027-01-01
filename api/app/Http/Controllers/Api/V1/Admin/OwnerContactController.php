<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\OwnerContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fiches des propriétaires qui confient leurs biens à l'équipe.
 */
class OwnerContactController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $owners = OwnerContact::query()
            ->withCount('listings')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%');
            }))
            ->orderBy('name')
            ->limit(200)
            ->get();

        return ApiResponse::success(['items' => $owners->map(fn (OwnerContact $owner): array => $this->present($owner))->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $owner = OwnerContact::create($this->validated($request));

        return ApiResponse::success($this->present($owner->loadCount('listings')), 'Propriétaire enregistré.', 201);
    }

    public function update(Request $request, OwnerContact $ownerContact): JsonResponse
    {
        $ownerContact->update($this->validated($request));

        return ApiResponse::success($this->present($ownerContact->loadCount('listings')), 'Fiche mise à jour.');
    }

    public function destroy(OwnerContact $ownerContact): JsonResponse
    {
        // Les annonces restent en ligne ; elles perdent seulement le lien vers la fiche.
        $ownerContact->delete();

        return ApiResponse::success(message: 'Fiche supprimée.');
    }

    /**
     * @return array{name: string, phone: string, notes: string|null}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+237[0-9]{9}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Indiquez le nom du propriétaire.',
            'name.min' => 'Indiquez le nom du propriétaire.',
            'phone.required' => 'Indiquez son numéro.',
            'phone.regex' => 'Le numéro doit comporter 9 chiffres et commencer par 6.',
        ]);

        return [
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'notes' => isset($data['notes']) ? trim($data['notes']) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(OwnerContact $owner): array
    {
        return [
            'id' => $owner->id,
            'name' => $owner->name,
            'phone' => $owner->phone,
            'notes' => $owner->notes,
            'listings_count' => (int) ($owner->listings_count ?? 0),
        ];
    }
}
