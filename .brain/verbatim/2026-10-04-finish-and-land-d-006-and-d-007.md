You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE slice: **finish and land a partially-completed piece of work left uncommitted in the worktree by a lane that was cancelled.** Do not widen it. Do not spawn subagents (you may NOT).

# The situation

A previous lane was building two measured fixes, recorded as **`docs/decisions.md` D-006** and **D-007** (read both — they carry the verbatim measurements you must not re-derive). It was cancelled mid-flight and left **uncommitted work in the worktree**. Nothing is lost; it needs finishing, verifying and committing.

**D-006 — `inserted` counts statements, not rows.** GREEN already: `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` passes 4/4 (22 assertions), and the fix spans `MirrorFactWriter.php`, `MirrorIngesterFactory.php`, `MirrorUpdateIngester.php`, `IngestGateCommand.php`, `BackfillCommand.php` plus four test files.

**D-007 — the DDL/resolver column contract is unenforced.** NOT finished. `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` is a new RED gate with 2 failing tests:
```
1) …ResolvedColumnsMatchShippedDdlTest::test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set
2) …ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not
```

Also red, and possibly a consequence of the same unfinished work:
```
3) Tests\Schema\RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run
```

# Your job, in order

1. **Inventory first.** `git status --short` and `git diff` over all 14 dirty paths. Understand what the cancelled lane actually changed before you change anything. Two files are NEW and untracked: `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` and `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`.
2. **Verify D-006 is genuinely complete and correct.** It is the more important half: a mirror row that could not be stored but reported success is the same defect class this whole effort exists to remove. Confirm the fix is real, that no assertion was weakened to get it green, and that it did not merely suppress a symptom.
3. **Finish D-007 or report honestly why you cannot.** Read the two failing tests and D-007's entry. If the gate is correct and the defect is real, fix the defect. **If the gate itself is wrong** (measuring something the schema does not actually promise), that is a finding: report it with evidence rather than deleting or weakening the test to get green. A gate that has never been seen to fail is not known to work — but a gate deleted to get green is worse than a red one.
4. **Regenerate the relation graph** if it is stale: `timeout -k 5 120 php bin/generate-relation-graph.php`, then `--check` must pass. Never hand-edit `docs/schema/mirror-relation-graph.md`.
5. **Run the full gates and commit everything as coherent commits** — one commit per logical fix (D-006, D-007, graph re-stamp), each with a message that states the measured defect and what would falsify the claim. Do NOT make one giant commit.

# Rules that decide the outcome
- **Never weaken an assertion.** Never `markTestSkipped` to get green. Never delete a test to pass. If a test encodes a defect, fix the FIXTURE and keep or raise assertion strength, saying why in its docblock.
- **A comment carrying a wrong number is a defect.** Only publish numbers you measured, with the command that produced it.
- **This repo's history is a series of committed comments that turned out to be FALSE** — claims about what code does without running it. Every claim in your commit messages must be one you executed. Where you could not verify something, say so in the message rather than asserting it.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.** `MirrorFactWriter.php` has been edited repeatedly today and its citations have drifted before.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Zero regex** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- **Stage explicit paths, NEVER `git add -A`.** An earlier orchestrator mistake swept unrelated files into a commit and a lane had to salvage it. Never `git reset`/`checkout`/`stash`/`clean`.
- `/tmp` hit 100% inode exhaustion earlier today and deleted committed files from the worktree three times. It is at ~42% now. Keep scratch inside `/tmp/codeg-acp/2052-eee7bf6a/opencode/`, never in the repo, and delete what you create. If a tracked file of yours vanishes, restore it and say so.

# Scope discipline
Seven lanes on this plan have drifted outside their slice; each had to be salvaged and re-verified by hand. Every drift was a genuine finding, so: **REPORT a defect outside your slice, never fix it.** Note `docs/decisions.md` already holds D-001…D-007 — take the next free number if you must record a decision, do not reuse one.

# Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/FinishD006D007`, LEVEL L2, rung execute, parent L0 orchestrator, artifact the 14 dirty paths, start time, timestamp of that first action.

# Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` (must be 0 failures, 0 errors) · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php` · `timeout -k 5 120 php bin/generate-relation-graph.php --check`

