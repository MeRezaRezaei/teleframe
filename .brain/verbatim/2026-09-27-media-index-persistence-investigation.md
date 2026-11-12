YOU ARE AN L1 AGENT. You own ONE narrow slice of a read-only code investigation and report facts. You must NOT widen scope, must NOT touch a neighbouring slice, and must NOT spawn further subagents for this slice.

REPO: /home/me/Documents/projects/teleframe (PHP package, single git repo). Read files directly; use grep/glob/read tools.

HARD CONSTRAINTS (non-negotiable):
- READ-ONLY. Do NOT create, edit, or delete any file. Do NOT run tests. Do NOT run `composer verify`. Do NOT run any write-capable git command (no add/commit/checkout/stash/reset).
- EVERY bash command MUST be bounded: `timeout -k 5 <secs> <cmd>`, with <secs> sized to the command's real expected duration. Exit 124 is a named failure you report, never a silent retry loop.
- Do not ask the user anything. Every answer you need is derivable from the code; find it and print it. If a mechanism does not exist, report the literal string `absent`.

SLICE: the media-index persistence layer that `StoreService::reclaimLocal()` depends on.

Start from these known anchors:
- `src/Teleframe/Store/StoreService.php:717` calls `$this->index->findMedia($this->accountId, $bucket, $msgId)`.
- `src/Teleframe/Store/StoreService.php:701-715` validates `$expect['bucket']` and a positive `$expect['msg_id']`.
- `src/Teleframe/Store/StoreService.php:719-729` memoizes a live remote result in `$live` and must not replace a cached local row.

Do all of this:

1. Identify what `$this->index` actually is (its concrete class/interface and where it is constructed) and report the full source of `findMedia()` and any sibling it delegates to, with `file:line` for every line you cite. State exactly what `findMedia()` returns when no row exists (null, empty array, a sentinel?) — quote the return.

2. Find `cacheMediaRow()` (or whatever the row-caching method is actually named — find the real name) and report its full source. Report: does it write to a database table, an in-memory array, a cache, or several? Is the write atomic? Does it do INSERT / UPSERT / REPLACE? Report the exact SQL or array assignment.

3. Trace ALL row mutations that reclaim depends on or triggers: the `reclaimed`/`durability`/`state`/`flags` columns, any `deleted_at`, `verified_at`, `reclaimed_at`, or equivalent. For each, report where it is written, with `file:line`.

4. CONCURRENCY: search the whole `src/` tree for every locking, transaction, CAS, atomic-swap, or claim mechanism available in this store/index layer — `lockForUpdate`, `sharedLock`, `DB::transaction`, `Cache::lock`, `->transaction(`, `SELECT ... FOR UPDATE`, compare-and-swap, an `UPDATE ... WHERE state = ?` guarded write, an atomic rename, a temp-file-then-rename. For each, report `file:line`, what it protects, and its scope. Then state explicitly, per mechanism, whether `reclaimLocal()` actually uses it. If `reclaimLocal()` takes NO lock and runs outside any transaction, say so plainly and cite the line where the read and the write are separated.

5. Report the exact persistence backend (Postgres table? Redis? file? sqlite?) for the media index, with `file:line` for the schema/migration or config that proves it.

RETURN FORMAT: a compact Markdown report, one section per numbered item above, every claim carrying a `file:line` citation. Quote short code snippets (2-8 lines) where they prove a claim. No preamble, no process summary, no offers to do more work. If something is `absent`, write `absent` on its own line with the place you looked.

I'll start by reading the anchors and locating the index dependency.

I have everything needed.

# Media-Index Persistence Layer — `reclaimLocal()` Investigation

## 1. What `$this->index` is

**Declared type:** `StoreIndexContract` (interface) — injected as constructor promoted readonly param at `src/Teleframe/Store/StoreService.php:79`.

**Interface declaration** — `src/Teleframe/Store/Index/StoreIndexContract.php:55-56`:
```php
/** @return array<string, mixed>|null */
public function findMedia(int $accountId, string $bucket, int $msgId): ?array;
```

**Two implementations:**
- `EloquentStoreIndex` — `src/Teleframe/Store/Index/EloquentStoreIndex.php:20` (`final class EloquentStoreIndex implements StoreIndexContract`)
- `MemoryStoreIndex` — `src/Teleframe/Store/Index/MemoryStoreIndex.php:12` (in-memory arrays, no DB)

