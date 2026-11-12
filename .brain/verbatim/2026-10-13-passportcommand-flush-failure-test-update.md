TEST lane. Your exclusive file: /home/me/Documents/projects/teleframe/tests/Passport/PassportCommandTest.php — that ONE file only. Do not edit any other file.

Context: `teleframe:passport flush` was just changed in src/Laravel/Console/PassportCommand.php. It used to call clear('') — an empty string matches no issued nonce — so it deleted nothing yet printed 'Nonce registry flushed' and returned exit 0. It now returns the artisan FAILURE exit code and prints 'NONCE REGISTRY NOT FLUSHED: deleted nothing. ...'.

Your job: update the test at tests/Passport/PassportCommandTest.php around line 382, currently named test_flush_returns_success.
- Rename it to describe the new honest contract (test_flush_reports_failure_when_it_deleted_nothing or similar).
- Flip the expected exit code from SUCCESS to FAILURE and assert the new printed message.
- Read the current implementation first and assert the EXACT string and exit code it produces — do not copy this brief's wording blindly, verify it.
- Keep the rest of that test class untouched.

Verify, quoting real output:
- timeout -k 5 300 vendor/bin/phpunit tests/Passport/PassportCommandTest.php
- timeout -k 5 300 vendor/bin/phpunit tests/Passport

HARD RULES: one test class per file, edit in place. Zero regex in src (src/Laravel is allow-listed but don't add regex). Do NOT touch src/Laravel/Console/**, src/Teleframe/**, src/Core/**, src/Schema/**, composer.json, or any other test file — other lanes own them. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the test's old name and new name, then per-command exit code + last 3 lines.

I'll start by reading the current implementation and the test.

Done.

**Old name:** `test_flush_returns_success`
**New name:** `test_flush_reports_failure_when_it_deleted_nothing`

Verified against `src/Laravel/Console/PassportCommand.php:143-173` — it calls `clear('')` then `$this->error(...)` and returns `self::FAILURE`. Asserted strings are the verbatim concatenation from lines 167-169: `NONCE REGISTRY NOT FLUSHED: deleted nothing.`, `outstanding login nonces are still live and still consumable`, `A whole-registry sweep needs a listing surface` — plus a negative assertion that `Nonce registry flushed` is gone. Rest of the class untouched; no other file edited.

**`timeout -k 5 300 vendor/bin/phpunit tests/Passport/PassportCommandTest.php`** — exit 0
```
Time: 00:00.218, Memory: 55.00 MB
OK (15 tests, 70 assertions)
```

**`timeout -k 5 300 vendor/bin/phpunit tests/Passport`** — exit 0
```
Time: 00:15.501, Memory: 63.00 MB
OK (397 tests, 1760 assertions)
```

One note: the LSP diagnostic `Undefined method 'registerCommand'` on line 41 is pre-existing noise (stale autoload), not introduced by this change — the file's authority is `composer verify`.
