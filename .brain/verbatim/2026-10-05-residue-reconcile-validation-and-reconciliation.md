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

You are lane `RESIDUE-RECONCILE`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide it yourself and RECORD it in `docs/decisions.md` — do not ask anyone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 5 plus "Global Constraints".

## ⛔ THREE WATCHDOG RULES THAT HAVE ALREADY KILLED TWO RUNS OF THIS LANE

**RULE 1 — the harness cancels any lane silent for ~60 seconds:** `canceled: cancelled: silent for over a minute with no observable output`.
- **Never run a command in the FOREGROUND for more than ~30 seconds.**
- Poll with **8-SECOND** polls, NOT 30-second ones. A sibling lane was killed by two consecutive 32-second polls = 64s with no emission. Use: `timeout -k 5 8 tail -3 /tmp/x.log` and repeat, so output lands between polls.
- **Keep EVERY tool call's own timeout at 30 seconds or less.**

**RULE 2 — A REPORT WITHOUT A FILE IS NOT EVIDENCE.** This lane has died twice before finishing. Land your verdict in writing (a registry row + a decision note) as soon as you have it, then keep verifying.

**RULE 3 — NEVER write scratch output into the repo root.** Everything under `/tmp`. A sibling lane wrote `session_flat.txt` + `session_wrapped.txt` (real session strings) into the repo root and broke `php bin/scan-credentials.php` (exit 1); L0 deleted them and the guard is green. Never do this.

## WHAT TWO PREVIOUS (DEAD) RUNS ALREADY ESTABLISHED — this is most of your answer

1. **`tests/Backfill` ALREADY PASSES: `OK (46 tests, 234 assertions)`** (from `/tmp/residue-backfill.log`). Check that log FIRST. Do NOT re-run the full Backfill suite unless you change something that affects it.
2. **Both `src/` files are 100% COMMENT-ONLY — no runtime change.** Mechanically verified: `MirrorFactWriter.php` and `MirrorTableResolver.php` have **identical code-token streams** to HEAD (len 8173 vs 8173). A `git diff --stat` reporting ~44 insertions / 8 deletions is the *comment* volume, not code.
3. **`tests/Schema/Mirror/FabricatedMediaKeyTest.php` differs only by a `use`-statement REORDER** (10 vs 10 use statements). Functionally inert.
4. **The test extraction into traits is CODE-FAITHFUL**: `CrawlReachesMessageIdOneTest` → 14/15 methods byte-identical; `MultiEndpointHistoryLandsTest` → 15/17; the only differences are the DB-boot / FK-setup seam moved into the trait. The claimed counts (5/41 and 4/27) are preserved.

FILES YOU OWN (nobody else may write these):
- `src/Schema/Mirror/MirrorFactWriter.php` (modified)
- `src/Schema/Mirror/MirrorTableResolver.php` (modified)
- `tests/Backfill/CrawlReachesMessageIdOneTest.php` (modified)
- `tests/Backfill/MultiEndpointHistoryLandsTest.php` (modified)
- `tests/Backfill/CrawlToMessageIdOneCases.php` (untracked)
- `tests/Backfill/MultiEndpointHistoryLandsCases.php` (untracked)
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (modified)
- `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` (untracked)
- `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (untracked)

## WHAT YOU STILL MUST DO — finish the job, do not restart it
1. **Decide KEEP or REVERT per path NOW, on the evidence above**, and write it down: (a) the two `src/` files are comment-only — decide whether those comments earn their place or should be reverted as inert churn; (b) `FabricatedMediaKeyTest`'s `use` reorder — keep or revert; (c) the trait extraction — the evidence says it is faithful AND it de-duplicates real assertions across the SQLite and MySQL lanes, which is the point; (d) `RejectedRowCostsOneRowTest` + `BackfillCrawlReachesMessageIdOneOnMysqlTest` — new files, judge on merit.
2. **HAND-CHECK THE THREE SAFETY PROPERTIES BY HAND** — mandatory, not delegable to a test. Throwaway scripts under `/tmp` only. Show the output:
   (a) **Rejected-row accounting**: a rejected row costs EXACTLY ONE row and never becomes a NULL/fabricated foreign key.
   (b) **Fabricated media key**: a fabricated media key is REJECTED, never accepted with a made-up key.
   (c) **Write-path integrity**: the `MirrorFactWriter`/`MirrorTableResolver` change cannot make a real Telegram insert produce a row pointing at a nonexistent parent. Given the changes are comment-only, say so explicitly — that is the strongest possible answer, but verify it rather than assuming it.
   If you cannot prove one, SAY SO — an unproven property is a finding, not a pass.
3. **PROVE EACH KEPT TEST CAN FAIL.** Break the behaviour it guards (temporary edit, then revert), confirm red, restore, confirm green. `timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` is fine in the foreground; for anything slower, background + 8s-polls.
4. MySQL half: `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (background + 8s-polls).
   NOTE: a sibling lane `MYSQL-HARNESS` is repairing `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` in parallel — NOT yours. If your MySQL half fails with `1050 Table already exists`, that is THAT defect: record it, do NOT edit `UpdateIngestor.php`, do NOT weaken assertions, report the exact text.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with ~18 sibling lanes; commits belong to the integrator. To revert a path, revert ONLY that path: `git checkout -- <that one path>`. **NEVER `git checkout .`** — one such mistake already swept a live lane's work into another's commit.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK: the per-path KEEP/REVERT table with evidence, the by-hand output for all three safety properties, the prove-it-bites result per kept test, suite results honestly as ran-or-skipped, and every property you could NOT prove. **A report without a file on disk is not evidence.**

