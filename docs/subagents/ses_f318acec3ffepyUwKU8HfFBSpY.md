# Subagent report `ses_f318acec3ffepyUwKU8HfFBSpY`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extract G3 from verbatim (@general subagent)
- started: 2026-09-23T13:29:41Z
- messages: 4
- tokens in/out/reasoning: 82390/2243/835

---

All context verified. `app/Trading/Martingale/` is absent, progression math vocabulary has 0 matches in code, `tests/Unit/` has no Trading tests, and `CycleStepCalculator.php:48` is confirmed flat. The highest-leverage next step is the pure, unit-tested doubling progression (enhanced-verbatim §9 G3 → G-3), which is mock-free, Redis-free, and verifiable by a test command.

- [ ] **G3 — True martingale progression math (pure logic, unit-tested)**
  - Verbatim slice: "for the provided exchanges in the app the martingale must work"
  - Reality:
    - Existing sizing is FLAT, not martingale: `CycleStepCalculator.php:48` `$nextVolume = $config->buy_amount;` (`:26` also `expected_volume => $config->buy_amount`) — a fixed-step ladder; `lossStreak`/`loss_streak`/`baseBet`/`base_bet`/`multiplier`/`progression`/`stake` = **0 matches** across `app/` + `tests/`.
    - `app/Trading/Martingale/` doesn't exist; `MartingaleBot` referenced but absent (`RunMartingaleForUserJob.php:9,43`, `AppServiceProvider.php:7,17-25`).
    - G2 baseline: repo boots; 10 pass/7 fail/5 skip — failures are cTrader Proto (out of scope) + Redis NOAUTH (env). No prior test exercises martingale progression; `tests/Unit/` has no Trading coverage.
    - Guardrails per contract §6: no live funds, assume current code wrong, every money-path calc unit-tested before any demo runs.
  - Objective: implement the true doubling progression as standalone pure-logic classes under the new `app/Trading/Martingale/` namespace (e.g. a config DTO + a `MartingaleProgression` state machine): base stake → ×2 after each loss (conservative default factor 2.0) up to a `max_steps`/max-loss cap → reset to base stake on first win; provably recovering Σ losses and yielding net ≥ profit target. Exhaustive Pest/PHPUnit unit tests (loss→loss→win, win-first, cap-exceeded halt) prove the math. No exchange calls, no Redis, no DB writes, no file mutation of cycle/money-path code — existing `CycleStepCalculator` left untouched (superseded later, never trusted now).
  - Success criteria: `./vendor/bin/phpunit tests/Unit/Trading --filter=Martingale` (or equivalent) exits 0 with the new progression tests green — no Redis, no exchange dependency; after N consecutive losses each stake = base × 2ⁿ and a single win yields net ≥ profit target (Σ losses recovered); reset proven — the stake after a win returns to base stake; loss cap proven — exceeding `max_steps` halts and reports instead of scheduling further stakes; ≤4 files added, `git status` shows zero edits outside the new Martingale namespace + its tests; no API keys, `TRADING_LIVE_ENABLED` untouched, zero live-call code.
  - Status: pending. Evidence: —
