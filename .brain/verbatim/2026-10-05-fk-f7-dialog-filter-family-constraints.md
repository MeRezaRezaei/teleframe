You are lane `FK-F7`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, branch `main`). Parent: teleframe-L0. Rung: EXECUTE. Plan: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1. Work-list: `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

## FIRST ACTION — before reading anything else
Append to the tail of `docs/agent-registry.md`:
`| FK-F7 | L1 | execute: family 7 real FKs for tf_dialog_filters + tf_dialog_filters_title (7 rels, stem 2026_10_04_000870) | src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php + tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php + tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY (three files, nothing else)
1. `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php`
2. `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php`
3. `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php`

## Your family
6 relations on `(account_id, id)` → `tf_dialog_filters`, plus `tf_dialog_filters_title_entities(account_id,id) → tf_dialog_filters_title`.

## FAMILY-7-SPECIFIC HAZARD — A TWO-LEVEL CHAIN
`tf_dialog_filters_title_entities` is a GRANDCHILD. The chain is: `tf_dialog_filters` ← `tf_dialog_filters_title` ← `tf_dialog_filters_title_entities`. **The parent's constraint must exist FIRST, or the leg set is ambiguous.** So inside your single migration, order the constraints: `tf_dialog_filters_title` → `tf_dialog_filters` first, then `tf_dialog_filters_title_entities` → `tf_dialog_filters_title`. If the migration needs to run in two steps for correctness, use two statements in the right order within one migration and say so in its docblock.

READ THESE FIRST:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the migration template.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template (each negative assertion ships with a control half).
- `tests/MySql/MySqlTestCase.php`, `tests/Concerns/RunsMysqlMigrations.php`, `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL harness + gate template.

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **Verify the helper list by reading the migrations that call it — NOT by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** Widened parent + unwidened children = children whose `id` resolves to no parent — a NEW inconsistency. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

## Steps
1. **Derive your own relation list** (do not trust the number above — D-010):
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep -E "→ tf_dialog_filters(_title)?$"`
   If it differs from 7, USE YOURS AND SAY SO. Another lane is concurrently changing what the gate reports.
2. Write the SQLite gate. **RED first** — confirm it fails for the RIGHT reason, naming the absent constraints. The gate must cover all THREE levels of the chain, not just the leaves.
3. Write the migration, parent level before grandchild.
4. SQLite gate GREEN.
5. **PROVE IT BITES** — `mv` the migration out to /tmp, confirm RED naming the absent constraints, restore, confirm GREEN. Report both.
6. **MySQL acceptance is MANDATORY** — SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY):
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   It must show: a valid child row **lands**; an orphan **refused with MySQL driver error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. Cover all three chain levels.
7. Report the anti-rot-gate delta.

## Constraints
- TDD; RED step not optional. Never weaken an assertion, never skip to reach green, never delete a test.
- MySQL 8.4.11 on 127.0.0.1:3306; scratch credential is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php`. **NEVER read `.env`, NEVER print a real credential.** Grants already include `CREATE, DROP ON *.*` — do not narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your migration IS under `src/Laravel/` so regex allowed, but prefer string functions and match existing migration style.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report. Long runs: `nohup … > /tmp/fk-f7.log 2>&1 &` and poll.
- An external error is NEVER a stop condition — retry the SAME call with the SAME arguments about every 10 seconds, indefinitely.
- **NEVER `git add -A`, never `git commit`.** **NEVER edit** the two dial-pin tests or `docs/schema/mirror-relation-graph.md` — HELD BY THE INTEGRATOR.
- NEVER touch `src/Schema/Mirror/MirrorRelationPlan.php` or another lane's migration stem.
- Do not contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- You may spawn your own subagents for independent sub-slices (depth ≤ 5), each with disjoint files and the same rules.

## Return
Report: (a) derived relation list + count and whether it differed from 7; (b) migration approach + helper per constraint, and the ORDER you applied the chain in; (c) SQLite RED-then-GREEN covering all three levels; (d) the bite-proof; (e) MySQL land / 1452 from `$e->errorInfo[1]` / control-half-lands for all three levels; (f) anti-rot-gate delta; (g) anything LEFT OUT with its mechanical reason; (h) `php -l` on all three; (i) confirmation all three exist on disk.

I'll start with the registration gate, then derive my own relation list.

Registered. Now let me read the templates and derive my own relation list in parallel.

Now the SQLite gate template and the MySQL harness, while the gate test runs.
