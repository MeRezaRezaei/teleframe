L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: PERFORMANCE, SCALABILITY AND RESOURCE EXHAUSTION — the "will this fall over at scale" lane.

HUNT:
1. N+1 queries: every loop containing an Eloquent/query call that hydrates a model or issues a SELECT per iteration. Report file:line and the loop. Distinguish a genuine N+1 from a bounded batch.
2. Unbounded memory: any collection accumulated without a cap — `->get()` on a table that grows without bound, an in-memory array of rows/updates/tokens/chunks, a string built by repeated concatenation in a loop. Note the docs already say `tf_messages` is "the largest table a real host owns, growing without bound" and `tf_message_search` is one row PER TOKEN per message — quantify the multiplier if you can.
3. Missing/inefficient indexes: for the queries that matter (the per-message upsert path, the search lookup, the presence read, the cursor read), check the declared indexes actually cover the WHERE + ORDER BY. Look for a query whose leading WHERE column is not the index's leading column.
4. Full-table scans forced by a non-sargable predicate: a LIKE '%x%' , a function applied to an indexed column (DATE(), LOWER(), COALESCE), a cast of an indexed column, or an implicit type conversion (string vs int) that disables an index on the indexed side.
5. Connection/socket exhaustion: any place a stream/socket is opened per iteration or per request without a close in a finally. Prior waves found EncryptedConnection has NO __destruct. Find every other class holding a resource with no destructor and no guaranteed release.
6. Blocking inside a request/loop: a synchronous network call (HTTP, Telegram RPC, S3) inside a DB transaction or inside a hot loop with no timeout. Prior wave found HttpCentrifugoBridge sets NO curl timeout — find every OTHER outbound HTTP client construction and check for connect/read timeouts.
7. Algorithmic waste: O(n^2) patterns — an array_search/array_keys/in_array inside a loop over the same array, a repeated json_decode of the same payload, a `strpos` on a huge blob, re-reading a file per iteration.
8. Queue/consumer throughput: batch sizes, whether a failure of one item forces the whole batch to be retried (a poison item stalling a batch forever).

METHOD: quantify where you can (rows touched per message, bytes per message, calls per request). Report only reachable defects. REFUTE each suspicion.

You MAY nest children (L3, depth cap 5) — split query/index | memory/batching | socket/timeout/resource. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, the scale at which it bites, confidence+refutation) PLUS a table of every outbound HTTP client construction with timeout yes/no. Then "RULES OUT".

I'll start by orienting in the codebase before fanning out.

Orientation done. Dispatching three L3 children on collision-free slices.

Children dispatched. While they run, I'll build the index inventory myself so I can independently check their index verdicts when they report.

Confirmed a lead. Let me verify it and poll the children.

Important lead: a generator emits `tf_messages` indexes. Let me check whether those ever get applied.

Confirmed a genuine index gap independently. Continuing my own check while children run.

All children still working. Let me verify the sargability claim on the username search myself.

The docblock self-documents this. Let me confirm whether the child table even has a username index, and check reachability.

Slice B returned with a high-severity claim. Let me verify it independently while polling the others.

Slice C returned. Verifying its main claim independently while waiting on slice A.

Confirmed F1 independently. Polling slice A.

Confirmed slice B's Finding 2 independently. Polling slice A.

My independent index finding is solid: `tf_messages` has exactly one index — its PK `(account_id, peer_type, peer_id, id)` — and no `(account_id, id)` index anywhere.

That query is fully covered by the PK. Continuing to wait for slice A.

All three slices in. Verifying slice A's top finding — the one I haven't personally checked.

All three children returned terminal. I independently verified the load-bearing claims (index inventory, `handleEntry` routed branch, `AwsSdkS3Gateway::client()`, `EloquentStoreIndex::listObjects()`, the `tf_messages` PK definition). Report follows.

---

# PERFORMANCE / SCALABILITY / RESOURCE-EXHAUSTION — HUNT REPORT

