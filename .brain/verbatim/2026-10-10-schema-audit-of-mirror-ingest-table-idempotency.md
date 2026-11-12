READ-ONLY security audit in the PHP repo at /home/me/Documents/projects/teleframe.

ABSOLUTE RULES (violating any is a failure):
- NEVER edit/create/write/append/truncate/move/rename/stage/commit/revert/stash/checkout ANY file. Read-only investigation only.
- NEVER run migrations, NEVER run `php artisan *`, NEVER run composer install/update, NEVER run vendor/bin/phpunit, NEVER write to a database, NEVER make network requests.
- NEVER read or print `.env` contents or any real credential/session string (config KEYS and env var NAMES are fine, values are not).
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit code 124 is a named failure to report, never a silent retry.
- Do not touch .git except read-only git commands.
- ~25 other agent lanes are editing this tree CONCURRENTLY, so the tree is dirty and changing under you. That is expected. Do not "fix" anything, and do not report transient state as a finding.

ALSO: "[graphify] knowledge graph at graphify-out/. For focused questions, run graphify query with your question (scoped subgraph, usually much smaller than GRAPH_REPORT.md) instead of grepping raw files. Read GRAPH_REPORT.md only for broad architecture context."

QUESTION — uniqueness / idempotency of the mirror + ingest tables.

Search src/Laravel/Migrations/ and src/Schema/Generated/ exhaustively for schema declarations, and report on:

1. ANY UNIQUE index or PRIMARY KEY on a column named like `update_id`, `updateId`, `update_uid`, `hash`, `dedup`, or similar idempotency/dedup key. Quote the EXACT index declaration lines (e.g. `$table->unique('update_id')`, `$table->primary([...])`, raw `CREATE UNIQUE INDEX`, or the equivalent in generated schema/model code). If none exist for update_id, state that clearly.

2. For each mirror/ingest table (e.g. tf_messages, tf_dialogs, tf_users, tf_updates, and any other tf_* tables) — list: the exact table name, its PRIMARY KEY column(s), and every UNIQUE index, quoted exactly. State explicitly whether an INSERT of the same Telegram update twice would be idempotent (i.e. rejected or upserted) or would create duplicate rows.

3. Determine whether the DB-writing path uses upsert (`updateOrCreate`, `firstOrCreate`, `insertOrIgnore`, `upsert`, `INSERT ... ON CONFLICT`) anywhere for these tables. Quote the exact calls with file:line.

4. Note any UNIQUE constraint that exists ONLY in a migration and is ABSENT from src/Schema/Generated/ (or vice versa) — a drift between the two.

DELIVERABLE — terse, no padding. Exact quoted lines with file:line for everything. If a category has no real finding, say "no real finding" instead of padding. If you cannot establish something, say "not established" and name exactly what you searched.

I'll start by mapping the migration and generated schema surface.

No `update_id` in migrations. Let me check the runtime dedup path and the tf_updates schema.

# Findings

## 1. Unique/PK on `update_id`-like column — **NO REAL FINDING**

No `update_id` / `updateId` / `update_uid` / `dedup` column exists in any table. Searched: `grep -rnE "update_id|updateId|update_uid|dedup|->hash\(|\bhash\b" src/Laravel/Migrations/` (only comments + three non-unique `hash` columns below) and `grep -rl "update_id\|updateId\|update_uid" src/`.

`updateId` exists **only at runtime**, as a PSR-16 cache key — not a DB constraint:
- `src/Teleframe/Handler/Middleware/ReplayDedup.php:57` — `$key = self::KEY.':'.$update->accountId.':'.$update->updateId();`
- `src/Teleframe/Handler/Middleware/ReplayDedup.php:51` — `if ($update->source === 'event') { return $next($update); }` (event path is **not** deduped; relies on stored-truth PK idempotency)
- TTL default 60s (`ReplayDedup.php:30`), PSR-16 `CacheInterface`, not a DB unique index.

