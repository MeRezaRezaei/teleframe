# Round 2 — Test Coverage + Suite Health

Domain: TEST COVERAGE + SUITE HEALTH (ROUND 2 — fix wave added 6 suites; whole tree checked).
Date: 2026-09-23. HEAD: 5e7e447c. Read-only pass; only this file written.

## Passing checks (one line)

`vendor/bin/phpunit --do-not-cache-result` → **OK (1758 tests, 29493 assertions, 11 skipped)**; the six new W-* suites run green in isolation (**55 tests, 4571 assertions**). pcntl/posix present, so the relay/transport suites actually ran (no pcntl skips observed).

## Findings

### R2-TC-01 — HIGH — MigrationGenerator FK-budget test is permanently dead and references an undefined constant
- Evidence: `tests/Schema/MigrationGeneratorTest.php:61-76`. `generate()` produces only the 11 domain tables + `tf_routes` (`src/Schema/Generator/MigrationGenerator.php:53-75`), FK files can never exist — `stats()` hardcodes `fk_count => 0`:80. `rg -n "FK_BUCKET" src` → **NO MATCH**: `MigrationGenerator::FK_BUCKET_SIZE` (referenced `MigrationGeneratorTest.php:71`) is not defined. The test always hits `markTestSkipped('No FK migration files in mini.tl fixture')` at :67 and **would fatal on the undefined constant if the skip were ever lifted**. This is the one jump in the 11-test skip budget hiding production logic (the PG lock-budget assertion guards a vestigial/non-existent branch).
- Recommendation: delete the test + the fixture-limited skip, or drop a synthetic cross-type-FK scheme into `mini.tl` so the bucketing assertion actually fires. If LinkedIn bucketing is truly gone, remove the constant reference so the skip cannot hide a latent fatal.

### R2-TC-02 — HIGH — AwsSdkS3Gateway (real S3 driver) has zero direct tests
- Evidence: `src/Laravel/Store/AwsSdkS3Gateway.php` (98 lines) — `get()` swallows every `Throwable` → `false` (:38-40), `client()` throws `RuntimeException` on missing SDK (:79-81). No test file references `AwsSdkS3Gateway`/`S3GatewayContract` outside `MinioHotCacheTest`, and that suite uses an in-memory fake (`tests/Laravel/Store/FakeS3Gateway.php`) plus `tests/Laravel/Store/MinioHotCacheTest.php` — the failure-injection seam is in the fake, so the real gateway's mask-error and lazy-SDK branches are never exercised (faking is not a sub for the false on the real class, but the real class is fully untested).
- Recommendation: add a direct `AwsSdkS3GatewayTest` (mock `S3Client` via constructor injection of a stub, or drive `get()` against a bogus endpoint to assert the swallowed-false contract and the missing-SDK throw).

### R2-TC-02 — DISPOSITION: FIXED (2026-09-23)
- New file: `tests/Laravel/Store/AwsSdkS3GatewayTest.php` (**9 tests, 11 assertions**, green in
  isolation and with the rest of the `tests/Laravel/Store` suite — 20 tests, 50 assertions).
  Drives the *real* `AwsSdkS3Gateway` against a **real `Aws\S3\S3Client` bound to the SDK's own
  `Aws\MockHandler`** (offline command queue — zero network, zero live creds), injected through a
  **new `withClient(S3Client)` test seam** on the gateway (`src/Laravel/Store/AwsSdkS3Gateway.php`,
  phpstan level-5 clean, production default unchanged — the lazy client is still newed on first use
  and the class_exists gate still runs for uninjected gateways). The seam is injected *before* the
  lazy-init nil-check, so injected tests exercise the exact read/write code paths.
- Coverage: put+get roundtrip; get miss (no Body) → false; **swallowed-Throwable→false** (queued
  `AwsException`); put and delete success (delete asserts command name `DeleteObject`);
  **put/delete failure propagates** (writes are NOT masked, only reads — documents the contract);
  list() flattens 3 pages incl. an empty-paged page and stops on missing `NextContinuationToken`;
  list() empty bucket → []; withClient returns `$this`.
- Missing-SDK branch (`class_exists` gate → `RuntimeException`): **env-blocked** — aws/aws-sdk-php
  ships as a loaded dev dependency, so the gate can never read false inside the test env.

