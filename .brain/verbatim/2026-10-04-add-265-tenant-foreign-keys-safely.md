You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`, working tree CLEAN at `e3b601ea`. You own ONE slice: **the 265 tenant foreign keys on `account_id`.** Do not widen it. Do not spawn subagents (you may NOT).

## Everything you need has already been unblocked — read this before starting

`docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`, **Phase 0 / Task 2**, is your task. The blockers that stopped two earlier attempts are GONE:

| what | status |
|---|---|
| FK harness `RelationConstraintTestCase::enforcingConnection()` | shipped `11c3dc72` |
| `telegram_accounts.user_id` is `BIGINT UNSIGNED` + `UNIQUE` | shipped `33d16b65`/`30fe5671` — the `ERROR 3780` sign mismatch is resolved |
| 6 wrong FKs `account_id → telegram_accounts.**id**` retargeted to `user_id` | shipped `983e473b` |
| Fixtures that needed a parent row | shipped `73e56eff` |

Read `docs/decisions.md` **D-005** first — it is the measured decision record for this exact work, it names your slice, and it corrects three figures in the plan (read the corrections; do not re-derive them).

## Your deliverable

**One new additive migration** giving every `account_id`-bearing table a CASCADE FK to `telegram_accounts(user_id)` — **265 `tf_*` tables** per D-005, including the ~45 roots (a root still belongs to a tenant).

**CRITICAL: discover the table list at RUN TIME** — query information_schema on MySQL, the schema builder on sqlite. A transcribed list is exactly the defect class this effort exists to remove. Then **assert the discovered count equals a number you measured**, recorded in the docblock with the command that produced it.

Name every constraint explicitly (e.g. `account_tenant_fk`) so a later `dropForeign` can find it.

## Rules that decide the outcome
- **Verify on REAL MySQL 8.4.11**, not sqlite alone. `sudo -n mysql`, unix-socket auth, **scratch database you create and drop**. The entire history of this task is MySQL-only refusals that sqlite happily accepted — a sqlite-green migration that cannot apply on the target engine is the failure mode you must not repeat. Prove: the constraint is created, a valid row lands, an orphan is refused with `ERROR 1452`, and `ON DELETE CASCADE` removes the child.
- **Never add a FOREIGN KEY without a test that fails when the constraint is removed.** Prove the bite by dropping the constraint and watching the test go red.
- **Never widen or narrow a primary key to make a constraint fit.** If a parent's key does not uniquely identify the parent, STOP and report it — that is a keying bug for a separate task, not something to fix here.
- **Never hand-write a join column list into a migration.** Go through the family's existing shared Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`) so join columns and the on-delete rule stay derived from one place.
- **TDD, RED first.** Use `enforcingConnection()`; read it, use it, do not edit it.
- **Never weaken an assertion.** Never `markTestSkipped`. Never delete a test to pass.
- **A comment carrying a wrong number is a defect.** Only publish numbers you measured, with the command.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into it.**
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.
- **Zero regex** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

## Two things you must handle
1. **Both dial pins move together**: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Currently **40 with 40 files** on disk; yours makes 41. Reason in EACH test's OWN comment. Never delete a pin. Verify the on-disk count.
2. **Regenerate the relation graph**: `php bin/generate-relation-graph.php`, then `--check` must pass. Never hand-edit it. Report `fk` / `soft` before and after — `fk` should rise from 54 and `soft` fall from 171 by roughly 265.

## Files you own
`src/Laravel/Migrations/2026_10_04_000700_*.php` (new — the `…_000600_…` retype migration already exists, so take `000700` or later and say which) · your new test under `tests/Schema/Mirror/` · the two pin tests (numbers/comments only) · `docs/schema/mirror-relation-graph.md` (regenerate only).

**Do NOT edit** any existing migration, `src/Schema/Mirror/**`, `src/Schema/schema/**`, `docs/decisions.md`, or the `RelationConstraint*` / `TelegramAccountUserId*` / `TenantForeignKeyTargetTest` files.

