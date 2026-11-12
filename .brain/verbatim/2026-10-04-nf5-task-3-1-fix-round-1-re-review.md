You are a SCOPED RE-REVIEWER for FIX ROUND 1/5 on Task 3.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Small diff (9.8 KB). Verdict each finding ADDRESSED or NOT ADDRESSED, flag NEW breakage only. Be brief.

Your three inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-brief.md
2. Implementer report — the "Round 1 fix" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-report.md
3. The diff ONLY (1 commit, 8757519f..e344f134): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-8757519f..e344f134.diff

## The findings

**I1** `tf_admin_log_events` had no "no edge declared" pin. `NestedEdgePlacesRealValuesTest.php:1755` pins `assertNull($catalog->table($t)->sources)` for `tf_todo_lists`/`tf_saved_reaction_tags` because a valid walking edge exists for them; the excuse in `EveryCataloguedTableIsReachableTest.php:770-781` recorded the IDENTICAL fact for `tf_admin_log_events` (`channels.adminLogResults.events` "VALIDATES and walks, 1 fact") with no equivalent pin. The method exclusion was pinned but the EDGE ABSENCE was not — and `MirrorResultPolicy.php:80-81` names exactly that as the danger ("the moment somebody adds that edge… with no other signal firing"). Required: add the pin so adding the edge turns the suite RED.

**I2** the report's headline "29 edges total" was wrong — 29 counts TABLES with an edge; the catalog has more edges. Required: correct it and state each number with what it counts.