**Root cause behind the top3 findings (found independently by me, confirmed by slice A):** `tf_messages` has exactly **one** index — its PK `(account_id, peer_type, peer_id, id)` (`2026_09_14_200010_create_tf_messages_tables.php:211`). A duplicate index was *deliberately deleted* at `:212-221` because it duplicated the PK. That is correct **for the per-peer read path** (which supplies `peer_type`+`peer_id` and therefore reaches the full PK prefix). But every query that constrains **`account_id` + `id` without the peer legs** gets `id` stuck behind two unconstrained PK columns and degenerates to a scan of the account's entire message history. `tf_messages` is the table the docs themselves call unbounded. Three reachable paths do exactly this.

---

## FINDINGS

### 1. HIGH — Dashboard renders scan the account's entire message history — `TgController.php:234`
```php
return TfMessage::forAccount($accountId)->whereIn('id', $ids)->get()->keyBy('id')
```
WHERE is `account_id=? AND id IN (≤50)`; `id` is PK column 4 behind 2 gaps.
**Scale:** every dashboard render (`teleframe.tg`, `DashboardRoutes.php:98`) scans **every message the account owns** to draw 50 previews. 200k messages ⇒ 200k-row PK range scan + 200k `IN` probes, per page load.
**Confidence:** high — I read the full Blueprint myself; `grep "Schema::table('tf_messages'"` across all 60 migrations returns nothing, and `2026_10_08_000200` only calls `->change()`.
**Refutation:** the sibling title lookups (`:326,344,352`) are **fine** — `tf_users_first_name`/`tf_chats`/`tf_channels` have PK `(account_id, id)`, `id` is column 2. `tf_messages` is uniquely broken because its PK puts the peer legs first.

### 2. HIGH — Account-wide search degenerates to a full scan + filesort — `MessageSearchQuery.php:170-174`
```php
$builder = DB::table('tf_messages')->where('account_id', $accountId)
    ->whereIn('id', $matching)->orderBy('id')->limit($limit);
```
On the **default path** (`$peerId === null`) no peer predicate is added, so `id` is unreachable — and because PK order is `account_id, peer_type, peer_id, id`, `id` is **not** sorted within the account partition, so `ORDER BY id` adds a filesort on top of the scan.
**Scale:** the token lookup is correctly indexed (see RULED OUT), but the join back re-reads all N messages, so **search cost still grows with history** — the exact property the design docs claim was eliminated. The docblock at `:31-32` ("the join back to tf_messages is an index seek per surviving id rather than a scan") is false for the default path.
**Confidence:** high.
**Refutation:** when `peerType` **and** `peerId` are both passed (`:176-177`) the predicate becomes the full PK in order and seeks correctly, satisfying `ORDER BY id` from the index. Confined to the account-wide branch. Note the plan-test regex `/tf_messages.*id=/` runs against `implode(' | ', $plan)` where `.` crosses the `|` separator — it can match `id=` from a different node, so it does not prove a seek.

### 3. HIGH — Unknown-peer delete scans the whole token table — `SafeDelete.php:240-243`
```php
DB::table('tf_message_search')->where('account_id',$accountId)->whereIn('id',$messageIds)->delete();
```
`tf_message_search` PK is `(account_id, token, peer_type, peer_id, id)` — `id` is column **5**. The secondary `tf_message_search_message_idx (account_id, peer_type, peer_id, id)` also fails: both peer legs are unconstrained.
**Scale:** `tf_message_search` is one row per token per message (~50-200 typical, 2048 ceiling). A 50k-message account is **~2.5M–10M index rows scanned per delete update** that arrives without a resolvable peer.
**Confidence:** high. **Reachability confirmed:** `UpdateIngestor.php:923-924` nulls the peer when `PeerShapeTool::normalize()` yields `0` — exactly what routes here.
**Refutation:** the peer-scoped arm (`:238` → `forgetMany`) *is* correctly covered by the message_idx. Partial mitigation exists but is inconsistent: `forgetMany` is only fully covered when **both** legs are non-null.

