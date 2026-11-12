L2 read-only lane in /home/me/Documents/projects/teleframe. THE TEST-FIDELITY CLASS OF DEFECT — the highest-leverage thing this hunt found.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Do NOT run the full test suite. Single-file targeted runs only if clearly read-only; otherwise do static analysis. You MAY write throwaway probe scripts to /tmp ONLY. Bound every command `timeout -k 5 <secs> <cmd>` (10-60s); exit 124 is a named failure to report.

BACKGROUND — three independent defects in this repo survived because a TEST DOUBLE LIES about the shape of the thing it fakes:
  (1) `tests/Support/ArrayRedis.php:295` fabricates an XPENDING summary row `['name'=>'total','pending'=>N]`. Real Redis returns `[count, min, max, {consumer: n}]`. Production `IngestConsumer::pendingTotal()` reads `array_key_last($summary)` which selects the consumers map, so crash-reclaim is DEAD CODE — while three tests pass because they run against the lie.
  (2) `tests/Support/FakeStoreApi.php:386` declares `'fetch' => fn (): string => ...` (ZERO args) while every production producer declares `fn (string $fetchName): string` (ONE required arg). Production `StoreService.php:1518` calls it with zero args => ArgumentCountError on EVERY production document fetch. Tests pass because the fake has the opposite arity.
  (3) `tests/Core/MTProto/Transport/Obfuscated2CodecTest.php:70-71` asserts `substr(strrev($window),0,32)` — the SAME assumption the implementation makes. It is circular: it cannot fail.

YOUR JOB — find the REST of this class, and characterise how deep it goes.
1. INVENTORY EVERY TEST DOUBLE / FAKE / STUB / IN-MEMORY implementation in `tests/` (and anywhere else): ArrayRedis, FakeStoreApi, FakeDispatcher, any Fake*/Stub*/InMemory* class, the testbench harness, `ShippedStoreSchema`, and any inline anonymous-class doubles. For each, produce a table: class, file:line, WHAT IT FAKES, and the REAL interface's actual signature/shape (verified by reading the production interface or the vendor library it imitates).
2. For each, DIFF THE FAKE AGAINST THE REAL. Report every arity mismatch, return-type mismatch, missing method, extra method, wrong key name, wrong array shape, wrong constant, wrong default, and any behavioural difference (e.g. a real error that the fake never raises). These are DEFECTS because a fake that diverges makes its tests non-probative.
3. Find any double that is so permissive it can never fail — an assertion that is a tautology, a catch-all that swallows, a `return true`/`return []` default, a mock with no expectations set.
4. Find TESTS THAT PIN A BUG — a test whose expected value encodes the defect rather than correct behaviour, so fixing the defect breaks the test. Three real examples already: a docblock claiming "a mislabelled document still fails its hash" where restore does no hash check; `Manifest::hash()`'s order-insensitivity docblock whose `array_walk_recursive` guard never fires; the claim that `updateOrInsert` makes ingest idempotent. Look for more, especially any test asserting that a silent degradation is CORRECT.
5. Characterise the SYSTEMIC risk: what fraction of the suite runs against a double rather than a real engine? Which subsystems have ZERO real-engine coverage? Note that SQLite cannot raise MySQL 1101/1170/3780/6125/1059/1406/1265 and cannot enforce VARCHAR(n) — so any test whose subject is a MySQL-specific error or a column width is non-probative on SQLite.
6. NAME THE FIX for the top three: the minimal change that would make each double honest, and which currently-passing tests would correctly FAIL afterwards (those failing tests are the point).

METHOD: prove every claim by reading both sides. Quote the production signature and the fake signature side by side. Do not speculate — an unverified "these probably differ" is noise.

You MAY nest children (L3, depth cap 5) to split tests/Support doubles | behavioural/tautology diffs | coverage characterisation. Explicitly encouraged.

RETURN: (1) the double inventory table; (2) numbered divergences with side-by-side quotes; (3) tautologies and bug-pinning tests; (4) the systemic characterisation with numbers; (5) the top-3 fixes. Then "RULES OUT".

I'll start by inventorying the test doubles and reading both sides of each interface.

126 of 568 test files touch a double. Fanning out the inventory across L3 children now — first a quick probe of the real interfaces so I can brief them precisely.

Dispatching a 5-wide L3 wave (collision-free: each owns distinct files, all read-only, reports to `/tmp/fidelity/`).

