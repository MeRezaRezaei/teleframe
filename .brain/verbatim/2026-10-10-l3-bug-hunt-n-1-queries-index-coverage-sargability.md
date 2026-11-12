You are an L3 read-only bug-hunt child (slice A: N+1 queries + index coverage + sargability) inside a larger L2 performance lane in the repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any of these fails your lane:
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. Read-only.
- NEVER run database migrations. NEVER run `php artisan teleframe:*`. NEVER write to any DB. NEVER connect to any DB.
- You may READ migrations, models, schema, tests. Running `vendor/bin/phpunit` is FORBIDDEN (other lanes are editing; it writes to temp dirs and may hit DBs).
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, not to retry silently.
- Do not run git commands that mutate state. `git status`, `git log`, `git diff` read-only are fine.

YOUR SLICE (do not stray outside it — other children cover memory/batching and sockets/timeouts):
1. N+1 QUERIES: every loop that contains an Eloquent/query-builder call which hydrates a model or issues a SELECT per iteration. Report file:line and quote the loop. CRITICALLY: distinguish a genuine unbounded N+1 from a bounded/known-size batch (e.g. a loop over an app's registered apps, a loop over a handful of configured accounts). A loop over a config-sized collection is NOT a defect. Only report reachable defects on paths that can see unbounded data.
2. INDEX COVERAGE for the hot queries. These are the queries that matter — find their actual WHERE/ORDER BY and check the declared indexes (read the migrations in src/Laravel/Migrations/ and any Schema/Eloquent model definitions for $indexes / index() calls) actually cover WHERE + ORDER BY. Priority queries:
   - the per-message upsert path (src/Teleframe/Ingest/ — MessageIngestor / MessageSearchIndexer / EntityAggregator / the fact writer)
   - the search lookup (MessageSearchIndexer and the query that reads the search index / the `tf_message_search` table)
   - the presence read (src/Teleframe/Realtime/PresenceFeed, RelayActiveAccount, presence controllers)
   - the cursor read (any ->cursor() / chunk-based read, and the IngestConsumer / backfill cursor)
   Look specifically for: a query whose leading WHERE column is NOT the leading column of the index chosen for it; an ORDER BY that forces a filesort on top of an index seek; a composite index missing the ORDER BY column as a trailing column.
3. NON-SARGABLE PREDICATES that force a full scan on an indexable column: LIKE '%x%' (leading wildcard), a function applied to an indexed column (DATE(), LOWER(), COALESCE, YEAR()), a CAST of an indexed column, or an implicit type conversion (string vs int) that disables the index. Grep for these in src/Teleframe, src/Laravel (excluding src/Laravel/Migrations and src/Schema/Generated where they are generator noise), src/Core.
4. Also check src/Teleframe/Ingest/MessageSearchIndexer.php carefully — it is currently MODIFIED in the working tree by another lane, so read the on-disk version, and note whether the per-token expansion is a batched insert or a per-token query.

METHOD:
- Quantify. "rows touched per message", "SELECTs per request", "queries per N messages" — give numbers where you can, and say so honestly when you cannot.
- REFUTE each suspicion you do not report. For every candidate you considered and rejected, give one line: the reason it is not a defect (e.g. "loop bound is config size, max ~20", "table is per-account config not unbounded", "column is covered by index tf_messages_account_id_message_id_index").
- Prefer reading actual code over guessing. Quote the exact lines.
- Do not report style issues, naming, missing docblocks, or anything not reachable at runtime.
- Zero regex rule for context (so you know what to expect in src/Core and src/Teleframe/Handler): preg_* is banned there, but src/Laravel, src/Schema, src/Bot may use it.

KEY CONTEXT: docs state `tf_messages` is the largest table a real host owns, growing without bound, and `tf_message_search` holds ONE ROW PER TOKEN PER MESSAGE. Use this to judge which findings actually bite.

RETURN FORMAT (your final message is the only thing the parent sees — make it complete and self-contained):
- Numbered findings. Each: SEVERITY (high/med/low) | file:line | the defect in one sentence | the scale at which it bites (quantified) | confidence (high/med/low) | refutation (what you checked that rules out the obvious counter-explanation).
- A short "RULED OUT" list of the suspicions you tested and rejected, with reasons.
- A short list of the exact queries you inspected (file:line + the WHERE/ORDER BY) and their index verdict, INCLUDING ones that were fine — the parent needs to know what was covered.
Keep it dense, no filler. Do not ask questions; decide and report.

I'll start by mapping the relevant source files, then read them.

## FINDINGS

---

**1. HIGH — `src/Laravel/Http/Controllers/Dashboard/TgController.php:234`** — `previews()` runs `TfMessage::forAccount($accountId)->whereIn('id', $ids)->get()` against `tf_messages`, whose ONLY index is `PRIMARY (account_id, peer_type, peer_id, id)` (migration `2026_09_14_200010_create_tf_messages_tables.php:211`, and the duplicate `(account_id,peer_type,peer_id,id)` index was *deliberately deleted* at line 212-221). `account_id` is the leading PK column (usable), but `id` is the **4th** column, behind two unconstrained peer legs — so `WHERE account_id=? AND id IN (…)` can only range the `account_id` prefix and filter `id` per row. **Scale:** every render of dashboard route `teleframe.tg` (`DashboardRoutes.php:98`) scans **every message the account owns** to render 50 previews. 200k messages ⇒ 200k-row PK range scan + 200k `IN` probes, per page load. **Confidence:** high. **Refutation:** I read the full `createMessages()` Blueprint — there is no second index; `grep "Schema::table('tf_messages'"` across all 59 migrations returns nothing, and `2026_10_08_000200_widen_bytes_columns` only calls `->change()`, never `index()`. The sibling title lookups (`TfUsersFirstName`, `TfChat`, `TfChannel`) are **fine** because their PK is `(account_id, id)` — `id` is the 2nd column. `tf_messages` is uniquely broken because its PK puts the peer legs first.

---

**2. HIGH — `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:170-174`** — the outer query is `DB::table('tf_messages')->where('account_id',…)->whereIn('id', $matching)->orderBy('id')->limit($limit)` — same shape as finding 1. On the **account-wide path** (`$peerId === null`, the default and the common case) there is no peer predicate, so `id` is unreachable behind two unconstrained PK legs: the outer query degenerates to a full scan of the account's `tf_messages`, then an `ORDER BY id` filesort on top (PK order is `account_id, peer_type, peer_id, id`, so `id` is not sorted within the account partition). The docblock's claim at line 31-32 ("the join back to tf_messages is an index seek per surviving id rather than a scan") is false for the default path. **Scale:** the search table saves the token lookup but the join back re-reads all N messages, so search cost still grows with history — the exact property `MessageSearchPlanTest::test_search_cost_does_not_grow_with_history` claims was removed. **Confidence:** high. **Refutation:** when `peerId` **and** `peerType` are both passed (lines 176-177) the predicate becomes `account_id + peer_type + peer_id + id IN` = the full PK in order, which seeks correctly **and** satisfies `ORDER BY id` from the PK. The bug is confined to the account-wide branch. Note also the plan-test assertion `assertMatchesRegularExpression('/tf_messages.*id=/', $joined)` is run against `implode(' | ', $plan)` — `.` crosses the `|` separators, so it can match `id=` from a *different* plan node. That assertion does not prove a seek.

---

**3. HIGH — `src/Teleframe/Ingest/SafeDelete.php:240-243`** — the unknown-peer delete arm is `DB::table('tf_message_search')->where('account_id',$accountId)->whereIn('id',$messageIds)->delete()`. `tf_message_search` PK is `(account_id, token, peer_type, peer_id, id)` (`2026_09_29_000300:130`); `id` is the **5th** column. The secondary `tf_message_search_message_idx (account_id, peer_type, peer_id, id)` (line 149) also cannot help: `peer_type`/`peer_id` are unconstrained, so `id` sits behind two gaps there too. Result: a **full scan of every token row this account owns** per delete update. **Scale:** `tf_message_search` is one row per token per message — ~50-200 rows/message typical, ceiling 2048/message (see finding 6). A 50k-message account is ~2.5M-10M index rows scanned per `updateDeleteMessages` that arrives without a resolvable peer. **Confidence:** high. **Refutation:** reachability confirmed — `UpdateIngestor.php:923-924` sets `$peerType`/`$peerId` to `null` whenever `PeerShapeTool::normalize()` yields `0`, which is exactly the case that routes to this arm. **Partial mitigation exists but is inconsistent:** the peer-scoped arm (`SafeDelete.php:238` → `MessageSearchIndexer::forgetMany`) is correctly covered by `tf_message_search_message_idx`. But `forgetMany` itself (`MessageSearchIndexer.php:461-476`) is only fully covered when **both** peer legs are non-null; if only `peerType` is set, `peer_id` is unconstrained and the index prefix stops at `(account_id, peer_type)` — the seek narrows to all channel rows for the account but still filters `id` per row.

---

**4. MED — `src/Teleframe/Ingest/UpdateIngestor.php:711`** — `writeChildrenFromCatalog()` calls `(new MirrorFactWriter)->write(...)` **once per message**, and `MirrorFactWriter::write()` holds its `$columns` / `$keys` / `$graph` caches as **local variables** (`MirrorFactWriter.php:652-656`), not properties. So the schema introspection they guard (`columnListing()` → `getColumnListing`, `primaryKeyColumns()` → `getIndexes`, `parentTables()` → `getForeignKeys` — each an `information_schema`/`SHOW` round trip) is re-paid **per message, per distinct child table**. **Scale, per message:** 2 (`updateOrInsert` on `tf_messages` = `exists()` + write) + 2 (`MessageSearchIndexer::index` = 1 DELETE + 1 batched INSERT) + 1 (the `->first()` re-read at line 640-643) + **3 × T** introspection + **R** child upserts, where T = distinct child tables present and R = child rows. A typical text message (T≈4, R≈4) ≈ **22 statements,12 of them schema metadata**. A 100-message `getHistory` page ≈ **2,200 statements**, of which ~1,200 are `information_schema`. **Confidence:** high on the code path; the T/R multipliers are payload-dependent and I did not execute to measure them. **Refutation:** `parentFirst()` early-returns when `count($rows) < 2` (`MirrorFactWriter.php:978`), so the `getForeignKeys` leg is skipped for 1-row batches — the count above is the ≥2-row case. The bus path (`MirrorIngesterFactory.php:64`) constructs the writer **once** outside the closure, but that does not help: the caches are method-local, so they still reset per `write()` call. The batch is real only because a bus entry carries a whole fact set, whereas `UpdateIngestor` calls `writeMessage()` once per message inside `writeEnvelope()`'s loop (`UpdateIngestor.php:1090`) and inside `writeUpdateContainer()`'s loop (`line 1051`) — both iterate wire-supplied vectors, so the cost is unbounded in messages.

---

**5. MED — `src/Teleframe/Ingest/MessageSearchIndexer.php:550-557`** — `reindexAccount()`'s inner `foreach ($batch as $row)` calls `$this->index(...)`, which is a per-message `DELETE` (line 404-409) plus a per-message multi-row `INSERT` (line 426). **Answering the parent's explicit question: the per-token expansion is a BATCHED insert, not a per-token query** — all tokens for one message go into a single `insert($rows)` statement. So per message: **2 statements**, plus one batched SELECT per `$batchSize` (default 500). **Scale:** 2 statements × N messages for the account's entire history — a 200k-message account is400k statements, single-threaded, no transaction wrapping. **Confidence:** high. **Refutation:** the DELETE is covered by `tf_message_search_message_idx` and the keyset SELECT (lines 527-548) is correctly shaped against the `tf_messages` PK — `WHERE account_id=? AND (peer_type,peer_id,id) > watermark ORDER BY peer_type,peer_id,id` is an exact PK-prefix match with **no filesort**. Verified correct, not a finding. The reindex is operator-invoked and out-of-band, which caps real-world blast radius.

---

**6. MED — `src/Teleframe/Ingest/MessageSearchIndexer.php:230`** — `MAX_TOKENS = 2048` (raised from a prior 32 by the in-flight working-tree change to this file; `git diff` confirms the constant region is untouched but the docblock at 213-229 documents the new derivation). Worst-case rows in `tf_message_search` per message rises **64×** versus the old cap. **Scale:** 2048 rows × 255 bytes ≈ 522 KB in a *single* INSERT statement — safely under MySQL's 64 MB `max_allowed_packet`, so no statement-size failure; but the table's row ceiling moves from ~32 rows/message to 2048 rows/message. At 1M messages that is a theoretical2B-row table. **Confidence:** med (the bound is real and derived; whether real message corpora reach it is unmeasured). **Refutation:** the derivation is sound — 4096 chars ÷ 2 chars/token is the provable ceiling, so the branch is unreachable for any Telegram-delivered message. This is a *ceiling* finding, not an observed-rate one; I have no message-length distribution and did not fabricate one.

---

**7. MED — `src/Teleframe/Backfill/EloquentCursorStore.php:33` + `:49`** — `upsertCursor()` does `findCursor()` (a `SELECT`) and then `updateOrInsert()`, which internally does its own `exists()` + write. **3 statements per cursor upsert** where 1 would do. Called from `BackfillCommand.php:790, 807, 830, 854`. **Scale:** per backfill run, 3 × (number of dialogs). A real account has hundreds-to-low-thousands of dialogs, so ~1k-6k statements per run — this is data-sized, not config-sized, but it is bounded by dialog count, not by message count. **Confidence:** high on the mechanism, med on whether it matters operationally (backfill is a periodic command, not a request path). **Refutation:** the peer loop it runs in is not unbounded data in the sense the brief means — it is the dialog list, and the cursor rows are one per dialog. The index `unique(['account_id','peer_key'])` (migration `2026_09_25_000300:47`) covers `findCursor` fully.

---

**8. LOW — `src/Laravel/Http/Controllers/Dashboard/TgController.php:180-182`** — `TfDialog::forAccount($accountId)->orderByDesc('top_message')->limit(50)`. `tf_dialogs` PK is `(account_id, peer_type, peer_id)` (`2026_09_14_200004:71`); `top_message` is in **no index**, and there is no secondary index on `tf_dialogs` at all. Filesort over every dialog of the account, per dashboard render. **Scale:** bounded by dialog count (hundreds to low thousands), not by the unbounded `tf_messages` table — which is why this is LOW and findings 1-2 are not. **Confidence:** high. **Refutation:** reachable (dashboard route), but `MAX_DIALOGS = 50` caps output, not input scan.

---

**9. LOW — `src/Laravel/Console/ReindexSearchCommand.php:129-134`** — `listAccounts()` runs `SELECT account_id, COUNT(*) FROM tf_messages GROUP BY account_id`. `account_id` is the PK leading column so this is at best a loose index scan, but `COUNT(*)` per group forces MySQL to walk the whole PK rather than use loose-index-scan. **Scale:** one full PK walk of the largest table in the schema, per invocation with no `account` argument. **Confidence:** high on the SQL, med on whether MySQL 8.4 chooses loose scan here (I did not run EXPLAIN — no DB access per instructions). **Refutation:** operator-invoked, argument-optional, and the expensive branch is only taken when the operator omits the account id.

---

**10. LOW / NOT CURRENTLY REACHABLE — `src/Teleframe/Ingest/Queries/UserQuery.php:48`** — `whereRaw('LOWER(tf_users_username.username) = LOWER(?)')` is doubly non-sargable: a function on the column, **and** there is no index on `username` at all. `tf_users_username` has only `PRIMARY (account_id, id)` (`2026_09_14_200001:125-130`); `grep -i "username" src/Laravel/Migrations/*.php | grep -i index` returns nothing. The docblock's claim at line 37-38 ("the child table indexes `username` so the lookup stays cheap") is **factually false against the shipped DDL**. **Scale:** full scan of `tf_users_username` per call. **Confidence:** high on the DDL reading. **Refutation / reachability:** `grep "UserQuery\|byUsername"` across `src/` returns **zero callers** — the class is exercised only by `tests/Ingest/IngestQueryCoverageTest.php`. Not reachable at runtime in this repo, so it does not meet the brief's reachability bar; reporting it because a host integrating this package would hit it immediately, and because the docblock asserts a safety property the schema does not provide.

---

## RULED OUT (tested, rejected)

- **`PresenceFeed::announce()` / `RelayPresenceController` / `RelayActiveAccount`** — no SQL at all. `RelaySessionRegistry` and `RelayActiveAccount` are PSR-16 cache only (`$this->cache->get/set/delete/increment`); the one DB touch is `scopedAccounts($request)->whereKey($id)->first()`, a single PK lookup on `telegram_accounts` (`2026_09_09_000201` PK). **Not a defect.**
- **`IngestConsumer` "cursor read"** — Redis streams, not SQL. `xreadgroup`/`xpending`/`xautoclaim` only; zero `DB::` calls in the file. **Not in scope, not a defect.**
- **`BackfillWorker::process()`** — pure orchestration, zero SQL. It delegates persistence to the `onBatch` callback. **Not a defect.**
- **`SafeDelete::deleteMessages()` child-table loop (`SafeDelete.php:201-220`)** — 2 parents + 38 children + 1 media + 1 search = **42 DELETEs per delete update**. Tempting N+1, but the loop bound is a `private const` list of 38 table names — compile-time constant, not data-sized. **Not an unbounded N+1.** Reported nowhere above; noted only so the parent knows it was measured.
- **`UpdateIngestor::deleteUpdateChildren()` (`line 1127`)** — same shape, **14 DELETEs per update**, loop bound is `UPDATE_CHILD_TABLES` (a const of 14). **Not an N+1.**
- **`MirrorFactWriter::parentFirst()` (`line 976`)** — the topological reorder looks like an O(n²) nested loop but is not: the scan index is monotonic (`$scan` never rewinds), each row is emitted at most once, and each parent table hands off exactly once on the `$remaining[$table] === 0` transition. The class docblock's own linear-time argument holds. **Correctly implemented.**
- **`TtlJanitor::sweep()` (`line 58`)** — the do/while loop issues repeated DELETEs, but `TTL_TABLES` is an **empty array** (line 24-29, with the reason stated). The loop body never executes. **Dead code, not a live N+1.**
- **`EntityAggregator::user()/chat()/channel()`** — single indexed lookups on `(account_id, id)` PKs. No loop. **Not a defect.**
- **`IngestConsumer::consumeOnce()` (`line 298`)** — the route table is read once per pass via `$routes ??=`, explicitly not per entry. **Already fixed; correctly reported in its own docblock.**
- **Leading-wildcard `LIKE`** — `grep -niE "'like'|ILIKE"` across `src/Teleframe src/Laravel src/Core` (excluding migrations) returns **only two docblock mentions**, both describing the *replaced* implementation. **No live leading-wildcard LIKE anywhere.**
- **`CAST()` / `DATE()` / `YEAR()` / `COALESCE()` / `IFNULL()` on indexed columns** — zero hits in runtime source. The only `whereRaw`/`havingRaw` calls are `UserQuery` (finding 10), `DialogQuery::inFolder` (index-covered, `folder_id` is in the EXISTS but the child PK covers `account_id+peer_type+peer_id` first — fine), and `MessageSearchQuery:167` (`COUNT(DISTINCT token)`, an aggregate not a predicate).
- **Implicit type conversion** — no string-vs-int comparisons found against indexed columns. `peer_type` is `tinyInteger` and every writer casts `(int)`.
- **Zero-regex rule** — confirmed intact in `src/Core` and `src/Teleframe`: `grep -rniE "preg_match|preg_replace" src/Core src/Teleframe` returns nothing. Context only; not a finding.
- **`MessageSearchIndexer::index()` per-token expansion** — explicitly checked per the brief: **batched**, one `insert($rows)` for all tokens. **Not per-token.**
- **Double search-index write** — checked whether `UpdateIngestor::writeMessage()`'s direct `index()` call at line 630 double-writes with `MirrorFactWriter::indexSearchRow()`. It does not: `writeChildrenFromCatalog()` explicitly skips the parent row (`if ($row['table'] === $table) continue;`, line 700), so `indexSearchRow()` never fires on the `UpdateIngestor` path. **No duplicate writes.**
- **`tg:search` prefix / `MAX_TOKENS` reader cap** — `MessageSearchQuery:139` throws above the cap rather than truncating. Correct behavior, not a perf issue.

---

## QUERIES INSPECTED — index verdicts (including the clean ones)

| # | file:line | WHERE / ORDER BY | index verdict |
|---|---|---|---|
| 1 | `TgController.php:234` | `tf_messages WHERE account_id=? AND id IN (≤50) ` | **BROKEN** — `id` is PK col 4 behind2 gaps. Full account scan. Finding 1. |
| 2 | `MessageSearchQuery.php:170` | `tf_messages WHERE account_id=? AND id IN (subq) ORDER BY id LIMIT n` | **BROKEN** on account-wide path (scan + filesort); **correct** when peerType+peerId both supplied (full PK prefix, ORDER BY satisfied). Finding 2. |
| 3 | `MessageSearchQuery.php:150` | `tf_message_search WHERE account_id=? AND token IN (…)` | **CORRECT** — `token` is PK col 2, immediately after `account_id`. Equality+range, covering. This is the part the design got right. |
| 4 | `SafeDelete.php:240` | `tf_message_search WHERE account_id=? AND id IN (n)` | **BROKEN** — `id` is PK col 5; message_idx also gapped. Full token-table scan. Finding 3. |
| 5 | `MessageSearchIndexer.php:467` (`forgetMany`, both peers set) | `account_id + peer_type + peer_id + id IN` | **CORRECT** — exact match on `tf_message_search_message_idx`. |
| 6 | `MessageSearchIndexer.php:404` (`index` DELETE) | `account_id + peer_type + peer_id + id` | **CORRECT** — exact `tf_message_search_message_idx`. |
| 7 | `MessageSearchIndexer.php:527` (reindex keyset) | `account_id=? AND (peer_type,peer_id,id) > wm ORDER BY peer_type,peer_id,id` | **CORRECT** — exact PK-prefix range walk, **no filesort**. Best-shaped query in the codebase. |
| 8 | `UpdateIngestor.php:636` (post-write re-read) | `account_id + peer_type + peer_id + id` | **CORRECT** — full `tf_messages` PK equality. |
| 9 | `UpdateIngestor.php:829,1150,1161,1171,1188,1196,1209` | all `tf_updates*` keyed `(account_id, seq, position[, …])` | **CORRECT** — every `tf_updates_*` migration declares exactly that PK. |
| 10 | `EloquentCursorStore.php:63` (`cursorsFor`) | `WHERE account_id=? ORDER BY peer_key` | **CORRECT** — `unique(['account_id','peer_key'])` gives both the filter and the sort for free, no filesort. |
| 11 | `EloquentCursorStore.php:89` (`terminalPeers`) | `WHERE account_id=? AND status IN (2) ORDER BY peer_key` | **ACCEPTABLE** — index supplies the `peer_key` ordering; `status` unindexed so it filters post-read. Table is one row per dialog. |
| 12 | `TgController.php:326,344,352` (titles) | `tf_users_first_name / _last_name / _username / tf_chats / tf_channels WHERE account_id=? AND id IN (≤50)` | **CORRECT** — PK is `(account_id, id)`; `id` is col 2, no gap. 5 queries, not 50. |
| 13 | `TgController.php:180` | `tf_dialogs WHERE account_id=? ORDER BY top_message DESC LIMIT 50` | **SUBOPTIMAL** — `top_message` unindexed, filesort. Finding 8. Bounded by dialog count. |
| 14 | `EntityAggregator.php:33,46,59` | `tf_users/tf_chats/tf_channels WHERE id=? AND account_id=?` | **CORRECT** — full `(account_id, id)` PK. |
| 15 | `MirrorFactWriter.php:1364` (`placeRow` upsert) | per-row upsert on the table's own introspected PK | **CORRECT on index shape**, but issued **once per row, per write() call**, with introspection re-paid per call. Finding 4. |
| 16 | `ReindexSearchCommand.php:130` | `SELECT account_id, COUNT(*) … GROUP BY account_id` | **SUBOPTIMAL** — PK-walk rather than loose scan. Finding 9. |
| 17 | `UserQuery.php:48` | `LOWER(tf_users_username.username) = LOWER(?)` | **BROKEN + no index at all**. Finding 10. Not reachable from `src/`. |
| 18 | `MessagesUnion.php:107` | `tf_messages`/`tf_messages_service` WHERE `account_id+peer_type+peer_id` ORDER BY id DESC | **CORRECT** — full PK prefix; `ORDER BY id DESC` served by the PK within the peer partition. |

**Not inspected (out of my slice, flagged so the parent knows):** `src/Teleframe/Store/`, `src/Teleframe/Backup/`, `src/Teleframe/BotMap/`, `src/Teleframe/Vault/`, and the socket/timeout paths other children own.
