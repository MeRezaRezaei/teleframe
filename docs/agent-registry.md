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
| `tf-phase01-ingest-baseline` | L2 | VERIFY/classify (26 red cases classified; nothing fixed, no suite run) | tf-phase01-ingest-plan | docs/agent-registry.md classification block | 2026-10-04T21:14:18+02:00 | DONE 21:2x — 10 FIXTURE-TENANT / 14 FIXTURE-TEMP / 2 CODE |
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
| F1 | `MirrorChunkSyncTest::test_session_register_sync_ingests_the_big_update` | assertion failure — `every decomposed row inserts: Failed asserting that 0 is identical to 3` | `tests/Ingest/MirrorChunkSyncTest.php:118` | FIXTURE-TENANT | 3 decomposed facts, 0 inserted: the FK violation is **swallowed into `fkClues`** by `MirrorFactWriter::write()` (`src/Schema/Mirror/MirrorFactWriter.php:693` catches `QueryException`), so the tenant-FK disease surfaces as a wrong count, not an exception. |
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
  `UpdateRouter::mode()`/`explicitMode()` (`src/Teleframe/Ingest/UpdateRouter.php:49`, `:113`) resolves a
  `(peer_type, peer_id)` pair that does not match the `peerChannel` payload the seam submits and falls through to the
  `store_only` default.
* Both reproduce **deterministically in isolation** (re-ran the single class: `Tests: 2, Assertions: 5, Failures: 2`,
  byte-identical messages), so they are not suite-order pollution. They are also **NOT** the tenant-FK disease:
  `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:64` explicitly lists
  `tg_update_routing` as "not mirror; out of scope", so those rule rows carry no FK. Exact root cause **not isolated**
  by this lane — that is the next lane's work, not this classification's.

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
