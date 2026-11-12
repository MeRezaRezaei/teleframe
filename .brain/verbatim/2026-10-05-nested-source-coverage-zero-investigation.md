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

You are **lane E2-crux**, **level L2**. WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel package, git worktree SHARED with ~11 other lanes editing right now).

## LEVEL CONTRACT (L2 — you owe exactly this, nothing more)
You owe ONE definitive answer to a single question, backed by evidence. You must NOT fix it, NOT widen scope, NOT re-plan, NOT spawn subagents. If you find a bug, REPORT it — do not repair it.

## HARD CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds go BETWEEN `-k 5` and the command. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- **READ-ONLY.** Modify/create/delete NOTHING in the repo. Scratch PHP goes in `/tmp/codeg-acp/2838361-f0a3ad9f/opencode/`, requiring `/home/me/Documents/projects/teleframe/vendor/autoload.php`. `php -r '...'` is fine.
- Never read `.env`, never print credentials, never contact Telegram. No git write commands.
- Beat every ~60s: run `true` so your parent sees output.

## THE ONE QUESTION YOU MUST ANSWER DEFINITIVELY
The generated `docs/schema/endpoint-coverage.md` reports `nested-source = 0`.

**Is `nested-source = 0` CORRECT (a true measurement of the catalog), or is it a BUG — specifically: does `MirrorCatalog::nestedSources()` fail to return the shape `EndpointCoverage` expects, silently emptying a whole classification bucket so the generated coverage document LIES?**

This distinction matters enormously, so do not hedge. Read the REAL method shapes of both classes and settle it by execution, not by reading prose.

## THE TWO CLASSES TO READ
- `src/Schema/Mirror/EndpointCoverage.php` — read `build()` (especially the nested-source derivation around lines 177–202, and the universe walk around lines 151–160). It iterates `$catalog->nestedSources()`, takes `$source->param->baseType()`, looks up `$scheme->types()[$carried]`, and takes `array_keys($carriedType->constructors())` filtered to names starting with `update`.
- `src/Schema/Mirror/MirrorCatalog.php` — read the REAL signatures of `nestedSources()` and `nestedSourcesFor()`. Also find `MirrorNestedSource` (its `describe()`, `tfName`, `parentTlType`, `field`, `param`, and `parentCtors()`).
- `src/Schema/Generator/Model/TlScheme.php` and `TlType.php` — confirm `types()` and `constructors()` really exist with the assumed shapes, and what `TlParam::baseType()` returns for a `Vector<X>` / bare `X` param.

## CLAIMS YOU MUST INDEPENDENTLY VERIFY OR REFUTE (a previous lane wrote these; they are claims, not evidence)
1. "`MirrorCatalog::nestedSources()` RETURNS `list<MirrorNestedSource>`, NOT `parentCtor => sources`."
2. "All 32 declared nested sources carry plain object types (`ChannelParticipant`, `BotInfo`, `MessageMedia`, …) — none carries an object whose constructors are `update*`."
3. "9 `update*` names appear in `mirror-catalog.json` and they are the PARENT constructors of nested-source declarations on the `Update` type (`updateChannelParticipant`, `updateDialogFilter`, `updateEncryption`, `updateNewQuickReply`, `updatePeerWallpaper`, `updatePhoneCall`, `updateQuickReplies`, `updateStory`, `updateTheme`)."
4. `EndpointCoverage` itself ALSO calls `$catalog->nestedSourcesFor($ctor)` at line ~242, and that method is used to build the richer `unmodelled` reason string. Verify `nestedSourcesFor()` really exists and returns what it claims — if it were missing the code would fatal, so confirm what it returns.

## WHAT TO DO
Write ONE scratch PHP script that, from the LOADED objects (construct `MirrorCatalog` and `TlScheme` the same way `bin/generate-endpoint-coverage.php` does — read that generator first, it is ground truth):
1. Dump EVERY declared nested source: its `tfName`, `parentTlType`, `field`, `$source->param->baseType()`, and `parentCtors()`. Print the full list — there should be ~32.
2. For EACH nested source, compute `baseType()`, look it up in the scheme, and print the ctor names it would carry, plus how many of those start with `update`. If ANY nested source carries `update*` ctors, then `nested-source = 0` is a BUG — say so loudly and name the source.
3. Count nested sources, count distinct `tfName` values filled, count distinct `parentTlType` values.
4. Independently enumerate, from the raw `src/Schema/schema/mirror-catalog.json`, every place an `update*` name occurs — as an entry `ctors` value AND as a nested-source `parentCtor`-ish field. Report the count of each. Confirm/refute claim 3's list of exactly 9 names.
5. **CRITICAL CHECK for a silent-emptying bug:** determine whether there EXISTS any TL type whose constructors include `update*` names AND which is plausibly the `baseType()` of a declared nested source param. Specifically: what is the base type of the params on the nested sources declared under the 9 `update*` PARENTS? If any of those params resolve to type `Update` or `Vector<Update>`, the nested-source bucket should NOT be 0. Report exactly what each of those 9 parents' nested-source params resolve to. This is the single most likely place a bug would hide.
6. Determine, definitively, whether `baseType()` could ever return something that `$scheme->types()` does NOT contain (which would hit the `continue` at ~line 191 and silently drop a nested source). Count how many nested sources are silently skipped by that `continue`. If any are skipped, THAT is a bug candidate — report which and why.

## WHAT TO REPORT BACK (entire deliverable, ≤500 words, evidence-first)
- **VERDICT, one line, unambiguous: `nested-source = 0` is CORRECT / is a BUG (with the exact mechanism).**
- The evidence: your nested-source dump (compact), the counts from step 3, what each of the 9 `update*` parents' params resolve to, and the number of nested sources silently skipped by the `continue` (step 6).
- Your verdict on each of claims 1–4: CONFIRMED or REFUTED, with the line/method you checked.
- If it is a BUG: name the exact file and line that must change and what it should do. Do not change it yourself.
- If it is CORRECT: state what evidence would have falsified it and why that evidence is absent.

Report findings, not a request for instructions.

I'll register first, then investigate.

Registered. Now reading the real code.

Now the scratch script.
