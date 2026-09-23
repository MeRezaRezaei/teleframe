# INSPECTOR-WIP — WIP deep review (company-account hot-reload lane, Cycle 4/5)

Inspector: INSPECTOR-WIP (opencode)
Date: 2026-09-22
Target: WIP snapshot `inspection-snapshot/` — `tracked-diff.patch` (2368 lines, 21 files) + `wip/` (untracked) — diff of the other agent's working tree vs HEAD `6de04a7e`.
Method: full patch read (all 2368 lines); every untracked file read; cross-verification of every referenced symbol against the clean main tree; `git apply --check` on a scratch worktree (`/tmp/teleframe-wip-check`); exception-hierarchy audit via `vendor/`; gitignore/regen-pipeline audit.

## Verdict

Plausible, well-tested hot-reload lane. **1 HIGH (regenerate --ship silently deletes the new migration), 1 HIGH (new untracked-state-dependent test breaks `composer verify` in clean CI), 4 MEDIUM**, several LOW. Patch itself applies cleanly to HEAD; every claimed symbol exists; zero-regex and session-hygiene hold (with one password-echo note). Claims `gates green 1367` / `smoke 0` in `docs/verbatim-report.md` are evidence-only (main tree is read-only here) but consistent with code+tests I can statically verify.

---

## HIGH-1. `teleframe:regenerate --ship` permanently deletes the hand-authored `tf_accounts` migration

`SchemaRegenerator::shipMigrations()` (`src/Schema/Generator/SchemaRegenerator.php:150-181`) does `removeTree($dir)` — wipes `src/Laravel/Migrations/` — then repopulates it from the TL-generated migration set plus exactly the 4 filenames in `APP_OWNED_MIGRATIONS` (user_bindings, telegram_apps, telegram_accounts, add_user_id_to_telegram_accounts). The WIP adds a **hand-authored** migration `2026_09_22_000100_create_tf_accounts_table.php` into that curated dir (untracked `wip/src/Laravel/Migrations/…`) and bumps `MySqlDialPortabilityTest` to `CURATED_DIAL_COUNT = 24`, but **never adds the filename to `APP_OWNED_MIGRATIONS` and touches nothing in `src/Schema/`** (verified: the 21-file patch contains no `Schema/Generator` hunk).

Consequence: the first routine `php artisan teleframe:regenerate --ship` / `php bin/regenerate --ship` purges the file, the pinned count test reverts to 23 and fails, and every shipped app silently loses the account registry. The ship-purge contract is explicit in the code ("the ship purge must never delete them"). Fix: register the file in `APP_OWNED_MIGRATIONS` (or generate it through the TL pipeline so it is part of the emitted `$migFiles`).

## HIGH-2. `TelegramWebControllerTest` fails in clean CI (depends on gitignored `tgweb/dist`)

