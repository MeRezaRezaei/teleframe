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

READ-ONLY AUDIT. You own ONE narrow question. You must NOT edit, create or delete ANY file inside /home/me/Documents/projects/teleframe — the worktree is SHARED and other agents are writing to it right now. Write your report ONLY to /tmp/b-audit/mirror-mysql.md. Keep it under 120 lines.

WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3 / Laravel package).

QUESTION: Does tests/Schema/Mirror/FabricatedMediaKeyTest.php (MODIFIED, 312 lines) still catch the defect it is named for, or was it weakened?

Start with `cd /home/me/Documents/projects/teleframe && timeout -k 5 20 git diff tests/Schema/Mirror/FabricatedMediaKeyTest.php`.

ALREADY ESTABLISHED — build on it, do not re-derive:
- Running it now is GREEN: `Tests: 6, Assertions: 21, Warnings: 1` for that file together with RejectedRowCostsOneRowTest.php.
- I independently re-measured the shipped schema by executing every migration: 42 migration files, 270 tables, exactly 6 tables carry a non-primary UNIQUE index (7 indexes): telegram_accounts (×2), telegram_apps, tf_backfill_cursors, tf_store_backup_runs, tg_update_routing, tl_user_bindings. 0 of those 6 appear in src/Schema/schema/mirror-catalog.json (36 tables). All 36 catalogued tables expose a discoverable primary key.
- I PROVED RejectedRowCostsOneRowTest can fail: I copied it byte-identical to /tmp, repointed only the migration glob at a directory of all 42 shipped migrations plus one synthetic migration that adds `unique(account_id,peer_id,id)` to the catalogued table `tf_messages`, and the gate went RED naming `tf_messages -> tf_messages_synthetic_second_unique(account_id,peer_id,id)`. So do NOT spend effort re-proving THAT gate — spend it on FabricatedMediaKeyTest.

YOUR QUESTIONS:
1. Quote every assertion in FabricatedMediaKeyTest with file:line. Does each check a concrete key/media VALUE that could only come from the payload, or only existence/row-count? A test named "FabricatedMediaKey" must fail if a media key is INVENTED rather than derived — decide whether it still would.
2. In the diff, was any assertion WEAKENED, or any test/case REMOVED? List every removed assertion.
3. Does the fixture's payload shape match how the MTProto wire actually DECODES media keys? Check at least 5 payload field names against src/Schema/schema/sources/TL_telegram_v227.tl and against how src/Schema/Mirror/MirrorFactWriter.php actually derives the media key (grep for where the key is BUILT). Rule to apply, stated in tests/Ingest/EveryCataloguedTableIsReachableTest.php: "a reachability probe built from a convenient shape proves nothing".
4. Any markTestSkipped reaching for green? Any missing control half (the same operation run where the constraint is absent)?
5. Does the test exercise PRODUCTION code (name the class and file:line it drives) or a test-local reimplementation of the logic?

ALSO, in one short paragraph only: read tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php (94 lines) and state which production class it exercises by file:line — or state that it exercises none, which is the headline finding. Do NOT run it and do NOT touch MySQL.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>` with seconds immediately after the flags. Never read .env. Never print a credential. Never contact Telegram. Never run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate. Do NOT run the full suite.

RETURN: write /tmp/b-audit/mirror-mysql.md and return a compact final message: verdict per file (CORRECT / VACUOUS / WEAK / DECORATIVE / REGRESSED), every finding as file:line, and the production class each test drives (or "none").

I'll register first, then audit.

Registered. Now the diff.

Diff is 24/4 and confined to the docblock. Now reading the full file to check every assertion.

Diff is docblock-only. Now verifying the fixture shape against the real wire + the real key-derivation path.

Path resolves to repo-root `schema/sources/`. Checking field names.

All fixture fields match the wire. Now the production path that builds the key.

Verifying fixture fidelity against the real decoder and the peer-type mapping.

Now the decisive test: does the key actually *derive* from the payload, or would a fabricated value pass? Falsifying from /tmp.

Mutation B is decisive: the key **tracks** the payload. Now checking whether `MirrorFactWriter` (the real key builder) is exercised, and what the reported warning is.
