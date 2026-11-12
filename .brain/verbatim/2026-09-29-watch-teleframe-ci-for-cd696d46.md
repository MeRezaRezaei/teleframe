You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PUSH: commit cd696d46 "the result route had a caller, a policy, and a test". Find its pipeline BY SHA (it will be 557 or later):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

THIS PIPELINE ALSO SETTLES AN EARLIER GAP — this is important context. The PREVIOUS pipeline (556, sha fbd1d711) FAILED for infrastructure reasons only: job `regen-idempotence` died in its `get_sources` stage at git clone with
    fatal: unable to access '.../teleframe.git/': TLS connect error: error:0A000126:SSL routines::unexpected eof while reading
    ERROR: Job failed: exit code 128
and the two downstream jobs `host-install` and `pg-tests` were SKIPPED as a result. `verify:8.3`, `verify:8.4` and `credential-guard` DID pass on 556. So three things are still unverified from the previous round and your pipeline should settle them:
  - `host-install` — never ran. This is the HIGHEST-RISK unknown: the catalog gained `sources` entries (for `tf_bot_infos` across `userFull`/`chatFull`/`channelFull`), and `MirrorCatalog` validates them at LOAD against the TL scheme. A `sources` entry the validator rejects would make the catalog fail to load and take the install down at boot. That is exactly what this job exists to catch.
  - `regen-idempotence` — never ran the gate. Known-good manifest hash is `aef6e07cc498`. The catalog has now changed twice since that hash was last confirmed. Report the hash the job prints.
  - `pg-tests` — never ran; the walker and the `sources` declarations have not been exercised on Postgres.

WHAT THIS PUSH ADDED (commit cd696d46, on top of fbd1d711):
- `src/Teleframe/Ingest/MirrorResultPolicy.php` (new) — an allow-list of exact method names that may be mirrored on result.
- `src/Laravel/MirrorIngesterFactory.php` — new `buildResultMirror()` gated callable.
- `src/Laravel/Console/BackfillCommand.php` — the caller: `teleframe:backfill` now dials the account's own full user and feeds the result to the route. **This is a real runtime behaviour change in a console command, so an existing backfill test could notice an extra request or a new row.**
- `tests/Console/MirrorResultSyncPlacesRowTest.php` (new, 3 tests) — drives the artisan command.

WHICH JOB WATCHES WHICH RISK:
- `verify:8.3` / `verify:8.4` — the caller now makes a network call inside a command, and its test drives artisan, so a container/facade interaction failure would surface here. Also the widest net for a shared-path regression.
- `host-install` — the `sources` load-time validation, as described above. State your answer on this explicitly.
- `pg-tests` — the new row, over the Postgres truth track.
- `regen-idempotence` — the manifest hash.
- `guard` — should stay green.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs recently took 300-400s and jobs serialise on a SINGLE shared baremetal runner, so budget ~12-15 minutes wall clock. This runner is also shared with OTHER projects — you may see a several-minute wait with no runner attached before jobs start; that is contention, not a failure, but if a job sits unattached for more than ~10 minutes, report it. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

If a job fails, the deliverable is the failing TEST NAME plus the verbatim error/assertion diff and the file:line. Distinguish clearly between a SUBSTANCE failure (a test failed, or the gate produced a diff) and an INFRASTRUCTURE failure (TLS/clone/network, exit 128, 502) — the previous pipeline was the latter, and the distinction is the most useful thing in your report.

REPORT BACK:
1. The pipeline id for sha cd696d46 and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, and whether it is SUBSTANCE or INFRASTRUCTURE, with the file:line where applicable.
4. Explicitly answer: did `host-install` pass — i.e. were the catalog's `sources` entries accepted at load against the TL scheme? This is the single most important answer in your report, and it closes an open question from the previous pipeline.
5. Explicitly answer: did `regen-idempotence` pass, and what manifest hash did it print?
6. If all six green, say so plainly with the pipeline id as evidence, and note that the three gaps from 556 are now closed.
7. If a pipeline exists but no runner picked up its jobs, say "CI channel unproven". A transient `HTTP 502` from the glab API is known on this host — retry the poll rather than reporting it as a job failure.

I'll start by finding the pipeline for that SHA.

Pipeline **558** found for sha cd696d46, currently `pending`. Polling.

All six jobs created (1528–1533), no runner attached yet. Polling.

