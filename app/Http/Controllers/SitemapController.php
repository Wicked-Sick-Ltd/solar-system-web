<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Sitemap\SitemapBuilder;
use Illuminate\Http\Response;

/**
 * Sitemap index at /sitemap.xml, with one child urlset per kind of page.
 * The documents are cached (a day when the catalogue read completed, otherwise
 * ten minutes) and every <loc> is on the canonical host.
 */
final class SitemapController extends Controller
{
    public function index(SitemapBuilder $sitemap): Response
    {
        $documents = $sitemap->remember();

        return $this->xml($documents['index'], $documents['complete'], $documents['expires_at']);
    }

    public function child(string $name, SitemapBuilder $sitemap): Response
    {
        $documents = $sitemap->remember();
        $xml = $documents['children'][$name] ?? null;
        abort_if(! is_string($xml), 404);

        return $this->xml($xml, $documents['complete'], $documents['expires_at']);
    }

    private function xml(string $xml, bool $complete, int $expiresAt): Response
    {
        if ($complete) {
            $control = 'public, max-age=3600, s-maxage=86400';
        } else {
            $remaining = max(0, $expiresAt - now()->getTimestamp());
            $control = 'public, max-age='.$remaining.', s-maxage='.$remaining;
        }

        return response($xml)->withHeaders([
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => $control,
        ]);
    }
}
