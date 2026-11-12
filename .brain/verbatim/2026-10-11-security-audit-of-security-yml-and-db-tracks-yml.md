You are an L3 read-only audit lane. Repo: /home/me/Documents/projects/teleframe (PHP, composer, GitHub Actions).

YOUR SCOPE (only these two files): .github/workflows/security.yml (599 lines) and .github/workflows/db-tracks.yml (729 lines).

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER write to disk. Read-only.
- NEVER run migrations, never `php artisan teleframe:*`, never touch a DB (not even sqlite), never trigger a pipeline, never push.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, never silently retried.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): repo requires laravel/framework ^13.0 (resolved 13.31.0); composer.lock is gitignored; zero-regex enforced via phpstan.neon.dist; CI installs no amqp, no redis, no pdo_mysql outside the db-tracks job. Do NOT re-derive these.

HUNT, in priority order:
1. A WORKFLOW THAT CANNOT FAIL. For EVERY step in both files: can it pass while the thing it guards is broken? Hunt: `continue-on-error: true`, `if: always()`, `|| true`, a `| tee` masking an exit code (NOTE: `cmd | tee f` returns tee's status, NOT cmd's — verify EVERY pipeline), a step whose failure is not propagated, a matrix leg that silently doesn't run, a job with no `needs:` that should have one. In db-tracks.yml read line 600 — "DISABLED GATE" — and establish exactly what is disabled, whether it is disabled by a real condition or unconditionally, and what an attacker or a careless commit would get past.
2. TEST LANE GREEN BY NEVER RUNNING. db-tracks.yml is the ONLY job with postgres/mysql service containers. Count per job how many tests actually execute vs how many are gated behind an env flag CI does not set. Known: Redis streams, Redis TTL, S3/MinIO, AMQP, Centrifugo HTTP, Bot API outbound, Passport nonce atomicity have ZERO real-engine coverage. Are the service containers for THOSE present anywhere in this file? Note: db-tracks installs pdo_mysql — check WHICH php extensions are installed vs which the test suite's skip-guards actually require, and name extensions the suite skips on that this job DOES have (so coverage may be silently skipped even where the driver exists).
3. SECRET HANDLING. Every `secrets.` reference. Any secret in a WORKFLOW-level `env:` (visible to every step) vs job/step scope? Secrets exposed to a `pull_request` (fork) trigger — for a fork PR GitHub supplies NO secrets and a read-only token, so confirm whether ANY secret can reach a fork run. Is there `pull_request_target` combined with a checkout of PR code (the classic GitHub Actions RCE/exfil path)? Quote lines with file:line. Also check `permissions:` blocks on each job — is any broader than `contents: read`?
4. ACTION PINNING. Every third-party `uses:` — full 40-hex commit SHA, or a mutable tag/branch? Distinguish first-party `actions/*` from genuinely third-party. A mutable tag on a job holding secrets or checking out untrusted code is a supply-chain exposure.

METHOD — CRITICAL:
- These files are DENSELY commented with prose arguing the workflow is safe. Those comments are CLAIMS BY THE AUTHOR, not evidence. REFUTE each by reading the actual step/if/shell semantics. A comment saying a gate is sound proves nothing.
- Quote the exact line with file:line for every finding.
- Per finding: severity, file:line, defect, the CONCRETE failure it permits (specific scenario, not "could hide bugs"), and confidence PLUS your best attempt at refuting it. If you cannot construct a concrete failing scenario, drop it or mark low.
- REFUTE YOURSELF: after each finding, argue against it. Only survivors are the deliverable.

RETURN: numbered findings (severity, file:line, defect, concrete failure, confidence + refutation), then a table of every job in these two files: name, what it runs, what can fail it, how many tests it actually executes, which service containers it has. Then "RULES OUT" — suspicions tested and refuted, with why.

I'll start by reading both files completely.

Now let me investigate the repo facts the findings depend on.

Let me verify the strongest finding (F1) airtight — whether the MySQL-gated test outside `tests/MySql` ever executes.

All investigation complete. Here is the audit.

---

# FINDINGS

## F1 — HIGH — `db-tracks.yml:429-435`: the comment claims a gap is closed; the code says it is open. The live-MySQL convergence test never executes in any CI job.

