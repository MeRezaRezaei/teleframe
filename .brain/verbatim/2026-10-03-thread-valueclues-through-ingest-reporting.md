Child level L2. Repo /home/me/Documents/projects/teleframe. You MAY nest (depth 3, disjoint files). **WRITE EARLY** — two sibling lanes were just killed mid-run and left nothing.

=== THE TASK: the `valueClues` bucket is computed and then thrown away ===

`MirrorFactWriter::write()` returns FOUR clue buckets:

    fkClues         a RELATIONSHIP the mirror lacks (FK / NOT NULL)
    unmappedClues   the shipped DDL does not MODEL this field
    valueClues      the VALUE does not fit the column the DDL gives it
                    (MySQL 1265/1364/1366/1406, SQLSTATE 22001)

Verified by me: `valueClues` appears in **ZERO** consumers —
`src/Teleframe/Ingest/MirrorResultIngester.php` (0), `src/Teleframe/Ingest/MirrorUpdateIngester.php` (0),
`src/Laravel/MirrorIngesterFactory.php` (0), `src/Laravel/Console/IngestGateCommand.php` (0).
Each rebuilds a NARROWER array. So a row dropped for a value fault shows as a lower `inserted`
(honest) with **no named reason anywhere** — and "silently dropped" is the exact defect class
this whole cycle exists to eliminate.

=== YOUR JOB ===

Thread `valueClues` through every layer between `write()` and the operator's console output.

1. **Find the real consumer list YOURSELF — do not trust the one above.** I verified those grep
   counts; I did NOT verify completeness. Find every reader of `write()`'s return and every
   consumer of `MirrorResultIngester::ingest()` / `MirrorUpdateIngester::ingest()`. Also locate
   `MirrorChunkSync.php` (named earlier but not found — it may not exist).
2. **Do NOT fold into `fkClues`.** The three buckets name three different axes; folding sends
   the next reader to the relationship graph instead of the column.
3. **Preserve the common path byte-for-byte** — no value faults ⇒ output identical to today.

=== FILE OWNERSHIP (yours exclusively) ===
`src/Teleframe/Ingest/MirrorResultIngester.php` · `src/Teleframe/Ingest/MirrorUpdateIngester.php`
· `src/Schema/Mirror/MirrorChunkSync.php` (if it exists) · `src/Laravel/MirrorIngesterFactory.php`
· `src/Laravel/Console/IngestGateCommand.php` · `src/Laravel/Console/BackfillCommand.php`
(**ONLY the clue-reporting sites** — I corrected a large docblock at :36-70 documenting a
measured 80.98% history-loss defect; READ IT FIRST, do not disturb it) · your tests under
`tests/Ingest/` or `tests/Console/`

**DO NOT edit `src/Schema/Mirror/MirrorFactWriter.php`** — I just added `1048`
(`isNotNullViolation()`) there. Read it, don't touch it.

=== PROOF (verbatim output each) ===
1. **RED** — inject a value fault through a consumer layer and show the reason never reaches
   command output. Reuse `tests/Ingest/MysqlFaultInjectingConnection.php` (read it — the
   established way to simulate a MySQL driver code on sqlite via `runQueryCallback()`) and the
   fixture in `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` (read it — note
   its `inserted` accounting: a skipped row must NOT count).
2. **GREEN** — the reason reaches output under its own label.
3. Common path byte-identical when there are no value faults.
4. The three buckets remain DISTINCT after threading.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l` each file; `git diff --stat`; the FULL consumer list with what you threaded.

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.**
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l file` — duration right after the flags.
- House style `str_contains`/`in_array`/`in`; `src/Laravel/` and `src/Teleframe/` are
  regex-allowed but prefer string functions.

=== RETURN ===
Full consumer list you found vs the one given, change per file, all 7 proofs with verbatim output.

I'll start by reading the files I must not disturb, and finding the real consumer list myself.

`MirrorChunkSync.php` exists — at `src/Teleframe/Ingest/`, not `src/Schema/Mirror/`. And there's a fifth consumer the brief didn't list: `UpdateIngestor.php`. Reading the forbidden-edit files first.

Now the consumer files and the test fixtures.

Two things the brief missed. Reading them.

Now let me see how the existing Console tests drive a command, so my RED proof lands on a real output surface.

Let me probe empirically what the decomposer actually emits — faster than more reading.

A genuine, pipeline-reachable refusal found. One more probe for the console surface:

Both proofs are now grounded in genuine refusals. Let me read the backfill test harness I'll reuse.

I have everything I need. First, capturing the current (pre-change) operator output so I can prove byte-identity later.

Now the RED test. Writing the console-surface proof first.

Two fixes needed. Probing the alternative fault field first:

Perfect — genuine refusal on a field discovery never reads. Applying both fixes:

Now correcting the docblocks that still name the old field:

The connection binding wasn't honored. Probing the exact resolution path:

`DatabaseManager::extend()` is the seam in this Laravel version, not `db.connection.*`:

Precondition was asserting before the command ran. Reordering:

**RED PROVEN.** The exact defect, verbatim: `facts:9` where the clean path prints `facts:10`, and no named reason anywhere. Saving the RED evidence and cleaning up my probes.