### R2-TC-03 — MEDIUM — AccountRouteSeeder (daemon auto-registration) untested
- Evidence: `src/Teleframe/Ingest/AccountRouteSeeder.php` (74 lines) — `seed()` writes the `tg_update_routing` catch-all row + refreshes the account cache (:39-60), `forget()` drops the hot cache (:68-72). Zero references in `tests/`. Data + `UpdateRoutingCache` are constructor-injected (`ConnectionInterface`, nullable cache), so it is plain-testable on sqlite.
- Recommendation: direct test for idempotent seed, missing-table → returns 0 silently, cache refresh, and forget cascade.

### R2-TC-04 — MEDIUM — Raw Redis bus contract (6 cases) skipped via local NOAUTH
- Evidence: run shows 6 skips — `LaravelRedisAdapterTest` (predis + phpredis): "no usable redis at 127.0.0.1:6379: NOAUTH Authentication required." A redis server IS bound but the suite never authenticates. Gate is legitimately opt-in, but the Redis stream bus (`tg:stream:updates`) contract is the critical control-plane and is red-on-local per this HEAD.
- Recommendation: configure test redis creds or start an unauthenticated loopback redis for CI/gates; otherwise accept the gate but document that our six bus contract cases only run where credentials exist.

### R2-TC-05 — MEDIUM — StorageMedia untested
- Evidence: `src/Laravel/Media/StorageMedia.php` — `readFromDisk()` chunked streaming with `is_big`/`total_parts` and error paths (missing file → `InvalidArgumentException`, unreadable stream → `RuntimeException`). No test references; Facade-backed so it needs a Laravel disk-test harness (Transport/Minio). 
- Recommendation: test with an in-memory Flysystem disk (missing chunk-boundary at CHUNK_SIZE, big/small flag, error paths).

### R2-TC-06 — MEDIUM — RegenerateCommand wrapper untested
- Evidence: `src/Laravel/Console/RegenerateCommand.php` (75 lines) — the only console command of 17 with zero test references (`for cmd in ...` scan shows all others ≥1). Underlying `SchemaRegenerator` is heavily tested, but option plumbing (`--force`, `--ship`, `--prune`) and the `shipDial()` config fallback (:66-74) are not.
- Recommendation: extend `ConsoleCommandsCoverageTest` (W-19 pattern) with a scratch-dir `--out=` run asserting `--ship` dial fallback + prune warning text.

### R2-TC-07 — LOW — Locator drift: tests/Core/Wire and tests/New do not mirror src
- Evidence: `ls src/Core/Wire src/New` → not present. `tests/Core/Wire/{TLCodec,TLRegistry,TLSignatureParser,EncryptedConnection,StreamSocket,...}Test.php` cover classes now living in `src/Core/MTProto/…`; `tests/New/CrossAccountQueryTest.php` is Ingest/Mirror coverage under a legacy dir (claims `UpdateIngestor` + `TfMessage::acrossAccounts()`). Coverage itself is real and strong (TLRegistry error paths: unknown name/signature throw, missing `=` throw, signatureOf cache — `tests/Core/Wire/TLRegistryTest.php:86-161`; parse() malformed lines — `tests/Core/Wire/TLSignatureParserTest.php:95-110`).
- Recommendation: optional cos-metic rename to `tests/Core/MTProto/TL/*` and fold `tests/New` into `tests/Ingest`. No behavioral gap.

### R2-TC-08 — LOW — Named-gap recheck: all six fix-wave targets now have direct tests (none partial)
- Evidence: AccountWorker → `tests/Daemon/AccountWorkerTest.php` (10 cases: flood-wait interruptible sleep, DC-migration rebuild, rethrow-after-3, streak reset); Daemon → `tests/Daemon/DaemonTest.php` (backoff ladder, account isolation, sigterm); VaultConfig → `StoreVaultDaemonCoverageTest` (config/env/identity chain, 3 cases — not partial); TLSignatureParser → Wire suite + `ParsedSignatureUserScopeTest`; TLRegistry → `TLRegistryTest`; MethodRegistry → `MethodRegistryTest` (loader `load/get/has/apiOf` + unknown-throws); StoreService → `tests/Store/StoreServiceTest.php` (15 cases). Residual names with only-trivial reason (no test references, low value): `TgUser` (26-line abstract trait compose), `StageFlowException` (exception marker thrown by `StageMiddleware.php:193`).

