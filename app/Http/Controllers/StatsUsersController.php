<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * GET /api/stats/users: registered-account counts for KPI Bot (machine to machine).
 *
 * Authorization: Bearer <STATS_API_TOKEN> (services.stats_api.token). Read-only,
 * JSON only, cached for 15 minutes; as_of is the cache fill time (UTC).
 * Not a browser endpoint: cross-origin callers get no CORS allow headers,
 * and any method other than GET is 405.
 */
final class StatsUsersController
{
    public const CACHE_KEY = 'stats:users:v1';

    public const CACHE_TTL_SECONDS = 900;

    public function __invoke(Request $request): JsonResponse
    {
        if ($request->getMethod() !== 'GET') {
            return $this->respond(['error' => 'method_not_allowed'], 405)
                ->header('Allow', 'GET');
        }

        $expected = config('services.stats_api.token');
        if (! is_string($expected) || trim($expected) === '') {
            return $this->respond(['error' => 'not_configured'], 503);
        }

        $given = $request->bearerToken();
        if (! is_string($given) || $given === '' || ! hash_equals(trim($expected), $given)) {
            return $this->respond(['error' => 'unauthorized'], 401)
                ->header('WWW-Authenticate', 'Bearer');
        }

        try {
            /** @var array{site: string, total_users: int, new_users_24h: int, as_of: string} $payload */
            $payload = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, fn (): array => $this->payload());
        } catch (Throwable $e) {
            report($e);

            return $this->respond(['error' => 'unavailable'], 500);
        }

        return $this->respond($payload, 200);
    }

    /**
     * @return array{site: string, total_users: int, new_users_24h: int, as_of: string}
     */
    private function payload(): array
    {
        $now = now();

        return [
            'site' => 'publicuniverse',
            'total_users' => User::query()->count(),
            'new_users_24h' => User::query()
                ->where('created_at', '>=', $now->copy()->subDay())
                ->where('created_at', '<=', $now)
                ->count(),
            'as_of' => $now->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function respond(array $body, int $status): JsonResponse
    {
        return response()->json($body, $status)
            ->header('Cache-Control', 'no-store');
    }
}
