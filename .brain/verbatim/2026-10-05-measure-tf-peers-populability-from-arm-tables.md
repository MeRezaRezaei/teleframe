You are lane `TF-PEERS-ARMSOURCE`, **child level L2**, inside lane TF-PEERS in the repo `/home/me/Documents/projects/teleframe`. You own ONE narrow measurement. Do exactly this and nothing else.

## CHILD LEVEL L2 CONTRACT — what you owe and what you must NOT do
You owe: ONE measured report on whether a `tf_peers` registry can be populated FROM THE ARM TABLES.
You must NOT: edit any file under `src/`, edit any file under `tests/`, edit `phpunit.xml.dist`, run `git add`/`git commit`/`git stash`/`git reset`/`git checkout`, read `.env`, contact Telegram, or run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
You MAY create ONE temporary probe/test script and you MUST delete it before reporting.

## THE HYPOTHESIS BEING TESTED (a sibling lane's claim — verify or refute it, do not assume)
`src/Laravel/Console/BackfillCommand.php` around lines 548-560 says, in its own comment:

> "`tf_chats_access_hash`, NOT `tf_channels`. A CHANNEL peer — whichever spelling of its id arrived — is a channel, and the catalog routes the `channel` / `channelForbidden` constructors to `tf_chats` (mirror-catalog.json: `tf_chats.ctors`) — **there is no `tf_channels` entry in the catalog at all, and nothing in `src/` writes it**, so reading it could only ever find a row nobody puts there."

If that is TRUE, then: a Telegram peer of `peer_type` 3 (channel) lands in `tf_chats`, the SAME table a `peer_type` 2 (chat) peer lands in — and no column anywhere distinguishes them. That would mean a `tf_peers` registry keyed `(account_id, peer_type, peer_id)` **cannot be populated from the arm tables at all**, because the arm tables do not carry the discriminator.

## WHAT TO MEASURE

### Part A — static, catalog + write-path
1. Read `src/Schema/schema/mirror-catalog.json` (find its exact path via `MeRezaRezaei\Teleframe\Schema\SchemaArtifacts::catalog()`). Report: is there an entry for `tf_channels`? What are `tf_chats.ctors`? What are `tf_channels.ctors` if the entry exists?
2. `timeout -k 5 40 grep -rn "tf_channels" src/ --include="*.php"` — classify EVERY hit into: (a) a WRITE (insert/upsert/updateOrInsert targeting it), (b) a generated model or migration naming it, (c) only a doc/comment/view reference. Report whether ANY code path writes a row into `tf_channels`.
3. Same for `tf_users` and `tf_chats` — which code paths write them?

### Part B — dynamic, MEASURED by actually ingesting
Boot the ingest test harness and ingest a REAL fixture that carries all THREE peer shapes (peerUser / peerChat / peerChannel), then read back where each landed.

- Read `tests/Ingest/IngestTestCase.php` and `tests/Ingest/MessagePeerHalfIsDerivedFromTheWireTest.php` — the latter already ingests all three peer constructors and asserts the exact `(peer_type, peer_id)` pair that landed. **Reuse its harness and payload shapes**; read it in full first.
- After ingesting, query `tf_users`, `tf_chats`, `tf_channels`, and the message table. Report for each of the three peer shapes:
  - which table holds the peer fact row (if any)
  - the `(peer_type, peer_id)` pair that landed on the message row
- **The decisive output**: does a row exist in `tf_chats` for the CHANNEL peer (peer_type 3)? And is there ANY column on `tf_chats` that says whether a given row is a chat (type 2) or a channel (type 3)? List `tf_chats`'s full column set and say plainly whether a `peer_type`-equivalent discriminator exists on it.

### Part C — the registry-populability question, answered as a yes/no
Given Parts A and B: **can a row in `tf_peers(account_id, peer_type, peer_id)` be derived from the arm tables alone?** Answer YES or NO with the mechanical reason. If NO, state exactly what information is missing and where it would have to come from.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED failure you report, never a silent retry loop.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop condition — retry the same call with the same arguments about every 10 seconds.
- Never print a session value, a real `access_hash`, or a DB password. The fixture peer ids you invent must be obviously fake.
- **Sibling lanes are actively editing this tree.** A file changing under you is normal.
- **Do NOT run the full test suite.** Run only the single test file you need, bounded.

