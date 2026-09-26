# Subagent report `ses_f31daec7cffee9ftXFdOaFxfGr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Zero-to-sell production audit (@general subagent)
- started: 2026-09-23T12:02:11Z
- messages: 26
- tokens in/out/reasoning: 184319/16024/0

---

## READ-ONLY PRODUCTION-READINESS AUDIT — lawsearch

All evidence below is read-only (route:list, config:show, migrate:status, tinker SELECT, file reads). No files modified; no embedders/store writes; keys not printed.

### FINDINGS

1. **CRITICAL — Billing/auth schema NOT migrated on the live truth DB.** `database/database.sqlite` (the configured store, `config:show database.connections.sqlite.database`) has **5 pending migrations**: `personal_access_tokens`, `plans`, `subscriptions`, `quota_usage`, users billing columns (`migrate:status`). Plans/Sanctum/Quota tables return "no such table" from tinker. Effect: `POST /register|login`, `/v1/admin/*`, all quota-gated calls fail on the live store — EnforceApiQuota fail-closed (config/lawsearch.php:254) turns them into **500s**, and `/v1/plans` (public) 500s. GOAL 9's gaps 1–4 are closed in *code+tests* but never applied to the only production data store. Fix is one `php artisan migrate` after backup — but it blocks every sell path today.

2. **HIGH — Trial expiry is never enforced; no downgrade path exists.** grep shows `trial_ends_at` only in models/migrations/factories — zero enforcement. `QuotaService::resolvePlanFor` (app/Domain/Billing/QuotaService.php:25-36) keys entitlement on `ends_at`, never `trial_ends_at`. `test_expired_trial_with_open_ends_at_keeps_entitlement_until_gateway_moves_it` (tests/Feature/BillingSchemaTest.php:202-222) locks in the behavior, but **there is no gateway/job/scheduler/sidecar anywhere** (routes/console.php has only `inspire`). A trialing user keeps paid quota forever, and registration creates **no subscription at all** (no `Subscription::create` in app code) — so trial provisioning doesn't even exist.

3. **HIGH — Quota is per-token, mintable by re-login ⇒ quota bypass.** `EnforceApiQuota::tokenId` bills the `PersonalAccessToken` bucket; `remainingToday(user, tokenId)` filters by `token_id` (QuotaService.php:67-78). Each fresh login (`createToken` in register/login) opens a **fresh daily bucket** of `search_quota_daily`. Login is throttled only 5/min and register has **no throttle at all** (routes/api.php:29-30). A client can mint tokens (300/hr via login, unbounded via register) and multiply free-plan quota (100/day) without limit — the exact cost-protection hole the product cannot afford (embedder burn). `law-search` limiter key is `sha1(user_id)` when authed (vendor ThrottleRequests.php:224-233) so per-user RPM caps volume, but not per-token quota churn.

4. **MEDIUM — Concurrency: unique key prevents duplicate rows, NOT overshoot.** `firstOrCreate` + `increment` (QuotaService.php:54-65) is check-then-act: N parallel requests that all read `remaining>0` will each increment — overshoot by up to in-flight N. Worse, the `(user_id, usage_date, token_id)` unique key (migration 2026_09_22_000003:21) is on a **NULLable** token_id; in SQLite NULLs are distinct, so the account bucket can duplicate rows under race and double-count. GOAL 13's key is necessary but not sufficient.

5. **MEDIUM — Login rate limiter keyed on attacker-controlled input.** `Limit::perMinute(5)->by(email ?: ip)` (AppServiceProvider.php:147-151) — client supplies `email`, so rotating emails bypasses the 5/min per-IP brute-force guard. Seed from `email|ip`.

6. **MEDIUM — Token lifecycle: zero expiry, zero cleanup.** `sanctum.expiration => null`; no scheduler pruning `personal_access_tokens`/`quota_usage`; logout deletes current token (good, AuthController.php:52). Orphaned tokens live forever; combined with #3, no cleanup budget.

