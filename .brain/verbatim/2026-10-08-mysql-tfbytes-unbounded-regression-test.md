You are an L3 child agent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY tree, other agents editing concurrently).

## HARD RULES (non-negotiable)
- NEVER `git add -A`, NEVER commit, NEVER revert/stash/checkout. Other agents are editing this tree right now.
- Touch ONLY the ONE new test file named below. NOTHING else. Another agent is concurrently creating the migration `src/Laravel/Migrations/2026_10_08_000200_widen_tf_bytes_columns_to_text.php` — do NOT create or edit it, and do NOT edit any migration.
- Every command bounded: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- ZERO regex: `preg_*()` banned in `src/Teleframe/*` and `src/Core/*`. Your file is `tests/` so preg is allowed, but you do not need it — use `str_repeat`, `str_repeat`/loop, and string functions.
- Do NOT touch generated artifacts.

## YOUR EXCLUSIVE FILE (the ONLY file you may create)
`tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`

Name it exactly that. It must NOT collide with any other agent's test file name.

## CONTEXT
Three curated migrations declare `string('bytes', 2048)`:
- `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php:68` → table `tf_documents_thumbs`
- `src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php:36` → table `tf_photos_sizes`
- `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php:56` → table `tf_sticker_sets_thumbs`

TL `bytes` is stored as lowercase hex from `bin2hex()` at `src/Schema/Mirror/MirrorFactDecomposer.php:717`. Hex is 2 ASCII chars per raw byte, so `VARCHAR(2048)` is a HARD CAP OF 1024 RAW BYTES. Overflow raises MySQL 1406/1265, and both are in `VALUE_NOT_STORABLE_MYSQL_CODES` at `src/Schema/Mirror/MirrorFactWriter.php:351` — so the row is SILENTLY SKIPPED. Data loss, no error.

A sibling agent is landing a migration `2026_10_08_000200_widen_tf_bytes_columns_to_text.php` that widens all three to unbounded `TEXT`.

**YOUR TEST MUST NOT DEPEND ON THAT MIGRATION EXISTING.** It runs against whatever dial is installed at the time (`migratedMysqlConnection()` executes `UpdateIngestor::migrationPaths()`). Write it so it proves the property on the columns as they stand, and describe the invariant in the docblock rather than depending on a file that may not be there yet.

## WHAT THE TEST MUST PROVE
A value LARGER than 1024 raw bytes persists INTACT into each of the three `bytes` columns, and reads back byte-identical.

Requirements:
1. Extend `MeRezaRezaei\Teleframe\Tests\MySql\MySqlTestCase` (read it first — `/home/me/Documents/projects/teleframe/tests/MySql/MySqlTestCase.php`). Use `migratedMysqlConnection()`.
2. For EACH of the three tables, write a row whose `bytes` is a hex string of MORE than 1024 raw bytes. Use a value whose length is unambiguous and not a power of two, e.g. 4096 raw bytes = 8192 hex chars, built from real varied bytes so a truncation in the MIDDLE would be detectable — do not use `str_repeat('ab', n)` alone as the only evidence, because truncation to an even boundary could survive it. Better: build a deterministic pseudo-random-but-reproducible byte string, e.g. `hash('sha256', 'seed', true)` repeated to length, or a loop appending `chr($i % 256)`. Then assert the FULL hex round-trips.
3. Assert the round trip exactly: insert, re-select, assert `strlen($readBack) === strlen($hex)` AND `$readBack === $hex`. Also assert the decoded byte count exceeds 1024 (so the test can never pass vacuously on a short value).
4. Satisfy the NOT NULL / FK requirements for each insert: read the table's other columns from `information_schema` before inserting, and insert the minimal conforming parent+child rows. The three tables have PK `['account_id','id','position']` and FK `['account_id','id']` to their parents (`tf_documents`, `tf_photos`, `tf_sticker_sets`). Read the actual parent table columns from information_schema and insert conforming parents. Note `bytes` itself may or may not have a default depending on how the sibling migration handles TEXT-and-default; write the insert so it supplies `bytes` explicitly, which works either way.
5. CLEAN UP: delete the rows you inserted in a `finally`/`tearDown` so you do not poison the shared process-memoised schema for other tests in this lane.

