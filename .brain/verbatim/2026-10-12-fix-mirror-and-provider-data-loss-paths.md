Closing the LAST TWO PRODUCTION PATHS on a data-loss defect, in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~20 other agents. YOU OWN:
  src/Laravel/MirrorIngesterFactory.php
  src/Laravel/Providers/TeleframeServiceProvider.php
  src/Teleframe/Ingest/MirrorUpdateIngester.php
  (create tests/Ingest/*.php or tests/Schema/Mirror/*.php as needed)
Touch nothing else — NOT UpdateIngestor.php or IngestConsumer.php (just committed; read them, do not edit), NOT Backup/** (another lane owns those), NOT migrations.
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-200s); exit 124 is a named failure.

=== WHERE THINGS STAND ===
Commit 005e52fb fixed the data loss by allocating `seq = MAX(seq)+1` for seq-less updates — then 194a0c05 replaced that with a deterministic key derived from the REDIS FRAME IDENTITY, because a counter cannot tell "two different updates" from "the same update redelivered".

`UpdateIngestor::ingest()` takes an OPTIONAL `?string $frameId`. `IngestConsumer` supplies the entry id via `UpdateIngestor::withinFrame()`. When a frame id IS present, `frameKey()` derives a negative seq from `sha256("<accountId>:<frameId>")` and a re-delivery upserts correctly.

When NO frame id is supplied, `UpdateIngestor` falls back to:
    ['account_id' => $accountId, 'seq' => 0, 'position' => 0]
and `deleteUpdateChildren($key)` then PURGES the previous update's ~14 child tables.

=== THE TWO CALLERS STILL ON THAT PATH (verified by me) ===
1. `src/Laravel/MirrorIngesterFactory.php:153` and `:238` — the MIRROR path, `ingest($db, $accountId, $payload, ...)`. No frame id is passed.
2. `src/Laravel/Providers/TeleframeServiceProvider.php:333` — `$ingestor->ingest([...], $accountId)`, no frame id.

So on both, every update still lands on (0,0) and still purges its predecessor. This is the ORIGINAL defect, still live on these paths.

=== YOUR TASK ===
Give both paths a frame identity so they stop colliding.

Think about what the identity SHOULD be for each, rather than pasting the same string twice:

- The MIRROR path ingests a payload derived from a source mirror row. That row has a natural primary key / natural key. Deriving the frame id from THAT is the principled answer — it is stable across re-ingest of the same source row and distinct for different rows. Find what identifying information the mirror caller actually has available at those two call sites and use it.
- The PROVIDER path ingests a batch of messages built at :333. Find whether a stable identity is available; if the payload has none, SAY SO and choose the most defensible option, documenting the trade.

HARD CONSTRAINT: whatever you derive must be DETERMINISTIC — the same source re-ingested must map to the same key, or you will have traded data loss for unbounded duplication. Do not use time(), rand(), uniqid(), or a counter.

⚠️ IF A PATH GENUINELY CANNOT BE GIVEN A STABLE IDENTITY, do not invent a fake one and do not paper over it — report that path as still-open with your reasoning. A wrong identity is worse than a documented gap.

⚠️ `frameKey()` takes a `string $ctor` and its collision probe compares constructors. Check what your derived frame ids do to that probe's behaviour — a derived id that changes on every ingest would make the probe step down forever.

=== VERIFY (required) ===
1. `php -l` every file; `grep -c "preg_"` on each touched src file must be 0.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse <touched src files> --level=5 --no-progress` — clean.
3. A /tmp probe (NOT in the repo) over real SQLite ingesting TWO DIFFERENT payloads through the MIRROR path and showing the first one's ~14 child tables SURVIVE. This is the evidence; today they do not survive. Paste VERBATIM.
4. The same for the provider path if you can reach it.
5. THE TEST: assert two distinct updates through each path keep their own children, and that re-ingesting ONE of them upserts (row count stable). Include a NEGATIVE CONTROL — a case that must fail if the assertion is vacuous.
6. `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0.
7. Do NOT claim a blanket green suite; name the exact tests you ran.

=== REPORT ===
- For EACH of the two paths: what identity you derived, from what source data, and why it is stable across re-ingest.
- Every hunk, before/after.
- What the collision probe now does with your derived ids.
- The verbatim probe output showing children surviving.
- Your test assertions and the negative control.
- EXACTLY which tests you ran.
- Any path you could NOT fix, stated plainly rather than hidden.
Do NOT commit. I will review and commit.

I'll start by reading the code I own and the code I must not edit, to understand the actual data available at each call site.

Now the code I must NOT edit, to understand `frameKey()`, `withinFrame()`, and the provider path.

Note the hint: line 238's `$ingester` is a `MirrorResultIngester`, and line 153's is a `MirrorUpdateIngester` — neither is an `UpdateIngestor`. I must verify the premise before editing anything.

Two important facts to verify before writing anything: what `:153` and `:238` actually dispatch to, and whether the frameless `(0,0)` fallback is reachable from my files at all.

The premise needs verification before I write any code. `:153` calls `MirrorUpdateIngester::ingest` and `:238` calls `MirrorResultIngester::ingest` — neither is an `UpdateIngestor`. Let me confirm what those paths actually touch.

Confirmed: the mirror path never touches `tf_updates` or its children. Now the provider path — I need to know what ctor `messages.messages` actually routes to.

The `messages.messages` ctor has result type `Vector<Message>`, not `Update` — so it should route to `writeEnvelope`, not `writeUpdate`. Let me verify `writeEnvelope` and confirm empirically rather than by reading alone.

Both premises look wrong on inspection. Let me prove it empirically with a real SQLite probe before I conclude anything.

Now let me look at the migration harness so I can build a real probe.

Critical discovery: the frame-key path in `handleEntry()` is the **`else`** branch — it only runs when `mirrorIngester === null`. Let me check the two things this implies before writing the probe.

Both "paths" look like they never reach `UpdateIngestor::writeUpdate()` at all. Let me prove that empirically rather than trust my reading.

Now the empirical probe. I'll run it from `/tmp` using the repo's bootstrap so nothing lands in the repo.

Decisive. Now let me close the two remaining gaps in my verification: whether the mirror catalog can write `tf_updates` at all, and what happens with an actual `update*` ctor through the mirror seam.

The catalog DOES declare `tf_updates` (line 2157). So the mirror path *can* reach it. I must probe what it actually writes for a seq-less update ctor.

`/tmp` has 19G free yet mkdir fails — likely an inode limit.

`/tmp` is at 100% inodes (other agents' scratch dirs). I'll reuse my existing probe file's inode rather than delete anyone else's data.

Inode exhaustion blocks new files. I'll rename the existing probe file (rename reuses the inode).

The mirror path writes **zero** `tf_updates` rows even for `update*` ctors. Let me confirm the mechanism (why), so my report states a cause, not just an observation.

The mechanism is now clear. Let me capture the clue ledger to prove the *why*, not just the *what*.

Definitive. The mirror path **cannot** write `tf_updates` at all. Let me confirm I changed nothing, and run the gates plus the tests that pin this behaviour.

`TeleframeServiceProvider.php` shows modified — but I never edited it. With ~20 agents in this tree, let me confirm that diff is another lane's.

Confirmed — that diff is another lane's (`ReindexSearchCommand`/Backup work), unrelated to my task and not mine. Now the required gates.

Now the tests that pin the actual behaviour of the two named paths, plus the frame-key tests:

The tool's 120s wall clock beat my `timeout 200`. Rerunning with a larger tool budget:

All green. Final gate — phpstan on my three files (I changed none, so this establishes their current state):

All gates pass. My investigation produced a finding that overrides the task premise, so let me capture it durably as a test — including the requested upsert and negative-control shapes.

All 7 pass. Final state check:

## Outcome: I changed no production code. Both named paths are not on the `(0,0)` path — the premise is false, and I have the measurement to show it.

The only file I added is `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`. Nothing committed, no `git add`.

### Per path: what I found

**Path 1 — MIRROR (`MirrorIngesterFactory.php:153`, `:238`).** Neither line calls `UpdateIngestor`. `:153` dispatches to `MirrorUpdateIngester::ingest(ConnectionInterface $db, int $accountId, array $payload, string $table, callable $hydrate)`; `:238` dispatches to `MirrorResultIngester::ingest(ConnectionInterface $db, int $accountId, array $result)`. Neither signature is `UpdateIngestor::ingest(array $payload, int $accountId, ?string $frameId)` — the brief conflated `ingest($db, $accountId, $payload, …)` with it. Grep for `UpdateIngestor|tf_updates|deleteUpdateChildren` across `MirrorUpdateIngester`, `MirrorResultIngester`, `MirrorFactWriter`, `MirrorFactDecomposer`: **zero hits**.

I could not simply conclude "unreachable" — the mirror catalog *does* declare `tf_updates` (keyed `["seq","position"]`, catalog line 2157). So I probed it directly with real `update*` ctors. The writer **refuses** the row:

```
tf_updates: row cannot cover its primary key (account_id, seq, position) — uncovered key columns:
seq, position — row skipped, not stored under a fabricated key
```

A seq-less update payload carries neither `seq` nor `position`, so the mirror path writes **zero** update rows and cannot collide or purge. No frame id is applicable — threading one would be a dead parameter.

**Path 2 — PROVIDER (`TeleframeServiceProvider.php:333`).** The ctor is the literal `messages.messages`. Parsed from the shipped scheme: result type `messages.Messages`, params `Vector<Message>`, `Vector<ForumTopic>`, `Vector<Chat>`, `Vector<User>` — **no `Vector<Update>`**, so `updateCarriers()` does not contain it; not a message ctor, not an `RPC_RESULT_CTOR`, no `update` prefix. `ingestImpl()` therefore reaches `writeEnvelope()` → `writeMessage()`, which takes no frame id. Probe: two batches → `tf_messages` 4 rows all present, `tf_updates` **0 rows**. This matches the note already on `UpdateIngestor::ingest()` (line 536): *"Backfill is not exposed to it: its pages are `messages.messages` envelopes, which route to `writeEnvelope(), not here."*

A stable identity here is not merely unavailable — it is **unnecessary and harmful**. `ingestBatch()` documents "one frame identity for the whole batch"; giving a page of21 messages one key is exactly the trade you warned against.

### Verbatim probe (path 1 + path 2 + contrast)

```
=== PATH 1: MIRROR (MirrorIngesterFactory::build -> MirrorUpdateIngester) ===
tf_messages rows          : 2
tf_messages texts         : ["MIRROR FIRST","MIRROR SECOND"]
tf_updates rows           : 0
tf_updates children       : tf_updates_pts=0 tf_updates_pts_count=0 tf_updates_qts=0 ...

=== PATH 2: PROVIDER (TeleframeServiceProvider:333 $ingestor->ingest) ===
batch1 return             : {"stored":1,"root":11,"reason":null}
batch2 return             : {"stored":1,"root":12,"reason":null}
tf_messages texts         : ["MIRROR FIRST","MIRROR SECOND","BATCH ONE A","BATCH ONE B"]
tf_updates rows           : 0tf_updates children       : tf_updates_pts=0 tf_updates_pts_count=0 tf_updates_qts=0 ...

=== CONTRAST: Teleclient::ingest (direct, no frame) — the documented direct path ===
tf_updates rows           : 1
tf_updates (seq,position) : [[0,0]]
tf_updates_pts values     : [9001]
tf_updates_pts_count rows : 1
```

The contrast is the proof the probe is honest: on the direct path the same DB and counting code show the collision **and** the child purge. Note `[9001]` — update 8001's children were destroyed.

### Collision probe
Never invoked on either path — `frameKey()` is not reached. For the record, had a stable id been passed, it would converge on iteration 0 (key free → return) and re-delivery would find the same ctor → return the same key; stepping down requires a 45-bit collision *with a different ctor*, and `seq - $step` is a pure function, so it stays deterministic. A *changing* id would step down forever — which is precisely why inventing one would be worse than the gap.

### The path that IS still open (not mine)
`Teleframe::ingest()` (`src/Teleframe/Teleframe.php:71`), `Teleclient::ingest()` (`Teleclient.php:42`), and `UpdateIngestor::ingestResponse()` (`:608`) all still reach `writeUpdate()` frameless and collide. That is the true remaining exposure — documented as deliberate on `ingest()`, and outside my write-set. Used as the negative control.

### Tests — exactly what I ran
- `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` (new, 7 tests, 25 assertions) — OK. Two mirror facts keep their own rows; re-ingest upserts (count stable); two provider batches keep their own rows; re-ingest upserts; **both** paths write zero `tf_updates` rows; the mirror refusal is recorded as a clue; **negative control** proves the direct path collapses to one `(0,0)` row and purges `[9001]`.
- `tests/Ingest/SeqLessFrameKeyedUpdateTest.php` + `SeqLessUpdateKeyCollisionTest.php` — OK (11 tests, 56 assertions)
- `tests/Ingest/MirrorIngesterSeamTest.php`, `MirrorUpdateIngesterTest.php`, `MirrorResultRoutePlacesRowTest.php` — OK (17 tests, 69 assertions)
- `tests/Ingest/NestedIngestTest.php` — OK (6 tests, 40 assertions)
- `php -l` all three src files + the new test: clean. `grep -c "preg_"` on all three src files: **0**.
- `phpstan --level=5` on the three src files: `No errors`, exit 0.
- `php bin/standalone-smoke.php`: exit 0.

No blanket suite claim. Two caveats worth your attention: the shared tree has **another lane's** uncommitted `src/` changes (Backup, `ReindexSearchCommand`, a migration) that I did not touch, and `TeleframeServiceProvider.php` is among them — so phpstan's green reflects that tree, not a pristine one. Also `/tmp` is at 100% inodes from other agents' scratch dirs; I reused my probe file's inode rather than deleting anyone's data.