I'll start by registering in the registry as my first action.

Registered. Now checking the prior-run evidence.

Confirmed: `OK (46 tests, 234 assertions)`. Now inspecting my owned paths.

Worktree has shifted since the task was written. Checking.

Residue partly already committed. Let me record that immediately, then continue.

Both `src`-adjacent claims and two numbers need my own measurement. Verifying now.

Both comment corrections are factually right. Verifying the empty-base count and the 31-child number.

Found a stale number. Counting children independently.

**Defect found**: docblock says "31 measured child tables"; its own cited source says **29** (I counted 29 independently). Fixing my file.

Green. Now inspecting the trait extraction.

Counts confirmed (5 and 4 via traits). Landing the verdict file now per RULE 2, then continuing to verify.

This file's name and its contents disagree. Reading it fully.

File name is accurate — it's the precondition gate. Reading its assertions.

This test ships its own anti-vacuity proof. Running it and counting migrations.

Migration count is 42, docblock says 41. Checking whether a sibling lane added one.

Test green. Checking whether "41" was accurate when written or is stale.

`everyShippedMigration()` globs with no filter — so it executes 42, not 41. Measuring the table count too.

Polling while I read the MySQL lane test.

Measured: 42 migrations (docblock says 41), 270 tables ✓, 6 tables / 7 indexes ✓. Fixing the one wrong number.

Now the three by-hand safety properties. Starting with the code that implements them.

Now the core invariant. Checking `placeRow`'s decline path and `$inserted++` placement.

Now I'll prove property (a) by hand against the real writer. Checking `write()`'s signature.

Now the by-hand check for property (a) — rejected rows cost exactly one row.

A shape mismatch. Let me check what `write()` actually expects per row.

My script had the row shape wrong (`{table, row}` not flat). Fixing.

My probe schema was wrong — FK pointed at a non-existent `id` column (parent PK is `account_id`). Fixing the probe.

Property (a) **PROVEN**. Now property (b) — the fabricated media key.

Property (b): the resolver must not invent a media key, and an uncoverable key must be declined. Checking the resolver's key derivation first.

Now the by-hand check for property (b).

My `resolveAll([])` call shape is wrong. Checking the real signature.

Correcting: `resolveAll(['tf_message_medias'])` and the key is scope+key (no `account_id`).

Property (b) **PROVEN** by hand. Now property (c) — write-path integrity.

Both `src/` files are code-token-identical to HEAD. But I must check the *committed* change too — let me verify the residue was comment-only at commit time as well.

Every `src/` change across the whole residue lineage is comment-only. Now the runtime proof for (c): a real insert must not orphan.

All three properties **PROVEN**. Recording the verdict on disk now.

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
