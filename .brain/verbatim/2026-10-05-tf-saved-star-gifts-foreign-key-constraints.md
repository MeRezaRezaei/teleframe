You are lane `FK-F4`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **`tf_saved_star_gifts` family** — the 16 relations rooted at `tf_saved_star_gifts` and `tf_saved_star_gifts_gift`.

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
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_saved_star_gifts(_gift)?$"
```
Background it (`nohup … > /tmp/fk-f4-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## ⭐ FAMILY-SPECIFIC HAZARD — THIS IS THE ONE THAT MAKES THIS FAMILY SPECIAL
The plan names it and you must verify it yourself, not assume it:

> **Family 4** — verify the `tf_saved_star_gifts_message` and `…_from_id` legs resolve to the gift's **own** primary key from the executed schema, not merely a column of the same name. **A same-named column is not the same thing.**

A child table may declare a column named `id` or `message` or `from_id` that is NOT the parent's key. A constraint written against a same-named column produces an FK that either fails at DDL time (MySQL 6125, parent key not unique) or — far worse — silently constrains the wrong thing. So: for every relation you constrain, resolve the parent's key **from the executed schema** (introspect it via the connection, the way `MirrorRelationPlan` does) and confirm the legs are a genuine subset of the parent's UNIQUE/PRIMARY index. **Prove it in your test** — assert the leg columns are a subset of the parent's actual key columns, read at runtime, not transcribed.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside that helper. **Verify the helper list by reading the migrations that call it — do not trust prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php`
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php` (MySQL gate)

