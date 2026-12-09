# Public Universe progress and continuation

> **Historical.** Log through 4 October 2026. Public Universe 1.0.0 shipped on
> 18 October 2026 (`version.txt` is `1.0.0`; the changelog records #98 and #99).
> This is not a continuation order. The [reboot handoff](../handoffs/2026-10-04-reboot.md)
> is the same checkpoint. Poster originals are still absent
> (`config/educators.php` `'posters' => []`), native university print pagination
> was not verified, and `PLUGIN_CONNECTION_READY` still defaults to false.

Updated: 2026-10-04.

At that date, web #98, backend #47 and plugin #1 were merged. Web #99, later
shipped in 1.0.0, added the plugin guide, university worksheets, school poster
structure and private feedback addressed to hello@publicuniverse.net; its
feature-head CI had passed.

Everything below is a historical chronological record. Earlier “active”,
“pending” and “unmerged” statements describe those checkpoints, not new
instructions to restart completed work.

## Programme checkpoint: performance and equipment-aware observing

Craig accepted the complete seven-workstream proposal after the evening pass,
and requested existing work in PRs before autonomous continuation. At this
checkpoint the persistent programme goal was still in progress; the earlier
two-hour goal was already complete and was not the scope limit for that
request. See the [accepted programme and acceptance
checklist](2026-10-01-observing-programme.md).

Existing work is published for review: [web #65](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/65)
and [database #31](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/31).
Foundation application/assets/Lighthouse/PDF/rehearsal checks pass; CodeQL TLS
finding was fixed. These are PRs, not merged releases. Production boundaries
remain unchanged. The programme plan is [web #66](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/66).

Reviewed implementation checkpoints:

- P3 and request-count portion of P2: [web #67](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/67),
  unique queued/running stale refresh, real multiprocess queue regression;
  independent21tests/81assertions. CI green.
- E1–E3/E5: [web #68](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/68),
  guest equipment/site workspace, strict import/export and explicit activation.
  Independent review fixed export roundtrips and timezone canonicalization.
  Browser telescope/eyepiece/site creation, rounding, activation and reload pass.
  Export browser-event capture timed out; import/export browser acceptance remains.
- N3 first visual-optics slice: [web #70](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/70),
  magnification/exit pupil, field-stop/AFOV estimates, angular-size comparison.
  Independent26JS tests pass; full feature759PHP/109JS tests and static/build checks
  pass. Actual browser50×/4mm/1° example and phone-width layout checked.
- A1: [database #32](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/32),
  UTC normalization/calendar bounds and honest legacy Moon rejection; independent15tests.
- A2–A5, reference-fixture part of A6: [database #33](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/33),
  offline Astropy true lunar/planet positions, local-noon DST nights, refined
  windows, Moon constraints, method/IERS metadata;251tests/offlineverify/wheel/lint
  pass. Independent review fixed MCP coercion, grazing crossings and bounded
  background execution. JPL-kernel provider remains active work.
- N1/N2 first journey: [web #69](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/69),
  strict one-batch consumer, private POST form, windows/Moon/chart/table/model
  disclosures. Full810PHP tests/3037assertions; independently55planner tests/207
  assertions. Browser Moon/Jupiter/Saturn calculation passes. Selected hours,
  equipment/site integration, weather and session export remain.
- C1/C2 and backend portion of C3: [database #34](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/34),
  pinned50bright-star records,23overlapping documented multiple-star records,
 108deep-sky records. Full194tests/source reproduction/offlinebuild/wheel pass;
  parent independently18tests pass before one additional partial-schema test.
  Historical double separations have unknown dates/PA; no current companion
  position is inferred. Data licensing stays distinct from MIT software.

Integration branch `codex/observing-integration` contains reviewed web slices for
combined checks; focused PRs remain separate and unmerged. Scoped integration
66tests/285assertions and Node22build pass. CI now accepts nested codex PR bases.
Screenshots are recorded under `docs/qa/2026-10-01/observing/`; browser emulation
is not physical-touch acceptance. Latest foundation catalogue/settings/galaxy
browser acceptance still needs completing.

Second-wave checkpoints:

- [Web #71](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/71) adds
  sourced starter-catalogue browsing. Full849PHP tests passed; browser acceptance
  remains pending.
- [Web #72](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/72) adds
  camera/sensor geometry and version-two workspace horizon masks, with backward
  import support. Full760PHP/142JS tests and independent review passed. Masks
  are stored; applying them to night calculations is the next backend slice.
- [Database #35](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/35)
  adds a checksum-pinned local DE440s provider in an isolated bounded process,
  kernel/IERS provenance and selected Horizons regressions. All CI is green.
- [Web #73](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/73) adds
  guest observing lists/journals and private JSON/CSV/print output. Full821PHP
  tests/3112assertions and140JS tests pass. Real Chrome creation, persistence,
  downloaded JSON and desktop/mobile layouts pass. Browser import requires
  extension file-URL permission; automated preview/apply/undo tests pass.

`codex/observing-integration` stays at its published checkpoint so dependent PRs
retain reviewable diffs. The next combined branch is
`codex/observing-integration-next`, with853PHP tests/3235assertions and173JS tests
passing. These checkpoints are not releases.

Third-wave checkpoints:

- [Web #74](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/74) provides
  encrypted private account backups with revision conflicts, strict schemas,
  bounded Unicode JSON and deletion tombstones; full893PHP/188JS checks passed.
- [Web #76](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/76) adds
  explicit local/account previews and consent for upload, restore and removal.
  Full896PHP/200JS checks and independent review passed; real Chrome upload,
  restore, logout/Back and mobile layout passed with synthetic account data.
- [Database #36](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/36) and
  [web #75](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/75) retain
  primary-source coordinate frames, epochs and proper motion. Fifty FK5 bright
  stars and107 ICRS deep-sky records are supported; M45 remains unsupported.
- [Database #37](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/37)
  applies selected UTC hours and circular terrain masks. Vectorized crossings
  reduce repeated transformations; actual MCP integer inputs have regressions.
- [Database #38](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/38)
  improves indexed object/exoplanet queries with unchanged response hashes.
  Synthetic52,431-object keyset first-page median fell31.610→0.629ms;228tests
  pass. This is a local warmed-cache benchmark, not production latency.
- [Database #39](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/39)
  calculates mixed solar/star/deep-sky nights with explicit frame/motion limits,
  source hashes, attribution and unknown stellar distance;387tests pass,
  including actual DE440s, and independent scientific review passed.
- [Database #40](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/40)
  provides logical catalogue identities, build provenance and consistent export
  checksums. Old or changed catalogues report unknown;245tests and independent
  review pass. Full-catalogue finalization cost remains unmeasured.

Fourth-wave checkpoints (2 October):

- [Web #77](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/77)
  adds saved-site copy, selected hours, terrain charts and accessible tables.
  Real desktop/mobile calculations and keyboard table scrolling pass. Four real
  HTTP transport tests cover bounded plain/gzip responses and redirect rejection.
- [Web #78](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/78)
  adds explicit, bounded, matching-hour weather lookup with unknown/coverage
  states and cache write fencing. Independent review passed; page integration
  and browser acceptance remain.
- [Web #79](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/79)
  consumes catalogue identity for generation-aware caches and About/download
  provenance. Independent review passed; combined integration remains.
- [Web #80](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/80)
  fixes live-search page titles and obsolete galaxy loading instructions found
  during real desktop browser acceptance. Full956PHP tests and23focusedJS
  tests passed; Chrome confirmed both fixes.
- The current `codex/observing-session-exports` slice adds mixed catalogue target
  planning, strict source/provider metadata and private JSON/CSV/print sessions.
  Real DE440s Chrome calculations, default JSON download and phone layout pass;
  independent review passed. Final1076PHP tests/4014assertions and208JS tests passed, along with
  Pint, PHPStan and the production build. Global catalogue identity is not claimed to describe
  the packaged per-source planning records atomically.

Reviewed equipment comparisons (saved and temporary setups) are ready for the
next combined night-planner slice. Performance route/asset budgets and draft
community release notes are in progress. Remaining acceptance includes combined
weather/equipment/identity journeys, workspace export/import browser coverage,
map frame-time measurements and physical-device/field performance. File import
currently requires the browser extension's file-URL permission; no new access
has been granted. These checkpoints were unmerged development PRs at this
wave. The note then was not to mark the programme complete after this wave.

Fifth-wave integration checkpoints:

- [Web #81](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/81):
  catalogue targets and private session exports; all CI checks pass.
- [Web #82](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/82):
  reviewed community/site release notes and full acceptance matrix. At this
  checkpoint they were still unpublished and `version.txt` was `0.0.0`.
- [Web #83](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/83):
  explained saved/temporary equipment comparison and explicit weather in a new
  tab;1128PHP/224JS passed. Chrome confirms sourced size context,50×/4mm/1°,
  live matching-hour forecast, unknown distant-date weather, responsive optics
  and retained original plan. Later combined browser checks confirm saved
  equipment reload, explicit saved-site copy and downloaded workspace JSON.
- [Web #84](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/84):
  fixed-fixture request/asset budgets, with cold/fresh counts and raw7-pair
  latency/memory samples. Full1168PHP/226JS passed. These are local request-kernel
  measurements with fake backend responses, not public latency or device results.

Published `codex/observing-provenance-integration`f54398d combines guidance,
catalogue generation-aware caches, browsing fixes and release drafts;1158PHP
tests/4518assertions passed. The next scientific followthrough retains an
optional calculation source-code identity, explicitly reports older omissions,
and corrects stale workspace/export wording discovered during browser QA.
Journal corrections/recovery and backend retained replay are independently
reviewed; per-response exoplanet identity and actual map-cadence measurements
are active. File import and physical-device/field performance remain incomplete.


Sixth-wave reviewed checkpoints (2 October):

- [Web #85](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/85),
  `3111845`: journal observation correction and list renaming preserve UUIDs,
  target identity and historical setup. Lossless original-data recovery is
  explicitly unredacted. Independent 39-case store/UI review and real Chrome
  validation/error/undo/reload checks pass; full topic 955 PHP/210 JS passed.
  The journal-editing implementation gap in the earlier audit is closed.
- [Web #86](https://github.com/Wicked-Sick-Ltd/solar-system-web/pull/86),
  `24ec3eb`: optional response-associated exoplanet identity travels with cached
  rows and exports. Known, unknown and legacy unassociated states stay distinct;
  a separate catalogue probe cannot certify a page. Topic 88 targeted tests/547
  assertions passed. Backend [#42](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/42)
  `17583c9` pins metadata, table capability, rows and count to one read transaction;
  independent 13-case WAL/replacement/error suite passed. Actual combined browser
  export acceptance is still pending.
- Scientific followthrough `1b14b81` retains optional algorithm-source identity,
  explains missing older metadata and fixes negative magnitude display and stale
  site/export wording. Independent 201 scoped PHP/638 assertions and 23 optics
  JS checks passed. Backend retained replay compares only compatible recorded
  source/runtime/IERS/kernel identities; it is not replay of a moving live API.

At this audit checkpoint the parent is combining #84/#85/#86. Nine performance
harness runtime-count failures were traced to inherited debug configuration.
PR #84 follow-up `72543c0` pins both PHP environment adapters before application
boot; an independent inherited-debug run passed ten cases/584 assertions without
weakening the runtime assertion. The full combined baseline still needs its final
rerun. Actual map profiling and
current-catalogue browsing are in progress. Append their results with exact
revision/workload rather than retroactively changing earlier evidence.

The [acceptance matrix](2026-10-02-programme-gap-review.md) identifies the remaining
product implementation gap: explained site/time/equipment-guided target selection,
including naked-eye discovery. Existing eyepiece comparison does not itself choose
a target shortlist. Native file import remains blocked by extension permission;
physical touch/lower-power performance, field p75 and several final keyboard and
assistive-technology journeys remain unverified. These limitations do not reopen
already delivered journal correction, weather or page-associated identity work.

Follow-up reported during audit review: the parent combined branch now passes
1,215 PHP tests/5,333 assertions, 234 JS tests, Pint, PHPStan and build after the
pre-bootstrap debug fix. Current About metadata works against backend #42. Chrome
blocked the native exoplanet download with `ERR_BLOCKED_BY_CLIENT`; browser export
acceptance remains incomplete and that restriction was not bypassed. The parent
also recovered the opt-in session artifact (12,831 bytes, location included and
all four terrain points), alongside the 12,253-byte default with coordinates
omitted. Detailed screenshots/revision evidence belong in the parent QA update.


## Combined audit and map checkpoint — 2 October

Web `a3cb133` combines the acceptance audit (#88), independently reviewed map
coalescing (#89) and retained parent browser evidence. Integration draft #90
uses immutable `codex/observing-acceptance-base` (`8a06a4a`) for review. The exact
combined revision passed 1,215 PHP tests / 5,333 assertions with inherited debug
enabled, all 238 JS tests, Pint, PHPStan, production build and diff checks.
Actual catalogue search/detail/site-copy/JPL planning passed. Browser map samples
do not establish a causal speed improvement; the diagnostic limitations and
source/build hashes are retained in the [browser report](../qa/2026-10-02/combined-browser-evidence.md).

Backend bounded candidate discovery is now draft #43 (`a4ef9bb`), with 498 tests
including actual JPL and independent 30-case review. Its frontend consumer and
remaining feasible browser acceptance are in progress; the programme is active.


## Shortlist integration and actual browser checkpoint — 2 October

Frontend #91 (`ed54b0c`) is integrated as `f81d8cc`, with backend #43
(`a4ef9bb`). The combined code passes 1,297 PHP tests / 5,809 assertions,
239 JS tests, Pint, PHPStan, build and diff checks. Native desktop Chrome
acceptance passed actual JPL naked-eye and telescope candidate selection,
selected hours, explicit empty magnitude filtering and target-only handoff;
[details and screenshots](../qa/2026-10-02/shortlist-browser.md).

Workspace/camera/script-blocked evidence from #92 and release packet #93 are
now integrated. Narrow-screen, sync account-transition and remaining feasible
browser checks continue. Existing file-import/download browser restrictions,
physical-device and field-performance limitations remain explicit. No deployment,
version activation, domain change or community publication occurred.


## Final implementation and local acceptance checkpoint — 2 October

Combined runtime `c36de8a` integrates backend #44 (`2dfc478`) with web #96
(`e36224d`) for refined altitude/darkness coverage, plus #94's disposable render
measurement harness and the independent observer error-hint correction. The final
scope review found no additional unbuilt accepted product feature. The programme
remains active because required acceptance has material limits; this is not a
claim of complete delivery, release, field accuracy or deployment.

The exact combined runtime passed **1,327 PHP tests / 5,924 assertions**, with
inherited debug enabled, **247 JavaScript tests**, Pint, PHPStan, production
build and diff checks. Backend #44 passed **505 tests** including actual JPL;
#44, web #94 and web #96 CI are green. Integration CI is checked separately at
its pushed head, never inferred by adding topic counts.

Native Chrome now verifies narrow shortlist calculation/table keyboard access,
settings radio keys, observer error focus, camera and journal corrections,
landscape menu navigation and account-switch/deletion/stale-restore conflicts.
Three actual map runs retain CPU submission, GPU elapsed-query and resource
counter measurements; they do not establish bytes, physical reclamation or a
causal speed gain. Live JPL examples verify no-window explanations and an
interval where both constraints hold. See [current acceptance audit](2026-10-02-programme-gap-review.md)
for the linked screenshots, raw data and limitations.

The final print-preview and JSON download event attempts timed out; they do not
certify new artifacts. Prior browser evidence and current export regression
checks remain scoped separately. File-import/attachment restrictions, physical
touch, assistive technology, lower-power hardware, field p75, full minor-planet
finalization and production provisioning are still unverified or separately
authorized. At this checkpoint the 1.0.0 notes and review packet were
unpublished and `version.txt` was still `0.0.0`. No production, domain or
publication action had occurred.


## Full-catalogue measurement and completion-gate audit — 2 October

The [retained report](https://github.com/Wicked-Sick-Ltd/solar-system-db/blob/89e90de3b37a3bd4e60a985dade0fdef0255d155/docs/performance/full-catalogue-finalization-20261002.md) now measures the published 2 October legacy
catalogue, using three sequential disposable copies and fresh interpreters.
The 3,912,310,784-byte input contains 1,574,019 objects and 14 logical tables;
its compressed download checksum and read-only SQLite integrity check passed.
The harness verified the source hash and filesystem identity before and after.

Finalization elapsed **143.892 / 144.096 / 143.808 seconds**, with whole-child
peak RSS **34,095,104 / 38,092,800 / 37,994,496 bytes**, on an M3 Max with 64 GiB
RAM. All three derived logical IDs and table counts agree. The source remains
unchanged. Timing excludes copying/imports/verification; RSS includes the whole
child. Caches were not flushed and the machine was not isolated. This is neither
public API latency nor ingestion/production throughput. No exoplanet, host or
starter tables exist in this input; earlier mixed-catalogue measurements remain
separate. [Backend PR #45](https://github.com/Wicked-Sick-Ltd/solar-system-db/pull/45)
retains the harness and raw evidence at `89e90de`; independent artifact review
found no material issue. The branch passes 515 tests including actual JPL,
offline verification, Ruff and diff checks; CI is checked on its pushed head.

Independent review of the accepted programme distinguishes genuine remaining
acceptance dependencies (lower-power devices and required native browser checks)
from reported limitations or operations outside scope (eventual field p75,
exact heap/GPU bytes, production provisioning and publication). A second scoped
print attempt reproduced the unobservable native dialog without changing any
permissions. Import and attachment restrictions were not bypassed. No additional
accepted product feature was found missing; this checkpoint is not full programme
completion or a deployment authorization.


## User-assisted browser acceptance and print repair — 2 October

The user completed native browser actions that automation could not observe.
Workspace import/reload/export matches all synthetic fields; journal import and
reload preserve the example observation, and default/full exports match the
expected redacted/full documents exactly. Session JSON preserves JPL/IERS/source
identity and independent constraint explanations while omitting observer inputs.
Exoplanet JSON preserves 11 local rows and their page-associated identity. No
permission or browser security setting changed.

The saved PDF exposed an orphaned weather note. Print-only layout repair
`457ef2b` passes 118 targeted PHP tests /434 assertions, static/build checks and
all pushed CI checks. A subsequent user-saved three-target PDF was visually
inspected on all four pages: explanations remain together, charts are readable,
and the weather note stays with calculation limits. Different inputs and browser
headers mean it is not a like-for-like page-count comparison. See the updated
constraint and workspace browser reports for hashes, fixtures and precise scope.

The user also identified excessive scrolling through complex pages. Focused
section navigation is the next usability change; broader form/disclosure changes
will preserve visible results, errors and relevant scientific/privacy context.


## Section navigation follow-up — 2 October

`6c079c3` adds native On this page links for observatory, journal and planner
sections. Links wrap on narrow layouts, focus their headings, use the existing
sticky-header offset, and disappear in print. Result destinations are conditional;
there is no link to a missing result after validation or provider errors.

Author checks: 97 relevant PHP tests /528 assertions, Pint, PHPStan and production
build. Independent review is clear; five dedicated tests /101 assertions also
pass on the combined root. [Native browser evidence](../qa/2026-10-02/section-navigation.md)
covers journal keyboard focus and the 320px observatory menu/destination. Pushed
integration CI must be checked at its exact new head.

Further usability work should prioritize showing target results before optional
equipment comparison, making create/record actions reachable before long saved
lists, and grouping optional hours/terrain fields with disclosures that reopen
for existing values or errors. Preserve applied-constraint summaries, error
visibility and scientific/privacy context. These are follow-up recommendations,
not claims of delivered changes.
