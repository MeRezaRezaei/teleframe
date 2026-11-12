You are a FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix TWO silent-data-loss defects in the BACKUP COMMAND / DUMPER path.

## YOU OWN EXACTLY THESE FILES — touch nothing else
- `src/Laravel/Console/BackupCommand.php`
- `src/Teleframe/Backup/BackupRunner.php`
- the Postgres/MySQL dumper classes (locate: `PostgresDumper`, `MysqlDumper` under `src/Teleframe/Store/` or `src/Teleframe/Backup/`)
- tests: `tests/Backup/BackupCommandTest.php` and the dumper tests under `tests/Store/Backup/`

A SHARED WORKTREE has ~5 other concurrent agents. One of them owns `src/Teleframe/Backup/Restorer.php` and `Pruner.php` — DO NOT TOUCH THOSE TWO FILES. NEVER `git add -A`, `git commit`, `git stash`, `git checkout`/`git restore`. Scratch files in `/tmp` only.

## DEFECT-1 (DATA-LOSS / silent-wrong)
**`teleframe:backup run` exits 0 on a ZERO-FILE backup, and permanently greens `status`.**

`src/Laravel/Console/BackupCommand.php:136-144` prints the stats and returns `self::SUCCESS` UNCONDITIONALLY. `BackupRunner::collectFiles()` (`:737`) returns `[]` for an existing-but-empty directory (or when `excludes` match everything) WITHOUT throwing — the only guard, `assertPathsConfigured()` (`BackupCommand.php:155`), checks the `paths` LIST is non-empty, never the COLLECTED COUNT. The manifest is still written (`:313`) with `generation` advanced by `nextGeneration()` and `created => gmdate('c')`. So `status` then computes `age_hours=0` against `max_age_hours` and returns SUCCESS FOREVER.

This **CONTRADICTS THE COMMAND'S OWN DOCBLOCK** at `BackupCommand.php:167`: *"A backup that captures no files is not a backup, so this refuses rather than reporting success."* The docblock promises the behaviour; the code does not do it.

**Fix:** in `BackupRunner::run()`, after `collectFiles()`, THROW when the collected array is empty — naming the paths and excludes in the message. Reuse/align with the message already written at `:167` so the code matches its own documentation. Decide and state whether the guard belongs in `BackupRunner::run()` or `BackupCommand` — put it wherever it cannot be bypassed by another caller, and justify that choice.

## DEFECT-2 (DATA-LOSS / silent-wrong — proven by execution, not inference)
**A ZERO-BYTE dump is accepted as a successful backup, and it silences the very watchdog meant to catch a missing backup.**

With an injected runner returning `exit: 0` and no output, `MysqlDumper::dump()` RETURNS NORMALLY — `exit=0`, `bytes=0`, file size on disk `0`. Both dumpers throw only on NON-ZERO exit (`PostgresDumper.php:88-99`); there is NO `bytes > 0` check anywhere on the path. `DatabaseBackupService::backup()` (`:117-136`) goes straight from `$dumpResult` to `$this->store->put(...)` with no size assertion, then TOUCHES THE WATCHDOG HEARTBEAT (`:170`).

Consequence: a missing/empty backup is NOT detected by the no-show watchdog, because the failure itself refreshes the heartbeat. A host believes it has DB backups and does not.

A real-but-empty dump is entirely plausible: a misconfigured `tables` whitelist, or `pg_dump` against an empty schema with no matching objects.

**Fix:** in BOTH dumpers, after building `DumpResult`, throw `BackupException` when `spoolBytes() === 0`. AND/OR make `DatabaseBackupService` refuse a zero-byte `put()` result BEFORE `upsertRun()`/`touch()`. **The heartbeat must NOT be touched on a failed dump** — that is the part that defeats the watchdog, so make sure your fix covers it and say explicitly how.

