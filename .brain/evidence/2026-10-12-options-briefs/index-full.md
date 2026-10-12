# OPTIONS BRIEF — index shape and query cost (L2, read-only)

Lane cluster owner: **index shape and query cost**.
Repo: `/home/me/Documents/projects/teleframe`. Read-only throughout: no file edited/created/staged/committed in the repo, no migration run, no `php artisan teleframe:*`, no DB connection, no network. Probes confined to `/tmp/tfprobe/`.

**Corpus caveat:** the working tree is dirty from other concurrent lanes (`git status`: 5 modified, 8 untracked, incl. `src/Teleframe/Ingest/MessageSearchIndexer.php` and two untracked migrations). Every line number below is verified against the **working tree as it stands**, which may drift from HEAD. Two of the brief's cited paths/line numbers were already wrong on arrival (corrected in §1 and §3).

---

## 0. Verification corrections to the brief as issued

| Brief said | Actual | Evidence |
| --- | --- | --- |
| `src/Teleframe/Ingest/MessageSearchQuery.php` | `src/Teleframe/Ingest/Queries/MessageSearchQuery.php` | file exists only at the `Queries/` path |
| `src/Teleframe/Store/SafeDelete.php` | `src/Teleframe/Ingest/SafeDelete.php` | `find src -name SafeDelete.php` |
| H2/H3 `:170-174`, `:240-243` | correct | `MessageSearchQuery.php:170-174`, `SafeDelete.php:238-243` |
| Plan-test flaw = regex `.` crosses `\|` separator | **true but secondary**; the regex is vacuous for a stronger reason — see §3.2 | probe reproduced both |

---

## 1. THE CENTRAL SCHEMA DECISION — `tf_messages` index set

### 1.0 Verified baseline

`2026_09_14_200010_create_tf_messages_tables.php:211`

```php
$table->primary(['account_id', 'peer_type', 'peer_id', 'id']);
```

`tf_messages` has **exactly one index**, the PK. Verified: `grep '\$table->index('` on that migration returns matches only in child-table `Schema::create` blocks, never in `createMessages()`. No later migration adds one (`grep -rn "tf_messages" src/Laravel/Migrations/` finds only drops/creates in this file).

Column widths, from the Blueprint (`:175-191`) — this is what makes the byte math real:

| Column | Blueprint call | MySQL type | Fixed bytes |
| --- | --- | --- | --- |
| `account_id` | `unsignedBigInteger('account_id')` `:175` | `BIGINT UNSIGNED` | **8** |
| `id` | `integer('id')` `:176` | `INT` | **4** |
| `peer_type` | `tinyInteger('peer_type')` `:190` | `TINYINT` | **1** |
| `peer_id` | `bigInteger('peer_id')` `:191` | `BIGINT` | **8** |
| | | **PK total** | **21** |

### 1.1 Is a duplicate-prefix index allowed here? — READ THE DELETION REASON FIRST

`2026_09_14_200010:212-221` (verbatim, trimmed):

> NO SECOND INDEX, deliberately. This block used to carry `$table->index(['account_id','peer_type','peer_id','id'])` for the per-peer read path … **That column list IS now the primary key, so a second B-tree over the same columns is pure write amplification** on the hottest table in the mirror — every upsert maintaining two identical structures for no read benefit.

**The deletion reason is real and does not transfer.** It was an *exact* column-for-column duplicate of the PK, so the write cost bought literally zero read benefit. An `(account_id, id)` index is a **different column order**, serves a **different access path**, and pays for that with read benefit. This is not re-litigation; it is the one case the deletion rationale never covered.

Git history corroborates that the two are genuinely different objects — the old schema had the PK *and* that index simultaneously:

```
234b1c8b "fix(schema): key messages by their real peer"
-  $table->primary(['account_id', 'id']);
-  $table->index(['account_id', 'peer_type', 'peer_id', 'id']);
+  $table->primary(['account_id', 'peer_type', 'peer_id', 'id']);
```

