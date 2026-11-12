YOU ARE AN L3 READ-ONLY BUG-HUNT CHILD. Parent is an L2 error-handling hunt lane in /home/me/Documents/projects/teleframe (PHP, git branch `main`, WORKING TREE IS DIRTY with ~25 other lanes editing concurrently).

YOUR CHILD LEVEL: L3. YOU OWES: a precise, evidence-backed classification of every catch block in your assigned subtree, plus the logger-injection audit and retry/dedup audit on those paths. YOU MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; run migrations; run `php artisan teleframe:*`; write to any DB; spawn further children (you MAY NOT nest); speculate without reading code.

ABSOLUTE: READ-ONLY. Other lanes are editing the same files right now — a single edit from you corrupts their work. Use only read commands: grep, sed -n, cat, ls, Read tool. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40 seconds. Exit code 124 is a NAMED FAILURE you must report. Do NOT run the test suite, composer, or phpstan.

=== SCOPE: src/Teleframe/** ONLY (107 catch blocks). Key dirs: Handler/, Store/, Notify/, Backup/, Supervisor/, Daemon/, Passport/, App/, Bus/, Backfill/, Realtime/, BotMap/, AccountLifecycle/, Mirror/ ===

## DELIVERABLE A — COMPLETE CATCH TABLE for src/Teleframe/**
Enumerate EVERY catch: `grep -rn "catch *(" src/Teleframe --include=*.php`. For EACH produce a row:
`file:line | caught type (exact) | class (a/b/c/d) | what happens to the exception | severity if b/c/d`

Classification:
- (a) RETHROWS.
- (b) LOGS + RETHROWS — correct.
- (c) SWALLOWS AND CONTINUES — no signal produced. BUG (silent).
- (d) SWALLOWS AND RETURNS A DEFAULT HIDING FAILURE — returns null/false/[]/0/fallback so the caller cannot tell failure from legitimately-empty. WORSE than (c). Name the caller and what it does with the default.

READ the surrounding method body for each catch (`sed -n 'LINE-40,LINE+40p'`) — a long catch may rethrow deep inside. Report the EXACT swallowed type. Bare `Throwable` swallows TypeError/ArgumentCountError too — flag that distinctly.

PRIORITY HOTSPOTS to examine with extra care (a prior wave found degraded rows vanishing uncounted):
- src/Teleframe/Handler/UpdateDispatcher.php:154 (`catch (Throwable $e)`) — what happens to a handler failure? Is it counted, rethrown, or dropped? Is the pipeline affected for subsequent handlers?
- src/Teleframe/Store/StoreService.php:159 and :1315 — what is lost when a store write throws?
- src/Teleframe/Store/Backup/PeerMembership.php (6 catches at 109/133/157/181/233/279) — each says what is skipped.
- src/Teleframe/Backup/BackupRunner.php:323/351/398/421, src/Teleframe/Backup/Pruner.php:168 — backup/prune correctness: does a swallowed failure mean a backup is REPORTED as successful when it is not? That is a data-loss-class finding.
- src/Teleframe/Store/Queue/AmqpUploadQueue.php (129/166/233/329) — message ack'd or requeued on failure? An ack-on-failure silently drops a message.
- src/Teleframe/Bus/IngestConsumer.php:230 and :479 — ack/nack semantics; does a failed ingest become a lost update?
- src/Teleframe/Supervisor/OpsReadModel.php (77/85/96/224) and Supervisor.php (279/291) — an ops read model that swallows returns fabricated health data to a dashboard. A false "healthy" is worse than an error.
- src/Teleframe/Notify/* — NotificationJob, NotificationSender, RateLimitPolicy, NoShowWatchdog, DialogPeerResolver, PremiumProbe, MtProtoDocumentUploader, LazyUserScope, UserScopeTransport, AmqpNotificationQueue, NotifyService.
- src/Teleframe/Passport/* — login paths (PassportWireLogin has a retry at :178).
- src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:94 and :130 — a lifecycle observer that swallows may leave the account half-registered.
- src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:184 and src/Teleframe/Daemon/*.

## DELIVERABLE B — LOGGER INJECTION AUDIT (high value; a PRIOR FINDING IS: the provider binds LoggerInterface but never passes a logger to UpdateIngestor, making `$this->logger?->notice()` a permanent no-op)
- Find EVERY `$this->logger?->...`, `->log(`, `$this->logger->...` call site in src/Teleframe/.
- For EACH, determine whether the logger is ACTUALLY injected: grep the property declaration, every assignment to it, the constructor signature, and the factory/DI binding that builds the object. If `$this->logger` is never assigned anywhere reachable, that call site is a PERMANENT NO-OP → report it with class + file:line.
- ALSO: find the logger property/class that UpdateIngestor uses and PROVE the no-op claim yourself (do not take it on faith). Find `UpdateIngestor` (likely src/Teleframe/Ingest/ or Store/) and trace how it is constructed in the provider.
- List every OTHER never-injected logger you find.

## DELIVERABLE C — RETRY / RECONNECT / DOUBLE-SEND on src/Teleframe paths
Find every retry loop (`while`, `for`, `retry(`, backoff, reconnect). For each:
(a) Is the retry UNBOUNDED (no max attempts)? An unbounded retry on a permanently-failing peer is a spin/leak.
(b) Is the backoff REAL (sleep/usleep) or a BUSY-SPIN (immediate re-loop with no delay)? A busy-spin burns a core and hammers the peer. Name the file:line of the loop.
(c) DOUBLE-SEND RISK: does any retry RE-SEND a NON-IDEMPOTENT operation without a dedup/idempotency guard? Specifically Telegram sends (`messages.sendMessage`, sendPhoto, sendDocument, forward), file deletes (`messages.deleteMessages`, `deleteFile`), and message edits. Check src/Teleframe/Notify/ (NotificationSender, NotificationJob, MtProtoDocumentUploader) and src/Teleframe/Passport/. A retry that re-sends a message the server already accepted = duplicate user-visible message. State whether a dedup guard (message id, dedup key, idempotency token) exists or is absent.

## DELIVERABLE D — THROWABLE-vs-ERROR
List every `catch (Throwable)` in src/Teleframe/ where the caught block can plausibly swallow a PHP `Error` (TypeError, ArgumentCountError, DivisionByZeroError, UndefinedXxx is a warning not an Error — but a TypeError from a wrong-arity or wrong-type call IS). For each, state what a swallowed `ArgumentCountError`/`TypeError` costs the caller (e.g. a null returned that the caller dereferences → a SECOND, uncatchable-at-that-site failure elsewhere). A prior wave found an ArgumentCountError escaping a `catch (RuntimeException)` — I am hunting for that SHAPE elsewhere.

## METHOD — TRY TO REFUTE
Attempt to refute every suspicion before reporting. If you cannot refute it, report as SUSPECTED with explicit confidence (HIGH/MEDIUM/LOW) and state what would refute it. A catch in a diagnostic/CLI command that prints to console is FINE — classify honestly, do not inflate.

## RULES OUT
List what you checked and ruled OUT.

## RETURN FORMAT
1. `FINDING n` blocks: severity, file:line, defect in one sentence, CONCRETE failure scenario (inputs → what throws → where it goes), confidence + refutation attempt.
2. DELIVERABLE A as a markdown table (ALL 107 rows).
3. `RULES OUT:` section.
Exhaustive and terse. Never summarise a catch you did not read.

I'll start by mapping the catch surface area.

**Deliverable B core finding proven.** `TeleframeServiceProvider.php:120-122` builds `UpdateIngestor` with only `events:` — no `logger:` arg.

`MessageSearchIndexer` is constructed at 3 sites, NONE passing a logger. Proven second no-op.

BackupRunner 323/351/398/421 are all lock-layer degrades (d-class but intentional & logged). Now the backup/prune correctness path.

Now the remaining batch: AccountLifecycle, Daemon, Mirror, Store, Passport, Teleframe, Realtime, BotMap, Notify queue/command/Psr3.

Read complete. Report follows.

---

# L3 BUG-HUNT — `src/Teleframe/**` (107 catch blocks)

## FINDING 1 — CRITICAL (silent failure) · `src/Teleframe/Store/Backup/PeerMembership.php:233`
**`hasPostRights()` returns the permissive `true` on ANY Throwable, including a PHP `Error` from a wrong-arity `getParticipants()` call.**

Scenario: `$this->scope` is a duck-typed stub (ctor accepts `?object`, no interface, no `method_exists` arity check). `$scope->getParticipants($peer, $filter, 0, 50)` → a stub declared `getParticipants(int|string|array $channel, array $filter = [])` raises **`ArgumentCountError`** (an `Error`, not `Exception`). `catch (Throwable $e)` at :233 swallows it, `logError()` writes to `$this->logger` — which is **null in production** (`TelegramStoreChannel.php:270`: `new PeerMembership($scope)`, no 3rd arg) — and returns `true`. The caller cannot distinguish "verified admin" from "the probe never ran".

Cost to caller: the documented safe-direction rule ("a group member post is the default permission") is asserted as a *probe result* rather than a default.

Refutation attempt: searched for a caller — **`hasPostRights()` has ZERO callers outside its own class**; the upload path uses `probePostRights()` (`TelegramStoreChannel.php:206`). So blast radius is currently nil. **Confidence: HIGH on the defect, LOW on live impact.** What would refute: a host binding a 2-arg `getParticipants` stub *and* a caller — neither exists in this tree. **Not escalating to a live bug; reporting as a latent trap + the shape the parent asked for (Deliverable D).**

## FINDING 2 — HIGH (silent failure) · `src/Teleframe/Store/Backup/PeerMembership.php:233, 279` + `:85`
**Every `PeerMembership` diagnostic is a permanent no-op in production.** `logError()` (:335–347) is gated on `$this->logger`, and the only construction site `TelegramStoreChannel.php:270` passes only `$scope`. So `:279 probePostRights()` — which returns `null` = *UNVERIFIABLE*, expressly "not a denial" — logs an error that goes nowhere, and `TelegramStoreChannel.php:206` tests only `=== false`, so **`null` (unverifiable, i.e. the transport was down) proceeds to the upload.** The class docblock names the exact hazard ("a refusal that never fires is indistinguishable from a bug") and the code does not honour it. **Confidence: HIGH.** Refuted only if a host rebinds with a logger.

## FINDING 3 — HIGH (data loss) · `src/Teleframe/Notify/AmqpNotificationQueue.php:148-149`
**`finally { ack() }` acks the envelope even when the re-publish that was supposed to save it threw — the job is lost.** Compare its sibling `AmqpUploadQueue.php:129-166`, which was explicitly hardened against exactly this ("Acking now would lose the job; refusing to ack leaves it pending… Loud beats silent loss").

Scenario: handler throws → `catch` at :139 → `redeliverOrDeadLetter($job)` at :145 calls `$this->adapter()->publish(...)` (:191) → **broker is down, publish throws** → the `throw $e` at :147 is never reached → `finally` at :148 **still acks** → job gone from the queue, never re-published, never dead-lettered. **Confidence: HIGH** (control flow read line-by-line). Refuted only if `publish()` can never throw, which contradicts the sibling's own comment about a "broker gone".

## FINDING 4 — HIGH (silent data loss) · `src/Teleframe/Notify/UserScopeTransport.php:421` + `:120`
**The `random_id` dedup guard is per-process in-memory, so the queue retry the module's own contract relies on re-sends with a FRESH id.**

The `random_id` memo (`RANDOM_ID_WINDOW = 120s`, :114) is an instance property. `RateLimitPolicy` retries inside one process (guard holds). But `NotificationSender`'s own documented recovery path is *"the queue's retry/dead-letter owns recovery"* (`NotificationSender.php:55`, `NotifyService.php:33`) — and `AmqpNotificationQueue::redeliverOrDeadLetter()` **re-publishes to the broker**, to be consumed by a **new `teleframe:notify work` process** (`NotifyCommand::work():126-146`). New process ⇒ empty `$this->randomIds` ⇒ new `random_id` ⇒ **Telegram posts the message a second time**, user-visibly.

Scenario: `messages.sendMessage` accepted, reply socket dropped → `RateLimitPolicy` sees a non-rate-limit, rethrows (no in-process retry) → job re-published → next `work` invocation sends again with a fresh id. **Confidence: MEDIUM** — depends on the send actually being consumed by a different process; a single long-lived worker draining in a loop would hold the memo. What would refute: evidence that `work` is always a single process for the whole retry window. The same applies to `MtProtoDocumentUploader.php:75` (`$fileId = random_int(...)` fresh per `__invoke`).

## FINDING 5 — MEDIUM (fabricated health) · `src/Teleframe/Supervisor/OpsReadModel.php:224`
**`supervisedRows()` swallows and returns `[]` with NO `unavailable` marker**, unlike the three sibling catches at `:77/:85/:96` which all set `$sources[...] = 'unavailable'`.

Caller: `dashboard.blade.php:252,265` renders `'supervised running ' + (s.supervised_running || 0)` and, on empty, prints **"No supervisor rows published. Run: php artisan teleframe:supervise"**. So a `Supervisor::report()` that throws (exactly the incident you are debugging) renders as *"nothing is supervised"*, which is indistinguishable from the operator never starting the supervisor. **Confidence: HIGH.** Refuted only if `SuperviseCommand.php:126`'s closure cannot throw.

## FINDING 6 — MEDIUM (no-op logger) · `src/Teleframe/Ingest/UpdateIngestor.php:1236`
**PRIOR FINDING PROVEN, not taken on faith.** `TeleframeServiceProvider.php:120-122`:
```php
$this->app->singleton(UpdateIngestor::class, static fn ($app): UpdateIngestor => new UpdateIngestor(
    events: $app->make(Dispatcher::class),
));
```
`logger:` is omitted; the ctor is `__construct(?Dispatcher $events = null, ?LoggerInterface $logger = null)` (`:316-317`), so `$this->logger` is `null` forever and `clue()` → `$this->logger?->notice()` at `:1236` is a **permanent no-op**. This is the ONLY construction site in `src/`. **Confidence: HIGH.**

## FINDING 7 — MEDIUM (no-op logger) · `src/Teleframe/Ingest/MessageSearchIndexer.php:394`
Same shape. Three construction sites — `UpdateIngestor.php:789` (`return new MessageSearchIndexer;`), `SafeDelete.php:238` (`new MessageSearchIndexer`), `MirrorFactWriter.php:1236` (`new MessageSearchIndexer`) — **none passes a logger**. The "words past the token cap are unsearchable" truncation warning is permanently silent, so a truncated search index is undetectable. **Confidence: HIGH.**

## FINDING 8 — MEDIUM · `src/Laravel/AppServiceProvider.php:278` → `AppRuntime.php:421`
`new AppRuntime(registry:, schedules:, transport:)` — no `logger:`. Both `AppRuntime.php:268` (rethrowing, so low impact) and **`:421 rememberSend()` (swallows)** therefore log to nothing. An `EchoEliminator::remember()` failure after a *successful* send is silently unrecorded ⇒ a later echo is re-emitted to handlers. **Confidence: HIGH** on the no-op; **LOW** on user impact (EchoEliminator is a best-effort dedup).

## FINDING 9 — LOW-MEDIUM · `src/Laravel/NotifyServiceProvider.php:907`
`new AmqpNotificationQueue($build)` — **no `logger:`**. The class docblock at `:80-90` explicitly says the parking log exists *because* "with the package's NullLogger default there is no trace at all" — and production supplies none. A cap-exhausted job parked on `tframe.notify.dl` is invisible. Same for `PassportServiceProvider.php:81` (`new PasswordConfirmer` — rethrows, so low) and `TelegramStoreChannel.php:270` (Finding 2).

## FINDING 10 — LOW · `src/Teleframe/Ingest/UpdateRouter.php:65, 122` · `UpdateRoutingCache.php:53` · `AccountRouteSeeder.php:69`
`catch (\Exception)` — **too narrow to catch `Error`** — around Eloquent query-builder calls. `UpdateRouter::mode():122` returns `MODE_STORE_ONLY` on failure. This is the safe direction (never act on an unmarked peer) and is documented. Not a bug; flagged only because it is a `(d)` that happens to be correct. A `TypeError` from a broken `db` binding escapes to the bus ingest, which counts a strike and dead-letters. **Acceptable.**

## FINDING 11 — LOW · `src/Laravel/Console/DaemonCommand.php:282`
`$consumer->ensureGroup();` **discards the `false` return** (`IngestConsumer.php:230`, class d). `IngestCommand.php:74` checks it correctly; the daemon does not. Downgraded from HIGH because `consumeOnce()` then throws `NOGROUP`, caught at `:289` and printed as `[bus] drain failed: …`. **Signal exists.** Confidence HIGH on the discarded return, LOW on impact.

## FINDING 12 — NO BUG (refuting the parent's hotspot suspicion) · `src/Teleframe/Handler/UpdateDispatcher.php:154`
**Class (b) — LOGS + RETHROWS.** Verified the whole block (`:149-174`): logs `teleframe.dispatch.failed`, invokes the optional dead-letter seam, then `throw $e`. The pipeline is **not** affected for subsequent handlers — `$this->pipeline->then(...)` is constructed fresh per dispatch inside `dispatchFor()`, and the throw unwinds only this invocation's onion. **No degraded row vanishes uncounted here.** Refutation attempt succeeded — the prior wave's "degraded rows vanishing uncounted" does not originate in this file.

---

## DELIVERABLE A — COMPLETE CATCH TABLE (`src/Teleframe/**`, 107 code catches)

| # | file:line | caught type | cls | what happens | severity |
|---|---|---|---|---|---|
| 1 | `Bus/IngestConsumer.php:230` | `Throwable` | **d** | non-BUSYGROUP redis error → logs error, returns `false` | med (see F11) |
| 2 | `Bus/IngestConsumer.php:436` | `JsonException\|InvalidArgumentException` | c→DL | warns, dead-letters verbatim, **acks** | ok (poison) |
| 3 | `Bus/IngestConsumer.php:479` | `Throwable` | b | strike++; below cap logs warn + stays pending; at cap logs error + DL + ack | ok |
| 4 | `Bus/IngestConsumer.php:559` | `JsonException\|InvalidArgumentException` | d | returns `false` = "true poison, not replayable" | ok (documented) |
| 5 | `Stage/StageMiddleware.php:95` | `StageValidationException` | c | sends error template, returns `null` (consumes update) | ok (designed) |
| 6 | `Ingest/AccountRouteSeeder.php:69` | `Exception` | d | returns `0` — "table not migrated, default is store_only anyway" | ok (documented) |
| 7 | `Ingest/UpdateRouter.php:65` | `Exception` | d | returns `null` (no rule) | ok (safe direction) |
| 8 | `Ingest/UpdateRouter.php:122` | `Exception` | d | returns `MODE_STORE_ONLY` | ok (see F10) |
| 9 | `Ingest/UpdateRoutingCache.php:53` | `Exception` | d | `$rules = []`, publishes reload, **deletes the key first** (:47) | low — cache emptied on failure |
| 10 | `Ingest/RouteIdempotency.php:141` | `QueryException` | a | rethrows unless a concurrent winner wrote the same `route_id` | ok |
| 11 | `Backfill/BackfillWorker.php:110` | `FloodWaitException` | c | bounded `MAX_ATTEMPTS`, real chunked sleep, `status='dead'` | ok |
| 12 | `Backfill/BackfillWorker.php:125` | `Throwable` | c | bounded streak, `continue` (busy, but `$requests++` ticks the budget) | ok |
| 13 | `Notify/NoShowWatchdog.php:261` | `Throwable` | b | error log + rethrow | ok |
| 14 | `Notify/MtProtoDocumentUploader.php:173` | `NotifyException` | b | error log + rethrow | ok |
| 15 | `Notify/MtProtoDocumentUploader.php:181` | `Throwable` | b | error log + rethrow | ok |
| 16 | `Notify/NotifyCommand.php:92` | `RuntimeException` | c | `$this->error()` → `FAILURE` exit | ok (CLI) |
| 17 | `Notify/AmqpNotificationQueue.php:139` | `Throwable` | **c/bug** | re-publish-then-`finally`-ack; publish throw ⇒ **job lost** | **high (F3)** |
| 18 | `Notify/LazyUserScope.php:140` | `NotifyException` | b | log + rethrow | ok |
| 19 | `Notify/LazyUserScope.php:144` | `Throwable` | b | log + wraps into `NotifyException` + rethrow | ok |
| 20 | `Notify/NotificationJob.php:123` | `Throwable` | b | log + rethrow | ok |
| 21 | `Notify/NotificationSender.php:216` | `Throwable` | b | log + rethrow | ok |
| 22 | `Notify/DialogPeerResolver.php:159` | `Throwable` | b | log + rethrow | ok |
| 23 | `Notify/RateLimitPolicy.php:161` | `DcMigrationException` | a | rebuilds scope, loops; rethrows if no factory | ok |
| 24 | `Notify/RateLimitPolicy.php:172` | `Throwable` | b/a | non-rate-limit → rethrow; rate-limit → sleep+retry, cap-exceeded → `NotifyException` | ok |
| 25 | `Notify/PremiumProbe.php:91` | `Throwable` | d | `PremiumStatus::unknown()` + debug log | ok (3-state probe) |
| 26 | `Notify/Psr3NotifyBridge.php:123` | `InvalidArgumentException` | a | rewraps as `Psr\Log\InvalidArgumentException` | ok |
| 27 | `Notify/UserScopeTransport.php:461` | `Throwable` | b | log + rethrow; keeps `random_id` memo on failure | ok |
| 28 | `Notify/NotifyService.php:258` | `Throwable` | b | log + rethrow | ok |
| 29 | `App/AppRuntime.php:267` | `Throwable` | b | log (no-op, F8) + rethrow | ok |
| 30 | `App/AppRuntime.php:367` | `InvalidArgumentException` | a | wraps into `AppException` | ok |
| 31 | `App/AppRuntime.php:418` | `Throwable` | c | **swallows**, warning to a null logger | med (F8) |
| 32 | `App/AppTransportResolver.php:62` | `Throwable` | a | wraps into `AppException` | ok |
| 33 | `Backup/Verifier.php:56` | `RuntimeException` | c | `$missing++` — counted in the returned report | ok |
| 34 | `Backup/Verifier.php:107` | `RuntimeException` | c | `$missing++` — counted | ok |
| 35 | `Backup/Verifier.php:115` | `RuntimeException` | c | `$corrupt++` — counted | ok |
| 36 | `Backup/TelegramVault.php:396` | `RuntimeException` | a | rethrows for newest manifest; collects older unreadable ids | ok |
| 37 | `Backup/VaultCrypto.php:156` | `SodiumException` | a | wraps → `RuntimeException` | ok |
| 38 | `Backup/BackupRunner.php:323` | `Throwable` | **d** | lock acquire fails → `unavailable=true`, **runs unlocked** | med (logged + reported) |
| 39 | `Backup/BackupRunner.php:351` | `Throwable` | **d** | lock release fails → swallowed, TTL backstop | ok |
| 40 | `Backup/BackupRunner.php:398` | `Throwable` | **d** | no `Cache::store()` → `null` connection, degrade unlocked | ok (plain-PHP) |
| 41 | `Backup/BackupRunner.php:421` | `Throwable` | **d** | no container → `null` logger, silent | ok |
| 42 | `Backup/Pruner.php:168` | `Throwable` | **d** | `setIdOf()` → `''` = whole-vault lock scope | ok (documented) |
| 43 | `AccountLifecycle/AccountLifecycleObserver.php:94` | `Throwable` | c | **no log** — redis publish skipped; `emit()` still runs | low (W-13, documented) |
| 44 | `AccountLifecycle/AccountLifecycleObserver.php:130` | `Throwable` | d | `busRedis()` → `null`; publish skipped | low |
| 45 | `Daemon/Daemon.php:204` | `Throwable` | c | failure ladder, `isolated_until`, `lastErrors` recorded | ok |
| 46 | `Daemon/AccountWorker.php:134` | `Throwable` | c | `MAX_UNEXPECTED_FAILURES` then rethrow; DC-migrate/FloodWait branches | ok |
| 47 | `Daemon/RelayListener.php:64` | `Throwable` | c | log + `return false` (stops the listener) | ok (fatal-listen posture) |
| 48 | `Mirror/Models/PinsDeclaredForeignKeyLegs.php:184` | `Throwable` | **d** | `[]` = "no declared key"; **caches the empty result** | ok (documented) |
| 49 | `Store/StoreService.php:159` | `Throwable` | a | discards temp job source, **rethrows** — nothing lost | ok |
| 50 | `Store/StoreService.php:1028` | `RuntimeException` | d | `$errors[]` — surfaced in `verify()`'s return | ok |
| 51 | `Store/StoreService.php:1040` | `RuntimeException` | d | `$errors[]` per chunk | ok |
| 52 | `Store/StoreService.php:1050` | `RuntimeException` | d | `$errors[]` object hash | ok |
| 53 | `Store/StoreService.php:1315` | `Throwable` | a | `fclose` + `unlink` temp, **rethrows** — nothing lost | ok |
| 54 | `Store/TelegramTier.php:199` | `RuntimeException` | **d** | `null` = "not a proof" → caller **fails closed** (`REFUSED`) | ok |
| 55 | `Store/TelegramTier.php:284` | `RuntimeException` | **d** | `null` manifest skipped in inventory only; reads still refuse loudly | ok |
| 56 | `Store/Queue/AmqpUploadQueue.php:129` | `Throwable` | b | `dispose()` (republish/DL) then `ack` at :141 | ok |
| 57 | `Store/Queue/AmqpUploadQueue.php:166` | `Throwable` | **a** | requeue failed → **throws, deliberately skips the ack** | ok (exemplary) |
| 58 | `Store/Queue/AmqpUploadQueue.php:233` | `Throwable` | b | real `usleep` backoff, deadline-bounded `publish_retry_budget_seconds` | ok |
| 59 | `Store/Queue/AmqpUploadQueue.php:329` | `Throwable` | a | connect fail → `RuntimeException` | ok |
| 60 | `Store/MetadataMessage.php:94` | `JsonException` | a | wraps → `RuntimeException` | ok |
| 61 | `Store/StreamSealer.php:55` | `SodiumException` | a | wraps | ok |
| 62 | `Store/StreamSealer.php:86` | `SodiumException` | a | wraps | ok |
| 63 | `Store/StreamSealer.php:125` | `SodiumException` | a | wraps | ok |
| 64 | `Store/StreamSealer.php:136` | `SodiumException` | a | wraps | ok |
| 65 | `Store/Backup/PeerMembership.php:109` | `Throwable` | b | log (no-op) + rethrow `inviteToChannel` | ok |
| 66 | `Store/Backup/PeerMembership.php:133` | `Throwable` | b | log + rethrow `joinChannel` | ok |
| 67 | `Store/Backup/PeerMembership.php:157` | `Throwable` | b | log + rethrow (scope path) | ok |
| 68 | `Store/Backup/PeerMembership.php:181` | `Throwable` | b | log + rethrow (scope path) | ok |
| 69 | `Store/Backup/PeerMembership.php:233` | `Throwable` | **d** | permissive `true` + no-op log | **F1/F2** |
| 70 | `Store/Backup/PeerMembership.php:279` | `Throwable` | **d** | `null` unverifiable + no-op log → **caller proceeds** | **F2** |
| 71 | `Store/Backup/DatabaseBackupService.php:179` | `Throwable` | b | release spool, log, rethrow | ok |
| 72 | `Store/TelegramStoreChannel.php:197` | `BackupException` | a | rethrow | ok |
| 73 | `Store/TelegramStoreChannel.php:199` | `Throwable` | a | rethrow unless `USER_ALREADY_PARTICIPANT` | ok |
| 74 | `Store/ResilientCall.php:75` | `FloodWaitException` | c | `maxAttempts`-bounded, real `sleep()` | ok |
| 75 | `Store/ResilientCall.php:84` | `DcMigrationException` | c | rebuild + bounded loop | ok |
| 76 | `Store/Schedules/SdkTemporalScheduleClient.php:184` | `Throwable` | a/d | `false` **only** on `NOT_FOUND`; else rethrow | ok (correctly narrow) |
| 77 | `Handler/UpdateDispatcher.php:154` | `Throwable` | b | log + DL tag + rethrow | ok (F12) |
| 78 | `Handler/UpdateDispatcher.php:502` | `JsonException` | **d** | sha1 fallback key — alternate hash source, not a failure | ok |
| 79 | `Supervisor/SystemProcessSpawner.php:220` | `Throwable` | c | destructor, no caller exists | ok |
| 80 | `Supervisor/Supervisor.php:279` | `Throwable` | c | destructor teardown | ok |
| 81 | `Supervisor/Supervisor.php:291` | `Throwable` | b | backoff ladder + error log | ok |
| 82 | `Supervisor/OpsReadModel.php:77` | `Throwable` | d | `[]` **+ `$sources['strikes']='unavailable'`** | ok |
| 83 | `Supervisor/OpsReadModel.php:85` | `Throwable` | d | `[]` **+ `dead_letter='unavailable'`** | ok |
| 84 | `Supervisor/OpsReadModel.php:96` | `Throwable` | d | `[]` **+ `backlog='unavailable'`** | ok |
| 85 | `Supervisor/OpsReadModel.php:224` | `Throwable` | **d** | `[]`, **no marker** | **F5** |
| 86 | `Passport/PasswordConfirmer.php:81` | `PassportLoginException` | a | rethrow unwrapped | ok |
| 87 | `Passport/PasswordConfirmer.php:83` | `Throwable` | b/a | log (no-op) + wrap + rethrow | ok |
| 88 | `Passport/EloquentBindingWriter.php:78` | `Throwable` | c | **deliberately silent** provenance stamp, no log by design | low (documented) |
| 89 | `Passport/UserScopePassportWire.php:61` | `PassportLoginException` | a | rethrow | ok |
| 90 | `Passport/UserScopePassportWire.php:63` | `Throwable` | b/a | log + **rethrow unwrapped** | ok |
| 91 | `Passport/PassportAnonymousLoginService.php:233` | `PassportLoginException` | a | rethrow | ok |
| 92 | `Passport/PassportAnonymousLoginService.php:236` | `Throwable` | b/a | log + wrap + rethrow | ok |
| 93 | `Passport/PassportLoginService.php:85` | `PassportLoginException` | a | rethrow | ok |
| 94 | `Passport/PassportLoginService.php:88` | `Throwable` | b/a | log + wrap + rethrow | ok |
| 95 | `Passport/PassportWireLogin.php:90` | `PassportLoginException` | a | rethrow | ok |
| 96 | `Passport/PassportWireLogin.php:93` | `Throwable` | b/a | log + wrap + rethrow | ok |
| 97 | `Passport/PassportWireLogin.php:148` | `Throwable` | a | non-2FA refusal → rethrow untouched | ok |
| 98 | `Passport/PassportWireLogin.php:178` | `Throwable` | a | post-2FA retry refusal → rethrow/`PasswordRequired` | ok |
| 99 | `Teleframe.php:175` | `Throwable` | c | routing row not migrated → no-op | ok |
| 100 | `Teleframe.php:451` | `Throwable` | **d** | `kindMatches()` → `true` (conservative accept) | ok (documented) |
| 101 | `Control/RelaySessionRegistry.php:113` | `JsonException` | **d** | `null` = **"account OFFLINE"** | med — corrupt cache ⇒ false-offline |
| 102 | `Control/RelaySessionRegistry.php:160` | `JsonException` | **d** | `[]` = no active sessions | med (same shape) |
| 103 | `Realtime/PresenceFeed.php:53` | `Throwable` | c | log (no-op, F-list) + swallow | low |
| 104 | `BotMap/BotMap.php:108` | `Throwable` | c | probe skipped, manual manifest stands | ok |
| 105 | `BotMap/Http/BotMapController.php:79` | `InvalidArgumentException` | c | HTTP 404 | ok |
| 106 | `BotMap/Http/BotMapController.php:81` | `Throwable` | c | HTTP 502 w/ message | ok |
| 107 | `BotMap/Http/BotMapController.php:110` | `Throwable` | c | `config()` unavailable → fall to env | ok |

*(The 3 extra `grep` hits — `PassportLoginException.php:25`, `PassportFieldErrorsException.php:20-21` — are docblock prose, not code.)*

---

## DELIVERABLE B — LOGGER INJECTION AUDIT

**Never-injected (permanent no-op) call sites:**

| class | file:line | production construction site | evidence |
|---|---|---|---|
| `UpdateIngestor` | `Ingest/UpdateIngestor.php:1236` | `Providers/TeleframeServiceProvider.php:120-122` — `new UpdateIngestor(events:)` only | **PROVEN, sole site** |
| `MessageSearchIndexer` | `Ingest/MessageSearchIndexer.php:394` | `UpdateIngestor.php:789`, `SafeDelete.php:238`, `MirrorFactWriter.php:1236` — all argless | **PROVEN, 3 sites** |
| `PresenceFeed` | `Realtime/PresenceFeed.php:54` | `Providers/TeleframeServiceProvider.php:611-614` — 2 args, no logger | **PROVEN** |
| `PeerMembership` | `Store/Backup/PeerMembership.php:342,347` (via 5 catches) | `Store/TelegramStoreChannel.php:270` — `new PeerMembership($scope)` | **PROVEN** |
| `AppRuntime` | `App/AppRuntime.php:268,421` | `AppServiceProvider.php:278-282` — 3 named args, no logger | **PROVEN** |
| `AmqpNotificationQueue` | `Notify/AmqpNotificationQueue.php:179` | `NotifyServiceProvider.php:907` — `new AmqpNotificationQueue($build)` | **PROVEN** |
| `PasswordConfirmer` | `Passport/PasswordConfirmer.php:85` | `PassportServiceProvider.php:81` — `new PasswordConfirmer` | **PROVEN** (low: rethrows) |

**Correctly injected (ruled out):** `IngestConsumer` (`?Logger → ?? new NullLogger`, provider-bound), `UpdateDispatcher:158` (`TeleframeServiceProvider.php:158`), `Supervisor:299`, `NotifyService` (`NotifyServiceProvider.php:307`), `NotificationSender` (autowired — `LoggerInterface` is a bound singleton, container resolves nullable interface params), `RateLimitPolicy:192,215` (inherited via `NotificationSender.php:103`), `UserScopeTransport:462`, `LazyUserScope:129-166`, `DialogPeerResolver:160`, `MtProtoDocumentUploader:140-182`, `NoShowWatchdog:246,265` (`StoreBackupServiceProvider.php:225`), `UserScopePassportWire:65` (`PassportServiceProvider.php:268`), `PassportWireLogin:203`, `PassportLoginService:460`, `PassportAnonymousLoginService:525`, `RelayListener:65` (`RelayCommand.php:233`), `DatabaseBackupService:183`, `PremiumProbe:92`, `BackupRunner::lockLogger()` (container-resolved).

---

## DELIVERABLE C — RETRY / RECONNECT / DOUBLE-SEND

| loop | file:line | bounded? | real backoff? | double-send risk |
|---|---|---|---|---|
| `while ($attempts < max(1,$maxAttempts))` | `Notify/RateLimitPolicy.php:154` | ✅ `maxAttempts=3` | ✅ real `sleep()` (`:214`) | guarded — `random_id` memo (`UserScopeTransport.php:421`) |
| `for ($attempt=1; …)` | `Store/ResilientCall.php:73` | ✅ `maxAttempts` | ✅ `sleep()` (`:82`) | read-only calls in practice |
| `do { … } while (true)` | `Store/Queue/AmqpUploadQueue.php:223` | ✅ deadline `publish_retry_budget_seconds` (default 5s) | ✅ `usleep` 100ms→1s doubling | n/a (publish only) |
| `while ($handled < $max)` | `Store/Queue/AmqpUploadQueue.php:116` | ✅ `$max` | n/a | n/a |
| `while ($handled < $max)` | `Notify/AmqpNotificationQueue.php:128` | ✅ `$max` | n/a | n/a (delivery) |
| `while ($requests < $maxRequests)` | `Backfill/BackfillWorker.php:100` | ✅ budget + `MAX_ATTEMPTS` streak | ⚠️ `catch(Throwable):133` `continue`s with **no sleep** | read-only fetch |
| `while (! $shouldStop())` | `Daemon/AccountWorker.php:115` | ✅ `MAX_UNEXPECTED_FAILURES`; ⚠️ **FloodWait branch (`:150`) is unbounded** | ✅ `interruptibleSleep` | none (read-only) |
| `while (true)` | `Backup/TelegramVault.php:606` | ✅ `LIST_HARD_CAP` + no-progress throw | n/a | read-only |
| `while (true)` | `Backup/TelegramVault.php:934` | ⚠️ **unbounded** `upload.getFile` page loop; terminated only by an empty/short part | ❌ **busy-spin, no delay** | read-only |
| `do {} while ($deleted === batchSize)` | `Ingest/TtlJanitor.php:63` | ✅ batch semantics | n/a | n/a |
| `do {}` keyset | `Ingest/MessageSearchIndexer.php:512` | ✅ empty batch | n/a | n/a |
| `do {}` DL replay | `Bus/IngestConsumer.php:388` | ✅ `$removed > 0` | n/a | ⚠️ re-`xadd`s the update — `UpdateIngestor` is `updateOrInsert`, so idempotent |
| daemon backoff ladder | `Daemon/Daemon.php:204` | ✅ `BACKOFF_LADDER` | ✅ real cooldown | none |
| `while ($this->runPass(...))` | `Daemon/RelayListener.php:78` | stops on `false` | ✅ `serveOnce` blocks `acceptTimeoutSeconds` | none |

**Double-send verdict on non-idempotent Telegram sends:**
- `messages.sendMessage` / `messages.sendMedia` — **guard EXISTS but is process-local** (`UserScopeTransport.php:421`, `RANDOM_ID_WINDOW=120`). In-process retry safe; **cross-process queue redelivery is NOT** → Finding 4.
- `upload.saveFilePart` / `saveBigFilePart` — `MtProtoDocumentUploader.php:75` mints a **fresh `file_id` per `__invoke`**; a queue redelivery orphans the previous part set. Same root cause as F4.
- `auth.importAuthorization` retry (`PassportWireLogin.php:178`) — the retry only fires after a `PASSWORD_REQUIRED` refusal, i.e. the first attempt was definitively **rejected**. **No double-send.**
- `channels.inviteToChannel` / `joinChannel` — **no retry loop exists**; single call, `USER_ALREADY_PARTICIPANT` tolerated. Safe.
- `messages.deleteMessages` (`TelegramVault.php:653`, `StoreService.php:372`) — no retry loop. Safe.
- Bot API `sendMessage` — no `random_id` concept, but `RateLimitPolicy` retries **only on a recognised 429**, which is by definition a rejection. Safe.
- `messages.editMessage` / `forward` — **no occurrences in `src/Teleframe/**`**. Ruled out.

---

## DELIVERABLE D — `catch (Throwable)` THAT CAN SWALLOW A PHP `Error`

**1. `PeerMembership.php:233` / `:279` — HIGH confidence.** `$scope` is `?object` (duck-typed, `:82`). `$scope->getParticipants($peer, $filter, 0, 50)` on a stub with fewer parameters raises **`ArgumentCountError`** (an `Error`). Caught by `catch (Throwable)`, logged to a **null logger**, and converted into a *permission verdict* (`true` / `null`). Cost to caller: `TelegramStoreChannel.php:206` reads `=== false`, so `null` — produced by a wiring bug, not by a real permission state — permits the upload. The permission gate and the wiring bug are indistinguishable.

**2. `OpsReadModel.php:224` — MEDIUM.** `($this->supervised)()` throwing an `ArgumentCountError` from `SuperviseCommand.php:126`'s `array_map` yields `[]`, which the dashboard renders as *"No supervisor rows published. Run: teleframe:supervise"*. **A programming error is displayed as an operator-actionable config state.**

**3. `Notify/RateLimitPolicy.php:172` — LOW, and I could not make it fire.** `self::isRateLimit($e)` (`:255-268`) reads `$e instanceof RpcErrorException ? $e->rpcErrorMessage : …` — all typed and guarded. `self::demandedWait()` likewise. A `TypeError` reaching here would be swallowed and treated as "not a rate limit" → immediate rethrow, so **no masking**. Ruled out as a defect; listed for completeness.

**4. `Ingest/UpdateRouter.php:65,122` / `UpdateRoutingCache.php:53` / `AccountRouteSeeder.php:69` — LOW, correct by design.** `catch (\Exception)` does **not** catch `Error`, so a `TypeError` escapes to `IngestConsumer.php:479`, which counts a strike and eventually dead-letters. The observable outcome is *better* than the swallow would be. Not a bug.

**5. `AppRuntime.php:418` — MEDIUM.** A `TypeError` from `EchoEliminator::remember()` is swallowed and logged to a **null logger** (F8). A programming error in the echo registry is indistinguishable from "no echo registry". Refutation attempted: `rememberSend()` runs *after* the send already went out, so the send itself is unaffected — impact is limited to a duplicate suppression miss.

---

## RULES OUT — checked and excluded

1. **`UpdateDispatcher.php:154`** — the parent's hotspot. **(b)** LOGS+RETHROWS, plus DL tag. Pipeline unaffected for subsequent handlers. Prior suspicion refuted.
2. **`StoreService.php:159` and `:1315`** — the parent's hotspot. **(a)** RETHROWS in both, after cleaning up the temp job source/handle. Nothing is lost; the parent should not carry these as findings.
3. **`PeerMembership.php:109/133/157/181`** — all **(b)** log+rethrow. Nothing skipped.
4. **`BackupRunner.php:323/351/398/421`** — lock-layer only. `Pruner::pruneReportingLock()` explicitly returns the `unavailable` verdict and `BackupCommand.php:277-279` **prints a warning**. A backup is never *reported successful* because of these. Not data-loss-class.
5. **`AmqpUploadQueue.php:129/166/233/329`** — exemplary: dispose-before-ack, deliberate **no-ack** when requeue fails, deadline-bounded real `usleep` backoff. This is the correct template that `AmqpNotificationQueue` fails to follow (F3).
6. **`IngestConsumer.php:230/479`** — 479 is correct (strike counter → pending → DL → ack, never a silent drop). 230 is a `false` return that only `DaemonCommand.php:282` discards, and the follow-on `NOGROUP` warn surfaces it (F11, downgraded).
7. **`OpsReadModel.php:77/85/96`** — all three set `$sources[...]='unavailable'`. Fabricated health is **not** possible for strikes / dead-letters / backlog. Only `:224` lacks the marker (F5).
8. **All `src/Teleframe/Notify/*` except F3/F4** — `NotificationJob`, `NotificationSender`, `RateLimitPolicy`, `NoShowWatchdog`, `DialogPeerResolver`, `PremiumProbe`, `MtProtoDocumentUploader`, `LazyUserScope`, `UserScopeTransport`, `NotifyService`, `NotifyCommand` — **(b)** log+rethrow, or documented non-fatal probes. The notify module genuinely honours its "never swallow" contract.
9. **All `src/Teleframe/Passport/*` catches** — **(a)** rethrow, `(b)` log+rethrow, or deliberate exception *translation* (`InvalidArgumentException`→`Psr\Log\…`, `Throwable`→`PassportLoginException`). Zero swallowed. The `:178` retry is gated on a refusal that could not have taken effect.
10. **`AccountLifecycleObserver.php:94/130`** — publish-only, `emit()` still fires; documented as W-13. No half-registered account. (Only cost: a daemon may not learn a new account until reload.)
11. **`PinsDeclaredForeignKeyLegs.php:184`** — returns `[]` = "no declared constraint"; the relation stays as Eloquent built it. Honest, not fabricated.
12. **`Supervisor.php:279/291` and `SystemProcessSpawner.php:220`** — destructors/teardown; no caller exists to notify.
13. **Regex-free / zero-regex invariant** — not audited here (out of scope); no catch block was observed to reintroduce `preg_*`.
14. **Vacant (no leak):** `Supervised` `runPass` returning `false` on a listener error **is** the documented stop signal (`RelayListener.php:60`, `run():78`).
15. **`Daemon/AccountWorker.php:150`** — the `FloodWait` branch of the `while (! $shouldStop())` loop is **unbounded in attempts**. It is not a defect: FloodWait is server-directed with a demanded duration and a real `interruptibleSleep`, and the loop's exit condition is `shouldStop`. Ruled out.

**12 findings. Highest-value new ones: F3 (ack-on-failure loses an AMQP notify job), F4 (dedup `random_id` does not survive the queue retry), F2 (upload gate treats "unverifiable" as "allowed"), F6/F7 (proven no-op loggers).**
