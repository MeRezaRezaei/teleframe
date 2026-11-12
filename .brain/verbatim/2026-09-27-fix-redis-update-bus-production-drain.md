You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: make the Redis update bus actually drain in production. You may spawn L2 subagents for independent slices of YOUR OWN files, depth <= 5, but you must not widen into the "NOT YOURS" list.

=== GOAL: the bus must drain, the group must exist, and the stream must be bounded ===

You own EXACTLY these files, and may write in NO other file:
- src/Laravel/Console/DaemonCommand.php
- src/Laravel/Console/IngestCommand.php
- src/Teleframe/Bus/IngestConsumer.php
- src/Teleframe/Bus/RedisStreamSink.php
Plus exactly ONE new test file: `tests/Bus/BusProductionDrainTest.php`.

NOT YOURS (other agents own these RIGHT NOW; READ them, never write them): src/Teleframe/Bus/LaravelRedisAdapter.php, composer.json, bin/teleframe-worker, src/Laravel/TeleframeServiceProvider.php, src/Laravel/NotifyServiceProvider.php, src/Laravel/config/**, src/Teleframe/Store/**, src/Teleframe/Notify/**, src/Teleframe/Ingest/**, AGENTS.md, docs/**, and every other test file.

=== THE SIX DEFECTS, with exact evidence from a completed audit ===

D1. `teleframe:daemon` in its DEFAULT mode never drains the bus. `DaemonCommand.php:41-42` has a docblock claiming "after each account tick, a `consumeOnce()` pass drains the Redis stream". That is FALSE. `consumeOnce()` is only called at `DaemonCommand.php:747,757`, both inside `runIngestLoop()`, which is only the `--ingest-only` branch. `AccountWorker` (`src/Teleframe/Daemon/AccountWorker.php:107-116`) has no consumer. Result: a healthy-looking daemon, `tg:stream:updates` growing forever, zero rows in `tf_messages`/`tf_users`/`tf_chats`, no handlers, no Centrifugo events. FIX: construct the `IngestConsumer` on the main `handle()` path, not only inside `runIngestLoop()`, and drain one `consumeOnce()` per account rotation. Then DELETE the false docblock at `:41-42` so comment and code agree.

D2. `teleframe:ingest` — the documented SEPARATE-PROCESS deployment — never creates the consumer group. `IngestCommand.php:32-69` resolves the consumer and calls `consumeOnce()`, but there is no `XGROUP CREATE` anywhere in the file, while `IngestConsumer::consumeOnce()` calls `xreadgroup` unguarded at `IngestConsumer.php:134-152`. Result on a fresh Redis: `NOGROUP No such key 'tg:stream:updates' or consumer group 'teleclient' in XREADGROUP`, thrown out of the command, loop never starts. FIX: add a public `IngestConsumer::ensureGroup()` doing `XGROUP CREATE tg:stream:updates teleclient $ MKSTREAM`, tolerating `BUSYGROUP`, and call it from BOTH `IngestCommand::handle()` and the daemon before the first `consumeOnce()`. Put the invariant in that ONE method so it cannot drift. The daemon already does this at `DaemonCommand.php:703-714` — reuse that logic, do not duplicate it.

D3. `tg:bus:strikes` grows without bound. `IngestConsumer.php:390` `clearStrike()` does `hset(STRIKES_KEY, $entryId, '0')` on EVERY successful entry (called at `:363`). The `expire(STRIKES_KEY, 3600)` only lives inside `strike()` (`:382`), which runs only on failure. A consumer that never throws builds a hash with one permanent field per update, forever, never gets a TTL. Then `src/Teleframe/Supervisor/OpsReadModel.php:118` HGETALLs the whole thing on every ops page load. FIX: on the SUCCESS path do NOT write a field — if the entry is not already in the hash, skip the write. Ensure the TTL is set on the write path too, not only the strike path. Another agent is adding `hdel` to `LaravelRedisAdapter`; you may use `hdel(string $key, string ...$fields): int` if present, but your fix MUST be correct even when only `hset`/`hget`/`expire` exist.

D4. `RedisStreamSink.php:31` XADDs with `*` and no `MAXLEN`, and `IngestConsumer.php:310,266` also XADD with `*`. `xack` clears the PEL but NEVER trims the stream. There is zero `xtrim`/`MAXLEN` in `src/`. Result: `XLEN tg:stream:updates` equals every update ever received, forever, per tenant — Redis OOM within days of a first real deployment. FIX: add an approximate bounded trim on the sink. `MAXLEN ~` is O(1) and is the correct trade. Make the bound configurable through an existing config path if natural, otherwise a constructor parameter with a safe default, documented in the constructor docblock. IMPORTANT: another agent is concurrently changing `LaravelRedisAdapter::xadd()` to accept a 4th options array — assume the signature becomes `xadd(string $key, string $id, array $fields, array $options = []): string` where `$options` may carry `'maxlen' => int`. Code DEFENSIVELY: if the adapter does not accept options yet, degrade to a separate trim call rather than fataling.

D5. `src/Teleframe/Bus/UpdateDedup.php:18-49` claims it "prevents duplicate processing when the Redis stream redelivers on consumer crash" but has ZERO production callers — the only reference outside itself is its own test. The ingest path documents at-least-once redelivery at `IngestConsumer.php:63-64`, so every crash mid-batch silently produces duplicate mirror writes and a double-fired `UpdateStored`. FIX: actually call it on the ingest path, keyed by a hash of the update payload plus the account id. Read `UpdateDedup.php` and use its REAL API — do not invent a new interface. If its API is genuinely unusable here, say so in your report rather than forking its logic.

D6. Hot reload has no real subscriber. Publishers exist (`src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:88-98` kind `accounts`; `src/Teleframe/Ingest/UpdateRoutingCache.php:66-69` kind `routing`). The sole subscriber is `DaemonCommand.php:459-468`, which calls `$this->busAdapter()->subscribe(...)` — and `LaravelRedisAdapter::subscribe()` THROWS `LogicException` BY DESIGN (`:108-116`). The throw is swallowed at `DaemonCommand.php:465`, so the watcher is silently never armed; `reloadRequested` (`:483`) is never set and the `info('Reload signal received…')` at `:502` is unreachable. The registry re-read at `:506` masks it, so re-seat appears to work and the pub/sub half is pure decoration. Existing tests pass only because they bind `ArrayRedis`, which has a synchronous loopback `subscribe()`.
FIX: another agent is adding to `LaravelRedisAdapter` a NON-BLOCKING pub/sub with EXACTLY this signature, which you must code against without waiting for them:
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` and nothing else you rely on. `$onMessage(string $channel, string $payload): void`.
Wire the daemon's reload watcher to use `psubscribe` on the reload channel instead of `subscribe`, loop the handle, invoke the existing reload-request path on each message, and `stop()` on shutdown. Guard everything: if the adapter lacks `psubscribe`, log a clear ONE-TIME warning and continue serving — never fatal, never silently pretend. Correct any docblock still claiming the loopback semantic is available.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` passes on all four files you own.
2. `tests/Bus/BusProductionDrainTest.php` (new, yours) proves against the existing `tests/Support/ArrayRedis.php` double that: (a) `ensureGroup()` is idempotent and tolerates BUSYGROUP; (b) a daemon-mode run results in at least one `consumeOnce()` drain — i.e. D1 is genuinely fixed, not merely relocated; (c) after consuming a NEW entry successfully, `tg:bus:strikes` has NO field for that entry and the key carries a TTL; (d) the strikes hash stays bounded across N successes. Follow `tests/Bus/IngestConsumerTest.php` conventions and reuse its fakes — do not build new infrastructure.
3. `vendor/bin/phpstan analyse --level=5` on the four files you own is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/BusProductionDrainTest.php` green. ONLY that file, ALWAYS behind a timeout. Then re-run and report `tests/Bus/IngestConsumerTest.php` and `tests/Supervisor/OpsReadModelTest.php` — they must stay green, and note honestly that they use the ArrayRedis double so green there is NOT proof of the real-driver path.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` may use regex but prefer not to.
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit` with no path. Long runs go to GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. The orchestrator stages and commits. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- Redis wire keys are FROZEN, never renamed: stream `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, the reload channel.
- Never ask a question whose answer is discoverable in this repo. Read code, tests, docs and decide. If genuinely ambiguous, pick the option that fails SAFE (refuse loudly rather than silently degrade) and state the decision.
- Comment only where a constraint is non-obvious; never restate code.

=== REPORT BACK (terse) ===
For D1..D6: FIXED / PARTIAL / BLOCKED, the file:line changed, and the exact reason if not fully fixed. Then phpstan result, the focused test result line, and anything you deliberately did NOT do and why. No praise, no narrative.

I'll start by reading the files I own and the surrounding context.
