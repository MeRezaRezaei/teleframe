You are an L3 READ-ONLY investigator in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package called "teleframe").

CONTEXT: A hunt for "test-fidelity defects" — production defects that survived because a TEST DOUBLE lies about the shape of the thing it fakes. Already confirmed, for CONTEXT only: tests/Support/ArrayRedis.php:295 and tests/Support/FakeStoreApi.php:386.

YOUR SLICE (only these files — do not wander):
- tests/Notify/FakeAmqpAdapter.php
- tests/Notify/FakeBotClient.php
- tests/Notify/FakeNotifyJob.php
- tests/Notify/FakeNotifyQueue.php
- tests/Notify/FakeQueueManager.php
- tests/Notify/FakeScopeDialer.php
- tests/Notify/RecordingQueue.php
- tests/Core/Wire/FakeHandshakeServer.php
- src/Teleframe/Testing/FakeDispatcher.php and its test tests/App/FakeDispatcherAppTest.php, plus the production handler pipeline it stands in for (src/Teleframe/Handler/* — UpdateDispatcher, Pipeline, HandlerRegistry, HandlerMatcher)
- tests/Handler/* (DispatcherTest, FakeRunningModeTest, InMemoryCacheTest, InMemoryCacheTtlTest, ReplayDedupTest) and whatever in-memory doubles those use
- Every test consuming the above.
Production side: src/Teleframe/Notify/*, src/Core/MTProto/* for the handshake server, src/Teleframe/Handler/* for the dispatcher. Vendor (illuminate/queue, illuminate/contracts, symfony/console, php-amqplib if present) is authoritative for interface signatures — read vendor/, do not recall.

METHOD — prove every claim by reading BOTH sides:
1. For EVERY public method of each fake, find the REAL interface/class it stands in for and record the ACTUAL signature with file:line. For FakeDispatcher specifically: does it reproduce the real dispatcher's routing semantics (handler matching, priority, first-match, middleware onion, error isolation, logging-on-throw)? Diff its logic against src/Teleframe/Handler/UpdateDispatcher.php method by method and report any semantic divergence — an in-memory dispatcher that is simpler than the real one makes its tests non-probative.
2. Report every divergence: missing method, EXTRA method (a test can pass by calling something production lacks), wrong arity, wrong return type, wrong param name, wrong constant, wrong default, wrong exception type, and behavioural differences — especially errors the real thing raises that the fake never raises (queue Job lifecycle events, before/after hooks, failed(), exception rethrow, AMQP nack/requeue, transport dial failures).
3. Find TAUTOLOGIES: methods that are `return true`/`return []`/`return null` with no failure path; catch-alls that swallow; assertions that cannot fail.
4. Find TESTS THAT PIN A BUG: tests whose expected value encodes the fake's wrong behaviour rather than correct behaviour. Quote both sides.

RULES (ABSOLUTE):
- NEVER edit, create, stage, commit, revert, stash, or checkout anything in the repo. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Do NOT run the full suite — do not run phpunit at all; static reading only.
- You MAY write throwaway probe scripts to /tmp/fidelity/ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` with 10-60 secs. Exit 124 is a named failure to report, not a silent retry.

FIRST ACTION (before anything else): append one row to /tmp/fidelity/registry.md with: agent id, level L3, rung EXECUTION, parent L2 test-fidelity lane, assigned artifact, start time. Create the file if needed.

DELIVERABLE: write full findings to `/tmp/fidelity/slice-notify-handler.md` as markdown. Then RETURN only: (a) inventory table (class, file:line, what it fakes, verified real signature), (b) numbered divergences with side-by-side quoted snippets and file:line, (c) tautologies and bug-pinning tests, (d) a one-paragraph systemic read. Dense and specific. Quote code. No speculation — mark anything unverified.

I'll start by registering, then investigate.

Findings written to `/tmp/fidelity/slice-notify-handler.md`.

## (a) INVENTORY

| Double | file:line | Stands in for | Verified real signature |
|---|---|---|---|
| `FakeAmqpAdapter` | `tests/Notify/FakeAmqpAdapter.php:14` | injected broker adapter of `AmqpNotificationQueue` | duck-type only, contract documented `src/Teleframe/Notify/AmqpNotificationQueue.php:47-57` |
| `FakeBotClient extends BotClient` | `tests/Notify/FakeBotClient.php:17` | `Bot\Services\BotClient` | `call(string,array):array` `src/Bot/Services/BotClient.php:43`; ctor `:26-34` |
| `FakeNotifyJob extends Jobs\Job` | `tests/Notify/FakeNotifyJob.php:15` | delivered `Contracts\Queue\Job` | abstract `getJobId/getRawBody`; `uuid` `Job.php:86`; `delete` `:110`; `getQueue` `:398` |
| `FakeNotifyQueue implements Queue` | `tests/Notify/FakeNotifyQueue.php:19` | `Contracts\Queue\Queue` | all 14 methods verified 1:1 vs `vendor/…/Contracts/Queue/Queue.php:13-129` |
| `FakeQueueManager implements Factory` | `tests/Notify/FakeQueueManager.php:16` | `Contracts\Queue\Factory` | `connection($name = null)` `vendor/…/Factory.php:13` |
| `FakeScopeDialer` | `tests/Notify/FakeScopeDialer.php:26` | live `UserAccountScope` | duck-typed: `UserScopeTransport.php:232,457`, `MtProtoDocumentUploader.php:172` |
| `RecordingQueue` | `tests/Notify/RecordingQueue.php:15` | `NotificationQueueContract` | `src/Teleframe/Notify/NotificationQueueContract.php:22,31,37,45` — all 4 match |
| `FakeHandshakeServer` | `tests/Core/Wire/FakeHandshakeServer.php:27` | a Telegram DC | client is `AuthKeyFactory::generate(PlainConnection,int,?Logger)` `src/Core/MTProto/Crypto/AuthKeyFactory.php:148` |
| `FakeDispatcher` (**src**, shipped) | `src/Teleframe/Testing/FakeDispatcher.php:28` | running-mode harness — **constructs the real class** at `:60` | `new UpdateDispatcher(…, array $middleware=[], int $dedupTtl=60, ?LoggerInterface, ?callable $deadLetter)` `UpdateDispatcher.php:95-104` |
| `ArrayCache` | `tests/Support/ArrayCache.php:14` | PSR-16 registry | matches `vendor/psr/simple-cache/src/CacheInterface.php` — **TTL discarded** |
| `TtlArrayCache` | `tests/Handler/ReplayDedupTest.php:148` | same, tickable | same |

## (b) DIVERGENCES (highest first)

**D1 — the fake uploads the file production never uploads.** `FakeBotClient.php:50-53` does `@file_get_contents($params['document'])` and stores the bytes. Production ships the *path string*: `BotClient.php:67` `$request->asJson()->post($url,$params)` with `'document' => $attachment['path']` (`NotificationSender.php:202`). No `attach://`, no multipart anywhere in `BotClient`. **[inference, unverified against live API]** Telegram would refuse a local path there; every test reports delivery. → B1.

**D2 — `FakeBotClient::call()` erases every guard.** Missing: empty-token `RuntimeException` (`BotClient.php:45-47`, and the provider deliberately binds `''` at `NotifyServiceProvider.php:243-245`); `$request->retry($this->retries…)` (`:53-55`, fake built with `retries=0`); the empty-body branch (`:83-92`); and `if (!$json || empty($json['ok'])) throw new TelegramException(...,(int)$errorCode)` (`:94-98`). The429 path is reachable only via a hand-minted exception — `RateLimitedSendTest.php:88-107` defines its own anonymous `BotClient` to raise one.

**D3 — always `['ok'=>true,'result'=>['message_id'=>1]]`** for every method; `NotifyService.php:298` branches on `$receipt->response['_offline']`, unrepresentable here.

**D4 — `$attempts` counts `call()` entries**, not transport retries (which happen *inside* one `call()`).

**D5 — `FakeNotifyQueue::pop($queue)` ignores `$queue`** (`FakeNotifyQueue.php:102-110` vs `Queue.php:114`). Driver calls `pop($this->queue)` (`LaravelQueueNotificationQueue.php:111`); draining the DL queue or the wrong queue is unobservable.

**D6 — `push*` never re-enqueues, so the retry ladder `0→1→2→3→DL` is untestable.** `FakeNotifyQueue.php:62-67` appends only to `$pushed`; `$envelopes` is written solely by `seed()`/`seedRaw()` (`:126,:143`). Tests hand-seed a job *already at the cap* (`:133`). A bug on the 2nd hop is invisible. `FakeAmqpAdapter.php:30-34` does the **opposite** (publish re-enqueues) — the two async drivers are faked with opposite fidelity.

**D7 — `later()/laterOn()` ignore the delay; `push*` return `null`** where real backends return a job id.

**D8 — `FakeNotifyJob::delete()` never sets `Job::$deleted`** (`:51-54` vs `Job.php:110-113`) → `isDeleted()`/`isDeletedOrReleased()` false after delete.

**D9 — `uuid()` invents `'seed'`** where base returns `null` (`:31-34` vs `Job.php:86-89`).

**D10 — seeded envelope omits every worker-read key** (`{uuid,data:{commandName,command}}` vs `vendor/…/Queue.php:177-180` `job/maxTries/backoff/timeout/…`) → `$envelope->maxTries()`, `->backoff()` all null. `QueuedNotifyJob::$tries=3` is asserted on the PHP property only, never on the wire.

**D11 — `$container` never set** → inherited `fail()` would fatal at `Job.php:221`.

**D12 — `getQueue()` is a constant**, not the queue popped from.

**D13 — `FakeQueueManager::connection($name)` returns the same queue for every name** (`:25-28`). Both the driver (`:93,:131,:166,:174`) and `QueuedNotifyJob::failed()` (`QueuedNotifyJob.php:131`) thread `$connection` so the DL job lands on the same backend — with this double, `null`, a typo or the wrong name behave identically.

**D14 — `RecordingQueue::consume()` is `return 0;`** (handler never invoked) and `deadLetterName()` is a **hardcoded literal** `'tframe.notify.dl'` (`:37-40`) — a production rename can't fail any of its 20+ tests.

**D15 — `FakeAmqpAdapter` has no failure lever at all**, so the documented "broker unreachable at enqueue ⇒ throw out of `NotifyService::enqueue()`" trade-off (`LaravelQueueNotificationQueue.php:42-50`) and the ack-throws path (`:126`) have zero coverage.

**D16 — `FakeAmqpAdapter` has no interleaved event log** (unlike `FakeNotifyQueue::$events`), so "repost *before* ack" is unproven for the AMQP driver — `AmqpQueueTest.php:78-83` asserts counts only; the Laravel driver *does* pin it (`:124-127`).

**D17 — `ack()` accepts any tag, never errors.**

**D18 — two doubles disagree on the default reply:** `FakeScopeDialer.php:83` `['_'=>'Bool']` vs `FakeUserScope.php:81` `['_'=>'updates']`.

**D19 — `FakeDispatcher::send()` omits the production side effect and returns a different quantity.** `Teleframe.php:360-381` writes to the PSR-16 echo registry and returns `($randomId!==''?1:0)+($msgId!==''?1:0)` ∈ {0,1,2}. `FakeDispatcher.php:93-98` writes nothing to `$this->sends` and returns `count($this->sent)` — a monotonic ordinal. Loop prevention is untestable through this surface.

**D20 — `run()` (`:60-66`) pins `dedupTtl=60`, NullLogger, no deadLetter** vs the singleton wiring `TeleframeServiceProvider.php:148-161` which injects the host logger.

**D21 — `run()` builds a new dispatcher each call**; production binds a **singleton** (`TeleframeServiceProvider.php:148`) whose forward window "spans the whole process" (`UpdateDispatcher.php:39-42`).

**D22 — the event path is unreachable through `FakeDispatcher`:** `frameFrom()` (`:78-85`) hard-codes `Update::fromBus` → `source` always `'bus'` (`Update.php:82-85`). Dead: `ReplayDedup.php:51-53`, `forwardKey()`'s model branch `UpdateDispatcher.php:485-497`, `eventRowKey()/childKey()` `:539-573` — the whole2026-09-25/26 mass-drop regression.

**D23 — `$result['dispatched']` counts frames whose handler never ran.** Recorder appended after eliminator+dedup (`:111`) but records *before* the forward-dedup short-circuit (`UpdateDispatcher.php:135-142`).

**D24 — `frameFrom()` silently coerces** a missing `account_id` to `0` and a non-array `update` via `(array)`.

**D25 — `run()` resets `seenReplays` but only ever appends `dispatched`/`sent`.**

**D26 — `ArrayCache::set()` discards `$ttl`** (`:24-29`) while the shipped default `InMemoryCache::set()` honours it (`:50-56`) — the replay window and the 3600s echo registry (`EchoEliminator.php:63,104`) never expire in every handler test except `ReplayDedupTest`/`InMemoryCacheTtlTest`.

**D27 — `TtlArrayCache` hard-codes `null → 60`** (`ReplayDedupTest.php:176`) where `InMemoryCache` means "no expiry", and its `DateInterval` conversion drops months/years.

**D28 — `FakeHandshakeServer` validates only constructor + nonces** (`FakeHandshakeServer.php:133-139`): `pq/p/q/dc/public_key_fingerprint` unchecked, no `server_DH_params_fail`/`dh_gen_fail` → `AuthKeyFactory.php:209-211`, `:264-266`, `:163-164`, `:242-243` never executed. **Mitigation:** the repo's production `ServerDhHandshake.php:176,202,209` *does* check these and `ServerDhHandshakeTest` drives the real client through it — a weakness of this double, not an uncovered area.

**D29 — `server_time => time()`** (`:156`) ⇒ `serverTimeDelta` always ≈0 (`AuthKeyFactory.php:285`); `AuthKeyFactoryOfflineTest.php:228-231` never asserts it.

**D30 — the handshake tests bypass the real key bundle and the real framing:** `bundledPublicKeys()` overridden (`:317-331`), `PlainConnection::request()` overridden wholesale (`:333-346`).

## (c) TAUTOLOGIES / BUG-PINNING

Tautologies: **T1** `RecordingQueue.php:27-30` `return 0;` · **T2** `AuthKeyFactoryOfflineTest.php:160` and `:220` literal `assertTrue(true)` · **T3** `FakeScopeDialer.php:83`/`FakeUserScope.php:81` `?? ['ok'=>true,…]` — a forgotten fixture is indistinguishable from delivery · **T4/T5** every mutator in `ArrayCache` and `TtlArrayCache` `return true` unconditionally · **T6** the "empty queue returns 0" tests assert the absence of a hand-placed fixture · **T7** `FakeRunningModeTest.php:120-136` asserts the fake's own array appended.

Bug-pinning: **B1** `PendingNotifyNotifyServiceTest.php:232-236` "The rendered HTML reached the terminal" asserts `$bot->documents[0]` — populated by the double reading the file itself; same at `:254-255`, `ExceptionReporterWiringTest.php:77,114`, `BackupNoShowAlertTest.php:200-201` · **B2** `RateLimitedSendTest.php:118` "the retry really re-dialed the Bot API" measures an overridden `call()` · **B3** `ReplayDedupTest.php:25-48` `$ran===1` holds even with `ReplayDedup` deleted (the forward guard `UpdateDispatcher.php:136-142` suppresses the second frame) — only `seenReplays===1` makes it non-tautological; `FakeDispatcherAppTest.php:132-163` makes the same `dispatched` count sole proof, and per D23 that count is recorded *before* the forward guard · **B4** `FakeRunningModeTest.php:94` `['high']` passes if `'low'` is suppressed for any reason · **B5** `AuthKeyFactoryOfflineTest.php:229` "both sides derived the same key" — both sides call the same `AuthKeyFactory::newNonceHash1/KNOWN_DH_PRIME_HEX/tmpAesKey/decodeHashPrefixed`, so a wrong constant is invisible on both sides.

## (d) SYSTEMIC READ

Not sloppiness — **doubles deliberately narrowed to make a scenario reachable, with the narrowing never written down as a limit on the test's claim**. `FakeBotClient` performs the upload production never performs (D1), turning "a report was delivered" into a fact the fake grants for free, now asserted in four files. The async doubles each drop one half of the retry contract in opposite directions (`FakeNotifyQueue::push*` never re-enqueues, `FakeAmqpAdapter::publish` does), and neither has a failure lever, so the documented broker-down-at-enqueue trade-off has zero coverage. `FakeQueueManager::connection()` collapsing every name removes the only observable distinguishing "parked on the right backend" from "parked somewhere" — precisely what `QueuedNotifyJob::$connection` exists for. The handler side repeats the shape: `ArrayCache` discarding the TTL makes the replay-dedup and echo registries eternal in nearly every handler test, and `FakeDispatcher`'s hard-coded `fromBus` makes the *shipped default* intake (the event path carrying the mass-drop scars) unreachable through the surface the docs tell hosts to use. The tell is in the docblocks: they describe the real class faithfully while the code beside them substitutes `['ok'=>true]`, `return 0`, `count($this->sent)` and a source constant. The cheap systemic fix is a one-line `assertSame` against the production constant in each fake (as `QueueRetryContractTest.php:181-187` already does for the dead-letter key) plus an explicit "NOT COVERED HERE" line wherever a fake drops production behaviour.

*(No repository files were modified; all commands were read-only with `timeout -k 5`. LSP noise on `DispatcherTest.php`/`QueueRetryContractTest.php` is pre-existing and unrelated.)*
