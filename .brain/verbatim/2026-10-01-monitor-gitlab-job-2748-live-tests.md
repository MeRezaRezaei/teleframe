You are an L2 monitoring agent with ONE job: watch GitLab job 2748 (`warm-live-host`) to completion — the job that verifies the Teleframe package against a REAL Telegram account, which is the owner's final proof it works in a real app. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id: ci-2748b-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-2748b-watch

CHILD LEVEL: L2. Watch and report ONLY. Change NOTHING: do NOT play, retry, cancel or delete any job; do NOT push, commit, or edit files; read-only git only (`git log --oneline -1`, `git ls-tree`, `git show`).

THE JOB: project 4 (MeRezaRezaei/teleframe), host gitlab.pubg-sell.ir, job 2748, name `warm-live-host`, pipeline 897, stage warm, commit dc6c2919. It is CONFIRMED RUNNING (`status: running`, `started_at: 2026-10-01T04:26:40.803Z`). DO NOT PLAY IT AGAIN — a previous attempt at playing did not take, which is why this brief is explicit about it.

COMMANDS (export host first; bound EVERY one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/jobs/2748" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['status'],d.get('duration'),d.get('failure_reason'))"
    timeout -k 5 120 glab api "projects/4/jobs/2748/trace" | sed 's/\x1b\[[0-9;]*m//g'
Poll status every 60s while created/pending/running/waiting_for_resource/preparing. STOP at success/failed/canceled/skipped. Ceiling 50 minutes — this job runs `composer create-project` for a fresh Laravel plus a full dependency resolve, so it is slow.

WHY IT MATTERS: three previous warm runs all failed every MTProto test with "Telegram API ID and API Hash are required". The cause was found to be bin/test-e2e.php falling back to getenv('TG_API_ID') when it should have used its own TELEGRAM_API_ID name, so the id silently resolved to 0. That is fixed in commit eea3e38e, which IS an ancestor of this commit. So the one question is: does the session now authenticate and do the live calls pass?

REPORT in this order, quoting the trace VERBATIM:

1. Final job status, duration, failure_reason.

2. THE FENCES — quote each if present, or state clearly it did not appear:
   - "not yet warmed" or "ALREADY WARMED"
   - "session present (N bytes)"
   - "N methods are live-eligible: ..."
   - "verified: destructive methods are refused by this process"
   - "credentials written into the host .env (values never echoed)"
   - the policy INVENTORY line (now labelled as an inventory, not a gate)

3. EVERY claim line verbatim with PASSED/FAILED. The decisive one is:
   "the live suite runs and passes against the real session"

4. THE LIVE SUITE OUTPUT, verbatim and IN FULL — every `[TEST n] ... PASSED` / `... FAILED`, every `└─ Error:` line, and the final `Test Results: X/Y Passed`. Previous runs scored 1/5 with four credential errors. State the new score and compare it explicitly.

5. THE FINAL RESULT block verbatim, including "recorded in the warm ledger: <sha> -> <result>".

6. If FAILED: the exit code and which it means — 0 = every claim proved, 1 = a claim failed (package wrong), 2 = environment missing, 3 = network, 4 = lane dirtied the package repo — plus the evidence. Say plainly whether this is a PACKAGE defect or a CREDENTIAL/ENVIRONMENT problem, because they need different responses.

7. `.warm-ledger.json` — does it exist on main now? Give the exact git commands you ran and their output.

IF IT PASSES, also report the concrete facts the owner needs:
 - how many live Telegram calls succeeded, and which endpoints
 - whether the session genuinely AUTHENTICATED (i.e. reached real Telegram responses, not just a local error)
 - whether any destructive endpoint was attempted or refused

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- NEVER print, echo or reproduce the Telegram session value, api hash, or any credential. If a trace shows one unredacted, say WHERE and quote only enough to identify it — never the value.
- Do NOT play/retry/cancel any job. Do NOT push, commit or edit. Do NOT run composer verify, phpunit, or any Telegram-touching command locally.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT propose a patch. Reporting is the job; the parent decides what to fix.

DELIVERABLE: the report above in full, trace quotes verbatim. If a ceiling is hit, say exactly that plus the last observed status.

Job reached a terminal state. Report follows.

---

## 1. Final job status

```
failed 206.894275 script_failure
```
GitLab trailer: `2026-10-01T04:30:07.426399Z 00E ERROR: Job failed: exit code 1`

## 2. THE FENCES (verbatim, all present)

```
── Fence 1 — the commit has not already been warmed
   not yet warmed — proceeding

── Preconditions — a session exists, and we are about to touch it
   session present (680 bytes), api id/hash present

── Fence 2 — the live endpoint policy
   6 methods are live-eligible: users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword
   verified: destructive methods are refused by this process
```
"ALREADY WARMED" did **not** appear (correct — this commit had not been warmed).

Credentials line (in Claim 1):
```
   credentials written into the host .env (values never echoed)
```

Policy INVENTORY line, verbatim:
```
      policy inventory: 1 method name(s) referenced — DENIED and NOT CALLED, only present as fixtures: auth.sendCode
      (an inventory, not a gate: naming a method is not calling it. Enforcement is the Fence-2 allowlist plus a policy check at the call site.)
```

No credential values appeared unredacted anywhere in the trace. The session appears only as `session present (680 bytes) — value never printed`; api id/hash only as "present".

## 3. Claim lines verbatim

```
── Claim 1 — a fresh Laravel app installs this package
   host created
   package installed into the host (copied, not symlinked)
   credentials written into the host .env (values never echoed)
   the package is present in the host vendor tree ...
      PASSED (0.0s)  vendor/merezarezaei/teleframe

── Claim 2 — the host boots with the package registered
   the host artisan boots and lists teleframe commands ...
      PASSED (0.4s)  22 teleframe commands registered
   the console kernel boots without a live connection ...
      PASSED (1.6s)  doctor returned rather than hanging

── Claim 3 — live checks, every one of them on the allowlist
   the live suite runs and passes against the real session ...
      policy inventory: ...
      FAILED  the live suite reported failures (exit 1)

── The package repository was not modified by this lane
   git status in