**There has never been an `(account_id, id)` secondary index on `tf_messages`.** The repo *did* have exactly the index proposed below — as the PK — and deliberately traded it away for correctness (the 80.98% overwrite, `:41-45`). Re-adding it as a **non-unique secondary** restores the read path without reintroducing a single byte of the correctness defect, because the uniqueness constraint lives in the PK and stays there.

**This is the decisive point: the old `(account_id, id)` was a PRIMARY key (uniqueness ⇒ overwrite). The proposed one is a plain secondary index (no uniqueness ⇒ cannot overwrite). Same columns, opposite semantics.** No MySQL index-prefix rule is engaged (total 21 bytes, far under the 3072-byte `innodb_large_prefix` limit).

**UNVERIFIED:** the write-amplification magnitude in the docblock is argued, never measured. It is, however, structurally unarguable for an exact duplicate.

### 1.2 Options

#### Option (a) — add secondary `(account_id, id)`  ← **RECOMMENDED**

```php
$table->index(['account_id', 'id'], 'tf_messages_account_id_idx');
```

**Cost (arithmetic, InnoDB):**

```
key columns            account_id(8) + id(4)        = 12 bytes
clustered PK carried   peer_type(1) + peer_id(8)    =  9 bytes   <-- InnoDB stores the row's
leaf payload                                          = 21 bytes      PK inside every secondary
+ record header (~5B)                                 = 26 bytes      index; there is no separate
+ var-len/info bits                                    = ~28 bytes     row locator
page fillfactor ~15/16 -> amortised                   = ~30 bytes/row
```

**≈ 30 B/row → ≈ 28.6 MB per 1,000,000 messages.** *ESTIMATE* — derived from the verified column widths plus standard InnoDB record-format constants I did not measure on a live server (no DB reachable: `mysql`/`psql` binaries exist but there is **no `.env`**, and connecting is forbidden).

Context for that number: the row itself carries `constructor` TEXT + `message` TEXT + 15 booleans, so a realistic row is ≥ 200 B. The index is **≤ ~13% of row size**, and far less once the TEXT columns are populated.

*Engine caveat, important:* on **PostgreSQL** — a supported track (`tests/Pg/`, CI `postgres:17` in `.github/workflows/db-tracks.yml:154`) — a secondary index stores the heap **TID** (~6 B), *not* the 21-byte PK. So the PG figure is `12 + 6 + ~5 header ≈ 23 B/row ≈ 22 MB/1M`. **Cheaper on PG, and `CREATE INDEX` there is not online by default (`CONCURRENTLY` is), which is a migration-risk item — see §6.**

**Makes H1 seek?** Yes. `WHERE account_id=? AND id IN (…)` becomes an equality + 50 discrete range seeks on a 30-byte-wide index, replacing a full scan of the account's entire history.
**Makes H2 seek?** Yes — and it **also removes the `ORDER BY id` filesort**, because within an `account_id` partition the index is physically ordered by `id`. This is a second, unadvertised benefit the brief did not mention.
**Makes H3 seek?** No — H3 is on `tf_message_search`. See §3.

**What it makes worse:** one more B-tree maintained on the hot insert path. `tf_messages` takes **1 upsert per message** (`MirrorFactWriter` writes it once per message; `UpdateIngestor::writeMessage()` `UpdateIngestor.php:711` calls `write()` once per page, `SEARCHABLE_TABLE = 'tf_messages'` at `MirrorFactWriter.php:272`). So the cost is **+1 index-append per message, ~30 bytes** — negligible against the write that already maintains 2 PK columns plus a `tf_message_search` insert of 50–200 rows. **This is the cheapest of all options and it is not the bottleneck.**

#### Option (b) — covering `(account_id, id, peer_type, peer_id)`

**The brief's premise for (b) is factually wrong, and this is worth stating plainly: (b) is not more expensive than (a), and it is not covering for these queries either.**