**The claim** (`db-tracks.yml:429-435`):
```
429:  # AND THE ONE PLACE THE GAP WAS ADMITTED, IN CODE, IS NOW CLOSED.
430:  # tests/Schema/Mirror/RepeatedEntityConvergesTest.php skips its only live-engine
431:  # case with the stated excuse "the CI matrix provides postgres:17 and no MySQL".
432:  # That excuse was true and is true no longer: the matrix now carries mysql:8.4,
433:  # so the skip can go and the convergence claim can be proved where it is
434:  # actually load-bearing. This job is what makes that claim true rather than
435:  # aspirational.
```

**Refutation by semantics, not prose.** Four independent facts, all verified:

1. **The job does not run that test.** `db-tracks.yml:729` runs `vendor/bin/phpunit tests/MySql`. `RepeatedEntityConvergesTest` lives at `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` — outside `tests/MySql`.
2. **The skip was never removed.** `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:474-486` still gates the case: `if (! static::mysqlTrackEnabled()) { self::markTestSkipped(...) }`. Only the *excuse prose* was edited (the old string is gone from the whole repo), not the guard.
3. **The test's own docblock still contradicts the workflow comment**, at lines 108-110: *"It is NOT part of the default CI gate, and this file does not pretend otherwise: the CI matrix runs postgres:17 and no MySQL service … so on CI the full-convergence assertion is the one that does not execute."*
4. **The job that does run it has no MySQL.** The file is assigned to `shard-2` in `ci/phpunit-shards.json`, executed by `verify-shards` (`verify-php.yml:399-515`). That job's entire env block is `COMPOSER_PROCESS_TIMEOUT`, `COMPOSER_ALLOW_SUPERUSER`, `COMPOSER_CACHE_DIR` (lines 414-417) — **no `TELEFRAME_MYSQL`** — and its container is bare `php:8.4-cli` with **no `services:` block at all**. So `mysqlTrackEnabled()` (`tests/Concerns/RunsMysqlMigrations.php:147-164`) falls through `TELEFRAME_MYSQL` unset → `mysqlLifecyclePdo()->query('SELECT 1')` throws → returns `false` → **`markTestSkipped`**.

**Concrete failure:** the 2026-10-04 duplicate-key defect — writer A pins a REPEATABLE READ snapshot, writer B commits, writer A writes the same row — is the exact regression this assertion was opened to catch, and it is documented at `RepeatedEntityConvergesTest.php:462-471` as *"the 2026-10-04 failure opened deliberately."* If `MirrorFactWriter::write()` ever regresses to the check-then-write shape, the sqlite fence (`test_a_repeated_row_costs_one_statement…`, structural only) may still pass, and this job is green. **No job in the repository executes that assertion.** A reader trusting `db-tracks.yml:433` ("This job is what makes that claim true") will not go looking.

**Confidence: HIGH.** Four independent verifications; the contradiction is present in the source text itself.

**Refutation attempted:** "Maybe `verify-shards` sets `TELEFRAME_MYSQL` elsewhere (a `.env`, or `bin/run-phpunit-shard.php`)." — Checked: `grep -n "TELEFRAME_" .github/workflows/verify-php.yml` returns only `TELEFRAME_` inside prose comments about shard paths; no `env:` entry sets it, and the job declares no `services:`. The comment at `db-tracks.yml:441-444` cites the source's `.gitlab-ci.yml:591-612` `needs: []`, and the same `.gitlab-ci.yml` is the one the test docblock cites as having no MySQL service. **Survives.**

---

## F2 — HIGH — `security.yml:378`: the baseline self-check uses `git diff` (working tree vs **index**), so it can never detect the one edit it exists to prevent. A committed suppression turns the credential guard green.

**The step** (`security.yml:375-389`):
```
375:      - name: Assert the baseline was not modified by this workflow (read-only to CI)
378:          if ! git diff --quiet -- .credential-guard-baseline; then
```
and the header at `security.yml:43-46`:
> *"A line added there to silence a new finding is the exact failure mode this whole file exists to make impossible, and **this workflow is the last place that could enforce that**."*

**Semantics.** Bare `git diff` compares the **working tree against the index**. After `actions/checkout` (line 227-231), working tree == index == `HEAD`. So this comparison is clean by construction and can only fire if some *step* writes to the file — and no step does. The file is tracked (`git ls-files --error-unmatch .credential-guard-baseline` → confirmed), so it is present in the index for any `pull_request` too.

