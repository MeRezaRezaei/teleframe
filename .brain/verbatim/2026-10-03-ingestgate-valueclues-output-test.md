CHILD LEVEL: L3. You owe ONE thing: create exactly ONE new test file proving the `valueClues` bucket reaches `teleframe:ingest:gate`'s OUTPUT. You MUST NOT edit any file under `src/`. You MUST NOT widen scope, re-plan, or spawn sub-agents.

REPO: /home/me/Documents/projects/teleframe (PHP 8.x, PHPUnit, Orchestra Testbench, sqlite :memory:).

## THE CONTRACT YOU ARE TESTING (do not change it, just pin it)

`src/Schema/Mirror/MirrorFactWriter::write()` returns FOUR keys:
```php
array{inserted: int, fkClues: list<string>, unmappedClues: list<string>, valueClues: list<string>}
```
`valueClues` = rows whose VALUE does not fit the column the DDL gives it (MySQL driver codes 1265/1364/1366/1406; SQLSTATE 22001). Deliberately NOT folded into `fkClues`. Three buckets, three axes: relationship / not-modelled / value-does-not-fit.

THE DEFECT YOU ARE PINNING, end to end: a value fault is currently INVISIBLE at the operator's terminal. `MirrorChunkSync::sync()` drops the bucket (it rebuilds a narrower array), and `src/Laravel/Console/IngestGateCommand.php` prints only `clues`, `fkClues`, `unmappedClues` — there is NO row and NO warn loop for value faults. So the operator sees a LOWER `inserted` (honest) with NO NAMED REASON anywhere. A silent drop is exactly the defect class being eliminated. Another lane is fixing `MirrorChunkSync` + `IngestGateCommand` right now, in parallel, AFTER you have captured RED. Your file must be RED now and go green when their fix lands.

## YOUR FILE (create it; WRITE IT EARLY, then iterate)

