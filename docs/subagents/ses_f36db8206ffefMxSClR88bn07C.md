# Subagent report `ses_f36db8206ffefMxSClR88bn07C`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Audit backend for sellable surface (@general subagent)
- started: 2026-09-22T12:43:27Z
- messages: 12
- tokens in/out/reasoning: 67316/5112/0

---

## Summary

**Auth state: NOT installed.** No Sanctum (composer.json require + no config file); `bootstrap/app.php:15-17` `withMiddleware` empty — no `useAuthMiddleware`; no register/login/token endpoints; `User.php` is stock `Authenticatable`, no `HasApiTokens`. Only guard is `web`/session. Sole rate limiter: `throttle:law-search` 60/min (AppServiceProvider.php:143).

**Exact gaps (9):** 1) no auth/guards on API; 2) no token issuing (no `personal_access_tokens` table, no key lifecycle); 3) no quota tiers — one anonymous IP limiter, can't split free/paid; 4) zero billing-ready tables (no plans/subscriptions/entitlements); 5) no admin surface/routes/roles; 6) no API docs (no OpenAPI); 7) `/api/v1/laws` unthrottled; 8) no CORS config; 9) `MCP_AUTH=disabled` default leaves `/mcp/law` open.

**Build order (hermetic-test-gated):** P0 Sanctum + `useAuthMiddleware` + HasApiTokens + auth endpoints → P1 plans/subscriptions/quota tables + per-token rate limits → P2 admin API (boolean `is_admin` + audit log) → P3 OpenAPI docs → P4 CORS, MCP bearer default, throttle hardening. **Out:** payment gateway/webhooks — billing data model only (YAGNI).

Audit written to `docs/ops/backend-audit.md` (new file, nothing else touched).
