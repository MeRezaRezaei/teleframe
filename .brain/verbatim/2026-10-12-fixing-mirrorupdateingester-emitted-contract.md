Fixing a RETURN VALUE THAT NOW LIES, in /home/me/Documents/projects/teleframe on branch main. Small, precise, and it was deliberately left open.

⚠️ SHARED TREE, ~20 other agents. YOU OWN:
  src/Teleframe/Ingest/MirrorUpdateIngester.php
  tests/Ingest/MirrorUpdateIngesterTest.php
Touch nothing else — NOT UpdateStored.php, NOT RoutingEventGateway.php, NOT the Backup files (another lane owns those right now).
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.

=== THE LIE ===
`src/Teleframe/Ingest/MirrorUpdateIngester.php` around lines 89-94:
```php
$emitted = $mode === UpdateRoutingRule::MODE_ACT_ON
    ? $this->gateway->emit($accountId, $payload, $model, $mode)
    : false;
```
and it returns that as `'emitted' => $emitted` in the result array. `tests/Ingest/MirrorUpdateIngesterTest.php:191` asserts `assertTrue($result['emitted'])`.

Commit 7b7b7c31 made `UpdateStored` implement `ShouldDispatchAfterCommit`, so `RoutingEventGateway::emit()` now hands the event to the Laravel dispatcher, which REGISTERS the listeners as a transaction callback and RETURNS WITHOUT INVOKING THEM. The listeners have not run when `emit()` returns.

So `'emitted' => true` now means "the dispatch was SCHEDULED", not "the listeners RAN". The name promises the second. A caller reading it as a delivery confirmation is wrong — and this is exactly why it was flagged as an open question rather than quietly patched: the field's MEANING changed underneath a green test.

=== YOUR TASK ===
Decide and implement the honest contract. Choose deliberately and justify it in the report:

OPTION A — rename the field to say what it means, e.g. `'emit_scheduled'`, keeping the boolean. Honest, but it is a BREAKING change to a public result-array key, and an external caller reading `'emitted'` would silently get null.

OPTION B — keep the key, and document precisely what it now guarantees, so the name is understood as "the event was dispatched (and will run at commit)".

OPTION C — something better you can justify.

⚠️ THINK HARD ABOUT OPTION A before choosing it: a silent key rename breaks callers worse than an honest name. If you rename, say loudly in your report that this is a public API change and list what a host must update. If the result array is internal-only, say how you verified that rather than asserting it.

Also consider: should the value distinguish "listeners RAN" from "dispatch scheduled"? If the gateway can report that, a tri-state would be strictly more honest than a boolean that means only one of two things.

Update the test to assert the ACTUAL contract, not the old name's implication. Do NOT weaken it: if the honest contract means the assertion changes shape, change it deliberately and say why.

