# Subagent report `ses_f306f5b06ffeNAANM5DcDyl5BI`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G26 lab feed scorable guard (@general subagent)
- started: 2026-09-23T18:39:18Z
- messages: 20
- tokens in/out/reasoning: 147505/7826/0

---

G26 complete. Working tree clean.

**Guard placement — Option 2 (`scheduleForReview` only):** the aggregate stream's per-(user,question) stats are still real evidence of exposure (seen/incorrect/cognitive_debt feed pain-load and report), so the goal is the review queue alone. Only the queue write is gated.

**Exact predicate:** `if (! $question->correct_option) { return; }` — verbatim copy of `PracticeExamService::storeAnswer:130`. Comment cites both mirrors (sweep's `whereExists` on a correct `exam_options` row, `sort_order<6`; practice feed's early-return).

**Tests** (`tests/Feature/LabNonScorableQueueGuardTest.php`, driven over the real HTTP seam `lab.interact` SELECT → SubmitInteraction → GymStrategy, matching `ExamLabStrategiesTest` conventions):
- `test_lab_non_scorable_wrong_answer_never_queues_but_answer_stats_events_and_physics_still_land`
- `test_scorable_control_wrong_lab_answer_still_creates_the_ten_point_queue_row`
- `test_repeat_wrong_lab_submissions_on_non_scorable_never_inflate_the_queue`

**Non-queue flows asserted unchanged:** `user_exam_answers` row (+chosen letter), `exam_question_user_stats` (2/2/20 on repeat), `exam_interaction_logs` physics (TAP/incorrect), `exam_events`, telemetry `INTERACTION_VECTOR`. All 3 fail against pre-fix code (3 failed/14 assertions).

**Verification:** full suite `516 passed / 6 skipped / 3493 assertions` (baseline 513/6/3462; +3/+31). Pint: PASS, 2 files.

**Commits:** `d3c58b5` (guard fix), `5067651` (tests), `e3dd11c` (docs R11 + COMPLETE_GUIDE §8, fish-script drift annotated stale no-op).
