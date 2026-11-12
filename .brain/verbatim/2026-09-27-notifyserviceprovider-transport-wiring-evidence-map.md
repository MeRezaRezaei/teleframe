You are an L1 agent (level 1). You own ONE narrow read-only mission and must NOT re-plan it, widen scope, or dispatch subagents.

# Repo
/home/me/Documents/projects/teleframe (PHP / Laravel package, single git repo).
Target commit for reference: 4190089a4c98efa86d201ac9da29345a17ebfc2d. Current HEAD should be 16bcc62e63bdd1ec9ec11b9aec4974eb6141006d.

# MISSION (read-only)
Produce a complete, line-precise evidence map of PRODUCTION TRANSPORT WIRING in
/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php

Read the ENTIRE file (it is longer than 420 lines — keep reading until EOF). Use bounded commands only, e.g.:
  timeout -k 5 30 sed -n '1,200p' /home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php | nl -ba -v1
Continue with subsequent ranges until you reach EOF. NEVER use a command without `timeout -k 5 <secs>`.

# ABSOLUTE CONSTRAINTS
- READ-ONLY. Do NOT edit, create, delete, move, or write any file. Do NOT run git commands that mutate
  (no add/commit/checkout/reset/stash/clean). Read-only git (rev-parse, diff, log, show) is allowed.
- Do NOT run tests, composer, artisan, or any project command.
- If a command exits 124 (timeout), REPORT it as a named failure. Do NOT silently retry in a loop.
- Stay strictly inside NotifyServiceProvider.php. Do not open other src files unless a line's meaning is
  impossible to determine, and if you do, name the file and the reason.

# WHAT TO EXTRACT (this is the deliverable)
1. Full ordered list of every `register()`-time binding, in registration order, with exact line numbers:
   - singleton/bind/instance calls, their keys, their concrete classes.
2. Every `use` import at the top (lines ~10-40) with line numbers.
3. Every class constant / private const / public const with its exact string value and line number.
4. The complete `registerQueue($config)` implementation: every branch, every container key it reads/writes,
   what it binds, the fallback, and the line numbers.
5. The complete `registerTransport($config)` implementation: EVERY branch and every container
   `make()`/`resolve()`/`singleton()` call it performs, in order, with line numbers.
6. The complete bodies of every private helper method that `registerTransport` (or registerQueue) calls,
   with line numbers.
7. For EACH transport mode string the config can produce (e.g. 'auto', 'bot', 'user', 'premium',
   'direct', 'sync', anything else) — the exact conditional that selects it, the literal compared
   against, and the line number.
8. UNKNOWN transport value behaviour: what happens when `$config['transport']` matches none of the known
   branches. Quote the exact lines. State whether it throws, silently defaults, or falls through.
9. Degradation/fallback behaviour: every path where transport selection degrades to another transport,
   with the exact condition, line numbers, and whether a warning/log is emitted (quote the log call).
10. PREMIUM wiring: how the premium probe is used, what key is bound, what lazy-closure is registered,
    and exactly what the closure returns / whether it dials the network.
11. USER-SCOPE wiring: how `USER_SCOPE_KEY` and `UserScopeTransport` are registered, what the closure
    resolves at registration time vs at first use, and the peer-resolver / uploader precedence.
12. LAZINESS evidence: for every binding registered as a closure, quote the closure and state precisely
    what is constructed eagerly (at register time) versus deferred (on first resolution). Specifically
    determine whether constructing the provider performs any network dial, file I/O, or heavy work.
13. Any `config(...)`, `app(...)`, `resolve(...)`, `env(...)` or global-state read that happens eagerly.
14. PHPStan/phpdoc-relevant type declarations on the transport methods (param/return types) with line numbers.

# OUTPUT FORMAT (return exactly this, no extra prose)
## Constants
- `line N` — `NAME = 'value'`

## Imports
- `line N` — `use A\B\C;`

## register() order
- `line N` — what is bound, to what, with which key

## registerQueue
- `line N` — <what happens, verbatim where it matters>

## registerTransport branches
- `line N` — <condition, verbatim> → <what it binds/makes>

## Helpers
- `line N` — <method name + what it does>

## Unknown transport value
<exact quoted lines + verdict: throws / silently defaults / falls through>

## Degradation paths
- `line N` — <condition> → <fallback>, warns? yes/no

## Premium wiring
## User-scope wiring
## Laziness
## Eager work at construction
## Method signatures

Every substantive claim MUST carry a `file:line` reference. Quote verbatim (exact source text) for
every conditional, every log call, and every closure body. Do not paraphrase code. Do not invent lines —
if you did not read a line, say so.

I'll read the file in bounded ranges until EOF.

## Constants
- `NotifyServiceProvider.php:78` — `public const QUEUE_REPORT_KEY = 'teleclient.notify.queue.report'`
- `NotifyServiceProvider.php:98` — `public const PREMIUM_TRANSPORT_KEY = 'teleclient.notify.premium.transport'`
- `NotifyServiceProvider.php:118` — `public const USER_SCOPE_KEY = 'teleclient.notify.user_scope'`
- `NotifyServiceProvider.php:128` — `public const USER_PEER_RESOLVER_KEY = 'teleclient.notify.user_scope.peer'`
- `NotifyServiceProvider.php:138` — `public const USER_UPLOADER_KEY = 'teleclient.notify.user_scope.uploader'`

Only property (not const): `NotifyServiceProvider.php:141` — `private bool $warned = false;` (the one-shot warning latch).

## Imports
- `7` — `use Illuminate\Contracts\Config\Repository;`
- `8` — `use Illuminate\Contracts\Debug\ExceptionHandler;`
- `9` — `use Illuminate\Support\ServiceProvider;`
- `10` — `use MeRezaRezaei\Teleframe\Bot\Services\BotClient;`
- `11` — `use MeRezaRezaei\Teleframe\Laravel\Notify\ExceptionReporter;`
- `12` — `use MeRezaRezaei\Teleframe\Laravel\Notify\LaravelQueueNotificationQueue;`
- `13` — `use MeRezaRezaei\Teleframe\Laravel\Services\TeleframeClient;`
- `14` — `use MeRezaRezaei\Teleframe\Notify\AmqpNotificationQueue;`
- `15` — `use MeRezaRezaei\Teleframe\Notify\BotApiTransport;`
- `16` — `use MeRezaRezaei\Teleframe\Notify\CapabilityCheck;`
- `17` — `use MeRezaRezaei\Teleframe\Notify\CapabilityTable;`
- `18` — `use MeRezaRezaei\Teleframe\Notify\DialogPeerResolver;`
- `19` — `use MeRezaRezaei\Teleframe\Notify\FacadeSupport;` — **UNUSED**: no code reference; appears only in the class docblock prose at `:49` (`facade accessor binding (FacadeSupport::SERVICE_KEY)`), while the actual binding uses `NotifyCommand::SERVICE_KEY` at `:243`.
- `20` — `use MeRezaRezaei\Teleframe\Notify\HtmlAttachment;`
- `21` — `use MeRezaRezaei\Teleframe\Notify\LazyUserScope;`
- `22` — `use MeRezaRezaei\Teleframe\Notify\Level;`
- `23` — `use MeRezaRezaei\Teleframe\Notify\MessageSegmenter;`
- `24` — `use MeRezaRezaei\Teleframe\Notify\MtProtoDocumentUploader;`
- `25` — `use MeRezaRezaei\Teleframe\Notify\NotificationJob;`
- `26` — `use MeRezaRezaei\Teleframe\Notify\NotificationQueueContract;`
- `27` — `use MeRezaRezaei\Teleframe\Notify\NotificationSender;`
- `28` — `use MeRezaRezaei\Teleframe\Notify\NotificationTransportContract;`
- `29` — `use MeRezaRezaei\Teleframe\Notify\NotifyCommand;`
- `30` — `use MeRezaRezaei\Teleframe\Notify\NotifyService;`
- `31` — `use MeRezaRezaei\Teleframe\Notify\PremiumProbe;`
- `32` — `use MeRezaRezaei\Teleframe\Notify\SyncNotificationQueue;`
- `33` — `use MeRezaRezaei\Teleframe\Notify\Topic;`
- `34` — `use MeRezaRezaei\Teleframe\Notify\UserScopeTransport;`
- `35` — `use MeRezaRezaei\Teleframe\Store\Schedules\NullSchedulePublisher;`
- `36` — `use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;`
- `37` — `use MeRezaRezaei\Teleframe\Store\Schedules\TemporalClientResolver;`
- `38` — `use MeRezaRezaei\Teleframe\Store\Schedules\TemporalScheduleClient;`
- `39` — `use MeRezaRezaei\Teleframe\Store\Schedules\TemporalSchedulePublisher;`
- `40` — `use Psr\Log\LoggerInterface;`
- `41` — `use Psr\Log\NullLogger;`
- `42` — `use Psr\SimpleCache\CacheInterface;`
- `43` — `use RuntimeException;`
- `44` — `use Throwable;`

## register() order
`register()` spans `143-312`. Registration order, every binding:

- `:145` — `$this->mergeConfigFrom(__DIR__.'/config/notify.php', 'teleframe.notify');` — config merge (namespace `teleframe.notify`), **eager, does file I/O**.
- `:147` — `$config = $this->app->make('config');` — **eager container resolve**, result captured into `$config` and `use`d by three later closures (`:193`, `:243`, `:567`).
- `:149` — `$this->registerQueue($config);` → binds `NotifyCommand::QUEUE_KEY` (see registerQueue below). The key's literal value lives on `NotifyCommand`, not in this file; I did not open `NotifyCommand` (the constant's value is not needed to describe this wiring).
- `:151` — `$this->registerTransport($config);` → binds `NotificationTransportContract::class` (see registerTransport below).
- `:160` — `$this->app->singleton(ExceptionReporter::class, fn (): ExceptionReporter => new ExceptionReporter(enabled: (bool) ($config->get('teleframe.notify.exceptions.enabled') ?? false), sink: $this->exceptionSink(), logger: $this->app->bound(LoggerInterface::class) ? $this->app->make(LoggerInterface::class) : new NullLogger,));` — singleton, closure, return type `ExceptionReporter`.
- `:170` — `$this->app->singleton(PremiumProbe::class, fn ($app): PremiumProbe => new PremiumProbe(call: $app->make(self::PREMIUM_TRANSPORT_KEY), ttlSeconds: (int) ($app->make('config')->get('teleframe.notify.premium_probe.ttl_seconds') ?? 60), logger: $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : new NullLogger,));` — singleton, closure, return type `PremiumProbe`. Reads key `teleclient.notify.premium_probe.ttl_seconds`.
- `:193` — `$this->app->singleton(NotifyCommand::SCHEDULES_KEY, static function ($app) use ($config): SchedulePublisher { ... });` — schedule publisher seam; branches at `:196` `'null'` → `new NullSchedulePublisher`, `:200` `'temporal'` → `new TemporalSchedulePublisher(...)` (resolver precedence `:206-208` `TemporalClientResolver`, client precedence `:210-212` `TemporalScheduleClient` then `$resolver->resolve($dsn)`, `taskQueue: 'default'` literal at `:222`), and unknown driver **throws** at `:226-228`.
- `:239` — `$this->app->bind(BotClient::class, static fn ($app): BotClient => new BotClient((string) ($app->make('config')->get('teleframe.bot_token') ?? ''),));` — note **`bind`, not singleton**; reason given at `:231-238` (ctor requires `string $botToken`).
- `:243` — `$this->app->singleton(NotifyCommand::SERVICE_KEY, static function ($app) use ($config): NotifyService { ... });` — the `NotifyService` facade target. Closure body: `$defaultChat` `:244`; `Topic::defaults()` `:252` merged with `teleframe.notify.topics` rows `:253-265`; `new CapabilityTable` merged with `teleframe.notify.capabilities` `:268`; `MessageSegmenter(new HtmlAttachment, …)` `:280-283` with `sys_get_temp_dir()` fallback `:282`; `premiumUserId` from `teleframe.notify.premium_probe.user_id` `:291`; `new NotifyService(...)` `:293-310` with `queue: $app->make(NotifyCommand::QUEUE_KEY)` `:297`, `sender: $app->make(NotificationSender::class)` `:298`, `budgets: self::psr16($app)` `:308`, `enforceBudgets` from `teleframe.notify.budgets.enforce` `:309`.

`boot()` (`:314-327`): `$this->reportHostExceptions();` `:316`; then only `if ($this->app->runningInConsole())` `:318` → `publishes([__DIR__.'/config/notify.php' => config_path('teleframe/notify.php')], 'teleframe-notify-config')` `:319-321` and `commands([NotifyCommand::class])` `:323-325`.

## registerQueue
- `:565` — `private function registerQueue(Repository $config): void`
- `:567` — `$this->app->bind(NotifyCommand::QUEUE_KEY, function ($app) use ($config): NotificationQueueContract {` — **`bind`, not singleton**, so the body re-runs on every resolve of the queue key.
- `:568` — `$configured = strtolower(trim((string) ($config->get('teleframe.notify.queue') ?? 'auto')));` — config key `teleframe.notify.queue`, default literal `'auto'`, normalized `strtolower`+`trim`.
- `:569` — `$resolved = $this->resolveDriver($app, $config, $configured);`
- `:573` — `$this->app->instance(self::QUEUE_REPORT_KEY, $resolved['report']);` — the only write of `teleclient.notify.queue.report`; re-instanced on every queue resolve.
- `:575` — `return $resolved['driver'];`

So `registerQueue` itself writes exactly one container key (`NotifyCommand::QUEUE_KEY`), reads `teleframe.notify.queue`, and (indirectly, at resolve time) writes `QUEUE_REPORT_KEY`. Its only helper is `resolveDriver` (`:605`).

### resolveDriver (`:605-647`) — every branch
- `:607` — `if ($configured === '' || $configured === 'auto') {`
  - `:608` — `$laravel = $this->laravelDriver($app, $config);`
  - `:609` — `if ($laravel['driver'] instanceof NotificationQueueContract) {` → return `report('auto', 'laravel', …)` `:612`
  - `:616` — `if ($this->amqpUsable($config)) {` → `return $this->amqp($app, $config, 'auto', 'auto selected ext-amqp (extension loaded, a broker host is configured)');` `:617`
  - `:620` — `return $this->fallback($app, $config, $laravel['reason']);`
- `:623` — `if ($configured === 'laravel') {` → `$this->laravelDriver($app, $config, required: true)` `:624`, return `report('laravel','laravel',…)` `:631`
- `:635` — `if ($configured === 'amqp') {` → `return $this->amqp($app, $config, 'amqp', 'amqp requested explicitly');` `:636`
- `:639` — `if ($configured === 'sync') {` → `'driver' => $this->sync($app)`, `'report' => $this->report('sync', 'sync', null, null, 'inline opt-in: teleframe.notify.queue=sync')` `:640-643`
- `:646` — `throw new RuntimeException("unknown notify queue driver \"{$configured}\" — expected auto|laravel|amqp|sync.");`

