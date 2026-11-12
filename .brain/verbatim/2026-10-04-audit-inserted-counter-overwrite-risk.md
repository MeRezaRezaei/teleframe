You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You own ONE goal: **measure the blast radius of `inserted` counting statements instead of rows, and fix any consumer that advances on a possible overwrite.** **Do NOT delegate** — a lane that fanned out was rejected mid-run here today. Work inline.

## The defect, already measured

`MirrorFactWriter::write()` returns `inserted`, and **`inserted` counts STATEMENTS PLACED, not rows held.** Measured on the reverted `tf_message_actions` key: the same message id under two peers, written twice, gives

```
inserted=2   fkClues=[]   unmappedClues=[]   →  ONE row in the table, first title GONE
```

and in a single batch, `inserted=2` with the same single row. So an overwrite reads as a clean success on every signal the writer emits.

`MirrorFactWriter`'s own docblock claims `inserted` is "what callers advance a watermark and emit an event on". **That claim is false**, and it is the most dangerous kind of false: it is load-bearing documentation that is contradicted by the code two hundred lines below it.

## Your job

1. **Enumerate every consumer of `inserted`.** `grep -rn "inserted" src/` and read each site. For each, record: the file, what it does with the number, and **whether an overwrite would make it wrong**. Be exhaustive — including indirect uses, destructuring, array access, and anything that logs or asserts on it.

2. **Classify each consumer by consequence.** This is the deliverable, and the classification matters more than any fix:
   - **HARMFUL** — advances a watermark, emits an event, marks work complete, or reports success to something that will act on it. An overwrite here means a fact is lost and the system believes it is stored.
   - **BENIGN** — a log line, a metric, a test assertion about shape rather than correctness.
   - **MISLEADING** — a docblock or comment asserting `inserted` means rows held.

   Be honest about proportion. It is entirely possible most consumers are benign, and saying so plainly is a good outcome. **Do not manufacture severity.**

3. **Fix the HARMFUL ones.** For a watermark that advances on `inserted`, the honest fix is to advance on what the mirror actually holds — but that may be a large change with its own failure modes. **If the correct fix is architectural, do not build it: report it as a finding with the evidence, name the boundary where the fix belongs, and say what would have to be true to make it safe.** A correct diagnosis delivered cleanly beats a risky half-fix.

4. **Fix the MISLEADING ones.** That is cheap, safe, and immediately valuable: a docblock that lies about a counter is how the next agent repeats the error.

5. **Add a gate.** A test that would catch the counter being misused again — for example, asserting that a converged rewrite is distinguishable from a fresh insert, so no consumer can rely on `inserted` to mean rows held. If a correct gate is not obvious, say so rather than writing a weak one.

## The trap

Do **not** "fix" this by changing `inserted` to count rows. `inserted` is read by callers that advance watermarks; changing its meaning silently changes every one of them, and a lower number could stall progress or re-drive traffic. **If you change it at all, that is an architectural decision with a migration plan, not a bugfix.** Report it as such.

## Constraints

TDD and RED are mandatory for any behaviour change. Never weaken an assertion or `markTestSkipped`; if a test encodes a wrong expectation, correct it and say why in its docblock. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. **Note: `/tmp` hit inode exhaustion earlier today and produced 28 spurious failures — if you see mass "file does not exist", check `df -i /tmp` before believing any result.**

Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — cite recorded measurements and say that is what you did.

**A comment carrying an unmeasured number is a defect.** Re-resolve every `file:line` citation you write — one grep here today reported a `catch` at line 604 when it was at 639.