## READ THIS — the tree has been corrupted three times today
- A **rogue process** episodically (every ~25 min) deletes `tf_message_entities` from `src/Schema/schema/mirror-catalog.json`, `2026_09_29_000100_create_tf_mirror_gap_tables.php`, and then edits `tests/Ingest/EveryCataloguedTableIsReachableTest.php` + `tests/Schema/MirrorCatalogShipsInMigrationsTest.php` to match. **It breaks 8 tests and I have reverted it three times.** It is NOT yours and NOT legitimate.
- `/tmp` hit 100% inode exhaustion and deleted committed files three times. Now ~45%. Scratch in `/tmp/codeg-acp/2052-eee7bf6a/opencode/`, never the repo; delete what you create.
- Consequently: **Stage explicit paths. NEVER `git add -A`.** Never `git reset`/`stash`/`clean`. `git checkout -- <path>` is permitted ONLY for a file you own. Re-check `git status --short` immediately before committing.
- **If those four rogue files go dirty, or any file you did not touch changes under you: STOP and report it.** Do not commit around it, do not revert it, do not "fix" the tests to accommodate it. That was tried and it produced a gate asserting 37 roots when the catalog had 36.

## Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/TenantFks265`, LEVEL L2, rung execute, parent L0 orchestrator, artifact your migration, test, pins, graph, start time, timestamp of that first action.

## Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — **0 failures** (baseline today: `Tests: 697, Assertions: 25160, 2 pre-existing skips`) · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — **0 failures** (baseline `Tests: 705, Assertions: 21146`) · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php` · `timeout -k 5 120 php bin/generate-relation-graph.php --check`

## Report back
Registry line · your migration filename · **how `tenantTables()` discovers, and the assertion pinning the discovered count** · the measured count and the command · the REAL MySQL evidence (DDL created, valid row in, orphan refused, cascade works) with verbatim output · the bite proof · both pin values + on-disk count · graph `fk`/`soft` before and after · every gate line with failures named · commit SHA · any keying defect you found and deliberately did NOT fix.

I'll start with the registry gate as required.

Registered. Now reading the decision record and plan.

The relation graph is already stale at HEAD. Recording baseline before I change anything.

The graph is stale at HEAD already. Let me check why before assuming it's mine.

Baseline confirmed: the HEAD staleness is only the commit-hash stamp (counts identical). Now let me measure the runtime table list and probe sqlite/MySQL FK-add behavior.

`getTableListing()` returns prefixed names. Let me correct the probe.

Now the critical probe: does adding a single-column FK via `Schema::table()` work on sqlite (no `ADD CONSTRAINT` support)?

Laravel's sqlite grammar recreates the table, so FK-add works. Now the MySQL harness — build a scratch DB with all shipped migrations.

Now let me write the MySQL harness that boots all migrations on real MySQL 8.4.11 into a scratch DB.

Socket auth is `auth_socket` (root only). Running the PHP harness under `sudo`.

All 40 migrations apply clean on real MySQL 8.4.11. Now measure the target state.

Both engines agree: 267 `account_id`-bearing, 6 already tenant-constrained. Now a critical risk probe: does sqlite's table-rebuild preserve an existing composite FK?

Both engines agree. Let me verify the prefix/listing behavior my discovery must handle.

One nullable `account_id` among the tf_* tables — let me identify it, since it affects the FK semantics.

Good — the only nullable `account_id` is `tl_user_bindings`, a non-`tf_*` table outside my slice. Now writing the RED test first.

Now the RED test:

RED confirmed for the right reasons. Fixing my two test bugs (RED must fail on the *subject*, not on harness slips).

The `use` landed after the class-relative resolution picked the local namespace. Let me check the imports.

The `DataProvider` import never landed. Adding it.

RED is clean — 4 failures, all for the right reason. Now probing `dropForeign` behavior before writing `down()`.

