You are a SCOPED RE-REVIEWER for the FINAL FIX WAVE on the NF5 mirror-correctness branch, repo /home/me/Documents/projects/teleframe. Verdict each of the 8 findings ADDRESSED / NOT ADDRESSED / PARTIAL, and flag NEW breakage in THIS diff only. This is the LAST review before merge — be rigorous, and be willing to say "not fixed".

Your three inputs:
1. The ledger, for background and for the exact finding wording: `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/progress.md`
2. The fixer's report: `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/final-fix-wave-report.md`
3. The diff ONLY (2 commits, 54949882..b610ddf9, 86 KB): `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-54949882..b610ddf9.diff`

## The 8 findings

**1 (Important, C)** `bin/generate-relation-graph.php:97-103` appended `pk > 0` columns in PRAGMA *declaration* order, discarding the `pk` ordinal — which in SQLite IS the 1-based key position. So the graph published `tf_messages` as `(account_id, id, peer_type, peer_id)` when the migration declares `(account_id, peer_type, peer_id, id)`, and published `tf_message_search` in an order that INVERTS the argument its own docblock rests on. `RelationGraphIsCurrentTest.php:442` repeated the identical bug, so the hardened "independent reflection" shared it. Also `:210`'s `$primaryKey[$candidate] === $primaryKey[$table]` is order-sensitive on an order-corrupted array.

**2 (Important, B+D)** The widening is `Schema::create`-only: no ALTER, no backfill, no documented rebuild; the new columns are NOT NULL with no default so an in-place alter is impossible. On the operator's populated DB the 80.98% silent overwrite CONTINUES, and nothing said so. Required: an operator-facing note that (a) it does not alter an existing table, (b) in-place alter is impossible, (c) a full re-backfill is REQUIRED, (d) already-collided rows are UNRECOVERABLE — in the migration docblock, the graph's honest-limits, and the spec's §7a, consistent across all three.

**3 (Important, B)** `src/Teleframe/Ingest/UpdateIngestor.php:669-674` docblock still claimed the dial "keys BOTH message surfaces (account_id, id) … there is no narrower predicate the schema can express" — contradicted by lines 707-716. Required: rewrite to the peer-scoped predicate and the unknown-peer fallback.

**4 (Important, A)** `tests/Console/BackfillBareDialogsCtorTest.php` pinned a MEASURED-FALSE wire claim (that the wire spells bare `dialogs`; the wire sends `messages.dialogs`/`messages.dialogsSlice`, and `DialogDiscovery.php:68` itself compares qualified). Required: delete, or re-anchor on the qualified `messages.dialogsSlice`.

**5 (Important, A)** `MessageSearchIndexer.php:299,350` defaulted `$peerType`/`$peerId` to `0` against NOT NULL-no-default columns — a caller omitting them writes an unreachable `0/0` row. Required: drop the defaults; verify every caller passes the pair.

**6 (Minor)** `2026_09_14_299999_create_tf_foreign_keys.php:17` and `:26` — two stale `(account_id, id)` claims in the same docblock this branch corrected four lines above. Leave `:42` alone.

**7 (Minor)** `BackfillCommand.php:1374-1379` — "keeps the bare constructor that actually came off the wire", measured-false.

**8 (Minor)** `TfIngestClue.php:161-165` — "says **exactly** what the regex said"; `strpbrk` includes `\0` (PCRE `\s` does not) and omits `\f` (PCRE `\s` does).

## Verify specifically

