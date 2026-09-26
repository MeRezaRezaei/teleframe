# Subagent report `ses_f22e9808bffeKAZ67tIpa55QHv`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22e9d50cffehq8tv3Bd1Oh7nz`
- title: Extract cTrader proto shapes (@explore subagent)
- started: 2026-09-26T09:40:34Z
- messages: 12
- tokens in/out/reasoning: 61815/4796/995

---

All verification complete. Here is the report.

---

## Report

**Proto source confirmed.** `bin/generate_protobuf.sh:25` sets `PROTO_SRC_DIR="app/Services/CTrader/ProtoSources"` and `bin/generate_protobuf.sh:73` compiles `${PROTO_SRC_DIR}/*.proto` — a non-recursive glob, so the **top-level** copies are authoritative. The `conversion-from-two-to-three-stable/` and `spotware-ctrader-openapi-proto-messages-main/` subdirectories are dead weight for the build.

**Generated PHP matches the proto exactly.** Every field docblock in the generated classes (`Generated from protobuf field <code>…</code>`) mirrors the proto type and number 1:1. All 24 `ProtoOANewOrderReq` setters exist; `ProtoOACancelOrderReq` has exactly 3.

**Four of your premises are wrong:**

1. **`ProtoOANewOrderRes` does not exist.** Zero matches repo-wide (all four proto copies, all generated PHP, GPBMetadata). cTrader OpenAPI has no new-order response — the result arrives via `ProtoOAExecutionEvent` (`OpenApiMessages.proto:79-90`, field 5 `ProtoOAOrder order`).
2. **`ProtoOACancelOrderRes` does not exist.** Same, zero matches. Cancellation outcome arrives via `ProtoOAExecutionEvent` field 4/5 and `ProtoOAExecutionType ORDER_CANCELLED = 5` (`OpenApiModelMessages.proto:363`).
3. **`ProtoOAOATradeSide` does not exist.** The enum is `ProtoOATradeSide` (`OpenApiModelMessages.proto:267`).
4. **There is no `setQuantity`.** The field is `volume` (int64), so the setter is `setVolume` — `ProtoOANewOrderReq.php:269`. Likewise **`ProtoOASymbol` has no `symbolName`**; it only has `symbolId` (`OpenApiModelMessages.proto:110`). `symbolName` exists solely in `ProtoOALightSymbol` (`OpenApiModelMessages.proto:153`, setter at `ProtoOALightSymbol.php:106`).

Also note: `ProtoOAOrder` has **no field 5** — numbering jumps `orderStatus = 4` → `expirationTimestamp = 6` (`OpenApiModelMessages.proto:337-338`).

---

## Verbatim message definitions

### `ProtoOANewOrderReq` — `app/Services/CTrader/ProtoSources/OpenApiMessages.proto:54-78`

```proto
message ProtoOANewOrderReq {
    ProtoOAPayloadType payloadType = 1;
    int64 ctidTraderAccountId = 2;
    int64 symbolId = 3;
    ProtoOAOrderType orderType = 4;
    ProtoOATradeSide tradeSide = 5;
    int64 volume = 6;
    double limitPrice = 7;
    double stopPrice = 8;
    ProtoOATimeInForce timeInForce = 9;
    int64 expirationTimestamp = 10;
    double stopLoss = 11;
    double takeProfit = 12;
    string comment = 13;
    double baseSlippagePrice = 14;
    int32 slippageInPoints = 15;
    string label = 16;
    int64 positionId = 17;
    string clientOrderId = 18;
    int64 relativeStopLoss = 19;
    int64 relativeTakeProfit = 20;
    bool guaranteedStopLoss = 21;
    bool trailingStopLoss = 22;
    ProtoOAOrderTriggerMethod stopTriggerMethod = 23;
}
```

### `ProtoOANewOrderRes` — **DOES NOT EXIST**

### `ProtoOACancelOrderReq` — `app/Services/CTrader/ProtoSources/OpenApiMessages.proto:91-95`

