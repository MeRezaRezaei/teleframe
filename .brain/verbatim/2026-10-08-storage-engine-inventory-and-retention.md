READ-ONLY inventory task. Repo: /home/me/Documents/projects/teleframe (branch main, dirty tree — do NOT edit, stage, or commit anything).

You are an L2 research agent. You owe EXACTLY this: a factual inventory of which storage engines this codebase uses and what each one holds, with file:line evidence. You must NOT propose designs, must NOT write or edit any file, must NOT run migrations, must NOT fix anything. Another agent owns the design answer; you own only the facts.

Every shell command must be bounded: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration (10-30s is right for reads). If a command exits 124, that is a named failure — report it, do not silently retry in a loop.

Investigate and report on:
1. Every distinct persistence engine in play: Postgres (the "truth" track), MySQL (the CI/verify track), SQLite, Redis (the bus `tg:stream:updates` + group `teleclient`), object storage (S3/media store), the encrypted Backup vault, and anything else. For each: what exact data lives there, and the code that writes it (file:line).
2. The write path for Telegram updates: start at `src/Teleframe/Ingest/` and `src/Laravel/Services/` — how an incoming MTProto update becomes (a) a Redis stream entry and (b) Postgres rows. Name the classes and the file:line where the split happens. Is the raw update JSON retained anywhere after ingest, or is only the decomposed mirror kept? This single fact decides the "archive" question, so find it precisely and quote the code.
3. `src/Teleframe/Backfill/`, `src/Teleframe/Store/`, `src/Teleframe/Backup/`, `src/Laravel/Console/TstoreCommand.php`, and `src/Laravel/Realtime/UpdateStoredTstoreListener.php`: what each retains and for how long (look for TTL, retention, pruning, dead-letter handling in `src/Teleframe/Bus/`).
4. `src/Schema/schema/mirror-catalog.json` and `src/Schema/schema/mirror-shape.json`: how many tables, and what the "mirror" model is structurally (one row per Telegram object? one row per constructor? fact tables?). Give the table count and describe the shape rule in one paragraph.
5. Which engine is declared authoritative in code and docs for what (grep for 'truth', 'authoritative', 'Pg', 'pgsql' in src/ and docs/).

Return a structured report: engine-by-engine table (engine, what it stores, read/write file:line, retention), then the raw-update-retention verdict with the exact quoted code lines that prove it, then the mirror-shape summary. Every claim needs a file:line. If something is genuinely undeterminable from the code, say "UNDETERMINED" and name what you looked at — do not guess.

Investigation complete. All reads were bounded `timeout -k 5` calls; nothing was edited, staged, or committed. No command exited 124.

# Storage Engine Inventory — Teleframe

## 1. Engine-by-engine table

