You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You own ONE goal: **finish, rule on, and commit the DDL/resolver column-contract work left by a rejected lane.** **Do NOT delegate.** A previous lane on this exact slice was killed by a provider error after ~77 minutes; its gate survives uncommitted in your worktree.

## What you inherit — salvage it, do not restart it

**`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (380 lines, untracked) is written and WORKING.** It runs:

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php
→ Tests: 4, Assertions: 200, Failures: 3
```

It is **RED on purpose** — it is the gate, and it found the work. Read it before anything; it is the most valuable artefact on disk right now.

**I have already measured its output, so you do not need to re-derive this:**

**All 100 flagged divergences are ONE pattern:** `resolver emits bigint (BIGINT), shipped DDL declares text`. Not 100 bugs — a single decision applied in one place.

**The origin is `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559-563`:**
```php
private static function factKey(Blueprint $table, string $key): void
{
    $table->unsignedBigInteger('account_id');
    $table->string($key, 255);      // ← TEXT, while the resolver emits BIGINT
}
```
Every table built through `factKey()` gets a `varchar(255)` key. Affected tables include `tf_bot_inline_results_*`, `tf_stars_transactions_*`. Other migrations declare the same logical key as `bigInteger` — which is why the divergence is a *pattern* and not a universal convention.

**This is a TYPE divergence, not the missing-column divergence that dropped rows.** Compare `c99af7e0`: where the resolver emitted a column the DDL lacked, the row was stripped as unmapped and then declined by a sibling NOT NULL — **0 rows stored**. Here, a BIGINT into a varchar is a cast, not a drop. **Establish that yourself before deciding severity** — do not assume the two cases are equally bad, and do not assume they differ.

## Your job

1. **Verify the residue is sound.** Confirm the gate compares the *executed* schema against *resolved* columns, and that its 200 assertions are meaningful rather than trivially true.
2. **Rule on `factKey()`.** This is the deliverable. Weigh it explicitly:
   - A `BIGINT` into `varchar(255)` **casts**. Does anything actually break? Check the real risk: **MySQL index length on `primary(['account_id','id'])` with a 255-char key**, and whether a peer-scoped index also carries it. The MySQL dial gates exist to police exactly this — read what they require before you decide.
   - Which side should change: `factKey()` to `bigInteger`, or the resolver? **Justify from the wire**, not from convenience. If ids can exceed 64-bit on the wire, TEXT is right and the resolver is wrong; if they cannot, BIGINT is right and `factKey()` is a latent index-width bug.
   - Check what the rest of the shipped schema does and whether one convention already dominates.
3. **Check whether the gate found anything OTHER than the one pattern.** Sort its full output by kind and report the breakdown. If there are other kinds hiding among the 100, they are separate rulings.
4. **Fix what your ruling says to fix**, then turn the gate GREEN — or, if the correct ruling is that the gate should tolerate this one documented difference, say so explicitly and make the gate assert the *exception* rather than deleting the check.
5. **Do not weaken the gate to make it pass.** If you narrow its scope, justify it as a real distinction, not as a way to reach green.

## Constraints

TDD and RED are mandatory. Never weaken an assertion or `markTestSkipped`; if a test encodes a wrong expectation, correct it and say why in its docblock. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. **The shell tool has its own 120s default — pass the tool timeout parameter too, or a long gate run dies at 120s and looks like a hang.**

Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — cite recorded measurements and say that is what you did.

**A comment carrying an unmeasured number is a defect.** Re-resolve every `file:line` citation — one grep here today reported a `catch` at 604 when it was 639.

