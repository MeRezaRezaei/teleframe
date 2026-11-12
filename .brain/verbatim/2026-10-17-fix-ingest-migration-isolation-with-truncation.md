FIX — one contained change, then stop. Repo: /home/codeh/Documents/projects/teleframe

CONTEXT: `tests/Ingest` re-runs a 112-file migration dial from `setUp()` on EVERY test method, costing 2201s. The obvious fix (migrate once + transaction rollback) was already tried and BROKE 126 of 557 tests, because after-commit `UpdateStored` event dispatch is load-bearing — rolling back the row destroys events that already fired.

The correct answer: Laravel's `DatabaseTruncation` trait — migrate ONCE, TRUNCATE between tests, NO enclosing transaction, so after-commit events fire and persist normally. Source: https://laravel.com/docs/11.x/database-testing

YOUR SCOPE — these files only, do not touch anything else:
- `tests/Ingest/Concerns/RunsMigrations.php` (or whatever the per-test migration helper is)
- `tests/Ingest/IngestTestCase.php`
- at most ONE new test file under `tests/Ingest/` to prove the isolation property

DO NOT touch: `src/**`, `tests/Core/**`, `tests/Handler/**`, any other test area, `.brain/`.

METHOD (mandatory, and this is the repo's hard rule):
1. Write a test that PROVES isolation works — i.e. that state does NOT leak between two test methods under the new model, AND that an after-commit `UpdateStored` event actually fires and persists. It must FAIL before the change.
2. Make the change.
3. Re-run and show it GREEN.

GATE — targeted only, never the full suite:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/phpunit tests/Ingest --stop-on-failure
If that exceeds the timeout, report exit 124 honestly rather than falling back to the full suite. NEVER run `composer verify` or bare `vendor/bin/phpunit` with no path.

DO NOT COMMIT. Leave the change in the working tree and report the diff.

REPORT BACK: the exact trait/mechanism used, the red→green evidence (paste the failing assertion), the before/after wall time for a single representative test file, and any test that still fails — named, not summarised.

I'll start by probing the current state of the migration helper and test case.

Now I have the facts I need. Writing the RED test first.

Now confirming it is RED against the current harness:

Clean RED — exactly the one discriminating failure. Now verifying two mechanics before the change:

Change1 — `RunsMigrations.php`:

Change2 — `IngestTestCase.php`:

GREEN. Now the before/after timing on the same representative file (baseline was 65.3s):

Gate is green. Now identifying the skip and checking the out-of-scope consumers of `RunsMigrations` I could have affected:

The diff contains an unintended whitespace realignment in `seedIngestPeer` that isn't mine. Restoring it:

Diff is now purely additive except the 3 intended deletions. Re-verifying after that byte-level edit:

One claim in the new file's docblock is still unproven: that it actually bites if someone swaps back to the rejected rollback mechanism. Breaking it on purpose to find out:

Sabotage caught by3 assertions. Restoring:

Restored to the intended diff. Final green confirmation:

## Mechanism

`Illuminate\Foundation\Testing\DatabaseTruncation`, pulled in via `use DatabaseTruncation;` inside `tests/Ingest/Concerns/RunsMigrations.php`. Testbench's `setUpTheTestEnvironmentTraits()` already calls `truncateDatabaseTables()` for any class whose trait graph contains it (`class_uses_recursive`), so no call was added to `IngestTestCase` — the `$this->migrateIngestSurface()` line was simply **deleted**.

I overrode `truncateDatabaseTables()` because the framework's version can't work here on two counts (both documented in the code):
- Its migrate-once flag is the process-global `RefreshDatabaseState::$migrated`, which is shared with `RefreshDatabase` — in a full-suite run it can already be `true` against a DB this trait never migrated.
- It has **zero** in-memory handling: it assumes tables outlive the connection (true of a file/server, false of `:memory:`, which is a brand-new empty DB per app instance). Hence a local `array{config, pdo}` static keyed by connection config, so a subclass overriding `defineIngestDatabase()` to a real sqlite FILE is never handed another connection's data. Non-`:memory:` connections are never cached — they get `migrate:fresh` per method, which is what they cost today.

Truncation itself is entirely the framework's: `$this->truncateTablesForAllConnections()` → `withoutForeignKeyConstraints()` + per-table `truncate()` (SQLite grammar emits `delete from sqlite_sequence …` so AUTOINCREMENT counters reset too), excluding the `migrations` ledger. No transaction is ever opened.

## Red → green

New file: `tests/Ingest/IngestDatabaseIsolationTest.php` (5 methods, declaration order is part of its contract).

**BEFORE the change** — `Tests: 5, Assertions: 12, Failures: 1`:
```
test_every_method_ran_against_one_migrated_database_outside_any_transaction
The ingest database was rebuilt for at least one method: observed PDO identities were
3123, 2925, 12132, 12431, 15659. Every method must be served by ONE already-migrated
database (migrate once, truncate between tests). A new PDO per method means the dialis being re-run per method, which is the 2201s this harness exists to avoid.
Failed asserting that 5 is identical to 1.
```

**AFTER** — `OK (5 tests, 13 assertions)`.

**Sabotage check** (a gate never observed failing is not a gate). I temporarily wrapped `setUp()` in `beginTransaction()` + `tearDown()` in `rollBack()` to simulate the rejected rollback fix, then restored. `Tests: 5, Assertions: 10, Failures: 3`:
1. `Failed asserting that 1 is identical to 0` — transaction level.
2. `-Array &0 [ 0 => 7 ]` / `+Array &0 []` — the after-commit listener ran but **its own write was rolled back**. That is precisely the 126-test failure mode.
3. `Observed transaction levels were 1, 1, 1, 1, 1.`

So the file bites on **both** wrong mechanisms, not just the slow one.

## Wall time (same file, same machine, same command shape)

| | before | after |
|---|---|---|
| `tests/Ingest/Queries/MessageSearchQueryTest.php` (12 tests) | **65.40 s** | **5.66 s** (11.5×) |
| whole `tests/Ingest` (557 tests) | 2201 s reported | **132.19 s**, exit 0 |

## Gate

```
timeout -k 5 900 vendor/bin/phpunit tests/Ingest --stop-on-failure
Tests: 562, Assertions: 2539, Skipped: 1   OK WALL=132.19 s EXIT=0
```

**No failing tests.** The1 skip is pre-existing and unrelated: `tests/Ingest/HotReloadLiveTest.php` — a live Redis proof gated on `TELEFRAME_HOT_RELOAD_GATE=1`.

## Two things you should know

1. **The dial is 61 migration files, not 112.** `ls src/Laravel/Migrations/*.php | wc -l` → 61, and the `migrations` ledger records 61 (the 2 entity anchors live inside the dial — the D-018 de-dup). The 112 figure in your brief and in `AGENTS.md` is stale. My test derives the count from `UpdateIngestor::migrationPaths()` rather than hardcoding it, so it tracks the dial instead of rotting like the 112 did.

2. **I checked the out-of-scope consumers of `RunsMigrations`,** since I changed a shared trait: `tests/Bus/{ProducerPublishesOnlyAfterRowCommitsTest, PublishFailureLeavesTheCommittedRowIntactTest, IngestConsumerTest}.php` → 15 tests green; `tests/Mirror/TenantBoundaryOnMessageRelationsTest.php` + `tests/Schema/Mirror/CluedFactIsObservableTest.php` → 8 tests green. `php bin/scan-credentials.php` → exit 0, clean.

## Working tree

Not committed. My changes only:
- `M tests/Ingest/Concerns/RunsMigrations.php` (+153, −0 — purely additive)
- `M tests/Ingest/IngestTestCase.php` (+21, −3 — the −3 are `migrateIngestSurface();` and its 2-line comment)
- `?? tests/Ingest/IngestDatabaseIsolationTest.php` (new, 247 lines)

Four other dirty paths are **pre-existing and not mine** — I did not touch them: `M .brain/agent-registry.md`, `M docs/standards/testing-method.md`, `?? .brain/evidence/2026-10-17-audit-handler-tests.md`, `?? tests/Core/EntityIndependentOraclePropertyTest.php`. Stage only the three `tests/Ingest` paths if you commit.

<goal_continuation>
<progress_budget>
turns_remaining: 199
tokens_remaining: 7870060
cost_remaining_usd: 1000.00
elapsed_seconds: 934
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