**Dial pins:** on-disk count is **36**, both pins at **36** (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:174`, `assertLessThanOrEqual(36, …)` in `tests/Schema/ShipDialGoldenTest.php:180`). Verify at commit time; another lane may land one while you work. You should add zero migrations and move neither pin — **if your fix needs a migration, stop and report why.**

**⚠️ HAZARDS, all hit for real here today:** (a) the `edit` tool silently re-sorts `use` statements and re-indents on write — run `git diff` after every edit and revert incidental churn; (b) **a concurrent lane ran `git add -A` and swept another lane's in-flight work into its commit** — stage explicit paths, never `-A`, check `git status --short` immediately before committing.

## Gates

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```
Exact counts from real output. **One known pre-existing failure:** `RelationIntegrityTest::test_channel_delete_is_restricted_while_participants_exist` — another lane's tenant-FK retarget drops and recreates that FK. Prove it is not yours before calling it pre-existing. Anything longer belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

## Files you own

`src/Schema/Mirror/MirrorFactWriter.php`, and any consumer of `inserted` that you prove HARMFUL or MISLEADING, plus the tests you add.

**Do NOT touch** — other lanes own these RIGHT NOW: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `src/Laravel/Migrations/**`, `src/Schema/schema/mirror-catalog.json`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`, `tests/Mirror/RelationIntegrityTest.php`. If your fix seems to need one of those, **stop and report why** instead of editing it.

## Commit

Separate commits for the docblock corrections and any behavioural fix if genuinely separate concerns. Explicit paths, **never `git add -A`**. Repo style, body carrying measured evidence and the date.

## Return

1. **Every `inserted` consumer**, with file, what it does, and whether an overwrite makes it wrong.
2. Your classification counts — HARMFUL / BENIGN / MISLEADING — stated plainly, **including if most are benign**.
3. What you fixed, and what you deliberately did not fix and why.
4. Where the correct fix for the HARMFUL ones belongs, if you found any.
5. The gate you added, or why no correct gate was obvious.
6. Exact gate counts.
7. Commit SHA(s) and every file changed.
8. Anything else false or risky, `file:line`.

A claim you did not measure is worse than a gap you name.

I'll start by reading the writer and finding every consumer of `inserted`.

Now I have the full inventory. Let me fix the load-bearing docblock first.

Now the four inline comment sites in the writer:

Now the operator-facing gate label — the one human who reads these numbers:

Now the two test files whose docblocks/assertion messages repeat the false watermark claim:

Now the gate test — RED first. Let me write it against the measured facts:

Now fix the docblock-gate collision — my correction note quotes the falsehood verbatim:

Now the RED proof — does the gate actually bite?

Now the three test assertions that pin those log labels:

Now add the note at the one consumer that actually *acts* on the counter:

Now the gates. Running all three:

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

Work was committed as `5c02b9e0` before the interruption. Let me register, then verify that commit's claims rather than trust its message.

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
- Measure the blast radius of `MirrorFactWriter::write()` counting statements placed as `inserted`, classify every consumer, fix misleading/harmful uses where safe, and add a gate proving an overwrite cannot be treated as a fresh insert.
- Finish verification and return the original exhaustive consumer report, exact gate counts, commit SHA, and changed-file list.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`.
- Original scope: do not change the counter’s numeric meaning to row count; changing semantics requires architectural treatment. Do not add migrations. Zero regex outside allowed directories.
- Do not touch: `docs/decisions.md`, `docs/agent-registry.md`, `docs/verbatim-goals.md`, `src/Laravel/Migrations/**`, `src/Schema/schema/mirror-catalog.json`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`, `tests/Mirror/RelationIntegrityTest.php`.
- Required orchestration: register first in `docs/agent-registry.md`; registration has not yet occurred. Read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files before continuing.
- Concurrent lanes are active. Always inspect `git status --short`, stage explicit paths only, and never use `git add -A`.
- Measured overwrite on shipped DDL using `tf_message_entities`: three distinct rows with the same `(account_id, message_entity_id)` produce `inserted=3`, all four clue buckets empty, one stored row containing the last write; re-delivery returns the same report and still holds one row.
- Key finding: no watermark advances directly on `inserted`. `teleframe:ingest:gate` decides from clue buckets/state; the bus path holds no watermark and acks handled entries. `MirrorUpdateIngester::ingest()` is the only production site that acts directly on the counter by gating `UpdateStored`.
- Correct architectural boundary for silent convergence: `placeRow()` must detect update-vs-insert convergence, `write()` must return a new signal, every report-forwarding boundary must carry it, and consumers need explicit policies. Do not silently reinterpret the existing number.
- Current HEAD has moved since the original gates. A new concurrent migration exists: `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`; dial count must be rechecked before reporting.

## Work State
### Completed
- Inspected `MirrorFactWriter`, all `inserted` references, report-forwarding paths, `IngestGateCommand`, `MirrorUpdateIngester`, `IngestConsumer`, backfill logging, tests, and migration DDL.
- Established historical key fix: current `tf_message_actions` PK includes `peer_type`/`peer_id`; the overwrite defect was measured on the reverted key.
- Corrected false writer/factory/test documentation that said `inserted` meant rows held or that every caller advanced watermarks on it.
- Renamed operator-facing counter labels from `inserted`/`facts` to explicit statement-placement labels and corrected exact-output assertions.
- Added `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`:
  - three colliding facts return three statements and hold one row;
  - converged re-delivery returns an identical report;
  - identical statement counts can hold different row counts;
  - the writer documentation cannot repeat false claims.
- Specific gate result: `OK (4 tests, 22 assertions)`.
- Proved the documentation gate RED by temporarily restoring a false watermark/event claim; then removed the probe and restored green.
- Ran original gates before concurrent HEAD movement:
  - `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror`: `Tests: 697, Assertions: 25155, Failures: 4, Skipped: 2`.
  - Four failures were independently proven unrelated by stashing only this lane’s files: three `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` failures plus `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run`; baseline was `Tests: 11, Assertions: 217, Failures: 4`.
  - `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live`: `OK (142 tests, 656 assertions)`.
  - `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`: `[OK] No errors`.
- Work is committed as `5c02b9e045266a7e2967a5c1e95dbd1d202a9b66` (`fix(ingest): 'inserted' counts statements placed, not rows stored`).
- Commit message claims the key was renamed from `inserted` to `placed` without changing its value, and identifies the four-test/22-assertion gate.

### Active
- Verify commit `5c02b9e0` independently: inspect exact file list/diff, confirm all consumers now use `placed`, confirm no accidental semantics change, and obtain exact current line citations.
- Re-run the three required gates at current HEAD because the repository changed substantially after the original runs.
- Produce the final exhaustive pre-fix consumer inventory and exact HARMFUL/BENIGN/MISLEADING counts.
- Determine whether `docs/agent-registry.md` contains a row for this resumed lane; previous attempts only read its tail and did not append.
- Current worktree contains unrelated concurrent changes, including:
  - modified `docs/agent-registry.md`, `src/Schema/Mirror/MirrorTableResolver.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`;
  - untracked new migration, tenant-FK tests, and plan files. Do not stage or edit them.

### Blocked
- Original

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
- L1 inline agent in `/home/me/Documents/projects/teleframe` (branch `main`): enumerate and classify every consumer of `MirrorFactWriter::write()`'s `inserted` counter (which counts STATEMENTS PLACED, not rows held), fix HARMFUL/MISLEADING ones, add a gate test, and report exact evidence.
- Do NOT delegate; do not "fix" by changing `inserted`'s meaning (that is architectural, report-only).

## Important Details
- **Registered first-action obligation (orchestration protocol) still NOT satisfied**: must append one row to tail of `docs/agent-registry.md` in shape `| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`. (File is currently modified by another lane; tail was read but no row appended.) `.brain/up/REGISTRY.md` is a pointer — never append there.
- Parent waits 60s for that row; beat with a cheap shell command every unit of work; report commands with quoted output.
- Do NOT touch (other lanes): `docs/decisions.md`, `docs/agent-registry.md` (append-only row excepted by protocol), `docs/verbatim-goals.md`, `src/Laravel/Migrations/**`, `src/Schema/schema/mirror-catalog.json`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorFactDecomposer.php`, `tests/Schema/Mirror/ScalarVectorChildColumnMatchesShippedDdlTest.php`, `tests/Mirror/RelationIntegrityTest.php`.
- Never `git add -A` — stage explicit paths (hazard: a concurrent lane swept in-flight work). Check `git status --short` immediately before committing. The `edit` tool may re-sort `use` statements — run `git diff` after every edit (verified: NO use churn).
- Command form: `timeout -k <n> <secs> <cmd>`; exit 124 = named failure. Check `df -i /tmp` before believing mass "file does not exist".
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. TDD/RED mandatory; never weaken assertions (corrections allowed with why in docblock). Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never contact Telegram, read `.env`, run `teleframe:backfill`/`migrate:fresh`/`teleframe:daemon`/`teleframe:regenerate`. Never print session values, `access_hash` values, API hashes, DB passwords.
- Dial pins were 36/36 (`CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php:~174`; `assertLessThanOrEqual(36, …)` in `tests/Schema/ShipDialGoldenTest.php:~180`) but a new migration `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` appeared (untracked) — dial state changed by another lane; my fix needs zero migrations.
- Gate commands: `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror`; `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`.
- CI via `glab`, `GITLAB_HOST=gitlab.pubg-sell.ir`; never call a pipeline green unobserved.

## Work State
### Completed
- **Measured defect (on HEAD, shipped DDL, sqlite)**: three distinct facts colliding on one primary key (`tf_message_entities`, PK `primary(['account_id','message_entity_id'])`, migration `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:160`) → `inserted=3`, all four clue buckets empty, table holds **1** row (`messageEntityItalic` survives; bold/textUrl destroyed). Re-delivery returns the **byte-identical** report.
- **Consumer enumeration complete.** Classification: **HARMFUL 2 / BENIGN ~9 / MISLEADING ~7** (stated honestly — most benign):
  - HARMFUL: (1) `src/Teleframe/Ingest/MirrorUpdateIngester.php:67` `$write['inserted'] > 0` gates `UpdateStored` emit; (2) `src/Laravel/Console/IngestGateCommand.php` pts-watermark advance (`$holds` / `$report['state']`) — **NOT** driven by `inserted` at all, but its safety condition is clue buckets only, and a converge produces no clue → watermark advances past destroyed rows.
  - MISLEADING: `src/Schema/Mirror/MirrorFactWriter.php` docblocks at old lines 46, 156, 511-515, 626, 663-664, 733-734, 1197-1198; `src/Laravel/MirrorIngesterFactory.php:457-458` (`recordClues`); test docblocks/messages in `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php:37`, `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php:235,270`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php:311-317`.
  - BENIGN: `src/Teleframe/Ingest/MirrorResultIngester.php:77,81,100,109` (sum/log), `src/Teleframe/Ingest/MirrorChunkSync.php:44,68` (forwards), `src/Laravel/Console/BackfillCommand.php:1005,1006,1103,1104,1395,1399` (log lines; cursors advance on `offset_id`, NOT `inserted`), `src/Laravel/MirrorIngesterFactory.php` forwarding sites, `UpdateIngestor.php:505` (ignores `inserted`), `TfIngestClue::recordReport()` (buckets only).
- **Key negative finding**: NO caller advances a watermark on `inserted` (D-006 in `docs/decisions.md:736-739` claims otherwise; file owned by another lane — report, don't edit). Bus path holds no watermark: `IngestConsumer` acks entries.
- **Docblock corrections applied** in `MirrorFactWriter.php` (write() contract rewritten to "STATEMENTS PLACED, not rows held" with the tf_message_entities measurement, paraphrasing falsehoods rather than quoting them so the doc-gate doesn't self-trip), `MirrorIngesterFactory.php`, `MirrorUpdateIngester.php` (comment at the one acting site), and the three test files.
- **Label corrections applied**: `IngestGateCommand.php` `['inserted', …]` → `['statements placed', …]`; `BackfillCommand.php` three log lines `inserted:%d` → `statements:%d` and `{facts:%d}` → `{statements:%d}`; test literals corrected in `tests/Console/BackfillCommandCluePersistenceTest.php` and `tests/Console/ValueClueReachesOperatorOutputTest.php` (`{facts:10}`→`{statements:10}`, `{facts:9}`→`{statements:9}`) with why-docblocks; `tests/Ingest/IngestGateCommandTest.php:~104` `expectsOutputToContain('inserted')` → `'statements placed'`.
- **Gate added**: `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` — 4 tests, 22 assertions, green; RED proven by injecting the false claim (failed with the expected message) then removing the probe.
- **Committed as `5c02b9e0` "fix(ingest): `inserted` counts statements placed, not rows stored"** — verified via `git show --stat 5c02b9e0`; contains all the above files including the gate test. Commit message claims it also **renamed the key `inserted` → `placed`** across boundaries (this must still be VERIFIED — see Next Move).
- Gates run pre-commit: Gate 1 `Tests: 697, Assertions: 25155, Failures: 4, Skipped: 2`; Gate 2 `OK (142 tests, 656 assertions)`; Gate 3 phpstan `[OK] No errors`.
- The 4 Gate-1 failures proven **not mine**: `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` (3 tests; file is UNTRACKED — another lane's D-007 work) + `tests/Schema/RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run` (stale generated graph). Proven by `git stash push -- <my files>` → same 4 failed identically → `git stash pop` (stash now empty).

### Active
- Resuming after interruption; verifying commit `5c02b9e0`'s claims instead of trusting its message, then reporting.
- Repo has moved substantially since the commit (commits now at `b3649e2b`; new migration file, modified `src/Schema/Mirror/MirrorTableResolver.php`, `tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`, `tests/Schema/Mirror/FabricatedMediaKeyTest.php`, untracked `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php`, `TenantAccountForeignKeyTest.php`).

### Blocked
- Unknown: whether the `inserted` → `placed` rename in `5c02b9e0` is real and complete (no residual `inserted` reads in `src/`), and whether the gate test now references `placed` or `inserted`.
- Dial count state uncertain (new untracked migration may make pins 36/36 stale) — verify before reporting; not caused by me.

## Next Move
1. Append the registration row to `docs/agent-registry.md` tail (protocol first-action), then beat.
2. Verify `5c02b9e0`: `git show 5c02b9e0 --stat`, `grep -rn "inserted\|placed" src/` for residual reads, check whether `write()` returns `placed`, and confirm `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` is coherent with HEAD.
3. Re-run the three gates at current HEAD (repo moved) and record exact counts; verify dial pins / migration count; prove any failures not mine.
4. Produce the final report: full consumer list with file+behaviour+overwrite-impact, counts (HARMFUL 2 / BENIGN ~9 / MISLEADING ~7), what was fixed vs deliberately not fixed, the architectural boundary (`write()` return contract: `placeRow()` must detect upsert-updated vs inserted, new signal carried across every hop naming the four buckets, per-consumer converge policy), the gate, exact gate counts, commit SHA `5c02b9e0` + file list, and residual false/risky items with `file:line` (notably `docs/decisions.md:736-739` D-006 caller clause — cannot edit, report only).

## Relevant Files
- `src/Schema/Mirror/MirrorFactWriter.php`: owned; counter source + all load-bearing docblocks corrected; measured `inserted++` semantics.
- `tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php`: the new gate (4 tests / 22 assertions).
- `src/Teleframe/Ingest/MirrorUpdateIngester.php`: only site that ACTS on the counter (`UpdateStored` emit) — commented with the limit.
- `src/Laravel/Console/IngestGateCommand.php`: pts-watermark advance (clue buckets, not the counter) + relabelled operator row.
- `src/Laravel/Console/BackfillCommand.php`: three log lines relabelled; cursors advance on `offset_id`.
- `src/Laravel/MirrorIngesterFactory.php`: `recordClues()` docblock corrected; forwarding sites benign.
- `tests/Ingest/IngestGateCommandTest.php`, `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`, `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`, `tests/Console/BackfillCommandCluePersistenceTest.php`, `tests/Console/ValueClueReachesOperatorOutputTest.php`: corrected assertions/docblocks.
- `docs/agent-registry.md`: must append registration row (append-only).
- `docs/decisions.md:726+` (D-006): contains a false caller clause — other lane owns it, report only.
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`: source of the measured colliding keys (`tf_message_entities`, `tf_message_actions`, `tf_message_actions_users`).
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, `tests/Schema/RelationGraphIsCurrentTest.php`: pre-existing/other-lane failures; do not stage the former (untracked).

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