**Concrete failure:** a contributor opens a PR that appends one blob SHA to `.credential-guard-baseline`.
- The checkout puts the PR's version in **both** worktree and index.
- `git diff --quiet` at line 378 compares them → identical → **clean** → the step prints `"credential-guard: .credential-guard-baseline unmodified — the receipt is intact."` and exits 0 (`security.yml:389`).
- `bin/scan-credentials.php` reads the baseline from disk (`bin/scan-credentials.php:603-615`) and partitions any finding whose key is listed as `ACCEPTED`, which **does not fail the gate** (`bin/scan-credentials.php:1155-1173`).
- Result: the whole `credential-guard` job is **GREEN with a real, un-reported Telegram session exposure**, and the log line actively asserts the opposite.

This is exactly the attack the file's own prose names at lines 358-363 (*"the one edit in this repository that a reviewer cannot detect by reading the diff — the file is a list of hashes and paths, so 'we receipted it' and 'we hid it' look identical"*) — and the enforcement the header promises at line 46 does not detect it. To detect a committed edit you would need to diff against the **base branch**, e.g. `git diff "origin/${{ github.base_ref }}"...HEAD -- .credential-guard-baseline` under a `pull_request` trigger.

**Confidence: HIGH.** Git semantics are unambiguous; the baseline's ACCEPT-does-not-fail behaviour is the repo's own documented contract (`security.yml:349-351`) and is implemented at `bin/scan-credentials.php:1160`.

**Refutation attempted:** "The step is scoped to 'not modified **by this workflow**' — its name says so, so it is not overclaiming." — Partly fair: the step's *name* is honest about its narrow scope. But the **file header at line 46 asserts this workflow is the last line of defence for the broader property**, and no other gate in this repository can detect it either (a blob-SHA line is invisible in a diff review by the repo's own admission). So the claim at46 is false while the step at 375 is merely narrow. **Survives as a claim/enforcement gap with a concrete green-with-suppressed-secret outcome.**

---

## F3 — MEDIUM — `db-tracks.yml:597-603` / `600`: the "DISABLED GATE" is the credential history scan — and this file never invokes it. The entire full-history apparatus defends a gate that does not run here.

Line 600, read literally:
```
600:  # DISABLED GATE, because bin/scan-credentials.php scans git HISTORY and a
601:  # truncated object set cannot see an exposure 84 commits back (pipeline
602:  # #206 was GREEN on that guard with a live Telegram session outside the
603:  # window).
```

**What is disabled, and by what condition:** the disabled gate is `bin/scan-credentials.php`'s history axis. Its stated disable condition is a shallow clone. **That condition is irrelevant in this file**, because:

`grep -n "scan-credentials" .github/workflows/db-tracks.yml` returns **four hits — lines 272, 309, 600, 618 — and every one is either a `#` comment or the body of an `echo` inside a failure message.** The script is **never executed** in `db-tracks.yml`. The only executables in either job are: `apt-get`, `docker-php-ext-install`, `curl|php`, `composer validate`, `composer install`, `git rev-list`, the two `php -r` fences, and `vendor/bin/phpunit`.

**So the gate is disabled here unconditionally, not by a condition.** The `fetch-depth: 0` (line 293, 607) and the two "Assert the clone is NOT shallow" steps (lines 303-314, 612-623) —60 lines of the most emphatic prose in the file, including *"NON-NEGOTIABLE"*, *"A DISABLED GATE, not a speed optimisation"*, and *"a gate that cannot see is not a gate"* — protect nothing credential-related. The only consumer of git history in this file is `RepositoryGuardTest.php`, which lives in `tests/Credentials` (shard-3), not `tests/Pg` or `tests/MySql`.

**Concrete failure / what a careless commit gets past:** if `bin/scan-credentials.php` or `.credential-guard-baseline` were deleted, **both db-tracks jobs stay green** — neither ever ran it. Security.yml's credential-guard is what actually catches that, and security.yml's own `git diff`-based step (F2) would *not* catch the baseline half. A maintainer reading `db-tracks.yml:597-623` reasonably concludes the full-history guarantee is enforced across the port; it is enforced in exactly one job.

**Confidence: MEDIUM-HIGH.** The factual claim (script never invoked) is verified and certain. The severity is MEDIUM rather than HIGH because `fetch-depth: 0` is strictly *more* conservative than needed and costs only clone time — nothing here produces a false green **for a test**. It is a false-green for the *reader's belief* about the gate.

