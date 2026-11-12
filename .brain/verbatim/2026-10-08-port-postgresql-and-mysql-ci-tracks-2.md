You are an L1 agent re-dispatched after a predecessor lane DIED before writing anything. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 other lanes are running RIGHT NOW).

CONTEXT: a previous lane owned exactly this task and terminated without creating its file. `git ls-files .github/workflows/db-tracks.yml` does NOT exist and nothing about the PostgreSQL/MySQL tracks has been written. Do NOT start by re-researching from zero — a design was already decided and is recorded below. Verify it cheaply, then write the file.

GOAL (you own exactly this, nobody else's): Port the PostgreSQL and MySQL verification tracks from GitLab CI to GitHub Actions, byte-faithfully and comment-faithfully.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/db-tracks.yml   (new)
Sibling lanes own `.github/workflows/verify-php.yml` (already written, do not touch), `.github/workflows/regen-gates.yml`, `.github/workflows/security.yml`, `.gitlab-ci.yml`, `bin/*`, `AGENTS.md`, `README.md`, `HANDOFF.md`, `llms.txt`, `.gitignore`, `.gitattributes`, and everything under `docs/`. DO NOT create sibling workflow files.

DESIGN ALREADY DECIDED BY THE DEAD LANE — use it, change it only with a stated reason:
1. Job container, not `runs-on` with a manual PHP install: use `container: php:8.4-cli` on `runs-on: ubuntu-latest`, which is the faithful port of GitLab's `image: php:8.4-cli` AND gives you `docker-php-ext-install` plus root for apt. Inside a job container, a service is reachable at its service LABEL as the hostname.
2. `actions/checkout` v4 inside a job container works and handles the git `safe.directory` ownership question.
3. Composer cache: `actions/cache`, key namespaced with the project name (`teleframe-...`), path `~/.composer/cache/`, NOT keyed on the ref slug.
4. `timeout-minutes: 30` — GitLab's `timeout: 30m` covers the whole job INCLUDING service startup in both systems, so 30 is the faithful value. Measured note you should verify and preserve: the MySql pass was measured at 1925 s and died with SIGKILL (exit 137) on a CONTENDED dev box in a parallel run; it is absent from `ci/shard-timings-raw.tsv` because those tracks are not sharded. A hosted runner is dedicated and faster than that contended box.
5. `tests/Schema/MySqlDialPortabilityTest.php` is NOT run by the GitLab job — it is inside the Schema suite that `composer verify` runs. Do not add it to this workflow; note it in a comment.

SOURCE OF TRUTH — read before writing:
  .gitlab-ci.yml lines 1-175   (stages, GIT_DEPTH: 0, COMPOSER_PROCESS_TIMEOUT, .php-setup, cache, default: interruptible)
  .gitlab-ci.yml lines 465-640 (pg-tests job header + services + variables + script; and the start of mysql-tests)
  .gitlab-ci.yml lines 640-748 (the rest of mysql-tests, INCLUDING the long explanatory comment block that sits above `mysql-tests:`)
  tests/Pg/ and tests/MySql/ (list them; read their TestCase classes for the exact env var names the suites read)
  phpunit.xml.dist
DO NOT take any command from a web tutorial or blog. The GitLab file IS the specification.

WHY THESE TWO TRACKS EXIST — preserve this knowledge, do not flatten it: every foreign-key claim in this repository was proved on SQLite with `PRAGMA foreign_keys = ON`, and SQLite cannot express any of MySQL's FK rejections (3780, 6125, 1059, 1170, 1101). The MySQL track sits immediately AFTER pg so the two DB-backed lanes sit together side by side for a reader comparing them. There is also a documented utf8mb4 255-character string rule asserted by `tests/Schema/MySqlDialPortabilityTest.php` (`string('id', 255)`), and a 40-line soft trigger on functions — if the GitLab job asserts them, keep the assertions.

REQUIREMENTS:
1. `pg-tests`: `php:8.4-cli` job container + `postgres:17` service, with the exact env vars, health-check wait and `psql` readiness wait the GitLab job used. Reproduce GitLab's `services:` readiness semantics — do not assume the container is ready when it starts.
2. `mysql-tests`: same treatment with a `mysql:8.4` service. MySQL needs a real wait-for-ready loop.
3. `.php-setup` (.gitlab-ci.yml:108-129): apt deps git curl unzip libgmp-dev libzip-dev libpq-dev with `--no-install-recommends`; `apt-get clean && rm -rf /var/lib/apt/lists/*`; `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets`; write `memory_limit=1G` into a php `conf.d` ini (the image default is 128M and the suite peaks ~235M); then the composer installer. KEEP the failure message that distinguishes a broken RUNNER from a broken package.
4. `fetch-depth: 0` on every checkout. The source calls a shallow clone "a DISABLED GATE, not a speed optimisation" because `bin/scan-credentials.php` scans git HISTORY — pipeline #206 was GREEN on the credential guard with a live Telegram session sitting outside the depth-20 window. NON-NEGOTIABLE; keep the reasoning comment.
5. `COMPOSER_PROCESS_TIMEOUT: "3600"` in `env:`, with the sizing reasoning (shard budget 1800 s measured, 2x headroom; a gate that flips on machine speed is a coin).
6. Composer cache carrying the GitLab intent: project-namespaced and lockfile-keyed under `~/.composer/cache/`, not keyed on the ref slug, because a slug key minted a brand-new cache per branch and the bare slug collided with other projects sharing that one runner. Comment why.
7. Reproduce whatever the GitLab jobs express through `needs: []` (they start before other stages finish) — Actions has no `needs`, so state in a comment how you expressed the ordering intent.
8. `timeout-minutes` on both jobs, sized from the GitLab `timeout:` values, with a comment that DB service startup is inside that budget.

STYLE: header comment naming the replaced `.gitlab-ci.yml` line ranges and stating the GitLab file was the specification. Carry the source's WHY comments across verbatim. A port that keeps the command and drops the reasoning is a REGRESSION. This file is read by a machine and a future agent: literal commands, no vague verbs.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, migrations, or composer verify — minutes-long work belongs in CI, not a terminal. Do NOT `git add`, `git commit`, or `git push`.

VERIFY BEFORE REPORTING (quote the real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/db-tracks.yml'));print('jobs:',sorted(d['jobs']));print('services:',{k:sorted(v.get('services',{})) for k,v in d['jobs'].items()})"
  timeout -k 5 20 grep -nE "postgres|mysql|fetch-depth|health-cmd|timeout-minutes|docker-php-ext-install" .github/workflows/db-tracks.yml

RETURN (concise, no preamble): the file written, jobs defined, one line per requirement 1-8 with file:line evidence, the exact test command each track runs, any place you diverged from the dead lane's design above and why, and anything wrong in the GitLab source (line numbers, no fix).

I'll start by reading the source of truth.

Source verified. Writing the file now.

**File written:** `.github/workflows/db-tracks.yml` (only file touched; nothing staged/committed/pushed). YAML parses; 2 jobs.

**Jobs:** `pg-tests` (postgres:17), `mysql-tests` (mysql:8.4).

**Requirements**
1. pg container+service: `:154-190` (`container: php:8.4-cli`, `services.postgres image: postgres:17`, all 9 `TELEFRAME_PG_*`/`POSTGRES_*` vars), readiness at `:181` + fence `:387-413` (60 s PDO attempt loop, verbatim).
2. mysql: `:487-560` service + `:644-648` `pdo_mysql` first; fence `:684-717` 300 s loop with the `LAST ERROR`/"Unknown database" text verbatim.
3. `.php-setup` inline: pg `:236-263`, mysql `:571-595` — apt `git curl unzip libgmp-dev libzip-dev libpq-dev libicu-dev`, `--no-install-recommends`, `apt-get clean && rm -rf /var/lib/apt/lists/*`, `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl` (`:256`, `:588`), `memory_limit=1G` ini + echo, composer installer, RUNNER-vs-package failure text kept.
4. `fetch-depth: 0` pg `:293`, mysql `:607`; reasoning carried `:266-289` / `:597-603`; **plus** a mechanical proof step (`git rev-list --count HEAD`, fail `<20`) at `:296-314` / `:611-627`.
5. `COMPOSER_PROCESS_TIMEOUT: "3600"` pg `:215`, mysql `:557`, sizing reasoning carried.
6. Cache key `teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}`, path `~/.composer/cache`, no ref slug — pg `:317-350`, mysql `:629-635`.
7. `needs: []` intent: `:445-485` (carries the whole parallel-not-after-verify block plus the localising-signal argument and the one thing Actions cannot reproduce).
8. `timeout-minutes: 30` pg `:163`, mysql `:502`, with the "service startup is inside this budget in both systems" note pg `:156-162` and the 1925 s/exit-137/not-sharded measurement note mysql `:492-501`.

**Test commands:** `vendor/bin/phpunit tests/Pg` (`:416`), `vendor/bin/phpunit tests/MySql` (`:721`).

**Divergences from the dead lane's design**
- **`libicu-dev` + `intl` added** — the GitLab anchor has them (`.gitlab-ci.yml:119,128`) and `composer.json` requires `ext-intl`; the brief's list was stale. Consequence below.
- **Setup runs BEFORE checkout** — `php:8.4-cli` ships no `git`; a git-less `actions/checkout` silently falls back to a REST tarball with no history, which would turn `fetch-depth: 0` into exactly the "disabled gate" requirement 4 forbids (`:225-233`).
- **No `psql` readiness wait** — the brief asked for one; the GitLab job has none (`php:8.4-cli` has no `psql`). Readiness uses `pg_isready` *inside* the service image plus the source's own PDO fence (`:379-386`).
- **Added `COMPOSER_CACHE_DIR`/`COMPOSER_ALLOW_SUPERUSER`** so `~/.composer/cache` is actually written (composer defaults to `~/.cache/composer`), making requirement 6's cache real rather than decorative.
- Added `options --health-cmd` readiness (strictly more waiting than the source, never less) and the shallow-clone assert.

**Wrong in the GitLab source (no fix, theirs or a sibling lane's call)**
- `.github/workflows/verify-php.yml:167,367,498` installs `git curl unzip libgmp-dev libzip-dev libpq-dev` and `bcmath gmp zip pdo_pgsql sockets` — **missing `libicu-dev` and `intl`** that `.gitlab-ci.yml:119,128` requires. With `ext-intl` in `composer.json`, `composer install` fails on the platform requirement, so every job in that file is red. It also checks out before installing `git`, hitting the same history-truncation trap.
- `.gitlab-ci.yml:20-23` — the stage-list comment still says "Four stages" while `stages:` has 8.
- `.gitlab-ci.yml:812` — `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets bcmath` lists `bcmath` twice (`|| true` hides it).
- `.gitlab-ci.yml:501` says "`docker-php-ext-install pdo_pgsql` above takes tens of seconds" — inside a job, that is not "above" the fence any more; wording is GitLab-image-specific.
