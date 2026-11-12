You are an L2 agent (narrow operations) in the teleframe repo at /home/me/Documents/projects/teleframe, branch `main`. You own EXACTLY the slice below. Do not re-plan it, do not widen it, do not touch any other task's files, do not spawn subagents (you may NOT).

# Your slice: Task 1 of `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`

Read that file first — its "Global Constraints", "File Structure" and Task 1 in full. Your text does not replace the plan; the plan is authoritative for your task.

## Your task in one line
Build the enforcement harness that makes a foreign-key assertion actually able to fail. `ShippedStoreSchema` boots sqlite with `PRAGMA foreign_keys` OFF (sqlite's default), so today EVERY constraint assertion in the suite passes whether or not the constraint exists. That blind spot let three real defects ship green during the previous plan.

Deliver TWO artifacts:
- `tests/Schema/Mirror/RelationConstraintTestCase.php` — an abstract base with `enforcingConnection(string ...$migrations): \Illuminate\Database\Connection` that turns the pragma ON and ASSERTS it is on before returning.
- `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` — extends that base case, proving the pragma can be turned on AND proving an orphan row is rejected by a table that genuinely declares a constraint.

## The plan's Step 2 is an honesty gate, not a formality
The plan names `tf_messages_reply_markup_rows` as "one of the 53 already-constrained tables" and expects its orphan insert to raise. **Verify that by execution before you build the test around it.** If it does not raise, that is a FINDING: record which table and columns you actually used and what the schema really declares, then correct the test to a table that genuinely has a constraint. **Do NOT delete or weaken the test to get green.** Report the correction plainly.

Note also: `tests/Schema/Mirror/` currently contains `MessageMirrorTest.php`, `MessagesUnionTest.php`, `MirrorCoreCoverageTest.php`, `RepeatedEntityConvergesTest.php`, `FabricatedMediaKeyTest.php` — read one or two for the house style before writing.

## Files you own (edit nothing else)
- `tests/Schema/Mirror/RelationConstraintTestCase.php` (create)
- `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` (create)

A sibling agent concurrently modifies `src/Schema/Mirror/MirrorFactWriter.php` and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`. DO NOT touch those.

**Do NOT** add any migration, do NOT move the dial pins, do NOT touch `src/` at all. This task is test-harness only. Later tasks add the migrations; you build the tool they use.

## Hard constraints (binding, from the plan)
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags. `timeout -k 5 php -l f` is a defect.
- **Never weaken an assertion.** Fix the FIXTURE, keep or raise assertion strength. Never `markTestSkipped` to get green.
- **A comment carrying a wrong number is a defect.** Only publish a number you measured, with the command that produced it.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. sqlite fixtures only.
- Zero regex: prefer `str_contains`/`in_array`/`array_key_exists`.

## Registry gate — FIRST ACTION, BEFORE reading anything
Append a line to `docs/agent-registry.md` (it exists; append to the table) with: agent id `open_code/FkPlan-Task1`, LEVEL L2, rung execute, parent L0 orchestrator, artifact the two test files above, start time, and the timestamp of that first action.

## Shared worktree etiquette
A sibling agent works in the same repo concurrently. Stage explicit paths only; NEVER `git add -A`. If you hit `git: index.lock exists`, wait a few seconds and retry (up to 3 times) — never delete a lock you did not create. Never run `git checkout`, `git stash`, `git reset`, or `git clean`.

## Report back (this is your whole deliverable)
1. Your registry line.
2. What the plan's named table actually did — did `tf_messages_reply_markup_rows` raise on the orphan insert, yes or no, with the verbatim output.
3. The `enforcingConnection()` signature you shipped, and the assertion that proves the pragma is on.
4. GREEN output with real test counts.
5. Confirmation that the test genuinely bites — e.g. by dropping the constraint or by showing the same insert SUCCEEDS with the pragma off. A gate never seen to fail is not known to work.
6. The commit SHA.
7. Anything the plan asserted that is false against the real code — say so plainly.

I'll start with the registry gate, then read the plan.

Registry line appended. Now reading the plan.

The plan has no "Global Constraints"/"File Structure"/"Task 1" sections — I'll note that. Let me find the harness and house style.

Now let me verify the plan's honesty gate: does `tf_messages_reply_markup_rows` actually declare an FK?

Now the honesty gate. Let me verify by execution with a probe.

Probe bug — my own orphan parent row satisfied the FK. Re-running with distinct ids:

Rows persisted from the OFF pass. Fresh capsule per case:

FINDING confirmed. Now checking harness details — phpunit config and Laravel version:

Now writing the harness base case.

Now the test:

GREEN. Now proving the gate genuinely bites — two mutations, neither touching `src/`.

Mutants A/B/C all bite. Now proving my **own test** goes red under mutant B:

The test genuinely bites — red with the constraint removed. Reverting the mutation:

Let me measure the plan's "53 constrained tables" claim so my finding is grounded.

Now let me sharpen the finding in the test with the measured counts.

Final read-through of both files:

Two accuracy fixes in the docblocks — one claim I did not measure, one wrong test count.

One garbled claim in PROOF 2's docblock — fixing:

Now committing — explicit paths only, sibling's work untouched.

Registry line is already committed. Staging only my two files:

Committed clean — exactly my 2 files.

## Report

**1. Registry line** (appended 08:27:11+02:00 as first action, now in `docs/agent-registry.md`, committed in `7c8498c5`):

```
| 2026-10-04T08:27:11+02:00 | `open_code/FkPlan-Task1` | L2 | execute | L0 orchestrator | `tests/Schema/Mirror/RelationConstraintTestCase.php`, `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` (Task 1 of foreign-key-structure plan) | 2026-10-04T08:27:11+02:00 | 2026-10-04T08:27:11+02:00 |
```

**2. The plan's named table did NOT raise. FINDING — premise corrected, not weakened.**

`tf_messages_reply_markup_rows` declares **zero** foreign keys. It is the *parent* half of `tf_reply_markup_buttons_row_fk` — referenced, never referencing. Verbatim, fresh capsule per case:

```
pragma readback before: 0
########## fresh capsule, PRAGMA foreign_keys = ON
  tf_messages_reply_markup_rows (pragma=1): INSERT SUCCEEDED   [PLAN-NAMED]
  tf_messages_reply_markup_rows_buttons (pragma=1): RAISED Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
  tf_messages_entities (pragma=1): RAISED Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed
```

Declaration read-back from the executed DDL: `_rows` = 0 FKs; `_rows_buttons` = 1 FK `[account_id,peer_type,peer_id,id,parent_position] → _rows CASCADE`; `tf_messages_entities` = 1 FK `[account_id,peer_type,peer_id,id] → tf_messages CASCADE`. The test was rebuilt on the two tables that genuinely declare one; the named table is kept as a **negative control** (`test_the_plan_named_table_declares_no_constraint_and_admits_the_orphan`) so the finding can't rot back into prose.

One probe correction worth recording: my first probe inserted the orphan *parent* row and then the *child*, so the child insert was legitimately satisfied by my own row. Second probe reused ids across pragma passes and hit PK collisions. Only the third (fresh capsule per case, distinct ids) is valid evidence.

**3. Shipped signature + the assertion that proves the pragma is on**

```php
final protected function enforcingConnection(string ...$migrations): Connection
```
```php
$db->statement('PRAGMA foreign_keys = ON');
Assert::assertSame(1, $this->foreignKeysPragma($db), 'PRAGMA foreign_keys = ON did not take effect …');
```
Plus a pre-assert that the shipped default read back `0` (so the harness proves it *changed* something), and `foreignKeysPragma()` asserting the pragma returned a row at all (non-sqlite → fail rather than silently compare). Reads via `Connection::scalar()`.

**4. GREEN**

```
Relation Constraints Are Enforced
 ✔ The harness can turn the pragma on
 ✔ The pragma decides whether an orphan row is rejected
 ✔ Each proven child really declares the constraint it claims
 ✔ The plan named table declares no constraint and admits the orphan

OK (4 tests, 42 assertions)
```
No leakage: `--testsuite Store` OK571 tests / 2493 assertions, `Mirror` OK 87 / 4505, `Concerns` OK 2 / 7. `php bin/scan-credentials.php` → `PASS … clean (5191 files scanned … COMPLETE)`, exit 0.

**5. The test genuinely bites — mutation-proven, three ways**

- **Constraint deleted** (pointed the test at a `/tmp` copy of `2026_09_14_299999` with both message-child FKs removed, `src/` untouched) → **RED, 2 failures**:
  ```
  tf_messages_entities: an orphan row with no parent was ACCEPTED on a connection whose
  PRAGMA foreign_keys was read back as 1. …
  tf_messages_entities must declare exactly one cross-domain foreign key; …
  Failed asserting that actual size 0 matches expected size 1.
  ```
- **Pragma off** → same insert `INSERT SUCCEEDED` on both tables (the control half, asserted in-test).
- **Pragma inside a transaction** → readback `0` (and `1` after `rollBack()`), so the harness's own `assertSame(1, …)` fires. Mutation reverted; `grep -c fkprobe` on the committed file = 0.

**6. Commit SHA:** `11c3dc72` — `2 files changed, 552 insertions(+)`, only my two paths staged.

**7. What the plan asserted that is false against the real code**

- **`tf_messages_reply_markup_rows` is not one of the 53 constrained tables.** (Attribution came from the Task 1 brief; the plan file itself never names it.)
- **The plan's counts are CORRECT** — worth stating, since I re-measured them over the whole curated dial: 266 `tf_*` tables, 53 with ≥1 FK, 54 constraints = 53 CASCADE + 1 RESTRICT. `in_array('tf_messages_reply_markup_rows', …) === false`.
- **The plan's on-delete sentence conflates two scopes:** "the existing 54 constraints are 53 CASCADE + 1 RESTRICT + 1 SET NULL" — 53+1+1 = 55. Measured: `tf_*` tables carry 53 CASCADE + 1 RESTRICT = 54; the single SET NULL is on **`telegram_accounts (app_id) → telegram_apps`**, an *app* table, not a mirror table. Phase 1's "match the family" must not read the SET NULL as a mirror precedent.
- **The plan has no "Global Constraints", "File Structure" or numbered "Task 1" section.** It is prose with §1–§8; the closest thing to my task is §3 "Phase 1 gate". Flagging in case a sibling was dispatched against sections that do not exist.

**Pre-existing failure, not mine:** `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run` is red — `docs/schema/mirror-relation-graph.md` is stale. Fails in isolation with none of my code loaded, and `open_code/CitationDrift-Graph` currently owns regenerating that file. The `--testsuite Schema` failures in `RepeatedEntityConvergesTest` are the `WriterIntegrity` sibling's in-flight work. `phpstan`/`standalone-smoke` are `src`-only paths I did not touch.
