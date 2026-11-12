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

LEVEL L3, repo /home/me/Documents/projects/teleframe. READ-ONLY — you own NO files, no commits, no pushes. Probes go in /tmp only. No live Telegram, no DB writes, never print .env.

**YOUR VERY FIRST TOOL CALL MUST BE THIS, before reading anything:**
`printf '| `%s` | L3 | verify Ddl/parsers | l2-truthfulness-audit | report only | %s | running |\n' "L3-ddl-r2" "$(date -Is)" >> /home/me/Documents/projects/teleframe/docs/agent-registry.md`
That one append is the ONLY repo file you may write. Then run one cheap command (`true`) every ~45s for the rest of your life — you were canceled last round for going 60s without output. Three prior lanes died that way.

Every command needs a timeout with the DURATION right after the flags: `timeout -k 5 60 php -l f.php`. Never `timeout -k 5 php -l f.php` (malformed).

AREA: every .php under /home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/, plus MirrorKeySpec.php, MirrorTable.php, MirrorTableEntry.php, MirrorTableResolver.php, MirrorCatalog.php in the same dir.

HUNT: this repo fixed 8 defects, ALL one class — a gate/scanner/resolver/DOC that was faithful to an INTERNAL CONVENTION and blind to the REAL input. Calibration example, already fixed, DO NOT report: scan-credentials.php's ALPHABET lacked `-`/`_` so url-safe base64 (the real shape of a Telegram StringSession) was invisible and the scanner said CLEAN. Your question: which SQL/DSL constructs here understand only ONE spelling? Things like only `foreign([...],'name')` not `foreign(...)`; only `decimal(10,2)`; only lowercase keywords; only one quoting style; only `int unsigned` not `int(10) unsigned`. Also: fields DECLARED+COMPUTED and READ NOWHERE (prove with a grep that returns nothing); conditions that can never be true; catches that swallow.

PROVE each finding: quote `file:line`; name the SPECIFIC real input that fails; DEMONSTRATE with a /tmp PHP probe (bootstrap via vendor/autoload.php) and quote its ACTUAL output; state blast radius. Prefer 3-4 PROVEN findings over 15 suspicions. A clean negative is a real result — do not pad.

DELIVER INCREMENTALLY: state each proven finding in your notes the moment you have it, never hold to the end. Your final message leads with the worst finding, then up to 4 more, each with file:line, quoted defect, failing input, proof output, blast radius, marked MEASURED or INFERRED. Do not spawn further agents.

I'll register first, as instructed.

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

Now let me write the probe.

FINDING 1 PROVEN.

`title` (a string field) resolves to **BIGINT** — the destructive direction — and nothing at load or resolve time reports it. Let me prove the destructive consequence end-to-end: the value written for `title` on a real payload. Let me check `MirrorFactDecomposer`/`MirrorFactWriter` cast behavior — a string title into a BIGINT column. Actually the stronger, cheaper proof: the key case. `link`/`title` as base[0] → derived key `title_id`… Let me instead prove the DESTRUCTIVE one: a base[0] string key with an unrecognized shape → BIGINT key → collapse to 0.

Actually let's first check whether the load gate catches anything. `fromEntries` accepted. Also check `MirrorCatalog::load` on the REAL file to prove the gate set. Let me do the key-collapse probe.

FINDING 1b PROVEN end-to-end: `key:["link"]` on a string identity spelled `'text not null'` → BIGINT primary key, both distinct links cast to 0 → collapse onto one row. Load gate silent.

Now fix the probe script (my leftover line) and get Finding 2.

FINDING 2: `scalarValueColumn` matches `'bool'` lowercase and `'True'`, but the sibling `unionParams` at `MirrorTableResolver.php:649` matches `['Bool','True']` — i.e. the code itself proves `baseType()` returns `Bool` (capital), not `bool`. So `Vector<Bool>` / a scalar `bool` element resolves to TEXT. Let me PROVE what `baseType()` actually returns for a real scheme param, rather than assuming.

FINDING 2 CONFIRMED AND SHARPENED: the real scheme emits **`bool` ZERO times** and **`True` ZERO times**. `scalarValueColumn` handles `'bool'` and `'True'` — two spellings that never occur — and is **blind to the two spellings that DO occur**: `Bool` (39×) and `true` (831×). That's the calibration class exactly: a table of spellings that are faithful to an assumed vocabulary rather than the real input.

