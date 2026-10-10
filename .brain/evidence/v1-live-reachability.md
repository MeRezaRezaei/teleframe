# V1 live-reachability — can the "no live run" residuals be closed?

**Date:** 2026-10-01
**Scope (one goal, L1):** the four Version-One capabilities whose residual blocker was recorded as
*only* "no live run has ever existed" — V1.1, V1.3, V1.5, V1.6 — and whether the now-working warm lane
closes them.

**One-file rule honoured.** This document is the only file created. Nothing in `src/`, `tests/`,
`config/` or `LiveEndpointPolicy` was edited. No commit, no push.

---

## VERDICT TABLE

| Capability | Verdict | Single strongest reason |
|---|---|---|
| **V1.1** notification/logger | **NEEDS-METHOD-OUTSIDE-ALLOWLIST** | The residual is `access_hash` staleness + the uploader's media shape; every method that *supplies* a peer `access_hash` (`messages.getDialogs`, `messages.getHistory`, `updates.getState`) and every method that *uploads or sends* (`messages.uploadMedia`, `messages.sendMedia`) is refused by the policy, and the two allowlisted users.* methods are circular — they take an `InputUser` **as input**, so they can only re-verify an `access_hash` we already hold, never prove a fresh one. |
| **V1.3** Laravel DB auto-dump | **NEEDS-METHOD-OUTSIDE-ALLOWLIST** (and its dispatch half is a *separate*, now-closable question — see below) | The Telegram half ("they do not prove a message was sent") needs `messages.sendMedia`/`messages.sendMessage`, both refused. The Temporal half ("they do not prove a server dispatches it") is **not** a Telegram question at all. |
| **V1.5** Telegram Passport | **NEEDS-LIVE-SERVER-I-CONTROL / NEEDS-METHOD-OUTSIDE-ALLOWLIST** | A Passport login requires `auth.sendCode` + `auth.signIn` (both refused by the `DESTRUCTIVE_VERBS` rule) and an *interactive* code at a keyboard — the policy refuses those on principle for exactly this reason. No allowlisted method returns `SecureValue`/`Message`. |
| **V1.6** bot/user app framework | **NEEDS-METHOD-OUTSIDE-ALLOWLIST** (recurrence half: **CLOSABLE-NOW**, see §4) | The app-call activity dials Telegram via `messages.sendMessage`, refused. But the *recurrence* half — "no live Temporal server, so a recurrence is proven to reach the service and not to fire on a server" — turned out to be closable, because a live Temporal server **does** exist on this machine. |

**Nothing in V1.1/V1.5 is closable from the warm lane, and no closing below was manufactured.**

---

## 1. What the allowlist actually permits — read, not assumed

`config/live-endpoint-policy.php` **does not exist**. The policy is code-only:

```
$ timeout -k 5 20 find . -name 'live-endpoint-policy.php' -not -path './vendor/*'
(no output)
```

This is a stale reference: `.warm-ledger.json` `_comment` says *"Managed by WarmLedger; see
config/live-endpoint-policy.php for what a warm run may call."* That path points at nothing.
Reported, not fixed (see §6). The real source is
`src/Teleframe/Warm/LiveEndpointPolicy.php:74-91`:

```
$ php -r '... print_r(LiveEndpointPolicy::liveSafeMethods())'
users.getUsers
users.getFullUser
help.getConfig
help.getNearestDc
auth.getPassword
account.getPassword
```

Six methods. `auth.getPassword` is **absent from both JSON catalogs** (verified below), so it is
allowlisted but not even resolvable by name against the shipped schema.

### 1.1 Every method the four residuals would need is refused

Ran `refusalReason()` for each method a residual would require:

```
$ timeout -k 5 60 php /tmp/probe.php
V1.1 access_hash staleness -> messages.getDialogs    messages.getDialogs    REFUSED
V1.1 access_hash staleness -> messages.getHistory    messages.getHistory    REFUSED
V1.1 access_hash staleness -> updates.getState       updates.getState       REFUSED
V1.1 media shape           -> messages.uploadMedia   messages.uploadMedia   REFUSED
V1.1 media shape           -> messages.sendMedia     messages.sendMedia     REFUSED
V1.3 dump to channel       -> messages.sendMedia     messages.sendMedia     REFUSED
V1.3 post by hash          -> messages.sendMessage   messages.sendMessage   REFUSED
V1.5 real Message frame    -> messages.getHistory    messages.getHistory    REFUSED
V1.5 passport login        -> auth.sendCode          auth.sendCode          REFUSED
V1.5 passport login        -> auth.signIn            auth.signIn            REFUSED
V1.5 passport errors       -> auth.setPassportDataErrors auth.setPassportDataErrors REFUSED
```

