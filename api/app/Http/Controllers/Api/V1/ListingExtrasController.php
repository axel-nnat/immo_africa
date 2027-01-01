<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\ListingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Http\Resources\ListingSearchResource;
use App\Http\Responses\ApiResponse;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Actions et informations autour d'une annonce : bien loué, copie, ordre des
 * photos, annonces similaires, favoris, lieux utiles à proximité.
 */
class ListingExtrasController extends Controller
{
    /** Catégories de lieux à proximité (OpenStreetMap) et leur libellé. */
    private const PLACES = [
        'school' => 'École',
        'pharmacy' => 'Pharmacie',
        'hospital' => 'Hôpital ou clinique',
        'marketplace' => 'Marché',
        'supermarket' => 'Supermarché',
        'bank' => 'Banque ou guichet',
        'fuel' => 'Station-service',
    ];

    /** Le bien est loué : il quitte la recherche, sa page affiche « Déjà loué » pendant 30 jours. */
    public function rented(Request $request, Listing $listing): JsonResponse
    {
        if (! $this->canManage($request->user(), $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }
        if ($listing->status !== ListingStatus::Published) {
            return ApiResponse::error('Seule une annonce en ligne peut être marquée comme louée.', status: 422);
        }

        $listing->forceFill(['status' => ListingStatus::Archived, 'rented_at' => now()])->save();
        $listing->unsearchable();

        return ApiResponse::success(new ListingResource($listing->fresh()), 'Bien marqué comme loué.');
    }

    /** Copie d'une annonce en brouillon (même immeuble, autre appartement…), sans les photos. */
    public function duplicate(Request $request, Listing $listing): JsonResponse
    {
        $user = $request->user();
        if (! $this->canManage($user, $listing) || ! $user?->can('create', Listing::class)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }

        // Champs décrivant le bien seulement (pas les photos, le statut ni les colonnes calculées par la base).
        $copy = new Listing($listing->only([
            'usage_class', 'property_type', 'price_period', 'description', 'price', 'charges', 'deposit_amount',
            'surface_m2', 'city', 'neighborhood', 'landmark', 'lat', 'lng', 'amenities', 'details', 'available_from',
            'owner_contact_id',
        ]));
        $copy->forceFill([
            'owner_id' => $user->id,
            'title' => mb_substr(trim((string) $listing->title).' (copie)', 0, 255),
            'status' => ListingStatus::Draft,
        ])->save();

        return ApiResponse::success(new ListingResource($copy), 'Copie créée en brouillon. Ajoutez ses photos.', 201);
    }

    /** Nouvel ordre des photos : la première devient la photo de couverture. */
    public function reorderPhotos(Request $request, Listing $listing): JsonResponse
    {
        if (! $this->canManage($request->user(), $listing)) {
            return ApiResponse::error('Action non autorisée.', status: 403);
        }
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:20'],
            'ids.*' => ['required', 'string', 'distinct'],
        ]);

