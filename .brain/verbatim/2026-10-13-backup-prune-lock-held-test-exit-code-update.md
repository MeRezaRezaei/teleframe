TEST lane. Your exclusive file: /home/me/Documents/projects/teleframe/tests/Backup/BackupStalenessTest.php — that ONE file only. Do not edit any other file.

Context: `teleframe:backup prune` was just changed in src/Laravel/Console/BackupCommand.php. When another backup holds the set lock, prune short-circuits having scanned and deleted nothing, yet it used to return exit 0 — so a cron would read a prune that never ran as a clean one. It now returns the artisan FAILURE exit code and prints a 'SKIPPED: prune set=default was NOT run — a backup holds the set lock ...' line. The lock-UNAVAILABLE path (Redis down, prune really walked) is deliberately still SUCCESS.

Your job: update the test in tests/Backup/BackupStalenessTest.php around line 298, currently named test_prune_does_not_warn_when_the_lock_is_held_by_a_backup.
- Its intent — prune must NOT print the misleading no-lock warning while a lock IS held — still holds and must be preserved. Do not delete it.
- Its exit-code assertion must flip from exit 0 to FAILURE, and you should assert the new 'SKIPPED:' message naming the held lock.
- Also confirm the neighbouring lock-unavailable case still expects SUCCESS; if no test covers it, note that as a gap rather than adding a test to another file.
- Read the current implementation first and assert the EXACT exit code and message.

Verify, quoting real output:
- timeout -k 5 600 vendor/bin/phpunit tests/Backup/BackupStalenessTest.php
- timeout -k 5 600 vendor/bin/phpunit tests/Backup

HARD RULES: one test class per file, edit in place. Zero regex in src/Teleframe and src/Core is absolute. Do NOT touch src/Laravel/Console/**, src/Teleframe/Backup/BackupRunner.php, src/Teleframe/Store/**, src/Core/**, src/Schema/**, composer.json, or any other test file — other lanes own them. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the test's old name and new name, whether the lock-unavailable SUCCESS path is covered, then per-command exit code + last 3 lines.

I'll start by reading the current implementation and the test file.

Done — only `tests/Backup/BackupStalenessTest.php` touched (other lanes' modifications are theirs).

**Old name:** `test_prune_does_not_warn_when_the_lock_is_held_by_a_backup`
**New name:** `test_prune_fails_loudly_when_the_lock_is_held_by_a_backup`

Preserved intent, now asserted explicitly: `doesntExpectOutputToContain('ran WITHOUT the lock')` plus the unchanged `prune set=default {scanned:0, pruned:0}` line. Flipped to `assertExitCode(1)` and added the exact emitted message `SKIPPED: prune set=default was NOT run — a backup holds the set lock, so nothing was scanned and nothing was deleted.` (read from `BackupCommand.php:365-377`, which returns `self::FAILURE` on the acquired=false && unavailable=false path only).

**Lock-unavailable SUCCESS path: covered, not a gap.** `test_prune_warns_on_the_console_when_the_lock_is_unavailable` (same file, line 277) drives prune with no lock connection, walks for real (`{scanned:1, pruned:1}`) and asserts `assertExitCode(0)`. The held-lock test now cross-references it so the two verdicts are not confused later.

Commands:

| command | exit | last 3 lines |
| --- | --- | --- |
| `vendor/bin/phpunit tests/Backup/BackupStalenessTest.php` | 0 | `........8 / 8 (100%)` / `Time: 00:00.344, Memory: 57.00 MB` / `OK (8 tests, 22 assertions)` |
| `vendor/bin/phpunit tests/Backup` | 0 | `OK, but some tests were skipped!` / `Tests: 189, Assertions: 1102, Skipped: 1.` |
