You are a FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix FIVE proven defects in the APP FRAMEWORK subsystem.

## YOU OWN EXACTLY THESE AREAS — touch nothing else
- `src/Teleframe/App/` (AppCallSpec, AppDefinition, AppRuntime, AppResponder, WorkflowTypeCatalog, TemporalSchedulePublisher — locate exact paths first)
- `src/Teleframe/Daemon/` ONLY for DEFECT-5 (planReseat / hot reload)
- tests under `tests/App/` and `tests/Daemon/` (tests/Teleframe/App, tests/Teleframe/Daemon — locate the real paths)

A SHARED WORKTREE has ~5 other concurrent agents on OTHER subsystems. NEVER `git add -A`, `git commit`, `git stash`, `git checkout`/`git restore`. Scratch files in `/tmp` only.

## DEFECT-1 (HIGHEST PRIORITY — fatal to the capability's headline half)
**Every recurring scheduled app-call FAILS on every tick, while the status line reads fully green.**

`AppCallSpec.php:55-58` emits `app`/`call` as SIBLING keys of `interval_seconds`/`activity`. But the publisher only ever reads `args` (`TemporalSchedulePublisher.php:145`); the SDK encodes only `$args` as workflow input (`SdkTemporalScheduleClient.php:262`); the workflow reads `$payload['app']`/`['call']` (`AppRunCallWorkflow.php:44-45`); the activity then throws on both empty (`RunAppCallActivity.php:67`).

Falsifiable: a probe with the real `TemporalSchedulePublisher` + a `RecurringScheduleClient` double showed `createOrUpdateSchedule(..., args: [])`. Round-tripping through `EncodedValues::fromValues([[]])` yields `[]` -> `app='' call=''` -> `AppException` on EVERY tick. The one-shot path is equally broken (args = `['interval_seconds'=>3600]` only). Meanwhile the operator's status line is fully green: `armed telegram.app.run-call assistant status-ping recurring every 3600s …; worker: served by this package`.

This survived 386 commits because NO test crosses `installSpec -> publisher -> SdkTemporalScheduleClient -> AppRunCallWorkflow -> RunAppCallActivity`. `WorkerTickReachabilityTest.php:334` invokes the activity with hand-supplied `['echo','health',[]]`, bypassing the producer entirely.

**Fix:** in `TemporalSchedulePublisher::install()`, build the args from the spec so `app`/`call` actually reach the encoded input. Then add a test that crosses the WHOLE chain and proves `app` and `call` survive to the encoded input — that missing producer→consumer test is the real reason this survived, so add it.

## DEFECT-2 — `describe()`'s worker verdict cannot detect an unserved app-call type
`WorkflowTypeCatalog.php:290` returns `true` from `parseAppCall()` alone, so `TemporalSchedulePublisher.php:313` reports "served by this package" for ANY well-formed pair — including ones the operator never passed to `bin/teleframe-worker --app=… --call=…`. `TemporalWorker.php:377-396` registers only DECLARED pairs and deliberately refuses a wildcard.
**Fix:** make the disclosure state the requirement explicitly instead of asserting coverage — e.g. for the app-call family return something like `served only IF you started the worker with --app={a} --call={b} (registers workflow type X); this process cannot verify a worker is running`. It must NOT claim coverage it cannot verify. Do not "fix" it by making `serves()` return false — that would break legitimate single-app installs.

## DEFECT-3 — duplicate call name inside ONE app silently drops a call
`AppDefinition::define()` (`AppDefinition.php:60-73`) type-checks call rows but never checks name uniqueness; `AppCallSpec.php:54` assigns by id, so the second declaration OVERWRITES the first. Proven: an app declaring `status-ping` at 3600s then 60s yields 1 spec row at 60s — the 3600s call is gone, silently, and `AppCommand calls` prints one row as if that were all. (Cross-app is fine; that was already fixed.)
**Fix:** in `AppDefinition::define()`, track seen `$call->name` and throw `InvalidArgumentException("app [x] declares two calls named [y]; a call id is unique within its app")`.