=== VERIFY (required) ===
1. `php -l` both files.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Ingest/MirrorUpdateIngester.php --level=5 --no-progress` — clean.
3. `timeout -k 5 180 php vendor/bin/phpunit tests/Ingest/MirrorUpdateIngesterTest.php --no-coverage` — green.
4. ⚠️ **PROVE THE MEANING CHANGED, don't assert it.** A /tmp probe (NOT in the repo) dispatching through a REAL `Illuminate\Events\Dispatcher` with a listener that RECORDS when it runs, showing the listener has NOT run at the moment `emit()` returns, and DOES run after commit. Paste VERBATIM. If the listener turns out to run synchronously, my premise is wrong — report that instead of implementing against it.
5. A NEGATIVE CONTROL on your new test: a case that must fail if the assertion is vacuous.

=== REPORT ===
- Your chosen option and the reasoning, including why you rejected the others.
- Whether the result-array key is public API, and HOW you verified that.
- Every hunk, before/after.
- The verbatim probe proving the listeners have not run when `emit()` returns.
- The updated test's assertions.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the files I own and understanding the current contract.

Now let me read the collaborating files (read-only — I don't own them) and check the commit in question.

Now the critical question: is `'emitted'` consumed anywhere outside my two files? Let me search exhaustively.

Critical finding: `MirrorIngesterFactory.php:112` calls `ingest(...)` **without assigning the result**. Let me verify that precisely — it determines whether the key is public API.

That grep leaked into an unrelated nested directory. Let me scope it properly and read the decisive call site.

The only production consumer is `mergeClueReports`. Let me see exactly which keys it reads.

The premise is verified structurally. Now the most important step — **prove** the meaning changed before implementing. Let me check the vendor setup and the existing deferral technique.

Now let me build the /tmp probe. First, check `UpdateRouter`'s constructor so the probe uses real classes.

**Premise PROVEN**, with a working negative control. Now implementing. First the source:

Now the return key, with the contract spelled out:

Now the test. Updating the three assertions to the real contract:

Now the negative control — a test that fails if the rename is reverted or half-done:

Now the required verification. Steps 1–3:

All green. Now let me prove the negative control is **not vacuous** — it must go RED if the lying key comes back:

The control fires with exactly the right message. Let me capture one more piece of evidence while the alias is still in — proving the other three tests are blind to it:

Exactly as designed: the 3 pre-existing tests pass with the lie present; only the control catches it. Now restoring:

Restored cleanly. Final re-verification after the restore:

Done. Report below.

## Chosen option: **C = Option A's honest rename + Option B's precise contract**

`'emitted' => bool` became **`'emit_scheduled' => bool`**, with the guarantee documented exactly at the key.

**Rejected B (keep the key, document it).** Documentation does not travel with an array access. `$result['emitted']` at a call site reads as "listeners ran" no matter how carefully the docblock hedges, and the docblock is only seen by someone who already went looking. The name is the contract at the point of use; the comment is the receipt. Keeping a name that reads as delivery confirmation, with a comment saying it isn't, is the failure mode of every "just document it" fix.

**Rejected A alone (bare rename, no precision).** An honest name with no stated boundary is half a fix: it kills the "listeners ran" misreading but leaves a reader free to assume "scheduled" implies a dispatcher existed and listeners later succeeded. Both are false and both are now stated.

**On the rename risk you flagged.** I did *not* assume the key was internal — I verified it, three ways:

1. `grep -rn "\['emitted'\]|\"emitted\"|'emitted'" src tests docs bin schema` → **exactly 4 hits**: the one production write site, and three reads that were **all in my own test file**.
2. The **only** production caller is `MirrorIngesterFactory.php:153`, which folds the report through `mergeClueReports()`. That method reads `inserted` plus the four `TfIngestClue::buckets()` (`CLUES/FK/UNMAPPED/VALUE`) and **structurally drops** both `emitted` and `rows`. The key was **write-only in production** — produced, never consumed.
3. `MirrorUpdateIngester` appears in **zero** hits across `docs/`, `llms.txt`, and `composer.json`.

So the rename breaks nothing shipped. **⚠️ Public API change, stated loudly:** a host that hand-constructs this undocumented `final` class and reads `['emitted']` gets `null`. That is the correct outcome, not a regression — such a host was already reading the lie, and failing loud beats silently returning a false delivery confirmation. I deliberately did **not** leave a deprecated `emitted` alias: an alias that still lies is not deprecation, it is entrenchment.

**Tri-state: not buildable here, and I did not fake one.** `RoutingEventGateway::emit()` returns a `bool` and *discards the dispatcher's own return value* (`$events->dispatch(...)` result unused; `Dispatcher::dispatch()` returns `null` when it defers). So this layer **cannot observe deferral** — the information does not reach me. A constant-`null` tri-state key would look like an answerable question and answer nothing, which is worse than one honest boolean. **Owed, and it needs `RoutingEventGateway.php`, which is outside my write-set:** surface the dispatch outcome so `listeners_ran` becomes derivable. Recorded in the docblock as owed, not silently omitted.

One extra discovery worth your attention: `RoutingEventGateway` takes a **nullable** dispatcher and `dispatchStored()` early-returns on null — so a gateway with no events bound **still returns `true`**. "Scheduled" is therefore the routing *decision*; the handoff is conditional on a dispatcher existing. That is stated in the docblock too.

## Verify

1. `php -l` both files — **no syntax errors**.
2. `phpstan --level=5` — **No errors**.
3. `phpunit tests/Ingest/MirrorUpdateIngesterTest.php` — **OK (4 tests, 23 assertions)**.
4. Probe — verbatim below.
5. Negative control — proven non-vacuous, below.

## The probe (verbatim, `/tmp/opencode/probe-emit-deferral.php`, outside the repo)

Real `Illuminate\Events\Dispatcher`, real `:memory:` SQLite, real `DatabaseTransactionsManager` wired as the dispatcher's transaction manager exactly as `DatabaseManager.php:252` does. A listener records the transaction level at the instant it is invoked.

```
emit() returned            : true
listener log at return     : []  <-- LISTENER HAS NOT RUN
transactionLevel at return : 1
VERDICT at return          : emitted=true while ZERO listeners have run  =>  the boolean means SCHEDULED, not DELIVERED

after commit()             :
listener log               : ["UpdateStored listener RAN at transactionLevel=0"]
transactionLevel           : 0
VERDICT after commit       : listener RAN only AFTER commit  =>  CONFIRMED DEFERRED

NEGATIVE CONTROL, no open transaction:
emit() returned            : true
listener log               : ["UpdateStored listener RAN at transactionLevel=0"]
VERDICT                    : ran inline => the deferral is caused by the OPEN TRANSACTION, not by a broken listener
```

Your premise is correct. The listener had **not** run at the moment `emit()` returned, and the final block is the control that rules out the alternative explanation — the listener is genuinely wired and does run; it is the **open transaction** that defers it. So this is real deferral, not a silently dead listener.

## Test assertions

- `assertSame(true, $result['emit_scheduled'])` + `assertCount(1, $this->dispatched)` — strengthened `assertTrue` → `assertSame` so a truthy `1` cannot pass while lying about the declared `bool`.
- Both negative cases → `assertSame(false, …)` with `assertCount(0, $this->dispatched)`.
- **New negative control**, `test_the_result_carries_the_honest_key_and_not_the_lying_one`: asserts `emit_scheduled` present, **`emitted` absent**, value is a real `bool`, and it still tracks a dispatch.

I verified the control is not vacuous by temporarily re-adding the alias:

```
1) …::test_the_result_carries_the_honest_key_and_not_the_lying_one
`emitted` promised the listeners ran. Commit 7b7b7c31 made that false while the name
stayed, so the key is removed rather than aliased: a surviving `emitted` would keep
promising delivery to whoever reads it.
Failed asserting that an array does not have the key 'emitted'.
Tests: 1, Assertions: 3, Failures: 1.
```

Full file with the alias present: **3 pre-existing tests passed, only the control failed** — which is precisely why it was needed; those three are blind to a half-applied rename. File then restored from backup (`grep -c "'emitted' =>"` → `0`).

## Could not fix

- **The tri-state**, blocked on `RoutingEventGateway` (not mine).
- **`.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md:42`** still documents the old shape (`'emitted' => bool`). It is a dated historical artifact and not mine to edit; leaving it rather than rewriting a past report.
- No commits made; nothing staged. Only my two files are modified; `UpdateStored.php` and `RoutingEventGateway.php` are untouched.
