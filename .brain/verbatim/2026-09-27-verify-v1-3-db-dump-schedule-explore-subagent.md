You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and CURRENT remaining blocker for "Version One" capability **V1.3 — Laravel DB auto-dump + hash backup**. The owner's words are in docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-60 (READ IT YOURSELF first): a scheduled dump of the Laravel database to a channel, AND the pure kind — keep the hash Telegram gives for media in a private channel, post by hash in a public channel, so hot and cold data stay intact.

The goals index currently records V1.3 = **91/100** with the blocker: "The DB dump, the run ledger, the restore path, the hash-based re-publish (`StoreService::publishByReference()`) and the reclaim half all ship. The one honest gap: **the recurring schedule is not armed** — the dump runs when something runs it." Blocker type recorded: "WORDING + a DECISION the owner must make (bind a Temporal client, or accept cron/host scheduling)".

THE CRITICAL THING TO VERIFY: the audit says that recorded blocker is now FALSE AND WAS WORSE THAN RECORDED. Before the recent commits, schedules WERE armed but there was **NO Temporal worker, workflow or activity ANYWHERE in the repo** — so every armed schedule fired a workflow type nothing implemented, and the old loud refusal had been REPLACED BY A SILENT GREEN. Commits 2350ff61 (worker + per-schedule honesty verdict), 9c44f927 (tstore maintenance workflows served), c536d77b (a tick now reaches the real service method the command reaches), 8e6b8c9e (three schedule seams now ARM) claim to fix it. 2350ff61 also added `WorkflowTypeCatalog.php` and a per-schedule "honesty verdict".

YOU MUST VERIFY EACH CLAIM AGAINST THE CODE, with file:line:

1. Enumerate EVERY workflow class and activity class that now exists for V1.3. Paths under src/Teleframe/Store/Schedules/Worker/ and elsewhere. For each: does it exist, and does it call a REAL service method (not a stub, not a `return null`)?
2. Specifically: the DB backup dump. Is there a `StoreBackupWorkflow` + `StoreBackupDumpActivity`? Does the activity call the REAL `DatabaseBackupService` / dump path the artisan command reaches? Trace to the service method with file:line. State whether the tick actually reaches production code.
3. `WorkflowTypeCatalog.php` — read it. What is the per-schedule "honesty verdict"? How does an unknown/unimplemented workflow type behave now — LOUD refusal or SILENT green? Quote the deciding lines with file:line. This is the single most important question in your slice: the answer decides whether the score RISES a lot or only a little.
4. Is a Temporal WORKER actually runnable by an operator? Is there a `bin/teleframe-worker` entry point? What does it require (a live Temporal server? a real `temporal/sdk`)? Read `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` and `LaravelWorkerBindings.php` for how activities get real dependencies. file:line.
5. Is the schedule STILL driven by a host-bound `TemporalScheduleClient`, or did the package start depending on temporal/sdk directly? What is the config key and where is it read? file:line.
6. Verify the hash-based re-publish path: `StoreService::publishByReference()` — exists? works? and is it used by a real command? file:line.
7. Find the WORST remaining real defect or unstated limit in the V1.3 surface. Be adversarial: a gate that cannot fire, a path that throws, a config key declared but not read, a workflow registered but whose activity returns a no-op, a test that does not run.
8. Read `docs/verbatim-goals.md` lines 1332-1460 and report the CURRENT recorded V1.3 score and blocker verbatim-quoted.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only, e.g. `timeout -k 5 120 vendor/bin/phpunit tests/Store/TemporalWorkerRegistrationTest.php`.

RETURN: a compact report with (a) VERIFIED / PARTIAL / ABSENT per V1.3 sub-claim with file:line; (b) the loud-vs-silent question answered decisively with the quoted deciding lines; (c) your proposed score out of 100 and whether it RISES, STAYS or FALLS from 91 — the audit proposed 90, i.e. DOWN, arguing the old blocker was wrong; say whether you agree with that or not and why; (d) the current blocker in one honest sentence plus honest type (CODE / WORDING / DECISION); (e) the residual limits that no commit closes (e.g. no live Temporal server in this repo); (f) anything unverified. No file edits.

I'll start by reading the owner's words, then map the V1.3 surface.

## (a) V1.3 sub-claims, one line each

| # | Claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Every V1.3 workflow + activity class exists, calls a real service method | **VERIFIED** | Exactly 5 workflows + 5 activities exist, all in `src/Teleframe/Store/Schedules/Worker/`, and `grep -rn "#\[WorkflowInterface\]\|#\[ActivityInterface\]" src/` finds no others. Every one delegates to a real method: `StoreBackupDumpActivity.php:87` → `DatabaseBackupService::backup()`; `StoreSyncActivity.php:180` → `StoreService::syncRegistry()`; `StorePruneActivity.php:99` → `StoreService::prune()`; `CheckNoShowActivity.php:78` → `NoShowWatchdog::check()`; `RunAppCallActivity.php:88` → `AppRuntime::runCall()`. No `return null` stub anywhere. |
| 2 | DB backup dump: workflow → activity → real dump path | **VERIFIED** | `StoreBackupWorkflow.php:46-55` (workflow type `teleframe:tstore backup`) yields a stub for `StoreBackupDumpActivity.php:73` `dump()`, which resolves the service seam and calls `$service->backup($this->target(), $queued)` at `:87`. Target seam resolves from `DatabaseTarget::class` (`LaravelWorkerBindings.php:122`) — the same `$container->make(DatabaseTarget::class)` the command performs at `TstoreCommand.php:488`, which calls the same `->backup(...)` at `TstoreCommand.php:490`. Real body: `DatabaseBackupService.php:101` → `dumper->dump()` `:122` → `store->put()` `:128` → `runs->upsertRun()` `:155` → `watchdog->touch()` `:176`. **The tick reaches production code**, proven against the real SDK's own registry by `tests/Store/WorkerTickReachabilityTest.php:271-303` (asserts the real run-ledger row exists). Ran green: `45 tests / 328 assertions OK`. |
| 3 | `WorkflowTypeCatalog` honesty verdict; unknown type = loud or silent? | **VERIFIED — LOUD** | See (b). |
| 4 | A worker an operator can actually run | **VERIFIED (runnable), PARTIAL (unproven)** | `bin/teleframe-worker` exists (24.5 KB, `php bin/teleframe-worker --describe` ran, exit 0). Requires `temporal/sdk` (**require-dev**, `composer.json:59`) + `ext-grpc` (`TemporalClientResolver.php:135-140`) + a live server. Activities get real deps via `LaravelWorkerBindings::resolver()` `:199-212`, one lazy factory per **bound** seam only; all five seams are bound in a real host: `teleclient.tstore.service` → `TeleframeServiceProvider.php:738`; `teleclient.app.service` → `AppServiceProvider.php:276`; `teleclient.notify.watchdog` → alias `StoreBackupServiceProvider.php:238`; `teleclient.store.backup.service` → `StoreBackupServiceProvider.php:573`; the target seam from `DatabaseTarget::class` → `:558`. |
| 5 | Still host-driven, no hard `temporal/sdk` dep; config key | **VERIFIED** | `temporal/sdk` is `require-dev` only (`composer.json:59`); the package builds the client itself behind `class_exists` (`TemporalClientResolver.php:111-125`). Key: `teleframe.store.backup.schedule.publisher` ← env `TELEFRAME_STORE_BACKUP_SCHEDULES`, default `'null'` (`src/Laravel/config/store-backup.php:93`), read at `StoreBackupServiceProvider.php:398`; DSN `:424`, task queue `:442`. A host-bound client wins verbatim (`:435-437`). |
| 6 | `publishByReference()` exists, works, is used by a command | **VERIFIED** | `StoreService.php:480`, reached by `TstoreCommand.php:227` in the `publish` verb (`:197-238`, validates bucket/msgId/peer, non-zero exit on a missing index row). Facade method `TStore.php:88`. `tests/Schema/TstorePublishActionTest.php` green (16/76 across the reference suites I ran). |
| 7 | Worst remaining real defect | **VERIFIED — see (d)** | `src/Teleframe/Store/Backup/BackupScheduleSpec.php:86` |

## (b) The loud-vs-silent question — decisive

**LOUD. The silent green is gone.** For a type the package does not serve, `WorkflowTypeCatalog::verdict()` returns:

> `'NOT SERVED by any worker in this package — %s implements no workflow type %s, so every tick of this schedule will fail to start a workflow.%s Serve it from your own worker, or do not arm it.'`
> — `src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php:320-327`

