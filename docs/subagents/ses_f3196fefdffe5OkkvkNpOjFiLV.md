# Subagent report `ses_f3196fefdffe5OkkvkNpOjFiLV`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T13:16:23Z
- messages: 3
- tokens in/out/reasoning: 30614/865/2971

---

- [ ] **G2 — Bootstrap runnable baseline (composer install + one captured test-suite run)**
  - Verbatim slice: "continue until you can run a full martingale as a demo"
  - Reality: `vendor/` absent — `php artisan` fatals on `vendor/autoload.php` (`artisan:10`); nothing artisan-based runs until `composer install` (`.opencode/wave-output/wave-1/codebase-reality.md:92`). 11 trading/exchange test files exist but all bootstrap `vendor/autoload.php` (`phpunit.xml`) and none exercises a martingale loop or `MartingaleBot` (`codebase-reality.md:104-121`). Known post-boot fatal: `App\Trading\Martingale\MartingaleBot` referenced but nonexistent (`app/Jobs/RunMartingaleForUserJob.php:9,43`, `app/Providers/AppServiceProvider.php:7-9,17-25`), so scheduled `martingale:dispatch` (`routes/console.php:11`) will error every run. Known pre-existing test hazard: tests and `TestCycleCommand.php:47` use slug `mock_exchange` while the resolver matches only `mock` (`app/Exchanges/ExchangeManager.php:22`). PHP/dependency version blockers are unknown until install runs — surfacing them early is the contract's own §9 G2 (`docs/enhanced-verbatim.md:194`). DONE gate itself begins with "Not DONE until: (1) `composer install` completes" (`docs/enhanced-verbatim.md:131`).
  - Objective: Make the repository runnable and capture one honest baseline — nothing more. Run `composer install` so `vendor/autoload.php` exists, confirm `php artisan` boots, then execute the existing suite exactly once (`composer test` = `migrate:fresh --seed` + `artisan test`, `composer.json:66-70`, sqlite `:memory:`) and capture the full output under `.opencode/wave-output/wave-2/`. Classify every failure as pre-existing (missing `MartingaleBot`, `mock`/`mock_exchange` slug mismatch, missing schema columns) vs bootstrap-induced (PHP/dependency version) and record it for the following goals; fix only what bootstrap itself strictly requires. No martingale logic, no adapter changes, no credential wiring, no live exchange calls — Mock/sqlite only, per enhanced-verbatim §6. At most 4 deliverable files (lockfile only if the resolver changed it, plus captured baseline/status evidence).
  - Success criteria: `composer install` exits 0 and `vendor/autoload.php` exists; `php artisan list` exits 0; `composer test` runs to completion (no mid-run fatal) with full output captured in `.opencode/wave-output/wave-2/`; a baseline pass/fail count with each failure classified pre-existing vs bootstrap-induced, and the two known blockers (`MartingaleBot` missing, slug mismatch) confirmed present or absent by name; no API keys read/stored, no live exchange HTTP calls, `TRADING_LIVE_ENABLED` untouched, zero money-path code modified; ≤4 files changed or added.
  - Status: pending. Evidence: —