### 4. HIGH — Routed-branch poison item stalls the pass, is never dead-lettered, re-forwards forever — `IngestConsumer.php:451-461` *(slice B)*
```php
$this->redis->xadd($target, ...);              // 452 — BEFORE the risky call
if ($this->onRouted !== null) { ($this->onRouted)(...); }  // 456 — throws
$forwarded++;
$this->ack($entryId);                          // 459 — never reached
```
I verified this against the source: the routed branch sits **outside** the `try/catch` that feeds `strike()`, so it gets no attempt accounting, no dead-letter, no cap. `onRouted` provably throws — `UpdateDispatcher.php:174` logs, dead-letters, then `throw $e`.
**Scale:** the throw escapes `handleEntry` → escapes the `consumeOnce()` foreach (`:300-304`) → the **remaining ~29 entries across all three batches are never read**. Next cycle re-reads from the PEL and **XADDs the duplicate again** — one permanently-throwing handler ⇒ one duplicate per cycle forever, plus 100% ingest loss while pending.
**Confidence:** high. **Refutation:** the class docblock at `:33-46` claims "a persistently failing entry can no longer wedge the group" — true for the *ingest* half only; `UpdateDispatcher` explicitly rethrows, so "the dispatcher swallows" does not hold. Amplified by Finding 8.

### 5. MED — S3/MinIO client built with no read timeout, masked by a `catch` that can't fire in time — `AwsSdkS3Gateway.php:112-131` *(slice C)*
I verified the constructor: sets `version/region/endpoint/path_style/credentials` only. Never sets `connect_timeout` (SDK default ~3.1s covers connect) and never an http read timeout — `httpRequestTimeoutInMillis` is `null` in the shipped SDK defaults.
**Scale:** one `get()` per chunk on every MinIO hot-cache miss. A 4 GB object = dozens of sequential `getObject` calls; a single hung read pins the worker **forever** — and `get()`'s `catch (\Throwable) { return false; }` is downstream of the hang, so it provides no protection at all.
**Confidence:** medium-high. **Refutation:** I checked whether the SDK injects a default read timeout; it does not.

### 6. MED — Schema introspection re-paid per message, per child table — `UpdateIngestor.php:711` → `MirrorFactWriter.php:652-656` *(slice A)*
`MirrorFactWriter`'s `$columns`/`$keys`/`$graph` caches are **method-locals**, not properties — so the `information_schema`/`SHOW` round trips behind `columnListing()`/`primaryKeyColumns()`/`parentTables()` reset on every `write()`.
**Scale:** per message ≈ 2 (message upsert) + 2 (search index) + 1 (re-read) + **3×T** introspection + R child upserts. Typical text message (T≈4, R≈4) ≈ **22 statements, 12 of them schema metadata**. A 100-message `getHistory` page ≈ **2,200 statements**, ~1,200 of them `information_schema`.
**Confidence:** high on the code path; the T/R multipliers are payload-derived and unmeasured (read-only lane, no execution).
**Refutation:** `parentFirst()` early-returns when `count($rows) < 2`, so the `getForeignKeys` leg is skipped for 1-row batches — the count above is the ≥2-row case. The bus path builds the writer once outside the closure, but that doesn't help: the caches reset per call anyway.

### 7. MED — Whole Telegram file assembled in RAM by `.=` — `TelegramVault.php:932-948`, `TelegramStoreChannel.php:667-684` & `:1019-1036`, `StoreService.php:253-257` *(slice B)*
Peak RAM = the entire object, not one part. Telegram's cap is 2 GB (4 GB Premium); at `PART_SIZE = 524288` that's up to 4096-8192 iterations holding 2-4 GB.
**Confidence:** high on the footprint. **Refutation of the quadratic-concat suspicion:** PHP extends refcount-1 strings in place, so the *append* is amortised O(1) — this is a peak-footprint defect, not an O(n²) string bug. Exits correctly on both `''` and a short final part.

### 8. MED — No `try/catch` around `consumeOnce()` in 2 of 3 consumer loops — `IngestCommand.php:97-98`, `DaemonCommand.php:896-897` *(slice B)*
Amplifier of Finding 4: any throw fatals the standalone ingest worker. `DaemonCommand::drainBusOnce()` (`:277-289`) *does* wrap it. Combined with Finding 4 this yields an infinite crash-loop: restart → re-read same pending entry → re-forward → throw → die.
**Refutation:** the fatal is honest and the entry isn't lost (stays PEL, reclaimable) — throughput/recovery defect, not data loss.