| Engine | What it stores | Read/write file:line | Retention |
|---|---|---|---|
| **Postgres** ("truth" track) | Full NF5 mirror: 261 `tf_*` tables + `telegram_accounts`/`telegram_apps`/`tg_update_routing`/`tf_routes` app tables. Writes via `DB::table(...)->updateOrInsert` and `MirrorFactWriter::write()` | `src/Teleframe/Ingest/UpdateIngestor.php:607` (message upsert), `:815` (update upsert), `src/Schema/Mirror/MirrorFactWriter.php:638` (`write()`), `src/Teleframe/Bus/IngestConsumer.php:471` (`$this->client->ingest(...)`) | **Unbounded / forever.** No TTL sweep exists: `src/Teleframe/Ingest/TtlJanitor.php:24-29` — `TTL_TABLES` is an explicitly empty array |
| **MySQL 8.4** (CI verify track) | Nothing at runtime. `tests/MySql/` proves the same shipped DDL migrates + FK-enforces on InnoDB | `phpunit.xml.dist:41-45`; `.gitlab-ci.yml:578` (`mysql-tests:`), service `mysql:8.4` at `:606-608`; `tests/MySql/MySqlTestCase.php` | n/a (test-only) |
| **SQLite** (fast lane) | Nothing at runtime. In-memory capsule executing the shipped migrations; FK enforcement OFF by default | `tests/Store/ShippedStoreSchema.php:99` (`'driver' => 'sqlite', 'database' => ':memory:'`), `:56` | n/a (test-only) |
| **Redis** | (a) `tg:stream:updates` raw-update fan-in; (b) `tg:stream:dead-letter`; (c) `tg:bus:routes` route hash; (d) `tg:bus:strikes`; (e) `tg:routing:rules:{account}` hot routing cache; (f) `tg:pts:{account}` + `tg:pts:{account}:channels` watermarks; (g) `tg:dedup:{account}`; (h) `tg:bus:reload` pub/sub | write: `src/Teleframe/Bus/RedisStreamSink.php:43` (`xadd`), `IngestConsumer.php:577` (DL), `:452` (route forward); `src/Teleframe/Ingest/UpdateRoutingCache.php:59,66`; `src/Teleframe/Ingest/PtsWatermark.php:56,72`; `src/Teleframe/Bus/UpdateDedup.php:41-42`; `src/Teleframe/Bus/RouteTable.php:43` | Updates stream: ~50,000 entries (`RedisStreamSink.php:31`). DL: 10,000 (`IngestConsumer.php:89`). Routing cache: none (deleted, not expired — `UpdateRoutingCache.php:46`). Pts watermark: 30 days (`PtsWatermark.php:16`). Dedup: 1 hour (`UpdateDedup.php:20`). Strikes: 1 h (`IngestConsumer.php:77`) |
| **Postgres/MySQL via `pg_dump`/`mysqldump` → vault** | Whole-DB SQL dumps | `src/Teleframe/Store/Backup/PostgresDumper.php`, `MysqlDumper.php`, `DatabaseTarget.php:38-44` (`'mysql'\|'pgsql'`), driven by `TstoreCommand.php:479-489` | Staleness bound only, 24 h default: `src/Laravel/Console/BackupCommand.php:49` |
| **Telegram channels (TStore)** | Encrypted object store — file chunks as force-file documents named by content hash + `TFSTORE1:` manifest text messages | `src/Teleframe/Store/StoreService.php` (orchestrator, `put()`/`get()`); `src/Teleframe/Store/ChunkPlanner.php`; registry/bucket rows → `tf_store_*` in Postgres | Chunk GC only, opt-in: `src/Teleframe/Backup/Pruner.php:47` (`prune()`); `Pruner.php:30` defines "chunk-shaped" as 64 lowercase hex |
| **Telegram channels (Backup vault)** | Encrypted backup sets — content-addressed chunks + AEAD-sealed manifest text messages (`TBMANIFEST1:`) | `src/Teleframe/Backup/TelegramVault.php:41-48`, `:281` (generation rollback tripwire), `BackupRunner.php` | Latest manifest wins; older generations' chunks pruned (`Pruner`). Manifest `generation` monotonic, `TelegramVault.php:41` |
| **S3/MinIO** | Two roles: (a) TStore **hot cache** of fetched chunks at `<bucket>/<sha>/<part>`; (b) **durable backup tier** (`teleframe:backup --driver=s3`) | `src/Laravel/Store/MinioHotCache.php:13`; `src/Laravel/Store/S3DurableVault.php:39-45` (object layout); gateway `src/Laravel/Store/AwsSdkS3Gateway.php` | Hot cache: TTL + LRU, `cache_ttl_seconds` default **600 s**, `cache_max_bytes` 64 MiB (`src/Laravel/config/teleframe.php:584-585`, `EvictionPolicy.php:34`). Durable S3 backup: **forever** (no prune path found) |
| **RabbitMQ** (opt-in) | `tstore.upload` queued upload jobs; DLQ `tstore.upload.dl` | `src/Teleframe/Store/Queue/AmqpUploadQueue.php`, `src/Laravel/config/teleframe.php:606` (`'amqp'`); dead-letter described `docs/store.md:57-60` | Max 3 attempts (`AmqpUploadQueue::MAX_ATTEMPTS`) then DLQ |
| **Temporal** (opt-in) | Schedule definitions only — no payload data | `src/Laravel/config/teleframe.php:654-658`; `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` | n/a |
| **Centrifugo** | Realtime **publish** target, not storage — `account:{id}:updates` channel | `src/Teleframe/Realtime/CentrifugoBridge.php:14-18`; listener `src/Laravel/Realtime/UpdateStoredCentrifugoListener.php` | n/a |
| **Filesystem temp** | DB dump spool (seekable tempfile, never a live pipe); materialized upload sources | `src/Teleframe/Store/Backup/PostgresDumper.php:11-14`; `StoreService.php` queue path (unlinked only after successful upload, `docs/store.md:60`) | Unlinked after use |

