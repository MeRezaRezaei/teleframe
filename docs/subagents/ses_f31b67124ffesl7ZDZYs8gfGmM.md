# Subagent report `ses_f31b67124ffesl7ZDZYs8gfGmM`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 after G23 (@general subagent)
- started: 2026-09-23T12:42:02Z
- messages: 32
- tokens in/out/reasoning: 409472/35703/30

---

## NEXT-GOAL EXTRACTION — PASS 1 (fresh series) — VERDICT

**VERDICT: NEW GOAL — "hourly review-sweep defeats the recovery convergence loop (stale wrong answers are re-boosted +50/hr and recovered rows are re-labeled 'wrong_answer')"**

### Verbatim anchor (fixed point)
- `docs/verbatim.md:294` — *"After a fucking long time it shows review when we click any kind of exams."* (the review experience must actually reflect mastery)
- `docs/verbatim.md:262` — *"...تمرکز ویژه‌ای روی سوالاتی که ... من در آن‌ها ضعف نشان خواهم داد (یا در آزمونهای قبلی‌ام نشان داده‌ام)..."* (review focuses true weakness, not stale noise)
- `docs/verbatim.md:388-390` (C26) — *"this app is big and needs continuous double check and making sure all logics and codes are sound"*
- `docs/verbatim.md:306` — *"We have Oracle fixed and working."* (G9 recovery convergence)

### The genuine finding (Vector C — newly-touched surface interaction)
G23 wired the hourly `hand:review-sweep` (`routes/console.php:41`) as a "backstop" — but its **wrong-answer scan has none of the guards the write-time feed paths enforce**, so it re-scores stale evidence every hour and un-does the completed G9 recovery guarantee.

**Verified-reality gap (layered):**
1. **The scan** — `app/Services/ReviewCalculatorService.php:46-50`: `whereIn(user_exam_session_id, $sessionIds)->where('is_correct', 0)->orderByDesc('id')->limit(50)` — **no `is_recovered` exclusion**, **no scorable guard** (practice's write feed explicitly early-returns non-scorable questions, `PracticeExamService:94/:133`), **no already-queued/not-yet-due exclusion**.
2. **The boost** — `addToQueue` existing-row path (`ReviewCalculatorService.php:245-246`): EVERY sweep run does `increment('priority_score', $weight/2)` and **unconditionally** `update(['trigger_reason' => $reason])` — the G20 #15 history-preservation guard now protects only `next_review_at`/`bucket_category` (lines 260-263), not the label/priority.
3. **The recovery it defeats** — `UpdateExamAggregates::recoverFromReviewQueue` (`:116-142`): correct answer stamps the NEW row `is_recovered` (`:135`), decays the queue row by −10, sets `next_review_at = +7d`, `trigger_reason = 'recovered'`, retires at ≤0 (`:141-143`). **The OLD `is_correct=0` wrong-answer row is never stamped, so the hourly sweep finds it again.**
4. **Consequence:** priority climbs +50/hour faster than recovery can decay it → the queue row can never retire → G9 convergence is structurally defeated; and `trigger_reason` is flipped back to `'wrong_answer'` the hour after a recovery. For a learner that just practiced, every wrong answer gets feed(+100) then +50/hr from the same stale evidence. In the recent-50 window that row sits indefinitely.
5. **Zero effective proof:** `RecoveryLoopTest` (`:98-139`, decay 20→10→retire@0) drives recovery in isolation, never runs a sweep; `HandReviewSweepCommandTest` pins the sweep in isolation, never recovers in between; `SpacedReviewRuntimeCycleTest:117` explicitly avoids the sweep. The two command-owned behaviors were each tested sterile-in-isolation, never together — the suite stays green (504/6/3165) while the interaction is broken. Living example of the C5/C26 class.

### Minimum success criteria (in the verbatim's own terms)
1. The hourly sweep's wrong-answer scan excludes evidence already handled: rows whose queue entry is alive with a future `next_review_at` (feed- or recovery-owned) are never re-scored, so `priority_score` no longer inflates hourly for unchanged evidence.
2. After practice-wrong → Oracle-correct (recovery: −10, +7d, `'recovered'`), subsequent `hand:review-sweep` passes leave the row untouched: priority unchanged, `trigger_reason` STAYS `'recovered'`, `next_review_at` stays +7d.
3. The G9 convergence property from `RecoveryLoopTest` holds with sweeps interleaved — enough recoveries RETIRE the row (priority ≤ 0 → deleted) despite hourly passes.
4. Non-scorable questions (`correct_option IS NULL`) are excluded from the sweep scan, mirroring the practice write feed, so they can never become unrecoverable queue rows.
5. Fresh evidence is still fed: a genuinely novel wrong answer immediately after a correct one still boosts — no weakening of `RecoveryLoopTest`/`HandReviewSweepCommandTest`/`ExamLabStrategiesTest`.
6. Proven backend-first with new `tests/Feature/` covering practice-HTTP + `lab.interact` + `artisan hand:review-sweep` + `hand:daily-pipeline` interleavings; suite ≥504 passed / 6 skipped / 3165 assertions at the end; `vendor/bin/pint` PASS; logical commits; no credentials; COMPLETE_GUIDE §8 R11 + `12_cross_product_design.md` R11 rows annotated with the sweep-vs-recovery rule.

### Secondary findings (not goals — hygiene/backlog)
- **C5 transactional integrity on the lab path:** `LabController::interact` (`routes/web.php:48` → `:108` `SubmitInteraction::execute`) and `GymStrategy` (:24-31 etc.) write answer/stats/queue/events with **no outer `DB::transaction`** — flagged in the G23 pass, never ruled, zero rollback-failure test (11b-8 fixed only the practice path). G13-class, secondary.
- `PracticeExamController::destroySession` catch swallows without `report()` — G19-class residue (controller-wide: no `report(` call).

### Pure DOC-DRIFT to fold (not a goal)
- `docs/COMPLETE_GUIDE.md:134/:183/:186` — names G22-deleted `ExamTelemetry`, `TelemetryService`, `ReviewQueueService` as live.
- `docs/RESEARCH_FINDINGS.md:154` — `SessionQueueHydrator.php:44` (deleted class).
- `docs/research/12_cross_product_design.md:23` (P9 still "LIVE (letter-decode broken)" — pinned/live since wave-21) and `:207` (`SessionQueueHydrator:43`).
- `docs/PROJECT_MASTER_GUIDE.md` §5.2 Smart Buckets ❌ (taxonomy implemented since wave-24) and §2.1 "skip records nothing" (stale post-G18).
- `docs/SESSION_CONTINUITY.md` §16-17 snapshot lines — historical log, superseded (leave as history).

### Re-checked and confirmed NOT goals
Console-command family (GenerateChapterSummaryCommand, GenerateSectionTopicsCommand, ClearSectionTextCommand, ExtractBookPagesManual, MeiliReindexContentCommand, BatchExtractExamQuestions) — all guarded handles, no always-fatal calls; C10 yield estimation implemented (`BookAIService:717`, `DarsnameGenerationService`, `LessonPacingService`); PMG §3.x-§6.x are design-spec heritage, never verbatim-named; C25 other-projects stays OAuth-gated on-hold.

**Done with this pass. Objective for next pass (2 of 3): adversarial re-check of this finding under the pass-2 lens (assume it's wrong; try to prove the sweep already has a defense or that recovery marks the old row), to make sure it survives before it is proposed as a goal.**
