SHALLOW TASK, ~5 minutes. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel). You own EXACTLY TWO test files:
- `tests/Store/StoreModelPrimaryKeyTest.php`
- `tests/Control/DaemonAutoRegistrationTest.php`
Touch nothing else.

## Goal
Both files contain a hand-typed SECOND COPY of shipped migration DDL. Delete both copies and make each suite execute the real shipped migration instead. A test that re-types a migration's columns is a second copy of the DDL and it silently drifts — that has burned this project three times.

## File 1: tests/Store/StoreModelPrimaryKeyTest.php
Lines ~49-104 (`withStoreTables`) transcribe all three store tables including composite PKs and composite FKs. Replace the whole capsule+DDL block with the existing helper:
`MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema::capsule()` (same namespace, no import needed).
That helper boots an in-memory sqlite Capsule, `require`s `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, calls `->up()`, and returns the capsule. It transcribes NOTHING.
- The class extends plain `PHPUnit\Framework\TestCase` (NOT Testbench), so it does not need the facade restore dance — but you MUST still set `PRAGMA foreign_keys = ON` on the capsule connection BEFORE using the models, because the tests assert the composite FK actually rejects an orphan and that bucket delete cascades. `ShippedStoreSchema::capsule()` leaves FK enforcement off (sqlite default). Get the connection via `$capsule->getConnection()->statement('PRAGMA foreign_keys = ON')`.
- Also update the class docblock, which currently says "schema transcribed from the shipped migration" — that becomes false. Say it runs the shipped migration.
- Read `tests/Store/ShippedStoreSchema.php` and `tests/Teleframe/StoreVaultDaemonCoverageTest.php` (around line 263) for the idiom.

## File 2: tests/Control/DaemonAutoRegistrationTest.php
Lines ~78-90 contain BOTH problems:
(a) A FALSE COMMENT: it claims the `tg_update_routing` migration "is deleted from this working tree (pre-existing)". IT IS NOT DELETED. It exists at `src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`. Delete the false comment.
(b) An inline `Schema::create('tg_update_routing', ...)` copy of that DDL which has ALREADY DRIFTED: the copy says `$table->index('account_id')`, the shipped migration says `$table->index(['account_id', 'mode'])`. The shipped one also has a deliberate signed `bigInteger('peer_id')` with a long comment about MySQL rejecting negative channel ids — the inline copy's `unsignedBigInteger('peer_id')` is exactly the bug that comment warns about.
Fix: replace the `Schema::create` block with a run of the REAL migration. The test already runs one real migration via artisan in `setUp()` (lines 73-76, using `--path` + `--realpath`); add the routing migration the same way — either a second `$this->artisan('migrate', [...])` call or a second entry if `--path` accepts an array (check how the existing call is shaped; it passes a single string path, so a second artisan call is the safe choice). Drop the now-unused `Blueprint` and possibly `Schema` imports if nothing else uses them (check the file first — `use Illuminate\Database\Schema\Blueprint;` and `use Illuminate\Support\Facades\Schema;`).

## Rules
- `declare(strict_types=1);` already present in both; keep classes `final`, one class per file. Do NOT add a new class to either file.
- NEVER edit a migration or anything under `src/Schema/**`. The shipped DDL is the TRUTH.
- Do NOT commit, do NOT push, do NOT `git add`. Another agent is concurrently editing `src/Schema/Mirror/*` and `tests/Ingest/` — leave them alone.
- Every shell command wrapped `timeout -k 5 <secs> <cmd>`.
- No long explanatory comment essays; keep docblocks accurate and short.

## Verify (bounded)
`timeout -k 5 200 vendor/bin/phpunit tests/Store/StoreModelPrimaryKeyTest.php tests/Control/DaemonAutoRegistrationTest.php 2>&1 | tail -30`
Both MUST be green after the refactor. If not, that is a finding: paste the failure verbatim, work out what it exposes, and report it — do not weaken an assertion to force green.

## Report back, tight
1. Verbatim output of the test run after your change.
2. The drift you found in each file, hand-built shape vs shipped shape, with file:line — including the index() and peer_id unsigned/signed differences.
3. Whether either suite exposed a real bug after switching to the real DDL.
4. Confirmation you committed/pushed nothing and edited no migration.

I'll start by reading the relevant files.

Now File 1:

Now replace the whole hand-built DDL block:

Now File 2:

Both imports now unused — drop them.

## 1. Test run (verbatim)

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

........                                                            8 / 8 (100%)

Time: 00:00.164, Memory: 57.00 MB

OK (8 tests, 66 assertions)
```

## 2. Drift found

**File 1 — `tests/Store/StoreModelPrimaryKeyTest.php:47-104`** (deleted, 58 lines of hand-typed DDL). The transcription happened to still match the shipped shape (all three tables, all composite PKs, both composite FKs with `onDelete('cascade')`) — it had not drifted *yet*. It was one migration edit away from a green suite proving a table nobody ships, the same failure mode `ShippedStoreSchema`'s own docblock records. Now derived via `ShippedStoreSchema::capsule()` + `PRAGMA foreign_keys = ON` on `$capsule->getConnection()`. Dropped the now-unused `Blueprint` import; `Capsule` stays (still the closure param type at :158).

**File 2 — `tests/Control/DaemonAutoRegistrationTest.php:78-90`** — both problems, and both confirmed:

- **False comment** claimed the migration "is deleted from this working tree (pre-existing)". It is not: `src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php` exists on disk.
- **Index drift** — inline copy had `$table->index('account_id')` (old:89); shipped is `$table->index(['account_id', 'mode'])` (migration:29).
- **peer_id signedness drift** — inline copy had `unsignedBigInteger('peer_id')` (old:84); shipped is `bigInteger('peer_id')` (migration:23), signed on purpose. The migration's own comment (lines 15-22) documents the exact bug the inline copy reproduced: a route for any group/channel works everywhere except MySQL, which rejects negative channel ids outright.

Replaced with a second `$this->artisan('migrate', ['--path' => …2026_09_14_000001…, '--realpath' => true])` in `setUp()`. Dropped the now-unused `Blueprint` and `Schema` imports.

## 3. Real bugs exposed?

**No** — both suites stayed green on the shipped DDL. Worth naming what the switch *did* buy, though:

- The `peer_id` unsigned copy was a **latent** bug, not a live one. sqlite and Postgres silently drop the unsigned modifier, so the test's own fixture (peer_id 0) and the router's negative-id path both passed either way. The copy was green *and* wrong for MySQL; the fixed shape is now covered by construction.
- The store suite's real assertions (composite FK rejecting the orphan at :223, bucket delete cascading at :230) hold under the shipped DDL with `PRAGMA foreign_keys = ON` — confirming the shipped composite FK genuinely enforces, which the old copy also did.

## 4. Confirmations

- Committed nothing, pushed nothing, ran no `git add`/`git commit`. `git status` shows both files as ` M` (unstaged) only.
- Edited no migration and nothing under `src/`. `git status --short -- src/` returns empty.
- Only the two assigned files touched. Note `tests/Store/ShippedStoreSchema.php` and `tests/Ingest/IngestQueryCoverageTest.php` are dirty in the tree — that is the concurrent agent's work, not mine; I read `ShippedStoreSchema.php` read-only.
