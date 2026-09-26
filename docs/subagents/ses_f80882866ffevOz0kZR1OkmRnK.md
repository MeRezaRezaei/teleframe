# Subagent report `ses_f80882866ffevOz0kZR1OkmRnK`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Map teleclient module couplings (@explore subagent)
- started: 2026-09-08T05:22:35Z
- messages: 53
- tokens in/out/reasoning: 664066/33911/0

---

All seven research sections are now complete. Here is the full research report.

---

# teleclient → teleframe Move Research Report

**Scope:** Complete inventory of `/home/me/Documents/projects/tele/teleclient` (55 `src/` PHP files, 64 test files, config, bin, docs, composer) to support the plan moving its modules into `/home/me/Documents/projects/tele/teleframe` under a new `src/Teleframe/*` layout. All references are concrete `file:line` facts verified against the code. Research only — no files were modified.

---

## Section 1 — Module File Inventory with Couplings

### 1.1 Repository shape (teleclient)

| Path | Count | Notes |
|---|---|---|
| `src/*.php` | 55 | production source (verified all 55 read) |
| `generated/migrations/*.php` | 637 | FULL generated migration set (never hand-edit) |
| `generated/Models/*.php` | 2928 | Eloquent anchor/instance models |
| `generated/Data/Types/*.php` | 2317 | spatie DTOs |
| `generated/Data/Methods/*.php` | 799 | request DTOs |
| `generated/Factories/*.php` | 1684 | factories |
| `generated/schema-manifest.json` | 1 | 395 KB manifest |
| `migrations/*.php` | 112 | curated ship dial (provider-registered) |
| `schema/sources/*.tl` | 3 | `TL_telegram_v227.tl` (273 KB), `TL_mtproto_v1.tl`, `TL_secret.tl` |
| `src-compat/*.php` | 2 | BC `class_alias` shims (TelegramClient rename) |
| `bin/*` | 2 | `regenerate`, `standalone-smoke.php` |
| `config/teleclient.php` | 1 | package config |
| `docs/` | 5 + `superpowers/` | index/quickstart/ingest/bus/backup + plans/specs |
| `tests/*.php` | 64 | incl. `bootstrap.php`, 6 Support, 3 Concerns, 3 TestCases |
| `.github/workflows/run-tests.yml` | 1 | CI (sqlite matrix + PG17 track) |

### 1.2 Module-by-module inventory and couplings

#### Top level (2 files)
- `src/Teleclient.php` — public facade singleton (`ingest` / `ingestResponse` / `user` / `chat` / `channel`); bound as singleton in provider (provider:49).
- `src/TeleclientServiceProvider.php` (192 lines, read full) — single root provider (deliberate, per P2 review note M1 lines 27-39). Couplings listed in Section 4.

#### Ingest (`src/Ingest/`, 6 files)
- `UpdateIngestor.php` (23 KB) — **heaviest internal coupling hub**. Uses Illuminate `DB`/`Schema` facades + `Events` Dispatcher; `migrationPaths()` points at `generated/migrations/2026_08_28_900633_create_tl_route_tables.php` plus off-dial entity anchor migrations (table-driven off the manifest).
- `EntityAggregator.php` — uses generated models (`TlUser`, `TlChat`, `TlChatChannel`, …) + `Naming`.
- `PayloadWalker.php` — static `walk()`, parents-before-children.
- `RouteIdempotency.php` — `ROUTE_NS` uuid5 `'5f4a2f7a-9c1e-4b6d-8a3f-2e7c1d0b4a9e'`; sees `generated/migrations/…/2026_08_28_900633_create_tl_route_tables.php`.
- `IdentityLock.php` — `pg_advisory_xact_lock` (Pg), documented no-op on sqlite/mysql.
- `Events/UpdateStored.php` — plain DTO (`TlInstanceModel $model`, `int $accountId`), no traits/uses.

#### Schema generators (`src/Schema/Generator/`, 18 files) — detailed in Section 2
Key cross-repo dependency: `TeleframeSchemeLoader.php:8-9` imports teleframe's `TLSignatureParser`/`ParsedSignature` (the ONLY schema-path consumer of teleframe).

