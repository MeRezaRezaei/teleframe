# Subagent report `ses_f26b71836ffeajv8Fv5b4Jp3LT`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f26b8811bffePk4LWLFJ8k3YsE`
- title: Sweep Vue widgets for honesty gaps (@explore subagent)
- started: 2026-09-25T15:57:08Z
- messages: 41
- tokens in/out/reasoning: 177547/13423/13956

---

All line numbers verified. Here is the ranked report.

---

# Honesty-class defect sweep — ranked, most severe first

**Scope note:** `resources/js/widgets/CycleDetail.vue` and all LiveTradesFeed recovery/positioning concerns are excluded per your instruction. `LiveTradesFeed.vue` uses Centrifugo (`grep -n "setInterval\|onMounted" resources/js/widgets/LiveTradesFeed.vue` → line 102 `centrifuge?.disconnect()`), so `admin/dashboard.blade.php:11` "Live Price Feed" is **not** a defect.

---

## S1 — The scheduled bot writes nothing to `placed_orders` or `activity_logs`; every "audit trail" / "Recent Orders" / "Trading Cycles" surface is structurally blind to real bot trades

**UI claims:**
- `resources/views/welcome.blade.php:121` — *"Every trade attempt, whether successful or rejected by the exchange, is logged. This provides a complete and transparent audit trail of all bot actions, giving you full visibility into its performance."*
- `resources/views/welcome.blade.php:112` — *"When a position is fully sold, all associated buy orders are marked as 'closed', ensuring that breakeven calculations for the next cycle are always accurate and based on fresh data."*
- `resources/views/admin/activity-log/index.blade.php:3` and `:6` — **"Comprehensive Activity Log"**
- `resources/js/widgets/RecentOrders.vue:44` — **"Recent Orders"** card
- `resources/js/widgets/CycleMonitor.vue:53` — **"Trading Cycles"** card

**Backing code proving it false:**
- `app/Trading/Martingale/MartingaleBot.php:154` — `$order = $this->exchange->placeOrder($symbol, $side, $price, $amount);` — the `Order` DTO is **discarded**. `grep -n "PlacedOrder\|CycleStep\|DB::\|::create" app/Trading/Martingale/MartingaleBot.php` → **zero hits**. The Martingale engine places real orders and persists nothing.
- `app/Jobs/RunMartingaleForUserJob.php:62` — `$result = $bot->execute('BTC-USDT');` is the only caller of the engine; line 64 hands the array to `MartingaleRun::record()` and that is the end of it.
- `app/Trading/OrderExecutor.php:79` (`ActivityLogger::record('order.placed', …)`) and `:50` (`PlacedOrder::create`) live **only** in `OrderExecutor`, which is invoked from exactly one place: `grep -rn "OrderExecutor" app/` → `app/Jobs/ExecuteCycleStepJob.php:27`. `grep -rn "ExecuteCycleStepJob::dispatch" app/` → `app/Console/Commands/RunPriceEngine.php:101` only, and `grep -rn "Schedule::" routes/ bootstrap/ app/` shows `RunPriceEngine` is **not scheduled**. Only `martingale:dispatch` is (`routes/console.php:11`).
- `is_closed = true` is written in exactly one real place: `app/Trading/CycleManagerService.php:113-114`, inside `liquidateCycle()` (admin force-sell). No normal sell path exists.

**Grep that proves it:**
```
grep -rn "OrderExecutor" app/ --include=*.php
grep -n "PlacedOrder\|CycleStep\|::create" app/Trading/Martingale/MartingaleBot.php
grep -rn "Schedule::" routes/console.php
```

**Reachability:** `welcome.blade.php` is `Route::get('/')` (`routes/web.php:22-24`) — fully **public, unauthenticated**. `admin/activity-log/index.blade.php` is `admin.activity-log.index` (`routes/web.php:61`, `can:manage users`). `RecentOrders` / `CycleMonitor` on `admin.dashboard` / `admin.cycles.index` (`routes/web.php:53-55`, `:62`, `can:manage users` / `can:view admin panel`).

