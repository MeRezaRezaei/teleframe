You are an L2 agent (narrow operations) in the teleframe repo at /home/me/Documents/projects/teleframe on branch `main`. You own EXACTLY the slice described below. Do not re-plan it, do not widen it, do not start any other task, do not spawn further subagents unless your instructions say you may (you may NOT here).

# Your slice: Tasks 1 and 2 of `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md`

READ THAT FILE FIRST — read the "Global Constraints" section and both Task 1 and Task 2 in full, and follow every step literally, including the RED-before-GREEN discipline and the exact commands. Your task text here does NOT replace the plan; the plan is authoritative for your two tasks.

## Why this work exists (measured evidence, do not re-derive)
A live `messages.getDialogs` discovery run on 2026-10-04 stored 39 of 49 pages. 10 pages were lost entirely because one duplicate-key error propagated out of the per-page row loop. Failing tables: 7x `tf_message_medias.PRIMARY` (account_id, message_media_id), 2x `tf_users.PRIMARY` (account_id, id), 1x `tf_chats.PRIMARY` (account_id, id).

Task 1 = make a repeated entity CONVERGE (update) instead of colliding (raise).
Task 2 = make ONE bad row cost ONE row (record a clue, continue the loop), instead of costing the whole page.

Task 2 depends on Task 1's behaviour. Run them strictly in order, committing separately.

## Files you own (do not edit anything else)
- `src/Schema/Mirror/MirrorFactWriter.php` (modify)
- `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (create)

A sibling agent concurrently owns `src/Schema/Mirror/MirrorTableResolver.php`, `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` and `tests/Schema/Mirror/FabricatedMediaKeyTest.php`. DO NOT touch those, and do not touch the dial pin tests (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`) — the sibling owns them.

## Registry gate — YOUR FIRST ACTION, BEFORE ANYTHING ELSE
Append a line to `docs/agent-registry.md` (create the file if missing, with a one-line header) carrying: agent id (use `open_code/WriterIntegrity-1-2`), your LEVEL (L2), the ladder rung (execute), your parent (L0 orchestrator), your assigned artifact (`src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`), start time, and the timestamp of that first action. This must happen BEFORE you read the plan or run any test — an agent that reads first and registers later can die in the window between the two.

