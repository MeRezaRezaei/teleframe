READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
`tf_messages` (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:88) has columns `account_id`, `id`, `peer_type`, `peer_id` and `$table->primary(['account_id','id'])` at line 112. ~31 child tables `tf_messages_*` carry `$table->primary(['account_id','id'])`. `tf_messages_service` is a sibling table. Telegram message ids are PER-CHAT, so (account_id,id) is not unique; the parent PK is about to widen to `['account_id','peer_type','peer_id','id']`.

## YOUR SLICE — THE DELETION / CASCADE / CHILD-TEARDOWN LANE, plus DOC-CODE DRIFT
A. READ IN FULL: src/Teleframe/Ingest/SafeDelete.php (189 lines). Its header comment claims tf_messages is keyed (account_id,id) and it enumerates ~38 `tf_messages*` child tables in a const/list. Report:
   - the exact delete key it uses per table, with file:line
   - whether peer_type/peer_id participate
   - what happens to a child row when TWO peers in the same account both have message id 5: does the teardown delete BOTH peers' rows, delete the wrong one, or leave orphans? This is the highest-risk correctness question in your slice — be precise about silent-overwrite vs error.
   - whether it deletes tf_messages_service and tf_message_search / tf_store_media rows.
B. src/Teleframe/Ingest/MessageSearchIndexer.php — read it and report every place it reads or writes tf_messages rows or their derived tokens, especially the `DB::table('tf_messages')` chain near line 360 and the comment near line 322. Report the join/where key and whether peer is discriminated.
C. src/Teleframe/Store/ — tf_store_media carries `msg_id` (see src/Teleframe/Store/Index/Models/TfStoreMedia.php). Report every place a store-media row is keyed or looked up by message id, and whether it could collide across peers.
D. src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php — only the lines whose FK TARGETS tf_messages or a tf_messages% child; report the exact column lists of both sides. (Another lane covers the generator; you cover only what BREAKS at the FK level.)
E. DOC-CODE DRIFT: grep docs/, README.md, CHANGELOG.md, AGENTS.md, HANDOFF.md, llms.txt, .brain/ for statements about the message primary key, message uniqueness, or "keyed (account_id, id)". Report each doc claim with file:line and one sentence saying whether it becomes FALSE when the parent PK widens. (Law 6 of the project doctrine: stale docs that contradict code are real friction — but do NOT edit anything.)

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/File.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks if the parent PK widens, OR "unaffected — reason">

Group under headings A, B, C, D, E. Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 sed -n '1,190p' file`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — strictly zero-regex there. Be exhaustive but factual; do not speculate about code you did not read.

I'll read the files in my slice.

## A — SafeDelete / cascade / child-teardown

**A1.** `src/Teleframe/Ingest/SafeDelete.php:16`
` * Curated dial: tf_messages is keyed (account_id, id) — the Telegram`
Becomes a false invariant: the whole class is justified by a key shape that no longer exists, so the header now licenses an id-only delete for a peer-scoped table.

**A2.** `src/Teleframe/Ingest/SafeDelete.php:29`
`     * Every `tf_messages*` table that is a CHILD of a message row, keyed`
Same false premise — `(account_id, id)` stops being "exactly like its parent" the moment the parent's PK widens.

**A3.** `src/Teleframe/Ingest/SafeDelete.php:105`
`     * The two PARENT message tables, both keyed (account_id, id).`
False for both `tf_messages` (`200010:112`) and `tf_messages_service` (`200010:456`); both carry `peer_type`/`peer_id` and both widen.

**A4.** `src/Teleframe/Ingest/SafeDelete.php:144` (+ its only use at `:183`)
`    public function deleteMessages(int $accountId, array $messageIds, ?int $peerId = null): int`
**The peer that would discriminate is accepted and then never reaches a delete predicate** — `$peerId` is used only at `:183` to populate `MessagesDeleted`. BLOCKING: the fix's discriminator already arrives as an argument and is discarded.

**A5.** `src/Teleframe/Ingest/SafeDelete.php:152-155`
`            $deleted += DB::table($parent)` / `->where('account_id', $accountId)` / `->whereIn('id', $messageIds)` / `->delete();`
**BLOCKING — highest risk in the slice.** Two peers in one account with message id 5 ⇒ **both peers' parent rows are deleted. Silent over-deletion, not an overwrite and not an error**: no PK violation (the delete matches two rows and both are removed), no exception, no clue, and `$deleted` comes back as 2, so a caller cannot even tell which peer was hit. `peer_type`/`peer_id` do not participate at all.

**A6.** `src/Teleframe/Ingest/SafeDelete.php:158`
`        // The child tables are keyed (account_id, id) exactly like the parents,`
False after widening — and it is the sentence that makes A7 look correct.