**Refutation attempted:** "The comment block cites `tests/Credentials/RepositoryGuardTest.php` — maybe the shallow clone matters for a test in tests/Pg." — Checked: `grep` for `scan-credentials` in `tests/Pg/` and `tests/MySql/` returns nothing; `RepositoryGuardTest.php` is under `tests/Credentials/`, which `ci/phpunit-shards.json` assigns to `shard-3`. **Survives.**

---

## F4 — MEDIUM — `db-tracks.yml:416` and `:729`: neither lane passes `--fail-on-empty-test-suite` or `--fail-on-skipped`, and both tracks are *designed* to `markTestSkipped`. One env-line edit empties a lane and it goes green.

```
416:      - name: PHPUnit — the PostgreSQL track
416:        run: vendor/bin/phpunit tests/Pg
...
728:      - name: PHPUnit — the MySQL track
729:        run: vendor/bin/phpunit tests/MySql
```

PHPUnit here is **12.5.35**, which supports `--fail-on-empty-test-suite` and `--fail-on-skipped` (verified via `vendor/bin/phpunit --help`). `grep -rn "fail-on" .github/workflows/ bin/ composer.json` returns **nothing in either file**.

**Concrete failure:** add one line to `mysql-tests`' env block at `db-tracks.yml:550-562`:
```yaml
TELEFRAME_MYSQL_SKIP: "1"
```
`mysqlTrackEnabled()` short-circuits on that variable **before** the `TELEFRAME_MYSQL` check (`tests/Concerns/RunsMysqlMigrations.php:149-151`). Every one of the ~65 tests in `tests/MySql` calls `self::markTestSkipped(...)` in `MySqlTestCase::setUp()` (line 92-98). PHPUnit prints `OK, but incomplete, skipped, or risky tests!`, exits **0**. The job is green, `mysql:8.4` is still running, the fence still succeeds — and the MySQL truth track, which `db-tracks.yml:456-457` says is *"the one the operator cares about most"*, executed **zero assertions**. No step counts tests; there is no rollup, no artifact, no minimum-count assertion.

The Postgres lane has the mirror-image vector: drop `TELEFRAME_PG: "1"` (`db-tracks.yml:194`) and make `pgReachable()` return false → all 16 tests skip → green.

`--fail-on-skipped` may be too blunt (one legitimately-skipped test would redden the lane), but `--fail-on-empty-test-suite` costs nothing and closes the whole class.

**Confidence: MEDIUM-HIGH.** The env-flag path is verified in the concern trait; the absence of the flags is verified by grep and by `--help`. I did not execute the suite to observe the exit code (read-only constraint), so I mark the *exit-0-on-all-skipped* behaviour as PHPUnit-documented rather than personally measured.

**Refutation attempted:** "The fences make this unreachable — if the service or driver breaks, the fence exits 1." — True for *infrastructure* failure, which is why this is MEDIUM not HIGH. It does **not** cover `TELEFRAME_MYSQL_SKIP`, which is orthogonal to service health, nor a mid-lane change that makes `mysqlTrackEnabled()` false. **Survives.**

---

## F5 — MEDIUM-LOW — All six `uses:` are mutable major tags, not 40-hex commit SHAs.

```
security.yml:228:        uses: actions/checkout@v4
security.yml:470:        uses: actions/checkout@v4
db-tracks.yml:291:        uses: actions/checkout@v4
db-tracks.yml:343:        uses: actions/cache@v4
db-tracks.yml:605:        uses: actions/checkout@v4
db-tracks.yml:630:        uses: actions/cache@v4
```

All six are **first-party** `actions/*` (GitHub-maintained), which materially lowers the risk versus a genuinely third-party action — this is not the `tj-actions`/`palantir` class. But `v4` is a **mutable tag**: the maintainer (or anyone who compromises that repo/the tag) can repoint it, and every one of these jobs executes on both `push:` and `pull_request:` (`security.yml:95-98`, `db-tracks.yml:114-117`), i.e. on **fork PRs**. In `db-tracks`, the compromised action runs in the same job that then executes `composer install` (line 355/649) against a **PR-controlled `composer.json`**, i.e. attacker-influenced package resolution.

**Concrete failure:** a repointed `actions/checkout@v4` executes attacker code in all four jobs, in a context holding a `contents: read` `GITHUB_TOKEN` and, for `db-tracks`, an ephemeral `postgres:17` / `mysql:8.4` service. Blast radius is bounded by `permissions: contents: read` (see RULES OUT), but the pinning discipline that would make the supply chain auditable is absent.