#### Schema Eloquent (`src/Schema/Eloquent/`, 3 files)
- `TlAnchorModel.php` — UUIDv7 PK (`Symfony\Component\Uid\UuidV7`), `constructor_id` discriminator.
- `TlInstanceModel.php` — extends `TlAnchorModel`, uses `HasTlChildren`.
- `HasTlChildren.php` — `tlChild()` hasMany ordered by `idx`.

#### Bus (`src/Bus/`, 7 files)
- `StreamSchema.php` — canonical codec + consts: `STREAM='tg:stream:updates'`, `GROUP='teleclient'`, `CONSUMER='ingest-1'`, `DL='tg:stream:dead-letter'`, `RELOAD_CHANNEL='tg:bus:reload'`, `ROUTES_KEY='tg:bus:routes'`; `encode()` canonical order `account_id/update/ts`.
- `RedisStreamSink.php:7` — implements teleframe `MeRezaRezaei\Teleframe\Core\Contracts\UpdateSinkInterface`.
- `RouteTable.php` — prefix-only matching over `tg:bus:routes` hash, first-in-order wins, bare `*` catch-all.
- `HotReloadRouter.php` — push `listen()` / poll `refresh()`.
- `IngestConsumer.php` — `BATCH=10`, bounded retries → dead-letter `reason=ingest-failed`.
- `LaravelRedisAdapter.php` — predis vs phpredis normalization; `subscribe()` deliberately unimplemented.
- `RedisConnectionContract.php` — streams/hash/pubsub contract (also implemented by test double `ArrayRedis`).

#### Daemon (`src/Daemon/`, 4 files)
- `Daemon.php` — `TICK_SECONDS=30`, `BACKOFF_LADDER=[2,5,15,60]`, all-fail exit 1.
- `AccountWorker.php` — heavy teleframe coupling: `UpdateSinkInterface`, `DcMigrationException`, `FloodWaitException`, `SessionData`, `TeleframeClient`, `UpdatePollerService`, `UserAccountScope`; per-account loop with `lastSequenceState()` cursor, 3-strike rethrow.
- `AccountPoller.php:7` — `extends MeRezaRezaei\Teleframe\Laravel\Services\UpdatePollerService` (mismatched subclass policy: ACTION_RETHROW).
- `WorkerInterface.php` — `run(?callable $shouldStop)`.

#### Backfill (`src/Backfill/`, 2 files)
- `BackfillWorker.php` — `PAGE_SIZE=100`, `MAX_ATTEMPTS=5`, quota rule `intdiv(intdiv(budget,2),cost)`, flood cap 3600 s.
- `FetchQueue.php` — `MAX_ATTEMPTS=5`, `quotaSlice()`.

#### Backup (`src/Backup/`, 9 files)
- `BackupRunner.php` — `MANIFEST_VERSION=1`, `DEFAULT_CHUNK_SIZE=4MB`, manifest uploaded last.
- `VaultCrypto.php` — Argon2id13 + XChaCha20-Poly1305 secretstream (SODIUM ops/mem MODERATE).
- `TelegramVault.php` (21 KB) — `CHANNEL_PREFIX='teleframe-backup:'` (note: docs/backup.md says `teleproto-backup:` — **docs/code drift, code wins**), `LIST_HARD_CAP=10000`, `PART_SIZE=524288`, `BIG_FILE_THRESHOLD=10485760`; `TelegramVault.php:8` imports `MeRezaRezaei\Teleframe\Core\Services\UserAccountScope`.
- `VaultInterface.php`, `InMemoryVault.php`, `Pruner.php` (`CHUNK_HASH_LENGTH=64`), `Restorer.php` (manifest-first, path-traversal checks), `Verifier.php` (keyless + `verifyWithKey()`), `Chunker.php` (sha256 content addressing).

#### Console (`src/Console/`, 3 files) — see Section 4.

