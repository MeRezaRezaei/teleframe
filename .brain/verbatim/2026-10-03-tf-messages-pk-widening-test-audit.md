READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. You must NOT run the test suite (no `composer verify`, no `vendor/bin/phpunit` full run). You may run a SINGLE targeted test file only if needed, behind a timeout, and only if the repo has vendor/ installed — but prefer pure static reading. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
`tf_messages` (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:88) has columns `account_id`, `id`, `peer_type`, `peer_id`, declared `$table->primary(['account_id','id'])` at line 112, plus a redundant index on `['account_id','peer_type','peer_id','id']` at line 119. All ~31 child tables `tf_messages_*` carry `$table->primary(['account_id','id'])`. `tf_messages_service` is a sibling table.

Telegram message ids are PER-CHAT. id 5 can exist in two peers of the same account. We are about to widen the parent PK to `primary(['account_id','peer_type','peer_id','id'])`.

## YOUR SLICE (category 5 only) — THE TEST TREE
Find every test that would BREAK, silently pass for the wrong reason, or become MISLEADING when the parent PK widens. Specifically:
5a. Tests that assert ROW COUNTS on tf_messages / tf_messages_service / any tf_messages% table (e.g. `assertDatabaseCount`, `assertCount` on a fetched collection, `count($rows)`, `->count()` compared to a literal).
5b. Tests that INSERT the same `id` value in two different places — or the same id across different peer_type/peer_id — thereby assuming (account_id,id) is globally unique. Also tests that insert into tf_messages WITHOUT setting peer_type/peer_id (relying on the defaults 0/0), which would collide once the PK includes those columns.
5c. Tests that assert the SHAPE of the DDL: any test reading `PRIMARY KEY` columns / `SHOW INDEX` / information_schema, or asserting `primary(['account_id','id'])` for these tables. Note these tests may encode the OLD key as the expectation and would need updating.
5d. Tests that depend on a UNIQUE constraint violation / duplicate-key error when inserting a duplicate (account_id,id) — these would no longer throw once the peer pair is part of the key.
5e. Tests whose SETUP writes a message row and a child row sharing only `id`, where the child lookup is `where('id', ...)` alone — a widened parent key changes what "the" row is.
5f. Any test helper / fixture / factory / ShippedSchema-like helper (e.g. tests/Schema/Shipped*.php, tests/Ingest/MysqlFaultInjectingConnection.php) that hardcodes the message table key.

Search tests/ exhaustively, plus any test-ish files in src/. Suggested:
  rg -n "tf_messages" tests src
  rg -n "assertDatabaseCount|assertCount|->count\(\)|count\\(" tests
  rg -n "PRIMARY KEY|information_schema|SHOW (INDEX|KEYS)|getDoctrineSchema|getColumns|Schema::getColumnListing" tests src
  rg -ln "peer_type|peer_id" tests
For each candidate READ 30-60 lines of context to verify; a table name in a comment is not a site. Report the test file:line of the ASSERTION (and the setup line separately if it is the real assumption).

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/Test.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks / becomes misleading if the parent PK widens, OR "unaffected — reason">

Group by sub-category (5a..5f) with a heading per group. Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 rg ...`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — strictly zero-regex there. Be exhaustive but factual; do not speculate about code you did not read.

I'll audit the test tree systematically. Starting with broad searches.

`tests/Store/MessagePeerScopedPrimaryKeyTest.php` is a strong lead. Reading it plus the DDL-shape candidates.

The gate test already exists and asserts the *widened* key. Now sweeping categories 5a/5b/5d/5e.

Now the high-signal greps: row counts on tf_messages, duplicate-key expectations, and `where('id')` child lookups.

Now reading the concrete candidates with context.

RichMessage test is `no such table` — safe. Checking the FK migration and remaining candidates.

Now hunting inserts into tf_messages (5b) — especially ones omitting peer_type/peer_id.

Checking the migration columns, the `keyedRow` helper, and ShippedStoreSchema (5f).

Final sweep: literal `['account_id', 'id']` expectations and remaining primary-key assertions.

FullMirrorPgTest has explicit `$assertPkCovers` for tf_messages. Reading it plus MirrorCatalogShipsInMigrationsTest.

I read every candidate with context. Report below.

---

## 5a. Tests that assert ROW COUNTS on tf_messages / tf_messages% tables

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:132
        self::assertCount(
```
BREAKING — `test_the_pre_fix_key_collapses_two_peers_messages_into_one_row` asserts the two-peer insert collapses to **1** row (the historical RED proof). Widening the parent PK produces 2 rows → fails. Its own message at :135 already says "either the PK was widened (correct…)". This test must be deleted or inverted as part of the change.

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:160
        self::assertCount(3, $rows, 'three peers each holding message id 5 must be three rows');
