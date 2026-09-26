# Subagent report `ses_f84f4049cffeyiNakoRKFUBks0`

- agent: `explore`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Map teleclient update handler flow (@explore subagent)
- started: 2026-09-07T08:46:17Z
- messages: 35
- tokens in/out/reasoning: 118166/15221/0

---

Research complete. Here is the full report.

---

# teleclient — Update Flow Map & Handler-Approach Report

**Scope:** `/home/me/Documents/projects/tele/teleclient` (read-only), with the upstream engine at `/home/me/Documents/projects/tele/teleframe` (vendored as a path-repo symlink: `vendor/merezarezaei/teleframe → ../../../teleframe/`). All paths relative to the teleclient root unless prefixed `teleframe/`.

---

## 1. Update lifecycle diagram (stage → class:line)

```
TELEGRAM SERVER (MTProto)
   │
   │  updates.getDifference (pts/date/qts/seq state machine)
   ▼
[PRODUCE] teleframe UpdatePollerService::pollUser()
          teleframe/src/Laravel/Services/UpdatePollerService.php:240
          ├─ fetchUserDifference()           :303  (difference/slice/tooLong/empty state machine)
          ├─ streamUserPayload()             :399  (other_updates → wrapped new_messages, Madeline order)
          └─ processUpdate()                 :540
                │  $this->sink->handle($update, $source)   :547
                ▼
          teleclient RedisStreamSink::handle()            src/Bus/RedisStreamSink.php:27
          └─ xadd("tg:stream:updates", {account_id, update(JSON), ts})  :31-39
                │  (codec: StreamSchema::encode/decode    src/Bus/StreamSchema.php:38,57)
                │
   ┌──────────┴──────────────────────────────────────────────────────┐
   │ REDIS STREAM  tg:stream:updates   (group "teleclient", consumer │
   │ "ingest-1"; consts StreamSchema.php:20-30)                      │
   └──────────┬──────────────────────────────────────────────────────┘
              │
[SUPERVISE] Daemon::run()                             src/Daemon/Daemon.php:90
   round-robin 30s slices, 2/5/15/60s isolation ladder, all-fail → exit 1
   └─ AccountWorker::run(sink, shouldStop)             src/Daemon/AccountWorker.php:99
        ├─ AccountPoller (subclass of UpdatePollerService;
        │  errorLoopAction → always rethrow)           src/Daemon/AccountPoller.php:25
        ├─ stopAware scope wrapper (per-RPC stop check) src/Daemon/AccountWorker.php:154
        └─ failure policy: FloodWait sleep :134, DC rebuild :129, 3-strike rethrow :140
   (Daemon has no redis; sink injected by HOST-written bootstrap — docs/bus.md:117-148)

[CONSUME] artisan teleclient:ingest                    src/Console/IngestCommand.php:33
   └─ IngestConsumer::consumeOnce()                    src/Bus/IngestConsumer.php:75
        ├─ xreadgroup pending-retries batch ('0')      :81-86
        ├─ xreadgroup fresh batch ('>')                :87-91
        └─ handleEntry(entryId, fields)                :116
             ├─ decode fail (poison)  → xadd DL + ack  :119-127
             ├─ RouteTable::match() hit → xadd(target, fields verbatim) + ack  :129-137
             ├─ default path: Teleclient::ingest(update, account_id)          :140
             │    + optional onStored(root, accountId) hook                   :142-144
             ├─ ingest throw → strike counter; <3 → leave pending (retry next cycle) :145-148
             │                 ≥3 → xadd DL {reason=ingest-failed, error} + ack :150-155
             └─ success → ack                                            :158-160

[PERSIST] Teleclient::ingest()                         src/Teleclient.php:36
   └─ UpdateIngestor::ingest(payload, accountId)       src/Ingest/UpdateIngestor.php:180
        ├─ PayloadWalker::walk() (depth-first, parents-first)  :182; src/Ingest/PayloadWalker.php:18
        ├─ DB::transaction — bottom-up writeNode (deepest first) :194-221; writeNode :296
        │    ├─ IdentityLock::acquire (pg advisory xact lock)    :354-359; src/Ingest/IdentityLock.php:44
        │    ├─ anchor upsert / discriminator update             :362-387
        │    ├─ instance fill-only upsert                        :389-392
        │    └─ vector child-row upserts (post-pass)             :211-218, 534-563
        └─ event(new UpdateStored($root, $accountId)) POST-COMMIT :223

[REACT]  ← the only places business logic can hook in
   A. Laravel listeners on Ingest\Events\UpdateStored   src/Ingest/Events/UpdateStored.php:15
      (public readonly TlInstanceModel $model, public readonly int $accountId)
   B. RouteTable diversions: app reads its own target stream (e.g. XREADGROUP tg:target:messages)
      RouteTable::set('updateNewMessage*', 'tg:target:messages)  src/Bus/RouteTable.php:38
   C. Plain Eloquent queries over generated tl_* models
```

