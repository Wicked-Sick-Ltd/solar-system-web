<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Solar System DB backend
    |--------------------------------------------------------------------------
    |
    | The read-only REST API this front-end consumes. Nothing about the backend
    | is hard-coded anywhere else — everything keys off these values. Cache TTLs
    | (seconds) reflect that the backend refreshes nightly: long-lived reference
    | data can be cached for a day, catalogue listings for hours, and live
    | positional data for only a couple of minutes.
    |
    */

    'solar' => [
        // Transport: where this server fetches the catalogue from. On php01 the API
        // listens on loopback, so production uses http://127.0.0.1:8003/api/v1 and
        // never leaves the box (see DEPLOYMENT.md).
        'base_url' => rtrim((string) env('API_BASE_URL', 'http://127.0.0.1:8003/api/v1'), '/'),
        // Display: the public catalogue root shown to visitors and used for the
        // /api page, docs/MCP links and /api/v1 redirects. Defaults to base_url.
        'public_url' => rtrim((string) env('API_PUBLIC_URL', ''), '/'),
        'timeout' => (int) env('SOLAR_API_TIMEOUT', 8),
        'planner_timeout' => (int) env('SOLAR_PLANNER_TIMEOUT', 40),

        'cache' => [
            // Reference data that barely changes between nightly builds.
            'reference' => (int) env('SOLAR_CACHE_REFERENCE', 86400),   // 24h
            // Catalogue listings and object detail.
            'catalog' => (int) env('SOLAR_CACHE_CATALOG', 21600),       // 6h
            // Computed ephemeris — date-sensitive, keep it short.
            'positions' => (int) env('SOLAR_CACHE_POSITIONS', 300),     // 5m
            // Cheap reachability probe used for graceful degradation.
            'health' => (int) env('SOLAR_CACHE_HEALTH', 30),            // 30s
        ],
    ],

    // Mailchimp Marketing API — newsletter signups (double opt-in). The data
    // centre prefix is derived from the key's "-usNN" suffix. Leave the key
    // unset to hide the signup form entirely.
    // KPI Bot bearer token for GET /api/stats/users. Unset means 503 not_configured.
    'stats_api' => [
        'token' => env('STATS_API_TOKEN'),
    ],

    'mailchimp' => [
        'api_key' => env('MAILCHIMP_API_KEY'),
        'audience_id' => env('MAILCHIMP_AUDIENCE_ID'),
    ],

    // what3words v3 API. The sky panel converts a pasted address and does not
    // cache it. The observatory can also locate a site, and caches a successful
    // result. Leave the key unset to hide both options.
    'what3words' => [
        'key' => env('W3W_API_KEY'),
        'cache_seconds' => (int) env('W3W_CACHE_SECONDS', 604800),
        // Fresh reverse lookups of saved-site coordinates per request. Cached
        // coordinates are free and do not count against this.
        'reverse_budget' => 8,
    ],

    // Open-Meteo forecast API — observer panel weather outlook. No API key.
    'open_meteo' => [
        'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com'),
        'timeout' => (int) env('OPEN_METEO_TIMEOUT', 6),
        'cache_seconds' => (int) env('OPEN_METEO_CACHE_SECONDS', 1800),
    ],

    // CookieYes CMP. Leave the script id empty to keep the built-in cookie banner.
    // A non-empty id loads CookieYes before gtag.js and hides that banner.
    'cookieyes' => [
        'script_id' => env('COOKIEYES_SCRIPT_ID'),
    ],

    // JPL Horizons — geocentric vectors for close-approach diagrams. No API key.
    // Reads are cached; a failure falls back to a labelled two-body path.
    'horizons' => [
        'base_url' => env('HORIZONS_BASE_URL', 'https://ssd.jpl.nasa.gov/api/horizons.api'),
        'timeout' => (int) env('HORIZONS_TIMEOUT', 6),
        'cache_seconds' => (int) env('HORIZONS_CACHE_SECONDS', 43200),
    ],

];
