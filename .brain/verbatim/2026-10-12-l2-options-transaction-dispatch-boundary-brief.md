L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **the transaction/dispatch boundary**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, the sections "LANE 6: Handler/Message/Realtime (0cda8d97)" finding M6, "LANE: Concurrency & atomicity (a6046019)" finding C11 and M15, and "LANE: Performance (0b3a5721)". The core finding: `src/Laravel/MirrorIngesterFactory.php:117` wraps `MirrorUpdateIngester::ingest()` in `$db->transaction(...)`, and at `:90` the ingest calls `gateway->emit()` → `RoutingEventGateway::emit()` → `$this->events?->dispatch(new UpdateStored(...))`. THREE listeners are registered (`src/Laravel/Providers/TeleframeServiceProvider.php:995/1001/1009`): `UpdateStoredHandler` (arbitrary host handler code — Telegram RPC, S3, HTTP), `UpdateStoredCentrifugoListener` (a blocking HTTP POST with NO curl timeout), and `UpdateStoredTstoreListener` (a `tf_store_media` upsert). So host handler code and a blocking network call run while the transaction is open. `grep afterCommit` over `src/` returns ZERO hits. On the `UpdateIngestor` path (`:445`, `:475`) dispatch happens AFTER commit — so the bus path is the exception.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB or open a network connection. READ-ONLY. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure to report.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. For each option: (1) the concrete change (file + what changes); (2) feasibility VERIFIED against `laravel/framework ^13.0` (13.31.0) — quote the vendor source for any API you propose (`DB::afterCommit`, `ShouldHandleEventsAfterCommit`, `DB::transaction` return semantics, `Event::dispatch` deferral). NEVER assume an API exists; (3) cost — files/lines touched, whether it needs a schema change, whether a coordinated deploy is required, and what breaks if it lands half-done; (4) what it makes WORSE; (5) your recommendation plus the early signal that would prove it wrong; (6) interactions with other findings.

OPTIONS YOU MUST CONSIDER AND PRICE (add others you find):
- **A. `ShouldHandleEventsAfterCommit` on the three listeners.** Cheapest. Verify: does the interface exist in 13.31.0, does it work for a MANUALLY dispatched event (not just an Eloquent-model event), and what is the behaviour when there is NO open transaction (does it dispatch immediately or drop it)? That last point matters because the `UpdateIngestor` path already dispatches outside a transaction.
- **B. Move `emit()` out of the closure** in `MirrorIngesterFactory` — capture the event in the closure, dispatch after `transaction()` returns. No framework dependency. What is lost vs A? Specifically: does anything rely on `UpdateStored` observing the row within the transaction?
- **C. An outbox table**: the transaction writes an `update_stored_outbox` row; a separate drainer dispatches. Strongest durability, but requires a migration, a drainer process, and duplicate-suppression. Price all three honestly. Is there an existing drainer/relay mechanism in this repo you could reuse rather than invent one?
- **D. Accept the current behaviour and document it.** Price what it costs: what is the actual blast radius today? Does `UpdateStoredCentrifugoListener` actually fail (it has no curl timeout — a hung Centrifugo holds the transaction open indefinitely)? Is there a per-transaction deadline?
- **E. Make the publish non-blocking** (queue it) without touching the transaction. Does that help? It does NOT fix host handler code running in-transaction — say so.

SPECIFIC QUESTIONS:
- The clue ledger was already moved OUT of the transaction (`MirrorIngesterFactory.php:174-182`, in a `finally`) but the EVENT was not. Read the commit rationale if present. Why was one moved and not the other?
- `HttpCentrifugoBridge.php:18` sets no curl timeout (phpcent only applies `CURLOPT_TIMEOUT` `if ($this->timeoutOption)`, which is never set — see `vendor/centrifugal/phpcent/src/Client.php:492-494`). Price the fix separately: what is the safe default timeout, and does adding one change behaviour for a legitimately slow Centrifugo?
- Is `UpdateStoredHandler` (host handler code) inside the transaction a SEPARATE decision from the Centrifugo publish? Argue whether they should be fixed together or can ship independently, and what the risk is if only one lands.

RETURN: an options brief, one section per option cluster, in the format above, plus a recommended sequence. Mark anything you could not verify as UNCERTAIN with the specific unverified claim.

I'll start by reading the evidence ledger sections you named.

Working tree has uncommitted changes including `TeleframeServiceProvider.php` — I'll note that and read the ledger sections.

Now the listeners and the vendor framework API verification.

The `addCallback` fallback is the crux of option A. Now I must verify the listener-resolution path — whether a **class-string** listener can ever satisfy `instanceof ShouldHandleEventsAfterCommit`.

