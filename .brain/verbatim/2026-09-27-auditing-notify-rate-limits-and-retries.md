You are a READ-ONLY audit sub-agent (LEVEL 2) in the PHP package /home/me/Documents/projects/teleframe. Your name/number/level is: LEVEL 2. You owe exactly ONE narrow slice and must NOT widen it, must NOT re-plan, must NOT touch other surfaces. You MAY spawn your own LEVEL 3 sub-agents if a slice splits further, but do not for this one.

ABSOLUTE CONSTRAINTS (you will be violated as a failure if you break them):
- Do NOT write, edit, create, or delete ANY file. Do NOT run `git add/commit/push/checkout/stash/reset`. Read-only commands only. Other agents are editing this same tree RIGHT NOW.
- Do NOT touch AGENTS.md. Do NOT modify .env. Never print a real session string or credential value; never read a .env value into your output.
- Do NOT run the full test suite and do NOT run `composer verify`. Do NOT start S3, docker, Redis, RabbitMQ, a Temporal server, or ANY background process. You do NOT need to run any test — reading is enough. If you truly must run one test file: `timeout -k 5 200 vendor/bin/phpunit <single-file>`. Prefer not to.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Keep commands CHEAP. Exit 124 is a named failure you must report, never silently retried.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). NEVER propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Never ask a question whose answer is discoverable in this repo — read it and decide. Report findings, do not ask for approval.
- Prefer the repo knowledge graph: `graphify query "<question>"` from the repo root returns a scoped subgraph far smaller than raw grepping. `graphify-out/GRAPH_REPORT.md` only for broad architecture context.

YOUR SLICE — THE NOTIFYING SURFACE ONLY. Files under `src/Teleframe/Notify/`: NotificationSender.php, NotifyService.php, RateLimitPolicy.php, RateLimitOutcome.php, SendReceipt.php, UserScopeTransport.php, BotApiTransport.php, LazyUserScope.php, NotificationTransportContract.php, NotificationJob.php, PendingNotify.php, DialogPeerResolver.php, Topic.php, and the queue adapters (SyncNotificationQueue.php, AmqpNotificationQueue.php) plus Psr3NotifyBridge.php, NotifyCommand.php. Tests under `tests/Notify/`.

Two commits are the focus:
- `237198e9` "feat(notify): the MTProto user-scope sender, and a rate limit that is enforced" — added UserScopeTransport.php, RateLimitPolicy.php, RateLimitOutcome.php, SendReceipt.php, NotificationTransportContract.php, and tests RateLimitPolicyTest.php, RateLimitedSendTest.php, UserScopeSenderTest.php, FakeUserScope.php.
- `d88e970c` "fix(notify): forum-topic notifications were landing in General, silently" — changed UserScopeTransport.php, tests/Notify/UserScopeSenderTest.php, and added tests/Notify/UserScopeTopicWireTest.php (406 lines).

ANSWER THESE, with exact `file:line` evidence for every claim:

1. RATE LIMITING — is it REAL, or does it merely COUNT? Read `RateLimitPolicy.php` in full. Does it actually SLEEP / back off / defer (usleep, a scheduled retry, a not-before timestamp), or does it only increment a counter and drop? Where is the sleep/backoff actually performed — inside RateLimitPolicy, in NotificationSender, in a queue worker, or nowhere? If it "enforces" by merely recording an outcome, say so plainly and give the file:line proving no delay happens.

2. RETRY BEHAVIOUR on a Telegram RPC error — when `UserScopeTransport` (or BotApiTransport) gets an RPC error / FLOOD_WAIT / auth error, what happens? Is there a retry, and is it bounded? Is there any backoff? Does the error propagate to the caller, get swallowed, get logged, or get retried forever? Name the file:line where the RPC error is caught and what it does.

3. DEDUP / INFINITE LOOP — is there ANY dedup / idempotency so that one failing notification cannot produce an infinite retry loop? Look at `NotificationJob.php`, `PendingNotify.php`, the queue adapters, and any retry/backoff counter. Does a job carry an attempt count that is ever checked? If a job is re-queued unconditionally on failure, that is an infinite loop — prove it with file:line.

