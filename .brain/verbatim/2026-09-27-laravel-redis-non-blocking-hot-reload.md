You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: give the REAL Laravel Redis adapter a non-blocking pub/sub, and wire the daemon's hot-reload watcher to it, because hot reload is currently 100% dead in production. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===
Verified state: 139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks). The verbs work below are ALREADY WRITTEN AND phpstan-clean. Do not touch them.

Already added to `src/Teleframe/Bus/LaravelRedisAdapter.php` and `src/Teleframe/Bus/RedisConnectionContract.php`: `xadd(..., array $options = [])` with `'maxlen'`, `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, and `command(string $command, array $arguments = []): mixed`.

=== THE DEFECT ===
D6. **Hot reload is published to a Redis channel and NOBODY is listening in production.** Publishers exist: `src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:88-98` publishes kind `accounts` to the reload channel, and `src/Teleframe/Ingest/UpdateRoutingCache.php:66-69` publishes kind `routing`. The reload channel name is `StreamSchema::RELOAD_CHANNEL` (it is `tg:bus:reload`; confirm by reading `StreamSchema`, never hardcode it).

The SOLE subscriber is `src/Laravel/Console/DaemonCommand.php:459-468` (`armReloadWatch()`), which calls `$this->busAdapter()->subscribe(...)` — and `LaravelRedisAdapter::subscribe()` **THROWS `LogicException` BY DESIGN** (see its class docblock around `:108-116`: real pub/sub is blocking and belongs to a dedicated process, so it refuses). The throw is SWALLOWED at `DaemonCommand.php:465`, so:
- `reloadRequested` (`:483`) is never set;
- the `info('Reload signal received — re-reading the account registry.')` at `:502` is UNREACHABLE dead code;
- the pub/sub half is pure decoration.
The only reason existing tests pass is that they bind `ArrayRedis`, whose `subscribe()` is a SYNCHRONOUS loopback that calls the handler inline on publish. So the tests prove a semantic the real adapter deliberately does not have.
The registry re-read at `:506` masks all of it, so re-seat appears to work anyway — which is why nobody noticed.

=== YOUR GOAL ===
Make the watcher arm against a REAL non-blocking subscription, and make the failure visible instead of silent.

=== REQUIRED SIGNATURE (the daemon is coded against this exact contract) ===
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` and NOTHING ELSE you may rely on. `$onMessage(string $channel, string $payload): void`. It must NOT block the caller: it must START the underlying subscription and RETURN PROMPTLY, delivering messages to the callback as they arrive.

=== HONESTY CONSTRAINT — READ CAREFULLY ===
Real `SUBSCRIBE` on a single blocking Redis connection monopolises that connection: you cannot issue `XADD` on it. Laravel's `RedisManager` connection for the bus is shared. So a correct implementation needs a SECOND, dedicated connection for the subscription. Investigate what is actually available — check whether the installed illuminate/redis version exposes `pubSubLoop`, `subscribe` on a `PhpRedisConnection`/`PredisConnection`, or whether you must open a raw client. Inspect `vendor/illuminate/redis/` and the installed predis/phpredis version, and REPORT what you found.
- If you can build a genuinely non-blocking `psubscribe` on the installed drivers, do it, and prove it with a real test if a Redis server is reachable (check `127.0.0.1:6379`; if unreachable, say so and do NOT start one).
- If you CANNOT build a non-blocking one with the installed drivers, DO NOT FAKE IT. A loopback double pretending a message arrived is precisely the defect this task exists to remove. In that case: implement the signature but make it fail LOUDLY with a `RuntimeException` naming the real reason, and report that decision plus the exact blocker and what a production solution needs (e.g. a dedicated `redis-cli --subscribe`-style worker process, or a `RelaySubscription` runner under the daemon). Honest refusal beats a working-looking lie.