# Report back
Registry line · your inventory of the 14 paths and what each change does · whether D-006 is genuinely complete (with the evidence) · what you did about D-007, or why you could not, with evidence · whether any assertion was weakened (the answer must be no) · the graph stamp · every gate line with failures named · each commit SHA with a one-line summary · defects found outside your slice, reported not fixed.

I'll start with the registry gate, then inventory.

Registry line appended. Now reading D-006/D-007 and the full diff.

Now measuring the real picture rather than trusting the lane's guesses.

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

Time has advanced substantially (2026-10-05T05:10Z) and other lanes have run. My registration row is now mid-file. Let me re-register for this resumed session and re-inventory before touching anything.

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

The worktree has changed completely — my 14 paths are gone from the dirty list and HEAD moved from `73e56eff` to `cda787a9`. I must determine whether my work was committed by another lane or destroyed.

My work was already committed by a later run of me (or a sibling lane) — both commits exist. Let me verify their content and whether they're on `main`.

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

Both commits are ancestors of HEAD — the work landed. Now let me verify the committed state and see what remains of D-007.

Both gate files are **GREEN (8 tests, 222 assertions)**. Now I must verify no assertion was weakened to get there — especially since `MirrorTableResolver.php` is currently dirty.

The gate file was committed exactly once and never modified after — no weakening pass. Now let me find what made tests 1 and 3 green.

D-007 was completed by three commits (`0aeeafc6`, `df2333e9`, `e3b601ea`). Let me verify the remaining gates.

Graph check passes (exit 0). Now the required test gates — these are long, so I'll run them bounded.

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
- Finish and land the uncommitted D-006/D-007 work left by a cancelled lane in `/home/me/Documents/projects/teleframe` (branch `main`), as L2 agent `open_code/FinishD006D007`, without widening scope.
- Verify D-006 is genuinely complete, finish or honestly report D-007, regenerate the relation graph if stale, run all gates, and commit as separate coherent commits.

## Important Details
- Registry obligation: append one row to `docs/agent-registry.md` as FIRST action — done twice (initial `2026-10-04T11:20:05+00:00`, resumed `2026-10-05T05:10:31+00:00`).
- `docs/decisions.md`: D-006 at line 726, D-007 at line 750; D-008 already exists → next free decision number is **D-009**.
- Never weaken/delete/skip an assertion; never `git add -A`; stage explicit paths; no `git reset`/`checkout`/`stash`/`clean`; every command wrapped in `timeout -k 5 <secs>`; scratch only in `/tmp/codeg-acp/2052-eee7bf6a/opencode/`.
- Forbidden: Telegram, `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`; never print session/access_hash/API hash/DB password. Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- No subagents. Report out-of-slice defects, never fix them.
- Direction established by prior commits `c99af7e0` and `c3bb84f9`: when DDL and resolver disagree, **the DDL is the outlier** — rename/fix DDL to match the resolver.
- Key measured facts (from probe `/tmp/codeg-acp/2052-eee7bf6a/opencode/probes/d007probe.php`): 192 resolved tables, 37 roots, 155 children — the gate file's docblock claim of "36 catalog roots and 365 synthesized direct children" is WRONG (comment-with-wrong-number defect).
- `MirrorFactDecomposer::castValue()` (line 619) does NOT branch on `$column->type`; `MirrorColumnType` is consumed only by `MirrorCatalog.php:571` (diagnostic text) and the `Boolean`/`hex` filters. So resolver/DDL type-family divergence has no write-path data-loss effect today — metadata-level only.
- Root cause of the 50 type mismatches: `MirrorTableResolver::makeChildPkCols()` (line ~810) hardcodes `BigInt` for parent key columns copied onto children, ignoring `keyType()` used for roots; 5 parents are keyed on TL `string` (`starsTransaction id:string`, `starsSubscription id:string`, `botInlineResult id:string`, `businessChatLink link:string`, `savedStarGift` has no own id). DDL correctly follows TL via `factKey()` → `string($key,255)`.
- Repo convention: RED gates ARE committed as gates (precedent `4912c00a test(mirror): RED gate - ...`).

