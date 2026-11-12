You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: write a real regression guard for the RabbitMQ upload-job durability fix. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree already contains a LARGE amount of VERIFIED work. Do not redo, revert, or "improve" any of it. ===

Already done and passing (139 tests green in tests/Bus+Supervisor+Console, 543 in tests/Store, 232 in Notify, 361 in Laravel, phpstan level 5 clean, standalone-smoke exit 0 with 113 checks). The changes you are writing tests FOR are:

- `src/Teleframe/Store/Queue/AmqpUploadQueue.php`: `consume()` no longer acks in a `finally`. It acks after making a DURABLE disposition first. A new private `dispose(array $payload, Throwable $failure)` increments a `_attempts` stamp, attaches `_last_error` and `_last_error_class`, and republishes to `self::QUEUE` until `self::MAX_ATTEMPTS` (3), after which it publishes to the new `self::DEAD_QUEUE` (`'tstore.upload.dl'`) under `self::DEAD_ROUTING_KEY`. A new `publishTo(string $queueName, string $routingKey, string|array $message)` wraps the old `publish()` and adds a WALL-CLOCK-bounded retry (default budget 5s from `$this->config['publish_retry_budget_seconds']`, doubling sleep 100ms capped at 1s) that calls a new `reset()` to drop cached connection/channel/exchange/queue on failure. `queue()` now declares the DEAD queue up front as well as the main one, via `declareQueue()`. `brokerConfig()` gained `heartbeat`, `connect_timeout`, `read_timeout`, `write_timeout` defaults.
- `src/Teleframe/Store/StoreService.php`: in `putFromJob()`, the `@unlink($job->sourcePath)` was moved OUT of the `finally` (which still does `fclose($handle)`) to AFTER the upload returns. A failed upload now leaves the temp file on disk.

=== YOUR GOAL: prove those four properties, with NO broker running ===

You own EXACTLY ONE new file, which you create:
- `tests/Store/Queue/AmqpUploadQueueDurabilityTest.php`

You may NOT modify any other file — not the source, not any existing test. If a test cannot be written without a source change, report it as a blocker instead of editing.

=== WHAT TO PROVE (four cases) ===
1. A handler that THROWS does NOT ack the envelope, and the payload is re-published to `tstore.upload` carrying an incremented `_attempts` and a non-empty `_last_error`.
2. A handler that throws on the attempt that reaches `MAX_ATTEMPTS` routes the payload to `tstore.upload.dl` under the dead routing key — not back to the main queue.
3. A handler that SUCCEEDS acks the envelope and the payload is not re-published anywhere.
4. `StoreService::putFromJob()` leaves `sourcePath` on disk when the upload throws, and removes it when the upload succeeds.

=== THE HARD PART, AND THE HONEST CONSTRAINT ===
The real `AmqpUploadQueue` type-hints `\AMQPConnection`, `\AMQPChannel`, `\AMQPExchange`, `\AMQPQueue` and the constants `AMQP_DURABLE`, `AMQP_EX_TYPE_TOPIC`, `AMQP_NOPARAM` — all of which come from the PECL `ext-amqp` extension, which is NOT INSTALLED on this machine. The class therefore CANNOT be instantiated at all here; its constructor calls `assertLoaded()` which throws.

