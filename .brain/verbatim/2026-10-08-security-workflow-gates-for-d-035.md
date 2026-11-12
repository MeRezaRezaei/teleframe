You are an L1 agent RE-DISPATCHED. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 sibling lanes are running RIGHT NOW).

CONTEXT: the original lane for this task wedged with NO disk output and was cancelled. Nothing exists yet — you start clean. Decision D-035 is in docs/decisions.md (tail of the file); read it, it is the spec.

GOAL (yours alone): the two gates that protect the repository's secrets AND the public/private split. This is the most security-sensitive file in the wave — write it as if a mistake publishes a live Telegram session.

YOU OWN EXACTLY ONE FILE — touch nothing else:
  .github/workflows/security.yml   (new)
Sibling lanes own `.github/workflows/verify-php.yml` and `.github/workflows/db-tracks.yml` (BOTH EXIST — read `db-tracks.yml` first: it is the reference implementation for house style, for setup-before-checkout ordering, and for the mechanical shallow-clone assert), `.github/workflows/regen-gates.yml`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, `docs/`. DO NOT create sibling workflow files.

CRITICAL RULE: a sibling lane is writing `bin/check-public-surface.php` and `bin/public-manifest.txt` RIGHT NOW. You must NOT write, edit, or create anything under `bin/`. You only CALL the script. The contract is already fixed:
  php bin/check-public-surface.php        (run from the repo root)
  it reads bin/public-manifest.txt (an ALLOWLIST), walks tracked files, exits 1 listing every tracked path outside the manifest, exits 0 when clean, exits 2 on usage error.
It does not exist yet when you start. Write the workflow against that contract; if you want to sanity-check the script, read it later in your run — but NEVER edit it.

PART 1 — PORT THE CREDENTIAL GUARD. Source of truth: `.gitlab-ci.yml` lines 172-221 (`credential-guard`), plus lines 54-103 for the GIT_DEPTH and COMPOSER_PROCESS_TIMEOUT rationale. Also read `bin/scan-credentials.php` (its exit codes: 0 = clean, 1 = findings, 2 = usage error, 3 = scan incomplete; and its summary line that states on every run what it did NOT reach) and `.credential-guard-baseline`.
Requirements:
  1. `fetch-depth: 0` on EVERY checkout. The GitLab comment is explicit: a shallow clone is "a DISABLED GATE, not a speed optimisation" — pipeline #206 was GREEN on this job while a live Telegram session sat outside the depth-20 window. NON-NEGOTIABLE, keep the reasoning comment. Add the same mechanical assert `db-tracks.yml` uses (`git rev-list --count HEAD`, fail below 20).
  2. Run `php bin/scan-credentials.php` with the EXACT invocation the GitLab job uses — read it, do not invent one. Fail the job on findings, and treat exit 3 (scan incomplete) as RED with its own message, because a scan that could not complete is not a clean scan.
  3. The script scans tracked AND untracked files, binary files (to a prefix), fragmented runs, and git history from every ref. If the GitLab job does anything on top of the script — an extra grep, a history argument, a forbidden-file list — reproduce it exactly.
  4. History hits whose blob SHA appears in the committed `.credential-guard-baseline` print `ACCEPTED ... still reachable` and must NOT fail the gate. That file is a RECEIPT for this repo's own un-purged SEC-1 exposure, NOT a suppression list: never add a line to silence a NEW finding, and this workflow must never edit it. Comment that distinction.
  5. Setup BEFORE checkout (`php:8.4-cli` ships no `git`; without it `actions/checkout` silently degrades to a REST tarball with NO history — which is precisely the disabled-gate failure requirement 1 forbids). `libicu-dev` + `intl` are NOT needed here unless composer install runs; if it does not, omit them, but keep `memory_limit=1G` if the scanner needs headroom (the image default is 128M).
  6. `COMPOSER_PROCESS_TIMEOUT: "3600"` and a `timeout-minutes` sized from the GitLab `timeout:` value.
  7. NO job in this file may echo a secret, print a session string, or pass one into an env var. The scanner's own output is allowed to name a FILE, never a value.

PART 2 — ADD THE PUBLIC-SURFACE GATE. It is what protects the moment the repo is made public.
  8. A job running `php bin/check-public-surface.php` that fails with a message naming the real cause: "the public repository is about to publish internal scaffolding — either extend the allowlist in bin/public-manifest.txt deliberately, with a stated reason, or remove the path from the tree." Never suggest adding a private path to the allowlist.
  9. This job must run on `push` AND on `pull_request`, because it is the gate that stands between a contributor and a public leak.
  10. If the script shells out to `git ls-files`, a default checkout (`fetch-depth: 1`) suffices for the file listing — BUT state in a comment that this gate is about WHICH FILES EXIST, not about history, so a shallow clone is acceptable HERE and only here. Do not silently depend on full history; do not add `fetch-depth: 0` here without saying why.

STYLE: header comment naming the replaced `.gitlab-ci.yml` lines (172-221), stating the GitLab file was the specification, and stating that this file is the enforcement point for D-035's allowlist decision. Write for a machine and a future agent: literal commands, no vague verbs. Consistent with `db-tracks.yml`.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, composer verify, OR `bin/scan-credentials.php` locally — the scanner walks full git history and is CI-lane work. You MAY run `python3 -c "import yaml; yaml.safe_load(...)"` and `php -l`.

VERIFY BEFORE REPORTING (quote the real output of each):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/security.yml'));print('jobs:',sorted(d['jobs']));print('triggers:',[ (k,('pull_request' in str(v.get('on',v.get(True)))) ) for k,v in d['jobs'].items()])"
  timeout -k 5 20 grep -nE "scan-credentials|check-public-surface|fetch-depth|COMPOSER_PROCESS_TIMEOUT|timeout-minutes|rev-list" .github/workflows/security.yml
  timeout -k 5 20 grep -n "steps:" -A2 .github/workflows/security.yml | head -12

RETURN (concise, no preamble): the file, its jobs, one line per requirement 1-10 with file:line evidence, whether `check-public-surface.php` needs full history, and any risk in the design (line numbers, no fix).

I'll start by reading the specification and reference files.

Now the reference implementation and the decision spec.

The script now exists — reading it (read-only) to confirm the exact contract, plus the scanner's exit codes.
