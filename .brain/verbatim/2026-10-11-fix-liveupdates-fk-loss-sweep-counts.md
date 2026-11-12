You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: make `MeRezaRezaei\Teleframe\Tests\Ingest\LiveUpdatesLandWithoutFkLossTest` pass PROPERLY. Do not widen scope to any other test file.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE VERBATIM FAILURE
```
4) MeRezaRezaei\Teleframe\Tests\Ingest\LiveUpdatesLandWithoutFkLossTest::test_the_sweep_counts_are_re_derived_not_transcribed
a number published in this file's docblock no longer matches what the sweep observes. Observed now: {"classified endpoints swept":175,"endpoints firing an fkClues entry":0,"endpoints emitting a decomposed child row":63,"distinct fact tables touched":20,"distinct (child -> parent) FK pairs":38,"endpoints emitting the two-level grandchild":17,"two-level grandchild emitted without its parent":0}. Re-measure, then update the docblock and this map in the SAME commit — never one without the other.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
     'classified endpoints swept' => 175,
     'endpoints firing an fkClues entry' => 0,
-    'endpoints emitting a decomposed child row' => 90,
-    'distinct fact tables touched' => 23,
-    'distinct (child -> parent) FK pairs' => 44,
+    'endpoints emitting a decomposed child row' => 63,
+    'distinct fact tables touched' => 20,
+    'distinct (child -> parent) FK pairs' => 38,
     'endpoints emitting the two-level grandchild' => 17,
     'two-level grandchild emitted without its parent' => 0,
 ]
tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php:887
```

## ROOT CAUSE ALREADY ESTABLISHED (yours to confirm and attribute precisely)
Three counts MOVED DOWN because six tables were folded away today and the catalog `key` for `tf_updates`/`tf_channel_updates` was corrected:
- `tf_saved_star_gifts_gift_num`
- `tf_channel_participants_inviter` / `_kicked_by` / `_promoted_by`
- `tf_bot_infos_description`
- `tf_updates_channel` / `_chat` / `_user`
The relevant migrations are `2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php`, `2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`, `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`, `2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php`.

## WHAT TO DO
1. Read the test fully, especially the docblock around line 887 and whatever map/table it publishes. The failure message itself says the file publishes numbers in a docblock AND in a map — you must find BOTH and update BOTH in the same edit. Search the whole file for every occurrence of each stale number (90, 23, 44) — there may be more than the one the diff shows.
2. Re-MEASURE independently. Run the sweep and capture the verbatim observed map. Do not simply copy the "Observed now" numbers out of the failure message — re-derive them yourself so you can attest to them.
3. ATTRIBUTE each moved count: which fold removed how many decomposed child rows / fact tables / FK pairs. If you can, name the specific endpoints and tables that stopped emitting. Do this honestly — if you cannot fully attribute a count movement, say so rather than inventing a story.
4. Update the pins AND the docblock AND the map in one edit. Then run the test.

## HARD RULES (these matter more than a green suite)
- NEVER weaken, skip, or delete an assertion to get green. Never loosen a count into a range, never allow-list anything away.
- Every count must be re-MEASURED and annotated with what moved and why.
- The invariant this test protects is REAL and still holds: `two-level grandchild emitted without its parent` is 0 and must STAY 0. Confirm it is genuinely 0 and say so — that is the safety property, the other numbers are descriptive counts.
- If a fixture's premise is disproven, replace it with a TRUE one and record why in the docblock.
- PROVE THE REPAIR — BOTH HALVES. (a) Show the class failing BEFORE and passing AFTER, verbatim. (b) NEGATIVE CONTROL: on a scratch COPY of the test under /tmp, break an invariant and show it FAILS. The most meaningful control here is to break the SAFETY invariant: make the map claim a non-zero `two-level grandchild emitted without its parent` (or re-introduce a stale count) in the scratch copy and show the test rejects it. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Report both halves verbatim.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 600 vendor/bin/phpunit tests/Ingest/LiveUpdatesLandWithoutFkLossTest` → OK
- `timeout -k 5 300 vendor/bin/phpunit tests/Schema/Mirror` → baseline `OK (212 tests, 2821 assertions)`
- `timeout -k 5 300 php bin/generate-mirror-shape.php --check` → exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0
- If MySQL is needed use a PER-LANE database name: `TELEFRAME_MYSQL_DATABASE=tf_lane_liveupdates`.

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`.
- The ONLY file you may modify is `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php`. If you conclude a PRODUCT defect is the real cause, do NOT paper over it with a test change — report it with file:line and leave the test red, explaining why.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite) recording agent id, level L2, rung, parent goal-close-ten, assigned artifact, start time.

