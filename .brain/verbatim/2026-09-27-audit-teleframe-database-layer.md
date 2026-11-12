You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **database layer** — migrations, Eloquent models, factories, and the curated "ship dial" set. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents (migrations, models, factories/indexes) in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — out of scope except where noted ===
A migration `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` was added and the curated-dial ratchet was raised 28 -> 29 in BOTH `tests/Schema/MySqlDialPortabilityTest.php` and `tests/Schema/ShipDialGoldenTest.php`. Do not re-report that; DO report anything wrong WITH it.

=== YOUR AUDIT QUESTION ===
**What would make a first real host's schema wrong, a migration fail mid-deploy, or a query silently wrong at scale?**

Hunt for:
- **MIGRATION SAFETY — highest value.** For every migration in `src/Laravel/Migrations/`: does `up()` guard on `hasTable`/`hasColumn` so it is re-runnable? Does `down()` reverse it exactly? Is any `dropColumn`/`dropTable` unguarded? Any index added without a length limit that MySQL rejects on `utf8mb4` (the classic "Specified key was too long" on a 191+ char index)? Any `->after()`, which is MySQL-only and fails on SQLite/Postgres? **The project supports MySQL AND Postgres (a `TELEFRAME_PG=1` CI job) AND SQLite (host-install uses stock sqlite)** — find every MySQL-only or Postgres-only or SQLite-only construct.
- **CURATED SET vs FULL SET.** There is a curated set that ships (`SchemaRegenerator::shipMigrations()`) plus hand-authored migrations left in place. Is a NEW host's schema COMPLETE? Does a fresh `php artisan migrate` on a clean database produce every table a first-release host needs? Find any table the CODE WRITES TO that no shipped migration creates, and any shipped migration for a table nothing reads.
- **MODEL/SCHEMA DRIFT.** For each model in `src/Laravel/Models/`: does every `$fillable` column exist in a migration? Is every casted attribute a real column? Is `encrypted` used where the project's own rule requires it? Are there `$hidden` entries for every secret-bearing attribute? Is `incrementing`/`keyType` correct for the actual column type? A recent fix did exactly this for `UpdateRoutingRule` (`$incrementing = false` against a `$table->id()` column) — look for OTHERS with the same mismatch.
- **INDEXES AND SCALE.** Which hot query path has no index? Focus on the ingest hot path and the mirror tables: a first real host ingests high update volume. Is there an index on whatever the ingest lookup uses? Is a UNIQUE constraint present where duplicates are actually possible, or missing where required?
- **FACTORY/SCHEMA DRIFT.** Do factories produce values the schema constraints accept? Is any model missing a factory?
- **A migration that fails on a database that ALREADY HAS DATA** (adding a NOT NULL column with no default to a populated table).
- **Dead code**: a migration for an unused table, a model nothing instantiates, a column nothing reads.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE every finding: quote the migration line AND the code that violates it, or the code that proves the table is unused.

=== HARD CONSTRAINTS (absolute, inherited) ===
- Session strings and credentials are SECRETS: never print a real value, never read a `.env` value.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `src/Laravel/**` may use regex.
- Do NOT run the full test suite, `composer verify`, `php artisan migrate`, or any migration. **Never connect to any database.** Static audit only. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- **NEVER hand-edit or propose editing a file carrying an `@generated` marker.** `src/Schema/Generated/**` and the curated ship-dial migrations are produced by `bin/regenerate` / `teleframe:regenerate`. A CI job `regen-idempotence` enforces this. If a fix belongs in generated output it belongs in the GENERATOR (`src/Schema/Generator/**`, `bin/generate-*.php`) — you must SAY WHICH.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a migration that fails on a supported database, or a table a first release needs that no shipped migration creates. Each: `file:line`, the exact construct, the database it breaks on, the minimal concrete fix, and whether the fix belongs in the GENERATOR.
- `CROSS-DB`: a table of MySQL-only / Postgres-only / SQLite-only constructs, with file:line.
- `HIGH`: model/schema drift; a missing index on the hot path.
- `DEAD`: unused tables/columns/migrations, with proof.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by mapping the database layer before dispatching parallel audits.

Now let me get the core context I need to brief subagents precisely.

Good context. Let me do a fast first-pass scan so I can brief subagents with facts.

Two `->after()` hits and only 3 of 29 files with guards. Let me confirm the guards and locate all models before briefing.

Solid map. Now dispatching parallel L2 auditors — the surface splits cleanly with no overlaps.