**Where it is constructed** — `src/Laravel/Providers/TeleframeServiceProvider.php:614-618`:
```php
$this->app->bind(TstoreCommand::INDEX_KEY, static function (): StoreIndexContract {
    return class_exists('Illuminate\Support\Facades\Schema') && Schema::hasTable('tf_store_buckets')
        ? new EloquentStoreIndex
        : new MemoryStoreIndex;
});
```
Selected at **resolve time**, not boot: a non-transactional `Schema::hasTable` probe decides the class. Bound as a `bind` (new instance per resolve), key `teleclient.tstore.index` (`src/Laravel/Console/TstoreCommand.php:45`), and injected into `StoreService` at `src/Laravel/Providers/TeleframeServiceProvider.php:755` (`index: $app->make(TstoreCommand::INDEX_KEY)`).

**`findMedia()` — full source, `EloquentStoreIndex` (`src/Teleframe/Store/Index/EloquentStoreIndex.php:121-130`):**
```php
public function findMedia(int $accountId, string $bucket, int $msgId): ?array
{
    $row = DB::table('tf_store_media')
        ->where('account_id', $accountId)
        ->where('bucket', $bucket)
        ->where('msg_id', $msgId)
        ->first();

    return $row === null ? null : (array) $row;
}
```

**`findMedia()` — full source, `MemoryStoreIndex` (`src/Teleframe/Store/Index/MemoryStoreIndex.php:86-89`):**
```php
public function findMedia(int $accountId, string $bucket, int $msgId): ?array
{
    return $this->media[$accountId][$bucket][$msgId] ?? null;
}
```

**What it returns when no row exists:** literal `null` — a bare null, **not** an empty array and **not** a sentinel. Both impls return `null` and `reclaimLocal()` branches on exactly that (`StoreService.php:721` `$row === null`, `:730` `if ($row === null)`). Eloquent's `->first()` on a missing row yields `null` (`EloquentStoreIndex.php:127`), cast through the ternary at `:129`.

**Sibling it delegates to:** `findMedia()` delegates to nothing. Both impls are terminal leaves. One level *above* it, `StoreService::remoteMediaRow()` (`StoreService.php:1083-1097`) is the remote-sibling resolver that `publishByReference()` uses (`StoreService.php:488`) but `reclaimLocal()` deliberately does **not** — `reclaimLocal()` calls `$this->tier->durableMediaFor()` directly (`StoreService.php:721`, `:783`) because it additionally needs the content hash.

**No sibling `findMedia` override / no cache layer:** the `HotCacheContract` port (`src/Teleframe/Store/Cache/HotCacheContract.php`) is a **chunk-byte** cache, not a media-row cache — `StoreService.php:1499/1515` put/get chunk `wire`/`plain` bytes keyed by `(bucket, sha256, chunk n)`; no `tf_store_media` data flows through it. A media row is read from the DB (or RAM) on every call, with no memoization between calls.

## 2. The row-caching method: `cacheMediaRow()`

**Real name:** `cacheMediaRow` — `src/Teleframe/Store/StoreService.php:1106-1114`:
```php
private function cacheMediaRow(string $bucket, int $msgId, array $row): void
{
    $this->index->upsertMedia(
        $this->accountId,
        $bucket,
        $msgId,
        $row + ['indexed_at_unix' => ($this->now)()],
    );
}
```

Callers: `StoreService.php:813` (inside `reclaimLocal`) and `StoreService.php:1094` (inside `remoteMediaRow`).

**What it writes to:** the `tf_store_media` SQL table (via `EloquentStoreIndex`), or the nested PHP array `$this->media[$accountId][$bucket][$msgId]` (via `MemoryStoreIndex`). **One** store per index implementation — it does not write to a cache, a file, or Redis. The `$row + [...]` union operator means a `$row` already carrying `indexed_at_unix` wins over the clock (LHS-biased), so the supplied value is **not** overwritten.

**Exact SQL shape** — `src/Teleframe/Store/Index/EloquentStoreIndex.php:113-119`:
```php
public function upsertMedia(int $accountId, string $bucket, int $msgId, array $row): void
{
    DB::table('tf_store_media')->updateOrInsert(
        ['account_id' => $accountId, 'bucket' => $bucket, 'msg_id' => $msgId],
        $row,
    );
}
```

**INSERT / UPSERT / REPLACE:** `updateOrInsert` — an **upsert**, keyed on the composite natural key `(account_id, bucket, msg_id)`, which is the table's actual `PRIMARY KEY` (`src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:65`).