### 9. MED — `teleframe:tstore ls` unbounded `->get()` + per-row manifest `json_decode` — `EloquentStoreIndex.php:86-102` *(slice B)*
I verified the code: `->get()->all()` with no limit/cursor/chunk, then `json_decode` of each row's `chunks` manifest — which holds **one entry per 512 KiB chunk**.
**Scale:** a 1 GB object ⇒ 2048 chunk entries ⇒ ~130 KB JSON / ~450-600 KB decoded. A bucket of 200 objects averaging 200 MB ⇒ 80,000 chunk entries ⇒ **~200-300 MB peak** on a default 128M/256M `memory_limit`.
**Confidence:** high. **Refutation:** the sibling remote `TelegramTier::listObjects()` *is* bounded (`$limit = 100`) — different method, different tier. Only caller is `TstoreCommand.php:301` (operator command, not an HTTP path), which caps real blast radius.

### 10. MED — `MAX_TOKENS = 2048` raises the per-message row ceiling 64× — `MessageSearchIndexer.php:230` *(slice A)*
Raised from a prior 32 by the **in-flight uncommitted change** to this file. Worst case 2048 rows × 255 B ≈ 522 KB per INSERT — safely under MySQL's 64 MB `max_allowed_packet`, so no statement failure, but the table's ceiling moves to2048 rows/message. At 1M messages that is a theoretical 2B-row table.
**Confidence:** medium — a *ceiling* finding, not an observed rate. I have no message-length distribution and did not fabricate one. The derivation (4096 chars ÷ 2 chars/token) is sound, so the branch is unreachable for any Telegram-delivered message.

### 11. MED — `reindexAccount()` issues 2 statements per message over full history — `MessageSearchIndexer.php:550-557` *(slice A)*
**Answering the brief's explicit question:** the per-token expansion is **batched**, not per-token — all tokens for one message go into a single `insert($rows)`. So 2 statements/message (1 DELETE + 1 batched INSERT), not 2048.
**Scale:** 200k-message account ⇒ 400k statements, single-threaded, no transaction wrapping.
**Refutation:** the DELETE is index-covered and the keyset SELECT is exact-PK-prefix with **no filesort** — the best-shaped query in the codebase. Operator-invoked and out-of-band, which caps blast radius.

### 12. LOW — `tf_dialogs` filesort per dashboard render — `TgController.php:180-182`
`orderByDesc('top_message')` on a table with PK `(account_id, peer_type, peer_id)` and **no secondary index at all**. Bounded by dialog count (hundreds–low thousands), which is why this is LOW and findings 1-2 are not. `MAX_DIALOGS = 50` caps output, not input scan.

### 13. LOW — `ReindexSearchCommand.php:130` — `SELECT account_id, COUNT(*) … GROUP BY account_id`
`COUNT(*)` per group forces a full PK walk of the largest table in the schema rather than a loose index scan. Operator-invoked; expensive branch only when the account id is omitted. (I could not run EXPLAIN — no DB access per instructions.)

### 14. LOW — Whole10k-row channel history in RAM — `TelegramStoreChannel.php:555-644`
`$hardCap = 10000` is real and enforced per page, so this is **bounded by config, not message count**. ~20 KB/row × 10,000 ≈ **200 MB peak**. Caller `StoreService.php:438` iterates and never needs the array — a generator would fix it.

### 15. LOW — `UserQuery.php:48` — doubly non-sargable, **and its docblock is factually false**
`whereRaw('LOWER(tf_users_username.username) = LOWER(?)')` applies a function to the column **and** `tf_users_username` has only `PRIMARY (account_id, id)` — no username index anywhere. The docblock at `:37-38` claims "the child table indexes `username` so the lookup stays cheap." **That is false against the shipped DDL.**
**Refutation / reachability:** `grep "UserQuery\|byUsername"` across `src/` returns **zero callers** — exercised only by tests. Does not meet the reachability bar, reported because a host integrating this package hits it immediately and the docblock asserts a safety property the schema does not provide.

