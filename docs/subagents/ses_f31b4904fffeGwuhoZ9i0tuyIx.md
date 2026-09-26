# Subagent report `ses_f31b4904fffeGwuhoZ9i0tuyIx`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: Map docs + identify provided exchanges (@general subagent)
- started: 2026-09-23T12:44:05Z
- messages: 13
- tokens in/out/reasoning: 157985/11917/100

---

**EXCHANGES (provided):** CoinEx (HIGH — full martingale blueprints), OMPFinex (HIGH), Nobitex (MEDIUM — config/adapter, thin docs), cTrader (HIGH as configured, but pending M29/prototype); mock=testing. Code authority: `ExchangeManager.php:17-23` (ompfinex, coinex, nobitex, ctrader, mock).

**MARTINGALE SPEC:**
- Day-Zero: floor(starting_money/price); trigger: buy after −`price_decrement%` vs last buy price.
- Sizing: **contradictory** — Reference: same volume each step; strategy.md: double previous.
- Exit: single (per-asset profit≥target) / multi (weighted portfolio) sell; reset→Day Zero after sell.
- Risk limits: none documented (only fatal-error halt, paused_pairs); Drawdown/SafeMode=future.
- Markets: admin-curated `martingale_symbols_lists` (e.g. BTC-USDT); CoinEx spot primary.

**DOCS:** 14 martingale-relevant / 7 feature-future (of 21).

**CONTRADICTIONS:** sizing; cTrader PHP vs PHP+Python (D012); exchange sets differ 4 ways; JSON-config vs relational purity; stale `config/avestar.php` reference; CoinEx has **no testnet**.