Queue modes recognized: `''`, `auto`, `laravel`, `amqp`, `sync`. **No `direct`, `user`, `premium` queue mode exists** — those strings throw.

## registerTransport branches
`registerTransport` spans `:489-532`; the *entire* body is one `singleton` on `NotificationTransportContract::class`.

- `:491` — `$this->app->singleton(NotificationTransportContract::class, function ($app) use ($config): NotificationTransportContract {` — return type `NotificationTransportContract`.
- `:492` — `$driver = strtolower(trim((string) ($config->get('teleframe.notify.transport') ?? 'bot')));` — config key `teleframe.notify.transport`, default literal `'bot'`, `strtolower`+`trim`.
- `:494` — `if ($driver === '' || $driver === 'bot') {` → `:495` `return new BotApiTransport($app->make(BotClient::class));` — the single `make()` on this branch resolves the `BotClient` binding registered at `:239` (empty-token `BotClient` when `teleframe.bot_token` is unset).
- `:498` — `if ($driver !== 'user_scope') {` → `:499` `throw new RuntimeException("unknown notify transport \"{$driver}\" — expected bot|user_scope.");`
- `:502` — `$logger = $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : null;` (note: `null` here, not `new NullLogger`).
- `:503` — `$scopeResolver = $this->userScopeResolver($app);` — helper body at `:544-563`.
- `:511` — `if ($scopeResolver === null) {` → `:512` `return new UserScopeTransport(logger: $logger);` — **unconfigured transport, every other seam withheld**; comment `:505-510` states the first send throws.
- `:515` — `$scope = new LazyUserScope($scopeResolver, $logger);` — constructed at transport-resolve time (cheap wrapper, does not resolve the scope).
- `:517-530` — `return new UserScopeTransport(` with named args:
  - `scopeResolver: static fn (): object => $scope->scope(),` `:518`
  - `peerResolver:` `:519` `$app->bound(self::USER_PEER_RESOLVER_KEY) ? $app->make(self::USER_PEER_RESOLVER_KEY) : new DialogPeerResolver($scope, dialogLimit: (int) ($config->get('teleframe.notify.user_scope.dialog_limit') ?? 200), logger: $logger),` `:519-525`
  - `uploader:` `:526` `$app->bound(self::USER_UPLOADER_KEY) ? $app->make(self::USER_UPLOADER_KEY) : new MtProtoDocumentUploader($scope, logger: $logger),` `:526-528`
  - `logger: $logger,` `:529`

Container `make()`/`bound()` calls inside this closure, in order: `BotClient::class` (`:495`, bot branch only) · `LoggerInterface::class` (`:502`, `:519`, `:526` — via `bound` guards) · `USER_PEER_RESOLVER_KEY` (`:520`) · `USER_UPLOADER_KEY` (`:527`) · plus whatever `userScopeResolver` does (`:547`, `:559`). Config reads: `teleframe.notify.transport` (`:492`), `teleframe.notify.user_scope.dialog_limit` (`:523`).

