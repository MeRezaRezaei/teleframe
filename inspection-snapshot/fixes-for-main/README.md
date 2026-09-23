# FIX-FG — Wave-2 fixes for the main tree (W-07, W-13, W-14, W-15, W-37, W-38, W-39, W-40, W-41)

Agent: fg (fix lane). Output lane for the senior-tester findings that target the
**main tree's** files (`/home/me/Documents/projects/teleframe`), expressed as
git patches because the main tree is read-only for this agent.

Findings source: `docs/test-reports/2026-09-22-senior-inspection.md` (W-handled
rows 07, 13, 14, 15, 37, 38, 39, 40, 41). Other W-rows were assigned to the
other lanes (ff, fc) and are out of scope here.

## How to apply

Every patch's **pre-image is the WIP/snapshot state** (`inspection-snapshot/`
in this worktree), **not** the main tree's `HEAD`:

```bash
cd /home/me/Documents/projects/teleframe
git apply --3way inspection-snapshot/fixes-for-main/fixes-fg-*.patch
```

`--3way` (per-agents convening) lets git fall back to a 3-way merge using the
index blobs recorded in each patch; a plain `git apply` works too. Apply them
in **this order**: 07, 13, 14, 15, 37, 38, 39, 40, 41. W-39 and W-40 both touch
`tgweb-patches/0003-relay-config-channel.patch` (different hunks) and each
applies independently to the snapshot; either order is fine, but applying both
is required for the full fix.

Verified: every patch applies cleanly to the reconstructed snapshot
(`git apply --check`), and applying all nine reproduces the fixed snapshot
byte-for-byte (`diff -r --exclude=.git` clean).

Prerequisites in the main tree (already present — do not re-add):
- `src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php` and
  `tests/Control/AccountLifecycleObserverTest.php` exist (WIP lane);
- `tests/Control/` is registered in `phpunit.xml.dist` (W-07 turns the inline
  `<directory>` into a dedicated suite).

## Patch manifest

### fixes-fg-W07-phpunit-control-suite.patch
`phpunit.xml.dist` — split the WIP's inline `<directory>tests/Control</directory>`
out of the `Teleframe` suite into a dedicated `<testsuite name="Control">`.
Finding: the Control test set (AccountLifecycleObserverTest, etc.) was folded
into the Teleframe suite instead of standing alone like every other named
suite.

### fixes-fg-W13-observer-throwable-catch.patch
`src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php` — the reload
publish catch widened from `RuntimeException` to `\Throwable` and the now-unused
`use RuntimeException;` import dropped.
Before: `catch (RuntimeException)` — only predis's connection exception class
was covered; a phpredis `RedisException` or any other bus failure escapes.
After: `catch (\Throwable)` — the account-write path can never hard-fail on the
best-effort reload signal.

### fixes-fg-W14-scoped-boot-reset.patch
`tests/Control/AccountLifecycleObserverTest.php` — `replayModelBoot()` no longer
wipes the **process-wide** Eloquent boot map.
Before: `$booted->setValue(null, [])` + `Model::setEventDispatcher(...)` —
every other model re-boots later against whichever app is current,
double-registering/orphaning listeners.
After: only `TfAccount`'s boot slot is cleared (`unset($current[TfAccount::class])`)
and the dispatcher is re-armed on `TfAccount` only.

### fixes-fg-W15-redact-redis-dsn.patch
`bin/live-hot-reload-proof.php` — the harness no longer prints the Redis DSN
with its password into a recordable stream. New `redactDsn()` (parse_url-based,
dropping the password; `<unparsable-dsn>` fallback) applied at both `printf`
sites (lines ~85 and ~130). Session-string hygiene.

### fixes-fg-W37-verbatim-fullcopy-and-stub-name.patch
Two hunks, same finding (verbatim metadata + stub naming):
- `docs/verbatim.md` — the 2026-09-22 row count corrected 2 → 3, the header
  clarified that only the **digest** is reproduced inline with the full copy in
  `docs/verbatim/`, and the day's verbatim-entries count now reads 3 (Cycles 4–6).
- `tests/Schema/MySqlDialPortabilityTest.php` — the curated-dial test was named
  `test_curated_dial_has_exactly_24_migrations`, which breaks the instant the
  pinned count legitimately changes; renamed to `test_curated_dial_count_is_pinned`.