**Confidence: HIGH** on the fact; **LOW-MEDIUM** on exploitability, since it requires compromising a first-party Actions repo.

**Refutation attempted:** "`actions/*` are trusted first-party; SHA pinning is often considered noise for them." — Legitimate practice, but it is precisely the reason `security.yml` exists, and the file is otherwise scrupulous about least privilege. Report as MEDIUM-LOW. **Survives.**

---

## F6 — LOW — `db-tracks.yml:346` / `:633`: the composer cache key degenerates to a constant, and `actions/cache` entries are immutable, so the cache is written once and never refreshed — shared across every branch and both jobs.

```
346:          key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}
633:          key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}
```
`composer.lock` is gitignored, so `hashFiles()` yields the empty string and the key is always `teleframe-composer-Linux-`. The comment at `db-tracks.yml:329-335` documents the empty-hash fact and calls the shared directory *"the intended outcome."* The part it does not document: an Actions cache entry with an existing exact key is **restored but never re-saved**, so the cache is frozen at whatever the first run produced and shared by `pg-tests`, `mysql-tests`, and every branch, with `restore-keys` matching that same prefix.

**Concrete failure:** low. Composer's dist verification checks package checksums on install, so a stale/poisoned zip is not a code-exec vector on its own. The residual exposure is a *cache-poisoning* surface (same-repo branch writes a cache that other branches restore) and unbounded staleness if a download is corrupted.

**Confidence: LOW.** No concrete red-build scenario constructed.

**Refutation attempted:** "Composer re-verifies dist checksums, so this is inert." — Largely correct, which is why this is LOW and not higher. It is reported because it is a *decision recorded as an accident* rather than a decision, and the prose at 329-335 reads as if the key were meaningful.

---

## F7 — LOW — `db-tracks.yml:290-293` / `:604-607`: `persist-credentials: false` is **not** carried over from `security.yml`, in the two jobs that run `composer install`.

`security.yml:231` and `security.yml:480` both set it, with a stated reason (`security.yml:220-226`: the job "never talks to a remote"). The `db-tracks.yml` checkouts (`with: fetch-depth: 0` only) omit it, and the comment at `db-tracks.yml:564-567` cross-references the pg setup step for "the full reason" — but that reason was about git-less checkout, not credential persistence.

**Concrete failure:** `actions/checkout` writes the job's `GITHUB_TOKEN` into `.git/config` as an `http.https://github.com/.extraheader` credential for the remaining ~28 minutes of the job, during which `composer install --prefer-dist` (line 355, 649) executes install scripts from a **PR-controlled `composer.json`**. On a fork PR the token is read-only, so the realistic loss is a `contents: read` token — modest, but it is a strict regression against the sibling file's stated standard.

**Confidence: LOW-MEDIUM.** Concrete but low impact given `permissions: contents: read`.

**Refutation attempted:** "On `pull_request` from a fork the token is already read-only, so persisting it changes nothing." — Correct, and that is why this is LOW. It remains an unexplained divergence from the sibling job that this file's own comments instruct the reader to treat as authoritative.

---

## JOB TABLE

| Job | File / lines | What it runs | What can fail it | Tests actually executed | Service containers |
|---|---|---|---|---|---|
| `credential-guard` | `security.yml:129-389` | apt(git) → `actions/checkout@v4` `fetch-depth:0` → shallow-assert → `bin/scan-credentials.php` → baseline `git diff` assert | apt failure, shallow clone (`<20` commits), scanner exit 1/2/3/other, working-tree edit to the baseline | **0 PHPUnit tests.** Runs `tests/Credentials/RepositoryGuardTest.php`'s sibling script, not phpunit | **none** |
| `public-surface` | `security.yml:408-599` | apt(git) → checkout `fetch-depth:1` → `bin/check-public-surface.php` → manifest-present assert | apt failure, checker exit 1/2/other, missing `bin/public-manifest.txt` | **0** | **none** |
| `pg-tests` | `db-tracks.yml:153-416` | apt + `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl` + composer install → shallow-assert → PDO fence (60s) → `phpunit tests/Pg` | apt, ext-install, composer, shallow clone, fence timeout, any test failure/exception | **16 test methods**, 5 files (grep-counted; 0 trait-supplied — confirmed). Run against real `postgres:17`, FK enforcement on | `postgres:17` (+`pg_isready` health probe, authenticated PDO fence). **No redis / minio / rabbitmq / centrifugo** |
| `mysql-tests` | `db-tracks.yml:487-729` | apt + `docker-php-ext-install … pdo_pgsql …` → shallow-assert → **+`pdo_mysql`** → composer install → PDO fence (300s) → `phpunit tests/MySql` | as above, plus `pdo_mysql` build | **65 test methods**, 17 files (60 grep-counted **+ 5** from trait `CrawlToMessageIdOneCases`). Run against real `mysql:8.4`, `@@SESSION.foreign_key_checks` read back and asserted | `mysql:8.4` (`MYSQL_DATABASE` set on the service, root reachable from outside). **No redis / minio / rabbitmq / centrifugo** |

