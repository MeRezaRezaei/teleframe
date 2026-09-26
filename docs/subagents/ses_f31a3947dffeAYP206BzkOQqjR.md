# Subagent report `ses_f31a3947dffeAYP206BzkOQqjR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G24 sweep vs recovery guard (@general subagent)
- started: 2026-09-23T13:02:38Z
- messages: 69
- tokens in/out/reasoning: 434638/43345/31787

---

G24 complete. Final report:

**Scan guards** — `app/Services/ReviewCalculatorService.php:56-141` C-pass query now applies three guards *before* the G20 `limit(50)` cut:
1. scorable-only — `whereExists` on `exam_options` (is_correct, sort_order<6), mirroring `PracticeExamService::storeAnswer`'s non-scorable early-return;
2. recovery-owned excluded — `whereNotExists` on `exam_review_queues` where `trigger_reason='recovered'` AND `next_review_at>now()`;
3. `is_recovered=0` (defense-in-depth; the stamp lives on the new correct row, never the historical wrong one).

**Shared rule** — `ownedByUnripeRow()` (`:144`) applies the same predicate per-row to the fatal (300) and shock (200) passes, where the identical hourly re-boost flaw existed.

**addToQueue rule** — untouched: ownership is a scan concern. The write feed must still re-open a recovered/future row on a genuinely new wrong answer; a recovered row whose +7d has *elapsed* stays backstop-eligible. "Owned" = recovered+future only, so the G20 11b #15 boost-always contract (100→150) is preserved.

**Tests** — `tests/Feature/ReviewSweepRecoveryConvergenceTest.php` (3): interleaved sweeps leave recovered rows untouched until retirement (pre-fix reproduced the bug: 140 vs 90), non-scorable never queues, due-row backstop re-boosts +50/`wrong_answer`. All green.

**Full suite** — `Tests: 6 skipped, 507 passed (3270 assertions)` (baseline 504/6/3165). `vendor/bin/pint` PASS on both touched files.

**Commits** — `d02dabd` code+tests; `2c6061b` docs (12_cross_product_design R11/P8/P9 + G24 section, COMPLETE_GUIDE S6/§8, RESEARCH_FINDINGS §2.1 drift-fold, PMG §2.1/§5.2; SESSION_CONTINUITY left historical).

Post-retirement sweep resurrection (re-creating a retired row from the historical wrong evidence) is deliberately out of scope — the task's guarantee ends at retirement.
