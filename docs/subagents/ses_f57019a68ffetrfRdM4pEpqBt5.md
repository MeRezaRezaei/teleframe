# Subagent report `ses_f57019a68ffetrfRdM4pEpqBt5`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Pin exact 8-failure catalog (HOTK read-only) (@explore subagent)
- started: 2026-09-16T06:53:59Z
- messages: 8
- tokens in/out/reasoning: 49504/1756/0

---

Here is the ledger:

```
SUITE: 3 failed / 28 passed / 4 skipped (52 assertions)
  Tests:    3 failed, 4 skipped, 28 passed (52 assertions)
BOOT: Laravel 12.10.2 | PHP 8.3.33 | Environment: local
MIGRATE: Ran=18 Pending=0

REDS:
tests/Feature/ExamEngineTest.php:28 test_complete_exam_flow | ExamEventTypeSeeder.php:23 → DB::table('exam_event_types')->insertOrIgnore() | Test setUp() seeds into missing table; DatabaseTransactions trait does NOT run migrations; table absent from in-memory SQLite | EXAM_ENGINE
tests/Feature/ExamEngineTest.php:28 test_fatal_error_logic | ExamEventTypeSeeder.php:23 → DB::table('exam_event_types')->insertOrIgnore() | Identical: setUp seeds before table exists; no RefreshDatabase trait to bootstrap schema | EXAM_ENGINE
tests/Feature/ExamEngineTest.php:28 test_cognitive_debt_accumulation | ExamEventTypeSeeder.php:23 → DB::table('exam_event_types')->insertOrIgnore() | Identical: setUp seeds before table exists; no RefreshDatabase trait to bootstrap schema | EXAM_ENGINE

CLEAN_FILE: /tmp/hotk_catalog.txt = clean
```

**Summary of the single root cause:** All 3 failures are the same bug. `ExamEngineTest` uses `DatabaseTransactions` (line 22), which only wraps each test in a rollback — it never creates tables. The `setUp()` at line 28 calls `ExamEventTypeSeeder`, which inserts into `exam_event_types`. That table requires the `2025_12_18_113848_create_hand_of_the_king_schema` migration to exist. Since `DatabaseTransactions` does not run migrations, the table is absent in the test SQLite database and all three tests hit `SQLSTATE[HY000]: General error: 1 no such table: exam_event_types`. The fix is either (a) swap `DatabaseTransactions` for `RefreshDatabase` + `$this->seed()` in `setUp`, or (b) add `RefreshDatabase` alongside `DatabaseTransactions` (redundant but works), or (c) create the table in the test's `setUp` without relying on the seeder.

**Skipped tests (4, not RED):** `ApiTokenPermissionsTest`, `CreateApiTokenTest`, `DeleteApiTokenTest` — skipped because "API support is not enabled." `RegistrationTest` — 1 of 3 sub-tests skipped for same reason. These are WARN/skip, not failures.
