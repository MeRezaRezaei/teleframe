# Subagent report `ses_f2d34a5ffffePomF2CGSQJBz0t`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extract next mission run #5 (@general subagent)
- started: 2026-09-24T09:42:17Z
- messages: 17
- tokens in/out/reasoning: 176192/17483/272

---

**(A) MISSION — G19.**

**G19 — One-command reproducible demo chain** (`composer demo` → `bin/demo-test.sh`: additive migrate → `martingale:demo` DEMO OK → ledger-row delta +1 → `martingale:runs`; non-destructive, fail-loud).

- **Verbatim slice**: "the app must be ready for production both back and front with the best practices and demo testing" (verbatim-goals.md:201); secondary "continue until you can run a full martingale as a demo" (verbatim.md:13).
- **Reality**: G11 contracted deliverable "(3) demo-testing script… captured green" + "script exit 0" (verbatim-goals.md:196-197); W25 delivered only `ProdSmokeTest.php` + an inline one-off chain (agent-w25.txt:19-59). Today zero committed script: composer `test` = `migrate:fresh` (destroys the profit ledger), `bin/` has only protobuf, no Makefile/CI.
- **Objective**: 1 script + composer entry; stepwise exit-0 with DEMO OK grep, row +1, runs rows, fail-loud; runnable twice (row +1 each, prior rows kept).
- **Success**: `composer demo` exit 0 ×2 non-destructive; fail-loud proven; zero fresh/keys/orders; suite ≥108/7/5 baseline-only (0 new names); flags/.env untouched; ≤5 files; independent read-only verifier.
- **Plan**: [ ] W1 impl (single owner) [ ] W2 verify.

**Strongest candidate**: the demo-chain gap — it's the directive's literal "demo testing", was *promised* but never delivered as an artifact, and `composer test` is destructive to the profit ledger (closes a real, caution-first gap). Runners-up rejected: nav `@can('manage users')` vs route `view admin panel` (falls in ruled-out auth/roles cluster); runs totals footer (feature polish); config-form→demo wiring (money-path design, needs user decision).

**Beyond run #4**: probed the committed-demo-script question, ExchangeConnectionController/updateConfig+ownership, config-form/control-panel blades, admin nav gating, vite/build, fixture-vs-live output honesty, runs/CLI totals.

**Files read**: verbatim.md, enhanced-verbatim.md, verbatim-goals.md, swarm-ledger.md, extract-g16b-4.txt, agent-w25.txt, verbatim-report.md, production-audit.md, composer.json, package.json, vite.config.js, MartingaleDemo.php, ListMartingaleRuns.php, ExchangeConnectionController.php, web.php, ProdSmokeTest.php, MartingaleDemoTest.php, all ledger/dashboard/config blades + admin layout.

Evidence: `.opencode/wave-output/extract-g16b-5.txt`; status appended.
