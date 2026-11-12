READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. NEVER write/edit any file. NEVER run `git add/commit/push/checkout/stash`. Other agents are editing this tree. NEVER connect to a database. NEVER run the full suite, `composer verify`, or `php artisan migrate`. Every command MUST have a timeout, e.g. `timeout -k 5 30 grep ...`. If (and only if) you run a test it must be ONE file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.

CHILD LEVEL: L2. You do EXACTLY this one slice and nothing else. Do not re-plan, do not widen into general schema auditing, do not spawn further subagents.

SLICE: **TIME-DEPENDENT FIXTURES + DATA-PRESERVING MIGRATION HAZARDS in the DB layer.**

A fixture bug was just fixed in `tests/Backup/` — a backup-history fixture used an ABSOLUTE date/time that aged out and took two CLI tests with it. Find that CLASS of problem across the database surface.

1. **Absolute date/time pinning.** Sweep for hardcoded absolute timestamps/dates that will decay: in `src/Laravel/Migrations/` (a migration with a hardcoded `->default('2026-01-01')` or a seeded date), in factories (`database/factories/`, `src/Schema/Generated/Factories/`, any `newFactory()`), and in DB-adjacent tests (`tests/Laravel/`, `tests/Schema/`, `tests/Pg/`). Look for:
   - hardcoded dates in a retention/expiry/GREATEST-AGE window (`diffInDays`, `subDays`, `now()->subDays(30)`, `Carbon::parse('2026-...')`) where the fixture's date is now in the past relative to real `now()` — this is the decaying class;
   - a fixture that will pass today and fail in N days/months;
   - timezone-dependent comparisons (a stored naive datetime compared against an app-timezone `now()`);
   - `Carbon::setTestNow` present in one test but the sibling test using a real clock against the same fixture;
   - leap-year / month-end / DST fixtures pinned to a specific past date.
   PROVE each: quote the fixture line AND the assertion/query line that consumes it, and state WHEN it starts failing.

2. **Data-preserving migration hazards** (a migration that succeeds on an EMPTY database and fails or corrupts on a POPULATED one — a first real host is already populated by the time these run):
   - `NOT NULL` column added with no `->default()` and no `->nullable()`;
   - `UNIQUE` index added to a column that may already hold duplicates;
   - a column narrowed / a type changed with `->change()`;
   - an FK added where orphans already exist;
   - a rename that is not guarded and where a previous `create`/`drop` pairing means rollback order breaks.
   Check the three ALTER migrations specifically: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`, `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`, `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`. Read each fully.

3. **Rollback integrity under real data.** For the same ALTER migrations plus the create migrations with multiple tables, does `down()` do the exact inverse IN AN ORDER THAT WORKS? A `down()` that drops a FK before the column it references, or drops a table that a later `dropColumn` needs, fails on `migrate:rollback`.

4. **Idempotence / double-run.** Is any migration safe to run twice (the deploy scripts may re-run)? Any `up()` that is not idempotent despite appearing guarded — e.g. a guard that checks `hasColumn` on table A but then alters table B, or a guard that returns early and therefore SKIPS a second, different change bundled in the same file.

5. **Test-suite shape for the DB layer:** which DB-specific test suites exist (`tests/Pg/` etc.), what do they cover, and is there a gap where a construct would pass CI (sqlite/mysql) but fail on the DB a first real host runs. Only report if you can name the specific gap.

Use `graphify query "<question>"` first where it helps (graphify-out/graph.json exists), then confirm with grep/read. PROVE every finding.

REPORT BACK, terse, exactly these sections:
- `TIME BOMBS` — the fixture, the consuming assertion, and WHEN it starts failing
- `CRITICAL` — data-preserving/rollback hazard with file:line, the exact construct, symptom on a populated DB, minimal fix, and whether it belongs in a GENERATOR
- `HIGH`
- `NUGGETS` — 3 one-liners
Say "none found" plainly where there is nothing. Do NOT manufacture findings. No praise.

I'll start with the graph query and a broad sweep in parallel.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, data-preserving migration hazards, rollback integrity, idempotence, and DB-specific test coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings in exactly: `TIME BOMBS`, `CRITICAL`, `HIGH`, `NUGGETS`.

## Important Details
- Never write/edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful (`graphify-out/graph.json` exists), then confirm with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include file:line, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Check all four listed ALTER migrations despite the prompt saying “three”: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`, `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`, `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`.
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete CI/host DB gaps.
- Say `none found` plainly where applicable; no praise or manufactured findings.

