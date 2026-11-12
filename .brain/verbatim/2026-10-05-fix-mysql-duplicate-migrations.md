You are lane `MYSQL-HARNESS`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, git branch `main`). Parent: teleframe-L0 (orchestrator). Rung: EXECUTE (plan `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md`, Task 0.2).

## FIRST ACTION — before reading anything else
Append a registry line to the tail of `docs/agent-registry.md`:
`| MYSQL-HARNESS | L1 | execute: fix UpdateIngestor::migrationPaths duplicate-migration defect | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php | teleframe-L0 | <iso timestamp> | <iso timestamp> |`
Do this before any research or thinking out loud. Then work.

## You own EXCLUSIVELY (do not touch anything else)
- `src/Teleframe/Ingest/UpdateIngestor.php` (modify)
- `tests/Concerns/RunsMysqlMigrations.php` (modify only if needed)
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php` (modify/write the gate)

Other lanes share this worktree. NEVER run `git add -A` or `git commit`. NEVER edit dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`) or `docs/schema/mirror-relation-graph.md` — the integrator owns those. NEVER touch `src/Schema/Mirror/*` — another lane owns it.

## The defect (measured, not guessed)
`src/Teleframe/Ingest/UpdateIngestor.php` around line 227:
```php
return array_merge(
    [dirname(__DIR__, 2).'/Laravel/Migrations'],   // the DIRECTORY (42 files)
    self::entityMigrationPaths(),                // returns TWO FILES that ALSO live inside that directory
);
```
`entityMigrationPaths()` (line ~213) returns `2026_09_14_200030_create_tf_updates_tables.php` and `2026_09_14_200031_create_tf_channel_participants_tables.php`. Both already live inside the directory the first element names (verify with `ls`). A consumer that iterates the returned list and globs each entry applies those two TWICE → MySQL error `1050 Table already exists`. SQLite absorbs the duplicate silently, which is why it went unnoticed.

## Steps (TDD — the RED step is not optional)
1. Reproduce and capture the exact error:
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php 2>&1 | tail -40`
   If it exceeds ~120s, background it: `nohup … > /tmp/mysqlharness.log 2>&1 &` then poll the log. Expect `1050 Table already exists`.
2. Fix `migrationPaths()`: de-duplicate and sort by filename so each migration file appears EXACTLY ONCE. It must NOT change WHICH migrations run — the Postgres track consumes the same method. KEEP `entityMigrationPaths()` itself intact (other callers use it).
3. Assert the SET is unchanged: all 42 curated migration files must still be present in the resolved list. Add that assertion to the gate.
4. PROVE IT BITES: temporarily re-introduce the duplication, confirm the dial test goes RED with `1050`, restore the fix, confirm GREEN. Report BOTH results verbatim in your final answer.
5. Whole track green: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -40`
6. Postgres lane unaffected (same method): `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20` — report ran-vs-skipped honestly.
7. Per-lane database still works (proves the wide grant must stay):
   `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php 2>&1 | tail -20`
   Note: another lane may have just created that probe DB; if it errors because it exists, drop and recreate it rather than narrowing anything.

## Constraints
- MySQL 8.4.11 answers on 127.0.0.1:3306. The scratch credential is a committed loopback throwaway in `tests/Concerns/RunsMysqlMigrations.php`. NEVER read `.env`, NEVER print a real credential, NEVER put a real credential anywhere. Grants already include `CREATE, DROP ON *.*` — DO NOT narrow them.
- ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `UpdateIngestor.php` is under `src/Teleframe/` → STRICTLY ZERO-REGEX. Use `sort()` / string functions. `preg_*()` is banned and phpstan enforces it.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry.
- An external error (429, dropped stream, timeout) is NEVER a stop condition — retry the same call with the same arguments about every 10 seconds, indefinitely.
- Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.
- Every number you publish is measured in this task, with the command, in the test file's own docblock.

## Return
Report: (a) the exact RED error text captured in step 1, (b) the diff you made, (c) the RED-with-duplication-reintroduced result AND the GREEN-after-restore result, (d) final counts for `tests/MySql` and `tests/Pg`, (e) `php -l` result on both modified files. Be honest about anything you could not make green.

I'll start with the registry line as instructed.

Registered. Now reading the defect site and the gate.

Confirmed: both entity files live inside the directory. Now reading the contracts that depend on the mixed shape.

Now the gate + the two tests that document the mixed shape (I must not break tests I don't own).

MySQL 8.4 is live. Running the RED step now (backgrounded, bounded at 900s).
