CHILD LEVEL: L3. You owe ONE narrow thing: settle a specific open question by grep, and report the schema of one table. You MUST NOT write, edit, create or delete ANY file. Read-only investigation. Do not re-plan, do not widen scope, do not nest further children.

Repo: /home/me/Documents/projects/teleframe

## PART 1 — the question that matters most (an open decision is blocked on it)

The project has an ORPHANED DUPLICATE FAMILY of 6 tables and nobody knows which one is live. Both families are declared in migrations, but only one is actually written to by the application code.

SINGULAR family (6 tables, no parent table anywhere, own id space):
- tf_message_entities, tf_message_medias, tf_message_medias_ttl_seconds, tf_message_actions, tf_message_actions_users
  (src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php lines 122,132,142,150,159)
- tf_message_search (src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php line 77)

PLURAL family (the older, hand-authored message domain):
- tf_messages_entities, tf_messages_media, tf_messages_service_action, and the rest of the `tf_messages_*` set
  (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php)

**QUESTION: which family does the actual ingest/writer code populate?**

Run these searches (each with a real timeout, e.g. `timeout -k 5 60 grep -rn ...`) and report EXACTLY what you find:

1. Search `src/` for the SINGULAR table-name strings as literals: `tf_message_entities`, `tf_message_medias`, `tf_message_medias_ttl_seconds`, `tf_message_actions`, `tf_message_actions_users`, `tf_message_search`. For EACH name report every hit as file:line with the surrounding line. Distinguish hits inside `src/Laravel/Migrations/` (expected — the migration declares them) from hits ANYWHERE ELSE, especially in `src/Teleframe/Ingest/`, `src/Laravel/Services/`, `src/Core/`, or any writer/serializer/factory class. **The migrations hits do not count as evidence of use — say so explicitly.**

2. Search `src/` for the PLURAL names the same way: `tf_messages_entities`, `tf_messages_media`, `tf_messages_service_action`. Report every hit as file:line.

3. Find the actual ingest writer. Look for classes with names like *Writer, *Factory, *Serializer, *Normalizer, *Projector under src/Teleframe/Ingest/ and src/Laravel/. List the candidate files you find (path + one-line description of what each does, based on reading it). Then read the most likely one or two and report HOW they derive table names — do they build table names from a table-name map/array/config, or is the table name hardcoded per type? Quote the relevant code verbatim with file:line.

4. Search for the string `tf_messages` and `tf_message` used as a TABLE-NAME MAP KEY or in a config array / class constant — e.g. in `src/Laravel/config/`, or any `$tableMap`, `$tables`, `TABLES` constant. Report whether such a map exists and which family it names.

5. Search for any code that writes rows via a dynamic table name (e.g. `->table($t)`, `"INSERT INTO {$t}"`, `Schema::hasTable` checks on these names). Report hits with file:line.

6. Check whether there is any GENERATOR or schema-registry that emits the singular family — e.g. something in `src/Schema/` that generates migrations or table lists from a `.tl` source or a JSON catalog. Grep `src/Schema/` for the singular names and for any generator script. If the singular tables are emitted by a generator rather than hand-authored, say so with evidence — that is a materially different answer.

**BE HONEST.** If the evidence is absent, ambiguous, or points both ways, say exactly that: "UNRESOLVED" plus what the two competing readings are and what single follow-up grep or file read would settle it. Do NOT guess and do NOT pick a side to be agreeable. A wrong confident answer here causes 6 models to be built on the wrong representation. An honest "the code never populates either family" is a valid and valuable answer.

## PART 2 — table schema

Table `tf_message_search`, src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php line 77. Report verbatim: every column with its Blueprint method, whether `$table->primary()` or `$table->primary([...])` appears (exact contents), any index/unique/foreign calls, and the full verbatim Schema::create block. Confirm explicitly whether it declares a primary key at all.

