L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: CONCURRENCY & ATOMICITY, tree-wide. Prior waves already found FOUR separate races (a stale-context cross-tenant dispatch, an unlocked read-modify-write in the session registry, a last-writer-wins backfill cursor, and a PSR-16 write-then-bump). This lane exists to find the REST.

HUNT:
1. Every PSR-16 / cache usage in `src/`: find all read-modify-write sequences and ask whether the pair is atomic. A PSR-16 implementation offers NO atomic multi-key operation in this codebase — so every "set key then set index" or "set then bump generation" is a race. ENUMERATE them all with file:line. For each: what two interleavings corrupt what.
2. Every `DB::table(...)->updateOrInsert` / `upsert` / `firstOrCreate` / `updateOrCreate` in `src/`: for each, is the read-then-write inside a transaction? Is there a unique constraint backing it? Without both, two writers can both miss and both insert.
3. Redis: every `HSET`/`HSETNX`/`SET`+`EXPIRE`/`LPUSH`+`LTRIM`/`XADD`+trim sequence. Find any where the second command is not in the same round-trip or atomic script, so a crash between them leaves permanent state (e.g. a key with no TTL = unbounded memory, or a stream trimmed below its last-delivered-id).
4. Locking: grep for `lockForUpdate`, `sharedLock`, `Cache::lock`, `flock`, `SELECT … FOR UPDATE`, Redis `SET NX`. Find every critical section that CLAIMS to be protected and verify the lock actually covers the read AND the write (a lock taken after the read protects nothing). Prior wave found a lock that covered only the index, never the key+index pair.
5. Transaction scope: any `DB::transaction` whose closure performs NETWORK I/O (an HTTP publish, a Telegram RPC) while holding row locks. One prior finding: Centrifugo publish inside an open transaction. Find ALL such sites. Also: a transaction opened then closed on a DIFFERENT connection than the one the writes used.
6. Idempotency of retried work: for every side-effecting operation reachable from a retry/consumer loop (file delete, Telegram send, chunk upload, manifest post, cursor advance), determine whether a retry can duplicate or skip it.
7. Read-your-writes: code that reads through a cache immediately after writing through the same cache on a different connection, or vice versa.

METHOD: for each finding give TWO concrete interleavings (A/B) showing the corruption. Only reachable defects. REFUTE each suspicion where you can.

You MAY nest children (L3, depth cap 5) — split PSR-16/cache | DB/transaction | Redis/locks. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, the two interleavings, confidence+refutation) PLUS a coverage table of every PSR-16 and every updateOrInsert/upsert site with atomic-protected yes/no. Then "RULES OUT".

I'll start by orienting in the codebase, then fan out parallel read-only sub-lanes as explicitly authorized.

Dispatching 4 parallel L3 lanes now, then continuing my own cross-cutting pass while they run.

Found the strike counter race. Let me continue on other seams.

Confirmed independently: `RelayTicketBroker`'s Lua GETDEL uses an unprefixed key while `put()` goes through the prefixed path. Waiting on the last lane.

All four L3 lanes returned. Verifying the two highest-value cross-lane claims before I synthesize.

All four L3 lanes are collected. Here is the consolidated report.

---

# CONCURRENCY & ATOMICITY HUNT — teleframe

**Lane hygiene:** read-only throughout. Nothing edited, created, staged, committed, reverted, stashed or checked out; no migration; no `artisan teleframe:*`; no DB write; no phpunit/phpstan. Every command bounded with `timeout -k 5` (10–40 s). No exit-124. ~25 concurrent lanes' dirty tree left untouched.

**Method:** 4 parallel L3 lanes (PSR-16/cache · DB/transaction · Redis/locks · retry-idempotency) plus a parent cross-cutting pass. Findings below are the **merged, de-duplicated** set; where lanes disagreed I adjudicate explicitly.

---

# FINDINGS

## 1. CRITICAL — Backfill cursor advances past a page the writer refused to store
**`src/Teleframe/Backfill/BackfillWorker.php:143-147` + `src/Laravel/Console/BackfillCommand.php:749-762`**

`onBatch` is typed `callable(list<array>): void`. The default ingester (`TeleframeServiceProvider.php:327-353`) catches every `Throwable` and returns `['stored'=>0,'reason'=>...]` — **it does not rethrow**. The `onBatch` closure appends the reason to `$ingestFailures` and returns `void`. `BackfillWorker` cannot see failure: line 143 calls `$onBatch($page)`, lines 146-147 then set `$offsetId = $lastId`. The offset advances **as if the page were durable**, and `EloquentCursorStore`'s `min()` rewind guard ratifies the forward skip permanently.

- **A — skip.** `fetchPage()` returns ids 9000..8901. `UpdateIngestor::ingest()` throws (deadlock / FK / NOT NULL). Provider catches → `stored=0, reason='QueryException…'`. `onBatch` records it and returns. Worker sets `offsetId = 8901`. Next page starts at 8901 → **ids 9000..8902 are never re-fetched.** 99 messages permanently absent from `tf_messages` and from search.
- **B — skip + clean-looking summary.** Same through the offset assignment, then the run persists it (`BackfillCommand.php:830/854`) and exits `FAILURE`. If the crash lands after `upsertCursor` commits, the operator sees `messages:100` (counted **fetched**, not stored, at `BackfillCommand.php:766`) and a plausible status line.

**Confidence HIGH.** Verified in all three files. **Refutation rejected:** "the exit code warns the operator" — an exit code does not un-advance a persisted cursor, and the next run's resume trusts it. The `min()` guard only prevents *backwards* movement; a forward skip is exactly what it ratifies. **Overlap with prior waves: none.** This is the only finding in this hunt that is both silent and unrecoverable.

---

## 2. HIGH — `UpdateStored` re-fires on every at-least-once redelivery → duplicate publish, duplicate handlers
**`src/Teleframe/Ingest/MirrorUpdateIngester.php:86` (gate) ← `src/Schema/Mirror/MirrorFactWriter.php:719`**

The mirror **row** is correctly idempotent (`MirrorFactWriter.php:1425` = one atomic `upsert()` on the introspected PK). The **event** is not. `MirrorFactWriter.php:592-594` states it outright: *"a converged re-delivery is an UPDATE that `inserted` counts all the same."* `inserted++` counts **statements placed, not rows changed**, so a second delivery yields `inserted=1` again → `gateway->emit()` fires again.

- **A — retry-while-original-runs.** W1 reads entry E, ingests, emits → Centrifugo publish #1 → browser renders. W1's `ack()` (`:506`) has not run. W1 stalls >60 s (`RECLAIM_IDLE_MS`, `:74`). W2's `XAUTOCLAIM` (`:338`) **steals E from the live worker** and re-ingests. `upsert()` converges; `inserted=1` again → **publish #2 to the same channel.**
- **B — crash-after-side-effect-before-ack.** W1 emits, is SIGKILLed between `:469` and `:506`. E stays PENDING. W2 XAUTOCLAIMs and replays → duplicate publish + duplicate host handlers.

