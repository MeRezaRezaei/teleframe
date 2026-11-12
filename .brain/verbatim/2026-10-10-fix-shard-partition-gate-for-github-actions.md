You are a CHILD AGENT at level L2. You own ONE narrow thing: repair `bin/verify-shard-partition.php` so it verifies test ownership against wherever CI actually lives, instead of hardcoding `.gitlab-ci.yml`. You may nest one L3 subagent to check GitHub Actions YAML shape, but do the edit yourself. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The defect, verbatim from the gate
```
FAIL  owned_elsewhere says job "mysql-tests" owns tests/MySql, but .gitlab-ci.yml has no such job — those tests are now owned by NOBODY
FAIL  owned_elsewhere says job "pg-tests" owns tests/Pg, but .gitlab-ci.yml has no such job — those tests are now owned by NOBODY
SHARD PARTITION BROKEN — 2 problem(s)
```
`bin/verify-shard-partition.php` reads `.gitlab-ci.yml` unconditionally (`$root.'/.gitlab-ci.yml'` around line 415, error text around line 430). The project MOVED CI to GitHub Actions (commit `ddbdef18`, "ci: move CI/CD to GitHub Actions; GitLab becomes the private/public split"), so `mysql-tests` and `pg-tests` now live in `.github/workflows/db-tracks.yml`. The gate therefore reports tests that are genuinely still owned as owned by NOBODY.

**That failure mode is the whole reason this gate exists**, and its own message says so: *"A shard that silently loses tests is worse than a slow job, because a slow job is obviously slow."* So the fix must NOT weaken the check into a warning or a skip. It must make the check follow CI to its new home.

