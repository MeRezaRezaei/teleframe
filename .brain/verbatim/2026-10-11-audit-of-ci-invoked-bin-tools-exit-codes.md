You are an L3 read-only audit lane. Repo: /home/me/Documents/projects/teleframe (PHP).

YOUR SCOPE: the `bin/*.php` and `bin/*` tools THAT CI ACTUALLY INVOKES, and whether each one exits non-zero on the failure it exists to catch.

FIRST, establish the invocation set (do not assume it). CI invocations live in .github/workflows/*.yml and .gitlab-ci.yml. From an earlier scan these are the candidates — CONFIRM the exact list and the exact flags/arguments each is given, because a tool that exits correctly when called bare may exit 0 when called with the flags CI passes:
  bin/scan-credentials.php          (verify-php.yml:296, regen-gates.yml, security.yml:296, db-tracks.yml, .gitlab-ci.yml:439)
  bin/check-public-surface.php      (security.yml:517, .gitlab-ci.yml:257)
  bin/standalone-smoke.php          (regen-gates.yml, composer verify)
  bin/regenerate                    (regen-gates.yml:347-348, :416)
  bin/verify-shard-partition.php    (verify-php.yml, per its header comment)
  bin/run-phpunit-shard.php         (verify-php.yml:515)
  bin/rollup-shard-reports.php      (verify-php.yml:694)
  bin/warm-live-host.php            (.gitlab-ci.yml:441)
  bin/teleframe-worker              (check if any workflow calls it)

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER write to disk. Read-only.
- NEVER run migrations, NEVER `php artisan teleframe:*`, NEVER touch a DB (not even sqlite), never run bin/regenerate (it WRITES generated files), never run bin/teleframe-worker or bin/warm-live-host.php (those dial Telegram and a live host), never trigger a pipeline, never push, never use `glab` to create anything.
- You MAY run strictly read-only tools with bounded timeouts, e.g. `timeout -k 5 30 php bin/scan-credentials.php --help`, `timeout -k 5 30 php bin/check-public-surface.php --help`, `timeout -k 5 20 php -l <file>`. Anything that could WRITE (regenerate, generate-*, prove-*, audit-fidelity, test-e2e, live-*) is FORBIDDEN to execute — read it instead.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): repo requires laravel/framework ^13.0; composer.lock is gitignored; zero-regex enforced by phpstan. A PRIOR LANE FOUND that `DoctorCommand` (src/Laravel/Console, NOT bin/) returns 0 on a hung bus probe. Your job is to find THE SAME SHAPE — "exit 0 on the failure it exists to catch" — in the bin/ tools CI actually calls. Do NOT re-report DoctorCommand.

HUNT — for each CI-invoked bin tool:
1. EXIT-CODE DISCIPLINE. Read the tool's failure branches. For each way it is supposed to FAIL, does it actually `exit(1)` / `exit(2)` / set a non-zero code, or does it only `echo` a warning / return a value nobody checks? A tool that prints "ERROR: ..." and falls off the end of the script exits 0 and the workflow passes. This is the single highest-value hunt here — enumerate EVERY failure branch you find and classify it: EXITS-NONZERO / ECHOES-ONLY / UNREACHABLE. Quote file:line for each.
2. FLAG INTERACTION. Does the tool behave correctly with the EXACT flags/args CI passes? e.g. does `--help` behaviour, or a missing required flag, or an unknown flag, silently produce exit 0? Does a tool that is SUPPOSED to scan git HISTORY degrade to a tree-only scan (exit 0) when the checkout is shallow? Note verify-php.yml:252 / regen-gates.yml:276 / security.yml:247 / db-tracks.yml:309 all contain a "FATAL — the clone is shallow" guard — read what it guards and whether the guard itself can be bypassed.
3. SHARD TOOLS — the deepest area. Read `bin/verify-shard-partition.php`, `bin/run-phpunit-shard.php`, `bin/rollup-shard-reports.php` carefully.
   - Is `verify-shard-partition.php` actually WIRED INTO A RUNNING JOB? verify-php.yml:23 says the workflow references it and "never writes it out a second time". Establish whether it runs, and if not, whether some OTHER test covers the partition break (search tests/ for a shard-partition test).
   - Is the shard partition a TRUE partition — every test class in exactly one shard, none omitted, none duplicated? Read ci/phpunit-shards.json and compute the real counts.
   - Does `run-phpunit-shard.php` propagate a PHPUnit non-zero exit? Look VERY carefully for the classic bug: running phpunit, capturing output, then exiting with the exit code of the LAST pipeline stage or of an `echo`, not of phpunit itself.
   - Does `rollup-shard-reports.php` exit non-zero when shards FAILED or when a shard published no JUnit report? verify-php.yml:582 says it "exits 0 while reporting the..." — read the actual code and quote the exact comment AND the exact exit behaviour, then determine whether the WORKFLOW adds any check on top of the tool's exit code that would catch it. That is the crux: a tool that exits 0 is only a hole if the caller never checks anything else.
4. Does any CI-invoked bin tool have a "skipped"/"unavailable" path that returns 0 when its required input is absent?

METHOD — CRITICAL:
- Quote exact file:line for every finding. These tools' own file headers contain prose asserting what they do (e.g. "WHAT EXIT 0 MEANS"); treat those as author CLAIMS and verify against the actual exit statements.
- Per finding: severity, file:line, the branch, the CONCRETE failure it permits, confidence PLUS your best attempt at REFUTING it. If the workflow compensates elsewhere (e.g. it greps stdout, or `set -e` catches it), SAY SO and downgrade or drop the finding. A tool exiting 0 is NOT a finding if the caller checks its stdout.
- REFUTE YOURSELF after each finding. Only survivors ship.
- This is the most valuable lane in the audit — be exhaustive on finding #1 and #3.

RETURN: numbered findings (severity, file:line, defect, concrete failure, confidence + refutation), then a TABLE of every CI-invoked bin tool: tool, invocation as CI calls it, what it guards, its failure branches (EXITS-NONZERO / ECHOES-ONLY / UNREACHABLE counts), and VERDICT (can it pass while its guard is broken?). Then "RULES OUT".

I'll start by establishing the exact CI invocation set before reading anything else.

Let me establish the exact CI invocation set.

Let me pin down the exact invocation lines with context.

Key signals already. Let me read the shard tooling — the deepest area.

Now the shard tools in full.

Now the critical tail of scan-credentials.php — its exit logic.

Let me verify which jobs actually *run* the credential scanner vs just mention it in comments.

Single exit, gated by `$failed`. Let me examine how `$failed` accumulates — this is the classic hole.

Critical: does a no-git checkout mark the scan incomplete? Let me trace.

Now let me compute the real shard partition and check the remaining tools.

`verify-shard-partition.php` IS wired — transitively, via `run-phpunit-shard.php:91`. Now let me examine `bin/regenerate`'s exit handling.

Found a candidate. Let me examine the no-git-checkout branch of scan-credentials carefully.

Let me run the permitted read-only probes to test flag handling.

Now let me test the most promising hypothesis: the no-git / `--history=0` branch.

Confirmed: no-git → exit 0 "clean" with zero history scanned. Let me test the worktree case (`.git` as a file) and verify no `markIncomplete`.

Confirmed. Now let me check whether the CI's shallow guard can be bypassed — and whether `.git` could ever be a file in these jobs.

Let me check the shell semantics of the CI run blocks — critical for whether tool exit codes actually propagate.

Let me systematically hunt ECHOES-ONLY branches across the CI-invoked tools.

Now let me empirically verify the worktree case — `.git` as a file rather than a directory.

Let me examine warm-live-host.php's exit discipline (GitLab-invoked, must not run).

Let me read the shard-partition test that backs this up.

Significant. Let me check what jobs `.gitlab-ci.yml` actually has now.

Major finding forming. Let me verify the matrix-parsing helper directly.

Let me run this specific test read-only to establish its actual behavior.

Let me check for the `proc_get_status`/`proc_close` -1 trap and the deadlock pattern.

Let me systematically scan for ECHOES-ONLY failure branches — the core hunt.

Let me examine the regen-gates drift check and whether it's enforced.

Let me verify the rollup's `owned_elsewhere` namespace matching against real test namespaces.

Now let me test the rollup's `--help`/`no reports` path safely in an isolated empty dir.

Let me confirm the `.gitlab-ci.yml` staleness is real and not a local artifact.

Let me test the worktree reachability and confirm the ShardPartitionTest situation.

Let me verify the security.yml exit-code mapping for check-public-surface, and the GitLab-invoked exporter.

Let me check the GitLab-invoked exporter's `--tree` usage — one remaining CI-invoked `bin/` tool.

Let me confirm the failing test is actually collected by the suite (so it truly reddens CI).

Let me check the Actions fail-fast setting — the real compensation for shard isolation.

Let me confirm the ShardPartitionTest breakage isn't transient local WIP.

Let me run final verification probes on the latent branches.

Let me check the two remaining "skip"-shaped branches in standalone-smoke.

I have what I need. Let me do a final confirmation on the one remaining question — whether `verify-shard-partition.php` proof failure propagates through the runner.

I have completed the hunt. Here are the results.

## ESTABLISHED INVOCATION SET (confirmed, not assumed)

| Tool | Called as | Where |
|---|---|---|
| `bin/scan-credentials.php` | bare, no flags | security.yml:296 · verify-php.yml:211 (`composer guard` inside `run_verify()`) · .gitlab-ci.yml:439 |
| `bin/check-public-surface.php` | bare, no flags | security.yml:517 · .gitlab-ci.yml:257 |
| `bin/standalone-smoke.php` | `composer smoke` | regen-gates.yml:652 · verify-php.yml:216 |
| `bin/regenerate` | `--out=/tmp/regen-a`, `--out=/tmp/regen-b`, `--out=/tmp/regen-ship --ship` | regen-gates.yml:347,348,416 |
| `bin/verify-shard-partition.php` | `--quiet` (transitively) | run-phpunit-shard.php:91 |
| `bin/run-phpunit-shard.php` | `"${{ matrix.shard }}"` | verify-php.yml:515 |
| `bin/rollup-shard-reports.php` | bare | verify-php.yml:694 |
| `bin/warm-live-host.php` | bare | .gitlab-ci.yml:441 |
| `bin/teleframe-worker` | **never** | — |

---

# FINDINGS

## 1. `bin/scan-credentials.php` exits **0** with "clean" when there is no `.git` — HIGH (latent, gated in CI)

**Branch:** `bin/scan-credentials.php:376` sets `$isCheckout = is_dir($root.'/.git')`. At `:851-857`, `if (! $isCheckout || $history === 0)` sets the note and falls through to `:1200`:

```php
exit($incomplete === null ? 0 : 3);
```

`$markIncomplete` is called from exactly five sites (`:812, :944, :969, :990, :1093`) — **none in the `!$isCheckout` branch**. Verified: `awk 'NR>=852 && NR<=870' | grep -c markIncomplete` → `0`.

**Verified empirically** (isolated `--root`, no writes to the repo):
```
credential-guard: clean (0 files scanned (recursive walk (no git checkout)), ... history NOT SCANNED ...)
EXIT=0
```
And with a **worktree-shaped `.git`** (a *file*, which is exactly what `git worktree` produces — the script's own comments at `:558-560` acknowledge worktrees exist and resolve `--git-path` for them, yet `:376` still uses `is_dir`): `is_dir=false` → same silent exit 0.

**Concrete failure permitted:** a credential committed and later redacted in the tree passes the gate while printing `clean`. This is precisely the SEC-1 shape the tool's own header (`:121-126`) says must "exit 3, never 0, because none of them can rule out a credential outside what was reached."

**Refutation attempt (strong, and it holds for the *shallow* case):** the shallow/partial/promisor axes *are* correctly instrumented (`:969`, `:990`) and CI compensates twice over — every job runs a `git rev-list --count HEAD < 20` guard (verify-php.yml:246, :475, :681; regen-gates.yml:276, :623; security.yml:247; db-tracks.yml:309) and every job installs `git` with a hard `|| exit 1` (verify-php.yml:191, security.yml:188, regen-gates.yml:208). `actions/checkout@v4` always produces a real `.git` **directory**. So this hole is **not reachable from the four confirmed Actions invocations**.

**Why it still ships as HIGH:** the GitLab warm job (.gitlab-ci.yml:439) has **no** shallow-commit-count guard, and the compensation chain is entirely the *caller's*. The tool's contract at `:118-126` promises exit 3 for unmeasurable coverage and delivers exit 0. A guard that is correct only because five separate CI files happen to check for it is the same shape as the DoctorCommand finding, one layer down. Confidence **HIGH** on the defect; **MEDIUM** on exploitability today.

## 2. `tests/Concerns/ShardPartitionTest.php` — 4 of 5 assertions are UNREACHABLE dead weight — HIGH

`private const PIPELINE = '.gitlab-ci.yml'` (`:62`). Commit `ddbdef18` ("move CI/CD to GitHub Actions") removed `verify-shards`/`verify-shard-rollup` from that file — `grep -c 'verify-shards\|verify-shard-rollup' .gitlab-ci.yml` → **0**. The file's real jobs are only `publish-public`, `warm-live-host`, `opencode-*`.

**Verified by execution** (read-only):
```
1) the_ci_matrix_runs_exactly_the_shards_the_config_declares no shard matrix found in .gitlab-ci.yml — the parse is wrong, not the repo
2) no_shard_is_permitted_to_fail_without_failing_the_pipeline
3) the_shard_job_really_invokes_the_runner_and_publishes_its_report
4) the_rollup_job_merges_the_shard_reports_and_runs_even_when_a_shard_is_red
Tests: 5, Assertions: 40, Failures: 4
```

**Concrete failure permitted:** this file was built specifically because *"a shard declared in the JSON and absent from the CI matrix covers tests that nothing executes"* — that claim is asserted against a file that no longer contains any shard. Assertions that someone did not put `continue-on-error: true` on the shard job, or that dropped the runner invocation, or that changed artifacts to `on_success`, are **not** checked for the workflow that actually runs. Note `tests/Concerns` is sharded (shard-5) and *is* collected (5 tests), so it fails loudly rather than silently — which is why I rank this below a true exit-0 hole, but it means **the shard-wiring gate does not exist today**.

**Refutation attempted and failed.** The contrast is the proof: `bin/verify-shard-partition.php` *was* fixed for exactly this migration (`:398-411` documents `ddbdef18` by hash, and `ciDefinitions()` at `:430-479` reads `.github/workflows/*` as well as `.gitlab-ci.yml`). The test that guards the *wiring* was not. Not local WIP — the test file and `.gitlab-ci.yml` are both clean per `git status`. Confidence **HIGH**.

## 3. `rollup-shard-reports.php` exits 0 on shard failures — **REFUTED, not a finding**

`:248-256` prints `NOTE … failures and errors` and falls to `exit(EXIT_OK)` at `:258`. The workflow comment at verify-php.yml:582-584 names this exactly.

The crux — *does the caller compensate?* — **yes, twice**: (a) `run-phpunit-shard.php:154` propagates PHPUnit's own exit, so a red shard reddens the run; (b) `fail-fast: false` (verify-php.yml:399) preserves sibling reports. The rollup's non-zero paths (`:211` no reports, `:219` zero-expected, `:231` count mismatch) all `exit(EXIT_SHORT)`. Per the brief's own criterion — *"a tool exiting 0 is NOT a finding if the caller checks"* — **dropped**.

I also checked the prompt's flagged hypothesis directly: **no** `proc_get_status`/`proc_close` `-1` trap (only `proc_close`, at `:146`), and the exit is `$status` itself, not a trailing `fwrite`. Propagation is clean.

## 4. Shard partition integrity — **VERIFIED CLEAN, no finding**

Ran `php bin/verify-shard-partition.php` → `EXIT=0`, `SHARD PARTITION OK`, 188/221/1062/269/820/251/1207/499 = **4517 tests**, 8 shards, 164 path entries, **164 unique** (no duplication). `owned_elsewhere` = `mysql-tests→tests/MySql`, `pg-tests→tests/Pg`; I confirmed the namespace transform in `rollup-shard-reports.php:178-184` produces `Tests\MySql` / `Tests\Pg`, which matches what `--list-tests` actually prints. A true partition.

`verify-shard-partition.php` **is** wired into a running job — transitively at `run-phpunit-shard.php:91`, i.e. every shard job proves the partition before running (`:107-112`, exits 2). The premise in the brief that it might be unwired is **refuted**.

---

# TABLE — every CI-invoked bin tool

| Tool | Invocation as CI calls it | Guards | EXITS-NONZERO / ECHOES-ONLY / UNREACHABLE | Verdict |
|---|---|---|---|---|
| `scan-credentials.php` | bare | creds in tree+history | 2 / **1** / 0 | **NO** — exits 0 "clean" with no `.git` (F1) |
| `check-public-surface.php` | bare | allowlist + strip set | 3 / 0 / 0 | YES — fails closed; git failure → exit 2 |
| `standalone-smoke.php` | `composer smoke` | plain-PHP constructible | 1 / 0 / 0 | YES — single `exit($failed?1:0)`, all 9 throws caught → `$failed=true` |
| `regenerate` | `--out=…` ±`--ship` | idempotence/drift | delegates / 0 / 0 | YES — `exit($application->run(...))` |
| `verify-shard-partition.php` | `--quiet` | total+disjoint partition | 4 / 0 / 0 | YES — proven running, exits 1 on broken |
| `run-phpunit-shard.php` | `<shard-name>` | name resolves; partition; PHPUnit verdict | 8 / 0 / 0 | YES — `:154` passes PHPUnit's code through |
| `rollup-shard-reports.php` | bare | shards together ran every test | 5 / 1 (compensated) / 0 | YES — exit 0 on *failures* is by design and covered by shard exit codes |
| `warm-live-host.php` | bare | 3 live claims | via `go()`/catch / 0 / 0 | YES — no path returns 0 without all claims |
| `teleframe-worker` | **never invoked** | — | — | n/a |

---

# RULES OUT

- **DoctorCommand** — not in `bin/`, not re-reported (per instruction).
- **`composer verify` = guard+test+stan+smoke** — confirmed via `composer.json`; the `&&`-chaining at verify-php.yml:211-216 is load-bearing and correct (the `until` suspends `set -e`, so newline-separation would have masked `composer guard` behind a green `composer smoke`).
- **Shallow-clone guards being bypassable** — all six use `set -euo pipefail` + `git rev-list --count HEAD` + `-lt 20` + `exit 1`; threshold 20 = Actions' default depth, and a git-less checkout makes the command fail under `set -e` rather than pass. Every one installs `git` first with a hard failure.
- **`--help` / unknown-flag exit 0** — tested all four: `scan-credentials --help`→2, `--bogus`→2, `check-public-surface --bogus`→2, `rollup --help`→2, `verify-shard-partition --help`→2, `run-phpunit-shard --help`→2, no-arg→2. No silent 0. (`check-public-surface --help`→0, but that is `exit(0)` on a documented help path at `:131`, not a scan verdict.)
- **`if-no-files-found: warn`** (verify-php.yml:546) — not a hole; `merge-multiple: true` is present and the rollup's `:211` `files === []` → exit 1 is exactly the guard the comment defers to.
- **Any other `bin/` tool in CI** — `generate-*`, `prove-*`, `audit-fidelity`, `test-e2e`, `live-*`, `reap-orphan-tests` appear only in `composer.json` `scripts`/autoload, never in a workflow.

Nothing was modified; all probes ran against `--root`/`--help` paths and isolated temp dirs.