## REPORT BACK
- The exact command(s).
- Part A items 1-3.
- Part B: the measured table for each of the three peer shapes, and the plain answer on whether `tf_chats` carries a chat-vs-channel discriminator.
- Part C: the YES/NO with its mechanical reason.
- Confirmation you deleted your probe/test script, and `git status --short` proving you touched nothing else.

I'll start by orienting in the repo, then measure.

Sibling lanes are active in this tree. Let me read the catalog and the write paths.

Catalog confirms the sibling's core claim. Now let me check whether `tf_channels` exists at all, and what the `tf_channels_*` children are.

Important nuance: `tf_channels` **does** exist as a physical table (created by migration), just not in the catalog. Let me get both column sets and check for any write path.

Critical detail: **both** `tf_chats` and `tf_channels` have a `constructor` column. Let me find the actual write path.

Now Part B — read the harness and the peer-shape test in full.

Now the harness, and how entities get ingested.

Catalog routes `channel`→`tf_chats`, and both tables have a `constructor` column. Let me find an existing test that ingests peer *entities* (not just messages).

Key: `tf_chats` **has a `constructor` column**. Let me verify whether the catalog-driven writer actually populates it.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: parent orchestrator turn failed with HTTP 400; the cancel cascaded to this lane mid-run. Pick the ORIGINAL task back up unchanged. Note: the dial has grown to 51 migrations and the endpoint fixture backlog is now complete — re-derive any count rather than trusting an earlier figure, and DELETE your probe/test script before reporting.

Resuming. First, check whether I left any probe file on disk from before the interrupt.

Those probe files belong to sibling lanes (FK work) — not mine; I'll leave them alone. The decomposer *does* write `constructor`. Let me read that path.

`tf_chats` has 5 ctors → the `constructor` discriminator **is** resolved and populated. Now measure it dynamically. Let me check whether the full ingestor handles a dialogs envelope with chats.

Confirmed at line 76: the chunk decomposer routes chats **and** channels → `tf_chats`. Now the dynamic measurement.

Now the dynamic measurement. Let me find the real entry point that drives the nested `users`/`chats` sources.

Now let me write the probe. Checking the walker API first.

Now I'll write the probe — it drives the real walker→decomposer→writer triple plus the real `UpdateIngestor`.

Now writing the probe test.

The layer-227 file is at the package root. Let me use the ingestor's own resolver.

Decisive result. Let me check `tf_dialogs` (the peer-pair carrier) to complete Part C.

One more measurement: does `tf_dialogs` (whose PK is literally `(account_id, peer_type, peer_id)`) carry the triples?

The measurement is complete and decisive. Now delete the probe and verify I touched nothing else.

All of those are sibling lanes' files (FK families, endpoint fixtures) — none is mine. Report follows.

---

# TF-PEERS-ARMSOURCE — measured report

## Commands

```
timeout -k 5 40 python3 -c "import json; d=json.load(open('src/Schema/schema/mirror-catalog.json')); …"
timeout -k 5 40 grep -rn "tf_channels" src/ --include="*.php"
timeout -k 5 40 grep -rn -E "(insert|upsert|updateOrInsert|…)" src/Schema/Mirror/ src/Teleframe/Ingest/ src/Laravel/Services/ | grep -iE "chats|channels|users"
timeout -k 5 900 vendor/bin/phpunit tests/Ingest/ZzProbeArmSourceTest.php      # temp probe, now deleted
timeout -k 5 40 git status --short
```

No timeout expired. No retries needed. Migration dial re-derived at **52 files** in `src/Laravel/Migrations/` (the task text said 51; it grew under me).

## Part A

**A1 — catalog.** `src/Schema/schema/mirror-catalog.json`, 35 tables.

- **`tf_channels`: ABSENT from the catalog.** Not a key. (`keys starting tf_channel:` → only `tf_channel_participants`.)
- `tf_chats.ctors` = `["chatEmpty","chat","chatForbidden","channel","channelForbidden"]` — all five Chat-union members, **channel ctors included**.
- `tf_users.ctors` = `["userEmpty","user"]`.
- Sources for both: `messages.dialogs.chats` / `.users` and the `dialogsSlice` equivalents.

