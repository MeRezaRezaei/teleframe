You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Port the regeneration-idempotence and host-install gates from GitLab CI to GitHub Actions, byte-faithfully and comment-faithfully.

BACKGROUND: The operator is moving ALL CI/CD from self-hosted GitLab CE to GitHub Actions, because the self-hosted GitLab is a Rails monolith + runner eating RAM on his host and this repo is PUBLIC so Actions on standard hosted runners is FREE. Recorded as D-035 in docs/decisions.md — read it. The local repo IS the private repo; the public GitHub repo is produced by another agent's allowlist export.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/regen-gates.yml   (new)
Other agents own every other .github/workflows/*.yml, .gitlab-ci.yml, bin/*, AGENTS.md, README.md, HANDOFF.md, llms.txt, .gitignore, .gitattributes. DO NOT create sibling workflow files.

NOTE ON SCOPE: `host-install` (.gitlab-ci.yml:443-464) installs the package onto a HOST — it needs a machine with the phone's environment and is NOT a hosted-runner job. Port the jobs from lines 403-442 (`regen-idempotence`) and the `standalone-smoke`/schema-suite portion. For `host-install`: do NOT invent a hosted-runner equivalent. Instead write a short, clearly-marked section at the end of the file (commented out, with the original job's intent and its resource_group requirement) explaining that it remains a private, operator-triggered operation because it mutates a real host, and that it cannot move to a public runner. Record it as a deliberate exclusion, not an oversight.

SOURCE OF TRUTH — read all of it before writing:
  .gitlab-ci.yml lines 1-175  (stages, GIT_DEPTH, COMPOSER_PROCESS_TIMEOUT, .php-setup, cache, default: interruptible)
  .gitlab-ci.yml lines 403-464 (regen-idempotence, host-install)
  bin/regenerate            (the regeneration entry point)
  bin/standalone-smoke.php  (exit 0 = every module plain-PHP-constructible)
  composer.json             (scripts: verify, and any regen script)
  phpstan.neon.dist
  AGENTS.md (repo root) — the "Gates" section and the "Generated artifacts" section state what each gate MEANS
DO NOT take any command from a web tutorial. The GitLab file IS the specification.

WHAT MUST SURVIVE:
1. `regen-idempotence`: two temp regeneration runs, byte-identical output, plus the committed-artifact drift check. Reproduce both halves exactly, including the temp-dir handling and the diff/compare step. The generated artifacts under `src/Schema/Generated/**`, `src/Laravel/Migrations/**`, `src/Schema/schema/**` carry `@generated` markers and are NEVER hand-edited — a drift failure is the gate.
2. The `.php-setup` block (.gitlab-ci.yml:108-129): apt deps (git curl unzip libgmp-dev libzip-dev libpq-dev, `--no-install-recommends`), `apt-get clean && rm -rf /var/lib/apt/lists/*`, `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets`, `memory_limit=1G` written into a php conf.d ini (the image default is 128M and the suite peaks ~235M), then composer. KEEP the message that distinguishes a broken RUNNER from a broken package.
3. GIT_DEPTH: 0 → `fetch-depth: 0`. The source calls a shallow clone "a DISABLED GATE, not a speed optimisation" because `bin/scan-credentials.php` scans git HISTORY and a truncated object set would let a committed session string hide outside the window (pipeline #206 was green with a live session sitting outside it). NON-NEGOTIABLE, with the reasoning comment.
4. `COMPOSER_PROCESS_TIMEOUT: "3600"` in `env:` with the sizing reasoning.
5. Composer cache with the GitLab intent: project-namespaced, lockfile-keyed, path `~/.composer/cache/`, NOT keyed on the ref slug (a slug key minted a fresh cache per branch; the bare slug collided with other projects on the shared runner). Comment why.
6. The Schema/DataCore suites the regen stage also runs (read what .gitlab-ci.yml:403-442 actually invokes; do not assume).
7. `standalone-smoke` as its own job if the GitLab file runs it separately; exit 0 means every module is plain-PHP-constructible. Keep that meaning in a comment.
8. `timeout-minutes` on every job, sized from the GitLab `timeout:` values, not guessed.

STYLE: header comment naming the replaced .gitlab-ci.yml line ranges and stating the GitLab file was the specification. Carry the source's WHY comments across verbatim. A port that keeps the command and drops the reasoning is a REGRESSION.

VERIFY BEFORE REPORTING (quote real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/regen-gates.yml'));print('jobs:',sorted(d['jobs']))"
  timeout -k 5 20 grep -nE "fetch-depth|COMPOSER_PROCESS_TIMEOUT|regenerate|standalone-smoke|timeout-minutes" .github/workflows/regen-gates.yml
Do NOT run composer, the regen pipeline, phpunit, or composer verify locally — minutes-long work belongs in CI. You MAY run `php -l bin/standalone-smoke.php` and `bash -n` on shell you add.

RETURN (concise, no preamble): the file, its job names, one line per requirement 1-8 with file:line evidence, exactly what `host-install` was and why you excluded it, and anything wrong in the GitLab source (line numbers, no fix).
