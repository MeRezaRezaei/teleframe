# Subagent report `ses_f3119f2fbffeogKOEmXMxnLdr5`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 after G25 (@general subagent)
- started: 2026-09-23T15:32:58Z
- messages: 20
- tokens in/out/reasoning: 393662/27900/9017

---

Verdict for extraction pass 1 of 3 (after G25, HEAD `fdbca7a`, suite 513/6/3462, pint PASS):

## NEW GOAL: G26 — "non-scorable never queues" is guarded on the sweep AND the practice write feed, but not on the LAB write feed (`UpdateExamAggregates::scheduleForReview`) — a wrong lab answer on a non-scorable question creates an UNRECOVERABLE, forever-inflating queue row

**Verbatim anchor** (`docs/verbatim.md:262`, :294): *"...تمرکز ویژه‌ای روی سوالاتی که... من در آن‌ها ضعف نشان خواهم داد... داشته باشید. جزئیاتی که پرتکرار و مهم نیستند را کنار بگذارید."* — review must reflect TRUE weakness, drop stale noise; `:294` *"After a fucking long time it shows review when we click any kind of exams."* — mastery must converge the queue.

**Reality (all file:line verified):**

1. Two of the three writers guard non-scorable:
   - Sweep scans: scorable-only `whereExists` on `exam_options` (`ReviewCalculatorService`, passes A/B/C) — pinned by `ReviewSweepRecoveryConvergenceTest::test_sweep_never_queues_a_non_scorable_question:213` and `ReviewConvergenceRealCadenceTest::test_shock_on_non_scorable_never_queues...:338`.
   - Practice write feed: early-return on `! $question->correct_option` (`PracticeExamService::storeAnswer`).
2. The LAB write feed has NO guard: `SubmitInteraction::execute` aggregate gate (`SubmitInteraction.php:58-72`) fires for `['success','correct','incorrect','error','fatal']` with no scorable check → `UpdateExamAggregates::execute` → on `!isCorrect` calls `scheduleForReview(:60→:67-103)`, which unconditionally upserts a row (`+10`, `'incorrect_answer'`, re-physics due) with **zero `correct_option`/scorable gate**.
3. Reachable with real data: `StartExamSession` attaches ALL exam questions, no scorable filter (`StartExamSession.php:29,:74,:114`); wave-16-compatible non-scorable questions (options present, none `is_correct`) exist by design. `GymStrategy` SELECT → `is_correct=false` `feedbackState='incorrect'` → gate fires → **+10 row created** (same for Arena SELECT and Oracle SELECT/'error').
4. **Unrecoverable by construction**: `recoverFromReviewQueue` needs a correct+non-lucky answer (`UpdateExamAggregates:132-180`), but a non-scorable question has no correct option — the learner can never recover the row, so it never decays, never retires (no `mastered_at` tombstone), is served by Oracle Priority-1 forever, and every repeat lab wrong answer re-inflates `+10`. Same G13-class structure as G24/G25: the guard exists on the *scan* and one *write feed*, but the third writer's identical defect was never the surface of any test (existing non-scorable tests inject `is_correct=0` rows and run sweeps; none ever drives a lab SELECT/SubmitInteraction on a non-scorable).

**Minimal success criteria (verbatim's own terms):** (1) a non-scorable question can never enter `exam_review_queues` from the lab write feed — `scheduleForReview` (or SubmitInteraction's gate) mirrors `PracticeExamService::storeAnswer`'s scorable early-return; (2) new test driving a REAL lab submission (lab.interact / SubmitInteraction, SELECT on a non-scorable) asserts zero queue row, while a scorable control in the same session still queues `+10` on a wrong answer; (3) existing sweep-side non-scorable tests + all G25 lifecycle tests stay green; suite ≥ 513/6/3462 at HEAD fdbca7a; pint clean; logical commits.

**Secondaries (not the goal):** C5 lab-path transactional integrity (no outer DB::transaction, no rollback test); `PracticeExamController::destroySession` catch swallows without `report()`.

**Doc-drift (not a goal):** legacy root scripts `refactor-models.fish:44-45` and `remaining-model-fixes.fish:102` still reference G22-deleted `ExamTelemetry` paths.

Pass 1 = NEW GOAL (G26). Cycle continues — main agent dispatches G26 to an implementer subagent; extraction passes 2 and 3 of this stop protocol re-run fresh after it's done.
