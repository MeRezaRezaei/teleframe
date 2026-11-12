You are L3, a READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

ABSOLUTE RULES (violating these fails the lane):
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. READ ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a named failure — report it, do not loop on it.
- Do NOT run the full test suite or phpstan.

YOUR SLICE: Retry idempotency and read-your-writes, tree-wide.

TASK A — Retry / at-least-once idempotency. Find every SIDE-EFFING operation reachable from a retry loop, consumer loop, queue consumer, daemon, backfill worker, or redelivery path in `src/`. Specifically hunt:
  - Telegram RPC sends (messages.sendMessage and friends) issued from a retry/consumer/backfill path — can a retry DUPLICATE the message to the user?
  - File deletes / unlink / rmdir — can a retry delete a file that was re-created in between (delete a NEWER file with an OLDER file's identity)?
  - Chunk uploads / resumable uploads / S3 multipart — can a retry leave orphaned parts or corrupt an assembly?
  - Manifest posts / HTTP publishes (Centrifugo publish, webhook POST) — can a retry double-publish? Is there an idempotency key?
  - Cursor advances (backfill cursor, last-id, watermark, offset) — can a retry SKIP records (advance past unprocessed) or REPLAY them? Prior wave found a last-writer-wins backfill cursor; find any cursor that can be advanced WITHOUT the work being durably done.
  - Mirror/upsert of message rows — can a retry duplicate or reorder?
For each: determine whether the operation is IDEMPOTENT (safe to repeat), IDEMPOTENT-WITH-KEY (dedupes on a stable id), or NOT IDEMPOTENT (duplicates). Give TWO concrete interleavings (A and B): retry-while-original-still-running, and crash-after-side-effect-before-ack, showing duplicate vs skip.

TASK B — Read-your-writes. Find code that:
  - reads through a cache/PSR-16 immediately after writing through the same cache but on a DIFFERENT connection or backend, where replication lag makes the read miss;
  - writes through Redis then reads through the DB (or vice versa) in the same logical operation without ordering;
  - writes to a replica/read connection and then assumes a subsequent read on the writer sees it;
  - caches a value, then the DB row changes, then a later cache read returns the stale value with no invalidation on the write path;
  - caches an entity then lazily hydrates the model from the DB, mixing a cached partial with a fresh full object (torn read).
For each, TWO concrete interleavings (A and B) showing the stale/mixed read reaching a caller.

Severity: CRITICAL (duplicate user-visible sends, silent data loss/skipped records), HIGH (duplicate processing or stale read in normal operation), MEDIUM (only under retry/crash/replication lag), LOW (theoretical).

CONFIDENCE plus explicit refutation for each. REFUTE what you can — e.g. "the id is derived deterministically from content so a retry is naturally idempotent", "the loop only retries after a successful ack", "the read and write use the same synchronous connection".

RETURN: numbered findings (severity, file:line, defect, interleaving A, interleaving B, confidence + refutation), then a COVERAGE TABLE of every side-effecting operation reachable from a retry/consumer path with (file:line | operation | idempotent? | dedup key? | verdict), and a second table for read-your-writes sites. Then "RULES OUT".

I'll start by orienting in the repo and mapping the retry/consumer/retry-loop surfaces.

Reading the core consumer/retry surfaces.

`UpdateDedup` is defined but never referenced — noted. Now the mirror write path and the cursor advances.

The cursor store does read-modify-write (`findCursor` then `updateOrInsert`) — a TOCTOU race. Let me read the backfill command's loop.

Critical thread spotted at BackfillCommand:749-762. Let me verify the ingester's refusal semantics.

Found a strong lead: cursor advances even when the batch was refused. Let me verify the ingester's refusal contract and the send paths.

Confirmed the ingest-refusal-vs-cursor-advance defect. Now the notify/send path — retry + duplicate sends.

`UserScopeTransport` has an explicit `random_id` memoization. Let me read it closely — it's the strongest refutation candidate for MTProto sends.

The MTProto memo refutes in-process retry duplicates, but the memo is in-process state. Let me check the Bot API path and publish paths.

The Centrifugo listener is the duplicate-publish candidate from the consumer path. Let me read it and the TStore listener.

Now the critical question: does `UpdateStored` re-fire on a duplicate ingest? Let me check the ingest event gate.

The emit gate is `inserted > 0`. Whether redelivery double-publishes depends on what `inserted` counts. Let me read `MirrorFactWriter::write`.

`UpdateRoutingCache::refresh()` does `DEL` then N `HSET`s — non-atomic. That's a read-your-writes hole. Now the store/upload paths.

Now the EchoEliminator write path — the read-your-writes candidate for the sends registry.

Let me verify the CacheInterface binding used by the sends registry vs the consumer path, and check the relay/PSR-16 sites.

Let me verify whether `xautoclaim` is actually reachable on the shipped adapter, and check the routed-path double-publish.

The XAUTOCLAIM reclaim is **live** despite the docblock claiming it's absent. Let me confirm the production wiring.

Confirmed: production uses `LaravelRedisAdapter`, which **does** implement `xautoclaim`. Now let me verify the TtlJanitor/SafeDelete and check the MessageSearchIndexer (a dirty file — but read-only, checking it).

I have enough. Let me verify two remaining read-your-writes candidates: the MessageSearchIndexer (dirty file) and the notify budget/PSR-16.

Found a candidate: `indexSearchRow` receives `$db` but `index()` uses the `DB` facade. Let me verify.

I have sufficient coverage. Let me confirm the two key line numbers for the final report.

I have complete coverage. Here are my findings.

---

# FINDINGS

## 1. CRITICAL — Backfill cursor advances past a page the writer REFUSED to store (silent data loss / skipped records)

**File:** `src/Laravel/Console/BackfillCommand.php:749-762` (the `onBatch` closure), with `src/Teleframe/Backfill/BackfillWorker.php:143-147` and `src/Teleframe/Providers/TeleframeServiceProvider.php:328-353`.

**Defect.** The `onBatch` seam is typed `callable(list<array>): void`. The default ingester (`TeleframeServiceProvider.php:328`) catches every `Throwable` from `UpdateIngestor::ingest()` and returns `['stored' => 0, 'reason' => '...']` — it does **not** rethrow. The `onBatch` closure reads that reason and appends it to `$ingestFailures`, then returns `void`. `BackfillWorker::process()` has no idea a batch failed: line 143 calls `$onBatch($page)`, line 146-147 reads `$page[count-1]['id']` and assigns `$offsetId = $lastId`. The offset therefore advances **as if the page were durably written**. The command then persists that advanced offset at lines 830-837 (budget) or 854-863 (full mode), and the `min()` rewind guard in `EloquentCursorStore.php:43-47` makes the advance permanent. The run exits `self::FAILURE` (line 892) but the *cursor* has already skipped the unwritten page, and `BackfillWorker` never returns the failed batch for a retry.

**Interleaving A (skip — the intended failure).**
1. `fetchPage()` returns 100 messages, ids 9000..8901 (DESC).
2. `$ingester($batch)` → `UpdateIngestor::ingest()` throws `QueryException` (deadlock, or the `tf_messages` FK/NOT NULL the clue ledger exists to catch).
3. Provider catches → returns `['stored'=>0,'reason'=>'QueryException: deadlock']`.
4. `onBatch` records the failure. Returns normally.
5. `BackfillWorker` line 147: `$offsetId = 8901`.
6. Next page fetch starts at `8901` — **ids 9000..8902 are never re-fetched.**
7. `$store->upsertCursor(... offset_id: 8901 ...)`. Re-run resumes at 8901.
**Result: 99 messages permanently absent from `tf_messages` and from search. The only evidence is one stderr line that scrolled away.** The comment at line 852-853 claims `--full` "is the line that decides whether the crawl can ever reach id 1" — it decides the opposite when a write fails.

**Interleaving B (skip across a crash).** Same as A through step 4; the process is then SIGKILLed at line 5 before `upsertCursor` — harmless, the cursor stays at 9000 and the page is re-fetched. **But** if the crash lands *after* line 6 (`upsertCursor` committed) and before the run's summary, the operator sees a clean `status:budget` line with `messages:100` while99 of those messages were never written. The count in the summary (`$messages += $result['messages']`, line 766) counts **fetched**, not stored — the exact confusion the code's own comment at 710-719 says it fixed, fixed only for the exit code, not for the cursor.

**Confidence: HIGH.** Directly readable in three files, no speculation.
**Refutation attempted and rejected:** "the run returns FAILURE so the operator knows." Rejected — the exit code does not un-advance a persisted cursor, and the next run's `terminal`/resume logic trusts the cursor. Second refutation: "the min() rewind guard prevents skipping." Rejected — the guard only prevents *backwards* movement; a forward skip is exactly what it ratifies.

---

## 2. CRITICAL — `UpdateStored` re-fires on every at-least-once redelivery → duplicate Centrifugo publish and duplicate app handlers

**File:** `src/Teleframe/Ingest/MirrorUpdateIngester.php:86-92`, gated by `inserted > 0` from `src/Schema/Mirror/MirrorFactWriter.php:719`.

**Defect.** The mirror row write is correctly idempotent — `placeRow()` uses one atomic `upsert()` on the real primary key (`MirrorFactWriter.php:1425`), so a redelivered fact converges. **But the event gate is not.** `MirrorFactWriter.php:594` states it outright: *"a converged re-delivery is an UPDATE that `inserted` counts all the same."* `inserted++` sits at line 719 immediately after `placeRow()` returns null — it counts **statements placed, not rows changed**. So a second delivery of the same update produces `inserted = 1` again, `MirrorUpdateIngester.php:86` is true, and `gateway->emit()` fires `UpdateStored` a second time. Downstream listeners are all non-idempotent by design:
- `UpdateStoredCentrifugoListener.php:46,50` — `bridge->publish()` twice to `account:{id}:updates` and `account:{id}:messages:{chatId}`.
- `UpdateStoredTstoreListener.php:90` — `upsertMedia` (that one *is* idempotent).
- Any host handler bound to `UpdateStored`.

**Interleaving A (retry-while-original-still-running).**
1. Consumer W1 reads entry `E` via XREADGROUP, claims it under consumer name `host-1-100-1`.
2. W1 ingests: `upsert()` writes the row, `inserted=1`, `UpdateStored` emitted → Centrifugo publish #1 → browser renders the message.
3. W1's `ack()` has not run yet (it is at `IngestConsumer.php:506`, *after* the emit).
4. W1 is slow (>60s — the whole ingest is inside a DB transaction with nested-source walks). W2's `reclaimStalePending()` (`IngestConsumer.php:322-356`) runs `XAUTOCLAIM` with `RECLAIM_IDLE_MS = 60_000` (line 74).
5. W2 **steals `E` and re-ingests it concurrently.** `upsert()` converges (one row), but `inserted=1` again → `UpdateStored` #2 → **Centrifugo publish #2 to the same channel while W1's publish is still in flight.**
**Result: the browser renders the message twice; any host handler subscribed to `UpdateStored` runs its side effects twice.** The docblock at `IngestConsumer.php:108-132` identifies exactly this hazard and fixes it *only* for the shared-consumer-name case; it explicitly leaves the "merely SLOW worker gets its entries stolen" case as a known, unfixed duplicate-processing path.

**Interleaving B (crash-after-side-effect-before-ack).**
1. W1 ingests `E`, emits `UpdateStored`, Centrifugo publish #1 lands.
2. Process is SIGKILLed between line 469 (ingest) and line 506 (`ack`). `E` stays PENDING in the group.
3. W2 starts, `reclaimStalePending()` XAUTOCLAIMs `E` (idle > 60s).
4. W2 re-runs `mirrorIngester($entry['update'], ...)`. `upsert()` converges — **the mirror row is correct** — but `inserted=1` → `UpdateStored` #2 → **duplicate publish, duplicate handler run.**
**Result: duplicate user-visible realtime event + duplicate host side effects, from a fully at-least-once delivery path that the code documents as safe.** The replay path (`replayDeadLetter()`, line 384) makes this routine: its own docblock at line 373-378 says a re-delivery re-applies and is "not a claim that a re-delivery is inert" — but that reasoning covers the *row*, not the *event*.

**Confidence: HIGH** for the mechanism (the code says so in its own words at `MirrorFactWriter.php:594` and `MirrorUpdateIngester.php:70-85`); **MEDIUM-HIGH** for production reachability, which depends on `XAUTOCLAIM` being present on the deployed Redis.
**Refutation attempted and rejected:** "the mirror is idempotent, so re-delivery is safe." Rejected — idempotent *row*, non-idempotent *event*. Second refutation: "the per-process consumer name fixed double-processing." Rejected — that fix addresses pending-list aliasing, not the60s steal, which is keyed on idle time regardless of name. Third: "`UpdateDedup` prevents this." Rejected — `src/Teleframe/Bus/UpdateDedup.php` **has zero references anywhere in `src/`** (grep returns only its own definition). It is dead code; no dedup is wired.

---

## 3. HIGH — Bot API `sendMessage` retried at the HTTP layer with no idempotency key → duplicate user-visible message

**File:** `src/Bot/Services/BotClient.php:53-54` (`->retry($this->retries, 100, throw: false)`, default `retries = 3`), reached from `src/Teleframe/Notify/NotificationSender.php:214` via `BotApiTransport.php:38`.

**Defect.** `BotClient::call()` wraps *every* method — including `sendMessage`/`sendDocument` — in Laravel's HTTP `retry()` with `retryWhenCallback = null`. Per `PendingRequest.php:1088` and `:1123`, a null callback means **every non-successful response and every connection exception is retried** (up to 3 attempts, 100ms apart). `throw: false` suppresses the final throw inside the client. The Bot API has **no idempotency key** — and unlike the MTProto path, there is nothing here that could supply one. This sits *underneath* `RateLimitPolicy`, so a send can be dialled up to 3 (HTTP) × 3 (policy) = 9 times.

**Interleaving A (retry-while-original-still-running — the classic ambiguous failure).**
1. `POST /bot<token>/sendMessage` reaches Telegram; Telegram **delivers** the message and returns 200.
2. The 200 is lost — gateway502, proxy hop returns nothing, TLS read truncated. (The code's own comment at `BotClient.php:71-77` names exactly these three shapes.)
3. Laravel sees a non-successful response, `retryWhenCallback` is null → `$shouldRetry = true` → **re-POSTs `sendMessage` with byte-identical params.**
4. Telegram has no `random_id` concept on the Bot API and no dedup → it delivers again.
**Result: the user receives the same notification twice, from a single `send()` call.** Note this fires with no queue, no crash, and no redelivery — plain HTTP-level retry.

**Interleaving B (crash-after-side-effect-before-ack, compounding).**
1. HTTP layer completes all 3 attempts; the message is delivered.
2. The *job* then fails downstream (e.g. `NotifyService`'s post-send handling at line 311-316 throws, or the worker is killed before the AMQP ack at `AmqpNotificationQueue.php:149`).
3. `AmqpNotificationQueue::redeliverOrDeadLetter()` (line 173-192) **re-publishes the job with `attempts+1`** — the same `jobId`, the same topic, the same text, but the Bot API path has **no memoized dedup key** (contrast `UserScopeTransport.php:421-437`, which memoizes `random_id` precisely for this).
4. A fresh worker drains it → `sendMessage` again.
**Result: up to 3 queue attempts × 3 HTTP attempts = up to 9 duplicate notifications per job.** `SyncNotificationQueue` has the same at-least-once posture.

**Confidence: HIGH** on the mechanism; **MEDIUM** on the *frequency* (requires a real transport fault).
**Refutation attempted and rejected:** "a delivered message returns 200, so a retry only happens on genuine failure." Rejected — the failure here is in the *reply path*, not the send. This is the textbook ambiguous-write case and is precisely why MTProto has `random_id` and the Bot API path has nothing. Second refutation: "`RateLimitPolicy`'s `maxAttempts` bounds it." Rejected — the policy bounds *its own* loop; the HTTP retry is a separate, invisible layer beneath `dispatch()`.

---

## 4. HIGH — `EloquentCursorStore::upsertCursor()` is read-modify-write (TOCTOU); two concurrent backfill runs lose a deeper cursor

**File:** `src/Teleframe/Backfill/EloquentCursorStore.php:33-58`.

**Defect.** Lines 33-47 read the current row (`findCursor`), compute `min($stored, $incoming)` **in PHP**, then write the result via `updateOrInsert`. The `min()` rewind guard — the mechanism that protects the crawl from regressing — is computed from a **non-locking consistent read**, then applied by a separate `INSERT ... ON DUPLICATE KEY UPDATE`. There is no transaction, no `SELECT ... FOR UPDATE`, no `GREATEST()`/`LEAST()` in the SQL itself. This is the *same* TOCTOU shape the codebase already identified and fixed in `MirrorFactWriter::placeRow()` (`MirrorFactWriter.php:1391-1425`, measured 2026-10-04, real duplicate-key failures) — the fix was applied to the mirror and **not** applied here.

**Interleaving A (retry-while-original-still-running).**
1. Run R1 has crawled deep: `offset_id = 500`.
2. Run R2 (a second `teleframe:backfill` invocation for the same account+peer — the command has no lock) is at `offset_id = 900` and calls `upsertCursor`.
3. R2 reads `stored = 900`, computes `min(900, 900) = 900`, is about to write.
4. R1 calls `upsertCursor` with `500`; R1 reads `stored = 900`, computes `min(900,500) = 500`, writes `500`. Commits.
5. R2's write lands: `offset_id = 900`.
**Result: the cursor regresses 500 → 900. The next run re-crawls 400 already-stored message pages.** Not data loss, but a large quota burn and a `status` regression. Note step 3-5 is the mirror's exact bug: `SELECT` misses the newer value, the write clobbers it.

**Interleaving B (crash-after-side-effect-before-ack — the min() is not even reached).**
1. Run R1 is mid-page at `offset_id = 700`, has written 100 messages.
2. R2 concurrently reads `stored = 0` (fresh peer, no row yet), computes `max(0, 900) = 900`, writes `900`.
3. R1 writes `min(0→stale, 700)`; depending on which read wins the rewind guard may keep `700` or be overwritten by `900`.
**Result: the crawl resumes at an offset that has never been verified as durable**, and in the `$stored === 0` branch (`line 44`) `max(0, $incoming)` has no guard at all against a concurrent deeper write.

**Confidence: MEDIUM-HIGH.** The TOCTOU is unambiguous in the code. Whether two concurrent runs actually occur depends on operator practice — the command does not take a lock, so nothing prevents it.
**Refutation attempted and rejected:** "`--restart` and the loop are single-threaded." Rejected — a single-threaded *loop* does not prevent two *invocations*; `teleframe:backfill` is a CLI command with no advisory lock, and `SuperviseCommand`/`DaemonCommand` can drive peers concurrently. Second refutation: "the min() guard is conservative, so a lost update is harmless." Rejected — `min()` protects against the *write* direction, not against a stale *read*; a stale read of a *larger* value produces exactly the regression above.

---

## 5. HIGH — `UpdateRoutingCache::refresh()` is `DEL` + N×`HSET` with no atomicity and no TTL → hot-path reads see a partial or permanently-empty routing table

**File:** `src/Teleframe/Ingest/UpdateRoutingCache.php:42-72`, read by `src/Teleframe/Ingest/UpdateRouter.php:88-133`.

**Defect.** `refresh()` issues `DEL $key` (line 46), then queries the DB (49-52), then issues one `HSET` per rule (59-63). Between the `DEL` and the last `HSET` the hash is **empty**; between `HSET`s it is **partially populated**. The reader, `UpdateRouter::mode()`, treats a cache hit as authoritative (line 91-94) and only falls back to the DB on a **complete miss** (line 106). There is no version counter, no `MULTI`/`WATCH`, no read-through repair, and — critically — **no TTL and no invalidation-on-read**, so if the DB query at line 49 throws (the `catch (\Exception)` at line 53 sets `$rules = []`), the key stays deleted *forever* until the next observer event. Every routing decision then permanently takes the DB path (correct, but the cache is dead) — or, if the throw happened *after* some `HSET`s, a stale subset persists.

**Interleaving A (write-then-read-your-writes, same process).**
1. Operator runs `php artisan teleframe:routing 7 --peer=42 --peer-id=99 --mode=act_on`.
2. `updateOrCreate` commits the row; `RoutingSettingsObserver::updated()` fires → `refresh()`.
3. `DEL tg:routing:rules:7` executes. A concurrent ingest for account 7 lands here and calls `UpdateRouter::mode(7, 3, 99)`.
4. `cache->mode()` returns `null` for **both** the per-peer field and the account-default field → falls through to the DB at line 107.
5. If the DB read at line 49-52 has *not yet* committed on the writer's connection (or the observer's `refresh()` is running inside the Eloquent `updated` event, which fires **before** the surrounding transaction commits in a host that wraps `updateOrCreate`), the reader sees the **old** routing table.
**Result: an `act_on` peer is classified `store_only` for this update — the `UpdateStored` event is NOT emitted, and the update is silently never dispatched to handlers.** `RoutingModeCommand.php:118` immediately re-reads `new UpdateRouter(DB::connection())` (DB-only, no cache) and prints `resolved` from the DB — so the operator is told `act_on` while the hot path is still serving `store_only`. The command's own catch block at 102-116 even acknowledges "the Redis routing table may be stale", but only for the *throw* case.

**Interleaving B (partial cache + no invalidation).**
1. `refresh()` deletes the key and re-adds 3 of 5 rules, then the process is killed (or `HSET` #4 throws a connection error — `refresh()` has no try/catch around the `HSET` loop).
2. The key now holds rules #1-#3 only. There is **no TTL on this key** (contrast `UpdateDedup::mark()` which does `expire()`, and `RelaySessionRegistry` which sets `$this->ttl`).
3. Every subsequent `UpdateRouter::mode()` for peers covered by rules #4-#5 misses the cache. Because `mode()` falls back to the DB, routing stays *correct* — but only if the DB read succeeds. If the bus Redis and the DB are healthy this is a silent performance cliff; if `refresh()`'s own DB query threw once and left the key empty, **the hot path runs on the DB for every single update indefinitely, with nothing reporting it.**

**Confidence: HIGH** for the non-atomicity (unambiguous from the code); **MEDIUM** for the stale-read outcome, which depends on the observer firing inside an open transaction.
**Refutation attempted and partially accepted:** "a cache miss falls back to the DB, so a stale read is impossible." **Partially correct** — a *complete* miss is safe. The defect is the **partial** state and the **pre-commit** window. Second refutation: "`UpdateRoutingRule::query()->updateOrCreate()` is not in a transaction, so the observer sees committed data." Rejected as a general guarantee — Eloquent fires `updated` synchronously inside `save()`, and any host that wraps the call in `DB::transaction()` (a documented Laravel pattern, and one this repo itself uses everywhere else — `MirrorIngesterFactory.php:110`, `buildResultRoute()` at line 246) makes the observer read pre-commit. **There is no `ShouldHandleEventsAfterCommit` on `RoutingSettingsObserver` or `UpdateRoutingRule`** (grep confirms zero hits), which is exactly the mechanism that would close this.

---

## 6. MEDIUM — `NotifyService` unlinks the attachment after a send whose queue-retry may still be pending

**File:** `src/Teleframe/Notify/NotifyService.php:311-316`.

**Defect.** After a successful send the worker unlinks the temp attachment (line 314). This is correct for the in-process path. But the AMQP queue's `redeliverOrDeadLetter()` can re-publish the job *after* the handler returns successfully but *before* the broker ack (`AmqpNotificationQueue.php:145` runs in the `catch`, `:149` acks in the `finally`) — and the redelivered job's `attachment.path` now points at a deleted file. `StoreService::putFromJob` guards this exact hazard (`StoreService.php:217-223`, "The temp file is removed ONLY after the upload returned"), but `NotifyService` has no equivalent guard for its own unlink, and `AttachmentFile`/the job carry a path with no existence re-check on the retry leg.

**Interleaving A:** handler sends successfully → unlink → a transient broker hiccup makes the republish at line 145 throw → `consume()`'s `finally` still acks (line 149) → job lost entirely (message content gone with the file).
**Interleaving B:** handler sends successfully → unlink → worker killed before ack → broker redelivers → `NotifyService` re-sends with a missing attachment path → either a throw (retried to DL) or a caption-less message.

**Confidence: MEDIUM.** The code paths are real; whether the queue driver in use is AMQP or sync determines reachability.
**Refutation attempted and partially accepted:** "the offline-marker guard at line 298 returns before the unlink." Accepted for the *offline* case only — it does not cover the post-send broker failure.

---

## 7. MEDIUM — `RelayActiveAccount::switchFor()` writes the context and bumps the generation as two non-atomic steps

**File:** `src/Laravel/Services/RelayActiveAccount.php:81-93`.

**Defect.** `switchFor()` does `cache->set(context)` (81-89) then `bumpGeneration()` (91) — two separate round trips with no lock or transaction between them. A long-lived consumer polling `currentGenerationFor()` (line 107-110) to detect a switch can observe generation `N+1` while a concurrent reader of `currentFor()` still sees the context for switch `N`, or vice versa.

**Interleaving A:** switch to account 5 → `set` commits. Switch to account 6 → `set` commits, then `INCR`. A consumer reading `currentFor()` between the two `set`s sees account 5 while `currentGenerationFor()` already reports the generation bumped by switch 6 — the consumer re-seats to a scope it did not intend.
**Interleaving B:** the plain-PSR-16 fallback loop (143-150) reads baseline `N`, another writer also reads `N`, both write `N+1` — **one bump is silently subsumed** (documented at 126-129, and a real lost-update for consumers whose only change-detection signal is the generation value).

**Confidence: MEDIUM.** On a Redis-backed Laravel `Repository` the `INCR` fast path (135-141) is genuinely atomic; the residual is the plain-PSR-16 path and the set/bump ordering gap, which affects **all** stores.
**Refutation attempted and accepted in part:** "the context write is immutable and a stale read is harmless." Accepted — `RelayContext` carries no secret and the wrong terminal is rebuilt lazily. Downgraded from HIGH accordingly.

---

# COVERAGE TABLE — side-effecting operations reachable from a retry / consumer / redelivery path

| # | file:line | operation | idempotent? | dedup key | verdict |
|---|---|---|---|---|---|
| 1 | `MirrorFactWriter.php:1425` | `upsert()` mirror row (real PK) | **YES** | table PK (`account_id`,`id`) | SAFE — converges |
| 2 | `MirrorUpdateIngester.php:86-92` | emit `UpdateStored` on `inserted > 0` | **NO** | none | **DUPLICATE** — `inserted` counts a converged UPDATE as placed |
| 3 | `UpdateStoredCentrifugoListener.php:46,50` | Centrifugo `publish()` | **NO** | none | **DUPLICATE** — no idempotency key on the wire |
| 4 | `UpdateStoredTstoreListener.php:90` | `upsertMedia()` | **YES** | `(account_id,bucket,msg_id)` | SAFE |
| 5 | `IngestConsumer.php:452` | `XADD` to routed target stream | **NO** | none | **DUPLICATE** — entry id is *not* carried into the new stream; redelivery appends a second copy under a fresh id |
| 6 | `IngestConsumer.php:456` | `onRouted` handler fan-out | **NO** | none | **DUPLICATE** — same trigger as #2/#5 |
| 7 | `IngestConsumer.php:469` | `mirrorIngester()` | mixed | — | row safe (#1), event unsafe (#2) |
| 8 | `IngestConsumer.php:471` | `Teleclient::ingest()` (BC path) | not verified | — | not reached when a mirror ingester is bound |
| 9 | `IngestConsumer.php:577` | `XADD` to dead-letter stream | **NO** | none | duplicate DL entries on double-crash — bounded by `DL_MAXLEN` |
| 10 | `IngestConsumer.php:406-408` | `XADD` replay + `XDEL` | **at-least-once** | none | **DUPLICATE** — documented at :367; replay is not deduped |
| 11 | `IngestConsumer.php:338` | `XAUTOCLAIM` steal (60s) | **NO** | none | **DUPLICATE** — steals from a *live, slow* worker |
| 12 | `IngestConsumer.php:519-527` | strike counter `HSET`/`EXPIRE` | mostly | entry id | read-modify-write; benign (monotonic intent) |
| 13 | `BotClient.php:54` | HTTP `retry()` on `sendMessage` | **NO** | **none** | **DUPLICATE USER-VISIBLE** |
| 14 | `RateLimitPolicy.php:153-221` | policy-level re-dial | **NO** (bot) / partly (MTProto) | `random_id` memo on MTProto only | duplicate on the bot path |
| 15 | `UserScopeTransport.php:421-437` | `random_id` memo | **YES** within process/120s | `md5(serialize($params))` | SAFE in-process; **lost across a worker restart** |
| 16 | `UserScopeTransport.php:458` | clear memo on success | n/a | — | correct; widens the safe window |
| 17 | `AmqpNotificationQueue.php:191` | re-publish `attempts+1` | **NO** | none (Bot API path) | **DUPLICATE** combined with #13 |
| 18 | `AmqpNotificationQueue.php:187` | `publishDead()` | **NO** | none | duplicate DL entries |
| 19 | `AmqpUploadQueue.php:164` | re-publish upload `attempts+1` | **YES** | `bucket`+`name` overwrite | SAFE — same object key |
| 20 | `AmqpUploadQueue.php:162` | dead-letter upload | **NO** | none | benign |
| 21 | `StoreService.php:223` | `unlink($job->sourcePath)` after upload | **NO** | — | **LOSES RETRY** — see note below |
| 22 | `StoreService.php:1280` | `discardJobSource()` unlink | **NO** | — | bounded: enqueue-failed path only, caller-supplied paths excluded (1276-1278) |
| 23 | `EloquentStoreIndex.php:24,62,115` | `updateOrInsert` bucket/object/media | **YES** | natural composite key | SAFE |
| 24 | `EloquentCursorStore.php:49` | cursor `updateOrInsert` | **NO** | `(account_id,peer_key)` | **REGRESSION** — see finding4 |
| 25 | `BackfillWorker.php:147` | `$offsetId = $lastId` after `$onBatch` | **NO** | none | **SKIP** — see finding 1 |
| 26 | `BackfillCommand.php:830,854` | cursor persist on requeue | **NO** | — | ratifies the skip |
| 27 | `MirrorFactWriter.php:1251` → `MessageSearchIndexer.php:404,426` | search index `DELETE` then `INSERT` | **YES** (replace) | `(account_id,peer_type,peer_id,id)` | SAFE *if* transactional — see RYW #3 |
| 28 | `MessageSearchIndexer.php:441,467` | `forget`/`forgetMany` delete | **YES** | same key | SAFE — over-broad by design |
| 29 | `TtlJanitor.php:64-70` | TTL batched delete loop | **YES** | — | SAFE — terminates when `< batchSize` |
| 30 | `UpdateRoutingCache.php:46` | `DEL` routing hash | **NO** | none | **PARTIAL-CACHE** — see finding 5 |
| 31 | `UpdateRoutingCache.php:59` | `HSET` per rule | **YES** | field key | non-atomic as a group |
| 32 | `Backup/Pruner.php:104` | `$vault->delete($name)` | **not verified** | name | not reachable from the surveyed retry paths |
| 33 | `UpdateIngestor.php:1217` | `random_id` from action, stored | **YES** | wire value | data only |
| 34 | `SelfOriginatedClassifier.php:95` | PSR-16 sends-registry `get` | **NO** (miss = not self) | `random_id`/`msg_id` | see RYW #1 |

**Note on #21:** `putFromJob` unlinks only **after** `uploadInline` returns, and the code comment (217-223) says this was deliberately moved out of a `finally` for exactly this reason. It is **not** safe against a *concurrent* second worker draining the same job (worker A unlinks while worker B is between its `is_file()` check at line 189 and its `fopen` at 199) — but AMQP delivers one envelope to one consumer, so this needs a duplicate-envelope source. Downgraded to LOW in practice; listed here for completeness.

---

# READ-YOUR-WRITES TABLE

| # | site | pattern | interleaving A | interleaving B | severity |
|---|---|---|---|---|---|
| RYW-1 | `UserScopeTransport.php:421-437` (write) ↔ `SelfOriginatedClassifier.php:95` / `EchoEliminator.php:110` (read) | Send-time PSR-16 registry, written by the **send process**, read by the **ingest/consumer process** | Send succeeds in the app process; `rememberSend()` writes `teleframe.handler.sends:{acct}:{random_id}` to Redis. The consumer's `EchoEliminator` reads it on a **different connection**. Under Redis replication (or a `file`/`array` cache store in a multi-process host) the read **misses** → the frame is NOT classified self-originated → an `act_on` handler **reacts to its own echo**, and the `out`-flag fallback in `SelfOriginatedClassifier.php:55-72` is the only thing that may still catch it. | Write succeeds on the writer; the key is written with a 3600s TTL (`EchoEliminator.php:57`) but a **process-local `array`/`file` store** means the consumer's store has no entry at all. Every self-send becomes an echo-loop candidate. | **HIGH** |
| RYW-2 | `UpdateRoutingCache.php:42-72` (write) ↔ `UpdateRouter.php:88-133` (read) | Redis hot cache written by the settings observer, read by the ingest hot path, with a DB fallback | `DEL` + partial `HSET` window → reader sees an **empty or partial** hash. A complete miss falls to the DB (safe); a **partial** hit for the account-default field (`UpdateRouter.php:96-103`) returns `store_only` and **short-circuits before the DB per-peer query** → an `act_on` peer silently suppressed. | Observer's `refresh()` reads the DB **inside** the Eloquent `updated` event, before the host's transaction commits → the cache is populated with the **pre-commit** table and, having no TTL, **stays wrong** until the next settings write. | **HIGH** (finding 5) |
| RYW-3 | `MirrorFactWriter.php:1251` → `MessageSearchIndexer.php:404,426` | The writer receives `$db` (the transaction connection) but `index()` uses the **`DB` facade** (`MessageSearchIndexer.php:7`) | Inside the ingest transaction on connection A, `upsert()` writes `tf_messages`. `index()` then issues `DB::table('tf_message_search')` on the **default** connection. If the host's default connection ≠ A (multi-tenant / read-write split), the `DELETE`+`INSERT` happens **outside** the transaction → a crash between them leaves the message **permanently unsearchable** with no error (the write is deliberately silent — `MirrorFactWriter.php:1206-1210`). | Same, in the other order: the search row commits before `tf_messages` does, then the mirror transaction rolls back → an **orphan token row** whose join target does not exist. | **MEDIUM** |
| RYW-4 | `RelayActiveAccount.php:81-93` | Context `set` and generation `INCR` as two un-atomic steps | Reader sees generation `N+1` with context from switch `N` → re-seats to the wrong scope. | Two plain-PSR-16 writers read baseline `N`, both write `N+1` → **one generation bump is lost**, and a consumer watching only the generation **misses a switch entirely**. | **MEDIUM** (finding 7) |
| RYW-5 | `RelaySessionRegistry.php:206-228` | Index RMW guarded by a `SET NX EX` lock, with a **non-atomic fallback** | On a plain PSR-16 store the lock is skipped (line 208) and the RMW runs bare → concurrent `start()`/`stop()` **lose an index entry** → a live session becomes invisible to `active()`. | A holder dies holding the lock (10s TTL); within that window every other writer takes the fallback path and races. | **LOW** (documented at :200-204) |
| RYW-6 | `MessageSearchIndexer.php:404-426` | `DELETE`-then-`INSERT` replace, **not wrapped in its own transaction** | Concurrent re-index of the same message: writer A's `DELETE` lands, writer B's `INSERT` lands, then A's `INSERT` → **duplicate token rows** for one message. | Editor changes text "cats"→"dogs"; A's delete commits, A's insert fails (connection drop) → the message is **permanently unsearchable** until reindexed. | **MEDIUM** (this file is currently dirty under another lane) |

---

# RULES OUT

**Refuted / not defects — stated so they are not re-reported:**

1. **Mirror row duplication.** `MirrorFactWriter::placeRow()` (line 1425) is a single atomic `upsert()` on the introspected real primary key, with a dated, measured justification for why `updateOrInsert` was replaced (MySQL REPEATABLE READ TOCTOU). The mirror *rows* cannot duplicate. Only the *event* can (finding 2).

2. **MTProto `sendMessage` duplication on in-process retry.** `UserScopeTransport.php:421-437` memoizes `random_id` per `md5(serialize($params))` for 120s and clears it only on success (line 458). `RateLimitPolicy` re-issues byte-identical `$params`, so an in-process retry is genuinely deduped by Telegram. **This is a correct, well-designed defence** — and it is exactly why the Bot API path (finding 3) is a defect by contrast: the same design was not carried across.

3. **Store index duplication.** `EloquentStoreIndex` uses `updateOrInsert` on all three natural composite keys (24, 62, 115). Idempotent.

4. **Store upload duplication on queue retry.** `AmqpUploadQueue.php:164` re-publishes with the same `bucket` + `name`; the upload overwrites the same object key. Idempotent.

5. **`replayDeadLetter()` duplicates.** Acknowledged as at-least-once in its own docblock (line 367). Real, but operator-triggered and bounded — reported only as part of the finding-2 event chain, not as a separate defect.

6. **`TtlJanitor::sweep()` infinite loop.** The do/while terminates because `$deleted` drops below `batchSize`. No spin risk.

7. **Backfill cursor regression from a single-threaded loop.** `BackfillWorker` genuinely has no internal concurrency. Finding 4 requires two *invocations*, which the command does not prevent but also does not itself create.

8. **`UpdateDedup` as a dedup defence.** **Not a defence.** `src/Teleframe/Bus/UpdateDedup.php` has zero references in `src/` — it is dead code. No ingest-path dedup exists. If a future lane wires it, findings 2 and 5 would both be materially reduced.

9. **`UpdateRoutingCache` complete-miss staleness.** A *complete* miss is safe — `UpdateRouter::mode()` falls through to the DB. The defect is specifically the **partial** state and the **pre-commit** window.

10. **Stage-state lost updates.** `StageState::advance()` (line 65-82) is a read-modify-write on PSR-16 with no CAS, so concurrent `advance()` calls for one account **do** lose an update. Excluded from the findings above only because the stage flow is driven by sequential inbound messages for a single account, making genuine concurrency unlikely — flagging it here rather than inflating the count.

---

**Highest-value next step:** findings 1 and 2 are both *silent* — neither produces an error an operator would see. If only one is fixed, fix **#2**: wiring the existing-but-dead `UpdateDedup` (or gating `UpdateStored` on a real converge signal rather than the `inserted` counter) removes the duplicate-publish and duplicate-handler class entirely, including via `replayDeadLetter()` and the60s `XAUTOCLAIM` steal.
