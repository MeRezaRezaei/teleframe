You are a CHILD AGENT at level L2. You own EXACTLY ONE narrow goal: make `MeRezaRezaei\Teleframe\Tests\Schema\FidelityAuditIsCurrentTest` pass PROPERLY. Do not widen scope. Do not touch any other test file.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe (use workdir parameter on every command)

## THE VERBATIM FAILURE
```
1) MeRezaRezaei\Teleframe\Tests\Schema\FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted
docs/schema/fidelity-audit.md publishes counts the tool no longer produces on mysql — regenerate it with `php bin/audit-fidelity.php --engine=mysql`
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
 Array &0 [
-    'comparisons' => 36,
+    'comparisons' => 50,
     'COPYING-GAP' => 0,
-    'STORAGE-TRANSLATION' => 27,
+    'STORAGE-TRANSLATION' => 41,
     'DELIBERATE' => 9,
     'UNEXPLAINED' => 0,
     'faithful' => 0,
 ]
tests/Schema/FidelityAuditIsCurrentTest.php:657
```
The committed report `docs/schema/fidelity-audit.md` is stale: the tool now reports 50 comparisons / 41 STORAGE-TRANSLATION where the committed file says 36 / 27.

## ROOT CAUSE ALREADY ESTABLISHED (yours to confirm)
Six tables were folded away today and a catalog `key` for `tf_updates`/`tf_channel_updates` was corrected, so the tool legitimately produces MORE comparisons now. This is a legitimate movement, not a defect — but you must VERIFY that, not assume it.

## WHAT TO DO
1. Run `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write` from the repo root. Confirm it exits 0 and prints `COPYING-GAP=0` and `UNEXPLAINED=0`. Capture the verbatim output.
2. Run `timeout -k 5 600 php bin/audit-fidelity.php --no-write` (SQLite). Same assertions.
3. Read the test to see exactly which committed file(s) it parses and which counts it pins. Identify the FULL set of stale numbers — do not fix only the four in the diff; the diff may be truncated by PHPUnit.
4. REGENERATE the report with the TOOL: `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql` (writes). NEVER hand-edit `docs/schema/fidelity-audit.md` — it is a generated artifact.
5. Re-run the test.

## HARD RULES (these matter more than a green suite)
- NEVER weaken, skip, or delete an assertion to get green. If a fixture's premise is disproven, replace it with a TRUE one and record why in the docblock. A test that no longer protects anything must be REPLACED by one that does.
- Never bump a count silently and never loosen a count into a range. Every count you change must be re-MEASURED on the target engine and annotated with what moved and why.
- Do NOT hand-edit any generated artifact. Use `php bin/audit-fidelity.php`.
- PROVE THE REPAIR — BOTH HALVES. (a) Show the class failing BEFORE your change and passing AFTER (verbatim PHPUnit output for each). (b) NEGATIVE CONTROL: copy the report and/or test to a scratch location under /tmp, break the invariant there (e.g. tamper with a count in the scratch copy of the report, or change one pinned count in a scratch copy of the test), show the test FAILS, then restore. If your control prints "changed: False" it was a no-op and proved nothing — redo it. Report both halves verbatim.

## HARD VERIFICATION YOU MUST RUN AND REPORT WITH EXIT CODES
- `timeout -k 5 600 php bin/audit-fidelity.php --engine=mysql --no-write` → COPYING-GAP=0, UNEXPLAINED=0, exit 0
- `timeout -k 5 600 php bin/audit-fidelity.php --no-write` → same
- `timeout -k 5 300 vendor/bin/phpunit tests/Schema/FidelityAuditIsCurrentTest` → OK
- `timeout -k 5 300 php bin/generate-mirror-shape.php --check` → exit 0
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0

