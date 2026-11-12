You are an L3 read-only bug-hunt child (slice B: unbounded memory + batching/queue throughput) inside a larger L2 performance lane in the repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these fails your lane:
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. Read-only.
- NEVER run database migrations. NEVER run `php artisan teleframe:*`. NEVER write to any DB. NEVER connect to any DB.
- Running `vendor/bin/phpunit` is FORBIDDEN (other lanes are editing; it writes and may hit DBs).
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, not to retry silently.
- `git status`/`log`/`diff` read-only are fine; nothing that mutates.

YOUR SLICE (do not stray — other children cover queries/indexes and sockets/timeouts):
1. UNBOUNDED MEMORY: any collection accumulated without a cap. Specifically:
   - `->get()` (not ->cursor()/->chunk()) on a table that grows without bound. Judge per table: `tf_messages` is documented as the largest table a real host owns, growing without bound; `tf_message_search` is ONE ROW PER TOKEN PER MESSAGE.
   - an in-memory array of rows / updates / tokens / chunks / connection buffers that grows per iteration.
   - a string built by repeated concatenation in a loop (.= in a loop) rather than an array join.
   - a per-request or per-message accumulator that is never cleared between messages.
   Pay special attention to: src/Teleframe/Ingest/ (MessageSearchIndexer, the fact writer, EntityAggregator), src/Teleframe/Bus/IngestConsumer, src/Teleframe/Daemon, src/Teleframe/Backfill, src/Laravel/Http/Controllers/Dashboard/ (list endpoints that call ->get() then paginate in PHP), src/Laravel/Console/ (CluesCommand, ReindexSearchCommand, DaemonCommand).
   QUANTIFY where you can: rows per message, tokens per message (so token count = multiplier for tf_message_search), bytes per message held in RAM, and what the peak memory looks like after N messages.
2. QUEUE/CONSUMER THROUGHPUT: batch sizes and poison-item behaviour in the Redis stream consumer (src/Teleframe/Bus/) and the backfill worker (src/Teleframe/Backfill/). Answer concretely:
   - what is the read batch size / XACK / consumer group config, and is it bounded?
   - if ONE message in a batch fails, does the whole batch get retried forever (poison item stalling the batch)? Is there a dead-letter stream and is it actually used on failure? Trace the failure path, do not assume.
   - is there any unbounded retry counter, or does a poison item loop forever?
   - are messages acked before or after processing (at-least-once vs at-most-once) and what does that cost at scale?
3. STREAM/BUFFER accumulation: any place that reads from a stream/socket and appends to an array without a size bound, or a read loop with no exit condition.

METHOD:
- Quote exact file:line. Quantify. Distinguish "bounded by config" from "bounded by the number of Telegram messages, which is unbounded".
- REFUTE every suspicion you do not report: one line each on why it is bounded or unreachable.
- Only report reachable runtime defects. No style nits.
- Note: src/Teleframe/Ingest/MessageSearchIndexer.php is currently MODIFIED in the working tree by another lane — read the on-disk version, and say so.

RETURN FORMAT (your final message is the only thing the parent sees — be complete and self-contained):
- Numbered findings. Each: SEVERITY (high/med/low) | file:line | defect in one sentence | the scale at which it bites, quantified | confidence | refutation (what rules out the obvious counter-explanation).
- A "RULED OUT" list of tested-and-rejected suspicions with reasons.
- A short table of every consumer/queue/batch config you found (file:line, batch size, ack point, failure behaviour).
Dense, no filler. Do not ask questions; decide and report.

I'll start by mapping the relevant files.

# SLICE B — UNBOUNDED MEMORY + BATCHING/QUEUE THROUGHPUT

Read-only throughout. No file written, no DB touched, no `phpunit`. All commands `timeout -k 5` bounded, none hit exit 124.

Note stated as required: **`src/Teleframe/Ingest/MessageSearchIndexer.php` is MODIFIED in the working tree by another lane** (`git status` confirms ` M`). All line numbers below for that file are from the **on-disk** version.

---

## FINDINGS

