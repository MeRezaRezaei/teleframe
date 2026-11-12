READ-ONLY RESEARCH MISSION. Repo: /home/me/Documents/projects/teleframe (PHP 8.x, composer autoload, namespace MeRezaRezaei\Teleframe).

CHILD LEVEL: L2. You owe an accurate, precise inventory of an EXISTING subsystem's public API. You must NOT re-plan, NOT widen scope, NOT edit any file, NOT spawn further agents. You produce ONE report.

GOAL: I am writing a new tool `bin/audit-fidelity.php` that must compare Telegram's TL wire schema against our executed relational schema. I need to know exactly which existing classes give me, for each mirror table: the declared ctor→table routing, the declared relations (FK), the declared key shape, and the TL-type→SQL-type mapping. Report the real API surface so I can call it without reading the files myself.

Read these (and only these, plus anything they directly reference that you must name):
- src/Schema/Mirror/ — ALL files. Especially MirrorCatalog.php (I already know it: load($jsonPath, TlScheme), tableNames(), table(), tableForTlType(), tableForCtor(), paramsOfCtor(), nestedSourcesFor(), nestedSources()), MirrorCtorSplitter.php, MirrorTableEntry.php, MirrorRelationPlan.php, MirrorFieldDecomposer.php, MirrorTableResolver.php, MirrorNestedSource.php, MirrorNestedSourceWalker.php, MirrorFactDecomposer.php, MirrorChunkDecomposer.php, EndpointCoverage.php, and everything under src/Schema/Mirror/Ddl/.
- schema/mirror-catalog.json (just the FIRST 3 entries + the total key count and the exact JSON key names used across all entries: report every distinct top-level key name that appears in any entry, and for `base`/`children`/`sources` the exact sub-shape).

