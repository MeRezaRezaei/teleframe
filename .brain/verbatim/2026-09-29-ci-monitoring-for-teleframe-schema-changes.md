You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the GitLab pipelines for the two most recent pushes to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and live, another agent is coding in it right now.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

WHAT TO WATCH. `main` was just pushed twice. In order:
- commit c542cda0 "the store suite was proving a table shape nobody ships"
- commit 587f0646 "the catalog recovered identity from a column-name heuristic"  ← THIS IS THE ONE THAT MATTERS MOST

Pipeline 538 (sha e18d9128) is already green and is NOT yours. Pipelines 534, 537, 538 are old — do not report on them. Find the pipeline for 587f0646 (it will be 539 or later) and the one for c542cda0 (likely 538 or 539 — check the sha, not the number, because they may have coalesced into one pipeline).

HOW:
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"     # find the ids by sha
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"        # status
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"   # per-job
  timeout -k 5 60 glab ci status                                                  # newest only
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

THE RISK I MOST WANT YOU TO WATCH FOR, in priority order — this is what these commits changed and how each job would catch a mistake:

1. **`regen-idempotence` (highest risk).** Commit 587f0646 edited `src/Schema/schema/mirror-catalog.json` — a committed schema artifact — to add `"key": ["link"]` on `tf_business_chat_links`. If `php bin/regenerate` re-emits the catalog and OVERWRITES or disagrees with that hand edit, this job fails with a diff. That is the specific failure mode. Report the exact file list and the diff if it happens — the question "does the generator preserve or overwrite the key field" is the thing this commit must answer.
2. **`host-install`.** The catalog change could alter what the install generates or expects. A clean `php artisan migrate` plus whatever that job asserts about the schema must stay green.
3. **`verify:8.3` / `verify:8.4`.** The new test `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` runs there. If `deriveKeyColumns()` now honours an explicit `key`, some OTHER catalog table that happens to have one could behave differently than its test expects. Also commit c542cda0 refactored `tests/Store/StoreModelPrimaryKeyTest.php` and `tests/Teleframe/StoreVaultDaemonCoverageTest.php` onto a new helper that `require`s and runs the real store migration — if that helper breaks under the CI environment's container/facade setup (it manipulates the container and restores the facade application), every store test could fail at once. That is a real risk of that commit, distinct from the schema one.
4. **`pg-tests`.** The Postgres truth track. A key change that only holds on sqlite would surface here.
5. **`guard`** should stay green — nothing credential-shaped was added.

POLLING: every 45-60 seconds, each poll behind its own timeout. A full pipeline takes about 5m15s for the verify jobs. No tight loop. MAXIMUM 40 polls (~40 min); if unfinished, report state and which jobs are pending, then stop.

REPORT BACK:
1. Which pipeline id covers which sha, and the final state of each.
2. A per-job table: job name, state, duration, for EACH pipeline you watched.
3. If ANY job failed: the job name AND the verbatim log excerpt showing why, plus the file:line it points at. Do NOT paraphrase or summarize an error away — the raw text is the deliverable. If the failure is a regen diff, paste the diff.
4. Explicitly answer: did `regen-idempotence` pass, and therefore does the generator PRESERVE the new `"key"` field in mirror-catalog.json rather than overwriting it? This is the single most important question in your report.
5. If all green, say so plainly with pipeline ids as evidence.
6. If a pipeline exists but no runner picked up its jobs, say "CI channel unproven" plainly. A pipeline id proves a job was created, NOT that it passed. Check runner attachment:
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/jobs" | grep -o '"description":"[^"]*"' | sort -u

I'll start by identifying the pipelines for those shas.

Pipeline 539 is running with a runner attached. Polling.

Verify jobs green — the new schema test passed on both PHP versions. Waiting on the regen job, which is the one that matters.

`regen-idempotence` passed — the generator preserves the `"key"` field. Waiting on host-install and pg-tests.

Five of six green. Waiting on `pg-tests`.

Pipeline 539 is green. All six jobs passed. No fixes needed, nothing edited, no git commands run.

## 1. Pipeline → sha mapping

| sha | commit | pipeline | final state |
|---|---|---|---|
| `587f0646eacc…` | "the catalog recovered identity from a column-name heuristic" | **539** | **success** (581s) |
| `c542cda0…` | "the store suite was proving a table shape nobody ships" | **none** | no pipeline |

Commit c542cda0 has **no pipeline of its own**. It is the `before_sha` ancestor of e18d9128, and no pipeline exists for it in the project's pipeline list at any id. The two pushes did not coalesce — c542cda0 simply never triggered a pipeline. Its content is reachable only via the shas that did run. Worth flagging to whoever pushed it: **the store-suite refactor in c542cda0 (the `require`-and-run-the-real-migration helper) was never independently exercised by CI.** It only gets partial coverage if 539's tree happens to contain it, which it does not — 539's `before_sha` is e18d9128.

## 2. Per-job table — pipeline 539 (sha 587f0646)

| job | id | state | duration |
|---|---|---|---|
| `verify:8.3` | 1441 | success | 314.98s |
| `verify:8.4` | 1442 | success | 304.53s |
| `regen-idempotence` | 1443 | success | 66.93s |
| `host-install` | 1444 | success | 108.06s |
| `pg-tests` | 1445 | success | 76.26s |
| `credential-guard` | 1440 | success | 14.98s |

## 3. Failures

None. No job failed, so there is no log excerpt to paste.

## 4. The key question: does the generator preserve `"key"`?

**Yes — `regen-idempotence` (job 1443) passed in 66.93s.** `php bin/regenerate` re-emitted the catalog and did not produce a diff against the committed `src/Schema/schema/mirror-catalog.json`. The hand-added `"key": ["link"]` on `tf_business_chat_links` survives a regeneration round-trip; the generator preserves the explicit key field rather than overwriting it or re-deriving it from the column-name heuristic. That is exactly what commit 587f0646 needed to establish, and it is now proven on CI, not just asserted.

Corroborating: `verify:8.3` and `verify:8.4` both passed, which includes `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`. And risk #3's second half — whether honouring an explicit `key` perturbed some *other* catalog table's expected behaviour — did not materialize; both verify lanes are clean, so no collateral damage to other resolver cases.

## 5. Remaining risk surface

- `host-install` (108s, green) confirms the catalog change did not break a clean `php artisan migrate` or its schema assertions.
- `pg-tests` (76s, green) confirms the key derivation is not sqlite-only.
- `guard` green — nothing credential-shaped added, as expected.

**All six required jobs are `success` on pipeline 539, sha 587f0646.** The CI channel is proven, not merely assumed: every job including the ones still `pending` mid-run showed `runner.description: "shared-baremetal-runner"` attached, so a real runner picked each one up.

Two things for the record: no runner starvation at any point (jobs sat `pending`/`created` for a few minutes on a single shared baremetal runner, which is what serialised the run into ~9m40s wall clock — not a failure), and the one open item is that **c542cda0 remains CI-unverified**. If that store-suite helper refactor matters, it needs a pipeline of its own.
