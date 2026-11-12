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

You are lane `FK-F3`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. You must NOT expand into a neighbouring lane's files and you must NOT re-decide the goal. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 helpers (they may nest to L3) for read-only investigation AND for bounded sub-suite runs; the three files in YOUR OWNERSHIP SECTION are yours alone and no child may write them.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read "Task 1" plus the "Global Constraints" block before starting.

**MANDATORY FIRST ACTION** (registration gate), before reading anything, before any research, before any thinking out loud: append ONE row to `docs/agent-registry.md` with agent id `FK-F3`, `L1`, rung `execute`, parent `teleframe-L0`, your assigned artifact (the three paths below), your start time, and that timestamp. If you do not know your own session id, state it in your first message and continue anyway.

FILES YOU OWN (nobody else may write these):
- `src/Laravel/Migrations/2026_10_04_000830_add_tf_channels_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelsFamilyForeignKeyTest.php`
- `tests/MySql/TfChannelsFamilyFkOnMysqlTest.php`

FILES YOU MUST NOT TOUCH — HELD BY THE INTEGRATOR, touching either is a red build:
- `tests/Schema/MySqlDialPortabilityTest.php` (holds `CURATED_DIAL_COUNT`)
- `tests/Schema/ShipDialGoldenTest.php` (holds the `assertLessThanOrEqual` pin)
- `docs/schema/mirror-relation-graph.md` (GENERATED — regenerated only by the integrator from a clean tree)
Do NOT edit either dial pin. Do NOT run the graph generator.

**READ THESE FIRST — they are the template you must follow:**
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php`
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php`
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php`

YOUR GOAL: real FOREIGN KEY constraints for every single-parent relation under parent `tf_channels`.

STEP 1 — DERIVE YOUR OWN relation list; do NOT copy the plan's count (18 is sizing only):
```
timeout -k 10 600 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u | grep "→ tf_channels"
```
If your derived count differs from the plan's table, USE YOURS and say so. D-010: a hand-fixed instance proves the sweep was INCOMPLETE, never that it was thorough.

STEP 2 — Write the SQLite gate FIRST. Confirm it is RED before you implement anything. A test that was supposed to be red and came back green guards nothing — find out why.
STEP 3 — Write the migration THROUGH the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`), so the join columns and the on-delete rule stay derived from ONE place. **A hand-written join column list is FORBIDDEN.** Verify the helper list by READING the migrations that call each helper — do not trust prose or my summary.
STEP 4 — SQLite gate green.
STEP 5 — **PROVE IT BITES:** move your migration file out of `src/Laravel/Migrations/`, confirm the gate goes RED naming the absent constraints, restore the file, confirm GREEN. Report both directions.
STEP 6 — **MySQL acceptance is MANDATORY.** SQLite cannot express MySQL error 1452 (FK violation), 3780 (FK column signedness mismatch), 6125 (parent key not unique), 1059 (constraint name > 64 chars), or 1170 (TEXT in a PRIMARY KEY). Run:
```
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChannelsFamilyFkOnMysqlTest.php 2>&1 | tail -30
```
It must show all three halves: (a) a valid child row LANDS; (b) an orphan is REFUSED with MySQL error **1452 read from `$e->errorInfo[1]`** — the DRIVER slot, NEVER SQLSTATE; (c) the CONTROL half, where the SAME orphan with `SET SESSION foreign_key_checks = 0` **LANDS**. Without the control half the negative assertion is vacuous. **A family whose MySQL half is missing is NOT done.**
IMPORTANT: lane `MYSQL-HARNESS` is repairing a separate defect in `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` (it applies two migrations twice → `1050 Table already exists`) in parallel. That file is NOT yours. If your MySQL half fails with `1050`, that is THAT defect: record it, do NOT work around it, do NOT edit `UpdateIngestor.php`, do NOT weaken your assertions. Re-run once, then report the blockage with the exact error text.
STEP 7 — Report the anti-rot-gate delta: how many of your family's relations moved from unconstrained to constrained, measured, with the command.

THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND:
1. A hand-written join column list is FORBIDDEN — every constraint goes through the family's existing Blueprint helper.
2. **NEVER widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to NO parent — a NEW inconsistency, strictly worse than the uniform state it replaced. If a relation cannot be constrained without a key change: leave it out, record the MECHANICAL reason, report it. Do not force it.
3. Every negative assertion ships with a control half.
4. DISCOVER, do not transcribe. Derive the relation list from the gate; never hand-write table names into the migration.

HARD RULES THAT BIND YOU:
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, seconds sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Long runs are NOT for your terminal. Minutes-long runs go to GitLab CI via `glab` (host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Fire it and CONTINUE; never claim a pipeline green without having observed it. Background local runs with `nohup … > /tmp/<name>.log 2>&1 &` when they exceed 120s.
- An external failure (429, dropped stream, provider timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch only your own three files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Laravel/**` is on the allow-list; `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape or a join column list into a TEST or a GATE. Every shape comes from executing the shipped migration, from `MirrorCatalog`, or from `TlParser::parseFile()`.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- A new `tests/` directory MUST be registered in `phpunit.xml.dist` or `tests/Concerns/TestSuiteRegistrationTest.php` fails. `tests/MySql` is already registered — verify, do not assume.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK (this is what I collect): exact file paths created, your derived relation count WITH the command, the RED→GREEN evidence, the prove-it-bites revert/restore pair, the full MySQL output showing 1452 from `$e->errorInfo[1]` plus the control half landing, the measured gate delta, and every relation you left out with its mechanical reason. **A report without a file on disk is not evidence** — eleven previous lanes in this repo reported completion and produced nothing.

[automatic recovery] Your previous turn failed before producing output (status 503). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

I'll start by registering as required.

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
Context on why the run was interrupted / resumed: The run was interrupted mid-task (task reported status=canceled with "Result no longer cached"). Registry row for FK-F3 is present, so the lane came alive; none of your three files exist on disk yet (no src/Laravel/Migrations/2026_10_04_000830_*.php). Pick your original family-3 task back up where you stopped.

Registered (row 436). Now reading the template migration — the primary source of the helper contract.

Template understood. Now STEP 1 — derive my own relation list from the gate.

18 derived — matches plan sizing. Now discovering the channels family's EXISTING helper by reading the migrations that call each helper.

No helper in the channels migration. Verifying the helper list by reading where each is actually DEFINED and CALLED.

CRITICAL: none of the five named helpers is called by any `tf_channels_*` table. Verifying the channels family has no helper of its own.

Parent key is `(account_id unsignedBigInteger, id bigInteger)` — a real unique PK, so no key change needed. Now checking child PK shapes and the existing participants→channels FK at299999:117.

Every child's PK starts `(account_id, id)` — exactly the parent's PK. Now checking the WRITE path (rule 4: grep what actually writes these tables) and the delete semantics.

No delete path exists for `tf_channels` children — so cascade is the correct rule (same derivation as the messages family). Now reading the sqlite test template.

`tests/MySql` is registered (phpunit.xml.dist:43-45). Now inspecting a witness child's columns for the fixture.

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