## DEFECT-4 — cross-app trigger shadowing: a registered handler is UNREACHABLE
`HandlerMatcher::match()` (`HandlerMatcher.php:23-28`) is first-match-wins over `HandlerRegistry::all()` (priority desc, stable). Two apps declaring the same match at default priority 0 BOTH install (`AppResponder::install()` has no cross-app check) and the second is silently dead. Proven: apps `app-a`/`app-b` both `on('updateNewMessage')` -> registry count 2, both tags present, matcher resolves `app:app-a`. No error, no warning. Raising `app-b` to priority 10 flips it, confirming a silent shadow.
**Fix:** `AppResponder::install()` must REFUSE (throw) or at minimum WARN LOUDLY when the registry already holds an equal-priority handler with an equal match whose tag is not `app:{thisName}`. Prefer a hard refusal — a silently dead handler is the exact failure class this repo keeps paying to remove.

## DEFECT-5 — hot reload does not apply a CHANGED account config
`planReseat()` (`DaemonCommand.php:816-833`) only seats ids ABSENT and stops ids REMOVED; it never compares a seated account's CONFIG. `Daemon::seat()` (`Daemon.php:128-130`) early-returns for an already-seated id. `AccountLifecycleObserver::updated()` publishes `change: 'changed'` (`AccountLifecycleObserver.php:59`) but `noteReloadPayload()` (`DaemonCommand.php:610-620`) only flips a boolean regardless of `change`. Proven: seated account 1 with `session=ORIGINAL`; row edited to `session=ROTATED`; plan is `seat=[] stop=[]` — the original worker is never rebuilt. A ROTATED SESSION silently does not take effect until daemon restart.
**Fix:** in `planReseat()`, diff the seated account's config against the desired config and add CHANGED ids to `stop` (the following rotation re-seats them), or have `Daemon::seat()` replace the worker when the config differs.

## ALSO FIX (one-liner, same file)
- **DEFECT-6** `TelegramApp.php:44` docblock example is `TelegramApp::read($u->accountId, 20)` but `AppRuntime::read()`'s first parameter is `$peer` (`AppRuntime.php:142`). Proven: it queries the account id AS IF it were a peer. The runnable `examples/ai-read-and-reply.php:95` is correct; only the docblock is wrong. Fix the docblock.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Redis wire keys are opaque forward-compatible state: do NOT rename `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, or the reload channel.
- Every fix MUST come with a test that FAILS if you restore the defect. For DEFECT-1 that test must cross the full producer->consumer chain, not hand-supply the activity payload.
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/App tests/Daemon` (adjust to the REAL paths) — green INCLUDING your new tests
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) Each defect: change + file:line + the falsifiable test; (2) for DEFECT-1, proof that `app`/`call` now survive to the encoded input, quoted; (3) a NEGATIVE CONTROL for DEFECT-1 and DEFECT-3 (restore the defect, show the test red); (4) every command with exit code; (5) anything UNDETERMINED. Confirm you did NOT commit and did NOT touch files outside your list.

I'll start by locating the real paths and reading the files I own.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

Re-assessing state on disk after the interruption before continuing.

No edits landed — clean slate. Reading the remaining context I need.

Now DEFECT-1 — the highest-priority fix.

Now the `reseatAccounts()` loop, so a config change doesn't emit a false "removed" event.

Now the flagship DEFECT-1 test: the full producer→consumer chain.

Now the DEFECT-2, 3, 4, 6 tests.

Now DEFECT-4 (cross-app trigger shadowing) and DEFECT-6 (docblock).

Now DEFECT-6 (docblock) and DEFECT-5 (daemon hot reload) tests.

Now running the new tests.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: parent turn interrupted, resume same fix task for app framework defects
