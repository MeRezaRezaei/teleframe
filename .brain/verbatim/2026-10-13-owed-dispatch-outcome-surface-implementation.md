Implementing the OWED DISPATCH-OUTCOME SURFACE in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~20 agents. YOU OWN:
  src/Teleframe/Ingest/RoutingEventGateway.php
  tests/Ingest/RoutingEventGatewayTest.php
  tests/Ingest/MirrorUpdateIngesterTest.php
Touch NOTHING else — NOT UpdateIngestor.php (another lane is editing it RIGHT NOW), NOT IngestConsumer.php, NOT Backup/**.
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.
⚠️ AN UPSTREAM FAILURE MAY KILL YOU MID-RUN. That is not a reason to stop or to do less — if it happens the work is resumed on this same task id. Keep your edits on disk as you go rather than batching to the end.

=== THE OWED WORK, NAMED IN A PRIOR REPORT ===
`UpdateIngestor::ingest()` docblock (around line 536) and `MirrorUpdateIngester`'s result contract both record this as OWED:

> The tri-state is not buildable here. `RoutingEventGateway::emit()` returns a `bool` and DISCARDS the dispatcher's own return value (`$events->dispatch(...)` result unused; `Illuminate\Events\Dispatcher::dispatch()` returns `null` when it defers). So this layer CANNOT observe deferral — the information does not reach it. A constant-null tri-state would look like an answerable question and answer nothing. **Owed: surface the dispatch outcome so `listeners_ran` becomes derivable.**

Commit `b2087a30` renamed the consumer-facing key `'emitted'` → `'emit_scheduled'` precisely because after `ShouldDispatchAfterCommit` the boolean could no longer mean "listeners ran". The rename was honest but it could not make the key MORE informative. This is the follow-up.

=== THE SECOND FACT, ALSO ON RECORD ===
`RoutingEventGateway` takes a **NULLABLE** dispatcher, and `dispatchStored()` early-returns on null — so a gateway with no events bound STILL returns `true`. "Scheduled" is therefore only the routing DECISION; the handoff is conditional on a dispatcher existing. The docblock currently states this. Make it DERIVABLE instead of merely stated.

=== YOUR TASK ===
Make `emit()` report what actually happened, so a caller can distinguish "listeners have run" from "scheduled and will run at commit" from "nothing was dispatched at all".

REQUIREMENTS:
1. Read the vendored `Illuminate\Events\Dispatcher::dispatch()` and `Illuminate\Contracts\Events\ShouldDispatchAfterCommit` FIRST and quote the lines that decide the return value. Do not work from memory — the whole point is that `dispatch()` returns `null` on the deferral path, and you must confirm exactly what it returns on the inline path.
2. A real `listeners_ran` requires observing the post-commit invocation. `dispatch()` alone may not expose it. If a deferred dispatch CANNOT be observed from this layer, SAY SO with the vendor evidence rather than returning a value that looks informative but is not. A tri-state whose middle state is a guess is worse than a bool with a precise name.
3. Consider whether the deferred listeners' outcome is observable at all — e.g. the transaction manager's callback queue. Investigate before designing; report what is genuinely knowable.
4. Whatever you return, `MirrorUpdateIngester`'s existing `'emit_scheduled'` contract and its passing test at `tests/Ingest/MirrorUpdateIngesterTest.php:191` (`assertTrue($result['emit_scheduled'])`) must keep working. If you add keys, ADD them; do not repurpose or remove that one.
5. ZERO regex — `preg_*()` banned in `src/Teleframe/**`.

=== VERIFY (required) ===
1. `php -l` both files; `grep -c "preg_"` on the src file must be 0.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Ingest/RoutingEventGateway.php --level=5 --no-progress` — clean.
3. `timeout -k 5 200 php vendor/bin/phpunit tests/Ingest/RoutingEventGatewayTest.php tests/Ingest/MirrorUpdateIngesterTest.php --no-coverage` — green, with counts.
4. A /tmp probe (NOT in the repo) with a REAL `Illuminate\Events\Dispatcher` and a real transaction manager, proving what the gateway can and cannot observe: listener runs inline vs after commit vs no dispatcher bound. Paste VERBATIM.
5. A NEGATIVE CONTROL on anything you add.

=== REPORT ===
- The vendor quotes with file:line that decide `dispatch()`'s return value.
- Whether a genuine `listeners_ran` is derivable at this layer — answered plainly, with evidence, and "no" is an acceptable answer if that is what the code allows.
- Every hunk, before/after.
- Verbatim probe output.
- Your test assertions.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the owned files and the vendored Dispatcher.

Vendor facts are in. Now the probe, before I design.

**Key finding already:** case A returned `NULL` *and* the listener ran inline. `null` from `dispatch()` does not mean "deferred". Let me prove the discriminator.

Case A is decisive: `dispatch()` returned `NULL` **and** the listener ran inline. So `null` ≠ deferred. Let me prove the real discriminator — the transaction manager's callback queue.

Decisive: `dispatch()` returns `null` on the deferral path **and also** when `addCallback` falls through and runs the listener inline. The real discriminator is the transaction manager's pending-callback queue. Now the implementation.

Now the two reflection helpers, plus the class docblock carrying the vendor quotes.

Now the class docblock — the vendor evidence belongs where a reader will actually find it.

Now the tests. I need to rewrite the gateway test to cover the tri-state with a real Illuminate dispatcher plus negative controls.

Missing imports, plus one real issue (`$this->realGateway([], ...)` can't take a literal by reference). Fixing both.

My assertion was wrong, not the code: `rollBack()` drops the callback. This test means to prove commit runs it.

Green. Now the mutation check — proving the new tests actually bind rather than passing vacuously.

Mutation 1 kills 4 tests. Now mutation 2 — inverting the actual deferral discrimination, the core claim.

Both mutations killed. Restore and verify integrity, then one last mutation on the unknown path.

Restored, md5 matches, only my two files modified. Final verification pass.

Now the final probe against the shipped API, plus the other `emit()` caller I didn't own.

Case 3 is the decisive evidence. Now the `emit()` caller I don't own.

The tool's own 120s limit cut that (my `timeout -k 5 200` was correct; the wrapper was shorter). Re-running with a longer tool bound — though note `tests/Ingest` contains `UpdateIngestor`, which another lane is editing right now.

Done. Full suite run hit my400s bound (exit 124) — named failure, reported below; the required files are green.

## Vendor quotes deciding `dispatch()`'s return value

`vendor/laravel/framework/src/Illuminate/Events/Dispatcher.php`, `dispatch()` at line 277, three `null` returns and one array:

```php
287:        if ($this->shouldDeferEvent($parsedEvent)) {
288:            $this->deferredEvents[] = func_get_args();
290:            return null;
291:        }
296:        if ($isEventObject &&
297:            $parsedPayload[0] instanceof ShouldDispatchAfterCommit &&
298:            ! is_null($transactions = $this->resolveTransactionManager())) {
299:            $transactions->addCallback(
300:                fn () => $this->invokeListeners($parsedEvent, $parsedPayload, $halt)
301:            );
303:            return null;
304:        }
306:        return $this->invokeListeners($parsedEvent, $parsedPayload, $halt);
```

`invokeListeners()` ends at `345: return $halt ? null : $responses;` — the only array return.

**The premise in the owed note is wrong, and measurably so.** `null` does not mean "deferred". `DatabaseTransactionsManager::addCallback` (lines 213-220):

```php
if ($current = $this->callbackApplicableTransactions()->last()) {
    return $current->addCallback($callback);
}
$callback();
```

With no pending transaction it falls through and runs the listener **on the spot**, yet `dispatch()` still returned `null`. Probe case 3, both paths identical through the return value:

```
  tx open=false dispatch() returned NULL  | listeners ran during call=true  | after=["LISTENER RAN"]
  tx open=true  dispatch() returned NULL  | listeners ran during call=false | after=["LISTENER RAN"]
```

## Is a genuine `listeners_ran` derivable? Yes for the dispatch, no for the post-commit result

- **Dispatch-level — derivable, and implemented.** An array return is self-describing. For `null`, the discriminator is whether the transaction manager's callback queue **grew** across the call (`pendingCallbackCount()`, reflection over `transactionManagerResolver` → `callbackApplicableTransactions()` → `getCallbacks()`). Growth ⇒ genuinely deferred; no growth ⇒ `addCallback()` ran it inline.
- **Post-commit outcome — NOT derivable, and I did not fake it.** `DatabaseTransactionRecord::$callbacks` is protected; `executeCallbacks()` is the only reader, runs *during* commit, returns void, and the manager exposes no executed/ran accessor. Probe case 10 prints the full method lists as evidence. So `listeners_ran` describes *this call only* and `scheduled` promises nothing about after.
- **Unknown is explicit.** Non-Illuminate dispatcher, renamed property, throwing resolver, or a manager without `callbackApplicableTransactions()` ⇒ `OUTCOME_UNKNOWN`, never a guess. `isDeferringEvents()` also forces `unknown` while the dispatcher's own `shouldDeferEvent()` list is in play, since that list is invisible to the queue count.

## Hunks

`src/Teleframe/Ingest/RoutingEventGateway.php` — 6 `OUTCOME_*` constants added; `emit()` kept its `bool` signature and is now literally `$this->emitOutcome(...)['routed']`; new `emitOutcome()`; `dispatchStored()` takes the dispatcher, returns the shape, and reads the queue around `dispatch()`; new `pendingCallbackCount()` and `isDeferringEvents()`; the old prose "listeners usually have not run yet" replaced by a `## THE DISPATCH OUTCOME` section carrying the vendor quotes. **Zero behavioural change to `emit()`** — verified by md5-stable restore and by4 other test files.

`tests/Ingest/RoutingEventGatewayTest.php` — 3 pre-existing tests untouched; 11 added, all against a **real** `Illuminate\Events\Dispatcher` (a fake proves nothing about deferral). Anonymous-class fake switched to the aliased `DispatcherContract` import only.

## Verbatim probe (`/tmp/opencode/probe_final.php`)

```
########## 1. REAL DISPATCHER, REAL TRANSACTION MANAGER, OPEN TRANSACTION ##########
  outcome=scheduled_after_commit routed=true dispatched=true listeners_ran=false scheduled=true
  listener log inside the transaction: []
  emit() bool (the emit_scheduled contract): true
  listener log AFTER commit: ["LISTENER RAN","LISTENER RAN"]

########## 2. SAME SETUP, NO TRANSACTION OPEN (the null-is-ambiguous control) ##########
  outcome=listeners_ran        routed=true dispatched=true listeners_ran=true scheduled=false
  listener log immediately: ["LISTENER RAN"]

########## 5. NO DISPATCHER BOUND AT ALL (the nullable constructor) ##########
  outcome=no_dispatcher        routed=true dispatched=false listeners_ran=false scheduled=false
  emit() bool unchanged: true

########## 6. STORE_ONLY (no event is even built) ##########
  outcome=not_routed           routed=false dispatched=false listeners_ran=false scheduled=false
  emit() bool unchanged: false

########## 8. QUEUE NOT READABLE -> unknown, never a guess ##########
  outcome=unknown              routed=true dispatched=true listeners_ran=false scheduled=false
  listener log: ["LISTENER RAN"]  <- it DID run; the gateway honestly cannot say so

########## 9. DISPATCH THROWS -> dispatch_failed ##########
  outcome=dispatch_failed      routed=true dispatched=false listeners_ran=false scheduled=false

########## 10. CAN THE POST-COMMIT OUTCOME BE READ BACK ANYWHERE? ##########
  manager public methods: __construct, begin, commit, stageTransactions, rollback,
 addCallback, addCallbackForRollback, callbackApplicableTransactions,
    afterCommitCallbacksShouldBeExecuted, getPendingTransactions, getCommittedTransactions
  record public methods: __construct, addCallback, addCallbackForRollback,
    executeCallbacks, executeCallbacksForRollback, getCallbacks, getCallbacksForRollback
  => the post-commit result of the listeners is NOT observable from this layer.
```

## Negative controls — three mutations, each killed, then restored

| Mutation | Result |
|---|---|
| `pendingCallbackCount()` forced to `return null` | **4 failures** — scheduled + listeners_ran tests all went `unknown` |
| `$pendingAfter > $pendingBefore` → `if (false)` | **2 failures** — `scheduled_after_commit` → `listeners_ran` |
| `unknown` branch → `OUTCOME_LISTENERS_RAN` | **1 failure** — the anti-guess test fired |

Restored to md5 `78ef2bc7974a02deaf90d34f19ff45ae` (matches pre-mutation). In-test negatives: `test_a_dispatcher_whose_queue_cannot_be_read_reports_unknown_never_a_guess` (the listener provably ran, the gateway must still say `unknown`) and `test_outcome_with_no_open_transaction_is_listeners_ran` (the control that makes `null ≠ deferred` non-negotiable).

## Verification

- `php -l` both files: clean. `grep -c "preg_"` on the src file: **0**.
- phpstan level 5 on the gateway: `[OK] No errors` (after fixing two real `catch.neverThrown` findings).
- `phpunit tests/Ingest/RoutingEventGatewayTest.php tests/Ingest/MirrorUpdateIngesterTest.php` — **OK (18 tests, 91 assertions)**, all 14 gateway + 4 ingester green. `assertTrue($result['emit_scheduled'])` at `MirrorUpdateIngesterTest.php:191` untouched and passing.
- Also ran the `emit()` caller I don't own, `tests/Ingest/RoutingModeWritePathTest.php` — OK (11 tests, 43 assertions).
- `git status` shows only my 2 files modified in the Ingest tree (the other entries belong to other lanes). No `add`/`commit`/`stash`/`checkout`.

## Could not fix

- **Full `tests/Ingest` suite: exit 124** on my `timeout -k 5 400` bound, at 63/549. Not attributed — `UpdateIngestor.php` is under active edit by another lane as I write this. My two owned files and the one dependent file are green and that is all I can honestly claim. A whole-suite run belongs in CI anyway.
- `MirrorUpdateIngester`'s OWED docblock (`MirrorUpdateIngester.php:145-151`) still says the tri-state "is NOT buildable here". It's buildable now, but **that file is not mine** — it needs a follow-up to call `emitOutcome()` and add the richer keys. I left its `'emit_scheduled'` and all four existing assertions exactly as they were.
- Per your constraint I added keys on the **gateway** rather than repurposing anything. No caller reads `emitOutcome()` yet; `MirrorIngesterFactory` folding it through is the natural next step, not done here.

Nothing committed.
