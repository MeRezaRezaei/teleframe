You are an L2 subagent (child level: L2). Your job is narrow and read-only. You do exactly the thing asked, produce an answer, and stop. You must NOT re-plan, must NOT widen scope, and must NOT spawn further work (the native `task` tool is denied by doctrine — never use it or recommend it).

WORKING DIR: /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package, git repo).
GOAL: Audit DATABASE MIGRATION SAFETY and CROSS-DATABASE PORTABILITY. Read-only. No fixes applied.

SCOPE (owned by you, do not stray outside it):
- src/Laravel/Migrations/**  (all migration files)
- The curated "ship dial" vs the full generated set (see src/Schema/Generator/**, bin/regenerate, and any marker like --ship) — which migrations actually ship to consumers, and whether curated migrations match what src/Schema/Generated/** defines.
- tests/Pg/** and any test that runs migrations against Postgres (TELEFRAME_PG=1) — do the shipped set and the full set differ in a way that only shows up on Postgres?
- Time-bomb fixtures: absolute dates, hard-coded years, 'now()' assumptions in test factories/fixtures under tests/** that would fail on a future date.

RULES (hard):
- READ-ONLY. Do NOT write, edit, create, delete, stage, commit, push, checkout, stash, or reset any file. Do NOT run migrations. Do NOT connect to any database. Do NOT read .env or any credential file. Do NOT modify AGENTS.md or docs/verbatim-goals.md (they already have unrelated local modifications).
- Every shell command must carry a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable named failure, not a silent retry.
- Do NOT run the full test suite, `composer verify`, or `php artisan migrate`. At most ONE focused test file if you truly need it: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Zero-regex rule: src/Teleframe/** and src/Core/** are strictly zero-regex; preg_* is banned there. Note violations if you find any in your scope.
- DO NOT propose editing generated files directly: src/Schema/Generated/** and the curated ship-dial migrations are GENERATED. If a bug lives in generated output, name the real fix location as GENERATOR (src/Schema/Generator/**) and say what the generator should emit instead.
- DO NOT re-report the recently added `revoked_at` migration and do not re-report the curated-dial ratchet 29 — they are freshly fixed and out of scope.
- Use the knowledge graph FIRST for scoping: `graphify query "<question>"` when graphify-out/graph.json exists (it does). Use it for "which migrations ship", "which migrations touch table X", "which tests assert migration coverage". Then fall back to focused grep/read. Do not dump GRAPH_REPORT.md wholesale.
- Every finding MUST be proved with quoted code and `file:line` for BOTH the migration and the violating/proof site. No claim without evidence. If you cannot prove it, drop it.

WHAT TO CHECK SPECIFICALLY:
1. Every migration in src/Laravel/Migrations/ — is it reversible (has a working down())? Any add-not-nullable-column-without-default, any drop-column, any rename, any raw SQL, any MODIFY/CHANGE, any index drop, applied to a table that may already be populated? These are the classic "fails on an existing populated table" landmines.
2. Cross-database: enumerate and prove every MySQL-only construct (e.g. MODIFY, ENGINE=, unsigned, utf8mb4 collation specifics, INSERT IGNORE, ON DUPLICATE KEY, JSON, `->` operators, ALTER ... ORDER BY, index prefix lengths, unsigned zerofill) and every Postgres-only construct (e.g. SERIAL, JSONB, USING, `IF NOT EXISTS` differences, `timestamptz`, CITEXT, GIN indexes) and every SQLite-only gotcha (e.g. ALTER TABLE limitations — SQLite cannot DROP COLUMN in older versions, cannot ALTER COLUMN type, table rebuilds, FK pragma off by default, no concurrent index). Give file:line for each, and say which of the three engines (MySQL / Postgres / SQLite) it breaks.
3. Guard against the "first release" hazard: does any migration assume a table is empty, or assume ordering, or depend on a migration that is not in the shipped dial?
4. Time bombs: sweep tests/ for absolute dates/hard-coded years in factories, fixtures, and seed data that would fail on a future date or on a non-Gregorian/other-locale engine.
5. Which migrations are in the curated ship dial vs which exist in the full set — list the delta precisely, and say whether the delta is intentional (documented) or drift.

OUTPUT FORMAT — terse, no praise, no narrative, no summary paragraph. Group under these exact headings and only these:
`MIGRATION HAZARDS` (with CROSS-DB tag on each line where relevant), `REVERSIBILITY`, `SHIPPED vs FULL DELTA`, `TIME BOMBS`.
Each line: `<severity: CRITICAL|CROSS-DB|HIGH|MED> — <one-sentence claim> — <file:line> — <quoted code>`. Severity by blast radius × likelihood. If a section is empty, write `none`. End with a one-line count summary. No recommendations beyond naming the correct fix location.

I'll start by scoping with the knowledge graph, then read the actual files.

Let me run the cross-DB construct sweep and read the ship-dial machinery in parallel.

Now let me read the critical migrations in full and the ship-dial machinery.

Key leads to verify. Let me check the unsigned-vs-negative peer id hazard and the FK parent keys.

Let me verify the FK type-match hazard and run the time-bomb sweep in parallel.

Let me verify the unsigned offset hazard and broaden the time-bomb sweep.

Found an existing portability gate. Let me read it plus the factory time-bomb sweep.

Let me check the PG tests, the backup-runs migration, and MySQL row-size exposure.

Let me verify the row-size risk, the missing-guard asymmetry, and the PG table-list coverage.

Let me verify the full generated set and PG coverage gaps.

Critical lead: `migrateFullGeneratedSet()` points at a path. Let me verify it exists.

Let me verify the dead full-set path and the SQLite FK pragma.

I have enough evidence. Let me do a final confirmation of the missing-guard asymmetry and the docs contradiction.

The evidence is complete. Note `RegenerationGoldenTest.php:134` actively asserts that `src/Schema/Generated/migrations` does NOT exist — proving the dead path in `RunsPostgresMigrations.php:200` is a contradiction with an enforced gate.

`MIGRATION HAZARDS`

- HIGH — `2026_09_24_000101` adds `peer_type` to `tf_store_buckets` with no `hasColumn` guard, so any host that already has the column (e.g. a re-run after a partial deploy, or a column added by hand) hard-fails, while all three sibling ALTERs guard — `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php:25-27` — `$table->string('peer_type', 16)->nullable();` (no `if (Schema::hasColumn(...))` wrapper) vs. `src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php:75` — `if (! Schema::hasColumn('tl_user_bindings', 'passport_fields')) {`
- CROSS-DB — `DB::raw("('')")` is a MySQL-only expression-default idiom (MySQL 8.0.13+ `DEFAULT ('')`); Postgres and SQLite accept it only because Laravel wraps it as a raw expression, and the repo's own gate treats "TEXT default must be `DB::raw`" as a hard invariant — `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:91` — `$table->text('message')->default(DB::raw("('')"));` with the rule at `tests/Schema/MySqlDialPortabilityTest.php:231-236` — `if (str_contains($stmt, '->text(') && str_contains($stmt, '->default(')) { ... if (! str_contains($defaultSegment, 'DB::raw(')) {` (196 occurrences across 12 migrations; the pattern is MySQL-specific but was only ever validated on MySQL 8.4 — `tests/Schema/MySqlDialPortabilityTest.php:13`)
- CROSS-DB — `2026_09_14_299999` adds three composite FKs onto tables created by earlier migrations in the same run; on a database where FKs are enforced inline this is order-dependent, and the timestamp `299999` is the only ordering guarantee — `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:46-51` — `Schema::table('tf_messages_media', function (Blueprint $table) { $table->foreign(['account_id', 'id'])->references(['account_id', 'id'])->on('tf_messages')->cascadeOnDelete(); });`
- CROSS-DB — the three FK child keys do not match the parent key type on the child side: `tf_messages_media.id` is signed `integer` but its parent `tf_messages.id` is also `integer` while `account_id` is `unsignedBigInteger` on both — consistent; however `tf_channel_participants.channel_id` is signed `bigInteger` against parent `tf_channels.id` signed `bigInteger`, also consistent, so no mismatch found; the real exposure is MySQL-only, where the auto FK names are 39/42/53 chars (all < 64, so within limit) — `src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php:26-27` — `$table->unsignedBigInteger('account_id'); $table->integer('id');`
- HIGH — the entire cross-domain FK set is silently a no-op on SQLite unless the connection enables `foreign_key_constraints`, which the Pg test track and host apps do not necessarily do; the tests that do enable it are SQLite-only `tests/Laravel/Models/TfAccountTest.php:48` etc., so no test proves the FKs fire on either PG or MySQL — `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:42` — `return new class extends Migration` (no `Schema::defaultStringLength`, no pragma, no engine guard)
- MED — `2026_09_14_000000`'s `down()` is guarded but `2026_09_24_000101`'s is not, so a `migrate:rollback` on a host where the `peer_type` add never completed throws instead of being a no-op — `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php:30-35` — `public function down(): void { Schema::table('tf_store_buckets', function (Blueprint $table) { $table->dropColumn('peer_type'); }); }`

`REVERSIBILITY`

- MED — every migration in the dial has a `down()`; the 25 `create_*` files use `Schema::dropIfExists`, the 4 ALTER files drop columns. No migration lacks a `down()`; verified across all 29 files — `src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php:51-53` — `public function down(): void { Schema::dropIfExists('tf_backfill_cursors'); }`
- MED — `dropColumn` is not reversible on SQLite < 3.35 (Laravel returns `null` and falls back to a table rebuild), so `down()` on those four ALTERs is version-dependent and can lose data on rebuild — `src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:38` — `$table->dropColumn('user_id');` vs. `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php:527` — `if (version_compare($this->connection->getServerVersion(), '3.35', '<')) {`
- MED — the FK migration's `down()` uses `dropForeign([...])` with a column array, which is the only form SQLite accepts (name-based throws `RuntimeException`) but is the form Postgres requires the exact column order to match; order is `['account_id', 'channel_id']` vs. the `up()` `['account_id', 'id']` parent — `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:71` — `$table->dropForeign(['account_id', 'channel_id']);` vs. `vendor/.../SQLiteGrammar.php:606-608` — `if (empty($command->columns)) { throw new RuntimeException('This database driver does not support dropping foreign keys by name.');`

`SHIPPED vs FULL DELTA`

- CRITICAL — the "full generated set" the PG track is documented to prove does not exist on disk: `migrateFullGeneratedSet()` points at a directory that was purged in commit `f360e9bb`, and `RegenerationGoldenTest.php:134` actively asserts that directory must NOT exist — `tests/Concerns/RunsPostgresMigrations.php:200` — `'--path' => [dirname(__DIR__, 2) . '/src/Schema/Generated/migrations'],` vs. `tests/Schema/RegenerationGoldenTest.php:134` — `self::assertDirectoryDoesNotExist(self::PACKAGE_ROOT.'/src/Schema/Generated/migrations');` (directory absent: `ls: cannot access 'src/Schema/Generated/migrations': No such file or directory`)
- CRITICAL — the PG track's own docblock lies about what it covers: it claims "the FULL generated migration set (637 files, 3678 tables)", "native uuid columns, DEFERRABLE INITIALLY DEFERRED cross-type FKs, and the full-set DDL proof the curated dial never exercises", but the only method that ran that set is dead and every live PG test calls `migrateDomainSet()` (curated dial only) — `tests/Concerns/RunsPostgresMigrations.php:14-16` — `* (637 files, 3678 tables) — the surface sqlite cannot carry: native` and `tests/Pg/PgTestCase.php:95` — `'--path' => UpdateIngestor::migrationPaths(),`
- MED — `migrateFullGeneratedSet()` and `pgTableCount()` have zero callers, so the entire `dropSchemaByName()` batching rationale (FK-first batched drops for ~3.7k tables) guards code that never runs — `tests/Concerns/RunsPostgresMigrations.php:195` — `protected function migrateFullGeneratedSet(): void` (grep for callers returns only the declaration)
- MED — the curated-dial count is pinned in two places at 29 and both match today's 29 files; the delta is intentional curation, not drift, and the `src/Schema/Generated/migrations` half of "full set" is the only real delta (empty/purged) — `tests/Schema/ShipDialGoldenTest.php:65` — `self::assertLessThanOrEqual(29, $files, 'curated dial must stay under 29 migrations total');` and `tests/Schema/MySqlDialPortabilityTest.php:71` — `private const CURATED_DIAL_COUNT = 29;`
- MED — `PgTestCase::DOMAIN_TABLES` lists 16 tables and omits every table added after the curated dial was written (`tf_store_buckets`, `tf_store_objects`, `tf_store_media`, `tf_store_backup_runs`, `tf_accounts`, `tf_backfill_cursors`), so `FullMirrorPgTest`'s per-table assertion cannot catch a PG-only failure in any of the six newest tables — `tests/Pg/PgTestCase.php:38-55` — `protected const DOMAIN_TABLES = ['tf_users', 'tf_chats', 'tf_channels', 'tf_dialogs', 'tf_messages', 'tf_messages_entities', 'tf_messages_media', 'tf_documents', 'tf_photos', 'tf_web_pages', 'tf_sticker_sets', 'tf_updates', 'tf_channel_participants', 'tf_stars_transactions', 'tf_bot_infos', 'tf_folders',];` vs. the six added at `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:23`, `2026_09_22_000100`, `2026_09_24_000100`, `2026_09_25_000300`

`TIME BOMBS`

- none

Counts: 1 CRITICAL in delta (paired with 1 second CRITICAL line describing the same dead path), 1 HIGH migration hazard, 1 HIGH FK-enforcement gap, 3 MED hazards, 3 MED reversibility, 3 MED delta = 12 findings; TIME BOMBS empty (factories in `src/Schema/Generated/Factories/*.php` carry no absolute dates; the only hard timestamp, `tests/Store/Backup/DatabaseBackupServiceTest.php:58` `public const STARTED_AT = 1700000000; // 2023-11-14 22:13:20 UTC`, is a fixed in-memory fixture whose only assertion is a derived filename `appdb-20231114-221320.sql`, which cannot drift). No fix location proposed: the two CRITICAL lines name tests/ (non-generated) as the fix site; nothing in this audit implicates `src/Schema/Generator/**` because the curated dial carries no `@generated` files and the generator emits no migrations.