sqlite can't drop FK by name — `down()` must branch on what the driver reports. Verifying the column-list drop and composite preservation:

The composite FK survives and only the tenant leg drops. Now writing the migration.

I imported `DB` but don't use it. Removing, and using the `Connection` import for the helper signatures.

GREEN. Now the bite proof — drop the constraint and confirm the test goes red.

Bite proven: constraint removed → 4 failures. Now the real MySQL 8.4.11 evidence.

Real MySQL refuses — identifier exceeds 64 chars. This is exactly the sqlite-green/MySQL-red case. Measuring the actual constraint.

Real MySQL caught a defect sqlite accepted: `_account_tenant_fk` overflows 64 chars on 3 tables. Fixing the scheme and adding a test that catches it.

The six retargeted tables use `{table}_tenant_fk` too — so the name-collision risk in `down()` needs checking. Let me verify and add the length-budget test.

Leftover state from the failed run. Fresh database.

All 41 apply clean on real MySQL 8.4.11. Now the full MySQL evidence suite.

**265 constraints, 265 tables, all CASCADE, all `account_id → user_id`, zero strays.** Now the behavioural proof on MySQL.

`ERROR 1452` verbatim, naming the constraint. Now the cascade.

Full MySQL evidence complete: valid row in, orphan refused `ERROR 1452`, cascade 1→0, other tenants untouched. Now verifying `down()` on real MySQL and on a populated table.

Two problems to investigate: `down()` dropped 6 constraints belonging to another migration, and the totals don't reconcile. Measuring precisely.

`down()` dropped the six retargeted constraints too — name collision, since `2026_10_04_000200` also uses `{table}_tenant_fk`. Measuring the real identifier limit before choosing a distinct suffix.

MySQL's limit is exactly 64 (65 → `ERROR 1059`). And `down()` wrongly dropped 000200's six because the names collide. Fixing with a distinct suffix that fits the measured budget.

`_acc_tenant_fk` (14 chars) → 63 total, fits in 64 with one char spare, and is distinct from 000200's `_tenant_fk`.

Now the docblock statement about the six being "left alone" needs to reflect the measured down() finding, plus the test must assert the name and budget.

Now adding the two tests that would have caught both MySQL-only defects: the name budget and the `down()` ownership boundary.

Line 346 ends a double-quoted string and starts single-quoted on the same line — that mixes fine, but the closing at 346 is `"` followed by `" characters..."`. Actually the issue is line 346 opens `"` and closes `"` mid-line, leaving an unterminated concatenation. Let me fix it.

`down()` is a silent no-op on sqlite: it reports no constraint names, so my ownership check skips everything. That's a real defect. Let me fix it honestly.

`down()` was a silent no-op on sqlite — it reports no constraint names, so my ownership check skipped all 265. Let me fix it honestly.

Refuses loudly instead of silently doing nothing. Updating the test to assert this honest behaviour, and verifying `down()` properly on MySQL.

The heredoc ate the backslash escapes. Fixing the apostrophes directly.

The throw escapes the `try` because `self::fail()` never ran. Catching it and asserting the message:

14 tests green. Now confirming `down()` genuinely works on real MySQL, where names exist.

`down()` removed exactly this migration's 259, left 000200's six (`*_tenant_fk`) intact, and preserved all 48 mirror FKs. Now the relation graph.

Graph regenerated. `soft171 → 0` because every account_id table now has a real FK edge. Let me verify the 4 remaining roots are correct.

The 4 remaining roots are exactly the tables with no `account_id` — correct. Now `--check` and the pin tests.

Now updating both pins to 41, each reasoned in its own comment.

Now the full gates.

My FK bites on real ingest paths. Let me see exactly what these are.

18 regressions — all fixtures writing tenant 41/42 with no parent row. Let me find what turns enforcement on there.

These6 test files aren't mine, but they now fail. Let me check the shipped fixture convention from `73e56eff`.

`RelationIntegrityTest` runs only one migration file, so my FK shouldn't be in it. Let me check what it actually boots.

