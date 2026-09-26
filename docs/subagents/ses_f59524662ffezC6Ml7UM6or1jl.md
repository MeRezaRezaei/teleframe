# Subagent report `ses_f59524662ffezC6Ml7UM6or1jl`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Verdict+fix ExamEngine score debt drift (HOTK) (@general subagent)
- started: 2026-09-15T20:06:38Z
- messages: 85
- tokens in/out/reasoning: 87041/52141/0

---

Done. Report:

**1. BASELINE VERDICT: PRE-EXISTING.** Ran `ExamEngineTest` at `b002b5d` (HEAD~4, pre-seam-commits) in a detached worktree at `/tmp/hotk-baseline` (now removed). Baseline: **2 failed / 1 passed** (12 assertions) — identical failures (`cognitive_debt` 0 vs 1, 12 vs 17). Not a regression from `3ccb813`/`663e4e7`.

**2. ROOT CAUSE:** Tests assert the canonical pre-`159f015` formula. Commit `159f015` changed `UpdateExamAggregates` to `max(0, debt·0.9 + debt/2)` on correct (yields 1 instead of 0) and `debt += 15 + debt` on fail (yields 17, +5 overcount, instead of `10 + waffle·2` = 12). The gym/retry path (`LabController::interact → SubmitInteraction → UpdateExamAggregates`) inherited the wrong formula.

**3. FILE CHANGED:** `app/Actions/Exam/UpdateExamAggregates.php:44,51` (the debt-outcome write seam I own; note: not LabController — the debt write lives one layer down in the action invoked by `LabController::interact` at `LabController.php:108`; the LabController score seam from `3ccb813` left untouched).

**4. ASSERTIONS NOW PASSING:**
- `ExamEngineTest.php:93` — `correct_count:1, cognitive_debt:0` (correct answer → debt 0)
- `ExamEngineTest.php:177` — `cognitive_debt:12` (fail 10 + waffle 1×2)

**5. Total failures after:** full suite = **8 failed / 4 skipped / 23 passed**. The 8 are the unrelated pre-existing Laravel auth-scaffold tests (verified identical with my change stashed — not mine). Original 29 had already dropped to ~10 via other agents' commits (UserFactory fix `c84e8a5`, migration gate); my seam removed the last 2 in scope. `php artisan about` boots.

**6. COMMIT:** `ce29f86` — `fix: mirror practice cognitive-debt semantics...` (1 file, +6/−6).

Note: to run tests I had to restore env artifacts (`config:cache`, migrate sqlite, `npm run build` for the missing Vite manifest) — all gitignored, no committed changes beyond the one seam file.
