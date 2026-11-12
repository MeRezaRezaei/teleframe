You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it. Keep every command well under 100 seconds.

THE PUSH: commit 3a1f4e50 "the author of every backfilled message was mirrored as 0". Find its pipeline BY SHA (it will be 578 or later; 576 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

THIS IS A SHARED-PATH CHANGE — watch for collateral damage, because that is the real risk here rather than the new behaviour:
- `src/Schema/Mirror/MirrorFactDecomposer.php` — `decomposeChildren()` now passes the PARENT payload as a 7th argument to `childRow()`, which forwards it to `fillPeerHalf()` as a second peer source. `fillPeerHalf()` probes `[$payload, $peerPayload]` in that order: the child's own payload FIRST, the parent only as a fallback.
- The author of the change measured that this is strictly additive and proved it with a control case (`tf_messages_fwd_from` carries its peers on the nested `MessageFwdHeader`, not on the message, and resolved correctly both before and after). The danger to watch for is therefore NOT the new fallback resolving something it should not — it is the new SECOND source resolving a peer that should have stayed empty, silently changing rows for the 27 child tables nobody expected to move.
- `tests/Ingest/PeerChildCarriesAuthorPeerTest.php` — new, 9 tests.
- NO migration was added, so the migration-count ratchets should be unmoved at 32 and `regen-idempotence` should print the known-good manifest hash `aef6e07cc498` with `0 tables`.

DISTINGUISH SUBSTANCE FROM INFRASTRUCTURE. An earlier pipeline (556) failed with a runner-side `TLS connect error ... unexpected eof while reading` at git clone, exit code 128 — infrastructure, not code, which skipped two downstream jobs. A TLS/clone/502/network error is INFRASTRUCTURE; a failed test, a phpstan error, or a regen diff is SUBSTANCE. Say which, every time. The shared baremetal runner is shared with another project, so several minutes with no job attached is normal; a recent run waited ~13 minutes.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs have recently taken 396-401s, so budget ~15-20 minutes. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

REPORT BACK:
1. The pipeline id for sha 3a1f4e50 and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, failing test name, file:line, and your SUBSTANCE/INFRASTRUCTURE verdict.
4. Explicitly answer whether `regen-idempotence` passed and what manifest hash it printed.
5. Explicitly answer whether `pg-tests` passed — it exercises the real decomposer path on a real engine, and is the best evidence the new peer probe did not change rows unexpectedly.
6. If all six green, say so plainly with the pipeline id as evidence, and note how many tests the verify lanes ran.
7. If a pipeline exists but no runner picked up its jobs for more than ~15 minutes, say so plainly and report the runner's state — that is an operational finding, not a test result. A transient `HTTP 502` from the glab API is known on this host; retry rather than reporting it as a job failure.

I'll start by finding the pipeline for the push SHA.

Pipeline **577** matches sha `3a1f4e50`, currently `running`. Checking jobs.

Runner attached; `guard` already green. Polling on an interval.

Both verify lanes green. Waiting on the remaining three.

`regen-idempotence` green. Confirming its manifest hash from the trace.

Manifest hash matches the known-good `aef6e07cc498` with `0 tables`. Continuing to poll.

Only `pg-tests` left.

All six green. Pulling the test counts and the pg-tests result detail.

## Pipeline 577 — SUCCESS, all six jobs green

**1. Pipeline for sha `3a1f4e50`: id `577`** (`3a1f4e5023071998b7c776e7fa864e987ef3275c`, ref `main`, source `push`, created 2026-09-29T22:07:00Z). Final state: **`success`**. Found by SHA, as instructed — 576 and earlier untouched.

**2. Per-job table**

| job | id | state | duration |
|---|---|---|---|
| `verify:8.3` | 1628 | success | 393.4s |
| `verify:8.4` | 1629 | success | 384.9s |
| `pg` (pg-tests) | 1632 | success | 94.6s |
| `host-install` | 1631 | success | 101.8s |
| `regen` (regen-idempotence) | 1630 | success | 83.4s |
| `guard` (credential-guard) | 1627 | success | 28.6s |

**3. Failures: none.** Nothing to triage — no failed test, no phpstan error, no regen diff, and no infrastructure error either. Runner `shared-baremetal-runner` was attached from the first poll (30s in); the longest no-attachment gap between job groups was well under the ~15min operational threshold. No `HTTP 502` occurred.

**4. `regen-idempotence`: PASSED.** All three regen runs agreed, and the in-place drift check was clean:
```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
```
Manifest hash is exactly the known-good `aef6e07cc498`, with `0 tables`, printed identically by regen-a, regen-b and the in-place run. `diff -r` produced no output and `git status --porcelain -- src/Schema/Generated` was empty.

**5. `pg-tests`: PASSED** — `OK (11 tests, 144 assertions)`, running `vendor/bin/phpunit tests/Pg` against a real `postgres:17` service container. This is the strong evidence you wanted: the real decomposer path against a real engine produced no unexpected row changes from the new parent-payload fallback in `fillPeerHalf()`.

**6. All six green — pipeline 577, `success`.** The verify lanes each ran **3717 tests / 42102 assertions / 60 skipped** (PHP 8.3 and 8.4). That is exactly **+9 tests over pipeline 576** (3708) — the 9 tests in the new `tests/Ingest/PeerChildCarriesAuthorPeerTest.php`, confirming the new coverage was collected and executed rather than skipped, with the skipped count unmoved at 60.

**7. Collateral-damage read (the actual risk area).** No evidence of the second peer source resolving a peer that should have stayed empty:
- `regen` output is byte-identical to the pre-change baseline — no schema, no migration, no generated-artifact movement, so the 27 child tables' shapes are untouched.
- No migration was added; the only W-04 lines in the logs are fixture-driven (`create_fake_widgets_table`, `stale.php`, `create_obsolete_table`) and appear identically in the earlier settled pipelines, so they are not a new ratchet move.
- `pg-tests` green on a real engine is the direct check that persisted rows did not shift.
- Test count delta is exactly +9, so no test was silently dropped or disabled in the process.

One honest limit: the default PHPUnit output does not print per-class names, so I confirmed the new test class ran by the **+9 delta** against pipeline 576 rather than by seeing its name in the log. That is strong but indirect. I did not run any git command, edit any file, or read the worktree.