```
Currently RED (pre-widening); becomes GREEN. The one assertion here that *drives* the change.

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:189
        self::assertCount(1, $rows, 're-ingesting the same message must upsert, not duplicate');
```
unaffected — the idempotence half; both writes share the same peer pair, so a widened key still yields 1 row.

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:240
            $stored = $db->table($table)->where('account_id', 1)->where('id', 5)->get();
```
BREAKING (via the `assertSame` at :247) — this table-driven sweep covers `tf_messages`, `tf_messages_service` **and every child**; the two parents pass after widening, the 31 children still collapse to 1 row.

```
tests/Mirror/RelationIntegrityTest.php:265
        self::assertSame(1, DB::table('tf_messages_media')->count());
```
BREAKING (setup first) — the parent at :234-242 supplies `peer_type=1, peer_id=501558149` while both children at :243-263 supply neither, so the widened FK has no matching child-side value. Counts here never run.

```
tests/Pg/DeferredFkTest.php:165
        self::assertSame(1, TfMessage::forAccount(self::ACCOUNT)->where('id', 1001)->count(), 'message row committed');
```
unaffected — single peer fixture, one row inserted; a widened key yields the same 1.

```
tests/Console/BackfillCommandTest.php:206
        self::assertSame(2, DB::table('tf_messages')->where('account_id', 7)->count());
```
unaffected — peers 100/id10 and 7/id 20 are distinct on BOTH the old and the new key.

```
tests/Console/BackfillCommandTest.php:228
        self::assertSame(5, DB::table('tf_messages')->where('account_id', 7)->count());
```
unaffected — five distinct ids inside one peer.

```
tests/Ingest/TtlJanitorTest.php:46
        self::assertSame(2, DB::table('tf_messages')->where('account_id', 1)->count(), 'even long-past wire dates are not expiry-swept');
```
unaffected — ids 1 and 2, same peer.

```
tests/Ingest/Queries/MessageSearchQueryTest.php:60
        $this->assertCount(2, $results);
```
unaffected — ids 1,2,3 in account 1 / id 10 in account 2; nothing shares an id across peers.

```
tests/Ingest/Queries/MessageSearchPlanTest.php:261 DB::table('tf_messages')->insert($chunk);
```
unaffected — bulk inserts use one peer (`peer_type=>2, peer_id=>1001`) with a monotonically increasing id range.

---

## 5b. Same `id` inserted in two places, or inserts relying on the peer defaults 0/0

```
tests/Schema/Mirror/MessageMirrorTest.php:78
        DB::table('tf_messages')->insert([
            'account_id' => 42,
            'id' => 56,
            'constructor' => 'messageEmpty',
        ]);