**Severity: critical.** The core money-path claim of the product is false for the only code path that actually runs.

---

## S2 — `Live Bot Status` is a one-shot fetch of a *historical ledger row*, on a card that claims to be live; real-time status data exists in the backend and is discarded

**UI claim:** `resources/views/admin/dashboard.blade.php:28` — `<h5 class="mb-0"><i class="bi bi-robot"></i> Live Bot Status</h5>` (and the Blade comment at `:24`).

**Backing code:**
- `resources/js/widgets/MartingaleBotStatus.vue:29` — `onMounted(load);` — **single fetch, no `setInterval`, no `onUnmounted`**. Contrast the sibling pattern that does poll: `CycleMonitor.vue:45`, `ActivityLog.vue:41`, `RecentOrders.vue:36` all have `timer = setInterval(load, 10000);`.
- `app/Http/Controllers/Admin/DashboardApiController.php:44-66` returns `MartingaleRun::latestRuns(1)->first()` — a **finished** run row, not current state.
- The live status **does exist**: `app/Events/BotStatusUpdated.php:19` (`public string $status`) broadcasts `Running` / `Succeeded` / `Failed` from `RunMartingaleForUserJob.php:51, 68, 79` on `PrivateChannel('admin-dashboard')`, authorized at `routes/channels.php:23-25`. `grep -rn "Echo\|laravel-echo\|admin-dashboard" resources/js/` → **zero hits**. No frontend subscribes.
- `RunMartingaleForUserJob.php:43-45` — `if (config('app.trading_live_enabled') !== true) { return; }` is a **silent** no-op (no log, no broadcast, no ledger row). Default is `false` (`config/app.php:23`, `.env.example:134`). A fully dead bot therefore shows the previous run's `Net outcome` in green with no indication it is stale.

**Grep:**
```
grep -n "onMounted\|setInterval" resources/js/widgets/MartingaleBotStatus.vue
grep -rn "Echo\|admin-dashboard" resources/js/
```

**Reachability:** `admin.dashboard` (`routes/web.php:52-55`) — any user with `view admin panel`.

**Severity: critical.** Hunt item #5 exactly, and the honest realtime channel already built is thrown away.

---

## S3 — Mock/fixture simulation rows are rendered indistinguishably from real bot runs; the discriminator exists in the API and is never displayed

**UI claims:**
- `resources/js/widgets/MartingaleBotStatus.vue:34` — **"Martingale Bot Status"** — renders `Symbol` / `Base stake` / `Multiplier` / **`Net outcome`** (`:49-52`, colour-coded green if `>= 0`) / `Events` / `Started`.
- `resources/js/widgets/MartingaleRuns.vue:37` — **"Martingale Runs"** — renders `Net` (`:76`, green/red) and `Stake`.
- `resources/views/admin/martingale-runs.blade.php:3,6` — **"Martingale Runs"**

**Backing code:**
- `app/Http/Controllers/Admin/DashboardApiController.php:61` and `app/Http/Controllers/Admin/MonitorApiController.php:75` both return `'source' => $run->source` — values written are `'demo'`, `'live'`, `'job'`.
- `app/Console/Commands/MartingaleDemo.php:73` writes `source='demo'` from a **hardcoded fixture**: `:32` `private const FIXTURE = [100.0, 99.4, 98.8, 98.2, 97.6, 101.6, 99.0];` on `MockExchangeAdapter` (`:47-48`). The console is honest about it at `:151` — *"execution mode: simulated on the mock adapter — no real orders are placed"*. The web UI is not.
- `app/Console/Commands/MartingaleDemo.php:134` writes `source='live'` for the `--live` variant, which per its own `:24` and `:86` still executes on the **mock adapter** — only the price feed is real. So even the ledger value `'live'` is a misleading label.
- `app/Exchanges/ExchangeManager.php:22-23` — `'mock' => new MockExchangeAdapter, 'mock_exchange' => new MockExchangeAdapter`; combined with `app/Trading/Martingale/MartingaleBot.php:22-27` which **skips the live-trading gate entirely** when the adapter is a mock, a `mock` connection produces `source='job'` rows indistinguishable from real execution. (`mock` is not offered in the add-connection form, `add-connection-form.blade.php:12-14`, so this sub-path needs manual DB seeding — the `demo` path is the reachable one.)
- `grep -rn "source" resources/js/widgets/MartingaleBotStatus.vue resources/js/widgets/MartingaleRuns.vue` → **zero hits**. The field is fetched and dropped.