Non-unique `hash` columns (no index on any):
- `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php:160` — `$table->bigInteger('hash')->default(0);` (in `tf_bot_apps`, created at :152)
- `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php:22` — `$table->integer('hash');`
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:601` — `$table->bigInteger('hash');` (in `tf_messages_factcheck`, created at :589)

No raw `CREATE UNIQUE INDEX` exists anywhere in `src/` (`grep -rn "CREATE UNIQUE INDEX\|CREATE  UNIQUE" src/` → empty).

## 2. Per-table keys + idempotency

| Table | PK | UNIQUE | Repeat INSERT |
|---|---|---|---|
| `tf_updates` | `$table->primary(['account_id', 'seq', 'position']);` — `2026_09_14_200030_create_tf_updates_tables.php:45` | none | **Rejected/upserted** |
| `tf_updates_messages` | `:148` `$table->primary(['account_id', 'seq', 'position', 'message_position']);` | none | rejected/upserted |
| `tf_update_state` | `$table->primary('account_id');` — `:300` | none | rejected/upserted |
| `tf_messages` | `2026_09_14_200010_create_tf_messages_tables.php:211` `$table->primary(['account_id', 'peer_type', 'peer_id', 'id']);` | none | **Upserted** |
| `tf_messages_service` | `:239` and 40 sibling tables: `$table->primary(['account_id', 'peer_type', 'peer_id', 'id']);`; `tf_messages_restriction_reason:567` and `tf_messages_reply_markup_rows:655`: `(...,'id','position'])` | none | upserted |
| `tf_dialogs` | `2026_09_14_200004_create_tf_dialogs_tables.php:71` `$table->primary(['account_id', 'peer_type', 'peer_id']);` | none | **Upserted** |
| `tf_users` | `2026_09_14_200001_create_tf_users_tables.php:98` `$table->primary(['account_id', 'id']);` | none | **Upserted** |
| `tf_channels` | `2026_09_14_200003_create_tf_channels_tables.php:94` `$table->primary(['account_id', 'id']);` | none | upserted |
| `tf_channel_participants` | `2026_09_14_200031_create_tf_channel_participants_tables.php:83` `$table->primary(['account_id', 'channel_id', 'user_id']);` | none | upserted |
| `tg_update_routing` | none | `2026_09_14_000001_create_tg_update_routing_table.php:28` `$table->unique(['account_id', 'peer_type', 'peer_id']);` | rejected on unique |
| `tf_ingest_clues` | **NO PK AT ALL** | none | **duplicates allowed** — deliberate: `2026_10_02_000500_create_tf_ingest_clues_table.php:32` "keyed by nothing at all — it is a ledger of defects, appended, never upserted" |

Complete `$table->unique(` inventory in `src/Laravel/Migrations/` (6 hits, all listed):
```
2026_09_08_000100_create_tl_user_bindings_table.php:33:  $table->unique(['tl_user_id', 'account_id']);
2026_09_09_000201_create_telegram_accounts_table.php:35:  $table->unique(['app_id', 'label']);
2026_09_14_000001_create_tg_update_routing_table.php:28:   $table->unique(['account_id', 'peer_type', 'peer_id']);
2026_09_24_000100_create_tf_store_backup_runs_table.php:45: $table->unique(['account_id', 'object_name']);
2026_09_25_000300_create_tf_backfill_cursors_table.php:47: $table->unique(['account_id', 'peer_key']);
2026_10_04_000100_make_user_id_unsigned_unique.php:133:    $table->unique('user_id', self::UNIQUE_INDEX);
```
**None of these is on a mirror `tf_*` fact table.** Idempotency on the mirror comes from composite PKs + upsert, not from a dedup key.

Note the documented hazard of the PK-as-identity approach, `src/Teleframe/Ingest/UpdateIngestor.php:601-609`:
```
// `updateOrInsert` never raises on a key// collision — the second message's body, date and flags simply REPLACE
// the first's — so a multi-peer crawl destroyed history with no clue.
```

## 3. Upsert in the DB write path — **present**

- `src/Schema/Mirror/MirrorFactWriter.php:1435` — `$db->table($table)->upsert([$row], $primary);` (generic mirror path; conflict target = introspected real PK, `primaryKeyColumns()` at `:1447`)
- `src/Schema/Mirror/MirrorFactWriter.php:1389-1391` — replaces a TOCTOU `updateOrInsert`; conflict now resolved by the INSERT itself
- `src/Teleframe/Ingest/UpdateIngestor.php:830` — `DB::table('tf_updates')->updateOrInsert($key, $row);`
- `src/Teleframe/Ingest/UpdateIngestor.php:615-620` — `DB::table($table)->updateOrInsert(['account_id'=>…,'peer_type'=>…,'peer_id'=>…,'id'=>…], $fill);` (`tf_messages*`)
- `src/Teleframe/Ingest/UpdateIngestor.php:1151`, `:1162`, `:1172`, `:1183`, `:1189`, `:1197`, `:1210` — `updateOrInsert` on update children
- `src/Teleframe/Backfill/EloquentCursorStore.php:49` — `DB::table('tf_backfill_cursors')->updateOrInsert(`
- `src/Teleframe/Store/Index/EloquentStoreIndex.php:24`, `:62`, `:115` — `DB::table('tf_store_buckets'|'tf_store_objects'|'tf_store_media')->updateOrInsert(`
- `updateOrCreate`: `src/Laravel/Console/RoutingModeCommand.php:91`, `src/Laravel/Console/VaultAddAppCommand.php:57`, `src/Laravel/Console/VaultAddAccountCommand.php:77`, `src/Teleframe/Store/Backup/EloquentBackupRunIndex.php:28`, `src/Teleframe/Teleframe.php:164`

No `insertOrIgnore`, `INSERT ... ON CONFLICT`, or `onDuplicateKeyUpdate` anywhere in `src/`.

## 4. Drift between migrations and `src/Schema/Generated/` — **real finding**

The generated layer **does not represent unique indexes at all**, and its table metadata is empty:
- `src/Schema/Generated/schema-manifest.json` → `tables: 0`, `fk_count: 0` (`counts.tables=0`, `counts.fks=0`)
- `grep -rniE "unique" src/Schema/Generated/` returns only TL DTO names (`TlPaymentsUniqueStarGiftData`, `ChatThemeUniqueGiftData`, …) — no schema constraint
- Generated models carry a **scalar proxy** of the composite PK only, e.g. `src/Schema/Generated/Models/TlUpdate.php:39` `protected $primaryKey = 'position';` with the docblock at :33-37: *"The real key is the composite (account_id, seq, position), which the database enforces"*. Same pattern at `TfMessagesEditDate.php:39`, `TfMessagesEntities.php:39`, etc.
- `src/Schema/schema/mirror-catalog.json` has no unique index field; `tf_messages`/`tf_dialogs`/`tf_users`/`tf_chats` have `key: null`, while `tf_updates` has `key: ["seq"]`, `tf_channels` `key: ["id"]`, `tf_channel_participants` `key: ["channel_id","user_id"]`.

Consequence: the 6 `$table->unique(...)` constraints above exist **only** in migrations and are absent from `src/Schema/Generated/`. Nothing in the generated layer can detect or assert them.

## Not established
- Whether a `tf_messages` PK change between `['account_id','id']` and the current 4-column key left any migration-only variant — I did not diff the migration history across revisions; the shipped `up()` at `2026_09_14_200010_create_tf_messages_tables.php:211` is 4-column.
- Runtime behavior under real concurrent writes — no DB was touched (read-only constraint).

No commands timed out; no file was modified.
