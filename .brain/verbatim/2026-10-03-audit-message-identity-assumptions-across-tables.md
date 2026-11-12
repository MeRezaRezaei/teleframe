You are an L3 read-only AUDIT agent in repo /home/me/Documents/projects/teleframe. Do NOT modify any file. Produce a precise inventory report only.

CONTEXT: The table `tf_messages` currently declares `primary(['account_id','id'])` and `tf_messages_service` likewise, plus ~31 child tables `tf_messages_*` and `tf_messages_service_*`. We are about to widen the PARENT keys to `primary(['account_id','peer_type','peer_id','id'])`. Telegram message ids are per-chat (per-peer), so (account_id,id) is not unique. We must find EVERY place in the repo that assumes the message identity is (account_id, id) so we can assess blast radius.

YOUR TASK — find and report, with `file:line` and a one-line quote of the relevant code, EVERY site that keys, joins, queries, upserts, deletes, validates, or asserts message identity on `id` alone (or on (account_id, id)) for the tables `tf_messages`, `tf_messages_service`, and any `tf_messages%` / `tf_messages_service%` child table.

Search the WHOLE repo (src/ and tests/ and docs/ and bin/ and any .php/.md/.json). Specifically look for:
1. `updateOrInsert`, `insertOrIgnore`, `upsert`, `firstOrCreate`, `updateOrCreate` calls on these tables — report the key array/args.
2. `DB::table('tf_messages...')` chains with `where('id', ...)` and no peer_type/peer_id predicate.
3. Eloquent relations in `src/Teleframe/Mirror/Models/` that link a message to its children or to a peer — e.g. `hasOne(..., 'id', 'id')`, `hasMany(..., 'id', 'id')`, `belongsTo`. Report the exact local/foreign key pairs. These WILL become ambiguous if two messages in different peers share an id.
4. Any `->getKey()`, `->getKeyName()`, or single-column key assumption on these models.
5. Tests that assert row COUNTS, or that insert the same id in a way that assumes global uniqueness, or that would break if the PK widened.
6. Any raw SQL / DB::raw / schema introspection that reads the primary key columns of these tables.
7. `MirrorFactWriter` / `MirrorFactDecomposer` / `MirrorTableResolver` sites that would need the peer pair to be resolvable for child rows (note: placeRow() builds the upsert key from the LIVE DDL primary key; childRow() fills columns from the RESOLVER's column list — report where those two could disagree).

Use ripgrep (`rg`) with sensible patterns; verify each hit by reading surrounding context rather than trusting the match line. Do NOT trust my description — verify everything yourself.

DELIVERABLE (markdown, in your final message):
- A section per category above. For each site: `path:line` + the code line + a one-sentence note on what breaks if the parent PK widens (or "unaffected — reason").
- A final ranked list: which sites are BLOCKING (must change for correctness) vs COSMETIC/SAFE.
- An explicit statement of how many blocking sites you found.

Keep it dense and factual; no preamble. Note: `src/Teleframe/*` and `src/Core/*` are strictly zero-`preg_*` (never suggest adding regex there).

I'll start by orienting in the repo and confirming the schema facts myself.

Ground truth first, then I'll fan out the per-category audit.

Ground truth confirmed (parent PK at `2026_09_14_200010_create_tf_messages_tables.php:112`, all 31 children `primary(['account_id','id'])`). Fanning out 6 read-only L4 lanes in parallel.

Confirmed via DDL: `tf_message_search` PK is `(account_id, token, id)` with **no** peer columns — one lane's claim corrected. Collecting the rest.

All 6 lanes collected. Verifying the two most load-bearing claims myself before reporting.

All 6 lanes collected and their claims adjudicated. Here is the inventory.

---

# `tf_messages` PK widening — blast-radius audit

## Premise corrections (verified, not assumed)

1. **`tf_messages_service` widens too.** `200010_create_tf_messages_tables.php:444-445` gives it `peer_type`/`peer_id`; its PK at `:456` is `primary(['account_id','id'])`. It has the identical defect and 6 of its own children.
2. **The migrations are HAND-AUTHORED, not generated.** `MigrationGenerator` is *not* in the `SchemaRegenerator` pass list (`src/Schema/Generator/SchemaRegenerator.php:109`), `bin/regenerate no longer produces migrations` (`tests/Schema/ShipDialGoldenTest.php:12`), and `test_curated_migrations_are_hand_authored()` (`:133`) enforces it. Only 1 of 33 migration files carries a generated marker. **Editing the migration is durable — no generator change is needed.** What *is* committed and drives the writer is `mirror-catalog.json`.
3. **`placeRow()` does read the LIVE DDL.** `MirrorFactWriter.php:574` `getIndexes()` → `:582` `$index['primary']===true` → `:536` iterates whatever columns come back. No hardcoded key. So the parent's upsert key auto-widens with the migration — **and the failure mode silently changes from *overwrite* to *row-drop*** (see §7).
4. **A RED gate test for this exact change already exists**: `tests/Store/MessagePeerScopedPrimaryKeyTest.php` (dated today) asserts the identity is `(account_id, peer_type, peer_id, id)` and requires *all* message tables, parents **and children**, to carry both peer columns. It measures 80.98% of a live account's history overwriting.

---

## 1 — Upserts / `updateOrInsert` / `firstOrCreate`

```
src/Teleframe/Ingest/UpdateIngestor.php:386
DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill);
```
**BLOCKING** — the key omits the peer pair even though `$fill` carries `peer_type`/`peer_id` (`:358-359`). This is *the* root defect: id5 in peer B overwrites peer A's row in place, no error.
```
src/Schema/Mirror/MirrorFactWriter.php:555
$db->table($table)->updateOrInsert($key, $row);
```
**Unaffected by itself** — `$key` is introspected live (`:574`), so it widens automatically. The breakage is in the *row values*, not the key — see §7.
```
src/Teleframe/Store/Index/EloquentStoreIndex.php:115-118
DB::table('tf_store_media')->updateOrInsert(['account_id'=>..,'bucket'=>..,'msg_id'=>..], $row);
```
**Unaffected** — `bucket` is the data-channel peer (`UpdateStoredTstoreListener::dataBucketFor`), so `msg_id` is already peer-scoped.
```
src/Teleframe/Handler/UpdateDispatcher.php:563-567
// No childKey(): the scalar key is the real identity (tf_messages is keyed (account_id, id)).
$key = $model->getKey();
```
**BLOCKING** — `TfMessage` publishes no `childKey()`, so the per-process forward guard dedupes two peers' same-id messages as one and silently starves a handler. Same fallback at `:508`.

## 2 — `DB::table('tf_messages…')` chains with `where('id', …)` and no peer predicate

```
src/Teleframe/Ingest/UpdateIngestor.php:398
$stored = $modelClass::forAccount($accountId)->where('id', $id)->first();
```
**BLOCKING** — re-read after upsert returns the wrong peer's row; `UpdateStored` then fires a handler on another chat's message.
```
src/Teleframe/Ingest/SafeDelete.php:152-155
$deleted += DB::table($parent)->where('account_id', $accountId)->whereIn('id', $messageIds)->delete();
```
**BLOCKING, highest severity** — a delete of id 5 in one chat **purges id 5 in every other chat**. Not an overwrite and not an error: both rows match, both are removed, and `$deleted` returns 2, so the caller cannot even tell which peer was hit. `$peerId` is already a parameter (`:144`) and is used **only** for the event (`:183`), never for the predicate.
```
src/Teleframe/Ingest/SafeDelete.php:161-164
DB::table($child)->where('account_id', $accountId)->whereIn('id', $messageIds)->delete();
```
**BLOCKING** — all 38 children lose both peers' rows; the `reply_markup_rows → buttons` CASCADE then tears down the surviving peer's keyboard.
```
src/Laravel/Http/Controllers/Dashboard/TgController.php:234-237
return TfMessage::forAccount($accountId)->whereIn('id', $ids)->get()->keyBy('id')
```
**BLOCKING** — `$ids` are `tf_dialogs.top_message` values from many dialogs; `keyBy('id')` drops one and the dashboard renders another chat's text.
```
src/Teleframe/Ingest/MessageSearchIndexer.php:360-365
$batch = DB::table('tf_messages')->select(['id','message'])->where('account_id',$accountId)->where('id','>',$afterId)->orderBy('id')->limit($batchSize)->get();
```
**BLOCKING twice** — the `select` omits `peer_type`/`peer_id` so `index()` *cannot* write peer-scoped tokens; and the account-wide `id > $afterId` watermark walks the global id space, so a new peer's low ids fall behind an old peer's high watermark and are **never backfilled**.
```
src/Teleframe/Ingest/Queries/MessageSearchQuery.php:169-176
$builder = DB::table('tf_messages')->where('account_id',$accountId)->whereIn('id',$matching)->orderBy('id')->limit($limit);
```
**BLOCKING** — the peer predicate at `:178-182` applies only when *both* `$peerId` and `$peerType` are non-null; the `id` subquery at `:149-152` is peer-blind. With nulls the search is account-wide across peers.
```
src/Teleframe/Ingest/Queries/MessageQuery.php:79-94
$builder = $this->where('id', '<', $messageId)->orderByDesc('id')->limit($limit);
```
**BLOCKING if called unscoped** — `forPeer()` (`:38-44`) does add the predicate, but the `forPeer($peerId)` overload with null `$peerType` filters `peer_id` alone, which is peer-*type*-ambiguous.
```
src/Teleframe/Repositories/MessagesUnion.php:104-113
->where('account_id',$accountId)->where('peer_type',$peerType)->where('peer_id',$peerId);
```
**Unaffected** — already peer-scoped on both sides of the UNION. This is the correct pattern.

## 3 — Eloquent relations (74 sites, all id-only)

```
src/Teleframe/Mirror/Models/TfMessage.php:60,65,70,…,210   (31 relations)
return $this->hasOne(TfMessageFromId::class, 'id', 'id'); // + hasMany(TfMessageEntity::class,'id','id') etc.
```
**BLOCKING ×31** — `hasOne` returns the *first wrong-peer* row; `hasMany` (entities, replyMarkupRows, restrictionReason) mixes rows from both peers into one collection.
```
src/Teleframe/Mirror/Models/TfMessageService.php:49,54,59,64,69,74   (6 relations)
return $this->hasOne(TfMessageServiceFromId::class, 'id', 'id');
```
**BLOCKING ×6** — same defect on the sibling table, which also carries the peer columns.
```
src/Teleframe/Mirror/Models/  (37 child models, e.g. TfMessageMedia.php:70, TfMessageFromId.php:45, TfMessageReplyTo.php:41)
return $this->belongsTo(TfMessage::class, 'id', 'id');
```
**BLOCKING ×37** — `$child->message` resolves to an arbitrary row of `tf_messages` with that `id` across *every peer*. Safe today only because `(account_id,id)` happens to be unique.
```
src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:78
$buttons->where('id', $this->getKey());
```
**BLOCKING** — a hand-patched substitute for the missing composite key (its own docblock at `:57-68` admits it). Pulls in another peer's buttons at the same `position`.
```
src/Schema/Eloquent/AccountScope.php:20-24
$builder->where($model->qualifyColumn('account_id'), $accountId);
```
**BLOCKING (aggravating)** — the *only* thing scoping the 74 relations above, and it is a **no-op whenever no `AccountContext` is active**. No peer leg at all.
```
src/Teleframe/Mirror/Models/TfMessageReplyTo.php:41 + migration 200010:213-216
return $this->belongsTo(TfMessage::class, 'id', 'id');   // reply_to_msg_id / reply_to_top_id have NO relation
```
**BLOCKING (gap)** — the reply *target* has no relation at all; its peer columns (`reply_to_peer_id_type`/`_id`) exist in the DDL and are referenced by nothing. Deferred by design per the migration comment at `:225-227`.

## 4 — Single-column key assumptions

```
src/Schema/Eloquent/TfMirrorModel.php:16-18
public $incrementing = false;  protected $keyType = 'int';  protected $primaryKey = 'id';
```
**BLOCKING** — base class of `TfMessage`, `TfMessageService` and all 37 children. Widening the DB key leaves Eloquent asserting a key that is no longer unique.
```
src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:78   (getKey())
src/Laravel/Providers/TeleframeServiceProvider.php:338
return ['stored'=>count($messages), 'root'=>$root->getKey(), 'reason'=>null];
```
First **BLOCKING** (already lossy; real PK is `(account_id,id,position)`). Second **COSMETIC** — a diagnostic string, never a lookup key.
```
src/Teleframe/Mirror/Models/TfMessageSearch.php:52   protected $primaryKey = 'account_id';
src/Teleframe/Store/Index/Models/TfStoreMedia.php:33  return ['account_id','bucket','msg_id'];
```
**Unaffected** — both already composite/peer-carrying. Note: one lane claimed `TfMessageSearch`'s key is `(account_id, peer_type, peer_id, …)`; **refuted** — its DDL primary is `(account_id, token, id)` (`2026_09_29_000300:92`) with **no** peer columns, which makes it blocking, not safe.
```
No find() / findOrFail() / whereKey() exists on any message-backed model in src/.
```
**Confirmed by exhaustive grep** — the `whereKey()` sites are `TfAccount` and Vault models only. But `tests/` **does** call `TfMessage::query()->find(55)` — see §5, worst failure mode.

## 5 — Tests

**5a/5b/5c/5d/5e/5f — blocking:**
```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:132
self::assertCount(   // test_the_pre_fix_key_collapses_two_peers_messages_into_one_row
```
**BLOCKING** — asserts the *current* collapse to 1 row (the historical RED proof). Must be deleted or inverted.
```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:294
self::assertSame([], $narrow, ...);   // test_no_message_child_table_is_left_narrower_than_its_peer_scoped_parent
```
**BLOCKING** — reads every child's live PK and demands both peer columns. **Widening the two parents alone fails this test.** A parent-only fix is provably incomplete.
```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:337/359
self::assertCount(1, $kinds, ...);   // test_the_per_peer_index_is_not_left_duplicated_by_the_primary_key
```
**BLOCKING** — forces removal of the now-duplicate index at `200010:119`. The widening is inseparable from dropping it.
```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:240
$stored = $db->table($table)->where('account_id', 1)->where('id', 5)->get();
```
**BLOCKING** — table-driven sweep over parents *and* every child; parents go green, the 31 children still collapse.
```
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:150
self::assertSame([], $mismatched, ...);   // test_every_catalog_table_ships_the_key_the_resolver_writes
```
**BLOCKING** — compares shipped `primary([...])` against `['account_id'] + $table->keyColumns`. `mirror-catalog.json` gives `tf_messages` no explicit `key`, so `deriveKeyColumns()` returns `['id']`. Fails for the parent **and all children** (children inherit `$parentKeyCols` verbatim at `MirrorTableResolver.php:88`).
```
tests/Mirror/RelationIntegrityTest.php:65,67['child'=>'tf_messages_media','fk'=>['account_id','id'],'parent'=>'tf_messages','action'=>'CASCADE',...],
```
**BLOCKING** — `:110` matches `$fk['columns'] === $expected['fk']` by strict equality.
```
tests/Mirror/RelationIntegrityTest.php:169
self::assertSame(['account_id','id','parent_position'], $buttonFk[0]['columns'], '...or it is not unique within a message');
```
**BLOCKING** — exact-array assertion on the buttons→rows FK.
```
tests/Mirror/RelationIntegrityTest.php:144,150,177,178,187
self::assertSame('id', $media->getForeignKeyName(), 'TfMessage::media() foreign key must be the shared message key half');
```
**BLOCKING** — these assertions *pin the invariant being widened*. They will fail on the widening commit.
```
tests/Mirror/RelationIntegrityTest.php:243,288
DB::table('tf_messages_media')->insert(['account_id'=>self::ACCOUNT,'id'=>77, ...]);
```
**BLOCKING** — parent at `:234` supplies `peer_type=1, peer_id=501558149`; the children supply neither half, so under a widened FK they name no parent row.
```
tests/Mirror/RelationIntegrityTest.php:211,221
$this->expectException(QueryException::class); // "orphan rejected by the FK"
```
**BLOCKING — silently passes for the WRONG REASON.** Once the parent widens and the child does not, SQLite raises `foreign key mismatch` at INSERT. Identical exception type ⇒ green while proving nothing about orphan rejection.
```
tests/Schema/Mirror/MessageMirrorTest.php:57,71,85,112,134
$message = AccountContext::for(42, fn () => TfMessage::query()->find(55));
```
**BLOCKING — the worst failure mode in the tree.** Widening a composite PK does **not** change Eloquent's `find()`, so all five lookups keep returning a row while `id=55` now denotes one row *per peer* and `find(55)` silently picks an arbitrary one. Green tests, wrong row.
```
tests/Schema/Mirror/MessageMirrorTest.php:78-89
DB::table('tf_messages')->insert(['account_id'=>42,'id'=>56,'constructor'=>'messageEmpty']);  // assertSame(0, $message->peer_type)
```
**BLOCKING** — omits the peer columns, relying on `->default(0)`, and `:89` *encodes the (0,0) sentinel as expected behaviour*. Widening promotes that sentinel to a load-bearing key leg.
```
tests/Ingest/PeerChildCarriesAuthorPeerTest.php:108,134-140,159
$row = $db->table('tf_messages_from_id')->where('account_id',self::ACCOUNT)->where('id',4242)->first();
```
**BLOCKING** — six peer-child tables read back on a two-column predicate that no longer names a row.
```
tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:492
return $db->table($table)->where('account_id', self::ACCOUNT)->where('id', $id)->count();
```
**BLOCKING** — hardcodes the two-column identity in code (used by the delete assertions at `:309`, `:412`). Its `keyedRow()` fixture at `:449` does adapt dynamically; only its docblock (`:443`) is stale.
```
tests/Pg/FullMirrorPgTest.php:87-88
$assertPkCovers('tf_messages', ['account_id','id']);
```
**COSMETIC — silently degrades to a no-op.** `assertPkCovers` (`:72-78`) is `assertStringContainsString` over `pg_get_constraintdef`, so the 4-column key still contains both tokens. It would equally pass on `PRIMARY KEY (account_id)` alone. Should be tightened.
**Unaffected (verified):** `tests/Pg/DeferredFkTest.php:165`, `tests/Console/BackfillCommandTest.php:206,228`, `tests/Ingest/TtlJanitorTest.php:46`, `tests/Ingest/Queries/MessageSearchQueryTest.php:60`, `MessageSearchPlanTest.php:261`, `MessageMirrorTest.php:145` (dup id across *accounts*, separated by both keys), `RelationIntegrityTest.php:277`, `RichMessageChildPlacesRowTest.php:171`, `Schema/MigrationGeneratorTest.php:145`, `MirrorCatalogShipsInMigrationsTest.php:167` (gap tables only), `Ingest/MysqlFaultInjectingConnection.php:58`, `tests/Schema/AccountIsolationTest.php`, `PeerResolutionTest.php`, `MySqlDialPortabilityTest.php`.

## 6 — Raw SQL / `DB::raw` / schema introspection / FK / generator

```
src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:112
$table->primary(['account_id', 'id']);            // tf_messages
```
**BLOCKING — the target line.** The 31 sibling `primary(['account_id','id'])` declarations at `:131,138,145,153,176,183,190,198,224,231,238,252,259,266,273,280,287,294,301,308,315,322,345,356,369,383,391(+position)`, plus `200011:43` (`entities`, `+position`), `200012:86` (`media`), `200012:194` (`service_action`), `2026_09_29_000200:80` (`rich_message`), and `:456` (`tf_messages_service`) must widen in lockstep — the children have no peer columns at all.
```
src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:119
$table->index(['account_id', 'peer_type', 'peer_id', 'id']);
```
**BLOCKING** — byte-for-byte the widened PRIMARY KEY. Leaving it yields two identical B-trees on the hottest table and fails `MessagePeerScopedPrimaryKeyTest:337`. **Delete in the same edit as `:112`.**
```
src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:65-68, 72-75
$table->foreign(['account_id', 'id'])->references(['account_id', 'id'])->on('tf_messages')->cascadeOnDelete();
```
**BLOCKING — migration-order failure.** `(account_id,id)` stops being unique, so `up()` is rejected outright (PG `no unique constraint matching given keys`; MySQL errno 1828). Worse if forced: the CASCADE would delete the *other* peer's media/entities on every message delete.
```
src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:88-91
$table->foreign(['account_id','id','parent_position'],'tf_reply_markup_buttons_row_fk')->references(['account_id','id','position'])->on('tf_messages_reply_markup_rows')->cascadeOnDelete();
```
**BLOCKING** — the referenced triple *is* `tf_messages_reply_markup_rows`' primary key (`:391`), so it loses uniqueness at the same instant. Both sides need the peer pair; the 6-column auto-name would exceed 64 chars, so an explicit name is required.
```
src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:112-118
Schema::table('tf_messages_media', fn($t) => $t->dropForeign(['account_id','id']));
```
**BLOCKING** — `down()` hands the wrong column list to `dropForeign()` and the rollback raises instead of dropping.
```
bin/prove-mysql-curated-dial.php:119-124
$pkCols = array_map(fn($k)=>$k->Column_name, DB::select('SHOW KEYS FROM `tf_messages` WHERE Key_name = "PRIMARY"'));  sort($pkCols);
$assert($pkCols === ['account_id','id'], 'tf_messages composite PK (account_id, id)');
```
**BLOCKING** — exact-equality on the sorted PRIMARY KEY column list; exits non-zero on widening.
```
src/Schema/Generator/MigrationGenerator.php:186 / :196
"    \$table->primary('id');"   /   "    \$table->unique(['peer_id','message_id','account_id'], 'ux_tf_messages_scope');"
```
**Unaffected** — dead emitter. `MigrationGenerator` is absent from the `SchemaRegenerator` pipeline and `tests/Schema/ShipDialGoldenTest.php:12` states "bin/regenerate no longer produces migrations". **No generator change is needed.** Its `:196` unique is the one place a peer appears in a key and it lacks `peer_type` — not a model to copy.
```
src/Schema/Mirror/MirrorFactWriter.php:574 / :582 / :603
$indexes = $db->getSchemaBuilder()->getIndexes($table);   / if ($index['primary']===true && …)  /  getColumnListing($table)
```
**Unaffected** — key read live, so it widens for free; `getColumnListing` returns names only.
```
src/Teleframe/Repositories/MessagesUnion.php:136   DB::raw($column) / DB::raw('NULL AS '.$column)
src/Teleframe/Ingest/Queries/MessageSearchQuery.php:166   havingRaw('COUNT(DISTINCT token) = ?', …)
bin/prove-mysql-curated-dial.php:108   DB::select('SHOW COLUMNS FROM `tf_messages` LIKE "peer%"')
tests/Store/MessagePeerScopedPrimaryKeyTest.php:533/556   PRAGMA table_info / sqlite_master
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:666/690   strpos("Schema::create('" … '$table->primary('
tests/Pg/FullMirrorPgTest.php:58/96   pg_get_constraintdef / information_schema.columns
tests/Concerns/RunsPostgresMigrations.php:127   pg_constraint teardown
tests/Schema/MySqlDialPortabilityTest.php:338/351   ->foreign( / ->primary(
```
**All unaffected** — projection fragments, `peer%` column existence, or parsers that read the DDL rather than restating it (so they follow the widening). Note `MySqlDialPortabilityTest:338` still passes: the widened auto FK names are 56 and 58 chars, under the 64 limit.

## 7 — The mirror pipeline: where `placeRow()` and `childRow()` disagree

**(a) Live DDL — confirmed.** `primaryKeyColumns()` (`:567`) → `getIndexes()` → `$index['columns']` where `primary===true`. **No hardcoded key array in the file.** The parent's upsert key auto-widens.

**(b) The upsert key for `tf_messages`.** Live DDL, so it gains `peer_type`/`peer_id`. Are they in the row values? For `message` (TL line 121) `peer_id:Peer` is **mandatory**, and `MirrorFactDecomposer::fillPeerHalf()` (`:425-474`) resolves it and writes both halves at `:473`. **But it is not guaranteed:** `fillPeerHalf` returns without writing either half when the payload has no peer field (`:453-457`) or the peer does not normalize to a non-zero pair (`:465-471`), and `messageEmpty` declares `peer_id:flags.0?Peer` — **optional**.

On a length mismatch **nothing raises and nothing fabricates**: `:536-553` collects the uncovered columns, returns a clue string, and `write()` files it in `fkClues` (`:322-325`) without counting the row. **New failure class:** every peerless or peer-unresolvable `tf_messages` row stops landing at all — loud in the ledger, but real data loss the current suite never asserts against `tf_messages`. The old2-column case had no such path, because the peer columns carry `->default(0)` and were not part of the key.

**(c) Children — silent last-write-wins, NOT a duplicate-key error. This is the highest-risk item.**
```
src/Schema/Mirror/MirrorTableResolver.php:88
$this->appendChild($tfName, $fieldName, $shape, $keyCols, $children);
```
**BLOCKING** — the parent's resolver `keyCols` (`['id']`) is threaded verbatim into every child's `keyColumns` and column list.
```
src/Schema/Mirror/MirrorFactDecomposer.php:365-367
if (in_array($column->name, $child->keyColumns, true)) { if (array_key_exists($column->name, $parentRow)) { … } }
```
**BLOCKING — the child-link point.** A child row copies the parent's key columns **by name** from `$parentRow`. Widening the parent's key does **not** widen the child's; it silently produces a child keyed on a subset. Nothing here consults the parent's DDL.
```
src/Schema/Mirror/MirrorTableResolver.php:146-159
if ($entry->key !== null) { … }   /   if ($first[0] === 'id' || $first[0] === 'peer') { … return [$first[0]]; }
```
**BLOCKING — the resolver-side root.** `tf_messages`'s catalog `base[0]` is `id`, so `deriveKeyColumns()` returns `['id']` unconditionally. **The resolver has no database connection and never will** — it derives identity from the catalog *name*. An explicit catalog `key` of `["peer_type","peer_id","id"]` is the only lever, and it propagates to all ~31 children at `:88` → `:229/316/323` → `makeChildPkCols()` `:587-594`, which simultaneously demands peer columns on tables that ship none.
```
src/Schema/Mirror/MirrorCtorSplitter.php:39
'base' => array_values(array_filter($parent['base'], fn (array $b) => in_array($b[0], $paramNames, true))),
```
**BLOCKING (sibling)** — `tf_messages_service` inherits `base[0]=id` and therefore the same `['id']` key, from a table the splitter manufactures off the wire.
```
src/Schema/Mirror/MirrorFactWriter.php:400-429
$this->searchIndex->index((int)($row['account_id'] ?? 0), (int)($row['id'] ?? 0), (string)$row['message']);
```
**BLOCKING** — drops the peer halves from `$row` even though the row carries them, reproducing the cross-peer token collapse on the backfill path.
```
src/Schema/Mirror/MirrorFactWriter.php:429-433
} catch (QueryException $e) { $this->unmappedClues[] = 'tf_message_search: token index write failed for message '…
```
**The reason the search breakage is survivable — and itself the problem**: the PK violation is swallowed into a clue string, so every cross-peer shared token becomes a permanently unsearchable message.

**Concrete collision (c):** account 1, `id=5`, peers `(1,777)` and `(2,-99)`. Parents place as two rows once widened. Their `tf_messages_from_id`, `_media`, `_entities`, `_reactions`, `_replies`, `_rich_message`, `_reply_markup_rows*` children all reduce to `{account_id:1, id:5}`. The second peer issues an **UPDATE**: peer A's child row is silently overwritten in place. No exception, no clue, `inserted` still increments. This is the exact failure the repo already documented and hand-fixed for `tf_messages_reply_markup_rows_buttons` — see `200010:411-424`: *"The failure was silent and worse than a lost row… overwriting button #1's text, data and url instead of inserting."* The buttons table was saved by adding `parent_position` to its own PK; the ~31 depth-1 children have no equivalent coordinate, because the peer pair is not in their column list. **A parent-only widening converts an overwrite into orphaned/misplaced children — strictly worse than today's state, which is still internally consistent.**

**Degrade tests:** `MirrorFactWriterUnplaceableKeyDegradesTest` enforces degrade-never-escalate, never fabricate a key, two peerless facts must degrade rather than raise `UniqueConstraintViolation`, and a correctly-keyed redelivery must converge. A widened key keeps all four and exercises the third harder. `MirrorResolverKeyMatchesShippedDdlTest:150` breaks **loudly and immediately** on a parent-only widening — the good outcome.

## Cross-cutting: the search index is a second, independent widening

```
src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:92
$table->primary(['account_id', 'token', 'id']);
src/Teleframe/Ingest/MessageSearchIndexer.php:296-299, 314, 328-331
DB::table('tf_message_search')->where('account_id',$accountId)->where('id',$id)->delete();  /  ->insert($rows);
```
**BLOCKING** — the token table has **no peer columns** and its PK is itself a uniqueness claim. `index()` is a *replace*: indexing peer B's message 5 **first deletes peer A's message-5 tokens**, then the insert throws. Peer A's index is destroyed and peer B's never lands — a caught error with a silent data-loss side effect.
```
src/Teleframe/Ingest/Queries/MessageSearchQuery.php:149-166
$candidates = DB::table('tf_message_search')->select('id')->where('account_id',$accountId)->whereIn('token',$tokens);  … groupBy('id') HAVING COUNT(DISTINCT token) = ?
```
**BLOCKING** — two peers' messages with id 5 have their **tokens unioned**, so the AND is satisfied by the union: a peer-scoped search returns a message that does not contain the queried tokens. A confident false positive — which this file's own `:110-118` reasoning names as the more dangerous failure mode.

---

## Doc-code drift (live docs become false)

`docs/schema/mtproto-data-shape-map.md:116` · `docs/schema/model-relation-gap.md:16,20,98` (the `:98` "**Valid**" FK verdict becomes *invalid*, not merely stale) · `docs/schema/model-build-order.md:122-140` (~20 rows keyed `(account_id,id)`) · `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:94` (*"disjoint id spaces guaranteed by Telegram"* — factually false, and the stated reason for the keying) and `:146` (the parent-PK rule for every table) · `docs/superpowers/plans/2026-09-11-tdlib-operational-patterns.md:252,266` (already stale on soft-delete and on `?int $channelId`, which was never honoured in any predicate).

**Leave alone (immutable/provenance):** `docs/verbatim/**` (byte-for-byte archive), `docs/subagents/**` (past-agent reports), and the dated archive entries in `docs/verbatim-goals.md:3025,3278,4273,4473,4497` — except `:3278`, which is the *derived* goals index and pins exact line numbers of the `primary([...])` declarations, so it legitimately moves. `docs/verbatim/2026-10-02-nf5-mirror-correctness-is-the-core.md:34` and `docs/verbatim-goals.md:4478` (*"The PK must be widened peer-scoped before any full backfill"*) are the citations to validate against.

## Now-false code comments (cheap, but they license the bug)

`SafeDelete.php:16,29,105,158,171` · `UpdateIngestor.php:37,592,593,613-616` (**`:613-616` is the load-bearing excuse**: *"there is no narrower predicate the schema can express"* — false, the parent stores both peer columns; and for `updateDeleteChannelMessages` the wire carries `channel_id`, which `:645-647` already reads and then hands to an event instead of a predicate. Only bare `updateDeleteMessages` (`messages:Vector<int>`, `api.tl:323`) genuinely has no peer — a fact no docblock states) · `UpdateDispatcher.php:421,562-563` · `MessageSearchIndexer.php:42,322-324,359`. Conversely `src/Teleframe/Handler/Update.php:131` already asserts the *post*-widen truth.

---

## Ranked: BLOCKING vs COSMETIC/SAFE

**BLOCKING — 54 distinct change locations across 30 files.** Ordered by dependency (each step is a prerequisite for the next):

| # | Site | Why it gates |
|---|---|---|
| 1 | `200010:119` index | **Delete first** — it becomes a duplicate of the new PK |
| 2 | `200010:112`, `:456` + 33 child `primary([...])` lines | the widening itself; children have no peer columns yet |
| 3 | `mirror-catalog.json` `tf_messages` entry + `MirrorTableResolver:146-159` | the only lever that moves the resolver's key; propagates to children at `:88` |
| 4 | `MirrorFactDecomposer:365-367` `childRow()` | parent key widened, child key frozen ⇒ silent child overwrite |
| 5 | `MirrorCtorSplitter:39` | same for `tf_messages_service` |
| 6 | `299999:65,72,88` FKs + `:112-118` `down()` | **migrate fails outright** until re-pointed at the quad |
| 7 | `2026_09_29_000300:92` `tf_message_search` PK + `MessageSearchIndexer:296,314,328` + `MessageSearchQuery:149` | second, independent widening; silent index destruction |
| 8 | `UpdateIngestor:386,388,398` | the root overwrite, plus its re-read and its search write |
| 9 | `SafeDelete:144,152,161,176` | over-deletes every peer's rows and tokens |
| 10 | `TfMirrorModel:16-18` + 74 relations + `TfMessageReplyMarkupRows:78` + `AccountScope:20` | relations read across peers |
| 11 | `UpdateDispatcher:508,564` | cross-peer dedupe drops real updates |
| 12 | `TgController:234-237`, `MessageQuery:79-94`, `MessageSearchQuery:169` | wrong-row reads / lost index seeks |
| 13 | `bin/prove-mysql-curated-dial.php:119-124` | exits non-zero |
| 14 | 13 test sites (§5) | gate + assertions pin the old invariant; two pass for the wrong reason |
| 15 | 6 live doc files (§doc-drift) | `model-relation-gap.md:98` is an actively wrong FK verdict |

**COSMETIC (fix while you are there):** `FullMirrorPgTest:87-88` (substring check silently degrades to a no-op — tighten it, it is currently a gate in name only) · `TeleframeServiceProvider:338` diagnostic `root` · the ~20 now-false code comments in `SafeDelete`/`UpdateIngestor`/`UpdateDispatcher`/`MessageSearchIndexer` — cheap, but `UpdateIngestor:613-616` is the written excuse the bug hides behind, so it is effectively blocking.

**SAFE (verified unaffected):** migration `:119` is the sole exception (see #1) · `MessagesUnion:104-113` (already peer-scoped — the model to copy) · `EloquentStoreIndex:115,123,144` + `TfStoreMedia:33` (`bucket` is the peer) · all `raw`/`DB::raw`/projection fragments (`MessagesUnion:136`, `MessageSearchQuery:166`) · every schema parser that *reads* the DDL rather than restating it (`MirrorResolverKeyMatchesShippedDdlTest:666/690`, `MessagePeerScopedPrimaryKeyTest:533/556`, `FullMirrorPgTest:58/96`, `MySqlDialPortabilityTest`) · `MirrorFactWriter:555/574/582` (live-DDL key auto-widens) · `MigrationGenerator` entirely (out of pipeline; migrations are hand-authored) · `showCOLUMNS … LIKE "peer%"` · 18 unaffected tests · every non-message domain (`TfUser`, `TfChat`, `TfDialog`, Vault/Identity morphs, `tf_store_*` non-media) · dated `docs/verbatim/**` and `docs/subagents/**`.

---

## Count

**54 blocking sites across 30 files**, plus 6 live docs that assert the opposite. **Zero files were modified.** The two silent traps no assertion currently catches are `MessageMirrorTest:57` (`find(55)` stays green under a composite PK while selecting an arbitrary peer) and `RelationIntegrityTest:211,221` (orphan-rejection proofs go green for the wrong reason via `foreign key mismatch`). The structural warning: **widening the parents alone is provably incomplete and strictly worse than today** — it converts a parent overwrite into *orphaned children* plus a *hard migrate failure*, and `MessagePeerScopedPrimaryKeyTest:294` already encodes the invariant that says so.
