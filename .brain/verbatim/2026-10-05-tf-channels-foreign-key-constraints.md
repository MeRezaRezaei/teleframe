You are lane `FK-F3`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **`tf_channels` family** — the 18 relations whose parent is `tf_channels`.

**L1 contract — what you owe and what you must NOT do.** You owe exactly this family, end to end: its SQLite gate, its migration, its MySQL gate, and the verification that proves the gate bites. You must NOT expand into another family's tables, must NOT re-decide the plan, must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the integrator holds those), must NOT touch another family's migration or test. You MAY nest subagents (L2) if a piece splits, and if you do, each child's level is one rung below yours.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — the plan, especially "Task 1" and its four rules and family-specific hazards.
2. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE.** Read it in full, including its docblock, which explains why the legs are the parent's key and why ON DELETE CASCADE is derived.
3. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — the most recently landed sibling; it establishes the per-family link-helper pattern (`transactionLink()`).
4. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — **THE GATE TEMPLATE.** It models the mandatory control half.
5. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL-side pattern, and `tests/MySql/MySqlTestCase.php` for `migratedMysqlConnection()`.

## STEP 1 — DERIVE YOUR OWN RELATION LIST (never transcribe it)
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_channels"
```
Background it (`nohup … > /tmp/fk-f3-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside that helper. **Verify the helper list by reading the migrations that call it — do not trust prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php` (MySQL gate)

Note the stem `000830` is reserved for this family and `000830`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Write the migration through your helper.
3. SQLite gate **green**.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY):
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChannelsFamilyFkOnMysqlTest.php 2>&1 | tail -30
   ```
   It must show **all three**: a valid child row **lands**; an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot — never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. **A family whose MySQL half is missing or vacuous is NOT done.**
6. Report the anti-rot-gate delta: how many `→ tf_channels` relations your gate stopped reporting.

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
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 18 you were handed.
- Your link helper's name and how it derives the legs.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing.
- The anti-rot-gate delta.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by reading the plan and templates before touching anything.

My measured list matches18. Let me verify no `tf_channels_*` table has a different parent, and check the family's shipped helpers.

Now let me probe the schema for the full `tf_channels*` table set — the RED list only shows relations *lacking* constraints.

18 measured, matching. Let me check the witness candidates' exact shapes.

18 measured, matching the handed table. `tf_channels_level` is the ideal witness (3 NOT NULL columns, no defaults, only the tenant FK). Now the **SQLite gate first, RED before any migration exists.**

Now the **RED step** — confirm it fails naming the absent constraints, for the right reason.

RED confirmed — but PROOF 2 (the one that must *name* the absent constraints) errored on the missing migration file instead. Let me see the full head, then fix that so the RED names the constraints.

PROOF 2 must **name** the absent constraints — right now it errors on the missing file instead. Fixing so the RED is attributable to the absent constraints.

Now add the proof that makes the file's absence loud and named:

**RED confirmed for the right reason** — PROOF 2 names all 18 absent constraints, the orphan is ACCEPTED, no cascade. Now the migration.

Exactly one real call, inside `channelLink()`. Now the gate must go green.

**GREEN: `OK (9 tests, 95 assertions)`.** Now **STEP 4 — prove the gate bites**, both directions.

Bite proven both directions. Now the **MySQL acceptance gate** (mandatory).

Sibling lanes share one worktree and may run MySQL concurrently, so I'll use a **per-lane database** to avoid a drop/create race.

The tool's own 120 s limit hit (my `timeout` had 900 s). Backgrounding per doctrine.

Two errors already surfacing. Waiting for the run to finish to read them.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: 2026_10_04_000830_add_tf_channels_family_foreign_keys.php (406 lines), tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php (839 lines), tests/MySql/TfChannelsFamilyFkOnMysqlTest.php (449 lines). Pick your ORIGINAL task back up where you stopped — finish the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

Resuming. First, state of the background MySQL run and my three artifacts.

Critical finding: all 4 MySQL tests error on **3780 signedness — but in a sibling lane's migration** (`000870_add_tf_dialog_filters`), not mine. Let me establish the facts precisely.

Two distinct blockers. Let me examine both precisely.

Sibling lanes are running MySQL concurrently (explains the transient 1049). Let me confirm the sibling's exact defect so I can report it, then prove MY family on real InnoDB.

Sibling's defect confirmed precisely: `tf_dialog_filters.id` is `integer` (INT) vs `tf_dialog_filters_color.id` `bigInteger` (BIGINT) → 3780. **Not my family.** Now proving my family on real InnoDB.

**MySQL evidence obtained.** Let me read the full probe output.

My family is fully proven on InnoDB. Note the sibling blocker **moved** (000870 → 000900) — siblings are actively editing. Re-running the mandated suite now.

The anti-rot gate finished. Computing the delta now.

**Delta: exactly 18 `→ tf_channels` relations removed, 0 remaining.** Tree-wide 97 → 6, but that larger drop is siblings' concurrent landings. Verifying my scope only:

Remaining 6 are family 7 (`tf_dialog_filters`) — the sibling with the 3780 defect I identified. Waiting on MySQL.

My run was killed by the 900 s bound — **six** sibling MySQL lanes are contending. The probe already gave definitive MySQL evidence. Now re-running the **bite proof** on the current tree (SQLite, no contention):

RED side of the bite proof confirmed on the current tree. Restoring:

Bite proof complete both directions. Checking the MySQL suite.

Only my three files are mine; the rest are siblings'. Waiting on the MySQL suite.

One test marker so far (155 bytes). Continuing to wait — 518 s elapsed of a 2400 s bound.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your three artifacts are on disk, syntax-clean: 2026_10_04_000830_add_tf_channels_family_foreign_keys.php, tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php, tests/MySql/TfChannelsFamilyFkOnMysqlTest.php. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables. It is shared-scratch-DB contention (MySQL 1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f3 for your MySQL runs. WARNING: a sibling lane was killed mid-bite-proof and left its migration out of the dial; if you move your migration out for the bite proof, RESTORE it in the same breath. Dial is 52. Pick your ORIGINAL task back up — finish the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta.

Resuming. First, verifying my artifacts survived and checking that stray `fk-f4-stash.php` I saw earlier.

My files intact, stray sibling file cleaned up, dial is 52. Checking the MySQL run's progress.

Test 1 went **green (`.`)** — that's the 1452 + control-half test. Test 2 errored; waiting for the full report.
