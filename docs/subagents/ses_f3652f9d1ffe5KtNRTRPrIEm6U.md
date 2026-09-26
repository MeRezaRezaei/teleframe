# Subagent report `ses_f3652f9d1ffe5KtNRTRPrIEm6U`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Fix route shadowing + MCP 401s (@general subagent)
- started: 2026-09-22T15:12:34Z
- messages: 21
- tokens in/out/reasoning: 146950/3982/1258

---

All green. Summary:

**Changed**
- `routes/api.php:17-21` — removed duplicated law endpoints from `auth:api`; public/v1 law reads restored as single live registration, each with `EnforceApiQuota` (+ `throttle:law-search` on search); legacy `:12` too. Auth group `:28-31` keeps logout/me `auth:api`; ruling comment `:34`.
- `app/Http/Middleware/EnforceApiQuota.php:41-53` — user resolution via `auth()->guard('api')->user()` (fallback `$request->user()`); null → pass-through, no quota side effects; `tokenId($request, $user)` `:93-98` now uses the resolved user (correct Sanctum PAT). Exempt paths unchanged.
- `tests/Feature/McpLawServerTest.php:43` — setUp sets `lawsearch.mcp.auth = 'disabled'` (test-level only; secure bearer default in routes/ai.php untouched).

**Filters** (all passed, exact): AuthSurfaceTest 8/8 (29) · QuotaEnforcementTest 5/5 (22) · McpLawServerTest 9/9 (30) · LawApiV1Test 9/9 (34) · SearchEnTest 5/5 (22) · EnDegradationSurfaceTest 3/3 (16) · AdminSurfaceTest 6/6 (75) · SecurityHardeningTest 5/5 (14) · BillingSchemaTest 7/7 (37). `pint --test` passed; `php -l` clean on all changed files.

**Rulings**: AuthSurfaceTest needed no edit — it only asserts 401 on `/auth/me|logout`, which remain `auth:api`. QuotaEnforcementTest passed unchanged against optional-auth (anonymous survives, authenticated bills, 429 at-quota). No other pre-existing test files edited.
