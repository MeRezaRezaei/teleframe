READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. NEVER write/edit any file. NEVER run `git add/commit/push/checkout/stash`. Other agents are editing this tree. NEVER connect to a database. NEVER run the full suite, `composer verify`, or `php artisan migrate`. Every command MUST have a timeout, e.g. `timeout -k 5 30 grep ...`.

CHILD LEVEL: L2. You do EXACTLY this one slice and nothing else. Do not re-plan, do not widen into migration-safety or model-attribute auditing, do not spawn further subagents.

SLICE: **TABLE COMPLETENESS** — would a first real host's schema be COMPLETE after a clean `php artisan migrate`?

Method: enumerate EVERY table name the CODE actually writes to or reads from, then check each against the set of tables created by the 28 migrations in `src/Laravel/Migrations/`. Report any table the code touches that no shipped migration creates (CRITICAL — a first release host gets an SQL error on first write), and any shipped migration creating a table nothing reads (DEAD — prove it).

Concretely:
1. Build the CREATED set: grep every `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`. Also check the vendor-installed/load path: `src/Laravel/Providers/TeleframeServiceProvider.php` `loadMigrationsFrom(...)` — confirm which directories load (ship dir only, or also `src/Schema/Generated/...`?), because a table only in the full generated set is NOT shipped to a host.
2. Build the USED set from actual code, not from docs:
   - every `$table = 'X'` / `protected $table` in any Eloquent model: `src/Laravel/Models/`, `src/Teleframe/**`, `src/Schema/Mirror/Models/`, `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`
   - every raw `DB::table('X')`, `->from('X')`, `->insert into X`, `DB::statement` referencing a table
   - every `Mirrored::to('X')` / MirrorCatalog / MirrorFactWriter table target
   - the ingest hot path: `src/Teleframe/Ingest/**` (UpdateIngestor, UpdateRoutingCache, the ingester interface)
   - the bus/daemon/backup/vault/presence paths: `src/Teleframe/{Bus,Daemon,Backfill,Backup,Control,Realtime,Vault,Store,BotMap,Identity,Mirror,Repositories}/**`
   - the Console commands that touch tables: `src/Laravel/Console/**`
   - `RelayPresenceController`, `RelaySwitchController`, `DashboardRoutes.php`