        $result = DB::transaction(function () use ($listing, $data): ?Listing {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->id);
            $photos = collect($locked->photo_urls ?? [])->filter(fn ($photo): bool => is_array($photo) && isset($photo['id']))->keyBy('id');
            $ids = array_values($data['ids']);
            if (count($ids) !== $photos->count() || array_diff($ids, $photos->keys()->all()) !== []) {
                return null;
            }
            $ordered = [];
            foreach ($ids as $position => $id) {
                $ordered[] = [...$photos[$id], 'order' => $position];
            }
            $locked->forceFill(['photo_urls' => $ordered])->saveQuietly();
            $locked->searchable();

            return $locked;
        });

        if ($result === null) {
            return ApiResponse::error('Les photos ont changé entre-temps. Rechargez la page.', status: 409);
        }

        return ApiResponse::success(new ListingResource($result->fresh()), 'Ordre des photos enregistré.');
    }

    /** Jusqu'à 4 annonces en ligne proches : même usage, même ville, prix voisin. */
    public function similar(Listing $listing): JsonResponse
    {
        $price = (int) $listing->price;
        $items = Listing::query()
            ->where('status', ListingStatus::Published)
            ->whereKeyNot($listing->id)
            ->where('usage_class', $listing->usage_class)
            ->where('city', $listing->city)
            // Écart de prix sans soustraction négative (prix non signé sous MySQL).
            ->orderByRaw('CASE WHEN price >= ? THEN price - ? ELSE ? - price END ASC', [$price, $price, $price])
            ->limit(4)
            ->get();

        return ApiResponse::success(['items' => $this->cards($items)]);
    }

    /** Cartes des annonces demandées (favoris gardés sur le téléphone du visiteur). */
    public function cardsByIds(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn (string $id): int => (int) trim($id))
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()->take(50)->values();

        $items = $ids->isEmpty() ? collect() : Listing::query()
            ->where('status', ListingStatus::Published)
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Listing $listing): int|false => $ids->search($listing->id));

        return ApiResponse::success(['items' => $this->cards($items)]);
    }

    /** Écoles, pharmacies, marchés… les plus proches, d'après OpenStreetMap (gardé 30 jours). */
    public function nearby(Listing $listing): JsonResponse
    {
        if ($listing->status !== ListingStatus::Published || $listing->lat === null || $listing->lng === null) {
            return ApiResponse::success(['places' => []]);
        }
        $lat = round((float) $listing->lat, 3);
        $lng = round((float) $listing->lng, 3);
        $key = "nearby:{$lat}:{$lng}";

        $places = Cache::get($key);
        if (! is_array($places)) {
            $places = $this->lookupPlaces($lat, $lng);
            // Échec du service : on réessaiera dans une heure plutôt que dans 30 jours.
            Cache::put($key, $places ?? [], $places === null ? now()->addHour() : now()->addDays(30));
            $places ??= [];
        }

        return ApiResponse::success(['places' => $places]);
    }

    private function canManage(?User $user, Listing $listing): bool
    {
        return $user !== null && ($user->can('update', $listing) || $user->can('delete', $listing));
    }

    /**
     * @param  iterable<Listing>  $listings
     * @return array<int, array<string, mixed>>
     */
    private function cards(iterable $listings): array
    {
        $cards = [];
        foreach ($listings as $listing) {
            $cards[] = (new ListingSearchResource($listing->toSearchableArray()))->resolve();
        }

        return $cards;
    }

    /**
     * @return array<int, array{category: string, label: string, name: string|null, distance_m: int}>|null
     */
    private function lookupPlaces(float $lat, float $lng): ?array
    {
        $around = "(around:1200,{$lat},{$lng})";
        $query = '[out:json][timeout:20];('
            ."nwr[\"amenity\"~\"^(school|pharmacy|hospital|clinic|marketplace|bank|fuel)$\"]{$around};"
            ."nwr[\"shop\"=\"supermarket\"]{$around};"
            .');out center 80;';

        try {
            $response = Http::withHeaders(['User-Agent' => 'ImmoAfrica/1.0 (lieux proches des annonces)'])
                ->timeout(20)
                ->asForm()
                ->post('https://overpass-api.de/api/interpreter', ['data' => $query]);
        } catch (Throwable) {
            return null;
        }
        if (! $response->successful() || ! is_array($response->json('elements'))) {
            return null;
        }

        $nearest = [];
        foreach ($response->json('elements') as $element) {
            if (! is_array($element)) {
                continue;
            }
            $tags = is_array($element['tags'] ?? null) ? $element['tags'] : [];
            $category = ($tags['shop'] ?? null) === 'supermarket' ? 'supermarket' : ($tags['amenity'] ?? null);
            $category = $category === 'clinic' ? 'hospital' : $category;
            if (! is_string($category) || ! isset(self::PLACES[$category])) {
                continue;
            }
            $pointLat = $element['lat'] ?? $element['center']['lat'] ?? null;
            $pointLng = $element['lon'] ?? $element['center']['lon'] ?? null;
            if (! is_numeric($pointLat) || ! is_numeric($pointLng)) {
                continue;
            }
            $distance = $this->distance($lat, $lng, (float) $pointLat, (float) $pointLng);
            if (! isset($nearest[$category]) || $distance < $nearest[$category]['distance_m']) {
                $name = isset($tags['name']) && is_string($tags['name']) ? mb_substr(trim($tags['name']), 0, 80) : null;
                $nearest[$category] = [
                    'category' => $category,
                    'label' => self::PLACES[$category],
                    'name' => $name === '' ? null : $name,
                    'distance_m' => $distance,
                ];
            }
        }

        usort($nearest, fn (array $a, array $b): int => $a['distance_m'] <=> $b['distance_m']);

        return $nearest;
    }

    /** Distance à vol d'oiseau, en mètres arrondis à 10 m. */
    private function distance(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $radius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return (int) (round($radius * 2 * atan2(sqrt($a), sqrt(1 - $a)) / 10) * 10);
    }
}
