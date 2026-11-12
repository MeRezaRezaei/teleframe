You are lane `FK-F5`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, branch `main`). Parent: teleframe-L0. Rung: EXECUTE. Plan: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` Task 1. Work-list: `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`.

## FIRST ACTION — before reading anything else
Append to the tail of `docs/agent-registry.md`:
`| FK-F5 | L1 | execute: family 5 real FKs for tf_bot_* (19 rels, stem 2026_10_04_000850) | src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY (three files, nothing else)
1. `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php`
2. `tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php`
3. `tests/MySql/TfBotFamilyFkOnMysqlTest.php`

## Your family
Five parents, 19 relations: `tf_bot_infos` (7), `tf_bot_inline_results` (6), `tf_bot_infos_description` (2), `tf_bot_apps` (2), `tf_attach_menu_bots` (2). FIVE parents in one migration.

READ THESE FIRST, they are the templates:
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the migration template.
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — the SQLite gate template (each negative assertion ships with a control half).
- `tests/MySql/MySqlTestCase.php`, `tests/Concerns/RunsMysqlMigrations.php`, `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL harness + gate template.

## FAMILY-5-SPECIFIC HAZARD — TWO JOIN SHAPES
- `(account_id, id)` for the `tf_bot_*` parents (`tf_bot_infos`, `tf_bot_inline_results`, `tf_bot_infos_description`, `tf_bot_apps`).
- `(account_id, bot_id)` for the two `tf_attach_menu_bots_*` children.
Route each through the helper that MATCHES its shape. **If no existing helper covers the `bot_id` shape, leave those two relations OUT with a recorded mechanical reason and report it** — do not hand-write a column list to force them in.

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). **Verify the helper list by reading the migrations that call it — NOT by trusting prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** Widened parent + unwidened children = children whose `id` resolves to no parent — a NEW inconsistency. If a relation cannot be constrained without a key change, LEAVE IT OUT, record the mechanical reason, report it.
3. **Every negative assertion ships with a control half.**
4. **Discover, do not transcribe.** Derive the relation list from the gate; never hand-write table names into the migration.

## Steps
1. **Derive your own relation list** (do not trust the numbers above — D-010):
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep -E "→ (tf_bot_infos|tf_bot_inline_results|tf_bot_infos_description|tf_bot_apps|tf_attach_menu_bots)$"`
   If it differs from 19, USE YOURS AND SAY SO. Another lane is concurrently changing what the gate reports.
2. Write the SQLite gate. **RED first** — confirm it fails for the RIGHT reason, naming the absent constraints.
3. Write the migration through the matching helper per join shape.
4. SQLite gate GREEN.
5. **PROVE IT BITES** — `mv` the migration out to /tmp, confirm RED naming the absent constraints, restore, confirm GREEN. Report both.
6. **MySQL acceptance is MANDATORY** — SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY):
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfBotFamilyFkOnMysqlTest.php 2>&1 | tail -30`
   It must show: a valid child row **lands**; an orphan **refused with MySQL driver error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. Cover at least one relation of EACH join shape in this test.
7. Report the anti-rot-gate delta.

## Constraints
- TDD; RED step not optional. Never weaken an assertion, never skip to reach green, never delete a test.
- MySQL 8.4.11 on 127.0.0.1:3306; scratch credential is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php`. **NEVER read `.env`, NEVER print a real credential.** Grants already include `CREATE, DROP ON *.*` — do not narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your migration IS under `src/Laravel/` so regex allowed, but prefer string functions and match existing migration style.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report. Long runs: `nohup … > /tmp/fk-f5.log 2>&1 &` and poll.
- An external error is NEVER a stop condition — retry the SAME call with the SAME arguments about every 10 seconds, indefinitely.
- **NEVER `git add -A`, never `git commit`.** **NEVER edit** the two dial-pin tests or `docs/schema/mirror-relation-graph.md` — HELD BY THE INTEGRATOR.
- NEVER touch `src/Schema/Mirror/MirrorRelationPlan.php` or another lane's migration stem.
- Do not contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- You may spawn your own subagents for independent sub-slices (depth ≤ 5), each with disjoint files and the same rules.

## Return
Report: (a) derived relation list + count and whether it differed from 19; (b) migration approach + which helper served each join shape, and what you did about the two `bot_id`-shaped relations if no helper covered them; (c) SQLite RED-then-GREEN; (d) the bite-proof; (e) MySQL land / 1452 from `$e->errorInfo[1]` / control-half-lands for BOTH join shapes; (f) anti-rot-gate delta; (g) anything LEFT OUT with its mechanical reason; (h) `php -l` on all three; (i) confirmation all three exist on disk.

Registered. Now deriving my own relation list.

19 relations confirmed. Now verifying the existing Blueprint helpers by reading migrations that call them.