3. DIFF the two sets. For each MISSING table, quote the migration-or-absent evidence and the code line that writes to it. For each EXTRA table, quote the migration line AND the proof nothing references it (a grep across `src/` and `tests/` that returns only the migration itself).
4. Pay special attention to tables that plausibly get created only in the NON-shipped full generated set: check `src/Schema/Generated/` for any migration-producing generator output and confirm whether the ship dial includes it. Report the difference between "tables in the full set" and "tables that actually ship".
5. Check the 6 `APP_OWNED_MIGRATIONS` in `SchemaRegenerator::APP_OWNED_MIGRATIONS` (`2026_09_08_000100_create_tl_user_bindings_table.php`, `2026_09_09_000200_create_telegram_apps_table.php`, `2026_09_09_000201_create_telegram_accounts_table.php`, `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, `2026_09_14_000001_create_tg_update_routing_table.php`, `2026_09_22_000100_create_tf_accounts_table.php`) — are these still present on disk, and is anything else in the ship dir hand-authored but NOT allow-listed (i.e. at risk from a future `--prune` sweep, or silently skipped by the ship rewrite)?
6. Migration ORDERING: list the migration filenames in sort order and flag any table whose ALTER migration runs BEFORE its CREATE migration. Compare each `2026_09_14_00000X_*` and `2026_09_2X_*` alter against the create it depends on. This is a real mid-deploy failure class.
7. Also check `docs/` claims about tables vs what ships — only report a contradiction if the doc is a RUNTIME doc (not a dated spec/plan/evidence archive).

Use `graphify query "<question>"` first where it helps (graphify-out/graph.json exists), then confirm with grep/read. PROVE every finding.

REPORT BACK, terse, exactly these sections:
- `CRITICAL` — table, the code line that writes/reads it, proof no shipped migration creates it, the database/symptom, minimal fix, and whether the fix belongs in a GENERATOR
- `HIGH` — ordering hazards, ship-dial gaps
- `DEAD` — unused tables/migrations with the grep proof
- `NUGGETS` — 3 one-liners
Say "none found" plainly where there is nothing. Do NOT manufacture findings. No praise.

I'll start with the graph query and the created-set build in parallel.

## Objective
- Perform a read-only L2 audit of table completeness: compare every table touched by runtime code with tables created by the 28 shipped migrations.
- Identify missing tables, dead tables/migrations, ship-dial gaps, migration-order hazards, and runtime-doc contradictions with proof.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Never write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Never connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual code under `src/` plus requested runtime paths, including Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Also inspect `src/Schema/Generated/` and distinguish full generated tables from shipped tables.
- Check the six `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-dir allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- Final audit report must use exactly: `CRITICAL`, `HIGH`, `DEAD`, `NUGGETS`; use “none found” where empty; do not manufacture findings.
- `CRITICAL` entries need code read/write line, absent shipped migration proof, symptom, minimal fix, and whether the fix belongs in a generator.
- `HIGH` covers ordering and ship-dial gaps; `DEAD` needs migration proof plus a `src/`/`tests/` grep proving no references.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists.
- Listed 28 files in `src/Laravel/Migrations/`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls:
  - `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror stays in `src/Schema/Generated/`.
- No actual `graphify query` has yet been run; only graph/listing commands were executed.
- Confirmed these six allow-listed files are present:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`

### Active
- Constructing the shipped CREATED set and runtime USED set.
- Need to determine whether `src/Schema/Generated/` migrations are excluded from the provider’s ship dial.
- Need to inspect all 28 shipped migration filenames in sorted order for ALTER-before-CREATE hazards.
- Need to compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored files in the ship directory.
- Need to search runtime `docs/` for contradictions only.

### Blocked
- (none)

## Next Move
1. Run a focused command with a timeout, e.g. `timeout -k 5 30 graphify query "Which runtime tables are used, which shipped migrations create them, and what remains only in src/Schema/Generated?"`, then confirm with targeted `grep`/file reads.
2. Build and diff CREATED/USED sets, run dead-reference proofs and ordering/allow-list checks, then produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 28 shipped migration files.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, rewrite/prune behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema set and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and requested runtime paths.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: commands touching tables.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: requested relay presence usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: requested relay switch usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: requested dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: required corroborating reference corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs/plans/evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 audit comparing runtime table usage against the 28 shipped migrations.
- Report proven missing tables, dead tables/migrations, ship-dial gaps, ordering hazards, and runtime-doc contradictions.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only only: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` code across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; use “none found” when empty.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists.
- Confirmed 28 migration files in `src/Laravel/Migrations/` via a sorted, timed listing.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls:
  - `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six allow-listed migrations exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Began enumerating migration `Schema::create`, `Schema::table`, `Schema::dropIfExists`, `Schema::hasTable`, and `Schema::drop` calls; output was truncated while processing `2026_09_14_200001_create_tf_users_tables.php`, so no complete set has been derived yet.
- No `graphify query` has been run.

### Active
- Complete the shipped CREATED set and runtime USED set, then diff them.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Inspect all 28 shipped migrations in sorted order for ALTER-before-CREATE hazards.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored files in the ship directory.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level evidence and dead-reference proofs for findings.

### Blocked
- (none)

## Next Move
1. Run a focused graph query, then read `SchemaRegenerator.php` and relevant runtime table declarations/usages to validate the migration grep.
2. Build and diff CREATED/USED, check ordering and allow-list coverage, verify dead tables, and produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 28 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS` and rewrite/prune behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and requested runtime paths.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: commands touching tables.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 audit comparing runtime table usage against the 28 shipped migrations.
- Report missing tables, dead tables/migrations, ship-dial gaps, ordering hazards, and runtime-doc contradictions.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only only: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` code across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; use “none found” when empty.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists.
- Confirmed 28 migration files in `src/Laravel/Migrations/` via a sorted, timed listing.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `APP_OWNED_MIGRATIONS` allow-listed files exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php` metadata and rewrite paths:
  - `$shipNamespaces` is nullable; `shipNamespaces(?array $namespaces)` configures it.
  - Shipping targets `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner produce warning `[teleframe][W-04]` and are left in place rather than purged.
- No complete CREATED set has yet been extracted.
- No `graphify query` has been run.

### Active
- Complete the shipped CREATED set and runtime USED set, then diff them.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Inspect all 28 shipped migrations in sorted order for ALTER-before-CREATE hazards.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored files in the ship directory.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level evidence and dead-reference proofs for findings.

### Blocked
- Recoverable command error: `grep: src/Laravel/Migrations/: Is a directory`; rerun recursively with `grep -R` or pipe an explicit file list.
- No substantive blocker.

## Next Move
1. Run a focused `graphify query`, then recursively extract every shipped `Schema::` statement in filename/line order and read the relevant portions of `src/Schema/Generator/SchemaRegenerator.php`.
2. Build and diff CREATED/USED, verify ordering, allow-list and dead-table proofs, inspect runtime `docs/`, then produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 28 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and requested runtime paths.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: commands touching tables.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 audit comparing runtime table usage against the 28 shipped migrations.
- Report missing tables, dead tables/migrations, ship-dial gaps, ordering hazards, and runtime-doc contradictions.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only only: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` code across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; use “none found” when empty.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Ran focused `graphify query "which database tables are used at runtime and how does the migration ship dial work"`; traversal found 927 nodes but output was truncated to 53, so it is not a complete table inventory.
- Confirmed 28 migration files in `src/Laravel/Migrations/` via a sorted, timed listing.
- Resolved the earlier directory-grep error by successfully running:
  - `timeout -k 5 30 grep -rnE "Schema::(create|table)\(" src/Laravel/Migrations/`
- Began extracted shipped table evidence:
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`.
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php` creates `tf_store_backup_runs`.
  - `2026_09_14_299999_create_tf_foreign_keys.php` alters `tf_messages_media`, `tf_messages_entities`, and `tf_channel_participants`.
  - `2026_09_14_000001_create_tg_update_routing_table.php` creates `tg_update_routing`.
  - `2026_09_14_200041_create_tf_bots_tables.php` creates `tf_attach_menu_bots`, `tf_attach_menu_bots_icons`, and `tf_attach_menu_bots_peer_types`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `APP_OWNED_MIGRATIONS` allow-listed files exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php` metadata and rewrite paths:
  - `$shipNamespaces` is nullable; `shipNamespaces(?array $namespaces)` configures it.
  - Shipping targets `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner produce warning `[teleframe][W-04]` and remain in place rather than being purged.
- The complete CREATED and USED sets have not yet been extracted.

### Active
- Finish the shipped CREATED set from all recursive `Schema::create` and `Schema::table` results.
- Build the runtime USED set across all required `src/` paths and diff it against CREATED.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Inspect all 28 shipped migrations in sorted order for ALTER-before-CREATE hazards.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored ship-directory files.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level evidence and dead-reference proofs for findings.

### Blocked
- (none)

## Next Move
1. Capture the full recursive migration grep in filename/line order, then build CREATED and inspect all 28 migrations for ordering hazards.
2. Build and diff CREATED/USED, verify ship-dial and allow-list coverage, inspect runtime `docs/`, then produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 28 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and requested runtime paths.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: commands touching tables.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 audit comparing runtime table usage against the 29 shipped migrations.
- Report missing tables, dead tables/migrations, ship-dial gaps, ordering hazards, and runtime-doc contradictions.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only only: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from both `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` code across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; use “none found” when empty.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Ran focused `graphify query "which database tables are used at runtime and how does the migration ship dial work"`; traversal found 927 nodes but output was truncated to 53, so it is not a complete table inventory.
- Successfully ran:
  - `timeout -k 5 30 grep -rnE "Schema::(create|table)\(" src/Laravel/Migrations/ | sort | head -200`
- A timed sorted directory listing confirms **29** migration files, correcting the earlier count of 28.
- Captured initial shipped table evidence:
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`.
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php` creates `tf_store_backup_runs`.
  - `2026_09_14_299999_create_tf_foreign_keys.php` alters `tf_messages_media`, `tf_messages_entities`, and `tf_channel_participants`.
  - `2026_09_14_000001_create_tg_update_routing_table.php` creates `tg_update_routing`.
  - `2026_09_14_200041_create_tf_bots_tables.php` creates `tf_attach_menu_bots`, `tf_attach_menu_bots_icons`, and `tf_attach_menu_bots_peer_types`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `APP_OWNED_MIGRATIONS` allow-listed files exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php` metadata and rewrite paths:
  - `$shipNamespaces` is nullable; `shipNamespaces(?array $namespaces)` configures it.
  - Shipping targets `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner produce warning `[teleframe][W-04]` and remain in place rather than being purged.

### Active
- Capture the complete recursive migration grep and build the full CREATED/touched table set.
- Inspect all 29 shipped migrations in sorted order for ALTER-before-CREATE hazards.
- Build the runtime USED set across all required `src/` paths and diff it against CREATED.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored ship-directory files.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level critical evidence and migration-plus-absence proofs for dead findings.

### Blocked
- (none)

## Next Move
1. Re-run the full migration grep without truncating evidence, normalize CREATED/touched names, and inspect all 29 migrations chronologically for ordering hazards.
2. Build and diff CREATED/USED, verify ship-dial and allow-list coverage, inspect runtime `docs/`, then produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and requested runtime paths.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: commands touching tables.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the audit. Gathering the full evidence sets now.

## Objective
- Complete the read-only L2 audit of runtime database tables versus the 29 shipped migrations.
- Produce findings in exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS` sections.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only audit: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from both `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` usage across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- Use “none found” for empty sections.
- Recent grep outputs were truncated by tool output limits; do not treat them as complete CREATED/USED inventories.
- No files were changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Ran focused graph query about runtime tables and migration ship dialing; it found 927 nodes but returned only 53 due truncation, so it is not an exhaustive inventory.
- Confirmed the complete sorted `src/Laravel/Migrations/` listing contains **29** files.
- Ran a broad migration grep for `Schema::create|table|dropIfExists|drop|rename|hasTable|hasColumn`; confirmed substantial evidence but output was truncated before normalization.
- Ran `grep -rhoE "'(tf|tg)_[a-z0-9_]+'" src/ --include=*.php`; captured a broad runtime-literal candidate set, also truncated. Unvalidated missing-table candidates include `tf_admin_log_events` and `tf_admin_log_events_action`.
- Ran a search for files containing `Schema::(create|table)(` under `src/`; results shown were dominated by shipped migrations and were truncated before conclusively listing `src/Schema/Generated/` evidence.
- Captured shipped-table evidence:
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`.
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php` creates `tf_store_backup_runs`.
  - `2026_09_14_299999_create_tf_foreign_keys.php` alters `tf_messages_media`, `tf_messages_entities`, and `tf_channel_participants`.
  - `2026_09_14_000001_create_tg_update_routing_table.php` creates `tg_update_routing`.
  - `2026_09_14_200041_create_tf_bots_tables.php` creates `tf_attach_menu_bots`, `tf_attach_menu_bots_icons`, and `tf_attach_menu_bots_peer_types`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `SchemaRegenerator::APP_OWNED_MIGRATIONS` allow-listed files exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php`:
  - `$shipNamespaces` is nullable and configured through `shipNamespaces(?array $namespaces)`.
  - Shipping target is `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner emit `[teleframe][W-04]` and remain rather than being purged.

### Active
- Normalize the complete CREATED/touched table set without output truncation.
- Inspect all 29 migrations chronologically for ALTER-before-CREATE hazards.
- Build the complete runtime USED set and classify actual read/write call sites.
- Diff USED against CREATED and validate `tf_admin_log_events` plus `tf_admin_log_events_action`.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored ship-directory files.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level critical evidence and migration-plus-absence proofs for dead findings.

### Blocked
- (none)

## Next Move
1. Re-run the migration extraction in bounded per-file or summarized chunks, retaining exact line numbers for every `Schema::create` and `Schema::table`, then inspect chronological ordering.
2. Build and diff CREATED/USED, verify ship-dial and allow-list coverage, inspect runtime `docs/`, and produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and runtime table usage.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: command table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of runtime database tables versus the 29 shipped migrations.
- Produce findings in exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS` sections.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only audit: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED from both `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` usage across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and `DashboardRoutes.php`.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- Use “none found” for empty sections.
- Broad grep outputs were truncated by tool output limits; do not treat them as complete CREATED/USED inventories.
- No files have been changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Ran a focused graph query about runtime tables and migration shipping; found 927 nodes but received only 53 due truncation, so it is not exhaustive.
- Confirmed the complete sorted `src/Laravel/Migrations/` listing contains exactly 29 files.
- Ran a bounded aggregate migration extraction; it confirmed repeated `Schema::table` references:
  - `telegram_accounts` ×5
  - `tl_user_bindings` ×3
  - `tf_store_buckets` ×2
  - `tf_messages_media` ×2
  - `tf_messages_entities` ×2
  - `tf_channel_participants` ×2
  - `telegram_apps` ×1
- The same aggregate output began enumerating many `Schema::create` tables but was truncated before yielding a complete unique-table count.
- Ran broad migration and runtime-literal searches; evidence is substantial but incomplete because of output truncation.
- Identified unvalidated missing-table candidates `tf_admin_log_events` and `tf_admin_log_events_action`.
- Captured shipped-table evidence:
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`.
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php` creates `tf_store_backup_runs`.
  - `2026_09_14_299999_create_tf_foreign_keys.php` alters `tf_messages_media`, `tf_messages_entities`, and `tf_channel_participants`.
  - `2026_09_14_000001_create_tg_update_routing_table.php` creates `tg_update_routing`.
  - `2026_09_14_200041_create_tf_bots_tables.php` creates `tf_attach_menu_bots`, `tf_attach_menu_bots_icons`, and `tf_attach_menu_bots_peer_types`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `SchemaRegenerator::APP_OWNED_MIGRATIONS` entries exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php`:
  - `$shipNamespaces` is nullable and configured through `shipNamespaces(?array $namespaces)`.
  - Shipping target is `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner emit `[teleframe][W-04]` and remain rather than being purged.

### Active
- Normalize the complete CREATED/touched table set without truncation while preserving exact filename, line, operation, and table.
- Inspect all 29 migrations chronologically for ALTER-before-CREATE hazards.
- Build the complete runtime USED set and classify actual read/write call sites.
- Diff USED against CREATED and validate `tf_admin_log_events` plus `tf_admin_log_events_action`.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored ship-directory files.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level critical evidence and migration-plus-absence proofs for dead findings.

### Blocked
- (none)

## Next Move
1. Run a bounded per-file extraction or redirect output to `/tmp`, capturing every migration’s `Schema::create`/`Schema::table` filename, line, operation, and table; then inspect chronological ordering.
2. Build and diff CREATED/USED, verify ship-dial and allow-list coverage, inspect runtime `docs/`, and produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migration files and primary CREATED source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and runtime table usage.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: command table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php` or located equivalent: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only L2 audit of runtime database tables versus the 29 shipped migrations.
- Produce findings in exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS` sections.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Read-only audit: do not edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must use a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not widen scope, re-plan migration safety/model attributes, or spawn subagents.
- Build CREATED/touched from both `Schema::create('X'` and `Schema::table('X'` in `src/Laravel/Migrations/`.
- Build USED from actual `src/` usage across Eloquent, query builder, mirror targets, ingest, bus/daemon/backup/vault/presence, console commands, relay controllers, and the located dashboard routes.
- Inspect `src/Schema/Generated/`, distinguishing generated full-schema tables from shipped tables.
- Check `SchemaRegenerator::APP_OWNED_MIGRATIONS`, ship-directory allow-list coverage, sorted ALTER/CREATE ordering, and runtime `docs/` claims.
- `CRITICAL` entries require read/write code line, absent shipped-migration proof, symptom, minimal fix, and whether the generator should own the fix.
- `HIGH` covers ordering and ship-dial gaps.
- `DEAD` requires migration proof plus absent references in `src/` and `tests/`.
- Use “none found” for empty report sections.
- Broad grep output was truncated; do not treat it as a complete CREATED/USED inventory.
- No files have been changed.

## Work State
### Completed
- Confirmed `graphify-out/graph.json` exists with 27,117 nodes.
- Ran a focused graph query about runtime tables and migration shipping; found 927 nodes but received only 53 due truncation, so it is not exhaustive.
- Re-confirmed the complete sorted `src/Laravel/Migrations/` listing contains exactly 29 files, ending with:
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- A bounded aggregate extraction confirmed repeated `Schema::table` references:
  - `telegram_accounts` ×5
  - `tl_user_bindings` ×3
  - `tf_store_buckets` ×2
  - `tf_messages_media` ×2
  - `tf_messages_entities` ×2
  - `tf_channel_participants` ×2
  - `telegram_apps` ×1
- A newer compact `awk` projection printed only `Schema` and truncated; it is not a usable complete table inventory.
- Identified but not yet validated missing-table candidates: `tf_admin_log_events` and `tf_admin_log_events_action`.
- Captured shipped-table evidence:
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` alters `tf_store_buckets`.
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php` creates `tf_store_backup_runs`.
  - `2026_09_14_299999_create_tf_foreign_keys.php` alters `tf_messages_media`, `tf_messages_entities`, and `tf_channel_participants`.
  - `2026_09_14_000001_create_tg_update_routing_table.php` creates `tg_update_routing`.
  - `2026_09_14_200041_create_tf_bots_tables.php` creates `tf_attach_menu_bots`, `tf_attach_menu_bots_icons`, and `tf_attach_menu_bots_peer_types`.
- Confirmed `src/Laravel/Providers/TeleframeServiceProvider.php:850` calls `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`.
- Confirmed `src/Laravel/config/teleframe.php:22` says the full layer mirror remains in `src/Schema/Generated/`.
- Confirmed all six `SchemaRegenerator::APP_OWNED_MIGRATIONS` entries exist:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
- Inspected `SchemaRegenerator.php`:
  - `$shipNamespaces` is nullable and configured through `shipNamespaces(?array $namespaces)`.
  - Shipping target is `<out>/src/Laravel/Migrations`.
  - Generated migrations are copied byte-identically.
  - Existing-file precedence is ship-set rewrite, allow-listed preservation, then stale-file handling.
  - Unrecognized hand-authored, non-allow-listed files without a `GENERATED` banner emit `[teleframe][W-04]` and remain rather than being purged.

### Active
- Normalize the complete CREATED/touched table set without truncation, preserving exact filename, line, operation, and table.
- Inspect all 29 migrations chronologically for ALTER-before-CREATE hazards.
- Build the complete runtime USED set and classify actual read/write call sites.
- Diff USED against CREATED/touched and validate `tf_admin_log_events` plus `tf_admin_log_events_action`.
- Compare `SchemaRegenerator::APP_OWNED_MIGRATIONS` against all hand-authored ship-directory files.
- Determine conclusively whether `src/Schema/Generated/` is excluded from the provider’s ship dial.
- Search runtime `docs/` for table claims and contradictions.
- Gather line-level critical evidence and migration-plus-absence proofs for dead findings.

### Blocked
- (none)

## Next Move
1. Run a timeout-bounded per-file extractor that writes filename, line, operation, and table to `/tmp`, then read it in compact chunks and inspect chronological ALTER/CREATE ordering.
2. Build and diff complete CREATED/USED sets, verify ship-dial and allow-list coverage, inspect runtime `docs/`, and produce the exact four-section audit report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php`: authoritative `loadMigrationsFrom(...)` ship dial.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: 29 shipped migrations and primary CREATED/touched source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/SchemaRegenerator.php`: `APP_OWNED_MIGRATIONS`, shipping, rewrite, preservation, and purge behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/`: non-shipped full schema and generated models/migrations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/`: Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and runtime table usage.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: mirror model table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: schema Eloquent table declarations.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated model table declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/`: command table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelayPresenceController.php`: relay presence table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/Controllers/RelaySwitchController.php`: relay switch table usage.
- `/home/me/Documents/projects/teleframe/src/Laravel/routes/DashboardRoutes.php`: dashboard table usage.
- `/home/me/Documents/projects/teleframe/src/`: primary runtime-reference corpus.
- `/home/me/Documents/projects/teleframe/tests/`: corroborating corpus for dead-table proofs.
- `/home/me/Documents/projects/teleframe/docs/`: runtime table claims; exclude dated specs, plans, and evidence archives.
- `/home/me/Documents/projects/teleframe/graphify-out/graph.json`: available architecture graph.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
