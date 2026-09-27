# Integration guide — installing Teleframe into a consuming Laravel app

> **Everything in this guide was read out of `src/` on the day it was
> written.** Commands come from the `$signature` of each command class,
> config keys from `src/Laravel/config/*.php`, methods from the class the
> facade resolves. Where a code sample is marked **not verified**, it is
> because it could not be confirmed against the shipped source — do not
> trust it until you check it yourself.
>
> Feature-level documentation lives beside this file
> ([notify.md](notify.md), [store-backup.md](store-backup.md),
> [mtproto.md](mtproto.md), [app-framework.md](app-framework.md),
> [passport.md](passport.md)). This file is about **installing the package
> into a host application**, not about what each feature does.

---

## 1. Install

```bash
composer require merezarezaei/teleframe
```

> **What a dist install actually contains.** `composer.json`'s
> `archive.exclude` drops `/docs`, `/tests`, `/bin`, `/examples`,
> `/bootstrap` and `/storage`. Every path this guide names under `bin/` or
> `docs/` is therefore a **repo working copy** path, not something you will
> find in `vendor/merezarezaei/teleframe/`. What ships is `src/` plus the
> packaged `schema/` TL sources — and `src/Schema/` is deliberately *not*
> excluded, because the TL layer, the method artefacts, the NF5 mirror
> catalogue (`src/Schema/schema/mirror-catalog.json`) and the migrations are
> the package. Nothing under `docs/` is read at runtime: the mirror
> catalogue used to live at
> `docs/superpowers/specs/2026-09-11-telegram-mirror-catalog.json` and was
> therefore absent from every dist install, which broke the whole NF5
> ingest path at the first update while `tl()` kept working.

### Platform floor

Read from `composer.json` `require`:

| Requirement | Constraint |
| --- | --- |
| `php` | **`^8.3`** |
| `laravel/framework` | **`^13.0`** |

There is no PHP 8.2 path, and `composer` will refuse anything older. The
README badge (`PHP >= 8.3`) and `composer.json` currently agree; if they ever
disagree again, `composer.json` is the authority.

### Required PHP extensions

All from `composer.json` `require` — these are hard requirements, not
suggestions:

`ext-bcmath`, `ext-dom`, `ext-fileinfo`, `ext-gmp`, `ext-hash`,
`ext-json`, `ext-libxml`, `ext-mbstring`, `ext-openssl`, `ext-pdo`,
`ext-sodium`, `ext-zlib`

`ext-gmp` and `ext-bcmath` in particular are the crypto floor for the
MTProto key handshake; a stock `php:8.3-cli` image does not ship either and
`composer install` will fail without them.

