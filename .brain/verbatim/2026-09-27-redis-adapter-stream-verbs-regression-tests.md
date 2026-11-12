You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: write a real regression guard for the Redis adapter's stream verbs. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree already contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===
Verified state: 139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks). The code you are testing is ALREADY WRITTEN AND phpstan-clean. Your job is TESTS ONLY.

What was added, in `src/Teleframe/Bus/RedisConnectionContract.php` and `src/Teleframe/Bus/LaravelRedisAdapter.php`:
- `xadd(string $stream, string $id, array $fields, array $options = [])` — `$options` may carry `'maxlen' => int`, mapped to the driver's approximate `MAXLEN ~ <n>`.
- `xpending(string $stream, string $group, ?string $start = null, ?string $end = null, int $count = 100): array` — when start OR end is non-null it issues the EXTENDED XPENDING form with `-`/`+` defaults; it strips phpredis's associative `message` key and returns `array_values(...)`.
- `xautoclaim(string $stream, string $group, string $consumer, int $minIdleMs, string $start = '0-0', int $count = 100): array` — returns the driver's OWN shape, deliberately unnormalised, because `IngestConsumer::normalizeEntries()` tolerates both the predis RESP2 `[nextId, entries, deletedIds]` and the phpredis associative reply.
- `xrange(string $stream, string $start, string $end, int $count = 100): array`
- `xdel(string $stream, array $ids): int` — predis gets the ids spread, phpredis gets them as one array argument.
- `hdel(string $key, string ...$fields): int`
- `command(string $command, array $arguments = []): mixed` — raw escape hatch, added for XGROUP CREATE.
Also: the `method_exists` guards in `IngestConsumer::reclaimStalePending()`, `IngestConsumer::replayDeadLetter()`, `IngestConsumer::clearStrike()` and `OpsReadModel::deadLetters()` were REMOVED, because the contract now guarantees those verbs and phpstan correctly proved the guards always evaluated true.

=== YOUR GOAL: prove the adapter emits the right ARGUMENT SHAPE per driver and returns a usable REPLY SHAPE ===

You own EXACTLY TWO test files:
- `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` (you create this)
- `tests/Bus/LaravelRedisAdapterTest.php` (you may EXTEND this; read it first for the established mocking style and DO NOT rewrite it)

You may NOT modify anything under `src/`. If a test exposes a real source bug, REPORT it as a finding with file:line — do not edit the source. Another agent owns it.