Wave of 5 is in flight. While they run, I'll verify the three anchor defects myself so the synthesis is grounded.

All three anchors confirmed side-by-side. Now collecting the wave — 1–2 task ids per wait call, re-armed.

The support-slice id returned `unknown`. Checking whether the lane is actually alive via its registry row before doing anything else.

All five lanes registered and alive. The `unknown` was a status-lookup glitch, not a death — the support lane's registry row exists and names its artifact. Not re-dispatching; continuing collection on the others.

Store slice in and it's high-value. Waiting on the rest.

Support lane's status is unresolvable but it registered. Continuing collection on the three trackable lanes.

Redis slice landed — it found **production** bugs (dropped MAXLEN, `COUNT COUNT` syntax error, lost MKSTREAM) that the double masks. Two lanes outstanding.

Two lanes still running. Meanwhile I'll independently verify the support doubles myself so the report is complete regardless of that lane's untrackable status.

Confirmed a strong finding: the real `RedisAtomicCacheStore::getAndDelete()` is never exercised against Redis anywhere — every "atomicity" test runs on a fake whose atomicity is guaranteed by PHP being single-threaded.

Three lanes in. Waiting on the coverage lane and re-checking the support lane's artifact.

The support lane's artifact landed — its status id was just unresolvable. Reading it now.

Four slices in with strong findings. Now the coverage lane.

While it finishes, I'll compute the gated-test numbers myself for the systemic section.

Circularity confirmed — the test recomputes the implementation's own expressions.

Independently confirmed: `IdentityLock` has **zero production callers** — a whole class with a test suite guarding a lock nothing acquires.

All four slices are in. Verifying the two most striking coverage claims before I report them.

Four dead seams confirmed: zero production callers, each with a green test suite. One last check on the Lua claim.

All lanes collected. Report below.

---

# TEST-FIDELITY CLASS — full characterisation

**Wave:** 5× L3 (redis/store/support/notify+handler/coverage), all read-only. Artifacts in `/tmp/fidelity/`. Repo untouched — `git status` shows only pre-existing sibling edits.

## 1. Double inventory

| Double | file:line | Fakes | Real contract (verified) |
|---|---|---|---|
`ArrayRedis` | `tests/Support/ArrayRedis.php:14` | Redis streams/keys | `predis/predis` `Client::__call` + `Command/Redis/*` |
`FakeStoreApi` | `tests/Support/FakeStoreApi.php:122` | `TelegramStoreChannel` scope API | `src/Teleframe/Store/TelegramStoreChannel.php:297-376` (10 verbs) |
`FakeS3Gateway` | `tests/Laravel/Store/FakeS3Gateway.php:16` | S3 gateway | `S3GatewayContract.php:19`, `AwsSdkS3Gateway.php:18` — **clean** |
`ScriptedFetch` | `tests/Support/ScriptedFetch.php:46` | Backfill `$fetch` | `BackfillWorker.php:78` — **clean** |
`ArrayCache` | `tests/Support/ArrayCache.php:14` | PSR-16 | `CacheInterface.php:18-113` — signatures exact, TTL dropped |
`FakeAtomicCacheStore` | `tests/Passport/FakeAtomicCacheStore.php:21` | `AtomicCacheStore` | `src/Teleframe/Passport/AtomicCacheStore.php:46` |
`RecordingConnection` | `tests/Support/RecordingConnection.php:15` | Illuminate Connection | `Connection.php:424,588` — arity exact |
`StageContainer` | `tests/Stage/Support/StageContainer.php:14` | PSR-11 | `ContainerInterface.php:22,35` + **extra `set`/`delete`** |
`ArrayContainer` | `tests/Support/ArrayContainer.php:14` | PSR-11 | matches |
`ArrayLogger` | `tests/Support/ArrayLogger.php:13` | PSR-3 | `LoggerInterface.php:97` — matches |
`FakeProcessSpawner` | `tests/Support/FakeProcessSpawner.php:20` | process seam | `ProcessSpawnerContract.php:27-42` — arity exact |
`FakeUserScope` (Support) | `tests/Support/FakeUserScope.php:21` | `UserAccountScope` | extends the real class — type-correct |
`FakeUserScope` (Notify) | `tests/Notify/FakeUserScope.php:24` | "a live scope" | **no parent** — duck-typed via `method_exists` |
`StoreScheduleUpsertDouble` | `tests/Store/StoreScheduleUpsertDouble.php:22` | Temporal client | `RecurringScheduleClient.php:47-53` — **the one honest double** |
`FakeNotifyQueue` | `tests/Notify/FakeNotifyQueue.php:19` | Illuminate `Queue` | all 14 methods 1:1 |
`FakeBotClient` | `tests/Notify/FakeBotClient.php:17` | `BotClient` | `BotClient.php:43` |
`FakeDispatcher` (shipped in `src/`) | `src/Teleframe/Testing/FakeDispatcher.php:28` | running-mode harness | constructs the **real** `UpdateDispatcher` |
`FakeHandshakeServer` | `tests/Core/Wire/FakeHandshakeServer.php:27` | a Telegram DC | — |

