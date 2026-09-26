# Subagent report `ses_f2dc183ddffe8D0VLmsh64kYrn`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: G15-W1 dead surface prune (@general subagent)
- started: 2026-09-24T07:08:25Z
- messages: 23
- tokens in/out/reasoning: 84068/11089/800

---

COMPLETE: agent-g15 — pruned dead partial surface.

**Removed:** 3 routes (`exchanges.partials.portfolio/placedOrders/rejectedOrders`) from routes/web.php; 3 orphan methods (`getPortfolioPartial`, `getPlacedOrdersPartial`, `getRejectedOrdersPartial`) from ConnectionAjaxController.php + now-unused imports (`ExchangeManager`, `PlacedOrder`, `RejectedOrder`, `HandlesApiErrors` trait). **Blades untouched** — the 3 `@include('exchanges.partials._*')` partial views stay (fed by `ExchangeConnectionController::show`).

**Grep evidence:** the 3 route names matched only routes/web.php:45-47; the 3 method names matched only controller definitions + those routes. Post-removal: 0 hits for all 6 names across `app/ resources/ tests/ routes/`. `php -l` clean on both.

**Route count: 66 → 63**; `php artisan route:list` exit 0, zero `partials.` lines.

**Regression (quoted):** ProdSmoke `Tests: 7 passed (13 assertions)`; martingale:demo exit 0 `DEMO OK`; full suite `Tests: 7 failed, 5 skipped, 87 passed (403 assertions)` — failures exactly the pre-existing Redis NOAUTH ×5 + cTrader Proto ×2 (`ProtoOAApplicationAuthRes not found`), none new. Added guard `tests/Feature/RoutePruneTest.php` (2 passed): asserts 3 dead routes absent + 4 live AJAX routes present.

**Audit note appended:** `docs/production-audit.md` § G15. Evidence + status written to `.opencode/wave-output/`.
