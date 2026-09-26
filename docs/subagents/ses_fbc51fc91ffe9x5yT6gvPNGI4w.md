# Subagent report `ses_fbc51fc91ffe9x5yT6gvPNGI4w`

- agent: `explore`
- model: `{"id":"antigravity/gemini-3.7-flash-tiered","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fbc94d282ffeg6jRi1U8TNVu05`
- title: Analyze DB layer and migrations (@explore subagent)
- started: 2026-08-27T14:44:32Z
- messages: 20
- tokens in/out/reasoning: 76451/5536/3105

---

An analysis of MadelineProto's database layer, migrations, relational storage architecture, test suites, and git branch evolution is detailed below.

---

### 1. Database Layer Architecture (`src/Db/`)

The database layer provides a dependency-free, relational single-source-of-truth (SSOT) designed to replace the legacy file/binary blob databases (`.safe.php`, `DatabaseAbstract.php`) with queryable SQL storage supporting both **PostgreSQL** and **SQLite**.

#### Core Classes and Contracts:

1. **`danog\MadelineProto\Db\SqlDriver`** (`/home/me/Documents/projects/MadelineProto/src/Db/SqlDriver.php`)
   - Minimal interface for database access with methods:
     - `exec(string $sql, array $params = []): int`
     - `query(string $sql, array $params = []): array`
     - `getDialect(): string` (returns `'pgsql'` or `'sqlite'`)
     - `getPdo(): \PDO`
     - `close(): void`

2. **`danog\MadelineProto\Db\PdoDriver`** (`/home/me/Documents/projects/MadelineProto/src/Db/PdoDriver.php`)
   - Implements `SqlDriver` using PHP's native `pdo_pgsql` and `pdo_sqlite` extensions.
   - **DSN Normalization**: `PdoDriver::normalizeDsn()` automatically transforms URL-style strings (`postgres://user:pass@host:5432/db` or `postgresql://...`) into valid PDO connection strings (`pgsql:host=...;port=...;dbname=...;user=...;password=...`).
   - **Parameter Binding & Dialect Adaptations**:
     - PostgreSQL disables emulated prepares (`ATTR_EMULATE_PREPARES => false`) to ensure correct binding of `BYTEA` / `PARAM_LOB`.
     - Automatically unpacks stream resources returned by PostgreSQL `BYTEA` columns (`stream_get_contents`).
     - Detects null bytes in string parameters to bind them safely as `PDO::PARAM_LOB`.
   - **Utility Functions**:
     - `listIndexes(string $table)`: Introspects `pg_indexes` on PostgreSQL and `PRAGMA index_list(...)` on SQLite.
     - `assertAccountExistsWithCredentials($accountId)`: Guards that an account record exists with valid `api_id` and `api_hash` before attaching MTProto session state.

3. **`danog\MadelineProto\Db\Migrations`** (`/home/me/Documents/projects/MadelineProto/src/Db/Migrations.php`)
   - Dependency-free, idempotent migration engine.
   - Tracks executed migration files in the `_migrations (name TEXT PRIMARY KEY, applied_at TEXT)` table.
   - Scans migration directory for `<NNNN>_name.<dialect>.sql` files corresponding to the active driver dialect (`pgsql` or `sqlite`).
   - Custom statement tokenizer (`splitStatements`) properly splits on top-level semicolons while honoring single- and double-quoted strings.

4. **`danog\MadelineProto\Db\RelationalStore`** (`/home/me/Documents/projects/MadelineProto/src/Db/RelationalStore.php`)
   - High-level data access layer implementing idempotent upserts via `INSERT ... ON CONFLICT (...) DO UPDATE SET ...` (`excluded.<column>` syntax supported across PostgreSQL and SQLite).
   - Preserves verbatim Telegram Type Language (TL) structures inside the `raw` column.
   - Manages entities, cross-account relationships, dialogs, messages, peers, files, and backup buckets/jobs.

5. **`danog\MadelineProto\Db\Cache` & `danog\MadelineProto\Db\CachedStore`** (`/home/me/Documents/projects/MadelineProto/src/Db/Cache.php`, `/home/me/Documents/projects/MadelineProto/src/Db/CachedStore.php`)
   - Async Redis read-through and cache-invalidation layer wrapping `RelationalStore`.
   - Exact key namespacing: `entity:user:{id}`, `entity:chat:{id}`, `entity:channel:{id}`, `entity:message:{peer_id}:{id}`, `entity:peer:{username|phone}`.
   - On entity upserts, exact Redis keys are invalidated immediately.

---

### 2. Table Schemas, Column Types, and Dialect Differences

On the current `v8` branch, 13 relational tables are defined across two migration sets (`0001_schema` and `0002_backup`).

