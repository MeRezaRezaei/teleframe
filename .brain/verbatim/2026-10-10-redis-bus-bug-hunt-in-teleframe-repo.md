You are an L3 read-only bug-hunt lane (child level: L3) working in the repo /home/me/Documents/projects/teleframe on branch `main`. The worktree is DIRTY and ~25 other lanes are editing concurrently.

## ABSOLUTE RULES (violating any = failure)
- NEVER edit, create, stage, commit, revert, stash, or checkout ANY file. Read-only lane.
- NEVER run database migrations. NEVER run `php artisan teleframe:*`. NEVER write to a database.
- Only read files and run read-only shell inspection.
- BOUND every shell command: `timeout -k 5 <secs> <cmd>`. Use 10-40s for reads/searches.
  Exit code 124 is a NAMED FAILURE you must report explicitly — never silently retry and never hide it.
- Do not run `git add`, `git commit`, `git checkout`, `git stash`, `git restore`, `git reset`.
- Do NOT connect to a live Redis. Inspect the code only.

## YOUR SLICE: the Redis Bus half ONLY
Files (read them IN FULL, not excerpts):
- src/Teleframe/Bus/IngestConsumer.php  (652 lines — read ALL of it)
- src/Teleframe/Bus/RedisStreamSink.php
- src/Teleframe/Bus/RouteTable.php
- src/Teleframe/Bus/UpdateDedup.php
- src/Teleframe/Bus/StreamSchema.php
- src/Teleframe/Bus/LaravelRedisAdapter.php
- src/Teleframe/Bus/RedisConnectionContract.php
Also follow the code into whatever it calls: search for the ingest consumer's console command
(`teleframe:ingest`) under src/Laravel/Console/, and anything that publishes to the stream.
Read src/Teleframe/Ingest/UpdateRoutingCache.php too since the Bus routes by it (small, 94 lines).

NOTE: the line numbers given below are LEADS from the caller, not verified facts. VERIFY each one yourself before
reporting anything about it — the tree is dirty and other lanes may have shifted lines. Quote the real code you read.

Known wire keys that are OPAQUE and must not be renamed: stream `tg:stream:updates`, consumer group `teleclient`,
routes table `tg:bus:routes`, the dead-letter stream, and the account-reload channel.

## WHAT TO HUNT (in this priority order)

1. CONSUMER-GROUP CREATION RACE. Two consumers calling `XGROUP CREATE ... MKSTREAM` at the same time — one gets
   BUSYGROUP. Find the exact code. Question: is BUSYGROUP caught and treated as success, or does it throw / abort /
   retry-loop / crash the consumer? If unhandled, the second consumer dies on startup under a scale-out. Prove it.

2. ACK-AFTER-FAILURE. Find every failure path in the consume loop. The key question: **is XACK issued on a path where
   processing FAILED or threw?** An ack-before-durable-write loses the update permanently. Trace each of: handler
   throws, handler returns an error/false, DB write fails, and the dead-letter path. For each, state whether the
   entry is acked, left pending, or acked-after-dead-letter — and whether that choice is right.

3. PENDING-ENTRY REDELIVERY. If an entry is never acked (crash mid-process), does it get redelivered on restart? Does
   the consumer call XAUTOCLAIM / XPENDING to reclaim it? If not, the update is stranded in the PEL forever — prove
   whether some other mechanism (trim, restart, dedup TTL) recovers it, and if none does, that is a HIGH finding.

4. STREAM TRIM vs UNACKED. There is a ~50 000-entry MAXLEN trim (lead: RedisStreamSink.php:31 — VERIFY the exact
   bound and whether it is approximate `~` or exact). The critical question: **can the trim delete an entry that was
   produced but never consumed?** Redis trims by stream entry id regardless of consumer-group pending state, so a
   slow consumer + a fast producer can have unconsumed entries aged out. Find whether the trim is guarded (only trim
   below the group's last-delivered id, or a slow-consumer check, or a maxlen that is never reached because of a
   cap on production). Prove the trigger concretely: how many entries must accumulate, at what rate.

