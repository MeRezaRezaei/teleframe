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

You are lane `FIX-LMN`, **CHILD LEVEL L1** (parent `teleframe-L0`, an L0 orchestrator). You own ONE goal end to end. You must NOT expand into a neighbouring lane's files and you must NOT re-decide the goal. If something is ambiguous, decide the engineering detail yourself and RECORD it in `docs/decisions.md` — do not ask anyone. You may spawn L2 helpers (they may nest to L3) for read-only investigation; the single file in YOUR OWNERSHIP SECTION is yours alone and no child may write it.

THE PLAN: `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — read "Task 3" plus the "Global Constraints" block before starting.

**MANDATORY FIRST ACTION** (registration gate), before reading anything, before any research, before any thinking out loud: append ONE row to `docs/agent-registry.md` with agent id `FIX-LMN`, `L1`, rung `execute`, parent `teleframe-L0`, your assigned artifact (`tests/Ingest/Concerns/EndpointFixtures/GroupLmn.php`), your start time, and that timestamp. If you do not know your own session id, state it in your first message and continue anyway.

FILES YOU OWN (nobody else may write these):
- `tests/Ingest/Concerns/EndpointFixtures/GroupLmn.php` — exactly ONE file

NOTE: a previous session dispatched 9 fixture lanes and **EVERY ONE OF THEM PRODUCED NOTHING** — zero `Group*.php` files on disk. Only `Loader.php` survived. Do not assume any sibling fixture work exists.

**READ IN FULL BEFORE WRITING: `tests/Ingest/Concerns/EndpointFixtures/Loader.php`.** The contract is already published there and it is binding. It specifies: one `final class Group*.php` per file, class name = file basename, namespace `MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\EndpointFixtures`, exposing exactly two methods:
```php
public static function letters(): array;   // list<string>, UPPERCASE, non-empty
public static function payloads(): array;  // ctor name => decoded payload, shaped as the wire decodes it
```
Also read `tests/Ingest/Concerns/HasEndpointFixtures.php` for the consumer side.

YOUR GOAL: endpoint fixtures for the `update*` constructors whose index-6 letter is **L**, **M** or **N**.

**OWNERSHIP IS DERIVED BY A LETTER RULE, NEVER a transcribed list.** The letter is **THE CHARACTER AT INDEX 6** — the first character AFTER `update` — uppercased. It is total over the universe: `updates.state` and `updates.difference*` both yield `S`. **A first-letter rule does NOT work** — all 175 constructors begin with `update`.

WHERE THE TL ACTUALLY IS: **`schema/sources/TL_telegram_v227.tl` at the REPO ROOT** — NOT `src/Schema/schema/sources/`, which several previous lanes were incorrectly told and each had to self-correct.

Derive your ctor list:
```
timeout -k 5 60 grep -oE '^update[A-Za-z0-9_]*' schema/sources/TL_telegram_v227.tl | awk '{print toupper(substr($0,7,1))}' | sort | uniq -c
```
Then take the rows for letters `L`, `M`, `N`.

**THE SIZING TABLE BELOW IS UNRELIABLE — RE-DERIVE EVERY COUNT.** A previous dispatch produced counts that did not reconcile: `updateJumpToDate` / `updateLoginToken` do not exist in v227; `updateGroupCall*` is 7 not 6; `updateJoinChatWebViewDecision` matches `^updateJ`. Sizing only: `L` = 3, `M` = 8, `N` = 10. **Use yours, not this.**

PAYLOAD SHAPE CONVENTION — **a fixture built from a convenient shape proves nothing about the shape that actually arrives.** Match the wire exactly:
- `_` set on **EVERY** constructor node
- vectors as **lists**
- peers as **objects** (`peerChannel#channel_id`)
- set-flag booleans as **EXPLICIT** keys
Read the actual TL definition for each constructor you fixture so the payload matches what the decoder produces — do not invent a shape.

**SPECIFIC HAZARDS FOR YOUR LETTERS:**
- The `L` family (`updateLang*`, `updateLogin*`) — **do NOT invent constructors that do not exist.** `updateLoginToken` is NOT in v227; verify each name against the grep output rather than assuming a plausible Telegram API name.
- The `M` family carries long vectors (`updateMessageID`, `updateMessageIDMultiple`, `updateMove*`) — vectors must be **lists** of ints, and empty vectors must be present keys with empty values where the TL marks them non-optional.
- The `N` family (`updateNew*`) includes `updateNewMessage` and `updateNewChannelMessage` — these carry a full `Message` node, whose fields are the ones the SQLite insert lane actually writes. An inexact `Message` shape makes the insertability proof meaningless.

YOUR STEPS:
1. Write `GroupLmn.php` with `letters()` returning `['L','M','N']` and `payloads()` mapping each ctor to its decoded payload.
2. `timeout -k 5 30 php -l tests/Ingest/Concerns/EndpointFixtures/GroupLmn.php` — must be clean.
3. Confirm every ctor you provide has its index-6 letter in your own `letters()`. **Provided-but-not-owned is a HARD FAILURE** — the loader rejects it.
4. **VERIFY THROUGH THE REAL LOADER, not by eye.** Write a throwaway script under `/tmp` (never inside the repo) that requires the autoloader, calls the real `Loader`, and prints what it loaded. Confirm your group loads, your ctor count, and that no ctor of yours is a duplicate of another group's.
5. **NO CREDENTIALS. Synthetic values only.** Never a real session string, phone number, access hash, or API hash. Never read `.env`.
6. Ideally prove one of your fixtures actually INSERTS — the SQLite lane consumes these, and `updateNewMessage` is the single most important insertability proof in the whole project. `tests/Ingest/Concerns/HasEndpointFixtures.php` supplies `endpointFixtures()`, `classifiedEndpoints()`, `insertableEndpoints()`, `endpointFixtureAccount()`, `ENDPOINT_MESSAGE_ID`, `ENDPOINT_MESSAGE_TEXT`. If a cheap bounded check proves an insert, run it; if it needs the full `tests/Ingest` suite (which exceeded 1500s standalone) do NOT run it locally — say so in your report instead.

HARD RULES THAT BIND YOU:
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, seconds sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Long runs are NOT for your terminal. `tests/Ingest` alone exceeded 1500s. Minutes-long runs go to GitLab CI via `glab` (host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). Fire it and CONTINUE; never claim a pipeline green without having observed it.
- An external failure (429, dropped stream, provider timeout, quota) is NOT a stop condition. Retry the SAME call with the SAME arguments about every 10 seconds, indefinitely. Do not exit; do not declare a blocker.
- NEVER run `git commit`, `git add`, `git add -A`, `git push`, `git stash`, or any history-rewriting command. The worktree is SHARED with 18 sibling lanes. Commits belong to the integrator. Touch ONLY your one file — never another `Group*.php`, they are each owned by a different lane.
- Zero regex in `src/`. `tests/` MAY use regex.
- Never hand-write a constructor list into a fixture by transcribing it from a doc — derive it from the TL.
- Never `markTestSkipped` to reach green, never weaken an assertion.
- NEVER print a session value, an `access_hash` VALUE, an API hash, or a real DB password; never read `.env`.
- Operator-only, never from you: contacting Telegram, reading `.env`, `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.

REPORT BACK (this is what I collect): the file you created, which letters and exactly how many ctors you provided, the derivation command you used, confirmation it loads through the real `Loader`, and — importantly — **which of your owned ctors you did NOT fixture, named one by one. That gap is the remaining backlog and it must be reported, never hidden.** A green suite describing a mirror nobody built is worse than an honest backlog. **A report without a file on disk is not evidence.**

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