#### Migration 0001: Core Telegram Relational Model & Sync

Files:
- PostgreSQL: `/home/me/Documents/projects/MadelineProto/src/Db/migrations/0001_schema.pgsql.sql`
- SQLite: `/home/me/Documents/projects/MadelineProto/src/Db/migrations/0001_schema.sqlite.sql`

| Table Name | Primary Key | PostgreSQL Columns & Types | SQLite Columns & Types | Purpose / Key Features |
|---|---|---|---|---|
| **`accounts`** | `id` | `id` BIGINT, `api_id` BIGINT NOT NULL, `api_hash` TEXT NOT NULL, `session_blob` BYTEA, `auth_state` TEXT, `created_at` TIMESTAMPTZ, `updated_at` TIMESTAMPTZ | `id` BIGINT, `api_id` BIGINT NOT NULL, `api_hash` TEXT NOT NULL, `session_blob` BLOB, `auth_state` TEXT, `created_at` TEXT, `updated_at` TEXT | Telegram user ID of account owner (never auto-increment). Holds MTProto credentials and session blob. |
| **`users`** | `user_id` | `user_id` BIGINT, `access_hash` NUMERIC, `username` TEXT, `phone` TEXT, `first_name` TEXT, `last_name` TEXT, `photo` JSONB, `bot` BOOL, `status` JSONB, `raw` JSONB | `user_id` BIGINT, `access_hash` NUMERIC, `username` TEXT, `phone` TEXT, `first_name` TEXT, `last_name` TEXT, `photo` TEXT, `bot` INTEGER, `status` TEXT, `raw` TEXT | User details. Indexed on `username`, `phone`, `user_id`. `raw` stores the verbatim TL object. |
| **`chats`** | `id` | `id` BIGINT, `access_hash` NUMERIC, `title` TEXT, `username` TEXT, `participants_count` INT, `photo` JSONB, `raw` JSONB | `id` BIGINT, `access_hash` NUMERIC, `title` TEXT, `username` TEXT, `participants_count` INTEGER, `photo` TEXT, `raw` TEXT | Basic group chats. Indexed on `username`, `id`. |
| **`channels`** | `id` | `id` BIGINT, `access_hash` NUMERIC, `title` TEXT, `username` TEXT, `participants_count` INT, `photo` JSONB, `raw` JSONB | `id` BIGINT, `access_hash` NUMERIC, `title` TEXT, `username` TEXT, `participants_count` INTEGER, `photo` TEXT, `raw` TEXT | Supergroups and broadcast channels. Indexed on `username`, `id`. |
| **`peers`** | `peer_id` | `peer_id` BIGINT, `type` TEXT (`user`\|`chat`\|`channel`), `username` TEXT, `phone` TEXT | `peer_id` BIGINT, `type` TEXT, `username` TEXT, `phone` TEXT | Global resolution map. Unique indexes on `username` and `phone` for O(1) resolution. |
| **`messages`** | `(peer_id, id)` | `id` BIGINT, `peer_id` BIGINT, `from_id` BIGINT, `date` BIGINT, `message` TEXT, `media` JSONB, `entities` JSONB, `raw` JSONB, `deleted_at` TIMESTAMPTZ | `id` BIGINT, `peer_id` BIGINT, `from_id` BIGINT, `date` BIGINT, `message` TEXT, `media` TEXT, `entities` TEXT, `raw` TEXT, `deleted_at` INTEGER | Message storage unique per peer. Indexed on `(peer_id, id)`, `from_id`, `date`. Supports soft deletion via `deleted_at`. |
| **`dialogs`** | `(account_id, peer_id)` | `account_id` BIGINT, `peer_id` BIGINT, `top_message` BIGINT, `unread_count` INT, `pts` BIGINT | `account_id` BIGINT, `peer_id` BIGINT, `top_message` BIGINT, `unread_count` INTEGER, `pts` BIGINT | Dialog conversation list and unread/PTS tracking per logged-in account. |
| **`files`** | `(volume_id, local_id)` | `volume_id` BIGINT, `local_id` BIGINT, `file_reference` BYTEA, `type` TEXT | `volume_id` BIGINT, `local_id` BIGINT, `file_reference` BLOB, `type` TEXT | Replaces legacy `fileReferenceDb`. Stores binary `file_reference` bytes verbatim. |
| **`account_entities`** | `(account_id, entity_id)` | `account_id` BIGINT, `entity_id` BIGINT, `relationship` TEXT | `account_id` BIGINT, `entity_id` BIGINT, `relationship` TEXT | Multi-account sharing join table. Links accounts to shared users/chats/channels (`contact`, `member`, etc.). |
| **`sync_targets`** | `peer_id` | `peer_id` BIGINT, `type` TEXT NOT NULL, `history_since` TIMESTAMPTZ, `enabled` BOOLEAN NOT NULL DEFAULT TRUE | `peer_id` INTEGER, `type` TEXT NOT NULL, `history_since` INTEGER, `enabled` INTEGER NOT NULL DEFAULT 1 | Channels/chats selected for continuous live sync or backfill. Indexed on `enabled`. |
| **`fetch_jobs`** | `id` | `id` BIGSERIAL, `peer_id` BIGINT NOT NULL, `until_date` TIMESTAMPTZ, `attempts` INTEGER NOT NULL DEFAULT 0, `status` TEXT NOT NULL DEFAULT 'pending' | `id` INTEGER AUTOINCREMENT, `peer_id` INTEGER NOT NULL, `until_date` INTEGER, `attempts` INTEGER DEFAULT 0, `status` TEXT DEFAULT 'pending' | Queue tracking backfill progress. Indexed on `status`. |