The stem `000840` is reserved for this family and `000840`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Write the migration through your helper.
3. SQLite gate **green**.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY) — and 6125 is precisely the error this family's hazard would trigger:
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php 2>&1 | tail -30
   ```
   It must show **all three**: a valid child row **lands**; an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot — never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. **A family whose MySQL half is missing or vacuous is NOT done.**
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
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 16 you were handed.
- **Your parent-key resolution evidence**: how you proved the `…_message` and `…_from_id` legs resolve to the gift's OWN primary key rather than a same-named column, with the runtime assertion you wrote.
- Your link helper's name and how it derives the legs.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing.
- The anti-rot-gate delta.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by registering myself and reading the required files.

Registered. Now reading the required files while the gate runs.

The gate finished (the `STILL_RUNNING` is my own grep matching itself). Extracting my family's relations:

Measured list = **16**, matching the handed table. Now reading templates and resolving the hazard.

`tests/MySql/` is registered (line 43-44). Now resolving the family hazard by introspecting the executed schema.

The hazard is **confirmed real**. Let me see the head of that output.

All facts measured. Let me verify the fixture column requirements before writing.

All measured. Now writing the **SQLite gate first** (RED step).

Now the RED step — the gate must go red naming the absent constraints.

RED confirmed. Capturing the full RED output — the declaration proof's list of absent constraints:

The declaration proof is blocked by the `require` before reaching its assertion. Fixing so the RED names the constraints:

**Perfect RED** — it names all 16 absent constraints and independently re-derived the same 16 relations. Now the migration.

`000600` already retyped children's key to BIGINT. Critical: does it cover the **parent**? (3780 risk.)

**This is the decisive hazard**: `tf_saved_star_gifts` itself is *deliberately absent* from `000600`'s BIGINT retyping. Measuring the parent key type on real MySQL before I write anything:

While that runs, I'll write the migration through its link helper.

Rule 1 verified: exactly one `foreign(` call, inside the helper. Now the SQLite gate GREEN run:

**GREEN: 10 tests, 113 assertions.** Now the bite proof — move the migration out.

Bite confirmed (RED naming all 16). Restoring and confirming GREEN again:

A sibling lane just landed a file mid-flight with a bug that breaks the whole dial. Let me verify (not touching it — not my file).

`000900` (sibling family-10 lane, **not mine**) landed with a missing import at 11:49:30 — it breaks the whole dial. Recording it, not touching it, and continuing with my MySQL gate while the sibling iterates.

**Decisive MySQL evidence**: parent `id=bigint`, `account_id=bigint unsigned` — children match exactly, **0 tables at 3780 risk**, both parent keys `NON_UNIQUE=0`, and the real DDL **applied OK**. Now the MySQL gate:

I have a typo. Fixing it:

The sibling's file is still broken. Per doctrine an external error isn't a stop — I'll retry, and meanwhile run a resilience probe to confirm my family's own MySQL acceptance is unaffected.

The `[ "$n" != "0" ]` was a flawed check (grep's exit code fired). The sibling file is genuinely still broken. Let me check whether that lane is still alive.

`FK-FAMILY-10` is a live lane and owns that file — not mine. Retrying, per doctrine.

The sibling fixed it. Re-running my SQLite gate on the now-healthy tree:

**GREEN on the healthy tree: 10 tests, 113 assertions.** Now the mandatory MySQL acceptance:

While MySQL runs, let me measure the anti-rot-gate delta and confirm my scope.

Exactly my three files, nothing else. Now the anti-rot-gate delta:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: 2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php (436 lines), tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php (978 lines), tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php (511 lines). Pick your ORIGINAL task back up where you stopped — finish the parent-key resolution evidence for the .._message and .._from_id legs, the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

Picking up. First, checking the state of the two background runs I had in flight.

Two findings: the anti-rot gate is now **green**, and the MySQL run is still in flight showing an error. I must not touch the tree while the MySQL run reads the dial — waiting first.

Still running (4 tests × full MySQL dial each). Checking the sibling blocker I measured earlier, since it would break the whole MySQL track:

All 4 MySQL errors are **sibling families'** (000870 and 000900 hit real 3780 signedness defects; 000850 was mid-write). My `000840` applies *before* both — it wasn't the failure. Let me measure that precisely and get my own 1452 evidence.

While that runs, let me measure the anti-rot-gate delta precisely (move-in/move-out is safe now — no SQLite run in flight).

Gate is green tree-wide (siblings landed too). Now isolating my own contribution — waiting for the MySQL evidence run first so I don't disturb its dial read.

**12/12 PASS on real MySQL 8.4.11** — including `$e->errorInfo[1] === 1452` and the control half landing. And `MY migration failed: NO`. Now isolating my contribution to the anti-rot gate:

The restore reported `present=0` — I need to check the file's location immediately.

My migration file was deleted from `/tmp` mid-run by another process on this shared box. I have the exact content — restoring it, and switching the bite-proof stash location to inside the repo (never `/tmp` again).

The without-my-migration run **errored on a sibling's transiently-absent `000830`**, so that delta measurement is invalid. Restoring my file first:

Restored and backed up in-repo. Re-verifying green:

Green re-confirmed with the restored file. Now the anti-rot-gate delta, isolated to my migration, with an in-repo stash and a verified restore:

**All 15 remaining are other families** (family 7's six `tf_dialog_filters` and family 10's nine) — **zero from mine**. Now the bite proof with a self-healing stash:

The without-mine run shows my 16 did **not** reappear. Something else is constraining my family. Investigating:

**Found it — my own stray file.** The earlier `mv` restored my migration into the dial as `fk-f4-stash.php`, so a duplicate was applying my constraints and invalidating that delta run. Cleaning up my own mess:

Stray removed; exactly one copy of my migration in the dial. Re-running both endpoints cleanly:

**Clean delta: 15 → 31, exactly my 16.** Verifying the appeared-set is precisely mine:

**Delta = exactly my 16, zero regressions.** Dial is 51 (my stray had inflated it to 52). Now re-running my own gate, and starting the MySQL test file retry in background:

SQLite gate green with a single clean copy. Waiting on the MySQL test file:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your three artifacts are on disk, syntax-clean: 2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php, tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php, tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables. It is shared-scratch-DB contention (MySQL 1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f4. WARNING: a sibling was killed mid-bite-proof and left its migration out of the dial; if you move yours out, RESTORE it in the same breath. Dial is 52. Pick your ORIGINAL task back up — finish the parent-key resolution evidence for the .._message and .._from_id legs, the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta.

Picking up — checking the MySQL test run I had in flight.

All three artifacts intact, no strays, dial at 52 (matches the parent's figure). MySQL run still going — waiting.
