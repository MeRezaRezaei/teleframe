You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: stop the RabbitMQ paths from LOSING DATA and from bricking themselves on a broker restart. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the files listed.

=== GOAL: a first-release host must not lose a single file or notification to a broker fault, and a broker restart must not require an app restart ===

You own EXACTLY these files and may write in NO other file under src/:
- src/Teleframe/Store/Queue/AmqpUploadQueue.php
- src/Teleframe/Store/StoreService.php
- src/Teleframe/Notify/AmqpNotificationQueue.php
- src/Laravel/NotifyServiceProvider.php
- src/Laravel/config/notify.php
Plus ONE new test file: `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write them): src/Laravel/Console/**, src/Teleframe/Bus/**, src/Laravel/TeleframeServiceProvider.php, src/Laravel/config/teleframe.php, src/Laravel/config/store-backup.php, composer.json, bin/teleframe-worker, src/Teleframe/Store/Schedules/**, src/Teleframe/Ingest/**, AGENTS.md, docs/**, and every other existing test file.

=== CRITICAL: an uncommitted change in StoreService.php you MUST preserve ===
`src/Teleframe/Store/StoreService.php` currently carries an UNCOMMITTED security fix that you must not revert, weaken, or reorder. An independent verification pass found a tautological reclaim comparison: the old code computed `$expected = $contentHash ?? $declared ?? $asserted` and then evaluated `if ($contentHash !== null && !hash_equals($contentHash, $expected))`, which — whenever `contentHash` was non-null — compared `$contentHash` against ITSELF and could never be false, making the guard dead and fail-open. It has been replaced with two reachable checks inserted BEFORE the `$expected` line: remote `contentHash` vs locally DECLARED hash returns `REASON_CONTENT_MISMATCH`, and remote `contentHash` vs locally ASSERTED hash returns `REASON_BINDING_CONFLICT`. Your edits to that file MUST be ADDITIVE and must not remove, weaken or move that block. Read the current file state before editing; do NOT restore anything from git.

=== THE SIX DEFECTS, with exact evidence from a completed audit ===

A1. **DATA LOSS, highest severity: `tstore.upload` loses the file AND the job on any handler failure.** `AmqpUploadQueue.php:107-111` acks in a `finally` block unconditionally (comment: "ack regardless"), and there is NO dead-letter queue for `tstore.upload` anywhere in `src/Teleframe/Store` (grep: no dead-letter). The handler `StoreService::putFromJob()` throws on a bad source (`:189-191`, `:200-202`) and its own `finally` does `@unlink($job->sourcePath)` at `:213-215`. So one transient upload failure unlinks the local file AND acks the message — unrecoverable — while the ledger row still reads healthy, so the operator gets no signal at all. FIX: ack ONLY on handler success; on throw, requeue with a BOUNDED cap you document, routing to a dead-letter queue once the cap is hit rather than looping forever. Move the `@unlink($job->sourcePath)` out of the `finally` onto the SUCCESS path only, so a failed upload leaves the file on disk for a retry. Declare a durable dead-letter queue for `tstore.upload` bound the way the notify path already does — read `AmqpNotificationQueue.php:164-189` and `NotifyServiceProvider.php:739-823` and MIRROR that proven pattern rather than inventing a second one.

A2. **The notify AMQP adapter NEVER reconnects — one broker restart bricks the process for its lifetime.** The factory result is cached forever at `AmqpNotificationQueue::adapter():218-233`, and the adapter is an anonymous class holding `readonly` objects off a SINGLE connection (`NotifyServiceProvider.php:766-771`). There is no `isConnected()` on the notify side, unlike the store queue which checks it (`AmqpUploadQueue.php:181-190`, `:192-212`). Every publish/get after a broker restart targets a dead channel. FIX: hold the `AMQPConnection` on the notify adapter and check `isConnected()` in `publish()` and `get()`, re-declaring exchange/queue/bind on a fresh channel when down. Mirror the reconnect approach already proven in `AmqpUploadQueue.php:192-212`.

A3. **No heartbeat, no socket timeouts, anywhere.** Config exposes only 5 keys (`src/Laravel/config/teleframe.php:526-538`, `src/Laravel/config/notify.php:222-228`); a tree-wide grep finds no `setHeartbeat` and no `prefetch`. A half-open connection reports connected and is detected only on write, so a publish blocks for the full OS TCP timeout. `tests/Store/Queue/AmqpUploadQueueTest.php:49-50` DOES pass `connect_timeout`/`read_timeout`, but config cannot express them, so that protection is TEST-ONLY. FIX: add `heartbeat`, `connect_timeout`, `read_timeout` (and a prefetch/bounded-consumer count if you judge it warranted) keys to `src/Laravel/config/notify.php` — the ONLY config file you own — and pass them into the notify adapter's connection options at `NotifyServiceProvider.php:732-736`. Report precisely which keys still need adding to `teleframe.php` and `store-backup.php` for the STORE path, quoting exact file:line, since you do not own those files.

A4. **No retry or backoff at publish time on either path.** `AmqpUploadQueue::publish():133-146` has none, and `connection():199-208` throws straight through. The notify retry at `AmqpNotificationQueue.php:164-172` is CONSUMER-side only. A broker outage at publish time is a hard exception with no backoff and no local spool. FIX: add a BOUNDED retry with a short sleep in the store `publish()` and in the notify adapter's `publish()`. Bound the TOTAL time, not just the attempt count, so an outage cannot hang the caller. Never retry an unroutable or misconfigured connection forever.

A5. **The notify AMQP path has NO credential guard, while the store path does.** `assertUsableIdentity()` is called at exactly ONE place in the whole tree: `AmqpUploadQueue.php:198` (grep-confirmed sole call site). `src/Laravel/config/notify.php:226-227` SHIPS `guest`/`guest` defaults, and `NotifyServiceProvider.php:735-736` defaults to `guest`. A remote notify broker therefore accepts stock credentials out of the box, and the notify queue carries message briefs, context and targets. FIX: call the existing `assertUsableIdentity()` guard from the notify path in `NotifyServiceProvider`. Also stop shipping a live-looking `guest`/`guest` default for a REMOTE broker in `src/Laravel/config/notify.php` — make the safe default empty/anonymous-with-a-refusal rather than working stock credentials, and state exactly which key changed.

A6. **`auto` never selects RabbitMQ on a default install, and silently prefers the wrong queue.** `amqpUsable():875-884` requires a host that is not `''`/`127.0.0.1`/`localhost`, but the shipped default IS `127.0.0.1` (`src/Laravel/config/notify.php:223`), so it returns false. Worse, `resolveDriver():608-614` tries the LARAVEL queue FIRST, and a standard Laravel install writes `QUEUE_CONNECTION=database`. An operator who installs a broker, sets `TELEFRAME_NOTIFY_AMQP_HOST`, and leaves `queue=auto` silently gets Laravel's database queue and never knows the broker was ignored. FIX: when an amqp host is explicitly configured, try `amqpUsable()` BEFORE the Laravel branch, and put the amqp-skip REASON into the report array so the choice is explainable rather than silent.

Also: a poison job aborts the whole notify drain. `AmqpNotificationQueue::consume()` rethrows at `:138` and `NotifyCommand::work()` has no try/catch, so the rest of the batch is skipped. The job itself is safe (reposted/DL'd BEFORE the rethrow, per the `:139-141` ordering), but the drain aborts. `NotifyCommand.php` is NOT yours, so instead make `consume()` not rethrow PAST the per-job boundary — catch per job internally after the repost/DL has happened, and continue the batch. Say in your report what you changed there, because the command-level fix is a follow-up someone else must route.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` passes on all five files you own.
2. `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` (new, yours) proves, with NO broker running and using existing test doubles: (a) a handler that throws does NOT ack and DOES leave the source file on disk; (b) a handler that throws beyond the retry cap routes to the dead-letter queue; (c) a handler that succeeds acks AND unlinks; (d) the notify adapter issues a fresh declare on a channel whose connection reports not-connected. Read `tests/Store/Queue/AmqpUploadQueueTest.php` and `tests/Notify/FakeAmqpAdapter.php` and reuse their existing fakes and style — do not build new infrastructure, and do not start a real broker.
3. `vendor/bin/phpstan analyse --level=5` on the five files you own is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Store/Queue/AmqpUploadQueueTest.php`, `tests/Notify/AmqpQueueTest.php`, `tests/Laravel/BackupQueueDriverTest.php`, and `tests/Store/ReclaimDurabilityAttackTest.php` — all must stay green. NOTE honestly: `AmqpUploadQueueTest.php` SKIPS all 8 tests when `ext-amqp` is absent, so green there proves NOTHING about a broker; same for `tests/Notify/AmqpQueueTest.php`, which runs entirely on the in-memory `FakeAmqpAdapter`. Say so rather than presenting it as evidence.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` MAY use regex.
- NEVER run the full test suite or `composer verify` in your terminal. NEVER start a RabbitMQ server, docker container, or any background process. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any config file other than `src/Laravel/config/notify.php`.
- Session strings and credentials are SECRETS: never print a real credential, never read a `.env` value into your report, never propose committing one.
- Redis wire keys and existing AMQP queue/routing-key names are FROZEN — never rename them.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For A1..A6 plus the poison-drain item: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. Then phpstan result, the four re-run test result lines WITH an honest note on which are loadless, and the precise follow-ups living in files you do not own, quoted as file:line. No praise, no narrative.

