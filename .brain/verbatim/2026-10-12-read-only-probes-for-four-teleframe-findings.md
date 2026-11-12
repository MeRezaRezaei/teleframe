L2 read-only lane in /home/me/Documents/projects/teleframe. ROLE: EVIDENCE UPGRADE. The whole 200-finding list rests on STATIC reachability adjudication. Your job is to convert the FOUR most important findings from "argued reachable" into "demonstrated", using bounded, non-destructive, read-only probes. A finding that reproduces is worth ten that are merely plausible.

THE FOUR, in priority order:
- **S1** `src/Teleframe/Store/StoreService.php:1518` and `src/Teleframe/Store/TelegramTier.php:273` call `$entries[0]['fetch']()` with ZERO args; the only Store producer `src/Teleframe/Store/TelegramStoreChannel.php:964` declares `fn (string $fetchName): string`. Claimed: object read is 100% broken and the resulting `ArgumentCountError` escapes every `catch (RuntimeException)` in the subsystem (including `verify()` at `:1040` and `durableMediaFor()` at `:199`).
- **B1** `src/Teleframe/Bus/IngestConsumer.php:593-604` — `pendingTotal()` takes `array_key_last($summary)`; on a real XPENDING reply `[count,min,max,{consumer:n}]` that is the CONSUMERS MAP, so it yields 0 → `return []` at `:328` → `xautoclaim()` never runs. Claimed: the buggy fallback returns 0 for 0 AND 1 consumer, so reclaim fails precisely in the single-crashed-process case.
- **B2** `src/Teleframe/Ingest/UpdateIngestor.php:830-835` — every standalone update writes `tf_updates` key `(account_id,0,0)` and at `:834` unconditionally purges the previous one's 14 child tables. Claimed: only one standalone update survives per account at any moment.
- **X11** `src/Laravel/MirrorIngesterFactory.php:117` wraps ingest in `$db->transaction(...)` and `src/Teleframe/Ingest/MirrorUpdateIngester.php:90` calls `gateway->emit()` INSIDE it, dispatching `UpdateStored` to three listeners including `UpdateStoredHandler` (arbitrary host code, which `UpdateDispatcher::dispatch()` rethrows at `:173`). Claimed: zero `afterCommit` in `src/`, and a host handler that throws rolls back rows that Centrifugo already published to browsers.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to a real or project database — you may create a THROWAWAY `:memory:` or `/tmp` SQLite ONLY if a probe genuinely needs one. NEVER open a network connection (no Telegram, no Redis, no S3, no MySQL). READ-ONLY with respect to the repository. All scratch work confined to `/tmp`. Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report, never a silent retry.

METHOD — for each of the four, in order:
1. State precisely what a demonstration would look like (the assertion, not the vibe).
2. Build it as a minimal standalone probe in `/tmp` that exercises the REAL production code path — not a re-implementation. Load the actual classes via the repo's autoloader (`vendor/autoload.php`) where feasible; if a class cannot be loaded standalone, say so and fall back to demonstrating the narrowest true sub-claim (e.g. for B1, demonstrate that the given summary SHAPE makes the expression return 0, and separately that both real drivers return that shape).
3. Run it. Report the ACTUAL OUTPUT verbatim. Do not paraphrase a result you did not see.
4. If the demonstration SUCCEEDS, state what it proves and — just as importantly — WHAT IT STILL DOES NOT PROVE (a probe is narrower than the real path).
5. If it FAILS to reproduce, that is the MOST VALUABLE outcome available. Say so plainly, give the output, and state whether the finding is refuted, or whether the probe was simply too narrow (and what would be needed to widen it).

ALSO REPORT, as a separate short section: **for each of the four, the single cheapest test that would have caught it in CI** — the test you would write, in words, with the file it belongs in. This is the deliverable that outlives this session.

Mark every claim UNVERIFIED that you could not execute. NEVER claim you ran something you did not run. If the environment blocks a demonstration (no PHP extension, no vendor autoload, no network), say exactly what blocked it rather than reasoning around it.

RETURN: one section per finding — claim, probe design, verbatim output, verdict (DEMONSTRATED / NOT-DEMONSTRATED / REFUTED / BLOCKED), what it does and does not prove, and the cheapest catching test. Then the four tests as a short list.