**A2 — `tf_channels` hits in `src/`: NO WRITE PATH.** Every hit classifies as:

| Class | Files |
|---|---|
| (b) migration / generated model | `2026_09_14_200003_create_tf_channels_tables.php` (`Schema::create('tf_channels')` + 17 children), `2026_09_14_299999` + `2026_10_04_000830` (FKs *to* it), `Schema/Generated/Models/TlChannel.php`, 18 `Teleframe/Mirror/Models/TfChannels*` + `TfChannel.php` |
| (c) doc/comment/view only | `BackfillCommand.php:74,548-552,1278` (comment), `TgController.php:53,94` (a table name in a `$tables` list for a dashboard view), `tg.blade.php:5`, `MirrorRelationPlan.php:298`, `EntityAggregator.php:18`, `Naming.php:125`, `MigrationGenerator.php:170-171` (index-name string literals), 3 other migrations' docblocks |

The write-verb grep over the three real ingest dirs returned **empty** — no `insert`/`upsert`/`updateOrInsert`/`save`/`truncate` in `src/Schema/Mirror/`, `src/Teleframe/Ingest/`, or `src/Laravel/Services/` names any of these tables, because writes go through the generic `MirrorFactWriter::write()` against catalog-derived row arrays, not per-table literals.

**The decisive mechanism is `MirrorChunkDecomposer.php:69-77`** — the comment says it outright:
```php
// chats: Vector<Chat|Channel> → tf_chats (chat / channel ctors).
foreach ($chunk['chats'] ?? [] as $chat) {
    $result = $this->decomposeByCtor('tf_chats', $accountId, $chat);
```
and `MirrorNestedSourceWalker` routes by the catalog's declared `sources`, which say `.chats → tf_chats`. **The write target is decided by the catalog, and the catalog has no `tf_channels` entry, so nothing can ever write it.**

**Correction to the sibling's comment, which I must flag:** `tf_channels` is not merely "not in the catalog" — it **exists as a physical, fully-populated table** (35 columns) created by a shipped migration. The sibling's claim "nothing in `src/` writes it" is **TRUE**; "there is no `tf_channels` entry in the catalog at all" is **TRUE**; but the table is not absent from the schema, it is a **dead table with FKs pointing at it** (`tf_channel_participants → tf_channels`, and 18 FKs in family `2026_10_04_000830`). That is a *referential-integrity hazard* a sibling lane should know about, and it is a finding beyond my measurement scope.

**A3 — write paths for `tf_users` / `tf_chats`.** Both are written, by the catalog-driven route:
- `MirrorChunkDecomposer::decomposeChunk()` — `users` → `tf_users` (line 64), `chats` → `tf_chats` (line 76).
- `MirrorIngesterFactory::ingestNestedSources()` — walker → `MirrorFactDecomposer` → `MirrorFactWriter`, driven by the catalog's per-ctor `sources`.
- `EntityAggregator` **reads** all three (its `channel()` reads `TfChannel`, which is always empty — a latent miss, worth a look but not mine).

## Part B — MEASURED

Probe: real `UpdateIngestor` for the three message peer shapes, plus a real `messages.dialogsSlice` carrying all three peer entities through the real `MirrorNestedSourceWalker → MirrorFactDecomposer → MirrorFactWriter` triple. 6 nested facts found, 20 rows decomposed, **0 clues** of any bucket, `inserted=20`, no FK/unmapped/value clues.

**Message peer halves (on `tf_messages`):**

| peer shape | landed `(peer_type, peer_id)` |
|---|---|
| `peerUser` | `(1, 501558149)` |
| `peerChat` | `(2, -500123)` |
| `peerChannel` | `(3, -1001234567)` |

**Entity fact rows:**

| peer shape | table holding the fact row | row |
|---|---|---|
| `user` | `tf_users` | 1 row, `constructor='user'` |
| `chat` (type 2) | **`tf_chats`** | `id=-500123, constructor='chat'` |
| `channel` (type 3) | **`tf_chats`** | `id=-1001234567, constructor='channel'` |
| — | **`tf_channels`** | **exists, 35 columns, 0 rows** |

