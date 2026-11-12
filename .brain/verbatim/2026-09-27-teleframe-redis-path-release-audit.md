You are auditing the PHP package at /home/me/Documents/projects/teleframe (Laravel + a raw MTProto engine) to find exactly what BLOCKS real first-release use of the REDIS path. Do NOT write or edit any files. Read-only audit; report findings.

You own ONLY the Redis surface. Investigate and report, with exact file paths and line numbers:
1. The Redis stream Bus: `src/Teleframe/Bus/` — stream key `tg:stream:updates`, consumer group `teleclient`, route table `tg:bus:routes`, dead-letter `tg:stream:dead-letter`. Does publishing, route resolution, consumer-group creation, and dead-lettering actually work end to end? Is the group created if missing? Is there ack/reclaim of unacked messages? What happens on consumer crash (pending entries)?
2. The CACHE layer: search for any PSR-16 cache usage (`src/`, container bindings for `Psr\Simple\Cache\CacheInterface` / `Illuminate\Contracts\Cache\Repository`). Which keys are cached, with what TTL, and which are recomputed every time (cache never written = dead cache)?
3. HOT RELOAD: the account reload signal on the reload channel mentioned in AGENTS.md and `src/Teleframe/AccountLifecycle/`. Is it published on account add/remove/bot add, and is there a subscriber that actually applies the reload? Or is it published with nobody listening?
4. SESSION store: `src/Core/MTProto/SessionData.php` and any Redis-backed session persistence. Is the session written to Redis, or only to a local file/vault? Is there a real read path?
5. REALTIME/presence: `src/Teleframe/Realtime/` (PresenceFeed, CentrifugoBridge, ChannelNames, HttpCentrifugoBridge) and `src/Laravel/Realtime/`. Which path is real and which is stubbed?
6. Redis driver resolution: does the package work with phpredis AND predis? Any hardcoded client assumptions?

