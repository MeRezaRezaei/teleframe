You are an L1 agent. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 sibling lanes are running RIGHT NOW).

CONTEXT: a previous lane was cancelled after wedging with no disk output for two hours. It left RESIDUE you must inspect before trusting. Decision D-035 is in docs/decisions.md (tail of the file) — read it, it is the spec.

GOAL (yours alone): the PUBLIC-SURFACE GATE — the allowlist, the checker, and the exporter.

YOU OWN EXACTLY THESE THREE FILES — touch nothing else:
  bin/public-manifest.txt        (MISSING — create it)
  bin/check-public-surface.php   (EXISTS, 12598 bytes, written by the dead lane — FIX it)
  bin/export-public-repo.sh      (MISSING — create it)
Sibling lanes own `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `.github/workflows/*.yml`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, and all of `docs/`. DO NOT touch those.

RESIDUE STATE, measured — verify it yourself, do not take it on faith:
  timeout -k 5 60 php bin/check-public-surface.php   prints: "check-public-surface: manifest not found: /home/me/Documents/projects/teleframe/bin/public-manifest.txt"  and EXITS 0.
  That exit 0 is a DEFECT: a gate that cannot find its own manifest must fail, never pass. Read the whole file, then fix it so a missing/unreadable/empty manifest is a hard failure (exit 2 = usage error, 1 = violations, 0 = clean) with a message that names the missing file.

FACTS I ALREADY MEASURED — use them, do not re-derive:
  `git ls-files | wc -l` = 5568 tracked files: src 4312, tests 661, docs 442, .ledger 38, inspection-snapshot 33, bin 31, .brain 11, tgweb-patches 5, examples 5, .github 4, schema 3, ci 3, .opencode-ci 2, plus ~12 root files.
  Track a man `git ls-files <path>` and READ the content of the docs/ ones before classifying them. Anything naming a credential, a machine, an internal decision, or the operator's own words is PRIVATE.
  KNOWN-PRIVATE (must be absent from the public tree): `.brain/` (11), `.ledger/` (38), `.opencode-ci/` (2), `inspection-snapshot/` (33), `docs/subagents/` (218), `docs/verbatim/` (42 — the operator's own raw words, and `docs/verbatim.md`), `docs/evidence/` (25), `docs/test-reports/` (2), `docs/plans/`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`.
  Also currently untracked-but-internal and therefore harmless only if never added: `.ai/` (73 MB on disk), `graphify-out/` (119 MB), `.opencode/`, `.superpowers/`.
  `.github/workflows/` now contains `verify-php.yml` and `db-tracks.yml` — BOTH ARE PUBLIC. The manifest must include `.github/`.
  The GitHub repo MeRezaRezaei/teleframe is currently PRIVATE (`gh api repos/MeRezaRezaei/teleframe` → private:true). The split exists so it CAN become public; nothing has leaked.

DELIVERABLES:

1) `bin/public-manifest.txt` — the single source of truth ALLOWLIST. One glob per line, `#` comments allowed, listing exactly what is PUBLIC. It must cover: `src/`, `tests/`, `bin/` (minus nothing private — check `bin/` file by file, there are 31), `schema/`, `ci/`, `tgweb-patches/`, `examples/`, `bootstrap/`, `composer.json`, `phpunit.xml.dist`, `phpstan.neon.dist`, `check-contract.php`, `.github/`, `.gitignore`, `.gitattributes`, `LICENSE`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, `CHANGELOG.md`, `AGENTS.md`, `llms.txt`, `docs/`, plus the root `.gitlab-ci.yml`? — DECIDE THAT ONE YOURSELF: the file is about to be reduced to a publish job plus private live-credential lanes, so it LEAKS the existence of private jobs if published. My recommendation: keep it PRIVATE, and say so in the manifest comments. Also decide `composer.lock` (it is gitignored, so it cannot be tracked — state that in a comment).
  Top-of-file comment block, mandatory: why an ALLOWLIST and not a denylist (this repo has 5568 tracked files and gained 442 under docs/ alone; a denylist is a list of the internal things we remembered, and it passes as the internal surface grows); the exact procedure to add a path (add the glob + one line of stated reason); and the rule that `.brain/**` and `docs/verbatim/**` can never be added.
  Note `.gitattributes` currently marks `docs/verbatim.md` and `docs/verbatim/*.md` as `-whitespace`; if those are private, the attribute still belongs in the private repo and may stay in the published one harmlessly — say which you chose and why.

2) `bin/check-public-surface.php` — fix + finish. Requirements:
   - plain PHP 8, ZERO regex (`preg_*` is banned outside src/Laravel, src/Schema, src/Bot; treat this file as strictly zero-regex — use `fnmatch()`, `str_starts_with`, `in_array`). If the dead lane used `preg_*`, remove it.
   - reads `bin/public-manifest.txt` (resolve its path relative to the script, never relative to the CWD, and never from an env var — a gate whose input moves is a gate that can be turned off);
   - enumerates TRACKED files (`git ls-files -z` via proc_open, or a tree walk — pick one and document it);
   - exits 1 listing EVERY tracked path outside the manifest, grouped by top-level directory, with counts;
   - exits 0 with a one-line summary: "public surface OK: N tracked files, 0 outside the manifest";
   - exits 2 on usage error AND on missing/empty manifest;
   - `--help` prints the exit-code contract.
   - MUST FAIL on the current unstripped tree — that failure is the proof it works. Report the exact count it flags and confirm exit 1.
   - To prove it can PASS, run it against a staged copy: copy the tree to /tmp, or run the checker with the repo-root pointed at an export built by deliverable 3, and show exit 0. Both the red-now and the green-after proofs are required.

3) `bin/export-public-repo.sh` — `set -euo pipefail`, `bash -n` clean. Usage: `bin/export-public-repo.sh [target-dir]` (default `/tmp/teleframe-public`). It must:
   - run `php bin/check-public-surface.php` FIRST and refuse to proceed if it does not exit 0;
   - build the public tree from the allowlist into the target dir;
   - `git init` there, `git add -A`, and print (not execute) the exact `git push --force origin main` command the operator will run manually;
   - print the count of files exported and the count of files excluded;
   - never touch the real repo's index, never commit, never push.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, or composer verify. Do NOT `git add`, `git commit`, or `git push`. Do NOT delete or move private files from the working tree — the LOCAL repo IS the private repo; the strip happens at export time, never on disk.

VERIFY BEFORE REPORTING (quote the real output of each):
  timeout -k 5 60 php bin/check-public-surface.php ; echo "exit=$?"
  timeout -k 5 20 php bin/check-public-surface.php --help
  timeout -k 5 20 bash -n bin/export-public-repo.sh && echo "shell syntax OK"
  timeout -k 5 120 bash bin/export-public-repo.sh /tmp/teleframe-public-check
  timeout -k 5 60 php bin/check-public-surface.php # run again after the export to show the GREEN proof as you define it
  timeout -k 5 20 grep -c "preg_" bin/check-public-surface.php   # must be 0

RETURN (concise, no preamble): the three files; what you fixed in the dead lane's checker; the manifest's public/private split counts; the red-now violation count and the green-after proof; whether you kept `.gitlab-ci.yml` public or private and why; any path you re-classified after reading it; anything broken OUTSIDE your files (file:line, no fix).

I'll start by inspecting the residue and the decision spec.
