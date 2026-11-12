You are an IMPLEMENTER for FIX ROUND 1/5 on Task 3.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `8757519f`, working tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 654 tests / 20612 assertions / 0 errors; phpstan level 5 clean.

SPEC passed. Fix the four Important findings and the four pulled-in Minors. They share one theme: **a claim that is stronger than what was actually established** — the exact class this task was chartered to eliminate.

Read the report: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-3.1-report.md

## Important

**I1 — `tf_admin_log_events` has no "no edge declared" pin, and that asymmetry is the whole danger.**
`NestedEdgePlacesRealValuesTest.php:1755` pins `assertNull($catalog->table($t)->sources)` for `tf_todo_lists` and `tf_saved_reaction_tags` because a valid walking edge exists for them. The excuse at `EveryCataloguedTableIsReachableTest.php:770-781` records the IDENTICAL fact for `tf_admin_log_events` — `channels.adminLogResults.events` "VALIDATES and walks (measured: 1 fact)" — and adds no equivalent pin. Verified: the 37-edge catalog dump contains no `tf_admin_log_results.events`. The method exclusion is pinned, but the EDGE ABSENCE is not, and `MirrorResultPolicy.php:80-81` names exactly that as the danger ("the moment somebody adds that edge… with no other signal firing").
Fix: add `tf_admin_log_events` to the `assertNull($catalog->table(...)->sources)` loop in `test_a_table_whose_shipped_key_names_a_synthetic_id_gets_no_edge`, with its own reason string. That way adding the edge turns the suite RED — which is the whole point of excusing it in writing.

**I2 — the report's headline "29 edges total" is wrong. 29 is the count of tables WITH an edge; the catalog has 37 edges.** 26 pre-existing + 11 landed = 37 (each `sources` row counted). In a report whose entire value is that its numbers are measured rather than transcribed, this is the one number a reader will quote. Correct it, and state both numbers with what each counts.

**I3 — "Per-table disposition — 36 tables" is not per-table.** §9.1–§9.3 name 17 tables; the other 19 are aggregated as "19 pre-existing/reachable" with no list. `tf_group_calls` appears NOWHERE in the disposition despite being one of the 7 edge-less tables — it is covered solely by the gate's `routableTopLevel` arm (`groupCall` via `UPDATE_FACT_FIELD`). And `tf_messages` is double-counted: §9.1 lists it under "EDGE LANDED AND PROVEN TO PLACE A REAL VALUE" with the note "pre-existing (top-level route) | unchanged" — it is neither landed nor value-proven here.
Fix: make the disposition genuinely per-table for all 36, with each one's actual route (edge / pre-existing edge / top-level route / documented-unreachable) named. Derive it from the catalog rather than transcribing it.

**I4 — a fabricated wire field in a fixture, contradicting the excuse shipped in the same commit.** `EveryCataloguedTableIsReachableTest.php` `REACHABLE['messages.getSavedReactionTags']` and `NestedEdgePlacesRealValuesTest.php:2017` both carry `'id' => 9011` on a `savedReactionTag`. `TL:1814` has no `id` — which is the ENTIRE stated reason for excusing the table (`:760-763`). This is the same defect class already caught twice in this task (`attachMenuBotBot`; a bare-string `title:TextWithEntities`). Harmless today because the table is excused, but a future edge would land for the wrong reason.
Fix: drop `'id' => 9011` from both.

## Minors, pulled in — same rule, applied five times already this session

- **M5 — hand-edit residue.** `mirror-catalog.json:1266` and `:1733`: `tf_saved_reaction_tags` / `tf_todo_lists` are re-indented to 0-space keys with 3-space bodies, while all 34 other entries use 1-space. Valid JSON, but inconsistent — reformat the two blocks to match.
- **M6 — off-by-one citation.** Report §0.2 cites `$walker->collect($update)` at `:139`; the call is at `src/Laravel/MirrorIngesterFactory.php:138` (139 is the closing paren).
- **M7 — the report claims STRONGER evidence than it shows.** Report §12 says the `tf_dialog_filters_title` control "proves the resolver is right". Measured: a bare-string `dialogFilter.title` fixture decomposes to `{"account_id":42,"id":2}` with NO `text` column at all, so nothing in this diff shows a `TextWithEntities` child placing a `text` value into that table. The conclusion still holds (the resolver emits `text`, that migration declares `text`, the two todo migrations declare `title`/`message`) — it is just DDL-level evidence, not behavioural. State it as what it is. Note the `tf_todo_items` control in §10.2 IS behavioural and does hold — say so, so the reader knows which is which.
- **M8 — prose reads as production-reachable when it is not.** 4 of 11 landed edges ride RPC methods NOT in `MirrorResultPolicy::DEFAULT_METHODS`: `messages.getHistory` (forum_topics), `messages.getBotApp`, `messages.getBotResults`, `messages.getAttachMenuBots`. They place in a test envelope but are not mirrored in production without a policy admission. Not a defect — the policy treats an edge as the PRECONDITION for admission, not a guarantee — but §9.1's "edge-landed-and-proven" reads as production-reachable. Add a sentence saying so.

## PARKED — do NOT fix

`MirrorResultPolicy.php:62` claims `messages.getAllStickers` is admitted "for the nested parent its result carries", but it is absent from the list at `:107-116`. This is PRE-EXISTING drift in a file this diff does not touch; correcting it would widen this diff into unrelated territory. Note it in the report, change nothing.

Also parked by earlier ruling: `MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" figures (inherited from the brief); `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound; `docs/schema/model-build-order.md`'s frozen dated artifact.

## Constraints

