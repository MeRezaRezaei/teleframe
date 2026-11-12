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

You are lane `FK-F2`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide it yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 read-only helpers; the three files in YOUR OWNERSHIP SECTION are yours alone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 1 plus "Global Constraints".

## ⛔ THREE WATCHDOG RULES THAT HAVE ALREADY KILLED THREE RUNS OF THIS LANE

**RULE 1 — the harness cancels any lane silent for ~60 seconds:** `canceled: cancelled: silent for over a minute with no observable output`.
- **Never run a command in the FOREGROUND for more than ~30 seconds.**
- Poll with **8-SECOND** polls, NOT 30-second ones. A sibling lane was killed by two consecutive 32-second polls = 64s with no emission. Use `timeout -k 5 8 tail -3 /tmp/x.log` and repeat.
- **Keep EVERY tool call's own timeout at 30 seconds or less.**

**RULE 2 — WRITE YOUR FILES EARLY.** Three runs of this lane died before writing anything. **Land the migration + SQLite gate on disk as your first substantive act**, then refine. A report without a file is not evidence.

**RULE 3 — NEVER write scratch output into the repo root.** Everything under `/tmp`.

## WHAT THREE PREVIOUS (DEAD) RUNS ESTABLISHED — do not re-derive

1. **STEP 1 IS DONE: 19 relations** for parent `tf_users` (matches the plan's sizing figure and the work-list's `### 2. tf_users — 19 → 2026_10_04_000820_*.php`, "19 children keying `(account_id, id)`"). **All 19 children are `tf_users_*`; all 19 legs are `(account_id, id)`.**
2. **`tf_users` PK is `(account_id, id)`** — `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:63` creates the table, line 98 declares `$table->primary(['account_id', …])`. So the parent key is real and unique and **no key change is needed** — rule 2 below does not block you.
3. Your table inventory is already extracted at **`/tmp/fk-f2-users-tables.txt`** (20 tables). Reuse it.
4. The family-specific hazard (does any child reference `tf_users` on a non-`id` column?) was still OPEN when the lane died. **Close it first** — it is the one thing that could change your join columns.
5. `tests/MySql` IS registered in `phpunit.xml.dist` (lines 43-45). MySQL 8.4.11 answers on `127.0.0.1:3306`. The anti-rot gate measured **129** single-parent relations pre-leg-fix; the leg fix has since landed on disk so the current figure is **128** — do not be confused by either number.
6. A `MirrorRelationPlan` docblock figure of **165** exists but counts something broader. Do not conflate the two measures.

## ⚖ D-018 — A CROSS-LANE DECISION YOU MUST APPLY (read `docs/decisions.md` D-018)

Lane `FK-F3` measured that `linkChild` (`…_200030_…:94`) and `factKey` (`…_200040_…:559`) are **column-shape utilities hard-coded to other families' column names**. So "route through the family's existing Blueprint helper" is **unsatisfiable as written for most families**. The rule's real intent is to forbid *hand-transcribing* a join column list, because a second copy of the DDL drifts. Therefore, in this order of preference:
1. Use an existing helper **if it genuinely fits** — verified by READING its signature and a real call site, not by its name.
2. Otherwise **derive** the join columns from the EXECUTED schema (parent PK + child PK read from the migrated DB, or from `MirrorCatalog` / `TlParser::parseFile()`) and record the derivation — source, command, resulting column list — in that migration's own docblock.
3. **Never** hand-transcribe a column list from prose or from another family's helper.
**Not permitted:** inventing a new cross-family helper to make case 1 true, and transcribing case 1's list while claiming to route through a helper that does not fit. State which case you used.

FILES YOU OWN (nobody else may write these):
- `src/Laravel/Migrations/2026_10_04_000820_add_tf_users_family_foreign_keys.php`
- `tests/Schema/Mirror/TfUsersFamilyForeignKeyTest.php`
- `tests/MySql/TfUsersFamilyFkOnMysqlTest.php`

FILES YOU MUST NOT TOUCH — HELD BY THE INTEGRATOR; touching either is a red build:
- `tests/Schema/MySqlDialPortabilityTest.php` (holds `CURATED_DIAL_COUNT`)
- `tests/Schema/ShipDialGoldenTest.php` (holds the `assertLessThanOrEqual` pin)
- `docs/schema/mirror-relation-graph.md` (GENERATED — regenerated only by the integrator from a clean tree)
Do NOT edit either dial pin. Do NOT run the graph generator. **`src/Schema/Mirror/MirrorRelationPlan.php` is owned by lane `MRP-VERIFY` — do NOT edit it**, it now carries the leg-derivation fix.

**READ THESE FIRST — the template:**
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php`
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php`
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php`

## YOUR STEPS
1. **Write the SQLite gate AND the migration NOW.** Gate first, confirm RED (a test that was supposed to be red and came back green guards nothing — find out why), then implement.
2. `php -l` both files. Gate green.
3. **PROVE IT BITES:** move your migration out of `src/Laravel/Migrations/`, confirm the gate goes RED naming the absent constraints, restore, confirm GREEN. Report both directions.
4. **MySQL acceptance is MANDATORY.** Background + 8s-polls. SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY). It must show: (a) a valid child row LANDS; (b) an orphan is REFUSED with MySQL error **1452 read from `$e->errorInfo[1]`** — the DRIVER slot, NEVER SQLSTATE; (c) the CONTROL half, where the SAME orphan with `SET SESSION foreign_key_checks = 0` **LANDS**. Without the control half the negative assertion is vacuous. **A family whose MySQL half is missing is NOT done.** Watch for **3780**: `tf_users.account_id` signedness must match every child's exactly.
   A sibling lane `MYSQL-HARNESS` is repairing `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` (applies two migrations twice → `1050 Table already exists`) — NOT yours. If your MySQL half fails with `1050`, record it, do NOT work around it, do NOT edit `UpdateIngestor.php`, do NOT weaken assertions; report the exact text.
5. Report the anti-rot-gate delta, measured, with the command.

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. A hand-written join column list is FORBIDDEN — see D-018 for the sanctioned way to derive them instead.
2. **NEVER widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to NO parent — a NEW inconsistency, worse than the state it replaced. If a relation cannot be constrained without a key change: leave it out, record the MECHANICAL reason, report it. Do not force it.
3. Every negative assertion ships with a control half.
4. DISCOVER, do not transcribe.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with ~18 sibling lanes; commits belong to the integrator. Touch only your own three files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Laravel/**` is on the allow-list; `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape or a join column list into a TEST or a GATE. Every shape comes from executing the shipped migration, `MirrorCatalog`, or `TlParser::parseFile()`.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`. The MySQL scratch password is a committed loopback throwaway already in the repo — never replace it with a real credential.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK: exact file paths created, your 19-relation list with the command, **the verdict on the non-`id`-column hazard**, which D-018 case you used and the derivation you recorded, the RED→GREEN evidence, the prove-it-bites pair, the full MySQL output showing 1452 from `$e->errorInfo[1]` plus the control half landing, the measured gate delta, and every relation you left out with its mechanical reason. **A report without a file on disk is not evidence.**

I'll start by registering as my first action, then proceed.

Registered. Now reading the template and plan.

Now writing the migration and gate to disk immediately (Rule 2).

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