### 1. ROUTED-BRANCH POISON ITEM STALLS THE WHOLE PASS, IS NEVER DEAD-LETTERED, HAS NO RETRY CAP, AND IS RE-FORWARDED EVERY CYCLE — HIGH`src/Teleframe/Bus/IngestConsumer.php:451-461`

The routed branch forwards to the target stream, then invokes `onRouted`, then acks — and **none of the three is inside a try/catch and none participates in `strike()`/dead-letter accounting**:

```php
if ($target !== null) {
    $this->redis->xadd($target, '*', $fields, ['maxlen' => ...]);   // 452
    if ($this->onRouted !== null) {
        ($this->onRouted)($entry['update'], (int) $entry['account_id']); // 456
    }
    $forwarded++;
    $this->ack($entryId);                                             // 459
    return true;
}
```

`onRouted` **provably throws**: `HandlerSink::handle()` (`src/Teleframe/Handler/HandlerSink.php:22`) calls `UpdateDispatcher::dispatch()`, whose catch block at `src/Teleframe/Handler/UpdateDispatcher.php:154-174` logs, optionally dead-letters, and then **`throw $e;`** (line 174). The `deadLetter` seam is a tag, not a swallow.

Consequences, all reachable:
- **Batch stall.** The throw escapes `handleEntry` → escapes `consumeOnce()`'s `foreach` at `IngestConsumer.php:300-304` → the *remaining ~29 entries across all three batches* that cycle are never read, never processed, and stay unread.
- **No retry cap, no DL.** Only two paths reach `deadLetter()`: decode failure (line 442) and ingest-path failure past the cap (line 498). A routed entry that fails in `onRouted` has **zero** attempt accounting — it is not in `STRIKES_KEY`, it never crosses `INGEST_ATTEMPTS`, it never lands on `tg:stream:dead-letter`.
- **Unbounded duplicate forwarding.** XADD to the target stream happens at line 452, *before* the throw. Every subsequent cycle re-reads the entry from this consumer's own PEL (`xreadgroup ... '0'`, line 265-272) and re-XADDs it. One permanently-throwing handler ⇒ the target stream gains one duplicate entry per `consumeOnce()` cycle forever (capped only by `DEFAULT_MAXLEN = 50_000`), and the app's `onOwn`/`UpdateStored` side effects fire once per cycle.
- **Process death, not degradation.** `IngestCommand.php:97-98` and `DaemonCommand.php:896-897` call `consumeOnce()` with **no try/catch** — the worker fatals. Under a supervisor (`teleframe:supervise`) it restarts, re-reads the same pending entry, re-forwards, and repeats. `DaemonCommand::drainBusOnce()` (`:277-289`) is the one path that contains it, and only with a `warn`.

**Scale:** one bad handler is enough. Cost is `cycles × (1 target-stream entry + 1 full handler invocation)` and100% loss of ingest throughput for that consumer while the entry is pending.

**Confidence:** high — traced end to end; the only assumption is that a host wires `onRouted`, which `DaemonCommand.php:275-283` does by default when a route table is non-empty.

**Refutation of the obvious counter-explanation:** the class docblock at `IngestConsumer.php:33-46` claims "a persistently failing entry can no longer wedge the group" — but that claim is scoped to the *ingest* half. The routed half is not covered by `strike()` at all, and `UpdateDispatcher` explicitly rethrows, so "the dispatcher logs and swallows" does not hold.

---

### 2. `teleframe:tstore ls` DOES AN UNBOUNDED `->get()` ON A GROWING TABLE **AND** `json_decode`s EVERY ROW'S FULL CHUNK MANIFEST — MED→HIGH

`src/Teleframe/Store/Index/EloquentStoreIndex.php:86-102`

```php
$rows = DB::table('tf_store_objects')
    ->where('account_id', $accountId)->where('bucket', $bucket)
    ->orderBy('name')
    ->get()->all();                    // 92 — NO limit, NO cursor, NO chunk
...
$row['chunks']   = json_decode((string) $row['chunks'],   true, 512, ...); // 97
$row['metadata'] = json_decode((string) $row['metadata'], true, 512, ...); // 98
```