This class runs the *full* dial via a Laravel app, so my migration is applied. The failures are fixture gaps. Let me confirm the exact set and diagnose the root cause.

These fixtures use `account_id => 41` (vault row id) rather than the tenant key. Let me identify all failing files precisely.

That test passes alone — it was a cross-test pollution artifact in the combined run. Let me isolate the 5 real files.

Both pass alone. This is cross-test pollution — my test's global container leaks. Let me confirm.

`tests/Ingest` alone is clean. So the pollution comes from my test running before it in the combined suite.

Reproduced deterministically. My test leaves a sqlite connection with the pragma ON. Let me find the exact leak.

These are `TestbenchTestCase` suites with their own app. My test's `restoreFacadeApplication` runs in `tearDown`, but the pollution is the leaked `db.schema`/connection binding.

Let me measure the leak mechanism rather than theorize.

Testbench resets the facade per test. So the leak must be the PDO/sqlite state itself. Let me test whether my test's *migration application* is what leaks.

Let me find precisely which of my tests leaks.

Individually none leak. It's cumulative — let me check the sibling tests in the same class that I didn't isolate, and confirm whether this pollution predates my change.

The graph file is clean (regeneration was idempotent after the earlier commit). Let me check whether this pollution pre-exists my work.

Baseline is clean, and the pre-existing harness doesn't leak. So it is mine. Let me restore and bisect by test order.

The whole class leaks but no individual test does. That points at the class-level state. Let me look at what runs on every test.

Let me check the actual failure mode — whether the downstream failure is a missing parent row or a leaked pragma.

The insert is swallowed into `fkClues` — my FK refuses it. Order-dependence means the schema or pragma is shared. Let me find how that test gets its schema.

Found it. This test sets `foreign_key_constraints => true`, so my FK is live — and it inserts tenant 42 with no parent row. Let me confirm the fixture gap.

These tests pass alone but fail after mine. Let me check `migrationPaths()` — the likely shared-state vector.

It globs the whole migrations directory, so my migration applies. These fixtures are missing a parent tenant row — a real gap my FK exposes. Let me confirm the tenant value used.

Let me determine definitively whether this is a leak or a genuine fixture gap.

Let me isolate the actual mechanism.

It fails **alone** — order is irrelevant. My earlier "passes alone" reading was from `tests/Ingest` as a whole, which shares state differently. This is a genuine fixture gap my FK exposes.

Let me verify this is caused by my migration, not pre-existing.

Confirmed: my FK causes these 18 failures. The fixtures write tenant 42 with no parent row. Let me enumerate all affected files and their tenant values.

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
- Add one additive migration covering all 265 `tf_*` tables with `account_id`, each constrained by CASCADE FK to `telegram_accounts.user_id`.
- Prove discovery, enforcement, MySQL behavior, rollback ownership, bite sensitivity, updated dial pins, and regenerated relation graph.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, baseline `e3b601ea`.
- Registry already registered as the original first action:
  - `| 2026-10-04T14:15:56+00:00 | \`open_code/TenantFks265\` | L2 | execute | L0 orchestrator | ... | 2026-10-04T14:15:56+00:00 | 2026-10-04T14:15:56+00:00 |`
- Read `docs/decisions.md` D-005. Measured inventory:
  - 267 tables with `account_id`: 265 `tf_*`, plus `tg_update_routing`, `tl_user_bindings`.
  - 266 `tf_*` tables; `tf_accounts` is the sole one without `account_id`.
  - Six tenant FKs already existed from `2026_10_04_000200...`; this migration adds 259.
- Real MySQL: `8.4.11-0ubuntu0.26.04.1`, `sudo -n mysql` socket auth, scratch DB only.
- Runtime discovery implemented:
  - MySQL: `information_schema.COLUMNS`, `TABLE_SCHEMA = DATABASE()`, `COLUMN_NAME = 'account_id'`, `tf_` tables.
  - SQLite: `getTableListing()` + `getColumnListing()` after stripping schema qualifier and connection prefix.
  - Strict discovered-count assertion: `EXPECTED_TENANT_TABLES = 265`.