4. MTPROTO USER-SCOPE TRANSPORT (`237198e9`) and the FORUM-TOPIC fix (`d88e970c`) — read `UserScopeTransport.php` in full. Is the topic id actually put on the wire in the right field (e.g. `top_msg_id` / `reply_to_top_id`)? Is `d88e970c` covered by `tests/Notify/UserScopeTopicWireTest.php`, and is that test REAL (asserts on the exact wire bytes/field) or LOADLESS (a fake double that cannot fail)?

5. USER-VISIBLE FAILURE (required for every finding): for each failure mode, state precisely what a FIRST-TIME USER of the host Laravel app OBSERVES — silence (nothing at all), an exception, or a log line. Trace the real code path. AGENTS.md says the provider resolves to `NullLogger` by default and the engine is byte-for-byte silent by default — if a failure path only calls `$logger->error(...)` with no other surfacing, say explicitly that the failure is SILENT and name the file:line proving it.

ALREADY-FIXED, DO NOT RE-REPORT (a separate audit covered these; fixes are already in the tree): the notify AMQP path having no reconnect; the notify AMQP path having no credential guard / shipping guest-guest defaults; the notify `auto` driver preferring Laravel's queue over a configured broker. SKIP all three entirely.

RETURN a compact structured report with these four headings, and nothing else (no praise, no tree summary, no preamble):
- `WORKS`: genuinely functional, each with file:line.
- `DANGEROUS`: ways a first deployment silently drops a notification or silently spins. RANKED by blast radius. Each entry: file:line, the user-visible symptom (silent / exception / log line), and the MINIMAL concrete fix.
- `MISSING`: what a real first release needs that does not exist.
- `TESTS`: which findings have ZERO coverage, and which have LOADLESS coverage (passes without the real dependency — e.g. a fake transport, a skipped branch, an in-memory double). Give the test file path and test method name where you can.
Be terse and specific. Every claim needs a file:line.

I'll start by reading the notify surface.

Let me read the core files in parallel.

RateLimitPolicy genuinely sleeps. Now the transports and the job/queue layer.

Now the queue/dedup layer and how jobs get re-queued.

Now the tests. Let me check sizes and read the topic-wire test.

The topic-wire test is genuinely real. Now let me check an asymmetry I noticed: `sendMessage` guards `reply_to` (line 244) but `sendDocument` sets it unconditionally (line 287). Checking the encoder's presence test.

Encoder explicitly excludes `null` (line 25) — the asymmetry is harmless. Now the service/bridge/command surface.

Line 249 uses `$def->threadId()` and line 222 `$def->chat()` — ignoring `$job->target`. Let me verify how the target override reaches the async path.

Let me check the provider wiring — what the sync handler is, and whether the bridge is auto-bound.

Confirmed: `NotificationJob::$target` has no reader. Let me verify test coverage for this and the rate-limit tests.

## WORKS

