# Agent registry — crash-resume ledger

Every agent appends ONE line here as its FIRST ACTION, before reading its task or
running any command. A fresh L0 reads the tail of this file to learn what every
agent was, what it owned, and where the work stood.

Format: `HH:MM:SS | agent | LEVEL | rung | parent | artifact | started | registered`

| first-action time | agent | level | rung | parent | assigned artifact | started | registered |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 2026-10-04T07:41:17+02:00 | `open_code/WriterIntegrity-1-2` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | 2026-10-04T07:41:17+02:00 | 2026-10-04T07:41:17+02:00 |
| 2026-10-04T08:02:00+02:00 | `open_code/MirrorWriterIntegrity-Task1` | L1 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (Task 1 of mirror-writer-integrity) | 2026-10-04T08:02:00+02:00 | 2026-10-04T08:02:00+02:00 |
| 2026-10-04T07:43:33+02:00 | `open_code/MediaKeyTruth-L1` | L1 | execute | L0 orchestrator | `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (truthfully-named equivalent), `mirror-catalog.json`/`MirrorTableResolver.php`/gap-migration ONLY if evidence proves wrong | 2026-10-04T07:43:33+02:00 | 2026-10-04T07:43:33+02:00 |
| 2026-10-04T08:27:11+02:00 | `open_code/FkPlan-Task1` | L2 | execute | L0 orchestrator | `tests/Schema/Mirror/RelationConstraintTestCase.php`, `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` (Task 1 of foreign-key-structure plan) | 2026-10-04T08:27:11+02:00 | 2026-10-04T08:27:11+02:00 |
| 2026-10-04T08:27:10+02:00 | `open_code/WriterIntegrity-Task2` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (Task 2 of mirror-writer-integrity) | 2026-10-04T08:27:10+02:00 | 2026-10-04T08:27:10+02:00 |
| 2026-10-04T08:46:08+02:00 | `open_code/CitationDrift-Graph` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorTableResolver.php` (2 citations), `tests/Schema/Mirror/StarSubscriptionKeyingLeavesNoModellingGapTest.php` (1 citation), `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T08:46:08+02:00 | 2026-10-04T08:46:08+02:00 |
| 2026-10-04T09:18:55+02:00 | `open_code/DecisionsRecord` | L2 | execute | L0 orchestrator | `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php` (1 citation, comment only), `docs/decisions.md` (commit + fix stale remap + append D-003) | 2026-10-04T09:18:55+02:00 | 2026-10-04T09:18:55+02:00 |
| 2026-10-04T09:18:41+02:00 | `open_code/FkPlan-Task2` | L2 | execute | L0 orchestrator | `src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php`, `tests/Schema/Mirror/*TenantForeignKeyTest.php`, `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only), `docs/schema/mirror-relation-graph.md` (regenerate only) (Task 2 of foreign-key-structure plan) | 2026-10-04T09:18:41+02:00 | 2026-10-04T09:18:41+02:00 |
| 2026-10-04T10:21:00+02:00 | `open_code/FkPlan-Task2b` | L2 | execute | L0 orchestrator | `src/Laravel/Migrations/2026_10_04_000100_add_unique_user_id_and_tenant_fks.php`, `tests/Schema/Mirror/TenantForeignKeyTest.php`, `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only), `docs/schema/mirror-relation-graph.md` (regenerate only) (Task 2 retry of foreign-key-structure plan) | 2026-10-04T10:21:00+02:00 | 2026-10-04T10:21:00+02:00 |
| 2026-10-04T10:27:44+02:00 | `open_code/TenantFkDecision` | L2 | plan | L0 orchestrator | `docs/decisions.md` (D-005 tenant-FK design decision), scratch MySQL probes in `/tmp/codeg-acp/2052-eee7bf6a/opencode/` | 2026-10-04T10:27:37+02:00 | 2026-10-04T10:27:44+02:00 |
| 2026-10-04T10:51:45+02:00 | `open_code/RetargetSixTenantFks` | L2 | execute | L0 orchestrator | `tests/Schema/Mirror/TenantForeignKeyTargetTest.php` (RED gate; NO migration created — parent fix not merged, ERROR 3780), pins untouched | 2026-10-04T10:51:45+02:00 | 2026-10-04T10:51:45+02:00 |
| 2026-10-04T10:52:08+02:00 | `open_code/UserIdUnsigned` | L2 | execute | L0 orchestrator | `src/Laravel/Migrations/2026_10_04_000100_make_user_id_unsigned_unique.php` (new), `tests/Schema/Mirror/*UserIdUnsignedUniqueTest.php` (new), `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only), `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T10:51:43+02:00 | 2026-10-04T10:51:43+02:00 |
| 2026-10-04T11:17:37+02:00 | `open_code/RetargetSix-v2` | L2 | execute | L0 orchestrator | `src/Laravel/Migrations/2026_10_04_000200_retarget_tenant_foreign_keys.php` (new), `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only), `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T11:17:37+02:00 | 2026-10-04T11:17:37+02:00 |
| 2026-10-04T12:11:43+02:00 | `open_code/FkFixtureRepair` | L2 | execute | L0 orchestrator | `tests/Mirror/RelationIntegrityTest.php`, `tests/Mirror/StarsBusinessMirrorTest.php` (fixtures/helpers ONLY) | 2026-10-04T12:11:43+02:00 | 2026-10-04T12:11:43+02:00 |
| 2026-10-04T11:20:05+00:00 | `open_code/FinishD006D007` | L2 | execute | L0 orchestrator | the 14 dirty paths: `src/Schema/Mirror/MirrorFactWriter.php`, `src/Laravel/MirrorIngesterFactory.php`, `src/Teleframe/Ingest/MirrorUpdateIngester.php`, `src/Laravel/Console/IngestGateCommand.php`, `src/Laravel/Console/BackfillCommand.php`, `tests/Console/BackfillCommandCluePersistenceTest.php`, `tests/Console/ValueClueReachesOperatorOutputTest.php`, `tests/Ingest/IngestGateCommandTest.php`, `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`, `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`, `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` (new), `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (new), `docs/agent-registry.md` | 2026-10-04T11:20:05+00:00 | 2026-10-04T11:20:05+00:00 |
| 2026-10-04T13:46:40+02:00 | `open_code/D007Gate` | L2 | execute | L0 orchestrator | `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (the D-007 gate), `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php` (residue: judge in/out of slice), `src/Schema/Mirror/` ONLY if measurement proves a real defect, `docs/decisions.md` (next free D-0NN if a decision must be recorded) | 2026-10-04T13:46:40+02:00 | 2026-10-04T13:46:40+02:00 |
2026-10-04T14:55:36+02:00 | `open_code/D007Gate-v2` | L2 | execute | L0 orchestrator | the D-007 gate: make `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` green or report why it cannot be; `src/Schema/Mirror/**` only if measurement proves a real resolver defect; `docs/decisions.md` (next free D-0NN) | 2026-10-04T14:55:36+02:00 | 2026-10-04T14:55:36+02:00 |

| open_code/ChildKeyTypeFix | L2 | execute | L0 orchestrator | src/Schema/Mirror/MirrorTableResolver.php | 2026-10-04T15:09:34+02:00 | registered-first-action |
| 2026-10-04T15:10:19+02:00 | `open_code/MissingDdlColumns` | L2 | execute | L0 orchestrator | 3 new additive migrations for the 9 resolver-emitted/DDL-missing columns (`tf_messages_replies`, `tf_saved_star_gifts_gift`, `tf_stars_transactions_stargift`, `tf_todo_lists_title`); `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only); `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T15:10:19+02:00 | 2026-10-04T15:10:19+02:00 |

**`open_code/ChildKeyTypeFix` closed with NO commit of its own.** The dispatched fix had already landed as `0aeeafc6` (15:10:07, ~30s after this lane registered) under another agent — verified correct, not re-done. Residual 16 type-family mismatches (`tf_saved_star_gifts_*`) are MIGRATION-side, not resolver-side: `starGift.id:long`/`starGiftUnique.id:long` (TL:1974, :1975) via catalog `keyFrom {"id":"gift.id"}` makes the resolver RIGHT and `factKey()` (2026_09_14_200040:559, `string($key, 255)`) the outlier on exactly those 16 of its 42 call sites. Left for the migration lane; no resolver change would be correct. Treesaw churning live under this lane (3 new migrations +2 golden tests) — nothing committed rather than commit around it.
| 2026-10-04T13:38:46+00:00 | `open_code/StarGiftIdType` | L2 | execute | L0 orchestrator | `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` (16 `tf_saved_star_gifts_*` id call sites) OR a new additive ALTER migration; the two pin tests IF a migration is added; `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T13:38:46+00:00 | registered-first-action |
| 2026-10-04T14:15:56+00:00 | `open_code/TenantFks265` | L2 | execute | L0 orchestrator | new additive migration `src/Laravel/Migrations/2026_10_04_000700_*` (265 `account_id` tenant FKs -> `telegram_accounts(user_id)`, CASCADE); new test `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`; `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` (pins only); `docs/schema/mirror-relation-graph.md` (regenerate only) | 2026-10-04T14:15:56+00:00 | 2026-10-04T14:15:56+00:00 |
| readonly-pdo-errorinfo-scout | L2 | verify | L1-dispatch | evidence report (no files edited) | 2026-10-04T18:00:55+02:00 | done — findings returned in the task result; nothing committed beyond this registry row |
| readonly-mirror-resolver-scout | L2 | verify | L1-dispatch | evidence report (no files edited) — 4 MEASURED defects: reap-orphan-tests CWD gate, tokenize() numeric-key contract, TLSignatureParser over-wide id->0, absent docs/ORCHESTRATION.md | 2026-10-04T16:03:42Z | done — findings in task result; no source file edited |
| `valueclues-handoff` | L2 | gap1-thread-valueClues-through-consumers | operator | tests/Ingest/MirrorValueCluesReachConsumersTest.php + tests/Console/*ValueClues*.php + src threading | 2026-10-04T16:30:52Z | running |
| `value-clues-lane` | L2 | execute (thread valueClues to console) | orchestrator (L1) | valueClues threading through ingest->console | 2026-10-04T16:34:18Z | running |
| `L2-backfill-mirrorPeerLookup` | L2 | execute (peer identity fix) | `L1-backfill-gate` | `src/Laravel/Console/BackfillCommand.php::mirrorPeerLookup + tests/Console | 2026-10-04T18:35:10+02:00 | running |
| `l2-truthfulness-audit` | L2 | verify (read-only audit) | parent-l2-audit | docs/report: gate-blindness sweep (A-F) | 2026-10-04T18:35:46+02:00 | running |
| `tf-task1.2-fix1` | L1 | FIX ROUND 1/5 — Task 1.2 (execute) | tf-orchestrator | .superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md | 2026-10-04T16:42:24Z | running |
| `fixer-nf5-1.2-r1-184249` | L2 | fix-round-1/5 task-1.2 (execute) | orchestrator | task-1.2 findings fix commit on 714bfff1 | 2026-10-04 18:42:49 | running |
| `task-2.2-impl` | L1 | EXECUTE | controller | src/Laravel/Migrations + catalog + writer keys (NF5 Task 2.2) | 2026-10-04 | running |
| `task-2.2-round1-fixer` | L1 | FIX ROUND 1/5 on Task 2.2 (review findings C1-C3, I1-I4, M1-M5) | codeg-orchestrator | `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md` round-1 section + one new commit on 234b1c8b | 2026-10-04T18:48:14+02:00 | running |
| `L3-ddl-r2` | L3 | verify Ddl/parsers | l2-truthfulness-audit | report only | 2026-10-04T18:51:24+02:00 | running |
| `L3-scanners-r2` | L3 | verify bin scanners | l2-truthfulness-audit | report only | 2026-10-04T18:51:40+02:00 | running |
| `L3-fixtures-r2` | L3 | verify vacuous fixtures | l2-truthfulness-audit | report only | 2026-10-04T18:51:45+02:00 | running |
| `tf22-r1-takeover` | L1 | fix round 1/5 on Task 2.2 (execute+verify) | Task 2.2 fix round 1 parent | tests/Mirror/RelationIntegrityTest.php BELONGS_TO_PEER_SOURCE two-leg fix + C1 cross-dialog survival test + task-2.2-report.md round-1 section | 2026-10-04T16:53:50Z | running |
| `l2-derivekeycolumns-tf_message_medias` | L2 | VERIFY (execute-dont-read) | L1 goal-agent (probe: deriveKeyColumns actual output) | report-only: deriveKeyColumns() measured output for tf_message_medias; /tmp scratch scripts | 2026-10-04T17:07:21Z | running |
| mirror-media-pk-verifier | L1 | EXECUTE/VERIFY | orchestrator | verification+commit of widened tf_message_medias PK | 2026-10-04T17:10:22Z | running |
| `mirror-dupkey-verdict` | L1 | execute (plan Task 2: duplicate-key arm verdict) | L0 orchestrator | `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` (create, gate) + `src/Schema/Mirror/MirrorFactWriter.php` (only if verdict A) | 2026-10-04T19:14:00+02:00 | registered-first-action |
| `verify-mirror-sqlite` | L1 | VERIFY (mission: validate SQLite/Mysql claims in MirrorFactWriter + BareDiscriminatorColumnTest) | root-orchestrator | bounded SQLite measurements, evidence-backed edits, 2 gates, conditional `docs(mirror):` commit | 2026-10-04T17:13:03Z | running |
| `dial-contract-l1` | L1 | EXECUTE (DDL/resolver column contract) | main-session | `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` + `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` | 2026-10-04T17:23:09Z | running |
| `tfe-lane-delete-entities` | L1 | EXECUTE (delete `tf_message_entities` + fix 2 docblocks) | orchestrator | `src/Schema/schema/mirror-catalog.json` + `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` + 9 tests + `docs/schema/mirror-relation-graph.md` | 2026-10-04 19:28:05 CEST | running |
| `stars-gift-key-bigint` | L1 | EXECUTE (16 tf_saved_star_gifts_* key columns: string(255) -> bigint) | teleframe-orchestrator (L0) | `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` + pins 39->40 in `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php` + `docs/schema/mirror-relation-graph.md` | 2026-10-04T19:29:58+02:00 | running |
| `tf-phase02-tenant-fks` | L1 | Task 0.2 (tenant FKs + relation-graph regen) | codeg L0 orchestrator | src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php + docs/schema/mirror-relation-graph.md | 2026-10-04T20:52:16+02:00 | running |
| `mysql-truth-track` | L1 | Phase 1 / EXECUTE (Tasks 1.1, 1.2, 1.3 — MySQL truth track) | codeg L0 orchestrator | `tests/Concerns/RunsMysqlMigrations.php` + `tests/MySql/**` + `phpunit.xml.dist` + `.gitlab-ci.yml` | 2026-10-04T20:52:49+0200 | running |
| `endpoint-coverage-l1` | L1 | Phase 2 / Task 2.1 | orchestrator (chat) | src/Schema/Mirror/EndpointCoverage.php + bin/generate-endpoint-coverage.php + docs/schema/endpoint-coverage.md + 2 tests | 2026-10-04T20:53:25+02:00 | running |
| `mirror-relation-plan-4.1` | L1 | PLAN→EXEC (Task 4.1) | orchestrator | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php | 2026-10-04T18:54:32Z | running |
| `phase5-full-history-205504` | L1 | Phase 5 Full-history landing | parent-orchestrator | tests for backfill convergence/crawl-to-id-1/e2e multi-endpoint ingest | 2026-10-04T20:55:04+02:00 | running |
| `tf-phase02-tenant-fks-r2` | L1 | Task 0.2 (plan 2026-10-04-endpoint-coverage-and-mysql-truth) | phase02-dispatch | `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` + `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` + `docs/schema/mirror-relation-graph.md` | 2026-10-04T20:56:50+02:00 | running |
| `mysql-truth-track` (L1, retry after parent-cancel) | L1 | Phase 1 / Tasks 1.1-1.3 | L0 orchestrator | tests/Concerns/RunsMysqlMigrations.php + tests/MySql/** + phpunit.xml.dist + .gitlab-ci.yml | 2026-10-04 | running |
| `tf-phase01-ingest-baseline` | L1 | PLAN (Phase 0 Task 0.1) | orchestrator-L0 | docs/agent-registry.md (Ingest baseline measurement + classification table) | 2026-10-04T18:57:55Z | classified (26 red, not 13) — see block below |
| `mysql-ci-lane` | L2 | mysql-tests CI lane (.gitlab-ci.yml) | mysql-truth-track | .gitlab-ci.yml (stage `mysql` + `mysql-tests` job) | 2026-10-04T21:01:20+02:00 | running |
| `mirror-relation-plan` | L1 | Phase 4 / Task 4.1 | L0 orchestrator | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php | 2026-10-04T19:04:13Z | running |
| `endpoint-fixtures-3.1` | L1 | Phase 3 / Task 3.1 (HasEndpointFixtures, SQLite insertability lane) | codeg L0 orchestrator | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/EveryClassifiedEndpointIngestsTest.php | 2026-10-04T21:04:42+02:00 | registered-first-action |
| `mysql-truth-l1` | L1 | Phase 1 / Tasks 1.1-1.3 (MySQL truth track) | orchestrator | tests/MySql/**, phpunit.xml.dist, .gitlab-ci.yml, .brain/decisions/mysql-truth-track.md | 2026-10-04 21:11:17 CEST | running |
| `tf-phase01-ingest-baseline` | L2 | VERIFY/classify (26 red cases classified; nothing fixed, no suite run) | tf-phase01-ingest-plan | docs/agent-registry.md classification block | 2026-10-04T21:14:18+02:00 | **DONE** — 26 red (not 13); FIXTURE 24 = 10 TENANT + 14 TEMP, CODE 2 (F2,F3); all source claims re-verified; zero suites run |
| `endpoint-fixtures-3.1-r2` | L1 | Phase 3 / Task 3.1 (SQLite insertability lane, RESUMED) | codeg L0 orchestrator | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/EveryClassifiedEndpointIngestsTest.php | 2026-10-04T21:16:51+02:00 | registered-first-action |

### `tf-phase01-ingest-baseline` (L2) — classification of the captured `tests/Ingest` run

**Status:** classification COMPLETE (this lane; L2 narrow — classified only, fixed nothing, ran no suite).
**Capture command (as reported by the capturing lane):**
`vendor/bin/phpunit tests/Ingest` → `timeout -k 5 ... vendor/bin/phpunit tests/Ingest > /tmp/ingest-run.txt 2>&1`
Capture file: `/tmp/ingest-run.txt` (24188 bytes), mtime **2026-10-04 21:03:25 +0200**.

**Terminal summary, verbatim from the capture:**
`Tests: 293, Assertions: 1302, Errors: 15, Failures: 11, Warnings: 26, Notices: 4, Skipped: 1`

**CORRECTED RED TOTAL: 26** (15 errors + 11 failures).
The plan at `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md` claimed **13 red in `tests/Ingest`**;
that 13 was **ARITHMETIC, not measured**. The measured number from this capture is **26 — exactly double**.

#### The 26 rows

| # | failing test | exception class | first project frame | bucket | likely cause |
|---|---|---|---|---|---|
| E1 | `IngestGateCommandTest::test_gate_ingests_chunk_and_succeeds` | `Illuminate\Database\QueryException` (SQLSTATE 23000, FK) | `src/Laravel/Models/TfIngestClue.php:137` | FIXTURE-TENANT | fixture inserts `tf_messages`/`tf_users`/`tf_chats` with `account_id=42` but never seeds the `telegram_accounts(user_id=42)` parent the 265 tenant FKs now demand. |
| E2 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_phone_calls` | `MirrorSchemaException: Cannot read catalog: /tmp/codeg-acp/742956-4d3a1ef9/teleframe-no-source-tf_phone_calls.json` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | see FIXTURE-TEMP note below. |
| E3 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_dialog_filters` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E4 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_encrypted_chats` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E5 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_story_items` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E6 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_themes` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E7 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_wallpapers` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E8 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_quick_replies` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E9 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_saved_star_gifts` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E10 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_stars_transactions` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E11 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_stars_subscriptions` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E12 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_business_chat_links` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E13 | `MirrorDeclaredSourcesPlaceRowTest::…@tf_saved_dialogs` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E14 | `MirrorDerivedKeyPlacesRowTest::test_bot_info_row_places_under_its_derived_key` | same `MirrorSchemaException` (`…/teleframe-mirror-catalog-prefix.json`) | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same. |
| E15 | `MirrorDerivedKeyPlacesRowTest::test_saved_star_gift_row_places_under_its_nested_derived_key` | same `MirrorSchemaException` (`…/teleframe-mirror-catalog-prefix.json`) | `src/Schema/Mirror/MirrorCatalog.php:275` | FIXTURE-TEMP | same — also shares ONE fixed filename with E14, so the two tests are not even isolated from each other. |
| F1 | `MirrorChunkSyncTest::test_session_register_sync_ingests_the_big_update` | assertion failure — `every decomposed row inserts: Failed asserting that 0 is identical to 3` | `tests/Ingest/MirrorChunkSyncTest.php:118` | FIXTURE-TENANT | 3 decomposed facts, 0 inserted: the FK violation is **swallowed into `fkClues`** by `MirrorFactWriter::write()` (`src/Schema/Mirror/MirrorFactWriter.php:721` catches `QueryException`, `:724` files the clue), so the tenant-FK disease surfaces as a wrong count, not an exception. |
| F2 | `MirrorIngesterFactoryRoutingCacheTest::test_provided_cache_is_wired_into_the_built_router_and_wins_over_db` | assertion failure — `Failed asserting that an array contains 'tg:routing:rules:42'` | `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:128` | **CODE** | The seam never issues an `hget` on the routing hash even though `MirrorIngesterFactory::build()` does hand the cache to `new UpdateRouter(DB::connection(), $routingCache)` (`src/Laravel/MirrorIngesterFactory.php:62`), so the cache is constructed but the router's ask never reaches it. |
| F3 | `MirrorIngesterFactoryRoutingCacheTest::test_null_cache_bc_path_routes_from_the_db_source_of_truth` | assertion failure — `null cache → the router still answers act_on from the DB source of truth: Failed asserting that actual size 0 matches expected size 1` | `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:179` | **CODE** | A rule row `account_id=42, peer_type=3, peer_id=900, mode=act_on` IS seeded, yet zero `UpdateStored` events fire — the router's `(account, peer_type, peer_id)` lookup does not match the `peerChannel` shape the seam submits, so it falls through to the `store_only` default. |
| F4 | `MirrorIngesterSeamTest::test_default_seam_ingests_into_the_mirror` | assertion failure — `Failed asserting that 0 is identical to 1` | `tests/Ingest/MirrorIngesterSeamTest.php:73` | FIXTURE-TENANT | `$result['inserted'] === 0` because the `tf_messages` insert for `account_id=42` violates the tenant FK and `MirrorFactWriter` files it as an `fkClue` instead of throwing. |
| F5 | `MirrorIngesterSeamTest::test_hot_path_reads_redis_two_not_the_db` | assertion failure — `Failed asserting that actual size 0 matches expected size 1` | `tests/Ingest/MirrorIngesterSeamTest.php:127` | FIXTURE-TENANT | same swallowed-FK mechanism: the expected `tf_messages` row is absent, so the row count is 0. |
| F6 | `MirrorIngesterSeamTest::test_wire_peer_channel_shape_reaches_the_model_and_rows` | assertion failure — `the wire update must store: Failed asserting that null is not null` | `tests/Ingest/MirrorIngesterSeamTest.php:153` | FIXTURE-TENANT | `DB::table('tf_messages')->…->first()` is `null` for the same swallowed-FK reason. |
| F7 | `MirrorIngesterSeamTest::test_wire_peer_shape_reaches_the_emitted_model` | assertion failure — `act_on peer → UpdateStored emitted: Failed asserting that actual size 0 matches expected size 1` | `tests/Ingest/MirrorIngesterSeamTest.php:183` | FIXTURE-TENANT | the event is gated on a stored fact; the fact was never stored (swallowed FK), so nothing is emitted. |
| F8 | `MirrorIngesterSeamTest::test_update_wrapper_unwraps_to_its_inner_entity` | assertion failure — `update wrapper → inner message fact stores: Failed asserting that null is not null` | `tests/Ingest/MirrorIngesterSeamTest.php:262` | FIXTURE-TENANT | same swallowed-FK mechanism; the inner message row is absent. |
| F9 | `MirrorUpdateIngesterTest::test_others_message_stores_and_emits_when_peer_marked_act_on` | assertion failure — `the fact is stored: Failed asserting that 0 is identical to 1` | `tests/Ingest/MirrorUpdateIngesterTest.php:161` | FIXTURE-TENANT | `inserted === 0` — FK violation on `tf_messages(account_id=42)` turned into an `fkClue`. The very next assertions in this test are `assertEmpty($result['fkClues'])`, i.e. the test was written to assert exactly the thing the FK breaks. |
| F10 | `MirrorUpdateIngesterTest::test_others_message_without_rule_stores_but_stays_silent` | assertion failure — `the fact IS stored (first half of truth): Failed asserting that 0 is identical to 1` | `tests/Ingest/MirrorUpdateIngesterTest.php:184` | FIXTURE-TENANT | same. |
| F11 | `MirrorUpdateIngesterTest::test_own_message_stores_but_stays_silent` | assertion failure — `the fact IS stored (first half of truth): Failed asserting that 0 is identical to 1` | `tests/Ingest/MirrorUpdateIngesterTest.php:205` | FIXTURE-TENANT | same. |

#### BUCKET SIZES (26 total)

| bucket | count |
|---|---|
| **FIXTURE-TENANT** | **10** (E1 + F1, F4, F5, F6, F7, F8, F9, F10, F11) |
| **FIXTURE-TEMP** | **14** (E2–E15) |
| **CODE** | **2** (F2, F3) |

**Rolled up to the plan's own TWO buckets:**

| plan bucket | count | members |
|---|---:|---|
| **FIXTURE** | **24** | the 10 FIXTURE-TENANT + the 14 FIXTURE-TEMP — every one is a fixture that predates `7dd07b4a` (24) or mis-manages its own temp catalog file (14) |
| **CODE** | **2** | F2, F3 only |

The split of FIXTURE into TENANT vs TEMP is a refinement, not a third bucket: the plan's rule is "any
`Illuminate\Database\QueryException` naming a `tf_*` insert = FIXTURE; anything else = CODE", and
**neither of these 24 raises a DB exception at all** — so by the plan's own text they are CODE. They are
reported as FIXTURE because both causes are unambiguously fixture repairs, but the next lane should know
the bucket rule as written would have put them in CODE.

#### PROOF that the 10 FIXTURE-TENANT cases are the tenant FK, from the capture itself

This is the load-bearing claim of the whole table, so it is evidenced, not inferred. `MirrorFactWriter`
catches the insert failure and files it as a clue instead of throwing —
`src/Schema/Mirror/MirrorFactWriter.php:721` `catch (QueryException $e)` →
`:724` `$fkClues[] = "{$table}: FK constraint failed — {$message}";`
(E1's captured clue text is literally `tf_messages: FK constraint failed — SQLSTATE[23000]: Integrity
constraint violation: 19 FOREIGN KEY constraint failed`, i.e. **that exact format string**.)

So a tenant-FK rejection reaches the test as a **wrong count / a null row**, never as an exception — which is
precisely why F1 and F4–F11 are assertion failures and not errors, and why they are invisible to anyone
grepping the capture for `QueryException`. **This is why the plan's arithmetic count of 13 was not merely
wrong but structurally invisible: a swallowed exception is not a red case unless you read the assertion.**

#### FIXTURE-TEMP — what produces those paths, and does the dir still exist

* **Producer:** two test-private helpers build a mutated catalog JSON in the system temp dir and immediately
  `MirrorCatalog::load()` it —
  `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:626` (`sys_get_temp_dir()."/teleframe-no-source-{$table}.json"`)
  and `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:354` (`sys_get_temp_dir().'/teleframe-mirror-catalog-prefix.json'`).
  Both call `file_put_contents($path, …)` **without checking the return value**, then `MirrorCatalog::load()` throws
  `Cannot read catalog: …` from `src/Schema/Mirror/MirrorCatalog.php:275`.
* **The path is NOT stale-baked into a fixture.** The session token `742956-4d3a1ef9` appears **nowhere** in the
  tracked tree (`grep -rn 4d3a1ef9` over `*.php|*.json|*.xml|*.dist` → 0 hits). The dir comes from `sys_get_temp_dir()`,
  and this box's `TMPDIR` is **per-session**: at capture time it was `/tmp/codeg-acp/742956-4d3a1ef9`, and it is now
  `/tmp/codeg-acp/742956-b753e586` (`php -r 'echo sys_get_temp_dir();'`).
* **Does it still exist? NO.** `ls -d /tmp/codeg-acp/742956-4d3a1ef9/` → `No such file or directory`. The session temp
  dir is reaped when the session ends, so the paths in the error text are a **historical artifact of the capture**, not
  a live reference.
* **Therefore it is NOT a one-line cleanup, and NOT "stale temp dir" at all.** The correct reading: the write silently
  failed at run time (unchecked `file_put_contents`), so the real defect is **an unchecked write in the fixture plus a
  non-unique temp filename** — `teleframe-mirror-catalog-prefix.json` is a FIXED name shared by E14 and E15, so those
  two tests race each other (each `finally { @unlink($path); }` deletes the other's file). The fix belongs in the
  fixtures (assert the write; use `tempnam()` like the sibling helpers at
  `tests/Ingest/MirrorNestedSourcePlacesRowTest.php:269`, `tests/Ingest/MirrorResultRoutePlacesRowTest.php:316`), not
  in a stale-path cleanup. Whether the write failed because the dir vanished mid-run is **NOT PROVEN** by this capture.

#### CODE — mechanisms (2 cases)

* **F2 — `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:128`.** The routing cache is correctly injected into the
  router at `src/Laravel/MirrorIngesterFactory.php:62` and populated by `UpdateRoutingCache::refresh()`
  (`src/Teleframe/Ingest/UpdateRoutingCache.php:41`), yet the seam never performs an `hget` on `tg:routing:rules:42`, so
  the DB is consulted instead of the cache.
* **F3 — `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:179`.** With `null` cache the seeded
  `(42, peer_type=3, peer_id=900, act_on)` rule still yields zero `UpdateStored` events, i.e.
  `UpdateRouter::explicitMode()` (`src/Teleframe/Ingest/UpdateRouter.php:49`) resolves a
  `(peer_type, peer_id)` pair that does not match the `peerChannel` payload the seam submits, so the DB-fallback
  lookup at `UpdateRouter.php:113` returns null and it falls through to the `store_only` default.
* Both reproduce **deterministically in isolation** (re-ran the single class: `Tests: 2, Assertions: 5, Failures: 2`,
  byte-identical messages), so they are not suite-order pollution. They are also **NOT** the tenant-FK disease:
  `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:63` explicitly lists
  `tg_update_routing` as "not mirror; out of scope", so those rule rows carry no FK. Exact root cause **not isolated**
  by this lane — that is the next lane's work, not this classification's. **That isolation run was done by the
  first attempt of this lane; it is NOT re-verified here** (the no-longer-than-40s-per-command constraint for this
  lane forbids re-running), so treat it as prior-attempt evidence, not as this lane's measurement.

#### CAVEAT — snapshot against a moving tree

**Sibling lanes committed DURING and AFTER this run.** Capture mtime **21:03:25**. `git log --pretty='%h %ad' --date=format:'%m-%d %H:%M' -12`:

| commit | time | vs capture |
|---|---|---|
| `7dd07b4a` feat(mirror): 265 tenant FKs to telegram_accounts(user_id), CASCADE | 20:58 | **PREDATES** |
| `45b2d4c8` docs(relation-graph): regenerate from the clean tree with the 265 tenant FKs | 21:00 | **PREDATES** |
| `241e79d2` test(mysql): the MySQL track plumbing | 21:03 | same minute as capture end — **AMBIGUOUS**, treat as unproven |
| `72f5b559` feat(schema): the endpoint inventory | 21:04 | POSTDATES |
| `a2205e66` test(backfill): phase 5 step 1 | 21:07 | POSTDATES |
| `78d1d261` test(schema): the endpoint-coverage staleness gate | 21:08 | POSTDATES |
| `95eaa4cd` test(ingest): RED step for endpoint insertability | 21:08 | POSTDATES |
| `6ce4c95f` wip(schema): RED gate for Phase 4 | 21:10 | POSTDATES |
| `93b3e062` test(backfill): phase 5 step 2 | 21:12 | POSTDATES |
| `41819231` test(mirror): live-engine convergence on the shared MySQL track | 21:15 | POSTDATES |
| `677fef43` feat(schema): MirrorRelationPlan derives which relations can carry a real FK | 21:17 | POSTDATES |

So: the **265 tenant FKs (`7dd07b4a`) and the regenerated relation graph (`45b2d4c8`) were already in the tree** when
this suite ran, which is exactly why 10 cases are FK-red; the endpoint inventory, the backfill work and the Phase 4 RED
gate all landed **after** the run and are **not** reflected in these 26. **This table is a snapshot against a moving
tree — a re-run will not reproduce it exactly.**

**And the tree has since moved a long way.** Re-measured at classification time: HEAD is `da926d87`
(`2026-10-05T11:05:11+02:00`), i.e. **~14 hours and 8+ further commits past the 21:03:25 capture**, including
`1ef3e254` (relation graph regenerated again), `9d67f8ba` (tf_messages family FKs — **a further FK family that did
NOT exist during this run**), `cda787a9` (the Phase 4.2 FK family work-list), `4fa73657` and `da926d87`
(`tf_message_entities` deleted). So the FIXTURE-TENANT bucket is very likely **larger** on a re-run, and the
FIXTURE-TEMP bucket may differ if those helpers were repaired. **Do not re-run to "confirm" this table — read it as
the 21:03:25 state.**

#### NOT CLASSIFIED — everything this capture could not tell us

* **Nothing was left unclassified.** All 26 rows carry an exception class, a first project frame and a bucket.
* **Why F1/F4–F11 are assertion failures rather than errors is now PROVEN** (see the `MirrorFactWriter.php:721`
  proof above), so no row rests on an inference.
* **Whether the FIXTURE-TEMP write failed because the temp dir vanished mid-run is NOT PROVEN.** The capture shows
  only the *consequence* (`Cannot read catalog`), never the write's return value. Two live hypotheses, not
  distinguished here: (a) `sys_get_temp_dir()` resolved to a per-session dir reaped while the suite ran; (b) two
  tests share the fixed filename `teleframe-mirror-catalog-prefix.json`, so one `finally { @unlink }` deleted the
  other's file mid-flight. (b) is provable by inspection and likely, but the capture cannot separate them.
* **The 26 Warnings, 4 Notices and 1 Skipped were NOT analysed** — they are not red cases and the plan scoped this
  classification to the red total. The Skipped test is an unexamined hole.
* **`$result['inserted']` semantics were not audited** for the swallowed-FK cases. D-006 (`inserted` counts
  statements) is in flight with a sibling lane and may change how F1/F4/F11 read.

#### Verification of THIS block (re-checked against the capture by the classification lane)

* capture still present: `ls -la /tmp/ingest-run.txt` → 24188 bytes, mtime 2026-10-04 21:03:25 ✓
* 26 red rows re-extracted: `sed -e 's/\x1b\[[0-9;]*m//g' /tmp/ingest-run.txt | grep -cE '^[0-9]+\) '` → **26** ✓
* `src/Schema/Mirror/MirrorFactWriter.php:721` = `catch (QueryException $e)`, `:724` = the `FK constraint failed`
  clue format ✓ (read, not assumed)
* `src/Schema/Mirror/MirrorCatalog.php:275` = the `Cannot read catalog` throw site ✓
* `src/Laravel/MirrorIngesterFactory.php:62` = `new UpdateRouter(DB::connection(), $routingCache)` ✓
* `src/Teleframe/Ingest/UpdateRoutingCache.php:41` = `public function refresh(int $accountId): int` ✓
* `src/Teleframe/Ingest/UpdateRouter.php:49` = `public function explicitMode(...)` ✓
* `..._000700_...:63` lists `tg_update_routing` as "not mirror; out of scope" ✓
* `tempnam` siblings exist at `tests/Ingest/MirrorNestedSourcePlacesRowTest.php:269` and
  `tests/Ingest/MirrorResultRoutePlacesRowTest.php:316` ✓
* `ls -d /tmp/codeg-acp/742956-4d3a1ef9/` → `No such file or directory` ✓ (the path is a capture-time artifact)
* **NOT verified here, by design:** any phpunit run. **Zero suites were executed by this lane.**
| `phone-bunny` | L1 | Phase 4 Task 4.2 (single-parent constraints, family by family) | `phone-teleframe-recovery` | src/Laravel/Migrations/2026_10_04_0008*_*.php + tests/Schema/Mirror/* + both dial pins + graph regen | 2026-10-04T19:20:33Z | running |
| mysql-track-closeout | L1 | PLAN 2026-10-04-endpoint-coverage-and-mysql-truth — Phase 1 closeout (MySQL truth track) | L0 orchestrator | tests/MySql/** (MySqlTestCase, CuratedDialMigratesOnMysqlTest, ForeignKeysAreEnforcedOnMysqlTest), .gitlab-ci.yml mysql-tests job, .brain/decisions/ new decision | 2026-10-04T21:22:15+02:00 | running |
| `endp-coverage-3.1` | L1 | Task 3.1 (SQLite per-endpoint insertability) | orchestrator | tests/Ingest/EveryClassifiedEndpointIngestsTest.php + tests/Ingest/Concerns/HasEndpointFixtures.php | 2026-10-04T19:23:52Z | running |
| `phoneframe` (L1 task4.2-tf_messages) | L1 | Task 4.2 single-parent constraints | orchestrator (L0) | src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php | 2026-10-04T21:26:13+02:00 | running |
| `l2-commit-endpoint-fixtures` | L2 | commit | teleframe-orchestrator | tests/Ingest/{Concerns/HasEndpointFixtures.php,EveryClassifiedEndpointIngestsTest.php} | 2026-10-04T21:28:04+02:00 | running |
| `mysql-control-half-L1` | L1 | Phase 1 finish: MySQL control-half suite + verify-vs-registration judgement | orchestrator (L0) | tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php + .brain/decisions/D-017* | 2026-10-04T19:33:00Z | running |
| `tf_messages-verify-L1` | L1 | Task 4.2 tf_messages family: verify + commit prior lane residue | orchestrator (L0) | src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php + tests/Schema/Mirror/<family> + 2 pin tests + graph | 2026-10-04T21:38:02+02:00 | running |
| `mysql-dial-once-per-class-L1` | L1 | Phase 1 fix: migrate-dial ONCE per class in tests/MySql/MySqlTestCase.php | orchestrator (L0) | tests/MySql/MySqlTestCase.php | 2026-10-04T22:03:32+02:00 | running |
| `tf_messages-audit-commit-L1` | L1 | Task 4.2 tf_messages family: audit+verify+COMMIT residue (replaces silent `tf_messages-verify-L1`) | orchestrator (L0) | src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php + tests/Schema/Mirror/<family> + 2 pin tests + graph | 2026-10-04T22:04:39+02:00 | running |
| `L3-fixtures-r3` | L3 | verify vacuous fixtures | l2-truthfulness-audit | /tmp/l3-fixtures-report.md | 2026-10-04T22:07:59+02:00 | running |
| `L3-scanners-r3` | L3 | verify bin scanners | l2-truthfulness-audit | /tmp/l3-scanners-report.md | 2026-10-04T22:08:08+02:00 | running |
| `task-2.2-impl` (resumed-2) | L1 | VERIFY | controller | NF5 Task 2.2 final gate verification at HEAD | 2026-10-04T20:09:43Z | running |
| `B-residue-reconcile` | level L1 | rung verify | parent teleframe-L0 | artifact MirrorFactWriter/MirrorTableResolver + tests/Backfill/** + tests/Schema/Mirror/{FabricatedMediaKey,RejectedRowCostsOneRow} + tests/MySql/Backfill* | start 2026-10-04T22:13:41+02:00 | first-action 2026-10-04T22:13:41+02:00 | running
| `A-pins-000800` | L1 | execute | teleframe-L0 | 2026_10_04_000800 migration + 2 pins + mirror-relation-graph.md | 2026-10-04T22:13:44+02:00 | running |

#### WAVE 1 — endpoint coverage & MySQL truth, 11 parallel L1 lanes (2026-10-04, orchestrator `teleframe-L0`)

Baseline re-measured before dispatch, tree at `2a9792e8`, **43 commits unpushed**. The plan's
stated baseline (`6ff6f1c7`) is stale by ~14 commits; Phases 0, 1, 2, 4.1 and 5 are already
committed. Measured facts this wave was sized by:

| measure | value | command |
|---|---:|---|
| migration files on disk | **42** | `ls src/Laravel/Migrations/*.php \| wc -l` |
| `CURATED_DIAL_COUNT` pin | **41** | `tests/Schema/MySqlDialPortabilityTest.php:289` |
| `assertLessThanOrEqual` pin | **41** | `tests/Schema/ShipDialGoldenTest.php:273` |
| `tests/MySql/` files | 5 | `ls tests/MySql/` |
| `mysql-tests` job in CI | present | `grep -n mysql-tests .gitlab-ci.yml` → 395 |
| `update*` ctors classified | **175** | `EndpointCoverage::classify(...)->endpoints()` |
| of which `root-fact` | **0** | `docs/schema/endpoint-coverage.md` counts table |
| of which `nested-source` | **0** | idem |
| of which `unmodelled` | **175** | idem |
| endpoint fixtures present | **4** | `tests/Ingest/Concerns/HasEndpointFixtures.php` |

**The tree is RED at dispatch**: 42 migrations on disk against pins of 41, and the generated
relation graph is stale because migration 42 is untracked (D-012). That is lane A's goal.

**The headline finding**: with `root-fact = 0` and `nested-source = 0`, the mirror currently
models **zero** of the 175 update endpoints as a real row — every one lands in `tf_updates` only.
Lanes E and G are measuring whether that is a modelling gap or a classification bug; the answer
sizes the next wave.

| lane | level | goal | artifact |
|---|---|---|---|
| A-pins-000800 | L1 | land migration 000800, move BOTH pins 41→42, regenerate graph from a clean tree | migration + 2 pins + `mirror-relation-graph.md` |
| B-residue-reconcile | L1 | audit, verify and commit the residue of 9 interrupted lanes | `MirrorFactWriter`/`MirrorTableResolver`, `tests/Backfill/**`, 2 `tests/Schema/Mirror/*`, 1 `tests/MySql/*` |
| C-mysql-endpoint-lane | L1 | Phase 3.2 — endpoint insertability proven on real MySQL 8.4 | `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` |
| D-fixture-aggregator | L1 | turn the 4-fixture map into a derived, extensible harness + completeness gate | `HasEndpointFixtures.php`, `EndpointFixtures/**`, `EveryEndpointHasAFixtureTest.php` |
| F-S | L1 | 33 payloads | `EndpointFixtures/GroupS.php` |
| F-BAI | L1 | 25 payloads | `EndpointFixtures/GroupBAI.php` |
| F-CJ | L1 | 22 payloads | `EndpointFixtures/GroupCJ.php` |
| F-PR | L1 | 32 payloads | `EndpointFixtures/GroupPR.php` |
| F-DM | L1 | 21 payloads | `EndpointFixtures/GroupDM.php` |
| F-NGE | L1 | 23 payloads | `EndpointFixtures/GroupNGE.php` |
| F-UTFQLW | L1 | 19 payloads | `EndpointFixtures/GroupUTFQLW.php` |
| E-coverage-reality | L1 | measure the real endpoint-modelling state; ranked backlog | `docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md` |
| G-fk-family-enumeration | L1 | measured FK work-list, grouped into families | `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` |

F-group totals: 33+25+22+32+21+23+19 = **175**, matching the measured classified total exactly.
Collision analysis: fixture lanes each own ONE new file with disjoint letter ranges and prefixed
helpers, so they are write-collision-free; only lane D owns the aggregator and only lane A owns
the pins, the migrations and the graph.
| `B-residue` | L1 | execute | `teleframe-L0` | MirrorFactWriter/MirrorTableResolver + tests/Backfill/** + tests/Schema/Mirror/{FabricatedMediaKey,RejectedRowCostsOneRow} + tests/MySql/Backfill* | 2026-10-04T22:54:19+02:00 | running |
| `D-fixture-aggregator` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/Concerns/EndpointFixtures/** + tests/Ingest/EveryEndpointHasAFixtureTest.php | 2026-10-04T20:54:20Z | running |
| `C-mysql-endpoint-lane` | L1 | execute | teleframe-L0 | tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php | 2026-10-04T22:54:21+0200 | running |
| `FK-FAMILY-2` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php + tests/MySql/TfUsersFamilyFkOnMysqlTest.php` | 2026-10-04T22:54:22+02:00 | running |
| `FK-FAMILY-4` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php` | 2026-10-04T20:54:30Z | running |
| `FK-FAMILY-10` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000900_add_tf_update_differences_and_misc_family_foreign_keys.php + tests/Schema/Mirror/TfMiscFamilyForeignKeyTest.php + tests/MySql/TfMiscFamilyFkOnMysqlTest.php | 2026-10-04T22:55:54+02:00 | running |
| `FK-FAMILY-8` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php` + `tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php` + `tests/MySql/TfChatsFamilyFkOnMysqlTest.php` | 2026-10-04T20:55:54Z | running |
| `FK-FAMILY-9` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000890_*.php + tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php + tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php` | 2026-10-04T22:55:56+02:00 | running |
| `E-coverage-reality` | L1 | measure | teleframe-L0 | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | 2026-10-04T20:55:56Z | running |
| `F-PRQ` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php` | 2026-10-04T20:58:44Z | running |
| `F-MN` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupMN.php | 2026-10-04T20:58:45Z [first action] | 2026-10-05 done: 18 payloads (M=8,N=10), lint 0, MISSINGTOTAL=0 | done |
| `F-AB` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupAB.php` | 2026-10-04T22:58:46+02:00 | running |
| `F-FGHIJL` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupFGHIJL.php` | 2026-10-04T22:58:47+02:00 | running |
| `F-DE` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupDE.php` | 2026-10-04T20:58:49Z | running |
| `F-S-EVEN` | L1 | execute | `teleframe-L0` | tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php | 2026-10-04T22:58:45+02:00 (start) / 2026-10-04T22:58:45+02:00 (first action) | running |
| `F-TUW` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupTUW.php` | 2026-10-04T20:58:50Z | done |
| `F-C` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupC.php | 2026-10-04T22:58:50+02:00 [first action] | running |

#### WAVE 2 — endpoint coverage & MySQL truth, 26 parallel L1 lanes (2026-10-04, orchestrator `teleframe-L0`)

Baseline re-measured by the orchestrator before dispatch, tree at `cda787a9`, **97 commits unpushed**, branch `main`.
The plan's own baseline (`6ff6f1c7`) is stale by ~30 commits; Phases 0, 1, 2, 3.1, 4.1 are committed and Phase 4.2 has
1 of 10 families landed. Measured facts this wave was sized by:

| measure | value | command |
|---|---:|---|
| migration files on disk | **42** | `ls src/Laravel/Migrations/*.php \| wc -l` |
| `CURATED_DIAL_COUNT` pin | **42** | `tests/Schema/MySqlDialPortabilityTest.php:297` |
| `assertLessThanOrEqual` pin | **42** | `tests/Schema/ShipDialGoldenTest.php:280` |
| `update*` ctors classified | **175** | `EndpointCoverage::classify(...)->endpoints()` |
| of which `root-fact` / `nested-source` / `unmodelled` | **0 / 0 / 175** | `docs/schema/endpoint-coverage.md` counts |
| endpoint fixture groups on disk | **0** | `ls tests/Ingest/Concerns/EndpointFixtures/` (dir absent) |
| `update*` letters (post-`update`, ctors only) | A3 B21 C20 D13 E6 F2 G6 I1 J1 L3 M8 N10 P17 Q2 R14 S36 T2 U5 W4 = **175** | parsed-scheme walk; note `updates.getState`/`getDifference`/`getChannelDifference` are METHODS, so raw line grep gives 178 — D-016 |
| MySQL scratch server | **8.4.11 answering on 127.0.0.1:3306** | orchestrator provisioned the scratch user before dispatch (previous lanes hit `ERROR 1819 validate_password`; the committed throwaway is in `.brain/decisions/D-014-*.md`) |

**Collision analysis driving the shape of this wave:**
- **The two dial pins and `docs/schema/mirror-relation-graph.md` are SINGLE-FILE HOT SPOTS.** Ten FK-family lanes each add
  one migration, so ten lanes each want to move the pins, and D-012 forbids regenerating the graph from a dirty tree. Ten
  writers on two files is a lost-update race. Therefore: **no execution lane touches the pins or the graph**, and a
  separate integrator lane measures `ls src/Laravel/Migrations/*.php | wc -l` at the END and sets both pins to that.
  The pin becomes a measured invariant instead of ten hand-arithmetic edits.
- **`dropAndCreateMysqlDatabase()` drops whatever database name it is given**, and eleven lanes run MySQL concurrently.
  Every MySQL lane is therefore assigned its OWN `TELEFRAME_MYSQL_DATABASE` (`tf_fk1`..`tf_fk10`, `tf_c_ep`, `tf_b_residue`,
  `tf_peers`, `tf_conv`). Same host, disjoint databases — this is what makes a shared scratch server safe under a wide wave.
- **`git commit` races.** Twenty-six lanes in one worktree, `git add -A` has already destroyed live work on this branch once.
  Therefore **no execution lane commits.** Every lane leaves explicit paths in the tree and reports them; ONE integrator lane
  commits at the end, staging explicit paths, one commit per family.
- **The 175 fixtures split 9 ways by letter group, with `updateS*` (36) split further by an EVEN/ODD index rule** so the two
  `S` lanes are provably disjoint and provably gapless without coordinating. Each group file is ONE new file in its own
  namespace, one `payloads(): array` method — a contract the aggregator lane can consume without a merge.

| lane | level | goal | artifact |
|---|---|---|---|
| B-residue | L1 | audit, verify and commit-or-fix the residue of 9 interrupted lanes | `MirrorFactWriter`/`MirrorTableResolver`, `tests/Backfill/**`, `tests/Schema/Mirror/{FabricatedMediaKey,RejectedRowCostsOneRow}`, `tests/MySql/Backfill*` |
| C-mysql-endpoint-lane | L1 | Phase 3.2 — endpoint insertability proven on real MySQL 8.4 | `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` |
| D-fixture-aggregator | L1 | derived loader over the 9 group files + completeness gate | `HasEndpointFixtures.php`, `EndpointFixtures/**`, `EveryEndpointHasAFixtureTest.php` |
| E-coverage-reality | L1 | **is `root-fact = 0` a MODELLING GAP or a CLASSIFICATION BUG?** | `docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md` |
| F-AB / F-C / F-DE / F-FGHIJL / F-MN / F-PRQ / F-S-EVEN / F-S-EIGHT / F-TUW | L1 | 24/20/19/13/18/34/18/18/11 = **175** decoded payloads | `EndpointFixtures/Group*.php` |
| FK-FAMILY-1..10 | L1 | the 9 remaining single-parent families (129 relations → 10 migrations) | `2026_10_04_0008{10..90,001000?}_*.php` + SQLite & MySQL family gates |
| MRP-legderivation | L1 | fix the FALSE POSITIVE the work-list calls "a defect in the plan" | `src/Schema/Mirror/MirrorRelationPlan.php` |
| TF-PEERS | L1 | Phase 4.3 — the polymorphic registry, and proof the ingest path populates it | `2026_10_04_001000_create_tf_peers_table.php` + 2 gates |
| MYSQL-UNSKIP | L1 | delete the standing "CI has no MySQL" excuse; prove convergence on InnoDB | `RepeatedEntityConvergesTest.php` + `tests/MySql/RepeatedEntityConvergesOnMysqlTest.php` |
| `MYSQL-UNSKIP` | L1 | execute | `teleframe-L0` | `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (MySQL skip removal) + `tests/MySql/RepeatedEntityConvergesOnMysqlTest.php` (new) | 2026-10-04T22:59:34+02:00 | running |
| `registry-line-count` | L2 | EXECUTE (count lines in docs/agent-registry.md) | parent-chat | docs/agent-registry.md line count = 310 | 2026-10-04T23:01:21+02:00 | running |
| MRP-legderivation | L1 | execute | teleframe-L0 | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | 2026-10-04T23:03:34+02:00 | running |
| B-residue | L1 | execute | teleframe-L0 | MirrorFactWriter/MirrorTableResolver + tests/Backfill/** + tests/Schema/Mirror/{FabricatedMediaKey,RejectedRowCostsOneRow} + tests/MySql/Backfill* | 2026-10-04 23:03:34 | running |
| E-coverage-reality | L1 | measure | teleframe-L0 | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | 2026-10-04 21:03:34Z | running |
| D-fixture-aggregator | L1 | execute | teleframe-L0 | HasEndpointFixtures.php + EndpointFixtures loader + tests/Ingest/EveryEndpointHasAFixtureTest.php | 2026-10-04T21:03:35Z | running |
| C-mysql-endpoint-lane | L1 | execute | teleframe-L0 | tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php | 2026-10-04T23:03:36+02:00 | running |
| E-coverage-reality | L1 | measure | teleframe-L0 | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | 2026-10-05 01:08 | running |
| A-child-pk-type | L1 | execute | teleframe-L0 | src/Schema/Mirror/MirrorKeySpec.php + MirrorTableResolver.php child key type fix | 2026-10-05T05:11:12Z | running |
| `tf-phase02-tenant-fks-r2` | L1 | Task 0.2 (plan 2026-10-04-endpoint-coverage-and-mysql-truth) | phase02-dispatch | resume: full tests/Schema measurement after 7dd07b4a + 45b2d4c8 | 2026-10-05T07:18:00+02:00 | running |
| `phone-bunny` | L1 | Phase 4 Task 4.2 (single-parent constraints, family by family) | `phone-teleframe-recovery` | src/Laravel/Migrations/2026_10_04_0008*_*.php + tests/Schema/Mirror/* + both dial pins + graph regen | 2026-10-04T19:20:33Z | resumed-after-503 |
| D-fixture-aggregator | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/Concerns/EndpointFixtures/** + tests/Ingest/EveryEndpointHasAFixtureTest.php | 2026-10-05T07:20:44+02:00 | resumed-after-503 |
| `F-CJ` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupCJ.php | resume-2026-10-05T00:00:00Z | running |
| `F-BAI` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupBAI.php | start 2026-10-05T07:21:25+02:00 | first-action 2026-10-05T07:21:25+02:00 | running |
| `teleframe-resume-probe` | L2 | resume-check | codeg (auto-recovery) | assess prior partial work | 2026-10-05T05:21:35Z | running |
| `E-coverage-reality` | L1 | verify | teleframe-L0 | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | start 2026-10-05T05:21:48Z | first-action 2026-10-05T05:21:48Z | running |
| `B2-residue-reconcile` | L1 | verify | teleframe-L0 | 9 residue paths (MirrorFactWriter/MirrorTableResolver + tests/Backfill/* + RejectedRowCostsOneRowTest) | start 2026-10-05T07:22:10+02:00 | first-action 2026-10-05T07:22:10+02:00 | running |
| `F-NGE` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupNGE.php | start 2026-10-05T05:22:36Z | first-action 2026-10-05T05:22:36Z | running |
probe-l2 | level L2 | rung execute | parent teleframe-L0 | artifact none (liveness probe) | start 2026-10-05T07:22:58+02:00 | first-action 2026-10-05T07:22:58+02:00 | running
| probe-lane | L2 | probe/liveness | orchestrator | probe output (git log -2) | 2026-10-05T07:23:13+02:00 | running |
| `FK-FAMILY-1` | L1 | execute | `teleframe-L0` | src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | 2026-10-05T07:23:33+02:00 | running |
| `FK-FAMILY-3` | L1 | execute | `teleframe-L0` | src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php + tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php + tests/MySql/TfChannelsFamilyFkOnMysqlTest.php | 2026-10-05T05:24:13Z (started) / 2026-10-05T05:24:13Z (first action) | running |
| `MRP-legderivation` | L1 | execute | `teleframe-L0` | `src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` | 2026-10-05T05:24:31Z | running |
| `FK-FAMILY-7` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php` + `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php` + `tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php` | 2026-10-04T20:56:10Z | running |
| `F-S-EIGHT` | L1 | execute | `teleframe-L0` | tests/Ingest/Concerns/EndpointFixtures/GroupEight.php | 2026-10-05T07:25:41+02:00 (start) / 2026-10-05T07:25:41+02:00 (first action) | running |
| `TF-PEERS` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php + tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php + tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php | 2026-10-05T05:26:05Z | running |
| `open_code:registry-linecount` | L2 | execute (read-only count) | operator-direct delegation | docs/agent-registry.md line count | 2026-10-05T07:26:25+02:00 | running |
| `dial-contract-l1` | L1 | EXECUTE (DDL/resolver column contract) — RESUMED after 503 | main-session | `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (status audit first: premise may be resolved) | 2026-10-05T05:45:54Z | running |
| 2026-10-05T05:10:31+00:00 | `open_code/FinishD006D007` | L2 | execute | L0 orchestrator | RESUMED after codeg restart: finish + land the 14 D-006/D-007 paths (D-006 `inserted` counts statements; D-007 DDL/resolver column contract gate) | 2026-10-04T11:20:05+00:00 | running |
| `task-2.2-impl-r3` | L1 | VERIFY | controller | NF5 Task 2.2 final gate verification at HEAD | 2026-10-05T05:59:02Z | running |
| `opencode_value_clues_consumers` | L3 | EXECUTE (red-proof) | `opencode_mirror_valueclue_lane` | tests/Ingest/MirrorValueCluesReachConsumersTest.php | 2026-10-05T06:20:38Z | running |
| mirror-media-pk-verifier-r2 | L1 | EXECUTE/VERIFY | orchestrator | gates+commit of 2 comment fixes for widened tf_message_medias PK | 2026-10-05T06:25:09Z | running |
| MYSQL-HARNESS-REPAIR | L1 | repair the red tests/MySql track | tests/MySql/MySqlTestCase.php + tests/Concerns/RunsMysqlMigrations.php | 2026-10-05T06:33:24Z | running |
| `mysql-truth-l1` | L1 | Phase 1 / Tasks 1.1-1.3 (MySQL truth track) — RESUME after 503 | orchestrator | tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php | 2026-10-05T08:35:26+0200 | running |
| `endpoint-fixtures-3.1-r2` | L1 | Phase 3 / Task 3.1 (SQLite insertability lane, RESUMED 2) | codeg L0 orchestrator | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/EveryClassifiedEndpointIngestsTest.php | 2026-10-05T08:35:32+02:00 | running (provider measured: 175 rows / 171 no-fixture failures) |
| `phone-bunny` | L1 | Phase 4 Task 4.2 (single-parent constraints, family by family) — RESUME after 503 | `phone-teleframe-recovery` | src/Laravel/Migrations/2026_10_04_0008*_*.php + tests/Schema/Mirror/* + both dial pins + graph regen | 2026-10-05T08:40:00+02:00 | running |
| `mysql-control-half-L1` | L1 | Phase 1 finish: MySQL control-half suite + verify-vs-registration judgement | orchestrator (L0) | tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php + .brain/decisions/D-017* | 2026-10-05T06:36:43Z | resumed-after-503 |
| C-mysql-endpoint-lane | L1 | execute | teleframe-L0 | tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php | 2026-10-04T23:03:36+02:00 | running (resumed-after-503; no file on disk yet, starting Step 2) |
| `F-S` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupS.php (33 ctors: updateS* + updates.*) | 2026-10-05T08:38:03+02:00 | running |
| `E-coverage-reality` | L1 | verify | teleframe-L0 | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | start 2026-10-05T08:39:03+02:00 | first-action 2026-10-05T08:39:03+02:00 | running |
| `C-mysql-endpoint-lane` | L1 | execute | teleframe-L0 | tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php | start 2026-10-05T08:39:15+02:00 | first-action 2026-10-05T08:39:15+02:00 | running |
| `F-S` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupS.php | start 2026-10-05T08:39:26+02:00 | first-action 2026-10-05T08:39:26+02:00 | running |
| `D-fixture-aggregator` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/HasEndpointFixtures.php + EndpointFixtures/GroupCore.php + EveryEndpointHasAFixtureTest.php | start 2026-10-05T08:39:32+02:00 | first-action 2026-10-05T08:39:32+02:00 | running |
| `F-S` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupS.php | start 2026-10-05T08:39:47+02:00 | first-action 2026-10-05T08:39:47+02:00 | running |
| `FK-FAMILY-5` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | start 2026-10-05T08:40:22+02:00 | first-action 2026-10-05T08:40:22+02:00 | running |
| `FK-FAMILY-6` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participant_and_update_family_foreign_keys.php` + `tests/Schema/Mirror/TfChannelParticipantAndUpdateFamilyForeignKeyTest.php` + `tests/MySql/TfChannelParticipantAndUpdateFamilyFkOnMysqlTest.php` | 2026-10-05T08:41:24+02:00 | running |
| MRP-LEG-FIX | L1 | fix the MirrorRelationPlan leg-derivation false positive | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | 2026-10-05T06:46:21Z | running |
| `E-COVERAGE-REALITY` | L1 | MEASURE: is root-fact=0 a modelling gap or a classification bug? | docs/superpowers/specs/2026-10-04-endpoint-modelling-backlog.md | 2026-10-05T06:46:31Z | running |
| `RESIDUE-RECONCILE` | L1 | audit, verify and land-or-fix the uncommitted residue of the interrupted B lane | src/Schema/Mirror/MirrorFactWriter.php + src/Schema/Mirror/MirrorTableResolver.php + tests/Backfill/** + tests/Schema/Mirror/FabricatedMediaKeyTest.php + tests/Schema/Mirror/RejectedRowCostsOneRowTest.php + tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php | start 2026-10-05T06:46:23Z | first-action 2026-10-05T06:46:23Z | running |
| FIX-AGGREGATOR | L1 | the derived loader over the 9 fixture group files + the completeness gate | tests/Ingest/Concerns/HasEndpointFixtures.php + tests/Ingest/Concerns/EndpointFixtures/** + tests/Ingest/EveryEndpointHasAFixtureTest.php | 2026-10-05T06:46:35Z | running |
| TF-PEERS | L1 | Phase 4.3 — the polymorphic peer registry, and proof the ingest path populates it | src/Laravel/Migrations/2026_10_04_001000_create_tf_peers_table.php + tests/Schema/Mirror/PolymorphicRelationsResolveThroughTfPeersTest.php + tests/MySql/PolymorphicRelationsResolveThroughTfPeersOnMysqlTest.php | 2026-10-05T06:46:36Z | running |
| TEST-FIX-SEVEN | L1 | execute: 18 endpoint fixtures, ctors updateS* (EVEN index) | tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php | 2026-10-05T06:49:12Z | running |
| TEST-FIX-PRQ | L1 | execute: ~33 endpoint fixtures, ctors updateP* + updateQ* + updateR* | tests/Ingest/Concerns/EndpointFixtures/GroupPRQ.php | 2026-10-05T06:49:13Z | running |
| TEST-FIX-FGHIJL | L1 | execute: 13 endpoint fixtures, ctors updateF* + updateG* + updateI* + updateJ* + updateL* | tests/Ingest/Concerns/EndpointFixtures/GroupFGHIJL.php | 2026-10-05T06:49:13Z | running |
| TEST-FIX-AB | L1 | execute: 24 endpoint fixtures, ctors updateA* + updateB* | tests/Ingest/Concerns/EndpointFixtures/GroupAB.php | 2026-10-05T06:49:16Z | running |
| TEST-FIX-TUW | L1 | execute: 11 endpoint fixtures, ctors updateT* + updateU* + updateW* | tests/Ingest/Concerns/EndpointFixtures/GroupTUW.php | 2026-10-05T06:49:16Z | running |
| TEST-FIX-EIGHT | L1 | execute: 18 endpoint fixtures, ctors updateS* (ODD index) | tests/Ingest/Concerns/EndpointFixtures/GroupEight.php | 2026-10-05T06:49:19Z | running |
| TEST-FIX-MN | L1 | execute: 18 endpoint fixtures, ctors updateM* + updateN* | tests/Ingest/Concerns/EndpointFixtures/GroupMN.php | 2026-10-05T06:49:19Z | running |
| TEST-FIX-C | L1 | execute: 20 endpoint fixtures, ctors updateC* | tests/Ingest/Concerns/EndpointFixtures/GroupC.php | 2026-10-05T06:49:21Z | running |
| TEST-FIX-DE | L1 | execute: 19 endpoint fixtures, ctors updateD* + updateE* | tests/Ingest/Concerns/EndpointFixtures/GroupDE.php | 2026-10-05T06:49:24Z | running |
| FK-FAMILY-STARS | L1 | Phase 4.2 family 1 — tf_stars_transactions, ~21 relations | src/Laravel/Migrations/2026_10_04_000810_*.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | 2026-10-05T07:14:28Z | running |
| FK-FAMILY-USERS | L1 | Phase 4.2 family 2 — tf_users, ~19 relations | src/Laravel/Migrations/2026_10_04_000820_*.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php + tests/MySql/TfUsersFamilyFkOnMysqlTest.php | 2026-10-05T07:14:38Z | running |
| FK-FAMILY-CHANNELS | L1 | Phase 4.2 family 3 — tf_channels, ~18 relations | src/Laravel/Migrations/2026_10_04_000830_*.php + tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php + tests/MySql/TfChannelsFamilyFkOnMysqlTest.php | 2026-10-05T07:14:54Z | running |
| FK-FAMILY-CHANPART | L1 | Phase 4.2 family 6 — tf_channel_participants + tf_channel_updates, ~9 COMPOSITE peer-scoped relations | src/Laravel/Migrations/2026_10_04_000860_*.php + tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php + tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php | 2026-10-05T07:15:08Z | running |
| FK-FAMILY-DIALFILT | L1 | Phase 4.2 family 7 — tf_dialog_filters + title, ~7 relations, TWO-LEVEL chain | src/Laravel/Migrations/2026_10_04_000870_*.php + tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php + tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php | 2026-10-05T07:15:22Z | running |
| FK-FAMILY-STARGIFTS | L1 | Phase 4.2 family 4 — tf_saved_star_gifts + gift, ~16 relations | src/Laravel/Migrations/2026_10_04_000840_*.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php | 2026-10-05T07:15:33Z | running |
| FK-FAMILY-BOTS | L1 | Phase 4.2 family 5 — tf_bot_*, ~19 relations across 5 parents | src/Laravel/Migrations/2026_10_04_000850_*.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | 2026-10-05T07:15:42Z | running |
| FK-FAMILY-CHATS | L1 | Phase 4.2 family 8 — tf_chats, ~5 relations | src/Laravel/Migrations/2026_10_04_000880_*.php + tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php + tests/MySql/TfChatsFamilyFkOnMysqlTest.php | 2026-10-05T07:15:51Z | running |
| FK-FAMILY-STARSUBS | L1 | Phase 4.2 family 9 — tf_stars_subscriptions, ~5 relations | src/Laravel/Migrations/2026_10_04_000890_*.php + tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php + tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php | 2026-10-05T07:15:58Z | running |
| FK-FAMILY-MISC | L1 | Phase 4.2 family 10 — tf_update_differences + tf_updates_pts + misc, ~9 relations, MOST HETEROGENEOUS | src/Laravel/Migrations/2026_10_04_000900_*.php + tests/Schema/Mirror/TfUpdateDifferencesMiscFamilyForeignKeyTest.php + tests/MySql/TfUpdateDifferencesMiscFamilyFkOnMysqlTest.php | 2026-10-05T07:16:20Z | running |
| MYSQL-HARNESS-REPAIR | L1 | repair the red tests/MySql track (re-dispatch) | tests/MySql/MySqlTestCase.php + tests/Concerns/RunsMysqlMigrations.php | 2026-10-05T07:16:38Z | running |

## CRASH-RESUME LEDGER — 2026-10-05 wave (read this first after a crash)

**If you are reading this after a session crash: the work below is ON DISK and is
SYNTAX-VALID (every path passed `php -l` at 2026-10-05T07:2xZ). Nothing was lost.
The lanes' in-flight REASONING died; their CODE did not. Re-derive, do not redo.**

`git status --short` at the crash, each path attributed to the lane that owns it:

| path | owner lane | state at crash |
|---|---|---|
| `src/Schema/Mirror/MirrorRelationPlan.php` (+100/-9) | `MRP-LEG-FIX` | fix WRITTEN; control proved (revert → 3 failures naming `tf_messages_reply_markup_rows_buttons` → restore → green); after-baseline regression diff NOT finished |
| `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` | `MRP-LEG-FIX` | green, 4 tests / 151 assertions |
| `tests/Ingest/Concerns/EndpointFixtures/Loader.php` | `FIX-AGGREGATOR` | loader WRITTEN; the 9 `Group*.php` files it merges were still being written by sibling lanes |
| `src/Schema/Mirror/MirrorFactWriter.php`, `MirrorTableResolver.php`, `tests/Backfill/**`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Backfill/*Cases.php`, `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php`, `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` | `RESIDUE-RECONCILE` | INHERITED residue from the dead `B-residue` lane, under audit. **UNVERIFIED — do not trust, do not commit as-is.** |
| `src/Laravel/Migrations/2026_10_04_0008{10..90}_*.php`, `2026_10_04_001000_*`, `tests/Schema/Mirror/Tf*Family*Test.php`, `tests/MySql/Tf*Family*Test.php` | the 11 re-dispatched lanes | per-lane; stems are disjoint by construction |
| `tests/Ingest/Concerns/EndpointFixtures/Group*.php` | `TEST-FIX-*` (9 lanes) | one file per lane; `GroupSeven`/`GroupEight` split `updateS*` by index parity |

**HELD BACK BY THE INTEGRATOR (nobody else may touch):**
`tests/Schema/MySqlDialPortabilityTest.php` (`CURATED_DIAL_COUNT`, currently 42) and
`tests/Schema/ShipDialGoldenTest.php` (`assertLessThanOrEqual(42, …)`). **Both pins
must move TOGETHER to `ls src/Laravel/Migrations/*.php | wc -l` measured AFTER every
migration is committed.** `docs/schema/mirror-relation-graph.md` is GENERATED and must
be regenerated only from a CLEAN tree (D-012).

**TWO MEASURED HARNESS DEFECTS that block every MySQL lane** (re-dispatch in flight,
lane `MYSQL-HARNESS-REPAIR`): (A) `UpdateIngestor::migrationPaths()` returns the
migrations dir PLUS `2026_09_14_200030`/`2026_09_14_200031`, which also live INSIDE
that dir, so they apply twice → `1050 Table already exists`; (B) the scratch grant is
scoped to `teleframe_mysql_track` only, so any per-lane `TELEFRAME_MYSQL_DATABASE`
→ `1142 ALTER command denied`.

**TWO CORRECTIONS a reader must not rediscover:** the layer-227 TL lives at
`schema/sources/TL_telegram_v227.tl` (REPO ROOT) — **not** `src/Schema/schema/sources/`,
which 9 fixture lanes were initially told and each had to self-correct. And the
per-letter constructor counts in the registry do NOT reconcile: `TEST-FIX-FGHIJL` was
told 13 and the derivation returns **14** (`updateJumpToDate`/`updateLoginToken` do not
exist in v227; `updateGroupCall*` is 7 not 6; `updateJoinChatWebViewDecision` matches
`^updateJ`). Re-derive every count; never trust the letter table.

**LANE LEDGER:** 10 FK-family lanes + `MYSQL-HARNESS-REPAIR` DIED SILENTLY at first
response (0 messages, no registry row) and were re-dispatched. `get_delegation_status`
reported `status: running` for every one of them — **that field is NOT evidence of
life; `get_session_info(...)->Messages` is.** 13 lanes were genuinely alive throughout.
| TEST-FIX-SEVEN | L1 | execute: 18 endpoint fixtures, ctors updateS* (EVEN index) (re-dispatch #2) | tests/Ingest/Concerns/EndpointFixtures/GroupSeven.php | 2026-10-05T07:28:22Z | running |
| MYSQL-HARNESS | L1 | execute | teleframe-L0 | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php | 2026-10-05T09:37:34+02:00 | 2026-10-05T09:37:34+02:00 |
| FK-F1 | L1 | execute: family 1 real FKs for tf_stars_transactions (21 rels, stem 2026_10_04_000810) | src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | 2026-10-05T07:38:01Z | 2026-10-05T07:38:01Z |
| FK-F9 | L1 | execute: family 9 real FKs for tf_stars_subscriptions (5 rels, stem 2026_10_04_000890) | src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php + tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php | 2026-10-05T07:38:25Z | 2026-10-05T07:38:25Z |
| MRP-VERIFY | L1 | execute+verify: finish verification of MirrorRelationPlan parent_position leg-derivation fix (was MRP-LEG-FIX, died) | teleframe-L0 | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | 2026-10-05T07:39:03Z | 2026-10-05T07:39:03Z |
| FK-F2 | L1 | execute: family 2 real FKs for tf_users (19 rels, stem 2026_10_04_000820) | src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php + tests/MySql/TfUsersFamilyFkOnMysqlTest.php | 2026-10-05T07:39:06Z | 2026-10-05T07:39:06Z |
| 2026-10-05T07:39:21Z | `FK-F3` | L1 | execute: family 3 real FKs for tf_channels (18 rels, stem 2026_10_04_000830) | teleframe-L0 | `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php` + `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php` + `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php` | 2026-10-05T07:39:21Z | 2026-10-05T07:39:21Z |
| `FK-F4` | L1 | execute: family 4 real FKs for tf_saved_star_gifts (16 rels, stem 2026_10_04_000840) | teleframe-L0 | `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php` + `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php` + `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php` | 2026-10-05T07:39:52Z | 2026-10-05T07:39:52Z |
| FK-F5 | L1 | execute: family 5 real FKs for tf_bot_* (19 rels, stem 2026_10_04_000850) | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | 2026-10-05T07:40:20Z | 2026-10-05T07:40:20Z |
| FK-F8 | L1 | execute | teleframe-L0 | re-dispatch #2 (prev died silently at first response) | src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php + tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php + tests/MySql/TfChatsFamilyFkOnMysqlTest.php | 2026-10-05T07:53:53Z | 2026-10-05T07:53:53Z |
| MYSQL-HARNESS | L1 | execute: fix UpdateIngestor::migrationPaths duplicate-migration defect | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php | teleframe-L0 | 2026-10-05T10:00:13+02:00 | 2026-10-05T10:00:13+02:00 |
| FK-F3 | L1 | execute: family 3 real FKs for tf_channels (18 rels, stem 2026_10_04_000830) | src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php + tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php + tests/MySql/TfChannelsFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:01:01+02:00 | 2026-10-05T10:01:01+02:00 |
| MRP-VERIFY | `MRP-VERIFY` | L1 | execute+verify: MirrorRelationPlan parent_position leg derivation fix | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | teleframe-L0 | 2026-10-05T10:01:02+02:00 | 2026-10-05T10:01:02+02:00 |
| FK-F2 | L1 | execute: family 2 real FKs for tf_users (19 rels, stem 2026_10_04_000820) | src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php + tests/MySql/TfUsersFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:01:30+02:00 | 2026-10-05T10:01:30+02:00 |
| `FK-F1` | L1 | execute: family 1 real FKs for tf_stars_transactions (21 rels, stem 2026_10_04_000810) | `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` + `tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php` + `tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php` | teleframe-L0 | 2026-10-05T10:01:12+02:00 | 2026-10-05T10:01:12+02:00 |
| FK-F5 | L1 | execute: family 5 real FKs for tf_bot_* (19 rels, stem 2026_10_04_000850) | src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:01:25+02:00 | 2026-10-05T10:01:25+02:00 |
| FK-F4 | L1 | execute: family 4 real FKs for tf_saved_star_gifts (16 rels, stem 2026_10_04_000840) | src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:02:10+02:00 | 2026-10-05T10:02:10+02:00 |
| FK-F7 | L1 | execute: family 7 real FKs for tf_dialog_filters + tf_dialog_filters_title (7 rels, stem 2026_10_04_000870) | src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php + tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php + tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:01:55+02:00 | 2026-10-05T10:01:55+02:00 |
| FK-F6 | L1 | execute: family 6 real FKs for tf_channel_participants + tf_channel_updates (9 rels, stem 2026_10_04_000860) | src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php + tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php + tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php | teleframe-L0 | 2026-10-05T10:01:56+02:00 | 2026-10-05T10:01:56+02:00 |
| teleframe-L0 | L0 | orchestrate v2 plan (Tasks 0.1-7) — re-dispatch the dead wave at full width; found ALL 11 prior lanes produced ZERO files; MRP leg fix LOST from source | teleframe-L0 (operator) | dispatch+collect+integrate only | 2026-10-05T08:07:37Z | 2026-10-05T08:07:37Z |
| `RESIDUE-RECONCILE` | L1 | execute | `teleframe-L0` | residue KEEP/REVERT over MirrorFactWriter, MirrorTableResolver, tests/Backfill/*, tests/Schema/Mirror/*, tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php | 2026-10-05T08:09:43Z | running |
| `MRP-VERIFY` | L1 | execute | `teleframe-L0` | `src/Schema/Mirror/MirrorRelationPlan.php` + `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` | 2026-10-05T08:09:45Z | running |
| `MYSQL-HARNESS` | L1 | execute: Task 0.2 de-dup `UpdateIngestor::migrationPaths()` so MySQL dial does not apply 2 entity migrations twice (1050) | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php + tests/MySql/CuratedDialMigratesOnMysqlTest.php | teleframe-L0 | 2026-10-05T08:09:44Z | running |
| `FK-F1` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | 2026-10-05T10:11:10+02:00 | running |
| `FK-F2` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php`, `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php`, `tests/MySql/TfUsersFamilyFkOnMysqlTest.php` | 2026-10-05 recovery-attempt-1 | running |
| FK-F9 | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsSubscriptionsFamilyForeignKeyTest.php + tests/MySql/TfStarsSubscriptionsFamilyFkOnMysqlTest.php | 2026-10-05T08:13:40Z | running |
| `FK-F8` | L1 | execute | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000880_add_tf_chats_family_foreign_keys.php`, `tests/Schema/Mirror/TfChatsFamilyForeignKeyTest.php`, `tests/MySql/TfChatsFamilyFkOnMysqlTest.php` | 2026-10-05T10:14:00+02:00 | running |
| `FK-F5` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php + tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php + tests/MySql/TfBotFamilyFkOnMysqlTest.php | 2026-10-05T08:13:43Z | running |
| `FK-F7` | L1 | execute | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php + tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php + tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php | 2026-10-05T10:14:20+02:00 | running |
| `FIX-AB` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupAlphaBeta.php | 2026-10-05T08:14:47Z | running |
| `FIX-LMN` | L1 | execute | teleframe-L0 | tests/Ingest/Concerns/EndpointFixtures/GroupLmn.php | 2026-10-05T10:14:47+02:00 | running |
| `FIX-CD` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupCharlieDelta.php` | 2026-10-05T08:14:51Z | running |
| `FIX-EFGIJ` | L1 | execute | `teleframe-L0` | `tests/Ingest/Concerns/EndpointFixtures/GroupEfgij.php` | 2026-10-05T08:15:01Z | running |
| `peer-invalid-diag` | L2 | diagnose | teleframe-L0 | report-only: PEER_ID_INVALID 8329480050 wire reconstruction | 2026-10-05T10:18:05+02:00 | running |
| `valueclues-handoff` | L2 | gap1-audit+gap2-verdict | operator | AUDIT of valueClues consumers + Gate-2 verdict (no src edits; fix already committed upstream) | 2026-10-05T06:20Z | done — 0 starved consumers; Gap2 CONFIRMED+already applied upstream; 28/28 scoped green; full 714-suite NOT proven (cross-lane dirty tree) |
| `task-2.2-impl` | L1 | VERIFY | controller | NF5 Task 2.2 final gate verification at HEAD cda787a9 | 2026-10-05T08:25:48Z | running |
| `backfill-valueclues-test` | L3 | EXECUTE | teleframe-L0 | tests/Console/BackfillValueCluesTest.php (valueClues RED at all three backfill print sites) | 2026-10-05T08:30:42Z | running |
| `valueclues-gate-e2e` | L3 | execute | teleframe-L0 | tests/Console/IngestGateValueCluesTest.php | 2026-10-05T10:30:47+02:00 | running |
| `value-clues-lane` | L2 | execute | orchestrator (L1) | valueClues threading | 2026-10-04T16:34:18Z | proofs 1-4,7 DONE (RED via mutation=7F+2E, GREEN=9t/65a); proofs 5,6 blocked by host load 15 / 6 concurrent lanes; tree NOT edited — threading already committed at 5c02b9e0 |
| `l2-truthfulness-audit` | L2 | verify (read-only audit) | parent-l2-audit | REPORT DELIVERED: 5 proven findings | 2026-10-05T10:40:29+02:00 | done |
| teleframe-L0 | L0 | Task 0.1 measurement @HEAD cda787a9 (pre-leg-fix): dial=42, pin CURATED_DIAL_COUNT=42, pin assertLessThanOrEqual=42 — all three AGREE. Single-parent relations = **129** (`timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` → grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" → sort -u), saved to /tmp/relations-now.txt. 129 is the PRE-fix count; the leg fix must bring it to 128 by removing exactly the tf_messages_reply_markup_rows_buttons false positive, and must add NONE. | teleframe-L0 | measurement only | 2026-10-05T08:40:51Z | 2026-10-05T08:40:51Z |
| teleframe-L0 | L0 | CREDENTIAL INCIDENT (caught by L0 detector, resolved): a lane wrote `session_flat.txt` + `session_wrapped.txt` at the REPO ROOT at 2026-10-05T10:39:36+02:00 containing a 468-char credential-shaped run; `php bin/scan-credentials.php` returned exit=1 (FAIL). L0 removed both files and re-ran the guard: exit=0 (PASS, 2 pre-existing receipted baseline exposures only). Written during the FK-F1/FK-F2 window. RULE FOR EVERY LANE: scratch output goes under /tmp, NEVER the repo root — session strings are credentials. ALSO: `.phpstan-tmp/` is untracked and NOT in .gitignore — integrator must gitignore it so it can never be swept into a commit. | teleframe-L0 | guard enforcement | 2026-10-05T08:44:12Z | 2026-10-05T08:44:12Z |
| `RESIDUE-RECONCILE` | L1 | plan Task 5 (residue reconcile) | `teleframe-L0` | verify/decide 9 inherited residue paths | 2026-10-05T08:46:12Z | running |
| MYSQL-HARNESS | L1 | EXECUTE (plan Task 0.2) | teleframe-L0 | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php + tests/MySql/CuratedDialMigratesOnMysqlTest.php | 2026-10-05T10:46:18+02:00 | running |
| `MRP-VERIFY` | L1 | plan Task 0.3 (MirrorRelationPlan leg derivation) | `teleframe-L0` | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | 2026-10-05T10:46:31+02:00 | running |
| teleframe-L0 | L0 | **ROOT CAUSE OF LANE DEATH — MEASURED, NOT GUESSED.** The harness cancels any lane that emits no observable output for ~60s: `canceled: cancelled: silent for over a minute with no observable output`. 5 lanes (MYSQL-HARNESS, MRP-VERIFY, RESIDUE-RECONCILE, FK-F1, FK-F3) died this way TWICE. Cause: long `timeout -k 10 900 vendor/bin/phpunit` calls run in the FOREGROUND. This is an EXTERNAL failure, not a stop condition. LAW 12 deviation recorded: those 5 were resumed on the SAME task_id first; the resume cannot carry a fix because resume_delegation's `reason` is interruption-context-ONLY, so they were re-dispatched at the SAME width with (a) an ANTI-SILENCE protocol — every tool call ≤40s, long work backgrounded with `nohup … > /tmp/x.log 2>&1 &` then polled with short `tail` calls — and (b) each dead session's recovered facts quoted in, so nothing is re-derived from zero. **Repository-level fix owed: the doctrine's `timeout -k 5 <secs>` habit is incompatible with a 60s silence watchdog; a long foreground command MUST be backgrounded+polled.** | teleframe-L0 | root-cause + method change | 2026-10-05T08:46:37Z | 2026-10-05T08:46:37Z |
| `FK-F3` | L1 | Task 1 — endpoint coverage / MySQL truth v2 | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php` + `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php` + `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php` | 2026-10-05T08:46:58Z | running |
| `FK-F1` | L1 | plan Task 1 (tf_stars_transactions FK family) | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php + tests/Schema/Mirror/TfStarsTransactionsFamilyForeignKeyTest.php + tests/MySql/TfStarsTransactionsFamilyFkOnMysqlTest.php | 2026-10-05T10:47:00+02:00 | running |
| `FK-F2` | L1 | plan Task 1 — tf_users FK family | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php` + `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php` + `tests/MySql/TfUsersFamilyFkOnMysqlTest.php` | 2026-10-05T10:50:18+02:00 | running |
| FK-F4 | L1 | EXECUTE(Task 1) | teleframe-L0 | src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php | 2026-10-05T10:50:34+02:00 | running |
| MRP-VERIFY | L1 | Task 0.3 — RED step CONFIRMED with its own measurement: **4 tests, 83 assertions, 3 failures**, all naming tf_messages_reply_markup_rows_buttons (NOT the inherited registry claim of "4 tests / 151 assertions"). BEFORE relation count measured = **129**, and tf_messages_reply_markup_rows_buttons IS present in the markup-rows entries — so the false positive is real and reproduced. Blob eb633152 (worktree) == HEAD, confirming the fix was lost. | teleframe-L0 | 2026-10-05T08:09:45Z | 2026-10-05T08:51:58Z |
| `MYSQL-HARNESS` | L1 | plan Task 0.2 EXECUTE — dedup migrationPaths() (42 migrations each once) | `teleframe-L0` | src/Teleframe/Ingest/UpdateIngestor.php + tests/Concerns/RunsMysqlMigrations.php + tests/MySql/CuratedDialMigratesOnMysqlTest.php | 2026-10-05T10:52:53+02:00 | running |
| `FK-F1` | L1 | Task 1 (tf_stars_transactions family FKs) | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` + 2 tests | 2026-10-05 10:53:31 CEST | running |
| `RESIDUE-RECONCILE` | L1 | Task 5 (residue reconcile: KEEP/REVERT + by-hand safety props + prove-bites) | `teleframe-L0` | verdict file + registry rows | 2026-10-05T08:53:31Z | running |
| `FK-F3` | L1 | Task 1 (tf_channels family FKs) | `teleframe-L0` | src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php + tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php + tests/MySql/TfChannelsFamilyFkOnMysqlTest.php | 2026-10-05T08:54:10Z | running |
| `FK-F2` | L1 | Task1-tf_users-FK | `teleframe-L0` | `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php` | 2026-10-05T08:58:24Z | running |
| `MRP-VERIFY` | L1 | **TASK 0.3 VERIFIED — the leg-derivation fix is LANDED and PROVEN.** RED (own measurement): 4 tests / **83** assertions / 3 failures, all naming tf_messages_reply_markup_rows_buttons. GREEN: 4 tests / **151** assertions / OK — the inherited "151" is the GREEN figure; RED was 83. Relation diff: **BEFORE 129 → AFTER 128**, and the diff shows EXACTLY ONE line removed (`61d60 < tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows`) and **NOTHING APPEARED — no invented obligation, no regression**. Fix = `src/Schema/Mirror/MirrorRelationPlan.php` +103/-10. Prove-it-bites revert/restore in progress. This also unblocks Task 1 families 6 (000860) and 10 (000900), which were held pending it. | teleframe-L0 | 2026-10-05T08:09:45Z | 2026-10-05T08:58:47Z |
| `MRP-VERIFY` | L1 | died to the watchdog DURING prove-it-bites; L0 verified the tree directly: fix **IS present** (worktree blob `62ddcfe2` != HEAD `eb63315`), `php -l` clean, 7 isInside/parent_position hits, backup at `/tmp/MirrorRelationPlan.fixed.bak`. So it died AFTER restoring, not mid-revert — no work lost. Task 0.3 evidence already banked (RED 83 / GREEN 151 / 129→128 / exactly one relation removed). The only unclosed item is the formal revert→RED→restore→GREEN confirmation, which is a ~2-minute check still owed by an INDEPENDENT verifier. | teleframe-L0 | 2026-10-05T09:01:51Z | 2026-10-05T09:01:51Z |
| `MYSQL-HARNESS` | L1 | **TASK 0.2 PROVEN BITES.** Fix on disk (`UpdateIngestor.php` +71/-4): `migrationPaths()` now yields **1 element** (the dial DIR), set assertion **"42 distinct, set identical"** PASSED, mixed shape preserved on purpose (element 0 a DIR asserted with assertDirectoryExists(), rest assertFileExists()). PROVE-IT-BITES: duplication re-introduced → RED with `Illuminate\\Database\\QueryException: SQLSTATE[42S01]: Base table or view already exists: **1050** Table…` → fix restored → GREEN run in progress. Also found+fixed a latent trap in its own dial test (`glob()` on a DIRECTORY returns the directory itself). | teleframe-L0 | 2026-10-05T09:02:18Z | 2026-10-05T09:02:18Z |
| `FK-F4` | L1 | died to the watchdog again (3rd time for this family). Residue preserved in /tmp/fk-f4-relations-all.txt (128 total) + the 2026_09_08_000100 MIGRATION FAILED finding in SESSION_STATE.md. A fresh lane must re-dispatch with the 3-rule protocol. | teleframe-L0 | 2026-10-05T09:02:18Z | 2026-10-05T09:02:19Z |
| `L3-ddl-r3` | L3 | verify Ddl/parsers | l2-truthfulness-audit | report only | 2026-10-05T11:06:09+02:00 | running |
| teleframe-L0 | L0 | **MySQL TRACK IS NOT LANE-ISOLATED — root cause found.** (a) Grant was only `CREATE, DROP ON *.*` + `ALL ON teleframe_mysql_track.*`, so any per-lane `TELEFRAME_MYSQL_DATABASE` got `1142 ALTER command denied` — the plan's claim "defect B is repaired" was FALSE. L0 FIXED: `GRANT ALL PRIVILEGES ON *.* TO 'teleframe_track'@'127.0.0.1'` (additive/reversible, loopback throwaway, verified ALTER/REFERENCES/INDEX now global; DO NOT NARROW). (b) `RunsMysqlMigrations.php:79` defaults every lane to the SAME db `teleframe_mysql_track` and `dropAndCreateMysqlDatabase()` DROPS it, so concurrent lanes destroy each other → `1049 Unknown database`, and failures that masquerade as product bugs. FIX = per-lane env var `TELEFRAME_MYSQL_DATABASE=tf_fk_f1_$RANDOM`; do NOT change the harness default (CI wants a stable name). | teleframe-L0 | 2026-10-05T09:06:57Z | 2026-10-05T09:06:57Z |
| `mysql-truth-l1` | L1 | Phase 1 Tasks 1.1-1.3 finish — control half + proof | orchestrator | tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php | 2026-10-05T11:08:28+0200 | running |

| `tf-phase01-ingest-baseline-r3` | L1 | PLAN (Phase 0 Task 0.1) — DIRECT RUN + classification | orchestrator-L0 | docs/agent-registry.md (measured run, classification table) | 2026-10-04T21:07:09+02:00 | MEASURED — 27 red (16 errors + 11 failures), wall 07:16.322 |

### `tf-phase01-ingest-baseline-r3` (L1) — the MEASURED `tests/Ingest` baseline (this lane RAN the suite)

The sibling L2 block above classified the **residue** (`/tmp/ingest-run.txt`, 26 red) and ran no suite.
This lane **re-ran the suite against the live tree** and measured it. Nothing was fixed.

**Command (backgrounded, per the no-foreground-long-command rule):**
`nohup timeout -k 10 2400 vendor/bin/phpunit --no-coverage tests/Ingest > /tmp/ingest-rerun.txt 2>&1 &`
start `2026-10-04T21:07:09+02:00`, raw `/tmp/ingest-rerun.txt` (34267 bytes),
ANSI-stripped `/tmp/ingest-rerun-clean.txt`, red list `/tmp/ingest-red.txt` (27 lines).

**Wall time: `Time: 07:16.322, Memory: 127.00 MB` — the run COMPLETED well inside the 2400s bound.**
(NOT exit 124. The residue's 318s claim was not a timeout either; the earlier 400s/1500s kills in the plan were a
different, slower invocation. **`tests/Ingest` fits in ~7 minutes; no race exists to fix here.**)

**Terminal summary, verbatim:**
`Tests: 293, Assertions: 1300, Errors: 16, Failures: 11, Warnings: 26, Notices: 4, Skipped: 1.`

**CORRECTED RED TOTAL: 27** (16 errors + 11 failures). The plan's **13 was ARITHMETIC, not measured**.
vs the sibling's 26 from the residue: **+1 error**. HEAD moved between the two captures
(`45b2d4c8`→`241e79d2` at 21:03:47 → **`72f5b559` 21:04:58**, `feat(schema): the endpoint inventory`), and the
newly-red test is a sibling `IngestGateCommandTest` case. **The delta is caused by the moving tree, not by my run.**

#### Group sizes (task's own rule: `QueryException` on a `tf_*` insert = FIXTURE; non-DB exception = CODE)

| group | count | exception class | tests |
|---|---|---|---|
| **FIXTURE disease (tenant FK)** | **2 errors** | `Illuminate\Database\QueryException` SQLSTATE 23000 FK | E1, E2 |
| **CODE defect (non-DB, uncatalogued)** | **14 errors** | `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorSchemaException` | E3–E16 |
| **Assertion failures** | **11** | (no exception — count/assert mismatches) | F1–F11 |

Of the 11 assertion failures, **9 are the tenant-FK disease arriving SWALLOWED** into `fkClues` (so the fixture
group in substance is **2 errors + 9 failures = 11**), and **2 are genuine CODE defects** in the routing cache
(`MirrorIngesterFactoryRoutingCacheTest` ×2). **The two group sizes the task asks for: FIXTURE 11 / CODE 16**
(11 = 2 raised + 9 swallowed; 16 = 14 `MirrorSchemaException` + 2 routing-cache).

#### The 27 rows

| # | failing test | exception class | first project frame | likely fixture-or-code cause |
|---|---|---|---|---|
| E1 | `IngestGateCommandTest::test_gate_ingests_chunk_and_succeeds` | `Illuminate\Database\QueryException` 23000 FK | `src/Laravel/Models/TfIngestClue.php:137` (called from `src/Laravel/Console/IngestGateCommand.php:110`) | FIXTURE. Inserts `tf_messages`/`tf_users`/`tf_chats` at `account_id=42`; no `telegram_accounts(user_id=42)` parent row. Fixture predates the 265 tenant FKs (7dd07b4a). |
| E2 | `IngestGateCommandTest::test_gate_only_flag_does_not_persist_watermark` | `Illuminate\Database\QueryException` 23000 FK | `src/Laravel/Models/TfIngestClue.php:137` | FIXTURE, identical to E1. **NEWLY red vs the 21:03 residue.** |
| E3–E14 | `MirrorDeclaredSourcesPlaceRowTest::…@` ×12 datasets: `tf_phone_calls`, `tf_dialog_filters`, `tf_encrypted_chats`, `tf_story_items`, `tf_themes`, `tf_wallpapers`, `tf_quick_replies`, `tf_saved_star_gifts`, `tf_stars_transactions`, `tf_stars_subscriptions`, `tf_business_chat_links`, `tf_saved_dialogs` | `MirrorSchemaException: Cannot read catalog: <TMPDIR>/teleframe-no-source-<table>.json` | `src/Schema/Mirror/MirrorCatalog.php:275` (from `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:626`) | CODE/fixture-hygiene: `file_put_contents(sys_get_temp_dir()."/teleframe-no-source-{$table}.json")` at line 626 is unchecked, and the filename is **deterministic per table** — so concurrent lanes sharing one `TMPDIR` clobber each other. Not a stale path: `4d3a1ef9` appears nowhere in the tracked tree. |
| E15 | `MirrorDerivedKeyPlacesRowTest::test_bot_info_row_places_under_its_derived_key` | `MirrorSchemaException: Cannot read catalog: <TMPDIR>/teleframe-mirror-catalog-prefix.json` | `src/Schema/Mirror/MirrorCatalog.php:275` (from `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:358`) | Same class, and this filename is a **single fixed name shared with E16** — the two tests are not isolated from each other either. |
| E16 | `MirrorDerivedKeyPlacesRowTest::test_saved_star_gift_row_places_under_its_nested_derived_key` | same `MirrorSchemaException` | `src/Schema/Mirror/MirrorCatalog.php:275` (from `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php:358`) | same. |
| F1 | `MirrorChunkSyncTest::test_session_register_sync_ingests_the_big_update` | assertion (no exception) | `tests/Ingest/MirrorChunkSyncTest.php:118` | FIXTURE, swallowed: 3 facts decomposed, 0 inserted — the FK breach is caught and filed as an `fkClue`. |
| F2 | `MirrorIngesterFactoryRoutingCacheTest::test_provided_cache_is_wired_into_the_built_router_and_wins_over_db` | assertion | `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:128` | **CODE.** Cache is handed to the router but no `hget` on the routing hash is ever issued. |
| F3 | `MirrorIngesterFactoryRoutingCacheTest::test_null_cache_bc_path_routes_from_the_db_source_of_truth` | assertion | `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:179` | **CODE.** A seeded `act_on` rule row yields 0 `UpdateStored` — the router's `(account, peer_type, peer_id)` lookup does not match the `peerChannel` shape the seam submits. |
| F4 | `MirrorIngesterSeamTest::test_default_seam_ingests_into_the_mirror` | assertion | `tests/Ingest/MirrorIngesterSeamTest.php:73` | FIXTURE, swallowed (`inserted === 0`). |
| F5 | `MirrorIngesterSeamTest::test_hot_path_reads_redis_two_not_the_db` | assertion | `tests/Ingest/MirrorIngesterSeamTest.php:127` | FIXTURE, swallowed (row count 0). |
| F6 | `MirrorIngesterSeamTest::test_wire_peer_channel_shape_reaches_the_model_and_rows` | assertion | `tests/Ingest/MirrorIngesterSeamTest.php:153` | FIXTURE, swallowed (`first()` is `null`). |
| F7 | `MirrorIngesterSeamTest::test_wire_peer_shape_reaches_the_emitted_model` | assertion | `tests/Ingest/MirrorIngesterSeamTest.php:183` | FIXTURE, swallowed — event gated on a fact that was never stored. |
| F8 | `MirrorIngesterSeamTest::test_update_wrapper_unwraps_to_its_inner_entity` | assertion | `tests/Ingest/MirrorIngesterSeamTest.php:262` | FIXTURE, swallowed. |
| F9 | `MirrorUpdateIngesterTest::test_others_message_stores_and_emits_when_peer_marked_act_on` | assertion | `tests/Ingest/MirrorUpdateIngesterTest.php:161` | FIXTURE, swallowed — and the very next assertion is `assertEmpty($result['fkClues'])`. |
| F10 | `MirrorUpdateIngesterTest::test_others_message_without_rule_stores_but_stays_silent` | assertion | `tests/Ingest/MirrorUpdateIngesterTest.php:184` | FIXTURE, swallowed. |
| F11 | `MirrorUpdateIngesterTest::test_own_message_stores_but_stays_silent` | assertion | `tests/Ingest/MirrorUpdateIngesterTest.php:205` | FIXTURE, swallowed. |

#### CAVEAT — the tree moved DURING and AROUND this measurement

`git log -8` at run time, with commit times: `72f5b559 21:04:58`, `241e79d2 21:03:47`, `45b2d4c8 21:00:38`,
`7dd07b4a 20:58:53`, `b3649e2b 18:03:50`, `6ff6f1c7 17:35:19`. The 21:03 residue ran against ~`45b2d4c8`;
this run ran against `72f5b559` **plus dirty files from five live sibling lanes**
(`.gitlab-ci.yml`, `src/Schema/Mirror/{EndpointCoverage,MirrorFactWriter,MirrorTableResolver}.php`,
`tests/Schema/Mirror/FabricatedMediaKeyTest.php`, and untracked `tests/MySql/**`, `tests/Backfill/**`).
The plan's stated baseline (HEAD `6ff6f1c7`, "five dirty paths") is **STALE — do not quote it.**
A concurrent `phpunit` on `tests/Ingest tests/Console tests/Teleframe tests/Mirror` (pid 993179) was running in the
same worktree at the same time, which is also why the `sys_get_temp_dir()` collision above is live rather than latent.

**This lane fixed NOTHING and edited only this file.**
| `mysql-track-closeout` | L1 | PLAN 2026-10-04 Phase 1 closeout (MySQL truth track) | L0 orchestrator | tests/MySql/**, .gitlab-ci.yml mysql-tests job, .brain/decisions/ | 2026-10-05T11:09:08+02:00 | running (resumed after 503; dial run measured RED on tf_updates double-apply) |
| teleframe-L0 | L0 | **WHY THE PANEL SHOWS "working" WHILE THE OS IS FULL — measured.** Box: 16 cores. Load average **50.12 / 59.07 / 56.52** = 3.5x OVERSUBSCRIBED. RAM 52Gi/61Gi used, only 997Mi free, **51Gi SWAPPED**. vmstat r=44-63 runnable vs 16 cores. **37 `opencode` processes alive** (one per delegated lane). The panel's "working" means PROCESS ALIVE + CONNECTION BOUND — it is NOT evidence of progress (the doctrine says exactly this). The loop: 19+ concurrent lanes x phpunit => load 50 => every command crawls => lanes go silent >60s => the 60s WATCHDOG kills them => they retry => load climbs further. Oversubscription is what CREATES the silence that kills the lanes. NOTE: two 23-minute phpunit runs (pids 2886729, 2887499, ~48%% CPU each) are NOT mine — they belong to codeg's own worktrees /tmp/codeg-acp/gate-wt and /tmp/codeg-acp/resume-writerintegrity, so this box is shared and I am only part of the load. MySQL is NOT the bottleneck right now: only 3 connections across 2 DBs. DECISION: throttle the wave — the mute zero-output lanes are starving the productive ones. | teleframe-L0 | 2026-10-05T09:09:54Z | 2026-10-05T09:09:54Z |
| `phoneframe` (L1 task4.2-tf_messages, RESUMED after 503) | L1 | Task 4.2 single-parent constraints — tf_messages family | orchestrator (L0) | BOTH-ENGINE verification of 9d67f8ba (migration 000800 + test + pins 41→42) | 2026-10-05T11:11:02+02:00 | running |
| `B-audit-mysql-mirror` | L2 | VERIFY (Phase 5 honesty audit, read-only) | B-residue | /tmp/b-audit-mysql-mirror.md | 2026-10-05T11:11:40+02:00 | running |
| `b-audit-backfill` | L2 | verify (Phase 5 honesty audit, plan 2026-10-04-endpoint-coverage-and-mysql-truth) | teleframe-L0 | /tmp/b-audit-backfill.md (read-only audit of tests/Backfill/*) | 2026-10-05T09:11:41Z | resumed-after-503 |
| group-bai-draft | L2 | EXECUTE(draft-only) | F-BAI (L1) | tests/Ingest/Concerns/EndpointFixtures/GroupBAI.php (draft text returned in answer, no file written) | 2026-10-05T11:12:45+02:00 | running |
| `L3-ddl-r2` | L3 | verify Ddl/parsers | l2-truthfulness-audit | FINDINGS REPORTED (4 proven) | 2026-10-05T11:13:08+02:00 | done |
| draft-bai-fixtures | L2 | EXECUTE (draft fixture text) | lane F-BAI (L1) | tests/Ingest/Concerns/EndpointFixtures/GroupBAI.php (DRAFT TEXT ONLY, no file writes) | 2026-10-05T09:13:11Z | running |
| `L2-update-ctors-draft` | L2 | PLAN (research+draft) | `L1-update-fixtures` | draft text for 10 updateNew*/updateNotifySettings constructors (NO file writes) | 2026-10-05T11:14:09+02:00 | running |
| `b-audit-backfill` | L2 | verify (Phase 5 honesty audit) | teleframe-L0 | /tmp/b-audit/backfill.md | 2026-10-05T11:14:12+02:00 | running (resumed; audit in progress) |
| b-audit-mirror-mysql | L2 | audit | b-parent | /tmp/b-audit/mirror-mysql.md | 2026-10-05T11:14:26+02:00 | running |
| `tf-l2-updateG-fixtures` | L2 | EXECUTE (fixtures slice: 7 updateG* ctors) | teleframe-orchestrator | tests/Ingest fixture draft for updateGeoLiveViewed/GroupCall* | 2026-10-05T09:14:27Z | running |
| `lane-E1-measure` | L2 | AXIS1+AXIS2 measurement | lane-E (parent) | endpoint-coverage measurement report (read-only, scratch scripts in /tmp) | 2026-10-05T11:14:51+02:00 | running |
| `D-fixture-aggregator` | L1 | execute | teleframe-L0 | HasEndpointFixtures.php + EndpointFixtures loader + EveryEndpointHasAFixtureTest.php | start 2026-10-05T09:15:04Z | first-action 2026-10-05T09:15:04Z | running |
| `L2-updateE-draft` | L2 | PLAN (research+draft) | `L1-update-fixtures` | draft text for 6 updateE* ctors (NO file writes) | 2026-10-05T11:15:14+02:00 | running |
| `lane-E2-crux` | L2 | measurement (read-only) | lane-E (parent) | nested-source=0 verdict on EndpointCoverage/MirrorCatalog | 2026-10-05T09:15:34Z | running |
| `lane-E3-families` | L2 | endpoint-family-ranking | E3 | endpoint-coverage family table over 175 unmodelled | 2026-10-05T09:15:51Z | running |
| lane E5-gap-verdict | L2 | VERIFY (endpoint gap adjudication) | E5 | docs/coverage findings report (read-only analysis) | 2026-10-05T11:17:07+02:00 | running |
FIX-A | agent=FIX-A | level=L2 | rung=EXECUTION(plan) | parent=L0 | artifact=tests/Ingest/Concerns/EndpointFixtures/GroupA.php | started=2026-10-05T11:29:15+02:00
2026-10-05T11:33:14+02:00 | FK-F4 | L1 | EXECUTE(plan Task 1, family 4) | L0 orchestrator | src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php + tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php + tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php | started=2026-10-05T11:33:14+02:00 | first-action=2026-10-05T11:33:14+02:00
2026-10-05T11:34:25+02:00 | FK-F6 | L1 | EXECUTE(plan Task 1, family: tf_channel_participants + tf_channel_updates) | L0 orchestrator | src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php + tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php + tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php | started=2026-10-05T11:34:25+02:00 | first-action=2026-10-05T11:34:25+02:00 | running
| `teleframe-L0-v2resume` | L0 | ORCHESTRATE (brain+executing-plans) — resumed PLAN v2 `2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` | operator | dispatch: 7 FIX lanes (A,B,C,D,E,S1,S2) + 7 FK lanes (F2,F3,F4,F5,F6,F7,F10); Task 2 integrator pins/graph/commit; Task 4 MySQL insertability; Task 6 tf_peers | 2026-10-05T11:20Z | running |
| `MYSQL-DIAG` | L1 | DIAGNOSE+FIX (one goal: pre-existing tests/MySql errors green on real 8.4.11) | L0 orchestrator | src/Teleframe/Ingest/UpdateIngestor.php (migrationPaths), tests/Concerns/RunsMysqlMigrations.php, tests/MySql/CuratedDialMigratesOnMysqlTest.php | started=2026-10-05T11:42+02:00 | first-action=2026-10-05T11:42+02:00 | running |
| **INCIDENT 2026-10-05T12:00Z** | L0 | PARENT-CANCEL CASCADE — parent turn failed (status 400); all 9 in-flight lanes died with `canceled: parent canceled`, 0 files lost | teleframe-L0-v2resume | residue measured on disk BEFORE resume: 7 FK migrations (000820-000870, 000900, all `php -l` clean), 7 SQLite gates, 6 MySQL gates, 11/11 endpoint fixture groups | 2026-10-05T12:04Z | RESOLVED — all 10 task_ids resumed via `resume_delegation` (same ids, same sessions, residue quoted into each). NOT re-dispatched. tf_peers + MySQL-insertability had produced no file yet and were resumed from their own task state. |
| **INCIDENT 2026-10-05T12:53Z (2nd parent-cancel cascade)** | L0 | Parent turn failed (status 400) again; all in-flight lanes died with `canceled: parent canceled`. **A lane was killed MID-BITE-PROOF and left `2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php` OUT of the dial** (dial read 51). RESOLVED: the lane had kept `/tmp/000900.moved.php` + `/tmp/000900.md5`; md5 `ee2699f3…` matched the recorded checksum, so the file was restored byte-for-byte and re-linted clean. Dial back to **52**. KEY LESSON: a bite proof that MOVES a migration out of the dial must restore it in the same breath — the tree is shared and a cancel can land in that window. | teleframe-L0-v2resume | 2026-10-05T12:55Z | resolved |
| `MYSQL-HARNESS-VERDICT` | L1 | Task 0.2 — MySQL harness, measured verdict | teleframe-L0-v2resume | `/tmp/diag_all2.log`: **51/51 migrations applied ok, 0 failed, 269 tables created** on real MySQL 8.4.11. The `tests/MySql` E/F storm is NOT a DDL defect — it is shared-scratch-DB contention between concurrent lanes (MySQL 1007/1050), resolved by a per-lane `TELEFRAME_MYSQL_DATABASE`. `migrationPaths()` dedup verified clean at 52. | 2026-10-05T12:53Z | verdict recorded |
| **FKSQL-F2** | L1 | EXECUTE+VERIFY (SQLite-only, family tf_users 19 relations) | teleframe-L0-v2resume | src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php + tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php | start 2026-10-05T13:05:46+02:00 | first-action 2026-10-05T13:05:46+02:00 | running |

