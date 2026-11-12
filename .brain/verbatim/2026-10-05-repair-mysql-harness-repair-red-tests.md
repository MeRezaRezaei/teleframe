You are lane `MYSQL-HARNESS-REPAIR`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| MYSQL-HARNESS-REPAIR | L1 | repair the red tests/MySql track | tests/MySql/MySqlTestCase.php + tests/Concerns/RunsMysqlMigrations.php | <UTC timestamp> | running |`

## THE GOAL
Phase 1 of the plan (`docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`, Task 1.1/1.2) is LANDED but RED. `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` reports **Tests: 11, Assertions: 458, Errors: 10**. Every other lane in this wave depends on this track being green, so you go FIRST. Your output is work in the tree. You do NOT commit — the orchestrator's integrator lane commits everything at the end.

## THE TWO MEASURED CAUSES (verify each yourself before fixing; if you find a different cause, fix that and report it)

**Cause A — the dial is applied twice.** `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor::migrationPaths()` returns `[<dir>/src/Laravel/Migrations, <dir>/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php, <dir>/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php]`. The two explicit FILES also live INSIDE the directory. `tests/MySql/MySqlTestCase::migrationFilesAt()` correctly distinguishes dir-vs-file but does not DEDUPE, so those two migrations run twice and MySQL raises `1050 Table 'tf_updates' already exists`. Fix: dedupe by realpath inside the migration loop (never by string prefix — never re-glob the directory, `migrationPaths()` is the single source of truth).

**Cause B — the scratch grant is database-scoped.** `SHOW GRANTS FOR 'teleframe_track'@'127.0.0.1'` returns `GRANT CREATE, DROP ON *.*` + `GRANT ALL PRIVILEGES ON teleframe_mysql_track.*`. `RunsMysqlMigrations::dropAndCreateMysqlDatabase()` accepts an arbitrary database name, and every parallel FK-family lane in this wave MUST use its own `TELEFRAME_MYSQL_DATABASE` (tf_fk1..tf_fk9, tf_peers, tf_conv, tf_ep…) or they will drop each other's schema. With the current grant, any other database name raises `1142 ALTER command denied`. Fix: broaden the grant with `sudo mysql -e "GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'"` — this is a **loopback-only throwaway scratch account on a test box whose sole purpose is this track** (see `.brain/decisions/D-014-mysql-track-scratch-password.md`), it is not a production credential, and it must never be replaced by a real one. ALSO record the grant in the trait's docblock so the next lane does not rediscover it, and consider whether `dropAndCreateMysqlDatabase()` should *verify* it can actually write to the database it just created (a silent no-op there is exactly the vacuous-green this class exists to prevent).

## HARD RULES
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. `timeout -k 5 php -l f` makes timeout eat `-l` and exit 125.
- The MySQL scratch password is the throwaway committed in `tests/Concerns/RunsMysqlMigrations.php` (`TrackLocal!2026`). Never read `.env`. Never print a session value or any real credential. `sudo mysql` works over the socket; MySQL 8.4.11 answers on 127.0.0.1:3306.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex.
- Do NOT commit. Do NOT `git add`. Leave your edits in the working tree and report the exact paths.
- Do NOT touch: `tests/Schema/MySqlDialPortabilityTest.php` and `tests/Schema/ShipDialGoldenTest.php` (the two dial pins — single-file hot spot, integrator lane owns them), `docs/schema/mirror-relation-graph.md` (generated, D-012: never regenerate from a dirty tree), and any other lane's migration or test files.
- Do not add a `tests/MySql/` file outside the two you own, and do not weaken an existing assertion to reach green. If a MySQL-track test encodes a wrong expectation, fix the FIXTURE and record why in its docblock.

## VERIFY (both must be true before you report done)
1. `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql` → `OK`, zero errors. Paste the final summary line verbatim.
2. The control half must still bite: `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest` must assert MySQL error **1452** read from `$e->errorInfo[1]` (the driver slot), with its `foreign_key_checks = 0` control half proving the orphan lands when enforcement is off. If your fix made any of that vacuous, the fix is wrong.
3. Prove the harness fails when it should: temporarily move `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` to `/tmp/`, re-run `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql`, confirm it goes RED naming the absent constraints, then move the file back. Paste both outputs. A gate that passes with the migration removed guards nothing.
4. Prove the track still SKIPS cleanly when MySQL is absent: `TELEFRAME_MYSQL_PORT=3999 timeout -k 10 120 vendor/bin/phpunit --no-coverage tests/MySql` must skip; and `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_PORT=3999 ...` must FAIL, not skip. A forced run that skips is the failure mode the trait exists to prevent.
5. Prove a per-lane database name works: `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_harness_probe timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php` → OK. Then `sudo mysql -e "DROP DATABASE IF EXISTS tf_harness_probe"`.

## REPORT BACK
- The exact root cause of each of the 10 errors, with the command that proved it.
- Every file you edited or created (exact paths) and why.
- The verbatim final `Tests:/OK` line for tests/MySql, plus the control-half and migration-removal outputs.
- Whether you needed to broaden the MySQL grant, and the exact SQL you ran.
- Anything you found that contradicts this task description — say so plainly rather than working around it.

I'll start with the registration, as instructed.

Registered. Now let me reproduce the red track and read the two files I own.