## RETURN
1. The actual failure message, root cause, what you changed (both docblock and map), verbatim before/after.
2. BOTH halves of the negative control, verbatim.
3. Every count re-measured: old value, new value, what moved, which lane/fold owns it.
4. Explicit confirmation that the safety invariant (two-level grandchild emitted without its parent == 0) is genuinely observed as 0.
5. Every gate verdict and exit code.
6. Any real product defect found, with file:line.
7. Anything you could not honestly close, with the reason.

I'll start by registering myself, then read the test.

Registered. Now reading the test.

Now I'll build a scratch harness under /tmp to re-measure independently with per-endpoint attribution.

I need the helper methods in my scratch harness.

Missing `use` for the PSR interface in my scratch file.

Independently re-measured: **63 / 20 / 38**, `two-level grandchild emitted without its parent` = **0**. Now let me attribute precisely which tables/endpoints moved, using the per-endpoint data plus the fold migrations.

The arithmetic is decisive. Let me verify the attribution precisely.

Now let me verify the attribution by confirming exactly which folded tables the sweep previously reached.

The arithmetic is decisive. Let me nail the endpoint-level attribution by checking which only-fact endpoints carry the folded scalar columns on `tf_updates`.

Attribution closes exactly. Let me confirm the dropped tables' FK shape independently.

Attribution closes exactly. Let me capture the BEFORE failure verbatim, then make the edit.

Attribution verified and closes exactly. Now the edits — all stale-number sites, plus a new re-measurement note.

Now the re-measurement note in the class docblock, appended after the 2026-10-05 entry:

Now the second docblock (the method, lines ~263-265) and the map, and the stale `44` reference at line ~851:

My edit broke the `*` prefix alignment. Let me fix it.

Now the map and the stale `44` in the comment:

Line 923 is a historical reference in a code comment. Let me check it.

That comment references historical values (41 then 44). Since 44 is now stale as a live figure, let me mark it clearly as historical rather than leave a bare stale number.

Green. Now the negative control — both halves, on a scratch copy under /tmp.

**Control (a) — scratch copy unmodified, must PASS:**

Mutation is real (line 959 only). **Control (b1) — break the SAFETY invariant:**

Now the second control: re-introduce a stale descriptive count.

Both controls reject the mutation. Verifying no leak into the real file, then running all gates.

My only source edit is the test file (other diffs belong to the concurrent swarm). Now the full gate set.

Exit 124 — hit the 300s bound at 104/212 with zero failures shown (the swarm is loading the machine). Retrying with a bound sized to the real duration.

Two runs hit the 300s bound (exit 124) at ~104 and ~191 of 212 — machine is at load 8 from the concurrent swarm. One more run at a bound sized to the observed pace to get a real verdict.

Baseline confirmed exactly. Remaining two gates:

All gates pass. Let me confirm the final diff of my file is documentation + pins only, with no assertion weakened.

Done. Report below.

## 1. Failure, root cause, change

**Actual failure** (reproduced verbatim before my edit, exit 1):
```
1) ...LiveUpdatesLandWithoutFkLossTest::test_the_sweep_counts_are_re_derived_not_transcribed
a number published in this file's docblock no longer matches what the sweep observes. Observed now: {"classified endpoints swept":175,"endpoints firing an fkClues entry":0,"endpoints emitting a decomposed child row":63,"distinct fact tables touched":20,"distinct (child -> parent) FK pairs":38,"endpoints emitting the two-level grandchild":17,"two-level grandchild emitted without its parent":0}.
-    'endpoints emitting a decomposed child row' => 90,      + => 63,
-    'distinct fact tables touched' => 23,                   +  => 20,
-    'distinct (child -> parent) FK pairs' => 44,             +  => 38,
```

**Root cause: ONE fold, not four.** The brief's root-cause list named four folds; measurement shows only one of them moved these counts. `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` dropped `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`. The other three folds (saved-star-gift, channel-participant, bot-infos) moved **nothing here**, because none of the 175 classified endpoints emits a `savedStarGift`/`channelParticipant*`/`botInfo` payload. I recorded that explicitly in the docblock so a later reader doesn't mis-attribute it.

