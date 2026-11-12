You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: prove the daemon actually DRAINS the update bus in its default mode, and that the bus state stays bounded. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===
Verified state: 139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks). The production code you are testing is ALREADY WRITTEN. Your job is TESTS ONLY.

What was changed:
- `src/Laravel/Console/DaemonCommand.php`: `buildDaemon()` now registers `onLoop(function () use ($daemon) { $this->reseatAccounts($daemon); $this->drainBusOnce(); })` — previously it was `onLoop(fn () => $this->reseatAccounts($daemon))` ONLY, so the default (non-`--ingest-only`) mode never consumed the bus at all. New `private ?IngestConsumer $busDrain = null` memoizes the consumer. New `drainBusOnce()` calls `ensureGroup()` then `consumeOnce()`, logs `[bus] drained N entries (M forwarded)` when N > 0, and CONTAINS failures in a try/catch that warns `[bus] drain failed: ...` so a drain error can never take the polling daemon down. New `buildBusDrain()` constructs the consumer with the same `$routed` handler-sink wiring `runIngestLoop()` uses. The false class docblock ("after each account tick, a consumeOnce() pass drains the Redis stream") was corrected to "on each rotation".
- `src/Teleframe/Bus/IngestConsumer.php`: new public `ensureGroup(): bool` issuing `XGROUP CREATE tg:stream:updates teleclient 0 MKSTREAM` and treating `BUSYGROUP` as success. `clearStrike()` now calls `hdel(STRIKES_KEY, $entryId)` instead of `hset(..., '0')`, so the strikes hash no longer gains a permanent field per successful entry. New `DL_MAXLEN = 10_000`. All three `xadd` sites now pass `['maxlen' => ...]`.
- `src/Teleframe/Bus/RedisStreamSink.php`: new `DEFAULT_MAXLEN = 50_000`, passed as `['maxlen' => $this->maxlen]` on every append.
- `src/Laravel/Console/IngestCommand.php`: `handle()` now calls `$consumer->ensureGroup()` before the first batch.

=== YOUR GOAL: prove these four properties ===

You own EXACTLY ONE new test file, which you create:
- `tests/Bus/BusProductionDrainTest.php`

You may NOT modify any other file — not the source, not any existing test. `tests/Support/ArrayRedis.php` already implements everything you need, including `public array $groups`, `command('xgroup', ...)`, `hdel`, `xpending`, `xautoclaim`, `xrange`, `xdel`, an `xadd` that honours `'maxlen'`, and a `streamEntries()` helper. READ IT FIRST. If it genuinely lacks something you need, report that as a blocker instead of editing it.

