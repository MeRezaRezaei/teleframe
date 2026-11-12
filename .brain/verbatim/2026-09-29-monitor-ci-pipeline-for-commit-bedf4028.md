You are a CI WATCHER for the Teleframe repo at /home/me/Documents/projects/teleframe. You are L2. Your ONLY job is to watch the pipeline for the most recent push to `main` and report. Do not fix anything. Do not edit any file. Do NOT run any `git` command — the worktree is shared and another agent may be coding in it.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE PUSH: commit bedf4028 "two shipped primary keys the payload could never supply". Find its pipeline BY SHA (it will be 544 or later; 543 and earlier are settled and NOT yours):
  cd /home/me/Documents/projects/teleframe
  export GITLAB_HOST=gitlab.pubg-sell.ir
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>"
  timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs"
  timeout -k 5 60 glab ci status     # newest only
For a failing job id J: timeout -k 5 90 glab api "projects/MeRezaRezaei%2Fteleframe/jobs/J/trace"

SIX JOBS must ALL be `success`: `verify:8.3`, `verify:8.4`, `pg` (pg-tests), `host-install`, `regen` (regen-idempotence), `guard` (credential-guard).

WHAT THIS COMMIT CHANGED, and which job would catch a mistake:
- `src/Schema/Mirror/MirrorTableEntry.php`, `MirrorCatalog.php`, `MirrorFactDecomposer.php` — a new `keyFrom` key-derivation mechanism, plus a fix so the `constructor` discriminator column is written ONLY on tables that declare it (it was previously written unconditionally, which would have inserted a column the shipped DDL does not have on single-constructor tables).
- `src/Schema/schema/mirror-catalog.json` — `"key"` and `"keyFrom"` added on `tf_bot_infos` and `tf_saved_star_gifts`.
- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` — extended; the two tables left the skip list. `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php` — new.

HIGHEST-RISK JOB — and this is a genuine blast-radius risk, not a formality: **`MirrorFactDecomposer` is on the shared ingest path for EVERY mirrored fact, not just these two tables.** The `constructor`-column change alters the row written for every parent fact in the project. If any OTHER table's DDL relied on that column being written unconditionally, or if any table declares a constructor set the DDL disagrees with, the failure appears across the whole suite. So:
- `verify:8.3` / `verify:8.4` are the jobs to watch — they run phpunit + phpstan over the full suite, which is where a shared-path regression surfaces.
- `pg-tests` is the second-worst: it runs the real Postgres truth track through the same decomposer.
- `regen-idempotence` should stay green — no `@generated` file was edited, but confirm `php bin/regenerate` still reproduces the tree exactly, since the catalog changed and the manifest hash must not shift.

If a failure appears, the paste that matters is the failing TEST NAME and the assertion diff, plus which table it concerns. Do not paraphrase it.

POLLING: every 45-60 seconds, each poll behind its own timeout. The previous pipeline's verify jobs took ~8 minutes (484-499s), which is longer than the ~5m15s earlier estimate — budget for that. No tight loop. MAXIMUM 45 polls (~45 min); if unfinished, report state and pending jobs, then stop.

REPORT BACK:
1. The pipeline id for sha bedf4028 and its final state.
2. A per-job table: job name, state, duration.
3. If ANY job failed: the job name AND the verbatim log excerpt, the failing test name, and the file:line it points at. Do NOT paraphrase an error away — the raw text is the deliverable.
4. Explicitly state whether `regen-idempotence` passed, i.e. whether the manifest hash stayed `aef6e07cc498` despite the catalog gaining `keyFrom` fields. If the hash CHANGED, that is a significant finding — report it prominently.
5. If all six green, say so plainly with the pipeline id as evidence.
6. If a pipeline exists but no runner picked up its jobs, say "CI channel unproven" plainly. A pipeline id proves a job was created, NOT that it passed. Note that a transient `HTTP 502` from the glab API is a real thing on this host — if you see one, retry the poll rather than reporting it as a job failure.

I'll start by finding the pipeline for that commit.

Pipeline **546** matches sha `bedf40284ff7...` and is `running`. Checking jobs and whether a runner attached.

CI channel proven — `shared-baremetal-runner` picked up the jobs. `guard` already green; both verify jobs running. Polling.

Both verify jobs green — the highest-risk signal is clear. Waiting on the remaining four.

regen-idempotence is green. Pulling its trace to confirm the manifest hash explicitly rather than inferring it.

Manifest hash confirmed as `aef6e07cc498` on both regen runs — unchanged. Four green so far; waiting on `host-install` and `pg-tests`.

## CI Watcher Report — pipeline 546

**1. Pipeline:** id **546**, sha `bedf40284ff77d4031f56568f8ff6668299c76f9` (commit `bedf4028`, ref `main`). Final state: **`success`**, duration 693s, finished `2026-09-29T17:29:44Z`. Runner `shared-baremetal-runner` picked up every job — CI channel proven, not just a created job.

**2. Per-job:**

| job | id | state | duration |
|---|---|---|---|
| `credential-guard` | 1470 | success | 26.3s |
| `verify:8.3` | 1471 | success | 374.5s |
| `verify:8.4` | 1472 | success | 368.5s |
| `regen-idempotence` | 1473 | success | 80.9s |
| `host-install` | 1474 | success | 111.7s |
| `pg-tests` | 1475 | success | 100.2s |

**3. Failures:** none. No test names or assertion diffs to report.

**4. regen-idempotence — passed, manifest hash unchanged at `aef6e07cc498`.** Confirmed from the trace, not inferred: both regen runs (into `/tmp/regen-b` and in-tree) printed

```
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
```

and the subsequent `git status --porcelain -- src/Schema/Generated` was empty, followed by `OK (267 tests, 18698 assertions)`. The catalog's new `key`/`keyFrom` fields did **not** shift the manifest hash. No significant finding here.

**5. All six green** — pipeline **546** is `success`, with the two shared-path watch jobs (`verify:8.3`, `verify:8.4`) both passing, which is the signal that mattered for the `MirrorFactDecomposer` constructor-column change. The new/extended tests (`MirrorResolverKeyMatchesShippedDdlTest`, `MirrorDerivedKeyPlacesRow`) run inside those suites, and the Postgres truth track (`pg-tests`) passed through the same decomposer. No other table's DDL depended on the column being written unconditionally.

One note so it isn't misread later: the regen trace contains several `[teleframe][W-04]` lines on the `01E` stream about hand-authored/stale migrations being left in place. Those are expected warnings from the generator's own test fixtures — the job reported `Job succeeded` and the suite was fully green.
