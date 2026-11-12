## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

---

## Your task

You are lane `RESIDUE-RECONCILE`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. You must NOT expand into a neighbouring lane's files and you must NOT re-decide the goal. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 helpers (they may nest to L3) for read-only investigation AND for bounded sub-suite runs; the files in YOUR OWNERSHIP SECTION are yours alone and no child may write them.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read your section (Task 5) plus "Global Constraints" before starting.

**MANDATORY FIRST ACTION** (registration gate), before reading anything, before any research, before any thinking out loud: append ONE row to `docs/agent-registry.md` with agent id `RESIDUE-RECONCILE`, `L1`, rung `execute`, parent `teleframe-L0`, your assigned artifact (the paths below), your start time, and that timestamp. If you do not know your own session id, state it in your first message and continue anyway.

FILES YOU OWN (nobody else may write these) — 12 paths of UNVERIFIED residue inherited from a lane that died mid-audit:
- `src/Schema/Mirror/MirrorFactWriter.php` (modified)
- `src/Schema/Mirror/MirrorTableResolver.php` (modified)
- `tests/Backfill/CrawlReachesMessageIdOneTest.php` (modified)
- `tests/Backfill/MultiEndpointHistoryLandsTest.php` (modified)
- `tests/Backfill/CrawlToMessageIdOneCases.php` (untracked)
- `tests/Backfill/MultiEndpointHistoryLandsCases.php` (untracked)
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (modified)
- `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` (untracked)
- `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (untracked)

**THE SITUATION: this residue is UNVERIFIED. DO NOT TRUST IT AND DO NOT COMMIT IT AS-IS.** A dead lane wrote it; a dead lane wrote no tests proving it. All paths pass `php -l` (syntax only). Your job is to decide KEEP or REVERT, per path, with evidence.

CRITICAL SAFETY NOTE: these paths touch the **ingest write path** and **rejected-row accounting**. Both are safety-critical. Step 4 below is not optional.

YOUR STEPS:
1. `git diff` each modified path and understand what the change actually does. For untracked paths, read them. Do not skim — understand.
2. Run the covering suites:
   - `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Backfill 2>&1 | tail -30` (background it with `nohup … > /tmp/residue-backfill.log 2>&1 &` if it exceeds 120s — `tests/Ingest` alone exceeded 1500s in this repo, so bound and background generously)
   - `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/FabricatedMediaKeyTest.php 2>&1 | tail -20`
   - `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/RejectedRowCostsOneRowTest.php 2>&1 | tail -20`
3. Run the MySQL half: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php 2>&1 | tail -30`. NOTE: lane `MYSQL-HARNESS` is repairing a separate defect in `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` in parallel — that file is NOT yours. If your MySQL half fails with `1050 Table already exists`, that is THAT defect: record it, do NOT edit `UpdateIngestor.php`, do NOT weaken your assertions. Report the blockage with exact error text.
4. **HAND-CHECK THE SAFETY-CRITICAL PROPERTIES BY HAND — mandatory, not delegable to a test.** Write your own throwaway verification script under `/tmp` (never inside the repo) and show the evidence:
   (a) REJECTED-ROW ACCOUNTING: a rejected row must cost exactly ONE row and must NOT silently become a NULL/fabricated foreign key. Prove `FabricatedMediaKeyTest` and `RejectedRowCostsOneRowTest` actually assert this, and prove it by hand with your own script.
   (b) FABRICATED MEDIA KEY: prove a fabricated media key is REJECTED, not accepted with a made-up key.
   (c) Write-path integrity: confirm the `MirrorFactWriter`/`MirrorTableResolver` change cannot make a real Telegram insert produce a row pointing at a nonexistent parent.
   If you cannot prove a property, SAY SO explicitly — an unproven property is a finding, not a pass.
5. **PROVE ANY TEST YOU KEEP CAN FAIL.** For each test you decide to keep, break the production behaviour it guards (in a scratch copy or by a temporary edit you then revert), confirm the test goes red, restore, confirm green. A test inherited from a dead lane has never been shown to guard anything.
6. Decide KEEP or REVERT **per path**, with the evidence for each decision stated. State plainly which paths you reverted.

HARD RULES THAT BIND YOU:
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, seconds sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Long runs are NOT for your terminal. Minutes-long runs go to GitLab CI via `glab` (host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Fire it and CONTINUE; never claim a pipeline green without having observed it.
- An external failure (429, dropped stream, provider timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, `git checkout`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch only your own paths — and when you revert a path, revert ONLY that path with `git checkout -- <that one path>`, never broadly.
- **DO NOT `git add -A` or `git checkout .`** — one such mistake already swept a live lane's in-flight work into another's commit on this branch.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/**` is on the allow-list; `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape, a join column list or a constructor list into a test or gate. Every shape comes from executing the shipped migration, from `MirrorCatalog`, or from `TlParser::parseFile()`.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass. If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in the docblock.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK (this is what I collect): a per-path KEEP/REVERT table with the evidence for each, the by-hand verification output for all three safety properties, the prove-it-bites result per kept test, the suite results honestly as ran-or-skipped, and every property you could NOT prove. **A report without a file on disk is not evidence.**

I'll start with the mandatory registration gate.

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

Registered. Now reading the plan section and the residue.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: The run was interrupted mid-task (task reported status=canceled with "Result no longer cached"). Registry row for RESIDUE-RECONCILE is present, so the lane came alive; the 12 residue paths you own are still present and still unverified in the working tree. Pick your original Task 5 back up where you stopped.

Registry row is present. Continuing from where I stopped — reading the production diffs first.

Production diff is comment-only in one hunk each. Verifying that mechanically.

Production changes are **comment-only** — no runtime change. Now the test residue.

Extraction is count-faithful (5/41 and 4/27 preserved). Now the seam contract and the remaining new files.

Faithful extraction into a `trait`. Launching the long Backfill suite in background now, then reading the seam contract while it runs.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run