- **Rate limiting is REAL, not a counter.** `RateLimitPolicy.php:210` `($this->sleep)($demanded)` — the demanded seconds are actually slept, through an injectable seam whose default is real `sleep()` (`RateLimitPolicy.php:127-133`). Retries are bounded by `max(1, $this->maxAttempts)` at `RateLimitPolicy.php:153` (default 3, `RateLimitPolicy.php:120`). Exhaustion throws (`RateLimitPolicy.php:230`). An over-cap wait is *not* slept but deferred loudly (`RateLimitPolicy.php:190-207`).
- **All four rate-limit shapes are honoured**, not just MTProto: typed `FloodWaitException` (`:252`), `SLOWMODE_WAIT_x`/`FLOOD_WAIT_x` (`:256-258`), Bot-API 429 by code (`:260-262`) and by `"[429]"`/`too many requests` text (`:264-265`).
- **An unreadable wait still enforces** — bounded fallback at `RateLimitPolicy.php:182-188`, with `knownWait=false` recorded (`:187`), so "could not parse" never degrades to "no limit".
- **Non-rate-limit failures propagate untouched** — `RateLimitPolicy.php:175-179` rethrows without classification swallowing.
- **Zero-regex digit-strict parse** — `RateLimitPolicy.php:294-316` uses `str_starts_with` + `strspn` + a single `sscanf` conversion; `..._-5` and a trailing suffix are both rejected.
- **Every layer rethrows; nothing swallows.** `UserScopeTransport.php:388-395`, `NotificationSender.php:216-229`, `NotifyService.php:251-262`, `NotificationJob.php:123-132`.
- **`d88e970c` puts the topic on the wire in the correct, declared field.** `UserScopeTransport.php:329-336` returns `['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread]`, placed at `UserScopeTransport.php:245` as `reply_to`. `top_msg_id` is deliberately and correctly left unset (`:323-325`) — the contract is "post in the topic", not "reply inside it".
- **`UserScopeTopicWireTest` is a REAL test, not a fake.** It drives the live `TLRegistry`/`TLEncoder`/`TLDecoder` and asserts on encoded bytes (`UserScopeTopicWireTest.php:106-120`, `:116`), and carries two permanent **falsification** tests that build the old broken shape and show the assertions go red (`:212-248`, `:268-300`). The `reply_to => null` asymmetry between `sendMessage` (`:244`, guarded) and `sendDocument` (`:287`, unguarded) is harmless — `TLEncoder.php:25` explicitly excludes `null` from flag seeding.
- **No infinite retry loop.** `AmqpNotificationQueue.php:166` and `LaravelQueueNotificationQueue.php:138` both cap at `RETRY_CAP = 3` and park on `tframe.notify.dl`; the envelope is ack'd/deleted in `finally` *after* the repost (`:139-141`, `:111-113`), so a crash loses nothing and the broker never redelivers forever.
- **Undeliverable sends refuse at the boundary** — `NotifyService.php:313-321` throws for an unknown topic or empty chat *before* queueing, driver-independently.
- **A missing uploader refuses rather than losing the report** — `UserScopeTransport.php:269-273`.

## DANGEROUS (ranked by blast radius)

1. **`NotificationJob::$target` is write-only — every per-send `->to(chat, threadId)` override is SILENTLY ignored.** `NotifyService::handle()` reads only the topic registry row: `$chat = $def->chat()` (`NotifyService.php:222`) and `'thread_id' => $def->threadId()` (`NotifyService.php:249`). It never reads `$job->target`. Producers write it (`PendingNotify.php:126-129`, `NotifyService.php:332-335`), `NotificationJob::toArray()` serializes it (`:62`), and both drivers faithfully round-trip it on retry (`AmqpNotificationQueue.php:184`, `LaravelQueueNotificationQueue.php:188`) — but no consumer anywhere reads it. `grep -rn "target\['thread_id'\]" src/` returns only the *parameter* in `NotificationSender.php:193`, fed from the registry, not from the job. **Symptom: SILENT** — no exception, no log; the notification lands in the topic row's chat/topic while the caller was told it was addressed elsewhere. This is the *same defect class* as the one `d88e970c` just fixed (a routing field that looks right in the array and never reaches the wire), one layer up. **Fix:** at `NotifyService.php:222` and `:249`, use `$job->target['chat'] ?? $def->chat()` and `$job->target['thread_id'] ?? $def->threadId()`.

2. **`random_id` is regenerated on every retry, so the one field that makes a retry idempotent is thrown away.** `UserScopeTransport.php:239` and `:290` call `random_int(1, PHP_INT_MAX)` *inside* `sendMessage()`/`sendDocument()`, which the policy rebuilds per attempt (`RateLimitPolicy.php:157` → `NotificationSender.php:124`). `random_id` is MTProto's dedup key. **Symptom:** a retry after an ambiguous failure (message actually delivered, response lost) posts a **duplicate** to the chat — loud, but wrong. **Fix:** derive it deterministically from the job id, or memoize the wire array per `NotificationSender::sendWithReceipt()` call.

3. **The "defer to the queue/operator" for an over-cap rate limit is a message, not a mechanism — the wait is never honored.** `RateLimitPolicy.php:199-206` throws `NotifyException` telling the caller to defer, but nothing records a not-before time: the job carries no such field (`NotificationJob.php:55-66`), and the driver just retries it twice more into the DL queue. **Symptom: SILENT loss** — the demanded seconds are only visible if logging is on (`RateLimitPolicy.php:192` is `$this->logger?->warning`). **Fix:** put a `not_before` on the wire and have the driver release the job then instead of burning attempts.

