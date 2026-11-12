You are an L1 agent. A predecessor lane FAILED (provider-side) before writing its files. Work in /home/me/Documents/projects/teleframe (shared worktree; 3 sibling lanes run concurrently).

GOAL (yours alone): the public-surface gate — allowlist manifest, checker, exporter.

YOU OWN EXACTLY THESE THREE FILES:
  bin/public-manifest.txt        (create)
  bin/check-public-surface.php   (exists, 12598 bytes, from a DEAD lane — FIX it)
  bin/export-public-repo.sh      (create)
Do NOT touch anything else. Siblings own `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `.github/workflows/*.yml`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, `docs/`.

Spec: D-035 at the tail of docs/decisions.md — read it.

RESIDUE YOU MUST INSPECT AND FIX: `timeout -k 5 60 php bin/check-public-surface.php` currently prints "manifest not found" and EXITS 0. That is a defect: a gate that cannot find its own manifest must fail. Read the whole file first; if it uses `preg_*`, remove it — this repo bans regex outside `src/Laravel`, `src/Schema`, `src/Bot` (use `fnmatch()`, `str_starts_with`, `in_array`).

MEASURED FACTS — use them, don't re-derive: `git ls-files | wc -l` = 5568 (src 4312, tests 661, docs 442, .ledger 38, inspection-snapshot 33, bin 31, .brain 11, tgweb-patches 5, examples 5, .github 4, schema 3, ci 3, .opencode-ci 2, ~12 root). `.github/workflows/` now holds `db-tracks.yml` and `verify-php.yml` — both PUBLIC, so `.github/` belongs in the manifest. `.gitlab-ci.yml` was just reduced from 1279 to 743 lines (a sibling lane) — treat its final content as whatever is on disk now.
PRIVATE (must be absent from the public tree): `.brain/`, `.ledger/`, `.opencode-ci/`, `inspection-snapshot/`, `docs/subagents/`, `docs/verbatim/`, `docs/verbatim.md`, `docs/evidence/`, `docs/test-reports/`, `docs/plans/`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`. Check each with `timeout -k 5 20 git ls-files <path>` and READ the docs/ ones before classifying; anything naming a credential, a machine, an internal decision or the operator's words is private.

DELIVERABLES:
1) `bin/public-manifest.txt` — ALLOWLIST, one glob per line, `#` comments. Public: `src/`, `tests/`, `bin/` (check all 31 file by file), `schema/`, `ci/`, `tgweb-patches/`, `examples/`, `bootstrap/`, `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `check-contract.php`, `.github/`, `.gitignore`, `.gitattributes`, `LICENSE`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `AGENTS.md`, `llms.txt`, `docs/`, and the remaining root files you verify are public. Decide `.gitlab-ci.yml` yourself: it now contains private live-credential jobs, so my recommendation is KEEP IT PRIVATE — say so and why in the comments. Top-of-file comment block must state: why an allowlist not a denylist (5568 tracked files, 442 of them under docs/ alone; a denylist passes as the internal surface grows); the exact procedure to add a path (glob + one line of stated reason); and that `.brain/**` and `docs/verbatim/**` can never be added.
2) `bin/check-public-surface.php` — resolve the manifest path relative to the SCRIPT, never the CWD and never an env var. Enumerate tracked files via `git ls-files -z` (document the choice). Exit 0 = clean with a one-line summary; exit 1 = every out-of-manifest path, grouped by top-level dir, with counts; exit 2 = usage error AND missing/empty manifest. `--help` prints the exit-code contract. It MUST currently FAIL on the unstripped tree — that red-now result is the proof it works, so report the exact violation count and exit 1.
3) `bin/export-public-repo.sh` — `set -euo pipefail`, `bash -n` clean. Usage `bin/export-public-repo.sh [target]` default `/tmp/teleframe-public`. It runs the checker FIRST and refuses to proceed unless it exits 0; builds the public tree; `git init` + `git add -A` in the target; PRINTS (never executes) the `git push --force origin main` command; prints files-exported and files-excluded counts. Never touches the real repo index, never commits, never pushes.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify. Do NOT `git add`/`commit`/`push`. Do NOT delete private files from the working tree — this repo IS the private repo; the strip happens at export time.

VERIFY (quote real output):
  timeout -k 5 60 php bin/check-public-surface.php ; echo "exit=$?"
  timeout -k 5 20 php bin/check-public-surface.php --help
  timeout -k 5 20 grep -c "preg_" bin/check-public-surface.php   # must be 0
  timeout -k 5 20 bash -n bin/export-public-repo.sh && echo "shell syntax OK"
  timeout -k 5 120 bash bin/export-public-repo.sh /tmp/teleframe-public-check
  timeout -k 5 20 python3 -c "import json;print(sum(1 for l in open('bin/public-manifest.txt') if l.strip() and not l.startswith('#')),'globs')"

RETURN: the three files; what you fixed in the dead lane's checker; public/private split counts; the red-now violation count; whether you kept `.gitlab-ci.yml` private and why; anything broken outside your files (file:line, no fix).

I'll start by reading the spec and the residue from the dead lane.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent orchestrator session crashed (upstream 400) mid-wave, killing this lane with 'canceled: parent canceled'. Resume and finish the ORIGINAL task as briefed — same scope, same owned files, do not start over.

Resuming. Nothing was written yet — I was still in the classification phase. Let me finish the remaining classification checks.