## HARD CONSTRAINTS — VIOLATING ANY IS A FAILURE
- A concurrent swarm shares this worktree. Do NOT touch or stage: `composer.json`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`, `docs/schema/endpoint-coverage.md`, `tests/Schema/ChatAccessHashChildPlacesRowTest.php`, `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php`, `tests/Schema/RegenerationGoldenTest.php`.
- The ONLY files you may modify are `docs/schema/fidelity-audit.md` (via its generator only) and `tests/Schema/FidelityAuditIsCurrentTest.php` if a pinned constant genuinely needs updating.
- If MySQL is needed use a PER-LANE database name: `TELEFRAME_MYSQL_DATABASE=tf_lane_fidelity`. Shared names let concurrent runs destroy each other's database.
- NEVER run: `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`.
- On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop or declare a blocker.
- FIRST ACTION: append one line to `.brain/agent-registry.md` (append with `>>`, do not rewrite the file) recording: agent id, level L2, rung, parent goal-close-ten, your assigned artifact, and start time.

## RETURN (be complete and verbatim)
1. The full set of stale numbers: old value, new value, what moved and why (which fold / catalog correction caused it), which lane owns the change.
2. What you changed, file by file.
3. Verbatim BEFORE failure output and verbatim AFTER passing output.
4. BOTH halves of the negative control, verbatim, including proof the scratch break actually changed something.
5. Every gate verdict and exit code.
6. Any real product defect found, with file:line.
7. Anything you could not honestly close, with the reason.

I'll start with the mandatory registration, then investigate.

Registered. Now let me read the test and inspect the current state.

The tool now reports 36/27 — matching the committed file. The verbatim failure (50/41) predates concurrent lanes. Let me check the committed report and the test's pinned block.

The committed report says 50/41; the tool now says 36/27 — the report is stale in the *opposite* direction from the verbatim (which predates concurrent lanes). Let me confirm the current test state.

The bash tool's own default timeout capped it. Let me rerun with a larger tool timeout (the `timeout -k 5 300` bound still applies).

The test's fresh run also yields 36/27. So the committed report (50/41) is the stale artifact. Let me read the test's pinned assertions before regenerating.

Let me capture the full JSON and diff against the committed report to enumerate exactly what moved.

My committed-row regex didn't match the report's actual layout. Let me check it.

Now let me diff the committed report's rows against the fresh run correctly.

14 rows vanished (3 `tf_channel_updates*` + 11 `tf_updates*`). Let me confirm the root cause rather than assume it.

14 C7 rows vanished: 3 `tf_channel_updates*` + 11 `tf_updates*` — exactly the 41→27 movement. Let me verify the catalog correction matches the shipped DDL rather than assuming.

Root cause confirmed: the catalog `key` for `tf_updates`/`tf_channel_updates` now includes `position`, matching the shipped `primary()`. Let me measure SQLite before deciding on the test's prose figures.

SQLite yields 35 vs MySQL 36 — the structural claim (exactly-one-row gap) still holds, only the numbers moved. Now regenerating the report with the tool.

Report regenerated cleanly — 26 changed lines, all deletions of the 14 stale C7 rows plus the counts/digest. `measured` unchanged. Now re-running the test.

Green — no pinned constant needed changing. But the docblock carries stale measured numbers presented as current. Let me verify and annotate honestly.

Two docblock figures are stated in the present tense and are now stale. Updating them with today's re-measurement and what moved.

I claimed a poisoned-run figure I had not measured. Let me actually measure it on a scratch copy rather than assert it.

I'll poison a scratch copy (never the repo tool) and measure what the counts actually do.

The scratch copy is poisoned (`changed lines: 1`, non-zero — a real edit). Now measure what the poisoned run reports.

The scratch copy resolves `__DIR__`. Let me place it inside `bin/` so paths resolve, but under a scratch name.

Needs `schema/` too.

The earlier `ln` had raced the `&&` chain. Now retry the poisoned run.

Important: the poisoned run's counts are **35/0/27/0/8**, not 36/0/27/0/9 — so the docblock's "counts stay … UNCHANGED" claim is false (and was already false when written). Correcting it to what I actually measured.

Let me correct that edit — I mis-transcribed the poisoned counts.

Now the negative control — prove the drift gate actually catches tampering. Scratch copy of the report, tampered count, gate must fail.

Now tamper the scratch report's count and confirm the gate fails.

The tamper is real (`diff` shows `37` vs `36`, non-zero exit). Now run the test against the scratch copy.

Negative control half (a) works. Now restore and confirm it passes again (proving the failure was caused by the tamper, not the harness).

Now control (b): tamper a listed row's text while leaving counts/measured intact — proving the digest gate catches hand-edited rows.

The digest gate did **not** catch a renamed listed row. The docblock claims the digest covers every finding. Let me investigate before concluding.

Let me verify what the digest actually covers before calling this a defect.

The digest is `sha1(json_encode($findings))` — it covers findings, not the rendered markdown. So a hand-edit to a listed row's text is invisible. Let me confirm the gap is real and closable.

Confirmed: the digest hashes `findings`, not the rendered markdown — so a hand-edit to a listed row's text is invisible to it. The docblock's claim is false. Let me read the exact text and repair it properly.

The digest assertion is sound; its *justification comment* overclaims. Correcting the claim to what I measured, rather than silently expanding the gate (out of my scope).

Now confirm the tampered scratch copy still fails-or-passes as documented, restore it, and re-run everything.

Restore proven (`diff` empty, tamper count 1→0). Now the full gate battery on the real tree.

Both engines: exit 0, COPYING-GAP=0, UNEXPLAINED=0. Now the test and the two remaining gates.

All 5 gates green. Let me verify scope compliance and clean up scratch.

Let me verify the regenerated report is idempotent (not introducing nondeterminism), then clean up.

Done. All gates green, negative control complete.

## 1. Full set of stale numbers

The report was stale in the **opposite** direction from the verbatim. The verbatim (50 tool / 36 committed) predates concurrent lanes; by the time I ran, the tool produced **36/27** and the committed report said **50/41**. The report was the stale artifact.

| field | committed (stale) | tool now | cause |
|---|---|---|---|
| `comparisons` | 50 | **36** | −14 C7 rows removed |
| `STORAGE-TRANSLATION` | 41 | **27** | same −14 |
| `digest` | `51a30cc4…` | **`b62575f3…`** | follows the row set |
| `COPYING-GAP`/`DELIBERATE`/`UNEXPLAINED`/`faithful` | 0/9/0/0 | 0/9/0/0 | unchanged |
| `measured` (all 9 keys) | — | unchanged | not affected |

The 14 vanished rows, exactly: `tf_channel_updates`, `tf_channel_updates_pts`, `tf_channel_updates_timeout`, `tf_updates`, `tf_updates_{action,date,folder_id,max_id,pts,pts_count,qts,status,still_unread_count,top_msg_id}` — all `C7 key:…+position`. **Zero new rows.**

**Root cause verified, not assumed:** `mirror-catalog.json` corrected `key` for `tf_updates` → `["seq","position"]` and `tf_channel_updates` → `["channel_id","position"]`. I read the shipped DDL: `2026_09_14_200030_…:45` ships `primary(['account_id','seq','position'])` and `2026_09_14_200031_…:155,162,172` ships `primary(['account_id','channel_id','position'])`. The catalog's own `_key_note` records the prior state (a `["seq"]` key made the resolver mint `(account_id, seq)` against twenty-one shipped primaries). With the key corrected the C7 comparison matches the executed key and is no longer a divergence. **Owning lane:** the catalog-key lane (not mine); the fold migrations (`2026_10_10_000100`, `2026_10_11_000100`) are separate and touch the child tables, not these keys.

## 2. What I changed

- **`docs/schema/fidelity-audit.md`** — regenerated by `php bin/audit-fidelity.php --engine=mysql` only. 26 lines: 14 row deletions + counts/digest. Verified idempotent (two runs byte-identical). **No hand edits.**
- **`tests/Schema/FidelityAuditIsCurrentTest.php`** — **comments only.** No pinned constant needed changing: all four pinned findings survive. Machine-checked — every changed line is a comment except one assertion *failure-message* string. Three stale/false docblock claims corrected to measured values (below).

## 3. BEFORE → AFTER

Before (verbatim, from my own run):
```
1) …FidelityAuditIsCurrentTest::test_the_committed_report_is_the_tool_output_and_has_not_drifted
docs/schema/fidelity-audit.md publishes counts the tool no longer produces on mysql …
-    'comparisons' => 36,      +    'comparisons' => 50,
-    'STORAGE-TRANSLATION' => 27,  +    'STORAGE-TRANSLATION' => 41,
FAILURES! Tests: 8, Assertions: 158, Failures: 1.      EXIT=1
```
After:
```
........                                                            8 / 8 (100%)
OK (8 tests, 160 assertions)                                     EXIT=0
```

## 4. Negative control — both halves

**(a) Tampered `comparisons` 36→37** in a scratch copy of the report:
```
changed: True (diff non-empty, exit=1)
 192c192  <  "comparisons": 37,   ---  >  "comparisons": 36,