```
MISLEADING — omits `peer_type`/`peer_id`, so it relies on `->default(0)` (migration:90-91) and silently produces the sentinel peer `(0,0)`. The PK widening promotes that sentinel to a load-bearing key leg. The paired assertion at :89 (`self::assertSame(0, $message->peer_type);`) now *encodes* the sentinel as expected behaviour rather than as an unset-column artifact.

```
tests/Mirror/RelationIntegrityTest.php:243
        DB::table('tf_messages_media')->insert([
            'account_id' => self::ACCOUNT,
            'id' => 77,
```
BLOCKING — parent `tf_messages` at :234 supplies `peer_type => 1, peer_id => 501558149`; the media and entities children supply neither half. Under the widened parent key the child's `(account_id, 0, 0, id)` no longer names the parent row.

```
tests/Mirror/RelationIntegrityTest.php:288
        DB::table('tf_messages_reply_markup_rows')->insert([
            'account_id' => self::ACCOUNT,
            'id' => 91,
            'position' => 0,
```
MISLEADING — two rows distinguished only by `position`, both landing on peer `(0,0)`; the test reads as proof that `position` alone disambiguates within a message, which stops being true once the peer legs join the key.

```
tests/Mirror/RelationIntegrityTest.php:212
        DB::table('tf_messages_media')->insert([
            'account_id' => self::ACCOUNT,
            'id' => 404,
```
BREAKING (for the wrong reason — see 5d) — the orphan inserts omit the peer halves, so once the parent key widens the throw comes from FK-mismatch, not from the intended orphan rejection.

```
tests/Schema/Mirror/MessageMirrorTest.php:145 ['account_id' => 1, 'id' => 55, 'peer_type' => 2, 'peer_id' => 900, 'constructor' => 'message', 'date' => 1, 'message' => 'a'],
```
unaffected — the duplicate id 55 is across two ACCOUNTS, which both the old and the new key separate.

---

## 5c. Tests that assert the SHAPE of the DDL / the key columns

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:294
        self::assertSame(
            [],
            $narrow,
```
BLOCKING — `test_no_message_child_table_is_left_narrower_than_its_peer_scoped_parent` reads the live PK of every `tf_messages_*` child via `PRAGMA table_info` and requires both `peer_type` and `peer_id`. Widening the two parents alone leaves 31 children narrow and this fails. It is the assertion that proves a parent-only fix is incomplete.

```
tests/Store/MessagePeerScopedPrimaryKeyTest.php:359
                self::assertCount(
                    1,
                    $kinds,
```
BLOCKING — `test_the_per_peer_index_is_not_left_duplicated_by_the_primary_key` groups `PRAGMA index_list('tf_messages')` by column list and allows exactly one index per shape. Today the PK is `(account_id,id)` and the index is `(account_id,peer_type,peer_id,id)` — different shapes, green. Widening the PK without **dropping the redundant index at migration:119** puts both on the same 4 columns and this fails. The widening is therefore inseparable from removing `$table->index(['account_id', 'peer_type', 'peer_id', 'id']);`.

```
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:150
        self::assertSame(
            [],
            $mismatched,
```
BLOCKING — `test_every_catalog_table_ships_the_key_the_resolver_writes` compares each shipped `primary([...])` against `array_merge(['account_id'], $table->keyColumns)`. `mirror-catalog.json` gives `tf_messages` `base[0] = ["id", …]` and **no explicit `key`**, so `MirrorTableResolver::deriveKeyColumns()` (src/Schema/Mirror/MirrorTableResolver.php:138) returns `['id']` and the expectation is `['account_id','id']`. Widening the shipped PK alone breaks this for `tf_messages` **and for all 31 children**, because `resolveChildField()` passes `$parentKeyCols` straight through at src/Schema/Mirror/MirrorTableResolver.php:615 — so a catalog `key` of `[peer_type, peer_id, id]` moves parent and children together.

```
tests/Pg/FullMirrorPgTest.php:87
        $assertPkCovers('tf_messages', ['account_id', 'id']);
```
unaffected — but degraded. `$assertPkCovers` uses `assertStringContainsString` against `pg_get_constraintdef`, so `PRIMARY KEY (account_id, peer_type, peer_id, id)` still contains both tokens. It stops being a gate: it would equally pass on a PK of `(account_id)` alone.

```
tests/Pg/FullMirrorPgTest.php:88
        $assertPkCovers('tf_messages_entities', ['account_id', 'id', 'position']);
```
unaffected — same substring mechanism, same degradation.

```
tests/Mirror/RelationIntegrityTest.php:65
        ['child' => 'tf_messages_media', 'fk' => ['account_id', 'id'], 'parent' => 'tf_messages', 'action' => 'CASCADE', 'model' => TfMessage::class, 'relation' => 'media'],
```
BLOCKING — the FK leg list must cover the widened parent key, or the DB rejects the constraint (and sqlite reports a permanent `foreign key mismatch` at DML time). This and :67 (entities) are the two parent-referencing FKs.

```
tests/Mirror/RelationIntegrityTest.php:169
        self::assertSame(['account_id', 'id', 'parent_position'], $buttonFk[0]['columns'], 'the FK must carry the id leg as well as parent_position, or it is not unique within a message');
```
BLOCKING — exact-array assertion on the buttons→rows FK; it gains `peer_type, peer_id` alongside `['account_id','id']`.

```
tests/Mirror/RelationIntegrityTest.php:144
        self::assertSame('id', $media->getForeignKeyName(), 'TfMessage::media() foreign key must be the shared message key half');
```
MISLEADING — asserts the relation resolves on the single column `id`. It keeps passing while `TfMessage::from()` (src/Teleframe/Mirror/Models/TfMessage.php:59) stays `hasOne(…, 'id', 'id')`, but "the from_id of message 5" becomes ambiguous across peers — the exact corruption the widening exists to stop. Same shape at :150, :177, :178.

```
tests/Schema/MigrationGeneratorTest.php:145
                self::assertStringContainsString('$table->unique([', $content);
```
unaffected — asserts a string in `MigrationGenerator` **output** from a synthetic one-line TL scheme, never reads the shipped messages migration. It encodes the same keying intent (comment at :144 cites "composite unique on (peer_id, message_id, account_id)") but is not coupled to the widening.

```
tests/Schema/MirrorCatalogShipsInMigrationsTest.php:167
        self::assertSame(
```
unaffected — `test_gap_tables_ship_with_the_key_the_resolver_writes` iterates only `self::GAP_TABLES` (`tf_mirror_gap_*`), never `tf_messages`.

---

## 5d. Tests depending on a UNIQUE / duplicate-key violation

No test in the tree asserts that inserting a duplicate `(account_id, id)` into `tf_messages` throws. The three `expectException(QueryException::class)` sites near message tables change cause, not outcome:

```
tests/Mirror/RelationIntegrityTest.php:211
        $this->expectException(QueryException::class);
        DB::table('tf_messages_media')->insert([
```
SILENTLY PASSES FOR THE WRONG REASON — intended proof is "orphan media is rejected by the FK". After the parent key widens and the child does not, sqlite raises `foreign key mismatch — tf_messages_media referencing table tf_messages` on the INSERT, before any orphan check runs. The exception type is identical, so the test stays green while proving nothing about orphan rejection.

```
tests/Mirror/RelationIntegrityTest.php:221
        $this->expectException(QueryException::class);
        DB::table('tf_messages_entities')->insert([
```
SILENTLY PASSES FOR THE WRONG REASON — identical substitution for the entities child.

```
tests/Mirror/RelationIntegrityTest.php:277
        $this->expectException(QueryException::class);
        DB::table('tf_messages_reply_markup_rows_buttons')->insert([
```
unaffected — the buttons FK targets `tf_messages_reply_markup_rows`, and widening only the message parent does not touch that parent-child pair. Goes red only if the rows table is widened too (in which case the same wrong-reason substitution applies).

```
tests/Ingest/RichMessageChildPlacesRowTest.php:171
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/tf_messages_rich_message/');
```
unaffected — the control omits the rich-message migration so the write raises `no such table`; the key is never consulted.

---

## 5e. Child lookups on `id` alone

```
tests/Ingest/PeerChildCarriesAuthorPeerTest.php:108
        $row = $db->table('tf_messages_from_id')->where('account_id', self::ACCOUNT)->where('id', 4242)->first();
```
MISLEADING — two-column lookup naming "the" author child of message 4242. Single-peer fixture, so it still returns the right row, but under the widened key this predicate no longer identifies a row; the same defect is repeated for six peer-child tables at :134-140, all read back through :159 (`->where('account_id', …)->where('id', 4242)->first()`).

```
tests/Schema/Mirror/MessageMirrorTest.php:57
        $message = AccountContext::for(42, fn () => TfMessage::query()->find(55));
```
MISLEADING — `find()` resolves on `TfMessage::$primaryKey` (`'id'`) alone. Widening the composite PK does not change Eloquent's `find()` behaviour, so all five lookups (:57, :71, :85, :112, :134) keep returning a row — while `id=55` now denotes one row per peer and `find(55)` silently picks an arbitrary one. This is the worst failure mode in the tree: green tests, wrong row.

```
tests/Mirror/RelationIntegrityTest.php:268
        DB::table('tf_messages')->where('account_id', self::ACCOUNT)->where('id', 77)->delete();
```
unaffected — one parent row at peer `(1, 501558149)`; the predicate matches exactly it, and the cascade assertions still hold once the child FK legs are widened in step.

---

## 5f. Test helpers / fixtures / factories hardcoding the message table key

```
tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:443
     * A row for a message child table, with (account_id, id) set and every
```
MISLEADING — `keyedRow()` (defined :449, called at :325 and :411) derives columns dynamically from `getColumnListing()` and so *adapts* correctly to a widened key, but its docblock names the key as `(account_id, id)`. This is the fixture that manufactures child rows for every child table; the docblock is the only place the assumption is written down, and it goes stale silently.

```
tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:492
        return $db->table($table)->where('account_id', self::ACCOUNT)->where('id', $id)->count();
```
MISLEADING — `rowCount()` hardcodes the two-column identity in *code*, used by the delete assertions at :309 and :412. Correct for a single-peer fixture; ambiguous the moment a fixture spans two peers.

```
tests/Ingest/MysqlFaultInjectingConnection.php:58
 * its `primary(['account_id','channel_id','user_id'])`
```
unaffected — the only key mentioned is `tf_store_*`; no message-table key is hardcoded in this helper.

```
tests/Store/ShippedStoreSchema.php:21
 * primary(['account_id','name']) and no `bucket` column, while the shipped
```
unaffected — schema-derived by construction (it runs the real migrations); its docblock concern is the `tf_store_*` dial. `MessagePeerScopedPrimaryKeyTest::shippedMessagesSchema()` (:583) builds on it and is the correct pattern — it cannot drift from the DDL.

---

REAL SITES FOUND: 28   BLOCKING: 8   SAFE: 12

**The eight blockers, in dependency order:** (1) drop the redundant index at migration:119 or `MessagePeerScopedPrimaryKeyTest:359` fails; (2) delete/invert `MessagePeerScopedPrimaryKeyTest:132`, which asserts the pre-fix collapse; (3) widen the parent PK — this turns :160 green; (4) widen all 31 child keys or `:294` fails and `:240` still reports collapse; (5) add a catalog `key` to `tf_messages` or `MirrorResolverKeyMatchesShippedDdlTest:150` fails for parent *and* all children, since `resolveChildField` inherits `$parentKeyCols`; (6) widen the two parent-referencing FKs or `RelationIntegrityTest:65,67,169` fail and `RelationIntegrityTest:265`'s setup breaks; (7) add the peer legs to the child inserts at `RelationIntegrityTest:243`; (8) fix the `TfMessage::from()`-style single-column relations, or `RelationIntegrityTest:144` keeps passing on an ambiguous key.

**The two silent traps that no assertion catches:** `MessageMirrorTest:57` — Eloquent `find(55)` stays green under a composite PK while selecting an arbitrary peer; and `RelationIntegrityTest:211,221` — the two orphan-rejection proofs turn green for the wrong reason (FK mismatch instead of orphan rejection) and would read as coverage of a property they no longer test.
