READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
`tf_messages` (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:88) has columns `account_id`, `id`, `peer_type`, `peer_id` and `$table->primary(['account_id','id'])` at line 112. All ~31 child tables `tf_messages_*` carry `$table->primary(['account_id','id'])` and have NO peer columns — they link to the parent only via shared `id`. `tf_messages_service` is a sibling table produced by src/Schema/Mirror/MirrorCtorSplitter.php (TARGET='tf_messages_service').

Telegram message ids are PER-CHAT. id 5 can exist in two peers of one account. The parent PK is about to widen to `['account_id','peer_type','peer_id','id']`.

## YOUR SLICE (category 7 only) — THE MIRROR WRITE PIPELINE
Read these files IN FULL (they are the core of this slice) and report precisely:
- src/Schema/Mirror/MirrorFactWriter.php
- src/Schema/Mirror/MirrorFactDecomposer.php
- src/Schema/Mirror/MirrorTableResolver.php
- src/Schema/Mirror/MirrorTableEntry.php
- src/Schema/Mirror/MirrorChunkDecomposer.php
- src/Schema/Mirror/MirrorCtorSplitter.php
(also read whatever they call that is relevant, e.g. a schema-introspection/primary-key-reading helper)

THE CENTRAL QUESTION, stated as the operator gave it (VERIFY IT — do not trust it):
  placeRow() builds the upsert key from the LIVE DDL primary key;
  childRow() fills columns from the RESOLVER's column list.
  REPORT EVERY POINT WHERE THOSE TWO COULD DISAGREE once the parent key widens.

Specifically answer, with file:line evidence for each:
(a) Where does placeRow() read the primary key columns of the target table (live DDL introspection vs a hardcoded array)? Quote the exact code. If it introspects the LIVE DDL, then widening the migration automatically widens the upsert key — confirm or refute.
(b) Where does the upsert key for tf_messages come from? Does it include peer_type/peer_id? Are peer_type/peer_id guaranteed present in the row VALUES at the moment the key is built? What happens if the key has 4 columns but the row values only supply 2 (or vice versa)?
(c) For a CHILD row (tf_messages_entities, tf_messages_media, tf_messages_reactions, tf_messages_replies, tf_messages_rich_message, tf_messages_reply_markup_rows*): the child's DDL key is (account_id,id) and the child has NO peer columns. If the parent key widens to 4 columns, does the child's upsert key change? Would a child upsert now COLLIDE across two peers sharing id 5, or OVERWRITE a row belonging to another peer? This is the highest-risk item — be precise about whether the collision is silent (last-write-wins) or raises a duplicate-key error.
(d) MirrorTableResolver: around line 126 there is a comment about `base[0] = 'id'` → `['id']`. Report exactly how the resolver derives a table's key/columns, whether the peer pair is in its column list for tf_messages, and what happens for children.
(e) Any DEGRADE path: the repo has tests named like MirrorFactWriterUnplaceableKeyDegradesTest / MirrorDerivedKeyPlacesRowTest / MirrorResolverKeyMatchesShippedDdlTest. Read at least MirrorFactWriterUnplaceableKeyDegradesTest.php and MirrorResolverKeyMatchesShippedDdlTest.php enough to state what invariant they enforce and whether the widened parent key keeps it. Do NOT run the suite.

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/File.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks if the parent PK widens, OR "unaffected — reason">

Then explicit short answers to (a),(b),(c),(d),(e) — a few sentences each, no preamble.
Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 sed -n '1,200p' file`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — strictly zero-regex there. Be exhaustive but factual; do not speculate about code you did not read.

I'll read the mirror write pipeline files in full.

```
src/Schema/Mirror/MirrorFactWriter.php:574
            $indexes = $db->getSchemaBuilder()->getIndexes($table);
unaffected — the key is read from the LIVE DDL at runtime, so widening the migration automatically widens the upsert key.