## CRITICAL — THIS NEEDS A MYSQL LANE, NOT SQLITE
Read `/home/me/Documents/projects/teleframe/tests/Concerns/RunsMysqlMigrations.php` for the env contract. **SQLite CANNOT prove this**: it does not enforce `VARCHAR(n)` length at all, so the test would be vacuously green on sqlite. Your class-level docblock MUST state this explicitly and say the proof requires the MySQL track. Look at how `MySqlTestCase`'s own docblock and `tests/Mirror/MirrorBytesColumnEncodingTest.php` state driver-specific limits, and match that register.

## MYSQL SETUP (already done on this host — but PER-LANE UNIQUE DB IS MANDATORY)
The MySQL user is granted already:
`GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'` with password `TrackLocal!2026`.
Defaults in `RunsMysqlMigrations`: host `127.0.0.1`, port `3306`, user `teleframe_track`, password `TrackLocal!2026`, database `teleframe_mysql_track`.

**You MUST use a PER-LANE unique database** — shared default names make concurrent lanes destroy each other's schema:
```
export TELEFRAME_MYSQL=1
export TELEFRAME_MYSQL_HOST=127.0.0.1
export TELEFRAME_MYSQL_PORT=3306
export TELEFRAME_MYSQL_USER=teleframe_track
export TELEFRAME_MYSQL_PASSWORD='TrackLocal!2026'
export TELEFRAME_MYSQL_DATABASE=tf_bytes_$RANDOM
```
Create that database first: `timeout -k 5 30 mysql -h 127.0.0.1 -u teleframe_track -p'TrackLocal!2026' -e "CREATE DATABASE tf_bytes_$RANDOM;"`

## RUN IT — AND REPORT THE REAL EXIT CODE
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 400 env TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_HOST=127.0.0.1 TELEFRAME_MYSQL_PORT=3306 TELEFRAME_MYSQL_USER=teleframe_track TELEFRAME_MYSQL_PASSWORD='TrackLocal!2026' TELEFRAME_MYSQL_DATABASE=<your unique db> vendor/bin/phpunit tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php
```
The full dial takes 100+ seconds (MEASURED: 102-107s for 53 migrations, `2026_10_04_000700` alone 38-43s), so a generous but BOUNDED timeout is correct. Never run unbounded.

**IF THE TEST FAILS BECAUSE THE SIBLING MIGRATION HAS NOT LANDED YET** (i.e. the columns are still `varchar(2048)` and your >1024-byte insert raises 1406) — that is an EXPECTED, MEANINGFUL outcome, not a failure of your test. In that case:
- Report the VERBATIM failure including the MySQL error code (1406 or 1265).
- That verbatim failure IS the proof the defect is real. Quote it.
- Then, to ALSO prove the post-fix behaviour, create a TEMPORARY copy of your migration set: apply `ALTER TABLE <t> MODIFY bytes TEXT NOT NULL` (measure the correct syntax — TEXT cannot have a literal `DEFAULT ('')`; MySQL 1101 forbids it) to your per-lane database, RE-RUN the test, and report that it passes. That demonstrates the test is a real discriminator, not a tautology.
- Make the test itself tolerant of BOTH states so it is a valid regression test either way: assert the round-trip invariant, and if the column is `varchar(n)` report the exact raw-byte ceiling measured on the engine. Do NOT make it silently skip when the column is bounded — that would make it a vacuous green. Decide and state clearly what the test asserts in each state.

## RETURN
1. Full path of your test file, and its test method names.
2. VERBATIM `information_schema` output for the three `bytes` columns (DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE, COLUMN_DEFAULT) in your per-lane db.
3. VERBATIM test run output WITH the exit code — for BOTH the pre-fix state and the post-fix state if you tested both.
4. The exact raw-byte value you used and its length.
5. Whether the test can pass vacuously — prove it cannot (show the value exceeds 1024 raw bytes in the output), or say honestly where it could.
6. Anything UNDETERMINED and what you inspected.

I'll start by reading the required context files.

Now I'll write the test.
