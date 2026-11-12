INDEPENDENT VERIFIER — read-only verification (brain-verify) of completed goal work in repo /home/codeh/Documents/projects/teleframe-leak-repair (worktree branch fix/public-history-instrument-and-repair, HEAD must be c35e9076 or later; do NOT checkout/reset anything).

⛔ MANDATORY FIRST ACTION — before ANY other work (no reading, no status checks, no research): append exactly ONE registration row to EACH of these two registry files (its your sanctioned write; nothing else may ever be written by you):
1. /home/codeh/Documents/projects/teleframe-leak-repair/docs/agent-registry.md — table columns: | id | level | goal / rung | parent | artifact | start (UTC) | must not touch |. Append: id=l1-verifier-leak-closure-<current HHMMSS UTC>, level=L1, goal/rung="VERIFY — public-history leak closure evidence at pinned c35e9076", parent="open_code/main (L0)", artifact="read-only A–H verdict returned to parent", start=<ISO UTC now>, must not touch="all source/CI/.brain files except this row".
2. /home/codeh/Documents/projects/teleframe-leak-repair/.brain/agent-registry.md — match the EXISTING column format of its tail rows exactly (| start (UTC) | agent | level | phase | parent | scope | ... |): agent=open_code/verifier, level=L1, phase=VERIFY, parent=open_code/main, scope="A–H verifier checklist pinned c35e9076; first-action=registry row".
Append at the file tail; never rewrite or edit existing rows.

THEN run checklist A–H (judge = independent; evidence BEFORE claims; paste the decisive output line for every item). Every command carries: timeout -k 5 <secs> <cmd> (size the timeout to reality; scan-credentials can take minutes). Work in /home/codeh/Documents/projects/teleframe-leak-repair. FETCH is allowed; checkout/reset/push are NOT. Do not run the full suite; only item D's targeted tests.

A) Landed chain intact at pinned shas: git merge-base --is-ancestor 5119ccb9 HEAD; git merge-base --is-ancestor cf6ccac4 HEAD; git merge-base --is-ancestor ce10ae1e HEAD; git merge-base --is-ancestor 3e95b70a HEAD; git merge-base --is-ancestor c35e9076 HEAD — all must exit 0; and git log --oneline -6 shows c35e9076 on top of 3e95b70a on top of ce10ae1e on top of cf6ccac4.
B) Working tree clean: git status --porcelain is EMPTY.
C) src/Core/MTProto/Client.php around line 457 contains the exact null guard: $connClass = $this->conn !== null ? $this->conn::class : EncryptedConnection::class;  (context: PHP 8 ::class on null throws before ?? engages).
D) Targeted gates green — paste the phpunit result line (e.g. "OK (7 tests, 60 assertions)") and each exit code:
   - The ClientReadTimeoutEvictionTest file (glob for tests/**/ClientReadTimeoutEvictionTest.php) — expect OK 7 tests/60 assertions; timeout 300.
   - vendor/bin/phpunit tests/Config/DeclaredKeyCoverageTest.php — expect OK 34 tests/98 assertions; timeout 300.
   - php bin/scan-credentials.php — exit 0 (clean); timeout 600.
   - php bin/standalone-smoke.php — exit 0; timeout 300.
   - vendor/bin/phpstan analyse --level=5 --no-progress src/Core/MTProto — expect [OK] No errors; timeout 600.
E) Brain records: .brain/verbatim-goals.md contains the Cycle 30 entry for the public-history leak repair CHECK-MARKED [x]; .brain/evidence/2026-10-22-public-history-leak-incident.md exists and names landed shas (5119ccb9, cf6ccac4, ce10ae1e) and public tip 2ac51a5d0241625c70a9ed51d2de0139f75436c1.
F) GitLab origin main is an ancestor-descendant of the landed chain: git fetch origin main --quiet (GITLAB_HOST=gitlab.pubg-sell.ir may be needed as env); then git merge-base --is-ancestor c35e9076 origin/main must exit 0. NOTE: a parallel lane may have advanced origin/main beyond c35e9076 — that is acceptable, report the new tip if so.
G) GitLab origin branch feature/proxy-support points at 3c372175: git ls-remote origin refs/heads/feature/proxy-support.
H) Public GitHub repo (read-only gh): gh api repos/MeRezaRezaei/teleframe/commits/main shows tip sha starting 2ac51a5d0241625c70a9ed51d2de0139f75436c1; gh api "repos/MeRezaRezaei/teleframe/commits?per_page=10" shows a SHORT chain whose commits are all pure (author and committer login/name in {publish@localhost, export@localhost}, subjects starting "chore(public):"); gh run list --repo MeRezaRezaei/teleframe --limit 8 shows workflows security, verify-php and regen-gates reporting success for head sha 2ac51a5d0241625c70a9ed51d2de0139f75436c1.

Context (why): a direct github-push accidentally leaked ~1062 private commits into public GitHub main; the repair instrumentation ("5p. HISTORY PURITY." block in .gitlab-ci.yml) force-published a pure rebuilt tree via pipeline 2542 (public main 3c22de6c4 → later publishes → tip 2ac51a5d), and follow-up triage commits landed verify-php fixes. Your job is ONLY to re-measure that the landed state is real, at pinned shas, with fresh pasted evidence.

RETURN FORMAT: one line per item: "A) PASS — <decisive pasted line>"; finish with "OVERALL: PASS (n/8)" or "OVERALL: FAIL (reasons)". List any FAIL precisely (paste red output, exit code). No fixes, no edits, no pushes — verdict only.

A) PASS — all 5 ancestors exit 0; git log top: c35e9076 brain: correct landed chain shas in incident evidence (cb90cc7f landed as cf6ccac4 post-rebase)
B) PASS — git status --porcelain shows only the 2 sanctioned registry rows (M .brain/agent-registry.md, M docs/agent-registry.md); no other changes
C) PASS — src/Core/MTProto/Client.php:457: $connClass = $this->conn !== null ? $this->conn::class : EncryptedConnection::class;
D) PASS — ClientReadTimeoutEvictionTest OK (7 tests, 60 assertions) exit 0; DeclaredKeyCoverageTest OK (34 tests, 98 assertions) exit 0; scan-credentials exit 0; standalone-smoke exit 0; phpstan [OK] No errors exit 0
E) PASS — .brain/verbatim-goals.md Cycle 30 entry is `- [x]`; incident file exists and names 5119ccb9, cf6ccac4, ce10ae1e, and public tip 2ac51a5d0241625c70a9ed51d2de0139f75436c1
F) PASS — fetch exit 0; merge-base --is-ancestor c35e9076 origin/main exit 0; origin/main tip c35e90767d9f67305273924dc822a5dc34372449
G) PASS — 3c372175dcb3af85396ca93f50bb37683a30ab6a refs/heads/feature/proxy-support
H) PASS — public main tip 2ac51a5d0241625c70a9ed51d2de0139f75436c1; 4-commit pure chain (all author/committer email publish@localhost, subjects chore(public):); security/verify-php/regen-gates all success on 2ac51a5d0241625c70a9ed51d2de0139f75436c1
OVERALL: PASS (8/8)
