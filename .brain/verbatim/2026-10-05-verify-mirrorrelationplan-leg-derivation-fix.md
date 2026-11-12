You are lane `MRP-VERIFY` at **level L1** in the Teleframe repo (`/home/me/Documents/projects/teleframe`, branch `main`). You own ONE goal end to end: verify and finish the uncommitted `MirrorRelationPlan` leg-derivation fix. Do NOT expand into another lane's files, do NOT re-decide the goal.

**FIRST ACTION, before anything else:** append a row to `docs/agent-registry.md`: agent id `MRP-VERIFY`, level L1, rung execute+verify, parent `teleframe-L0`, artifact `src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`, start + first-action timestamps.

**OPERATING RULES (non-negotiable):**
1. Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds immediately after the flags.
2. NEVER `git add -A`, NEVER `git commit`. The integrator commits. Do not stage anything.
3. NEVER touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` — HELD by the integrator.
4. NEVER regenerate `docs/schema/mirror-relation-graph.md` — GENERATED, CLEAN tree only (D-012).
5. Never read `.env`. Never print a real credential.
6. Long runs (>5 min) → GitLab CI via `glab` (host `gitlab.pubg-sell.ir`), never a blocking terminal.
7. TDD: confirm the failing test fails for the RIGHT reason before accepting a fix.
8. Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.
9. On any external error (429, dropped stream, timeout): RETRY the same call about every 10s. Never stop for a transport error.

## THE RESIDUE YOU INHERIT — MEASURED BY THE INTEGRATOR

`git status --short` shows `src/Schema/Mirror/MirrorRelationPlan.php` MODIFIED (uncommitted) and `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` UNTRACKED (new). The integrator verified BOTH pass `php -l`. **The code is syntax-valid. The reasoning behind it died with the previous session. Do not trust it — verify it.**

The crash-resume ledger in `docs/agent-registry.md` (read the "CRASH-RESUME LEDGER" block) records for your two files: *"fix WRITTEN; control proved (revert → 3 failures naming `tf_messages_reply_markup_rows_buttons` → restore → green); after-baseline regression diff NOT finished"*.

## THE DEFECT BEING FIXED

From `docs/superpowers/plans/2026-10-04-fk-family-worklist.md`, section "THE 129th RELATION — DEFERRED, AND IT IS A DEFECT IN THE PLAN":

`tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows`

is **refused deliberately** by `2026_10_04_000800`, and the refusal is CORRECT: migration `2026_09_14_299999` already ships the right constraint (`tf_reply_markup_buttons_row_fk`), and its own comment says the button's `position` "must never be joined here".

The bug is in `MirrorRelationPlan`'s leg derivation: it picks the button's index *within* the row rather than the row it hangs under, because it does not prefer a `parent_position` sibling. So the anti-rot gate keeps reporting a relation as missing that is in fact already correctly constrained — **a false positive, which is worse than silence because it teaches you to ignore the gate.**

**So the remaining work is in `MirrorRelationPlan`, not in a migration.**

## YOUR GOAL — finish the verification the dead lane did not finish

1. **Read the diff and understand it.** `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 git diff src/Schema/Mirror/MirrorRelationPlan.php`. Understand what the fix changes about leg derivation. Read `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` in full.

2. **Run the new test:** `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php 2>&1 | tail -20`. The ledger claims 4 tests / 151 assertions. **Confirm that yourself** — do not report the ledger's number.

3. **Re-prove the control.** The fix must be able to FAIL. Temporarily revert the `MirrorRelationPlan.php` change (`cp` it to `/tmp` first, then restore), re-run the new test, confirm it goes red with failures naming `tf_messages_reply_markup_rows_buttons`, then restore and confirm green. Report both outputs verbatim.

4. **FINISH WHAT THE DEAD LANE DID NOT: the after-baseline regression diff.** This is the step that was never done and it is the one that matters. Run the anti-rot gate BEFORE and AFTER:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u > /tmp/mrp-after.txt
   ```
   Then stash ONLY your `MirrorRelationPlan.php` change to get the before-set (`git stash push src/Schema/Mirror/MirrorRelationPlan.php`, re-run to `/tmp/mrp-before.txt`, then `git stash pop`). Report:
   - how many relations the gate named before vs after,
   - the FULL list of relations that DISAPPEARED because of the fix (that list is the proof the fix is correct — it should be the false positive(s) and nothing else),
   - and **critically**: any relation that APPEARED because of the fix. A relation appearing is a REGRESSION — the fix must not invent new obligations. If one appeared, your fix is wrong; report it rather than shipping it.

5. **Wider regression check** on the areas your file feeds:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema 2>&1 | tail -25
   ```
   `tests/Schema` was measured at 353 tests / 1 failure (the deliberately-red anti-rot gate). Report whether your change moves that. Background this run if it exceeds 120s.

6. If the fix is sound: say so, with the evidence. If it is NOT sound, say exactly what is wrong and what the correct derivation is. **Do not paper over a defect to make a number agree.** If the fix is incomplete, complete it — but with its own RED test first.

7. Do NOT commit. Do NOT touch any other lane's files. Do NOT edit the anti-rot gate's expectations to make it pass.

## REPORT BACK
The diff in your own words; your measured test counts (not the ledger's); the before/after control outputs; the FULL before-vs-after relation lists and the delta in both directions; the `tests/Schema` result. A clear verdict: is this fix correct and complete, and what is the exact current relation count the anti-rot gate names?

I'll start with my first action: the registry row.

Now let me read the full derivation code and run the new test in parallel.

4 tests / 151 assertions confirmed. Now the after-baseline regression diff — the step never finished.