## What to do
1. Read `bin/verify-shard-partition.php` fully, especially the `owned_elsewhere` check and the GitLab-specific parsing (it uses `symfony/yaml` to parse `.gitlab-ci.yml`, and parses each job's `script` to confirm the paths it claims are actually run there).
2. Determine how CI is actually structured now: read `.github/workflows/db-tracks.yml`, `verify-php.yml`, `regen-gates.yml`, `security.yml`, and `.gitlab-ci.yml`. Note the structural difference — GitLab jobs use `script:`, GitHub Actions jobs use `steps:` with `run:`. Do not assume they map one-to-one.
3. Make the gate **CI-location-agnostic**: discover the CI definitions that exist (`.github/workflows/*.yml` and/or `.gitlab-ci.yml`), and verify `owned_elsewhere` claims against whichever are present. If BOTH exist, check both — a test owned by a job in either file is owned.
4. **Do not weaken the semantics.** The check must still prove the claiming job really runs those tests (matching the `run:`/`script:` command text), and must still FAIL when a genuinely-unowned test exists. Keep the failure wording's intent.
5. **Prove the repair with a negative control:** temporarily break something the gate should catch (for example point an `owned_elsewhere` claim at a job name that does not exist in any workflow, or rename the `db-tracks.yml` job) and show the gate FAILS; then restore and show it PASSES. Report both outputs verbatim. Without this, the fix is unproven.
6. Run the gate and report the verbatim final output and exit code.

## Hard constraints
- Edit ONLY `bin/verify-shard-partition.php` (and add a test for it ONLY if you can do so without touching other files — prefer not to). Do NOT edit `.gitlab-ci.yml` or any `.github/workflows/*` file: a concurrent swarm owns CI and is working there.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. NEVER `git add -A`.
- READ-ONLY elsewhere. No migrations, no `bin/generate-mirror-shape.php`, no `teleframe:regenerate`, no `migrate:fresh`, no Telegram contact.
- NEVER read `.env` or any credential file; never print a secret.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. What CI layout you found, and the structural difference you had to bridge.
2. What you changed, and why it does not weaken the check.
3. The negative-control evidence, both halves, verbatim.
4. The final gate output and exit code.

I'll start by registering myself, then reading the gate.

Registered. Now reading the gate fully.

Structure is clear. Now the edit — making CI discovery location-agnostic.

Now update the stale doc block in `partition()` that names `.gitlab-ci.yml` specifically.

Now the negative controls. I'll do them in a throwaway temp root (symlinks + copies) so I never touch the repo's CI files.

All four negatives staged. Running the gate against each.

All four negatives fail correctly. Now confirming the clean copy still passes, plus a direct probe of both dialect extractors (GitLab-only path included, since the repo's current `.gitlab-ci.yml` no longer has the test jobs).

The lib's top-level `chdir` moved me out of the repo root — re-probing with the real root.

Both dialects parse; `.gitlab-ci.yml` now holds the mirror/agent jobs and the workflow files hold the test jobs. Cleaning up temp roots and confirming the repo tree is untouched apart from my one file.

Done. Only `bin/verify-shard-partition.php` and my registry row are mine; the `src/` and `composer.json` changes are the concurrent swarm's.

## 1. CI layout found, and the structural gap

Five CI definitions exist, in two different dialects:

| File | Dialect | Jobs |
|---|---|---|
| `.gitlab-ci.yml` | GitLab | `publish-public`, `warm-live-host`, `opencode-read`, `opencode-write`, `opencode-verify` |
| `.github/workflows/db-tracks.yml` | Actions | **`pg-tests`, `mysql-tests`** |
| `.github/workflows/verify-php.yml` | Actions | `verify`, `verify-shards`, `verify-shard-rollup` |
| `.github/workflows/regen-gates.yml` | Actions | `regen-idempotence`, `standalone-smoke` |
| `.github/workflows/security.yml` | Actions | `credential-guard`, `public-surface` |

The gap that caused the false drop: **GitLab jobs carry their commands in `script:`, Actions jobs carry them in `steps[*].run`.** There is no `script:` key anywhere in a workflow, so the old code's `$pipeline[$job]['script']` was structurally unreachable for every job that actually matters. The shape also differs — GitLab jobs are *top-level keys* (mixed in with reserved keys like `stages`, `variables`, `default`, `cache`), Actions jobs live under a nested `jobs:` map keyed by job id.

## 2. What changed

`verifyOwnerRuns()` no longer reads a named file. New `ciDefinitions()` globs `.github/workflows/*.{yml,yaml}` plus `.gitlab-ci.yml` (sorted, so the report is reproducible), parses each with the same `PARSE_CUSTOM_TAGS` flag, and flattens both dialects to one shape: `job id => the command text that job executes`. `gitlabJobs()` extracts `script:`; `actionsJobs()` walks `jobs.<id>` collecting every `run:` value. `ownerProblems()` then holds the two assertions once, dialect-blind.

**Why it is not weaker:**
- Still a real YAML parse of the job's own commands, not a substring search of the file.
- Still requires the claiming job to invoke `phpunit` **and** name **every** claimed path.
- A parse failure is treated as *unverifiable*, never as "this file has no jobs" — control D proves that: with no CI definition at all the gate reports two FAILs rather than passing.
- The old code silently accepted *any* top-level key as a job. GitLab job detection is now "is a mapping with a `script`", which is stricter, not looser.
- When several definitions declare the same job id, the entry passes only if one satisfies the claim in full.

I did not add a test: the PHPUnit suite in this repo invokes this gate from `tests/Concerns/ShardPartitionTest.php`, and any new test file would land outside `bin/`, so I kept to the one file I own. The negative controls below are the proof instead.

## 3. Negative-control evidence

Staged in throwaway temp roots (symlinked `vendor`/`tests`/`src`, copied CI files) — the repo's own CI files were never edited.

**A — the owning job renamed in `db-tracks.yml`:**
```
FAIL  owned_elsewhere says job "pg-tests" owns tests/Pg, but no such job exists in .gitlab-ci.yml, .github/workflows/db-tracks.yml, .github/workflows/regen-gates.yml, .github/workflows/security.yml, .github/workflows/verify-php.yml — those tests are now owned by NOBODY

SHARD PARTITION BROKEN — 1 problem(s). A shard that silently loses tests is worse
than a slow job, because a slow job is obviously slow.
EXIT=1
```

**B — the claim repointed at a job name that exists nowhere:**
```
FAIL  owned_elsewhere says job "pg-testz" owns tests/Pg, but no such job exists in .gitlab-ci.yml, .github/workflows/db-tracks.yml, .github/workflows/regen-gates.yml, .github/workflows/security.yml, .github/workflows/verify-php.yml — those tests are now owned by NOBODY

SHARD PARTITION BROKEN — 1 problem(s). A shard that silently loses tests is worse
than a slow job, because a slow job is obviously slow.
EXIT=1
```

**C — the job survives but stops running the area (`run:` → `tests/Ingest`):**
```
FAIL  job "pg-tests" in .github/workflows/db-tracks.yml is named as the owner of tests/Pg but its commands never mention that path — the claim is stale

SHARD PARTITION BROKEN — 1 problem(s). A shard that silently loses tests is worse
than a slow job, because a slow job is obviously slow.
EXIT=1
```

**D — no CI definition at all:**
```
FAIL  no readable CI definition was found (.github/workflows/*.yml or .gitlab-ci.yml), so owned_elsewhere job "mysql-tests" cannot be verified — counted as unowned rather than as verified
FAIL  no readable CI definition was found (.github/workflows/*.yml or .gitlab-ci.yml), so owned_elsewhere job "pg-tests" cannot be verified — counted as unowned rather than as verified

SHARD PARTITION BROKEN — 2 problem(s). A shard that silently loses tests is worse
than a slow job, because a slow job is obviously slow.
EXIT=1
```

**Positive control** — the same temp root, unmodified, with both dialects present and `.gitlab-ci.yml` defining no test job:
```
EXIT=0
```

I also probed the GitLab path directly against a synthetic GitLab-only root (since the repo's current `.gitlab-ci.yml` no longer defines these jobs, that branch is otherwise unreachable from here): a `script:` naming `tests/Pg` passes, and a `script:` naming `tests/Ingest` produces `job "pg-tests" in .gitlab-ci.yml is named as the owner of tests/Pg but its commands never mention that path — the claim is stale`. Both dialects behave identically.

## 4. Final gate output

```
$ php bin/verify-shard-partition.php
SHARD PARTITION OK — every collected test is run by exactly one shard

  shard-1                        188 tests
  shard-2                        221 tests
  shard-3                        1062 tests
  shard-4                        269 tests
  shard-5                        820 tests
  shard-6                        251 tests
  shard-7                        1201 tests
  shard-8                        499 tests
EXIT=0
```

`php -l` clean. Nothing committed or pushed; no repo file other than `bin/verify-shard-partition.php` and my registry row was touched.