I'll start by reading the files I own and the reference patterns.

## Objective
- Make RabbitMQ upload and notification paths durable across handler/broker faults, including automatic reconnection after broker restart.
- Implement and verify only within the explicitly owned files, then report A1–A6 and poison-drain status tersely.

## Important Details
- Writable implementation files only:
  - `src/Teleframe/Store/Queue/AmqpUploadQueue.php`
  - `src/Teleframe/Store/StoreService.php`
  - `src/Teleframe/Notify/AmqpNotificationQueue.php`
  - `src/Laravel/NotifyServiceProvider.php`
  - `src/Laravel/config/notify.php`
- One new writable test: `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`.
- Preserve the uncommitted `StoreService.php` security fix: the two reachable checks before `$expected` must remain in place, unreordered, and unweakened:
  - remote `contentHash` vs locally declared hash → `REASON_CONTENT_MISMATCH`
  - remote `contentHash` vs locally asserted hash → `REASON_BINDING_CONFLICT`
- A1 requirements: acknowledge upload jobs only after handler success; retain source on failure; bounded consumer retries with documented cap; durable `tstore.upload` DLQ after cap; unlink only on success. Mirror notify DLQ declaration/binding patterns.
- A2 requirements: notify adapter must retain `AMQPConnection`, check `isConnected()` in `publish()` and `get()`, and redeclare exchange/queue/bindings on a fresh channel after disconnect.
- A3 requirements: add `heartbeat`, `connect_timeout`, `read_timeout`, optionally bounded prefetch, to `src/Laravel/config/notify.php`; pass them at `NotifyServiceProvider.php:732-736`. Report, but do not edit, missing store keys in `src/Laravel/config/teleframe.php:526-538` and `src/Laravel/config/store-backup.php`.
- A4 requirements: bounded publish retry with short sleep and a total-time bound on both store and notify publish paths; never retry permanently.
- A5 requirements: invoke existing `assertUsableIdentity()` from notify wiring; remove live-looking remote `guest`/`guest` default from `src/Laravel/config/notify.php:226-227` and report the exact key changed.
- A6 requirements: in `auto` resolution, try explicitly configured usable AMQP before Laravel queue; include AMQP skip reason in the report array.
- Poison notify job: catch failures inside `AmqpNotificationQueue::consume()` after repost/DL handling and continue draining; do not modify `NotifyCommand.php`.
- Audit evidence: upload currently acks unconditionally in `AmqpUploadQueue.php:107-111`; `StoreService::putFromJob()` currently unlinks in `finally` at `:213-215`; notify adapter is cached at `AmqpNotificationQueue.php:218-233`; notify auto resolution is at `NotifyServiceProvider.php:608-614`, AMQP usability at `:875-884`, and default host at `src/Laravel/config/notify.php:223`.
- Mandatory constraints:
  - `src/Teleframe/**` and `src/Core/**`: zero regex; `preg_*()` forbidden.
  - Every command must use `timeout -k 5 <secs> <cmd>`.
  - Never run the full suite or `composer verify`; never start RabbitMQ, Docker, or background processes.
  - Never run `git add`, `git commit`, or `git push`.
  - Frozen Redis keys and existing AMQP queue/routing-key names.
  - Never expose credentials or read `.env` secrets.
  - Comment only non-obvious constraints.
