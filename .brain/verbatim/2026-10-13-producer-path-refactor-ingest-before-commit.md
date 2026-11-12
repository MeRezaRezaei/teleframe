S1 lane B — DESIGN THE PRODUCER-PATH REFACTOR. Repo: /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

Read `.brain/plans/2026-10-13-v2-end-to-end.md` S1 and `docs/decisions.md` D-039 first.

THE CHANGE: today the producer publishes a PAYLOAD to `tg:stream:updates` before any database write, and a consumer (`IngestConsumer`) later does the ingest and the commit. That must invert: the ingest + commit happen in the PRODUCER path, and the stream entry is published AFTER commit carrying the row's `(account_id, seq, position)`.

Produce an exact, file:line refactor design. NO CODE — this is the blueprint a second lane will implement.

DELIVER:

1. **THE CURRENT PRODUCER CHAIN, traced.** `AccountWorker::run($sink)` (`src/Teleframe/Daemon/AccountWorker.php:107`) → `AccountPoller` → `UpdatePollerService::processUpdate()` (`:723`) → `$sink->handle($update, $source)`. Read each and report: what it owns, what it may safely do, what it must not. Name the exact method signatures.

2. **WHERE THE INGEST MUST MOVE.** `UpdateIngestor` is currently reached from `IngestConsumer::handleEntry` (`:549`) via `$this->client->ingest($entry['update'], $entry['account_id'])`. Report: what does `ingest()` return (does it hand back the row key or an id?), what transaction does it open, where does `UpdateStored` fire, and can it be called from the producer path without changing its contract? **If `ingest()` cannot return the key, say so and name the smallest change that would make it.**

3. **THE SINK CONTRACT CHANGE.** `RedisStreamSink::handle()` (`src/Teleframe/Bus/RedisStreamSink.php:39-54`) currently returns `bool`. It must take the committed key. Report: what interface does the sink implement, who else implements it, and every construction site (`DaemonCommand.php:475` is the only production one per measurement — verify). **A sink that receives an id cannot publish before the commit, so the type change is what enforces the invariant — say so explicitly if that is the case.**

4. **THE CONSUMER'S NEW JOB.** `IngestConsumer::handleEntry:478` reads `$entry['update']` four times (`:493`, `:504`, `:524`, `:549`). With an id it must instead FETCH. Report for each of the four: what it needs the payload FOR, and whether it can get it from the DB row instead. **Line `:549` is the one that currently does the ingest — after the inversion that work is already done, so say what `:549` becomes.**

5. **`AccountUpdateStream.php:24-90`** — its injected `Closure(): array<string,mixed>|null` expects a decoded update array, is never wired in `src/`, and will break. State what its contract must become.

6. **THE PASS-THROUGH WRITERS.** `:407`, `:496`, `:658` raw-`xadd` `$fields` verbatim. Report what each must do to carry the new shape, and whether the DL entry needs the original payload retained for replay (it probably does — a replayed DL entry that no longer has its payload is unreplayable; decide and say).

7. **THE ORDERING PROOF.** State precisely how a test proves "published strictly after commit", given the code as it is. Name the seam.

8. **THE MIGRATION ORDER** as an ordered list of steps, each independently landable, each with the test that proves it. Flag any step that cannot be landed without a breaking window, and say what the breaking window is.

Return: sections 1-8. Every claim with file:line. If you find the inversion is NOT viable as designed, **say so and explain** — that is a more valuable result than a blueprint. Do not ask questions; decide and record.

I'll start by reading the plan and decisions, then trace the producer chain.

# S1 LANE B — PRODUCER-PATH INVERSION: REFACTOR BLUEPRINT (READ-ONLY DESIGN)

## VERDICT FIRST**The inversion is viable, but NOT as the plan states it, and it is not a placement change. It is a writer change plus a placement change, and the plan's S1 text misses the second half.**

The plan (`.brain/plans/2026-10-13-v2-end-to-end.md`, S1) and `docs/decisions.md:255-268` both assume the ingest that must move to the producer is the one at `src/Teleframe/Bus/IngestConsumer.php:549` — `$this->client->ingest($entry['update'], $entry['account_id'])`. **That is the BC fallback, not the shipped production path.** Measured:

- `src/Laravel/Providers/TeleframeServiceProvider.php:362` binds `DaemonCommand::MIRROR_INGESTER_KEY` **unconditionally in every Laravel host**.
- `src/Laravel/Console/DaemonCommand.php:301` and `:970` both read that binding, so `$this->mirrorIngester` is **non-null in production**.
- `src/Teleframe/Bus/IngestConsumer.php:520` therefore takes the mirror branch, and `:549` is reached **only when the mirror seam is unbound**.
- The mirror branch writes **no `tf_updates` row at all** for the payloads the daemon actually produces. Pinned by the repo's own gate: `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:12-50` — *"MEASURED against real SQLite with the shipped migrations: neither call site reaches `UpdateIngestor` at all"* — and `:44-49` — the catalog declares `tf_updates` but *"a seq-less update payload carries neither column, so the row cannot cover its primary key and the writer SKIPS it."*

Consequence: **in a default install there is no committed row carrying `(account_id, seq, position)` to publish.** The design's central object does not exist yet on the live path. Any blueprint that moves `:549` to the producer and leaves the mirror where it is produces a producer that ingests nothing publishable and a bus that cannot go id-only.

