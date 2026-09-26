# Subagent report `ses_f3baaf8e3ffeUMA8X77sxsUZTb`

- agent: `explore`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d351893ffe2007VxoePBbGV5`
- title: Extract next verbatim goal (@explore subagent)
- started: 2026-09-21T14:18:21Z
- messages: 12
- tokens in/out/reasoning: 91346/20670/0

---

I have enough to report. Here are the verified findings.

## 1. Candidate remaining goals

**Candidate A — Complete the review-recovery loop (the "halfway" mechanics in the review/psychology surface) — PARTIAL (chosen).**

- Verbatim anchor (2026-09-15 THE MISSION): *"I want the full picture to be extracted and stored as some complete guide so later on you can do some huge research and analysis to make the full picture work again and with proper engineering not the halfway my ADHD brain does things"* — plus the surface name in (2026-09-16 CORRECTION): *"it has a thing that evaluates the user psychology characteristics from its chats"* and (2025-12-16..20): *"After a fucking long time it shows review when we click any kind of exams."*
- Code check — three genuine "halfway" seams, all verified in code:
  1. **`is_recovered` is a write-orphan.** Column exists in schema (`database/migrations/2025_12_18_113848_create_hand_of_the_king_schema.php:861`, upgrade `...130356:227`) but has **zero writers in app/**: `app/Models/Exam/UserExamAnswer.php:13-22` `$fillable` omits it, and `grep is_recovered app/` returns nothing. The recovery mechanic (RESEARCH_FINDINGS Part 2 §RECOVERY, item G6) was never implemented.
  2. **No correct-answer decay on the review queue.** `ReviewQueue`/`ExamReviewQueue` weights are only ever increased: `app/Actions/Exam/UpdateExamAggregates.php:77` (`->priority_score = ... + 10`) and `app/Services/ReviewCalculatorService.php:181` (`increment ... $weight / 2`). Nothing ever lowers `priority_score`, re-times `next_review_at` on recovery, or removes a mastered question — the queue inflates forever and never converges.
  3. **Arena/Imprinter answers never reach the aggregator.** `app/Support/Exam/Modes/ArenaStrategy.php:82` always returns `feedbackState => 'neutral'`, and `app/Actions/Exam/SubmitInteraction.php:57` gates aggregates to `['success','correct','incorrect','fatal']` — so the flagship physics/motion modes write the interaction stream but contribute **zero** to `cognitive_debt`/stats/aggregates. The physics is consumed by the sorter (`ReviewCalculatorService.php:72-78`) but the learning-state picture is blind to lab-mode outcomes. (The 342-test suite passes because no test asserts these paths — verified surface tests exist for queue *generation*, not *recovery*.)

**Candidate B — Research-Findings residual calibration gaps (SHOW interaction never emitted; PreExamGuide has a model+relation but zero routes/flow; ORACLE force-vs-honest smoothing) — PARTIAL.** These are documented in `docs/RESEARCH_FINDINGS.md` (Part 2 gaps and `:218-247`), verified: `PreExamGuide` exists only as a model (`app/Models/Content/PreExamGuide.php`) with a relation (`app/Models/Content/Book.php:58`) and no route/flow. Weaker verilngual grounding — the verbatim names the review surface, not these specific events — so lower priority.

**Candidate C — Chat-backup knowledge import (oo/OOMOL OAuth) — PARTIAL but OUT OF SCOPE.** Grounded in the verbatim's OTHER-PROJECTS chunk (`2026-09-20`): *"you should be able to reach the three resources ... using the oomol"* — flagged in the ledger as "NOT HAND_OF_THE_KING scope; kept for identity", on hold. Excluded from app-code goals.

**Excluded as identity/behavior doctrine (not app code):** the 2025-04-26 doctrine lines (*"Detect writing degradation as overload"*, *"Correct → Explain → Reflect"*, *"Never overload with 5+ suggestions"*, *"Reza prefers line-by-line..."* etc.) and the boot/commands/initialization-guide blocks — they govern how the assistant behaves toward Reza, not repository code. Already satisfied by AGENTS.md / manual/ and out of app-code scope.

**Process goal G8** (three consecutive empty extractions + `docs/verbatim-report.md`) is registered in the goals index; its specific structure ("three sub agents", "report should have a files...") does **not** appear in `docs/verbatim.md`/raw corpus (verified — only in the index's own note). Anchor available: (2026-09-20) *"Hey when one goal is done you should not stop it the verbatim contains the next goal you should only change the goal and continue."* That is a work-continuation rule, not an app feature.

G1–G7 evidence spot-checked and NOT false (routes exist + tests exist; 4 engines wired; single merged `main`; systemd unit present; `AGENTS.md` at repo root).

## 2. Single chosen next goal

**Objective (verbatim's own terms):** per the MISSION — complete the review science so it *"work[s] again and with proper engineering not the halfway"*: a learner who recovers a queued question is actually recorded as recovered and the queue converges, and the lab/motion modes feed the same psychology picture as every other mode — on the real review surface *"when we click any kind of exams"*.

**Success criteria (verbatim's own terms + verified reality):**
- `is_recovered` is no longer a write-orphan: a subsequently-correct answer to a queued question is persisted with `is_recovered = true` (schema column `:861` finally has a writer).
- Review queue converges, not inflates: a correct recovery decays the question's `priority_score` (or retires/re-times `next_review_at`), so "review" actually clears recovered questions — new test proves it, not just generation.
- Arena/Imprinter answers reach the same aggregates (`cognitive_debt`/stats) as assessment answers, so psychology-from-the-physics-modes is real. Proven over the live HTTP lab/review seam, cross-user isolated, persistent.
- Full suite stays green (today 342/1709/4, sqlite `:memory:`).

**Concrete first step:** modify `app/Models/Exam/UserExamAnswer.php` (add `'is_recovered'` to `$fillable`, boolean cast) and `app/Services/ReviewCalculatorService.php` (add a recovery pass: correct answer on a queued question → write `is_recovered`, decay queue weight / re-time `next_review_at`); adjust the aggregate gate in `app/Actions/Exam/SubmitInteraction.php:57` so lab-mode correct/incorrect outcomes reach `UpdateExamAggregates`. The proving test: new `tests/Feature/RecoveryLoopTest.php` — (1) wrong answer → queue row exists; (2) later correct answer on the same question → `is_recovered = 1` row + priority decayed / review converged; (3) Arena SWIPE_RIGHT correct/no outcome now changes aggregates over the real lab seam; (4) cross-user isolation. Run `php artisan test` (must stay at 342+, green) and lint with `vendor/bin/pint`.