`serves()` returns false for a stranger (`:276-291`); a recorded gap can only make the disclosure *louder*, never promote a stranger to served (`:278-280`). The verdict is appended to **every** armed schedule's status line (`TemporalSchedulePublisher.php:146,163-164`) **and** printed per armed type in `describe()` (`:273-289`). Pinned by `tests/Store/ScheduleWorkerCoverageTest.php:56,82,98,114` (green). The pre-worker defect is described in the code's own words at `WorkflowTypeCatalog.php:11-20`.

**Two honest qualifications** (do not change the verdict, but they are not "loud as an exception"):
- It is **prose in a table cell with exit code 0**. `TstoreCommand::armBackupSchedules()` prints the status into a table and returns `SUCCESS` (`src/Laravel/Console/TstoreCommand.php:693-707`). A CI step or script that reads the exit code sees success even when every row says "every tick of this schedule will fail".
- The **app-call family verdict is a half-truth**: `serves()` accepts any well-formed `telegram.app.run-call {app} {call}` by shape alone (`:290`, `parseAppCall()` `:246-259`) and the verdict then claims *"run php bin/teleframe-worker (registers workflow type X)"* (`:311-315`) — but the worker only registers the pairs it was *given* (`TemporalWorker.php:170-172, 386-395`). Not V1.3's type, but it is a live false-green in the same honesty surface.

## (c) Proposed score: **95 / 100 — RISES from 91. I disagree with the audit's 90.**

The audit's argument is that the recorded blocker was *wrong*, therefore drop a point. I agree the **recorded wording is wrong**, and I disagree that this is a reason to go **down**:

- "the recurring schedule is not armed — the dump runs when something runs it" is a fair description of the tree *at 91*, and it is no longer a description of the tree. Four commits closed a hole that was **worse than recorded**: armed schedules firing a workflow type **nothing in the repo implemented**, behind a green `armed … recurring every %ds` line (`WorkflowTypeCatalog.php:11-20`).
- Everything the audit itself verified is now present: a worker (`TemporalWorker.php`), five real workflows/activities, an SDK-backed recurring client in the package (so the owner's already-made decision — *"temporral for shcduls … installed baremetal"* — needs **no** host PHP and **no** new decision), and a tick that provably reaches the production `backup()`.
- Penalising a *record* for imprecision, by lowering a *capability* score, inverts the rule the rest of this index uses ("a stale record that understates the code is a false record too, just in the safe direction" — `docs/verbatim-goals.md:1365-1367`). A number that falls when the code improves is a worse record than the one it replaces.

The remaining 5 points are not "no schedule code" — it is: nothing is armed by default, no firing has ever been observed, and the two instructions a host follows to fix that are themselves broken (below).

## (d) Current blocker, one sentence

> The recurring dump's code path is now complete and honestly disclosed end to end, but nothing arms or runs it out of the box — the driver defaults to `null`, and the two instructions a host follows to change that are each wrong: `php artisan teleframe:tstore schedule` prints *"Set teleclient.store.backup.schedules=temporal"* (`BackupScheduleSpec.php:86`), a **container** key that no config reader anywhere reads (`grep "config('teleclient\." src/` → 0 hits; the real key is `teleframe.store.backup.schedule.publisher`), and the per-schedule verdict tells the operator to run `php bin/teleframe-worker` with no flags — which binds **zero** seams and refuses all five activities on every tick unless `--bootstrap=PATH` is also passed.

**Type: CODE + WORDING. Not a DECISION.** The decision half was already made by the owner in the archive and the package now implements it.

**The worst single defect** (defensible as the one an operator hits first): `BackupScheduleSpec.php:86` — a dead key in the only operator-facing "how do I turn this on" sentence, **pinned by two green tests** that assert the wrong string (`tests/Store/Backup/TstoreBackupCommandTest.php:137`, `tests/Store/Backup/BackupScheduleSpecTest.php:75`). An operator follows it verbatim, sets it in `.env`, the driver stays `null`, and the next run prints the same false instruction. That is the CR-19 shape (a documented-but-unread key) resurrected in the instruction, with a gate defending it. Runner-up: the `--describe`-recommended entry point serves nothing without `--bootstrap`, and the "no seam is bound" path warns on stderr but **still enters the poll loop** (`bin/teleframe-worker:517-527` then `:539`) instead of exiting 1 like every other refusing path — so under a supervisor it looks healthy while permanently failing. That string appears in **zero** tests.

## (e) Residual limits no commit closes

1. **No live Temporal server anywhere** — no compose file, no CI service, `grep temporal .gitlab-ci.yml` → 0 hits. Arming and dispatch have never been observed end to end; stated in the code itself at `StoreBackupWorkflow.php:31-35`, `TemporalWorker.php:527-528`, `LaravelWorkerBindings.php:257-259`.
2. **Default posture is off.** `TELEFRAME_STORE_BACKUP_SCHEDULES` defaults to `'null'` (`config/store-backup.php:93`) → `NullSchedulePublisher` (`StoreBackupServiceProvider.php:400-402`); arming requires the explicit operator action `teleframe:tstore schedule --install` (`TstoreCommand.php:648`). Documented, deliberate, but it means "if the owner read the docs and ran the code, would it work?" still needs a human plus a server.
3. **Two processes, two invocations.** A schedule armed by a CLI process needs a *separately started* long-running worker on the same task queue; nothing in the package supervises or starts the worker (contrast `teleframe:supervise`).
4. `temporal/sdk` is `require-dev` + `ext-grpc` required. CI lacks `ext-grpc`/`ext-amqp` (per `docs/verbatim-goals.md:1648-1652`), so the SDK-absent arm is the one CI actually exercises.
5. `WorkflowTypeCatalog::producedTypes()` (`:338-347`) is a **hardcoded mirror**, and the test that consumes it (`WorkerTickReachabilityTest.php:499-502`) asserts that list against itself — the advertised guard "a fourth producer would arm a type nothing serves, silently" (`:331-337`) **does not exist as a source scan**; no test globs the tree for producers. Also `WorkerTickReachabilityTest.php:510` contains a vacuous assertion (`… instanceof \stdClass || true`).
6. Minor: `config/store-backup.php:94-95` still says *"Nothing in this package dials it — your TemporalScheduleClient does"*, false since `StoreBackupServiceProvider.php:437` builds the client from that DSN.

## (f) Unverified

- I did **not** run `composer verify`, the full `phpunit`, `phpstan`, `standalone-smoke.php`, `scan-credentials.php`, the PG track, or any CI job. Focused suites I ran, all green: `TemporalWorkerRegistrationTest + WorkerTickReachabilityTest + WorkerSeamBindingsTest` (45/328), `WorkerEntryPointTest + ScheduleWorkerCoverageTest + StoreMaintenanceWorkerActivityTest + TstorePublishActionTest` (35/199), `TstoreBackupCommandTest + StoreServiceReferenceTest + TelegramStoreChannelReferenceTest` (16/76). Plus `php bin/teleframe-worker --describe` (exit 0).
- I read but did not execute `SdkTemporalScheduleClient`'s real `createOrUpdateSchedule()` against a live server — its idempotence claim (index success criterion 3) is **unverified here**.
- I did not check whether `TeleframeServiceProvider`/`StoreBackupServiceProvider` are actually auto-discovered by a host (I verified the bindings exist in source, not that they fire in a booted app).
- **Index defect, reported for the record:** `docs/verbatim-goals.md:1377` still records V1.3 = **91** with the stale blocker, while `:1635` in the same file already says *"Both CODE deductions are closed"* — the index contradicts itself and no row renumbers V1.3.

**The recorded row, verbatim** (`docs/verbatim-goals.md:1377`):

> `| V1.3 | **91** | The DB dump, the run ledger, the restore path, the hash-based re-publish (`StoreService::publishByReference()`) and the reclaim half all ship. The one honest gap: **the recurring schedule is not armed** (see the CR-19 correction) — the dump runs when something runs it. | **WORDING + a DECISION the owner must make** (bind a Temporal client, or accept cron/host scheduling) |`

The owner's requirement, verbatim (`docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-60`), is the two halves at `:50-52` (*"dump the laravel database and make a backup from it in schedules to a channel"*) and `:52-60` (*"we want to use the hash that telegram gives us as media hash … for posting them in our public channel we just pass the hash … keep our hot data and cold data intact"*). Both halves are code-complete; the gap is now activation, not capability.

No files were modified. No git write commands were run.
