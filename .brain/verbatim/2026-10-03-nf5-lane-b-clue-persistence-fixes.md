You are IMPLEMENTER **Lane B** for FIX ROUND 1/5 on Task 1.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is 714bfff1, working tree CLEAN, and that commit is green. Two prior fixers were killed by external stops before writing anything, so there is NO partial work to reconcile. Start from the committed state.

Read the prior implementer's report for the shape of what exists:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md

## YOUR SCOPE — Lane B only. These files are YOURS:
- `src/Laravel/MirrorIngesterFactory.php`
- `src/Laravel/Console/BackfillCommand.php`
- `src/Schema/SchemaRegenerator.php`
- `src/Schema/Mirror/MirrorFactWriter.php`
- `src/Teleframe/Ingest/UpdateIngestor.php`
- `src/Laravel/Models/TfIngestClue.php`
- `tests/Schema/ShipDialGoldenTest.php`
- and any NEW test file you add for the BackfillCommand persistence

**DO NOT TOUCH** `src/Laravel/Console/IngestGateCommand.php`, `tests/Console/IngestGateCommandClueAccountingTest.php`, `src/Laravel/Migrations/2026_10_02_000500_create_tf_ingest_clues_table.php`, or `tests/Schema/MySqlDialPortabilityTest.php` — a parallel Lane A owns those. Touching them causes an index/commit collision.

## Your findings

**B1 — the backfill/result path still discards every clue; a real discarder survives.** `src/Laravel/Console/BackfillCommand.php:962-971`, `:1058-1068`, `:1352-1362` read `fkClues`/`unmappedClues`/`valueClues` and only `warn()` them. `buildResultRoute()` forwards all four to a caller that drops them — on the path that writes the most rows, so a backfill page that cannot place a fact is still invisible, which is the exact defect this task exists to remove. Fix: call `TfIngestClue::recordReport(DB::connection(), $written, $accountId)` at each site, non-fatal, exactly like `MirrorIngesterFactory::recordClues`. Add a test asserting a clue lands for a backfill chunk that cannot place a fact.

**B2 — the bus path's ledger is written INSIDE the transaction it describes, so the failure that loses it is the one the ledger exists to explain.** `src/Laravel/MirrorIngesterFactory.php:88-92` wraps everything in `$db->transaction`; `recordClues()` is called inside it at `:101` and `:124`. Any FK/serialization/disk failure raises out of `write()`, the transaction rolls back, and the clue explaining the rollback dies with the rows. The gate survives rollback (post-commit); the bus path does not — the two surfaces disagree about the property the migration docblock promises. Fix: accumulate into a by-reference `$clueReport = []` inside the closure and call `self::recordClues($db, $accountId, $clueReport)` AFTER `$db->transaction(...)` returns. Test it: a chunk whose write raises must STILL leave its clue recorded.

**B3 — the new migration is not registered as app-owned.** `src/Schema/SchemaRegenerator.php:171-179` and `tests/Schema/ShipDialGoldenTest.php:40-46` both carry an `APP_OWNED_MIGRATIONS` allow-list; the regenerator's own comment says "W-04 finding e: register the filename before merge." `2026_10_02_000500_create_tf_ingest_clues_table.php` is in NEITHER, so every `teleframe:regenerate` warns "leaving unrecognized hand-authored migration in place" and no test pins it as hand-authored. Fix: add the filename to BOTH allow-lists.

**B4 — `recordClues()` swallows every `\Throwable` silently.** `src/Laravel/MirrorIngesterFactory.php:141-152`. An empty catch with no log means a host that never ran the migration gets NO ledger and NO log — byte-for-byte the pre-task state, and nothing reports it. Fix: narrow to `catch (\Illuminate\Database\QueryException)` (or QueryException|PdoException) and pass the message to the existing PSR-3 logger seam; keep it non-fatal. Note the provider resolves `LoggerInterface::class` via `$app->make(...)` at `TeleframeServiceProvider.php:156/291/576` — for a static helper, resolve it the way the rest of the file already does, or accept an optional logger parameter.

