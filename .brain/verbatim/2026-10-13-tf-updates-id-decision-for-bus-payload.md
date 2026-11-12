S1 PHASE 0 lane B — THE ID DECISION. Repo: /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The bus will carry an ID of the committed update row instead of the payload. The operator's verbatim says "the update from telegram is the incoming data that first comes to database and then its number of update plus other things gets passes to other places for doing the work … the update gets into redis and so on", and clause 9 of `.brain/missions/2026-10-10-structure-then-remove-generators.md:25` says "handleers will be events of redis carrying single id of update".

The verbatim does NOT say WHICH id. This lane gathers the evidence needed to decide, and recommends one. The decision itself gets written to `.brain/decisions.md` by another lane, with alternatives and a falsifier.

THREE CANDIDATES to evaluate against the ACTUAL schema and code:
(a) the `tf_updates` surrogate primary key;
(b) a content-derived id;
(c) the `(account_id, seq)` keyspace — this repo already fixed a defect where seq-less updates collided on a constant `(0,0)` key, so it is a KNOWN keyspace. Find that work: `timeout -k 5 60 grep -rniE "derivedKey|content.?derived|seq_less|seqLess|\(0, ?0\)" src/Teleframe/Ingest/ | head -30`.

ANSWER THESE, each with a command and file:line:

1. What is `tf_updates`' actual key? Read its migration and report the primary key, its columns, and which are unique. `timeout -k 5 30 grep -rn "primary\|unique\|->id()" src/Laravel/Migrations/*update*.php | head -25`

2. Is that id **stable** across re-ingest? This is the property that decides the question: if the same Telegram update arrives twice (a replay, a redelivery), does it get the same row id or a new one? Find the convergence/upsert logic: `timeout -k 5 60 grep -rniE "updateOrCreate|firstOrCreate|upsert|Converge|converge" src/Teleframe/Ingest/ src/Schema/Mirror/ | head -30`. Report the actual conflict target — which columns decide that two ingests are the same update.

3. Is there ALREADY a per-account monotonic update number the operator's phrase "its number of update" refers to? Look for `pts`, `pts_count`, `seq`, `update_id` on the Telegram side and what the mirror stores. `timeout -k 5 60 grep -rniE "\bpts\b|pts_count|\bseq\b" src/Schema/schema/mirror-catalog.json src/Laravel/Migrations/*update*.php | head -25`.

4. What would a consumer need to do with the id? Read the ONE real consumer (`src/Teleframe/Ingest/IngestConsumer.php:266` region) and the handler path (`src/Teleframe/App/AppTrigger.php:25-31`) and report: can each fetch by the candidate id with a single indexed lookup? Is the index there? `timeout -k 5 30 grep -rniE "index\(|->index|unique\(" src/Laravel/Migrations/*update*.php | head -20`

5. Does anything ALREADY carry an id across this boundary that we could reuse rather than invent? `timeout -k 5 60 grep -rniE "update_stored|UpdateStored|event_id|uuid" src/Teleframe/Ingest/Events/ | head -25` — report what `UpdateStored` carries.

RECOMMEND ONE, with: the candidate, the two rejected, the WHY in one line, and **what would make the recommendation wrong** (the falsifier). If the evidence genuinely does not settle it, say so plainly and name the single measurement that would settle it — do not manufacture a decision.

Return: the five answers with evidence, then the recommendation block (candidate · rejected · why · falsifier). No preamble.

I'll gather the evidence against the actual schema and code.

Evidence gathered. Five answers:

---

## 1. `tf_updates`' actual key — there is NO surrogate primary key

`src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:40-46`

```php
Schema::create('tf_updates', function (Blueprint $table) {
    $table->unsignedBigInteger('account_id');
    $table->integer('seq');
    $table->smallInteger('position');
    $table->string('constructor', 64);
    $table->primary(['account_id', 'seq', 'position']);
```

