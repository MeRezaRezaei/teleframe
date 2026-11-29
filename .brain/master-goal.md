# Master Goal

## Active Goal
**Fix mutation testing hollow runs** — Bus scope (62% skipped = 291/466 mutants) and Schema scope (83% skipped = ~1,633/1,963 mutants) have untrustworthy covered-MSI scores. Add per-scope CI mutation gates with --min-covered-msi ratchets, investigate skip causes, and ensure measured scope >90%.

## Success Criteria
- Bus scope: mutation run with <5% skip rate, covered-MSI ≥80% gated in CI
- Schema scope: mutation run with <5% skip rate, covered-MSI ≥80% gated in CI
- Both scopes have infection.json5 configs with explicit phpUnit.configDir pointing to scoped phpunit.xml
- bin/infection-preflight.php and bin/infection-result-assert.php extended to support multi-scope baselines
- CI pipeline runs mutation gates for all scopes (Entity, Bus, Schema, Ingest)

## Constraints
- Must not lower existing Entity scope gate (92% covered MSI)
- Must use --with-timeouts flag for all runs
- Must track baselines per-scope in infection-baseline.json per scope
- Skip-rate threshold enforced at 5% in infection-result-assert.php

## Anchored Verbatim
`.brain/verbatim/2026-10-20-test-mutation-hollow-runs.md` — "store the rsult of test in .brain and anchor to it as the next thing we should fix as the goal for /verbatim-goal-anchoring set goal and resume it"

## Status
ACTIVE — started 2026-10-20
