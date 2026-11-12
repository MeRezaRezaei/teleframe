You are a READ-ONLY analysis subagent, child level L2, in the repo `/home/me/Documents/projects/teleframe`. You must NOT edit any file in that repo. You report findings; you do not land code.

# YOUR LEVEL CONTRACT
L2 owes: answer exactly the question asked, from the code, with file:line evidence. L2 must NOT: re-plan, widen scope into other families, propose migrations, or edit files. You may read anything; you may run bounded read-only commands.

# LAW 3 — EVERY COMMAND CARRIES A REAL TIMEOUT
Wrap every command: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, then move on. Never poll a log waiting for a run. Never run against MySQL, never set TELEFRAME_MYSQL=1, never read `.env`, never contact Telegram.

# THE QUESTION — ONE QUESTION, ANSWER IT EXACTLY

We are evaluating whether it is SAFE to widen the column `tf_dialog_filters.id` from `int` to `bigint` so that six child tables can carry FOREIGN KEY constraints to `tf_dialog_filters`.

The safety hazard we must rule out is: **can the mirror write path ever emit a child row of `tf_dialog_filters` whose parent reference `(account_id, id)` does NOT correspond to an existing `tf_dialog_filters` row?** If yes, adding the FK would break a real ingest. Specifically I need to know about the `(0,0)` sentinel question.

## Background: the `(0,0)` finding elsewhere (do NOT assume it transfers)

A prior lane (`TF-PEERS2`, decision D-021 in `docs/decisions.md`) proved for a DIFFERENT family that **an absent optional peer is STORED as `(account_id, 0, 0)` rather than omitted** — 38 `{base}_id BIGINT NOT NULL DEFAULT 0` sites (e.g. `saved_from_id`, `peer_id`). That made a `tf_peers` FK unusable because a registry of *resolved* peers has no `(0,0)` row.

`tf_dialog_filters` is NOT in that shape: its children's reference to the parent is the child's OWN `id` column, which is the dialog filter's Telegram id — not an optional peer pointer. So the question for THIS family is narrower and you must answer it from the code, not by analogy:

**Q1.** Find `MirrorFactDecomposer::decomposeChildren()` (likely `src/Teleframe/Mirror/` or `src/Schema/Mirror/`). Show the code that decides whether a `tf_dialog_filters` child row is emitted at all, and what value it puts in the child's `id`. Can a child row be emitted with `id = 0` (or any value that names no parent)?

**Q2.** Show `MirrorFactWriter::write()` (or whatever actually inserts the batch). Prove or refute: the parent fact row is always inserted BEFORE its children in the same batch, so a child can never be written before its parent. Give file:line for the ordering logic. If ordering is NOT guaranteed, say so plainly.

**Q3.** Search the whole write path for any place that writes a `tf_dialog_filters*` row **outside** the decomposer/writer pair — e.g. `UpdateIngestor` bare `updateOrInsert`s, artisan commands, backfill, tests fixtures in `src/`. List every write site you find with file:line.

**Q4.** Does anything ever write a `tf_dialog_filters` child row when the parent `tf_dialog_filters` row is ABSENT — e.g. on a partial update, a re-delivered shorter field vector, a "delete stale children" path, or a child whose parent got replaced? Look for the re-placement logic the migration docblock mentions ("if the filter row is re-placed under a shorter field vector, its old children must go with it").

**Q5.** `tf_dialog_filters` children include both 1:1 tables (`tf_dialog_filters_color`, `tf_dialog_filters_emoticon`, `tf_dialog_filters_title` — keyed `(account_id,id)`) and 1:N tables (`tf_dialog_filters_pinned_peers`, `tf_dialog_filters_include_peers`, `tf_dialog_filters_exclude_peers` — keyed `(account_id,id,position)`). Is there any path where a 1:N child row survives (or is written) while its parent row is deleted/replaced? Specifically check for any `SafeDelete` or delete-then-rewrite logic.

## HOW TO ANSWER

Read the actual code. Quote the decisive lines with `file:line`. If you cannot find a write path, SAY SO explicitly rather than assuming safety. A refuted "it is safe" is a good outcome.

You may run read-only greps and `php -r` snippets to confirm. You may boot the shipped dial in a throwaway script under `/tmp/codeg-acp/2691333-b6410efb/` if that helps you observe behaviour, but never write into the repo.

# RETURN FORMAT (be terse, this is a report)

1. **VERDICT:** CAN a `tf_dialog_filters*` child row be written whose parent `(account_id,id)` does not exist? YES / NO / UNCERTAIN.
2. **Q1..Q5 answers**, each with file:line evidence and a short quote of the decisive line.
3. **The `(0,0)` question specifically:** can `id = 0` occur on a `tf_dialog_filters*` child row? If you found no such path, name the code that makes it impossible.
4. **Any risk you found** that the migration author must handle (e.g. an existing row in a live DB that would violate the FK).
5. **What you could NOT determine** and why.

