# Subagent report `ses_f2d457addffeLjWmC1O95hKLza`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: G18-W1 runs page guard impl (@general subagent)
- started: 2026-09-24T09:23:54Z
- messages: 23
- tokens in/out/reasoning: 94292/12994/105

---

COMPLETE: agent-g18.

**Files (3, exact region):** `app/Livewire/MartingaleRuns.php` — guard added; `resources/views/livewire/martingale-runs.blade.php` — note branch added; `tests/Feature/Admin/MartingaleRunsGuardTest.php` — new (3 tests, 16 asserts).

**Guard (mirrors family, `Schema::hasTable` per MartingaleBotStatus.php:31):**
```php
$ledgerUnavailable = ! Schema::hasTable('martingale_runs');
'runs' => $ledgerUnavailable ? collect() : MartingaleRun::latestRuns(20, ...)
```
`MartingaleRun.php` untouched.

**Blade:** `@if($ledgerUnavailable)` shows the dashboard card's exact note ("Run ledger not available — run `php artisan migrate`") in one card; both filter dropdown + table skipped inside `@else`, so the unguarded distinct query never executes. Migrated branch byte-identical.

**Proof gathered:**
- `php -l` both PHP files: no syntax errors.
- `--filter=MartingaleRunsGuard`: **3 passed (16 assertions)**; unmigrated→assertOk+note, empty→empty state, seeded→rows.
- `--filter=MartingaleRuns` (incl. command tests): **8 passed (36 assertions)**.
- `--filter=ProdSmoke`: **7 passed (13 assertions)**.
- `martingale:demo`: exit 0, DEMO OK, net=85.4500. `--live=coinex`: exit 0, **REAL price** BTC-USDT=83387 (not OFFLINE).
- Full suite: `Tests: 7 failed, 5 skipped, 108 passed (499 assertions)` — 105 baseline + 3 new; failures only the pre-existing 7 NAMES (Redis NOAUTH CycleCreation×1/CycleExecution×3/CycleUpdate×1 + CTraderAuthServiceTest×2). No new name.
- Contract: `git diff --stat` byte-identical to pre-edit baseline (no tracked contract file touched); `.env:126` TRADING_LIVE_ENABLED=false unchanged; note string introduced only in blade+test (grep proven).

Evidence: `.opencode/wave-output/agent-g18.txt`; status appended.
