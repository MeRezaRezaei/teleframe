# Subagent report `ses_f304ba2f6ffexdMUxIxxtROXXi`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b0cbdc3ffe0ckziavsj1K3zL`
- title: G28 practice-feed severity guard (@general subagent)
- started: 2026-09-23T19:18:19Z
- messages: 65
- tokens in/out/reasoning: 117908/35894/0

---

**G28 done.**

**Shared vocabulary:** `ReviewCalculatorService::SEVERITY_REASONS = ['fatal_error','shock_reaction']` (public const, one source of truth). The lab feed's guard now reads `in_array($queue->trigger_reason, ReviewCalculatorService::SEVERITY_REASONS, true)` (UpdateExamAggregates.php:150) and the practice boost keys on the same array — drift impossible.

**Guard shape** (addToQueue boost path, ReviewCalculatorService.php:438): `if (in_array($existing->trigger_reason, SEVERITY_REASONS, true) && ! in_array($reason, SEVERITY_REASONS, true)) { return; }` — a non-severity boost on a live severity row returns untouched (no +50, no relabel).

**Three consequences verified by test:** practice-wrong-on-severity-row skips (300→300 / 200→200); practice-only row still boosts 100→150 'wrong_answer'; sweep fresh-row writes unaffected (no existing row; HandReviewSweepCommandTest green). Additionally: 'recovered' rows still boost (290→340, label-scoped proof), cross-feed fatal upgrade works (100→300).

**Tests added:** `tests/Feature/PracticeSeverityCrossFeedTest.php` (5 tests, real lab.interact + real practice storeAnswer seams). Pre-fix: `test_lab_fatal_then_practice_wrong_leaves_row_exactly_300_fatal_error` + `test_lab_shock_then_practice_wrong_leaves_row_exactly_200_shock_reaction` FAIL (350≠300, 250≠200); the 100→150 determinism, recovered-boost, and fatal-upgrade tests pass pre AND post. Note: test 4 (upgrade) passes pre-fix — it's the cross-direction regression pin, not a fix-prover.

**Final suite:** `Tests: 6 skipped, 529 passed (3601 assertions)`; pint PASS on all 3 touched files.

**Commits:** `4c3f862` (code + tests), `6deb233` (docs R11 / §8 GUIDE).

> [main-agent note] No verbatim files touched; goal not check-marked.
