You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: give the Redis adapter the stream verbs that make reclaim, dead-letter replay, and ops visibility actually work. You may spawn L2 subagents for independent slices, but depth <= 5 and you must not widen beyond the files listed below.

=== GOAL: LaravelRedisAdapter must speak the whole stream vocabulary, on BOTH drivers ===

You own EXACTLY these files and may write in no other file under src/:
- src/Teleframe/Bus/LaravelRedisAdapter.php

Test files you may create or edit: ONLY `tests/Bus/LaravelRedisAdapterTest.php` (extend it) and ONE new file `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`.

NOT YOURS (another agent owns these RIGHT NOW; read if needed, never write): src/Laravel/Console/DaemonCommand.php, src/Laravel/Console/IngestCommand.php, src/Teleframe/Bus/IngestConsumer.php, src/Teleframe/Bus/RedisStreamSink.php, composer.json, bin/teleframe-worker, src/Laravel/TeleframeServiceProvider.php, src/Laravel/config/**, src/Teleframe/Store/**, src/Teleframe/Notify/**, AGENTS.md, docs/**.

=== THE DEFECT, with exact evidence from a completed audit ===
Verified by reflection: `LaravelRedisAdapter`'s ONLY public methods today are `del, expire, hget, hgetall, hset, llen, publish, subscribe, xack, xadd, xreadgroup`. Four consumer-critical verbs are MISSING, and every one of them makes a real production capability silently dead:

M1. `xpending` — `src/Teleframe/Bus/IngestConsumer.php:180-184` guards `reclaimStalePending()` behind `method_exists($redis,'xpending')` and returns `[]` on a real Laravel adapter. So consumer-crash orphans are NEVER reclaimed. The existing test at `tests/Bus/IngestConsumerTest.php:273,309` passes only because `tests/Support/ArrayRedis.php:188` HAS `xpending`. Green test, dead production code.

M2. `xautoclaim` — same guard at `IngestConsumer.php:180-184`; `ArrayRedis.php:224` has it, the real adapter does not. This is the half that can reclaim entries owned by a DIFFERENT consumer name, and `StreamSchema::CONSUMER` is a hardcoded `'ingest-1'` (`StreamSchema.php:24`), so any scaled ingest fleet shares one consumer name and masks its own PEL. Hard: predis RESP2 returns `[nextId, entries, deletedIds]` positionally while phpredis returns an associative array; the existing `IngestConsumer::normalizeEntries()` at `:461-482` already tolerates both shapes, so RETURN the raw driver shape rather than re-normalising, and let the consumer normalise. Do not invent a new shape.

M3. `xrange` — `IngestConsumer::replayDeadLetter()` at `:239-244` THROWS `LogicException` on a real adapter, so a poisoned dead-letter stream is permanent with no operator remedy. Also `src/Teleframe/Supervisor/OpsReadModel.php:158-160` guards on `method_exists($redis,'xrange')`, is false, and the ops dashboard shows `dead_letter: unavailable` FOREVER while entries pile up. `ArrayRedis.php:265` has `xrange`, which is why the tests are green.

M4. `xdel` — required to make dead-letter replay actually delete the entries it replays. `ArrayRedis.php:293` has it.

M5. `hdel` — `IngestConsumer::clearStrike()` (`IngestConsumer.php:390`) writes `hset(STRIKES_KEY,$entryId,'0')` on every SUCCESS, so `tg:bus:strikes` grows one permanent field per update forever, and its 3600s TTL is only set on the failure path. `hdel` lets a caller remove a field. Another agent is fixing the write path in `IngestConsumer.php`; you only need to PROVIDE `hdel` correctly.

M6. `xadd` must accept an options array so an approximate `MAXLEN ~ N` trim can be expressed. Another agent is adding that call in `RedisStreamSink.php` and has been told to assume this exact new signature:
    `xadd(string $key, string $id, array $fields, array $options = []): string`
where `$options` may carry `'maxlen' => int`. Implement it so the existing 3-argument callers keep working unchanged, and so that `'maxlen'` maps to the driver's native approximate-trim argument. For predis, XADD's MAXLEN is positional after the stream key/id/field list; for phpredis, `xadd($key,$id,$fields,$maxlen,$trim)` style signatures differ by version — INSPECT the existing `xadd` implementation and the installed driver version, and make it correct for what is actually installed rather than guessing.

M7. `psubscribe` — non-blocking pub/sub, required EXACTLY as this signature, because another agent is coding against it in `DaemonCommand.php` without being able to see your work:
    `psubscribe(array $channels, callable $onMessage): object`
returning a handle exposing `stop(): void` and nothing else. `$onMessage(string $channel, string $payload): void`. It must NOT block the caller: it must start the underlying subscription and return promptly, delivering messages to the callback as they arrive. The reason this exists: today `LaravelRedisAdapter::subscribe()` at `:108-116` THROWS `LogicException` BY DESIGN, and the daemon's reload watcher calls it at `DaemonCommand.php:459-468` with the throw swallowed at `:465` — so hot reload is silently never armed in production. If the installed driver cannot deliver this without blocking, implement the closest honest thing and say so plainly in your report; do NOT fake it with a loopback that pretends a message arrived.

=== DRIVER FIDELITY IS THE WHOLE POINT ===
The adapter's job is normalising phpredis and predis, which disagree on argument order and reply shape. Read the existing methods first and match their established normalisation style exactly. The audit already confirmed the current `xreadgroup` normalisation at `:39-89` is CORRECT for both drivers (predis `XREADGROUP::setArguments` injects GROUP/COUNT/BLOCK/NOACK/STREAMS itself, so the token list at `:52-55` is right) — do not disturb it. Verify the new verbs against BOTH drivers' real reply shapes. Where phpredis and predis genuinely cannot be normalised to one shape, return the driver's own shape and document which one you return, because the consumer already normalises.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l src/Teleframe/Bus/LaravelRedisAdapter.php` passes.
2. `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` (new, yours) covers EVERY new/changed method: `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, and `xadd` with AND without `'maxlen'`. For each, assert the ARGUMENT SHAPE sent to the driver and the REPLY SHAPE returned, using the existing mocking style in `tests/Bus/LaravelRedisAdapterTest.php`. Critically, add a test that asserts `method_exists($adapter,'xpending')` and `method_exists($adapter,'xautoclaim')` are TRUE — the production guards at `IngestConsumer.php:180-184` depend on exactly that, and their absence is the bug.
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Bus/LaravelRedisAdapter.php` is clean.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/LaravelRedisAdapterTest.php tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` is green. ONLY those two files, ALWAYS behind a timeout.
5. Re-run the EXISTING suite files that touch this adapter and report them: `tests/Bus/IngestConsumerTest.php` and `tests/Supervisor/OpsReadModelTest.php` must stay green. They use the ArrayRedis double, so a green result there is expected and does NOT prove your new code — say so in your report rather than claiming it as evidence.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*()` is BANNED there and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. `src/Laravel/**` may use regex but prefer not to.
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- Redis wire keys are FROZEN: `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, the reload channel. Never rename them.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious; never restate the code in a comment.

=== REPORT BACK (terse) ===
A table: method → implemented yes/no → the exact driver reply shape you return → the file:line. Then the psubscribe verdict (honest, including if it cannot be done with the installed driver). Then phpstan + the three test result lines. Then what you did NOT do and why. No praise, no narrative.

I'll start by reading the existing adapter and test files.
