You are an L3 read-only audit lane. Repo: /home/me/Documents/projects/teleframe (PHP package, Laravel 13, composer).

YOUR SCOPE (only these files): composer.json, phpstan.neon.dist, phpunit.xml.dist, .gitignore, .gitattributes, ci/phpunit-shards.json (if present), and vendor/composer/installed.json (READ ONLY, for cross-checking).

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER write to disk. Read-only. NEVER run `composer install/update/require` — it mutates the tree. NEVER run migrations or `php artisan teleframe:*`. NEVER touch a DB. NEVER push.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, never silently retried.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): repo requires `laravel/framework ^13.0` (resolved 13.31.0); `composer.lock` is GITIGNORED — but a composer.lock FILE EXISTS in the tree (462KB, dated Sep 25) and composer.json is currently MODIFIED in the working tree (unstaged). Treat this carefully and read-only. zero-regex is enforced by phpstan.neon.dist `disallowedFunctionCalls` with `allowIn: src/Laravel/*, src/Schema/*, src/Bot/*`. A prior lane found migrations are EXCLUDED from phpstan's paths ("No files found" when pointed at a migration).

HUNT, in priority order:

1. COMPOSER.LOCK IS GITIGNORED — THIS IS THE HEADLINE. Confirm by reading .gitignore and quoting the line. Then determine the CI consequence: does CI ever get a deterministic dependency set? Read how the workflows install dependencies (grep `composer install` across .github/workflows/*.yml and .gitlab-ci.yml — you may READ those files for this one purpose only; your edits are forbidden but reading is fine). If it is `composer install` with no lockfile committed, then every CI run resolves floating versions within the declared ranges. Enumerate concretely which dependencies float (those with `^` ranges rather than `=`) and what a bad release inside a range would do to CI. ALSO: does a composer.lock file sitting in the working tree but not in git mean local devs and CI resolve DIFFERENT trees? Check `git check-ignore -v composer.lock` and `git ls-files composer.lock` to prove tracked-vs-untracked. NOTE the repo claims composer.lock is "gitignored" in AGENTS.md — check whether .gitattributes marks it `export-ignore` too, which is a different mechanism with a different purpose (repo export vs commit).

2. PHPSTAN CONFIG. Read phpstan.neon.dist IN FULL and quote it. Answer precisely:
   - What are `paths:` exactly? Which top-level src/ directories are covered and which are NOT?
   - CONFIRM the prior finding: is `src/Laravel/Migrations/` covered? Is `src/Schema/` covered? Which subtrees are silently unanalysed? You may RUN `timeout -k 5 40 vendor/bin/phpstan analyse --no-progress --error-format=raw src/Laravel/Migrations` (read-only analysis, no DB, safe) to get the real behaviour — do it and quote the actual output.
   - Is `level:` present IN THE CONFIG FILE, or only as a CLI flag in the composer script? Quote both. If it differs, a developer running `vendor/bin/phpstan analyse` bare gets a DIFFERENT result than CI — that is a real finding.
   - `disallowedFunctionCalls` — is the regex ban on `preg_*` a `disallowedFunctionCalls` config (real, enforced) or merely a comment? Quote the actual directive.
   - Are there `ignoreErrors`, `treatPhpDocTypesAsCertain: false`, `reportUnmatchedIgnoredErrors: false`, or `excludePaths` that could silence real errors? Quote each with its pattern. `reportUnmatchedIgnoredErrors: false` specifically means a stale ignore entry is never flagged — note it.

3. PHPUNIT CONFIG. Read phpunit.xml.dist IN FULL and quote it. Answer:
   - Every `<php>` / `<env>` / `<server>` entry — especially anything that GATES a suite behind a flag (TELEFRAME_PG, TELEFRAME_MYSQL, and any Redis/S3/AMQP/Centrifugo/Bot-API flag). For each, state whether CI ever sets it (grep the workflows for each name). A test suite whose env flag CI never sets is a suite that NEVER RUNS and reports green.
   - Is there a `<coverage>` requirement or `failOnWarning`/`failOnRisky`/`beStrictAboutTestsThatDoNotTestAnything`? Are risky/skipped tests failing the build or silently passing? Quote.
   - `<testsuite>` directory lists — do they cover every directory that actually contains tests? Cross-check against the real `tests/` tree with `ls` and find any test directory NOT in any testsuite. A test file outside every testsuite NEVER RUNS and nobody notices.
   - Shards: are `ci/phpunit-shards.json` (if it exists) and the testsuite lists a TRUE partition — every test class in exactly one shard, none omitted, none duplicated? Read the shard file and report counts.

4. DEPENDENCY HYGIENE. For each entry in `require` and `require-dev`:
   - Is the package actually USED in src/? Grep for its namespace/vendor across src/ and tests/. Name any dependency with ZERO references — an unused dependency is a real finding (supply-chain surface + install time).
   - The `suggest` section: a `suggest` entry (e.g. an extension) where the code HARD-requires it without a guard is a PACKAGING BUG — a consumer who does not install the suggested extension gets a fatal. Find any `class_exists`/`extension_loaded` guard for each suggested extension. Quote both the suggest line and the unguarded usage (or the guard).
   - Any dependency whose functionality the code HAND-ROLLS (e.g. a JWT lib present but crypto done manually, or a queue lib present but a custom bus). src/Teleframe/Bus is a hand-rolled Redis-stream bus — check whether a queue/broker package is also required and unused.
   - Cross-check `vendor/composer/installed.json` against `composer.json`: find any installed version that VIOLATES the declared constraint, and any declared constraint with no installed match. Quote both sides. Note that installed.json reflects the LOCAL vendor dir, which may not match CI.

5. `.gitignore` / `.gitattributes` FOR CI SAFETY. Does .gitignore exclude anything CI needs (a generated file, a config, a shard manifest)? Does .gitattributes mark files `export-ignore` that are actually needed by a consuming repo? Is `a.txt`/`f.txt`-style junk tracked?

METHOD — CRITICAL:
- Quote the exact line with file:line for every finding.
- Per finding: severity, file:line, defect, the CONCRETE failure it permits, and confidence PLUS your best attempt at REFUTING it. If you cannot construct a concrete failing scenario, drop it or mark it low.
- REFUTE YOURSELF after each finding. Survivors only.
- Where a prior lane's claim is given to you (migrations excluded from phpstan), CONFIRM it with a command and quote the output — do not take it on faith, and do not just repeat it.

RETURN: numbered findings (severity, file:line, defect, concrete failure, confidence + refutation), then a TABLE: every require/require-dev/suggest entry with (used in src? y/n + evidence, declared range, installed version, verdict). Then a table of every phpunit env-gated suite with (flag, set by CI? y/n + evidence, tests that run). Then "RULES OUT".

I'll start by orienting myself in the repo and confirming scope before running anything.

Scope files confirmed. Reading the primary config files.

Key config read. Now proving the tracked/untracked state and reading CI.

phpunit.xml.dist has no `<php>`/`<env>` block at all — verifying that and reading CI.

All 37 test dirs are registered. Now reading CI for the install step and env flags.

CI confirmed floating. Now verifying phpstan behavior, the `stan` script, and the shard partition.

Migrations exclusion confirmed. Investigating the `stan` script (phpstan.phar missing) and the real shard structure.

`vendor/bin/phpstan.phar` resolves via composer PATH — not a finding. Parsing nested shards properly.

No duplicates in shards. Now cross-checking partition completeness and running the repo's own partition verifier.

Potential gap: `tests/Schema/Support` appears in no shard. Verifying.

Partition gap refuted (only helper classes there). Running the repo's own partition verifier, then dependency usage.

My namespace derivation was wrong. Re-grepping with actual PHP namespaces.

Backslash mangling in the array. Using direct single-quoted greps.

Four packages show zero references. Investigating each before calling it.

Now the precise phpseclib check, the `suggest` guards, and the installed.json cross-check.

phpseclib and phpcent are used. Now checking the AMQP guards and cross-checking installed.json.

Fixing my filter bug (it dropped phpstan/phpunit) and quantifying the phpstan-excluded subtrees.

Checking lock staleness detail, the `allowIn` glob semantics, and zero-regex enforcement.

`fnmatch` without `FNM_PATHNAME` — so `allowIn` covers all depths. Refuted. Now reading `.gitattributes` in full.

Checking env-gated suites — the exact "never runs, reports green" class.

`TELEFRAME_WARM` gates nothing — refuted. Now checking how each remaining flag actually behaves when unset.

Checking whether that `config.policy.advisories.block` key is actually honored by Composer.

Composer 2.10.1 does honor it. Confirming its meaning and finishing remaining checks.

One last check on the QR dependency callers before I write up.

Audit complete. All commands bounded; no writes, no mutations.

---

# FINDINGS

## F1 — HIGH — `composer.lock` is gitignored, so CI resolves a **floating** dependency tree on every run

**`.gitignore:5`**
```
composer.lock
```

Proof it is untracked, not merely absent:
```
$ git check-ignore -v composer.lock
.gitignore:5:composer.lock	composer.lock
$ git ls-files composer.lock
(empty)
```

**CI installs with no lock, nowhere passes `--no-lock`/`--prefer-lowest`/`--locked`:**

| File:line | Command |
|---|---|
| `.github/workflows/verify-php.yml:310` | `composer install --no-interaction --prefer-dist &&` |
| `.github/workflows/verify-php.yml:514` | `composer install --no-interaction --prefer-dist` |
| `.github/workflows/verify-php.yml:693` | `composer install --no-interaction --prefer-dist --no-scripts` |
| `.github/workflows/regen-gates.yml:323, 649` | `composer install --no-interaction --prefer-dist` |
| `.github/workflows/db-tracks.yml:355, 649` | `composer install --no-interaction --prefer-dist` |
| `.gitlab-ci.yml:440` | `composer install --no-interaction --prefer-dist` |

The repo **documents this against itself** at `verify-php.yml:272-273`:
> `# This repository is a LIBRARY and .gitignore excludes composer.lock, so`
> `# hashFiles('composer.lock') resolves to the EMPTY STRING today`

**Consequence:** with no lock present, `composer install` is an implicit `composer update`. The cache key at `verify-php.yml:288` — `teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}` — resolves to the literal string `teleframe-composer-Linux-`, i.e. **constant forever**: it never invalidates when the resolved set changes.

**What floats** (every non-`=` range, all resolving to whatever is newest in-range on the day of the run):

| Package | Range | Installed locally |
|---|---|---|
| `laravel/framework` | `^13.0` | v13.31.0 |
| `spatie/laravel-data` | `^4.0` | 4.23.0 |
| `temporal/sdk` | `^2.19` (floats across all of 2.x) | v2.19 |
| `vlucas/phpdotenv` | `^5.6` | v5.7.0 |
| `centrifugal/phpcent` | `^6.0` | 6.0.3 |
| `phpseclib/phpseclib` | `^3.0` | 3.0.57 |
| `psr/log` | `^3.0` | 3.0.2 |
| `phpstan/phpstan` | `^1.10 \|\| ^2.0` (**spans a major**) | 2.2.14 |
| `phpunit/phpunit` | `^12.0` | 12.5.35 |
| `fakerphp/faker` | `^1.23` | v1.24.1 |
| `aws/aws-sdk-php` | `^3.395` | 3.395.6 |
| `spatie/laravel-ignition` | `^2.4` | 2.12.0 |
| `mockery/mockery` | `^1.6` | 1.6.15 |
| `nunomaduro/collision` | `^8.0` | v8.9.5 |
| `chillerlan/php-qrcode` | `^6.0` | 6.0.1 |
| `laravel/pint` | `^1.13` | v1.32.1 |

**Concrete failure:** a new `phpstan/phpstan` 2.x release that adds one new rule at level 5 turns all four workflows red with **zero change to this repository** — and because the lock is untracked, `git bisect` and `composer.lock`-diff forensics cannot identify the culprit. Symmetrically, a *broken-but-passing* dependency release is indistinguishable from a green build.

**Yes — local devs and CI resolve different trees, and the local tree does not even match `composer.json`.** `composer.lock` on disk is dated Sep 25 and is stale against the modified working-tree `composer.json`:
```
$ composer validate --no-check-publish --no-check-all
./composer.json is valid but your composer.lock has some errors
- The lock file is not up to date with the latest changes in composer.json...
- Required package "temporal/sdk" is not present in the lock file.
```
`temporal/sdk` sits in `composer.json:45` under **`require`** but in the lock's `packages-dev`; `ext-intl` (`composer.json:32`, the unstaged addition) is absent from the lock entirely.

**`.gitattributes` does *not* mark it `export-ignore`.** Zero `export-ignore` directives exist in the file (all 104 lines are `-whitespace` and `merge=ours`). The only other mechanism is `composer.json:133` `"/composer.lock"` under `archive.exclude`, which affects the Composer **dist archive**, not git and not CI. Different mechanism, different purpose — as you suspected.

**Confidence: HIGH.** *Refutation attempt:* "libraries conventionally don't commit a lock so consumers resolve their own tree." True for the **consumer's** resolution, and it is exactly why `^` ranges are correct here. But it says nothing about the package's **own** test suite, which is what CI runs. The conventional remedy is to commit the lock *and* let `composer.json`'s `require` ranges do the consumer's job — the two are not in tension. *Second refutation:* maybe `composer install` without a lock fails loudly. It does not: Composer 2 emits `No composer.lock file present. Updating dependencies to latest instead of installing from lock file.` and proceeds. Survivor.

---

## F2 — HIGH — Composer security-advisory blocking is explicitly disabled

**`composer.json:170-173`**
```json
        "policy": {
            "advisories": {
                "block": false
            }
        }
```

This is **not** a fabricated/inert key. Composer 2.10.1 resolves it as a first-class setting:
```
$ composer --version
Composer version 2.10.1 2026-06-04
$ composer config --list | grep -i policy
[policy.advisories.block] false
```
and the corresponding CLI switch exists — `composer install --help`:
> `--no-security-blocking  DEPRECATED: use --no-blocking instead. Allows installing packages with security advisories...`

**Concrete failure:** combined with F1 (no lock to diff), CI has **neither** of the two independent defenses against a bad upstream release. A package carrying a known advisory that is pulled in by an in-range bump installs silently; nothing in the build reports it.

**Confidence: HIGH** that the key is real, honoured, and set to `false`. **Honest limit:** I could not empirically demonstrate an advisory-blocked-then-unblocked install, because that requires mutating the tree, which this lane forbids. The runtime-semantics half is asserted from the CLI flag's own documentation, not from an observed run.

---

## F3 — MEDIUM-HIGH — 81% of `src/` is outside phpstan, and the stated justification does not hold

**`phpstan.neon.dist:6-13`**
```
 paths:
        - src
    excludePaths:
        # Generated/shipped artifacts: the full mirror (src/Schema/Generated)
        # and the curated dial copies (src/Laravel/Migrations) both carry
        # schema-DSL schema() builder calls phpstan can't see statically.
        - src/Schema/Generated/**
        - src/Laravel/Migrations/**
```

Measured blast radius:

| Directory | php files |
|---|---|
| `src/Schema/Generated` | **3,389** |
| `src/Laravel/Migrations` | **60** |
| `total src` | **4,260** |
| **excluded** | **3,449 = 81%** |

Covered: `src/Core`, `src/Bot`, `src/Teleframe`, `src/Laravel` (minus Migrations), `src/Schema` (minus Generated).

**Prior lane's claim CONFIRMED with a command** (not taken on faith):
```
$ vendor/bin/phpstan analyse --no-progress --error-format=raw src/Laravel/Migrations
Note: Using configuration file /home/me/Documents/projects/teleframe/phpstan.neon.dist.
 [ERROR] No files found to analyse.
EXIT=0
```
Two things matter here: the `excludePaths` glob is what produces "No files", **and the exit code is 0** — so the exclusion does not merely skip analysis, it makes the run *succeed*. Pointing phpstan at an excluded tree is indistinguishable from a passing gate.

**The stated reason is factually wrong.** The comment claims both trees "carry schema-DSL `schema()` builder calls":
```
$ grep -rlIE 'schema\(|Schema::' src/Schema/Generated | wc -l
0
```
Zero. The justification does not describe the 3,389-file directory at all.

**Concrete failure:** a type error, or a `preg_*` call (the hard zero-regex rule), introduced anywhere under `src/Schema/Generated/` is never analysed and never fails a gate. That directory holds the generated Eloquent models — 3,389 files that are *shipped to consumers* and run against a real Postgres in `db-tracks.yml`.

**Confidence: MEDIUM-HIGH.** *Refutation attempt:* "generated code is conventionally excluded — of course." Correct, and I weight this: excluding generated output is legitimate. But the exclusion is an unconditional **tree glob**, not a `@generated` marker or a file-list driven by the generator, so anything a human adds there is silently exempt; and `src/Laravel/Migrations` (60 hand-curated files that CI executes against real Postgres and MySQL) is excluded on a rationale that demonstrably does not apply to it. The unsupported comment is the part that makes this a finding rather than a style preference — it will stop anyone from re-examining the glob.

---

## F4 — MEDIUM — `phpunit.xml.dist` carries **zero** strictness; risky tests cannot fail the build

Read in full (149 lines). The only root attributes are `xmlns:xsi`, `xsi:noNamespaceSchemaLocation`, `bootstrap="tests/bootstrap.php"`, `colors="true"`.

```
$ grep -cE 'failOnRisky|failOnWarning|beStrict|requireCoverageMetadata|<coverage' phpunit.xml.dist
0
```
There is no `<coverage>` block either (only a `<source><include><directory>src</directory></include></source>` for an on-demand report, documented at lines 143-148).

**Concrete failure:** a test class that constructs nothing and asserts nothing is *risky*. With no `failOnRisky` and no `failOnWarning`, it does not fail. This matters more than usual here because the rollup at `verify-php.yml:694` (`php bin/rollup-shard-reports.php`) counts **tests run**, not tests that asserted. A shard full of empty-but-risky tests counts toward "every collected test is run by exactly one shard" and keeps the pipeline green.

**Confidence: MEDIUM.** *Honest limit:* I have not empirically observed a risky test surviving here. PHPUnit 10+ tightened some defaults, so the precise residual exposure depends on the installed version (12.5.35). I am reporting the **absence of any declared policy**, which is verifiable, rather than a measured failure mode. Mitigating: `bin/reap-orphan-tests.php` (exposed as `composer reap`) targets orphan tests, and `tests/Concerns/TestSuiteRegistrationTest.php` fences unregistered directories.

---

## F5 — LOW-MEDIUM — `reportUnmatched: false` on the `trait.unused` ignore

**`phpstan.neon.dist:22-32`**, specifically **line 28**:
```
    ignoreErrors:
        -
            # Consumed exclusively by the generated models (generated/), which
            # live OUTSIDE the src-only analysis paths — runtime-used traits
            # that phpstan's trait-unused check cannot see here.
            identifier: trait.unused
            reportUnmatched: false
            paths:
                - src/Schema/Eloquent/AccountScoped.php
                - src/Schema/Eloquent/PeerResolution.php
                - src/Teleframe/Vault/Concerns/HasTeleframe.php
```

Once the exclusion is real (F3), the "unused trait" errors genuinely appear; the ignore is scoped to exactly three files, which is good practice. But `reportUnmatched: false` means that if one of those three files is deleted, renamed, or stops triggering, **the ignore entry silently persists forever** and no gate complains.

**Confidence: LOW** — and I am reporting it *only* because you asked. **Self-refutation on the strong version:** this is the **per-entry** form, not the global `reportUnmatchedIgnoredErrors: false`. The global setting is **absent** from the file, so every *other* ignore stays strict and a stale one would be flagged. The exposure is three named paths, not the config as a whole.

---

## F6 — LOW — `chillerlan/php-qrcode` is `require-dev` but used from shipped `src/`, and absent from `suggest`

- Declared `composer.json:50` under **require-dev**.
- Used in shipped code: `src/Core/Support/TerminalQr.php:7-9` (`use chillerlan\QRCode\...`).
- Called from a shipped command: `src/Laravel/Console/LoginCommand.php:229` → `$this->line(TerminalQr::renderOrUrl($loginUrl));`
- Guarded: `src/Core/Support/TerminalQr.php:28` → `if (!class_exists(ChillerlanQRCode::class)) { return null; }`

**This is not a packaging bug** — I checked specifically for that and it is guarded, with a documented fallback (`renderOrUrl`). The residual defect is narrower: in any production install (`--no-dev`), `TerminalQr::render()` returns `null` unconditionally, so the QR feature is permanently dead for consumers; and `composer.json:62-65` `suggest` lists only `ext-amqp` and `predis/predis`, so a consumer has no signal that QR login needs a dev-only package.

**Confidence: LOW.** Correct fix is to move it to `require` or add a `suggest` line — either is cosmetic next to the graceful degradation already in place.

---

## F7 — LOW — `fakerphp/faker` has zero references

`composer.json:51`, range `^1.23`, installed `v1.24.1`. `grep -F 'Faker\'` across `src/` and `tests/` → **0 files**; `grep withFaker` → 0. (My earlier `fake()` hits were Laravel's `Event::fake()`.)

*Self-refutation:* `fakerphp/faker` is a transitive dependency of `laravel/framework`'s factory system, and declaring it explicitly to make `withFaker()` available is defensible practice. That is the most likely reason. Downgraded to LOW accordingly. Cost if genuinely unused: install time and minor supply-chain surface, in `require-dev` only.

---

## F8 — INFO — `temporal/sdk` is a heavy **production** dependency with an unusually wide range

`composer.json:45` sits under `require`, and it is genuinely used (14 files in `src/`, e.g. `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`). Not a defect. The cost: every consumer installs the Temporal PHP SDK whether or not they use Temporal, and `^2.19` floats across the entire 2.x line with no lock to pin it (F1). Note the stale test comment at `tests/Store/TemporalWorkerRegistrationTest.php:36` — *"The SDK IS installed here (require-DEV)"* — which contradicts `composer.json:45`. Cosmetic doc drift.

---

# TABLE 1 — Dependency audit

| Package | Type | Range | Used in `src/`? | Evidence | Installed | Verdict |
|---|---|---|---|---|---|---|
| `laravel/framework` | require | `^13.0` | **y** | framework glue, facades, providers | v13.31.0 | OK |
| `psr/log` | require | `^3.0` | **y** | 61 files | 3.0.2 | OK |
| `spatie/laravel-data` | require | `^4.0` | **y** | 3,117 files (mostly `src/Schema/Generated` DTOs) | 4.23.0 | OK |
| `temporal/sdk` | require | `^2.19` | **y** | 14 files, `Temporal\` | v2.19 | OK — see F8 |
| `phpseclib/phpseclib` | require | `^3.0` | **y** | `src/Laravel/Console/RelayCommand.php:16` `use phpseclib3\Crypt\RSA;` | 3.0.57 | OK |
| `centrifugal/phpcent` | require | `^6.0` | **y** | `src/Teleframe/Realtime/HttpCentrifugoBridge.php:7` `use phpcent\Client;` (ns is lowercase `phpcent`, **not** `Centrifugal\`) | 6.0.3 | OK — initial grep miss was my error |
| `vlucas/phpdotenv` | require | `^5.6` | **y** | 1 file | v5.7.0 | OK |
| `aws/aws-sdk-php` | dev | `^3.395` | **y** | 1 file | 3.395.6 | OK |
| `chillerlan/php-qrcode` | dev | `^6.0` | **y** | `src/Core/Support/TerminalQr.php:7-9` | 6.0.1 | see **F6** |
| `predis/predis` | dev + suggest | `^3.6` | **y** | 1 src, 2 tests | v3.6.0 | OK |
| `mockery/mockery` | dev | `^1.6` | n (1 test file) | `tests/` only | 1.6.15 | OK |
| `phpstan/phpstan` | dev | `^1.10 \|\| ^2.0` | tool | — | 2.2.14 | see **F1** (spans a major) |
| `phpunit/phpunit` | dev | `^12.0` | tool | — | 12.5.35 | OK |
| `orchestra/testbench` | dev | `^10.0 \|\| ^11.0` | tool | — | v11.2.0 | OK |
| `laravel/pint` | dev | `^1.13` | tool | — | v1.32.1 | OK |
| `nunomaduro/collision` | dev | `^8.0` | **n** | 0 refs | v8.9.5 | Plugin, not class-referenced — **not a finding** |
| `spatie/laravel-ignition` | dev | `^2.4` | **n** | 0 refs | 2.12.0 | Config-driven handler — **not a finding** |
| `fakerphp/faker` | dev | `^1.23` | **n** | 0 refs | v1.24.1 | see **F7** |
| `ext-amqp` | **suggest** | `*` | guarded | `src/Teleframe/Store/Queue/AmqpExtension.php:87` → `class_exists(\AMQPConnection::class)`; throws `RuntimeException` at construction | not installed | **Guard is correct** |
| `predis/predis` | **suggest** | — | guarded | `src/Laravel/SupervisorServiceProvider.php:92` → `class_exists(LaravelRedisAdapter::class)` | v3.6.0 | Guard present |

**Constraint conformance:** all 17 declared packages are installed and every installed version satisfies its declared range. **Zero violations.** 166 packages installed in `vendor/`.

**Hand-rolled vs. library:** `src/Teleframe/Bus` is a hand-rolled Redis-stream bus, and **no** broker/queue package is required alongside it — `predis/predis` is a *driver*, and `ext-amqp` is suggested (not required). `laravel/framework` provides the queue *abstraction* but no broker is imposed. **No finding.**

---

# TABLE 2 — PHPUnit env-gated suites

`phpunit.xml.dist` has **no `<php>`, `<env>`, or `<server>` block at all** (verified: only match on `TELEFRAME_` is inside a comment at line 40). All gating is done inside test code via `getenv()` + `markTestSkipped()`.

| Flag | Set by CI? | Evidence | Tests that actually run |
|---|---|---|---|
| `TELEFRAME_PG` + `_HOST/_PORT/_DATABASE/_USER/_PASSWORD` | **y** | `.github/workflows/db-tracks.yml:194-199`; run at `:416` `vendor/bin/phpunit tests/Pg` | **4 test files, 11 tests** on `postgres:17` |
| `TELEFRAME_MYSQL` + `_HOST/_PORT/_DATABASE/_USER/_PASSWORD` | **y** | `.github/workflows/db-tracks.yml:552-557`; run at `:729` `vendor/bin/phpunit tests/MySql` | **16 test files, 60 tests / 2090 assertions** on `mysql:8.4` |
| `TELEFRAME_MYSQL_SKIP` | n (default `0`) | `tests/Concerns/RunsMysqlMigrations.php:149` | Runs (default-off) |
| `TELEFRAME_LIVE_AMQP` | **n** | `tests/Store/Queue/AmqpUploadQueueTest.php:91` `markTestSkipped('live RabbitMQ gate: set TELEFRAME_LIVE_AMQP=1')` | **Skipped in CI** — live opt-in, by design |
| `TELEFRAME_WARM` | **n** — but **gates nothing** | `.gitlab-ci.yml:389` only; **zero** refs in `tests/` or `src/` | **n/a — dead flag** |

**No suite is silently dead.** Both DB tracks have real service containers and dedicated jobs. This is the "suite that never runs and reports green" case **checked and refuted** — with one exception, `TELEFRAME_LIVE_AMQP`, which is an intentional live-infrastructure opt-in.

**Shard partition:** `ci/phpunit-shards.json` is **tracked** (`git ls-files` returns it) and **not** gitignored. It declares 8 shards; I parsed it and found **172 entries, 172 unique, zero duplicates**. I ran the repo's own verifier, which uses PHPUnit's real collector rather than a hand-rolled glob:

```
$ php bin/verify-shard-partition.php
SHARD PARTITION OK — every collected test is run by exactly one shard
  shard-1 188 · shard-2 221 · shard-3 1062 · shard-4 269
  shard-5 820 · shard-6 251 · shard-7 1207 · shard-8 499
EXIT=0
```
`tests/Pg` and `tests/MySql` are correctly in `owned_elsewhere`, not in any shard (verified directly against the `shards` key).

**Testsuite coverage:** all **37** directories under `tests/` are registered; **zero** unregistered directories.

---

# RULES OUT

1. **`level:` missing from phpstan.neon.dist** — **FALSE.** `phpstan.neon.dist:5` is `level: 5`, in the config file. `composer.json:87` is `phpstan.phar analyse -c phpstan.neon.dist`, which passes the same file. A bare `vendor/bin/phpstan analyse` auto-discovers `phpstan.neon.dist`. **No divergence.**
2. **`composer stan` broken — `phpstan.phar` does not exist** — **FALSE.** It exists at `vendor/bin/phpstan.phar`; Composer puts `vendor/bin` on `PATH` for scripts. Verified. I nearly reported this; `which phpstan.phar` failing was a red herring.
3. **`preg_*` ban is only a comment, or the `allowIn` globs only match one level deep** — **FALSE on both counts.** It is a real `disallowedFunctionCalls` directive (`phpstan.neon.dist:14-21`). For depth, I read `vendor/spaze/phpstan-disallowed-calls/src/File/FilePath.php:26-29`: `fnmatch(..., FNM_NOESCAPE)` — **no `FNM_PATHNAME`**, so `*` matches `/` and `src/Laravel/*` covers arbitrary nesting. Empirically:0 files with `preg_*` in `src/Core`, `src/Bot`, `src/Teleframe`; the only two offenders repo-wide are `src/Schema/Mirror/MirrorFactWriter.php` and `src/Laravel/Models/TfIngestClue.php`, both correctly inside `allowIn`. **The zero-regex rule is genuinely enforced.**
4. **Tests under `tests/Schema/Support` never run** — **FALSE.** That directory holds only `EncodableArgs.php` and `EncodableBoundary.php`; zero `*Test.php`. PHPUnit's collector finds no tests there, so its absence from the shard list is correct.
5. **A test directory missing from `phpunit.xml.dist`** (the class of bug the config's own comment at lines 106-115 warns about) — **FALSE.** All 37 directories registered; `tests/Support` has 0 direct test files but is correctly registered anyway.
6. **`ext-amqp` suggested but hard-required without a guard — packaging bug** — **FALSE.** `src/Teleframe/Store/Queue/AmqpExtension.php:87` performs `class_exists(\AMQPConnection::class)` detection; `AmqpUploadQueue.php:17-19` and `AmqpNotificationQueue.php:43` both document a throw at construction. The `suggest` text at `composer.json:63` is **accurate**: "Without it those two drivers refuse to arm."
7. **`reportUnmatchedIgnoredErrors: false` globally** — **FALSE.** Only the scoped per-entry form appears (`phpstan.neon.dist:28`); the global setting is absent, so all other ignores remain strict. See F5 for the narrow residual.
8. **A queue/broker package required alongside the hand-rolled Bus** — **FALSE.** None is required.
9. **`.gitattributes` `export-ignore`-ing something a consumer needs** — **FALSE.** Zero `export-ignore` directives in 104 lines.
10. **Junk tracked** — **FALSE.** `a.txt` and `f.txt` are both untracked (`git ls-files` empty) **and** not gitignored. They are local scratch, and they will not be committed by accident by `git add -A`... *correction to my own refutation:* they **will** be swept in by `git add -A` precisely **because** they are untracked and unignored. Not a config defect, but worth removing from the working tree.
11. **`.gitignore` excluding something CI needs** — **FALSE for gates.** `bootstrap/cache/` (line 19) is generated by testbench at runtime; `ci/` is tracked and unignored; `composer.lock` is the sole harmful exclusion (F1).
