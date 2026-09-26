# Subagent report `ses_f304c850dffelnPG6irHuXcP9J`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 27 backend lockdown retry (@general subagent)
- started: 2026-09-23T19:17:21Z
- messages: 30
- tokens in/out/reasoning: 85708/30643/0

---

GOAL 27 (backend half) complete.

**Findings (pre-fix)**: `session.secure`=`null` → **OPEN flag**; `lawsearch.mcp.auth` config default `disabled` (inconsistent with routes/ai.php `bearer`). Already closed: `cors.allowed_origins`=`[]`, `supports_credentials`=`false`, `probe_key`=`null`→404, `same_site`=`lax`, `expiration`=`43200`.

**Fixes**:
- `config/session.php` — `secure = env('SESSION_SECURE', env('SESSION_SECURE_COOKIE', APP_ENV==='production'))`
- `config/cors.php` — filters `*` out of allowed_origins; `supports_credentials` requires non-empty origins **and** `CORS_ALLOW_CREDENTIALS=true`
- `config/sanctum.php` — stateful env-driven + doc tie to session Secure/SameSite
- `config/lawsearch.php` — mcp default unified to `bearer`
- `.env.example` — `APP_ENV=production`, `SESSION_SECURE=true`, `SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1`, CORS/probe/MCP lockdown guidance (all vars kept)
- `docs/ops/backend-audit.md` — new "GOAL 27 — 2026-09-23 (post-v0.24.0)" section (findings/fixes/status/verification)
- `tests/Feature/ProdLockdownTest.php` (new)

**Tests**: `ProdLockdownTest` 9 passed / 23 assertions; regression `SecurityHardeningTest`+`HealthProbeKeyTest` 11 passed / 55. `pint --dirty` passed.

**config:show post-fix**: `cors.allowed_origins`=`[]`, `supports_credentials`=`false`; `session.secure`=`false` (real APP_ENV=local, correct) → `true` under `APP_ENV=production`; `same_site`=`lax`; `sanctum.expiration`=`43200`; `lawsearch.mcp.auth`=`bearer`; `probe_key`=`null`.
