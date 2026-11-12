You are lane `MYSQL-HARNESS-REPAIR` (re-dispatch #1; a prior attempt stalled after registering), level **L1**, repo `/home/me/Documents/projects/teleframe`.

FIRST ACTION: append a row to `docs/agent-registry.md`: `| MYSQL-HARNESS-REPAIR | L1 | repair the red tests/MySql track (re-dispatch) | tests/MySql/MySqlTestCase.php + tests/Concerns/RunsMysqlMigrations.php | <UTC> | running |`

## GOAL
Phase 1 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md` is LANDED but RED. `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` → **Tests: 11, Assertions: 458, Errors: 10**. **Ten FK-family lanes are running concurrently and are BLOCKED on you** — their MySQL halves cannot pass until this is fixed. You are the highest-priority lane in the wave.

**You do NOT commit.** The integrator lane commits everything. Leave work in the tree; report exact paths.

## TWO MEASURED CAUSES — verify each yourself; if you find a different cause, fix that and report it

**Cause A — the dial is applied twice.** `UpdateIngestor::migrationPaths()` returns `[<dir>/src/Laravel/Migrations, <dir>/…/2026_09_14_200030_create_tf_updates_tables.php, <dir>/…/2026_09_14_200031_create_tf_channel_participants_tables.php]`. The two explicit FILES also live INSIDE the directory. `MySqlTestCase::migrationFilesAt()` correctly distinguishes dir-vs-file but does not DEDUPE, so those two run twice and MySQL raises `1050 Table 'tf_updates' already exists`. Fix: dedupe by **realpath** inside the migration loop — never by string prefix, never by re-globbing the directory (`migrationPaths()` is the single source of truth).

**Cause B — the scratch grant is database-scoped.** Measured: `SHOW GRANTS FOR 'teleframe_track'@'127.0.0.1'` → `GRANT CREATE, DROP ON *.*` + `GRANT ALL PRIVILEGES ON teleframe_mysql_track.*`. `dropAndCreateMysqlDatabase()` accepts any database name, and **ten concurrent lanes MUST each use their own** (`tf_fk_stars`, `tf_fk_users`, `tf_fk_channels`, `tf_fk_stargifts`, `tf_fk_bots`, `tf_fk_chanpart`, `tf_fk_dialfilt`, `tf_fk_chats`, `tf_fk_starsubs`, `tf_fk_misc`, plus `tf_peers`, `tf_b_residue`, `tf_ep`). With the current grant any other name raises `1142 ALTER command denied`. Fix: broaden with `sudo mysql -e "GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'"` — a **loopback-only throwaway scratch account on a test box whose sole purpose is this track** (see `.brain/decisions/D-014-mysql-track-scratch-password.md`); never replace it with a real credential. ALSO record the grant in the trait's docblock so the next lane does not rediscover it, and consider whether `dropAndCreateMysqlDatabase()` should **verify it can write to the database it just created** — a silent no-op there is exactly the vacuous-green this class exists to prevent.

## HARD RULES
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. `timeout -k 5 php -l f` makes timeout eat `-l` and exit 125. Exit 124 is a NAMED FAILURE.
- Scratch password is the throwaway committed in `tests/Concerns/RunsMysqlMigrations.php`. **Never read `.env`. Never print a session value or a real credential.** `sudo mysql` over socket; MySQL 8.4.11 on 127.0.0.1:3306.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.** `tests/` may use regex.
- **Do NOT commit, `git add`, `git stash`, `git checkout --`, or `git clean`** — twenty lanes share this worktree.
- **Do NOT touch:** the two dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012), any other lane's migration or test, `src/Schema/Mirror/**`, `tests/Ingest/**`.
- Never weaken an assertion or add `markTestSkipped` to reach green. If a test encodes a wrong expectation, fix the FIXTURE and record why in its docblock.

## VERIFY — ALL FIVE, with real output
1. `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql` → **OK, zero errors.** Paste the summary line.
2. **Control half must still bite:** `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest` must assert MySQL **1452** read from `$e->errorInfo[1]` (the DRIVER slot), with its `foreign_key_checks = 0` half proving the orphan lands when enforcement is off. If your fix made that vacuous, the fix is wrong.
3. **Prove the harness fails when it should:** move `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` to `/tmp/`, re-run step 1, confirm RED naming the absent constraints, move it back. Paste both. A gate that passes with the migration removed guards nothing.
4. **Skip behaviour:** `TELEFRAME_MYSQL_PORT=3999 …` must SKIP; `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_PORT=3999 …` must **FAIL, not skip** — a forced run that skips is the failure mode the trait exists to prevent.
5. **A per-lane database name must work** (this is what unblocks the other ten lanes): `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_harness_probe timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php` → OK. Then `sudo mysql -e "DROP DATABASE IF EXISTS tf_harness_probe"`.

## REPORT
- Exact root cause of each of the 10 errors, with the command that proved it.
- Every file edited/created (exact paths) and why.
- Verbatim final summary line, plus the control-half and migration-removal outputs.
- Whether you broadened the grant, and the EXACT SQL you ran.
- Anything contradicting this brief — say so plainly rather than working around it.

I'll start by registering myself, then measure the actual causes.
