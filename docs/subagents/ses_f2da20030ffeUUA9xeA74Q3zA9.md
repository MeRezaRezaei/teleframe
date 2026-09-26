# Subagent report `ses_f2da20030ffeUUA9xeA74Q3zA9`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f31c28bd1ffeZf5zKiOzZv0qtc`
- title: G16-W1 live read-only demo (@general subagent)
- started: 2026-09-24T07:42:50Z
- messages: 69
- tokens in/out/reasoning: 94615/44659/0

---

Done. Full summary:

**Feed** (`app/Trading/Funding/LivePublicPriceFeed.php`): `getPrice()` + `getRecentKlines()`, public no-auth only, `Http::timeout(5)`, network failure → null/`[]`.
- CoinEx: `GET https://api.coinex.com/v2/spot/ticker?market=BTCUSDT` → `data[0].last`; `GET https://api.coinex.com/v2/spot/kline?market=BTCUSDT&period=15min&limit=N` → closes
- OMPFinex: `GET https://api.ompfinex.com/v1/market` → matched market's `last_price`; `history` ladder used as the recent-close series (no proven public kline REST endpoint)

**Command**: `--live={coinex|ompfinex}` (+ `--symbol=BTC-USDT`). Default run is byte-identical fixture (fixture test untouched & green). Live: fetches real price + closes → `MockExchangeAdapter::setPriceSeries` (mock execution, gate untouched, no Auth, no orders) → prints `live feed: source=…`, `live price: symbol=… price=…`, `DEMO OK`, records `martingale_runs` (source `live`). Feed unreachable → clear `OFFLINE` warning + fixture fallback, exit 0; invalid source → exit 2.

**Real network** (both reached, prices captured): CoinEx BTC-USDT `84347`; OMPFinex BTC-USDT `84568`.

**Tests** (`tests/Feature/Trading/LiveDemoTest.php`, 8 tests): `--live` prints DEMO OK + faked price; asserts captured feed request has **no Authorization header**; offline fallback → OFFLINE + DEMO OK, exit 0; default run makes zero HTTP calls.

**Verification**: `php -l` clean ×3; `--filter=LiveDemo` → 8 passed (28 assertions); `--filter=Martingale` → fixture green, only pre-existing Redis NOAUTH; full suite → **95 passed, 5 skipped, 7 failed** — failures only accepted pre-existing cTrader ×2 + NOAUTH ×4, no others.

Evidence: `.opencode/wave-output/agent-g16.txt` + status `COMPLETE: agent-g16`.
