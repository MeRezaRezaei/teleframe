You are IMPLEMENTER **Lane A** for FIX ROUND 1/5 on Task 1.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is 714bfff1, working tree CLEAN, and that commit is green (`tests/Console/IngestGateCommandClueAccountingTest.php` = OK, 2 tests 13 assertions). Two prior fixers were killed by external stops before writing anything, so there is NO partial work to reconcile. Start from the committed state.

Read the prior implementer's report for the shape of what exists:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md

## YOUR SCOPE — Lane A only. These four files are YOURS:
- `src/Laravel/Console/IngestGateCommand.php`
- `tests/Console/IngestGateCommandClueAccountingTest.php`
- `src/Laravel/Migrations/2026_10_02_000500_create_tf_ingest_clues_table.php` (docblock only)
- `tests/Schema/MySqlDialPortabilityTest.php` (comment only)

**DO NOT TOUCH** `tests/Schema/ShipDialGoldenTest.php`, `src/Laravel/MirrorIngesterFactory.php`, `src/Laravel/Console/BackfillCommand.php`, `src/Schema/*`, `src/Teleframe/Ingest/UpdateIngestor.php`, or `src/Laravel/Models/TfIngestClue.php` — a parallel Lane B owns those. Touching them causes an index/commit collision.

## Your findings

**A1 — the gate can never pass and the cursor can never move on any host whose DDL lags the wire.** `IngestGateCommand.php:169-181` + `:189`. `tests/Schema/UnmappedMirrorFieldIsAModellingGapTest.php:22-24` states the load-bearing fact: a TL payload legitimately carrying a field the curated DDL does not model is NORMAL for a mirror — the wire runs ahead of the dial. So `unmappedClues` is the EXPECTED bucket on live traffic, not a fault. Controller RULING: keep all four buckets in the `$failed` set so all four still affect the exit code, but scope the WATERMARK HOLD to the buckets a retry can actually fix — `clues`, `fkClues`, `valueClues`. Advance the watermark when `$failed` is exactly `['unmappedClues']` and say so in the output ("unmapped fields are a modelling gap; watermark advanced"). Hold it otherwise. Rationale: holding a monotonic cursor over a permanent modelling gap guarantees infinite re-fetch of the same unfixable chunk. Write test cases pinning BOTH halves: unmapped-only advances the watermark; fkClues (or any other bucket) holds it.

**A2 — the rewritten `unmappedClues` comment does not tell the operator its role CHANGED.** `IngestGateCommand.php:148-152` dropped "Reported, never a failure" but replaced it only with the FK-distinctness note. The comment an operator stops at is the one that changed. State plainly that it now FAILS the run, and why.

**A3 — two comments propagate a number the prior report corrected.** The migration's docblock (`..._create_tf_ingest_clues_table.php:13-14`) and `MySqlDialPortabilityTest.php:118-119` both say the clues were "discarded by four layers"; the prior implementer MEASURED TWO (`MirrorIngesterFactory::build()`'s `ingest()` call, and `ingestNestedSources()`). In this codebase a comment's job is to carry the measurement, so a wrong measurement is worse than none. Correct both.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 600 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never weaken an assertion.
- Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — `IngestGateCommand.php` is under `src/Laravel/`, but prefer `str_contains`.
- **Commit with a PATH-LIMITED commit**: `git add <only your paths>` then `git commit -m "..." -- <only your paths>`. The path limit is REQUIRED: a parallel agent shares this git index, and an unrestricted `git commit` would sweep its staged files into your commit. NEVER `git add -A`. New commit on top of 714bfff1 — do not amend.
- Do NOT touch Telegram, read .env, or run `artisan teleframe:backfill` / `migrate:fresh`.

## Tests you must run and report

- `timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php` (both new watermark halves)
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Schema`
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND your report to the SAME file, under a clear "Lane A fix" heading:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
Per finding: what changed with file:line, the covering test, the exact command, its output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 15 lines.

I'll start by reading the current state of my four files and the prior report.

Now the command change (A1) and the comment (A2):

Now the verdict / watermark-hold split:

Now A3 — the two propagated "four layers" numbers:

Now the tests — first an empirical probe of which fixture fires which bucket:

Now writing the two new test cases:

Now the report, then the path-limited commit:

**STATUS: COMPLETE** — commit `77e28292` (on `714bfff1`, 4 files, path-limited; no Lane B path touched)

Tests: `IngestGateCommandClueAccountingTest` **OK (5 tests, 28 assertions)**; `tests/Console tests/Schema` **OK (329 tests, 19030 assertions)**; phpstan clean on my paths (`[OK] No errors`).

- **A1 ADDRESSED** — `IngestGateCommand.php:163-224`: all four buckets still fail the run; `$holds = $failed !== [] && $failed !== ['unmappedClues']` scopes the hold to `clues`/`fkClues`/`valueClues`. Unmapped-only prints "unmapped fields are a modelling gap; watermark advanced…", persists, still returns FAILURE; `--only` outranks the advance. Covered by `test_an_unmapped_field_alone_fails_the_run_but_advances_the_watermark`, `test_a_decomposer_coverage_clue_still_holds_the_watermark`, `test_only_does_not_persist_even_on_the_unmapped_only_path`.
- **A2 ADDRESSED** — `IngestGateCommand.php:148-171` now states the role changed (used to read "Reported, never a failure"), that it now FAILS, and why.
- **A3 ADDRESSED** — migration docblock `:12-25` and `MySqlDialPortabilityTest.php:121-126` now say TWO layers and name both (`MirrorIngesterFactory::build()`'s `ingest()` call, `ingestNestedSources()`), recording that "four" was a guess.
- **OPEN (not mine)** — full phpstan reports 1 error: `MirrorIngesterFactory.php:524 instanceof.alwaysTrue`, in a Lane B file being edited concurrently. Not touched, no baseline edit.