**A7.** `src/Teleframe/Ingest/SafeDelete.php:161-164`
`            DB::table($child)` / `->where('account_id', $accountId)` / `->whereIn('id', $messageIds)` / `->delete();`
BLOCKING: for id 5, all 38 listed children lose **both** peers' rows (reactions, replies, views, media, entities, reply-markup rows and buttons…). Consequence beyond over-deletion: the `reply_markup_rows` → `buttons` CASCADE (D3) then fires per surviving row, so the surviving peer's keyboard is torn down by a delete meant for the other peer.

**A8.** `src/Teleframe/Ingest/SafeDelete.php:171`
`        // token rows are keyed the same way and the two must not disagree about`
False — the token rows become peer-scoped (or must be), so "keyed the same way" is exactly the invariant that will be violated.

**A9.** `src/Teleframe/Ingest/SafeDelete.php:176`
`            $indexer->forget($accountId, $messageId);`
BLOCKING: fans out to `MessageSearchIndexer::forget()` which deletes by `(account_id, id)` → **both peers' search tokens are purged for a delete aimed at one peer**, leaving the surviving peer's message permanently unsearchable with no error.

**A10.** `src/Teleframe/Ingest/SafeDelete.php:114-118`
`        'tf_messages',` / `        'tf_messages_service',`
Answering the slice question directly: **yes, `tf_messages_service` is deleted** (it is in `MESSAGE_PARENT_TABLES`, same id-only predicate, same both-peers problem); **yes, `tf_message_search` is purged** — but not from this list, via `forget()` at `:176`; **no, `tf_store_media` is never touched** — no store call exists in this class, so a deleted message leaves its `tf_store_media` row behind (harmless today, see C).

**A11.** `src/Teleframe/Ingest/UpdateIngestor.php:593`
`        // `tf_message_search`, keyed (account_id, id). This update's rows are`
False invariant, and it is the stated reason the ingest delete cannot fight its own audit rows.

**A12.** `src/Teleframe/Ingest/UpdateIngestor.php:613-616`
`     * there is no narrower predicate the schema can express, and inventing one`
**This becomes false and it is the load-bearing excuse for A5/A7.** The parent stores `peer_type`/`peer_id` (`200010:90-91`), so a narrower predicate IS expressible; and for `updateDeleteChannelMessages` the wire carries `channel_id` (`src/Schema/schema/sources/api.tl:349`) which `:645-647` already reads and then hands to an event instead of a predicate. For plain `updateDeleteMessages` the wire carries bare `messages:Vector<int>` (`api.tl:323`, no peer at all), so id-only fan-out is genuinely unavoidable for that one constructor — a fact no docblock states.

## B — MessageSearchIndexer (and the reader it feeds)

**B1.** `src/Teleframe/Ingest/MessageSearchIndexer.php:42`
` * tf_message_search is (account_id, id, token) rows. A query is tokenized by the`
False: the token table cannot stay peer-blind once two peers share message ids, because `(account_id, token, id)` is itself a uniqueness claim.

**B2.** `src/Teleframe/Ingest/MessageSearchIndexer.php:296-299`
`        DB::table('tf_message_search')` / `->where('account_id', $accountId)` / `->where('id', $id)` / `->delete();`
BLOCKING: `index()` is a replace; indexing peer B's message 5 **first deletes peer A's message-5 tokens**, then the insert at `:314` throws. So peer A's index is destroyed and peer B's never lands — a caught error with a silent data-loss side effect, not a clean failure.

**B3.** `src/Teleframe/Ingest/MessageSearchIndexer.php:314`
`        DB::table('tf_message_search')->insert($rows);`
BLOCKING: with PK `(account_id, token, id)` (`2026_09_29_000300:92`) any token shared by two peers' message5 is a **primary-key violation**; and the rows built at `:307-311` carry no peer column, so there is nothing to widen even if the PK were changed.

