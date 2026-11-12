You are L3, a READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agent lanes editing concurrently).

ABSOLUTE RULES (violating these fails the lane):
- NEVER edit, create, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. READ ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` where <secs> is 10-40. Exit code 124 is a named failure — report it, do not loop on it.
- Do NOT run the full test suite or phpstan.

YOUR SLICE: Redis multi-command sequences and locking correctness, tree-wide.

TASK A — Non-atomic Redis command pairs. Find EVERY occurrence in `src/` of:
  - HSET / HSETNX / HINCRBY / HDEL sequences
  - SET followed by EXPIRE / PEXPIRE  (a crash between them = key with NO TTL = unbounded memory leak, permanently)
  - SET NX followed by anything (lock acquire + do-work + release, and what happens if the worker dies mid-section)
  - LPUSH / RPUSH followed by LTRIM (a crash between = list grows unbounded)
  - XADD followed by XTRIM / MAXLEN (a crash between = stream grows unbounded)
  - ZADD followed by ZREMRANGEBY*
  - INCR followed by anything
  - EVAL / Lua scripts (these ARE atomic — list them as the SAFE baseline)
  - MULTI/EXEC, pipelines
For each pair: is the second command in the SAME round-trip (pipelined) or the SAME Lua script (atomic)? If not, give TWO concrete interleavings / crash points (A and B) and the permanent resulting state. Name the exact Redis key (there are documented fixed keys: stream `tg:stream:updates`, consumer group `teleclient`, routes `tg:bus:routes`, dead-letter stream, plus account reload/session/registry keys — find the real ones in code).

TASK B — Locking correctness. Grep for: lockForUpdate, sharedLock, Cache::lock, ->block(, flock, LOCK_EX, SET NX, advisory locks, mutex. For EVERY critical section that CLAIMS to be protected:
  - Does the lock actually cover the READ as well as the WRITE? A lock acquired AFTER the read protects nothing.
  - Does the lock cover the WHOLE read-modify-write pair (e.g. both a key AND an index), or only part of it? Prior wave found a lock covering only the index and never the key+index pair — find any others.
  - Is the lock released on all paths (early return, exception, throw)? Is there a TTL, and is the TTL long enough for the work done inside? Is the release token-checked (owner) or can worker B release worker A's lock?
  - Is the lock on the SAME connection/instance the guarded data is on? A PSR-16 lock and a Redis lock on different backends do not exclude each other.
For each, TWO concrete interleavings (A and B) proving the exclusion fails.

Severity: CRITICAL (data loss, unbounded memory, lock bypass on security/state), HIGH (lost update / duplicate processing in normal operation), MEDIUM (retry or crash-window only), LOW (theoretical).

CONFIDENCE plus explicit refutation for each. REFUTE what you can — e.g. "pipelined in one round-trip so it is atomic enough", "guarded by a lock one level up", "TTL refreshed by a watchdog".

RETURN: numbered findings (severity, file:line, defect, interleaving A, interleaving B, confidence + refutation), then a COVERAGE TABLE of every multi-command Redis sequence with (file:line | commands | same-round-trip? | same-script? | verdict) and every lock site with (file:line | lock type | covers read? | covers write? | covers whole pair? | release on all paths?). Then "RULES OUT".

I'll start by mapping the Redis surface in this repo before hunting sequences.

Let me use the knowledge graph plus broad Redis-surface discovery in parallel.

Good — the graph confirms hot spots (`RedisAtomicCacheStore`, `UpdateDedup`, `RelayTicketBroker`, `PtsWatermark`). Let me extract every raw Redis command site.

Real Redis sites identified. Now reading the core files in parallel.

Strong signal already. Let me read the locking sites and adapter.

Now the critical callers — gate, lock lifecycle, and budget RMW.

Now the lock lifecycle paths and the remaining RMW pairs.

Let me verify the xadd maxlen claim and adapter option handling.

Two claims need verification before I report — whether `UpdateDedup` and `IdentityLock` have production callers.

Verification complete. Here is the report.

---

# FINDINGS — Redis sequences & locking

**Scope covered:** all raw Redis command sites in `src/` (Bus, Ingest, Control, Passport, Backup, Supervisor, Notify, Laravel glue). 63 raw command sites enumerated; 11 distinct multi-command sequences found; 5 lock sites found.

---

### F1 — CRITICAL — `IngestConsumer::strike()` is a 3-round-trip RMW; lost updates defeat the dead-letter cap
`src/Teleframe/Bus/IngestConsumer.php:519-527` · key `tg:bus:strikes`

```
hget(STRIKES_KEY, entryId)   // round-trip 1 — READ
hset(STRIKES_KEY, entryId, attempts)  // round-trip 2 — WRITE
expire(STRIKES_KEY, 3600)    // round-trip 3
```
Not pipelined, not a script. Read and write are in separate round trips with an unbounded gap.

**Interleaving A (lost update → infinite retry, entry never dead-lettered):**
Worker A (`ingest-host-pid-1`) is mid-`handleEntry()` on entry `1759...-0`. Its ingest throws. `strike()` → HGET returns `"0"`. Before A's HSET lands, A is merely *slow* (>60 s idle — the exact case the class docblock at :118-121 names). Worker B runs `reclaimStalePending()` → XAUTOCLAIM transfers `1759...-0` to `ingest-host-pid-2`. B's ingest also throws → B HGETs `"0"` → B HSETs `"1"`. Then A's HSET lands, also `"1"`. Both HGET next cycle read `"1"`, both write `"2"`. **Permanent state: the counter reads2 and can never reach `INGEST_ATTEMPTS = 3`.** The entry is never dead-lettered, never acked, stays PENDING forever and is re-claimed every60 s — the group never wedges, but this entry retries endlessly and re-executes its (throwing) ingest handler indefinitely.

**Interleaving B (crash → permanent no-TTL key):**
A's HSET lands (field created, attempts=1). Process A is SIGKILLed before EXPIRE. `tg:bus:strikes` now exists with **no TTL**. No subsequent failure refreshes it. `OpsReadModel::failingTotal()` (`:137`) and `failingIngest()` (`:151`) `HGETALL` the entire hash on every ops page load. **Permanent state: an unexpiring hash that only ever grows**, and the exact field is never removable until some other entry's success HDELs it.

**Confidence: HIGH.** The concurrency is not hypothetical — `reclaimStalePending()` (`:322-356`) is unconditional in `consumeOnce()` (`:256`) and XAUTOCLAIM does not stop the original worker from finishing its `handleEntry()`; nothing cancels or re-checks ownership mid-entry.
**Refutation attempted and failed:** *"A consumer group's pending list is per consumer name, so only one worker touches an entry."* Refuted: that is exactly what XAUTOCLAIM defeats — it transfers ownership while the prior owner is still executing. The per-name fix at `:133-178` fixed the *steady-state* duplicate-claim, not the reclaim race.
**Refutation that partially succeeds:** *"the strike hash is TTL'd so it self-cleans."* True in the happy path — but only because `expire()` at :524 runs. Interleaving B is exactly the window where it does not.

---

### F2 — HIGH — `UpdateDedup::mark()` HSET then EXPIRE: crash window yields a key with no TTL, unbounded
`src/Teleframe/Bus/UpdateDedup.php:38-43` · key `tg:dedup:{accountId}`

```
hset($key, $updateHash, '1')   // creates the hash
expire($key, 3600)             // separate round trip
```
One field **per distinct update hash**, per account, forever.

**Interleaving A:** Worker marks update hash `abc123`. HSET lands; the host is OOM-killed before EXPIRE. `tg:dedup:42` persists with no TTL.
**Interleaving B:** Traffic continues at rate R updates/s. Every subsequent `mark()` *does* run EXPIRE, so the TTL is normally re-armed — but the fields are **never removed** (there is no HDEL anywhere in the class; the design is append-only for1 h). If the process that last touched it dies between HSET and EXPIRE, every field accumulated up to that instant is pinned permanently. **Permanent state: an unexpiring hash whose field count is frozen at the crash point**, plus a growing tail afterwards if the key is later refreshed.

**Confidence: HIGH on the defect shape; the code is exactly the SET-then-EXPIRE anti-pattern.**
**Refutation that DOWNGRADES this a full severity band — I am reporting it honestly:** **`UpdateDedup` has no production caller.** `grep -rn "UpdateDedup" src/` returns only its own file; the only references are `tests/Bus/UpdateDedupTest.php`. It is dead code in `src/`. So there is **no live unbounded-memory leak today**. If it is ever wired up as its class docblock advertises ("prevents duplicate processing when Telegram retransmits updates"), the defect becomes live and CRITICAL. **Reported as HIGH = latent-on-wiring, not active.**

---

### F3 — HIGH — `PtsWatermark::put()` writes 4 fields + TTL as 5 independent round trips; torn monotonic state
`src/Teleframe/Ingest/PtsWatermark.php:50-57` · key `tg:pts:{accountId}`

```
foreach ($state as $field => $value) { hset($key, $field, $value); }  // 4 round trips
expire($key, 2592000)                                                // 5th
```
State is `{pts, date, qts, seq}` and `get()` (`:37-42`) defaults missing fields to `0`.

**Interleaving A (torn write → silent data gap):** The gate fetches Telegram state `{pts:900, date:T, qts:5, seq:2}`. `put()` writes `pts=900` (RT1), `date=T` (RT2), then the process dies before `qts`. `get()` now returns `{pts:900, date:T, qts:0, seq:0}`. Next run passes that to `MirrorChunkSync::sync()` → `getDifference($state, $priorState)`. **Permanent state: a watermark with an advanced `pts` but a reset `qts`/`seq`** — Telegram's difference logic receives an incoherent prior state. The docblock at `MirrorChunkSync.php:26` and the caller at `IngestGateCommand.php:247-252` go to real trouble precisely because *"the cursors are monotonic, so advancing over data the run failed to place pushes it outside the next resync window, where nothing ever revisits it."* A torn write reintroduces exactly that permanent hole, by a different route.
**Interleaving B (no TTL):** dies after the 4th HSET, before EXPIRE → `tg:pts:42` is permanent. Bounded impact (4 fields), so not a memory risk, but a **dead account's watermark never reclaims**, defeating the documented 30-day self-cleanup.

**Confidence: HIGH.** The four writes are plainly sequential in source; there is no pipeline and no MULTI.
**Refutation attempted and failed:** *"only a console command writes this, so it's single-writer."* Single-writer does not defeat a **crash** window, which is interleaving B. Interleaving A needs two concurrent writers, which is weaker — see the concurrency caveat below.
**Refutation that partially succeeds:** `IngestGateCommand` is the only production caller (verified), and it is an operator-invoked CLI. Concurrent invocation is possible but not "normal operation", so I rate A MEDIUM and B HIGH rather than both HIGH.

---

### F4 — HIGH — `PtsWatermark::touchChannel()` read-guard-then-write is not atomic; monotonicity is violable
`src/Teleframe/Ingest/PtsWatermark.php:62-73` · key `tg:pts:{accountId}:channels`

```
$current = hget($key, $channelId);          // READ, round trip 1
if ($current !== null && (int)$current >= $pts) return;   // GUARD on a stale value
hset($key, $channelId, $pts);               // WRITE, round trip 2
expire($key, 2592000);                      // round trip 3
```
The docblock states the contract plainly: *"Record a channel pts observation (**monotonic — only advances forward**)"* (`:60`). The guard is evaluated against a value read in a **previous** round trip.

**Interleaving A (watermark moves BACKWARD):** A reads `hget → "500"`, and `pts=600`, so A passes the guard. Before A's HSET, B (a second poller/gate for the same account) writes `800` and advances the account state. A's HSET then lands with `600`. **Permanent state: the channel watermark regressed800 → 600.** The next resync re-fetches and re-ingests the600→800 band — duplicate processing of an entire Telegram update range.
**Interleaving B (interleaved loss):** A reads `"500"`, B writes `"700"`, B writes `"900"`, A writes `"600"`. Final: `600`. The 900 observation is **lost entirely**, not merely regressed.

**Confidence: HIGH on the code shape; MEDIUM-HIGH on reachability.**
**Refutation attempted:** *"`touchChannel()` has no callers."* **Refutation SUCCEEDS** — verified: `grep -rn "touchChannel" src/` returns only the declaration at `:62`. Like F2, this is currently dead code. I report it because it is a public method on an injected service with a documented monotonicity guarantee; the defect activates the moment it is used by the daemon it was written for. **Severity stated as HIGH-on-wiring, not active.**

---

### F5 — HIGH — `RelaySessionRegistry::updateIndex()` abandons the lock exactly when contention proves it is needed
`src/Teleframe/Control/RelaySessionRegistry.php:206-228` · key `relay:session:index`, lock `relay:session:index:lock`

```php
if ($this->cache instanceof Repository) {
    if ($this->cache->add(self::INDEX_LOCK_KEY, $token, self::INDEX_LOCK_TTL_SECONDS)) {
        try { $ids = $this->index(); $mutate($ids); $this->putIndex($ids); }
        finally { /* token-checked release */ }
        return; // ← only reached when the lock was WON
    }
}
// fall-through: NO LOCK AT ALL
$ids = $this->index();
$mutate($ids);
$this->putIndex($ids);
```
The class docblock claims (`:20-24`): *"Index updates … are **ATOMIC**: the read-modify-write runs inside a short cache lock … so concurrent start()/stop() calls serialize and **no index entry is lost**."*

**Interleaving A (lost index entry → session becomes invisible):** Two concurrent `start()` calls, one per request. Request1 wins `add()` and enters the locked RMW, reading `index → [5]`. Request 2's `add()` returns **false** (lock held) — so it falls through to the **unlocked** RMW at `:225-227`, also reading `[5]`. Request 2 appends account 9 → writes `[5,9]`. Request 1 then appends account 7 to *its* stale `[5]` → writes `[5,7]`, **overwriting 9**. **Permanent state: `relay:session:9` exists in the session store with a live 300 s TTL, but its id is absent from `relay:session:index`.** `active()` (`:132-143`) iterates the *index*, so account 9 never appears in presence — the dashboard shows it offline while it is genuinely relaying. It stays invisible until its TTL lapses and something re-registers it.
**Interleaving B (the reverse — a deleted id survives):** Concurrent `stop(9)` and `start(9)`. `stop()` deletes the session key then takes the unlocked path removing 9 from a stale index; `start()` writes a fresh session key and appends 9 from its own stale read. **Permanent state: index says 9 is active, session key says it stopped** (or the reverse) — presence reports a dead session as live until the index TTL (300 s) expires.

**Confidence: HIGH.** The fall-through is unconditional and the docblock's atomicity claim is stated for exactly the case that the fall-through abandons.
**Refutation attempted and failed:** *"the fallback is documented as best-effort, like CacheNonceRegistry."* The docblock at `:201-205` says the fallback is for *"a plain PSR-16 cache — no inter-process concurrency"*. That is the **wrong condition**: here `$this->cache instanceof Repository` was **true**, the store is Laravel/Redis, and `add()` failed **because of real cross-process contention**. The code falls back on a Redis-backed store precisely when exclusion is required. The documented rationale does not cover the observed path.
**Refutation partially succeeding:** on a plain PSR-16 (non-`Repository`) store the fall-through is correct by the docblock's own argument. The defect is specifically the `Repository` + `add()`-returns-false path.

---

### F6 — HIGH — `RelaySessionRegistry::write()` locks only the index; the session key is written outside the lock and outside any transaction
`src/Teleframe/Control/RelaySessionRegistry.php:89-101` (+ `:63-67` for `stop()`)

```php
public function write(...) {
    $this->cache->set($this->key($accountId), $json, $this->ttl);   // ← key: NO lock
    $this->addIndexEntry($accountId);                                // ← index: lock (or not, F5)
}
public function stop(int $accountId) {
    $this->cache->delete($this->key($accountId));                   // ← key: NO lock
    $this->dropIndexEntry($accountId);                               // ← index: lock
}
```
The index lock at `:210` protects **only** the index read-modify-write. The **key+index pair** — the two-key invariant the registry actually maintains — is never under one lock. This is the same defect shape the prior wave found elsewhere: **the lock covers the index and never the pair.**

**Interleaving A:** `start(9)` executes `set(relay:session:9)` at `:91`. The process is killed before `addIndexEntry()`. **Permanent state: `relay:session:9` is live for 300 s but9 is not in `relay:session:index`.** `active()` cannot see it; presence shows offline for a genuinely active relay. The docblock at `:16-18` promises the index exists precisely so `active()` *"can report every live session without scanning the whole cache"* — a session missing from the index defeats that promise with no self-healing path.
**Interleaving B:** `stop(9)` deletes the key at `:65`, then crashes before `dropIndexEntry()`. **Permanent state: `relay:session:index` permanently advertises account 9 as active for the full 300 s index TTL**, and `active()` calls `status(9)`, gets `null` (key gone), and skips it — so the stale id is inert for reads, but a concurrent `start(9)` racing against the orphaned index entry hits the F5 lost-update window too.

**Confidence: HIGH.** The two operations are visibly unguarded and untransacted.
**Refutation attempted and failed:** *"the300 s TTL makes it self-healing."* It does not. A missing index entry is never re-derived: nothing scans `relay:session:*` to rebuild the index, and `addIndexEntry` only runs on `write()`. The TTL expires the *session*, it does not restore the *index*. Self-healing is the opposite of what happens.
**Refutation that partially succeeds:** both keys carry a TTL, so nothing leaks forever — this is a correctness/visibility defect, not unbounded memory.

---

### F7 — MEDIUM — `RelaySessionRegistry` release is GET-then-DELETE, not compare-and-delete
`src/Teleframe/Control/RelaySessionRegistry.php:216-218`
```php
if ($this->cache->get(self::INDEX_LOCK_KEY) === $token) {
    $this->cache->delete(self::INDEX_LOCK_KEY);
}
```
**Interleaving A:** Worker A holds the lock; its critical section overruns the 10 s `INDEX_LOCK_TTL_SECONDS` (`:43`). The key expires. Worker B's `add()` succeeds and B is inside its own RMW. A's `get()` — evaluated *before* expiry returned A's token — is true, so A issues `delete()`. **A deletes B's live lock.** C now enters concurrently with B, and B's `putIndex` clobbers C's.
**Confidence: MEDIUM** — needs a >10 s critical section, which for a 2-call RMW means a stalled Redis. That is exactly the degraded case where the lock is least useful.
**Refutation attempted and partially succeeding:** the token check does prevent the common "A deletes a lock B legitimately holds after full turnover" case, and the docblock at `:200` is honest that the TTL is the backstop. The residual is the narrow get→delete gap. **Contrast with F8, where the same pattern was done correctly** — this is an inconsistency worth noting rather than a catastrophe.

---

### F8 — CRITICAL (conditional) — backup lock TTL (4 h) is shorter than the maximum backup it guards; expiry lets `Pruner` delete chunks of a live backup
`src/Teleframe/Backup/BackupRunner.php:58` (TTL), `:152-162` (acquire), `:231-235` (release) · key `tg:backup:lock:{setId}`

The lock is otherwise well-built: `SET NX EX` is a single atomic command (`:313-319`), release is a correct **Lua compare-and-delete** (`:61-66`, `:350`), and release is in a `finally` on every path including exceptions (`:231-235`), gated on `$lock['acquired']`. `Pruner` shares the same key and the same correct release (`src/Teleframe/Backup/Pruner.php:80`, `:109-113`). **These are the safe patterns in the repo.**

The defect is the TTL/work relationship. `LOCK_TTL_SECONDS = 14400` (4 h) is a *fixed* constant with **no watchdog refresh** — I grepped for `extend`/`refresh.*lock`/`heartbeat` across `src/Teleframe/Backup/` and `BackupCommand.php` and found none. Meanwhile `assertChunkSize` (`:257-269`) permits up to `ChunkPlanner::PREMIUM_CAP` = **4 GiB**, uploaded as Telegram documents over a network.

**Interleaving A:** A backup of a 4 GiB set over a slow link runs5 h. At T+4 h the lock key expires with no holder tracking. `Pruner::pruneReportingLock()` runs, `acquireSetLock()` now **succeeds**, and the prune proceeds. Its keep-set comes from the **previous** manifest (`Pruner.php:88`, `keepSetFor($vault, $keepHashes)`) — the in-flight backup's newly uploaded chunks are **not in it**. The prune deletes them (`$vault->delete($name)` at `:104`). The backup then writes its new manifest (`BackupRunner.php:226-228`) referencing **deleted** chunks. **Permanent state: a manifest that lists chunks which no longer exist — a silently unrestorable backup**, produced by a run that reported success.
**Interleaving B:** Same expiry, but the runner is still uploading. Prune deletes chunk N. The runner finishes, writes the manifest, releases the lock via the Lua script — which correctly finds no token match and returns 0, so **no error surfaces anywhere**. The operator sees a green backup and discovers the corruption only at restore time.

**Confidence: MEDIUM-HIGH on the mechanism, MEDIUM on likelihood** — it requires a backup exceeding 4 h, which is plausible at the4 GiB ceiling on a degraded link but not routine.
**Refutation attempted and failed:** *"the TTL is 4 h, far longer than any backup."* Unverified and unsupported: there is no bound anywhere in this class relating `LOCK_TTL_SECONDS` to `assertChunkSize`'s 4 GiB ceiling. The docblock at `:57` says only *"a holder that dies without releasing wedges the set for at most this long"* — it reasons about the **crash** case and never checks the **overrun** case.
**Refutation that partially succeeds:** the `unavailable` degradation (`BackupRunner.php:161`, `Pruner.php:75-79`) where both proceed unlocked is **deliberate and documented** — *"a missing lock must never crash a backup."* I am **not** reporting that as a finding; it is an accepted, stated risk.

---

### F9 — HIGH — `ReplayDedup` check-then-set admits exactly the duplicate dispatch it exists to prevent
`src/Teleframe/Handler/Middleware/ReplayDedup.php:57-65`
```php
if ($this->seen->has($key)) { ...; return null; }   // READ (round trip 1)
$this->seen->set($key, true, $this->ttl);          // WRITE (round trip 2)
return $next($update);
```
The class docblock (`:12-16`): *"the first dispatch marks `updateId` as seen, a second dispatch of the same id short-circuits **before any user handler runs**."*

**Interleaving A:** The bus redelivers update `U` to two workers (reachable via the F1/XAUTOCLAIM path). Worker A: `has()` → false. Worker B: `has()` → false. Both `set()`. Both call `$next($update)` and run every downstream user handler.
**Interleaving B:** Same, with the in-run side effects the dispatcher is built for — a Centrifugo publish, a TStore write, a Passport link (`IngestConsumer.php:115-117` names these exact non-idempotent listeners). **Permanent state: a duplicated publish and a duplicated Telegram-sent side effect**, neither of which is undone by the TTL expiring 60 s later.

**Confidence: HIGH.** Two PSR-16 calls with no atomicity primitive between them.
**Refutation attempted and failed:** *"the transport double-delivery is rare."* Frequency is not the question — this is middleware whose entire contract is to be the thing that catches the race, and `AccountUpdateStream` fans bus messages to handlers concurrently by design.
**Refutation that partially succeeds:** the fix is trivially available and simply unused — Laravel's `Repository::add()` is a single atomic `SET NX`, the same primitive `RelaySessionRegistry` uses at `:210`. This is an oversight, not a platform limitation. (Note the event-path exemption at `:51-53` is correct and well-reasoned; I do not dispute it.)

---

### F10 — MEDIUM — `NotifyService::record()` loses rate-limit increments under concurrency
`src/Teleframe/Notify/NotifyService.php:527-543` (reads at `:548-560`)
```
budgetStamps($key)   // GET, round trip 1
$stamps[] = $now
budgets->set($key, $stamps, 7200)   // SET, round trip 2
```
**Interleaving A:** Two concurrent sends for the same budget key. Both read `[t1,t2]`. A appends → `[t1,t2,tA]`, writes. B appends to its **stale** `[t1,t2]` → `[t1,t2,tB]`, writes. **Permanent state: 2 sends recorded, counter shows 1** — the rate limit under-counts by exactly the concurrency. Under sustained parallel sending the limit is effectively multiplied by the worker count.
**Confidence: MEDIUM.** Real defect; reachability depends on how the host parallelises notify calls, which I did not trace (out of slice).
**Refutation attempted and partially succeeding:** the budget has a 7200 s TTL and is a *rate* limiter, not a security control — a transient under-count self-heals on the next window. That is why MEDIUM, not HIGH.

---

### F11 — MEDIUM — `TeleframeAuthService::spend()`/`refund()` are non-atomic RMW on a login-abuse budget
`src/Laravel/Services/TeleframeAuthService.php:350-360` (and `:362-373`)
```
$used = budgetFor($phoneCodeHash) + 1;   // GET, round trip 1
$resendBudget->set($key, $used, TTL); // SET, round trip 2
```
**Interleaving A:** Two concurrent `auth.resendCode` for one `phone_code_hash`. Both read `used=0`. Both write `used=1`. **Permanent state: two Telegram resends consumed, budget records one** — the operator-visible `resends_remaining` over-reports by 1.
**Interleaving B:** Three concurrent resends all read `0`, all write `1`. Three codes sent, budget says 1.

The docblock at `:346-349` states the intent precisely: *"Counting the attempt, not the success, is what makes a lost response unable to mint a free retry."* Interleaving A is precisely a **free retry** — the property the method exists to guarantee. This is an abuse-control counter on an authentication path, which is why I rate it above F10 despite the smaller blast radius.
**Confidence: MEDIUM.** The defect shape is certain; reachability depends on whether the host can issue concurrent resends for one hash (I did not trace the controller).
**Refutation attempted and partially succeeding:** the TTL and the `restart_required` path bound the damage to one login attempt, and the docblock notes a fresh `auth.sendCode` mints a fresh budget — so it is not an unbounded free-retry oracle. MEDIUM stands.

---

### F12 — MEDIUM — `RelayActiveAccount::switchFor()` writes context then bumps generation, unpaired and unguarded
`src/Laravel/Services/RelayActiveAccount.php:79-94`
```php
$this->cache->set($this->key($scope), $json); // context, round trip 1
$this->bumpGeneration($scope);                  // generation, round trip 2
```
Consumers re-seat by watching the generation (`:102-105`). The two writes are neither locked nor transactional.

**Interleaving A (crash → switch is invisible forever):** `set()` lands (context now points at account 7), process dies before `bumpGeneration()`. Consumers watching the generation see **no change**, so they never re-seat and keep driving the **old** account. **Permanent state: the persisted active context and every live consumer disagree indefinitely** — there is no repair path, because the next `switchFor()` bumps the generation from the stale value and consumers re-seat to account 7 only at that later, unrelated moment.
**Interleaving B (concurrent switches):** A sets ctx=7, B sets ctx=9, A bumps (gen1), B bumps (gen 2). Final state is coherent (ctx=9, gen=2) — this one is benign, which is a genuine limitation on the finding's breadth.

**Confidence: MEDIUM.** Interleaving A is a clean crash window; B self-heals.
**Refutation attempted and partially succeeding:** `bumpGeneration()` (`:131-153`) is correctly done — `Repository::increment()` is a single atomic Redis `INCR`, and the plain-PSR-16 fallback is a bounded compare-and-set loop that is explicitly documented as lossy at `:122-129`. **The generation counter itself is sound; only the pairing with `set()` is not.** I rate this MEDIUM because a generation bump without a re-seat is a stale-consumer bug, not data loss.

---

### F13 — LOW — `replayDeadLetter()` XADD-then-XDEL re-publishes on crash (documented, idempotency claim holds)
`src/Teleframe/Bus/IngestConsumer.php:406-408`
```php
$this->redis->xadd(StreamSchema::STREAM, '*', $payload, ['maxlen' => ...]);
$this->redis->xdel(StreamSchema::DL, [$dlId]);
```
**Interleaving A:** XADD lands, process dies before XDEL. The DL entry survives **and** is now on the main stream. Operator re-runs the replay → the same payload is published a second time.
**Confidence: HIGH on the window; severity LOW** because the docblock at `:365-372` states the at-least-once behaviour explicitly and justifies it: re-delivery is safe because `MirrorFactWriter::write()` converges via `updateOrInsert` inside a transaction. **I am not reporting this as a defect** — it is a correct, reasoned, documented trade. Listed for completeness because it matches the requested pattern.

### F14 — LOW — `handleEntry()` forward path XADD-then-XACK duplicates a routed entry on crash
`src/Teleframe/Bus/IngestConsumer.php:452-459` — XADD to `$target`, then `onRouted`, then `ack($entryId)`. A crash before the XACK leaves the entry pending → redelivered → **forwarded twice**, and `onRouted` fires twice into the handler pipeline. Same documented at-least-once regime as F13; LOW.

---

# COVERAGE TABLE A — every multi-command Redis sequence in `src/`

| # | File:line | Commands | Same round-trip? | Same script? | Verdict |
|---|---|---|---|---|---|
| 1 | `Bus/IngestConsumer.php:521-524` | `HGET` → `HSET` → `EXPIRE` on `tg:bus:strikes` | ❌ 3 RT | ❌ | **F1 CRITICAL** — lost update defeats DL cap; crash → no TTL |
| 2 | `Bus/UpdateDedup.php:41-42` | `HSET` → `EXPIRE` on `tg:dedup:{id}` | ❌ 2 RT | ❌ | **F2 HIGH** — SET-then-EXPIRE, no TTL on crash; *dead code* |
| 3 | `Ingest/PtsWatermark.php:54-56` | `HSET`×4 → `EXPIRE` on `tg:pts:{id}` | ❌ 5 RT | ❌ | **F3 HIGH** — torn 4-field state; crash → no TTL |
| 4 | `Ingest/PtsWatermark.php:65-72` | `HGET` → guard → `HSET` → `EXPIRE` on `tg:pts:{id}:channels` | ❌ 3 RT | ❌ | **F4 HIGH** — monotonicity guard on a stale read; *dead code* |
| 5 | `Ingest/UpdateRoutingCache.php:46-64` | `DEL` → `HSET`×N → `PUBLISH` on `tg:routing:{id}` | ❌ N+2 RT | ❌ | **SAFE — see refutation below** |
| 6 | `Control/RelaySessionRegistry.php:91-100` | `cache->set` (session key) → locked `updateIndex` (index) | ❌ | ❌ | **F6 HIGH** — lock covers index only, never the key+index pair |
| 7 | `Control/RelaySessionRegistry.php:212-217` | `get(index)` → mutate → `set(index)` → `get(lock)` → `del(lock)` | ❌ | ❌ | **F5 HIGH** (lock abandoned on contention) + **F7 MEDIUM** (GET-then-DEL release) |
| 8 | `Backup/BackupRunner.php:313-319` | `SET key token EX 14400 NX` | ✅ single cmd | n/a | **SAFE** — atomic lock acquire |
| 9 | `Backup/BackupRunner.php:350` | `EVAL` compare-and-delete on `tg:backup:lock:{set}` | ✅ | ✅ Lua | **SAFE** — correct owner-token release. **Model for F7** |
| 10 | `Backup/BackupRunner.php:152`→`finally:233` | acquire … work … release | n/a | ❌ | **F8 CRITICAL (cond.)** — TTL 4 h < worst-case work; no watchdog |
| 11 | `Laravel/Services/RelayTicketBroker.php:208/210` | `EVAL` GET+DEL on `telegram_relay_ticket:*` | ✅ | ✅ Lua | **SAFE** — atomic single-use redeem |
| 12 | `Passport/RedisAtomicCacheStore.php:194` | `EVAL` GET+DEL on nonce key | ✅ | ✅ Lua | **SAFE** — and it **refuses** to degrade (`:175-191`) |
| 13 | `Passport/CacheNonceRegistry.php:101-102` | `get` → `delete` (fallback only) | ❌ | ❌ | **SAFE by design** — non-atomic path is opt-in, `isAtomic()` reports it |
| 14 | `Passport/CachePendingLoginRegistry.php:118-119` | `get` → `delete` (fallback only) | ❌ | ❌ | **SAFE by design** — same disclosure discipline |
| 15 | `Laravel/Services/RelayActiveAccount.php:81-91` | `cache->set` → `increment(gen)` | ❌ | ❌ | **F12 MEDIUM** — unpaired; the INCR itself is atomic |
| 16 | `Handler/Middleware/ReplayDedup.php:57-65` | `has` → `set` | ❌ | ❌ | **F9 HIGH** — duplicate dispatch; `Repository::add()` available, unused |
| 17 | `Notify/NotifyService.php:529-537` | `get` → append → `set` (rate budget) | ❌ | ❌ | **F10 MEDIUM** — lost rate-limit increments |
| 18 | `Laravel/Services/TeleframeAuthService.php:352-355` | `get` → `set` (resend budget) | ❌ | ❌ | **F11 MEDIUM** — free login retry |
| 19 | `Bus/IngestConsumer.php:406-408` | `XADD` → `XDEL` (DL replay) | ❌ | ❌ | **F13 LOW** — documented at-least-once, idempotent sink |
| 20 | `Bus/IngestConsumer.php:452-459` | `XADD` → `onRouted` → `XACK` | ❌ | ❌ | **F14 LOW** — same regime |
| 21 | `Bus/IngestConsumer.php:577` | `XADD` → DL w/ MAXLEN | ✅ **one command** | n/a | **SAFE** — XADD+MAXLEN is a single atomic command |
| 22 | `Bus/RedisStreamSink.php:43-51` | `XADD` w/ MAXLEN | ✅ **one command** | n/a | **SAFE** — same; note `~` in `LaravelRedisAdapter.php:51-52` |
| 23 | `Bus/RedisStreamSink.php` / `IngestConsumer.php:406,452` | `XADD` + trim | n/a | n/a | **SAFE — refuted:** no separate `XTRIM` exists anywhere in `src/`. The MAXLEN rides on the XADD itself. The unbounded-stream risk the sink docblock describes (`:22-30`) is already closed. |
| 24 | `Bus/IngestConsumer.php:523` | `HSET` strikes | ✅ single | n/a | SAFE (individually; the defect is the RMW around it, #1) |
| 25 | `Bus/IngestConsumer.php:543` | `HDEL` strikes | ✅ single | n/a | SAFE — and correctly avoids the old unbounded `'0'`-placeholder bug (`:530-539`) |
| 26 | `Bus/RouteTable.php:43` / `:31` | `HSET` / `HGETALL` on `tg:bus:routes` | ✅ single each | n/a | SAFE — single commands, no pair |
| 27 | `Bus/RouteTable.php:298` (`IngestConsumer`) | one `HGETALL` per pass | ✅ single | n/a | SAFE — pass-wide snapshot, deliberately not per-entry |

**No occurrences found tree-wide for:** `HSETNX`, `HINCRBY`, `LPUSH/RPUSH`, `LTRIM`, `ZADD`, `ZREMRANGEBY*`, `INCR` (raw Redis), `MULTI`/`EXEC`, `SADD`/`SREM`, standalone `SET`+`EXPIRE` in `src/`. The one `INCR`-shaped operation (`RelayActiveAccount:136`) goes through Laravel's atomic `Repository::increment()`. **There is no pipelining anywhere in `src/`** — I checked `LaravelRedisAdapter` for `pipeline`/`multi` and found none, which is why every multi-command sequence above is genuinely multi-round-trip.

---

# COVERAGE TABLE B — every lock site

| # | File:line | Lock type | Covers read? | Covers write? | Covers whole pair? | Released on all paths? | Verdict |
|---|---|---|---|---|---|---|---|
| L1 | `Backup/BackupRunner.php:152`, TTL `:58` | Redis `SET NX EX` + Lua compare-and-delete | ✅ | ✅ | ✅ (single set) | ✅ `finally` `:231-235` | **F8** — correct mechanism, TTL < worst-case work, no refresh |
| L2 | `Backup/Pruner.php:80`, release `:109-113` | same, shared key with L1 | ✅ | ✅ | ✅ | ✅ `finally` | **SAFE** — correct pairing with L1 |
| L3 | `Control/RelaySessionRegistry.php:210-219` | PSR-16 `add()` (SET NX EX) + token-checked `delete` | ✅ | ✅ | ❌ **index only** — see #6 | ✅ `finally` `:215-218` | **F5** (abandoned on contention), **F6** (pair not covered), **F7** (release TOCTOU) |
| L4 | `Laravel/.../PassportController.php:285-289`, TTL `:114`=10 s, wait `:116`=5 s | `Cache::lock()->block()` | ✅ | ✅ | ✅ | ✅ `block()` releases on return | **SAFE** — see refutation |
| L5 | `Ingest/IdentityLock.php:44-53` | in-process depth map + `pg_advisory_xact_lock` | n/a | n/a | n/a | ✅ xact-scoped, auto-release | **SAFE but DEAD — no production caller** |
| L6 | `Backup/BackupRunner.php:300-333` / `Pruner:75-79` | "unavailable" degradation → proceed unlocked | ❌ | ❌ | ❌ | n/a | **NOT REPORTED** — deliberate, documented, bounded |

**L4 refutation (I checked this hard, because it looked like a TTL-too-short bug):** `LOCK_SECONDS = 10` guards a Telegram network call, so a >10 s login is plausible and would let a second callback in. But the second callback still has to pass the **one-time nonce consume**, which on a Redis-backed store is a single atomic Lua `GET+DEL` (row 12 of Table A). Only one wins regardless of the lock. The `LockTimeoutException` → `runUnlocked` fall-through (`:290-294`) is likewise safe for the same reason, and the code says so explicitly (`:291-293`). **Refuted — no finding.**

**L5 note:** `IdentityLock` is the only lock in the repo with a *correct* release design (xact-scoped, nothing to forget) and a correct documented limitation (mysql/sqlite no-op). It is also **entirely unreferenced from `src/`** — only `tests/Ingest/IdentityLockTest.php`. Flagged for completeness; no defect, but it means the "duplicate-anchor guard" described at `:10-33` currently guards nothing in production.

---

# RULES OUT

Refuted after investigation — listed so the next lane does not re-open them:

1. **XADD/XTRIM unbounded stream growth — REFUTED.** There is no `XTRIM` in `src/`. `MAXLEN ~` rides on the `XADD` itself (`LaravelRedisAdapter.php:51-52`), so it is a single atomic command and a crash cannot leave an untrimmed stream. `RedisStreamSink.php:22-30` and `IngestConsumer.php:79-89` both document this correctly.
2. **Backup lock release on early return/exception — REFUTED.** `finally` at `BackupRunner.php:231-235` and `Pruner.php:109-113`, both gated on `$lock['acquired']` so the `unavailable` path never calls release with a null token.
3. **Backup lock released by a non-owner — REFUTED.** Lua compare-and-delete (`BackupRunner.php:61-66`, invoked `:350`).
4. **Passport `Cache::lock` TTL(10 s) too short for the work — REFUTED.** The one-time nonce is the real guard and it is a single atomic Lua `GET+DEL`; the lock is defence-in-depth only.
5. **`UpdateRoutingCache::refresh()` DEL-then-repopulate exposes stale routing — REFUTED.** The window is real, but every missing field falls through `UpdateRouter::mode()` (`:90-126`) to the DB source of truth, which is *newer* than the cache being rebuilt. The observable mode is always correct; the cache is a pure accelerator here. The one genuine cost is a burst of DB queries during the window.
6. **`RedisAtomicCacheStore` silently degrades to non-atomic — REFUTED.** It throws `RuntimeException` at `:175-191` rather than downgrading, and `CacheNonceRegistry::isAtomic()` (`:61-64`) reports the strength honestly. `RedisAtomicCacheStore` + `CachePendingLoginRegistry` are the two best-designed sequences in the repo.
7. **Relay ticket double-redemption — REFUTED.** Atomic Lua `GET+DEL` (`RelayTicketBroker.php:40-46`, `:208/210`).
8. **Pipelines / MULTI-EXEC hiding a non-atomicity — none exist.** No pipeline or MULTI/EXEC anywhere in `src/`; `LaravelRedisAdapter` exposes neither.
9. **`INCR`-then-something lost update — REFUTED.** The single `INCR`-shaped op (`RelayActiveAccount.php:136`) uses Laravel's `Repository::increment()`, a single atomic Redis `INCR`. The CAS-loop fallback is lossy but explicitly documented as such (`:122-129`).
10. **`RelaySessionRegistry` index TTL leak — REFUTED.** Both keys carry a TTL (`:98`, `:233`); nothing grows unbounded.
11. **`OpsReadModel` unbounded `HGETALL` — not a memory leak on its own.** Both call sites (`:137`, `:151`) are read-only and correctly bounded in *output* by `array_slice` (`:173`). It only becomes expensive if F1's crash-window leaves `tg:bus:strikes` unexpiring — i.e. it is a **consequence** of F1, not an independent defect.
12. **`CacheNonceRegistry` non-atomic fallback — REFUTED as a defect.** It is opt-in, opt-out-able via `require_atomic_nonce`, and self-reporting via `isAtomic()`. The correct behaviour.

---

## Summary- **2 CRITICAL** — F1 (strike-counter lost update → entry retries forever, never dead-lettered, in the live bus path), F8 (backup lock TTL 4 h < worst-case 4 GiB work → `Pruner` deletes live chunks → silently unrestorable backup).
- **5 HIGH** — F2*, F3, F4*, F5, F6, F9 (*= currently dead code in `src/`, defect activates on wiring).
- **4 MEDIUM** — F7, F10, F11, F12.
- **3 LOW** — F13, F14 (both deliberately documented at-least-once), plus L5's dead-lock note.

The single highest-leverage fix is **F1**: one `EVAL` replacing the HGET/HSET/EXPIRE triple in `IngestConsumer::strike()`, closing three defects at once (lost update, missing TTL, and the multi-round-trip cost on the ingest hot path). The repo already contains the exact correct pattern for it three times over — `BackupRunner.php:61-66`, `RelayTicketBroker.php:40-46`, and `RedisAtomicCacheStore.php:64-70` — so this is an oversight in an otherwise well-disciplined codebase, and **F9 has the same one-line fix available and unused** (`Repository::add()`).

**Lane hygiene:** read-only throughout — no file edited, created, staged, committed, reverted, stashed or checked out; no migration, no `artisan teleframe:*`, no database write; no `phpunit`/`phpstan` run. Every command was bounded with `timeout -k 5` (10-40 s); no exit-124 occurred. ~25 concurrent lanes' uncommitted work was present and untouched.
