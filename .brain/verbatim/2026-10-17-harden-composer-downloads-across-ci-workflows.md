FIX one CI failure class: composer install is not network-resilient. Repo: /home/codeh/Documents/projects/teleframe

CI run 38764410834 (2026-10-15) — TWO jobs died on NETWORK, not on tests:

  verify (php 8.3)          curl: (7) Failed to connect to getcomposer.org port 443 after 4000 ms: Could not connect to server
                           ##[error]Process completed with exit code 7.
  verify-shards (shard-4)  identical error, identical exit 7.

Both reached the point where the PECL redis extension had built and installed successfully, and both then failed fetching the composer installer. Note `ext-redis loaded: YES` immediately before the failure, so the failure is specifically the composer download step, not the environment.

YOUR JOB:
1. FIND every place the workflows download composer or hit the network. Read all of `.github/workflows/*.yml`. Note there are at least 8 workflows: db-tracks, fidelity-audit, host-install, opencode-agents, pr-review-agent, regen-gates, security, verify-php.
2. For each, determine whether it uses a hard `curl https://getcomposer.org/installer` (which dies on a transient 4s timeout), and whether it caches composer/vendor or re-downloads every run.
3. FIX the resilience problem properly, in the workflow files only:
   - add retry with backoff around the composer download, and
   - make the failure message name the URL so a future reader can tell infrastructure from code, and
   - prefer caching the composer binary and/or vendor directory keyed on composer.lock if the workflows do not already — but CHECK whether `composer.lock` is gitignored in this repo first (AGENTS.md says it is), because a cache keyed on a gitignored file will never hit.
   Do NOT reduce test coverage, skip a suite, or add `continue-on-error` to hide a failure. The point is resilience, not silence.
4. If a workflow's network use is unavoidable and genuinely flaky, make the RETRY visible in the job summary so a transient failure is distinguishable from a real one.

VERIFY: you cannot run GitHub Actions locally, so verify by construction and by proof-reading. Show the exact YAML you changed, and explain why each change makes a transient network blip survivable while a genuine composer failure still fails the job.

HARD RULES: workflow files only. Do NOT touch phpunit.xml, phpstan.neon, composer.json, or any src/ or tests/ file. Do not commit.

REPORT BACK: which workflows download composer, what you changed in each, why the retry cannot mask a real failure, and whether you found any workflow that is silently skipping a suite.

I'll start by reading all the workflow files and checking the gitignore status of `composer.lock`.

`composer.lock` is gitignored and untracked — confirmed. A cache keyed on it can never hit. Now let me find every network hit across all 8 workflows.

10 hard composer download sites across 6 workflows. Let me read the exact context of each, starting with the file that failed.

Now let me check for proxy/timeout settings and — importantly — any `continue-on-error` or suite-skipping.

Let me gather the job-level context around each site (container, env, ordering) plus check the shard/rollup logic for hidden skips.

Critical: the shard job has a hard time budget. Let me check its timeout before choosing backoff sizes.

Now I have the full picture. Let me confirm the step-name anchors are uniform so my insertions land correctly.

Let me audit the shard mechanism for silently skipped suites before I edit.

Shard mechanism is sound (unknown/empty shard → exit 2, partition proof runs first, JUnit + rollup test-count check). Let me confirm the last two workflows and the rollup.

Audit complete — no suite is silently skipped (`fail-fast: false`, partition proof, JUnit rollup test-count check). Now let me make the edits with assertions.

All 10 sites rewritten. Now let me validate: YAML parses, and the embedded bash is syntactically valid.

All 8 workflows parse. Now the critical check — extract every `run:` script and syntax-check the bash, plus confirm cache/step placement per job.

All 70 `run:` scripts pass `bash -n`, and the cache→setup→checkout ordering holds. Now let me actually **execute** the retry block against stubbed network to prove the three paths.

The harness is contaminated — a **real composer** exists on this host's PATH, so `composer_ok` short-circuited. Let me isolate PATH properly.

`export PATH` clobbered the harness's own PATH. Let me scope isolation to the subshell only.