**Reachability:** `admin.dashboard` (`routes/web.php:53-55`) and `admin.martingale.runs` (`routes/web.php:77`).

**Severity: critical.** Fabricated money figures presented as real under a "Live"/"Status" heading.

---

## S4 — "cTrader Account Connected" green check is rendered from a non-null token, and the token is never refreshed

**UI claim:** `resources/views/dashboard.blade.php:19` — `<h6 class="text-success mb-0"><i class="bi bi-check-circle-fill"></i> cTrader Account Connected</h6>`, with `:21` `Token expires at: {{ $ctraderConnection->token_expires_at ? … : 'N/A' }}`. Gate is only `:17` `@if($ctraderConnection && $ctraderConnection->access_token)` — **no expiry check**.

**Backing code:** `app/Models/ExchangeConnection.php:80-130` defines `refreshAccessToken()` (full `grant_type=refresh_token` flow, saves new token + `token_expires_at`). `grep -rn "refreshToken\|refreshCTrader\|ensureValidToken" app/ resources/ | grep -v ExchangeConnection.php` → **zero call sites**. Nothing ever invokes it. So once `token_expires_at` passes, the page still shows a green "Connected" with a past timestamp and a dead connection.

**Grep:**
```
grep -rn "refreshAccessToken\|refresh_token" app/ resources/views/
```

**Reachability:** `dashboard` (`routes/web.php:33`) — **any authenticated user**, their own connection. Highest-traffic page in the app.

**Severity: high.**

---

## S5 — The "Update Configuration" form's success *and* error toasts can never render (`showToast` is not global)

**UI:** `resources/views/components/connections/config-form.blade.php:36` — `<button …>Update Configuration</button>`; success toast at `:95` `showToast('Success', data.message);`; error toast at `:98`. The comment at `:94` asserts *"The global showToast function is available from the main layout."*

**Backing code:** `grep -rn "window.showToast" resources/` → **zero hits**. `showToast` is declared as a `function` **inside** a `DOMContentLoaded` closure at `resources/views/exchanges/show.blade.php:105` and again at `resources/views/components/connections/control-panel.blade.php:40` — neither is on `window`, and `resources/views/layouts/app.blade.php` contains no `showToast` at all. The config-form's handler is a top-level script listener with global scope, so `showToast` is an unresolved identifier → `ReferenceError`. Line 95 throws inside the `try`, line 98 throws again inside the `catch` (uncaught), `finally` (`:100-103`) still restores the button. Net effect: the user clicks "Update Configuration", the row saves (`app/Http/Controllers/ExchangeConnectionController.php:165-176` returns `'Martingale configuration saved.'`), and **nothing is displayed** — success or 422 validation error.

**Reachability:** rendered at `resources/views/exchanges/show.blade.php:87` (`<x-connections.config-form>`), route `exchanges.show` (`routes/web.php:41`), in the non-cTrader branch — i.e. every ompfinex / coinex / nobitex connection.

**Severity: high.** Hunt item #2 (control that renders but does nothing) plus a false code comment.

---

## S6 — "Live Portfolio" + "Last updated: `<time>`" is a single server render with zero refresh

**UI claims:** `resources/views/components/connections/portfolio-panel.blade.php:3` — **"Live Portfolio"**; `resources/views/exchanges/partials/_live_portfolio.blade.php:34` — `<small>Last updated: <span id="portfolio-last-updated">{{ now()->format('H:i:s') }}</span></small>`. Also `:4` — a loading spinner permanently `d-none`.

