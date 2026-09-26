# Subagent report `ses_f302cd00dffeKX1Y2zV6WTCVpc`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G29 unify mundane-wrong contract (@general subagent)
- started: 2026-09-23T19:51:59Z
- messages: 75
- tokens in/out/reasoning: 267632/59433/0

---

G29 **DONE** — mundane-wrong contract unified across all three writers.

**Mechanism:** `UpdateExamAggregates::scheduleForReview`'s mundane branch now **delegates to `ReviewCalculatorService::scheduleWrongAnswer`** (`app/Actions/Exam/UpdateExamAggregates.php:204`) — the canonical `queueOneWrongAnswer`→`addToQueue` practice/sweep primitive. New consts `MUNDANE_REASON='wrong_answer'`/`MUNDANE_WEIGHT=100` sit next to `SEVERITY_REASONS` and are referenced by `queueOneWrongAnswer`. Result: every writer writes the same 100 `'wrong_answer'`, +50 boost (100→150), own-session physics, `deriveBucket`, G28 severity guard. The old inline +10 `'incorrect_answer'` upsert is dead.

**Grep proof (no live writer):** `app/` has 6 `incorrect_answer` refs, all comments; `tests/` 19 refs, all comments. Zero code paths can write it. (Restrictive-severity branch at `SubmitInteraction.php:78` comment fixed too.)

**The mandate from reality (vs brief):** the brief claimed `ReviewConvergenceRealCadenceTest`/`ReviewSweepRecoveryConvergenceTest` "inject rows directly" — false; both drive the real `lab.interact` seam. **16 pins** actually asserted the divergence, not 2 (my `'incorrect_answer'` grep missed `HandReviewSweepCommandTest:218` because it only pin-numeral 10 — caught by the targeted run). All moved with G29 notes. The arena loop needed a fresh session per recovery (arena advances per answer). New test: `tests/Feature/MundaneContractUnificationTest.php` (5 tests, both real seams).

**Invariants re-verified:** non-scorable early-return → zero rows; severity SETS 300/200 over accumulated mundane; repeat/lower never inflates; scoring-once; practice-only control unchanged pre-fix.

**Final:** `pint` PASS on the 11 touched files; `php artisan test` → **534 passed / 6 skipped / 3672 assertions** (baseline 529/6/3601). Commits: `5afbf56` (code), `fec3075` (tests), `6e0dd88` (docs). Docs: GUIDE §8 new G29 RESOLVED entry + G27/G28/LabNonScorable text; research/12 R11 cell + isolation note.
