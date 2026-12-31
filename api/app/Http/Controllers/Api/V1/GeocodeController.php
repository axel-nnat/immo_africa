<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Recherche d'un lieu (quartier, repère, rue) pour placer une annonce sur
 * la carte. Passe par OpenStreetMap (Nominatim, gratuit) depuis le serveur :
 * réponses gardées 30 jours et appels limités, comme le demandent ses règles.
 */
class GeocodeController extends Controller
{
    private const CITIES = ['Douala', 'Yaoundé', 'Kribi'];

    public function search(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:150'],
            'city' => ['nullable', 'string', 'in:'.implode(',', self::CITIES)],
        ], [
            'q.required' => 'Écrivez un quartier, une rue ou un repère.',
            'q.min' => 'Écrivez un quartier, une rue ou un repère.',
        ]);

        $query = trim(preg_replace('/\s+/u', ' ', $data['q']) ?? $data['q']);
        $city = $data['city'] ?? null;
        $key = 'geocode:'.md5(mb_strtolower($query.'|'.$city));

        $results = Cache::get($key);
        if (! is_array($results)) {
            $results = $this->lookup($query, $city);
            if ($results === null) {
                return ApiResponse::error('La recherche de lieu ne répond pas pour le moment. Placez le point à la main sur la carte.', status: 503);
            }
            Cache::put($key, $results, now()->addDays(30));
        }

        return ApiResponse::success(['results' => $results]);
    }

    /**
     * @return array<int, array{label: string, lat: float, lng: float}>|null
     */
    private function lookup(string $query, ?string $city): ?array
    {
        try {
            $response = Http::withHeaders(['User-Agent' => 'ImmoAfrica/1.0 (recherche de lieu pour annonces)'])
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => implode(', ', array_filter([$query, $city, 'Cameroun'])),
                    'format' => 'jsonv2',
                    'countrycodes' => 'cm',
                    'limit' => 6,
                    'accept-language' => 'fr',
                ]);
        } catch (Throwable) {
            return null;
        }
        if (! $response->successful() || ! is_array($response->json())) {
            return null;
        }

        $results = [];
        foreach ($response->json() as $place) {
            if (! is_array($place) || ! isset($place['lat'], $place['lon'], $place['display_name'])) {
                continue;
            }
            // « Carrefour Kotto, Bonamoussadi, Douala V, Wouri, Littoral, Cameroun » → les 3 premiers morceaux suffisent.
            $parts = array_slice(array_map('trim', explode(',', (string) $place['display_name'])), 0, 3);
            $results[] = [
                'label' => implode(', ', $parts),
                'lat' => round((float) $place['lat'], 6),
                'lng' => round((float) $place['lon'], 6),
            ];
        }

        return $results;
    }
}
