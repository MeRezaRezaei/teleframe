# Subagent report `ses_f32c283eaffe1n8XjajQp4iAwC`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G20 queue determinism fixes (@general subagent)
- started: 2026-09-23T07:49:13Z
- messages: 34
- tokens in/out/reasoning: 234322/55910/12684

---

G20 complete. All three defects fixed in `app/Services/ReviewCalculatorService.php`:

- **#16** (`:47`): added `->orderByDesc('id')` before `limit(50)` — deterministic; the 50 most-recent wrong answers always enter the queue.
- **#17** (`:79-83`): physics is now scoped `where('exam_session_id', $ans->user_exam_session_id)->where('question_id', ...)`. Join key = `(exam_session_id, question_id)` — interaction logs carry **no `answer_id`**; `exam_session_id` is the canonical FK to the same `user_exam_sessions` table the answer's `user_exam_session_id` references. Still latest-by-id; no own-session event → immediate growth default.
- **#15** (`:184-220`): extracted `nextReviewAtFor(int)` — the single schedule formula both create and boost share. Boost now re-applies `bucket_category` + `next_review_at` when `incomingAt->gt(existing->next_review_at)` (physical truth; no canonical bucket ranking exists). Weaker/equal arrivals never shorten spacing or touch the bucket; priority boost + reason refresh preserved.

Tests added in `tests/Feature/ReviewCalculatorDeterminismTest.php` (5, 16 assertions): `test_wrong_answer_candidate_cut_is_deterministic_most_recent_by_id`, `test_physics_delay_comes_from_the_answers_own_session_not_a_foreign_hover`, `test_answer_without_own_session_physics_defaults_gracefully_to_immediate`, `test_boost_reapplies_stronger_physics_schedule_and_bucket`, `test_boost_will_never_downgrade_a_stronger_schedule`.

Final suite: **482 passed / 6 skipped / 3088 assertions** (baseline 477/6/3072). `vendor/bin/pint` clean on both touched files. Docs: 11b minors #15/#16/#17 flipped **RESOLVED** with evidence in `docs/research/11b_logic_audit.md`.

Commits: `6c2a1ca` (code+tests), `52df84d` (docs). No verbatim files touched.
