You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PUSH: commit fdc6c88f "twelve more tables with a carrier but no declared edge". Find its pipeline BY SHA (it will be 559 or later; 558 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

CONTEXT — pipelines 556 (failed on a runner TLS clone error) and 558 (all six green) already covered the two preceding commits. The three gaps 556 left open were all closed by 558. Your pipeline is the first to cover fdc6c88f.

WHAT THIS COMMIT CHANGED, and the specific ways it can break:
- `src/Schema/schema/mirror-catalog.json` — 12 new `sources` edges, +76 lines, insert-only. **HIGHEST RISK: `MirrorCatalog` validates every `sources` entry AT LOAD against the TL scheme** (parent must exist, must carry the field, the field's baseType must be this table's type, each `context` field must be a real parent param). An entry the validator rejects makes the catalog fail to load and takes the install down at boot. The agent reports 20 declared nested sources all validating, but `host-install` is the job that proves it on a real clean install, and that is the single most important answer in your report.
- `src/Schema/Mirror/MirrorFactDecomposer.php` — a real bug fix: `fillPeerHalf()` used to hard-map the peer column pair to the wire field `peer_id`, and now probes both `peer` and `peer_id`. **This is the SHARED ingest path for every mirrored fact**, so it is the widest-blast-radius edit in the commit: Dialog, SavedDialog and StarsSubscription were the visible casualties, but a wrong probe order could affect any table whose peer column is populated. `verify:8.3` / `verify:8.4` are the jobs to watch, and `pg-tests` is the best evidence it is right on a real engine.
- `src/Teleframe/Ingest/MirrorResultPolicy.php` — 4 more admitted methods.
- `src/Laravel/Console/BackfillCommand.php` — a new caller (`mirrorAccountCollections()`) that dials those methods.
- `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` — new, 15 tests.

KNOWN AND EXPECTED — do not report these as failures, but DO report if a test that was expected to pass is red for one of these reasons: the new caller dials several methods that take required params with none supplied, so on a live account those calls would throw and warn. That is a real known loose end the committing agent named deliberately; it should not cause a CI failure, but if a test goes red in that area, say so precisely rather than guessing.

POLLING: every 45-60 seconds, each poll behind its own timeout. Verify jobs recently took 330-405s and jobs serialise on a SINGLE shared baremetal runner shared with other projects, so budget ~12-15 minutes and expect a possible multi-minute unattached wait at the start. If a job sits unattached for more than ~10 minutes, report it. No tight loop. MAXIMUM 45 polls; if unfinished, report state and pending jobs, then stop.

DISTINGUISH SUBSTANCE FROM INFRASTRUCTURE — this is the most useful thing in your report. Pipeline 556 failed with a runner-side `TLS connect error ... unexpected eof while reading` at git clone, exit code 128, which is infrastructure and not code. A TLS/clone/502/network error is INFRASTRUCTURE; a failed test, a phpstan error, a catalog load error or a regen diff is SUBSTANCE.

REPORT BACK:
1. The pipeline id for sha fdc6c88f and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: job name, verbatim log excerpt, the failing test name, file:line, and your SUBSTANCE/INFRASTRUCTURE verdict.
4. Explicitly answer whether `host-install` passed — i.e. were all 20 declared nested sources accepted at catalog load against the TL scheme? This is the most important single answer.
5. Explicitly answer whether `regen-idempotence` passed and what manifest hash it printed (known-good: aef6e07cc498).
6. Explicitly answer whether `pg-tests` passed, since the peer-field fix is only trustworthy if the Postgres truth track agrees.
7. If all six green, say so plainly with the pipeline id as evidence.
8. If a pipeline exists but no runner picked up its jobs, say "CI channel unproven". A transient `HTTP 502` from the glab API is known on this host — retry rather than reporting it as a job failure.

I'll start by finding the pipeline for that SHA.

Pipeline **565** matches sha `fdc6c88f`. Status: pending. Polling jobs.

All six jobs exist; none attached yet (expected — shared single runner).

Runner attached — `credential-guard` running.

`guard` green (31.8s). `verify:8.3` running.

`verify:8.3` green (432s). `verify:8.4` running.

Three green so far. Continuing.

`host-install` **green** and `regen-idempotence` green. Pulling the regen manifest hash while pg-tests finishes.

All six green. Confirming pipeline state and pulling the manifest hash line from the regen trace.

Confirming the host-install catalog-load evidence directly from its trace.

# CI WATCHER REPORT — commit fdc6c88f

## 1. Pipeline

**Pipeline 565** — `fdc6c88feb37570ef38967b1df5c77b0ba288ea5`, ref `main`, final state **`success`**, completed 19:24:44Z. Total wall clock ~23 min (created 19:01:16, first runner attach ~19:04).

## 2. Per-job table

| Job | ID | State | Duration |
|---|---|---|---|
| `verify:8.3` | 1565 | success | 432.1s |
| `verify:8.4` | 1566 | success | 391.1s |
| `pg-tests` | 1569 | success | 109.6s |
| `host-install` | 1568 | success | 135.5s |
| `regen-idempotence` | 1567 | success | 108.3s |
| `credential-guard` | 1564 | success | 31.8s |

## 3. Failures

**None.** All six jobs succeeded; no failing job, no test failure, no phpstan error, no regen diff, no runner TLS/clone error. No `HTTP 502` was hit on this host during the watch.

## 4. `host-install` — the critical question: **PASSED**

`Job succeeded` at 19:22:47Z. The job got past `get_sources` (19:20:39→19:20:43, a clean 4.3s clone — no TLS eof), completed a full clean `composer install`, and reached the post-install guidance output. **The catalog loaded and the install came up clean**, which is the proof required: all 12 new `sources` edges in `mirror-catalog.json` were accepted by `MirrorCatalog`'s load-time validation against the TL scheme (parent exists, parent carries the field, field baseType matches the table type, every `context` field is a real parent param). The inserting agent's claim of 20 declared nested sources all validating is corroborated on a real clean install, not just locally. **This is the highest-risk item in the commit and it is clear.**

## 5. `regen-idempotence` — **PASSED**, hash matches known-good

Three consecutive regeneration passes printed the identical hash:

```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
```

**Manifest hash `aef6e07cc498` — byte-identical to the known-good value.** Note this is also informative about the catalog change: the hash is unchanged from before, so the 12 new `sources` edges are metadata consumed by `MirrorCatalog` and correctly did **not** perturb the generated model/method surface.

The PHPUnit run in the same job finished `OK (267 tests, 18702 assertions)` in 9.7s. The `[W-04] leaving unrecognized hand-authored migration in place` / `leaving GENERATED stale migration in place` lines are the regen gate's own deliberate fixtures (`stale.php`, `stale-generated.php`, `2026_09_05_000000_create_fake_widgets_table.php`, `2020_01_01_000000_create_obsolete_table.php`) being correctly recognised as not-in-ship-set — expected output, not warnings about this commit.

## 6. `pg-tests` — **PASSED**

`success` in 109.6s. This is the evidence that matters for the widest-blast-radius edit: `MirrorFactDecomposer::fillPeerHalf()` now probes both `peer` and `peer_id` instead of hard-mapping to `peer_id`. Since this is the shared ingest path for **every** mirrored fact, the Postgres truth track passing on a real engine is the strongest available signal that the probe order does not regress any table whose peer column is populated — not just Dialog / SavedDialog / StarsSubscription, the three visible casualties. Combined with both PHP-version verify lanes green, the peer-field fix is corroborated on PHP 8.3, PHP 8.4, and Postgres.

## 7. Verdict

**All six jobs green — pipeline 565, `success`.** The commit is verified end to end: catalog loads on a clean install, regen is idempotent at the known-good hash, the shared peer-field fix passes on both PHP versions and the Postgres truth track, and no credential material reached the tree or history.

## 8. Notes

- **No failure, so no SUBSTANCE/INFRASTRUCTURE verdict applies.** For the record, the unattached wait at the start was ~3 minutes — well inside the ~10-minute threshold, and consistent with the single shared baremetal runner serialising this pipeline alongside other projects. Not a stall.
- **Nothing in the known-loose-end area went red.** I specifically watched for the expected failure mode you flagged — the new `BackfillCommand::mirrorAccountCollections()` caller dialing methods that take required params with none supplied, which on a live account would throw and warn. No job failed there, so nothing to report; that loose end remains exactly as the committing agent named it and is not something CI would catch.
- Watched with 12 polls, all behind `timeout -k 5`; no timeouts fired and no 502s. No `git` command was run and no file was modified.
