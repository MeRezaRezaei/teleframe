# Subagent report `ses_f322cb668ffef7LUmUs5V0xr0R`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 1 after G22 (@general subagent)
- started: 2026-09-23T10:32:51Z
- messages: 20
- tokens in/out/reasoning: 377035/35785/36

---

## Verdict — Next-Goal Extraction Pass 1/3

### NEW GOAL — **G23: Wire the spaced-review queue into an automatic runtime cycle**

The `exam_review_queues` mechanism (physics-weighted spacing `ReviewCalculatorService`) is fully built, unit-tested, and **isolated** — but no live code path produces a spaced row. The only producer is a manual command that is **not scheduled**, and the practice flow never feeds the queue at all.

#### (a) Verbatim anchor
- `docs/verbatim.md:294` → "**After a fucking long time it shows review when we click any kind of exams.**"
- `docs/verbatim.md:262` → "لطفاً تمرکز ویژه‌ای روی **سوالاتی که در نمونه سوالات تکرار شده‌اند و احتمالاً من در آن‌ها ضعف نشان خواهم داد (یا در آزمون‌های قبلی‌ام نشان داده‌ام)**" (focus on repeated questions I show weakness in).
- `docs/verbatim.md:268` → "ارائه مطالب به صورت **تدریجی**" (progressive presentation — spacing).

#### (b) Verified-reality gap (live code evidence)
- **Only producer of spaced rows = `hand:review-sweep`**, sole caller of `ReviewCalculatorService::generateQueueForUser` — `app/Console/Commands/HandReviewSweepCommand.php:48`.
- **Not scheduled.** `routes/console.php:24` schedules ONLY `hand:daily-pipeline` (03:15). `CommandSchedulingTest.php:78-82` pins `hand:daily-pipeline` appears exactly once in `schedule:list` — nothing for review-sweep.
- **Live lab path writes `next_review_at = now()` — never spaced** — `app/Actions/Exam/UpdateExamAggregates.php` `scheduleForReview`.
- **Practice flow writes ZERO queue rows** — zero `ReviewQueue` refs in `app/Book/Services/PracticeExamService.php`.
- **Tests fake the live path:** `ExamLabPageHttpTest.php:169-170,204-205` *manually invoke* `generateQueueForUser($user->id)` after the interaction — they do NOT prove the routed path produces spacing.
- Consequence: Oracle/Initiate Protocol reads `ReviewQueue` `next_review_at <= now()` first (`app/Actions/Exam/StartExamSession.php:92-97`) → a practice-only learner gets StartExamSession.php:38 "**No review items pending for this exam! Great job.**" even with wrong answers, because those answers never landed in the queue.
- History: 12_cross_product_design.md:56 flagged "physics-weighted path … has zero callers in app/"; B0.3 R11 "closed" it by adding the **manual** command — scheduling/wiring was never ruled. G13-class pattern (flag → partial fix → no effective live proof).

#### (c) Minimum success-criteria sketch
1. Spaced rows become reachable via an **automatic** cycle: either `hand:review-sweep` added to `routes/console.php` (pinned exactly-once in `CommandSchedulingTest`), or the practice answer path (and/or failed lab answers) writes `ReviewQueue` rows through `ReviewCalculatorService` spacing.
2. A test on the **routed/live** seam proves a wrong answer yields a queue row with `next_review_at > now` (no direct `generateQueueForUser` call in the test).
3. Oracle review for a practice-created weakness no longer throws "No review items pending" falsely.

### Secondary findings (listed, not THE goal)
- **Lab inter-atom non-atomicity (C5):** `SubmitInteraction` runs 5 streams with no outer transaction and no rollback-failure test; `GymStrategy.php:24-31` does `UserExamAnswer::create` outside any `DB::transaction`.
- **destroySession swallow (G19-class):** `PracticeExamController` catch logs nothing, calls no `report()` — C5 "never hide errors" violation on a learner surface.

### Pure doc-drift (report only)
- `docs/COMPLETE_GUIDE.md:127,176,179` name deleted classes (`ExamTelemetry`, `TelemetryService`, `ReviewQueueService`) in live tense; **internal self-contradiction** `:179` vs `:294`.
- `docs/research/12_cross_product_design.md:23` (P9 "LIVE") and `:207` (`SessionQueueHydrator.php:43` listed as reader).
- `docs/RESEARCH_FINDINGS.md:154` stale SessionQueueHydrator behavior.
- `SubmitInteraction.php` still forwards dead `user_exam_session_id` key (cosmetic; fillable drops it).

Nothing else: G22 deleted names have **zero runtime orphans** (only intentional test pins + historical docs/scripts); vector B found **zero live defects**; all prior adjudications re-checked and stand.

Ready to store this verdict per protocol (coverage ledger + next pass), or to run Pass 2 as an adversarial re-check of this verdict. Which do you want?