`tf_store_objects` grows **one row per stored object**, i.e. it is unbounded exactly as `tf_messages` is — the prompt's criterion. Worse than a plain row dump: each row's `chunks` column is a manifest with **one entry per 512 KiB chunk** (`ChunkPlanner::PART_SIZE`, `TelegramStoreChannel.php:70`), and it is decoded into PHP arrays.

**Quantified.** Chunks per object = ceil(size / 512 KiB). A 1 GB object → 2048 chunk entries; the JSON is ~130 KB and the decoded PHP array ~450-600 KB of zvals. For a bucket holding 200 objects averaging 200 MB: 200 × 400 chunks = 80,000 chunk entries ⇒ **~200-300 MB peak** on a default128M/256M `memory_limit`. The floor is reached at roughly **50-100 objects of ~500 MB each**. Because `.=`-style array appends happen per row inside `array_map`, nothing is streamed — the entire result set plus every decoded manifest is resident simultaneously.

**Callers:** exactly one — `TstoreCommand.php:301` (`teleframe:tstore ls <bucket>`), which then hands the whole array to `$this->table()` (`TstoreCommand.php:305-316`), so it also emits an unbounded terminal dump. The `objects()` docblock at `StoreService.php:290-296` claims it is "the cheap list every page render and every caller loops over" — **that claim is false**, no HTTP path calls it (verified by grep across `src/`). That keeps this off the request path, but it is an operator-facing command that fails on exactly the mature buckets the tool exists to inspect.

**Confidence:** high.

**Refutation:** the sibling remote twin `TelegramTier::listObjects()` **is** bounded (`int $limit = 100`, `TelegramTier.php:221`) — but it is a different method on a different tier; `objects()` deliberately reads the *local projection* and inherits none of that bound.

---

### 3. `MirrorResultIngester` REBUILDS ITS CLUE ARRAYS WITH SPREAD **INSIDE** THE WALK — QUADRATIC COPIES, PER RPC RESULT — MED

`src/Teleframe/Ingest/MirrorResultIngester.php:93, 101-103`

```php
foreach ($this->walker->collect($result) as $fact) {
    $clues    = [...$clues,    ...$decomposed['clues']];       // 93
    ...
    $clues    = [...$clues,    ...$written['fkClues']];        // 101
    $unmapped = [...$unmapped, ...$written['unmappedClues']];  // 102
    $values   = [...$values,   ...$written['valueClues']];     // 103
}
```

Every iteration allocates a **fresh array and copies the entire accumulated prefix**. Total element copies = O(n²/2) in the number of walked facts. The clue strings are driver messages that *embed the full SQL statement* (per `CluesCommand.php:92-100`: `detail` carries "the driver's entire message, statement included"), so each element is hundreds of bytes to a few KB, not an int.

**Scale.** Input is one RPC result. The documented candidate call sites include `users.getFullUser` / `messages.getHistory`-shaped results. A `messages.getHistory` page is 100 messages; each message can carry media + entities + reactions, so `collect()` returns O(100 × facts-per-message) facts. At 100 messages × 20 nested facts = 2000 facts, and say 30% faulting, the arrays reach ~600 clue strings ≈ 1-2 MB of *data* — but the copy cost is ~300,000 element copies per spread. At the 4096-char-per-message ceiling (legitimate Telegram), a full `updateNewMessage` envelope walks far more.

**Confidence:** medium-high. **Honest limit:** I could not execute this (read-only, no fixtures run), so the exact fact-per-message multiplier is estimated from `MirrorNestedSourceWalker::walk()` (`src/Schema/Mirror/MirrorNestedSourceWalker.php:59-118`), not measured.

**Refutation:** the accumulation is per-RPC-result and the result is returned to the caller — it is **not** a cross-message leak. The defect is the repeated whole-array rebuild, not unbounded growth.

**Note:** this class is **proven but NOT WIRED** — its own docblock at `:48-55` states nothing in `src/` calls `MirrorIngesterFactory::buildResultRoute()`. Downgraded from high accordingly. It becomes live the moment a call site lands.

---

### 4. WHOLE TELEGRAM FILE ASSEMBLED IN RAM BY `.=` IN A `while(true)` PART LOOP — MED

