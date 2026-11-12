You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal: fix two silent notification defects where a message goes to the WRONG place, or gets POSTED TWICE, with no error anywhere. Depth <= 5 if you nest; do not widen past your file list.

=== READ THIS FIRST: the shared tree contains a LARGE amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
Last commit `b0d05c53` shipped the Redis/RabbitMQ/Temporal first-release fixes. Current verified state: phpstan level 5 CLEAN, standalone-smoke exit 0 (113 checks), tests/Config 52 green, tests/Bus+Console 158, tests/Store 547, tests/Notify 232, tests/Laravel 361, tests/Ingest 149, tests/Control 18, tests/Console 59. GitLab pipeline #314 is running against that commit.

=== DEFECT 1 (highest value): `NotificationJob::$target` is WRITE-ONLY. Every per-send override is silently ignored. ===
- Producers WRITE it: `src/Teleframe/Notify/PendingNotify.php:126-129` and `src/Teleframe/Notify/NotifyService.php:332-335`.
- It is serialised: `src/Teleframe/Notify/NotificationJob.php:62` (`toArray()`).
- Both drivers faithfully round-trip it on retry: `src/Teleframe/Notify/AmqpNotificationQueue.php:184`, `src/Teleframe/Notify/LaravelQueueNotificationQueue.php:188`.
- NO CONSUMER EVER READS IT. `NotifyService::handle()` reads only the topic-registry row: `src/Teleframe/Notify/NotifyService.php:222` and `:249`.
- SYMPTOM: a caller does `->to($chat, $threadId)` per-send; the notification silently lands in the registry's chat/topic instead. No exception, no log line.
- This is the SAME defect class commit `d88e970c` just fixed one layer down (forum-topic replies), so it is a known, real pattern in this codebase.
FIX: at `NotifyService.php:222` and `:249`, prefer the job's own target over the registry: `$job->target['chat'] ?? $def->chat()` and `$job->target['thread_id'] ?? $def->threadId()`. READ the surrounding code first — `target` may be named differently or nested; use the real field names, do not invent them. Preserve the existing fallback behaviour when `target` is absent or empty, so every currently-passing test keeps passing.

=== DEFECT 2: `random_id` is REGENERATED on every retry, discarding the one field that makes a retry idempotent. ===
`src/Teleframe/Notify/UserScopeTransport.php:239` and `:290` call `random_int(...)` INSIDE `sendMessage()`/`sendDocument()`. `RateLimitPolicy` rebuilds the transport per attempt (`src/Teleframe/Notify/RateLimitPolicy.php:157` -> `src/Teleframe/Notify/NotificationSender.php:124`), so a retry sends a NEW `random_id`. `random_id` is MTProto's dedup key, so a retry after an ambiguous failure (delivered, response lost) posts a DUPLICATE message.
FIX: derive `random_id` deterministically from something stable for the attempt-set (e.g. the job id), or memoise the wire array for the lifetime of one `sendWithReceipt()` call. Choose the approach that is fail-safe: if the same logical send is retried, the server MUST see the same `random_id`; two genuinely different sends MUST NOT collide. State which approach you took and why it cannot collide across distinct sends.

=== ALSO WORTH FIXING IF IT IS A ONE-LINER (do these only if they are genuinely one-liners; report the rest instead) ===
D3. The over-cap "defer to the operator" is a MESSAGE with no mechanism: `src/Teleframe/Notify/RateLimitPolicy.php:199-206` throws `NotifyException` telling the caller to defer, but nothing records a not-before time — `NotificationJob.php:55-66` has no such field, and the driver burns two more attempts into the DL queue. A minimal honest improvement is to put `not_before` on the wire so the failure is at least RECORDED and an operator can see the demanded time. Do not build a scheduler.
D4. Dead-lettering is silent: `src/Teleframe/Notify/NotificationJob.php:124` does `($logger ?? new NullLogger)->error(...)` and the drivers catch, dead-letter and delete (`AmqpNotificationQueue.php:130-141`), so with no logger bound (the package default is `NullLogger`) a parked job is invisible. At minimum, log the DL PARKING itself at `error` level.

=== YOUR FILES ===
You own: `src/Teleframe/Notify/NotifyService.php`, `src/Teleframe/Notify/UserScopeTransport.php`, `src/Teleframe/Notify/PendingNotify.php`, `src/Teleframe/Notify/NotificationJob.php`, `src/Teleframe/Notify/AmqpNotificationQueue.php`, `src/Teleframe/Notify/LaravelQueueNotificationQueue.php`, `src/Teleframe/Notify/RateLimitPolicy.php`.

