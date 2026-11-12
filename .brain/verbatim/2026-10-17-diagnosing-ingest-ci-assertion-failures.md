ROOT-CAUSE AND FIX two CI assertion failures. Repo: /home/codeh/Documents/projects/teleframe

Both are in tests/Ingest, and both smell like the SAME class of bug — a test depending on shared/global state rather than on the behaviour it names.

FAILURE 1 — shard-7:
  MeRezaRezaei\Teleframe\Tests\Ingest\MirrorRedeliveryTest::test_the_same_fact_delivered_twice_raises_nothing_and_does_not_duplicate
  Failed asserting that 660 is identical to 406.
  (1249 tests in that shard, 12001 assertions, 23 skipped)

FAILURE 2 — shard-8:
  MeRezaRezaei\Teleframe\Tests\Ingest\MirrorIngesterFactoryRoutingCacheTest::test_provided_cache_is_wired_into_the_built_router_and_wins_over_db
  Failed asserting that 267 is equal to 10 or is less than 10.
  (531 tests, 6712 assertions)

Both numbers (660, 406, 267, 10) look like COUNTS of rows/facts/entities.

CONTEXT YOU MUST ACCOUNT FOR — this is important and recent:
`tests/Ingest/Concerns/RunsMigrations.php` was just changed to use Laravel's `DatabaseTruncation` (migrate ONCE, truncate between tests) instead of re-running the migration dial per test method. The previous model was one migration per test method, so each test started from a fresh database. The new model shares ONE migrated database and truncates between tests.

Your first hypothesis to TEST (not assume): these two tests were only ever passing because the per-test migration gave them a clean slate, and they now leak state across methods, or they double-count because the shared database already holds rows. Establish whether the failures are (i) real product bugs now visible, (ii) genuine test-isolation leaks, or (iii) stale expectations. These have very different fixes — do not paper over with a changed number.

METHOD:
1. Reproduce each locally and paste the failure.
2. Run each test file ALONE, then run the whole `tests/Ingest` directory, then run the specific pair TOGETHER. If alone-pass / together-fail, it is an isolation leak and you have your cause. If it fails alone too, it is not the harness change — chase the real cause.
3. State the root cause with file:line before fixing.
4. Fix the CAUSE. If it is a test-isolation leak, fix the test's setup or the isolation, NOT by loosening the assertion.

HARD RULES: `preg_*()` banned in src/**. Never edit an `@generated` file. Do NOT touch tests/Ingest/Concerns/RunsMigrations.php or IngestTestCase.php — another agent owns that file; if you believe it is the culprit, REPORT that instead of editing it. Do not commit.

GATE:
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 300 vendor/bin/phpunit tests/Ingest/MirrorRedeliveryTest.php --testdox
  timeout -k 5 300 vendor/bin/phpunit tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php --testdox
  timeout -k 5 900 vendor/bin/phpunit tests/Ingest --stop-on-failure

REPORT BACK: for EACH failure — alone result, together result, root cause with file:line, whether it is (i) product bug / (ii) isolation leak / (iii) stale expectation, the fix, and GREEN evidence pasted.

I'll start by setting the goal, then reproduce both failures.

Both pass alone. Now the whole directory:

The reported test name was wrong — that assertion is in `tests/Schema/ModelGeneratorTest.php:338`. Let me confirm and run it alone.

Locally reproducible in shard-7 (the operator's test name was misattributed). Now bisecting which preceding file poisons it:

No single file poisons it. Let me instrument to see the actual breakdown in both green and red runs:

Another agent is editing these exact files right now. Let me check:

The other agent is concurrently fixing the first failure. Let me verify what actually exists for failure 2:
