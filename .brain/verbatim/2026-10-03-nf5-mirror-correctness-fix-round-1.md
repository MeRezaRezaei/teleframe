You are an IMPLEMENTER for FIX ROUND 1/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is `234b1c8b`, working tree CLEAN, full suite green (4002 tests / 44075 assertions / 16 skipped, exit 0; phpstan No errors; tests/Pg OK).

The task's DELIVERABLE was met — `tests/Store/MessagePeerScopedPrimaryKeyTest.php` is green at 7 tests / 156 assertions (from Tests:7 Assertions:12 Errors:1 Failures:2) — but the review found three Critical correctness defects INSIDE the delivered phases, all found by reading the code rather than trusting the report. Fix all of them, plus the Importants and the pulled-in Minors.

Read the report for context: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md

## Critical

**C1 — `src/Teleframe/Ingest/SafeDelete.php:190-194`: `tf_messages_media` is deleted TWICE, the first time on the wrong columns.**
It is in `MESSAGE_CHILD_TABLES` (`:75`), so line 191 applies the MESSAGE's peer to the media table's OWN payload-peer columns (`peer_type`/`peer_id`, which are `->default(0)` and belong to a peer inside the `MessageMedia` union), then line 194 deletes it again correctly on `message_peer_*`. So a peer-scoped delete of message 5 in dialog X ALSO deletes message 5's media rows in every OTHER dialog whose media payload happens to carry that peer — precisely the cross-dialog damage the comment at `:141-155` says it prevents. The comment at `:187-189` ("the child tables are keyed by the SAME peer-scoped key as the parents") is FALSE for this one table.
Fix: remove `'tf_messages_media'` from `MESSAGE_CHILD_TABLES` (line 194 already covers it), or `continue` past it. Then correct the `:187-189` comment so it is true. Add a test: seed message 5 in dialog X AND in dialog Y, where Y's media payload carries X's peer; delete message 5 from X; assert Y's media row SURVIVES.

**C2 — `src/Teleframe/Mirror/Models/TfMessageMedia.php:81-84`: `message()` joins on the wrong peer columns, and a test pins the wrong answer.**
`message()` calls `pinPeerScopeBelongsTo()`, pinning `peer_type`/`peer_id` — on this table those are the media's PAYLOAD peer, not the enclosing message's scope. The FK declares `message_peer_type`/`message_peer_id` (`2026_09_14_299999:81-85`), and `TfMessage::media()` correctly uses the prefixed pair. So `$media->message` resolves to nothing for any real media row (payload peer defaults to 0).
Worse: `tests/Mirror/RelationIntegrityTest.php:216-220` asserts `pinnedLegs === ['peer_type','peer_id']` for BOTH `TfMessageMedia` AND `TfMessageEntity`, green-lighting the defect, while its own comment at `:227-231` states the media legs are the prefixed pair.
Fix: give the media model the correct prefixed-pair belongsTo (a `pinMessagePeerScopeBelongsTo()` or inline `message_peer_*` wheres), make the test's expected legs PER-CHILD (`TfMessageMedia => ['message_peer_type','message_peer_id']`, `TfMessageEntity => ['peer_type','peer_id']`) instead of one shared constant, and add a test that actually RESOLVES `$media->message` against a seeded row. A test that asserts a constant instead of resolving the relation is what let this through.

**C3 — `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:126-130`: the comment describes an index that no longer exists.**
The previous commit DELETED `$table->index(['account_id','id'], 'tf_message_search_message_idx')` and never re-added it — zero occurrences of the name repo-wide — yet the comment still says "this second index is load-bearing and is kept" and "it is WIDENED rather than left narrow". Consequence beyond the false comment: `index()`/`forget()` delete on `WHERE account_id AND peer_type AND peer_id AND id` with NO supporting index — a full scan of the largest derived table on every message write and every delete.
Fix: re-add `$table->index(['account_id','peer_type','peer_id','id'], 'tf_message_search_message_idx')` after the comment. This is a DDL edit to an existing migration, not a new file, so both dial pins stay 34.

## Important

**I1 — `src/Schema/Mirror/MirrorTableResolver.php:405-406` carries a wrong measurement.** It says "`MirrorFactWriter` classifies 1264 as a VALUE fault and turns it into a `valueClue`". That is FALSE: `MirrorFactWriter.php:284` is `VALUE_NOT_STORABLE_MYSQL_CODES = [1265, 1364, 1366, 1406]` and `:472` is `else { throw $e; }`, so a strict-mode `position` overflow RE-RAISES. The whole "the message row places, its 128th entity does not, symptom is one ledger line" narrative is wrong. Fix the sentence — do NOT add 1264 to the constant, that would be a separate deliberate change.

