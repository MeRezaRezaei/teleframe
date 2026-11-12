READ-ONLY adversarial defect hunt in the PHP repo /home/me/Documents/projects/teleframe (branch main). DO NOT EDIT ANY FILE. DO NOT run git write commands. Do NOT run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only. Wrap EVERY bash command in `timeout -k 5 <secs>`.

Context: I am re-deriving the honest completion score for **V1.6 — Bot/user app framework** in the Teleframe package. The owner's requirement: apps that "respond to some updates and or schedule telegram calls ... with data models database observers redis hot reload ... just give me a facade in codes".

The relevant code surface is:
- `src/Teleframe/App/` — AppCall.php, AppCallSpec.php, AppDefinition.php, AppMode.php, AppRegistry.php, AppResponder.php, AppRuntime.php, AppSupport.php, AppTransportResolver.php, AppTrigger.php, AppException.php
- `src/Laravel/Facades/TelegramApp.php`, `src/Laravel/Facades/Teleframe.php`
- `src/Laravel/AppServiceProvider.php` (app wiring, installTriggers, schedule driver selection)
- `src/Teleframe/Store/Schedules/` — SchedulePublisher.php, NullSchedulePublisher.php, TemporalSchedulePublisher.php, TemporalScheduleClient.php, SdkTemporalScheduleClient.php, RecurringScheduleClient.php, TemporalClientResolver.php
- `src/Teleframe/Store/Schedules/Worker/` — TemporalWorker.php, WorkflowTypeCatalog.php, AppRunCallWorkflow.php, RunAppCallActivity.php, LaravelWorkerBindings.php, ContainerResolver.php, and the Store*/CheckNoShow* workflows+activities
- `bin/teleframe-worker`
- `src/Laravel/config/app.php` (the `app` config section: apps, transport, schedules, schedules_dsn, schedules_task_queue)

YOUR JOB: find the **WORST remaining REAL defect** in this V1.6 surface. Be adversarial. Specifically hunt for these classes of defect, each with a required `absolute/path.php:LINE` citation and a verbatim quote of the deciding lines:

1. **A gate that cannot fire.** A test, guard, or refusal whose triggering condition is unreachable, or whose assertion is vacuous. Especially: does `WorkflowTypeCatalog`'s known-gap branch stay reachable now that `ACKNOWLEDGED_UNSERVED` is empty (line 169)? Does `parseAppCall` reject a malformed app-call type in a way a producer could actually emit? Check `tests/Store/` and `tests/App/` for the tests that cover these.

2. **A config key declared but never read, or read but never honoured.** Grep every `teleframe.app.*` key in `src/Laravel/config/app.php` and find its real `get(` reader in `src/`. Also check `teleframe.app.schedules_dsn` and `teleframe.app.schedules_task_queue` — are they actually passed into the SDK client and the worker? Does the value reach `SdkTemporalScheduleClient` / `bin/teleframe-worker`? Also check `AppSupport::REGISTRY_KEY` — is it read anywhere or is `AppServiceProvider` using a private duplicate literal instead?

3. **A path that throws where it should work, or a path that silently succeeds where it should throw.** Read `AppServiceProvider.php`'s app-wiring region in full (the `installTriggers`, the schedule-driver selection, the transport wiring). Look for: a config value shape the provider will choke on; an app installed twice causing the append-only handler table to double-fire (see `AppResponder::install` + `HandlerRegistry` — is double registration possible and does it double-dispatch?).

4. **A workflow registered whose activity no-ops, returns a constant, or swallows.** Read EVERY activity in `src/Teleframe/Store/Schedules/Worker/` (RunAppCallActivity, StoreBackupDumpActivity, StorePruneActivity, StoreSyncActivity, CheckNoShowActivity) and EVERY workflow. For each, name the real service method it calls and file:line. Flag any that is a stub, returns a literal, or catches-and-returns.

5. **A test that does not run / is skipped / is asserted in a vacuous way.** Check `tests/Store/WorkerTickReachabilityTest.php`, `tests/Store/WorkerSeamBindingsTest.php`, `tests/Console/WorkerEntryPointTest.php`, `tests/Store/TemporalWorkerRegistrationTest.php`, `tests/App/*`. Run `timeout -k 5 30 grep -rn "markTestSkipped\|@doesNotPerformAssertions" /home/me/Documents/projects/teleframe/tests/Store /home/me/Documents/projects/teleframe/tests/App /home/me/Documents/projects/teleframe/tests/Console` and report every hit. Also check phpunit.xml / phpunit.xml.dist for whether these directories are in the test suite at all (a suite not in the config does not run).

6. **The worker entry point vs the app schedule.** `bin/teleframe-worker` — how does it learn which (app, call) pairs to register? Read `TemporalWorker::appCallTypes()` and `LaravelWorkerBindings`. If the worker must be told the pairs by a flag, and nothing ships the flag for the APP family, then an app's schedule is armed but the worker never registers its workflow type — is that a silent green? Cite it.

7. Anything in `src/Teleframe/App/` or the V1.6 surface where a docblock/comment claims something the code does not do.

Return: a RANKED list of at most 6 findings, worst first. For each: severity (CRITICAL / MAJOR / MINOR), one-sentence description, `path:line` citation, verbatim quote of the deciding lines, and why it matters to the V1.6 score. If you find nothing critical, say so plainly and name the worst minor. Be rigorous: I need to be able to verify every claim you make from the file:line you give. List anything you could NOT verify.

I'll start by mapping the V1.6 surface, then hunt each defect class adversarially.

Let me read the core V1.6 surface in parallel.
