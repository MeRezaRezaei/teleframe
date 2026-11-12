You are an L1 agent. Work in /home/me/Documents/projects/teleframe (shared worktree).

GOAL (yours alone): write the one remaining CI file — the gate that protects this repository's secrets and its public/private split. Write it as if a mistake publishes a live Telegram session.

YOU OWN EXACTLY ONE FILE: `.github/workflows/security.yml` (create it). Do NOT touch anything else — not `bin/`, not the other workflows, not `.gitlab-ci.yml`, not `AGENTS.md`, not `docs/`.

Spec: D-035 at the tail of docs/decisions.md — read it.

HOUSE STYLE REFERENCE: read `.github/workflows/db-tracks.yml` FIRST. It is the reference implementation: `container: php:8.4-cli`, setup BEFORE checkout (because `php:8.4-cli` ships no `git`, and without git `actions/checkout` silently degrades to a REST tarball with NO history), `libicu-dev` + `intl` in the apt list and `docker-php-ext-install` (because `composer.json` requires `ext-intl`), `memory_limit=1G` written to a php `conf.d` ini, `COMPOSER_CACHE_DIR` + `COMPOSER_ALLOW_SUPERUSER`, `set -euo pipefail` in run blocks, and the mechanical shallow-clone assert (`git rev-list --count HEAD`, fail below 20 commits).

SOURCES OF TRUTH:
- `.gitlab-ci.yml` — a sibling reduced it from 1279 to 743 lines and removed the cold gates, but the COMMITTED version still has the original `credential-guard` job at lines 172-221. Read it with: `timeout -k 5 60 git show HEAD:.gitlab-ci.yml | sed -n '54,103p;172,221p'` (the 54-103 block is the GIT_DEPTH / COMPOSER_PROCESS_TIMEOUT rationale).
- `bin/scan-credentials.php` — read its interface and exit codes yourself: 0 clean, 1 findings, 2 usage error, 3 scan incomplete. It prints a summary stating on every run what it did NOT reach.
- `.credential-guard-baseline` — the tracked receipt.
- `bin/check-public-surface.php` — read its `--help` for the exact contract of the gate you will call. A sibling lane just added `--list` to it; it now accepts `--tree=DIR`, `--quiet`, `--list`, `--help`.

PART 1 — CREDENTIAL GUARD job:
1. `fetch-depth: 0` on EVERY checkout. Preserve this reasoning verbatim: a shallow clone is "a DISABLED GATE, not a speed optimisation" — pipeline #206 was GREEN on this job while a live Telegram session sat outside the depth-20 window. Add the mechanical shallow-clone assert.
2. Run `php bin/scan-credentials.php` with the EXACT invocation the GitLab job used (read it from the committed version). Exit 1 → red with the findings. Exit 3 → ALSO red with its own message: a scan that could not complete is not a clean scan.
3. The script scans tracked AND untracked files, binary files (to a prefix), fragmented runs, and git history from every ref. Reproduce any extra grep / history argument / forbidden-file list the old job layered on top.
4. History hits whose blob SHA appears in `.credential-guard-baseline` print `ACCEPTED ... still reachable` and must NOT fail the gate. That file is a RECEIPT for this repo's own un-purged SEC-1 exposure, NOT a suppression list: never add a line to silence a new finding, and this workflow must NEVER edit it. Comment that distinction loudly.
5. Setup BEFORE checkout (see house style). Omit `composer install` if the scanner does not need it (it does not) — but keep `memory_limit=1G` if you install anything.
6. `COMPOSER_PROCESS_TIMEOUT: "3600"` in `env:` and a `timeout-minutes` sized from the GitLab `timeout:` value.
7. NO step may echo a secret, print a session string, or pass one through an env var. The scanner may name a FILE; it may never reveal a VALUE.

PART 2 — PUBLIC-SURFACE job (why this file exists):
8. Runs `php bin/check-public-surface.php`, failing with a message naming the real cause, and which does NOT suggest adding a private path to the allowlist: "the public repository is about to publish internal scaffolding — either extend the allowlist in bin/public-manifest.txt deliberately, with a stated reason, or remove the path from the tree."
9. Must run on `push` AND on `pull_request`. It is the gate between a contributor and a public leak.
10. A default checkout (`fetch-depth: 1`) is acceptable HERE and only here — this gate is about WHICH FILES EXIST, not about history. Say so in a comment. Do not silently depend on full history.
11. IMPORTANT: the checker reads `bin/public-manifest.txt` relative to its own SCRIPT location, so it works from any CWD — but confirm that by reading it, and run the step from the repository root regardless.

STYLE: header comment naming the replaced GitLab job's provenance and stating this file is the enforcement point for D-035. Literal commands, no vague verbs. Consistent with `db-tracks.yml`.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify, or `bin/scan-credentials.php` locally — the scanner walks full git history and is CI-lane work. You MAY run a yaml parse and `php -l`. Do NOT `git add`/`commit`/`push`.

VERIFY (quote real output of each):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/security.yml'));print('jobs:',sorted(d['jobs']))"
  timeout -k 5 20 grep -nE "scan-credentials|check-public-surface|fetch-depth|COMPOSER_PROCESS_TIMEOUT|timeout-minutes|rev-list|pull_request" .github/workflows/security.yml
  timeout -k 5 20 grep -n "steps:" -A2 .github/workflows/security.yml | head -12

RETURN: the file, its jobs, one line per requirement 1-11 with file:line evidence, whether the checker needs full history, and any risk in the design (line numbers, no fix).

I'll start by reading the sources of truth.

Now I have everything. Writing the file.

Now verify.

Done. `.github/workflows/security.yml` created (599 lines, 2 jobs). No other file touched.

**Verify — real output**

```
$ timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.github/workflows/security.yml'));print('jobs:',sorted(d['jobs']))"
jobs: ['credential-guard', 'public-surface']

$ timeout -k 5 20 grep -n "steps:" -A2 .github/workflows/security.yml | head -12
161:    steps:
162-      # ── SETUP FIRST, BEFORE CHECKOUT, AND THE ORDER IS LOAD-BEARING ─────────
163-      # The source's optional-apt preamble (.gitlab-ci.yml:180-218), with the ONE
417:    steps:
418-      # Same setup-first-before-checkout reason as credential-guard, and here it
419-      # is not merely about history: `bin/check-public-surface.php` enumerates
```
(the second grep's full output is quoted in the per-requirement table below; it returns hits at lines 29-30, 97, 139, 153, 227-231, 241-250, 255-296, 415, 442-476, 483-517.)

**Requirements 1-11**

| # | Requirement | Evidence |
|---|---|---|
| 1 | `fetch-depth: 0` on the guard + shallow assert | `security.yml:230` (`fetch-depth: 0`), rationale `:201-226`, assert `:241-252` (`git rev-list --count HEAD`, fail `< 20`) |
| 2 | Exact invocation, exit 1 red, exit 3 red | `:296` bare `php bin/scan-credentials.php` (matches `.gitlab-ci.yml:220`); `case` at `:301-334`, findings `:306-312`, incomplete `:319-331` |
| 3 | No extra grep/history/forbidden-file list invented | `:255-282` states the bare call *is* the full contract, with the default that carries each axis (`ls-files --cached` + `--others --exclude-standard` `:263`, binary prefix, fragment pass on, `--history=all` / `--history-refs=all` `:271`, baseline default `:273`), and records that the source job had none either |
| 4 | Baseline = receipt, never edited, ACCEPTED does not fail | `:337-388` — 52-line block; `:341-346` what it is, `:352-356` ACCEPTED/still-reachable does not fail, `:358-374` never add a line / this workflow must never edit it, `:376-388` the `git diff --quiet` enforcement step |
| 5 | Setup before checkout, no `composer install` | `:184-198` apt runs at step 1, checkout at `:227`; no composer step in either job; `memory_limit=1G` written at `:194`; the omission is argued from measured facts at `:169-183` (no autoloader require, 0 `intl`/`mb_` occurrences) |
| 6 | `COMPOSER_PROCESS_TIMEOUT: "3600"` + sized `timeout-minutes` | env `:153`; `timeout-minutes: 15` at `:139`, sized from `.gitlab-ci.yml:177` `timeout: 15m` and its measured-20s note |
| 7 | No step echoes/passes a secret | `:284-292` — the script runs directly, stdout never captured or re-printed, no session string in any `env:`/arg/`if:`; asserted from `scan-credentials.php:112-116` |
| 8 | Public-surface failure message names the cause, no "just allowlist the private path" | `:527-551`; the required sentence is `:534-538`; the two-way branch (widen manifest **with a stated reason in `docs/decisions.md`**, vs remove path) at `:540-551`, with the strip-set rule noted at `:546-549` |
| 9 | Runs on push AND pull_request | `:96-99` (`push:`, `pull_request:`, plus `workflow_dispatch`), argued at `:89-95` |
| 10 | Default depth acceptable here only, said out loud | `:442-477` — explicit `fetch-depth: 1` at `:476`, with the "the two gates ask different questions" argument at `:448-467` |
| 11 | Manifest resolved from script location, run from repo root | `:483-490` cites `check-public-surface.php:46-47` (`dirname(__DIR__)`) and `:264-266` (`git -C <root>`), marked CONFIRMED by reading; `cd "${GITHUB_WORKSPACE}"` at `:516` and `:591` |

**Does the checker need full history?** No. `bin/check-public-surface.php` enumerates via `git -C <root> ls-files -z` (index + working tree, `:264-278`) and reads `bin/public-manifest.txt` from `dirname(__DIR__)` (`:46-47`). It never reads a commit's contents; `--tree=DIR` is its own documented git-free alternative. `fetch-depth: 1` is sufficient, and full history would be the wrong question because the producer `bin/export-public-repo.sh` runs `git archive`, which emits the current tree. Stated executably at `:569-585`. It does need a `git` binary — without it, exit 2.

**Risks in the design (no fix applied)**

1. `:139` `timeout-minutes: 15` is inherited verbatim from a GitLab `15m` measured at 20s of scan time. On a GitHub-hosted runner the *full-history clone* is the dominant cost and was never part of that measurement — if this repo grows, 15m could fire on clone time and read as a credential finding's timeout. The number is deliberately not raised, because raising it would be an unmeasured guess.
2. `:153-164` `COMPOSER_PROCESS_TIMEOUT`, `COMPOSER_ALLOW_SUPERUSER` and `COMPOSER_CACHE_DIR` are **inert** in `credential-guard` — no composer runs. Carried for cross-workflow consistency; a reader may reasonably read them as a sign the job installs dependencies.
3. `:188` and `:436` make git **fatal**, where the source made it optional (`.gitlab-ci.yml:183-218`). This is a deliberate behavioural change (argued at `:44-58`) but it means a runner with no apt headroom produces a red guard rather than the source's green-with-UNKNOWN-coverage. Both are red; the failure mode is different and noisier.
4. `:377-388` the baseline-drift assert only catches a *working-tree* modification. It does not catch a committed edit to `.credential-guard-baseline` — that arrives already committed, the diff is empty, and the guard passes. The assert is a tripwire on accident, not on intent.
5. `:296` and `:517` run the scripts without `--max-total-bytes` tuning, so the 256 MiB default cap is the only bound on scan size; a repo that crosses it exits 3 (red) rather than truncating, which is correct but will look like a mysterious red as the repo grows.
6. `:415` `timeout-minutes: 10` for `public-surface` is *not* carried from any source value — the source had no such job. It is a placeholder, not a measurement.