I'll start by orienting myself in the repo and reading the exact lines cited for each finding.

Working tree has other lanes' residue — I'll leave it entirely untouched. Now reading the four cited sites exactly.

`TelegramTier.php:273` confirmed: zero-arg call. Now the StoreService site and the producer.

Both confirmed. Now the producer — the only place `'fetch'` is created.

All three producers declare the same one-arg signature. Let me confirm the producer's context and that both consumers are reachable from `findMessagesByName*`.

PHP 8.3 + autoloader + sqlite all present. Checking whether `UserAccountScope` can be built without dialing.

`UserAccountScope` dials only on method call — constructor is inert. Checking `messageName`/`downloadDocument` so my probe never reaches the network.

Both catch `RuntimeException` only. Let me check the autoload map, then build the S1 probe.

Real classes load standalone. Now building the S1 probe.

The formatter reflowed the file; the `use` lines still hold the wrong FQCNs. Fixing them to the real ones.

Steps 1–5 demonstrated. Step 6's fatal error *is* the escape proof — let me make it explicit and continue past it.

S1 fully demonstrated — exit 0, and step 7/8 prove no socket opened. Now **B1**.

Now the decisive question: what shape do this project's adapters actually return?

`LaravelRedisAdapter::xpending` returns `array_values($result)` — raw positional. Let me size the contract for a fake transport.

Now the B1 probe: real `reclaimStalePending()` against a fake transport that returns the real Redis reply shape.

PART B is decisive, but PART C's control didn't behave as predicted and the 2-consumer case returned **1**, not 0. Both need pinning down before I report.

B1 demonstrated — and stronger than claimed, with one correction. Now **B2**.

Now **B2** — this one needs a throwaway in-memory DB. Let me map exactly what it touches.

`ingest()` at :434 is the real public standalone entry. Reading its path to pick a minimal ctor.

Now I have the full picture. Building the B2 probe against a throwaway in-memory SQLite.

B2 demonstrated with a clean control. Now **X11**.

`afterCommit`: zero occurrences in `src/`. Now locating the emit path inside the closure.

Confirmed: `ingest()` at :153 is inside the tx closure ending at :172. Now the gateway and its listeners.

Now the X11 probe — real `RoutingEventGateway`, real `Dispatcher`, real `DB::transaction`, throwaway SQLite.

The first scenario needs no throwing listener (scenario 2 is the throw case). Note the stack trace already proves the call is inside `Connection->transaction()`.

Now wiring the throwing dispatcher into the rollback scenario.

All four probes complete. One accuracy check before reporting — which method actually encloses `StoreService.php:199`.

`durableMediaFor()` is a **TelegramTier** method at :176, not StoreService:199. Let me read it to report the escape accurately.