## 2. Numbered divergences (side-by-side)

**D1 — `fetch` arity (confirmed defect).** Fake `fn (): string` (`FakeStoreApi.php:386`) vs producers `fn (string $fetchName): string` (`TelegramStoreChannel.php:964`, `TelegramVault.php:833,866`). Callers split: `StoreService.php:1518` and `TelegramTier.php:273` call **zero-arg**; `TelegramVault.php:228` calls one-arg. PHP ignores extra args but throws on missing ones — so production's own readers are the ones that crash.

**D2 — MAXLEN silently dropped (production bug the double hides).** `LaravelRedisAdapter.php:51` passes `[$stream,$fields,$id,'MAXLEN','~',$maxlen]`; predis `XADD.php:38` reads `$arguments[3] ?? []` as an array, so every `isset()` is false. Probe: `ARGV: ["tg:stream:updates","*","a","1"]`. The stream **never trims**, defeating `RedisStreamSink.php:22-31` and `DL_MAXLEN=10_000`. `ArrayRedis:79-97` honours it.

**D3 — `XAUTOCLAIM` count becomes the literal string `COUNT`.** `LaravelRedisAdapter.php:118-121` sends `'COUNT',(string)$count`; predis `XAUTOCLAIM.php:26-36` appends `'COUNT', $arguments[0]`. Probe: `["60000","0-0","COUNT","COUNT"]` → `ERR syntax error`.

**D4 — `XGROUP CREATE` loses MKSTREAM.** `IngestConsumer.php:221-227` sends `'MKSTREAM'` as a string; predis `XGROUP.php:56` requires `true === $arguments[4]`. Probe: string → MKSTREAM absent. `ArrayRedis:126-127` ignores arg 4 entirely → the fresh-Redis path is untestable.

**D5 — XPENDING: reclaim is dead code.** `IngestConsumer.php:595` takes `array_key_last($summary)`, which on predis `[count,min,max,{consumer:n}]` is the consumers map; `$row['pending'] ?? $row[1]` is neither → `0`. `ArrayRedis.php:295` fabricates a `['name'=>'total','pending'=>N]` row matching **neither** driver. phpredis is equally wrong (`LaravelRedisAdapter.php:100-104` re-indexes).

**D6 — `xrevrange` ignores bounds and sorts lexically.** `ArrayRedis:379-393` uses `rsort`, never its own documented numeric comparator. Probe: 13 entries in 1 ms, `xrevrange(s,'+','-',4)` → `100-9…100-6` (real: `100-12…100-9`); with bounds it returned **all 13**. Consumer: `OpsReadModel.php:189-197`.

**D7 — no NOGROUP, and idle never resets.** `xreadgroup()` never consults `$this->groups`; `IngestConsumerTest.php:63-72` consumes without calling `ensureGroup()`. And `'0'` re-reads touch no `deliveredAt` (`ArrayRedis:163-169`), so slow-worker reclaim is inverted rather than merely untested.

**D8 — `expire()` discards `$seconds`.** `ArrayRedis:259-264` "TTL semantics are not modeled". Affects `STRIKE_TTL` and `UpdateDedup::TTL_SECONDS`.

**D9 — `FakeAtomicCacheStore` cannot model contention.** Its `getAndDelete` is a plain array read-then-unset — atomic by PHP being single-threaded. **Proven by execution:** `test_atomic_consume_is_single_use_under_concurrent_consumes` (`NonceRegistryAtomicityTest.php:76-92`) passes unchanged against the **non-atomic** `ArrayCache` (`isAtomic()=false`, both assertions hold). Its `set()` also drops the TTL (`:50-56`), so `expire()` is an extra method and the 900s nonce lifetime is never exercised.