**Secondary entry paths (bypass parts of the pipeline):**

- **Backfill** (pull, not push): `teleclient:backfill` → `BackfillWorker::process` (src/Backfill/BackfillWorker.php:71) → `UserAccountScope::getHistory` (src/Console/BackfillCommand.php:163) → default writer wraps pages in a synthetic `messages.messages` envelope and calls `UpdateIngestor::ingest` directly (src/TeleclientServiceProvider.php:94-113). **Never touches the bus**; fires `UpdateStored` like any ingest.
- **App-push**: host app calls `Teleclient::ingest` / `ingestResponse` directly (README.md:55-58).
- **Teleframe-native paths never consumed by teleclient** (zero references, verified by grep): `EventDispatcherSink` → `TelegramUpdateReceived` Laravel event (teleframe/src/Laravel/Services/EventDispatcherSink.php:33), the Bot API long-poll `pollBot` (teleframe UpdatePollerService.php:189), and the webhook controller `TelegramWebhookController` (teleframe/src/Laravel/Http/Controllers/TelegramWebhookController.php:45).

---

## 2. The current "handler approach", named precisely

**A three-stage pipeline of three different handler patterns in series:**

1. **Push-to-sink at the transport** (teleframe): a synchronous `updates.getDifference` long-poll loop where each raw update is *pushed* into an implementation of `UpdateSinkInterface::handle(array $update, ?string $source): bool` (teleframe/src/Core/Contracts/UpdateSinkInterface.php:25). teleclient's implementation is a fire-and-forget Redis append that always returns `true` (src/Bus/RedisStreamSink.php:27-42).

2. **Durable queue consumer** (teleclient Bus): `IngestConsumer` is an **at-least-once Redis Streams consumer-group worker** (XREADGROUP/XACK, pending-entry retry, 3-strike dead-letter) — src/Bus/IngestConsumer.php:75-162.

3. **Postgres-as-truth with events-out, no handler framework** (teleclient Ingest): the "handler" for the default path is the database itself plus a Laravel event. This is stated design, not accident:
   - README.md:183 — "**Update handlers belong to your app.** This package emits `UpdateStored` events and routes stream entries; it deliberately ships no handler framework. The relational mirror is the contract."
   - Roadmap non-goals: "Handler DSLs / business logic (app's job — we emit Laravel events)" (docs/superpowers/specs/2026-08-28-master-roadmap.md:23).
   - Cross-phase contract: "Events OUT: Laravel events carrying Eloquent models (app layer consumes)" (roadmap:71); "arrays-in/models-out" (P2 plan:15).
   - docs/ingest.md:6 — "Pure transform + storage: no fetching, no handler logic."

So, in one sentence: **poller-push → sink-callback → Redis stream (at-least-once queue) → idempotent relational persistence → in-process Laravel event dispatch, with an optional verbatim stream-forwarding router as the alternative to persistence.** There is no `Handler`/`UpdateHandler`/`dispatchUpdate` class anywhere in teleclient `src/` (grep confirms: "handler" appears only for signal handlers and the redis subscribe callback).

---

## 3. Developer-facing extension surface (exact API)

