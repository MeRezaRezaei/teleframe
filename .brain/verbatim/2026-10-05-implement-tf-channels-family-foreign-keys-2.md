You are lane `FK-F3`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, branch `main`). Parent: teleframe-L0. Rung: EXECUTE. Plan: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1. Work-list: `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

## FIRST ACTION — before reading anything else
Append to the tail of `docs/agent-registry.md`:
`| FK-F3 | L1 | execute: family 3 real FKs for tf_channels (18 rels, stem 2026_10_04_000830) | src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php + tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php + tests/MySql/TfChannelsFamilyFkOnMysqlTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY (three files, nothing else)
1. `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php`
2. `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php`
3. `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php`

## Your family
Parent `tf_channels`. 18 relations, all keying `(account_id, id)`.

READ THESE FIRST, they are the templates:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the migration template.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template (each negative assertion ships with a control half).
- `tests/MySql/MySqlTestCase.php` and `tests/Concerns/RunsMysqlMigrations.php` — the MySQL harness.
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL gate template (untracked but on disk).

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **Verify the helper list by reading the migrations that call it — NOT by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** Widened parent + unwidened children = children whose `id` resolves to no parent — a NEW inconsistency. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

## Steps
1. **Derive your own relation list** (do not trust the number above — D-010):
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_channels$"`
   If it differs from 18, USE YOURS AND SAY SO. Another lane is concurrently changing what the gate reports, so a legitimate difference is possible.
2. Write the SQLite gate. **RED first** — confirm it fails for the RIGHT reason, naming the absent constraints.
3. Write the migration through the family's helper.
4. SQLite gate GREEN.
5. **PROVE IT BITES** — `mv` the migration out to /tmp, confirm RED naming the absent constraints, restore, confirm GREEN. Report both.
6. **MySQL acceptance is MANDATORY** — SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY):
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChannelsFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   It must show: a valid child row **lands**; an orphan **refused with MySQL driver error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**.
7. Report the anti-rot-gate delta: how many of your relations disappeared.

## Constraints
- TDD; RED step not optional. Never weaken an assertion, never skip to reach green, never delete a test.
- MySQL 8.4.11 on 127.0.0.1:3306; the scratch credential is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php`. **NEVER read `.env`, NEVER print a real credential.** Grants already include `CREATE, DROP ON *.*` — do not narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your migration IS under `src/Laravel/` so regex allowed, but prefer string functions and match existing migration style.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report. Long runs: `nohup … > /tmp/fk-f3.log 2>&1 &` and poll.
- An external error is NEVER a stop condition — retry the SAME call with the SAME arguments about every 10 seconds, indefinitely.
- **NEVER `git add -A`, never `git commit`.** **NEVER edit** the two dial-pin tests or `docs/schema/mirror-relation-graph.md` — HELD BY THE INTEGRATOR.
- NEVER touch `src/Schema/Mirror/MirrorRelationPlan.php` or another lane's migration stem.
- Do not contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- You may spawn your own subagents for independent sub-slices (depth ≤ 5), each with disjoint files and the same rules.

## Return
Report: (a) derived relation list + count and whether it differed from 18; (b) migration approach + helper per constraint; (c) SQLite RED-then-GREEN; (d) the bite-proof; (e) MySQL land / 1452 from `$e->errorInfo[1]` / control-half-lands; (f) anti-rot-gate delta; (g) anything LEFT OUT with its mechanical reason; (h) `php -l` on all three; (i) confirmation all three exist on disk.

I'll start with the registration gate, then read the templates.

Now let me derive my relation list (D-010) and read the MySQL harness in parallel.