**Is the write atomic?** **No — not at the Laravel-builder level, and the docblock does not claim otherwise.** `Query\Builder::updateOrInsert()` is a **check-then-act pair**, not one statement: it issues a `SELECT` for the natural key, then either `INSERT` or `UPDATE` as a second round trip. There is no `ON CONFLICT`/`ON DUPLICATE KEY`, no wrapping transaction, and no row lock. Two concurrent writers on the same key can both observe "not exists" and both INSERT, producing a unique-constraint violation on the second — the DB aborts that writer rather than silently merging, so the failure mode is a raised exception propagating out of `reclaimLocal()`, not a lost update. Note the memory impl diverges: `MemoryStoreIndex.php:78-84` performs a **whole-row array assignment** (`$this->media[$accountId][$bucket][$msgId] = $row;`) that is atomic within a single PHP process, and it also back-fills `account_id`/`bucket`/`msg_id` into `$row` (`MemoryStoreIndex.php:80-82`) — keys the Eloquent version gets from the where-clause instead.

## 3. Row mutations reclaim depends on / triggers

**The complete `tf_store_media` column set** — `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:52-70`:
```php
$table->unsignedBigInteger('account_id');
$table->string('bucket', 255);
$table->bigInteger('msg_id');
$table->string('media_type', 32);
$table->bigInteger('doc_id');
$table->bigInteger('access_hash');
$table->text('file_reference');
$table->bigInteger('size');
$table->string('mime', 191);
$table->string('content_sha256', 64)->nullable();
$table->integer('indexed_at_unix');

$table->primary(['account_id', 'bucket', 'msg_id']);
```

**Writers of `tf_store_media` (all four, exhaustive):**

| Writer | `file:line` | Which columns it sets |
| --- | --- | --- |
| `cacheMediaRow()` → `upsertMedia` | `StoreService.php:1106` → `:1108` | remote-derived `media_type/doc_id/access_hash/file_reference/size/mime` (`TelegramTier.php:293-303`) + `indexed_at_unix` (`StoreService.php:1112`); **`content_sha256` absent from the payload** |
| `indexDataChannel()` | `StoreService.php:440-452` | all seven, `content_sha256 => null` (`:450`) |
| `archiveMessageMedia()` | `StoreService.php:959-970` | all seven, `content_sha256 => null` (`:968`) |
| `UpdateStoredTstoreListener::indexMessage()` | `src/Laravel/Realtime/UpdateStoredTstoreListener.php:89-99` | all seven, but `doc_id/access_hash/file_reference/size/mime` are **`0`/`''` placeholders** (`:92-95`) — presence row only |

**`content_sha256` is the load-bearing column, and the column that gates reclaim.** `reclaimLocal()` reads it at `StoreService.php:826` (`$declared = self::contentHash($row['content_sha256'] ?? null)`), cross-checks it against the caller's `expect` (`:824-830`), and — if neither the row nor the remote supplies one — refuses with `REASON_NO_CONTENT_PROOF` (`:832-839`). **No writer in the list ever sets a non-null `content_sha256` into `tf_store_media`**: the three in-module writers pass literal `null`, and `cacheMediaRow()`'s `$row` comes from `TelegramTier::mediaRowFromDocument()` (`TelegramTier.php:293-303`), which **has no `content_sha256` key at all** — the hash lives beside the row in the return array (`TelegramTier.php:208-209`, `'content_sha256' => hash('sha256', $bytes)`), and `cacheMediaRow` never lifts it in. This is the asymmetry `StoreService.php:880-898`'s docblock describes: a live-update-authored row can never authorise a delete, and only the *in-call* `$contentHash` from `durableMediaFor()` can.

**`indexed_at_unix`** — the only column that records *when* a row was written. Written at `StoreService.php:1112`, `:450`, `:969`, `UpdateStoredTstoreListener.php:98`. **It is never read by `reclaimLocal()`** — no staleness/age check on the row exists; the only freshness gate is the live remote consult at `StoreService.php:783-807`.

**`reclaimed` / `durability` / `state` / `flags` columns on the media index:**
```
absent
```
Looked in: `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:52-70` (the create), the two later `tf_store_*` migrations (`2026_09_24_000100_create_tf_store_backup_runs_table.php`, `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` — neither touches `tf_store_media`), and `src/Teleframe/Store/Index/Models/TfStoreMedia.php:26-32` (casts: `msg_id`, `doc_id`, `access_hash`, `size`, `indexed_at_unix` only). `flags`/`durability` hits elsewhere in `src/` are unrelated (TL wire codec `src/Core/MTProto/TL/TLEncoder.php:19`; Passport `passport_verified_at` at `src/Teleframe/Identity/TlUserBinding.php:123`).

