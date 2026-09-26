# Subagent report `ses_f79ac1748ffeUrp1KRAjH03oyr`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f79ac6da8ffezUnmLsR9DjrpBV`
- title: Explore teleframe codebase structure (@explore subagent)
- started: 2026-09-09T13:20:41Z
- messages: 10
- tokens in/out/reasoning: 140458/6822/0

---

Now I have a comprehensive understanding of the entire codebase. Here is the full summary.

---

## Teleframe Codebase -- Comprehensive Analysis

### 1. Project Identity

**Package**: `merezarezaei/teleframe`
**Description**: Unified Telegram engine and framework: MTProto 2.0 (user + bot), Bot HTTP API, Mini App auth, Passport KYC, consumer layer (ingest, bus, daemon, backfill, backup) and a one-class handler facade (Teleframe).
**License**: MIT | **PHP**: >=8.2 | **Telegram Layer**: 229 (schema) / 227 (wire) -- intentional gap, never to be "fixed"

---

### 2. Top-Level Directory Structure

```
teleframe/
  AGENTS.md              -- Coding agent guidance
  composer.json          -- Package definition
  bin/                   -- CLI entry points (12 scripts)
  docs/                  -- Documentation (17 docs + specs/plans)
  examples/              -- Usage examples
  generated/             -- Generated artifacts (~8,365 PHP files)
  migrations/            -- Curated shipped migrations (113 files)
  schema/                -- TL source files (.tl)
  src/                   -- Hand-written source (190 PHP files)
  tests/                 -- PHPUnit test suite
  vendor/                -- Composer dependencies
```

---

### 3. Autoloaded Namespaces (PSR-4)