- Required verification:
  - `php -l` on owned PHP files.
  - `vendor/bin/phpstan analyse --level=5` on the five owned implementation files, behind a timeout.
  - `timeout -k 5 200 vendor/bin/phpunit tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`
  - Re-run `tests/Store/Queue/AmqpUploadQueueTest.php`, `tests/Notify/AmqpQueueTest.php`, `tests/Laravel/BackupQueueDriverTest.php`, and `tests/Store/ReclaimDurabilityAttackTest.php`, each behind a timeout.
  - New test must use existing doubles, require no broker, and prove: throw does not ack/unlink; retry-cap exhaustion reaches DLQ; success acks/unlinks; notify adapter redeclares on a disconnected channel.
  - Honestly report that `AmqpUploadQueueTest.php` skips without `ext-amqp`, while `AmqpQueueTest.php` uses in-memory `FakeAmqpAdapter`; neither proves live-broker behavior.

## Work State
### Completed
- Began inspecting the working tree.
- Read `src/Teleframe/Store/Queue/AmqpUploadQueue.php`.
- Read the current `src/Teleframe/Store/StoreService.php`, including awareness of the uncommitted security block.

### Active
- Investigation is at an early stage; no code or test changes have been made.
- Remaining owned files, reference implementations, and existing test doubles still need inspection.