=== WHAT TO PROVE ===
For EACH of `xpending`, `xautoclaim`, `xrange`, `xdel`, `hdel`, and `xadd`-with-and-without-`'maxlen'`, and for BOTH driver shapes:
1. The exact argument list handed to the underlying Illuminate connection's `command()`, for predis and for phpredis. Predis and phpredis disagree on argument order (predis `xadd(stream, fields, id)`, phpredis `xadd(stream, id, fields)`; phpredis `xdel($stream, $ids)` takes one array, predis needs them spread). Assert the shape, not just the count.
2. The reply the adapter RETURNS, and specifically that `xpending` strips the phpredis `message` key so callers can read positionally, and that `xautoclaim` deliberately returns the raw driver shape rather than re-normalising it.
3. `xadd` with `['maxlen' => N]` emits `MAXLEN ~ N`; with no options it emits the plain pre-existing argument list (the 3-arg form must be byte-identical to what it was before this change — that is a backward-compatibility guarantee).
4. `xdel` with an EMPTY `$ids` array returns 0 and issues NO command at all. `hdel` with no fields likewise.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on both files.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/LaravelRedisAdapterTest.php tests/Bus/LaravelRedisAdapterStreamVerbsTest.php` — report the FULL summary line (tests, assertions, failures, errors, skipped, warnings, notices, deprecations).
3. A LIVE-REDIS check, if one is possible: `tests/Bus/LaravelRedisAdapterTest.php` has an existing live-redis path (the suite reported 6 skips, which are the live ones). Check whether a redis-server is reachable on 127.0.0.1:6379. If it is, you may run that file with whatever env var the existing tests use to enable live mode — READ the file to find the exact variable, do NOT invent one. If no server is reachable, say so plainly and do NOT try to start one.
4. Re-run and report `timeout -k 5 200 vendor/bin/phpunit tests/Bus/` — must stay green.
5. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — should still be CLEAN. The repo analyses `src` only, so your test file should not appear; say plainly that the suite is test-only.
6. FALSIFICATION EVIDENCE: for at least the `xadd` MAXLEN mapping and the `xpending` `message`-key stripping, demonstrate your assertion FAILS when the source behaviour is wrong. Do this in a scratch COPY of the logic, NOT by editing `src/` — you do not own it. Report the observed failure for each.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** A previous test in this repo used a registered stream wrapper and hung the process, crashing the session repeatedly. Never register a stream wrapper. Never write an unbounded loop or a blocking call. If a test cannot be bounded, do not write it.
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` — the tree has other agents' uncommitted work. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced).
- Redis wire keys are FROZEN, never renamed: stream `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, the reload channel, `tg:bus:strikes`.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. A table: method → predis args → phpredis args → reply shape returned → file:line. 2. The PHPUnit summary line. 3. Whether a live Redis was reachable, and the exact env var if you used one. 4. The `tests/Bus/` regression result. 5. phpstan result. 6. Your falsification evidence. 7. Any real source bug you found, quoted as file:line. No praise, no narrative.

I'll start by reading the source and the established test style.

Green, zero notices. Now live-redis reachability and regression/phpstan.

Falsification confirmed. Removing the scratch file and re-verifying.

**1. Argument/reply shape table** — all `LaravelRedisAdapter.php` line numbers; argv is what reaches `IlluminateConnection::command()`.

| method | predis argv | phpredis argv | reply returned | src |
|---|---|---|---|---|
| `xadd` (no options) | `[stream, fields, id]` | `[stream, id, fields]` | `string` id, `''` if non-string | :41 |
| `xadd` `maxlen=N` | `[stream, fields, id, 'MAXLEN','~',N]` | `[stream, id, fields, 'MAXLEN','~',N]` | same | :41 |
| `xpending` summary | `[stream, group]` | same | `array_values()`; phpredis `message` key stripped | :80 |
| `xpending` extended (start null) | `[stream, group, '-', end, count]` | same | positional `array` | :80 |
| `xpending` extended (end null) | `[stream, group, start, '+', count]` | same | positional `array` | :80 |
| `xautoclaim` | `[stream, group, consumer, (string)minIdle, start, 'COUNT', (string)count]` | identical | driver's OWN shape, unnormalised | :116 |
| `xrange` | `[stream, start, end, 'COUNT', (string)count]` | identical | verbatim, `[]` if non-array | :129 |
| `xdel` | `[stream, id1, id2, …]` (spread) | `[stream, [id1,id2,…]]` (one array) | `int`; `0` + **no command** on empty ids | :139 |
| `hdel` | `[key, f1, f2, …]` | identical | `int`; `0` + **no command** on no fields | :152 |
| `command` | `[...args]` verbatim | identical | `mixed` | :66 |

**2. PHPUnit summary**
`Tests: 34, Assertions: 42, Skipped: 6.` — OK (the 6 skips are the pre-existing live-redis tests; mine are 28 server-free tests). `php -l` clean on both files.

**3. Live Redis** — a server IS listening on 127.0.0.1:6379 but answers `NOAUTH Authentication required.`, and no `TELECLIENT_REDIS_TEST_PASSWORD` (or any redis var) is set in the environment. So the live path is not usable; the 6 tests skip. I did not start a server and did not guess credentials. The env var the file reads is `TELECLIENT_REDIS_TEST_HOST` / `_PORT` / `_PASSWORD` (`tests/Bus/LaravelRedisAdapterTest.php:126-131`).

**4. `tests/Bus/`** — `Tests: 86, Assertions: 215, Skipped: 6`, OK, exit 0. One earlier run showed a "Premature end of PHP process" in `ArrayRedisTest`; that was a concurrent agent mid-write on `tests/Support/ArrayRedis.php`, not reproducible on re-run.

**5. phpstan** — `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` exit 0, no output. The suite is **test-only**: `phpstan.neon.dist:6-7` analyses `src` only, so my new file is not in scope. (Two intermediate runs showed errors in `src/Teleframe/Bus/RedisConnectionContract.php` and `src/Laravel/Providers/TeleframeServiceProvider.php:223` — concurrent src edits by another agent; both resolved to clean without any change from me.)

**6. Falsification evidence** — scratch copy at `/tmp/codeg-acp/tf-falsify/MutantAdapter.php` (generated from the real file by `sed`, `src/` untouched), run through a throwaway PHPUnit harness since deleted:
- Mutation `$maxlen = 0;` → `test_mutant_xadd_maxlen_FAILS` FAILED: expected `…,'*','MAXLEN','~',1000`, got `…,'*'` — the `MAXLEN ~` clause absent.
- Mutation removing `unset($result['message'])` → `test_mutant_xpending_message_key_FAILS` FAILED: expected `[0=>4, 1=>'5-0']`, got `[0=>'note', 1=>4, 2=>'5-0']` — `message` retained and positional read shifted.
- The same two assertions against the real `LaravelRedisAdapter` passed. Neither assertion was weakened.

**7. Source bugs** — none found. `git status tests/` confirms my only addition is `tests/Bus/LaravelRedisAdapterStreamVerbsTest.php`; `tests/Bus/LaravelRedisAdapterTest.php` was not modified.