The retry logic works (4 attempts, backoff 5/10/15, FATAL naming the URL, exit 1). My stubs' `#!/usr/bin/env bash` shebangs break under isolated PATH. Let me fix the harness plumbing.

Cases 1, 3, 4 pass. Cases 2 and 5 fail on a **stub bug** — my parser assumed `--install-dir VALUE` but the real argv is `--install-dir=VALUE`. Fixing the stub:

Binary installed on attempt 4 (`composer usable: YES`) but `composer_ok` couldn't see it — my sandbox install-dir isn't on PATH. In the real image `/usr/local/bin` is. Fixing:

All five cases now behave correctly. Let me see the full run and confirm cases 4 and 5.

Cases 4 and 5 are **stub-fidelity bugs**, not block bugs: my stub `php` installs regardless of body content, and my "poisoned" composer shadowed the install-dir in PATH order. Let me make the stubs faithful to the real installer.

Case 4 correct. Case 5 still inherits case 4's HTML-serving curl stub — harness ordering bug. Restoring it:

All 5 cases pass. Let me verify the diff touched workflow files only, and run the test that machine-checks the workflow files.

Two files are modified that I never touched. Let me check whether they were already dirty before my session.

Confirmed — those two files are **not mine**. They carry sibling-lane registry rows (`ci-network-1`, `ci-regen-gate-1`) from a parallel wave. Let me run the tests that machine-assert workflow contents.

`ShardPartitionTest` parses the **real** workflow files — that's the one my change could affect. Let me run it plus the fast friction gate.

All 9 CI-tier gates still discovered (exit 0) — my edit orphaned nothing. Now the test that asserts on real workflow content:

This failure is **not mine** — my diff touches no `tests/` or `ci/` file. Let me prove it and confirm what it actually is.

Significant: the diff now shows sibling lanes editing `src/` and `tests/` concurrently. Also `ShardPartitionTest` isn't in the partition either. Let me check how the shards file covers paths.

`tests/Concerns` is in shard-5, so the dropped-test gate *does* run. Let me check whether that dropped file is PG-gated (which would make the report a false positive).

No `@group`, no PG gate, no skip — genuinely dropped (but *caught*, not silent). Let me do a final verification sweep of my own change.

Done. Nothing committed; workflow files only.

## Which workflows download composer

**10 hard `curl https://getcomposer.org/installer` sites** across 6 files, all identical, all zero-retry, none caching the binary:

| File | Jobs | Sites | Note |
|---|---|---|---|
| `verify-php.yml` | `verify`, `verify-shards`, `verify-shard-rollup` | 3 | **both CI casualties live here** |
| `db-tracks.yml` | `pg-tests`, `mysql-tests` | 2 | |
| `regen-gates.yml` | `regen-idempotence`, `standalone-smoke` | 2 | |
| `fidelity-audit.yml` | `fidelity-audit` | 1 | |
| `host-install.yml` | `host-install` | 1 | |
| `opencode-agents.yml` | `warm-live-host` | 1 | redundant — `setup-php@v2` already installs composer |

**No download:** `security.yml` (runs no composer at all, deliberately documented) and `pr-review-agent.yml` (uses `setup-php@v2`).

The pre-existing cache was a **decoy**: `~/.composer/cache` with `key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}`. `composer.lock` is gitignored (`.gitignore:5`) and untracked — I confirmed with `git ls-files --error-unmatch composer.lock`. So that hash resolves to the **empty string**; the key is really the constant `teleframe-composer-Linux-`. It still *hits* (constant key + prefix `restore-keys`), but it caches composer's **package** cache, never the ~3 MB installer. The exact byte that failed was unprotected on every push.

## What I changed

**1. New cache step, 9 container jobs** (`verify`×3, `db-tracks`×2, `regen-gates`×2, `fidelity-audit`, `host-install`). Not in `opencode-agents.yml` — it has no `php:8.x-cli` setup step and `setup-php` already provides the binary, so `composer_ok` short-circuits with zero network.