## Helpers
- `:336` — `private static function psr16(mixed $app): ?CacheInterface` — `:338` `if (! $app->bound(CacheInterface::class)) { return null; }`; `:343` `$cache = $app->make(CacheInterface::class);` inside `try`; `:344-346` `catch (Throwable) { return null; }`; `:348` `return $cache instanceof CacheInterface ? $cache : null;`. Called once, from `:308`.
- `:369` — `private function exceptionSink(): \Closure` — `:371-372` captures `$this->app` and `$app->make('config')` **eagerly, at call time** (which is register-time, since `:162` invokes it inside the ExceptionReporter binding argument list). Returns the closure `:374-404`: `:377` reads `teleframe.notify.exceptions.topic`; `:379` `if ($topic !== '') {` → `log(Level::fromPsr3((string) ($config->get('teleframe.notify.exceptions.level') ?? 'error')), $payload['message'], $context + ['exception_class'=>…, 'code'=>…, 'at'=>…], $topic)` `:380-393`; `:398` else → `report($title, ['Exception'=>…, 'Message'=>…, 'Code'=>…, 'Location'=>…], $context)`. Returns `void`, never the raw `Throwable` (docblock `:367`).
- `:427` — `private function reportHostExceptions(): void` — `:430` `if (! $this->app->bound(ExceptionHandler::class)) { return; }`; `:434` `$reporter = $this->app->make(ExceptionReporter::class);`; `:436` `if (! $reporter->enabled()) { return; }`; `:442` `if (! method_exists($handler, 'reportable')) { return; }`; `:446-448` `$handler->reportable(static function (Throwable $e) use ($reporter): void { $reporter->report($e); });`; `:449-454` `catch (Throwable) { }` — silent by design.
- `:489` — `private function registerTransport(Repository $config): void` (see above).
- `:544` — `private function userScopeResolver(mixed $app): ?callable` — `:546` `if ($app->bound(self::USER_SCOPE_KEY)) {` → `:547` `$seam = $app->make(self::USER_SCOPE_KEY);` → `:549-553` `if (! is_callable($seam)) { throw new RuntimeException(self::USER_SCOPE_KEY.' must bind a callable(): object returning an MTProto user scope.'); }` → `:555` `return $seam;`; `:558` `if ($app->bound(TeleframeClient::class)) { return static fn (): object => $app->make(TeleframeClient::class)->user(); }`; `:562` `return null;`. Docblock `:542` `@return (callable(): object)|null`.
- `:565` — `private function registerQueue(Repository $config): void` (see above).
- `:605` — `private function resolveDriver(mixed $app, Repository $config, string $configured): array` (see above).
- `:657` — `private function sync(mixed $app): SyncNotificationQueue` — `:659-663` `return new SyncNotificationQueue(static function (NotificationJob $job) use ($app): void { $app->make(NotifyCommand::SERVICE_KEY)->handle($job); });` — the service↔queue cycle is broken by the *lazy* `make` inside the job closure.
- `:673` — `private function laravelDriver(mixed $app, Repository $config, bool $required = false): array` — `:675` `teleframe.notify.queue_connection`; `:676` `$connection = $named !== '' ? $named : (string) ($config->get('queue.default') ?? 'sync');`; `:677` `$driver = (string) ($config->get("queue.connections.{$connection}.driver") ?? 'sync');`; `:678` `$queue = (string) ($config->get('teleframe.notify.queue_name') ?? LaravelQueueNotificationQueue::QUEUE);`; `:680-682` `if (! $app->bound('queue')) { return $this->laravelUnavailable($required, 'the host app has no queue service (illuminate/queue is not registered)'); }`; `:684-689` `if ($driver === '' || $driver === 'sync') { return $this->laravelUnavailable($required, "queue connection \"{$connection}\" is sync (set QUEUE_CONNECTION=database/redis/sqs, or teleframe.notify.queue_connection)"); }`; `:691-695` success array with `new LaravelQueueNotificationQueue($app->make('queue'), $connection, $queue)`.
- `:701` — `private function laravelUnavailable(bool $required, string $reason): array` — `:703-708` `if ($required) { throw new RuntimeException('teleframe.notify.queue=laravel selected but '.$reason.' — point teleframe.notify.queue_connection at an async connection, or use queue=auto.'); }`; `:710` `return ['driver' => null, 'connection' => null, 'reason' => $reason];`
- `:722` — `private function amqp(mixed $app, Repository $config, string $configured, string $reason): array` — `:724-729` `if (! class_exists('AMQPConnection')) { throw new RuntimeException('teleframe.notify.queue=amqp selected but ext-amqp is not loaded — install ext-amqp, or use queue=laravel (the host queue) / queue=auto.'); }`; `:731-737` `$options` from `teleframe.notify.amqp.{host,port,vhost,user,password}` (defaults `127.0.0.1`, `5672`, `'/'`, `guest`, `guest`); `:739-823` `new AmqpNotificationQueue(function () use ($options): object { … })` — the ext-amqp adapter factory body (`new \AMQPConnection($options)` `:740`, `$connection->connect()` `:741`, exchange `:743-747`, queue `:749-753`, dead-letter queue `:760-764`, anonymous class `:766-822` with `publish` `:773`, `publishDead` `:792`, `get` `:802`, `ack` `:816`). Note `$app` is captured but **unused** in this method's body.
- `:839` — `private function fallback(mixed $app, Repository $config, string $why): array` — `:841` `$fallback = strtolower(trim((string) ($config->get('teleframe.notify.queue_fallback') ?? 'sync')));`; `:843-849` `'throw'` → RuntimeException; `:851-853` `if ($fallback !== 'sync') { throw new RuntimeException("unknown notify queue fallback \"{$fallback}\" — expected sync|throw."); }`; `:855-861` `warnOnce(...)`; `:863-866` returns `['driver' => $this->sync($app), 'report' => $this->report('auto', 'sync', null, null, 'no async transport ('.$why.') — inline fallback, warned once')]`.
- `:875` — `private function amqpUsable(Repository $config): bool` — `:877-879` `if (! class_exists('AMQPConnection') || ! class_exists('AMQPChannel') || ! class_exists('AMQPQueue')) { return false; }`; `:881` `$host = trim((string) ($config->get('teleframe.notify.amqp.host') ?? ''));`; `:883` `return $host !== '' && $host !== '127.0.0.1' && $host !== 'localhost';`
- `:893` — `private function report(string $configured, string $resolved, ?NotificationQueueContract $driver, ?string $connection, string $reason): array` — returns `:895-903` `['configured','resolved','async' => $driver?->isAsync() ?? false, 'reason','connection','queue' => $resolved === 'laravel' ? LaravelQueueNotificationQueue::QUEUE : null, 'dead_letter' => $driver?->deadLetterName() ?? SyncNotificationQueue::DEAD_LETTER]`.
- `:911` — `private function warnOnce(mixed $app, string $message): void` — `:913-916` `if ($this->warned) { return; } $this->warned = true;`; `:918` `$logger = $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : new NullLogger;`; `:919` **`$logger->warning($message);`** — the only log call in the whole file.