Note: `BackfillCommand.php` and `MirrorFactWriter.php` were **already modified by other lanes** — I'll touch only my clue sites. Now fanning out the threading across two disjoint file groups in parallel.

Both lanes are in flight. Collecting them (no polling loops — blocking waits only).

All six files are being written. Continuing to collect.

Console lane complete — my RED test now passes. Waiting on the ingest-layer lane.

Both lanes complete. Now I verify their work myself rather than trusting the reports.

All three loops present, docblock intact. Now proof 4 — the three buckets staying distinct *through* the threaded layers:

All 7 green. Now the GREEN proof and the full suites.

The tool's own limit hit before my `timeout` did. Re-running with the tool timeout raised:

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
- Thread `MirrorFactWriter::write()`’s `valueClues` bucket through all ingest/report/console layers under its own label.
- Preserve clean-path output byte-for-byte and prove FK, modelling, and value clues remain distinct.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- Do not edit `src/Schema/Mirror/MirrorFactWriter.php`; it already returns `valueClues`.
- Do not disturb the measured history-loss docblock around `src/Laravel/Console/BackfillCommand.php:36-70`.
- Never fold `valueClues` into `fkClues`.
- `IngestGateCommand` value table row must render only when non-empty; clean output must remain identical.
- Value clues do not alter gate failure/exit-code semantics.
- No commits, pushes, live Telegram, `.env`, or live gate.
- Shared dirty worktree includes unrelated existing modifications; edits must remain surgical.
- Consumer audit found:
  - `src/Teleframe/Ingest/MirrorResultIngester.php`
  - `src/Teleframe/Ingest/MirrorUpdateIngester.php`
  - `src/Teleframe/Ingest/MirrorChunkSync.php` — actual location, not `src/Schema/Mirror/`
  - `src/Laravel/MirrorIngesterFactory.php` — `buildResultRoute()`, both `buildResultMirror()` returns, and `ingestNestedSources()`
  - `src/Laravel/Console/IngestGateCommand.php`
  - `src/Laravel/Console/BackfillCommand.php` at `mirrorAccountProfile()`, `mirrorAccountCollections()`, and `dialogsPagePersister()`
  - Additional missed reader: `src/Teleframe/Ingest/UpdateIngestor.php::writeChildrenFromCatalog()` reads `fkClues`/`unmappedClues` and logs them; it was not owned and remains unmodified.
  - `MirrorIngesterFactory::ingestNestedSources()` discards the entire `write()` return for all clue buckets; pre-existing behavior, reported but unchanged.
- Genuine fault fixture: dialogs-page `user.first_name` arrives as an object, causing a real SQLite NOT NULL refusal on `tf_users_first_name`; `MysqlFaultInjectingConnection` rewrites only the resulting driver details to MySQL 1366.
- RED was captured in `/tmp/RED-verbatim.txt`: output showed `stored dialogs page account=7 {facts:9}` but no `mirror value clue:`.

## Work State
### Completed
- Forwarded `valueClues` through:
  - `MirrorResultIngester::ingest()`
  - `MirrorUpdateIngester::ingest()`
  - `MirrorChunkSync::sync()`
  - `MirrorIngesterFactory::buildResultRoute()` and `buildResultMirror()` shapes
- Added console reporting:
  - `IngestGateCommand`: conditional `value clues` row and `  value clue: {$clue}` warnings; failure condition untouched.
  - `BackfillCommand`: three `mirror value clue: {$clue}` loops.
- Added `tests/Console/ValueClueReachesOperatorOutputTest.php`.
  - RED proved the anonymous lower `inserted` count with no reason.
  - GREEN passed: `OK (2 tests, 13 assertions)`.
  - Clean output exactly matched the pre-change golden output.
- Added `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`.
  - Passed: `OK (7 tests, 52 assertions)`.
  - Covers value codes 1265/1364/1366/1406, FK 1452, and unknown-column 1054 through `MirrorResultIngester`.
- Console suite was independently green: `OK (88 tests, 451 assertions)`.
- Reviewed actual source diffs; three Backfill loops confirmed and corrected docblock remained intact.
- Removed temporary probe files `tests/Console/ZzGoldenDumpTest.php` and `tests/Console/ZzProbeBindingTest.php`.
- Target tests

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

