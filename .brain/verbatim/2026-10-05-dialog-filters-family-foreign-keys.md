You are lane `FK-F7`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **`tf_dialog_filters` + `tf_dialog_filters_title` family** — the 7 relations across those two parents.

**L1 contract — what you owe and what you must NOT do.** You owe exactly this family, end to end: its SQLite gate, its migration, its MySQL gate, and the verification that proves the gate bites. You must NOT expand into another family's tables, must NOT re-decide the plan, must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the integrator holds those), must NOT touch another family's migration or test. You MAY nest subagents (L2) if a piece splits, and if you do, each child's level is one rung below yours.

## STEP 1 — DERIVE YOUR OWN RELATION LIST (never transcribe it)
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_dialog_filters(_title)?$"
```
Background it (`nohup … > /tmp/fk-f7-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — the plan, especially "Task 1" and its four rules.
2. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE.** Read it in full, including its docblock, which explains why the legs are the parent's key and why ON DELETE CASCADE is derived.
3. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — the most recently landed sibling; it establishes the per-family link-helper pattern (`transactionLink()`).
4. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — **THE GATE TEMPLATE.** It models the mandatory control half.
5. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL-side pattern, and `tests/MySql/MySqlTestCase.php` for `migratedMysqlConnection()`.

## ⭐ FAMILY-SPECIFIC HAZARD — THIS IS A TWO-LEVEL CHAIN
The plan names it and you must verify it yourself:

> **Family 7** — a **two-level chain**: `tf_dialog_filters_title_entities` is a grandchild, so **the parent's constraint must exist first or the leg set is ambiguous.**

That means there are TWO depths here, and both must land:
1. `tf_dialog_filters_title(account_id, id) → tf_dialog_filters` — the child-to-parent leg.
2. `tf_dialog_filters_title_entities(account_id, id) → tf_dialog_filters_title` — the grandchild leg, whose parent is the child from (1).

**Order matters and you must prove it.** Constrain the child's leg FIRST, verify it, then constrain the grandchild's leg. If you write both in one pass and the grandchild leg is derived against a parent whose own constraint does not exist yet, the leg set is ambiguous and you cannot tell which constraint you are proving. Report the ordering you used and the evidence that each depth is independently constrained. The grandchild's parent key must genuinely be unique over the legs you use — read `tf_dialog_filters_title`'s actual definition, do not assume `(account_id, id)` is its key.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside that helper. **Verify the helper list by reading the migrations that call it — do not trust prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`
- `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php` (MySQL gate)

The stem `000870` is reserved for this family and `000870`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Constrain the **child** leg (`… → tf_dialog_filters`) via your helper. Gate green for that depth.
3. Then constrain the **grandchild** leg (`… → tf_dialog_filters_title`). Gate green for that depth. **Report the two depths separately** — one combined green hides which depth is actually proven.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY):
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php 2>&1 | tail -30
   ```
   It must show **all three, for each depth**: a valid child row **lands**; an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot — never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. **A family whose MySQL half is missing or vacuous is NOT done.**
6. Report the anti-rot-gate delta: how many relations in your family the gate stopped reporting.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags, sized to that command's real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock.
- **A gate must prove it can fail.** Every negative assertion ships with its control half.
- **A fix to an already-shipped migration lands in a NEW file.** Check `git cat-file -e <tag>:<path>` first.
- **Stage nothing, commit nothing.** Never `git add -A`, never `git commit`, never `git stash`, never force-push, never rebase. Lanes share one worktree and sibling lanes' in-flight files are in the tree right now.
- **Never read `.env`, never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Never print a session value, a real `access_hash`, or a real DB password.
- **A new `tests/` directory must be registered in `phpunit.xml.dist`** or `tests/Concerns/TestSuiteRegistrationTest.php` fails. You are adding to the EXISTING `tests/MySql/`, which is registered — verify rather than assume.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you. A timeout bounds ONE attempt, never the loop around it.

