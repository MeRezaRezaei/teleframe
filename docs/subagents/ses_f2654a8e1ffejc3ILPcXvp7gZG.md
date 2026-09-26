# Subagent report `ses_f2654a8e1ffejc3ILPcXvp7gZG`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Fan-out extractor-3 best-next PITA (@general subagent)
- started: 2026-09-25T17:44:39Z
- messages: 17
- tokens in/out/reasoning: 27368/4320/4734

---

Evidence complete. Report:

## BEST_NEXT

**TITLE:** Wire the scheduler runtime — the declared schedule has never once fired.

**WHY:** The app declares 4 recurring jobs and has **zero** invokers. `php artisan schedule:list` proves the framework knows all four and computes their next-due times — but nothing ever calls `schedule:run`:

```
*    *   * * *  php artisan martingale:dispatch          Next Due: 17 seconds from now
0    */6 * * *  php artisan orders:cleanup-stale         Next Due: 13 minutes from now
*    *   * * *  php artisan exchange:sync-symbols ompfinex
*/15 *   * * *  php artisan trades:reconcile-stuck
```

These are the *protective* half of "high risk, it's money… act as cautious and protective as possible" (Block 1). `ReconcileStuckTradesCommand.php:58` is the **only** recovery path for a filled-but-unprocessed order (`ProcessFilledOrderJob::dispatch`) — an order that fills and never reconciles is a stalled martingale ladder and unreconciled money. `CleanupStaleOrdersCommand.php:19-20` cancels orphaned open orders on the exchange. Neither has ever run.

**PROOF (file:line):**
- `routes/console.php:11-14` — the 4 events (registered; `schedule:list` confirms)
- `deploy/avestar-deploy.sh:95-99` — installs **only** `temporal-worker.service`; no timer install
- `grep -rn "schedule:run\|crontab" deploy/ bin/ docs/ .github/` → **0 hits**
- `find . -name "*.timer"` → **0 files** (only `deploy/temporal-worker.service` exists)
- `bootstrap/app.php:24` — `withExceptions(...)->create()`, no `withSchedule`
- `.brain/ENVIRONMENT_BASELINE.md:3-20` — the *verified* live service inventory (avestar-worker, temporal-worker, nginx, haproxy, fpm, redis, mysql) **omits any scheduler**
- `crontab -l` (local) → only an unrelated metrics entry
- `.brain/{SESSION_STATE,BACKLOG,ROADMAP,MVP_CHECKLIST_TRACKER}.md` → **0** mentions of cron/schedule/heartbeat: this gap has never been extracted before

**SCOPE:** S/M, ~4 files — `deploy/avestar-scheduler.service` (oneshot) + `deploy/avestar-scheduler.timer`, install step in `avestar-deploy.sh` mirroring :95-99, new `tests/Feature/ScheduleWiringTest.php` asserting the 4 events via `Schedule::events()` (server-free proof), brain note.

**SAFETY (does not cross D-005):** `app/Jobs/RunMartingaleForUserJob.php:43` — first statement of `handle()` is `if (config('app.trading_live_enabled') !== true) return;`. So `martingale:dispatch` firing dispatches jobs that **silently no-op**. `config/app.php:23` stays `false`. Enabling the scheduler cannot place a real order. Also worth folding in: none of the 4 events have `withoutOverlapping()` — `RunMartingaleForUserJob` is dedup-protected via `ShouldBeUnique` (:21), but the price/sync commands are not.

## ALTERNATIVES
1. **C3 aggregate P&L split by source** — real truth gap, but the lie is *already disclosed*: `DashboardDataService.php:60-61` computes whole-wallet `unrealized_pnl`, and G31-G34 relabeled the panel "Indicative P/L — not position-level accounting". Additive analytics, not a safety mechanism.
2. **Harden the schedule's overlap guards** — no `withoutOverlapping()` on any of the 4; cheap but strictly a subset of BEST_NEXT. Fold it in.

## C3_CORROBORATION
**Does not point to C3 as best-next — points elsewhere.** C3 is correctly rated P3 by two prior rounds and I do not override it. But C3's own risk is *contained* by an already-shipped honest label, whereas the scheduler is an **unmitigated, unrecorded, never-exercised** gap in the protective layer itself. Risk/truth/money ordering puts the scheduler first; C3 remains the correct follow-on.

## BLOCKED_BY
**none.** Pure infra, no live orders, no sign-off, no billing. Live-gate verified intact by read. (G50/G51 not re-reported.)

**Negative findings (areas 3 & 4 are clean):** no TODO/FIXME/hardcoded fixtures in the 11 Vue widgets; `StubWidget.vue` is an honest, border-warning migration card, not faked data; `GlobalStrategy.vue:7` explicitly refuses fake save UI. All 5 skips + 2 risky are legitimate environment gates (`ext-grpc` not loaded, exchange API keys unset) — **none hide a defect**. Separately noted, not my goal: `deploy/avestar-deploy.sh:81` does `systemctl restart avestar-worker` but **no `avestar-worker.service` file exists in the repo** (only `temporal-worker.service`) — same class of gap, verify on-box.

No files were modified.