### Blocked
- (none)

## Next Move
1. Read all remaining owned files plus `tests/Store/Queue/AmqpUploadQueueTest.php`, `tests/Notify/FakeAmqpAdapter.php`, `tests/Notify/AmqpQueueTest.php`, and the referenced notify declaration/DLQ patterns, using the current working tree without restoring anything from git.
2. Implement A1–A6 and poison-drain containment, create `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`, then run the required syntax, PHPStan, and timeout-wrapped targeted tests.

## Relevant Files
- `src/Teleframe/Store/Queue/AmqpUploadQueue.php`: upload publish/consumer retry, acknowledgements, reconnection, and durable DLQ behavior.
- `src/Teleframe/Store/StoreService.php`: upload-job source cleanup; contains the uncommitted security fix that must be preserved.
- `src/Teleframe/Notify/AmqpNotificationQueue.php`: notify contract, cached adapter, reconnect/declaration, publish retry, and poison-drain containment.
- `src/Laravel/NotifyServiceProvider.php`: notify connection options, identity guard, adapter implementation, and `auto` driver selection.
- `src/Laravel/config/notify.php`: notify heartbeat/timeouts/prefetch and safe credential defaults.
- `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`: new brokerless durability/reconnect test file.
- `tests/Store/Queue/AmqpUploadQueueTest.php`: existing upload queue test style and loadless/ext-amqp behavior.
- `tests/Notify/FakeAmqpAdapter.php`: existing in-memory notify adapter test double to reuse.
- `tests/Notify/AmqpQueueTest.php`: notify queue regression coverage; not live-broker evidence.
- `tests/Laravel/BackupQueueDriverTest.php`: required Laravel regression test.
- `tests/Store/ReclaimDurabilityAttackTest.php`: required reclaim/security regression test.
- `src/Laravel/config/teleframe.php:526-538`: read-only store AMQP config follow-up location.
- `src/Laravel/config/store-backup.php`: read-only store backup AMQP config follow-up location.
- `src/Laravel/Console/NotifyCommand.php:138`: read-only command-level poison failure boundary; current `consume()` rethrow causes the drain to abort.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