- Migration uses one helper `tenantLink(Blueprint $blueprint, string $name)`; all tenant legs/CASCADE derive there.
- Constraint naming settled as `{table}_acc_tenant_fk`:
  - `_account_tenant_fk` exceeded MySQL’s 64-character limit on three tables.
  - `_tenant_fk` collided with ownership of the six constraints from `000200`.
  - Longest table is 49 chars; suffix is 14; worst name is 63.
- `down()`:
  - On MySQL, drops only this migration’s `_acc_tenant_fk`; preserves six `_tenant_fk` and all 48 mirror FKs.
  - On SQLite, refuses with named `RuntimeException` because SQLite reports no constraint names, so ownership cannot be proven safely.
- Relation graph before: `fk 54 · soft 171 · root 45`.
- Relation graph regenerated output: 270 total tables, 266 `tf_*`, 265 with FK, one without FK, 313 `tf_*` constraints / 314 total, `fk 266 · soft 0 · root 4`.
- Pin changes made: both tests now pin 41 files, on-disk count measured as 41.
- Original scope owns only:
  - New migration
  - New mirror test
  - Two pin tests, comments/numbers only
  - Regenerated graph only
- Do not touch rogue files:
  - `src/Schema/schema/mirror-catalog.json`
  - `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`
  - `tests/Ingest/EveryCataloguedTableIsReachableTest.php`
  - `tests/Schema/MirrorCatalogShipsInMigrationsTest.php`
- No subagents; no `.env`, Telegram, `migrate:fresh`, backfill, daemon, or regenerate operator commands.
- All commands require real timeout; scratch only under `/tmp/codeg-acp/2052-eee7bf6a/opencode/`.

## Work State
### Completed
- Created `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`.
- Created `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`.
- TDD RED observed before migration:
  - Four behavioral/declaration failures while 265-table count and six existing retargeted FKs passed.
- New test currently passes:
  - `OK (14 tests, 624 assertions)`.
- Bite proof:
  - Withholding migration produced four failures:
    - missing tenant declaration
    - orphan admitted
    - fabricated tenant accepted
    - cascade absent
  - Summary: `Tests: 12, Assertions: 72, Failures: 4`.
- Real MySQL full-dial apply:
  - `applied 41 migrations`.
- MySQL DDL evidence:
  - `CASCADE constraints 265`, `tables 265`
  - all legs: `account_id -> user_id`
  - constrained tables missing `account_id`: `0`
- MySQL behavior evidence:
  - Valid child row count: `1`
  - Orphan: `ERROR 1452 (23000) ... CONSTRAINT \`tf_admin_log_events_tenant_fk\` ...`
  - Cascade: `child_rows_before_delete = 1`, `child_rows_after_delete = 0`
  - Separate tenant remained: `survivor_rows = 1`
- MySQL rollback evidence after suffix fix:
  - `down() took 4.38s`
  - six tenant FKs remained
  - `ALL constraints remaining: 55`
  - `tf_messages_entities columns preserved: 21`
  - re-up restored `265`
- Regenerated `docs/schema/mirror-graph.md`; `--check` returned:
  - `fresh at commit e3b601ea`
- Updated pins:
  - `CURATED_DIAL_COUNT = 41`
  - `assertLessThanOrEqual(41, $files, ...)`
- Confirmed new migration causes previously green ingest fixture failures by running `tests/Ingest/MirrorUpdateIngesterTest.php` with migration withheld: `OK (3 tests, 17 assertions)`.
- Existing parent-row precedent examined: commit `73e56eff` added `telegram_accounts.user_id` parent fixture in `RelationIntegrityTest`.

