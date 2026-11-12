Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; the pipeline is created automatically; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, and SHORT focused suites. Do NOT commit. Do NOT push.

## THE DEFECT — this is the highest-pain unblocked gap in the project, and it is a false success
The package now ships a real `RecurringScheduleClient` (`SdkTemporalScheduleClient`) and wires `temporal` as a driver on three seams. **There is no worker.**

- `src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php:254` — `StartWorkflowAction::new($activity)->withTaskQueue($taskQueue)`. The **workflow type is a raw string**.
- The three producers of those strings: `src/Teleframe/App/AppCallSpec.php:56` → `'telegram.app.run-call {app} {call}'`; `src/Teleframe/Store/Backup/BackupScheduleSpec.php:56` and `:62`; `src/Teleframe/Notify/NotifyCommand.php:230`.
- `grep -rln "WorkerFactory|registerWorkflowTypes|addWorkflow|@WorkflowInterface|@ActivityInterface" src/` → **ZERO files.** No worker bootstrap, no `#[WorkflowInterface]`, no `#[ActivityInterface]`, no `bin/` entry point.

So a host that sets `TELEFRAME_STORE_BACKUP_SCHEDULES=temporal` (or the app/notify equivalents) and installs `temporal/sdk` gets a real server-side schedule whose **every tick starts a workflow type nothing implements**. `TemporalSchedulePublisher::armedStatus()` returns `"armed %s recurring every %ds"` and `describe()` reports the armed count as a success. Nothing in the code, the CHANGELOG, or the docs discloses the missing worker.

**Why this is urgent and is not a nit:** before commit `729452d1` the driver could only throw — a LOUD, NAMED `RuntimeException` telling the operator to bind a client. That fix replaced a loud honest failure with a silent false success. This project has spent this entire cycle removing false greens, and this is the same shape one level up: a class that exists, a config key that is read, a test that constructs the object, and a capability that is unreachable. **Do not make it worse by arming more seams into it — another agent is working on that seam; you own the worker side and the disclosure.**

