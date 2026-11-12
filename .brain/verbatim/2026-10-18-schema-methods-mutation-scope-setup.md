In the PHP repo /home/codeh/Documents/projects/teleframe, build ONE mutation-measurement scope: `src/Schema` methods. Do not commit or push.

# WRITE YOUR PROGRESS TO DISK AS YOU GO — THIS IS THE POINT OF THE TASK

Three previous agents on this work died mid-run (`child_rejected`) and left nothing behind. A lane that reports only at the end loses everything. So:

- After every measured step, append a line to `/tmp/inf-methods/progress.md` with what you have.
- Create `/tmp/inf-methods/` first.

If you are killed, that file is the whole deliverable and it will still be readable.

# The scope

Read `infection.json5` first — its comments explain every setting. Copy the scope-file pattern from `infection/entity/phpunit.xml`: one directory per scope, explicit file list, docblock with the measured score.

Create `infection/methods/phpunit.xml` covering `src/Schema/**` that is METHODS rather than models/migrations. That likely means `src/Schema/Methods/`, `src/Schema/config/`, and any method-registry classes — look at what is actually under src/Schema and choose. Use `grep -rl` across ALL of tests/ for each namespace; do NOT assume tests/Schema is the only place (src/Schema is covered by 135 test files across 12 directories — 56 of them live outside tests/Schema).

# Budget — this is the hard constraint

`tests/Schema` has 1,145 tests and takes **9m20s** just to run once. Do not scope
1,145 tests. Keep the file list small enough that `vendor/bin/phpunit -c infection/methods/phpunit.xml`
finishes in **under 60 seconds**. If your candidate list runs long, cut it and record what you cut.

NEVER run `vendor/bin/phpunit` with no path. Never run tests/Schema wholesale.
Every command: `timeout -k 5 <secs>`.

# Steps

1. Enumerate `src/Schema` sub-directories and classify which are methods vs models/migrations.
2. `grep -rl` each namespace across all of tests/. Record the file list.
3. Write `infection/methods/phpunit.xml`, keeping it under 60s to run.
4. Verify green: `vendor/bin/phpunit -c infection/methods/phpunit.xml` — must finish under 60s.
5. Measure with `-j4 --with-timeouts --min-msi=0 --min-covered-msi=0 --no-progress`. Run TWICE on an unchanged scope; disagreement is your headline finding.
6. Once, run without `--with-timeouts` and report how many extra mutants escape.

# Report

Source files in scope; covering test files with grep evidence; exact commands; full counts from the summary JSON (Total/Killed/Escaped/Timed Out/Not Covered); whether two runs agreed; the no-timeouts delta; top escaping mutants as file:line + mutator; for the top 5 a verdict (genuine gap / unobservable-with-argument / untriaged). State precisely what you did not cover and what you had to cut for time.

Evidence only. Never state a number you did not see in command output.

I'll start by creating the progress directory and reading the config files.

Now the grep step — each method-facing namespace/class across ALL of `tests/`.

Now the top-5 verdicts — I need to read the actual source at those lines.

Now the top-5 verdicts — I need the source at each escaping line.

Now I'll write the final report to disk.

Done. Full report is on disk at `/tmp/inf-methods/progress.md` (935 lines, written incrementally).

## Deliverables
- `infection/methods/phpunit.xml` — 29 test files, absolute paths, docblock records scope + cuts
- `infection/methods.json5` — needed to measure at all (`source` has no `files` key, only `directories` + `excludes`)

Nothing committed or pushed.

## Scope
20 php files. `grep -rl 'Teleframe\Schema\Generator' tests/` → **65 files** across 12 dirs; 6 of my 29 chosen files sit **outside** `tests/Schema`.

## Green check`OK (220 tests, 21749 assertions)`, **13.82s** vs the 60s budget.

## Counts (runs 13/14, identical command, unchanged scope)
```
Total: 1963   Killed: 234   Escaped: 95   Timed Out: 1   Skipped: 1633   Not Covered: 0
Mutation Code Coverage: 100%   Covered Code MSI: 71%
```

**Read that honestly:** 1633 of 1963 mutants are never executed. The summary books them as `Skipped`, not `Not Covered` — a booking decision that reads better than the truth.

## Two runs
Agreed on every count and on the escaped *set* by mutant ID. One wobble: `WireSchemaCoverage.php:368 ReturnRemoval` flips between Escaped and Timed Out — it removes the memoization early-return, so it's a performance defect no assertion will ever catch.

**An earlier pair of runs of this same scope disagreed by 45 mutants (254/76 vs 299/31).** Not the code — `df -i /tmp` had 29 free inodes of 1048576, so `sys_get_temp_dir()` intermittently failed inside test subprocesses and Infection booked false kills. Every number above was taken with `TMPDIR` moved off that tmpfs.

## No-timeouts delta
**Zero.** 234/95/1 both with and without. Dropping only the flag changes nothing because the config key already forces it.

## Blockers found
1. **Infection can't run its own initial phase on this scope.** `InitialTestsRunner.php:76-83` calls `$process->stop()` on the first STDERR byte; `SchemaRegenerator.php:329,336` call `error_log(...,4)`, which cannot be redirected by ini. The instrumented source kills the instrument. Worked around with `--coverage=… --skip-initial-tests`, no edits to `src/` or `tests/`.
2. `/tmp` hit 100% inodes mid-session (other lanes' debris), causing ~6 failed/aborted runs. `Generated Reports:` is not evidence a report exists — two reports were announced and silently not written.

## Top-5 verdicts
1. `Naming.php:325,341 MatchArmRemoval` (x5) — **genuine gap**
2. `CodeWriter.php:25-27` header/assignments — **genuine gap**, partly unobservable-with-argument
3. `CodeWriter.php:29,34` indent concat — **genuine gap, cheap** (adding one test killed 3 immediately)
4. `TeleframeSchemeLoader.php:98-99` — **untriaged**; both returns look identical, possible dead code
5. `WireSchemaCoverage.php` (45 of 96) — **mixed**: the17 prose `reasons()` mutants are unobservable-with-argument; the `:339-480` classification mutants are untriaged

## Cut for time
`ModelGeneratorTest` (exit 124 at 30s, and its target is excluded from `source`); 10 `tests/Schema/Mirror` DB files at exit 124 @25s; all of `tests/Ingest`, `tests/Mirror`, `tests/Backfill`.
