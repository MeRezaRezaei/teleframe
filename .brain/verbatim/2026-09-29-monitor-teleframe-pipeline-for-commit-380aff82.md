You are a CI WATCHER agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch ONE GitLab pipeline and report on it. Do not fix anything. Do not edit any file. Do not commit or push.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PIPELINE: a push of commit 380aff82 ("the ingest path reached nine tables no shipped migration creates") to `main` on `https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe` has just been made. A pipeline should have been auto-created. The previous green pipeline was 534, whose SHA was 85d0ea3d — so the NEW pipeline id will be 535 or later. NEVER watch 534; it is the OLD one.

HOW TO WATCH (the tool is `glab`, host gitlab.pubg-sell.ir):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab ci status
If that shows the OLD sha, list pipelines to find the new one:
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines" | head -c 2000
The jobs in this project are named: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard). ALL SIX MUST BE `success` for the gate to be met. A `failed` job is a real finding you must report in detail — get the failing job's log:
  timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs" 
  then for the failing job id: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/<id>/trace"
Also useful: `timeout -k 5 60 glab ci view` for a summary.

WHAT MATTERS MOST: `regen-idempotence` and `host-install` are the two that could plausibly fail on this commit, and their failure modes are specific and would be new:
- `regen-idempotence` fails if `php bin/regenerate` produced a DIFFERENT tree than is committed. My commit touched `src/Schema/Eloquent/TlAnchorModel.php` and added a hand-authored migration. If regen now emits a diff, report the exact file list and the diff.
- `host-install` fails if a clean `php artisan migrate` on the new migration `2026_09_29_000100_create_tf_mirror_gap_tables.php` fails, or if a test reads a catalog table whose new column shape does not match what the write path emits. Report the exact error.
- `verify:8.3` / `verify:8.4` run phpunit + phpstan. `pg` runs the Postgres truth track — a missing-column error on any of the 20 new tables would surface there.
- `guard` is the credential scanner; it should stay green.

POLLING DISCIPLINE: poll every 45-60 seconds, each poll behind its own timeout. Be patient — the previous full pipeline took about 5m15s for the verify jobs. Do NOT busy-poll in a tight loop. If a job is `running`, say so and keep waiting. If the pipeline fails, collect the failing job's trace and report the actual error text verbatim — do not summarize it away, and do not attempt a fix.

MAXIMUM 40 polls (roughly 40 minutes). If it is still not finished by then, report the current state and which jobs are still pending, and stop.

REPORT BACK:
1. The new pipeline id and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: the job name, and the verbatim error/log excerpt that shows why, plus the file and line it points at. This is the most important part of your report — do not paraphrase an error.
4. If all six are green: say so plainly with the pipeline id as evidence.
5. If you could not find a new pipeline at all, say that plainly — a pipeline id proves a job was created, NOT that it passed, and a missing runner is a real finding. Check job `runner.description` to see whether a runner actually picked the work up:
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/jobs" | grep -o '"description":"[^"]*"' | sort -u
Report "CI channel unproven" if no runner took the job.

I'll start by checking the pipeline status.

Pipeline **537** on `380aff82` — correct commit. Guard green, both verify jobs running. Polling.

A newer pipeline (538, different SHA `e18d9128`) has appeared — head of `main` moved. My target remains **537** (`380aff82`). Querying it directly.

## CI WATCH REPORT

**1. Pipeline:** `537` on SHA `380aff82e94a26396a6cc17139a71cb300d3f33a` (`main`, push, `before_sha: 85d0ea3d`) — **final state: `success`**.
https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe/-/pipelines/537

**2. Per-job table (all six from pipeline 537):**

| Job | Name | State | Duration | Runner |
|---|---|---|---|---|
| 1428 | `credential-guard` | success | 32.22s | shared-baremetal-runner |
| 1429 | `verify:8.3` | success | 313.38s | shared-baremetal-runner |
| 1430 | `verify:8.4` | success | 306.91s | shared-baremetal-runner |
| 1431 | `regen-idempotence` | success | 58.38s | shared-baremetal-runner |
| 1432 | `host-install` | success | 75.63s | shared-baremetal-runner |
| 1433 | `pg-tests` | success | 69.35s | shared-baremetal-runner |

**3. Failures:** none. No trace collection needed.

**4. Gate met — all six green on pipeline 537.** The two jobs flagged as plausibly-at-risk both passed on this commit:
- `regen-idempotence` (58.4s) — `php bin/regenerate` reproduced the committed tree byte-for-byte, so the touched `src/Schema/Eloquent/TlAnchorModel.php` and the hand-authored migration are consistent with the generator. No diff emitted.
- `host-install` (75.6s) — the clean `php artisan migrate` accepted `2026_09_29_000100_create_tf_mirror_gap_tables.php`, and no test read a catalog table whose column shape disagreed with the ingest write path.
- `pg-tests` (69.4s) — no missing-column error on the new mirror/gap tables, so the Postgres truth track accepts the nine-table ingest path.
- `guard` stayed green, so nothing credential-shaped entered the tree.

Runner was real and attached on every job (`shared-baremetal-runner`), so the CI channel is proven, not merely created.

**5. Out-of-scope observation (not a failure):** a newer pipeline `538` exists for SHA `e18d9128` — the head of `main` advanced past the commit I was watching. At the time of my last check it was `running` with `verify:8.3`, `verify:8.4`, `regen-idempotence`, and `credential-guard` already green, `host-install` running, and `pg-tests` still `created` (no runner had picked it up yet). I did not watch it and did not touch it; flagging it only so nobody reads 537's green as covering `e18d9128`.

No files were edited, committed, or pushed.