**D10 — `StageContainer` invents a production path.** Production injects `Illuminate\Container\Container`, which has **no `set`/`delete`** (`Container.php:26,238,1735,1855,1865` — `bound`/`forgetInstance` only). `StageMiddleware.php:262-280` guards with `method_exists` and returns early — so the `FLAG` binding is **never raised in production**. Yet `StageMiddlewareTest.php:193` asserts `assertSame(true, $flagInside)`.

**D11 — `ArrayCache` drops the TTL that is `EchoEliminator`'s only bound.** `EchoEliminator.php:97-106` never deletes; TTL=3600 is the sole bound. All five `EchoEliminator` tests inject the TTL-less `ArrayCache`. A third double (`TtlArrayCache`) exists *precisely because* the TTL is ignored — and its comment is now **stale**, since shipped `InMemoryCache` honours TTL.

**D12 — both array doubles accept PSR-16 reserved characters.** `{ } ( ) / \ @ :` must raise `InvalidArgumentException`. Probe: `set/get/has/delete` on `'a{b}'` → no throw. `EchoEliminator::key()` concatenates attacker-controlled `random_id` off the wire.

**D13 — the notify doubles drop opposite halves of the retry contract.** `FakeNotifyQueue::push*` never re-enqueues (`:62-67`) so the `0→1→2→3→DL` ladder is untestable; `FakeAmqpAdapter::publish` re-enqueues (`:30-34`) — **the two async drivers are faked with opposite fidelity**, and neither has a failure lever. `FakeQueueManager::connection()` (`:25-28`) returns the same queue for every name, deleting the only observable distinguishing "parked on the right backend". `FakeNotifyJob::delete()` never sets `Job::$deleted` (`:51-54`). `RecordingQueue::consume()` is `return 0`.

**D14 — `FakeBotClient::call()` erases every guard.** Missing the empty-token `RuntimeException` (`BotClient.php:45-47`), the retry ladder (`:53-55`), and the `ok`-check throw (`:94-98`). Worse, the fake **uploads the file production never uploads** (`FakeBotClient:50-53` reads it; production ships a path string).

**D15 — `IdentityLock` has ZERO production callers.** Verified: `grep 'IdentityLock::' src/` → nothing. `UpdateIngestor` runs every anchor inside `DB::transaction` and never acquires. `IdentityLockTest.php:12-14` claims "anchor upsert serialize per (account, identity-class, natural id)". Also `acquire()` (`:44-53`) issues `pg_advisory_xact_lock` with no explicit transaction — released at end-of-statement even if wired.

## 3. Tautologies and bug-pinning tests

- `RecordingQueue.php:27-30` `return 0;` — `AuthKeyFactoryOfflineTest.php:160,220` literal `assertTrue(true)`.
- `NonceRegistryAtomicityTest.php:151-164` — a `try/catch` whose only assertions sit inside a catch the test itself provokes; `forStore()` returns, it doesn't throw.
- **D2-asserts-itself:** `LaravelRedisAdapterStreamVerbsTest.php:125-143` asserts the `XAUTOCLAIM` array and literally pins the `COUNT COUNT` defect as a feature; `:80-97,184-196` assert the *input array*, never the argv predis builds from it.
- `BusProductionDrainTest.php:531-537` re-implements `IngestConsumer::595` — `:473` can never fail.
- `UpdateDedupTest.php:41` `test_keys_expire` asserts the key **survives**.
- `AuthKeyFactoryOfflineTest.php:229` — both sides call the same `newNonceHash1`, so a wrong constant is invisible on both.
- `Obfuscated2CodecTest.php:70-71` — verified: test asserts `substr(strrev($window),0,32)`, production `Obfuscated2Codec.php:129-134` computes the identical expression. 11 such assertions.
- `ReplayDedupTest.php:25-48` `$ran===1` holds even with `ReplayDedup` deleted.
- `MySqlDialPortabilityTest.php` — self-admitted "untestable against the default SQLite run", yet pins 4 regex rules and `CURATED_DIAL_COUNT=60`.

**Three more bug-pins found beyond the three known:** `RelayTicketBrokerW11Test.php:16-23` (docblock promises atomic Redis GET+DEL; the test sets `cache.default='array'` so it exercises the racy fallback its own docblock calls unsafe); `MinioHotCacheTest.php:118` (asserts swallowed writes *are correct*, on a double that raises one undifferentiated exception for all ops); `UpdateStoredCentrifugoListenerTest.php:60-77` (`assertTrue(true)`, no logger injected, so "a failed publish is logged and dropped" has zero coverage).

