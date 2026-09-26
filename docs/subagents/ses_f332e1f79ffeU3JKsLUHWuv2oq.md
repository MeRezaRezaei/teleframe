# Subagent report `ses_f332e1f79ffeU3JKsLUHWuv2oq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G18 close question injection (@general subagent)
- started: 2026-09-23T05:51:41Z
- messages: 40
- tokens in/out/reasoning: 426412/23583/117

---

**G18 complete.**

**Guard placement:** `PracticeExamController::storeAnswer` now runs the membership check at `app/Book/Http/Controllers/PracticeExamController.php:124-131`, immediately after `ExamQuestion::findOrFail` and before any branch logic. It is byte-for-byte the `showQuestion:78-87` pattern: same fetch of `practice_session_question_ids_<session->id>`, same non-strict `array_search(...) === false || empty(...)` test (identical type-coercion contract — one behavior across both surfaces), same `completeSessionIfEmpty` fallback and truthful redirect to `practice.session.results` with `info`.

**Now blocked before any persistence:** the skipped-ids ledger write, the `user_exam_answers` row, `exam_question_user_stats` mutation, skip persistence, and the next-index math/completion — one guard covers both `submit_answer` and `skip_question`.

**Tests added** (ExamPracticeFlowHttpTest, full file conventions):
- `test_out_of_set_submit_answer_is_rejected_without_persistence`
- `test_out_of_set_skip_question_is_rejected_without_persistence`
- `test_in_set_answer_still_persists_and_advances_normally`
- `test_show_question_rejects_out_of_set_question_id`

**Final suite:** 472 passed, 6 skipped, 3048 assertions (baseline 468/6/3016; +4 tests / +32 asserts) — green, nothing weakened.

**Pint:** `PASS` on both touched files.

**Commits:**
- `b0eb6dc` — controller guard + 4 tests
- `ea1bf61` — docs: `11c_http_audit.md` minor #1 + `12_cross_product_design.md` R9 advisory flipped RESOLVED with evidence

COMPLETE_GUIDE untouched (no surface/signature change). Verbatim files untouched.
