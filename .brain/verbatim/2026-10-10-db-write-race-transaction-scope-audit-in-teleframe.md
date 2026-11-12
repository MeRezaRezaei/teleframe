You are L3, a READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

ABSOLUTE RULES (violating these fails the lane):
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. READ ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a named failure — report it, do not loop on it.
- Do NOT run the full test suite or phpstan.

YOUR SLICE: DB write races and transaction scope, tree-wide.

TASK A — DB write races. ENUMERATE every `updateOrInsert`, `upsert`, `firstOrCreate`, `updateOrCreate`, `firstOrNew`, `insertOrIgnore`, `->exists? ` then write, `SELECT ... ` then `INSERT`, count-then-set sequences in `src/`. For EACH site report:
  - file:line
  - is the read-then-write inside a DB::transaction / DB::connection()->transaction?  yes/no
  - is there a UNIQUE constraint or unique index backing the row identity? Look at `src/Laravel/Migrations/**` and `src/Schema/schema/mirror-shape.json` and any `->unique()` calls. yes/no/which index
  - VERDICT: safe (unique constraint catches the second writer / atomic SQL), or RACY (two writers both miss the read and both insert / both write), or SAFE-BY-ACCIDENT (race exists but the schema makes the outcome benign, e.g. last-writer-wins on an idempotent value)
  - For every RACY one, TWO concrete interleavings (A and B) showing the duplicate/corruption, plus the exact table and columns.

TASK B — Transaction scope violations. Find EVERY `DB::transaction` / `DB::connection(...)->transaction` / `beginTransaction` closure in `src/` and check:
  - Does the closure perform NETWORK I/O while holding row locks? (HTTP client calls, Guzzle, Telegram RPC via the MTProto client, Centrifugo/websocket publish, S3/object-store upload, Redis blocking ops, sleep/usleep, queue dispatch to a remote broker). Prior waves already found a Centrifugo publish inside an open transaction — find ALL such sites, not just that one.
  - Is the transaction opened on one connection but the writes issued on a DIFFERENT connection (e.g. DB::connection('mysql') in the transaction but the model uses the default, or a different DB::connection() call inside)? That silently voids the transaction.
  - Nested transaction savepoint behaviour: DB::transaction inside DB::transaction — does the inner one commit the outer prematurely?
  - For each: TWO interleavings (A and B) — what another writer does while the network call is in flight, and what the resulting state is.

Severity: CRITICAL (duplicate rows, lost data, torn transaction, deadlock), HIGH (duplicate work / lost update under normal concurrency), MEDIUM (only under retry/duplicate delivery), LOW (theoretical).

CONFIDENCE with an explicit refutation attempt for each. REFUTE suspicions where you can.

RETURN: numbered findings (severity, file:line, defect, interleaving A, interleaving B, confidence + refutation), then a COVERAGE TABLE of every updateOrInsert/upsert/firstOrCreate/updateOrCreate site with columns (file:line | in-transaction y/n | unique-index y/n | verdict), and a second coverage table of every DB::transaction site with (file:line | network-io-inside y/n | cross-connection y/n). Then "RULES OUT".

I'll start by mapping the write sites and transaction boundaries.

READ-ONLY lane complete. No files touched, no migrations, no `artisan teleframe:*`, no DB writes. Every command bounded with `timeout -k 5`; no exit-124.

# FINDINGS

---

## F1 — CRITICAL — `src/Laravel/MirrorIngesterFactory.php:117` — the whole `UpdateStored` event dispatch runs **inside** the open transaction

**Defect.** `$db->transaction(static function (…) { … $ingester->ingest(…) … })` wraps `MirrorUpdateIngester::ingest()` (`src/Teleframe/Ingest/MirrorUpdateIngester.php:83`), which at line 83–86 calls `$this->gateway->emit(...)` → `RoutingEventGateway::emit()` (`src/Teleframe/Ingest/RoutingEventGateway.php:67`) → `$this->events?->dispatch(new UpdateStored($model, $accountId))`. Three listeners are registered in `TeleframeServiceProvider.php:995/1001/1009`:

1. `UpdateStoredHandler` → `UpdateDispatcher::dispatch()` → **arbitrary host handler code** (this package's documented handler surface: Telegram RPC, S3, HTTP).
2. `UpdateStoredCentrifugoListener::invoke()` → `HttpCentrifugoBridge::publish()` → `phpcent\Client::publish()` = **blocking HTTP POST to the Centrifugo API**.
3. `UpdateStoredTstoreListener::invoke()` → `EloquentStoreIndex::upsertMedia()` (`src/Teleframe/Store/Index/EloquentStoreIndex.php:115`).

Also inside the closure: `SelfOriginatedClassifier::classify()` does a PSR-16 `get()` (Redis round-trip, `SelfOriginatedClassifier.php:87`) and `UpdateRouter::mode()` reads the Redis-2 routing cache (`UpdateRoutingCache.php:66` publishes too).

**This is not "the one Centrifugo site" — it is the whole dispatch.** The `UpdateIngestor` path (`UpdateIngestor.php:445` and `:475`) deliberately dispatches `UpdateStored` **after** `DB::transaction()` returns. The two ingest surfaces disagree about exactly this, and the bus takes the wrong one (`IngestConsumer.php:464` → `$this->mirrorIngester(...)` is the default wiring; the `UpdateIngestor` branch is the fallback).

**Interleaving A (phantom publish + lost mirror rows).** Table `tf_messages`, key `(account_id, peer_type, peer_id, id)`.
- T0 — Bus worker A: `BEGIN`; `MirrorFactWriter::placeRow()` upserts `(acct=7, peer=3, 55)` and commits the statement (X row lock held).
- T1 — A: `inserted > 0` → `emit()` → Centrifugo HTTP POST leaves the process. The connection is idle-in-transaction holding the row lock; the timeout is the Centrifugo client's connect+read timeout (seconds to tens of seconds).
- T2 — `teleframe:backfill` worker B: `UpdateIngestor::ingest()` for the same message → `updateOrInsert` → SELECT finds nothing (B's snapshot predates A's uncommitted row) → INSERT → **blocks** on A's X lock.
- T3 — A's Centrifugo POST returns; the `UpdateStoredHandler` handler throws (a real outcome — `UpdateDispatcher::dispatch()` **rethrows**, `UpdateDispatcher.php:172`); it propagates out of the closure; `DB::transaction()` **ROLLBACKS**.
- T4 — B unblocks and inserts. Net state: every connected browser was already told message55 exists on channel `account:7:updates`, and the row was rolled back. B additionally burned its whole `innodb_lock_wait_timeout` (50 s default) waiting.

**Interleaving B (duplicate work, self-inflicted).** `IngestConsumer::RECLAIM_IDLE_MS` is 60 s (`IngestConsumer.php:345`).
- T0 — Bus worker A claims bus entry E and enters the transaction; the Centrifugo publish is slow (Centrifugo under load, 90 s).
- T1 — At T+60 s worker B's `XAUTOCLAIM` (same call site) steals E and dispatches it into a **second** transaction on the same rows. B blocks on A's locks.
- T2 — A commits. B proceeds, `upsert` converges on the primary key (no duplicate rows) — but B's `MirrorUpdateIngester::ingest()` still sees `inserted > 0` and emits `UpdateStored` a second time.
- Net state: one Telegram update → two Centrifugo publishes, two full app-handler invocations, two `tf_store_media` writes. The `Upsert` makes it *converge*, not *idempotent*.

**Confidence: HIGH.** Directly readable from the three files; the listener registration is in the provider I read.
**Refutation attempt:** *"the listeners catch everything, so nothing escapes."* Refuted — `UpdateStoredCentrifugoListener` catches `Throwable` around **its own** publish only (`UpdateStoredCentrifugoListener.php:44`), and `UpdateStoredHandler` does not catch at all; `UpdateDispatcher::dispatch()` rethrows by design. Also refuted the narrower claim *"only Centrifugo is in there"* — listener 1 (arbitrary handler code) and listener 3 (a `tf_store_media` upsert) are in the same boundary, and listener 3 takes the row lock that listener 2 then holds across the HTTP call.

---

## F2 — CRITICAL — `src/Teleframe/Ingest/UpdateIngestor.php:615, 830, 1151, 1162, 1172, 1183, 1189, 1197, 1210` — `updateOrInsert()` is a time-of-check/time-of-use pair inside `DB::transaction`, and every key **does** have a primary key

**Defect.** `updateOrInsert()` issues a **non-locking** `SELECT count(*)`, decides `$exists`, then takes a **locking** `UPDATE` or `INSERT`. `UpdateIngestor::writeMessage()` runs inside the `DB::transaction` opened at `UpdateIngestor.php:443`.

This is **exactly the defect that was measured and fixed in the sibling writer** — `src/Schema/Mirror/MirrorFactWriter.php:1391-1435` documents the TOC-TOU pair with a live log (`Duplicate entry '1724372757-5633995061' for key 'tf_users.PRIMARY'`, 39 pages stored / 10 discarded) and replaced `updateOrInsert` with one atomic `upsert()` at line 1435. **`UpdateIngestor` was never given the same treatment.** The two writers write the *same* tables (`tf_messages`, `tf_messages_service`) and run in *different processes*.

Keys and backing constraints (all real, none missing):
- `UpdateIngestor.php:615` → `tf_messages` / `tf_messages_service`, key `(account_id, peer_type, peer_id, id)`; `PRIMARY` at `2026_09_14_200010_create_tf_messages_tables.php:211` and every sibling table in that file.
- `UpdateIngestor.php:830` → `tf_updates`, key `(account_id, seq, position)`; `PRIMARY` at `2026_09_14_200030_create_tf_updates_tables.php:44`.
- `:1151`, `:1162`, `:1183`, `:1189`, `:1197`, `:1210` → `tf_updates_pts`/`_qts`/`_date`/`_message`/`_status`/`_action`, `PRIMARY (account_id, seq, position)`.
- `:1172` → `tf_updates_messages`, `PRIMARY (account_id, seq, position, message_position)` (migration line 148).

So the PK exists — which is exactly why the **second** writer's INSERT does not silently corrupt; it **raises**, and `UpdateIngestor` has **no `try`/`catch` anywhere in the class** (grep for `catch|Throwable` in that file returns zero hits).

**Interleaving A (batch loss).** Table `tf_messages`, columns `account_id=7, peer_type=3, peer_id=-1001234, id=55, message, date, …`.
- T0 — Backfill worker A: `BEGIN` (MySQL REPEATABLE READ / Postgres READ COMMITTED). `updateOrInsert` → `SELECT … WHERE account_id=7 AND peer_type=3 AND peer_id=-1001234 AND id=55` → **0 rows**.
- T1 — Daemon bus worker B delivers `updateEditMessage` for the same dialog/message; `MirrorFactWriter::placeRow()` `upsert()` runs and **commits** at T1.
- T2 — A's `INSERT` reaches the table → `Duplicate entry '7-3--1001234-55' for key 'tf_messages.PRIMARY'` (MySQL 1062) / `23505` (Postgres). Uncaught.
- T3 — The exception leaves `writeMessage()` → `ingestImpl()` → `DB::transaction` **rolls back the entire enclosing page**. For a `messages.messages` envelope (`TeleframeServiceProvider.php:333`) that is **every message in the fetched batch**, not just message 55. For a nested message inside `writeUpdate()` it is additionally the `tf_updates` fact row plus all 17 `tf_updates_*` children.
- T4 — `BackfillCommand.php:757-760` records `ingestFailures`; the run reports a failed batch. Every other message in that page was already fetched and is now discarded.

**Interleaving B (poison-pill replay).** The bus is at-least-once and `MirrorFactWriter.php:1274-1279` documents `XAUTOCLAIM` at 60 s and `replayDeadLetter()`.
- T0 — Worker A begins the transaction and is descheduled (GC pause / container CPU throttle) for >60 s after its `SELECT` returned 0.
- T1 — Worker B `XAUTOCLAIM`s the same entry, writes the row, commits.
- T2 — A resumes and INSERTs → duplicate key → rollback → the entry stays pending and is retried → **retries forever** until `strike()` reaches the retry cap, then dead-letters a message that is *already correctly stored*. `replayDeadLetter()` re-publishes it; the same collision recurs. `IngestConsumer.php:475` comments *"the mirror ingest is idempotent because `MirrorFactWriter::write()` converges on the table's real primary key via `updateOrInsert`"* — that comment is **stale**: it names `updateOrInsert`, but `MirrorFactWriter` now uses `upsert` (`MirrorFactWriter.php:1435`). The claim was true for `MirrorFactWriter` and is false for `UpdateIngestor`.

**Confidence: HIGH** on the mechanism (documented with a measured log in the sibling file), **MEDIUM-HIGH** on reachability (requires two concurrent writers on one account: daemon + backfill, or two daemons, or the ingest-gate process `IngestGateCommand.php:97` alongside either).
**Refutation attempt:** *"`updateOrInsert` is a single call, so it is atomic."* Refuted by the vendor source path the sibling file itself cites (`Builder.php:4411`, a select followed by an insert/update) and by the measured duplicate-key log quoted in `MirrorFactWriter.php:1391-1410`. Second refutation attempt: *"`UpdateIngestor` only runs in the backfill process, which is single-writer."* Refuted: it is wired as `DaemonCommand`'s fallback route at `IngestConsumer.php:471` (`$this->client->ingest(...)`) whenever `mirrorIngester` is null, and `TeleframeClient`/`Teleclient.php:40` exposes `ingest()` publicly — a host may bind it while `teleframe:backfill` runs.

---

## F3 — HIGH — `src/Laravel/Realtime/UpdateStoredTstoreListener.php:96` → `EloquentStoreIndex.php:115` — a **presence** row overwrites the **full-identity** media row with zeros

**Defect.** Two writers, same natural key `tf_store_media (account_id, bucket, msg_id)` (PK per `2026_09_20_000100_create_tf_store_tables.php:65`):

| Writer | Columns written |
|---|---|
| `StoreService.php:447 / 984 / 1133` (reconcile walk, raw bus path) | full `doc_id`, `access_hash`, `file_reference`, `size`, `mime` |
| `UpdateStoredTstoreListener.php:96-105` | `doc_id => 0, access_hash => 0, file_reference => '', size => 0, mime => ''` |

`EloquentStoreIndex::upsertMedia()` is `DB::table(...)->updateOrInsert($key, $row)` — it overwrites **every column present in `$row`**, and `$row` carries all seven **including the explicit zeros**. The model's `$guarded = []` is irrelevant (query builder, not Eloquent). The listener's own docblock states the intent — *"the history reconcile walk … overwrite[s] the row with exact Telegram-native values on the same natural key"* — and never states the reverse hazard. On the bus path this listener also runs **inside** F1's transaction.

**Interleaving A (silent identity loss).**
- T0 — `teleframe:tstore index` reconcile writes `(7,'data1',55)` with `doc_id=8891234, access_hash=99887766, file_reference='BAADAg…', size=9182734, mime='application/pdf'`, commits.
- T1 — The same message is re-delivered on the bus (at-least-once / `XAUTOCLAIM` / `replayDeadLetter`). `UpdateStored` → `UpdateStoredTstoreListener` → `upsertMedia()` with all-zero identity.
- T2 — Row now reads `doc_id=0, access_hash=0, file_reference='', size=0, mime=''`.
- Net state: the row the download/resolve path reads says the media has no identity — the file is unfetchable, with no error and no clue. It stays wrong until the *next* full reconcile walk.

**Interleaving B (cursor-position version).** Same thing with the two writers swapped (`tstore index` runs on a cron, bus is continuous): the surviving value is whichever committed last, so the row oscillates between full identity and zeros for as long as both run. Any read landing in the zero window fails.

**Confidence: HIGH.**
**Refutation attempt:** *"`updateOrInsert`'s update arm only touches columns in `$row`, and the listener's `$row` is the *intended* value."* It is the intended value **at that moment** — the listener is explicitly a "promptness optimization" that has no access to the document identity. The defect is that it is a **full-row overwrite**, not a partial one. Second refutation: *"`indexSearchRow`'s pattern shows presence rows are safe."* No — `indexSearchRow` writes a different table and never writes a degraded identity over a good one. Third refutation: *"`MediaType::Document` is always right."* Irrelevant; the loss is in the six identity columns.

---

## F4 — HIGH — `src/Teleframe/Backfill/EloquentCursorStore.php:29-52` — unguarded read-modify-write; the cursor **rewinds** and the dead-letter ledger resets

**Defect.** `upsertCursor()` performs `findCursor()` (line 38, a plain non-locking `SELECT`) → computes `min($stored, $incoming)` in PHP (lines 44-49) → `updateOrInsert()` (line 49). **No `lockForUpdate()`, no `DB::transaction()`, no atomic SQL expression.** The table does have `UNIQUE (account_id, peer_key)` (`2026_09_25_000300_create_tf_backfill_cursors_table.php:47`) — so duplicates cannot occur; the loss is a **lost update**, which the unique index does nothing to prevent.

The `min()` makes the intent monotonic but the *implementation* is not: the min is computed against a **stale read**, and the `$stored === 0` arm is a full reset.

**Interleaving A (cursor rewind).** Table `tf_backfill_cursors`, columns `account_id=7, peer_key='3:-1001234', offset_id, attempts, status`.
- T0 — Run #1 `SELECT offset_id FROM tf_backfill_cursors WHERE account_id=7 AND peer_key='3:-1001234'` → **no row** → `$stored = 0`.
- T1 — Run #2 (a second `teleframe:backfill` process, or a re-run after a crash left one alive) does the same `SELECT` → **no row** → `$stored = 0`.
- T2 — Run #1 computes `max(0, 5000) = 5000`, `updateOrInsert` → `offset_id = 5000`.
- T3 — Run #2 computes `max(0, 2000) = 2000`, `updateOrInsert` → `offset_id = 2000`.
- Net state: the cursor **rewound 3000 message ids**. The next run re-crawls 3000 messages it already has — flood-wait budget burned, `BackfillWorker.php:196` sleeps in1 s chunks against it.

**Interleaving B (dead-letter ledger erased → infinite retry).** No insert race needed — pure lost update on the `min`.
- T0 — Cursor row is `{offset_id: 2000, attempts: 5, status: 'dead'}`. Two runs both `SELECT` it.
- T1 — Run A computes `min(2000, 5000) = 2000, attempts: 5, status: dead`; writes.
- T2 — Run B computed from its own snapshot: `min(2000, 100) = 100, attempts: 5, status: active` — writes **after** A.
- Net state (i): progress rewound 1900 ids. Net state (ii): if B's snapshot was the pre-`dead` `{attempts: 4}` and A was the run that pushed it to 5, B writes `attempts: 4, status: active` — the `FetchQueue::MAX_ATTEMPTS` ledger that `BackfillCommand.php:806` depends on is rolled back one step, and the peer is retried instead of dead-lettered. Repeated concurrent runs keep it alive indefinitely.

**Confidence: HIGH** (read-modify-write with no lock and no transaction, in a file with no `lockForUpdate` anywhere).
**Refutation attempt:** *"`min()` is monotonic, so the worst case is re-work, not corruption."* The rewind is exactly the re-work case and it is real, but `attempts`/`status` are **not** monotonic and are overwritten unconditionally at lines 50-52 — that is the part that turns wasted work into a livelock. Second refutation: *"the UNIQUE index prevents a double row."* It does; it does not prevent a lost update. Third refutation: *"one backfill per account is enforced."* No such guard exists in the code I read; `BackfillCommand` seeds from `cursorsFor()` (line 690s) and there is no advisory lock or `IdentityLock` on the peer key (`IdentityLock` is never called from any `src/` file — its only references are its own definition and `tests/`).

---

## F5 — HIGH (Postgres) — `src/Teleframe/Ingest/MessageSearchIndexer.php:409 + 426` — delete-then-insert on `tf_message_search`, unguarded on the `UpdateIngestor` side

**Defect.** `index()` is `DELETE WHERE account_id/peer_type/peer_id/id` then `INSERT` of N token rows. Two callers, both inside transactions: `UpdateIngestor.php:629` (inside `DB::transaction` at :443) and `MirrorFactWriter::indexSearchRow()` at :1251 (inside `$db->transaction` at `MirrorIngesterFactory.php:117` / `MirrorChunkSync.php:63`). PK is `(account_id, token, peer_type, peer_id, id)` (`2026_09_29_000300_create_tf_message_search_table.php`, `tf_message_search_pk`), plus the supporting `tf_message_search_message_idx (account_id, peer_type, peer_id, id)`.

- **MySQL/InnoDB REPEATABLE READ: SAFE-BY-LOCKING.** The `DELETE` is a locking current read over `tf_message_search_message_idx` and takes next-key locks, so the two writers serialize; B's `DELETE` runs after A commits and removes A's tokens. Net state is correct.
- **Postgres READ COMMITTED (the shipped `postgres:17` track): RACY.** `DELETE` takes **no gap lock**. Both `DELETE`s match 0 rows, both proceed to `INSERT`, and the token sets overlap.

**Interleaving A (Postgres duplicate key kills the page).**
- T0 — Bus worker A (`MirrorFactWriter`) indexes `(7, 3, -1001234, 55)`: `DELETE` → 0 rows; `INSERT` of 41 token rows, uncommitted.
- T1 — Backfill worker B (`UpdateIngestor::writeMessage`) indexes the same message: `DELETE` → **0 rows** (A uncommitted), no lock taken; `INSERT` of 41 rows.
- T2 — B raises `duplicate key value violates unique constraint "tf_message_search_pk"` on the first shared token (any common word).
- T3 — `MessageSearchIndexer::index()` has **no try/catch**; the raise escapes `writeMessage()` → `DB::transaction` **rolls back the whole `messages.messages` page** (F2 interleaving A's blast radius, reached through a different door).

**Interleaving B (silent index/message divergence).**
- T0 — A's `INSERT`s succeed and A commits; A holds a complete token set.
- T1 — B's `DELETE` (now non-blocking) removes all 41 of A's rows; B's `INSERT` then **fails** on the PK.
- T2 — `MirrorFactWriter`'s catch (`MirrorFactWriter.php:1260`) files `tf_message_search: token index write failed for message 55` into `unmappedClues` and **commits anyway**.
- Net state: `tf_messages` holds the message (from both writers), `tf_message_search` holds **zero** tokens for it, and the message is permanently unfindable by search until the `ReindexSearchCommand` walk runs. The clue is the only evidence and it lives in a table, not a log.

**Confidence: HIGH on Postgres, LOW on MySQL.**
**Refutation attempt:** *"`MessageSearchIndexer` is derived and rebuildable, so a raise is harmless."* Refuted — the raise is not contained by the indexer, it propagates through `UpdateIngestor` and takes the whole page with it (interleaving A). Second refutation: *"the `message_idx` serializes it everywhere."* Refuted for Postgres: that index gives the `DELETE` a **plan**, not a **lock**; Postgres has no gap locks under READ COMMITTED. Third refutation: *"the two callers never run at once."* Refuted — daemon (`MirrorIngesterFactory`) and backfill (`UpdateIngestor`) are separate processes writing the same message table, and the bus is explicitly at-least-once.

---

# TASK A — COVERAGE TABLE (write sites)

| file:line | in-transaction y/n | unique-index y/n | verdict |
|---|---|---|---|
| `Schema/Mirror/MirrorFactWriter.php:1435` (`upsert`) | y (`MirrorIngesterFactory:117`, `MirrorChunkSync:63`) | y — introspected PRIMARY, 36/36 mirror tables | **SAFE** — one atomic statement |
| `Schema/Mirror/MirrorFactWriter.php:1390` (bare-`insert` fallback when PK un-introspectable) | y | y, but unenforced by that path | **RACY** (already documented in-file at :399-410) — MEDIUM, needs a restricted catalog grant |
| `Ingest/UpdateIngestor.php:615` (`tf_messages`/`tf_messages_service`) | **y** (`DB::transaction` :443) | **y** — `PRIMARY(account_id,peer_type,peer_id,id)` | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:830` (`tf_updates`) | **y** | **y** — `PRIMARY(account_id,seq,position)` | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1151` (`UPDATE_SCALAR_CHILDREN` loop) | **y** | **y** — `PRIMARY(account_id,seq,position)` | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1162` (`UPDATE_PEER_CHILDREN` loop) | **y** | **y** | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1172` (`tf_updates_messages`) | **y** | **y** — `+message_position` | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1183` (`tf_updates_message`, object branch) | **y** | **y** | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1189` (`tf_updates_message`, string branch) | **y** | **y** | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1197` (`tf_updates_status`) | **y** | **y** | **RACY** → F2 |
| `Ingest/UpdateIngestor.php:1210` (`tf_updates_action`) | **y** | **y** | **RACY** → F2 |
| `Ingest/MessageSearchIndexer.php:409+426` (delete-then-insert, called from `UpdateIngestor:629`) | **y** | **y** — `tf_message_search_pk` | **RACY on PG / SAFE on MySQL** → F5 |
| `Schema/Mirror/MirrorFactWriter.php:1251` (same indexer, mirror side) | **y** | **y** | **RACY on PG, but contained** — caught → clue; **RACY → whole page on the UpdateIngestor side** → F5 |
| `Backfill/EloquentCursorStore.php:38→49` (read→min→write) | **n** | **y** — `UNIQUE(account_id,peer_key)` | **RACY (lost update)** → F4 |
| `Store/Index/EloquentStoreIndex.php:24` (`tf_store_buckets`) | n | **y** — `PRIMARY(account_id,bucket)` | **RACY**, MEDIUM — TOC-TOU → duplicate-key raise; last-writer-wins on idempotent values is otherwise benign |
| `Store/Index/EloquentStoreIndex.php:62` (`tf_store_objects`) | n | **y** — `PRIMARY(account_id,bucket,name)` | **RACY**, MEDIUM — same; `chunks`/`metadata` are whole-value, last-writer-wins |
| `Store/Index/EloquentStoreIndex.php:115` (`tf_store_media`) | n (and **inside** `MirrorIngesterFactory:117` when reached via the listener) | **y** — `PRIMARY(account_id,bucket,msg_id)` | **RACY + degraded-overwrite** → F3 |
| `Store/Backup/EloquentBackupRunIndex.php:28` (`updateOrCreate`) | n | **y** — `UNIQUE(account_id,object_name)` | **RACY**, MEDIUM — idempotent re-runs, last-writer-wins benign |
| `Laravel/Console/RoutingModeCommand.php:91` | n | **y** — `UNIQUE(account_id,peer_type,peer_id)` | **RACY**, LOW — CLI, single operator; the catch at :100 already handles it |
| `Teleframe/Teleframe.php:164` (`updateOrCreate` routing rule) | n | **y** — same UNIQUE | **RACY**, MEDIUM — `catch (\Throwable)` swallows a duplicate-key raise identically to "table not migrated", so the write is a **silent no-op** |
| `Laravel/Console/VaultAddAppCommand.php:57` | n | **y** — `UNIQUE(label)` (`2026_09_09_000200:22`) | **RACY**, LOW — CLI |
| `Laravel/Console/VaultAddAccountCommand.php:77` | n | **y** — `UNIQUE(app_id,label)` (`2026_09_09_000201:35`) | **RACY**, LOW — CLI |
| `Ingest/AccountRouteSeeder.php:58` (`exists()` → `insert`) | n | **y** — `UNIQUE(account_id,peer_type,peer_id)` | **RACY but caught**, LOW-MEDIUM — the unique raises, `catch (\Exception)` returns `0`, and **`$this->cache?->refresh()` is never reached** (it is after the try), so the hot routing cache is left stale for that account |
| `Laravel/Http/Controllers/Dashboard/AppsController.php:52` (`exists()` → create) | n | **y** — `UNIQUE(label)` | **RACY**, LOW |
| `Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:291` (`exists()` loop → create) | n | **y** | **RACY**, LOW — the uniqueness makes the label loop terminate |
| `Laravel/Models/TfIngestClue.php:137` (plain `insert`) | n (deliberately, in `finally`) | surrogate `id`, no unique | **SAFE** — append-only ledger |
| `Ingest/RouteIdempotency.php:153` | — | — | **RULED OUT** — read-only `exists()`; the `tl_route_*` tables are retired |
| `Laravel/Console/BackfillCommand.php:526` | — | — | **RULED OUT** — read-only peer classifier, no write |
| `Laravel/Console/CluesCommand.php:277` | — | — | **RULED OUT** — report `count()`, no write |
| `Ingest/MessageSearchIndexer.php:558` (`do…while ($batch->count() === …)`) | — | — | **RULED OUT** — pagination termination, not a count-then-set |

# TASK B — COVERAGE TABLE (transaction sites)

| file:line | network-io inside | cross-connection | notes |
|---|---|---|---|
| `Teleframe/Ingest/UpdateIngestor.php:443` (`DB::transaction(ingestImpl)`) | **NO** — `UpdateStored` is dispatched at :445, **after** the closure returns | **NO** | Correct by design. Contaminated by F2 (raise → page rollback) and F5. |
| `Teleframe/Ingest/UpdateIngestor.php:461` (`DB::transaction` batch) | **NO** — dispatch loop at :474-476, after | **NO** | Same blast radius as :443, wider (whole batch). |
| `Laravel/MirrorIngesterFactory.php:117` (`$db->transaction`) | **YES** — `UpdateStored` → 3 listeners: arbitrary host handlers, **Centrifugo HTTP POST**, Redis PSR-16 reads | **NO** | **F1 — CRITICAL** |
| `Laravel/MirrorIngesterFactory.php:237` (`$db->transaction`, result route) | **NO** — `MirrorResultIngester::ingest()` writes only, no dispatch | **NO** | Reads/writes all on the captured `$db`. Safe. |
| `Teleframe/Ingest/MirrorChunkSync.php:63` (`$db->transaction`) | **NO** — `$fetcher->getState()` / `getDifference()` run at :55-56, **before** the boundary | **NO** | Correctly ordered. Suspected-then-refuted. |

**Nested-savepoint question, answered:** there is **no** `DB::transaction` nested inside another in `src/`. And the general concern is unfounded anyway — Laravel's `Connection::transaction()` increments `$transactions` and issues `SAVEPOINT` on the inner call, so an inner `DB::transaction` **cannot** commit the outer prematurely. Nothing to fix here.

**Cross-connection question, answered:** every write goes through the same `DB::connection()` / `DB::table()` default that opens the transaction, and `MirrorIngesterFactory` explicitly resolves `$db` once (`:78`) and threads it (the docblock at :75-77 is correct). I found **no** cross-connection write. *(Residual, config-dependent, LOW: this holds because `DB::transaction()` and `DB::table()` both resolve the same default connection; it would break if a host ever rebinds `DatabaseManager::extend` to hand out different PDOs per call. Not a defect in this repo.)*

# RULES OUT

1. **`MirrorChunkSync.php:63` — network I/O inside the transaction.** `getState()`/`getDifference()` are at lines 55-56, *before* the boundary. Refuted.
2. **Nested transaction committing the outer prematurely.** No nesting exists in `src/`, and Laravel uses savepoints regardless. Refuted.
3. **Cross-connection voiding a transaction.** All five sites use the default connection for both the boundary and the writes. Refuted.
4. **`MirrorFactWriter.php:1435` — the TOC-TOU race.** Already fixed: single atomic `upsert()` on the introspected primary key, with a measured 36/36-table proof and a `getIndexes()` measurement in-file. Refuted for the covered-key path (the *uncovered-key fallback at :1390 is **not** refuted — see coverage table).
5. **`RouteIdempotency.php:153`, `BackfillCommand.php:526`, `CluesCommand.php:277`, `MessageSearchIndexer.php:558`.** All read-only or pure pagination; none is a read-then-write.
6. **`IngestConsumer.php:475`'s "idempotent because `updateOrInsert`" claim.** The *mirror* half is true (now `upsert`); the `UpdateIngestor` half is false. Not ruled out — it is the F2 blast radius. Flagging it as a doc-drift defect in its own right: the comment names a call the file no longer makes.
7. **`Ingest/IdentityLock.php` as a mitigation.** Never called from any `src/` file — only from `tests/`. It provides no protection for F2, F4, or F5.
8. **AMQP/S3/Redis-blocking I/O inside a transaction.** Every `sleep()`/`usleep()`/AMQP `publish()`/S3 `put()` I located is in `NotifyServiceProvider`, `StoreService`, `Backup`, `RateLimitPolicy`, `DaemonCommand`, `UpdatePollerService`, or `StreamSocket` — none reachable from a `DB::transaction` closure.