## Objective
- Thread `MirrorFactWriter::write()`’s `valueClues` bucket through every ingest/report/console layer without folding it into `fkClues`.
- Prove named operator output, byte-identical clean output, distinct clue axes, and full-suite/PHPStan health.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`.
- First resumed tool call MUST append this agent’s row to `docs/agent-registry.md`, then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files.
- Original task said no commit/push; resumed orchestration says commit early/often. Reconcile and record the decision in `.brain/decisions/` before committing.
- Do not edit `src/Schema/Mirror/MirrorFactWriter.php`; it already returns `valueClues` and has concurrent modifications.
- Preserve the measured history-loss docblock around `src/Laravel/Console/BackfillCommand.php:36-70`.
- Axes must remain distinct:
  - `fkClues`: relationship/FK/NOT NULL
  - `unmappedClues`: shipped DDL modelling gap
  - `valueClues`: value does not fit column
- Clean output must remain byte-identical. `IngestGateCommand` adds `value clues` table row only when non-empty; `valueClues` does not affect gate failure/exit status.
- Shared worktree has substantial concurrent/unrelated changes; touch only task-owned files and inspect diffs carefully.
- Found consumers beyond the original list:
  - `src/Teleframe/Ingest/UpdateIngestor.php::writeChildrenFromCatalog()` reads `fkClues`/`unmappedClues` and logs them; not owned, left unchanged.
  - `MirrorIngesterFactory::ingestNestedSources()` directly calls `write()` and discards the entire result for all clue buckets; pre-existing, reported but unchanged.
- Genuine console fault fixture:
  - Dialogs-page `user.first_name` arrives as an object.
  - Real SQLite refuses `tf_users_first_name.first_name` with `SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL constraint failed`.
  - `MysqlFaultInjectingConnection` rewrites only the resulting driver details to MySQL 1366.
- Labels added:
  - Backfill: `mirror value clue: {$clue}`
  - Gate: `  value clue: {$clue}`
  - Conditional gate table row: `value clues`

## Work State
### Completed
- Audited production `write()` readers and ingest/report consumers.
- Forwarded `valueClues` through:
  - `src/Teleframe/Ingest/MirrorResultIngester.php`
  - `src/Teleframe/Ingest/MirrorUpdateIngester.php`
  - `src/Teleframe/Ingest/MirrorChunkSync.php`
  - `src/Laravel/MirrorIngesterFactory.php`
- Updated `MirrorIngesterFactory` phpdocs and both `buildResultMirror()` return branches, including not-admitted early return.
- Added console reporting in:
  - `src/Laravel/Console/IngestGateCommand.php`
  - `src/Laravel/Console/BackfillCommand.php` at all three clue sites
- Added `tests/Console/ValueClueReachesOperatorOutputTest.php`.
  - RED captured in `/tmp/RED-verbatim.txt`: clean run printed `{facts:10}`, fault run printed honest `{facts:9}` but no `mirror value clue:`.
  - GREEN: `OK (2 tests, 13 assertions)`.
  - Clean output exactly matches pre-change golden:
    - `stored dialogs page account=7 {facts:10}`
    - `discovered channel:1915503741 {3:1915503741, top_message:12424}`
    - `discovered user:8329480050 {1:8329480050, top_message:103356}`
    - `discovered chat:444000555 {2:444000555, top_message:7}`
    - `discovered 3 dialog(s) for account=7`
- Added `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`.
  - Passed: `OK (7 tests, 52 assertions)`.
  - Covers value codes 1265/1364/1366/1406, FK 1452, and unknown-column 1054.
- Console suite passed: `OK (88 tests, 451 assertions)`.
- Reviewed actual diffs; three Backfill loops exist and corrected docblock is intact.
- Removed temporary `tests/Console/ZzGoldenDumpTest.php` and `tests/Console/ZzProbeBindingTest.php`.

### Active
- Required aggregate PHPUnit run lacks a trustworthy completed result.
- PHPStan, final lint pass, final `git diff --stat`, and final full-consumer report remain to collect.
- Latest attempted command:
  - `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror`
  - Reissued with tool timeout `960000`, but the run was interrupted before output returned.

### Blocked
- First aggregate PHPUnit attempt hit the tool’s 120-second shell limit, not a reported PHPUnit failure.
- No known code blocker; final verification state is unknown.
- No successful commit has been made.

## Next Move
1. Register as the resumed agent in `docs/agent-registry.md` as the first tool call; then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files.
2. Inspect `git status`/scoped diffs, rerun the required PHPUnit aggregate with sufficient tool timeout, then run `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`, `timeout -k 5 20 php -l` on every changed file, and `git diff --stat`.

## Relevant Files
- `src/Teleframe/Ingest/MirrorResultIngester.php`: accumulates and returns `valueClues`.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: forwards `valueClues`.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: forwards `valueClues`; actual path differs from originally guessed path.
- `src/Laravel/MirrorIngesterFactory.php`: result-route/result-mirror shapes and discarded nested-source return.
- `src/Laravel/Console/IngestGateCommand.php`: conditional value-clue row and warning loop.
- `src/Laravel/Console/BackfillCommand.php`: three value-clue warning loops; contains protected concurrent docblock changes.
- `src/Schema/Mirror/MirrorFactWriter.php`: forbidden source file; read-only for this task.
- `src/Teleframe/Ingest/UpdateIngestor.php`: missed real clue consumer found during audit; not modified.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: established genuine-refusal/MySQL-driver-code fixture.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: writer-side bucket classification/accounting reference.
- `tests/Console/ValueClueReachesOperatorOutputTest.php`: RED/GREEN and byte-identity proof.
- `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`: three-bucket exclusivity proof.
- `tests/Console/DiscoveryScope.php`: clean dialogs-page fixture reused by the console test.
- `docs/agent-registry.md`: required first-action liveness ledger.
- `docs/ORCHESTRATION.md`: mandatory resumed-agent protocol.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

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
- Thread `MirrorFactWriter::write()`’s `valueClues` bucket through every layer between `write()` and the operator’s console output under its own label, without folding it into `fkClues`.
- Prove: RED→GREEN, byte-identical common path, three buckets distinct, full phpunit + phpstan green, `php -l` each file, `git diff --stat`, and report the complete consumer list.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`. Task is L2, nesting (depth 3, disjoint files) allowed; no live Telegram, no `.env`, no live gate.
- **First tool call of the resumed run must be**: append one row to `docs/agent-registry.md` (shape `| <agent-label> | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`), then read `docs/ORCHESTRATION.md` and `.brain/verbatim/` files.
- Conflict to record in `.brain/decisions/`: original task says “Do not commit/push. Working tree only.”; resumed orchestration protocol says “commit early and often.” Decide before committing; no commits have been made so far.
- **DO NOT edit** `src/Schema/Mirror/MirrorFactWriter.php` (already has `valueClues` + new `1048`/`isNotNullViolation()`; also concurrently modified by another lane).
- `src/Laravel/Console/BackfillCommand.php` contains another lane’s uncommitted changes; the corrected docblock at ~:36-70 (measured 80.98% history-loss defect) must not be disturbed.
- Shared dirty worktree with unrelated concurrent edits (`docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Schema/schema/mirror-catalog.json`, `tests/Console/BackfillCommandTest.php`, `tests/Schema/*Golden*`, new `2026_09_29_000400_create_tf_chats_access_hash_table.php`, etc.) — only touch task-owned files.
- Three buckets stay distinct: `fkClues` (relationship/FK/NOT NULL), `unmappedClues` (modelling gap), `valueClues` (value doesn’t fit column).
- Console labels decided: `mirror value clue: {$clue}` (Backfill, 3 sites), `  value clue: {$clue}` (gate), conditional table row `value clues` in `IngestGateCommand` (rendered ONLY when non-empty — byte-identity mechanism); `valueClues` NOT added to the gate’s FAILURE/exit-code condition.
- Connection seam: this Laravel version’s `ConnectionFactory::make()` ignores `db.connection.*`; the working seam is `DatabaseManager::extend('sqlite', ...)` + `purge('ingest')`.
- Chosen genuine fault: dialogs-page `user.first_name` as an object → decomposer omits column → real SQLite NOT NULL refusal on `tf_users_first_name.first_name` → rewritten to MySQL 1366. (`access_hash` fault was wrong: `DialogDiscovery.php:131` raises `Array to string conversion` before the mirror route.)
- Timeout syntax: `timeout -k N N ...` (duration right after flags).

