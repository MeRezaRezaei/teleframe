You are an L1 agent RE-DISPATCHED. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 sibling lanes are running RIGHT NOW).

CONTEXT: the original lane for this task wedged with NO disk output and was cancelled. Nothing exists yet — you start clean. Decision D-035 is in docs/decisions.md (tail of the file); read it, it is the spec.

GOAL (yours alone): port the regeneration-idempotence and smoke gates from GitLab CI to GitHub Actions, byte-faithfully and comment-faithfully.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/regen-gates.yml   (new)
Sibling lanes own `.github/workflows/verify-php.yml`, `.github/workflows/db-tracks.yml` (BOTH EXIST — read `db-tracks.yml` first, it is the reference implementation for house style, for setup-before-checkout ordering, and for the mechanical shallow-clone assert), `.github/workflows/security.yml`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `bin/*`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, `docs/`. DO NOT create sibling workflow files.

SOURCE OF TRUTH — read before writing:
  .gitlab-ci.yml lines 1-175   (header, stages, GIT_DEPTH: 0, COMPOSER_PROCESS_TIMEOUT, `.php-setup` anchor at 108-129, cache block, `default:`)
  .gitlab-ci.yml lines 403-442 (regen-idempotence)
  .gitlab-ci.yml lines 443-464 (host-install)
  bin/regenerate                 (the regeneration entry point — read its CLI surface, do not guess flags)
  bin/standalone-smoke.php       (exit 0 = every module plain-PHP-constructible)
  composer.json                  (the `verify` script and the scripts it calls)
  phpstan.neon.dist
  AGENTS.md — the "Gates" and "Generated artifacts" sections state what each gate MEANS (note: a sibling lane is rewriting AGENTS.md; read it for meaning, never edit it)
DO NOT take any command from a web tutorial or blog. The GitLab file IS the specification.

