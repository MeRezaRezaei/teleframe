L2 read-only lane in /home/me/Documents/projects/teleframe. CI/INFRASTRUCTURE AND DEPENDENCIES — a subsystem no prior lane covered.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, never trigger a pipeline, never push. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: `.github/workflows/*.yml`, `.gitlab-ci.yml`, `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `rector.php` if present, `Dockerfile`/`docker-compose*` if present, `.gitignore`, `.gitattributes`, and the `bin/*` tools that CI invokes.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): the repo requires `laravel/framework ^13.0` (resolved 13.31.0); `composer.lock` is gitignored; zero-regex is enforced by `phpstan.neon.dist` with `allowIn: src/Laravel/*, src/Schema/*, src/Bot/*`; a docs lane found `.github/SUPPORT.md` and the PR template reference a non-existent `composer analyse` and a wrong repo/binary/PHP floor; `AGENTS.md:81-82` claims the regeneration gate is not invoked by any workflow while `regen-gates.yml` does invoke it; CI installs no `amqp`, no `redis`, no `pdo_mysql` outside the db-tracks job.

HUNT:
1. **A WORKFLOW THAT CANNOT FAIL.** For every step in every workflow: can it pass while the thing it guards is broken? Look for `continue-on-error: true`, `if: always()`, `|| true`, a `| tee` masking an exit code, a step whose failure is not propagated, a matrix leg that silently doesn't run, and a job with no `needs:` that should have one. Quote each.
2. **A TEST LANE THAT IS GREEN BY NEVER RUNNING.** Count, per job, how many tests actually execute versus how many are gated behind an env flag that CI does not set. The test-fidelity lane established that Redis streams, Redis TTL, S3/MinIO, AMQP, Centrifugo HTTP, Bot API outbound and Passport nonce atomicity have ZERO real-engine coverage — check whether the workflows could ever provide it, or whether the service containers are missing.
3. **SECRET HANDLING IN CI.** Every `secrets.` reference: is it passed to a step that could echo it? Is any secret in an `env:` block at the WORKFLOW level (visible to every step) rather than job/step scope? Are secrets exposed to a `pull_request` (fork) trigger — which is an exfiltration path? Is there a `pull_request_target` combined with a checkout of PR code? These are real, and a fork-PR secret leak is the classic GitHub Actions vulnerability.
4. **ACTION PINNING.** Are third-party actions pinned to a full commit SHA, or to a mutable tag/branch? A mutable tag on a workflow that holds secrets is a supply-chain exposure.
5. **COMPOSER DEPENDENCY HYGIENE.** For each `require`/`require-dev` entry: is it actually used in `src/`? Is any dependency providing functionality the code hand-rolls? Are the `suggest` entries (e.g. `ext-amqp`) consistent with what the code actually requires — a `suggest` where the code hard-requires is a packaging bug. Check `vendor/composer/installed.json` against `composer.json` for a version-range mismatch that could break CI.
6. **PHPSTAN CONFIG.** Does `phpstan.neon.dist` actually cover the paths the docs claim? A prior lane found migrations are EXCLUDED from its paths ("No files found" when pointed at a migration) — confirm and state what is therefore never analysed. Is `level: 5` in the config or only in the composer script (a mismatch means a developer running phpstan directly gets a different result than CI)?
7. **PHPUNIT CONFIG.** Shards: are they a true partition (every test in exactly one shard) or do they overlap/omit? `bin/verify-shard-partition.php` and `bin/run-phpunit-shard.php` exist — read them. Is there a test that would CATCH a partition break, and is it run?
8. **`bin/*` TOOLS INVOKED BY CI.** For each `bin/*.php` CI calls: does it exit non-zero on the failure it is meant to catch? A prior lane found `DoctorCommand` returns 0 on a hung bus probe — look for the same shape in the `bin/` tools.

METHOD: quote the workflow/config line and explain the concrete failure it permits. REFUTE each suspicion.

You MAY nest children (L3, depth cap 5) — split workflows vs composer/deps vs bin-tools+config. Explicitly encouraged.

RETURN: numbered findings (severity, file:line, defect, the concrete failure it permits, confidence+refutation) PLUS a table of every CI job with: what it runs, what can fail it, and how many tests it actually executes. Then "RULES OUT".

I'll start by mapping the CI/dep surface before fanning out.

Files are large (2,772 lines of workflows + 45KB GitLab CI). Fanning out to L3 children. First a quick shape read so I can write self-contained prompts.

Shape is clear — and the workflows are densely commented with self-justification, which is itself a signal. Dispatching 5 parallel L3 lanes.

Four dispatched. Adding the fifth (bin/* tools — exit-code discipline), then collecting.

5 lanes in flight. Collecting (1–2 ids per call per the MCP batch limit).

GitLab lane in (and it refuted the `| tee` hypothesis from the runner's own script prologue). Collecting the rest.

Composer/config lane in with a strong F1 (gitignored lock + constant cache key) and a refuted phpstan-level suspicion. Three lanes still running.

db-tracks/security lane in — strong finding on the baseline `git diff` self-check. Three lanes outstanding.

Four down. Waiting on the last (verify-php + regen-gates).

All 5 lanes collected. Verifying the two headline claims myself before reporting them as HIGH.

All three headline claims verified directly. Here is the consolidated report.

---

# CI / INFRASTRUCTURE & DEPENDENCIES AUDIT

Read-only. Nothing edited, staged, committed, or pushed; no migrations, no `php artisan`, no DB writes, no pipeline triggered. All commands bounded with `timeout -k 5`; zero exit-124 events across the whole audit.

## TOP FINDINGS

**1. HIGH — the shard rollup counts SKIPPED tests as "ran"; its headline claim is false.**
`bin/rollup-shard-reports.php:68-70` — `$totals['tests']++` fires on every `<testcase>` element unconditionally. I read it directly: the loop counts `tests`, `failures`, `errors`, `skipped` separately, but only the first three change any verdict. PHPUnit's JUnit logger (`JunitXmlLogger::handleIncompleteOrSkipped`) emits a full `<testcase>` *plus* a `<skipped>` child, so a skipped test is byte-identical to a passing one at every layer. `verify-php.yml:683-686` claims the rollup "counts the tests the shards ACTUALLY ran". No `failOnSkipped` anywhere (`phpunit.xml.dist` sets no `failOn*`; `run-phpunit-shard.php:154` passes PHPUnit's exit through untouched). `AmqpUploadQueueTest.php:38-41` skips when `!extension_loaded('amqp')`; CI installs no amqp and never sets `TELEFRAME_LIVE_AMQP` — so ~12 tests skip in **every** run, forever, and the anti-green-teaser gate certifies them as run. *Refutation attempted:* a shard might exit non-zero on skips — no, `failOnSkipped` defaults false and is unset everywhere; `verify-shard-partition.php` exits 0 because collection is identical for skipped and run tests. Survives.

**2. HIGH — `composer.lock` is gitignored, so CI resolves a floating tree every run, and the cache key is a constant.**
`.gitignore:5`. Verified: `git ls-files composer.lock` → 0 files tracked; a 462KB lock sits in the working tree, untracked. Every install is `composer install` (verify-php.yml:310/514/693, regen-gates.yml:323/649, db-tracks.yml:355/649, .gitlab-ci.yml:440) — with no lock, Composer2 treats that as an implicit update. So the cache key `teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}` (verify-php.yml:288) resolves to the literal `teleframe-composer-Linux-`, never invalidating. Floats include `phpstan/phpstan: ^1.10 || ^2.0` (spans a major), `temporal/sdk: ^2.19`, `laravel/framework: ^13.0`. Compounding: `composer.json:170-173` sets `policy.advisories.block: false`, confirmed live via `composer config --list` on Composer 2.10.1. *Refutation attempted:* libraries conventionally don't commit a lock — true for the *consumer's* resolution, irrelevant to CI running the package's own suite; the conventional remedy is to commit the lock and let the `require` ranges do the consumer's job. Also verified the local lock is already **stale** against the modified `composer.json` (`temporal/sdk` sits in `require` but in the lock's `packages-dev`). `.gitattributes` has zero `export-ignore` directives, so that is not the mechanism here.

**3. HIGH — the credential-guard baseline self-check cannot detect the edit it exists to prevent.**
`security.yml:378` — `git diff --quiet -- .credential-guard-baseline`. Bare `git diff` compares **worktree vs index**; after checkout those are identical by construction. Verified the step's own text. A PR that appends one blob SHA to `.credential-guard-baseline` lands in both worktree and index → diff clean → step prints "the receipt is intact" and exits 0. `scan-credentials.php:1160` treats ACCEPT'd findings as non-failing. Net: **green over a live, un-reported session exposure**, with a log line asserting the opposite. The file header at `:46` claims this workflow is "the last place that could enforce that" — the enforcement does not reach it. Needs `git diff origin/${{ github.base_ref }}...HEAD`. *Refutation attempted:* the step name says "not modified **by this workflow**" — the step is honestly scoped, but the file's broader claim at `:46` is false, and no other gate can see a hash line.

**4. HIGH — PHP 8.3 matrix leg runs zero tests.** `verify-php.yml:109` (`php: ['8.3','8.4']`) with the phpunit half living in `verify-shards`, which is hard-pinned to `php:8.4-cli` (`:424`) with no matrix of its own. The 8.3 leg runs guard/phpstan/smoke and no test, yet is green. `AGENTS.md:77` claims the suite runs "on PHP 8.3 and 8.4"; `composer.json` requires `^8.3`. The declared minimum supported version has never executed the suite.

**5. MEDIUM-HIGH — 81% of `src/` is outside phpstan, on a justification that is factually false.** `phpstan.neon.dist:6-13` excludes `src/Schema/Generated/**` and `src/Laravel/Migrations/**`. Measured: 3,449 of 4,260 files = **81%**. Prior lane's claim confirmed by command, not taken on faith — and note the **exit code is 0** on an excluded tree, so "not analysed" is indistinguishable from "passed". The stated reason is that both carry "schema-DSL `schema()` builder calls"; `grep -rlIE 'schema\(|Schema::' src/Schema/Generated | wc -l` → **0**. Excluding generated code is legitimate practice, but this is an unconditional tree glob (not a generator-driven file list), and 60 hand-curated migrations that CI executes against real Postgres and MySQL are excluded on a rationale that demonstrably does not apply to them. `level: 5` *is* in the config file (`:5`) — the config/composer-script mismatch suspicion is **refuted**.

**6. MEDIUM — a claimed-closed MySQL convergence gate is still open.** `db-tracks.yml:429-435` asserts the live-MySQL convergence test now executes. It does not. `RepeatedEntityConvergesTest.php:474` still calls `markTestSkipped` unless `mysqlTrackEnabled()`; the file lives in `shard-2`, run by `verify-shards`, which sets no `TELEFRAME_MYSQL` and declares no `services:`. The test's own docblock (`:108-110`) still says the opposite of the workflow comment. The 2026-10-04 duplicate-key regression it was opened to catch has no executing assertion anywhere.

**7. MEDIUM — db-tracks' credential-history apparatus protects a gate that never runs there.** All four `scan-credentials` hits in `db-tracks.yml` (272, 309, 600, 618) are comments or `echo` bodies; the script is never executed. ~60 lines of "NON-NEGOTIABLE" prose around `fetch-depth: 0` guard nothing credential-related.

**8. MEDIUM — `needs: []` does the opposite of what the comment claims.** `.gitlab-ci.yml:520, 656`. `needs: []` is the explicit *opt-out* from stage ordering — it starts a job immediately, not after prior stages. `opencode-verify`, whose whole purpose is an accurate red-pipeline diagnosis, reads `/tmp/jobs.json` mid-flight and produces an **incomplete** failure list presented as authoritative.

**9. MEDIUM — no `--fail-on-empty-test-suite` on lanes built to skip.** `db-tracks.yml:416`/`729` run bare `vendor/bin/phpunit`; PHPUnit 12.5.35 supports the flag. `mysqlTrackEnabled()` short-circuits on `TELEFRAME_MYSQL_SKIP` (`RunsMysqlMigrations.php:149-151`) *before* the `TELEFRAME_MYSQL` check — one env line empties the MySQL truth track, every test skips, PHPUnit prints `OK, but incomplete, skipped…`, exit 0, job green.

**10. LOW-MEDIUM — `bin/scan-credentials.php` exits 0 "clean" with no `.git`.** `:376` uses `is_dir` for `.git` (false for worktrees, which produce a *file*); the `!$isCheckout` branch never calls `markIncomplete`, so it falls to `exit(0)` at `:1200`. Verified empirically with an isolated `--root`. Latent, not reachable from the four Actions invocations (which all `apt-get install git || exit 1` and assert `git rev-list --count HEAD` ≥ 20) — but the GitLab warm job has no such guard, and the tool's own contract promises exit 3 for unmeasurable coverage.

**11. MEDIUM-LOW — all18 `uses:` across the four workflows are mutable `@v4` tags**, no40-hex SHA. All are first-party `actions/*`, which materially lowers the risk class. Lowest value fix here.

**12. LOW — `ShardPartitionTest.php` is dead weight against the wrong CI file.** `private const PIPELINE = '.gitlab-ci.yml'` (`:62`), but commit `ddbdef18` moved shards to GitHub Actions; `grep -c 'verify-shards' .gitlab-ci.yml` → 0. Executed read-only: **4 of 5 assertions fail**. The partition *mechanism* is fine (`verify-shard-partition.php` → exit 0, 164 unique entries, no duplication), but the test guarding the *wiring* points at a file with no shard jobs. Noting the contrast: `verify-shard-partition.php:398-411` **was** fixed for exactly this migration.

## JOB TABLE

| Job | Runs | What can fail it | Tests actually executed |
|---|---|---|---|
| `verify` php **8.3** | composer validate/install/guard/stan/smoke | any of those, ×2 attempts | **0** |
| `verify` php **8.4** | same | same | **0** |
| `verify-shards` shard-1..8 ×8 | `run-phpunit-shard.php <name>` + JUnit upload | unknown shard (exit 2), broken partition (exit 2), PHPUnit non-zero | 4517 nominal; **≥12 deterministically skipped every run, counted as run** |
| `verify-shard-rollup` | `rollup-shard-reports.php` | download failure, count mismatch, zero reports | 0 (collection only) |
| `regen-idempotence` | 2× `regenerate`, `diff -r`, `--ship` drift loop | regen non-zero, either `diff`, any DRIFT, stale banner | 561 |
| `standalone-smoke` | `composer smoke` | smoke non-zero | 0 |
| `credential-guard` | `scan-credentials.php` + baseline `git diff` | scanner exit 1/2/3, shallow clone, **not** a committed baseline edit | 0 |
| `public-surface` | `check-public-surface.php` | checker exit 1/2, missing manifest | 0 |
| `pg-tests` | PDO fence → `phpunit tests/Pg` | apt, ext-install, shallow, fence timeout, test failure | **16** on `postgres:17` |
| `mysql-tests` | +`pdo_mysql` → `phpunit tests/MySql` | as above + `pdo_mysql` build | **65** on `mysql:8.4` |
| `warm-live-host` (GitLab) | `warm-live-host.php` | session presence, composer platform reqs | 0 — **`when: never`** |
| `opencode-write` (GitLab) | commit ledger → `push origin HEAD:main` | isolation proof | **structurally cannot fail**: producer is `when: never`, so the `else` branch always runs |

**81 real-engine test methods in the entire repository.** Redis streams, Redis TTL, S3/MinIO, AMQP, Centrifugo HTTP, Bot API outbound and Passport nonce atomicity have **zero** real-engine coverage — and the workflows **could never** provide it: `services:` appears exactly twice repo-wide (both postgres/mysql), and neither `verify-php.yml` nor `regen-gates.yml` contains one at all.

## RULES OUT

- **`| tee` masking exit codes** (the three GitLab sites) — **refuted by the runner's own prologue**: `gitlab-runner` 19.3.1 prepends `set -eo pipefail` to every generated script. Not a hole.
- **`apt-get clean || true`** — benign cleanup; the guarded tool (`git`) is checked with an explicit `exit 1`. The only genuinely harmless `|| true` in the file.
- **Secret exposure / fork-PR exfiltration** — **zero `secrets.` references across all four workflows and `.gitlab-ci.yml`**. No `pull_request_target` anywhere. Both `permissions:` blocks are workflow-level `contents: read` with no job-level override. Every `env:` block holds only non-secrets (composer timeout, cache dir, throwaway container creds). The fork question is moot — there is nothing to leak. This is the strongest part of the surface.
- **The `|| true` on `docker-php-ext-install` being a green-washer** — refuted: `bcmath`/`gmp`/`intl` are hard platform requirements in `composer.json`, so `composer install` fails loudly. The `|| true` **relabels** the failure as a dependency error rather than hiding it. Fail-closed but misdiagnosing — and the lane is `when: never`.
- **`rollup-shard-reports.php` exiting 0 on shard failures** — refuted as a finding: `run-phpunit-shard.php:154` propagates PHPUnit's exit, so a red shard reddens the run. Per the caller-checks criterion, a tool exiting 0 is not a hole when the caller compensates. (It does *compound* finding 1.)
- **Shard partition integrity** — verified clean: 8 shards, 164 entries, 164 unique, zero duplication; all 37 `tests/` dirs registered; `owned_elsewhere` namespace conversion correct (91 tests).
- **`phpstan level:` missing from config** — refuted; `phpstan.neon.dist:5` has it, and the composer script passes the same file.
- **`preg_*` ban being comment-only** — refuted; it is a real `disallowedFunctionCalls` directive, and `fnmatch` without `FNM_PATHNAME` makes `src/Laravel/*` cover arbitrary nesting. Zero-regex is genuinely enforced.
- **`ext-amqp` suggest-without-guard (packaging bug)** — refuted; `AmqpExtension.php:87` does `class_exists` detection and the `suggest` text is accurate.
- **`reportUnmatchedIgnoredErrors: false` globally** — refuted; only the scoped per-entry form at `:28`, three named paths.
- **`chillerlan/php-qrcode`** require-dev but used from shipped `src/` — real but LOW, and correctly guarded at `TerminalQr.php:28`; consumers get graceful degradation, not a fatal.

**Highest-value fixes, in order:** (1) the rollup skipped-count, (2) the baseline `git diff` vs base-ref, (3) commit `composer.lock` + re-enable advisory blocking, (4) put the shards on a PHP matrix. Findings 1–4 each produce a **green** result over something genuinely unproven.