So for cases 1–3 you must decide, READ the code, and then CHOOSE one of these honest routes and SAY WHICH YOU CHOSE in your report:
(a) Define stub `AMQPConnection`/`AMQPChannel`/`AMQPExchange`/`AMQPQueue` classes and the missing constants in the test's own namespace/file ONLY IF that is safe and does not collide with anything (check: `grep -rn "class AMQPQueue" tests/ src/`). If `ext-amqp` is genuinely absent, PHP will use your definitions; if it is present, your class would collide — so guard with `if (! class_exists('AMQPQueue', false))` style conditional definition and skip the test when the real extension is loaded, saying so honestly.
(b) Skip cases 1–3 with `markTestSkipped` and a message naming exactly why.
Do NOT write a fake that pretends to cover the real class while actually testing nothing — that is the exact defect this whole exercise exists to remove. If you take route (a), the stubs must be real enough that `consume()` genuinely executes the ack/dispose/publishTo logic you are asserting on, and you must verify that by showing the assertions fail when the fix is reverted.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` passes.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Store/Queue/AmqpUploadQueueDurabilityTest.php` — report the FULL summary line (tests, assertions, failures, errors, skipped, warnings, notices, deprecations).
3. FALSIFICATION EVIDENCE, which is the whole point: for EACH of the four cases, demonstrate that your assertion FAILS if the production behaviour regresses. Do this in a scratch COPY or by temporarily reverting the single line in the source, running the test, observing the failure, then restoring the source EXACTLY. Run `git diff src/Teleframe/Store/Queue/AmqpUploadQueue.php src/Teleframe/Store/StoreService.php > /tmp/keep.patch` BEFORE you start, and `git checkout` is FORBIDDEN — restore from your own saved patch or by re-applying the edit by hand. Report the observed failure message for each case. If a case cannot be falsified, say so plainly; a case you cannot falsify is a case that proves nothing.
4. Re-run and report `timeout -k 5 200 vendor/bin/phpunit tests/Store/ReclaimDurabilityAttackTest.php` and `tests/Store/StoreServiceReclaimTest.php` — they must stay green. NOTE: `tests/Store/Queue/AmqpUploadQueueTest.php` SKIPS all 8 of its tests when `ext-amqp` is absent, so green there proves NOTHING about a broker; report that honestly rather than as evidence.
5. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — the repo analyses `src` only, so your test file should not appear. Report the result and say plainly that the suite is test-only.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout. Running `tests/Store/` as a whole once is fine and expected as a regression check.
- **A HANGING TEST IS WORSE THAN NO TEST.** An earlier version of a test here used a registered stream wrapper and hung the entire process, crashing the session three times. If any of your tests could block, do not write it. Never register a stream wrapper. Never write an unbounded loop. If a test cannot be bounded, do not write it.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash` — other work is in this tree and uncommitted. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced). `src/Laravel/**` may use regex.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- RabbitMQ queue names, exchange names and routing keys are FROZEN — never rename them.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide.
- Do NOT weaken an assertion to obtain green. A red test honestly reporting an unfixed bug is BETTER than a green test that proves nothing.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. Which route you took for cases 1–3 ((a) stubs or (b) skip) and why. 2. The PHPUnit summary line. 3. The falsification evidence for each of the four cases, with the observed failure message. 4. Regression re-run result lines. 5. phpstan result. 6. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the source and existing test files.

`php -m | grep amqp` matched — I need to verify whether ext-amqp is actually loaded.

ext-amqp **is** installed here (contradicting the brief's assumption). So namespace stubs would collide. Let me probe whether real subclassing of the ext-amqp classes is viable.

Broker is actually up, and none of the ext-amqp classes are final. Let me test whether real subclass fakes can be injected past the hard-coded `new \AMQPQueue` inside `publishTo()`.

Subclass fakes can't work — `publishTo()` hard-codes `new \AMQPQueue`/`new \AMQPExchange` internally, and a real `AMQPChannel` needs a real connection. Reading `StoreService` and existing test patterns next.

Broker is up and ext-amqp is loaded. Let me verify the real broker roundtrip works before writing the test.

Broker path works. Now reading `UploadJob::fromArray` to build a valid payload for case 4.

Now the falsification evidence. Mutating one line at a time, restoring from my byte-exact backups.

Case 2's first assertion caught it. Let me also prove the dead-letter *content* assertion bites, with a routing mutation.

That mutation passed — it should not have. Investigating before claiming anything.

My mutation was wrong, not the test: the DL queue is bound with the *same* routing key, so a message published to any other queue under that key also lands in the DL. Correct mutation — drop the dead-letter publish entirely.

Now case 3 (the over-correction) and case 4 (unlink back in `finally`).

Mutation didn't apply (assertion tripped) — that green run is void. Checking exact bytes.

All four falsified. Verifying the source tree is byte-identical to the pre-falsification patch, then the regression re-runs.

Leftover count is suspicious — my probe loop counts up to its own cap. Re-measuring honestly.

`get()` returns **null** (not `false`) when empty — my ad-hoc probe was wrong, not the test (`deadLetterBodies()` uses `! instanceof AMQPEnvelope`, which handles it). Re-verifying hygiene.

## Report

**1. Route for cases 1–3: (a)-equivalent — real `ext-amqp` against a real broker, gated. Not namespace stubs.**

The brief's premise is factually wrong on this machine, and it changes the answer:
- `ext-amqp` **is** installed (`/etc/php/8.3/cli/conf.d/20-amqp.ini` → `amqp.so`; `extension_loaded('amqp') === true`, `class_exists('AMQPQueue', false) === true`). So namespace stubs would be a **fatal redeclare**.
- Real subclass fakes don't work either: `AmqpUploadQueue` is `final`, and `publishTo()` hard-codes `new \AMQPQueue(...)` / `new \AMQPExchange(...)` internally, so there's no injection seam. I proved a subclass that skips the parent ctor dies with `AMQPChannelException: Stale reference to the channel object`, and one that calls the parent needs a real connection.
- A broker **is** listening on `127.0.0.1:5672` (guest/guest, loopback — `assertUsableIdentity()` allows it).

So I took the honest third option: the assertions execute the real `consume()`→`dispose()`→`publishTo()`→ack path against a real broker, and the file **skips with the exact reason** when ext-amqp or the broker is absent. Skips are never reported as passes; the class docblock says so explicitly. Case 4 needs no broker and runs unconditionally.

**2. Summary line:** `OK (4 tests, 27 assertions)` — 0 failures, 0 errors, 0 skipped, 0 warnings, 0 notices, 0 deprecations (`--display-all-issues`). Broker hygiene verified after the run: `tstore.upload ready=0`, `tstore.upload.dl ready=0`.

**3. Falsification evidence** (one line mutated at a time, restored from byte-exact backups; final `git diff` diffed **identical** to the pre-run `/tmp/keep.patch`):

| Case | Mutation | Observed failure |
|---|---|---|
| 1 | dispose call removed (pre-fix ack-in-`finally`) | `the failed job must be back on tstore.upload, not gone` — `Failed asserting that 0 is identical to 1.` |
| 2 | `$attempts >= MAX_ATTEMPTS` → `if (false)` | `a job at MAX_ATTEMPTS must not go back to tstore.upload` — `Failed asserting that 1 is identical to 0.` |
| 2c | dead-letter `publishTo()` deleted | `the job must be on tstore.upload.dl` — `Failed asserting that actual size 0 matches expected size 1.` |
| 3 | `dispose()` also called on success (over-correction) | `a delivered job is acked, not redelivered` — `Failed asserting that 2 is identical to 0.` |
| 4 | `@unlink()` moved back into the `finally` | `a failed upload must leave source_path on disk` — `Failed asserting that file "/tmp/.../tfdur-TltM5a" exists.` |

Case 3 is **not** falsifiable by reverting the durability fix (the old code acked on success too) — it pins the opposite regression, an over-correcting "republish everything", which is what the mutation above demonstrates. Stated plainly rather than claimed as fix-reversion coverage.

One mutation of mine was wrong and I discarded it: routing the dead payload to a differently-*named* queue still left it in the DL, because the DL queue is bound with the same routing key. That's a property of the topic binding, not a hole in the test; case 2c is the correct falsifier.

**4. Regressions:** `ReclaimDurabilityAttackTest` → `OK (22 tests, 118 assertions)`. `StoreServiceReclaimTest` → `OK (20 tests, 84 assertions)`. `tests/Store` whole dir → `OK, but some tests were skipped! Tests: 547, Assertions: 2291, Skipped: 1` (the 1 skip is the pre-existing `TELEFRAME_LIVE_AMQP` live gate).

`tests/Store/Queue/AmqpUploadQueueTest.php` → `Tests: 8, Assertions: 8, Skipped: 1` — **not** 8 skips as the brief predicted, because ext-amqp is loaded here. But 7 of its 8 tests only assert the loud-failure path against port 9999 plus pure `assertUsableIdentity` logic; the one that needs a live broker is the skipped gate. Treat it as weak coverage either way.

**5. phpstan:** `[OK] No errors` — `phpstan.neon.dist` has `paths: [src]`, so my test file is not analysed. That result says nothing about the test file; the suite is test-only.

**6. Blockers / notes:** none for the four cases. Constraints honoured: no `git add`/`commit`/`push`/`checkout`/`stash`; no source or existing-test edits (the two `M` files are the pre-existing verified work, byte-identical to how I found them); no `preg_*`; no stream wrappers, no unbounded loops (the DL drain is capped at 20, all AMQP I/O bounded by 1s connect / 2s read+write, whole file run behind `timeout -k 5`). No `docs/**`, `AGENTS.md`, `composer.json` or `config/**` touched. The one thing I could not deliver is broker-free execution of cases 1–3 — with `ext-amqp` present and no injection seam, that is not achievable without a source change, which is out of my file list.