## 4. Systemic characterisation

568 test files. **126 (22%) touch a double**; 349 (61%) are pure in-process. Real-engine surfaces: **Postgres** (4 files, `TELEFRAME_PG=1` gated), **MySQL 8.4** (16 files, gated), **migrations on SQLite** (73 files — the strongest real surface). `RedisClient` appears in 12 files, `new PDO` in 11, `S3Client` in 2, `AMQPConnection` in 3, Centrifugo in 6.

**Zero real-engine coverage:** Redis streams, Redis TTL, S3/MinIO media, AMQP queue, Centrifugo HTTP, Bot API outbound, Passport nonce atomicity. `RedisAtomicCacheStore::eval()` — the Lua carrying the entire atomicity guarantee — is **never executed by any test** (verified: no `eval(`/`getdel` in `tests/`).

**MySQL-specific subjects: 102 methods.** 60 real-MySQL (gated, skip by default) · 6 source-scanner (proves nothing about the engine) · 11 driver-code injection on SQLite (these3 files are the *honest* ones — they prove the classifier only) · **25 column-width on SQLite, where width is literally unobservable.** 59% need an env flag. Only 2.5–3.0% of methods are env-gated, which understates the gap: the real question is how many *can fail*, and for the eight subsystems above the answer is zero. CI installs no `amqp`, no `redis`, no `pdo_mysql` outside the db-tracks.

**Four dead seams with green test suites** — `IdentityLock`, `UpdateDedup`, `TtlJanitor`, `NullHotCache`: each referenced in **0 other src files**.

**The mechanism.** This is not sloppiness. The doubles were written against the *interface*, while the production substitutes (Laravel's container, a real PSR-16 store, real Redis bytes, a real process, a Temporal server) carry capability and failure no interface exposes. `ArrayRedis` goes further: it is a **second, independent implementation of the bus verbs**, more forgiving than Redis at exactly the points where Redis would have refused the production call — which is why D2/D3/D4 (real production bugs) sit green. **A double that re-implements a library's command semantics is trustworthy only if it re-implements them by calling that library; `ArrayRedis` calls nothing, so every shared property is coincidence.**

## 5. Top-3 fixes

1. **`FakeStoreApi::entry()`'s `fetch`** → `fn (string $fetchName = '')`. The default keeps zero-arg readers callable and makes the one-arg producers legal. **Correctly fails:** every `StoreService`/`TelegramTier` read-verify test, converting a silent green into a red on the real `ArgumentCountError`.
2. **`StageContainer::set`/`delete`** → delete both, or drop the flag assertions at `StageMiddlewareTest:193,199-200`. **Correctly fails:** those three assertions — revealing the container flag is a production no-op (`StageMiddleware.php:264-266`).
3. **`FakeAtomicCacheStore`** → swap for a real `RedisAtomicCacheStore` against a live Redis (a `TELEFRAME_REDIS=1` track, mirroring Pg/MySql). **Correctly fails:** `test_atomic_consume_is_single_use_under_concurrent_consumes`, which today passes against a store reporting `isAtomic() === false`.

*Runners-up: `ArrayRedis` should delegate to predis' own command classes rather than re-implementing verbs (would have caught D2–D4); `ArrayCache` should honour `$ttl` with an injectable clock.*

---

## RULES OUT

- **No repo file was created, edited, staged, committed, reverted, stashed or checked out.** `git status` unchanged from session start (all listed modifications pre-existing, from sibling lanes sharing the worktree).
- **No migrations, no `php artisan teleframe:*`, no database writes, no PHPUnit run.** All verification was static reading plus throwaway probes in `/tmp/fidelity/` only.
- Every command bounded with `timeout -k 5`. **No command hit exit 124.**
- **Not verified / do not rely on:** whether `RelayTicketBrokerW11Test`'s cache store was read in full (inferred from grep); whether `UpdateDedup`/`IdentityLock`/`TtlJanitor`/`NullHotCache` are *recorded* as known-dead in `.brain/decisions/` — I proved they have no callers, not that the omission is unrecorded; phpredis's native `xpending` reply shape (no C source available — the claim is about `LaravelRedisAdapter`'s re-indexing, which I did read); whether `FakeBotClient`'s path-string would actually be refused by Telegram live (`[inference, unverified]`).
- **One lane's status id returned `unknown` throughout.** Its artifact landed and was read, so no work is missing — but I could not collect a signed completion for it.