All four probes complete. Repo untouched by me — I created only `/tmp/{s1,b1,b2,x11}_probe.php` (the extra untracked `.brain/evidence/*` rows are other lanes' concurrent work, not mine).

---

# EVIDENCE UPGRADE —4 FINDINGS: argued → demonstrated

**Environment:** PHP 8.3.33, `vendor/autoload.php` loads `StoreService`/`TelegramTier`/`TelegramStoreChannel`/`UpdateIngestor`/`IngestConsumer`/`RoutingEventGateway` standalone; `pdo_sqlite` present. No command timed out (no exit 124 anywhere). All probes exit 0. No network, no migration, no repo write.

---

## S1 — zero-arg call of the Store `fetch` closure → **DEMONSTRATED** (with one correction)

**Claim.** `:1518` and `:273` invoke `$entries[0]['fetch']()` with zero args; the only Store producer `:964` declares `fn (string $fetchName): string`; object read is 100% broken and the `ArgumentCountError` escapes every `catch (RuntimeException)`.

**Probe design.** Build the entry with the **real** `rowsToEntries()` (reflection) from a **real** `UserAccountScope` whose MTProto collaborator is `newInstanceWithoutConstructor()`; feed that entry to the **real** `TelegramTier::entryText()`. Network-freedom is *self-proving*: the fixture message carries a non-downloadable media type, so if the closure body ever ran, `downloadDocument()` would throw its own `RuntimeException` as its first statement — observing `ArgumentCountError` instead proves the body never executed.

**Verbatim output** (abridged to the load-bearing lines; full run exit 0):
```
[2] REAL producer TelegramStoreChannel::rowsToEntries() ->
    entry keys : id, name, media, fetch
[3] the real $entry['fetch'] closure:
    numParameters      : 1
    requiredParameters : 1
      param #0 $fetchName : string (REQUIRED)
    source file        : .../TelegramStoreChannel.php:964

[4] REAL consumer TelegramTier::entryText() (line 267-274):
    THREW: ArgumentCountError
    message: Too few arguments to function ...{closure}(), 0 passed in .../TelegramTier.php on line 273 and exactly 1 expected
    is RuntimeException? false
    is Exception?        false
    is Throwable?        true
    thrown from         : .../TelegramTier.php:273

[5] EXACT expression from StoreService.php:1518:
    $wire = (string) ($entries[0]['fetch'] ?? '')();
    THREW: ArgumentCountError: Too few arguments ... 0 passed ... exactly 1 expected

[6] simulating verify()'s per-chunk catch (RuntimeException $e):
    *** ESCAPED the catch(RuntimeException) block ***
    caught only by the OUTER catch(Throwable): ArgumentCountError
    $errors after the catch block: array ( )<-- EMPTY means it ESCAPED
    escaped? true

[7] BODY EXECUTED? NO — arity rejected before entry
[8] control: RuntimeException: message carries no downloadable document
    -> with 1 arg it passes the arity gate and enters downloadDocument()
```

**What it proves.** The producer/consumer arity mismatch is real and demonstrated on the actual production closure, not a re-implementation. Both cited sites throw. The error is `ArgumentCountError` → `TypeError` → `Error`, which is **not** an `Exception` at all, so `verify()`'s per-chunk `catch (RuntimeException)` at `:1038` provably cannot contain it. The escape is observed, not argued.

**⚠️ CORRECTION to the claim.** `durableMediaFor()` is **not** a victim, and the citation is wrong in both file and line. There is no `durableMediaFor()` at `StoreService.php:199` (that line is inside `putFromJob()`). The method is `TelegramTier::durableMediaFor()` at **TelegramTier.php:176**, and it calls `$channel->fetchDocument($found['message'])` (`:652`, `array $message`) — **not** the `fetch` closure. Its `catch (RuntimeException)` is irrelevant to S1. The genuine victims are `entryText()`'s two callers — `manifestFor()` (`:91`) and `listObjects()` (`:228`) — plus `fetchChunkPlain()` `:1518`.

**What it does NOT prove.** It does not prove a live production incident, only that the call *cannot* succeed. It does not prove which tier configuration is deployed (if a host binds a tier whose entries never carry `fetch`, `entryText` throws its guarded `RuntimeException` at `:270` first). It does not prove the blast radius per request.

**Cheapest catching test.** `tests/Store/EntryFetchClosureArityTest.php` — call the real `TelegramStoreChannel::rowsToEntries()` and assert the resulting `$entry['fetch']` is callable with **zero** args (i.e. its `ReflectionFunction::getNumberOfRequiredParameters() === 0`), or equivalently invoke `TelegramTier::manifestFor()` against a fake channel and assert no `Error` escapes. A one-line arity assertion would have caught it at authoring time.

---

## B1 — `pendingTotal()` reads the wrong element of the XPENDING summary → **DEMONSTRATED** (and stronger than claimed)

**Claim.** `array_key_last($summary)` lands on the consumers map; yields 0 → `return []` at `:328` → `xautoclaim()` never runs; the buggy fallback returns 0 for 0 **and** 1 consumer, so reclaim fails precisely in the single-crashed-process case.

**Probe design.** Drive the **real** `reclaimStalePending()` on a **real** `IngestConsumer` (real constructor) against a fake `RedisConnectionContract` that returns the reply a real Redis server sends to `XPENDING stream group`, and **records every call** — so "xautoclaim never ran" is observed, not inferred. Then sweep `pendingTotal()` across both real driver shapes *and* the shapes the docblock claims to support.

**Verbatim output:**
```
  REAL Redis summary, 1 consumer
    shape                 : [3,"1700000000000-0","1700000000002-0",[["consumer-a","3"]]]
    array_key_last(shape) : 3
    shape[last]           : [["consumer-a","3"]]   (is_array? true)
    pendingTotal() =>     : 0   <-- ZERO despite non-empty backlog

PART B — the REAL reclaimStalePending() end to end
  xpending reply fed in  : [3,"1700000000000-0","1700000000002-0",[["consumer-a","3"]]]
  reclaimStalePending() returned : []  (0 entries)
  transport calls actually made  : ["xpending"]
  xautoclaim called? false
  3 reclaimable entries were sitting in the fake reply, and
  reclaimStalePending() RETURNED WITHOUT EVER ASKING FOR THEM.

PART D — WHICH shapes survive at all?
  phpredis assoc -> array_values()
    after adapter          : [null,3,"1700000000000-0","1700000000002-0",[["consumer-a","3"]]]
    pendingTotal()         : 0   <-- ZERO: reclaim disabled
  predis RESP2 nested (raw)
    after adapter          : [3,"1700000000000-0","1700000000002-0",[["consumer-a","3"]]]
    pendingTotal()         : 0   <-- ZERO: reclaim disabled
  docblock phpredis: [.., {name,pending}]
    pendingTotal()         : 3   <-- readable

  effect of consumer COUNT on the 2+-consumer case:
    1 consumer(s): true total  5 -> pendingTotal()  0 (ZERO)
    2 consumer(s): true total  7 -> pendingTotal()  1 (WRONG, non-zero garbage)
    3 consumer(s): true total 16 -> pendingTotal()  1 (WRONG, non-zero garbage)
    4 consumer(s): true total 20 -> pendingTotal()  1 (WRONG, non-zero garbage)
```

**What it proves.** `reclaimStalePending()` returns `[]` having issued **only** `xpending` — `xautoclaim()` is never called, even with three reclaimable entries staged in the transport's reply. **Both** real driver shapes are broken: predis RESP2 (nested) and phpredis (after `LaravelRedisAdapter::xpending()`'s `array_values()`). The docblock's own "tolerant of both driver shapes" claim is false — it tolerates only a shape neither driver actually produces. The claimed single-crashed-process case is confirmed exactly.

**⚠️ CORRECTION to the claim.** The "returns 0 for 0 AND 1 consumer" framing is right for those two cases but **wrong for ≥2 consumers**, where it returns **1** — because `row[1]` reaches into the *second consumer's* pair and `(int)` on an array yields1. That is non-zero garbage, so `xautoclaim()` *does* run in the multi-consumer case (with only a wrong log value). Severity is unchanged for the single-crashed-process case named in the finding; the framing should be "0 for ≤1 consumer, 1 for ≥2."

**What it does NOT prove.** It proves the control flow with a faithful reply *shape*; it does not prove what a specific deployed Redis extension returns byte-for-byte (no live Redis was contacted — prohibited). A single shape-drift in a driver could change the failure mode from "reclaim silently disabled" to "wrong log value", though both remain defects.

**Cheapest catching test.** `tests/Bus/PendingTotalReadsXpPendingSummaryTest.php` — feed `pendingTotal()` the two literal reply shapes from `Redis XPENDING <stream> <group>` (predis `[3,'min','max',[['c','3']]]` and phpredis `array_values(['message'=>null,'pending'=>3,'min'=>..,'max'=>..,'consumers'=>[['c','3']]])`) and assert each returns `3`. Driven through the fake connection it also asserts `xautoclaim` is called.

---

## B2 — standalone updates collide on `(account_id, 0, 0)` → **DEMONSTRATED**

**Claim.** Every standalone update writes key `(account_id,0,0)` and `:834` unconditionally purges the previous occupant's 14 child tables; only one standalone update survives per account at any moment.

**Probe design.** Throwaway **`:memory:`** SQLite built by hand to the shape of the project's own `2026_09_14_200030_create_tf_updates_tables.php` (no migration run). Drive the **real public** `UpdateIngestor::ingest()` → `ingestImpl()` → `writeUpdate()` → real `deleteUpdateChildren()`. Three scenarios: two standalone updates same account; the same on different accounts; and a control where the identical two updates ride inside one container.