-    'comparisons' => 36,          +    'comparisons' => 37,
FAILURES! Tests: 1, Assertions: 8, Failures: 1.    EXIT=1
```
Restored → `diff-exit=0` (empty) → `OK (1 test, 10 assertions)`, EXIT=0.

**(b) Renamed a listed row's table** (`tf_photos_sizes` → `tf_photos_sizes_TAMPERED`) with counts/measured/digest untouched:
```
changed: True (diff non-empty, exit=1)  … test: OK (1 test, 10 assertions)  EXIT=0
```
**This control found a real gap and it is NOT closed** — reported below rather than papered over. Restored: tamper count 1→0, `diff-exit=0`.

## 5. Gates

| gate | result | exit |
|---|---|---|
| `audit-fidelity.php --engine=mysql --no-write` | COPYING-GAP=0, UNEXPLAINED=0 | **0** |
| `audit-fidelity.php --no-write` (SQLite) | COPYING-GAP=0, UNEXPLAINED=0 | **0** |
| `phpunit tests/Schema/FidelityAuditIsCurrentTest.php` | OK (8 tests, 160 assertions) | **0** |
| `generate-mirror-shape.php --check` | current, 257 models | **0** |
| `scan-credentials.php` | clean (5607 files, 853/853 commits) | **0** |

## 6. Real defects found

1. **The drift gate cannot detect a hand-edit to a listed row's rendered text.** `bin/audit-fidelity.php:2138` — `$payload['digest'] = sha1(json_encode($findings))` hashes the *findings*, not the markdown. The loop at `tests/Schema/FidelityAuditIsCurrentTest.php:723` checks markdown rows **only for `UNEXPLAINED`**. Proven by control (b). Fix: extend that loop to all verdicts — measured safe today, all 36 findings have their `` | `table` | `subject` | `` row present. **Not done — outside this lane's scope.**
2. **A docblock claim was false and I corrected it rather than inheriting it.** `tests/Schema/FidelityAuditIsCurrentTest.php` claimed poisoning `$structural()` leaves `counts` "UNCHANGED… No findings move". Measured against a poisoned scratch copy: `36/0/27/0/9 → 35/0/27/0/8`, `C3 compared=0`, `C4 compared=0`. Corrected to the measured values; the non-vacuity assertions it justifies are unaffected and still load-bearing.
3. Two further stale present-tense figures (`49`/`50`, `51/0/41/0/10`) updated to re-measured values with the cause recorded.

## 7. Not closed

- **Defect 1 is unfixed** — deliberately. Fixing it adds an assertion (changing what the gate protects), which is the parent's call, not this lane's. Recommend dispatching it.
- The verbatim's stated root cause ("six tables folded away") was **not** what moved these numbers; the catalog `key` correction was. My evidence is the row set (all 14 are `tf_updates*`/`tf_channel_updates*` C7 rows, no fold-related tables). If the fold is supposed to have moved counts, that expectation is unmet — worth checking with the catalog lane.
- SQLite/MySQL gap re-measured at exactly **one** row (DELIBERATE 8 vs 9, the `tf_dialog_filters.column:id` C3 row SQLite cannot judge) — structural invariant holds, absolute numbers will move again on the next regeneration.
