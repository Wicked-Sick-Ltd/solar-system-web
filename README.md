# Public Universe — astronomy for everyone

[![CI](https://github.com/Wicked-Sick-Ltd/solar-system-web/actions/workflows/ci.yml/badge.svg)](https://github.com/Wicked-Sick-Ltd/solar-system-web/actions/workflows/ci.yml)

A free, server-rendered astronomy platform for curious minds, classrooms and
researchers: our solar system, exoplanets, interactive galaxy exploration and
observing tools. Public browsing and learning require no account.

Astronomical data comes from the read-only
[`Wicked-Sick-Ltd/solar-system-db`](https://github.com/Wicked-Sick-Ltd/solar-system-db)
REST API, which brings together NASA, JPL and other astronomical sources. This
front end stores lightweight user accounts, email visibility alerts and public release history in its
own database. Consult individual source references and reuse terms when using
the data; the repository's MIT licence applies to the code.

Published hosts are **[publicuniverse.net](https://publicuniverse.net)** (the
site), **api.publicuniverse.net** (REST and MCP) and
**download.publicuniverse.net** (the catalogue manifest).
`sol.wickedsick.com`, `api.sol.wickedsick.com` and `download.sol.wickedsick.com`
keep serving in parallel. The website 301 is on hold, and there are no API or
MCP redirects. See the [migration runbook](docs/PUBLIC-UNIVERSE-MIGRATION.md).

This is an **astronomy** site, not astrology. The original solar-system-only
product brief in [`BRIEF.md`](BRIEF.md) is historical. Deployment instructions
are in [`DEPLOYMENT.md`](DEPLOYMENT.md).

## Credits

Built with Grok Bot (xAI) and Cursor, a Wicked Sick pro bono project.

## Stack

- **Laravel 13** + **Livewire 4** (full-page components) + **Alpine** (bundled with Livewire)
- **Tailwind CSS 4** via the Vite plugin; self-hosted **Inter** + **Newsreader** fonts (no runtime Google Fonts)
- **PHP 8.4+** (the current Laravel 13 / Symfony 8.1 dependency graph requires 8.4.1)
- **Node 22** for the Vite asset build
- **Pest 4** for tests
- SQLite (or another Laravel-supported DB) for user accounts + visibility alerts
- Filesystem sessions/cache by default; catalogue/object data is fetched from the API and cached.

## Local development

Uses [Laravel Herd](https://herd.laravel.com). The project is expected to be
reachable at `https://solar-system.test` so OG / share previews can be tested
over real TLS.

```bash
composer install
npm ci
cp .env.example .env        # then set API_BASE_URL + APP_URL (see below)
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build               # or `npm run dev` for HMR
```

## Cloud agent environment

Cursor Cloud Agents bootstrap this repository with `.cursor/install.sh`
(`install` in `.cursor/environment.json`). The script is idempotent and
non-interactive. It installs PHP 8.4 and the extensions CI uses, including
SQLite and Imagick, plus `tzdata-legacy` so tests can resolve older IANA
names such as `Asia/Calcutta`. It then installs Composer and npm dependencies from the
lockfiles and runs the Vite build. Pest reads the SQLite `:memory:` database
from `phpunit.xml`. A local `.env` is created from `.env.example` only when
one is missing, and an existing file is left unchanged. A new file is adjusted
for this environment: `APP_ENV=local` so `serve.sh`'s plain HTTP server is not
forced onto HTTPS, `APP_URL=http://127.0.0.1:8000`, and `API_BASE_URL` set to
`https://api.publicuniverse.net/api/v1` (the public catalogue in
`CONTRIBUTING.md`). `API_BASE_URL` and `APP_URL` already set in the environment
are kept. Composer and Node downloads are checked against checksums pinned in
`.cursor/install.sh` before they are executed or extracted. `.env` stays
gitignored.

This app has no private Composer packages. If a Flux package (or any other
`composer.fluxui.dev` dependency) is added, install reads `COMPOSER_AUTH`, or
`FLUX_USERNAME` and `FLUX_LICENSE_KEY`, and warns by those names when they are
missing. On each boot, `.cursor/start.sh` prepares the SQLite file and the
`dev-server` terminal runs `php artisan serve` on port 8000.

## Public endpoints

- REST API base URL: `https://api.publicuniverse.net/api/v1`
- MCP endpoint (streamable HTTP): `https://api.publicuniverse.net/mcp`

The in-app `/api` page includes curl examples plus a Claude MCP config snippet.

### Pointing at the backend

Website branding, website URLs and backend endpoints are configured separately:

| Var            | Purpose                                              | Example                                  |
| -------------- | ---------------------------------------------------- | ---------------------------------------- |
| `SITE_NAME` | Visitor-facing name; independent of operational `APP_NAME` | `Public Universe` |
| `API_DOCS_URL` | Optional documentation URL override | `https://api.publicuniverse.net/docs` |
| `SOLAR_DOWNLOAD_URL` | Published catalogue manifest | `https://download.publicuniverse.net/latest.json` |
| `CONTACT_EMAIL` | Public contact address | `hello@wickedsick.com` |
| `API_BASE_URL` | The backend REST API root this server fetches from   | `http://127.0.0.1:8003/api/v1`            |
| `API_PUBLIC_URL` | The root shown to visitors (defaults to `API_BASE_URL`) | `https://api.publicuniverse.net/api/v1`  |
| `APP_URL`      | Canonical public URL (canonical/OG/sitemap/JSON-LD)  | `https://publicuniverse.net`             |

`APP_NAME` also influences default session-cookie and cache names. Keep its
existing value during a branding-only release and change `SITE_NAME` instead.
MCP and OpenAPI URLs shown to visitors come from `API_PUBLIC_URL` (falling
back to `API_BASE_URL`). The download manifest is independent and defaults to
`https://download.publicuniverse.net/latest.json`. Production `APP_URL` stays
`https://publicuniverse.net`. The wickedsick.com names keep serving in
parallel; this application does not redirect them.

**Running the backend locally for development.** The backend repo can be cloned
and run alongside this one. It ships a committed SQLite database and a FastAPI
server:

```bash
# in a clone of Wicked-Sick-Ltd/solar-system-db
python -m venv .venv
.venv/bin/pip install "fastapi" "uvicorn[standard]" "slowapi"
API_PORT=8003 .venv/bin/python api/main.py
```

Then set `API_BASE_URL=http://127.0.0.1:8003/api/v1` in `.env`.
[`docs/openapi.snapshot.json`](docs/openapi.snapshot.json) is a historical
reference copy; it is not automatically synchronized or contract-checked. The
backend's live `/openapi.json` is the source of truth.

## How it's put together

### The data layer (`app/Services/SolarApi/`)

- **`SolarApiClient`** — the single gateway to the backend. One public method per
  endpoint (`objects()`, `object()`, `moons()`, `rings()`, `search()`,
  `positionsBatch()`, `stats()`, …), each returning typed, immutable DTOs from
  `app/Services/SolarApi/Data/`.
- **Catalogue identity** is observed through a short shared lease. Cache generations
  change with the reported build; legacy/unavailable identities use short fresh-only
  caching. About shows API and download identities separately. See
  [catalogue versions and cache rollout](docs/CATALOGUE-CACHE-IDENTITY.md), including
  the existing CDN-entry purge/wait requirement and snapshot-certification limits.
- **Caching for known builds** is config-driven (`config/services.php` → `solar.cache`):
  reference data 24h, catalogue listings 6h, positions 5m, a health probe 30s.
  Reads use **stale-while-revalidate** — a soft-stale entry is served instantly
  and refreshed out of band by the `RefreshSolarCache` queue job (runs inline on
  the `sync` driver locally; use a real queue in production).
- **Graceful degradation** — a 404 returns `null`/empty (clean "not found"); an
  unreachable backend throws `SolarApiUnavailableException`, which pages catch to
  render a calm inline panel (`<x-api-down>`) while the rest of the page keeps
  working. The request is never crashed and no stack trace is ever shown.
- Pagination is **cursor-style** (the backend returns no total): the client
  over-fetches one row to learn whether a next page exists.

### Routes & pages

Every page is a **full-page Livewire component** (`app/Livewire/`), so the
initial response is fully server-rendered HTML — good for SEO — with Livewire
adding interactivity (filters, search-as-you-type, sortable moon tables) on top.
Filter/search/page state lives in the **URL**, so every view is linkable.

| Route                              | Component                  |
| ---------------------------------- | -------------------------- |
| `/`                                | `Home`                     |
| `/objects`, `/objects/{slug}`      | `Objects\Index`, `Objects\Show` |
| `/planets`, `/planets/{slug}`      | `Planets\Index`, `Objects\Show` |
| `/dwarf-planets` `/asteroids` `/comets` `/tnos` | `Category` |
| `/search`                          | `SearchPage`               |
| `/orrery`                          | `Orrery`                   |
| `/about`, `/api`                   | `AboutPage`, `ApiPage`     |
| `/fair-use`                        | `FairUsePage`              |
| `/api-access`                      | `ApiAccessController`      |
| `/privacy`                         | `PrivacyPage`              |
| `/login`, `/register`, `/forgot-password`, `/reset-password` | Auth controllers + Blade forms |
| `/alerts`                          | `VisibilityAlertController@index` |
| `/random`                          | `RandomObjectController`   |
| `/sitemap.xml`, `/robots.txt`      | `SitemapController`, `RobotsController` |

`/fair-use` explains anonymous limits, keyed bulk use, and that verified
search and AI crawlers are welcome. `/api-access` stores a key request.
`PU_SITES_SLACK_WEBHOOK_URL` and the Asana pair
(`PU_ASANA_ACCESS_TOKEN`, `PU_ASANA_PROJECT_ID`) notify the team when set
and do nothing when unset. See [fair use](docs/fair-use.md).

Object permalinks use the backend's stable `id` as the slug (e.g.
`/objects/planet-saturn`). `/planets/{slug}` reuses the object template but
canonicalises to `/objects/{id}` so the two never compete in search.
Object detail pages also mount `SkyObserver` as a nested Livewire component;
it is not a standalone route.

### Adding a new route

1. Add a `route()` in `routes/web.php` pointing at a Livewire component class.
2. Create the component in `app/Livewire/` and its view in `resources/views/livewire/`.
3. In `render()`, call `SolarApiClient`, wrap calls in `try { … } catch (SolarApiException)`
   and pass an `$apiDown` flag to the view (render `<x-api-down>` when true).
4. Set page metadata with `app(\App\Support\Seo::class)->title(…)->description(…)`.

### Warming caches

Do **not** run `php artisan cache:clear` in production. With the Redis cache
store it runs `FLUSHDB` on the whole Redis database the cache uses, not just
Solar's prefixed keys, so on a shared host it wipes every other app that uses
the same database (this is how Wicked Finance lost its Xero tokens on php01).
Solar now has its own Redis databases (`REDIS_DB` / `REDIS_CACHE_DB`), but keep
clears scoped anyway.

To warm the hot API response caches and rebuild the sitemap, run:

```bash
php artisan solar:warm-cache   # warms missing landing-page API caches and rebuilds the sitemap
```

`solar:warm-cache` reuses an existing API entry while its soft TTL is still
valid, so running it does not refresh data that is still inside that window.
Forcing a fresh fetch means forgetting that entry's key first
(`Cache::forget(...)` in `php artisan tinker`), then warming again or letting
the next request fetch it. The command already forgets the sitemap keys
(`sitemap.xml` and `SitemapBuilder::CACHE_KEY`) before it rebuilds the
sitemap. Otherwise, let entries expire on their TTLs.

Cache TTLs are tunable via `SOLAR_CACHE_*` env vars (see `config/services.php`).

## Share images

Share cards are rendered with Imagick (`app/Services/Og/OgImageRenderer.php`)
and cached on `OG_DISK` under a bounded hash of `SITE_NAME`, the site tagline
and `OG_VERSION`. Their public URLs carry the same version in `?v=...`;
configure CDN cache keys to retain that parameter. Name or tagline changes
invalidate cards automatically. Bump `OG_VERSION` after renderer/font changes.

| Card | URL | Cached as |
|------|-----|-----------|
| Site (default for every page) | `/og/site.png` | one file per set of catalogue counts; `max-age` one day |
| Object | `/og/objects/{id}.png` | immutable |
| Object of the day | `/og/today/{YYYY-MM-DD}.png` | immutable |

The site card prints live catalogue counts (objects, moons, exoplanets) and a
solar system with the planets at their mean longitudes on the render date.
`/today` redirects to the dated permalink `/today/{YYYY-MM-DD}`; the pick is
deterministic per UTC day (`App\Support\ObjectOfTheDay`) and matches the
homepage's "Featured today" panel.

The fallback card, served when a live render isn't possible, is committed at
`public/images/og-public-universe.png`. Regenerate it after a brand or design
change (it uses live counts when the API is reachable), then inspect the PNG
before committing:

```bash
php artisan og:generate-default
```

This uses local configuration and bundled fonts. It does not deploy or purge
remote caches. The legacy default image remains available for existing links.

## Tests

```bash
php artisan test             # or: ./vendor/bin/pest
```

Tests use `Http::fake` (helpers in `tests/Pest.php`) and never touch the
network. Coverage focuses on the bits that would silently rot: the API client
(DTO mapping, pagination, caching, 404 → null, unreachable → exception) and a
smoke test of every route, including the backend-down degradation path.

## Conventions

- Conventional Commits; one PR per route or concern.
- `./vendor/bin/pint` to format.

## Contributing

Issues and PRs are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md) for local
setup and the checks CI runs. Wrong *data* belongs in
[`solar-system-db`](https://github.com/Wicked-Sick-Ltd/solar-system-db). For
security problems please follow [SECURITY.md](SECURITY.md) rather than opening
an issue. MIT licensed ([LICENSE](LICENSE)).

<!-- repository-guidance:begin -->
## Contributing and agent guidance

- [Contributor guide](CONTRIBUTING.md): development workflow and validation.
- [Agent instructions](AGENTS.md): shared guidance for Codex and other coding agents.
- [Security policy](SECURITY.md): private vulnerability reporting.

## Repository license

MIT licensed; see [LICENSE](LICENSE). Preserve third-party notices.
<!-- repository-guidance:end -->

## Exoplanets and galaxy explorer

`/exoplanets` searches NASA confirmed planets by name, discovery method and
distance; `/exoplanets/{id}` shows measurements and provenance;
`/systems/{id}` groups a host's planets. `/galaxy` provides a Three.js nearby-system
map and schematic Milky Way overview. Its route-specific bundle is loaded only
on the map page. Keyboard system selection and a linked list remain available
when WebGL is unavailable. The renderer draws on demand, caps pixel ratio and
cleans up resources on navigation.

Requires `solar-system-db` schema v4 and its `/exoplanets`, `/exoplanet-hosts/{id}`
and `/galaxy` endpoints. Deploy the backend and new catalogue first. Missing
list/map support shows an unavailable panel. The frontend fetches its map payload
through `/galaxy/data` and the existing cached API client; browsers never contact
NASA directly. Map distances use parsecs internally and light-years in labels.
Markers represent host systems; their sizes and the galaxy outline are illustrative.

Additional JavaScript checks: `node --test tests/js/*.test.js`.

Offline REST/MCP-function/website contract validation and fixture refresh:
[Catalogue contracts](docs/catalogue-contract.md). Scientific page downloads:
[Exoplanet exports](docs/exoplanet-exports.md).

Deployment-order regressions use fake commands and never deploy:
`python3 -m unittest discover -s tests/deployment -v` (also run in CI).

Handout branding/links are verified offline with
`python3 -B tools/handout/test_generate.py` (also in CI). PDF release checks are
listed in [the handout guide](tools/handout/README.md).

The [measured-system directory](docs/measured-systems.md) provides a searchable,
paginated alternative to the 3D map that works without JavaScript.

## Community releases

[Release workflow](docs/releases.md) covers reviewed community notes, the public
`/whats-new` history, versioning, CI metadata checks and deployment verification.
Start with `php artisan universe:releases:render 1.0.0` to preview the current notes
locally. This does not publish or send an announcement.