**I2 — three stacked docblocks introduced by the last commit, each orphaning the block above.** This is the exact re-parenting defect the implementer itself fixed in `RelationIntegrityTest` in its own §2d, then reintroduced in three places:
- `src/Schema/Mirror/MirrorTableResolver.php:413-421` — the whole "WHY `position` IS INTEGER AND NOT TINYINT" rationale is orphaned; `resolveVectorFromType()` keeps only the docblock below it.
- `tests/Schema/MirrorScopedKeyCorrectnessTest.php:213-214` — orphaned block carrying a stale `@return array{0: list<string>}` from a deleted data provider.
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:407-414` — orphaned FIXTURE CORRECTION block; `mirrorTheMessage()` keeps only the peer docblock.
Fix: merge each pair into one block.

**I3 — stale key-shape comments the commit did not update.**
- `src/Teleframe/Mirror/Models/TfMessageSearch.php:13-14` ("joins … by `(account_id, id)`"), `:16` ("upserts `(account_id, token, id)`"), `:23-26` ("KEY: the DDL primary key is COMPOSITE `(account_id, token, id)` … with a secondary `(account_id, id)` index for the `forget()` path") — the PK is now `(account_id, token, peer_type, peer_id, id)` and, after your C3 fix, there IS a peer-scoped secondary index. Say what is true.
- `src/Teleframe/Ingest/MessageSearchIndexer.php:42` — "tf_message_search is `(account_id, id, token)` rows".
- `src/Teleframe/Ingest/UpdateIngestor.php:646-647` — the purge "is scoped to `tf_messages*` and `tf_message_search`, keyed `(account_id, id)`".

**I4 — report accuracy.** Your report's §7 claims to enumerate every deviation but omits an ASSERTION INVERSION in `tests/Ingest/MirrorIngesterSeamTest.php:209-232`: it previously asserted the row **stores** at 0/0 and now asserts it does **not** store. The inversion is defensible and in the loud direction (it follows from `peerFlagColumns()` now flagging `peer_id`, so an unresolvable `inputPeerUser` emits a clue instead of inventing a peer), but it changes an existing assertion's MEANING and belongs in the list. Add it, with the reason.

## Minors, pulled in — same rule applied twice already this session

- **M1 — TL citation off by three.** `api_full.tl:121` is `message#7600b9d3`; `:122` is `messageService#7a800e0a`. (`:73-75` for `Peer` is CORRECT.) Wrong at `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php:36`, `tests/Schema/MirrorScopedKeyCorrectnessTest.php:82`, and report §3/§6. The gate itself is unaffected because `MirrorScopedKeyDeclarationTest`'s TL reader matches by NAME — only the citation is wrong.
- **M2 — `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:507`** still `updateOrInsert`s on `['account_id','id']` while every table it seeds is keyed `(account_id, peer_type, peer_id, id, …)`. Harmless with one peer per fixture, but this is the write-key/PK mismatch Phase B of this very task exists to kill; a second seeded peer would silently update the wrong row.
- **M3 — `src/Schema/Mirror/MirrorTableResolver.php:~880`** cites `TL_telegram_v227.tl:73-75`, a path that does not exist in this repo (the file is `src/Schema/schema/sources/api_full.tl`). Your own report flags this exact hazard re `SchemaArtifacts.php:34` and then cites the missing file.
- **M4 — `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php:7`** imports `Illuminate\Database\Eloquent\Model`, never used.
- **M5 — `tests/Schema/MirrorScopedKeyCorrectnessTest.php:52,120`** cite "3,983 tests"; the suite is 4,002. A number that drifts the moment anything is added is worse than no number — prefer a formulation that does not rot, or state the basis and the date.

## NOT in scope — parked with a ruling, do not "fix" these

- `MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0 against NOT NULL columns: the docblock discloses it and every in-repo caller passes the pair. Tightening a public default is a signature decision beyond this task's mandate.
- The `80.98%` overwrite figure and "136 dialogs hold a message numbered 1" have no artifact in the tree — they came from the brief. Leave the attribution as-is rather than inventing a provenance for them.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex — C1/C2/I3/M4 all touch that tree.
- **Never weaken an assertion.** The C2 fix makes an assertion STRONGER (per-child legs, plus a relation that actually resolves). Keep it that way.
- **`ShippedStoreSchema` leaves SQLite's `PRAGMA foreign_keys` OFF.** Your new C1/C2 tests touch FK-declared tables — assert the pragma is on if you depend on enforcement.
- **Comment density with a CORRECT measurement is a REQUIREMENT**; I1/I3/M1/M3/M5 are all instances of it.
- Dial ratchet: both pins 34, 34 migration files. You edit an existing migration, so neither pin moves.
- Never print a session value, `access_hash`, or DB password.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `234b1c8b` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.
- Do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` — Task 3.1 owns it.

## Tests you must run and report

