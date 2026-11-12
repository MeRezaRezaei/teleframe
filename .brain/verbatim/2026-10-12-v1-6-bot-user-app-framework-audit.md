You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450. The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.6's CURRENT honest score.

## Your capability: V1.6 — Bot/user app framework
Operator's words: apps that respond to updates and schedule Telegram calls, using data models, database observers, Redis hot reload, so "if i want to connect my ai to read my telegram messages and answer them i should be able to"; "its supposed to have this concern to handle the telegram part for me and just give me a facade in codes".
Ledger claim (scored 90 -> 88 on 2026-09-27, Cycle 25 — went DOWN):
- The recorded blocker "an app's scheduled call cannot recur without a host-bound TemporalScheduleClient" is GONE — the package ships the client, and reachability was fixed.
- But the same missing-worker defect made this half WORSE in a way the old wording hid: a silent green `armed telegram.app.run-call status-ping recurring every 900s` for a workflow nothing implemented, with `TemporalSchedulePublisher::describe()` counting it as a success.
- A real data-loss bug came with it: `AppCallSpec::callId()` ignored `$app->name`, so two apps declaring the same call name collided — `AppRuntime`'s `+=` merge DROPPED one call entirely, and had it survived the upsert it would have REWRITTEN the other's cadence in place.
- Residual: same limit as V1.3 — no live Temporal server, so a recurrence is proven to reach the service and not to fire on a server. And `AppRuntime::calls()` still merges with `+=`: safe only because ids are now unique per (app, call), so the merge is a latent trap for any future id collision.

Relevant code: `src/Teleframe/App/` (AppCallSpec, AppRuntime, the app framework), the Temporal schedule publisher, `src/Teleframe/Handler/` (HandlerRegistry, HandlerMatcher, Pipeline, UpdateDispatcher — the "respond to updates" half), `src/Teleframe/AccountLifecycle/` (database observers, Redis hot reload), `src/Laravel/Console/` app commands, config under `teleframe`.

## What to do
1. VERIFY each ledger claim above against CURRENT code. State VERIFIED-STILL-CLOSED / REGRESSED / CHANGED with file:line evidence.
2. HUNT for NEW defects, in particular:
   - The silent-green class again: any path that reports "armed"/"scheduled"/"registered" while doing nothing. Specifically re-check `TemporalSchedulePublisher::describe()` — does it still count a schedule as a success when the workflow type is unimplemented?
   - The `+=` merge in `AppRuntime::calls()`: is the id still unique per (app, call)? Is the latent trap still there? Would a collision silently drop a call or silently rewrite another app's cadence? Prove it or refute it.
   - Handler substrate: first-match + priority in `HandlerMatcher` — can a handler be shadowed so an update silently goes unhandled? Is the "one pipeline, two intake rows" (HandlerSink/UpdateStoredHandler) still both reaching the pipeline, or has one regressed?
   - Redis hot reload: is a stale daemon actually re-seated, or does a config change silently not take effect until restart? Is the reload channel a durable one or does a missed message leave the daemon stale forever?
   - The facade promise ("just give me a facade in codes"): is every advertised facade method actually wired, or does any facade method silently no-op?
   - Observers: does a database observer failure silently lose a lifecycle event?
