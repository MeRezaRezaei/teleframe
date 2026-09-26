# Subagent report `ses_f30686f6effeZZ9xxM8Qs64j0H`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: G6 goal extraction proposal (@general subagent)
- started: 2026-09-23T18:46:51Z
- messages: 8
- tokens in/out/reasoning: 84395/14013/0

---

All reads done — no edits performed. Here is the G6 proposal.

---

## G6 next-goal proposal

### Q1 — Verbatim slice served

**Primary: `docs/verbatim.md:9` / `docs/enhanced-verbatim.md` §5 (demo criteria):** *"continue until you can run a full martingale as a demo"* — G5 delivered the **demo command** (`martingale:verify: `MartingaleDemo.php:53`), but the **app's own run path** for that martingale is un-resolvable in production. G6 converts the martingale from "CLI-only demo" into "the app's real dispatch path runs it, safely". **Secondary:** *"for the provided exchanges in the app the martingale must work"* (`verbatim.md:9`) — the dispatch path resolves adapters for provided exchanges; G6 makes that resolution coherent without enabling live funds.

### Q2 — Option analysis against the actual repo

**Verified reality (G5 flag):** `g5-verification.md:63-72` — production `app(MartingaleBot::class)` throws `BindingResolutionException: Target [App\Trading\Adapters\ExchangeAdapterInterface] is not instantiable`. `AppServiceProvider.php:17-25` binds only a legacy `when(MartingaleBot::class)->needs(SellDecider::class)`; the actual constructor (`MartingaleBot.php:15-19`) type-hints only `ExchangeAdapterInterface`, `?MartingaleConfig = null`, `float $decrementPercent = 0.005` — the first is what fails.

**(a) Container binding → Mock — RECOMMENDED, with an important repair to the job.** Binding `ExchangeAdapterInterface::class` → `new MockExchangeAdapter` is clean: `MockExchangeAdapter` has a **no-arg constructor** (`MockExchangeAdapter.php:16`), `config` is *nullable-with-default* so the container injects `null` (never auto-resolves `MartingaleConfig`), and the double gate holds even if someone later rebinds: `MartingaleBot::execute` still throws unless `exchange` is Mock **or** `TRADING_LIVE_ENABLED===true` (`MartingaleBot.php:23-27`). **No risk of accidental live resolution:** every live adapter is built only via `new XxxAdapter($connection)` inside `ExchangeManager::resolve` (`ExchangeManager.php:18-23`), a path that bypasses the container entirely; `ExchangeConnection::adapter()` also goes through `resolve()` (`ExchangeConnection.php:48-53`); `OrderExecutor` receives the adapter as a **method argument** (`OrderExecutor.php:21`), never container-injected. There is **no clean config-driven 'mock' default in `ExchangeManager`**: `resolveByName` demands an `api_key` (`ExchangeManager.php:30-33`) and `config/services.php` has no `mock` key — so the binding must be a literal `new MockExchangeAdapter`, not a resolver call.

**(b) ExchangeManager fallback — do NOT touch.** `resolve()` on an empty/unknown slug **throws** (`ExchangeManager.php:24` `default => throw new \Exception('Unsupported exchange: …')`) and `mock_exchange` is already aliased (`:23`). That throw is the fail-loud behavior guardrail 8 requires; adding a fallback would mask a misconfigured connection. No change.

**(c) Job gating — REQUIRED, early-return silent no-op.** Two hazards in `RunMartingaleForUserJob::handle()` today, independent of the missing binding:
1. `:45` constructs a **live adapter** for an enabled real connection *before* any gate — and the only gate exists *inside* `MartingaleBot::execute`, which is *after* the adapter exists.
2. `:46` calls `$bot->execute($this->exchangeConnection, $adapter, $this->isDryRun)` — **signature mismatch**: the real `execute(string $symbol = 'BTC-USDT')` (`MartingaleBot.php:21`). This is a runtime `TypeError` before the live gate even evaluates, and since it's non-transient (`:88-91`) it marks `allow_execution=false`, rethrows, and the 1-minute schedule (`routes/console.php:11`) churns failures.

**SAFEST failure mode when flag=false:** a **top-of-`handle()` early return** *before any side effect* — before the `broadcast(BotStatusUpdated 'Running')` at `:40`, before `app(MartingaleBot::class)` (`:43`), before `$manager->resolve()` (`:45`). No adapter object, no DB write, no queue failure/backoff, no broadcast noise. Not "throw on purpose" (queues retry ×5 with backoff and disable the connection — the loud failure is **bad** for a scheduled no-op). Belt-and-braces: `martingale:dispatch` can stay unchanged because the job is the chokepoint for schedule **and** ad-hoc dispatch.

**Repair (in the gated path, flag=true only):** keep `$manager->resolve($connection)` for per-connection correctness but construct `new MartingaleBot($adapter, …)` and `execute($symbol)` with a connection-derived symbol (default `'BTC-USDT'`) — the container-injected Mock must **not** be used here (it would be wrong for a live connection). This path is **not executed in G6** (flag stays false, not set in `.env`) — mark it for G8 live integration testing.

### Recommendation — ONE option (caution-first)
Register `ExchangeAdapterInterface::class` → `MockExchangeAdapter` in `AppServiceProvider` **+ job-level early-return gate + minimal execute-call repair**. Rationale: it simultaneously clears the G5 flag (real container resolution, proved without in-test mock), guarantees the scheduled dispatch is inert until explicitly enabled, and preserves fail-loud for genuinely invalid slugs.

### Files that change (≤4)
| File | Change |
|---|---|
| `app/Providers/AppServiceProvider.php` | +1 `bind(ExchangeAdapterInterface::class, fn () => new MockExchangeAdapter)` in `register()` |
| `app/Jobs/RunMartingaleForUserJob.php` | top-of-`handle()` gate `if (config('app.trading_live_enabled') !== true) { return; }` before `:40`; repair `:46` to `new MartingaleBot($adapter, …)->execute($symbol)` |
| `tests/Feature/Trading/MartingaleBotResolveTest.php` | REWRITE — delete in-test `$this->app->instance(...)` (`:28-31`) + blocker note (`:18-25`); prove real provider resolution |
| `tests/Feature/Trading/RunMartingaleForUserJobNoOpTest.php` | NEW — enabled **`coinex`**-slug connection row; `martingale:dispatch` with flag false → exits 0, `martingale_state` unchanged, no adapter/queue side effects |

`routes/console.php`, `config/app.php`, `ExchangeManager.php`, `.env`/`.env.example` — **unchanged** (`config/app.php:23` stays `false`-default; `TRADING_LIVE_ENABLED` NOT set in `.env`).

### Tests that must pass
- `./vendor/bin/phpunit tests/Unit/Trading --filter=Martingale` → 25 tests/164 assertions, exit 0 (unchanged).
- Rewritten resolve test **1/1 — real container resolution, no in-test mock**: `app(ExchangeAdapterInterface::class)` instanceof `MockExchangeAdapter` (then `setMarketPrice('BTC-USDT', 100.0)` + `setAutoFill(true)`), `app(MartingaleBot::class)` instanceof `MartingaleBot`, drive one `execute('BTC-USDT')` iteration → returns array, proves end-to-end composition.
- New job no-op test (1–2).
- Full suite: **no new failure names vs G5** (48 pass/7 error/5 skip — cTrader Proto×2 + Redis NOAUTH×5 only).
- `php artisan martingale:demo` still exit 0 (regression).
- Gates in new/green code: zero Redis refs, zero `https?://`, `TRADING_LIVE_ENABLED` false only at `.env.example:126`, no API keys.

---

### Ready-to-paste G6 entry (`docs/verbatim-goals.md`)

```markdown
- [ ] **G6 — Production-safe MartingaleBot resolution + gated martingale:dispatch run path**
  - Verbatim slice: "continue until you can run a full martingale as a demo"
    (primary; secondary: "for the provided exchanges in the app the martingale
    must work")
  - Reality: G5 delivered `martingale:demo` (exit 0, DEMO OK) but flagged a
    production binding gap (`.opencode/wave-output/wave-5/g5-verification.md:63-72`):
    AppServiceProvider binds NO `ExchangeAdapterInterface` (only a legacy
    `when(MartingaleBot::class)->needs(SellDecider::class)` at
    `app/Providers/AppServiceProvider.php:17-25` that the real bott constructor
    `app/Trading/Martingale/MartingaleBot.php:15-19` does not use) — tinker prod
    boot: "Target [App\Trading\Adapters\ExchangeAdapterInterface] is not
    instantiable while building [...] MartingaleBot". So `app(MartingaleBot::class)`
    at `app/Jobs/RunMartingaleForUserJob.php:43` throws in production.
    Independently, the scheduled `martingale:dispatch`
    (`routes/console.php:11`) is UNSAFE today: the job constructs a live adapter
    for enabled real connections *before* any gate (`RunMartingaleForUserJob.php:45`)
    and its execute call is a signature mismatch —
    `$bot->execute($this->exchangeConnection, $adapter, $isDryRun)` (`:46`) vs
    `MartingaleBot::execute(string $symbol = 'BTC-USDT')` (`MartingaleBot.php:21`)
    → TypeError before the live gate evaluates; non-transient → sets
    `allow_execution=false` + rethrows every minute. `ExchangeManager::resolve`
    throws on unknown slug (`ExchangeManager.php:24`) and has no `mock` key path
    (`config/services.php`, `resolveByName :28-40`).
  - Objective: register a production-safe `ExchangeAdapterInterface` container
    binding → `new MockExchangeAdapter` (no-arg ctor; all live adapters built
    only via `ExchangeManager::resolve` `new`, container bypassed so no
    accidental live resolution; double-gated by `MartingaleBot::execute`'s
    Mock-or-`TRADING_LIVE_ENABLED` gate at `MartingaleBot.php:23-27`); add a
    top-of-`handle()` early-return in `RunMartingaleForUserJob` so a scheduled
    dispatch with `config('app.trading_live_enabled') !== true` is a silent
    no-op (no broadcast, no adapter, no DB write, no queue churn) — THEN repair
    the gated call to the real signature (`new MartingaleBot($adapter, …)->execute($symbol)`,
    unused while flag=false, flagged for G8 live integration). Leave
    `ExchangeManager.php`, `routes/console.php:11`, `config/app.php:23` untouched.
  - Success criteria: `app(MartingaleBot::class)` and
    `app(ExchangeAdapterInterface::class)` resolve in a NEW test with **zero
    in-test container mocking/binding** (rewrite `MartingaleBotResolveTest` after
    deleting its in-test `instance()` at :28-31 and blocker note :18-25; assert
    Mock adapter + bot instances, then drive one real `execute()` iteration);
    `martingale:dispatch` with an enabled real-slug (`coinex`) connection and
    flag=false exits 0 and leaves `martingale_state`/`allow_execution` untouched
    (new job no-op test); `./vendor/bin/phpunit tests/Unit/Trading --filter=Martingale`
    still 25/164 exit 0; full suite no new failure names vs G5 (48 pass/7 error/5
    skip, cTrader Proto×2 + Redis NOAUTH×5); `php artisan martingale:demo` still
    exit 0; ≤4 files changed (AppServiceProvider, RunMartingaleForUserJob, the two
    tests); zero Redis / zero `https?://` in new code; `TRADING_LIVE_ENABLED`
    remains false-by-default (`config/app.php:23`) and NOT set in `.env`
    (`.env.example:126` false only); no API keys. Independent verifier evidence wave-6.
  - Status: PENDING
```

### Ranked G7+ candidates
1. **G7 — Cycle P&L persistence**: persist each run's events/ledger to DB (Mock/sqlite) so realized profit is tracked — directly serves *"so I can start taking profit from it"* (`verbatim.md:9`).
2. **G8 — Real exchange adapter wiring behind the gate**: container/exchange binding becomes `TRADING_LIVE_ENABLED`-driven per connection; extends the now-correct-but-untested job live-path with an integration test (G6's repaired `execute` call becomes exercised here).
3. **G9 — `ProcessFilledOrderJob`/`RunPriceEngine` repairs**: old flat-ladder machinery (`ProcessFilledOrderJob.php:40,43` commented-out recalc; `RunPriceEngine.php:167-171` buy-only `<=` trigger) — only if the DB-backed ladder is to coexist; deferred by design (enhanced-verbatim §9).
4. **G10 — Dispatch UX/ops**: `martingale:dispatch --dry-run` semantics + dead `updateConfig` route + admin enable toggle (`config-form.blade.php:6` → RouteNotFoundException) once a run path actually produces state.

**Why G6 must precede them:** until `app(MartingaleBot::class)` resolves in production and the every-minute `martingale:dispatch` (`routes/console.php:11`) is a verified safe no-op, the app's own run path cannot execute the demo the user asked to "continue until you can run", and any G7/G8 work built atop it would inherit an unresolved container and a job that actively TypeErrors against enabled live connections.
