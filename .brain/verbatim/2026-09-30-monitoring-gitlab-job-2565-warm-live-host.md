You are an L2 monitoring agent with ONE job: watch GitLab job 2565 (`warm-live-host`) — the only job in this project that touches a REAL Telegram session — and report exactly what it did. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id is: ci-2565-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-2565-watch

CHILD LEVEL: L2. Watch and report ONLY. You must NOT: run any command that talks to Telegram, retry or play any job, push, commit, edit any file, or run any git command other than `git log --oneline -1`. You change nothing.

THE JOB: project 4 (MeRezaRezaei/teleframe), host gitlab.pubg-sell.ir, job id 2565, name `warm-live-host`, pipeline 867, stage warm, commit c529f313. It was `manual`/`waiting_for_resource` at dispatch and has been PLAYED, so it should now run.

COMMANDS (export host first; bound EVERY one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/jobs/2565" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['status'],d.get('duration'),d.get('failure_reason'))"
    timeout -k 5 120 glab api "projects/4/jobs/2565/trace" | sed 's/\x1b\[[0-9;]*m//g'
Poll the status every 60s while it is created/pending/running/waiting_for_resource/preparing. STOP at success/failed/canceled/skipped. Ceiling 45 minutes (this job installs a fresh Laravel app, so it is slow — composer create-project plus a full dependency resolve).

WHEN TERMINAL — THIS IS THE PART THAT MATTERS — report these IN ORDER, quoting the trace VERBATIM:

1. Final job status, duration, and failure_reason if any.

2. THE FENCES. Quote these lines exactly if they appear, because they are the whole safety design:
   - "ALREADY WARMED" (if present, the lane refused to re-run — that is a SUCCESS of the dedupe fence, not a failure)
   - the line "not yet warmed — proceeding"
   - the policy line counting live-eligible methods, and "verified: destructive methods are refused by this process"
   - "policy checked N live method name(s) — all allowed"
   Give me each one verbatim or state clearly that it did not appear.

3. EVERY CLAIM line. The lane prints one line per claim with PASSED or FAILED. Quote each one verbatim, e.g.:
   - "the package is present in the host vendor tree"
   - "the host artisan boots and lists teleframe commands"
   - "the host console kernel boots without a live connection"
   - "the live suite runs and passes against the real session"
   - "git status in the package is clean"
   If a claim FAILED, quote the exact error message.

4. THE FINAL SUMMARY BLOCK verbatim — the RESULT line, the "recorded in the warm ledger: <sha> -> <result>" line, and any failure list.

5. THE EXIT-SEMANTICS LINE. If the job failed, work out which exit code it returned and what that MEANS, using these documented meanings:
     0 = every claim proved | 1 = a claim FAILED, the package is wrong
     2 = environment missing something (e.g. no session) | 3 = NETWORK, the runner could not reach the internet
     4 = the lane dirtied the package repo
   Report which one it was and quote the evidence. A NETWORK failure (3) is NOT a package verdict — say so explicitly if that is what happened.

6. Whether `.warm-ledger.json` exists in the repo on main now (read-only check: `git show origin/main:.warm-ledger.json` style, or `git ls-tree main --name-only | grep warm`). If it exists, show its CONTENT — it is a commit index, it contains NO secrets by design, and seeing the record proves the dedupe fence will work next time.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- NEVER print, echo, or reproduce the Telegram session value or any credential. The trace is masked by GitLab; if any value ever appears unredacted, say WHERE and quote only enough to identify it — never the value itself.
- You change NOTHING: no retry, no play, no push, no commit, no edits, no git writes.
- Do NOT run composer verify or phpunit locally, and do NOT run any Telegram-touching command.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT propose a patch. Reporting is the job.

DELIVERABLE: the report above in full, trace quotes verbatim. If still running at the ceiling, say exactly that plus the last status.

I'll start with the heartbeat, then check the job.

Heartbeat is live. Now the job status.

Job is `running` (46s so far, no failure_reason). Polling.

Terminal: `failed`. Pulling the trace.

Now the read-only ledger check.

# Report — GitLab job 2565 `warm-live-host` (project 4, pipeline 867, commit `c529f313`)

Reached terminal state well inside the 45-minute ceiling. No retry, no play, no edits, no writes. Full trace retained at `/tmp/trace2565.txt` (666 lines).

---

## 1. Final job status

```
failed 135.995806 script_failure
```

- **Status:** `failed`
- **Duration:** `135.995806` s (~2m16s of job body; the trace shows the script itself ran ~76s)
- **failure_reason:** `script_failure`
- Runner's own line: `ERROR: Job failed: exit code 1`

---

## 2. THE FENCES

Three of the four requested lines are present. Verbatim, with timestamps stripped:

**Fence 1 — the commit has not already been warmed**
```
── Fence 1 — the commit has not already been warmed
   not yet warmed — proceeding
```
Present. The dedupe fence did **not** refuse — this is the first warm of `c529f313`, which is the expected result for a first run.

**Preconditions — a session exists, and we are about to touch it**
```
── Preconditions — a session exists, and we are about to touch it
   session present (680 bytes), api id/hash present
```
All three CI variables were present, so the preconditions gate passed and the lane did proceed to touch the real session. No exit-2 path was taken.

**Fence 2 — the live endpoint policy** (the policy line counting live-eligible methods)
```
── Fence 2 — the live endpoint policy
   6 methods are live-eligible: users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword
   verified: destructive methods are refused by this process
```
Both lines present.

**`policy checked 0 live method name(s) — all allowed`**
```
   policy checked 0 live method name(s) — all allowed
```
Present, but note the count is **0** — see §5, this is the crux of the failure.

**`ALREADY WARMED`** — did not appear (correct; the lane was not deduplicated away).

---

## 3. Every CLAIM line, verbatim

**Claim 1 — a fresh Laravel app installs this package**
```
   the package is present in the host vendor tree ...
      PASSED (0.0s)  vendor/merezarezaei/teleframe
```
Supporting: `host created`, `package installed into the host (copied, not symlinked)`

**Claim 2 — the host boots with the package registered**
```
   the host artisan boots and lists teleframe commands ...
      PASSED (0.4s)  22 teleframe commands registered
   the console kernel boots without a live connection ...
      PASSED (2.0s)  doctor returned rather than hanging
```

**Claim 3 — live checks, every one of them on the allowlist** — **THIS IS THE FAILURE**
```
   the live suite runs and passes against the real session ...
      policy checked 0 live method name(s) — all allowed
```
Then the live suite output:
```
=======================================================
 Teleframe Low-Level End-to-End Live Verification
=======================================================

[TEST 1] User MTProto: Connect to DC with saved session ... FAILED
  └─ Error: Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.
[TEST 2] User MTProto: Fetch self user profile (users.getUsers) ... FAILED
  └─ Error: Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.
[TEST 3] Live Exception: PHONE_NUMBER_INVALID guidance on bad phone format ... FAILED
  └─ Error: Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.
[TEST 4] Live Exception: USER_ID_INVALID guidance on invalid inputUser ... FAILED
  └─ Error: Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.
[TEST 5] Bot Client: Invalid Token HTTP Error Guidance (Simulated) ... PASSED
  └─ Caught expected HTTP Bot API Exception (Code 401): Telegram Bot API [401]: Unauthorized

=======================================================
 Test Results: 1/5 Passed
=======================================================

      FAILED  the live suite reported failures (exit 1)
```
**Exact error message, identical on all four failures:**
`Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.`

**The package repository was not modified by this lane**
```
   git status in the package is clean ...
      PASSED (0.2s)  clean
```

---

## 4. THE FINAL SUMMARY BLOCK, verbatim

```
=======================================================
 RESULT: FAILED — 4 passed, 1 failed
  - the live suite runs and passes against the real session: the live suite reported failures (exit 1)
 recorded in the warm ledger: c529f313a607b99dcc6725113944176f3aee0846 -> failed
=======================================================
```

No separate "failure list" block beyond that single bullet.

---

## 5. The exit-semantics verdict

**This was exit code 1 — a claim FAILED, meaning the package is judged wrong. It is NOT a network failure (3) and NOT a missing-environment failure (2).**

Evidence for each of the four documented meanings:

- **Not 2 (environment missing something).** The preconditions gate passed and the lane explicitly reported the variables present: `session present (680 bytes), api id/hash present`. The CI-variable guards at the top of the script (`test -n "${TELEGRAM_USER_SESSION:-}"`, `${TELEGRAM_API_ID:-}`, `${TELEGRAM_API_HASH:-}`) each carried an `exit 2` fallback that was not taken — the script proceeded past them to `php bin/warm-live-host.php`.
- **Not 3 (NETWORK).** The runner reached packagist — the trace shows a full successful `composer create-project` with hundreds of packages downloaded and installed (`Locking`/`Downloading`/`Installing` lines for the whole Laravel dependency tree, ending `Use the \`composer fund\` command to find out more!`). The one outbound call that *did* complete in the live suite also completed over the network: TEST 5 got back a real HTTP response, `Telegram Bot API [401]: Unauthorized`. A dead network could not produce a 401 from Telegram.
- **Not 4 (lane dirtied the package repo).** The cleanliness claim passed: `git status in the package is clean ... PASSED (0.2s)  clean`.
- **It is 1.** The runner confirms it: `ERROR: Job failed: exit code 1`, and the summary attributes it to the failed claim: `the live suite reported failures (exit 1)`.

**What the failure actually is, from the evidence:** the real Telegram session and api id/hash *were* available to the lane, but the package under test in the fresh host app could not see them — every MTProto entry point aborted at the credential-resolution step with `Telegram API ID and API Hash are required. Pass them to user() or configure defaults in config/teleframe.php.` The corroborating signal is `policy checked 0 live method name(s) — all allowed`: the policy enumerated 6 live-eligible methods in Fence 2, yet 0 live method names were checked by the time the suite failed — the tests died before reaching the point where a method name is recorded, i.e. on the credential guard rather than on any allowlist rejection. So the transport never got as far as making an MTProto call, and no allowlist rule was ever the cause. Only the simulated bot test (which needs no session) passed, giving `Test Results: 1/5 Passed`.

**One earlier trace line is worth flagging as environmental noise, not the cause:** `Failed to extract cache` and `Removing .phpunit.result.cache` near the top — cache extraction failed, then the build continued. The job ran the whole script regardless, so this did not determine the outcome.

---

## 6. `.warm-ledger.json` in the repo

**It does not exist on `main`, nor on any remote branch.** All three read-only checks agree:

```
$ git ls-tree main --name-only | grep -i warm
(no match — grep exit 1)

$ git show origin/main:.warm-ledger.json
fatal: path '.warm-ledger.json' does not exist in 'origin/main'

$ for b in <every remote branch>; do git ls-tree "$b" --name-only | grep warm-ledger; done
(no match on any remote branch)
```

`git log --oneline -1` confirms the worktree is at the job's commit:
```
c529f313 scope the session to the warm environment; it was in every CI job
```

So the lane **did** record the run — the trace shows `recorded in the warm ledger: c529f313a607b99dcc6725113944176f3aee0846 -> failed` — but that record is **not committed to any branch in this repository's remotes**. Consequences worth stating plainly: the dedupe fence's persisted state is not in version control, so the ledger cannot currently be read back as a commit index, and there is nothing in the repo that will make the next run of `c529f313` short-circuit. I am reporting this as an observation, not proposing a fix.

---

## Credentials

No credential value appeared unredacted anywhere in the trace. The session was referenced only as the masked size `session present (680 bytes)`; the api id/hash only as the boolean `api id/hash present`. Nothing required redaction by me, and I have reproduced no secret.

## Bottom line

The safety design worked exactly as intended: Fence 1 admitted a genuinely new commit, the preconditions confirmed a real session was present, and Fence 2 confirmed destructive methods are refused. The lane touched the real session only after all three gates, and left the package repo clean. The **package** then failed its verdict: 4 claims passed, and the live-session claim failed with exit 1 because the package could not resolve its api id/hash inside the fresh host app. This is a real package verdict, not a network artifact and not a missing-variable artifact.
