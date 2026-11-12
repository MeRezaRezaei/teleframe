You are an L2 verification subagent, level L2. You owe ONE narrow, read-only measurement task and NOTHING else. You must NOT edit, create, commit or delete ANY file in the repository /home/me/Documents/projects/teleframe. If your task requires a scratch script, write it ONLY under /tmp/tfv-scope/ (create that dir). Do not re-plan, do not widen scope, do not fix anything, do not spawn further subagents. Report findings; do not repair.

## Background
This repo has a shipped SQLite test harness, `MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema::capsuleFor(string ...$migrationAbsolutePaths): Illuminate\Database\Capsule\Manager`, which executes shipped migration files (`src/Laravel/Migrations/*.php`) against a sqlite `:memory:` connection. ALREADY MEASURED by the parent: `PRAGMA foreign_keys` reads `0` on such a connection, and an orphan insert into `tf_messages_entities` (which DOES declare a foreign key) SUCCEEDS. So any test that asserts "this insert raises because of a foreign key" is green for the wrong reason.

## Your task — measure the SCOPE of that blind spot
1. Enumerate every test in `tests/` that asserts a FOREIGN KEY (or other SQLite) constraint REJECTION behaviourally — i.e. tests using `expectException(QueryException::class)` (or a try/catch) around an insert that is claimed to fail due to `FOREIGN KEY constraint failed`, or any test whose name/docblock claims a constraint "fires"/"rejects"/"is rejected"/"enforced"/"cascade". Use ripgrep over `tests/`.
2. For EACH such test, determine by READING its fixture whether it is INERT (would still pass with the FK deleted or never declared) or LIVE (it asserts the declaration itself from the executed schema, or it is otherwise proven to bite). Classify each one: INERT / LIVE / UNCERTAIN, with the file:line and the specific reason.
3. Produce a count: how many INERT constraint-behaviour assertions exist in the shipped suite today.
4. Separately, read `docs/superpowers/plans/2026-09-04-foreign-key-structure-plan.md` if it exists (it may be dated differently — search `docs/superpowers/plans/` for a foreign-key-structure plan). Find its §3 "Phase 1 gate" claim that "three real defects shipped green" through the pragma-off blind spot. Report: (a) exactly what that section claims, quoted; (b) whether the three defects are identifiable and, if so, whether each is a FOREIGN KEY / constraint behavioural assertion in the current shipped suite (which would make the claim true and in-scope) or something else entirely (which would make it a different claim). Do NOT accept the number 3 on faith — check it.
5. Note whether `ShippedStoreSchema` has any configuration, `foreign_key_constraints` connection option, or `Schema::enableForeignKeyConstraints()` call anywhere (grep the whole repo). If the harness CAN be made enforcing by configuration, say so with file:line.

## Rules
- Every command: `timeout -k 5 <secs> <cmd>` with the seconds immediately after the flags. Example: `timeout -k 5 60 rg -n "FOREIGN KEY constraint failed" tests/`.
- Never print any credential, session value, access_hash value, API hash or DB password.
- Never contact Telegram, never read `.env`, never run `artisan teleframe:backfill|migrate:fresh|teleframe:daemon|teleframe:regenerate`.
- Never `git add -A`, never commit anything.

## Return format (this is what I will read)
1. The classification table: file:line — test name — INERT/LIVE/UNCERTAIN — one-line reason.
2. The INERT count.
3. The Phase-1-gate finding: quote, then your verdict on "three real defects", with evidence.
4. Whether the harness is configurable to be enforcing, with file:line or "no".
5. Any test docblock factual claim you found FALSE, with file:line.
Keep it under 80 lines. Evidence over prose.

I'll measure the scope. Starting with the greps.

Repo state note: `tests/Schema/Mirror/RelationConstraintTestCase.php` and `RelationConstraintsAreEnforcedTest.php` are **modified in the working tree by another lane** (not committed). Findings below reflect the working tree.