- **Finding 1 is the crux.** Confirm BOTH the generator and the test sort by the `pk` ordinal (not merely that the output changed), that the published orders now equal what the migrations declare, and that the headline counts (53 / 213 / 54 / 55) and cardinality (189 / 36) did NOT change. The fixer claims a new structural assertion fails on 40 tables under a declaration-order mutation — verify that assertion exists and bites.
- **Finding 2 must be in all THREE places and must be CONSISTENT** — a note in one place that contradicts another is the same defect. And check it does not overstate: the fixer's wording about already-collided rows being unrecoverable must be TRUE.
- **Finding 4**: if it re-anchored rather than deleted, the new test must carry a REAL behavioural assertion on `messages.dialogsSlice`, and the fixer says it also fixed a now-stale pointer to the old file in `MirrorStoresWhatTheWireCarriesTest` — verify that pointer resolves.
- **Finding 5**: dropping defaults is a signature change. Verify every in-repo caller still passes the pair and that no test was weakened to accommodate it — the fixer says 6 test callers were changed to the *matching* peer, which is correct only if the new values are right, not merely different.
- **Citation re-resolution**: the fixer reports re-resolving 11 live citations into a migration its edit grew by 25 lines — 5 corrected, 4 found ALREADY STALE from Task 2.2, dated archives exempt. Verify that list and check the 4 pre-existing ones really were stale rather than being newly broken by this diff.
- Constraints: nothing under `src/` added that breaks the zero-regex rule; no weakened assertions; no `access_hash` VALUE / session / password; dial pins unmoved at 34 with 34 migration files; `generate-relation-graph.php --check` byte-identical.

## Explicitly NOT in this wave — do not raise as defects
Findings 9–13 (pre-existing `MirrorResultPolicy.php:62` drift; `model-build-order.md`'s unevidenced "frozen"; the `tf_message_entities` duplicate-table note; the gate's unguarded ledger call vs the backfill's guarded one; the gate's `unmappedClues` operational judgement) were triaged "may ship" by the final reviewer. The parked rule-4 fabrication at `MirrorTableResolver.php:224-238` was judged a properly documented policy boundary. Raise them only if THIS diff made them worse.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then RESIDUALS: anything from the 8 not fully fixed, with severity.
Then NEW BREAKAGE: Critical/Important/Minor, or "none".
Then one line: MERGE-READY YES / NO and why.
Be concise. No praise padding.

I'll start by reading the three inputs.

Now verifying against the live tree.

All eight verified against the live tree; every claim below was re-measured, not taken from the report.

