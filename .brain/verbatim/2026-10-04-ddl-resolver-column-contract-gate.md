You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You own ONE goal: **close the DDL/resolver column contract with a GENERIC gate, and fix the divergences it finds.** **Do NOT delegate** — an audit lane that fanned out was rejected mid-run here today. Work inline.

## The defect class

`MirrorTableResolver` emits columns derived from the wire. The shipped DDL declares columns by hand. **Nothing enforces that they agree.** Where they disagree, `MirrorFactWriter::write()` strips the resolver's column as unmapped, and the row is then declined by a sibling column's NOT NULL — so the row is **dropped twice, silently**.

Measured on `tf_saved_star_gifts_collection_id` before its fix (`c99af7e0`):
```
unmappedClues: 3 — "column 'value' is not in the shipped DDL — field not modelled, skipped"
fkClues:       3 — "NOT NULL constraint failed (missing required fact data)"
STORED ROWS:   0
```
Every element of every saved gift's `collection_id` was lost.

## Four divergences are already KNOWN and still open

An audit of all 401 resolved tables found exactly these. **Verify each yourself before fixing — do not inherit the claim.**

| table | missing/divergent columns | owning migration |
| --- | --- | --- |
| `tf_saved_star_gifts_gift` | `availability_issued`, `host_id_type`, `host_id_id` | `2026_09_14_200040_create_tf_stars_business_tables.php` |
| `tf_stars_transactions_stargift` | same three | `2026_09_14_200040_create_tf_stars_business_tables.php` |
| `tf_messages_replies` | `recent_repliers_type`, `recent_repliers_id` | `2026_09_14_200010_create_tf_messages_tables.php` |
| `tf_todo_lists_title` | `text` | `2026_09_14_200050_*` — **note: `c3bb84f9` claims to have fixed this exact species, and did not. Find out why that pass was incomplete before you fix it; it may be a systematic miss.** |

## Your job

1. **Write the GENERIC gate first, and let it find the work.** A gate named at a table you already know about catches only that table — which is exactly how `c3bb84f9` shipped an incomplete sweep while believing it was thorough. Write it over **every resolved table's columns versus the executed DDL**, not over a list.

   Read `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php` first — a sibling lane just built a narrowly-scoped version of this and its docblock explains the trap. **Generalise it; do not duplicate it.**

2. **Run it and report the FULL set of divergences it finds**, not just the four above. If it finds more, that is the point of writing it generically, and each one is yours to assess.

3. **Classify each divergence before fixing it.** Not every mismatch is a defect:
   - a column the resolver emits and the DDL lacks → **real data loss**, fix the DDL;
   - a column the DDL declares and the resolver never emits → harmless extra, **say so and leave it**;
   - a type mismatch → assess which side is right, and justify it.

4. **Fix the real ones.** Match the convention the shipped tables already use. Precedent: `c3bb84f9` and `c99af7e0` both fixed the DDL, on the reasoning that the resolver has no wire-field concept and one `match` names a column for all scalar types.

5. **Adding columns to a shipped table is the risky part.** They must survive the MySQL dial gates — column count, index width, `NOT NULL` without a default on a table the engine writes partially. A previous lane declined to do this for exactly that reason. **Establish what the dial gates actually require before you add anything**, and give any new column a default where the engine may not always carry it — a `NOT NULL` column with no default makes a partial decomposer write fail the whole row, which is the failure mode this whole cycle has been about.

## Constraints

TDD and RED are mandatory: the gate must fail before your fixes and pass after. Never weaken an assertion or `markTestSkipped`; if a test encodes a wrong expectation, correct it and say why. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. **Note: `/tmp` hit inode exhaustion earlier today and produced 28 spurious failures — if you see mass "file does not exist", check `df -i /tmp` before believing any result.**

Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — cite recorded measurements and say that is what you did.

**A comment carrying an unmeasured number is a defect.** Re-resolve every `file:line` citation you write — one grep here today reported a `catch` at line 604 when it was at 639, and another reported `assertLessThanOrEqual` at 135 when it was at 154.