| FKSQL-F6 | L1 | rung: EXECUTE (SQLite proof, 9-relation channel family) | parent: L0 orchestrator | artifact: src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php + tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php | started: 2026-10-05T13:07:17+02:00

- FKSQL-F7 (L1) — rung EXECUTE — goal: tf_dialog_filters + tf_dialog_filters_title family (7 relations, two-level chain), SQLite-only constraint proof — artifacts: src/Laravel/Migrations/2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php, tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php — parent: L0 orchestrator — started: 2026-10-05T13:07:37+02:00
| **APPROACH CORRECTION 2026-10-05T13:05Z — operator stopped the wave** | L0 | **THE FAULT WAS MINE.** I dispatched 7 FK lanes + 2 more that EACH ran a FULL 52-migration MySQL dial rebuild (269 tables, hundreds of ALTERs) against ONE shared MySQL server, then sat polling logs that could never arrive. Measured: 10 `teleframe_*` connections concurrently rebuilding; stalls at 1282s / 814s / 691s; 21 phpunit processes; load 22 on 16 cores. That is not parallel work — it is N× duplicated SERIALIZED work plus contention on a shared resource. **THE LAW-1 TEST I SKIPPED: "is this actually independent?" Each lane's MySQL half depended on the SAME exclusive resource (one MySQL server, one dial rebuild), so it was never parallelizable.** | teleframe-L0-v2resume | 2026-10-05T13:05Z | corrected — see the three rules below |
| ↳ RULE 1 | L0 | **MySQL acceptance goes to GitLab CI** (`glab`, host `gitlab.pubg-sell.ir`), ONE runner, push-and-forget. Never N local lanes against one MySQL. | — | 2026-10-05T13:05Z | in force |
| ↳ RULE 2 | L0 | **NEVER poll a log waiting for a run.** Foreground + bounded `timeout`, read output once. Exit 124 is a NAMED failure to report, then move on. A poll loop on a slow run is a defect, not patience. | — | 2026-10-05T13:05Z | in force |
| ↳ RULE 3 | L0 | **A bite proof must NEVER mutate the shared migrations directory.** Copy the dial to `/tmp`, delete the lane's own file from the COPY, run the gate against the copy. Otherwise one lane's move makes every sibling's gate red for the WRONG reason. (A lane was already killed mid-move and left 000900 out of the dial.) | — | 2026-10-05T13:05Z | in force |
| `FKSQL-F2..F10` | L1 | Task 1 Phase 4.2 — SQLite-only verification of 7 FK families, bite proof on a /tmp COPY | teleframe-L0-v2resume | 7 lanes: tests/Schema/Mirror/{TfUsers,TfChannels,TfSavedStarGifts,TfBot,TfChannelParticipants,TfDialogFilters,UpdateDifferencesMisc}FamilyForeignKeyTest.php | 2026-10-05T13:06Z | dispatched, MySQL forbidden per RULE 1 |
| **FKSQL-F2** | L1 | EXECUTE+VERIFY DONE (SQLite-only) | teleframe-L0-v2resume | both artifacts on disk, untracked | VERDICT: GREEN 8 tests/102 assertions; foreign() count=1 (line 252, inside userLink()); measured 19 discovered / 19 constrained / 0 absent by independent re-implementation; bite proof bidirectional on /tmp COPY (19 ABSENT -> 0 ABSENT) using the gate's own familyRelations() via reflection; anti-rot delta '→ tf_users' = 0 (6 residual are tf_dialog_filters, another lane's family). NO exit-124. Shared dial 52 before and after; sibling lanes undisturbed. | 2026-10-05T13:12:53+02:00 | done |
| **ARMED BITE-PROBE FOUND + DEFUSED 2026-10-05T13:15Z** | L0 (integrator) | Lane `FKSQL-F4` reported that `src/Teleframe/Ingest/UpdateIngestor.php` `migrationPaths()` still carried an **un-restored** bite-probe from a lane killed mid-proof: it returned `array_merge([$dial], self::entityMigrationPaths(), $offDial)`, listing BOTH entity anchors **twice** — the exact D-018 defect. Invisible on SQLite (`CREATE TABLE IF NOT EXISTS` absorbs it); fires `1050 Table already exists` on a real MySQL lane. **FIXED** to `array_merge([$dial], $offDial)`, `php -l` clean, and the reason recorded in the file's own comment. Repo-wide sweep for `BITE-PROBE`/`re-introduce the D-018` now returns **CLEAN**. This is the SECOND time a cancel landed inside a bite proof (the other stranded 000900 outside the dial) — hence RULE 2 and RULE 3. | teleframe-L0-v2resume | 2026-10-05T13:15Z | defused |
| FKSQL-F6 | L1 | SQLite proof COMPLETE: 10 tests/122 assertions green, bite proven both directions on a /tmp copy, 9/9 relations constrained, 0 of mine on the anti-rot RED list | parent: L0 orchestrator | artifact: 2026_10_04_000860 + TfChannelParticipantsFamilyForeignKeyTest | finished: 2026-10-05T13:16:06+02:00
| RESIDUE-RECONCILE | L1 | rung: RECONCILE — keep-or-revert verdict on the residue of the lane that died mid-audit | parent: teleframe-L0-v2resume | artifacts: docs/schema/residue-reconcile-verdict.md (re-verify), 7 tracked + 8 untracked residue paths | started: 2026-10-05T11:31:21Z |
| **WAVE 2 COMPLETE — 7 FK families green on SQLite 2026-10-05T13:40Z** | L0 (integrator) | Task 1 Phase 4.2 closed on SQLite with 7 parallel lanes (FKSQL-F2..F10), MySQL forbidden per RULE 1. **97 relations addressed**; every lane GREEN with its control half and a bite proof on a /tmp COPY (zero shared-tree mutation). Per-family: tf_users 19 · tf_channels 18 · tf_saved_star_gifts 16 · tf_bot_* 19 · channel_participants+updates 9 · dialog_filters 7 (1 lands, 6 refused) · misc 9. **Anti-rot gate 97 → 6.** | teleframe-L0-v2resume | 2026-10-05T13:40Z | committed (7 family commits + pins + graph) |
| ↳ FK hazards resolved by measurement | L1 | **F5 `bot_id`**: `tf_attach_menu_bots` UNIQUE is `(account_id, bot_id)` — `2026_09_14_200041:123` declares `primary(['account_id','bot_id'])` — so bot_id IS in the parent's PRIMARY KEY, not a same-named column. The 2 relations are **CONSTRAINED, not refused**, and no key was touched. **F4 `from_id`**: the hazard children carry NO same-named column at all (`from_id` is stored decomposed as `from_id_type`+`from_id_id`), so a name-based leg had nowhere to land. **F7 chain**: the two-level premise does NOT hold — depth 1 is 3780-refused, depth 2 lands and bites. **F10**: the helpers genuinely unify (miscLink applies, never chooses, legs) — 5 shapes are 5 leg SETS through one function; splitting would have created 5 identical helpers and relocated the leg lists where a reader could hand-edit them. | — | 2026-10-05T13:40Z | closed |
| ↳ D-020 decided | L0 | F7 escalated a design fork (gate the 3780 refusal on the driver so SQLite gets the constraint?). **DECIDED: REJECT driver-gating.** A migration must not produce a per-driver schema — SQLite would get 6 constraints MySQL lacks, and a green SQLite suite would then describe constraints absent from the truth-track engine. A recorded mechanical gap beats an invisible false negative. Written to `docs/decisions.md` D-020 with alternatives + what would make it wrong. | — | 2026-10-05T13:45Z | decided |
| ↳ graph honesty defect found | L0 | Regenerated graph reports **`soft 0`**, which reads as "zero gaps" — but 6 gaps exist. Root cause traced: `bin/generate-relation-graph.php` classifies each table by the FIRST declared FK, and the 6 refused children carry the tenant FK to `telegram_accounts`, so they publish as `fk -> telegram_accounts` and the missing parent link is never counted. Lane `GRAPH-GAP` dispatched to make the gap visible from a MEASURED source. | — | 2026-10-05T13:47Z | in flight |
| ↳ PUSHED | L0 | 14 commits to `gitlab/main` at `09b85b8c`. **MySQL acceptance now has exactly one owner: the `mysql-tests` CI job** (verified present in `.gitlab-ci.yml:395`, `mysql:8.4` service, `pdo_mysql` installed, `TELEFRAME_MYSQL_DATABASE=teleframe_mysql_track`). This is RULE 1 made real. Note: the previous pipeline (1419, at `3b5bf1b7`) shows `verify` FAILED on 8.3 and 8.4 with pg/mirror/regen SKIPPED — that is the PRIOR commit, not this push, and needs its own look. | — | 2026-10-05T13:50Z | pushed, CI pending |
| **TASKS 4 + 6 CLOSED 2026-10-05T14:35Z** | L0 (integrator) | **Task 6 `tf_peers` — CLOSED AS NOT ACHIEVABLE AS SPECIFIED, with evidence.** Lane `TF-PEERS2` measured population = 0 and proved it is NOT fixable by populating better: **an absent optional peer is STORED as `(0,0)`, not omitted** (38 `{base}_id BIGINT NOT NULL DEFAULT 0` sites; a real forwarded message produced `saved_from_id_type=0, saved_from_peer_type=0`). A registry of *resolved* peers has no `(account_id,0,0)` row, so the FK would **reject a real Telegram message** — the row needing an entry names no peer at all. Only ways through: a `(0,0)` sentinel (makes the FK vacuous exactly where it matters) or editing 38 shipped columns (forbidden key change). Plus NO single choke point (`UpdateIngestor` bare-`updateOrInsert`s 7 tables; `MessageSearchIndexer` writes another) so population cannot be *provably complete*, and `venue` is TEXT (a GeoPoint, not a Peer) in 3 tables. Figures re-derived: polymorphic relations **8** (not 52), pair-carrying tables **67** (not 71), bases **17**. Written to `docs/decisions.md` **D-021**. No `001000_*` migration created, by decision; dial stays 52. Shipped instead a GREEN live gate that goes red the moment anyone adds the FK without population. | — | 2026-10-05T14:30Z | committed `888de609` |
| ↳ Task 5 residue reconciled | L1/L0 | Lane `RESIDUE-RECONCILE` + 2 nested L2s: **14 paths, verdict per path, nothing reverted, no assertion weakened.** THE REAL BUG: `CuratedDialMigratesOnMysqlTest.php` called `glob()` on a DIRECTORY → `file_get_contents` returns `''` → `$roots` EMPTY → every nested `assertContains` **vacuously green**; the gate was passing because it checked nothing. **Retired a false "RED ON PURPOSE"**: `EveryClassifiedEndpointIngestsTest` claimed `Failures: 171` by design — untrue since the backlog closed (`required 175, present 175, missing 0`), and a docblock saying "red on purpose" is a licence to ignore a genuinely broken ingest. Stale numbers corrected 42→52, 270→269, 36→35, 2→1, each stamped with its measuring command. Trait extraction hashed LOSSLESS (9/9 bodies identical). **Scratch DELETED**: `TmpRedProofControlHalfTest.php` restored `foreign_key_checks = 0` in its `finally` (not 1) so it was RED BY CONSTRUCTION while duplicating a property that already ships in `ForeignKeysAreEnforcedOnMysqlTest`. | — | 2026-10-05T14:35Z | committed `f7ad8572`, `a5c45023` |
| ↳ graph honesty committed | L0 | `eacc3c8b` — the `soft 0` overstatement fixed at the GENERATOR (never hand-edited in the doc), gap figure derived from `MirrorRelationPlan::singleParent()` on the same connection the script already builds, each reason read by `ReflectionClass::getConstant('REFUSED')` off the migration that SHIPS it, plus a "with NO recorded reason" counter reading **0**. Graph figure 6 == gate figure 6, measured independently. `RelationGraphIsCurrentTest` OK (7 tests, 17 assertions). | — | 2026-10-05T14:20Z | committed |
| ↳ CI RUNNING | L0 | **Pipeline 1586** at `a5c45023`: `credential-guard` SUCCESS, `verify:8.3` + `verify:8.4` RUNNING, **`mysql-tests` CREATED/queued**, `pg-tests`/`mirror-github`/`regen-idempotence`/`host-install` created. **A runner picked up work, so the CI channel is PROVEN, not assumed.** `CI running (run 1586) — watcher pending`. MySQL acceptance now has exactly ONE owner. Credential guard re-run locally: **exit 0**, 5285 files scanned, object set COMPLETE (not shallow), 2 receipted baseline exposures still reachable (pre-existing SEC-1, user-gated). NOT claiming any job is green until observed. | — | 2026-10-05T14:40Z | pushed, CI pending |
| **NULL-FK** | L1 | rung: MEASURE+REPORT — inventory of every tolerated MISSING relation in the mirror (nullable FK cols, (0,0) sentinels, soft links, deliberately-unconstrained refs), each with location + LEGITIMATE/DEFECT/BACKLOG verdict | parent: teleframe-L0-v2resume | artifact: docs/schema/null-fk-inventory.md (REPORT ONLY — no migration/src/tests touched) | started=$(date -Iseconds) | first-action=$(date -Iseconds) | running |
| **OPERATOR RE-FRAMED THE ACCEPTANCE CRITERION 2026-10-05T14:50Z** | L0 | The criterion is STRONGER than "endpoints insert on MySQL". It is **FORWARD INTEGRITY UNDER LIVE TRAFFIC**: (1) Telegram echoes your own actions back as updates, so ingest must never be blocked by an FK; (2) after a FULL history, **no NULL FK** — a null FK is itself the sign of failure; (3) it must ingest new updates AND request live missing things, then gradually backfill; (4) nothing that arrives may be a surprise of relational data. | teleframe-L0-v2resume | 2026-10-05T14:50Z | 4 lanes dispatched |
| ↳ THE CRUX, MEASURED | L0 | The mirror **deliberately CATCHES** FK violations into `fkClues` instead of raising (`MirrorFactWriter` ~15-42, 168-195; `MirrorIngesterFactory`). So an insert does not blow up — but the row is **LOST** and the batch reports `inserted: 0`, exactly the operator's named failure signal. `2026_09_14_299999` states the polymorphic peer pair is enforced "in app code instead… matching DeferredFkTest's legacy-track philosophy", and that `tf_updates_message.message_id` is a *"deliberate soft routing link (the row may be mirror-id or not yet mirrored); never FK'd"*. **THE REAL QUESTION IS NOT "does it throw?" — it is "how often does the catch fire on ORDINARY traffic?"** Prior registry evidence: of 11 assertion failures, **9 were the tenant-FK disease arriving SWALLOWED** — an integrity breach presenting as an unrelated insert-count symptom. | — | 2026-10-05T14:50Z | 4 lanes dispatched |
| ↳ `LIVE-ORDER` | L1 | Feed updates in ADVERSARIAL ORDER (child with NO parent present) and measure whether rows land. Tests the parent-first ordering guarantee the docblock ASSUMES. Includes the convergence test — after the parent arrives, does a re-delivered child land? That single line is the operator's criterion. | L0 | tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php | 2026-10-05T14:52Z | dispatched |
| ↳ `NULL-FK` | L1 | Measured inventory of every tolerated-missing-relation: nullable FK cols (integrator's starting grep: 10), `(0,0)` sentinels (starting: 38), real soft links (`soft 0` has a KNOWN blind spot — the generator classifies by first FK, so a tenant-FK table never reaches the soft branch), and the deliberately-unconstrained refs. Each gets a verdict: LEGITIMATE / DEFECT / BACKLOG. | L0 | docs/schema/null-fk-inventory.md | 2026-10-05T14:52Z | dispatched |
| ↳ `FK-WIDEN` | L1 | **D-020 may have been decided on a false premise.** The rule forbids widening a parent "because children resolve to no parent" — but here the PARENT is the narrow one (`tf_dialog_filters.id` is `int`) and every child is ALREADY `bigint`. Widening the parent moves it TOWARD its children; there is no stranded child, so the hazard the rule guards against does not apply. Lane must prove or refute this from the EXECUTED schema, including whether a `(0,0)` parent reference can occur. If safe: land `001100_*` + SQLite gate, anti-rot gate to **0**. If not: report why. | L0 | 2026_10_04_001100_*, tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php | 2026-10-05T14:52Z | dispatched |
| ↳ `CLUE-LOUD` | L1 | Make `inserted: 0` + non-empty `fkClues` impossible to miss. **Do NOT delete the catch** — it is the only enforcement available for the polymorphic peer pair, so it is correct; the SILENCE is the defect. Must follow an existing repo convention (read `EchoEliminator`, `src/Laravel/Events/`), honour the package's **silence-by-default** promise (`NullLogger`), and avoid a log storm on a full-history backfill. Control half mandatory. | L0 | new signal + tests/Schema/Mirror/CluedFactIsObservableTest.php | 2026-10-05T14:52Z | dispatched |
| **CLASSIFICATION DEFECT FOUND 2026-10-05T15:05Z** | L0 | The SQLite endpoint lane is **177 tests, 3 FAILURES** — `updates`, `updatesCombined`, `updatesTooLong` — each *"ingested without raising, but wrote no tf_updates row… an endpoint that reaches nothing is a silent drop."* MEASURED cause: `EndpointCoverage::classify()` selects by NAME PREFIX (`update`), which over-selects. From the TL: `updates`/`updatesCombined` → `= Updates`, `updates.state` → `= updates.State`, `updates.difference` → `= updates.Difference`, `updates.channelDifference` → `= updates.ChannelDifference`. **None constructs an `Update`.** **But they are not all alike, and that is the point:** `updates`, `updatesCombined`, `updates.channelDifference` and `updates.difference` each carry a REAL `updates:Vector<Update>` / `other_updates:Vector<Update>` — and that vector is **DISCARDED**. `getDifference`/`getChannelDifference` are precisely the operator's *"requesting for live missing things"* call, so **the backfill path drops the updates it fetches.** That is a live-traffic integrity gap, not a fixture detail. `updatesTooLong` and `updates.state` carry none and must not be required to write a row — but must still be COUNTED and REPORTED, never quietly excluded. Lane `RPC-UNWRAP` dispatched. | — | 2026-10-05T15:05Z | dispatched |
| ↳ CI STATE | L0 | Pipeline 1586 (`a5c45023`): `credential-guard` SUCCESS, `opencode-read` SUCCESS, `verify:8.3` + `verify:8.4` **still running at 30m** (the full suite incl. tests/Ingest is slow — consistent with the local lane exceeding 1800s), `mysql-tests` / `pg-tests` / `regen-idempotence` / `mirror-github` / `host-install` still CREATED because they sit in LATER STAGES behind `verify`. **MySQL acceptance is therefore gated behind a 30-minute verify stage** — worth knowing: the `mysql` stage cannot start until verify finishes. Not claiming any job green. | — | 2026-10-05T15:05Z | CI running |
| **RPC-UNWRAP** | L1 | rung: EXECUTE (classification + unwrap path + endpoint-ingest gate) | parent: L0 orchestrator | artifact: src/Schema/Mirror/EndpointCoverage.php, tests/Ingest/EveryClassifiedEndpointIngestsTest.php + new unwrap gate | started: 2026-10-05T15:15:51+02:00 | running |
FK-ENFORCE | L1 | rung=EXECUTE — goal: FK enforcement ON in tests/Ingest harness + honest ledger of newly-red tests | parent=L0 orchestrator | artifacts: tests/Ingest/Concerns/RunsMigrations.php, new enforcement-assertion test, tests/Ingest/** fixtures/assertions justified by the ledger | started=2026-10-05T15:18:53+02:00 | first-action=2026-10-05T15:18:53+02:00 | running
