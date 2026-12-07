<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

// Placeholder only, set via config(); not a real credential.
const STATS_TEST_TOKEN = 'test-stats-token';

beforeEach(function () {
    fakeSolar();
    config(['services.stats_api.token' => STATS_TEST_TOKEN]);
});

afterEach(fn () => Carbon::setTestNow());

it('returns 503 when the token is not configured', function (?string $token) {
    config(['services.stats_api.token' => $token]);

    $response = $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users');

    $response->assertStatus(503)->assertExactJson(['error' => 'not_configured']);
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
})->with([null, '', '   ']);

it('returns 401 without a bearer token', function () {
    $this->getJson('/api/stats/users')
        ->assertStatus(401)
        ->assertExactJson(['error' => 'unauthorized'])
        ->assertHeader('WWW-Authenticate', 'Bearer');
});

it('returns 401 for a wrong bearer token', function () {
    $this->withToken('wrong-token')->getJson('/api/stats/users')
        ->assertStatus(401)
        ->assertExactJson(['error' => 'unauthorized']);
});

it('rejects non-GET requests with 405, Allow: GET and no-store', function (string $method, bool $withToken) {
    $request = $withToken ? $this->withToken(STATS_TEST_TOKEN) : $this;

    $response = $request->call($method, '/api/stats/users');

    $response->assertStatus(405)->assertHeader('Allow', 'GET');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
})->with([
    'HEAD anonymous' => ['HEAD', false],
    'HEAD with token' => ['HEAD', true],
    'OPTIONS anonymous' => ['OPTIONS', false],
    'POST anonymous' => ['POST', false],
    'POST with token' => ['POST', true],
    'PUT anonymous' => ['PUT', false],
    'DELETE anonymous' => ['DELETE', false],
]);

it('refuses an anonymous CORS preflight from a disallowed origin', function () {
    $response = $this->options('/api/stats/users', [], [
        'Origin' => 'https://evil.example',
        'Access-Control-Request-Method' => 'GET',
    ]);

    $response->assertStatus(405)->assertHeader('Allow', 'GET');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->has('Access-Control-Allow-Origin'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Methods'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Headers'))->toBeFalse();
});

it('refuses a CORS preflight when the stats path is percent-encoded', function () {
    $response = $this->options('/api/stats/%75sers', [], [
        'Origin' => 'https://evil.example',
        'Access-Control-Request-Method' => 'GET',
    ]);

    $response->assertStatus(405)->assertHeader('Allow', 'GET');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->has('Access-Control-Allow-Origin'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Methods'))->toBeFalse()
        ->and($response->headers->has('Access-Control-Allow-Headers'))->toBeFalse();
});

it('does not add CORS allow headers to a cross-origin GET', function () {
    $response = $this->withHeaders([
        'Origin' => 'https://evil.example',
    ])->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users');

    $response->assertOk();
    expect($response->headers->has('Access-Control-Allow-Origin'))->toBeFalse();
});

it('still answers CORS preflight on other api paths', function () {
    $this->options('/api/v1/search', [], [
        'Origin' => 'https://catalogue.example',
        'Access-Control-Request-Method' => 'GET',
    ])->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', '*');
});

it('excludes only the web forgery middleware on the stats route', function () {
    $route = Route::getRoutes()->getByName('api.stats.users');

    expect($route)->not->toBeNull()
        ->and($route->excludedMiddleware())->toBe([PreventRequestForgery::class])
        ->and(app(PreventRequestForgery::class)->getExcludedPaths())->toBe([]);
});

it('returns 405 rather than 419 when the CSRF unit-test bypass is off', function (string $method) {
    $this->app->instance('env', 'production');

    $headers = [
        'Origin' => 'https://evil.example',
        'Sec-Fetch-Site' => 'cross-site',
    ];

    $response = match ($method) {
        'POST' => $this->post('/api/stats/users', [], $headers),
        'PUT' => $this->put('/api/stats/users', [], $headers),
        'DELETE' => $this->delete('/api/stats/users', [], $headers),
    };

    $response->assertStatus(405)->assertHeader('Allow', 'GET');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
})->with(['POST', 'PUT', 'DELETE']);

it('still rejects cross-site posts on other routes when the CSRF unit-test bypass is off', function () {
    $this->app->instance('env', 'production');

    $this->withHeaders([
        'Origin' => 'https://evil.example',
        'Sec-Fetch-Site' => 'cross-site',
    ])->post('/api-access')->assertStatus(419);

    $this->withHeaders([
        'Origin' => 'https://evil.example',
        'Sec-Fetch-Site' => 'cross-site',
    ])->post('/feedback')->assertStatus(419);
});

it('counts registered accounts and those created in the last 24 hours', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-06 12:00:00', 'UTC'));

    User::factory()->create(['created_at' => now()->subDays(3)]);
    User::factory()->create(['created_at' => now()->subHours(23)]);
    User::factory()->create(['created_at' => now()->subHour()]);
    User::factory()->create(['created_at' => now()->addDay()]);

    $response = $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users');

    $response->assertOk()->assertExactJson([
        'site' => 'publicuniverse',
        'total_users' => 4,
        'new_users_24h' => 2,
        'as_of' => '2026-12-06T12:00:00Z',
    ]);
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');
});

it('reports zeros when there are no accounts', function () {
    $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users')
        ->assertOk()
        ->assertJsonPath('total_users', 0)
        ->assertJsonPath('new_users_24h', 0);
});

it('serves the cached counts for 15 minutes', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-06 12:00:00', 'UTC'));
    User::factory()->create();

    $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users')->assertJsonPath('total_users', 1);

    User::factory()->create();
    Carbon::setTestNow(Carbon::parse('2026-12-06 12:14:59', 'UTC'));
    $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users')
        ->assertJsonPath('total_users', 1)
        ->assertJsonPath('as_of', '2026-12-06T12:00:00Z');

    Carbon::setTestNow(Carbon::parse('2026-12-06 12:15:01', 'UTC'));
    $this->withToken(STATS_TEST_TOKEN)->getJson('/api/stats/users')
        ->assertJsonPath('total_users', 2)
        ->assertJsonPath('as_of', '2026-12-06T12:15:01Z');
});