Note `True` and `true` are kind:'true' (831) and `Bool` is kind:'ref'. Let me verify the *effect*: does a `Bool`-typed param reached via the vector path or scalar path get mistyped? Note `scalarValueColumn` is only reached for scalar VECTORS (`Vector<int>` etc.). Count of Vector<Bool> is 0, and Vector<true> is 0 → so today unreachable via vectors. But `Vector<int128>`/`Vector<int256>` are also 0. So finding 2's *reach* on the shipped catalog is ZERO. Let me verify all scalar vector element types in the real scheme to know whether any real input reaches it.

So `scalarValueColumn` IS reached today: `Vector<int>` (37), `Vector<long>` (26), `Vector<string>` (20), `Vector<bytes>` (6), and presumably `Vector<double>`. All of those spellings ARE in the match list (`int`,`long`,`string`,`bytes`,`double`) — correct. `Vector<Bool>`/`Vector<True>` are 0, so the misspelled arms are dead code and the miss is unreachable *today* but live on the next bool-vector. That's an INFERRED-later finding, weaker than Finding 1. I'll keep it as a lower-priority item.

The stronger live one is `scalarShape()`/`shapeForParam` for kind `ref` with baseType `Bool`/`True`. But wait — those go through `foldColumn(..., 'BOOLEAN NOT NULL DEFAULT FALSE', ...)`, which is correct. So no mistype there.

Let me now hunt Finding 3: `MirrorColumn::$length` set by decomposer but read nowhere (only a test). And `hex` dropped in `MirrorKeySpec::childColumns()`. And the `isFactShape` / `FK→` unicode-only matching. Let me prove the unicode/spelling blindness of `FK→` and `1:N child` — the ASCII variants.

FINDING 3 PROVEN with a perfect control. ASCII `'FK->Photo'`: load gate silent, the FK handle becomes a **BIGINT column** on the parent, **0 children** — the referenced `Photo` union store is never created and the handle is an int-typed lie. Control (U+2192) gives 1 child. Now Finding 4: `length` read nowhere; and `hex` dropped by `childColumns()`. Let me probe `length`.

FINDING 4 PROVEN: `MirrorColumn::$length` is **produced** (`MirrorFieldDecomposer.php:81`) and **read nowhere except one test assertion** (`MirrorCoreCoverageTest.php:75`). No consumer — not the writer, not the DDL, not the resolver. And `hexLengthForBytes()` (line 70) is a **function whose two branches are identical** (`? 0 : 0`) and has **zero callers**. That's a condition that can never differ — a dead branch pair. Let me prove hex is dropped through childColumns, which is a real data effect.

FINDING 6 PROVEN: the banned-word gate lowercases (`strtolower`), the nullable gate directly above it does NOT — so `'INTEGER null'`, `'integer null'`, `'INTEGER NuLl'` all pass a gate whose sibling four lines down proves the right pattern. And this combines with Finding 1: `'integer null'` is not recognized by `scalarColumn` either → BIGINT. Let me prove that chain. FINDING 7 measured but CLEAN on the shipped catalog (0 duplicates) — so it's a latent gate gap, not a live defect; I'll mark it as such or fold it in.

Let me confirm the chain 6→1 and check the 8-alphabet lesson applied: does the shipped catalog + tests cover the lowercase shape at all?

Now the decisive measurement: does any **live** column/key on the real catalog take a wrong type? Let me cross-check every resolved key column and base column against the TL param that supplies it.

All 9 BigInt-default keys resolve to genuinely int-typed or context-supplied values — so that's a **clean negative** (the `keyType()` default happens to be right for every live entry), and I won't report it. The one worth checking: `tf_saved_star_gifts.id` comes from nested `StarGift.id` which is a `long` → BIGINT is correct there too. The MirrorKeySpec doc claims migration declares `string`; let me not chase the documented-different-owner case.

I have 4 strong proven findings. Let me do one final consolidation probe that demonstrates the combined blast radius of Finding 1 (shape blindness) against a REAL string-identity entry, using the real catalog's shape convention, and confirm the `EveryCataloguedTableIsReachableTest` doesn't already guard it.

I have enough proven material. Let me run a final probe locking the blast-radius number for Finding 1 — how many columns across the real catalog would flip if the parser recognized the `TEXT`/lowercase family (i.e. the surface a single catalog typo touches), and confirm the parser is the sole type authority. Then I'll write up.

Actually I have sufficient proof. Let me beat and finalize. Let me do one clean combined proof output for the report.