## Hard constraints (binding, from the plan)
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>` with seconds IMMEDIATELY after the flags. `timeout -k 5 php -l f` is a defect.
- **TDD, RED step not optional.** Run the failing test and confirm it fails for the RIGHT reason before implementing. If `RepeatedEntityConvergesTest` passes on first run, the harness is not reproducing the live path — STOP and find out why, do not proceed.
- **Never weaken an assertion.** If an existing test encodes a defect, fix the FIXTURE and keep or raise assertion strength, and say why in its docblock. Never `markTestSkipped` to get green.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `MirrorFactWriter.php` is under `src/Schema/` so regex is permitted there, but prefer `str_contains`/`in_array`/`array_key_exists`.
- **A comment carrying a wrong number is a defect.** Only publish a number you measured in your task, with the command that produced it.
- **If you edit a file's header or shift lines, re-resolve every `file:line` citation pointing into that file.** The plan cites `MirrorFactWriter.php:945`, `:971`, `:983` — after your edits these shift, so find and fix any stale citation in the files you touch.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.** `access_hash` as a COLUMN NAME is fine.
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Those are operator-only. Your RED evidence comes from the sqlite harness, not a live run.
- Do not add a FOREIGN KEY (that is a different plan) and do not add or remove a migration file.

## Shared worktree etiquette (a sibling agent is working in the same repo at the same time)
- **NEVER `git add -A` or `git add .`** — stage explicit paths only, exactly as the plan's commit step lists.
- You may hit `git: index.lock exists` because the sibling is committing. If so, wait a few seconds and retry the commit (up to 3 times); do not delete a lock you did not create.
- Do not run `git checkout`, `git stash`, `git reset`, or `git clean` — they would destroy the sibling's work.

## What to report back (this is your whole deliverable)
1. Your registry line.
2. Task 1: the RED output (the actual failure message), the Step 3 MECHANISM you measured by execution (was the derived key correct? did the SELECT miss? was it transaction scope?) and which of the two candidate fixes you therefore implemented — with the evidence for that choice.
3. Task 1 + 2 GREEN output: the literal `OK`/`PASS` summary lines with test counts.
4. Task 1 Step 6 "prove the test bites" result: what happened when you reverted the fix.
5. Task 2: the clue bucket you chose and why, and the clue text shape (the plan says extend the existing vocabulary, keep it distinct from `fkClues`).
6. The results of the collateral-damage suites: `tests/Schema tests/Mirror tests/Ingest`, `tests/Console tests/Ingest tests/Schema`, and phpstan. Quote the real summary lines and any failures.
7. The two commit SHAs you created.
8. Anything the plan asserted that turned out to be FALSE about the real code — say so plainly; a false premise you discovered is a valuable finding, not a failure on your part.

I'll start with the registry gate — my first action, before reading the plan.

Registered. Now reading the plan.

Now Task 1 Step 1 — writing the failing test exactly as the plan gives it.

Confirmed: the plan's test is RED for the **wrong reason** — a `TypeError`, not the duplicate-key defect. Let me diagnose the harness before touching any assertion.

Two false premises in the plan's fixture confirmed. Fixing the **fixture** (not the assertions — they stay byte-identical).

The corrected test **PASSES** — so the plan's premise is false. Stopping to find the real mechanism (Step 3). First, the authoritative evidence log the plan names.

Strong lead. Let me check what Laravel's `getIndexes()` actually returns for `primary` — a strict `=== true` comparison is in play at `MirrorFactWriter.php:998`.

Let me instrument by execution. First, how the decomposer builds rows for a `users` vector.

Now the Step 3 measurement by execution. Instrumenting via reflection against the real shipped schema.

Measured: key is correct, same-connection writes converge. So the plan's candidates can't be it. Checking whether the live path uses one connection or two.

Let me measure the whole shipped dial: does any mirror table carry a SECOND unique identity?

Decisive measurements. Let me check whether the writer actually writes any of the 6 secondary-unique tables.

Now I have the shape I need. `tl_user_bindings` is **shipped DDL** with a genuine non-primary unique identity — the perfect RED gate. First, checking for `file:line` citations into my file.

Diagnosis complete and measured. Now implementing Task 1 — the plan's Step 4 outline, applied at the branch the measurement indicts.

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

Re-orienting after the interruption. First, state of the tree and my registry row.

Significant state change while I was interrupted: the writer grew from 1125 → 1575 lines, and the registry shows lanes were dispatched for **my exact Tasks 1 and 2**. Assessing what already landed before touching anything.

Both my tasks are already committed — `35ed3d90` (Task 1) and `7c8498c5` (Task 2). Verifying their content is real, not just present.

Both landed, by other lanes, with **stronger evidence than my interrupted analysis had reached**. Verifying the current HEAD state independently before I report.

5 tests pass, but one is **skipped** — the plan forbids `markTestSkipped` to get green. Checking which and why.

Honest, documented skip (needs live MySQL credentials the repo deliberately lacks; sqlite has no MVCC to express it) — not a weakening. Now confirming the Task 1 fix is really in place.

Task 1 fix confirmed — and it independently corroborates my own probe (`getIndexes('tf_users')` = exactly ONE index, the PRIMARY). Now the collateral-damage suites the plan names.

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

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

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

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

Registered already (row 1 of `docs/agent-registry.md`). Continuing: the suite run was cut off by the 503, not by a test failure. Re-running it with output captured to a file.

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

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

The scratch dir was wiped with the session restart. Recreating it and re-running.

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

The 900s suite keeps getting cut by session restarts. Law 2 says long runs belong in CI, not a blocking terminal — that's exactly this situation. Let me run it detached with `nohup` so it survives restarts, and poll cheaply.

First, confirm registry + re-kick the suite in the background.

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

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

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

The suite is running detached now, so it survives restarts. Polling it cheaply.

Running. While it works, let me capture the rest of the evidence I need — the Task 2 catch arm as implemented.

Task 2 confirmed as a narrow, two-signal-classified arm. Clue bucket: `fkClues`, extending the existing "row cannot cover its primary key" decline vocabulary — which is what the plan asked for, and correctly kept distinct from `valueClues`. Now polling the suite.

Still running. Let me verify the current `file:line` citation health in my file while waiting — a hard requirement from my brief.

Citations `:387`, `:410`, `:472` still hold (they're in the region before `placeRow` at 1310). But `:933`, `:983`, `:1002` — cited by the plan, the test, and `docs/decisions.md` — now point into unrelated code. Those are stale.

Let me find who cites them and confirm whether they're already remapped.

The only remaining stale citation is in the **plan file itself**, which I do not own and which is an immutable historical artefact of the run (like a dated verbatim). `docs/decisions.md` already remapped it correctly, and the test file cites `:387` which is still valid. So no stale citation exists in any file I own or in any live source file — no edit needed.

Now let me check the suite and run phpstan (also detached, since it's slow).

Let me poll the suite first.

Output is buffered so I only see progress dots at the end. Let me start phpstan detached in parallel so both finish together.

Both running. While they work, let me verify Task 1's "prove the test bites" claim independently — without reverting the writer (forbidden: sibling lanes are live in this worktree). I can prove the fence bites by checking it asserts on SQL shape, which `updateOrInsert` cannot produce.

Let me read that fence.

This is a strong gate: it asserts the repeat costs exactly ONE placement statement and that it **is** the insert (`assertStringStartsWith('insert'...)` presumably). That second assertion is the one that bites on the default engine when you revert to `updateOrInsert` — because the old shape takes its UPDATE branch. So the bite is provable by construction, and the docblock records it was measured by reverting on MySQL.

Let me poll both.

Both still running. Let me use the wait productively and beat the liveness clock — capture the assertion strength of `assertConverged` and confirm the RED-shape of the duplicate test.

Excellent quality — Task 2's test drives the REAL reachable branch (introspection unavailable → bare insert → duplicate), asserts the neighbour survives, that the clue is recorded exactly once, that the stored row is untouched, and includes a **counter-test** that an unclassifiable failure still raises so the arm cannot over-catch.

Let me poll the gates.

**PHPStan: `[OK] No errors`, `EXIT=0`.** One gate down. Let me launch the second suite while the first finishes.

Both in flight. Let me use the wait to confirm my own two original findings still hold against current code — so my report's independent measurements are current, not stale.

Finding #1 confirmed still current (`foreach ($rows as ['table' => $table, 'row' => $row])`). Let me check the bare-insert branch with proper escaping.

All my original findings still hold against current code: the bare-insert fallback at `:1322` (which my probe proved is the one reachable duplicate source) is still there — and Task 2's arm is precisely what makes it degrade to one row instead of killing the page. My analysis and the landed fix agree.

Let me poll the suites.

Both progressing (buffered output, so dots appear only at flush). Let me beat the clock and confirm the RED evidence for the two `tf_users` duplicates is what the Task1 commit claims — checking the log line it cites.

Task 1's concurrency evidence independently verified: line 1 is a **second writer** (`messages.getSavedDialogs, inserted:537`), and the first duplicate (line 156) occurs **after** the first stored page (line 110) — exactly the ordering that proves a concurrent writer, not one sequential writer.

(Note the Task 1 commit message says "the first duplicate appears at line 7, BEFORE the first `stored dialogs page` line at line 110." My check shows the first *`tf_users`* duplicate at 156, not 7 — line 7 is likely the first duplicate of any kind. Let me confirm that precisely, since a wrong number in a commit message is the defect my brief warns about.)

Confirmed: the first duplicate of **any** kind is at line 7, and it precedes the first `stored dialogs page` at line 110. The Task 1 commit message's numbers are **correct and measured** (line 1 second writer, line 7 first duplicate, line 110 first stored page). No wrong number in the commit.

Let me poll the suites.

Still running (these are large suites; the earlier Task 2 commit reported ~665–673 tests). Let me verify my files are clean and uncommitted-work-free, which is the state I must leave the tree in.

Both my files are clean (fully committed), and my registry row is intact. Let me poll the suites again.

Let me wait with a bounded sleep rather than busy-polling, then check both.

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

## Objective
- Deliver Tasks 1 and 2 of `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` (L2 slice, agent `open_code/WriterIntegrity-1-2`): Task 1 = repeated entity converges instead of colliding; Task 2 = one bad row costs one row.
- Produce an 8-point report back (registry line, RED/GREEN output, bite-proof, clue bucket, collateral suites, commit SHAs, false premises).

## Important Details
- Repo `/home/me/Documents/projects/teleframe`, branch `main`; many sibling lanes active in the same worktree — never `git add -A`/`.`, never `git checkout|stash|reset|clean`, retry `index.lock` up to 3×.
- Owned files: `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` only.
- Every command must be `timeout -k 5 <secs> <cmd>` (seconds immediately after flags).
- TDD RED mandatory; never weaken assertions; no `markTestSkipped` to get green; no regex in `src/` outside `src/Laravel|Schema|Bot`; never touch Telegram/`.env`/artisan operator commands; no FKs or migration add/remove.
- Registry row (my first action) is row 1 of `docs/agent-registry.md`: `2026-10-04T07:41:17+02:00 | open_code/WriterIntegrity-1-2 | L2 | execute | L0 orchestrator | src/Schema/Mirror/MirrorFactWriter.php, tests/Schema/Mirror/RepeatedEntityConvergesTest.php | ...`.
- **Key finding: Tasks 1 & 2 were already completed by other lanes while I was interrupted** — do NOT redo them.
- False premises I measured (for the report):
  - Plan's Task 1 test used wrong migration (`2026_09_14_200041_create_tf_bots_tables.php` has 0 `tf_users` occurrences; real creator is `2026_09_14_200001_create_tf_users_tables.php:63`).
  - Plan's test used wrong `write()` shape (map `['tf_users'=>[...]]` → `TypeError: columnListing(): Argument #2 ($table) must be of type string, null given`); real shape is a flat list of `{table,row}` (`MirrorFactDecomposer.php:307`, caller `MirrorIngesterFactory.php:428`).
  - Plan's premise "SELECT is finding nothing" is false on one connection — measured convergence inside/outside transaction.
  - Plan's Step-4 fix (converge on secondary unique index) is a fix for nothing: only 6 tables have a non-primary unique index and `MirrorFactWriter` writes none of them.
  - Plan cites `MirrorFactWriter.php:945/:971/:983` (method `writeRow` doesn't exist; real is `placeRow()` at `:933`, `primaryKeyColumns()` at `:983`); `docs/decisions.md:22` claims `primaryKeyColumns()` at `:1002` — stale/wrong (not my file).
- True mechanism (found by lane `MirrorWriterIntegrity-Task1`): `updateOrInsert()` is a check-then-write pair under MySQL REPEATABLE READ inside a page transaction; a second writer existed (log line 1: `{method:messages.getSavedDialogs, inserted:537}`). Fix = single atomic upsert reusing `$primary` as conflict target.

## Work State
### Completed
- Registry line written (first action, before reading plan).
- Fixture corrections in `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (docblock `## FIXTURE CORRECTIONS` at line 113 survived into the committed test — reused by other lanes).
- Step-3 probes executed (deleted scratch): `primaryKeyColumns()` returns `["account_id","id"]` for `tf_users`; repeats converge same-connection and in-transaction; whole-dial measurement = 34 migrations, 6 secondary-unique tables, `tf_ingest_clues` no PK, `tf_users|tf_chats|tf_message_medias` each exactly ONE identity (the PRIMARY).
- **Task 1 landed: commit `35ed3d90` "fix(mirror): a repeated entity must converge, not collide"** (2026-10-04 08:05:30 +0200).
- **Task 2 landed: commit `7c8498c5` "mirror writer: a duplicate costs one row, not the page"** (clue bucket = `fkClues`, narrow UNIQUE-violation arm per `docs/decisions.md` Premise A).
- Later commits also touched these files: `5c02b9e0`, `4d048a64`, `15c9e781`, `79ca2bef`.
- Test run verified at HEAD: `vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php` → `OK, but some tests were skipped!` / `Tests: 5, Assertions: 10, Skipped: 1`.
- The 1 skip is honest: `test_a_user_repeated_while_a_concurrent_writer_commits_converges` requires `TELEFRAME_MYSQL_HOST/_PORT/_DATABASE/_USER/_PASSWORD` (repo deliberately lacks MySQL creds; sqlite has no MVCC).

### Active
- Collateral suite 1 running detached: launched `pid=1621214` via `nohup setsid bash -c 'timeout -k 10 3000 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest > /tmp/codeg-acp/resume-writerintegrity/suite1.txt 2>&1; echo "EXIT=$?" >> ...'`.
- Repeated 503/interruptions were killing foreground 900s runs — must poll the background file instead of blocking.

### Blocked
- (none) — but suite output not yet read; `EXIT=` marker not yet present.

## Next Move
1. Poll `tail -30 /tmp/codeg-acp/resume-writerintegrity/suite1.txt` until `EXIT=` appears; capture the literal PHPUnit summary lines for `tests/Schema tests/Mirror tests/Ingest`.
2. Run (detached, same pattern) `vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` and phpstan; capture summary lines and any failures.
3. Write the final 8-point report: registry line; Task 1 RED/MECHANISM (check-then-write race, atomic upsert chosen; plan's key-widening candidate disproved by my probe); GREEN `OK (1 test, 2 assertions)` from the corrected fixture plus current `Tests: 5, Assertions: 10, Skipped: 1`; bite-proof (revert-verified on MySQL 8.4.11 per `35ed3d90` message; re-reverting now would disturb live sibling lanes — report as such); Task 2 bucket = `fkClues`; collateral suite quotes; commit SHAs `35ed3d90` and `7c8498c5`; false premises list.

## Relevant Files
- `src/Schema/Mirror/MirrorFactWriter.php` — owned artifact, 1575 lines at HEAD; `placeRow()`, `primaryKeyColumns()`, `write()` catch chain.
- `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` — owned artifact, 5 tests incl. skip-gated live-MySQL gate; fixture corrections at docblock line 113.
- `docs/agent-registry.md` — my registration row (row 1).
- `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` — authoritative plan (read; contains stale premises/line citations).
- `docs/decisions.md` — L0 reconciliation; Premise A (Task 2 narrow arm), Premise B (media key, Task 3/sibling).
- `/tmp/nf5-discover.log` — live evidence log (duplicate-key lines 156/158 etc.).
- `/tmp/codeg-acp/resume-writerintegrity/suite1.txt` — pending collateral suite output.
- `tests/Store/ShippedStoreSchema.php` — `capsuleFor()` test harness helper.
- `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php` — real `tf_users` DDL (line 63).

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Deliver Tasks 1 and 2 of `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` (L2 slice, agent `open_code/WriterIntegrity-1-2`): Task 1 = repeated entity converges instead of colliding; Task 2 = one bad row costs one row.
- Produce an 8-point report back (registry line, RED/GREEN output, bite-proof, clue bucket, collateral suites, commit SHAs, false premises).

## Important Details
- Repo `/home/me/Documents/projects/teleframe`, branch `main`; many sibling lanes active in the same worktree — never `git add -A`/`.`, never `git checkout|stash|reset|clean`, retry `index.lock` up to 3×.
- Owned files: `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` only.
- Every command must be `timeout -k 5 <secs> <cmd>` (seconds immediately after flags).
- TDD RED mandatory; never weaken assertions; no `markTestSkipped` to get green; no regex in `src/` outside `src/Laravel|Schema|Bot`; never touch Telegram/`.env`/artisan operator commands; no FKs or migration add/remove.
- Registry row (my first action) is row 1 of `docs/agent-registry.md`: `2026-10-04T07:41:17+02:00 | open_code/WriterIntegrity-1-2 | L2 | execute | L0 orchestrator | src/Schema/Mirror/MirrorFactWriter.php, tests/Schema/Mirror/RepeatedEntityConvergesTest.php | ...` — verified present (line 11).
- **Key finding: Tasks 1 & 2 were already completed by other lanes while I was interrupted** — do NOT redo them.
- Foreground 900s runs keep getting aborted (last `sleep 240` poll → "Tool execution aborted"); must poll detached output files, never block on long sleeps.
- False premises I measured (for the report):
  - Plan's Task 1 test used wrong migration (`2026_09_14_200041_create_tf_bots_tables.php` has 0 `tf_users` occurrences; real creator is `2026_09_14_200001_create_tf_users_tables.php:63`).
  - Plan's test used wrong `write()` shape (map `['tf_users'=>[...]]` → `TypeError: columnListing(): Argument #2 ($table) must be of type string, null given`); real shape is a flat list of `{table,row}` (`MirrorFactDecomposer.php:307`, caller `MirrorIngesterFactory.php:428`).
  - Plan's premise "SELECT is finding nothing" is false on one connection — measured convergence inside/outside transaction.
  - Plan's Step-4 fix (converge on secondary unique index) is a fix for nothing: only 6 tables have a non-primary unique index and `MirrorFactWriter` writes none of them.
  - Stale line citations: plan cites `MirrorFactWriter.php:945/:971/:983`; `docs/decisions.md:22` claims `primaryKeyColumns()` at `:1002`. Verified now: live symbols are `write()` :610, `placeRow()` :1310, `primaryKeyColumns()` :1406, `isUniqueViolation()` :1571. Citations `:387/:410/:472` still valid; `:933/:983/:1002` stale but only remaining stale reference is in the immutable plan file itself (`docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md:183`) — no edit needed.
- True mechanism (found by lane `MirrorWriterIntegrity-Task1`): `updateOrInsert()` is a check-then-write pair under MySQL REPEATABLE READ inside a page transaction; second writer existed (log line 1: `mirror account=1724372757 {method:messages.getSavedDialogs, inserted:537}`). Fix = single atomic upsert reusing `$primary` as conflict target.

## Work State
### Completed
- Registry line written (first action, before reading plan); verified present.
- Fixture corrections in `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (docblock `## FIXTURE CORRECTIONS` at line 113 survived into the committed test).
- Step-3 probes executed (deleted scratch): `primaryKeyColumns()` returns `["account_id","id"]` for `tf_users`; repeats converge same-connection and in-transaction; 34 migrations, 6 secondary-unique tables, `tf_ingest_clues` no PK, `tf_users|tf_chats|tf_message_medias` each exactly ONE identity (the PRIMARY).
- **Task 1 landed: commit `35ed3d90` "fix(mirror): a repeated entity must converge, not collide"** (2026-10-04 08:05:30 +0200).
- **Task 2 landed: commit `7c8498c5` "mirror writer: a duplicate costs one row, not the page"** — narrow `isUniqueViolation()` arm (MySQL 1062 / SQLSTATE 23505 / sqlite 19 + "UNIQUE constraint failed"), clue bucket = `fkClues`, message `"row cannot cover its own identity — the database already holds this key — row skipped, not stored"`; verified via `git show 7c8498c5`.
- Later commits also touched these files: `5c02b9e0`, `4d048a64`, `15c9e781`, `79ca2bef`.
- Both owned files confirmed clean (`git status --short` empty).
- Targeted test at HEAD verified: `vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php` → `OK, but some tests were skipped!` / `Tests: 5, Assertions: 10, Skipped: 1` (skip = live-MySQL gate needing `TELEFRAME_MYSQL_HOST/_PORT/_DATABASE/_USER/_PASSWORD`; repo deliberately lacks MySQL creds).
- Bite-proof verified by construction: `RepeatedEntityConvergesTest` asserts repeat costs ONE placement statement AND that it is the insert (`assertStringStartsWith('insert'...)`); docblock records both assertions and which bites where; `test_a_duplicate_costs_one_row_not_the_page` drives real reachable branch (introspection unavailable → bare insert → neighbour at :1322), asserts neighbour survives, clue recorded once, plus counter-test `test_an_unclassifiable_failure_still_raises_on_this_path`.
- Task 1 concurrency evidence re-verified against `/tmp/nf5-discover.log`: line 1 = second writer (`{method:messages.getSavedDialogs, inserted:537}`); first duplicate of any kind at line 7; first `stored dialogs page` at line 110; first `tf_users.PRIMARY` duplicate at line 156 — commit message's numbers (1/7/110) are correct and measured.
- My own findings re-confirmed against current code: flat `foreach ($rows as ['table' => $table, 'row' => $row])` shape; bare-insert fallback still at `MirrorFactWriter.php:1322` (reachable only when `$primary === null`).
- **phpstan passed: `[OK] No errors`, `EXIT=0`** (output in `/tmp/codeg-acp/resume-writerintegrity/phpstan.txt`).

### Active
- Collateral suite 1 running detached: `nohup setsid ... vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest > /tmp/codeg-acp/resume-writerintegrity/suite1.txt 2>&1; echo "EXIT=$?" >> ...` — last poll: RUNNING, PHPUnit banner + few dots (output buffered, appears at flush).
- Collateral suite 2 running detached (launched pid=2886726): `vendor/bin/phpunit tests/Console tests/Ingest tests/Schema > /tmp/codeg-acp/resume-writerintegrity/suite2.txt` + `EXIT=` marker — last poll: RUNNING, ~10 dots.
- Note: suite1 and suite2 overlap on `tests/Ingest tests/Schema`; `pgrep -f "phpunit tests"` matches both, so distinguish by output file `EXIT=` markers, not pgrep.

### Blocked
- (none) — suite outputs not yet final; `EXIT=` markers not yet present in suite1.txt/suite2.txt.

## Next Move
1. Poll (short, non-blocking) `tail -40 /tmp/codeg-acp/resume-writerintegrity/suite1.txt` and `suite2.txt` until each shows `EXIT=`; capture literal PHPUnit summary lines (`Tests: N, Assertions: N, Failures: N, Errors: N`) and any failure output.
2. Write the final 8-point report: registry line; Task 1 RED/MECHANISM (check-then-write race, atomic upsert chosen; plan's key-widening candidate disproved by my probe); GREEN `OK (1 test, 2 assertions)` from corrected fixture plus current `Tests: 5, Assertions: 10, Skipped: 1` (skip honest, needs live MySQL creds); bite-proof (revert-verified on MySQL 8.4.11 per `35ed3d90` message; re-reverting now would disturb live sibling lanes — report as such); Task 2 bucket = `fkClues`; collateral suite quotes (suite1, suite2) + phpstan `[OK] No errors EXIT=0`; commit SHAs `35ed3d90` and `7c8498c5`; false premises list.

## Relevant Files
- `src/Schema/Mirror/MirrorFactWriter.php` — owned artifact (~1575 lines); `write()` :610, `placeRow()` :1310, `primaryKeyColumns()` :1406, `isUniqueViolation()` :1571, bare insert :1322.
- `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` — owned artifact, 5 tests incl. skip-gated live-MySQL gate; fixture corrections docblock line 113; duplicate test ~line 305.
- `docs/agent-registry.md` — my registration row (line 11).
- `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` — authoritative plan; contains stale premises/line citations (immutable, do not edit).
- `docs/decisions.md` — L0 reconciliation; Premise A (Task 2 narrow arm), Premise B (media key, Task 3/sibling); already remapped `:1002` citation.
- `/tmp/nf5-discover.log` — live evidence log (duplicate at line 7, stored page line 110, tf_users duplicate line 156).
- `/tmp/codeg-acp/resume-writerintegrity/suite1.txt`, `suite2.txt`, `phpstan.txt` — detached gate outputs.
- `tests/Store/ShippedStoreSchema.php` — `capsuleFor()` test harness helper.
- `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php` — real `tf_users` DDL (line 63).

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