I have everything verified. Here is the brief.

---

# OPTIONS BRIEF — the transaction/dispatch boundary

**Lane:** L2 read-only. Nothing was edited, staged, or run against a DB/network.
**Scope:** `src/Laravel/MirrorIngesterFactory.php:117` wraps `MirrorUpdateIngester::ingest()` in `$db->transaction(...)`; at `src/Teleframe/Ingest/MirrorUpdateIngester.php:90` the ingest calls `gateway->emit()` → `src/Teleframe/Ingest/RoutingEventGateway.php:63` `$this->events?->dispatch(new UpdateStored(...))`.

## 0. Verification ledger (all quoted from vendor on this checkout)

| Claim | Verdict | Evidence |
|---|---|---|
| Constraint / installed version | VERIFIED | `composer.json:41` `"laravel/framework": "^13.0"`; `vendor/composer/installed.json` → `laravel/framework v13.31.0` |
| `ShouldHandleEventsAfterCommit` exists | VERIFIED | `vendor/laravel/framework/src/Illuminate/Contracts/Events/ShouldHandleEventsAfterCommit.php` — empty marker interface |
| `ShouldDispatchAfterCommit` (event-level twin) exists | VERIFIED | `vendor/laravel/framework/src/Illuminate/Contracts/Events/ShouldDispatchAfterCommit.php`; used at `Dispatcher.php:297` |
| `afterCommit` works for a **manually dispatched** event, not just Eloquent | VERIFIED | see §1.2 — the `instanceof` runs on the container-resolved listener instance |
| **No open transaction ⇒ immediate dispatch, NOT dropped** | VERIFIED | `DatabaseTransactionsManager::addCallback()` — see §1.3 |
| Deferral only engages when a transaction manager is bound | VERIFIED | `Events/EventServiceProvider.php:20-23` → `DatabaseServiceProvider.php:79-81` binds `db.transactions`; that provider is in `Support/DefaultProviders.php:29` |
| Callbacks fire **after** PDO commit, but still **inside** `DB::transaction()` | VERIFIED | `ManagesTransactions.php` — `$this->getPdo()->commit()` precedes `$this->transactionsManager?->commit(...)` |
| Callback exceptions are **not** swallowed | VERIFIED | `DatabaseTransactionRecord::executeCallbacks()` — bare `foreach { $callback(); }` |
| Rollback **discards** after-commit callbacks (listener never runs) | VERIFIED | `DatabaseTransactionsManager::rollback()` → `removeAllTransactionsForConnection()` executes only `callbacksForRollback` |
| phpcent timeouts never set | VERIFIED | `grep setTimeoutOption\|setConnectTimeoutOption src/ tests/` → exit 1, zero hits |
| Existing mirror models use the default connection | VERIFIED | no `protected $connection` in `src/Teleframe/Mirror/Models/` — so deferral attaches to the same transaction record |
| All three listener tests bypass the dispatcher | VERIFIED | `tests/Realtime/UpdateStoredCentrifugoListenerTest.php:35`, `tests/Laravel/Realtime/UpdateStoredTstoreListenerTest.php:39`, `tests/Handler/SubscriptionsTest.php:51` all `new` the listener and call `__invoke` |

**Working-tree note you should know:** `git status --short` shows uncommitted changes including a modified `src/Laravel/Providers/TeleframeServiceProvider.php`. My line references are against the **current working tree**, which may not be what CI runs.

---

## 1. OPTION A — `ShouldHandleEventsAfterCommit` on the three listeners

### 1.1 The change
Three files, one line each of substance:

```php
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

final class UpdateStoredCentrifugoListener implements ShouldHandleEventsAfterCommit
final class UpdateStoredTstoreListener     implements ShouldHandleEventsAfterCommit
final class UpdateStoredHandler            implements ShouldHandleEventsAfterCommit
```

No change to `MirrorIngesterFactory`, `MirrorUpdateIngester`, `RoutingEventGateway`, or the provider registrations.

### 1.2 Feasibility — VERIFIED, and better than the brief assumed

The check runs on the **container-resolved listener instance**, which is why it works for a hand-dispatched event. `vendor/laravel/framework/src/Illuminate/Events/Dispatcher.php:526-545`:

```php
protected function createClassCallable($listener)
{
    ...
    $listener = $this->container->make($class);

    return $this->handlerShouldBeDispatchedAfterDatabaseTransactions($listener)
            && ! in_array($method, ['creating', 'updating', 'saving', 'deleting', 'restoring', 'forceDeleting'])
        ? $this->createCallbackForListenerRunningAfterCommits($listener, $method)
        : [$listener, $method];
}
```