**Second measured blocker, smaller but load-bearing:** the frame identity is destroyed by the inversion. `UpdateIngestor::withinFrame()` (`src/Teleframe/Ingest/UpdateIngestor.php:398-407`) is fed the **Redis stream entry id** (`IngestConsumer.php:547`), and that id is hashed into the key by `frameKey()` (`UpdateIngestor.php:1259-1279`). Under the inversion the entry does not exist when the key must be derived, so **the producer has no frame identity and must mint one** — which changes the key semantics and re-opens the idempotency property D-039 was chosen to protect. Decided in §2/§8; this is the second-highest-risk item.

Third, and it resolves in our favour: the handler pipeline already has the post-inversion shape. `Update::fromMirror()` (`src/Teleframe/Handler/Update.php:148`) deliberately builds a **minimal identity row, never the raw payload** (*"the event path is a stored-truth projection and the mirrored model is the payload"*), and `src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php` already funnels it into the pipeline. The inverted bus entry is that same object, serialised.

Everything below is measured against `HEAD` in the working tree; no file was edited.

---

## 1. THE CURRENT PRODUCER CHAIN, TRACED

**`AccountWorker::run(UpdateSinkInterface $sink, ?callable $shouldStop = null): void`** — `src/Teleframe/Daemon/AccountWorker.php:107`

- **Owns:** the supervised poll loop; the scope (MTProto client + cached socket fd), built once and reused across FloodWait/unexpected retries, dropped only on `DcMigrationException` (`AccountWorker.php:122-152`). Also owns the difference cursor: `lastSequenceState(): ?array` (`:98`) hands `{pts,date,qts,seq}` back for host persistence, captured at `:127` (clean return) and `:137` (throw).
- **May safely do:** pass the sink to the poller; supervise; rebuild the scope on DC migration.
- **Must not:** touch the DB or Redis itself — its own docblock (`AccountWorker.php:43-45`) says *"No redis here: the sink is injected — bus wiring belongs to the bootstrap (docs/bus.md)."* Adding ingest here breaks that stated boundary and its test surface (`tests/Daemon/AccountWorkerTest.php:251` `RecordingSink`).
- **Constraint that matters here:** on any throw it retries up to `MAX_UNEXPECTED_FAILURES = 3` (`AccountWorker.php:50`) and then rethrows. **An ingest failure in the producer path therefore becomes a poller failure** — see §8 step 3 for why that is acceptable and where it is not.

**`AccountPoller`** — `src/Teleframe/Daemon/AccountPoller.php`, whole class is 29 lines. One override: `errorLoopAction(Throwable $e): string` returns `ACTION_RETHROW` for anything but `stop()` (`AccountPoller.php:23-29`). **Owns:** the failure policy inversion — every non-fatal error escapes to `AccountWorker`. **May safely:** nothing new. **Must not:** swallow an ingest exception, or it silently converts a lost update into a silently-dropped one.

**`UpdatePollerService`** — `src/Laravel/Services/UpdatePollerService.php`

- `pollUser(UserAccountScope $user, int $pts = 0, int $date = 0, int $qts = 0, ?Closure $onUpdate = null): void` — `:308-311`.
- `fetchUserDifference(UserAccountScope $user, ?Closure $onUpdate): string` — `:462`. Calls `updates.getDifference` (`:469-474`), then `streamUserPayload()` (`:488`, `:502`).
- `streamUserPayload(array $diff, string $source, ?Closure $onUpdate): void` — `:571`. **This is the shape-determining fact of the whole design:** it *unwraps* `other_updates` (`:576-580`), wraps `new_encrypted_messages` as `updateNewEncryptedMessage` (`:582-585`), and wraps `new_messages` as `updateNewMessage`/`updateNewChannelMessage` (`:587-591`). **On the daemon path the sink therefore never sees a container** — it sees one bare `update*` per call, with **no delivering `seq`**.
- `processUpdate(array $update, ?string $source = null, ?Closure $onUpdate = null): void` — `:716`; the sink call is `:723` (`if (! $this->sink->handle($update, $source)) return;`), and the optional inline callback fires on the raw update at `:726-731`.
- **Owns:** the difference state machine; the filter (`Closure(array): bool` at `:71`); the sink reference (`:105`, `:116`).
- **May safely:** thread one more argument (the frame) through `streamUserPayload` → `processUpdate`.
- **Must not:** open a transaction or learn the DB exists. `processUpdate` returns `void` and its only observable is the sink's `bool` — a DB write inside it would put an `ingest()` transaction inside the difference loop, where `AccountWorker`'s 3-strike ladder turns one bad row into three retries and then a supervisor-level account failure.

**`$sink->handle($update, $source)`** — `src/Core/Contracts/UpdateSinkInterface.php:25`, `handle(array $update, ?string $source = null): bool`.

**The contract's `bool` is a backpressure refusal, not an acknowledgement** (`UpdateSinkInterface.php:14-24`: *"return `true` when the update was processed … `false` to signal 'skip / not now' … must not throw to signal a soft refusal"*). **`$source` on the MTProto user path is the Telegram user id** — `UpdatePollerService.php:465` (`$source = (string) ($user->session->userId ?? 'user')`) — which is **NOT** the tenancy account id. The tenancy id lives only in `DaemonCommand.php:474` (`$accountId = (int) $config['account_id']`) and is baked into the sink's constructor. Any producer-side ingest must use the **tenancy** id, so it must read it from the sink, not from `$source`.

**Bot path, for completeness:** `UpdatePollerService.php:265` `processUpdate($update, $bot->botToken, $onUpdate)` — bots hand **whole ctor payloads** (containers included) to the sink, and `RedisStreamSink::accountIdFor()` (`src/Teleframe/Bus/RedisStreamSink.php:60-76`) maps a bot token to a numeric id. **No production code builds a sink on the bot path** (verified in §3), so the container/one-entry-N-rows problem is not reachable from `src/`, but the design must not assume one-update-one-row as a *type* fact.