## 2. Raw-update retention verdict: **the raw update JSON is NOT retained after ingest**

The split point is `IngestConsumer::handleEntry()` at `src/Teleframe/Bus/IngestConsumer.php:464-478`:

```php
if ($this->mirrorIngester !== null) {
    ($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);
} else {
    $root = $this->client->ingest($entry['update'], $entry['account_id']);
```

The whole raw payload lives in Redis only until ack (`IngestConsumer.php:506`) plus the ~50k trim (`RedisStreamSink.php:31`). After the mirror write, only decomposed columns persist. Three independent proofs:

**(a) The legacy JSONB column is explicitly gone.** `src/Teleframe/Ingest/UpdateIngestor.php:28-31`:
```
 * Phase C re-pointed the write path off the legacy contract (constructor_id
 * FK, tl_data JSONB, extracted legacy columns, generated Tl* models) onto the
 * curated dial ... No tl_data, no constructor_id, no timestamps.
```
The generator that used to emit `tl_data` JSONB (`src/Schema/Generator/MigrationGenerator.php:119`) is not on the shipped path.

**(b) `tf_updates` — the update fact log — has exactly four columns, none of them the payload.** `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:40-46`:
```php
Schema::create('tf_updates', function (Blueprint $table) {
    $table->unsignedBigInteger('account_id');
    $table->integer('seq');
    $table->smallInteger('position');
    $table->string('constructor', 64);
    $table->primary(['account_id', 'seq', 'position']);
```
The migration header (`:25-26`) states the design rule: *"Optional flag-gated fields become 1:1 child tables (zero nullable, **zero JSON**)"*.

**(c) The write statement carries no payload column.** `src/Teleframe/Ingest/UpdateIngestor.php:815`:
```php
DB::table('tf_updates')->updateOrInsert($key, [...$key, 'constructor' => $ctor]);
```

I scanned all 261 tables in `mirror-shape.json` for any column matching `raw|payload|blob|body|json`. Two hits, both scalar fields of a Telegram constructor, not whole-update blobs:
- `tf_messages_service_action.payload` (`text`) — a payments/invoice ctor scalar (`src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:161`)
- `tf_stars_transactions_bot_payload.bot_payload` (`text`) — "the `flags.7?bytes` payload stored as lowercase hex" (`src/Teleframe/Mirror/Models/TfStarsTransactionBotPayload.php:12`)

**Where raw payloads DO survive, bounded:**
- Redis update stream, ~50k entries (`RedisStreamSink.php:31`, `docs/bus.md:38-42`: *"Postgres is the truth — do not treat the stream as update history"*)
- Redis dead-letter stream, 10k (`IngestConsumer.php:89`) — original fields verbatim, plus `reason`/`error` tags (`:570-578`)
- Route-forwarded target streams, same ~50k trim (`IngestConsumer.php:452`)
- `Handler\Update` computes a sha1 over the raw array for a deterministic id but stores only a minimal identity row: `src/Teleframe/Handler/Update.php:105-106` — *"The array stays a MINIMAL identity row, never the raw payload"*

