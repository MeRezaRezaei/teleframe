You are an L1 implementation agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE goal end to end: make a production `composer install` of this package actually contain and be able to RUN its own scheduler and broker drivers. You may spawn L2 subagents for independent slices, depth <= 5, but you must not widen beyond the files listed.

=== GOAL: a first-release host can install this package and actually serve a Temporal tick and use the AMQP queue ===

You own EXACTLY these two files and may write in NO other file:
- composer.json
- bin/teleframe-worker
Plus ONE new test file: `tests/Composer/ReleaseManifestTest.php`.

NOT YOURS (other agents own these RIGHT NOW; read if needed, never write): src/Laravel/Console/**, src/Teleframe/Bus/**, src/Laravel/TeleframeServiceProvider.php, src/Laravel/NotifyServiceProvider.php, src/Laravel/config/**, src/Teleframe/Store/**, src/Teleframe/Notify/**, src/Teleframe/Ingest/**, AGENTS.md, docs/**, and every other existing test file.

=== THE FOUR DEFECTS, with exact evidence from a completed audit ===

C1. **`temporal/sdk: ^2.19` is in `require-dev`, not `require`.** It is at `composer.json:59`, inside the `require-dev` block that opens at `composer.json:46`. The `require` block (`composer.json:25-43`) has no Temporal entry. Consequence: after the normal production install `composer install --no-dev`, temporal/sdk DOES NOT EXIST. Every Temporal code path is unreachable out of the box. Defensible for an optional library feature; INDEFENSIBLE for a first release that ships Temporal as the scheduler.
FIX: move `temporal/sdk` into `require` and remove it from `require-dev`. Keep the constraint string unless you have a concrete reason to widen it. If moving it creates a real platform conflict (e.g. it demands an ext the package does not already require), say so EXPLICITLY in your report with the exact composer error — do not silently leave it in require-dev.

C2. **`/bin` is in `archive.exclude`** at `composer.json:105`. The Packagist dist tarball therefore ships WITHOUT `bin/teleframe-worker`. A production host gets neither the SDK nor the worker entry point, so even a perfectly configured deployment cannot serve a single tick. FIX: remove `/bin` from `archive.exclude`. Then verify nothing under `bin/` is a development-only script that must not ship — if some script should stay out, exclude that SPECIFIC path instead of the whole directory, and list what you excluded and why.

C3. **`ext-amqp` is declared NOWHERE in composer.json** — not `require`, not `require-dev`, not even `suggest` (grep-confirmed absent). The RabbitMQ transport is the PECL `ext-amqp` EXCLUSIVELY: `php-amqplib/php-amqplib` is not a dependency at all, which is why the code calls `declareQueue`/`declareExchange`/`publish` rather than `queue_declare`/`basic_publish`. So a host gets ZERO install signal for a system extension the AMQP drivers hard-require. FIX: add `"ext-amqp": "Pecl AMQP — required by the tstore and notify RabbitMQ queue drivers"` to `suggest`, and an `amqp` entry in `extra` if the file already has an `extra` block. Do NOT move ext-amqp into `require` — that would make the whole package uninstallable for every host that does not want RabbitMQ, which is a worse first-release experience than a clear signal.

C4. **The worker's task queue default is a hardcoded string and there is NO env fallback anywhere.** `bin/teleframe-worker:300` reads:
    `$taskQueue = (string) ($options['task-queue'] ?? 'default');`
A grep for `getenv|$_ENV|$_SERVER|env(` across `bin/teleframe-worker` and `src/Teleframe/Store/Schedules/` returns ZERO hits. The consequence is the worst class of first-run bug, because it is completely silent:
  A host sets `TELEFRAME_APP_TEMPORAL_TASK_QUEUE=tstore` and runs the documented arm command, so `TemporalSchedulePublisher.php:116` resolves `$queue='tstore'` and `SdkTemporalScheduleClient.php:255` arms the schedule with `->withTaskQueue('tstore')`. The operator then runs the documented `php bin/teleframe-worker`, which polls `default`. `TemporalWorker::run()` at `:471-482` calls `$factory->run()` and blocks forever. No tick arrives, no error is raised, no retry, no log after the single startup line at `:509-514`. The status line still says `armed … recurring every …` and the worker prints `polling task queue 'default'` — both look healthy and neither is compared against the other. `--describe` (`TemporalWorker.php:489-532`) reports only the worker's own queue and never reads the server back.
FIX, in priority order:
  (a) Make the queue resolvable from an environment variable so ONE setting moves BOTH sides. Precedence MUST be: explicit `--task-queue` flag, THEN the env var, THEN `'default'`. Use `TELEFRAME_TEMPORAL_TASK_QUEUE` as the single operator-facing knob. Read it in a way that works under both phpredis-style and predis-style Laravel hosts — inspect how the rest of `bin/teleframe-worker` and the providers read config, and prefer the mechanism the package already uses so the two cannot disagree.
  (b) Make the mismatch VISIBLE even when still wrong. The worker already prints its polling queue at `:509-514`; the arm side prints a per-type status at `TemporalSchedulePublisher.php:139-147`. Make the worker's startup line state the queue in the SAME terms the arm side uses, so the two can be eyeballed against each other, and make a mismatch WARN LOUDLY at startup rather than proceeding silently.
  (c) Do NOT edit `src/Laravel/TeleframeServiceProvider.php:729` or `src/Laravel/NotifyServiceProvider.php:222` — other agents own them. Those two still hardcode `taskQueue: 'default'` for the tstore and notify schedules, while `AppServiceProvider.php:259` and `StoreBackupServiceProvider.php:442` read config keys. So an operator who sets all four env vars for uniformity still gets a split-brain. REPORT it precisely as file:line so the orchestrator can route it.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l bin/teleframe-worker` passes.
2. `composer validate --no-check-publish --no-check-lock` exits 0. If it fails for an unrelated reason, report the exact message rather than hiding it.
3. `tests/Composer/ReleaseManifestTest.php` (new, yours) asserts the release-manifest facts that just broke C1, C2, C3, by PARSING `composer.json`: temporal/sdk is in `require` and NOT in `require-dev`; `/bin` is NOT in `archive.exclude`; `ext-amqp` appears in `suggest`. A manifest regression MUST fail this test — that is its whole purpose. Read `tests/Composer/` if such a directory or a similar manifest test already exists and follow its style; do not duplicate an existing test.
4. The same new test also covers C4's task-queue precedence: extract the resolution into a testable seam IN `bin/teleframe-worker` if one does not already exist (a small pure function or a class in that same file is acceptable — do NOT create a new `src/` class, that would widen your file ownership), and assert flag-wins-over-env, env-wins-over-default, and default as the final fallback. Three cases, three assertions.
5. `timeout -k 5 200 vendor/bin/phpunit tests/Composer/ReleaseManifestTest.php` green. ONLY that file, ALWAYS behind a timeout.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, `composer update`, or a bare `vendor/bin/phpunit`. In particular DO NOT run `composer update` — `composer.lock` is gitignored in this repo and regenerating it is not your job. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. If a composer command needs the network, bound it hard and report exit 124 as a named failure rather than retrying.
- Do NOT `git add`, `git commit`, or `git push`. Other agents are working in this same tree RIGHT NOW.
- Do NOT touch `AGENTS.md`, `docs/**`, or any `config/**` or any file under `src/`.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
For C1..C4: FIXED / PARTIAL / BLOCKED with the file:line changed and the exact reason if not fully fixed. Then the exact `composer validate` result, the focused test result line, and the precise remaining half of C4 that you did NOT implement because it lives in files you do not own, quoted as file:line. No praise, no narrative.

I'll start by reading the files I own and the evidence.

## Objective
- Make production `composer install` include and run Temporal scheduler/worker and signal the optional PECL AMQP requirement.
- Modify only `composer.json`, `bin/teleframe-worker`, and new `tests/Composer/ReleaseManifestTest.php`; verify with focused commands.

## Important Details
- C1: move unchanged `"temporal/sdk": "^2.19"` from `require-dev` to `require`; report any platform conflict with exact Composer error.
- C2: remove `/bin` from `archive.exclude`; inspect all `bin/` scripts and exclude only genuinely development-only paths, listing each exclusion and reason.
- C3: add to `suggest`: `"ext-amqp": "Pecl AMQP — required by the tstore and notify RabbitMQ queue drivers"`; add an `amqp` entry to existing `extra` if applicable. Do not require `ext-amqp`.
- C4 queue precedence must be explicit `--task-queue` → `TELEFRAME_TEMPORAL_TASK_QUEUE` → `"default"`.
- Extract queue resolution through a pure function/classmethod in `bin/teleframe-worker`; do not create a `src/` class.
- Worker startup should identify the polling queue consistently with arm-side terminology and warn loudly on detected mismatch where possible.
- Do not edit provider files. Report unresolved hardcoded queue values at `src/Laravel/TeleframeServiceProvider.php:729` and `src/Laravel/NotifyServiceProvider.php:222`.
- New test must parse `composer.json` and assert: Temporal SDK in `require` but not `require-dev`; `/bin` absent from `archive.exclude`; `ext-amqp` in `suggest`; plus three queue-precedence assertions.
- Never run full tests, `composer verify`, `composer update`, or bare `vendor/bin/phpunit`. Every command must use `timeout -k 5 <secs> <cmd>`.
- Do not run `git add`, `git commit`, or `git push`; other agents are editing concurrently.
- Final report must label C1–C4 `FIXED` / `PARTIAL` / `BLOCKED`, include changed file:line references, exact `composer validate` result, focused PHPUnit result line, and the precise unowned C4 remainder.

## Work State
### Completed
- Began inspection of owned files.
- Confirmed current manifest has no Temporal entry in `require`; audit places `"temporal/sdk": "^2.19"` in `require-dev` at `composer.json:59`.
- Listed `/home/me/Documents/projects/teleframe/bin/`; it contains `teleframe-worker` plus numerous generation, proof, scan, and development scripts requiring classification before narrowing archive exclusions.
- Listed `/home/me/Documents/projects/teleframe/tests/`; no test file has been added.

### Active
- Need read the complete `composer.json`, `bin/teleframe-worker`, and existing Composer/manifest test style before editing.
- No code or manifest changes have been made yet.

### Blocked
- (none)

## Next Move
1. Read the complete owned files and comparable tests; inspect current `archive.exclude` entries and determine which `bin/` scripts, if any, require specific exclusions.
2. Implement the manifest and queue-resolution changes, then run only: PHP lint, `composer validate --no-check-publish --no-check-lock`, and `timeout -k 5 200 vendor/bin/phpunit tests/Composer/ReleaseManifestTest.php`.

## Relevant Files
- `/home/me/Documents/projects/teleframe/composer.json`: owns C1–C3 manifest fixes and archive configuration.
- `/home/me/Documents/projects/teleframe/bin/teleframe-worker`: owns queue environment fallback, precedence seam, startup visibility, and PHP lint target.
- `/home/me/Documents/projects/teleframe/tests/Composer/ReleaseManifestTest.php`: new focused manifest and queue-resolution regression test.
- `/home/me/Documents/projects/teleframe/tests/Composer/`: inspect for existing manifest-test conventions.
- `/home/me/Documents/projects/teleframe/bin/`: inspect scripts before removing the broad `/bin` archive exclusion.
- `/home/me/Documents/projects/teleframe/src/Laravel/TeleframeServiceProvider.php:729`: read-only; hardcoded `taskQueue: 'default'` must be reported.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php:222`: read-only; hardcoded `taskQueue: 'default'` must be reported.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
