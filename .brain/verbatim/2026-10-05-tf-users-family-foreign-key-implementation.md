You are lane `FK-F2`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, branch `main`). Parent: teleframe-L0. Rung: EXECUTE. Plan: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1. Work-list: `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

## FIRST ACTION — before reading anything else
Append to the tail of `docs/agent-registry.md`:
`| FK-F2 | L1 | execute: family 2 real FKs for tf_users (19 rels, stem 2026_10_04_000820) | src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php + tests/MySql/TfUsersFamilyFkOnMysqlTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY (three files, nothing else)
1. `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php`
2. `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php`
3. `tests/MySql/TfUsersFamilyFkOnMysqlTest.php`

## Your family
Parent `tf_users`. 19 relations, all keying `(account_id, id)`. Same shape as family 1.

READ THESE FIRST, they are the templates:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the migration template.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template (each negative assertion ships with a control half).
- `tests/MySql/MySqlTestCase.php` and `tests/Concerns/RunsMysqlMigrations.php` — the MySQL harness.
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL gate template (untracked but on disk).

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **Verify the helper list by reading the migrations that call it — NOT by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** Widened parent + unwidened children = children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half** — the same operation through a path where the constraint is absent, required to behave differently.
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

## Steps
1. **Derive your own relation list** (do not trust the number above — D-010):
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_users$"`
   If it differs from 19, USE YOURS AND SAY SO. Another lane is concurrently changing what the gate reports, so a legitimate difference is possible.
2. Write the SQLite gate. **RED first** — confirm it fails for the RIGHT reason, naming the absent constraints.
3. Write the migration through the family's helper.
4. SQLite gate GREEN.
5. **PROVE IT BITES** — `mv` the migration out of `src/Laravel/Migrations/` to /tmp, confirm the gate goes RED naming the absent constraints, restore, confirm GREEN. Report both.
6. **MySQL acceptance is MANDATORY** — SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY):
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfUsersFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   It must show: a valid child row **lands**; an orphan **refused with MySQL driver error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**.
7. Report the anti-rot-gate delta: re-run step 1's pipeline and say how many of your relations disappeared.

## Constraints
- TDD; RED step not optional. Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.
- MySQL 8.4.11 on 127.0.0.1:3306; the scratch credential is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php`. **NEVER read `.env`, NEVER print a real credential.** Grants already include `CREATE, DROP ON *.*` — do not narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your migration IS under `src/Laravel/` so regex allowed, but prefer string functions and match existing migration style. `tests/` may use regex.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report. Long runs: `nohup … > /tmp/fk-f2.log 2>&1 &` and poll.
- An external error (429, dropped stream, timeout) is NEVER a stop condition — retry the SAME call with the SAME arguments about every 10 seconds, indefinitely.
- **NEVER `git add -A`, never `git commit`** — the integrator commits. Other lanes share this worktree.
- **NEVER edit** `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` — HELD BY THE INTEGRATOR. Report that your migration exists on disk.
- NEVER touch `src/Schema/Mirror/MirrorRelationPlan.php` or another lane's migration stem.
- Do not contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- You may spawn your own subagents for independent sub-slices (depth ≤ 5), each with disjoint files and the same rules.

## Return
Report: (a) your DERIVED relation list + count and whether it differed from 19; (b) migration approach + which helper each constraint went through; (c) SQLite RED-then-GREEN; (d) the bite-proof; (e) the MySQL gate output showing land / 1452 from `$e->errorInfo[1]` / control-half-lands; (f) the anti-rot-gate delta; (g) anything LEFT OUT with its mechanical reason; (h) `php -l` on all three files; (i) confirmation all three exist on disk.

I'll start with the mandatory first action: registering in the agent registry.

A prior `FK-F2` row exists (dead lane). Appending my own registration, then checking for residue.

Registered. No residue from the dead lane. Now let me explore the structure in parallel.

Now let me read the templates and derive my relation list in parallel.

The gate finished. Let me derive my relation list.