## Work State
### Completed
- **Consumer audit (my own, vs. the given list)**:
  - Given list confirmed: `MirrorResultIngester.php`, `MirrorUpdateIngester.php`, `MirrorIngesterFactory.php`, `IngestGateCommand.php` (+ `BackfillCommand.php` clue sites).
  - `MirrorChunkSync.php` EXISTS at `src/Teleframe/Ingest/` (brief guessed `src/Schema/Mirror/`).
  - **Missed consumer**: `src/Teleframe/Ingest/UpdateIngestor.php::writeChildrenFromCatalog()` reads `fkClues`/`unmappedClues` → `clue()` → logger; NOT in ownership → reported, left unchanged.
  - **Missed discard**: `MirrorIngesterFactory::ingestNestedSources()` (~:353) discards the entire `write()` return for ALL buckets — pre-existing; reported, unchanged.
  - Direct `write()` readers also exist in tests: `tests/Ingest/MirrorNestedSourcePlacesRowTest.php`, `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`, `tests/Mirror/MediaMirrorTest.php`, `tests/Mirror/SavedDialogsSlicePlacesRowTest.php`.
- **Source edits done** (verified via `git diff`, two delegated L3 lanes, diffs reviewed by me):
  - `MirrorResultIngester.php`: `$values` accumulator + `'valueClues' => $values`, updated `@return`; original missing trailing newline preserved.
  - `MirrorUpdateIngester.php`, `MirrorChunkSync.php`: `'valueClues' => $write['valueClues']` + `@return` shapes.
  - `MirrorIngesterFactory.php`: `@return` phpdocs (:167, :203 prose, :233), `buildResultMirror()` not-admitted early return adds `'valueClues' => []`, rebuild adds `$written['valueClues']`.
  - `IngestGateCommand.php`: rows hoisted to `$rows`, `['value clues', ...]` appended only when non-empty, new `foreach` loop `"  value clue: {$clue}"`; FAILURE condition untouched.
  - `BackfillCommand.php`: exactly 3 hunks (`mirrorAccountProfile()`, `mirrorAccountCollections()`, `dialogsPagePersister()`), each `mirror value clue: {$clue}`; protected docblock confirmed intact; other hunks are another lane’s.
- **Tests written**:
  - `tests/Console/ValueClueReachesOperatorOutputTest.php` — RED captured to `/tmp/RED-verbatim.txt`, then GREEN: `OK (2 tests, 13 assertions)` (label test + byte-identity test against pre-change golden output).
  - `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php` — `OK (7 tests, 52 assertions)`; data provider covers 1366/1265/1406/1364 → `valueClues`, 1452 → `fkClues`, 1054 → `unmappedClues`, all through real `MirrorResultIngester`, exclusivity asserted.
