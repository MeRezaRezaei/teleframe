FIX lane (collision-free zone: src/Schema/** and tests/Schema/** only). Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

DEFECT (MIRROR-COUNT): src/Schema/Mirror/MirrorCtorSplitter.php synthesises a `tf_messages_service` table that is absent from src/Schema/schema/mirror-catalog.json — 39 raw keys vs 40 runtime tables. Every raw-JSON count therefore reads one short, so tests/Schema/MirrorCatalogShipsInMigrationsTest.php never checks that table, and any published count in docs/schema/fidelity-audit.md disagrees with the resolver.

You must FIRST prove the defect exists, then fix it:
1. Reproduce: `timeout -k 5 60 grep -rn 'tf_messages_service' src/Schema tests/Schema docs/schema | head -20` and count the tables the resolver actually produces (`timeout -k 5 30 grep -c 'CREATE TABLE\|table(' src/Schema/Mirror/MirrorCtorSplitter.php` or read the class). State the actual mismatch you observe — do not trust this brief over the code.
2. Decide the correct direction YOURSELF and record it: either add `tf_messages_service` to src/Schema/schema/mirror-catalog.json, or remove the synthesis in MirrorCtorSplitter. Choose the one the code's own contract supports, and say which you chose and why in one line. Do NOT change src/Schema/schema/sources/*.tl.
3. Apply the fix.
4. Fix the published count in docs/schema/fidelity-audit.md if it is wrong.
5. Verify, quoting real output:
   - timeout -k 5 300 vendor/bin/phpunit tests/Schema
   - timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Schema

HARD RULES: Never hand-edit anything marked @generated — src/Schema/schema/methods-*.json and src/Schema/schema/sources/*.tl are pipeline-generated; if you think one must change, STOP and report that instead of editing. Do NOT touch src/Teleframe/**, src/Core/**, src/Laravel/**, composer.json, or any tests/Ingest or tests/Passport file — other lanes own those. Zero regex rule: preg_* is banned in src/Teleframe and src/Core; src/Schema is allow-listed but do not add regex anyway. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the direction you chose + why (1 line), the diff summary (1 line), then per-command exit code + last 3 lines.

I'll start by proving the defect exists.

Defect confirmed. Now checking the docs count.

Defect confirmed: resolver produces **40** tables, raw JSON has **39** keys — `tf_messages_service` is synthesized. Note the doc already says `catalog_entries: 40`. Verifying where each count comes from.

The doc's `catalog_entries: 40` comes from `count($catalog->tableNames())` — the runtime value, which already **agrees** with the resolver. Checking the other published counts.

Doc's `catalog_entries: 40` already **agrees** with the resolver (it's `count($catalog->tableNames())`). Let me get a baseline and find every raw-JSON count.

The brief's premise is partly wrong: `fidelity-audit.md` `catalog_entries: 40` already comes from `count($catalog->tableNames())` (bin/audit-fidelity.php:2085) and **already agrees** with the resolver. The real defect is the raw-JSON count path. Reading the loader.

Defect proven. The synthesis is **deliberate** (MirrorCtorSplitter's documented "Spec §4 decision B"), the migration ships the table — so the defect is the count path, not the splitter.

Now the class docblock, which publishes the stale 36 count, and the stale comment in `MirrorCatalogShipsInMigrationsTest`.

Now the docs. `fidelity-audit.md`'s `catalog_entries: 40` is already correct; the stale published count is in `decomposition-footprint.md`.

Now verify. Running the specific test first, then the full suite.

Proving non-vacuity — the gate must now actually see the table: temporarily break the migration and confirm red.

The gate now names `tf_messages_service` — it is non-vacuous. Migration restored byte-identical (empty diff). Now the published doc count.

Now the full verification.

Suite exceeds 500s — checking whether that's pre-existing (not my change) by timing the same class and the overall rate.

Suite is pre-existingly slow (~35% in 900s; my baseline at 400s timed out identically). Sharding to complete it.
