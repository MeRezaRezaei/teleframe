You are a CHILD AGENT at level L1. You OWN exactly ONE goal (G4): prove, behaviourally, that the Eloquent relation graph is actually traversable on a real engine. You may nest subagents (L2/L3). Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Acceptance predicate for G4
Three tests that run against a REAL MySQL server, proving traversal works end-to-end, exiting 0.

## Why behavioural proof and not another static count
The project has measured the graph every way except the way that matters. `EveryForeignKeyIsReachableThroughARelationTest` reports 165/476 FKs reachable and 310 deliberately open; `MirrorRelationPlan` produces 422 relations across 265 models. Those are counts. **None of them proves that following a relation returns the right row.** The known failure mode is silent: a declared relation that is broken returns `null`, which is indistinguishable from a row that does not exist — so a broken graph produces empty pages and logs nothing. That is the exact defect class this goal must be able to catch.

## Measured state you are building on
```
audit --engine=mysql  comparisons=50 COPYING-GAP=0 STORAGE-TRANSLATION=41 DELIBERATE=9 UNEXPLAINED=0
tests/MySql         OK (75 tests, 2202 assertions)
tests/Pg            OK (16 tests, 175 assertions)
tests/Schema/Mirror OK (212 tests, 2821 assertions)
```
MySQL access: `TELEFRAME_MYSQL=1`, and use a PER-LANE unique database via `TELEFRAME_MYSQL_DATABASE=…` — a shared default name lets concurrent lanes destroy each other's database, and that collision already happened in this session. CI equivalent: `.github/workflows/db-tracks.yml` job `mysql-tests`.

## Your job
1. Read how the MySQL track works first: `tests/MySql/MySqlTestCase.php` (note `mysqlTableNames()`, which reads `information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()`), and an existing family test such as `tests/MySql/TfBotFamilyFkOnMysqlTest.php`. Reuse the harness rather than inventing one.
2. Write **three** tests that each PROVE traversal, not shape. Suggested, but choose what the evidence supports:
   - **hasOne / belongsTo round-trip.** Insert a real parent + real child, traverse the declared relation, and assert the returned object is the row you inserted — by identity of a column value you chose, not by row count.
   - **hasMany collection correctness.** Insert several children under one parent; assert the relation returns exactly those children, and that a sibling parent under the SAME account does not leak into the collection. (A leak here is the failure that produces cross-tenant data, so make the assertion sharp.)
   - **the relation a static gate says is open.** Pick a relation the reachability gate deliberately does NOT cover, and either prove it traverses or record precisely why it cannot. If it is a known-uncovered case, do not pretend it is covered.