**B5 — a stale doc pointing at already-fixed code.** `src/Schema/Mirror/MirrorFactWriter.php:322-341` lists `MirrorIngesterFactory.php:250-255` and `:245` as layers that silently drop `valueClues`. Those line refs are now stale AND that layer was repaired by commit 714bfff1. Correct the doc so it no longer accuses fixed code.

**B6 — a fifth discard site on the public path.** `src/Teleframe/Ingest/UpdateIngestor.php:464-472` forwards `fkClues` and `unmappedClues` to the PSR-3 logger but DROPS `valueClues` entirely, on the public `Teleframe::ingest()` path. Fix it.

**B7 — a regex where a plain test is clearer.** `src/Laravel/Models/TfIngestClue.php:162` uses `preg_match('/\s/', $head)`. Replace with `strpbrk($head, " \t\n\r\0\x0B") !== false`.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your files span all three allowed dirs, but prefer `str_contains`/`strpbrk`.
- Never weaken an assertion. Comment density with the measurement is a REQUIREMENT.
- The dial ratchet: both pins are currently 34 with 34 migration files on disk. If you add a migration, move BOTH pins together with the reason in each comment. You should add none.
- **Commit with a PATH-LIMITED commit**: `git add <only your paths>` then `git commit -m "..." -- <only your paths>`. The path limit is REQUIRED: a parallel agent shares this git index and an unrestricted `git commit` would sweep its staged files into yours. NEVER `git add -A`. New commit on top of 714bfff1 — do not amend.
- Do NOT touch Telegram, read .env, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

## Tests you must run and report

- your new BackfillCommand-persistence test and your rollback-still-records-clue test
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema`
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND your report to the SAME file, under a clear "Lane B fix" heading:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
Per finding: what changed with file:line, the covering test, the exact command, its output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 15 lines.

I'll start by reading the report and the files in my scope.

Now the edits. **B7** first (simplest):

**B3** — both allow-lists:

**B5** — the stale doc:

**B6** — the fifth discard site:

Now **B2 + B4** in `MirrorIngesterFactory`:

Now the helper methods and the B4 narrowing:

Now **B1** — the three BackfillCommand sites:

Now the two new tests. First the BackfillCommand persistence test (B1):

Now the B2 test. Let me probe the shape first:

Now verify RED against the pre-fix (ledger-inside-transaction) behaviour:

Now the report append, then the path-limited commit:

**Status: DONE.** Commit `68e3df3b` (on top of Lane A's `77e28292`), path-limited to my 9 files — Lane A's paths untouched.

Tests: `tests/Console tests/Ingest tests/Schema` → **595 tests, 20086 assertions, 1 pre-existing skip**; phpstan level 5 → **no errors**; credscan + smoke exit 0. Both new tests RED-verified against pre-fix code (`0 !== 1` ledger rows) and GREEN after.

| | finding | state |
|---|---|---|
| B1 | BackfillCommand 3 sites warn-only → new `recordClues()` helper + whole-report `TfIngestClue::recordReport()` | addressed — `BackfillCommandCluePersistenceTest` |
| B2 | bus ledger inside the transaction it explains → accumulate by ref, write in `finally` after it | addressed — `MirrorBusLedgerSurvivesRollbackTest` |
| B3 | migration unlisted in both allow-lists | addressed — both lists; ratchet NOT moved (0 migrations added) |
| B4 | `catch (\Throwable)` empty → `QueryException\|PDOException` + PSR-3 warning | addressed, but **no failing-if-deleted test** (flagged in report) |
| B5 | stale doc accusing repaired code | addressed — doc only, cites the 2 tests pinning it |
| B6 | `UpdateIngestor` dropped `valueClues` | addressed, covered by suite-green not a new assertion (flagged) |
| B7 | `preg_match('/\s/')` → `strpbrk` | addressed — both tests assert `tableOf()` output |

One out-of-scope defect found while building the B2 fixture and **not fixed**: `MirrorNestedSourceWalker` returns zero facts for `collect(['_' => 'updateNewMessage', 'message' => …])` (it only descends from a bare entity ctor), so the bus path's `ingestNestedSources()` finds nothing for the four update wrappers its own docblock claims to cover. Details in the report's "Open" section — the walker is not in my file set and I have not established that its existing tests don't already accept that shape.
