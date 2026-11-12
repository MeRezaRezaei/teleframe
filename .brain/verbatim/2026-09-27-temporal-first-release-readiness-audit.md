You are auditing the PHP package at /home/me/Documents/projects/teleframe (Laravel + a raw MTProto engine) to find exactly what BLOCKS real first-release use of the TEMPORAL path. Do NOT write or edit any files. Read-only audit; report findings.

You own ONLY the Temporal surface. Investigate and report, with exact file paths and line numbers:
1. Is `temporal/sdk` (or `temporal/sdk-php`) a real dependency in composer.json — `require` or `require-dev`? If `require-dev`, Temporal cannot work in a host's production install. This is the single most important fact for a first release; state it plainly.
2. `src/Teleframe/Store/Schedules/` — the recurring schedule definitions (tstore, backup, notify). What is registered, on what cadence, and what task queue does each use?
3. `bin/teleframe-worker` — the worker entry point. Report: (a) how the task queue is resolved, and whether the default is hardcoded to the string `default`; (b) whether an env var fallback exists at all; (c) whether a host that arms a schedule on a NON-default task queue will silently never execute it, with the exact code path proving the silence. This is a known suspected first-run trap — verify it precisely and quote the lines.
4. `src/Teleframe/Store/Schedules/Worker/StoreSyncActivity.php` and siblings — do the activities actually invoke real service methods, or are they no-ops returning null/true?
5. Graceful degradation: what happens if Temporal server is unreachable at boot or during a tick? Does the worker die, spin, or log-and-continue? Is there any exponential backoff?
6. Workflow determinism / versioning: are there any workflow IDs, and is there a `WorkflowIdReusePolicy`? Re-running `arm` for an existing schedule — does it conflict or update?

HARD CONSTRAINTS (inherit these, they are absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). Never suggest adding regex in those paths. `src/Laravel/**` and `src/Schema/**` and `src/Bot/**` may use regex.
- Do NOT run the full test suite or `composer verify` in your terminal. Never start a Temporal dev server, docker, or any background process. If you need a test, only a single focused file ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Do not `git commit`, `git push`, or `git add` anything. Do not touch AGENTS.md.

Return a compact structured report:
- `WORKS`: genuinely functional, with file:line evidence.
- `TRAPS`: the concrete ways a first real deployment silently does nothing. For each: file:line, the user-visible symptom, and the minimal concrete fix. Rank by blast radius.
- `BROKEN`: anything wired but inert.
- `MISSING`: what a real Temporal-backed first release needs (the dependency placement question first).
Be specific and terse. No praise.

I'll start by orienting on the Temporal surface.

Finding 1 confirmed already. Now the schedules and worker.

Audit complete. Report below.

---

# TEMPORAL PATH — READ-ONLY AUDIT

## 1. The dependency fact (stated plainly)

**`temporal/sdk: ^2.19` is in `require-dev`, not `require`** — `composer.json:59`, inside the `require-dev` block that opens at `composer.json:46`. The `require` block (`composer.json:25-43`) has no Temporal entry.

Consequence for a real first release: after `composer install --no-dev` (the normal production install), **temporal/sdk does not exist**. Every Temporal code path in this package is therefore unreachable out of the box, and the package never silently pretends otherwise — it refuses by name. That refusal design is deliberate and is documented at `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php:326-330` and `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php:544-551`.

**This is defensible as a library decision and indefensible as a first-release decision.** For a release that ships Temporal as *the* scheduler, `temporal/sdk` belongs in `require` (or the Temporal surface must be an optional extra *plus* a host-added `composer require`, which is what the messages tell operators to do today). Nothing in `composer.json` declares an `extra` / suggest for it either — only `predis` is suggested (`composer.json:71-73`).

**Second, compounding fact: `/bin` is in `archive.exclude`** — `composer.json:105`. The Packagist dist tarball ships **without `bin/teleframe-worker`**. So a production host gets neither the SDK nor the worker entry point.

---

## WORKS

