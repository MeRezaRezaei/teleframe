READ-ONLY STATIC AUDIT of a PHP repo at /home/me/Documents/projects/teleframe. You must NOT write, edit, or create any file. Do NOT run `git add/commit/push/checkout/stash`. Do NOT execute artisan/bin commands, servers, or docker. Do NOT run the full suite or `composer verify`. If and only if you need to confirm one finding you may run AT MOST ONE focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Every bash command must have a real timeout: `timeout -k 5 30 <cmd>`. Never ask a question — decide and report.

GOAL: find every "TIME BOMB" in `tests/` — test fixtures or assertions that pin ABSOLUTE dates/times, or that compute a delta against the wall clock, such that the test PASSES TODAY but will FAIL, or silently start asserting something different, on a FUTURE DATE.

ONE REAL CASE IS ALREADY KNOWN in `tests/Backup/ManifestHistoryTest.php` (it hardcodes '2026-09-26T00:00:00+00:00' / '2026-09-27T00:00:00+00:00' inside seeded manifests). Investigate WHETHER that one is actually time-decaying or merely a static fixture, and report the verdict.

THE CLASS OF PROBLEM TO SWEEP FOR (this is the important part):
1. `new DateTimeImmutable('2026-...')` / `Carbon::parse('2026-...')` / `Carbon::create(2026, ...)` / `now()->subDays(N)` fed into a MAX-AGE / STALENESS / EXPIRY / TTL / `max_age_hours` / `retention` comparison against a fixture that is in the past or the future relative to the assertion. A staleness window compared against a fixed date decays and eventually inverts.
2. Assertions of the form `assertTrue($x->isPast())` or `assertFalse(...)` or `->isFuture()` where `$x` is a hardcoded timestamp — a hardcoded FUTURE date makes `assertFalse(isFuture())` pass today and fail when the date arrives.
3. Fixtures built from `Carbon::now()` / `time()` / `date('Y-m-d')` that are then compared against a HARDCODED expected value — those are self-decaying, not the same as (1),(2).
4. Hardcoded YEAR/date strings inside a string-match assertion (e.g. asserting output contains '2026-09-27') where the code under test emits the CURRENT date — passes today, fails tomorrow.
5. `assertSame($now->addDays(7)->timestamp, ...)` style where a fake/frozen clock is not installed.
6. Cron/schedule-next-run assertions that assume "now" falls on a given weekday/date.
7. Anything that will only be reached when a certificate, token, or lease expires — `notAfter`, `expires_at` in a fixture compared to `now()`.

METHOD — keep it a narrow sweep, do NOT do a broad dump of every date in tests/:
- First find the SHAPE: `timeout -k 5 30 grep -rnE "max_age|stale|isPast|isFuture|expires|expiry|ttl|retention|notAfter|now\(\)->(add|sub)" tests/ | head -120`
- Then for each hit that pairs a hardcoded date with a NOW-relative comparison, read the surrounding ~40 lines to decide: DOES IT DECAY?
- Also grep for hardcoded dates in assertions specifically: `timeout -k 5 30 grep -rnE "assert[A-Za-z]*\(.*20[0-9]{2}-[0-9]{2}-[0-9]{2}" tests/ | head -60`
- Distinguish clearly between (i) TRUE TIME BOMB — decays/fails on a future date, and (ii) BENIGN — a static fixture with no wall-clock comparison. Only (i) is a defect; report (ii) as a one-line count so the reader knows you checked.

DELIVERABLE (terse, no praise, no narrative):
A table of the TRUE time bombs: `test file:line` | `what decays` | `the date it becomes wrong` | `verdict (one line)`. Give the estimated decay date for each where you can compute it. Then one line stating how many candidate hits you checked and how many were benign.

Do not write any report file. Return the table as your final message text.

I'll start the sweep.

Most of the first grep is noise. Let me target actual hardcoded date literals.

Now the core shapes: `isPast`/`isFuture` and date-fixture fields.

The known case looks like a static fixture. Let me confirm no wall-clock comparison touches it, and check remaining shapes.

Key lead: `hoursAgo()` (self-decaying) coexists with hardcoded dates. Let me read the deciding region and the implementation.