I'll start by locating the mirror write path files.

Now the DDL for the family and the writer ordering.

Evidence gathered. Report:

---

## 1. VERDICT

**NO** — on the post-widening schema, no code path in `src/` can emit a `tf_dialog_filters*` child row whose `(account_id, id)` has no parent. The `(0,0)` shape from TF-PEERS2/D-021 **does not transfer** to this family.

One mechanical divergence exists **today** and is *removed by the very widening being evaluated* — see §4.

---

## 2. Q1–Q5

### Q1 — What emits a child row, and what `id` it gets

`MirrorFactDecomposer::decomposeChildren()` — `src/Schema/Mirror/MirrorFactDecomposer.php:265`

- **Emission gate** (`:279-281`):
  ```php
  $value = $payload[$plain] ?? null;
  if ($value === null) {
      continue; // absent fact → no row (row existence = fact existence)
  }
  ```
  `$plain` is the child's own table-name tail (`:276`) — `title`, `pinned_peers`, `color`, … — matched against the wire field of the same name (`api_full.tl:1367`).
- **The child's `id` is copied from the already-decomposed parent row, never from the wire** (`childRow()`, `:507-515`):
  ```php
  if (in_array($column->name, $child->keyColumns, true)) {
      // Parent key travels into the child row — the FK that links them.
      if (array_key_exists($column->name, $parentRow)) {
          $row[$column->name] = $parentRow[$column->name];
      } else {
          $clues[] = "{$child->tfName}: parent key column '{$column->name}' missing from parent row — cannot link FK";
      }
  ```
  So `id` is **structurally incapable** of naming a parent other than the one in the same batch. It is not an optional peer pointer (contrast `fillPeerHalf()`, `:601-615`, where an unresolvable peer *is* stored as `0/0` — that arm is peer-only and never runs for this family; the resolved children carry `chat_id/user_id/channel_id` scalar columns, not peer halves).

Executed against the real resolver + real catalog (`/tmp/codeg-acp/2691333-b6410efb/probe_df.php`):

```
PARENT tf_dialog_filters key=["id"]
CHILD  tf_dialog_filters_title        parentTf=tf_dialog_filters positioned=false key=["id"]
CHILD  tf_dialog_filters_pinned_peers  parentTf=tf_dialog_filters positioned=true  key=["id"]
CHILD  tf_dialog_filters_include_peers …  CHILD tf_dialog_filters_exclude_peers …
CHILD  tf_dialog_filters_emoticon …   CHILD tf_dialog_filters_color …
#0 tf_dialog_filters            {"account_id":1,"constructor":"dialogFilter","id":42,…}
#1 tf_dialog_filters_title      {"account_id":1,"id":42,"text":"X"}
#2 tf_dialog_filters_pinned_peers{"account_id":1,"constructor":"peerUser","id":42,"position":0,"user_id":7}
#3 tf_dialog_filters_emoticon   {"account_id":1,"id":42,"emoticon":"abc"}
#4 tf_dialog_filters_color      {"account_id":1,"id":42,"color":3}
```

Note `tf_dialog_filters_title_entities` (the depth-2 grandchild) is **never emitted**: `childRow()` does not recurse (`MirrorFactDecomposer.php:342` — *"the row table is depth-2 today (`childRow()` does not recurse)"*), and it is absent from the resolved children list above. That whole table has **zero write sites in `src/`**.

### Q2 — Parent-before-child ordering: **guaranteed, twice over**

**Primary (structural, always on):** `decomposeChildren()` puts the parent at index 0 unconditionally — `MirrorFactDecomposer.php:268`:
```php
$rows = [['table' => $tfName, 'row' => $parentRow]];
```
Children are only `$rows[] = …` appended after (`:302`, `:311`). Confirmed by the probe output (`#0` is the parent).

**Secondary (engine-driven, only after the FK exists):** `MirrorFactWriter::write()` — `src/Schema/Mirror/MirrorFactWriter.php:667`:
```php
// PARENT-FIRST, BEFORE ANY ROW IS PLACED.
$rows = $this->parentFirst($db, $rows, $graph);
```
`parentFirst()` is a Kahn sort (`:979`) driven by **live declared FKs** (`parentTables()`, `:1161`, reads `getForeignKeys()`). **Today it is a no-op for this family** — all six depth-1 relations are `REFUSED` in `2026_10_04_000870…php:308-344`, so `tf_dialog_filters*` declares no FK and `$constrained` stays false (`:1008`). Once the FK lands, `parentFirst()` enforces the same order independently of the decomposer.