7. **MEDIUM — APP_DEBUG=true / APP_ENV=local in live `.env`; CORS `'*'`; no CORS_ALLOWED_ORIGINS set.** `config:show app.debug=true`. While debug true, API JSON errors can carry stack traces to anonymous clients (bootstrap/app.php renders JSON for `api/*`). config/cors.php:22 defaults `allowed_origins='*'` (supports_credentials=false — bare token auth is safe-ish, but a surfaced UI would want an allowlist + credentials for cookie mode). `.env` is gitignored and not committed (verified `git ls-files`), so the leak is box-config only — but it is the running config a future public serve inherits.

8. **LOW — Search store outage isolation is solid; retries absent.** Qdrant/Meili searches time out at 30s, status at 3s, and SearchLawAction isolates per-store failures with `degraded` in the response (SearchLawAction.php:102-118, QdrantStore.php:99-108). No retry/backoff — acceptable with 429-per-user throttling, but a slow Qdrant still ties one PHP worker for 30s×stores.

9. **LOW — Full query text logged.** `Log::info('lawsearch.search', ['query' => $query…])` (SearchLawAction.php:133-142) writes every user's search terms (legal-adjacent PII) to `storage/logs`. Fine for now, but worth PII-scrubbing before selling.

10. **LOW — `/health` good; stock `/up` blind.** `GET /api/health` and `/api/v1/health` probe Qdrant+Meili+embedder (HealthController.php:13-51) — great for LB. But Laravel's built-in `/up` (bootstrap/app.php:14) checks nothing downstream; a store-dead deploy would pass `/up`.

11. **LOW — Model/dim drift between env and prod stores.** `.env` runs the **384-d MiniLM** (`EMBEDDER_DIMENSIONS=384`, EMBEDDER_MODEL=MiniLM) → auto-collection `law_chunks_384` (config/lawsearch.php:34-36), while the 29,808×1024 prod `law_chunks` sits on the same host. Whichever the sellable endpoint serves must pin `EMBEDDER_DIMENSIONS=1024` (and `QDRANT_COLLECTION=law_chunks`) explicitly or search will silently hit the dev index.

Goes-without-saying but verified: **no secrets in tracked files** (`git ls-files` shows only `.env.example`; `LAWSEARCH_TRANSLATION_KEY` exists only in non-tracked `.env` and `env()` reads — never printed). MCP runtime-guarded: routes/ai.php:17 defaults `MCP_AUTH` to `bearer`, so `/mcp/law` is not exposed even though config/lawsearch.php:238 says `disabled`.

### FRONTEND RECOMMENDATION

A styled Blade+Tailwind 4 (Vazirmatn, RTL) UI **already exists**: `/`, `/search`, `/laws`, article views, Persian copy (resources/views/*), served via Vite+Tailwind 4 (package.json: no React/Vue/Alpine/Livewire, and composer has none — so **Blade + vanilla + tiny Alpine** is the correct, consistent choice; adding Inertia/React is scaffolding for zero benefit on a search product). Missing to be sellable: `/login`, `/register`, `/pricing` (from `/v1/plans` + selling-intro.md), and an API-key console (issue/revoke token, show today's usage — one fetch against existing endpoints). **Estimate: ~2 goals, ~1.5–2 focused dev-days** (auth forms + CSRF via Sanctum stateful, pricing page, console).

### TOP 5 NEXT GOALS (by sell-impact)

1. **Apply billing migrations to the live DB** (backup first) + seed plans; verify `/v1/plans`, register/login, quota path green end-to-end on the real store.
2. **Cost protection & quota correctness**: make quota account-wide (or hash all of a user's tokens to one bucket), throttle `register`, key login limiter on `email|ip`, enforce per-user search cap.
3. **Trial/entitlement lifecycle**: provision trial subscription on register; scheduler that flips expired `trialing`→ free (resolvePlanFor then degrades naturally).
4. **Sellable frontend** (above): login/register/pricing/console, still Blade+Tailwind+Alpine.
5. **Self-service billing surface**: `/v1/me` + `/v1/me/tokens` (create/revoke/list) + `/v1/me/usage`; token expiry + scheduled cleanup; api-docs.md sync to the shipped routes.
