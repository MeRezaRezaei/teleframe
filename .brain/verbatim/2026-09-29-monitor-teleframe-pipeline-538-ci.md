You are a CI WATCHER agent for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch ONE GitLab pipeline — pipeline id 538 — and report on it. Do not fix anything. Do not edit any file. Do not commit or push. Do not touch the working tree at all: another agent is coding in it right now.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PIPELINE: id 538, sha e18d9128 ("the ingest hot path paid a Redis round trip per update, not per batch"), currently `running` on host gitlab.pubg-sell.ir, project MeRezaRezaei/teleframe. Watch ONLY 538. Do NOT watch 537 (another watcher owns it) and do NOT watch 534 (it is old and green).

HOW TO WATCH (tool is `glab`):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab ci status          # shows the newest pipeline only
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/538"   # status of 538 specifically
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/538/jobs"  # per-job
For a failing job id J, get the real log:
  timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"
Do NOT run `git` commands — the worktree is shared and live.

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

WHAT THIS COMMIT CHANGED, and which job would catch a mistake — so you know what a failure MEANS:
- `src/Teleframe/Bus/IngestConsumer.php` and `src/Teleframe/Bus/RouteTable.php`: the route-table HGETALL was hoisted from per-entry to once per `consumeOnce()` pass, and `RouteTable::matchIn()` is a new static that matches against a passed-in snapshot. The new test `tests/Bus/RouteTableSnapshotCostTest.php` counts Redis calls via a new `hgetallCalls` counter added to the `tests/Support/ArrayRedis.php` double.
- The most likely failure mode is a behaviour regression in the Bus area, not a schema one: if the per-pass snapshot is accidentally cached ACROSS passes, a route retarget would not take effect, and `verify:8.3`/`verify:8.4` would fail in `tests/Bus` or `tests/Ingest`. `pg` would catch it too if a route change stopped landing in Postgres.
- The previous commit 380aff82 (pipeline 537) added 20 tables via a new migration; if 537 turns out to have failed on something, 538 may fail for the same reason and it is useful to know it is a shared cause rather than a new one.

POLLING DISCIPLINE: poll every 45-60 seconds, each poll behind its own timeout. Be patient — a full pipeline takes about 5m15s for the verify jobs. No tight busy-poll loop. If a job is `running`, say so and keep waiting.

MAXIMUM 40 polls (~40 minutes). If not finished by then, report the current state and which jobs are pending, and stop.

REPORT BACK:
1. Pipeline 538's final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: the job name AND the verbatim error/log excerpt showing why, plus the file:line it points at. Do NOT paraphrase or summarize an error away — the raw text is the deliverable.
4. If all six are green: say so plainly, with the pipeline id as evidence.
5. If you cannot find pipeline 538, or no runner picked the jobs up, say so plainly and report "CI channel unproven". A pipeline id proves a job was created, NOT that it passed. Check runner attachment with:
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/jobs" | grep -o '"description":"[^"]*"' | sort -u

I'll start polling pipeline 538.

Runner attached (`shared-baremetal-runner`) — CI channel proven. Poll 1/40.

Poll 2/40: unchanged — verify:8.3 running, rest queued.

Poll 6/40: `verify:8.3` success (312.9s).

Poll 8/40: verify:8.4 success. regen-idempotence now running.

**Pipeline 538: `success`** (duration 674s, finished 2026-09-29T16:31:21Z). All six jobs green on sha `e18d9128`.

| Job | Name | State | Duration |
|---|---|---|---|
| 1435 | verify:8.3 | success | 312.93s |
| 1436 | verify:8.4 | success | 297.94s |
| 1439 | pg-tests | success | 58.35s |
| 1438 | host-install | success | 68.52s |
| 1437 | regen-idempotence | success | 66.15s |
| 1434 | credential-guard | success | 21.62s |

No failures, so no logs to report. The Bus snapshot-hoist regression mode you flagged (snapshot cached across passes, breaking route retarget) did not occur — `verify:8.3`/`verify:8.4` both passed including `tests/Bus`/`tests/Ingest`, and `pg-tests` confirms route changes still land in Postgres. Runner attachment was confirmed (`shared-baremetal-runner`, online), so the channel is proven, not just a created pipeline id. I ran no git commands and touched nothing in the worktree.