- `timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php` — must stay green
- your new C1 cross-dialog-survival test and C2 relation-resolution test — and prove each goes RED if you revert its fix
- `timeout -k 10 300 vendor/bin/phpunit tests/Mirror/RelationIntegrityTest.php tests/Ingest/DeleteUpdateRemovesTheMessageTest.php tests/Ingest/MirrorIngesterSeamTest.php tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php tests/Schema/MirrorScopedKeyCorrectnessTest.php`
- `timeout -k 10 1800 vendor/bin/phpunit` (the whole suite; ~4 min)
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`

APPEND a "Round 1 fix" section to the SAME report: per finding, what changed with file:line, the covering test, the command, its output. For C1 and C2, state explicitly how you proved the new test catches the regression.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 20 lines.

I'll start by reading the report and the relevant source files.

Now the MirrorTableResolver issues (I1, I2, M3):

Now the test files for I2, M2, M5:

Now I'll make the fixes. Starting with C1 (SafeDelete):

Now C2 — the media model's relation:

Now C3 — re-add the missing index:

Now I1, I2, M3 in `MirrorTableResolver`:

Now M3 — the missing-path TL citation at `:856`:

Now I3 — the stale key-shape comments:

Now the test-side fixes — M1, M5, I2, M2:

Now I2 in the schema test — merge the orphaned docblock pair:

Now I2 + M2 in `DeleteUpdateRemovesTheMessageTest`:

Now M2 — the `updateOrInsert` write key:

Now the C2 test in `RelationIntegrityTest` — per-child legs plus a relation that actually resolves:

The relation queries the PARENT, so the leg columns are the parent's — only the value source differs. Let me fix that precisely:

Now the test must assert the per-child **value source**, not a shared leg constant:

Now the `pinnedLegs` reader needs to return leg → bound value, plus a `shortLegs` helper:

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

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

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

Registered. Continuing from where I left off — the `pinnedLegs` reader fix:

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

Registered already (`task-2.2-round1-fixer`, L1). Resuming — the last edit landed; re-running the test:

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

Registered (`task-2.2-round1-fixer`, L1, L1 only — no sub-agents, no new work). Resuming at the `RelationIntegrityTest` verification:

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

Registered. Banking work as a commit first, then continuing verification:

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

Critical: my edited files are **not** in the modified list — and files I never touched **are**. Another agent is sharing this worktree. Checking:

This is the crux. Another agent (`task-2.2-impl`, or a parallel lane) has committed 5 new commits on top of `234b1c8b` while I was working, and my working-tree changes were absorbed/reverted in the process. My `pinMessagePeerScopeBelongsTo` appears only once (in the trait definition, not the media model call site), the SafeDelete `tf_messages_media` count changed, and the search index migration now shows 2 occurrences.

Let me assess precisely what survived and what's the current state of my fixes.

My fixes are intact but were **committed by a concurrent lane** (HEAD moved `234b1c8b` → `cda787a9`, 5 commits). Let me verify exactly what's in HEAD vs my remaining work:

My edits survived but were swept into a concurrent lane's commits. Let me establish the facts precisely before proceeding:

All my fixes are **committed in HEAD** and the working tree is clean for them. A concurrent lane absorbed my edits into its commits. My C1/C2/C3/I1/I2/I3/M1–M4 work is in place. Now I must verify the test suite state and finish the remaining work (the C1/C2 RED-proof tests I still need to complete and verify, plus the report). Let me confirm the test file states and run the RelationIntegrityTest.

Both new tests exist (the concurrent lane evidently completed them too, or carried mine forward). My edits are intact and the working tree is clean for my files. The concurrent lane has been doing the same Task 2.2 work in this shared worktree and committed my changes into its commits.

This is a coordination hazard I must report, but my immediate job is: verify everything is green, complete the RED-proof for C1/C2, append the report, and commit. Since my files are already committed by the concurrent lane, I'll finish verification and the report. Let me run the two key test files now.

Two failures. The C2 test returns null and the C2 legs assertion shows the model is NOT carrying `message_peer_type`. The `TfMessageMedia` model likely lacks those in `$fillable`/attributes, or the model construction isn't accepting them. The relation reads `$this->message_peer_type` but the attribute isn't populated. Let me check — actually the seeded model via `firstOrFail()` reads from DB so attributes exist. Let me debug directly.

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

Registered (`task-2.2-round1-fixer`, L1). Two C2 failures to fix. The seeded model isn't picking up `message_peer_*` — the `TfMessageMedia` model probably has `guarded = []` but the belongsTo's `where('tf_messages.peer_type', ...)` needs the value bound. Let me check whether the issue is the qualified column or the attribute read:

The trait code is right. The failure is that `$this->message_peer_type` on a `firstOrFail()`-loaded model is a **string** from SQLite, or the attribute is missing. But the second failure diff shows the LEGS assertion returned `['peer_type' => 9, 'peer_id' => 8888]` — meaning `$child->{$source}` where `$source = 'message_peer_type'` evaluated to null, and the test expected `-1001234567890`. So `$child->message_peer_type` is null on the `new TfMessageMedia([...])` constructed model.

The cause: `TfMessageMedia` has `protected $guarded = []` (fillable) — that's fine. But the model likely strips unknown attributes, or `message_peer_type` isn't in the model's `$fillable`/casts. It's `$guarded = []` so mass assignment should work. Unless... `AccountScoped` trait or `TfChildModel` intercepts. Let me look at the actual test lines 320-350 and check the model construction works.

Actually — the test at line 345 is the LEGS assertion. Let me look at what's around it to see if my test setup for the model instance is the issue.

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
- FIX ROUND 1/5 on Task 2.2 (NF5 mirror-correctness) in `/home/me/Documents/projects/teleframe`: fix 3 Critical defects (C1, C2, C3), 4 Importants (I1–I4), and 5 pulled-in Minors (M1–M5) in the delivered phases, append a "Round 1 fix" section to the task report, and return only status/commit-sha/test-summary/per-finding lines under 20 words-per-line constraints (original head: "RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 20 lines.")

## Important Details
- Original baseline: HEAD `234b1c8b`, tree clean, suite green (4002 tests / 44075 assertions / 16 skipped). HEAD has since moved to `cda787a9` — a concurrent lane (`task-2.2-impl`, also registered in `docs/agent-registry.md`) shares this worktree and **absorbed my uncommitted edits into its commits** (commits `e8ed1875`, `65825ece`, `2fb2d3da`, `73e56eff`, `b610ddf9`, etc.). Verified: `git diff HEAD` empty for my files; my text is in HEAD.
- Constraints: zero regex in `src/Teleframe/**`; never weaken assertions; `ShippedStoreSchema` leaves `PRAGMA foreign_keys` OFF (assert pragma if depending on FK); dial pins both 34 (C3 is an edit to an existing migration, not a new file); `timeout -k 5 <secs> <cmd>` order (seconds immediately after flags); stage explicit paths, never `git add -A`; no amend; no Telegram/.env/artisan backfill/migrate:fresh; do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (Task 3.1); no subagents; never print session values/access_hash/DB passwords.
- Not in scope (do NOT "fix"): `MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0; the 80.98% / "136 dialogs" figures' attribution.
- Required test commands: `timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php`; the 5-file group (RelationIntegrityTest, DeleteUpdateRemovesTheMessageTest, MirrorIngesterSeamTest, MessagePeerHalfIsDerivedFromTheWireTest, MirrorScopedKeyCorrectnessTest); `timeout -k 10 1800 vendor/bin/phpunit`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`; `timeout -k 5 120 php bin/standalone-smoke.php`. C1/C2 new tests must be proven RED when the fix is reverted.
- Key C2 insight: a `belongsTo` constrains the PARENT (`tf_messages`), so leg COLUMNS are always the parent's `peer_type`/`peer_id` (written qualified `tf_messages.peer_type`); only the VALUE SOURCE differs per child — media reads `$this->message_peer_*`, entity reads `$this->peer_*`. Test asserts per-child value source, not shared leg-name constant, plus a relation that actually resolves.
- TL facts verified: `api_full.tl:121` = `message#7600b9d3`, `:122` = `messageService#7a800e0a`, `:120` = `messageEmpty`, `:73-75` = Peer union (correct). M1 citations fixed.
- Registered in `docs/agent-registry.md` as `task-2.2-round1-fixer` | L1.

## Work State
### Completed
- **C1** `src/Teleframe/Ingest/SafeDelete.php`: removed `'tf_messages_media'` from `MESSAGE_CHILD_TABLES`; rewrote const docblock ("IS DELIBERATELY NOT IN THIS LIST") and the loop comment; explicit prefixed-predicate delete at `:220` (`$scope(..., 'message_peer_type', 'message_peer_id')`). In HEAD.
- **C2** `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: added `pinMessagePeerScopeBelongsTo()` pinning qualified `tf_messages.peer_type`/`tf_messages.peer_id` with `$this->message_peer_*` values; added `@property` decls; removed unused `Model` import (**M4**). `TfMessageMedia.php`: `message()` now calls `pinMessagePeerScopeBelongsTo` (`:113`); added casts for `message_peer_*` + docblock. In HEAD.
- **C3** `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:149`: re-added `$table->index(['account_id','peer_type','peer_id','id'], 'tf_message_search_message_idx')` with expanded comment. In HEAD.
- **I1** `src/Schema/Mirror/MirrorTableResolver.php`: rewrote 1264 narrative — 1264 NOT in `VALUE_NOT_STORABLE_MYSQL_CODES` (`[1265,1364,1366,1406]`, `MirrorFactWriter.php:284`), re-raised via `else { throw $e; }` (`:472`); explicitly notes 1264 deliberately NOT added to constant.
- **I2** merged 3 orphaned stacked docblocks: `MirrorTableResolver.php` (position rationale into `resolveVectorFromType()` docblock), `tests/Schema/MirrorScopedKeyCorrectnessTest.php:~213` (dropped stale `@return array{0: list<string>}`), `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:407-414` (merged into `mirrorTheMessage()`).
- **I3** fixed stale key-shape comments in `src/Teleframe/Mirror/Models/TfMessageSearch.php` (PK now `(account_id, token, peer_type, peer_id, id)` + secondary `tf_message_search_message_idx`; added `@property peer_type/peer_id`), `MessageSearchIndexer.php:42`, `UpdateIngestor.php:646-647`.
- **M1** TL citations corrected: `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php` (`:124/:125` → `:121/:122`), `tests/Schema/MirrorScopedKeyCorrectnessTest.php` (`:124` → `:121`).
- **M2** `DeleteUpdateRemovesTheMessageTest.php`: `updateOrInsert` write key now includes `peer_type`/`peer_id` (+ `message_peer_*` when present) with rationale comment.
- **M3** `MirrorTableResolver.php:867`: `TL_telegram_v227.tl:73-75` → `src/Schema/schema/sources/api_full.tl:73-75`.
- **M5** removed/rot-proofed the two "3,983 tests" figures in `MirrorScopedKeyCorrectnessTest.php`.
- `RelationIntegrityTest.php`: replaced shared leg constant with `BELONGS_TO_PEER_SOURCE` per-child map (`TfMessageMedia => 'message_peer_type'`, `TfMessageEntity => 'peer_type'`); `pinnedLegs()` now returns leg → bound value with table-prefix normalization; added `shortLegs()`; converted media/entities/buttons assertions to `shortLegs()`; added new tests `test_the_media_relation_resolves_to_its_seeded_message` and (in DeleteUpdateRemovesTheMessageTest) `test_deleting_in_one_dialog_leaves_another_dialogs_media_row_alone` (`:325`).
- All my source/test edits verified present in HEAD (`git diff HEAD` empty for my files).

### Active
- Debugging 2 RED failures in `tests/Mirror/RelationIntegrityTest.php` (23 tests / 194 assertions, 2 failures):
  1. line ~345: media relation's bound legs are `['peer_type' => 9, 'peer_id' => 8888]` (payload peer) instead of the `message_peer_*` values — the relation is binding the WRONG values, suggesting the committed trait/model may not be my version, or the where-bindings read is capturing something unexpected.
  2. line ~440: `test_the_media_relation_resolves_to_its_seeded_message` — `$media->message` returns null.
- A probe script `/tmp/probe2.php` failed (wrong path for `AccountScoped.php`).

### Blocked
- Unknown whether HEAD's `ResolvesMessagePeerScope.php` contains my `pinMessagePeerScopeBelongsTo` body reading `$this->message_peer_type` (grep showed the symbol exists; must verify the actual `where()` calls and which attributes bind).
- Report append (`Round 1 fix` section in `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`) not yet written — includes I4 (assertion inversion in `tests/Ingest/MirrorIngesterSeamTest.php:209-232`) and C1/C2 RED-proof evidence.
- Required full-suite / phpstan / smoke runs not yet executed; final commit not yet made.

## Next Move
1. Verify HEAD trait/model content: `grep -n "message_peer_type\|peer_type" src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` — confirm `pinMessagePeerScopeBelongsTo` binds `$this->message_peer_type/$this->message_peer_id` to `tf_messages.peer_type/peer_id`; then re-run `timeout -k 10 300 vendor/bin/phpunit tests/Mirror/RelationIntegrityTest.php` and diagnose remaining binding/resolution failures (check `AccountScoped` global scope on `TfMessage` and `$where['value']` capture for raw wheres).
2. Prove C1 and C2 tests go RED on fix revert (re-add `'tf_messages_media'` to `MESSAGE_CHILD_TABLES` / swap media back to `pinPeerScopeBelongsTo`, capture output, restore), then run the 5-file group, full suite, phpstan, standalone-smoke; append the "Round 1 fix" report section (incl. I4), stage explicit paths only, commit on top of current HEAD.

## Relevant Files
- `src/Teleframe/Ingest/SafeDelete.php`: C1 fix (media removed from `MESSAGE_CHILD_TABLES`, prefixed delete `:220`)
- `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: C2 `pinMessagePeerScopeBelongsTo`, M4 import removal
- `src/Teleframe/Mirror/Models/TfMessageMedia.php`: C2 `message()` relation at `:113`
- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: C3 re-added index `:149`
- `src/Schema/Mirror/MirrorTableResolver.php`: I1 1264 narrative, I2 merged docblock, M3 TL path
- `tests/Mirror/RelationIntegrityTest.php`: C2 tests — currently 2 FAILING (lines ~345, ~440)
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php`: C1 test `test_deleting_in_one_dialog_leaves_another_dialogs_media_row_alone:325`, M2 write key, I2 docblock merge
- `tests/Schema/MirrorScopedKeyCorrectnessTest.php`, `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php`, `tests/Ingest/MirrorIngesterSeamTest.php`: M1/I2/I4
- `src/Teleframe/Mirror/Models/TfMessageSearch.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Teleframe/Ingest/UpdateIngestor.php`: I3
- `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`: pending "Round 1 fix" appendix
- `docs/agent-registry.md`: registration row `task-2.2-round1-fixer`

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- FIX ROUND 1/5 on Task 2.2 (NF5 mirror-correctness) in `/home/me/Documents/projects/teleframe`: fix 3 Critical defects (C1, C2, C3), 4 Importants (I1–I4), and 5 pulled-in Minors (M1–M5) in delivered phases; append a "Round 1 fix" section to the task report; return only status/commit-sha/test-summary/per-finding lines under 20 words-per-line, 20-line cap.

## Important Details
- Original baseline: HEAD `234b1c8b`, tree clean, suite green (4002 tests / 44075 assertions / 16 skipped). HEAD has since moved to `cda787a9` — a concurrent lane (`task-2.2-impl`, also in `docs/agent-registry.md`) shares this worktree and **absorbed my uncommitted edits into its commits** (`e8ed1875`, `65825ece`, `2fb2d3da`, `73e56eff`, `b610ddf9`, etc.). Verified `git diff HEAD` empty for my files; my text is in HEAD. Run was interrupted by a codeg restart and resumed.
- Constraints: zero regex in `src/Teleframe/**`; never weaken assertions; `ShippedStoreSchema` leaves `PRAGMA foreign_keys` OFF (assert pragma if depending on FK); dial pins both 34 (C3 is an edit to an existing migration, not a new file); `timeout -k 5 <secs> <cmd>` order (seconds immediately after flags); stage explicit paths, never `git add -A`; no amend; no Telegram/.env/artisan backfill/migrate:fresh; do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (Task 3.1); no subagents; never print session values/access_hash/DB passwords.
- Not in scope (do NOT "fix"): `MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0; the 80.98% / "136 dialogs" figures' attribution.
- Required test commands: `timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php`; the 5-file group (RelationIntegrityTest, DeleteUpdateRemovesTheMessageTest, MirrorIngesterSeamTest, MessagePeerHalfIsDerivedFromTheWireTest, MirrorScopedKeyCorrectnessTest); `timeout -k 10 1800 vendor/bin/phpunit`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`; `timeout -k 5 120 php bin/standalone-smoke.php`. C1/C2 new tests must be proven RED when fix reverted.
- Key C2 insight: a `belongsTo` constrains the PARENT (`tf_messages`), so leg COLUMNS are always the parent's `peer_type`/`peer_id` (qualified `tf_messages.peer_type`); only the VALUE SOURCE differs per child — media reads `$this->message_peer_*`, entity reads `$this->peer_*`. Test asserts per-child value source plus a relation that actually resolves.
- The trait code was re-verified in conversation: `pinMessagePeerScopeBelongsTo` at `ResolvesMessagePeerScope.php:~170` does `$relation->where('tf_messages.peer_type', $this->message_peer_type)` and `...peer_id', $this->message_peer_id)` — the trait body is correct; the failure lies elsewhere (binding capture or attribute read on the model instance).
- TL facts: `api_full.tl:121` = `message#7600b9d3`, `:122` = `messageService#7a800e0a`, `:120` = `messageEmpty`, `:73-75` = Peer union. M1 citations fixed.
- Registered in `docs/agent-registry.md` as `task-2.2-round1-fixer` | L1. Orchestration: register first, beat every ~60s, commit early, quote command output, no operator questions answerable by research.

## Work State
### Completed
- **C1** `src/Teleframe/Ingest/SafeDelete.php`: removed `'tf_messages_media'` from `MESSAGE_CHILD_TABLES`; rewrote const docblock and loop comment; explicit prefixed-predicate delete at `:220`. In HEAD.
- **C2** `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: `pinMessagePeerScopeBelongsTo()` (verified correct in conversation) pinning `tf_messages.peer_type/peer_id` to `$this->message_peer_*`; `@property` decls; removed unused `Model` import (**M4**). `TfMessageMedia.php`: `message()` uses new pin at `:113`; casts + docblock. In HEAD.
- **C3** `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:149`: re-added `tf_message_search_message_idx`. In HEAD.
- **I1** `src/Schema/Mirror/MirrorTableResolver.php`: 1264 not in `VALUE_NOT_STORABLE_MYSQL_CODES` (`[1265,1364,1366,1406]`, `MirrorFactWriter.php:284`), re-raised via `else { throw $e; }` (`:472`).
- **I2** merged 3 orphaned stacked docblocks: `MirrorTableResolver.php`, `tests/Schema/MirrorScopedKeyCorrectnessTest.php:~213`, `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:407-414`.
- **I3** stale key-shape comments fixed in `TfMessageSearch.php` (PK `(account_id, token, peer_type, peer_id, id)` + `tf_message_search_message_idx`; `@property peer_type/peer_id`), `MessageSearchIndexer.php:42`, `UpdateIngestor.php:646-647`.
- **M1** TL citations: `MessagePeerHalfIsDerivedFromTheWireTest.php` (`:124/:125` → `:121/:122`), `MirrorScopedKeyCorrectnessTest.php:124` → `:121`.
- **M2** `DeleteUpdateRemovesTheMessageTest.php`: `updateOrInsert` write key includes `peer_type`/`peer_id` (+ `message_peer_*` when present).
- **M3** `MirrorTableResolver.php:867`: `TL_telegram_v227.tl:73-75` → `src/Schema/schema/sources/api_full.tl:73-75`.
- **M5** removed/rot-proofed two "3,983 tests" figures in `MirrorScopedKeyCorrectnessTest.php`.
- `RelationIntegrityTest.php`: `BELONGS_TO_PEER_SOURCE` per-child map (`TfMessageMedia => 'message_peer_type'`, `TfMessageEntity => 'peer_type'`); `pinnedLegs()` returns leg → bound value with table-prefix normalization; `shortLegs()` added; new tests `test_the_media_relation_resolves_to_its_seeded_message` and `test_deleting_in_one_dialog_leaves_another_dialogs_media_row_alone` (`:325`).
- All my source/test edits verified present in HEAD.

### Active
- Debugging 2 RED failures in `tests/Mirror/RelationIntegrityTest.php` (23 tests / 194 assertions, 2 failures):
  1. line ~345: media relation's bound legs read `['peer_type' => 9, 'peer_id' => 8888]` (payload peer) instead of `message_peer_*` values — relation binding wrong values, or the where-binding capture in `pinnedLegs()` is reading something unexpected (e.g. raw-wheres `$where['value']` shape).
  2. line ~440: `test_the_media_relation_resolves_to_its_seeded_message` — `$media->message` returns null; suspicion that on a `new TfMessageMedia([...])` constructed model `message_peer_type` is null (mass assignment / casts / `AccountScoped` intercept), since `guarded = []`.
- Test body for the new resolve test confirmed: loops `[[1, 501558149], [3, -1001234567890]]` inserting `tf_messages` rows id=5, media payload peer stays 0 (`RelationIntegrityTest.php:413-425`).
- A probe script `/tmp/probe2.php` failed (wrong path for `AccountScoped.php`).

### Blocked
- Root cause of the 2 failures not yet identified (trait body verified correct; remaining suspects: binding-value capture in `pinnedLegs()`, attribute read on constructed model, `AccountScoped` global scope on `TfMessage`).
- Report append (`Round 1 fix` section in `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`) not yet written — includes I4 (assertion inversion in `tests/Ingest/MirrorIngesterSeamTest.php:209-232`) and C1/C2 RED-proof evidence.
- Required full-suite / phpstan / smoke runs not yet executed; final commit not yet made.

## Next Move
1. Diagnose the 2 failures: inspect `pinnedLegs()` binding capture (how raw `where` bindings are read — `$where['value']` vs `bindings` array) and confirm `message_peer_type/peer_id` are actually populated on the constructed/queried `TfMessageMedia` (check `$casts`, mass assignment, `AccountScoped`); re-run `timeout -k 10 300 vendor/bin/phpunit tests/Mirror/RelationIntegrityTest.php`.
2. Prove C1/C2 tests RED on fix revert (re-add `'tf_messages_media'` to `MESSAGE_CHILD_TABLES` / swap media back to `pinPeerScopeBelongsTo`, capture output, restore); run 5-file group, full suite (`timeout -k 10 1800 vendor/bin/phpunit`), phpstan, `php bin/standalone-smoke.php`; append "Round 1 fix" report section (incl. I4); stage explicit paths; commit on top of current HEAD.

## Relevant Files
- `src/Teleframe/Ingest/SafeDelete.php`: C1 fix (media removed from `MESSAGE_CHILD_TABLES`, prefixed delete `:220`)
- `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: C2 `pinMessagePeerScopeBelongsTo` (verified correct, ~`:170`), M4 import removal
- `src/Teleframe/Mirror/Models/TfMessageMedia.php`: C2 `message()` relation at `:113`; casts for `message_peer_*`
- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: C3 index `:149`
- `src/Schema/Mirror/MirrorTableResolver.php`: I1 1264 narrative, I2 docblock, M3 TL path
- `tests/Mirror/RelationIntegrityTest.php`: C2 tests — 2 FAILING (lines ~345, ~440); `BELONGS_TO_PEER_SOURCE`, `pinnedLegs()`, `shortLegs()`
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php`: C1 test `:325`, M2 write key, I2 docblock
- `tests/Schema/MirrorScopedKeyCorrectnessTest.php`, `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php`, `tests/Ingest/MirrorIngesterSeamTest.php`: M1/I2/I4
- `src/Teleframe/Mirror/Models/TfMessageSearch.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Teleframe/Ingest/UpdateIngestor.php`: I3
- `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`: pending "Round 1 fix" appendix
- `docs/agent-registry.md`: registration row `task-2.2-round1-fixer`

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- FIX ROUND 1/5 on Task 2.2 (NF5 mirror-correctness) in `/home/me/Documents/projects/teleframe`: fix 3 Critical defects (C1, C2, C3), 4 Importants (I1–I4), and 5 pulled-in Minors (M1–M5) in the delivered phases, append a "Round 1 fix" section to the task report, and return only status/commit-sha/test-summary/per-finding lines under 20 words-per-line constraints (original head: "RETURN ONLY: status, commit sha, one-line test summary, per-finding addressed/open. Under 20 lines.")

## Important Details
- Original baseline: HEAD `234b1c8b`, tree clean, suite green (4002 tests / 44075 assertions / 16 skipped). HEAD has since moved to `cda787a9` — a concurrent lane (`task-2.2-impl`, also registered in `docs/agent-registry.md`) shares this worktree and **absorbed my uncommitted edits into its commits** (commits `e8ed1875`, `65825ece`, `2fb2d3da`, `73e56eff`, `b610ddf9`, etc.). Verified: `git diff HEAD` empty for my files; my text is in HEAD.
- Constraints: zero regex in `src/Teleframe/**`; never weaken assertions; `ShippedStoreSchema` leaves `PRAGMA foreign_keys` OFF (assert pragma if depending on FK); dial pins both 34 (C3 is an edit to an existing migration, not a new file); `timeout -k 5 <secs> <cmd>` order (seconds immediately after flags); stage explicit paths, never `git add -A`; no amend; no Telegram/.env/artisan backfill/migrate:fresh; do NOT touch `src/Schema/Mirror/MirrorNestedSourceWalker.php` (Task 3.1); no subagents; never print session values/access_hash/DB passwords.
- Not in scope (do NOT "fix"): `MessageSearchIndexer::index()/forget()` defaulting `$peerType`/`$peerId` to 0; the 80.98% / "136 dialogs" figures' attribution.
- Required test commands: `timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php`; the 5-file group (RelationIntegrityTest, DeleteUpdateRemovesTheMessageTest, MirrorIngesterSeamTest, MessagePeerHalfIsDerivedFromTheWireTest, MirrorScopedKeyCorrectnessTest); `timeout -k 10 1800 vendor/bin/phpunit`; `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`; `timeout -k 5 120 php bin/standalone-smoke.php`. C1/C2 new tests must be proven RED when the fix is reverted.
- Key C2 insight: a `belongsTo` constrains the PARENT (`tf_messages`), so leg COLUMNS are always the parent's `peer_type`/`peer_id` (written qualified `tf_messages.peer_type`); only the VALUE SOURCE differs per child — media reads `$this->message_peer_*`, entity reads `$this->peer_*`. Test asserts per-child value source, not shared leg-name constant, plus a relation that actually resolves.
- TL facts verified: `api_full.tl:121` = `message#7600b9d3`, `:122` = `messageService#7a800e0a`, `:120` = `messageEmpty`, `:73-75` = Peer union (correct). M1 citations fixed.
- Registered in `docs/agent-registry.md` as `task-2.2-round1-fixer` | L1. Run was interrupted (codeg restart) and resumed mid-debug; registration/ledger already in place.

## Work State
### Completed
- **C1** `src/Teleframe/Ingest/SafeDelete.php`: removed `'tf_messages_media'` from `MESSAGE_CHILD_TABLES`; rewrote const docblock ("IS DELIBERATELY NOT IN THIS LIST") and the loop comment; explicit prefixed-predicate delete at `:220` (`$scope(..., 'message_peer_type', 'message_peer_id')`). In HEAD.
- **C2** `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: added `pinMessagePeerScopeBelongsTo()` pinning qualified `tf_messages.peer_type`/`tf_messages.peer_id` with `$this->message_peer_*` values; added `@property` decls; removed unused `Model` import (**M4**). `TfMessageMedia.php`: `message()` now calls `pinMessagePeerScopeBelongsTo` (`:113`); added casts for `message_peer_*` + docblock. In HEAD.
- **C3** `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:149`: re-added `$table->index(['account_id','peer_type','peer_id','id'], 'tf_message_search_message_idx')` with expanded comment. In HEAD.
- **I1** `src/Schema/Mirror/MirrorTableResolver.php`: rewrote 1264 narrative — 1264 NOT in `VALUE_NOT_STORABLE_MYSQL_CODES` (`[1265,1364,1366,1406]`, `MirrorFactWriter.php:284`), re-raised via `else { throw $e; }` (`:472`); explicitly notes 1264 deliberately NOT added to constant.
- **I2** merged 3 orphaned stacked docblocks: `MirrorTableResolver.php` (position rationale into `resolveVectorFromType()` docblock), `tests/Schema/MirrorScopedKeyCorrectnessTest.php:~213` (dropped stale `@return array{0: list<string>}`), `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:407-414` (merged into `mirrorTheMessage()`).
- **I3** fixed stale key-shape comments in `src/Teleframe/Mirror/Models/TfMessageSearch.php` (PK now `(account_id, token, peer_type, peer_id, id)` + secondary `tf_message_search_message_idx`; added `@property peer_type/peer_id`), `MessageSearchIndexer.php:42`, `UpdateIngestor.php:646-647`.
- **M1** TL citations corrected: `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php` (`:124/:125` → `:121/:122`), `tests/Schema/MirrorScopedKeyCorrectnessTest.php` (`:124` → `:121`).
- **M2** `DeleteUpdateRemovesTheMessageTest.php`: `updateOrInsert` write key now includes `peer_type`/`peer_id` (+ `message_peer_*` when present) with rationale comment.
- **M3** `MirrorTableResolver.php:867`: `TL_telegram_v227.tl:73-75` → `src/Schema/schema/sources/api_full.tl:73-75`.
- **M5** removed/rot-proofed the two "3,983 tests" figures in `MirrorScopedKeyCorrectnessTest.php`.
- `RelationIntegrityTest.php`: replaced shared leg constant with `BELONGS_TO_PEER_SOURCE` per-child map (`TfMessageMedia => 'message_peer_type'`, `TfMessageEntity => 'peer_type'`); `pinnedLegs()` now returns leg → bound value with table-prefix normalization; added `shortLegs()`; converted media/entities/buttons assertions to `shortLegs()`; added new tests `test_the_media_relation_resolves_to_its_seeded_message` and (in DeleteUpdateRemovesTheMessageTest) `test_deleting_in_one_dialog_leaves_another_dialogs_media_row_alone` (`:325`).
- All my source/test edits verified present in HEAD (`git diff HEAD` empty for my files).

### Active
- Debugging 2 RED failures in `tests/Mirror/RelationIntegrityTest.php` (23 tests / 194 assertions, 2 failures):
  1. line ~345: media relation's bound legs are `['peer_type' => 9, 'peer_id' => 8888]` (payload peer) instead of the `message_peer_*` values — the relation is binding the WRONG values; suspects: committed trait may not be my version, `AccountScoped` global scope on `TfMessage`, or where-bindings read capturing raw-where values incorrectly.
  2. line ~440: `test_the_media_relation_resolves_to_its_seeded_message` — `$media->message` returns null.
- A probe script `/tmp/probe2.php` failed (wrong path for `AccountScoped.php`).

### Blocked
- Unknown whether HEAD's `ResolvesMessagePeerScope.php` contains my `pinMessagePeerScopeBelongsTo` body reading `$this->message_peer_type` (grep showed the symbol exists; must verify the actual `where()` calls and which attributes bind).
- Report append (`Round 1 fix` section in `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`) not yet written — includes I4 (assertion inversion in `tests/Ingest/MirrorIngesterSeamTest.php:209-232`) and C1/C2 RED-proof evidence.
- Required full-suite / phpstan / smoke runs not yet executed; final commit not yet made.

## Next Move
1. Verify HEAD trait/model content: `grep -n "message_peer_type\|peer_type" src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` — confirm `pinMessagePeerScopeBelongsTo` binds `$this->message_peer_type/$this->message_peer_id` to `tf_messages.peer_type/peer_id`; then re-run `timeout -k 10 300 vendor/bin/phpunit tests/Mirror/RelationIntegrityTest.php` and diagnose remaining binding/resolution failures (check `AccountScoped` global scope on `TfMessage` and `$where['value']` capture for raw wheres).
2. Prove C1 and C2 tests go RED on fix revert (re-add `'tf_messages_media'` to `MESSAGE_CHILD_TABLES` / swap media back to `pinPeerScopeBelongsTo`, capture output, restore), then run the 5-file group, full suite, phpstan, standalone-smoke; append the "Round 1 fix" report section (incl. I4), stage explicit paths only, commit on top of current HEAD.

## Relevant Files
- `src/Teleframe/Ingest/SafeDelete.php`: C1 fix (media removed from `MESSAGE_CHILD_TABLES`, prefixed delete `:220`)
- `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php`: C2 `pinMessagePeerScopeBelongsTo`, M4 import removal — content verification pending
- `src/Teleframe/Mirror/Models/TfMessageMedia.php`: C2 `message()` relation at `:113`
- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: C3 re-added index `:149`
- `src/Schema/Mirror/MirrorTableResolver.php`: I1 1264 narrative, I2 merged docblock, M3 TL path
- `tests/Mirror/RelationIntegrityTest.php`: C2 tests — currently 2 FAILING (lines ~345, ~440)
- `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php`: C1 test `test_deleting_in_one_dialog_leaves_another_dialogs_media_row_alone:325`, M2 write key, I2 docblock merge
- `tests/Schema/MirrorScopedKeyCorrectnessTest.php`, `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php`, `tests/Ingest/MirrorIngesterSeamTest.php`: M1/I2/I4
- `src/Teleframe/Mirror/Models/TfMessageSearch.php`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Teleframe/Ingest/UpdateIngestor.php`: I3
- `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md`: pending "Round 1 fix" appendix
- `docs/agent-registry.md`: registration row `task-2.2-round1-fixer`

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