REQUIREMENTS:
1. `regen-idempotence`: TWO temp regeneration runs whose outputs must be byte-identical, PLUS the committed-artifact drift check. Reproduce both halves exactly — temp-dir handling, the diff/compare step, and the drift comparison against `src/Schema/Generated/**`, `src/Laravel/Migrations/**`, `src/Schema/schema/**` (every one carries an `@generated` marker and is never hand-edited; drift failure IS the gate). Read `bin/regenerate` to get the real flags.
2. `standalone-smoke` as its own job. Exit 0 means every module is plain-PHP-constructible. Keep that meaning in a comment.
3. The Schema / DataCore suites the regen stage also runs — read what `.gitlab-ci.yml:403-442` actually invokes; do not assume.
4. `.php-setup` (.gitlab-ci.yml:108-129), and it must include `libicu-dev` + `intl` in the apt list and in `docker-php-ext-install` (line 119/128) because `composer.json` requires `ext-intl` — a sibling lane found a workflow that omitted them and every job went red. Keep the failure message that distinguishes a broken RUNNER from a broken package. Keep `apt-get clean && rm -rf /var/lib/apt/lists/*`. Write `memory_limit=1G` into a php `conf.d` ini (image default 128M, suite peaks ~235M).
5. Setup BEFORE checkout — `php:8.4-cli` ships no `git`, and `actions/checkout` without `git` silently falls back to a REST tarball with NO HISTORY. Copy `db-tracks.yml`'s pattern.
6. `fetch-depth: 0` on every checkout, with the reasoning comment: a shallow clone is "a DISABLED GATE, not a speed optimisation" because `bin/scan-credentials.php` scans git HISTORY (pipeline #206 was green with a live Telegram session outside the depth-20 window). Add the same mechanical assert `db-tracks.yml` uses (`git rev-list --count HEAD`, fail below 20).
7. `COMPOSER_PROCESS_TIMEOUT: "3600"` in `env:` with the sizing reasoning. Composer cache: project-namespaced, lockfile-keyed, path `~/.composer/cache/`, NOT keyed on the ref slug, plus `COMPOSER_CACHE_DIR`/`COMPOSER_ALLOW_SUPERUSER` so the cache is real rather than decorative.
8. `timeout-minutes` on every job, sized from the GitLab `timeout:` values and the measured budget — NOT guessed.
9. `host-install` (.gitlab-ci.yml:443-464): it installs the package onto a real HOST, needs the phone's environment, and has a `resource_group` because two runs racing is a real failure mode. It CANNOT move to a public runner. Do NOT invent an Actions equivalent. Put a clearly-marked COMMENTED-OUT section at the end of the file carrying its intent and its resource_group requirement, explicitly labelled a DELIBERATE EXCLUSION and naming where it lives instead. That is a recorded decision, not an omission.

STYLE: header comment naming the replaced `.gitlab-ci.yml` line ranges and stating the GitLab file was the specification. Carry the source's WHY comments across verbatim. Read by a machine and a future agent: literal commands, no vague verbs. Consistent with `db-tracks.yml`.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, the regen pipeline, phpunit, or composer verify — minutes-long work belongs in CI, not a terminal. You MAY run `php -l bin/standalone-smoke.php` and `bash -n` on shell you add. Do NOT `git add`, `git commit`, or `git push`.

VERIFY BEFORE REPORTING (quote the real output of each):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/regen-gates.yml'));print('jobs:',sorted(d['jobs']))"
  timeout -k 5 20 grep -nE "libicu-dev|intl|fetch-depth|COMPOSER_PROCESS_TIMEOUT|memory_limit=1G|regenerate|standalone-smoke|timeout-minutes|host-install" .github/workflows/regen-gates.yml
  timeout -k 5 20 grep -n "steps:" -A2 .github/workflows/regen-gates.yml | head -12

RETURN (concise, no preamble): the file, its job names, one line per requirement 1-9 with the file:line of the evidence, the exact commands each job runs, what `host-install` is and where it now lives, and anything wrong in the GitLab source (line numbers, no fix).

I'll start by reading the sources of truth.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent orchestrator session crashed (upstream 400/503) mid-wave, which killed this lane with 'canceled: parent canceled'. Resume and finish the ORIGINAL task exactly as briefed — same scope, same owned files, do not start over.

Nothing of mine is on disk yet — the lane died before the write. All source reading is done; writing the file now.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent orchestrator session crashed (upstream 400) mid-wave, killing this lane with 'canceled: parent canceled'. regen-gates.yml is on disk at 48129 bytes. Resume and finish the ORIGINAL task as briefed — same scope, same owned file, do not start over.

The file landed. Now running the mandated verification.

**File:** `.github/workflows/regen-gates.yml` (only file touched; nothing staged, committed, or pushed)

**Jobs:** `regen-idempotence`, `standalone-smoke` — `python3 -c "yaml.safe_load..."` → `jobs: ['regen-idempotence', 'standalone-smoke']`

**Requirements**
1. Two temp runs + drift — `:347`/`:348` (`--out=/tmp/regen-a|b`), `:360` `diff -r a b`, `:384` drift vs committed `src/Schema/Generated` with the D-029 fence verbatim. Migrations drift: `:416` `--ship` run + `:430-442` one-way per-file `cmp` loop (labelled ADDED COVERAGE, `:387`). `src/Schema/schema/**`: `:483-499` asserts the regeneration leaves its **input** tree untouched — diffing it against a temp run would be a guaranteed false red, since the engine only writes `src/Schema/Generated` (+`src/Laravel/Migrations` with `--ship`).
2. Smoke as its own job — `:539`; exit-0 meaning ("whole teleframe module surface standalone-constructible, production deps only") at `:521-527`.
3. Suites — `:508` `vendor/bin/phpunit tests/Schema tests/DataCore`, one invocation, as `:435` does.
4. `.php-setup` inlined both jobs — `:208`/`:586` apt with `libicu-dev`, `:218`/`:594` `docker-php-ext-install … intl`, runner-vs-package failure text verbatim, `apt-get clean && rm -rf /var/lib/apt/lists/*`, `memory_limit=1G` at `:223`/`:598`.
5. Setup before checkout — `:196` (job1), `:574` (job 2), same reason as `db-tracks.yml`.
6. `fetch-depth: 0` — `:260`/`:612`; shallow assert `:266-282`/`:617-629` (`git rev-list --count HEAD`, fail `< 20`).
7. `COMPOSER_PROCESS_TIMEOUT: "3600"` — `:171`/`:565` with the shard-sizing rationale; cache `:317-322`/`:637-642` key `teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}`, no ref, plus `COMPOSER_CACHE_DIR`/`COMPOSER_ALLOW_SUPERUSER`.
8. `timeout-minutes` — 30 (`:150`, from `timeout: 30m` at `.gitlab-ci.yml:413`) and 15 (`:559`, derived from the measured 362s envelope of the *entire* `verify:8.3` set at `.gitlab-ci.yml:237-243`, shown at `:543-558`).
9. `host-install` — `:661-724`, a boxed DELIBERATE EXCLUSION naming `.gitlab-ci.yml:437-470` as its home, its two commands, and three reasons it cannot move (phone environment, `interruptible: false` which this file's `concurrency:` would contradict, and `resource_group` having no Actions equivalent).

**Commands** — regen-idempotence: apt/`docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl`/ini/composer installer → `actions/checkout@v4` → shallow assert → `actions/cache@v4` → `composer install --no-interaction --prefer-dist` → `php bin/regenerate --out=/tmp/regen-a` + `--out=/tmp/regen-b` → `diff -r` → drift diff → `php bin/regenerate --out=/tmp/regen-ship --ship` + ship compare + stale-banner scan → `git status --porcelain -- src/Schema/schema` → `vendor/bin/phpunit tests/Schema tests/DataCore`. standalone-smoke: same first five, then `composer smoke`.

**Extra checks:** all 14 `run:` blocks `bash -n` clean (`run-blocks checked: 14, bash -n failures: 0`); `php -l` clean on `bin/standalone-smoke.php` and `bin/regenerate`.

**Wrong in the GitLab source (no fix applied)**
- `.gitlab-ci.yml:417-434` — the drift check covers only `src/Schema/Generated`; `src/Laravel/Migrations/**` is a committed generated tree that only `--ship` writes (`RegenerateCommand.php:19`, `SchemaRegenerator.php:304`) and the job never passes it, so the curated dial can drift while this gate stays green.
- `.gitlab-ci.yml:417` omits `--no-scripts` while `.gitlab-ci.yml:397` (`verify-shards`) passes it — inconsistent between the two install lines.
- `.gitlab-ci.yml:250` and `:264` run `composer smoke` on both matrix legs, paying for the identical sweep twice.
- `SchemaRegenerator.php:283` banner is an em-dash (`GENERATED — do not edit`); my stale-banner check matches `GENERATED` rather than the literal for that reason, noted at `:449-451`.
