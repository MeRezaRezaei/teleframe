TEST lane. Your exclusive file: /home/me/Documents/projects/teleframe/tests/Laravel/TstoreScheduleArmingTest.php — that ONE file only. Do not edit any other file.

Context: `teleframe:tstore schedules --install` was just changed in src/Laravel/Console/TstoreCommand.php. When NullSchedulePublisher::install() returns 'skipped' for every id, the command used to report success while arming nothing. It now counts only genuinely armed ids, returns the artisan FAILURE exit code, and prints a 'NOTHING ARMED: ...' line AFTER the status table (the table is still printed, because "which schedules WOULD have been armed" is the actionable half). The Temporal-armed --install path is unchanged and still returns SUCCESS.

Your job: update the test in tests/Laravel/TstoreScheduleArmingTest.php around line 224, currently named test_the_shipped_default_stays_null_and_says_skipped_rather_than_pretending.
- Its "prints what WOULD have been armed" half still passes and is the more valuable half — keep that assertion intact.
- Its exit-code assertion must flip from SUCCESS to FAILURE, and you should add an assertion on the new 'NOTHING ARMED' line.
- Read the current implementation first and assert the EXACT exit code and message it produces.
- Rename the test to match the new contract.

Verify, quoting real output:
- timeout -k 5 300 vendor/bin/phpunit tests/Laravel/TstoreScheduleArmingTest.php
- timeout -k 5 300 vendor/bin/phpunit tests/Laravel

HARD RULES: one test class per file, edit in place. Zero regex in src/Teleframe and src/Core is absolute. Do NOT touch src/Laravel/Console/**, src/Teleframe/**, src/Core/**, src/Schema/**, composer.json, or any other test file — other lanes own them. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the test's old name and new name, then per-command exit code + last 3 lines.

I'll start by reading the test file and the implementation.

**Old name:** `test_the_shipped_default_stays_null_and_says_skipped_rather_than_pretending`
**New name:** `test_the_shipped_default_stays_null_says_skipped_and_exits_failure_rather_than_pretending`

Assertions now pin the exact contract read from `TstoreCommand::schedules()`: `assertSame(FAILURE, $exit)`, `'NOTHING ARMED: the schedule seam skipped all 2 schedule(s)'`, `'Nothing was installed, so this exits non-zero'`, plus the kept `'skipped (null schedule driver)'` and both table rows (`tstore-hot-cache-prune`, `tstore-registry-sweep`). Class docblock property 4 updated to state the non-zero exit.

```
timeout -k 5 300 vendor/bin/phpunit tests/Laravel/TstoreScheduleArmingTest.php
```
exit 0
```
Time: 00:00.232, Memory: 55.00 MB
OK (10 tests, 30 assertions)
```

```
timeout -k 5 300 vendor/bin/phpunit tests/Laravel
```
exit 0
```
Time: 02:56.865, Memory: 135.00 MB
OK, but some tests were skipped!
Tests: 467, Assertions: 1881, Skipped: 1.
```