**Event listener (primary reaction point):**
- Class `MeRezaRezaei\Teleclient\Ingest\Events\UpdateStored` — `public readonly TlInstanceModel $model`, `public readonly int $accountId` (src/Ingest/Events/UpdateStored.php:20-24); traits `Dispatchable` + `SerializesModels` (queueable by the host). Fired at src/Ingest/UpdateIngestor.php:223, once per actual write pass; route-dedup-skips do not re-fire it (docs/ingest.md:88-93).

**Public API (container singleton, bound at src/TeleclientServiceProvider.php:47):**
- `Teleclient::ingest(array $update, int $accountId): TlInstanceModel` — src/Teleclient.php:36
- `Teleclient::ingestResponse(string $method, array $params, array $response, int $accountId): ?TlInstanceModel` — src/Teleclient.php:50
- `Teleclient::user(int $accountId, int $tgId): ?TlUser`; `EntityAggregator::chat()/channel()` — src/Teleclient.php:60, src/Ingest/EntityAggregator.php:64,73

**Bus routing (config-defined, hot):**
- `RouteTable::set(string $pattern, string $target): void` (src/Bus/RouteTable.php:38) over Redis hash `tg:bus:routes`; prefix-only match on `update['_']`, first pattern in hash order wins, bare `*` catches all (src/Bus/RouteTable.php:53-66). Reload ping: `publish tg:bus:reload` (StreamSchema.php:28-30).
- Config keys: `teleclient.bus.{stream,group,reload_channel,connection,redis_client}` (config/teleclient.php:63-69); daemon account registry `teleclient.daemon.accounts` (config/teleclient.php:71-79).

**Consumer CLI:** `php artisan teleclient:ingest [--once] [--max=N]` (src/Console/IngestCommand.php:22-24); consumer swappable via container key `IngestCommand::CONSUMER_CLASS` (src/Console/IngestCommand.php:20).

**Daemon bootstrap (host-written, not shipped):** the documented pattern — `new Daemon($accounts, fn($account) => new class{ run() { (new AccountWorker($account))->run($sink, $shouldStop); } })` with `new RedisStreamSink(new LaravelRedisAdapter($redis), $accountId)` (docs/bus.md:117-148). Cursor: persist `AccountWorker::lastSequenceState()` (`{pts,date,qts,seq}`, src/Daemon/AccountWorker.php:89) and pass back as the 3rd ctor arg (src/Daemon/AccountWorker.php:65).

**Container seams:** `BackfillCommand::SCOPE_RESOLVER_KEY` / `INGESTER_KEY` (src/Console/BackfillCommand.php:35,38), `RedisConnectionContract` binding (src/TeleclientServiceProvider.php:49-68).

**How a developer reacts to an incoming message today:** register a Laravel listener for `UpdateStored` in the host app (e.g. `Event::listen(UpdateStored::class, fn ($e) => ...)`), read `$e->model` (root instance model, e.g. `TlUpdateNewMessage`-family instance with child/vector relations via `HasTlChildren`, src/Schema/Eloquent/TlInstanceModel.php:12-15) and `$e->accountId`, or query the mirror directly; or divert raw updates to an app-owned stream via `RouteTable::set()` and consume that stream with anything.

---

## 4. Entanglement findings (concerns bleeding into each other)

1. **The update lifecycle is split across two repos with a protected-method seam.** Ordering/gap semantics live in teleframe's `UpdatePollerService` (556 lines); supervision lives in teleclient. The coupling mechanism is a subclass overriding the protected `errorLoopAction()` hook (src/Daemon/AccountPoller.php:25-32) — teleclient's supervision correctness depends on an internal policy hook of the engine's loop.

2. **Three different "handle" verbs own three stages:** teleframe `UpdateSinkInterface::handle` (transport callback, teleframe/src/Core/Contracts/UpdateSinkInterface.php:25), teleclient `IngestConsumer::handleEntry` (private dispatch, src/Bus/IngestConsumer.php:116), `UpdateIngestor::ingest` (persistence). No shared abstraction; the seams are redis JSON and Eloquent rows.