## ALSO FIX (cheap, same files)
- **D6** `BackupScheduleSpec::describe()` (`BackupScheduleSpec.php:86`) instructs `Set teleclient.store.backup.schedules=temporal`. The provider actually reads `teleframe.store.backup.schedule.publisher` (`StoreBackupServiceProvider.php:398`), and `grep -rn "backup.schedules" src/Laravel/config/` returns NOTHING. An operator can follow that line to the letter and get nothing. Fix the string. (If `BackupScheduleSpec.php` is outside your file list and you would collide, REPORT it instead of reaching for it.)

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Do NOT hand-edit generated artifacts.
- Every fix MUST come with a test that FAILS if you restore the defect (falsifiable). For D2 the test must prove the heartbeat is NOT touched on a zero-byte dump.
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/Backup/BackupCommandTest.php` and the dumper test file — green INCLUDING your new tests
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) Each defect: change + file:line + the falsifiable test; (2) where you put each guard and WHY that spot cannot be bypassed; (3) explicit proof the heartbeat is no longer touched on a zero-byte dump; (4) a NEGATIVE CONTROL for both; (5) whether you could reach `DatabaseBackupService.php` (it may be outside your file list — if the only correct fix lives there, REPORT it clearly rather than reaching outside your ownership); (6) every command with exit code. Confirm you did NOT commit and did NOT touch files outside your list.

I'll start by orienting in the repo and locating the files I own.

Dumpers are at `src/Teleframe/Store/Backup/`. Note `tests/Backup/BackupCommandTest.php` doesn't appear to exist — I'll verify. Let me read the core files.

`tests/Console/BackupCommandTest.php` is the real test path (the brief said `tests/Backup/`). Let me read BackupRunner and the dumpers.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

Resuming. Let me first check whether partial work landed on disk in my owned files.

No partial edits landed — clean start. Reading the remaining pieces.

Now the service that consumes the dump (read-only — outside my ownership) and the existing test style.

D6 confirmed (and `BackupScheduleSpec.php` is outside my list — I'll report it, not touch it). Now the command test harness.

Now let me see the service constructor and its existing test, so I can build a real heartbeat proof inside a file I own.

Now I'll implement. **FIX-1** in `BackupRunner::run()` — hoisting `collectFiles()` so the guard sits before the manifest write:

Now **FIX-2** — the zero-byte guard in both dumpers:

Now let me verify syntax and check the touched lines before writing tests.

Now the falsifiable tests. **D1 test** in the command test file (the real `tests/Console/BackupCommandTest.php` — the brief's path `tests/Backup/BackupCommandTest.php` doesn't exist):

Now the D2 tests — the dumper-level guard plus the end-to-end heartbeat proof, in the two dumper test files I own.

Those LSP diagnostics are on pre-existing lines (shifted by my insert) — AGENTS.md flags LSP noise as non-authoritative; phpstan is the real gate. Now the same for MySQL, plus the **end-to-end heartbeat proof**:

Now the end-to-end heartbeat proof — a **real** `DatabaseBackupService` + **real** watchdog, driven by my real dumper:

LSP "Undefined type" noise is expected per AGENTS.md. Now the real gates — running the tests:

The `use` block reverted (shared worktree). Re-applying and verifying immediately:

All 16 green. Now the critical falsifiability check — **temporarily restore each defect and confirm the tests fail**. Using `/tmp` copies (never git):

Both D2 tests fail with the guard disabled. Now the **direct proof of the original defect** — that the heartbeat *was* touched pre-fix:

**Smoking gun captured**: `bytes=0`, ledger row written, and the heartbeat **TOUCHED at unix 1791866788** — the failure refreshed the very alarm meant to catch it. Now restoring the fix and re-running the identical probe:

Definitive. Now the **D1 falsifiability check** — disable the runner guard and confirm the command tests fail:

All three D1 tests fail with the defect restored — including `Expected status code 1 but received 0`, the exact defect. Restoring the fix and running the full gate set:

One assertion issue: the long temp path is wrapped by console output width. Tightening it to a short unique token:

Not wrapping, apparently — let me print the actual message to see what's really emitted.

Message contains the path — so the console is truncating. Confirming that hypothesis before I write it into a test:

The rendering does contain the path, so my assumption was wrong. Let me get the actual captured output from the test context rather than guess:

`Artisan::output()` is empty — a different buffer, so that probe was uninformative. Rather than reverse-engineer console internals, I'll assert **exact message content at the runner level** (no console between) and keep the CLI test on exit code + short tokens. That's better design anyway:

Now simplify the CLI-level naming test to robust short tokens:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: parent turn interrupted, resume backup zero-guard fix