---

## 2. WHERE THE INGEST MUST MOVE

**What `ingest()` returns — two different answers, and this is the crux:**

| Path | Signature | Returns the key? |
|---|---|---|
| BC / public face | `Teleframe::ingest(array $update, int $accountId): ?Model` — `src/Teleframe/Teleframe.php:69`; `Teleclient::ingest(array $update, int $accountId): ?TfMirrorModel` — `src/Teleframe/Teleclient.php:40` | **Yes, for an `update*` root.** Returns the `TfUpdate` model, whose `childKey(): array{account_id:int,seq:int,position:int}` is `src/Teleframe/Mirror/Models/TfUpdate.php:104-112`. |
| **Shipped production** | `MirrorIngesterFactory::build(...): callable` returning `Closure(array $update, int $accountId): void` — `src/Laravel/MirrorIngesterFactory.php:51-74` | **No. It returns `void`.** |

So the answer to "can `ingest()` be called from the producer path without changing its contract" is: **on the BC path, yes, with no contract change at all — the key is already on the returned model. On the production path, the function you would call returns `void` and writes no `tf_updates` row.** This is the finding from the Verdict.

**Transaction:** `UpdateIngestor::ingest(array $payload, int $accountId, ?string $frameId = null): ?Model` — `UpdateIngestor.php:558`. `DB::transaction(fn () => $this->ingestImpl(...))` at `:566-571` — **the whole root ingest, nested messages included, is one boundary** (`UpdateIngestor.php:687-694` states why). The commit happens when `ingest()` returns.

**Where `UpdateStored` fires:** `UpdateIngestor.php:572-575` — **after** the transaction closure returns, i.e. **after commit**, and `UpdateStored implements ShouldDispatchAfterCommit` (`src/Teleframe/Ingest/Events/UpdateStored.php:46`), so listeners are transaction callbacks, not inline calls (`UpdateStored.php:17-30`). **The event already fires strictly after commit. That is why moving the ingest to the producer is safe for listeners: `UpdateStoredHandler` → `UpdateDispatcher` still sees a committed model.**

**Smallest change that makes the key available — stated per path:**

1. **BC path: none.** `$root->childKey()` already yields the composite. (`childKey()` is on `TfUpdate` only — a `writeMessage` root is a `TfMessage` keyed `(account_id, peer_type, peer_id, id)`, i.e. **a different identity shape**, and an `RPC_RESULT_CTORS` ctor returns `null` with nothing stored at all — `UpdateIngestor.php:704-709`.)
2. **Production path: the writer must change.** The smallest change that is *also correct* is to make **`UpdateIngestor` the producer's truth writer** and stop routing daemon-produced updates through `MirrorIngesterFactory`. Everything the BC path needs already exists. The alternative — teaching `MirrorFactWriter` to accept an injected `(seq, position)` and write `tf_updates` for seq-less ctors — is a larger change into a class whose *refusing to invent a key* is a pinned, deliberate property (`MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:44-49`).

**The identity problem the inversion creates (decided, not deferred):**

`frameKey(int $accountId, string $frameId, string $ctor): array{account_id,seq,position}` — `UpdateIngestor.php:1259-1279` — hashes the frame into a **negative** `seq` (`-1 - (bits 0..29)`, `:1266`) and a `position` in `[0,32767]` (`:1269`), then collision-probes. Today the frame is the Redis entry id. **Under the inversion no entry id exists yet.** Decision:

> **The producer mints its own frame, `producer:<accountId>:<fromPts>:<ordinal>`, threaded from `fetchUserDifference` → `streamUserPayload` → `processUpdate`.**

- It is **deterministic across a crash-restart** because the cursor `{pts,date,qts,seq}` is only persisted after `run()` ends (`AccountWorker.php:127`, `:137`) — a crash mid-window re-fetches the same window from the same `pts`, Telegram returns the same vector in the same order, so the same ordinals re-derive the same frames and **upsert** rather than append.
- It preserves D-039's "two byte-identical payloads are two rows" (`docs/decisions.md:280-283`), which `contentIdentity()` (`UpdateIngestor.php:1089`) would fold away.
- **Known residual, recorded as the falsifier:** a re-dial that lands the same update under a *different* `fromPts` (the `differenceTooLong` → `getDifference` path, `UpdatePollerService.php:526-548`) mints a second frame and therefore a **second row for one fact**. That is over-recording, not loss — the direction this repo has chosen everywhere else (`UpdateDispatcher.php:462-465`: *"Over-forwarding is the recoverable direction"*). If a live measurement shows duplicate `tf_updates` rows for one Telegram update across a re-dial, this decision is wrong and the producer must fall back to `contentIdentity()`.
- **Consequence to state loudly in the implementing PR:** the published `seq` is a **hashed negative number**, not Telegram's `seq`. It already is today (`frameKey` at `:1266`). No consumer may read the entry's `seq` as a Telegram sequence number.

---

## 3. THE SINK CONTRACT CHANGE

**Interface implemented:** `MeRezaRezaei\Teleframe\Core\Contracts\UpdateSinkInterface` — `src/Teleframe/Bus/RedisStreamSink.php:20`.

**Every implementation in the repo (measured, complete):**

| Class | File:line | Use |
|---|---|---|
| `RedisStreamSink` | `src/Teleframe/Bus/RedisStreamSink.php:20` | the daemon bus sink |
| `EventDispatcherSink` | `src/Laravel/Services/EventDispatcherSink.php:19` | poller default (`UpdatePollerService.php:105`) |
| `HandlerSink` | `src/Teleframe/Handler/HandlerSink.php:15` | routed fan-in (`DaemonCommand.php:1029-1034`) |
| 4 anonymous test sinks | `tests/Laravel/UpdatePollerTest.php:35`, `:377`; `tests/Laravel/UpdateStateMachineTest.php:40`; `tests/Daemon/AccountWorkerTest.php:251` | tests |