### Six new suites — hollow check (W-19..W-35) — NONE hollow
- Evidence: each asserts on a real production class over its real seams and would fail if that class broke: StoreVaultDaemonCoverageTest binds into `AccountPoller::errorLoopAction` (verified present, `AccountPoller.php:25`), VaultConfig via putenv bounds, TfStore* on a real sqlite schema; IngestQueryCoverageTest drives `MtprotoChunkFetcher` against a `Client` double with prior>live-state precedence; ConsoleCommandsCoverageTest exercises the real `LoginCommand` gate, `PollCommand::displayUpdateSummary`, and `SchemaUpdateCommand --dry-run` byte-untouched contract; MirrorCoreCoverageTest loads `MirrorCatalog` from the committed spec + v227 TL; TelegramMethodTest covers mtproto flag-bit and bot-http required/returns mapping and the unknown-api guard. Minor trivia markers: `MirrorCoreCoverageTest.php:134` `assertTrue(true)` (the check is "does not throw" — acceptable), `ParsedSignatureUserScopeTest.php:44-51` only probes PHP readonly semantics (harmless).

## Disposition — R2-TC-01 (2026-09-23)

**FIXED.** Honest second path taken: the generator does NOT chunk FK migrations — `MigrationGenerator.php` docblock (:16-17) removed FK migrations entirely and `stats()` hardcodes `fk_count => 0` (:80); `FK_BUCKET_SIZE` was never defined in src/. The dead test (`test_fk_files_are_bucketed_within_lock_budget`, `tests/Schema/MigrationGeneratorTest.php:61-76`) was rewritten as `test_fk_migrations_are_not_emitted` asserting real behavior: no `foreign_keys` files, no `ADD CONSTRAINT` in any emitted migration, `stats()['fk_count'] === 0`. Undefined-constant landmine removed. Result: `tests/Schema/MigrationGeneratorTest.php` → **OK (10 tests, 73 assertions, 0 skipped)**; `php -l` clean on both files; phpstan level 5 clean on the src file.
---

## Dispositions — R2-TC-03..TC-07 (2026-09-23, verification pass)

### R2-TC-03 — MEDIUM — ACCEPTED-DEBT (coverage debt)
Reality re-checked: still zero test refs at HEAD. `AccountRouteSeeder` is a
74-line plain-testable seeder (`seed()` catch-all routing row + cache refresh,
`forget()` cache drop); no behavioral gap — the routing row it writes is exercised
end-to-end by the Ingest suites. Direct unit test (idempotent seed, missing-table
→ 0, forget cascade) deferred to a future coverage pass; not ship-blocking.

### R2-TC-04 — MEDIUM — BLOCKED (env-blocked; block reason stands)
Reality re-checked: the six `LaravelRedisAdapterTest` cases still skip on local
NOAUTH. Block reason stands — running them requires test redis credentials or an
unauthenticated loopback redis instance, which is an environment/config change
outside this repo's test code. Opt-in gate is legitimate; unblock by provisioning
CI/test redis creds (report rec #5).

### R2-TC-05 — MEDIUM — ACCEPTED-DEBT (coverage debt)
Reality re-checked: still zero test refs at HEAD. `StorageMedia::readFromDisk`
chunked streaming (`is_big`/`total_parts`) and its two error paths are
straightforward, but need a Laravel disk/Flysystem test harness that does not
exist yet. Error paths are fail-loud (exceptions), so silent regression risk is
low. Direct test deferred to a future coverage pass; not ship-blocking.

### R2-TC-06 — MEDIUM — ACCEPTED-DEBT (coverage debt)
Reality re-checked: still the only 1-of-17 console commands with zero test refs
at HEAD. The heavy lifting (`SchemaRegenerator`) is already well tested; only
option plumbing (`--force/--ship/--prune`) and the `shipDial()` config fallback
are unexercised. Wrapper-level test (W-19 `ConsoleCommandsCoverageTest` pattern)
deferred to a future coverage pass; not ship-blocking.

### R2-TC-07 — LOW — ACCEPTED-DEBT (cosmetic locator drift)
Reality re-checked: `tests/Core/Wire/` and `tests/New/` still exist at HEAD.
Coverage itself is real and strong (verified in the finding); only the directory
names lag the `src/Core/MTProto/…` / Ingest moves. Register itself frames the
rename as optional cosmetic with no behavioral gap. Rename deferred; accepted.