**B4.** `src/Teleframe/Ingest/MessageSearchIndexer.php:322-324`
`     * SafeDelete removes the tf_messages row; without this the orphan token rows` / `     * would keep a deleted message's id matching a search, and the query would` / `     * join to a row that no longer exists.`
False on both counts after widening: SafeDelete can no longer remove *a* peer's row, and the reader's join can no longer be1:1 on `id`.

**B5.** `src/Teleframe/Ingest/MessageSearchIndexer.php:328-331`
`        DB::table('tf_message_search')` / `->where('account_id', $accountId)` / `->where('id', $id)` / `->delete();`
BLOCKING: cross-peer token wipe, as in A9; and it is the only purge path, so a peer-scoped `SafeDelete` still needs this signature widened.

**B6.** `src/Teleframe/Ingest/MessageSearchIndexer.php:359`
`            // composite key keeps the walk on the primary-key index.`
False: the walk's `orderBy('id')` is no longer on the primary-key index once the PK is `(account_id, peer_type, peer_id, id)`, so the resumption path silently gains a sort.

**B7.** `src/Teleframe/Ingest/MessageSearchIndexer.php:360-365`
`            $batch = DB::table('tf_messages')` / `->select(['id', 'message'])` / `->where('account_id', $accountId)` / `->where('id', '>', $afterId)` / `->orderBy('id')` / `->limit($batchSize)->get();`
BLOCKING twice over: the `select` does not fetch `peer_type`/`peer_id` so `index()` at `:369` cannot write peer-scoped tokens at all, and the single-account `id > $afterId` watermark walks the **global** id space, so once peer B's low ids fall behind peer A's high watermark those messages are **never backfilled** — silent, unbounded index coverage hole on exactly the accounts that need the backfill.

**B8.** `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:149-152`
`        $candidates = DB::table('tf_message_search')` / `->select('id')` / `->where('account_id', $accountId)` / `->whereIn('token', $tokens);`
BLOCKING: the candidate subquery is peer-blind, and with `:164-166` (`groupBy('id')` + `HAVING COUNT(DISTINCT token) = ?`) two peers' messages with id 5 have their **tokens unioned** — the AND is satisfied by the union, so a peer-scoped search returns a message that does not contain the queried tokens. A confident false positive, which this file's own `:110-118` reasoning calls the more dangerous failure mode.

**B9.** `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:169-179`
`        $builder = DB::table('tf_messages')` … `->whereIn('id', $matching)` … `if ($peerId !== null && $peerType !== null) { $builder->where('peer_type', $peerType)->where('peer_id', $peerId); }`
Peer **is** discriminated here, but only as a post-filter on the outer table, so it cannot repair B8, and `whereIn('id', …)` on a widened table is not a key lookup any more — the hot path loses its index seek on the message side.

**B10.** `src/Schema/Mirror/MirrorFactWriter.php:429-433`
`        } catch (QueryException $e) {` / `            $this->unmappedClues[] = 'tf_message_search: token index write failed for message '`
The only reason B3 is survivable: the PK violation is swallowed into an `unmappedClues` string, so the widening turns every cross-peer shared token into a permanently unsearchable message with a clue nobody reads — and this swallow is exactly what the backfill path (B7) depends on.

## C — tf_store_media keyed by message id

**C1.** `src/Teleframe/Store/Index/Models/TfStoreMedia.php:16-17`
` * KEY: the DDL primary key is COMPOSITE (account_id, bucket, msg_id) —` / ` * migration 2026_09_20_000100, $table->primary(['account_id','bucket','msg_id']).`
Unaffected — `bucket` is the peer discriminator here, and it is one Telegram channel per bucket (`TelegramStoreChannel.php:239-241`, title `teleframe store<bucket>`), so `msg_id` is already per-peer.

**C2.** `src/Teleframe/Store/Index/EloquentStoreIndex.php:115-118`
`        DB::table('tf_store_media')->updateOrInsert(` / `            ['account_id' => $accountId, 'bucket' => $bucket, 'msg_id' => $msgId],`
Unaffected — `bucket` is in the upsert key, so no cross-peer overwrite is reachable.

**C3.** `src/Teleframe/Store/Index/EloquentStoreIndex.php:123-128`
`        $row = DB::table('tf_store_media')` / `->where('account_id', $accountId)` / `->where('bucket', $bucket)` / `->where('msg_id', $msgId)->first();`
Unaffected — every media lookup is bucket-scoped; there is no msg_id-only lookup anywhere in `src/Teleframe/Store/` (verified by grep over the whole subtree).