**Construction sites — `DaemonCommand.php:475` is confirmed the ONLY one in `src/`.** `grep -rn "new RedisStreamSink" src/` returns exactly that line. All other sites are tests (`tests/Standalone/PlainPhpLoadTest.php:126`, `tests/Bus/{BusProductionDrainTest:472,IngestConsumerTest:88/141/207/242/255/277/306/339/443,RouteTableSnapshotCostTest:65/90,IngestConsumerFleetSafetyTest:194,RedisStreamSinkTest:18/47/77/78}.php`, `tests/Ingest/SeqLessFrameKeyedUpdateTest.php:294`, `tests/App/AppReachabilityIntakeTest.php:118`), `bin/standalone-smoke.php:595,596,599`, and `docs/bus.md:196`. Note the wrapper class at `DaemonCommand.php:479-489` type-hints `private readonly RedisStreamSink $sink` — **it names the concrete class, not the interface**, so swapping the class is a one-line change there but is a *typed* dependency today.

**Does the type change enforce the invariant? — YES, but not at `handle()`.** Precisely:

`UpdateSinkInterface::handle()` **cannot** be the enforcing type, and changing it would be wrong. Three reasons, all measured:
1. The interface's `bool` is a **refusal** signal, not an acknowledgement (`UpdateSinkInterface.php:14-24`), and `processUpdate` acts on `false` by skipping the inline callback (`:723-729`). Repurposing the return to mean "here is a key" silently inverts a documented contract across three implementations and four test sinks.
2. `processUpdate` hands the **raw update** to `$onUpdate` after a `true` (`:726-731`) — a caller with an id still gets a payload from a sibling line, so the type would be a lie at the exact place it is supposed to be load-bearing.
3. Three of four implementations have no key at all (`EventDispatcherSink`, `HandlerSink`, and the bot path, which never reaches a Redis sink).

**The enforcing type belongs at the publish seam, one layer down.** The correct shape is a two-class split:

- **`RedisStreamSink`** keeps `implements UpdateSinkInterface` and `handle(): bool` for **nothing but backward compatibility during migration** — or is deleted outright. It is the class that *can* publish before a commit, so under the plan's own "give the entry a version discriminator" rule it must not be constructible by the daemon.
- **A new publish seam whose only method takes a committed key** — e.g. `CommittedUpdatePublisher::publish(int $accountId, int $seq, int $position, string $constructor, int $ts): string` — becomes the only thing `RedisConnectionContract::xadd()` is ever called with for `StreamSchema::STREAM`.

**That type change is what makes the invariant structural:** there is no way to express "publish this update" without first handing over a key, and there is no way to obtain that key without an `ingest()` call that has already returned from its `DB::transaction` (`UpdateIngestor.php:566-571`). A reviewer cannot add an `xadd` on the producer path without constructing a key, and a key cannot be constructed without the row. **Say it that way in the PR.**

---

## 4. THE CONSUMER'S NEW JOB

`IngestConsumer::handleEntry(string $entryId, array $fields, int &$forwarded, array $routes): bool` — `src/Teleframe/Bus/IngestConsumer.php:478`, called through `handleEntrySafely` (`:448-459`) from `consumeOnce()` (`:256-311`).

**New entry shape (decided):** `{v, account_id, seq, position, constructor, ts}`. `constructor` is a **scalar**, not the payload — it is what `RouteTable::matchIn()` actually reads (`src/Teleframe/Bus/RouteTable.php:72-83`: `$constructor = (string) ($update['_'] ?? '')`), and it is already stored verbatim on the row (`2026_09_14_200030_create_tf_updates_tables.php:41`, read back at `UpdateIngestor.php:1402`). `v` is the version discriminator the plan demands.

The four reads, one by one:

**`:493` — `RouteTable::matchIn($routes, $entry['update'])` — route match.**
Needs: the update's `_` constructor only. **Can come from the wire, not the DB.** The constructor is carried on the entry (above), so `:493` becomes `matchIn($routes, ['_' => $constructor])` against the entry field — no DB read, no round trip. `matchIn` is a pure string function over the snapshot (`RouteTable.php:72-83`), and `consumeOnce()` already reads the route table once per pass (`:301-303`), so **this read costs nothing extra and must not acquire a DB query.**
*Edge case that must be handled explicitly:* a ctors that stores no row at all — `RPC_RESULT_CTORS` (`UpdateIngestor.php:704-709`) and no-curated-surface ctors (`:719-724`) — still need routing to work. The producer therefore **mints and publishes `constructor` even when it stored nothing**, and the entry's `seq`/`position` are `-1/-1` sentinels in that case, with the version field marking the shape. Without that, a routed `updates.*` container is silently lost, which is a regression against `IngestConsumer.php:493` today.