CONSTRAINTS:
- Every shell command must carry a real timeout: `timeout -k 5 <secs> <cmd>`. Use timeout 60 for repo-wide greps.
- Use `LC_ALL=C` on greps that feed a sort/comm.
- src/Teleframe/** is ZERO-REGEX — you are only reading, so this does not bind you, but never propose writing preg_* code.

RETURN FORMAT: plain text. PART 1 first as a numbered list matching the 6 questions, each with file:line evidence and an explicit verdict (SETTLED / UNRESOLVED / NO-EVIDENCE). PART 2 as a verbatim schema block. No preamble, no summary, no offers of further help. Your ONLY output is this report.

I'll start with the greps for both families.

Now let me examine the writers and the catalog.

PART 1

1. SINGULAR names as literals in `src/` — hits:

Migrations (DECLARATION ONLY, **not** evidence of use):
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:122,132,142,150,159` (Schema::create) and `:286-290` (down), plus header prose at `:13,14`
- `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:77,92,94,112`

Non-migration hits — `tf_message_search` ONLY, and they are a REAL, LIVE writer:
- `src/Teleframe/Ingest/MessageSearchIndexer.php:296` `DB::table('tf_message_search')`, `:314` `->insert($rows)`, `:328` (delete path), `:11,42,154,322` docblocks
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:149` `DB::table('tf_message_search')`
- `src/Schema/Mirror/MirrorFactWriter.php:204,206` (docblock), `:237` `$db->getSchemaBuilder()->hasTable('tf_message_search')` (gates the index hook), `:255` clue
- `src/Teleframe/Ingest/UpdateIngestor.php:593` docblock; `:386-391` is the actual parent write, followed by `searchIndex()->index(...)`
- `src/Teleframe/Ingest/SafeDelete.php:48` docblock

Non-migration hits — the other five singular names are COMMENTS / CATALOG / TESTS ONLY, never a write:
- `src/Schema/Mirror/MirrorFactDecomposer.php:171` — comment `// shared catalog node (tf_message_medias, tf_chats, ...): own context, own key`
- `src/Schema/Mirror/MirrorTableResolver.php:135-136` — docblock listing `tf_message_medias, tf_message_entities` as the synthetic-key case
- `src/Schema/Mirror/MirrorTableResolver.php:268` — comment `// Non-catalog object, OR catalog parent with an empty base (synthetic-key parents like tf_message_medias...)`
- `src/Schema/Mirror/MirrorResultPolicy.php:30` — docblock `tf_message_medias / tf_message_actions`
- `src/Schema/schema/mirror-catalog.json:819,903,945` — catalog table definitions (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`)
- Tests (pinned non-writes): `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:413`, `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:53-55,78,116-117,212`, `tests/Schema/MySqlDialPortabilityTest.php:73-74`, `tests/Schema/ShipDialGoldenTest.php:64-65`, `tests/Ingest/NestedIngestTest.php:120`, `tests/Ingest/MessageChildSetParityTest.php:93,327`

**Verdict: SETTLED (with one carve-out).** No file in `src/` outside `src/Laravel/Migrations/` and `src/Schema/schema/mirror-catalog.json` writes any of `tf_message_entities`, `tf_message_medias`, `tf_message_actions`, `tf_message_medias_ttl_seconds`, `tf_message_actions_users`. The singular family (5 gap tables) is DDL-only. `tf_message_search` is the exception: it is LIVE and hot (3 writers/readers), so it is NOT part of the orphan family — it is a derived inverted index whose *read* side joins back to `tf_messages`.

2. PLURAL names — every non-migration hit:
- Writers/readers of the plural parent+children: `src/Teleframe/Ingest/UpdateIngestor.php:36-37,52-53,101,135-136,150,338,352,370,377,389,413,537,592`; `src/Teleframe/Ingest/MessageSearchIndexer.php:360` `DB::table('tf_messages')`; `src/Teleframe/Ingest/Queries/MessageQuery.php:11,31,65`; `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:169` `DB::table('tf_messages')`; `src/Teleframe/Ingest/SafeDelete.php:63-116`; `src/Teleframe/Repositories/MessagesUnion.php:104,109` `DB::table('tf_messages')` / `DB::table('tf_messages_service')`
- Model `$table` bindings: `src/Teleframe/Mirror/Models/TfMessage.php:31` `'tf_messages'`; `TfMessageService.php:28`; `TfMessageEntity.php:19` `'tf_messages_entities'`; `TfMessageMedia.php:19` `'tf_messages_media'`; `TfMessageAction.php:19` `'tf_messages_service_action'`; plus 14 sibling models (`TfMessageFromId`, `TfMessageReplyTo`, `TfMessageViews`, `TfMessageReactions`, …)
- Catalog/fact machinery: `src/Schema/Mirror/MirrorChunkDecomposer.php:45,52,91,109`; `MirrorCtorSplitter.php:13,20,28,32,72`; `MirrorFactWriter.php:72` `SEARCHABLE_TABLE = 'tf_messages'`; `src/Schema/schema/mirror-catalog.json:654`; `src/Schema/Generator/MigrationGenerator.php:196-199`; `src/Schema/Generated/Models/TlMessage.php:18`
- Migration + FK DDL: `2026_09_14_200010` (parent + 34 children), `2026_09_14_200011:22` `tf_messages_entities`, `2026_09_14_200012:25,89` `tf_messages_media` / `tf_messages_service_action`, `2026_09_14_299999:46,53,74,78` FKs onto `tf_messages`, `2026_09_29_000200:74` `tf_messages_rich_message`
- `src/Laravel/MirrorIngesterFactory.php:38,361,385`; `src/Laravel/Realtime/UpdateStoredTstoreListener.php:23`; `src/Laravel/Http/Controllers/Dashboard/TgController.php:54,88`; `src/Laravel/resources/views/tg.blade.php:6`; `src/Laravel/Console/DaemonCommand.php:536`
- Tests writing them: `tests/Ingest/NestedIngestTest.php:115`, `tests/Schema/Mirror/MessageMirrorTest.php:52,127`, `tests/Mirror/RelationIntegrityTest.php:133-240`, `tests/Pg/DeferredFkTest.php:47,48,118-136`

**Verdict: SETTLED — the PLURAL family is the live message domain.**

3. Ingest writers found (path + what it does):
- `src/Teleframe/Ingest/UpdateIngestor.php` — the live bus/update ingestor; decodes an update, routes ctor→table, writes the parent with `updateOrInsert`, then walks catalog children.
- `src/Schema/Mirror/MirrorFactDecomposer.php` — turns one decoded TL payload into rows; derives all table shapes/names via `MirrorTableResolver` + `mirror-catalog.json`.
- `src/Schema/Mirror/MirrorTableResolver.php` — turns catalog entries into `MirrorTable` objects (columns, key columns, children, table NAME).
- `src/Schema/Mirror/MirrorFactWriter.php` — the only dynamic-name writer: `$db->table($table)->insert()` / `->updateOrInsert()`.
- `src/Schema/Mirror/MirrorChunkDecomposer.php`, `MirrorCtorSplitter.php` — backfill chunking + `tf_messages` / `tf_messages_service` ctor split.
- `src/Schema/Mirror/MirrorCatalog.php`, `MirrorNestedSourceWalker` — catalog + nested-edge walker.
- `src/Teleframe/Ingest/MessageSearchIndexer.php` — tokenizes message text into `tf_message_search`.
- `src/Laravel/MirrorIngesterFactory.php` — wires walker + decomposer + writer for the bus and the RPC-result route.
- `src/Teleframe/Repositories/MessagesUnion.php`, `src/Teleframe/Ingest/Queries/MessageQuery.php` / `MessageSearchQuery.php` — read surfaces.

HOW TABLE NAMES ARE DERIVED — not a config map, and not hardcoded per type: names come from `src/Schema/schema/mirror-catalog.json` keys, plus name-concatenation rules in the resolver. The live parent write is keyed off a hardcoded const map:

`src/Teleframe/Ingest/UpdateIngestor.php:139-141`
```php
    /** @var array<string, string> ctor → service message table. */
    private const MESSAGE_TABLES = [
        'messageService' => self::TF_MESSAGES_SERVICE,
    ];