3. **Routing concern re-instantiated inside the consume loop.** `IngestConsumer` constructs `new RouteTable(...)` per entry (src/Bus/IngestConsumer.php:129) — hot by construction, but it makes `HotReloadRouter`'s cached-table machinery (src/Bus/HotReloadRouter.php:39,63-76) redundant for the only production consumer.

4. **`HotReloadRouter::listen()` cannot run on the production adapter.** `LaravelRedisAdapter::subscribe()` deliberately throws `LogicException` (src/Bus/LaravelRedisAdapter.php:105-113); the synchronous loopback-echo `subscribe()` semantic "only exists on the in-memory ArrayRedis double" (tests/Support/ArrayRedis.php:17-19). The push-style reload channel is therefore effectively test-only, corroborated by docs/bus.md:68-71 ("the channel is the wake-up nudge for long-lived observers" — but no production observer exists).

5. **The daemon bootstrap is docware.** README.md:111 and docs/bus.md:173 reference `artisan teleclient:daemon` in the systemd unit, but the provider registers only `Regenerate, Ingest, Backfill, Backup` commands (src/TeleclientServiceProvider.php:187). Every host must hand-write the bootstrap closure from docs/bus.md:117-148.

6. **`UpdateIngestor` owns schema/migration bootstrapping.** `boot()` calls `Artisan::call('migrate', ...)` at runtime (src/Ingest/UpdateIngestor.php:108-115), and `entityMigrationPaths()` parses the generated manifest (src/Ingest/UpdateIngestor.php:67-85) — Schema-layer and console concerns embedded in the Ingest writer (AGENTS.md:11 even documents this as the extension point for new entity surfaces).

7. **Persistence is triggered from three modules:** the bus consumer (src/Bus/IngestConsumer.php:140), a service-provider binding that hand-builds a synthetic `messages.messages` payload (src/TeleclientServiceProvider.php:94-113), and the public API (src/Teleclient.php:38). Same is true of the event — every path funnels through `UpdateIngestor::ingest`, which is the single actual writer.

8. **The difference cursor has three partial owners and no persister.** The poller tracks it (teleframe UpdatePollerService.php:497-520), `AccountWorker` captures/exposes it (`lastSequenceState()`, src/Daemon/AccountWorker.php:89-92), and the docs tell the host to persist and re-pass it (docs/bus.md:153-156). Nothing in the package stores it — a restart without host support resumes from a stale window.

9. **Two tenancy-derivation mechanisms, one dead.** `RedisStreamSink::accountIdFor(?string $source)` (src/Bus/RedisStreamSink.php:51-64) derives the account from the poller source string, but the constructor takes an explicit `accountId` and `handle()` ignores `$source` entirely — the static is only exercised by tests (tests/Bus/RedisStreamSinkTest.php:71).

10. **Backpressure contract acknowledged but unimplemented.** `UpdateSinkInterface` defines a true/false soft-refusal protocol (teleframe UpdateSinkInterface.php:16-22); `RedisStreamSink` always returns `true` — "reserved for a future backpressure path" (src/Bus/RedisStreamSink.php:16-18). On the ingest side, backpressure instead emerges as un-acked pending entries + dead-lettering.

11. **Teleframe ships a whole parallel handler surface teleclient never touches:** `EventDispatcherSink` → `TelegramUpdateReceived` (with `getMessage()`/`getCallbackQuery()` helpers, teleframe/src/Laravel/Events/TelegramUpdateReceived.php:60-75), `pollBot` Bot API long-poll (teleframe UpdatePollerService.php:189), the webhook controller (teleframe/.../TelegramWebhookController.php:20-49), and the per-update `$onUpdate` closure parameter of `processUpdate` (teleframe UpdatePollerService.php:540-555) — `AccountWorker` always passes `null` and only hands over the sink (src/Daemon/AccountWorker.php:114).

