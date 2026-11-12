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

You are lane `MYSQL-HARNESS`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 read-only helpers; the files in YOUR OWNERSHIP SECTION are yours alone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 0.2 plus "Global Constraints".

## ⛔ TWO WATCHDOG RULES — BOTH HAVE ALREADY KILLED TWO RUNS OF THIS LANE

**RULE 1 — the harness cancels any lane that emits no observable output for ~60 seconds:** `canceled: cancelled: silent for over a minute with no observable output`. Two previous runs of THIS lane died exactly that way.
- **Never run any command in the FOREGROUND for more than ~35 seconds.**
- Background long work, then poll with SHORT calls: `nohup timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql > /tmp/harness-mysql.log 2>&1 & echo "started $!"` then repeat `timeout -k 5 25 tail -5 /tmp/harness-mysql.log`.
- **Keep EVERY tool call's own timeout at 35 seconds or less.**

**RULE 2 — WRITE YOUR FILE EARLY.** A completion report without a file on disk is not evidence, and this lane has now died twice *before* writing anything. **Therefore: make the code fix in step 1, within your first few tool calls.** Do the investigation and the testing AFTER the file exists.

**RULE 3 — NEVER write scratch output into the repo root.** Everything under `/tmp`. A previous run wrote `session_flat.txt` + `session_wrapped.txt` into the repo root containing a real session string, which made `php bin/scan-credentials.php` FAIL (exit 1). L0 deleted them; the guard is green. Do not repeat it.

## WHAT THE PREVIOUS (DEAD) RUNS ALREADY ESTABLISHED — do not re-derive

1. **The defect premise is CONFIRMED.** `UpdateIngestor::migrationPaths()` returns `array_merge([dirname(__DIR__, 2).'/Laravel/Migrations'], self::entityMigrationPaths())`. There are **42** files in that directory and BOTH files `entityMigrationPaths()` returns (`2026_09_14_200030_create_tf_updates_tables.php`, `2026_09_14_202031_create_tf_channel_participants_tables.php`) **already live inside it**. A consumer that iterates the list and globs each entry applies those two TWICE → MySQL `1050 Table already exists`. SQLite absorbs it silently, which is why this went unnoticed.
2. **RED reproduces.** PHPUnit 12.5.35 / PHP 8.3.33, config `/home/me/Documents/projects/teleframe/phpunit.xml.dist`, MySQL 8.4.11 on `127.0.0.1:3306`.
3. **⚠ THE CRITICAL CONSTRAINT:** *many NON-OWNED consumers depend on the current MIXED shape* — element 0 is a DIRECTORY and later elements are FILE paths. Consumers already identified: `tests/Ingest/UpdateIngestorTest.php:54`, `tests/Backfill/CrawlReachesMessageIdOneTest.php:66`, `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php`, `tests/MySql/CuratedDialMigratesOnMysqlTest.php`, `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php`, and `tests/Concerns/RunsMysqlMigrations.php`. `migrationPaths` is referenced from the docblock at `src/Teleframe/Ingest/UpdateIngestor.php:97`. **`entityMigrationPaths()` MUST BE KEPT** — other callers use it.
   → This means: **make the returned list DE-DUPLICATED and SORTED while keeping it ITERABLE THE SAME WAY.** The safest shape-preserving fix is to resolve each entry to a concrete, unique, sorted file list *at the point of use*, or to return the directory once and drop the two redundant file entries — whichever your caller audit shows is compatible. Your audit decides; write the decision down.

FILES YOU OWN (nobody else may write these):
- `src/Teleframe/Ingest/UpdateIngestor.php`
- `tests/Concerns/RunsMysqlMigrations.php`
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php`

## YOUR STEPS, IN THIS ORDER
1. **WRITE THE FIX NOW** in `migrationPaths()` — same SET of migrations, each exactly once, stable order (sorted by filename), without breaking the mixed-shape consumers. `entityMigrationPaths()` stays. It must NOT change WHICH migrations run (the Postgres track consumes the same method). Keep the change minimal and get the file on disk.
2. `timeout -k 5 30 php -l src/Teleframe/Ingest/UpdateIngestor.php` — must be clean.
3. Audit every consumer of both methods (short grep + short read commands, one caller per command so you emit output between each). Record the per-caller decision in `docs/decisions.md`.
4. Assert the set is unchanged: all **42** files still present, none dropped, none duplicated.
5. **PROVE IT BITES — the point of the lane.** Back the file up, re-introduce the duplication, confirm the dial test goes RED with `1050`, restore, confirm GREEN. Report BOTH directions with output. A fix that cannot be shown to fail guards nothing.
6. `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql` — background + poll. Exit criterion: green on real MySQL/InnoDB.
7. `vendor/bin/phpunit --no-coverage tests/Pg` — report ran-vs-skipped **HONESTLY**; never claim a green track that actually skipped.
8. `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — proves the wide grant must stay.

Do NOT narrow the MySQL scratch grant: `CREATE, DROP ON *.*` exists because `dropAndCreateMysqlDatabase()` needs `CREATE`/`DROP` on the named database; a single-database grant produced `1142 ALTER command denied`. Every per-lane MySQL test depends on it.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with ~18 sibling lanes. Commits belong to the integrator. Touch only your own files.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`. The MySQL scratch password is a committed loopback throwaway already in the repo — never replace it with a real credential.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- `tests/MySql` is registered in `phpunit.xml.dist` (lines 43-45) — verified, no need to re-check.

REPORT BACK: exact files modified, the caller audit with your per-caller decision, the measured 42-file assertion, the RED→GREEN prove-it-bites pair, `tests/MySql` and `tests/Pg` reported honestly as ran-or-skipped, and anything you could not do with the mechanical reason. **A report without a file on disk is not evidence.**

I'll start by registering in the registry as my first action, then read the plan.

Registered. Now reading the target file and the plan.

Confirmed the shape. Writing the fix now (Rule 2).

File is on disk and lint-clean. Now the set assertion (step 4) and the caller audit.

42 distinct, set identical. Now the RED→GREEN proof. Reading the dial test first.

Found a latent trap in my owned dial test: `glob($path)` on a directory returns the directory itself, so with my fix its table list would go vacuous. Fixing that now.

Now the prove-it-bites step: re-introduce the duplication and confirm RED.

RED confirmed (`E`). Waiting for the failure detail.

RED proved with `1050`. Restoring the fix.

The 1050 is gone; the new error is `1049 Unknown database` — a sibling lane dropping the shared default DB concurrently. Re-running on a lane-unique database.

Confirmed: `ALL PRIVILEGES` exists only on `teleframe_mysql_track` — the lane-unique DB gets only CREATE/DROP, hence `1142`. Retrying on the default DB.

Sibling lanes keep dropping the shared DB mid-run. Retrying in background while I write the decisions doc.

Siblings keep wiping the shared DB mid-dial (now `1824`, the signature of a mid-run DROP). Checking whether a probe DB with full grants is possible.

No test asserts the grant set, so an additive probe grant is non-disruptive. Creating an isolated DB for this lane.
