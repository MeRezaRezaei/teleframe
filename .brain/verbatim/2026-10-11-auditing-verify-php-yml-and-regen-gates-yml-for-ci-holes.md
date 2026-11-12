You are an L3 read-only audit lane. Repo: /home/me/Documents/projects/teleframe (PHP, composer, GitHub Actions).

YOUR SCOPE (only these two files): .github/workflows/verify-php.yml (717 lines) and .github/workflows/regen-gates.yml (727 lines).

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER write to disk. Read-only.
- NEVER run migrations, never `php artisan teleframe:*`, never touch a DB, never trigger a pipeline, never push.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, never silently retried.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): repo requires laravel/framework ^13.0 (resolved 13.31.0); composer.lock is gitignored; zero-regex enforced via phpstan.neon.dist allowIn src/Laravel/*, src/Schema/*, src/Bot/*; AGENTS.md:81-82 claims the regeneration gate is not invoked by any workflow while regen-gates.yml DOES invoke it; CI installs no amqp/redis/pdo_mysql outside the db-tracks job. Do NOT re-derive these.

HUNT, in priority order:
1. A WORKFLOW THAT CANNOT FAIL. For EVERY step in both files: can it pass while the thing it guards is broken? Hunt: `continue-on-error: true`, `if: always()` on a step that consumes a failed job's artifacts, `|| true`, a `| tee` masking an exit code (note: `cmd | tee f` returns tee's status, NOT cmd's — verify every pipeline with this), a step whose failure is not propagated, a matrix leg that silently doesn't run (fail-fast, `if:` on a leg, an empty matrix that produces no jobs and passes), a job with no `needs:` that should have one. Known `if: always()` at verify-php.yml:540 and :584 — determine whether each is a correctness escape or a hole.
2. TEST LANE GREEN BY NEVER RUNNING. For each job, count how many tests actually execute vs how many are gated behind an env flag CI does not set. Known: Redis streams, Redis TTL, S3/MinIO, AMQP, Centrifugo HTTP, Bot API outbound and Passport nonce atomicity have ZERO real-engine coverage. Determine whether these workflows COULD EVER provide it (are the service containers absent?) and whether any env flag the test suite reads is set anywhere in these files.
3. ACTION PINNING. Every third-party `uses:` — pinned to a full 40-hex commit SHA, or a mutable tag/branch (@v4, @main)? List every one with its pinning state. `actions/*` first-party is a different risk class from third-party — say which is which.
4. SECRET HANDLING. Every `secrets.` reference. Is any secret in a WORKFLOW-level `env:` (visible to every step) rather than job/step scope? Are secrets exposed to a `pull_request` trigger (fork PRs get a read-only token and NO secrets by default — so confirm whether ANY secret actually reaches a fork run)? Is there a `pull_request_target` combined with checkout of PR code? Quote lines.

METHOD — CRITICAL:
- These files are DENSELY commented with prose that argues the workflow is safe ("`if: always()` is the Actions spelling of that", "no `continue-on-error` on any shard leg", etc.). Those comments are CLAIMS BY THE AUTHOR, not evidence. Your job is to REFUTE each one by reading the actual shell/if/step semantics. A comment saying a gate is sound proves nothing; the exit-code propagation does.
- Quote the exact line with file:line for every finding.
- For each finding give: severity, file:line, the defect, the CONCRETE failure it permits (a specific, plausible scenario — not "could hide bugs"), and your confidence PLUS your best attempt at refuting it. If you cannot construct a concrete failing scenario, the finding is probably not real — drop it or mark it low.
- REFUTE YOURSELF: after listing a finding, argue against it. Findings that survive self-refutation are the deliverable.

ALSO ANSWER: does verify-php.yml:694 `php bin/rollup-shard-reports.php` actually propagate a shard failure, and does verify-php.yml:515 `php bin/run-phpunit-shard.php "${{ matrix.shard }}"` cover every test exactly once?

RETURN: numbered findings (severity, file:line, defect, concrete failure, confidence + refutation), then a table of every job in these two files: name, what it runs, what can fail it, how many tests it actually executes. Then "RULES OUT" — the suspicions you tested and refuted, with why.

I'll start by reading both workflow files completely.

Now let me read the scripts the workflows depend on.

Both files read. Now the substantiation greps.

Both files read. Now substantiating the load-bearing claims against the scripts they invoke.

Now the decisive checks: skips, PHPUnit multi-path, and CI env.

Now the decisive checks on the load-bearing claims.

Now the two decisive semantic questions. Checking PHPUnit 12's positional-argument handling and the JUnit logger's treatment of skipped tests.

Now the decisive checks on test lanes and services.

Now the empirical checks that decide the biggest questions.

Two decisive checks remain.

Two final decisive checks.

Now quantifying the skip surface — this decides F2's severity.

Now the final quantifications.

Two final checks to be fair to the workflows and firm up the center finding.

Both files read in full, plus the three scripts they depend on. All findings below survived a self-refutation attempt.

---

# FINDINGS

## F1 — HIGH — the whole PHPUnit suite runs on PHP 8.4 only; the 8.3 leg executes zero tests

**`.github/workflows/verify-php.yml:109`** (`php: ['8.3', '8.4']`) with **`:306-323`** (`composer validate && composer install && composer guard && composer stan && composer smoke` — no `@test`), and **`:424`** (`container: image: php:8.4-cli` for `verify-shards`).

The 8.3 matrix leg is a real, green, passing job that runs the credential guard, phpstan and the standalone smoke — and **no test at all**. The file says so itself at `:91-95` ("The phpunit half … lives in `verify-shards`"), but `verify-shards` is hard-pinned to `php:8.4-cli` (`:424`) with no PHP matrix of its own. I grepped all four workflows: the only `image: php:` lines are `8.4-cli` ×4 plus the verify matrix, and no workflow runs phpunit under 8.3. `composer.json` declares `"php": "^8.3"`.

**Concrete failure:** `AGENTS.md:77` states "the sharded PHPUnit suite on PHP 8.3 and 8.4". A contributor writes a test that passes on 8.4 and fails on 8.3 — e.g. one relying on a behaviour that differs across the supported range, or a fixture whose set-up depends on a php.ini setting the two stock images disagree about. CI is green on both legs; the declared minimum supported version has never executed the suite.

**Confidence: high** (verified by reading both files and grepping all workflows).

**Self-refutation attempt:** *maybe phpstan or the smoke covers 8.3 adequately, or `composer verify` is invoked somewhere.* No — the `verify` job calls the four scripts individually and omits `@test` deliberately; `composer verify` is nowhere invoked in either file; `standalone-smoke` constructs objects and asserts nothing about behaviour. The hole survives.

---

## F2 — HIGH — the rollup counts SKIPPED tests as "ran"; its headline claim is false

**`bin/rollup-shard-reports.php:68-70`** (driven by `verify-php.yml:694`) and **`.github/workflows/verify-php.yml:534-538`**, whose comment claims *"The check that turns 'no reports' into a FAILURE is not here — it is the rollup job."*

The counter is `foreach ($document->getElementsByTagName('testcase') as $case) { $totals['tests']++; … }` — **every** `<testcase>` element, with no examination of whether it carries a `<skipped/>` child. I read PHPUnit12.5.35's own logger (`vendor/phpunit/phpunit/src/Logging/JUnit/JunitXmlLogger.php:380-395`): `handleIncompleteOrSkipped()` calls `createTestCase()` and then *appends* a `<skipped>` element. So a test that skips produces a full `<testcase>` element and is counted as a test that ran. `--list-tests` lists it too, so both sides of the `!==` comparison include it and the numbers agree.

The workflow's claim at `:683-686` — *"Counts the tests the shards ACTUALLY ran"* — is therefore untrue for every skipped test. And nothing else catches it: `ShellExitCodeCalculator` defaults `failOnSkipped` to `false`, `phpunit.xml.dist` sets no `failOn*` flags at all (grepped: `failOn` returns nothing in `phpunit.xml.dist` or `tests/bootstrap.php`), and `run-phpunit-shard.php:154` passes the status through untouched. A skipped test is indistinguishable from a passing one at every layer.

**Concrete failure:** `tests/Store/Queue/AmqpUploadQueueTest.php:38-41` skips in `setUp()` when `!extension_loaded('amqp')`. `verify-php.yml:202` installs `bcmath gmp zip pdo_pgsql sockets intl` — **no amqp** — and no workflow sets `TELEFRAME_LIVE_AMQP` (grepped: unset everywhere). So 8 tests in that file plus 4 in `AmqpUploadQueueDurabilityTest.php` skip in **every** CI run, forever. Rewrite `AmqpUploadQueue`'s payload framing so it corrupts every message: CI stays green, the rollup prints `OK the shards together ran every test the suite collects`, and the AMQP upload path ships broken. The gate that exists specifically to prove "green means something ran" certifies a body that never executed.

I counted **223 collectable test methods** living in files containing a skip gate.

**Confidence: high** (read the counter, the PHPUnit logger, and the exit-code calculator).

**Self-refutation attempt:** *maybe a shard exits non-zero on skips, or the partition proof rejects them.* No — `failOnSkipped` is false by default and unset everywhere; `bin/verify-shard-partition.php --quiet` exits 0 (I ran it, bounded) because collection is identical for skipped and run tests; and `run-phpunit-shard.php` only branches on `proc_close() !== 0`. Survives. This is the single most consequential finding: it converts the repository's flagship anti-green-teaser gate into a count that cannot distinguish running from not running.

---

## F3 — MEDIUM — these two workflows contain no `services:` block at all, so no real-engine lane can ever execute here

**Every job in both files** (no `services:` key in either; verified). `.github/workflows/verify-php.yml:158-159`, `:423-424`, `:594-595`; `regen-gates.yml:151`, `:560`. The only `services:` blocks in the repository are `db-tracks.yml:165` and `:504` (postgres:17, mysql:8.4).

Grep for `TELEFRAME_` across both files: **no result**. No env flag the suite reads is set here. Combined with F2, the Redis-streams, Redis-TTL, S3/MinIO, AMQP, Centrifugo-HTTP, Bot-API-outbound and Passport-nonce-atomicity paths have zero real-engine coverage **and** their skip is invisible to the rollup. So these files could never provide that coverage — not by configuration choice, but because the service containers do not exist in them.

**Concrete failure:** a change to `UpdateRouter`'s Redis `eval` script that breaks under Redis 7 (not ArrayRedis) passes every gate in both files, and the rollup reports the corresponding tests as having run.

**Confidence: high.**

**Self-refutation attempt:** *maybe `tests/Support/ArrayRedis.php` makes the fakes faithful enough that it does not matter.* That's a design-quality claim, not a gate property — and it's exactly the claim F2 makes unauditable. Survives as a coverage finding, distinct from F2's integrity finding.

---

## F4 — MEDIUM — every `uses:` is a mutable major-version tag; no 40-hex SHA pinning anywhere

Answering the pinning question in full. **All 12 `uses:` in these two files are first-party `actions/*`** — there is no third-party action in either file, which is a materially lower risk class than a `@vN` on an outside author's repo.

| File:line | Pinning |
|---|---|
| `verify-php.yml:230`, `:457`, `:627` | `actions/checkout@v4` — tag |
| `verify-php.yml:285`, `:489`, `:659` | `actions/cache@v4` — tag |
| `verify-php.yml:541` | `actions/upload-artifact@v4` — tag |
| `verify-php.yml:678` | `actions/download-artifact@v4` — tag |
| `regen-gates.yml:258`, `:610` | `actions/checkout@v4` — tag |
| `regen-gates.yml:310`, `:635` | `actions/cache@v4` — tag |

**Concrete failure:** `@v4` is a git tag, mutable by the publisher. A moved or hijacked `actions/checkout@v4` tag executes attacker code in every job in both files, on `pull_request` from forks, holding a `contents: read` token and, via `actions/cache`, write access to a cache key that is **constant across all branches** (`:288` — `hashFiles('composer.lock')` is always empty because composer.lock is gitignored, so the key is literally `teleframe-composer-Linux-`).

**Confidence: high on the fact, medium on exploitability** given first-party ownership. **Self-refutation:** first-party tags under GitHub's control are a genuinely different risk class, and pinning costs nothing here. Recorded as medium, not high.

---

## F5 — LOW — secret handling is clean; there is nothing to leak

Answering Q4 directly. **Zero `secrets.` references** in either file (grepped both). No workflow-level or job-level `env:` carries anything sensitive — all five `env:` blocks (verify `:144`, `:414`, `:587`; regen `:152`, `:561`) contain only `COMPOSER_PROCESS_TIMEOUT`, `COMPOSER_ALLOW_SUPERUSER`, `COMPOSER_CACHE_DIR`. **No `pull_request_target`** in either file; both trigger on `push` / `pull_request` / `workflow_dispatch` (`:62-65`, `:107-110`) and both pin `permissions: contents: read` (`:69-70`, `:114-115`).

So no secret reaches any run, fork or otherwise — the fork-PR question is moot because no secret exists. `pull_request` (not `_target`) also means fork PR code is checked out and executed without elevated token scope. This is a clean result; I'm recording it as a negative finding rather than omitting it.

---

## F6 — LOW — the two files contradict each other on `--no-scripts`, and the comment is wrong about which job

`regen-gates.yml:317-323` asserts: *"verify-shards at .gitlab-ci.yml:397 does pass `--no-scripts`"*. `verify-php.yml:514` — the actual `verify-shards` install — is `composer install --no-interaction --prefer-dist`, **no `--no-scripts`**. Meanwhile `regen-gates.yml:648-649` (`standalone-smoke`) likewise omits it, while `verify-php.yml:693` (rollup) includes it and its comment at `:688-690` says the flag is *"carried from the source."*

**Concrete failure:** benign in direction — the rollup, with `--no-scripts`, collects no *more* tests than the shards ran, so a mismatch would fail **red**, not green. Real cost is a reader auditing `--no-scripts` propagation being misled about which job carries it. **Confidence: high on the contradiction, low on impact.** Not a green-washing hole.

---

## F7 — LOW — `AGENTS.md:81-82` is stale, as already established, and now doubly so

Extending the established finding rather than re-deriving it: the doc says *"The regeneration idempotence gate below is not currently invoked by any workflow."* `regen-gates.yml:140-510` invokes it on every push and every PR. So the doc's only warning to a reader who wants to rely on the gate is wrong in the strongest possible direction — it tells them the gate is manual while it is in fact mandatory.

---

# DIRECT ANSWERS TO THE TWO QUESTIONS

**Does `verify-php.yml:694` propagate a shard failure?** **No — and that is correct, not a hole.** `bin/rollup-shard-reports.php:248-256` prints a `NOTE` for failures/errors and falls through to `exit(EXIT_OK)` at `:258`; it exits non-zero only on a *count* shortfall (`:231`) or no reports (`:211`). This is sound: `verify-shards` is a separate job whose own exit status is the run's verdict, so a red shard is already red at `:515`'s exit code. The rollup adds an independent fact rather than re-deciding. **The `if: always()` at `:584` is a correctness escape, not a hole** — the same run is red either way, and without it the job would be skipped exactly when coverage matters. The claim at `:579-583` survives scrutiny. *However*, the exit-0-on-failure design compounds F2: the rollup's one non-zero exit condition is a count that skips inflate.

**Does `verify-php.yml:515` cover every test exactly once?** **Yes — the partition mechanism is sound.** Three independent confirmations: (a) PHPUnit 12's usage string is `phpunit [options] <directory|file> ...`, so `run-phpunit-shard.php:117-120` passing N paths positionally is legitimate, not a silently-ignored-args bug; (b) `bin/verify-shard-partition.php --quiet` exits **0** on the current tree (I ran it bounded — collection only, no writes, and I confirmed the file contains no write calls); (c) 4608 tests collect, 91 are `owned_elsewhere` (`tests/MySql` + `tests/Pg`, namespaces confirmed as `Tests\MySql` / `Tests\Pg`, matching `rollup-shard-reports.php:179-183`'s conversion), leaving 4517 — the number the rollup expects. `tests/Support` registers a testsuite but collects **0** tests, so its absence from every shard is harmless.

The coverage answer is therefore "yes, exactly once, at the level of collection" — and the defect is entirely on the other side of the ledger: **collection ≠ execution**, which is F2.

---

# JOB TABLE

| Job (file) | Runs | What can fail it | Tests actually executed |
|---|---|---|---|
| `verify` php 8.3 (`verify-php.yml:97`) | apt+ext+composer, shallow assert, cache, validate/install/guard/stan/smoke, one retry | apt, `docker-php-ext-install`, `git rev-list` count < 20, composer validate/install, phpstan, smoke — on either of 2 attempts | **0** |
| `verify` php 8.4 (`verify-php.yml:97`) | identical | identical | **0** |
| `verify-shards` shard-1..8 ×8 (`verify-php.yml:360`) | same setup, then `composer install` + `bin/run-phpunit-shard.php <name>`; uploads JUnit under `if: always()` | apt, shallow assert, composer install, unknown shard name (exit 2), broken partition (exit 2), PHPUnit non-zero (exit 1) | **4517 nominal**; **≥13 deterministically skipped every run** (amqp 8+4, `TELEFRAME_VALIDATE_VAULT_TERMINAL` 1) plus env-gated live tests — all counted as run by the rollup |
| `verify-shard-rollup` (`verify-php.yml:562`) | setup, `download-artifact` merged, `composer install --no-scripts`, `rollup-shard-reports.php` | download failure, count mismatch, zero reports, `--list-tests` failure. **Not** shard failures — by design | **0** (collection only) |
| `regen-idempotence` (`regen-gates.yml:140`) | setup, composer install, 2× regenerate, `diff -r` a/b, drift diff, `--ship` per-file loop, stale-banner loop, `git status` on inputs, phpunit | regen non-zero, either `diff`, any DRIFT, stale migration, phpunit | **561** (`tests/Schema` + `tests/DataCore`), nominal |
| `standalone-smoke` (`regen-gates.yml:539`) | setup, composer install, `composer smoke` | apt, shallow assert, install, `bin/standalone-smoke.php` non-zero | **0** |

---

# RULES OUT — suspicions tested and refuted

1. **`| tee` masking an exit code.** No `tee` anywhere in either file (grepped). **Ruled out.**
2. **`|| true` / swallowed failure.** Zero `|| true`. The `|| echo "apt-get update FAILED…"` at `verify-php.yml:191` and `regen-gates.yml:207` is followed by `apt-get install … || { … exit 1; }` with an explicit `exit 1`, so a stale apt index still fails the job at the next line. **Ruled out.**
3. **Missing `set -euo pipefail` in `verify-shards:512-515`.** `defaults.run.shell: bash` (`:77`) makes GitHub invoke `bash --noprofile --norc -eo pipefail`, so `-e` is already on; a `composer install` failure aborts the step. **Ruled out.**
4. **The `until run_verify` retry loop masking a real failure.** `verify-php.yml:315-323`: first failure → `attempt` becomes 2 → second failure → `attempt >= 2` → `exit 1`. Exactly two attempts, and the `&&`-chain (not newlines) is what the `:301-305` comment claims — verified correct against real bash semantics. **Ruled out.**
5. **The `if: always()` on the artifact upload (`:540`) being a hole.** It is the *opposite*: it is what makes a red shard's report reach the rollup. With `if-no-files-found: warn`, a shard that dies before PHPUnit yields no XML, the rollup sees 7 reports, the count is short, and it fails red. **Ruled out.**
6. **`fail-fast` cancelling sibling shards.** `verify-php.yml:106` and `:399` both set `fail-fast: false`. **Ruled out.**
7. **An empty/silently-skipped matrix leg.** All 8 shard names are literal and all resolve (`verify-shard-partition.php` exits 0; `run-phpunit-shard.php:66-79` hard-fails on an unknown name). **Ruled out.**
8. **`pull_request_target` + checkout of PR code.** Absent from both files; triggers are `push`/`pull_request`/`workflow_dispatch` with `contents: read`. **Ruled out.**
9. **Composer cache key collision across projects.** The file's argument at `:279-283` holds: a GitHub-hosted runner's cache is already repository-scoped, and the explicit `teleframe` segment keeps the key unique if a shared-cache self-hosted runner returns. (The key being *branch*-constant is noted in F4, but is not a collision.) **Ruled out.**
10. **`run-phpunit-shard.php` ignoring extra positional paths** (which would make each shard run only its first path). PHPUnit 12's usage is `<directory|file> ...`; verified against the installed binary. **Ruled out.**
11. **`owned_elsewhere` namespace conversion in the rollup.** `rollup-shard-reports.php:179-183` turns `tests/MySql` into `Tests\MySql`; the actual namespaces are `MeRezaRezaei\Teleframe\Tests\MySql` and `…\Tests\Pg`. Matches; 91 tests correctly excluded. **Ruled out.**
12. **`regen-gates.yml:454-470` iterating a literal unmatched glob.** `shopt -s nullglob` at `:458` (and `:425` for the other loop) prevents the `for c in src/Laravel/Migrations/*.php` literal-glob failure mode. **Ruled out.**
13. **The `--ship` gate's two-step dependency on `/tmp/regen-ship`.** If `:412-444` fails the job is already red; the stale-banner loop cannot run against a missing directory and pass. **Ruled out.**
14. **A workflow-level `env:` leaking a secret to every step.** No `secrets.` in either file at all. **Ruled out** (see F5).