Note one unbounded raw-JSON retention surface I did not find a bound for: `RouteIdempotency::keyFor()` (`src/Teleframe/Ingest/RouteIdempotency.php:68-79`) builds sorted-params JSON as a dedup key — but `UpdateIngestor.php:475` says *"dedup (RouteIdempotency) is gone with the `tl_route_*` tables"*, and the referenced migration `2026_08_28_000013_create_tf_routes_table.php` does not exist in `src/Laravel/Migrations/` (57 files, none matching). That path is **UNDETERMINED** — I looked at the migration directory listing and `UpdateIngestor.php:475`, and the off-dial migration the class still points at (`RouteIdempotency.php:48`) is absent from the tree.

## 3. Backfill / Store / Backup / Tstore retention detail

- **Backfill** (`src/Teleframe/Backfill/`) retains no data of its own — it is a pure quota-sliced fetch loop (`BackfillWorker.php:14-16`: "no amqp, no event loop, no redis"). Its only persistent artifact is the resume cursor in `tf_backfill_cursors` (`account_id, peer_key, offset_id, attempts, status, reason`), written by `EloquentCursorStore::upsertCursor()` at `src/Teleframe/Backfill/EloquentCursorStore.php:28` via query-builder upsert (composite key, `EloquentCursorStore.php:14-17`). Cursor keeps the **minimum** offset (rewind guard, `:38-42`). **Forever** — no prune.
- **Store** (`src/Teleframe/Store/`) retains `tf_store_buckets`, `tf_store_objects`, `tf_store_media` in Postgres (`src/Teleframe/Store/Index/EloquentStoreIndex.php:113-115`) and the bytes in Telegram channels. `tf_store_media` is a presence/identity index only — `archiveMessageMedia()` deliberately writes `content_sha256 => null` (`StoreService.php:990`) because it "has not, and structurally cannot" see the bytes (`StoreService.php:944-950`). Bytes retention = the channel's own history; GC only via `Pruner`.
- **Backup** (`src/Teleframe/Backup/`) — chunks + sealed manifest in a Telegram channel; `Pruner.php` GCs chunks absent from the newest manifest. A generation whose chunks a prune deleted **cannot** be restored (`BackupCommand.php:387`). Manifest auth is from the set passphrase, never the channel access hash (`TelegramVault.php:36-40`).
- **`TstoreCommand.php`** — a thin multi-action CLI over all of the above (`ACTIONS` at `:59`). `backup` action dumps the host DB to a channel (`:479-489`); run retention rows live in `tf_store_backup_runs` (`EloquentBackupRunIndex::deleteRun()` at `:68`).
- **`UpdateStoredTstoreListener.php`** — writes **no** durable rows of its own; it upserts `tf_store_media` presence rows (`:44-56`) and is explicitly a **rebuildable projection**: *"the mirror is the source of truth, this is a projection"* (`:30-32`).

## 4. Mirror shape

**Table count.** `mirror-shape.json` declares **261 tables** at `_provenance` (both engines agree: `sqlite_tables: 261`, `mysql_tables: 261`, `mysql_columns: 2032`, `sqlite_columns: 2032`, `foreign_keys: 467`, `engines_agree_on_foreign_key_graph: true`). Note the file is **dirty in your tree**: HEAD records 264 (`git show HEAD:src/Schema/schema/mirror-shape.json`), the working copy records 261, and `git diff --stat` shows 209 lines removed. Separately, `mirror-catalog.json` has **39 entries** at HEAD 35 — those are the *root* declarations (one per TL type family), not tables; the child tables are derived. `mirror-catalog.json` declares 30 direct children for `tf_messages` and 17 for `tf_updates`.