**`deleted_at` / `verified_at` / `reclaimed_at` / soft deletes on the media index:**
```
absent
```
Looked in: the migration's `up()` (`:21-71`) and `down()` (`:73-78`) — no soft-delete column, no `deleted_at`, and `deleteMedia()` (`EloquentStoreIndex.php:142-149`) issues a **hard** `->delete()`. `TfStoreMedia` declares no `SoftDeletes` trait (`TfStoreMedia.php:16-24`).

**Critical: `reclaimLocal()` writes NO state of its own.** Its only persistence effect is the `cacheMediaRow()` call at `StoreService.php:813` — a write of the *remote's* row, not a record that a reclaim happened. The success/failure of the reclaim lives purely in the returned `ReclaimOutcome` value object (`StoreService.php:895-898`), which is never persisted. There is **no reclaim audit trail** anywhere: nothing records that `$path` was deleted under which hash, at which time.

## 4. Concurrency mechanisms in this layer

**`lockForUpdate` / `sharedLock` (row locks):**
```
absent
```
Looked in: the whole `src/` tree and the whole `tests/` tree (`grep -rn "lockForUpdate\|sharedLock" src/ tests/`) — **zero hits anywhere in the package.** The media index has no pessimistic row lock of any kind.

**`DB::transaction` / `->transaction(` / `beginTransaction` in the store+index layer:**
```
absent
```
Looked in: `src/Teleframe/Store/**` (all 30 files), `src/Laravel/Store/**`, `src/Laravel/Realtime/UpdateStoredTstoreListener.php`, `src/Laravel/Console/TstoreCommand.php`. The only two `DB::transaction` calls in the entire package are in a **different subsystem** — `src/Teleframe/Ingest/UpdateIngestor.php:189` and `:207`, which wrap the ingest write, not the store index.

**`Cache::lock`:**
```
absent
```
Looked in: `src/Teleframe/Store/**`, `src/Laravel/Store/**`, `src/Laravel/Realtime/UpdateStoredTstoreListener.php`. The one `Cache::lock` in the package is unrelated — `src/Laravel/Http/Controllers/Dashboard/PassportController.php:285`.

**`SELECT ... FOR UPDATE` / advisory locks:**
```
absent (for the media index)
```
Looked in: `src/` for `FOR UPDATE` and `advisory`. The only advisory-lock mechanism in the package is `IdentityLock` — `src/Teleframe/Ingest/IdentityLock.php:48-51`, `select pg_advisory_xact_lock(hashtext(?))`, gated on `getDriverName() === 'pgsql'`. It is an **Ingest** lock for identity/upsert dedup, scoped to the ingest transaction; the store index never touches it. (Worth flagging: this proves the package *has* a Postgres advisory-lock mechanism available and deliberately confines it to Ingest — the store index chose nothing.)

**Compare-and-swap / guarded `UPDATE ... WHERE state = ?`:**
```
absent
```
Looked in: `src/Teleframe/Store/**` for `compareAndSwap`, `atomic`, `CAS`. No CAS exists. Every write is a blind full-row overwrite keyed only on the natural key (`EloquentStoreIndex.php:115-118`) — no generation counter, no version column, no `WHERE content_sha256 = ?` guard. Last writer wins unconditionally.

**Atomic rename / temp-file-then-rename:**
```
absent
```
Looked in: `src/Teleframe/Store/**` and `src/Laravel/Store/**` for `rename(`, `tmpfile`, `.tmp`. `tempnam` appears at `StoreService.php:1267` (object materialization) and `Store/Backup/DumpWorkspace.php:87`, but **no `rename()` call exists in the store tree** — the temp-then-rename discipline is used nowhere here, including the reclaim path.

**Flock / mutex / semaphore:**
```
absent
```
Looked in: `src/Teleframe/Store/**`, `src/Laravel/Store/**` for `flock`, `semaphore`, `Mutex`, `->lock(`. Zero hits.

**Does `reclaimLocal()` use any of these?** **No — none, and it runs outside any transaction.** Stated plainly:

- **Read separated from write.** The read is `src/Teleframe/Store/StoreService.php:717`:
  ```php
  $row = $this->index->findMedia($this->accountId, $bucket, $msgId);
  ```
  The only write is `src/Teleframe/Store/StoreService.php:813`:
  ```php
  $this->cacheMediaRow($bucket, $msgId, $live['row']);
  ```
  **96 lines and a full Telegram download apart** (`:717` → `:813`), with the remote walk (`$this->tier->durableMediaFor()`, `:783`) and a whole-file `hash()` in between. Between the read at `:717` and the destructive act at `:892` (`$deleted = (bool) $unlink($disk, $path, $expected);`) there is no lock, no transaction, and no re-read of the row. The row read at `:717` is never re-consulted; the two local-hash reads (`:851` and the deliberate TOCTOU re-hash at `:880`) close the *file*-replacement window only, and the docblock at `:882-886` states outright that the final hop cannot be closed: *"It cannot catch a replacement made BY the deleter."*
- **The read is unguarded and non-repeatable.** `findMedia()` is a bare `SELECT ... LIMIT 1` (`EloquentStoreIndex.php:123-127`) with no `FOR UPDATE` and no `lockForUpdate()`, so a concurrent `archiveMessageMedia()` or `UpdateStoredTstoreListener` upsert can land between the read and the delete with no detection.
- **The write at `:813` is a blind, unguarded upsert** (see item 2) racing the same writers at `StoreService.php:440`, `:959`, and `UpdateStoredTstoreListener.php:89` — all four hit the same composite primary key with no arbitration.
- **The one real interleaving hazard the code itself does close:** the `$live` memo. `reclaimLocal()` memoises the remote result (`:721-724`, reused at `:783`) so a row resolved from the remote is not walked twice, and the comment at `:719-722` is explicit that `$live` *"is NEVER allowed to stand in for a cached local row."* The `$row === null` gate at `:721` and the identity re-check `self::sameReference($row, $live['row'])` at `:801` are the two guards that keep a remote-resolved row from silently authoringising a local delete.

**Net:** the media index is an **optimistic, lock-free, last-writer-wins** table, and `reclaimLocal()` is a **read-verify-delete with no mutual exclusion**. Its correctness rests entirely on content-hash comparison (`:824-866`) and a pre-deleter re-hash (`:880-886`), not on any concurrency control. A TOCTOU window exists between the hash confirmation at `:851-866` and the `unlink` at `:892` in which a concurrent writer can change the `tf_store_media` row — and the code acknowledges the residual window rather than closing it.

## 5. Persistence backend for the media index

**Backend: a relational SQL table — `tf_store_media` — on the host application's default Laravel DB connection.** Not Redis, not a file, not sqlite-only.

Schema proof — `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:52-70` (quoted in item 3), with the composite `PRIMARY KEY` at `:65` and a cascading FK to `tf_store_buckets` at `:66-69`. The migration is **driver-agnostic** — plain `Schema::create()`/`Blueprint` with no `$table->engine(...)`, no `getConnection()`, and no driver branch anywhere in the file (verified: zero matches for `getConnection`/`$connection`).

Access proof — `src/Teleframe/Store/Index/EloquentStoreIndex.php:115`, `:123`, `:134`, `:144` all call `DB::table('tf_store_media')` **with no connection argument**, i.e. the default connection. `use Illuminate\Support\Facades\DB;` at `EloquentStoreIndex.php:7`.

**Which driver in practice:** the shipped truth track is **PostgreSQL**. `tests/Pg/StoreTfTablesPgTest.php:32-35` runs the index against real Postgres, and its docblock (`:11-16`) states the two-track arrangement: *"SQLite runs the same suite in the main matrix; this is the pg truth check."* Postgres-specific features are already relied on elsewhere in the package — `IdentityLock.php:48-51` branches on `getDriverName() === 'pgsql'` for `pg_advisory_xact_lock`, which the media index does not use. Per `AGENTS.md`, the Postgres truth track is gated locally as `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` (unix-socket peer auth) and is **not** part of CI.

**Runtime selection caveat:** the backend is chosen by a **live table-existence probe, not by config** — `src/Laravel/Providers/TeleframeServiceProvider.php:614-618` binds `EloquentStoreIndex` only if `Schema::hasTable('tf_store_buckets')` succeeds, else silently falls back to `MemoryStoreIndex` (process-local arrays, zero persistence). The `teleframe.tstore` config block (`src/Laravel/config/teleframe.php:500-628`) has **no key selecting the index backend** — `reference_policy` is at `:628`, chunk `cache` driver at `:503`, neither of which governs the media index. A host that has not run the migration, or that resolves the binding before the table exists, gets a **silently non-persistent** media index with no warning.
