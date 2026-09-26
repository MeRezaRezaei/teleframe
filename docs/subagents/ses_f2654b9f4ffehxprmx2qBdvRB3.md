# Subagent report `ses_f2654b9f4ffehxprmx2qBdvRB3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Fan-out extractor-1 C3 gap (@general subagent)
- started: 2026-09-25T17:44:35Z
- messages: 17
- tokens in/out/reasoning: 84040/4008/2036

---

Verification complete. Report:

## C3_REAL: **yes** — real, currently open

## C3_EVIDENCE:
- **Only per-run, never aggregate.** `app/Http/Controllers/Admin/DashboardApiController.php:48` — `$latest = MartingaleRun::latestRuns(1)->first();` → payload carries ONE run's `net` (`:58`). `app/Trading/Dashboard/DashboardDataService.php:60-67` is the only other "financial" figure and it is *unrealized* per-connection (`'unrealized_pnl' => $unrealizedPnl`), never realized/cumulative.
- **Zero aggregate code exists.** `grep -rn "MartingaleRun::" app/ --include=*.php | grep -iE "sum|groupBy|total|cumulative"` → **no hits**; `grep -rniE "cumulative|total_profit|net_profit|realized_pnl" app/ resources/` → only `MartingaleBot.php:191/200` (a *within-run* running net) + `MartingaleDemo.php:170` (prints it) + cTrader protobuf enum names. `DetailApiController.php:100-115` returns only `invested_capital`, no P&L.
- **`source` column exists and is populated** — `database/migrations/2026_09_23_000000_create_martingale_runs_table.php`: `$table->string('source');` + `$table->decimal('net', 20, 8);` + `capped`. sqlite: `demo` n=110 Σnet=**+8922.25**, `live` n=93 Σnet=**−140.00**, **naive Σ(net)=8782.25** (5 of the demo rows are `capped=1`). So a split is mechanically supportable and the naive number is a real 4-figure lie.
- **The production cycle engine records NO P&L at all** — `app/Trading/CycleManagerService.php:87-90` `finalizeCycle()` updates only `status`+`completed_at`; `trading_cycles` schema (`2025_09_27_130703_create_entire_trading_schema.php:36-48`) has **no net/profit/realized column** (verified via `PRAGMA table_info`).
- **Split-by-source alone is insufficient** — every `martingale_runs` row is written by `MartingaleRun::record()` whose only callers are `MartingaleDemo.php:73/109/134` (demo/live) and `RunMartingaleForUserJob.php:64` ('job'), all of which run `MartingaleBot`, which **hard-requires the mock adapter**: `app/Trading/Martingale/MartingaleBot.php:23` `if (get_class($this->exchange) !== MockExchangeAdapter::class && ! config('app.trading_live_enabled', false))`. So all 203 rows (incl. `source=live`) are simulated; an aggregate must also disclose "no real orders".

## C3_BLOCKED_BY:
- **Partial.** The martingale-ledger half is unblocked (`source`+`net`+`capped` all present, 203 rows, aggregatable with one `groupBy('source')->sum('net')`).
- The **production-cycle half is blocked on a missing column**: no `net`/`realized_pnl` on `trading_cycles` and `finalizeCycle` writes none → a "cumulative real P&L" covering the G53/G55/G58/C2 engine cannot be computed at all; needs a migration + write in `CycleManagerService.php:87`.

## NEW_GAPS:
1. **Orphaned financial-summary panel with a contract no producer satisfies** — `resources/views/components/admin/cycles/financial-summary-panel.blade.php:1-43` reads `$summary['invested_capital'|'current_value'|'unrealized_pnl'|'unrealized_pnl_percent'|'breakeven_price'|'market_price']`, but `grep -rn "cycles.financial\|admin.cycles\|financial-summary" resources/ app/` = **0 references** and no `app/View/Components/Admin/Cycles/*` class exists; the live producer `DashboardDataService.php:63-69` returns *differently-named* keys (`total_invested_capital`, `unrealized_pnl_percentage`) — wiring it as-is would fatal.
2. **The runs list still hides `source`** — `resources/js/widgets/MartingaleRuns.vue:60-67` headers are Symbol/Stake/Mult./Steps/**Net**/Events/Started with no Source column, although `MonitorApiController.php:75` sends `'source' => $run->source`. G56 restored `source` disclosure on `MartingaleBotStatus` only; the 20-row list renders demo-fixture, live-feed-mock and job rows identically (colour-by-sign at `:76`).
3. **Admin cycle detail shows no P&L at all** — `resources/js/widgets/CycleDetail.vue` (no pnl/net/financial symbols) fed by `DetailApiController.php:105-138`, which returns only `invested_capital` (`:115`); the completed-cycle outcome is invisible on the operator's own cycle page.