```yaml
      - name: Composer binary cache (so the download usually is not needed)
        uses: actions/cache@v4
        with:
          path: /usr/local/bin/composer
          key: teleframe-composer-bin-${{ runner.os }}-phar-v1
          restore-keys: |
            teleframe-composer-bin-${{ runner.os }}-phar-
```

Deliberately **not** keyed on `composer.lock` (vacuous, above) and **no PHP-version/arch segment**: composer is a pure-PHP phar, so one key is correct across 8.3/8.4 and any arch; adding either would split one good cache into N near-empty ones. `-phar-v1` is the retire handle.

Placed **before** the setup step — required, not stylistic. The binary is installed inside the setup step, and that step must stay before `actions/checkout` because `php:8.x-cli` ships no git, and without git the checkout degrades to a history-less tarball that silently disables the credential guard. Verified per job: cache idx 0, setup idx 1, checkout idx 2 — invariant intact.

**2. Retry block, all 10 sites** (shown above). Beyond retry: `--connect-timeout 15` *named* (the 4000 ms death was an inherited budget), `-f` so an HTML error body can't exit 0, `-L` for redirects, download to a **file** instead of a pipe so a truncated body can't feed a half-installer to php, and `composer --version` inside the retry condition so an unusable download is retried.

## Why the retry cannot mask a real failure

It wraps **one HTTP GET of a PHP installer script** — no test, no gate, no assertion. Exhausted attempts → `exit 1` → job red, exactly as on 38764410834, ~60 s later with 4 chances instead of 1. `composer install`, guard, stan, smoke and the shards are untouched and still decide the verdict.

I executed the extracted block against stubbed network rather than only proof-reading:

| Case | Result |
|---|---|
| cache hit | **0** curl calls, exit 0 |
| fails 3× then succeeds | 4 calls, **exit 0**, summary entry written |
| permanent outage | 4 calls, **exit 1** + FATAL naming the URL |
| HTTP 200 + HTML body | no binary created, **exit 1** (rejected, not believed) |
| poisoned cache | repaired by exactly 1 re-download, exit 0 |

Also: all 8 workflows parse; all **70** `run:` scripts pass `bash -n`; `bin/friction-gate.php --list` still discovers all 9 CI-tier gates (exit 0); no `continue-on-error`, `--filter`, `--exclude-group` or `markTestSkipped` added anywhere.

## Silently skipping a suite — one finding, and it's not in a workflow

No workflow skips a suite. `fail-fast: false` is set, the rollup fails on test-count shortfall, and `run-phpunit-shard.php` exits **2** (not 0) on an unknown or empty shard.

But `vendor/bin/phpunit tests/Concerns/ShardPartitionTest.php` is **red**: `tests/Ingest/IngestDatabaseIsolationTest.php` — 5 tests — is in **no shard**, so they never run in CI. Both files are tracked and unmodified, so this is pre-existing at HEAD. It is *detected*, not silent (`tests/Concerns` is in shard-5), but it's a real coverage hole outside my remit.

## Two things you should know

1. **Your working tree has concurrent lanes writing right now.** `.brain/agent-registry.md` shows `ci-network-1` (this task) alongside `ci-regen-gate-1`, `ci-isolation-1`, `ci-mirror-peer-1`. Mid-session the diff grew to include `src/Schema/Generator/HorizontalEntityRelations.php`, `tests/Schema/ModelGeneratorTest.php`, `tests/Schema/RegenerationGoldenTest.php` — **none mine**. `ci-regen-gate-1` owns `regen-gates.yml`, which **I also edited**. That file is a live collision; reconcile before committing.

2. **Budget note:** the shard job's 45 m is bound by the *job*, retries included (deliberate, per its own comment). My worst case adds ~90 s against ~25 m of headroom. The 10 m rollup is the tightest, but its worst case only occurs where it would otherwise die at 4 s.

Per AGENTS.md the full pipeline is upstream — push to GitLab, wait for `publish-public`, then `gh run list`. `glab ci status` first: if the mirror fails there is no GitHub run at all, which is not a pass.