REPORT BACK, precisely, with file:line references, ALL of:
1. MirrorTableEntry: its constructor signature and every public accessor (exact method names + return types), especially how to get: base fields (name + shape string), children fields, the key columns, scopedBy, keyFrom, sources, tlType, ctors.
2. MirrorRelationPlan: its full public API. How does it DERIVE relations (FKs)? Which method returns the relation list, what does each relation object expose (child table, columns, parent table, columns, onDelete, etc.)? Does it read from the catalog, from TL, or from DDL? Does it have any notion of sibling vs parent/child? Quote the key method bodies (short) if they matter.
3. The TL-type → SQL-type mapping: find the class/enum that maps a TL type to a SQL type (look for something like MirrorSqlType, Ddl/*, a `->sql()` method — MirrorCatalog.php line 571 shows `$c->type->sql()`). Report the exact class, its file:line, the full mapping table from TL type to SQL type string, and whether it distinguishes `int` vs `long`, signedness, and lengths. Also report `MirrorColumn` public API (name, type, flags incl. peer, nullable, unique/index...).
4. MirrorFieldDecomposer::fromShape($shape, $name) — the exact shape-string grammar it accepts, how to call it, what it returns, and every shape keyword it understands (list them all with examples from the real catalog).
5. The catalog's declared FK convention: how does a `base`/`children` shape string declare a foreign key to another table (the `FK→Type` convention)? Show 3 real examples from schema/mirror-catalog.json verbatim.
6. MirrorCtorSplitter: what does it DO to the entries (what does `apply()` change)? Why does it exist?
7. Anything that already computes per-table column types/nullability from the catalog (so I don't duplicate it) — name it and its API.
8. The exact command to run a PHP script in this repo that autoloads src/ (check composer.json autoload + whether vendor/ exists). Give me a verified working one-liner: a `php -r` or minimal script that requires the autoloader and instantiates MirrorCatalog against schema/mirror-catalog.json and prints table count. RUN IT and paste the real output.

Every command must carry a timeout: `timeout -k 5 60 php ...`. Never run a full test suite. Never read .env. Never contact the network.

Return a dense technical report, no preamble, no offers of further help.

I'll start by mapping the subsystem.

Now the two largest API surfaces. Reading MirrorRelationPlan in full.

Now MirrorCatalog's signatures and the `->type->sql()` context.

Now the catalog's first entries and complete key inventory.

My awk offset mangled indentation; re-reading those two regions cleanly.

Now MirrorCtorSplitter, MirrorNestedSource(+Walker), MirrorKeySpec, ChunkDecomposer, and the head of MirrorCatalog.

Now the remaining files: NestedSourceWalker, FactDecomposer, EndpointCoverage, and the MirrorCatalog head.

Now the verified one-liner. Testing the autoload path for real.

36 vs 35 — confirming the splitter's effect, plus a few facts.

The raw file escapes the arrow as `\u2192` — worth flagging for grep-based tooling. Final verification pass:

# Mirror subsystem API inventory — for `bin/audit-fidelity.php`

All paths relative to `/home/me/Documents/projects/teleframe`. Namespace root: `MeRezaRezaei\Teleframe\Schema\`.

**Correction to your brief:** the catalog is at `src/Schema/schema/mirror-catalog.json`, **not** `schema/mirror-catalog.json`. Resolve it via `MeRezaRezaei\Teleframe\Schema\SchemaArtifacts::path('mirror-catalog.json')` (used by `MirrorRelationPlan.php:832`) or the constant `MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts::CATALOG_RELATIVE = 'src/Schema/schema/mirror-catalog.json'` (`src/Laravel/SchemaArtifacts.php:43`).

---

## 1. `MirrorTableEntry` — `src/Schema/Mirror/MirrorTableEntry.php`

A **plain readonly value object with promoted public properties — there are NO accessor methods except one**. There is no `baseFields()`, `childrenFields()`, `keyColumns()`, `scopedBy()`, etc. You read the properties directly.

Constructor (`MirrorTableEntry.php:85-96`), all `public readonly`:

| # | Param | Type | Meaning |
|---|---|---|---|
| 1 | `$tfName` | `string` | `tf_*` table name |
| 2 | `$tlType` | `string` | TL type (`Message`, `BotApp`, …) |
| 3 | `$ctors` | `list<string>` | top-level ctor names |
| 4 | `$base` | `list<array{string,string}>` | `[fieldName, shapeString]` pairs |
| 5 | `$bools` | `list<string>` | bare field names → BOOLEAN |
| 6 | `$children` | `list<array{string,string}>` | `[fieldName, shapeString]` |
| 7 | `$key` | `list<string>\|null` | explicit PK columns; null = derive |
| 8 | `$scopedBy` | `list<string>\|null` | enclosing-scope base column names |
| 9 | `$keyFrom` | `array<string,string>\|null` | key col => payload dot-path |
| 10 | `$sources` | `list<array>\|null` | nested-source rows (see §5) |

**The one real method:** `keySource(string $keyColumn): string` (`MirrorTableEntry.php:104-107`) — returns `$keyFrom[$col] ?? $col`. Verified live: `$catalog->table('tf_bot_infos')->keySource('id')` → `user_id`.

Note `$base`/`$children` are **list of 2-tuples**, so use `array_column($e->base, 0)` for names (as `MirrorCatalog.php:402` does) or destructure `foreach ($e->base as [$name, $shape])`.

---

## 2. `MirrorRelationPlan` — `src/Schema/Mirror/MirrorRelationPlan.php` (834 lines)

**This is the opposite of what you want for a catalog-vs-wire audit.** It derives FKs by **reflecting the LIVE EXECUTED DDL over an `Illuminate\Database\Connection`**, not from the catalog or TL. Its docblock (lines 14-26) states this deliberately: the catalog says a child descends from a parent, but only the executed schema proves the columns exist and the parent key is unique.

**The single factory:** `public static function fromConnection(Connection $db, ?MirrorCatalog $catalog = null): self` (`:218`). Constructor is `private` (`:199`). Nothing else constructs it.

**Four populations, each `list<array{child:string,parent:string,columns:list<string>,reason:string}>`:**

| Method | Line | Meaning |
|---|---|---|
| `singleParent(): array` | `:376` | FK-able today — real constraint applies |
| `polymorphic(): array` | `:382` | `{base}_type`+`{base}_id` pair blocks one FK |
| `unconstrained(): array` | `:388` | keying gap — no leg columns exist on child |
| `sibling(): array` | `:405` | both ends ctor-routed ⇒ siblings, edge REFUSED |
| `counts(): array` | `:411` | `array{singleParent:int,polymorphic:int,unconstrained:int,sibling:int}` |
| `static defaultCatalogPath(): string` | `:830` | the catalog path |

**There is no relation OBJECT and no `onDelete`.** Each relation is a bare 4-key array: `child`, `parent`, `columns`, `reason` (prose). `onDelete`/`fkRestrict` live on `MirrorTable` (`$fkRestrict`, bool, `MirrorTable.php:51`) but `MirrorRelationPlan` never reads them.

### How it derives — the exact mechanism (`:220-373`)

```php
$reflection = self::reflect($db);              // columns + primaryKey + parents
$catalog ??= self::resolvedCatalog();          // loads committed catalog if null
$subjectRows = [];                             // tfName => ctors, for sibling detection
foreach ($catalog->tableNames() as $tfName) {
    $entry = $catalog->table($tfName);
    if ($entry->ctors !== []) { $subjectRows[$tfName] = $entry->ctors; }
}
foreach ($reflection['parents'] as $child => $parent) { ... }
```

`reflect()` (`:432-486`) returns `array{columns: array<string,list<string>>, primaryKey: array<string,list<string>>, parents: array<string,string>}`:
- columns + PK read via `$db->getSchemaBuilder()->getColumns($table)` and `->getIndexes($table)`.
- **PK comes from `getIndexes()`, not `getColumns()`** (`:453`) — `getColumns()` carries no key position.
- **Parent rule** (`:465-483`): longest surviving table-name prefix whose PK covers this table's. Key line:
  ```php
  if (array_diff($primaryKey[$candidate], $primaryKey[$table]) !== []) { continue; }
  $parents[$table] = $candidate;
  ```
- `tableNames()` (`:491-517`) supports `sqlite`/`mysql`/`pgsql`; anything else **throws** rather than guessing.

`legsOntoChild()` (`:752-774`) intersects the parent's **key** first (fallback: parent's columns), preferring a `parent_`-prefixed column over the same-named local one.

`discriminatorAmong()` (`:786-806`) finds the `{base}` of a `{base}_type`+`{base}_id` pair → `polymorphic`.

`siblingAmong()` (`:622-637`) — sibling detection: if both `$child` and `$parent` are subject rows AND `$child` has a ctor not in `$parent`'s, they are siblings and the edge is refused (`:298-321`).

**Sibling vs parent/child — yes, it has an explicit notion.** `PARENT_PREFIX = 'parent_'` (`:191`) and the `sibling()` population. Measured blast radius: exactly 1 edge (`tf_messages_service → tf_messages`).

### Cost`resolvedCatalog()` (`:675`) loads catalog + parses `api_full.tl` — **measured 0.048s**, cached in a `static`. A missing artifact **throws** (`:687`).

---

## 3. TL-type → SQL-type mapping

**The class is `MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType`** — a **string-backed enum**, `src/Schema/Mirror/Ddl/MirrorColumnType.php:7`.

`public function sql(): string` (`:16-26`). Full table, verified live:

| Case | value | `sql()` |
|---|---|---|
| `BigInt` | `bigint` | `BIGINT` |
| `Integer` | `integer` | `INTEGER` |
| `Boolean` | `boolean` | `BOOLEAN` |
| `String` | `string` | `TEXT` |
| `TinyInt` | `tinyint` | `TINYINT` |
| `Double` | `double` | `DOUBLE PRECISION` |

**It is NOT a TL-type→SQL map.** `MirrorColumnType` is the SQL side only. The TL→SQL direction lives in `MirrorFieldDecomposer::scalarShape()` (`src/Schema/Mirror/MirrorFieldDecomposer.php:117-128`), which is **private** — the public entry is `shapeForParam(TlParam $param): string` (`:57`):

| TL `baseType()` | shape string |
|---|---|
| `int` | `INTEGER NOT NULL` |
| `long` | `BIGINT NOT NULL` |
| `bool`, `True` | `BOOLEAN NOT NULL DEFAULT FALSE` |
| `string` | `TEXT NOT NULL` |
| `double` | `DOUBLE PRECISION NOT NULL` |
| `bytes` | `TEXT NOT NULL` |
| anything else | `TEXT NOT NULL` |

Also `MirrorTableResolver::scalarValueColumn(string $elementType): MirrorColumn` (`src/Schema/Mirror/MirrorTableResolver.php:535-546`, private) — same mapping for `Vector<scalar>` elements, producing a column literally named `value`. **`bytes` → `String` with `hex: true` here.**

**Does it distinguish `int` vs `long`? YES** — `int`→`INTEGER`, `long`→`BIGINT`.

**Signedness? NO.** `TINYINT` and `BIGINT` are emitted unsigned; nothing in the codebase declares `UNSIGNED`. Two places document this as a live hazard: `position` was widened from TINYINT→INTEGER because MySQL TINYINT is signed and tops out at 127 (`MirrorTableResolver.php:465-504`).

**Lengths? ONLY on `String`/VARCHAR.** `VARCHAR(n)` is parsed at `MirrorFieldDecomposer.php:85-93` (string ops, zero regex) into `MirrorColumn::$length`. But `MirrorColumnType::sql()` **always returns bare `TEXT`** — the `length` is consumed by the DDL emitter, not by `sql()`. There is **no `VARCHAR` case in the enum.**

### `MirrorColumn` — `src/Schema/Mirror/Ddl/MirrorColumn.php`
`final class`, constructor `:9-15`, all `public readonly`, **no methods**:

| Prop | Type | Default | Notes |
|---|---|---|---|
| `$name` | `string` | — | |
| `$type` | `MirrorColumnType` | — | |
| `$length` | `int` | `0` | VARCHAR(n); 0 = TEXT/default |
| `$peer` | `bool` | `false` | peer-half marker, drives `MirrorFactDecomposer::fillPeerHalf()` |
| `$hex` | `bool` | `false` | bytes field, stored TEXT-encoded |

**There is NO `nullable`, NO `unique`, NO `index` property.** Nullability is *implicit* in the shape string only, and is **never carried onto the column** — `fromShape('INTEGER NOT NULL')` and a hypothetical `'INTEGER'` both yield an identical `MirrorColumn`. If your audit needs nullability, you must parse the shape string yourself; nothing downstream does.

---

## 4. `MirrorFieldDecomposer::fromShape()` — `src/Schema/Mirror/MirrorFieldDecomposer.php:26`

Exact signature — **note the 2nd parameter is `$field`, and there is a 3rd you didn't ask about:**

```php
public static function fromShape(string $shape, string $field, bool $hex = false): ?array
```

Returns `list<MirrorColumn>|null`. **`null` for `FK→*` and `1:N child`** — those are the resolver's job.

Verified live output:

| shape | field | result |
|---|---|---|
| `INTEGER NOT NULL` | `views` | `views:INTEGER` |
| `TEXT NOT NULL` | `message` | `message:TEXT` |
| `BIGINT NOT NULL` | `via_bot_id` | `via_bot_id:BIGINT` |
| `VARCHAR(255) NOT NULL` | `file_reference` | `file_reference:TEXT[string,len=255]` |
| `BOOLEAN NOT NULL DEFAULT FALSE` | `out` | `out:BOOLEAN` |
| `DOUBLE PRECISION NOT NULL` | `x` | `x:DOUBLE PRECISION` |
| `peer_type TINYINT + peer_id BIGINT` | `peer_id` | `peer_type:TINYINT[peer]` + `peer_id:BIGINT[peer]` |
| `peer_type TINYINT + peer_id BIGINT` | `from_id` | `from_id_type:TINYINT[peer]` + `from_id_id:BIGINT[peer]` |
| `FK→Photo` | `photo` | **NULL** |
| `1:N child` | `entities` | **NULL** |
| anything else | `zzz` | `zzz:BIGINT` ← silent fallback |

### The grammar (all keywords, from real catalog counts)

Branch order in `scalarColumn()` (`:82-115`) matters — it's **substring `str_contains`, in this order**:

1. `FK→<TlTypeName>` — prefix, → `null`
2. `1:N child` — exact, → `null`
3. `peer_type TINYINT + peer_id BIGINT` — exact string `PEER_SHAPE` const (`:18`), → 2 peer-flagged columns
4. `VARCHAR(<n>)` — prefix; parsed to `String` + `length=n`
5. `TEXT NOT NULL` — **exact equality**, → `String`
6. contains `DOUBLE` → `Double`
7. contains `TINYINT` → `TinyInt`
8. contains `BOOLEAN` → `Boolean`
9. contains `BIGINT` → `BigInt`
10. contains `INTEGER` → `Integer`
11. fallback → `BigInt`

**Order hazard:** `BIGINT` is checked before `INTEGER`, so `INTEGER` matches at step 10 only because it does not contain `BIGINT`. But `TINYINT` before `BOOLEAN` before `BIGINT` — a hypothetical `BIGINT NOT NULL` containing "BOOLEAN" would mis-branch. Real catalog has19 distinct base shapes, 35 distinct child shapes; every one is covered above.

**The peer-pair naming asymmetry (real, load-bearing):** field `peer_id` expands to `peer_type`+`peer_id`; any other field (`from_id`, `saved_peer_id`, `guestchat_via_from`, `starref_peer`) expands to `{field}_type`+`{field}_id`. Curated-dial convention, `MirrorFieldDecomposer.php:32-48`.

**The `arrow` byte:** the raw JSON stores `"FK\u2192Photo"` (U+2192 RIGHTWARDS ARROW, `\u2192` escaped — 52 occurrences). Grepping the file for a literal `→` returns nothing. `json_decode` normalizes it.

### The other public methods- `shapeForParam(TlParam $param): string` (`:57`) — TL param → shape string
- `hexLengthForBytes(TlParam $param): int` (`:70`) — **always returns 0**, both branches. Dead stub.

---

## 5. The `FK→` conventionA shape string `FK→<TlTypeName>` in either `base` or `children`. **It is not a SQL foreign key** — it means "this TL field holds a reference to a `<TlTypeName>` object; give it its own table." Resolution is `MirrorTableResolver::resolveFkTarget()` (`src/Schema/Mirror/MirrorTableResolver.php:416-440`):
1. `$this->catalog->tableForTlType($targetType)` — if the target IS a catalog table, that shared table **is** the child node (`:419-428`).
2. Otherwise union-decompose the TL ctor set into a synthesized `{parentTf}_{fieldName}` table (`:437`).

Real examples, verbatim (arrow shown decoded):

```json
["media", "FK→MessageMedia"] // tf_messages children
["reply_to", "FK→MessageReplyHeader"]  // tf_messages children
["photo", "FK→Photo"]               // tf_bot_apps base
["rich_message", "FK→RichMessage"]  // tf_messages children
```

**Sibling shapes for contrast:** `["entities", "1:N child"]`, `["peer", "peer_type TINYINT + peer_id BIGINT"]`, `["file_reference", "VARCHAR(255) NOT NULL"]`.

`MirrorTableResolver::isFactShape()` (`:349-352`) is the one-line predicate: `str_starts_with($shape,'FK→') || $shape === '1:N child'`.

---

## 6. `MirrorCtorSplitter` — `src/Schema/Mirror/MirrorCtorSplitter.php`

`__construct(private readonly TlScheme $scheme)` (`:24`); `public function apply(array $catalog): array` (`:27`). Called from `MirrorCatalog::load()` at **`MirrorCatalog.php:278`** — so it runs **before** entries are built, on the raw JSON array.

**What it changes (exactly two things):**
1. **Creates `tf_messages_service`** from the Layer-227 `messageService` ctor: `base` = parent base ∩ ctor param names; `bools` = ctor params with `kind()==='true'`; `children` = parent children ∩ ctor params, plus synthesized `[$name, 'FK→'.$param->baseType()]` for `ref` params not already a child or base column (`:70`).
2. **Removes `messageService` from `tf_messages['ctors']`** (`:74`).

Plus it copies `scoped_by` forward via `inheritedScopedBy()` (`:108-130`), keeping only scope columns whose source base field survived the ctor filter.

**Why it exists:** spec §4 decision B — `message` and `messageService` are disjoint union members that must not share one table with nullable columns. Doing it **mechanically from the wire** means the split survives regeneration (docblock `:10-15`).

**Measured effect (verified live):** JSON has **35** entries; the loaded catalog has **36** tables. `tf_messages.ctors` goes `[messageEmpty, message, messageService]` → `[messageEmpty, message]`. `tf_messages_service` gets `ctors=[messageService]`, `scopedBy=["peer_type","peer_id"]`.

⚠️ **This breaks TL-type lookup.** Verified: `tableForTlType('Message')` returns **`tf_messages_service`**, not `tf_messages` — `MirrorCatalog::fromEntriesInto()` writes `$this->tlIndex[$e['tl']] = $tfName` (`:320`) unconditionally, so the split entry **overwrites** the parent in the index. `tableForCtor('messageService')` correctly gives `tf_messages_service`. If your audit walks by TL type, iterate `tableNames()`+`table()` instead, or you will silently audit the wrong entry for `Message`.

---

## 7. What already computes per-table column types/nullability — **do not duplicate these**

| Concern | Owner | API |
|---|---|---|
| shape string → columns | `MirrorFieldDecomposer::fromShape()` | **public static**, §4 |
| key column NAMES | `MirrorTableResolver::deriveKeyColumns()` `:166` | **private**; entry→`list<string>` |
| ↳ name heuristic | `deriveNaturalKey()` `:275` | private, rules 1-5 |
| ↳ explicit key + scope merge | `keyCarriesScope()` `:265` | private |
| key column TYPES | `keyType()` `:776` | **private**; returns `MirrorColumnType` |
| ↳ peer flag on key | `resolveKeyColumns()` `:889`, `peerKeyColumns()` `:1006` | private |
| **parent+child key carrier** | **`MirrorKeySpec`** (`src/Schema/Mirror/MirrorKeySpec.php`) | `__construct(list<MirrorColumn>)` `:90`; `names()` `:99`; `parentColumns()` `:110`; `childColumns()` `:129` |
| base columns for a parent | `buildBaseColumns()` `:905` | private |
| bytes detection | `isBytesBaseField()` `:1028` | private; queries the TL scheme |
| whole reachable graph | **`MirrorTableResolver`** | `__construct(MirrorCatalog, TlScheme)` `:40`; **`resolveAll(array $parentTfNames): list<MirrorTable>` `:46`** — the ONLY public method |
| peer/hex/bool column lists | `findPeerCols()` `:1043`, `findHexCols()` `:1055`, `findBoolCols()` `:1067` | private; already stored on `MirrorTable` |

**`MirrorTableResolver::resolveAll()` is your best non-DB entry point.** It is pure (no DB), takes the catalog + scheme, and returns the full nested `MirrorTable` graph — each with `keyColumns`, `columns` (`list<MirrorColumn>`), `children` (nested `MirrorTable`), `peerColumns`, `hexColumns`, `booleanColumns`, `fkOn`, `fkCols`, `fkToCols`, `fkRestrict` (`src/Schema/Mirror/MirrorTable.php:35-52`). Measured at 698 tables over the reachable graph. Note `MirrorTable` **does** carry `fkRestrict` — if your audit wants `onDelete`, read it from here, not from `MirrorRelationPlan`.

**Also existing, both take `(TlScheme, MirrorCatalog)`:**
- `EndpointCoverage::classify(TlScheme, MirrorCatalog): self` (`src/Schema/Mirror/EndpointCoverage.php:174`), then `endpoints(): array` `:184` and `counts(): array` `:195`; kinds `root-fact`/`nested-source`/`log-only`/`unmodelled`/`update-carrier`/`rpc-result`, const `KINDS` `:147`. **This is very likely your starting point for a wire-side endpoint inventory.**
- `MirrorNestedSourceWalker::__construct(MirrorCatalog)` `:38`, `collect(array $payload): array` `:46` — walks a decoded payload for declared nested sources, `MAX_DEPTH = 8` (`:36`).

---

## 8. Verified working command

`composer.json` autoloads `MeRezaRezaei\Teleframe\Schema\` → `src/Schema/` (psr-4). `vendor/autoload.php` exists (748 B, standard Composer 2.3 bootstrap). No `illuminate/database` needed for catalog+resolver work — **only** `MirrorRelationPlan` needs a live `Connection`.

```bash
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php -r '
require "vendor/autoload.php";
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
$c = MirrorCatalog::load("src/Schema/schema/mirror-catalog.json", TlParser::parseFile("src/Schema/schema/sources/api_full.tl"));
echo "tables: ".count($c->tableNames()).PHP_EOL;
echo "first: ".$c->tableNames()[0].PHP_EOL;
'
```

Real output, exit 0:

```
tables: 36
first: tf_attach_menu_bots
```

Second verified run:

```
loaded tables: 36
tf_messages_service present: yes
tf_messages ctors now: messageEmpty,message
tf_messages_service ctors: messageService
tf_messages_service scopedBy: ["peer_type","peer_id"]
tf_messages_service base: [["id","INTEGER NOT NULL"],["peer_id","peer_type TINYINT + peer_id BIGINT"],["date","INTEGER NOT NULL"]]
--- nestedSources count: 32
--- ns[0]: tf=tf_attach_menu_bots parentTlType=AttachMenuBots field=bots isVector=true parentCtors=attachMenuBots describe=AttachMenuBots.bots → tf_attach_menu_bots
--- tf_bot_infos keySource(id)=user_id
--- tables with key: tf_bot_infos(key=id,scopedBy=null) tf_business_chat_links(key=link,scopedBy=null) tf_channel_participants(key=channel_id+user_id,scopedBy=null) tf_message_actions(key=message_action_id,scopedBy=["peer_type","peer_id"]) tf_message_medias(key=message_media_id,scopedBy=["peer_type","peer_id"]) tf_saved_star_gifts(key=id,scopedBy=null)
--- ctor->table for messageService: tf_messages_service
--- tlType Message -> tf_messages_service
```

---

## Catalog shape, measured

**35 JSON entries / 36 loaded tables.** Names: `tf_attach_menu_bots, tf_bot_apps, tf_bot_infos, tf_bot_inline_results, tf_business_chat_links, tf_admin_log_events, tf_channel_participants, tf_chats, tf_dialogs, tf_dialog_filters, tf_documents, tf_encrypted_chats, tf_folders, tf_forum_topics, tf_group_calls, tf_messages, tf_message_actions, tf_message_medias, tf_phone_calls, tf_photos, tf_quick_replies, tf_reactions, tf_saved_dialogs, tf_saved_reaction_tags, tf_saved_star_gifts, tf_stars_subscriptions, tf_stars_transactions, tf_sticker_sets, tf_story_items, tf_themes, tf_todo_items, tf_todo_lists, tf_users, tf_wallpapers, tf_web_pages`

**Every distinct top-level key, with how many entries carry it:**

| JSON key | entries | → `MirrorTableEntry` prop | JSON value shape |
|---|---|---|---|
| `tl` | 35/35 | `$tlType` | string |
| `ctors` | 35/35 | `$ctors` | `list<string>` |
| `base` | 35/35 | `$base` | `list<[string,string]>` —2-tuples |
| `bools` | 35/35 | `$bools` | `list<string>` (can be `[]`) |
| `children` | 35/35 | `$children` | `list<[string,string]>` |
| `sources` | 29 | `$sources` | `list<{ctor,field,context?}>` |
| `key` | 6 | `$key` | `list<string>` |
| `keyFrom` | 4 | `$keyFrom` | `{keyCol: dotPath}` |
| `scoped_by` | 3 | `$scopedBy` | `list<string>` |

No other key exists. Note **`keyFrom` is camelCase while `scoped_by` is snake_case** — mapped explicitly at `MirrorCatalog.php:308-317`.

**`sources` sub-shape** — measured sub-keys across all 37 rows: `ctor` ×37, `field` ×37, `context` ×4. Normalized by `readSources()` (`MirrorCatalog.php:844-880`) to `array{parentLabel:string, field:string, ctor?:string, type?:string, context:list<string>}`. **Exactly one of `ctor` or `type` is required** (`:857` throws otherwise) — the shipped catalog uses `ctor` exclusively. `context` is optional, defaults `[]`.

---

## Two traps for a fidelity audit

1. **`tlIndex` is clobbered by the splitter** (§6). `tableForTlType('Message')` → `tf_messages_service`. Iterate `tableNames()`.
2. **Nullability, signedness, `unique`/`index` and `onDelete` do not exist in the catalog's own vocabulary.** Shapes carry `NOT NULL` as prose that nothing parses into the column model, `MirrorColumn` has no nullable/unique/index, and the enum emits no `UNSIGNED`. If your tool must report those, you are reading them from the **executed DDL** (via a `Connection`) or from `MirrorTable` — the catalog cannot supply them.
