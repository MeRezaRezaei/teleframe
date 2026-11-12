You are an L2 monitoring agent with ONE job: watch one GitLab pipeline to completion and report the result. Repo root: /home/me/Documents/projects/teleframe. You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST ***
Your lane id is: ci-810-watch
As your very first action, and then roughly every 30-60 seconds:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-810-watch

CHILD LEVEL: L2. Do EXACTLY the thing asked: watch, then report. Do NOT diagnose, fix, retry, or investigate anything. Do NOT touch any repo file. Do NOT edit .gitlab-ci.yml. Your only outputs are the tool calls below.

THE PIPELINE: project id 4 (MeRezaRezaei/teleframe) on host gitlab.pubg-sell.ir, pipeline id 810, on branch main, commit 86d7b895. It was retried after a transient TLS fetch failure and is currently `running`: credential-guard already PASSED, verify:8.3 and verify:8.4 are running, and regen-idempotence / host-install / pg-tests are still queued.

Your commands (always export the host first, always bound every one):
    export GITLAB_HOST=gitlab.pubg-sell.ir
    timeout -k 5 90 glab api "projects/4/pipelines/810" | python3 -c "import sys,json;d=json.load(sys.stdin);print(d['id'],d['status'])"
    timeout -k 5 90 glab api "projects/4/pipelines/810/jobs" | python3 -c "
import sys,json
d=json.load(sys.stdin)
for j in sorted(d,key=lambda x:x['id']): print(j['status'], j['name'], j['id'])
"
Poll roughly every 60 seconds. Keep polling while the pipeline status is one of: created, pending, running, waiting_for_resource, preparing. STOP as soon as it is success, failed, canceled, or skipped — then report. A sensible ceiling is 45 minutes total; if it is still running at that point, say so plainly rather than continuing indefinitely.

WHEN IT REACHES A TERMINAL STATE, report:
1. The final pipeline status.
2. A per-job table: job name, status, and job id.
3. For every FAILED job: fetch its trace and quote the ACTUAL failure — the specific error lines, not a paraphrase. Use:
     export GITLAB_HOST=gitlab.pubg-sell.ir
     timeout -k 5 90 glab api "projects/4/jobs/<JOB_ID>/trace"
   Then run `timeout -k 5 30 grep -nE "FAILURES|ERRORS|Failed asserting|Error:|Fatal|error:|✗|Tests:" ` over that trace output to pull out the meaningful lines, and quote up to 40 of them verbatim. I need to see whether it is a real test failure (with a test name and an assertion) or an infrastructure/environment failure (composer, network, runner, TLS, missing extension).
4. Your assessment in ONE line: is this a defect in the code under test, or an environment/infrastructure problem? Support it with the quoted evidence, and do not speculate beyond what the trace shows.
5. The exact commands you ran and their exit codes.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>`. Exit 124 is a reportable failure, never a silent retry loop.
- READ-ONLY on everything except nothing — you change nothing. Do NOT retry the pipeline, do NOT push, do NOT commit, do NOT modify any file, do NOT run git commands other than `git log --oneline -1` for context.
- Do NOT run `composer verify`, phpunit, or any test locally — that is CI's lane and it is what you are watching.
- Never touch .env or any credential.
- Never ask a question — find and print the answer. Scratch files only under /tmp.
- Do NOT diagnose a fix or propose a patch. Reporting is the whole job; the parent decides what to do about a red result.

DELIVERABLE: the report above, in full, with the trace quotes verbatim. If the pipeline is still running at your ceiling, say exactly that and give the last observed per-job status.

I'll start with the heartbeat, then poll the pipeline.

Heartbeat is live (exit 0). Now polling the pipeline.

State matches the briefing. Waiting ~60s before next poll.

No movement yet. Continuing to poll.

Terminal state reached: `failed`. Collecting per-job detail.

Two failed jobs (2320, 2321). Fetching both traces.

Both jobs fail identically. Pulling the failure block with test names.

Checking whether anything upstream of the tests failed (composer/network/TLS), to rule out infra.

# CI Watch Report — pipeline 810 (project 4, `main`, commit `86d7b895`)

## 1. Final pipeline status

**`failed`**

## 2. Per-job table

| Job name | Status | Job id |
|---|---|---|
| credential-guard | success | 2325 |
| verify:8.3 | **failed** | 2320 |
| verify:8.4 | **failed** | 2321 |
| regen-idempotence | skipped | 2322 |
| host-install | skipped | 2323 |
| pg-tests | skipped | 2324 |

Jobs 2322–2324 never ran — they were skipped because the two `verify` jobs failed first. So **regen-idempotence, host-install and pg-tests are unverified in this pipeline**; no signal either way from them.

## 3. Failure detail — both jobs fail identically

Job 2320 (`verify:8.3`), trace lines 655–703 (ANSI stripped; lines quoted verbatim from the trace content, only the runner timestamp prefix and ANSI colour codes removed):

```
............................................................. 3782 / 3789 ( 99%)
.......                                                       3789 / 3789 (100%)

Time: 05:51.089, Memory: 306.50 MB

There were 2 failures:

1) MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::test_every_declared_key_is_classified
config key(s) declared but never classified by the dead-config audit:
  teleframe.tstore.s3.bucket
  teleframe.tstore.s3.endpoint
  teleframe.tstore.s3.key
  teleframe.tstore.s3.region
  teleframe.tstore.s3.secret
  teleframe.tstore.s3.use_path_style

Add each to ConfigKeyRegistry::READ / DEAD / READ_BUT_IGNORED /
READ_CONDITIONAL, with the file:line that reads it (or the proof
that nothing does). An unclassified key is how this defect class grows.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'teleframe.tstore.s3.bucket',
+    1 => 'teleframe.tstore.s3.endpoint',
+    2 => 'teleframe.tstore.s3.key',
+    3 => 'teleframe.tstore.s3.region',
+    4 => 'teleframe.tstore.s3.secret',
+    5 => 'teleframe.tstore.s3.use_path_style',
+]

/builds/MeRezaRezaei/teleframe/tests/Config/DeclaredKeyCoverageTest.php:37

2) MeRezaRezaei\Teleframe\Tests\Config\DeclaredKeyCoverageTest::test_the_registry_still_covers_the_whole_declared_surface
Failed asserting that actual size 168 matches expected size 162.

/builds/MeRezaRezaei/teleframe/tests/Config/DeclaredKeyCoverageTest.php:148

FAILURES!
Tests: 3789, Assertions: 42303, Failures: 2, Skipped: 62.
Script phpunit handling the test event returned with error code 1
Script @test was called via verify
ERROR: Job failed: exit code 1
```

Job 2321 (`verify:8.4`) is the same two failures byte-for-byte in substance, `Time: 05:31.616, Memory: 310.50 MB`, same `Tests: 3789, Assertions: 42303, Failures: 2, Skipped: 62`, same two file:line references (`DeclaredKeyCoverageTest.php:37` and `:148`). It is the same defect reproduced on the second PHP version, not a second distinct problem.

Infrastructure sanity check — I grepped both traces for `Failed to (download|open|connect)|TLS|could not resolve|SSL|Connection refused|composer (error|warning)|No such file|ext-.* not (found|loaded)|fatal:` and got **0 matches in both traces**. Composer install, extensions, and the runner all worked; the suite ran to completion (3789/3789) and phpunit exited 1 on assertions only.

## 4. Assessment

**A defect in the code under test, not an environment/infrastructure problem** — the six `teleframe.tstore.s3.*` keys are declared in the config surface but missing from `ConfigKeyRegistry`, which is a genuine code/test-contract gap in the dead-config audit, reproduced deterministically on PHP 8.3 and 8.4 with the full suite otherwise green.

Note the exact nature of the failure: it is not a runtime bug. Both failing assertions are in `DeclaredKeyCoverageTest`, an audit test that enforces bookkeeping completeness. The two failures are the same root fact seen twice — six new declared keys unclassified (empty-array diff at line 37; 168 declared vs 162 classified at line 148). What the traces do **not** show is whether the six keys are genuinely unread (`DEAD`) or read somewhere the registry missed (`READ`/`READ_CONDITIONAL`); that determination requires the code, which is outside this lane.

## 5. Commands run and exit codes

| Command (with `GITLAB_HOST=gitlab.pubg-sell.ir` exported where glab was used) | Exit |
|---|---|
| `timeout -k 5 10 /tmp/tf-lane/liveness.sh beat ci-810-watch` (heartbeat, ~5 times) | 0 |
| `timeout -k 5 90 glab api projects/4/pipelines/810 \| python3 -c "...print(d['id'],d['status'])"` (×4 polls: running, running, running, failed) | 0 |
| `timeout -k 5 90 glab api projects/4/pipelines/810/jobs \| python3 -c "..."` (×3: initial, mid-poll, terminal) | 0 |
| `timeout -k 5 90 glab api projects/4/jobs/2320/trace > /tmp/tf-lane/trace-2320.txt` (703 lines) | 0 |
| `timeout -k 5 90 glab api projects/4/jobs/2321/trace > /tmp/tf-lane/trace-2321.txt` (719 lines) | 0 |
| `timeout -k 5 30 grep -nE "FAILURES\|ERRORS\|Failed asserting\|Error:\|Fatal\|error:\|✗\|Tests:" <trace-2320>` | 0 |
| `timeout -k 5 30 grep -nE "FAILURES\|ERRORS\|Failed asserting\|Error:\|Fatal\|error:\|✗\|Tests:" <trace-2321>` | 0 |
| `timeout -k 5 30 sed -n '655,703p' trace-2320 \| cat -v \| sed 's/ANSI//'` | 0 |
| `timeout -k 5 30 sed -n '672,712p' trace-2321 \| cat -v \| sed 's/ANSI//'` | 0 |
| `timeout -k 5 30 grep -ncE "<infra-error patterns>" <both traces>` | **1** (expected — 0 matches in each file) |
| `timeout -k 5 30 git log --oneline -1` | 0 (→ `86d7b895`) |

The `grep` exit 1 in the infra check is the "no matches" signal, not a failure. Total elapsed to terminal state: roughly 4 minutes of polling. Scratch files only under `/tmp/tf-lane/`; no repo file was read-modified, no push, commit, retry, or local test run.
