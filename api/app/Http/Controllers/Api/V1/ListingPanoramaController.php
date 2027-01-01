<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Services\Security\AntivirusScannerContract;
use App\Support\StoredFileName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Visite virtuelle 360° d'une annonce : une photo panoramique par pièce
 * (format 2:1, déjà réduite par le navigateur), et des passages d'une
 * pièce à l'autre placés par l'équipe.
 */
class ListingPanoramaController extends Controller
{
    public const MAX_ROOMS = 15;

    private const MAX_LINKS = 8;

    public function __construct(private readonly AntivirusScannerContract $antivirusScanner) {}

    public function store(Request $request, Listing $listing): JsonResponse
    {
        if (! $this->canManage($request, $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        $request->validate([
            'panorama' => ['required', 'file', 'mimes:jpg,jpeg,webp', 'max:8192'],
            'room' => ['required', 'string', 'min:1', 'max:60'],
        ], [
            'panorama.required' => 'Choisissez une photo 360°.',
            'panorama.mimes' => 'La photo 360° doit être au format JPEG ou WebP.',
            'panorama.max' => 'Cette photo est trop lourde (8 Mo au plus).',
            'room.required' => 'Indiquez le nom de la pièce.',
        ]);

        if (count($listing->panoramas ?? []) >= self::MAX_ROOMS) {
            return ApiResponse::error(sprintf('%d pièces au maximum par visite.', self::MAX_ROOMS), status: 422);
        }

        $file = $request->file('panorama');
        $size = @getimagesize($file->getRealPath());
        if ($size === false || $size[1] === 0) {
            return ApiResponse::error('Cette image ne peut pas être lue.', status: 422);
        }
        [$width, $height] = $size;
        // Une photo 360° est deux fois plus large que haute (format équirectangulaire).
        if (abs($width / $height - 2) > 0.05 || $width < 2000 || $width > 6000) {
            return ApiResponse::error('Ce n’est pas une photo 360° : elle doit être deux fois plus large que haute (par exemple 4096 × 2048).', status: 422);
        }

        $local = Storage::disk('local');
        $staged = $file->storeAs('tmp/listing-panoramas', StoredFileName::for($file), 'local');
        if (! is_string($staged) || ! $this->antivirusScanner->scan($local->path($staged))) {
            if (is_string($staged)) {
                $local->delete($staged);
            }

            return ApiResponse::error('Le fichier a été refusé par le contrôle antivirus.', status: 422);
        }

        $contents = (string) $local->get($staged);
        $local->delete($staged);

        $id = (string) Str::uuid();
        $folder = "listings/{$listing->id}/panoramas/{$id}";
        $extension = $file->extension() === 'webp' ? 'webp' : 'jpg';
        $disk = Storage::disk('r2');
        $disk->put("{$folder}/panorama.{$extension}", $contents);
        $disk->put("{$folder}/preview.jpg", (string) Image::read($contents)->scaleDown(width: 1280)->toJpeg(quality: 72));

        $entry = [
            'id' => $id,
            'room' => trim((string) $request->input('room')),
            'url' => $disk->url("{$folder}/panorama.{$extension}"),
            'preview_url' => $disk->url("{$folder}/preview.jpg"),
            'yaw' => 0,
            'links' => [],
        ];

        $panoramas = $this->mutate($listing, function (array $panoramas) use ($entry): array {
            $panoramas[] = $entry;

            return $panoramas;
        });

        return ApiResponse::success(['panoramas' => $panoramas], 'Pièce ajoutée à la visite.', 201);
    }

    /**
     * Renomme, réordonne, fixe la vue de départ et les passages de chaque pièce.
     */
    public function update(Request $request, Listing $listing): JsonResponse
    {
        if (! $this->canManage($request, $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        $data = $request->validate([
            'panoramas' => ['present', 'array', 'max:'.self::MAX_ROOMS],
            'panoramas.*.id' => ['required', 'string', 'distinct'],
            'panoramas.*.room' => ['required', 'string', 'min:1', 'max:60'],
            'panoramas.*.yaw' => ['required', 'numeric', 'between:-7,7'],
            'panoramas.*.links' => ['present', 'array', 'max:'.self::MAX_LINKS],
            'panoramas.*.links.*.to' => ['required', 'string'],
            'panoramas.*.links.*.yaw' => ['required', 'numeric', 'between:-7,7'],
            'panoramas.*.links.*.pitch' => ['required', 'numeric', 'between:-1.6,1.6'],
        ], [
            'panoramas.*.room.required' => 'Chaque pièce doit avoir un nom.',
        ]);

        $panoramas = $this->mutate($listing, function (array $current) use ($data): array|JsonResponse {
            $byId = collect($current)->keyBy('id');
            $sent = collect($data['panoramas']);
            if ($sent->pluck('id')->sort()->values()->all() !== $byId->keys()->sort()->values()->all()) {
                return ApiResponse::error('La visite a changé entre-temps. Rechargez la page.', status: 409);
            }

            return $sent->map(function (array $item) use ($byId): array {
                $links = collect($item['links'])
                    ->filter(fn (array $link): bool => $link['to'] !== $item['id'] && $byId->has($link['to']))
                    ->map(fn (array $link): array => [
                        'to' => $link['to'],
                        'yaw' => round((float) $link['yaw'], 4),
                        'pitch' => round((float) $link['pitch'], 4),
                    ])
                    ->values()->all();

                return [
                    ...$byId[$item['id']],
                    'room' => trim($item['room']),
                    'yaw' => round((float) $item['yaw'], 4),
                    'links' => $links,
                ];
            })->values()->all();
        });

        if ($panoramas instanceof JsonResponse) {
            return $panoramas;
        }

        return ApiResponse::success(['panoramas' => $panoramas], 'Visite enregistrée.');
    }

    public function destroy(Request $request, Listing $listing, string $panoramaId): JsonResponse
    {
        if (! $this->canManage($request, $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }
        if (! collect($listing->panoramas ?? [])->contains('id', $panoramaId)) {
            return ApiResponse::error('Pièce introuvable.', status: 404);
        }

        $panoramas = $this->mutate($listing, fn (array $current): array => collect($current)
            ->reject(fn (array $item): bool => $item['id'] === $panoramaId)
            ->map(fn (array $item): array => [
                ...$item,
                'links' => array_values(array_filter($item['links'] ?? [], fn (array $link): bool => $link['to'] !== $panoramaId)),
            ])
            ->values()->all());

        // Fichiers supprimés après la base : au pire un fichier orphelin, jamais un lien cassé.
        Storage::disk('r2')->deleteDirectory("listings/{$listing->id}/panoramas/{$panoramaId}");

        return ApiResponse::success(['panoramas' => $panoramas], 'Pièce retirée de la visite.');
    }

    private function canManage(Request $request, Listing $listing): bool
    {
        $user = $request->user();

        return $user !== null && ($user->can('update', $listing) || $user->can('delete', $listing));
    }

    /**
     * Modifie la liste sous verrou : deux envois simultanés ne s'écrasent pas.
     *
     * @param  callable(array<int, array<string, mixed>>): (array<int, array<string, mixed>>|JsonResponse)  $change
     * @return array<int, array<string, mixed>>|JsonResponse
     */
    private function mutate(Listing $listing, callable $change): array|JsonResponse
    {
        return DB::transaction(function () use ($listing, $change): array|JsonResponse {
            $locked = Listing::query()->whereKey($listing->id)->lockForUpdate()->firstOrFail();
            $result = $change($locked->panoramas ?? []);
            if ($result instanceof JsonResponse) {
                return $result;
            }
            $locked->forceFill(['panoramas' => $result])->saveQuietly();
            // Le badge « Visite 360° » et le filtre de recherche suivent la visite.
            $locked->searchable();

            return $result;
        });
    }
}