and `Dispatcher.php:605-609`:

```php
protected function handlerShouldBeDispatchedAfterDatabaseTransactions($listener)
{
    return (($listener->afterCommit ?? null) ||
            $listener instanceof ShouldHandleEventsAfterCommit) &&
            $this->resolveTransactionManager();
}
```

The registrations are class-strings (`TeleframeServiceProvider.php:995/1001/1009`), and `createClassCallable` resolves them via `$this->container->make($class)` before the `instanceof` — so a class-string registration is sufficient. The `in_array($method, ['creating','updating',...])` guard is the **only** Eloquent coupling, and it excludes model hooks by method name. `RoutingEventGateway.php:63` dispatches a plain object (`$isEventObject === true` at `Dispatcher.php:281`), which takes the fully-supported path. **There is no Eloquent-model-event requirement.**

### 1.3 The no-transaction question — VERIFIED: immediate, not dropped

`vendor/laravel/framework/src/Illuminate/Database/DatabaseTransactionsManager.php`:

```php
public function addCallback($callback)
{
    if ($current = $this->callbackApplicableTransactions()->last()) {
        return $current->addCallback($callback);
    }

    $callback();          // ← no pending transaction ⇒ RUNS NOW
}

public function callbackApplicableTransactions()
{
    return $this->pendingTransactions;
}
```

`pendingTransactions` is populated only by `begin()`. Outside a transaction it is empty, so the fallback `$callback()` fires the listener synchronously inline. **The `UpdateIngestor` path (`:445`, `:475`) is completely unaffected** — it dispatches with no transaction open, the callback fires immediately, and behaviour is byte-for-byte identical.

### 1.4 Cost
- **Files/lines:** 3 files, ~4 lines each (`use` + `implements`) ≈ **12 lines**.
- **Schema change:** none.
- **Coordinated deploy:** no — each listener defers independently.
- **Existing tests:** **zero break.** All three listener suites construct the listener directly and call `__invoke`; they never go through the dispatcher. (This is also why deferral is currently untested — see §1.7.)
- **Half-done behaviour:** each listener decides for itself. If only the Centrifugo listener gets the interface, the Centrifugo publish moves out of the transaction and `UpdateStoredHandler` stays in it. That is a *coherent but incomplete* state — it removes the hang and the publish-then-rollback window, and leaves the host-handler-rollback hazard untouched. It does not corrupt anything.

### 1.5 What it makes WORSE

1. **It moves the failure, it does not remove it.** Today a throwing handler causes a rollback (rows lost, nothing published). Under A the commit succeeds, *then* the deferred listener runs inside `Connection::commit()` (`ManagesTransactions.php` — `$this->getPdo()->commit()` precedes `$this->transactionsManager?->commit(...)`), and `executeCallbacks()` does not catch. The exception still escapes `$db->transaction()` → `finally` → `IngestConsumer.php:479` → `strike()` → **entry not acked, redelivered**. The rows are now committed *and* the entry replays. Any host handler with a non-idempotent side effect (a Telegram send, an S3 PUT, a webhook POST) runs again. **This is a new duplicate-side-effect window that does not exist today**, because today the rollback means the replay starts from a clean slate.
2. **It leaves the emit itself in the transaction.** `classify()` + `$hydrate()` + `dispatch()` stay in `MirrorIngesterFactory.php:117`. In practice these are cheap and in-memory — `RoutingEventGateway::emit()` receives a pre-decided `$decidedMode` from `MirrorUpdateIngester.php:87`, so it skips the router lookup entirely, and `$hydrate()` is `(new $modelClass)->forceFill($payload)` with no query. So this is *acceptable*, not free.
3. **It silently changes rollback semantics.** On rollback the listener now never runs at all. That is correct, but a host handler that was compensating for a rollback would stop compensating.
4. **No test can catch any of this** without new coverage (see §1.7).

### 1.6 Recommendation and the signal that would prove it wrong
**Ship it, but not first** — F (the phpcent timeout) is cheaper and bounds the worst failure. A is the right *first structural* fix because it is 12 lines, breaks 0 tests, and is verified against real vendor source.

**Early signal that would prove it wrong:** a single `UpdateStored` whose host handler throws would previously leave `tf_messages` empty; after A the row is present *and* the bus entry is redelivered. Instrument `IngestConsumer::strike()` (`src/Teleframe/Bus/IngestConsumer.php:517`) — if strike counts rise on updates whose rows are present in the mirror, A has converted a lost-write bug into a duplicate-side-effect bug and must be paired with the swallow-and-dead-letter mitigation in §5 step 3.