**Third path (the curated one) is also safe:** `UpdateIngestor::writeChildrenFromCatalog()` — `src/Teleframe/Ingest/UpdateIngestor.php:562-574` — calls `decomposeChildren()` and **drops `rows[0]`**:
```php
if ($row['table'] === $table) { continue; } // the parent — written above, by this class
```
Its only caller is `writeMessage()` (`:501`), whose `$table` is `tf_messages` / `tf_messages_service` only (`MESSAGE_TABLES`, `:139`; `writeMessage()` `:425`). **The dialog-filter family never goes through this path**, and where it does the parent was already `updateOrInsert`ed at `:484` before the children at `:501`.

### Q3 — Every write site for `tf_dialog_filters*` in `src/`

| Site | file:line | verdict |
|---|---|---|
| `MirrorFactDecomposer::decompose()` → rows | `src/Schema/Mirror/MirrorFactDecomposer.php:145`, `:215` | the only producer |
| `MirrorFactWriter::placeRow()` (`upsert`) | `src/Schema/Mirror/MirrorFactWriter.php:1435` | the only insert mechanism |
| `MirrorFactWriter::placeRow()` bare-insert fallback | `:1363` | unreachable here — `primaryKeyColumns()` finds the composite PK |
| `MirrorUpdateIngester::ingest()` | `src/Teleframe/Ingest/MirrorUpdateIngester.php:63-64` | decompose→write pair |
| `MirrorResultIngester::ingest()` | `src/Teleframe/Ingest/MirrorResultIngester.php:92-99` | decompose→write pair |
| `MirrorIngesterFactory::ingestNestedSources()` | `src/Laravel/MirrorIngesterFactory.php:419-428` | decompose→write pair |
| `MirrorChunkDecomposer::decomposeByCtor()` | `src/Schema/Mirror/MirrorChunkDecomposer.php:105`, `:115` | decompose only; `tf_dialog_filters` is not in the chunk envelope (`:81-84`) |

Exhaustive grep of every `insert(` / `upsert(` / `updateOrInsert(` in `src/` (excluding migrations/generated) returns **no other** writer touching a `tf_dialog_filters*` table. `UpdateIngestor`'s bare `updateOrInsert`s (`:484`, `:692`, `:922-981`) are scoped to `tf_messages`, `tf_messages_service`, `tf_updates*`. Models under `src/Teleframe/Mirror/Models/TfDialogFilter*.php` declare `$table` only and are hydration targets.

Routing evidence: `mirror-catalog.json:489-494` declares the sole source `{"ctor":"updateDialogFilter","field":"filter"}` with **no `context` fields**, and `MirrorNestedSourceWalker::walk()` (`:74-99`) returns the nested `DialogFilter` object as the fact payload with no id overlay. When `filter` is absent (the field is `flags.0?DialogFilter`), the walker `continue`s (`:76-78`) — **no row at all**.

### Q4 — Child written while parent absent (partial update / shorter vector / replacement)

**No.** Empirically, with the real decomposer:

```
== no-id      parent row WITHOUT id; children WITHOUT id
   CLUES ["tf_dialog_filters: keying column 'id' missing from payload — cannot place the fact",
          "tf_dialog_filters_title: parent key column 'id' missing from parent row — cannot link FK", …]
== short-vec  {"id":9}, no children  → parent row only
== bad-ctor   CLUES ["constructor 'dialogFilterBogus' is not in catalog ctors — cannot place the fact"]  → 0 rows
```

A missing `id` cannot reach the database: `placeRow()` refuses any row that cannot cover its live primary key — `MirrorFactWriter.php:1383-1387`:
```php
return "{$table}: row cannot cover its primary key (…). — row skipped, not stored under a fabricated key";
```
The parent `tf_dialog_filters` PK is `(account_id, id)` (`2026_09_29_000100…php:275`), children `(account_id,id[,position])` — so an `id`-less child is declined exactly as the `id`-less parent is.

**On the migration docblock's re-placement claim** (`2026_10_04_000870…php:176-178`: *"if the filter row is re-placed under a shorter field vector, its old children must go with it"*) — **no such purge exists in the code.** `UpdateIngestor::deleteUpdateChildren()` (`:896-905`) is hard-scoped to the 17 `tf_updates_*` tables (`UPDATE_CHILD_TABLES`, `:115-133`); `SafeDelete` is hard-scoped to `tf_messages*` (`MESSAGE_PARENT_TABLES` `:132`, `MESSAGE_CHILD_TABLES` `:82`); `TtlJanitor::TTL_TABLES` (`:24-29`) is **empty**. So children accumulate stale rows under a still-present parent. That is a *freshness* defect, not an FK hazard — the migration author should know the sentence describes behaviour that is not implemented.

