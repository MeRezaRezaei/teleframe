TEST lane. Your exclusive file: /home/me/Documents/projects/teleframe/tests/App/AppCommandTest.php — that ONE file only. Do not edit any other file.

Context: `teleframe:app calls --install` was just changed in src/Laravel/Console/AppCommand.php. When the schedule seam returns 'skipped' for every id, the command used to print 'Probe-installed N app-call schedule(s)' and return exit 0 while nothing was installed. It now counts only genuinely armed ids, returns the artisan FAILURE exit code, and prints a 'NOTHING ARMED: ...' line. The empty-registry path is deliberately unchanged and still returns SUCCESS.

Your job: update the test in tests/App/AppCommandTest.php around line 127, currently named test_calls_install_probes_through_the_null_schedule_seam.
- Read the current implementation first and decide honestly whether this test's INTENT still holds. It was written to prove the null seam is honestly reported as 'skipped' rather than pretended. That intent SURVIVES and is now stronger: the honest report is now a non-zero exit. Keep the intent, flip the expected exit code to FAILURE, and assert the new 'NOTHING ARMED' message plus the unchanged per-row 'skipped (null schedule driver)' status text.
- Rename the test to match the new contract.
- Keep the rest of that test class untouched.

Verify, quoting real output:
- timeout -k 5 300 vendor/bin/phpunit tests/App/AppCommandTest.php
- timeout -k 5 300 vendor/bin/phpunit tests/App

HARD RULES: one test class per file, edit in place. Zero regex in src/Teleframe and src/Core is absolute. Do NOT touch src/Laravel/Console/**, src/Teleframe/**, src/Core/**, src/Schema/**, composer.json, or any other test file — other lanes own them. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the test's old name and new name, then per-command exit code + last 3 lines.

I'll start by reading the current implementation and the test file.

Confirmed: `'Probe-installed'` no longer exists anywhere in `src/`. The refusal path is `status !== [] && armed === 0` → `$this->error('NOTHING ARMED: …')` + `return self::FAILURE`, and the success line (`… armed through the schedule seam`) is not reached. The old test asserted the exact no-op success the change removes — its intent (the null seam is reported honestly) survives, and the honest report is now the exit code.

The one LSP diagnostic is on line 34 (`registerCommand`), pre-existing and untouched by me — the stale-autoload noise AGENTS.md calls out, with `composer verify` as the authority. Now verifying:

13 passed. Let me confirm the renamed test is actually collected by its new name (not silently skipped), and run the whole `tests/App` directory.

Collected under the new name, and the assertions bite: `NOTHING ARMED` is a string that only exists in the new refusal branch, so a regression to the old SUCCESS path fails on `assertSame(FAILURE, …)` and on the positive message. Now the directory run:

Let me confirm I touched only my one file, and that the change is still uncommitted.

Other lanes' changes are in the tree, but my diff is confined to my one file. Nothing committed.

## Result

**Old name:** `test_calls_install_probes_through_the_null_schedule_seam`
**New name:** `test_calls_install_refuses_loud_when_the_null_schedule_seam_arms_nothing`

The intent survived — and I confirmed it honestly before editing. The old test asserted `'Probe-installed 1 app-call schedule(s)'` and `SUCCESS`, which is precisely the no-op lie the change removes; that string now exists nowhere in `src/`. What the test was really for — *the null seam is reported honestly rather than pretended* — is now stronger, because the honest report is the exit code, not just the per-row text. So: exit code flipped to `FAILURE`, new `NOTHING ARMED` message asserted, per-row `'skipped (null schedule driver)'` still asserted, plus `assertStringNotContainsString('armed through the schedule seam')` so a future refactor can't re-add the success summary behind a passing exit-code check. Docblock records why both halves matter (the per-row status was always printed and was never enough) and why the empty-registry `SUCCESS` path is deliberately not this case.

**Per-command, exit code + last 3 lines:**

| Command | Exit | Last 3 lines |
| --- | --- | --- |
| `vendor/bin/phpunit tests/App/AppCommandTest.php` | **0** | `Time: 00:00.320, Memory: 59.00 MB` / `OK (13 tests, 45 assertions)` |
| `vendor/bin/phpunit tests/App` | **0** | `.............................................. 101 / 101 (100%)` / `Time: 00:00.637, Memory: 63.00 MB` / `OK (101 tests, 355 assertions)` |

Also ran `--filter` on the new name with `--testdox`: `✔ Calls install refuses loud when the null schedule seam arms nothing` — `OK (1 test, 6 assertions)`. That confirms the rename is actually collected rather than silently matching nothing, and that the assertions bite: `NOTHING ARMED` exists only in the new refusal branch, so a regression to the old path fails on the exit code and the positive message.

Two notes worth your attention. The editor reported `Undefined method 'registerCommand'` at line 34 — pre-existing stale-autoload noise on a line I did not touch, and `AGENTS.md` names `composer verify` as the authority over LSP diagnostics; I did not run the full `composer verify` (credential scan + phpstan + smoke) since it is repo-wide and other lanes are mid-edit. Scope: `git diff --stat` shows `tests/App/AppCommandTest.php` as my only change (23 insertions, 3 deletions); the other modified files in `git status` are other lanes'. Nothing committed.
