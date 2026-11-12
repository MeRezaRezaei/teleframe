You are lane `FK-F1`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, branch `main`). Parent: teleframe-L0. Rung: EXECUTE. Plan: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1. Work-list: `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

## FIRST ACTION — before reading anything else
Append to the tail of `docs/agent-registry.md`:
`| FK-F1 | L1 | execute: family 1 real FKs for tf_stars_transactions (21 rels, stem 2026_10_04_000810) | src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY (three files, nothing else)
1. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php`
2. `tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php`
3. `tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php`

## Your family
Parent `tf_stars_transactions`. 21 relations, all keying `(account_id, id)`. The single largest family and the cheapest per relation: one shared helper, one join shape.

READ THESE FIRST, they are the templates:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the migration template.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template (note how each negative assertion ships with a control half).
- `tests/MySql/MySqlTestCase.php` and `tests/Concerns/RunsMysqlMigrations.php` — the MySQL harness.
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL gate template (it is untracked; another lane wrote it, it exists on disk — read it).

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so join columns and the on-delete rule stay derived from ONE place. A migration that transcribes a column list is a second copy of the schema and it drifts. **Verify the helper list by reading the migrations that call it — NOT by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason in the migration, and report it.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template.
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

## Steps
1. **Derive your own relation list** (do not trust the counts above — D-010, a hand-fixed instance proves the sweep was incomplete):
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_stars_transactions"`
   If it differs from 21, USE YOURS AND SAY SO. Another lane is concurrently changing what the gate reports (a leg-derivation fix), so your count may legitimately differ.
2. Write the SQLite gate `tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php`. **RED first** — confirm it fails for the RIGHT reason, naming the absent constraints.
3. Write the migration through the family's helper.
4. SQLite gate GREEN.
5. **PROVE IT BITES** — move the migration file out of `src/Laravel/Migrations/` (`mv` to /tmp), confirm the gate goes RED naming the absent constraints, restore, confirm GREEN. Report both.
6. **MySQL acceptance is MANDATORY** — SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY):
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   It must show: a valid child row **lands**; an orphan is **refused with MySQL driver error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. A family whose MySQL half is missing is NOT done.
7. Report the anti-rot gate delta: re-run step 1's pipeline and say how many of your relations disappeared from the gate's report.

## Constraints
- TDD; RED step not optional. Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test.
- MySQL 8.4.11 on 127.0.0.1:3306; the scratch credential is a committed loopback throwaway already in `tests/Concerns/RunsMysqlMigrations.php`. **NEVER read `.env`, NEVER print a real credential, never put a real credential anywhere.** Grants already include `CREATE, DROP ON *.*` — do not narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your migration IS under `src/Laravel/` so regex is allowed, but prefer string functions and match existing migration style. `tests/` may use regex.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, seconds right after the flags. Exit 124 is a NAMED failure you report, never a silent retry. Long runs: background with `nohup … > /tmp/<yourlane>.log 2>&1 &` and poll.
- An external error (429, dropped stream, provider timeout) is NEVER a stop condition — retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. A per-command timeout bounds ONE attempt, never the retry loop.
- **NEVER `git add -A`, never `git commit`** — the integrator commits. Other lanes share this worktree.
- **NEVER edit** `tests/Schema/MySqlDialPortabilityTest.php` (`CURATED_DIAL_COUNT`) or `tests/Schema/ShipDialGoldenTest.php` (`assertLessThanOrEqual`) — HELD BY THE INTEGRATOR, both pins move together after your migration is committed. Your migration adds 1 to the true count (42 → 43 for your family alone); the integrator moves the pins. Report that your migration exists on disk.
- NEVER touch `src/Schema/Mirror/MirrorRelationPlan.php` or any `src/Laravel/Migrations/2026_10_04_0008{20..90,10}_*` stem that is not yours — 9 lanes own disjoint stems.
- Do not contact Telegram, do not read `.env`, do not run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- You may spawn your own subagents for independent sub-slices (depth ≤ 5) — but each must own disjoint files and get the same timeout/zero-regex/no-git rules.

## Return
Report: (a) your DERIVED relation list and its count, and whether it differed from 21; (b) the migration's approach and which helper you routed each constraint through; (c) SQLite gate RED-then-GREEN evidence; (d) the bite-proof (migration moved out → red, restored → green); (e) the MySQL gate output showing land / 1452 from `$e->errorInfo[1]` / control-half-lands; (f) the anti-rot-gate delta; (g) any relation you had to LEAVE OUT and the mechanical reason; (h) `php -l` on all three files; (i) confirmation all three files exist on disk with their paths.

I'll start with the registration, then read the templates.

Registered. Now reading the templates and kicking off the relation-list derivation in parallel.
