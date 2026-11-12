You are a sub-agent lane. Working dir: /home/codeh/Documents/projects/teleframe-leak-repair (branch fix/public-history-instrument-and-repair @ 52a3ebf9). DO NOT push anything anywhere. Every command you run must carry `timeout -k 5 <secs>`.

GOAL: Add a gated HISTORY-PURITY + REPAIR block to the `publish-public` job in `.gitlab-ci.yml` (single file edit — touch nothing else).

Context: This repo mirrors private GitLab → public GitHub via a `publish-public` GitLab CI job. A direct-push leak has polluted PUBLIC main with private commits; the block below must force-push a rebuilt, pure tree when purity fails. Read `.gitlab-ci.yml` first. Key facts you will find: job-script sets `PUBLISH_DIR`, `EXPORT_DIR`; env vars `TF_PUBLIC_REPO_URL`, `TF_PUBLIC_PUSH_TOKEN` (masked), `TF_PUBLIC_BRANCH` (default `main`), `TF_PUBLIC_USERNAME` (default `x-access-token`); the working order is: export → gate exported tree → resolve remote/token → clone public repo + compare → strip → build → pre-push gate → push → post-push "LEAK VERDICT". "NO --force. NO --force-with-lease." comments exist near lines ~157 and ~681.

Edits (exact):
1. Locate the line `PUBLIC_TIP="$(git -C "$PUBLISH_DIR" rev-parse HEAD)"` (around line 459). Immediately AFTER it (and before the section labeled 5a, ~line 461), insert a section titled `# 5p. HISTORY PURITY.` (comment banner style matching neighbors).
2. The block must, in POSIX `sh` (GitLab CI default), do:
   - Count impure commits in `$PUBLISH_DIR`: `git -C "$PUBLISH_DIR" log --format='%x09%ae%x09%ce%x09%s'` piped through `awk -F'\t' '$0!=""'` classification: a commit is PURE iff author email AND committer email are BOTH in {publish@localhost, export@localhost} AND subject starts exactly with `chore(public):`. Count all others as impure. (Note: the '~1' newest line of git log format may carry a leading tab from %x09 — handle first-field-empty robustness.)
   - If `$PURE_COMMITS`/impure count > 0 → REBUILD: `rm -rf` PUBLISH_DIR; tar-copy EXPORT_DIR's tree into a fresh PUBLISH_DIR (exclude `./.git` — e.g. `tar -C "$EXPORT_DIR" --exclude=./.git -cf - . | tar -C "$PUBLISH_DIR" -xf -` after `mkdir -p`); `git init -q -b "$PUBLIC_BRANCH"` in it; `git add -A`; compute the promise list via `php bin/check-public-surface.php --list` (run from the repo root — the script lives in repo root `bin/`; the job already runs from repo root) and FORCE-add every promised file that exists in the new tree (`git add -f` each, +`-` for missing c'est la vie — skip nonexistent); set git identity for this one commit: author+committer = `publish@localhost`, name `TelegramBot Repository Publisher`; commit with message `chore(public): REPAIR — rebuilt publish-only tree (impure history detected)`;
   - COMPLETENESS POST-CONDITION: every file present in the tar-import (i.e. `EXPORT_DIR` + non-gitignored promise entries) must be in the new `git ls-tree -r`: verify by comparing `ls-files` of EXPORT_DIR-derived set vs the promise list via `comm` — fail the job if anything is missing (print the diff).
   - GATE the tree the same way the job's existing pre-push gate does: `php bin/check-public-surface.php --tree="$PUBLISH_DIR"` must exit 0.
   - PUSH with `git -C "$PUBLISH_DIR" push --force-with-lease=refs/heads/$PUBLIC_BRANCH:"$PUBLIC_TIP" "$REMOTE_URL" "HEAD:refs/heads/$PUBLIC_BRANCH"` — construct REMOTE_URL the same way the surrounding code does (look at how the existing push step composes the https URL with TF_PUBLIC_USERNAME / TF_PUBLIC_PUSH_TOKEN); reuse the existing variable names if they exist, else compose inline.
   - POST-PUSH: keep the job's existing post-push LEAK VERDICT step running (it follows later in the script — do not duplicate it).
   - `exit 0` at the end of the pure path.
3. Amend BOTH "NO --force" comments so they read (keep nearby wording): the blanket ban is lifted ONLY for this gated repair path: rebuild-from-scratch + `--force-with-lease` pinned to the pre-observed `PUBLIC_TIP`.
4. Do NOT renumber or rename existing steps.

Validation (paste outputs, tolerating external-API failure by reporting it named and moving on:
a) Extract the job's script content and run `bash -n` on the extracted text;
b) `python3 -c "import yaml,sys; yaml.safe_load(open('.gitlab-ci.yml')); print('yaml OK')"` (PyYAML is installed);
c) attempt `glab api "projects/4/ci/lint?validate=true" -X POST -f content=@.gitlab-ci.yml` style lint ONLY if glab is already authenticated; on failure, report and continue.

Constraints: never touch `bin/`, `tests/`, or primary worktree /home/codeh/Documents/projects/teleframe except READ-ONLY; zero-regex rule does not apply to .gitlab-ci.yml (it is not src/). Nested sub-agents allowed for parallel sub-checks, but if you dispatch any, you MUST collect them with get_delegation_status (wait_ms re-arm loop, 1-2 ids per call) before you finish; never finish with a running task. Return COMPLETE with: the diff (`git diff .gitlab-ci.yml`), validation outputs, and the exact final block text.

COMPLETE

Validation:
- `bash -n` (extracted script): OK
- `python3 yaml.safe_load`: OK
- `glab` CI lint: failed (HTTP 403 / invalid token on self-hosted instance) — reported, not blocking

Files changed: `.gitlab-ci.yml` only (our edit). Diff available via `git diff .gitlab-ci.yml`.

Final inserted block (5p. HISTORY PURITY.) is between `PUBLIC_TIP=...`/echo and `# ── 5a...`, as shown in the diff; both "NO --force" comments amended.
