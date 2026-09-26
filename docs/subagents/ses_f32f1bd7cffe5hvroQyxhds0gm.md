# Subagent report `ses_f32f1bd7cffe5hvroQyxhds0gm`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f331aa266ffeVk8N6xnvaGz7qu`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T06:57:38Z
- messages: 74
- tokens in/out/reasoning: 528079/96697/5023

---

Verdict reached. All three minors (#15/#16/#17) are live, flagged-after-the-audit-first-verify, never ruled in the `## Ruled-fine` section or `## RESOLVED` table, and ever since the last ReviewCalculatorService change (8ed5362, 2026-09-20) they persist. I now deliver the final verdict message.

---

## NEW GOAL: G20 — Study-app physics/queue correctness — "Review mode must present the *right* material deterministically" (11b minors #15/#16/#17)

### Verbatim (exact quotes from `docs/verbatim.md`)
- "> it shows review when we click any kind of exams." (2025-12-20) — the review loop is a demanded feature.
- "> Make the wrong ones remain visible." (2025-12-20) — wrong answers must stay in the queue.
- "make a better one" / "eng better" (2026-09-16, G12-style demand) — physics-aware scheduling is the flagship.

### Reality (verified at HEAD `d634abf`, suite green 477/6/3072)
All three minors are STILL LIVE, unreconciled since the 11b first-verify (HEAD `21f6f40`, 2026-09-22):

- **#16** `app/Services/ReviewCalculatorService.php:44-47` — wrong-answer scan is `limit(50)` with **no `orderBy`** → nondeterministic; fix `orderByDesc('id')`.
- **#17** `:73-75` — physics lookup is **question-scoped** not answer-scoped; picks latest `confidence_value>0` log for the question, "in theory any past hover / old-session event". Fix: constrain to the session+window of the wrong answer.
- **#15** `:181-182` — `AddToQueue` boost path only `priority_score += weight/2` + `trigger_reason` update; a later **physics-calibrated delay/bucket is ignored**. Fix: re-apply bucket + `next_review_at` on stronger evidence.

### Effective proof
None. `11b_logic_audit.md:135-146` (verified), `## Ruled-fine` (`:186-189`) covers only bucket off-by-ones + integer-velocity truncation — NOT these; `## RESOLVED` (`:227+`) covers C1/C2/#3-#14/#20/#28/R1/R2, NOT #15/#16/#17. SmartBucketsTest and HandReviewSweepCommandTest pin basic weights (300/200/100) and bucket vocabulary, but do NOT pin determinism of the scan, answer-scoped physics, or boost re-applying schedule.

### Success criteria (all test-pinned, in the verbatim's own terms)
1. Wrong-answer scan returns a deterministic order (`orderByDesc('id')`).
2. Physics lookup constrained to the wrong answer's session + time window.
3. Boost path re-applies the stronger bucket + `next_review_at` when later physics arrives.
4. Each pinned via `php artisan test` (new tests in SmartBucketsTest or new ReviewCalculator file); suite stays ≥ 477/6/3072; pint clean.
5. Docs: mark 11b minors #15/#16/#17 RESOLVED in `docs/verbatim-coverage.md` + `docs/verbatim-goals.md` G20 entry; verify no regression in arena/oracle/gym review modes.

### Counter-evidence considered and rejected
- **#21/#22/#23/#24 (fact service, billing, job)** — all verified FIXED in code since audit; not goals.
- **#25 (transaction across Gemini)** — live, but `Tests: yes (PageStructuringTest)` and CLI-only massage path; no new locus beyond audit.
- **#26/#27 (tmp cleanup / geminiCommand debug)** — hygiene/cleanup; flagged as ops-hygiene class already ruled NOT-goal (11c minors 2/3/6-7 precedence).
- **#20 course-decode branch** — `GenerateCourseAiReport.php` now decodes natural-order (verified comment "course sessions (map = []) decode too"); code-fixed, only missing a course-map test → zero-tests-alone, benign, code correct → NOT a goal.

Delivering verdict NEW GOAL. No files written (research-only pass 1).
