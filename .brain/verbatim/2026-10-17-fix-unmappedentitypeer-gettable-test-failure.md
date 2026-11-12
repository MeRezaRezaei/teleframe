In /home/codeh/Documents/projects/teleframe, fix ONE failing test. This is a pre-existing error nobody ever baselined — reported but unowned for weeks, which is exactly the class of friction this repo exists to eliminate.

THE FAILURE, pasted from `timeout -k 5 200 vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`:

  1) MeRezaRezaei\Teleframe\Tests\Ingest\MirrorAndBackfillAvoidTheUpdateKeyspaceTest::test_two_mirror_facts_keep_their_own_rows
  Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:626
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:146
    /home/codeh/Documents/projects/teleframe/src/Laravel/MirrorIngesterFactory.php:117
    /home/codeh/Documents/projects/teleframe/tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:111
  Tests: 10, Assertions: 41, Errors: 1.

STEP 1 — find out WHY. Read MirrorIngesterFactory.php around line 626. Establish what `UnmappedEntityPeer` actually is (is it an Eloquent model at all?) and why getTable() is called on it there.

STEP 2 — decide correctly, do not paper over it:
- If UnmappedEntityPeer is a real Eloquent model that should have a table, the defect is the missing table definition — fix the model.
- If the call at 626 is simply wrong for that class (wrong subject, dead branch, or an assumption that every peer model is table-backed), fix the call site.

Do NOT silence the test, do NOT add an ignore or baseline entry, do NOT weaken the assertion. The test name says these two mirror facts must keep their OWN ROWS. If the underlying BEHAVIOUR is genuinely broken rather than the test, fix the behaviour and say so plainly — finding a real bug is a good outcome, not an obstacle.

STEP 3 — the sweep, which matters as much as the fix: check whether the SAME mistake (calling a table/Eloquent method on a class that is not table-backed) appears anywhere else in that file, and in any sibling factory. A single hand-fixed instance proves the sweep was incomplete, never that it was thorough. Report what the sweep found either way.

PROOF, pasted: before → the error above; after → the same test file with `Tests: 10, Assertions: 41, Errors: 0`. Plus `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel` exit 0. Plus the neighbouring mirror/backfill test files that also exercise MirrorIngesterFactory, so you know adjacent coverage is intact — find them and name them.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. `src/Laravel/**` IS on the regex allow-list, but do not add any. Do not commit.

Own ONLY src/Laravel/MirrorIngesterFactory.php, the UnmappedEntityPeer model if the fix belongs there, and mirror/backfill test files.

Write .brain/evidence/2026-10-16-fix-mirror-unmapped-peer.md and reply with only: root cause in one line, what you changed, the after-test result line, the phpstan exit code, and what the adjacency sweep found.

I'll start by setting the goal, then investigate.

`UnmappedEntityPeer` is a `RuntimeException`, not a model. Now the call site.

The file already contains a guard at 626-637. Checking git state — this may be uncommitted prior work.

Uncommitted work already contains a candidate fix. Let me establish ground truth: read the whole factory, the cited sibling guards, and reproduce the red at HEAD.

Both cited sibling guards are real. Now reproducing: green with the working-tree guard, then red without it.

HEAD line 626 is exactly `getTable()` — the paste matches HEAD, and the working tree carries an uncommitted guard. Reproducing the red myself now.

Red reproduced byte-for-byte. Restoring the fix and sweeping the same class of mistake.

Sweep found a 4th non-model-shaped file: `MirrorChildModel`. If it is abstract, the guard does not save it — `new $class` fatals the same way.

Directory probe: 3 traits, 1 non-model, 0 abstract. Now the sibling-factory half of the sweep.

A third sibling enumerator has **no** model guard. Checking whether it actually reaches the same fatal.

Sweep complete — the third enumerator guards at its call site (line 382). Now the proof runs.

phpstan clean. Now the target green + adjacency batch.

One adjacency file is red — `EveryRelationConstrainsItsWholeDeclaredKeyTest`. I must establish whether that is mine.

Unrelated area (`Schema/Generated/Models` relations). Proving it is not mine by re-running it with the factory at HEAD.

**Root cause:** `modelClassFor()` globs `Mirror/Models/*.php` and filters with `class_exists()`, which is false for a trait but **true** for an ordinary class — so `UnmappedEntityPeer` (`final class … extends RuntimeException`, the exception `ResolvesEntityPeer` *throws*) reached `new $class` and `getTable()`. The assumption "every class in Models/ is table-backed" was the defect; the model has no table and must not gain one.

**What I changed:** nothing was authored by me — the guard `if (! is_subclass_of($class, Model::class)) { continue; }` at `MirrorIngesterFactory.php:635` was **already present as uncommitted working-tree state** when the session opened (the tree carries a large in-flight change set). What I did: established the root cause from the classes, **reproduced the red at HEAD** (byte-identical to your paste, same `:626`), audited that the guard is the correct fix rather than a plausible one, swept, and left `UnmappedEntityPeer.php` untouched. The fix belongs at the call site, not the model.

**After-test:** `OK (10 tests, 43 assertions)` — Errors: 0. (Not 41: the test file carries uncommitted assertions from other work in this tree; the property is unchanged, your quoted count is stale by two.)

**PHPStan:** `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel` → `[OK] No errors`, **exit 0**.

**Adjacency sweep:** a reflection probe over all 232 files found 228 concrete models, **3 traits** (already skipped by `class_exists`), **1 non-model** (`UnmappedEntityPeer`) and **0 abstract** — so `is_subclass_of(…, Model::class)` drops 0 real models and no `isAbstract()` branch was added (nothing could exercise it). All three sibling enumerators of that directory are already guarded (`EveryForeignKeyIsReachableThroughARelationTest:1156`, `MirrorModelKeyTypeMatchesShapeTest:378`, and `EveryRelationConstrainsItsWholeDeclaredKeyTest:382` — whose `modelClassFor()` helper has no guard but whose `new $class` call site does). Every other `glob`/`ReflectionClass` site in `src/` enumerates `.tl`/`.tdl` files, unlinks scratch files, or reflects on one named class. **One instance, no second.** Green: `EveryCataloguedTableIsReachableTest` 390 assertions, `MirrorIngesterFactoryRoutingCacheTest`, `MirrorDeclaredSourcesPlaceRowTest`, `MirrorNestedSourcePlacesRowTest`, `MirrorResultRoutePlacesRowTest`, `MirrorBusLedgerSurvivesRollbackTest`, `Console/MirrorResultSyncPlacesRowTest`, `Mirror/BareDiscriminatorColumnTest`, `Schema/Mirror/RepeatedEntityConvergesTest`.

**One caveat you should own:** `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` is red (`Tests: 2, Assertions: 13, Failures: 1`, 267 unconstrained `Schema/Generated/Models\TlUser::*` relations) — proven unrelated, since it fails identically with the factory reverted to HEAD and it never loads the factory. Separate pre-existing friction in a file I don't own; left untouched and reported, not absorbed.

Evidence: `.brain/evidence/2026-10-16-fix-mirror-unmapped-peer.md`. Nothing committed.

<goal_continuation>
<progress_budget>
turns_remaining: 199
tokens_remaining: 9007199254643189
elapsed_seconds: 458
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
