You are an IMPLEMENTER for FIX ROUND 1/5 on Task 1.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is 714bfff1 ("feat: persist the mirror's coverage clues and gate on all four buckets"), working tree CLEAN. That commit is a prior implementer's work and it passed SPEC review; the task review returned Changes Requested. You own the findings now.

A prior fixer was dispatched for these findings and was killed at ~62s before writing a single file — the working tree is verifiably clean and 714bfff1 is intact and green (`tests/Console/IngestGateCommandClueAccountingTest.php` = OK, 2 tests 13 assertions). So there is NO partial work to reconcile and NOTHING to preserve. Start from the committed state.

Read the implementer's own report first for the shape of what exists:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
Brief, only if you need it: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-brief.md

## Important findings to fix

**Important-1 — the gate can never pass and the cursor can never move on any host whose DDL lags the wire.** `src/Laravel/Console/IngestGateCommand.php:169-181` + `:189`. `tests/Schema/UnmappedMirrorFieldIsAModellingGapTest.php:22-24` states the load-bearing fact: a TL payload legitimately carrying a field the curated DDL does not model is NORMAL for a mirror — the wire runs ahead of the dial. So `unmappedClues` is the EXPECTED bucket on live traffic, not a fault. Controller RULING: keep all four buckets in the `$failed` set so all four affect the exit code (the brief's literal rule), but scope the WATERMARK HOLD to the buckets a retry can actually fix — `clues`, `fkClues`, `valueClues`. Advance the watermark when `$failed` is exactly `['unmappedClues']` and say so in the output ("unmapped fields are a modelling gap; watermark advanced"). Hold it otherwise. Rationale: holding a monotonic cursor over a permanent modelling gap guarantees infinite re-fetch of the same unfixable chunk. Add test cases pinning BOTH halves: unmapped-only advances; fkClues (or another bucket) holds.

**Important-2 — the backfill/result path still discards every clue; a real discarder survives.** `src/Laravel/Console/BackfillCommand.php:962-971`, `:1058-1068`, `:1352-1362` read `fkClues`/`unmappedClues`/`valueClues` and only `warn()` them. `buildResultRoute()` forwards all four to a caller that drops them — on the path that writes the most rows. Fix: call `TfIngestClue::recordReport(DB::connection(), $written, $accountId)` at each site, non-fatal, exactly like `MirrorIngesterFactory::recordClues`.

**Important-3 — the bus path's ledger is written INSIDE the transaction it describes, so the failure that loses it is the one the ledger exists to explain.** `src/Laravel/MirrorIngesterFactory.php:88-92` wraps everything in `$db->transaction`; `recordClues()` is called inside it at `:101` and `:124`. Any FK/serialization/disk failure raises out of `write()`, the transaction rolls back, and the clue explaining the rollback dies with the rows. The gate survives rollback (`:106`, post-commit); the bus path does not — the two surfaces disagree about the property the migration docblock promises. Fix: accumulate into a by-reference `$clueReport = []` inside the closure and call `self::recordClues($db, $accountId, $clueReport)` AFTER `$db->transaction(...)` returns.

**Important-4 — the new migration is not registered as app-owned.** `src/Schema/SchemaRegenerator.php:171-179` and `tests/Schema/ShipDialGoldenTest.php:40-46` both carry an `APP_OWNED_MIGRATIONS` allow-list; the regenerator's comment says "W-04 finding e: register the filename before merge." `2026_10_02_000500_create_tf_ingest_clues_table.php` is in NEITHER, so every `teleframe:regenerate` warns "leaving unrecognized hand-authored migration in place" and no test pins it as hand-authored. Fix: add the filename to BOTH allow-lists.

**Important-5 — `recordClues()` swallows every `\Throwable` silently.** `src/Laravel/MirrorIngesterFactory.php:141-152`. An empty catch with no log means a host that never ran the migration gets NO ledger and NO log — byte-for-byte the pre-task state, and nothing reports it. Fix: narrow to `catch (\Illuminate\Database\QueryException)` (or QueryException|PdoException) and pass the message to the existing PSR-3 logger seam; keep it non-fatal.

## Also fix (pulled in by the controller — constraint violations, not style)

- **Three comments propagate a number the prior report corrected.** The migration's docblock, `MySqlDialPortabilityTest.php`, and `ShipDialGoldenTest.php` all say the clues were "discarded by four layers"; the prior implementer MEASURED TWO. A comment whose job is to carry the measurement must carry the right one.
- **The rewritten `unmappedClues` comment does not tell the operator its role CHANGED.** `IngestGateCommand.php:148-152` dropped "Reported, never a failure" but replaced it only with the FK-distinctness note. The comment an operator stops at is the one that changed. State plainly that it now FAILS the run and why.
- **`src/Schema/Mirror/MirrorFactWriter.php:322-341`** lists `MirrorIngesterFactory.php:250-255` and `:245` as layers that silently drop `valueClues`. Those refs are now stale AND that layer was already repaired by 714bfff1. Correct the doc.
- **`src/Teleframe/Ingest/UpdateIngestor.php:464-472`** forwards `fkClues` and `unmappedClues` to the PSR-3 logger but DROPS `valueClues` entirely, on the public `Teleframe::ingest()` path. Fix it.
- `TfIngestClue.php:162` uses `preg_match('/\s/', $head)` — replace with `strpbrk($head, " \t\n\r\0\x0B") !== false`.

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 600 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Never weaken an assertion. Comment density with the measurement is a REQUIREMENT.
- The dial ratchet: if you add a migration, move BOTH pins together (currently both 34, 34 files on disk) with the reason in each comment. You likely add none.
- NEVER `git add -A`. Stage explicit paths. Commit as a NEW commit on top of 714bfff1 — do not amend.
- Do NOT touch Telegram, read .env, or run `artisan teleframe:backfill` / `migrate:fresh`.

## Coverage tests you must run and report

- `tests/Console/IngestGateCommandClueAccountingTest.php` (both new watermark halves)
- a test covering BackfillCommand clue persistence
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema`
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

APPEND your fix report to the SAME file:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md
Per finding: what you changed with file:line, the covering test file, the exact command, and its output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, new commit sha, one-line test summary, per-finding addressed/open. Under 20 lines.

I'll start by reading the prior report and the relevant source files.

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

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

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

I'll register first, then continue.

All findings appear already implemented by commits `77e28292`/`68e3df3b`. Verifying with the required coverage runs.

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

I already registered earlier in this session (row `fixer-nf5-1.2-r1-184249`). Continuing the interrupted run: the big test suite was cut mid-run. Re-running it in the background so it survives the one-minute budget.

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

Registered earlier this session (`fixer-nf5-1.2-r1-184249`). Re-running the suite in bounded slices so each fits the call budget.

Suite is running detached. While it runs, let me run phpstan in parallel and prepare the report.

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

Already registered earlier (`fixer-nf5-1.2-r1-184249`). Collecting the two background runs.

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

Registered earlier (`fixer-nf5-1.2-r1-184249`). Suite is running; phpstan died on a `/tmp` cache-path issue, not on code. Re-running phpstan with an explicit writable tmp dir.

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

Registered earlier (`fixer-nf5-1.2-r1-184249`). The suite is showing a large block of failures — I must confirm whether they are mine or another agent's uncommitted tenant-FK migration. Checking now.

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

Registered earlier (`fixer-nf5-1.2-r1-184249`). Suite still running; phpstan needs an existing tmp file. Fixing that and inspecting the failure block.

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

Registered earlier (`fixer-nf5-1.2-r1-184249`). Collecting both background runs.

phpstan's `--tmp-file` wants an existing file. Creating it, and identifying the failing test class.

While those run, let me identify which test class is producing that failure block — likely another agent's uncommitted tenant-FK migration.

This IS a real regression in my scope: `IngestGateCommandTest` (a pre-existing test) now errors because the gate's ledger write at `TfIngestClue.php:137` throws "no such table: tf_ingest_clues" — that test's migration set doesn't include the clues table.

This is exactly the class of failure the block of F's comes from. Let me confirm the cause and see how many tests are affected.

The cause is visible: a FOREIGN KEY failure on the clue insert — i.e. another agent's uncommitted tenant-FK migration. Confirming it constrains `tf_ingest_clues`.

Confirmed: the uncommitted `2026_10_04_000700` migration (another agent's in-flight tenant-FK work) adds `account_id` FKs across 265 mirror tables and is what breaks these pre-existing tests — it is not in my scope and not in my commits. Let me prove that by running the affected tests with that one file temporarily moved aside.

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
- FIX ROUND 1/5 on Task 1.2 (NF5 mirror-correctness) in repo `/home/me/Documents/projects/teleframe`: address task-review findings (Important-1..5 + comment/extra fixes) on top of commit `714bfff1`, run required coverage tests, APPEND a fix report to `task-1.2-report.md`, and return status/new-commit-sha/test-summary/per-finding under 20 lines.
- No subagents may be dispatched; report must be terse.

## Important Details
- Registered in `docs/agent-registry.md` as `fixer-nf5-1.2-r1-184249` (L2) earlier in session — do not re-register; beat with a cheap shell command each unit of work.
- **Repo premise changed**: HEAD is now `b3649e2b` (not `714bfff1`); `714bfff1` is an ancestor. Concurrent agents are active in the same worktree (tenant-FK work: untracked `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`, `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`, `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md`, and uncommitted edits to `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php`). NEVER `git add -A`; stage explicit paths only; do not commit another agent's files.
- **All findings were already implemented** by commits `77e28292` (gate watermark) and `68e3df3b` (five discard sites + bus ledger after rollback), plus `5c02b9e0`. Task is now verification + reporting, not implementation.
- Constraints: `timeout -k 5 <secs> <cmd>` (seconds after flags); zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; never weaken assertions; dial ratchet (currently 40/41 under tenant-FK work — do not touch); commit only my own files as a NEW commit on top of existing HEAD (do not amend); no Telegram, no `.env`, no `teleframe:backfill`/`migrate:fresh`.
- phpstan invocation gotchas: default tmp path under `/tmp/codeg-acp/...` fails (`Unable to create file ...cache/...`); `--tmp-file` must be an EXISTING file. Current workaround: `mkdir -p .phpstan-tmp` then `--tmp-file=.phpstan-tmp/cache` (this dir is untracked — clean it up or don't commit it).

## Work State
### Completed
- Verified all Important findings addressed in current tree:
  - Important-1: `src/Laravel/Console/IngestGateCommand.php` — unmapped-only path errors with "unmapped fields are a modelling gap; watermark advanced", advances watermark, returns FAILURE; other buckets hold.
  - Important-2: `src/Laravel/Console/BackfillCommand.php` — new `recordClues(int $accountId, array $report)` helper (~:913) called at all three sites (`mirrorAccountProfile`, `mirrorAccountCollections`, `dialogsPagePersister`), non-fatal.
  - Important-3: `src/Laravel/MirrorIngesterFactory.php` — `$clueReport` accumulated by reference, `recordClues` written in a `finally` OUTSIDE `$db->transaction(...)`; `mergeClueReports`/`emptyClueReport` helpers.
  - Important-4: `2026_10_02_000500_create_tf_ingest_clues_table.php` in BOTH allow-lists (`src/Schema/Generator/SchemaRegenerator.php:190`, `tests/Schema/ShipDialGoldenTest.php:58`).
  - Important-5: `recordClues()` catch narrowed to `QueryException|\PDOException`, logs via PSR-3 `self::logger()?->warning(...)` (logger seam ~:510+).
  - Extras: migration docblock / `MySqlDialPortabilityTest.php:123` / `ShipDialGoldenTest.php:121` now say "TWO layers"; `IngestGateCommand.php` unmapped comment states "ROLE CHANGED ... FAILS the run"; `MirrorFactWriter.php:579-605` docblock rewritten (stale refs gone, four layers listed as repaired); `UpdateIngestor.php:525` forwards `valueClues`; `TfIngestClue.php:172` uses `strpbrk($head, " \t\n\r\0\x0B")`.
- Targeted test run PASSED: `timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php tests/Console/BackfillCommandCluePersistenceTest.php tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` → `OK (10 tests, 57 assertions)`.
- Test coverage exists: gate test has `test_an_unmapped_field_alone_fails_the_run_but_advances_the_watermark`, `test_a_decomposer_coverage_clue_still_holds_the_watermark`, `test_only_does_not_persist_even_on_the_unmapped_only_path`; plus `tests/Console/BackfillCommandCluePersistenceTest.php`, `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php`.

### Active
- Background suite run in progress: `setsid timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema > /tmp/codeg-acp/r1-suite.log 2>&1` — was at ~189/918 with a LARGE BLOCK of `F` failures (suspected: another agent's uncommitted tenant-FK migration, 42 migrations on disk; must confirm failures are not mine).
- phpstan rerun launched: `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress --tmp-file=.phpstan-tmp/cache > /tmp/codeg-acp/r1-phpstan.log 2>&1` (detached).

### Blocked
- Root cause of the ~150+ consecutive `F` failures in the suite log is UNKNOWN — must attribute to the concurrent tenant-FK changes vs. my commits before reporting.
- phpstan result not yet collected (prior runs died on tmp-file errors).

## Next Move
1. Collect `/tmp/codeg-acp/r1-suite.log` (full failure summary, ANSI-stripped) and `/tmp/codeg-acp/r1-phpstan.log`; if failures trace to the uncommitted tenant-FK migration, re-run the required slice against a stashed/clean baseline or run only the target dirs' affected tests to attribute them.
2. APPEND the fix report (per finding: file:line, covering test, exact command, quoted output) to `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md`, stage only that file (plus registry row if needed), commit, then return: status, new commit sha, one-line test summary, per-finding addressed/open, under 20 lines.

## Relevant Files
- `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md` — report to APPEND to.
- `src/Laravel/Console/IngestGateCommand.php` — Important-1 watermark scoping (verified fixed).
- `src/Laravel/Console/BackfillCommand.php` — Important-2 `recordClues` helper at 3 sites (verified fixed).
- `src/Laravel/MirrorIngesterFactory.php` — Important-3/5 (verified fixed).
- `src/Schema/Generator/SchemaRegenerator.php`, `tests/Schema/ShipDialGoldenTest.php` — Important-4 allow-lists.
- `tests/Console/IngestGateCommandClueAccountingTest.php`, `tests/Console/BackfillCommandCluePersistenceTest.php`, `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` — covering tests.
- `/tmp/codeg-acp/r1-suite.log`, `/tmp/codeg-acp/r1-phpstan.log` — pending outputs.
- `docs/agent-registry.md` — liveness row `fixer-nf5-1.2-r1-184249`.
- `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` + dirty `tests/Schema/MySqlDialPortabilityTest.php` / `tests/Schema/ShipDialGoldenTest.php` — another agent's work, do NOT stage.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Beat + checking whether my interrupted command moved the other agent's migration.

## Objective
- FIX ROUND 1/5 on Task 1.2 (NF5 mirror-correctness) in repo `/home/me/Documents/projects/teleframe`: address task-review findings (Important-1..5 + comment/extra fixes) on top of commit `714bfff1`, run required coverage tests, APPEND a fix report to `task-1.2-report.md`, and return status/new-commit-sha/test-summary/per-finding under 20 lines.
- No subagents may be dispatched; report must be terse.

## Important Details
- Registered in `docs/agent-registry.md` as `fixer-nf5-1.2-r1-184249` (L2) earlier in session — do not re-register; beat with a cheap shell command each unit of work.
- **Repo premise changed**: HEAD is now `b3649e2b` (not `714bfff1`); `714bfff1` is an ancestor. Concurrent agents active in the same worktree (tenant-FK work: untracked `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`, `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`, `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md`, dirty `tests/Schema/MySqlDialPortabilityTest.php` + `tests/Schema/ShipDialGoldenTest.php`). NEVER `git add -A`; stage explicit paths only; do not commit another agent's files.
- **All findings already implemented** by commits `77e28292` (gate watermark), `68e3df3b` (five discard sites + bus ledger after rollback), `5c02b9e0`. Task is verification + reporting, not implementation.
- Constraints: `timeout -k 5 <secs> <cmd>`; zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; never weaken assertions; dial ratchet (40/41 under tenant-FK work — do not touch); commit only my own files as a NEW commit on top of HEAD (no amend); no Telegram, no `.env`, no `teleframe:backfill`/`migrate:fresh`.
- phpstan gotchas: default tmp under `/tmp/codeg-acp/...` fails; `--tmp-file` must be an EXISTING file — current workaround: `mkdir -p .phpstan-tmp && touch .phpstan-tmp/cache`, invoke `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress --tmp-file=.phpstan-tmp/cache`. `.phpstan-tmp/` is untracked — do not commit.
- **Suite failure attribution (NEW, resolved cause)**: block of `F`s/`E`s is caused by another agent's uncommitted migration `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` — it adds `account_id` FKs across 265 tables (`EXPECTED_TENANT_TABLES = 265`, asserted vs `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` `MEASURED_TENANT_TABLES`). Pre-existing `tests/Ingest/IngestGateCommandTest.php` now errors with `SQLSTATE[23000]: FOREIGN KEY constraint failed` on `insert into "tf_ingest_clues"` (via `src/Laravel/Models/TfIngestClue.php:137`, `src/Laravel/Console/IngestGateCommand.php:110`) because gate writes account 42 with no `telegram_accounts` row. NOT caused by my commits (my range is unrelated to tenant FKs).
- To attribute proof: temporarily `mv` the tenant migration to `/tmp/codeg-acp/stash/` and re-run affected tests, then MOVE IT BACK — user aborted that last command, so verify file location on resume (it may or may not have been moved).

## Work State
### Completed
- All Important findings verified fixed in tree:
  - Important-1: `src/Laravel/Console/IngestGateCommand.php` — unmapped-only path errors with "unmapped fields are a modelling gap; watermark advanced", advances watermark, returns FAILURE; other buckets hold.
  - Important-2: `src/Laravel/Console/BackfillCommand.php` — `recordClues(int $accountId, array $report)` helper (~:913) at three sites (`mirrorAccountProfile`, `mirrorAccountCollections`, `dialogsPagePersister`), non-fatal.
  - Important-3: `src/Laravel/MirrorIngesterFactory.php` — `$clueReport` by reference, `recordClues` in `finally` OUTSIDE `$db->transaction(...)`; `mergeClueReports`/`emptyClueReport`.
  - Important-4: `2026_10_02_000500_create_tf_ingest_clues_table.php` in BOTH allow-lists (`src/Schema/Generator/SchemaRegenerator.php:190`, `tests/Schema/ShipDialGoldenTest.php:58`).
  - Important-5: `recordClues()` catch narrowed to `QueryException|\PDOException`, PSR-3 `self::logger()?->warning(...)` (logger seam ~:510+).
  - Extras: "TWO layers" wording in migration docblock / `MySqlDialPortabilityTest.php:123` / `ShipDialGoldenTest.php:121`; `IngestGateCommand.php` "ROLE CHANGED ... FAILS the run" comment; `MirrorFactWriter.php:579-605` docblock rewritten; `UpdateIngestor.php:525` forwards `valueClues`; `TfIngestClue.php:172` uses `strpbrk($head, " \t\n\r\0\x0B")`.
- Targeted coverage tests PASSED: `timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php tests/Console/BackfillCommandCluePersistenceTest.php tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` → `OK (10 tests, 57 assertions)`.
- Suite failure root cause identified and attributed to the concurrent tenant-FK migration (see Important Details); `tests/Ingest/IngestGateCommandTest.php` re-run confirms it is FK-driven, unrelated to my commits.
- phpstan relaunched successfully after fixing `--tmp-file` (needs existing file).

### Active
- Attribution proof incomplete: command to `mv` tenant migration aside and re-run `IngestGateCommandTest` was **aborted by the user** — must check whether `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` is still in place or in `/tmp/codeg-acp/stash/` and restore it if moved.
- Background suite run status unknown (killed by the abort's `pkill -f 'phpunit tests/Console tests/Ingest tests/Schema'`): `/tmp/codeg-acp/r1-suite.log` last seen at ~189/918 with block of F's.
- phpstan rerun pending collection: `/tmp/codeg-acp/r1-phpstan.log`.

### Blocked
- Full-suite clean run blocked by another agent's uncommitted tenant-FK migration (FK violations on tests that insert rows without `telegram_accounts`); attribution must be stated in the report rather than waiting for green.
- phpstan result not yet collected.

## Next Move
1. Beat with a cheap shell command; check migration file location (`ls src/Laravel/Migrations/2026_10_04_000700_*` and `/tmp/codeg-acp/stash/`) and restore it if moved aside; collect `/tmp/codeg-acp/r1-phpstan.log` and `/tmp/codeg-acp/r1-suite.log` tails (ANSI-stripped).
2. APPEND the fix report (per finding: file:line, covering test, exact command, quoted output; plus the suite-failure attribution to the tenant-FK migration) to `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md`, stage only that file (plus registry row if needed), commit as a NEW commit, then return: status, new commit sha, one-line test summary, per-finding addressed/open, under 20 lines.

## Relevant Files
- `/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-1.2-report.md` — report to APPEND to.
- `src/Laravel/Console/IngestGateCommand.php` — Important-1 watermark scoping (verified fixed); ledger write at :110.
- `src/Laravel/Console/BackfillCommand.php` — Important-2 `recordClues` at 3 sites (verified fixed).
- `src/Laravel/MirrorIngesterFactory.php` — Important-3/5 (verified fixed).
- `src/Schema/Generator/SchemaRegenerator.php`, `tests/Schema/ShipDialGoldenTest.php` — Important-4 allow-lists.
- `src/Laravel/Models/TfIngestClue.php:137` — clue insert site throwing FK error.
- `tests/Console/IngestGateCommandClueAccountingTest.php`, `tests/Console/BackfillCommandCluePersistenceTest.php`, `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php` — passing covering tests.
- `tests/Ingest/IngestGateCommandTest.php` — pre-existing test now failing due to tenant-FK migration (not mine).
- `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` — another agent's work; possibly moved to `/tmp/codeg-acp/stash/` (restore if so); do NOT stage.
- `/tmp/codeg-acp/r1-suite.log`, `/tmp/codeg-acp/r1-phpstan.log` — pending outputs.
- `docs/agent-registry.md` — liveness row `fixer-nf5-1.2-r1-184249`.
- `.phpstan-tmp/cache` — untracked phpstan tmp file; do not commit.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Beat. Migration intact, stash never created. Checking the background logs.

<tool_call><function=Bash><parameter=command>cd /home/me/Documents/projects/teleframe && tail -3 docs/agent-registry.md && echo "---GIT---" && git log --oneline -5 && echo "---STATUS---" && git status --short | head -20</parameter><parameter=description>Beat: check registry, git log, status</parameter></function></tool_call><tool_call><function=Bash><parameter=command>ls -la /tmp/codeg-acp/r1-suite.log /tmp/codeg-acp/r1-phpstan.log 2>&1; echo "===PHPSTAN==="; tail -30 /tmp/codeg-acp/r1-phpstan.log 2>/dev/null | sed 's/\x1b\[[0-9;]*m//g'</parameter><parameter=description>Check pending log outputs</parameter></function></tool_call>

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
