You are auditing the PHP package at /home/me/Documents/projects/teleframe (Laravel + a raw MTProto engine) to find exactly what BLOCKS real first-release use of the RABBITMQ path. Do NOT write or edit any files. Read-only audit; report findings.

You own ONLY the RabbitMQ/AMQP surface. Investigate and report, with exact file paths and line numbers:
1. Where is AMQP/RabbitMQ used at all? Search for `amqp`, `RabbitMQ`, `PhpAmqpLib`, `AMQPStreamConnection`, `basic_publish`, `queue_declare`, `exchange_declare`. Is there a real publisher, a real consumer, or only config keys and tests?
2. Config: what config keys exist for it (look in `src/Laravel/config/teleframe.php` and any other config)? Are the keys read anywhere in `src/`? A key that is declared but never read is dead config — list those.
3. The recent commit `5509458c` was described as "made AMQP tests environment-independent". Find out what those tests actually assert. Do they assert real broker behaviour, or do they assert only that code paths return a stub/null when the broker is absent? If a test passes with no broker running, say so explicitly — that is a fake-green test.
4. Is there any retry, reconnect, backoff, or dead-letter handling for AMQP? What happens on a broker outage at publish time — silent drop, exception, or queue?
5. Is the AMQP path reachable from the real ingest/dispatch path (i.e. would a real update actually be published to RabbitMQ if a broker were configured), or is it only reachable from a test double?
6. Is the library `php-amqplib/php-amqplib` a real dependency in composer.json, and is it `require` or `require-dev`? If `require-dev`, the feature cannot work in a host's production install.