### 1.3 Cross-repo coupling summary (teleclient → teleframe)
| Teleframe class | Consumed by |
|---|---|
| `Core\Contracts\UpdateSinkInterface` | `Bus/RedisStreamSink.php:7` |
| `Laravel\Services\UpdatePollerService` | `Daemon/AccountPoller.php:7` (extends), `Daemon/AccountWorker.php` |
| `Core\Services\UserAccountScope` | `TeleclientServiceProvider.php:23`, `Daemon/AccountWorker.php`, `Backup/TelegramVault.php:8`, `Console/BackfillCommand.php` |
| `Core\MTProto\Client`, `Core\MTProto\SessionData` | `Daemon/AccountWorker.php` |
| `Core\Exceptions\DcMigrationException`, `Rpc\FloodWaitException` | `Daemon/AccountWorker.php`, `AccountPoller.php`, `tests/Support/FakeUserScope.php` |
| `Core\MTProto\TL\TLSignatureParser` + `ParsedSignature` | `Schema/Generator/TeleframeSchemeLoader.php:8-9` |
| `Laravel\Services\TeleframeClient` | `Daemon/AccountWorker.php` |

---

## Section 2 — Schema Generator Layer (deep dive)

Inputs → metamodel → outputs. Layer source = `schema/sources/TL_telegram_v227.tl` (teleproto v229 is the engine's layer; teleclient pins v227 mirror).

### Parser & canonicalization
- `TlParser.php` — clean-room `.tl` tokenizer (zero regex; `sscanf`/`str_*`). Parses `// LAYER N`, `---types---` / `---functions---` fences, arg grammar with flags.
- `TeleframeSchemeLoader.php` — **couples to teleframe** `TLSignatureParser` + `ParsedSignature` (engine-provided signature parsing); generic-filler fallback; id-less lines get TlCanon crc32.
- `TlCanon.php` — 9-step normalized crc32 (matches mobile protocol).
- `TlParseException.php`, `TlRegenerateException.php`.

### Metamodel (`src/Schema/Generator/Model/`)
- `TlScheme.php` — types/methods maps; last-wins constructor replacement; `crcMismatches()`.
- `TlConstructor.php` / `TlMethod.php` — `namespace()`, `shortName()`, `params()` (fillers excluded).
- `TlParam.php` — raw type grammar, conditional `carrier.bit?`, `isFiller` for `__generic__`.
- `TlType.php` — tagged union of constructors.

### Generators & naming
- `Naming.php` — `RESERVED` word list; `fit()` enforces PG 63-byte identifier limit (45 + `_` + 12-hex sha1 tail); `anchorTable()`/`instanceTable()`/`model()`.
- `SchemaRegenerator.php` — `DEFAULT_SHIP_NAMESPACES = ['auth','messages','users','channels','updates','help','contacts']`; `force()`, `shipNamespaces()`, `loadScheme()`, `regenerate()` (with ±30% constructor-count sanity gate).
- `MigrationGenerator.php` — `DATE_TOKEN='2026_08_28'`, `FK_BUCKET_SIZE=512` (PG lock-budget rationale), per-type files + route-tables file + deferred-FK ALTER buckets.
- `ModelGenerator.php` — `NS = MeRezaRezaei\Teleclient\Schema\Generated\Models` (2928 files).
- `DtoGenerator.php` — `TYPES_NS`/`METHODS_NS` under `Generated\Data\*` (spatie/laravel-data; 2317 + 799 files).
- `FactoryGenerator.php` — `NS = …\Generated\Factories` (1684 files).
- `CodeWriter.php` — `BANNER = '// GENERATED — do not edit; run artisan teleclient:regenerate'`; `phpFile()`, `migrationFile()`.
- `Manifest.php` — `build()` + `hash()` = sha256 over a ksort'd JSON payload; feeds `generated/schema-manifest.json`.

### Eloquent bases
`TlAnchorModel` (UUIDv7 PK, `constructor_id`), `TlInstanceModel`, `HasTlChildren` — all under `Schema\Eloquent\`.

### Regenerate command
`src/Schema/RegenerateCommand.php` — signature `teleclient:regenerate` (alias `telegram-client:regenerate`), flags `--force`, `--schemas=`, `--out=`, `--ship`. Driven standalone by `bin/regenerate`.

---

## Section 3 — Config, bin, docs

### `config/teleclient.php` (101 lines, read full)
- `schema_sources` (env `TELECLIENT_SCHEMA_SOURCES` / legacy `TELEGRAM_CLIENT_SCHEMA_SOURCES`) — defaults to committed package mirror `schema/sources/`.
- `ship_namespaces` — `SchemaRegenerator::DEFAULT_SHIP_NAMESPACES`, env override `TELECLIENT_SHIP_NAMESPACES` (+ legacy name).
- `bus.stream/group/reload_channel` — sourced **from `StreamSchema` consts** (config can never drift from wire); `bus.connection='default'`; `bus.redis_client` env `TELECLIENT_REDIS` default `predis`.
- `daemon.accounts` — per-account `{account_id (REQUIRED), session_string (credential), dc?, api_id?, api_hash?}`; live wire gated by teleframe's `TELEPROTO_LIVE` tri-state.
- `backfill.request_budget` (env, default 25), `backfill.flood_cap_seconds=3600`.
- `backup.driver` (`memory` default | `telegram`), `backup.account`, `backup.chunk_size` (4194304), `backup.sets.default.{paths,excludes}`.

### `bin/regenerate`
Boots composer autoloader; anonymous `Illuminate\Container` subclass (adds `runningUnitTests(): false`); Symfony Console `Application('teleclient','1.0.0')`; drives the **same** `RegenerateCommand` as artisan. Flags `--force --schemas= --out= --ship` (mirror of the artisan command).

### `bin/standalone-smoke.php`
Plain-PHP (no Laravel) proof with PRODUCTION deps only — 5 checks: `UpdateStored` loads, `RouteIdempotency` loads, `UpdateIngestor` constructs, `UpdateStored` is plain DTO (no traits), no `boot()` seam on `UpdateIngestor`. Exit 0/1.

### Docs (5 files + superpowers/)
- `index.md` — table of contents linking quickstart/ingest/bus/backup + teleproto docs + CHANGELOG.
- `quickstart.md` — 4 verified recipes (first update→row, hot-reload routing, quota-aware backfill, encrypted backup).
- `ingest.md` — API (`ingest`/`ingestResponse`/`user`), tenancy model (every anchor has `account_id`; no global mode), route dedup, sidecar entities, concurrency.
- `bus.md` — stream const table, entry codec triple `{account_id, update, ts}`, prefix-only RouteTable, reload protocol, poison handling (undecodable → DL first sight; ingest-failure → 3 retries → DL with reason).
- `backup.md` — chunking, Argon2id+secretstream, manifest-first restore, **passphrase-rotation trap warning** (mixed-key sets un-restorable), one channel per set.
- `docs/superpowers/` — `specs/2026-08-28-master-roadmap.md` (P0-P5 phases, cross-phase contracts) + 6 plans (`p1-schema-mirror` … `p4-backup-vault`, `night-program`, `mega-audit`).

**Drift noted:** `docs/backup.md` documents channel title `teleproto-backup:<setId>` but code constant is `TelegramVault::CHANNEL_PREFIX = 'teleframe-backup:'`. Code wins.

---

## Section 4 — Provider + Console

### `src/TeleclientServiceProvider.php` (192 lines, read full)
Single root provider (documented split seams at lines 36-39). **register():**
- Singletons: `SchemaRegenerator`, `UpdateIngestor` (with injected `Events\Dispatcher`), `EntityAggregator`, `Teleclient` (the public face).
- `RedisConnectionContract` bind — wraps `Illuminate\Redis\RedisManager` (bound `redis`) via `LaravelRedisAdapter`, honoring `teleclient.bus.connection`; **throws RuntimeException if no illuminate redis service** (no silent fallback).
- `BackfillCommand::SCOPE_RESOLVER_KEY` bind — callable(int): `UserAccountScope`, resolving through `daemon.accounts` via `AccountWorker::buildLiveScope`.
- `BackfillCommand::INGESTER_KEY` bind — batch writer; wraps each page as `messages.messages` under account tenancy; v1 report-only, never kills the loop.
- `BackupCommand::VAULT_FACTORY_KEY` bind — driver-aware: `memory` (one `InMemoryVault` per setId, process-lifetime) vs `telegram` (reuses SCOPE_RESOLVER seam → `TelegramVault::forScope`).
- `mergeConfigFrom(dirname(__DIR__).'/config/teleclient.php', 'teleclient')`.
- **BC keys** (rename): binds `telegram-client.backfill.scope-resolver` / `.ingester` / `telegram-client.backup.vault-factory` to the new factories (lines 167-169).

**boot():**
- BC config merge: old `telegram-client` array seeds `teleclient` (new wins).
- `loadMigrationsFrom(__DIR__.'/../migrations')` — the 112-file curated dial.
- Console-only: registers `RegenerateCommand`, `IngestCommand`, `BackfillCommand`, `BackupCommand`.

### Console commands (all 3 read)
- `BackfillCommand.php` — signature `teleclient:backfill` (`--account`, `--peer`); seams `SCOPE_RESOLVER_KEY='teleclient.backfill.scope-resolver'`, `INGESTER_KEY='teleclient.backfill.ingester'`; imports `UserAccountScope`.
- `BackupCommand.php` — `teleclient:backup run|restore|verify|status|prune`, `--set`, `--passphrase` (env `TELECLIENT_BACKUP_PASSPHRASE`); `VAULT_FACTORY_KEY='teleclient.backup.vault-factory'`; expects callable(string): VaultInterface.
- `IngestCommand.php` — `teleclient:ingest` (`--once`, `--max=0`), alias `telegram-client:ingest`; `CONSUMER_CLASS = 'MeRezaRezaei\Teleclient\Bus\IngestConsumer'`.

---

## Section 5 — Test Infrastructure

### Framework & bootstrap
- `phpunit.xml.dist` — PHPUnit 10.5 schema; bootstrap `tests/bootstrap.php`; single suite `<directory>tests</directory>`; source include `src/`.
- `tests/bootstrap.php` — 5 lines: `require vendor/autoload.php`.

### Base cases (3-tier inheritance)
- `tests/Schema/TestCase.php` — Orchestra `TestbenchTestCase`; providers: `Spatie\LaravelData\LaravelDataServiceProvider` + `TeleclientServiceProvider`.
- `tests/Ingest/IngestTestCase.php` — extends Schema\TestCase + `RunsMigrations`; sqlite `:memory:`; migrates `UpdateIngestor::migrationPaths()` (dial + entity anchors) in `setUp()`.
- `tests/Pg/PgTestCase.php` — extends Schema\TestCase + `RunsPostgresMigrations`; env gate `TELECLIENT_PG=1` forces ON (else auto-detect reachable PG; otherwise skips); per-class disposable schema via `search_path`.

### Concerns
- `tests/Concerns/RunsPostgresMigrations.php` — real PDO lifecycle (fresh connection, `SET search_path`); env `TELECLIENT_PG_HOST/PORT/DATABASE/USER/PASSWORD`; schema name `tg_night_<sha12>`; **dropSchemaByName** batches FK drops (200/chunk) before tables (256/chunk) to dodge PG lock-budget (same math as FK_BUCKET_SIZE); `migrateFullGeneratedSet()` runs the full 637-migration set; `pgTableCount()`.
- `tests/Ingest/Concerns/RunsMigrations.php` — sqlite `:memory:` connection named `ingest`; `migrateIngestSurface()` runs `UpdateIngestor::migrationPaths()`.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php` — canned P2 wire truth shared by sqlite + PG tracks (channel#1c32b11c, user#31774388, updateNewMessage#1f2b0afd).

### Support doubles (6)
- `ArrayRedis.php` — Laravel-agnostic `RedisConnectionContract` double: XADD/XREADGROUP (models `>` exactly-once + pending re-read)/XACK/HSET/HGETALL/PUBLISH/SUBSCRIBE/DEL/LLEN.
- `FakeUserScope.php` — **extends the real teleframe `UserAccountScope`** (builds an `MTProtoClient` + `SessionData` offline); scripted `updates.getDifference` pages/Throwables; static builders `emptyDifference`, `sliceWithUpdate`, `flood`, `dcMigration`.
- `FakeVaultApi.php` — injectable call map for TelegramVault (findChannel/createChannel/uploadBytes/sendDocument/sendText/findMessagesByName/listHistoryPage/deleteMessages); loose `str_contains` prefix matching.
- `RecordingConnection.php` — driver-stubbed `Illuminate\Database\Connection` recording `[sql, bindings]` (IdentityLock tests).
- `ScriptedFetch.php` — scripted `messages.getHistory` (`(offsetId, limit)` recorded; past-end throws).
- `SleepRecorder.php` — records flood-sleep seconds.

### Test distribution (64 files)
- Backfill 2, Backup 9 (incl. `LiveVaultSmokeTest` — live-gated), Bus 6, Console 3, Daemon 2, Ingest 12 (incl. `TeleclientTest`, `IngestResponseTest`, `InjectableClockTest`, `UpdateIngestorDispatchTest`, `NestedIngestTest`), Pg 3 (`DeferredFkTest`, `FullMirrorPgTest`, `PgTestCase`), Schema 14 (incl. `RegenerationGoldenTest`, `ShipDialGoldenTest`, `PortSmokeTest`, `ScaffoldTest`, `MetamodelFromTeleframeTest`), Standalone 1 (`PlainPhpLoadTest` — mirrors `bin/standalone-smoke.php`).

### CI (`run-tests.yml`)
- Two jobs. **test:** ubuntu-latest, PHP 8.2/8.3/8.4 matrix, no services (sqlite :memory: + fakes only), clones teleframe sibling as `../teleproto` (dev path-repo; **note:** matches composer path repos `../teleframe` — see drift below), extensions incl. sodium/pcntl/posix, `composer validate --strict`, `vendor/bin/phpunit`.
- **pg-tests:** PHP 8.4 + postgres:17 service (`teleproto_night_test` / me / telegram), `TELECLIENT_PG=1` env; runs `vendor/bin/phpunit tests/Pg` only.

---

## Section 6 — composer.json Deltas

### teleclient `composer.json` (90 lines)
- Name `merezarezaei/teleclient`; PHP `>=8.2`; `ext-pdo`, `ext-sodium`.
- **Runtime deps:** `illuminate/{database,support,console,http,redis}` `^10|^11|^12`, `spatie/laravel-data ^4`, `laravel/prompts ^0.3`, `symfony/uid ^6|^7`, `predis/predis ^3.6`, **`merezarezaei/teleframe: "*"`**.
- **Dev deps:** phpstan ^2, spaze/phpstan-disallowed-calls ^4 (the `preg_*` ban), phpunit ^10|^11, `orchestra/testbench ^10.11`.
- **Autoload PSR-4:** `MeRezaRezaei\Teleclient\` → `src`, `MeRezaRezaei\Teleclient\Schema\Generated\` → `generated`, **`MeRezaRezaei\TelegramClient\` → `src-compat`**.
- **autoload-dev:** `MeRezaRezaei\Teleclient\Tests\` → `tests`.
- **extra.laravel.providers:** `[MeRezaRezaei\Teleclient\TeleclientServiceProvider]`.
- **repositories:** path repo `teleframe` → `../teleframe` (symlink) — the dev link (also mirrored in untracked `composer.local.json.example` which describes the "four path packages" family pattern).
- Scripts: `test` (phpunit), `analyse` (phpstan --no-progress).

### teleframe `composer.json`
- Name `merezarezaei/teleframe`; PHP `^8.2`; ext-bcmath/dom/fileinfo/gmp/hash/json/libxml/mbstring/openssl/zlib.
- Deps: `phpseclib/phpseclib ^3`, `vlucas/phpdotenv ^5.6`, illuminate `{contracts,support,console,http,events,filesystem,routing}`, `laravel/prompts`, `symfony/console`.
- **Autoload PSR-4 (4 roots):** `MeRezaRezaei\Teleframe\Core\` → `src/Core/`, `\Bot\` → `src/Bot/`, `\Laravel\` → `src/Laravel/`, `\Schema\` → `src/Schema/`.
- **extra.laravel:** provider `MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider`; aliases `TF`, `Teleframe` facades.
- **extra.telegram-layer: 229** (teleclient mirror is v227).

### Delta highlights for the move
- teleclient already depends on teleframe (no reverse dep) — moving modules *into* teleframe flips the dependency direction and must resolve the resulting imports to same-repo classes.
- The `MeRezaRezaei\Teleframe\*\` autoload roots are the target namespace tree. teleclient's `src-compat`/`TelegramClient` alias namespace is a rename artifact that may be dropped.
- **Naming drift:** composer name = `teleframe`, GitHub remote = `teleframe.git`, but CI clones `MeRezaRezaei/teleproto.git` into `../teleproto` and legacy docs reference `../teleproto/docs`; AGENTS.md calls the engine "teleproto". The move plan must reconcile `teleframe` vs `teleproto` naming.

---

## Section 7 — Namespace Collision Scan

### teleframe tree (85 PHP files, full listing captured)
- `src/Core/` (Contracts 2, Entities 1, Exceptions 12, Methods 8, MTProto 16, Passport 1, Schema 4, Services 1, Support 2, Types 7)
- `src/Bot/` (Methods/Generated 1, Services 2)
- `src/Laravel/` (config 1, Console 5, Events 3, Facades 2, Http 2, Media 1, Providers 1, Services 4)
- `src/Schema/` (SchemaArtifacts 1, config/, schema/, skills/)

### Collision scan results
Filename/class-name scan across teleframe for teleclient's signature names (`*Ingestor*`, `*Naming*`, `*TlParser*`, `*TlScheme*`, `*StreamSchema*`, `*RouteIdempotency*`, `*PayloadWalker*`, `*UpdateIngestor*`, `*Teleclient*`, `*Backfill*`, `*Vault*`, `*Chunker*`, `*Restorer*`, `*Pruner*`, `*Verifier*`, `*Manifest*`, `*Daemon*`, `*Poller*`):
- **Hits: only 2, both non-collisions** — `Laravel/Services/UpdatePollerService.php` (teleclient *depends* on this; `AccountPoller` extends it) and `Schema/schema/schema-manifest.json` (a data file, no class).
- **Zero collisions** with any teleclient module class. All teleclient module names are free in teleframe.

### Namespace-root overlap check
- teleframe already owns `MeRezaRezaei\Teleframe\Schema\` (currently just `SchemaArtifacts` + config/schema/skills dirs). teleclient's schema generator namespace is `MeRezaRezaei\Teleclient\Schema\...` — moving under `Teleframe\Schema\...` would share the root with `SchemaArtifacts`; the plan must merge or sub-namespace (e.g. `Teleframe\Schema\Mirror\`, `Teleframe\Schema\Generated\`).
- teleframe `Core\MTProto\TL\` contains its own inline `Schema/UserScopeSchema.php` — a `Schema` sub-namespace already exists under `Core\MTProto\TL`, so a proposed `Teleframe\Core\MTProto\TL\Schema\*` for teleclient parsers would be adjacent (no class-name clash but namespace coexistence to decide).
- Generated-namespace roots are disjoint today (`Teleclient\Schema\Generated\` vs `Teleframe\*`) — regenerating into a new home requires the `–out`/namespace constants in `ModelGenerator`/`DtoGenerator`/`FactoryGenerator`/`CodeWriter` to be re-targeted.

### Verified teleframe classes consumed by teleclient (all exist, namespaces confirmed)
`UpdateSinkInterface` (Core\Contracts), `UserAccountScope` (Core\Services), `UpdatePollerService` (Laravel\Services), `TLSignatureParser` + `ParsedSignature` (Core\MTProto\TL), `DcMigrationException` (Core\Exceptions), `FloodWaitException` (Core\Exceptions\Rpc), `SessionData` + `Client` (Core\MTProto), `TeleframeClient` (Laravel\Services).

---

## Notable facts for the move plan

1. **Dependency direction flips:** teleclient is today a consumer of teleframe's `Core`, `Laravel`, and `MTProto\TL` surfaces (`UpdateSinkInterface`, `UpdatePollerService`, `UserAccountScope`, `TeleframeClient`, `SessionData`, `TL Signature` classes, both RPC exceptions). After the move these become intra-repo references.
2. **The only schema-path teleframe coupling** is `TeleframeSchemeLoader` → `TLSignatureParser/ParsedSignature`; everything else in the pipeline is self-contained and clean-room (TlParser is the package's own tokenizer).
3. **BC shims** (`src-compat/`, `telegram-client:*` command aliases, old container keys, config seeding) exist purely for the earlier rename — the move should decide whether they follow, get dropped, or get simplified.
4. **Doc drift** to fix in the move: backup channel prefix (`teleframe-backup:` vs `teleproto-backup:`), and CI cloning `../teleproto` vs composer path repo `../teleframe`.
5. **Generated layer is huge and precomputed:** 637 migrations, ~7,700 generated PHP files, 395 KB manifest — all regenerable via `php bin/regenerate [--ship]`; only `migrations/` (112)
 has runtime relevance via `loadMigrationsFrom`.
6. **Testing seam that survives a move:** the suite is designed around sqlite `:memory:` (fast) + fakes + an env-gated PG17 track that proves the full 637-migration DDL — a pattern that ports cleanly into teleframe's test layout.