12. **Engine-side policy constants:** `pts_total_limit => 100` hardcoded in the RPC params (teleframe UpdatePollerService.php:311) and the 1-second calm-cadence sleep (teleframe UpdatePollerService.php:260-263) are loop-policy decisions embedded in the shared engine.

13. **Rename fallout doubles every name:** `src-compat/` aliases, hidden artisan aliases (`telegram-client:ingest`, src/Console/IngestCommand.php:29), BC container keys (src/TeleclientServiceProvider.php:165-167), BC config merge (:172-180) — plus the teleproto→teleframe package rename still being described as "teleproto" throughout teleclient's docs/AGENTS (AGENTS.md:45-51).

---

## 5. Ordering / delivery guarantees summary

| Property | Guarantee | Where |
|---|---|---|
| Source ordering | MTProto pts/date/qts/seq state machine: slice continuation without refetch; no-progress slice forces pts+1 (`KIND_HOLE` + `TelegramGapDetected` event); `differenceTooLong` hard-resets to server pts; monotonic state adoption; per-channel pts map; `TelegramResynced` on resync completion | teleframe UpdatePollerService.php:220-386, 437-452, 462-490 |
| Gap events | `TelegramGapDetected` (slice/hole/too_long) + `TelegramResynced` — teleframe Laravel events, **not consumed anywhere in teleclient** (no listeners; only the AccountWorkerTest notes the facade-teardown hazard, tests/Daemon/AccountWorkerTest.php:21-27) | teleframe/src/Laravel/Events/ |
| Bus delivery | **At-least-once.** Consumer-group semantics; crash mid-batch redelivers the un-acked tail (IngestConsumer docblock :36-39); own-pending retries drain before fresh traffic (:81-91) | src/Bus/IngestConsumer.php:75-106 |
| Bus ordering | Per-stream append order per producer; **no cross-account or post-forward ordering guarantee**; batches of 10 (:43); 100ms idle backoff in the CLI loop (src/Console/IngestCommand.php:59) |
| Acks | XACK per fully-handled entry; poison DL+ack on first sight; ingest-failure stays un-acked until 3rd consecutive strike → DL `reason=ingest-failed` + error, then ack | src/Bus/IngestConsumer.php:119-160 |
| Retry counter | Per-process in-memory map, bounded at 1024 entries; a process restart resets the count (delays, never blocks, dead-lettering) | src/Bus/IngestConsumer.php:48-49, 170-182 |
| Persistence idempotency | Re-ingest of an identical payload is byte-stable (content aggregation for identity-less constructors; identity anchors per (tenant, tl_id); fill-only upserts never clear absent columns); method responses route-dedup via uuid5 route_id | src/Ingest/UpdateIngestor.php:33-38, 296-400; src/Ingest/RouteIdempotency.php:101-153; docs/ingest.md:116-132 |
| Concurrency | `IdentityLock`: in-process depth-counted map + `pg_advisory_xact_lock(hashtext(key))` inside the caller's transaction on PG; sqlite/mysql documented no-op | src/Ingest/IdentityLock.php:44-66 |
| Exactly-once? | **No.** Effectively at-least-once delivery × idempotent writes ⇒ effectively-once *rows*, but `UpdateStored` can re-fire for re-delivered entries (docs/ingest.md:91-93) |
| Backfill | No ordering contract vs live traffic; quota headroom (≤ `intdiv(budget,2)` requests) is the only protection; cursors report-only | src/Backfill/FetchQueue.php:38-45; BackfillCommand docblock :23-26 |
| Graceful shutdown | SIGTERM/SIGINT honored at three layers: IngestCommand loop (:75-89), Daemon stop flag (:219-233), AccountWorker stop-aware scope (worst-case stop latency ≈ one RPC + 1s, .superpowers/p3/task-4-report.md:38); daemon all-fail → exit 1 → systemd revival (docs/bus.md:159-180) |

---

## 6. Dead / unused / half-finished handler paths