---

#### Migration 0002: Telegram Backup Sinks

Files:
- PostgreSQL: `/home/me/Documents/projects/MadelineProto/src/Db/migrations/0002_backup.pgsql.sql`
- SQLite: `/home/me/Documents/projects/MadelineProto/src/Db/migrations/0002_backup.sqlite.sql`

| Table Name | Primary Key | PostgreSQL Columns & Types | SQLite Columns & Types | Purpose / Key Features |
|---|---|---|---|---|
| **`backup_buckets`** | `id` | `id` BIGSERIAL, `name` TEXT NOT NULL UNIQUE, `channel_id` BIGINT NOT NULL, `channel_title` TEXT, `bot_token` TEXT, `bot_username` TEXT, `alert_peer` TEXT, `check_interval` INT DEFAULT 900, `stale_after` INT DEFAULT 3900, `created_at` TIMESTAMPTZ DEFAULT now() | `id` INTEGER AUTOINCREMENT, `name` TEXT NOT NULL UNIQUE, `channel_id` BIGINT NOT NULL, `channel_title` TEXT, `bot_token` TEXT, `bot_username` TEXT, `alert_peer` TEXT, `check_interval` INTEGER DEFAULT 900, `stale_after` INTEGER DEFAULT 3900, `created_at` TEXT DEFAULT CURRENT_TIMESTAMP | Configures Telegram storage channels/bots used as remote backup sinks. |
| **`backup_jobs`** | `id` | `id` BIGSERIAL, `bucket_id` BIGINT NOT NULL REFERENCES backup_buckets(id), `run_at` TIMESTAMPTZ DEFAULT now(), `status` TEXT NOT NULL DEFAULT 'pending', `archive_name` TEXT, `size` BIGINT, `sha256` TEXT, `part_count` INT, `message_ids` JSONB, `last_checked_message_id` BIGINT, `completed_at` TIMESTAMPTZ, `error` TEXT | `id` INTEGER AUTOINCREMENT, `bucket_id` BIGINT NOT NULL REFERENCES backup_buckets(id), `run_at` TEXT DEFAULT CURRENT_TIMESTAMP, `status` TEXT DEFAULT 'pending', `archive_name` TEXT, `size` BIGINT, `sha256` TEXT, `part_count` INT, `message_ids` TEXT, `last_checked_message_id` BIGINT, `completed_at` TEXT, `error` TEXT | Tracks split multipart chunked archive uploads and verification state machines. Indexed on `(bucket_id, status)`. |

---

### 3. Data Persistence and Single-Source-of-Truth (SSOT) Semantics

1. **Explicit Entity IDs & No Auto-Increment for Telegram Objects**:
   - In SQLite, Telegram PKs use `BIGINT PRIMARY KEY` instead of `INTEGER PRIMARY KEY` to prevent SQLite from creating an alias to the internal `rowid` and auto-generating values.
   - All entity IDs are verbatim 64-bit Telegram user/chat/message IDs. Auto-increment (`BIGSERIAL` / `INTEGER AUTOINCREMENT`) is used strictly for internal queue/job IDs (`fetch_jobs`, `backup_buckets`, `backup_jobs`).

2. **Verbatim Fidelity with Relational Indexing**:
   - Full TL objects are stored in the `raw` column (`JSONB` on Postgres, `TEXT` on SQLite).
   - Core queryable attributes (`username`, `phone`, `first_name`, `date`, `from_id`, etc.) are extracted into typed columns with dedicated indexes.

3. **Multi-Account Entity Sharing**:
   - If two logged-in accounts share the same contact or chat, exactly one row is written to `users` or `chats`.
   - Relationships are recorded in `account_entities (account_id, entity_id, relationship)`.

