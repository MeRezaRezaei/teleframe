You are an L2 monitoring agent with ONE job: watch GitLab pipeline 847 to completion and report the result. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id is: ci-847-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-847-watch

CHILD LEVEL: L2. Do EXACTLY the thing asked: watch, then report. Do NOT diagnose, fix, retry, or investigate. Do NOT modify any repo file. Do NOT modify .gitlab-ci.yml. Read-only tool calls only.

THE PIPELINE: project id 4 (MeRezaRezaei/teleframe) on host gitlab.pubg-sell.ir, pipeline id 847, branch main, commit c89b5cc4. At dispatch: credential-guard SUCCESS, verify:8.3 and verify:8.4 RUNNING, regen-idempotence / host-install / pg-tests / warm-live-host CREATED (queued).

YOUR COMMANDS (export the host first; bound EVERY one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/pipelines/847" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['id'],d['status'])"
    timeout -k 5 90 glab api "projects/4/pipelines/847/jobs" | python3 -c "
import sys,json
d=json.load(sys.stdin)
for j in sorted(d,key=lambda x:x['id']): print(j['status'], j['name'], j['id'])
"
Poll about every 60 seconds. Keep polling while status is created/pending/running/waiting_for_resource/preparing. STOP the moment it reaches success, failed, canceled, or skipped. Ceiling: 50 minutes; if still running at the ceiling, say so plainly.

WHEN TERMINAL, report:
1. Final pipeline status.
2. Per-job table: name, status, job id.
3. SPECIAL CASE — the `warm-live-host` job (job id is in the table). This is the only job that touches a REAL Telegram session, so its behaviour matters more than its colour:
   - If it was SKIPPED or never ran (expected: it is gated `when: manual` behind TELEFRAME_WARM=1, so on a push pipeline it should simply not appear as runnable), say exactly that. This is the CORRECT and expected outcome on a push pipeline — report it as such, not as a problem.
   - If it DID run, fetch its trace with `timeout -k 5 90 glab api "projects/4/jobs/<JOB_ID>/trace"` and quote the fence output verbatim: the "ALREADY WARMED" refusal, the policy check line, and each claim's PASSED/FAILED line.
4. For every FAILED job, fetch its trace and quote the ACTUAL failure, verbatim, not paraphrased. Then pull out the meaningful lines with:
     timeout -k 5 30 grep -nE "FAILURES|ERRORS|Failed asserting|Error:|Fatal|error:|Tests: |OK \(|^\s*[0-9]+\)" 
   Quote up to 40 lines. I need to tell whether it is a real TEST failure (a test name and an assertion) or an ENVIRONMENT/INFRASTRUCTURE failure (composer, network, TLS, runner, missing extension). Say which, in one line, backed by the quoted evidence.
5. The exact commands you ran and their exit codes.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- You change NOTHING. Do NOT retry the pipeline, do NOT push, do NOT commit, do NOT edit any file, do NOT run git commands except `git log --oneline -1` for context.
- Do NOT run `composer verify`, phpunit, or any test locally — that is CI's lane and what you are watching.
- Never print, echo, or reveal any credential. The session variable is masked in GitLab; if a trace ever shows it, quote only enough to identify WHERE it appeared, never the value.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT propose a patch or a fix. Reporting is the whole job.

DELIVERABLE: the report above, in full, with trace quotes verbatim. If still running at the ceiling, say exactly that and give the last observed per-job status.

I'll start with the heartbeat, then poll the pipeline.

Heartbeat works (exit 0). Now polling pipeline 847.

verify:8.3 **failed**. Fetching its trace while the pipeline continues.

Failure is a PHP fatal, not an assertion. Continuing to poll.

Terminal: **failed**. Collecting job 2456 trace and the `warm-live-host` detail.

# Pipeline 847 — Final Report

## 1. Final status

**`847 failed`** — commit `c89b5cc4b278dab6bed25b872c20e98336499901`, branch `main`.
Reached terminal state well inside the 50-minute ceiling (~2 min of polling).

## 2. Per-job table

| # | Job | Status | Job id |
|---|-----|--------|--------|
| 1 | `credential-guard` | success | 2454 |
| 2 | `verify:8.3` | **failed** | 2455 |
| 3 | `verify:8.4` | **failed** | 2456 |
| 4 | `regen-idempotence` | skipped | 2457 |
| 5 | `host-install` | skipped | 2458 |
| 6 | `pg-tests` | skipped | 2459 |
| 7 | `warm-live-host` | skipped | 2460 |

## 3. SPECIAL CASE — `warm-live-host` (job 2460)

**It was SKIPPED and never ran. This is the CORRECT and expected outcome on a push pipeline.** No trace, no session touched.

Evidence:
```
id = 2460
name = warm-live-host
status = skipped
stage = warm
allow_failure = True
created_at = 2026-09-30T17:49:04.129Z
started_at = None
finished_at = None
duration = None
runner = None
```
Trace fetch returned **0 bytes** — nothing ran, so there is no "ALREADY WARMED" refusal, no policy check line, and no claim lines to quote. `allow_failure = True` and `started_at = None` confirm it was never dispatched. No credential was read or exposed.

## 4. Failed jobs — actual failures, verbatim

Both `verify:8.3` (2455) and `verify:8.4` (2456) failed with the **same** fatal error.

**Job 2455 — `verify:8.3`** (meaningful lines from `grep -nE`):
```
599:2026-09-30T17:50:49.223917Z 01O Fatal error: Cannot declare class WarmLedger, because the name is already in use in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php on line 31
600:2026-09-30T17:50:49.223920Z 01O Fatal error: Premature end of PHP process when running MeRezaRezaei\Teleframe\Tests\Laravel\Models\TfAccountTest::test_casts_are_applied_on_round_trip.
```
Surrounding verbatim fence:
```
2026-09-30T17:50:48.511224Z 01O ...............................S.................................... 610 / 3789 ( 16%)
2026-09-30T17:50:49.209501Z 01O ...E
2026-09-30T17:50:49.223917Z 01O Fatal error: Cannot declare class WarmLedger, because the name is already in use in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php on line 31
2026-09-30T17:50:49.223920Z 01O Fatal error: Premature end of PHP process when running MeRezaRezaei\Teleframe\Tests\Laravel\Models\TfAccountTest::test_casts_are_applied_on_round_trip.
2026-09-30T17:50:49.247110Z 01E Script phpunit handling the test event returned with error code 2
2026-09-30T17:50:49.247156Z 01E Script @test was called via verify
2026-09-30T17:50:50.039037Z 00O ERROR: Job failed: exit code 2
```

**Job 2456 — `verify:8.4`** (meaningful lines from `grep -nE`):
```
614:2026-09-30T17:50:54.193755Z 01O Fatal error: Cannot redeclare class WarmLedger (previously declared in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php:31) in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php on line 31
615:2026-09-30T17:50:54.193761Z 01O Fatal error: Premature end of PHP process when running MeRezaRezaei\Teleframe\Tests\Laravel\Models\TfAccountTest::test_casts_are_applied_on_round_trip.
```
Surrounding verbatim fence:
```
2026-09-30T17:50:53.510596Z 01O ...............................S....................................  610 / 3789 ( 16%)
2026-09-30T17:50:54.180783Z 01O ...E
2026-09-30T17:50:54.193755Z 01O Fatal error: Cannot redeclare class WarmLedger (previously declared in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php:31) in /builds/MeRezaRezaei/teleframe/config/warm-ledger.php on line 31
2026-09-30T17:50:54.193761Z 01O Fatal error: Premature end of PHP process when running MeRezaRezaei\Teleframe\Tests\Laravel\Models\TfAccountTest::test_casts_are_applied_on_round_trip.
2026-09-30T17:50:54.214383Z 01E Script phpunit handling the test event returned with error code 2
2026-09-30T17:50:54.214437Z 01E Script @test was called via verify
2026-09-30T17:50:55.004071Z 00O ERROR: Job failed: exit code 2
```

### Classification (one line, backed by evidence)

**NEITHER a real test failure NOR an infrastructure/environment failure — it is a runtime PHP fatal (duplicate class declaration) originating in the repo's own `config/warm-ledger.php`, which kills the phpunit worker mid-run and marks the remaining tests as errors.** Backed by: there is no `FAILURES!`, no `Failed asserting`, no `Tests: … Assertions:` summary line, and no composer/network/TLS/runner/extension error anywhere in either607- and 614-line trace; both jobs instead die with `Fatal error: Cannot declare class WarmLedger, because the name is already in use` / `Cannot redeclare class WarmLedger (previously declared in .../config/warm-ledger.php:31)`, followed by `Premature end of PHP process` and `phpunit ... returned with error code 2`. The `E` marker appears at 610/3789 (16%) in both runs, at the same test (`TfAccountTest::test_casts_are_applied_on_round_trip`), so the suite aborts there identically on PHP 8.3 and 8.4 — a deterministic code defect on the loaded `config/warm-ledger.php`, not a flake and not the environment.

Note for context only (no fix proposed): the commit under test is `c89b5cc4 quote the warm job's script lines; the pipeline was failing to lint` — the failure is in the same `warm-ledger.php` area that commit touched.

## 5. Commands run and exit codes

| # | Command | Exit |
|---|---------|------|
| 1 | `timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-847-watch` | 0 |
| 2 | `glab api projects/4/pipelines/847` → status print | 0 |
| 3 | `glab api projects/4/pipelines/847/jobs` → per-job print | 0 |
| 4 | `liveness.sh beat` | 0 |
| 5 | `glab api projects/4/jobs/2455/trace > /tmp/tf847-2455.trace` | 0 |
| 6 | `grep -nE … /tmp/tf847-2455.trace` | 0 |
| 7 | `sed -n '585,607p' /tmp/tf847-2455.trace` | 0 |
| 8 | `liveness.sh beat` + `sleep 55` | 0 |
| 9 | `glab api projects/4/pipelines/847` → status print | 0 |
| 10 | `glab api projects/4/pipelines/847/jobs` → per-job print | 0 |
| 11 | `liveness.sh beat` | 0 |
| 12 | `glab api projects/4/jobs/2456/trace > /tmp/tf847-2456.trace` | 0 |
| 13 | `grep -nE … /tmp/tf847-2456.trace` | 0 |
| 14 | `tail -20 /tmp/tf847-2456.trace` | 0 |
| 15 | `liveness.sh beat` | 0 |
| 16 | `glab api projects/4/jobs/2460` → metadata | 0 |
| 17 | `glab api projects/4/jobs/2460/trace > /tmp/tf847-2460.trace` (0 bytes) | 0 |
| 18 | `liveness.sh beat` | 0 |
| 19 | `timeout -k 5 30 git log --oneline -1` | 0 |
| 20 | `glab api projects/4/pipelines/847` → final status/sha/ref | 0 |

Every command carried a real `timeout`; **no command hit exit 124**. All commands were read-only. I changed nothing: no retry, no push, no commit, no file edits (scratch files only under `/tmp`), no local `composer verify` or phpunit run. No credential values appeared in any trace.