## Unknown transport value
Verbatim, `NotifyServiceProvider.php:492` and `:498-500`:

```php
$driver = strtolower(trim((string) ($config->get('teleframe.notify.transport') ?? 'bot')));
…
if ($driver !== 'user_scope') {
    throw new RuntimeException("unknown notify transport \"{$driver}\" — expected bot|user_scope.");
}
```

**Verdict: THROWS**, at transport-*resolve* time (inside the `:491` singleton closure), not at register time. Every non-`''`/non-`bot`/non-`user_scope` value — including `'auto'`, `'user'`, `'premium'`, `'direct'`, `'sync'`, `'premium'` — reaches `:499` and throws. Docblock `:486-487` states the intent: "An unknown driver is a `RuntimeException` at resolve time, the same posture the queue driver takes: a typo must not read as a fallback."

## Degradation paths
Transport (`teleframe.notify.transport`):
- `:511` — `$scopeResolver === null` → `return new UserScopeTransport(logger: $logger);` (`:512`) — degrades to an UNCONFIGURED transport (no peerResolver, no uploader, no scopeResolver). Warns? **NO** — no log call; the failure is deferred to the first send. Comment `:505-510`: "No scope can be produced → build the transport UNCONFIGURED. Its first send throws \"no MTProto user scope bound\"".
- `:519-525` / `:526-528` — host-bound `USER_PEER_RESOLVER_KEY` / `USER_UPLOADER_KEY` win verbatim, else shipped `DialogPeerResolver` / `MtProtoDocumentUploader` are used. This is override precedence, not degradation. Warns? **NO**.
- `:546-556` — `USER_SCOPE_KEY` bound but not callable → `:550-552` **THROWS** `RuntimeException` (no degradation).
- `:558-560` → `:562` — no `USER_SCOPE_KEY` but `TeleframeClient::class` bound → falls back to `fn (): object => $app->make(TeleframeClient::class)->user()`. Warns? **NO**.

Queue (`teleframe.notify.queue`):
- `:609`/`:616`/`:620` — under `'auto'`: async Laravel queue → AMQP (if `amqpUsable`) → `:620` `fallback(...)`. Degrades to inline sync.
- `:620` → `:839` `fallback` → `:855-861` `$this->warnOnce($app, 'teleframe notify: no async queue transport found, so notifications are being sent INLINE in the caller\'s process ({$why}). Every log line now costs a blocking Telegram round-trip on the host\'s request. Fix: set QUEUE_CONNECTION=database (a table, not a broker) or point teleframe.notify.queue_connection at an async connection; teleframe.notify.queue_fallback=throw turns this into a hard error instead.');` — **WARNS: YES**, emitted at `:919` `$logger->warning($message);`, latched once per provider instance by `:916 $this->warned = true;`. Report records it at `:865` `'no async transport ('.$why.') — inline fallback, warned once'`.
- `:843-849` — same no-async-transport condition but `teleframe.notify.queue_fallback === 'throw'` → **THROWS** instead of degrading.
- `:851-853` — unknown `queue_fallback` value → **THROWS** `"unknown notify queue fallback \"{$fallback}\" — expected sync|throw."`
- `:646` — unknown `queue` value → **THROWS** `"unknown notify queue driver \"{$configured}\" — expected auto|laravel|amqp|sync."`
- `:681`/`:685` — Laravel-queue unusable: with `required: true` (only from `queue=laravel`, `:624`) `:704-707` **THROWS**; under `auto` (`required: false`) it returns `['driver' => null, …]` and `auto` continues to AMQP then `fallback`. No log on the intermediate step; the `fallback` warning is the only one.
- Schedule seam `:196`/`:200`/`:226` — `'null'` and `'temporal'` branch, anything else **THROWS** at `:226-228`. Explicitly *refuses* to degrade to `NullSchedulePublisher` (docblock `:185-187`).

## Premium wiring
- Seam constant `:98` — `PREMIUM_TRANSPORT_KEY = 'teleclient.notify.premium.transport'`. **This provider never binds it.** It only *reads* it: `:304` `$app->bound(self::PREMIUM_TRANSPORT_KEY)` and `:171` `$app->make(self::PREMIUM_TRANSPORT_KEY)`. The host-supplied example closure is documented at `:94-96`:
  ```php
  $this->app->bind(NotifyServiceProvider::PREMIUM_TRANSPORT_KEY, fn () =>
      fn (string $method, array $params): array =>
          app(TeleframeClient::class)->user()->mtproto->call($method, $params));
  ```
  Rationale docblock `:81-92`: `users.getFullUser` is MTProto, a bot token cannot call it, so a probe wired to a `BotClient` could only ever answer `unknown`.
- Key bound: **`PremiumProbe::class`**, singleton, `:170-174`. Lazy closure body verbatim:
  ```php
  $this->app->singleton(PremiumProbe::class, fn ($app): PremiumProbe => new PremiumProbe(
      call: $app->make(self::PREMIUM_TRANSPORT_KEY),
      ttlSeconds: (int) ($app->make('config')->get('teleframe.notify.premium_probe.ttl_seconds') ?? 60),
      logger: $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : new NullLogger,
  ));
  ```
  It resolves the dialer; **it does not dial**. The `call:` argument is the host's callable, handed over uninvoked — network I/O happens inside the probe's own use of it, not here.
