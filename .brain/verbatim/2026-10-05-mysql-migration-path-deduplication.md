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

You are lane `MYSQL-HARNESS`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. You must NOT expand into any neighbouring lane's files and you must NOT re-decide the goal. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 read-only helpers (they may nest to L3); the files in YOUR OWNERSHIP SECTION are yours alone and no child may write them.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read your section (Task 0.2) plus the "Global Constraints" block before starting.

**MANDATORY FIRST ACTION** (registration gate), before reading anything, before any research, before any thinking out loud: append ONE row to `docs/agent-registry.md` with your agent id `MYSQL-HARNESS`, `L1`, rung `execute`, parent `teleframe-L0`, your assigned artifact (the file paths below), your start time, and the timestamp of that first action. If you do not know your own session id, state it in your first message and continue anyway.

FILES YOU OWN (nobody else may write these):
- `src/Teleframe/Ingest/UpdateIngestor.php`
- `tests/Concerns/RunsMysqlMigrations.php`
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php`

THE DEFECT (already measured, not guessed). `UpdateIngestor::migrationPaths()` around line 227 does:
```php
return array_merge(
    [dirname(__DIR__, 2).'/Laravel/Migrations'],   // the DIRECTORY (42 files)
    self::entityMigrationPaths(),                  // TWO FILES THAT ALREADY LIVE INSIDE THAT DIR
);
```
`entityMigrationPaths()` (around line 213) returns `2026_09_14_200030_create_tf_updates_tables.php` and `2026_09_14_200031_create_tf_channel_participants_tables.php`, and both are already inside the directory the first element names. A consumer that iterates the returned list and globs each entry therefore applies those two TWICE → MySQL `1050 Table already exists`. SQLite absorbs the duplicate silently, which is why it went unnoticed. VERIFY this yourself with `ls` before fixing it — do not take my word for it.

YOUR STEPS:
1. Reproduce and capture the exact error:
   `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php 2>&1 | tail -40`
   Background it (`nohup … > /tmp/mysqlharness.log 2>&1 &`) if it exceeds 120s. Expect `1050 Table already exists`.
2. De-duplicate in `migrationPaths()` — the SAME SET of migrations, stable order (sorted by filename), each file exactly once. **KEEP `entityMigrationPaths()`** — other callers use it. It must NOT change WHICH migrations run: the Postgres track consumes the same method.
3. Assert the set is unchanged: all **42** files still present.
4. **PROVE IT BITES** — this step is mandatory and is the whole point. Back the file up, re-introduce the duplication, confirm the dial test goes RED with `1050`, restore, confirm GREEN. Report BOTH directions with the output. A fix that cannot be shown to fail guards nothing.
5. Whole track green: `TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql 2>&1 | tail -40`
6. Postgres lane unaffected (same method): `timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20` — report ran-vs-skipped HONESTLY; do not claim a green track that actually skipped.
7. Per-lane database still works, which proves the scratch grant must stay wide: `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php 2>&1 | tail -20`

DO NOT narrow the MySQL scratch grant. The grant `CREATE, DROP ON *.*` exists precisely because `dropAndCreateMysqlDatabase()` needs `CREATE`/`DROP` on the named database; a grant scoped to one database only produced `1142 ALTER command denied`. Every per-lane MySQL test depends on the wide grant.

HARD RULES THAT BIND YOU:
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, seconds sized to that command's real expected duration. Exit 124 is a NAMED FAILURE you report — never a silent retry loop.
- Long runs are NOT for your terminal. Anything measured in minutes goes to GitLab CI via `glab` (host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Fire it, then CONTINUE. Never report a pipeline green without having observed it — the honest phrasing is `CI running (run N) — watcher pending`.
- An external failure (429, dropped stream, provider timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit. Do not declare a blocker. A `timeout` bounds ONE attempt, never the retry loop.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, `git checkout`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes running right now. Commits belong to the integrator. Touch only your own paths.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex (`sscanf`/string funcs only). `tests/` may use regex.
- TDD and the RED step is NOT optional: confirm the test fails for the RIGHT reason before implementing. A test that was supposed to be red and came back green guards nothing — find out why and report it.
- A gate must PROVE it can fail. Every negative assertion ships with a control half.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- A fix to an already-shipped migration lands in a NEW file. Check `git cat-file -e <tag>:<path>` first if that applies.
- Never print a session value, an `access_hash` VALUE, an API hash, or a real DB password. The MySQL scratch password is a committed loopback throwaway already in the repo — never replace it with a real credential, never read `.env`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- `tests/MySql` is already registered in `phpunit.xml.dist` — verify with `tests/Concerns/TestSuiteRegistrationTest.php` rather than assuming.

EXIT CRITERION: the whole `tests/MySql` suite is green on real MySQL/InnoDB AND provably fails when the defect is reintroduced. Report both.

REPORT BACK (this is what I collect): exact file paths created/modified, the measured 42-file assertion, the RED→GREEN prove-it-bites pair with output, the `tests/MySql` and `tests/Pg` results reported honestly as ran-or-skipped, and anything you could not do with the mechanical reason. **A completion report without a file on disk is not evidence** — eleven previous lanes reported completion and produced nothing.

I'll start with the mandatory registration before anything else.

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
Context on why the run was interrupted / resumed: The run was interrupted mid-task (task reported status=canceled with "Result no longer cached"). Registry row for MYSQL-HARNESS is present, so the lane came alive; no files of yours are on disk yet — src/Teleframe/Ingest/UpdateIngestor.php and tests/Concerns/RunsMysqlMigrations.php are still unmodified. Pick your original Task 0.2 back up where you stopped.

Registry row is banked. Picking the task back up — first reading the plan section and the current code.

Now the code. Let me verify the defect myself with `ls` as instructed.

Defect premise confirmed: 42 files, both entity files already inside that directory. Reading the method.

Defect confirmed exactly as described. Now the consumer side.

Critical detail spotted: many non-owned consumers depend on the **mixed shape** (directory first, then files). I must read them before choosing the fix shape.

Mechanism fully confirmed. Let me read the remaining owned files and the migration itself.

MySQL 8.4.11 live, wide grant confirmed. Now my test file.

Found a second real bug in my own file: `expectedRootTables()` uses `glob($path)`, which returns `[dir]` for a directory and `[]` for a file — so it collects **nothing**. Starting the reproduction now.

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
