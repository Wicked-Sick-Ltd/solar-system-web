<?php

use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\PrivateNightWeather;
use App\Http\Middleware\PrivateObservingShortlist;
use App\Http\Middleware\PrivateObservingSync;
use App\Http\Middleware\SetResponseHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // KPI Bot's /api/stats/users is machine-to-machine. The framework's
        // default CORS paths include api/*, so HandleCors would answer an
        // anonymous preflight with 204 and allow headers before routing.
        // Skip it for this exact path so the controller can refuse the method.
        // Routing compares the decoded path, so path() would let %75sers through.
        HandleCors::skipWhen(static function (Request $request): bool {
            return $request->decodedPath() === 'api/stats/users';
        });

        // Local nginx/PHP-FPM forwards the visitor scheme. Trust that peer
        // (and private LAN ranges) for For/Port/Proto only. A client-supplied
        // X-Forwarded-Host is ignored so it cannot spoof the host. The
        // allowlist is config('site.trusted_proxies'), which config:cache
        // freezes from TRUSTED_PROXIES. Set TRUSTED_PROXIES=* only when every
        // connecting peer is a proxy. The kernel is resolved before
        // LoadConfiguration, so the allowlist is applied once config exists.
        $applyTrustedProxies = static function () use ($middleware): void {
            $trustedProxies = config('site.trusted_proxies', '127.0.0.1,::1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16');
            $trustedProxies = is_string($trustedProxies) ? trim($trustedProxies) : '';
            $trustedProxies = $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(
                    array_map(trim(...), explode(',', $trustedProxies)),
                    static fn (string $proxy): bool => $proxy !== '',
                ));
            $middleware->trustProxies(
                at: $trustedProxies,
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        };
        $app = Application::getInstance();
        if ($app->bound('config')) {
            $applyTrustedProxies();
        } else {
            $app->booted($applyTrustedProxies);
        }
        // A session records its account's password fingerprint at sign-in. After a
        // password reset, every other session of that account is signed out on its
        // next request. A session with no fingerprint — one issued before this
        // check — is signed out too, instead of being given the current password.
        // authenticateSessions() adds that check to the web group. This framework
        // stores the alias there; replace both that alias and the framework class
        // so the slot that actually runs is the subclass, which rejects a missing
        // fingerprint instead of copying in the current password hash.
        $middleware->authenticateSessions();
        $middleware->alias([
            'auth.session' => AuthenticateSession::class,
        ]);
        $middleware->replace(
            Illuminate\Session\Middleware\AuthenticateSession::class,
            AuthenticateSession::class,
        );
        $middleware->web(replace: [
            'auth.session' => AuthenticateSession::class,
            Illuminate\Session\Middleware\AuthenticateSession::class => AuthenticateSession::class,
        ]);

        // Global prepend so on the response it runs outermost — after Livewire's
        // globally-pushed back-button-cache middleware — letting our public
        // Cache-Control win on the cacheable routes (interactive pages keep
        // Livewire's no-store).
        $middleware->prepend([SetResponseHeaders::class, PrivateObservingSync::class, PrivateNightWeather::class, PrivateObservingShortlist::class]);
    })
    // Bind the exception handler. /api is HTML Livewire, not a JSON API.
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
    })
    ->create();