- Gate on use — `:304-306`:
  ```php
  premiumProbe: ($premiumUserId > 0 && $app->bound(self::PREMIUM_TRANSPORT_KEY))
      ? $app->make(PremiumProbe::class)
      : null,
  ```
  with `:307` `premiumUserId: $premiumUserId > 0 ? $premiumUserId : null,` and `:302` `premium: (bool) ($config->get('teleframe.notify.premium') ?? false),` (the static flag that governs when no seam is bound).
- Consequence: with `PREMIUM_TRANSPORT_KEY` unbound, `NotifyService` never resolves `PremiumProbe`, so the `:171` `$app->make(self::PREMIUM_TRANSPORT_KEY)` (which would raise a `BindingResolutionException`) is never reached. Resolving `PremiumProbe` *directly* without the seam throws — that is the only exposure.
- Config backing (read out-of-file, see note): `src/Laravel/config/notify.php:101` `'premium' => (bool) env('TELEFRAME_NOTIFY_PREMIUM', false)`, `:105` `'user_id' => (int) env('TELEFRAME_NOTIFY_PREMIUM_USER_ID', 0)`, `:108` `'ttl_seconds' => (int) env('TELEFRAME_NOTIFY_PREMIUM_TTL', 60)`.

## User-scope wiring
- Seam constant `:118` — `USER_SCOPE_KEY = 'teleclient.notify.user_scope'`; documented contract at `:115-116`:
  ```php
  $this->app->bind(NotifyServiceProvider::USER_SCOPE_KEY, fn () =>
      fn (): UserAccountScope => app(TeleframeClient::class)->userFromVault('ops'));
  ```
- **At transport-resolve time** (inside the `:491` closure, not at register): `:503` `$scopeResolver = $this->userScopeResolver($app);` → `:546` `if ($app->bound(self::USER_SCOPE_KEY)) { $seam = $app->make(self::USER_SCOPE_KEY); … return $seam; }`. So `bound()` is consulted at resolve time, and the host's closure *factory* is `make()`d at resolve time.
- **At first use**: `:515` `$scope = new LazyUserScope($scopeResolver, $logger);` then `:518` `scopeResolver: static fn (): object => $scope->scope(),` — the actual account object (and therefore the MTProto session/dial) is produced only when `LazyUserScope::scope()` is first invoked by the transport, i.e. on first send. Docblock `:106-108`: "It is LAZY by contract: the transport resolves it on the first send and never at register/boot, so binding it cannot dial Telegram from a container factory".
- Fallback when unbound: `:558-560` `if ($app->bound(TeleframeClient::class)) { return static fn (): object => $app->make(TeleframeClient::class)->user(); }`; else `:562 return null;` → `:511-513` unconfigured transport. Docblock `:110-113`: "with neither the transport is built UNCONFIGURED and the first send throws — never a silent no-op".
- **Peer-resolver precedence** (`:519-525`): host `USER_PEER_RESOLVER_KEY` (`'teleclient.notify.user_scope.peer'`, constant `:128`) via `bound`/`make` **wins verbatim**; else `new DialogPeerResolver($scope, dialogLimit: (int) ($config->get('teleframe.notify.user_scope.dialog_limit') ?? 200), logger: $logger)`. Rationale `:120-127`: the shipped resolver "can only resolve a chat the account already has in its dialog list"; the host one maps a bare `@username`.
- **Uploader precedence** (`:526-528`): host `USER_UPLOADER_KEY` (`'teleclient.notify.user_scope.uploader'`, constant `:138`) via `bound`/`make` **wins verbatim**; else `new MtProtoDocumentUploader($scope, logger: $logger)`. Rationale `:130-137`: the shipped one is "a plain `upload.saveFilePart` loop over the resolved scope".

## Laziness
Every container write in `register()` is a closure or a closure-backed singleton; **nothing** constructs a transport, queue, service or probe at register time:

- `:567` queue: `bind(NotifyCommand::QUEUE_KEY, function ($app) use ($config): NotificationQueueContract {` — body executes per resolve; only `$configured = strtolower(trim((string) ($config->get('teleframe.notify.queue') ?? 'auto')))` `:568` and the two helper calls run then.
- `:491` transport: `singleton(NotificationTransportContract::class, function ($app) use ($config): NotificationTransportContract {` — `BotApiTransport`/`UserScopeTransport`/`LazyUserScope`/`DialogPeerResolver`/`MtProtoDocumentUploader` are all `new`ed inside this closure, i.e. at first resolution of `NotificationTransportContract::class`.
- `:518` `scopeResolver: static fn (): object => $scope->scope(),` — double-deferred: the account object is built on first *send*, not on transport resolution.
- `:739` `new AmqpNotificationQueue(function () use ($options): object {` — the ext-amqp connection/exchange/queue are built on first enqueue/consume. Docblock `:716-718`: "the only place the ext-amqp classes are named is inside a factory that runs on first enqueue/consume — never at register, never at construction." `$options` `:731-737` itself is only a config array (no I/O).
- `:660` `static function (NotificationJob $job) use ($app): void { $app->make(NotifyCommand::SERVICE_KEY)->handle($job); }` — the sync queue resolves the service per job, breaking the service↔queue cycle (`:653`).
- `:160`, `:170`, `:193`, `:239`, `:243` — all closures; `ExceptionReporter`, `PremiumProbe`, `SchedulePublisher`, `BotClient`, `NotifyService` are all deferred to first resolution.
- `:369-372` — the ONE partial exception: `exceptionSink()` is invoked eagerly at `:162` (inside the ExceptionReporter binding's *argument list*), and its own body does `$app = $this->app; $config = $app->make('config');` immediately. It builds a `\Closure` object, not the reporter; no heavy work.

## Eager work at construction
What `register()` actually does before any binding resolves:
- `:145` `$this->mergeConfigFrom(__DIR__.'/config/notify.php', 'teleframe.notify');` — **file I/O: reads and `require`s `src/Laravel/config/notify.php`** (the file's own comments run `env()`, which is a read, not a write). This is the only filesystem access.
- `:147` `$config = $this->app->make('config');` — one eager container resolve of the config repository.
- `:162` `$this->exceptionSink();` — builds a closure and resolves `config` a second time.
- `boot()` `:320` `__DIR__.'/config/notify.php'` — the `publishes()` path is a string, no I/O; `config_path()` `:320` is a path string.
- `class_exists('AMQPConnection')` / `'AMQPChannel'` / `'AMQPQueue'` `:724`, `:877` — autoload-probe only, and these run at *queue resolve* time, not register.
- **No network dial at register or at provider construction.** No `env()` call in this file at all. No filesystem write. No heavy computation. The heaviest eager work is one config file include plus two `make('config')` calls.

## Method signatures
- `:143` — `public function register(): void`
- `:314` — `public function boot(): void`
- `:336` — `private static function psr16(mixed $app): ?CacheInterface` (`:329-335` docblock)
- `:369` — `private function exceptionSink(): \Closure` (`:367` `@return \Closure(array{class: string, message: string, code: string|int, file: string, line: int}): void`)
- `:427` — `private function reportHostExceptions(): void`
- `:489` — `private function registerTransport(Repository $config): void`
- `:544` — `private function userScopeResolver(mixed $app): ?callable` (`:542` `@return (callable(): object)|null`)
- `:565` — `private function registerQueue(Repository $config): void`
- `:605` — `private function resolveDriver(mixed $app, Repository $config, string $configured): array` (`:603` `@return array{driver: NotificationQueueContract, report: array<string, mixed>}`)
- `:657` — `private function sync(mixed $app): SyncNotificationQueue`
- `:673` — `private function laravelDriver(mixed $app, Repository $config, bool $required = false): array` (`:671` `@return array{driver: ?NotificationQueueContract, connection: ?string, reason: string}`)
- `:701` — `private function laravelUnavailable(bool $required, string $reason): array` (`:699` `@return array{driver: null, connection: null, reason: string}`)
- `:722` — `private function amqp(mixed $app, Repository $config, string $configured, string $reason): array` (`:720` `@return array{driver: NotificationQueueContract, report: array<string, mixed>}`)
- `:839` — `private function fallback(mixed $app, Repository $config, string $why): array` (`:837` `@return array{driver: NotificationQueueContract, report: array<string, mixed>}`)
- `:875` — `private function amqpUsable(Repository $config): bool`
- `:893` — `private function report(string $configured, string $resolved, ?NotificationQueueContract $driver, ?string $connection, string $reason): array` (`:891` `@return array<string, mixed>`)
- `:911` — `private function warnOnce(mixed $app, string $message): void`
- Class: `:66` — `final class NotifyServiceProvider extends ServiceProvider`
- Property: `:141` — `private bool $warned = false;`

## Transport mode strings the config can produce (item 7)
Recognized transport modes — **two only**:
- `''` (empty after `trim`) — literal compared at `:494` (`$driver === ''`), folds into the bot branch.
- `'bot'` — literal at `:494`; also the in-file default at `:492` (`?? 'bot'`) and the documented default at `:466` (`'bot'        (DEFAULT)`). → `new BotApiTransport($app->make(BotClient::class))` `:495`.
- `'user_scope'` — literal at `:498` (negated). → the full `UserScopeTransport` wiring `:517-530`.

**Not** transport modes, and each throws at `:499`: `auto`, `user`, `premium`, `direct`, `sync`, `premium`. `auto`/`sync`/`laravel`/`amqp` are **queue** values (`:607`, `:623`, `:635`, `:639`), not transport values; `premium` is a boolean flag read at `:302`, not a transport. Any other string — including a typo of `user_scope` — throws.

## Notes on evidence and scope
- File read in full: 921 lines, via four bounded `sed | nl` ranges (1-180, 180-380, 380-580, 580-780, 780-921) plus two bounded `grep -n` passes. No command exited 124.
- **Repo-state discrepancy (read-only finding
