# Subagent report `ses_f316e54c1ffeV8DAySdImmFatF`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extract G5 from verbatim (@general subagent)
- started: 2026-09-23T14:00:48Z
- messages: 6
- tokens in/out/reasoning: 91108/9154/28

---

Verified the gaps against code: `MartingaleBot` still referenced but absent (`RunMartingaleForUserJob.php:9,43`, `AppServiceProvider.php:7,17-25`), `TRADING_LIVE_ENABLED` still config-only (`config/app.php:23`, `.env.example:126`), no `martingale:demo` anywhere in `app/`, fill-advance still commented (`ProcessFilledOrderJob.php:40,43`), price engine still buy-only (`RunPriceEngine.php:167-171`) and Redis-dependent (`:114`). Decision: fold the live-gate into G5 (G5 creates the single execution chokepoint — protecting it now is the protective move), defer the old-ladder fill-advance and RunPriceEngine (not on the demo path; would bloat the wave and pull Redis in).

(A)

- [ ] **G5 — MartingaleBot decision engine + `martingale:demo` on Mock, with live-trade gate enforced**
  - Verbatim slice: "continue until you can run a full martignale as a demo"
  - Reality:
    - `App\Trading\Martingale\MartingaleBot` still does not exist but is instantiated and resolved for every run: `app/Jobs/RunMartingaleForUserJob.php:9,43` (`app(MartingaleBot::class)` → class-not-found fatal), wired at `app/Providers/AppServiceProvider.php:7,17-25`; scheduled `martingale:dispatch` (`routes/console.php:11`) errors the moment it fires.
    - G4 made Mock a complete offline run surface: `setMarketPrice` L40 / `setPriceSeries` L48 / `setAutoFill` L61 / `fillOrder` L68 (reaches FILLED), `getMarketData`/`getTradeHistory`/`getExchangeSymbolDetails` no longer throw; `ExchangeManager::resolve` maps both `mock`+`mock_exchange` to the adapter (`ExchangeManager.php:22-23`); full suite 39 pass/7 fail/5 skip, failure names identical to baseline (cTrader Proto×2 + Redis NOAUTH×5 only).
    - Progression math is green and isolated: `app/Trading/Martingale/MartingaleConfig.php` + `MartingaleProgression.php` (G3, 18 tests/57 assertions exit 0); the demo can consume these DTOs directly — no DB-backed ladder, no Redis.
    - Live gate absent everywhere: `TRADING_LIVE_ENABLED` only in `config/app.php:23` + `.env.example:126`, never enforced in any trading path (grep `app/` = 0) — G5 fits the gate inside `MartingaleBot::execute` (the chokepoint both the job and the demo call), so a non-Mock adapter is refused unless the flag is true.
    - Fill→cycle-advance is commented out (`ProcessFilledOrderJob.php:40,43`) and `RunPriceEngine` is buy-only (`:167-171`, `<=` only) + Redis-coupled (`:114`) — both are OLD flat-ladder machinery (§3: correct, don't trust); the demo loop needs neither (bot decides from in-memory price series, Mock fills deterministically), so both stay DEFERRED to the post-demo production-path goal.
    - Scope guard from `AppServiceProvider.php:8-9,21-23`: `SellDecider`/`Strategies` also don't exist — G5 designs `MartingaleBot` WITHOUT the SellDecider constructor dependency so that conditional binding stays inert and `app(MartingaleBot::class)` resolves cleanly (no provider edit needed).
  - Objective: Write the missing decision engine `App\Trading\Martingale\MartingaleBot` (exchange-agnostic over `ExchangeAdapterInterface`) — reads price from the adapter, enters a buy at the base stake when price falls the configured decrement below the last buy, tracks cumulative position P&L, doubles the stake on each loss via the existing `MartingaleProgression`, sells at the profit target, resets to base, and repeats a fresh cycle — then expose a `martingale:demo` artisan command that runs a full losing-sequence → win → reset → restart cycle entirely on the Mock adapter from an in-memory fixture price series with conservative logged defaults (base stake, multiplier 2.0, `max_steps` cap, modest profit target), prints the visible progression (each stake, the win, the reset), self-asserts the math (stake = base × 2ⁿ after N losses; win proceeds ≥ Σ losses; net ≥ target; post-win stake = base), and exits 0. Fit the live gate in `execute()`: non-Mock adapter + `TRADING_LIVE_ENABLED != true` ⇒ throw a clear error before anything executes. Fills via `MockExchangeAdapter::fillOrder`/`setAutoFill`; no CoinEx/OMPFinex/Nobitex/cTrader code called, no Redis, no DB writes.
  - Success criteria:
    - `php artisan martingale:demo` exits 0 (captured under `.opencode/wave-output/wave-5/`); stdout shows the losing sequence with visibly doubling stakes (base × 2 at steps 1..n), the winning sell, the reset to base, and the fresh cycle restart, plus the conservative defaults (base/multiplier/max_steps/target) logged.
    - Math proven end to end inside the run: after N losses printed stake = base × 2^N; cumulative win proceeds ≥ Σ prior losses; net ≥ profit target; post-win stake = base (reset proven); the script exits non-zero if any assertion fails (fail loudly).
    - Live gate enforced: `MartingaleBot::execute` on a non-Mock adapter throws while `TRADING_LIVE_ENABLED=false`; a unit test proves the gate and proves `app(MartingaleBot::class)` resolves cleanly; `TRADING_LIVE_ENABLED` still `false` only in `.env.example:126`; grep over changed code = zero CoinEx/OMPFinex/Nobitex URLs or http/curl/guzzle calls.
    - `./vendor/bin/phpunit tests/Unit/Trading --filter=Martingale` still exits 0 (18/57); full suite shows no new failure names vs G4 baseline (39/7/5); demo path requires no Redis (no `redis`/`Redis` refs in new code); ≤8 files changed/added with edits confined to `app/Trading/Martingale/`, `app/Console/Commands/`, and new tests.
    - Evidence: independent verifier `.opencode/wave-output/wave-5/g5-verification.md`.
  - Status: pending. Evidence: —
