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

You are lane `MRP-VERIFY`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 read-only helpers; the two files in YOUR OWNERSHIP SECTION are yours alone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 0.3 plus "Global Constraints".

## ⛔ READ THIS FIRST — A WATCHDOG WILL KILL YOU IF YOU GO SILENT

**The harness cancels any lane that produces no observable output for ~60 seconds.** Two previous runs of THIS lane died exactly that way: `canceled: cancelled: silent for over a minute with no observable output`. MANDATORY:
- **Never run any command in the FOREGROUND for more than ~40 seconds.** A `timeout -k 10 900 vendor/bin/phpunit …` in the foreground WILL kill you.
- Launch long work in the BACKGROUND, then poll with SHORT calls:
  `nohup timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror > /tmp/mrp.log 2>&1 & echo "started $!"`
  then repeat `timeout -k 5 30 tail -5 /tmp/mrp.log` — each poll is observable output.
- **Keep EVERY tool call's own timeout at 40 seconds or less.**
- **NEVER write scratch output into the repo root.** Everything under `/tmp`.

## WHAT THE PREVIOUS (DEAD) RUN OF THIS LANE ALREADY ESTABLISHED — do not re-derive, verify and build on it

1. **The fix is LOST.** `src/Schema/Mirror/MirrorRelationPlan.php` is byte-identical to HEAD — blob SHA `eb633152` matches. The previous lane wrote a fix (+100/-9 lines) that never reached the tree. Only the untracked TEST survived. **You must RE-IMPLEMENT it; use the surviving test as the specification.**
2. The leg derivation you need to change is at **`src/Schema/Mirror/MirrorRelationPlan.php` line ~171** (the previous run located it there).
3. The class docblock around **lines 90-115** already documents the shape you are generalising: `tf_attach_menu_bots_icons` PK `(account_id, bot_id, position)` against parent PK `(account_id, bot_id)` — the extra `position` is NOT part of the join.

FILES YOU OWN (nobody else may write these):
- `src/Schema/Mirror/MirrorRelationPlan.php`
- `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`

DO NOT EDIT: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` — read it; do NOT edit its expectations.

## THE DEFECT
`tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows` is refused DELIBERATELY by `2026_10_04_000800`, and correctly so: `2026_09_14_299999` already ships `tf_reply_markup_buttons_row_fk`, whose own comment says the button's `position` "must never be joined here". The bug: `MirrorRelationPlan` picks the button's index WITHIN the row instead of the ROW IT HANGS UNDER. Consequence: the anti-rot gate reports a relation as missing that is already correctly constrained. **A false positive is worse than silence, because it teaches you to ignore the gate.**

## YOUR STEPS
1. Confirm the loss yourself (`git diff src/Schema/Mirror/MirrorRelationPlan.php` empty; compare blob SHAs) — measure, do not assume.
2. Read the surviving test in full: `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`.
3. Run it against the CURRENT unfixed source and **confirm RED** — your mandatory TDD red step. Background + poll per the protocol above. It must be red for the RIGHT reason (the parent_position leg derivation). **Do not report any inherited "4 tests / 151 assertions" figure — measure the count yourself.**
4. Implement the fix in `MirrorRelationPlan.php`: when a candidate parent's primary key carries a `position` column that is NOT the child's own within-row position, derive the leg from the row the child hangs under instead.
5. Confirm GREEN.
6. **PROVE THE CONTROL:** back the file up, revert it to HEAD, confirm the test goes RED naming `tf_messages_reply_markup_rows_buttons`, restore your version, confirm GREEN. Report both directions.
7. **THE BEFORE/AFTER RELATION DIFF — the deliverable the dead lane never finished.**
   - BEFORE (unfixed source): `nohup timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php > /tmp/rel-before.log 2>&1 &` then poll, then `grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" /tmp/rel-before.log | sort -u > /tmp/relations-before.txt`
   - AFTER (your fix): same into `/tmp/relations-after.txt`
   - `diff` the two and report: (a) which relations DISAPPEARED — this must be EXACTLY the `tf_messages_reply_markup_rows_buttons` false positive and nothing else; (b) whether ANY relation APPEARED. **An appearing relation is a REGRESSION** — the fix must not invent obligations. If one appeared, the fix is WRONG: report it rather than shipping it.
8. **Measured expectation:** L0 independently measured **129** single-parent relations at HEAD `cda787a9` before the fix (saved at `/tmp/relations-now.txt`). After your fix it must be **128** — 129 minus exactly that one false positive. If you measure anything else, **REPORT THE NUMBER — do not adjust the expectation to fit.** One sibling lane (`FK-F2`) observed a `MirrorRelationPlan` docblock figure of 165; treat that as a different (broader) measure and say so if you see it.
9. Wider check: `nohup timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema > /tmp/mrp-schema.log 2>&1 &` then poll. Baseline was 353 tests with 1 failure — and that failure is the anti-rot gate, DELIBERATELY red until every FK family lands. Report whether you see exactly that one failure and nothing else.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch only your own two files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/**` is on the allow-list; `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape, join column list, or constructor list into code or a gate. Every shape comes from executing the shipped migration, `MirrorCatalog`, or `TlParser::parseFile()`.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.

REPORT BACK: the diff you implemented, measured RED and GREEN, the prove-it-bites revert/restore pair, the FULL before/after relation diff with your verdict on disappeared-vs-appeared, the measured relation count, and the wider `tests/Schema` result. **A report without a file on disk is not evidence.**

I'll start by registering as the very first action.

Loss confirmed: blob `eb633152` in worktree == HEAD. The fix is gone; only the untracked test survived.

Now the source.

Let me start the RED run in the background first, then read the plan and migrations while it runs.

RED confirmed with my own measurement: **4 tests, 83 assertions, 3 failures** — all naming `tf_messages_reply_markup_rows_buttons` / `parent_position`. Now the BEFORE relation diff.

BEFORE = **129**, identical to L0's baseline, and the false positive is in it. Now the fix.

Now the constant and the replacement for `intersect()`.

Now wire `$via` into the reason strings so the relation's prose records the substitution.

Now the class docblock gets the measured record.

While GREEN runs, record the decision.

GREEN: **4 tests, 151 assertions, OK**. (The inherited "151" is the *green* figure — my RED measured 83, because failures short-circuit.) Now the AFTER relation diff.

Clean verdict. Now prove it bites: back up, revert to HEAD, confirm RED, restore, confirm GREEN.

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