**The shape rule.** The mirror is **not** one-row-per-object and **not** one-row-per-constructor: it is a **normalized fact-table tree**, one row per *(Telegram object, occurrence)* — identity is a composite key of `account_id` + the Telegram object's own natural key + `position` for vectors, and every nested object/vector is promoted to its own fact table joined by real FKs. Concretely (`src/Schema/Mirror/MirrorTableResolver.php:548-560`): a TL type's constructor set is *union-decomposed* into one child table where `flags.N?true` params become `BOOLEAN NOT NULL DEFAULT FALSE`, scalar params become `NOT NULL` columns fed sentinel defaults when the current variant lacks them, `Peer` params expand into `{p}_type`/`{p}_id` column pairs, object params become nested 1:1 fact tables, and `Vector` params become nested 1:N fact tables carrying a `position` column; a real `constructor` TEXT column discriminates the stored variant **only when the type has more than one constructor** (`$constructor = count($ctors) > 1 ? 'constructor' : ''`, `:593`). Bare `flags`/`flags2` bitmasks are dropped. Recursion is bounded by an ancestor-stack guard — a type already on the current chain is dropped and the data stays in the parent (`MirrorTableResolver.php:568-573`) — and `input*` client-envelope constructors are never mirrored (`:578-582`). Writes are `updateOrInsert` on the table's **real, introspected** primary key, which is why `tf_messages` is keyed `(account_id, peer_type, peer_id, id)` and not `(account_id, id)` — Telegram numbers messages per chat, and the old 2-column key silently overwrote 80.98% of a real account's history (`src/Teleframe/Ingest/UpdateIngestor.php:590-604`). Fact existence equals row existence: a key's children are purged and rewritten fresh on every write (`UpdateIngestor.php:818-821`).

## 5. Which engine is declared authoritative

| Claim | Where | Verdict |
|---|---|---|
| "P1 Postgres truth" | `docs/ingest.md:7,10`; `docs/ingest.md:144` — *"Postgres (the production truth)"* | Postgres declared production truth in docs |
| "P2 Postgres truth" | `docs/bus.md:11`, `:42` — *"Postgres is the truth — do not treat the stream as update history"* | Postgres |
| MySQL = "truth track" | Plan **title** `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md:1`; `:16` "Tech Stack" lists all three with MySQL as "the new gate engine"; operator intent quoted `:29` — *"we should have use mysql database in advanced in uint tests"* | **Conflict.** MySQL is the *proof/gate* engine, not the runtime truth engine. The plan itself says so (`:16`), and `.gitlab-ci.yml:590-594` says the same: *"The MySQL truth track is the one the operator cares about most"* — the name is the source of the ambiguity, not a claim of runtime authority |
| SQLite | `docs/ingest.md:141` — "Logic tests run on in-memory sqlite"; `MirrorShape.php:26-31` — SQLite cannot see type disagreement | Explicitly **not** authoritative |
| Redis | `UpdateRouter.php:24` — "DB is source of truth, Redis holds the hot-reloaded cache"; `UpdateRoutingCache.php:22` — "DB (tg_update_routing) stays the source of truth" | Explicitly **not** authoritative |
| Mirror vs projections | `MirrorUpdateIngester.php:22-23` — facts "ALWAYS stored — the first half of absolute truth"; `UpdateStoredTstoreListener.php:30-32` — "the mirror is the source of truth, this is a projection" | Mirror is authoritative |
| DB vs remote tier | `StoreService.php:34` — under `ReferencePolicy::coldRemoteAuthoritative()` the remote becomes authoritative, but `:36-38` records the **default stays `retainLocal()`** | Configurable, local-by-default |

One thing worth flagging to whoever owns the design: `IngestConsumer.php:28-29` still describes the no-mirror path as *"Teleclient::ingest into **P2 JSONB truth** (BC)"*, which contradicts `UpdateIngestor.php:28-31`'s "No tl_data" — the docblock is stale relative to the code it describes.