The known case appears already repaired. Now checking the remaining true-bomb shapes: staleness bounds, certs, cron weekdays, ticket expiry.

Now the two most likely true bombs: `BackupStalenessTest` and the cert mint.

BackupStalenessTest is self-decaying. Checking the last shapes: auth_date freshness, ticket TTL, and remaining hardcoded-timestamp fixtures.

Final targeted check: any hardcoded timestamp compared against a live clock.

## TRUE time bombs

| test file:line | what decays | date it becomes wrong | verdict |
|---|---|---|---|
| — | — | — | **None found.** |

The table is empty: no test in `tests/` currently pairs a hardcoded absolute date with a wall-clock comparison.

## Verdict on the known case

`tests/Backup/ManifestHistoryTest.php` — **already repaired; the hardcoded dates are a benign static fixture.**

Evidence:
- Lines 196–263 (`'2026-09-26T00:00:00+00:00'` / `'2026-09-27T00:00:00+00:00'`) are used only in tests that assert **generation ordering, unreadable-post reporting, and restorability**. `InMemoryVault::listManifests()` sorts by `generation` (src/Teleframe/Backup/InMemoryVault.php:202) and passes `created` through as an opaque string (:250). No `now()` / `time()` in the path → cannot decay.
- The file **does** have a real `hoursAgo()` helper (line 122) for every fixture that *does* reach the clock: the staleness-sensitive path and both `status --list` CLI tests. The docblock at lines 108–121 documents this exact bomb and says it was fixed — the "newest generation aged past `max_age_hours` two days later, `status` exited 1, two CLI tests went red in CI" incident. The repair is present.
- The one residual hardcoded-date risk is real but **inverted and harmless**: a 2026-09-27 fixture is now in the *past*, so if a future `status` call ever consumed those fixtures it would report STALE sooner, not later. The file's clock-touching tests use `hoursAgo()`, so this is unreachable.

## Other class-of-problem checks (all clear)

- **BackupStalenessTest.php** — the `max_age_hours` bound suite. Uses `manifestAged(int)` (line 178, `gmdate('c', time() - age*3600)`). Self-decaying, correct. The `age_hours:40, max_age_hours:24` assertions are consistent forever.
- **`isPast()` / `isFuture()`** — zero occurrences in `tests/`. The class-2 shape does not exist here.
- **MiniApp freshness gates** (`TgWebAppGuardTest.php:131-132`, `MiniAppGuardIntegrationTest.php:77`) — `auth_date` is `time() - 30` / `time() - 3600`, self-decaying.
- **Ticket TTL** (`RelayTicketReadOnlyGrantTest.php:105`, `RelayTicketApiTest.php:147`) — TTL expiry is simulated by dropping the cache entry, not by waiting.
- **Cert fixtures** (`StreamSocketPeerNameTest.php:539`) — minted at runtime with `-days 2` via the `openssl` CLI, never committed. A 2-day window is shorter than any test run; not a time bomb, and a cert minted mid-run cannot expire during it.
- **No frozen-clock installs anywhere** — `setTestNow`/`Carbon::setTestNow` have zero hits, so there is no class-5 (`addDays(7)->timestamp`) risk; every `now()` fixture is consumed symmetrically.
- **No hardcoded year ≥2027** in `tests/` or `src/` — nothing in the future waiting to arrive.
- **Cron/weekday** — no next-run or weekday assumption exists in the suite.
- **Dumper naming** (`PostgresDumperTest.php:91`, `MysqlDumperTest.php:99`) — `gmdate()` is applied to the same `result->startedAt` the code under test used, so the two sides cannot disagree across a midnight rollover.
- **Numeric timestamp fixtures** (`date => 1724852400` across Ingest/Mirror/Pg suites) — round-tripped as opaque values through DB and Redis, never compared to `now()`. Class-3 benign.

Checked 26 candidate hits (8 hardcoded-date fixture sites, 6 clock-comparison sites, 4 cert/TTL sites, 8 numeric-timestamp fixture groups); **0 true time bombs, 26 benign.** No test file was modified.