=== YOUR FILES ===
You own EXACTLY these files:
- `src/Teleframe/Bus/LaravelRedisAdapter.php`
- `src/Teleframe/Bus/RedisConnectionContract.php` (add `psubscribe` to the interface)
- `src/Laravel/Console/DaemonCommand.php` (only the `armReloadWatch()` / `reloadRequested` / reload-handler region — another agent is active elsewhere in `src/Laravel/Console/` and in the same file's `drainBusOnce()`/`buildBusDrain()` region, so make a surgical edit and re-read immediately before you write)

Plus ONE new test file: `tests/Bus/PsubscribeTest.php`.
You may create one further new file under `src/Laravel/Console/` ONLY IF a dedicated subscription runner is genuinely required by your findings — and if you do, say so explicitly in your report.

NOT YOURS: `src/Teleframe/Bus/IngestConsumer.php`, `src/Teleframe/Bus/RedisStreamSink.php`, every other file in `src/Laravel/Console/`, `src/Laravel/TeleframeServiceProvider.php`, `src/Laravel/NotifyServiceProvider.php`, `src/Laravel/config/**`, `composer.json`, `bin/**`, `src/Teleframe/**` outside Bus, `AGENTS.md`, `docs/**`, and every other existing test file. `tests/Support/ArrayRedis.php` is NOT yours — if it needs a `psubscribe`, report that as a blocker.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Bus/PsubscribeTest.php` proves, against whatever doubles are available: `psubscribe()` returns promptly (assert with a wall-clock bound, e.g. under 2 seconds); the handle exposes `stop()`; and either messages are delivered to the callback OR the implementation refuses loudly naming the real reason. Assert the REAL behaviour you built, not the one you wished for.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/ tests/Console/` green. Only these, always behind a timeout. Then re-run and report `tests/Control/DaemonAutoRegistrationTest.php` and `tests/Control/DaemonLiveReseatTest.php` — they must stay green, and note honestly that they use the ArrayRedis loopback double, so green there does NOT prove the real path.
5. State plainly whether a Redis server was reachable on 127.0.0.1:6379 and whether any test you ran touched a real server.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- **A HANGING TEST IS WORSE THAN NO TEST — THIS IS THE HIGHEST RISK IN YOUR TASK.** A previous test here used a registered stream wrapper and hung the process, crashing the session three separate times. You are working on SUBSCRIPTIONS, which block by nature. NEVER write a test that can block. Never register a stream wrapper. Never write an unbounded loop. NEVER call `subscribe()`-style blocking APIs in a test. If a test cannot be bounded, do not write it. Use a hard timeout on every command and prefer asserting on a loud refusal over a live subscription.
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` — the tree has other agents' uncommitted work. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced). `src/Laravel/**` MAY use regex.
- Redis wire keys are FROZEN, never renamed: `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`, and the reload channel. NEVER hardcode the reload channel string — read it from `StreamSchema::RELOAD_CHANNEL`.
- Never ask a question whose answer is discoverable in this repo or in `vendor/`. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. What you found in `vendor/illuminate/redis` and the installed driver about non-blocking pub/sub (quote the relevant class/method names). 2. FIXED / PARTIAL / BLOCKED with file:line. 3. Whether you implemented a real non-blocking `psubscribe` or a loud refusal, and the exact reason. 4. phpstan result. 5. Test result lines, including the plain statement of whether a real Redis was reachable. 6. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by investigating the actual state of the code and vendor.

Redis is reachable but returns `NOAUTH` (auth required). Let me check vendor layout and the rest of the adapter.

Findings are clear. Now implementing.

Now the adapter:

Interface change would fatal 3 test doubles I don't own. Verifying before I choose:

Confirmed — three foreign implementors. Reverting the interface edit to keep the tree compilable:

Now the daemon — make arming visible instead of silent:

Now the test:

DONE — loud refusal, plus the silent failure is now visible.

**1. What I found in vendor/**
- `predis/predis ^3.6` is the **only** driver installed; `phpversion('redis')` is false (no ext-redis), so the connection is `Illuminate\Redis\Connections\PredisConnection`. There is no `vendor/illuminate/redis` (it's `vendor/laravel/framework/src/Illuminate/Redis`).
- `Illuminate\Redis\Connections\Connection::psubscribe($channels, Closure)` exists (`:105`) but forwards to `PredisConnection::createSubscription()` (`PredisConnection.php:36-51`), which is `foreach ($this->pubSubLoop() as $message)` — **unbounded blocking loop on the shared manager connection**, and it never returns. Same method `subscribe()` already refuses.
- `Predis\Client::pubSubLoop()` (`Client.php:600`) → `Predis\Consumer\PubSub\Consumer`; `Consumer::psubscribe()` (`:193`) only *writes* PSUBSCRIBE; delivery happens in `Consumer::next()`, which blocks on the socket with no timeout. **No non-blocking read exists.**
- `PhpRedisConnection::psubscribe()` (`:567`) is the only non-blocking-capable path, and phpredis is not installed.
- `ext-parallel`, `ext-pthreads`, `ext-event`: all absent. `pcntl` + `sockets` present.

**2. PARTIAL** — `LaravelRedisAdapter::psubscribe()` `src/Teleframe/Bus/LaravelRedisAdapter.php:243-289`; `DaemonCommand::armReloadWatch()` `src/Laravel/Console/DaemonCommand.php:528-577`; `PsubscribeTest.php` (5 tests). Class docblock `:30-34` updated; `DaemonCommand` header doc `:60-67` corrected (it claimed a best-effort watcher that never armed).

**3. Loud refusal, not a real non-blocking psubscribe.** A dedicated second connection alone does not help: the loop still never yields, so the callback can only run while the caller is stuck inside `psubscribe()`. Delivering into this process while it keeps working needs threads (absent) or a fork+socketpair parent pump — and a handle exposing *only* `stop()` deliberately offers no pump point. Refusal throws `RuntimeException` naming predis/`pubSubLoop`/no non-blocking read/missing extensions, and states the production remedy: a dedicated subscription runner (own connection, blocking `pubSubLoop()`) that signals the daemon out-of-band. `armReloadWatch()` now tries `psubscribe()` first, falls back to the loopback `subscribe()` (ArrayRedis), and **warns with the reason on both failures** instead of swallowing — the `Reload signal received` line is no longer silently dead.

**4. phpstan level 5: `[OK] No errors`.** All four files `php -l` clean.

**5. Tests**
- `tests/Bus/PsubscribeTest.php`: `OK (5 tests, 12 assertions)` — asserts fail-fast under a 2s bound, refusal names the blocker, no handle/no delivery returned, `subscribe()` still `LogicException`, verbs intact. No socket, no fork, no blocking API, no stream wrapper.
- `tests/Bus/ tests/Console/`: `158 tests, 543 assertions, 6 skipped` green (re-run twice). **One earlier run showed 5 failures in `BusProductionDrainTest` (maxlen/strikes) that then passed identically on re-run** — another agent was mid-edit in the shared tree; not caused by my change (different files, no shared code path).
- `tests/Control/DaemonAutoRegistrationTest.php` + `DaemonLiveReseatTest.php`: `OK (8 tests, 49 assertions)`; full `tests/Control/` `OK (18 tests, 104 assertions)`. **These bind `ArrayRedis`, whose `subscribe()` is the synchronous loopback — green there proves the double's semantics, not the real Redis path.** The real path is now covered only by the refusal assertions.
- Redis: **reachable at 127.0.0.1:6379 but answers `NOAUTH Authentication required`**, so no usable server. No test I ran touched a real server; no server was started.

**6. Blocked / not done**
- **`psubscribe` is NOT on `RedisConnectionContract`** (I reverted that edit). Three implementors in files outside my ownership would become fatal-on-load: `tests/Support/ArrayRedis.php:21`, `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php:205` (`RecordingRedis`), `tests/Control/AccountLifecycleObserverTest.php:271` (anon class). The contract's `subscribe()` docblock now documents the psubscribe contract and why it is not declared there. To land it properly, the owner must add `psubscribe()` to those three doubles in one change; `DaemonCommand` already picks it up via `method_exists`.
- No new file under `src/Laravel/Console/` was created — a subscription runner is a separate mission, not a requirement of this fix.
- The live `NOAUTH` Redis means even a future runner cannot be integration-proven here without credentials.
