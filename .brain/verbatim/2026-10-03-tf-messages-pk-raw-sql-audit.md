READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
`tf_messages` (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:88) has columns `account_id`, `id`, `peer_type`, `peer_id` and `$table->primary(['account_id','id'])` at line 112. All ~31 child tables `tf_messages_*` carry `$table->primary(['account_id','id'])`. `tf_messages_service` is a sibling table. Telegram message ids are PER-CHAT, so (account_id,id) is not unique; the parent PK is about to widen to `['account_id','peer_type','peer_id','id']`.

## YOUR SLICE (category 6 only) — RAW SQL / DB::raw / SCHEMA INTROSPECTION
Find every place that reads or asserts the PRIMARY KEY COLUMNS of these tables, or that hand-writes SQL assuming the message identity:
6a. Raw SQL: `DB::raw`, `DB::select`, `DB::statement`, `DB::unprepared`, `selectRaw`, `whereRaw`, `orderByRaw`, `->select('...')` string fragments, `Expression`, `FROM tf_messages`, `INTO tf_messages`, `UPDATE tf_messages`, `DELETE FROM tf_messages`.
6b. Schema introspection that reads key columns: `PRIMARY KEY`, `SHOW KEYS`, `SHOW INDEX`, `information_schema`, `INFORMATION_SCHEMA.COLUMNS/STATISTICS`, `Doctrine`, `getSchemaBuilder()->getColumnListing`, Laravel `Schema::getIndexes()` / `getColumns()`, any hand-rolled `array_map`/`explode` over a `PRIMARY KEY (...)` DDL string.
6c. The migration GENERATOR: src/Schema/Generator/MigrationGenerator.php — read it and report exactly which emitted `$table->primary([...])` / `$table->foreign([...])->references([...])` lines correspond to tf_messages / tf_messages_service / tf_messages% child tables, and whether the generator would emit the WIDENED parent key automatically or would need a change. This is critical: the migration is generated, so a hand-edit of the migration will be overwritten by the generator. Report the generator's logic that decides the primary key for a message table, and where the peer pair is (or is not) included.
6d. src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php — report EVERY foreign key that targets tf_messages or a tf_messages% child, with its exact `foreign([...])->references([...])` column lists. A FK whose column list is (account_id,id) but whose parent is being widened to 4 columns is a hard FK break; note it as BLOCKING.
6e. Any `bin/` script, bash/shell script, or docs/*.md that greps DDL or asserts key shape for these tables.

Search src/, tests/, bin/, docs/, examples/, *.md. Exclude vendor/ and graphify-out/. Suggested:
  rg -n "DB::raw|DB::select|DB::statement|unprepared|whereRaw|selectRaw|orderByRaw" src tests bin
  rg -n "PRIMARY KEY|information_schema|INFORMATION_SCHEMA|SHOW KEYS|SHOW INDEX|getIndexes|getColumnListing|Doctrine" src tests bin docs
  rg -n "tf_messages" src/Schema/Generator src/Laravel/Migrations bin docs
READ 30-60 lines of context around every hit to verify; do not trust a match line.

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/File.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks if the parent PK widens, OR "unaffected — reason">

Group under headings 6a..6e. Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 rg ...`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — strictly zero-regex there (note: src/Schema/* and src/Laravel/* DO allow regex — mention if a raw-SQL-parsing helper would live there legally). Be exhaustive but factual; do not speculate about code you did not read.

I'll start by running the suggested searches in parallel.

Now let me read the generator and the FK migration.

## 6a — RAW SQL / `DB::raw` / DDL literals

`bin/prove-mysql-curated-dial.php:108`
` $peers = DB::select('SHOW COLUMNS FROM \`tf_messages\` LIKE "peer%"');`
Unaffected — reads column existence/type/default for the `peer%` pair, never the key column list.

`bin/prove-mysql-curated-dial.php:119`
`    $pkCols = array_map(`
`        static fn ($k) => $k->Column_name,`
`        DB::select('SHOW KEYS FROM \`tf_messages\` WHERE Key_name = "PRIMARY"'),`
`    );`
`    sort($pkCols);`
`    $assert($pkCols === ['account_id', 'id'], 'tf_messages composite PK (account_id, id)');`
**BLOCKING** — exact-equality on the sorted PRIMARY KEY column list; widening to 4 columns makes `prove-mysql-curated-dial.php` exit non-zero.

`src/Teleframe/Repositories/MessagesUnion.php:136`
`                ? DB::raw($column)`
`                : DB::raw('NULL AS '.$column);`
Unaffected — raw fragments are per-column projection entries of the `tf_messages`/`tf_messages_service` UNION; the key is only ever constrained through the query builder's `where('account_id'|'peer_type'|'peer_id')` at `:104-113`, which is already peer-scoped.

`src/Teleframe/Ingest/Queries/MessageSearchQuery.php:166`
`                ->havingRaw('COUNT(DISTINCT token) = ?', [count($tokens)]);`
Unaffected — the aggregate runs over `tf_message_search` (grouped by its own `id`, migration `2026_09_29_000300:92` `primary(['account_id','token','id'])`), not over `tf_messages`; widening the message PK does not touch this table.

`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:119`
`            $table->index(['account_id', 'peer_type', 'peer_id', 'id']);`
**BLOCKING** — this hand-written index is byte-for-byte the widened PRIMARY KEY, so leaving it in place creates two identical B-trees on the hottest table and fails `MessagePeerScopedPrimaryKeyTest::test_the_per_peer_index_is_not_left_duplicated_by_the_primary_key()` (`:337`). It must be deleted in the same edit as `:112`.

## 6b — Schema introspection reading key columns

`src/Schema/Mirror/MirrorFactWriter.php:574`
`            $indexes = $db->getSchemaBuilder()->getIndexes($table);`
Auto-adapts — the upsert key is read from the live PK, so it picks up 4 columns with no code change; but `placeRow()` (`:536-553`) then SKIPS any row that does not carry `peer_type`/`peer_id`, so the failure mode moves from silent overwrite to silent row-drop with a ledger clue.

`src/Schema/Mirror/MirrorFactWriter.php:603`
`            return $db->getSchemaBuilder()->getColumnListing($table);`
Unaffected — column names only, never the key.

`tests/Store/MessagePeerScopedPrimaryKeyTest.php:533`
`        foreach ($db->select('PRAGMA table_info('.$db->getPdo()->quote($table).')') as $info) {`
Unaffected — reads the live PK out of SQLite and compares against the migration's declared key; auto-adapts in both directions.

`tests/Store/MessagePeerScopedPrimaryKeyTest.php:342`
`        foreach ($db->select("PRAGMA index_list('tf_messages')") as $row) {`
**BLOCKING** — asserts at most one index per column shape on `tf_messages`; combined with `200010:119` this is the gate that forces the duplicate index to be dropped.

`tests/Store/MessagePeerScopedPrimaryKeyTest.php:556`
`            $names = $db->select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");`
Unaffected — idempotence fingerprint; changes shape with the PK but asserts only first-run == second-run.

`tests/Ingest/UpdateIngestorContractTest.php:54`
`        self::assertSame('peer_type', Schema::getColumnListing('tf_messages')[2] ?? null);`
Unaffected — asserts a COLUMN ORDINAL, not a key; widening the PK adds no column, so `peer_type` stays at index 2 (`200010:89-92`).

`tests/Pg/FullMirrorPgTest.php:58`
`            'SELECT c.conrelid::regclass::text AS tbl, c.contype, pg_get_constraintdef(c.oid) AS def '`
…
`            $assertPkCovers('tf_messages', ['account_id', 'id']);` (`:87`)
`            $assertPkCovers('tf_messages_entities', ['account_id', 'id', 'position']);` (`:88`)
Unaffected — `assertPkCovers` (`:72-78`) is substring containment over `pg_get_constraintdef`, so `PRIMARY KEY (account_id, peer_type, peer_id, id)` still contains both `account_id` and `id`.

`tests/Pg/FullMirrorPgTest.php:96`
`            'SELECT table_name, column_name FROM information_schema.columns '` (also `:106`, `:114`, `:129`)
Unaffected — no key columns read; these query column name / data_type only.

`tests/Concerns/RunsPostgresMigrations.php:127`
`            "SELECT format('%I.%I', tn.nspname, t.relname), conname FROM pg_constraint c "`
Unaffected — teardown helper dropping every FK by name before dropping tables; key-column agnostic.

`tests/Mirror/RelationIntegrityTest.php:65`
`        ['child' => 'tf_messages_media', 'fk' => ['account_id', 'id'], 'parent' => 'tf_messages', 'action' => 'CASCADE', 'model' => TfMessage::class, 'relation' => 'media'],`
(also `:67` entities, `:73` buttons `['account_id','id','parent_position']`)
`tests/Mirror/RelationIntegrityTest.php:169`
`        self::assertSame(['account_id', 'id', 'parent_position'], $buttonFk[0]['columns'], 'the FK must carry the id leg as well as parent_position, or it is not unique within a message');`
`tests/Mirror/RelationIntegrityTest.php:177`
`            self::assertSame('id', $relation->getForeignKeyName(), sprintf('%s::%s() foreign key must be the shared message key half', $childClass, $method));`
`tests/Mirror/RelationIntegrityTest.php:424`
`            Schema::getForeignKeys($table),`
**BLOCKING** — `:110` matches `$fk['columns'] === $expected['fk']` by strict equality, so every FK whose parent is a `tf_messages%` table must be re-declared in exact step with the widened key, and the Eloquent relations must stop resolving on the single `id` leg.

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:666`
`            while (($start = strpos($body, "Schema::create('", $offset)) !== false) {`
…
`        $marker = '$table->primary(';` (`:690`)
Unaffected — parses the declared `primary([...])` out of every shipped migration source; it reads the key from the DDL rather than restating it, so it follows the widening.

## 6c — The migration generator

**Correction to the brief's premise: `2026_09_14_200010_create_tf_messages_tables.php` is NOT generated, and a hand-edit is NOT overwritten.**

`src/Schema/Generator/SchemaRegenerator.php:109`
`        $passes = [`
`            [ModelGenerator::class, 'Models'],`
`            [DtoGenerator::class, 'Data'],`
`            [FactoryGenerator::class, 'Factories'],`
`            [ValidatorGenerator::class, 'Validators', $registry],`
`            [RequestGenerator::class, 'Requests', $registry],`
`            [EventGenerator::class, 'Events', $registry],`
`        ];`
Unaffected — `MigrationGenerator` is absent from the N-pass pipeline, so it never writes into `src/Laravel/Migrations/`; `tests/Schema/ShipDialGoldenTest.php:133` (`test_curated_migrations_are_hand_authored`) and `tests/Store/MessagePeerScopedPrimaryKeyTest.php:305-310` both state this contract explicitly.

`src/Schema/Generator/MigrationGenerator.php:186`
`            "    \$table->primary('id');",`
(inside `ddlMessages()`, the builder `DOMAIN_BUILDERS['messages']` at `:41` dispatches to)
Unaffected — a dead emitter for this table's purposes: it declares a single-column PK, has no `peer_type` column at all (`:178-200` lists only `peer_id` at `:181`), and would need a change anyway if it were ever rewired into the pipeline. The peer pair is NOT included in its key logic; its nearest peer-scoped expression is the `unique(['peer_id','message_id','account_id'], 'ux_tf_messages_scope')` at `:196`, which also omits `peer_type`.

`src/Schema/Generator/MigrationGenerator.php:196`
`            "    \$table->unique(['peer_id', 'message_id', 'account_id'], 'ux_tf_messages_scope');",`
Unaffected — dead emitter (see above); but it is the one place in the generator where a peer pair appears in a key at all, and it lacks `peer_type`, so it is not a model to copy.

`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:11`
` * NF5 mirror — messages domain (curated dial, Task 3 of the reverse-engineering plan).`
` * Hand-authored against TL_telegram_v227.tl (Message union) …`
Unaffected — carries no `GENERATED — do not edit` marker; `rg -l "GENERATED — do not edit" src/Laravel/Migrations/` returns zero of the 33 files.

Consequence: the generator needs **no** change for this widening. The 33 `primary([...])` lines and the 3 FKs are all hand-authored and hand-editable.

## 6d — Foreign keys targeting `tf_messages` / `tf_messages%`

`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:65`
`            $table->foreign(['account_id', 'id'])`
`                ->references(['account_id', 'id'])`
`                ->on('tf_messages')`
`                ->cascadeOnDelete();`
**BLOCKING** — a 2-column reference to a 4-column primary key; `Schema::table(...)->foreign()` will fail at migrate time on SQLite, Postgres and MySQL alike once `200010:112` widens.

`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:72`
`            $table->foreign(['account_id', 'id'])`
`                ->references(['account_id', 'id'])`
`                ->on('tf_messages')`
`                ->cascadeOnDelete();`
**BLOCKING** — same break, for `tf_messages_entities`.

`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:88`
`            $table->foreign(['account_id', 'id', 'parent_position'], 'tf_reply_markup_buttons_row_fk')`
`                ->references(['account_id', 'id', 'position'])`
`                ->on('tf_messages_reply_markup_rows')`
`                ->cascadeOnDelete();`
**BLOCKING** — the parent is a `tf_messages%` child whose PK widens; both sides must gain the peer pair, and the 64-char identifier rationale in the comment (`:79-87`) forces a new explicit name (the 6-column auto name would exceed 64).

`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:113`
`            $table->dropForeign(['account_id', 'id']);`
**BLOCKING** — `down()` hands the old column list to `dropForeign()` and will not match the widened constraint; must be updated in lockstep (`:105`, `:117` likewise for the participants FK, which is unaffected).

No other `->foreign(...)->on('tf_messages…')` exists anywhere in `src/Laravel/Migrations/` — `200010` and `200012` declare no FKs at all, and `200011` (`tf_messages_entities`) declares none either.

## 6e — `bin/` scripts and docs asserting key shape

`bin/prove-mysql-curated-dial.php`
Covered above under 6a (`:108`, `:119-124`). It is the only `bin/` script that asserts the key shape of these tables; `bin/regenerate`, `bin/standalone-smoke.php` and `bin/scan-credentials.php` do not touch DDL.

`tests/Schema/MySqlDialPortabilityTest.php:351`
`                if (preg_match('/->primary\(\[([^\]]*)\]\)/', $stmt, $m) === 1) {`
Unaffected — rule 4 only cares whether a PK column is `text`/`string(<255>)`; widening to integer columns changes nothing. Note the pattern already misses the multi-line named `$table->primary(` at `200010:432-435`, so it does not gate that block today.

`tests/Schema/MySqlDialPortabilityTest.php:338`
`            if (str_contains($stmt, '->foreign(')) {`
`                self::foreignKeyViolations($lines, $i, $currentTable, $violations);`
`            }`
Unaffected as computed — rule 3 derives Laravel's auto FK name from the child table name plus the column list; widening `299999:65` to 4 columns yields `tf_messages_media_account_id_peer_type_peer_id_id_foreign` (56 chars) and `:72` yields `tf_messages_entities_account_id_peer_type_peer_id_id_foreign` (58), both still under the 64 limit. The named buttons FK already short-circuits this branch.

`docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:94`
`… Both share the same PK pattern (\`account_id, id\`) and the same \`peer\` columns, so cross-table union queries work for "all messages of a chat" (\`UNION ALL\`, duplicates impossible due to disjoint id spaces guaranteed by Telegram).`
Stale doc — the premise ("disjoint id spaces guaranteed by Telegram") is factually false and is the stated reason for the keying; this line directly contradicts the widened key and should be amended with the fix.

`docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:146`
`- **Parent PK:** \`(account_id, id)\` where \`id\` = the Telegram natural id (\`message_id\`, \`chat_id\`, \`user_id\`, \`sticker_set_id\`...).`
Stale doc — the general rule for every parent table; the message family becomes a named exception and the rule needs that exception stated.

`docs/verbatim-goals.md:3278`
`Every message table is keyed \`(account_id, id)\` as a real PRIMARY KEY — \`2026_09_14_200010_create_tf_messages_tables.php:112\` for \`tf_messages\`, and \`:131,138,145,153,176,183,190,198,224,231,238,252,259,266,273,280,287,294,301\` for the nineteen children.`
Stale index — a living derived doc that pins **exact line numbers** of `primary(['account_id','id'])` declarations; editing the migration moves every one of them. (`docs/verbatim/*` is the immutable byte-for-byte archive and must not be touched; `docs/verbatim-goals.md` is the derived goals index and legitimately moves.)

**Legality note for any future DDL-parsing helper:** `src/Schema/**` and `src/Laravel/**` are on the regex allow-list (`src/Teleframe/**` and `src/Core/**` are strictly zero-regex). A raw-SQL-parsing helper belongs legally under `src/Schema/` — the existing `PortabilityScanner` and both `declaredPrimaryKeyColumns()` parsers currently live in `tests/`, which phpstan does not analyse.

REAL SITES FOUND: 27   BLOCKING: 8   SAFE: 19