Audit complete. All probes in `/tmp/ddlprobe/` (no repo file written except my registry rows). Note: `src/Schema/Mirror/MirrorTableResolver.php` shows as ` M` — **not by me** (I am READ-ONLY; I only appended to `docs/agent-registry.md`). That is a sibling lane's in-flight work; line numbers below are quoted against the version I read.

---

# 1. WORST — `MirrorFieldDecomposer::scalarColumn()` recognizes 7 shape spellings and silently types every other legal MySQL spelling as `BIGINT`

**MEASURED + PROVEN.** `src/Schema/Mirror/MirrorFieldDecomposer.php:74-106` — `$shape === 'TEXT NOT NULL'` (exact), `str_starts_with($shape,'VARCHAR(')`, then `str_contains($shape,'DOUBLE'|'TINYINT'|'BOOLEAN'|'BIGINT'|'INTEGER')`. Every one is **case-sensitive**; the final `return` is `MirrorColumnType::BigInt`.

Failing input — the shape string is hand-authored JSON in `src/Schema/schema/mirror-catalog.json`, and MySQL accepts all of these:

```
  TEXT NOT NULL                    TEXT
  TEXT                             BIGINT   <== SILENT INT
  text not null                    BIGINT   <== SILENT INT
  LONGTEXT NOT NULL                BIGINT   <== SILENT INT
  VARCHAR(255) NOT NULL            TEXT
  varchar(255) NOT NULL            BIGINT   <== SILENT INT
  INTEGER NOT NULL                 INTEGER
  integer not null                 BIGINT   <== SILENT INT
  bool not null                    BIGINT   <== SILENT INT
  DOUBLE PRECISION NOT NULL        DOUBLE PRECISION
  double precision not null        BIGINT   <== SILENT INT
```

**The destructive direction, end-to-end** (`p2_key.php`) — an explicit `key` on a *string* identity whose base shape is spelled anything but the canonical one:

```
load gate: ACCEPTED (no exception)
keyColumns: link
link column SQL type: BIGINT
int cast: 'https://t.me/+AbCdEf11' -> 0   'https://t.me/+ZyXwVu22' -> 0
```

Two distinct links collapse onto one row — exactly the failure `MirrorKeySpec.php:30-36` documents as "the destructive direction". Non-key columns land the same way (`p1_shapes.php`): a base field `'text not null'` → `title BIGINT`.

**No gate fires.** The only two load-time gates on a shape string are `MirrorCatalog.php:477-487` (nullable ban, banned words) — neither rejects an unrecognized family. `fromEntries()` accepted it silently.

**Blast radius:** one catalog typo silently converts a text column or a text PRIMARY KEY into `BIGINT`. Data loss is silent and unrecoverable; `MirrorFactWriter` treats `1264` as fatal (`else { throw $e; }`) so strict MySQL loses the whole row, non-strict clamps to `0`. Every column of all 36 shipped entries is exposed to this.

---

# 2. `MirrorTableResolver::isFactShape()` / `MirrorFieldDecomposer::fromShape()` match one Unicode arrow byte — `FK->` yields zero children and a `BIGINT` handle column

**PROVEN with a control** (`p5_arrow.php`), `src/Schema/Mirror/MirrorTableResolver.php:351` and `src/Schema/Mirror/MirrorFieldDecomposer.php:29`:

```
load gate: ACCEPTED 'FK->Photo' (ASCII arrow) — no exception
parent columns: account_id=BIGINT  id=INTEGER  photo=BIGINT
children produced: 0

control (U+2192 'FK→Photo'):
  parent columns: account_id=BIGINT  id=INTEGER
  children produced: 1
    child tf_unicode_arrow_photo
```

Failing input: any catalog `FK→X` written as ASCII `FK->X` — from a copy through a normalizing editor, a JSON tool that escapes non-ASCII, or a typist. Both predicates miss it, so the shape falls through to `scalarColumn()` → a `BIGINT` handle column, and the whole referenced union store (`Photo`) is never created. Load gate silent. Exactly the calibration class: the predicate is faithful to one byte-sequence, not to the construct.

**Blast radius:** the target table never exists in the DDL graph → zero rows ever ingested for it; plus a wrong-typed column on the parent. Silent at every layer.

---

# 3. A `1:N child` / `FK→` field the scheme cannot find vanishes with no exception and no clue

**PROVEN** (`p9_vanish.php`), `src/Schema/Mirror/MirrorTableResolver.php:445-456` (`resolveVectorChild()` returns `null` when `findParam()` misses) and `:408-414` (`appendChild()` skips a null child):

