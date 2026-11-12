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

You are **lane E3-families**, **level L2**. WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel package, git worktree SHARED with ~11 other lanes editing right now).

## LEVEL CONTRACT (L2 — you owe exactly this, nothing more)
You owe ONE ranked family table over the unmodelled endpoint population. You must NOT fix anything, NOT re-plan, NOT widen scope, NOT spawn subagents.

## HARD CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>` — seconds BETWEEN `-k 5` and the command. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- **READ-ONLY.** Modify/create/delete NOTHING in the repo. Scratch PHP goes in `/tmp/codeg-acp/2838361-f0a3ad9f/opencode/`, requiring `/home/me/Documents/projects/teleframe/vendor/autoload.php`. `php -r '...'` is fine.
- Never read `.env`, never print credentials, never contact Telegram. No git write commands. Do NOT regenerate `docs/schema/endpoint-coverage.md`.
- Beat every ~60s: run `true` so your parent sees output.

## BACKGROUND
`src/Schema/Mirror/EndpointCoverage.php` classifies every `update*` constructor in the parsed layer-227 scheme into 4 kinds. Measurement says `unmodelled = 175` (the whole universe), `root-fact = 0`, `nested-source = 0`, `log-only = 0`. So the mirror models ZERO of the 175 update endpoints as their own rows — every one lands in the `tf_updates` fact log only.

`EndpointCoverage::classify(TlScheme, MirrorCatalog): EndpointCoverage` → `endpoints()` gives `list<array{ctor,kind,tables,reason}>`; `counts()` gives `array<string,int>`.

**Read `bin/generate-endpoint-coverage.php` FIRST — it is ground truth for how `$scheme` and `$catalog` are constructed.** Then mirror that exact construction in your own scratch script. `TlScheme` has NO `constructors()`; the flat ctor map is walked from `types()` → per-type `constructors()` (keyed by ctor name).

## YOUR TASK — enumerate the 175 `unmodelled` endpoints into MODELLABLE FAMILIES
For each of the 175, read its full constructor signature from the parsed scheme (ctor name + param list with types and names). Group into families. Use at least these, add more if the data calls for them: message-bearing, user-bearing, peer-bearing, dialog-bearing, permission/participant-bearing, poll/reaction-bearing, config/typing/read-mark, sticker/gif/media-set, phone-call, group-call, gift/star, encryption/secret-chat, scheduled/draft, web/settings, bot-*, channel-*, folder/dialog-filter/peer-settings.

**PER FAMILY report ALL of:**
1. family name
2. ctor COUNT (and they must sum to 175 — state the sum and reconcile any remainder explicitly; do not silently drop ctors)
3. the TL types appearing in its payloads (the union of param base types across the family, deduped)
4. the candidate `tf_*` table that COULD hold it — this is critical: read the ACTUAL mirror catalog (`src/Schema/schema/mirror-catalog.json` and/or the loaded `MirrorCatalog`) for the real `tf_*` table names and their declared row `ctors`. Map each family to a REAL existing table name where one plausibly fits. **If no existing table fits, say NEW TABLE and name the table you would create.** Do not invent a table name that doesn't exist without labelling it NEW.
5. **SMALL vs NEW** — the decision criterion: SMALL = the payload's row type is ALREADY a catalog entry's declared row type, so modelling the endpoint is a matter of adding the `update*` ctor name to an existing entry's `ctors` list (and/or declaring a nested source), with NO new table and NO new migration. NEW = a genuinely new table + migration + ingest wiring. Justify each verdict by pointing at the catalog evidence.
6. priority 1..N with a one-line why.

**CRITICAL METHODOLOGY RULE — honour it exactly:** Before you claim a payload type "is already a row type", you must verify the catalog actually declares it. Six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green. Grep the catalog / read the loaded object; do not assume.

**Second important cross-check:** the docblock of `EndpointCoverage` claims 8 constructors (`updates`, `updatesCombined`, `updatesTooLong`, `updateShort`, `updateShortMessage`, `updateShortChatMessage`, `updateShortSentMessage`, `updates.state`) are reachable ONLY as a nested field of a NON-update constructor (`payments.paymentResult.updates`, `messages.invitedUsers.updates`, `messages.peerDialogs.state`) and are declared nowhere in the catalog. Note `updates.state` is NOT a constructor name — check whether `updates.state` really appears in the classified set or whether that claim is a miscount, and report what you actually find. Give these 8 their own family if they are real.

## WHAT TO REPORT BACK (entire deliverable, ≤700 words)
- The ranked family table, compact, one row per family: `family | ctors | key payload TL types | candidate tf_* table (or NEW) | SMALL/NEW | priority`.
- The sum of ctor counts, explicitly reconciled to 175.
- For every family you marked SMALL, name the exact catalog entry + file path whose `ctors` list an implementer would append to.
- For every family you marked NEW, name the exact table you would add.
- Your reading of the 8-short-updates claim, with what you actually measured.
- The top 3 families by (blast radius × likelihood the endpoint fires in ordinary traffic × cheapness to model) — say which that is and why.

Report findings, not a request for instructions.