HARD CONSTRAINTS (inherit these, they are absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). Never suggest adding regex in those paths. `src/Laravel/**` and `src/Schema/**` and `src/Bot/**` may use regex.
- Do not run the full test suite or `composer verify` in your terminal. If you need tests, only a single focused file, ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`. Never start a RabbitMQ server or a docker container.
- Do not `git commit`, `git push`, or `git add` anything. Do not touch AGENTS.md.
- Do not propose renaming any existing wire key or config key that is documented in AGENTS.md.

Return a compact structured report:
- `WORKS`: genuinely functional, with file:line evidence.
- `FAKE-GREEN`: tests that pass without the real dependency, with file:line.
- `BROKEN`: wired but inert or silently wrong, ranked by blast radius × likelihood for a first real deployment. Each: file:line, what happens, what the user sees, minimal concrete fix.
- `MISSING`: what a real RabbitMQ-backed first release needs that does not exist.
Be specific and terse. No praise.

I'll audit the RabbitMQ/AMQP surface. Starting with the broad search.

Two AMQP surfaces (Store upload queue + Notify queue). Reading the implementation and configs.

No `php-amqplib` in composer.json — it uses the PECL `ext-amqp` instead. Reading both AMQP implementations.

The Store-side queue is real. Now the Notify side, which has a `FakeAmqpAdapter`.

Key question: does anything construct a **real** adapter for `AmqpNotificationQueue`? Checking the provider wiring.

The real ext-amqp adapter exists — an anonymous class in the provider. Reading it and the worker commands.

Now the tests and the config key read/write audit.

Checking config key declarations vs. actual reads.

Verifying the ingest-path reachability, the tstore consume-ack loss path, and dead-letter presence.

Verifying the fake-green claim empirically with one focused file.

A broker is actually running. Running the package's own live gate — decisive evidence.

Audit complete. One decisive extra: the package's own live gate passes against the broker on this box, so the tstore path is genuinely real.

# RabbitMQ/AMQP audit — `merezarezaei/teleframe`

**Scope note (answers Q5 first, because it reframes everything):** AMQP exists in exactly **two** places — the tstore media/backup upload queue and the notification queue. `grep` over `src/Teleframe/{Ingest,Bus,Daemon,Backfill,Handler}/` and `src/Core/` returns **zero** AMQP. The update bus is Redis streams (`tg:stream:updates`). If "RabbitMQ path" means *Telegram updates over a broker*, that does not exist in this repo.

## WORKS

- **Real publisher + consumer, `tstore.upload`** — `src/Teleframe/Store/Queue/AmqpUploadQueue.php:34-249`. Declare-before-publish (`:133-146`), durable topic exchange + durable queue (`:148-179`), `delivery_mode => 2` (`:144`), manual ack (`:110`). **Proven live:** `TELEFRAME_LIVE_AMQP=1 vendor/bin/phpunit tests/Store/Queue/AmqpUploadQueueTest.php --filter live_roundtrip` → `OK (1 test, 3 assertions)` against a real broker on `127.0.0.1:5672`.
- **A real ext-amqp adapter exists for notify** — an anonymous class built in the provider factory, `src/Laravel/NotifyServiceProvider.php:739-823`: real `declareExchange`/`declareQueue`/`bind`, dead queue bound to the same exchange under its own routing key (`:760-764`), real `publish`/`publishDead`/`get`/`ack`. Not a stub.
- **Notify retry + DL accounting is correct** — `src/Teleframe/Notify/AmqpNotificationQueue.php:164-189`: repost `attempts+1` to cap 3 (`:73`), then DL (`:166-170`), always **before** the finally-ack (`:139-141`). Nothing is lost between failure and ack.
- **Reconnect (store only)** — `AmqpUploadQueue.php:181-190` and `:192-212` check `isConnected()` and rebuild the channel/connection.
- **Loud refusal, no silent degrade to sync** — `AmqpExtension.php:120-127`, `AmqpUploadQueue.php:59-62`, `NotifyServiceProvider.php:724-729`.
- **No dead AMQP config.** All 10 keys are read: `teleframe.tstore.amqp.{host,port,vhost,user,password}` at `Providers/TeleframeServiceProvider.php:659-663` + `StoreBackupServiceProvider.php:359-363`; `teleframe.notify.amqp.*` at `NotifyServiceProvider.php:732-736, 881`. Declared at `config/teleframe.php:526-538` and `config/notify.php:222-228`.
- **guest/guest guard on the store path** — `AmqpUploadQueue.php:229-249`.

## FAKE-GREEN

1. `tests/Store/Queue/AmqpUploadQueueTest.php:35-42` — `setUp` skips **all 8 tests** when `ext-amqp` is absent. The commit's "green in BOTH environments" is true but loadless: on the CI image this file contributes 0 assertions and 0 failures.
2. `tests/Laravel/BackupQueueDriverTest.php:138-174` — `AmqpExtension::declare(true)` (`:150`) **lies** to the constructor about the transport, then asserts `brokerConfig()` (`:166-171`), which is a pure `array_merge` (`AmqpUploadQueue.php:75-84`) that dials nothing. It proves a config map is copied, never that a broker accepts a connection or receives a message. Verified green: `OK (7 tests, 19 assertions)`.
3. `tests/Notify/AmqpQueueTest.php` — whole file runs on `FakeAmqpAdapter` (`tests/Notify/FakeAmqpAdapter.php:14-56`), an in-memory array. No broker, no extension, no wire.
4. **The provider's real ext-amqp adapter (`NotifyServiceProvider.php:766-822`) has zero test coverage.** Its `get()` null-vs-`AMQPEnvelope` assumption (`:806-811`) and the delivery-tag int cast (`:820`) are unverified.

## BROKEN — ranked by blast radius × likelihood

1. **`tstore.upload` loses the file *and* the job on any handler failure.** `AmqpUploadQueue.php:107-111` acks in `finally` unconditionally ("ack regardless"), and there is **no DL for `tstore.upload`** (grep: no dead-letter in `src/Teleframe/Store`). The handler `StoreService::putFromJob()` throws on a bad source (`:189-191`, `:200-202`) and its own `finally` does `@unlink($job->sourcePath)` (`:213-215`). A transient upload failure unlinks the local file *and* acks the message. Unrecoverable, and the ledger row still reads healthy. **Fix:** ack only on handler success (requeue on throw), move the `@unlink` out of `finally` to the success path, and add a `tstore.upload.dl` queue bound as the notify path does.
2. **Notify AMQP never reconnects — one broker restart bricks the process for its lifetime.** The factory result is cached forever (`AmqpNotificationQueue::adapter():218-233`) and the anonymous class holds `readonly` objects off a single connection (`NotifyServiceProvider.php:766-771`). No `isConnected()` anywhere, unlike the store queue. Every publish/get after a broker restart targets a dead channel. **Fix:** hold the `AMQPConnection` and check `isConnected()` in `publish()`/`get()`, re-declaring on a new channel.
3. **No heartbeat, no socket timeouts, anywhere.** Config exposes only 5 keys (`config/teleframe.php:526-538`, `config/notify.php:222-228`); grep finds no `setHeartbeat`, no `prefetch`. A half-open connection is reported connected and detected only on write → a publish blocks for the OS TCP timeout. `AmqpUploadQueueTest.php:49-50` passes `connect_timeout`/`read_timeout`, but **config cannot express them**, so that protection is test-only. **Fix:** add `heartbeat`/`connect_timeout`/`read_timeout` keys, pass them in both providers' option maps.
4. **No retry/backoff at publish time on either path.** `AmqpUploadQueue::publish():133-146` has none; `connection():199-208` throws straight through. Notify's retry (`:164-172`) is consumer-side only. Broker outage at publish = hard exception, no backoff, no local spool. **Fix:** bounded retry in `publish()` (store) and in the provider's anonymous `publish()` (notify).
5. **Notify AMQP has no credential guard; the store path does.** `assertUsableIdentity()` is called only at `AmqpUploadQueue.php:198` (grep-confirmed sole call site). `config/notify.php:226-227` ships `guest`/`guest` and `NotifyServiceProvider.php:735-736` defaults to `guest` — a remote notify broker accepts stock credentials by default, and `tframe.notify` carries message briefs, context and targets. **Fix:** call the existing guard from `NotifyServiceProvider::amqp()` (a `src/Laravel` change — regex is permitted there; none needed).
6. **`auto` never selects RabbitMQ on a default install.** `amqpUsable():875-884` requires a host that is not `''`/`127.0.0.1`/`localhost`, and the shipped default *is* `127.0.0.1` (`config/notify.php:223`) → false. Worse, `resolveDriver():608-614` tries the Laravel queue **first**, and the Laravel installer writes `QUEUE_CONNECTION=database`. An operator who installs a broker, sets `TELEFRAME_NOTIFY_AMQP_HOST`, and leaves `queue=auto` silently gets Laravel's database queue. **Fix:** try `amqpUsable()` before the Laravel branch when an amqp host is explicitly configured, and put the amqp-skip reason into the report array.
7. **No long-running consumer.** `NotifyCommand::work()` (`src/Teleframe/Notify/NotifyCommand.php:127-146`) and `TstoreCommand::work()` (`src/Laravel/Console/TstoreCommand.php:367-381`) drain `--max=N` and exit. No loop, no `--daemon`, no `queue:work` bridge. `docs/usage/notify.md:162` and `docs/usage/store-backup.md:103` show only the one-shot drain and never tell the operator to wrap it.
8. **A poison job aborts the whole notify drain.** `AmqpNotificationQueue::consume()` rethrows at `:138`; `NotifyCommand::work()` has no try/catch. The job itself is safe (reposted/DL'd first) but the rest of the batch is skipped. **Fix:** catch per-job in the command's handler closure.

**Doc drift (minor):** `docs/usage/integration.md:283` documents `tstore.amqp` defaults as `guest`/`guest`; config ships `''` (`config/teleframe.php:536-537`).

## MISSING

- **Q6 answer: neither library is present.** `php-amqplib/php-amqplib` is **not** a dependency — the transport is the PECL `ext-amqp` exclusively (hence no `basic_publish`/`queue_declare`/`AMQPStreamConnection`; the code uses `declareQueue`/`declareExchange`/`publish`). And **`ext-amqp` appears nowhere in `composer.json`** — not `require`, not `require-dev`, not even `suggest` (grep: *not present at all*). It is an undeclared system extension with zero install signal for a host. **Fix:** add `"ext-amqp": "Pecl AMQP — required by the tstore/notify RabbitMQ queue drivers"` to `suggest`.
- A dead-letter queue for `tstore.upload` (see BROKEN 1).
- **Broker-level dead-lettering.** Neither queue declares `x-dead-letter-exchange`/`x-dead-letter-routing-key`. The notify DL is a hand-rolled second
