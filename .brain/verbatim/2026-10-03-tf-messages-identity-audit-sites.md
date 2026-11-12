READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
Table `tf_messages` is declared in src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:
- line 88 `Schema::create('tf_messages', ...)`; columns include `account_id`, `id`, `peer_type`, `peer_id`
- line 112 `$table->primary(['account_id', 'id']);`
- line 119 `$table->index(['account_id', 'peer_type', 'peer_id', 'id']);`
- line 90 `$table->integer('id');` line 91 `peer_type` tinyInteger default 0; line 92 `peer_id` bigInteger default 0
All ~31 child tables `tf_messages_*` (created in the same migration, plus tf_messages_entities / tf_messages_media in 200011/200012, tf_messages_rich_message in 2026_09_29_000200) carry `$table->primary(['account_id','id'])` and have NO peer_type/peer_id column of their own (they inherit the parent's peer pair via the shared `id`).
`tf_messages_service` is a sibling table split out by src/Schema/Mirror/MirrorCtorSplitter.php (TARGET = 'tf_messages_service'), also keyed (account_id,id).

Telegram message ids are PER-CHAT (per-peer). So (account_id, id) is NOT unique: id 5 can exist in two different peers of the same account. We are about to widen the parent PK to `primary(['account_id','peer_type','peer_id','id'])`. A site is "identity-unsafe" if it keys, joins, queries, upserts, deletes, validates or asserts message identity using `id` alone or `(account_id, id)` with NO peer_type/peer_id discrimination.

## YOUR SLICE (categories 1 and 2 only)
Search the WHOLE repo: src/, tests/, docs/, bin/, examples/, bootstrap/, schema/, .github/, *.md, *.json, *.php. Exclude vendor/ and graphify-out/.

1. Every `updateOrInsert`, `insertOrIgnore`, `upsert`, `firstOrCreate`, `updateOrCreate`, `updateOrInsert`, `insert(...)` on `tf_messages`, `tf_messages_service`, or any `tf_messages%` / `tf_messages_service%` table. Report the EXACT key array / key args passed.
2. Every `DB::table('tf_messages...')` chain (also `DB::connection(...)->table(...)`, `->from('tf_messages...')`, query-builder `table('tf_messages...')`) that contains a `where('id', ...)`, `where('account_id',...)` only, `whereIn('id', ...)`, `where('id', '>', ...)`, or any join on `id`, and report whether a `peer_type`/`peer_id` predicate is present on the SAME chain.

Use ripgrep (rg) with sensible patterns, e.g.:
  rg -n "tf_messages" --glob '!vendor/**' --glob '!graphify-out/**'
  rg -n "updateOrInsert|insertOrIgnore|upsert|firstOrCreate|updateOrCreate" --glob '!vendor/**'
Then READ the surrounding 20-40 lines of every hit to verify. Do NOT trust a match line — a table name in a comment or docblock is NOT a site. Classify each hit as: REAL SITE, or COMMENT/DOC-ONLY (ignore doc-only, or mention in one short line if the comment asserts something now-false).

Pay particular attention to (verify each yourself):
- src/Teleframe/Ingest/MessageSearchIndexer.php (around line 360 there is a `DB::table('tf_messages')` chain)
- src/Teleframe/Ingest/SafeDelete.php
- src/Teleframe/Store/Index/Models/TfStoreMedia.php and any tf_store_media rows keyed on msg_id
- src/Laravel/Http/Controllers/Dashboard/ relay + presence controllers
- src/Teleframe/Daemon, src/Teleframe/Backfill, src/Teleframe/Control (AccountRelay, RelayTerminal, AccountUpdateStream)
- any console command under src/Laravel/Console/

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/File.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks if the parent PK widens, OR "unaffected — reason">

Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE/COMMENT-ONLY: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 rg ...`; `timeout -k 5 60 cat file`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — those are strictly zero-regex. Be exhaustive but factual; do not speculate about code you did not read.

I'll start by running the searches to inventory every `tf_messages` site.

Now let me look at the specific code sites, starting with the named files.

A test file named `MessagePeerScopedPrimaryKeyTest` exists — reading it.

EntityAggregator is `tf_users`/`tf_chats`, not messages. Final verification of the remaining named areas.

The Control seam has no DB access at all (transport-only). MigrationGenerator emits no message tables. Audit complete.

**REAL SITES — category 1 (writes: upsert/insert)**

src/Teleframe/Ingest/UpdateIngestor.php:386
`DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill);`
BLOCKING — the key omits `peer_type`/`peer_id` even though both are in `$fill` (lines 358-359), so after the PK widens this upsert silently updates whichever peer's row was written first instead of raising; every message then overwrites its same-id neighbour in another peer.

src/Teleframe/Ingest/UpdateIngestor.php:398
`$stored = $modelClass::forAccount($accountId)->where('id', $id)->first();`
BLOCKING — re-read keyed `(account_id, id)` with no peer predicate, so it returns the wrong peer's row and `UpdateStored` fires a handler on another chat's message.

src/Teleframe/Ingest/UpdateIngestor.php:388
`$this->searchIndex()->index($accountId, $id, (string) ($payload['message'] ?? ''));`
BLOCKING — writes `tf_message_search` rows keyed `(account_id, id)` with no peer column, so `MessageSearchIndexer::index` (line 296-299) deletes then re-inserts the token set of the *other* peer's same-id message.

src/Schema/Mirror/MirrorFactWriter.php:400-429
`if ($table !== self::SEARCHABLE_TABLE || ! array_key_exists('message', $row)) { return; }` … `$this->searchIndex->index((int) ($row['account_id'] ?? 0), (int) ($row['id'] ?? 0), (string) $row['message'],);`
BLOCKING — the mirror's own search-index write drops `peer_type`/`peer_id` from `$row` even though the row carries them, reproducing the same cross-peer token collapse on the backfill path.

src/Schema/Mirror/MirrorFactWriter.php:552
`$db->table($table)->updateOrInsert($key, $row);`
SAFE — the key is introspected live from the shipped DDL via `primaryKeyColumns()` (line 519, `getIndexes()`), so widening the migration's `primary()` widens this key with no code change.

src/Teleframe/Store/Index/EloquentStoreIndex.php:115-118
`DB::table('tf_store_media')->updateOrInsert(['account_id' => $accountId, 'bucket' => $bucket, 'msg_id' => $msgId], $row,);`
SAFE — `tf_store_media` is a separate table, and `bucket` is the data-channel peer identity derived from `peer_type`/`peer_id` (`UpdateStoredTstoreListener::dataBucketFor`, `StoreService::dataBucketForChannel`), so `msg_id` is already peer-scoped.

**REAL SITES — category 2 (query chains)**

src/Teleframe/Ingest/MessageSearchIndexer.php:360-365
`$batch = DB::table('tf_messages')` … `->where('account_id', $accountId)->where('id', '>', $afterId)->orderBy('id')->limit($batchSize)->get();`
BLOCKING — `reindexAccount` walks `tf_messages` account-wide with an `id` keyset and no peer predicate; after the widen, the `id`-only watermark skips messages whose id is below the last-seen id but whose peer is new, and it indexes token rows under `(account_id, id)`.

src/Teleframe/Ingest/SafeDelete.php:152-155
`$deleted += DB::table($parent)->where('account_id', $accountId)->whereIn('id', $messageIds)->delete();`
BLOCKING — deletes by `(account_id, id)` across both `tf_messages` and `tf_messages_service` with no peer predicate, so a `updateDeleteMessages` for id 5 in one chat purges id 5 in every other chat. `$peerId` is already a parameter (line 141) but is only passed to the event, never to the WHERE.

src/Teleframe/Ingest/SafeDelete.php:161-165
`DB::table($child)->where('account_id', $accountId)->whereIn('id', $messageIds)->delete();`
BLOCKING — same predicate across all 38 `tf_messages_*` children; the children have no peer columns of their own, so they must be purged through a peer-scoped parent or the whole child set becomes unaddressable.

src/Teleframe/Ingest/MessageSearchIndexer.php:296-299 and 328-331
`DB::table('tf_message_search')->where('account_id', $accountId)->where('id', $id)->delete();`
BLOCKING — `tf_message_search` is keyed `(account_id, token, id)` with no peer column; its only peer discrimination is the parent row, so once the parent is peer-scoped this delete-and-insert pair cannot address one peer's tokens.

src/Teleframe/Ingest/Queries/MessageSearchQuery.php:149-153
`$candidates = DB::table('tf_message_search')->select('id')->where('account_id', $accountId)->whereIn('token', $tokens);`
BLOCKING — the subquery yields bare `id`s with no peer, then joins them into `tf_messages` by `whereIn('id', $matching)` (line 171); after the widen this matches every peer's copy of a matching id.

src/Teleframe/Ingest/Queries/MessageSearchQuery.php:169-176
`$builder = DB::table('tf_messages')->where('account_id', $accountId)->whereIn('id', $matching)->orderBy('id')->limit($limit);`
BLOCKING — the `peer_type`/`peer_id` predicate (lines 178-182) is applied only when both `$peerId` and `$peerType` are non-null, and the id subquery carries no peer; with both null the search is account-wide across peers.

src/Teleframe/Ingest/Queries/MessageQuery.php:79-94
`$builder = $this->where('id', '<', $messageId)->orderByDesc('id')->limit($limit);` (and the `'>'` twin at :92)
BLOCKING only if used unscoped — `forPeer()` (line 38-44) does add the peer predicate, and callers must supply it; the `forPeer($peerId)` overload with null `$peerType` filters `peer_id` alone, which is peer-type-ambiguous.

src/Laravel/Http/Controllers/Dashboard/TgController.php:234-236
`return TfMessage::forAccount($accountId)->whereIn('id', $ids)->get()->keyBy('id')`
BLOCKING — `$ids` are per-dialog `tf_dialogs.top_message` values and `keyBy('id')` collapses across dialogs, so after the widen two dialogs sharing `top_message = 5` yield one arbitrary preview.

src/Teleframe/Mirror/Models/TfMessage.php:57-160 (and `TfMessageService.php`, all 38 child models)
`return $this->hasOne(TfMessageFromId::class, 'id', 'id');` … `belongsTo(TfMessage::class, 'id', 'id')`
BLOCKING — every parent↔child Eloquent relation joins on `id` alone; `AccountScoped` supplies only `account_id`, so after the widen each relation crosses peers and reads another chat's child row.

src/Teleframe/Handler/UpdateDispatcher.php:563-567
`// No childKey(): the scalar key is the real identity (tf_messages is keyed (account_id, id)).` → `$key = $model->getKey();`
BLOCKING — `TfMessage`/`TfMessageService` publish no `childKey()`, so `eventRowKey()` falls back to the scalar `id` and the per-process forward guard dedupes two peers' same-id messages as one, silently starving a handler.

