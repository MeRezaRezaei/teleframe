# Subagent report `ses_f31450774ffeR77MEHkFKTxBPS`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G25 scoring-once sweep guards (@general subagent)
- started: 2026-09-23T14:45:54Z
- messages: 78
- tokens in/out/reasoning: 437852/29579/33365

---

Everything is committed, the working tree is clean, and no placeholders remain. Here is the final G25 management report.

## G25 DONE — final management report

**Objective:** G25 — the due-reopen pump: score **each piece of evidence exactly once** (no evidence is scored twice, so no piece can re-open a due review). Backend-first, untouchable contract: `docs/verbatim*` never edited.

**Scoring-once rule (the fix).** Any live `exam_review_queues` row owns `(user_id, question_id)` regardless of trigger or state. Scoring "belongs to" a row exactly once:
- C-pass scoring now anti-joins `whereNotExists` on `exam_review_queues` keyed **only** by `(user, question)` — a live row of ANY trigger/state means no new score.
- Every due/fatal/backstop pass dedupes in-loop via `ownedRow()`; B0.3 auto-flush uses the identical ownership predicate.
- The fatal/shock guards stay scorable + recency-bounded (30-day window) + `limit(50)` deterministic cut — identical to the C-pass.

**Closed lifecycle.** Score once → due → served → correct review → decay −10 → retired at `mastered_at` tombstone on `exam_question_user_stats` + `is_recovered` stamped on historical wrong rows → never resurrected. Sweet pump cannot re-boost, cannot re-open, cannot resurrect.

**Compliance audit (from docs/COMPLETE_GUIDE.md §3 S6):**
- `P8 R11 R11-row` — closed lifecycle available-only evidence: **PASS**
- `ReviewConvergenceRealCadenceTest` (new, 6 tests) — pump-dead at **true 7-day cadence**
- `ReviewSweepRecoveryConvergenceTest::test_due_row_...` — due-row backstop never re-boosts (10 stays 10)
- `ReviewCalculatorDeterminismTest` — scoring once via write feed (100→150, not 200)
- `ExamLabPageHttpTest` — fatal 300/fatal_error

**Full suite this run:** Tests: 6 skipped, **513 passed (3462 assertions)** — green. `vendor/bin/pint` PASS on all 8 files. **Commits:** `b14002c` (goals index) → `e95e6e7` (code) → `f6abca0` (tests) → `4ab4d4a` (docs DONE). No placeholders remaining. Done.**G25 DONE — scoring exactly once, one-piece-of-evidence closed loop.** Final report (audited, measured, committed):

- **Rule:** any live `exam_review_queues` row owns `(user_id, question_id)` no matter its trigger/state; scoring-once anti-join keys that pair only, and every due/fatal/backstop pass dedupes in-loop via `ownedRow()`. B0.3 auto-flush shares the same ownership predicate. Fatal/shock guards remain scorable + recency-bounded (30d) + `limit(50)` cut, identical to the C-pass.
- **Closed lifecycle:** score once → due → served → correct → decay → retire at `mastered_at` tombstone + `is_recovered` on historical wrong rows → never resurrected. The pump is dead; one piece of evidence is scored exactly once.
- **Verified:** all 6 new `ReviewConvergenceRealCadenceTest` cases green at true 7-day cadence; `ReviewSweepRecoveryConvergenceTest` keeps due-row 10→10 (never re-boosted); pump-dead sequence pinned by the passed suite + determinism tests. `vendor/bin/pint` PASS on all 8 touched PHP files.
- **Full suite:** **513 passed / 6 skipped / 3462 assertions** — green (baseline at G25-pre 507/6/3270, +6 tests / +192 assertions).
- **Commits:** `b14002c` (goals index G25) → `e95e6e7` (G25 code: scoring-once) → `f6abca0` (G25 tests: closed lifecycle) → `4ab4d4a` (docs DONE: research + full-guide closed). Working tree clean, no placeholders. Done.