## Work State
### Completed
- Confirmed `graphify-out/` exists with `graph.json` and listed migrations under `src/Laravel/Migrations/`.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- No findings have yet been proven.

### Active
- Initial read-only investigation is in progress; no `graphify query` or substantive file reads have occurred yet.
- Need to trace DB fixtures from factories/migrations/tests to consuming assertions and identify concrete failure dates.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` commands for DB time fixtures, ALTER migrations, and DB-specific test coverage, each with a timeout.
2. Confirm results via read/grep of the named migrations, multi-table create migrations, factories, `newFactory()` implementations, and DB-adjacent tests; calculate exact decay dates and rollback/idempotence behavior.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all migrations, including ALTER and multi-table create migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: populated-DB and rollback audit.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: populated-DB and rollback audit.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: populated-DB and rollback audit.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: populated-DB and rollback audit.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific test coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include file:line, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Check all four ALTER migrations despite the prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete CI/host DB gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`, including all four ALTER migrations.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- No findings have yet been proven.

### Active
- Initial read-only investigation remains in progress.
- Need focused graph queries for fixtures, ALTER migrations, rollback/idempotence, and DB-specific coverage, followed by direct reads/greps of candidate files.

### Blocked
- `(none)`

## Next Move
1. Run focused timed `graphify query` commands for time fixtures, all four ALTER migrations, rollback/double-run behavior, and DB-specific test coverage.
2. Confirm candidates through grep/read of migrations, factories, `newFactory()` implementations, consuming assertions, and DB-adjacent tests; calculate exact decay dates and migration failure conditions.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: populated-DB, rollback, and idempotence audit.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific test coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include file:line, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Audit all four ALTER migrations despite the prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete CI/host DB gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`, including all four ALTER migrations.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- No findings have yet been proven.

### Active
- Read-only investigation remains in progress.
- Need focused graph queries and direct reads for fixtures, all four ALTER migrations, rollback/idempotence, and DB-specific coverage.

### Blocked
- The initial batched migration-read command did not execute because the `bash` arguments were malformed.
- Exact error: `Invalid input for tool bash: JSON parsing failed: Text: {"command": "timeout -k 5 30 sed -n '1,200p' src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php 2>&1". Error message: JSON Parse error: Expected '}'`

## Next Move
1. Retry focused timed reads of all four ALTER migrations with correctly formed arguments.
2. Run focused timed `graphify query` commands, then confirm candidates through grep/read of factories, `newFactory()` implementations, consuming assertions, and DB-adjacent tests.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: populated-DB, rollback, and idempotence audit.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: populated-DB, rollback, and idempotence audit.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll retry the reads with correct tool syntax, then run focused queries.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific test coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm candidates with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include `file:line`, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Audit all four ALTER migrations despite the prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete CI/host DB gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`, including all four ALTER migrations.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- Retried migration reads with correctly formed timed `bash` arguments; the previous malformed-JSON blocker is resolved.
- Fully read `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`:
  - `up()` uses `Schema::hasColumn('telegram_accounts', 'user_id')` before adding `bigInteger('user_id')->nullable()->after('type')`.
  - `down()` uses the same guard before dropping the column.
- Began inspecting `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`; output was truncated after the migration declaration began.
- Began inspecting `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`; output was truncated within explanatory comments before schema methods.
- No findings have yet been proven.

### Active
- Complete focused reads of all four ALTER migrations, including exact `up()`/`down()` behavior and cross-migration rollback ordering.
- Run focused timed graph queries, then confirm candidates through grep/read of factories, `newFactory()` implementations, consuming assertions, and DB-adjacent tests.
- Assess CI and host-DB coverage for SQLite, MySQL/MariaDB, and PostgreSQL-specific ALTER behavior.

### Blocked
- (none)

## Next Move
1. Read each remaining ALTER migration separately with short timed ranges so output is not truncated, especially `2026_09_24_000101`, `2026_09_26_000100`, and `2026_09_27_000100`.
2. Run focused timed `graphify query` commands for date fixtures and DB-specific migration tests, then inspect each candidate’s fixture, consuming assertion/query, clock behavior, and migration coverage.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: fully inspected populated-DB, rollback, and double-run behavior.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: partially inspected; complete `up()`/`down()` still required.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: partially inspected; complete schema and rollback behavior still required.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: focused read still required.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific test coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm candidates with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include `file:line`, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Audit all four ALTER migrations despite the prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete SQLite/MySQL/MariaDB/PostgreSQL coverage gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.
- No proven findings yet.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- Fully read `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`:
  - `up()` guards with `Schema::hasColumn('telegram_accounts', 'user_id')`.
  - Adds nullable `bigInteger('user_id')` after `type`.
  - `down()` repeats the guard before dropping it.
- Fully read `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`:
  - `up()` unconditionally adds nullable `string('peer_type', 16)`.
  - `down()` unconditionally drops `peer_type`.
  - Both directions lack `Schema::hasColumn()` double-run guards.
- Established that the earlier malformed migration-read command blocker is resolved; correctly formed timed reads now work.

### Active
- Complete focused, short-range reads of the schema methods in:
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Cross-check all four ALTER migrations for populated-DB behavior, rollback data loss/order, and double-run safety.
- Run focused timed graph queries, then confirm candidates through factories, `newFactory()` implementations, consuming assertions/queries, clock behavior, and DB-adjacent tests.
- Assess concrete CI/host-DB coverage for SQLite, MySQL/MariaDB, and PostgreSQL ALTER behavior.

### Blocked
- (none)

## Next Move
1. Read exact line ranges of `2026_09_26_000100` and `2026_09_27_000100` so comments do not truncate `up()`/`down()`.
2. Run focused timed `graphify query` commands for date fixtures and DB-specific migration tests, then inspect each candidate’s fixture, consuming assertion/query, and decay point.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: fully inspected populated-DB, rollback, and double-run behavior.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: fully inspected; both schema operations are unguarded.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: comments read; exact schema and rollback methods remain required.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: comments read; exact schema and rollback methods remain required.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm candidates with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include `file:line`, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Audit all four ALTER migrations despite the original prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete SQLite/MySQL/MariaDB/PostgreSQL coverage gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.
- No proven findings yet.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- Fully read `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`:
  - `up()` and `down()` guard with `Schema::hasColumn('telegram_accounts', 'user_id')`.
  - Adds nullable `bigInteger('user_id')` after `type`.
- Fully read `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`:
  - `up()` unconditionally adds nullable `string('peer_type', 16)`.
  - `down()` unconditionally drops `peer_type`.
  - Both directions lack `Schema::hasColumn()` double-run guards.
- Confirmed migration line counts: 106, 94, 36, and 41 respectively for the four ALTER migrations above.
- Earlier malformed migration-read command blocker is resolved; correctly formed timed reads work.

### Active
- Read exact schema methods in:
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Cross-check all four ALTER migrations for populated-DB behavior, rollback data loss/order, and double-run safety.
- Run focused timed graph queries, then confirm candidates through factories, `newFactory()` implementations, consuming assertions/queries, clock behavior, and DB-adjacent tests.
- Assess concrete CI/host-DB coverage for SQLite, MySQL/MariaDB, and PostgreSQL ALTER behavior.

### Blocked
- (none)

## Next Move
1. Read exact line ranges of `2026_09_26_000100` and `2026_09_27_000100` so comments do not truncate `up()`/`down()`.
2. Run focused timed `graphify query` commands for date fixtures and DB-specific migration tests, then inspect each candidate’s fixture, consuming assertion/query, and decay point.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: inspected populated-DB, rollback, and double-run behavior.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: inspected; both schema operations are unguarded.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: comments read; exact schema and rollback methods remain required.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: comments read; exact schema and rollback methods remain required.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write or edit files; never run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm candidates with grep/read.
- Every finding must quote the fixture and consuming assertion/query, state when decay begins, and include `file:line`, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- Audit all four ALTER migrations despite the original prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and concrete SQLite/MySQL/MariaDB/PostgreSQL coverage gaps.
- State `none found` plainly where applicable; no praise or manufactured findings.
- No proven findings yet.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists and contains 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran `timeout -k 5 60 graphify query "database factories that set timestamps or date columns in test fixtures" 2>&1 | head -80`.
- Graph query found 374 nodes but was truncated after 55 due to its approximately 2,000-token budget; surfaced:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- Fully read `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`:
  - `up()` and `down()` guard with `Schema::hasColumn('telegram_accounts', 'user_id')`.
  - Adds nullable `bigInteger('user_id')` after `type`.
- Fully read `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`:
  - `up()` unconditionally adds nullable `string('peer_type', 16)`.
  - `down()` unconditionally drops `peer_type`.
  - Both directions lack `Schema::hasColumn()` double-run guards.
- Read leading comments from `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`:
  - Provenance belongs on the tenant binding row because it survives user/Telegram deletion.
  - `passport_fields` is intended to contain allow-listed SecureValueType names only, never verified values.
  - `TlUserBinding::recordPassportProvenance()` is the stated allow-list enforcement point.
- Read leading comments from `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`:
  - Nullable `revoked_at` is intended as a monotone revocation marker, not a status enum.
  - It stores no session, key ID, or RPC error text.
  - `TeleframeClient::resolveVaultAccount` is intended to reject revoked accounts on read.
- Confirmed migration line counts of 106, 94, 36, and 41 respectively.
- Earlier malformed migration-read blocker is resolved; correctly formed timed reads work.

### Active
- Read exact numbered line ranges containing `up()`/`down()` in:
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- The latest `sed` reads consumed the tool-output budget in long comments, so exact schema and rollback methods remain unverified.
- Cross-check all four ALTER migrations for populated-DB behavior, rollback data loss/order, and double-run safety.
- Run focused timed graph queries, then confirm candidates through factories, `newFactory()` implementations, consuming assertions/queries, clock behavior, and DB-adjacent tests.
- Assess concrete CI/host-DB coverage for SQLite, MySQL/MariaDB, and PostgreSQL ALTER behavior.

### Blocked
- (none)

## Next Move
1. Read narrow numbered ranges near the ends of the two remaining migrations, e.g. `timeout -k 5 20 sh -c "nl -ba <file> | tail -30"`, to capture exact `up()`/`down()` without truncating comments.
2. Run focused timed `graphify query` commands for date fixtures and DB-specific migration tests, then inspect each candidate’s fixture, consuming assertion/query, and decay point.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: inspected populated-DB, rollback, and double-run behavior.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: inspected; both schema operations are unguarded.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: intent comments inspected; exact schema and rollback methods remain required.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: intent comments inspected; exact schema and rollback methods remain required.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: graph-identified database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: graph-identified nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: graph-identified timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: graph-identified base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: graph-identified date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 audit of time-dependent DB fixtures, migration safety, rollback integrity, idempotence, and DB-specific coverage in `/home/me/Documents/projects/teleframe`.
- Report only proven findings under exactly `TIME BOMBS`, `CRITICAL`, `HIGH`, and `NUGGETS`.

## Important Details
- Never write/edit files or run `git add/commit/push/checkout/stash`; never connect to a database.
- Never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- If testing, run exactly one file: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not re-plan, widen scope, or spawn subagents.
- Use `graphify query "<question>"` first where useful; confirm candidates with grep/read.
- Audit all four ALTER migrations despite the original prompt saying “three”:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Audit absolute dates, real-clock comparisons, timezone mismatches, missing/frozen clocks, month-end/leap-year/DST fixtures, populated-DB ALTER hazards, rollback order, double-run safety, and SQLite/MySQL/MariaDB/PostgreSQL coverage.
- Each finding must quote the fixture and consuming assertion/query, state when decay begins, include `file:line`, symptom, minimal fix, and whether it belongs in a `GENERATOR`.
- State `none found` plainly where applicable; no praise or manufactured findings.
- No proven findings yet.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Listed 29 migrations under `src/Laravel/Migrations/`.
- Ran `timeout -k 5 30 grep -rnE "(setTestNow|travelTo|travel\\(|freezeTime)" tests/ src/`; no output.
- Ran an initial timed `graphify` query for database factories setting timestamps/date columns; surfaced fixture candidates including:
  - `tests/Store/Backup/DatabaseTargetTest.php`
  - `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
  - `tests/Teleframe/StoreVaultDaemonCoverageTest.php`
  - `src/Schema/Mirror/MirrorTableResolver.php`
  - `src/Teleframe/Store/Backup/DatabaseTarget.php`
  - `src/Teleframe/Mirror/Models/TfUpdate.php`
  - `bin/standalone-smoke.php`
- Inspected `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`:
  - `up()` and `down()` guard with `Schema::hasColumn('telegram_accounts', 'user_id')`.
  - Adds nullable `bigInteger('user_id')` after `type`.
- Inspected `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`:
  - `up()` unconditionally adds nullable `string('peer_type', 16)`.
  - `down()` unconditionally drops `peer_type`.
  - Both directions lack `Schema::hasColumn()` double-run guards.
- Inspected `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`:
  - `passport_fields` stores allow-listed `SecureValueType` names only, never decrypted values.
  - Nullable fields mean no Passport login/no Telegram-authenticated identity.
  - `up()` checks and independently adds nullable `string('passport_fields', 255)` and nullable `timestamp('passport_verified_at')`.
  - `down()` guards on table existence, filters to existing columns, and drops them together, supporting partial-state rollback and double-run safety.
  - `TlUserBinding::recordPassportProvenance()` remains the stated allow-list enforcement point.
- Inspected `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`:
  - Nullable `revoked_at` is a monotone revocation marker, not a status enum.
  - `up()` returns if the column exists, then adds nullable `timestamp('revoked_at')->after('dc_id')`.
  - `down()` guards on table and column existence before dropping `revoked_at`.
  - `TeleframeClient::resolveVaultAccount` is intended to reject revoked accounts on read.
- Resolved the earlier truncated migration-read issue by using narrow timed `tail` reads.

### Active
- Cross-check the four ALTER migrations for populated-DB behavior, rollback data loss/order, portability, and double-run safety.
- Sweep `database/factories/` and `src/Schema/Generated/Factories/` for date/time fixtures.
- For each candidate, inspect its factory/`newFactory()` implementation, consuming assertion/query, real-clock behavior, timezone, and exact decay point.
- Assess concrete CI/host-DB coverage for SQLite, MySQL/MariaDB, and PostgreSQL ALTER behavior.
- Decide whether the unguarded `peer_type` migration is a proven reportable issue after checking execution and test coverage.

### Blocked
- (none)

## Next Move
1. Run focused timed queries such as `timeout -k 5 60 graphify query "absolute dates or real-clock comparisons in database test fixtures"` and `timeout -k 5 60 graphify query "SQLite MySQL MariaDB PostgreSQL migration coverage"`.
2. Confirm candidates through timed grep/read of factories, consuming tests, clock behavior, CI database matrices, and the four migration files.

## Relevant Files
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.
- `src/Laravel/Migrations/`: all 29 migrations, including create and ALTER migrations.
- `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: guarded nullable ALTER migration.
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`: unguarded ALTER/drop migration.
- `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`: Passport provenance schema and guarded rollback.
- `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`: revocation timestamp schema and guarded rollback.
- `database/factories/`, `src/Schema/Generated/Factories/`: factory fixture sweep.
- `tests/Store/Backup/DatabaseTargetTest.php`: database fixture/assertion candidate.
- `tests/Ingest/Concerns/HasNestedUpdateFixtures.php`: nested fixture candidate.
- `tests/Teleframe/StoreVaultDaemonCoverageTest.php`: timestamp/date candidate.
- `src/Schema/Mirror/MirrorTableResolver.php`: base-column fixture logic.
- `src/Teleframe/Store/Backup/DatabaseTarget.php`: database target behavior candidate.
- `src/Teleframe/Mirror/Models/TfUpdate.php`: real-clock/date comparison candidate.
- `bin/standalone-smoke.php`: date-setting candidate.
- `tests/Laravel/`, `tests/Schema/`, `tests/Pg/`, `tests/Backup/`: DB-adjacent fixture and coverage sweep.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