Three more extensions are **not** in `require` because the features that need
them are opt-in, and each one fails loudly at the point of use rather than at
install: `ext-amqp` (`teleframe.tstore.queue=amqp` and
`teleframe.notify.queue=amqp` — see §2.2 for the second one's real state),
`ext-redis` (only if you set `teleframe.bus.redis_client=phpredis`; the
default `predis` is pure PHP), and `pcntl` (signal handling in
`teleframe:ingest` / `teleframe:supervise`; without it those loops warn
instead of trapping SIGTERM).

### Runtime dependencies

From `composer.json` `require` (non-extension):

`centrifugal/phpcent ^6.0`, `laravel/framework ^13.0`,
`phpseclib/phpseclib ^3.0`, `psr/log ^3.0`,
`spatie/laravel-data ^4.0`, `vlucas/phpdotenv ^5.6`.

> **`predis/predis ^3.6` is *not* in `require`.** It is in `require-dev` and
> in `suggest`. That matters because `teleframe.bus.redis_client` defaults to
> `'predis'` — the *preferred* driver name, not a shipped one. `composer
> require merezarezaei/teleframe` gives you no Redis client at all; the
> package ships in-memory bus implementations and the console still runs.
> Before you point the bus at a real Redis, either
> `composer require predis/predis` or set
> `TELEFRAME_REDIS=phpredis` and install `ext-redis`. The suggested blurb
> ("faster bus/queue throughput") is optimistic: without one of the two, the
> bus cannot talk to Redis at all.

### Service discovery

The package declares **six** providers and **seven** aliases under
`composer.json` → `extra.laravel.providers` / `extra.laravel.aliases`, so
Laravel auto-registers them. **If your host disables package discovery**
(`extra.laravel.dont-discover` in the *host's* `composer.json`), register
them by hand in `bootstrap/providers.php`:

```php
MeRezaRezaei\Teleframe\Laravel\Providers\TeleframeServiceProvider::class,
MeRezaRezaei\Teleframe\Laravel\NotifyServiceProvider::class,
MeRezaRezaei\Teleframe\Laravel\StoreBackupServiceProvider::class,
MeRezaRezaei\Teleframe\Laravel\AppServiceProvider::class,
MeRezaRezaei\Teleframe\Laravel\PassportServiceProvider::class,
MeRezaRezaei\Teleframe\Laravel\SupervisorServiceProvider::class,
```

> **The `Providers\` segment is real for exactly one of those six.**
> `TeleframeServiceProvider` lives in `src/Laravel/Providers/` and its
> namespace ends in `\Providers\`. The other five live directly in
> `src/Laravel/` and their namespace does **not**. Copying the
> `...\Providers\NotifyServiceProvider::class` shape for all of them — a very
> easy thing to do, because five of the six do carry that segment — gives you
> a class that does not exist, and Laravel's discovery would fail the boot
> outright rather than skip it.

Aliases: `TF`, `Teleframe`, `TStore`, `Notify`, `StoreBackup`,
`TelegramApp`, `Passport` → `MeRezaRezaei\Teleframe\Laravel\Facades\*`.
The guide below always uses the fully-qualified facade class, so you never
depend on an alias being registered.

> **Namespace trap.** `MeRezaRezaei\Teleframe\Laravel\AppServiceProvider`
> is the *package's* Telegram app-framework provider. It is not Laravel's
> `Illuminate\Foundation\Support\Providers\AppServiceProvider`. If you add
> the providers by hand, use the FQCN.

### Migrations

`TeleframeServiceProvider::boot()` calls
`loadMigrationsFrom(dirname(__DIR__).'/Migrations')`, so the package's
migrations run as part of your normal `php artisan migrate`. There is
nothing to publish. `src/Laravel/Migrations/` currently holds **27**
migrations; the vault tables you need for `teleframe:login` +
`teleframe:vault-*` are `create_telegram_apps_table`,
`create_telegram_accounts_table` and `add_user_id_to_telegram_accounts_table`.

```bash
php artisan migrate
```

### Optional route macros

Registered by `TeleframeServiceProvider` when the app is not running in the
console:

- `Route::telegramWebhook(string $uri = 'telegram/webhook')` → POST to
  `TelegramWebhookController`
- `Route::telegramWeb(string $uri = 'tg')` → GET
  `{uri}/{path?}` (SPA fallback) to `TelegramWebController`
- middleware alias `tg.miniapp` → `VerifyMiniAppInitData`
- middleware alias `tg.readonly` → `ScopeTelegramReadOnly`
- middleware alias `tg.auth` → `RequireTelegramUserSession`

> ### `Route::telegramWeb()` is deny-by-default
>
> The macro ships its own guard stack: `['tg.auth', 'tg.readonly']`, and
> **the order is the posture**.
>
> `tg.auth` (`RequireTelegramUserSession`) returns **401** for an
> unauthenticated request, and the controller never runs. It also fails
> *closed*: if your auth resolver itself throws, you still get a 401 —
> a broken guard backend must never degrade into an allow. The refusal body
> is a fixed `{"message":"Unauthenticated."}` that names no account, no
> session and no vault row.
>
> `tg.readonly` then opens the read-only scope frame — but note it is **not
> itself a guard**: it only does anything for a request that already has a
> Laravel user session, which is precisely why `tg.auth` exists ahead of it.
>
> If you need a genuinely standalone, session-less deployment, opt out
> explicitly: `Route::telegramWeb()->withoutMiddleware('tg.auth')`. Do that
> as a decision, not by accident.

The embedded web client (`Route::telegramWeb()`) is also **off by default**
and 404s until you set `TELEGRAM_WEB_ENABLED=true` *and* build the bundle —
see the boundaries section of the root README.

---

## 2. Publish the config

```bash
php artisan vendor:publish --tag=teleframe-config
```

There are **five** publishable config files, across four separate tags.
Each publishes to a path whose filename chain matches the config key its
provider merges under, so editing a published file takes effect.

| Tag | Publishes to | Merged under key | Registered by |
| --- | --- | --- | --- |
| `teleframe-config` | `config/teleframe.php` | `teleframe` | `TeleframeServiceProvider` |
| `teleframe-notify-config` | `config/teleframe/notify.php` | `teleframe.notify` | `NotifyServiceProvider` |
| `teleframe-store-backup-config` | `config/teleframe/store/backup.php` | `teleframe.store.backup` | `StoreBackupServiceProvider` |
| `teleframe-app-config` | `config/teleframe/app.php` | `teleframe.app` | `AppServiceProvider` |
| `teleframe-passport-config` | `config/teleframe/passport.php` | `teleframe.passport` | `PassportServiceProvider` |

> ### Migrating from the old flat publish targets
>
> Earlier revisions published the four secondary configs to flat filenames
> (`config/teleframe-notify.php`, `config/teleframe-app.php`,
> `config/teleframe-store-backup.php`, `config/teleframe-passport.php`).
> Laravel's config loader keys a file by its path, so those files loaded
> under `teleframe-notify` / `teleframe-app` / … and **editing them had no
> effect** — the package defaults kept winning under the real keys.
>
> If you published under the old names, **move your edits** into the new
> files and delete the old ones:
>
> ```bash
> php artisan vendor:publish --tag=teleframe-notify-config --force
> # then fold any local edits from config/teleframe-notify.php into
> # config/teleframe/notify.php, and rm config/teleframe-notify.php
> ```
>
> The same applies to the `app`, `passport` and `store-backup` tags. A
> leftover flat file is inert but misleading — it will keep reading back
> your edits under a key nothing looks at.

### 2.1 `teleframe.*` — `src/Laravel/config/teleframe.php`

| Key | Default | What the default means |
| --- | --- | --- |
| `bot_token` | `env('TELEGRAM_BOT_TOKEN')` = `null` | Bot API token. `null` ⇒ every Bot-API call and the `tg.miniapp` HMAC check fails. |
| `webhook_secret` | `env('TELEGRAM_WEBHOOK_SECRET')` = `null` | Shared secret on inbound webhook payloads. |
| `api_id` | `env('TELEGRAM_API_ID')` = `null` | From <https://my.telegram.org>. Required by `Teleframe::user()` — it throws `RuntimeException` if empty. |
| `api_hash` | `env('TELEGRAM_API_HASH')` = `null` | Same; required together with `api_id`. |
| `dc_id` | `env('TELEGRAM_DC_ID', 2)` = `2` | Default Telegram Data Center for new sessions. |
| `live_mode` | `env('TELEFRAME_LIVE', false)` | Opt-in for live gates that talk to real Telegram. |
| `primary_account_id` | `env('TELEFRAME_PRIMARY_ACCOUNT_ID')` = `null` | The account used when none is named. `null` = "first account" fallback. |
| `identity.default_sender` | `env('TELEFRAME_IDENTITY_DEFAULT_SENDER')` = `null` | Bot token used when a channel/notification names no sender. |
| `identity.miniapp_auth_max_age` | `env('TELEFRAME_MINIAPP_AUTH_MAX_AGE', 1800)` | Mini App `initData` freshness window, seconds. Absent or older ⇒ the `tg.miniapp` guard rejects the replay. |
| `botmap.secret` | `env('TELEFRAME_BOTMAP_SECRET')` = `null` | HMAC secret guarding the BotMap HTTP surface. |
| `user_session` | `env('TELEGRAM_USER_SESSION')` = `null` | Exported session string. **A credential** — `.env` only. |
| `bot_session` | `env('TELEGRAM_BOT_SESSION')` = `null` | Exported MTProto bot session. **A credential.** |
| `vault.default_account` | `env('TELEFRAME_DEFAULT_ACCOUNT_ID')` = `null` | The *label* of the vault account to use when none is named. Every secret lives in the DB vault, not in env. |
| `realtime.url` | `env('TELEFRAME_CENTRIFUGO_URL', '')` | Centrifugo HTTP API endpoint. `''` ⇒ the `UpdateStored` → Centrifugo listener is **not registered** and the projection is silent. |
| `realtime.apikey` | `env('TELEFRAME_CENTRIFUGO_APIKEY', '')` | Publish API key. |
| `realtime.secret` | `env('TELEFRAME_CENTRIFUGO_SECRET', '')` | Only needed if Centrifugo verifies JWT signatures on publish. |
| `logging.logger` | `env('TELEFRAME_LOGGER', '')` | FQCN of a PSR-3 logger. `''` ⇒ `NullLogger` — **the engine is completely silent by default.** A `Psr\Log\LoggerInterface` binding in your own provider always wins over this. |
| `dashboard.prefix` | `env('TELEFRAME_DASHBOARD_PREFIX', 'teleframe')` | Route prefix for `Teleframe::routes()`. |
| `dashboard.middleware` | `['web', 'auth']` | Guard on the dashboard group — **your** login, like Laravel Horizon. Token hosts should pass `Teleframe::routes(prefix: 'api', middleware: ['auth:sanctum'])`. |
| `telegram_web.enabled` | `env('TELEGRAM_WEB_ENABLED', false)` | Embedded web client. `false` ⇒ the route 404s even if registered. |
| `telegram_web.dist_path` | `env('TELEGRAM_WEB_DIST')` = `null` | Override the package `tgweb/dist` location. |
| `telegram_web.live_endpoint` | `env('TELEGRAM_WEB_LIVE_ENDPOINT')` = `null` | Where a patched web client connects to your relay. Empty ⇒ the accounts API omits `live_endpoint`. |
| `telegram_web.ticket_ttl_minutes` | `env('TELEGRAM_RELAY_TICKET_TTL_MINUTES', 10)` | Lifetime of a minted single-use relay ticket. |
| `relay.enabled` | `env('TELEGRAM_RELAY_ENABLED', false)` | Master switch for `teleframe:relay`. |
| `relay.listen_host` | `env('TELEGRAM_RELAY_LISTEN_HOST', '127.0.0.1')` | Loopback default. Non-loopback binds are gated by `TF_RELAY_TCP_SECRET`. |
| `relay.port_base` | `env('TELEGRAM_RELAY_PORT_BASE', 0)` | `0` = each listener binds a free ephemeral port. |
| `relay.upstream_host` | `env('TELEGRAM_RELAY_UPSTREAM')` = `null` | Override the upstream real DC. Default: `dc{dc_id}.telegram.org:443`. |
| `relay.upstream_port` | `env('TELEGRAM_RELAY_UPSTREAM_PORT', 443)` | Upstream port. |
| `relay.accounts` | `[]` | Rows of `['account_id' => int, 'dc_id' => int, 'port' => int?, 'upstream_host' => string?, 'upstream_port' => int?]` — one listener per row. |
| `relay.vault_terminal.enabled` | `env('TF_RELAY_VAULT_TERMINAL', false)` | Play the relay's own DH handshake and answer RPCs from the vault account instead of forwarding bytes to Telegram. |
| `relay.vault_terminal.rsa_key` | `env('TF_RELAY_RSA_KEY', '')` | Path to the relay-local PEM private key registered as a trusted `SERVER_KEY` in a patched tgweb build. |
| `schema_sources` | `env('TELEFRAME_SCHEMA_SOURCES')` = `null` | Directory of `.tl` sources to regenerate from. `null` = the package's committed mirror. |
| `ship_namespaces` | `SchemaRegenerator::DEFAULT_SHIP_NAMESPACES`, overridable by comma-separated `TELEFRAME_SHIP_NAMESPACES` | TL namespaces whose migrations `teleframe:regenerate --ship` copies into `src/Laravel/Migrations/`. |
| `bus.stream` | `StreamSchema::STREAM` | Redis stream name (wire-compatible constant; do not rename). |
| `bus.group` | `StreamSchema::GROUP` | Consumer group name. |
| `bus.reload_channel` | `StreamSchema::RELOAD_CHANNEL` | Hot-reload pub/sub channel. |
| `bus.connection` | `'default'` | Which `illuminate/redis` connection the bus reads/writes through. |
| `bus.redis_client` | `env('TELEFRAME_REDIS', 'predis')` | `predis` (pure PHP — **you must install it yourself**, it is not a hard dependency) or `phpredis` (extension). |
| `supervisor.processes` | `env('TELEFRAME_SUPERVISOR_PROCESSES', 'daemon,ingest')` | Which shipped long-running processes `teleframe:supervise` keeps alive. The closed catalog is `daemon`, `ingest`, `tstore-work`, `relay`. A name outside it is a **loud** failure, never a silent skip. |
| `supervisor.restart_delay_seconds` | `env('TELEFRAME_SUPERVISOR_RESTART_DELAY', 5)` | Base of the exponential restart ladder. |
| `supervisor.max_backoff_seconds` | `env('TELEFRAME_SUPERVISOR_MAX_BACKOFF', 300)` | Ceiling on that ladder. |
| `supervisor.max_restarts` | `env('TELEFRAME_SUPERVISOR_MAX_RESTARTS', 0)` | Restarts allowed per process. `0` = unlimited. |
| `supervisor.env` | `[]` | Per-process environment overrides, keyed by process name. |
| `daemon.accounts` | `[]` | The multi-account supervisor's dialable set. Each row needs `account_id` (positive int) and `session_string` (**credential**); `dc`, `api_id`, `api_hash` optional. |
| `backfill.request_budget` | `env('TELEFRAME_BACKFILL_BUDGET', 25)` | Per-run request budget; the headroom rule halves it. |
| `backfill.flood_cap_seconds` | `3600` | Flood-wait ceiling. |
| `backup.driver` | `env('TELEFRAME_BACKUP_DRIVER', 'telegram')` | `telegram` (default, the only DURABLE driver — real private-channel vault) or `memory` (process-local, stores nothing, needs `TELEFRAME_BACKUP_ALLOW_VOLATILE=1`). |
| `backup.account` | `env('TELEFRAME_BACKUP_ACCOUNT')` = `null` | The `daemon.accounts` `account_id` the `telegram` driver resolves its session through. |
| `backup.chunk_size` | `env('TELEFRAME_BACKUP_CHUNK_SIZE', 4194304)` | Content-addressed chunk split (4 MiB). |
| `backup.sets` | one `default` set with `paths => []`, `excludes => []` | Each set lists `paths` (walked recursively) and substring `excludes`. **The runner refuses to upload with an empty `paths`.** |
| `tstore.account_id` | `(int) env('TELEFRAME_TSTORE_ACCOUNT', 0)` | The MTProto account whose dialogs host the store buckets. `0` = unconfigured ⇒ `put`/`get` throw. |
| `tstore.passphrase` | `env('TELEFRAME_TSTORE_PASSPHRASE', '')` | Default object passphrase. `''` = raw mode by default. |
| `tstore.cache` | `env('TELEFRAME_TSTORE_CACHE', 'memory')` | `memory` (in-heap TTL+LRU) or `minio` (path-style `127.0.0.1:9010`; degrades gracefully when down). |
| `tstore.cache_ttl_seconds` | `env('TELEFRAME_TSTORE_CACHE_TTL', 600)` | Hot-cache TTL. |
| `tstore.cache_max_bytes` | `env('TELEFRAME_TSTORE_CACHE_MAX_BYTES', 67108864)` | Hot-cache byte ceiling (64 MiB). |
| `tstore.bucket_prefix` | `env('TELEFRAME_TSTORE_BUCKET_PREFIX', 'teleframe-store:')` | Channel title prefix used for classification. |
| `tstore.premium` | `env('TELEFRAME_TSTORE_PREMIUM', false)` | Raises the 4 GiB manager caps. |
| `tstore.queue` | `env('TELEFRAME_TSTORE_QUEUE', 'sync')` | `sync` (inline) or `amqp` (needs `ext-amqp` + a reachable broker; durable `tstore.upload`). `amqp` defers uploads to `teleframe:tstore work`. |
| `tstore.amqp.*` | host `127.0.0.1`, port `5672`, vhost `/`, user `guest`, password `guest` | **Local-dev defaults only.** Non-dev hosts must set `TELEFRAME_TSTORE_AMQP_USER` / `..._PASSWORD` explicitly; `guest/guest` must never reach production. |
| `tstore.schedules` | `env('TELEFRAME_TSTORE_SCHEDULES', 'null')` | `null` (off, the shipped default) or `temporal`. Read by `TeleframeServiceProvider`, which prefers a host-bound `RecurringScheduleClient` and otherwise refuses by name at resolve time without the optional `temporal/sdk`. Setting it does NOT arm anything by itself: arming is an explicit operator action, `teleframe:tstore schedules --install` (backup seam: `teleframe:tstore schedule --install`; notify: `teleframe:notify schedules --install`). Deliberate, so installing the package cannot start firing jobs. The task queue is the literal `default` (`tstore.schedules_task_queue` is deliberately NOT read: it is declared in no config file). |
| `tstore.schedules_dsn` | `env('TELEFRAME_TSTORE_TEMPORAL_DSN', '127.0.0.1:7233')` | Temporal DSN for the above. |
| `tstore.schedules_namespace` | `env('TELEFRAME_TSTORE_TEMPORAL_NAMESPACE', 'default')` | Temporal accounting namespace handed to `TemporalClientResolver`. |
| `tstore.listen` | `env('TELEFRAME_TSTORE_LISTEN', false)` | Live media indexing from data-channel updates. Off by default; `teleframe:tstore index` is the exact reconciliation path. |

### 2.2 `teleframe.notify.*` — `src/Laravel/config/notify.php`

| Key | Default | What the default means |
| --- | --- | --- |
| `default_chat` | `env('TELEFRAME_NOTIFY_CHAT', '')` | `@channel`, chat id, or forum supergroup id. `''` = unconfigured: the facade still resolves and is callable, **but sends throw on first transport use** — never a silent drop. This is the single most common first-run failure. |
| `inline_budget` | `env('TELEFRAME_NOTIFY_INLINE_BUDGET', 800)` | Chars of brief+metadata kept inline; the long body goes to an HTML attachment. |
| `attachment_dir` | `env('TELEFRAME_NOTIFY_ATTACHMENT_DIR', '')` | Temp dir for rendered attachments. `''` = system temp. |
| `premium` | `env('TELEFRAME_NOTIFY_PREMIUM', false)` | Raises capability limits. Per-send override: `PendingNotify::premium(bool)`. |
| `exceptions.enabled` | `env('TELEFRAME_NOTIFY_EXCEPTIONS', false)` | Bind to the host exception handler. **Off by default** — mailing every exception to a chat is an operator decision. |
| `exceptions.level` | `env('TELEFRAME_NOTIFY_EXCEPTIONS_LEVEL', 'error')` | PSR-3 level at which exceptions are reported. |
| `exceptions.topic` | `env('TELEFRAME_NOTIFY_EXCEPTIONS_TOPIC', '')` | Topic override; `''` = the level's topic. |
| `queue` | `env('TELEFRAME_NOTIFY_QUEUE', 'sync')` | `sync` (inline, the shipped default — zero infra, correct ordering) is the **only working value**. `amqp` **throws**: the driver class exists in `src/Teleframe/Notify/AmqpNotificationQueue.php` but is not wired, and selecting it raises `RuntimeException('teleframe.notify.queue=amqp needs the wave-2 AmqpNotificationQueue (durable tframe.notify) — sync is the shipped default.')`. An unknown value throws too. |
| `amqp.*` | host `127.0.0.1`, port `5672`, vhost `/`, user `guest`, password `guest` | Inert while `queue=amqp` throws. The keys are reserved, not live. |
| `schedules` | `env('TELEFRAME_NOTIFY_SCHEDULES', 'null')` | `null` (probe only) or `temporal` (wave 2). The gap watchdog lands here. |
| `schedules_dsn` | `env('TELEFRAME_NOTIFY_TEMPORAL_DSN', '127.0.0.1:7233')` | Temporal DSN. |
| `topics` | 11 seed rows: `app.debug`…`app.emergency` (thread_id 1–8), `backup`, `backup.missing`, `report` | Merged **over** `Topic::defaults()` (`src/Teleframe/Notify/Topic.php:58`) — there is no `TopicRegistry` class. A forum supergroup maps each PSR-3 level to its own `message_thread_id`. |
| `capabilities` | `[]` | Merge overrides for the built-in `CapabilityTable` (text_message 4096, caption 1024, media_album 10, file_upload 50 MiB bot / 2 GiB mtproto, send_rate 30 msg/s, per_chat_rate 1 msg/s, topic_budget 60 msg/h — premium multipliers applied, rate-row **enforcement** is wave 3). |

### 2.3 `teleframe.store.backup.*` — `src/Laravel/config/store-backup.php`

| Key | Default | What the default means |
| --- | --- | --- |
| `enabled` | `env('TELEFRAME_STORE_BACKUP_ENABLED', true)` | Master switch. `false` = service still constructs, watchdog + schedule install skipped. |
| `schedule.enabled` | `env('TELEFRAME_STORE_BACKUP_SCHEDULE_ENABLED', true)` | Gates the schedule + watchdog wiring. |
| `schedule.interval_seconds` | `env('TELEFRAME_STORE_BACKUP_INTERVAL', 86400)` | Daily by default. |
| `schedule.publisher` | `env('TELEFRAME_STORE_BACKUP_SCHEDULES', 'null')` | `null` (the one-line cron posture) or `temporal`. **`temporal` is no longer "wave 2" and no longer a wall**: a host-bound `RecurringScheduleClient` wins verbatim, otherwise the package's own optional `temporal/sdk`-backed client is used when that package is installed (`composer require temporal/sdk`; `require-dev` here, on purpose, and nothing dials at boot). With neither, the key **refuses at boot by name** and never degrades to `null`. **No live-Temporal-server verification exists in this repo** — the path is pinned by tests with an injected client and by the lazy/no-dial construction gate. |
| `schedule.dsn` | `env('TELEFRAME_STORE_BACKUP_TEMPORAL_DSN', '127.0.0.1:7233')` | Temporal DSN. |
| `schedule.watchdog_expect_multiplier` | `env('TELEFRAME_STORE_BACKUP_WATCHDOG_MULT', 2)` | Expect-every = interval × this. Floor of 3600 s enforced in the provider. |
| `target.account_id` | `env('TELEFRAME_STORE_BACKUP_ACCOUNT', 0)` | `0` = reuse `teleframe.tstore.account_id`. |
| `target.bucket` | `env('TELEFRAME_STORE_BACKUP_BUCKET', 'default')` | Registry title becomes `teleframe-backup:default`. |
| `target.peer_type` | `env('TELEFRAME_STORE_BACKUP_PEER_TYPE', 'channel')` | `channel` or `group`. |
| `target.passphrase` | `env('TELEFRAME_STORE_BACKUP_PASSPHRASE', '')` | Seal passphrase. `target.mode` defaults to `sealed` — the "put pass on whatever you send there" posture. |
| `target.members` | `[]` | User ids/usernames to invite. **Never session strings.** |
| `targets` | `[]` | Multi-target rows: `bucket`, `peer_id`, `access_hash`, `peer_type`, `mode`, `passphrase`, `members`. Non-owned peers **require** `mode=sealed`; config-merge refuses raw for them. When empty, the provider builds the registry from the singular `target` block. |
| `database.driver` | `env('TELEFRAME_STORE_BACKUP_DB_DRIVER', '')` | `''` = unconfigured. The service still constructs; **throws loud on first `dump()`**. This is the second most common first-run failure. |
| `database.host` / `.port` / `.database` / `.user` / `.socket` | `''` / `0` / `''` / `''` / `''` | `''` = read the host's DB config at run time. |
| `database.tables` | `[]` | Optional whitelist. `[]` = whole database. |
| — | *(no key)* | **There is deliberately no `TELEFRAME_STORE_BACKUP_PASSWORD` key.** DB passwords are env-at-run only (`MYSQL_PWD` / `PGPASSWORD` in the forked dump process env) — never argv, never config, never logs. |
| `spool_dir` | `env('TELEFRAME_STORE_BACKUP_SPOOL_DIR', '')` | `''` = `storage/framework/teleframe-dumps`, created 0700. |
| `queue` | `env('TELEFRAME_STORE_BACKUP_QUEUE', 'sync')` | `sync` or `amqp`, reusing the tstore upload seams. |

### 2.4 `teleframe.passport.*` — `src/Laravel/config/passport.php`

**Runtime posture: inert by default.** `enabled=false` means the module is
fully constructible (every seam resolves to a memory/fake default) but
nothing runs; `login()` throws only when actually called.

| Key | Default | What the default means |
| --- | --- | --- |
| `enabled` | `env('TELEFRAME_PASSPORT_ENABLED', false)` | Master switch. `false` ⇒ `Passport::login()` throws `PassportLoginException('passport login not enabled (configure teleframe.passport)')`. |
| `private_key_path` | `env('TELEFRAME_PASSPORT_PRIVATE_KEY', '')` | A **path** to the bot RSA private key PEM, `0600`-checked by `PassportKeyLoader`. Never the PEM itself. |
| `account_id` | `env('TELEFRAME_PASSPORT_ACCOUNT_ID', 0)` | Explicit tenant. `0` falls back to the Identity primary-account rule. |
| `nonce_ttl` | `env('TELEFRAME_PASSPORT_NONCE_TTL', 900)` | Issue/consume TTL, seconds. |
| `nonce_store` | `env('TELEFRAME_PASSPORT_NONCE_STORE', '')` | `''` binds the in-process `MemoryNonceRegistry`. A PSR-16 cache key binds `CacheNonceRegistry` — **durable**, so nonces survive between the issuing web session and the webhook. Use this in production. |
| `allowed_types` | `['personal_details', 'email', 'phone']` | Allow-list of accepted `SecureValue` types. |
| `user_lookup` | `env('TELEFRAME_PASSPORT_USER_LOOKUP', 'session')` | `session` (bind to the nonce-issued userId — the shipped default) or `field` (bind to a verified `email`/`phone` claim inside the decrypted payload). **`field` is shipped and reachable**, but the provider only builds `FieldIdentityResolver` when `require_verified` is on; without it, selecting `field` throws. |
| `user_lookup_field` | `env('TELEFRAME_PASSPORT_USER_LOOKUP_FIELD', 'email')` | Only used when `user_lookup=field`. The resolver also matches only `email` and `phone`; a payload carrying both is refused rather than one being preferred. |
| `require_verified` | `env('TELEFRAME_PASSPORT_REQUIRE_VERIFIED', false)` | The switch that says the host has already verified the claim it is about to trust. It gates the `field` resolver, and nothing else. |
| `email_column` | `env('TELEFRAME_PASSPORT_EMAIL_COLUMN', 'email')` | Host users-table column the `field` resolver matches `email` against. |
| `phone_column` | `env('TELEFRAME_PASSPORT_PHONE_COLUMN', 'phone')` | Host users-table column the `field` resolver matches `phone` against. |
| `require_password_confirmation` | `env('TELEFRAME_PASSPORT_REQUIRE_PASSWORD', false)` | Optional SRP/2FA re-confirm. `false` = skip. |

### 2.5 `teleframe.app.*` — `src/Laravel/config/app.php`

| Key | Default | What the default means |
| --- | --- | --- |
| `apps` | `[]` | `AppDefinition` seeds, registered at provider boot. Rows map 1:1 onto `AppDefinition::define()`: `name`, `mode` (`bot`\|`user`), `triggers`, `calls`. A trigger row is `{match, handler, priority?, on_own?}` — `match` uses the shipped matcher grammar (`*`, exact, `FooBar*`, `/start %s`), `handler` is a PSR-11 invokable string, `[Class::class, 'method']`, or a closure (config files are executed PHP, so closures are legal rows). A call row is `{name, interval_seconds, method, params?}`. **Invalid rows throw loud at resolve time.** |
| `schedules` | `env('TELEFRAME_APP_SCHEDULES', 'null')` | `null` (probe only) or `temporal`. **`temporal` is no longer "wave 2"**: a host-bound `RecurringScheduleClient` wins verbatim, otherwise the package's own optional `temporal/sdk`-backed client is used when that package is installed (`composer require temporal/sdk`; it is `require-dev` here, on purpose, and nothing dials at boot). With neither, the key **refuses at boot by name** and never degrades to `null` — for a recurring app call, silently disabling the schedule while the host believes it is armed is the worst available failure. **No live-Temporal-server verification exists in this repo.** |
| `schedules_dsn` | `env('TELEFRAME_APP_TEMPORAL_DSN', '127.0.0.1:7233')` | Temporal DSN. |
| `transport` | `null` | Optional `callable(AppMode): mixed` resolver override. Absent ⇒ the provider builds one from `TeleframeClient` (`bot` → `TeleframeClient::bot()`, `user` → `TeleframeClient::user()`), resolved at call time; unconfigured throws loud. |

### 2.6 Other publishable assets

| Tag | Publishes to |
| --- | --- |
| `teleframe-dashboard` | `resources/views/vendor/teleframe/dashboard.blade.php` |
| `teleframe-miniapp` | `base_path()` — the **contents** of the package's `Stubs/miniapp` directory, so you get `base_path()/package.json`, `base_path()/vite.config.js` and `base_path()/resources/…` (the Vue example, the theme CSS, the Blade view). It does **not** create a `base_path()/miniapp` subdirectory; if you want one, move the published tree into it. |

Views are *also* loadable un-published under the `teleframe` view namespace
(`loadViewsFrom`), so you only need `teleframe-dashboard` if you want to
edit the Blade.

---

## 3. Connect a Telegram account

> ### 🔴 This step creates credentials
>
> `teleframe:login` prints the **full exported session string** to your
> terminal and offers to write it into `.env`. A session string is a
> **bearer credential**: anyone holding it has your Telegram account.
>
> - Never commit `.env`. Never put a session string in a config file that
>   is tracked, in a Blade view, in JavaScript, or in any client-side
>   bundle.
> - Prefer the **DB-encrypted vault** (`--account=LABEL`) over the `.env`
>   flow. Secrets then live in the `telegram_apps` / `telegram_accounts`
>   tables behind `encrypted` casts, and only the *label* is in env.
> - `examples/.env.example` gets a **key with an empty value**, never a
>   value. (It is `examples/`, not the project root — and `/examples` is on
>   `archive.exclude`, so it is a repo artifact, not something a dist
>   consumer receives.)
> - This is enforced in the package by `php bin/scan-credentials.php` (the
>   first step of `composer verify`), which fails the build if session
>   strings or `.env` files are committed. See also the credential rules in
>   `AGENTS.md` and `docs/usage/README.md`.

### 3.1 Register the app (from my.telegram.org)

```bash
php artisan teleframe:vault-add-app myapp --api-id=API_ID --api-hash=API_HASH
```

Omit the flags and it prompts. `api_id`/`api_hash` are **application
credentials** — treat them as secrets too.

If you would rather not use the DB vault, put them straight in `.env` as
`TELEGRAM_API_ID` / `TELEGRAM_API_HASH` and skip this step.

### 3.2 Register the account

```bash
php artisan teleframe:vault-add-account main --app=myapp --type=user
php artisan teleframe:vault-list          # labels only, no secrets
```

Options: `--telegram-id=` (numeric, can be set after login),
`--bot-token=` (for `--type=bot`), `--dc=2`.

### 3.3 Log in

Phone flow — interactive; you will be asked for the code Telegram sends,
and then the 2FA cloud password if the account has one. The number is
**prompted for**, not passed on the command line, so it never lands in your
shell history:

```bash
php artisan teleframe:login --app=myapp --account=main
```

If you must script it, `--phone=` takes an international number with
country code — but understand that it is then visible in `ps` output and in
your shell history for the life of the box, which is why the prompt is the
default.

QR flow — scan with an already-signed-in Telegram app. Nothing is typed on
the keyboard, which makes it the safer default for a shared machine:

```bash
php artisan teleframe:login --qr --app=myapp --account=main
```

Bot flow over MTProto:

```bash
php artisan teleframe:login --bot --app=myapp --account=main
```

Other flags: `--dc=2` (Data Center 1–5).

The command resolves `api_id`/`api_hash` from the vault app you name with
`--app=`, falling back to `TELEGRAM_API_ID` / `TELEGRAM_API_HASH`, and
prompts for them if both are absent.

### 3.4 Confirm it works

```bash
php artisan teleframe:doctor
php artisan teleframe:doctor --dc=2 --bot
```

`teleframe:doctor` reads `teleframe.api_id` / `teleframe.api_hash` (it
handshakes with Telegram's DC, so it is not a no-credential check). In an
interactive terminal it **prompts** for either one that is missing. Under
`-n` / `--no-interaction` (CI, Docker, cron) it does not prompt: it prints a
one-line "not set" diagnostic and exits `1`, so a non-interactive run fails
legibly instead of aborting mid-prompt.

> **The message names the wrong env keys — do not follow it.** The
> non-interactive diagnostic literally says
> `teleframe:doctor needs TELEFRAME_API_ID and TELEFRAME_API_HASH … Not set.`
> Those two keys are read by **nothing** in this package. The command reads
> `config('teleframe.api_id')` and `config('teleframe.api_hash')`, which
> resolve `TELEGRAM_API_ID` and `TELEGRAM_API_HASH`. Setting the
> `TELEFRAME_`-prefixed pair will not make the doctor pass, and will not
> satisfy anything else either. Same trap in the `--bot` branch, which asks
> for `TELEFRAME_BOT_TOKEN` where the real key is `TELEGRAM_BOT_TOKEN`. The
> two spellings in the shipped source are wrong; the config table in §2.1 is
> right.

`teleframe:doctor` verifies live MTProto connectivity and needs **no
account** — it is the cheapest way to prove your network, your `api_id` /
`api_hash` and your extensions are all right before you go hunting for a
credential problem.

### 3.5 Point the rest of the package at the account

```bash
php artisan teleframe:vault-use-default main
```

This rewrites `TELEFRAME_DEFAULT_ACCOUNT_ID` in `.env` to the numeric
Telegram user id behind that label. It is the `teleframe.vault.default_account`
value, and it is what `Teleframe::userFromVault()` with no argument
resolves.

---

## 4. Facade quick start

Every sample below was read off the class the facade actually resolves, not
off a docblock. Where a facade's own `@method` annotation contradicts the
resolved class, the resolved class wins and the difference is called out.

### 4.1 `Teleframe` / `TF` — the client

`MeRezaRezaei\Teleframe\Laravel\Facades\Teleframe` is the Laravel facade
over `MeRezaRezaei\Teleframe\Laravel\Services\TeleframeClient`. `TF` is
declared as `class TF extends Teleframe`, so every example below works
identically through `TF`.

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Teleframe;

// One real call: get the signed-in user's own profile.
$me = Teleframe::user(accountId: ACCOUNT_ID, dcId: 2)->call('users.getUsers', [
    'id' => [ACCOUNT_ID],
]);
```

**With nothing configured:** `Teleframe::user()` throws
`RuntimeException('Telegram API ID and API Hash are required...')` if
`api_id`/`api_hash` are empty. `Teleframe::userFromVault()` with an empty
vault delegates to the same `user()` and therefore throws the same way.
Nothing dials until you make a call, so construction is always safe.

Other verified entry points on the same facade:

```php
Teleframe::fromSession($sessionString, apiId: API_ID, apiHash: API_HASH);
Teleframe::forAccount(accountId: ACCOUNT_ID, dcId: 2);   // alias of user()
Teleframe::bot();                                         // Bot API over HTTP
Teleframe::botMtproto();                                  // bot over MTProto
Teleframe::userFromVault('main');
Teleframe::botFromVault('mybot', transport: 'mtproto');
Teleframe::schemaLayer();                                 // => int, the catalog layer
Teleframe::routes();                                      // the dashboard group
```

`Teleframe::routes()` registers the Horizon-style dashboard (index + JSON
API) under `teleframe.dashboard.prefix` with `teleframe.dashboard.middleware`.
Call it once from your own provider's `boot()`.

`TeleframeClient` also carries `dispatch(array $request): array` and
`callMany(array $requests): array` for the raw wire.

> **Do not confuse the two `Teleframe` classes.**
> `MeRezaRezaei\Teleframe\Teleframe` (resolved with `app(Teleframe::class)`)
> is the *compose-not-own* facade: `onMessage()`, `on()`, `observe()`,
> `ingest()`, `ingestResponse()`, `run()`, `user()`, `chat()`, `channel()`,
> `route()`, `send()`, `backup()`, `store()`, `storeBackup()`, `app()`,
> `passport()`, `daemon()`, `schemaLayer()`. The one in
> `Laravel\Facades\` is the client facade documented here. See
> [app-framework.md](app-framework.md).

### 4.2 `TStore` — the Telegram-backed object archive

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\TStore;

TStore::put(bucket: 'assets', name: 'invoice.pdf', source: '/path/to/invoice.pdf');
```

Verified methods on the resolved `MeRezaRezaei\Teleframe\Store\StoreService`:
`put()`, `get()`, `exists()`, `size()`, `delete()`, `buckets()`, `objects()`,
`syncRegistry()`, `indexDataChannel()`, `publishByReference()`,
`archiveMessageMedia()`, `reclaimLocal()`, `verify()`, `prune()`.

> **The `TStore` facade's own docblock also advertises a `service()`
> method. It does not exist on `StoreService`**, so `TStore::service()` is a
> fatal, not a forwarder. Every method in the list above is real; that one is
> not.

**With nothing configured** (`teleframe.tstore.account_id` is `0`, the
default): the service **still resolves** — memory index, sync queue, and a
channel factory that throws on first bucket use. So
`TStore::buckets()` and `php artisan teleframe:tstore buckets` work before
any credential exists; `put()`/`get()` throw
`RuntimeException('tstore channel factory needs teleframe.tstore.account_id
(a daemon.accounts account_id) — configure it or bind … yourself.')`.

### 4.3 `Notify` — the notification/logger core

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Notify;
use MeRezaRezaei\Teleframe\Notify\Level;

Notify::log(Level::Info, 'backup completed', ['bytes' => 48127]);
```

Verified methods on the resolved `NotifyService`: `log(Level $level, string
$brief, array $context = [], ?string $topic = null): string`, `to(string
$topic, string $brief, array $context = []): PendingNotify`, `report(string
$title, array $sections, array $context = []): string`, plus `handle()` and
`registry()`.

> **The `Notify` facade's docblock also lists `service(): NotifyService`.
> There is no `service()` on `NotifyService`**, so `Notify::service()` fatals
> rather than forwarding. Reach the service through the container binding
> `teleclient.notify.service` if you need the object itself.

For a long body with a file attachment, chain the real `PendingNotify` API:

```php
use MeRezaRezaei\Teleframe\Notify\AttachmentFile;

Notify::to('app.warning', 'ingest stalled', ['account_id' => ACCOUNT_ID])
    ->attach(new AttachmentFile(
        name: 'stalled.html',
        path: '/tmp/stalled.html',
        mime: 'text/html',
        bytes: filesize('/tmp/stalled.html'),
    ))
    ->chat('@ops-log', threadId: 12)
    ->send();
```

`PendingNotify`'s verified surface: `topic()`, `level()`, `to()`, `chat()`,
`with()`, `premium()`, `attach()`, `send()`, `queue()`, `toWireArray()`.

> **Correction worth knowing:** the `Notify` facade's own docblock shows
> `->attachFile('stalled.html', $html, 'text/html')` and
> `->threadId(12)`. **Neither method exists.** The real methods are
> `attach(AttachmentFile $file)` and
> `chat(int|string $chat, ?int $threadId = null)`. The sample above is the
> working form.

**With nothing configured** (`teleframe.notify.default_chat` is `''`, the
default): the facade resolves and is callable; **sends throw on first
transport use**, never silent-drop. See Troubleshooting §7.

### 4.4 `Passport` — Telegram Passport login

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\Passport;

// Issue the nonce you hand to the Telegram Web App button.
$nonce = Passport::issueNonce(userId: ACCOUNT_ID);
```

Verified methods: `issueNonce(int $userId): string`,
`login(array $update, int $sessionUserId): LoginResult` (the session id is
required and non-nullable — see the binding note below),
`handleUpdate(array $update, ?int $sessionUserId = null): ?LoginResult`
(null only for updates that carry no credentials; with credentials and no
session it throws), `service(): PassportLoginService`.

**With nothing configured** (`enabled` is `false`, the default): the module
is fully constructible — every seam resolves to a memory/fake default — but
`login()` throws
`PassportLoginException('passport login not enabled (configure
teleframe.passport)')` on first call. Every refusal in the login chain
throws `PassportLoginException`; logging never swallows.

> ### The package ships no Passport HTTP routes
>
> There is **no** Passport controller and **no** Passport entry in
> `DashboardRoutes::register()`. You get the service, the facade and
> `php artisan teleframe:passport`. **You** write the endpoints that:
> issue a nonce, accept the webhook `update` array and call
> `Passport::login($update, $sessionUserId)`. See the boundaries section of
> the root README.

### 4.5 `TelegramApp` — the declarative app framework

```php
use MeRezaRezaei\Teleframe\App\AppDefinition;
use MeRezaRezaei\Teleframe\App\AppMode;
use MeRezaRezaei\Teleframe\Laravel\Facades\TelegramApp;

TelegramApp::register(
    AppDefinition::define('echo-bot', AppMode::Bot, triggers: [
        ['match' => '/start', 'handler' => \App\Telegram\EchoHandler::class],
    ])
);
```

Verified methods on the resolved `AppRuntime`: `register(AppDefinition): string`,
`runCall(string $app, string $call): mixed`, `apps(): array`,
`installCalls(): array`, `registry(): AppRegistry`, `responder(): AppResponder`,
`schedules(): SchedulePublisher`. `AppMode` is a backed enum with cases `Bot`
and `User`.

> **Two corrections worth knowing.** The `TelegramApp` facade's docblock lists
> `define()`, `list()` and `calls()`. **None of the three exist on
> `AppRuntime`** (there is no `__call` to forward them). The real API is
> `AppDefinition::define()` as a static on the definition class,
> `AppRuntime::apps()` (not `list()`) and `AppRuntime::installCalls()`
> (not `calls()`). The same docblock also lists
> `service(): AppRuntime` — **that one is missing from `AppRuntime` too**, so
> `TelegramApp::service()` fatals. The sample above uses the working form.

**With nothing configured** (`teleframe.app.apps` is `[]`, the default):
the runtime resolves, `apps()` returns `[]`, and the provider's default
`transport` resolver throws loud at call time because
`TeleframeClient::bot()`/`user()` have nothing to dial — never a silent
drop.

### 4.6 `StoreBackup` — the DB-dump half of TStore

```php
use MeRezaRezaei\Teleframe\Laravel\Facades\StoreBackup;

$report = StoreBackup::backup();                     // one run, default target
$rows   = StoreBackup::runs('teleframe-backup:default');
$spec   = StoreBackup::schedule();                   // install payload
```

`backup()` and `schedule()` are **real static methods on the facade**, not
`__callStatic` forwards. `backup(?DatabaseTarget $target = null, bool
$queued = false): BackupRunReport` resolves the config-built default
`DatabaseTarget` when you pass nothing; `backup(null)` on the raw service
throws, because the core never fabricates a config-free target.
`schedule(): BackupScheduleSpec` is built from
`teleframe.store.backup.schedule.interval_seconds`. `runs(string $bucket =
'', int $limit = 10): array` and `service(): DatabaseBackupService` forward
to the service root.

**With nothing configured** (`teleframe.store.backup.database.driver` is
`''`, the default): the service **still resolves**, but the first actual
dump throws loud. There is no silent no-op. Also: this service registers a
watchdog by default (`schedule.enabled` defaults to `true`), so a missed
heartbeat will alert on the `backup.missing` topic — which, if
`teleframe.notify.default_chat` is still unset, will make the failure
louder, not quieter.

---

## 5. Artisan commands

Verified against the `$signature` of every class in `src/Laravel/Console/`,
plus `src/Teleframe/Notify/NotifyCommand.php` — **21 commands total**.

| Command | What it does |
| --- | --- |
| `teleframe:login` | Interactive MTProto 2.0 login: user phone, QR code scan, or bot token. **Creates a credential** (see §3). |
| `teleframe:doctor` | Verify live MTProto connectivity. Needs no account. `--bot`, `--dc=2`. |
| `teleframe:poll` | Listen for Bot API updates over long-polling (local development). `--bot=`, `--timeout=30`, `--limit=100`. |
| `teleframe:vault-add-app {label}` | Store a my.telegram.org app (`api_id`/`api_hash`) in the encrypted DB vault. Prompts if the flags are omitted. |
| `teleframe:vault-add-account {label}` | Register a named user/bot account in the encrypted DB vault. `--app=`, `--type=user\|bot`, `--telegram-id=`, `--bot-token=`, `--dc=2`. |
| `teleframe:vault-list` | List vault apps + accounts. Labels only, no secrets. |
| `teleframe:vault-use-default {idOrLabel}` | Point `TELEFRAME_DEFAULT_ACCOUNT_ID` in `.env` at one vault account. |
| `teleframe:ingest` | Consume the Redis bus stream into Postgres truth. `--once`, `--max=0`. |
| `teleframe:ingest:gate {account}` | Session-register gate: ingest the big update chunk as a schema-correctness proof. `--only` verifies integrity without persisting the new watermark. |
| `teleframe:backfill` | Quota-aware history backfill into the Postgres truth. `--account=`, `--peer=*`, `--full`, `--discover`, `--state`, `--budget=25`, `--no-persist`, `--restart`. |
| `teleframe:daemon` | Multi-account supervisor: poll → Redis stream → Postgres ingest. `--once`, `--ingest-only`, `--poll-only`. |
| `teleframe:supervise` | The package's **own** process supervisor — keeps the long-running commands alive, so the host writes no `config/horizon.php` and no polling job. Supervises `daemon`, `ingest`, `tstore-work`, `relay` per `teleframe.supervisor.processes`. `--process=*`, `--once`, `--status`, `--ticks=`. |
| `teleframe:relay` | Obfuscated2 relay daemon. `--once`, `--host=`, `--socket=tcp\|websocket`, `--account=`. Non-loopback TCP binds are gated by `TF_RELAY_TCP_SECRET`. |
| `teleframe:backup {action}` | Encrypted Telegram-channel backup vault. `run\|restore\|verify\|status\|prune`. `--set=default`, `--passphrase=` (or `TELEFRAME_BACKUP_PASSPHRASE`, never logged), `--target=`, `--sample=5`. |
| `teleframe:tstore {action}` | Telegram-backed encrypted archive **and** the DB-dump surface. Actions: `buckets\|sync\|put\|get\|ls\|index\|verify\|prune\|work\|schedules\|backup\|schedule`. |
| `teleframe:notify {action}` | Notification/logger core. `send\|topics\|work\|watch\|schedules`. |
| `teleframe:app {action}` | Bot/user app framework. `register\|list\|calls\|run`. `--install`, `--app=`, `--call=`. |
| `teleframe:passport {action}` | Telegram Passport. `status\|nonce\|flush\|import`. `--user=`, `--file=`. |
| `teleframe:schema-audit` | Diff committed method schemas against a fresh regeneration. `--write`. |
| `teleframe:schema-update` | Fetch upstream schema sources, regenerate the artifact chain, stamp the layer manifest. `--no-fetch`, `--dry-run`. |
| `teleframe:regenerate` | Regenerate migrations/models/DTOs/factories from tracked TL schemes. `--force`, `--schemas=`, `--out=`, `--ship`, `--prune`. |

Notes:

- `teleframe:schema-update` and `teleframe:regenerate` are **maintainer**
  tools. They rewrite generated artifacts inside the package. A consuming
  app that only calls Telegram does not need them.
- `teleframe:app run` executes one scheduled call now;
  `teleframe:app calls --install` probe-installs the app-call schedules
  through the schedule seam.
- `teleframe:tstore backup` dumps the host DB to a channel;
  `teleframe:tstore backup --prune=N` keeps only the newest N runs.
  `teleframe:tstore schedule` inspects the schedule/watchdog.
- `teleframe:notify watch --register=TOPIC --every=N` registers a
  heartbeat watchdog; `--check` runs the no-show check.
- `teleframe:supervise` is the one command here that is **meant** to sit
  under a process manager forever. Every other long-running command in this
  table is something `teleframe:supervise` is designed to keep alive, so
  running both is redundant — pick one posture, not both. See §6.1a.

---

## 6. Scheduled and background work

The package ships **long-running commands, not scheduled jobs.** It does
not register anything in your `routes/console.php` or `Schedule` for you;
you decide how each loop is supervised.

### 6.1 The daemon — the normal production shape

`php artisan teleframe:daemon` is the whole mirror pipeline in one
process:

```
MTProto poll → Redis stream → Postgres ingest
```

It reads accounts from `config('teleframe.daemon.accounts')`, gives each
one an `AccountWorker` (poll + `RedisStreamSink`), supervises them with a
backoff ladder and time-slice rotation, and runs a single
`IngestConsumer` **in the same process** — after each account tick it
drains the Redis stream into Postgres. You do **not** need a separate queue
worker for single-server deployments.

Two behaviours worth knowing before you point a supervisor at it:

- **The `tf_accounts` table wins when it has rows.** If the table exists,
  is migrated and holds rows, the enabled rows become the live account
  set; the `daemon.accounts` config seed only supplies the dialable
  `session_string` for those `account_id`s. Registry rows with no matching
  seed entry are dialed through the host's `session_ref` → `SessionData`
  resolver seam **if one is bound**, and are warned-and-skipped otherwise.
  When the table is empty or not migrated, the config seed governs as-is.
- **It re-seats without a restart.** Every rotation the daemon re-reads the
  `tf_accounts` registry, diffs it against the seated worker set, and seats
  or stops workers for added/removed accounts, leaving unchanged accounts
  running with no reconnect.

Flags: `--once` (one supervision cycle per account, then exit),
`--poll-only`, `--ingest-only`.

Run it under a process supervisor (systemd, Supervisor, a container
`restart: unless-stopped`). It is not a cron job.

### 6.1a `teleframe:supervise` — or let the package do it

If you would rather not wire a worker pool at all, the package ships its own
supervisor and you run **one** command:

```bash
php artisan teleframe:supervise                              # every configured process
php artisan teleframe:supervise --process=daemon --process=ingest
php artisan teleframe:supervise --once                       # one tick, print the report, exit
php artisan teleframe:supervise --status                     # ops JSON, no process started
php artisan teleframe:supervise --ticks=3                    # bound the loop (diagnostics)
```

Which processes it supervises comes from `teleframe.supervisor.processes`
(default `daemon,ingest`), out of the closed catalog `daemon`, `ingest`,
`tstore-work`, `relay`. `--process=tstore-work` is how you opt the async
upload drain in. An unknown name is a **loud** failure — a supervisor that
silently supervises nothing looks exactly like a healthy one. Children are
reaped on teardown (SIGINT/SIGTERM), so stopping the supervisor does not
orphan them.

Three things to know before you point your monitoring at it:

- **`--status` only sees its own process.** A supervisor's rows live in the
  memory of the process doing the supervising, and a second `artisan`
  invocation cannot read another process's memory. A standalone `--status`
  run therefore reports `supervised: []` **even while your supervisor is
  running four processes**. The same is true of the dashboard ops snapshot
  (`GET <dashboard.prefix>/ops`) — it renders whatever
  `teleclient.supervisor.state` returns, and that binding is **unbound by
  default**. If you need a cross-process view, bind it yourself to a shared
  reader; otherwise read the supervisor's own stdout table, which is
  refreshed every 5 s tick and is the truthful source.
- **The bus half of the ops snapshot degrades honestly, not loudly.** With
  no usable Redis the snapshot reports `bus: false` rather than 500-ing the
  dashboard. That is a degraded ops view, not a healthy one — check the flag
  before you trust the rest of the snapshot.
- **Backoff and restart caps are config, not policy you inherit silently:**
  base delay 5 s, ceiling 300 s, `max_restarts=0` = unlimited. A process that
  crash-loops will be restarted forever by default. Set
  `TELEFRAME_SUPERVISOR_MAX_RESTARTS` if you would rather it give up and show
  up as `EXHAUSTED`.

This replaces, and does not supplement, the old "paste a `config/horizon.php`
and write a polling job" posture described in [docs/scaling.md](../scaling.md).
The package does **not** write a `horizon.php` into your app and does not
depend on `laravel/horizon`; if you use Horizon for your own queues, the two
coexist as long as you do not point Horizon at `teleframe:*` commands as well.

### 6.2 Ingest on its own

```bash
php artisan teleframe:ingest            # loop until SIGTERM/SIGINT
php artisan teleframe:ingest --once     # one consumeOnce() batch, exit
php artisan teleframe:ingest --max=100  # stop after 100 iterations
```

`--once` is the right shape for a cron entry or a one-shot drain. Without
`pcntl` (Windows) there is no signal handling and `--max` is the only stop,
so the command warns when the loop is unbounded. Prefer the daemon's
built-in consumer unless you are deliberately splitting poll and ingest
across two hosts — in which case run the poll side with
`teleframe:daemon --poll-only`.

### 6.3 Backfill

Backfill is **not** a daemon. It is a bounded, resumable crawl you invoke
on purpose.

```bash
# List every dialog, print it, write nothing.
php artisan teleframe:backfill --account=ACCOUNT_ID --discover

# Crawl one peer.
php artisan teleframe:backfill --account=ACCOUNT_ID --peer=@your_channel

# Crawl every dialog down to message id 1.
php artisan teleframe:backfill --account=ACCOUNT_ID --full
```

Peers come from `--peer` (repeatable: `"@username"`, numeric id, `-100…`)
or, with `--full`, from **every** dialog the account can see. Full history
needs the dialogs path, not `getDifference`: Telegram bounds the update
window, so an account's whole history can only be recovered by enumerating
dialogs (`messages.getDialogs`) and crawling each peer down to message id 1.

`--full` keeps working the queue until it drains (the per-pass budget still
halves for live-traffic headroom). Durable per-peer cursors let a throttled
crawl **resume** instead of restarting every peer at offset 0 and never
reaching message id 1. `--no-persist` is the explicit opt-out and it loses
progress on exit. `--restart` forgets every durable cursor for the account.

Every fetched page is stored through the normal ingest surface as a
`messages.messages` payload under the account's tenancy — deliberately not
`ingestResponse`, because the route-dedup key would collapse distinct pages
with identical shapes. The write path is keyed `(account_id, peer_type,
peer_id, id)`, so same-id messages from different chats never overwrite
each other.

### 6.4 The relay

`php artisan teleframe:relay` is a separate long-running process serving
obfuscated2 clients, terminating them at the account's real Telegram DC.
`--socket=websocket` runs the vault terminal instead (a `wss://…/apiws`
browser leg that takes a relay ticket). Treat it like the daemon: a
supervised process, not a cron entry.

### 6.5 Cron-shaped things that really are cron-shaped

- `teleframe:tstore backup` — the documented posture is literally
  `0 0 * * * cd $APP && php artisan teleframe:tstore backup`.
- `teleframe:backfill --full` — run it from cron/scheduler on your own
  cadence, respecting `--budget`.

---

## 7. Troubleshooting the first run

Every message below is quoted from the shipped source.

### `Telegram API ID and API Hash are required...`

`RuntimeException` from `TeleframeClient::user()`. Either
`TELEGRAM_API_ID` / `TELEGRAM_API_HASH` are unset in `.env`, or you did not
register a vault app and pass `--app=LABEL`. Register with
`teleframe:vault-add-app`, or set the two env keys.

### `tstore channel factory needs teleframe.tstore.account_id...`

`RuntimeException` from the channel factory bound at
`src/Laravel/Providers/TeleframeServiceProvider.php:475`. Set
`teleframe.tstore.account_id` to a real `account_id` from
`teleframe.daemon.accounts` (or point `TELEFRAME_TSTORE_ACCOUNT` at it), or
bind `TstoreCommand::CHANNEL_FACTORY_KEY` yourself. Until then
`TStore::buckets()` and `teleframe:tstore buckets` still work — only
`put`/`get` need the account.

### Notify silently doing nothing — or throwing on send

`teleframe.notify.default_chat` defaults to `''`. The facade resolves and
is callable, so nothing looks wrong until you send; the send then throws on
first transport use. This is deliberate ("loud, never silent-drop"), but
it looks like a hang if you don't know. Set `TELEFRAME_NOTIFY_CHAT` to a
`@channel` you actually administer, or per-call with
`PendingNotify::chat('@your_channel')`.

### `passport login not enabled (configure teleframe.passport)`

`PassportLoginException` from `PassportLoginService::login()`. Set
`teleframe.passport.enabled = true`, `private_key_path` to a `0600` PEM,
and — in production — `nonce_store` to a PSR-16 cache key so the nonce
survives from the issuing web session to the webhook. With the default
`nonce_store = ''` the registry is in-process, so a second PHP worker (or a
queue) will not see the nonce.

### No Redis / `teleframe:ingest` or `teleframe:daemon` cannot connect

The bus reads and writes through the `illuminate/redis` connection named by
`teleframe.bus.connection` (default `default`) using
`teleframe.bus.redis_client` (default `predis`). **The package does not ship
a Redis client** — `predis/predis` is in `require-dev` and `suggest`, not
`require` (see §1). Run `composer require predis/predis`, or set
`TELEFRAME_REDIS=phpredis` and install `ext-redis`. You also still have to
configure the host's own Redis service; the package does not run one. The
stream, group and reload-channel names come from `StreamSchema` and are
deliberately **not** configurable strings: do not rename them, they are
wire-compatible with the archived `teleclient` consumer.

### "No session" — `Telegram API ID … required` or an empty `authKey`

`Teleframe::user()` resolves its session from, in order: the `$session`
argument, then `teleframe.user_session` (`TELEGRAM_USER_SESSION`). If you
never ran `teleframe:login`, that is `null` and you are unauthenticated.
Run `teleframe:login` (§3) and either answer the `.env` prompt or
`--account=LABEL` to the vault.

If you called `teleframe:login` in a different directory than your app, it
wrote to *that* project's `.env`. `EnvFile::upsert(base_path('.env'), …)`
is app-relative.

### `teleframe:backup` uploads nothing

`teleframe.backup.sets.*.paths` is empty by default and **the runner
refuses to upload with no paths**. Add `base_path('…')` entries (the config
comments suggest `env('TELEFRAME_BACKUP_PATHS')`). Also check
`teleframe.backup.driver`: the default is `memory`, which is offline and
proves nothing. Set it to `telegram` and point `teleframe.backup.account`
at a `daemon.accounts` `account_id`.

### `StoreBackup::backup()` throws on first use

`teleframe.store.backup.database.driver` is `''` by default. The service
constructs; the dumper throws loud on first use. Set the `database.*` keys
(or leave them `''` to read the host's DB config at run time). Remember
there is deliberately **no** password config key — the dump subprocess reads
`MYSQL_PWD` / `PGPASSWORD` from its own environment.

### The `tg.miniapp` guard rejects everything

Two causes: `teleframe.bot_token` unset (it is the HMAC key), or
`auth_date` older than `teleframe.identity.miniapp_auth_max_age` (default
1800 s). A stale initData blob replayed from a test fixture is a replay, and
is meant to be rejected.

### `teleframe:supervise --status` says nothing is running

It is not lying about *your* supervisor — it cannot see it. A supervisor's
state lives in the memory of the supervising process, so a second `artisan`
invocation always reports `supervised: []`. Same for the dashboard ops page,
whose `teleclient.supervisor.state` binding is unbound by default. Use the
supervisor's own stdout table, or bind a shared reader. See §6.1a.

### `teleframe:notify.queue=amqp` throws on resolve

Expected, and it is loud on purpose: the Notify AMQP driver is not wired.
`sync` is the shipped default and the only working value. (`teleframe.tstore.queue=amqp`
*is* wired — that is a different seam.) See §2.2.

### The dashboard 403s

`teleframe.dashboard.middleware` defaults to `['web', 'auth']` — the host's
own login. A token-based host should pass its own guard:
`Teleframe::routes(prefix: 'api', middleware: ['auth:sanctum'])`. Remember
the group always also carries `tg.readonly`.

### `Route::telegramWeb()` 404s, or 401s

Two different failures, and the status code tells you which:

- **404** — `teleframe.telegram_web.enabled` is `false` by default, and the
  built static bundle under the package's `tgweb/dist` is **not shipped**
  (see the boundaries section of the root README). Enable it and run
  `bin/build-tgweb.sh`.
- **401 `{"message":"Unauthenticated."}`** — the route is up, but
  `tg.auth` refused the request because there is no authenticated Laravel
  user behind it. This is the intended deny-by-default posture, not a bug.
  A standalone session-less deployment must opt out explicitly with
  `->withoutMiddleware('tg.auth')`.

### The engine prints nothing, ever

That is correct. `teleframe.logging.logger` defaults to `''` ⇒
`NullLogger`. Bind `Psr\Log\LoggerInterface` in your own service provider
(it always wins over the config value) or set `TELEFRAME_LOGGER` to a
PSR-3 class FQCN.

---

## Where to go next

- [usage/README.md](README.md) — index of the five feature areas
- [quickstart.md](../quickstart.md) · [index.md](../index.md)
- The root README's **What version one does not do yet** section — read it
  before you plan around a feature
