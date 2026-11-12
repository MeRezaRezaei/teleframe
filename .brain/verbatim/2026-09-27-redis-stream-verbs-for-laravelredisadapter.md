You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: give the Redis adapter the stream verbs that make reclaim, dead-letter replay, and ops visibility actually work. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the files listed.

=== GOAL: LaravelRedisAdapter must speak the whole stream vocabulary, on BOTH drivers ===

You own EXACTLY ONE src file:
- src/Teleframe/Bus/LaravelRedisAdapter.php
Test files you may create or edit: ONLY `tests/Bus/LaravelRedisAdapterTest.php` (extend it) and ONE new file `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`.

NOT YOURS (other agents own these RIGHT NOW; read if needed, never write): src/Laravel/Console/**, src/Teleframe/Bus/IngestConsumer.php, src/Teleframe/Bus/RedisStreamSink.php, composer.json, bin/teleframe-worker, src/Laravel/TeleframeServiceProvider.php, src/Laravel/config/**, src/Teleframe/Store/**, src/Teleframe/Notify/**, src/Teleframe/Ingest/**, AGENTS.md, docs/**.

=== THE DEFECTS, with exact evidence from a completed audit ===
Verified by reflection: `LaravelRedisAdapter`'s ONLY public methods today are `del, expire, hget, hgetall, hset, llen, publish, subscribe, xack, xadd, xreadgroup`. Every missing verb makes a real production capability silently dead:

M1. `xpending` — `src/Teleframe/Bus/IngestConsumer.php:180-184` guards `reclaimStalePending()` behind `method_exists($redis,'xpending')` and returns `[]` on a real Laravel adapter, so consumer-crash orphans are NEVER reclaimed. `tests/Bus/IngestConsumerTest.php:273,309` passes only because `tests/Support/ArrayRedis.php:188` HAS `xpending`. Green test, dead production code.

M2. `xautoclaim` — same guard; `ArrayRedis.php:224` has it, the real adapter does not. This is the half that reclaims entries owned by a DIFFERENT consumer name, and `StreamSchema::CONSUMER` is a hardcoded `'ingest-1'` (`StreamSchema.php:24`), so any scaled ingest fleet shares one consumer name and masks its own PEL. HARD PART: predis RESP2 returns `[nextId, entries, deletedIds]` positionally while phpredis returns an associative array. The existing `IngestConsumer::normalizeEntries()` at `:461-482` already tolerates BOTH shapes, so RETURN the raw driver shape and let the consumer normalise. Do not invent a new shape.

M3. `xrange` — `IngestConsumer::replayDeadLetter()` at `:239-244` THROWS `LogicException` on a real adapter, so a poisoned dead-letter stream is permanent with no operator remedy. Also `src/Teleframe/Supervisor/OpsReadModel.php:158-160` guards on `method_exists($redis,'xrange')`, is false, and the ops dashboard shows `dead_letter: unavailable` FOREVER while entries pile up. `ArrayRedis.php:265` has `xrange`, which is why tests are green.

M4. `xdel` — required so dead-letter replay actually deletes what it replays. `ArrayRedis.php:293` has it.

M5. `hdel` — `IngestConsumer::clearStrike()` (`:390`) writes `hset(STRIKES_KEY,$entryId,'0')` on every SUCCESS, so `tg:bus:strikes` grows one permanent field per update forever, and its 3600s TTL is only set on the failure path. Another agent is fixing that write path; you only need to PROVIDE `hdel` correctly.

M6. `xadd` must accept an options array so an approximate `MAXLEN ~ N` trim can be expressed. Another agent is adding that call in `RedisStreamSink.php` and has been told to assume EXACTLY this new signature:
    `xadd(string $key, string $id, array $fields, array $options = []): string`
where `$options` may carry `'maxlen' => int`. Implement it so existing 3-argument callers keep working UNCHANGED, and so `'maxlen'` maps to the driver's native approximate-trim argument. For predis, XADD's MAXLEN is positional after stream key/id/field list; for phpredis the arity differs by version — INSPECT the existing `xadd` implementation and the INSTALLED driver version, and make it correct for what is actually installed rather than guessing.

M7. `psubscribe` — non-blocking pub/sub, required EXACTLY as this signature, because another agent is coding against it in `DaemonCommand.php` without being able to see your work:
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` and NOTHING ELSE. `$onMessage(string $channel, string $payload): void`. It must NOT block the caller: it must start the underlying subscription and return promptly, delivering messages to the callback as they arrive. Why it exists: today `LaravelRedisAdapter::subscribe()` at `:108-116` THROWS `LogicException` BY DESIGN, and the daemon's reload watcher calls it at `DaemonCommand.php:459-468` with the throw swallowed at `:465` — so hot reload is silently never armed in production. If the installed driver cannot deliver this without blocking, implement the closest HONEST thing and say so plainly. Do NOT fake it with a loopback that pretends a message arrived.

=== DRIVER FIDELITY IS THE WHOLE POINT ===
The adapter's job is normalising phpredis and predis, which disagree on argument order and reply shape. Read the existing methods first and match their established normalisation style exactly. The audit already confirmed the current `xreadgroup` normalisation at `:39-89` is CORRECT for both drivers (predis `XREADGROUP::setArguments` injects GROUP/COUNT/BLOCK/NOACK/STREAMS itself, so the token list at `:52-55` is right) — do NOT disturb it. Verify each new verb against BOTH drivers' real reply shapes. Where they genuinely cannot be normalised to one shape, return the driver's own shape and DOCUMENT which one you return, because the consumer already normalises.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l src/Teleframe/Bus/LaravelRedisAdapter.php` passes.
2. `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` (new, yours) covers EVERY new/changed method: `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, and `xadd` with AND without `'maxlen'`. For each, assert the ARGUMENT SHAPE sent to the driver and the REPLY SHAPE returned, using the existing mocking style in `tests/Bus/LaravelRedisAdapterTest.php`. CRITICALLY, add assertions that `method_exists($adapter,'xpending')` and `method_exists($adapter,'xautoclaim')` are TRUE — the production guards at `IngestConsumer.php:180-184` depend on exactly that, and their absence IS the bug.
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Bus/LaravelRedisAdapter.php` clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/LaravelRedisAdapterTest.php tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` green. ONLY those two, ALWAYS behind a timeout. Then re-run and report `tests/Bus/IngestConsumerTest.php` and `tests/Supervisor/OpsReadModelTest.php` — they must stay green, and say honestly that they use the ArrayRedis double, so green there does NOT prove your new code.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` may use regex but prefer not to.
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- Redis wire keys are FROZEN: `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, the reload channel. Never rename them.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious; never restate code.

=== REPORT BACK (terse) ===
A table: method → implemented yes/no → the exact driver reply shape you return → file:line. Then the psubscribe verdict (honest, including if impossible with the installed driver). Then phpstan + the three test result lines. Then what you did NOT do and why. No praise, no narrative.

I'll start by reading the file I own and the tests I may extend.

## Objective
- Extend `/home/me/Documents/projects/teleframe/src/Teleframe/Bus/LaravelRedisAdapter.php` with the complete Redis stream vocabulary for both phpredis and predis, including non-blocking `psubscribe()`.
- Add focused adapter tests and verify syntax, static analysis, and the specified PHPUnit targets.

## Important Details
- Only writable source file: `src/Teleframe/Bus/LaravelRedisAdapter.php`.
- Writable tests: `tests/Bus/LaravelRedisAdapterTest.php` and new `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`.
- Required methods: `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, changed `xadd`, and new `psubscribe`.
- Required `xadd` signature: `xadd(string $key, string $id, array $fields, array $options = []): string`; existing three-argument calls must remain compatible, while `$options['maxlen']` maps to native approximate trimming (`MAXLEN ~ N`).
- Preserve the existing correct `xreadgroup` normalization at `src/Teleframe/Bus/LaravelRedisAdapter.php:39-89`.
- `xautoclaim` must return raw driver-specific replies: predis RESP2 `[nextId, entries, deletedIds]`; phpredis associative array. `IngestConsumer::normalizeEntries()` supports both.
- Required `psubscribe(array $channels, callable $onMessage): object`; callback is `function (string $channel, string $payload): void`; returned object exposes only `stop(): void`; must start delivery without blocking. If installed drivers cannot support this honestly, document the limitation and implement the closest honest behavior without simulated messages.
- `method_exists($adapter, 'xpending')` and `method_exists($adapter, 'xautoclaim')` must be true for production guards in `src/Teleframe/Bus/IngestConsumer.php:180-184`.
- New tests must mock and assert driver argument order and returned reply shape for every new/changed method, including `xadd` with and without `'maxlen'`.
- `src/Teleframe/**` and `src/Core/**` are strictly zero-regex; `preg_*()` is forbidden.
- Every command must use a real timeout, e.g. `timeout -k 5 <secs> <cmd>`.
- Never run the full suite, `composer verify`, or bare `vendor/bin/phpunit`; do not run `git add`, `git commit`, or `git commit`.
- Do not modify other agents’ files, including `src/Laravel/Console/**`, `src/Teleframe/Bus/IngestConsumer.php`, `src/Teleframe/Bus/RedisStreamSink.php`, `composer.json`, `bin/teleframe-worker`, `src/Laravel/TeleframeServiceProvider.php`, `src/Laravel/config/**`, `src/Teleframe/Store/**`, `src/Teleframe/Notify/**`, `src/Teleframe/Ingest/**`, `AGENTS.md`, or `docs/**`.
- Frozen wire keys: `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, and the reload channel.
- Final report must be terse: method/implemented/reply-shape/file-line table, honest `psubscribe` verdict, phpstan and three PHPUnit result lines, then omitted work and reasons.

## Work State
### Completed
- Read the beginning of `src/Teleframe/Bus/LaravelRedisAdapter.php`; confirmed current adapter documentation and existing `xreadgroup` normalization.
- Read `tests/Bus/LaravelRedisAdapterTest.php` for its driver/live-test and mocking conventions.
- No code or test changes have been made yet.

### Active
- Inspect the complete adapter implementation, installed phpredis/predis versions and APIs, Illuminate connection pub/sub support, and existing test doubles before implementing driver dispatch.
- Design focused fake/mock assertions for exact arguments and raw replies.

### Blocked
- Installed-driver behavior and feasibility of a genuinely non-blocking `psubscribe()` handle have not yet been determined.

## Next Move
1. Inspect the remaining adapter code, dependency versions, vendor driver implementations, `tests/Support/ArrayRedis.php`, and relevant read-only call sites.
2. Implement only `src/Teleframe/Bus/LaravelRedisAdapter.php` and the allowed tests, then run the required lint, PHPStan, and timed PHPUnit commands.

## Relevant Files
- `src/Teleframe/Bus/LaravelRedisAdapter.php`: sole owned production file.
- `tests/Bus/LaravelRedisAdapterTest.php`: existing adapter test conventions; may be extended.
- `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`: new focused stream-verb test file.
- `src/Teleframe/Bus/IngestConsumer.php`: read-only consumer guards, `normalizeEntries()`, replay deletion, and strike cleanup call sites.
- `src/Teleframe/Bus/RedisStreamSink.php`: read-only anticipated `xadd(..., ['maxlen' => $n])` caller.
- `src/Laravel/Console/DaemonCommand.php`: read-only anticipated `psubscribe()` caller.
- `src/Teleframe/Supervisor/OpsReadModel.php`: read-only dead-letter availability/reporting call site.
- `src/Teleframe/Bus/StreamSchema.php`: read-only stream keys, group, and hardcoded consumer name.
- `tests/Support/ArrayRedis.php`: reference reply and argument behavior; existing integration-green tests use this double rather than the real adapter.
- `composer.lock` and installed vendor packages: determine exact driver versions and available command APIs.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Proceeding — the task is well-defined; no clarification needed. Starting with the full adapter and the read-only call sites.