| Namespace | Directory | Purpose |
|---|---|---|
| `MeRezaRezaei\Teleframe\Core\` | `src/Core/` | MTProto wire layer, crypto, TL codec, transport, exceptions |
| `MeRezaRezaei\Teleframe\Bot\` | `src/Bot/` | Bot HTTP API client, services, generated methods |
| `MeRezaRezaei\Teleframe\Schema\` | `src/Schema/` | Schema metamodel, Eloquent base classes, generator pipeline |
| `MeRezaRezaei\Teleframe\Laravel\` | `src/Laravel/` | Laravel integration: service provider, console commands, facades, config, middleware, HTTP controllers |
| `MeRezaRezaei\Teleframe\` | `src/Teleframe/` | Consumer layer: handlers, ingest, bus, daemon, backfill, backup, identity, stages, keyboards, message templates, BotMap |
| `MeRezaRezaei\Teleframe\Schema\Generated\` | `generated/` | All generated code: Models, Data (DTOs), Factories |

---

### 4. Dependencies

**Runtime**:
- PHP 8.2+ with 12 extensions (bcmath, gmp, sodium, openssl, mbstring, etc.)
- `phpseclib/phpseclib` ^3.0 -- cryptographic primitives
- `illuminate/*` (contracts, support, console, database, http, events, filesystem, redis, routing) ^10/11/12 -- Laravel integration
- `predis/predis` ^3.6 -- Redis client
- `spatie/laravel-data` ^4.0 -- DTO generation
- `symfony/console`, `symfony/uid` -- CLI, UUIDv7
- `laravel/prompts` -- Interactive prompts
- `vlucas/phpdotenv` -- Env file parsing

**Dev**:
- `orchestra/testbench`, `phpunit`, `phpstan`, `phpstan-disallowed-calls`, `php-qrcode`

---

### 5. Architecture -- Five Layers

#### Layer 1: MTProto Wire (`src/Core/`)
- **`MTProto/Client`** -- Stateless MTProto 2.0 client. Handles `call()` (single RPC) and `callMany()` (batched N-in-1 round-trip). Tri-state live mode: explicit, config-based, or offline mock. Lazy keepalive at 45s idle. Connection lifecycle: PlainConnection (DH handshake) -> promoted socket -> EncryptedConnection.
- **`MTProto/Connection/`** -- `EncryptedConnection` (encrypted call, callBatch, ping), `PlainConnection` (DH handshake).
- **`MTProto/Crypto/`** -- `AesIge`, `AuthKeyFactory`, `PasswordCalculator` (2FA SRP), `PqFactorizer`, `PacketCodec`.
- **`MTProto/TL/`** -- Zero-regex TL codec: `TLEncoder`, `TLSerializer`, `TLRegistry` (method/constructor lookup), `TLSignatureParser`, `ParsedSignature`.
- **`MTProto/Transport/`** -- `StreamSocket`, `FrameCodec` (abridged/init).
- **`MTProto/SessionData`** -- Session data object (authKey, dcId, etc.).
- **`Types/`** -- Builder types: `InlineKeyboard`, `ReplyKeyboard`, `InputMedia`, `InputPeer`, `InputUser`, `InputFile`, `InputContact`, `InputChannel`.
- **`Exceptions/`** -- `TelegramException` base, `DcMigrationException`, `Rpc/` typed catalog + `RpcExceptionResolver`.
- **`Support/`** -- `EnvFile`, `TerminalQr`.
- **`Entities/`** -- `EntityParser` (TG entity parsing).
- **`Passport/`** -- `PassportDecryptor` (Telegram Passport KYC).

#### Layer 2: Schema + Code Generation Pipeline (`src/Schema/`)

**Metamodel** (`src/Schema/Generator/Model/`):
- `TlScheme` -- Parsed TL scheme: layer + all types + all methods. Keyed collections.
- `TlType` -- Abstract TL type (tagged union of constructors).
- `TlConstructor` -- One TL constructor: name#crc32, params, result type.
- `TlMethod` -- One TL RPC method.
- `TlParam` -- One parameter: name, kind (scalar/nat/true/ref/vector/generic), baseType, conditional flags.

**Generators** (`src/Schema/Generator/`):
- **`TeleframeSchemeLoader`** -- Input adaptor: parses `schema/sources/*.tl` files using the TLSignatureParser. Handles comments, section switches, MadelineProto layer fences, core builtins, generic combinators.
- **`SchemaRegenerator`** -- Orchestrator: loads metamodel, merges schemes, runs all 4 generators, writes deterministic manifest, ships curated migrations.
- **`ModelGenerator`** -- Emits Eloquent models: anchor models (TL type -> anchor table), constructor instance models (shared PK with anchor), vector child models, with belongsTo/hasMany relations and PeerResolution traits.
- **`MigrationGenerator`** -- Emits Laravel migrations: anchor tables (UUIDv7 PK, constructor_id/name, account_id), instance tables (FK to anchor, typed columns), child tables (vector storage), route tables (dedup), deferred FK migrations (bucketed by 512 for Postgres lock budget).
- **`DtoGenerator`** -- Emits spatie/laravel-data DTOs: abstract union base per TL type with `hydrate()` dispatch, concrete Data per constructor, request Data per RPC method.
- **`FactoryGenerator`** -- Emits deterministic Laravel factories (no randomness, reproducible tests).
- **`Naming`** -- Bijective prefix-free TL-to-PHP/SQL name mapping. Handles reservations, PG 63-byte limit, snake/pascal conversion -- all regex-free.

**Eloquent Base Classes** (`src/Schema/Eloquent/`):
- `TlAnchorModel` -- Base for anchor tables: UUIDv7 PK, `constructor_id` attribute.
- `TlInstanceModel` -- Base for instance tables: shared PK with anchor, composes `HasTlChildren`.
- `AccountScoped` -- Tenant scoping trait (account_id).
- `AccountContext` -- Runtime account context holder.
- `PeerResolution` -- Resolves Peer/InputPeer long IDs to anchor models.
- `PeerIdTool` -- Telegram peer ID math (user long, chat long, channel long).
- `HasTlChildren` -- Lazy child scope for vector child rows.

**Artifacts** (`src/Schema/SchemaArtifacts.php`) -- Locates packaged schema files regardless of install mode (repo, symlink, vendor).

#### Layer 3: Handler Substrate (`src/Teleframe/Handler/`)

**Core pipeline**:
- `HandlerRegistry` -- Handler table: `on()` and `onMessage()` registration. Zero-regex match grammar: exact (`Foo`), prefix (`FooBar*`), catch-all (`*`), sscanf (`/start %s`). First-match-wins, priority-sorted.
- `Handler` -- Immutable value object: match pattern, handler callable/class, priority, onOwn flag.
- `HandlerMatcher` -- Pure matcher over the registry: extractArgs using sscanf (single token).
- `HandlerMatch` -- Match result: handler + args.
- `UpdateDispatcher` -- Single dispatch point: middleware onion (EchoEliminator + ReplayDedup first), DI-flavored invocation (Update/ValidatedUpdate/TelegramContext type injection, PSR-11 container resolution).
- `Pipeline` -- 26-line onion pipeline: `then(middleware, terminal)`.
- `Update` -- Immutable value object ("uprate"): raw array, accountId, source, ts, selfOriginated, optional model. Two constructors: `fromBus()` and `fromMirror()`.
- `ValidatedUpdate` -- Wrapper that eagerly validates the Update.
- `TelegramContext` -- DI context for handler invocation.

**Middleware**:
- `EchoEliminator` -- Prevents self-originated updates from re-entering the pipeline (PSR-16 cache-based Q2d registry).
- `ReplayDedup` -- Content-hash deduplication with TTL.

**Subscriptions**:
- `UpdateStoredHandler` -- Bridges the `UpdateStored` event into the handler pipeline.

**Keyboard system** (`Handler/Keyboard/`):
- `KeyboardRegistry`, `Menu`, `MenuRouter`, `CallbackData` -- Declarative keyboard/button management.

**Testing**:
- `FakeDispatcher` -- Real pipeline, faked transport for testing.

#### Layer 4: Consumer Modules (`src/Teleframe/`)

**Ingest** (`Ingest/`):
- `UpdateIngestor` -- Raw TL arrays -> anchor/instance/child Eloquent models. Tenant-scoped by account_id. Bottom-up write order. Identity-based anchor reuse (tl_id column, peer refs) or content aggregation (identical payloads = stable no-op). Route-deduped method responses.
- `PayloadWalker` -- Iterates nested TL payloads (parents before children).
- `EntityAggregator` -- Entity lookups: `user()`, `chat()`, `channel()`.
- `RouteIdempotency` -- Route-level dedup: (method, params, account) -> stored instance.
- `IdentityLock` -- PG advisory lock + in-process depth-counted map for concurrent anchor creation.
- `Events/UpdateStored` -- Laravel event fired after ingest.

**Bus** (`Bus/`):
- `StreamSchema` -- Canonical wire names: `tg:stream:updates`, group `teleclient`, dead-letter `tg:stream:dead-letter`, reload channel `tg:bus:reload`, routes hash `tg:bus:routes`. Entry codec: `{account_id, update, ts}`.
- `RedisStreamSink` -- Writes entries to Redis streams.
- `IngestConsumer` -- Reads from Redis stream consumer group.
- `RouteTable` -- Redis hash-backed route table.
- `LaravelRedisAdapter` / `RedisConnectionContract` -- Redis abstraction.

**Daemon** (`Daemon/`):
- `Daemon` -- Multi-account supervisor.
- `AccountWorker` -- Per-account worker: builds live scope from config, runs polling.
- `AccountPoller` -- Polling loop for a single account.
- `WorkerInterface` -- Worker contract.

**Backfill** (`Backfill/`):
- `BackfillWorker` -- Quota-aware history backfill.
- `FetchQueue` -- Fetch queue management.

**Backup** (`Backup/`):
- `BackupRunner` -- Orchestrates backup/restore.
- `VaultInterface` / `InMemoryVault` / `TelegramVault` -- Vault abstraction (encrypted channel storage).
- `VaultCrypto`, `Chunker`, `Restorer`, `Verifier`, `Pruner`.

**Identity** (`Identity/`):
- `Bindings`, `TlUserBinding`, `TgUser`, `IdentityConfig`.
- `HasTelegram`, `HasUserTelegram` -- Traits.
- `Guards/TgWebAppGuard`, `Guards/TgSessionGuard` -- Laravel auth guards.
- `Channels/TelegramChannel`, `Channels/TelegramMessage` -- Laravel notification channel.

**Stage machine** (`Stage/`):
- `StageSet`, `StageState`, `StageRegistry`, `StageValidator`, `StageMiddleware`, `StageFormRequest` -- Multi-step wizard/form state machine.

**Message templates** (`Message/`):
- `MessageFactory`, `MessageCompiler`, `MessagePlanValidator`, `EntityParser`, `FilesystemCache`.

**BotMap** (`BotMap/`):
- `BotMap` -- Named bot registry: register third-party bots under stable names, resolve by name to `BotEntry`. Token vault integration. Best-effort capability probe.
- `BotEntry`, `BotTransport`, `TokenVault`, `Http/BotMapController`.

#### Layer 5: Laravel Integration (`src/Laravel/`)

**Service Provider** (`Providers/TeleframeServiceProvider`):
- Binds all singletons: `Teleframe`, `Teleclient`, `UpdateIngestor`, `EntityAggregator`, `HandlerRegistry`, `UpdateDispatcher`, `TeleframeClient`, `TeleframeAuthService`, `SchemaRegenerator`, `AccountContext`.
- Binds Redis connection, backfill scope resolver, ingester, vault factory.
- Registers 9 console commands.
- Publishes config, miniapp stub.
- Registers route macro `Route::telegramWebhook()`, middleware `tg.miniapp`.
- Wires `UpdateStored` event -> `UpdateStoredHandler`.
- Loads migrations from `migrations/` directory.

**Facades**:
- `TF` and `Teleframe` -- Proxy to the `Teleframe` class.

**Console Commands** (9):
- `teleframe:login` -- Phone/QR/bot login.
- `teleframe:poll` -- Update polling.
- `teleframe:doctor` -- Health check.
- `teleframe:schema-audit` -- Schema diff.
- `teleframe:schema-update` -- Schema update.
- `teleframe:regenerate` -- Full regeneration (models, DTOs, factories, migrations).
- `teleframe:ingest` -- Manual ingest.
- `teleframe:backfill` -- History backfill.
- `teleframe:backup` -- Encrypted backup.

**HTTP**:
- `TelegramWebhookController` -- Webhook endpoint.
- `VerifyMiniAppInitData` -- Mini App HMAC middleware.

**Events**:
- `TelegramUpdateReceived`, `TelegramGapDetected`, `TelegramResynced`.

**Config** (`config/teleframe.php`):
- Bot token, webhook secret, API credentials, DC ID, live mode.
- User/bot session strings.
- Schema sources path, ship namespaces.
- Bus configuration (stream, group, Redis connection).
- Daemon accounts registry.
- Backfill defaults (budget, flood cap).
- Backup configuration (driver, account, chunk_size, sets).

---

### 6. Code Generation / Schema Mechanisms

The schema pipeline is the heart of the code generation system:

1. **Input**: 3 TL source files in `schema/sources/`: `TL_telegram_v227.tl`, `TL_mtproto_v1.tl`, `TL_secret.tl` (Telegram's TL schema, Layer 227, MIT).

2. **Parsing**: `TeleframeSchemeLoader` parses TL files using the `TLSignatureParser` (zero-regex tokenizer). Produces `TlScheme` with `TlType`, `TlConstructor`, `TlMethod`, `TlParam` objects.

3. **Generation** (4 generators run in sequence):
   - `MigrationGenerator` -> `generated/migrations/` (anchor, instance, child, route, deferred FK migrations)
   - `ModelGenerator` -> `generated/Models/` (anchor, instance, child Eloquent models with relations)
   - `DtoGenerator` -> `generated/Data/` (spatie/laravel-data DTOs: abstract bases, concrete types, method request DTOs)
   - `FactoryGenerator` -> `generated/Factories/` (deterministic Laravel factories)

4. **Manifest**: `generated/schema-manifest.json` records layer, counts (664 types, 1685 constructors, 799 methods, 3678 tables, 1379 FKs), table->file mapping, hash.

5. **Ship dial**: `SchemaRegenerator::shipMigrations()` copies only curated namespace migrations (default: auth, messages, users, channels, updates, help, contacts) from `generated/migrations/` to the top-level `migrations/` directory, which the service provider publishes via `loadMigrationsFrom`.

6. **Safety gates**:
   - Constructor drift check (>30% change blocks regeneration, `--force` overrides).
   - Deterministic naming: `Naming::assertUnique()` prevents collisions.
   - `@generated` markers on all output files.

7. **Entry points**:
   - `php artisan teleframe:regenerate [--ship]` -- Full regeneration.
   - `php bin/regenerate` -- Same, standalone PHP.
   - `php artisan teleframe:schema-update` -- Diff + regenerate + stamp.

8. **Other generation scripts** in `bin/`:
   - `generate-method-builders.php` -- Method builder patterns.
   - `generate-method-schema.php` -- Method schema JSON.
   - `generate-botapi-schema.php` -- Bot API schema.
   - `generate-userscope-schema.php` -- User scope schema.
   - `generate-skill-files.php` -- Agent skill files from catalog.
   - `generate-rpc-catalog.php` -- RPC error catalog.
   - `standalone-smoke.php` -- Plain-PHP constructibility test.

---

### 7. Data Model Pattern

The database uses a **class-table inheritance** pattern mapping TL schema:

- **Anchor table** (`tl_<type>`) -- One row per logical TL entity. UUIDv7 PK, `constructor_id` (crc32), `constructor_name`, `account_id` (tenant), timestamps.
- **Instance tables** (`tl_<type>_<constructor>`) -- One table per TL constructor. Shared PK with anchor (FK cascade). Typed columns for each parameter.
- **Child tables** (`tl_<type>_<constructor>__<param>`) -- Vector/list storage. `parent_id` (FK to instance), `idx` (position), `value` or `value_id`, `account_id`.
- **Route tables** (`tl_route_<method>`) -- Dedup for method responses. `route_id` unique index.
- **FK tables** -- Deferred cross-type foreign keys, bucketed by 512 for Postgres lock budget.

Every table carries `account_id` for multi-tenant isolation.

---

### 8. Test Suite

Tests mirror `src/` one-to-one. Key test areas:
- `tests/Core/Wire/` -- MTProto crypto, codec, connection, client.
- `tests/Schema/` -- Model/migration/DTO/factory generation, naming, peer resolution, regeneration golden tests, account isolation.
- `tests/Ingest/` -- Update ingestor, identity lock, dispatch.
- `tests/Handler/` -- Handler registry, matcher, dispatcher, pipeline, echo elimination.
- `tests/Daemon/`, `tests/Backfill/`, `tests/Identity/`, `tests/BotMap/`, `tests/Message/`, `tests/MiniApp/`.
- `tests/Pg/` -- Postgres truth track (opt-in via `TELEFRAME_PG=1`).

---

### 9. Key Design Principles

1. **Zero-regex in `src/Core/` and `src/Teleframe/Handler/`**: `preg_*()` banned by phpstan disallowedFunctionCalls. Regex only allowed in `src/Laravel/`, `src/Schema/`, `src/Bot/`.
2. **Plain-PHP constructible**: All modules work without Laravel (`standalone-smoke.php` verifies).
3. **Generated artifacts never hand-edited**: `@generated` markers, regeneration idempotence.
4. **Session strings are credentials**: Never committed, tests never require real credentials.
5. **Wire keys are opaque state**: Redis key names stay fixed for forward compat.
6. **Public bind keys stay fixed**: For consumer extension points.