- Verbatim RED (proof 1): output was `stored dialogs page account=7 {facts:9}` + discovery lines, length 258, missing `mirror value clue:` — the anonymous dropped row.
- Console suite green: `OK (88 tests, 451 assertions)` (run by Console lane; includes new test).
- Probe files removed: `tests/Console/ZzGoldenDumpTest.php`, `tests/Console/ZzProbeBindingTest.php`.
- Clean-path golden captured (byte-identity baseline, trailing newline included):
  ```
  stored dialogs page account=7 {facts:10}
  discovered channel:1915503741 {3:1915503741, top_message:12424}
  discovered user:8329480050 {1:8329480050, top_message:103356}
  discovered chat:444000555 {2:444000555, top_message:7}
  discovered 3 dialog(s) for account=7
  ```

### Active
- Aggregate suite run `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` was reissued with tool timeout `960000` but the run was interrupted (codeg restart) before output returned — no trustworthy result yet.

### Blocked
- Proof 5 (full four-suite phpunit) result unknown.
- Proof 6 (phpstan), proof 7 (`php -l` each changed file, `git diff --stat`) not yet run in final state.
- Commit-policy conflict (original “no commit/push” vs. protocol “commit early”) unresolved; no commits made.

## Next Move
1. FIRST tool call: append this agent’s row to `docs/agent-registry.md`; then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/`; beat with a cheap `git status`.
2. Re-run `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` (tool timeout ≥960000), then `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`, `timeout -k 5 20 php -l` on the 6 changed sources + 2 new tests, and `timeout -k 5 30 git diff --stat`.
3. Produce the final RETURN report: full consumer list (including `UpdateIngestor` and `ingestNestedSources` findings), per-file change summary, and all 7 proofs with verbatim output.

## Relevant Files
- `src/Schema/Mirror/MirrorFactWriter.php`: forbidden, read-only source of the four buckets.
- `src/Teleframe/Ingest/MirrorResultIngester.php`: threaded `$values` accumulator.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: threaded key.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: threaded key (real path, not `src/Schema/Mirror/`).
- `src/Laravel/MirrorIngesterFactory.php`: phpdocs + both `buildResultMirror()` branches; `ingestNestedSources()` still discards return (reported).
- `src/Laravel/Console/IngestGateCommand.php`: conditional `value clues` row + `  value clue:` loop; failure condition unchanged.
- `src/Laravel/Console/BackfillCommand.php`: 3 `mirror value clue:` loops; protected :36-70 docblock; contains other-lane edits.
- `src/Teleframe/Ingest/UpdateIngestor.php`: missed consumer (logger path), unmodified.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: fault fixture (constructor takes optional SQLSTATE).
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: writer-side fixture/accounting reference.
- `tests/Console/ValueClueReachesOperatorOutputTest.php`: RED/GREEN + byte-identity proof.
- `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`: bucket-distinctness proof.
- `/tmp/RED-verbatim.txt`: saved RED output.
- `docs/agent-registry.md`, `docs/ORCHESTRATION.md`, `.brain/verbatim/`, `.brain/decisions/`: protocol + registration + decision record.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Thread `MirrorFactWriter::write()`’s `valueClues` bucket through every layer between `write()` and the operator’s console output under its own label, without folding it into `fkClues`.
- Prove: RED→GREEN, byte-identical common path, three buckets distinct, full phpunit + phpstan green, `php -l` each file, `git diff --stat`, and report the complete consumer list.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`. Task is L2, nesting (depth 3, disjoint files) allowed; no live Telegram, no `.env`, no live gate.
- **First tool call of the resumed run must be**: append one row to `docs/agent-registry.md` (shape `| <agent-label> | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`), then read `docs/ORCHESTRATION.md` and `.brain/verbatim/` files.
- Conflict to record in `.brain/decisions/`: original task says “Do not commit/push. Working tree only.”; resumed orchestration protocol says “commit early and often.” Decide before committing; no commits have been made so far.
- **DO NOT edit** `src/Schema/Mirror/MirrorFactWriter.php` (already has `valueClues` + new `1048`/`isNotNullViolation()`; also concurrently modified by another lane).
- `src/Laravel/Console/BackfillCommand.php` contains another lane’s uncommitted changes; the corrected docblock at ~:36-70 (measured 80.98% history-loss defect) must not be disturbed.
- Shared dirty worktree with unrelated concurrent edits (`docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Schema/schema/mirror-catalog.json`, `tests/Console/BackfillCommandTest.php`, `tests/Schema/*Golden*`, new `2026_09_29_000400_create_tf_chats_access_hash_table.php`, etc.) — only touch task-owned files.
- Three buckets stay distinct: `fkClues` (relationship/FK/NOT NULL), `unmappedClues` (modelling gap), `valueClues` (value doesn’t fit column).
- Console labels decided: `mirror value clue: {$clue}` (Backfill, 3 sites), `  value clue: {$clue}` (gate), conditional table row `value clues` in `IngestGateCommand` (rendered ONLY when non-empty — byte-identity mechanism); `valueClues` NOT added to the gate’s FAILURE/exit-code condition.
- Connection seam: this Laravel version’s `ConnectionFactory::make()` ignores `db.connection.*`; working seam is `DatabaseManager::extend('sqlite', ...)` + `purge('ingest')`.
- Chosen genuine fault: dialogs-page `user.first_name` as an object → decomposer omits column → real SQLite NOT NULL refusal on `tf_users_first_name.first_name` → rewritten to MySQL 1366. (`access_hash` fault was wrong: `DialogDiscovery.php:131` raises `Array to string conversion` before the mirror route.)
- Timeout syntax: `timeout -k N N ...` (duration right after flags).