**Confidence HIGH** (the code says so in its own words), **MEDIUM-HIGH reachability** (depends on XAUTOCLAIM being present — `LaravelRedisAdapter.php:116-124` exposes it; confirmed). **Refutation rejected:** "the mirror is idempotent so redelivery is safe" — idempotent *row*, non-idempotent *event*. Rejected: "`UpdateDedup` prevents this" — `src/Teleframe/Bus/UpdateDedup.php` has **zero references anywhere in `src/`**; it is dead code and no ingest-path dedup is wired. Rejected: "the per-consumer-name fix prevents double-processing" — that fixed pending-list aliasing, not the idle-time steal.

**Compounding (DB lane, same root):** on the bus path this emit runs **inside the open transaction** — see Finding 11.

---

## 3. HIGH — `updateOrInsert` is a TOC-TOU pair on9 sites that all have a primary key — so the loser *raises* and rolls back the page
**`src/Teleframe/Ingest/UpdateIngestor.php:615, 830, 1151, 1162, 1172, 1183, 1189, 1197, 1210`**

`updateOrInsert()` issues a **non-locking** `SELECT`, decides, then takes a locking `UPDATE`/`INSERT`. Every key here has a real PRIMARY (`tf_messages (account_id,peer_type,peer_id,id)`; `tf_updates (account_id,seq,position)`; the `tf_updates_*` children likewise). The PK is precisely why the loser does not silently corrupt — **it raises**, and `UpdateIngestor` has **no try/catch anywhere in the class**.

This is the exact defect that was measured and fixed in the sibling writer: `MirrorFactWriter.php:1391-1435` documents the TOC-TOU with a live log (`Duplicate entry '1724372757-5633995061' for key 'tf_users.PRIMARY'`, 39 pages stored / 10 discarded) and replaced `updateOrInsert` with one atomic `upsert()`. **`UpdateIngestor` was never given the same treatment**, and both write the same tables from different processes.

- **A — page loss.** Backfill worker A: `BEGIN`, SELECT finds 0 rows. Daemon worker B delivers the same message and commits. A's INSERT → `Duplicate entry … for key 'tf_messages.PRIMARY'`, uncaught → rolls back the **entire enclosing page** (every message in the fetched batch), and for a nested message additionally the `tf_updates` fact row + 17 children.
- **B — poison-pill replay.** A's SELECT returns 0, A stalls >60 s. B XAUTOCLAIMs, writes, commits. A resumes → duplicate key → rollback → entry stays pending, retries, dead-letters a message **already correctly stored**. `replayDeadLetter()` re-publishes it; the collision recurs.

**Confidence HIGH** on mechanism, **MEDIUM-HIGH** on reachability (needs two concurrent writers on one account: daemon + backfill, or two daemons). **Refutation rejected:** "`updateOrInsert` is one call so it's atomic" — refuted by the vendor path the sibling file cites and the measured log it quotes. Rejected: "backfill is single-writer" — it is wired as the **fallback** bus route at `IngestConsumer.php:471` whenever `mirrorIngester` is null, and `Teleclient::ingest()` is public.

**Doc drift, flagged separately:** `IngestConsumer.php:475` asserts *"the mirror ingest is idempotent because `MirrorFactWriter::write()` converges … via `updateOrInsert`"* — it names a call that file no longer makes. The claim is true for `MirrorFactWriter`, false for `UpdateIngestor`.

---

## 4. HIGH — `ReplayDedup` check-then-set admits exactly the duplicate it exists to prevent
**`src/Teleframe/Handler/Middleware/ReplayDedup.php:57-65`**

`$this->seen->has($key)` (RT1) → decision → `$this->seen->set($key, true, $ttl)` (RT2). Two round-trips with the gate between them. **The atomic form exists in this very codebase and is unused**: `Repository::add()` (SET NX EX) is used at `RelaySessionRegistry.php:210`, and `RedisStore::add()` is Lua-backed in vendor.

- **A — dedup defeated.** Bus redelivers update U to W1 and W2 (the Finding 2 steal path). Both `has()` → false. Both `set()`. Both run every downstream user handler. Duplicate Telegram sends, duplicate rows. `seenReplays` stays 0 — the ops counter under-reports its own failure.
- **B — false drop of the legitimate copy.** D1 `has` → false, `set`, proceeds. D2 (the real delivery) `has` → true → **dropped as a "replay"**. A genuine update is silently swallowed and never reaches a handler. There is no sequence number to distinguish them.

**Confidence HIGH** (two-call TOCTOU, no `add()`). **Severity MEDIUM-HIGH:** the window is one cache RTT and the event path has PK idempotency as a second line. **Refutation rejected:** "PSR-16 has no atomic add" — the codebase itself uses it. This is an oversight, not a platform limit.

---

## 5. HIGH — `RelaySessionRegistry`: the index lock is abandoned precisely when contention proves it is needed
**`src/Teleframe/Control/RelaySessionRegistry.php:206-228`**

Three independent lanes converged here; the sharpest form wins. `updateIndex()` takes `add(LOCK, token, 10)`; **if `add()` returns false it does not wait and does not fail — it falls through to the fully unlocked RMW at `:225-227`.**

- **A — lost index entry → live session becomes invisible.** `start(7)` wins the lock, reads index `[5]`. `start(9)`'s `add()` returns **false** (a *live* holder — `RedisStore::add` is `SET NX EX`, which fails on any existing key, not only a dead one) → falls through unlocked, also reads `[5]`, writes `[5,9]`. Holder then writes its stale `[5,7]`, **overwriting 9**. `relay:session:9` is live for 300 s with a real TTL, but absent from the index. `active()` iterates the *index* → the dashboard shows account 9 offline while it is genuinely relaying, with no self-heal (nothing ever rebuilds the index from the key space).
- **B — stale index outlives its session.** Concurrent `stop(9)` and `start(9)` land out of order → index says active, key says stopped (or the reverse) for the full index TTL.

**Confidence HIGH.** **Refutation rejected (this is the sharp point):** "the fall-through is documented as best-effort for plain PSR-16 caches with no inter-process concurrency" — the docblock at `:201-205` says exactly that, and it is the **wrong condition**. Here `instanceof Repository` was **true**, the store is Laravel/Redis, and `add()` failed **because of real cross-process contention**. The code drops to unlocked on a Redis-backed store exactly when exclusion is required.

