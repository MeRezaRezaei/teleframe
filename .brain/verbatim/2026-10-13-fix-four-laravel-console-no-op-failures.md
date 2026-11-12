FIX lane (your exclusive zone: src/Laravel/Console/** and tests/Laravel/Console/** only). Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

A prior audit lane swept all 23 console command classes and confirmed four REAL defects of the "reports success, did nothing" class. Fix all four. Each was verified by code reading, so confirm each in the code before changing it.

1. src/Laravel/Console/TstoreCommand.php around line 468 — `tstore schedules --install` returns exit 0 when NullSchedulePublisher::install() returns `skipped` for every id. Nothing was installed, success was reported.
2. src/Laravel/Console/PassportCommand.php around line 149 — `passport flush` reports success having deleted nothing, because it calls clear('') and an empty string matches no issued key.
3. src/Laravel/Console/AppCommand.php around line 135 — `app calls --install` has the same all-skipped hole as #1.
4. src/Laravel/Console/BackupCommand.php around line 365 — `backup prune` returns 0 when it was skipped because another backup holds the set lock.

The contract to enforce in all four: a command whose work seam performed NO work must not report success. Return the artisan FAILURE constant and print the reason. A legitimate no-op (there genuinely was nothing to do) may exit 0 but MUST print why — the existing sweep test distinguishes HONEST_FAIL from LEGITIMATE_NOOP, so match whichever is honest for that command and say which you chose.

For each: write the failing test FIRST in the existing test class under tests/Laravel/Console/ (one test class per file — extend ConsoleCommandsCoverageTest or the matching existing class, do NOT create a new test file), watch it fail against the current code, then fix, then watch it pass.

CRITICAL SAFETY: never drive `teleframe:regenerate` unmocked in a test — its default --out is the package root and it calls wipe() on seven directories. Mock it like the existing sweep does. Never drive `backup run`, `ingest`, or `relay` for real — destructive.

Verify, quoting real output:
- timeout -k 5 600 vendor/bin/phpunit tests/Laravel/Console
- timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Console

HARD RULES: Never hand-edit @generated artifacts. Do NOT touch src/Teleframe/**, src/Core/**, src/Schema/**, composer.json, tests/Ingest/**, tests/Passport/**, tests/Backup/**, tests/Core/**, tests/Schema/** — other lanes own those and are editing them right now. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: one line per defect — file:line, HONEST_FAIL or LEGITIMATE_NOOP, what you changed. Then per-command exit code + last 3 lines.

I'll start by reading the four files to confirm each defect.

Now let me examine the seams involved in each defect.

All four confirmed. Let me look at the surrounding context for the backup prune and how existing tests drive these commands.

Now let me check the remaining details needed to write the tests.

I've confirmed all four defects. Let me examine the exact signatures/options I need for the tests.

Let me verify the container bindings I'll need for the tests.

Existing tests in other lanes' zones reference these paths. Let me check what they assert, since my fix must not break them.

I have the full picture. Let me check whether anything enumerates `src/Laravel/Console/` before deciding where to put shared logic.

Let me verify the container bindings the tests will rely on.

All four defects confirmed in code. Now writing the failing tests first.

All four defects confirmed. Now writing the failing tests first — test 1 in the existing `TstoreCommandTest` class:

Now test 3 (app calls --install) in `ConsoleCommandsCoverageTest`:

Stale-autoload noise per AGENTS.md, except the three genuinely missing imports. Adding them:

Now tests 2 and 4. Both need their own test classes since neither has one in my zone — but the rule says extend existing classes. Let me check:

No passport/backup test class exists in my zone, so both go into `ConsoleCommandsCoverageTest` as required:

Adding the imports and the `HeldBackupLockConnection` class at the end of the file:

Now appending the lock-connection double at the end of the file:

Now watching all four tests fail against the current, unfixed code:

The import didn't land. Let me check:

The `PhpRedisConnection` import is missing — adding it in alphabetical position:

All remaining diagnostics are the pre-existing stale-autoload noise. Now running to confirm the four tests fail:

All four fail exactly as predicted — each got exit 0 where the contract demands1. Now the fixes.

Now fix 1 — `TstoreCommand::schedules()`:

Aligning the test assertion with the exact printed string:

Now fix 2 — `AppCommand::calls()`. It needs the same predicate; it's a separate class, so I'll duplicate the small helper rather than couple the two commands:

Now adding the `isSkippedStatus` helper to `AppCommand`:

Now fix 3 — `PassportCommand::flush()`:

Now fix 4 — `BackupCommand::pruneAction()`, the held-lock skip:

The exit code is right; my assertion text drifted from the message I wrote. Fixing the assertion:

All57 pass. Now checking whether my changes broke tests in other lanes' zones — several of those tests exercise these exact commands:

Two tests in other lanes' zones encode the old (defective) contract. Let me find every affected test across the repo:

Four tests in other lanes' zones encode the old defective contract. Let me run phpstan, then examine each conflict:

Let me confirm each cross-lane failure genuinely encodes the old contract rather than catching a regression I introduced:

All four cross-lane failures assert the exact exit-0 contract the task told me to replace. Let me capture the real per-command exit codes and output tails with a temporary probe test:

I left a stray unused import in the probe file; removing it and running:

Three confirmed; the fourth needs the lock double (which lives in the other test file, not autoloaded). Defining it inline:

All four confirmed at exit 1. Removing the temporary probe and running the final verification:

All four defects fixed. (`LoginCommand.php` and `ReindexSearchCommand.php` were already modified/untracked by another lane — I did not touch them.)

## Per defect

**1. `src/Laravel/Console/TstoreCommand.php:452-497` — HONEST_FAIL.** `schedules()` counted armed ids via a new `isSkippedStatus()` and returns `self::FAILURE` when the spec was non-empty but every id was a skip, printing `NOTHING ARMED: … Nothing was installed, so this exits non-zero…`. The status table still prints first (which schedules *would* have been armed is the actionable half). The success line now reports `$armed of $rows` rather than a bare count.

**2. `src/Laravel/Console/PassportCommand.php:143-172` — HONEST_FAIL.** `flush()` still calls `clear('')` but no longer claims success; returns `self::FAILURE` printing `NONCE REGISTRY NOT FLUSHED: deleted nothing…`. I chose FAILURE over NOOP because no registry exposes a count, so the command *cannot* honestly claim "there was nothing to flush" either — and the real fix needs a listing surface on `NonceRegistry`, which is `src/Teleframe/**` and outside my zone. The message names that gap rather than papering over it.

**3. `src/Laravel/Console/AppCommand.php:126-165,275-282` — HONEST_FAIL.** Same rule for `calls --install`, with its own `isSkippedStatus()` (duplicated deliberately rather than coupling the two commands for a two-line prefix test). The empty-registry path is untouched and keeps its own SUCCESS verdict.

**4. `src/Laravel/Console/BackupCommand.php:351-377` — HONEST_FAIL.** The held-lock branch now errors and returns `self::FAILURE` *before* the `pruned === 0 → SUCCESS` early return, so the lock short-circuit cannot read as a clean count. Deliberately scoped: the lock-**unavailable** path (Redis down, prune really walked) still returns SUCCESS, which is what keeps this a distinct verdict rather than "pruned 0 means failure".

## Per-command exit code + last 3 lines

```
### teleframe:tstore schedules --install => exit 1
    | tstore-registry-sweep  | teleframe:tstore sync  | 86400            | skipped (null schedule driver) |
    +------------------------+------------------------+------------------+--------------------------------+
    NOTHING ARMED: the schedule seam skipped all 2 schedule(s) — see the status column above for why. Nothing was installed, so this exits non-zero rather than reporting a successful arm.

### teleframe:passport flush => exit 1
    NONCE REGISTRY NOT FLUSHED: deleted nothing. clear() is per-nonce and an empty string is not an issued nonce, so this swept nothing — outstanding login nonces are still live and still consumable. A whole-registry sweep needs a listing surface the NonceRegistry interface does not yet expose.

### teleframe:app calls --install => exit 1
    | app-call-echo-bot-status-ping-e1211890f8b9 | skipped (null schedule driver) |
    +--------------------------------------------+--------------------------------+
    NOTHING ARMED: the schedule seam skipped all 1 app-call schedule(s) — see the status column above for why. Nothing was installed, so this exits non-zero rather than reporting a successful probe-install.

### teleframe:backup prune (lock held) => exit 1
    SKIPPED: prune set=default was NOT run — a backup holds the set lock, so nothing was scanned and nothing was deleted. Re-run once that backup finishes; this exits non-zero so a cron does not read a prune that never ran as a clean one.
    prune set=default {scanned:0, pruned:0}
```

## Verification

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Laravel/Console
OK, but some tests were skipped!
Tests: 57, Assertions: 148, Skipped: 1. EXIT=0   (the 1 skip is pre-existing)

$ timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Console
 [OK] No errors                                  EXIT=0
```

All four new tests were written first and watched fail with `Failed asserting that 0 is identical to 1` before the fixes.

## Blocker for the owning lanes — 4 tests encode the old contract

Each of these asserts the exact exit-0 behaviour the task told me to replace, so they now fail. They are all **outside my zone** and I did not edit them:

- `tests/Passport/PassportCommandTest.php:382` `test_flush_returns_success` — asserts `SUCCESS` + `'Nonce registry flushed'`
- `tests/App/AppCommandTest.php:127` `test_calls_install_probes_through_the_null_schedule_seam` — asserts `SUCCESS` + `'Probe-installed 1 app-call schedule(s)'`
- `tests/Laravel/TstoreScheduleArmingTest.php:224` `test_the_shipped_default_stays_null_and_says_skipped_rather_than_pretending` — asserts `SUCCESS`; its "prints what WOULD have been armed" half still passes
- `tests/Backup/BackupStalenessTest.php:298` `test_prune_does_not_warn_when_the_lock_is_held_by_a_backup` — asserts `assertExitCode(0)`; its "must not print the no-lock warning" intent still holds

Each needs its expected exit flipped to `FAILURE` plus a message assertion. I verified my changes don't regress the neighbouring behaviour they protect: the Temporal-armed `--install` paths, re-arming idempotence, lock-*unavailable* prune, and all `backup run`/restore/verify paths are still green. Nothing committed.