## Work State
### Completed
- **Consumer audit (my own vs. the given list)**:
  - Given list confirmed: `MirrorResultIngester.php`, `MirrorUpdateIngester.php`, `MirrorIngesterFactory.php`, `IngestGateCommand.php` (+ `BackfillCommand.php` clue sites).
  - `MirrorChunkSync.php` EXISTS at `src/Teleframe/Ingest/` (brief guessed `src/Schema/Mirror/`).
  - **Missed consumer**: `src/Teleframe/Ingest/UpdateIngestor.php::writeChildrenFromCatalog()` reads `fkClues`/`unmappedClues` → `clue()` → logger; NOT in ownership → reported, left unchanged.
  - **Missed discard**: `MirrorIngesterFactory::ingestNestedSources()` (~:353) discards the entire `write()` return for ALL buckets — pre-existing; reported, unchanged.
  - Direct `write()` readers in tests: `tests/Ingest/MirrorNestedSourcePlacesRowTest.php`, `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`, `tests/Mirror/MediaMirrorTest.php`, `tests/Mirror/SavedDialogsSlicePlacesRowTest.php`.
- **Source edits done** (verified via `git diff`, two delegated L3 lanes, diffs reviewed by me):
  - `MirrorResultIngester.php`: `$values` accumulator + `'valueClues' => $values`, updated `@return`; original missing trailing newline preserved.
  - `MirrorUpdateIngester.php`, `MirrorChunkSync.php`: `'valueClues' => $write['valueClues']` + `@return` shapes.
  - `MirrorIngesterFactory.php`: `@return` phpdocs (:167, :203 prose, :233), `buildResultMirror()` not-admitted early return adds `'valueClues' => []`, rebuild adds `$written['valueClues']`.
  - `IngestGateCommand.php`: rows hoisted to `$rows`, `['value clues', ...]` appended only when non-empty, new `foreach` loop `"  value clue: {$clue}"`; FAILURE condition untouched.
  - `BackfillCommand.php`: exactly 3 hunks (`mirrorAccountProfile()`, `mirrorAccountCollections()`, `dialogsPagePersister()`), each `mirror value clue: {$clue}`; protected docblock confirmed intact; other hunks are another lane’s.
- **Tests written**:
  - `tests/Console/ValueClueReachesOperatorOutputTest.php` — RED captured to `/tmp/RED-verbatim.txt`, then GREEN: `OK (2 tests, 13 assertions)` (label test + byte-identity test against pre-change golden output).
  - `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php` — `OK (7 tests, 52 assertions)`; provider covers 1366/1265/1406/1364 → `valueClues`, 1452 → `fkClues`, 1054 → `unmappedClues`, through real `MirrorResultIngester`, exclusivity asserted.
- Verbatim RED (proof 1): output was `stored dialogs page account=7 {facts:9}` + discovery lines, length 258, missing `mirror value clue:` — the anonymous dropped row.
- Console suite green: `OK (88 tests, 451 assertions)`.
- Probe files removed: `tests/Console/ZzGoldenDumpTest.php`, `tests/Console/ZzProbeBindingTest.php`.
- Clean-path golden captured (byte-identity baseline, trailing newline included):
  ```
  stored dialogs page account=7 {facts:10}
  discovered channel:1915503741 {3:1915503741, top_message:12424}
  discovered user:8329480050 {1:8329480050, top_message:103356}
  discovered chat:444000555 {2:444000555, top_message:7}
  discovered 3 dialog(s) for account=7
  ```

### Active
- Resumed run has just begun; registry/orchestration read and the aggregate suite re-run have not been performed yet (prior aggregate run was interrupted by a codeg restart before output returned).

### Blocked
- Proof 5 (full four-suite phpunit: `tests/Ingest tests/Console tests/Teleframe tests/Mirror`) result unknown — needs re-run.
- Proof 6 (phpstan), proof 7 (`php -l` each changed file, `git diff --stat`) not yet run in final state.
- Commit-policy conflict (original “no commit/push” vs. protocol “commit early”) unresolved; no commits made.