## The goal
1. **Ship the worker.** A `bin/teleframe-worker`-style entry point (or a console command — the repo's 17 commands are one class per file under `src/Laravel/Console/`, and `teleframe:supervise` already exists as the package-owned process supervisor from Cycle 20) that builds a Temporal `WorkerFactory`, registers the workflow/activity types the three producers emit, and can be run by a host. `temporal/sdk` is **require-DEV only** and deliberately so — the dependency surface stays tiny — so the worker must be reachable behind `class_exists` guards and must fail LOUDLY and by name when the SDK is absent, never silently.
2. **Make the workflow type strings real.** The three activities map to real work that already exists in the package: the app-call path (`AppRuntime::runCall`), the backup dump (`teleframe:tstore backup` — find the service behind `TstoreCommand`/`BackupSupport`), and the no-show check (`teleclient.notify.check-no-show` / `teleframe.notify.check-no-show`). Register each behind a workflow/activity so the string stops being a fiction. Where an activity needs a Laravel container (a client, a scope, a config), resolve it the way the rest of the package does — lazily, never at construction.
3. **Disclose the residual truth.** Whatever a worker cannot honestly cover must be visible, not implied. If a host can arm a schedule for a workflow type the package does not serve, `install()` and `describe()` must say so — the failure mode to avoid is a green `armed` line. Extend the `SdkTemporalScheduleClient` / `TemporalSchedulePublisher` status text to state, per armed schedule, whether a worker in this package serves that type.
4. **Keep every existing property.** Idempotent upsert by schedule id, the cadence honoured as a real `IntervalSpec`, `interval_seconds <= 0` refused, `null` still the shipped default, unknown driver throws, nothing dials or resolves at construction, `bin/standalone-smoke.php` still exits 0 with no container.
5. **Do not touch** `src/Teleframe/Store/Schedules/TemporalClientResolver.php`, `SdkTemporalScheduleClient.php` constructor, `src/Teleframe/App/AppCallSpec.php`, `BackupScheduleSpec.php`, `NotifyCommand.php`, or `src/Laravel/Providers/` — other agents own those. You MAY extend `TemporalSchedulePublisher`'s status text and add new files.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you add.
2. SHORT focused suites green for what you touched. The worker must be testable with the SDK ABSENT (that is the default here) — prove it constructs and refuses by name, with no container and no server.
3. `vendor/bin/phpstan analyse --level=5` on your new paths → `[OK] No errors`.
4. `grep -rn 'preg_' src/` on your new files → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. **Falsify, and report counts**: break the worker's type registration and confirm a test fails; remove the disclosure text and confirm a test fails. A disclosure nothing checks is a comment.
7. **Prove the honesty property specifically**: construct the publisher over a schedule for a workflow type the package does NOT serve, and show the status says so. That is the test that would have caught this defect.

## Honest limits to record
No live Telegram run exists. No live Temporal server exists — the worker cannot be proven end-to-end here, only that it registers the right types and refuses correctly when the SDK is missing. Say so plainly rather than implying the recurring job now works.

Report concisely: what the worker registers, the entry point, the disclosure wording, the falsification counts, the honesty-property test result, and exactly what remains unproven.

I'll start by reading AGENTS.md and orienting on the existing schedule/worker surface.

Good picture now. Let me probe the SDK's dynamic workflow-type registration path, which is the crux.

I have the full SDK picture. Key finding: PHP attributes are lazily resolved, so `#[WorkflowInterface]`/`#[ActivityInterface]` classes load fine with the SDK absent. Let me check the smoke harness shape, then write.

Design is clear. Writing the worker core now.

Now the three workflow classes and their activities.

That's the not-yet-written worker. Continuing.

Now the activities. These need a container seam that resolves lazily.

Now the worker itself — the class that must refuse loudly when the SDK is absent.

I introduced a bug — one prototype reused for every type name. Fixing.

Now let me verify registration works against the real SDK, before writing the entry point.

Registration works against the real SDK. Now the `bin/teleframe-worker` entry point.

Entry point works. Now the disclosure in `TemporalSchedulePublisher` — I may extend its status text but not its constructor's existing params.

Now add the `disclosure()` method and the catalog, plus a describe() footer.

I left the old body orphaned. Let me replace lines 178-197 cleanly.

Now record `armedTypes` in `install()`.

Now add a footer to `describe()` itself, covering the not-yet-armed case.

The existing test pins "describe() must never say `tstore`" (this class is bound at three seams). My footer leaked a literal type string. Keeping that property:

Green. Now the tests — including the honesty-property test that would have caught this defect.

The message says "every tick of this schedule will fail" — my assertion string was wrong. Fixing the assertion to match the real wording.

Now the worker registration test — proving against the real SDK readers, and proving the SDK-absent refusal.

The pint auto-formatter added imports but dropped `RunAppCallActivity`. Let me fix the import and the AppDefinition construction.

Six failures, and two are real design gaps. The important one: with the SDK installed I cannot exercise the absent path. The repo's precedent (`TemporalClientResolver::$sdkFactory`) is an injectable seam — let me mirror it.

Now add the `sdkAvailable()` instance method and route the guards through it.

Now fix the test expectations that were wrong (not the code) and rewrite the two SDK-absent tests to use the seam.

My assertion string is a paraphrase of the actual text ("will tick into a type nothing implements"). Fixing the assertion, not the code.

All 25 green. Now add the worker to the standalone-smoke gate and its phpunit mirror, plus a supervisor process entry.

Now let me add the worker checks to the smoke gate, right after the publisher check.

Smoke exits 0 with the new checks green. Now the phpunit mirror of the smoke gate.

Now the falsification step — the requirement that a disclosure nothing checks is just a comment.

Falsification 1 caught: 2 tests fail. Now falsify the disclosure text.

Falsification 2 caught: 2 tests fail. Now falsify the app-call dynamic registration — the subtlest part.

The file is untracked so `git checkout` couldn't restore it. Let me fix it manually.

Fully restored, 473 Store tests green. Now the falsification of the honest refusal in the entry point, plus phpstan and preg checks.

phpstan caught a real bug I introduced: the `use` says `Temporal\Worker\WorkerFactory` but the real class is `Temporal\WorkerFactory`. `run()` would have fataled.

Now the second error — `is_object()` is dead per the phpdoc, but the check is real defence. The phpdoc is the wrong part.

phpstan clean. Let me verify the FQN fix didn't just satisfy phpstan — the `run()` path must actually work.

My changes are isolated to 4 edits + 4 new files. Now the CHANGELOG disclosure (the task notes nothing currently discloses this).

Now let me verify the honesty property end-to-end, exactly as the task specifies it.

The per-type block has a redundant `worker: ` prefix. Let me split the catalog into a bare verdict plus the prefixed form.

Now the full gate sweep. Let me run everything the definition of done asks for.

Let me check a fourth producer another agent added — `StoreMaintenanceScheduleSpec`.

Confirmed: another agent added a **fourth** producer (`StoreMaintenanceScheduleSpec` → `teleframe:tstore prune` / `teleframe:tstore sync`) that nothing serves. My disclosure now catches it. Let me make that a pinned, documented fact rather than a surprise.

Now fold the reason into the verdict.

Now the test that enumerates producers from source — the pin that makes a fifth producer impossible to ship unnoticed.

My literal parser truncated at the first `.`. Fixing it to take the first single-quoted run.

The test caught a real defect I nearly shipped — two producers emit **different** strings. Let me confirm.

Confirmed a real pre-existing drift: the notify seam arms `teleframe.notify.check-no-show`, the backup seam arms `teleclient.notify.check-no-show` — same work, two strings, and NotifyCommand's own docblock contradicts its code. I must serve **both**.

Now register the alias in the worker, and fold it into `servedTypes()`.

Now fix the test's literal normalization (trailing space + family detection).

The counts are right — the alias is a third fixed type now. Updating those two assertions and adding an explicit alias test.

All 22 green. Let me update the now-stale doc comments and re-run the whole gate set.

Smoke now fails — the mirror assertion has stale counts. Let me see.

The smoke check asserts the pre-alias count of 3. Updating it, and the phpunit mirror with it.

Two failures plus a fatal in another agent's in-flight file. Let me isolate mine.

Both failures and the fatal are in another agent's untracked/concurrent files. Let me prove they're independent of my slice.

Confirmed: another agent is mid-edit on `Store/ReclaimOutcome|RemoteTierContract|StoreService|TelegramTier` — zero schedule/worker references. Let me run my lane clean.

Now let me re-run the falsification counts on the final code, since I changed the catalog since.

All four falsifications fire and the code is restored green. Final gate confirmation.

Done. Nothing committed, nothing pushed, as instructed.

## What ships

**Entry point:** `bin/teleframe-worker` (`--describe`, `--app=x --call=y`, `--task-queue=`, `--help`). I chose `bin/` over an artisan command to avoid touching a provider — `ProcessCatalog::SHIPPED` is also off-limits, since `SupervisorTest.php:205` pins its exact name list. So `teleframe:supervise` cannot yet launch this; a host supervises it as a plain process.

**`TemporalWorker`** registers, verified against the real SDK's own `WorkflowReader`/`ActivityReader` on a real `Worker`:

| workflow type | handler | real work |
|---|---|---|
| `teleframe:tstore backup` | `StoreBackupWorkflow` | `StoreBackupDumpActivity` → `DatabaseBackupService::backup()` |
| `teleclient.notify.check-no-show` | `CheckNoShowWorkflow` | `CheckNoShowActivity` → `NoShowWatchdog::check()` |
| `teleframe.notify.check-no-show` | same class, **alias** | same activity |
| `telegram.app.run-call {app} {call}` | `AppRunCallWorkflow` | `RunAppCallActivity` → `AppRuntime::runCall()` |

The app-call type embeds both names, so it is registered **one prototype per declared pair** (`--app/--call`); no wildcard. `temporal/sdk` stays require-DEV: no SDK class in any signature, and `register()`/`run()` refuse naming `composer require temporal/sdk` + the entry point.

**Disclosure wording** (per armed schedule, in `install()` and repeated in `describe()`):
> `worker: NOT SERVED by any worker in this package — php bin/teleframe-worker implements no workflow type acme.weekly-report, so every tick of this schedule will fail to start a workflow. Serve it from your own worker, or do not arm it.`

Known gaps get a `KNOWN GAP:` clause with their reason; served types read `served by this package — run php bin/teleframe-worker (registers workflow type …)`.

## Two real defects the tests found

1. **`NotifyCommand.php:230` emits `teleframe.notify.check-no-show`; `BackupScheduleSpec.php:62` emits `teleclient.notify.check-no-show`** — same work, two strings, and NotifyCommand's own docblock (line 46) contradicts its code. I nearly shipped a worker serving only the first, leaving the notify seam dead. Both are now served, drift recorded on `WorkflowTypeCatalog::CHECK_NO_SHOW_ALIAS` rather than settled (both producers are other slices').
2. **A fourth producer exists**: `StoreMaintenanceScheduleSpec` arms `teleframe:tstore prune` / `teleframe:tstore sync`, which nothing serves. Left deliberately uncovered — that work belongs to the seam you said another agent owns — and listed in `ACKNOWLEDGED_UNSERVED` with a reason, so the disclosure reports it as a known gap instead of it being invisible.

