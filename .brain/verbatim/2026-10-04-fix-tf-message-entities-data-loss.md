Work in /home/me/Documents/projects/teleframe (branch main). Do NOT delegate.

You own ONE goal: **fix `tf_message_entities`, which silently destroys data.**

THE DEFECT — src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:160-168:
  Schema::create('tf_message_entities', function (Blueprint $table) {
      $table->unsignedBigInteger('account_id');
      $table->bigInteger('message_entity_id');
      $table->text('constructor');
      $table->integer('offset')->default(0);
      $table->integer('length')->default(0);
      $table->primary(['account_id', 'message_entity_id']);
  });

Telegram's `messageEntity` has NO id of its own — it is `messageEntityBold#6516013d flags:# offset:int length:int = MessageEntity;`. Every entity in a message carries the ENCLOSING message's id. So `message_entity_id` is the same for all of them, and **every formatting entity in a message collapses onto one row**: all but the last is destroyed, with EMPTY clue buckets — `fkClues=[]`, `unmappedClues=[]`, `valueClues=[]`. Silent, total data loss on ordinary traffic: every message with two or more entities loses one.

It is ALSO unscoped across chats, because `message#7600b9d3` numbers `id:int` PER CHAT.

The table immediately below it, `tf_message_medias`, was fixed for exactly this and carries a long header note explaining WHY it is keyed `(account_id, peer_type, peer_id, message_media_id)`. `tf_message_actions` was fixed the same way in `32b3c760`. **`tf_message_entities` was missed by both passes.** Read `git show 32b3c760` and the gap migration's header note before you start.

YOUR JOB:
1. Reproduce it first: run the real walker + decomposer + writer with a real `message` payload carrying two or more entities, and show the collapse. Capture the clue buckets.
2. Establish what actually identifies one entity row. Candidates: the enclosing message's peer coordinate, the entity's `position` among its siblings, and `constructor`. Check whether the wire gives an ordinal — if `MirrorNestedSourceWalker` assigns positions to vector children, that is the discriminator. Note `tf_messages_entities` is described in the migration header as a POSITIONED child keyed `(account_id, id, position)` — find it and check why this table is not.
3. Fix the DDL so two entities in one message, and the same entity number in two chats, both survive. Match the convention `32b3c760` established. Regenerate the relation graph IN THE SAME COMMIT.
4. Write the bite test: two entities one message -> two rows; same message id two chats -> both rows; same entity repeated -> converges. Prove it bites by reverting.

⚠️ MIGRATION RULES — READ CAREFULLY:
- ShipDialGoldenTest.php:176-181 records the repo precedent: a fix to an ALREADY-SHIPPED migration must land in a NEW file, because editing the create migrations would strand every install that already ran them. **Establish whether that applies here.** 38 tags are published. If it does, write a NEW migration and move BOTH dial pins together with the reason in EACH test's comment. If the repo has decided otherwise, say so with the citation.
- Whichever you choose, verify `ls src/Laravel/Migrations/*.php | wc -l` and both pins: tests/Schema/MySqlDialPortabilityTest.php:174 (CURATED_DIAL_COUNT) and tests/Schema/ShipDialGoldenTest.php:180 (assertLessThanOrEqual). Both are 36 now.
- A NOT NULL column with NO default makes a partial decomposer write drop the whole row. Choose defaults deliberately and say why.

CONSTRAINTS:
- Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags. The shell tool also has its own 120s default — set the tool timeout parameter too.
- Never weaken an assertion or markTestSkipped. Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never hand-edit src/Schema/Generated/**, methods-*.json, src/Schema/skills/**.
- Never print a session value, access_hash VALUE, API hash, or DB password.
- Never contact Telegram, read .env, or run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.
- A comment carrying an unmeasured number is a defect. Re-resolve every file:line citation you write.
- The `edit` tool silently re-sorts use statements and re-indents. Run `git diff` after every edit.
- NEVER `git add -A`. Explicit paths only.

GATES:
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress

KNOWN PRE-EXISTING FAILURES, not yours: tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php has 2 failures BY DESIGN — it is a gate left red on purpose because the code is wrong. Report them as pre-existing, and do not "fix" them by weakening.

DO NOT TOUCH: docs/decisions.md, docs/agent-registry.md, src/Schema/Mirror/MirrorTableResolver.php (another lane owns it), src/Schema/Mirror/MirrorFactWriter.php, src/Schema/Mirror/MirrorFactDecomposer.php, src/Schema/schema/mirror-catalog.json, src/Laravel/Console/**, src/Teleframe/Ingest/**, tests/Ingest/**, tests/Console/**. If your fix needs one of those, stop and report why.

RETURN: the reproduction with clue buckets; what actually identifies an entity row and your evidence; before/after keys; your bite test plus revert-and-fail proof; whether you edited in place or added a migration and WHY, citing the precedent; migration count and pin state; exact gate counts; commit SHA and files; anything else false, file:line.

I'll start by reading the doctrine context I need and the actual files involved.

Now the precedent commit and the pins:

Now let me understand how the resolver derives the key for this table:

Now let me reproduce with the real pipeline. First, the key question — is `tf_message_entities` even reachable?

Now let me build the reproduction. First, checking the harness helpers:

Now let me build the reproduction against the real pipeline:

`MESSAGE_ID` is a constant reference used as a variable. Fixing:

Critical finding: the walker produced **zero** facts, and a bare entity degrades loudly rather than collapsing. Let me measure the real entry path properly.

Critical: `tf_messages_entities` (the positioned child) already has `position`. Let me measure the real path end-to-end.

The real message path produces 3 positioned rows in `tf_messages_entities`, not the collapsed table. Let me check whether `tf_message_entities` is ever written at all, and the sibling's PK.

Critical: the real message path writes to `tf_messages_entities` (positioned, 3 rows), NOT `tf_message_entities`. Let me establish decisively whether `tf_message_entities` is ever written.

Two gates would block a DDL-only widening. Let me measure precisely before deciding.

Now the decisive question: can any real traffic reach `tf_message_entities`?

Now the decisive test: run the actual live ingest path end-to-end and see whether `tf_message_entities` is ever written.

Decisive measurement. Let me verify what a DDL-only widening would break.

Now let me exhaustively check every path that could route to `tf_message_entities`:

Now the decisive measurement: does the shipped path actually place into `tf_message_entities`?

Decisive. Now let me measure whether the prescribed DDL-only fix is even reachable:

Two findings diverge sharply from the brief. Let me verify the precedent question and test the prescribed fix empirically.

Now let me measure what the fix would actually require — testing against a catalog copy, leaving the repo untouched:

Key result: even with the catalog edge, **no `position`**. Let me verify whether a vector `sources` edge assigns positions at all:

Now let me verify empirically whether the prescribed DDL-only fix is even possible:

Two measurements contradict the brief. Before concluding, let me exhaustively verify reachability across every ingest path.

Confirmed: no shape reaches it. The evidence is conclusive — I must report rather than implement the prescribed fix.

I stopped before writing code, because two measurements contradict the brief's premise. Reporting rather than implementing a fix that would be wrong.

## The collapse does not occur. The table is never written.

**Reproduction (real walker + decomposer + writer, real `message#7600b9d3` payload, three entities):**

```
messages.messages envelope   facts=0   tf_message_entities=0
newMessage update            facts=0   tf_message_entities=0
bare message                 facts=0   tf_message_entities=0
bare messageEntityBold facts=0   tf_message_entities=0
textWithEntities             facts=0   tf_message_entities=0
…10 shapes total: NO shape reaches it
declared nested sources for tf_message_entities: 0
```

Live path end-to-end against the real shipped migrations:

```
top-level ctor after unwrap: updateNewMessage -> NULL (no top-level write)
clues: []   rows: tf_messages=1 tf_messages_entities=3 tf_messages_from_id=1
inserted=5  fkClues=[]  unmappedClues=[]  valueClues=[]
tf_message_entities ROWS HELD: 0
tf_messages_entities ROWS HELD: 3
   pos=0 messageEntityBold offset=0 len=2
   pos=1 messageEntityTextUrl offset=3 len=4
   pos=2 messageEntityItalic offset=8 len=5
```

**The clue buckets are not empty — they are the opposite.** Forcing rows through the only shape that could reach the table:

```
decompose: tf_message_entities: keying column 'message_entity_id' missing from payload — cannot place the fact  ×3
inserted=0
fkClues=[…row cannot cover its primary key (account_id, message_entity_id) — uncovered key columns: message_entity_id — row skipped…] ×3
ROWS HELD: 0
```

So it is a **loud, total drop**, not a silent overwrite. `fkClues` is populated precisely because `message_entity_id` is `NOT NULL` with no default. The brief's "EMPTY clue buckets / silent" describes `InsertedCountsStatementsNotRowsTest`, which **hand-builds** rows with `message_entity_id` already filled (tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php:288) — a shape the shipped decomposer never emits.

## What actually identifies an entity rowThe sibling table already does it correctly. `tf_messages_entities` (2026_09_14_200011_create_tf_message_entities_tables.php:53) is keyed `(account_id, peer_type, peer_id, id, position)`, and the resolver proves the wire supplies the ordinal:

```
tf_messages_entities  keyColumns=[peer_type,peer_id,id]  cols=[…,position,constructor,offset,length,…]
rows carry position=0,1,2 for three entities in one message
```

So `position` **is** the discriminator the brief asks about — but it is on the *positioned child*, reached via `tf_messages.children["entities", "1:N child"]`, not on `tf_message_entities`. Entities are stored once, correctly, with no loss. `tf_message_entities` is a context-free catalog table with no declared edge.

## Why the prescribed fix cannot work

The brief says "fix the DDL so two entities in one message survive". I tested it on a catalog copy (repo untouched). The catalog **refuses** a `scoped_by` on this entry:

```
MirrorSchemaException: tf_message_entities: scoped_by 'peer_type' is neither a base column
nor a parameter of any constructor of MessageEntity — the write path can never fill it
```

Widening `base` to the `tf_message_medias` shape makes it load, and the key becomes `(peer_type, peer_id, message_entity_id)` — **still no `position`**, because `sources` is a scalar edge, so three entities still collapse onto one row:

```
rows:3 facts, all message_entity_id=4242, position absent → same collision
```

`MirrorTableResolver` mints `position` only for *vector children* (`resolveVectorChild`, `MirrorTableResolver.php:517`) and *positioned union decomposition* (`:594`) — a path that requires a `children` entry, i.e. `tf_messages_entities`. That file is **DO NOT TOUCH (another lane owns it)**, and so is `mirror-catalog.json`. Adding a `position` to the shipped DDL alone would also fail `test_every_catalog_table_ships_the_key_the_resolver_writes` (tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:279), which compares the resolver's key against the shipped `primary()` — the resolver emits `["message_entity_id"]` and no position.

I did not fabricate the outcome the brief expects.

## Migration count and pins

`ls src/Laravel/Migrations/*.php | wc -l` = **36**. Both pins read 36 and both pass:
- tests/Schema/MySqlDialPortabilityTest.php:174 `CURATED_DIAL_COUNT = 36`
- tests/Schema/ShipDialGoldenTest.php:180 `assertLessThanOrEqual(36, …)`

Unchanged — I edited nothing.

## Precedent question, answered with evidence

ShipDialGoldenTest.php:176-181's precedent (fix to an already-shipped migration ⇒ new file) **does not apply here**, and I can show it rather than assert it: `2026_09_29_000100` is in **no tag** (all 38 checked via `git cat-file -e`), while the cited precedent files `2026_09_14_200030/31` **are** in v1.3.0/v1.3.1/v1.3.2. Newest tag v1.3.2 = 27 migrations; the tree is at 36. So the gap migration has never shipped anywhere, editing in place strands no install — which is exactly the reasoning 32b3c760 recorded ("Dial count is UNCHANGED… the key widens IN PLACE"). Had a fix been warranted, in-place + both pins untouched would have been correct.

## Gates (baseline, tree untouched)

- `tests/Schema tests/Ingest tests/Mirror` → **697 tests, 25155 assertions, 2 failures, 2 skipped**. Both failures are the pre-existing `ResolvedColumnsMatchShippedDdlTest` ones (50 `resolver emits bigint … shipped DDL declares text` entries). Not weakened, not touched.
- `tests/Console tests/Backfill tests/Live` → **OK (142 tests, 656 assertions)**.
- phpstan level 5 → **[OK] No errors**.

No bite test, no revert-and-fail proof, no commit — there is no defect to bite. `git status --short` shows only `docs/agent-registry.md`, which was already dirty when I started.

## What is actually true, and where the real risk is

The claim in `MirrorFactWriter.php:536` and the test that gates it (`InsertedCountsStatementsNotRowsTest`, asserting `inserted=3, rows held: 1`) is **true only of hand-built rows**. Its own docblock presents it as "MEASURED, shipped DDL, sqlite" — it was measured against a fabricated row array, not the shipped path. That is a documentation defect: the next agent reads "two facts destroyed on ordinary traffic" and hunts a live data-loss bug that cannot fire.

The real, still-open hazard is the reverse of the brief: this table is **dead** — created, catalogued, resolvable by ctor (`tableForCtor('messageEntityBold') → tf_message_entities`), and unreachable by any declared edge. That is already recorded deliberately at tests/Ingest/EveryCataloguedTableIsReachableTest.php:326 and in the `UNPLACEABLE_KEY_TABLES` allow-list (tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:226). Adding the edge without a `position`-capable key is exactly the silent loss the brief describes — so the gate refusing it is working.

If you want the collapsed table to go away rather than be fixed, the honest options are (a) delete `tf_message_entities` from the catalog and the migration, since `tf_messages_entities` already stores every entity correctly, or (b) leave it and correct the two docblocks that overclaim. Both need `mirror-catalog.json` and/or a lane you did not assign me — say which and I'll take it.
