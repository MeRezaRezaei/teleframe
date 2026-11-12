You are an L1 agent. A predecessor lane FAILED (provider-side) before writing anything. Work in /home/me/Documents/projects/teleframe (shared worktree; 3 sibling lanes run concurrently).

GOAL (yours alone): the two gates that protect this repository's secrets and its public/private split. This is the most security-sensitive file in the wave — write it as if a mistake publishes a live Telegram session.

YOU OWN EXACTLY ONE FILE: `.github/workflows/security.yml` (create it). Do NOT create any other workflow file and do NOT touch `bin/`. Siblings own `.github/workflows/verify-php.yml` and `.github/workflows/db-tracks.yml` (BOTH EXIST — read `db-tracks.yml` first: it is the house-style reference, including its setup-before-checkout ordering, its `libicu-dev`+`intl` extension install, its composer-cache env vars, and its mechanical shallow-clone assert), `.github/workflows/regen-gates.yml`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `bin/public-manifest.txt`, `bin/check-public-surface.php`, `bin/export-public-repo.sh`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, `docs/`.

Spec: D-035 at the tail of docs/decisions.md — read it.

CRITICAL: a sibling lane is writing `bin/public-manifest.txt` and finishing `bin/check-public-surface.php` RIGHT NOW. You may CALL them; you must NEVER edit them. Their contract is fixed: `php bin/check-public-surface.php` from the repo root; it reads `bin/public-manifest.txt` (an allowlist), walks tracked files, exits 1 listing every out-of-manifest path, 0 when clean, 2 on usage error.

PART 1 — CREDENTIAL GUARD port. Source of truth `.gitlab-ci.yml` lines 172-221 (`credential-guard`) — NOTE a sibling has just reduced that file from 1279 to 743 lines, so read what is on disk now; if the credential-guard job survived there, port it, otherwise use the line numbers and the reasoning below. Also read `bin/scan-credentials.php` (exit codes: 0 clean, 1 findings, 2 usage error, 3 scan incomplete; it prints a summary stating on every run what it did NOT reach) and `.credential-guard-baseline`.
 1. `fetch-depth: 0` on EVERY checkout. Reason to preserve verbatim: a shallow clone is "a DISABLED GATE, not a speed optimisation" — pipeline #206 was GREEN on this job while a live Telegram session sat outside the depth-20 window. Add the same mechanical assert `db-tracks.yml` uses (`git rev-list --count HEAD`, fail below 20).
 2. Run `php bin/scan-credentials.php` with the EXACT invocation the GitLab job uses — read it, don't invent one. Exit 1 → red with the findings. Exit 3 → ALSO red, with its own message: a scan that could not complete is not a clean scan.
 3. The script scans tracked AND untracked files, binary files (to a prefix), fragmented runs, and git history from every ref. If the GitLab job layers anything on top — an extra grep, a history argument, a forbidden-file list — reproduce it exactly.
 4. History hits whose blob SHA appears in the committed `.credential-guard-baseline` print `ACCEPTED ... still reachable` and must NOT fail the gate. That file is a RECEIPT for this repo's own un-purged SEC-1 exposure, NOT a suppression list: never add a line to silence a new finding, and this workflow must never edit it. Comment that distinction loudly.
 5. Setup BEFORE checkout: `php:8.4-cli` ships no `git`, and without it `actions/checkout` silently degrades to a REST tarball with NO history — the exact disabled-gate failure requirement 1 forbids. Omit `composer install` if the scanner does not need it (it does not); keep `memory_limit=1G` if you install anything.
 6. `COMPOSER_PROCESS_TIMEOUT: "3600"` and a `timeout-minutes` sized from the GitLab `timeout:` value.
 7. NO step in this file may echo a secret, print a session string, or pass one through an env var. The scanner may name a FILE; it may never reveal a VALUE.

PART 2 — PUBLIC-SURFACE GATE (the new one, and the reason this file exists).
 8. A job running `php bin/check-public-surface.php`, failing with a message that names the real cause and does NOT suggest adding a private path to the allowlist: "the public repository is about to publish internal scaffolding — either extend the allowlist in bin/public-manifest.txt deliberately, with a stated reason, or remove the path from the tree."
 9. It must run on `push` AND on `pull_request`. It is the gate between a contributor and a public leak.
 10. A default checkout (`fetch-depth: 1`) is acceptable HERE and only here, because this gate is about WHICH FILES EXIST, not about history. Say so in a comment. Do not silently depend on full history; do not add `fetch-depth: 0` here without justifying it.

STYLE: header comment naming the replaced `.gitlab-ci.yml` lines, stating the GitLab file was the specification, and stating that this file is the enforcement point for D-035. Literal commands, no vague verbs. Consistent with `db-tracks.yml`.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify, or `bin/scan-credentials.php` locally — the scanner walks full git history and is CI-lane work. You MAY run a yaml parse and `php -l`. Do NOT `git add`/`commit`/`push`.

VERIFY (quote real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/security.yml'));print('jobs:',sorted(d['jobs']));print('triggers:',[(k,str(v.get('on',v.get(True)))[:40]) for k,v in d['jobs'].items()])"
  timeout -k 5 20 grep -nE "scan-credentials|check-public-surface|fetch-depth|COMPOSER_PROCESS_TIMEOUT|timeout-minutes|rev-list|pull_request" .github/workflows/security.yml

RETURN: the file, its jobs, one line per requirement 1-10 with file:line evidence, whether the checker needs full history, and any risk in the design (line numbers, no fix).

I'll start by reading the spec and the reference files.

The credential-guard job was deleted. Let me recover it from git history.

Now the house-style reference — `db-tracks.yml`:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent orchestrator session crashed (upstream 400) mid-wave, killing this lane with 'canceled: parent canceled'. Resume and finish the ORIGINAL task as briefed — same scope, same owned file, do not start over.