## REPORT BACK
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 7 you were handed.
- **Your two-depth evidence**: the ordering you used, and the independent proof that BOTH the child leg and the grandchild leg are constrained.
- Your link helper's name and how it derives the legs, and how it handled the two different parents.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing — per depth.
- The anti-rot-gate delta.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by deriving my own relation list and reading the required files.

Now reading the required files while the gate runs.

My measured list is **exactly 7**, matching the table handed to me. Now verifying the actual key definitions — especially `tf_dialog_filters_title`.

Now the RED step — writing the SQLite gate first.

Now the RED step — confirm the gate fails for the right reason.

RED confirmed for the right reasons. Let me see the full picture.

RED confirmed for the right reasons: every failure names an absent constraint, and the shape test is already green (it measures the built schema, not the migration). Now the migration.

SQLite records no constraint names — my PROOF 3 asserted on `$fk['name']`, which is exactly the thing SQLite cannot express. Fixing the test, not weakening the assertion.

SQLite records no constraint names (the same reason the migration's `down()` refuses there). Also: schema state has no *order*, so ordering can't be read off it — it must be proven from the migration's own pure `orderByDepth()`.

Now the `migrationOrderByDepth()` reflection helper:

GREEN: 14 tests, 124 assertions. Now the mandatory MySQL gate.

MySQL scratch DB collision with sibling lanes (they share `teleframe_mysql_track`). Using a per-lane database, which is what the plan prescribes.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: 2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php (511 lines), tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php (1283 lines), tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php (498 lines). Pick your ORIGINAL task back up where you stopped — finish the two-depth (child + grandchild) evidence, the bite proof, the MySQL 1452 + control half per depth, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

Resuming. Let me check the MySQL run I had in flight.

Critical finding — MySQL **error 3780**, exactly the class SQLite reports as green forever. Let me measure the real cause.

Measured on MySQL: `tf_dialog_filters.id` is **`int`**, every child's `id` is **`bigint`**. Let me confirm that is the 3780 mechanism.

**Decisive measurement:** bigint→bigint is **accepted**; bigint→int is **ERROR 3780**. So depth 2 can land, depth 1 cannot without a key change — which Rule 2 forbids. Updating the migration to refuse the 6 depth-1 relations with the measured reason.

Now the `REFUSED` constant itself — 6 named entries with the measured mechanical reason:

One `->foreign(` call, inside the helper. Now — a critical question: can SQLite even *see* the int/bigint width?

**Root cause of the whole thing:** SQLite collapses `int` and `bigint` to the same declared type `integer` — so no SQLite-only test can ever detect the width mismatch. Rewriting the SQLite gate to be honest about what it can and cannot prove.

Now cleaning up that awkward depth-1 pragma check:

My test was wrong, not the schema — and it caught exactly the inversion I documented: with depth1 refused, deleting the *root* cannot reach the grandchild. The cascade that exists is at hop 2 only.

Meanwhile, updating the MySQL lane to match the measured reality — including the live 3780 proof of the refusal.

Now replacing the depth-1 tests with the measured reality, plus the live 3780 proof:

Now the constants, helpers, and the cascade test fix:

Fixture bug: I re-planted the root filter that was never deleted. Fixing.

SQLite gate GREEN: 12 tests, 237 assertions. Now the MySQL lane:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your three artifacts are on disk, syntax-clean: 2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php, tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php, tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables. It is shared-scratch-DB contention (MySQL 1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f7. WARNING: a sibling was killed mid-bite-proof and left its migration out of the dial; if you move yours out, RESTORE it in the same breath. Dial is 52. Pick your ORIGINAL task back up — finish the two-depth (child + grandchild) evidence, the bite proof, MySQL 1452 + control half per depth, and anti-rot-gate delta.

My file is in place (dial 52). MySQL run is progressing (`E`, then two passes). Let me measure the anti-rot-gate delta in parallel (read-only, no file moves).