### 1.7 A's real gap: there is no test at all
Because all three suites bypass the dispatcher, `ShouldHandleEventsAfterCommit` would ship **completely unexercised** — no test would fail if the mechanism were inert. A needs one new test that dispatches `UpdateStored` through a real `Illuminate\Events\Dispatcher` inside a real transaction and asserts the listener ran after commit. That is the single highest-value test in this whole brief.

---

## 2. OPTION B — move `emit()` out of the closure

### 2.1 The change
`MirrorUpdateIngester::ingest()` currently *performs* the emit at `:86-92`. Under B it must instead **return the emit as a callable**, and `MirrorIngesterFactory` invokes it after `$db->transaction()` returns. Three files:

- `src/Teleframe/Ingest/MirrorUpdateIngester.php` — `ingest()` returns `emitted` as a deferred action instead of a bool.
- `src/Laravel/MirrorIngesterFactory.php:117-183` — capture the action; run it after the transaction, inside the existing `try` so the `finally` clue-ledger write still runs.
- `src/Teleframe/Ingest/RoutingEventGateway.php` — unchanged.

### 2.2 Feasibility — VERIFIED, and there is an in-repo precedent
No framework dependency at all. `src/Teleframe/Ingest/UpdateIngestor.php:443-446` is *exactly* this shape:

```php
$root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));
if ($root !== null) {
    $this->events?->dispatch(new UpdateStored($root, $accountId));
}
```

and `:471-476` does the same for `ingestBatch`. B makes the bus path agree with the live path — which is precisely the argument `MirrorIngesterFactory.php:80-96` used when it moved the clue ledger out.

### 2.3 What is lost vs A
- **`emitted` stops being a meaningful return.** `MirrorUpdateIngester.php:89-91` currently returns `true` when the dispatch happened. Under B the method cannot know. `tests/Ingest/MirrorUpdateIngesterTest.php:191` asserts `assertTrue($result['emitted'], ...)` — **that test must be rewritten**, and the value becomes either always-false or moves to a separate return channel.
- **B changes a public contract; A does not.** `MirrorUpdateIngester::ingest()` is a public method with a documented nine-key return array.
- **B leaves no framework-level rollback semantics.** If a future caller re-enters a transaction, the emit is unconditionally outside. A composes with any nesting.

### 2.4 Cost
- **Files/lines:** 3 files, ~25-40 lines including the docblocks this file's house style demands.
- **Schema change:** none. **Coordinated deploy:** none.
- **Tests:** at least 1 rewrite (`MirrorUpdateIngesterTest`), plus a new one proving the dispatch lands post-commit.
- **Half-done:** low risk — the emit either happens outside or the wiring is visibly wrong in the diff.

### 2.5 What it makes WORSE
Same redelivery hazard as A (§1.5.1) — arguably worse, because B *extends* that shape from the minority path to the majority path. And B leaves `RoutingEventGateway::emit()`'s `bool` return genuinely broken, which is an API lie a future caller will rely on.

### 2.6 Recommendation and falsifier
**B is the honest fix and I would land it before or instead of A** — it needs no framework behaviour to be true, it matches an existing in-repo precedent, and it fixes the hazard the code already documents about itself at `MirrorIngesterFactory.php:464-470` ("the `UpdateStored` emit, the router lookup or the model's hydration can all raise after `write()` returned").

**Early signal that would prove it wrong:** if `ingestBatch`-style ordering matters — i.e. a host handler that depends on seeing update N's row when update N+1 is dispatched — B serialises dispatches that A would batch into one commit callback. Nothing in this repo does that today, but a host could.

---

## 3. OPTION C — outbox table

### 3.1 The change
New migration for `update_stored_outbox`; `MirrorIngesterFactory` inserts a row in the existing transaction instead of dispatching; a drainer process reads and dispatches.

### 3.2 Feasibility
Framework-independent. But the durability story has a hole that matters here: the `UpdateStored` payload carries an **Eloquent model**, not a scalar id (`UpdateStored.php` — `public readonly Model $model`). An outbox row therefore cannot serialise the event as-is; it must store `(account_id, model_class, model_key)` and **re-hydrate on drain**. The model must still exist when the drainer runs — and the transaction that just committed may have been the thing that created it. This is survivable (drain after commit) but it is a real design cost, not a detail.

