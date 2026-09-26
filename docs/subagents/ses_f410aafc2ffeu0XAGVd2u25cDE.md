# Subagent report `ses_f410aafc2ffeu0XAGVd2u25cDE`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f4204ac5fffeh0R6ATVPy6LxPx`
- title: Research: review-sorter calibration (@general subagent)
- started: 2026-09-20T13:15:43Z
- messages: 22
- tokens in/out/reasoning: 86400/17375/0

---

`/home/me/Documents/projects/HAND_OF_THE_KING/docs/RESEARCH_FINDINGS.md` — 2,108 words, 257 lines. Written; app code untouched (the LSP errors shown are pre-existing in unrelated test/command files).

Three strongest findings:
- **The physics stream is write-only.** `ReviewCalculatorService` reads only `action_type` and `semantic_label` (`ReviewCalculatorService.php:24,33`); `duration_ms`, `confidence_value`, `velocity`, `waffle_count`, `relative_timestamp_ms` are written (`SubmitInteraction.php:122-145`) but consumed by zero ranking logic — and the mermaid's #4 "Hesitation (گزینه حذف)" signal has no producer at all.
- **The physics data is partly fabricated today.** The Lab handoff (`LabController.php:108`) means `duration_ms` actually stores page-load *seconds* (`Session.vue:31,83`), `confidence_value` is always 0 (frontend never sends `confidence` on that path), and `waffle_count` is always 0 due to a `waffle` vs `waffle_count` key mismatch (`app.js:103` vs `SubmitInteraction.php:141`).
- **Two writers score one queue on two scales — and nothing ever decays it.** `ReviewCalculatorService` uses 100/200/300 (`:23-51`) while `UpdateExamAggregates` adds flat +10 (`:75`), both into `exam_review_queues` with different `bucket_category`; `is_recovered` exists in schema (`2025_12_18_113848:861`) but isn't even in the model's `$fillable` (`UserExamAnswer.php:13-28`) — the queue can only ever grow.