### Active
- Full gate currently red:
  - `Tests: 711, Assertions: 25698, Errors: 6, Failures: 12, Skipped: 2`
  - Main cause: enforcing test connections insert mirror rows for tenant values such as `42` without a `telegram_accounts.user_id = 42` parent; the new FK correctly refuses them.
  - Confirmed affected area includes:
    - `tests/Ingest/MirrorUpdateIngesterTest.php`
    - `tests/Ingest/MirrorIngesterSeamTest.php`
    - `tests/Ingest/MirrorChunkSyncTest.php`
    - `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php`
    - Other combined-suite failures still need exact enumeration.
- These fixture files are outside the explicitly owned file list. Must assess scope/orchestration before editing; do not silently widen.
- Work is uncommitted.
- Latest known status before interruption:
  - Modified: `docs/agent-registry.md`, both pin tests
  - Untracked: migration and new test
  - Graph unexpectedly absent from that status output despite regeneration; verify whether it is modified, assume-unchanged, reverted, or affected by another process.
- Interrupted command was enumerating individual affected test files; no result followed.

### Blocked
- Required verification gates cannot pass until fixture strategy is resolved without widening ownership.
- Exact full failing-file list is not yet captured after the interruption.
- `docs/schema/mirror-relation-graph.md` status needs verification.
- Need read newly emphasized `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` entries before continuing, while preserving original scope.
- Scratch databases/files still need cleanup:
  - `tf_probe_tenant`
  - `tf_probe_len`
  - `/tmp/codeg-acp/2052-eee7bf6a/opencode/*`
- No commit SHA yet.

## Next Move
1. Run `timeout -k 5 30 git status --short`, inspect rogue-file paths and `docs/schema/mirror-relation-graph.md`; read `docs/ORCHESTRATION.md` plus relevant `.brain/verbatim/` files, then update registry status if required.
2. Capture the exact full gate failures, separate genuine missing-parent fixtures from unrelated/pre-existing issues, and either fix only demonstrably necessary owned/shared fixture code permitted by protocol or STOP and report the out-of-scope fixture blocker; then rerun both mandated PHPUnit gates, PHPStan, smoke, graph check, drop scratch DBs/files, stage explicit paths, and commit.

## Relevant Files
- `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`: new runtime-discovering tenant FK migration.
- `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`: new 265-table declaration, naming-budget, behavior, cascade, bite, and rollback-refusal tests.
- `tests/Schema/MySqlDialPortabilityTest.php`: pin changed 40→41 with migration-specific reasoning.
- `tests/Schema/ShipDialGoldenTest.php`: upper bound changed 40→41 with separate reasoning.
- `docs/schema/mirror-relation-graph.md`: generated graph; verify modified state and `--check`.
- `docs/agent-registry.md`: registration already present; verify tail/status.
- `docs/decisions.md`: D-005 measured tenant identity and corrected counts.
- `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md`: Phase 0 / Task 2 plan.
- `tests/Store/ShippedStoreSchema.php`: migration execution/facade restoration helper.
- `tests/Schema/Mirror/RelationConstraintTestCase.php`: enforcing SQLite harness; read-only.
- `src/Laravel/Migrations/2026_10_04_000200_retarget_tenant_foreign_keys.php`: six existing tenant constraints; read-only.
- `src/Laravel/Migrations/2026_10_04_000100_make_user_id_unsigned_unique.php`: prerequisite unsigned unique parent key; read-only.
- `tests/Ingest/MirrorUpdateIngesterTest.php`: confirmed failing missing-parent fixture, outside explicit ownership.
- `tests/Ingest/MirrorIngesterSeamTest.php`: combined-suite missing-parent failure, outside explicit ownership.
- `tests/Ingest/MirrorChunkSyncTest.php`: combined-suite missing-parent failure, outside explicit ownership.
- `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php`: combined-suite missing-parent failure, outside explicit ownership.
- `docs/ORCHESTRATION.md`: newly emphasized protocol; must read.
- `.brain/verbatim/`: operator source material bearing on scope/commit/registration; must read relevant entries.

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