## Next Move
1. FIRST tool call: append this agent’s row to `docs/agent-registry.md`; then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/`; proceed with a cheap `git status`.
2. Re-run `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` (tool timeout ≥960000), then `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`, `timeout -k 5 20 php -l` on the 6 changed sources + 2 new tests, and `timeout -k 5 30 git diff --stat`.
3. Produce the final RETURN report: full consumer list (including `UpdateIngestor` and `ingestNestedSources` findings), per-file change summary, and all 7 proofs with verbatim output.

## Relevant Files
- `src/Schema/Mirror/MirrorFactWriter.php`: forbidden, read-only source of the four buckets.
- `src/Teleframe/Ingest/MirrorResultIngester.php`: threaded `$values` accumulator.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: threaded key.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: threaded key (real path, not `src/Schema/Mirror/`).
- `src/Laravel/MirrorIngesterFactory.php`: phpdocs + both `buildResultMirror()` branches; `ingestNestedSources()` still discards return (reported).
- `src/Laravel/Console/IngestGateCommand.php`: conditional `value clues` row + `  value clue:` loop; failure condition unchanged.
- `src/Laravel/Console/BackfillCommand.php`: 3 `mirror value clue:` loops; protected :36-70 docblock; contains other-lane edits.
- `src/Teleframe/Ingest/UpdateIngestor.php`: missed consumer (logger path), unmodified.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: fault fixture (constructor takes optional SQLSTATE).
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: writer-side fixture/accounting reference.
- `tests/Console/ValueClueReachesOperatorOutputTest.php`: RED/GREEN + byte-identity proof.
- `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`: bucket-distinctness proof.
- `/tmp/RED-verbatim.txt`: saved RED output.
- `docs/agent-registry.md`, `docs/ORCHESTRATION.md`, `.brain/verbatim/`, `.brain/decisions/`: protocol + registration + decision record.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Thread `MirrorFactWriter::write()`’s `valueClues` bucket through every layer between `write()` and the operator’s console output under its own label, without folding it into `fkClues`.
- Prove: RED→GREEN, byte-identical common path, three buckets distinct, full phpunit + phpstan green, `php -l` each file, `git diff --stat`, and report the complete consumer list.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`. Task is L2, nesting (depth 3, disjoint files) allowed; no live Telegram, no `.env`, no live gate.
- **Registration DONE in the resumed run**: first tool call appended row to `docs/agent-registry.md`: `| \`value-clue-threading\` | L2 | execute | orchestrator | thread valueClues through ingest/report/console layers + tests/Ingest + tests/Console | 2026-10-06T09:12:50+02:00 | running`. A prior-lane row `value-clues-lane` (proofs 1-4,7 done, 5,6 pending) also exists — distinguish lanes when reading the ledger.
- **Protocol**: read `docs/ORCHESTRATION.md` + `.brain/verbatim/`; beat with a cheap shell command (e.g. `git status`) at least once per unit of work — 60s with no output ⇒ cancelled; register first (done); commit early/often and report commands; never ask the operator a researchable question (record decisions in `.brain/decisions/`).
- Commit conflict to resolve/record in `.brain/decisions/`: original task says “Do not commit/push. Working tree only.” vs protocol “commit early and often.” No commits made so far.
- **DO NOT edit** `src/Schema/Mirror/MirrorFactWriter.php` (forbidden; concurrently modified by another lane).
- `src/Laravel/Console/BackfillCommand.php` contains another lane’s uncommitted changes; protected docblock at ~:36-70 (80.98% history-loss defect) must stay intact.
- Shared dirty worktree with unrelated concurrent edits (`docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Schema/schema/mirror-catalog.json`, `tests/Console/BackfillCommandTest.php`, `tests/Schema/*Golden*`, new `2026_09_29_000400_create_tf_chats_access_hash_table.php`, `src/Laravel/Console/BackfillCommand.php` other hunks) — touch only task-owned files.
- Three buckets stay distinct: `fkClues` (relationship/FK/NOT NULL), `unmappedClues` (modelling gap), `valueClues` (value doesn’t fit column).
- Console labels: `mirror value clue: {$clue}` (Backfill, 3 sites), `  value clue: {$clue}` (gate loop), conditional table row `value clues` in `IngestGateCommand` rendered ONLY when non-empty (byte-identity mechanism); `valueClues` NOT added to gate FAILURE/exit-code condition.
- Connection seam: `DatabaseManager::extend('sqlite', ...)` + `purge('ingest')` (ConnectionFactory ignores `db.connection.*`).
- Chosen genuine fault: dialogs-page `user.first_name` as object → NOT NULL refusal on `tf_users_first_name.first_name` → rewritten to MySQL 1366. (`access_hash` fault wrong: `DialogDiscovery.php:131` raises `Array to string conversion` first.)
- Timeout syntax: `timeout -k N N ...`.