### Q5 — 1:N child surviving a parent delete / SafeDelete

**No delete of `tf_dialog_filters*` exists anywhere in `src/`.** Zero hits for `delete()` on any of the eight tables; the only deletes in the ingest path are `tf_messages*` (`SafeDelete.php:202-243`), `tf_updates*` (`UpdateIngestor.php:899-903`), `tf_message_search` (`MessageSearchIndexer.php:329/366/395`), and the empty TTL sweep. Consequently:

- a 1:N child cannot outlive a parent delete **from this codebase** — nothing deletes the parent;
- but `ON DELETE CASCADE` (the migration's `:452-455`) will therefore be **exercised only by an external/manual delete**, and the "delete stale children" re-placement path is a no-op. That is the honest inverse of what the docblock claims.

---

## 3. The `(0,0)` question specifically

**`id = 0` can occur on a `tf_dialog_filters*` child row — and it is still FK-safe**, because `id = 0` occurs on the **parent row in the same batch**:

```
== id-zero  (payload ['_'=>'dialogFilter','id'=>0,'color'=>3])
   tf_dialog_filters        {"account_id":1,…,"id":0,…}
   tf_dialog_filters_color  {"account_id":1,"id":0,"color":3}
```

Both rows are written under `(account_id, 0)`, so the FK resolves. What makes `0` harmless here and lethal for `tf_peers` is precisely that this family's parent reference is **the parent's own key, copied from the parent row** (`MirrorFactDecomposer.php:509-510`), rather than a peer pointer resolved independently (`fillPeerHalf()`, `:601-615`, which deliberately stores `0`).

`id = 0` on a child **with no `(account_id,0)` parent** is impossible:
- the child inherits `id` from `$parentRow` or the column is omitted + a clue is raised (`:507-513`);
- an omitted PK column makes `placeRow()` decline the row (`:1383`);
- a bogus `id` makes `decompose()` return **zero** rows for the whole fact (`:150-155`).

---

## 4. Risks the migration author must handle

1. **Pre-widening divergence (the only real orphan mechanism, and the widening closes it).** `write()` catches `QueryException` **per row and continues** (`MirrorFactWriter.php:721-756`, `valueClues` arm at `:732-756`). So if the **parent** row insert is rejected while the **child** row succeeds, you get an orphan. The only structural divergence today is integer width: `tf_dialog_filters.id` is `integer` (`:263`) and every child `id` is `bigInteger` (`:280, 288, 312, 326, 340, 354, 362`). An `id` above 2³¹-1 gives the parent MySQL 1265 (row skipped, `valueClue`) while the child inserts cleanly → orphan. Widening the parent to `bigint` removes exactly this divergence; do **not** ship the FK before the widening. (Likelihood is very low — Telegram folder ids are small — but the path is unguarded.)
2. **`constructor text` NOT NULL, no default** on `tf_dialog_filters` (`:264`). It is always populated by `decompose()` for a catalogued ctor (`:166-168`), so this is not reachable — but it is the same class of risk (parent-only constraint, child has no equivalent).
3. **Existing rows.** I could not query MySQL (instructed not to). Before the `ALTER`, run the FK's own pre-flight: any pre-existing `tf_dialog_filters_*` row whose `(account_id, id)` is absent from `tf_dialog_filters` will make `ADD CONSTRAINT` fail outright. The highest-probability source of such rows is **exactly mechanism (1)** above plus any hand/backfill-written rows.
4. **Docblock claims that no code implements**: the "re-placement under a shorter field vector, its old children must go with it" purge (Q4) and, consequently, any real exercise of `ON DELETE CASCADE`. `ON DELETE CASCADE` on this family is currently untested by the ingest path because nothing deletes a `tf_dialog_filters` row.
5. **`tf_dialog_filters_title_entities` has zero writers.** The depth-2 leg lands an FK on a table nothing fills, so its cascade behaviour is likewise unexercised in production.

---

## 5. What I could NOT determine

- **Live-DB row contents.** I did not run MySQL (per instruction). Whether a real database already holds an orphan child row is unmeasured; the pre-flight query in §4.3 must be run by the migration author.
- **`dialogFilterDefault` in practice.** `api_full.tl:1368` declares it fieldless (no `id`, no `title`, no peers), so it decomposes to a parent row that `placeRow()` declines. I verified the *code* consequence, not whether Telegram ever delivers it on this account's traffic.
- **Concurrency.** Two writers racing on the same `(account_id, id)`: `upsert()` is atomic and both rows carry the same `id`, so the FK cannot be violated by a race — but I did not test it.
