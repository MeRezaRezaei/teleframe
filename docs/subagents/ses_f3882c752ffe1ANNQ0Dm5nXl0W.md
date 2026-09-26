# Subagent report `ses_f3882c752ffe1ANNQ0Dm5nXl0W`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: Audit business logic (@general subagent)
- started: 2026-09-22T05:01:07Z
- messages: 36
- tokens in/out/reasoning: 52041/22404/0

---

Audit complete. Report written to `docs/research/11b_logic_audit.md`.

**Counts:** 2 critical / 12 major / 14 minor / 8 nits / 9 ruled-fine / 4 seam verdicts.

**Critical:** `book:review-all` calls wrong subcommand (`book:review-one` vs `book:review-one-page`) — never works; `ProcessPdfOcrCommand` deletes the PDF and exits 0 even when every page failed (data loss).

**Top major:** Arena/Oracle store option letters in natural order but Report + AI-report decode via shuffled `frozen_option_map` → wrong "what user picked"; GymStrategy SURRENDER records an `is_correct=false` answer as `success` (stats/recovery corrupted); missing 0..1 score clamps in all 5 scoring services; non-transactional `PracticeExamService::storeAnswer`; unbounded LLM retry loops.

**Verdicts:**
- Fix the two criticals + unify the letter-encode/decode seam first — real data loss/corruption today.
- Then hardening: transaction+idempotency, score clamps, bounded loops, daily-pipeline run guard, honest All-* exit codes.
- Hygiene: delete dead `ReviewQueueService`/`TelemetryService`, collapse duplicated OCR prompts, `vendor/bin/pint` 51 failing files, add Arena/Oracle-letter + SURRENDER tests.