`tests/Console/IngestGateValueCluesTest.php`
namespace `MeRezaRezaei\Teleframe\Tests\Console`. Base it on `tests/Ingest/IngestGateCommandTest.php` — READ THAT FILE FIRST AND COPY ITS HARNESS: it extends `Orchestra\Testbench\TestCase`, `getPackageProviders()` returns `[TeleframeServiceProvider::class]`, `getEnvironmentSetUp()` sets a sqlite `:memory:` `testing` connection, `migrateMirror()` runs the dial via `UpdateIngestor::migrationPaths()`, and `fixtureFetcher()` (lines 57-92) is an anonymous `ChunkFetcher` returning a `updates.difference` chunk. Register the provider import and mirror the shape exactly. (You may also extend the repo's `IngestTestCase` if that is cleaner — read `tests/Ingest/IngestTestCase.php` and `tests/Ingest/Concerns/RunsMigrations.php` first and choose ONE; say which.)

## HOW TO INJECT A MySQL FAULT INTO THE COMMAND'S OWN CONNECTION

Use the house fixture `tests/Ingest/MysqlFaultInjectingConnection.php` (READ IT — its docblock explains exactly what is real vs simulated). It extends `SQLiteConnection`, keeps the SAME PDO (so the migrated tables are visible), runs the REAL insert, lets it genuinely fail, and rewrites only `errorInfo[0..2]`. Its target table is matched on the literal `insert into "<table>"` prefix, so every other query on the connection is untouched.

To make the command use it, swap the DatabaseManager's connection AFTER migration, inside your test, via `extend()` + `purge()` (verify this works; if `extend()` does not take effect, find another honest route and say which — do NOT fake the fault). Sketch:
```php
$pdo = DB::connection()->getPdo();
$this->app['db']->extend('testing', fn (): MysqlFaultInjectingConnection => new MysqlFaultInjectingConnection($pdo, 'tf_channel_participants', 1366, "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1"));
$this->app['db']->purge('testing');
```

The offending shape: `tf_channel_participants` ships `primary(['account_id','channel_id','user_id'])` while `constructor` is `string(64)` with NO default and OUTSIDE that key (src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:76). Read that migration to confirm. So a decomposed row that COVERS the key but OMITS `constructor` is addressable and genuinely refused — the exact shape of the operator's live MySQL 1364. Your `fixtureFetcher()` chunk must be shaped so `MirrorChunkDecomposer` really decomposes such a row: read `src/Schema/Mirror/MirrorChunkDecomposer.php`, `MirrorFactDecomposer`, and the catalog to find which chunk shape yields a `tf_channel_participants` row. If you genuinely cannot make the chunk decomposer emit that table, DO NOT fake a clue — fall back to the honest alternative and SAY SO in your report: drive the command's print path with a `MirrorChunkSync` built over a fixture that does produce the fault, or cover the command's OUTPUT contract by asserting the report shape it prints (the `['value faults', count(...)]` row and the `value clue: ` warn prefix) while separately pinning the fault's arrival at `sync()` level. Report exactly which route you took.

## THE THREE PROOFS I OWE WITH YOUR FILE

1. **RED / GREEN — the reason reaches the terminal.** Run the command with the fault injected and assert the OUTPUT contains the value-fault reason with ITS OWN LABEL (the existing buckets are `fk clues`, `unmapped fields`, and warn prefixes `FK clue: `, `unmapped field: `; the new one will be its own label, e.g. a `value faults` table row and a `value clue: ` warn prefix). Assert the driver code and the offending table appear in the output. Use `$this->artisan(...)->expectsOutputToContain(...)` in the style of `IngestGateCommandTest`.
2. **THE BUCKETS STAY DISTINCT (must hold before AND after).** With the SAME value fault, assert the output shows the value fault under its OWN label and NOT under `fk clues` / `FK clue:` / `unmapped field:`. Then the converse with a 1452 FOREIGN KEY fault (still `FK clue:`, and the value-fault label must be silent/zero) and a 1054/`42S22` unknown-column fault (still `unmapped field:`). Three different axes must stay three different axes.
3. **NO REGRESSION ON THE COMMON PATH — this is the proof I care most about.** With NO fault injected, the command's output must be BYTE-IDENTICAL to what it was before the fix: the same table rows in the same order, the same labels, the same `Integrity OK` wording. Assert it precisely — capture the rendered table and compare against the expected exact text (read `IngestGateCommand::handle()` lines 97-134 and reproduce its exact rows: `account`, `prior pts`, `new pts`, `rows`, `inserted`, `clues`, `fk clues`, `unmapped fields`), plus assert the exit code is still 0 and `Integrity OK` still appears verbatim. Note honestly: adding a `value faults` table row IS a deliberate, specified change to the common-path output (the fix requires a named count), so state that plainly in your report — but NO EXISTING LINE's wording, label, order or value may change, and every existing clue must still print identically.

## STYLE — the house style is heavy and specific; MATCH IT
Read `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` and `tests/Console/IngestGateCommandTest.php` first and imitate: class-level docblock explaining THE DEFECT AS THE OPERATOR WOULD SEE IT and why the fix is right, `declare(strict_types=1);`, `final class`, a docblock on EVERY test naming the property under test, comments that explain WHY rather than restate code. No regex anywhere.

## HARD RULES
- WRITE THE FILE EARLY, then run it and iterate. Do not spend your whole budget reading.
- Every command gets a real timeout: `timeout -k 10 300 vendor/bin/phpunit tests/Console/IngestGateValueCluesTest.php`
- Do NOT read `.env`. Do NOT touch live Telegram. Do NOT run any live gate.
- Do NOT edit anything under `src/`. Do NOT edit other test files. Do NOT commit. Do NOT push.
- Never run `git add -A` or any git write command.

## RETURN
(a) the file you created, (b) verbatim phpunit output tail showing RED, (c) which assertion is RED and precisely WHY (which layer dropped the key), (d) which injection route you actually used and any honest limitation, (e) confirmation you edited no `src/` file.

I'll start by reading the harness files I need, then write the test early.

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
- Create exactly one new PHPUnit test file, `tests/Console/IngestGateValueCluesTest.php`, proving `MirrorFactWriter::write()`’s `valueClues` bucket reaches `teleframe:ingest:gate` terminal output and remains distinct from FK and unknown-column clues.
- The test must be RED against current code and turn green only when `MirrorChunkSync` and `IngestGateCommand` preserve/display the bucket.

## Important Details
- Do not edit `src/` or any other test; do not add regex, fake clues, read `.env`, contact Telegram, run a live gate, push, or use `git add -A`.
- New file namespace: `MeRezaRezaei\Teleframe\Tests\Console`; house style: `declare(strict_types=1);`, `final class`, defect-oriented class docblock, property-oriented test docblocks, comments explaining why.
- Required proof: value output has its own label, includes driver code and offending table, and does not appear as `fk clues` / `FK clue: ` or `unmapped fields` / `unmapped field: `.
- Required converse proofs: 1452 remains FK-only; 1054/`42S22` remains unknown-column-only; value-fault output is silent/zero.
- Required common-path check: existing rows, labels, order, and values remain exact; exit code remains `0`; `Integrity OK` remains verbatim. Existing rows are `account`, `prior pts`, `new pts`, `rows`, `inserted`, `clues`, `fk clues`, `unmapped fields`; adding `value faults` is an intentional new row.
- Required output contract includes a named `value faults` table row and `value clue: ` warning prefix, while preserving existing output.
- Use `tests/Ingest/IngestGateCommandTest.php` harness: Testbench provider `TeleframeServiceProvider`, SQLite `:memory:` testing connection, `migrateMirror()` via `UpdateIngestor::migrationPaths()`, anonymous `ChunkFetcher`.
- Use `tests/Ingest/MysqlFaultInjectingConnection.php`: it preserves the migrated PDO, performs a real SQLite insert failure, then rewrites only `errorInfo[0..2]`; target matching uses literal `insert into "<table>"`.
- Command-connection swap is intended to happen after migration:
  ```php
  $pdo = DB::connection()->getPdo();
  $this->app['db']->extend('testing', fn (): MysqlFaultInjectingConnection => new MysqlFaultInjectingConnection($pdo, 'tf_channel_participants', 1366, "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1"));
  $this->app['db']->purge('testing');
  ```
- `tf_channel_participants` has PK `['account_id','channel_id','user_id']`; `constructor` is `string(64)`, non-null, no default, and outside the PK.
- Verified blocker in current chunk path: `MirrorChunkDecomposer::decomposeChunk()` processes only `new_messages`, `users`, and `chats`; the `updateChannelParticipant` source lives under `other_updates`, so its `tf_channel_participants` row is currently unreachable through the command fetcher. Use the explicitly permitted honest fallback and report it if no valid command fixture can produce the fault.
- Newest orchestration instructions require registration before any further work, then reading `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files, periodic beats, decision recording, and commits after edits. Registration was not performed before earlier reads. The original prompt explicitly prohibited commits, while the newer protocol requires them; consult `docs/ORCHESTRATION.md` before resolving this conflict.

## Work State
### Completed
- Read `tests/Ingest/IngestGateCommandTest.php`.
- Read `tests/Ingest/MysqlFaultInjectingConnection.php`; tool output was truncated.
- Read `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`; tool output was truncated.
- Read `src/Laravel/Console/IngestGateCommand.php`; tool output was truncated before full `handle()` details.
- Confirmed the defect layer: `src/Teleframe/Ingest/MirrorChunkSync.php` rebuilds a narrower result and omits `valueClues`; `IngestGateCommand` prints no value-fault row/warnings.
- Read `src/Schema/Mirror/MirrorChunkDecomposer.php` and confirmed no `other_updates` traversal.
- Located catalog source for `tf_channel_participants`: `updateChannelParticipant.new_participant` / `prev_participant`, context `channel_id`.
- Confirmed the participant DDL contains the expected defaultless `constructor`.
- No files have been changed, created, staged, or committed.

### Active
- Determining an honest end-to-end injection route, likely using the prompt’s permitted fallback if `tf_channel_participants` remains unreachable.
- Need inspect the full fixture harness, complete helper behavior, command factory/DI path, exact current output, and available genuine failures for converse axis tests.
- Need choose between direct `Orchestra\Testbench\TestCase` harness and `IngestTestCase`; no choice recorded yet.

### Blocked
- No test file exists yet.
- No PHPUnit command has been run; there is no RED output tail.
- `MysqlFaultInjectingConnection.php` requires a real SQLite insert failure before rewriting MySQL error metadata. A directly reachable decomposed row that naturally omits a required value has not yet been found.
- `tf_channel_participants` cannot be emitted from `other_updates` because current decomposition ignores that vector.
- Required registry metadata—agent label, rung, and parent—was never registered and was not recorded in the visible conversation.

## Next Move
1. As the first resumed tool action, append the required L3 registration row to `docs/agent-registry.md`; then read `docs/ORCHESTRATION.md`, relevant `.brain/verbatim/` files, current registry tail, and `git status` before touching the test.
2. Finish the bounded investigation, create `tests/Console/IngestGateValueCluesTest.php` early, run `timeout -k 10 300 vendor/bin/phpunit tests/Console/IngestGateValueCluesTest.php`, capture the verbatim RED tail, and report the exact dropped layer and honest injection limitation.

## Relevant Files
- `tests/Console/IngestGateValueCluesTest.php`: required new RED/GREEN test; not yet created.
- `tests/Ingest/IngestGateCommandTest.php`: command harness and output-assertion model.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: same-PDO fault injector.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: house style and value-fault contract.
- `tests/Ingest/IngestTestCase.php`: optional base class; not yet read.
- `tests/Ingest/Concerns/RunsMigrations.php`: optional migration helper; not yet read.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: drops `valueClues` from `sync()` result.
- `src/Laravel/Console/IngestGateCommand.php`: currently omits value-fault output.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`: only traverses `new_messages`, `users`, and `chats`.
- `src/Schema/Mirror/MirrorFactDecomposer.php`: not yet fully inspected.
- `src/Schema/schema/mirror-catalog.json`: `tf_channel_participants` source mapping.
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: confirms defaultless `constructor`.
- `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: inspected for reachable-table fallback candidates.
-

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

## Objective
- Create exactly one new test file, `tests/Console/IngestGateValueCluesTest.php`, proving `MirrorFactWriter::write()`’s `valueClues` bucket reaches `teleframe:ingest:gate` output.
- The test must be RED now and prove value, FK, and unknown-column faults remain distinct while common-path output remains unchanged.

## Important Details
- Repository: `/home/me/Documents/projects/teleframe`; PHP 8.x, PHPUnit, Orchestra Testbench, SQLite `:memory:`.
- Do not edit `src/` or other tests; no regex, fake clues, live Telegram, live gate, `.env` reads, push, `git add -A`, or re-planning/spawning sub-agents.
- New namespace: `MeRezaRezaei\Teleframe\Tests\Console`; use `declare(strict_types=1);`, `final class`, a defect-oriented class docblock, property-specific test docblocks, and why-focused comments.
- Required output: a `value faults` table row and `value clue: ` warnings containing the driver code and offending table, without classifying the fault as `fk clues`, `FK clue: `, `unmapped fields`, or `unmapped field: `.
- Converse proofs: 1452 remains FK-only; 1054/`42S22` remains unknown-column-only; value-fault output remains absent/zero.
- Common path must retain exit code `0`, exact `Integrity OK`, and existing rows/order/labels/values: `account`, `prior pts`, `new pts`, `rows`, `inserted`, `clues`, `fk clues`, `unmapped fields`. Adding `value faults` is the deliberate new line.
- Use `tests/Ingest/MysqlFaultInjectingConnection.php`: same migrated PDO, real SQLite insert failure, then rewritten MySQL `errorInfo[0..2]`; targets literal `insert into "<table>"`.
- Intended post-migration swap:
  ```php
  $pdo = DB::connection()->getPdo();
  $this->app['db']->extend('testing', fn (): MysqlFaultInjectingConnection => new MysqlFaultInjectingConnection($pdo, 'tf_channel_participants', 1366, "Incorrect string value '\xCE\xC8' for column 'stripped_thumb' at row 1"));
  $this->app['db']->purge('testing');
  ```
- `tf_channel_participants` has PK `['account_id','channel_id','user_id']`; `constructor` is `string(64)`, non-null/defaultless, and outside the PK.
- Current `MirrorChunkDecomposer` ignores `other_updates`; therefore the catalog’s `updateChannelParticipant` source cannot reach `tf_channel_participants` through the current command fixture. Use the original prompt’s explicitly allowed honest fallback if no reachable fixture can produce the fault.
- Newest orchestration instructions require immediate registration before further reading, then `docs/ORCHESTRATION.md`, relevant `.brain/verbatim/`, periodic beats, decision recording, and commits after edits. Earlier work missed registration.
- The original task explicitly says not to commit, while the newer orchestration text requires commits; read `docs/ORCHESTRATION.md` before resolving precedence.

## Work State
### Completed
- Verified `src/Teleframe/Ingest/MirrorChunkSync.php` rebuilds a narrower result and drops `valueClues`.
- Verified `src/Laravel/Console/IngestGateCommand.php` prints no value-fault row or warning.
- Verified `src/Schema/Mirror/MirrorChunkDecomposer.php` processes only `new_messages`, `users`, and `chats`, not `other_updates`.
- Located `tf_channel_participants` catalog sources as `updateChannelParticipant.new_participant` and `prev_participant` with context `channel_id`.
- Confirmed the participant migration contains the defaultless `constructor`.
- Read portions of the command harness, fault injector, writer-value test, command implementation, decomposer, and related migrations.
- No files have been created, edited, staged, or committed.

### Active
- Finding an honest injection route that either reaches a genuine value failure through the command or uses the permitted fallback.
- Need inspect the full fixture helper, command factory/DI path, exact existing rendered output, and feasible genuine FK/unknown-column failures.
- Need choose between extending `Orchestra\Testbench\TestCase` using `IngestGateCommandTest`’s harness or using `IngestTestCase`.

### Blocked
- `tests/Console/IngestGateValueCluesTest.php` does not exist.
- No PHPUnit run or RED output tail exists.
- `MysqlFaultInjectingConnection` requires a real insert failure; no reachable decomposed row naturally omitting a required value has been identified.
- `tf_channel_participants` is unreachable through current `other_updates` decomposition.
- Required registry metadata—agent label, rung, and parent—was not recorded in the visible history.

## Next Move
1. As the first resumed tool action, append the required L3 row to `docs/agent-registry.md`; then read `docs/ORCHESTRATION.md`, relevant `.brain/verbatim/`, registry tail, and `git status`.
2. Create `tests/Console/IngestGateValueCluesTest.php` early, run `timeout -k 10 300 vendor/bin/phpunit tests/Console/IngestGateValueCluesTest.php`, capture the verbatim RED tail, and report exactly where `valueClues` is dropped and any injection limitation.

## Relevant Files
- `tests/Console/IngestGateValueCluesTest.php`: required new RED/GREEN test; not created.
- `tests/Ingest/IngestGateCommandTest.php`: Testbench command harness, fixture fetcher, migrations, and output assertion style.
- `tests/Ingest/MysqlFaultInjectingConnection.php`: same-PDO real-failure/MySQL-error injector.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: value-fault contract and house style.
- `tests/Ingest/IngestTestCase.php`: optional base class; not yet read.
- `tests/Ingest/Concerns/RunsMigrations.php`: optional migration helper; not yet read.
- `src/Teleframe/Ingest/MirrorChunkSync.php`: drops `valueClues` from `sync()`.
- `src/Laravel/Console/IngestGateCommand.php`: currently omits value-fault output.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`: only traverses `new_messages`, `users`, and `chats`.
- `src/Schema/Mirror/MirrorFactDecomposer.php`: needs complete inspection for fixture construction.
- `src/Schema/schema/mirror-catalog.json`: `tf_channel_participants` source mapping.
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: confirms defaultless `constructor`.
- `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: inspected for reachable-table alternatives.
- `docs/ORCHESTRATION.md`: mandatory resumed-run protocol.
- `.brain/verbatim/`: operator requirements that outrank summaries.
- `docs/agent-registry.md`: required liveness registration ledger.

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

Registered. Now checking whether the parallel fix has already landed (which decides RED vs GREEN).

The parallel fix has already landed — the command now has `value clues`. My brief's expected labels are stale. Reading the current contract exactly.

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

I have enough. The shipped fix has landed — so my file will be a **contract-pinning regression test that is currently GREEN**, and I'll report that honestly with the commit hash. The critical finding is that the current gate uses `value clues` (not `value faults`), `statements placed` (not `inserted`), and `coverage clues` (not `clues`).

Let me confirm the exact current table labels one more time and check the common-path output shape, then write the file.

I have the full current contract. The shipped fix has already landed (`5c02b9e0`, `714bfff1`), so my file pins the CURRENT correct labels and will be GREEN. Let me write it now.

Key current facts to encode:
- Table rows (common path, no value faults): `account`, `prior pts`, `new pts`, `rows`, `statements placed`, `coverage clues`, `fk clues`, `unmapped fields`. The `value clues` row appears ONLY when non-empty.
- Warn prefixes: `  coverage clue: `, `  FK clue: `, `  unmapped field: `, `  value clue: `.
- Value fault gating: `valueClues` fires the FAILURE verdict and holds the watermark.

For a genuine value fault through the command's own connection I still need a reachable row whose real insert fails. Let me verify my extend/purge route and a reachable value-fault row quickly with a tiny probe.

Now the decisive question: is there a REAL failure reachable from the chunk? Checking the shipped FKs on `tf_messages`.

Fastest decisive probe: run the existing gate test to see what actually lands.

**Decisive finding**: `tf_messages`/`tf_users`/`tf_chats` now have real FKs on `account_id`, so a missing `telegram_accounts` row gives a genuinely refused insert on a table the command's own fetcher reaches. That's my honest injection route. Checking `telegram_accounts`' required columns.

Route confirmed. Writing the test file now.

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
- Create exactly one new test file, `tests/Console/IngestGateValueCluesTest.php`, proving `MirrorFactWriter::write()`'s `valueClues` bucket reaches `teleframe:ingest:gate` terminal output, with three proofs: reason reaches terminal, buckets stay distinct (value/FK/unknown-column), and no regression on the common path.
- Test was supposed to be RED, turn GREEN when the parallel lane's fix lands — but the fix has ALREADY landed in the working tree/commits; file must now pin the CURRENT contract (report this deviation honestly).

## Important Details
- Repo: `/home/me/Documents/projects/teleframe` (PHP 8.x, PHPUnit, Orchestra Testbench, sqlite `:memory:`). Never read `.env`, no live Telegram, no live gate, no `git add -A`, no push, no regex, no sub-agents, no edits under `src/`, no edits to other test files.
- Namespace: `MeRezaRezaei\Teleframe\Tests\Console`; `declare(strict_types=1);`, `final class`, class docblock describing THE DEFECT AS THE OPERATOR WOULD SEE IT, docblock on every test, WHY-comments.
- **SHIPPED CONTRACT (differs from the brief's stale guesses):**
  - `MirrorChunkSync::sync()` now forwards `valueClues` (`src/Teleframe/Ingest/MirrorChunkSync.php:48,73-76`).
  - `IngestGateCommand` emits a table row labelled **`value clues`** (appended ONLY when non-empty — presence IS the signal; `src/Laravel/Console/IngestGateCommand.php:148-149`), and warn prefix **`  value clue: `** (`line 186`).
  - Existing table labels are actually `statements placed`, `coverage clues`, `fk clues`, `unmapped fields` — NOT the brief's `account`/`prior pts`/`inserted`/`clues`. Warn prefixes: `  coverage clue: `, `  FK clue: `, `  unmapped field: `. Also runs `TfIngestClue::recordReport`.
  - Brief's expected `value faults` row / `Integrity OK` / exact row list must be reconciled against the real current output; pin current wording byte-exactly.
- **Injection route blocker:** `MirrorChunkDecomposer::decomposeChunk()` walks only `new_messages`, `users`, `chats` — never `other_updates`. The catalog's `updateChannelParticipant` → `tf_channel_participants` source is therefore UNREACHABLE via the command fixture. Brief permits an honest fallback (drive print path via `MirrorChunkSync` over a fixture producing the fault, or assert report shape + separately pin `sync()` arrival) and requires reporting which route was taken.
- `tf_channel_participants` DDL: PK `['account_id','channel_id','user_id']`; `constructor` `string(64)`, NOT NULL, no default, outside PK (`src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:76` area).
- Injection swap sketch: capture `$pdo = DB::connection()->getPdo();` after migration, then `$this->app['db']->extend('testing', fn () => new MysqlFaultInjectingConnection($pdo, '<table>', <code>, "<mysql msg>")); $this->app['db']->purge('testing');` — must verify `extend()` takes effect; `MysqlFaultInjectingConnection` needs a REAL SQLite insert failure first, then rewrites only `errorInfo[0..2]`, matching literal `insert into "<table>"`.
- **Unknown/unverified:** exact `value clue:` string built by `MirrorFactWriter` (~line 727) — brief demands asserting driver code + offending table appear in output; the visible snippet showed a generic message (`"{$table}: value does not fit its column — ..."`), so a driver-code assertion may be RED. Must finish reading that region.
- Orchestration protocol: registered FIRST action `| `valueclues-gate-e2e` | L3 | execute | teleframe-L0 | tests/Console/IngestGateValueCluesTest.php | 2026-10-05T10:30:47+02:00 | running |` in `docs/agent-registry.md`. Must still read `docs/ORCHESTRATION.md` + relevant `.brain/verbatim/`, beat every minute, commit after edits (protocol says commit; original task said don't commit — protocol text was given later and says it decides; prefer protocol, report it), record decisions in `.brain/decisions/`.
- Sibling agents exist: `backfill-valueclues-test` (L3, `tests/Console/BackfillValueCluesTest.php`), `valueclues-handoff` (L2 audit). Dirty tree includes modified `src/Schema/Mirror/MirrorFactWriter.php`, `MirrorTableResolver.php` and several test files — not mine.

## Work State
### Completed
- Registered in `docs/agent-registry.md` (label `valueclues-gate-e2e`, L3, parent `teleframe-L0`).
- Read: `tests/Ingest/IngestGateCommandTest.php` (harness: Testbench TestCase, `TeleframeServiceProvider`, sqlite `:memory:` `testing` conn, `migrateMirror()` via `UpdateIngestor::migrationPaths()`, anonymous `ChunkFetcher`), `tests/Ingest/MysqlFaultInjectingConnection.php` (truncated), `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` (truncated), `src/Laravel/Console/IngestGateCommand.php` (truncated then lines 95-200), `src/Teleframe/Ingest/MirrorChunkSync.php`, `src/Schema/Mirror/MirrorChunkDecomposer.php`.
- Verified the ORIGINAL defect (sync dropped `valueClues`, command had no value row) is now FIXED in the tree: `valueClues` forwarded at `MirrorChunkSync.php:48,76`; command rows/warns at `IngestGateCommand.php:148-149,186`.
- Confirmed decomposer ignores `other_updates` → `tf_channel_participants` unreachable through the gate fixture.
- Confirmed defaultless `constructor` DDL and catalog source mapping for `tf_channel_participants`.
- No test file created; no files edited/staged/committed by me.

### Active
- Reading the exact `valueClues` clue string construction in `src/Schema/Mirror/MirrorFactWriter.php` (~lines 690-760) to know whether driver code/table appear in the clue text.
- Deciding the injection route (real reachable fault vs. the brief's permitted fallback).

### Blocked
- `tests/Console/IngestGateValueCluesTest.php` does not exist yet; no phpunit run, no RED output tail.
- No naturally-occurring value-fault row reachable from `new_messages`/`users`/`chats` decomposition identified yet (candidates under review: `tf_chats_photo.stripped_thumb`, `tf_messages.constructor`).
- Brief's RED premise is invalidated by the already-landed fix; report must state this.

## Next Move
1. Finish reading `MirrorFactWriter` value-clue string construction (~690-760), `tests/Ingest/IngestTestCase.php`, `tests/Ingest/Concerns/RunsMigrations.php`, and full `IngestGateCommandTest.php` lines 57+; then CREATE `tests/Console/IngestGateValueCluesTest.php` early with all three proofs against the CURRENT shipped labels (`value clues`, `  value clue: `).
2. Run `timeout -k 10 300 vendor/bin/phpunit tests/Console/IngestGateValueCluesTest.php`, iterate to green (or capture honest RED), commit the new test file only, and report: file created, verbatim phpunit tail, any RED assertion + why, injection route used/limitation, confirmation no `src/` file edited, plus the deviation that the fix already landed.

## Relevant Files
- `tests/Console/IngestGateValueCluesTest.php`: required new test; NOT yet created.
- `tests/Ingest/IngestGateCommandTest.php`: harness to copy (fixture fetcher lines 57-92).
- `tests/Ingest/MysqlFaultInjectingConnection.php`: same-PDO MySQL fault injector; needs a real SQLite failure.
- `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`: house style template.
- `tests/Ingest/IngestTestCase.php`, `tests/Ingest/Concerns/RunsMigrations.php`: alternative base; still unread.
- `src/Laravel/Console/IngestGateCommand.php`: current output contract (lines 140-200 read).
- `src/Teleframe/Ingest/MirrorChunkSync.php`: now forwards `valueClues`.
- `src/Schema/Mirror/MirrorFactWriter.php`: clue string construction (~690-760); value arm after FK/NOT-NULL/unknown-column arms.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`: only `new_messages`/`users`/`chats`.
- `src/Schema/schema/mirror-catalog.json`: `tf_channel_participants` source = `updateChannelParticipant.new_participant`.
- `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: defaultless `constructor`.
- `src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: reachable-table fallback candidates (`tf_chats_photo.stripped_thumb`).
- `docs/ORCHESTRATION.md`, `.brain/verbatim/`, `docs/agent-registry.md`: protocol; registry row already appended.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