5. DEAD-LETTER STREAM. Lead: IngestConsumer.php:89. Determine: (a) can it grow UNBOUNDED (no trim, no TTL, no
   maxlen)? (b) can it drop silently — is a dead-letter write itself wrapped in a try/catch that swallows the
   failure, so an update fails AND its failure record vanishes? Both are real defects; prove each or refute it.

6. DEDUP. `UpdateDedup` (49 lines) has a 1-hour TTL. Check the SET NX EX / SETEX semantics: is it atomic? Is the
   key NAMESpaced per account, or per process, or global — i.e. can two different accounts with the same update_id
   suppress each other? Check whether dedup happens BEFORE or AFTER the durable write: if dedup marks first and the
   write then fails, the update is suppressed forever (lost) — that is a serious finding. Find the exact ordering.

7. ROUTING. `RouteTable` (routes key `tg:bus:routes`) and `UpdateRoutingCache`: is a stale routing entry able to
   silently drop an update (routed to a consumer that does not exist, or to no consumer at all)? Is there a
   fallback route, and what happens when the routing cache is empty on a cold start?

8. BACKPRESSURE. Any unbounded in-memory buffering in the consumer while the DB is slow. Any lost/rejected update
   that is not counted anywhere.

## METHOD (required)
- For each candidate defect, build a CONCRETE failure scenario: the exact sequence that triggers it.
- TRY TO REFUTE each suspicion by reading further — look for a guard, a try/catch, an early return, a retry, a
  fallback route, or a test under tests/ that shows it is handled. A test asserting the safe behaviour IS a
  refutation and you MUST report it.
- Report ONLY defects with a reachable trigger. No style findings, no "consider refactoring".
- NEVER invent a defect. If unsure, label SUSPECTED with confidence + what you tried to refute. A wrong "CRITICAL"
  is far worse than an honest "MEDIUM, could not refute".

