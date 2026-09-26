# Subagent report `ses_f31b4b575ffeCm2oVz6QEtMbQb`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Map codebase martingale reality (@general subagent)
- started: 2026-09-23T12:43:55Z
- messages: 29
- tokens in/out/reasoning: 211237/15657/3645

---

**Exchanges in code:** CoinEx (REST+HMAC+WS price/order streams; open orders/cancel/modify stubs), Ompfinex (full REST adapter, no WS), Nobitex (REST, no trade history/modify), cTrader (OAuth+socket client, adapter all-stubs, Proto classes missing), Mock.

**Martingale logic:** PARTIAL — fixed-step flat-size ladder in `app/Trading/CycleStepCalculator.php:18-105` + `BreakevenCalculator.php`; referenced `MartingaleBot`/`Martingale/` namespace **does not exist** (refs: `RunMartingaleForUserJob.php:43`, `AppServiceProvider.php:17`). No lossStreak/baseBet/multiplier math anywhere.

**Runnable entry points:** NONE today (`vendor/` missing → artisan fatals). Scheduled: `martingale:dispatch`, `orders:cleanup-stale`, `exchange:sync-symbols`, `trades:reconcile-stuck` (`routes/console.php:11-14`); docker: horizon/reverb/price-engine; 30 artisan cmds; `bin/generate_protobuf.sh`.

**Broken/suspect flags:** 20 (missing classes/columns, dead routes, commented fill-loop, buy-only triggers, fake liquidation, no live-trading gate).