**Known-overlap portion** (reported by a prior wave, restated for completeness): the lock covers the **index** only — `write()` (`:89-101`) does `set(session)` then `addIndexEntry()`, and `stop()` (`:63-67`) does `delete(session)` then `dropIndexEntry()`. The key+index pair is never under one lock, so a crash between them leaves a live session unindexed or an index entry with no session. Severity for that half: MEDIUM (both keys carry TTLs, so nothing leaks forever).

---

## 6. HIGH — Bot API `sendMessage` is retried at the HTTP layer with no idempotency key
**`src/Bot/Services/BotClient.php:53-54` (default `retries = 3`) ← `src/Teleframe/Notify/NotificationSender.php:214`**

`BotClient::call()` wraps *every* method — including `sendMessage`/`sendDocument` — in Laravel HTTP `retry()` with `retryWhenCallback = null`, which retries **every** non-2xx response and every connection exception. `throw: false` suppresses the final throw inside the client. The Bot API has **no idempotency key** and nothing on this path could supply one. This sits *beneath* `RateLimitPolicy`, so one send can be dialled up to 3 (HTTP) × 3 (policy) = 9 times.

- **A — retry-while-original-runs (ambiguous write).** Telegram **delivers** the message and returns 200; the 200 is lost (gateway 502 / truncated TLS read — the code's own comment at `:71-77` names these three shapes). Laravel sees non-success, callback is null → **re-POSTs byte-identical params.** Telegram has no `random_id` on the Bot API → delivers again. **The user gets the same notification twice from one `send()` call** — no queue, no crash, no redelivery involved.
- **B — compounding.** HTTP layer completes all 3 attempts and the message is delivered; the *job* then fails downstream or the worker dies before the AMQP ack. `redeliverOrDeadLetter()` re-publishes with `attempts+1` — same job, same text, and the Bot path has **no memoized dedup key**. Up to 9 duplicates per job.

**Confidence HIGH** on mechanism, **MEDIUM** on frequency (needs a real transport fault). **Refutation rejected:** "a delivered message returns 200 so a retry only happens on genuine failure" — the failure here is in the **reply path**, not the send. This is the textbook ambiguous write, and it is precisely why MTProto has `random_id` and this path has nothing.

**The contrast is the evidence:** `UserScopeTransport.php:421-437` memoizes `random_id` per `md5(serialize($params))` for 120 s and clears it only on success (`:458`) — a correct, deliberate defence for MTProto. The same design was simply not carried across to the Bot path.

---

## 7. HIGH — `RelayTicketBroker`'s "atomic" Lua GETDEL misses the Redis prefix, so the atomic path **never fires** on a prefixed store
**`src/Laravel/Services/RelayTicketBroker.php:198, 208, 210`**

`mint()` writes through `$this->cache->put()` (`:82`), which `RedisStore::put()` resolves as `$connection->setex($this->prefix.$key, …)` (`vendor/.../Cache/RedisStore.php:135-138`). `consumePayload()` then evaluates `REDEEM_SCRIPT` against the **bare** `$key` — `eval` talks to the server directly and does **not** apply the store prefix. Laravel's default prefix is non-empty (`vendor/laravel/framework/config/cache.php:126`).

The sibling implementation got this right **and says why**: `RedisAtomicCacheStore::prefixed()` (`:204-209`) — *"the script talks to the server directly and must carry the same prefix or it would GETDEL a different physical key than PSR-16 set() wrote."* `RelayTicketBroker` has no `prefixed()` and no `getPrefix()` call anywhere.

- **A — lost one-time use.** `EVAL GETDEL "telegram_relay_ticket:T"` misses the prefixed physical key → `false` → falls into the read-then-delete fallback (`:220-223`), which *does* prefix. R1 and R2 both `get()` the payload, both `forget()`, both return `{account_id, user_id, read_only}`. **Two authenticated relay sockets from one single-use ticket.**
- **B — grant duplication.** Same, with `read_only: false`: both sockets arm a **read-write** grant from a ticket intended to authorize exactly one connection.

**Confidence HIGH** — I verified independently of the lane: `RedisStore::put` prefixes (`vendor :136`), the eval receives the bare key (`:198`, `:208`), the default prefix is non-empty, and no `prefixed()` counterpart exists in the class. **Refutation rejected:** "predis/phpredis applies the prefix client-side to eval KEYS" — that is exactly why `RedisAtomicCacheStore` carries an explicit `prefixed()` and documents the failure mode. **Caveat recorded honestly:** source-level determination against vendor internals, not a runtime reproduction (no-write constraint). The `catch (Throwable)` is not the issue — a missing key returns `false`, not an exception, so it takes the silent path. Note `tests/Laravel/Services/RelayTicketBrokerW11Test.php:37` pins `cache.default = array`, so **CI proves the fallback, never the atomic branch** — which is why this survives green.

---

## 8. HIGH — `TelegramLoginController`: parked state has no consume-atomicity; one code can create two vault accounts
**`src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:112-144` (verify), `:153-170` (password), `:212-242` (finalize)**

`verify()` reads the parked state (`:112`), performs the Telegram sign-in (`:118-124`), and only in `finalize()` calls `Cache::forget()` (`:236`) — **after** `$account->save()` (`:233`). That is `get → long network call → durable write → forget`, with no lock and no atomic take. `password()` has the identical shape.

- **A — harmless ordering.** Both requests read S; V1 signs in successfully; V2 is rejected by Telegram (`PHONE_CODE_INVALID`) → 422. Telegram is the serialization point here.
- **B — the real corruption (2FA path).** V1 and V2 both read S. Both `signInWithCode` hit `SESSION_PASSWORD_NEEDED` → each sets `awaiting_2fa`, exports **its own** session string, and calls `putState()` (`:128-130`) — a blind whole-state overwrite. V2 clobbers V1's exported session. Then V1's `password()` finalizes against session **S**, creating account row #1; V2's finalizes against **S''**, creating row #2. **Two `telegram_accounts` rows for one Telegram login, holding two different session strings.** The `unique(['app_id','label'])` constraint does not catch it — `uniqueLabel()` (`:287-296`) appends `#n`.

**Confidence HIGH** on the shape (no lock; `save()` before `forget`; whole-state overwrite; no unique constraint on session), **MEDIUM** on likelihood (needs the 2FA branch or a very tight window). **Refutation partially accepted:** "Telegram's one-time code serializes it" — refutes interleaving A only, not B, because the 2FA branch runs `putState` on *every* 2FA-requiring verify and the two exported sessions differ. Note `uniqueLabel()` is itself a second TOCTOU (`exists()` loop against the DB).

---

## 9. HIGH — `StageState::advance()` / `touch()` are unguarded whole-blob read-modify-writes
**`src/Teleframe/Stage/StageState.php:65-82, 107-119`**

`advance()`: `current()` (get, `:91`) → merge values into `state['data']` → recompute `currentStage` → `save()` (set, `:163`). `touch()`: same shape appending `msgIds`. One array under one key, **no lock, no CAS, no version field** — and unlike the Passport registries this class has **no `AtomicCacheStore` path at all**. Reached from `StageMiddleware.php:101` inside the `UpdateDispatcher` onion.

- **A — lost field.** Two dispatches for account A carrying `email` and `phone`. Both `current(A)` → `{data:{}, currentStage:'profile'}`. D1 merges email, advances, saves. D2 merges phone into its **stale** copy, saves. **`data:{phone}` — the email D1 validated and stored is gone.** The flow never reached `complete`, so it re-prompts; the user's submitted value is silently lost mid-onboarding.
- **B — un-completed flow.** D1 writes `currentStage: null` (flow complete). D2 then writes `currentStage:'profile'` from its stale baseline → **the flow un-completes and re-prompts an already-submitted stage**, which combined with `submitFlow()` can re-fire a side effect.

**Confidence HIGH** on the defect, **MEDIUM** on reachability (the caller set is narrower than the notify/ticket paths; needs two overlapping dispatches for one account). **Refutation rejected:** "`InMemoryCache` is process-scoped" — true for plain-PHP hosts, but the Laravel binding resolves the host's **shared** store (`TeleframeServiceProvider.php:149-151`), which is cross-process by construction.

**Read-your-writes variant:** `StageMiddleware.php:101-110` continues to decide `submitFlow()` vs `send(prompt)` from the **local** return value of `advance()`, which a racing dispatch may already have overwritten in the store. The decision is made from a value that no longer matches reality.

---

## 10. HIGH — `IngestConsumer::strike()` is a 3-round-trip RMW; a lost update defeats the dead-letter cap
**`src/Teleframe/Bus/IngestConsumer.php:519-527` (key `tg:bus:strikes`)**

`HGET` (RT1) → `HSET attempts` (RT2) → `EXPIRE` (RT3). Not pipelined, not scripted. **Lanes disagreed on severity** — the PSR-16 lane ruled it "benign, bounded, self-correcting" (assuming one consumer owns an entry). I checked that refutation and it fails: `XAUTOCLAIM` transfers ownership **while the prior owner is still executing** (`:338-345`), which is the documented reclaim path, and `LaravelRedisAdapter.php:116-124` really exposes it.

- **A — undercount → infinite retry.** W1 is mid-`handleEntry` on entry E; its ingest throws; `strike()` HGETs `"0"`; W1 is merely **slow** (>60 s — exactly what the class docblock at `:118-121` names). W2 XAUTOCLAIMs E, ingest throws, HGETs `"0"`, HSETs `"1"`. W1's HSET lands, also `"1"`. Both write `"2"` next cycle. **The counter can never reach `INGEST_ATTEMPTS = 3`.** The entry is never dead-lettered, never acked, stays PENDING and is re-claimed every 60 s — re-executing its throwing ingest handler indefinitely. (The *over*-count direction is the benign one; the harm is strictly the undercount direction, which is what the TOCTOU produces.)
- **B — crash → permanent no-TTL key.** HSET lands (field created), process SIGKILLed before EXPIRE. `tg:bus:strikes` now exists with **no TTL**. `OpsReadModel::failingTotal()`/`failingIngest()` HGETALL the whole hash on every ops page load. Unexpiring hash that only grows.

**Confidence HIGH** on mechanism, **MEDIUM-HIGH** on reachability (requires a >60 s stall concurrent with a second failure). **Refutation that partially succeeds:** the over-count direction and the steady-state single-owner case are harmless — which is why this is HIGH and not CRITICAL. **Fix note:** one `EVAL` closes the lost update, the TTL gap and the three round-trips at once; the repo already contains the exact correct pattern three times (`BackupRunner.php:61-66`, `RelayTicketBroker.php:40-46`, `RedisAtomicCacheStore.php:64-70`).

---

## 11. CRITICAL (already known to prior waves — restated because the blast radius is **wider** than recorded) — The whole `UpdateStored` dispatch runs inside the open transaction
**`src/Laravel/MirrorIngesterFactory.php:117`**

`$db->transaction(...)` wraps `MirrorUpdateIngester::ingest()`, which at `:90` calls `gateway->emit()` → `RoutingEventGateway::emit()` → `$this->events?->dispatch(new UpdateStored(...))`. **Three** listeners are registered (`TeleframeServiceProvider.php:995/1001/1009`):
1. `UpdateStoredHandler` → **arbitrary host handler code** (Telegram RPC, S3, HTTP — the documented handler surface);
2. `UpdateStoredCentrifugoListener` → `HttpCentrifugoBridge::publish()` = blocking HTTP POST;
3. `UpdateStoredTstoreListener` → a `tf_store_media` upsert that takes the row lock the others then hold across the HTTP call.

The prior wave recorded this as "Centrifugo publish inside a transaction." **It is not only Centrifugo** — listeners 1 and 3 are in the same boundary, and the default bus wiring takes this path (`IngestConsumer.php:465-469`); `UpdateIngestor`'s path (`:445`, `:475`) dispatches *after* the transaction and is the minority case.

- **A — phantom publish + lost rows.** A `BEGIN`s, upserts `tf_messages(7,3,-1001234,55)`, holds the X lock. A's Centrifugo POST leaves the process (seconds to tens of seconds). Backfill worker B's `updateOrInsert` blocks on A's lock. A's handler throws (`UpdateDispatcher::dispatch()` **rethrows**, `:172`) → **ROLLBACK**. B unblocks and inserts. **Every connected browser was already told message 55 exists; the row was rolled back.**
- **B — duplicate work.** A stalls in the Centrifugo POST past 60 s; W2's XAUTOCLAIM steals the entry and opens a second transaction on the same rows. `upsert` converges (no duplicates) but `inserted > 0` again → **second `UpdateStored`** (Finding 2). Two publishes, two handler invocations, two `tf_store_media` writes.

**Confidence HIGH.** **Refutation rejected:** "the listeners catch everything" — `UpdateStoredCentrifugoListener.php:44` catches around **its own** publish only; `UpdateStoredHandler` does not catch at all.

---

## 12. MEDIUM-HIGH — `UpdateStoredTstoreListener` overwrites the full media identity with zeros
**`src/Teleframe/Realtime/UpdateStoredTstoreListener.php:96-105` → `src/Teleframe/Store/Index/EloquentStoreIndex.php:115`**

Two writers, same natural key `tf_store_media (account_id, bucket, msg_id)`:
- `StoreService.php:447/984/1133` (reconcile walk): full `doc_id`, `access_hash`, `file_reference`, `size`, `mime`;
- the listener: `doc_id => 0, access_hash => 0, file_reference => '', size => 0, mime => ''`.

`upsertMedia()` is `updateOrInsert($key, $row)` — it overwrites **every column present in `$row`**, and `$row` carries all seven including the explicit zeros.

- **A — silent identity loss.** Reconcile writes `(7,'data1',55)` with `doc_id=8891234, file_reference='BAADAg…'`, commits. The same message is re-delivered on the bus → the listener writes all-zero identity over it. The download/resolve path now reads a media row with no identity — unfetchable, no error, no clue.
- **B — oscillation.** `tstore index` runs on cron, the bus continuously; the surviving value is whichever committed last, so the row oscillates between full identity and zeros for as long as both run.

**Confidence HIGH.** **Refutation rejected:** "the zeros are the intended value" — they are intended *at that moment*; the listener is a promptness optimisation with no access to document identity. The defect is that this is a **full-row** overwrite rather than a partial one. On the bus path it also runs inside Finding 11's transaction.

---

## 13. MEDIUM — `PtsWatermark::put()` writes 4 fields + TTL as 5 independent round-trips; a torn write yields an incoherent sequence state
**`src/Teleframe/Ingest/PtsWatermark.php:50-57` (key `tg:pts:{id}`)**

`foreach ($state as $f => $v) hset(...)` then `expire(...)`. `get()` (`:37-42`) defaults missing fields to `0`.

- **A — torn state → permanent gap.** State `{pts:900, date:T, qts:5, seq:2}`; `pts` and `date` land, the process dies before `qts`. `get()` returns `{pts:900, date:T, qts:0, seq:0}` → `MirrorChunkSync::sync()` calls `getDifference()` with an incoherent prior state. This is the exact permanent hole `IngestGateCommand.php:207-215` goes to such lengths to avoid ("the cursors are monotonic, so advancing over data the run failed to place pushes it outside the next resync window, where nothing ever revisits it") — reached by a different door.
- **B — no TTL.** Dies before `EXPIRE` → `tg:pts:42` is permanent; a dead account's watermark never reclaims, defeating the documented 30-day self-cleanup. Bounded (4 fields), so not a memory risk.

**Confidence HIGH** on the shape (four sequential calls, no pipeline/MULTI), **MEDIUM** on A (needs two concurrent writers; `IngestGateCommand` is the only production caller and is an operator CLI). **B needs no concurrency at all — only a crash.**

---

## 14. MEDIUM — `UpdateRoutingCache::refresh()` is `DEL` + N×`HSET` with no TTL and no atomicity
**`src/Teleframe/Ingest/UpdateRoutingCache.php:42-72` ← read by `src/Teleframe/Ingest/UpdateRouter.php:88-133`**

**Lanes disagreed and I adjudicated.** The Redis lane refuted it ("a cache miss falls through to the DB"); the retry lane reported it HIGH. Both are partly right, and the reconciliation matters:

- A **complete** miss **is** safe — `UpdateRouter::mode()` falls through to `tg_update_routing`.
- The real defect is the **two-step short-circuit at `UpdateRouter.php:96-103`**: if the per-peer field misses but the **account-default** field (`peer_type=0, peer_id=0`) is present, `mode()` returns the cached default and **never issues the DB per-peer query**. During the `DEL`→last-`HSET` window (or after a partial rebuild), a peer whose `act_on` rule exists in the DB but not yet in the cache is answered `store_only` — and `RoutingEventGateway::emit()` returns false, so **`UpdateStored` is never dispatched and the update is silently never handled.** The DB path checks per-peer *first*; the cache path checks per-peer *then defaults without falling through*. The orders differ.
- **No TTL and no read-repair** (`:78` `forget()` is the only invalidation). If the DB query at `:49` throws, the `catch` sets `$rules = []` and the key stays deleted until the next observer event.

- **A — act_on peer suppressed.** Operator sets `act_on`; `updateOrCreate` commits; observer fires `refresh()`; `DEL` executes; an in-flight ingest for that peer calls `mode()` → per-peer miss, account-default hit from the half-rebuilt hash → `store_only`. `RoutingModeCommand.php:118` then re-reads **DB-only** and prints `act_on` to the operator, while the hot path is serving `store_only`.
- **B — permanently degraded cache.** Process dies mid-`HSET` loop (no try/catch around it). Key holds a subset with **no TTL**; every uncovered peer misses and hits the DB forever. Correctness holds, cost does not, and nothing reports it.

**Confidence HIGH** on the non-atomicity, **MEDIUM** on A (also requires the observer to fire pre-commit — `RoutingSettingsObserver` and `UpdateRoutingRule` carry **no** `ShouldHandleEventsAfterCommit`, so any host wrapping the write in `DB::transaction` opens that window; this repo's own `RoutingModeCommand` does not). **Refutation partially accepted:** "the DB fallback makes it safe" — true for a complete miss only.

---

## 15. MEDIUM — `MessageSearchIndexer` is `DELETE`-then-`INSERT`, unguarded on the `UpdateIngestor` side (Postgres)
**`src/Teleframe/Ingest/MessageSearchIndexer.php:409 + 426`, called from `UpdateIngestor.php:629`**

PK `(account_id, token, peer_type, peer_id, id)` plus index `tf_message_search_message_idx (account_id, peer_type, peer_id, id)`. **MySQL/InnoDB REPEATABLE READ is safe** — the `DELETE` is a locking current read and takes next-key locks. **Postgres READ COMMITTED (the shipped `postgres:17` track) is not** — `DELETE` takes **no gap lock**; that index gives a plan, not a lock.

- **A — PG duplicate key kills the page.** A indexes `(7,3,-1001234,55)`: DELETE0 rows, INSERT 41 tokens, uncommitted. B indexes the same: DELETE **0 rows** (A uncommitted, no lock), INSERT → `duplicate key value violates unique constraint "tf_message_search_pk"` on the first shared token. The indexer has **no try/catch** → the raise escapes `writeMessage()` → rolls back the whole `messages.messages` page (Finding 3's blast radius by a different door).
- **B — silent divergence.** A's INSERTs commit; B's non-blocking DELETE removes all 41; B's INSERT then fails; `MirrorFactWriter.php:1260` files it into `unmappedClues` and **commits anyway**. `tf_messages` holds the message, `tf_message_search` holds **zero** tokens for it — permanently unfindable until a reindex walk. The only evidence is a row in a table.

**Confidence HIGH on PG, LOW on MySQL.** **Refutation rejected:** "the index is derived and rebuildable, so a raise is harmless" — on the `UpdateIngestor` side the raise is **not** contained and takes the page with it.

**Cross-connection note (RYW):** `MirrorFactWriter` receives `$db` (the transaction connection) but `index()` uses the `DB` **facade**. On a host whose default connection ≠ the transaction connection, the `DELETE`+`INSERT` runs **outside** the transaction — a crash between them leaves the message permanently unsearchable, silently (the write is deliberately quiet, `MirrorFactWriter.php:1206-1210`). Severity MEDIUM, config-dependent.

---

## 16. MEDIUM — Budget counters: non-atomic RMW on two abuse/rate controls
**(a) `src/Laravel/Services/TeleframeAuthService.php:340-368` — login resend budget (authentication path)**
`budgetFor()` (get) → `spend()` writes `used+1` (set) → `refund()` writes `used-1`. The increment is computed in PHP; the store may support `increment()` (`RelayActiveAccount.php:136` proves it does) and this class does not use it.
- **A — free retry, defeating the stated purpose.** Two concurrent resends both read `0`, both write `1`. **Two codes sent, budget records one.** The docblock at `:346-349` states the intent precisely — *"Counting the attempt, not the success, is what makes a lost response unable to mint a free retry"* — and interleaving A **is** a free retry.
- **B — refund cancels a real spend.** L1 spends → `1`, hits `PhoneCodeException`, refunds → `0`. L2's resend succeeded. **Budget reads0 with one live code delivered** that the module believes was never requested.

**(b) `src/Teleframe/Notify/NotifyService.php:527-543` (+ `:444-484`) — send/chat/topic rate budget**
`record()` reads the whole timestamp array, appends, trims, writes the whole array. `guardBudgets()` **separately** reads `hits()` and then records — so the check and the increment are two independent RMWs *even with zero concurrency*.
- **A — undercount → FLOOD_WAIT.** W1 and W2 both `hits('send')` → `[t1…t29]` → both allowed. W1 records30, W2 records 30 from its **stale** array → W1's stamp is gone. **N sends, fewer recorded**; `send_rate` (30/s) and `topic_budget` (60/h) are silently under-counted → the exact Telegram restriction the guard exists to prevent. Reachable via `queue:work --workers=N`, which is the default.

**Confidence HIGH** on both mechanisms; **MEDIUM** on reachability for (a) (interactive CLI, needs two operators or CLI+dashboard), **HIGH** for (b) under `queue:work`. **Refutation partially accepted:** both self-heal within their TTL windows and are rate/abuse controls, not security controls — hence MEDIUM.

---

## 17. MEDIUM — Backup lock TTL (4 h) is shorter than the work it guards, with no watchdog
**`src/Teleframe/Backup/BackupRunner.php:58` (TTL), `:152-162` (acquire), `:231-235` (release)**

The lock mechanism itself is **correct and is the model for the repo**: `SET NX EX` is a single atomic command, release is a proper **Lua compare-and-delete** (`:61-66`, `:350`), and release sits in a `finally` on every path including exceptions, gated on `$lock['acquired']`. `Pruner` shares the key and the correct release.

The defect is TTL vs work: `LOCK_TTL_SECONDS = 14400` is a fixed constant with **no refresh anywhere** in `src/Teleframe/Backup/`, while `assertChunkSize` (`:257-269`) permits up to `ChunkPlanner::PREMIUM_CAP` = **4 GiB** uploaded as Telegram documents.

- **A — silently unrestorable backup.** A 4 GiB backup on a slow link runs 5 h. At T+4 h the key expires with no holder. `Pruner::pruneReportingLock()` acquires it successfully and prunes against the **previous** manifest (`:88`) — the in-flight backup's newly uploaded chunks are not in it, and get deleted (`:104`). The backup then writes its new manifest (`:226-228`) referencing **deleted** chunks.
- **B — green run, corruption at restore.** Same expiry mid-upload; prune deletes chunk N; the runner finishes, writes the manifest, and the Lua release finds no token match and returns 0 — **no error surfaces anywhere.** Discovered only at restore time.

**Confidence MEDIUM-HIGH** on mechanism, **MEDIUM** on likelihood (needs a backup exceeding 4 h — plausible at the 4 GiB ceiling, not routine). **Refutation rejected:** "4 h far exceeds any backup" — unsupported; nothing in the class relates the TTL to the size ceiling. The docblock at `:57` reasons about the **crash** case only and never checks the **overrun** case. **Not reported:** the `unavailable` degradation (`:161`, `Pruner:75-79`) where both proceed unlocked — deliberate and documented.

---

## 18. LOW — `RelayActiveAccount::switchFor()` writes context then bumps generation, unpaired
**`src/Laravel/Services/RelayActiveAccount.php:79-94`**

- **A — crash between the two writes.** `set()` lands (context now account 7), process dies before `bumpGeneration()`. Consumers watching the generation see **no change** and never re-seat; they keep driving the old account. **Persistent disagreement between the stored context and every live consumer, with no repair path** — the next `switchFor()` bumps from the stale value and consumers re-seat only at that unrelated later moment.
- **B — lost CAS bump (plain PSR-16 only).** Two writers read baseline `N`, both write `N+1`; one bump is subsumed.

**Confidence MEDIUM**, **severity LOW** — I largely accept the refutation that a subsumed bump is harmless: `dispatch()` re-reads `currentFor()` on every call and uses the generation only to decide *whether to rebuild*, so a lost bump costs one redundant re-seat, not a stale terminal. Interleaving A is the real one. **Note:** the generation counter itself is **sound** — `Repository::increment()` is a true Redis `INCR` and the fallback CAS loop's lossiness is documented at `:122-129`. Only the *pairing* is unguarded. `SelfOriginatedClassifier` reads the same sends registry from a **different process** than the one that wrote it (Finding 4's RYW surface) — same store, same Redis, but replication lag or a non-Redis store makes the read miss.

---

# COVERAGE — every PSR-16 / cache site, atomic-protected?

| Site | Pattern | Atomic? | Note |
|---|---|---|---|
| `RelayTicketBroker.php:82` (mint) | single `put` | n/a | **prefixed** path |
| `RelayTicketBroker.php:198-224` | RMW GETDEL | **NO — broken** | unprefixed Lua key → F7 |
| `RelayActiveAccount.php:82` | single `set` | n/a | — |
| `RelayActiveAccount.php:94/133-153` | RMW bump | **PARTIAL** | INCR atomic; CAS loop lossy (documented) — F18 |
| `RelayActiveAccount.php:167-190` | single get | n/a | — |
| `TeleframeAuthService.php:340 / 355 / 368` | RMW get→set / refund | **NO** | F16a |
| `TelegramLoginController.php:262` (putState) | single put | n/a | — |
| `TelegramLoginController.php:272` + `:236` (forget) | RMW get…forget | **NO** | no lock, save-before-forget — F8 |
| `TelegramLoginController.php:287-296` | TOCTOU `exists()` | NO | DB unique backs it |
| `PassportController.php:285-291` | `Cache::lock()->block()` | **YES** | closes it |
| `PassportController.php:293,307` | unlocked fallback | NO | benign — nonce is the real guard |
| `CacheNonceRegistry.php:80` | RMW GETDEL | **YES** on Redis | `AtomicCacheStore` |
| `CacheNonceRegistry.php:99-105` | RMW get→del | **NO** | opt-in, self-reported, gated |
| `CachePendingLoginRegistry.php:86 / 116-122` | GETDEL / get→del | **YES** / **NO** | same disclosure discipline |
| `RedisAtomicCacheStore.php:91-92` | Lua GETDEL | **YES** | + `prefixed()` — the correct model |
| `RelaySessionRegistry.php:91-99` (write) | **multi-key** | **NO** | key + index, unpaired |
| `RelaySessionRegistry.php:65-66` (stop) | **multi-key** | **NO** | same |
| `RelaySessionRegistry.php:206-228` (updateIndex) | RMW under lock | **PARTIAL** | lock **abandoned on contention** — F5 |
| `RelaySessionRegistry.php:152-174` (index) | single get | n/a | read side |
| `RelaySessionRegistry.php:73-86` (touch) | RMW-ish | NO | status→write |
| `StageState.php:52` (start) | single set | n/a | — |
| `StageState.php:67-79` (advance) | RMW whole blob | **NO** | F9 |
| `StageState.php:107-118` (touch) | RMW append | **NO** | F9 |
| `StageState.php:91` / `:124` | get / delete | n/a | — |
| `ReplayDedup.php:57` + `:65` | **TOCTOU has→set** | **NO** | `add()` available, unused — F4 |
| `EchoEliminator.php:104` / `:114` | 2 independent single-key sets | n/a | no paired invariant |
| `SelfOriginatedClassifier.php:95` | single get | n/a | reads EchoEliminator keys |
| `NotifyService.php:537` / `:551` / `:444-484` | RMW array ×3 keys | **NO** | F16b |
| `WatchState.php:41 / :47 / :55` | set / get / delete | n/a | last-writer-wins **is** the intent |
| `Teleframe.php:362-370`; `AppRuntime.php:399-417` | single set ×2 | n/a | writes echo registry |
| `MessageCompiler.php:78+95` | RMW get→compile→set | **NO, harmless** | pure function of inputs |
| `FilesystemCache.php:80` | file put | **YES** | `LOCK_EX` |
| `InMemoryCache`; `MemoryHotCache` | in-process array | n/a | structurally race-free |
| `MinioHotCache.php:45/:53` | RMW meta get→put | **NO, harmless** | only `atime` lost → evicts sooner |
| `MinioHotCache.php:64-65` | 2-key data+meta | **NO, handled** | missing meta = "fresh now", by design |
| `MinioHotCache.php:97-123` | list→select→delete | **NO** | no lock vs `put` |
| `StoreService.php:1501/1524/1540` | chunk get/put | **NO, harmless** | content-addressed, verified on read |
| `BackupRunner.php:313` / `:348` | SET NX EX / Lua CAS DEL | **YES / YES** | the model |
| `UpdateRoutingCache.php:46+59-64` | DEL + N×HSET | **NO** | F14 |
| `UpdateRoutingCache.php:80` / `:92` | del / hget | n/a | — |
| `AccountRouteSeeder.php:54-68` | TOCTOU exists→insert | **NO, caught** | DB unique raises; cache refresh skipped |
| `UpdateDedup.php:31+41-42` | TOCTOU hget→hset+expire | **NO — DEAD CODE** | zero refs in `src/` |
| `RouteTable.php:43` / `:31` | single hset / hgetall | n/a | — |
| `IngestConsumer.php:521-523` | RMW hget→hset | **NO** | F10 |
| `IngestConsumer.php:406/452/577` | xadd | **YES** | stream append atomic; MAXLEN rides on the XADD |
| `RelayReadOnlyGrants.php:74-84` | in-process RMW | n/a | per-process array |
| Provider `bind` sites (×6) | resolve only | n/a | wiring |

# COVERAGE — every `updateOrInsert` / `upsert` / `firstOrCreate` site

| Site | In txn | Unique idx | Verdict |
|---|---|---|---|
| `MirrorFactWriter.php:1435` (`upsert`) | **y** | **y** (36/36 introspected) | **SAFE** — one atomic statement |
| `MirrorFactWriter.php:1390` (bare-`insert` fallback) | y | y, unenforced on that path | RACY, documented in-file — MEDIUM |
| `UpdateIngestor.php:615` | **y** | **y** | **RACY → F3** |
| `UpdateIngestor.php:830` | **y** | **y** | **RACY → F3** |
| `UpdateIngestor.php:1151, 1162, 1172, 1183, 1189, 1197, 1210` | **y** | **y** | **RACY → F3** |
| `MessageSearchIndexer.php:409+426` | **y** | **y** | RACY on PG / safe on MySQL — F15 |
| `EloquentCursorStore.php:38→49` | **n** | **y** | **RACY (lost update) → F1, and see RULES OUT** |
| `EloquentStoreIndex.php:24 / :62` | n | **y** | RACY, MEDIUM — idempotent values, benign |
| `EloquentStoreIndex.php:115` | n (inside txn via listener) | **y** | **RACY + degraded-overwrite → F12** |
| `EloquentBackupRunIndex.php:28` | n | **y** | RACY, MEDIUM — idempotent re-runs |
| `RoutingModeCommand.php:91` | n | **y** | RACY, LOW — CLI, caught |
| `Teleframe.php:164` | n | **y** | RACY, MEDIUM — `catch (\Throwable)` makes a dup-key raise a **silent no-op** indistinguishable from "not migrated" |
| `VaultAddAppCommand.php:57` | n | **y** | RACY, LOW — CLI |
| `VaultAddAccountCommand.php:77` | n | **y** | RACY, LOW — CLI |
| `AccountRouteSeeder.php:58` (exists→insert) | n | **y** | RACY but caught; cache refresh never reached → stale hot cache |
| `AppsController.php:52` | n | **y** | RACY, LOW |
| `TelegramLoginController.php:291` (exists loop) | n | **y** | RACY, LOW |
| `TfIngestClue.php:137` (plain insert) | n (deliberate, in `finally`) | surrogate | **SAFE** — append-only ledger |

# COVERAGE — every `DB::transaction` site

| Site | Network I/O inside | Cross-connection | Verdict |
|---|---|---|---|
| `UpdateIngestor.php:443` | **NO** — dispatch at `:445`, after | NO | correct by design; blast radius via F3/F15 |
| `UpdateIngestor.php:461` | **NO** — dispatch at `:474-476` | NO | same, wider (whole batch) |
| `MirrorIngesterFactory.php:117` | **YES** — 3 listeners incl. HTTP | NO | **F11 CRITICAL** |
| `MirrorIngesterFactory.php:237` | NO | NO | writes only, safe |
| `MirrorChunkSync.php:63` | **NO** — fetch at `:55-56`, before | NO | correctly ordered |

**Nested savepoints:** no `DB::transaction` is nested inside another anywhere in `src/`. And the general concern is unfounded regardless — Laravel issues `SAVEPOINT` on the inner call, so an inner transaction cannot commit the outer prematurely. **Cross-connection:** all five sites use the default connection for both the boundary and the writes; `MirrorIngesterFactory` resolves `$db` once (`:78`) and threads it correctly.

---

# RULES OUT

Refuted after investigation — listed so the next lane does not re-open them.

1. **`XADD`+`XTRIM` unbounded stream growth.** There is **no `XTRIM` in `src/`**. `MAXLEN ~` rides on the `XADD` itself (`LaravelRedisAdapter.php:51-52`) — one atomic command. The hazard `RedisStreamSink.php:22-30` describes is already closed.
2. **Backup lock release on early return/exception, or by a non-owner.** `finally` at `BackupRunner.php:231-235` and `Pruner.php:109-113`, both gated on `acquired`; release is Lua compare-and-delete. Only the **TTL-vs-work** ratio is a defect (F17).
3. **Passport `Cache::lock` TTL (10 s) too short for a Telegram call.** The one-time nonce is the real guard — a single atomic Lua `GET+DEL`. The lock is defence-in-depth only, and the `LockTimeoutException` → `runUnlocked` fall-through is safe for the same reason. **No finding.**
4. **Relay ticket double-redemption on a correct store.** `RelayTicketBroker.php:40-46/208/210` is a correct atomic `GET+DEL` — **on an unprefixed store**. The defect is the prefix (F7), not the mechanism.
5. **`RedisAtomicCacheStore` silently degrading to non-atomic.** It **throws** `RuntimeException` at `:175-191` rather than downgrading, and `CacheNonceRegistry::isAtomic()` reports the strength honestly. Correct behaviour.
6. **`CacheNonceRegistry` / `CachePendingLoginRegistry` non-atomic fallback as a defect.** Opt-in, self-reporting via `isAtomic()`, refusable at bind time via `require_atomic_nonce`. Correct behaviour. (Residual note only: the fallback is the *default* posture when that flag is unset.)
7. **`UpdateRoutingCache` complete-miss staleness.** A complete miss falls through to the DB and is **correct**. The defect is specifically the **partial** state plus the differing fallback *order* (F14).
8. **Cross-connection voiding a transaction.** All five `DB::transaction` sites use the default connection for both boundary and writes. *(Residual, config-dependent, LOW: would break only if a host rebinds `DatabaseManager::extend` to hand out different PDOs per call.)*
9. **Nested transaction committing the outer prematurely.** No nesting exists, and savepoints make it impossible anyway.
10. **`MirrorFactWriter.php:1435` — the TOC-TOU race.** Already fixed: one atomic `upsert()` on the introspected primary key, with a dated 36/36-table measurement. Refuted for the covered-key path. *(The uncovered-key fallback at `:1390` is **not** refuted — MEDIUM, needs a restricted catalog grant.)*
11. **`RouteIdempotency.php:153`, `BackfillCommand.php:526`, `CluesCommand.php:277`, `MessageSearchIndexer.php:558`.** All read-only or pure pagination termination; none is a read-then-write.
12. **Pipelines / `MULTI`/`EXEC` hiding a non-atomicity.** None exist anywhere in `src/`; `LaravelRedisAdapter` exposes neither. Every multi-command sequence is genuinely multi-round-trip.
13. **`INCR`-then-something.** The one `INCR`-shaped op (`RelayActiveAccount.php:136`) uses Laravel's atomic `Repository::increment()`.
14. **`MinioHotCache` meta races.** `atime` lost-update only → entry looks colder → evicted sooner → extra cache miss, which the class treats as the normal cold path. Missing/garbled meta is explicitly handled as "fresh-created now" by design.
15. **`FilesystemCache::set()`.** `$lock = true` = `LOCK_EX`; readers see old-or-new, never torn. **Actually atomic.**
16. **`MessageCompiler` get→compile→set.** A race causes a redundant recompile, never a wrong value — the plan is derived from the template and re-validated by `MessagePlanValidator::assertPlanValid`.
17. **`InMemoryCache` / `MemoryHotCache` / `RelayReadOnlyGrants`.** Plain PHP arrays in one process; no second actor exists. Structurally race-free.
18. **`WatchState::touch()`.** Last-writer-wins on a single monotonic timestamp **is** the intended semantics.
19. **`EchoEliminator::remember()`.** Two independent single-key writes under distinct keys; there is no paired invariant to lose.
20. **`TtlJanitor::sweep()` infinite loop.** The `do/while` terminates because `$deleted` drops below `batchSize`.
21. **`replayDeadLetter()` XADD→XDEL, and `handleEntry()` XADD→XACK.** Both duplicate on crash — but this is documented at-least-once with a stated justification, and the rows converge. Reported LOW, not as a defect. **Caveat carried forward:** the justification covers the *row*, not the *event* — see F2.
22. **`IdentityLock` as a mitigation.** It is the only lock in the repo with a *correct* release design (xact-scoped, nothing to forget) and it is **entirely unreferenced from `src/`** — only `tests/`. The duplicate-anchor guard it describes currently guards nothing in production. Not a defect; a coverage gap worth knowing about.
23. **`UpdateDedup` and `PtsWatermark::touchChannel` as live defects.** Both are real anti-patterns (SET-then-EXPIRE; monotonic guard on a stale read) but **neither has a single caller anywhere in `src/`**. Dead code. Reported as latent-on-wiring, not active — *except* `PtsWatermark::put()`, which **is** called (`IngestGateCommand.php:241/254`) and is F13.

---

# SEVERITY ROLL-UP

| Severity | Count | Findings |
|---|---|---|
| CRITICAL | 2 | **F1** (backfill cursor skips unwritten pages — silent, unrecoverable), **F11** (whole `UpdateStored` dispatch inside the open transaction — known to prior waves, blast radius wider than recorded) |
| HIGH | 10 | F2, F3, F4, F5, F6, F7, F8, F9, F10, F12 |
| MEDIUM(-HIGH) | 6 | F13, F14, F15, F16a/b, F17, F18 |

**Recommended fix order.** F1 first — it is the only finding that is silent *and* unrecoverable, and the fix is small (make `onBatch` return the report and hold the offset when `reason !== ''`). Then F4 (one-line `add()` swap) and F10 (one `EVAL`), which are the cheapest per unit of risk removed. F7 is one line (apply `$store->getPrefix()`) with a security consequence. F2's durable fix is to stop gating `UpdateStored` on the `inserted` counter — the codebase already says in `MirrorFactWriter.php:592-594` that this number cannot mean what the gate needs it to mean, and `UpdateDedup` exists, correct but unwired, for the interim.