I also found and fixed a bug of my own: `use Temporal\Worker\WorkerFactory` (wrong FQN; the class is `Temporal\WorkerFactory`) — `run()` would have fataled. phpstan caught it.

## Falsification counts (code restored green after each)

| break | tests that fail |
|---|---|
| retype a fixed workflow type | **3** |
| drop the no-show alias | **5** |
| delete the disclosure from `install()` | **2** |
| un-acknowledge a known-gap producer | **2** |

## Gates

- `php -l`: clean. `phpstan --level=5` on `src/Teleframe/Store/Schedules/`: `[OK] No errors`. `grep preg_`: no hits. `bin/standalone-smoke.php`: **exit 0** (2 new checks, mirrored in `tests/Standalone/PlainPhpLoadTest.php`).
- Focused suites: **395 tests, 1396 assertions, OK** (Store schedules/worker, Standalone, Laravel backup publisher, App, Notify, Concerns). `pint --test`: passed.
- **Honesty property, shown directly** — arming `acme.weekly-report` prints the NOT-SERVED verdict; `teleframe:tstore backup` prints `served by this package`. That is the test that would have caught the original defect.

**Not mine, but you should know:** `tests/Store/ColdCopyConfigWiringTest.php` (2 failures) and `ColdCopyPublishDeleteTest.php` (fatal) are red right now — another agent is mid-edit on `Store/ReclaimOutcome|RemoteTierContract|StoreService|TelegramTier`. Zero references to schedules/worker. `tests/Store/` as a whole is red because of them, not this slice.

## Unproven

No live Telegram run, no live Temporal server. Registration is proven against the real SDK's readers; the SDK-absent path is proven refusing (via an injectable availability probe, mirroring `TemporalClientResolver`'s `$sdkFactory`, because the SDK *is* installed in this checkout and the guard would otherwise rot untested). **A server dispatching a tick to the handler and the activity running is unverified** — `TemporalWorker::describe()` and the publisher both say so in their own output. The recurring job is no longer a fiction, but it is not yet demonstrated to fire.