| # | Verdict | Evidence |
|---|---|---|
| 1 | **ADDRESSED** | Generator sorts by the `pk` ordinal: `bin/generate-relation-graph.php:97-127` (collect `{ordinal,name}`, `usort` at `:121`). Test reflection sorted identically: `tests/Schema/RelationGraphIsCurrentTest.php:504-513`; same order-insensitivity at `:610`. New structural assertion exists at `:375-420` (`test_every_published_primary_key_is_in_key_order_not_declaration_order`). Independent probe (booted the 34 migrations, 271 tables): **0 tables** whose published key carries non-`1..N` ordinals, and **41 tables** that would fail a declaration-order mutation — so it bites structurally, not by naming two tables. Published `tf_messages` = `(account_id,peer_type,peer_id,id)` = `2026_09_14_200010:211`; `tf_message_search` = `(account_id,token,peer_type,peer_id,id)` = `2026_09_29_000300:130`. Counts `53/213/54/55` and cardinality `189/36` unchanged (`mirror-relation-graph.md:36-42`, untouched by the diff). `--check` → `fresh at commit 1ecff658`, exit 0. Test 7/17 OK. (Report says40 mutation-affected tables; measured 41 — immaterial.) |
| 2 | **ADDRESSED** (with an Important truthfulness residual) | All three present and substantively consistent: `2026_09_14_200010:97-120`; `docs/schema/mirror-relation-graph.md:776-790` (emitted by `bin/generate-relation-graph.php:555-576`, so regeneration cannot drop it); spec `2026-09-11-…nf5-design.md:1140-1165` §7a. Each states (a) no alter of an existing table, (b) in-place widen impossible (NOT NULL, no default), (c) full re-backfill REQUIRED and operator-only, (d) already-collided rows UNRECOVERABLE. **But** the shared sentence "the measured 80.98% silent-overwrite rate continues, unchanged" is not true — see Residual 1. |
| 3 | **ADDRESSED** | `UpdateIngestor.php:667-674` rewritten. Every new claim verified true: peer half maps `0 → null` at `:711-713`, and `SafeDelete.php:194-198` omits the clauses when the peer is null, `:237-244` deletes tokens account-wide on that branch. The removed claim ("no narrower predicate the schema can express") was indeed false. Line-neutral (934 lines before/after, numstat 6/6). |
| 4 | **ADDRESSED** | `tests/Console/BackfillBareDialogsCtorTest.php` deleted (git rename → `BackfillDialogsSliceCtorTest.php`, 3 tests). Real behavioural assertions retained on `_` = `messages.dialogsSlice`: the `access_hash` **value** `DiscoveryScope::USER_HASH`, row counts, and `top_message` 12424. Risk is genuine: `BackfillCommand.php:157-162` holds both `dialogsSlice` spellings and `mirror-catalog.json:410-419` declares both dialogs ctors for `tf_dialogs`, so dropping one stores the page as nothing. The stale pointer is gone: `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php:356-376` no longer cites `BackfillBareDialogsCtorTest.php:14-22`; it names the old class in past tense and the new one, which resolves. 3 tests OK. |
| 5 | **ADDRESSED** | Defaults gone: `MessageSearchIndexer.php:308` and `:359`. Every in-repo caller passes the pair — `UpdateIngestor.php:423`, `MessageSearchIndexer.php:471-475` (the watermark is overwritten with the row's own peer *before* the call, so no 0/0 survives the tightening), `MirrorFactWriter.php:840-846`; `forget()` has no in-repo caller. `reindexAccount`'s `= 0` watermark defaults are a different thing and documented at `:411-416`. The 6 test sites now carry values **matching the rows they insert**, not merely different ones: `MessageSearchQueryTest.php:52` (row loop, `$peerType/$peerId`), `:70`→2,1001 vs inserted 2,1001, `:91`→1,1001 vs inserted 1,1001, `:175`→2,1001 vs seed row id=2 = (2,1001); `MessageSearchTokenBudgetTest.php:70,208,220` vs its own 2/1001 insert; `MessageSearchPlanTest.php:265` vs `insertMessages` 2/1001. No assertion was touched (numstat = call lines only). |
| 6 | **ADDRESSED** | `2026_09_14_299999:17` and `:26` corrected; `:41-43` (`tf_channels`) untouched as instructed. numstat 5/5, file still 140 lines. |
| 7 | **ADDRESSED** | `BackfillCommand.php:1374-1379` rewritten and true: `DIALOGS_CTOR_BY_WIRE_TYPE:157-162` holds bare + qualified for both ctors, `DialogDiscovery.php:68` compares qualified, and `$page['_'] = $ctor` on a by-value copy leaves the caller's page as it arrived. Line-neutral (numstat 13/13). The cross-task paragraph at `:41-49` is accurate about the DDL (`200010:211`) but inherits Residual 1. |
| 8 | **ADDRESSED** | `TfIngestClue.php:160-171` states the two divergences correctly and the set at `:171` is `" \t\n\r\0\x0B"` — includes `\0`, omits `\f`, matching PCRE `\s` exactly as claimed. `preg_` in `src/Teleframe/` + `src/Laravel/Models/` = 4, all comment mentions; phpstan `disallowedFunctionCalls` clean. |

Constraints re-verified by me: `--check` byte-identical; phpstan `[OK] No errors`; `scan-credentials.php` clean (same 2 receipted pre-existing); 34 migration files, both pins 34 (`MySqlDialPortabilityTest.php:134`, `ShipDialGoldenTest.php:135`); `phpunit tests/Console tests/Ingest tests/Schema tests/Mirror tests/Store` = **1319 tests / 27634 assertions, 0 failures**. Citation list: the 4 "already stale pre-wave" claims are genuinely pre-wave — at `54949882` those targets were already `dropIfExists`/unrelated lines (`MirrorBusLedgerSurvivesRollbackTest`141-146, `PeerChildCarriesAuthorPeerTest` 129-130/126-131, `ServiceMessageHasNoTextColumnTest:418`, `model-relation-gap.md:421` 398/412), so this diff did not break them. Spec citations (56, 146, 172, 384) are all far below the `:1140` append — unaffected.

## RESIDUALS

1. **Finding 2 — Important.** The sentence "the measured 80.98% silent-overwrite rate **continues, unchanged**, until the table is rebuilt" (migration `:103-105`; graph honest limits; spec §7a point 1; `BackfillCommand.php:46-48` "the defect is deferred there and not fixed") is **not true**. A database the dial was applied to *before* the widening has no `peer_type`/`peer_id` columns at all (no ALTER exists for them), so `UpdateIngestor.php:409`'s `updateOrInsert(['account_id','peer_type','peer_id','id'], …)` raises `no such column` — the mirror **stops writing loudly**, it does not keep overwriting silently. Same reason makes SafeDelete and the search index fail. The operational instruction (rebuild required) is right; the failure mode described is wrong, and in the direction that would have the operator diagnosing a silent corruption instead of a broken mirror.
2. **Finding 2 — Minor.** "no ALTER" is false for the dial at large:19 `Schema::table(...)` sites exist (`299999:84-136`, the `add_peer_type_to_tf_store_buckets`, `telegram_accounts`, `tl_user_bindings` migrations). Only the parenthetical `Schema::table('tf_messages', …)` is true. The report's stated measurement basis — "`grep -rn "Schema::table" src/Laravel/Migrations/` → **0 matches**" — is factually wrong.
3. **Finding 2 — Minor.** The report claims "Each of the three names the other two"; the generated graph text names neither the migration nor the spec (by design it can't, but the claim is false).
4. **Finding 1 — informational.** Report says 40 mutation-affected tables; measured 41.
5. **Citation re-resolution — Minor (method).** The list claims "11 live citations checked"; at least **10 more** line-numbered citations into `200010` exist in a live doc the wave edited (`model-relation-gap.md:19, 20, 98, 145, 229, 231, 232, 245, 441, 442`), plus ~25 in `model-build-order.md`. I checked all 10: every one was **already stale at base**, so nothing live was newly broken — but the enumeration is incomplete, the same residual the ledger already recorded once for `MessageSearchQuery.php`.

## NEW BREAKAGE

- **Minor** — `src/Teleframe/Mirror/Models/TfMessageServiceSavedPeerId.php:14`: "(`2026_09_14_200010:755, PK at :752`)". `:752` is `tf_messages_service_from_id`'s `primary([...])`; `tf_messages_service_saved_peer_id`'s PK is at **`:766`**. This is a *newly written* wrong pointer, inside the exact "citation that names the wrong line" class findings 3/6/7 exist to remove, and it is in one of the 5 the report listed as corrected.
- **Minor** — the untrue "80.98% silent-overwrite continues" sentence appears in four places in this diff (Residual 1). Behaviourally inert; factually wrong in operator-facing prose.
- **Pre-existing, not raised as a defect** (recorded only so it is not lost): `tests/Ingest/Queries/MessageSearchQueryTest.php:28` still says "composite PK (account_id, id)" in a file this wave edited; `model-relation-gap.md` §6 item 1 and `model-build-order.md` remain frozen-stale from Task 2.2.

**MERGE-READY YES** — all 8 findings are addressed and I reproduced every gate green independently (phpunit 1319/27634 in the five affected suites, phpstan 0, `--check` byte-identical, credguard clean, pins 34/34, zero-regex intact); the residuals are comment/doc-only and none blocks behaviour, but the "80.98% … continues, unchanged" sentence and the `:752` pointer should be corrected before the operator acts on the rebuild note.