## Work State
### Completed
- Registry rows appended (initial + resumed after codeg restart).
- Full inventory of the original 14 dirty paths taken; diffs of `src/` and `tests/` read; D-006 and D-007 decision entries read.
- D-006 verified GREEN: `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` 4/4 (22 assertions).
- D-007 gate measured: 3 failures — (1) 9 resolver columns missing from DDL = exactly D-007's four tables (`tf_messages_replies.recent_repliers_type/_id`, `tf_saved_star_gifts_gift.availability_issued/host_id_type/host_id_id`, `tf_stars_transactions_stargift.{same 3}`, `tf_todo_lists_title.text`); (2) 27 DDL-only columns vs the lane's unmeasured `DDL_ONLY_COLUMNS = []` and a false "measured set is empty" docblock; (3) 50 SQL-type-family mismatches (`makeChildPkCols` BigInt vs DDL text).
- Probe run confirmed resolver column sets per table; identified `tf_todo_lists_title` DDL `title` vs resolver `text` (c3bb84f9 species, D-007 marks open).
- **Both of my commits already landed on `main`** (found after resume): `5c02b9e0 fix(ingest): 'inserted' counts statements placed, not rows stored` (2026-10-04 13:44:59 +0200) and `41d2beca test(mirror): the DDL/resolver column contract gate, with its false [] measurement corrected` (2026-10-04 14:00:18 +0200) — both confirmed ancestors of HEAD.
- `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` (14979 B) and `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (19372 B) both exist on disk and are now tracked.

### Active
- Re-assessing state after a ~15h gap: HEAD moved `73e56eff` → `cda787a9`; worktree no longer holds my 14 paths and now holds ~13 unrelated dirty/untracked paths from sibling lanes (`src/Schema/Mirror/MirrorTableResolver.php` is now dirty — NOT mine).
- Verifying what remains of the original task: whether the D-007 DDL defect fix (9 columns + `tf_todo_lists_title` rename) was actually committed, and whether `RelationGraphIsCurrentTest` / graph stamp are current.

### Blocked
- Unknown: whether all four listed gates currently pass on `HEAD` — none re-run since the resume.
- Unknown: whether commit `41d2beca` included the migration DDL fixes or only the gate test file (its title mentions only the gate and the `[]` correction).

## Next Move
1. Inspect `41d2beca` and `5c02b9e0` with `git show --stat` (+ message bodies) to confirm exactly which of the 14 paths and which D-007 DDL changes landed; then `timeout -k 5 60 git status --short` and diff to see if anything of mine remains unstaged.
2. Run the gates: `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest`, `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema`, `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`, `timeout -k 5 120 php bin/standalone-smoke.php`, `timeout -k 5 120 php bin/generate-relation-graph.php --check`; regenerate graph with `timeout -k 5 120 php bin/generate-relation-graph.php` only if `--check` fails.
3. If any D-007 piece (9 missing DDL columns, `tf_todo_lists_title` `title`→`text`) is still unlanded, apply it to the migrations and commit separately; leave the 50-column type-family test RED as an out-of-slice finding against `MirrorTableResolver::makeChildPkCols()` — report, do not fix (file is not among my paths and is now dirty from another lane).
4. Report: registry lines, inventory, D-006 evidence, D-007 outcome, "no assertion weakened", graph stamp, every gate line with failure names, commit SHAs, and out-of-slice defects.

## Relevant Files
- `docs/agent-registry.md` — crash-resume ledger; my two rows appended.
- `docs/decisions.md` — D-006 (line 726), D-007 (line 750); next free number D-009.
- `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` — D-006 gate (4/4 green).
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` — D-007 gate; 4 tests, 1 still red (type family) by design.
- `src/Schema/Mirror/MirrorTableResolver.php` — `makeChildPkCols()` ~line 810, `keyType()` ~line 776: out-of-slice defect source.
- `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php` — `factKey()` line 559, `starGiftColumns()` line 586 (missing `availability_issued`, `host_id_type`, `host_id_id`).
- `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php` — `tf_todo_lists_title` line 190 (`text('title')` line 193) and `tf_todo_lists_list` line 202.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` — `tf_messages_replies` missing `recent_repliers_type/_id`.
- `src/Schema/Mirror/MirrorFactWriter.php` — `write()` pre-filter (~line 655) strips DDL-missing columns.
- `docs/schema/mirror-relation-graph.md` — never hand-edit; regenerate via `bin/generate-relation-graph.php`.
- `/tmp/codeg-acp/2052-eee7bf6a/opencode/probes/d007probe.php` — my measurement probe (delete when done).

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