HARD CONSTRAINTS (inherit these, they are absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). Never suggest adding regex in those paths. `src/Laravel/**` and `src/Schema/**` and `src/Bot/**` may use regex.
- Do not run the full test suite or `composer verify` in your terminal. If you need to run tests, only a single focused file, and ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Do not `git commit`, `git push`, or `git add` anything. Do not touch AGENTS.md.
- Redis wire keys `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter key, and the reload channel name are FROZEN — never propose renaming them.

Return a compact structured report:
- `WORKS`: what is genuinely functional, with file:line evidence.
- `BROKEN`: what is wired but inert, dead, or silently wrong — ranked by blast radius × likelihood for a first real deployment. For each: file:line, what happens, what the user sees, and the minimal concrete fix.
- `MISSING`: what a first release genuinely needs that does not exist at all.
- `TESTS`: which of the above have zero test coverage.
Be specific and terse. No praise, no summary of the file tree.

I'll audit the Redis surface. Starting with a broad read of the relevant surfaces.

Audit complete.

# Redis Surface Audit — Teleframe

## WORKS

| Surface | Evidence |
|---|---|
| **Publishing** | `src/Teleframe/Bus/RedisStreamSink.php:31-39` — `xadd` canonical triple `{account_id, update(JSON), ts}`. Wired for real: `src/Laravel/Console/DaemonCommand.php:391` builds the sink per seated account; `AccountWorker::run($sink)` at `src/Teleframe/Daemon/AccountWorker.php:107,116`. |
| **Entry codec** | `src/Teleframe/Bus/StreamSchema.php:48-103` — fixed key order, `JSON_INVALID_UTF8_SUBSTITUTE`, non-leaking error messages. Solid. |
| **Route resolution** | `src/Teleframe/Bus/RouteTable.php:53-66` prefix match, zero-regex, reads `tg:bus:routes`. Real writer exists: `src/Teleframe/Teleframe.php:222`. |
| **Route fan-out → handler pipeline** | `src/Teleframe/Bus/IngestConsumer.php:307-320` (`xadd` target + `onRouted` + ack). Wired in production: `DaemonCommand.php:736-744`. This is the **only** live route into handlers. |
| **Dead-lettering on poison + retry cap** | `IngestConsumer.php:293-305` (undecodable → DL + ack), `:337-361` (3 strikes → DL `reason=ingest-failed` + ack). Strike ledger persists in Redis (`tg:bus:strikes`, `IngestConsumer.php:377-385`). |
| **Both Redis drivers** | `src/Teleframe/Bus/LaravelRedisAdapter.php:39-89` normalizes xadd/xreadgroup/xack arg order + reply shape for phpredis and predis. Predis `XREADGROUP::setArguments` injects the `GROUP/COUNT/BLOCK/NOACK/STREAMS` keywords itself, so the token list at `:52-55` is correct. **phpredis and predis both work.** Verified live-redis (skipped when no server). |
| **Consumer-group creation — in the daemon** | `DaemonCommand.php:151` → `:703-714` `XGROUP CREATE … MKSTREAM`, BUSYGROUP tolerated. |
| **Redis-2 routing cache** | `src/Teleframe/Ingest/UpdateRoutingCache.php:42-72` refresh + reload publish; observer registered unconditionally at `TeleframeServiceProvider.php:776`. Real. |
| **Realtime bridge (when configured)** | `HttpCentrifugoBridge.php:16-24` (phpcent), `ChannelNames.php:21-30`, `UpdateStoredCentrifugoListener.php:33-61`, bound+listened at `TeleframeServiceProvider.php:508-528, 877`. `PresenceFeed` bound and called from `RelayPresenceController.php:52`. Real, gated on `teleframe.realtime.url`. |

---

## BROKEN (ranked: blast radius × likelihood)

### 1. `teleframe:daemon` in its DEFAULT mode never drains the bus — nothing is ever ingested
`src/Laravel/Console/DaemonCommand.php:41-42` claims "after each account tick, a `consumeOnce()` pass drains the Redis stream". **False.** `consumeOnce()` appears only at `DaemonCommand.php:747,757`, both inside `runIngestLoop()` — the `--ingest-only` branch. In normal mode and `--poll-only` the daemon only *produces*; `AccountWorker` (`src/Teleframe/Daemon/AccountWorker.php:107-116`) has no consumer. Verified: repo-wide `consumeOnce` grep has zero other production call sites.
- **User sees:** a healthy-looking daemon, `teleframe:doctor` silent, `tg:stream:updates` growing forever, `tf_messages`/`tf_users`/`tf_chats` all empty, no handlers, no Centrifugo events. The single most damaging failure mode.
- **Fix:** move the `IngestConsumer` construction out of `runIngestLoop()` into `handle()`, and drain one `consumeOnce()` per rotation from `DaemonCommand::reseatAccounts()` (or from the `onLoop` callback registered at `:447`). Delete the now-false docblock at `:41-42`.

### 2. `teleframe:ingest` (the documented separate-process deployment) never creates the consumer group → instant fatal
`src/Laravel/Console/IngestCommand.php:32-69` resolves the consumer and calls `consumeOnce()`. No `XGROUP CREATE` anywhere in the file. `IngestConsumer::consumeOnce()` calls `xreadgroup` unguarded at `IngestConsumer.php:134-152`.
- **User sees:** `NOGROUP No such key 'tg:stream:updates' or consumer group 'teleclient' in XREADGROUP` on first run, thrown out of the command; the loop never starts.
- **Fix:** add a `BUSYGROUP`-tolerant `XGROUP CREATE … MKSTREAM` to `IngestCommand::handle()` before the first `consumeOnce()`. Better: put it in a new `IngestConsumer::ensureGroup()` and call it from both commands so the invariant lives in one place.

### 3. `LaravelRedisAdapter` has no `xpending`/`xautoclaim`/`xrange`/`xdel` → reclaim, replay and DL-visibility are all dead in production
Verified by reflection: the adapter's only public methods are `del, expire, hget, hgetall, hset, llen, publish, subscribe, xack, xadd, xreadgroup`.
- `IngestConsumer.php:180-184` — `reclaimStalePending()` returns `[]` at the `method_exists` guard. **Consumer crash orphans are never reclaimed from a different-named consumer.** The `0`-minId own-pending batch only covers same-name orphans, and `StreamSchema::CONSUMER` is a hardcoded `'ingest-1'` (`StreamSchema.php:24`), so two daemons or a scaled `teleframe:ingest` share one consumer name and *mask* each other's PEL.
- `IngestConsumer.php:239-244` — `replayDeadLetter()` **throws `LogicException`** on a real Redis. There is no artisan command that calls it, so a poisoned DL stream is permanent with no operator remedy.
- `src/Teleframe/Supervisor/OpsReadModel.php:158-160` — `method_exists($redis,'xrange')` is false → the ops dashboard shows `dead_letter: unavailable` forever while entries pile up.
- **Fix:** add `xpending`/`xautoclaim`/`xrange`/`xdel` to `LaravelRedisAdapter` (each needs the same predis/phpredis normalization; `xautoclaim` returns `[nextId, entries, deletedIds]` — predis RESP2 vs phpredis associative — the existing `normalizeEntries()` at `IngestConsumer.php:461-482` already tolerates both).

### 4. Hot reload is published to `tg:bus:reload` and nobody is listening in production
Publishers: `AccountLifecycleObserver.php:88-98` (kind `accounts`) and `UpdateRoutingCache.php:66-69` (kind `routing`). Sole subscriber: `DaemonCommand.php:459-468`, which calls `$this->busAdapter()->subscribe(...)` — and `LaravelRedisAdapter::subscribe()` **throws `LogicException` by design** (`LaravelRedisAdapter.php:108-116`). The throw is swallowed at `DaemonCommand.php:465`, so the watcher is silently never armed.
- **User sees:** nothing. No error, no log. `reloadRequested` (`:483`) is never set; the `info('Reload signal received…')` at `:502` is unreachable. The registry re-read at `:506` masks it, so account re-seat appears to work — the pub/sub half is pure decoration. All the `tg:bus:reload` tests pass only because they bind `ArrayRedis`, which has a synchronous loopback `subscribe()`.
- **Fix:** either add a non-blocking `psubscribe` loop to `LaravelRedisAdapter` returning a worker handle, or drop the channel publish and document `redis-cli publish tg:bus:reload` as operator-only. Do not pretend the loopback semantic is available.

### 5. `UpdateDedup` is dead code — zero production callers
`src/Teleframe/Bus/UpdateDedup.php:18-49` claims it "prevents duplicate processing when … the Redis stream redelivers on consumer crash." Repo-wide grep: the only reference outside itself is `tests/Bus/UpdateDedupTest.php`. `IngestConsumer` never imports it.
- **User sees:** at-least-once redelivery on every crash mid-batch (documented at `IngestConsumer.php:63-64`) silently produces duplicate mirror writes. Partially masked by `MirrorFactWriter` upsert, but `UpdateStored` double-fires.
- **Fix:** call `UpdateDedup::seen()/mark()` on the ingest path keyed by a hash of `$fields['update']` + `account_id`, or delete the class and correct the docblock.

### 6. `tg:bus:strikes` grows without bound
`IngestConsumer.php:390` `clearStrike()` does `hset(STRIKES_KEY, $entryId, '0')` on **every successful entry** (`:363`). The `expire(STRIKES_KEY, 3600)` call is only inside `strike()` (`:382`), which runs only on failure. A consumer that never throws creates the hash with one permanent field per entry and never sets a TTL.
- **User sees:** silent unbounded Redis memory growth proportional to lifetime update volume. `OpsReadModel.php:118` then HGETALLs the whole thing on every ops page load.
- **Fix:** in `clearStrike()`, use `hdel` (needs `hdel` on the adapter) or set the key TTL on the write path. Cap the hash (`HSETNX` + periodic trim) or move to a per-entry key with TTL.

### 7. `tg:stream:updates` is never trimmed
`RedisStreamSink.php:31` and `IngestConsumer.php:310,266` all `XADD` with `*` and no `MAXLEN`. `xack` only clears the PEL, never the stream. Repo-wide grep: **zero** `xtrim`/`MAXLEN` in `src/`. `src/Teleframe/Ingest/TtlJanitor.php:24-28` sweeps SQL TTL columns, not Redis, and its table list is deliberately empty.
- **User sees:** `XLEN tg:stream:updates` = every update ever received, forever, per tenant. Redis OOM on a first real deployment within days.
- **Fix:** `XADD … MAXLEN ~ <N>` on the sink (approximate trim is O(1)); needs the `xadd` signature to accept options, or one `xtrim` call per cycle in the consumer.

### 8. The DB account registry is unusable out of the box — no default session resolver
`DaemonCommand::SESSION_RESOLVER_KEY = 'teleclient.daemon.session-resolver'` (`:101`) is **never bound by the package** (grep: only the const and one test that injects it). `resolveAccounts()` at `:285-294` therefore skips every registry row: *"has no dialable credentials (config seed) and no session resolver — skipped."*
- **User sees:** add an account through `tf_accounts` / the dashboard, run the daemon, and it is silently skipped. The only working path is `config('teleframe.daemon.accounts')` with an inline `session_string` — which means credential-bearing env vars, contradicting the repo's own `.env`-must-never-be-committed rule.
- **Fix:** one binding in `TeleframeServiceProvider::register()`:
  `fn () => fn (string $ref) => ($a = TelegramAccount::query()->find((int) $ref))?->getAttribute('session') ? SessionData::importString($a->getAttribute('session')) : null`.
  The loader logic already exists, correct and documented, at `src/Laravel/Services/RelaySessionResolver.php:86-98` — it is simply not reused for the daemon.

### 9. `UpdateStored` never fires by default → handlers, Centrifugo and TStore are all dead on the normal path
`UpdateRouter::mode()` defaults to `MODE_STORE_ONLY` (`src/Teleframe/Ingest/UpdateRouter.php:122,126`) → `RoutingEventGateway::emit()` returns false without dispatching (`src/Teleframe/Ingest/RoutingEventGateway.php:53-55`), and `MirrorUpdateIngester.php:68-70` gates on the same. Worse, `AccountRouteSeeder::seed()` **actively writes** the catch-all `(0,0)` rule as `store_only` (`src/Teleframe/Ingest/AccountRouteSeeder.php:42-52`), cementing it.
- Repo-wide grep: **nothing in `src/` ever writes `MODE_ACT_ON`**. The only route that reaches the handler pipeline is the `tg:bus:routes` `onRouted` path (`DaemonCommand.php:742`).
- **User sees:** a host registers `onMessage('updateNewMessage', …)`, receives nothing, with no config to change. The `RoutingEventGateway.php:28` docblock ("unclassified peers default to act_on via the router") directly contradicts the code.
- **Fix:** ship the missing write path — an `act_on` setter (HTTP endpoint or `teleframe:observe` console command) writing to `tg_update_routing`, which the existing `RoutingSettingsObserver` (`:63-67`) already hot-reloads into Redis. Correct the docblock at `RoutingEventGateway.php:28`.

### 10. `teleframe.bus.redis_client` is inert dead config
`src/Laravel/config/teleframe.php:334-336` declares `redis_client => env('TELEFRAME_REDIS','predis')`. Grep: **no reader anywhere**. The provider uses only `teleframe.bus.connection` (`TeleframeServiceProvider.php:225-229`). `docs/usage/integration.md:262` still tells users to set `TELEFRAME_REDIS=phpredis` — that env var changes nothing.
- **User sees:** sets the var, still gets predis. Silent. The bus *does* honor both drivers regardless, so this is a docs/UX defect, not a runtime one.
- **Fix:** delete the key and the `integration.md` line, or thread it into `$manager->connection($connection, ['client' => …])`. The config comment at `:307-322` already self-documents it as dead — the docs were never updated.

### 11. `teleframe:doctor` has no Redis or bus check
`grep` for `redis|bus|stream` in `src/Laravel/Console/DoctorCommand.php` returns nothing. Combined with finding 1 and 2, a first-release operator has no way to learn any of this.
- **Fix:** add a bus probe: `PING`, `XLEN tg:stream:updates`, `XINFO GROUPS tg:stream:updates` (is `teleclient` present?), and report `tg:stream:dead-letter` size.

---

## MISSING

| Gap | Detail |
|---|---|
| **Default session resolver** | Finding 8. One ~8-line binding; the implementation exists at `src/Laravel/Services/RelaySessionResolver.php:86-98`. |
| **`act_on` write path** | Finding 9. No HTTP route, no console command, no seeder that ever produces `MODE_ACT_ON`. |
| **Redis stream trim policy** | Finding 7. No `MAXLEN` anywhere. |
| **Multi-consumer identity** | `StreamSchema::CONSUMER = 'ingest-1'` (`StreamSchema.php:24`) is a hardcoded constant shared by every process. No way to run N ingest workers without PEL corruption, and with finding 3 fixed, no way to reclaim across names. |
| **Dead-letter operator surface** | `replayDeadLetter()` is unreachable (`IngestConsumer.php:237`) and throws on a real adapter. No `teleframe:ingest --replay-dead-letter`, no DL inspection command. Only the ops HTTP page, which is itself blind (finding 3). |
| **Redis-backed session store** | None. `src/Core/MTProto/SessionData.php` is a stateless DTO (`:13-22`); persistence is the Eloquent `encrypted` column on `src/Teleframe/Vault/TelegramAccount.php:60-71` (MySQL/Postgres) or the vault chunk store. Read path exists via `RelaySessionResolver`; the daemon's does not (finding 8). |
| **Bus health probe** | Finding 11. |
| **Multi-node cache store** | Every PSR-16 consumer (`ReplayDedup` `teleframe.handler.seen`, `EchoEliminator`, `RelaySessionRegistry` `relay:session:*`, `StageState`, `SelfOriginatedClassifier`) resolves the host's **default** `CacheInterface` (`TeleframeServiceProvider.php:141,314,425`). Nothing binds it to the Redis store. A default Laravel install is `database`/`file` — per-node, so replay-dedup and self-send echo suppression silently fail across a scaled `teleframe:ingest` fleet, and `relay:session:index` (300s TTL, `RelaySessionRegistry.php:37,49`) desyncs per node. Nothing in the package warns about this. |

---

## TESTS (zero / misleading coverage)

| Item | Status |
|---|---|
| **`reclaimStalePending`** | **Misleading.** `tests/Bus/IngestConsumerTest.php:273,309` exercise it against `ArrayRedis`, which *has* `xpending`/`xautoclaim` (`tests/Support/ArrayRedis.php:188,224`). `LaravelRedisAdapter` does not. Green tests, dead code. |
| **`replayDeadLetter`** | **Misleading.** `IngestConsumerTest.php:331` replays against `ArrayRedis` (has `xrange`/`xdel`, `:265,293`). `:379-448` asserts the `LogicException` — i.e. the test *proves* it is broken and ships it. |
| **`teleframe:ingest` consumer-group creation** | **None.** `tests/Console/IngestCommandTest.php` binds a `FakeIngestConsumer`; the group is never exercised. |
| **Daemon drains the bus in default mode** (finding 1) | **None.** No test asserts a daemon-mode run ingests anything. `tests/Control/DaemonLiveReseatTest.php` and `DaemonAutoRegistrationTest.php` only cover the ArrayRedis re-seat + reload-publish halves. |
| **Hot reload pub/sub against a real driver** | **None.** `tests/Control/DaemonAutoRegistrationTest.php:214`, `DaemonLiveReseatTest.php:205`, `AccountLifecycleObserverTest.php:47` all subscribe on `ArrayRedis` loopback. The `LaravelRedisAdapter::subscribe()` throw at `:108-116` is only asserted negatively (`tests/Bus/LaravelRedisAdapterTest.php:86`). |
| **Ops DL visibility** | **None.** `tests/Supervisor/OpsReadModelTest.php` uses the `ArrayRedis` double, so the `method_exists` degradation at `OpsReadModel.php:158` is never observed. |
| **`UpdateDedup`** | `tests/Bus/UpdateDedupTest.php` — unit tests for a class with **no production caller**. Worst kind of green. |
| **`tg:bus:strikes` growth** | **None.** No test asserts the hash is bounded or that a TTL exists on the success path. |
| **Stream trim** | **None.** No test asserts `XLEN` stays bounded. |
| **`act_on` routing** (finding 9) | **None.** No test asserts that a real `act_on` rule produces an `UpdateStored` event end-to-end from the daemon. `tests/Ingest/RoutingEventGatewayTest.php` injects a fake dispatcher. |
| **Session resolver** (finding 8) | `tests/Control/DaemonAutoRegistrationTest.php:188` injects the resolver as a test double. The missing *default* is untested by definition. |
| **Cache store is Redis** | **None.** No test asserts `CacheInterface` resolves to a shared store, so the per-node `ArrayCache`/file-store failure mode is invisible. |
