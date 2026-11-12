READ-ONLY AUDIT of the NOTIFYING surface in the PHP package at /home/me/Documents/projects/teleframe (Laravel + raw MTProto engine). You are a LEVEL 2 specialist: you own ONE narrow surface (NOTIFY) and must NOT widen into backup, session, or anything else. You MAY spawn your own subagents if you find independent sub-slots (nesting depth <= 5 allowed), but there is no need to — this surface is small.

ABSOLUTE CONSTRAINTS (inherited, non-negotiable):
- READ-ONLY. Do NOT write, create, edit, or delete ANY file. Do not run `git commit`/`git add`/`git push`. Do not touch AGENTS.md. Your deliverable is a text report, nothing on disk.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (phpstan bans preg_* there). Never propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex.
- Session strings and API credentials are SECRETS. Never print a real session value, never read .env values, never propose committing any. Tests must never require real credentials.
- Do NOT run the full test suite or `composer verify`. Never start S3/docker/any background process. If you need a focused test: `timeout -k 5 200 vendor/bin/phpunit <single-file>` only.
- Every shell command you run MUST be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a named failure you report, never a silent retry.

SCOPE — investigate `src/Teleframe/Notify/` (35 files: NotificationSender, RateLimitPolicy, RateLimitOutcome, NotificationJob, NotificationQueueContract, SyncNotificationQueue, AmqpNotificationQueue, UserScopeTransport, BotApiTransport, LazyUserScope, MtProtoDocumentUploader, NoShowWatchdog, WatchState, WatchAlert, DialogPeerResolver, Topic, PremiumProbe, PremiumStatus, CapabilityCheck, CapabilityTable, MessageSegmenter, NotifyService, NotifyCommand, NotifyContext, PendingNotify, SendReceipt, NotificationLogger, Level, Psr3NotifyBridge, NotifyException, HtmlAttachment, AttachmentFile, FacadeSupport) plus `src/Laravel/Notify/` and `src/Laravel/NotifyServiceProvider.php`, and the MTProto user-scope transport introduced by commit 237198e9 and the forum-topic fix in commit d88e970c (inspect them with `git show`/`git log` if useful, read-only).

ANSWER THESE FOUR QUESTIONS with exact file paths and LINE NUMBERS as evidence:

1. RATE LIMITING — is it REAL or just a counter? Look at RateLimitPolicy, and find who CONSUMES it. Does anything actually sleep/back off on a FLOOD_WAIT, or does it merely count and report? Trace: what happens on a Telegram `FLOOD_WAIT_X` RPC error — is the retry actually delayed by X seconds, or is the number just recorded? Note whether the sleeping is real (usleep/time_nanosleep/sleep) and whether it happens in a worker or blocks a web request.

2. RETRY BEHAVIOUR on a Telegram RPC error — what is retried, how many times, with what backoff? Read NotificationSender + NotificationJob + the queue implementations. Distinguish retryable from fatal errors. Does a non-retryable error (e.g. CHAT_WRITE_FORBIDDEN, USER_IS_BLOCKED, PEER_ID_INVALID) loop forever, retry a bounded number of times, or fail immediately?

3. DEDUP / infinite-loop protection — is there ANY dedup, idempotency key, attempt counter, or dead-letter so that ONE failing notification cannot produce an infinite retry loop? Look for attempt counters, max_tries, dedup keys, backoff caps, and the queue's redelivery behaviour. If a job that always throws is requeued forever, say so plainly with the file:line that proves it.

4. WHAT A FIRST-TIME USER OF THE HOST APP ACTUALLY OBSERVES WHEN IT FAILS — silent (nothing), exception bubbling, or a log line? For each failure mode (rate limited, RPC error, exhausted retries, no capability) state exactly what the host app developer sees. Note specifically: is the logger NullLogger-by-default (i.e. total silence) and does the console command (NotifyCommand) surface failures on stdout/stderr, or can a failure be completely invisible?

Also check: is the forum-topic fix (d88e970c) actually covered by a test, and is the user-scope transport (237198e9) exercised by a test?

Useful context: tests live in `tests/` mirroring src by coverage area (flat under tests/, not a literal tree) — search for backup/notify-related test files. `docs/verbatim.md` + `docs/verbatim/*.md` are the user's raw words (byte-for-byte, never edit, may contain the intent behind a feature).

RETURN a compact, terse, structured report — NO praise, no filler, no summary of what you read. Use exactly these three sections:

WORKS: genuinely functional, with file:line evidence (one line each).
DANGEROUS: each way a first deployment SILENTLY DROPS A NOTIFICATION or spins in an infinite retry. Each entry: file:line, the symptom in one sentence, a MINIMAL concrete fix. Order by blast radius (worst first).
MISSING: what a real first release needs that does not exist.

Be specific and terse. If something is genuinely fine, one line is enough. If something is dangerous, be precise about the failure.

I'll start by mapping the surface, then read the key files.

# NOTIFY surface — L2 audit

## WORKS

- **Rate limiting is REAL, not a counter.** `RateLimitPolicy.php:127-133` default sleeper is real `sleep($seconds)`; invoked at `RateLimitPolicy.php:210`. The demanded seconds are parsed from all four shapes (typed `FloodWaitException` :252, wire prefix `FLOOD_PREMIUM_WAIT_/FLOOD_WAIT_/SLOWMODE_WAIT_` :100/:294-316, Bot API 429 code :260, `retry after N` :324-336). Verified by execution, not reading.
- **Cap is honoured, not slept past.** `RateLimitPolicy.php:190-207` — a wait over the cap throws `NotifyException` naming the demanded seconds and sleeps nothing.
- **Unreadable wait still enforces.** `RateLimitPolicy.php:182-188` sleeps the bounded `unknownWaitSeconds` fallback and records `known_wait=false` instead of passing through.
- **Non-rate-limit RPC errors fail fast, no loop.** `RateLimitPolicy.php:175-179` — `CHAT_WRITE_FORBIDDEN`/`USER_IS_BLOCKED`/`PEER_ID_INVALID` propagate on attempt 1, untouched.
- **Every failure is logged at error and rethrown, never swallowed.** `NotificationSender.php:216-229`, `NotifyService.php:251-263`, `UserScopeTransport.php:388-395`, `DialogPeerResolver.php:159-165`, `LazyUserScope.php:129-171`, `NoShowWatchdog.php:261-270`.
- **Unconfigured transport refuses loudly, never no-ops.** `NotificationSender.php:118-122`, `UserScopeTransport.php:160-186` (no scope), `:351-356` (no peer resolver), `:269-273` (no uploader — refuses rather than degrading an attachment to a caption).
- **Rate budgets are enforced, not decorative.** `NotifyService.php:387-447` reads `send_rate`/`per_chat_rate`/`topic_budget`/`throttle_per_hour`; over-budget throws `NotifyException` at enqueue (`applyRateVerdict` :446), advisory-only when `budgets.enforce=false` (:437-443).
- **Undeliverable jobs are refused at the caller's thread, driver-independently.** `NotifyService.php:317-321` (no chat on the topic row) — documented as the fix for the async silent-drop.
- **Budget counters are cross-process** when a PSR-16 store is bound (`NotifyService.php:479-481`, `NotifyServiceProvider.php:336-349`), and history-capped at 240 so a runaway loop cannot grow the store (`NotifyService.php:475-477`).
- **`ExceptionReporter` never replaces the host exception.** `ExceptionReporter.php:99-113` catches `Throwable`, including from `describe()`, and returns false.
- **Nothing unredacted leaves.** `ExceptionReporter.php:76-85` hands the sink class/redacted-message/code/file:line only — no `Throwable`, no trace.
- **Sync driver is loud, not silent.** `SyncNotificationQueue.php:25-32` runs `handle()` inline; the fallback path is wired with a real handler (`NotifyServiceProvider.php:657-664`) and warns once (`NotifyServiceProvider.php:855-861`).
- **Malformed envelopes are deleted and rethrown loudly, never dropped.** `LaravelQueueNotificationQueue.php:156-173` (with an `unserialize` class allow-list at :162), `AmqpNotificationQueue.php:203-211`.
- **Dead-letter envelopes are inert by construction.** `QueuedNotifyJob.php:67-69` — a DL job returns without sending, so an operator cannot re-send by accident.
- **Forum-topic fix (d88e970c) IS covered.** `tests/Notify/UserScopeTopicWireTest.php` — 7 tests, including "the old undeclared shape encodes silently" (:212) and "dropping the reply target fails the topic assertions" (:268). Green: `OK (26 tests, 94 assertions)` with `UserScopeSenderTest`.
- **User-scope transport (237198e9) IS exercised.** `tests/Notify/UserScopeSenderTest.php` — 15 tests, both transports, rate limit hand-off included (`RateLimitedSendTest.php:64,205`). Green: `OK (19 tests, 90 assertions)` with `RateLimitPolicyTest`.

---

## DANGEROUS
*Ordered by blast radius.*

