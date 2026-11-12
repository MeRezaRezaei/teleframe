READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing it concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. NEVER trigger CI. You are strictly READ-ONLY. Use only read/grep/glob and non-mutating bash.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40 secs. Exit 124 is a named failure you report.
- Do NOT run the full test suite, `composer verify`, or `composer install`.

YOUR SLICE: the CI description files only — .gitlab-ci.yml, .github/ (workflows/*.yml, ISSUE_TEMPLATE/*, pull_request_template.md, SUPPORT.md), and ci/ (phpunit-shards.json, shard-timings.md, shard-timings-raw.tsv). You may read composer.json, bin/, src/, tests/, phpunit.xml.dist, README.md, AGENTS.md, llms.txt ONLY to VERIFY a CI claim. Do NOT report defects in those other files — only defects where a CI file makes a claim that is false.

ALREADY-CONFIRMED — do NOT re-report: `--poll-only` on teleframe:daemon being inert.

WHAT TO HUNT (the defect class: a doc promising a guarantee the code does not provide):
1. Every job in .gitlab-ci.yml and every job in each .github/workflows/*.yml: verify the job NAME matches what other docs (README.md, AGENTS.md, llms.txt) call it, and that every command/script it RUNS actually exists as a file/script/target. Concretely:
   - `composer <script>` names referenced in CI must exist in composer.json's `scripts` section (read composer.json).
   - `php bin/<file>.php`, `bin/<file>`, `vendor/bin/<tool>` paths referenced must exist on disk (glob/ls them).
   - Any file a workflow references (e.g. ci/phpunit-shards.json) must exist and parse; and the shard list it defines must be complete/disjoint if the workflow claims so.
2. COVERAGE CLAIMS: does what each CI file actually RUN match what it claims to cover? Specifically check:
   - .github/workflows/verify-php.yml: does it run phpstan? smoke? the credential guard? or only phpunit? A comment or job name that claims to cover a gate it does not run is a finding.
   - .github/workflows/security.yml: it says it runs the credential guard — verify the exact command and that it is not gated behind a condition that makes it a no-op.
   - .github/workflows/regen-gates.yml: verify `php bin/regenerate` and the idempotence comparison it claims to perform.
   - .github/workflows/db-tracks.yml: verify `tests/Pg` and `tests/MySql` directories exist, the service images/versions match what is claimed (postgres:17, mysql:8.4), and the env flags (TELEFRAME_PG=1 / TELEFRAME_MYSQL=1) match what the tests actually require (grep tests/ for those env names).
   - CRITICAL CHECK: AGENTS.md's "Gates" section makes claims about what CI runs. Cross-check every such claim against what these files actually run. Report any gate AGENTS.md says runs in CI that no workflow runs. (Note: AGENTS.md may already admit some gates are not invoked by any workflow — do not report a gate as missing if AGENTS.md already says so; instead check whether the admission is itself accurate.)
3. COMMENTS AS CLAIMS: these files are heavily commented. A comment asserting "this is the single source of truth", "this gate is the only one", "measured N seconds", "CI is green here", "runs on every push" is a claim. Verify the mechanically checkable ones and report false ones.
4. STALE COUNTS AND NAMES: shard counts in ci/phpunit-shards.json vs how many testsuites/shards the workflow actually runs; job names; PHP versions in the matrix vs composer.json's php constraint; postgres/mysql versions vs what the docs claim.

METHOD — precision is the whole value of this lane; a false accusation is costly:
For each finding you MUST have: (a) exact file:line with the quoted claim, (b) exact contradicting file:line with the quote (or the absent thing, proven by a listing), (c) why a reader is harmed, (d) confidence plus an honest note on how someone might refute it.
If you cannot quote BOTH sides, DO NOT REPORT IT.

These YAML files are large (45KB gitlab, workflows have huge comments). Read them fully in chunks, but use grep first to find job names, `run:`, `composer `, `php `, `script:` and `stage:` lines, then read the surrounding context.

RETURN: numbered findings each with severity (critical/major/minor) and every quoted line, then a table of stale counts/names, then a "RULES OUT" list of claims you checked and found TRUE with the line that proves them.

I'll start by mapping the CI surface, then read each file fully.

Significant. Let me verify the line references into `.gitlab-ci.yml` precisely.

db-tracks looks clean. Now the regen-gates and the shard-rollup / partition claims.

Now let me verify the cross-reference claims precisely and the AGENTS.md Gates claims.

Now let me nail down the `.gitlab-ci.yml` line-reference drift precisely — this looks like the biggest finding class.

Major finding cluster in `.github/`. Let me verify each precisely.

I have enough verified evidence. Compiling the report.

---

# CI-Description Bug Hunt — teleframe (`.gitlab-ci.yml`, `.github/`, `ci/`)

**Scope:** 6 CI-description files. **Method:** every finding below has both sides quoted. ~25 other agents editing concurrently; nothing was modified.

---

## FINDINGS

### 1. CRITICAL — `pull_request_template.md` checklist names a composer script that does not exist

**(a) Claim — `.github/pull_request_template.md:11-12`:**
```
- [ ] Tests added / updated and all tests passing (`composer test`)
- [ ] Static analysis passes (`composer analyse`)
```

**(b) Contradiction — `composer.json` `scripts` section (read in full):**
```
[test] = "phpunit"     [stan] = "phpstan.phar analyse -c phpstan.neon.dist"
[smoke]= "php bin\/standalone-smoke.php"     [guard] = "@php bin\/scan-credentials.php"
[reap]  = "@php bin\/reap-orphan-tests.php"  [verify] = ["@guard","@test","@stan","@smoke"]
[warm]  = "@php bin\/warm-live-host.php"     [e2e]    = "@php bin\/test-e2e.php"
```
`analyse` is absent. The static-analysis script is named **`stan`** — and it *is* the command whose text contains the word "analyse", which is exactly how this name got mistaken.

**(c) Why a reader is harmed:** this is the one file every contributor is guaranteed to open before opening a PR. The static-analysis box cannot be satisfied by the command it names. Either the author invents the right command, or they tick a box for a check that never ran. A required checklist item that is mechanically unsatisfiable trains people to tick boxes without running them.

**(d) Confidence:** very high. **Refutation:** none available — the scripts map is exhaustive and printed from the file.

---

### 2. MAJOR — `SUPPORT.md` documents a binary, a package name, a repo URL and a PHP version that are all stale

**(a) Claims — `.github/SUPPORT.md:5, 9, 10, 20`:**
```
5:  - **Bugs and feature requests** — [open a GitHub issue](https://github.com/MeRezaRezaei/teleproto/issues).
9:  - **Documentation** — start with the [README](https://github.com/MeRezaRezaei/teleproto#readme) ...
10: - **Live connectivity check** — run `vendor/bin/teleproto doctor` (no Telegram account needed) ...
20: Requires PHP 8.2+. Supported PHP versions track the CI matrix (currently 8.2, 8.3, 8.4).
```

**(b) Contradictions, four of them:**

| Claim | Reality | Proof |
|---|---|---|
| `MeRezaRezaei/teleproto` (repo, ×2) | `merezarezaei/teleframe` | `composer.json` → `name=merezarezaei/teleframe`; `README.md:3` → `# Teleframe ⚡` |
| `vendor/bin/teleproto doctor` | no such binary; the real command is `php artisan teleframe:doctor` | `ls vendor/bin/` = canvas, carbon, jp.php, patch-type-declarations, php-parse, phpstan, phpstan.phar, phpunit, pint, psysh, rr, testbench, var-dump-server, yaml-lint — **no teleproto/teleframe**. `README.md:69` → `` `php artisan teleframe:doctor` ``. `src/Laravel/Console/DoctorCommand.php` exists. |
| "Requires PHP 8.2+" | `^8.3` | `composer.json` → `require.php = ^8.3` |
| "CI matrix (currently 8.2, 8.3, 8.4)" | CI matrix is 8.3/8.4 only | `.github/workflows/verify-php.yml:107-109` → `matrix: php: ['8.3', '8.4']` |

**(c) Why a reader is harmed:** SUPPORT.md is the file a stuck user is routed to. The two repo links point at a repository name that does not exist, so "open an issue" and "start with the README" both 404. The connectivity command is the single most-reached instruction on the page and it cannot run — `vendor/bin/teleproto` is not installed by this package at all. Worse, line 20 is a *false meta-claim*: it says the supported versions "track the CI matrix" and then misstates the matrix. A reader who trusts it will file PHP 8.2 bugs against a package that declares `"php": "^8.3"` and whose CI has never run 8.2.

**(d) Confidence:** very high on all four. **Refutation:** a rename could in principle be pending-and-unstaged; but `git log --oneline -S"teleproto" -- composer.json` shows the rename landed (`1865abb5 build: finalize unified teleframe tooling and complete brand rename fallout`), and `.github/` was last touched by `ddbdef18`, *after* that. These files were not renamed because they were never on the list.

---

### 3. MAJOR — the issue templates still speak the old brand, and one hands out a non-existent class as a copy-paste starting point

**(a) Claims:**
```
.github/ISSUE_TEMPLATE/bug_report.yml:2   description: Report a reproducible bug in Teleproto
.github/ISSUE_TEMPLATE/bug_report.yml:25          use MeRezaRezaei\Teleproto\Facades\TP;
.github/ISSUE_TEMPLATE/feature_request.yml:2  description: Propose a new feature, method mapping, or protocol improvement
.github/ISSUE_TEMPLATE/feature_request.yml:8      ...a specific Telegram feature supported in Teleproto?...
.github/ISSUE_TEMPLATE/bug_report.yml:36-39 options: [PHP 8.2, PHP 8.3, PHP 8.4]
```

**(b) Contradiction:**
```
src/Teleframe/Teleframe.php:48   final class Teleframe
namespace MeRezaRezaei\Teleframe        (both faces: Teleframe.php and Teleclient.php)
$ grep -rl "Teleproto" src/   →  (no output — the string does not exist in src/)
composer.json → "php": "^8.3"
```

**(c) Why a reader is harmed:** `use MeRezaRezaei\Teleproto\Facades\TP;` sits in a `placeholder:` block, i.e. GitHub renders it as the thing to copy. It is a namespace that does not exist and a class `TP` that does not exist — so the "minimal code snippet" every bug report is instructed to provide starts with a fatal. Every incoming bug report carries an unrunnable snippet that a maintainer must mentally rewrite before reproducing. The `PHP 8.2` dropdown option invites reports for a version the package refuses to install on.

**(d) Confidence:** very high. **Refutation:** if `TP` were a registered *alias*, the namespace would still be wrong — but I checked `src/` for the string `Teleproto` and there is zero occurrence, so no alias exists either.

---

### 4. MAJOR — AGENTS.md's own admission about the regeneration gate is itself inaccurate

**(a) Claim — `AGENTS.md:79-82`:**
```
`composer verify` is the
local shorthand for credential guard + suite + phpstan + smoke; CI invokes
those parts as separate steps. The regeneration idempotence gate below is not
currently invoked by any workflow — run it locally.
```

**(b) Contradiction — the gate is wired to `on: push` and executes it:**

`.github/workflows/regen-gates.yml:107-110`
```yaml
on:
  push:
  pull_request:
  workflow_dispatch:
```
`.github/workflows/regen-gates.yml:140-141`
```yaml
  regen-idempotence:
    name: regen-idempotence (two temp runs byte-identical + drift)
```
`.github/workflows/regen-gates.yml:343-357`
```yaml
      - name: Regenerate twice into two temp trees (/tmp/regen-a, /tmp/regen-b)
        run: |
          set -euo pipefail
          rm -rf /tmp/regen-a /tmp/regen-b
          php bin/regenerate --out=/tmp/regen-a
          php bin/regenerate --out=/tmp/regen-b
      - name: The two temp runs must be byte-identical
        run: diff -r /tmp/regen-a/src/Schema/Generated /tmp/regen-b/src/Schema/Generated
```
`grep -n "^\s*if:" .github/workflows/regen-gates.yml` → **no matches**. There is no condition and no `when: never`.

**(c) Why a reader is harmed:** AGENTS.md is the file an agent reads before touching this repo, and it names the regeneration gate as local-only. The direct consequence is a lane that reads AGENTS.md, assumes regeneration drift can only be caught by hand, and therefore either skips the check or re-runs a30-minute CI job locally to get an answer CI already produces on every push. The admission is worse than a stale omission: it is an accurate-looking negative that suppresses a live gate. (This is exactly the case the brief asked me to check — *"check whether the admission is itself accurate."* It is not.)

**(d) Confidence:** very high. **Refutation:** only if `regen-gates.yml` were itself not registered — it is on `push` with a bare `push:` mapping and no `paths:`/`branches:` filter, and GitHub Actions requires no further registration. Note the gate is a *stronger* form than AGENTS.md's local command: it also diffs against the committed tree (line 384) and runs `tests/Schema tests/DataCore` (line 510).

---

### 5. MAJOR — AGENTS.md says the sharded PHPUnit suite runs on PHP 8.3 and 8.4; **no test executes on 8.3 anywhere in CI**

**(a) Claim — `AGENTS.md:76-78`:**
```
GitHub Actions runs the credential guard, phpstan, the
standalone smoke and the sharded PHPUnit suite on PHP 8.3 and 8.4, and runs
`vendor/bin/phpunit tests/Pg` and `vendor/bin/phpunit tests/MySql` on PHP 8.4
```

**(b) Contradiction — the sharded suite has no PHP dimension:**

`.github/workflows/verify-php.yml:399-409` (the `verify-shards` matrix — shard names only):
```yaml
      matrix:
        shard:
          - shard-1
          ...
          - shard-8
```
`.github/workflows/verify-php.yml:423-424`:
```yaml
    container:
      image: php:8.4-cli
```
`.github/workflows/verify-php.yml:515` — the only PHPUnit invocation in the file:
```yaml
          php bin/run-phpunit-shard.php "${{ matrix.shard }}"
```
`.github/workflows/verify-php.yml:306-314` — what the 8.3 leg actually runs:
```yaml
      - name: composer validate + install + guard + stan + smoke (one retry)
        run: |
          run_verify() {
            composer validate --strict --no-check-publish &&
            composer install --no-interaction --prefer-dist &&
            composer guard &&
            composer stan &&
            composer smoke
```
No `phpunit` in it. `db-tracks.yml` and `regen-gates.yml` are both `php:8.4-cli` (`db-tracks.yml:164,503`; `regen-gates.yml:151,560`).

**(c) Why a reader is harmed:** the sentence asserts 8.3/8.4 test coverage that does not exist. Every PHP-version regression that only manifests on 8.3 — and8.3 is the *lower* constraint bound, `^8.3`, so it is the version the package most promises to support — ships green. The lockfile of `guard`+`stan`+`smoke` on 8.3 is static analysis, not execution; phpstan does not catch a fatal-error or a return-type divergence that only 8.3 hits. Anyone reasoning about "is 8.3 covered?" from AGENTS.md reaches the wrong answer.

**(d) Confidence:** high. **Refutation, honestly stated:** the sentence is grammatically compressible as *"runs [guard, phpstan, smoke on 8.3 and 8.4], and [the suite on 8.4]"*, and `verify-php.yml:86-95` does document that "the phpunit half of `composer verify` now lives in `verify-shards`". But the words "on PHP 8.3 and 8.4" are attached to "the sharded PHPUnit suite" in the same clause, and the whole point of the sentence is to enumerate what CI covers per version. Under the charitable reading the sentence should say so. I rate this a real defect, but it is the one finding here a reasonable editor could defend as ambiguity rather than falsehood.

---

### 6. MAJOR — every `.gitlab-ci.yml:NNN` cross-reference in all four workflows is dead; the "record of what used to run here" no longer exists

This is the largest finding. Commit `ddbdef18` ("ci: move CI/CD to GitHub Actions; GitLab becomes the private/public split") rewrote `.gitlab-ci.yml` from **1272 → 754 lines,789 deletions**, removing `credential-guard`, `verify:8.3`, `verify:8.4`, `verify-shards`, `verify-shard-rollup`, `regen-idempotence`, `host-install`, `pg-tests`, `mysql-tests`, `mirror-github` and the `.php-setup` anchor. The workflows were written against the old file and were not updated.

**(a) The umbrella claim — repeated verbatim in all four workflow headers**, e.g. `.github/workflows/verify-php.yml:7-8`:
```
# REPLACES THESE RANGES OF .gitlab-ci.yml (the file stays, because GitLab is
# demoted to exactly one job — private/public separation, D-035 — so it is still
# the record of what used to run here):
```
(identical wording at `db-tracks.yml:9-10` and `regen-gates.yml:15-16`)

**(b) Contradiction — `.gitlab-ci.yml` is now 754 lines with five jobs:**
```
94:stages:   207:publish-public:   358:warm-live-host:   461:.opencode-agent:
513:opencode-read:   556:opencode-write:   651:opencode-verify:
94:  stages:
95- - publish
96-  - live
$ git show 85a3b073:.gitlab-ci.yml | grep -nE '^[a-zA-Z_.][a-zA-Z0-9_.-]*:'
172:credential-guard:  222:verify:8.3:  245:verify:8.4:  291:verify-shards:
378:verify-shard-rollup:  403:regen-idempotence:  443:host-install:
465:pg-tests:  578:mysql-tests:  1169:mirror-github:
```

**Concrete broken pointers, both sides quoted:**

| Workflow quote | Claims about | What is actually there now |
|---|---|---|
| `verify-php.yml:16` `.gitlab-ci.yml:222-257  verify:8.3 / verify:8.4` | the PHP matrix | `.gitlab-ci.yml:221-224` = `resource_group: teleframe-publish-public` / `rules:` of **publish-public** |
| `verify-php.yml:17` `.gitlab-ci.yml:259-402  verify-shards + verify-shard-rollup` | the shard jobs | `.gitlab-ci.yml:259-262` = `echo "=== TELEFRAME: PRIVATE -> PUBLIC SPLIT ==="` |
| `security.yml:31-32` `.gitlab-ci.yml:172-221  credential-guard (stage guard)` | the credential-guard job | `.gitlab-ci.yml:171-172` = `# PUBLISH-PUBLIC — the one job the operator kept GitLab for.` |
| `security.yml:106` `…(.gitlab-ci.yml:1157)` | the credential-guard header quote | file is **754 lines**. Line 1157 does not exist. |
| `db-tracks.yml:16-17` `.gitlab-ci.yml:472-539 pg-tests` / `:585-717 mysql-tests` | the DB jobs | `.gitlab-ci.yml:472-480` = opencode-agent `before_script`; `:585-592` = opencode-write `warm-decision` commit block |
| `db-tracks.yml:18` `.gitlab-ci.yml:138-157 the composer cache: block` | the cache block | `.gitlab-ci.yml:138-139` = `key:` / `files:` (the cache block now ends at 149) |
| `regen-gates.yml:141` `timeout: 30m (.gitlab-ci.yml:413)` | regen's budget | `.gitlab-ci.yml:413` = `#     command -v jq  -> FATAL jq missing -> exit 1` |
| `db-tracks.yml:156` `timeout: 30m (.gitlab-ci.yml:476)` | pg's budget | `.gitlab-ci.yml:476` = `    #     command -v jq  -> FATAL jq missing -> exit 1` |
| `db-tracks.yml:489` `timeout: 30m (.gitlab-ci.yml:589)` | mysql's budget | `.gitlab-ci.yml:589` = `              .warm-ledger.json` |

**And two content claims, not just pointers — `verify-php.yml:11-13`:**
```
#   .gitlab-ci.yml:1-175    header comments · stages · GIT_DEPTH: 0 ·
#                          COMPOSER_PROCESS_TIMEOUT · the .php-setup anchor ·
#                          the composer cache block · `default: interruptible`
```
There is no `.php-setup` anchor and no global `COMPOSER_PROCESS_TIMEOUT` in the file any more. `.gitlab-ci.yml` says so itself, twice:
```
:67   #   * `.php-setup` was a shared anchor for the eight cold jobs; nothing survives
:118  # COMPOSER_PROCESS_TIMEOUT: "3600" is GONE. Its only consumers were the verify
:119  # jobs' `composer verify`, which are on GitHub Actions now, and
```
Current state: `grep -n "php-setup\|COMPOSER_PROCESS_TIMEOUT" .gitlab-ci.yml` → only 4 hits, all comments, plus `385: COMPOSER_PROCESS_TIMEOUT: "1800"` scoped to `warm-live-host`.

**(c) Why a reader is harmed:** this is the intended audit trail for the port. These headers exist so a reader can diff the Actions job against the job it replaced and see whether anything was dropped in translation. Every one of those diffs is now impossible to perform — following `.gitlab-ci.yml:222-257` to check the `verify:8.3` budget lands on an unrelated job's `resource_group`, and a reader has no way to know they have been misdirected, because a line *is* there. It is worse than a broken link: it is a plausible-looking citation. The two content claims compound it — a reader auditing the PHP-setup block concludes "the anchor existed, the port inlined it faithfully," when in fact the port was compared against a file that no longer described the anchor. Practically: any future "we removed something during the port" audit, and any edit that says "restore the GitLab gate to compare", is blocked.

**(d) Confidence:** very high — the deletions are in git history with a stat, and every line above was read from both files. **Refutation, honestly stated:** one could argue the citations are "historical pointers" to the pre-`ddbdef18` revision. That defence does not survive the files' own wording — they say "it is still the record of what used to run here," i.e. they assert the *current* file is that record — and `security.yml:106`'s `:1157` is out of range for the current file entirely. If the intent is historical, the correct form is a commit sha (`85a3b073:.gitlab-ci.yml:222`), and none of them use one.

---

### 7. MINOR — `ci/shard-timings.md` calls shard-1 "the one file"; the shard has two paths

**(a) Claims — `ci/shard-timings.md:103-106`:**
```
`tests/Ingest/EveryClassifiedEndpointIngestsTest.php` — **1213s across 177
data-provider cases** — is 18% of the whole measured suite on its own. It is the
whole of `shard-1`, and no directory- or file-level boundary can split it
further, because a file is the smallest unit a path-based partition has.
```
and `ci/shard-timings.md:130`:
```
| **worst shard** | **1213** (`shard-1`, the one file) |
```

**(b) Contradiction — `ci/phpunit-shards.json`, `shards[0]`:**
```json
{ "name": "shard-1",
  "paths": [ "tests/Ingest/EveryClassifiedEndpointIngestsTest.php",
             "tests/Schema/AccountScopeFailOpenProofTest.php" ] }
```
Both files exist (`test -f` on each → EXISTS). The second path appears in neither the "heaviest files" table (`shard-timings.md:110-118`) nor anywhere in `shard-timings.md`.

**(c) Why a reader is harmed:** this paragraph is the load-bearing justification for the whole budget: it is why `verify-shards` gets `timeout-minutes: 45` and why the retry was dropped (`verify-php.yml:500-510`). The argument is "no boundary can split this file, so it sets the floor honestly." A reader who checks it against the shard file finds the floor is not one file but a file plus an unlisted Schema test — and that the1213s attributed to shard-1 is therefore an *under*-count of what that shard runs. The direction of the error is conservative for the budget, but it means the document that is supposed to be "the authority on why the boundaries are where they are" (`shard-timings.md:199-200`) does not describe the boundaries.

**(d) Confidence:** high. **Refutation:** a later commit could have added the second path without refreshing the prose; `git log` on `ci/` would show it. I checked the current files only, which is what the brief asks. Either way the two files disagree *now*.

---

### 8. MINOR — `ci/shard-timings.md`'s Pg timing contradicts the raw measurement file in the same directory

**(a) Claim — `ci/shard-timings.md:87-88`:**
```
- without `TELEFRAME_PG`, the whole `Pg` suite runs **11 tests, 0 assertions, 11
  errors** in 5s;
```

**(b) Contradiction — `ci/shard-timings-raw.tsv:24`:**
```
Pg	12.520492591	2
```
The raw file's own header says it is the measured output (`# Raw per-area measurement output. name<TAB>seconds<TAB>exit`) and it carries `Pg`, so this is the repository's only recorded measurement of that track: **12.52s**, not 5s.

**(c) Why a reader is harmed:** this line is one of the two justifications for excluding `tests/Pg` from sharding (the other being the 60-test MySQL figure), and that justification is enforced mechanically — `bin/verify-shard-partition.php` treats `tests/Pg` as `owned_elsewhere` and checks the owning job still runs it. A reader validating the exclusion against the raw file finds the cited number is not the measured one, and has to decide whether the *test/assertion* counts (11/0/11) are equally unverified. Two files three lines apart in the same directory disagreeing on a number that gates a partition decision is exactly the drift this doc exists to prevent.

**(d) Confidence:** high. **Refutation:** the 5s could be a *separate*, later measurement not recorded in the TSV — the md does describe "the measurements that had to be VOIDED and re-taken" as a theme, so a re-run is plausible. But a re-taken measurement that is *not* in the file labelled "Raw … measurement output" is itself the defect; the honest fix is to record it.

---

### 9. MINOR — `ci/shard-timings.md`'s headline total does not equal the sum of its own raw file

**(a) Claim — `ci/shard-timings.md:122`:**
```
**6646s** of measured test time across the sharded files. Packed into 8 shards by
```
and `ci/shard-timings.md:128`: `| total measured | 6646 |`, with `:129 mean per shard | 831 |` (= 6646/8, internally consistent).

**(b) Contradiction — summing `ci/shard-timings-raw.tsv` (35 data rows):**
```
sum of ALL rows            = 6468.4
sum excluding Pg           = 6455.9      <- Pg is NOT sharded (md:83-85), so this is the sharded total
claimed                    = 6646
delta                      =  190.1  (~2.9%)
```
Every per-area figure in `shard-timings.md:64-81` matches its TSV row (Ingest 2201/2201.0, Schema 1758/1758.5, Console 689/689.2, Mirror 440/440.4, Bus 364/364.4, Handler 337/336.5, Laravel 202/201.9, Credentials 111/110.5, Backup 74/74.2, Core 68/68.0, New 57/57.3, Backfill 51/51.0, Store 44/44.4, Passport 24/24.5, BotMap 9/9.2, Config 5/4.8) — so the discrepancy is in the **total**, not the rows.

**(c) Why a reader is harmed:** `worst ÷ mean | 1.46x` (`:132`) is the headline balance figure, and it is derived from this total. A reader who adds the table — the natural way to check a total — gets 6456, not 6646, and cannot reproduce1.46×. The document states at `:3-5` that "**Every boundary in `ci/phpunit-shards.json` comes from this table**"; if the total of the table is wrong, the reader's trust in the boundaries derived from it is misplaced, even though the boundaries themselves may well be correct.

**(d) Confidence:** medium-high — the arithmetic is mechanical and exact, but I cannot determine the *cause*. **Refutation, stated plainly:** the packer is documented (`:21-23`) to cut boundaries from *per-test times inside the JUnit reports*, which need not sum to the per-area wall times — so6646 may be a legitimately different quantity. If so, the fix is to say so, because as written the sentence presents it as the same measurement. I am reporting the internal inconsistency, not asserting the total is wrong.

---

## STALE COUNTS AND NAMES

| # | Quantity | Claimed at | Actual | Status |
|---|---|---|---|---|
| 1 | `.gitlab-ci.yml` length | workflows cite lines up to **1157** | **754** lines | stale — `security.yml:106` is out of range |
| 2 | Jobs in `.gitlab-ci.yml` | 10 named ranges across the 4 workflows (`credential-guard`, `verify:8.3/8.4`, `verify-shards`, `verify-shard-rollup`, `regen-idempotence`, `host-install`, `pg-tests`, `mysql-tests`, `mirror-github`, `.php-setup`) | 5 (`publish-public`, `warm-live-host`, `.opencode-agent`, `opencode-read`, `opencode-write`, `opencode-verify`) | stale |
| 3 | `stages:` | `db-tracks.yml:12` "stages (guard/verify/regen/host-install/pg/mysql)" | `publish`, `live` | stale |
| 4 | Shard count | `ci/phpunit-shards.json` = 8; `verify-php.yml:402-409` = 8 legs | 8 = 8 | ✅ current |
| 5 | Shard-1 size | `shard-timings.md:105` "the whole of shard-1", `:130` "the one file" | 2 paths | stale (F7) |
| 6 | Total measured | `shard-timings.md:128` = 6646 | TSV sums to 6456 | stale by 190s (F9) |
| 7 | Pg wall time | `shard-timings.md:88` = "5s" | `shard-timings-raw.tsv:24` = 12.52 | stale (F8) |
| 8 | PHP matrix | `SUPPORT.md:20` "8.2, 8.3, 8.4" | `verify-php.yml:109` = 8.3, 8.4 | stale |
| 9 | PHP floor | `SUPPORT.md:20` "Requires PHP 8.2+" | `composer.json` `^8.3` | stale |
| 10 | Package name | `SUPPORT.md:5,9` `MeRezaRezaei/teleproto` | `merezarezaei/teleframe` | stale |
| 11 | Brand | issue templates "Teleproto", `Teleproto\Facades\TP` | `MeRezaRezaei\Teleframe`, 0 hits for `Teleproto` in `src/` | stale |
| 12 | Composer scripts | `pull_request_template.md:12` `composer analyse` | 8 scripts; nearest is `stan` | **nonexistent** (F1) |
| 13 | Binary | `SUPPORT.md:10` `vendor/bin/teleproto` | not in `vendor/bin/`; real cmd `php artisan teleframe:doctor` | **nonexistent** |
| 14 | PHPUnit PHP coverage | `AGENTS.md:77` "suite … on PHP 8.3 and 8.4" | 8.4 only (`verify-php.yml:424`) | stale (F5) |
| 15 | Regen gate coverage | `AGENTS.md:81-82` "not invoked by any workflow" | `regen-gates.yml:107,347-357` on `push` | false negative (F4) |

---

## RULES OUT — claims I checked and found TRUE

Each with the line that proves it.

1. **Every `composer <script>` in CI exists.** `guard`→`bin/scan-credentials.php`, `stan`→`phpstan.phar analyse -c phpstan.neon.dist`, `smoke`→`php bin/standalone-smoke.php`, `test`→`phpunit`, `verify`→all four, `warm`, `e2e`, `reap` — all 8 present in `composer.json` `scripts`. `validate`/`install` are built-in composer commands.
2. **Every `php bin/<file>` / `bin/<file>` path referenced by CI exists on disk.** Verified by `ls bin/`: `scan-credentials.php` ✅, `standalone-smoke.php` ✅, `regenerate` (executable) ✅, `check-public-surface.php` ✅, `public-manifest.txt` ✅, `export-public-repo.sh` (executable) ✅, `run-phpunit-shard.php` ✅, `rollup-shard-reports.php` ✅, `verify-shard-partition.php` ✅.
3. **Shard list is disjoint.** Programmatic duplicate check over all 163 shard paths → `DUPLICATES: none`.
4. **Shard count matches matrix.** `ci/phpunit-shards.json` = 8 shards; `verify-php.yml:402-409` lists `shard-1 … shard-8`. Exact.
5. **`ci/phpunit-shards.json` parses** and has the shape `run-phpunit-shard.php` expects (`name`/`paths`, plus `owned_elsewhere` with `paths`/`job`/`why`) — `bin/run-phpunit-shard.php:58-64`.
6. **db-tracks service images match the claim.** `postgres:17` (`db-tracks.yml:166`) and `mysql:8.4` (`db-tracks.yml:505`) — exactly the versions `AGENTS.md:78-79` and `shard-timings.md:84-85` name.
7. **db-tracks env flags match what the tests require.** `TELEFRAME_PG: "1"` (`db-tracks.yml:194`) ↔ `tests/Pg/PgTestCase.php:123` `if (getenv('TELEFRAME_PG') === '1')`; `TELEFRAME_MYSQL: "1"` (`db-tracks.yml:552`) ↔ `tests/MySql/MySqlTestCase.php`.
8. **`tests/Pg` and `tests/MySql` exist** and are real testsuites: `phpunit.xml.dist:34-36` and `:43-45`.
9. **security.yml's credential guard is NOT a no-op.** `security.yml:293-296` runs `php bin/scan-credentials.php` with no flags; `grep -n "^\s*if:" .github/workflows/*.yml` returns matches **only** at `verify-php.yml:540` and `:584`, both `always()`. No gate anywhere is condition-disabled.
10. **security.yml's "measured decision" about extensions is TRUE.** `security.yml:171-175` claims `bin/scan-credentials.php` "has no `require …/vendor/autoload.php`, uses no Normalizer, no `mb_*` and no intl (verified: 0 occurrences of each)". Measured: `grep -c vendor/autoload` = 0, `Normalizer` = 0, `mb_` = 0. Genuinely verified.
11. **verify-php.yml really does run phpstan, the smoke and the guard.** `verify-php.yml:311-313` → `composer guard && composer stan && composer smoke`.
12. **regen-gates really performs the idempotence comparison it claims.** `regen-gates.yml:347-348` two regenerations into `/tmp/regen-a` / `/tmp/regen-b`, `:357` `diff -r … /src/Schema/Generated`. Plus committed-tree drift (`:384`) and `tests/Schema tests/DataCore` (`:510`). (This is what makes F4 a false *admission*, not a false *absence*.)
13. **The composer.lock cache key is honestly disclosed.** `.gitlab-ci.yml:134-139` states "`files:` list resolves to nothing today and GitLab falls back to the static `prefix`". `git ls-files composer.lock` → empty; `.gitignore:5` → `composer.lock`. Each workflow carries the matching admission (`verify-php.yml:272-273`, `db-tracks.yml:329-330`, `regen-gates.yml:296-297`).
14. **The rollup's `merge-multiple: true` is correct and load-bearing as claimed.** `verify-php.yml:677-681` sets it; `bin/rollup-shard-reports.php:54` → `glob($root.'/phpunit-shard-*.xml')`, which would indeed match nothing if reports landed in per-artifact subdirectories.
15. **`owned_elsewhere` is CI-location-agnostic.** `bin/verify-shard-partition.php:439-453` globs `.gitlab-ci.yml` **and** `.github/workflows/*.y{a,}ml`, so `shard-timings.md:96`'s claim that "if `pg-tests` were ever deleted … the partition proof fails" holds under the Actions port too.
16. **`AGENTS.md:79-81`'s `composer verify` split claim is TRUE.** `composer.json` `verify = ["@guard","@test","@stan","@smoke"]`; CI runs them as separate steps (`verify-php.yml:311-313` + `:515`).
17. **`AGENTS.md`'s commands all exist** (`php bin/scan-credentials.php`, `php bin/standalone-smoke.php`, `vendor/bin/phpunit tests/Pg`, `vendor/bin/phpunit tests/MySql`, `php bin/regenerate --out=`) — every target verified present.
18. **`.credential-guard-baseline` exists** (`-rw-r--r-- 2099 bytes`), so `security.yml:375-392`'s diff assertion is guarding a real file.
19. **PHP matrix satisfies the composer constraint.** `verify-php.yml:109` `['8.3','8.4']` ⊇ `composer.json` `^8.3`.
20. **`fail-fast: false` claim is accurate.** `verify-php.yml:406` — the comment at `:394-398` says Actions would otherwise cancel siblings; `fail-fast: false` is set on both matrix jobs (`:106` and `:399`).

---

**Totals: 9 findings** — 1 critical, 4 major, 4 minor — plus 15 stale counts/names and 20 claims ruled out. No files were modified; no gate was run; no CI was triggered.