src/Schema/Mirror/MirrorFactWriter.php:582
            if ($index['primary'] === true && $index['columns'] !== []) {
unaffected — it returns whatever columns the database reports; a4-column primary key comes back as 4 columns.

src/Schema/Mirror/MirrorFactWriter.php:555 $db->table($table)->updateOrInsert($key, $row);
THE CORE DISAGREEMENT POINT: the match predicate is the LIVE DDL key while the row's column set came from the RESOLVER — for `tf_messages` these two independently decide identity.

src/Schema/Mirror/MirrorFactWriter.php:536
        foreach ($primary as $column) {
unaffected — the loop is key-length agnostic; it iterates over whatever the DDL reported.

src/Schema/Mirror/MirrorFactWriter.php:550 return "{$table}: row cannot cover its primary key (".implode(', ', $primary).')'
BEHAVIOURAL SHIFT, not a crash: with a 4-column parent key, a tf_messages row whose peer halves are absent is now SKIPPED instead of placed.

src/Schema/Mirror/MirrorFactWriter.php:529 $db->table($table)->insert($row);
unaffected in practice — reached only when `primaryKeyColumns()` returns null (non-Illuminate connection or a table the schema builder cannot describe), not on a normal migrated host.

src/Schema/Mirror/MirrorFactWriter.php:300 if (in_array($column, $listing, true)) {
BEHAVIOURAL: the pre-filter runs against the live column listing and can silently DELETE a key column from the row before placeRow ever sees it; with a widened key this converts into an "uncovered key column" skip rather than a bare insert.

src/Schema/Mirror/MirrorFactWriter.php:426
            $this->searchIndex->index(
BLOCKING — search index is still addressed on (account_id, id) only.

src/Schema/Mirror/MirrorFactWriter.php:428
                (int) ($row['id'] ?? 0),
BLOCKING — `tf_message_search` is (account_id, token, id) with no peer pair, so two peers' message id 5 share one token set; `MessageSearchIndexer::index()` deletes-then-inserts by (account_id, id), so the second peer silently destroys the first peer's index rows.

src/Schema/Mirror/MirrorFactDecomposer.php:165
        $row = ['account_id' => $accountId];
unaffected — scoping key only.

src/Schema/Mirror/MirrorFactDecomposer.php:188
            if (in_array($column->name, $table->keyColumns, true)) {
SAFE-ISH: the resolver's keyColumns for tf_messages is ['id'], so the peer halves fall through to the ordinary branch and are still filled — but only because they are ordinary base columns, not key columns.

src/Schema/Mirror/MirrorFactDecomposer.php:367 if (array_key_exists($column->name, $parentRow)) {
THE CHILD-LINK POINT: a child row copies the parent's key columns BY NAME from $parentRow. Widening the parent's key does NOT widen the child's — it silently produces a child row keyed on a subset.

src/Schema/Mirror/MirrorFactDecomposer.php:365
            if (in_array($column->name, $child->keyColumns, true)) {
BLOCKING — the child's key column set is the RESOLVER's parent keyCols, frozen at ['id']; nothing here consults the parent's DDL.

src/Schema/Mirror/MirrorFactDecomposer.php:453 if (! is_array($value)) {
unaffected — a peerless parent payload still yields a clue and an absent column, which under a widened key becomes a skip.

src/Schema/Mirror/MirrorTableResolver.php:152 if ($first[0] === 'id' || $first[0] === 'peer') {
THE RESOLVER-SIDE ROOT: `tf_messages` catalog base[0] is `id`, so deriveKeyColumns() returns ['id'] unconditionally. The resolver has no knowledge of the parent DDL key and never will — it derives identity from the catalog's NAME.

src/Schema/Mirror/MirrorTableResolver.php:159
                return [$first[0]];
BLOCKING — hardcoded single-column identity for tf_messages; widening the migration alone cannot move it.

src/Schema/Mirror/MirrorTableResolver.php:146
        if ($entry->key !== null) {
THE ONLY LEVER: an explicit catalog `key` would widen the resolver key — but that same list is handed to every child (line 88/98 → makeChildPkCols), so it would demand peer columns on ~31 child tables that ship none.

src/Schema/Mirror/MirrorTableResolver.php:589
        $cols = [new MirrorColumn('account_id', MirrorColumnType::BigInt)];
unaffected — children always lead with account_id; the parent's coordinate columns are appended from $parentKeyCols only.

src/Schema/Mirror/MirrorTableResolver.php:88 $this->appendChild($tfName, $fieldName, $shape, $keyCols, $children);
BLOCKING (propagation): the parent's resolver keyCols is threaded verbatim into every child's keyColumns and column list.

src/Schema/Mirror/MirrorTableResolver.php:661
        $isPeerKey = $entry->base !== [] && $entry->base[0][0] === 'peer';
unaffected — peer FLAG depends on base[0] being named 'peer'; tf_messages' base[0] is 'id', so peer_type/peer_id are peer columns here only via MirrorFieldDecomposer's shape expansion, not via this line.

src/Schema/Mirror/MirrorCtorSplitter.php:39
            'base' => array_values(array_filter($parent['base'], fn (array $b) => in_array($b[0], $paramNames, true))),
BLOCKING (sibling): `tf_messages_service` inherits base[0]=`id` and therefore the same ['id'] key, and its DDL is also primary(['account_id','id']) with peer columns — the identical collision, on a table the splitter manufactures from the wire.

src/Schema/Mirror/MirrorTableEntry.php:79
        return $this->keyFrom[$keyColumn] ?? $keyColumn;
SAFE: the derivation map is keyed by column name and adding peer_type/peer_id entries there would be legal at load, but the values are NOT on the wire as such params (Message carries one `peer_id` peer object), so this cannot honestly supply the peer pair.

src/Schema/Mirror/MirrorChunkDecomposer.php:52
            $result = $this->decomposeByCtor('tf_messages', $accountId, $message);
unaffected — pure routing; it never touches keys.

src/Schema/Mirror/MirrorChunkDecomposer.php:110 $sibling = $this->catalog->tableNames();
unaffected.
```

### (a) Where placeRow() reads the primary key — live DDL, confirmed

`MirrorFactWriter::primaryKeyColumns()` (line 567) calls `$db->getSchemaBuilder()->getIndexes($table)` and returns `$index['columns']` for the entry with `primary === true`. There is no hardcoded key array anywhere in the file — the only `'account_id','peer_type','peer_id'` string in MirrorFactWriter.php is at line 481, inside a docblock describing the `tf_dialogs` incident. So the operator's framing is **confirmed**: widening `2026_09_14_200010`'s `$table->primary([...])` on `tf_messages` automatically widens the upsert key on the very next `placeRow()` call, per-table, cached in `$keys` for the batch (line 279/519-521).

### (b) The upsert key for tf_messages

It comes from the live DDL and **would** include peer_type/peer_id the moment the migration widens. Are they present in the row values at that moment? For `message` (TL line 121) `peer_id:Peer` is a non-optional param, so `MirrorFactDecomposer::fillPeerHalf()` (line 425-474) resolves it and writes both `peer_type` and `peer_id` into the parent row at lines 473. So the common case supplies all four. But it is **not guaranteed**: `fillPeerHalf` returns without writing either half when the payload has no peer field (line 453-457) or when the peer does not normalize to a non-zero pair (line 465-471), and `messageEmpty` declares `peer_id:flags.0?Peer` — optional. In those cases the row reaches `placeRow()` carrying only `account_id` and `id`.

What happens on a length mismatch: **nothing raises, and nothing fabricates.** Lines 536-553 collect the uncovered columns and return a clue string; `write()` files it in `fkClues` (line 322-325) and does not count the row in `inserted`. The old two-column case had no such path for a peerless message, because `peer_type`/`peer_id` carry `->default(0)` and were simply not part of the key. So the failure mode after widening is a **new, previously-impossible drop class**: every peerless/peer-unresolvable `tf_messages` row (messageEmpty without the flag, and any `peer` that fails `PeerShapeTool::normalize`) stops landing at all, and does so with a clue naming the uncovered columns — loud in the ledger, but a real data loss that today's suite never asserts against `tf_messages`.

### (c) Child tables — silent last-write-wins, not a duplicate-key error

This is the highest-risk item and it is **worse for the parent than for the children, and worst for the children**.

The child's upsert key does **not** change. `MirrorTableResolver::appendChild()` (line 88) passes the parent's resolver keyCols — `['id']` for tf_messages — into `resolveChildField()`, which builds the child's columns via `makeChildPkCols($parentKeyCols)` (line 229/316/323/389). `MirrorFactDecomposer::childRow()` line 367 then copies only `id` from `$parentRow`. The child DDL is `primary(['account_id','id'])` (`2026_09_14_200010` lines 131/138/145/153/176/183/190/198/224/231/238/252/259/266/273/280/287/294/301/308/315/322/345/356/369/383; `…200011:43` adds `position`; `…200012:86`) and ships no `peer_type`/`peer_id` column at all. So both sides stay at two columns and stay **mutually consistent** — and consistent on a key that is no longer unique in reality.

Two messages, `account_id=1`, `id=5`, peers `(type1, id 777)` and `(type 2, id -99)`. The parent rows now place as two distinct rows once the parent key widens. Their `tf_messages_from_id`, `tf_messages_media`, `tf_messages_entities`, `tf_messages_reactions`, `tf_messages_replies`, `tf_messages_rich_message`, `tf_messages_reply_markup_rows*` children all reduce to `key = {account_id:1, id:5}`. The second peer executes `updateOrInsert({account_id:1,id:5}, $row)` and the driver issues an **UPDATE**: the first peer's child row is silently overwritten in place. No exception, no clue, `inserted` still increments. This is precisely the failure the repo already documented and then had to fix by hand for `tf_messages_reply_markup_rows_buttons` — see the comment at `2026_09_14_200010_create_tf_messages_tables.php:411-424`: *"The failure was silent and worse than a lost row… overwriting button #1's text, data and url instead of inserting."* The buttons table was saved by adding `parent_position` to its own primary key; the ~31 depth-1 children have no equivalent coordinate available, because the peer pair is not in their column list. A duplicate-key error is not raised in any of this: `updateOrInsert` finds a match on every delivery after the first.

One adjacent blocker in the same file: `indexSearchRow` → `MessageSearchIndexer::index(int $accountId, int $id, …)` (`MessageSearchIndexer.php:283-316`) deletes `tf_message_search` where `account_id,id` and re-inserts. `tf_message_search` is `primary(['account_id','token','id'])` (`2026_09_29_000300:92`) with no peer pair, so peer A's tokens for id 5 are deleted and replaced by peer B's on the next ingest. Search would then return id 5 for both peers' text, and `MessageSearchQuery` (line 172-181) resolves candidates by `id` alone, adding the peer filter only when the caller supplies one.

### (d) MirrorTableResolver — how the key/columns are derived

`resolveTable()` line 68 calls `deriveKeyColumns($entry)`, which is purely a function of the catalog entry: an explicit `key` wins (line 146-148); otherwise `base[0]` is read by NAME — `'id'` or `'peer'` returns `[$first[0]]`, a `'peer'` base expands the shape into the two peer columns (lines 153-158), a `'*_id'` base is used verbatim, and anything else fabricates `{singular}_id` from the table name (line 168-169). The line-126 comment "1. base[0] = 'id' → ['id'] (tf_messages, tf_users, …)" names tf_messages as the worked example of the single-column outcome.

For `tf_messages` the peer pair **is** in the resolver's column list, but not because of the key logic: `mirror-catalog.json` lists `base[1] = ["peer_id", "peer_type TINYINT + peer_id BIGINT"]`, and `MirrorFieldDecomposer::fromShape()` (lines 31-42) special-cases the field name `peer_id` to expand into `peer_type` + `peer_id` with `peer: true`. `buildBaseColumns()` (line 668-679) then appends them as ordinary base columns. `shapeExpandsIntoKeyCols()` (line 84/95/173) is what would have made them key columns — it returns true only if an expanded name is already in `$keyCols`, and `id` is not one of the two, so they are not.

For children the key is simply the parent's resolver keyCols copied: `makeChildPkCols()` (line 587-594) emits `account_id` plus each of `$parentKeyCols`, and `makeChildTable()` (line 601-623) sets `keyColumns: $parentKeyCols`. No DDL is read anywhere in the resolver — the resolver has no database connection at all. Children therefore never see `peer_type`/`peer_id`, which is also why `MirrorResolverKeyMatchesShippedDdlTest::test_every_catalog_table_ships_the_key_the_resolver_writes` passes today and would keep passing on the children after a parent-only widening.

### (e) The degrade tests — what they enforce, and whether the widened key keeps them

`MirrorFactWriterUnplaceableKeyDegradesTest` enforces: **DEGRADE, never escalate** (lines 118-158, 176-214), **never fabricate a key** — a peerless dialog whose key columns carry `->default(0)` must be skipped with a clue naming `account_id, peer_type, peer_id` and the uncovered `peer_type, peer_id`, not stored at0/0 (lines 242-293), **a second peerless fact must also degrade rather than raise `UniqueConstraintViolation`** out of the loop (312-341), and **a correctly-keyed redelivery must still converge** (351-374). It does not run the suite; I read it only.

A widened `tf_messages` key keeps all four properties — and in fact exercises the third one harder than before. `placeRow()` already refuses to fabricate and already collects the *whole* uncovered set, so a peerless `messageEmpty` would degrade exactly as the peerless dialog does, and two of them would produce two clues rather than a unique violation. The test's assumptions are untouched. What is **not** covered anywhere: nothing in this file uses `tf_messages` as the subject table except as a bystander that supplies `tf_messages_reply_markup_rows` for the survivor/redelivery assertions (lines 188, 358-359) — and those hand-built rows carry `account_id, id, position` with no peer pair, so they would become **unplaceable** the moment the parent's children were also re-keyed, though they survive a parent-only widening unchanged.

`MirrorResolverKeyMatchesShippedDdlTest` enforces the STATIC half: `expectedKey()` (line 507-515) is `['account_id'] + $table->keyColumns (+ position)`, compared against the shipped `$table->primary([...])` text scraped from the migration files. Widening the parent's `primary([...])` to four columns **breaks this test immediately and loudly** (`$actual !== $expected`, line 145) — which is the good outcome: the widening cannot land silently. The fix is not free, though: the only way to make the resolver agree is an explicit catalog `key` of `['peer_type','peer_id','id']` on `tf_messages`, and that list is threaded verbatim into every child at `MirrorTableResolver.php:88`→`229`/`316`/`323`→`389`, so it simultaneously demands peer columns on all ~31 children whose DDL ships none — a much larger migration than the one under discussion. `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list` (246-276) is unaffected: it iterates `$table->keyColumns`, which is `['id']` and stays fillable. `test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly` (412-449) reads `tf_dialogs`, not `tf_messages`, and is unaffected.

### One cross-slice note (outside my files, flagged not claimed)

`2026_09_14_299999_create_tf_foreign_keys.php:64-76` declares `tf_messages_media` and `tf_messages_entities` with `foreign(['account_id','id'])->references(['account_id','id'])->on('tf_messages')`. Once `tf_messages`'s primary key is four columns, `(account_id, id)` is no longer unique, and both MySQL and Postgres require a unique index on the referenced column set at FK-creation time. That is a migration-order blocker, not a mirror-pipeline defect, and belongs to whichever slice owns the FK file — I did not read it beyond the quoted lines.

```
REAL SITES FOUND: 12   BLOCKING: 5   SAFE: 7
```