### 3.3 Cost — priced honestly
- **Migration:** yes, new file under `src/Laravel/Migrations/`, plus it must survive the `@generated` / regeneration-idempotence gate in `AGENTS.md`. Schema change, coordinated deploy (migrate before the code that writes to it).
- **Drainer process:** a new command under `src/Laravel/Console/` plus a supervisor wiring change. That is a new always-or-periodically-running process to operate, monitor, and restart.
- **Duplicate suppression:** mandatory. The drainer must be idempotent, which means a claim/lease column and a second round of state-machine reasoning.
- **Failure surface grows:** a new stream of "row written but never drained" bugs, and a new place where an operator must look when an update mysteriously never reached a handler.

### 3.4 Is there an existing drainer to reuse? — NO
I checked. `grep -rn "outbox\|Outbox" src/ tests/` returns only Telegram read-outbox *columns* (`outbox_accent_color`, `read_outbox_max_id`, `messages.getOutboxReadDate`) — nothing related. The repo does have two reusable **primitives**, though:
- `src/Teleframe/Bus/StreamSchema.php` — a durable Redis stream + consumer-group codec with a canonical entry shape. `tg:stream:updates` is contractually frozen per `AGENTS.md`, but a **new** stream name following the same codec is available.
- `IngestConsumer`'s strike counter + dead-letter + `teleframe:ingest` replay command (`StreamSchema::STRIKES_KEY`, `DL`, `:359-418`) — a working retry-cap-and-dead-letter pattern.

So C could be built as "write a second Redis stream entry inside the transaction, reuse the existing drainer shape" — that removes the migration and the second process, at the cost of **not being transactional with Postgres** (the Redis write is outside the DB transaction), which is the entire point of an outbox. That is a different, weaker design and I do not recommend pretending it is the same option.

### 3.5 What it makes WORSE
Everything in A and B is solved, and in exchange the package grows a migration, a process, a lease state machine, and a new class of silent-failure modes. For a package whose own `AGENTS.md` treats migrations as a curated, regenerated artifact, this is the highest-risk option by a wide margin.

### 3.6 Recommendation
**Reject.** Not because it is wrong, but because A+B deliver the entire operational benefit for ~40 lines and no new process, no migration, no deploy ordering, and no lease state machine. Revisit only if a host needs **cross-process delivery guarantees** (drainer on a different host from the ingest) — nothing in this repo needs that today.

---

## 4. OPTION D — accept and document

### 4.1 Actual blast radius today, measured against the code

The finding as written ("host handler code and a blocking network call run while the transaction is open") is **correct but the listener breakdown in the brief needs one correction**: of the three listeners, **only `UpdateStoredHandler` can throw into the transaction.**

- `UpdateStoredCentrifugoListener.php:55` — `catch (Throwable $e)` around its own publish. Cannot throw.
- `UpdateStoredTstoreListener.php:51` — `catch (Throwable $e)`. Cannot throw.
- `UpdateStoredHandler.php:30` → `UpdateDispatcher::dispatch()` → `UpdateDispatcher.php:173` **rethrows**. Can and does throw.

Consequence: the ledger's specific scenario — "A's Centrifugo POST … A's handler THROWS ⇒ ROLLBACK; B unblocks … every browser was already told message 55 exists" — **cannot happen in the current registration order**, because `UpdateStoredHandler` is registered *first* (`TeleframeServiceProvider.php:995`), before Centrifugo (`:1001`) and Tstore (`:1009`). `Dispatcher::listen()` appends, so invocation order is registration order. A handler throw **prevents** the Centrifugo publish on that attempt.

What *can* still publish-then-roll-back is a failure at **COMMIT itself** — which the file's own docblock names at `:87-91` ("a disk error on the transaction's own COMMIT"). Rare, but real, and it produces exactly the phantom-message symptom.

### 4.2 The dominant risk is the hang, not the throw
`HttpCentrifugoBridge.php:18` does `new Client($url, $apikey, $secret)` and never calls `setTimeoutOption`/`setConnectTimeoutOption`. Verified: `grep -rn "setTimeoutOption\|setConnectTimeoutOption" src/ tests/` → **exit 1, zero hits**. And `vendor/centrifugal/phpcent/src/Client.php:489-494`:

```php
if ($this->connectTimeoutOption) {
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $this->connectTimeoutOption);
}
if ($this->timeoutOption) {
    curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutOption);
}
```

`$this->timeoutOption` is `null`, so **no `CURLOPT_TIMEOUT` is ever set**. curl waits on the OS default. The listener's `catch (Throwable)` does not help — **a hang is not a throw.** The transaction stays open, holding row locks on the default connection, and the bus consumer stalls.

**Is there a per-transaction deadline? NO.** `grep -rn "lock_timeout\|statement_timeout\|ATTR_TIMEOUT\|innodb_lock_wait" src/` → **zero hits**. Nothing in this package bounds it.