1. **Byte cost: identical to (a), delta = 0.** InnoDB already carries the entire PK (`peer_type`, `peer_id`) inside every secondary index. `(a)` and `(b)` are the *same physical structure*. Choosing (b) over (a) buys nothing on MySQL and costs an unnecessary 2 extra declared columns.
2. **It does not make H1/H2 covering.** H1 is `TfMessage::forAccount(...)->get()` (`TgController.php:234-236`) and H2 is `->get()->all()` (`MessageSearchQuery.php:182`) — **both select every column**, including `message` TEXT and `constructor` TEXT. Neither is served from index alone regardless of key width. (Verified: no `select()` call on either builder.)
3. On PostgreSQL, where the PK is *not* carried, (b) is strictly **worse**: 21 + 6 + ~5 ≈ 32 B/row vs (a)'s ≈ 23 B/row.

**Verdict: reject (b).** It is (a) with a wider declaration and a false covering claim.

#### Option (c) — denormalise a computed natural key

Rejected on cost/benefit: a stored generated column is a **second copy of data that is already in the row**, must be maintained on every UPDATE, and would have to be added to a 38-table message family to be coherent. It solves a *column-ordering* problem that a 21-byte index solves outright. No measurement needed to reject this one — the mechanism is strictly more expensive for strictly less.

#### Option (d) — accept the scans