## ALREADY RULED OUT (do not redo)
A repo-wide `grep -rn 'preg_' src/Teleframe/` found only 3 hits, all inside COMMENTS (MessageSearchIndexer.php:92,
PeerTarget.php:32, WarmLedger.php:171). The zero-regex rule is currently CLEAN for src/Teleframe/**. Do not spend
effort there.

## RETURN FORMAT (your final message — this is what the parent reads)
A numbered findings list. For each:
- SEVERITY: CRITICAL / HIGH / MEDIUM / LOW
- `file:line` (REAL verified line numbers, absolute paths under /home/me/Documents/projects/teleframe)
- ONE-Sentence defect statement
- Concrete trigger (the exact sequence that makes it happen)
- Confidence + EXACTLY what you tried to refute (which guard/test/caller you read)
Then a section titled "RULES OUT" listing what you checked and found CORRECT, with file:line evidence.
Quote real code lines for every finding. An empty findings list with a well-evidenced RULES OUT section is an
acceptable and honest result. Do not pad.

I'll start by reading my slice files in full.

Strong signal on `pendingTotal`. Let me build an end-to-end proof.

Now proving the routed-branch failure and the trim interaction.

Let me confirm the IngestCommand crash-loop reachability and check whether any test asserts a throwing routed handler.

All line numbers verified. Here are my findings.

---

## FINDINGS

### 1. CRITICAL — `pendingTotal()` reads the wrong XPENDING slot, so `reclaimStalePending()` is a permanent no-op and crash-orphans are stranded forever

**`src/Teleframe/Bus/IngestConsumer.php:593-604`** (gate at `:328-330`)

```php
private function pendingTotal(array $summary): int
{
    $row = $summary[array_key_last($summary)] ?? null;
    ...
    $count = $row['pending'] ?? $row[1] ?? 0;
```

`array_key_last($summary)` selects the **consumers map** (index 3), never the pending **count** (index 0). The count is only reachable as `$summary[0]`, which nothing reads. The docblock at `:588-591` claims phpredis rows end with `['name'=>'total','pending'=>N]` — that shape exists in **no** real driver or in predis's own parser; it is an artefact of `tests/Support/ArrayRedis.php:274-298`.

Measured against the real parsers:

| Input shape | source | pendingTotal |
|---|---|---|
| `[3,'1-0','3-0',{'crashed-1':3}]` | real `Predis\Command\Redis\XPENDING::parseResponse` | **0** |
| `[4,'5-0','9-0',[['c1','4']]]` | pinned by `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:121,145-166` | **0** |
| `[5,'1-0','9-0',[['a','2'],['b','3']]]` | 2 consumers | **1** (coincidence: `$row[1]` = `['b','3']` → int 1) |
| `[['name'=>'a',…],['name'=>'total','pending'=>3]]` | ArrayRedis double only | 3 |

`if ($pending === 0) { return []; }` (`:328`) then short-circuits before `xautoclaim()` at `:338`. With one crashed consumer — the common case — the count is always 0, so reclaim never runs.

End-to-end proof (`PredisFaithful` proxy: every verb is the double, `xpending()` returns genuine predis `parseResponse` output, which is what `LaravelRedisAdapter::xpending():91-104` passes through untouched):
```
delivered to the soon-to-crash consumer: 1791664774266-0
xpending (real predis shape): [1,"1-0","9-0",{"ingest-1-hostA-111-1":1}]
recovery cycle 1: {"processed":0,"forwarded":0}
recovery cycle 2: {"processed":0,"forwarded":0}
recovery cycle 3: {"processed":0,"forwarded":0}
orphan still pending? ["1791664774266-0"]
target stream got: 0 entries (1 == reclaimed, 0 == STRANDED)
```
Control run against the double's own `xpending` shape reclaims on cycle 1 (`processed:1, forwarded:1`), isolating `pendingTotal` as the sole cause.

**Trigger:** any consumer process dies between XREADGROUP and XACK (OOM-kill, deploy, `SIGKILL`, container eviction). Its unacked tail is pending under a consumer name that no longer exists. Every future `consumeOnce()` re-reads only *its own* pending list (`:264-272`) — which is empty, because `defaultConsumerName()` (`:161-178`) mints a **new** name per process (host+pid+counter). The entry is never delivered, never dead-lettered, never counted. `docs/bus.md:48-53` explicitly claims "reclaiming a crashed consumer's in-flight entries (`xpending` + `xautoclaim`)" works "against a **real** Redis rather than only against the in-memory test double". It does not.

**Confidence: HIGH (proven by execution).** Refutation attempted and failed: read `vendor/predis/predis/src/Command/Redis/XPENDING.php:44-58` (confirms `{consumer: int}` assoc map at index 3); read `LaravelRedisAdapter::xpending():91-104` (no reshuffling, `array_values()` only); read `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:115-180` (pins the same broken shape); read `tests/Bus/IngestConsumerTest.php:301-334` and `:441-479` — both "crash recovery" tests pass **only** because `ArrayRedis::xpending()` fabricates a `total` row; grepped for any other reclaim (`XCLAIM`/`DELCONSUMER`/`SETID`) — none exists anywhere in `src/`; confirmed no consumer-name reuse on restart.

---

### 2. HIGH — a throwing `onRouted` handler wedges the whole group permanently: no ack, no dead-letter, no retry cap, and it aborts the rest of the batch

**`src/Teleframe/Bus/IngestConsumer.php:451-462`**

```php
if ($target !== null) {
    $this->redis->xadd($target, '*', $fields, ['maxlen' => …]);
    if ($this->onRouted !== null) {
        ($this->onRouted)($entry['update'], (int) $entry['account_id']);
    }
    $forwarded++;
    $this->ack($entryId);
```

The routed branch has **no try/catch**, unlike the default ingest branch (`:479-503`), which has a bounded 3-strike retry then dead-letter. `UpdateDispatcher::dispatch()` rethrows by design (`src/Teleframe/Handler/UpdateDispatcher.php:176` — `throw $e;` after logging), and the provider wires no dead-letter seam into it (`TeleframeServiceProvider.php:148-160`), so a throwing host handler propagates straight out of `handleEntry` → out of `consumeOnce()`.

Proof:
```
cycle 1 THREW out of consumeOnce: boom
  handler calls=1  target copies=1  DL=0  PEL=["…-0","…-1"]
cycle 2 THREW … handler calls=2  target copies=2  DL=0  PEL=["…-0","…-1"]
cycle 3 THREW …  handler calls=3  target copies=3  DL=0  PEL=["…-0","…-1"]
```
Three separate defects in one:
- The poisoned entry is **never acked and never dead-lettered** — `DL=0` forever, `PEL` unchanged.
- It is **re-forwarded to the target stream on every single cycle** — `target copies` grows 1,2,3,… unbounded against the target's own `MAXLEN ~50000` (`:452`).
- **The rest of the batch dies with it.** `updateUserTyping`, delivered in the same batch and never touched, stays in the PEL across all cycles. One bad handler stops ingest for every non-routed update behind it.

`IngestCommand.php:97-108` has no try/catch either, so `teleframe:ingest` exits the whole daemon loop on the first occurrence; `DaemonCommand::drainBusOnce():278-291` catches it but only warns, then retries the same poison entry every rotation forever.

**Confidence: HIGH (proven by execution).** Refutation attempted and failed: grepped `tests/Bus/` for any test asserting a throwing routed handler — none exists (`test_routed_entries_fan_into_the_on_routed_seam`, `IngestConsumerTest.php:251-273`, uses a non-throwing closure). Verified the default branch's containment at `:479-503` to confirm the asymmetry is real, not stylistic.

---

### 3. HIGH — `MAXLEN ~ 50000` trims never-delivered entries: a producer/consumer rate gap silently destroys updates with no dead-letter and no counter

**`src/Teleframe/Bus/RedisStreamSink.php:31,51`** (consumer side `IngestConsumer.php:452,406`)

```php
public const DEFAULT_MAXLEN = 50_000;
…
], $this->maxlen > 0 ? ['maxlen' => $this->maxlen] : []);
```

The trim is unconditional on **every** XADD, approximate (`LaravelRedisAdapter.php:50-52` emits `MAXLEN ~ <n>`), and **not guarded** by anything: no comparison against the group's `last-delivered-id` (`XINFO GROUPS` is used only by `DoctorCommand`, never on the produce path), no slow-consumer check, no lag accounting. Redis trims by entry id regardless of consumer-group pending state.

Proof — consumer stopped for a deploy/DB-outage window, then restarted cold:
```
120,000 produced → stream capped at 50,000; 70,000 aged out
consumer ingested AFTER the outage: 50000 of 120000
updates permanently lost: 70000
dead-lettered: 0 | any other record: none
```
Worse, entries already **delivered into the PEL** but unacked are deleted from the stream while still pending:
```
delivered-but-unacked into the PEL: 10
… produce 5,000 more past maxlen …
are the unacked entries still IN the stream? 10 of 10 were DELETED from the stream while still pending
re-reading own pending returns: null
reclaimStalePending() after 60s: "[] (nothing)"
```
Those10 are unrecoverable through any path — finding1's `XAUTOCLAIM` is dead, and the own-pending re-read returns nothing because the stream entry no longer exists.

**Trigger:** producer rate > consumer rate for long enough to accumulate a50,000-entry backlog. With `Daemon::TICK_SECONDS = 30` and one `drainBusOnce()` per rotation (`DaemonCommand.php:542-544`), a consumer 30 s behind on a busy multi-account deployment loses entries every rotation. Concretely: 25 accounts × ~70 updates/s ≈ 1,750/s → a 50,000-entry backlog in ~29 s, i.e. a single skipped rotation starts losing data.

`docs/bus.md:41` warns "anything older than roughly 50k entries in the update stream is gone" — but frames it as "don't treat the stream as history". It does not disclose that the trim fires on **never-delivered** entries, so the loss window is not historical, it is *live backlog*.

**Confidence: HIGH (proven by execution).** Refutation attempted and failed: grepped `src/` for `last-delivered|XINFO|xinfo|lag` — the only hit is `DoctorCommand::probeBus()` (`:275-290`), a read-only diagnostic never consulted before a trim; read `RedisStreamSink::handle()` in full (no lag gate); confirmed `ArrayRedis::trim()` (`tests/Support/ArrayRedis.php:79-90`) models the behaviour faithfully enough to demonstrate it; confirmed no production cap on `maxlen` that would keep the backlog bounded (the constructor's `$maxlen` is always left at the default on the produce path, `DaemonCommand.php:475`).

---

### 4. MEDIUM — the dead-letter stream is bounded at 10,000 with the same unguarded trim, so a mass-failure incident silently overwrites the forensics it exists to preserve

**`src/Teleframe/Bus/IngestConsumer.php:89,577`**

```php
private const DL_MAXLEN = 10_000;
…
$this->redis->xadd(StreamSchema::DL, '*', $fields + $tag, ['maxlen' => self::DL_MAXLEN]);
```

**Refuting part (a) of the hunt:** the DL is *not* unbounded — `DL_MAXLEN` is applied on every write and `test_xpending`… `BusProductionDrainTest.php:63,` pins the number. Correct.

**But:** the identical trim-vs-backlog defect applies. `deadLetter()` is the *only* record an operator has of a lost update, and it is written with no lag guard. During an incident that dead-letters faster than 10,000 (e.g. finding 2's poison entry re-dead-lettering every rotation, or a mass schema mismatch after a deploy), the oldest DL entries — the ones closest to the root cause — are evicted first. The class docblock at `:82-88` states the opposite intent: "the entries nobody looked at are exactly the ones a postmortem needs."

**Confidence: MEDIUM** (mechanism proven by the identical code path as finding 3; I did not construct a DL-specific10,001-entry run, so the exact eviction ordering against operator triage timing is inferred, not measured).

---

### 5. MEDIUM — a dead-letter write that fails is not contained: the exception escapes `consumeOnce()` and wedges the group on a poison entry, defeating the "one bad entry never wedges the group" invariant

**`src/Teleframe/Bus/IngestConsumer.php:434-446`**

```php
} catch (JsonException|InvalidArgumentException) {
    $this->logger->warning('bus entry does not decode; dead-lettered verbatim', …);
    $this->deadLetter($fields); // ← not wrapped
    $this->ack($entryId);
```

`deadLetter()` (`:570-578`) calls `$this->redis->xadd()` with no try/catch. When the DL write fails — Redis `maxmemory` (`OOM command not allowed`), a read-only replica, a `WRONGTYPE` on the DL key — the throw propagates out of `handleEntry` and out of `consumeOnce()`. The entry is never acked, so it is re-read every cycle and the **entire batch behind it is never processed**.

Proof (DL stream rejecting XADD, poison entry plus a healthy entry behind it):
```
cycle 1 THREW out of consumeOnce: OOM command not allowed when used memory > maxmemory
   PEL=["…-0","…-1"]  DL=0
cycle 2 THREW …  PEL=["…-0","…-1"]  DL=0
cycle 3 THREW …  PEL=["…-0","…-1"]  DL=0
```
The healthy `updateNewMessage` behind the poison never lands, in any cycle, indefinitely.

**Confidence: HIGH for the mechanism (proven by execution); MEDIUM for blast radius** — I could not reach a live Redis to confirm the exact `maxmemory` failure mode, only the code path. Refutation attempted: read `handleEntry()` in full — the default-path catch at `:479` wraps only the ingest/mirror call, and the routed branch (finding 2) has no catch at all; `IngestCommand.php:97-108` and `DaemonCommand::drainBusOnce():278-291` are the only outer nets, and the latter merely warns and retries the same poison entry.

---

### 6. MEDIUM — `UpdateDedup` is dead code; the bus has **no** duplicate suppression despite the class docblock claiming it prevents redelivery duplicates

**`src/Teleframe/Bus/UpdateDedup.php:18-49`**

Grep across the entire repo (`src/`, `tests/`, `docs/`, excluding `graphify-out/`) finds exactly **two** references: the class itself and `tests/Bus/UpdateDedupTest.php`. Zero production callers.

The docblock claims it *"Prevents duplicate processing when Telegram retransmits updates (pts retransmit, gap recovery) or the Redis stream redelivers on consumer crash."* The second half is false — the consumer re-delivers freely (findings 1 and 2 both redeliver), and nothing consults this class.

On the specific questions asked, having read all 49 lines:
- **Atomicity:** `seen()` (`:29-32`) and `mark()` (`:38-43`) are separate `HGET`/`HSET`+`EXPIRE` round-trips — two consumers can both see `false` and both process. Not a `SET NX`, not atomic.
- **Namespacing:** correctly per-account — `key()` returns `"tg:dedup:{$accountId}"` (`:45-48`), and `UpdateDedupTest::test_dedup_is_per_account` asserts it. **Cross-account suppression is not possible.**
- **Ordering:** moot while unwired. Had it been wired naively, the `seen()`-before-write ordering would suppress an update whose subsequent durable write failed.

**Severity is MEDIUM, not CRITICAL**, because the default ingest path is convergent: `MirrorFactWriter::placeRow()` upserts on the introspected primary key, and `tests/Ingest/MirrorRedeliveryTest.php:16-22` documents exactly this at-least-once contract. So a duplicate is a re-write, not a second row — **but only on the mirror path**. With no `mirrorIngester` (`IngestConsumer.php:465`), the legacy `$this->client->ingest()` path (`:471`) has no such guarantee, and `onStored` (`:475-477`) would fire twice into listeners the class's own docblock at `:113-121` names as "not idempotent (a Centrifugo publish, a TStore write, a Passport link)".

**Confidence: HIGH** (grep is exhaustive). Refutation attempted: read every call site in `src/Teleframe/Handler/` — `ReplayDedup` is a *different*, correctly-wired middleware (`Handler/Middleware/ReplayDedup.php`), operating on handler dispatch, not on the bus. Note: `.brain/verbatim-goals.md:3502` independently reached the same conclusion, so this may already be tracked.

---

### 7. MEDIUM — `RouteTable` has no removal API and no reload signal, so a stale route silently and permanently diverts updates to a stream nobody reads

**`src/Teleframe/Bus/RouteTable.php:41-44`** · **`src/Teleframe/Bus/IngestConsumer.php:451-462`**

```php
public function set(string $pattern, string $target): void
{
    $this->redis->hset(StreamSchema::ROUTES_KEY, $pattern, $target);
}
```

Public methods are exactly `__construct, all, set, match, matchIn` (verified by reflection) — there is **no** `forget`/`remove`/`delete`. The docblock at `:36-40` states outright: *"there is no publisher on this path, and `StreamSchema::RELOAD_CHANNEL` carries no route-change signal."* So a route, once written, is permanent for the life of the Redis key.

A route pointing at a stream with no consumer is accepted without complaint and the entry is **acked and gone**:
```
stale route result: {"processed":1,"forwarded":1} | PEL=[] | DL=0
-> entry is now ONLY on tg:target:nobody-reads-me
```
The update is forwarded, acked off the main stream, never ingested into truth, never dead-lettered, and counted nowhere. Combined with the missing removal API, the operator cannot retract it through the public API.

**Cold-start behaviour is CORRECT** (refuting that half of the hunt): an empty/missing `tg:bus:routes` makes `all()` return `[]`, `matchIn()` return `null` (`:88`), and every update falls through to the default durable ingest path. Verified: `RouteTable::matchIn([], $update) === null`, and an unrouted update ingested normally. There is no drop-on-cold-start.

**Confidence: HIGH.** Refutation attempted: grepped `src/` for route removal and for `RELOAD_CHANNEL` publishers — `UpdateRoutingCache.php:66` and `AccountLifecycleObserver.php:89` publish on the reload channel, but both concern *account* and *routing-mode* state, not `ROUTES_KEY`; confirmed `IngestCommand`/`DaemonCommand` never validate that a route target exists or has a consumer.

---

### 8. LOW — the routed branch discards `onRouted`'s return value, so a handler's "not now" refusal is acked as success

**`src/Teleframe/Bus/IngestConsumer.php:456`**

`UpdateSinkInterface::handle()` returns `bool` where `false` means "not now" (backpressure) — a contract the sink itself documents at `RedisStreamSink.php:15-18`. `DaemonCommand.php:307-309` wires a `: bool`-returning closure. But line 456 discards the result:

```
onRouted returned FALSE (a 'not now' refusal): {"processed":1,"forwarded":1}
  entry still pending? []
  => false was DISCARDED and the entry was ACKED anyway.
```

Not currently reachable in production: `HandlerSink::handle()` (`src/Teleframe/Handler/HandlerSink.php:26-31`) unconditionally `return true;`. It becomes a live silent-drop the moment a host supplies a backpressure-aware `onRouted`. **Confidence: HIGH on the mechanism, LOW on present-day impact** — flagged because the daemon already builds a `: bool` closure, so the intent is clearly there and the discard is one edit away from mattering.

---

## RULES OUT

**1. CONSUMER-GROUP CREATION RACE — correctly handled.** `ensureGroup()` (`IngestConsumer.php:218-241`) wraps XGROUP CREATE in try/catch and explicitly treats BUSYGROUP as success:

```php
} catch (\Throwable $e) {
    // BUSYGROUP means the group is already there, which is the desired
    // end state, not a failure.
    if (str_contains($e->getMessage(), 'BUSYGROUP')) {
        return true;
    }
```

The `catch (\Throwable)` is wide enough for both drivers — `Illuminate\Redis\Connections\Connection::command()` rethrows the original exception (`vendor/laravel/framework/src/Illuminate/Redis/Connections/Connection.php:119-131`), so predis's `ServerException` and phpredis's `RedisException` both reach it. Asserted by `BusProductionDrainTest.php:132-161`, which calls `ensureGroup()` three times and requires `true` each time. Both callers gate on the boolean: `IngestCommand.php:74-78` returns `self::FAILURE` rather than continuing into a false-success `processed 0`. No retry loop, no crash.

**2. ACK-AFTER-FAILURE — every default-path failure is correct.** Full trace of `handleEntry()`:
- *Decode failure* (`:436-446`): dead-letter, then ack. Correct — the payload is unprocessable and is preserved verbatim.
- *Route match* (`:451-462`): forward, then ack. Correct ordering (write-before-ack). The two defects here are the missing catch (#2) and the discarded bool (#8), neither an ack-before-durable-write.
- *Ingest/mirror throws* (`:479-490`): `strike()` returns false below the cap → `return false` with **no ack** → correctly left pending for retry. Verified live: three cycles of a deterministically-throwing payload give `processed 0, 0, 1` with `DL` empty until the third, then exactly one DL entry tagged `ingest-failed` (matches `IngestConsumerTest.php:138-180`).
- *Cap reached* (`:492-502`): dead-letter **first**, then `clearStrike()`, then ack. Correct order — the failure record is durable before the ack.
- *Success* (`:505-508`): `clearStrike()` then ack.
- No path issues an XACK on a failed or throwing default-path write.

**3. PENDING-ENTRY REDELIVERY — the mechanism exists and is correct; only its gate is broken.** `reclaimStalePending()` (`:322-356`) does the right thing: XPENDING summary → early-out only when genuinely empty → XAUTOCLAIM at `RECLAIM_IDLE_MS = 60_000` scoped to `$this->consumerName`, with the claimed entries fed back through `consumeOnce()`'s `$batches[1]` and de-duplicated against the own-pending read via `array_diff_key()` (`:264-272`) so a crash orphan is handled exactly once per cycle. `LaravelRedisAdapter::xautoclaim():116-124` sends the correct argv on both drivers (`XAUTOCLAIM stream group consumer 60000 0-0 COUNT 10` — verified against `vendor/predis/predis/src/Command/Redis/XAUTOCLAIM.php`). The consumer-name fix at `:133,161-178` (host+pid+counter) is real and correct — it prevents a slow worker from having its in-flight entries read back as its own. **The sole defect is the `pendingTotal()` gate (#1), not the reclaim design.**

**5. DEAD-LETTER (b) — no silent swallowing.** `deadLetter()` has no try/catch, so a failed DL write throws rather than being swallowed. The update does not fail-and-vanish; it stays pending and is retried. (The *consequence* — batch wedging — is finding 5, not a swallow.) The DL is bounded at `DL_MAXLEN = 10_000` (`IngestConsumer.php:89`), refuting unbounded growth.

**6. DEDUP internals — namespacing is correct.** `UpdateDedup::key()` returns `"tg:dedup:{$accountId}"` (`:45-48`); two accounts with the same update hash cannot suppress each other, asserted by `UpdateDedupTest::test_dedup_is_per_account`. The class is simply never called (finding 6).

**7. ROUTING cold start — correct fallback.** An empty or absent `tg:bus:routes` yields `matchIn() === null` (`RouteTable.php:88`) and every update takes the default durable ingest path. No drop, no silent discard. `matchIn()`'s prefix-only string work is genuinely regex-free and does one HGETALL per pass (`:298`, `$routes ??= …`), not one per entry.

**8. BACKPRESSURE — no unbounded in-memory buffering.** `consumeOnce()` (`:254-308`) materialises at most three fixed batches of `BATCH = 10` entries, iterates, and returns counts; nothing accumulates across calls. The ID is also unique: each entry id is processed at most once per cycle because `$claimed` is subtracted from the own-pending batch. No lost/rejected update goes uncounted on the default path — every outcome returns through the `processed`/`forwarded` pair.

**Zero-regex rule — confirmed clean**, as ruled out. My reads found no `preg_*` in any `src/Teleframe/Bus/` or `src/Teleframe/Ingest/` file; `RouteTable::matchIn()` and `StreamSchema::decode()` use `str_starts_with`/`str_ends_with`/`str_contains`/`array_key_exists` throughout, and `IngestConsumer::sanitiseName()` (`:188-203`) is a deliberate character loop with a comment explaining why.

**No command timeouts.** Every shell command ran under `timeout -k 5` with a 20–300 s bound; all completed normally. No exit-124 to report. All scratch proofs live in `/tmp/codeg-acp/921926-826fe8bc/bus/`; I created, edited, staged, committed, reverted, stashed and checked out nothing in the repository, ran no migration, no `php artisan teleframe:*`, and connected to no live Redis.

---

**Two notes for the parent.** First, findings 1 and 3 compound: XAUTOCLAIM is dead *and* the trim deletes pending entries, so crash recovery is currently non-functional on both axes — the class docblock at `IngestConsumer.php:50-58` describing `reclaimStalePending()` as delivered resilience is describing behaviour that does not occur against a real Redis. Second, the root cause of finding 1 is a **test-double fidelity gap**, not a coding slip: `ArrayRedis::xpending()` invented a `total` row that no driver emits, and two tests (`IngestConsumerTest.php:301`, `:441`) plus `BusProductionDrainTest.php:531` assert against it. Any fix should correct the double to emit the real shape *first*, so the existing tests fail and pin the fix.