### 4.3 The consequence nobody has priced
`src/Teleframe/Bus/IngestConsumer.php:479` catches `\Throwable` and calls `strike()`. **A hang is not a `Throwable`** — so a hung Centrifugo publish is not even a strike. It is a **silent stall of the entire ingest consumer**: the transaction never closes, the Redis entry is never acked, no log line is written, no dead-letter is produced. One unreachable Centrifugo instance stops the mirror for every account that consumer serves.

That is worse than what the ledger records, and it is the strongest argument in this brief.

### 4.4 Cost of accepting
Zero engineering cost. The cost is an operator reading `AGENTS.md` and finding no warning, then running a mirror that can silently stop. Documenting it in `MirrorIngesterFactory`'s docblock is honest but changes no runtime behaviour.

### 4.5 What it makes WORSE
Nothing technically; it just leaves an unpriced stall in a shipped ingest path.

### 4.6 Recommendation
**Reject as a terminal position, accept only as the interim state between now and step 1.** D is what you get for free today; it should not be where this ends.

---

## 5. OPTION E — queue the publish (and the handler)

### 5.1 The change
Make `UpdateStoredCentrifugoListener` (or the listeners) implement `ShouldQueue`, or wrap them in a `Dispatchable` job.

### 5.2 Feasibility
`ShouldQueue` exists and is already exercised in this repo — `src/Laravel/Notify/QueuedNotifyJob.php:53` with `public int $tries`, `$timeout = 60`, `$backoff = 10`. So the pattern and its retry contract are established here.

### 5.3 Does it help? — Partially, and **it does not fix the host-handler problem, as you said**
Queueing takes the Centrifugo POST off the transaction and gives it the framework's `after_commit` queue semantics for free — so E is a legitimate cheap substitute for A **for that one listener**.

It does **nothing** for `UpdateStoredHandler`, which is arbitrary host code running in-transaction. And it introduces a new dependency: the host must have a queue worker running, or events queue and are never delivered. `QueuedNotifyJob` proves the host pattern exists, but `UpdateStoredCentrifugoListener` is registered unconditionally when `teleframe.realtime.url` is set — a host with a realtime URL and no worker would go from "publishes synchronously" to "silently queues forever".

### 5.4 Cost
3-8 lines per listener. **Coordinated deploy: effectively yes** — it changes the host's runtime topology requirement, not just its code.

### 5.5 Recommendation
**Do not choose E over A.** A is 12 lines, has no new runtime dependency, and covers all three listeners including the host-handler one. Choose E only for a host that has already declared it will run workers and wants the listeners off the request/consumer entirely.

---

## 6. OPTION F — the phpcent timeout (priced separately, as asked)

### 6.1 The change
`src/Teleframe/Realtime/HttpCentrifugoBridge.php:16-19`:

```php
public function __construct(string $url, string $apikey = '', string $secret = '')
{
    $this->client = new Client($url, $apikey, $secret);
    $this->client->setConnectTimeoutOption(2);   // proposed
    $this->client->setTimeoutOption(5);          // proposed
}
```

Both setters verified present at `vendor/centrifugal/phpcent/src/Client.php:107` and `:117`.

### 6.2 Safe defaults — and why these numbers
The listener already declares its own contract at `:19-21`: *"Failures never throw into the ingest transaction: realtime is a projection, the mirror is the source of truth."* The missing timeout contradicts that contract — a hang is the one failure mode the `catch (Throwable)` was written to absorb and cannot.

- **`connectTimeout = 2s`** — a connect to a configured, reachable Centrifugo is a TCP handshake plus TLS. 2s is generous and still bounded.
- **`timeout = 5s`** — a publish is one HTTP POST of a small JSON payload. `QueuedNotifyJob.php:74` sets `$timeout = 60` for *a full Telegram RPC round-trip*; 5s for a single local POST is conservative but not unreasonable.

**Better than hardcoding:** read both from config (`teleframe.realtime.*`) with these as defaults, matching the file's neighbours. `HttpCentrifugoBridge` currently takes three bare constructor args, so this adds a fourth and fifth — check every construction site.

### 6.3 Does adding a timeout change behaviour for a legitimately slow Centrifugo?
**Yes — that is the trade, and it is the right trade, but state it.** A Centrifugo under genuine load that takes >5s to accept a publish will now get a `CURLE_OPERATION_TIMEOUTED`, which `UpdateStoredCentrifugoListener.php:55` catches, logs at `error`, and **drops**. So the symptom changes from *"the whole mirror stalls forever"* to *"realtime updates are dropped and logged while the mirror keeps working"*.