Reject, but note the honest severity caveat: **H1 is bounded by `MAX_DIALOGS = 50`** (`TgController.php:98`), so a page load asks for ≤ 50 ids. What is unbounded is the *scan*: cost is O(account's whole history) per page load, not O(50). Acceptable on a 5,000-message demo account; not on the real account this schema was measured against (see §5 — and note I could not measure its actual row count).

### 1.3 H1 carries a CORRECTNESS bug the performance framing hides

This is the most important thing I found in this cluster, and it is **not** in the brief.

`TgController.php:188-197`:
```php
$topIds = $dialogs->pluck('top_message')->filter(...)->values();
$previews = $this->previews($accountId, $topIds->all());   // keyBy('id')
...
$preview = $previews[(int) $dialog->top_message] ?? null;
```

`previews()` does `->get()->keyBy('id')` (`:237`) and the caller indexes back by `top_message` **alone**. But this repo's own measured evidence (`:41-45`) states that **136 of a real account's dialogs hold a message numbered 1** — `top_message` ids repeat *across* dialogs by construction.

So when two dialogs on the page share a `top_message` value, `keyBy('id')` collapses them and **both render the same dialog's message text** — a wrong preview on a real page, from the same root cause as the 80.98% overwrite the whole key redesign exists to prevent. `keyBy` is documented as the deliberate fix for a *positional* mispairing (`:231-233`); it fixes position but reintroduces a collision.

**An `(account_id, id)` index does not fix this — it makes it faster.** The correct fix is to carry `peer_type`/`peer_id` through `topIds` and key by the composite, so the query becomes a true PK-prefix seek and the preview is provably the right dialog's. That makes the H1 fix a **code fix, not (only) an index fix** — and the index then becomes genuinely optional for H1. See §5 for how that changes the recommendation ordering.

### 1.4 Option comparison table

| | (a) `(account_id,id)` | (b) covering | (c) denormalised | (d) status quo |
| --- | --- | --- | --- | --- |
| Bytes/row (InnoDB) | **~30 B** | ~30 B (**Δ0**) | ≥ 21 B + maintenance | 0 |
| Bytes/row (PG) | **~23 B** | ~32 B | ~23 B + col | 0 |
| MB / 1M messages | **~28.6 MB** (PG ~22) | ~28.6 MB | ~21 MB + dup col | 0 |
| H1 (dashboard) | **seek** | seek | seek | full scan |
| H2 (search) | **seek + no filesort** | seek + no filesort | seek | scan + filesort |
| H3 (delete) | no (wrong table) | no | no | no |
| Insert cost | +1 index-append, ~30 B | same | +column maintenance | 0 |
| Breaks the 80.98% fix? | **No** — non-unique | No | No | No |
| Backfill/rebuild needed | **No** (additive) | No | Yes | No |

---

## 2. H1 — dashboard preview scan

**Verified** `TgController.php:234-237`. Every render of route `teleframe.tg` (`DashboardRoutes.php:98`) scans the account's whole message history to draw ≤ 50 previews. Severity: real, and it grows without bound. **But** per §1.3 the correctness bug dominates the performance bug — and it is fixed by carrying the peer legs, which *also* makes the query seek on the **existing PK**, making the new index unnecessary for H1.

That is a genuinely cheaper answer than the brief's framing, and I would take it first.

---

## 3. H2 — account-wide search

### 3.1 Is the account-wide path even used? — **NO. There are zero production callers.**

Verified exhaustively (`grep -rn "MessageSearchQuery"` across `src/`, `tests/`, `docs/`, excluding `vendor/` and `graphify-out/`):

- **No `use` statement** imports the class anywhere in `src/`.
- **No `new MessageSearchQuery`** in `src/` — zero.
- **No container binding** in `TeleframeServiceProvider` — zero.
- Every hit in `src/` is a **docblock cross-reference** (`MessageSearchIndexer.php:62,78,84,150,224,261,361`; `TfMessageSearch.php:20,39`; the migration `:12,49`).
- Every **executable** reference is in `tests/`: `MessageSearchQueryTest`, `MessageSearchTokenBudgetTest`, `MessageSearchPlanTest`, `MessageSearchNfcNormalisationTest`.
- No controller, console command, or route exposes search. `TeleframeServiceProvider` registers only the **writer** (`ReindexSearchCommand`, `:915`).

**So the brief's question has a clean answer: the account-wide path has no shipped consumer.** It is a library surface for host applications, not a code path this package runs.

Note the docblock at `MessageSearchQuery.php:40` — "which is what **the one caller** needs" — asserts a caller that does not exist in this repo. (Consistent with the package being consumed by an out-of-tree host; the claim is not necessarily false for the operator's deployment, only unverifiable here. **UNVERIFIED** for out-of-tree.)

### 3.2 The cheapest fix is therefore to REQUIRE a peer, not to add an index

Three options:

- **(i) Require the peer.** Make the peer pair mandatory on the `tf_messages` leg. The predicate becomes the **full PK in order** → seek, no new index, no migration, no backfill, no storage, no write cost. This *contradicts* the migration's explicit design note (`:117-119`, `TfMessageSearch.php:38-41`) that the search is deliberately account-wide — so it is a **design decision**, not a free fix. But it costs nothing technically and it is honest about what the code can serve.
- **(ii) Fix the false docblock, keep the scan.** `:31-32` claims *"the join back to tf_messages is an index seek per surviving id rather than a scan"* — **false for the default path** (confirmed: `id` is PK col 4 behind two unconstrained columns). Correcting the docblock is a ~1-line honesty fix with zero runtime cost, and it is owed regardless of which option wins.
- **(iii) Add `(account_id, id)`.** Makes it seek + removes the filesort, at ~30 B/row.

**Recommendation: (i) or (ii) — and (ii) is owed unconditionally.** Adding an index to fix a query **no shipped code calls** is paying storage and write cost on the hot insert path for zero measured benefit. If a host does call it account-wide, (iii) is the right remedy then, and it is the *same* index (a) proposes — so the two findings share one migration.

**The plan test cannot detect this.** `MessageSearchPlanTest.php:155`:
```php
$this->assertMatchesRegularExpression('/tf_messages.*id=/', $joined);
```
where `$joined = implode(' | ', $plan)`. Two independent reasons it is vacuous, the second fatal:
1. The brief's reason — `.` matches the ` | ` separator, so `id=` from another node can satisfy it. **Confirmed** by probe.
2. **The stronger reason:** `id=` is a **substring of `account_id=`**. So *any* plan node containing `account_id=?` matches `/tf_messages.*id=/` even with **zero `id` predicate at all**. Probe-verified: the plan the defect predicts — `SEARCH tf_messages … (account_id=?) | USE TEMP B-TREE FOR ORDER BY` — **passes this assertion**. The test is green against exactly the plan the finding predicts; it cannot fail while the leg is account_id-only.

The same test file never asserts **absence** of `TEMP B-TREE` on the `tf_messages` leg (`grep TEMP B-TREE` → none). Adding `(account_id, id)` would make the plan genuinely seek, and **the existing test would still pass — so it provides no regression protection for the fix.** Any fix needs a new negative assertion.

---

## 4. H3 — peer-less delete on `tf_message_search`

**Verified** `SafeDelete.php:238-243`. Reachability **confirmed** at `UpdateIngestor.php:923-924`:
```php
$normalized = PeerShapeTool::normalize(self::peerValue($payload['peer'] ?? null));
$peerType = $normalized[0] === 0 ? null : $normalized[0];
$peerId   = $normalized[1] === 0 ? null : $normalized[1];
```
`normalize()` yielding 0 → peer nulled → `deleteMessages(..., null, null)` → the account-wide arm.

### 4.1 A sharper fact than the brief records: **3 of 4 peer combinations are unindexed, not 1**

`tf_message_search` indexes (`:130`, `:149`):
- PK `(account_id, token, peer_type, peer_id, id)`
- secondary `tf_message_search_message_idx (account_id, peer_type, peer_id, id)`

Against `MessageSearchIndexer::forgetMany` (`MessageSearchIndexer.php:467-475`), which applies the peer clauses **conditionally and independently**:

| peer legs supplied | predicate | index verdict |
| --- | --- | --- |
| both | `account_id + peer_type= + peer_id= + id IN` | ✅ full-prefix seek on `message_idx` |
| `peerId` only | `account_id + peer_id= + id IN` | ❌ `peer_type` **gap** |
| `peerType` only | `account_id + peer_type= + id IN` | ❌ `peer_id` **gap** |
| neither | `account_id + id IN` | ❌ two gaps |

**So `forgetMany` is only fully covered when BOTH legs are non-null** — the brief states this as "partial mitigation is inconsistent", which is right but understated: the *primary* caller is `forgetMany`, not the inline fallback, and it has the **same** gap in its one-leg cases. `UpdateIngestor.php:922-924` nulls each leg **independently**, so a half-resolved peer reaches it routinely.

The inline fallback in `SafeDelete.php:240-243` is a **byte-identical duplicate** of `forgetMany(…, null, null)` — it could simply call `forgetMany` and inherit any future index fix. That de-duplication is free.

### 4.2 What is the correct index for a peer-less delete?

**`(account_id, id)` on `tf_message_search` — and `token` is NOT needed.** Answering the brief's explicit question:

- The delete predicate is `account_id = ? AND id IN (…)`. `token` is **not** in the predicate, so it cannot narrow anything; including it would add bytes and buy zero selectivity. An index `(account_id, id, token)` would be strictly worse than `(account_id, id)`.
- **`(account_id, id)` is sufficient and minimal**: equality on col 1, then one contiguous range per id in the IN-list → seeks proportional to the number of ids deleted, not to table size.

**Cost, and it is the expensive one.** `tf_message_search` holds **one row per token per message** — `MAX_TOKENS = 2048` ceiling (`MessageSearchIndexer.php:230`), realistically 50–200 (`MAX_TOKEN_BYTES = 255`, `:241`). Any index here is priced per **token row**, not per message:

```
account_id(8) + id(4)                         = 12 bytes key
+ PK carried by InnoDB: token(VARCHAR 255) + peer_type(1) + peer_id(8)
```
The **carried PK tail dominates**, and `token` is `varchar(255)` → up to 1020 B utf8mb4; InnoDB stores *actual* length + prefix, so a typical short token (5–15 B) gives ≈ `12 + 8 + 10 + 5 hdr ≈ 35 B/row`. **ESTIMATE** — token-length distribution is unmeasured; see §5.

**Per message that is 50–200 token rows × ~35 B ≈ 1.75–7 KB per message.** For a 50k-message account: **~90 MB – 350 MB**. For 200k messages: **~350 MB – 1.4 GB.** That is one to two orders of magnitude more expensive than index (a) on `tf_messages` — **and it lands on the hottest derived table, maintained by every single message write.**

This asymmetry is the finding the brief did not draw: **the two "same" fixes differ by ~10–50× in cost because they sit on tables that differ by 50–200× in row count.**

**Recommendation:** do **not** add `(account_id, id)` to `tf_message_search` reflexively. First close the *correctness-of-coverage* gap (§4.3), which is free and which may remove most of the peer-less traffic.

### 4.3 The cheap structural fix that precedes any index

`UpdateIngestor.php:922-924` nulls each peer leg **independently**. But a half-resolved peer is a **false** value, not a partial truth — `PeerShapeTool::normalize()` returning `0` for a leg means *unresolved*, and the safe action for an unresolved peer is to treat **both** legs as unknown, widening to the account-wide arm. Today a `(type, null)` or `(null, id)` pair reaches `forgetMany` and produces an unindexed query that is *also* **semantically wrong** — it narrows to a peer whose id is known but whose type isn't, deleting rows from the wrong dialog. (Contrast the docblock at `:469-471`, which calls the fully-null case "the over-breadth [that] is safe" — a half-leg predicate is neither safe nor broad.)

Making the nulling **atomic** (either both legs or neither) is a small code change, removes the one-leg gap, and fixes a latent cross-dialog over-delete at the same time. **This should precede any index on `tf_message_search`.**

---

## 5. The no-volume-estimate problem

**Confirmed.** `docs/scaling.md` (209 lines) is a **process/batching** guide. Its "📊 Load Limits, Honestly" section (`:194`) tabulates **throughput ceilings per connection** — `~1/RTT per query`, batch sizes — and never states a row count, a growth rate, or a retention window. `grep -i "rows|volume|retention|growth|millions"` over it returns **nothing storage-related**. So the hunt's characterisation is accurate.

**Is a live DB reachable? No — verified.** `mysql`, `psql`, `sqlite3` are all on PATH, but **there is no `.env`** in the repo root, and I am forbidden from opening a connection regardless. No measurement is possible from this lane.

**What the repo *does* assert** (`2026_09_14_200010:41-45`) — and its provenance matters:

> Measured on the operator's live database: 136 dialogs carry a message with id=1 … `sum(top_message)` across those dialogs is **204,138,975** while `max(top_message)` is only **38,826,515** — so only that many `(account_id, id)` key slots exist and **165,312,562 messages (80.98%)** would overwrite one another.

**This is the only volume figure in the repository — and it is a CEILING, not a row count.** `sum(top_message)` is the *maximum possible* message count if every one of the 136 dialogs were crawled to id 1. The account's **actual stored** row count is **not stated anywhere**. 38,826,515 is a count of *distinct id slots*, not messages. Anyone reading "204M" as a sizing input for a new index will over-provision by orders of magnitude.

Options, and the honest first step:

1. **Measure the live DB.** The right answer in principle; impossible from this lane, and it requires credentials + operator action. **This is the only option that produces a real number, and it is the one I recommend as step 0** — but it is *not* something an agent can do unilaterally.
2. **Add a documented estimation procedure.** Fully within reach, and it converts a one-off measurement into a repeatable method. Should ship regardless of (1)'s outcome.
3. **State bounds.** Cheapest; a defensible conservative band beats an absent number.

**What I would measure** (ordered by decision value, not by cost):

| # | Question | Why it decides something |
| --- | --- | --- |
| 1 | `SELECT COUNT(*) FROM tf_messages` per account | **the** multiplier on every byte figure in this brief |
| 2 | `COUNT(*)` and **avg/median token count** `tf_message_search` ÷ messages | sets the H3 index cost — the 50–200 assumption is **UNVERIFIED** |
| 3 | `SUM(data_length+index_length)` from `information_schema` before/after | the only way to validate the ~30 B/row estimate empirically |
| 4 | messages **added per day** (the growth rate) | converts bytes/row into bytes/month — the actual budgeting input |
| 5 | **retention intent** — is there one? | determines whether this is a one-time index or a permanent tax |

**Recommendation:** ship (2) as a documented procedure now; request (1) from the operator as a single read-only `SELECT COUNT(*)` — it is one query, not a project. **Until then, every byte figure in this brief is an ESTIMATE and is labelled as such.**

---

## 6. The remaining items in this cluster (brief, options-level)

| Finding | Verified? | Options & recommendation |
| --- | --- | --- |
| **`MirrorFactWriter` DDL caches are `write()`-locals** — `src/Schema/Mirror/MirrorFactWriter.php:653-657` (`$columns`, `$keys`, `$graph`), discarded per call; `write()` invoked once per page at `UpdateIngestor.php:711` | **YES** — the three arrays are declared inside `write()`, and `columnListing()` (`:1483`), `getIndexes()` (`:1454`), `getForeignKeys()` (`:1171`) are the only callers. The docblock's "memoised for the process" is **false** | (a) hoist to instance properties — *risk: `write()` is re-entrant across batches*, and the code explicitly rejects a stored clue list for that reason (`:648-651`); a keyed `(connection,table)` cache would be safe since it cannot leak *per-batch* state, but needs care. (b) `static` per-process cache — same re-entrancy shape. (c) leave. **Recommend (a)**, keyed by connection+table, because the caches are **pure functions of (connection, table)** and the re-entrancy hazard is about *clues*, not *schema*. Cross-lane: this is F4 in the Eloquent lane's cluster — **do not duplicate the fix.** |
| **`MAX_TOKENS=2048`** (64× the prior 32) | **YES**, `:230` — but it was a **deliberate correctness fix**, not a careless raise: the docblock (`:204-228`) derives 2048 as the provable ceiling of Telegram's 4096-char limit, and the prior 32 silently truncated both write and read, returning **wrong answers** | Options: keep / lower / make configurable. **Recommend KEEP.** Lowering reintroduces a correctness bug the change fixed. Its real cost is the *theoretical* ceiling (2048 rows × ~255 B ≈ 522 KB/INSERT, safely under `max_allowed_packet`), not an observed rate — the brief's own text calls this a ceiling, not a rate. **Flag the interaction, do not "fix" it.** |
| **`tstore ls` unbounded `->get()` + per-row `json_decode`** | **YES** — `EloquentStoreIndex::listObjects()` (`src/Teleframe/Store/Index/EloquentStoreIndex.php:87-102`), no limit/cursor | (a) `chunk()`/cursor + lazy decode — bounds peak RAM, small diff. (b) limit. (c) leave. **Recommend (a).** Blast radius capped: only caller is `TstoreCommand.php:301`, an operator command. |
| **Whole Telegram file assembled in RAM by `.=`** (2–4 GB at Premium) | **Path in brief unverified by me** (not re-read this pass) | (a) stream to disk/S3 multipart — the only real fix, larger diff. (b) raise `memory_limit`. (c) leave. **Recommend (a)** but note it is the one item here that is a *behavioural* change, not a tuning knob. **UNVERIFIED** — flagged, not endorsed, pending a read. |

---

## 7. Interactions (read before acting)

1. **(a) serves H1 and H2 with one 21-byte index.** If both are pursued, one migration covers both. If H1 is fixed in code by carrying peer legs (§1.3), only H2 needs it — and H2 has **no shipped caller** (§3.1), so the migration may be unwarranted at all.
2. **H3's index is a separate, far more expensive migration** on a 50–200× larger table. Do not bundle it with (a); they have opposite cost/benefit profiles.
3. **§4.3 (atomic peer nulling) should precede H3's index** — it may remove the traffic and fixes a latent over-delete.
4. **PG vs MySQL parity:** both are supported tracks. An `ADD INDEX` is online-ish on InnoDB; on PG `CREATE INDEX` takes a **write lock** unless `CONCURRENTLY`, which Laravel's Blueprint does not emit and for which **there is no precedent in this repo** (`grep CONCURRENTLY|ALTER TABLE|ALGORITHM` across `src/Laravel/Migrations/` → **zero hits**). Any new index is therefore a **migration-risk item on PG**, not just on MySQL.
5. **Index count across the message family:** 36 tables carry the peer-scoped PK, 138 carry `(account_id, id)`. Adding a secondary to `tf_messages` is a **one-table** change; adding one across the family is a **38-table** change with 38× the write cost. **Keep the blast radius to one table.**
6. **Adding `(account_id,id)` to `tf_messages` does NOT help `SafeDelete`'s other 38 tables** — they have the same key shape and the same gap. If the delete-scan matters, it is a family-wide problem and should be sized as one.

---

## 8. Consolidated recommendation, in order

| # | Action | Cost | Confidence |
| --- | --- | --- | --- |
| 1 | **Fix H1's `keyBy('id')` collision** by carrying `peer_type`/`peer_id` through `topIds` → makes the query seek on the **existing PK** and fixes a wrong-preview bug | code only | **High** — verified |
| 2 | **Make peer nulling atomic** at `UpdateIngestor.php:922-924` → removes the one-leg gap + a latent cross-dialog over-delete | code only | **High** — verified |
| 3 | **Correct the false docblock** at `MessageSearchQuery.php:31-32` | 1 line | **High** — verified |
| 4 | **Replace the vacuous plan assertion** with a negative one (`assert no TEMP B-TREE on the tf_messages leg`) — it passes against the defect today | test only | **High** — probe-verified |
| 5 | **De-duplicate** `SafeDelete.php:240-243` to call `forgetMany` | code only | **High** |
| 6 | **Add `(account_id, id)` secondary on `tf_messages`** — only if a real account-wide consumer is confirmed | ~30 B/row (MySQL), ~23 (PG); +1 index-append/message | **Medium** — byte figure ESTIMATED |
| 7 | **Do NOT** reflexively index `tf_message_search` — re-evaluate after #2, with real token-count data | ~35 B × 50–200 rows/msg = 1.75–7 KB/msg | **Medium** |
| 8 | **Ship the estimation procedure**; request one `COUNT(*)` from the operator | — | **High** |

**Net:** four of the five headline findings in this cluster are fixable **without any new index**. The index that the brief's framing centres on is the *last* item, not the first — because H1 is really a code bug, H2 has no shipped caller, and H3's traffic is partly avoidable and its index is 10–50× more expensive than the brief's framing implies.

---

### Marked UNVERIFIED

- **All byte-per-row figures** — derived from verified Blueprint column widths plus standard InnoDB/PG record-format constants, **not measured**. No DB was reachable (no `.env`; connections forbidden).
- **Token-row count per message (50–200)** — the brief's figure; I verified only the 2048 *ceiling* and the 255-byte token cap, not the distribution. This drives H3's entire cost case.
- **Actual row counts** — unknown. The repo's only figure (204,138,975) is a **ceiling**, not a count. See §5.
- **`MessageSearchQuery`'s "one caller"** (`:40`) — no caller in this repo; may exist out-of-tree. **UNVERIFIED** for the operator's deployment.
- **Whole-file `.=` finding** — not re-read this pass; flagged only.
- **PG `CREATE INDEX` lock behaviour on these tables** — inferred from PostgreSQL semantics and the absence of `CONCURRENTLY` precedent; not executed.