You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Port the credential-guard gate to GitHub Actions, AND add the brand-new gate that enforces the public/private split.

BACKGROUND: The operator is moving ALL CI/CD from self-hosted GitLab CE to GitHub Actions (his self-hosted GitLab is a Rails monolith + runner eating RAM on his host; this repo is PUBLIC so Actions on standard hosted runners is free). Separately he has decided the public GitHub repo `MeRezaRezaei/teleframe` must contain ZERO internal scaffolding, and the private repo `teleframe-private` keeps the full tree. Recorded as D-035 in docs/decisions.md — read it first.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/security.yml   (new)
Another agent is concurrently writing `bin/check-public-surface.php` and `bin/public-manifest.txt`. You must NOT write, edit, or create either — you only CALL the script. Another agent is concurrently rewriting `.gitlab-ci.yml`. DO NOT touch it. Other agents own the remaining .github/workflows/*.yml, bin/*, AGENTS.md, README.md, HANDOFF.md, llms.txt, .gitignore, .gitattributes.

PART 1 — PORT the credential guard. Source of truth: `.gitlab-ci.yml` lines 172-221 (`credential-guard`), plus lines 54-103 for GIT_DEPTH / COMPOSER_PROCESS_TIMEOUT rationale. Also read `bin/scan-credentials.php` (its usage, its exit codes: 0 = clean, 1 = findings, 2 = usage error, 3 = scan incomplete; and its summary line that states on every run what it did NOT reach) and `.credential-guard-baseline`.
Requirements:
1. Full-history clone: `actions/checkout` with `fetch-depth: 0`. The GitLab comment is explicit — a shallow clone is "a DISABLED GATE, not a speed optimisation", because pipeline #206 was GREEN on this job while a live Telegram session sat outside the depth-20 window. Preserve that as a comment. NON-NEGOTIABLE.
2. Run `php bin/scan-credentials.php` (exact invocation from the GitLab job — read it, do not invent one) and fail the job on its findings. Distinguish exit 1 (findings → red) from exit 3 (scan incomplete → also red, with its own message, because a scan that could not complete is not a clean scan).
3. The script scans TRACKED AND UNTRACKED files, binary files (to a prefix), fragmented runs, and git history from every ref. If the GitLab job does anything on top of the script — an extra grep, a history scan argument, a forbidden-file list — reproduce it exactly.
4. History hits whose blob SHA is in the committed `.credential-guard-baseline` print `ACCEPTED … still reachable` and do NOT fail the gate. That file is a RECEIPT for this repo's own un-purged SEC-1 exposure, NOT a suppression list: never add a line to silence a NEW finding, and the workflow must not edit it.
5. `COMPOSER_PROCESS_TIMEOUT: "3600"` and a `timeout-minutes` sized from the GitLab `timeout:` value.

PART 2 — ADD the public-surface gate. The contract is already fixed; do not change it:
  - script path: `bin/public-surface` → NO. The script is exactly `bin/check-public-surface.php`, run as `php bin/check-public-surface.php` from the repo root.
  - it reads `bin/public-manifest.txt` (an allowlist), walks tracked files, exits 1 listing every tracked path outside the manifest, exits 0 when clean, exit 2 = usage error.
  - it does NOT exist yet (another agent is writing it in parallel). Your job is only the workflow. Make the job's failure message say clearly: "the public repository is about to publish internal scaffolding — the allowlist in bin/public-manifest.txt must be extended deliberately, with a stated reason, or the path must be removed from the tree."
  - Run it with `fetch-depth: 1` is fine for the file listing, but if the script shells out to `git ls-files`, make sure `fetch-depth: 0` is NOT required — READ the script's interface before you wire it, and if the script needs full history say so in your report rather than silently depending on it.
  - This gate must run on `push` AND on `pull_request`, because it is what protects the moment the repo is made public.

STYLE: header comment naming the replaced .gitlab-ci.yml lines, stating the GitLab file was the specification, and stating that this file is the enforcement point for D-035's allowlist decision. Write for a machine and a future agent: literal commands, no vague verbs.

VERIFY BEFORE REPORTING (quote real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/security.yml'));print('jobs:',sorted(d['jobs']));print('on:',[j.get('if') for j in d['jobs'].values()])"
  timeout -k 5 20 grep -nE "scan-credentials|check-public-surface|fetch-depth|COMPOSER_PROCESS_TIMEOUT|timeout-minutes|pull_request" .github/workflows/security.yml
Do NOT run composer, phpunit, the credential scanner, or composer verify locally — the scanner walks full git history and is CI-lane work. You MAY run `python3 -c "import yaml; yaml.safe_load(...)"` and `php -l`.

RETURN (concise, no preamble): the file, its jobs, one line per requirement in Part 1 with file:line evidence, how Part 2 is wired, whether `check-public-surface.php` needs full history, and anything wrong in the GitLab source (line numbers, no fix).

I'll start by reading the source-of-truth files.