**THE DECISIVE ANSWER — yes, a channel peer lands in `tf_chats`, and NO, there is no `peer_type`-style discriminator column… but there IS a different one.**

Full `tf_chats` column set, measured from the shipped migrated DDL:

```
account_id, id, constructor, title, participants_count, date, version,
creator, left, deactivated, call_active, call_not_empty, noforwards
```

There is **no `peer_type` column and no numeric `type`/`kind` column**. **But `constructor` IS populated and IS exactly the discriminator.** Measured values from the same ingest: `'channel'` and `'chat'`. It is populated because the table has 5 ctors, so `MirrorTableResolver.php:77` sets `$constructor = count($ctors) > 1 ? 'constructor' : ''`, and `MirrorFactDecomposer.php:166-167` writes it.

So: the discriminator **is** carried by the arm tables — as a **string constructor name**, not as the `1/2/3` integer the rest of the mirror uses.

## Part C — CAN `tf_peers(account_id, peer_type, peer_id)` BE POPULATED FROM THE ARM TABLES?

**YES.**

The sibling's claim is **half right and the conclusion is wrong.**

**Refuted:** the tables do carry the discriminator. It is `tf_chats.constructor` ∈ `{'chat','chatEmpty','chatForbidden'}` vs `{'channel','channelForbidden'}`, with a total, deterministic mapping to `peer_type` 2 vs 3. Nothing is missing.

**Confirmed as true:** `tf_channels` is dead, and both `tf_chats` and `tf_channels` carry a `constructor` column of their own.

**One table already IS that registry, and it needs no derivation at all:**

`tf_dialogs` primary key is literally **`['account_id', 'peer_type', 'peer_id']`** (`2026_09_14_200004_create_tf_dialogs_tables.php:71`), and the same ingest produced exactly the three triples:

```
peer_type=1 peer_id=501558149     ctor=dialog
peer_type=2 peer_id=-500123       ctor=dialog
peer_type=3 peer_id=-1001234567   ctor=dialog
DISTINCT TRIPLES: [[1,501558149],[2,-500123],[3,-1001234567]]
```

`tf_messages` carries `(account_id, peer_type, peer_id)` too. So `peer_type` is **already denormalized as an integer 1/2/3 onto both peer-addressed tables**, and the `(account_id, peer_type, peer_id)` triple is available from the arm tables without any chat-vs-channel inference at all.

**What is genuinely missing (the only real gap):** the mapping from `tf_chats.constructor` → the integer `2`/`3` exists nowhere as code. It has to be written. It is trivial and mechanical — `chat*` → 2, `channel*` → 3 — but it does not exist yet, and any writer must supply it. Also note `PeerIdTool::decode()` can classify by sign/id-range (`>0` user, `< -10^9`-ish channel, else chat), but that is a *heuristic fallback*, not the truth; the truth is the constructor name.

## Cleanup

Probe **deleted** — `tests/Ingest/ZzProbeArmSourceTest.php` no longer exists; `git status --short | grep -i "zzprobe|armsource"` → exit 1 (no match). I touched no file under `src/`, `tests/`, or `phpunit.xml.dist`, and ran no `git add`/`commit`/`stash`/`reset`/`checkout`, read no `.env`, contacted no Telegram, and ran no `backfill`/`migrate:fresh`/`daemon`/`regenerate`. The 58 remaining dirty paths are sibling lanes' FK-family migrations, endpoint fixtures, and their probes (`bin/_probe_fk3*.php`, `tests/Support/probe_*.php`) — **I left those untouched and did not delete them**, as they are not mine.

## Two findings worth routing to siblings (not my scope, flagged not fixed)

1. **`tf_channels` is a live-shape dead table with FKs aimed at it.**35 columns, 18 inbound FKs (`family 2026_10_04_000830`), and `EntityAggregator::channel()` + `resolvePeer()`'s `default => TfChannel::class` branch read it. Every one of those reads can only ever miss. The FK family a sibling lane just built hardens structure that no writer can populate.
2. **The `1/2/3` integer and the `'channel'`/`'chat'` string are two encodings of the same fact, in the same row, with no code translating them.** Any `tf_peers` writer must land the string→int mapping somewhere, or the registry and the arms will disagree the first time they meet.