1. **`IngestConsumer::$onStored` hook** (src/Bus/IngestConsumer.php:60-63, :142-144) — constructor param exists and is tested (tests/Bus/IngestConsumerTest.php:165-218), but no production wiring ever passes it: `IngestCommand` container-resolves the consumer with the arg defaulted to null (src/Console/IngestCommand.php:35). The documented reaction surface is the `UpdateStored` event instead — two parallel hook mechanisms, one unwired.
2. **`HotReloadRouter`** (src/Bus/HotReloadRouter.php) — referenced by zero production code (only its own file and tests). `listen()` is unrunnable on the real adapter (LaravelRedisAdapter.php:105-113); the production consumer re-reads routes per entry anyway (IngestConsumer.php:129).
3. **`RedisStreamSink::accountIdFor`** (src/Bus/RedisStreamSink.php:51-64) — production `handle()` never calls it; test-only.
4. **`teleclient:daemon` command** — referenced by README.md:111 / docs/bus.md:173 but not shipped; the provider registers four commands only (src/TeleclientServiceProvider.php:187). Hosts must write the bootstrap themselves.
5. **`UpdatePollerService::pollUser`'s `$onUpdate` inline callback** (teleframe UpdatePollerService.php:238, :552-554) — teleclient's AccountWorker never uses it; sink-only by design.
6. **Sink backpressure (`handle() → false`)** — contract defined (teleframe UpdateSinkInterface.php:16-22), never exercised: RedisStreamSink always true, no producer branches on false in the user path (only `processUpdate`'s "skip callback" line, teleframe :547-549).
7. **Teleframe's Bot API + webhook + EventDispatcherSink surface** (`pollBot`, `TelegramWebhookController`, `TelegramUpdateReceived`, `EventDispatcherSink`) — a complete second handler stack that teleclient never references (grep: 0 hits). It is reachable only to a host app using teleframe directly.
8. **`TelegramGapDetected` / `TelegramResynced`** — dispatched by the engine during polling, listened to by nobody in teleclient; gap telemetry evaporates unless the host listens on teleframe's events — a guarantee gap between the two packages' event vocabularies.
9. **Backfill cursor persistence** — explicitly deferred: "v1 is report-only… re-run resumes manually from the reported `offset_id`" (docs/bus.md:198-203; BackfillCommand docblock :23-26).
10. **`RouteIdempotency::seen()`** (src/Ingest/RouteIdempotency.php:91-94) — public primitive that production code no longer calls directly (`storedId()` superseded it); retained API surface.
11. **P3 plan leftovers:** "cross-account dedup" and "routed events" appear in the plan's architecture paragraph (docs/superpowers/plans/2026-08-28-p3-bus-daemon-backfill.md:7) but neither shipped — forwarding is verbatim with no dedup, and no routed-event class exists.

---

### Stated design intent (docs) — quick ledger

- Updates are "the ultimate truth": ingest → Postgres → app reads models; Redis bus routes updates to "computing parts" (roadmap:10-15).
- No handler DSL, no business logic in-package; Laravel events out (roadmap:23, :71; README:183; llms.txt:82).
- Daemon = sync round-robin supervisor, "no event loop, no redis inside the daemon" (AGENTS.md:14; roadmap constraints; Daemon.php:12-31).
- Bus = one stream per installation, prefix-only routing, poison never wedges the group (docs/bus.md:9-71).
- Postgres is "the truth"; `TELEPROTO_LIVE` tri-state gates the wire (AGENTS.md:24).

**The one-line answer to "what approach is this":** a deliberately handler-less pipeline — engine-owned push-poll into a sink interface that decouples into a Redis Streams at-least-once queue, drained by an artisan consumer-group loop into an idempotent Postgres mirror, with app reaction defined as *Laravel events + SQL queries over the mirror* (plus optional raw-update stream forwarding for app-side consumers). The entanglement the owner senses is real and localized: the actual "handling" intelligence is smeared across teleframe's poller state machine, teleclient's three-stage Bus/Ingest/Daemon split, the docware daemon bootstrap, and two parallel-but-unwired hook mechanisms (`UpdateStored` event vs `onStored` callback, `HotReloadRouter` vs per-entry `RouteTable`).
