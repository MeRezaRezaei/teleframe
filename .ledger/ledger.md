# Inspection ledger — senior read-only test (2026-09-22)

- Static goal (plugin): anti-stop cycle driver — set 2026-09-22, never re-set.
- Dynamic goal (index): docs/verbatim-goals.md — Cycle I: full read-only senior
  inspection + test report stored in the project.
- Worktree: /home/me/Documents/projects/teleframe-inspect (branch
  inspection/2026-09-22-senior-test, HEAD 6de04a7e).
- Main tree (DO NOT TOUCH, read-only only):
  /home/me/Documents/projects/teleframe — other agent mid-cycle (dirty).
- Non-interrupt baseline: main-tree `git status --short` captured 2026-09-22
  before any work (first bash call of session). Will re-capture at the end for
  the untouched-proof.

## Waves

- Wave 1 (2026-09-22, 6 parallel inspectors):
  gates | hardrules | sec | arch | tests | wip
  Status file: .ledger/wave1-status.txt
- Wave 2: senior-tester synthesis -> docs/test-reports/2026-09-22-senior-inspection.md
- Wave 3: goal-verify (report vs reality, main tree untouched proof)

## Orchestrator inline actions (recorded "unless it has to" exceptions)

1. Worktree create + branch (env prep, 2026-09-22).
2. Vendor symlink (env prep).
3. Verbatim + goals-index files (Phase 0 — orchestrator duty per skill).
4. WIP snapshot capture from main tree (consistent read-only snapshot, atomic
   mechanical prep, secrets excluded: storage/ and .env* not copied).
## Wave 1 fan-in (all 6 COMPLETE, 2026-09-22)

- gates: composer verify PASS (1364 tests, phpstan OK), smoke PASS 45/45, Pg
  PASS (11 tests), regen idempotence PASS (run-2 byte-identical, manifest
  hash 0b5d3c1aa3d0). **CRITICAL: php -l FAIL — 11 files invalid PHP
  (`public mixed ${X,`) in src/Schema/Generated/Data/Methods/**, committed at
  HEAD, reproduced byte-identically by regenerate = generator bug, invisible
  to gates (phpstan excludePaths Generated/**, phpunit never loads them).
- hardrules: CLEAN — zero-regex ok, no committed .env/credentials,
  generated artifacts stamped, Redis keys + bind keys byte-exact, layer
  gap intact. Minor: methods-botapi.json lacks top-level layer key.
- sec: HIGH — /apiws vault terminal unauthenticated (VaultMtprotoAnswerer
  :195-202); MED — relay RSA size unenforced, ACTIVE global state, raw TCP
  secret-less open proxy leg, redeem TOCTOU, TLS no peer verify, WS frame
  length unbounded. Crypto primitives spec-correct.
- arch: 8 contract-drift findings, 0 missing/dead/PSR-4. MED: controllers
  in Dashboard/ not Services/ (AGENTS.md stale), EntityParser name
  collision; LOW: 7 undocumented commands + 13 undocumented modules.
- tests: ~200 methods in tests/{Store,Vault,Mirror,New} NOT in any phpunit
  suite (never run in CI, critical); VaultCommandTest fails when run
  directly; RelayPipeline zero direct tests; WIP tests orphaned.
- wip: patch applies cleanly; 2 HIGH (tf_accounts migration not in
  APP_OWNED_MIGRATIONS → regenerate --ship purges it; TelegramWebControllerTest
  needs gitignored tgweb/dist → CI red) + 4 MEDIUM.

Main-tree untouched-proof baseline: .ledger/baseline-status.txt +
baseline-diff.txt (captured 14:39). Verify byte-identity at end.

Nowledge Mem note: no nowledge MCP tools in this environment; ledger files in
this worktree (.ledger/) are the durable memory store for this cycle.

## Cycle II — FIX cycle (2026-09-22)

- Dynamic goal: docs/verbatim-goals.md Cycle II — fix all 43 findings.
- Worktree: /home/me/Documents/projects/teleframe-inspect (OWNED — fixes
  happen here; main tree stays READ-ONLY).
- Wave 1 ownership map (disjoint files, 7 parallel fix agents):
  FA schema-pipeline: W-01 W-04 W-43 | FB relay-auth: W-02 W-08 W-10 W-11 |
  FC transport: W-24 W-25 W-26 | FD test-infra (+nesting): W-03 W-05 W-06
  W-18 W-19 W-20 W-21 W-22 W-23 W-33 W-34 W-35 W-36 | FE account-state:
  W-09 W-12 W-17 | FF docs-config: W-16 W-27 W-28 W-29 W-30 W-31 W-32 W-42 |
  FG wip-patches: W-07 W-13 W-14 W-15 W-37 W-38 W-39 W-40 W-41.
  Status file: .ledger/wave2-status.txt
- Wave 2: fix-status appendix + full gate re-run (verification).
- Orchestrator "unless it has to": goal re-assert + verbatim/index appends
  (recorded above).

## Upstream-rate-limit note (2026-09-22, per user directive)

429 / 500 / admission errors during subagent dispatch are UPSTREAM provider
problems, NOT an instruction to throttle. The orchestrator ALWAYS dispatches
at full power (every independent agent in one parallel burst) and
re-dispatches failures immediately. First full-power burst of fix agents:
2 empty-result (treated as not-done), 5 errored (500/429/admission) →
re-dispatching all 7.
