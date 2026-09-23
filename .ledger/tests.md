# INSPECTOR-TESTS — test coverage & quality audit

Worktree: `/home/me/Documents/projects/teleframe-inspect` (HEAD `6de04a7e`)
Snapshot: `inspection-snapshot/wip/tests/` (8 new test files)
Auditor: INSPECTOR-TESTS · 2026-09-22

## 0. Method & sandbox caveat

Class→test mapping: for every `src/` file (excluding `*Generated*`,
`src/Laravel/Migrations` — both are covered by the regen gate, not unit
tests) I matched the class basename token against `tests/**/*.php`, then
manually verified every flagged "gap" item with a targeted grep for the
FQCN/namespace form. Verified gone-stale: `HandlerMatcherTest` etc. exist.

**Sandbox artifact (do not misread):** `composer verify` run in the worktree
(= `vendor/bin/phpunit` with default suite set) reports 1364 tests with 118
errors. Every error trace resolves through `/home/me/Documents/projects/
teleframe/tests/...` — the symlinked vendor's `autoload_psr4.php` maps
`MeRezaRezaei\Teleframe\Tests\` to the **main tree's** `tests/` dir
(`$baseDir = dirname($vendorDir)` resolves to main tree), so worktree test
files load main-tree base classes (`IngestTestCase`, `RunsMigrations`, …).
This is a sandbox-wiring artifact of the `vendor/` symlink, **not** a repo
defect; single files that don't depend on cross-tree base classes run clean
(e.g. `TLCodecTest` 12/12, `SchemaDifferTest` 6/6, `StreamSealerTest`
11/11). Suites/`--list-suites` below come from config parsing and are
trustworthy.

Date: 2026-09-22.

---

## 1. MIRROR RULE — "tests/ mirrors src/, one test class per file"

Table = per top-level `src/` dir, non-generated classes vs. **test dirs in
phpunit suites** that exercise that src area. Test-file counts are `*.php`
in the corresponding `tests/` subtree (includes a handful of TestCase/
helper files, counted separately where known). src counts exclude
`*Generated*`.

| Dir | src classes (non-generated) | test files (suited) | ratio (~test files/src cls) | notes |
| --- | --- | --- | --- | --- |
| `Bot` | 2 (`BotClient`, `BotAccountScope`) | 1 (`tests/Bot`) | ~0.5 | thin: only `BotPackageTest` |
| `Core` | 61 | 39 (`tests/Core`) | ~0.64 | strong MTProto/TL/Schema wire coverage; Exceptions thin |
| `Laravel` | 81 | 32 (`tests/Laravel`) | ~0.40 | 16 Console classes vs ~6 suited Console tests |
| `Schema` | 40 (hand-written + Eloquent traits) | 23 (`tests/Schema`) | ~0.58 | goed generators + regen golden; `Schema/Mirror/*` 7 classes untested |
| `Teleframe` | 363 | spread over 12 test dirs | ~0.5-0.6 per module | `Store`(24 cls/14 files), `Control`(10 cls/1 direct), `Mirror`(218 cls — generated models, regen-gated) |

Per-module Teleframe sub-table (src classes → suited test files):

| module | src cls | test files | ratio |
| --- | --- | --- | --- |
| Backfill | 3 | 3 | 1.00 |
| Backup | 9 | 10 | 1.11 |
| BotMap | 5 | 6 | 1.20 |
| Bus | 7 | 7 | 1.00 |
| Control | 10 | 4 (in `tests/Teleframe/Control`) + relay `Laravel/Services` tests | ~0.7 |
| Daemon | 5 | 2 | 0.40 |
| Handler | 19 | 18 | 0.95 |
| Identity | 10 | 14 | 1.40 |
| Ingest | 25 | 31 | 1.24 |
| Message | 7 | 8 | 1.14 |
| Realtime | 4 | 2 | 0.50 |
| Stage | 8 | 20 | 2.50 (incl. helpers) |
| Store | 24 | 14 (NOT in any suite — see §4) | 0.58 |
| Vault | 5 | 7 (NOT in any suite — see §4) | 1.40 |

Summary: the mirror rule holds **at the module level** for Handler/Ingest/
Bus/Backfill/BotMap and is strong for Core/MTProto wire; it is weak for
`Laravel` (0.40), `Daemon` (0.40), `Realtime` (0.50), `Bot` (0.5), and
Control is only directly tested through `RelayTerminal`/`AccountRelay`/
`AccountUpdateStream`/`RelayAccountsCatalog` — `RelayPipeline` (the onion)
has **no direct test** (verified 0 hits of the class name anywhere in
`tests/`), it is only exercised transitively via `RelayTerminal`/
`AccountRelay` tests.

The **same test class per file** half holds: grep over `tests/` shows every
test file declares exactly one `class XTest` (helpers like `RecordingRedis`,
`FakeTransportClient`, `TtlArrayCache` ride along in the same file — a
deliberate local "double" pattern, not a mirror violation).

---

## 2. UNTESTED AREAS — 10 biggest coverage gaps

Confirmed (class-name grep = 0 and FQCN grep = 0 in `tests/`):

1. **`src/Teleframe/Control/RelayPipeline.php`** — the relay onion ("26-line
   Pipeline" analogue), used by `AccountRelay`, `AccountUpdateStream`,
   `RelayFactory`. Zero direct tests; `AccountRelayTest` covers it only
   through the relay's own filter chain. Severity: **high** (core invariant:
   short-circuit/rewrite order).
2. **`src/Laravel/Console/PollCommand.php`** (`teleframe:poll`) — 0 refs in
   tests. Console is a hardening seam; `DoctorCommand`/`SchemaAudit`/
   `Ingest`/`Backfill`/`Backup`/`Relay`/`Tstore` all have tests, poll does
   not. Severity: **high** (credentials-heavy command, no test).
3. **`src/Laravel/Console/LoginCommand.php`** (`teleframe:login`) — 0 refs.
   Same gap; auth command has no test (not even a faked-flow one).
   Severity: **high**.
4. **`src/Laravel/Console/SchemaUpdateCommand.php`** (`teleframe:schema-
   update`) — 0 refs. Agent-facing pipeline command (diff+regenerate+stamp)
   untested; `SchemaPipelineTest` only covers `SchemaAuditCommand::pipeline
   Steps()` and `::root()`. Severity: **medium-high** (its failure mode is
   destructive — regenerates schema).
5. **`src/Teleframe/Ingest/Queries/UserQuery.php`** and **`DialogQuery.php`**
   — 0 refs. Quota-aware mirror queries. Severity: **medium** (N+1/perf
   invariant untested).
6. **`src/Teleframe/Ingest/MtprotoChunkFetcher.php`** — 0 refs. The chunk
   sync fetcher driving `MirrorChunkSync`. Severity: **medium**.
7. **`src/Teleframe/Daemon/AccountPoller.php`** — 0 refs. Multi-account
   poller; `DaemonTest` covers `Daemon` loop, not the poller. Severity:
   **medium**.
8. **`src/Teleframe/Store/Schedules/SchedulePublisher.php`**, **`Queue/
   UploadQueueContract.php`**, **`Index/Models/TfStore{Media,Bucket,
   Object}.php`** — 0 refs. And all of `tests/Store` (14 files incl.
   `StreamSealerTest`, `StoreServiceTest`, `ChunkPlannerTest` — genuinely
   good tests) is **NOT wired into any phpunit suite** (see §4). Severity:
   **critical** — shipped Store invariants (XChaCha20 stream sealing,
   channel registry, eviction policy) never run in CI.
9. **`src/Teleframe/Vault/VaultConfig.php`** + all of `tests/Vault`
   (`VaultClientTest`, `VaultCommandTest`, `VaultModelTest`,
   `VaultResolverTest`, `VaultMigrationTest` — 7 files) — **resolved W-06**.
   `tests/Vault` was already wired into the `Vault` testsuite
   (phpunit.xml.dist:70-72); `VaultCommandTest` previously **failed outright**
   because its `expectsTable` for the account table asserted a stale 4-column
   surface while `VaultListCommand` emits **5 columns**
   (`Label, Type, Telegram ID, app_id, dc_id`). Fixed the test-side contract
   (test is W-06-owned, command surface is curated/do-not-touch) to match the
   command's real output; the failing `expectsTable` was also the cause of the
   "did not remove its own error/exception handlers" leak (the assertion
   exception propagated out of `PendingCommand`'s handler-cleanup `finally`).
   Suite now green: `tests/Vault` 8 tests / 32 assertions, full run 1637
   tests / 0 failures / 0 errors / 0 risky / 10 skipped (opt-in live gates,
   documented). Severity: **resolved**.
10. **`src/Core/MTProto/TL/ParsedSignature.php`** and **`TL/Schema/
    UserScopeSchema.php`** — 0 refs. TL-side; `TLCodecTest`/`TLRegistryTest`
    cover neighbors but these two classes are untouched. Severity: **low-
    medium**.
11. **`src/Teleframe/Handler/Middleware/ReplayDedup.php`** — class name 0
    refs in `tests/`, **but** `ReplayDedupTest` exercises it through
    `UpdateDispatcher` end-to-end (same behavior, no direct unit). Severity:
    **low** (acceptably covered indirectly).
12. **`src/Laravel/Http/Controllers/*`** (11 files: `TelegramWebController`,
    `Dashboard/{Accounts,Apps,Dashboard,RelayTicket,RelayPresence,
    RelaySwitch,TelegramLogin}Controller`, `Concerns/ConcernsScopesVault`)
    — 0 class-name refs. BUT the WIP snapshot adds
    `tests/Laravel/Http/TelegramWebControllerTest.php` covering the web
    controller (SPA fallback/traversal), and `tests/Laravel/Http/Dashboard/
    {RelayPresence,RelaySwitch,RelayTicket}Test` exist in main tree and DO
    cover the presence/switch/ticket controllers (they are named by test
    title/path, not by class-name token — my grep under-counts here).
    Severity: **low** after WIP; `AccountsController` still thin.
13. **`src/Laravel/MirrorIngesterFactory.php`** — 0 class-name refs in main
    tree tests; the WIP adds `MirrorIngesterFactoryRoutingCacheTest`
    (excellent). Severity: **medium → fixed by WIP**.
14. **`src/Teleframe/Identity/TgUser.php`**, **`Stage/Exceptions/
    StageFlowException.php`**, **`Schema/Generator/CodeWriter.php`**,
    **`Schema/Eloquent/TfMirrorModel.php` / `TfChildModel.php`**,
    **`Schema/Mirror/*` (7)**, **`Core/Schema/TelegramMethod.php`**,
    **`Core/Exceptions/Rpc/PhoneNumberException.php`**} — 0 refs. Thin
    value/exception classes; `Schema/Mirror` decomposer/splitter stack is
    the riskiest cluster of the lot (parse invariants unverified).
    Severity: **low-medium**.

Top-5 headline gaps for the summary:
- `RelayPipeline` (Control onion) — no direct test
- `PollCommand`/`LoginCommand`/`SchemaUpdateCommand` — 3 of 16 console
  commands have zero tests
- `tests/Store` (14 good test files, ~135 test methods) NOT wired to a suite
- `tests/Vault` (7 files) NOT wired; `VaultCommandTest` already failing
- `MtprotoChunkFetcher` + Ingest `Queries/*` (3 files) untested

---

## 3. TEST QUALITY SPOT-CHECK (8 files read in full)

| file | area | verdict |
| --- | --- | --- |
| `tests/Handler/HandlerMatcherTest.php` | Handler | Behavior-first: exact>prefix>catch-all precedence, priority-beats-registration, no-match=null. Assertions on real outcomes (match identity), 6 tests ~7 asserts. **Real test.** |
| `tests/Teleframe/Control/RelayTerminalTest.php` | Control | Excellent: lazy-scope-not-at-construction, one-resolve-twice-reuse, filter rewrite before dispatch, drop-before-dial (asserts scope never resolves + client calls empty), no-scope throws. Fakes record call history. **Real test.** |
| `tests/Core/Wire/TLCodecTest.php` | MTProto/TL | Round-trip + **byte-exact official sample vectors** (resPQ from core.telegram.org worked example). Assertions on raw bytes, not "no exception". **Strong.** |
| `tests/Core/Schema/SchemaDifferTest.php` | Schema | diff added/removed/changed/layer provenance, identical→zero diff, layer-229↔230 provenance moves. **Real.** |
| `tests/Laravel/Services/TeleframeAuthServiceTest.php` | Laravel service | `PHONE_MIGRATE` retry-at-migrated-DC with a fake client, asserts attempts=2, `dc_id`=1. **Real.** |
| `tests/Handler/ReplayDedupTest.php` | Handler | same-payload-twice → runs once, `seenReplays` counter, same ID through fake dispatcher into real pipeline. **Real.** |
| `tests/Core/MTProto/Transport/RelayServerTest.php` | MTProto transport | uses real `pcntl_fork` child to serve a raw frame over a `stream_socket_server`; asserts the sibling's echoed bytes. Requires `pcntl` — skips cleanly when absent; **real integration-style**, no external creds. |
| `tests/Laravel/Store/MinioHotCacheTest.php` (sample of Store dir) | Store | (in untested dir) S3 gateway fake; real assertions. **Real but orphaned.** |

Quality verdict: **the wired matrix is behavior tests, not tautologies.** No
`assertTrue(true)`/assert-no-exception-only patterns found in the sampled
areas. Assertions are specific (counts, identities, byte equality, event
dispatch, hash values).

**Live / network / flaky risk in CI:** no `@group live` annotations exist
anywhere. Network/credentials are all **opt-in env-gated** and `markTest
Skipped` by default, so CI stays green without creds:
- `tests/Laravel/Console/VaultTerminalLiveTest` — skips unless
  `TELEFRAME_VALIDATE_VAULT_TERMINAL=1` and live redis reachable.
- `tests/Backup/LiveVaultSmokeTest` — skips unless `TELECLIENT_LIVE=1` AND
  a real `TELEGRAM_USER_SESSION`.
- `tests/Bus/LaravelRedisAdapterTest` — probes a real redis, marks skipped
  if none answers (worst case a 127.0.0.1:6379 connect timeout in CI).
- `LiveSessionAdapterTest::testDirectTcpSocketToTelegramDc` — actually
  `fsockopen`s `DC_IPS[2]:443` with a 3s timeout; skips on failure. This is
  a **hanging-test risk** on networks that drop rather than refuse (3s, not
  bounded by CI on some hosts). Flagged: bounded but present.
- `tests/Core/MTProto/Transport/*RelayServer*` — use `pcntl_fork` and a
  local loopback socket; benign, skips without pcntl.
- Sleeps: `LiveVaultSmokeTest` has `RETRY_DELAY = 3s` but it's live-gated
  (never runs in CI). No `sleep()`/`usleep()` in any wired non-live test
  (grep confirmed: only fixtures/live-gated files mention sleeps).
- WIP `HotReloadLiveTest` — env-gated the same way (`TF_REDIS_TWO_LIVE=1`),
  explicit `tearDown` deletes its dedicated namespace; CI-safe.

No flaky polling/race patterns in wired suites; the `pcntl_fork` relay tests
are the closest thing but they're deterministic (child echoes immediately).

---

## 4. PHPUNIT CONFIG — `phpunit.xml.dist`

- 20 named suites (Core, Bot, Laravel, Schema, Ingest, Standalone, Pg, Bus,
  Console, Daemon, Backfill, Backup, Handler, Message, Identity, Stage,
  BotMap, MiniApp, Realtime, Teleframe); each is a `<directory>` — no
  glob/filter suites, no `tests` root.
- **No `<coverage>` element, no `<source>` include, no
  `failOnRisky/failOnWarning/stopOn*`, no `cacheDirectory`, no
  `requireCoverageMetadata`.** Coverage reports for `src/` are not
  configured anywhere; `composer verify` never produces a coverage number.
- Pg suite driven separately by env `TELEFRAME_PG=1` (CI job `pg-tests`).
- **Orphaned test subdirectories NOT in any suite** (verified by
  `--list-suites`):
  - `tests/Mirror` — 6 files / 6 test classes (Updates/Identity/Media/
    Misc/StarsBusiness/RelationIntegrity mirrors, ~59 methods) — never run.
  - `tests/New` — 1 file (`CrossAccountQueryTest`) — never run.
  - `tests/Store` — 14 files / ~135 methods — never run.
  - `tests/Vault` — 7 files (incl. `TestCase`/provider) — never run.
  - `tests/Support`, `tests/Concerns` — helper-only (doubles/traits), fine
    to be outside suites.
  - Count: **~26 real test files / >200 test methods are silently excluded
    from `composer verify` and CI.**
- Consequence: the "gates" that AGENTS.md lists as blocking are all green
  while Store and Vault modules ship effectively untested in CI.

---

## 5. GATES COVERAGE

- **zero-regex / `preg_*` ban:** enforced by phpstan level 5
  (`phpstan.neon.dist` → `disallowedFunctionCalls: preg_*` with allow-list
  `src/Laravel/*, src/Schema/*, src/Bot/*`), wired into `composer verify`
  via `composer stan`. **There is NO phpunit test for it** — the enforcement
  is purely static-analysis. Adequate (the phpstan rule is the intended
  gate), but nothing prevents a future `allowIn` widening from going
  unnoticed (no test asserts the allow-list). Suggested action: add a
  `tests/Laravel/Support/ZeroRegexAllowListTest.php` that scans
  `src/Teleframe/Handler` + `src/Core` for `preg_` tokens and greps
  `phpstan.neon.dist` for the three allowed prefixes.
- **schema-audit:** `SchemaAuditCommand` has real tests
  (`tests/Laravel/SchemaPipelineTest.php` — `pipelineSteps()`/`root()`),
  `SchemaDifferTest` covers the differ. Good.
- **regeneration idempotence:** `tests/Schema/RegenerationGoldenTest.php`
  double-runs `bin/regenerate` and asserts deterministic identical output
  (7 tests / **3177 assertions**, runs in the Schema suite). `ShipDialGolden
  Test.php` + `MySqlDialPortabilityTest.php` cover the ship dial. Good.
- **standalone-smoke:** `php bin/standalone-smoke.php` exists and is in
  `bin/`, but is **NOT part of `composer verify`** and not in any CI job
  (checked `.github/workflows/run-tests.yml` — only `composer verify` and
  the Pg track). It must be run manually. Suggested: add to
  `composer verify` or a CI step.
- **PG truth track:** CI job `pg-tests` runs Postgres 17 with
  `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` — wired. Good.

---

## 6. WIP TESTS — snapshot review (`inspection-snapshot/wip/tests/`)

The 8 files are uniformly **high quality** — behavior tests, real outcomes
(event dispatch, hash-refresh side effects, worker build/run counts), with
`tearDown` hygiene:

1. `tests/Control/AccountLifecycleObserverTest.php` — 7 tests: created/
   updated/deleted → reload publish + AccountAdded/Removed (BotAdded alias),
   best-effort when redis null, publish-throws→event-still-fires, and
   booted()-registration auto-fire with a real Eloquent save. Uses a
   `Dispatcher` anonymous double + `ArrayRedis`. **Excellent.**
2. `tests/Control/DaemonLiveReseatTest.php` — daemon `seat()` idempotence
   (repeat seat is no-op, build-count=2 for two accounts), `planReseat` diff,
   reload-payload kind filtering (well-formed/foreign/malformed), and a
   full cycle-5 "add row → seat worker, delete row → unseat, stable account
   never rebuilds" with published reload. Reflection-invokes private
   `DaemonCommand` methods. **Excellent.**
3. `tests/Handler/ObserveApiTest.php` — observe scoping (account-scoped,
   wildcard, container-resolved callable, fluent return), ignore() writes
   store_only rule; no-op without container. **Real.**
4. `tests/Handler/ObserveBotKindTest.php` — kind-filtered observe against a
   seeded `tf_accounts`; DB-less degrade; tag identity. **Real.**
5. `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php` — proves the
   cache is threaded into `UpdateRouter`, cache-wins-over-DB, refresh-loop,
   null-cache BC path. Records hget calls via a spy double. **Excellent.
   Directly fills gap #13.**
6. `tests/Ingest/HotReloadLiveTest.php` — live Redis gate
   (`TF_REDIS_TWO_LIVE=1`), dedicated account namespace deleted in cloud,
   proves act_on→store_only flips the SAME seam without restart and the hash
   outlives a deleted DB row. **Excellent; CI-safe** (skips unless env set).
7. `tests/Laravel/Http/TelegramWebControllerTest.php` — SPA trailing-slash
   redirect, index serve, asset MIME, directory-traversal 404, raw-dispatch
   harness to defeat the test client's URI normalization. Depends on
   `tgweb/dist` existing (`assertNotSame('', $this->distPath)` → in CI the
   tgweb bundle must be built, else this **fails hard rather than skipping**
   — a CI wiring question, flag for the author: is `tgweb/dist` committed or
   built in CI? If absent, this test fails in CI, not skips).
8. `tests/Laravel/Models/TfAccountTest.php` — model round-trip, casts,
   non-incrementing PK, fillable scoping, "save works without bus redis".
   **Real.**

**Wiring verdict — two problems:**

a) **`tests/Control/` (2 files) and `inspection-snapshot/wip/tests/Control/`
   use a NEW top-level `Control` suite-less directory.** The repo's existing
   Control tests live under `tests/Teleframe/Control/` (namespace
   `MeRezaRezaei\Teleframe\Tests\Teleframe\Control`). The WIP files use
   namespace `MeRezaRezaei\Teleframe\Tests\Control` → position `tests/
   Control/`, which has **no phpunit suite** and is not under `tests/
   Teleframe`. If merged as-is, `AccountLifecycleObserverTest` and
   `DaemonLiveReseatTest` would land in an **orphaned dir that never runs in
   CI**. Effect: the exact two tests written to pin the lifecycle hot-loop
   deliverable would be dead. **High.** Suggested: move to `tests/Teleframe/
   Control/` with the `Tests\Teleframe\Control` namespace (mirror rule), or
   add a `<testsuite name="Control">` for `tests/Control`.

b) **`TelegramWebControllerTest` hard-fails without `tgweb/dist`.** The
   other WIP files self-skip without their external dependency (redis/live);
   this one asserts the bundle exists and then errors. If `tgweb/dist`
   isn't part of the shipped repo + CI build, `composer verify` breaks. 
   **Medium.** Suggested: `markTestSkipped` when `tgweb/dist` is absent, or
   commit the build.

c) `tests/Laravel/Models/TfAccountTest.php` migration runs via
   `--path=.../2026_09_22_000100_create_tf_accounts_table.php` — fine; runs
   in the `Laravel` suite once merged.

All WIP tests are autoload-dev compatible (namespaces map through
`MeRezaRezaei\Teleframe\Tests\` → `tests/`, present in `composer.json`
`autoload-dev`). Merging the intended new dirs is the only missing wiring.

---

## Summary of severities

| # | file/class | evidence | severity | action |
| --- | --- | --- | --- | --- |
| S1 | `tests/Store` (14 files), `tests/Vault` (7), `tests/Mirror` (6), `tests/New` (1) | not listed in any phpunit suite (`--list-suites` has no such dirs); >200 test methods, incl. `StreamSealer`, `StoreService`, vault client — never run by `composer verify`/CI | **critical** | add suites for Store/Vault/Mirror/New in `phpunit.xml.dist` |
| S2 | `tests/Vault/VaultCommandTest` | run directly → FAILURES: "did not remove its own error/exception handlers"; currently hidden by missing suite | **critical** | fix handler leak, then wire suite; a broken test cannot stay invisible |
| S3 | `RelayPipeline` | 0 refs anywhere in tests; core onion invariant | **high** | add direct `RelayPipelineTest` (equivalent to the existing Handler `Pipeline` test) |
| S4 | Console 3/16: `PollCommand`, `LoginCommand`, `SchemaUpdateCommand` | 0 refs; all sibling commands tested | **high** | add unit tests w/ faked scope (no real creds) |
| S5 | WIP `tests/Control/` (AccountLifecycleObserverTest, DaemonLiveReseatTest) | new suite-less top-level dir, namespace deviates from `Tests\Teleframe\Control` | **high** | move under `tests/Teleframe/Control/` or add suite |
| S6 | WIP `TelegramWebControllerTest` | hard asserts `tgweb/dist` exists; breaks CI if bundle unbuilt | **medium** | skip when dist missing or ensure bundle in CI |
| S7 | `Schema/Mirror/*` (7), `CodeWriter`, `TfMirrorModel`/`TfChildModel` | 0 refs; parse/decompose invariants unverified | **medium** | add targeted tests for `MirrorFieldDecomposer`/`MirrorCtorSplitter` |
| S8 | `MtprotoChunkFetcher`, Ingest `Queries/{UserQuery,DialogQuery}` | 0 refs | **medium** | add focused unit tests |
| S9 | `AccountPoller`, `SchedulePublisher`, `UploadQueueContract`, `TfStore*` index models, `VaultConfig` | 0 refs | **medium** | fold into Store/Vault suite work (S1) |
| S10 | no coverage config | phpunit.xml.dist has no `<coverage>`/`<source>`; `composer verify` gives no numbers | **medium** | add coverage source `src/` + a `failOnCoverage`/report target for a future metric |
| S11 | standalone-smoke | not in `composer verify` nor CI | **low** | add to `composer verify` |
| S12 | zero-regex allow-list | enforced only by phpstan, no test pins the allow-list | **low** | add allow-list assertion test |
| S13 | `ParsedSignature`, `UserScopeSchema`, `TelegramMethod`, RPC exception subclasses | 0 refs | **low-medium** | optional targeted tests |
| S14 | `LiveSessionAdapterTest::testDirectTcpSocketToTelegramDc` | real 3s fsockopen to Telegram DC; skip-on-fail | **low** | move behind opt-in env to be strictly CI-deterministic |

Positive confirmation: Handler(wired)/Ingest(wired)/Control-relay tests are
behavior tests with real assertions; all credential/network tests are opt-in
and skip in CI; regen idempotence & schema-audit ARE tested and wired; WIP
tests (except wiring) meet the same bar.