Columns: `account_id`, `seq`, `position`, `constructor`. **No `id()`, no auto-increment, no content hash column.** All ~20 `tf_updates_*` child tables ship the same three-column primary (`:96`, `:108`, `:114`, `:121`, `:128`, …). `mirror-catalog.json:2174-2177` declares the matching `"key": ["seq","position"]`.

Candidate (a) is **not available** — there is no surrogate PK to carry. Eloquent fakes one: `src/Teleframe/Mirror/Models/TfUpdate.php:32` sets `protected $primaryKey = 'account_id';` — a stand-in, with the real key only reachable via `childKey()` (`:117`).

## 2. Stability across re-ingest — the key IS stable, but it is derived, not stored

The conflict target is **the composite PK `(account_id, seq, position)`**, reached by an upsert. `src/Teleframe/Ingest/UpdateIngestor.php:1265-1284`:

```php
$digest = hash('sha256', $accountId.':'.$frameId);
$seq      = -1 - (((int) hexdec(substr($digest, 0, 8))) & 0x3FFFFFFF);
$position =       ((int) hexdec(substr($digest, 8, 8))) & 0x7FFF;
```

Stability is **deterministic by construction** — a pure function of `(account, identity)` (`:1242`: "re-delivered lands on the same probed key every time and upserts"). Three identity namespaces (`:222`, `:229`):

| Identity | Source | Where |
|---|---|---|
| `<ms>-<seq>` Redis stream entry id | the bus, via `withinFrame()` | `src/Teleframe/Bus/IngestConsumer.php:547` |
| `payload:<sha256>` | content, frameless direct ingest | `UpdateIngestor.php:1028` `contentIdentity()` |
| `response:<method>:<sha256>` | `ingestResponse()` | `UpdateIngestor.php:675` `responseIdentity()` |

The `(0,0)` collision defect is `src/Teleframe/Ingest/UpdateIngestor.php:541-548`; its regression test is `tests/Ingest/SeqLessFrameKeyedUpdateTest.php:159` (`test_two_bus_entries_carrying_the_same_payload_are_two_rows`) plus `tests/Ingest/SeqLessUpdateKeyCollisionTest.php`. The prior `MAX(seq)+1` attempt is documented as the defect it replaced (`SeqLessFrameKeyedUpdateTest.php:27`, `UpdateIngestor.php:1211`).

**Critical consequence:** for a seq-less update, the "id" is a **hash the database never sees**. It is not a column. Only the derived `(seq, position)` survives.

## 3. Is there already a per-account monotonic update number? NO

- `seq` is **the delivering container's seq**, not a per-update ordinal (`migration:14-18` docblock: "seq is the delivering container's seq (0 for the seq-less short dials)"). Containers carry many updates.
- `position` is a smallint ordinal **within one container**, 0–32767 (`UpdateIngestor.php:1267`). Not global, not monotonic across containers.
- `pts` / `pts_count` / `qts` / `date` are **per-update child columns**, not ids (`migration:105-114`) — and Telegram's `pts` is not strictly monotonic (it advances by variable steps, resets on `reset authorization`/`getDifference` catch-up).
- `tf_update_state` (`:293-301`) holds `pts/qts/date/seq/unread_count` for one account — that is the closest thing to "its number of update", but it is a **watermark that gets overwritten**, one row per account, not an identifier for any update.

## 4. What a consumer needs — index analysis