`/tgweb/` is gitignored (`.gitignore:23`), `git ls-files tgweb/dist` = 0 tracked files. New `tests/Laravel/Http/TelegramWebControllerTest.php` (runs in the Laravel suite of `phpunit.xml.dist`, so inside `composer verify`) asserts in `setUp()` that `realpath(…/tgweb/dist)` is non-empty. A fresh CI checkout has no dist (README and `docs/evidence` both state the tgweb build is an opt-in LIVE gate "NOT performed in CI or by default"). Local machine passes only because dist exists here from a prior credential-gated build. Fix: gate the test (skip when dist absent, like `HotReloadLiveTest`'s `TF_REDIS_TWO_LIVE=1`), or build dist in CI (contradicts the no-live-gate contract).

## MEDIUM-1. `Teleframe::observe(int|string $accountId)` — numeric-string scope silently never fires

`src/Teleframe/Teleframe.php` `accountScoped()`: `if ($accountId !== '*' && $update->accountId !== $accountId) return null;`. `Update->accountId` is declared `readonly int` (`src/Teleframe/Handler/Update.php:22`), so any caller passing the numeric string form (`observe('7', …)` — but that signature explicitly allows `'7'`; plausible from env/CLI/JSON sources) is compared `7 !== '7'` → observer never fires, no error, no log (NullLogger default). The `int|string` type advertises string scopes beyond `'*'`; only `'*'` works today. Fix: collapse non-`'*'` to `(int)`, or strict-document "string scope only legal as `'*'`" and add a test pinning the numeric-string path.

## MEDIUM-2. `AccountLifecycleObserver::publish()` best-effort catch too narrow — real bus failures become hard account-write failures

`AccountLifecycleObserver.php:95` catches only `RuntimeException`, but the class doc + `TfAccount` doc promise the publish "is skipped, never fatal". Real drivers throw non-Runtime exceptions:
- predis (the `bus.redis_client` default): `Predis\Connection\ConnectionException extends CommunicationException extends PredisException extends \Exception` (verified in `vendor/predis/predis/src/`).
- phpredis: `RedisException extends \Exception`.
Both propagate past the catch, so `created()/updated()/deleted()` throw and the account INSERT/UPDATE hard-fails — exactly what the contract says can never happen. The unit test (`test_publish_skips_when_redis_publish_throws_runtime_exception`) encodes the same too-narrow catch, so the suite is green while the real fault escapes. Fix: `catch (\Throwable)` (mirrors `busRedis()` and `armReloadWatch`).

## MEDIUM-3. `replayModelBoot()` in `AccountLifecycleObserverTest` mutates process-wide Eloquent statics

`tests/Control/AccountLifecycleObserverTest.php:412-420` resets `Model::$booted` to `[]` and repoints `Model::$eventDispatcher` at the current test app's dispatcher. Eloquent statics live for the whole PHPUnit process; Testbench does not tear them down. Downstream tests that first touch `TfAccount`/`UpdateRoutingRule`/other models re-boot them against the *previous* test app's dispatcher, un-registering or double-registering observers. The test that assumes this is `test_booted_registration_auto_fires_observer_on_eloquent_save`. Fix: scope the reset to `TfAccount` only (and/or `Model::unsetEventDispatcher()` + `unsetBootedModels()`), or isolate the single-save case in its own process.

## MEDIUM-4. `bin/live-hot-reload-proof.php` echoes the Redis password

Line 85 `printf("== … account %d, redis %s\n", $accountId, $dsn)` and the pass label `'live Redis reachable at '.$dsn` print the full DSN, including a `redis://:PASSWORD@…` auth. The captured evidence doc redacts (`redis://:…@127.0.0.1:6379`) — the code does not; running the harness with a password logs it to the terminal. Fix: strip the `pass` component for display (session-string hygiene — printing credentials into a recordable stream is against the repo's own rule).

## LOW

- **LOW-1 docs drift**: `docs/verbatim.md` "Latest verbatim — full copy" (2026-09-20, 37 entries) was replaced by the 2-entry 2026-09-22 copy. The per-day file `docs/verbatim/2026-09-20-…md` still exists (no data loss), but the index's "full copy" promise is now false. `MySqlDialPortabilityTest` docblock says "as of 601169cb" while its own class intro cites `24d7c60f`; and the new test name `test_curated_dial_has_exactly_24_migrations` repeats the count in a stub-name style — cosmetic.
- **LOW-2 tgweb 0003 / build script robustness**: `bin/build-tgweb.sh` injects `dist/relay-bootstrap.js` via `sed` matching the exact literal `<script type="module" crossorigin`. A future tgweb build that reorders/changes that tag → silent no-op → relay endpoint silently unset → client talks to stock Telegram (no error). The baked JS is single-quoted with no escaping (an endpoint containing `'` or a newline breaks the emitted file — operator-controlled, low risk, but unescaped).
- **LOW-3 0003 `RelayAwareServerKeys`**: `override get()` sets the relay key lazily on every call — idempotent and correct, but `has()`/iteration still miss the lazily-added key; safe only because GramJS looks keys up strictly via `get(fingerprint)` at auth time.
- **LOW-4 0003 collect timing**: `collectRelayConfig()` reads `globalThis` at `initApiOnMasterTab/initApi`. If `relay-bootstrap.js` (a `<script src>` in `<head>`) has not executed when `initApi` runs, the runtime global is missed and only the `import.meta.env.VITE_*`/`TELEGRAM_WEB_LIVE_ENDPOINT` fallback applies. Ordering is not enforced by code. Mitigated in practice (bootstrap precedes module script).
- **LOW-5 `TelegramWebController` 301**: 301 redirects are permanently cached by browsers/proxies; if the SPA mount path changes later, cached clients keep the old slashless URL. Acceptable today; note it.
- **LOW-6 `Daemon::allFailed([])`**: a rotation where the loop unseats every account yields an empty set; `allFailed([])` semantics are unspecified (daemon may exit(1) on a rotation with zero seats). Not exercised by any test; worth one assertion.
- **LOW-7 0003 RSA.ts**: the relay key is injected into the *served* `dist/*.js` as a public `fingerprint:n:e` and a `ws://127.0.0.1:8767` URL — public material, fine; documented as such.

## Verified sound (spot-checks)

- Patch applies cleanly: `git apply --check --verbose` exit 0 on a scratch worktree at HEAD (all 21 files).
- `Handler::id()` 16-char hash dedup + `hashable()` tag sentinel (`"\0label="`) — tag genuinely changes identity; docblock consistent.
- `HandlerRegistry::instance()` singleton + container delegation + late `on()`/`onMessage()` hot-reads — meets the verbatim "handler is a singleton" constraint; `reset()` is test-only and no consumer caches a stale `all()` beyond `count()`.
- `Daemon` mutable seat set (`seat`/`unseat`/`seatedIds`, re-seat no-op) + `DaemonCommand` planReseat diff, `noteReloadPayload` JSON-strict, kind `'accounts'` only, unmigrated-registry → config-seed fallback — all consistent with what `DaemonLiveReseatTest` exercises; the flagship add→tick→remove→unseat choreography is deterministic under the fixed rotation ordering.
- Zero-regex: no `preg_*`/`sscanf` in any new `src/` file (whole WIP `src/` + `AccountLifecycle/` + `TfAccount.php` + `Teleframe.php` additions).
- `MirrorIngesterFactory::build(?Dispatcher, ?CacheInterface, ?UpdateRoutingCache)` + provider threading of `UpdateRoutingCache` into the built router — verified against clean main tree; cache-wins-over-DB regression test is meaningful (flips DB under the running seam).
- Migration is MySQL-portable (unsignedBigInteger PK, `unique` composite, tinyindex) and the 23→24 count is arithmetically consistent (23 tracked + 1 new).
- `tg:bus:reload` / `tg:routing:rules` keys and `WORKER_FACTORY_KEY` (`teleclient.daemon.worker-factory`) stay fixed (hard rules).