That is the correct direction: the docblock already says realtime is a disposable projection and the mirror is the truth. But it converts an availability problem into a **silent-data-loss** problem for the browser feed — which interacts with finding **M17** (a failed first publish cancels the second, no retry) and **M18** (two payload shapes on one channel). Under a tight timeout, M17's blast radius grows: transient slowness now drops the per-chat publish too.

### 6.4 What it makes WORSE
- It can **turn a currently-working slow Centrifugo into dropped updates**. Make the values configurable, not hardcoded.
- It **does not touch the transaction boundary at all** — it bounds the hang but leaves the publish inside the transaction. After F, a5s publish still holds row locks for 5s.

### 6.5 Recommendation and falsifier
**Ship this first.** It is ~2 lines, breaks0 tests (all listener tests inject a fake `CentrifugoBridge`), has no schema change, no deploy ordering, and it converts an unbounded silent stall into a bounded logged failure.

**Early signal that would prove 5s is wrong:** `teleframe.realtime: publish failed` log lines with `CURLE_OPERATION_TIMEDOUT` at a rate that tracks Centrifugo p99 rather than tracking Centrifugo outages. That is the signature of "timeout too tight", and the fix is config, not code.

---

## 7. The three specific questions

### 7.1 Why was the clue ledger moved out but not the event?

**They were different bugs with different rationales, and only one of them was recognised.**

The clue ledger was moved in "fix round 1/5 finding B2". The rationale is written out at `MirrorIngesterFactory.php:80-103` and it is a *durability* argument, not a *coupling* argument:

> "any fault that raises out of `write()` … rolls the transaction back, and the clue that would have EXPLAINED the rollback is destroyed by the same event. The ledger is only useful for writes that did not fully happen."

That is: **the ledger's value is destroyed by exactly the rollback it sits inside.** Its correct home is provably outside.

`UpdateStored` has no such argument. Its value does not depend on surviving the rollback — it is a notification that the row landed. And it was never examined as a boundary problem at all; the file's own docblock at `:464-470` treats the in-transaction emit as an *accepted hazard that corrupts the clue report's meaning*, not as a defect:

> "The accumulator is filled INSIDE the transaction, so a report carrying `inserted > 0` beside a clue is exactly what a rollback after a successful write looks like: the `UpdateStored` emit, the router lookup or the model's hydration can all raise after `write()` returned"

So the ledger move was a **rollback-durability fix**; the event is a **transaction-coupling fix**. Different findings, different rounds, and the second one is simply still open. That is corroborated by the finding itself: `UpdateStored.php`'s docblock claims *"Fired after an ingested update's root transaction commits"*, and the bus path violates its own contract while `UpdateIngestor` honours it.

There is one contributing design decision. `UpdateStored.php` says:

> "Plain DTO by design (Phase 0): no framework traits, dispatchable through any `Illuminate\Contracts\Events\Dispatcher`"

That "no framework traits" rule is **why `ShouldDispatchAfterCommit` was never added** — the event-level deferral (`Dispatcher.php:296-305`) would have required exactly such a trait. Note this rule is now the only thing standing between the repo and the *cheapest possible* version of this fix:

```php
final class UpdateStored implements \Illuminate\Contracts\Events\ShouldDispatchAfterCommit
```

which defers **all three listeners at once**, from **one file**, with **one interface**, and with **no per-listener drift risk**. I verified the mechanism at `Dispatcher.php:296-305`:

```php
if ($isEventObject &&
    $parsedPayload[0] instanceof ShouldDispatchAfterCommit &&
    ! is_null($transactions = $this->resolveTransactionManager())) {
    $transactions->addCallback(
        fn () => $this->invokeListeners($parsedEvent, $parsedPayload, $halt)
    );
    return null;
}
```

**I am flagging this as Option A′ and recommending you price it.** It is strictly smaller than A. Its cost is that it breaks the stated "plain DTO, no framework traits" design rule, which exists so plain-PHP hosts can dispatch the event without Illuminate present. `RoutingEventGateway` already takes a nullable `Dispatcher`, so that host exists. This is a design call, not a feasibility one — and per the doctrine the price of taking it is writing it into `docs/decisions.md`.

### 7.2 The safe default timeout, and slow-Centrifugo behaviour
See §6. **Connect2s / total 5s, both configurable, defaulting to those.** Behaviour for a legitimately slow Centrifugo does change: it becomes a caught, logged, dropped publish rather than an unbounded stall. That is the correct direction given the listener's own docblock, but it makes M17 (no retry, first failure cancels second) more reachable. Fix M17 or accept a wider drop window.