- **The catalog validator works — do not weaken it.** It correctly rejected 4 of 6 edges proposed on 2026-10-02. `MirrorCatalog` was correctly NOT touched by the last round; keep it that way unless I1 truly requires it (it should not).
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Only `mirror-catalog.json` changed in `src/` last round.
- **Never weaken an assertion.** I1 makes coverage STRONGER; the report items are prose.
- **No `access_hash` VALUE, session value, or DB password.** I4 removes one fabricated field; fixtures stay synthetic. (`access_hash` as a COLUMN name is fine.)
- Dial ratchet: both pins 34, 34 migration files. No migration added.
- **If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file.** M5 reformats JSON (no line shift in PHP files, but re-check); M6 is a report citation.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `8757519f` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.
- Scope fence: `src/Laravel/Migrations/**` and `src/Teleframe/Ingest/{UpdateIngestor,SafeDelete,MessageSearchIndexer}.php` are Task 2.2's. Report defects there; do not fix them.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Ingest/EveryCataloguedTableIsReachableTest.php tests/Ingest/NestedEdgePlacesRealValuesTest.php`
- prove I1's new pin BITES: add `channels.adminLogResults.events` to the catalog temporarily, confirm the suite goes RED, restore. Report the output.
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`

APPEND a "Round 1 fix" section to the SAME report: per finding, what changed with file:line, the covering test, the command, its output. For I3, include the corrected per-table disposition.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open, and the I1 RED proof output. Under 15 lines.

I'll start by reading the report and the relevant test files.

Now let me read the relevant parts of the test files.

Now I'll make the edits. First M5 (JSON reformat):

Now I4 — drop the fabricated `id` from both fixtures:

Now I1 — the `tf_admin_log_events` edge-absence pin:

Restoring the control comment I clipped:

Now the I1 RED proof — temporarily add the forbidden edge:

Restored (diff is only the M5 indentation). Now the full gates:

Now I need the measured per-table disposition for I3. Let me derive it from the catalog with the real walker:

Now I'll append the Round 1 fix section:

Now let me verify every citation I wrote, including the assertion counts:

Three citations I wrote need correcting (line shifts + a stale baseline number I should have measured). Fixing:

Now commit with explicit paths:

`.superpowers/` is gitignored (report stays uncommitted, as with prior rounds). Committing the three code files:

**Status: COMPLETE — all 4 Important + 4 Minors addressed.** Commit `e344f134` (on `8757519f`, not amended); working tree clean.

**Tests:** `tests/Console tests/Ingest tests/Schema` = 654 tests / 20613 assertions / 0 errors; the two gate files = 18 tests / 310 assertions GREEN; phpstan L5 `[OK] No errors`; standalone-smoke exit 0. Ratchet 34/34, `MirrorCatalog` untouched.

| Finding | Status |
|---|---|
| **I1** | FIXED — `NestedEdgePlacesRealValuesTest.php:470-487`, separate `assertNull` (loop kept at `:429-441`: its message "keys on a synthetic id nothing carries" would have been a third untrue claim, since this table is excused for a *missing scope*) |
| **I2** | FIXED in report — 37 declared `sources` rows / 32 distinct resolved edges / 29 tables-with-an-edge; all three stated with what each counts |
| **I3** | FIXED in report — all 37 runtime tables (36 JSON + `tf_messages_service`, derived at load): 11 LANDED + 18 PRE-EXISTING + 3 TOP-LEVEL-ROUTE + 5 DOC-UNREACHABLE, each with declared edge, resolved edge, and the envelope that walks it; `tf_messages` struck from §9.1, `tf_group_calls`/`tf_messages_service` named for the first time. Also found §13's own `191 assertions` is stale (243) — corrected |
| **I4** | FIXED — `'id' => 9011` dropped at `EveryCataloguedTableIsReachableTest.php:304-309` and `NestedEdgePlacesRealValuesTest.php:733-740` |
| **M5–M8** | FIXED in report — JSON whitespace only (line counts unchanged, json-equality asserted); `:138` cite corrected; `tf_dialog_filters_title` restated as DDL-level evidence (`tf_todo_items` confirmed behavioural at `:720-721`); 4-of-11 policy caveat added |
| **PARKED** | `MirrorResultPolicy.php:62` `getAllStickers` drift recorded, untouched. Report appended (`.superpowers/` is gitignored, so uncommitted as in prior rounds) |

**I1 RED proof** — with `channels.adminLogResults.events` temporarily added to the catalog:

```
................F.                                                18 / 18 (100%)

1) …NestedEdgePlacesRealValuesTest::test_a_table_whose_shipped_key_names_a_synthetic_id_gets_no_edge
tf_admin_log_events must declare NO edge — it is UNREACHABLE BY POLICY, and channels.adminLogResults.events
VALIDATES and WALKS (measured: 1 fact), so nothing in the scheme forbids declaring it. … MirrorResultPolicy.php:83
names the danger this assertion exists for: "the moment somebody adds that edge, this list goes from safe to
actively wrong with no other signal firing". The fix is a resolver threading the RPC chat parameter into the key — not an edge.
Failed asserting that Array &0 [ 0 => Array &1 [ 'parentLabel' => 'channels.adminLogResults', 'field' => 'events',
'ctor' => 'channels.adminLogResults', 'context' => Array &2 [] ] ] is null.
/home/me/Documents/projects/teleframe/tests/Ingest/NestedEdgePlacesRealValuesTest.php:470
FAILURES!  Tests: 18, Assertions: 288, Failures: 1.
```

Note: exactly **one** failure fires, and it is the new pin — no other assertion notices that edge, which is precisely the danger `MirrorResultPolicy.php:83` describes. Catalog restored (`git diff` = M5 whitespace only) and re-verified `OK (18 tests, 310 assertions)`.