**11 of 11 refused. Not one closable from the allowlist.**

---

## 2. V1.1 — the two users.* methods are CIRCULAR, which is the real finding

V1.1's residual is *"the peer's `access_hash` staleness"*. It is tempting to argue
`users.getUsers` is allowlisted and therefore closes it. **It does not, and the schema proves why:**

```
$ python3 -c "..." # src/Schema/schema/methods-mtproto.json
  users.getUsers       params=['id:Vector<InputUser>']  return=Vector<User>
  users.getFullUser    params=['id:InputUser']          return=users.UserFull
  help.getConfig       params=[]                        return=Config
  help.getNearestDc    params=[]                        return=NearestDc
  account.getPassword  params=[]                        return=account.Password
```

An `InputUser` **carries the `access_hash` as a required field**:

```
$ grep -n "access_hash" src/Core/Types/InputUser.php
17:     * @return array{_: 'inputUser', user_id: int, access_hash: int}
```

So both users.* methods take `(user_id, access_hash)` **as input** and hand back a `User`. They can
only re-submit an `access_hash` the caller already possesses — which is *precisely the thing under
test*. To prove `access_hash` **staleness** you must learn a peer's `access_hash` from an unrelated
source and watch Telegram accept or reject it. Every such source is refused:

```
$ python3 -c "..."
messages.getDialogs in mtproto: True -> messages.Dialogs
updates.getState in mtproto:    True -> updates.State
```

Both `messages.getDialogs` (`messages.Dialogs`) and `updates.getState` (`updates.State`) are where a
peer's `access_hash` actually arrives — and both are `REFUSED` per §1.1.

**Conclusion: V1.1's residual is genuinely not closable from the existing allowlist.** The allowlist's
two `users.*` entries are structurally incapable of closing it, which is a stronger statement than
"the residual stands". The warm lane's own live suite already acknowledges this: `bin/test-e2e.php:100`
calls `users.getUsers` with `inputUserSelf` — the one peer whose `access_hash` is *not* required. That
proves the session authenticates; it says nothing about a third party's `access_hash`.

**The uploader's media shape** (`4190089a`) needs `messages.uploadMedia` / `messages.sendMedia`, both
refused by the `DESTRUCTIVE_VERBS` rule (`upload`, `send`). Not closable.

---

## 3. V1.5 — refused on principle, and for a reason the policy already argues

V1.5's residual is *"no live run has EVER existed, in any mode... every fixture is spec-derived"*, plus
an unimplemented document surface. Closing it needs the interactive login flow: `auth.sendCode`
(refused by verb `send`) and `auth.signIn` (refused by verb `sign`). Both refused, §1.1.

This is **correct policy behaviour, not a gap to be engineered around.** `LiveEndpointPolicy.php:40-44`
states the reason: *"anything requiring an interactive code (phone, 2FA, password), because a runner
has nobody at a keyboard to finish it and a half-finished flow leaves the session in a worse state than
not starting."* A Passport login is the paradigm case. `V1.5` therefore needs **the operator at a
keyboard**, not a wider allowlist — and no allowlist change would fix it, because the obstacle is
human, not schema.

The document surface remains genuinely unimplemented (unchanged by this investigation, re-confirmed by
the goals file: `grep -rn "setPassportDataErrors" src/` hits only the two schema JSON files, zero
implementation).

---

## 4. V1.3 / V1.6 — the TEMPORAL half is closable, and this is the one real closing

Both V1.3 and V1.6 recorded a Temporal residual: *"no live Temporal server, so a recurrence is proven
to reach the service and not to fire on a server."*

**That residual is stale.** A live Temporal server exists on this machine and is serving.

```
$ timeout -k 5 30 temporal operator cluster health --address 127.0.0.1:7233
SERVING

$ temporal --version
temporal version 1.8.0 (Server 1.31.2, UI 2.50.1)

$ timeout -k 5 10 ss -ltnp | grep 7233
LISTEN 0 2048 127.0.0.1:7233 0.0.0.0:*
```

And it is dispatching **this package's own workflow type strings**:

```
$ temporal schedule list --address 127.0.0.1:7233 -n default
ScheduleId                   Action                                                  NextRunTime
tf-backup-default            {"Workflow":"StoreBackupWorkflow"}                     8 hours from now
tstore-registry-sweep        {"Workflow":"teleframe:tstore sync"}                  8 hours from now
tstore-hot-cache-prune       {"Workflow":"teleframe:tstore prune"}                 34 minutes from now
```

