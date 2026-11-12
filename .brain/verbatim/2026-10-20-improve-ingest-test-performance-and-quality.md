Improve Ingest test performance and test quality in tests/Ingest/.

Current state: Ingest tests use migrate-once-truncate-per-method pattern (IngestTestCase.php). EntityAggregatorTest.php runs 5 tests in 12.6s.

Check for:
1. Test smells: if statements in test methods, conditional assertions
2. Slow tests that could use clock injection
3. Tests without assertions
4. Missing data providers where multiple similar test cases exist

Also check tests/Ingest/InjectableClockTest.php - see if it uses real sleep or fake clock.

Run the full Ingest suite and identify slowest tests. Report findings and fix any bare sleeps or test smells.

No bare sleeps in `tests/Ingest/` (grep found none). No conditional assertions in test methods; `if` statements are confined to helpers. No assertion-less test methods. `InjectableClockTest` uses neither real sleep nor a fake clock — it asserts the ingest path is clock-free (wire `date` stored verbatim; `UpdateIngestor` constructor params are `events, logger`).

Slowest suites (from full Ingest run, 562 tests / 7m49s):
- LiveUpdatesLandWithoutFkLossTest: 135.7s (8 tests)
- MirrorIngesterSeamTest: 125.0s (8)
- MirrorUpdateIngesterTest: 48.1s (4)
- IngestGateCommandTest: 38.1s (2)
- MirrorIngesterFactoryRoutingCacheTest: 31.4s (2)
- EntityAggregatorTest: 20.5s (5)

Per-test cost is dominated by first-process migration + per-method truncation of the 112-migration dial; no test-smell fixes applied.