### 7.3 Is `UpdateStoredHandler` a separate decision from the Centrifugo publish?

**Yes, and they can ship independently — but fixing only one leaves a state that reads as fixed and is not.**

They are genuinely separate:
- Centrifugo and Tstore **both catch `Throwable`** and cannot throw into the transaction. Their only in-transaction harm is **duration** (the Centrifugo hang) and **the phantom-publish-if-commit-fails** case.
- `UpdateStoredHandler` is the **only** listener that can throw, and the only one carrying arbitrary host behaviour.

So the risk of fixing only the Centrifugo side (option F alone) is: the publish is bounded at 5s, but a host handler that does Telegram RPC / S3 / HTTP still runs inside the transaction and can still roll the whole mirror back. The operator sees "realtime is healthy now" and concludes the finding is closed. It is not.

The risk of fixing only the handler side (A on `UpdateStoredHandler` alone) is: rollbacks are gone, but a hung Centrifugo still stalls the consumer forever, silently, with no log.

**Recommendation: fix them in the same change set, ordered F → A/A′ → B.** They are one finding, not two, precisely because `MirrorIngesterFactory.php:80-96` already established the rule this repo follows — *the bus path must agree with the live path*. `UpdateIngestor` dispatches after commit; the bus path does not. Landing either half alone leaves the two paths disagreeing.

---

## 8. Recommended sequence

1. **F — phpcent timeouts** (`HttpCentrifugoBridge.php:16-19`, ~4 lines, config-backed). Bounds the silent stall, which is the worst failure mode in the finding. 0 tests break.
2. **A′ — `ShouldDispatchAfterCommit` on `UpdateStored`** (1 file, 1 interface, ~2 lines) — *or* A on the three listeners if the "no framework traits" rule on `UpdateStored` is load-bearing. One file beats three; choose on that rule, and record the choice in `docs/decisions.md`. **Add the missing test** that dispatches through a real `Illuminate\Events\Dispatcher` inside a real transaction — today nothing in `tests/` exercises deferral at all.
3. **B — move `emit()` out of the closure** (`MirrorUpdateIngester`, `MirrorIngesterFactory`, matching `UpdateIngestor.php:443-446`). Fixes the `emitted` return lie and the documented `:464-470` hazard. Rewrite `MirrorUpdateIngesterTest.php:191`.
4. **Mitigate the post-commit redelivery hazard** — after2 or 3, a listener throw escapes *after* the rows are committed, so `IngestConsumer` strikes and replays an already-committed update. Swallow-and-dead-letter the post-commit emit instead of propagating; the seam already exists (`UpdateDispatcher.php:167` `$this->deadLetter`).
5. **C — outbox:** reject unless a host needs cross-process delivery.
6. **E — queueing:** reject; A′ supersedes it for every host without a worker.

**Do not do:** D as a terminal position.

---

## 9. UNCERTAIN — specific unverified claims

1. **`DatabaseTransactionsManager` is a process-wide singleton shared across connections.** `addCallback()` uses `callbackApplicableTransactions()->last()` — the last pending transaction on **any** connection, not the one the event belongs to. With a single connection (verified: no mirror model overrides `$connection`) this is correct. **I did not verify** multi-connection hosts, where a callback could attach to the wrong transaction record.
2. **Whether `TelegramGapDetected` / `TelegramUpdateReceived` / the `ConcernsDispatchEvent` trait path shares this boundary.** `src/Laravel/Events/` has its own dispatch surface (`ConcernsDispatchEvent.php:49`) I did not read. **UNCERTAIN** whether any other event is dispatched inside a transaction.
3. **`UpdateStoredTstoreListener`'s in-transaction upsert and the row-lock claim in C11.** I read `__invoke` and `indexMessage` (`:42-70`) but not `upsertMedia` / `EloquentStoreIndex` past `:70`, so I did not independently confirm the "takes the row lock the others then hold across the HTTP call" claim. It is not load-bearing for any recommendation above.
4. **`UpdateIngestor.php:475` `ingestBatch`** dispatches in a `foreach` after `DB::transaction` — I read it but did not trace whether callers treat those dispatches as inside any outer transaction.
5. **The uncommitted `src/Laravel/Providers/TeleframeServiceProvider.php` modification** — I read the current working-tree version. Whether the listener registration order at `:995/1001/1009` is the same on `HEAD` I did not check, and §4.1's conclusion about publish-vs-handler ordering depends on it.
6. **Safe timeout values (2s/5s)** are engineering judgement, not derived from any Centrifugo documentation I fetched. I did not research Centrifugo's published latency characteristics.