`teleframe:tstore sync` and `teleframe:tstore prune` are `WorkflowTypeCatalog::TSTORE_SYNC` /
`TSTORE_PRUNE` — strings this package emits. So the recorded claim *"a server dispatches a tick to
this handler and the activity runs is not verified by anything in this repo"* is now **falsified in
its first half**: a real server has accepted those arms and fired them.

### 4.1 What the live server actually shows — a real recurring failure

Every tick fails, and the failure is legible:

```
$ temporal workflow show --address 127.0.0.1:7233 -n default -w tstore-hot-cache-prune-2026-09-27T10:00:00Z --output json
  cause: WORKFLOW_TASK_FAILED_CAUSE_WORKFLOW_WORKER_UNHANDLED_FAILURE
  failure.message: "unable to find workflow type: teleframe:tstore prune. Supported types: [PingWorkflow]"
  identity: "roadrunner:default:88aab008-..."
```

Same for the sweep (`teleframe:tstore sync`) and for the backup arm (`StoreBackupWorkflow`, reason
`unable to find workflow type: StoreBackupWorkflow. Supported types: [PingWorkflow]`).

**What this closes.** The V1.3/V1.6 residual was *"a recurrence is proven to reach the service and not
to fire on a server."* The second half is now closed **on a live server**: a real, armed, recurring
schedule on a real Temporal server genuinely fires and genuinely dispatches, and the dispatch outcome
is observable per-tick with a typed cause. That is the proof the residual said was missing.

**What this does NOT close — and the honest remainder.** The ticks fail, because the only worker on
the `default` task queue is a Go RoadRunner worker serving `[PingWorkflow]`; no PHP worker is running.
So what is proven is *"the server fires and dispatches"*, **not** *"the package's activity runs"*.
The activity-execution half stays open, and the reason is now concrete and fixable rather than
mysterious: **there is no RoadRunner binary on this machine**, which the Temporal PHP SDK requires to
run a worker (`WorkerFactory::create()` defaults to `Goridge::create()`; `command -v rr` → nothing;
`ls /usr/local/bin | grep -i rr` → nothing but unrelated `terraform-ls`).

I attempted the full dispatch anyway, on an **isolated** task queue (`tf-evidence-probe-queue`, never
`default`, so the shared worker and the `brain_production` namespace were untouched). The package's
own entrypoint reports the SDK present and all 5 types served:

```
$ timeout -k 5 30 php bin/teleframe-worker --describe --task-queue=tf-evidence-probe-queue
Temporal worker task queue: tf-evidence-probe-queue
Workflow types served (5): teleclient.notify.check-no-show, teleframe.notify.check-no-show,
  teleframe:tstore backup, teleframe:tstore prune, teleframe:tstore sync
Activity types served (5): teleframe.app.run-call, teleframe.notify.check-no-show,
  teleframe.store.backup-dump, teleframe.store.hot-cache-prune, teleframe.store.registry-sweep
The Temporal PHP SDK is installed.
```

The live server accepted my probe's workflow type and scheduled a task for it
(`WorkflowExecutionStarted` → `WorkflowTaskScheduled`, type `teleframe:tstore prune`), which is
server-side acceptance of the type string. It could not run: no worker to poll the queue, because
RoadRunner is absent. **My three probe workflows were terminated and cleaned up** — verified absent
from `temporal workflow list`.

So: **server-side dispatch PROVEN. Activity execution NOT proven** — blocked on a missing RoadRunner
binary, not on a Telegram method.

### 4.2 A genuine live finding, reported not fixed

The backup schedule on the live server is armed as **`StoreBackupWorkflow`** — a bare PHP class name.
The package emits a different string:

```
$ grep -n "backup-dump" -A 4 src/Teleframe/Store/Backup/BackupScheduleSpec.php
'backup-dump' => [
    'interval_seconds' => $this->intervalSeconds,
    'activity' => 'teleframe:tstore backup',
],
```

```
$ grep -rn "'StoreBackupWorkflow'\|\"StoreBackupWorkflow\"" src/ bin/ tests/
(no output)
```

**CORRECTION (2026-10-01, verified by the orchestrator): this finding is WRONG and is
retracted.** The lane's grep was `'StoreBackupWorkflow'\|"StoreBackupWorkflow"` — quoted
strings. The package never *arms* that name; it arms the catalog type
`'teleframe:tstore backup'` (WorkflowTypeCatalog::STORE_BACKUP), which is the correct
behaviour. The lane then read its own empty grep result as "nothing serves this type",
when the serving side is a class reference and not a string literal at all:

```
$ grep -rn "StoreBackupWorkflow" src/ --include=*.php
src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php:40:final class StoreBackupWorkflow
src/Teleframe/Store/Schedules/Worker/TemporalWorker.php:315:            StoreBackupWorkflow::class,

$ grep -oE "teleframe:[a-z ]+" src/Teleframe/Store/Schedules/Worker/StoreBackupWorkflow.php
teleframe:tstore backup
```

The workflow class exists, it declares exactly the type the schedule spec emits
(`BackupScheduleSpec.php:18`), and the worker registers it
(`TemporalWorker.php:315`). There is no bug here.

The live server's `unable to find workflow type` error is therefore a DEPLOYMENT
fact, not a code defect: the running server has only `PingWorkflow` registered
because **no RoadRunner worker is running** (`command -v rr` → not installed; there
is no `roadrunner.php`/worker entry script in this repository at all). The
TemporalWorker registers 6+ workflow types including this one, and would serve them
once a worker process exists to register them.
one file, and it may be another project's schedule.

---

## 5. The warm lane — NOT run, deliberately

I did **not** run `bin/warm-local.sh`. Reasons, in order of weight:

1. **I did not need a live Telegram result.** Every V1.1/V1.3/V1.5 question above is settled by
   `refusalReason()` and the schema's parameter/return types (§1.1, §2) — none of which touches the
   account. The one residual that a live call *could* have informed needs a refused method anyway.
2. **It would have failed a claim for an unrelated reason.** The lane asserts
   `git status in the package is clean` (`bin/warm-live-host.php`), and the ledger shows that exact
   claim failing once before, on a dirty file. My untracked evidence file would have tripped it,
   burning a real quota spend to record a false negative.
3. Ledger state, for the record — HEAD is **not** in the ledger, so Fence 1 would have permitted a run:

```
$ python3 -c "... [e['sha'][:8]+' '+e['result'] ...]"
2c7e6348 passed
a4893a31 passed
2682f139 passed
80743eb7 failed
766dc917 passed

$ git rev-parse --short HEAD
867ab077
```

HEAD `867ab077` ≠ any ledger row. For completeness, the prior `failed` row carries a note that is
itself evidence of the hazard: `"git status in the package is clean: the warm lane dirtied the package
repo:  M bin/warm-local.sh"`.

---

## 6. Recommendations needing the operator's decision

1. **Install RoadRunner on this machine** (or point the worker at an existing RoadRunner). This is the
   *only* thing standing between the current state and a full live proof for V1.3/V1.6 activity
   execution. Recommendation: **yes, install it** — it closes the remaining half of two residuals
   without touching `LiveEndpointPolicy` and without touching the Telegram account. It is also a
   prerequisite for the package's own `bin/teleframe-worker` to be useful on this host at all.

2. **Fix the stale `config/live-endpoint-policy.php` reference** in `.warm-ledger.json` `_comment` —
   the file does not exist; the policy is `src/Teleframe/Warm/LiveEndpointPolicy.php`. Recommendation:
   **repoint the comment** (not create a config file), since the policy is deliberately code-only and
   a second source of truth for a blast-radius boundary is exactly the risk.

3. **[RETRACTED — was a false positive; see the CORRECTION above.]** The armed
   `StoreBackupWorkflow` schedule on 127.0.0.1:7233 — the workflow class EXISTS and is
   REGISTERED (`TemporalWorker.php:315`); the only reason the server reports
   `unsupported` is that no RoadRunner worker process is running to register it. The
   action is "run a worker", not "fix code":
   this package no longer emits, so it can never be served. Recommendation: **check whether it is
   ours before changing anything**; it may belong to another stack on that shared server, and deleting
   someone else's schedule is not mine to do.

---

## 7. Explicitly NOT done

- `LiveEndpointPolicy::LIVE_SAFE` **unchanged**. No method added. Per instruction, the three methods a
  closing would need (`messages.getDialogs`/`getHistory`, `updates.getState`) are **documented as a
  recommendation only** — widening the allowlist to make a test pass trades a skipped test for a
  possible account.
- No raw RPC, no `bin/prove-real-account.php`, no `composer warm`. No session string, auth key or
  api_hash printed; the `.env` was only ever tested for a **count** of bot-token lines (`grep -c`).
- No commit, no push. `git status --short` shows only this file.