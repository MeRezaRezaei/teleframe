You are child **L3** of a read-only bug-hunt lane in the repo `/home/me/Documents/projects/teleframe` (branch main, DIRTY, ~25 other lanes editing concurrently).

## YOUR LEVEL AND CONTRACT (L3)
- You OW: producing ONE artefact — a findings list, returned as your final message text.
- You MUST NOT: edit, create, stage, commit, revert, stash or checkout ANY file; run migrations; run `php artisan teleframe:*`; write to a database; run the full PHPUnit suite; spawn further subagents; widen scope beyond your slice.
- ONLY read + bounded targeted analysis.
- BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>` with secs in 10-40. Exit 124 is a named failure you report.
- If a tool error / 429 / blip happens: RETRY the same call about every 10 seconds. An external error is NEVER a reason to stop. DO NOT ask questions.

## YOUR SLICE: THE MIRROR SUBSYSTEM — column-type mapping, key strategy, NULL semantics
Files: `src/Schema/Mirror/**` (esp. `MirrorFieldDecomposer.php`, `MirrorKeySpec.php`, `MirrorShape.php`, `MirrorTableResolver.php` (~48 KB, the core), `MirrorFactWriter.php`, `MirrorFactDecomposer.php`, `MirrorRelationPlan.php`, `MirrorCatalog.php`, `MirrorChunkDecomposer.php`, `MirrorCtorSplitter.php`, `MirrorNestedSource*.php`, `MirrorTableEntry.php`, `MirrorTable.php`, and `src/Schema/Mirror/Ddl/MirrorColumn.php`, `Ddl/MirrorColumnType.php`).
Also read the generated mirror shape/model surface only for cross-checking: `src/Schema/Generated/**` (grep only, do not dump), and `src/Teleframe/Mirror/Models/*.php`.

## HUNT THESE FOUR, in this priority order

### (A) COLUMN-TYPE MAPPING CORRECTNESS
The live mapping is `MirrorFieldDecomposer::scalarShape()` (around lines 117-128) feeding `MirrorColumnType::sql()`. Read both.
- Which TL type tokens fall into the `default => TEXT` arm unintentionally? Explicitly check: `int128`, `int256`, `#` (the special "either int or double" union), `double`, `long`, `int`, `true`, `bytes`, and the `Vector t`/`%X` forms.
- For each token that hits `default => TEXT`, state the CONSEQUENCE if such a field is ever mirrored: e.g. a numeric value round-tripped as TEXT breaks ordering (`ORDER BY` on TEXT is lexicographic in SQLite and in MySQL it is lexicographic too — `ORDER BY '9' > '10'`), breaks `SUM`/`MAX` aggregates, breaks index efficiency, breaks `min:id()` numeric lookups.
- Is `bytes` -> lowercase-hex-into-TEXT safe for ROUND TRIP? Find the write path (`MirrorFactWriter`) and the read path. Check: is the hex encoding lossy (it is not, if it is hex), is the case normalised consistently on BOTH write and read, and can a `bytes` field that arrives as an EMPTY string be confused with NULL? Note that `bin2hex`/`hex2bin` is lossless but check whether the read path is case-sensitive.
- Is `double` EVER used for money? Telegram has Stars (`starsAmount` has an integer + `nanos` field). Search the TL sources and the mirror catalog for `stars` / `nanos` / `amount` / `balance` / `ton` / currency fields and report their resolved column type. Stars money must be integer+nanos, NOT double — a double silently loses precision above 2^53 and, worse, a TEXT column makes it impossible to sum.

### (B) KEY STRATEGY / ASYMMETRY
`MirrorKeySpec::childColumns()` prepends `account_id` BIGINT and then the PARENT's key columns UNDER THE PARENT'S RESOLVED TYPE. Verify:
- Is the asymmetry rule (a child FK leg must use the SAME resolved type as the parent's PK leg) actually ENFORCED at every site a child key is built? Find EVERY call site that builds a child key column list — grep for `childColumns`, `child`, `pkCols`, `parentKey`, `keyType`, `foldPeerParam`, `makeChildPkCols`, `unionDecompose` inside `MirrorTableResolver.php`, and any other builder in `Mirror/`.
- Find any place a STRING parent key (e.g. a `string` peer id / dialog key / username) is read back through an INTEGER cast — that collapses every distinct string key onto one row (all "abc", "abc1" cast to 0). Look for `(int)`, `intval(`, `+0`, `abs(` applied to a key/peer/id column. Check `foldPeerParam()` in particular.
- Report the concrete data-loss scenario.

### (C) NULL SEMANTICS
`!X` (non-optional) reportedly drives NOTHING in the mirror — nullability comes from hand-curated shape strings, so `flags.N?X` (conditional) fields are indistinguishable from required ones at the storage layer.
- Confirm or refute this by reading how the nullability decision is actually made in `MirrorShape.php` / `MirrorTableResolver.php` / `MirrorFieldDecomposer.php`.
- Then find CONCRETE columns: TL-optional fields that are stored NOT NULL with a sentinel default (`''`, `0`, `'0'`). Use the shape definitions and the mirror catalog to name real ones. For each, say exactly what a real Telegram update that OMITS the field writes, and what breaks (e.g. a NOT NULL column with default `''` makes "absent" and "present but empty" the same row; a foreign key NOT NULL with default `0` makes the row point at a nonexistent parent and can break an FK constraint).
- Also check: is there any place where a `?` conditional causes a column to be DROPPED, so two different Telegram union members that both declare field `x` end up writing to different schemas?

### (D) DDL EMISSION from the mirror
`src/Schema/Mirror/Ddl/` is tiny (2 files). Find where the mirror's column specs actually become Laravel migrations (likely `src/Schema/Generator/MigrationGenerator.php` and/or `bin/generate-mirror-shape.php`) and check ONLY the mirror's contribution for: index naming >64 chars, TEXT columns in an index key, unsigned/signed mismatch, and `->change()`.

## METHOD
- `MirrorTableResolver.php` is ~48 KB — read it in windows, do not skip. It has the highest defect density (`buildBaseColumns`, `scalarValueColumn`, `resolveVectorFromType`, `foldPeerParam`, `keyType`, `makeChildPkCols`, `unionDecompose`, `findBoolCols`).
- For each candidate, build a CONCRETE trigger.
- **Try hard to REFUTE each.** Read the guard that may already handle it. Refuted candidates go in a REFUTED section — they are valuable.
- NEVER invent a defect. Quote real code.

## RETURN FORMAT
```
FINDINGS
1. <SEVERITY: critical|major|minor> — file:line
   DEFECT: one sentence.
   TRIGGER: concrete scenario (name the real TL field / real table / real column).
   EVIDENCE: <short quoted code>
   CONFIDENCE: high|medium|low
   REFUTATION ATTEMPT: what you checked.
   (repeat)

REFUTED
- file:line — why it is actually safe.

CHECKED AND CORRECT
- short bullets.
```
Concise, complete, no padding. No file edits.

I'll start by mapping the slice, then read the core files.

Let me read the small, high-density files first — those are the type-mapping and key-strategy core.

Now the core resolver, in windows.

Now the catalog money fields, `#` params, and the write path.

Now the write path — coercion, sentinels, hex.

Let me measure rather than speculate — running the resolver read-only in-process.

Now measuring key-type asymmetry and hunting int-casts on key columns.

This is the strongest lead. Let me measure which ctor wins each conflict.

Found the real DDL emission path — two migrations consume `resolveAll()`.

Findings complete. All measurements were run read-only (no files written to the repo).

```
FINDINGS

1. <SEVERITY: critical> — src/Schema/Mirror/MirrorFactDecomposer.php:621-623
   DEFECT: `castValue()` collapses EVERY float to an integer, so all 41 resolver-emitted DOUBLE columns are written truncated.
   TRIGGER: `tf_documents_attributes.video_start_ts`. TL declares `documentAttributeVideo#43c57c48 ... video_start_ts:flags.4?double` (api_full.tl:635) and `maskCoords#aed6dbb2 x:double y:double zoom:double` (api_full.tl:892) — genuinely fractional. The shipped column is `$table->double('video_start_ts')->default(0)` (2026_09_14_200020_create_tf_documents_tables.php:36), and mirror-shape.json measures it as `{"type":"double","nullable":false}`.
   EVIDENCE:
       private function castValue(mixed $value, MirrorColumn $column, array &$clues, string $tfName, string $field): int|string|null
       {
           if (is_int($value) || is_float($value)) {
               return (int) $value;
           }
   No branch preserves a float, and the return type `int|string|null` makes a DOUBLE impossible to express. `MirrorColumnType::Double` is resolved by the resolver and honoured by the DDL, so the type is declared and then discarded at the write boundary.
   MEASURED (ran the real MirrorFactDecomposer against the real TlScheme + shipped catalog, payload `['_'=>'documentAttributeVideo','duration'=>12.75,'video_start_ts'=>0.5]`):
       WRITTEN duration = 12
       WRITTEN video_start_ts = 0
   Confirmed column set (41 DOUBLE columns): tf_documents_attributes.{duration,video_start_ts}, tf_photos_video_sizes.video_start_ts, tf_documents_video_thumbs.video_start_ts, tf_messages_rich_message_blocks_geo.{long,lat}, and the mask_coords.{x,y,zoom} family repeated across 8 tf_bot_inline_results_* / tf_dialogs_draft_* subtrees.
   CONSEQUENCE: every fractional mask coordinate, geo lat/long and video offset is silently rounded toward zero; `zoom=0.5` and `zoom=0` become the same stored row. No clue, no error — the write is a valid int.
   CONFIDENCE: high (executed, not inferred).
   REFUTATION ATTEMPT: looked for a second coercion site — `MirrorFactWriter` has no `MirrorColumnType` import at all and no `is_float`/`float` branch (only `write/parentFirst/parentTables/placeRow/primaryKeyColumns/columnListing`), so the writer cannot repair it; and I checked whether the column might be integer-typed in the DDL, which would make the cast correct — it is not (`double` in mirror-shape.json and in the migration).

2. <SEVERITY: major> — src/Schema/Mirror/MirrorTableResolver.php:916-918 (vs 919-930)
   DEFECT: `buildBaseColumns()` emits a `constructor` column TWICE for every catalog entry that declares `constructor` in `base` AND has more than one ctor, because the discriminator is added unconditionally and then the `base` loop re-adds it — there is no dedup guard, unlike `unionDecompose()` which maintains a `$colMap`.
   TRIGGER: three shipped catalog entries declare `["constructor","TEXT NOT NULL"]` in `base` — `tf_updates`, `tf_channel_updates`, `tf_update_differences` (mirror-catalog.json) — and all three have >1 ctor.
   EVIDENCE:
       // buildBaseColumns()
       if ($constructor !== '') {
           $columns[] = new MirrorColumn($constructor, MirrorColumnType::String);
       }
       foreach ($entry->base as [$name, $shape]) { ... $columns = array_merge($columns, $resolved); }
   MEASURED (resolved all 40 catalog roots through the real resolver, 469 reachable tables):
       DUP tf_channel_updates   : constructor   full=account_id channel_id constructor position constructor is_final
       DUP tf_update_differences: constructor   full=account_id position constructor constructor
       DUP tf_updates           : constructor   full=account_id seq constructor constructor channel_id chat_id user_id
       tables with duplicate column names = 3
   CONSEQUENCE: `MirrorTable::$columns` is the resolver's model of the DDL and the input to `ResolvedColumnsMatchShippedDdlTest` / `MirrorRelationPlan` column walks. The write path is currently immune (`decompose()` short-circuits at line 180 `if ($column->name === 'constructor') continue;`, and PHP array assignment collapses the duplicate key), which is exactly why it is latent rather than loud — but any emitter that iterates `$columns` to build DDL or a `name=>type` map will produce `constructor TEXT NOT NULL, …, constructor TEXT NOT NULL` (MySQL ERROR 1060) or a silently last-wins map.
   CONFIDENCE: high (executed).
   REFUTATION ATTEMPT: checked `unionDecompose()` (which DOES dedup via `$colMap`, line 600-604) — the defect is confined to the parent/base path; checked that `shapeExpandsIntoKeyCols()` might absorb it — it only skips shapes whose expansion hits `keyColumns`, and `constructor` is never a key column.

3. <SEVERITY: major> — src/Schema/Mirror/MirrorFieldDecomposer.php:82-115 + src/Schema/Mirror/Ddl/MirrorColumn.php:9-15
   DEFECT: CONFIRMED — the `!X` conditional drives nothing at the storage layer, and the mirror model is structurally incapable of carrying nullability. `scalarColumn()` matches substrings (DOUBLE/TINYINT/BOOLEAN/BIGINT/INTEGER) and DISCARDS the `NOT NULL` / `DEFAULT` part of the shape string entirely, and `MirrorColumn` has no `nullable` and no `default` property. A `flags.N?X` field and a non-optional `X` field resolve to byte-identical columns.
   TRIGGER: `Message.reply_to:messageReplyHeader`. A plain reply — the overwhelmingly common shape — sets only `reply_to_msg_id`. `messageMediaInvoice` without `receipt_msg_id` (`api_full.tl:133`, `flags.2?int`). `messageActionGiftStars` without crypto (`api_full.tl:188`, `crypto_currency:flags.0?string`, `crypto_amount:flags.0?long`).
   EVIDENCE (the write path simply omits the key, letting the DB default apply):
       // MirrorFactDecomposer::decompose()
       $value = $payload[$field] ?? null;
       if ($value !== null) { $row[$column->name] = $this->castValue(...); }
   Shipped DDL (2026_09_14_200010_create_tf_messages_tables.php:355-370) — every one of these is a `flags.N?` optional:
       $table->integer('reply_to_msg_id')->default(0);
       $table->tinyInteger('reply_to_peer_id_type')->default(0);
       $table->bigInteger('reply_to_peer_id_id')->default(0);
       $table->text('quote_text')->default(DB::raw("('')"));
       $table->text('poll_option')->default(DB::raw("('')"));
   MEASURED scale: 2008 of 2023 reflected mirror columns are NOT NULL (99.25%, from mirror-shape.json provenance = MySQL 8.4 `information_schema.COLUMNS`).
   CONSEQUENCE: a `Message` with `reply_to` and no quote stores `quote_text=''`, identical to a reply whose `quote_text` is genuinely the empty string; `WHERE quote_text = ''` returns both. `messageActionGiftStars` without a crypto gift stores `crypto_amount=0` and `crypto_currency=''`, so "no crypto leg" and "crypto leg of zero" are one row — money-relevant, since `crypto_amount:flags.0?long` is the crypto amount and0 is a legal crypto amount. `crypto_currency` at 2026_09_14_200012:181-182 is exactly this pair.
   CONFIDENCE: high (structural, plus measured DDL).
   REFUTATION ATTEMPT: looked for a `?`-awareness anywhere — `MirrorShape` only REFLECTS the already-shipped DDL (it reads `IS_NULLABLE` from information_schema, `fromMysql()` line 189-201) and is never consulted during resolution; `shapeForParam()`/`scalarShape()` never inspect a conditional; `TlParam::kind()` exists but is used only to route `'true'`/`'scalar'`/`'ref'`/`'vector'`, never to read optionality.

4. <SEVERITY: minor> — src/Schema/Mirror/MirrorFieldDecomposer.php:73
   DEFECT: `hexLengthForBytes()` is dead code — the ternary returns `0` on both branches, so the "callers may override for bounded VARCHAR(n)" contract in its own comment can never be met.
   EVIDENCE: `return $param->baseType() === 'bytes' ? 0 : 0;`
   TRIGGER: any future bounded-bytes column; today it just means 48 hex columns are unbounded TEXT.
   CONFIDENCE: high.
   REFUTATION ATTEMPT: grepped all callers — no call site exists, so there is no live behaviour change, only a stub that reads as a working guard.

5. <SEVERITY: minor> — src/Schema/Mirror/MirrorKeySpec.php:55-61
   DEFECT: The docblock's central live example is stale. It claims `tf_saved_star_gifts` "resolves `id` to BIGINT on BOTH sides — no self-contradiction — while its migration declares `string`".
   TRIGGER: none at runtime; this is a drift record inside the file the doctrine says a next reader will trust.
   EVIDENCE: measured against mirror-shape.json (MySQL-measured): `tf_saved_star_gifts` PK is `[('account_id','bigint unsigned'), ('id','bigint')]`, and the resolver agrees (`id:bigint`). The migration no longer declares `string`.
   CONFIDENCE: high (measured both sides).
   REFUTATION ATTEMPT: checked the resolver/child/parent agreement directly first, expecting this to still be live — it is not; 0 mismatches (see REFUTED).

6. <SEVERITY: minor> — src/Schema/Mirror/MirrorFieldDecomposer.php:715-718 + 631
   DEFECT: A `bytes` field arriving as a zero-length string encodes to `''`, which is byte-identical to a genuine empty-string value and to the DB default for a NOT NULL TEXT column — "0-byte blob" and "absent" are one stored value.
   TRIGGER: `tf_documents_thumbs.bytes` or `tf_chats_photo.stripped_thumb` carrying `"\0\0"`? no — carrying `''` (a 0-byte `documentAttribute` thumb / an empty `ChatPhoto` stripped thumb is legal on the wire).
   EVIDENCE: `return bin2hex($bytes);` with no length sentinel; `decompose()` only skips a NULL, so `''` is written as `''`.
   CONFIDENCE: medium — the ambiguity is real but low-frequency, and absent-vs-`''` is at least distinct in the row builder for columns without a default.
   REFUTATION ATTEMPT: checked the hex case question the task asked — `bin2hex()` is lowercase and PHP's `hex2bin()` accepts both cases, so there is NO case-sensitivity defect; and `bin2hex`/`hex2bin` is genuinely lossless.

REFUTED

- MirrorKeySpec.php:129-137 / MirrorTableResolver.php:805-812 (child/parent key-type asymmetry) — SAFE, and enforced at every site. Measured0 child/parent key type mismatches across all 469 reachable tables. I enumerated every child-key construction site: `resolveChildField():394`, `resolveVectorFromType():517` and `:525`, `unionDecompose():591` — all four route through `makeChildPkCols()` → `$key->childColumns()`, and there is no other key-column minting anywhere in `Mirror/`. Grepped `(int)`/`intval(`/`abs(` applied to key/peer/id columns in `MirrorFactDecomposer`, `MirrorFactWriter` and `MirrorRelationPlan`: zero hits. The destructive "string key read through an integer cast" is fixed.
- The four string-keyed parents (`tf_stars_transactions`, `tf_business_chat_links`, `tf_bot_inline_results`, `tf_stars_subscriptions`) — SAFE. Resolver emits `id:string` / `link:string` for both the parent PK leg and every child, matching shipped DDL `varchar(255)`.
- MirrorFieldDecomposer.php:119-128 `default => 'TEXT NOT NULL'` for `int128` / `int256` / `#` — LATENT, NOT LIVE. Reflected `scalarShape()` over every baseType in the scheme: `int128`, `int256` and `#` all hit the TEXT arm, but (a) `int128`/`int256` exist only in `mtproto.tl` as bare `int128 4*[int]` type declarations and as `public_key:flags.3?int256` on `phone.joinGroupCall`/`phone.createConferenceCall`, neither of which is a mirrored catalog root (`Updates` appears 0 times in mirror-catalog.json); (b) every one of the 1457 `#` params in api_full.tl is named `flags`/`flags2`/`flags<N>` and is dropped by `isBareFlagsMask()` before the type is ever read. A resolver-wide scan for a numeric field landing in a TEXT column returned 0 hits. No money field is affected: every money field in api_full.tl (`stars_amount`, `total_amount`, `amount`, `crypto_amount`, `stars`, `price`, `tip_amount`) is `long`, and `starsAmount#bbb6b4a3 amount:long nanos:int` resolves to `amount:bigint` + `nanos:integer` with `->default(0)` — integer money, never double, so the >2^53 precision concern does not apply.
- Cross-ctor union type conflicts (`foldColumn()` dedups by NAME only, so first ctor wins the SQL type) — REAL IN PRINCIPLE, MITIGATED IN PRACTICE. Measured 9 conflicting unions over the whole scheme: `Update.id` int/string, `Update.chat_id` long/int, `Update.payload` bytes/string, `InputMedia.payload` bytes/string, `ChannelAdminLogEventAction.{prev_value,new_value}` string/long/int, `DocumentAttribute.duration` double/int, `JSONValue.value` double/string, `InputBotInlineMessageID.id` long/int. Every conflicting union that is actually written is CURATED in mirror-catalog.json rather than union-decomposed: `tf_updates` is an explicit catalog entry (base = seq/constructor/channel_id/chat_id/user_id, key `[seq]`, so `updateBotInlineSend`'s string `id` is simply not mirrored and a real `updateBotInlineSend` payload is cleanly refused with "constructor 'updateBotInlineSend' is not in catalog ctors"); `ChannelAdminLogEventAction` resolves `prev_value`/`new_value` to `string`. The uncurated path would corrupt — `Update.payload` alone would either `bin2hex()` a plain string or drop raw binary into TEXT — but no shipped table reaches it.
- (D) DDL emission — REFUTED on all four probes. `MigrationGenerator.php` is 390 lines of hand-written Blueprint for a fixed table list (`tf_routes`, `tf_users`, `tf_chats`, `tf_channels`, `tf_messages`, `tf_dialogs`, `tf_updates`, `tf_documents`, `tf_photos`, `tf_sticker_sets`, `tf_wallpapers`) and contributes NOTHING to the mirror. The only two resolver consumers are `2026_10_04_000300` and `2026_10_04_000400`, and both explicitly assert no `->foreign()` (so no constraint name can exceed the 64-char ceiling), no TEXT column, no index, no `->change()`. Measured against the MySQL-reflected mirror-shape.json: **0** identifier names >64 chars, **0** mirror-to-mirror FK leg type mismatches (so no signed/unsigned divergence), **0** primary-key legs on TEXT/blob/json columns (so no TEXT in an index key), and **0** `->change()` calls in the mirror contribution. `MySqlDialPortabilityTest` enforces all four over the whole directory.
- FK legs carrying a `->default()` (the "FK NOT NULL default 0 points at a nonexistent parent" scenario) — REFUTED. Only 4 such columns exist (`tf_messages_reply_to.{peer_type,peer_id}` and `tf_messages_service_reply_to.{peer_type,peer_id}`), and those two are not peer-reference legs: they are the trailing halves of the composite `msg_parent_fk` back to `tf_messages` itself, and the values are copied verbatim from the parent row by `childRow()` (MirrorFactDecomposer.php:509-510). They cannot dangle.

CHECKED AND CORRECT
- Key-type inheritance: all four child-key construction sites route through `MirrorKeySpec::childColumns()`; 0 mismatches over 469 tables.
- Peer handling: `foldPeerParam()` and `peerKeyColumns()` flag both halves and type them by name, not by position (the `keyType()` comment documents the TINYINT mis-type it fixed); `fillPeerHalf()` refuses to write 0/0 and emits a clue instead of fabricating a peer.
- `position` is `INTEGER`, not `TINYINT`, at all three mint sites — the >127-entity MySQL overflow documented in `resolveVectorFromType()` is genuinely fixed.
- `Vector<long>` / `Vector<string>` scalar elements are placed, not dropped: `childElement()` wraps a scalar under the single `value` column, closing the `TypeError` that took out whole pages.
- Bytes round trip is lossless and case-safe (`bin2hex` lowercase → PHP `hex2bin()` accepts either case); the deliberately-absent "does this already look hex?" guard is correct, since base64/hex alphabets are subsets of arbitrary binary.
- `mirrorDecompose` absent-field handling is intentionally "omit the key", which is right — it is only finding #3 (unrepresentable nullability + sentinel defaults) that makes it lossy.
- `tf_stars_transactions_amount` for `starsTonAmount`: `nanos` is omitted and lands on its `->default(0)`, which is semantically correct for TON (whole amount).
```

Two notes for the parent lane: findings 1 and 2 are both *silent* — neither raises, so no test suite or clue ledger catches them today. Finding 1 in particular produces valid rows and is only detectable by comparing the TL schema against the writer's cast.
