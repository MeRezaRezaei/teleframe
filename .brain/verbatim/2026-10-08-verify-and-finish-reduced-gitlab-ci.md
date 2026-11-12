You are an L1 agent. A predecessor lane wrote these three files and then DIED before reporting anything. Its artifacts are on disk and UNVERIFIED. Work in /home/me/Documents/projects/teleframe (shared worktree; 3 sibling lanes run concurrently).

GOAL (yours alone): verify and finish GitLab's reduced form — the private CI file, the per-path merge attribute, and the ignore list.

YOU OWN EXACTLY THESE THREE FILES:
  .gitlab-ci.yml   (1279 lines → 44478 bytes / 743 lines on disk now — the dead lane's rewrite)
  .gitattributes   (416 → 3581 bytes on disk now)
  .gitignore       (544 → 2240 bytes on disk now)
Do NOT touch anything else. Siblings own `bin/*`, `.github/workflows/*.yml`, `AGENTS.md`, `HANDOFF.md`, `llms.txt`, `README.md`, `docs/`.

Spec: D-035 at the tail of docs/decisions.md — read it. The operator's instruction verbatim: "the only thing my git lab should do to it is the sepration of private and public and removing .brain and things that you see in the ci of it and the teleframe-private will have the full repo but the things happens in public teleframe".

WHAT THE ORIGINAL BRIEF DEMANDED — verify each against the file on disk, and fix what is wrong:
 1. `stages:` contains ONLY `publish` and `live` (plus whatever the preserved lanes need). The cold verification stages (guard/verify/regen/host-install/pg/mysql/agent-verify/mirror) are GONE — GitHub Actions owns them now (`.github/workflows/verify-php.yml`, `db-tracks.yml`, `regen-gates.yml`, `security.yml`).
 2. A `publish-public` job that runs `php bin/check-public-surface.php` then `bash bin/export-public-repo.sh`, prints instructions, carries a `resource_group` (two publishes must never race), and contains NO session string and NO credential. Comment why GitLab still has this job: the public tree is produced from the full private repo, so the split has exactly one producer.
 3. THE FIVE LIVE-CREDENTIAL LANES PRESERVED VERBATIM — `warm-live-host`, `.opencode-agent`, `opencode-read`, `opencode-write`, `opencode-verify` — with their `script`, `variables`, `environment`, `rules`, `needs`, `timeout`, `resource_group`, `before_script`, `artifacts` AND every explanatory comment. They stay because they hold a real Telegram session string and a PUBLIC repo's GitHub-hosted runners must never be able to reach one — that is what `bin/scan-credentials.php` exists to prevent. Use `timeout -k 5 30 git diff .gitlab-ci.yml` and check the deletions: every `-` line must be a stage/job that was SUPPOSED to go. A deletion inside the five preserved lanes is a bug you must fix.
 4. `mirror-github` is DELETED; its publish role is now `publish-public`.
 5. The header comment states what GitLab is now for, lists what moved to GitHub Actions and WHERE, and says this file is the private repo's and is never published.
 6. `.gitattributes` — a commented block marking every private-only path with `merge=ours` (git's BUILT-IN merge driver, no config needed) so the public branch's strip commit cannot delete private files when public `main` merges back. Private paths: `.brain/**`, `.ledger/**`, `.opencode-ci/**`, `inspection-snapshot/**`, `docs/verbatim.md`, `docs/verbatim/**`, `docs/subagents/**`, `docs/evidence/**`, `docs/test-reports/**`, `docs/plans/**`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`. CRITICAL: the pre-existing `docs/verbatim.md` / `docs/verbatim/*.md` `-whitespace` lines must be INTACT — the verbatim archive is byte-for-byte by contract. Verify with `timeout -k 5 20 git diff .gitattributes` that nothing was removed.
 7. `.gitignore` — only ADDITIONS: `.ai/`, `graphify-out/`, `inspection-snapshot/`, `.ledger/`, `.brain/`, `.opencode-ci/`. Nothing removed; `vendor/`, `.env`, `composer.lock` intact. `.credential-guard-baseline` must NOT be ignored (it is a tracked receipt). Verify with `timeout -k 5 20 git diff .gitignore` that every line is an addition.

KNOWN DEFECTS a sibling lane reported in the file you own — fix them:
 8. `warm-live-host` has the SAME extension bug the `verify-php.yml` lane just fixed: its apt list and `docker-php-ext-install` omit `libicu-dev` and `intl`, while `composer.json` requires `ext-intl`. The `|| true` on the ext-install masks it, so `composer warm` and the warm lane will fail platform requirements. Add `libicu-dev` to the apt list and `intl` to `docker-php-ext-install` — in the live lanes only, and say in a comment why (a sibling lane found it and the port of the cold lanes already carries it).
 9. The port record in `.github/workflows/verify-php.yml` cites `.gitlab-ci.yml` line ranges (`1-175`, `222-257`, `259-402`, `105-129`, `131-150`, `152-162`) that no longer exist because YOU removed those blocks. Decide and act: either (a) leave them and add a short note in the surviving "KNOWLEDGE THAT MOVED WITH THE JOBS" block saying the line ranges refer to the pre-split file at commit <the one before the rewrite> — recommended, it preserves provenance without touching a sibling's file — or (b) leave them entirely alone and just report it. You MUST NOT edit `.github/workflows/verify-php.yml`.

ALSO CHECK: the pre-existing source defects that were in scope — the "Four stages" comment that contradicted an 8-entry `stages:` list, and `docker-php-ext-install ... sockets bcmath` listing `bcmath` twice behind `|| true`. Fix both if still present.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify. Do NOT `git add`/`commit`/`push`. Do NOT delete private files from the working tree — this repo IS the private repo.

VERIFY (quote real output of each):
  timeout -k 5 20 python3 -c "import yaml;d=yaml.safe_load(open('.gitlab-ci.yml'));print('stages:',d['stages']);print('jobs:',sorted(k for k in d if k not in ('stages','workflow','variables','default','cache','image')))"
  timeout -k 5 20 git diff .gitlab-ci.yml | grep -c "^-"          # every deletion must be a job that was supposed to go
  timeout -k 5 20 git diff .gitlab-ci.yml | grep "^-" | grep -iE "warm-live-host|opencode-read|opencode-write|opencode-verify|opencode-agent"   # MUST be empty
  timeout -k 5 20 grep -c "merge=ours" .gitattributes
  timeout -k 5 20 git diff .gitattributes | grep "^-"             # MUST be empty
  timeout -k 5 20 git diff .gitignore | grep "^-" | grep -v "^---"  # MUST be empty
  timeout -k 5 20 grep -nE "resource_group|check-public-surface|export-public-repo" .gitlab-ci.yml

RETURN: the parsed structure (stages + job names); the deletion audit (count + the list of deleted job names, proving none were a preserved live lane); what you fixed in items 6-9; the `.gitattributes`/`.gitignore` add-vs-remove proof; and anything still wrong (line numbers, no fix).

I'll start by reading the spec and the three files I own, plus the diffs.

Spec read. Now the current file and the diffs.

YAML parse fails at line 515 — `!reference` tag. Let me read the whole file.

Now the deletion audit — the critical check for items 3 and 9.

Two `-` lines name preserved lanes — I must prove they're outside those lanes. Let me extract each preserved lane from both versions and diff bodies.

Both are in the top-level `default:` comment and inside `mirror-github`'s own (deleted) comment block — not lane bodies. Now a rigorous byte-level extraction of each preserved lane, comment headers included.
