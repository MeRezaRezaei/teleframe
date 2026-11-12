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

You are lane `FK-F4`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 helpers for read-only investigation and bounded sub-suite runs; the three files in YOUR OWNERSHIP SECTION are yours alone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 1 plus "Global Constraints".

## ⛔ READ THIS FIRST — A WATCHDOG WILL KILL YOU IF YOU GO SILENT

**The harness cancels any lane that produces no observable output for ~60 seconds.** Your previous run died exactly that way: `canceled: cancelled: silent for over a minute with no observable output`. This is the single biggest cause of failure in this project. MANDATORY:
- **Never run any command in the FOREGROUND for more than ~40 seconds.** A `timeout -k 10 900 vendor/bin/phpunit …` in the foreground WILL kill you.
- Launch long work in the BACKGROUND, then poll with SHORT calls:
  `nohup timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql > /tmp/fk-f4-mysql.log 2>&1 & echo "started $!"`
  then repeat `timeout -k 5 30 tail -5 /tmp/fk-f4-mysql.log` — each poll is observable output.
- **Keep EVERY tool call's own timeout at 40 seconds or less.**
- **NEVER write scratch output into the repo root.** Everything under `/tmp`.

## WHAT THE PREVIOUS (DEAD) RUN OF THIS LANE ALREADY ESTABLISHED — verify and build on it, do not re-derive

1. **STEP 1 IS DONE.** You derived the family relation list from the gate, including `tf_saved_star_gifts_can_craft_at(account_id,id) → tf_saved_star_gifts` and the `_can_edit_*` siblings. Re-derive the full list and COUNT it yourself with the command; the plan's sizing figure is 16.
2. **Parent keys confirmed from the executed schema:** `tf_saved_star_gifts` PK = `(account_id, id)`; `tf_saved_star_gifts_gift` PK likewise `(account_id, …)`. You were mid-way through proving that the `tf_saved_star_gifts_message` and `…_from_id` legs resolve to the gift's **OWN PRIMARY KEY read from the executed schema**, not merely a same-named column. **Finish that proof** — it is this family's load-bearing hazard. A same-named column is NOT the same thing, and MySQL error 6125 (parent key not unique) is how you find out you got it wrong.
3. **You hit a REAL, UNRESOLVED migration failure** just before dying: `MIGRATION FAILED /home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_08_000100…` — i.e. an **already-shipped** migration, not yours. **Find out what that failure is and whether it blocks your family's MySQL half.** Get the full error text from your probe log. If it is a pre-existing defect in a shipped migration, do NOT edit that migration (a fix to an already-shipped migration must land in a NEW file — check `git cat-file -e <tag>:<path>` first) and do NOT weaken your assertions: report it precisely.
4. You had begun measuring **constraint-name lengths** against MySQL's 64-character limit, comparing the existing suffixes `_acc_tenant_fk` and `_msg_parent_fk`. Keep every identifier you emit **≤ 64 characters** (error 1059) — this family has long table names, so this is a real hazard. Finish that measurement.
5. You confirmed **MySQL 8.4.11 answers on 127.0.0.1:3306**, and read `tests/Concerns/RunsMysqlMigrations.php` / `tests/MySql/MySqlTestCase.php` (note: the connection is NAMED `mysql`, but many curated migrations assume another connection — you observed this). `tests/MySql` IS registered in `phpunit.xml.dist` (lines 43-45) — no need to re-check.

FILES YOU OWN (nobody else may write these):
- `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php`
- `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php`
- `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php`

FILES YOU MUST NOT TOUCH — HELD BY THE INTEGRATOR, touching either is a red build:
- `tests/Schema/MySqlDialPortabilityTest.php` (holds `CURATED_DIAL_COUNT`)
- `tests/Schema/ShipDialGoldenTest.php` (holds the `assertLessThanOrEqual` pin)
- `docs/schema/mirror-relation-graph.md` (GENERATED — regenerated only by the integrator from a clean tree)
Do NOT edit either dial pin. Do NOT run the graph generator. Do NOT edit `src/Laravel/Migrations/2026_09_08_000100*` or any other shipped migration.

**READ THESE FIRST — the template:**
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php`
- `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php`
- `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php`

## YOUR REMAINING STEPS
2. Write the SQLite gate FIRST. Confirm it is RED before implementing. A test that was supposed to be red and came back green guards nothing — find out why.
3. Write the migration THROUGH the family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`), so the join columns and the on-delete rule stay derived from ONE place. **A hand-written join column list is FORBIDDEN.** Verify the helper list by READING the migrations that call each helper — do not trust prose or my summary.
4. SQLite gate green.
5. **PROVE IT BITES:** move your migration file out of `src/Laravel/Migrations/`, confirm the gate goes RED naming the absent constraints, restore, confirm GREEN. Report both directions.
6. **MySQL acceptance is MANDATORY, and for YOUR family it is the load-bearing half.** Background + poll per the protocol above. It must show: (a) a valid child row LANDS; (b) an orphan is REFUSED with MySQL error **1452 read from `$e->errorInfo[1]`** — the DRIVER slot, NEVER SQLSTATE; (c) the CONTROL half, where the SAME orphan with `SET SESSION foreign_key_checks = 0` **LANDS**. Without the control half the negative assertion is vacuous. **A family whose MySQL half is missing is NOT done.** Confirm explicitly that **NO 6125 and NO 3780** occur when your constraints are created — that is how you know you picked the real primary key and the right signedness.
   IMPORTANT: a sibling lane `MYSQL-HARNESS` is repairing `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` (it applies two migrations twice → `1050 Table already exists`). That file is NOT yours. If your MySQL half fails with `1050`, that is THAT defect: record it, do NOT work around it, do NOT edit `UpdateIngestor.php`, do NOT weaken your assertions. Re-run once, then report the exact error text. Distinguish it clearly from the `2026_09_08_000100` failure above.
7. Report the anti-rot-gate delta, measured, with the command.

## THE FOUR RULES THAT DECIDE WHETHER A FAMILY CAN LAND
1. A hand-written join column list is FORBIDDEN — every constraint goes through the family's existing Blueprint helper.
2. **NEVER widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to NO parent — a NEW inconsistency, strictly worse than the state it replaced. If a relation cannot be constrained without a key change: leave it out, record the MECHANICAL reason, report it. Do not force it.
3. Every negative assertion ships with a control half.
4. DISCOVER, do not transcribe. Never hand-write table names into the migration.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with sibling lanes. Commits belong to the integrator. Touch only your own three files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Laravel/**` is on the allow-list; `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- Never hand-write a table shape or a join column list into a TEST or a GATE. Every shape comes from executing the shipped migration, `MirrorCatalog`, or `TlParser::parseFile()`.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`. The MySQL scratch password is a committed loopback throwaway already in the repo — never replace it with a real credential.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK: exact file paths created, your derived relation count WITH the command, the gift-PK uniqueness proof, the full `2026_09_08_000100` failure text with your verdict on whether it blocks you, the constraint-length measurements, the RED→GREEN evidence, the prove-it-bites pair, the full MySQL output showing 1452 from `$e->errorInfo[1]` plus the control half landing and NO 6125/3780, the measured gate delta, and every relation you left out with its mechanical reason. **A report without a file on disk is not evidence.**

I'll start by registering myself, then read the protocol and plan.

Registered. Now reading the protocol and plan.

Plan read. Now reading the template files and checking tree state.

Gift PK proof captured. Now measuring name lengths and investigating the `2026_09_08_000100` failure.

Found it: the `1142` is a **grant-scope** issue on a per-lane database, not a defect in that migration. Verifying with the default database.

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