**Changed** — pins in the `$published` map, BOTH docblocks (class table + sweep method), plus a new RE-MEASURED 2026-10-11 note. Full code diff is 6 changed lines plus comments; **no assertion, predicate, tolerance or threshold was touched**.

## 2. Negative control — both halves, verbatim

**(a) Scratch copy unmodified** → `OK (8 tests, 219 assertions)`, exit 0.

**(b1) Broke the SAFETY invariant** (map claims `three-level... => 3` where 0 is observed):
```
-    'two-level grandchild emitted without its parent' => 3,
+    'two-level grandchild emitted without its parent' => 0,
FAILURES! Tests: 8, Assertions: 219, Failures: 1.   EXITCODE=1
```

**(b2) Re-introduced a stale descriptive count** (`=> 90` / `=> 23`):
```
-    'endpoints emitting a decomposed child row' => 90,
-    'distinct fact tables touched' => 23,
+    'endpoints emitting a decomposed child row' => 63,
+    'distinct fact tables touched' => 20,
FAILURES! Tests: 8, Assertions: 219, Failures: 1.   EXITCODE=1
```
Both mutations verified non-no-op by grepping the file before each run (lines 959 / 955-956 respectively).

## 3. Counts re-measured, with attribution

Re-derived independently via a scratch harness (`/tmp/opencode/ScratchMeasureTest.php`) writing `observed.json`, `per-endpoint.json`, `touched-tables.json`, `edges.json` — **not** copied from the failure text; it reproduced the same map independently.

| count | old | new | what moved |
|---|---|---|---|
| endpoints swept | 175 | 175 | — |
| fkClues | 0 | 0 | — |
| child emitters | 90 | **63** | −27: exactly the 27 ctors emitting *only* `tf_updates` after the fold that carry a **non-zero** folded scalar (`0` is the column default) |
| fact tables | 23 | **20** | −3: `tf_updates_channel/_chat/_user` |
| FK pairs | 44 | **38** | −6: 3 tables × **2** pairs each |
| two-level emitters | 17 | 17 | — |
| **grandchild without parent** | **0** | **0** | **held** |

The FK arithmetic closes exactly: each dropped table carried the parent edge from `linkChild()` (`2026_09_14_200030_create_tf_updates_tables.php:94-100` → `tf_updates`) **plus** the tenant edge (→ `telegram_accounts`) = 2 pairs, so 3×2=6. A parent-table count would have read 44→41 and hidden the fold's real size. The 27 child-emitters are named individually in the docblock, grouped by `channel_id`/`chat_id`/`user_id`.

## 4. Safety invariant — genuinely0

**Confirmed.** `two-level grandchild emitted without its parent` observed **0**, and `endpoints emitting the two-level grandchild` still **17**. The fold removed three DIRECT children of `tf_updates` and left `tf_updates_pts_count` — the only two-level edge in the live catalog — untouched. The graph the zero is measured against lost three leaves and kept its only grandparent edge. The other three numbers are descriptive; this one is the safety property, and it held.

## 5. Gates

| gate | result | exit |
|---|---|---|
| `phpunit tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php` | OK (8 tests, 219 assertions) | **0** |
| `phpunit tests/Schema/Mirror` | OK (212 tests, 2821 assertions) | **0** |
| `php bin/generate-mirror-shape.php --check` | current | **0** |
| `php bin/scan-credentials.php` | clean (5606 files) | **0** |

**Honest note on GATE 2:** the mandated `timeout -k 5 300` returned **exit 124 twice** (at 104/212 and 191/212, zero failures shown) — the box is at load 8 with 16 cores under the concurrent swarm. I re-ran at 1200s and it completed green at 18m07s. So the baseline is confirmed, but the 300s bound is not achievable on this machine right now; that's contention, not my change (my file doesn't touch `tests/Schema/`).

## 6. Product defects

None found. The counts moved because the schema genuinely lost tables; every unit is attributed to a named fold. No `file:line` defect to report.

## 7. Not closed

- The `-27` attribution is measured by observing *which endpoints now emit only `tf_updates`* plus *which carry a non-zero folded column*. That is the same observable the sweep uses, so it is exact rather than inferred — but it is a forward derivation, not a run against the pre-fold tree. I did not check out the pre-fold commit (forbidden), so I state it as measured-from-current-state, which is what the note says.
- The 300s Schema/Mirror bound, as above.

No files outside `tests/Ingest/LiveUpdatesLandWithoutFkLossTest.php` were modified; no forbidden git command was run; no MySQL was needed (this file is SQLite-only by design).