### 16. LOW — `UserScopeTransport::$randomIds` never swept — `:117, 421-437, 458`
Entries unset only on **successful** send; expired memos are overwritten in place, never evicted, no cap. ~150-200 B/entry. At 10 distinct failing sends/hour ≈ 2 MB/month. Not reachable on the happy path.

### 17. NOT REACHABLE (recorded for completeness) — `MirrorResultIngester.php:93,101-103` *(slice B)*
Rebuilds clue arrays with `[...$clues, ...$new]` **inside** the walk — O(n²/2) element copies per RPC result. **But the class is proven and NOT wired**: its own docblock at `:48-55` states nothing in `src/` calls `MirrorIngesterFactory::buildResultRoute()`. Downgraded accordingly; goes live the moment a call site lands.

---

## TABLE — every outbound HTTP client construction in `src/`

| file:line | construction | connect timeout | read/total timeout | error handling |
|---|---|---|---|---|
| `src/Teleframe/Realtime/HttpCentrifugoBridge.php:18` | `new Client($url,$apikey,$secret)` (phpcent→curl) — **known** | **NO** (default `null`) | **NO** (default `null`) | thrown by phpcent on non-200; caught+logged by `UpdateStoredCentrifugoListener.php:53-58` |
| `src/Bot/Services/BotClient.php:28` | `new HttpFactory()` → `Illuminate\Http` (Guzzle) | **YES (10s)** — Laravel default, not overridden | **YES (30s)** — explicit `->timeout()`, default 30 (`BotClient.php:25,52`), + `retry(3,…)` | thrown — `TelegramException` on `!$json['ok']` / bad status (`:96-100`) |
| `src/Laravel/Store/AwsSdkS3Gateway.php:120` | `new S3Client([...])` (AWS SDK→Guzzle) | YES (~3.1s SDK default) | **NO** — `httpRequestTimeoutInMillis` default is null → **Finding 5** | `get()`: **swallowed** → `catch(\Throwable) return false`; `put`/`delete`/`list`: thrown |

**Correction to a lead in the brief:** `src/Laravel/Console/DoctorCommand.php:111` `new Client(...)` is **not** an HTTP client — the import is `MeRezaRezaei\Teleframe\Core\MTProto\Client` (raw-TCP over `StreamSocket`), whose transport **is** bounded (`stream_set_timeout` + connect timeout, `StreamSocket.php:226,245`).

## TABLE — classes holding a resource

| class | holds | `__destruct` | released on success | released on exception |
|---|---|---|---|---|
| `EncryptedConnection` | MTProto socket | **n** (known/documented — unchanged) | y (callers close) | callers close — no exception-path leak found |
| `RelayServer` / `WebSocketRelayServer` | listen + per-client/upstream sockets | n | **y** — `finally fclose($server)` `:219-220` | y (same finally) `:201-207`, `:244-249` |
| `RelayListener` | listen socket | **n** (Finding: low) | y — process lifetime | y — process exit |
| `DumpWorkspace` | spool file handles | n | y — `release()` `DatabaseBackupService.php:172` | y — `catch{release(false)}` `:181` |
| `StoreService` | upload fopen + `php://temp` spool | n | y — all fopens in `try/finally` (`:150/175, 199/214, 1149/1160, 1297/1321`) | y (same finally) |
| `DatabaseRestorer` | restore fopen | n | y | y — `finally` `:143` |
| `AwsSdkS3Gateway` | SDK-managed curl | n | n/a (SDK-managed) | n/a |

---

## RULES OUT

