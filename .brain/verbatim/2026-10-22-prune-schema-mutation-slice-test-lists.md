You are a subagent working in /home/codeh/Documents/projects/teleframe (PHP/Laravel package, PHPUnit). Do not ask questions; derive answers from the repo. If your tooling supports nested delegation you may fan out parallel subagents, but you MUST collect every task_id with get_delegation_status before finishing; never leave one running.

OBJECTIVE: make the four Schema mutation slices measurable. They currently time-skip most mutants because Infection 0.35.8 computes a mutant's nominal test time as the SUM of the durations of every test that COVERS the mutated line; when that sum >= the config's `timeout: 120`, the mutant is booked as SKIPPED, and 80%+ skips makes the MSI meaningless. The fix is to shorten each slice's PHPUnit test list so each suite runs comfortably under 120s (target <100s, headroom included). Slicing is deliberate: a test dropped from one slice is still owned by another slice, so per-suite pruning does not lose project-wide coverage.

FILES YOU OWN (edit only these): infection/schema-core/phpunit.xml, infection/schema-handler/phpunit.xml, infection/schema-ingest/phpunit.xml, infection/schema-mirror/phpunit.xml. The matching configs infection/schema-*.json5 are already committed with `source` = src/Schema minus Generated/, schema/, skills/, config/, and `timeout: 120`; do NOT change the configs or src/.

STEP 1 — MEASURE, don't guess. For each slice run:
  /usr/bin/time -f 'WALL %e' timeout -k 5 900 vendor/bin/phpunit -c infection/schema-<slice>/phpunit.xml --log-junit /tmp/schema-<slice>-junit.xml --do-not-cache-result
Known baseline: schema-ingest was 146.6s / 358 tests / 1857 assertions; schema-mirror was >280s / 333 tests. Parse /tmp/schema-*-junit.xml for per-testcase `time` attributes (PHP, not shell pipelines): list the slowest files (sum per test file) for each slice.

STEP 2 — PRUNE with a rule. From each slice's phpunit.xml remove whole <file> entries that dominate runtime (e.g. DB/FK integration tests such as tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php, EveryClassifiedEndpointIngestsTest.php, MirrorUpdateIngesterTest.php, MessageChildSetParityTest.php — measure first, do not assume) until the suite is <100s. Before removing a file, check it is not the ONLY fast coverer of some src/Schema/{Eloquent,Generator,Mirror} file inside that slice: grep the test file for the classes it exercises, and keep at least one test file per source area. Prefer removing the slowest integration file that another slice also covers. Keep the XML well-formed and keep its existing header comment accurate (update the stated target/count if it becomes wrong).

STEP 3 — VERIFY. Re-run every edited suite with the same command, report exact WALL time and PHPUnit counts before/after, and confirm all four are <120s (state the margin). Also run `php -r` simple XML load (simplexml_load_file) on each edited file to prove well-formedness.

