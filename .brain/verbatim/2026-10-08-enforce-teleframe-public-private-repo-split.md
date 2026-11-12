You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (y own exactly this, nobody else's): Make the private/public split between two repos MECHANICAL and ENFORCED, and reduce `.gitlab-ci.yml` to only what GitLab is still allowed to do.

BACKGROUND — the decision you are implementing (recorded as D-035 in docs/decisions.md, read it, lines near the end):
- GitHub Actions becomes the ONLY verification CI runner (other lanes in this wave are porting it).
- GitLab keeps the full private repo and is reduced to: (a) the job that publishes the sanitized public tree to GitHub, and (b) the LIVE-CREDENTIAL lanes, which MUST stay here and can never run on public GitHub runners because they hold a real Telegram session string (the credential guard exists precisely because that string must never be reachable by a public repo's CI). The lanes are `warm-live-host` (.gitlab-ci.yml:749), `.opencode-agent` (:841), `opencode-read` (:893), `opencode-write` (:936), `opencode-verify` (:1031). PRESERVE ALL FIVE VERBATIM — do not summarise, do not drop comments. Delete `mirror-github` (:1169) and every cold verification lane, because other agents are replacing them on GitHub.
- The public repo is produced by an explicit ALLOWLIST manifest, never a denylist.

YOU OWN EXACTLY THESE FILES — touch nothing else:
  .gitlab-ci.yml
  .gitignore
  .gitattributes
  bin/public-manifest.txt          (new)
  bin/check-public-surface.php     (new)
  bin/export-public-repo.sh        (new)
Other agents own .github/workflows/*.yml, AGENTS.md, HANDOFF.md, llms.txt, README.md, docs/verbatim*. DO NOT touch those.

FACTS I ALREADY MEASURED — use them, do not re-derive:
- `git ls-files | wc -l` = 5568 tracked files: src 4312, tests 661, docs 442, .ledger 38, inspection-snapshot 33, bin 31, .brain 11, tgweb-patches 5, examples 5, .github 4, schema 3, ci 3, .opencode-ci 2, plus ~12 root files.
- PRIVATE-ONLY paths that are currently tracked and MUST NOT be in the public tree: `.brain/` (11), `.ledger/` (38), `.opencode-ci/` (2), `inspection-snapshot/` (33), `docs/subagents/` (218), `docs/verbatim/` (42), `docs/evidence/` (25), `docs/test-reports/` (2), `docs/plans/`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `HANDOFF.md`, `.warm-ledger.json`, `.credential-guard-baseline`.
- Verify each of those yourself with `timeout -k 5 30 git ls-files <path>` and INSPECT the content of the docs/ ones before classifying them. Anything that names a credential, a machine, an internal decision or the operator's own words is private. If in doubt, read it and decide — do not guess from the directory name.
- Currently `.gitignore` ignores `.superpowers/`, `.openclaude/`, `.opencode/`, `vendor/`, `.env`, `composer.lock`, `schema/audit-report.md`, `schema/ddl/`, `MadelineProto.log`, `packages/*/vendor/`, `bootstrap/cache/`, `tgweb/`, `storage/logs/*.log`. It does NOT ignore `.ai/` (73 MB on disk), `graphify-out/` (119 MB), `inspection-snapshot/`, `.ledger/`, `.brain/`. Add the untracked ones that are internal/derived.
- The GitHub repo MeRezaRezaei/teleframe is currently PRIVATE (`gh api repos/MeRezaRezaei/teleframe` → private:true). `gh` is authenticated with scopes repo+workflow.
- GitLab remote is `gitlab` = https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe.git ; GitHub remote is `origin`.

DELIVERABLES:

1) `bin/public-manifest.txt` — the single source of truth allowlist. One glob pattern per line, `#` comments allowed, listing everything that is PUBLIC. It must cover src/, tests/, bin/, schema/, ci/, tgweb-patches/, examples/, composer.json, phpunit.xml.dist, phpstan.neon.dist, check-contract.php, bootstrap/, LICENSE, README.md, CONTRIBUTING.md, SECURITY.md, CHANGELOG.md, .github/, .gitignore, .gitattributes, and the public subset of docs/ that you verified. Document AT THE TOP of the file, as comments: why an allowlist and not a denylist; how to add a path; and that any addition needs a stated reason.

2) `bin/check-public-surface.php` — the gate. Plain PHP 8, zero regex (`preg_*` is BANNED outside src/Laravel, src/Schema, src/Bot — this file is in bin/ so treat it as strictly zero-regex; use `fnmatch()` and string functions). It must:
   - read `bin/public-manifest.txt`;
   - walk the tracked files (`git ls-files -z` via proc, or a tree walk — your call, document which);
   - FAIL (exit 1) listing every tracked path NOT matched by the manifest, grouped, with counts;
   - PASS (exit 0) with a one-line summary like "public surface OK: N tracked files, 0 outside the manifest";
   - be runnable locally: `timeout -k 5 60 php bin/check-public-surface.php`. Exit code 2 = usage error, 1 = violations, 0 = clean. Print the exit-code contract in `--help`.
   VERIFY IT RUNS AND THAT IT CURRENTLY FAILS on the unstripped tree (that failure is the proof the gate works). Report the exact count of files it flags.

3) `bin/export-public-repo.sh` — the producer. `bash -n` clean. It must build the public tree from the allowlist into a target dir (default `/tmp/teleframe-public`, override with $1) using `git archive` per path or a copy, then `git init` a fresh repo there, commit, and print the exact `git push --force` command the operator runs manually to `origin`. It must REFUSE to run if `bin/check-public-surface.php` fails first. It must also emit a `PUBLIC.md`? No — keep it to one file, no extra artifacts. Add `set -euo pipefail`.

4) `.gitlab-ci.yml` — rewrite to ONLY:
   - stages: `publish` and `live` (plus whatever the 5 preserved live lanes need).
   - a `publish-public` job that runs `php bin/check-public-surface.php` then `bash bin/export-public-repo.sh`, and prints instructions. It must NOT contain a session string, and it must have a `resource_group` so two publishes cannot race.
   - the five preserved live lanes, byte-faithful in their `script`/`variables`/`environment`/`rules`/`needs`/`timeout`/`resource_group`, with a header comment explaining WHY they remain on GitLab (public GitHub runners must never see a session string).
   - KEEP the long explanatory comment blocks that apply to the preserved lanes. They are institutional knowledge; a job that keeps the command and loses the reasoning is a regression.
   - Validate: `timeout -k 5 20 python3 -c "import yaml,sys; yaml.safe_load(open('.gitlab-ci.yml'))"` must pass.

5) `.gitattributes` — do NOT remove the existing `-whitespace` markings (docs/verbatim files are byte-for-byte by contract). APPEND a clearly-commented block marking every private-only path with `merge=ours`, so that when the public branch's strip commit deletes them, merging public `main` back into the private repo does not delete them. Add one comment line explaining that `merge=ours` is git's built-in driver and why per-path is the correct scope.

6) `.gitignore` — add the internal/derived untracked paths (`.ai/`, `graphify-out/`, `.opencode-ci/`, `.ledger/`, `.brain/`, `inspection-snapshot/`) WITHOUT breaking anything already ignored. Keep `.credential-guard-baseline` TRACKED (the gate reads it) — do not ignore it; if you think it should be private-only, say so in your report instead, because the repo's own AGENTS.md says it is a receipt, not a suppression list.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, composer verify, or any build — minutes-long work belongs in CI. Do NOT `git add`, `git commit`, or `git push`. Do not delete or move the private files from the working tree — the LOCAL repo IS the private repo; the strip happens at publish time, never on disk here.

VERIFY BEFORE REPORTING (run these, quote real output):
  timeout -k 5 60 php bin/check-public-surface.php ; echo "exit=$?"
  timeout -k 5 20 bash -n bin/export-public-repo.sh && echo "shell syntax OK"
  timeout -k 5 20 python3 -c "import yaml; d=yaml.safe_load(open('.gitlab-ci.yml')); print('jobs:', sorted(k for k in d if k not in ('stages','workflow','variables','default','cache')))"
  timeout -k 5 30 bash bin/export-public-repo.sh /tmp/teleframe-public-check  (this may fail on the unstripped tree — that is CORRECT; report exactly what it printed)

RETURN (concise, no preamble): files written; the manifest's public/private split counts; the gate's current violation count; any private path you re-classified after reading it and why; anything outside your file list you found broken (file:line, no fix).

I'll start by reading the decision record and inspecting the paths I need to classify.

Reading the decision now. Dispatching a read-only classification wave in parallel while I take the `.gitlab-ci.yml` surgery.

Drafting the gate while the classification wave runs.