- **Activities invoke real service methods. No no-ops, no `return null`/`true`.**
  - `StorePruneActivity.php:97-104` → `$service->prune()` on a `StoreService` type-checked at `:117`.
  - `StoreSyncActivity.php:176-188` → `$this->store()->syncRegistry($buckets)`, type-checked `:293`.
  - `StoreBackupDumpActivity.php:73-90` → `$service->backup($this->target(), $queued)`, both seams type-checked `:77`, `:101`.
  - `CheckNoShowActivity.php:64-92` → `$watchdog->check()`, type-checked `:68`.
  - `RunAppCallActivity.php:63-100` → `$runtime->runCall($app, $call)`, type-checked `:80`.
  - Every seam is `instanceof`-guarded; a wrong binding throws naming the seam rather than reporting false success.

- **Refusing-by-default is real and load-bearing.** `ContainerResolver.php:88-100` throws on an unbound seam; `bin/teleframe-worker:363` defaults to `ContainerResolver::refusing()`. A no-flag worker fails every tick loudly. This is the correct posture and is the strongest part of the surface.

- **Workflow determinism split is correct.** All five workflows are thin generators that only `yield` an activity stub — no container lookup, no clock, no randomness: `StoreSyncWorkflow.php:46-54`, `StorePruneWorkflow.php:42-50`, `StoreBackupWorkflow.php:47-55`, `CheckNoShowWorkflow.php:36-44`, `AppRunCallWorkflow.php:42-53`. Container access lives in the activities, as it must.

- **Re-arming an existing schedule updates, it does not conflict.** `SdkTemporalScheduleClient.php:151-161` — `describe()` first, `NOT_FOUND` (code 5, `:185`) ⇒ `createSchedule()`, otherwise `$handle->update($schedule)`. The conflict token is deliberately not threaded (documented `:156-159`). One schedule per id, refreshed.

- **`WorkflowIdReusePolicy` exists and is the right value.** `SdkTemporalScheduleClient.php:257` — `IdReusePolicy::AllowDuplicate`, with `:250-253` explaining why the server default (`TERMINATE_IF_RUNNING`) would kill an overlapping run on every tick. Workflow id = schedule id (`:256`).

- **The workflow-type catalog is a real closed registry with a self-policing test.** `WorkflowTypeCatalog.php:219-227` (4 fixed types), `:121-134` (1 alias), `ACKNOWLEDGED_UNSERVED` is `[]` at `:169`. `TemporalWorker::register()` registers exactly those.

---

## TRAPS — ranked by blast radius

### T1. Task-queue mismatch = silent never-execute. CONFIRMED.
The suspected first-run trap is real.

- **Arm side** reads config for two of four seams:
  - `AppServiceProvider.php:259` → `taskQueue: (string) ($config->get('teleframe.app.schedules_task_queue') ?? 'default')`, key declared at `src/Laravel/config/app.php:73` (`TELEFRAME_APP_TEMPORAL_TASK_QUEUE`).
  - `StoreBackupServiceProvider.php:442` → `teleframe.store.backup.schedule.task_queue`, declared at `src/Laravel/config/store-backup.php:100` (`TELEFRAME_STORE_BACKUP_TEMPORAL_TASK_QUEUE`).
  - The other two hardcode the literal: `TeleframeServiceProvider.php:729` and `NotifyServiceProvider.php:222`, both `taskQueue: 'default'`.

- **Serve side** — `bin/teleframe-worker:300`:
  ```php
  $taskQueue = (string) ($options['task-queue'] ?? 'default');
  ```
  The default is the **hardcoded string `'default'`**.

- **(b) There is NO env-var fallback anywhere.** `grep` for `getenv|$_ENV|$_SERVER|env(` across `bin/teleframe-worker` and `src/Teleframe/Store/Schedules/` returns **zero hits**. The only way to move the worker off `default` is the `--task-queue` flag.

