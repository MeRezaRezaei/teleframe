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

You are lane `MRP-VERIFY`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. You must NOT expand into a neighbouring lane's files and you must NOT re-decide the goal. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 read-only helpers (they may nest to L3); the two files in YOUR OWNERSHIP SECTION are yours alone and no child may write them.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read your section (Task 0.3) plus "Global Constraints" before starting.

**MANDATORY FIRST ACTION** (registration gate), before reading anything, before any research, before any thinking out loud: append ONE row to `docs/agent-registry.md` with agent id `MRP-VERIFY`, `L1`, rung `execute`, parent `teleframe-L0`, your assigned artifact (the two paths below), your start time, and that timestamp. If you do not know your own session id, state it in your first message and continue anyway.

FILES YOU OWN (nobody else may write these):
- `src/Schema/Mirror/MirrorRelationPlan.php`
- `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`

DO NOT EDIT: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` — read it, and do NOT edit its expectations.

**CRITICAL SITUATION — READ CAREFULLY.** A previous lane (`MRP-LEG-FIX`) wrote a fix here (+100/-9 lines) and the registry recorded it as done. **The fix is GONE from the source** — `git diff src/Schema/Mirror/MirrorRelationPlan.php` is currently EMPTY, i.e. the file is byte-identical to HEAD. Only the untracked TEST file survived. So you are not verifying someone else's fix; you must RE-IMPLEMENT it, using the surviving test as the specification. Read the test in full first — it encodes the expected behaviour.

THE DEFECT. `tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows` is refused DELIBERATELY by `2026_10_04_000800`, and correctly so: `2026_09_14_299999` already ships `tf_reply_markup_buttons_row_fk`, whose own comment says the button's `position` "must never be joined here". The bug is that `MirrorRelationPlan` picks the button's index WITHIN the row instead of the ROW IT HANGS UNDER. Consequence: the anti-rot gate reports a relation as missing that is already correctly constrained. **A false positive is worse than silence, because it teaches you to ignore the gate.**

YOUR STEPS:
1. `git diff src/Schema/Mirror/MirrorRelationPlan.php` — confirm for yourself that it is empty (the fix is lost). Do not assume; measure.
2. Read the surviving test in full: `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`.
3. Run the test against the CURRENT (unfixed) source and **confirm it is RED** — this is your TDD red step and it is mandatory. `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php 2>&1 | tail -20`. It must be red for the RIGHT reason: the parent_position leg derivation. **Do not report the registry's "4 tests / 151 assertions" — measure the count yourself.**
4. Implement the fix in `MirrorRelationPlan.php`: when a candidate parent's primary key carries a `position` column that is NOT the child's own within-row position, derive the leg from the row the child hangs under instead. Read the class's own docblock first — lines 98-111 already document the `(account_id, bot_id, position)` vs parent PK `(account_id, bot_id)` shape; that is the pattern to generalise.
5. Confirm GREEN: same command.
6. **PROVE THE CONTROL** — mandatory: back the file up, `git checkout` it to HEAD, confirm the test goes RED naming `tf_messages_reply_markup_rows_buttons`, restore your version, confirm GREEN. Report both directions.
7. **THE BEFORE/AFTER RELATION DIFF — the step the dead lane never finished, and the most important deliverable of this lane.** Produce two files and report their contents:
   - BEFORE (against the unfixed source): `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u > /tmp/relations-before.txt`
   - AFTER (against your fix): same command > /tmp/relations-after.txt
   Then `diff /tmp/relations-before.txt /tmp/relations-after.txt` and report:
     (a) which relations DISAPPEARED — this must be EXACTLY the false positive, `tf_messages_reply_markup_rows_buttons(...) → tf_messages_reply_markup_rows`, and nothing else;
     (b) whether ANY relation APPEARED. **An appearing relation is a REGRESSION** — the fix must not invent obligations. If one appeared, the fix is WRONG: report that rather than shipping it.
   Background the 900s run if it exceeds 120s (`nohup … > /tmp/mrp-before.log 2>&1 &`).
   Expected total: the work-list measured **129** single-parent relations; the leg fix should bring it to **128**. If you measure 128, say so. If you measure anything else, REPORT THE NUMBER — do not adjust the expectation to fit.
8. Wider check: `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema 2>&1 | tail -25`. Baseline was 353 tests with 1 failure — and that failure is the anti-rot gate, which is DELIBERATELY red until every FK family lands. Report whether you see exactly that one failure and nothing else.

HARD RULES THAT BIND YOU:
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, seconds sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Long runs are NOT for your terminal. Minutes-long runs go to GitLab CI via `glab` (host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Fire it and CONTINUE; never claim a pipeline green without observing it.
- An external failure (429, dropped stream, provider timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch only your own two files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/**` is on the allow-list but `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape, a join column list or a constructor list into code or a gate. Every shape comes from executing the shipped migration, from `MirrorCatalog` loaded against the committed TL, or from `TlParser::parseFile()`. A second copy of the DDL drifts.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.

REPORT BACK (this is what I collect): the diff you implemented, the measured RED and GREEN, the prove-it-bites revert/restore pair, the FULL contents of the before/after relation diff with your verdict on disappeared-vs-appeared, the measured relation count, and the wider `tests/Schema` result. **A report without a file on disk is not evidence.**

I'll start with the mandatory registration gate.

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

Registered. Now step 1 — measure whether the fix is actually lost.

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
Context on why the run was interrupted / resumed: The run was interrupted mid-task (task reported status=canceled with "Result no longer cached"). Registry row for MRP-VERIFY is present, so the lane came alive; no files of yours are on disk yet — src/Schema/Mirror/MirrorRelationPlan.php is still byte-identical to HEAD, so the leg fix is still missing. Pick your original Task 0.3 back up where you stopped.

Registry row is already banked. Resuming Task 0.3 — first, measure the loss.

Confirmed: identical blob SHAs (`eb633152`) — the fix is lost; only the untracked test survived. Now the specification.

Specification read. Beat + read the target class.

Derivation is at line 171. Now the mandatory TDD red step.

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