```
  children[['replies_typo','1:N child']] -> 0 child table(s) produced
  children[['peer','1:N child']]        -> 0 child table(s) produced
  children[['entities','1:N child']]    -> 1 child table(s) produced   (control)
```

`MirrorCatalog` has **no gate** that a declared `1:N child` / `FK→` field exists in the TL scheme — unlike `keyFrom`, `key`, `scoped_by` and `sources`, which are all scheme-validated at load (`MirrorCatalog.php:157-256`, `:398-457`, `:645-700`). A one-character typo in a `children` field name produces a **door in a wall**: correct catalog, working write path, no table, no diagnostic. Same for an `FK→` target type absent from the scheme (`:434`).

**Blast radius:** a whole fact subtree silently absent. `EveryCataloguedTableIsReachableTest` cannot catch it — it walks *tables*, and this failure removes the table from existence rather than making it unreachable.

---

# 4. `scalarValueColumn()` matches `'bool'` and `'True'` — spellings the real scheme emits **zero** times — and is blind to the two it does emit

**MEASURED against the real scheme** (`p3_basetypes.php`, `p2_key.php`):

```
  bool     count=0 (ABSENT)
  Bool     count=39
  True     count=0 (ABSENT)
  true     count=831
  bytes    count=108
  Bytes    count=0 (ABSENT)
```

`src/Schema/Mirror/MirrorTableResolver.php:537-545` matches `'bool','True'`; its own sibling at `:649` matches `['Bool','True']` — the code proves to itself that `baseType()` returns `Bool`. Result:

```
  element bool   => BOOLEAN
  element Bool   => TEXT          <== the spelling that actually occurs
  element True   => BOOLEAN
  element true   => TEXT          <== the spelling that actually occurs (831x)
```

**Reach today: 0** — `Vector<Bool>` and `Vector<true>` occur 0 times, so this arm is currently dead code rather than live corruption. Reported because it is the same one-spelling class as #1 and it is armed for the next bool-vector: a boolean vector becomes a `TEXT` `value` column. Marked **INFERRED** (no failing input exists on the shipped catalog).

---

## Clean negatives — real results, not padding

- **`MirrorColumn::$length` is produced and read nowhere.** `MirrorFieldDecomposer.php:81` sets it; the only reader in the whole repo is `tests/Schema/Mirror/MirrorCoreCoverageTest.php:75`. Corroborated: all 43 shipped `constructor` columns are `string('constructor', 64)` = `VARCHAR(64)`, while `MirrorTableResolver.php:597,917` emit `MirrorColumnType::String` with length 0 — a width gap no gate can see, precisely because nothing reads `length`.
- **`hexLengthForBytes()` (`MirrorFieldDecomposer.php:70`) has two identical branches** (`? 0 : 0`) and **zero callers** repo-wide. A condition that can never differ.
- **`keyType()`'s `BigInt` default** (`MirrorTableResolver.php:776-800`) fires for 9 live key columns (`tf_bot_infos.id`, `tf_dialogs.peer_id`, `tf_saved_star_gifts.id`, …) — I checked each against `api_full.tl`: all resolve to genuinely int-typed or context-supplied values. Correct today.
- **Live scalar types vs the scheme**: cross-checked every scalar column of all 36 shipped entries against its TL param — **0 mismatches**. The shipped catalog's spellings are canonical and consistent; these are latent gate/parser gaps, not live corruption.

## Same defect, one layer down (outside my assigned files, flagged not reported)

`MirrorCatalog.php:479` — the nullable gate is `str_contains($shape, 'NULL')`, case-sensitive, while the banned-word gate **four lines below** (`:482-483`) wraps the same string in `strtolower()`. The only two gates on a shape string disagree about what a spelling is. PROVEN (`p7_gates.php`):

```
  INTEGER NULL   => REJECTED
  INTEGER null   => ACCEPTED
  integer null   => ACCEPTED
  INTEGER NuLl   => ACCEPTED
  JSONB/BLOB     => REJECTED   (both spellings)
```

This chains directly into #1: `'integer null'` passes the gate **and** resolves to `BIGINT` (verified). `MirrorFieldDecomposer.php` is not in my area, so #1 is reported at the resolver-entry level; the fix belongs in `scalarColumn()`.

**Probes:** `/tmp/ddlprobe/{p1_shapes,p2_key,p3_basetypes,p4_vectors,p5_arrow,p6_hex,p7_gates,p8_chain,p9_vanish,p10_live,final}.php`, all run with `timeout -k 5`.
