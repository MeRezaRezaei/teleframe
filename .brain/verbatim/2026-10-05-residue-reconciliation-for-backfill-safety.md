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

You are lane `RESIDUE-RECONCILE`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. Do NOT expand into a neighbouring lane's files. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 helpers; the files in YOUR OWNERSHIP SECTION are yours alone.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read Task 5 plus "Global Constraints".

## ⛔ READ THIS FIRST — A WATCHDOG WILL KILL YOU IF YOU GO SILENT

**The harness cancels any lane that produces no observable output for ~60 seconds.** Two previous runs of THIS lane died exactly that way: `canceled: cancelled: silent for over a minute with no observable output`. MANDATORY:
- **Never run any command in the FOREGROUND for more than ~40 seconds.** `vendor/bin/phpunit --no-coverage tests/Backfill` MUST NOT run in the foreground — it exceeded 1500s standalone.
- Launch long work in the BACKGROUND, then poll with SHORT calls:
  `nohup timeout -k 10 1500 vendor/bin/phpunit --no-coverage tests/Backfill > /tmp/residue-backfill.log 2>&1 & echo "started $!"`
  then repeat `timeout -k 5 30 tail -5 /tmp/residue-backfill.log` — each poll is observable output.
- **Keep EVERY tool call's own timeout at 40 seconds or less.**
- **NEVER write scratch output into the repo root.** Everything under `/tmp`.

## WHAT THE PREVIOUS (DEAD) RUN OF THIS LANE ALREADY ESTABLISHED — verify and build on it, do not re-derive

1. **The production changes are COMMENT-ONLY.** A mechanical comparison showed `src/Schema/Mirror/MirrorFactWriter.php` and `src/Schema/Mirror/MirrorTableResolver.php` have **code-identical** content to HEAD — the diff is comments only, **no runtime change**. VERIFY this yourself; it materially changes the keep/revert calculus for those two paths.
   (Note: `git diff --stat` currently reports ~44 insertions / 8 deletions across those two files — reconcile that against the "comment-only" finding and report which is right.)
2. **The extraction is count-faithful**: the cases were extracted into traits preserving the original counts (5/41 and 4/27).
3. A `tests/Backfill` run was launched in the background before the lane died — **check `/tmp/residue-backfill.log` first; it may already have results.** Do not blindly re-run what already completed.

FILES YOU OWN (nobody else may write these) — 12 paths of UNVERIFIED residue inherited from a lane that died mid-audit:
- `src/Schema/Mirror/MirrorFactWriter.php` (modified)
- `src/Schema/Mirror/MirrorTableResolver.php` (modified)
- `tests/Backfill/CrawlReachesMessageIdOneTest.php` (modified)
- `tests/Backfill/MultiEndpointHistoryLandsTest.php` (modified)
- `tests/Backfill/CrawlToMessageIdOneCases.php` (untracked)
- `tests/Backfill/MultiEndpointHistoryLandsCases.php` (untracked)
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (modified)
- `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` (untracked)
- `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (untracked)

**UNVERIFIED — do not trust, do not commit as-is.** These paths touch the **ingest write path** and **rejected-row accounting** — both safety-critical. A dead lane wrote them and proved nothing.

## YOUR STEPS
1. `git diff` each modified path; read the untracked ones. Understand, do not skim.
2. Run the covering suites (background + poll per the protocol above):
   - `tests/Backfill`
   - `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/FabricatedMediaKeyTest.php`
   - `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/RejectedRowCostsOneRowTest.php`
3. MySQL half: `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (background + poll).
   NOTE: a sibling lane `MYSQL-HARNESS` is repairing a separate defect in `src/Teleframe/Ingest/UpdateIngestor.php::migrationPaths()` in parallel — that file is NOT yours. If your MySQL half fails with `1050 Table already exists`, that is THAT defect: record it, do NOT edit `UpdateIngestor.php`, do NOT weaken your assertions, and report the exact error text.
4. **HAND-CHECK THE SAFETY-CRITICAL PROPERTIES BY HAND — mandatory, not delegable to a test.** Write throwaway verification scripts under `/tmp` (never in the repo) and show the evidence:
   (a) **Rejected-row accounting**: a rejected row must cost EXACTLY ONE row and must NOT silently become a NULL/fabricated foreign key. Prove the tests actually assert this, and prove it by hand.
   (b) **Fabricated media key**: prove a fabricated media key is REJECTED, not accepted with a made-up key.
   (c) **Write-path integrity**: confirm the `MirrorFactWriter`/`MirrorTableResolver` change cannot make a real Telegram insert produce a row pointing at a nonexistent parent.
   If you cannot prove a property, SAY SO — an unproven property is a finding, not a pass.
5. **PROVE ANY TEST YOU KEEP CAN FAIL.** Break the production behaviour it guards (temporary edit, then revert), confirm the test goes red, restore, confirm green. A test inherited from a dead lane has never been shown to guard anything.
6. Decide **KEEP or REVERT per path**, with the evidence stated. State plainly which paths you reverted.

## HARD RULES
- An external failure (429, dropped stream, timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch only your own paths — and when reverting a path, revert ONLY that path with `git checkout -- <that one path>`, never broadly.
- **NEVER `git add -A` or `git checkout .`** — one such mistake already swept a live lane's in-flight work into another's commit on this branch.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex.
- Every number you publish is MEASURED by you, with the command, in that file's own docblock.
- Never `markTestSkipped` to reach green, never weaken an assertion, never delete a test to pass.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`. A previous lane wrote `session_flat.txt`/`session_wrapped.txt` (real session strings) into the repo root and broke the credential guard; L0 deleted them and the guard is green. Never write session-shaped output anywhere but `/tmp`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK: a per-path KEEP/REVERT table with evidence, the by-hand verification output for all three safety properties, the prove-it-bites result per kept test, the suite results honestly as ran-or-skipped, and every property you could NOT prove. **A report without a file on disk is not evidence.**

I'll start by registering as my first action.

Registered. Now checking prior run's log and the plan.

Prior Backfill run: **OK (46 tests, 234 assertions)**. Now reading the plan and current state.

**Confirmed: both `src/` files are 100% comment-only** (identical code-token streams). Now the test diffs.

`FabricatedMediaKeyTest` CODE DIFFERS (the `use` reorder). Let me isolate exactly what.

All three "modified" files are functionally inert (comments + a `use` reorder). Now the substantive work — the Backfill refactors.

Now let me prove the extraction is faithful — compare HEAD method bodies to trait bodies code-token-wise.

Extraction is **code-faithful** (14/15 and 15/17 methods byte-identical; only the DB-boot/FK seams moved to the host class). Now launching suites in background while I read the new files.

`tests/Backfill`: **OK (46 tests, 234 assertions)** — identical to the dead lane's run, so counts are faithful. `tests/Schema/Mirror` shows an **F**. Polling.

While that runs, let me read the MySQL test and the cases trait seams.

Progressing. Meanwhile launching the MySQL half and reading the traits.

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
