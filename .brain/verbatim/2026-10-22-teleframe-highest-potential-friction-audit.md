You are a NEXT-GOAL EXTRACTION agent for the Teleframe project (a Telegram MTProto engine + Laravel consumer layer). This is a READ-ONLY analysis task. Do NOT modify any file. Do NOT commit, push, or run destructive commands.

# Your specific lens: FRICTION — the highest-potential thing in the project that is silently broken, rotting, or unverified
The operator's doctrine (LAW 6) says that when goal extraction returns nothing new, the agent must hunt the project's highest-potential FRICTION and fix it: failing/dead code paths, stale docs contradicting the code, a gate that cannot fire, a silently rotting workflow, duplicated logic, an untested critical path, a TODO that outgrew its issue.

# Read
1. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim/` — the dated raw verbatim files, newest FIRST (2026-10-22 back to 2026-10-01), then older ones as needed. The newest verbatims carry the operator's most recent priorities.
2. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim.md` — cumulative raw archive (9.9 MB) for cross-checking.
3. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim-goals.md` — the goals index (12117 lines); what is already check-marked is DONE, not friction.
4. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim-coverage.md`, `.brain/what-has-been-done.md`, `.brain/repo-status.md`, `.brain/decisions.md` (skim).

# Hunt friction IN THE PROJECT (read it, do not guess)
- Repo: `/home/codeh/Documents/projects/teleframe-leak-repair` (branch `fix/public-history-instrument-and-repair`, HEAD `ac0b174a` == GitLab `origin/main`).
- WEB-proxy feature worktree: `/home/codeh/Documents/projects/teleframe-web-proxy` (branch `feature/proxy-support`, HEAD `3c372175`).
- Look for: gates that silently pass (a check that can never fail), docs asserting things the code no longer does, dead code paths, duplicated logic, untested critical paths, TODOs without issues, workflows that rot.
- Candidate you may verify first: `bin/scan-credentials.php` DEGRADES in a LINKED GIT WORKTREE — `bin/scan-credentials.php:376` does `$isCheckout = is_dir($root.'/.git')`, and in a linked worktree `.git` is a FILE, so the gate silently switches to a tree-only recursive walk and NEVER scans git history (the exact place the 2026-09-14 leak lived). Confirm or refute this by reading the file and by running `php bin/scan-credentials.php` from the web-proxy worktree and reading its summary line ("history NOT SCANNED (no git checkout at --root)"). If true, quantify the blast radius and check whether CI ever runs it from a linked worktree.

# Rules
- One finding, not a list. Rank by blast radius x likelihood x cheapness and take the WORST one, not the first-found.
- Cite the operator's raw words when the verbatim asked for it; otherwise cite the project evidence (file:line, commit sha).
- If you cannot substantiate a friction with evidence, say so and return `no other goal`.

# Return format (plain text, no markdown file)
FRICTION: <one sentence naming the defect>
VERBATIM SLICE (if the operator asked for it): <file:date> — "<quoted words>"
EVIDENCE: <file:line / commit shas / command output>
BLAST RADIUS: <what breaks, and how silently>
NEXT ACTION: <one concrete step>
OR: `no other goal`

FRICTION: `bin/scan-credentials.php` degrades to a tree-only recursive walk in any linked worktree because `.git` is a file there, so the history axis (the exact place the 2026-09-14 leak lived) is never scanned and the gate still exits 0.
VERBATIM SLICE (if the operator asked for it): n/a — substantiated by project evidence, not by a verbatim ask.
EVIDENCE: `teleframe-web-proxy/bin/scan-credentials.php:376` still reads `$isCheckout = is_dir($root.'/.git');` (pre-fix); running it from that worktree prints `credential-guard: clean (5929 files scanned (recursive walk (no git checkout)), … history NOT SCANNED (no git checkout at --root))` with exit 0, while the same scanner from `teleframe-leak-repair` (which carries the `5119ccb9` pointer-file fix) scans `1203 of 1203 commits` and reports `history scanned`. `git worktree list` shows three teleframe worktrees, all linked (`.git` is a file).
BLAST RADIUS: a linked-worktree scan examines 0 of 1203 commits and reports clean, so a credential sitting in history is invisible; the fix exists on main but the stale `feature/proxy-support` checkout (ancestor `3c372175`) still ships the pre-fix scanner, creating a regression risk on merge/re-run and a false green for anyone scanning from a worktree.
NEXT ACTION: propagate the `.git`-pointer handling from `teleframe-leak-repair/bin/scan-credentials.php:376-400` into the web-proxy worktree's copy (or retire that stale worktree, since `feature/proxy-support` is already merged), then re-run `php bin/scan-credentials.php` from that worktree and confirm it prints `history scanned`.
