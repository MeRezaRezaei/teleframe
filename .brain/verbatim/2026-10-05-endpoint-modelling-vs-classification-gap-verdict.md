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

You are **lane E5-gap-verdict**, **level L2**. WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel package, git worktree SHARED with ~11 other lanes editing right now).

## LEVEL CONTRACT (L2 — you owe exactly this, nothing more)
You owe ONE adjudicated verdict on a single either/or, argued FROM EVIDENCE, plus the falsifier for each side. You must NOT fix anything, NOT re-plan, NOT widen scope, NOT spawn subagents. A source edit is not a verdict.

## HARD CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds BETWEEN `-k 5` and the command. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- **READ-ONLY.** Modify/create/delete NOTHING in the repo. Scratch PHP goes in `/tmp/codeg-acp/2838361-f0a3ad9f/opencode/`, requiring `/home/me/Documents/projects/teleframe/vendor/autoload.php`. `php -r '...'` is fine.
- Never read `.env`, never print credentials, never contact Telegram. No git write commands.
- Beat every ~60s: run `true` so your parent sees output.
- Long runs (a full test suite) belong in GitLab CI, NOT your terminal. You MAY run a SINGLE bounded targeted test file behind a timeout if that settles the question — quote its output. Do not run the whole suite.

## THE QUESTION
Is the project's endpoint state a **MODELLING GAP** or a **NAMING/CLASSIFICATION GAP**?

## THE TWO POSITIONS TO ARGUE (argue BOTH, then adjudicate — do not just pick one and defend it)

**Position A — MODELLING GAP.** The mirror genuinely does not model these 175 endpoints: no row is placed anywhere but `tf_updates`. `EveryCataloguedTableIsReachableTest` proves catalogued TABLES are reachable from payloads, but that is reachability of a table via SOME payload — it says nothing about whether the specific `update*` endpoints are modelled. So 175 endpoints lose their facts.

**Position B — CLASSIFICATION / NAMING GAP.** The catalog DOES model the payload types these updates carry — `message`, `peerUser`, `chat`, `dialog`, etc. are catalogued row types. The `root-fact = 0` / `unmodelled = 175` result is an artefact of classifying by the CONSTRUCTOR NAME (`update*`) rather than by the payload's TYPE. The data is largely already modelled; the coverage document's own vocabulary makes the project's real coverage look like zero.

These imply COMPLETELY different next work: A ⇒ write tables, migrations, ingest wiring, tests. B ⇒ fix the classification vocabulary (classify by payload type), and/or append the `update*` ctor names to existing catalog entries, and the coverage number moves without new tables.

## EVIDENCE TO GATHER (measure, do not argue from prose)
1. **Read** `src/Schema/Mirror/EndpointCoverage.php` in full. Understand EXACTLY what its 4 kinds mean and what each requires. Note it filters on `str_starts_with($ctor, 'update')` in three places.
2. **Measure what the catalog actually models.** From the LOADED `MirrorCatalog` (read `bin/generate-endpoint-coverage.php` first — it is ground truth for constructing the objects; `TlScheme` has NO `constructors()`, walk `types()` → per-type `constructors()`): how many `tf_*` tables, how many with non-empty `ctors`, and what those ctors actually are. **Are they payload types (`message`, `peerUser`, `chat`, `dialog`) rather than update types?** Quantify with counts and name examples.
3. **Read** `tests/Ingest/EveryCataloguedTableIsReachableTest.php` IN FULL. What EXACTLY does it assert? Does it prove that a specific `update*` endpoint is modelled, or only that each catalogued table is filled by SOME payload? Quote the assertions. **A test that was supposed to be RED and came back GREEN guards nothing** — so check carefully whether this test's fixtures are realistic `update*` constructors or hand-stamped objects that production never emits. This is the crux of the whole question.
4. **Read** `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` and `tests/Ingest/Concerns/HasEndpointFixtures.php` (+ `tests/Ingest/Concerns/EndpointFixtures/` if present). Are the fixtures REALISTIC update payloads, or do they hand-stamp fields production never writes? Note that other lanes are actively creating files under `tests/Ingest/Concerns/EndpointFixtures/` right now — read what exists, do not create anything.
5. **Grep for what actually WRITES mirror fields.** Before trusting that a payload type is genuinely placed as a row, find the WRITER: look at `src/Teleframe/Ingest/UpdateIngestor.php`, `src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorRelationPlan.php`. Note: these three are being edited by another lane RIGHT NOW — read only, never write, and if they change under you say so rather than trusting a stale read.
6. **Check whether `log-only` is even implemented.** In `EndpointCoverage`, is there ANY code path that ever assigns `KIND_LOG_ONLY`? If not, `log-only = 0` is structurally forced, not measured — report that, it is a real finding about the instrument's honesty.

## ADJUDICATION
Give a definitive verdict: **MODELLING GAP** or **CLASSIFICATION GAP** — or, if the evidence genuinely supports a precise split, state the split explicitly (e.g. "N endpoints are a true modelling gap because no table could hold their payload; the remaining M are classification/registration gap"). Precision is better than a forced binary, but DO commit to an answer.

Then state:
- **What the verdict IMPLIES for the next wave** (concrete: which files, which kind of work).
- **The FALSIFIER for your own verdict**: what observation would prove you wrong. Be honest — name the strongest counter-argument to your own position.

## WHAT TO REPORT BACK (entire deliverable, ≤600 words, evidence-first)
- VERDICT, one line, unambiguous.
- The measured numbers that drive it (table count, ctors-modelled count, payload-vs-update breakdown).
- What `EveryCataloguedTableIsReachableTest` ACTUALLY asserts, quoted — and whether its fixtures are realistic.
- The `log-only` finding.
- What it implies.
- Your falsifier and the strongest argument against you.

Report findings, not a request for instructions.

I'll start by registering, then beat.

Registered. Now reading the core instrument.

Now measuring the actual catalog contents.
