In /home/me/Documents/projects/teleframe, fix ONE failing test. This is a pre-existing error nobody ever baselined — it has been sitting there reported-but-unowned, which is exactly the class of friction this repo is trying to eliminate.

THE FAILURE, pasted from `vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`:

  1) MeRezaRezaei\Teleframe\Tests\Ingest\MirrorAndBackfillAvoidTheUpdateKeyspaceTest::test_two_mirror_facts_keep_their_own_rows
  Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:626
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:146
    .../ManagesTransactions.php:35
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:117
    /home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:111
  Tests: 10, Assertions: 41, Errors: 1.

WHAT TO DO: read MirrorIngesterFactory.php around line 626 and find out WHY getTable() is called on that class. Then decide correctly, do not paper over it:
- If `UnmappedEntityPeer` is a real Eloquent model that should have a table, the bug is that the class is missing its table definition — fix the model.
- If the call at line 626 is simply wrong for that class (e.g. it assumed every peer model has a table, or the branch is dead), fix the call site.

Do NOT silence the test, do NOT add an ignore, do NOT make the test pass by weakening it. The test name says these two mirror facts must keep their OWN ROWS; if the underlying behaviour is actually broken rather than the test, fix the behaviour and say so plainly — that would be a real bug, and finding one is a good outcome, not an obstacle.

THEN, and this matters: check whether the SAME `getTable()`-on-a-non-Eloquent-peer mistake appears anywhere else in that file. A hand-fixed instance proves the sweep was incomplete, never that it was thorough. Report what the sweep found either way.

PROOF, pasted: before → the error above; after → the same test file green with `Tests: 10, Assertions: 41, Errors: 0`. Also run `timeout -k 5 200 vendor/bin/phpunit tests/Ingest` is NOT required — instead run the neighbouring mirror test files that touch MirrorIngesterFactory (find them) so you know you did not break adjacent coverage. And `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel` must exit 0.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. Do not commit. `src/Laravel/**` may use preg_* (it is on the allow-list) but do not add any.

Own ONLY src/Laravel/MirrorIngesterFactory.php, the UnmappedEntityPeer model if the fix belongs there, and mirror-related test files.

Write .brain/evidence/2026-10-16-fix-mirror-unmapped-peer.md and reply with only: the root cause in one line, what you changed, the after-test line, the phpstan exit code, and what the adjacency sweep found.

I'll start by orienting myself in the repo and the failing code.

Failure reproduced (55s run). Now locating.

Root cause is already visible. Let me confirm the sweep scope — every non-`Tf*` class in that directory — and read the full file.

Sweep of the file: line 626 is the *only* `getTable()` call, inside the only `glob(Mirror/Models)` loop. Now checking who else does this pattern, and what `MirrorChildModel` (also non-Tf-prefixed, but a real model) contributes.

The sweep needs to be measured, not assumed. Let me enumerate every class in that directory by type.

Sweep measured. Now the contrast step: is there an existing convention elsewhere in the codebase for filtering a model directory?

Existing convention confirmed (`class_exists` + `is_subclass_of(..., Model::class)` at `src/Teleframe/Passport/SessionIdentityResolver.php:41`). Checking for namespace collision and for the same mistake class elsewhere.

Now checking git provenance and whether the two test files that glob the same directory have the identical bug.

Root cause established and measured. The directory holds two kinds of non-model file; the loop only guarded one kind.

**Hypothesis (one sentence):** `modelClassFor()` guards non-model files in `Mirror/Models` with `class_exists()`, which is false for *traits* but **true** for plain classes — so `UnmappedEntityPeer` (a `final class … extends RuntimeException`, deliberately parked in that namespace by the peer-resolution traits) is instantiated and `getTable()` is called on it. The class is not a model, so the call site is wrong, not the class.

The import is missing — adding it in the existing alphabetical `use` block.

Change is in. Verifying the gate — the exact test file first (a gate never observed failing is not a gate; I have the red pasted above).

Green — 10 tests, 43 assertions, 0 errors (the 2 extra assertions are the previously-erroring test's own, now running). Now the required gates: phpstan plus the adjacency sweep.

phpstan 0, all three adjacency files green. Running the remaining mirror files that touch the factory, plus the two enumerator tests that glob the same directory.

All green. Now the two sibling enumerators that glob the same directory (they carry their own copy of this guard, so they must be verified unchanged), plus the console mirror test.
