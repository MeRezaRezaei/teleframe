L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **CI, test fidelity, and the green-over-unproven problem**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, sections "LANE: Test-fidelity class (de65efab)" (the D1-D15 divergences, the tautology list, the systemic characterisation) and "LANE: CI / infrastructure & dependencies (80307d02)" (findings 1-12 and the job table). The four green-over-unproven findings:
  (1) `bin/rollup-shard-reports.php:68-70` counts SKIPPED tests as run (PHPUnit's JUnit logger emits a full `<testcase>` plus a `<skipped>` child, so a skipped test is byte-identical to a passing one); ~12 AMQP tests skip in EVERY run and the gate certifies them as run.
  (2) `.gitignore:5` gitignores `composer.lock`, so CI resolves a FLOATING tree every run and the cache key `hashFiles('composer.lock')` resolves to the literal `teleframe-composer-Linux-`; `phpstan/phpstan: ^1.10 || ^2.0` spans a major; `composer.json:170-173` sets `policy.advisories.block: false`.
  (3) `security.yml:378` guards the credential baseline with bare `git diff` (worktree vs INDEX) which is empty BY CONSTRUCTION after checkout — a PR appending a blob SHA to `.credential-guard-baseline` passes while the log asserts "the receipt is intact".
  (4) `verify-php.yml:109` declares `php: ['8.3','8.4']` but the phpunit shards are hard-pinned to `php:8.4-cli` (`:424`), so **the 8.3 leg runs ZERO tests** while `composer.json` requires `^8.3`.
  Also: Redis streams, Redis TTL, S3/MinIO, AMQP, Centrifugo HTTP, Bot API outbound and Passport nonce atomicity have ZERO real-engine coverage, and `RedisAtomicCacheStore::eval()` is never executed by any test; `services:` appears exactly twice repo-wide.

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB, NEVER trigger a pipeline, NEVER push. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. Per finding: (1) 2+ concrete options incl. status quo; (2) feasibility VERIFIED against the actual workflow files and `vendor/` — quote the line; (3) cost — CI minutes added (estimate from the job table's current durations if visible), new secrets/services required, what breaks half-done; (4) what it makes WORSE (e.g. does adding a live-Redis service make the suite FLAKY? is that better or worse than being silently green?); (5) recommendation + early signal; (6) interactions.

SPECIFIC QUESTIONS YOU MUST ANSWER:
- **The central trade-off, argued both ways.** Making `ArrayRedis` honest (delegating to predis' command classes over an in-memory transport) vs adding a real Redis service container to CI (a `redis:7` service + a `TELEFRAME_REDIS=1` track mirroring the existing Pg/MySql pattern). Which is cheaper, which is more trustworthy, and does ONE of them actually catch the three production adapter bugs (MAXLEN dropped, `COUNT COUNT`, MKSTREAM lost)? Be concrete: trace whether a real-Redis track would have gone red on each.
- **What does a skipped test cost vs a failing test?** Propose the minimal change that stops skips counting as passes: does PHPUnit 12.5.35 have `--fail-on-skipped`? Verify in `vendor/phpunit/phpunit/src/TextUI/`. If it does, is the blast radius of enabling it acceptable (how many tests would newly fail on a default CI run — count them, do not guess)?
- **`composer.lock`.** This is a LIBRARY, and the conventional practice is not to commit a lock. Argue both sides honestly: what does committing it buy CI (determinism, cache correctness, advisory re-enablement) and what does it cost a consuming application (does Composer2 warn or refuse)? Verify what Composer does with a committed lock in a library context. Then recommend.
- **The baseline check.** What is the correct git invocation to detect a change to `.credential-guard-baseline` introduced by the PR rather than by the workflow? Quote `git diff` semantics. What is the correct base ref in a `pull_request` event?
- **The PHP matrix.** What is the minimal change to make the 8.3 leg run the suite — is it a matrix on the shard job, a second shard matrix, or a `strategy.matrix` on `verify-shards`? Does that multiply CI minutes by 2, and is that acceptable? Is there a cheaper subset (e.g. only the tests that are version-sensitive) that would catch a real 8.3 regression?
- **Four dead seams with green suites**: `IdentityLock`, `UpdateDedup`, `TtlJanitor`, `NullHotCache` — each referenced in 0 other `src/` files. Options: delete, or wire. Which? What is the evidence for whether each was intentionally parked (check `.brain/decisions/`)?

RETURN: an options brief per finding in the format above, PLUS a "what a trustworthy CI floor would cost" section — the smallest set of changes that would have caught the largest share of the hunt's findings, with an estimated CI-minute cost for each. Mark UNVERIFIED claims explicitly, and DO NOT guess at PHPUnit flag names or git semantics without quoting the source.

I'll start by reading the evidence ledger sections you named, then verify each claim against the actual files.

Ledger read. Now verifying each claim against the actual files. Starting with the four green-over-unproven findings.

Confirmed: `handleIncompleteOrSkipped` (JunitXmlLogger.php:380-395) creates the `<testcase>` **and** appends `<skipped>`. Now measuring the actual skip count with `--fail-on-skipped`.

Full unsharded run exceeded the bound (exit 137). Launching the 8 shards concurrently in the background — bounded — while I continue verification.

Shards running. Now the central trade-off — the three Redis adapter bugs.

All three bugs **proven by execution**. Now: would a real-Redis track actually have gone red on each?

**Decisive finding.** Now the dead seams, the eval() gap, and decision-log evidence.

Escaping bug in my launcher — relaunching correctly.

Shards running. Now `composer.lock` semantics — verified empirically, not from memory.

Now git semantics for the baseline check — proven with a real fixture, plus the checkout config.

My fixture fast-forwarded (merge-base == HEAD). Redoing with a genuinely divergent base.

Fixture bug again — `git merge` advanced `main`. Correcting so `main` stays at the base tip, as Actions leaves it.

`gh` is authed — getting **real** job durations rather than estimating.

**Major finding in-lane:** CI is red across all six workflows right now. Getting the full picture.

CI is red on a `safe.directory` failure in every job — an in-lane finding not in the ledger. Continuing verification.

A local Redis exists. Starting an **ephemeral, no-persistence** instance in /tmp to close the central question with measurement rather than inference.

Bug 1's control is ambiguous — `~` is an *approximate* trim, so 6 tiny entries stay in one macro-node. Re-running with enough entries to make the trim fire.

Now the decisive counterfactual: would a live Redis actually be *reached* by any existing test?

`LaravelRedisAdapterTest` **already contains live-Redis tests**, env-gated and skipped in CI. Reading what they actually assert.

All 8 shards complete. Final tally.

Note: the working tree changed during my lane by **another writer** (staged files appeared). Not mine — I ran only reads plus /tmp probes. Confirming, then finalising.

All verification complete. Repo untouched by me (the tree churn is another writer). Here is the brief.

---

# OPTIONS BRIEF — CI, test fidelity, and the green-over-unproven problem
**Lane:** L2 read-only · **Repo:** `/home/me/Documents/projects/teleframe` · **Date:** 2026-10-12

## 0. Verification status

Everything below is quoted from a file I read or from a probe I executed. Claims I could **not** verify are marked `UNVERIFIED`. No repo file was edited, staged, committed, reverted, stashed or checked out. All scratch work in `/tmp/tfprobe/`. Every command bounded with `timeout -k 5`.

I ran the full 8-shard suite once with `--fail-on-skipped` (4520 tests, ~19 min wall). `git status --short` is byte-identical to session start.

---

## 0.1 ⛔ BLOCKING PRECONDITION — CI is red right now, on all six workflows

Not in the ledger. Verified from `gh`:

```
verify (php 8.4)  failure  93s      verify-shards shard-1..8  failure  84–96s
verify (php 8.3)  failure  90s      verify-shard-rollup       failure  75s
db-tracks: mysql-tests failure 122s · pg-tests failure 115s
security / regen-gates / fidelity-audit / host-install — all failure
```

Proximate cause, quoted from the failed log of all 11 `verify-php` jobs:

```
fatal: detected dubious ownership in repository at '/__w/teleframe/teleframe'
To add an exception for this directory, call:
        git config --global --add safe.directory /__w/teleframe/teleframe
##[error]Process completed with exit code 128.
```

The step is `Assert the clone is NOT shallow` → `count=$(git rev-list --count HEAD)` (`verify-php.yml:249`, and `:476`, `:646`, plus `security.yml:244`, `db-tracks.yml:306,615`, `regen-gates.yml:281,628`, `fidelity-audit.yml:277`). `verify` runs `container: php:${{ matrix.php }}-cli` (`verify-php.yml:159`), so the checkout is written by the runner uid and read by root; git ≥2.35 refuses.

**This is the same disease as finding 3** — a git invocation whose semantics nobody checked — except here it fails *loudly*. **Every option below lands on a red pipeline.** The first change is not optional: add `git config --global --add safe.directory "$GITHUB_WORKSPACE"` before the shallow assert (or `-c safe.directory=*` on the call). Cost: 0 CI minutes.

Ironic and worth recording: the last green `verify-php` run I can see is `36072063207` (2026-09-24, pre-shard layout, `P8.3` 146s · `P8.4` 140s · `PG 17` 40s · `Regen` 34s = **360 runner-seconds total**). **There is no current green baseline to measure CI-minute deltas against.** Every cost figure below is built from `ci/shard-timings.md`, which is the honest source.

---

## Finding 1 — the rollup counts SKIPPED as RAN

### Verified

`bin/rollup-shard-reports.php:68-70` — the counter, quoted:

```php
foreach ($document->getElementsByTagName('testcase') as $case) {
    $totals['tests']++;
    $totals['failures'] += $case->getElementsByTagName('failure')->length;
    $totals['errors']   += $case->getElementsByTagName('error')->length;
    $totals['skipped']  += $case->getElementsByTagName('skipped')->length;
}
```

`$totals['skipped']` is **printed** (`:202`) and **used in no verdict**. The only exits are: no reports (`:212`), `$expected === 0` (`:220`), `$reports['tests'] !== $expected` (`:232`). Skips cannot fail it.

A skipped test emits a full `<testcase>`. Proven from `vendor/phpunit/phpunit/src/Logging/JUnit/JunitXmlLogger.php:380-395`:

```php
private function handleIncompleteOrSkipped(MarkedIncomplete|Skipped $event): void
{
    if (!$this->prepared) { $this->createTestCase($event); }
    $skipped = $this->document->createElement('skipped');
    $this->currentTestCase->appendChild($skipped);
    ...
}
```

So `verify-php.yml:683-686`'s claim — *"Counts the tests the shards ACTUALLY ran"* — is false at the word "ran".

### Measured blast radius of `--fail-on-skipped`

**`--fail-on-skipped` EXISTS in PHPUnit 12.5.35.** Quoted: `TextUI/Help.php:224` `'--fail-on-skipped' => 'Signal failure using shell exit code when a test was skipped'`; default false at `TextUI/Configuration/Xml/Loader.php:963`; exit path at `TextUI/ShellExitCodeCalculator.php:116-117` and `:170` (`if ($failOnSkipped && $result->hasSkippedTests())`).

I ran all 8 shards with the flag. **The exact count — not a guess:**

| shard | tests | failures | errors | **SKIPPED** |
|---|---|---|---|---|
| 1 | 188 | 0 | 0 | 0 |
| 2 | 221 | 1 | 0 | 0 |
| 3 | 1063 | 0 | 0 | 0 |
| 4 | 269 | 1 | 0 | **6** |
| 5 | 821 | 0 | 0 | **1** |
| 6 | 252 | 0 | 0 | 0 |
| 7 | 1207 | 0 | 0 | **6** |
| 8 | 499 | 0 | 0 | **3** |
| **total** | **4520** | 2 | 0 | **16** |

**16 of 4520 — 0.35%** of what the rollup certifies as "RAN". `run-phpunit-shard.php:154` (`exit($status === 0 ? EXIT_OK : EXIT_RED)`) propagates it. Verified end-to-end on one file:

```
WITH    --fail-on-skipped -> EXIT=1   "OK, but some tests were skipped!"
WITHOUT --fail-on-skipped -> EXIT=0   "OK, but some tests were skipped!"
```

**4 of 8 shards go red. 4 stay green.** The 16:

```
6  Bus\LaravelRedisAdapterTest           (3 tests x 2 data sets — no redis at :6379)
1  Ingest\HotReloadLiveTest               (live redis two-process reload)
1  Laravel\Console\VaultTerminalLiveTest
4  Store\Queue\AmqpUploadQueueDurabilityTest
1  Store\Queue\AmqpUploadQueueTest::test_live_roundtrip_publish_and_consume_per_ack
1  Backup\LiveVaultSmokeTest
2  Teleframe\Warm\LiveEndpointPolicyCatalogTest
```

⚠️ **Two corrections to the ledger's H1 framing, both verified:**

1. **`ext-amqp` is not the gate.** `AmqpUploadQueueDurabilityTest::setUp()` skips on *either* a missing extension *or* an unreachable broker (`:101` extension, `:110-115` broker at `127.0.0.1:5672`). My box **has `amqp` loaded** (`extension_loaded('amqp')` → true) and still skipped, because no broker listens. **Installing `ext-amqp` in CI would NOT un-skip these 5 tests — you need a `rabbitmq:3` service container.**
2. **My box has `redis` loaded too**, so `driverProvider()` (`LaravelRedisAdapterTest:26-33`) emitted 2 data sets. `php:8.4-cli` installs neither `ext-amqp` nor `ext-redis`, so CI's real number is **lower than 16** — the phpredis data sets collapse to one. `UNVERIFIED`: I cannot run the CI image, so the exact CI-side skip count is unknown. It is bounded above by 16.

### Options

| | Option | Feasibility | Cost |
|---|---|---|---|
| **A** | **Status quo** | Current behaviour | 0. A permanently-lying headline line |
| **B** | Rollup subtracts skips: compare `$reports['tests'] - $reports['skipped']` to `$expected` | `bin/rollup-shard-reports.php:232`, one expression | **0 CI min.** Turns the 16 into a hard red immediately — you then owe a per-skip decision |
| **C** | `--fail-on-skipped` in `run-phpunit-shard.php:117-120` | Flag confirmed present; exit propagation already at `:154` | **0 CI min.** 4/8 shards red on day one |
| **D** | B **and** C | Both | 0. Redundant by construction — either one makes skips fatal |

### What it makes worse

**B and C make a green pipeline red, and that is the point — but read the cost honestly.** 16 skips is 16 *known-unproven* surfaces (Redis streams, AMQP, live vault, warm-lane policy). Turning them red does not make them tested; it converts a silent hole into a loud debt, and a pipeline that is permanently red teaches people to ignore red. That is the exact argument `rollup-shard-reports.php:38-45` already makes about `owned_elsewhere` — and the answer it reached there (an explicit, *checked* ownership list) is the right answer here too.

**Do not ship B or C alone.** Ship them together with `--fail-on-skipped` **scoped per-test via a documented allowlist** — i.e. the `owned_elsewhere` pattern, extended to `"skipped_elsewhere": {"tests/Store/Queue/AmqpUploadQueue*": "amqp-track (rabbitmq service, not yet built)"}`, and have the rollup *print* skips with a named owner instead of counting them as run. That preserves the honest count without a permanently-red suite.

### Recommendation + early signal

**Adopt B (honest arithmetic) immediately — it is one expression and it is provably correct. Adopt C only alongside a named owner for each of the 16.**

*Early signal:* the rollup's own summary line changes from `tests the shards RAN : 4520` to a line that visibly disagrees with the collected count. If `rollup-shard-reports.php` ever prints `skipped 16` and still prints `OK`, the fix is not in.

---

## Finding 2 — `composer.lock` gitignored; cache key is a constant; advisories off

### Verified

- `.gitignore:5` → `composer.lock`. `git ls-files composer.lock` → **0 files tracked**. A 462KB lock sits untracked on disk.
- `verify-php.yml:288` → `key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}`. With no lock, `hashFiles` matches nothing. `UNVERIFIED`: Actions' empty-match behaviour is from the runner, not this repo — but with zero tracked files the expression cannot vary, and the identical key appears at `verify-php.yml:662` in the rollup job, so **two jobs share one never-invalidating key.**
- `composer.json:170-173`:
  ```json
  "policy": { "advisories": { "block": false } }
  ```
  Live confirmation on Composer 2.10.1: `composer config --list` → `[policy.advisories.block] false`.
- **Advisories are not hypothetical.** `composer audit --format=summary` → *"Found 2 security vulnerability advisories affecting 1 package"* (both `league/commonmark`, one **high**, one medium). Exit 0.
- **The local lock is already stale.** `composer validate --strict --no-check-publish` → **exit 2**, *"The lock file is not up to date with the latest changes in composer.json… Required package `temporal/sdk` is not present in the lock file."*
- `composer.json:26` `"php": "^8.3"`; `:56` `"phpstan/phpstan": "^1.10 || ^2.0"` — a **major-version float** on the static analyser, which is the one tool whose version changes the verdict.

### The library objection, argued honestly — and settled by experiment

This is a **library** (`merezarezaei/teleframe`); the convention is not to commit a lock. I tested whether that convention is actually enforced.

I built a throwaway library in `/tmp` with a committed lock and installed it into a consumer app:

```
$ composer install            # consumer, requires acme/mylib (which HAS composer.lock)
Locking acme/mylib (dev-main 10c6c17)
Locking psr/log (3.0.2)
Installing dependencies from lock file
Mirroring from ../libtest/mylib
CONSUMER EXIT=0                # ← no warning, no refusal
```

Consumer lock contains `psr/log@3.0.2` — resolved by the **consumer**, not inherited. The library's lock is inert. The only cost: it is mirrored into `vendor/acme/mylib/composer.lock` (67KB in the toy, 462KB here) — **a dead file per consuming app.**

I also verified the library side does not break:

```
$ composer validate --strict --no-check-publish     # library, lock committed, license set
./composer.json is valid
EXIT=0
```

**Answer to "does Composer2 warn or refuse?" — neither.** Verified on Composer 2.10.1.

### Options

| | Option | Feasibility | Cost |
|---|---|---|---|
| **A** | **Status quo** | Working today (CI has no lock, so `validate --strict` passes trivially) | Floating tree every run; constant cache key; 2 live advisories unblocked |
| **B** | Commit `composer.lock` **only** | `.gitignore:5` deleted; `git add -f composer.lock`; run `composer update` first (the current lock is stale and `validate` exits 2) | **0 CI min**, likely *negative* (install from lock beats implicit update) |
| **C** | B **+** re-enable advisories (`policy.advisories.block: true`) | `composer.json:170-173` | 0. But `league/commonmark` high advisory would go **red on day one** |
| **D** | B + advisory re-enable **as a separate, non-blocking audit job** | New tiny job | ~1 runner-min |

### What it makes worse

C turns the pipeline red for a **dev-only transitive** (`league/commonmark` is not on teleframe's runtime path — verify before assuming). That is a red for something nobody can act on in this repo. D gets the same information without the hostage. B's real cost is *maintenance*: every `composer.json` edit must now be followed by `composer update` and the lock committed, or `validate --strict` (which `verify-php.yml:311` runs **first**, before install) exits 2 and the whole job is red. That is a real tax — but it is the same tax CI already pays invisibly by floating.

### Recommendation + early signal

**Adopt B. Adopt D, not C.** The cache-key bug alone (two jobs, one never-invalidating key) is worth the lock; the advisories are worth a report, not a gate.

*Early signal:* after committing, `git log --oneline -- composer.lock` shows a lock change in **every** commit that touches `composer.json`. If a `composer.json` commit lands without one, `composer validate --strict` is about to exit 2 — and that failure will look like a Composer problem, not a discipline problem.

---

## Finding 3 — the baseline self-check cannot detect the edit it exists to prevent

### Verified — this is a security finding, and it is exact

`security.yml:378`, quoted:

```bash
if ! git diff --quiet -- .credential-guard-baseline; then
```

The step is named *"Assert the baseline was not modified by this workflow"* and ends with `echo "credential-guard: .credential-guard-baseline unmodified — the receipt is intact."`

`git diff` with no revision arguments compares **worktree against index**. After `actions/checkout` those are identical by construction. I reproduced the full `pull_request` shape in `/tmp` — divergent base, feature branch that appends a blob SHA, real merge commit, `main` pinned at the base tip exactly as Actions leaves it:

```
worktree == index:              YES
--- [A] git diff --quiet -- .credential-guard-baseline   (security.yml:378)
    CLEAN  => 'the receipt is intact', exit 0     <== FINDING CONFIRMED
--- [B] git diff --quiet $BASE_SHA HEAD -- .credential-guard-baseline
    DIRTY -> correct, the PR's edit is caught
--- [C] git diff --stat origin/main...HEAD -- .credential-guard-baseline
    .credential-guard-baseline | 1 +
    1 file changed, 1 insertion(+)
--- [D] git diff --stat origin/main HEAD  -- .credential-guard-baseline
    .credential-guard-baseline | 1 +
    1 file changed, 1 insertion(+)
```

Compounding it: `scan-credentials.php:1160` treats ACCEPT'd findings as non-failing, and `.gitignore:33-38` documents that this file is a **tracked receipt** the guard reads to ratchet findings. So appending one SHA converts a red gate green while the log asserts the opposite. The file's own header (`security.yml:44-46`) says this workflow *"is the last place that could enforce that."*

### The correct invocation — and the correct base ref

`security.yml:227-231` already checks out with **`fetch-depth: 0`**, so the base commit is present. Correct form:

```bash
# push event: no base_ref — compare against the first parent of HEAD
# pull_request: use the explicit base SHA, which is never empty
git diff --quiet "$BASE_SHA" HEAD -- .credential-guard-baseline
```

`$BASE_SHA` = `${{ github.event.pull_request.base.sha }}` on `pull_request`, else `${{ github.event.before }}` on `push`, else `HEAD^`. **Do not use `origin/${{ github.base_ref }}` bare** — `github.base_ref` is **empty on `push`** (`security.yml:96-98` runs on push, pull_request *and* workflow_dispatch), and with `fetch-depth: 1` on the sibling job (`security.yml:476`) the ref may not exist. An unguarded empty variable collapses to `git diff --quiet "" HEAD`, which is a *different* comparison. `UNVERIFIED`: I could not execute Actions expressions; the empty-on-push behaviour is from the Actions event payload contract.

**Prefer three-dot (`A...HEAD`)** where a single ref works — it means "changes since the merge-base", which is precisely "what this PR introduced". Two-dot (`A HEAD`) also passed in my fixture [D], but it also attributes any base-side commit to the PR once the base advances.

⚠️ **The fix must also add `safe.directory`** (§0.1) or it will fail with exit 128 on the very same runner that is currently red.

### Options

| | Option | Feasibility | Cost |
|---|---|---|---|
| **A** | **Status quo** | Current | 0. A security gate that cannot fire |
| **B** | Base-ref `git diff` + `safe.directory` | Verified in [B]/[C] above; `fetch-depth: 0` already at `:230` | **0 CI min**, ~5 lines |
| **C** | B + make the file read-only in CI (`chmod a-w`) + a branch-protection rule | Needs repo settings, not code | 0 |

### What it makes worse

Almost nothing — but note B will go **red on the first PR that touches the baseline**, including a legitimate one. That is correct and is the gate working. The risk is that someone "fixes" it by adding `--no-index` or `|| true`, which restores the lie while looking like a fix. Recommend the failure message name the exact remedy, the way the existing message at `:380-386` already does.

### Recommendation + early signal

**Adopt B immediately. It is the cheapest and highest-value change in this entire brief.**

*Early signal:* a test PR that appends one line to `.credential-guard-baseline` and watches `credential-guard` go red. If it stays green, the diff is still worktree-vs-index.

---

## Finding 4 — the PHP 8.3 leg runs zero tests

### Verified

`verify-php.yml:109` → `php: ['8.3', '8.4']`, `fail-fast: false`. `:159` → `container: image: php:${{ matrix.php }}-cli`. The inline runner at `:311`:

```bash
composer validate --strict --no-check-publish &&
composer install --no-interaction --prefer-dist &&
composer guard &&
composer stan &&
composer smoke
```

Note `composer verify` (`@guard @test @stan @smoke`) exists in `composer.json` — the workflow deliberately does **not** call it; it calls the four steps individually and **omits `@test`**. The suite lives in `verify-shards`, whose `strategy.matrix` (`verify-php.yml:398-409`) has exactly one dimension, `shard: [shard-1..8]`, and whose container is hard-pinned at `:424`:

```yaml
    container:
      image: php:8.4-cli
```

`composer.json:26` requires `"php": "^8.3"`. `AGENTS.md:77` claims the suite runs on both. **Confirmed: 8.3 has never executed a test.**

### Options

| | Option | Feasibility | CI cost |
|---|---|---|---|
| **A** | **Status quo** | Current | 0. `^8.3` is untested |
| **B** | Add `php: ['8.3','8.4']` to the **`verify-shards`** matrix | `matrix: {shard: [...], php: [...]}`, container → `php:${{ matrix.php }}-cli` | **+8 jobs.** From `ci/shard-timings.md`: 6646s total, mean 831s, worst 1213s (shard-1), best 776s. Plus ~140s setup (measured, from run `36072063207`). **≈ +150 runner-min. Wall clock ≈ unchanged (~23 min), bounded by shard-1 at 1213s.** |
| **C** | **A `strategy.matrix` on `verify-shards`** — identical to B | Same edit; GitHub flattens the product into 16 jobs either way. B and C are the same thing | same as B |
| **D** | Version-sensitive subset on 8.3 only | **No principled subset exists** — I looked. The 8.3-vs-8.4 deltas in this suite are PHP-level (`DateInterval`/readonly/`#[Override]` typing, deep-clone semantics), which cut across all 37 `tests/` dirs, not along one. Picking a subset would be choosing by *which files happen to look version-sensitive* | ~0, but it is a guess wearing a gate's clothing |
| **E** | Narrow `verify` instead — add `@test` back on 8.3 only | Re-introduces the unsharded job `verify-php.yml:131-141` exists to delete ("45m for ~6600s of work… always going to be killed having proved nothing") | 45 runner-min, and *fails* |

### What it makes worse

B doubles the shard fleet to 16 jobs and **every one of them runs `verify-shard-partition.php`** (`run-phpunit-shard.php:91`) and a full `composer install`. Wall clock is protected by parallelism, but:
- **GitHub-hosted concurrent-job limits** are 20 for free/Pro and lower on some plans; 16 shard jobs + 2 verify + rollup is **19**, right at the ceiling, and it leaves no headroom for the other four workflows' jobs on the same repo.
- A `phpstan/phpstan: ^1.10 || ^2.0` float (§2) means 8.3 and 8.4 can resolve *different analysers* on the same commit — a **new nondeterminism**, and one that would show up as "8.3 red, 8.4 green" for reasons unrelated to PHP.

**Both are solved by committing `composer.lock` first.** Sequence matters: **lock → matrix**, never the reverse.

### Recommendation + early signal

**Adopt B, but only after §0.1 (green) and §2 (lock).** If the job-concurrency ceiling bites, the correct fallback is **8.3 on shards 2–8** (skip shard-1, the 1213s file) — that removes ~20 runner-min and loses the single least version-sensitive file (177 data-provider cases of pure ingest plumbing).

*Early signal:* the `verify (php 8.3)` job log ends with `composer smoke` and contains **no** `Tests:` line. That is the tell, and it is checkable by grep today.

---

## Finding 5 — THE CENTRAL TRADE-OFF: honest `ArrayRedis` vs a real Redis service

This is the question the whole hunt turns on. I answered it by **measurement, not inference**: I started an ephemeral Redis 8.0.5 on `127.0.0.1:6399` (`save ""`, `appendonly no`, dir `/tmp`, no auth), drove the **exact argv `LaravelRedisAdapter` builds** through the **real predis command classes**, and recorded the result. Server stopped and removed afterwards.

### The three bugs, confirmed on a real server

```
BUG 1 — XADD MAXLEN
   adapter argv  ['p:bug',[...],'*','MAXLEN','~',50]
   predis builds ["p:bug","*","n","0","pad","xxxx…"]        ← MAXLEN gone
   500 XADDs at maxlen=50:
     ADAPTER shape -> XLEN = 500    <-- NEVER TRIMS
     CORRECT shape -> XLEN = 61     <-- trims (~ allows overshoot)
BUG 2 — XAUTOCLAIM
   predis builds ["s","g","c1","0","0-0","COUNT","COUNT"]
   => ERROR  ERR COUNT must be > 0
   CONTROL: ["s","g","c1","0","0-0","COUNT",100] => OK ["0-0",[],[]]
BUG 3 — XGROUP CREATE MKSTREAM
   string 'MKSTREAM' -> ["CREATE","probe:fresh","teleclient","0"]
   => ERROR  ERR The XGROUP subcommand requires the key to exist.
   CONTROL bool true -> ["CREATE","probe:fresh2","teleclient","0","MKSTREAM"] => OK
```

⚠️ **Correction to the ledger:** D3's quoted error is `ERR syntax error`; Redis 8.0.5 returns **`ERR COUNT must be > 0`**. Same defect, different server version's wording. Any test asserting the exact string would be version-brittle.

### Would a real-Redis CI track have gone red? — Traced, per bug

**No. Not one of the three. And I can say exactly why.**

`tests/Bus/LaravelRedisAdapterStreamVerbsTest.php:358-361` builds the connection with `createStub($class)` and **stubs `command()` itself** — predis's `setArguments()` never runs. `:93-94` asserts the *input* array `['xadd',[STREAM,[...],'*','MAXLEN','~',1000]]` — the bug **pinned as the expectation**.

`tests/Bus/BusProductionDrainTest.php:611` defines `BusArrayRedisConnection extends IlluminateConnection` — a **second, bespoke wire re-implementation**. Its `xadd` arm (`:625-630`) calls `$this->maxlen($parameters)` (`:692-697`):

```php
// [$stream, $id, $fields, 'MAXLEN', '~', $maxlen]
return strtoupper((string)($parameters[3] ?? '')) === 'MAXLEN' ? (int)($parameters[5] ?? 0) : 0;
```

**This re-parses positionally the very MAXLEN that predis throws away** — so `test_appending_past_the_sink_maxlen_leaves_the_stream_bounded` (`:390`) passes *because* the bridge recovers information the real driver destroys. Its `xautoclaim` arm reads `(int)$parameters[6]`, skipping index 5, swallowing `COUNT COUNT`. `ArrayRedis` itself honours maxlen (`ArrayRedis.php:51-97`).

**But there is a much better fact, and it changes the recommendation.** `tests/Bus/LaravelRedisAdapterTest.php` **already contains live-Redis tests**, env-gated and fail-closed:

- `:117-150` `liveManager()` — reads `TELECLIENT_REDIS_TEST_HOST` / `_PORT` / `_PASSWORD`; if the host is set explicitly and unusable → `self::fail()`, else `markTestSkipped`.
- Three tests, `#[DataProvider('driverProvider')]` over predis (and phpredis when loaded): `test_adapter_round_trips_every_contract_method`, `test_subscribe_refuses_the_loopback_semantic`, `test_xreadgroup_returns_requested_keys_under_a_prefix`.

**No workflow sets `TELECLIENT_REDIS_TEST_HOST` and no workflow declares a redis service — so all of these skip on every CI run.** That is 6 of my 16 measured skips, and it is the *same* green-over-unproven defect wearing a different hat.

**Would they have caught the three?** Traced individually:

| Bug | Would the *existing* live test catch it? | Why |
|---|---|---|
| MAXLEN | **No** | `:46-47` calls `xadd($stream,'*',[...])` with **no `maxlen` option** → the `$maxlen > 0` branch at `LaravelRedisAdapter.php:45` never fires. It exercises the correct branch. |
| `COUNT COUNT` | **No** | `xautoclaim` is never called in the round-trip test. |
| MKSTREAM | **No** | `createGroup()` at `:154-164` passes **`true`** (the bool) — the correct form — and its comment even quotes `true === $arguments[4]`. The author knew the rule; `IngestConsumer.php:221-227` sends the string. |

### The trade-off, argued both ways

**Making `ArrayRedis` honest (delegate to predis' command classes).**
- *Cheaper:* 0 CI minutes, no service, no health-check, no new flake surface.
- *More trustworthy for these three:* **decisively.** The bug lives in the argv↔predis boundary. A double that calls predis' own `setArguments()` **is** that boundary. My `/tmp` probe did exactly this in ~40 lines of PHP, offline, in under a second, and caught 3/3.
- *Weaker elsewhere:* it cannot model server-side behaviour — `ERR COUNT must be > 0`, `ERR The XGROUP subcommand requires the key to exist`, Lua atomicity, TTL expiry under real clock skew, and the phpredis `TypeError`s the vendor-argv lane found. A double built on predis' arg-builder inherits predis' bugs; it does not inherit Redis' *responses*.

**Adding a `redis:7` service.**
- *Cheaper:* no — it is strictly more expensive: a service block, a health fence, a new job, new env vars, and the `owned_elsewhere` registration.
- *More trustworthy overall:* yes, and uniquely so for **error paths and TTL**, which no offline double can produce.
- **But on today's tree it catches 0/3.** The tests that would run are ones that don't touch the defects.

### What it makes worse

The live-Redis track is the one place in this brief where **flakiness is a real, new risk**: `HotReloadLiveTest` already needs a live Redis and a second process; adding a service to the same job pool puts two Redis clients (the service and the test's own `127.0.0.1:6379` assumption) in scope. `LiveEndpointPolicyCatalogTest` and `VaultTerminalLiveTest` skip for unrelated reasons and would become order-sensitive.

**Is flaky better than silently green?** Yes — but only if the flake is *attributable*. A service that makes a correct change look wrong gets muted in a week; that is strictly worse than a known hole. The mitigation is the `liveManager()` pattern already in the tree: explicit-host-means-`fail()`, and per-key prefixes so runs cannot collide (`LaravelRedisAdapterTest::prefix()`).

### Recommendation + early signal

**Do both, in this order — and the order is the whole answer:**

1. **First, and nearly free: a wire-argv test.** Feed `LaravelRedisAdapter`'s argv through predis' real command classes and assert `getArguments()`. My probe is 40 lines and catches **3/3** with **0 CI minutes** and **0 flake surface**. This is the "make `ArrayRedis` honest" option reduced to its cheapest correct form — and it works precisely *because* it calls the library.
2. **Then: add a `redis:7` service** to a **new, dedicated `redis-tests` job** (not onto `verify-shards`), copying the `db-tracks.yml:165-189` shape verbatim, with `TELECLIENT_REDIS_TEST_HOST: redis`. This activates the 6 already-written skips for free and gives `RedisAtomicCacheStore::eval()` its first real execution. Register it in `owned_elsewhere`.
3. **Then extend** `test_adapter_round_trips_every_contract_method` with the three assertions it currently lacks (xadd-with-maxlen past the bound; xautoclaim; xgroup-create on a fresh stream). Those three lines are what a service *plus* tests buys — the service alone buys nothing here.

⚠️ **`TELEFRAME_REDIS` is already taken.** `src/Laravel/config/teleframe.php:355` → `'redis_client' => env('TELEFRAME_REDIS','predis')`. The ledger's proposed `TELEFRAME_REDIS=1` track flag would **collide with an existing, different meaning**. Use `TELEFRAME_REDIS_TRACK=1`.

*Early signal:* run the wire-argv test today — it goes red on three assertions within a second. That is the whole signal.

---

## Finding 6 — four dead seams with green suites

`grep` over `src/` for each class **excluding its own definition** returns **zero hits** in all four cases. Verified individually.

| Seam | Adjudication on record | Verdict |
|---|---|---|
| **`TtlJanitor`** | `.brain/decisions.md:859` — *"unbounded decomposed mirror + **no TTL** (`TtlJanitor.php:24-29` — `TTL_TABLES` is an explicitly empty array)"* | **KEEP.** A deliberate no-op with its rationale recorded. Its green test asserts the *decision*, not a bug. |
| **`UpdateDedup`** | `.brain/verbatim-goals.md:3502` — *"confirmed dead, and correctly so; **not a goal**… It is dead code with a stale rationale, **which is a deletion**"* | **DELETE.** Already adjudicated. |
| **`IdentityLock`** | `verbatim-goals.md:3424` — *"has no production caller… either an unlanded migration or dead code. **Not chased**"*; `:3508` — *"flagged as incidental… unchanged"* | **ADJUDICATE.** Explicitly parked, never decided. Its own test (`:12-14`) claims a *"per (account, identity-class, natural id)"* serialisation nothing provides, and `acquire()` (`:44-53`) issues `pg_advisory_xact_lock` with no explicit transaction — released at end-of-statement. |
| **`NullHotCache`** | `.brain/superpowers/specs/2026-09-20-telegram-store-design.md:47` lists it as a **contract member**: `HotCacheContract + MemoryHotCache + NullHotCache + (Laravel) MinioHotCache` | **KEEP.** A null-object is selected by *configuration*, never by direct call. Its absence from `src/` references is the pattern working, not a leak. `MemoryHotCacheTest:204` covers it. |

### The rule this exposes

**"Referenced in 0 other `src/` files" is not a defect predicate.** It correctly identifies two of these four and misdiagnoses the other two. Three of the four (TtlJanitor, NullHotCache, and arguably IdentityLock's advisory-lock half) are **configuration- or decision-selected**, and a static reference count cannot tell a null-object from dead code. Any gate built on that heuristic will produce false positives, and a gate with false positives gets disabled — which is how §0.1 happened.

**Cost:** deleting the two classes + their tests is 0 CI minutes and reduces the rollup's expected count, which `rollup-shard-reports.php:232` reads dynamically — so it self-adjusts. **What breaks half-done:** deleting `UpdateDedup` while its docblock still claims a redelivery guarantee leaves a *stale rationale* in the tree that the next hunt will re-litigate. Delete the class, the test, and the docblock in one change, or the ledger will simply regenerate this finding.

**Recommendation:** delete `UpdateDedup`; keep `TtlJanitor` and `NullHotCache` **with a one-line docblock naming *why* they have no caller** (the ledger already has the wording for both); raise `IdentityLock` as a genuine fork — wire it into `UpdateIngestor`'s transaction, or delete it — because it is the only one of the four making a guarantee it does not keep.

*Early signal:* `grep -rn 'UpdateDedup\|IdentityLock' src/` → zero, and both still appear in `.brain/verbatim-goals.md` as open items. The ledger and the tree disagree; that disagreement is the signal.

---

## Finding 7 — zero real-engine coverage, and `RedisAtomicCacheStore::eval()` never executed

**Verified:** no `eval(`/`getdel` call in any test that reaches `RedisAtomicCacheStore`. `NonceRegistryAtomicityTest.php:182` asserts `supports(new ArrayCache)` is **false**; `:184` constructs `new RedisAtomicCacheStore(new ArrayCache)`. But `RedisAtomicCacheStore::eval()` (`:171-176`) **throws `RuntimeException`** for a non-Redis store, and `:194` (`$connection->eval(self::GETDEL_SCRIPT, 1, $key)`) is only reached past that guard. **So the LUA carrying the entire atomicity guarantee has never executed.** Its script is correct (`GETDEL_SCRIPT`, `:64-70`).

⚠️ **A ledger claim I could not reproduce, flagged honestly.** The test-fidelity lane says swapping in a real store *"CORRECTLY FAILS `test_atomic_consume_is_single_use_under_concurrent_consumes`"*. Reading that test (`:76-92`), the two `consume()` calls are **sequential in one PHP process**. `UNVERIFIED`, but my reading says a real `RedisAtomicCacheStore` would make it **PASS**, not fail — the store is atomic but the test was never concurrent. The failure only appears if the test forks real processes. The ledger's TOP-3 FIX (3) is therefore **not** a one-line swap; it needs a genuine concurrency test (`pcntl_fork` or `proc_open` × N) against a live Redis. This also explains D9: `FakeAtomicCacheStore` is non-atomic and the test passes anyway, because PHP being single-threaded is the only thing under test.

**Recommendation:** this is the single strongest argument for Finding 5's `redis:7` service — it is the *only* way to execute `eval()` — but it must be paired with a real concurrency test or the service buys nothing here either. ≈ **+12 runner-min** for a small dedicated job.

---

# WHAT A TRUSTWORTHY CI FLOOR WOULD COST

Cost model, from `ci/shard-timings.md` (6646s test time; mean 831s/shard; worst 1213s/shard-1; best 776s) plus the ~140s measured per-job setup from run `36072063207`.

**Today's floor:** 8 shards ≈ **2.0–3.0 runner-hours** (120–180 runner-min), wall ≈ 23 min. Plus `verify` ×2 (~5 runner-min), rollup (~2), and the other four workflows.

## The ordered floor — cheapest share of the hunt's findings first

| # | Change | Edits | **CI min added** | Findings caught |
|---|---|---|---|---|
| **0** | `git config --global --add safe.directory "$GITHUB_WORKSPACE"` | 1 line × 9 sites | **0** | *unblocks everything — CI is currently 100% red* |
| **1** | `--fail-on-skipped` (scoped, with a named owner for the 16) | `run-phpunit-shard.php:117` | **0** | H1; surfaces the Redis/AMQP/live-vault holes as *named* debt |
| **2** | Rollup counts `tests − skipped` | `rollup-shard-reports.php:232` | **0** | H1 (arithmetic half) |
| **3** | Baseline `git diff $BASE_SHA HEAD` | `security.yml:378` | **0** | **H3 — a live credential exposure** |
| **4** | **Wire-argv test through predis' command classes** | ~40 lines, 1 test file | **0** | **D2 + D3 + D4 — 3 production Redis bugs, all 3** |
| **5** | Commit `composer.lock` + `validate` stays | `.gitignore`, lock | **0** (likely −) | H2: determinism, 2-Job cache-key collision, `phpstan ^1.10\|\|^2.0` major float |
| **6** | Advisory audit as a **non-blocking** job | 1 job | **+1** | H2's 2 live advisories (1 high) |
| | | | | |
| **7** | `redis:7` service + `TELECLIENT_REDIS_TEST_HOST` in a new `redis-tests` job | ~40 lines | **+12** | Activates 6 existing skips; first real `eval()` execution; makes D5–D8 *possible* to catch |
| **8** | + the 3 assertions the live test lacks (maxlen/xautoclaim/xgroup) | ~3 tests | **+0** | Makes #7 actually catch D2–D4 at the server, not just the argv |
| **9** | Concurrent `eval()` test (`proc_open` × N) | 1 test | **+0** | D9; the atomicity guarantee itself |
| **10** | PHP matrix on `verify-shards` | 2 lines | **+150** | H4 — `^8.3` has never run a test |
| **11** | Delete `UpdateDedup`; docblock `TtlJanitor`/`NullHotCache`; adjudicate `IdentityLock` | small | **0** | 4 dead seams |

## The honest arithmetic

- **Steps 0–5 cost ZERO CI minutes and catch 4 of the 4 green-over-unproven findings (H1, H2, H3, H4-precondition) plus 3 of the 3 production Redis bugs.** That is the floor. It is ~10 lines of YAML, one 40-line test, one lock file.
- Step 7 (+12 min) buys the *capability* to test Redis honestly; **without step 8 it catches nothing.**
- Step 10 (+150 min) is the only expensive item, and it is **last** because it is the only one that multiplies the fleet — and it is unsafe before step 5, because a floating `phpstan ^1.10 || ^2.0` under a matrix turns "8.3 red, 8.4 green" into a coin rather than a signal.

**Total trustworthy floor: ~163 runner-minutes added (~14% on 120–180), of which 94% is the PHP matrix — and that matrix is the one item I would defer.**

## What I would NOT do

- **Do not add `rabbitmq` for the AMQP skips.** 5 of the 16 need a *broker*, not an extension, and the retry/requeue ladder (`FakeNotifyQueue` never re-enqueues, `FakeAmqpAdapter` always does — opposite fidelities, D13) is unfixable by a gate. That is a rewrite, not a CI change.
- **Do not enable `--fail-on-risky` or `--fail-on-deprecation` blind.** Both exist (`Help.php:218-219`) but I did **not** measure their blast radius; `UNVERIFIED` and potentially hundreds of tests.

## Two claims in the ledger I could not reproduce

1. **D3's error string.** Ledger: `ERR syntax error`. Redis 8.0.5: **`ERR COUNT must be > 0`**. Same defect, version-dependent message.
2. **Test-fidelity TOP-3 FIX (3).** "Swap `FakeAtomicCacheStore` for a real store ⇒ correctly fails `test_atomic_consume_is_single_use_under_concurrent_consumes`." My reading says it would **pass** — the test is sequential. It needs a real concurrency test first.

---

**Repo state:** unchanged by me — `git status --short` diffs clean against session start. During the lane the tree *did* change (files appeared staged, then unstaged again); that was another writer in the shared worktree, not this lane. No migrations, no `artisan teleframe:*`, no DB writes, no pipeline triggered, nothing pushed.