## Work State
### Completed
- **Registration row** appended to `docs/agent-registry.md` (resumed run, first action).
- **Consumer audit** (mine, vs. given list): given list confirmed (`MirrorResultIngester.php`, `MirrorUpdateIngester.php`, `MirrorIngesterFactory.php`, `IngestGateCommand.php`, `BackfillCommand.php`); `MirrorChunkSync.php` EXISTS at `src/Teleframe/Ingest/` (brief guessed `src/Schema/Mirror/`); **missed consumer** `src/Teleframe/Ingest/UpdateIngestor.php::writeChildrenFromCatalog()` reads `fkClues`/`unmappedClues` → `clue()` → logger (reported, unmodified); **missed discard** `MirrorIngesterFactory::ingestNestedSources()` (~:353) discards whole `write()` return for all buckets (pre-existing, reported, unchanged); direct `write()` readers in tests: `tests/Ingest/MirrorNestedSourcePlacesRowTest.php`, `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php`, `tests/Mirror/MediaMirrorTest.php`, `tests/Mirror/SavedDialogsSlicePlacesRowTest.php`.
- **Source edits done** (delegated L3 lanes, diffs reviewed by me):
  - `MirrorResultIngester.php`: `$values` accumulator + `'valueClues' => $values`, `@return` updated, trailing newline preserved.
  - `MirrorUpdateIngester.php`, `MirrorChunkSync.php`: `'valueClues' => $write['valueClues']` + `@return` shapes.
  - `MirrorIngesterFactory.php`: `@return` phpdocs (:167, :203, :233), `buildResultMirror()` early return `'valueClues' => []`, rebuild `$written['valueClues']`.
  - `IngestGateCommand.php`: rows hoisted to `$rows`, conditional `['value clues', ...]`, new `foreach` `"  value clue: {$clue}"`, FAILURE untouched.
  - `BackfillCommand.php`: exactly 3 hunks (`mirrorAccountProfile()`, `mirrorAccountCollections()`, `dialogsPagePersister()`), each `mirror value clue: {$clue}`; protected docblock intact.
- **Tests written**:
  - `tests/Console/ValueClueReachesOperatorOutputTest.php` — RED saved to `/tmp/RED-verbatim.txt`, then GREEN `OK (2 tests, 13 assertions)` (label + byte-identity vs pre-change golden).
  - `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php` — `OK (7 tests, 52 assertions)`; provider: 1366/1265/1406/1364 → `valueClues`, 1452 → `fkClues`, 1054 → `unmappedClues`, through real `MirrorResultIngester`, exclusivity asserted.
- RED verbatim (proof 1): `stored dialogs page account=7 {facts:9}` + discovery lines, length 258, missing `mirror value clue:`.
- Console suite green: `OK (88 tests, 451 assertions)` (run by Console lane).
- Probe files removed: `tests/Console/ZzGoldenDumpTest.php`, `tests/Console/ZzProbeBindingTest.php`.
- Clean-path golden (byte-identity baseline):
  ```
  stored dialogs page account=7 {facts:10}
  discovered channel:1915503741 {3:1915503741, top_message:12424}
  discovered user:8329480050 {1:8329480050, top_message:103356}
  discovered chat:444000555 {2:444000555, top_message:7}
  discovered 3 dialog(s) for account=7
  ```

### Active
- Aggregate suite run `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` was reissued (tool timeout 960000) but interrupted by codeg restart before output returned — no trustworthy result yet; must be re-run.

### Blocked
- Proof 5 (four-suite phpunit) result unknown.
- Proof 6 (phpstan), proof 7 (`php -l` per changed file + `git diff --stat`) not yet run in final state.
- Commit-policy conflict unresolved; no commits made.

## Next Move
1. Beat with a cheap command (`git status`), read `docs/ORCHESTRATION.md` + relevant `.brain/verbatim/` if not yet re-read this run.
2. Re-run `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Console tests/Teleframe tests/Mirror` (tool timeout ≥960000), then `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`, `timeout -k 5 20 php -l` on the 6 changed sources + 2 new tests, `timeout -k 5 30 git diff --stat`.
3. Decide + record the commit-policy conflict in `.brain/decisions/`, commit task-owned files if protocol wins.
4. Produce final RETURN report: full consumer list (incl. `UpdateIngestor` + `ingestNestedSources` findings), per-file change summary, all 7 proofs with verbatim output.

## Relevant Files
- `docs/agent-registry.md`: registration ledger; my row `value-clue-threading` already appended.
- `docs/ORCHESTRATION.md`, `.brain/verbatim/`, `.brain/decisions/`: protocol, operator words, decision records.
- `src/Schema/Mirror/MirrorFactWriter.php`: forbidden, read-only source of the four buckets.
- `src/Teleframe/Ingest/MirrorResultIngester.php`: threaded `$values` accumulator.
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: threaded key.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: threaded key (real path).
- `src/Laravel/MirrorIngesterFactory.php`: phpdocs + `buildResultMirror()` branches; `ingestNestedSources()` discard reported.
- `src/Laravel/Console/IngestGateCommand.php`: conditional `value clues` row + `  value clue:` loop.
- `src/Laravel/Console/BackfillCommand.php`: 3 `mirror value clue:` loops; protected :36-70 docblock; other-lane edits present.
- `src/Teleframe/Ingest/UpdateIngestor.php`: missed consumer (logger path), unmodified.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: fault fixture (optional SQLSTATE ctor arg).
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: writer-side reference.
- `tests/Console/ValueClueReachesOperatorOutputTest.php`: RED/GREEN + byte-identity proof.
- `tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php`: bucket-distinctness proof.
- `/tmp/RED-verbatim.txt`: saved RED output.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