- **(c) The silence, precisely:** a host sets `TELEFRAME_APP_TEMPORAL_TASK_QUEUE=tstore`, runs `teleframe:app calls --install` → `TemporalSchedulePublisher.php:116` `$queue = (string) ($spec['task_queue'] ?? $this->taskQueue)` → `SdkTemporalScheduleClient.php:255` `->withTaskQueue($queue)`. The schedule is now on `tstore`. The operator then runs `php bin/teleframe-worker` (the documented command, `TemporalWorker.php:96`), which polls `default`. `TemporalWorker::run()` at `:471-482` calls `$factory->run()` and blocks forever. **No tick arrives, no error is raised, no retry, no log after the one startup line at `bin/teleframe-worker:509-514`.** The status line still says `armed … recurring every …`, and the worker prints `polling task queue 'default'` — both look healthy; neither is compared to the other. `--describe` (`TemporalWorker.php:489-532`) only reports the worker's own queue; it never reads the server back.

  - *User-visible symptom:* schedules armed, worker running, nothing ever executes, forever, with zero error output.
  - *Minimal fix:* add an env fallback at `bin/teleframe-worker:300` — `getenv('TELEFRAME_TEMPORAL_TASK_QUEUE') ?: ($options['task-queue'] ?? 'default')`. One line, no regex, no new config key. Second-best: hardcode `taskQueue: 'default'` in `AppServiceProvider.php:259` and `StoreBackupServiceProvider.php:442` too, so all four seams agree, and make the two `TELEFRAME_*_TEMPORAL_TASK_QUEUE` keys either read or deleted.

### T2. Production install has no SDK and no worker entry point.
`composer.json:59` (require-dev) + `composer.json:105` (`/bin` in `archive.exclude`). A host installing from dist has no `temporal/sdk` and no `bin/teleframe-worker` — so even a perfectly configured deployment cannot serve a tick. The only in-package supervision hint (`bin/teleframe-worker:80-81`, "the package's own `php artisan teleframe:supervise --process=…` **if you catalogued it**") is unimplemented: `SuperviseCommand.php` has no `teleframe-worker` process, and a tree-wide grep for `teleframe-worker` matches only the two worker classes' own docblocks.

- *Symptom:* green `armed …` status lines from the schedule side, nothing on the serve side, and the worker script is simply not on disk.
- *Fix:* move `temporal/sdk` to `require` (see MISSING), drop `/bin` from `archive.exclude`, and catalogue a `worker` process in `SuperviseCommand`.

### T3. `install()` is never called automatically.
Every arming point is a manual CLI flag — `TstoreCommand.php:451`, `TstoreCommand.php:693`, `NotifyCommand.php:227` (all gated on `--install`), `TemporalBackupScheduler.php:67`, `AppRuntime.php:230`. There is no boot-time or deploy-time hook. `NullSchedulePublisher::describe():74` states this correctly ("Setting a driver alone arms NOTHING"), but a first deployment that sets the env and restarts arms nothing and gets no error.

- *Fix:* call `install()` from a deploy/boot hook (`ServiceProvider::booted` or a documented `php artisan` step) — or at minimum print a boot-time warning when driver=`temporal` and nothing has been installed.

### T4. `TELEFRAME_*_TEMPORAL_TASK_QUEUE` are read by only 2 of 4 seams.
`app` and `backup` honour them; `tstore` and `notify` cannot (`TeleframeServiceProvider.php:729`, `NotifyServiceProvider.php:222` — both commented as intentional). An operator who sets all four env vars for uniformity gets a split-brain: two schedules on a custom queue, two on `default`, one worker.

---

## BROKEN (wired, inert)

- **No production supervision or process definition for the worker.** `SuperviseCommand.php` does not catalog it; nothing in `src/Laravel/**` references `TemporalWorker`. The bin script's own help text is the only wiring, and it is excluded from dist.
- **`WorkflowIdReusePolicy` is on the schedule action but the one-shot `startWorkflow()` path sets no workflow id or reuse policy** — `SdkTemporalScheduleClient.php:101-114`. Only reached when the host binds a non-recurring `TemporalScheduleClient`, so low blast radius, but it is a real gap: the one-shot path can start duplicate-id-conflicting runs with SDK defaults.
- **`tstore`/`notify` config keys `schedules_task_queue` / `schedules_namespace` do not exist** in any config file, while `NullSchedulePublisher::describe():71` names `teleframe.tstore.schedules_namespace` as a real key. Check: `config/teleframe.php:590` *does* declare `schedules_namespace`. That one is fine. The dead one is the task queue — no config key, hardcoded literal, and no `describe()` text claims it. Not broken; correctly documented. Dropping from this list.