**`:504` — `($this->onRouted)($entry['update'], (int) $entry['account_id'])` — the routed handler hook.**
Needs: the full payload, because the hook is wired to `HandlerSink::handle()` (`DaemonCommand.php:302-311`, `:970-980`) → `Update::fromBus($update, $accountId)` (`HandlerSink.php:22-27`).
**Cannot get it from the DB row — and this is measured, not assumed:** `tf_updates` has **`zero JSON` columns** (`2026_09_14_200030_create_tf_updates_tables.php:16-18`: *"Optional flag-gated fields become 1:1 child tables (zero nullable, zero JSON)"*), and the payload is decomposed into ~14 typed child tables (`TfUpdate`'s own relations, `src/Teleframe/Mirror/Models/TfUpdate.php:42-92`). **The raw update array is not reconstructible from the row.**
**Therefore `:504` becomes id-carried, not payload-carried:** the hook signature changes to `(int $accountId, int $seq, int $position)`, `HandlerSink` gains `handleKeyed(int $accountId, int $seq, int $position, string $constructor): bool` which hydrates `TfUpdate::forAccount($a)->where('seq',…)->where('position',…)->first()` and calls `UpdateDispatcher::dispatch(Update::fromMirror($model, $accountId))`, and `Update::fromBus()` stops being reachable from the bus. This is the F2 half of S1 and it is **not optional** — keeping `:504` on a payload requires keeping the payload on the wire, which is the whole thing being removed.
*Named benefit:* this is the exact shape `UpdateStoredHandler` already uses (`src/Teleframe/Handler/Subscriptions/UpdateStoredHandler.php:26-30`), so bus and event intake converge on one pipeline, one `Update` shape, and one matcher.

**`:524` — `($this->mirrorIngester)($entry['update'], (int) $entry['account_id'])` — the mirror ingest.**
Needs: the payload, to run the NF5 pipeline. **After the inversion this work is already done** — by the producer, in the producer's transaction, before the publish (§2 decision 2). **`:524` is deleted, not changed.** The `$mirrorIngester` ctor seam (`IngestConsumer.php:144`, `:150`) is retained **only** to drain entries already on the stream from a pre-migration producer, and it must be gated on the entry's `v` field so it is unreachable for a v2 entry. Leaving it unconditional is the single easiest way to double-write the mirror, because both writers converge on the same tables.

**`:549` — `UpdateIngestor::withinFrame($entryId, fn () => $this->client->ingest(...))` — the ingest itself.**
**This becomes nothing.** After the inversion the row is committed before the entry exists; the consumer's job for this branch is reduced to **hydrate** (`TfUpdate` by the three-part key) and hand the model to the pipeline — i.e. `:524`-and-`:549` collapse into one `fromMirror` dispatch that is the same call `UpdateStoredHandler` makes.
**Two knock-on deletions this enables, both named:**
- `$entryId` is no longer threaded down for a frame (the comment at `:527-546` says so: *"THIS IS THE ONLY REASON `handleEntry()` threads `$entryId` all the way down"*). `handleEntry()`'s signature keeps `$entryId` — the **strikes** hash (`strike()` `:601-608`) and the **ack** (`:663-666`) are both keyed on the stream entry id and must stay.
- **The `xautoclaim` re-delivery idempotency guarantee moves, and must move consciously.** Today re-deriving the same frame key from the same entry id makes re-delivery an upsert (`IngestConsumer.php:531-541`, and the gate `tests/Ingest/SeqLessFrameKeyedUpdateTest.php:294`). After the inversion the consumer **performs no write**, so re-delivery is inherently inert — *for the ingest*. It is **not** inert for `:504`/`:524`'s handler fan-out, which now runs per re-delivery. `UpdateDispatcher`'s `ReplayDedup` is the guard for that (`src/Teleframe/Handler/UpdateDispatcher.php`, the identity section at `:430-470`), and under the new shape its key becomes the composite key rather than a payload hash — which is strictly better, because the composite key actually distinguishes rows where the payload-hash stand-in did not (`:446-455` records the `(account_id, 0, 0)` collision).

**`:637` — `retryable(array $fields)`** decodes `$fields['update']` to decide DL replayability. It becomes a **shape** check (`v` present, key well-formed, `constructor` a non-empty string), which is the point of the version discriminator: **a v1 entry arriving at a v2 consumer is undecodable and is dead-lettered loudly rather than mis-parsed** — exactly the plan's *"a half-migrated fleet must fail, not silently drop updates."*

---

## 5. `AccountUpdateStream.php` — THE TRAP

`src/Teleframe/Control/AccountUpdateStream.php:24-90`. The reader is typed `?Closure` with docblock `@var (Closure(): (array<string, mixed>|null))|null` (`:21`) and ctor param `@param (callable(): (array<string, mixed>|null))|null $reader` (`:41`); it is invoked once per `next()` at `:87-89` and the returned array is handed straight into `new RelayMessage(RelayMessage::INBOUND, 'update', $payload, raw: null)` at `:100-105`.

**Verified unwired:** `grep -rn "AccountUpdateStream" src/` returns only its own definition (`:24`) and two docblock references (`src/Teleframe/Control/RelayTerminal.php:21`, `:58`). Every construction is in tests (`tests/Teleframe/Control/AccountUpdateStreamTest.php:24,35,56,78,93,122`; `tests/Teleframe/Control/RelayTerminalTest.php:209`). **It is safe today and becomes a silent breaker the moment someone wires it** — the plan says this and it is right.

**Its contract must become:**

- `Closure(): (CommittedUpdateKey|null)|null` — i.e. the reader returns the **identity of a committed row**, never a decoded update array. Same null semantics ("stream drained" / "empty reader") preserved exactly (`:88-90`).
- `next()` then resolves that key to a payload **by whatever means the caller wires** — either a hydrated `TfUpdate` model, or the composed identity row. **It cannot resolve the payload itself**, because of §4: `tf_updates` stores no JSON.
- Concretely, the ctor gains one optional `Closure(array $key): ?Model $hydrate` alongside `$reader`, and `:100-105` builds the `RelayMessage` from the hydrated model (the `raw:` argument at `:104` is where a payload would have gone — it is already `null` today, which is the tell that the class was designed for a non-payload leg).
- **If the relay genuinely needs the raw payload downstream** (`RelayTerminal` binds an `OUTBOUND` message to a live client `call()`, `RelayTerminal.php:21`), then this slice must decide between (a) the relay consumes decomposed facts (relations — which is S2/F3, and does not exist yet) or (b) a payload-retention store is added. **Decided: (b) is out of S1's scope and the relay is documented as consuming the identity row, not the payload.** If a host wires it expecting a payload, the type change makes it a compile/runtime error at the seam rather than a silent empty relay — that is the whole point of doing it in this slice.

---

## 6. THE PASS-THROUGH WRITERS

Three raw `xadd`s never call `StreamSchema::encode()` (`docs/decisions.md:302-307`). All three currently emit **whatever `$fields` they were handed**, so under a v2 producer they must be re-specified, not merely "left alone".

**`:407` — DL replay** (`replayDeadLetter()`, `:385-419`):
```php
$this->redis->xadd(StreamSchema::STREAM, '*', $payload, ['maxlen' => …]);   // :407
```
`$payload` is the DL entry's fields minus `reason`/`error` (`:403-405`). **It must re-emit the v2 field set and must NOT re-stamp a `ts`** — it republishes the original `ts`, which is what keeps the replay idempotent against the original entry.
**Does the DL entry need the original payload retained for replay? — YES, and here is the decisive reason.** A v2 DL entry carries `{v, account_id, seq, position, constructor, ts}` and **no payload**. Replaying it is therefore *not* a re-ingest — the row is already committed; that is the entire point of the inversion. Replay is a **re-notification**, and it is fully meaningful: the entry is re-routed (`:388-392`'s stated purpose) and re-fans into the handler pipeline (`:504`). So **the payload is not required for the DL entry to be replayable.** It *is* required for **forensics** — `OpsReadModel` reads `reason`/`error`/`account_id`/`ts` only (`src/Teleframe/Supervisor/OpsReadModel.php:200-206`, and `bin/standalone-smoke.php:585-588` pins exactly those four fields), so the ops page keeps working, but an operator investigating a bad update loses the bytes.
**Decision: the DL entry does NOT retain the payload.** The durable record is the committed row, which is the operator's own stated design (`2026-10-01` verbatim, quoted at `docs/decisions.md:266-268`). Retaining the payload on the DL would mean the payload lives on Redis — the exact inversion being undone. `deadLetter()` (`:645-659`) therefore gains a `reason` tag naming the **composite key**, so a DL entry is traceable to its row by query rather than by stored bytes. State this trade in the PR; it is a real, deliberate loss of forensic bytes.

**`:496` — routed forward** (`handleEntry()`, `:494-497`):
```php
$this->redis->xadd($target, $(*fields), …)   // $target, '*', $fields verbatim
```
**Correct as written and must stay verbatim** — this is the one place where pass-through is *right*, because the entry being forwarded is already the v2 shape and the target stream's consumer is the same fleet. **One change: the forward must carry the `v` field**, which it does automatically if `v` is part of `$fields`. **No payload is dropped here**, because there was none to drop. The `maxlen` (`RedisStreamSink::DEFAULT_MAXLEN = 50_000`, `RedisStreamSink.php:32`) is asserted as the production append's bound in `tests/Bus/BusProductionDrainTest.php:466-472` and must be kept.

**`:658` — DL publish** (`deadLetter()`, `:645-659`):
```php
$this->redis->xadd(StreamSchema::DL, '*', $fields + $tag, ['maxlen' => self::DL_MAXLEN]);
```
`$fields + $tag` (tag = `reason`/`error`, `:647-653`). Same reasoning as `:407`: the v2 fields pass through and `reason` is added. `DL_MAXLEN = 10_000` (`:92`) is unchanged. **This is where the "poison, preserved verbatim" behaviour at `:479-489` must be re-examined**: today an undecodable payload is preserved **byte-for-byte** for forensics (`:481-483`), and that promise is the reason `retryable()` exists at all. **Under v2 there is no payload to preserve**, so "preserve verbatim" becomes "preserve the entry's identity fields" — and `retryable()` at `:637` stops being a JSON test. **This is a real reduction in forensic power and it must be named in the plan, not discovered later.**

---

## 7. THE ORDERING PROOF

**The invariant to prove:** no entry reaches `tg:stream:updates` until the row it names is **committed**, and it names that row.

**The seam — named exactly:** **`RedisConnectionContract::xadd(string $stream, string $id, array $fields, array $options = []): string`** (`src/Teleframe/Bus/RedisConnectionContract.php:28`), reached in production through `DaemonCommand::busAdapter()` (`DaemonCommand.php:503-509`, container binding first, `LaravelRedisAdapter` fallback), and in tests through **`tests/Support/ArrayRedis.php:21`**, whose `xadd()` is at `:48`. That is the **only** place on the producer path where a publish happens, and it is **injected** — which is what makes the proof writable without touching production code.

**The positive test.** A subclass of `ArrayRedis` (or a decorator) whose `xadd()` fires an injected closure **at the moment of the append**, before recording the entry. That closure opens a **second, independent DB connection** to the same database and asserts `SELECT 1 FROM tf_updates WHERE account_id=? AND seq=? AND position=?` returns the row. Because it is a *separate connection*, visibility proves the **commit**, not merely the write — a row written inside an open transaction is invisible to any other connection. The test then asserts the entry's `(account_id, seq, position)` equals the row the query found, closing the second half of the invariant.

> **Constraint on the test harness, measured:** `tests/Ingest/IngestTestCase.php:17-24` uses **`sqlite :memory:`**. A second connection to `:memory:` is a *different database*. **The ordering test must run on a file-backed SQLite (or `TELEFRAME_PG` / `TELEFRAME_MYSQL`), not on `IngestTestCase` as written** — otherwise the proof silently passes against an empty database. This is the one place in this blueprint where a test can be green and prove nothing.

**The negative test the plan demands** ("kills the process between the two and shows nothing was published") — two cases, both cheap:

1. **Publish fails, row survives.** Make `xadd()` throw. Assert the `tf_updates` row is **still there** and committed. This is the sharpest statement of the inversion: a Redis outage no longer loses the update, because the update was never in Redis. Today that same outage loses it outright — `RedisStreamSink::handle()` (`:39-54`) is the *only* thing that happens, and it throws before anything is stored.
2. **Ingest fails, nothing is published.** Make `UpdateIngestor::ingest()` throw (a ctors that violates a column gate, the shape `UpdateIngestor.php:687-694` documents). Assert `xadd()` was **never called** — the counter on the decorator is `0`. This is the "published strictly after commit" direction that matters, and it is the assertion that fails today.

**A third assertion worth pinning, because nothing else pins it:** after the change, **no test may reach `StreamSchema::encode()` from the producer path.** `bin/standalone-smoke.php:546-550` currently round-trips a payload entry and `:596-603` writes one through the sink; both must be re-pointed at the new seam, and `tests/Bus/StreamSchemaTest.php:30` — `assertStringStartsWith('{"account_id":42,"update":', $first)` — **pins key ORDER**, so it is a byte-level assertion that will fail loudly and correctly on any reordering.

---

## 8. THE MIGRATION ORDER

Each step is independently landable. Each carries its test. **The plan's "do not do this as a flag" is honoured: there is no dual-publish mode anywhere below.**

> **Step 0 is the step that makes the rest possible, and it is a WRITER change.** Everything above it assumes a committed `tf_updates` row on the producer path, and the shipped producer path writes none (§Verdict). Landing S1 without step 0 produces a bus that cannot name what it published.

---

**STEP 0 — Make the producer path a `tf_updates`-keyed writer.**
`UpdateIngestor` becomes the daemon's truth writer; the mirror seam stops being the daemon's ingest.
*Files:* `src/Laravel/Console/DaemonCommand.php:301`, `:970` (stop passing `$mirror`), `src/Teleframe/Ingest/UpdateIngestor.php` (unchanged), `src/Laravel/Providers/TeleframeServiceProvider.php:362` (keep the binding; it still serves backfill/RPC-response paths — `MirrorIngesterFactory.php:217-300`).
*Test:* `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` **inverts** — its negative control (`Teleframe::ingest()` reaching `writeUpdate()`, `:71-77`) becomes the *asserted* production path; the two zero-assertions stay as the backfill assertions. Plus a new test: a daemon-published seq-less `update*` produces exactly one `tf_updates` row.
*Landable alone?* **Yes**, and it is **behaviour-visible**: the mirror pipeline (`SelfOriginatedClassifier`, `RoutingEventGateway`, `MirrorNestedSourceWalker`, the clue ledger — `MirrorIngesterFactory.php:64-72`) stops running for bus updates. **This is the highest-risk step in S1 and the one whose falsifier is a live measurement, not a test**: if a real account shows fact rows the mirror produced and `UpdateIngestor` does not, this step is wrong and the mirror must regain the bus path with an injected key.
*Breaking window:* **yes** — the mirror's clue ledger and self-origination classification stop populating for bus updates the moment it lands.

---

**STEP 1 — Mint the producer frame and thread it to the ingest.**
*Files:* `src/Laravel/Services/UpdatePollerService.php:462`, `:571`, `:716`; new `CommittedUpdatePublisher` (name from §3); `src/Teleframe/Daemon/AccountWorker.php:107` (type of the wrapper's sink only if the class is replaced).
*Test:* two producer deliveries of the **same** payload under the **same** window produce **one** row (`upsert`, not duplicate) — the re-delivery guarantee `IngestConsumer.php:531-541` documents, relocated. And two byte-identical payloads under **different** ordinals produce **two** rows — the property D-039 chose the composite key to keep (`docs/decisions.md:280-283`).
*Landable alone?* **Yes.** Nothing is published yet; the frame is simply unused.
*Breaking window:* **no.**

---

**STEP 2 — Ingest-then-publish inside the sink; delete the pre-commit publisher.**
*Files:* `src/Teleframe/Bus/RedisStreamSink.php:39-54` (replaced by the DB-first sink that composes `UpdateIngestor` + `CommittedUpdatePublisher`), `src/Laravel/Console/DaemonCommand.php:474-489`.
*Test:* §7's three assertions, in full.
*Landable alone?* **Yes.**
*Breaking window:* **yes, and this is the window the plan cares about** — from here the stream carries v2 entries. It is *safe* only if step 3 lands before any consumer reads the stream, which is why step 3 is immediately next and why the entry carries `v`.

---

**STEP 3 — Version the entry; make a v1 entry a loud failure.**
*Files:* `src/Teleframe/Bus/StreamSchema.php:41-58` (`encode`), `:70-97` (`decode`), `src/Teleframe/Bus/IngestConsumer.php:478` (decode), `:637` (`retryable`).
*Test:* a v1 entry fed to the v2 consumer is dead-lettered with `reason=unsupported-version` and **acked**, never silently dropped and never mis-parsed. `tests/Bus/StreamSchemaTest.php` re-pinned on the new key order.
*Landable alone?* **Yes.**
*Breaking window:* **no** — this is the safety net for step 2's window.

---

**STEP 4 — Consumer: hydrate by key, delete both ingest branches.**
*Files:* `src/Teleframe/Bus/IngestConsumer.php:493` (constructor from the entry field), `:504` (id-carried hook), `:520-525` (**deleted**), `:527-556` (`:549` ingest **deleted**, replaced by a `TfUpdate` hydration + `Update::fromMirror` dispatch), `src/Teleframe/Handler/HandlerSink.php:22-27` (add `handleKeyed`), `src/Teleframe/Handler/Update.php:82-86` (`fromBus` becomes unreachable from the bus).
*Test:* an end-to-end pass — one producer publish → one consumer cycle → one handler run → `ReplayDedup` keyed on the composite key. Plus: `xautoclaim` re-delivery of the same entry runs the handler **once** (`tests/Bus/IngestConsumerFleetSafetyTest.php` covers the reclaim machinery).
*Landable alone?* **No — this is the step that requires the breaking window opened by step 2 to be closed.** Steps 2 and 3 must be in the same release as step 4, or the daemon publishes entries no consumer can process.
*Breaking window:* **yes** — the whole of it, and it is unavoidable: the stream's entry shape changes and both ends change together.

---

**STEP 5 — `AccountUpdateStream` contract.**
*Files:* `src/Teleframe/Control/AccountUpdateStream.php:21`, `:41`, `:87-105`; `src/Teleframe/Control/RelayTerminal.php:21`, `:58` (docblock).
*Test:* rewrite `tests/Teleframe/Control/AccountUpdateStreamTest.php` against the key-returning reader; assert the hydrate closure is invoked exactly once per `next()` and that a key with no row degrades to `null` rather than throwing.
*Landable alone?* **Yes** — the class has no production caller (§5), so this is pure prevention.
*Breaking window:* **no** for `src/`; **yes** for any host that wired the reader out of tree, which the type change surfaces as a loud error at their seam.

---

**STEP 6 — Pass-through writers and the ops read model.**
*Files:* `src/Teleframe/Bus/IngestConsumer.php:407`, `:496`, `:658`, `:645-659` (`deadLetter` gains the key-bearing `reason`), `src/Teleframe/Supervisor/OpsReadModel.php:200-206`, `bin/standalone-smoke.php:546-550`, `:596-603`.
*Test:* DL publish → replay round-trip carries the same `(account_id, seq, position, ts)` and does **not** re-ingest; `OpsReadModel` still renders a DL row; `standalone-smoke.php` green.
*Landable alone?* **Yes**, but it must land **in the same release as step 4** — a v2 entry dead-lettered through a v1-shaped `deadLetter()` produces a DL row `retryable()` cannot read, and `replayDeadLetter()` then loops it forever.
*Breaking window:* **no** on its own; **coupled** to step 4.

---

**STEP 7 — Close the docs and the frozen-key statement.**
*Files:* `docs/bus.md:196` and the entry-shape description around it; `AGENTS.md` (the "Redis wire keys are opaque state" rule stays; the entry **shape** is now v2 and needs one sentence so the next agent does not "fix" it back).
*Test:* none — documentation.
*Landable alone?* **Yes.**

---

**Steps that cannot be landed without a breaking window: 0, 2, 4, 5(out-of-tree), 6(coupled to 4).** The irreducible core is **2 + 3 + 4 + 6 in one release**. Step 0 may ship earlier as its own change if the operator accepts the mirror capability delta on its own; if not, steps 0–6 collapse into a single release and the breaking window is total rather than partial. **That is the one decision I am handing back with a recommendation rather than a fait accompli: ship step 0 separately (smaller blast radius, independently revertible) unless the mirror's extra fact coverage is known to be load-bearing, in which case fold it into the same release.**

---

## DECISIONS THIS LANE MADE (draft rows for `docs/decisions.md`, **not written** — this lane was read-only)

| # | Decision | Alternatives rejected | Falsifier |
|---|---|---|---|
| **D-040** | `UpdateIngestor` is the producer path's truth writer; the mirror seam is retired from the bus path only. | Teach `MirrorFactWriter` to accept an injected key; run both in one transaction (double-writes, contamination). | A live account shows fact rows the mirror produced and `UpdateIngestor` does not. |
| **D-041** | The producer mints frame `producer:<accountId>:<fromPts>:<ordinal>`. | Redis entry id (does not exist yet); `contentIdentity()` (folds byte-identical repeats — `UpdateIngestor.php:1089`, and D-039 explicitly rejected it at `docs/decisions.md:280-283`). | Duplicate `tf_updates` rows for one Telegram update across a `differenceTooLong` re-dial (`UpdatePollerService.php:526-548`). |
| **D-042** | The v2 entry is `{v, account_id, seq, position, constructor, ts}`; `constructor` is carried **even when no row was stored** (sentinels `-1/-1`), so routing never loses a non-storing ctor. | Routing via a DB read per entry (cost on the hot path, `IngestConsumer.php:301-303` already proves the snapshot discipline). | A non-storing ctor that a host had routed stops being routed. |
| **D-043** | The DL entry does **not** retain the payload; it carries the composite key in `reason` for traceability. | Retain the payload — that is the inversion being undone. | An operator cannot reconstruct a bad update's bytes from the DL. |
| **D-044** | `AccountUpdateStream`'s reader returns a committed key, not a decoded array; the relay consumes the identity row, and a host needing the payload waits for S2's relations. | Add a JSON payload column now (schema migration + retention question). | A wired relay needs fields that only the raw payload carries. |

**Draft note on the ordering proof's harness (§7):** the `sqlite :memory:` in `tests/Ingest/IngestTestCase.php:17-24` cannot prove commit-visibility from a second connection. Recorded here because it is the single assertion in this blueprint that can be green and prove nothing.