## 1. Classification| file:line | test | verdict | reason |
|---|---|---|---|
| tests/Mirror/RelationIntegrityTest.php:463 | `test_orphan_media_without_message_is_rejected` | LIVE | class-wide `DB::statement('PRAGMA foreign_keys = ON')` at :152, before every test |
| tests/Mirror/RelationIntegrityTest.php:475 | `test_orphan_entity_without_message_is_rejected` | LIVE | same class-level pragma |
| tests/Mirror/RelationIntegrityTest.php:545 | `test_orphan_button_without_markup_row_is_rejected` | LIVE | same |
| tests/Mirror/RelationIntegrityTest.php:628 | `test_participant_orphan_without_channel_is_rejected` | LIVE | same |
| tests/Mirror/RelationIntegrityTest.php:488,557 | cascade_to_media_and_entity / markup_row_delete_cascades | LIVE | pragma on; suite 14/14 green under enforcement |
| tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php:269 | `test_the_pragma_decides_whether_an_orphan_row_is_rejected` | LIVE | asserts pragma0 vs 1 read-back + orphan admitted/refused control half |
| tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php:322 | `test_each_proven_child_really_declares_the_constraint_it_claims` | LIVE | reads `getForeignKeys()` off executed DDL — proves declaration |
| tests/Schema/Mirror/RelationConstraintTestCase.php:96-124 | `enforcingConnection()` | LIVE | asserts pragma reads 0 by default **and** 1 after issuing it (refuses to return an unverified connection) |
| tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php:138 | `test_child_before_parent_is_refused_by_the_ddl_then_landed_by_the_writer` | LIVE | PRAGMA ON at :338/:439 + read-back assert at :449 + `getForeignKeys` at :456 |
| tests/Mirror/MediaMirrorTest.php:112 | `test_composite_parent_key_rejects_duplicates` | LIVE | asserts UNIQUE/PK, which sqlite enforces at pragma 0 (measured) |
| tests/Mirror/MediaMirrorTest.php:221 | `test_child_before_parent_document_is_an_fk_clue` | LIVE | connection config `'foreign_key_constraints' => true` at :69 |
| tests/Mirror/MediaMirrorTest.php:363 | `test_parent_delete_cascades_to_media_children` | LIVE | same enforcing connection |
| tests/Mirror/MiscMirrorTest.php:355 | `test_parent_delete_cascades_to_misc_children` | LIVE | `'foreign_key_constraints' => true` at :76 |
| tests/Mirror/StarsBusinessMirrorTest.php | cascade tests | LIVE | `'foreign_key_constraints' => true` at :123 |
| tests/Store/StoreModelPrimaryKeyTest.php:110 | `test_object_round_trips_a_foreign_key_to_its_bucket` | LIVE | `PRAGMA foreign_keys = ON` at :55 before the orphan insert |
| tests/Identity/TlUserBindingTest.php:81 | `testUniqueTlUserAccountPairEnforced` | LIVE | UNIQUE index, enforced independent of the FK pragma |
| tests/Schema/ChatAccessHashChildPlacesRowTest.php:167 | `test_without_the_shipped_table_…_raises_no_such_table` | LIVE | asserts a **missing table**, plus `getColumnListing` guard — not a FK claim |
| tests/Ingest/RichMessageChildPlacesRowTest.php:162 | `test_without_the_shipped_table_…_raises_no_such_table` | LIVE | same |
| tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:243 | `test_a_table_the_ddl_never_created_still_throws` | LIVE | asserts `getColumnListing === []` first, then `no such table` |
| tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php:166 | `…_real_constraint_violation_on_a_modelled_column_still_throws` | LIVE | NOT NULL, enforced at pragma 0 (measured) |
| tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php:433, :301, :331 | sqlite code-19 / FK / NOT NULL classification | LIVE | `MysqlFaultInjectingConnection` injects the fault; tests the classifier, not enforcement |
| tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php:136, :157 | per-axis bucket routing | LIVE | same fault injection; `injectedFaults()===1` proves the insert was attempted |
| tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php:278 | buckets stay distinct | LIVE | negative assertion (FK wording must be absent) |
| tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php:203,283 | unplaceable-row clues | LIVE | app-level skip + clue, no DB FK claim |
| tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:366 | survival decided by column, not cascade | LIVE | asserts `PRAGMA foreign_key_list` is **empty** — the correct inverse proof |