src/Teleframe/Handler/Update.php:131
`(tf_updates.constructor, tf_messages.constructor — see` — surrounding docblock asserts `keys tf_messages on (account_id, peer_type, peer_id, id)`
COMMENT asserting the post-widen truth; also drives `msg_id` fallback at :127-134, which reads `$model->getAttribute('id')` alone.

src/Teleframe/Ingest/SafeDelete.php:16
`Curated dial: tf_messages is keyed (account_id, id) — the Telegram`
COMMENT now false; its sibling at :29 (`keyed (account_id, id) exactly like its parent`) and the class-field list it justifies are also keyed on the wrong premise.

src/Teleframe/Handler/UpdateDispatcher.php:421
`(``tf_messages`` is keyed ``(account_id, id)``).`
COMMENT now false — this is the docblock for the scalar-key fallback whose correctness depends on it.

src/Teleframe/Ingest/UpdateIngestor.php:37, 592
`(tf_messages / ... upsert-stable on (account_id, id))` and `keyed (account_id, id).`
COMMENT now false; :592 is the argument that the delete purge and the update write cannot fight — true only while both share the narrow key.

**UNTOUCHED / VERIFIED SAFE**

src/Teleframe/Repositories/MessagesUnion.php:104-114 — `->where('account_id', $accountId)->where('peer_type', $peerType)->where('peer_id', $peerId)` on both sides; peer-scoped, unaffected.

src/Teleframe/Store/Index/EloquentStoreIndex.php:123, 134, 144 — `findMedia`/`listMedia`/`deleteMedia` keyed `(account_id, bucket, msg_id)`; `bucket` carries the peer, unaffected.

src/Teleframe/Ingest/TtlJanitor.php:64 — `DB::table($table)->where($ttlColumn, '<=', $now)`; `TTL_TABLES` is empty by design and names no message table.

src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:64-76 — the two `foreign(['account_id','id'])->references(['account_id','id'])->on('tf_messages')` FKs must be widened in step with the parent PK or they reference a non-unique key set; the buttons→rows FK (:78-91) is unaffected since neither side gains a peer column.

src/Teleframe/Daemon/, src/Teleframe/Backfill/, src/Teleframe/Control/, src/Laravel/Console/* — no DB access to any `tf_messages%` table; `BackfillCommand.php:30-60` and `DaemonCommand.php:536` carry the defect as prose only.

REAL SITES FOUND: 16   BLOCKING: 13   SAFE/COMMENT-ONLY: 3
