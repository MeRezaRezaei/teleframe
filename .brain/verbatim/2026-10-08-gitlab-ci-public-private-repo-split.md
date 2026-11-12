You are an L1 agent. Work in /home/me/Documents/projects/teleframe (shared worktree, 5 sibling lanes are running RIGHT NOW).

CONTEXT: a previous lane was cancelled after wedging with no disk output for two hours. Its residue is tiny: `.gitlab-ci.yml` has only 9 inserted lines of slop; `.gitattributes` and `.gitignore` are untouched. Decision D-035 is in docs/decisions.md (tail of the file) — read it, it is the spec.

GOAL (yours alone): GitLab stops being the CI. Reduce `.gitlab-ci.yml` to exactly what the operator permitted, and make the private-path merge attribute real.

YOU OWN EXACTLY THESE THREE FILES — touch nothing else:
  .gitlab-ci.yml     (1279 lines — REWRITE, do not append)
  .gitattributes     (416 bytes — APPEND one commented block)
  .gitignore         (544 bytes — APPEND internal/derived paths)
Sibling lanes own `bin/public-manifest.txt`, `bin/check-public-surface.php`, `bin/export-public-repo.sh`, `.github/workflows/*.yml`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, and all of `docs/`. DO NOT touch those. A sibling lane is creating `bin/check-public-surface.php` and `bin/public-manifest.txt` concurrently — you may CALL them but must never edit them.

THE OPERATOR'S INSTRUCTION, verbatim: "the only thing my git lab should do to it is the sepration of private and public and removing .brain and things that you see in the ci of it and the teleframe-private will have the full repo but the things happens in public teleframe"

WHAT `.gitlab-ci.yml` MUST CONTAIN AFTER YOUR REWRITE:
1. `stages:` — only `publish` and `live` (plus whatever the preserved lanes need). Every cold verification stage (guard/verify/regen/host-install/pg/mysql/agent-verify/mirror) is GONE, because GitHub Actions now owns them.
2. A `publish-public` job that (a) runs `php bin/check-public-surface.php`, (b) runs `bash bin/export-public-repo.sh`, (c) prints the instructions. It MUST carry a `resource_group` (two publishes must never race), MUST NOT contain a session string, and MUST NOT contain a credential. Comment WHY GitLab still has this job at all: the public tree is produced here, from the full private repo, so the split has exactly one producer.
3. THE FIVE LIVE-CREDENTIAL LANES PRESERVED VERBATIM — `warm-live-host` (.gitlab-ci.yml:749-840), `.opencode-agent` (:841-892), `opencode-read` (:893-935), `opencode-write` (:936-1030), `opencode-verify` (:1031-1168). Preserve their `script`, `variables`, `environment`, `rules`, `needs`, `timeout`, `resource_group`, `before_script`, `artifacts` and EVERY explanatory comment, byte for byte where possible. Add ONE header comment above them stating why they stay here: these lanes hold a real Telegram session string, and a PUBLIC repository's GitHub-hosted runners must never be able to reach a session — that is exactly what `bin/scan-credentials.php` exists to prevent. If you think one of these five belongs on GitHub, do NOT move it; say so in your report instead.
4. `mirror-github` (:1169-1279) is DELETED. Its job (publishing to GitHub) is now `publish-public`.
5. `workflow:`, `variables:` and `default:` — keep `GIT_DEPTH: "0"` and `COMPOSER_PROCESS_TIMEOUT: "3600"` ONLY if a surviving job needs them; drop them if not, and say which. Keep `interruptible: true` in `default:` if any surviving job benefits.
6. The file must start with a header comment that states: what GitLab is now for, the one-line list of what moved to GitHub Actions and WHERE it went (`.github/workflows/verify-php.yml`, `db-tracks.yml`, `regen-gates.yml`, `security.yml`), and the fact that this file is the private repo's, never published.

SEPARATE DEFECTS IN THE SOURCE YOU MAY FIX WHILE REWRITING (they are inside your file):
  - line ~20-23: the stage-list comment still says "Four stages" while `stages:` listed 8.
  - line ~812: `docker-php-ext-install ... sockets bcmath` lists `bcmath` TWICE, hidden by `|| true`.
  - line ~501: a comment says "`docker-php-ext-install pdo_pgsql` above takes tens of seconds" — inside a job that word "above" is meaningless; reword.
  Keep every other WHY comment intact.

