You are lane `MYSQL-HARNESS` at **level L1** in the Teleframe repo (`/home/me/Documents/projects/teleframe`, branch `main`). You own ONE goal end to end. Do NOT expand into another lane's files, do NOT re-decide the goal.

**FIRST ACTION, before anything else:** append a row to `docs/agent-registry.md`: agent id `MYSQL-HARNESS`, level L1, rung execute, parent `teleframe-L0`, artifact `src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php`, start + first-action timestamps.

**OPERATING RULES (non-negotiable):**
1. Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds immediately after the flags.
2. NEVER `git add -A`, NEVER `git commit`. The integrator commits.
3. NEVER touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` — HELD by the integrator.
4. NEVER regenerate `docs/schema/mirror-relation-graph.md`.
5. Never read `.env`. Never print a real credential. The MySQL scratch password is a committed loopback throwaway, already in `tests/Concerns/RunsMysqlMigrations.php` (default `TrackLocal!2026`, user `teleframe_track`, db `teleframe_mysql_track`, host `127.0.0.1`, port `3306`). That is the one to use.
6. Long runs (>5 min) → GitLab CI via `glab` (host `gitlab.pubg-sell.ir`), never a blocking terminal.
7. On any external error (429, dropped stream, timeout): RETRY the same call about every 10s. Never stop for a transport error.

## THE DEFECT (already MEASURED by the integrator — do not re-derive)

`src/Teleframe/Ingest/UpdateIngestor::migrationPaths()` (line ~227) returns:

```php
return array_merge(
    [dirname(__DIR__, 2).'/Laravel/Migrations'],   // the DIRECTORY
    self::entityMigrationPaths(),                 // TWO FILES INSIDE THAT SAME DIRECTORY
);
```

and `entityMigrationPaths()` (line ~213) returns:
- `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`

Both already live inside the directory the first element names — VERIFIED with `ls`. So any consumer that iterates `migrationPaths()` and globs each entry applies those two migrations TWICE. On MySQL/InnoDB the second apply fails with **`1050 Table already exists`**; on SQLite it is silently absorbed by `CREATE TABLE IF NOT EXISTS`-style guards or the table check, which is exactly why nobody noticed.

This blocks EVERY MySQL lane: 10 FK-family lanes need to prove their constraints on real InnoDB and cannot.

## YOUR GOAL

Make `tests/MySql` actually run the shipped dial on real MySQL 8.4.11, so the error-1452 proof works.

1. **Reproduce it.** Run the dial migration test and capture the exact failure:
   `cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php 2>&1 | tail -40`
   NOTE: this takes more than 120s. Run it in the BACKGROUND writing to a file and poll the file, e.g. `nohup ... > /tmp/mysqlharness.log 2>&1 &` then `sleep 30; tail -5 /tmp/mysqlharness.log`. Do not block a terminal on it.
   Report the real error text verbatim.

2. **Fix the duplication at the source, not in the test.** The cleanest fix is to make `migrationPaths()` return a de-duplicated, deterministic set — the directory glob plus any explicitly-named files, with each FILE appearing exactly once, sorted by filename so apply order is stable. `entityMigrationPaths()` must KEEP existing (other callers may use it) but `migrationPaths()` must not double-count.
   **Constraint:** `migrationPaths()` is the single source of the migration set used by the ingest seam AND the Postgres track (`tests/Concerns/RunsPostgresMigrations.php`). Your change must not alter WHICH migrations run, only remove the duplicate application. Prove that: assert the de-duplicated list still contains all 42 files currently in `src/Laravel/Migrations/`.

3. **Verify the Postgres lane still works** (it consumes the same method):
   `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20` — it is default-SKIP unless `TELEFRAME_PG=1`; report whether it ran or skipped, honestly.

4. **Verify the whole MySQL track goes green:**
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -40` (background + poll as above).

5. **Prove your fix bites** — the gate must be able to fail. Re-introduce the duplication deliberately (temporarily append the two file paths a second time), confirm the MySQL dial test goes red with `1050`, then restore your fix and confirm green. Report both outputs. A fix that cannot be shown to fail guards nothing.

6. Also check whether the other measured harness defect still exists: the scratch grant. The integrator verified `GRANT CREATE, DROP ON *.*` IS present for `teleframe_track@127.0.0.1` (via `sudo mysql -e "SHOW GRANTS FOR 'teleframe_track'@'127.0.0.1';"`), so per-lane `TELEFRAME_MYSQL_DATABASE` should now work. PROVE it by running one MySQL test with a per-lane database override, e.g.:
   `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php 2>&1 | tail -20`
   If it fails with `1142 ALTER command denied`, report it — do NOT fix grants by weakening anything.

7. Do NOT commit. Report back: the exact reproduction error, the diff you made, the before/after test output proving it bites, and the final `tests/MySql` summary line.

Report findings, not a request for instructions.

I'll start with the registration gate.

Registered. Now let me inspect the defect source.

Confirmed: 42 files, both entity anchors inside the dir. Starting the reproduction in the background now.

Background job launched. While it runs, let me read the MySQL harness concern.