**Dial pins:** on-disk count is **36** and both pins are at **36** (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:174`, `assertLessThanOrEqual(36, …)` in `tests/Schema/ShipDialGoldenTest.php:180`). **Verify with `ls src/Laravel/Migrations/*.php | wc -l` at commit time** — another lane may land one while you work. You are editing existing migrations IN PLACE, so you should add **zero** migrations and move **neither** pin. If you find yourself needing a new migration, stop and report why.

**Regenerate, never hand-edit, the relation graph.** If you change any migration, run `php bin/generate-relation-graph.php` and commit its output **in the same commit** — a migration change shipped without it left a red gate here today.

**⚠️ HAZARDS, all hit for real here today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — run `git diff` after every edit and revert incidental churn; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit** — stage explicit paths, never `-A`, check `git status --short` immediately before committing; (c) a lane regenerated the relation graph **over another lane's working tree**, absorbing its changes — generate in a clean clone of HEAD plus only your own files if the worktree is dirty.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
timeout -k 5 300 php bin/scan-credentials.php
```
Exact counts from real output. **One known pre-existing failure:** `RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist` — another lane's tenant-FK retarget (`2026_10_04_000200`) drops and recreates that FK. Prove it is not yours before reporting it as pre-existing. Anything longer belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Files you own

`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`, `2026_09_14_200040_create_tf_stars_business_tables.php`, `2026_09_14_200050_*`, `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`, `docs/schema/mirror-relation-graph.md` (regenerate only), any Eloquent model whose `$casts` or fillable set names a column you add or rename, and the tests you add.

**Do NOT touch:** `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `tests/Mirror/RelationIntegrityTest.php` (another lane owns it RIGHT NOW), `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`, `src/Laravel/Migrations/2026_09_29_000100_*`. If your fix seems to need one of those, **stop and report why** instead of editing it.

## Commit

Separate commits for the gate and the fixes if genuinely separate concerns. Explicit paths, **never `git add -A`**. Repo style, body carrying measured evidence and the date.

## Return

1. The gate: what it asserts, over what set, and why it is generic rather than named.
2. **The FULL set of divergences it found**, classified — resolver-emits/DDL-lacks, DDL-declares/resolver-never-emits, type mismatch — with the command that produced each.
3. Which you fixed and which you deliberately left, with reasons.
4. Why `c3bb84f9`'s sweep missed `tf_todo_lists_title`, if you established it.
5. What the MySQL dial gates required, and what you gave each new column.
6. Confirmation the migration count is unchanged and no pin moved.
7. Exact gate counts.
8. Commit SHA(s) and every file changed.
9. Anything else false or risky, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by orienting myself in the codebase and reading the sibling lane's narrowly-scoped gate.

Now I'll write the generic gate.

Found it — I inverted the assertion (`assertNotSame` with a non-empty `$missing` **passes**). Fixing:

Now let me measure the end-to-end behaviour of all four tables against the current shipped DDL.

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
- Close the `MirrorTableResolver`/shipped-DDL column contract with a generic set-based gate over every write-reachable mirror table, classify all measured divergences, and fix verified data-loss defects in existing migrations.
- Work inline, preserve repository orchestration rules, regenerate the relation graph, run required gates, and commit explicit paths.

## Important Details
- Original constraints: do not delegate; zero new migrations; migration count must remain 36; do not move MySQL dial pins; edit existing migrations in place.
- `timeout -k <n> <secs> <cmd>` format is mandatory; exit 124 is a named failure. `/tmp` inode exhaustion previously caused spurious failures; check `df -i /tmp` for mass missing-file errors.
- Do not contact Telegram, read `.env`, run `artisan teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, or `teleframe:regenerate`.
- Never print credentials, hashes, passwords, or session values.
- Do not hand-edit generated schemas, method JSON, or skills. Regenerate relation graph with `php bin/generate-relation-graph.php` after migration changes and commit its output.
- Stage explicit paths only; never `git add -A`. Inspect `git diff` after every edit because tooling can churn imports/formatting.
- Original prohibited files include `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/MySqlDialPortabilityTest.php`, and `tests/Schema/ShipDialGoldenTest.php`.
- Later orchestration instructions require immediate registration in `docs/agent-registry.md`, reading `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` material, frequent beats, early commits, and no uncommitted ending. Registration has not yet been completed: the first attempted tool call only tailed the registry instead of appending a row.
- The 9 known migrations are empirically different from the original “all are data loss” claim:
  - `tf_saved_star_gifts_gift` and `tf_stars_transactions_stargift`: missing `availability_issued`, `host_id_type`, `host_id_id` produce unmapped clues but rows still land.
  - `tf_messages_replies`: resolver declares `recent_repliers_type`/`recent_repliers_id`, but the real decomposer row omitted them; the row still landed.
  - `tf_todo_lists_title` and `tf_todo_lists_list` are the measured dropped-row defect.
- Existing doctrine conflicts with blindly adding every resolver column: `tests/Mirror/UnmappedMirrorFieldIsAModellingGapTest.php` explicitly treats absent `availability_issued` as a legitimate modelling gap and asserts the row still lands. Adding the column would break that existing test.
- `MirrorFactWriter.php` intentionally strips DDL-absent resolver columns at the currently measured `src/Schema/Mirror/MirrorFactWriter.php:655-663`; clue string is line 661.
- The new gate initially had two serious false-green defects, both fixed: it compared DDL values rather than keys, and used `assertNotSame([], $missing)` instead of `assertSame([], $missing)`.
- Current generic gate RED result: `Tests: 4, Assertions: 200, Failures: 3`.
- Measured write-reachable set: 37 roots and 192 total tables. The original 401 count refers to the broader resolved graph, not the write-reachable depth-1 set.
- DDL-only set: 27 columns before fixes. Many are harmless/defaulted; bare `constructor` columns are populated by `MirrorFactDecomposer::BARE_DISCRIMINATOR_TABLES`, not by `$table->columns`.
- Type-family set: 50 mismatches, all child `id`/`link` key columns where resolver emits `BIGINT` and DDL emits `TEXT`/`VARCHAR`; likely due to coarse child-key typing. Resolver edits are prohibited.
- SQLite erases integer widths; generic type checking is family-level (`bool | int | text | float`).
- MySQL dial requirements found:
  - `MySQL-1101`: no bare `TEXT` default.
  - `MySQL-3780`: `account_id` must be `unsignedBigInteger`.
  - `MySQL-1059`: FK names ≤64 characters.
  - `MySQL-1170`: no `TEXT` column in a primary key.
  - Existing migration count pins remain 36.
- Likely minimal DDL corrections under current scope:
  - Rename `tf_todo_lists_title.title` to `text`.
  - Make unfillable `tf_todo_lists_list.title` nullable rather than fabricating a default; this choice still needs final verification against repo conventions.
- `c3bb84f9` missed the todo-list tables because `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php` claimed the parent key was synthetic/unfillable and deferred them. The new end-to-end probe supplied `todo_list_id`, produced both child rows, and measured two NOT NULL failures, falsifying that deferral reason for this contract.

## Work State
### Completed
- Read and understood the narrow sibling gate `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`.
- Verified the real write path is depth 1 via `src/Schema/Mirror/MirrorFactDecomposer.php:271-274`; shared catalog children with nonmatching `parentTf` are skipped.
- Added uncommitted generic gate:
  - `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`
  - It executes all migration files through `ShippedStoreSchema::capsuleFor()`.
  - It audits 37 roots plus 155 direct children = 192 unique write-reachable tables.
  - It checks resolver-emitted columns, DDL-only columns, and normalized SQL type families.
  - It pins 37 roots and 192 total tables to prevent vacuous passes.
- Fixed the new gate’s inverted existence assertion and associative-array key comparison.
- Measured 9 resolver-emitted/DDL-absent columns:
  - `tf_messages_replies.recent_repliers_type`
  - `tf_messages_replies.recent_repliers_id`
  - `tf_saved_star_gifts_gift.availability_issued`
  - `tf_saved_star_gifts_gift.host_id_type`
  - `tf_saved_star_gifts_gift.host_id_id`
  - `tf_stars_transactions_stargift.availability_issued`
  - `tf_stars_transactions_stargift.host_id_type`
  - `tf_stars_transactions_stargift.host_id_id`
  - `tf_todo_lists_title.text`
- Measured 27 DDL-only columns. Notable unfillable bare columns are:
  - `tf_todo_lists_title.title`
  - `tf_todo_lists_list.title`
- Measured 50 resolver/DDL type-family mismatches involving child `id`/`link` key columns.
- End-to-end current-DDL measurements:
  - Saved-gift child: 2 inserted, 3 unmapped, 0 FK/NULL clues.
  - Star-transaction stargift child: 3 inserted, 3 unmapped, 0 FK/NULL clues.
  - Message replies: 3 inserted, 0 unmapped, 0 FK/NULL clues.
  - Todo list: only parent placed; two child rows were declined with NOT NULL clues, proving real data loss.
- Confirmed bare constructor columns are intentionally populated by `MirrorFactDecomposer`, so DDL-only `constructor` entries are harmless rather than resolver gaps.
- Confirmed `UnmappedMirrorFieldIsAModellingGapTest.php` and `MirrorFactWriter.php:117-128` deliberately allow `availability_issued` to remain unmodelled while preserving the row.
- Temporary `tests/Schema/Mirror/DbgTest.php` was removed. Probe scripts remain only under `/tmp/tf-probe/`.

### Active
- The new generic gate is uncommitted and intentionally RED with three classification failures.
- Need convert the 27 DDL-only and 50 type-family outputs from hard failures into measured pinned sets with accurate comments, while keeping the 9-name existence gate load-bearing.
- Need decide and implement only the verified todo-list DDL corrections; avoid adding star-gift/replies columns unless overriding the explicit existing modelling-gap doctrine.
- Need update corresponding Eloquent models after column rename/nullability.
- Need regenerate the relation graph and run full gates.
- Need check repository status because no status was captured after the interrupted work.

### Blocked
- No technical blocker, but orchestration compliance is incomplete because no registry row was appended.
- The original prompt forbids editing `docs/agent-registry.md`; later repeated orchestration instructions explicitly require appending a registration row. The latest explicit instruction should be followed, and this conflict should be recorded in `.brain/decisions/`.
- A probe script `/tmp/tf-probe/measure2.php` had a parse error due to unmatched brackets; it was only exploratory and did not affect repository files.
- No commit has yet been made despite the later protocol requiring early commits.
- Current migration count and repository status after concurrent lanes have not been reverified.

## Next Move
1. First tool call after resume: append the required L1 registration row to `docs/agent-registry.md`, then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files; immediately run `git status --short`, `git diff`, and `ls src/Laravel/Migrations/*.php | wc -l`.
2. Preserve the measured RED evidence, pin/classify the 27 DDL-only and 50 type-family cases, fix only `tf_todo_lists_title.title` → `text` and the verified unfillable `tf_todo_lists_list.title` behavior, update models, regenerate the graph, run all required gates, and commit explicit paths.

## Relevant Files
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`: newly added generic RED gate; uncommitted.
- `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`: narrow sibling gate that motivated generalization; stale writer citation was identified but not yet fixed.
- `src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: owns `tf_todo_lists_title` and `tf_todo_lists_list`; likely only migration requiring column corrections.
- `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: owns `tf_messages_replies`; do not add columns without new evidence contradicting the modelling-gap doctrine.
- `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php`: owns both star-gift tables; current measured rows land despite three unmapped clues.
- `src/Teleframe/Mirror/Models/TfTodoListTitle.php`: currently fillable/property uses `title`; must change to `text` if migration is renamed.
- `src/Teleframe/Mirror/Models/TfTodoListList.php`: currently fillable/property includes unfillable `title`; update if title becomes nullable.
- `src/Teleframe/Mirror/Models/TfMessageReplies.php`: no added-column casts; useful only if final classification overturns the current measurement.
- `src/Teleframe/Mirror/Models/TfSavedStarGiftGift.php`: existing gift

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
- Write a GENERIC gate asserting every column `MirrorTableResolver` emits on a write-reachable table exists in the executed shipped DDL, run it to find the full divergence set, classify each, and fix the real data-loss ones (DDl-side, in place, no new migrations).
- Deliver: gate rationale, full classified divergence list, fixes/leaves with reasons, why `c3bb84f9` missed `tf_todo_lists_title`, dial-gate requirements, migration-count/pin confirmation, exact gate counts, commit SHA(s)+files, `file:line` risks.

## Important Details
- **Register FIRST (not yet done):** append one row to `docs/agent-registry.md` — `| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`. Parent waits 60s; beat with a cheap shell command each unit of work.
- TDD/RED mandatory: gate must fail before fixes, pass after. Never weaken assertions / `markTestSkipped`.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`.
- All commands: `timeout -k <n> <secs> <cmd>`; exit 124 = named failure, not retry. `/tmp` hit inode exhaustion → check `df -i /tmp` on mass "file does not exist".
- Never contact Telegram, read `.env`, run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Never print session value, `access_hash` VALUE, API hash, DB password.
- Unmeasured numbers in comments are defects; re-resolve every `file:line` citation.
- **Dial pins:** on-disk migrations must stay **36**; `CURATED_DIAL_COUNT` `tests/Schema/MySqlDialPortabilityTest.php:174`, `assertLessThanOrEqual(36, …)` `tests/Schema/ShipDialGoldenTest.php:180`. Editing in place → add zero migrations, move neither pin. Verify `ls src/Laravel/Migrations/*.php | wc -l` at commit time.
- **Dial anti-patterns (the actual requirements):** MySQL-1101 bare TEXT default (must be `DB::raw` or absent → cannot give a TEXT column `->default('')`), MySQL-3780 `account_id` must be `unsignedBigInteger`, MySQL-1059 FK name ≤64 chars, MySQL-1170 no TEXT in PRIMARY KEY. No column-count gate found.
- Regenerate relation graph after any migration change: `php bin/generate-relation-graph.php`, commit same commit.
- Hazards: `edit` tool re-sorts `use`/re-indents → `git diff` after every edit; never `git add -A` (staging explicit paths only); regenerate graph only in a clean tree.
- **Do NOT touch:** `docs/decisions.md`, `docs/agent-registry.md` *(except the mandated registration row)*, `docs/verbatim-goals.md`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `tests/Mirror/RelationIntegrityTest.php`, `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`, `src/Laravel/Migrations/2026_09_29_000100_*`.
- `docs/decisions.md:775` names `ScalarVectorChildColumnMatchesShippedDdlTest` → **class/file must NOT be renamed**.
- Known pre-existing failure to prove non-ownership: `RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist`.
- Gates: `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror`; `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`; `timeout -k 5 300 php bin/scan-credentials.php`. Longer → GitLab CI via `glab` with `GITLAB_HOST=gitlab.pubg-sell.ir`.

## Work State
### Completed
- **Gate written (uncommitted):** `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` — 4 tests: `test_no_write_reachable_table_lacks_a_column_the_resolver_emits`, `test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set`, `test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not`, `test_the_audited_reachable_set_is_the_one_the_write_path_walks`.
- **Current RED state (measured):** `Tests: 4, Assertions: 200, Failures: 3` — fail #1 (9 missing), #2 (27 DDL-only), #3 (50 type-family); pin test passes.
- Gate bugs found & fixed during development: (a) `in_array($column->name, $columns)` over `name=>type` map → changed to `array_keys(...)` (was a vacuous pass); (b) `assertNotSame([], $missing)` inverted → changed to `assertSame([], $missing)` (was vacuous; `assertNotSame` at line 160 now correct, `assertNotSame([], $files, …)` at line 322 is correct usage); (c) pins corrected 36→**37** catalog roots and 401→**192** write-reachable tables.
- **Measured set sizes:** catalog `tableNames()` = 37; write-reachable = 192 (37 roots + 155 synthesized children); full resolved graph = 401; shared skipped children = 5; executed DDL tables = 271; sqlite declared types seen: INTEGER 1200, TEXT 256, TINYINT(1) 450, VARCHAR 151, DOUBLE 4, DATETIME 17.
- **Full divergence set (9 resolver-emits/DDL-lacks):**
  `tf_messages_replies.recent_repliers_type`, `.recent_repliers_id`; `tf_saved_star_gifts_gift.availability_issued`, `.host_id_type`, `.host_id_id`; `tf_stars_transactions_stargift.availability_issued`, `.host_id_type`, `.host_id_id`; `tf_todo_lists_title.text`. (probe: `/tmp/tf-probe/probe5