**Queries/indexes (slice A):**
- **The token lookup itself is correct** — `tf_message_search WHERE account_id=? AND token IN (…)`; `token` is PK col 2, equality+range, covering. The part the design got right.
- `MessageSearchIndexer.php:527` reindex keyset — exact PK-prefix range walk, **no filesort**. Best-shaped query in the codebase.
- `forgetMany` with both peers, and `index()`'s DELETE — exact `tf_message_search_message_idx` match.
- `UpdateIngestor.php:636` re-read, all `tf_updates*` keys, `EloquentCursorStore.php:63` — all index-covered.
- `TgController.php:326,344,352` titles — 5 queries, PK `(account_id, id)`, no gap. **Not** an N+1.
- `SafeDelete` child loop (`:201-220`, **42 DELETEs/update**) and `UpdateIngestor::deleteUpdateChildren()` (`:1127`, 14 DELETEs) — loop bounds are `private const` table-name lists, compile-time constants, not data-sized. **Not** unbounded N+1s.
- `MirrorFactWriter::parentFirst()` `:976` — looks like nested-loop O(n²); the scan index is monotonic, each row emitted once. The class docblock's linear-time argument **holds**.
- `TtlJanitor::sweep()` `:58` — `TTL_TABLES` is an **empty array**; loop body never executes. Dead code.
- `EntityAggregator` — single indexed PK lookups, no loop.
- `IngestConsumer::consumeOnce()` `:298` — route table read once per pass via `$routes ??=`, not per entry. Already fixed.
- **No live leading-wildcard LIKE anywhere** in runtime source (only two docblock mentions describing the replaced impl).
- **No `CAST`/`DATE`/`YEAR`/`COALESCE`/`IFNULL`** on indexed columns; no string-vs-int implicit conversions (`peer_type` is tinyInteger, every writer casts).
- `UpdateIngestor` does **not** double-write the search index — `writeChildrenFromCatalog()` skips the parent row (`:700`).
- `MessageSearchQuery:139` throws above the token cap rather than truncating — correct.

**Memory/queue (slice B):**
- Ingest path is **correctly designed**: batch `BATCH=10` ×3 reads = ≤30/pass; `handleEntry` isolates per entry; `INGEST_ATTEMPTS=3` → DL + ack; strikes `HDEL`'d on success so the hash self-cleans; `DL_MAXLEN=10000`; `xautoclaim` **is** implemented (the `IngestConsumer:311-318` docblock claiming otherwise is **stale** — reclaim path is live).
- Dashboard `TgController` **does not** paginate in PHP after `->get()` — `MAX_DIALOGS=50` is pushed into SQL *before* `get()`. The exact pattern the brief suspected is **not present**.
- `MessageSearchIndexer::index()` holds ≤2048 rows transiently (bounded by `MAX_TOKENS`), freed per message.
- `BackfillWorker` `MAX_ATTEMPTS=5`; `BackfillCommand` has a1M sweep guard + stalled-no-progress detection; `CluesCommand` aggregates server-side; `UpdatePollerService` response capped at `pts_total_limit=100`.
- `.=` in a loop is **not** quadratic — PHP in-place string extension.

**Sockets/timeouts (slice C):**
- **No RPC/HTTP inside any DB transaction.** `UpdateIngestor` wraps only DB work; the `UpdateStored` dispatch happens **after** `DB::transaction` returns (`:444-446`). `MirrorChunkSync:63` wraps only `$writer->write()` (pure DB).
- `MessageSearchIndexer` tokenizer uses a **hash-set** (`$tokens[$t]=true`), not `in_array`/`array_search` — O(n), no quadratic scan.
- TL tokenizer/registry: single-pass column cursor; `TLRegistry` parses once into statics guarded by `static::$booted`; `MethodRegistry::load()` memoizes. `.tl` files are **not** re-parsed per RPC.
- `AccountWorker::run` builds the scope **once** and reuses the fd across retries — the opposite of a leak.
- Relay per-connection sockets closed in `finally`, upstream has a 3s connect timeout.
- `StoreService` spool handle released via `unset($wire)` (refcount→0); all other fopens in `try/finally`.
- AMQP sets `heartbeat=30` + connect/read/write timeouts; `BackfillWorker` flood-sleep is chunked through an injected sleeper.

---

**Bottom line.** The store is structurally sound — bounded batches, capped retries, a genuinely-used dead-letter stream, no network calls inside transactions, no per-message socket churn, no quadratic scans on hot paths. What it has is **one systemic index defect with three reachable faces** (findings 1-3: `tf_messages`/`tf_message_search` PK column order vs. `account_id`+`id`-only lookups), which makes search and dashboard cost grow linearly with history — the exact property the token-index design set out to eliminate — plus **one queue defect** (finding 4) where the routed branch bypasses every protection the ingest branch has. Everything else is bounded or operator-triggered.