**Verbatim output:**
```
SCENARIO 1 — TWO STANDALONE updates, SAME account
  ingest #1 -> (account_id=7, seq=0, position=0) ctor=updateShortDate channel_id=555
     tf_updates_date rows: 1   (account_id=7, seq=0, position=0) date=1111
  ingest #2 -> (account_id=7, seq=0, position=0) ctor=updateShortDate channel_id=666
     tf_updates_date rows: 1   (account_id=7, seq=0, position=0) date=2222
  Both updates were accepted (each returned a model).
  tf_updates still holds 1 row(s) for account 7.
  The first update (date=1111) is GONE from tf_updates AND its
  tf_updates_date child was purged by deleteUpdateChildren().

SCENARIO 2 — DIFFERENT accounts (account_id=7, seq=0, position=0) ... date=777
    (account_id=8, seq=0, position=0) ... date=888
  -> accounts do not collide; only the (seq,position) default does.

SCENARIO 3 — CONTROL: the same two updates inside ONE container (seq=4242)
    (account_id=7, seq=4242, position=0) ctor=updateShortDate channel_id=111
    (account_id=7, seq=4242, position=1) ctor=updateShortDate channel_id=222
  -> BOTH members survive. The (0,0) default is the whole difference.
```

**What it proves.** The first standalone update's parent row is replaced and its child row is purged, on the real code path, in a real database. Scenario 3 is the decisive control: the *same* class, *same* two updates, differing only in whether `writeUpdate()` receives its `$seq`/`$position` defaults — proving the `(0,0)` default is the mechanism and not an incidental property of the schema. Both `ingest()` calls returned a model (no error surfaced), so the loss is silent.

**What it does NOT prove.** It does not prove how often the standalone path is actually taken in production (that needs bus/poll traffic data I did not collect), nor that no higher layer compensates by threading `seq` before reaching `ingest()` — the caller-side rate is **UNVERIFIED**. It also does not exercise `ingestBatch()` or a nested `message` ctor, whose message-mirror rows have a different key space.

**Cheapest catching test.** `tests/Ingest/StandaloneUpdatesDoNotCollideTest.php` — on the in-memory schema, call `ingest()` twice for one account with two distinct standalone updates and assert `tf_updates` holds **2** rows (or assert `count() === count(distinct payloads)`); a sibling assertion ingests one container of two members and asserts both survive.

---

## X11 — `UpdateStored` dispatched inside the mirror transaction → **DEMONSTRATED**

**Claim.** `:117` wraps ingest in `$db->transaction(...)`, `MirrorUpdateIngester.php:90` calls `gateway->emit()` inside it, dispatching `UpdateStored` to three listeners including `UpdateStoredHandler` (arbitrary host code, rethrown at `:173`); zero `afterCommit` in `src/`; a throwing host handler rolls back rows Centrifugo already published.

**Probe design.** Exercise the **real** `RoutingEventGateway::emit()` (the exact method `MirrorUpdateIngester:90` calls) with a **real** `Illuminate\Events\Dispatcher` and a **real** `DB::transaction` over throwaway `:memory:` SQLite. Listeners stand in for the three registered in `TeleframeServiceProvider` (`:995` handler, `:1001` Centrifugo, `:1009` TStore): the publish listener writes a `/tmp` file — the honest analogue of an external side effect a rollback cannot reach — and the handler listener throws. The listener *observes* `DB::transactionLevel()` and visible row count, so "inside the transaction" is measured, not assumed.