---

## Graceful degradation (item 5)

**There is no project-level degradation policy, because there is no project-level connection handling — the code hands the socket to the SDK and stops.**

- **Boot with no SDK:** loud, exit 1. `bin/teleframe-worker:500-507` prints `TemporalWorker::sdkMissingMessage()` and exits 1. Schedule side refuses at resolve time (`TemporalClientResolver.php:98` → `SdkTemporalScheduleClient::sdkMissingMessage()`). **Good.**
- **Boot with an unreachable server:** `TemporalWorker::run()` at `:477` calls `WorkerFactory::create()` and `:481` `$factory->run()`. Both are the SDK's. Whether the worker dies, retries, or spins is **entirely the SDK's `WorkerFactory` policy** — this package contributes nothing, wraps nothing, and adds no supervision. `bin/teleframe-worker:537-542` catches a `Throwable` escaping `run()` and exits 1, so a *thrown* connection failure is loud; a *silently retrying* SDK loop is not visible to this package at all.
- **Exponential backoff: none in this package.** Retry is expressed only per-activity via `RetryOptions`:
  - `StorePruneActivity.php:79-85` — `withMaximumAttempts(1)`, "let the cadence be the retry".
  - `StoreSyncActivity.php:156-162` — `withMaximumAttempts(1)`.
  - `StoreBackupDumpActivity.php:60-63` — `withMaximumAttempts(1)`, no backoff coefficient set.
  - `CheckNoShowActivity.php:51-54` — `withMaximumAttempts(3)`, no backoff coefficient.
  - `RunAppCallActivity.php:50-53` — `withMaximumAttempts(3)`, no backoff coefficient.
  
  Three of five activities get **exactly one attempt**, so a single transient Telegram/DNS blip fails that tick outright. The two with 3 attempts use the SDK's default backoff (Temporal's `RetryOptions` default `initial_interval` 1s / `backoff_coefficient` 2.0 applies, but nothing here pins it, so an SDK bump could change it). **No `withBackoffCoefficient` call exists anywhere in the tree.**
- **Boot with a dead container:** refusing, exit-noise, per tick. `bin/teleframe-worker:516-522` prints the seam posture before polling. **Good.**

---

## MISSING (what a real Temporal-backed first release needs)

1. **`temporal/sdk` in `require`** — the single blocking item. Everything else in this list is unreachable without it. `composer.json:59` → `composer.json:25` block. (If keeping it optional is a hard product call, then the release must add it to `suggest` *and* ship a `composer require` install step, and — critically — stop presenting `armed … recurring` as a working configuration without it.)
2. **`/bin` removed from `archive.exclude`** — `composer.json:105`, or the worker entry point must move under `src/` and be invoked via `php artisan`.
3. **A task-queue source of truth** — one env var, read by the worker (`bin/teleframe-worker:300`) *and* all four provider wirings, replacing the two hardcoded `'default'` literals at `TeleframeServiceProvider.php:729` and `NotifyServiceProvider.php:222`. Today the queue is configured in two places and hardcoded in two, and nothing reconciles them.
4. **A cross-check that fails loudly** — `TemporalSchedulePublisher::install()` already knows `$queue` per schedule (`TemporalSchedulePublisher.php:116`) and already prints per-type worker verdicts (`:139-147`). The missing half: that status line should state the queue in the same word as the worker's startup line, so the two can be eyeballed against each other. Cheapest real fix, no new plumbing.
5. **A `teleframe:worker` artisan command** with `--bootstrap`/`--seam-file` passthrough, catalogued in `SuperviseCommand`, so a host never has to know the bin path exists.
6. **Explicit backoff** on the three single-attempt activities, or a documented decision that a failed tick waits for the next cadence. As shipped, a transient failure silently loses that period's backup/prune/sweep.
7. **`WorkflowIdReusePolicy` on the one-shot path** — `SdkTemporalScheduleClient.php:101-114`, for symmetry with the recurring path at `:257`.