**Backing code:** `grep -rn "portfolio-last-updated\|portfolio-container\|portfolio-spinner" resources/` returns **only the three definitions themselves** — no JS anywhere polls, refreshes, or ever toggles the spinner. The timestamp is `now()` at Blade render time and never changes; it reads as a live feed heartbeat but is a page-build constant. Balance data comes from one server-side `getWalletBalances()` in `ExchangeConnectionController::show()`.

**Grep:**
```
grep -rn "portfolio-last-updated\|portfolio-container\|portfolio-spinner" resources/
```

**Reachability:** `resources/views/exchanges/show.blade.php:92`, route `exchanges.show` (`routes/web.php:41`).

**Severity: high.** Hunt item #5 + #2 (dead spinner affordance for a refresh that does not exist).

---

## S7 — "Comprehensive Activity Log" records 5 action types, and **never** records a rejected order

**UI claim:** `resources/views/admin/activity-log/index.blade.php:3` and `:6` — **"Comprehensive Activity Log"**; `resources/js/widgets/ActivityLog.vue:49` — "Activity Log" card with a count badge at `:50`.

**Backing code:**
- `grep -rn "ActivityLogger::record(" app/ -A1 | grep -o "'[a-z_]*\.[a-z_]*'" | sort -u` → exactly five: `cycle.configuration_updated`, `cycle.liquidated`, `cycle.paused`, `cycle.resumed`, `order.placed`.
- `app/Trading/OrderExecutor.php:44` routes failures to `logFailure()`, defined at `:89`. `logFailure` (`:93-105`) writes a `PlacedOrder` with `OrderStatus::REJECTED` — and **contains no `ActivityLogger::record` call** (`:79` is the only one, inside `logSuccess`). Rejections are absent from the audit log.
- `RunMartingaleForUserJob.php:51/68/79` broadcast `Running`/`Succeeded`/`Failed` but write **no** `ActivityLog` row — a failed bot run is invisible in the admin audit trail.
- `ActivityLog.vue:32` `const parts = ['pair','side','price','qty','action','symbol','order_id']` omits `cycle_id` and `reason`, which are the keys actually written by `CycleActionsController.php:36-39, 49-52, 66-70, 95-100`. Consequence: a `cycle.liquidated` row renders as literally `pair=BTC-USDT` — **the admin's stated reason for the liquidation is fetched by the API and never displayed**.
- The count badge at `ActivityLog.vue:50` shows `rows.length` against a hard `->limit(100)` at `MonitorApiController.php:45` — presented as a total with no "showing latest 100" disclosure. Same pattern at `CycleMonitor.vue:54` against `->limit(200)` (`CycleApiController.php:21`).

**Grep:**
```
grep -rn "ActivityLogger::record(" app/ -A1
grep -n "ActivityLogger::record" app/Trading/OrderExecutor.php
grep -n "const parts" resources/js/widgets/ActivityLog.vue
```

**Reachability:** `admin.activity-log.index` (`routes/web.php:61`, `can:manage users`).

**Severity: high.**

---

## S8 — The "Rejected Orders" tab is permanently empty; rejections go to a different table

**UI claim:** `resources/views/components/connections/orders-panel.blade.php:10-12` — **"Rejected Orders"** tab (rendered at `resources/views/exchanges/show.blade.php:91`).

**Backing code:**
- `resources/views/exchanges/partials/_rejected_orders_table.blade.php:29` — "No rejected orders found." is the permanent state.
- `app/Http/Controllers/ExchangeConnectionController.php:44` paginates `RejectedOrder` (table `rejected_orders`).
- `app/Trading/OrderExecutor.php:93-105` writes real rejections into **`placed_orders`** with `status = REJECTED`, not `rejected_orders`.
- `grep -rn "RejectedOrder::create" app/ database/seeders/` → **one** hit: `app/Console/Commands/CleanupStaleOrdersCommand.php:50`, writing `response_message = 'Stale cleanup failed: ' . $e->getMessage()` (`:59`). So the tab only ever shows *stale-order-cancellation* exceptions, not exchange rejections.
- `RunPriceEngine` (the only dispatcher of `ExecuteCycleStepJob`) is not scheduled, so even that one writer never runs automatically.

