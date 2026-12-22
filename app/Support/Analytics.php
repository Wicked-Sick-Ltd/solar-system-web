<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * What the site may tell Google Analytics about the address it is on.
 *
 * gtag takes page_location from the address bar unless it is told otherwise,
 * so any sensitive query string reaches Google the moment a visitor who has
 * accepted analytics opens the link — before they touch anything on the page.
 * Settings share links carry an observing location in the URL fragment
 * (`#s=…`), which never reaches this request. Older `?s=` links still might,
 * so those query values are replaced here. Observing `lat` and `lon` query
 * values are replaced too: the night tools refuse to copy them into the page,
 * and they must not reach Google either. PHP folds `lat[]` and `s[]` onto
 * those same keys, and `p[lon][]` onto `p[lon]`. A list of try-it bags
 * (`p[][lat]`, `p[][lon]`) keeps the coordinates one level down, so the try-it
 * bag is walked until every `lat` and `lon` entry is replaced. The browser
 * script reads the result from a meta tag, including after Livewire
 * navigation, instead of the address bar.
 */
final class Analytics
{
    /**
     * Query parameters whose values never leave the first party.
     * `s` is the settings share token. `lat` and `lon` are an observing location.
     */
    public const array REDACTED_QUERY_PARAMS = ['s', 'lat', 'lon'];

    /** Try-it parameter names on /api that carry an observer location. */
    private const array REDACTED_TRY_PARAMS = ['lat', 'lon'];

    /** Stands in for a redacted value, so "a share link was opened" still counts without the payload. */
    public const string REDACTED = 'redacted';

    /**
     * GA4 measurement id from GA4_MEASUREMENT_ID, or null when analytics must not render.
     * Anything that is not a measurement id is treated as unset so it cannot be echoed into HTML.
     */
    public static function measurementId(): ?string
    {
        $id = config('site.analytics.ga_measurement_id');

        if (! is_string($id) || self::onCredentialPath()) {
            return null;
        }

        $id = strtoupper(trim($id));

        return preg_match('/\AG-[A-Z0-9]{4,32}\z/', $id) === 1 ? $id : null;
    }

    /**
     * Google Tag Manager container id from GTM_CONTAINER_ID, or null when Tag Manager must not render.
     * Anything that is not a container id is treated as unset so it cannot be echoed into HTML.
     */
    public static function gtmContainerId(): ?string
    {
        $id = config('site.analytics.gtm_container_id');

        if (! is_string($id) || self::onCredentialPath()) {
            return null;
        }

        $id = strtoupper(trim($id));

        return preg_match('/\AGTM-[A-Z0-9]{4,16}\z/', $id) === 1 ? $id : null;
    }

    /**
     * CookieYes client id, or null when the script must not load.
     *
     * The emailed reset link carries its token in the path. Error pages at that
     * address (429, 500) render the shared layout, so the third-party script
     * must not run there with `window.location` in scope.
     */
    public static function cookieYesScriptId(): ?string
    {
        $id = config('services.cookieyes.script_id');

        if (! is_string($id) || self::onCredentialPath()) {
            return null;
        }

        $id = trim($id);

        return $id === '' ? null : $id;
    }

    /**
     * The emailed password reset link carries its token in the path. It normally
     * answers with a redirect, but an error page (429, 500, 503) renders at that
     * address, so no Google tag may load there.
     */
    private static function onCredentialPath(): bool
    {
        return request()->is('reset-password/*');
    }

    /** 'denied' only when ANALYTICS_CONSENT_DEFAULT says so; every other value is 'granted'. */
    public static function consentDefault(): string
    {
        $value = config('site.analytics.consent_default');

        return is_string($value) && strtolower(trim($value)) === 'denied' ? 'denied' : 'granted';
    }

    /**
     * Sister-site hosts for outbound_click, lower-cased bare hostnames only.
     *
     * @return list<string>
     */
    public static function sisterHosts(): array
    {
        $hosts = config('site.analytics.sister_hosts');
        if (! is_array($hosts)) {
            return [];
        }
        $clean = [];
        foreach ($hosts as $host) {
            if (! is_string($host)) {
                continue;
            }
            $host = strtolower(trim($host));
            if (preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}\z/', $host) === 1) {
                $clean[] = $host;
            }
        }

        return array_values(array_unique($clean));
    }

    /** Consent UI runs when GA4, Tag Manager, or both are configured. */
    public static function enabled(): bool
    {
        return self::measurementId() !== null || self::gtmContainerId() !== null;
    }

    /** First-party consent script. Empty when the file cannot be read. */
    public static function clientScript(): string
    {
        $script = file_get_contents(resource_path('js/analytics-consent.js'));

        return is_string($script) ? $script : '';
    }

    /** The current URL with those parameters redacted, for gtag's page_location. */
    public static function pageLocation(?Request $request = null): string
    {
        $request ??= request();

        $query = self::redactQuery($request->query());
        $url = $request->url();

        return $query === [] ? $url : $url.'?'.http_build_query($query);
    }

    /**
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    private static function redactQuery(array $query): array
    {
        foreach (self::REDACTED_QUERY_PARAMS as $key) {
            // `lat[]=51.5` and `s[token]=…` arrive as an array under `lat` or `s`.
            // Replacing the whole value drops every nested entry.
            if (array_key_exists($key, $query)) {
                $query[$key] = self::REDACTED;
            }
        }
        if (isset($query['p']) && is_array($query['p'])) {
            $query['p'] = self::redactTryBag($query['p']);
        }

        return $query;
    }

    /**
     * Coordinates inside the /api try-it bag, including `p[lon][]` and `p[][lat]`.
     *
     * @param  array<array-key, mixed>  $bag
     * @return array<array-key, mixed>
     */
    private static function redactTryBag(array $bag): array
    {
        foreach ($bag as $key => $value) {
            if (is_string($key) && in_array($key, self::REDACTED_TRY_PARAMS, true)) {
                $bag[$key] = self::REDACTED;

                continue;
            }
            if (is_array($value)) {
                $bag[$key] = self::redactTryBag($value);
            }
        }

        return $bag;
    }
}