**1. A rate-limited notification is dead-lettered, not deferred — the "defer to the queue" branch has no queue delay.**
`RateLimitPolicy.php:199-206` throws `NotifyException` telling the operator to "defer to the queue", but the queue republishes with **zero delay**: `LaravelQueueNotificationQueue.php:144` (`pushOn`, no `delay()`), `AmqpNotificationQueue.php:171` (`publish`, no expiration). A `FLOOD_WAIT_900` therefore retries instantly, hits the same limit instantly, 3 times in under a second, and parks on `tframe.notify.dl` — the notification is destroyed, exactly the alert the module exists to deliver. The demanded seconds are in the exception text and nowhere on the wire.
*Minimal fix:* have the drivers read the demanded seconds out of `RateLimitPolicy::demandedWait()` on the thrown `NotifyException` (or carry `rate_limit` on the job) and re-publish with that delay — `QueuedNotifyJob::delay($s)->onQueue(...)` and an AMQP `expiration` header — before the cap is reached.

**2. `QueuedNotifyJob` declares no retry contract, so the host's `queue:work` flags alone decide — and can retry forever.**
`QueuedNotifyJob.php:45-72` has no `$tries`, no `$backoff`, no `retryUntil()`, no `failed()`, and `handle()` at :71 rebuilds a `NotificationJob` whose `attempts` is always the payload's `0`. `grep '\$tries\|\$backoff\|retryUntil\|function failed(' src/{Teleframe,Laravel}/Notify` → **none found**. So the driver-owned cap (`LaravelQueueNotificationQueue.php:138`, `AmqpNotificationQueue.php:166`) applies **only** when `teleframe:notify work` drives `consume()`; on the host's own `queue:work` a `--tries=0` supervisor line (a very common production config) re-runs a permanently-failing job indefinitely, and the package's cap cannot see it.
*Minimal fix:* add `public int $tries = 4;` (and `public function backoff(): array`) to `QueuedNotifyJob`, and in `handle()` seed the payload's `attempts` from `$this->attempts()` so both owners share one counter.

**3. No dedup key exists — `job_id` is generated and never read by anything.**
`NotifyService.php:326` and `PendingNotify.php:120` mint `tf-`+`random_bytes(8)`; `grep -rn job_id src/ | grep -v NotificationJob.php` returns only the two mint sites and a docblock. A double enqueue, a republish race, or a redelivery after a partially-successful send produces duplicate messages with no way to recognise them.
*Minimal fix:* keep `job_id` in a PSR-16 `SET NX` marker for the attempt window and skip a send whose id is already marked; or at minimum dedupe at the transport on `(chat, thread, brief, created_at)`.

**4. The 120 s / 3-attempt rate-limit cap is hardcoded in a constructor and unreachable from config.**
`NotificationSender.php:83-84` (`$maxWaitSeconds = 120`, `$maxAttempts = 3`); `NotifyServiceProvider.php:298` autowires `NotificationSender::class` with no arguments, and `config/notify.php` has no `max_wait_seconds`/`max_attempts` key. An operator facing `FLOOD_WAIT_600` cannot raise the cap without a container rebind.
*Minimal fix:* read `teleframe.notify.rate_limit.max_wait_seconds` / `.max_attempts` in the provider's `NotificationSender` construction and pass them through.

**5. With the default `auto`→`sync` fallback, a web request can block up to ~240 s inside one `log()` call.**
`NotifyServiceProvider.php:839-867` selects the inline `SyncNotificationQueue` whenever the host's `queue.default` is `sync` (which is Laravel's installer default in several versions, and is exactly what `laravelDriver` refuses at :684-689). `RateLimitPolicy.php:210` then `sleep()`s on the request thread — up to two 120 s waits. PHP's `max_execution_time` (30 s) kills the request mid-sleep, so the notification is neither sent nor queued and the host sees a 500.
*Minimal fix:* when the resolved driver `isAsync() === false`, pass `maxWaitSeconds: 0` to `RateLimitPolicy` so every rate limit defers immediately instead of sleeping in-line.

**6. `per_chat_rate = 1 msg/s` is enforced by default, so the second notification in one second throws into host code.**
`NotifyService.php:396-402` + `applyRateVerdict` :446 throw `NotifyException` at **enqueue** time; the shipped row is 1 msg/s (`config/notify.php:126-129` documents the hazard but leaves `budgets.enforce` `true` at :132). Via the facade or a watchdog loop this surfaces as a thrown exception from a logging call, not a dropped message.
*Minimal fix:* default `budgets.enforce` to `false` (advisory) and let the operator opt into refusal, or set the shipped `per_chat_rate` row to a value a real host can meet.

