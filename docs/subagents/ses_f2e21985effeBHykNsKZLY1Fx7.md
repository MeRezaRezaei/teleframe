# Subagent report `ses_f2e21985effeBHykNsKZLY1Fx7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e21d93dffeaPc5fgLf9kn4Wp`
- title: Read CI workflow + configs (@general subagent)
- started: 2026-09-24T05:23:28Z
- messages: 5
- tokens in/out/reasoning: 5758/1274/0

---

**CI `php` job (single job, root wd):** checkout → Setup PHP 8.3 → composer cache/install → validate → `.env.ci` cp + key:generate → Pint → Setup Node 22 → `npm ci` → `npm run build` → `php artisan test --compact`. So build and tests are in the **same** job; node/build steps (added in 4edc6ea, before Pint→tests). Separate `assets` job builds+checks `public/build/manifest.json`; `prod-smoke` (needs both) runs prod health probes. Job env pins `APP_ENV: testing`.

**4edc6ea diff:** only ci.yml (+12 lines): inserted Setup Node 22, `npm ci`, `npm run build` between Pint and the test step.

**phpunit.xml:** testsuites Unit+Feature; env: `APP_ENV=testing`, sqlite `:memory:`, array cache/session, pin EMBEDDER_DIMENSIONS=1024, QDRANT_COLLECTION=law_chunks, SANCTUM_EXPIRATION, trial knobs.

**package.json:** scripts `build: vite build`, `dev: vite`; no node/npm engines. Node 22 pinned in workflow only.

**public/build:** exists locally (manifest.json, fonts-manifest.json, assets/) but `/public/build` is **gitignored** (line 18) and `git ls-files public/build` is empty.

**Manifest guard:** `app/Http/Middleware/GuardFrontendManifest.php` — returns 503 + "npm run build" message only when `app.env==production` and manifest missing; wired to `web` group in `bootstrap/app.php:23`. Non-prod passes through. No ViteManifestException catch beyond that.

**Tests touching manifest:** `tests/Feature/FrontendManifestGateTest.php`, `tests/Feature/BillingFrontendTest.php` (503-when-manifest-missing), `tests/Unit/GuardFrontendManifestTest.php`.