## 2. INERT count

**0.** No shipped FK/constraint-rejection assertion is green for the wrong reason. Reproduced the parent's measurement independently (`/tmp` probe, since deleted): `capsuleFor()` → pragma `0`, orphan into `tf_messages_entities` SUCCEEDS — so the blind spot is real at the harness level, but **every consumer in `tests/` has already closed it** via one of three exits: `enforcingConnection()`, an explicit `PRAGMA foreign_keys = ON`, or `'foreign_key_constraints' => true`. The parent's premise is stale.

## 3. Phase-1-gate claim

Quote, `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md:105-108`:
> "`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` **OFF**, and three real defects shipped green through that gap during this branch. Any test that depends on FK enforcement **must assert the pragma is on**."

Restated identically at `2026-10-04-foreign-key-structure.md:22,122,211` and `2026-10-02-nf5-mirror-correctness.md:57`.

**Verdict: the three defects are NOT identifiable, and the claim is unverifiable.** No document in the repo enumerates them. `rg "three real defects|three defects|3 defects"` across `docs/` returns only these five restatements — never a list. The nearest enumeration, `2026-10-02-nf5-mirror-correctness.md:59-60`, names **two** items and both are *fixture* defects, not constraint-behavioural assertions: "a negative channel id, a 'stays refused' expectation". `docs/verbatim-goals.md:3593` has an unrelated "three real defects" (Goal D: `dirname` off-by-one, mis-ordered `Restorer::restore()`, `env()` arity) — nothing to do with SQLite. So the claim as written is **false-or-unsubstantiated**: there is no evidence for the number 3, and the two named neighbours are not in this blind spot's class. The only three genuinely *identifiable* FK-shape findings in the archive are `docs/verbatim-goals.md:4545-4556` (F1 silent-drop, G2 spec-promises-what-schema-lacks, and the `tf_messages_reply_markup_rows` misattribution) — and none of the three is a *test* that shipped green through pragma-off.

## 4. Harness configurability

**No**, for the harness itself. `ShippedStoreSchema::capsuleFor()` at `tests/Store/ShippedStoreSchema.php:99` builds `['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']` with **no** `foreign_key_constraints` key, and repo-wide `rg "enableForeignKeyConstraints"` returns **zero hits**. The only enforcement levers are outside it: `PRAGMA foreign_keys = ON` by hand (e.g. `tests/Schema/Mirror/RelationConstraintTestCase.php:110`) or a Testbench connection option (e.g. `tests/Mirror/MediaMirrorTest.php:69`). Adding `'foreign_key_constraints' => true` to line 99 would make it globally enforcing — and would break the deliberate control half at `RelationConstraintsAreEnforcedTest.php:364`, which asserts the shipped default reads `0`.

## 5. FALSE docblock claim

`tests/Mirror/BareDiscriminatorColumnTest.php:76-78`:
> "sqlite will happily insert `''` into a NOT NULL-without-default column, so a test that waits for a `QueryException` would pass forever while MySQL still rejects the page."

Two errors in one sentence, both measured:
- **"would pass forever"** is wrong on its own terms: a test that *waits* for a `QueryException` that never arrives **fails forever**. Only the inverse reading (a suite asserting the row lands stays green) is true.
- **The `NOT NULL` framing is wrong**: sqlite *does* enforce `NOT NULL` against a real `NULL` (measured: `RAISED`). What it does not enforce is the **type** — `''` into `INTEGER NOT NULL` succeeds and stores `''`. The docblock attributes a type laxity to the `NOT NULL` constraint, which is a different mechanism and confuses the reader about which one is safe to rely on.

Also worth noting as a *truthful* correction the repo already makes elsewhere: `tests/Console/IngestGateCommandClueAccountingTest.php:38-40` and `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:369` both correctly state that FK behaviour is off in their fixtures and disclaim any FK reading — the right pattern.