Three sites, identical shape:
- `src/Teleframe/Backup/TelegramVault.php:932-948`
- `src/Teleframe/Store/TelegramStoreChannel.php:667-684` and `:1019-1036`
- `src/Teleframe/Store/StoreService.php:253-257` (`$plain .= $bytes` over `manifest->chunks()`)

```php
$bytes = ''; $offset = 0;
while (true) {
    ... $part = $file['bytes'] ...;
    if ($part === '') break;
    $bytes .= $part;                              // grows to the WHOLE object
    $offset += strlen($part);
    if (strlen($part) < self::PART_SIZE) break;
}
```

Peak RAM = **the entire object**, not one part. Telegram's cap is 2 GB per file (4 GB on Premium accounts); at `PART_SIZE = 524288` that is up to 4096-8192 iterations holding 2-4 GB.

**Refutation of the quadratic-concat suspicion:** PHP's `.=` extends a refcount-1 string in place, so the *append* is amortised O(1) — this is **not** an O(n²) string bug. The defect is purely the peak footprint, which is O(object size). It exits correctly on both `'' ` and a short final part, so there is no infinite loop.

**Confidence:** high that the footprint is real; severity is med because it is operator-triggered and object sizes are usually modest — but it is a clean OOM on any large media object.

---

### 5. STREAM `MAXLEN` TRIM CAN SILENTLY DELETE **PENDING** ENTRIES — CONVERTS THE DESIGNED AT-LEAST-ONCE INTO LOSS — MED

`src/Teleframe/Bus/RedisStreamSink.php:31, 51`

Every `XADD` to `tg:stream:updates` carries `MAXLEN ~ 50_000`. An XACK removes an entry from the group's **PEL** only; it never shortens the stream, which is exactly why the bound exists. But `MAXLEN` trimming is by **stream position, not PEL state** — Redis will happily delete entries a consumer has read and not yet acked.

**Scale:** 50,000 entries × a realistic `updateNewMessage` payload (message body + entities + media descriptors, 1-3 KB encoded) ≈ **50-150 MB of stream**. Any consumer lag past 50,000 un-acked updates — a DB outage, a `FLOOD_WAIT_27` backoff, a deploy — converts every entry trimmed in that window into a permanently lost update. There is no counter, no log, and the DL never sees it.

**Confidence:** high on the mechanism, medium on the likelihood (depends on consumer lag exceeding 50k).

**Refutation:** this is the standard Redis streams trade and the constant is deliberate and documented at `RedisStreamSink.php:23-30`. It is *not* unbounded memory — I am reporting it as a throughput/at-least-once defect, which is in slice.

---

### 6. `UserScopeTransport::$randomIds` IS NEVER SWEPT — ONLY OVERWRITTEN ON FINGERPRINT RECURRENCE — LOW

`src/Teleframe/Notify/UserScopeTransport.php:117, 421-437, 458`

Entries are `unset` only on a **successful** send (line 458). `randomId()` (line 421) writes `$this->randomIds[$fingerprint]` and, when the memo is outside `RANDOM_ID_WINDOW = 120`s (line 117), **overwrites in place rather than expiring**. There is no sweep of expired entries and no cap.

