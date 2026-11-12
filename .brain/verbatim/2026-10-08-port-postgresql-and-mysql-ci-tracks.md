You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Port the PostgreSQL and MySQL verification tracks from GitLab CI to GitHub Actions, byte-faithfully and comment-faithfully.

BACKGROUND: The operator is moving ALL CI/CD from self-hosted GitLab CE to GitHub Actions. Reason: the self-hosted GitLab is a Rails monolith + runner eating RAM on his host, and this repo is PUBLIC so GitHub Actions on standard hosted runners is FREE and unmetered (GitHub billing reference: "free for self-hosted runners and for public repositories that use standard GitHub-hosted runners"). Recorded as D-035 in docs/decisions.md — read it. The local repo IS the private repo; the public GitHub repo is produced by another agent's allowlist export. You are writing the workflows that run there.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/db-tracks.yml   (new)
Other agents own every other .github/workflows/*.yml, .gitlab-ci.yml, bin/*, AGENTS.md, README.md, HANDOFF.md, llms.txt, .gitignore, .gitattributes. DO NOT create sibling workflow files.

SOURCE OF TRUTH — read all of it before writing anything:
  .gitlab-ci.yml lines 1-175 (stages, GIT_DEPTH, COMPOSER_PROCESS_TIMEOUT, .php-setup, cache, default:)
  .gitlab-ci.yml lines 465-748  (pg-tests, mysql-tests — including the LONG explanatory comment block that sits above `mysql-tests:`)
  .gitlab-ci.yml lines 578-640 (mysql-tests job header + services + variables + script)
  tests/Pg/  (list it — the Postgres track's suite)
  tests/MySql/  (list it — the MySQL track's suite)
  phpunit.xml.dist
  composer.json
DO NOT take any command from a web tutorial or blog. The GitLab file IS the specification, including its reasoning.

WHY THESE TWO TRACKS EXIST (from the source file — preserve this knowledge, do not flatten it): every foreign-key claim in this repository was proved on SQLite with `PRAGMA foreign_keys = ON`, and SQLite cannot express any of MySQL's FK rejections (3780, 6125, 1059, 1170, 1101). The MySQL track therefore sits immediately AFTER pg so the two DB-backed lanes sit together side by side. There is also a 40-line soft trigger on functions and a documented utf8mb4 255-char string rule (`tests/Schema/MySqlDialPortabilityTest.php`) — if the GitLab job asserts these, keep the assertions.

WHAT MUST SURVIVE THE PORT:
1. `pg-tests`: image `php:8.4-cli` + a `postgres:17` service, with the exact env vars, health-check wait loop, and `psql` readiness wait the GitLab job used. GitLab's `services:` becomes Actions' top-level `services:` with `options: > --health-cmd pg_isready ... --health-interval ...` — reproduce the same readiness semantics, do not assume.
2. `mysql-tests`: image `php:8.4-cli` + a `mysql:8.4` service, same treatment. MySQL needs a real wait-for-ready loop, not just a container start.
3. The `.php-setup` block (lines 108-129) — apt deps (git curl unzip libgmp-dev libzip-dev libpq-dev, `--no-install-recommends`), `apt-get clean && rm -rf /var/lib/apt/lists/*`, `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets`, `memory_limit=1G` written to a php conf.d ini, then composer install. KEEP the failure message distinguishing a broken RUNNER from a broken package.
4. GIT_DEPTH: 0 → `actions/checkout` with `fetch-depth: 0`. The source says a shallow clone is "a DISABLED GATE, not a speed optimisation" because `bin/scan-credentials.php` scans git HISTORY. NON-NEGOTIABLE; keep the comment.
5. `COMPOSER_PROCESS_TIMEOUT: "3600"` in `env:`, with the sizing reasoning (shard budget 1800 s measured, 2x headroom).
6. Composer cache mirroring the GitLab intent: project-namespaced and lockfile-keyed under `~/.composer/cache/`, NOT keyed on the ref slug (a slug key minted a fresh cache per branch, and the bare slug collided with other projects on the shared runner). Comment why.
7. `timeout-minutes` on both jobs, sized from the GitLab `timeout:` values and the measured test budget, not guessed. Note that DB services add container start time on top.
8. Anything the GitLab jobs marked `needs: []` (they start before other stages complete) — reproduce the ordering intent with a comment; Actions has no `needs` for ordering jobs the same way, so say how you expressed it.

STYLE RULES (this file is read by a machine and by a future agent, not skimmed by a human):
- Header comment: what this file covers, which .gitlab-ci.yml line ranges it replaces, the one-line statement that the GitLab file was the specification.
- Carry the source's WHY comments across verbatim where they apply. A port that keeps the command and drops the reasoning is a REGRESSION.
- Do not invent environment variables, migration flags, or test flags. Every flag must be traceable to a line in the GitLab job or to a test file you read.

VERIFY BEFORE REPORTING (run these, quote real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/db-tracks.yml'));print('jobs:',sorted(d['jobs']));print('services:',{k:sorted(v) for k,v in d['jobs'].items() if 'services' in d['jobs'][k]})"
  timeout -k 5 20 grep -nE "postgres|mysql|fetch-depth|health-cmd|timeout-minutes" .github/workflows/db-tracks.yml
Do NOT run composer, phpunit, migrations, or composer verify locally — minutes-long work belongs in CI. You MAY run `php -l` on PHP you add.

RETURN (concise, no preamble): the file written, the jobs it defines, one line per requirement 1-8 with the file:line of the evidence, the exact test commands each track runs, and anything wrong or ambiguous in the GitLab source (line numbers, no fix).

I'll start by reading the source of truth.

Now writing the workflow.