**Totals: 81 real-engine test methods across the entire repository.** The `pdo_mysql` extension is installed **only** in `mysql-tests` (line 646) and is genuinely exercised; `pdo_pgsql` is installed in **both** jobs (lines 256, 588) though `mysql-tests` has no Postgres service.

**Cross-check on the "extension present but silently skipped" hypothesis:** `grep -rho "extension_loaded('[a-z0-9_]*')" tests/` yields exactly `amqp` (×4), `redis` (×1 — and that one is a *branch*, `tests/Bus/LaravelRedisAdapterTest.php:28`, not a skip), `grpc` (×1). **Neither job installs any of the three.** There is **no** extension that these jobs have and the suite skips on — that suspicion is refuted, see RULES OUT. The real gap is service reachability, which is captured by the two skip families below.

**MySQL/PG-gated tests that exist but never run** (this is the sharp edge of F1/F3):
- `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:474` — assigned to `shard-2`, `verify-shards` has no MySQL → **always skips**.
- No other caller of `mysqlTrackEnabled()` exists outside `tests/MySql/*` (verified by grep). `postgresTrackEnabled()` has no callers outside `tests/Pg/*`.
- Service-gated families with **zero** coverage in any job in these two files: AMQP live round-trip (`tests/Store/Queue/AmqpUploadQueueTest.php:90-91`, gated on `TELEFRAME_LIVE_AMQP`), vault terminal live (`tests/Laravel/Console/VaultTerminalLiveTest.php:65-66`), S3/MinIO, Redis streams/TTL, Centrifugo HTTP, Bot API outbound, Passport nonce atomicity. **No service container for any of them exists in `db-tracks.yml`** — `services:` appears exactly twice (lines 165-188, 504-549), both `postgres`/`mysql`.

---

## RULES OUT — suspicions tested and refuted

**1. `| tee` masking an exit code.** The only pipeline in either file is `curl -sS https://getcomposer.org/installer | php -- …` (`security.yml` has none; `db-tracks.yml:263` and `:594`). Both sit under `set -euo pipefail` (lines 235, 570), which sets `-o pipefail` explicitly, so a `curl` failure propagates. GitHub's own default (`bash --noprofile --norc -eo pipefail`) also sets it. **Not a hole.** No `tee` anywhere in either file.

**2. `continue-on-error`, `if: always()`, `|| true`, matrix legs that silently don't run.** `grep -n "continue-on-error\||| true\|if:"` across both files returns **zero functional hits** — the single `if:` match is the word appearing inside a comment (`security.yml:292`). Neither file declares a `matrix:`. Neither job has a `needs:` gap: `credential-guard`/`public-surface` are independent gates, and `pg-tests`/`mysql-tests` running in parallel is the explicitly-carried intent (`db-tracks.yml:446-485`). **No hole.**

**3. A step whose failure is not propagated.** I enumerated all 14 `run:` blocks. Every one either uses `set -euo pipefail` with a fatal command, or (the two gate steps) deliberately defers errexit with `set -uo pipefail`, captures `$?`, and dispatches through a `case` whose `*)` arm exits 1:
- `security.yml:294-335` — `set -uo pipefail` (line 295) *deliberately omits* `-e` so `$?` is captured; `case` at 301 covers 0/1/2/3/\* with explicit `exit 1` on every non-zero and on unknown codes (line 333). **Correct.**
- `security.yml:514-566` — same shape, 0/1/2/\*. **Correct.**
- `security.yml:378-388`, `:588-599`, `:242-252`, `:375` — all `set -euo pipefail` + explicit `exit 1`. **Correct.**
- `db-tracks.yml:234-264`, `:387-412`, `:568-595`, `:684-723` — `set -euo pipefail`; `docker-php-ext-install … >/dev/null` is **not** masked and fails the step; both fences `exit(1)` on timeout.
- `db-tracks.yml:416`, `:729` — bare `vendor/bin/phpunit`. These rely on the runner default `-e` rather than an explicit `set`, which **is** supplied by `defaults.run.shell: bash`. Non-zero propagates. **Correct** (but see F4 for the skip-exit-0 case).
**No step swallows its own failure.**

