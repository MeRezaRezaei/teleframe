You are a NEXT-GOAL EXTRACTION agent for the Teleframe project (a Telegram MTProto engine + Laravel consumer layer). This is a READ-ONLY analysis task. Do NOT modify any file. Do NOT commit, push, or run destructive commands.

# What you must do
Extract the SINGLE most concrete NEXT dynamic goal for this project from the operator's RAW VERBATIM ARCHIVE, against the project's CURRENT reality.

# Read (all of it, end to end — the archive is the fixed point; the last file may say only "continue")
1. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim/` — every dated verbatim file in chronological order (2026-09-03 … 2026-10-22). They are large; read them fully with offset/limit paging. Do NOT skip to the last one.
2. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim.md` — the cumulative raw archive (9.9 MB). Use it to cross-check and to read any block you could not fit from the dated files.
3. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim-goals.md` — the goals index (12117 lines): what has already been extracted and check-marked. A goal already check-marked is NOT a next goal.
4. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/verbatim-coverage.md` — the coverage ledger (which verbatim chunks are done / in-progress / remaining / deferred).
5. `/home/codeh/Documents/projects/teleframe-leak-repair/.brain/master-goal.md`, `.brain/what-has-been-done.md`, `.brain/repo-status.md`, `.brain/decisions.md` (skim) for orientation.

# Read the PROJECT too (extraction against an unread project is fabrication)
- The repo: `/home/codeh/Documents/projects/teleframe-leak-repair` (branch `fix/public-history-instrument-and-repair`, HEAD `ac0b174a` == GitLab `origin/main`).
- The WEB-proxy feature worktree: `/home/codeh/Documents/projects/teleframe-web-proxy` (branch `feature/proxy-support`, HEAD `3c372175`).
- `src/` layout: `src/Core/MTProto` (wire), `src/Core/Schema`, `src/Core/Methods`, `src/Bot`, `src/Laravel`, `src/Teleframe/{AccountLifecycle,Ingest,Bus,Daemon,Backfill,Backup,Control,BotMap,Identity,Message,Mirror,Realtime,Repositories,Stage,Store,Testing,Vault}`, `src/Teleframe/Handler`.
- Verify claims with `git log --oneline`, `ls`, and grep. Cite `file:line` or a commit sha for every claim you make about reality.

# Reality already achieved (so you do not re-propose it)
- Public-history leak repair (Cycle 30) landed: guard `src/Core/MTProto/Client.php:457`; leak-fix chain `5119ccb9 → cf6ccac4 → ce10ae1e → 3e95b70a → c35e9076` all ancestors of `origin/main`; public mirror tip `2ac51a5d` with GitHub CI all green.
- Cycle 29 WEB proxy support landed: merge `5f90890f`, finalize `06b6f77c`, evidence `.brain/evidence/2026-10-22-web-proxy-finalize.md`.
- Independent verifier gate registered (8/8 PASS), commit `1e21b943`.
- Goal-plugin audit-harness defects found and fixed (plugin config-hook absence, dead verifier model, process-start agent definition load) — commits `da3b1522`, `4834db92`, `ac0b174a`.

# Rules
- The goal must come from the verbatim's own words (quote them), not from your summary of your summary.
- If the archive and reality yield nothing new, return EXACTLY: `no other goal` (plus at most three lines of what you checked and why you are sure).
- Otherwise return ONE goal: (a) the verbatim slice it comes from (file + date + quoted words), (b) the objective in the operator's own terms, (c) concrete success criteria, (d) the project evidence (file:line / commit sha) that shows it is NOT yet done, (e) the smallest concrete next action.
- Prefer the highest-value remaining item, not the first one you find. Rank by blast radius x likelihood x cheapness.

# Return format (plain text, no markdown file)
VERBATIM SLICE: <file:date> — "<quoted words>"
OBJECTIVE: <one paragraph>
SUCCESS CRITERIA: <bulleted, each checkable>
EVIDENCE IT IS NOT DONE: <file:line / commit shas>
NEXT ACTION: <one concrete step>
OR: `no other goal`

VERBATIM SLICE: `.brain/verbatim.md:81314` (2026-10-20 main-agent note) — *"store the rsult of test in .brain and anchor to it as the next thing we should fix as the goal for /verbatim-goal-anchoring set goal and resume it"* (plus `.brain/verbatim/2026-10-22-public-history-leak.md` — *"due to continuous upstream failure we are in a hurry and I need you to get back and do the work using nested subagents in parallel and just dont care about any external failures"*)

OBJECTIVE: Make every Schema mutation slice measurable — finish the three slices that still carry 0/0 placeholder baselines (schema-mirror, schema-core, schema-handler) so the master goal "Fix mutation testing hollow runs" (Bus scope already closed at 94.5% MSI) can close. Each slice must be measured from JUnit, suites kept under 100s (pruning done in a7eca375), survivors killed, and each baseline regenerated in infection-baseline.json.

SUCCESS CRITERIA:
- schema-mirror, schema-core, schema-handler each carry a measured total/killed in infection-baseline.json (no "placeholder until first measured run").
- Initial test phase of each slice finishes under 100s.
- Covered MSI ≥80% and skip share <5% per slice.
- CI mutation gate runs entity + bus + ingest + all four schema slices.

EVIDENCE IT IS NOT DONE:
- infection-baseline.json: schema-mirror/schema-core/schema-handler are 0/0 placeholders (generated 2026-10-21).
- infection/schema-{mirror,core,handler}/ hold only phpunit.xml — no summary, no run.
- .brain/verbatim-goals.md:12117 — unchecked `[ ]` "Make every Schema mutation slice measurable … In flight in a parallel lane."
- .brain/master-goal.md — active goal, Schema scope 83% skipped (~1,633/1,963 mutants).
- Only schema-ingest measured (405/313; survivors closed by a97abdec); the other three never ran.

NEXT ACTION: Run `bin/run-mutation-gate.sh schema-mirror` to obtain the first measured Total/Killed, then repeat for schema-core and schema-handler, then regenerate all three baselines.