**Verbatim output:**
```
Inside a real DB::transaction(), writing mirror rows then emitting:
  gateway->emit() returned: true
  transaction committed normally
    its contents               : PUBLISHED account=7 txLevel=1 rowsVisible=1

THE ROLLBACK CASE — a host handler that throws
  transaction PROPAGATED: RuntimeException: host handler failed (arbitrary user code)
  RESULT:
    mirror_facts rows after    : 0   <-- the mirror row was ROLLED BACK
    external publish file      : EXISTS
    its contents              : PUBLISHED account=7 txLevel=1 rowsVisible=1
    listeners that ran         : ["centrifugo-listener","host-handler"]
    transaction level seen BY the listener : 1   <-- >0 means it ran INSIDE the open transaction
    rows visible to that listener          : 1
  >>> The row was rolled back. The publish was not.

CONTROL — the same emit AFTER the transaction commits:
  listener saw transactionLevel : 0  (0 = outside)
  listener saw committed rows   : 1

afterCommit occurrences anywhere in src/ : 0
```

An earlier run of this probe produced a stack trace that names the path outright:
```
#3 .../src/Teleframe/Ingest/RoutingEventGateway.php(63): Dispatcher->dispatch()
#4 /tmp/x11_probe.php(92): RoutingEventGateway->emit()
#5 vendor/.../ManagesTransactions.php(35): {closure}()
#6 vendor/.../Connection.php: DatabaseManager->transaction()
```

**What it proves.** The dispatch happens at `transactionLevel() == 1` with the mirror row still uncommitted and visible on the same connection. When a later listener throws, the transaction rolls the row back **and the earlier publish persists** — an observed divergence, not a predicted one. The control shows the same emit after commit sees level `0`, so the difference is entirely the placement. `afterCommit` is confirmed at **zero** occurrences across `src/`. Structurally, `RoutingEventGateway::emit()` dispatches synchronously via an injected `Dispatcher` with no transaction-awareness, so *any* of the three registered listeners can abort the mirror write.

**⚠️ Note, not a correction.** `UpdateStored`'s own docblock states it is *"Fired after an ingested update's root transaction commits"*. The code contradicts its own stated contract — worth recording as part of the finding.

**What it does NOT prove.** I stood in for the three real listeners rather than instantiating them; a real `UpdateStoredCentrifugoListener` may itself guard or batch, so the *specific* real-world outcome (whether a browser genuinely received the message) is **UNVERIFIED**. The SQLite/file stand-ins faithfully model "DB write vs. non-DB side effect", but they do not exercise the real Centrifugo bridge. I also did not trace whether a host that wraps the factory callable in its own `DB::afterCommit` already neutralises this.

**Cheapest catching test.** `tests/Ingest/UpdateStoredIsNotDispatchedInsideTheTransactionTest.php` — register an `UpdateStored` listener that records `DB::transactionLevel()` and one that throws; run the real mirror callable; assert the listener observes level `0` **and** that the committed row survives the throwing handler. A single `assertSame(0, $observedLevel)` would have caught the whole class of bug.

---

## The four CI tests, short list

1. **`tests/Store/EntryFetchClosureArityTest.php`** — assert the real `rowsToEntries()`' `fetch` closure has `getNumberOfRequiredParameters() === 0` (or that `TelegramTier::manifestFor()` raises no `Error`).
2. **`tests/Bus/PendingTotalReadsXpPendingSummaryTest.php`** — feed `pendingTotal()` the two literal real `XPENDING` reply shapes; assert both return the true count; assert `xautoclaim` is invoked.
3. **`tests/Ingest/StandaloneUpdatesDoNotCollideTest.php`** — two `ingest()` calls, one account, assert2 surviving `tf_updates` rows; container control asserts 2.
4. **`tests/Ingest/UpdateStoredIsNotDispatchedInsideTheTransactionTest.php`** — listener observes `transactionLevel() === 0`; a throwing listener must not roll back a committed mirror row.

**One pattern behind all four:** none of these bugs is about exotic conditions. Each is a *contract mismatch between a producer and its consumer* (closure arity, reply shape, key defaults, transaction scope) that a handful of literal-fixture assertions pins permanently. All four are cheap, hermetic, and need no network — which is exactly why 200 findings rested on adjudication instead of execution.

**Scope honesty:** four findings promoted; **no refuted**. Two required correction (`durableMediaFor` is not an S1 victim; B1's ≥2-consumer case returns 1, not 0). Everything I could not execute is marked UNVERIFIED above — chiefly live-driver reply shapes (B1), production standalone-ingest frequency (B2), and the real Centrifugo listener's behaviour (X11).
