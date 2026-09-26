# Subagent report `ses_f30b70871ffew8qVYUPwG2IRbr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30b74d7dffeFecdklrTvZEjEM`
- title: Analyze provider binding contract (@general subagent)
- started: 2026-09-23T17:21:00Z
- messages: 10
- tokens in/out/reasoning: 11809/3186/0

---

**Binding (AppServiceProvider.php:17-25):**
```php
$this->app->when(MartingaleBot::class)
    ->needs(SellDecider::class)
    ->give(function ($app) {
        return new SellDecider(
            $app->make(Strategies\RemovedSymbolStrategy::class),
            $app->make(Strategies\SingleModeStrategy::class),
            $app->make(Strategies\MultiModeStrategy::class)
        );
    });
```

**Job (RunMartingaleForUserJob.php:43-46):** resolves via container `$bot = app(MartingaleBot::class)`, adapter via `new ExchangeManager; $adapter = $manager->resolve($this->exchangeConnection);`, then `$bot->execute($connection, $adapter, $isDryRun)`.

**config/app.php:** no Martingale/adapter bindings; only custom key `trading_live_enabled`.

**Risk (resolved):** `class MartingaleBot` exists NOWHERE under `app/` (only md docs); per MartingaleDemo.php:54 ctor = `(ExchangeAdapterInterface, MartingaleConfig, float)` — `app()` would fail class-resolution itself.

**Interface FQCN:** `App\Trading\Adapters\ExchangeAdapterInterface` (ExchangeAdapterInterface.php:9). No container binding for it; adapters are new'd via `ExchangeManager::resolve()` (ExchangeManager.php:15), never auto-resolved.