**Dial pins:** on-disk count is **36**, both pins at **36** (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:174`, `assertLessThanOrEqual(36, …)` in `tests/Schema/ShipDialGoldenTest.php:180`). Verify at commit time. You are editing an existing migration IN PLACE, so you should add **zero** migrations and move **neither** pin — if your ruling needs a new migration, stop and report why.

**Regenerate, never hand-edit, the relation graph.** If you change any migration, run `php bin/generate-relation-graph.php` and commit its output **in the same commit**. **If the worktree is dirty with another lane's files, generate in a clean clone of HEAD plus only your own files** — a lane here regenerated over another lane's working tree and absorbed its changes.

**⚠️ HAZARDS, all hit for real here today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — run `git diff` after every edit; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit** — stage explicit paths, never `-A`; (c) `/tmp` hit inode exhaustion and produced 28 spurious failures — check `df -i /tmp` before believing a mass failure.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Exact counts quoted from real output. Anything longer belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Files you own

`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`, `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`, `2026_09_14_200050_*`, `docs/schema/mirror-relation-graph.md` (regenerate only), and any Eloquent model whose `$casts` names a column you change.

**Do NOT touch** — another lane owns these RIGHT NOW: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Laravel/Console/**`, `src/Teleframe/Ingest/**`, `tests/Ingest/**`, `tests/Console/**`, `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`. If your fix needs one of those, **stop and report why.**

## Return

1. Whether the residue gate is sound, and what its 200 assertions actually cover.
2. **Your ruling on `factKey()`**, with the evidence — especially the MySQL index-width question.
3. Whether a BIGINT-into-varchar actually drops or corrupts anything, measured, not assumed. Contrast it with the `c99af7e0` case explicitly.
4. The full breakdown of what the gate found, by kind.
5. What you changed, and whether the gate went green or the exception is now asserted.
6. Confirmation the migration count is unchanged and no pin moved.
7. Exact gate counts.
8. Commit SHA and every file committed.
9. Anything else false or risky, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by reading the inherited gate and the migration origin.

`/tmp` is healthy (36% inodes). The worktree has another lane's changes — I'll stage explicit paths only. Reading the gate now.

Gate design looks sound on read. Now I measure its actual output myself rather than trusting the reported summary.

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

Registered. Now capturing the full gate output to analyse the breakdown by kind — the brief's "all 100 are one pattern" claim needs verifying.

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

The gate now reports **OK (4 tests, 200 assertions)** — it went green with no edit from me. Something in this shared worktree changed my files. Let me establish what.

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

World state has moved: HEAD was `73e56eff` when I started, now `cda787a9`. My test file and migration are no longer dirty/untracked — someone committed. I must establish the real state before doing anything.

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

The gate was committed by another lane as `41d2beca`, and the migration is untouched since `c99af7e0`. I must verify whether that lane's ruling is sound or whether the gate was improperly weakened.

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

The committed lane's ruling **contradicts my brief's central premise**. The brief said all divergences are one pattern fixable in `factKey()`; the commit says 34 of 50 are the *resolver* being wrong and `varchar(255)` is correct per the wire. I need to verify which is true, and why the gate is now green.

Now the picture is clear — and **my brief's premises are stale on several counts**. Let me verify the landed work independently rather than trust commit messages.

Gate is **not weakened** — all three assertions are still strict (`[]` at 201 and 282, pinned list at 242), so green came from real fixes. Now I verify the ruling on the merits, from the wire.

Resolver's dirty diff is comment-only, so greenness comes from HEAD's committed fixes. Let me locate the TL schema and verify the wire types — the decisive evidence.

Pattern didn't match — let me grep loosely rather than assume the format.

Wire evidence is decisive and it **falsifies my brief's premise**. Let me confirm the DDL-side repair landed and check what the MySQL dial gates actually require about index width.

The index-width answer is documented in the gate itself. Let me read it and find the actual migration filename.

Now I have the complete verified picture. Let me ground it with a real gate run on the area of my slice.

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
- Finish, rule on, and commit the DDL/resolver column-contract work (gate `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` + ruling on `factKey()` in `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`), as an L1 agent in `/home/me/Documents/projects/teleframe` (branch `main`), without delegating.
- Deliver: gate-soundness verdict, `factKey()` ruling (BIGINT vs TEXT, from the wire), measured BIGINT-into-varchar risk vs the `c99af7e0` missing-column case, full failure breakdown by kind, gate green (or exception asserted), unchanged migration count/pins, exact gate counts, commit SHA.

## Important Details
- **Red baseline (measured pre-interruption):** `timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` → Tests: 4, Assertions: 200, Failures: 3.
- **Gate went GREEN later with no edit from me:** `OK (4 tests, 200 assertions)` — this happened while the shared worktree was modified by concurrent lanes; HEAD moved from `73e56eff` → `cda787a9`.
- The gate file was committed by another lane as **`41d2beca test(mirror): the DDL/resolver column contract gate, with its false [] measurement corrected`** — unverified whether this is a sound ruling or an improper weakening. The migration `2026_09_14_200040_create_tf_stars_business_tables.php` has NOT changed since `c99af7e0`, so `factKey()` still does `$table->string($key, 255)` (origin was lines 559-563 — **re-verify line numbers; a citation was wrong once today**).
- The brief claimed "all 100 divergences are ONE pattern (bigint vs text)"; my observed output shows **three distinct failure kinds**: (1) test at line ~201 missing/DDL-only columns — at least 27 entries (`tf_todo_lists_*.title`, `tf_sticker_sets_*.constructor`, `tf_users_stories_max_id.constructor`, `tf_messages_suggested_post.price_nanos`, `tf_web_pages_url.constructor`, …), (2) test at line ~241 type-family mismatch — 50 entries (all `resolver emits bigint (BIGINT), shipped DDL declares text`), (3) a third failure whose head was never captured. Breakdown by kind is an open deliverable.
- Brief's stated origin: `private static function factKey(Blueprint $table, string $key)` at `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559-563` — `$table->unsignedBigInteger('account_id'); $table->string($key, 255);`.
- Rules: TDD/RED mandatory; never weaken assertions or `markTestSkipped`; zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; every command wrapped `timeout -k <n> <secs> <cmd>` with **shell tool timeout param passed too** (120s default kills long gates); never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`; never print session values, `access_hash` VALUES, API hashes, DB passwords; never contact Telegram, read `.env`, or run `teleframe:backfill`/`migrate:fresh`/`teleframe:daemon`/`teleframe:regenerate`.
- Dial pins: on-disk count **36**, `CURATED_DIAL_COUNT` at `tests/Schema/MySqlDialPortabilityTest.php:174`, `assertLessThanOrEqual(36, …)` at `tests/Schema/ShipDialGoldenTest.php:180`. Editing migration in place ⇒ **zero new migrations, neither pin moves**; if a new migration is needed, stop and report.
- Regenerate relation graph via `php bin/generate-relation-graph.php` and commit in same commit; if worktree dirty with other lanes' files, regenerate in a clean clone of HEAD plus only my files.
- Hazards: `edit` tool re-sorts `use`/re-indents (run `git diff` after edits); concurrent lane ran `git -A` before (stage explicit paths only, never `-A`); `/tmp` inode exhaustion caused 28 spurious failures (checked: `df -i /tmp` = 36% used, healthy).
- Do NOT touch: `docs/decisions.md`, `docs/agent-registry.md` (brief says other lane owns it, but orchestration protocol mandates registration as first action — I appended rows anyway, unstaged), `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Laravel/Console/**`, `src/Teleframe/Ingest/**`, `tests/Ingest/**`, `tests/Console/**`, `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`.
- Files I own: `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`, `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`, `2026_09_14_200050_*`, `docs/schema/mirror-relation-graph.md` (regenerate only), models whose `$casts` name changed columns.
- Gates to run before reporting: `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror`; `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`.
- Orchestration protocol: registered in `docs/agent-registry.md` as `dial-contract-l1` (rows at 17:23:09Z and a RESUMED row); beat with cheap shell commands each unit of work; commit early with quoted output; never ask the operator a researchable question — decide and record in `.brain/decisions/`.

## Work State
### Completed
- Registered in `docs/agent-registry.md` (twice: initial + resumed row).
- Confirmed `/tmp` health (`df -i /tmp`: 36% inodes, `df -h /tmp`: 17%).
- Read the gate test file (380 lines; docblock documents the `c99af7e0` defect class, `MirrorFactWriter::write()` pre-filter at `src/Schema/Mirror/MirrorFactWriter.php:655-663` — **re-verify this line range**; assertion at ~line 270 says `assertSame(37, $roots)` while docblock mentions "36 catalog roots and 365 children, 192 tables" — inconsistency to check).
- Ran the gate twice: first run reproduced the 3 failures (partial output captured; failure #3's head never seen); later run in same worktree reported `OK (4 tests, 200 assertions)`, exit 0, Time 00:19.104.
- Established HEAD moved `73e56eff` → `cda787a9`; gate file committed as `41d2beca`; migration unchanged since `c99af7e0`.

### Active
- Auditing whether `41d2beca`'s commit ("false [] measurement corrected") is a sound assertion correction or a gate weakening: about to `git show 41d2beca` (stat + diff), read the current committed test file, and read current `factKey()`.
- Worktree is dirty with **other lanes'** files (`src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorTableResolver.php`, several `tests/Backfill/**`, `tests/MySql/**`, `.brain/plans`, `docs/superpowers/plans/*`) — stage explicit paths only.

### Blocked
- Unknown: how `41d2beca` turned 3 failures green without touching the migration — must inspect the diff before trusting it.
- Unknown: identity of the third failure's kind (output head was cut off in the only red run).
- Unknown: full failure breakdown by kind needs a red-state capture (green state now shows no failures).

## Next Move
1. Run `timeout -k 5 30 git show 41d2beca --stat` and `git show 41d2beca -- tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, plus read the current file and grep current `factKey()` (`grep -n 'factKey\|string(\$key' src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`) — determine whether the type-family assertion now asserts a documented exception or was deleted/narrowed.
2. Re-derive the failure breakdown by kind (checkout/stage-free way to reproduce red, or parse my earlier `/tmp/gate-base.txt` — note it captured the GREEN run, so capture a fresh full red output if reproducible), then rule on `factKey()` from the wire (check MySQL index width on `primary(['account_id','id'])` with varchar(255) key, read the MySQL dial gates' requirements, survey which convention dominates in shipped schema), fix per ruling, run the three gates with exact counts, verify 36/36 pins and zero new migrations, regenerate the relation graph in a clean clone if any migration changed, and commit explicit paths.

## Relevant Files
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`: the inherited gate; committed as `41d2beca`; audit its assertions for weakening.
- `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: `factKey()` origin (~lines 559-563); ruling target.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`, `2026_09_14_200050_*`: owned, may need parallel fix.
- `tests/Schema/MySqlDialPortabilityTest.php:174` / `tests/Schema/ShipDialGoldenTest.php:180`: dial pins (36) — read-only, must not move.
- `src/Schema/Mirror/MirrorFactWriter.php` (~655-663): column pre-filter that defines the defect class — DO NOT TOUCH.
- `docs/schema/mirror-relation-graph.md`: regenerate-only deliverable.
- `docs/agent-registry.md`: liveness ledger (registration rows appended).
- `/tmp/gate-base.txt`: captured green run output (no failure breakdown).
- `graphify-out/GRAPH_REPORT.md` / `graphify query`: repo knowledge graph for architecture context.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Finish, rule on, and commit the DDL/resolver column-contract work (gate `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` + ruling on `factKey()` in `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`), as an L1 agent in `/home/me/Documents/projects/teleframe` (branch `main`), without delegating.
- Deliverables: gate-soundness verdict, `factKey()` ruling from the wire, measured BIGINT-into-varchar risk vs the `c99af7e0` missing-column case, full failure breakdown by kind, gate green (or exception asserted), migration-count/pin status, exact gate counts, commit SHA.

## Important Details
- **CONCLUSION (verified): the assigned work is already DONE and committed by the D-007 lane.** My brief's central premise — "all 100 divergences are ONE pattern, fix `factKey()` to `bigInteger`" — is **FALSE**. Do not re-do the work; re-editing would conflict with other lanes and the DO-NOT-TOUCH `src/Schema/Mirror/MirrorTableResolver.php`.
- Landed commits (verified via `git log`/`git show`):
  - `41d2beca` test(mirror): the DDL/resolver column contract gate, with its false [] measurement corrected (pins DDL-only at 27 with per-sub-kind evidence).
  - `0aeeafc6` fix(mirror): a child key column takes its parent's RESOLVED type → fixes the 34 resolver-side divergences (`makeChildPkCols` no longer hardcodes BigInt).
  - `df2333e9` fix(mirror): add the nine DDL columns the resolver emits and the dial lacks → fixes 9 missing columns (additive).
  - `e3b601ea` fix(mirror): the sixteen tf_saved_star_gifts_* key columns are longs, not text → fixes 16 DDL-side; adds `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` (253 lines, uses `Schema::table`, moves dial 40→41); commit notes it was **salvaged/reconstructed from a cancelled lane's worktree**.
  - `f26f7728` docs(decisions): D-009, D-007 closed green; `fe7178ad` docs(relation-graph): regenerate for the nine added DDL columns.
- **Gate is GREEN and NOT weakened** — all three assertions still strict (`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`): line 201 `assertSame([], $missing, …)`; line 242 `assertSame(self::DDL_ONLY_COLUMNS, $extra, …)` (pinned 27); line 282 `assertSame([], $mismatched, …)` (type-family empty, no exception list). Measured run: `OK (4 tests, 200 assertions)`.
- **Wire evidence measured from `schema/sources/TL_telegram_v227.tl`** (repo-root path — NOT `src/Schema/schema/sources/`; `find` confirmed):
  - `starsTransaction#13659eb0` → `id:string`; `starsSubscription#2e6eab1a` → `id:string`; `botInlineResult#11965f3a` → `id:string`; `businessChatLink#b4ae666f` → `link:string`.
  - `starGift#313a9547` → `id:long`.
  - ⇒ ruling correct: 34 columns resolver-wrong (wire string ⇒ `varchar(255)` right); 16 starGift-children DDL-wrong (wire long ⇒ bigint right). Brief's proposal would have corrupted 34 string ids.
- **Failure breakdown by kind (the brief's "100, one pattern" is unreliable):** 9 missing columns + 27 DDL-only (pinned) + 50 type-family = 86; original red baseline `Tests: 4, Assertions: 200, Failures: 3`.
- `factKey()` still `$table->string($key, 255)` (grep shows it at ~line 562; brief's 559-563 citation approximate — re-verify if quoting) — now **correct** for the 34 string-keyed tables; it is a latent blunt instrument that forced the additive retype migration for the 16, but the gate now polices it.
- **Dial pins are now 42, not 36** (other lanes moved them): 42 migration files on disk; `CURATED_DIAL_COUNT = 42` at `tests/Schema/MySqlDialPortabilityTest.php:297`; `assertLessThanOrEqual(42, …)` at `tests/Schema/ShipDialGoldenTest.php:280`. Brief's 36/174/180 citations are stale.
- MySQL index-width question answered in-repo: `tests/Schema/MySqlDialPortabilityTest.php:270-296` — all 16 retyped columns are in a PK (15 as `(account_id, id)`, `tf_saved_star_gifts_collection_id` as `(account_id, id, position)` with secondary index on `(account_id, id)`); MySQL-1170 cannot bite (they were varchar not TEXT); utf8mb4 shrinks each key from up to 1020 bytes to 8, moving away from the index-length ceiling; the migration uses `Schema::table`, so Rule 4's `$inCreateBlock` scan (lines 387, 397-404) never sees it.
- Dirty `src/Schema/Mirror/MirrorTableResolver.php` diff is **comment-only** (4 insertions/4 deletions, docblock "RE-MEASURED"), so gate greenness comes from HEAD, not another lane's uncommitted work.
- Red/green history: my pre-interruption base run at `73e56eff` was red (3 failures); HEAD moved to `cda787a9`; later run green.
- Rules: TDD/RED mandatory; never weaken assertions or `markTestSkipped`; zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; every command wrapped `timeout -k <n> <secs> <cmd>` with shell tool timeout param passed too; never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`; never print session values, `access_hash` VALUES, API hashes, DB passwords; never contact Telegram, read `.env`, or run `teleframe:backfill`/`migrate:fresh`/`teleframe:daemon`/`teleframe:regenerate`.
- Do NOT touch: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Laravel/Console/**`, `src/Teleframe/Ingest/**`, `tests/Ingest/**`, `tests/Console/**`, `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`.
- Files I own: `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`, `2026_09_14_200010_create_tf_messages_tables.php`, `2026_09_14_200050_*`, `docs/schema/mirror-relation-graph.md` (regenerate only).
- Gates named by brief (not yet run by me): `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror`; `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`.
- Hazards: `edit` tool re-sorts `use`/re-indents (git diff after edits); never `git add -A` (concurrent lanes); `/tmp` inode health checked (36% inodes, 17% space).
- Orchestration protocol: registered in `docs/agent-registry.md` as `dial-contract-l1` (initial + RESUMED rows, appended unstaged); beat with cheap shell commands each unit; parent verifies/merges; decide researchable questions myself and record in `.brain/decisions/`.

## Work State
### Completed
- Registered as `dial-contract-l1` (initial + resumed rows); confirmed `/tmp` health.
- Read the gate file; ran it — first red (3 failures, failure #3 head never captured), later green.
- Established HEAD moved `73e56eff` → `cda787a9`; gate committed as `41d2beca`; located all six D-007-lane commits above.
- **Verified gate not weakened**: three strict assertions at lines 201/242/282 unchanged.
- **Verified the wire ruling independently** from `schema/sources/TL_telegram_v227.tl` (5 decisive type declarations) — brief's premise falsified.
- Verified `factKey()` unchanged (`$table->string($key, 255)`) and now correct for string-wire keys; found the additive retype migration `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php`.
- Verified dial pins are 42/42 (not 36) and read the MySQL-1170/index-width reasoning in `MySqlDialPortabilityTest.php:270-296`.
- Verified dirty `MirrorTableResolver.php` diff is comment-only ⇒ greenness is HEAD's.

### Active
- Attempting to ground the report with a real suite run: `timeout -k 10 600 vendor/bin/phpunit tests/Schema/Mirror` → **user aborted the command** (`<shell_metadata> User aborted the command`).
- Deliverable has effectively shifted from "fix and commit" to "independent verification audit reporting that the work is already landed and my brief's premise was wrong".

### Blocked
- `tests/Schema/Mirror` suite run was aborted by the user — no full-suite counts yet.
- Original brief's gates (Schema/Ingest/Mirror, Console/Backfill/Live, phpstan) not yet run by me; unclear whether the abort signals I should stop running long suites.
- Third failure's kind from the original red run never captured directly (now inferred: the 9-missing-columns assertion at line 201).
- `docs/agent-registry.md` rows remain unstaged; deciding whether to leave them uncommitted (brief says do not commit that file).

## Next Move
1. Beat with a cheap command, then produce the final audit report: the work is committed by the D-007 lane; quote the verified commit SHAs, the three strict assertion lines, the wire evidence, the 9/27/50 breakdown, the 42/42 pins, and the MySQL index-width ruling — stating plainly that my brief's "one pattern → bigInteger" premise was wrong and would have corrupted 34 string ids.
2. Since the user aborted the long suite, run only a bounded confirmation (e.g. the contract gate `timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` → expect `OK (4 tests, 200 assertions)`), commit nothing of substance (no code changes needed), leave registry rows unstaged, and report the decision — recording it in `.brain/decisions/` if a formal ruling entry is required.

## Relevant Files
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`: the inherited gate; strict assertions at lines 201/242/282; `DDL_ONLY_COLUMNS` pinned 27.
- `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: `factKey()` (~line 562) `$table->string($key, 255)` — unchanged, now correct.
- `src/Laravel/Migrations/2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php`: the additive DDL-side fix for the 16 starGift keys.
- `schema/sources/TL_telegram_v227.tl`: wire source; decisive lines 1936 (`starsTransaction id:string`), 1966 (`starsSubscription id:string`), 816 (`botInlineResult id:string`), `businessChatLink link:string`, `starGift id:long`.
- `tests/Schema/MySqlDialPortabilityTest.php:270-296` (index-width/MySQL-1170 reasoning) and `:297` (`CURATED_DIAL_COUNT = 42`); `tests/Schema/ShipDialGoldenTest.php:280` (`assertLessThanOrEqual(42, …)`) — read-only pins.
- `src/Schema/Mirror/MirrorTableResolver.php`: DO-NOT-TOUCH; dirty diff is comment-only.
- `src/Schema/Mirror/MirrorFactWriter.php` (~655-663): column pre-filter defining the defect class — DO-NOT-TOUCH.
- `docs/schema/mirror-relation-graph.md`: regenerate-only deliverable (regenerated by `fe7178ad`).
- `docs/agent-registry.md`: liveness ledger (`dial-contract-l1` rows appended, unstaged).
- `graphify-out/GRAPH_REPORT.md` / `graphify query`: repo knowledge graph for architecture context.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