4. **Cross-Account Global Message Queries**:
   - Messages are identified by `(peer_id, id)` without an account constraint.
   - `RelationalStore::getMessagesBySender(fromId)` allows searching across all chats and accounts for messages authored by a specific user.

5. **Binary Fidelity**:
   - `file_reference` in `files` and `session_blob` in `accounts` store raw binary buffers via `BYTEA` / `BLOB`.

---

### 4. Test Suites Analysis

#### Tests in `tests/Db/`:
- **`SchemaTest.php`** (`/home/me/Documents/projects/MadelineProto/tests/Db/SchemaTest.php`):
  - Validates that all 13 tables are created across both SQLite (in-memory) and PostgreSQL (gated behind `MADLINE_PG=1`).
  - Verifies that `user_id` does not auto-increment.
  - Verifies binary round-tripping of `file_reference`.
  - Asserts all required indexes exist (`users_username`, `users_phone`, `messages_date`, `peers_username`, etc.).
  - Tests migration idempotency (re-running `migrate()` multiple times).
- **`RelationalStoreTest.php`** (`/home/me/Documents/projects/MadelineProto/tests/Db/RelationalStoreTest.php`):
  - Tests user/channel upserts, `raw` JSON preservation, peer resolution by username/phone, cross-account entity sharing in `account_entities`, and cross-account `getMessagesBySender`.
- **`CachedStoreTest.php`** & **`CacheTest.php`** (`/home/me/Documents/projects/MadelineProto/tests/Db/CachedStoreTest.php`, `/home/me/Documents/projects/MadelineProto/tests/Db/CacheTest.php`):
  - Validates Redis caching, cache hit/miss behavior, TTL expiration, and exact cache key invalidation upon SQL upserts.
- **`BackupStoreTest.php`** (`/home/me/Documents/projects/MadelineProto/tests/Db/BackupStoreTest.php`):
  - Tests CRUD operations on `backup_buckets` and the `backup_jobs` state machine.
- **`PdoNormalizeTest.php`** (`/home/me/Documents/projects/MadelineProto/tests/Db/PdoNormalizeTest.php`):
  - Validates `PdoDriver::normalizeDsn` conversions from PostgreSQL URLs to PDO strings.

#### Tests in `tests/Backup/`:
- **`BackupServiceTest.php`**: Validates chunked archive backup flows and job updates in `RelationalStore`.
- **`BackupProvisionerTest.php`**: Validates creation of Telegram backup channels and BotFather bot tokens.
- **`BackupVerifierTest.php`**: Validates archive verification, staleness checking, and alert generation.
- **`FakeTelegramGateway.php`**, **`GatewayContractTest.php`**, **`SplitPlanTest.php`**, **`CliParseTest.php`**: Test multipart splitting algorithms, CLI argument parsing, and gateway contracts.

---

### 5. Evolution Across Git Branches & Migration History

Inspecting git history across `v8`, `sdd/sync`, and `sdd/backup` reveals three architectural phases:

1. **Initial Foundation (`65941f5`)**:
   - Introduced `SqlDriver`, `PdoDriver`, `Migrations`, and initial 9-table schema (`0001_schema.pgsql.sql` / `0001_schema.sqlite.sql`).
   - Gated PostgreSQL testing under `SchemaTest::testSchemaPostgres` with transaction rollback.

2. **Sync Loop & Live Feed (`sdd/sync`, `f4ed0ca`, `445d6dc`, `32fb779`)**:
   - Added `sync_targets` and `fetch_jobs` directly into `0001_schema`.
   - Refined `deleted_at` handling on `messages` to support soft-deletion preserving full row data.
   - Added `TgUpdateForwarder` and `UpdateHandler` for feeding live updates into `RelationalStore` and invalidating Redis cache.

3. **Backup Subsystem Exploration vs. Final Integration (`sdd/backup` vs `v8`)**:
   - **`sdd/backup` branch**: Explored a chunk-level deduplicating vault (`backup_sets`, `snapshots`, `backup_files`, `chunks`) with streaming sodium encryption via a standalone `BackupStore.php`.
   - **`v8` branch**: Streamlined the design into a Telegram Channel/Bot backup sink. Replaced chunk tables with `backup_buckets` and `backup_jobs` in `0002_backup.pgsql.sql` / `0002_backup.sqlite.sql` and merged CRUD directly into `RelationalStore`.
   - **Session Migration (`d225c52`, `e09f6b1`)**: Implemented `SessionMigrator` (`bin/madeline-migrate-session`) and `ApiClient` refactoring in `madeline-mcp/` to load credentials and session state directly from PostgreSQL/SQLite without local disk file locks.