**I3** "per-table disposition — 36 tables" was not per-table: only 17 named, the other 19 aggregated as "19 pre-existing/reachable" with no list. `tf_group_calls` appeared nowhere despite being one of the 7 edge-less tables (covered only by the gate's `routableTopLevel` arm). `tf_messages` was double-counted under "edge landed and proven" while being neither. Required: a genuine per-table disposition derived from the catalog, not transcribed.

**I4** a fabricated wire field contradicted the excuse shipped in the same commit: `'id' => 9011` on a `savedReactionTag` in two fixtures, while `TL:1814` has no `id` — the entire stated reason for excusing the table. Required: drop it from both.

**M5** hand-edit residue: `mirror-catalog.json:1266`/`:1733` re-indented to 0-space keys with 3-space bodies while 34 other entries use 1-space. **M6** report §0.2 cited `$walker->collect($update)` at `:139`; the call is at `MirrorIngesterFactory.php:138`. **M7** the report claimed the `tf_dialog_filters_title` control "proves the resolver is right" when it is DDL-level evidence, not behavioural (a bare-string `title:TextWithEntities` fixture decomposes with NO `text` column at all); the `tf_todo_items` control IS behavioural and does hold. **M8** prose read as production-reachable for 4 of 11 landed edges whose RPC methods are not in `MirrorResultPolicy::DEFAULT_METHODS` (`messages.getHistory`, `getBotApp`, `getBotResults`, `getAttachMenuBots`) — the policy treats an edge as a PRECONDITION for admission, not a guarantee.

## Verify specifically

- **I1's RED proof is the crux.** The implementer temporarily added `channels.adminLogResults.events` and reports EXACTLY ONE test failed — the new pin — with "no other assertion notices that edge". That is the whole value of I1: it demonstrates the danger was real and that the pin is the only signal. Judge whether that demonstration is convincing, and whether the new pin is genuinely a `assertNull` on the `sources` property rather than something that could pass for another reason.
- **I1 placed the pin in a SEPARATE `assertNull` (`:470-487`) rather than in the existing loop (`:429-441`)**, arguing the loop's message ("keys on a synthetic id nothing carries") would have been a third untrue claim, since `tf_admin_log_events` is excused for a MISSING SCOPE rather than a synthetic id. Judge that reasoning.
- **I2/I3 are report-only.** Verify the numbers are now right and internally consistent — the implementer states 37 declared `sources` rows / 32 distinct resolved edges / 29 tables-with-an-edge, and a per-table disposition over 37 runtime tables (36 JSON + `tf_messages_service`, derived at load) split as 11 LANDED + 18 PRE-EXISTING + 3 TOP-LEVEL-ROUTE + 5 DOC-UNREACHABLE. Spot-check that split against the catalog yourself; a corrected number that is still wrong is not a fix. It also self-corrected a stale "191 assertions" to 243.
- **M5 must not shift line numbers.** The implementer claims the JSON edit is whitespace-only with line counts unchanged and json-equality asserted. Verify no `file:line` citation into that JSON shifted.
- `MirrorCatalog` must remain untouched (the validator must not be weakened). Dial ratchet unmoved (34/34). No `access_hash` VALUE, session value, or DB password. No assertion weakened.
- Also confirm `MirrorResultPolicy.php:62`'s `getAllStickers` drift was correctly PARKED (recorded, not fixed) — it is pre-existing in a file this diff does not touch.

## PARKED — do not re-raise
`MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" figures (inherited from the brief); `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound; `docs/schema/model-build-order.md`'s frozen dated artifact; the operator-only live-mirror verification.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE: Critical/Important/Minor, or "none".
Be concise. No praise padding.

I'll start by reading the three inputs.

Re-review complete. All findings verified against the tree, not the report.

| finding | verdict | evidence |
|---|---|---|
| **I1** admin-log edge-absence pin | **ADDRESSED** | Genuine `assertNull($catalog->table('tf_admin_log_events')->sources)` at `tests/Ingest/NestedEdgePlacesRealValuesTest.php:470`. I confirmed independently (in-memory injected catalog, no repo edit) that `table('tf_admin_log_events')->sources` is `NULL` today, and that injecting `channels.adminLogResults.events` **VALIDATES and produces exactly 1 fact** — so nothing but this pin can fire, confirming the report's load-bearing "measured: 1 fact". `MirrorResultPolicy::mirrors('channels.getAdminLog') === false` (policy `:107-116`), pinned by `tests/Schema/MirrorScopedKeyCorrectnessTest.php:505`. **Separate-assert reasoning is correct**: the loop message (`:429-441`) asserts a synthetic-id mechanism; `tf_admin_log_events` is a scope absence, so a loop entry would have added a third untrue claim. Loop + message untouched; control at `:498-506` correctly reworded "assertions above". *Caveat (does not change verdict):* the RED proof ran only the two Ingest files (report:353), so "exactly one failure" is proven in that scope, not whole-suite; suites iterating `tableNames()`/`resolveAll()` (`MirrorResolverKeyMatchesShippedDdlTest.php:215`, `MirrorScopedKeyDeclarationTest.php:401`, `BareDiscriminatorColumnTest.php:422`) were not in that run. |
| **I2** edge-count headline | **ADDRESSED** | Report `:400-415`. Independently measured: 37 declared `sources` rows (26 pre-existing + 11 landed, both verified against the JSON), `count($catalog->nestedSources())` = **32**, 29 tables-with-edge of 36 declared. Every figure matches and each is labelled with what it counts. |
| **I3** per-table disposition | **ADDRESSED** | Report `:417-483`. All 37 runtime tables listed: 11 LANDED + 18 PRE-EXISTING + 3 TOP-LEVEL + 5 DOC-UNREACHABLE. I dumped the catalog: the 18 pre-existing rows match the table's edge spellings exactly (incl. the 3-row `tf_bot_infos`, 2-row `tf_quick_replies`/`tf_channel_participants`); 11+18 = 29 = measured tables-with-edge; `tf_group_calls` (`:464`) and `tf_messages_service` (`:466`) now named; `tf_messages` struck from §9.1 (`:422-425`) and reclassified. `tableNames()` = 37 confirmed. |
| **I4** fabricated `'id' => 9011` | **ADDRESSED** | Gone from both fixtures at the exact cited lines — `tests/Ingest/EveryCataloguedTableIsReachableTest.php:309`, `tests/Ingest/NestedEdgePlacesRealValuesTest.php:739`. No `9011` remains in `tests/` or `src/` (only unrelated TL constructor ids). `title` kept bare, correct for `title:flags.0?string`. |
| **M5** hand-edit residue | **ADDRESSED** | `json.loads(old) === json.loads(new)` → true; 1962 lines before and after → no `file:line` citation shifted. `:1266` and `:1733` now use the 1-space-key/2-space-body form; diff is whitespace-only. |
| **M6** off-by-one citation | **ADDRESSED** | `$walker->collect($update)` verified at `src/Laravel/MirrorIngesterFactory.php:138`; `:139` is the closing `),`. File not in the diff, so the correction holds. |
| **M7** `tf_dialog_filters_title` control | **ADDRESSED** | Report `:527-549` now concedes DDL-level only. Verified: `EveryCataloguedTableIsReachableTest.php:172` and `MirrorDeclaredSourcesPlaceRowTest.php:139` both spell `title` as a bare string, so no `text` column exists in any fixture — the concession is accurate. `tf_todo_items` control is genuinely behavioural (`NestedEdgePlacesRealValuesTest.php:720-721`, `textWithEntities` + `'text' => 'buy milk'`). One slip: the report cites `tests/Mirror/MirrorDeclaredSourcesPlaceRowTest.php`; the file is at `tests/Ingest/`. |
| **M8** 4 non-admitted edges | **ADDRESSED** | Report `:551-573`. Verified `DEFAULT_METHODS` (`:107-116`) has 8 entries and omits `getHistory`/`getBotApp`/`getBotResults`/`getAttachMenuBots` (`mirrors('messages.getHistory') === false`). Framing as *precondition, not guarantee* matches the code. |
| park: `MirrorResultPolicy.php:62` | correctly parked | `:62` names `messages.getAllStickers`; `:107-116` omits it. File absent from the diff → genuinely pre-existing, recorded not fixed. |

Constraints re-checked: `MirrorCatalog` untouched (diff = 3 files: catalog JSON whitespace + 2 test files); 34 migrations, ratchet unmoved; credential guard `PASS` (only 2 baseline-receipted exposures); no session value, `access_hash` value, or DB password introduced; no assertion weakened (test diff is additive plus one removed fixture field). `phpunit tests/Ingest/{Every…,Nested…}` green at **18 tests / 310 assertions** — matching the report's self-corrected figure. phpstan not re-run: the only `src/` change is whitespace inside JSON and phpstan analyses `src` only.

## NEW BREAKAGE

**none.**
