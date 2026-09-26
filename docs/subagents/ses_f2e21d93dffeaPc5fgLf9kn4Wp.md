# Subagent report `ses_f2e21d93dffeaPc5fgLf9kn4Wp`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 30 re-fix CI round 2 (@general subagent)
- started: 2026-09-24T05:23:12Z
- messages: 10
- tokens in/out/reasoning: 15290/16284/0

---

Diagnosis done, fix applied, verified. Summary:

**Actual failing lines (both runs 35959193719 + 35959234747, identical):**
```
FAILED  Tests\Feature\SecurityHardeningTest > mcp auth defaults to secure bearer when env unset…
  -'bearer'
  +'disabled'
  at tests/Feature/SecurityHardeningTest.php:46
```
Failed job/step: `php → Run test suite (sqlite in-memory)`. Vite build, manifest gate, assets job all **passed** in both runs — round-1 hypothesis (missing manifest) is dead.

**Root-cause ruling (file:line):** `.env.ci:149` sets `MCP_AUTH=disabled`; ci.yml:52 copies it to `.env`, so at boot `routes/ai.php:18` bakes `config('lawsearch.mcp.auth')='disabled'`. The test clears the env var and asserts the configured default is `'bearer'` (security: secure-by-default, `config/lawsearch.php:276`). App code is correct; CI's own env defeats the guard. Ownership widened to `.env.ci` — evidence: committed at 098ae82 (same commit as the failing test + CI gate; gate never green), and no committed test relies on boot-time `disabled` (McpAccessControlTest/McpLawServerTest use per-test `config()->set()`; ProdLockdownTest uses `withEnv`).

**Fix diff (only `.env.ci`):** `MCP_AUTH=disabled` → `MCP_AUTH=bearer` (with a 3-line comment; `.env.ci` for round-1 ci.yml steps kept — still needed by Blade-manifest tests).

**Verification (fast local):**
- `ci.yml` YAML parse: OK
- Pre-fix repro `MCP_AUTH=disabled …SecurityHardeningTest.php`: **exact CI failure reproduced** at line 46
- Post-fix `MCP_AUTH=bearer …SecurityHardeningTest.php`: **5/5 passed** (14 assertions)
- No PHP touched → no `php -l` needed. Full suite left to CI; no tests/ resources/ config/ docs/ scripts/ touched.

**Changed files (uncommitted, mine):** `.env.ci` only (ci.yml untouched).
