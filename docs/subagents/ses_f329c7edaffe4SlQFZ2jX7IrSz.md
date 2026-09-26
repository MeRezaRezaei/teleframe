# Subagent report `ses_f329c7edaffe4SlQFZ2jX7IrSz`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Extraction pass 2 after G20 (@general subagent)
- started: 2026-09-23T08:30:45Z
- messages: 16
- tokens in/out/reasoning: 155921/14526/3392

---

**NO NEW GOAL**

All three pass-1 survivors were adversarially re-checked in live code; all hold up. Evidence:

**1. PMG §2.3 "review-scope filter"** — the feed filter is NOT wrong and the mixed-scope semantics the user's review demand rests on are implemented and pinned:
- `PracticeExamService::filterWrongForExam` (retry_incorrect) selects `is_correct=0` answers from the user's sessions **intersected with this exam's questions** (PracticeExamService.php:84-93) — correct exam-scope, no cross-session/exam leakage; `filterSkippedForExam` uses `whereNull('chosen_option')` (skip rows only, since non-scorable never persists in this flow); `filterWrongAllTimeForExam` uses `incorrect_count>0` stats.
- "Wrong ones remain visible": results→"Review incorrect"→`reviewSessionQuestions` (session-scoped `is_correct=false`) renders question + correct answer + your answer (session_questions.blade.php, controller:214-236). Mixed correct/incorrect/skipped behavior pinned by `ExamPracticeFlowHttpTest::test_review_session_types_filter_to_only_wrong_and_skipped_questions` (:95-132) and `test_wrong_answer_feeds_incorrect_review_and_stats` (:192-227). "it shows review when we click any kind of exams" covered (all four session types start + results review links).
- The §2.3 "mastery update" / §7 rows 4-5 are the exact thing pass 1 called out: **code-FIXED, doc-unstamped**. `SubmitInteraction.php:58` aggregator gate now includes `'error'` (Oracle review-mode wrongs DO update stats/queue), and Gym/Oracle SURRENDER return `'neutral'` (GymStrategy.php:52-67, OracleStrategy.php:19-38) — never counted correct. The PMG rows are stale documentation, not a live defect.

**2. M2 search-XSS test-assertion gap** — fix real, no other sink:
- `resources/views/search/index.blade.php:43-62` is 100% `textContent`/`createElement`, zero `innerHTML`; `SearchController` returns JSON only; no blade echoes the user query (`grep` over views: empty); no Livewire search surface exists; no `v-html`/`@html`/`{!! !!}` in the search path. The only other markdown-render sink (chat) uses markdownit `html:false` (:136-141). Remaining gap is exactly one missing XSS-payload assertion — test hygiene, as pass 1 ruled.

**3. 11f doc-actions 1-10 / 11e known-gaps** — every one is documentation/test hygiene, none a user-hit behavior gap, and several are verifiably already closed in code (`AdminBookCrudHttpTest` now asserts real views render, Test:298-365; `test_invalid_session_type_is_rejected` rejected at controller:38-40 with an existing redirect+flash path). 11e minors are explicitly "would NOT catch" items, infra-leak, duplication, convention, vacuous scaffolds.

The one real finding is doc drift (PMG §2.3/§5 and §7 rows 4/5 list as ❌ behaviors that are now implemented and tested) — that is the same doc-hygiene class the cycle has repeatedly ruled not-a-goal and belongs to the fixed G-series doc passes, not a new goal.
