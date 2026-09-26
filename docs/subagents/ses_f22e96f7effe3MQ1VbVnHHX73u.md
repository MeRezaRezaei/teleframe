# Subagent report `ses_f22e96f7effe3MQ1VbVnHHX73u`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f22e9d50cffehq8tv3Bd1Oh7nz`
- title: Map adapter contract and test patterns (@explore subagent)
- started: 2026-09-26T09:40:38Z
- messages: 15
- tokens in/out/reasoning: 31568/3146/634

---

# Findings

**1. Interface** — `app/Trading/Adapters/ExchangeAdapterInterface.php:9-21`. Ten methods; `placeOrder` takes `?string $clientId = null`; `getOrderStatus` needs a `$pair`. All DTO-returning methods return `DataCollection` or `Order`.

**2. DTOs** — `Order.php:10-20` is 8 required + 1 optional `readonly`, so `Order::from()` accepts exactly `id, pair, side, price, amount, executedAmount, status, timestamp, clientId`. Note `status` is a **plain `string`**, not the `OrderStatus` enum (`app/Trading/Enums/OrderStatus.php:5`). `TradeDecision.php:9-17` is non-readonly and snake_cased: `pair, side, price, volume, type, meta=[], client_id=null`.

**3. Adapters** — CoinEx maps inline with `Carbon::createFromTimestampMs`; `cancelOrder` re-resolves the market from `PlacedOrder` and refuses rather than guessing. Ompfinex delegates everything to `OrderResource`, which resolves `marketId` via `fetchMarketIdMap()`. **`CTraderAdapter` is entirely unimplemented** — every method throws, with `getUserInfo()` returning `null` (`:61-64`).

**4. cTrader faking** — Nothing mocks the *transport*. `CTraderAuthServiceTest.php:27-43` is the only `CTraderClient` mock, via Laravel's `$this->mock()` + Mockery, stubbing `connect`/`sendMessage`/`receiveMessage`/`disconnect`. The Feature tests avoid the client entirely: `Http::fake()` for REST, `Queue::fake()` for the fetch job. There is no container `bind()` override and no fake/fixture base class.

**5. Symbol resolution gap** — `ExchangeListing.exchange_market_id` (`ExchangeListing.php:16`) is the generic per-exchange id, populated at `SyncSymbolsCommand.php:73`. But **no cTrader pair→symbolId mapping is persisted anywhere.** `CTraderDataService.php:138-161` builds it in-flight from position `getSymbolId()`s via `ProtoOASymbolByIdReq` and caches 24h; `CTraderPriceFeed.php:142` hardcodes `XAUUSD`→`41`. Also `ctrader_account_id`/`available_accounts` are **absent from `$fillable`** (`ExchangeConnection.php:18-30`), which is why tests use `forceCreate` + raw `DB::table` update.

**6. Config** — `phpunit.xml:11-13` Feature suite; `tests/TestCase.php` is a 10-line empty abstract.

**7. Baseline** — 295 tests, 1209 assertions, **2 pre-existing failures** in `LiquidatedCycleRealizedNetTest` (lines 150, 200), 2 deprecations, 5 skipped.

## Verbatim code

```php
// app/Trading/Adapters/ExchangeAdapterInterface.php:16-19
    public function getOrderStatus(string $orderId, string $pair): Order;
    public function placeOrder(string $pair, string $side, float $price, float $amount, ?string $clientId = null): Order;
    public function modifyOrder(string $orderId, float $newPrice, float $newAmount): Order;
    public function cancelOrder(string $orderId): bool;
```

```php
// app/Exchanges/Ompfinex/Resources/OrderResource.php:107-116
        return Order::from([
            'id' => $data['data']['id'],
            'pair' => $pair,
            'side' => $side,
            'price' => $price,
            'amount' => $amount,
            'executedAmount' => 0.0,
            'status' => 'open',
            'timestamp' => now(),
        ]);
```

```php
// app/Exchanges/CoinEx/CoinExAdapter.php:148-167 (excerpt)
    public function cancelOrder(string $orderId): bool
    {
        $market = PlacedOrder::query()
            ->where('exchange_order_id', $orderId)
            ->whereHas('tradingAccount', fn ($q) => $q->where('exchange_connection_id', $this->connection->id))
            ->latest()
            ->value('trading_pair');

        if (blank($market)) {
            throw new \Exception(
                "Cannot cancel CoinEx order {$orderId}: no local placed order for connection {$this->connection->id}, so the market required by /v2/spot/cancel-order is unknown."
            );
        }
```

```php
// tests/Unit/Services/CTrader/CTraderAuthServiceTest.php:27-35
        $mockClient = $this->mock(CTraderClient::class);
        // @phpstan-ignore-next-line
        $mockClient->shouldReceive('connect')->once()->andReturn(true);
        // @phpstan-ignore-next-line
        $mockClient->shouldReceive('sendMessage')->with(Mockery::type(ProtoOAApplicationAuthReq::class))->once();
        // @phpstan-ignore-next-line
        $mockClient->shouldReceive('receiveMessage')->once()->andReturn(new ProtoOAApplicationAuthRes());
        // @phpstan-ignore-next-line
        $mockClient->shouldReceive('sendMessage')->with(Mockery::type(ProtoOARefreshTokenReq::class))->once();
```

```php
// app/Services/CTrader/CTraderDataService.php:146-157
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($client, $symbolIds) {
            $symbolReq = new ProtoOASymbolByIdReq();
            $symbolReq->setCtidTraderAccountId($this->connection->ctrader_account_id);
            $symbolReq->setSymbolId($symbolIds);
            $client->sendMessage($symbolReq);
            $response = $client->receiveMessage();
            $map = [];
            if ($response instanceof ProtoOASymbolByIdRes) {
                foreach ($response->getSymbol() as $symbol) {
                    $map[$symbol->getSymbolId()] = $symbol->getSymbolName();
```

No files were modified.