**Grep:**
```
grep -rn "RejectedOrder" app/ --include=*.php
grep -rn "RejectedOrder::create\|rejected_orders" app/ database/seeders/ --include=*.php
```

**Reachability:** `exchanges.show` (`routes/web.php:41`).

**Severity: high.**

---

## S9 — The `Bot Operator` role can open admin pages whose data APIs it can never read (403 on every widget)

**UI:** `resources/views/layouts/admin.blade.php:51` — the **"Strategy"** nav item, gated `@can('manage global strategy')` (`:49`); `:46` "Martingale Runs"; `:37` "Users".

**Backing code:**
- `database/seeders/RolesAndPermissionsSeeder.php:28-29` — `$botOperatorRole->givePermissionTo(['view admin panel', 'manage global strategy']);` — **no `manage users`**.
- `routes/web.php:60` — `admin.strategy.index` gated on `can:manage global strategy` → **Bot Operator gets the page**.
- `routes/web.php:67` — `/admin/api/global-strategy` gated on `can:manage users` → **403**. `GlobalStrategy.vue:19-23` renders `Failed to load strategy: HTTP 403` forever. The only role that can reach the Strategy page can never load it.
- Same shape for `routes/web.php:77` — `Route::get('/martingale-runs', fn () => view('admin.martingale-runs'))` has **no permission middleware** beyond the group `can:view admin panel`, so Bot Operator loads the shell, then `:69` `/admin/api/martingale-runs` (`can:manage users`) → 403. (This route is also the only one in the group that bypasses a controller.)
- Same shape on `admin.dashboard` (`routes/web.php:53-55`, `can:view admin panel` only): `RecentOrders.vue` → `routes/web.php:65` 403; `MartingaleBotStatus.vue` → `routes/web.php:66` 403.
- `grep -rn "403\|Bot Operator" tests/Feature/Admin/` → only `CycleApiTest.php:32` (unauthenticated). The role gap is untested, so unintentional.

**Grep:**
```
grep -rn "manage users\|view admin panel\|manage global strategy" database/seeders/ routes/web.php
```

**Severity: medium-high.** Not a false *claim*, but every one of these surfaces presents a title and a loading state for data that can never arrive for a shipped role.

---

## S10 — Dead Livewire attributes left in the admin chrome (Livewire was purged)

**UI:** `resources/views/layouts/admin.blade.php:33, 37, 40, 43, 46, 51` — every nav link carries `wire:navigate`; `resources/views/admin/users/index.blade.php:34` — the "Monitor & Manage" button carries `wire:navigate`.

**Backing code:** `grep -n "livewire" composer.json` → **zero hits**; `ls vendor/livewire` → *No such file or directory*; `ls config/` → no `livewire.php`. `.brain/SESSION_STATE.md:11` records *"C2 | Livewire purge: composer remove…"*. The attributes are inert (links still hard-navigate), but they assert SPA-style page transitions that no longer exist.

**Grep:**
```
grep -rn "wire:" resources/views/
grep -n "livewire" composer.json
```

**Reachability:** every admin page (`routes/web.php:52-78`).

**Severity: medium.** Cosmetic, but it is the residue of a purge the `.brain` log claims is complete.

---

## S11 — `RecentOrders` status map cannot distinguish a filled order from a live open one

**UI:** `resources/js/widgets/RecentOrders.vue:29-32`
```js
const closed = ['REJECTED', 'CANCELLED', 'EXPIRED'];
return closed.includes(status) ? 'text-bg-danger' : 'text-bg-light border';
```
`:69` — `<span class="badge" :class="statusClass(o.status)">{{ o.status }}</span>`

