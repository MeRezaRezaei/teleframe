You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Port the PHP verification lanes from GitLab CI to GitHub Actions, byte-faithfully and comment-faithfully.

BACKGROUND: The operator is moving ALL CI/CD from self-hosted GitLab CE to GitHub Actions. Reason: the self-hosted GitLab is a Rails monolith + runner eating RAM on his host, and this repo is PUBLIC so GitHub Actions on standard hosted runners is FREE and unmetered (GitHub's billing reference: "GitHub Actions usage is free for self-hosted runners and for public repositories that use standard GitHub-hosted runners"). Recorded as D-035 in docs/decisions.md — read it. The local repo IS the private repo; the public GitHub repo is produced by another agent's allowlist export. You are writing the workflows that run there.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/verify-php.yml   (new)
Other agents own every other .github/workflows/*.yml, .gitlab-ci.yml, bin/*, AGENTS.md, README.md, HANDOFF.md, llms.txt, .gitignore, .gitattributes. DO NOT create sibling workflow files.

SOURCE OF TRUTH — read all of it before writing anything:
  .gitlab-ci.yml lines 1-175 (header comments, stages, GIT_DEPTH, COMPOSER_PROCESS_TIMEOUT, .php-setup anchor, cache block, default: interruptible)
  .gitlab-ci.yml lines 222-402  (verify:8.3, verify:8.4, verify-shards, verify-shard-rollup)
  ci/phpunit-shards.json
  ci/shard-timings.md
  ci/shard-timings-raw.tsv
  composer.json  (scripts + php version constraints)
  phpunit.xml.dist
  phpstan.neon.dist
DO NOT use any other web tutorial or blog post as a source for these commands. The GitLab file IS the specification, including its reasoning.

WHAT MUST SURVIVE THE PORT (this is the acceptance bar):
1. `.php-setup` (lines 108-129) becomes a reusable step: apt-get update/install of git curl unzip libgmp-dev libzip-dev libpq-dev with --no-install-recommends, `apt-get clean && rm -rf /var/lib/apt/lists/*`, then `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets`, then writing `memory_limit=1G` to a php conf.d ini (the suite peaks ~235M and fatals at the 128M image default), then the composer installer. KEEP the failure message that distinguishes a broken RUNNER from a broken package, and keep the `--no-install-recommends` rationale.
2. The PHP matrix 8.3 + 8.4, using the official `php:8.x-cli` images exactly as GitLab did.
3. GIT_DEPTH: 0 — GitLab's `GIT_DEPTH: "0"` exists so `bin/scan-credentials.php` can see the FULL git history; a shallow clone is described in that file as "a DISABLED GATE, not a speed optimisation". On Actions this is `actions/checkout` with `fetch-depth: 0`. Preserve that reasoning as a comment. THIS IS NON-NEGOTIABLE.
4. COMPOSER_PROCESS_TIMEOUT: 3600 → `COMPOSER_PROCESS_TIMEOUT: "3600"` as a job `env:` value, with the reasoning comment (shard budget is 1800 s measured, 2x headroom; a gate that flips on machine speed is a coin).
5. Composer cache: GitLab used a project-namespaced, lockfile-keyed cache (~/.composer/cache/) deliberately NOT keyed on the ref slug, because a slug key minted a fresh cache per branch and the bare slug collided with other projects on the shared runner. Reproduce that intent with `actions/cache` (key including the project name, path `~/.composer/cache`) and comment why.
6. The sharded suite: read `ci/phpunit-shards.json` and drive the shards. Reproduce BOTH the shard jobs and the roll-up job from lines 291-402, including whatever `needs:`/aggregation and `allow_failure` semantics they carry. If the shards are driven by a matrix, make the roll-up a separate job with `if: always()` that fails if any shard failed — and say in a comment why a roll-up exists instead of one matrix job.
7. `timeout-minutes` on every job, sized from the GitLab `timeout:` values and the shard budget, not guessed.

STYLE RULES (a machine and a future agent will read this file — it is not for a human skimming):
- Header comment: what this file covers, which .gitlab-ci.yml line ranges it replaces, and the one-line statement that the GitLab file was the specification.
- Carry the source's WHY comments across verbatim where they apply. A port that keeps the command and drops the reasoning is a REGRESSION.
- No `preg`-style cleverness, no clever YAML anchors if Actions does not support them (Actions has no global anchors — use a reusable local composite action under `.github/actions/` ONLY if you decide that is necessary; if you do, say so and own that path too, naming it explicitly in your report).

VERIFY BEFORE REPORTING (run these, quote real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/verify-php.yml'));print('jobs:',sorted(d['jobs']))"
  timeout -k 5 20 grep -c "fetch-depth: 0" .github/workflows/verify-php.yml
  timeout -k 5 20 grep -c "COMPOSER_PROCESS_TIMEOUT" .github/workflows/verify-php.yml
Do NOT run composer, phpunit, or composer verify locally — minutes-long work belongs in CI, not your terminal. You MAY run `php -l` on any PHP you add and `bash -n` on any shell you add.

RETURN (concise, no preamble): the file written, the job names it defines, how each of the 7 numbered requirements above is satisfied (one line each with the file:line of the evidence), and anything you found wrong or ambiguous in the GitLab source (line numbers, no fix).

I'll start by reading the source of truth files.

Now I have everything. Writing the file.