**7. A bare install with no PSR-3 binding is completely silent.**
`NotifyServiceProvider.php:303` passes `logger: null` when `LoggerInterface` is unbound, and `NotificationJob.php:124` explicitly defaults to `new NullLogger`. Every "logged at error, ALWAYS rethrown" guarantee in this module is `NullLogger` on that path — the throw is the only signal. (In a stock Laravel app `LoggerInterface` is aliased to `log`, so this bites plain-PHP and non-Laravel hosts only — but that is exactly the "plain-PHP constructible" audience the docblocks target.)
*Minimal fix:* when no logger is bound, fall back to `error_log()` via a tiny PSR-3 adapter rather than `NullLogger`, on the failure paths only.

**8. One poison job aborts the whole drain for that invocation.**
`LaravelQueueNotificationQueue.php:106-113` rethrows out of the `while` loop, so `consume($handler, $max)` returns nothing and `NotifyCommand::work()` (:137-142) reports a failure for the run even though the remaining `$max-1` jobs were healthy. The republish is appended at the queue tail, so the poison job rotates out over successive runs — but one bad job starves a `--max=N` drain each time it surfaces.
*Minimal fix:* catch per-envelope in `consume()`, record the failure, `continue` the loop, and return `{handled, failed}` so the command can report both.

**9. `NotificationJob::execute()` is dead code carrying a failure contract nothing honours.**
`NotificationJob.php:119-133` documents "logs at error and ALWAYS rethrown" (spec §7), but `grep -rn '\->execute(' src/` returns **nothing** — the real log points are `NotifyService.php:252` and `NotificationSender.php:217`. A reader auditing "does the job log before rethrowing?" finds a class that proves the contract and a code path that never runs it.
*Minimal fix:* delete `execute()` (dead) or route `QueuedNotifyJob::handle()` and both `consume()` paths through it so the documented contract is the executed one.

---

## MISSING

- **A configurable retry/backoff policy per driver.** No `tries`, `backoff`, `retryUntil`, or `failed()` anywhere in the surface. A first release needs a declared retry contract plus a `failed()` hook that logs a terminal failure at `critical` with the job id — otherwise a dead-lettered notification leaves no trace beyond an empty queue.
- **A terminal-failure notification path.** When `tframe.notify.dl` receives a job, nothing tells the operator the alert was lost. There is no consumer, no counter, no `teleframe:notify dl` command, and `teleframe:notify work` (:126-146) never reads the DL key. A first release needs `teleframe:notify dl [--replay JOB_ID]`.
- **The promised queue-delay/retry-after is not a field.** `NotificationJob`'s wire shape (`NotificationJob.php:55-66`) carries no `available_at` / `retry_after`. Without it the queue physically cannot honour a rate limit it is handed — this is the root cause of DANGEROUS #1.
- **A live Telegram run.** Every rate-limit shape in this module is an injected fixture (`RateLimitPolicy.php:71-83` says so, and correctly). Nothing has ever confirmed real `FLOOD_WAIT` text, real `retry after` wording, or a real topic landing. A first release needs one opt-in live gate, and a CI job that runs the notification tests (there is currently no `teleframe:notify` job in the pipeline).
- **Both PSR-3 entry points are unreachable.** `Psr3NotifyBridge` and `NotificationLogger` have **zero** references outside their own files (`grep -rn 'Psr3NotifyBridge\|NotificationLogger' src/ --include=*.php` → empty). No provider binding, no config key, no facade method. This is the same "declared, documented, unreachable" class the repo's own ledger files against `UserScopeTransport` before 237198e9 — the bridge is still in it. A first release needs `teleframe.notify.psr3` (bind the bridge as a named `LoggerInterface` alias) or the classes should go.
- **No metric/health signal.** `RateLimitOutcome` (:81-92) and the `QUEUE_REPORT_KEY` array (`NotifyServiceProvider.php:893-904`) are the right shapes and both are read by nothing but `teleframe:notify topics`/`work`. No counter is exported for `notify_sent` / `notify_failed` / `notify_dead_lettered` / `notify_rate_limited`, so an operator cannot tell "no failures" from "notifications are not being sent at all".
- **No replay/redeliver-from-backup path.** `Queueable` is used on `QueuedNotifyJob` but `$this->release()` / `$this->delete()` are never called, and `InteractsWithQueue` (:48) is therefore decorative. A first release needs a documented way to re-run a dead-lettered job.
