# Subagent report `ses_f26b8811bffePk4LWLFJ8k3YsE`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extractor 2: find next goal (@general subagent)
- started: 2026-09-25T15:55:36Z
- messages: 20
- tokens in/out/reasoning: 88664/6815/9232

---

Verification complete. Here is the verdict.

---

# VERDICT — candidate goal

**`candidate_title`**
G55 — "Live Bot Status" card presents Mock-adapter fixture money as a real green outcome: restore the G17/G30/G37 honesty contract the Vue rewrite dropped (`source` + `capped` disclosed, simulated qualifier on the `net`, liveness reconciled with the card's own "Live" title)

---

**`verified_reality`**

The newest ledger row the live dashboard renders is a **Mock-exchange-adapter fixture run**, and the card prints its number as real money in real time.

1. The data is simulated. `app/Console/Commands/MartingaleDemo.php:32` — `private const FIXTURE = [100.0, 99.4, 98.8, 98.2, 97.6, 101.6, 99.0];` (hardcoded), `:47-48` `MockExchangeAdapter::reset(); … setAutoFill(true)`, `:67` `setPriceSeries(self::SYMBOL, self::FIXTURE)`. Read-only probe of the dev ledger: `source=demo n=109`, `source=live n=93`; newest row `id=202 BTC-USDT net=85.45 capped=0 source=demo`. Even `source='live'` executes on the mock adapter — `MartingaleDemo.php:24` "…while execution remains on the mock adapter."

2. The API returns the discriminator; the widget discards it.
   - `app/Http/Controllers/Admin/DashboardApiController.php:61` → `'source' => $latest->source`
   - `:59` → `'capped' => (bool) $latest->capped`
   - `grep -rn "source" resources/js/widgets/` → **0 hits**
   - `grep -rn "capped" resources/js/` → **0 hits**

3. The card is titled "Live" and the money figure is rendered unqualified.
   - `resources/views/admin/dashboard.blade.php:28` — `<h5 …> Live Bot Status</h5>`
   - `resources/js/widgets/MartingaleBotStatus.vue:49-52` — `<dt>Net outcome</dt><dd :class="data.latest.net >= 0 ? 'text-success' : 'text-danger'">{{ data.latest.net }}</dd>` — green, bare, no qualifier
   - `grep -rni "simulat" resources/js/` → **0 hits**, while the CLI carries the disclosure at `MartingaleDemo.php:151` "execution mode: simulated on the mock adapter — no real orders are placed" (G37).

4. The "Live" claim is false on a second axis — no refresh. `MartingaleBotStatus.vue:29` `onMounted(load)` (one-shot); siblings poll: `RecentOrders.vue:36` and `CycleMonitor.vue:45` both `setInterval(load, 10000)`. G17 delivered `wire:poll.10s` (deleted component docblock: "Polls via wire:poll.10s").

5. It is a **regression with an exact commit**, not a pre-existing gap. `git show c8473bd^:resources/views/livewire/admin/martingale-bot-status.blade.php` → `:26 {{ $latest->source }}` badge, `:29-30 @if ($latest->capped) … capped badge`. `git show c8473bd^:app/Livewire/Admin/CycleDetail.php` → `:35` the G33 honest toast. `git show c8473bd^:resources/views/exchanges/partials/_placed_orders_table.blade.php:27` the G31 "Simulated" badge. Commit **`c8473bd` "feat(frontend): purge Livewire, install Vue+Vite SPA shell"** deleted all of it. `43b430b` then added the Vue widget. `git show c8473bd^:app/Livewire/Admin/MartingaleBotStatus.php:18` — "real row -> source + symbol + net + cycles + capped badge + timestamps".

6. The same loss on the sibling ledger surface: `app/Http/Controllers/Admin/MonitorApiController.php:75` returns `source`; `resources/js/widgets/MartingaleRuns.vue` renders `net` green/red and never the source. Violates the ledger-family parity ruling recorded at G18 ("record() / CLI / dashboard card / runs page all degrade honestly").

7. Zero test coverage of the discriminator on this surface. `grep -rn "latest.source" tests/` → **0 hits**; `source` is only pinned as *stored* data (`MartingaleRunsCommandTest.php:103,120`, `MartingaleRunRecorderTest.php:53,94`), never as a rendered/returned one. `DashboardApiTest.php:65-68` asserts `ledger_available`/`has_run`/`latest.symbol`/`latest.net` — it does not assert `source`.

8. Reachable by every admin: `routes/web.php:53-55` `admin.dashboard` (`can:view admin panel`) → `dashboard.blade.php:31` `<div data-vue-widget="MartingaleBotStatus">`; and `routes/web.php:77` `admin.martingale.runs`. Deployed bundle confirms it is the live artifact: `grep -o "Liquidation reason (required)" public/build/assets/app-DBYEmxBt.js` hits, `grep -c "imulat" public/build/assets/app-DBYEmxBt.js` → **0**.

9. Not covered by any existing goal. G17/G30/G37 are scoped to the Livewire-era files (`app/Livewire/…`, `livewire/admin/…`) that no longer exist. G49 (`SESSION_STATE C6`) records only "honest enforced=false for strategy" and "invested_capital from real open BUY orders" — **no honesty carry-forward for the martingale surfaces**. `MVP_CHECKLIST_TRACKER.md:6` claims "11 widgets render real ajax data, not stubs ✔" — true of plumbing, silent on the simulation label. Fresh baseline confirmed: `php8.5 vendor/bin/phpunit --no-coverage` → `Tests: 202, Assertions: 807, Errors: 2, Skipped: 5, Risky: 2` (2 = pre-existing cTrader Proto NAMEs).

---

**`verbatim_slice`**
`.brain/VERBATIM.md:41` (Block 2, production directive) — "the app must be ready for production both back and front with the best practices and demo testing its only two day you are working i dont think one can make this in two day even ai its a one month job to be able to sell it"
`.brain/VERBATIM.md:29` (Block 1, caution mandate) — "…and its a high risk thing its money and you must act as causoion and portective as posisble and continue until you can run a full martignale as a demo…"

---

**`objective`**
Honesty labels only, zero backend change (the API already returns everything needed). In `resources/js/widgets/MartingaleBotStatus.vue` and `resources/js/widgets/MartingaleRuns.vue`: bind the already-returned `source` (and `capped`) and render the `net` under a mandatory honest qualifier — a `source='demo'` row is a Mock-adapter fixture outcome, and a `source='live'` row is real prices on a mock adapter, so neither may appear as a bare green money figure (G30 marker / G31 badge house style). Additionally disclose staleness honestly, because the bot is a silent no-op while `TRADING_LIVE_ENABLED=false` (`RunMartingaleForUserJob.php:43-45`) so a stale row otherwise reads as current state. Finally reconcile the card's own "Live" title with its behavior: restore 10s polling (G17 precedent, already the house pattern in `RecentOrders.vue:36` / `CycleMonitor.vue:45`) or drop the word — decided and quoted, never both. NO wiring of any bot path, NO bot/gate/feed change, NO migration, NO model change, NO controller change, no keys/orders/Authorization content.

---

**`success_criteria`**
1. **NEW deterministic test** (no rand/fake/network): seeded `MartingaleRun{source:'demo', net:85.45, capped:false}` → `GET /admin/api/bot-status` 200 with `latest.source === 'demo'` **and** `latest.capped` present in the payload (pins the discriminator so no future backend change can drop it again); seeded `source:'job'` row asserts the widget-visible discriminator differs.
2. **Widget honesty proof** (house precedent = G54's grep-acceptance, since there is no JS test runner): `grep -rn "source" resources/js/widgets/MartingaleBotStatus.vue resources/js/widgets/MartingaleRuns.vue` ⇒ ≥1 hit each (currently **0**); `grep -rni "simulat" resources/js/` ⇒ ≥1 hit (currently **0**); a `source='demo'` net renders **only** with the simulated qualifier — no bare unlabeled money figure remains in either template.
3. **Liveness reconciled, one way only**: either `setInterval` polling present in `MartingaleBotStatus.vue` matching the `RecentOrders.vue:36` / `CycleMonitor.vue:45` 10s house pattern, or the "Live" title removed — the diff shows exactly one, and the choice is quoted in the audit note.
4. `npm run build` clean (vite, no TS errors); the new bundle is the one served.
5. **Zero backend change**: `git diff app/Http app/Trading app/Jobs app/Models database/` = **0 bytes** (the API already returns `source`/`capped`); no migration, no seed, no `.env` edit.
6. **Regression**: `php8.5 vendor/bin/phpunit --no-coverage` ⇒ `202 passed / 0 failures / 2 errors` with the failure NAMEs exactly the 2 pre-existing `CTraderAuthServiceTest` cTrader-Proto ones, 5 skipped / 2 risky / 807 assertions, **0 new**; `php artisan martingale:demo` exit 0 "DEMO OK" unchanged.
7. **Flags + live proof**: `TRADING_LIVE_ENABLED=false` in `.env`, `.env.example`, `config/app.php:23`; Reverb keys empty; deploy EXIT:0 and `https://myavestar.ir` /admin 200 with the card rendering the simulated marker against the existing newest row (`id=202, net=85.45, source='demo'`) — marker quoted from the live render; append-only note in `docs/production-audit.md` + `.brain` ledger; ≤4 files (2 `.vue` + 1 new test + optional note).

---

**`priority_rank`**
**1 — higher than the cTrader Proto candidate.** The Proto chunk (recorded deferred, `verbatim-coverage.md:26`) is a build/deploy-reproducibility defect: a fresh clone+deploy cannot generate the Proto classes. This finding is on the **live money surface at myavestar.ir**: every admin's primary dashboard prints a Mock-adapter fixture result (+85.45) as a green real outcome under a heading that says "Live", with the API handing the widget the exact discriminator (`source`) and the widget discarding it. Under the verbatim's own caution mandate it is the more urgent of the two, and it is a **regression of three already-verified honesty goals** (G17 liveness+disclosure, G30 fabricated-figures marker, G37 simulation disclosure) — doctrine drift on the shipped surface, not a missing-but-unknown feature.

---

*Runner-up found, deliberately NOT proposed here (same commit `c8473bd`, reported for the record):* `resources/js/widgets/CycleDetail.vue:51` `actionOk.value = \`Done — status: ${res.data.status ?? 'ok'}\`` renders a green "Done — status: PAUSED_BY_ADMIN" for a Pause that halts nothing — `grep -rn "PAUSED_BY_ADMIN" app/` = one writer (`CycleManagerService.php:79`), **zero** execution-path readers, and G33's honest toast string exists **nowhere** on disk (`grep -rn "enforcement is not yet implemented"` → 0 hits repo-wide). Same commit also orphaned G31's "Simulated" badge: `CycleDetail.vue:164-176` renders the `FORCE_SELL` fill written by `CycleManagerService::liquidateCycle` (`$simulatedSellPrice = …breakeven * 0.98`, `status = OrderStatus::FILLED`) with no badge and no disclosure (`grep -n "simulat" resources/js/widgets/CycleDetail.vue` → 0 hits); the Liquidate button carries only a "Liquidation reason (required)" placeholder. Equal severity in the caution class — recommend it as the immediate follow-on goal once this one lands.
