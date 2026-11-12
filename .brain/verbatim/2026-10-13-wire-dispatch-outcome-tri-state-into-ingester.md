Wiring the dispatch-outcome tri-state to its consumer in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~20 agents. YOU OWN:
  src/Teleframe/Ingest/MirrorUpdateIngester.php
  src/Laravel/Services/MirrorIngesterFactory.php
  tests/Ingest/MirrorUpdateIngesterTest.php
  tests/Ingest/UpdatesMirrorTest.php
DO NOT touch `src/Teleframe/Ingest/RoutingEventGateway.php` (another lane owns it), NOT `UpdateIngestor.php`, NOT `src/Teleframe/Passport/**`.
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>`. NOTE: the shell tool kills a run at 120s regardless of your `timeout` value — pass a LARGER value to the TOOL for anything long. Exit 124 is a named failure, report it, do not hide it.
⚠️ AN UPSTREAM FAILURE MAY KILL YOU MID-RUN — not a reason to stop or do less; you are resumed on this same id. Write files as you go.

=== A PRIOR LANE JUST BUILT THE PRODUCER; YOU OWN THE CONSUMER ===
`RoutingEventGateway::emitOutcome()` now exists and returns `['outcome'=>…, 'routed'=>…, 'dispatched'=>…, 'listeners_ran'=>…, 'scheduled'=>…]` with six `OUTCOME_*` constants (`listeners_ran`, `scheduled_after_commit`, `no_dispatcher`, `not_routed`, `unknown`, `dispatch_failed`). **Read the actual implementation — do not code against this summary.** `emit()` is unchanged and still returns `bool`.

TWO PREMISES IN THE OLD OWED NOTE ARE NOW DISPROVEN — do not repeat either:
1. The old note said `dispatch()` returns `null` *when it defers*. **False.** `DatabaseTransactionsManager::addCallback()` falls through to `$callback()` when no transaction is pending, so the listener runs INLINE while `dispatch()` still returned `null`. Both paths are `null`.
2. The old note said the tri-state "is NOT buildable here". **False.** The discriminator is whether the transaction manager's callback queue GREW across the call. `unknown` is returned when that cannot be read — never a guess.

Also settled: the POST-COMMIT outcome is genuinely NOT observable (`DatabaseTransactionRecord::$callbacks` is protected, `executeCallbacks()` runs during commit and returns void). So `listeners_ran` describes THIS CALL only.

=== WHAT IS NOW OWED, VERBATIM FROM THAT LANE'S REPORT ===
> "`MirrorUpdateIngester`'s OWED docblock (`MirrorUpdateIngester.php:145-151`) still says the tri-state 'is NOT buildable here'. It's buildable now, but that file is not mine. **Owed: call `emitOutcome()` and add the richer keys.**"
> "No caller reads `emitOutcome()` yet; `MirrorIngesterFactory` folding it through is the natural next step."

=== YOUR TASK ===
1. Replace the now-FALSE docblock at `MirrorUpdateIngester.php:145-151` with what is actually true now, citing the producer's constants. **A docblock that says something false is a defect, not a stale note** — it is actively misleading to the next reader.
2. Call `emitOutcome()` and ADD the richer keys to the ingester's result. 🚨 **ADD only — do NOT repurpose or remove `emit_scheduled`.** `tests/Ingest/MirrorUpdateIngesterTest.php:191` asserts `assertTrue($result['emit_scheduled'])` and must still pass. Renaming it would be a breaking change to a documented result contract, not a cleanup.
3. Fold it through `MirrorIngesterFactory` if that is where the result is assembled — inspect and justify your choice.
4. State plainly in a comment and your report what `listeners_ran` does and does NOT tell you: it describes this call only; `scheduled` promises nothing about after; `unknown` means the answer is honestly unavailable, NOT that nothing ran.
5. Do not weaken or delete any existing assertion in the two test files you own. If one conflicts, read it, state its intent, preserve the intent.
6. ZERO regex — `preg_*()` banned in `src/Teleframe/**`.

=== VERIFY (required) ===
1. `php -l` every file; `grep -c "preg_"` on each src file = 0.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Ingest/MirrorUpdateIngester.php src/Laravel/Services/MirrorIngesterFactory.php --level=5 --no-progress` — clean.
3. `timeout -k 5 200 php vendor/bin/phpunit tests/Ingest/MirrorUpdateIngesterTest.php tests/Ingest/UpdatesMirrorTest.php --no-coverage` — green with counts.
4. A /tmp probe (NOT in the repo) over a REAL `Illuminate\Events\Dispatcher`: show the ingester's result carrying `emit_scheduled` AND the richer keys, in BOTH an open-transaction and a no-transaction case — proving `emit_scheduled` is unchanged and the new keys discriminate. Paste VERBATIM.
5. A NEGATIVE CONTROL: a dispatcher whose queue cannot be read must surface `unknown`, never a confident `listeners_ran`.
6. Do NOT claim a blanket green `tests/Ingest/` — ~549 tests re-run ~112 migrations each, far too slow on this contended tree. Name exactly what you ran.

=== REPORT ===
- The before/after of the docblock, and why the old text was false.
- Every hunk.
- Verbatim probe output for both transaction states.
- Confirmation `emit_scheduled` still passes at line 191.
- The residual you are not claiming to fix.
Do NOT commit. I will review and commit.

I'll start by reading the actual producer implementation and my owned files.

Now the edits. First the ingester:

Now the false docblock and the new key:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: upstream provider error canceled the run; RoutingEventGateway::emitOutcome() was completed and reported before the failure, but is not in the tree. Re-apply it, then wire the consumer.