### fixes-fg-W38-build-tgweb-robust-inject.patch
`bin/build-tgweb.sh` — the relay-bootstrap injection was "if set, append; if
non-empty, blind sed" and baked values via raw single-quote interpolation.
Before: `RELAY_BOOTSTRAP` accumulated `\n`-joined JS with unescaped `'` around
env values — an endpoint/pkey containing a quote produced broken JS; the sed
silently no-opped if the build layout moved the module `<script>` tag.
After: anchor-grep first with a loud `exit 1` on layout drift; each value
emitted as a JSON-style double-quoted JS string literal via `relay_js_quote()`
(`\` and `"` escaped), so `' " \` or control chars can never break the emitted
`dist/relay-bootstrap.js`; first line writes the file, second appends (no
clobber).

### fixes-fg-W39-0003-lazy-server-keys.patch
`tgweb-patches/0003-relay-config-channel.patch` (RSA.ts hunk) — the lazily
derived relay server key was only materialized inside an overridden `get()`;
any `has()` / `forEach()` / `entries()` / `keys()` / `values()` /
`[Symbol.iterator]()` call saw a stale, relay-key-less map.
After: `RelayAwareServerKeys` overrides **every** access point and funnels them
through a private `ensureRelayKey()`; no access path can miss the relay key
once the bootstrap global is present. (This is a patch-on-a-patch: it rewrites
the WIP `0003` so the underlying `tgweb-patches` series produces the correct
`RSA.ts`.)

### fixes-fg-W40-0003-collect-timing-guard.patch
`tgweb-patches/0003-relay-config-channel.patch` (connector.ts hunk) — the relay
config is read from `globalThis` only when `initApi` runs, so a
`relay-bootstrap.js` that executes *after* init (script-order/extraction
regression) is missed **silently**, leaving the client on stock transport.
After: the `collectRelayConfig()` docblock records the ORDERING REQUIREMENT and
a runtime guard `console.warn`s when `VITE_TELEGRAM_WEB_LIVE_ENDPOINT` is set
but the baked bootstrap global is absent.

### fixes-fg-W41-301-cache-headers.patch
`src/Laravel/Http/Controllers/TelegramWebController.php` — the 301 slashless →
slashed SPA redirect was issued with no `Cache-Control`; 301 is cached
permanently by browsers/proxies, so a future SPA mount-path change would be
held at a stale canonical URL.
After: the redirect response carries
`Cache-Control: no-store, no-cache, must-revalidate`; the HTML shell's own
cache header was normalized to the same ordering.

## FIX-FE — W-12

Agent: fe. The other FE findings (W-09 tenant-scoped ACTIVE relay switch,
W-17 `Message\EntityParser` → `MarkdownEntityParser` rename) touch files that
exist at the main tree's `HEAD` and are fixed **in place** in the inspection
worktree (integrated with the worktree's own diff). W-12 is different: the
`Teleframe::observe()` surface is WIP-only (absent from worktree `HEAD`), so it
is delivered as a patch against the snapshot state (= the main tree today).

### fixes-fe-W12-observe-int-scope.patch
`src/Teleframe/Teleframe.php` — `accountScoped()` normalizes any non-`'*'`
scope to `(int)` before the strict `!==` match against `Update->accountId`.
Before: `observe('7', $h)` registered a scope of the string `'7'`, which never
matched the **int** `$update->accountId` (strict `!==`), so a numeric-string
scope silently observed nothing; `observe(int)` and `observe('*')` were the
only working spellings.
After: `$accountId = $accountId === '*' ? '*' : (int) $accountId;` — `'7'`,
`7` and `'*'` all behave as documented (numeric strings == int scopes under
first-match-wins; `'*'` still matches every account).

`tests/Handler/ObserveApiTest.php` — two new cases: numeric-string scope fires
only for its account (and skips foreign frames), and int vs numeric-string of
the same scope collapse to a single first-match registration. Verified red on
the pre-fix snapshot and green after (9 tests / 16 assertions on the extended
file, via the worktree's harness).

Apply with the same command as the FIX-FG patches (pre-image = snapshot state):

```bash
cd /home/me/Documents/projects/teleframe
git apply --3way inspection-snapshot/fixes-for-main/W12-observe-int-scope.patch
```

## Verification

- All nine patches: `git apply --check` clean on the reconstructed snapshot;
  sequential apply reproduces the fixed snapshot byte-for-byte.
- `php -l` clean on all touched PHP files; `bash -n` clean on
  `bin/build-tgweb.sh`; `relay_js_quote()` exercised with `'`, `"`, `\` values
  (emit valid JS string literals).
- `redactDsn()` exercised with a password-bearing `redis://:p@ss@host:1/w` URI.
- Full engine gates (`composer verify`, PG suite) are NOT runnable here — the
  main tree is read-only and none of these files is phpstan-audited `src/Core`
  or `src/Teleframe/Handler` (zero-regex zones untouched; `bin/` and patch text
  are not in the phpstan `src only` scope).