```
`src/Teleframe/Ingest/UpdateIngestor.php:135-136`
```php
    /** tf_messages bits that don't make the wire as explicit booleans. */
    private const TF_MESSAGES_SERVICE = 'tf_messages_service';
```
`src/Teleframe/Ingest/UpdateIngestor.php:352,386`
```php
        $table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages';
...
        DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill);
```
Children are catalog-driven, name = `{parentTf}_{fieldName}`:
`src/Schema/Mirror/MirrorTableResolver.php:309` (`$childTfName = "{$parentTf}_{$fieldName}";` in `resolveVectorFromType`) and `:256` (`$childTfName = "{$parentTf}_{$fieldName}";` in the shape/child resolver). For a `FK→` edge whose TL type IS a catalog table, the catalog name wins outright:
`src/Schema/Mirror/MirrorTableResolver.php:261-265`
```php
        if ($mirror !== null) {
            // T4a/T4b: FK→catalog-parent → the shared catalog table IS the
            // child node, named by the catalog (not `{referrer}_{field}`) and
            // resolved context-free. It stays parent=true with its own key and
            // constructor discriminator …
            return $this->resolveTable($mirror->tfName);
        }
```
And the shared catalog node is then SKIPPED by the children walk:
`src/Schema/Mirror/MirrorFactDecomposer.php:169-171`
```php
        foreach ($table->children as $child) {
            if ($child->parentTf !== $tfName) {
                continue; // shared catalog node (tf_message_medias, tf_chats, ...): own context, own key
```

**Verdict: SETTLED.** The parent write is the PLURAL family (`tf_messages` / `tf_messages_service`), hardcoded in `MESSAGE_TABLES`. The `entities` child concatenates to the PLURAL `tf_messages_entities` (`mirror-catalog.json:735-737` declares `"entities", "1:N child"`, parent `tf_messages`, so name = `tf_messages_entities`). The `media` child is `FK→MessageMedia` (`mirror-catalog.json:735`), which the resolver maps to the SINGULAR `tf_message_medias` — and `decomposeChildren()` skips it because its `parentTf` is empty. **Consequence: `tf_messages_media` is also never written.** Pinned by `tests/Ingest/NestedIngestTest.php:118-126`:
```php
        self::assertSame(0, DB::table('tf_messages_media')->where('account_id', self::ACCOUNT)->count());
```
with the comment: *"`media` maps to the SHARED catalog node `tf_message_medias` (its parentTf is empty, not tf_messages), so the children walk skips it by design: it has its own key and its own ingest context."*

4. Table-name maps / config arrays — none in `src/Laravel/config/`. What exists:
- `src/Teleframe/Ingest/UpdateIngestor.php:139` `MESSAGE_TABLES` (ctor → table) — names **PLURAL**
- `src/Teleframe/Ingest/UpdateIngestor.php:115-135` `UPDATE_CHILD_TABLES` — all `tf_updates_*`
- `src/Teleframe/Ingest/SafeDelete.php:63-101` `MESSAGE_CHILD_TABLES` (38 names) and `:114-118` `MESSAGE_PARENT_TABLES` — all **PLURAL** (`tf_messages`, `tf_messages_service`); `:48` states the singular `tf_message_search` cannot carry the FK
- `src/Teleframe/Ingest/TtlJanitor.php:24` `TTL_TABLES` — **deliberately EMPTY**; its docblock says the curated dial carries no TTL column surface. This is a second, independent dead seam (it would otherwise be the sweep for `tf_message_medias_ttl_seconds`).
- `src/Schema/Generator/MigrationGenerator.php:26` `private array $tableMap` — the only field literally named `$tableMap`, and it is the DEAD generator's own filename bookkeeping (see 6), not a runtime map
- `src/Schema/Generator/Naming.php:13` — "Domain tables use simple, readable names (tf_users, tf_messages, etc.)"
- `src/Schema/Mirror/MirrorTableResolver.php:35` / `MirrorCatalog.php:13` `private array $tables` — resolved-table caches, not name maps

**Verdict: SETTLED — every runtime name map names the PLURAL family.**

5. Dynamic-table-name writes:
- `src/Schema/Mirror/MirrorFactWriter.php:307` `$db->table($table)->insert($row);` / `:317` same / `:325` `$db->table($table)->updateOrInsert($key, $row);` — `$table` comes from the decomposer, i.e. `MirrorTableResolver` + catalog. This is the ONLY dynamic writer, and it is how the singular names COULD reach the DB. They don't, per 3 + the pins below.
- `src/Schema/Mirror/MirrorFactWriter.php:237` `hasTable('tf_message_search')` — the only `hasTable` on a table in either family outside migrations
- `src/Teleframe/Ingest/UpdateIngestor.php:386,738,761,772` `DB::table($table)` — `$table` from `MESSAGE_TABLES` / `UPDATE_CHILD_TABLES` (plural family only)
- `src/Teleframe/Ingest/MessageSearchIndexer.php:296,314,328` `DB::table('tf_message_search')`, `:360` `DB::table('tf_messages')`
- `src/Teleframe/Ingest/RouteIdempotency.php:135,153`, `src/Teleframe/Ingest/TtlJanitor.php:64` — dynamic, but not message tables
- `src/Laravel/Http/Controllers/Dashboard/TgController.php:399` `Schema::hasTable($table)` over the allow-listed `tf_messages` display tables (`:88`)
- No `INSERT INTO {$t}` string-built SQL anywhere in `src/`

The decisive pin on the dynamic writer is `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:399-421`:
```php
     * Their shipped primary key names a column no payload can carry
     * (`message_media_id`, `message_action_id`, `message_entity_id`, …
     * so the row dies at the decomposer with "keying column missing from payload". …
        $undeclared = ['tf_message_medias', 'tf_message_actions', 'tf_message_entities', 'tf_reactions', 'tf_saved_reaction_tags', 'tf_todo_lists'];
        foreach ($undeclared as $table) {
            self::assertNull(
                $catalog->table($table)->sources,
```
`sources === null` means `MirrorNestedSourceWalker` never emits them, so the dynamic writer never receives them from the nested route either. The root cause is the synthetic key, `src/Schema/Mirror/MirrorTableResolver.php:135-136,167-168`:
```php
     *  5. Empty base          → synthetic `{singular}_id` (tf_message_medias,
     *     tf_message_entities — union stores keyed by context, see spec §41).
...
        $raw = $this->singularizeParentTf($entry->tfName);
        return ["{$raw}_id"];
```
`mirror-catalog.json:945-948` shows `"tf_message_medias": { "base": [] }` — empty base → fabricated `message_media_id` → no payload carries it → row can never be placed.

**Verdict: SETTLED — the live populated set is `tf_messages`, `tf_messages_service`, their 38 catalog-named `tf_messages_*` children (including `tf_messages_entities`, written, 3 rows per fixture message), and `tf_message_search`. `tf_messages_media` is NOT populated. `tf_messages_service_action` is populated only via the service-message path. The 5 singular gap tables have NO writer.**

6. Generator / schema-registry:
- `src/Schema/schema/mirror-catalog.json` IS a schema registry, but it emits TABLE NAMES, not migrations. `grep -rln "mirror-catalog" bin/ src/Schema/Generator/` → **no hits**. Nothing in `bin/` or the generator directory writes that file.
- `src/Schema/Generator/MigrationGenerator.php` is a domain-table generator (`DOMAIN_BUILDERS`, `DATE_TOKEN = '2026_08_28'`, `:11-16` "The old 393-per-constructor tables, child tables, and FK migrations are removed"). Its `tf_messages` DDL (`:196-199`) is `ux_tf_messages_scope`, `ix_tf_messages_peer_date`, `ix_tf_messages_from_id`, `ix_tf_messages_account_id` — an obsolete shape, and it does not emit ANY singular name. Its 12 domains contain no `tf_message_*` entity/media/action table.
- `src/Schema/Generator/SchemaRegenerator.php` / `ModelGenerator` / `Manifest` — the `teleframe:regenerate` lane (per `AGENTS.md`: writes `src/Schema/Generated/**` + `src/Laravel/Migrations/`). The three mirror migrations carry **NO `@generated` marker** (`grep -n "@generated"` on `2026_09_29_000100`, `2026_09_29_000300`, `2026_09_14_200010` → zero hits), so they are hand-authored and outside the regenerate lane's ownership.
- The catalog is the *reason* the singular names exist: `mirror-catalog.json:819/903/945` declares `tf_message_actions`/`tf_message_entities`/`tf_message_medias` as TOP-LEVEL context-free tables, and `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:73-89` documents that the gap migration (2026_09_29_000100) was created to satisfy `test_every_catalog_table_is_created_by_a_shipped_migration` — i.e. **the singular DDL exists to make a name-coverage test pass, not because a writer needed it.**

**Verdict: SETTLED — the singular family is hand-authored DDL created to satisfy a catalog-vs-migrations name-coverage assertion. It is NOT generator-emitted, and NOT writer-driven.**

FULL PICTURE (both readings, resolved): the singular/plural split is deliberate, not a typo. `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:76-83`: *"The singular/plural split … is NOT a spelling variant of one table: the catalog parents are context-free, keyed on a synthetic id (`message_entity_id`, `reaction_id`, …), while the `tf_messages_*` tables are positioned children of `tf_messages` keyed (account_id, id, position). Renaming one into the other would silently repoint the resolver at the wrong primary key."* The one real defect this surfaces: **`tf_messages_media` is declared, migrated, FK'd, modelled by `TfMessageMedia`, related from `TfMessage::media()`, and swept by `SafeDelete` — yet no writer populates it**, because `mirror-catalog.json:735` routes `media` to the shared catalog node instead of a child. Model the media domain off `tf_messages_media` (plural, 1:1 child of `tf_messages`) for read/query use, and off `tf_message_medias` (singular, context-free) only if you are building the catalog-node route — do not build models against both.

PART 2 — `tf_message_search` schema, verbatim

`src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:74-97`:
```php
    public function up(): void
    {
        Schema::create('tf_message_search', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->string('token', 255);
            $table->integer('id');

            // NO created_at/updated_at. The curated dial is deliberately
            // timestamp-free (InjectableClockTest::test_curated_dial_is_
            // timestamp_free_and_clock_seamless asserts it for tf_messages and
            // tf_updates), because a mirror row records a Telegram fact, not the
            // moment this host happened to learn it — and a timestamp would
            // force a clock injection point into every writer for no meaning.
            // A search index row is even further from being a fact: it is derived
            // and rebuildable, so a timestamp on it would be misleading.

            // Search path: equality on account_id, RANGE over the token prefix.
            $table->primary(['account_id', 'token', 'id'], 'tf_message_search_pk');
            // Write/delete path: forget() and index() both address (account_id, id).
            $table->index(['account_id', 'id'], 'tf_message_search_message_idx');
        });
```
Columns (3, all non-nullable, no defaults):
- `account_id` — `unsignedBigInteger`
- `token` — `string('token', 255)`
- `id` — `integer`

Indexes / constraints:
- **PRIMARY KEY: YES, declared explicitly.** Composite: `$table->primary(['account_id', 'token', 'id'], 'tf_message_search_pk');` — named `tf_message_search_pk`, columns in that exact order. There is NO `$table->primary('id')` and no bare `$table->primary()`; the only primary call in the file is the composite one at line 92.
- Secondary index: `$table->index(['account_id', 'id'], 'tf_message_search_message_idx');` at line 94.
- **NO `->unique()` anywhere.**
- **NO `->foreign()` anywhere** — deliberately, per the migration header at `:65-68`: *"No ->foreign() is declared, so the auto-name 64-char rule (MySQL-1059) cannot trip. Referential integrity to tf_messages is deliberately left to the app layer: this is a derived index, and a FK here would make every message delete pay for a cascade across the largest table in the schema."* Reinforced at `src/Teleframe/Ingest/SafeDelete.php:48`: *"`tf_message_search` cannot carry the FK at all."*
- **NO `->timestamps()`, no `created_at`/`updated_at`** — explicit in the comment at `:79-88`.
- `down()` at `:110-113`: `Schema::dropIfExists('tf_message_search');`

Reader/writer contract it must satisfy: `MessageSearchIndexer::index()` upserts `(account_id, token, id)` rows (`:296,:314`), `forget()` deletes by `(account_id, id)` (`:322-328`), and `MessageSearchQuery` joins the candidate ids back onto `tf_messages` by `(account_id, id)` (`:149,169`).