`.gitattributes` — APPEND a clearly commented block marking every private-only path with `merge=ours`, so that when the public branch's strip commit deletes those files, merging public `main` back into the private repo does not delete them. `merge=ours` is git's BUILT-IN merge driver and needs no configuration; per-path scoping in `.gitattributes` is the correct mechanism. Private paths to mark: `.brain/**`, `.ledger/**`, `.opencode-ci/**`, `inspection-snapshot/**`, `docs/verbatim.md`, `docs/verbatim/**`, `docs/subagents/**`, `docs/evidence/**`, `docs/test-reports/**`, `docs/plans/**`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`.
  CRITICAL: do NOT remove or alter the existing `docs/verbatim.md` / `docs/verbatim/*.md` `-whitespace` lines — the verbatim archive is byte-for-byte by contract.

`.gitignore` — APPEND (do not rewrite, do not remove existing entries) the internal/derived untracked paths: `.ai/`, `graphify-out/`, `inspection-snapshot/`, `.ledger/`, `.brain/`, `.opencode-ci/`. Do NOT ignore `.credential-guard-baseline` — it is a tracked receipt read by the credential guard, not a suppression list. Keep `vendor/`, `.env`, `composer.lock` etc. exactly as they are.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, or composer verify. Do NOT `git add`, `git commit`, or `git push`. Do NOT delete private files from the working tree — the LOCAL repo IS the private repo.

VERIFY BEFORE REPORTING (quote the real output):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.gitlab-ci.yml'));print('stages:',d['stages']);print('jobs:',sorted(k for k in d if k not in ('stages','workflow','variables','default','cache','image')))"
  timeout -k 5 20 grep -c "merge=ours" .gitattributes
  timeout -k 5 20 git diff --stat .gitignore .gitattributes
  timeout -k 5 20 grep -niE "session|phone|\.env" .gitlab-ci.yml | grep -v "no session" | head   # report what a secret-scan would flag
Confirm the five preserved lanes survived: count their top-level keys in the parsed YAML and compare the `script` blocks against the originals with `timeout -k 5 20 git diff .gitlab-ci.yml | grep -c "^-"`.

RETURN (concise, no preamble): the new `.gitlab-ci.yml` structure (stages + job names + line count before/after); proof the 5 live lanes survived (the diff-deletion count and any deletion you judged intentional); the `.gitattributes` block; the `.gitignore` additions; and anything you found wrong in the source that you did NOT fix, with line numbers.

I'll start by reading the decision spec and the current state of my three files.

Now let me map the current file's structure precisely.

Now I'll assemble the new file, extracting the five live lanes byte-for-byte from the current source.

Now the verification suite — parse, confirm the five lanes, and diff the scripts against the originals.

Only the one sanctioned `bcmath` dedup differs — everything else in all five lanes is byte-identical. Now the `.gitattributes` and `.gitignore` blocks.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent orchestrator session crashed (upstream 400/503) mid-wave, which killed this lane with 'canceled: parent canceled'. Your residue is still on disk. Resume and finish the ORIGINAL task exactly as briefed — same scope, same owned files, do not start over.

Resuming. My `.gitlab-ci.yml` rewrite is on disk and verified; `.gitattributes` and `.gitignore` are still pending. Confirming state first.

Confirmed — `.gitlab-ci.yml` done, the other two untouched. Appending the `.gitattributes` block now.

Now the `.gitignore` additions.

Trailing `#` is **not** a comment in `.gitignore` syntax — it would become part of the pattern. Fixing that now.

Now the full verification suite, including a real `check-ignore` proof that the patterns are correct.

`merge=ours` reads 19 because 3 are prose in the header comment. Verifying the active attribute lines and that both files actually behave.

Two showed NOT IGNORED — that needs explaining, not glossing. Re-checking.

All six patterns are live (earlier NOT IGNORED was purely the tracked-index effect). One measured tension to pin down exactly.

All gates pass: 69/70 keys byte-identical, the1 diff being the sanctioned `bcmath` dedup. Running the brief's four verification commands literally for the record.
