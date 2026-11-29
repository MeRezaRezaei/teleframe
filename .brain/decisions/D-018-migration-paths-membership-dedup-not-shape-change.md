# D-018 — `migrationPaths()` is de-duplicated by MEMBERSHIP; the mixed shape is not changed

**Lane:** `MYSQL-HARNESS` (L1) · **Date:** 2026-10-05 · **Plan:** `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md`, Task 0.2

## The defect, measured

`UpdateIngestor::migrationPaths()` was:

```php
return array_merge([dirname(__DIR__, 2).'/Laravel/Migrations'], self::entityMigrationPaths());
```

Measured on this tree: `ls src/Laravel/Migrations/*.php | wc -l` → **42**, and BOTH files
`entityMigrationPaths()` names are already inside that directory:

- `2026_09_14_200030_create_tf_updates_tables.php`
- `2026_09_14_200031_create_tf_channel_participants_tables.php`

So the list named those two migrations **twice**. Laravel's `Migrator::getMigrationFiles()`
`keyBy`s the resolved file list by migration name, so a framework-driven consumer collapses the
duplicate silently. Every consumer that iterates the list **itself** does not, so it applied both
a second time and MySQL answered `SQLSTATE[42S01] … 1050 Table 'tf_updates' already exists`
(reproduced — see the RED run below). SQLite absorbs a repeated `CREATE TABLE IF NOT EXISTS`,
which is why the defect was invisible until a real MySQL lane existed.

## The alternatives

**A. Change the SHAPE** — resolve every entry to a concrete, unique, sorted *file* list at the
point of use, so `migrationPaths()` returns 42 file paths.
**REJECTED.** `tests/Ingest/UpdateIngestorTest.php:54-64` asserts `$paths[0]` with
`assertDirectoryExists()` and every remaining element with `assertFileExists()`, and each
consumer distinguishes the two shapes itself (`is_dir`). Returning only files breaks that
assertion and every `is_dir` branch. It also changes what the Postgres track is handed.

**B. Change the MEMBERSHIP** — carry an anchor only when the dial directory does not already
yield it. **CHOSEN.**
The shape is preserved (element 0 is still the directory; an off-dial anchor would still be a
file element after it, filename-sorted), `entityMigrationPaths()` is untouched for its other
callers, and every one of the 42 migrations still runs exactly once.

**C. Fix the consumers instead** (de-duplicate in each loop).
**REJECTED as the primary fix.** The consumers are not mine to edit, and the defect lives in the
one method all of them read: a future consumer that iterates the list would reintroduce the
double-apply silently. Fixing it once, at the source, is what makes the guard hold.

## Why the check is computed, not hardcoded

`isInside()` compares against `rtrim($dir, '/').'/'`, so it is directory-boundary safe
(`.../Migrations-extra` is not inside `.../Migrations`) and it is a plain string compare —
`src/Teleframe` is zero-regex (AGENTS.md). Moving an anchor back out of the dial directory makes
it reappear on the next call with no edit to this file, which is the property that matters: the
de-duplication cannot rot into a stale hardcoded list.

## Measured invariant (the guard)

```
migrationPaths() elements: 1
  [0] DIR  /…/src/Laravel/Migrations
resolved migration files: 42  distinct: 42
files in dial dir on disk: 42
set identical to directory: YES
any duplicate: NO
entityMigrationPaths() still returns: 2
```

## Prove-it-bites

Duplication re-introduced (`array_merge([$dial], $offDial, self::entityMigrationPaths())`):

```
Illuminate\Database\QueryException: SQLSTATE[42S01]: Base table or view already exists:
1050 Table 'tf_updates' already exists (Connection: mysql, …)
Tests: 3, Assertions: 70, Errors: 3.
```

Fix restored: no `1050`; the run then failed only on `1049 Unknown database
'teleframe_mysql_track'` — a SIBLING lane's `dropAndCreateMysqlDatabase()` racing the same
shared database name, not a defect in this change. See the report for the final state.

## A second defect found in the SAME method shape: the vacuous root-table list

`tests/MySql/CuratedDialMigratesOnMysqlTest::expectedRootTables()` used `glob($path)`. On the
**directory** entry `glob()` returns `[the directory itself]`, so `file_get_contents()` read a
directory and discovered nothing; only the two file entries were ever read. The caller then
loops that root list with `assertContains`, so the assertion was **vacuously green over 2 of the
dial's 42 migrations**. Fixed in the same edit: each entry is resolved by shape
(`is_dir($path) ? glob($path.'/*.php') : [$path]`) and de-duplicated.

`MySqlTestCase::migrationFilesAt()` already resolved both shapes correctly and is NOT mine to
edit — it is the correct pattern, and the docblock there now matches reality (42 files, not the
41 it claimed).

## The scratch grant must stay wide (measured, not assumed)

`SHOW GRANTS FOR CURRENT_USER()` as `teleframe_track` returns exactly:

```
GRANT CREATE, DROP ON *.* TO `teleframe_track`@`127.0.0.1`
GRANT ALL PRIVILEGES ON `teleframe_mysql_track`.* TO `teleframe_track`@`127.0.0.1`
```

Running the lane on a lane-unique database (`TELEFRAME_MYSQL_DATABASE=teleframe_harness_lane1`)
therefore fails with `1142 ALTER command denied … for table 'tl_user_bindings'`: the
`ALL PRIVILEGES` grant is scoped to `teleframe_mysql_track` alone, and a newly created database
inherits nothing from `CREATE, DROP ON *.*`. This is the measured reason the grant may not be
narrowed, and it is also why the default database name may not be changed.

## What would make this wrong

If a consumer needed the anchor paths to be listed **individually** even though they are inside
the dial directory — i.e. if applying only the directory ever stopped applying them. That is
checked directly by the invariant above (`set identical to directory: YES`), not assumed.