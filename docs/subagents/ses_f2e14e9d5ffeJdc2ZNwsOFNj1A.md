# Subagent report `ses_f2e14e9d5ffeJdc2ZNwsOFNj1A`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Production-readiness recon map (@general subagent)
- started: 2026-09-24T05:37:19Z
- messages: 55
- tokens in/out/reasoning: 98159/26271/0

---

Recon complete. Map written to `/home/me/Documents/projects/avestar-trader/.opencode/prod-readiness-map.md`.

- **Total routes**: 33 defined (30 named) in `routes/web.php`; no `routes/api.php`; `route:list` FAILS (ReflectionException — impersonate class missing).
- **Total controllers**: 12 concrete HTTP controllers + 1 abstract (`app/Http/Controllers` + `Admin/`).
- **Total views**: 46 blade files; 9 Livewire components; 34 HTTP-referenced route names.

**Most critical broken/missing items (evidence):**
1. `@vite` on every admin page needs a build that can't happen — no `node_modules/`, no `public/build/`; `resources/views/layouts/admin.blade.php:8`. Admin renders "Vite manifest not found".
2. `exchanges.updateConfig` route missing — form POSTs at `resources/views/components/connections/config-form.blade.php:6`; controller method orphaned at `app/Http/Controllers/ExchangeConnectionController.php:101` → RouteNotFoundException on non-cTrader connection pages.
3. `exchanges.test` / `exchanges.testRealCoinEx` wired to methods that don't exist — `routes/web.php:42-43` vs controller (only store/show/selectCTraderAccount/updateConfig); dashboard links at `resources/views/dashboard.blade.php:83,85` → BadMethodCallException.
4. `Lab404\Impersonate\Controllers\ImpersonateController` not installed — `routes/web.php:28-29`; breaks `route:list`/`route:cache` (composer.lock has 0 matches).
5. Trading is a hard no-op — `TRADING_LIVE_ENABLED=false` (`.env:126`, default `config/app.php:23`), silent return at `app/Jobs/RunMartingaleForUserJob.php:43`, throw at `app/Trading/Martingale/MartingaleBot.php:24`; 4 exchange credential keys empty.
6. Pending migration: `2026_09_23_000000_create_martingale_runs_table` (only pending of 19).

**Recommended fix order (see map for full 11)**: `npm install && build` → add `exchanges.updateConfig` route → remove/fix impersonate routes → fix/remove `test`+`testRealCoinEx` routes → ownership checks on store/updateConfig → `migrate` martingale_runs → demo martingale path on MockExchangeAdapter → throttle login/register → security headers + trust proxies → HTTP tests for the surface → real README.
