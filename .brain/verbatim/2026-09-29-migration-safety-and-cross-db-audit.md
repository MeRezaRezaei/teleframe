READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. NEVER write/edit any file. NEVER run `git add/commit/push/checkout/stash`. Other agents are editing this tree. NEVER connect to a database. NEVER run the full suite, `composer verify`, or `php artisan migrate`. Every command MUST have a timeout, e.g. `timeout -k 5 30 grep ...`.

CHILD LEVEL: L2. You do EXACTLY this one slice and nothing else. Do not re-plan, do not widen scope into models or factories, do not spawn further subagents.

SLICE: MIGRATION SAFETY + CROSS-DB in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` (28 files) plus the generator that emits them (`src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, `src/Schema/Generator/Model/*`).

CONTEXT YOU NEED (already established, do not re-derive):
- The project supports MySQL AND PostgreSQL (CI job `TELEFRAME_PG=1`) AND SQLite (host install uses stock sqlite).
- 25 of the 28 migrations have NO `hasTable`/`hasColumn` guard. The 3 that do: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`, `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`.
- `MigrationGenerator::ddlUsers()` (and possibly others) emits `$table->jsonb('tl_data')` — verify whether `jsonb` reaches the SHIPPED migration files or only the full generated set. `Blueprint::jsonb()` is Postgres-only and is a no-op/undefined on MySQL and SQLite in most Laravel versions.
- Ship-dial set is produced by `SchemaRegenerator::shipMigrations()`; `APP_OWNED_MIGRATIONS` lists 6 hand-authored migrations it never purges. `CodeWriter::BANNER` contains `GENERATED — do not edit`.
- `unsignedBigInteger` appears widely; `->index()` too.

YOUR QUESTIONS — answer each with `file:line` + the exact quoted line:
1. Is `jsonb` (or any other Postgres-only Blueprint method) present in any file under `src/Laravel/Migrations/`? If yes, that CRITICAL: it breaks MySQL and SQLite. If it only lives in the generator and never reaches ship, say so and name the exact builder method + line. Either way name the GENERATOR location where a fix belongs.
2. Any `->after()` anywhere in the migrations or the generator? (MySQL-only; a hard error on SQLite/Postgres.)
3. Every `Schema::create(...)` in `up()` — is it `Schema::hasTable()`-guarded? Is it re-runnable? List which create-migrations lack a guard (the 25 above are candidates) and say whether that is actually a defect (Laravel only runs a migration once, so an unguarded create is normally fine) or a real risk (e.g. a migration that is BOTH a create AND an alter, or one that the app is told to re-run).
4. Does every `down()` exactly reverse its `up()`? Look specifically for `up()` adding a column that `down()` does not drop, `down()` dropping a table/column not created by `up()`, and multi-step `down()` where a later `dropTable` would fail if an earlier one already cascaded.
5. Any migration that would FAIL on a database that already has data: adding a NOT NULL column with no default to a populated table, adding a UNIQUE column/index to a table with possible duplicates, or shrinking a column. Quote the line.
6. Any index on a string column longer than 191 chars without an explicit length limit (MySQL utf8mb4 "Specified key was too long" / 3072-byte limit)? List every `$table->string('x', N)->index()` or `->unique()` where N is missing or > 191, and compute the byte cost roughly. Also list string columns with NO index that are used in a `where()` in `src/Laravel/**`, `src/Teleframe/**`, `src/Schema/**` (only for the top hot paths: ingest, mirror writes, update routing).
7. Any FK / `foreign()` / `constrained()` / `cascadeOnDelete` construct: MySQL-only name-length limit (max 64 chars for identifiers/constraint names) is a real MySQL failure — check for long generated FK/index names. Also `unsignedBigInteger` vs signed `bigInteger` mismatch between a column and its FK (MySQL strict mode errors on FK type mismatch; Postgres errors too).
8. Any `->change()` (requires doctrine/dbal, not installed by default → fatal), `->enum()`, `->fullText()`, raw `DB::statement` with MySQL syntax, `ENGINE=`, `CHARSET=`, `AUTO_INCREMENT` literals, or `unsigned()` in a shipped migration.
9. Are the SHIPPED migrations in `src/Laravel/Migrations/` byte-identical to what the generator produces? Check the `GENERATED` banner presence: which files carry it, which hand-authored files do not, and whether any file in the ship dir is a STALE generated artifact (banner but namespace NOT on the ship dial) that the purge would leave behind.
10. SQLite specifics: any composite primary key > 1 column, or any column type SQLite cannot handle; also `dropColumn` on a populated SQLite table needs doctrine/dbal in older Laravel — check if any `down()` uses `dropColumn` and whether that would break `migrate:rollback` on SQLite.

Use `graphify query "<question>"` first where it helps (graphify-out/graph.json exists), then confirm with grep/read. PROVE every finding.

REPORT BACK, terse, exactly these sections:
- `CRITICAL` — file:line, exact construct, which database it breaks on, minimal fix, and whether the fix belongs in the GENERATOR (name it) or the hand-authored migration
- `CROSS-DB` — a table: construct | file:line | affected DB
- `HIGH`
- `NUGGETS` — 3 one-liners
Say "none found" plainly where there is nothing. Do NOT manufacture findings. No praise.

I'll start by orienting in the repo and the two directories in scope.

## Objective
- Perform a read-only migration-safety and cross-database audit of the 28 shipped migrations plus their generators in `/home/me/Documents/projects/teleframe`.
- Answer all 10 audit questions with proven `file:line` references and exact quoted lines, then report only under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Never write/edit files; never run `git add/commit/push/checkout/stash`; never connect to a database; never run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Scope is strictly migration safety plus generator files: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, and `src/Schema/Generator/Model/*`; do not inspect unrelated models/factories or spawn subagents.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- 25 of 28 migrations reportedly lack `hasTable`/`hasColumn` guards. Guarded files: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`, `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`.
- Required checks: shipped/generator `jsonb` or other PostgreSQL-only methods; `after()`; guarded/re-runnable creates; exact `up()`/`down()` reversal; populated-table failures; long string indexes and hot-path unindexed filters; FK/identifier/type issues; `change()`, `enum()`, `fullText()`, raw DB SQL, engine/charset/auto-increment literals, `unsigned()`; generator/ship byte identity, banners, stale artifacts; SQLite composite keys/types and `dropColumn` rollback behavior.
- Use `graphify query "<question>"` first where useful (`graphify-out/graph.json` exists), then confirm with grep/read.
- `SchemaRegenerator::shipMigrations()` defines the ship set; `APP_OWNED_MIGRATIONS` lists six hand-authored migrations excluded from purge; `CodeWriter::BANNER` is `GENERATED — do not edit`.

## Work State
### Completed
- Confirmed the migration directory contains 28 files and listed all filenames.
- Confirmed generator directories exist: `src/Schema/Generator/` and `src/Schema/Generator/Model/`.
- No files were modified and no database, Git, or test-suite commands were run.

### Active
- Detailed source inspection has not begun; no audit findings have been established.
- Investigation must now trace generator methods, compare generated output with shipped migrations, and inspect cross-database/index/FK/SQLite cases.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, then use timeout-bounded grep/sed/nl or equivalent to inspect all 28 migrations and the named generator files; record exact line numbers and quoted constructs.
2. Trace hot-path string filters, verify generated/shipped parity and purge behavior, then produce the exact four-section report without manufacturing findings.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 28 shipped migration files under audit.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: emits migration DDL, including the reported `ddlUsers()`/`jsonb()` path.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `shipMigrations()`, ship-set selection, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: generator model logic in scope.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated-file banner and writer behavior.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available knowledge graph for focused queries.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`, `/home/me/Documents/projects/teleframe/src/Teleframe/**`, `/home/me/Documents/projects/teleframe/src/Schema/**`: hot-path filter tracing for unindexed string columns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only migration-safety and cross-database audit of the shipped migrations and in-scope generators in `/home/me/Documents/projects/teleframe`.
- Answer all 10 audit questions with verified `file:line` references and exact quoted lines, reporting only under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Latest migration listing contains 29 files, despite the earlier inventory claim of 28; reconcile the count and any related guard ratio before final findings.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Never modify files; never run Git write commands, connect to a database, run `php artisan migrate`, the full test suite, or `composer verify`.
- Every shell command must be timeout-bounded, e.g. `timeout -k 5 30 ...`.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, and `src/Schema/Generator/Model/*`.
- Do not inspect unrelated models/factories or spawn subagents.
- Earlier inventory reported 25 migrations without `hasTable`/`hasColumn` guards; guarded files were:
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Required checks include PostgreSQL-only methods such as `jsonb`, `after()`, create reversibility/re-runnability, exact `up()`/`down()` reversal, populated-table failures, long string indexes, unindexed hot-path filters, FK/identifier/type issues, `change()`, `enum()`, `fullText()`, raw SQL, engine/charset/auto-increment literals, `unsigned()`, generated/shipped byte identity, stale artifacts, and SQLite composite keys/types and `dropColumn` rollback behavior.
- Use `graphify query "<question>"` first where useful; confirm results with grep/read.
- `SchemaRegenerator::shipMigrations()` defines the ship set; `APP_OWNED_MIGRATIONS` identifies six hand-authored migrations excluded from purge; `CodeWriter::BANNER` is `GENERATED — do not edit`.

## Work State
### Completed
- Ran the timeout-bounded inventory command from `/home/me/Documents/projects/teleframe`:
  - `timeout -k 5 30 ls -1 src/Laravel/Migrations/ | cat`
  - `timeout -k 5 30 ls -1 src/Schema/Generator/ src/Schema/Generator/Model/ | cat`
- Migration inventory output contains 29 migration entries.
- Confirmed generator files/directories exist, including `MigrationGenerator.php`, `SchemaRegenerator.php`, `CodeWriter.php`, and `Model/` classes.
- No files were modified; no database, Git, or test-suite commands were run.

### Active
- Detailed source inspection and audit findings are not yet established.
- Investigation still needs to trace generator methods, compare generated output with shipped migrations, inspect cross-database behavior, and verify hot-path indexing.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, followed by timeout-bounded `grep`/`sed`/`nl` inspection of all 29 migrations and the named generator files; record exact line numbers and quoted constructs.
2. Verify generator/shipped parity and purge behavior, then complete cross-database, FK/type, index, populated-table, and SQLite checks before producing the four-section report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: shipped migration set under audit.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: emits migration DDL, including the reported `ddlUsers()`/`jsonb()` path.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `shipMigrations()`, ship-set selection, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: in-scope generator model logic.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated-file banner and writer behavior.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available knowledge graph for focused queries.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`, `/home/me/Documents/projects/teleframe/src/Teleframe/**`, `/home/me/Documents/projects/teleframe/src/Schema/**`: hot-path filter tracing for unindexed string columns.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the audit. Starting with a parallel evidence sweep (read-only, timeout-bounded).

## Objective
- Complete a read-only migration-safety and cross-database audit of the shipped migrations and in-scope generators.
- Answer the 10 audit areas with verified `file:line` evidence and quoted lines under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Corrected migration count: 29 files, not 28.
- Only 3 of 29 migrations contain `hasTable`, `hasColumn`, or `hasIndex`; 26 have no matching guard.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Never modify files; run Git write commands, connect to a database, run `php artisan migrate`, run the full test suite, or run `composer verify`.
- Every shell command must be timeout-bounded, e.g. `timeout -k 5 30 ...`.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, and `src/Schema/Generator/Model/*`.
- Do not inspect unrelated models/factories or spawn subagents; use direct parallel read-only commands.
- Use `graphify query "<question>"` first where useful, then confirm with `rg`/`nl`/`sed`.
- Audit areas: guards/idempotency, reversibility and exact `up()`/`down()` parity, populated-table safety, cross-DB syntax, long string indexes, hot-path filters, FK/identifier/type issues, SQLite composite keys/types and `dropColumn` rollback, generator/shipped parity and purge behavior, and raw/non-reversible SQL.
- The exact verbatim wording of the original 10 questions is unavailable; findings are mapped to the ten required audit areas above.

## Work State
### Completed
- Ran timeout-bounded inventory and confirmed 29 migration files plus all named generator files/directories.
- Confirmed `MigrationGenerator.php` has 390 lines.
- Guard scan found matches only in:
  - `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — 3 matches.
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — 6 matches.
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — 4 matches.
- Hazard scan found `DB::raw("('')")` defaults in `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`, including lines 52–62, 64, 66, 71, and later occurrences.
- Preliminary drop scan found `Schema::dropIfExists()` usage, including:
  - `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:40`
  - `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:200-201`
  - `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:39-46`
- Confirmed generated-file handling:
  - `src/Schema/Generator/CodeWriter.php:10` defines `BANNER` as `// GENERATED — do not edit; run artisan teleframe:regenerate`.
  - `src/Schema/Generator/SchemaRegenerator.php:174` defines `APP_OWNED_MIGRATIONS`.
  - `src/Schema/Generator/SchemaRegenerator.php:187` defines `GENERATED_BANNER` as `GENERATED — do not edit`.
  - `shipMigrations()` is defined at line 206 and invoked at line 149.
  - Purge classification branches at lines 226–234 preserve app-owned files and leave unmatched generated files with a warning.
- No files were modified; no database, Git-write, migration, full-suite, or Composer verification commands were run.

### Active
- Capturing complete, non-truncated source evidence for all 29 migrations and in-scope generators.
- Verifying exact reversal/re-runnability, populated-table failure modes, cross-DB constructs, long indexes, hot-path filter coverage, FK/type behavior, and SQLite behavior.
- Comparing generator output byte-for-byte with shipped migrations.
- Inspecting `APP_OWNED_MIGRATIONS`, generated/shipped selection, and stale-artifact handling in detail.
- Tracing in-scope model generator logic and relevant hot-path filters.

### Blocked
- The exact original text of the 10 audit questions is unavailable; the audit is proceeding against the reconstructed ten areas above.

## Next Move
1. Run focused `graphify query` searches, then timeout-bounded `nl -ba`/`sed`/`rg` inspection to capture exact line references and quoted DDL from all in-scope files.
2. Complete generated-versus-shipped, purge, cross-database, indexing, hot-path, FK/type, and SQLite comparisons, then produce the four-section findings report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations under audit.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: emits migration DDL and database-specific definitions.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: ship-set selection, `APP_OWNED_MIGRATIONS`, and selective purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated migration banner and file serialization.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: in-scope generated model/type logic.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`: relevant hot-path query/filter tracing.
- `/home/me/Documents/projects/teleframe/src/Teleframe/**`: relevant model relationships and persistence paths.
- `/home/me/Documents/projects/teleframe/src/Schema/**`: schema definitions and generated consumers.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available knowledge graph for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only migration-safety and cross-database audit of all shipped migrations and in-scope generators.
- Produce verified `file:line` evidence under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`, covering the ten reconstructed audit areas.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Corrected migration count: 29 files.
- Only 3 of 29 migrations contain `hasTable`, `hasColumn`, or `hasIndex`; 26 have no matching guard.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Read-only audit only: do not modify files, run Git write commands, connect to a database, run `php artisan migrate`, run the full test suite, or run `composer verify`.
- Every shell command must be timeout-bounded, e.g. `timeout -k 5 30 ...`.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, and `src/Schema/Generator/Model/*`.
- Do not inspect unrelated models/factories or spawn subagents; use direct parallel read-only commands.
- Use `graphify query "<question>"` first where useful, then confirm with `rg`/`nl`/`sed`.
- Audit areas: guards/idempotency; exact `up()`/`down()` parity; populated-table safety; cross-DB syntax; long string indexes; hot-path filters; FK/identifier/type issues; SQLite composite keys/types and `dropColumn` rollback; generator/shipped parity and purge behavior; raw/non-reversible SQL.
- The exact wording of the original ten questions is unavailable; findings are mapped to the reconstructed areas above.

## Work State
### Completed
- Inventoried all 29 files under `src/Laravel/Migrations/`.
- Verified generator sizes:
  - `src/Schema/Generator/MigrationGenerator.php`: 390 lines.
  - `src/Schema/Generator/SchemaRegenerator.php`: 435 lines.
  - `src/Schema/Generator/CodeWriter.php`: 39 lines.
- Verified `src/Schema/Generator/Model/` contains `TlConstructor.php`, `TlMethod.php`, `TlParam.php`, `TlScheme.php`, and `TlType.php`.
- Guard matches occur only in:
  - `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — 3 matches.
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — 6 matches.
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — 4 matches.
- Found `DB::raw("('')")` defaults in `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`, including lines 52–62, 64, 66, 71, and later occurrences.
- Found preliminary `Schema::dropIfExists()` usage in:
  - `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:40`
  - `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:200-201`
  - `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:39-46`
- Confirmed generated-file handling:
  - `src/Schema/Generator/CodeWriter.php:10` defines `BANNER` as `// GENERATED — do not edit; run artisan teleframe:regenerate`.
  - `src/Schema/Generator/SchemaRegenerator.php:174` defines `APP_OWNED_MIGRATIONS`.
  - `src/Schema/Generator/SchemaRegenerator.php:187` defines `GENERATED_BANNER` as `GENERATED — do not edit`.
  - `shipMigrations()` is defined at line 206 and invoked at line 149.
  - Purge branches at lines 226–234 preserve app-owned files and leave unmatched generated files with a warning.
- No files were modified and no prohibited database, Git-write, migration, full-suite, or Composer verification commands were run.

### Active
- Capturing complete, non-truncated source evidence for all 29 migrations and in-scope generators.
- Verifying exact reversal/re-runnability, populated-table failure modes, cross-DB constructs, long indexes, hot-path filter coverage, FK/type behavior, and SQLite behavior.
- Comparing generator output with shipped migrations.
- Inspecting `APP_OWNED_MIGRATIONS`, generated/shipped selection, and stale-artifact handling in detail.
- Tracing in-scope model generator logic and relevant hot-path filters.

### Blocked
- The exact original text of the ten audit questions is unavailable; the audit is proceeding against the reconstructed ten areas.

## Next Move
1. Run focused `graphify query` searches, followed by timeout-bounded `nl -ba`/`sed`/`rg`, to capture exact line references and quoted DDL.
2. Complete generated-versus-shipped, purge, cross-database, indexing, hot-path, FK/type, and SQLite comparisons, then produce the four-section findings report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations under audit.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: emits migration DDL and database-specific definitions.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: ship-set selection, `APP_OWNED_MIGRATIONS`, and selective purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated migration banner and file serialization.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: in-scope generated model/type logic.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`: relevant hot-path query/filter tracing.
- `/home/me/Documents/projects/teleframe/src/Teleframe/**`: relevant model relationships and persistence paths.
- `/home/me/Documents/projects/teleframe/src/Schema/**`: schema definitions and generated consumers.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: knowledge graph for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only migration-safety and cross-database audit of 29 shipped migrations and in-scope generators.
- Produce verified `file:line` evidence under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, `src/Schema/Generator/CodeWriter.php`, `src/Schema/Generator/Model/*`, and relevant consumers under `src/Laravel/**`, `src/Teleframe/**`, and `src/Schema/**`.
- Read-only only: do not modify files, use Git write commands, connect to a database, run migrations, run the full test suite, or run `composer verify`.
- Use timeout-bounded commands such as `timeout -k 5 30 ...`.
- Do not spawn subagents; use direct parallel read-only commands.
- Use `graphify query "<question>"` where useful, then confirm with `rg`, `nl`, or `sed`.
- Audit areas: guards/idempotency, exact `up()`/`down()` parity, populated-table safety, cross-DB syntax, long string indexes, hot-path filters, FK/identifier/type issues, SQLite composite keys/types and `dropColumn` rollback, generator/shipped parity, purge behavior, and raw/non-reversible SQL.
- The exact original wording of the ten questions is unavailable; findings use the reconstructed areas above.

## Work State
### Completed
- Inventoried all 29 files under `src/Laravel/Migrations/`.
- Verified generator sizes:
  - `src/Schema/Generator/MigrationGenerator.php`: 390 lines.
  - `src/Schema/Generator/SchemaRegenerator.php`: 435 lines.
  - `src/Schema/Generator/CodeWriter.php`: 39 lines.
- Verified `src/Schema/Generator/Model/` contains `TlConstructor.php`, `TlMethod.php`, `TlParam.php`, `TlScheme.php`, and `TlType.php`.
- Confirmed only 3 of 29 migrations contain `hasTable`, `hasColumn`, or `hasIndex`; 26 have no matching guard:
  - `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — 3 matches.
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — 6 matches.
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — 4 matches.
- Found `DB::raw("('')")` defaults in `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`, including lines 52–62, 64, 66, 71, and later occurrences.
- Found preliminary `Schema::dropIfExists()` usage in:
  - `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:40`
  - `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:200-201`
  - `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:39-46`
- Verified generated-file behavior:
  - `src/Schema/Generator/CodeWriter.php:10` defines `BANNER` as `// GENERATED — do not edit; run artisan teleframe:regenerate`.
  - `src/Schema/Generator/SchemaRegenerator.php:174` defines `APP_OWNED_MIGRATIONS`.
  - `src/Schema/Generator/SchemaRegenerator.php:187` defines `GENERATED_BANNER` as `GENERATED — do not edit`.
  - `shipMigrations()` is defined at line 206 and invoked at line 149.
  - Purge branches at lines 226–234 preserve app-owned files and leave unmatched generated files with a warning.
- Began batched `nl -ba` review of migrations 1–10, 11–20, and 21–29.
- Captured full outputs for the first two batches at:
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`
- Verified `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php:13-17` lists its covered domains and defers account FK wiring; lines 24–33 create `tf_folders` with composite primary key `['account_id', 'id']`.
- Verified `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:54-83` explicitly creates and reverses four business/stars table groups, dropping children before parents.
- No files were modified and no prohibited database, Git-write, migration, full-suite, or Composer verification commands were run.

### Active
- Capturing complete, non-truncated source evidence for all 29 migrations and in-scope generators.
- Verifying exact reversal/re-runnability, populated-table failure modes, cross-DB constructs, long indexes, hot-path filter coverage, FK/type behavior, and SQLite behavior.
- Comparing generator output with shipped migrations.
- Inspecting `APP_OWNED_MIGRATIONS`, generated/shipped selection, and stale-artifact handling in detail.
- Tracing in-scope model generator logic and relevant hot-path filters.
- Preparing the final four-section findings report.

### Blocked
- The exact original text of the ten audit questions is unavailable.
- The third source batch and portions of the first two displayed outputs were truncated; focused line-range reads or the saved output files are required for complete evidence.

## Next Move
1. Run focused timeout-bounded `nl -ba`/`sed`/`rg` reads, supplemented by `graphify query`, to obtain exact DDL and generator line references.
2. Complete cross-database, SQLite, indexing, hot-path, FK/type, generator parity, purge, and rollback comparisons, then report under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations under audit.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: deferred FK wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: raw string defaults and drop behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: stars/business domain and reversal order.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: misc domains and composite key.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration DDL and database-specific definitions.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: ship-set selection, `APP_OWNED_MIGRATIONS`, and selective purge.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated banner and serialization.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: generated model/type logic.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`: relevant hot-path query/filter tracing.
- `/home/me/Documents/projects/teleframe/src/Teleframe/**`: model relationships and persistence paths.
- `/home/me/Documents/projects/teleframe/src/Schema/**`: schema definitions and generated consumers.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: codebase knowledge graph.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`: saved migrations 1–10 output.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`: saved migrations 11–20 output.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only migration-safety and cross-database audit of 29 shipped migrations and in-scope generators.
- Produce verified `file:line` findings under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, `src/Schema/Generator/CodeWriter.php`, `src/Schema/Generator/Model/*`, and relevant consumers under `src/Laravel/**`, `src/Teleframe/**`, and `src/Schema/**`.
- Read-only only: do not modify files, use Git write commands, connect to a database, run migrations, run the full test suite, or run `composer verify`.
- Do not spawn subagents; use direct parallel read-only commands with timeout bounds such as `timeout -k 5 30 ...`.
- Use `graphify query "<question>"` where useful, then confirm findings with `rg`, `nl`, or `sed`.
- Audit areas: guards/idempotency, exact `up()`/`down()` parity, populated-table safety, cross-DB syntax, long string indexes, hot-path filters, FK/identifier/type issues, SQLite composite keys/types and `dropColumn` rollback, generator/shipped parity, purge behavior, and raw/non-reversible SQL.
- The exact original wording of the ten questions is unavailable; findings use the reconstructed areas above.

## Work State
### Completed
- Inventoried all 29 migrations under `src/Laravel/Migrations/`, dated `2026_09_08_000100` through `2026_09_27_000100`.
- Verified repository probe succeeded:
  - `graphify-out/graph.json` exists and is 35,066,446 bytes.
  - `graphify` is available at `/home/me/.local/bin/graphify`.
  - `get_goal` returned `No active goal`.
- Verified generator sizes:
  - `src/Schema/Generator/MigrationGenerator.php`: 390 lines.
  - `src/Schema/Generator/SchemaRegenerator.php`: 435 lines.
  - `src/Schema/Generator/CodeWriter.php`: 39 lines.
- Verified `src/Schema/Generator/Model/` contains `TlConstructor.php`, `TlMethod.php`, `TlParam.php`, `TlScheme.php`, and `TlType.php`.
- Confirmed only 3 of 29 migrations contain `hasTable`, `hasColumn`, or `hasIndex`; 26 have no matching guard:
  - `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — 3 matches.
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — 6 matches.
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — 4 matches.
- Found `DB::raw("('')")` defaults in `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_table.php`, including lines 52–62, 64, 66, 71, and later occurrences.
- Found preliminary `Schema::dropIfExists()` usage in:
  - `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:40`
  - `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:200-201`
  - `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:39-46`
- Verified generated-file behavior:
  - `src/Schema/Generator/CodeWriter.php:10` defines `BANNER` as `// GENERATED — do not edit; run artisan teleframe:regenerate`.
  - `src/Schema/Generator/SchemaRegenerator.php:174` defines `APP_OWNED_MIGRATIONS`.
  - `src/Schema/Generator/SchemaRegenerator.php:187` defines `GENERATED_BANNER` as `GENERATED — do not edit`.
  - `shipMigrations()` is defined at line 206 and invoked at line 149.
  - Purge branches at lines 226–234 preserve app-owned files and leave unmatched generated files with a warning.
- Captured migrations 1–20 outputs in:
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`
- Verified `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php:13-17` lists covered domains and defers account FK wiring; lines 24–33 create `tf_folders` with composite primary key `['account_id', 'id']`.
- Verified `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:54-83` creates and reverses four business/stars table groups, dropping children before parents.
- No files were modified and no prohibited database, Git-write, migration, full-suite, or Composer verification commands were run.

### Active
- Capturing complete, non-truncated source evidence for all 29 migrations and in-scope generators.
- Verifying exact reversal/re-runnability, populated-table failure modes, cross-DB constructs, long indexes, hot-path filter coverage, FK/type behavior, and SQLite behavior.
- Comparing generator output with shipped migrations.
- Inspecting `APP_OWNED_MIGRATIONS`, generated/shipped selection, and stale-artifact handling in detail.
- Tracing model generator logic and relevant hot-path filters.
- Preparing the final four-section findings report.

### Blocked
- The exact original text of the ten audit questions is unavailable.
- The migrations 21–29 source batch and portions of the displayed migrations 1–20 outputs were truncated; focused line-range reads or the saved output files are required for complete evidence.

## Next Move
1. Run focused timeout-bounded `nl -ba`, `sed`, and `rg` reads, supplemented by `graphify query`, to obtain exact DDL and generator line references.
2. Complete cross-database, SQLite, indexing, hot-path, FK/type, generator parity, purge, and rollback comparisons, then report under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations under audit.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: deferred FK wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: raw string defaults and drop behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: stars/business domain and reversal order.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: misc domains and composite key.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration DDL and database-specific definitions.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: ship-set selection, `APP_OWNED_MIGRATIONS`, and selective purge.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated banner and serialization.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: generated model/type logic.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`: relevant hot-path query/filter tracing.
- `/home/me/Documents/projects/teleframe/src/Teleframe/**`: model relationships and persistence paths.
- `/home/me/Documents/projects/teleframe/src/Schema/**`: schema definitions and generated consumers.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: codebase knowledge graph.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`: saved migrations 1–10 output.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`: saved migrations 11–20 output.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue the audit by gathering the remaining migration source evidence.

## Objective
- Complete a read-only migration-safety and cross-database audit of 29 shipped migrations and in-scope generators.
- Produce verified `file:line` findings under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`.
- Supported databases: MySQL, PostgreSQL (`TELEFRAME_PG=1`), and SQLite.
- Scope: `src/Laravel/Migrations/`, `src/Schema/Generator/MigrationGenerator.php`, `src/Schema/Generator/SchemaRegenerator.php`, `src/Schema/Generator/CodeWriter.php`, `src/Schema/Generator/Model/*`, and relevant consumers under `src/Laravel/**`, `src/Teleframe/**`, and `src/Schema/**`.
- Read-only only: do not modify files, use Git write commands, connect to a database, run migrations, run the full test suite, or run `composer verify`.
- Do not spawn subagents; use direct parallel read-only commands with timeout bounds such as `timeout -k 5 30 ...`.
- Use `graphify query "<question>"` where useful, then confirm findings with `rg`, `nl`, or `sed`.
- Audit areas: guards/idempotency, exact `up()`/`down()` parity, populated-table safety, cross-DB syntax, long string indexes, hot-path filters, FK/identifier/type issues, SQLite composite keys/types and `dropColumn` rollback, generator/shipped parity, purge behavior, and raw/non-reversible SQL.
- The exact original wording of the ten audit questions is unavailable; findings use the reconstructed areas above.

## Work State
### Completed
- Inventoried all 29 migrations under `src/Laravel/Migrations/`, dated `2026_09_08_000100` through `2026_09_27_000100`.
- Confirmed repository probe:
  - `graphify-out/graph.json` exists and is 35,066,446 bytes.
  - `graphify` is available at `/home/me/.local/bin/graphify`.
  - `get_goal` returned `No active goal`.
- Verified generator sizes:
  - `src/Schema/Generator/MigrationGenerator.php`: 390 lines.
  - `src/Schema/Generator/SchemaRegenerator.php`: 435 lines.
  - `src/Schema/Generator/CodeWriter.php`: 39 lines.
- Verified `src/Schema/Generator/Model/` contains `TlConstructor.php`, `TlMethod.php`, `TlParam.php`, `TlScheme.php`, and `TlType.php`.
- Confirmed only 3 of 29 migrations contain `hasTable`, `hasColumn`, or `hasIndex`; 26 have no matching guard:
  - `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — 3 matches.
  - `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — 6 matches.
  - `src/Laravel/Migrations/2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — 4 matches.
- Verified `src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php:25-37` creates:
  - `id`
  - nullable `user_type`, `user_id`, and `account_id`
  - `tl_user_id`
  - `contact_lost` defaulting to `false`
  - timestamps
  - unique `['tl_user_id', 'account_id']`
  - index `['user_type', 'user_id']`
- Verified its comments at `src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php:10-19` define an intentionally unconstrained nullable Laravel-user morph keyed on stable Telegram identity and surviving Laravel user deletion.
- Found `DB::raw("('')")` defaults in `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_table.php`, including lines 52–62, 64, 66, 71, and later occurrences.
- Found preliminary `Schema::dropIfExists()` usage in:
  - `src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php:40`
  - `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_table.php:200-201`
  - `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:39-46`
- Verified generated-file behavior:
  - `src/Schema/Generator/CodeWriter.php:10` defines `BANNER` as `// GENERATED — do not edit; run artisan teleframe:regenerate`.
  - `src/Schema/Generator/SchemaRegenerator.php:174` defines `APP_OWNED_MIGRATIONS`.
  - `src/Schema/Generator/SchemaRegenerator.php:187` defines `GENERATED_BANNER` as `GENERATED — do not edit`.
  - `shipMigrations()` is defined at line 206 and invoked at line 149.
  - Purge branches at lines 226–234 preserve app-owned files and leave unmatched generated files with a warning.
- Captured migrations 1–20 outputs in:
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`
  - `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`
- Verified `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php:13-17` lists covered domains and defers account FK wiring; lines 24–33 create `tf_folders` with composite primary key `['account_id', 'id']`.
- Verified `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:54-83` creates and reverses four business/stars table groups, dropping children before parents.
- No files were modified and no prohibited database, Git-write, migration, full-suite, or Composer verification commands were run.

### Active
- Gathering complete, non-truncated DDL evidence for all 29 migrations and in-scope generators.
- Verifying exact reversal/re-runnability, populated-table failure modes, cross-DB constructs, long indexes, hot-path filter coverage, FK/type behavior, and SQLite behavior.
- Comparing generator output with shipped migrations.
- Inspecting `APP_OWNED_MIGRATIONS`, generated/shipped selection, and stale-artifact handling in detail.
- Tracing model generator logic and relevant hot-path filters.
- Preparing the final four-section findings report.

### Blocked
- The exact original text of the ten audit questions is unavailable.
- A combined first-400-line migration read was truncated after the first migration; migrations 21–29 and portions of migrations 1–20 still require focused line-range reads or use of the saved output files.

## Next Move
1. Run focused timeout-bounded `nl -ba`, `sed`, and `rg` reads, supplemented by `graphify query`, to obtain exact DDL and generator line references.
2. Complete cross-database, SQLite, indexing, hot-path, FK/type, generator parity, purge, and rollback comparisons, then report under `CRITICAL`, `CROSS-DB`, `HIGH`, and `NUGGETS`.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations under audit.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php`: verified binding schema and lifecycle intent.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: deferred FK wiring.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_table.php`: raw string defaults and drop behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: stars/business domain and reversal order.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: misc domains and composite key.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration DDL and database-specific definitions.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: ship-set selection, `APP_OWNED_MIGRATIONS`, and selective purge.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/CodeWriter.php`: generated banner and serialization.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/*`: generated model/type logic.
- `/home/me/Documents/projects/teleframe/src/Laravel/**`: relevant hot-path query/filter tracing.
- `/home/me/Documents/projects/teleframe/src/Teleframe/**`: model relationships and persistence paths.
- `/home/me/Documents/projects/teleframe/src/Schema/**`: schema definitions and generated consumers.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: codebase knowledge graph.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb72714001dCCPPWKWH50HGq`: saved migrations 1–10 output.
- `/home/me/.local/share/opencode/tool-output/tool_0ecb727fe001hxLfaQ5OGFSjWS`: saved migrations 11–20 output.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