4. **With the default `NullLogger`, a queue-consumed failure is invisible to the operator.** `NotificationJob.php:124` literally does `($logger ?? new NullLogger)->error(...)` — when no logger is passed the log is discarded. Upstream, `UserScopeTransport.php:389`, `NotificationSender.php:217` and `NotifyService.php:252` are all `$this->logger?->error(...)` with no other surfacing. AGENTS.md states the provider resolves to `NullLogger` by default. On the consume path the exception is caught by the driver, the job is dead-lettered and the envelope deleted (`AmqpNotificationQueue.php:130-141`, `LaravelQueueNotificationQueue.php:106-113`) — so unless the host's worker logs, **the failure is SILENT**; a DL job is inert by construction (`QueuedNotifyJob.php:67-69`) and nothing ever reports DL depth. **Fix:** log the DL parking itself at `error` in `redeliverOrDeadLetter()`/`republishOrDeadLetter()`.

5. **`Psr3NotifyBridge` can make every log call in the host app throw** (opt-in — the provider does not auto-bind it). `Psr3NotifyBridge.php:129-134` calls straight into `NotifyService::log()` → `enqueue()` → the sync driver's *inline* handler (`SyncNotificationQueue.php:27-29`). **Symptom: exception out of the host's own `$logger->error()` call**, so any Telegram failure turns every subsequent log call into a failure. **Fix:** catch inside the bridge and fall through to the wrapped inner logger.

## MISSING

- **No scheduled deferral for an over-cap rate limit** — the required seconds are computed and then discarded (`RateLimitPolicy.php:190-207`); no `not_before` field exists on the job.
- **No idempotency/dedup at all.** `jobId` is `tf-`+`random_bytes(8)` minted fresh at every enqueue (`NotifyService.php:326`, `PendingNotify.php:120`) and is never checked for uniqueness before sending. Nothing prevents the same logical alert from being sent N times.
- **`QueuedNotifyJob` declares no `$tries`/`$timeout`/`$backoff`** (`QueuedNotifyJob.php:45-58`). On the host's `queue:work` path Laravel owns retry and failures land in `failed_jobs` — **not** in the `tframe.notify.dl` key the contract advertises (`NotificationQueueContract.php:45`). The documented dead-letter escape does not exist on the primary Laravel path.
- **No DL observability** — nothing counts, logs, or surfaces parked jobs; a DL queue that is silently filling looks identical to a healthy one.

## TESTS

- **ZERO coverage — the `target`-ignored defect (#1).** `tests/Notify/PendingNotifyNotifyServiceTest.php:55`, `:93`, `:111`, `:157` all assert the *producer's* array (`toWireArray()['target']`, `$queue->jobs[0]->target`). No test ever drives a job whose `target` differs from the topic row's and asserts where the send landed. These are **loadless** with respect to the consumer — exactly the failure mode `UserScopeTopicWireTest.php:29-34` warns about, one layer up.
- **ZERO coverage — `random_id` across retries (#2).** `tests/Notify/UserScopeSenderTest.php:96` asserts only `assertGreaterThan(0, $params['random_id'])`; nothing asserts stability between two attempts of one send.
- **ZERO coverage — the over-cap "defer" having no mechanism (#3).** `RateLimitPolicyTest.php:104` (`test_a_wait_over_the_cap_is_deferred_loudly_and_never_slept`) proves the throw; nothing proves anything ever honors the wait later.
- **LOADLESS but honestly labelled — all rate-limit tests.** They inject a fake sleeper and `FakeUserScope`, whose `call()` returns a canned `['ok'=>true]` (`FakeUserScope.php:73-82`). The *policy* assertions are genuine (exact seconds, every branch, `RateLimitPolicyTest.php:43-206`); Telegram's real error text is not proven — stated plainly at `RateLimitPolicy.php:71-83`.
- **GENUINELY REAL — `tests/Notify/UserScopeTopicWireTest.php`.** Byte-level through the live encoder/decoder, reads the flag word off the wire (`:106`), asserts the constructor id is physically in the buffer (`:116-120`), and keeps two permanent falsification tests (`:212`, `:268`). The strongest test in this surface; it is the direct fix for `d88e970c`.