NOT YOURS: `src/Teleframe/Notify/BotApiTransport.php` (a different transport, out of scope), `src/Laravel/**` (providers, config, console), `src/Core/**`, `src/Teleframe/Bus/**`, `src/Teleframe/Store/**`, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**`, and every existing test file. You may create ONE new test file: `tests/Notify/NotifyTargetAndIdempotencyTest.php`.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. `tests/Notify/NotifyTargetAndIdempotencyTest.php` proves, with a REAL dispatch (not a hand-written fake asserting the producer's own array — the existing `tests/Notify/PendingNotifyNotifyServiceTest.php:55,93,111,157` only asserts the producer side, which is why this defect survived): (a) a job whose `target` names a different chat than the registry lands in the JOB's chat, not the registry's; (b) the same for `thread_id`; (c) a job with NO `target` still falls back to the registry row, so nothing regresses; (d) two retries of the same logical send produce the SAME `random_id`; (e) two DIFFERENT sends produce DIFFERENT `random_id`s.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN.
4. `timeout -k 5 200 vendor/bin/phpunit tests/Notify/` green — report the FULL summary line (tests, assertions, failures, errors, skipped, warnings, notices, deprecations). Then re-run and report `tests/Store/Queue/ tests/Laravel/BackupQueueDriverTest.php` — must stay green.
5. FALSIFICATION, which is the point: for EACH of defect 1 and defect 2, demonstrate your assertion FAILS when the behaviour regresses. Revert your own edit temporarily, run, observe the failure, restore EXACTLY. Report the observed failure message for each. An assertion you cannot falsify proves nothing.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep in a loop. If a test cannot be bounded, do not write it. Tear down anything you start.
- Do NOT `git add`, `git commit`, or `git push` — the orchestrator commits. Do NOT `git checkout` or `git stash`. Do NOT touch `AGENTS.md`, `docs/**`, `composer.json`, or any `config/**`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Use `sscanf`, `str_*`, `explode`, `substr`. Never suggest regex there.
- Session strings and API credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green. A red test honestly reporting an unfixed bug is BETTER than a green test that proves nothing.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. The REAL field names and shapes you found for `target`. 2. For defect 1 and defect 2: FIXED / PARTIAL / BLOCKED with file:line. 3. Which of D3/D4 you did and which you did not, and why. 4. phpstan result. 5. Test result lines. 6. Falsification evidence per defect. 7. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by reading the relevant code.

Now the fixes. Defect 1 in `NotifyService::handle()`:

Now the two helpers:

Now defect 2 — deterministic `random_id` across retries:

Now the send paths:

Now `randomId()` and the reworked `dial()`:

Now the test file:

Now falsification. Defect 1 first:

Defect 2 falsification:

Both falsified. Now phpstan and the full required suites:

**1. `target` shape found** — `NotificationJob::$target` is `?array{chat?: int|string, thread_id?: int|null}` (NotificationJob.php:36), wire keys exactly `'chat'` / `'thread_id'` (flat, not nested); round-tripped by both drivers.

**2. Defects**
- **Defect 1 — FIXED.** `NotifyService.php:225` (`$chat`) and `NotifyService.php:256` (`thread_id`) now prefer the job's own target; helpers `targetChat()`/`targetThread()` at `NotifyService.php:311-333` treat absent/null/`''`/non-scalar chat and `0` thread as "not asked for", so the registry row stays the fallback. (Note: the line numbers in my brief — `:222`/`:249` — were correct for the pre-edit file.)
- **Defect 2 — FIXED.** `UserScopeTransport::randomId()` (new, `UserScopeTransport.php:340-372`) memoises the id per *wire fingerprint* (`md5(serialize($params))`) for `RANDOM_ID_WINDOW = 120`s; `dial()` (`UserScopeTransport.php:398`) clears the memo on a **delivered** send, so a retry after an ambiguous failure reuses the id while any distinct send (different peer/text/thread/media) has a different fingerprint and can never collide. I did not derive from job id: the transport never sees a job id — `NotificationSender` (not my file) hands it Bot-API params — so shape is the only identity available at that layer, and success-clears-memo + a bounded window is the fail-safe direction. New optional `?callable $now` ctor seam (BC: appended last).

**3. D3 / D4**
- **D4 — DONE** (`AmqpNotificationQueue.php`: optional `?LoggerInterface` ctor param, `error` log on DL parking in `redeliverOrDeadLetter()`). Only half the coverage: the *other* driver lives at `src/Laravel/Notify/LaravelQueueNotificationQueue.php` — **`src/Laravel/**` is NOT mine**, so its DL parking is still silent.
- **D3 — NOT DONE.** Not a one-liner, and it is blocked by ownership: the demanded time is raised inside `RateLimitPolicy` → surfaced by `NotificationSender::lastRateLimit()` — neither file is mine; and `handle()` cannot stamp `not_before` onto a job that is already on the wire, because the drivers re-publish the *original* job from the caught exception. It needs a coordinated job+driver+policy change.

**4. phpstan** — `src/Teleframe/Notify` (all 3 changed files): `[OK] No errors`. Full `phpstan.neon.dist` run: **3 errors, all in `src/Laravel/Console/DoctorCommand.php`** (lines 99, 201, 207) — a file another agent has uncommitted in this shared tree; pre-existing to my work, untouched by me.

**5. Tests**
- `tests/Notify/`: `OK (240 tests, 914 assertions)` — failures 0, errors 0, skipped 0, warnings 0, notices 0, deprecations 0.
- `tests/Store/Queue/ tests/Laravel/BackupQueueDriverTest.php`: `Tests: 34, Assertions: 90, Skipped: 1` — OK, failures 0, errors 0 (the 1 skip is pre-existing).
- `php -l` clean on all 4 files.

**6. Falsification (observed, then restored exactly — `git diff` verified)**
- Defect 1 reverted → 2 failures: `the job's own target.chat was ignored and the registry row won… Failed asserting that two arrays are identical. - 0 => -1001 / + 0 => '@ops'`; and `the job's own target.thread_id was ignored… Failed asserting that 2 is identical to 9.`
- Defect 2 reverted to `random_int` → 1 failure: `the retry carried a FRESH random_id… Failed asserting that 3602995985799068116 is identical to 2022226801975475841.`
- Bonus (kept green by design, and they *are* the collision guards): distinct-send, different-chat, and post-success-release cases.

**7. Not done** — D3 (ownership blocker above); D4's Laravel-queue half (`src/Laravel/**`, not mine). No commit, no `git add`, no config/docs touched.