**C4.** `src/Teleframe/Store/Index/EloquentStoreIndex.php:144-148`
`        DB::table('tf_store_media')` / `->where('account_id', $accountId)` / `->where('bucket', $bucket)` / `->where('msg_id', $msgId)` / `->delete();`
Unaffected — same reason; also means A10's "store rows are never purged" leaves a *bucket*-keyed orphan, not an ambiguous one.

**C5.** `src/Teleframe/Store/StoreService.php:493`
`        $row = $this->index->findMedia($this->accountId, $bucket, $msgId);`
Unaffected — bucket carries the peer.

**C6.** `src/Teleframe/Store/StoreService.php:716-724`
`        $msgId = (int) ($expect['msg_id'] ?? 0);` … `$row = $this->index->findMedia($this->accountId, $bucket, $msgId);`
Unaffected — the `(bucket, msg_id)` identity check at `:714` is already peer-complete.

**C7.** `src/Teleframe/Store/StoreService.php:1000-1010`
`        foreach ($this->index->listBuckets($this->accountId, ChannelRegistry::KIND_DATA) as $row) {` / `            if ((int) ($row['channel_id'] ?? 0) === $channelId) { return (string) $row['bucket']; }`
Unaffected for collision purposes (first-match wins, so one channel still maps to exactly one bucket), but it silently picks one of two buckets if a host ever registers the same channel twice — a pre-existing ambiguity, not one the widening creates.

**C8.** `src/Teleframe/Store/StoreService.php:443-447`
`            $msgId = (int) ($row['id'] ?? 0);` / `            if ($msgId <= 0) {` / `                continue;` / `            }` / `            $this->index->upsertMedia($this->accountId, $dataBucket, $msgId, [`
Unaffected — the id is read from a message already scoped to the bucket's channel, and the bucket is passed explicitly.

## D — FK level only (what breaks, not the generator)

**D1.** `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:65-68`
`            $table->foreign(['account_id', 'id'])` / `                ->references(['account_id', 'id'])` / `                ->on('tf_messages')` / `                ->cascadeOnDelete();`
BLOCKING, child→parent: `(account_id, id)` on the **parent** stops being unique, so `up()` is rejected outright (Postgres `there is no unique constraint matching given keys`; MySQL errno 1828) and the whole `migrate` fails. Secondary, worse: if it were made to pass, the CASCADE would delete the *other* peer's media row on every message delete. `tf_messages_media` has **no** `peer_type`/`peer_id` columns at all (`2026_09_14_200012:25-28`), so the child must gain them before the constraint can be re-pointed.

**D2.** `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:72-75`
`            $table->foreign(['account_id', 'id'])` / `                ->references(['account_id', 'id'])` / `                ->on('tf_messages')` / `                ->cascadeOnDelete();`
BLOCKING, identical failure to D1; `tf_messages_entities` PK is `(account_id, id, position)` (`2026_09_14_200011:43`) and the table likewise carries no peer columns.

**D3.** `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:88-91`
`            $table->foreign(['account_id', 'id', 'parent_position'], 'tf_reply_markup_buttons_row_fk')` / `                ->references(['account_id', 'id', 'position'])` / `                ->on('tf_messages_reply_markup_rows')` / `                ->cascadeOnDelete();`
BLOCKING, child→child: the referenced triple `(account_id, id, position)` **is** `tf_messages_reply_markup_rows`' primary key (`2026_09_14_200010:391`), so it stops being unique at the same moment and this constraint is rejected by the same rule; both sides are `tf_messages%` children, so this one needs `peer_type`/`peer_id` threaded through *both* the row and the button tables.

**D4.** `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:112-118`
`        Schema::table('tf_messages_entities', function (Blueprint $table) {` … `$table->dropForeign(['account_id', 'id']);` … `Schema::table('tf_messages_media', …)->dropForeign(['account_id', 'id']);`
BLOCKING: if D1/D2 are re-pointed at the peer quad, these drops hand Laravel the wrong column list and the rollback raises instead of dropping; `down()` must be widened in lockstep.

*(the fourth constraint at `:94-99`, `tf_channel_participants → tf_channels`, targets neither `tf_messages` nor a child — out of slice.)*

