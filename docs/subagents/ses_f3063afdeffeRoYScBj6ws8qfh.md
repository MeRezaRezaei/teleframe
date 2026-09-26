# Subagent report `ses_f3063afdeffeRoYScBj6ws8qfh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3063efd6ffeq6aKBVB5qxhYGB`
- title: Child B: app reality (@general subagent)
- started: 2026-09-23T18:52:02Z
- messages: 4
- tokens in/out/reasoning: 5043/1368/0

---

## READ-ONLY Recon Report — `law` (Laravel)

### BUILT (sell-ready)
- **Auth**: `app/Http/Controllers/AuthWebController.php`; `views/{login,register}.blade.php` exist; route tests pass (`AuthSurfaceTest`, `AuthThrottleTest`). Auth came in via hardening commits `9bac6af`, `5ed1fc6`.
- **Billing/IRR payments**: `app/Domain/Billing` + `BillingController.php`; migration+seed on live store (`c215659`, `15171ae` v0.24.0) — plans free/pro/enterprise, payment gateway. `views/pricing.blade.php` (61 ln), `views/payment/`.
- **Quotas**: quota-bypass/cost hardening commit `6ca9fdd` (v0.19.0), `c37af67` trial lifecycle.
- **Health**: `HealthController.php` + `/health` probe-key auth (`3c00e78`); tests `HealthEndpoint/ProbeKey/Probe`.
- **Dashboard**: `console.blade.php`, `home.blade.php`, web search surface.
- **Tests/frontend**: 46 feature tests (`tests/Feature` count), incl. `FrontendManifestGateTest`; `public/build` built assets.

### MISSING / GAPS
- **`.env`**: only `APP_ENV, APP_DEBUG, QUEUE_CONNECTION` set → **no `SESSION_SECURE`, no `SANCTUM_STATEFUL_DOMAINS`, no `CORS_ALLOWED_ORIGINS`** (grep names only). CORS unconfigured per all-config grep `backend-audit.md`.
- **Frontend checkout**: no live billing/checkout page evidenced — only `pricing.blade.php`; no register/login *API* surface (`backend-audit.md`: "no register/login/token routes exist").
- **Audit/readiness**: `docs/ops/backend-audit.md` & `selling-plan.md` exist but no CI config (`git status` clean of workflows); `MCP_AUTH=disabled` default flagged open door.
- **Uncommitted**: `composer.json/lock`, `AGENTS.md`, `.agents/` etc. dirty — dev-in-progress noise (`git status -sb`).

Note: `backend-audit.md` predates auth/billing commits (calls Sanctum "absent"), so it's stale vs. current HEAD `4768100`.