3. For each defect: severity (data-loss / silent-wrong / unreachable / cosmetic), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
4. Score V1.6 CURRENTLY 0-100 with reasoning. If lower than 88, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- Redis wire keys are opaque forward-compatible state: do NOT propose renaming `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, or the reload channel.
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.

## Return
(1) Table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) each NEW defect with severity + file:line + minimal fix; (3) CURRENT score out of 100 with reasoning; (4) anything UNDETERMINED. Quote real code, never invent a line number.

I'll start by orienting myself in the repo and locating the V1.6 ledger claims.

Ledger located. Now let me read the current App framework source.

Now the core App definition/registry files:

Now let me look at the facade surface, the console commands, and the handler substrate.

This is a promising lead. Let me check `SdkTemporalScheduleClient` — specifically whether `args` reach the workflow payload.

Major lead found. Let me verify whether `app`/`call` payload keys ever reach the schedule's workflow input.

Confirmed lead. Let me prove it empirically with a probe in /tmp.

Strong lead: `AppCallSpec` emits `app`/`call` at the spec top level, but the publisher only reads `args`. Let me prove the consequence with a probe.

Let me use the real `TemporalSchedulePublisher` rather than a hand-rolled double.

PROVEN: `args` is empty. Let me verify both schedule paths and trace the payload end-to-end.

**Critical finding confirmed.** Let me check whether any test covers this routing.

Confirmed the routing gap. Let me now verify the merge-trap claim and check the facade examples.

Two new defects surfacing. Let me verify the facade example and the handler intake substrate.

The facade example passes `accountId` as `$peer`. Let me verify against the real signature semantics.

Now the Redis hot reload path and the daemon re-seat.

The reload consumption is in `DaemonCommand`. Let me read that path and the daemon re-seat.

Now let me test the hot-reload "config change actually re-seats" claim.

`UpdateDispatcher` line 128-130 returns `null` silently when nothing matches. Let me confirm and fix my probe.

Let me verify the provider wiring end-to-end and check the config surface.

Let me check whether any test covers the publisher→workflow payload path, and run the App test suite.

Let me run the narrow test suites to confirm these defects are green (untested), and date the regression.

Let me verify remaining items: handler shadowing, the intake rows, and observer edge cases.

The facade docblock references `examples/ai-read-and-reply.php`. Let me check the runnable version.

Let me verify the observer's event wiring — whether `$events` actually gets injected or silently nulls out.

Let me confirm cross-app trigger shadowing and the Temporal client reachability claim.

My probe's identity check was wrong (closures aren't strings). Let me redo it correctly.

One more check on the `describe()` verdict honesty for app-call types.

Let me pin exact line numbers for the report.

Audit complete. Read-only throughout; all probes in `/tmp/v16` (now removed).

## (1) Ledger claims → current status

| # | Claim (2026-09-27, score 88) | Status | Evidence |
|---|---|---|---|
| 1 | "Cannot recur without host-bound `TemporalScheduleClient`" blocker is GONE; package ships the client, reachability fixed | **VERIFIED-STILL-CLOSED** | `TemporalClientResolver.php:124` builds `SdkTemporalScheduleClient`; `AppServiceProvider.php:249-263` resolves it when `teleframe.app.schedules=temporal`. `armsRecurring()` true (probe2). |
| 2 | Same missing-worker defect made it worse: silent green `armed … recurring every 900s` for an unimplemented workflow, counted as success by `describe()` | **CHANGED — half-fixed, new silent green** | Worker now ships (`TemporalWorker.php`, `AppRunCallWorkflow.php`, `RunAppCallActivity.php`); `WorkflowTypeCatalog` emits a per-type verdict (`TemporalSchedulePublisher.php:301-317`). **But** the verdict is *structurally optimistic* — `serves()` (`WorkflowTypeCatalog.php:276-291`) returns `true` for **any** well-formed `telegram.app.run-call {a} {b}` via `parseAppCall()`, never checking the running worker's registered set. Probe 10: publisher says "served by this package" for a type `TemporalWorker('default', [])->servedTypes()` does **not** contain. See DEFECT-2. |
| 3 | `AppCallSpec::callId()` ignored `$app->name` → cross-app collision → `+=` dropped a call / upsert rewrote the other's cadence | **VERIFIED-STILL-CLOSED** | `AppCallSpec.php:114-122` id is `app-call-{app}-{call}-{sha256(app.NUL.call)[0:12]}`. Probe 4: two apps both declaring `status-ping` produce 2 distinct rows, both intervals survive. Covered by `AppScheduleDriverTest.php:145`. |
| 4 | `AppRuntime::calls()` still merges with `+=` — latent trap, ids now unique per (app,call) | **CHANGED — the `+=` is now safe, but the trap MOVED and is LIVE** | `AppRuntime.php:108` still uses `+=`, and ids ARE unique per (app,call), so the cross-app half is genuinely closed. The live trap is `AppCallSpec.php:54` (`$spec[id] = …`, last-write-wins) inside a single app. See DEFECT-3. |
| 5 | No live Temporal server; recurrence proven to reach the service, not to fire | **VERIFIED-STILL-TRUE** | `SdkTemporalScheduleClient.php:60-63`, `TemporalWorker.php:79-85`, and the publisher's own footer (`TemporalSchedulePublisher.php:241-242`) all state it. |

## (2) New defects

**DEFECT-1 — data-loss / unreachable. The recurring app-call schedule can never run its call.**
`AppCallSpec.php:55-58` emits `app`/`call` as *sibling* keys of `interval_seconds`/`activity`. The publisher only ever reads `args` (`TemporalSchedulePublisher.php:145`); the SDK encodes only `$args` as workflow input (`SdkTemporalScheduleClient.php:262`); the workflow reads `$payload['app']`/`['call']` (`AppRunCallWorkflow.php:44-45`); the activity then throws on both empty (`RunAppCallActivity.php:67`).

Falsifiable: probe with the real `TemporalSchedulePublisher` + a `RecurringScheduleClient` double showed `createOrUpdateSchedule(..., args: [])`. Round-tripping through `EncodedValues::fromValues([[]])` (exactly line 262) yields `[]` → `app='' call=''` → **AppException on every tick**. The one-shot path is equally broken (probe A: args = `['interval_seconds' => 3600]` only). The operator's status line is fully green: `armed telegram.app.run-call assistant status-ping recurring every 3600s …; worker: served by this package`.

Minimal fix: in `TemporalSchedulePublisher::install()`, build the recurring args from the spec's own keys — `$args = (array)($spec['args'] ?? []); if (isset($spec['app'], $spec['call'])) { $args['app'] = $spec['app']; $args['call'] = $spec['call']; }` — one hunk at line 145. Add a test asserting `app`/`call` survive to the encoded input. (Suites are green today: `tests/App` 77 tests OK, plus `RecurringSchedulePublisherTest` 84 OK.)

**DEFECT-2 — silent-wrong. `describe()`'s worker verdict cannot detect an unserved app-call type.**
`WorkflowTypeCatalog.php:290` returns `true` from `parseAppCall()` alone, so `TemporalSchedulePublisher.php:313` reports "served by this package" for any well-formed pair — including ones the operator never passed to `bin/teleframe-worker --app=… --call=…`. `TemporalWorker.php:377-396` registers only *declared* pairs and deliberately refuses a wildcard.

Falsifiable: probe 10 — publisher verdict "served by this package"; worker `servedTypes()` lacks the type. `TemporalWorker::describe():517-521` does disclose it, but only if the operator runs `--describe`, and the publisher's line is what they read.

Minimal fix: have the disclosure state the requirement explicitly rather than assert coverage — e.g. in `verdict()`, for the app-call family return `"served only IF you started the worker with --app={a} --call={b} (registers workflow type X); this process cannot verify a worker is running"`.

**DEFECT-3 — data-loss. Duplicate call name inside one app silently drops a call.**
`AppDefinition::define()` (`AppDefinition.php:60-73`) type-checks call rows but never checks name uniqueness; `AppCallSpec.php:54` assigns by id, so the second declaration overwrites the first.

Falsifiable: probe 4 — an app declaring `status-ping` at 3600s then 60s yields **1** spec row at 60s. The 3600s call is gone, silently, and `AppCommand calls` prints one row as if that were all. (Cross-app is fine — that was claim 3.)

Minimal fix: in `AppDefinition::define()`, track seen `$call->name` and throw `InvalidArgumentException("app [x] declares two calls named [y]; a call id is unique within its app")`; mirror in `AppResponder::install()` for trigger matches if DEFECT-4 is fixed at the same time.

**DEFECT-4 — silent-wrong. Cross-app trigger shadowing: a registered handler is unreachable.**
`HandlerMatcher::match()` (`HandlerMatcher.php:23-28`) is first-match-wins over `HandlerRegistry::all()` (priority desc, stable). Two apps declaring the same match at default priority 0 both install (`AppResponder::install()` has no cross-app check) and the second is silently dead.

Falsifiable: probe 9b — apps `app-a` and `app-b` both `on('updateNewMessage')`: registry count 2, tags `app:app-a` and `app:app-b` both present, matcher resolves `app:app-a`. No error, no warning. Raising `app-b` to priority 10 flips it — confirming it is a silent shadow, not a hard limit.

Minimal fix: `AppResponder::install()` refuses (or warns) when `$this->handlerTable->all()` already holds an equal-priority handler whose match equals `$trigger->match` and whose tag is not `app:{thisName}`.

**DEFECT-5 — silent-wrong. Hot reload does not apply a CHANGED account config.**
`planReseat()` (`DaemonCommand.php:816-833`) only seats ids absent and stops ids removed; it never compares a seated account's *config*. `Daemon::seat()` (`Daemon.php:128-130`) early-returns for an already-seated id. `AccountLifecycleObserver::updated()` publishes `change: 'changed'` (`AccountLifecycleObserver.php:59`), but `noteReloadPayload()` (`DaemonCommand.php:610-620`) only flips a boolean regardless of `change`.

Falsifiable: probe 6b — seated account 1 with `session=ORIGINAL`; the row is edited to `session=ROTATED`; plan is `seat=[] stop=[1]`… actually `seat=[] stop=[]` for a changed row; the original worker is never rebuilt. A rotated session or changed kind/label silently does not take effect until daemon restart.

Minimal fix: in `planReseat()`, diff `$this->workerEntries[$accountId]['config']` against the desired config and add changed ids to `stop` (the following rotation re-seats them), or have `Daemon::seat()` replace the worker when the config differs.

**DEFECT-6 — cosmetic (but it's the headline example). The facade's own worked example passes the wrong argument to `read()`.**
`TelegramApp.php:44` — `TelegramApp::read($u->accountId, 20)` — but `AppRuntime::read()`'s first parameter is `$peer` (`AppRuntime.php:142`).

Falsifiable: probe 5 — `read($u->accountId, 20)` calls `getHistory(peer=4242)` where the update's real `peer_id` was 555. It queries the account id as if it were a peer. The runnable `examples/ai-read-and-reply.php:95` uses `read($peer, 20)` correctly, so only the docblock is wrong. `TelegramAppFacadeContractTest.php:87-98` only checks that the method *name* resolves, never argument position.

Minimal fix: change the docblock line to `TelegramApp::read($u->array['message']['peer_id'], 20)`.

## (3) Current score

**84 / 100** — down from 88.

The two specific defects the last audit blamed are genuinely fixed and well-documented: the `callId()` collision is closed and covered by a test (claim 3), and the missing-worker class is closed in the sense that a worker, a workflow, an activity and a single-served-type catalog now exist. But the score falls because the *fix* for the worker introduced a defect of exactly the same class the audit was written to remove, and it is worse than a naming-collision loss:

- **DEFECT-1 is fatal to the capability's headline half.** The operator asked for apps that "respond to updates **and schedule Telegram calls**". Trigger dispatch works; **every scheduled call fails on every tick**, with a fully green `armed … recurring every 3600s … served by this package` status. That is the silent-green signature verbatim, and it survived386 commits because no test crosses `installSpec → publisher → SdkTemporalScheduleClient → AppRunCallWorkflow → RunAppCallActivity`; `WorkerTickReachabilityTest.php:334` invokes the activity with hand-supplied `['echo','health',[]]`, bypassing the producer entirely.
- **DEFECT-5 undercuts the "Redis hot reload" clause of the verbatim.** Add and remove re-seat correctly; **change** does not, so a rotated session silently leaves a daemon on stale credentials.
- **DEFECT-3/4 are new silent-drop classes** in the two places the ledger had just certified as fixed.

Against that: the facade promise is mostly honoured — all14 advertised `@method`s resolve against `AppRuntime` and the provider genuinely seeds + installs triggers at boot (`AppServiceProvider.php:127-144`); both intake rows still reach the one pipeline (`TeleframeServiceProvider.php:995` for `UpdateStoredHandler`, `DaemonCommand.php:922-925` for `HandlerSink`); the observer publishes and emits best-effort with no silent event loss on the wiring I could verify.

Score is 84, not lower, because the respond half is real and the schedule half fails *loudly at execution* (a thrown `AppException` per tick, retried 3× by `RunAppCallActivity::options()`) rather than corrupting data — and because the residual "no live Temporal server" limit is honestly recorded in three places. It is not 88: an operator following the docs today would arm a schedule, read "armed, recurring, served", and never get one call executed.

## (4) UNDETERMINED

- **Live Temporal dispatch.** No server available; not tested here, and the package itself disclaims it.
- **Live Telegram.** No account, no credentials; the app-call path's transport round trip remains unproven end-to-end.
- **Whether a real Laravel host actually injects `Dispatcher` into `AccountLifecycleObserver`.** My container probe used an invalid double and could not settle it (`AccountLifecycleObserver.php:47` types `?Illuminate\Contracts\Events\Dispatcher`, so Laravel *should* auto-inject; tests always pass it explicitly, so the null path may be untested in production). UNVERIFIED, not a finding.
- **Whether the reload channel's Redis pub/sub miss window leaves a daemon stale forever.** `armReloadWatch()` (`DaemonCommand.php:571-608`) warns when it cannot arm, and `reseatAccounts()` re-reads the registry every rotation — so I believe the per-rotation re-read is the real safety net and a missed message is *not* fatal. I did not run a live daemon; marking this UNVERIFIED rather than claiming it closed.
- **`AppResponder::uninstall()`** (`AppResponder.php:94-97`) only *counts* tagged registrations and removes nothing, despite the name. It is not on the facade or CLI, so it is unreachable today — noted, not scored.
