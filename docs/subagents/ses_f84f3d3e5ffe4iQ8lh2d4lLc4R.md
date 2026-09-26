# Subagent report `ses_f84f3d3e5ffe4iQ8lh2d4lLc4R`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Map teleclient Laravel coupling + modules (@explore subagent)
- started: 2026-09-07T08:46:30Z
- messages: 56
- tokens in/out/reasoning: 118698/28525/0

---

All research complete. Here is the structured report.

---

# Teleclient Laravel-Coupling & Module Dependency Report

Repo: `/home/me/Documents/projects/tele/teleclient` (read-only audit). Line numbers verified against current working tree.

**Classification key**
- **HARD** — requires a booted Laravel app (laravel/framework-only helpers, Foundation classes, facade with live app container, artisan)
- **MEDIUM** — standalone illuminate/* component, usable via Capsule/manual container wiring without a Laravel app
- **SOFT** — trivially replaceable / pure PHP

**Verified critical fact:** the *production* dependency closure of `composer.json` (`packages` in composer.lock, walked transitively) contains only: `illuminate/{collections, console, contracts, database, events, filesystem, http, redis, routing, support}` + `spatie/{laravel-data, laravel-package-tools, php-structure-discoverer}`. It does **not** contain `laravel/framework`, `illuminate/foundation`, or `illuminate/queue`. Those exist in this checkout only via dev-dep `orchestra/testbench` → `laravel/framework v12.69.1` (which `replace`s all illuminate/* packages — hence no `vendor/illuminate/` directory exists here).

---

## 1. Per-module coupling inventory

### src/Teleclient.php (root public face)
Purpose: thin container-resolvable wrapper — `ingest` / `ingestResponse` / `user` over the Ingest module.

| Coupling | Class | Evidence |
|---|---|---|
| Constructor DI of package classes only; zero illuminate imports | SOFT | `src/Teleclient.php:7-10` (only `MeRezaRezaei\Teleclient\*` imports), `:23-27` |
| Returns Eloquent models (`TlInstanceModel`, `TlUser`) to callers | MEDIUM | `:36`, `:50`, `:60` |

**Verdict: STANDALONE-VIABLE as a class** — but its constructor dependencies are not (see Ingest).

### src/TeleclientServiceProvider.php (root)
Purpose: single root Laravel service provider — the whole Laravel integration surface (detailed in §4). Extends `Illuminate\Support\ServiceProvider` (`:9,40`). **HARD by definition.**

### src/Backfill (2 files)
Purpose: quota-sliced `messages.getHistory` fetch loop + in-memory peer queue, transport injected via callables.

| Coupling | Class | Evidence |
|---|---|---|
| `BackfillWorker` imports teleframe `FloodWaitException` (exception type only) | SOFT | `src/Backfill/BackfillWorker.php:8,84,92` |
| `FetchQueue` — pure PHP arrays | SOFT | `src/Backfill/FetchQueue.php:17` (no imports beyond none) |

**Verdict: FULLY STANDALONE** (given teleframe's exception class loads — it does, teleframe requires only illuminate/*).

### src/Backup (9 files)
Purpose: encrypted content-addressed backup vault over Telegram channels (chunker, Argon2id+XChaCha20 crypto, runner, restorer, verifier, pruner, two vault impls).

| Coupling | Class | Evidence |
|---|---|---|
| `VaultCrypto` — ext-sodium only | SOFT | `src/Backup/VaultCrypto.php:49-56, 75-84` |
| `Chunker`, `Restorer`, `Verifier`, `Pruner`, `InMemoryVault`, `VaultInterface` — pure PHP | SOFT | imports scan: only `InvalidArgumentException`/`RuntimeException` (e.g. `Chunker.php:7`, `Restorer.php:7`, `Verifier.php:7-8`) |
| `TelegramVault` depends on teleframe **Core** `UserAccountScope` (not the Laravel layer) | SOFT/MEDIUM | `src/Backup/TelegramVault.php:8,71-74,106-159` |
| `TelegramVault` hand-rolls MTProto upload/download part loops via `$scope->call()` | SOFT | `:353-381` (uploadBytes), `:515-550` (downloadDocument) |

**Verdict: FULLY STANDALONE** — the purest module; the only I/O is teleframe Core + filesystem.

### src/Bus (7 files)
Purpose: Redis Streams bus — canonical entry codec, stream sink, route table, hot-reload router, consumer, plus an illuminate/redis adapter behind a contract.

| Coupling | Class | Evidence |
|---|---|---|
| `StreamSchema` — pure codec/constants | SOFT | `src/Bus/StreamSchema.php:18` (no imports) |
| `RedisConnectionContract` — hand-written minimal interface (the seam; ArrayRedis test double binds it) | SOFT | `src/Bus/RedisConnectionContract.php:14` |
| `RouteTable`, `HotReloadRouter` — depend only on the contract | SOFT | `RouteTable.php:20-22`, `HotReloadRouter.php:33-40` |
| `RedisStreamSink` implements teleframe `UpdateSinkInterface` | SOFT | `src/Bus/RedisStreamSink.php:7,20` |
| `IngestConsumer` depends on `Teleclient` (root) + `TlInstanceModel` | inherits Ingest's coupling | `src/Bus/IngestConsumer.php:10-11,140` |
| `LaravelRedisAdapter` — `Illuminate\Redis\Connections\{Connection, PredisConnection}` | MEDIUM | `src/Bus/LaravelRedisAdapter.php:7-8,33`; driver normalization `:39-131`; `subscribe()` deliberately throws `:105-113` |

**Verdict: STANDALONE-VIABLE** if `RedisConnectionContract` gets a non-illuminate adapter (predis direct would satisfy the signatures) — the module was explicitly designed for this (`RedisConnectionContract.php:8-13` docblock). Provider binding fails loudly without illuminate redis (`TeleclientServiceProvider.php:60-67`).

### src/Console (3 files)
Purpose: artisan shells — `teleclient:ingest` (bus drain loop), `teleclient:backfill`, `teleclient:backup`.

| Coupling | Class | Evidence |
|---|---|---|
| All three extend `Illuminate\Console\Command` | MEDIUM (HARD as written: `$signature` parsing, `getLaravel()->make()`) | `IngestCommand.php:7,17`; `BackfillCommand.php:7,32`; `BackupCommand.php:7,32` |
| Container resolution: `getLaravel()->make(...)` | MEDIUM | `IngestCommand.php:35` (consumer), `BackfillCommand.php:176,190` (scope/ingester seams), `BackupCommand.php:228` (vault factory) |
| Config repo reads via container | MEDIUM | `BackfillCommand.php:201`, `BackupCommand.php:64,93` |
| `getenv()` passphrase fallback | SOFT | `BackupCommand.php:135,247` |
| pcntl signal handling (guarded, no Laravel) | SOFT | `IngestCommand.php:75-89` |
| Container seam keys defined as class consts (provider wires defaults) | SOFT (strings) | `BackfillCommand.php:35,38`; `BackupCommand.php:35`; `IngestCommand.php:20` (Bus consumer referenced as string literal, no import) |

**Verdict: NOT standalone** as-is — thin shells; all logic lives behind container seams. `bin/regenerate` (`:23-50`) proves the pattern of driving these commands with a plain `Illuminate\Container\Container` + Symfony console is feasible.

### src/Daemon (4 files)
Purpose: sync round-robin multi-account supervisor + per-account poll worker over teleframe's poller.

| Coupling | Class | Evidence |
|---|---|---|
| `Daemon` — pure PHP (injectable clock/sleep; pcntl guarded `:219-233`) | SOFT | `src/Daemon/Daemon.php:33,60-69` |
| `WorkerInterface` — pure | SOFT | `src/Daemon/WorkerInterface.php:13` |
| `AccountWorker` imports teleframe **Laravel** layer: `TeleframeClient`, `UpdatePollerService` | MEDIUM/HARD | `src/Daemon/AccountWorker.php:13-14`; live scope build `:249-254` |
| `AccountWorker::buildLiveScope` uses `getenv('TELEGRAM_API_ID'/'TELEGRAM_API_HASH')` | SOFT | `:246-247` |
| `AccountPoller extends UpdatePollerService` (teleframe Laravel namespace) | **HARD at runtime** — gap/resync paths call `TelegramGapDetected::dispatch()` → `event()` helper → `app('events')` (laravel-framework helper; fatal "undefined function event()" in plain PHP) | `src/Daemon/AccountPoller.php:7,23`; teleframe `UpdatePollerService.php:337,351,361,488`; `Dispatchable::dispatch` → `event()` (vendor `Illuminate/Foundation/Events/Dispatchable.php:13-16`) |
| Tests explicitly acknowledge this: `Facade::setFacadeApplication(null)` because "teleframe's gap/resync dispatch would ... throw BindingResolutionException mid-poll" | evidence | `tests/Daemon/AccountWorkerTest.php:24-29` |
| `stopAware()` anonymous `UserAccountScope` subclass (Core) | SOFT | `AccountWorker.php:154-179` |

**Verdict: Daemon/WorkerInterface standalone; AccountWorker/AccountPoller are the daemon's hidden Laravel landmine** — teleframe's poller dispatches Laravel events on every gap slice/hole/tooLong and resync.

### src/Ingest (6 files) — the heaviest coupling
Purpose: raw TL arrays → anchor/instance/child Postgres truth; tenant-scoped; route idempotency; entity aggregation.

| Coupling | Class | Evidence |
|---|---|---|
| `Artisan::call('migrate', ...)` in `UpdateIngestor::boot()` | **HARD** (facade; needs console kernel/migrator wiring) | `src/Ingest/UpdateIngestor.php:7,110-114` |
| `event(new UpdateStored(...))` after commit | **HARD** — `event()` defined only in `Illuminate\Foundation\helpers.php` (vendor `helpers.php:494-506` → `app('events')`) | `src/Ingest/UpdateIngestor.php:223` |
| `now()` helper (Carbon via foundation helper) | **HARD** (same file `helpers.php:621-625`) | `src/Ingest/UpdateIngestor.php:385`; `src/Ingest/RouteIdempotency.php:128-129` |
| `UpdateStored` event: `use Illuminate\Foundation\Events\Dispatchable; use Illuminate\Queue\SerializesModels;` | **HARD** — *neither package exists in the prod dependency closure* (verified via composer.lock walk); class unresolvable outside a Laravel host app | `src/Ingest/Events/UpdateStored.php:7-8,17-18` |
| `DB` facade: transaction/table/insert | MEDIUM (facade needs container with `db` + `Facade::setFacadeApplication`) | `UpdateIngestor.php:8,194,264,453`; `RouteIdempotency.php:8,103,125,143` |
| `Schema` facade: hasTable/hasColumn | MEDIUM | `UpdateIngestor.php:9,164,248,450` |
| `IdentityLock` — `Illuminate\Database\Connection` type + raw `pg_advisory_xact_lock` SQL | MEDIUM (Capsule provides) | `src/Ingest/IdentityLock.php:7,44-52` |
| Eloquent model writes (`forceFill/save/query`) via generated models | MEDIUM | `UpdateIngestor.php:367-392,534-563`; `EntityAggregator.php:95-103,136` |
| `QueryException` catch | SOFT | `RouteIdempotency.php:7,131` |
| `PayloadWalker` — pure generator | SOFT | `src/Ingest/PayloadWalker.php:7-18` |
| Route uuid v5 via symfony/uid | SOFT | `RouteIdempotency.php:10,150-153` |
| Migration-surface knowledge: reads `generated/schema-manifest.json` + 3 migration dirs | SOFT (filesystem) but cross-cutting | `UpdateIngestor.php:67-101`; `RouteIdempotency.php:36-41` |

**Verdict: NOT standalone** — 4 HARD points (Artisan, event(), now(), UpdateStored class itself) before even counting facades; DB/Eloquent usage itself is MEDIUM.

### src/Schema (RegenerateCommand + Generator/ + Eloquent/)
Purpose: TL-scheme → metamodel → generated migrations/models/DTOs/factories pipeline, plus the hand-written Eloquent base classes.

| Coupling | Class | Evidence |
|---|---|---|
| `RegenerateCommand extends Illuminate\Console\Command` | MEDIUM | `src/Schema/RegenerateCommand.php:7-8,13` |
| Config-repo read with graceful fallback (`bound('config')` else defaults) | SOFT | `:61-69` |
| `TeleframeSchemeLoader` — teleframe **Core** `TLSignatureParser`/`ParsedSignature` | SOFT | `src/Schema/Generator/TeleframeSchemeLoader.php:8-9,157` |
| `configuredSourcesDir()` guards `function_exists('config')` — explicit standalone-awareness | SOFT | `:107-118` |
| `SchemaRegenerator` — pure PHP file engine (glob/mkdir/write, ±30% gate) | SOFT | `SchemaRegenerator.php:63-116,188-207` |
| `TlParser` — clean-room parser parallel to teleframe's (test/fixtures path) | SOFT | `TlParser.php:12` |
| `Naming`, `TlScheme/TlConstructor/TlMethod/TlParam/TlType`, `TlCanon`, `CodeWriter` | SOFT | e.g. `Naming.php:13` |
| `TlAnchorModel extends Illuminate\Database\Eloquent\Model` + UUIDv7 creating hook | MEDIUM | `src/Schema/Eloquent/TlAnchorModel.php:7-8,13,19-26` |
| `HasTlChildren` → `HasMany` relation | MEDIUM | `src/Schema/Eloquent/HasTlChildren.php:7,18-24` |
| **Generated artifacts** (all under `generated/`, `@generated`): migrations import `Illuminate\Database\Migrations\Migration`, `Blueprint`, `DB`/`Schema` facades | MEDIUM | `CodeWriter.php:25`; e.g. `generated/migrations/2026_08_28_000403_create_tl_user_table.php:5-14` |
| Generated models: `extends TlInstanceModel/TlAnchorModel`, `HasFactory`, `HasMany` | MEDIUM | `ModelGenerator.php:120-123,159`; sample `generated/Models/TlUserUser.php` |
| Generated DTOs: `extends Spatie\LaravelData\Data` | MEDIUM (spatie is in prod closure; Laravel-oriented but loadable) | `DtoGenerator.php:74`; sample `generated/Data/Types/AccountDaysTTLData.php:5` |
| Generated factories: `extends Illuminate\Database\Eloquent\Factories\Factory` | MEDIUM | `FactoryGenerator.php:64` |

**Verdict: generator engine is standalone (proven by `bin/regenerate`)**; its *outputs* are illuminate-coupled by design (Blueprint/Eloquent/spatie).

---

## 2. Module dependency graph

```
TeleclientServiceProvider (root) ──→ Ingest, Schema(Generator+RegenerateCommand), Bus,
        │                             Console(all 3), Daemon(AccountWorker),
        │                             Backup(InMemoryVault,TelegramVault,VaultInterface)
        └──→ teleframe Core(UserAccountScope)

Teleclient (root) ──→ Ingest(UpdateIngestor, EntityAggregator)
                   ──→ Schema/Eloquent(TlInstanceModel), Schema/Generated(TlUser)

Console/IngestCommand ──→ Bus/IngestConsumer        [string const + container, no import]
Console/BackfillCommand ──→ Backfill(BackfillWorker, FetchQueue), teleframe(UserAccountScope)
Console/BackupCommand ──→ Backup(BackupRunner, Pruner, Restorer, Verifier, VaultInterface)

Bus/IngestConsumer ──→ Teleclient (root), Schema/Eloquent(TlInstanceModel)
Bus/RedisStreamSink ──→ teleframe Core(UpdateSinkInterface)
Bus/LaravelRedisAdapter ──→ illuminate/redis
Bus/{StreamSchema,RouteTable,HotReloadRouter} ──→ (nothing internal)

Ingest/UpdateIngestor ──→ Schema/Eloquent, Schema/Generator(Naming, ModelGenerator,
        │                  SchemaRegenerator, Tl* metamodel), Ingest/Events
Ingest/EntityAggregator ──→ Schema/Eloquent + Schema/Generated models + Naming,
        │                    Ingest/UpdateIngestor (static constructors())
Ingest/RouteIdempotency ──→ Schema/Generator/Naming
Ingest/{PayloadWalker, IdentityLock} ──→ (nothing internal)

Backup/TelegramVault ──→ teleframe Core(UserAccountScope)
Backup/{others} ──→ (nothing internal)
Backfill/BackfillWorker ──→ teleframe(FloodWaitException)

Daemon/Daemon ──→ Daemon/WorkerInterface only
Daemon/{AccountWorker, AccountPoller} ──→ teleframe{Laravel: TeleframeClient, UpdatePollerService;
                                            Core: UpdateSinkInterface, SessionData, UserAccountScope,
                                                  FloodWaitException, DcMigrationException}

Schema/RegenerateCommand ──→ Schema/Generator(SchemaRegenerator, TeleframeSchemeLoader)
Schema/Generator/TeleframeSchemeLoader ──→ teleframe Core(TLSignatureParser, ParsedSignature)
src-compat/* ──→ root (Teleclient, TeleclientServiceProvider) via class_alias

(External edge hidden in the provider:) BackupCommand telegram-driver
  → BackfillCommand::SCOPE_RESOLVER_KEY → Daemon/AccountWorker::buildLiveScope
  → teleframe Laravel TeleframeClient
```

**Cycles:** none at module level. **Layering observations:** Bus→root (IngestConsumer→Teleclient) while root→Ingest — an implicit upward edge from Bus to the public face; Ingest reaches into Schema/Generator internals (not just Schema/Eloquent); the provider + Backup-via-Backfill-seam creates a Console→Console + Console→Daemon cross-wiring; IngestCommand references Bus only by string literal (soft seam).

---

## 3. Cross-cutting / hidden concerns inventory

1. **Tenancy propagation** — `account_id` int threaded through every layer (anchor columns, bus entries, route uuid v5 namespace). No central tenant type. Evidence: `UpdateIngestor.php:371`, `StreamSchema.php:35`, `RouteIdempotency.php:152`, docs/ingest.md "Tenancy model".
2. **Session/credential management** — scattered: `config/teleclient.php:72-78` (daemon.accounts, `session_string` = credential), `AccountWorker.php:232-247` (`session_string`, `getenv('TELEGRAM_API_ID'/'TELEGRAM_API_HASH')` fallbacks), provider scope resolver `TeleclientServiceProvider.php:73-89`, backup passphrase `BackupCommand.php:135,247`. No session rotation/refresh story; sessions are opaque strings handed to teleframe.
3. **Cursor / resume-state persistence — explicitly NOT implemented (v1 report-only)** — daemon diff cursor `AccountWorker::lastSequenceState()` (`AccountWorker.php:89-92`) must be persisted by the host (docs/bus.md "persist it per account"); backfill offset cursor "printed (not persisted)" (`BackfillCommand.php:24-27`, docs/bus.md "**v1 is report-only**"); `FetchQueue` state is per-process memory (`FetchQueue.php:8-16`).
4. **Locking** — `IdentityLock` two-layer (in-process depth map + pg advisory xact lock; sqlite/mysql documented no-op) `IdentityLock.php:34-53`; consumer retry strikes in-memory only `IngestConsumer.php:54-55,170-182`. No shared lock abstraction.
5. **Dead-letter/error-recovery fragmentation** — three independent mechanisms: bus dead-letter stream (`IngestConsumer.php:116-162,190-198`), FetchQueue dead letters (in-memory, `FetchQueue.php:91-113`), Daemon backoff ladder + all-fail exit 1 (`Daemon.php:39,127-129`). Nothing shared.
6. **Logging/telemetry — absent.** Zero `Psr\Log` usage in src/; errors surface as exceptions, CLI `$this->error/line`, or `Daemon::lastErrors()` in-memory (`Daemon.php:82-85`). No metrics.
7. **Versioning of stored data** — `BackupRunner::MANIFEST_VERSION = 1` + per-set salt reuse (`BackupRunner.php:24,62,100-107,121-131`); schema layer pinned at LAYER 227 (`generated/schema-manifest.json` `layer:227`); ±30% regeneration gate `SchemaRegenerator.php:188-207`; anchor `constructor_id`/`constructor_name` discriminator columns track constructor transitions (`UpdateIngestor.php:376-387`).
8. **Media/file handling** — exists only in Backup (512 KB part upload loops, `TelegramVault.php:35-38,353-381,515-550`); ingest stores references only — Telegram media payloads become rows, never downloads. No shared media abstraction.
9. **Rename BC (telegram-client→teleclient)** — scattered across four places: dual env prefixes `TELECLIENT_*`/`TELEGRAM_CLIENT_*` (config:54,57,68,82,87-89), config-key merge in `boot()` (`TeleclientServiceProvider.php:172-180`), container aliases `:165-167`, command aliases `telegram-client:*` (`IngestCommand.php:29`, `BackfillCommand.php:48`, `BackupCommand.php:49`, `RegenerateCommand.php:24`), plus `src-compat/` class_alias shims (`src-compat/TelegramClient.php:9`).
10. **Migration surface knowledge (3 sources of truth)** — provider dial `loadMigrationsFrom(__DIR__.'/../migrations')` (`:184`); off-dial entity anchors table-driven off the shipped manifest (`UpdateIngestor.php:67-85`); route-table monolith (`RouteIdempotency.php:36-41`); `--path` REPLACES registered package paths (`UpdateIngestor.php:88-101` note; tests/Ingest/Concerns/RunsMigrations.php:35-39). `UpdateIngestor::boot()` self-migrates via Artisan.
11. **Process-lifetime static caches, no invalidation** — `UpdateIngestor::$constructors/$tablesReady/$familyTables` (`:49,140-143`), `EntityAggregator::$constructorIds` (`:57`), `IdentityLock::$depth` (`:37`), provider per-set vault bindings (`:129-135`).
12. **Clock inconsistency** — `time()` (`RedisStreamSink.php:29`), injectable clock (`Daemon.php:68`), Laravel `now()` Carbon (`UpdateIngestor.php:385`, `RouteIdempotency.php:128-129`), `gmdate('c')` (`BackupRunner.php:104`). Two id regimes: UUIDv7 PKs (`TlAnchorModel.php:23`) vs uuidv5 route ids (`RouteIdempotency.php:150-153`).
13. **Live-wire flag drift** — `AccountWorker.php:226` docblock says `config('teleframe.live_mode') / TELEFRAME_LIVE`; AGENTS.md and config comments say `TELEPROTO_LIVE` tri-state. Doc-level inconsistency (code itself never reads the flag).
14. **The event seam asymmetry** — `UpdateStored` fires post-commit carrying Eloquent models (`UpdateIngestor.php:223`, docs/ingest.md), but the provider registers **no listeners** and nothing in-package consumes it; the Bus consumer instead uses a constructor `onStored` closure (`IngestConsumer.php:57-63`) — two parallel "update stored" notification paths.

---

## 4. The exact Laravel integration surface (provider)

`src/TeleclientServiceProvider.php` (the only provider; registered via composer `extra.laravel.providers`, composer.json:66-70):

**register()**
- Singletons: `SchemaRegenerator`, `UpdateIngestor`, `EntityAggregator`, `Teleclient` (`:44-47`)
- `RedisConnectionContract` → `LaravelRedisAdapter` over `app('redis')` RedisManager, connection from `teleclient.bus.connection`; **throws RuntimeException if no illuminate redis service** (`:49-68`)
- `BackfillCommand::SCOPE_RESOLVER_KEY` → closure scanning `teleclient.daemon.accounts` config → `AccountWorker::buildLiveScope` (`:73-89`)
- `BackfillCommand::INGESTER_KEY` → per-account closure ingesting pages as `messages.messages` payloads, failures report-only (`:94-113`)
- `BackupCommand::VAULT_FACTORY_KEY` → driver-aware (`teleclient.backup.driver`): `memory` (per-set container-bound InMemoryVault) or `telegram` (via SCOPE_RESOLVER_KEY + `TelegramVault::forScope`) (`:122-158`)
- `mergeConfigFrom(config/teleclient.php, 'teleclient')` — merges, **no `publishes()` call anywhere** (`:160`)
- BC container aliases for old `telegram-client.*` keys (`:165-167`)

**boot()**
- Old-config-key BC merge `telegram-client` → `teleclient` (`:174-180`)
- `loadMigrationsFrom(__DIR__.'/../migrations')` — the 112-file curated dial (`:184`)
- `runningInConsole()` → registers 4 commands: `RegenerateCommand`, `IngestCommand`, `BackfillCommand`, `BackupCommand` (`:186-188`)
- **No event listeners, no routes, no Blade, no scheduled tasks, no queue jobs, no publishes.**

`src-compat/` adds two deprecated class_alias shims (old namespace).

---

## 5. Database truth schema summary

- **Two-tier generated surface** (`generated/README.md`): full mirror `generated/migrations/` = **637 files / 3,678 tables** (manifest layer 227; counts: 664 types, 1,685 constructors, 799 methods, 1,535 deferred FKs — `generated/schema-manifest.json`); curated dial `migrations/` = **112 files**, namespaces `auth, messages, users, channels, updates, help, contacts` (`SchemaRegenerator.php:21`), copied byte-identical by `bin/regenerate --ship`.
- **Table triple pattern** (per TL type): `tl_<type>` anchor (uuid PK, `constructor_id` crc32, `constructor_name`, `account_id` tenant, timestamps, 2 indexes) + `tl_<type>_<ctor>` instance (FK-shared PK, typed param columns) + `tl_<type>_<ctor>__<param>` vector child tables (`parent_id`,`idx` unique, `value_id`/`value`). Example: `generated/migrations/2026_08_28_000403_create_tl_user_table.php`.
- **Route tables**: one monolith `generated/migrations/2026_08_28_900633_create_tl_route_tables.php` creating ~750 `tl_route_<method>` tables (`uuid id` = stored instance PK, unique `route_id`).
- **Cross-type FKs**: separate bucketed migrations with raw `DB::statement(... DEFERRABLE INITIALLY DEFERRED)` (`MigrationGenerator.php:243-262`) — Postgres-specific, proven by `tests/Pg/DeferredFkTest.php`.
- **Off-dial root entity anchors** (migrated table-driven for tests/CLI only): `tl_user, tl_chat, tl_chat_photo, tl_message, tl_message_entity, tl_message_media, tl_peer, tl_update` (`UpdateIngestor.php:77`).
- **Ownership**: all DDL is *generated*; hand-written DDL is zero; migrations are Blueprint/Schema-facade-based (not raw SQL except deferrable FK statements) — MEDIUM coupling, not Eloquent-coupled. Eloquent models (2,928 in `generated/Models/`) map onto the tables; ingest writes via Eloquent + `DB::table()` mixed.
- **Postgres vs sqlite**: production truth = Postgres (uuid, deferrable FK, advisory locks `IdentityLock.php:48-51`); tests default sqlite `:memory:` dial+anchors; full-set PG track env-gated (`tests/Pg/PgTestCase.php`, `tests/Concerns/RunsPostgresMigrations.php`, CI `.github/workflows/run-tests.yml:53-81`, postgres:17 service).

---

## 6. Config & env surface

**Config keys read** (all `teleclient.*`): `schema_sources`, `ship_namespaces`, `bus.{stream,group,reload_channel,connection,redis_client}`, `daemon.accounts[]` (`account_id` required, `session_string`, `dc`, `api_id`, `api_hash`), `backfill.{request_budget,flood_cap_seconds}`, `backup.{driver,account,chunk_size,sets.<id>.{paths,excludes}}` (config/teleclient.php:56-101; read sites: provider `:55,78,126,142`, BackfillCommand `:201`, BackupCommand `:64,93`, RegenerateCommand `:64`). Legacy key `telegram-client` merged in boot.

**Env vars**: `TELECLIENT_SHIP_NAMESPACES`/`TELEGRAM_CLIENT_SHIP_NAMESPACES` (config:54), `TELECLIENT_SCHEMA_SOURCES`/`TELEGRAM_CLIENT_SCHEMA_SOURCES` (:57), `TELECLIENT_REDIS`/`TELEGRAM_CLIENT_REDIS` (:68), `TELEGRAM_SESSION_<ACCOUNT_ID>` (:75 example), `TELECLIENT_BACKFILL_BUDGET`/… (:82), `TELECLIENT_BACKUP_{DRIVER,ACCOUNT,CHUNK_SIZE}`/… (:87-89), `TELECLIENT_BACKUP_PASSPHRASE` (BackupCommand:135,247), `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` (AccountWorker:246-247 via getenv), live tri-state flag (teleframe-owned; naming drift TELEPROTO_LIVE vs TELEFRAME_LIVE, §3.13). Test-only: `TELECLIENT_PG{,HOST,PORT,DATABASE,USER,PASSWORD}`, `TELECLIENT_LIVE`, `TELECLIENT_REDIS_TEST_{HOST,PORT}`.

**composer.json require classification** (composer.json:32-46): standalone illuminate components — `illuminate/{database,support,console,http,redis}` (all MEDIUM-usable); `predis/predis`, `symfony/uid`, `spatie/laravel-data` (non-framework); `laravel/prompts` (unused directly in src/ — pulled for illuminate/console's ConfiguresPrompts; `bin/regenerate:14-16` documents it); `merezarezaei/teleframe` (itself framework-free in require). **No `laravel/framework` — yet src imports `Illuminate\Foundation\*` and `Illuminate\Queue\*` (UpdateStored) and calls `event()`/`now()` foundation helpers: the package's declared deps do not satisfy its own src.** Dev-only `orchestra/testbench` supplies laravel/framework, masking this in tests.

---

## 7. Tests organization

- `tests/` mirrors modules: `Backfill/ Backup/ Bus/ Console/ Daemon/ Ingest/ Schema/ Pg/` + `Support/` (fakes: `ArrayRedis`, `FakeUserScope`, `FakeVaultApi`, `RecordingConnection`, `ScriptedFetch`, `SleepRecorder`) + `Concerns/RunsPostgresMigrations`.
- Two bases: `tests/Schema/TestCase.php` — testbench boots a real Laravel app with spatie + teleclient providers ("so config()/app()/spatie-laravel-data behave exactly as in a host application", :10-12); `tests/Ingest/IngestTestCase.php` adds sqlite `:memory:` + dial+anchor migrations (`Concerns/RunsMigrations`). Pure-PHPUnit (no testbench): `DaemonTest`, `LaravelRedisAdapterTest` etc.
- Integration vs unit split: Bus consumer tests reuse IngestTestCase (need migrated truth); Console tests drive `$this->artisan` with container seams swapped (`tests/Console/BackfillCommandTest.php:19-40`); Daemon pure with injected clock/sleep; Pg track = full-set integration on real Postgres, schema-per-class; `tests/Backup/LiveVaultSmokeTest.php` behind `TELECLIENT_LIVE=1`.
- Boundary signals: `AccountWorkerTest.php:24-29` pins `Facade::setFacadeApplication(null)` to simulate "Plain-PHP context (the worker's standalone environment)" — the suite already exercises the daemon outside a live app and documents the teleframe event-dispatch failure mode.

---

## 8. teleframe integration surface (and duplication)

**Classes consumed by teleclient src** (all imports cited in §1): Core — `UpdateSinkInterface` (Bus sink impl `RedisStreamSink.php:20`; Daemon param), `UserAccountScope` (Backfill cmd, TelegramVault, provider, AccountWorker), `SessionData`, `FloodWaitException`, `DcMigrationException`, `TLSignatureParser`/`ParsedSignature` (Schema loader); Laravel namespace — `TeleframeClient` (only in `AccountWorker::buildLiveScope:249`), `UpdatePollerService` (AccountPoller base + static `secondsToWait`, `AccountWorker.php:135`). No teleframe facades used anywhere (`rg Facades` in src hits only illuminate ones). TeleframeClient itself is Laravel-in-name-only (optional `Illuminate\Http\Client\Factory`, nullable — teleframe `TeleframeClient.php:7,22-35`); `UpdatePollerService` carries the real Laravel coupling via event dispatch (§1 Daemon).

**Duplication / overlap with teleframe:**
1. `src/Schema/Generator/TlParser.php` (clean-room parser, :12) **parallel to** teleframe's `TLSignatureParser` used by `TeleframeSchemeLoader.php:157` — two TL parsers in one package, one live, one test/fixture path.
2. `schema/sources/*.tl` full v227 mirror **duplicates** teleframe's vendored partial `src/Schema/schema/sources` (documented fallback, `TeleframeSchemeLoader.php:97-104`).
3. `RedisStreamSink::accountIdFor()` (:51-64) duplicates `EventDispatcherSink::numericAccountId()` logic (teleframe `EventDispatcherSink.php:38+`) — same source-string→account-id derivation, two implementations.
4. Daemon/AccountWorker supervision overlaps teleframe's `PollCommand`/`UpdatePollerService` internal backoff (AccountPoller exists precisely to invert it, `AccountPoller.php:13-21`).
5. Backup's upload/download part loops (`TelegramVault.php:353-381, 515-550`) reimplement MTProto file transport math that teleframe's Media layer owns (per its AGENTS.md architecture map).

---

## 9. What breaks first in a plain PHP script (evidence order)

Assume: production install (`composer require merezarezaei/teleclient`, no dev), plain `require vendor/autoload.php`, no Laravel.

1. **Install itself is unsound:** the prod closure lacks `illuminate/foundation` and `illuminate/queue` (verified composer.lock walk, §introduction), so `src/Ingest/Events/UpdateStored.php:7-8` (`Dispatchable`, `SerializesModels`) reference classes that don't exist — fatal `Class "Illuminate\Foundation\Events\Dispatchable" not found` the first time `UpdateStored` autoloads (i.e., at `UpdateIngestor.php:223`, *after* a successful write).
2. **First DB touch dies on the facade:** `UpdateIngestor::ingest()` → `DB::transaction()` (`UpdateIngestor.php:194`) → `Facade::__callStatic` with `static::$app === null` → fatal `Call to a member function make() on null`. Same for `Schema::hasTable` (`:164` via writeNode `:309`) — actually hit inside the transaction callback.
3. **`UpdateIngestor::boot()`** → `Artisan::call('migrate')` (`:110-114`) → same facade failure (or no artisan binding even with a bare container).
4. **With facades wired to a Capsule-style container**, the next failures are the **undefined functions** `now()` (`UpdateIngestor.php:385`; `RouteIdempotency.php:128-129`) and `event()` (`UpdateIngestor.php:223`) — defined only in laravel/framework's `Illuminate/Foundation/helpers.php:494-506, 621-625`.
5. **Eloquent writes** need a connection resolver: `new $anchorClass()->save()` (`UpdateIngestor.php:373`) throws unless `Model::setConnectionResolver` (Capsule) was set — MEDIUM, solvable.
6. **Migrations don't run:** the only auto-path is `loadMigrationsFrom` (provider, `:184`) or `UpdateIngestor::boot()` (Artisan) — both unavailable; a plain host must hand-drive the migrator.
7. **Provider/commands are inert** — no provider boot, no `teleclient:*` commands; only `bin/regenerate` (plain-container pattern, `bin/regenerate:32-50`) works today.
8. **Daemon gap path:** `AccountWorker`/`AccountPoller` run until teleframe's poller hits a gap/resync, then `TelegramGapDetected::dispatch()` → `event()` → fatal undefined function (teleframe `UpdatePollerService.php:337,351,361,488`; acknowledged from the test side at `tests/Daemon/AccountWorkerTest.php:24-29`).
9. **What works standalone today, unchanged:** `Backfill/*`, `Backup/*` (memory vault; TelegramVault with a teleframe Core scope), `Bus/{StreamSchema,RouteTable,HotReloadRouter,RedisStreamSink}` + `IngestConsumer` *given a contract binding*, `Daemon/Daemon`, the entire Schema generator engine, and `Teleclient` as a class shell.
