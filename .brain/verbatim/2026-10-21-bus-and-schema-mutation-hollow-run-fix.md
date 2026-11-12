WORK AREA: Cycle 17 — Mutation Hollow Runs Fix (Master Goal)

CONTEXT: Master goal from plugin: "Fix mutation testing hollow runs — Bus scope (62% skipped = 291/466 mutants) and Schema scope (83% skipped = ~1,633/1,963 mutants) have untrustworthy covered-MSI scores."

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING INFECTION SETUP:
- bin/infection-preflight.php — preflight checks
- bin/infection-result-assert.php — result assertions with MSI thresholds
- infection-baseline.json — baseline for Entity scope (92% covered MSI)
- infection/bus.json5 — Bus scope config (likely incomplete)
- Entity scope: 92% covered MSI (baseline, must not lower)
- Tests: tests/Bus/, tests/Schema/, tests/Ingest/, tests/Teleframe/, etc.

TASK: Fix mutation hollow runs for Bus and Schema scopes
1. Investigate skip causes in Bus scope (62% skipped) and Schema scope (83% skipped)
2. Add per-scope infection.json5 configs with explicit phpUnit.configDir pointing to scoped phpunit.xml
3. Extend bin/infection-preflight.php and bin/infection-result-assert.php for multi-scope baselines
4. Ensure CI pipeline runs mutation gates for all scopes (Entity, Bus, Schema, Ingest)
5. Achieve: Bus scope <5% skip rate, covered-MSI ≥80%; Schema scope <5% skip rate, covered-MSI ≥80%
6. Use --with-timeouts flag for all runs
7. Track baselines per-scope in infection-baseline.json per scope
8. Skip-rate threshold enforced at 5% in infection-result-assert.php

SPECIFIC DELIVERABLES:
- infection/bus.json5 — complete config with phpUnit.configDir
- infection/schema.json5 — new config for Schema scope
- infection/ingest.json5 — new config for Ingest scope
- Updated bin/infection-preflight.php with multi-scope support
- Updated bin/infection-result-assert.php with multi-scope baselines and 5% skip threshold
- CI pipeline (GitLab .gitlab-ci.yml) mutation gates for all scopes
- Evidence: infection runs with <5% skip and ≥80% covered MSI for Bus and Schema

PARALLEL CONSTRAINT: Owns infection/, bin/infection-*.php, .gitlab-ci.yml (mutation stages). Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe
