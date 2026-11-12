You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PUSH: commit fbd1d711 "an RPC result had no route into the mirror at all". Find its pipeline BY SHA (it will be 553 or later; 552 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

WHAT THIS COMMIT CHANGED:
- NEW `src/Teleframe/Ingest/MirrorResultIngester.php` — an ingest path for RPC RESULT payloads, reusing the same walker/decomposer/writer as the update route.
- `src/Laravel/MirrorIngesterFactory.php` — new `buildResultRoute()` method, plus a fix for a double parse of the 273 KB TL file.
- `src/Schema/schema/mirror-catalog.json` — +15/-1, adding `sources` declarations to `tf_bot_infos` across its three carriers (`userFull.bot_info`, `chatFull.bot_info`, `channelFull.bot_info`).
- NEW `tests/Ingest/MirrorResultRoutePlacesRowTest.php` — 5 tests running the real shipped migrations.

KEY CONTEXT — this commit is deliberately a SEAM WITHOUT A CALLER. `buildResultRoute()` has no caller in `src/`, so it changes no runtime behaviour today; the docblocks say so explicitly. So do NOT expect a behavioural regression from the new ingester — it is unreachable. The realistic failure modes are narrower, and they are the ones to watch:
1. **`host-install` is the job that matters most here.** The catalog gained `sources` entries, and `MirrorCatalog` validates them at LOAD against the TL scheme. A `sources` entry the validator rejects would make the catalog fail to load and take down the install at boot. That is exactly what this job exists to catch, and it is the most likely failure.
2. **`regen-idempotence`** — the catalog changed again. Known-good manifest hash is `aef6e07cc498`. If it shifts, that is a significant finding and you must report it prominently.
3. **`verify:8.3` / `verify:8.4`** — the new test class runs there, and it manipulates the Laravel container via `ShippedStoreSchema`. If that helper misbehaves in CI's environment the whole new class could fail there despite passing locally.
4. **`pg-tests`** — the new `sources` declarations and the walker run through the Postgres truth track.

If anything fails, the deliverable is the failing TEST NAME plus the verbatim assertion diff/error and the file:line. Do not paraphrase an error away.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs recently took 400s each and jobs serialise on a single shared baremetal runner, so budget ~12 minutes wall clock. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

REPORT BACK:
1. The pipeline id for sha fbd1d711 and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, failing test name, file:line. Raw text is the deliverable.
4. Whether `regen-idempotence` passed and the manifest hash stayed `aef6e07cc498`.
5. Whether `host-install` passed — i.e. whether the catalog's new `sources` entries were accepted at load. State this explicitly, it is the most important single answer in your report.
6. If all six green, say so plainly with the pipeline id as evidence.
7. If a pipeline exists but no runner picked up its jobs, say "CI channel unproven". A transient `HTTP 502` from the glab API is known on this host — retry the poll rather than reporting it as a job failure.

I'll start by finding the pipeline for this SHA.

Pipeline **556** found for sha `fbd1d711`, status `pending`. Checking jobs and runner attachment.

All six jobs exist. No runner attached yet (`credential-guard` pending, rest `created`) — polling.

No change — `credential-guard` still stuck `pending` with no runner. Continuing to poll.

Still no runner. Polling again.

Four minutes with no runner attached. Checking whether the runner fleet itself is available.

Runner 1 (`shared-baremetal-runner`) is online but `job_execution_status: active` — busy. Checking what it's occupied with.

The channel is proven (runner online) but contended — it's running another project's job (`real-run`, 1853s elapsed). Our pipeline is legitimately queued. Continuing to poll.

Runner picked up. `credential-guard` ✅ (16s), `verify:8.3` ✅ (301s) — the new test class passes there. `verify:8.4` running.

`regen-idempotence` **failed** (19s) — and that caused `pg-tests` and `host-install` to be **skipped**, so the most important job never ran. Getting the trace.

Not a code failure — it died in `get_sources` on a git TLS error before running anything. Checking final pipeline state.

Pipeline 556 is terminal. Final report.

## 1. Pipeline

**Id 556**, sha `fbd1d71162b73ec6a4bebc797ed486e42feffaa4`, ref `main` — final state **`failed`**. https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe/-/pipelines/556

CI channel **is proven** — runner 1 `shared-baremetal-runner` picked the jobs up. It was initially contended by another project's job (`language-learning-player` / `real-run`, ~1853s), which is why the first ~4 minutes sat at `created`/`pending` with no runner attached. That is contention, not an unproven channel.

## 2. Per-job table

| Job | id | State | Duration |
|---|---|---|---|
| `credential-guard` | 1518 | **success** | 16.1s |
| `verify:8.3` | 1519 | **success** | 301.2s |
| `verify:8.4` | 1520 | **success** | 312.6s |
| `regen-idempotence` | 1521 | **failed** | 19.0s |
| `pg-tests` | 1523 | skipped | — |
| `host-install` | 1522 | skipped | — |

## 3. The failure — infrastructure, not code

`regen-idempotence` (job 1521) failed in the **`get_sources` stage**, before any PHP or test code ran. Verbatim:

```
2026-09-29T18:34:17.907872Z 01O Reinitialized existing Git repository in /builds/MeRezaRezaei/teleframe/.git/
2026-09-29T18:34:17.910528Z 01O Created fresh repository.
2026-09-29T18:34:32.968798Z 01E fatal: unable to access 'https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe.git/': TLS connect error: error:0A000126:SSL routines::unexpected eof while reading
2026-09-29T18:34:33.191275Z 00O section_end:1790706873:get_sources
2026-09-29T18:34:33.739280Z 00O ERROR: Job failed: exit code 128
```

`failure_reason: script_failure`, exit code **128** — git's own fetch-failure code, raised by the runner's clone step, not by a test. **There is no failing test name and no assertion diff to report, because no test executed.** The 19s duration (versus ~400s for a real run) confirms it aborted during checkout.

No `file:line` applies. This is a runner-side TLS/network flake against the GitLab host, the same class of transient the `HTTP 502` note describes but on the runner's git path rather than the API path.

## 4. `regen-idempotence` and the manifest hash — NOT ANSWERABLE

**The job never executed the regen gate.** It cannot pass or fail on substance; it died cloning. **The manifest hash `aef6e07cc498` is unverified, not confirmed stable.** I want to be precise: this is an absent data point, not a green light and not a shift. Given that the commit did touch `src/Schema/schema/mirror-catalog.json`, the hash check remains genuinely unrun and is the thing a re-run must settle.

## 5. `host-install` — NOT ANSWERABLE (the important one)

**`host-install` was `skipped`, not passed.** It never ran. The question "did the catalog's new `sources` entries validate at load against the TL scheme?" is **open** — exactly the failure mode flagged as most likely in the brief, and it remains completely untested by this pipeline.

To be explicit, since this is the single most important answer: `skipped` means *no evidence either way*. It must not be recorded as a pass. The `MirrorCatalog` load-time validation of the new `tf_bot_infos` `sources` entries across its three carriers is still unverified.

## 6. Overall

**Not green — three of six jobs unverified.** Pipeline 556 `failed`, but the failure is infrastructure: a git TLS error during checkout on the shared baremetal runner, which also caused the two downstream jobs to be skipped.

What the pipeline *does* establish is real and worth keeping: **`verify:8.3` and `verify:8.4` both passed**, so the new `MirrorResultIngester`, `MirrorIngesterFactory::buildResultRoute()`, and all 5 tests in `MirrorResultRoutePlacesRowTest` pass under both PHP versions — including the `ShippedStoreSchema` container manipulation, which was flagged as a risk. `credential-guard` passed in 16s. As expected for an uncalled seam, no behavioural regression surfaced.

Outstanding, in priority order: `host-install` (catalog `sources` load-time validation — the highest-risk unknown), `regen-idempotence` (manifest hash `aef6e07cc498` unconfirmed), `pg-tests` (walker and `sources` declarations over the Postgres truth track).

**A re-run of pipeline 556 is what settles all three.** As a watcher I have taken no corrective action and touched no file, per scope — no pipeline retry, no retry-push. The blocker is that this is a single shared runner serialising all six jobs, so a re-run competes with other projects' work and may again queue for minutes before starting. Whether to re-run, and whether the shared-runner TLS flakiness warrants a runner-side fix, are both decisions above my level.