=== WHAT TO PROVE ===
1. **`ensureGroup()` is idempotent and BUSYGROUP-tolerant**: first call returns true and creates group `teleclient` on stream `tg:stream:updates`; a second call also returns true (it must NOT throw or return false). This is the exact defect that made the documented separate-process deployment die with `NOGROUP` against a fresh Redis.
2. **A daemon-mode rotation actually drains the bus.** This is the highest-value assertion in the file: seed N entries on the stream, run the daemon path far enough to complete at least ONE rotation, and assert the entries were CONSUMED (the group's pending list drained / the entries are no longer un-consumed) — not merely that the daemon started. Read `tests/Control/DaemonLiveReseatTest.php` and `tests/Control/DaemonAutoRegistrationTest.php` for the existing daemon harness and REUSE it. Be honest in your report if the harness makes a true end-to-end rotation impractical in a unit test; in that case assert the strongest thing that IS practical and say exactly what you could not assert.
3. **The strikes hash does not grow on success**: after K successful consumes, `tg:bus:strikes` must have ZERO fields (or must not exist). Previously `clearStrike()` wrote a `'0'` field per entry forever. Read `ArrayRedis` for how to inspect the hash.
4. **The strikes hash stays bounded and the stream is bounded**: append well past `RedisStreamSink::DEFAULT_MAXLEN` and assert the stream length stays at/below the bound; and assert that a run of successes never grows the strikes hash.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l tests/Bus/BusProductionDrainTest.php` passes.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Bus/BusProductionDrainTest.php` — report the FULL summary line (tests, assertions, failures, errors, skipped, warnings, notices, deprecations).
3. Re-run and report `timeout -k 5 200 vendor/bin/phpunit tests/Bus/ tests/Console/` — must stay green.
4. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — should still be CLEAN. The repo analyses `src` only, so your test file should not appear; say plainly that the suite is test-only.
5. FALSIFICATION EVIDENCE, which is the point: for EACH of the four properties, demonstrate your assertion FAILS if the production behaviour regresses. Do NOT edit `src/` — you do not own it. Instead build a scratch subclass or a scratch copy of the relevant logic in your test file's own namespace, or comment out the production call TEMPORARILY and restore it EXACTLY. If you cannot falsify a property, say so plainly — a property you cannot falsify proves nothing.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** A previous test here used a registered stream wrapper and hung the process, crashing the session three separate times before it was deleted. Never register a stream wrapper. Never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it. Pay particular attention to the daemon harness: if it starts a background worker or a signal handler, make sure your test tears it down.
- Do NOT `git add`, `git commit`, `git push`, `git checkout`, or `git stash` — the tree has other agents' uncommitted work. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced). `src/Laravel/**` may use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value. Tests must pass with NO credentials present.
- Redis wire keys are FROZEN, never renamed: `tg:stream:updates`, group `teleclient`, `tg:bus:routes`, `tg:stream:dead-letter`, `tg:bus:strikes`, the reload channel.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. For each of the four properties: PROVEN / PARTIAL / BLOCKED, with the file:line of the assertion. 2. The PHPUnit summary line. 3. The regression re-run result. 4. phpstan result. 5. Your falsification evidence per property. 6. Anything you could not assert and the exact reason. No praise, no narrative.

I'll start by reading the production code and existing harness.

Now I'll write the test file.

Now falsification: temporarily regress each production behaviour, run the test, restore exactly.

All four properties falsified. Restoring `src/` exactly.

## 1. Properties

| # | Property | Verdict | Assertion |
|---|---|---|---|
| 1 | `ensureGroup()` idempotent + BUSYGROUP-tolerant | **PROVEN** | `tests/Bus/BusProductionDrainTest.php:156` (second call returns true), `:141` (group `teleclient` created on `tg:stream:updates`), `:160` (third call) |
| 2 | Daemon-mode rotation drains the bus | **PROVEN** (end-to-end) | `:220` (`[bus] drained 3 entries (3 forwarded)` on the command's own output), `:224` (3 entries forwarded onto the route target), `:229` (group pending total 0), `:234` (group armed on a Redis that had none), `:240` (a second drain re-delivers nothing) |
| 3 | Successes never grow the strikes hash | **PROVEN** | `:335` (`hgetall(tg:bus:strikes) === []` after 25 successful consumes), `:341` (key holds no field at all), `:467` (peak field count stays 0 across 12 cycles / 108 entries) |
| 4 | Stream + DL bounded | **PROVEN** | `:402`/`:408` (50_050 appends → stream holds exactly `DEFAULT_MAXLEN`), `:437`/`:444` (10_050 poison entries → DL holds exactly 10_000) |

Property 2 is genuinely end-to-end, not a proxy: the test builds the **production** `DaemonCommand::buildDaemon()`, calls the **production** `onLoop` closure, and runs `Daemon::run()`. Because `buildBusDrain()` uses `new LaravelRedisAdapter(Redis::connection())` (not the container-bound `RedisConnectionContract` seam that `busAdapter()` uses for worker sinks), I swapped the `Redis` facade for a manager whose connection is a non-predis `Illuminate\Redis\Connections\Connection` that routes every primitive to the same `ArrayRedis` double (`BusFakeRedisManager`/`BusArrayRedisConnection`, file-local). Without that swap the drain would attempt a live TCP connect and be swallowed by `drainBusOnce()`'s containment — the assertion would have been vacuously green. Bounded: the worker stops the daemon from inside its own first tick, so exactly **one** rotation executes (asserted at `:216`) and `run()` returns 0. No stream wrapper, no polling loop, no background process; pcntl handlers installed by `Daemon::run()` are reset in `tearDown` (`:99`).

## 2. PHPUnit summary line
```
Tests: 8, Assertions: 40, Failures: 0, Errors: 0, Skipped: 0, Warnings: 0, Notices: 0, Deprecations: 0   (OK)
```

## 3. Regression re-run
`tests/Bus/ tests/Console/` → `Tests: 158, Assertions: 543, Skipped: 6` — OK, green. Also ran `tests/Control/` (the daemon harness my test shares) → `OK (18 tests, 104 assertions)` — the signal-handler teardown does not leak.

## 4. phpstan
`[OK] No errors`. The suite is **test-only**; `phpstan.neon.dist` analyses `src` only, so my file is not in its scope (it is also not a `src/**` file, so the zero-regex rule does not apply — and it uses no regex anyway).

## 5. Falsification evidence

All four were falsified by temporarily regressing production code, then restoring byte-exactly (MD5 of all three `src/` files re-verified identical to the pre-falsification values; `git diff --stat` unchanged).

| Property | Regression applied | Result |
|---|---|---|
| 1 | deleted the `BUSYGROUP` branch from `ensureGroup()` | `test_ensure_group_...` **FAILED** — "a pre-existing group (BUSYGROUP) must report true… Failed asserting that false is true" at `:156` |
| 2 | removed `$this->drainBusOnce();` from the `onLoop` closure in `buildDaemon()` | `test_a_default_mode_daemon_rotation_actually_drains_the_bus` **FAILED** — output empty, no drain line, at `:220` |
| 3 | reverted `clearStrike()` to `hset($entryId, '0')` | **FAILED** — `test_successful_consumes_...` (25 `'0'` fields in the diff, `:335`) and `test_a_long_run_of_successes_...` (peak 108 ≠ 0, `:467`) |
| 4a | `RedisStreamSink::handle()` appending with no `maxlen` | **FAILED** — 50_050 entries, expected 50_000, `:402` |
| 4b | `IngestConsumer::deadLetter()` appending with no `maxlen` | **FAILED** — 10_050 entries, expected 10_000, `:437` |

Two additional **permanent** in-file falsifiers (scratch logic in the test namespace, no `src/` edit) so the discrimination stays visible after the fact:
- `test_a_rotation_without_the_drain_hook_leaves_the_entries_unconsumed` (`:250`) builds a `Daemon` with the pre-fix wiring (`onLoop` = reseat only) and asserts nothing was forwarded, nothing pending, no group created.
- `test_the_legacy_zero_placeholder_clear_strike_would_grow_the_hash` (`:355`) replays the literal old `clearStrike()` against the same key/ids and shows the 25 permanent fields the production assertion forbids.

## 6. What I could not assert

- **`teleframe:ingest`'s own `ensureGroup()` call site** (`IngestCommand::handle()`) is **not** asserted here. It belongs to `tests/Console/IngestCommandTest.php:48`, which already owns it and is not my file. What I assert is the *invariant* that call site depends on (`IngestConsumer::ensureGroup()` being idempotent), which is where the fix actually lives.
- **Real Redis behaviour of the `~` (approximate) trim.** `ArrayRedis::trim()` models it by cutting exactly, so my bound assertions are `assertCount($bound, …)` — they prove the append *passes* a bound, not how many entries a real server overshoots by. The `<=` companion assertions are the real-server-safe form. A live-Redis check of `MAXLEN ~` is out of reach in a unit test and belongs to the opt-in live gate.
- **The default (non-routed) ingest half of the drain.** The rotation test installs a bus route so the drain takes the forwarding branch; that keeps the assertion about the drain and out of the Postgres/mirror path. The unrouted branch (`Teleclient::ingest` / mirror ingester) is covered in `tests/Bus/IngestConsumerTest.php` and was not re-litigated here. The rotation still proves the *plumbing* — group creation, `XREADGROUP`, entry decode, `XACK`, the memoized consumer, the log line — which is exactly what the defect was.
- **Non-daemon production wiring of `buildBusDrain()`'s handler-sink seam.** `handlerSink()` resolved successfully under Testbench and dispatched into an empty registry (a no-op returning `null`), so the routed `onRouted` closure ran without throwing. I did not assert a handler was actually invoked; that is `HandlerSink`/`UpdateDispatcher` territory.
- **`ArrayRedis` needed nothing.** It had every primitive I required, including the private-but-observable `groups` map and the `xpending` total row. No blocker to report, and I edited no file other than the one I own.