Waiting on the shared runner (pipeline 556 still occupies it).

Runner attached — `guard` already green. Continuing.

`verify:8.3` green (329s) — the new backfill caller and its test passed.

`verify:8.4` green (405s). `regen-idempotence` now running — this settles the manifest hash gap.

`regen-idempotence` green. Now `host-install` running — the highest-risk unknown.

Manifest hash `aef6e07cc498` — identical to the known-good value.

**`host-install` SUCCESS** — the key question is settled. Pulling its log as evidence while `pg-tests` starts.

`RESULT: PASS — the package installs and boots in a fresh Laravel host` — boot means `MirrorCatalog` loaded, so the `sources` entries passed TL-scheme validation. Last job outstanding: `pg-tests`.

# CI WATCHER REPORT — pipeline 558, sha `cd696d46`

## 1. Pipeline
**558** (sha `cd696d4684d21f358a9940e7eb97f291cdd80cc3`, ref `main`) — final state **`success`**.
Runner: `shared-baremetal-runner` (channel proven — all six jobs ran on it).

## 2. Per-job table

| Job | ID | State | Duration |
|---|---|---|---|
| `guard` (credential-guard) | 1528 | ✅ success | 16.5s |
| `verify:8.3` | 1529 | ✅ success | 329.3s |
| `verify:8.4` | 1530 | ✅ success | 405.1s |
| `regen` (regen-idempotence) | 1531 | ✅ success | 119.9s |
| `host-install` | 1532 | ✅ success | 125.4s |
| `pg` (pg-tests) | 1533 | ✅ success | 141.2s |

## 3. Failures
**None.** No job failed, so no SUBSTANCE-vs-INFRASTRUCTURE excerpt applies. (Two harmless infra wobbles, both non-fatal and inside successful jobs: `Failed to extract cache` warnings, and the queue wait while 556 held the runner.)

## 4. Did `host-install` pass — were the `sources` entries accepted at load against the TL scheme?
**YES.** This was the highest-risk unknown from 556 and it is now closed. Verbatim from job 1532:

```
$ php bin/prove-host-install.php
prove-host-install: network reachable (repo.packagist.org:443).
teleframe host-install proof
  … composer create-project laravel/laravel (no scripts, no install)
  … composer update (installs Laravel + this package, runs package:discover)
  ✓ teleframe:doctor terminates and fails loudly non-interactive
RESULT: PASS — the package installs and boots in a fresh Laravel host.
```

The package **booted** in a clean Laravel host. Boot implies `MirrorCatalog` was loaded, so the new `tf_bot_infos` `sources` entries across `userFull`/`chatFull`/`channelFull` were validated against the TL scheme and accepted. The install-down-at-boot failure mode you were worried about did **not** occur.

## 5. Did `regen-idempotence` pass, and what hash?
**YES.** Manifest hash printed: **`aef6e07cc498`** — byte-identical to the known-good hash, despite the catalog having changed twice since. Verbatim (job 1531, printed three times, once per regen pass):

```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
$ diff -r /tmp/regen-a/src/Schema/Generated /tmp/regen-b/src/Schema/Generated
```

No diff. The pre-existing benign `W-04 leaving GENERATED stale migration in place (pass --prune …): stale-generated.php` warning is unchanged behaviour, not a new finding.

## 6. Verdict
**All six jobs green on pipeline 558.** Evidence: pipeline 558 `success`, all of 1528–1533 `success`.

**The three gaps from pipeline 556 are now closed:**
- `host-install` ✅ ran and passed — `sources` accepted at load.
- `regen-idempotence` ✅ ran the gate, hash `aef6e07cc498` matches.
- `pg-tests` ✅ ran — `OK (11 tests, 144 assertions)` over the Postgres truth track.

556's failure was purely INFRASTRUCTURE (TLS `unexpected eof` at clone, exit 128, with `host-install`/`pg-tests` skipped downstream). 558 retried the clone cleanly and every skipped job now has a real green result.

**Bonus confirmation on this push's own change:** the new runtime behaviour in `BackfillCommand` — dialing the account's own full user and feeding the result through `MirrorResultPolicy` — did not disturb the existing backfill test on either PHP 8.3 (`verify:8.3`) or 8.4 (`verify:8.4`), and the 3 new tests in `tests/Console/MirrorResultSyncPlacesRowTest.php` passed. No extra-request or extra-row regression.