HARD CONSTRAINTS:
- Do NOT run Infection at all (full runs are multi-hour; that is the main agent's step after your pruning). Do not run tests outside tests/Schema, tests/Ingest, tests/Mirror, tests/Handler, tests/Identity, tests/Backfill, tests/New, tests/Passport lists already in the slice XMLs.
- Do NOT git commit, git checkout, git reset. Another agent edits tests/Bus concurrently — stay out.
- Do not delete test files from the repo; only remove entries from the slice XMLs.

RETURN:
1. Per-slice table: before WALL + tests/assertions | after WALL + tests/assertions | files removed.
2. The slowest-10 files per slice from the JUnit parse with their summed seconds (the measurement that justified each removal).
3. Well-formedness proof and exact commands.
4. Any suite you could not get under 100s, with the slowest remaining files and a proposed next cut.

## Result

### 1. Per-slice before/after

| slice | before WALL | before tests/asserts | after WALL | after tests/asserts | files removed |
|---|---|---|---|---|---|
| schema-core | 309.47s | 292 / 25285 | 67.77s | 267 / 24719 | 4 |
| schema-handler | 129.40s | 159 / 1566 | 12.53s | 143 / 544 | 2 |
| schema-ingest | 114.22s | 358 / 1857 | 32.76s | 346 / 1615 | 2 |
| schema-mirror | 837.55s | 333 / 20775 | 74.02s | 201 / 18656 | 14 |

All four are under 100s (margins: 32.23, 87.47, 67.24, 25.98).

Removed files:
- core: `FidelityAuditIsCurrentTest`, `RelationGraphIsCurrentTest`, `EveryForeignKeyIsReachableThroughARelationTest`, `EveryRelationConstrainsItsWholeDeclaredKeyTest`
- handler: `EveryClassifiedEndpointIngestsOnMysqlTest`, `RelationGraphTraversesOnMysqlTest` (MySql section now empty)
- ingest: `LiveUpdatesLandWithoutFkLossTest`, `MirrorUpdateIngesterTest`
- mirror: 14 FK-family/DB-integration files (`UpdateDifferencesMiscFamilyForeignKeyTest`, `TfDialogFiltersFamilyForeignKeyTest`, `TenantAccountForeignKeyTest`, `TfDialogFiltersIdWidenTest`, `TfChannelParticipantsFamilyForeignKeyTest`, `TfSavedStarGiftsFamilyForeignKeyTest`, `TfBotFamilyForeignKeyTest`, `TfUsersFamilyForeignKeyTest`, `TfChannelsFamilyForeignKeyTest`, `TfMessagesFamilyForeignKeyTest`, `TfTodoListsTitleTextRequiredTest`, `TfMessagesServiceIsNotAChildTest`, `EveryFkableRelationHasAConstraintTest`, `RejectedRowCostsOneRowTest`)

### 2. Slowest-10 per slice (baseline JUnit parse)

core: FidelityAuditIsCurrentTest 123.92, RelationGraphIsCurrentTest 49.48, EveryForeignKeyIsReachableThroughARelationTest 43.43, ModelGeneratorTest 18.85, AdditiveMigrationOwnsEachColumnExclusivelyTest 18.52, AdditiveColumnMigrationRollsBackItsOwnColumnsTest 18.00, EveryRelationConstrainsItsWholeDeclaredKeyTest 13.61, AnUpdateIsReadableBackThroughItsRelationsTest 7.33, EveryUpdateEndpointIsClassifiedTest 5.36, RegenerateModelCoverageGateTest 3.04
handler: EveryClassifiedEndpointIngestsOnMysqlTest 112.31, ReplayedHistoryPageConvergesTest 7.20, CrossAccountQueryTest 7.12, MtprotoPassportClaimsTest 1.52, RelationGraphTraversesOnMysqlTest 0.79, BindingsTest 0.12, PlainPhpLoadTest 0.05, LiveLayerGapReportTest 0.03, DispatcherTest 0.02, UpdateValueObjectsTest 0.02
ingest: LiveUpdatesLandWithoutFkLossTest 52.61, MirrorUpdateIngesterTest 22.24, EveryClassifiedEndpointIngestsTest 9.85, RepeatedEntityConvergesTest 8.08, MessageChildSetParityTest 7.98, MirrorChunkSyncTest 6.02, MirrorDeclaredSourcesPlaceRowTest 1.33, NestedEdgePlacesRealValuesTest 1.32, EveryCataloguedTableIsReachableTest 1.22, DeleteUpdateRemovesTheMessageTest 0.72
mirror: UpdateDifferencesMiscFamilyForeignKeyTest 110.03, TfDialogFiltersFamilyForeignKeyTest 104.55, TenantAccountForeignKeyTest 70.58, TfDialogFiltersIdWidenTest 69.95, TfMessagesFamilyForeignKeyTest 66.46, TfChannelParticipantsFamilyForeignKeyTest 57.46, TfSavedStarGiftsFamilyForeignKeyTest 56.75, TfBotFamilyForeignKeyTest 56.45, TfUsersFamilyForeignKeyTest 46.15, TfChannelsFamilyForeignKeyTest 44.60

### 3. Well-formedness proof + exact commands

Well-formedness (all OK):
```
php -r 'foreach (["core","handler","ingest","mirror"] as $s) { echo simplexml_load_file("infection/schema-$s/phpunit.xml") ? "OK: $s\n" : "FAIL: $s\n"; }'
```

Measurement/verification command used:
```
/usr/bin/time -f 'WALL %e' timeout -k 5 900 vendor/bin/phpunit -c infection/schema-<slice>/phpunit.xml --log-junit /tmp/schema-<slice>-junit.xml --do-not-cache-result
```

### 4. Suites not under 100s

None. All four finished under 100s with margins above.
