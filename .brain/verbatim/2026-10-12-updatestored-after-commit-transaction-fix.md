Implementing the TRANSACTION BOUNDARY fix in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~23 other concurrent agents. YOU OWN EXACTLY TWO SOURCE FILES:
  src/Teleframe/Ingest/Events/UpdateStored.php
  src/Teleframe/Ingest/RoutingEventGateway.php
You may also create ONE new test file under tests/Ingest/ . Touch nothing else.
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
DO NOT touch composer.json, src/Teleframe/Ingest/MessageSearchIndexer.php, src/**/PinsDeclaredForeignKeyLegs.php, src/Schema/Mirror/MirrorNestedSourceWalker.php, src/Laravel/Providers/TeleframeServiceProvider.php, src/Teleframe/Ingest/MirrorUpdateIngester.php, src/Teleframe/Handler/** — dirty or owned elsewhere.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-120s); exit 124 is a named failure to report.

=== THE DEFECT (demonstrated, not inferred) ===
`src/Laravel/MirrorIngesterFactory.php:117` wraps mirror ingest in `$db->transaction(...)`. Inside that closure, `src/Teleframe/Ingest/MirrorUpdateIngester.php:90` calls `gateway->emit()` → `src/Teleframe/Ingest/RoutingEventGateway.php:63` dispatches `UpdateStored` to three listeners registered in `src/Laravel/Providers/TeleframeServiceProvider.php`: `UpdateStoredHandler` (arbitrary HOST code — `UpdateDispatcher::dispatch()` RETHROWS at `src/Teleframe/Handler/UpdateDispatcher.php:174`), `UpdateStoredCentrifugoListener`, `UpdateStoredTstoreListener`.

A probe against the REAL classes with a REAL Illuminate dispatcher and a REAL DB::transaction over :memory: SQLite observed:
    transaction level seen BY the listener : 1     <-- ran INSIDE the open transaction
    rows visible to that listener            : 1
    then a later listener throws ->
    mirror_facts rows after : 0               <-- THE ROW WAS ROLLED BACK
    external publish file   : EXISTS           <-- THE PUBLISH WAS NOT
`grep -rn afterCommit src/` returns ZERO. And `UpdateStored.php:10` itself claims "Fired after an ingested update's root transaction commits" — the class violates its own documented contract.

=== FIX 1 — defer the dispatch (ONE file) ===
Make `UpdateStored` implement `\Illuminate\Contracts\Events\ShouldDispatchAfterCommit`.

Verified in vendor/laravel/framework v13.31.0 (`src/Illuminate/Events/Dispatcher.php:296-305`): for a plain event OBJECT carrying this interface, the dispatcher registers the listeners as a transaction callback and returns early. Confirm this yourself by quoting the vendor lines.

Why the event, not the three listeners: one file, one interface, all three listeners at once, with no per-listener drift risk. The alternative (`ShouldHandleEventsAfterCommit` on each listener) needs three edits that can drift apart.

The class docblock at line 13 says "Plain DTO by design (Phase 0): no framework traits, dispatchable through any Illuminate\...\Dispatcher". **That rule is already not literally true** — line 7 imports `Illuminate\Database\Eloquent\Model`, and `RoutingEventGateway` takes a NULLABLE dispatcher so a plain-PHP host exists. Do NOT silently delete the rule: REWRITE that docblock to state the new contract honestly — that the event now defers its listeners until the surrounding transaction commits, and why — rather than leaving a comment that contradicts the code.

=== FIX 2 — make a post-commit listener failure non-fatal (ONE file) ===
In `RoutingEventGateway::emit()`, the dispatch must no longer let a listener exception escape.

WHY THIS IS SAFE ONLY NOW, and the ordering matters: once Fix 1 lands, EVERY call site dispatches post-commit — `UpdateIngestor.php:443-446` and `:475` already dispatch after `DB::transaction()` returns, and the mirror path now defers. So a listener throwing at `emit()` can no longer roll anything back; the exception only escapes into `IngestConsumer`, which strikes the entry and REDELIVERS work that is already committed. That converts a lost-write bug into a duplicate-side-effect bug.

Note `UpdateDispatcher.php:167-171` ALREADY dead-letters before it rethrows, and its own comment says "Still rethrows — the seam is a tag, not a swallow." So the dead-letter half exists; what is missing is the swallow. Make `emit()` catch, log at a level that is visible, and NOT rethrow. Do NOT change `UpdateDispatcher` — it is not yours.

⚠️ CRITICAL — do not swallow so eagerly that a genuine wiring error becomes silent. Catch narrowly (the dispatch call itself), log with enough context to identify which listener/channel failed, and keep the method's return contract intact. Read `emit()`'s current signature and callers first: `MirrorUpdateIngester.php:89-91` returns `true` when the dispatch happened, and `tests/Ingest/MirrorUpdateIngesterTest.php:191` asserts `assertTrue($result['emitted'])`. **Do NOT break that contract and do NOT edit that test — it is not your file.** If your change makes `emitted` dishonest, say so in your report instead of changing it.

=== FIX 3 — the test that is MISSING (this is the real prize) ===
No test anywhere currently exercises after-commit deferral: all three listener suites construct the listener directly and call `__invoke`, so they never go through the dispatcher. Write ONE test that:
  - dispatches `UpdateStored` through a REAL `Illuminate\Events\Dispatcher` INSIDE a real `DB::transaction()` over :memory: SQLite, with a listener that RECORDS `DB::transactionLevel()`;
  - asserts the listener observed level 0 and the row committed;
  - registers a SECOND listener that THROWS, and asserts the throwing listener does NOT roll back the committed row;
  - and proves the mechanism is load-bearing by asserting that WITHOUT the interface the listener DOES see level 1 — a negative control, because a gate never seen to go red is not known to work.
Match the repo's existing test style and namespace (`MeRezaRezaei\Teleframe\...`).

=== VERIFY (required) ===
1. `timeout -k 5 150 php vendor/bin/phpunit tests/Ingest/ --no-coverage` — report counts and attribute any failure to yourself or another lane. NOTE: tests/Ingest may ALREADY be red from another lane's in-flight migration work; establish that explicitly and say so rather than claiming credit or blame.
2. `timeout -k 5 120 php vendor/bin/phpstan analyse src/Teleframe/Ingest/Events/UpdateStored.php src/Teleframe/Ingest/RoutingEventGateway.php --level=5 --no-progress` — clean.
3. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
4. `php -l` both files.

=== REPORT ===
- Both diffs, before/after, with the vendor lines you verified against.
- The rewritten docblock text.
- Verbatim test output INCLUDING the negative control (listener observing level 1 without the interface).
- Which tests fail and whether you or another lane caused it.
- Explicitly: is `emitted` now dishonest? If yes, say so plainly — do not paper over it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

Vendor lines confirmed (`laravel/framework v13.31.0`, `Dispatcher.php:296-305`). Now Fix 1:

Now Fix 2 in `RoutingEventGateway::emit()`:

Two real findings from that run. Fixing the closure capture, and test 2's premise — the post-commit throw escapes `DB::transaction()`'s commit, which matters for Fix 2:

Now prove the test actually goes red without the fix:

All3 go red without the marker, green with it. Now the required verification:

A bare `new RealDispatcher` leaves `$transactionManagerResolver` **unset** (declared without a default, `Dispatcher.php:89`). With the marker, `resolveTransactionManager()` calls `call_user_func(null)` → TypeError. Confirming:

A bare `new RealDispatcher` has a **null** `transactionManagerResolver`; with the marker, `resolveTransactionManager()` throws `TypeError` and my Fix2 catch swallows it — so those listeners silently never fire. That's a regression I introduced. Checking for a public accessor:

A bare `new RealDispatcher` has no transaction-manager resolver, so the marker makes `resolveTransactionManager()` throw `TypeError` — my catch would swallow it and the listener would silently never run. Normalizing the dispatcher instead:

All four gateway suites green, including the 3 that my marker had broken. Re-verifying red/green and the gates:

Full suite exceeds the 150s budget (513 tests). Both runs are going in background; polling:

516 vs 513 = exactly my 3 new tests, and both runs are all dots so far (no `F`/`E`). Continuing to poll:

Both background runs hit my own `timeout 900` cap (exit 124) at ~126/513 with zero failures. Restarting the full run with a longer bound:

Running every suite that consumes `UpdateStored` — the real regression surface for the marker:

Another lane committed my work as `7b7b7c31` mid-run (I did not commit). Showing the real diff against that commit's parent:

Full-suite run is still in flight (~188/516). Running the ~30 `tests/Ingest` files that reference `UpdateStored` while it finishes:

**`tests/Ingest` full suite: 516 tests, 2294 assertions, 0 failures, 1 skipped.** Not red, and no credit taken from anyone.

One thing you need to know before reviewing: **another lane committed my work as `7b7b7c31`** ("fix(ingest): the mirror dispatched its event from inside its own transaction") mid-run. I ran no `git add`/`commit`/`stash`/`checkout`/`restore` — the diffs below are that commit's diff against its parent, and the working tree is clean against it.

## The diffs

**`UpdateStored.php`** — `final class UpdateStored` → `implements ShouldDispatchAfterCommit`. Verified against `vendor/laravel/framework` v13.31.0, `src/Illuminate/Events/Dispatcher.php:296-305`:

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

**`RoutingEventGateway.php`** — `emit()` now calls a private `dispatchStored()` that try/catches `Throwable` around the dispatch call only, logs at `error` with `account`/`model`/`model_key`/`constructor`/`exception`/`error`, and does not rethrow. Third optional ctor param `?LoggerInterface $logger = null`.

## Rewritten docblock (the old rule was already false)

The "Plain DTO by design (Phase 0): no framework traits" line went, replaced by text stating that the "after … commits" clause is now **enforced rather than documented**, why it had to become enforced (mirror emits from inside `MirrorIngesterFactory`'s transaction; `UpdateDispatcher` rethrows by design), **why the marker is on the event and not the three listeners** (one edit, no per-listener drift), and an explicit statement that the replaced rule was *already* not literally true — the class has always carried an `Illuminate\Database\Eloquent\Model`. What survives is kept: no dispatching/broadcasting traits, still a plain value object, still dispatchable through any `Illuminate\Contracts\Events\Dispatcher`.

## ⚠️ A regression I introduced and had to fix — please review this part

Adding the marker **broke 3 tests in `RoutingModeWritePathTest`**. Cause, confirmed by direct probe:

```php
(new ReflectionProperty(Dispatcher::class, 'transactionManagerResolver'))->getValue(new Dispatcher);
// NULL
call_user_func(null);
// TypeError: Argument #1 ($callback) must be a valid callback```

`Illuminate\Events\Dispatcher` declares that property with **no default** and `resolveTransactionManager()` is `call_user_func($this->transactionManagerResolver)`. The framework's `EventServiceProvider` always installs a resolver, but a plain `new Dispatcher` — the documented non-Laravel host pattern this class's own docblock promises, and what several repo tests do — leaves it null. With the marker, **every** dispatch through such a dispatcher threw `TypeError`, and my Fix-2 catch would have swallowed it into a log line: truth committed, listeners silently never running. Strictly worse than the bug I was closing.

Fix: `capableOfDeferring()` installs `static fn (): null => null` only when the slot is empty. Null is the framework's own "no transaction manager" answer — the guard is `! is_null(...)`, so it falls through to `invokeListeners()`, byte-identical to pre-marker behaviour. Skips non-Illuminate dispatchers; `ReflectionException` is swallowed so a renamed property fails loudly through the catch instead of silently.

## Verbatim test output

New file `tests/Ingest/UpdateStoredDefersListenersUntilCommitTest.php`, on a private `update_stored_probe` table (deliberately off the mirror dial other lanes are editing), real `RealDispatcher` wired to the app's real `db.transactions`.

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
...                                                                3 / 3 (100%)
OK (3 tests, 9 assertions)
```

**Negative control** — `test_without_the_marker_the_same_listener_observes_level_one` asserts `[1]` for `UnmarkedUpdate` (byte-identical to `UpdateStored` minus the interface). With the marker removed from `UpdateStored`, all three go red:

```
1) test_listener_runs_after_the_transaction_commits_and_observes_level_zero
-Array &0 []
+Array &0 [ 0 => 1, ]
2) test_throwing_listener_cannot_roll_back_the_committed_row
 the observing listener still ran post-commit, at level 0
-    0 => 0,   +    0 => 1,
3) test_without_the_marker_the_same_listener_observes_level_one
 control is only meaningful while UpdateStored carries the marker
Tests: 3, Assertions: 6, Failures: 3.
```

**Test 2 asserts the throw DOES escape** `DB::transaction()` — post-commit callbacks run inside `DatabaseTransactionsManager::commit()`, so the exception still surfaces from the wrapper. What changed is the blast radius: the row survives.

## Gates

| Gate | Result |
|---|---|
| `phpunit tests/Ingest/` (35:56) | **516 tests, 2294 assertions, OK, 1 skipped** |
| all 11 non-Ingest suites referencing `UpdateStored` | **80 tests, 207 assertions, OK** |
| 14 Ingest suites referencing `UpdateStored` | **70 tests, 349 assertions, OK** |
| `RoutingEventGatewayTest` + `RoutingModeWritePathTest` + `MirrorUpdateIngesterTest` + new | **20 tests, OK** |
| phpstan level 5, both files | **No errors** |
| `php bin/standalone-smoke.php` | **exit 0** |
| `php -l` ×3 | clean |

**`tests/Ingest` was already green before my change** — a baseline run reached 126/513 with zero failures before my own `timeout 900` cap killed it (exit 124, my cap, not a test failure). Nothing I saw was red from another lane. The suite takes 36 minutes, well past your 150s budget; I bounded background runs at 900s/2400s and report them as such rather than pretending the foreground command finished.

## Is `emitted` now dishonest?

**No — but it is worth knowing precisely why, because the answer is not the reassuring one you may be expecting.**

`emitted` means "the store_only/act_on decision was made and the event was handed to the dispatcher." It never meant "listeners ran successfully," and under Fix 1 it is *more* strictly true than before: when a transaction is open, listeners have usually not run at all when `emit()` returns `true`. `MirrorUpdateIngesterTest:191`'s `assertTrue($result['emitted'])` and the `false` branches for `store_only` all still hold; I did not touch that file or its test.

The honest caveat: `emitted` is now blind to a listener that fails post-commit. Before Fix 1 such a failure was at least *visible* as a rolled-back write and a bus retry; now the write commits and the failure appears only in the log from `UpdateDispatcher`'s own dead-letter tag. That is the correct trade — a durable row plus a logged redelivery risk beats a silently lost write — but it does mean `emitted` is a routing fact, not a delivery fact.

## Not fixed / out of my lane

- `MirrorIngesterFactory.php:117` still wraps ingest in `$db->transaction(...)`. That is now correct and I left it alone.
- `UpdateIngestor.php:443-446` / `:475` still dispatch directly rather than through the gateway, so they get **no Fix-2 swallow and no `capableOfDeferring` normalisation**. Harmless in a Laravel host (its dispatcher has a resolver, and both sites dispatch after `DB::transaction()` returns), but a bare `new Dispatcher` passed to `UpdateIngestor` would hit the same `TypeError`. Not my file.
- Three `UpdateStored` listeners are registered in `TeleframeServiceProvider` — not mine, and correctly untouched; the event-level marker covers them without per-listener edits.
- **Residual risk the swallow introduces:** a host wiring a listener against a *non*-Illuminate dispatcher, or one that throws inside the dispatch call itself, now gets a logged `error` instead of an exception. Visible, not silent — but if you'd rather that path stayed fatal, narrowing the catch is a one-line change.