**Backing code:** `app/Trading/Enums/OrderStatus.php` has **seven** cases: `SUBMITTED`, `ACCEPTED`, `PARTIALLY_FILLED`, `FILLED`, `REJECTED`, `CANCELLED`, `EXPIRED`. `FILLED` — the good terminal state, documented in the enum as *"The order has been completely filled (Terminal State)"* — falls through to the **same neutral `text-bg-light border`** as `SUBMITTED`/`ACCEPTED` (still working). The API already returns the real signal: `app/Http/Controllers/Admin/DashboardApiController.php:34` `'is_closed' => (bool) $order->is_closed` — and `grep -n "is_closed" resources/js/widgets/RecentOrders.vue` → **zero hits**. The widget throws away the correct discriminator in favour of a hand-rolled incomplete map. Hunt item #3.

**Severity: medium.**

---

## S12 — `admin/martingale-runs` route is a bare closure with no permission middleware (inconsistent with all 12 siblings)

**UI:** `resources/views/layouts/admin.blade.php:46` — nav link; `resources/views/admin/martingale-runs.blade.php` — the page.

**Backing code:** `routes/web.php:77` — `Route::get('/martingale-runs', fn () => view('admin.martingale-runs'))->name('martingale.runs');` — no `->middleware('can:manage users')`, unlike `routes/web.php:57-76`. No controller. Data is still gated at `:69`, so this is **not** a data leak — it is an authorization-shape inconsistency that produces the S9 403 page. `grep -n "martingale.runs" routes/web.php`.

**Severity: medium.**

---

## S13 — `admin/cycles/{id}` accepts an unvalidated route string into a `JSON.parse`d attribute

*(Borderline — `CycleDetail.vue` is out of your scope, so I flag only the CycleMonitor half.)*

**UI:** `resources/js/widgets/CycleMonitor.vue:79` — `<a :href="\`/admin/cycles/${c.id}\" …>Open</a>`.

**Backing code:** `app/Http/Controllers/Admin/CycleController.php:15-18` — `show($cycle_id)` has **no type hint, no validation**, and passes the raw route segment into the view as `['cycle_id' => $cycle_id]`. The bootstrap at `resources/js/app.js:40` does `JSON.parse(el.dataset.params ?? '{}')` with **no try/catch**, so one non-numeric `/admin/cycles/<anything>` value throws and kills the entire widget-mount loop for the page. `c.id` is a UUID from `CycleApiController.php:24`, so the button itself is safe — the exposure is the route.