## E — Doc-code drift (report only, nothing edited)

**E1.** `docs/schema/mtproto-data-shape-map.md:116`
`keyed `(account_id, id)`. `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php``
**FALSE** after the widening — the "companion table keyed (account_id, id)" rule stops holding for every child too.

**E2.** `docs/schema/model-relation-gap.md:16`
`every optional or non-scalar field lives on its own 1:1 companion table keyed`
**FALSE** — 1:1-ness was already wrong per peer; the *key* claim becomes wrong outright.

**E3.** `docs/schema/model-relation-gap.md:20`
`The `tf_messages` PK is `(account_id, id)` at `...200010:112`.`
**FALSE** — cites a line number whose content changes.

**E4.** `docs/schema/model-relation-gap.md:98`
`  `(account_id, id)` is the `tf_messages` PK (`200010:112`). **Valid.**`
**FALSE and actively harmful** — this is an FK-validation verdict that would have to be re-run; after the widening the referenced pair is no longer unique, so "Valid" is the wrong answer and the `299999:47,54` media/entities FKs become invalid, not merely stale.

**E5.** `docs/schema/model-build-order.md:122-140`
`| **2** | `tf_messages_guestchat_via_from` → `TfMessageGuestchatViaFrom` | `200010:193` | 4 | `(account_id,id)` | …`
**FALSE** — the ~20-row table's key column, repeated per child model (rows 2-20, `:122` through `:140`), all become peer quads; the `belongsTo/hasOne` relations it justifies cannot be built on `(account_id,id)` any more.

**E6.** `docs/superpowers/plans/2026-09-11-tdlib-operational-patterns.md:252` / `:266`
`2. Soft-deletes the matching rows (sets `deleted_at`)` / `- Produces: `SafeDelete::deleteMessages(int $accountId, array $messageIds, ?int $channelId): int``
Partly **FALSE** (`:266`'s `?int $channelId` was never honoured in any predicate) and stale on soft-delete; this is the plan a reader would re-check before touching A5.

**E7.** `docs/subagents/ses_f2cd883f2ffefg0hquX4RK248f.md:121`
`composite PKs `(account_id, id[, position])`, flags as `boolean NOT NULL DEFAULT false```
Provenance record (a past subagent's report), **not a runtime claim** — expected to describe the old schema; leave as history.

**E8.** `docs/subagents/ses_f40c2d43bffetpkgrCFQ7gETwd.md:87`
`Ingest truth tables**: curated dial — `tf_messages` / `tf_messages_service` (upsert on `(account_id, id)`, peer children)`
Provenance record, same call as E7.

**E9.** `docs/verbatim-goals.md:3278`
`Every message table is keyed `(account_id, id)` as a real PRIMARY KEY — `2026_09_14_200010_create_tf_messages_tables.php:112``
Dated archive entry (immutable verbatim/goals index) — it was true when written and the widening makes it historical, which is correct for that file; **do not "fix"**.

**E10.** `docs/verbatim-goals.md:3025`
`what it actually wires is three constraints, in full: `tf_messages_media` `` (account_id, id)` → `tf_messages` CASCADE`
Same — archive of the 299999 audit; the constraint shapes it records are the ones D1-D4 change.

**E11.** `docs/verbatim/2026-10-02-nf5-mirror-correctness-is-the-core.md:34`
`A `` (account_id, id)` primary key that silently overwrites 81% of a real account's history is`
**BECOMES TRUE** once the PK widens — this is the operator's own finding and it is the citation the widening should be validated against.

**E12.** `docs/verbatim-goals.md:4273` / `:4473` / `:4497`
`` `tf_messages` upserts on `(account_id,id)` while `message.id` is unique per CHAT. Quantify``
Same as E11 — already states the defect and the required fix (**"The PK must be widened peer-scoped before any full backfill"**, `:4478`); unaffected by the widening, and it is the doc the other lanes should cite.

---

REAL SITES FOUND: 45   BLOCKING: 31   SAFE: 14
(Tally rule: a site is BLOCKING if the widening makes code delete/return/join the wrong rows, makes a migration fail, or leaves a doc claiming an invariant that no longer holds in a live (`docs/schema`, `docs/superpowers/plans`) doc; SAFE = behaviourally unaffected (all of C, plus the dated verbatim/subagent archives of E7-E12). No files were modified; every command ran under `timeout -k 5`.)