The one real consumer is `src/Teleframe/Bus/IngestConsumer.php:547` (not `:266` — the file is `src/Teleframe/Bus/IngestConsumer.php`; line 266 is inside `consumeOnce()`'s reclaim logic). The handler path is `src/Teleframe/App/AppTrigger.php:25-31`, which carries **only** `match` / `handler` / `priority` / `onOwn` — no id, no payload reference.

`tf_updates` has exactly **one** index: the composite PK. `grep -niE "index\(|->index|unique\("` over the migration returns nothing.

| Candidate | Single indexed lookup? |
|---|---|
| `(account_id, seq, position)` | **Yes** — direct PK seek. This is what `UpdateDispatcher.php:524` already does via `childKey()`. |
| `(account_id, seq)` | **Yes** — leftmost-prefix of the PK, returns the container's positions (small). |
| content hash / `update_id` column | **No — no index and no column exists.** Full scan. |
| `pts` | **No.** Not indexed, not unique, not monotonic. |

Note `UpdateDispatcher.php:446-455` already documents that Eloquent's scalar key is an unusable stand-in on this model and that a constant `(account_id, 0, 0)` "identifies the SLOT and not the update".

## 5. What already crosses the boundary — `UpdateStored` carries no id

`src/Teleframe/Ingest/Events/UpdateStored.php:53-58`:

```php
public function __construct(
    public readonly Model $model,
    public readonly int $accountId,
) {}
```

It carries the **whole Eloquent model** plus the account id. No `event_id`, no `uuid`, no bus entry id. The Redis stream entry id (`$entryId`) is available in `IngestConsumer` but is used **only** to hash the key — it is never persisted (`grep -iE "frame_id|frameId" UpdateIngestor.php` for column/insert/attribute returns nothing). It survives only in the dead-letter stream (`:658`).

So the id that already exists across the boundary **is** the composite key, reachable only by reading the model. Nothing reusable beyond that.

---

## RECOMMENDATION

**Candidate: (c), the `(account_id, seq, position)` keyspace** — the existing composite PK, carried as a three-part id, not as a scalar.

**Rejected — (a) `tf_updates` surrogate PK:** it does not exist. There is no `id()` column; the closest thing is `TfUpdate::$primaryKey = 'account_id'`, which is a documented stand-in that `UpdateDispatcher.php:446-455` already records as actively dangerous (it collapses every standalone update of an account onto one value). Adopting it would require a migration adding a surrogate to `tf_updates` **and all 20 `tf_updates_*` children** (their FKs are on the same three columns), plus losing the re-ingest stability that the deterministic hash derivation currently buys for free.

**Rejected — (b) content-derived id:** it is already half-implemented and only reachable off-bus. `contentIdentity()` (`UpdateIngestor.php:1028`) exists, but the bus path deliberately overrides it with the frame id (`IngestConsumer.php:547`) precisely so two byte-identical payloads stay two rows. Promoting it would reintroduce that fold, and it has **no column and no index** — every consumer read would be a full scan of `tf_updates`.

**Why, in one line:** (c) is the only candidate that is already the stored row's identity, already reached by one indexed lookup, and already stable under `xautoclaim` redelivery — so the bus carries a *reference to existing state* instead of a value that must be re-derivable at the consumer.

**Falsifier — what would make this wrong:**
1. **Position overflow or reuse.** `position` is `smallInteger` and `frameKey()` masks it to `[0, 32767]`. If real containers ever carry >32767 updates, or if `position` for the container path is assigned by a rule that can repeat within a seq, the key stops discriminating.
2. **A container-seq reuse.** If Telegram can redeliver a *different* container under a `seq` already seen for that account (e.g. `updatesTooLong` → `getDifference` replay, or a `seq=0` short-dial that collides with a real seq-0 container), then `(account_id, seq, position)` folds two distinct updates into one row — the exact `UpdateDispatcher.php:446` defect at a different site.
3. **Consumer needs a scalar.** If a downstream consumer (presence feed, relay terminal, Centrifugo) must address an update in a URL, a PSR-16 key, or a Redis field, a3-tuple is unusable and (c) has already lost — that is the one measurement that would flip this: **count the distinct consumers that need to address a single update by an external scalar, not by a model.**

**The single measurement that would settle the residual uncertainty:** on a real account's `tf_updates`, run `SELECT account_id, seq, COUNT(*) c, COUNT(DISTINCT constructor) FROM tf_updates GROUP BY account_id, seq` and confirm no `(account_id, seq)` group has a `constructor` set that would indicate two unrelated containers folded onto one seq — plus the max observed `position` per group, to confirm it stays well under 32767. If both hold on production-shaped data, (c) is settled; if either fails, the decision needs a new surrogate column and this lane's answer changes.