**Severity: low-medium** (adjacent to your CycleDetail audit; noting it so it isn't missed).

---

# Clean surfaces (no defect found)

| Surface | Verdict |
|---|---|
| `CycleMonitor.vue` status map (`:30-41`) | **Clean.** All 7 cases of `app/Trading/Enums/CycleStatus.php` are present; `?? 'text-bg-secondary'` fallback is a real style, not a claim. The "Open" button (`:79`) resolves to a real route. Polls every 10 s. |
| `GlobalStrategy.vue` | **Clean, and a model citizen.** `:36-38` renders a badge driven by `enforced`, which `MonitorApiController.php:35` hardcodes to `false` with the reason inline — the badge literally says *"not enforced by engine"*. This is the honest pattern the other widgets should copy. |
| `MartingaleBotStatus.vue` "ledger not migrated" branch (`:39-41`) | **Clean.** `Schema::hasTable('martingale_runs')` is real, and `database/migrations/2026_09_23_000000_create_martingale_runs_table.php` exists — so the branch is a truthful degradation path, not a permanent lie. |
| `UserMonitor.vue` / `ConnectionMonitor.vue` | **Clean.** Both read exactly the keys `DetailApiController.php:41-54` / `:78-92` return, use real `is_enabled` values, and null-coalesce to `—` / `'unnamed'` rather than a fabricated number. |
| `UserMonitor.vue` / `ConnectionMonitor.vue` blank-state | **`data-params` is valid JSON.** `monitor/show.blade.php:6` renders `data-params='{"user_id": 5}'` → `JSON.parse` at `app.js:40` succeeds. |
| `net` / `filled_volume` null-coalescing | **Clean.** `net` is `NOT NULL` (`create_martingale_runs_table.php:21`), so `(float) $run->net` at `DashboardApiController.php:58` / `MonitorApiController.php:72` can never fabricate a 0-profit. `DashboardApiController.php:30` `'filled_volume' => (float) ($order->filled_volume ?? 0)` is unused by any widget — harmless, but dead. |
| `StubWidget.vue` | **Clean and correctly reachable only as a fallback.** `app.js:39` `registry[name] ?? StubWidget`; `.brain/SESSION_STATE.md:15` records *"registry↔views 1:1 (no StubWidget mounts)"*. Nothing ships a stub today. |
| `layouts/admin.blade.php:75` `window.avestarToast` | Correctly global, but `grep -rn "avestarToast" resources/` → no consumer. Dead helper, no false claim. |
| `admin/strategy/index.blade.php`, `admin/monitor/show.blade.php`, `admin/connections/show.blade.php`, `admin/users/index.blade.php`, `admin/activity-log/index.blade.php` | **Clean** as mounts (aside from the titles covered in S7/S9). All routes resolve; no orphaned component. |
| `resources/views/components/connections/config-form.blade.php:6-9`, `symbol-list-form.blade.php:12`, `summary-panel.blade.php:8-10` | **Clean — the house honesty pattern.** Each carries an explicit banner stating the settings are stored-but-inert, and `summary-panel` discloses the whole-wallet vs. open-order scope mismatch. Good precedent. |
| `admin.blade.php:11` "Live Price Feed" | **Clean** — Centrifugo-backed, and excluded from your scope regardless. |
| `exchanges/show.blade.php:26-29` cTrader "fetch is unavailable" banner | **Clean, deliberately honest.** Gated on `$ctraderFoundationAvailable` (`:23`) and matched exactly by the 422 at `ConnectionAjaxController.php:133-138`. The `/app/Services/CTrader/Proto/` directory genuinely does not exist — the banner is the truth, not a cover story. |
| `exchanges/show.blade.php:12` "Verify Connection" button | **Latent dead control — currently unreachable, so reported as low.** `ConnectionAjaxController.php:94` does `new ProtoOAApplicationAuthReq` from the non-existent `App\Services\CTrader\Proto\` namespace → always a 500 `"Verification failed: Class … not found"`. But the blade gate (`:11`) requires `!is_null($connection->ctrader_account_id)`, which can only be set by `selectCTraderAccount` (`:95-99`), which requires `available_accounts`, which only `FetchCTraderAccountsJob` writes — and that job (`:45`) fatals on the same missing classes. So no user can currently reach the button. It becomes a hard 500 the moment the Proto layer lands without revisiting this view. |
| `dashboard.blade.php:61` "Real API Test", `:65` "Test Connection" | **Clean.** Both hit real adapters (`ExchangeConnectionController.php:133-152`, `:101-131`); the mock case is separately labelled (`:113-116`). |
| `dashboard.blade.php:30` "CoinEx, OMPFinex and Nobitex work without it" | **Consistent with code** — `ExchangeManager.php:17-21` resolves all three independently of cTrader. No finding. |
| `welcome.blade.php:84-85`, `:102-103` | **Clean — already honest.** Both cards carry the explicit *"the martingale bot does not yet read these settings"* disclosure. These are the only two welcome cards that tell the truth; the other two (S1) do not. |

---

# Suggested fix ordering

1. **S1** — either persist orders from `MartingaleBot` or retract the welcome-page audit/cycle-tracking claims. Until this is resolved the product's central promise is not met.
2. **S3** then **S2** — render `source` in both martingale widgets and rename the dashboard card; then wire `MartingaleBotStatus` to the `admin-dashboard` channel that already exists.
3. **S5**, **S6**, **S7**, **S8** — mechanical, self-contained, each provable with a 3-line test.
4. **S4**, **S11**, **S12** — small correctness fixes.
5. **S9**, **S10**, **S13** — schema/chrome hygiene; S9 needs a decision on whether `Bot Operator` should hold `manage users`.