**4. Secrets exposure / `pull_request_target` / over-broad `permissions`.** `grep -n "secrets\.\|pull_request_target\|permissions:"` across both files: **zero `secrets.` references**, **zero `pull_request_target`**, and exactly two `permissions:` blocks — `security.yml:108-109` and `db-tracks.yml:122-123` — both at **workflow** level, both `contents: read`, with **no job-level overrides** that could widen them. **No secret can reach a fork run, because there are no secrets.** The header's claim at `security.yml:100-107` is verified, not merely asserted. **Clean — this is the strongest part of both files.**

**5. A workflow-level `env:` leaking a credential.** `security.yml:141-160` and `db-tracks.yml:189-219` / `:550-562` are workflow/job-level `env:` blocks, but every value is a **non-secret**: `COMPOSER_PROCESS_TIMEOUT`, `COMPOSER_ALLOW_SUPERUSER`, `COMPOSER_CACHE_DIR`, and the throwaway service credentials (`telegram`/`me`/`root` with an **empty** password, `db-tracks.yml:557`). These are ephemeral per-run containers, not repository secrets. **No leak.**

**6. The "extension installed but suite skips on it" hypothesis.** Refuted above: the suite's only extension-keyed skips are `amqp`, `redis`, `grpc`, and neither job installs any of them. The tracks' *only* gates are `TELEFRAME_PG` / `TELEFRAME_MYSQL`, both of which the jobs **do** set (`db-tracks.yml:194`, `:552`) — and both gates force-**on**, not merely probe, so they cannot silently fall through to a skip while the service is up. **The 81 tests listed above really do execute.** (This makes F1/F4 sharper, not weaker: the lanes that *are* wired are genuinely live; the lanes that are *not* wired are the problem.)

**7. `driver proof` overclaim (`db-tracks.yml:643`, `:647`).** `php -r 'print_r(PDO::getAvailableDrivers());'` only **prints**; it never asserts that `pdo_mysql` is in the list. Refuted as a gate hole: if `pdo_mysql` built but did not load, the fence at `db-tracks.yml:687-723` would fail to construct a `PDO`, loop for the full 300s, and `exit(1)` — a loud red, not a green. Worth renaming for honesty; **not a finding**.

**8. `composer validate` / `composer install` exit masking.** Both run under `set -euo pipefail` (lines 353, 645) with no `||` and no pipeline. **Correct.**

**9. The composer cache key colliding *across projects*.** `db-tracks.yml:337-341` claims this cannot recur on GitHub-hosted runners because the cache is repository-scoped. Correct — a repository's Actions cache cannot be read by another repository. **Only the intra-repository immutability concern (F6) survives.**

**10. `concurrency: cancel-in-progress: true` (`security.yml:82-84`, `db-tracks.yml:103-105`) letting a red run be hidden.** On `pull_request` the group key is `refs/pull/N/merge`, stable per-PR, so a cancel only ever supersedes an *older commit on the same PR* — and the newer run performs the identical check. A cancelled run is not a passing run for required-status-check purposes. **Not a hole**, though for a *security* workflow it is worth noting that `credential-guard`'s stated value ("it runs on every push rather than only on a lucky one", line 80-81) is slightly at odds with cancelling in-flight runs.

---

### One-line summary

Three gates here are genuinely sound and I could not break them: the credential-history gate, the public-surface gate, and both authenticated-connection fences. The defects are all in the **space between what the comments claim and what the code does**: F1 and F3 are prose asserting coverage that the job graph does not deliver, F2 is an enforcement step whose `git diff` cannot reach the edit it names, F4 is a missing `--fail-on-empty-test-suite` on lanes built to skip, and F5/F6/F7 are hardening gaps. F1 and F2 are the ones I would fix first — each produces a **green** result over something that is genuinely unproven or genuinely exposed.
