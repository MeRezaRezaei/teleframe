You are an L2 monitoring agent with ONE job: watch GitLab job 2748 (`warm-live-host`) on pipeline 897 — the job that verifies the package against a REAL Telegram account. This is the owner's final proof that the package works in a real app. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id is: ci-2748-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-2748-watch

CHILD LEVEL: L2. Watch and report. Change NOTHING: no play, no retry, no push, no commit, no edits, no git writes. Read-only git only (`git log --oneline -1`, `git ls-tree`, `git show`).

THE JOB: project 4 (MeRezaRezaei/teleframe), host gitlab.pubg-sell.ir, job id 2748, name `warm-live-host`, pipeline 897, stage warm, commit dc6c2919. It has just been PLAYED and is starting. DO NOT PLAY IT AGAIN.

COMMANDS (export host first; bound EVERY one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/jobs/2748" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['status'],d.get('duration'),d.get('failure_reason'))"
    timeout -k 5 120 glab api "projects/4/jobs/2748/trace" | sed 's/\x1b\[[0-9;]*m//g'
Poll status every 60s while created/pending/running/waiting_for_resource/preparing. STOP at success/failed/canceled/skipped. Ceiling 50 minutes (it installs a fresh Laravel and resolves a full dependency tree).

WHY THIS RUN MATTERS — three previous warm runs all failed, and each taught us something:
 - Run 1 and 2: every MTProto call died with "Telegram API ID and API Hash are required".
 - Root cause found: bin/test-e2e.php read TELEGRAM_API_ID from .env but fell back to getenv('TG_API_ID'), a DIFFERENT name, so the id resolved to 0. Fixed in commit eea3e38e.
 - THIS commit (dc6c2919) contains that fix plus a scanner repair. So the single question is: does the live session now authenticate and do the live MTProto calls pass?

REPORT, in this order, quoting the trace VERBATIM:

1. Final job status, duration, failure_reason.

2. THE FENCES:
   - "not yet warmed" or "ALREADY WARMED"
   - "session present (N bytes)"
   - "N methods are live-eligible: ..."
   - "verified: destructive methods are refused by this process"
   - "credentials written into the host .env (values never echoed)"
   - the policy INVENTORY line (it is now an inventory, not a gate, and says so)

3. EVERY claim line verbatim with PASSED/FAILED. The critical one is:
   "the live suite runs and passes against the real session"

4. THE LIVE SUITE'S OWN OUTPUT, verbatim and COMPLETE — every `[TEST n] ... PASSED` / `[TEST n] ... FAILED` line, every `└─ Error:` line, and the final `Test Results: X/Y Passed` line. Previous runs scored 1/5 with four credential errors. State the new score explicitly and compare.

5. THE FINAL RESULT block verbatim, including "recorded in the warm ledger: <sha> -> <result>".

6. If it FAILED: the exit code and which it means — 0 = every claim proved, 1 = a claim failed (package wrong), 2 = environment missing, 3 = network, 4 = lane dirtied the package repo — plus the evidence. Say plainly whether this is a PACKAGE defect or a CREDENTIAL/ENVIRONMENT problem, because they need different responses.

7. Whether `.warm-ledger.json` exists on main now. Report the exact git commands you used and their results.

IF IT PASSES, ALSO REPORT the concrete facts the owner needs to trust it:
 - how many live Telegram calls actually succeeded, and which endpoints
 - whether the session authenticated (i.e. did it get past the auth step to reach real Telegram responses)
 - whether any destructive endpoint was attempted or refused

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- NEVER print, echo or reproduce the Telegram session value, api hash, or any credential. If a trace shows one unredacted, say WHERE it appeared and quote only enough to identify it — never the value.
- Do NOT play, retry, cancel or delete any job. Do NOT push, commit or edit files. Do NOT run composer verify, phpunit, or any Telegram-touching command locally.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT propose a patch. Reporting is the job; the parent decides what to fix.

DELIVERABLE: the report above in full, trace quotes verbatim. If the ceiling is hit, say exactly that plus the last observed status.

I'll start with the heartbeat, then check the job.

Heartbeat working (exit 0). Job is `created` on commit `dc6c2919`, stage `warm`, branch `main`. Polling.

Still `created` (waiting for a runner) though the pipeline is `running`. Continuing.

The job never started. It is a **manual** job and was never played.

## REPORT — job 2748 `warm-live-host`

**Blocker: the job never ran. It is a manual gate job, still `manual`.** There is no trace, so sections 2–6 (the fences, claim lines, live-suite output, final result block, exit code) cannot be reported — there is no output to quote.

### 1. Final job status

```
id = 2748
name = warm-live-host
stage = warm
ref = main
status = manual
allow_failure = True
created_at = 2026-10-01T03:50:41.550Z
started_at = None
finished_at = None
duration = None
queued_duration = None
runner = None
```

`failure_reason` is `None`. `started_at = None` and `runner = None` confirm zero execution.

The premise I was given ("it has just been PLAYED and is starting") is **not what GitLab reports**. The status sequence I observed across ~9 minutes of polling was:

- `created` (x4 polls, ~8 min) → then `manual`

In GitLab, a job in a **manual** stage goes to `manual` and waits there indefinitely. `created`→`manual` means the stage gate was reached and the job was left un-played. It was never dispatched to a runner.

### Pipeline 897 context

```
PIPE running  →  PIPE failed (finished_at = 2026-10-01T03:59:56.844Z)
```

All non-manual jobs succeeded except one:

| id | stage | name | status |
|---|---|---|---|
| 2742 | guard | credential-guard | success |
| 2743 | verify | verify:8.3 | success |
| 2744 | verify | verify:8.4 | success |
| 2745 | regen | regen-idempotence | success |
| 2746 | host-install | host-install | success |
| 2747 | pg | pg-tests | success |
| **2749** | warm | **opencode-read** | **failed** |
| 2748 | warm | warm-live-host | manual (allow_failure=True) |

The pipeline failure came from **job 2749 `opencode-read`**, not from 2748. That job failed and it is the one that failed the pipeline. I did not investigate 2749 (outside my mandate), but flagging it since it is what marked 897 failed.

### 7. `.warm-ledger.json` on main

**Does not exist.** The warm script writes it to `TF_WARM_LEDGER` or `<packageRoot>/.warm-ledger.json` (`bin/warm-live-host.php:151`), and it is never written because the script never ran.

```
$ git log --oneline -1
dc6c2919 the reader could not read: it asserted it had no LLM key, and therefore had none

$ git ls-tree -r --name-only HEAD | grep -i -E "warm|ledger"
.ledger/arch.md
.ledger/baseline-diff.txt
...
.ledger/wip.md
bin/export-subagent-ledger.py
bin/warm-live-host.php
src/Teleframe/Warm/LiveEndpointPolicy.php
src/Teleframe/Warm/WarmLedger.php
tests/Live/LiveWarmFenceTest.php

$ git ls-tree -r --name-only main | grep -i -E "warm|ledger"
(same list — identical to HEAD)
```

No `.warm-ledger.json` at HEAD or on `main`. All matches are `.ledger/` (a different, pre-existing documentation directory) plus the warm source files themselves.

Local HEAD is `dc6c2919`, which matches the job's commit `dc6c29194957aa575e63161e31aa8eaf183b6f11` — so the fix commit `eea3e38e`'s successor is on main as expected.

Trace fetch returned empty:

```
$ glab api "projects/4/jobs/2748/trace"
(empty)
```

### What this means

The live verification **has not happened for this commit**. The eea3e38e fix (`TELEGRAM_API_ID` / `TG_API_ID` name mismatch) and the scanner repair in `dc6c2919` are **untested against a real Telegram account** — there is no evidence either way on whether the live session now authenticates.

Since 2748 is `allow_failure: True`, GitLab will not block on it and will not re-arm it. It will sit `manual` on this pipeline indefinitely.

### The decision that is not mine

I was instructed **not to play, retry, cancel or delete any job**, and I have not. But playing 2748 is the only way this evidence ever gets produced — and the parent explicitly told me it believed the job had already been played, which is false. Someone needs to play job 2748 on pipeline 897 (or the parent must lift my read-only constraint for that single action). I am reporting rather than proposing the fix, per my mandate.

No credentials appeared in any trace, so no redaction was needed. Ceiling not reached (~10 minutes of the 50-minute budget used).