3. **Prove each test can fail — this is the point of the goal.** For each test, break the relation in a scratch copy under `/tmp` (for example make the FK point at the wrong column, or change the relation's key so it cannot match) and show the test FAILS. Report both halves verbatim. **A traversal test that has never been seen red is not evidence.**
4. Run the new tests against real MySQL and report the verbatim output.
5. If you find a relation that is genuinely broken, **report it — do not silently fix it**, and do not weaken an assertion to make it pass. A discovered real defect is a better outcome than a green test that proves nothing.

## Hard constraints
- New test files only, plus a shard-list entry for each (`ci/phpunit-shards.json`) so the partition gate still covers every collected test exactly once. Verify with `php bin/verify-shard-partition.php` → 0.
- A concurrent swarm shares this worktree (`composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`) — do not touch or stage those.
- Never weaken, skip, or delete an assertion to get green. Never weaken a tenant-leg assertion: every relation must constrain every declared FK leg including `account_id`.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. Background long runs to `/tmp/*.log` and poll. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. What each of the three tests proves, and the specific silent failure it would catch.
2. **Both halves of each negative control, verbatim.**
3. The verbatim real-MySQL run output.
4. Any relation you found genuinely broken, with `file:line` and the evidence — reported, not papered over.
5. `verify-shard-partition.php` exit code.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself, then read the harness.

Warm-up done (2:00, dial installed). Now writing the test.

Three real signals. Let me read the actual executed columns rather than the migration text.

Three fixture bugs of mine, one real schema fact. Fixing:

Three of mine, one real schema fact. The `first()`-then-`pluck()` on one relation shares the builder (limit 1 leaks) — fixing properly.

Heredoc collided with the shell. Using the edit tool instead.

Green. Now the negative controls — break each relation in a `/tmp` copy and show the same test goes red.

I'll add a `/tmp` bootstrap that shadows only the two model namespaces with the broken copies, prepended ahead of the worktree loader.

Now the three breaks, one at a time.

**Case A** — break `userId()`'s key so it cannot match:

Case A red, precisely on test 1, others green. **Case B** — drop the sibling/tenant isolation on `commands()`:

Restore A's break so B is isolated, then run:

A loud TypeError, not the silent leak I must demonstrate. Fixing the control to isolate the real defect:

Case B red with the cross-tenant decoy leaking in — exactly the failure class. **Case C** — break the open-keyed relation:

Test 3 red. Restoring B's break so case C's record is isolated:

All three controls isolated and red. Now the shard gate and the decision record.

Now the final green run, plus confirmation I touched nothing shared.

Only my two new files. Final green run:

Now confirming the rest of the MySQL track still passes alongside my file (shared-database safety), and updating the registry row.

Full MySQL track green alongside my file: **79 tests, 2230 assertions**. Closing the registry row.

G4 is complete and committed to disk (uncommitted in git — orchestrator stages).

## 1. What each test proves, and the silent failure it catches

All three live in `tests/MySql/RelationGraphTraversesOnMysqlTest.php` and run on real MySQL 8.4.11.

| Test | Relation | Silent failure it is the only gate for |
|---|---|---|
| `test_a_declared_hasOne_and_its_belongsTo_return_the_row_that_was_written` | `TfBotInfo::userId()` ⇄ `TfBotInfoUserId::botInfo()` | A `hasOne` on a column the row lacks, or a key that can't match → returns `null`, indistinguishable from "no row". Asserted by the `user_id` **value**, not row count. |
| `test_a_declared_hasMany_returns_exactly_its_own_children_and_no_other_parents` | `TfBotInfo::commands()` | The collection gaining a **sibling parent's** or **another tenant's** rows — cross-tenant data that renders with wrong rows and throws nothing. Asserted as the exact SET of `command` values. |
| `test_a_relation_the_static_gate_leaves_open_still_traverses_and_stays_in_its_tenant` | `TfTodoLists::todoListsTitle()` ⇄ `TfTodoListsTitle::todoLists()` | The same cross-tenant read, on a key the static gates are **structurally unable** to comment on (the gate's `MODEL_DIRECTORIES` omits `src/Schema/Generated/Models/`, where both sides are declared). Decided by reading a row back. |

A fourth test (`test_no_account_context_is_filtering_the_decoys_away`) pins the harness precondition: `AccountScope` is a no-op with no `AccountContext`, so the decoys aren't filtered by a scope before a relation could return them — the cross-tenant assertions are attributable to the **relation**.

Decoys are planted deliberately: a **same-tenant sibling parent** (2 rows) and a **same-bot-id other-tenant decoy** (1 row) in test 2; a **same-`todo_list_id` other-tenant decoy** in test 3.

## 2. Negative controls — both halves verbatim

Method: `/tmp/g4-neg/` copies of the two model namespaces + a prepend-autoloader bootstrap, so the **unmodified** test file runs against a **broken relation** (breaking the test would prove nothing).

**A — hasOne keyed on an unmatchable column** (`hasOne(..., 'user_id', 'account_id')`):
```
F... 4 / 4 (100%)
1) ...test_a_declared_hasOne_and_its_belongsTo_return_the_row_that_was_written
TfBotInfo::userId() returned no row. The row exists (proved above), so the relation is broken — which is indistinguishable from "no row" for every caller in src/.
Failed asserting that null is not null.
.../RelationGraphTraversesOnMysqlTest.php:210
FAILURES! Tests: 4, Assertions: 24, Failures: 1.
```

**B — hasMany with the tenant leg dropped** (`new HasMany(..., 'id', 'id')`, bypassing leg pinning):
```
.F..                                                                4 / 4 (100%)
1) ...test_a_declared_hasMany_returns_exactly_its_own_children_and_no_other_parents
--- Expected
+++ Actual
 Array &0 [
     0 => 'about',
-    1 => 'help',
-    2 => 'start',
+    1 => 'decoy-tenant-b',
+    2 => 'help',
+    3 => 'start',
 ]
.../RelationGraphTraversesOnMysqlTest.php:312
FAILURES! Tests: 4, Assertions: 22, Failures: 1.
```
The cross-tenant row `decoy-tenant-b` leaked in with no error. A count or not-null assertion would have passed.

**C — the open-keyed relation with the tenant leg dropped** (`new HasMany(..., 'todo_list_id', 'todo_list_id')`):
```
..F.                                                                4 / 4 (100%)
1) ...test_a_relation_the_static_gate_leaves_open_still_traverses_and_stays_in_its_tenant
--- Expected
+++ Actual
 Array &0 [
     0 => 'tenant-a-list',
+    1 => 'tenant-b-list',
 ]
.../RelationGraphTraversesOnMysqlTest.php:398
FAILURES! Tests: 4, Assertions: 26, Failures: 1.
```

Each control fails exactly one test and leaves the other three green — each break is attributable to its own relation.

## 3. Real-MySQL run output (verbatim)

```
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_g4_trav php vendor/bin/phpunit tests/MySql/RelationGraphTraversesOnMysqlTest.php --testdox
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
....                                                                4 / 4 (100%)
Relation Graph Traverses On Mysql
 ✔ A declared has one and its belongs to return the row that was written
 ✔ A declared has many returns exactly its own children and no other parents
 ✔ A relation the static gate leaves open still traverses and stays in its tenant
 ✔ No account context is filtering the decoys away
OK (4 tests, 29 assertions)
```
Full track alongside my file (shared DB safety): `OK (79 tests, 2230 assertions)`.

## 4. Findings — reported, not papered over

- **No relation found genuinely broken.** The defect class exists (tenant-leg leaks, unmatchable keys) and my tests catch it — but the shipped relations traverse correctly on real MySQL today. No leak observed.
- **Gate scoping gap:** `EveryForeignKeyIsReachableThroughARelationTest::MODEL_DIRECTORIES` (`:1176-1181`) omits `src/Schema/Generated/Models/`; re-running its own `reachability()` predicate over the wider index flips **36 of 293** "open" keys to reachable. That's another lane's gate and a count-gate anyway — widening it doesn't prove any relation returns a row. Not fixed here.
- **Gate docblocks are stale:** live output is `REACHABLE 167 of 460 ... (764 legs). DELIBERATELY OPEN: 293`; the task brief's 165/476/310 is out of date (the 310 is a `OPEN_KEY_BUDGET` ceiling, green at 293).
- **Honest limit on test 3, recorded not hidden:** it proves the relation traverses *given a row*; `2026_09_14_200050_create_tf_misc_tables.php:166-170` records that no writer produces `tf_todo_lists_title` rows (the parent's `todo_list_id` is synthetic). A relation that works on a row nothing writes is still a relation that works, and it's the only evidence obtainable on that key.
- **A quiet wrong-answer my own test contained:** the first draft called `first()` then `pluck()` on the same `HasMany`, sharing a builder so `limit 1` silently narrowed the second (reported one row where three existed). Fixed by fetching once — the same failure class the file exists to rule out, recorded in `.brain/decisions/D-030-g4-traversal-negative-controls.md` §6 rather than quietly corrected.

## 5. `php bin/verify-shard-partition.php` → **exit 0**

**I did not edit `ci/phpunit-shards.json`.** `tests/MySql` is already wholly claimed by the `owned_elsewhere` entry for job `mysql-tests`, so the new file is covered by that existing directory claim — a shard entry would be redundant. The gate proves it: every collected test is run by exactly one owner, and the new file's four tests are collected and owned.

## 6. What I could not honestly close

- Whether widening the gate's `MODEL_DIRECTORIES` (the 36/293 finding) is *wanted* is a scope/design decision that belongs to whoever owns that gate, not to this behavioural-proof lane. Recorded as a finding.
- The third test's no-writer limit (above) cannot be lifted by any behavioural test — it is a property of the wire schema, not the relation.