Growth = the number of **distinct** send shapes that ever threw. Retries reuse the fingerprint so they collapse to one entry; only genuinely distinct `(peer, text, thread, media)` combinations that failed each add one. ~150-200 B per entry (md5 key + 2-element array + 2 ints in PHP's hashtable). At a pathological 10 distinct failing sends/hour: ~2 MB/month. Realistically micro-scale.

**Confidence:** high on the mechanism, **low** on the bite.

**Refutation:** it is not reachable on the happy path at all — a successful `dial()` removes the entry, so a healthy notifier's map stays empty.

---

### 7. `listAllRows()` PUTS A FULL 10,000-ROW CHANNEL HISTORY IN RAM — BOUNDED BY CONFIG, BUT THE BOUND IS ~200 MB — LOW/MED

`src/Teleframe/Store/TelegramStoreChannel.php:555-557 → walkHistory():570-594 → walkPeerHistory():604-644`

`$hardCap = 10000` is real and enforced **inside** the page loop (line 616), so this is **bounded by config, not by message count** — the good case. Each retained row (`line 632`) carries `$row['media']`, a decoded nested Telegram media object; a PHP decoded message runs ~5-30 KB of zvals. **10,000 rows × ~20 KB ≈ 200 MB peak**, plus the `$seen` id map and the per-peer intermediate array. Two read peers can transiently hold ~2× before the `walkHistory` check at line 587 fires.

Caller: `StoreService.php:438` (`indexDataChannel`, i.e. `teleframe:tstore index`), which iterates — it does not need the array at all, so a generator would fix it.

**Confidence:** high. **Refutation of "unbounded":** the hard cap genuinely throws `RuntimeException` rather than looping; the `walkPeerHistory` no-forward-progress guard (line 635) prevents an infinite pagination loop.

---

### 8. NO `try/catch` AROUND `consumeOnce()` IN TWO OF THREE CONSUMER LOOPS — MED (amplifier of Finding 1)

`src/Laravel/Console/IngestCommand.php:97-98` and `src/Laravel/Console/DaemonCommand.php:896-897` both call `$consumer->consumeOnce()` bare inside `while (! $this->shouldStop)`. `DaemonCommand::drainBusOnce()` (`:277-289`) does wrap it in `try/catch (Throwable)` and `warn`.

Any throw — a routed handler (Finding 1), a Redis blip, a `RouteTable::all()` NOGROUP — **fatals the standalone ingest worker**. That is survivable under a supervisor, but it converts a per-entry fault into a process restart, which combined with Finding 1 gives an infinite crash-loop: restart → re-read the same pending entry → re-forward to the target stream → throw → die.

**Refutation:** the fatal is at least *honest* and the entry is not lost (it stays PEL and is reclaimed), so this is a throughput/recovery defect, not data loss.

---

## RULED OUT (tested, rejected)

| Suspicion | Why it is bounded / unreachable |
|---|---|
| `IngestConsumer` batch is unbounded | `BATCH = 10` (`:68`); `consumeOnce()` reads ≤3 such batches (`:258-282`) ⇒ ≤30 entries resident. |
| One bad entry retries the whole batch forever | `handleEntry` (`:432-509`) isolates per entry; `try/catch (Throwable)` at `:479` covers ingest; strike cap `INGEST_ATTEMPTS = 3` (`:71`) → DL + ack. **Confirmed by reading, not assumed.** |
| Unbounded retry counter on the ingest path | `STRIKES_KEY` field is `hdel`'d on success (`clearStrike`, `:541-544`) — the docblock at `:529-540` records that the old `hset(...,'0')` was the leak. Whole-key `EXPIRE 3600` set on every strike (`:524`), so the key self-expires when failures stop. |
| Poison entry loops forever on the ingest path | Strike TTL refreshes on every failure, so the counter cannot silently reset while the item is being retried; it reaches 3 within3 cycles. |
| Decode failure wedges the group | `:434-446` dead-letters verbatim **and** acks before returning. |
| Dead-letter stream is unused / unbounded | `DL_MAXLEN = 10_000` on every `xadd` (`:577`); `replayDeadLetter()` is operator-triggered and XDELs as it replays (`:384-421`). |
| Cross-consumer crash orphans are never reclaimed | `LaravelRedisAdapter::xautoclaim()` **is** implemented (`:116-125`) and returns the driver shape. The `IngestConsumer.php:311-318` docblock claiming "LaravelRedisAdapter today" skips it is **stale** — the reclaim path is live. |
| `tf_message_search` accumulates duplicate tokens per message | `index()` is delete-then-insert keyed on the full `(account_id, peer_type, peer_id, id)` (`:404-426`), so an EDIT replaces rather than appends. |
| `MessageSearchIndexer::index()` holds unbounded rows | `$rows` is capped by `MAX_TOKENS = 2048` (`:230`), applied *after* dedup (`:327-330`); ≤2048 × 5-element arrays ≈ 800 KB transient, freed per message. |
| `reindexAccount()` scans the whole table per batch | Keyset pagination over the full `(peer_type, peer_id, id)` key (`:527-548`), `limit($batchSize)`, watermark carried across the `do/while`. |
| `CluesCommand` aggregates millions of ledger rows in PHP | All three queries aggregate **server-side** (`GROUP BY`, `:257-267`); result capped by distinct `(bucket, table)` pairs; `--details` caps examples at 3 per group. |
| `BackfillCommand::$ingestFailures` grows per page | Bounded by the run's request budget: each page costs 1 request, so ≤ `--budget` (default 25) entries per invocation. |
| `BackfillWorker` retry loop is unbounded | `MAX_ATTEMPTS = 5` consecutive (`:33`, checked `:114`/`:129`), one success resets (`:142`); `quotaSlice()` reserves half the budget (`:94`). |
| `FetchQueue` grows per run | `pending`/`attempts`/`dead` are keyed per peer; `complete()` `unset`s (`:170`), `seed()` ignores unknown peers (`:77-79`). Bounded by the account's dialog count. |
| `BackfillCommand` spins forever | `$sweeps > 1_000_000` absolute guard (`:868`) plus the stalled-no-progress detection at `:842-844`. |
| Dashboard `TgController` paginates in PHP after `->get()` | **False** — `MAX_DIALOGS = 50` is pushed into SQL at `:182` *before* `get()`. Every downstream `->get()` is `whereIn` over ≤50 ids. This is the exact pattern the prompt suspected and it is **not present**. |
| `TgController::show()` loads all accounts unbounded | `:120-123` — one row per configured account; tens, not messages. |
| `UpdatePollerService` accumulates the difference response | `pts_total_limit => 100` (`:470`) caps the server response; `streamUserPayload()` (`:574-593`) iterates and forwards without retaining. |
| `UpdatePollerService::$channelPts` leaks per message | Keyed by channel id (`:611-624`), so growth = channels the account has ever received an update from (thousands), not messages. ~200 B/entry. |
| `MirrorNestedSourceWalker::collect()` loops forever | `MAX_DEPTH = 8` hard bound (`:37`, checked `:64`); the descent gate follows **catalog-declared** parent types only (`:167-190`), so breadth is bounded by the schema, not by the payload. |
| `MirrorIngesterFactory` leaks clues across bus entries | `$clueReport` is a local `&$clueReport` scoped to **one** entry's closure (`:117-176`), merged and handed to `recordClues()` in the `finally`. |
| `TfIngestClue::recordReport()` accumulates across messages | `$rows` is rebuilt per report call (`:120-138`); one ledger row per clue string, written to DB and freed. |
| `BackfillCommand::syncRegistry` loads all dialogs | Bounded by the account's dialog count (~10k rows × ~200 B ≈ 2 MB). |
| `TelegramTier::listObjects()` is unbounded | `int $limit = 100` (`:221`). It is `EloquentStoreIndex::listObjects()` (Finding 2) that is not. |
| `StageMiddleware::$outbox` leaks | Drained by `flush()` at `:125-126` (`$this->outbox = []`). |
| `IdentityLock::$depth` leaks | `unset(self::$depth[$key])` when the depth returns to 0 (`:64`). |
| `NotifyService::$localBudgets` leaks | Values capped at `BUDGET_HISTORY` (`:530-534`); keyed by destination. |
| `.=` in a loop is quadratic | PHP extends refcount-1 strings in place; `IngestConsumer.php:198` and the `HtmlAttachment` builders are capped or bounded by input size. |

---

## CONSUMER / QUEUE / BATCH CONFIG TABLE

| file:line | config | value | ack point | failure behaviour |
|---|---|---|---|---|
| `Bus/StreamSchema.php:22` | stream | `tg:stream:updates` | — | — |
| `Bus/StreamSchema.php:24` | consumer group | `teleclient` (created `0` + `MKSTREAM`, `:224-226`) | — | `BUSYGROUP` treated as success (`:233`) |
| `Bus/RedisStreamSink.php:31` | stream `MAXLEN` | **50 000**, approximate (`~`) | XACK clears PEL only | trims **including pending entries** (Finding 5) |
| `Bus/IngestConsumer.php:68` | read `BATCH` | **10** × 3 reads/pass = **≤30/pass** | — | — |
| `Bus/IngestConsumer.php:71` | `INGEST_ATTEMPTS` | **3** consecutive | ack **after** success (`:506`) → **at-least-once** | `HDEL` on success; on3rd failure → DL(`ingest-failed`) + ack |
| `Bus/IngestConsumer.php:74` | `RECLAIM_IDLE_MS` | **60 000** ms | — | XAUTOCLAIM, `COUNT 10` (`:344`) |
| `Bus/IngestConsumer.php:77` | `STRIKE_TTL` | **3600** s, whole-key, refreshed per strike | — | — |
| `Bus/IngestConsumer.php:80` | `DL_REPLAY_BATCH` | **100** per xrange pass | XDEL after replay XADD (`:406-408`) | non-retryable (undecodable) left on DL |
| `Bus/IngestConsumer.php:89` | `DL_MAXLEN` | **10 000** | — | **DL is live and used** (`:442`, `:498`) |
| `Bus/StreamSchema.php:35` | `STRIKES_KEY` | `tg:bus:strikes` hash, per-entry-id field | — | `HDEL` on success — the documented leak fix |
| `Bus/IngestConsumer.php:161` | consumer name | `ingest-1-{host}-{pid}-{n}` | — | per-process ⇒ each worker owns its own PEL |
| `Bus/LaravelRedisAdapter.php:116` | XAUTOCLAIM | implemented, driver shape | — | reclaim path is **live** |
| `Console/IngestCommand.php:102` | idle backoff | `usleep(100000)` only when `processed == 0` | — | **no try/catch** (Finding 8) |
| `Console/DaemonCommand.php:283` | drain pass | once per rotation, **wrapped** in `try/catch (Throwable)` | — | `warn`, retried next rotation |
| `Backfill/BackfillWorker.php:27` | `PAGE_SIZE` | **100** (also `min(remaining budget, 100)`, `:105`) | cursor `offset_id` persisted per pass | — |
| `Backfill/BackfillWorker.php:33` | `MAX_ATTEMPTS` | **5** consecutive | — | `dead`; one success resets (`:142`) |
| `Backfill/BackfillWorker.php:94` | quota slice | `intdiv(intdiv(budget,2),1)` — **50% reserved** | — | budget 0 or 1 ⇒ zero requests |
| `Backfill/BackfillWorker.php:40` | flood sleep | `min(seconds, floodCap=3600)`, chunked 1s (`:195`) | — | stop flag honoured within ~1s |
| `Backfill/FetchQueue.php:20` | `MAX_ATTEMPTS` (cross-run) | **5**, seeded from the durable cursor ledger (`BackfillCommand.php:696`) | `upsertCursor` per peer | dead-lettered with reason; requeue at back (`:127-136`) |
| `Console/BackfillCommand.php:868` | sweep guard | `> 1_000_000` breaks | — | stalled-no-progress also completes the peer (`:842-844`) |
| `Console/ReindexSearchCommand.php:69` | `--batch` | **500** messages/page, keyset | — | watermark printed, not stored (`:104-113`) |
| `Store/TelegramStoreChannel.php:555` | `hardCap` | **10 000** rows, enforced per page (`:616`) | — | throws `RuntimeException` past the cap |
| `Store/ChunkPlanner.php` (via `:70`) | `PART_SIZE` | **512 KiB** | — | download loop assembles the whole object (Finding 4) |

**Bottom line on the slice's two questions.** On poison items: the **ingest** path is correctly designed (isolated per entry, capped at 3 strikes, DL is genuinely written and capped at 10k, strikes are `HDEL`'d on success so the hash self-cleans). The **routed** path is not — one throwing handler produces an unaccounted, un-dead-lettered, un-capped, re-forwarded-forever entry that aborts the entire pass, and Finding 1 is the only high-severity item here. On memory: the sharpest reachable defect is Finding 2 (`teleframe:tstore ls` on a mature bucket, unbounded `->get()` plus a per-row manifest `json_decode`); everything else on the request and ingest paths is either capped by config or bounded by an account's dialog/channel count rather than by message count.
