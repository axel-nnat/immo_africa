<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ContactRequest;
use App\Models\Listing;
use App\Models\SiteEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Statistiques de visite maison, gratuites et anonymes : pages vues et liens
 * cliqués, sans cookie ni adresse IP enregistrée.
 */
class SiteStatsController extends Controller
{
    private const TIMEZONE = 'Africa/Douala';

    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|headless|lighthouse|curl|wget|python|axios/i';

    public function track(Request $request): Response
    {
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOTS, $agent) === 1) {
            return response()->noContent();
        }

        // Envoyé en text/plain par le navigateur (pas de requête préalable CORS).
        $payload = json_decode((string) $request->getContent(), true);
        $validator = Validator::make(is_array($payload) ? $payload : [], [
            'type' => ['required', 'in:view,click'],
            'visitor' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,40}$/'],
            'path' => ['required', 'string', 'max:500', 'starts_with:/'],
            'target' => ['nullable', 'string', 'max:500'],
            'label' => ['nullable', 'string', 'max:300'],
            'kind' => ['nullable', 'in:whatsapp,phone,email,internal,external'],
            'referrer' => ['nullable', 'string', 'max:500'],
        ]);
        if ($validator->fails()) {
            return response()->noContent(422);
        }
        $data = $validator->validated();

        $query = [];
        parse_str((string) parse_url($data['path'], PHP_URL_QUERY), $query);
        $path = (string) parse_url($data['path'], PHP_URL_PATH);

        SiteEvent::create([
            'type' => $data['type'],
            'day' => Carbon::now(self::TIMEZONE)->toDateString(),
            'visitor' => $data['visitor'],
            'path' => mb_substr($path === '' ? '/' : $path, 0, 255),
            'target' => isset($data['target']) ? mb_substr($data['target'], 0, 255) : null,
            'label' => isset($data['label']) ? mb_substr(trim(preg_replace('/\s+/u', ' ', $data['label']) ?? ''), 0, 120) : null,
            'kind' => $data['kind'] ?? null,
            'source' => $data['type'] === 'view' ? $this->source($query, $data['referrer'] ?? null, $request) : null,
            'device' => $this->device($agent),
        ]);

        return response()->noContent();
    }

    public function stats(Request $request): JsonResponse
    {
        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $today = Carbon::now(self::TIMEZONE)->startOfDay();
        $from = $today->copy()->subDays($days - 1);
        $previousFrom = $from->copy()->subDays($days);

        $period = fn (): Builder => SiteEvent::query()->where('day', '>=', $from->toDateString());
        $views = fn (): Builder => $period()->where('type', 'view');
        $clicks = fn (): Builder => $period()->where('type', 'click');

        $rows = $period()
            ->selectRaw("day, SUM(CASE WHEN type = 'view' THEN 1 ELSE 0 END) AS views")
            ->selectRaw("COUNT(DISTINCT CASE WHEN type = 'view' THEN visitor END) AS visitors")
            ->selectRaw("SUM(CASE WHEN type = 'click' AND kind IN ('whatsapp', 'phone') THEN 1 ELSE 0 END) AS contacts")
            ->groupBy('day')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row): string => substr((string) $row->day, 0, 10));

        $daily = [];
        for ($day = $from->copy(); $day->lte($today); $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $daily[] = [
                'day' => $day->toDateString(),
                'views' => (int) ($row->views ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
                'contacts' => (int) ($row->contacts ?? 0),
            ];
        }

        $visitors = (int) $views()->distinct()->count('visitor');
        $previousVisitors = (int) SiteEvent::query()
            ->where('type', 'view')
            ->where('day', '>=', $previousFrom->toDateString())
            ->where('day', '<', $from->toDateString())
            ->distinct()->count('visitor');

        $pages = $views()
            ->select('path')
            ->selectRaw('COUNT(*) AS views, COUNT(DISTINCT visitor) AS visitors')
            ->groupBy('path')->orderByDesc('views')->limit(10)->toBase()->get();
        $listingIds = $pages->map(fn ($row) => preg_match('#^/annonce/(\d+)$#', (string) $row->path, $match) === 1 ? (int) $match[1] : null)->filter()->values();
        $titles = $listingIds->isEmpty() ? collect() : Listing::query()->whereIn('id', $listingIds)->pluck('title', 'id');

        return ApiResponse::success([
            'days' => $days,
            'totals' => [
                'visitors' => $visitors,
                'previous_visitors' => $previousVisitors,
                'today_visitors' => (int) SiteEvent::query()->where('type', 'view')->where('day', $today->toDateString())->distinct()->count('visitor'),
                'views' => (int) $views()->count(),
                'whatsapp_clicks' => (int) $clicks()->where('kind', 'whatsapp')->count(),
                'phone_clicks' => (int) $clicks()->where('kind', 'phone')->count(),
                'contact_requests' => ContactRequest::query()->where('created_at', '>=', $from->copy()->utc())->count(),
            ],
            'daily' => $daily,
            'pages' => $pages->map(fn ($row): array => [
                'path' => $row->path,
                'title' => preg_match('#^/annonce/(\d+)$#', (string) $row->path, $match) === 1 ? ($titles[(int) $match[1]] ?? null) : null,
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
            ])->all(),
            'clicks' => $clicks()
                ->select('kind', 'label', 'target')
                ->selectRaw('COUNT(*) AS clicks')
                ->groupBy('kind', 'label', 'target')->orderByDesc('clicks')->limit(15)->toBase()->get()
                ->map(fn ($row): array => [
                    'kind' => $row->kind,
                    'label' => $row->label,
                    'target' => $row->target,
                    'clicks' => (int) $row->clicks,
                ])->all(),
            'sources' => $this->breakdown($views(), 'source'),
            'devices' => $this->breakdown($views(), 'device'),
        ]);
    }

    /**
     * Vues et contacts de chaque annonce demandée (page « Annonces » de l'équipe).
     */
    public function listings(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn (string $id): int => (int) trim($id))
            ->filter(fn (int $id): bool => $id > 0)->unique()->take(100)->values();
        if ($ids->isEmpty()) {
            return ApiResponse::success(['items' => (object) []]);
        }

        $today = Carbon::now(self::TIMEZONE)->startOfDay();
        $weekStart = $today->copy()->subDays(6)->toDateString();
        $rows = SiteEvent::query()
            ->where('day', '>=', $today->copy()->subDays(29)->toDateString())
            ->whereIn('path', $ids->map(fn (int $id): string => "/annonce/{$id}")->all())
            ->select('path')
            ->selectRaw("COUNT(DISTINCT CASE WHEN type = 'view' AND day >= ? THEN visitor END) AS views_7d", [$weekStart])
            ->selectRaw("COUNT(DISTINCT CASE WHEN type = 'view' THEN visitor END) AS views_30d")
            ->selectRaw("SUM(CASE WHEN type = 'click' AND kind = 'whatsapp' THEN 1 ELSE 0 END) AS whatsapp_30d")
            ->selectRaw("SUM(CASE WHEN type = 'click' AND kind = 'phone' THEN 1 ELSE 0 END) AS calls_30d")
            ->groupBy('path')
            ->toBase()
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $items[(int) substr((string) $row->path, strlen('/annonce/'))] = [
                'views_7d' => (int) $row->views_7d,
                'views_30d' => (int) $row->views_30d,
                'whatsapp_30d' => (int) $row->whatsapp_30d,
                'calls_30d' => (int) $row->calls_30d,
            ];
        }

        return ApiResponse::success(['items' => (object) $items]);
    }

    /** Efface les statistiques de plus de 13 mois. */
    public static function prune(): int
    {
        return SiteEvent::query()->where('day', '<', Carbon::now(self::TIMEZONE)->subMonths(13)->toDateString())->delete();
    }

    /**
     * @return array<int, array{name: string|null, visitors: int}>
     */
    private function breakdown(Builder $query, string $column): array
    {
        return $query->select($column)
            ->selectRaw('COUNT(DISTINCT visitor) AS visitors')
            ->groupBy($column)->orderByDesc('visitors')->limit(8)->toBase()->get()
            ->map(fn ($row): array => ['name' => $row->{$column}, 'visitors' => (int) $row->visitors])
            ->all();
    }

    /**
     * D'où vient le visiteur : ?utm_source=… s'il y en a un, sinon le site
     * précédent. Les applications (WhatsApp…) n'en donnent souvent aucun.
     *
     * @param  array<mixed>  $query
     */
    private function source(array $query, ?string $referrer, Request $request): ?string
    {
        $utm = $query['utm_source'] ?? null;
        if (is_string($utm) && $utm !== '') {
            return mb_substr(mb_strtolower(trim($utm)), 0, 80);
        }
        $host = is_string($referrer) ? parse_url($referrer, PHP_URL_HOST) : null;
        if (! is_string($host) || $host === '') {
            return null;
        }
        $host = mb_strtolower(preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $host) ?? $host);
        $own = [mb_strtolower((string) $request->getHost()), mb_strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))];
        if (in_array($host, $own, true) || str_ends_with($host, 'immoafricacm.workers.dev') || str_ends_with($host, '.onrender.com')) {
            return null;
        }

        return mb_substr($host, 0, 80);
    }

    private function device(string $agent): string
    {
        if (preg_match('/ipad|tablet/i', $agent) === 1) {
            return 'tablet';
        }

        return preg_match('/mobile|android|iphone/i', $agent) === 1 ? 'mobile' : 'desktop';
    }
}