```proto
message ProtoOACancelOrderReq {
    ProtoOAPayloadType payloadType = 1;
    int64 ctidTraderAccountId = 2;
    int64 orderId = 3;
}
```

### `ProtoOACancelOrderRes` — **DOES NOT EXIST**

### `ProtoOAOrderDetailsReq` — `app/Services/CTrader/ProtoSources/OpenApiMessages.proto:486-490`

```proto
message ProtoOAOrderDetailsReq {
    ProtoOAPayloadType payloadType = 1;
    int64 ctidTraderAccountId = 2;
    int64 orderId = 3;
}
```

### `ProtoOAOrderDetailsRes` — `app/Services/CTrader/ProtoSources/OpenApiMessages.proto:491-496`

```proto
message ProtoOAOrderDetailsRes {
    ProtoOAPayloadType payloadType = 1;
    int64 ctidTraderAccountId = 2;
    ProtoOAOrder order = 3;
    repeated ProtoOADeal deal = 4;
}
```

### `ProtoOAOrder` — `app/Services/CTrader/ProtoSources/OpenApiModelMessages.proto:333-357`

```proto
message ProtoOAOrder {
    int64 orderId = 1;
    ProtoOATradeData tradeData = 2;
    ProtoOAOrderType orderType = 3;
    ProtoOAOrderStatus orderStatus = 4;
    int64 expirationTimestamp = 6;
    double executionPrice = 7;
    int64 executedVolume = 8;
    int64 utcLastUpdateTimestamp = 9;
    double baseSlippagePrice = 10;
    int64 slippageInPoints = 11;
    bool closingOrder = 12;
    double limitPrice = 13;
    double stopPrice = 14;
    double stopLoss = 15;
    double takeProfit = 16;
    string clientOrderId = 17;
    ProtoOATimeInForce timeInForce = 18;
    int64 positionId = 19;
    int64 relativeStopLoss = 20;
    int64 relativeTakeProfit = 21;
    bool isStopOut = 22;
    bool trailingStopLoss = 23;
    ProtoOAOrderTriggerMethod stopTriggerMethod = 24;
}
```

### `ProtoOATradeData` — `app/Services/CTrader/ProtoSources/OpenApiModelMessages.proto:322-332`

```proto
message ProtoOATradeData {
    int64 symbolId = 1;
    int64 volume = 2;
    ProtoOATradeSide tradeSide = 3;
    int64 openTimestamp = 4;
    string label = 5;
    bool guaranteedStopLoss = 6;
    string comment = 7;
    string measurementUnits = 8;
    uint64 closeTimestamp = 9;
}
```

### Enums — `app/Services/CTrader/ProtoSources/OpenApiModelMessages.proto:267-288`

```proto
enum ProtoOATradeSide {
    TRADE_SIDE_UNKNOWN = 0;
    BUY = 1;
    SELL = 2;
}
enum ProtoOAOrderType {
    ORDER_TYPE_UNKNOWN = 0;
    MARKET = 1;
    LIMIT = 2;
    STOP = 3;
    STOP_LOSS_TAKE_PROFIT = 4;
    MARKET_RANGE = 5;
    STOP_LIMIT = 6;
}
enum ProtoOATimeInForce {
    TIME_IN_FORCE_UNKNOWN = 0;
    GOOD_TILL_DATE = 1;
    GOOD_TILL_CANCEL = 2;
    IMMEDIATE_OR_CANCEL = 3;
    FILL_OR_KILL = 4;
    MARKET_ON_OPEN = 5;
}
```

Generated consts match: `ProtoOATradeSide.php:17,21,25`; `ProtoOAOrderType.php:17,21,25,29,33,37,41`; `ProtoOATimeInForce.php:17,21,25,29,33,37`.

### `ProtoOASymbol` — `app/Services/CTrader/ProtoSources/OpenApiModelMessages.proto:109-150`

Relevant to your question, `symbolName` is **absent**; only `symbolId`:

```proto
message ProtoOASymbol {
    int64 symbolId = 1;
    int32 digits = 2;
    int32 pipPosition = 3;
    bool enableShortSelling = 4;
    bool guaranteedStopLoss = 5;
    ProtoOADayOfWeek swapRollover3Days = 6;
    double swapLong = 7;
    double swapShort = 8;
    int64 maxVolume = 9;
    int64 minVolume = 10;
    int64 stepVolume = 11;
    uint64 maxExposure = 12;
    repeated ProtoOAInterval schedule = 13;
    int64 commission = 14 [deprecated = true];
    ProtoOACommissionType commissionType = 15;
    uint32 slDistance = 16;
    uint32 tpDistance = 17;
    uint32 gslDistance = 18;
    int64 gslCharge = 19;
    ProtoOASymbolDistanceType distanceSetIn = 20;
    int64 minCommission = 21 [deprecated = true];
    ProtoOAMinCommissionType minCommissionType = 22;
    string minCommissionAsset = 23;
    int64 rolloverCommission = 24;
    int32 skipRolloverDays = 25;
    string scheduleTimeZone = 26;
    ProtoOATradingMode tradingMode = 27;
    ProtoOADayOfWeek rolloverCommission3Days = 28;
    ProtoOASwapCalculationType swapCalculationType = 29;
    int64 lotSize = 30;
    int64 preciseTradingCommissionRate = 31;
    int64 preciseMinCommission = 32;
    repeated ProtoOAHoliday holiday = 33;
    int32 pnlConversionFeeRate = 34;
    int64 leverageId = 35;
    int32 swapPeriod = 36;
    int32 swapTime = 37;
    int32 skipSWAPPeriods = 38;
    bool chargeSwapAtWeekends = 39;
    string measurementUnits = 40;
}
```

`ProtoOASymbol.php` has 40 getters and **0** occurrences of `symbolName` (confirmed by grep count). Name resolution must go through `ProtoOASymbolByIdRes` (`OpenApiMessages.proto:162-167`, returns `repeated ProtoOASymbol`) paired against a `ProtoOALightSymbol` name map, or the `ProtoOASymbolChangedEvent` / symbol-list messages.

### `ProtoOAErrorRes` — `app/Services/CTrader/ProtoSources/OpenApiMessages.proto:30-37`

```proto
message ProtoOAErrorRes {
    ProtoOAPayloadType payloadType = 1;
    int64 ctidTraderAccountId = 2;
    string errorCode = 3;
    string description = 4;
    int64 maintenanceEndTimestamp = 5;
    uint64 retryAfter = 6;
}
```

Generated getters/setters confirmed at `ProtoOAErrorRes.php:64,74,86,96,108,118,130,140,152,162,174,184`.

---

## Setter inventory (generated PHP)

**`ProtoOANewOrderReq`** (`app/Services/CTrader/Proto/ProtoOANewOrderReq.php`) — 24 setters:

`setPayloadType`:159, `setCtidTraderAccountId`:181, `setSymbolId`:203, `setOrderType`:225, `setTradeSide`:247, `setVolume`:269, `setLimitPrice`:291, `setStopPrice`:313, `setTimeInForce`:335, `setExpirationTimestamp`:357, `setStopLoss`:379, `setTakeProfit`:401, `setComment`:423, `setBaseSlippagePrice`:445, `setSlippageInPoints`:467, `setLabel`:489, `setPositionId`:511, `setClientOrderId`:533, `setRelativeStopLoss`:555, `setRelativeTakeProfit`:577, `setGuaranteedStopLoss`:599, `setTrailingStopLoss`:621, `setStopTriggerMethod`:643

Matching getters exist at identical line offsets minus 10 (e.g. `getSymbolId`:193, `getClientOrderId`:523).

**`ProtoOACancelOrderReq`** (`app/Services/CTrader/Proto/ProtoOACancelOrderReq.php`) — 3 setters:

`setPayloadType`:59, `setCtidTraderAccountId`:81, `setOrderId`:103

---

**No files were modified.** All operations were read-only (`ls`, `grep`, `read`).
