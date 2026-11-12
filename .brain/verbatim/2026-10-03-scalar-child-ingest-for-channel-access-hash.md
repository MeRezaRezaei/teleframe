YOU ARE AT LEVEL L3. READ-ONLY research agent in repo /home/me/Documents/projects/teleframe. Do NOT edit any file. Another agent owns the files being changed — your edits would collide.

RULES YOU OWE:
- READ-ONLY. No edits, no writes, no commits, no migration runs.
- DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>` (long suite = 900).
- Do not ask questions. Find and print.
- Return findings with `file:line` citations and VERBATIM quoted code.

QUESTION TO ANSWER — how does a catalogued scalar CHILD fact on a multi-ctor parent get physically INSERTED into its 1:1 child table during ingest, and will it work for a `channel` ctor payload?

Background you need: `src/Schema/schema/mirror-catalog.json` entry `tf_users` declares children including the pair `["access_hash","BIGINT NOT NULL"]`; the resolver (`src/Schema/Mirror/MirrorTableResolver.php:214 resolveChildField`) derives the physical child table name as `"{parentTf}_{fieldName}"` = `tf_users_access_hash`. `tf_chats` (TL `Chat`, ctors chatEmpty/chat/chatForbidden/channel/channelForbidden) declares children migrated_to/admin_rights/default_banned_rights — NO access_hash. I am about to add `["access_hash","BIGINT NOT NULL"]` to tf_chats.children, which should derive `tf_chats_access_hash`.

DELIVER, each with file:line + verbatim code:

1. The WRITE PATH, end to end. Start at `src/Teleframe/Ingest/UpdateIngestor.php` (read it fully) and follow into `src/Schema/Mirror/MirrorFactWriter.php`, `MirrorFieldDecomposer.php`, `MirrorFactDecomposer.php`, `MirrorChunkDecomposer.php`, `MirrorCtorSplitter.php`. Explain precisely:
   - how a decoded payload ctor is routed to a table (`tableForCtor`?),
   - how the parent row is written,
   - how each declared scalar child becomes a separate INSERT into `{parent}_{field}`,
   - and CRITICALLY: what happens when the payload does NOT carry that field. Is the child row simply skipped (row-existence = fact-existence), or does it throw / emit a clue / write a zero row? Quote the exact guard.

2. THE MULTI-CTOR QUESTION, which is the crux. `tf_users` has ctors userEmpty/user; userEmpty has NO access_hash on the wire, and yet `tf_users_access_hash` is populated for real users. So a missing field on SOME ctors is clearly tolerated. Confirm this explicitly by pointing at the code that makes it so, and confirm the same holds for a ctor set where only SOME ctors carry the field (chatEmpty/chat/chatForbidden lack access_hash; channel/channelForbidden carry it). Quote the guard.

3. Does `channel` (TL layer 227 / the scheme in src/Schema/schema/sources/*.tl) actually carry an `access_hash` param? Prove it from the TL source: grep the .tl files for `channel` and `channelForbidden` constructor definitions and quote the parameter lines including the type of access_hash (`long`). Also report whether `chatForbidden`/`chat` carry it (expect no). Give the exact .tl file and line numbers.

4. `src/Teleframe/Mirror/Models/TfUsersAccessHash.php` — quote it fully. Is there an Eloquent MODEL for the new `tf_chats_access_hash` needed? Check how models are wired: is there a directory of generated/hand models under `src/Teleframe/Mirror/Models/` with one class per catalogued table, and is there a TEST or GENERATOR that enforces "every catalogued table has a model"? Look at `tests/Mirror/IdentityMirrorTest.php` (it mentions tf_users_access_hash at line 34) and any model-coverage test, plus `tests/Schema/ModelGeneratorTest.php`. Report exactly whether adding a catalogued child table forces a new model class, or whether models are optional. If a model IS required, name the exact file path and class name to create.

5. `tests/Store/ShippedStoreSchema.php` — quote the `capsuleFor()` method and its signature fully, and explain exactly how it builds the schema (does it glob `src/Laravel/Migrations/*.php`? does it take an explicit list?). This is what my test will use. Also quote `tests/Schema/MirrorCatalogShipsInMigrationsTest.php` and `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` headers — I need to know whether adding a catalogued child + a migration automatically satisfies them, or whether they hold a hardcoded expected-table list that I must extend.

Return a single structured markdown report answering 1-5. Be exhaustive on quoted code. Modify nothing.

I'll research this systematically. Let me start with the core files.

Key finding already: `UpdateIngestor` only handles message/update ctors — `tf_chats` goes through the mirror seam. Let me trace both.

The catalog **already** contains `["access_hash","BIGINT NOT NULL"]` in `tf_chats` children — let me verify working-tree state and continue.

Now the tests and model-coverage enforcement.

Now the two schema gates and model-coverage enforcement.

Critical: `DEEP_UNSHIPPED_CHILD_COUNT = 206` is a **pinned count** — adding a shipped child table changes it. Let me verify.

**Critical**: `modelClassFor()` throws when a table has no model. Let me check whether it's called for child rows.

`modelClassFor()` is only called for the **top-level** entry. Let me prove the child derivation empirically (read-only, no DB).

Empirically proven: **zero clues** on every non-carrying ctor. Now let me check migration-list pinning and run the suites.

**Two pinned-count gates BREAK.** Let me quote them exactly.

Third failure — and this one **is** caused by the change. Let me quote `mirrorPeerLookup`.

I have everything. Full report below.

---

# `tf_chats_access_hash` — read-only research report

**Working-tree state (already in flight, not mine):**
```
 M src/Schema/schema/mirror-catalog.json                                    (+4 lines)
?? src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php
```

---

## 0. HEADLINE ANSWERS

| Question | Answer |
|---|---|
| Does a catalogued scalar child become its own INSERT? | **Yes** — `decomposeChildren()` → `childRow()` → `MirrorFactWriter::placeRow()` |
| Is a missing field tolerated? | **Yes, silently.** Guard: `MirrorFactDecomposer.php:279-281`. **No throw, no clue, no zero row.** |
| Does `channel` carry `access_hash`? | **Yes** — `TL_telegram_v227.tl:104`, `access_hash:flags.13?long` (optional/long) |
| Is a new Eloquent model required? | **No.** Models are optional; `modelClassFor()` is only called for top-level entries. |
| Are gates green? | **NO — 3 failures.** 2 pinned migration counts + 1 real behaviour test. Details in §6. |

---

## 1. THE WRITE PATH, end to end

### 1a. There are TWO paths, and `tf_chats` is on the mirror seam, NOT `UpdateIngestor`

This is the single most important correction to the premise. `UpdateIngestor` owns **only** message ctors and `update*` ctors:

`src/Teleframe/Ingest/UpdateIngestor.php:308-330`
```php
    private function ingestImpl(array $payload, int $accountId, string $ctor): ?Model
    {
        if (in_array($ctor, self::MESSAGE_CTORS, true)) {
            return $this->writeMessage($payload, $accountId, $ctor);
        }

        if (in_array($ctor, self::UPDATE_CONTAINERS, true)) {
            return $this->writeUpdateContainer($payload, $accountId);
        }

        if (str_starts_with($ctor, 'update')) {
            return $this->writeUpdate($payload, $accountId, $ctor);
        }

        $messages = $payload['messages'] ?? null;
        if (is_array($messages) && array_is_list($messages)) {
            return $this->writeEnvelope($payload, $accountId);
        }

        $this->clue("UpdateIngestor: constructor '{$ctor}' has no curated mirror surface — nothing stored");

        return null;
    }
```

A `channel` payload falls through all four branches → hits the `clue()` at `:327` and **returns null**. `UpdateIngestor` writes no `tf_chats` row and never calls the decomposer for it.

`UpdateIngestor` *does* use `MirrorFactDecomposer` — but **only for children of messages** (`writeChildrenFromCatalog()` at `:442-474`, reached only from `writeMessage()` at `:395`). Its catalog-driven child walk is a model for the pattern, not the path `tf_chats_access_hash` travels.

### 1b. The real path for `tf_chats_access_hash` (bus / live)

```
Redis bus update
  └─ MirrorIngesterFactory::build()            src/Laravel/MirrorIngesterFactory.php:47
       └─ closure → unwrapUpdate()             :86  (strips update* wrapper → inner entity)
            └─ $catalog->tableForCtor($ctor)  :89  ← ROUTING
            └─ modelClassFor($entry->tfName)   :109 (top-level ONLY — see §4)
            └─ MirrorUpdateIngester::ingest()  :112
                 └─ ingestNestedSources()      :341 └─ $decomposer->decompose('tf_chats', $accountId, $payload)
                           src/Schema/Mirror/MirrorFactDecomposer.php:145
                           ├─ parent row built (:171-213)
                           └─ decomposeChildren() :215 → :265   ← CHILD INSERTION └─ childRow()      :317 └─ $writer->write($db, $rows)  :350
                           src/Schema/Mirror/MirrorFactWriter.php:140
                           └─ placeRow() → updateOrInsert  :399
```

**Routing — `tableForCtor`** (`src/Schema/Mirror/MirrorCatalog.php:219-222`):
```php
    public function tableForCtor(string $ctor): ?MirrorTableEntry
    {
        return isset($this->ctorIndex[$ctor]) ? $this->tables[$this->ctorIndex[$ctor]] : null;
    }
```
The index maps **all five** `tf_chats.ctors` (`chatEmpty`, `chat`, `chatForbidden`, `channel`, `channelForbidden`) to the one entry `tf_chats`. Verified against the shipped catalog — the entry is:
```json
"tf_chats": { "tl": "Chat",
  "ctors": ["chatEmpty","chat","chatForbidden","channel","channelForbidden"],
  "sources": [{"ctor":"messages.dialogs","field":"chats"}, {"ctor":"messages.dialogsSlice","field":"chats"}],
  "base": [["id","BIGINT NOT NULL"],["title","TEXT NOT NULL"],["photo","FK→ChatPhoto"],
           ["participants_count","INTEGER NOT NULL"],["date","INTEGER NOT NULL"],["version","INTEGER NOT NULL"]],
  "bools": ["creator","left","deactivated","call_active","call_not_empty","noforwards"],
  "children": [["access_hash","BIGINT NOT NULL"], ["migrated_to","FK→InputChannel"],
               ["admin_rights","FK→ChatAdminRights"], ["default_banned_rights","FK→ChatBannedRights"]] }
```
(`access_hash` is already present — first child, `BIGINT NOT NULL`.)

`MirrorCatalogShipsInMigrationsTest`'s own header confirms `tableForCtor` is the whole routing story: *"`MirrorCatalog::tableForCtor()` resolves a decoded payload ctor straight to a `tf_*` table name"*.

**Also relevant — `MirrorChunkDecomposer` (the `getDifference` path)** routes identically at `src/Schema/Mirror/MirrorChunkDecomposer.php:70-79`:
```php
        // chats: Vector<Chat|Channel> → tf_chats (chat / channel ctors).
        foreach ($chunk['chats'] ?? [] as $chat) {
            if (! is_array($chat) || ! isset($chat['_'])) {
                $clues[] = 'chats: entry without a constructor — cannot place the fact';

                continue;
            }
            $result = $this->decomposeByCtor('tf_chats', $accountId, $chat);
```

### 1c. Name derivation — your `resolveChildField` assumption is **confirmed**

`src/Schema/Mirror/MirrorTableResolver.php:214-232`:
```php
    private function resolveChildField(string $parentTf, string $fieldName, string $shape, array $parentKeyCols): ?MirrorTable
    {
        if (str_starts_with($shape, 'FK→')) {
            $targetType = substr($shape, 5);
            return $this->resolveFkTarget($parentTf, $fieldName, $targetType, $parentKeyCols);
        }
        if ($shape === '1:N child') {
            return $this->resolveVectorChild($parentTf, $fieldName, $parentKeyCols);
        }
        // Scalar child table (catalog may declare a nullable scalar as a fact).
        $childTfName = "{$parentTf}_{$fieldName}";
        $resolved = MirrorFieldDecomposer::fromShape($shape, $fieldName);
        if ($resolved === null) {
            return null;
        }
        $columns = $this->makeChildPkCols($parentKeyCols);
        $columns = array_merge($columns, $resolved);
        return $this->makeChildTable($childTfName, $parentKeyCols, $columns, parentTf: $parentTf);
    }
```

`"BIGINT NOT NULL"` → `MirrorFieldDecomposer::scalarColumn()` `:107-109` → `MirrorColumnType::BigInt`.

**Verified live against the real resolver** (read-only, no DB):
```
=== tf_chats children (resolved) ===
  tf_chats_photo                  parentTf=tf_chats  positioned=false cols=account_id,id,constructor,has_video,photo_id,stripped_thumb,dc_id
  tf_chats_access_hash            parentTf=tf_chats  positioned=false cols=account_id,id,access_hash
  tf_chats_migrated_to            parentTf=tf_chats  positioned=false cols=account_id,id,constructor,channel_id,access_hash,msg_id
  tf_chats_admin_rights           ...
  tf_chats_default_banned_rights  ...
```
`tf_chats_access_hash` = `parentTf=tf_chats`, **not positioned**, columns exactly `account_id, id, access_hash`. **No `constructor` column** — correct: a scalar child has a single (implicit) ctor set, so `$child->constructor === ''`, and `tf_chats_access_hash` is not in `BARE_DISCRIMINATOR_TABLES` (`MirrorFactDecomposer.php:119-128`). Your migration declaring only `account_id, id, access_hash` matches. ✓

Note `tf_chats_migrated_to` ALSO has a column named `access_hash` (it's `FK→InputChannel` → `inputPeerChannel.access_hash`) — a **different table**. That is the trap the migration docblock at `:29-33` names.

### 1d. Parent row write

`MirrorFactDecomposer::decompose()` `:145-216`. Key mechanics:
- `:150-155` ctor must be in `entry->ctors`, else one clue, zero rows.
- `:157` `$table = $this->resolver->resolveAll([$tfName])[0];`
- `:165-168` `account_id` set by caller; `constructor` written because `tf_chats` has 5 ctors (`count > 1`) → discriminator set.
- `:188-201` **key column** `id`: missing → clue `"keying column 'id' missing from payload — cannot place the fact"` and the key is simply absent from the row (which then fails to cover the PK downstream).
- `:203-207` bools: **wire-false on absence** — `$row[$column->name] = (int) (bool) ($payload[$field] ?? false);`
- `:209-212` plain scalar base column: `$value = $payload[$field] ?? null; if ($value !== null) { … }` — **absent non-key scalar is simply omitted from the row**, letting the DDL default/NOT NULL decide. For `channel`, `title`/`date`/`version`/`participants_count` are present; for `chatForbidden` only `id`/`title` are — so `version`, `date`, `participants_count` are omitted.
- `:215` delegates to `decomposeChildren()`.

### 1e. ⭐ THE CRITICAL GUARD — child row creation

`src/Schema/Mirror/MirrorFactDecomposer.php:265-308` (verbatim, the load-bearing part):
```php
    public function decomposeChildren(string $tfName, int $accountId, array $parentRow, array $payload, array $carriedClues = []): array
    {
        $table = $this->resolver->resolveAll([$tfName])[0];
        $rows = [['table' => $tfName, 'row' => $parentRow]];
        $clues = $carriedClues;

        foreach ($table->children as $child) {
            if ($child->parentTf !== $tfName) {
                continue; // shared catalog node (tf_message_medias, tf_chats, ...): own context, own key
            }

            $plain = (string) substr($child->tfName, strlen($tfName) + 1);
            $value = $payload[$plain] ?? null;

            if ($value === null) {
                continue; // absent fact → no row (row existence = fact existence)
            }

            if ($child->positioned) {
                // Vector children: every element becomes one positioned row.
                if (! is_array($value) || array_is_list($value) === false && ! $this->isVectorList($value)) {
                    $clues[] = "{$child->tfName}: positioned child expects a list payload for '{$plain}'";

                    continue;
                }
                $items = $this->vectorItems($value);
                foreach ($items as $position => $item) {
                    $rows[] = [
                        'table' => $child->tfName,
                        'row' => $this->childRow($child, $accountId, $parentRow, $position, $item, $clues, $payload),
                    ];
                }

                continue;
            }

            $rows[] = [
                'table' => $child->tfName,
                'row' => $this->childRow($child, $accountId, $parentRow, null, is_array($value) ? $value : [$plain => $value], $clues, $payload),
            ];
        }

        return ['rows' => $rows, 'clues' => $clues];
    }
```

**Read lines 276-281 closely — this is your answer:**
- `:276` — `$plain` is the child table name minus the parent prefix, so `access_hash`.
- `:277` — `$value = $payload[$plain] ?? null;` — reads **`access_hash` straight off the top-level payload array**. There is **no per-ctor field table**, no `tlParser` schema probe here, no ctor-parameter lookup.
- `:279-281` — **`if ($value === null) { continue; }`** — the child is skipped in total silence.
- `:303` — otherwise `[$plain => $value]`, i.e. the literal `['access_hash' => 777777777]`, is wrapped and handed to `childRow()`.

**Answer to "skip / throw / clue / zero row?": the child row is SIMPLY SKIPPED. No throw. No clue. No zero row.** It is `continue`, not a `$clues[] = …` — contrast with the very next branch at `:286`, which DOES emit a clue for a malformed vector. That asymmetry is deliberate.

`childRow()` `:317-389` then fills:
```php
        $row = ['account_id' => $accountId];
        if ($child->constructor !== '') {
            $row['constructor'] = (string) ($item['_'] ?? $child->constructor);
        } elseif (in_array($child->tfName, self::BARE_DISCRIMINATOR_TABLES, true)) {
            …
        }

        foreach ($child->columns as $column) {
            if ($column->name === 'account_id') {
                continue;
            }
            …
            if (in_array($column->name, $child->keyColumns, true)) {
                // Parent key travels into the child row — the FK that links them.
                if (array_key_exists($column->name, $parentRow)) {
                    $row[$column->name] = $parentRow[$column->name];
                } else {
                    $clues[] = "{$child->tfName}: parent key column '{$column->name}' missing from parent row — cannot link FK";
                }

                continue;
            }
            …
            if (array_key_exists($column->name, $item)) {
                $row[$column->name] = $this->castValue($item[$column->name], $column, $clues, $child->tfName, $column->name);
            }
        }
```
So `id` is copied **from the parent row** (`:365-374`), never re-read from the payload — which is why `tf_chats_access_hash.id` is guaranteed to agree with `tf_chats.id`. `access_hash` is filled at `:383-385` via `castValue()` → `:479-480` `(int) $value`.

### 1f. Physical INSERT`MirrorFactWriter::write()` `src/Schema/Mirror/MirrorFactWriter.php:140-222`, then `placeRow()` `:361-402`:
```php
        if ($uncovered !== []) {
            return "{$table}: row cannot cover its primary key (".implode(', ', $primary).')'
                .' — uncovered key columns: '.implode(', ', $uncovered)
                .' — row skipped, not stored under a fabricated key';
        }

        $db->table($table)->updateOrInsert($key, $row);
```
One `updateOrInsert` per child row — an **upsert**, so re-delivery converges. `$key` is read from the live DDL (`primaryKeyColumns()` `:411-432` via `getIndexes()`), i.e. `['account_id','id']` — matching your migration's `$table->primary(['account_id', 'id'])`.

Before the insert, `write()` `:172-180` asks the **database** which columns exist and drops + reports anything unmodelled:
```php
            if ($listing !== null) {
                foreach (array_keys($row) as $column) {
                    if (in_array($column, $listing, true)) {
                        continue;
                    }
                    unset($row[$column]);
                    $unmappedClues[] = "{$table}: column '{$column}' is not in the shipped DDL — field not modelled, skipped";
                }
            }
```
And `:204-215` degrades FK / NOT NULL / unknown-column into clue strings while **every other violation rethrows** (`:213 throw $e;`). ⚠️ A `NOT NULL` failure on `access_hash` would be caught as a clue (`:208-209`) — not a crash — so a mis-typed column degrades quietly rather than loudly.

### 1g. `MirrorCtorSplitter` — irrelevant here, and you should know why

`src/Schema/Mirror/MirrorCtorSplitter.php:18-20` is hardcoded to **one** split:
```php
    private const MESSAGE_TYPE = 'Message';
    private const SPLIT_CTOR = 'messageService';
    private const TARGET = 'tf_messages_service';
```
It only touches `tf_messages`; `apply()` early-returns at `:28-30` if `tf_messages` is absent. **`tf_chats` is never split** — all five ctors share one parent row, which is precisely why the flag-gated `access_hash` needs a child table.

---

## 2. THE MULTI-CTOR QUESTION — confirmed empirically

### The tolerance mechanism, named

There is exactly **one** mechanism, and it is `:279-281` above. It is keyed on **payload field presence**, never on ctor identity. `decomposeChildren()` never consults `$payload['_']` to decide whether `access_hash` is legal — it cannot, and must not, because the ctor is a *union member* whose param list varies by flags (`flags.13?long` is optional).

Three independent facts make this safe:
1. `MirrorFactDecomposer::decompose()` `:150` gates on ctor membership **only for the parent**:
   ```php
        if (! in_array($ctor, $entry->ctors, true)) {
            return [
                'rows' => [],
                'clues' => ["{$tfName}: constructor '{$ctor}' is not in catalog ctors — cannot place the fact"],
            ];
        }
   ```
2. `childRow()` `:337` reads `$parentPayload['_']` **only** for the bare-discriminator fallback, and `tf_chats_access_hash` is not on that list.
3. `MirrorFactWriter` never sees a row for a skipped child, so nothing downstream can object.

### Empirical proof (read-only, real resolver + real catalog + real scheme)

```
--- channel (flags.13 SET, carries access_hash)
    ROW tf_chats_access_hash {"account_id":7,"id":-1001234567890,"access_hash":777777777}
    tf_chats_access_hash rows: 1  | clues: none
--- channel (flags.13 NOT set, NO access_hash)
    tf_chats_access_hash rows: 0  | clues: none
--- chatForbidden (no access_hash at all)
    tf_chats_access_hash rows: 0  | clues: none
--- chat (no access_hash)
    tf_chats_access_hash rows: 0  | clues: none
--- chatEmpty (no access_hash)
    tf_chats_access_hash rows: 0  | clues: none

=== tf_users_access_hash control ===
  user       -> 1 row(s), clues=0
  userEmpty  -> 0 row(s), clues=0
```

**All three claims confirmed:**
- ✅ `channel` with `flags.13` set → **exactly one** correctly-keyed row, **zero clues**.
- ✅ `channel` with `flags.13` clear → **zero rows, zero clues** (silent).
- ✅ `chatEmpty` / `chat` / `chatForbidden` → **zero rows, zero clues**.
- ✅ `userEmpty` → zero rows, while `user` gets one — the exact asymmetry you cited, reproduced.

`tf_users_access_hash` and `tf_chats_access_hash` are **structurally identical**: same `["access_hash","BIGINT NOT NULL"]` child pair on a multi-ctor parent (`User` = 2 ctors, `Chat` = 5 ctors), same resolver branch, same guard. Nothing about `channel` is a special case.

**Second-order answer:** there is also **no NOT NULL problem on the child table**. `BIGINT NOT NULL` is a *catalog shape string* describing the *column*, not the presence of the *fact*. The row simply doesn't exist when the fact doesn't. This is the "row existence = fact existence" invariant, stated at `MirrorFactDecomposer.php:257`, in `UpdateIngestor.php:419-420`, and in `MirrorIngesterFactory.php:338`.

---

## 3. Does `channel` carry `access_hash` in layer 227? — **YES**

File: **`schema/sources/TL_telegram_v227.tl`** (package root — *not* `src/Schema/schema/sources/`, which holds only api/mtproto/botapi sources; `UpdateIngestor::schemePath()` `:514-517` says so explicitly).

### `:104` — `channel#1c32b11c` — carries it, **flag-gated**
```
channel#1c32b11c flags:# creator:flags.0?true left:flags.2?true broadcast:flags.5?true verified:flags.7?true megagroup:flags.8?true restricted:flags.9?true signatures:flags.11?true min:flags.12?true scam:flags.19?true has_link:flags.20?true has_geo:flags.21?true slowmode_enabled:flags.22?true call_active:flags.23?true call_not_empty:flags.24?true fake:flags.25?true gigagroup:flags.26?true noforwards:flags.27?true join_to_send:flags.28?true join_request:flags.29?true forum:flags.30?true flags2:# … flags2.16?true monoforum:flags.17?true forum_tabs:flags2.19?true id:long access_hash:flags.13?long title:string username:flags.6?string photo:ChatPhoto date:int restriction_reason:flags.9?Vector<RestrictionReason> admin_rights:flags.14?ChatAdminRights banned_rights:flags.15?ChatBannedRights default_banned_rights:flags.18?ChatBannedRights participants_count:flags.17?int usernames:flags2.0?Vector<Username> stories_max_id:flags2.4?RecentStory color:flags2.7?PeerColor profile_color:flags2.8?PeerColor emoji_status:flags2.9?EmojiStatus level:flags2.10?int subscription_until_date:flags2.11?int bot_verification_icon:flags2.13?long send_paid_messages_stars:flags2.14?long linked_monoforum_id:flags2.18?long = Chat;
```
> **`access_hash:flags.13?long`** — type **`long`**, conditional on **`flags.13`**.

⚠️ **`flags.13` is not set by any `true`-flag above** — the flag list runs 0-12 then `flags2:`. `flags.13` is set by *Telegram at runtime*, which is exactly why the field is **optional on the wire** and why the guard must be presence-based. A `channel` arrives **without** `access_hash` whenever Telegram does not supply one.

### `:105` — `channelForbidden#17d493d5` — carries it, **UNCONDITIONAL**
```
channelForbidden#17d493d5 flags:# broadcast:flags.5?true megagroup:flags.8?true monoforum:flags.10?true id:long access_hash:long title:string until_date:flags.16?int = Chat;
```
> **`access_hash:long`** — type **`long`**, **no flag**, always present.

### `:101-103` — the three that do **NOT** carry it
```
:101  chatEmpty#29562865 id:long = Chat;
:102  chat#41cbf256 flags:# creator:flags.0?true left:flags.2?true deactivated:flags.5?true call_active:flags.23?true call_not_empty:flags.24?true noforwards:flags.25?true id:long title:string photo:ChatPhoto participants_count:int date:int version:int migrated_to:flags.6?InputChannel admin_rights:flags.14?ChatAdminRights default_banned_rights:flags.18?ChatBannedRights = Chat;
:103  chatForbidden#6592a1a7 id:long title:string = Chat;
```
**No `access_hash` on any of them.** Confirmed as you expected.

### Type check`long` is 64-bit **signed** in TL. `MirrorFieldDecomposer::scalarShape()` `:121` maps it:
```php
            'long' => 'BIGINT NOT NULL',
```
Your migration uses `$table->bigInteger('access_hash');` — **signed**. ✓ Matches. Its docblock `:44-49` documents the empirical basis (50% of decoded TL `long`s come out negative under `unpack('P')`).

**For reference — the `User` twin, `TL_telegram_v227.tl:89`:**
> `… self:flags.10?true … id:long access_hash:flags.0?long first_name:flags.1?string …`

Same shape: `flags.0?long`, flag-gated. `userEmpty#7be77b8c id:long = User;` has none. Symmetry confirmed at the schema level.

---

## 4. Models — **a new model is NOT required**

### `TfUsersAccessHash.php` — full quote
`src/Teleframe/Mirror/Models/TfUsersAccessHash.php:1-49`
```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Mirror\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountScoped;
use MeRezaRezaei\Teleframe\Schema\Eloquent\TfChildModel;

/**
 * tf_users_access_hash — 1:1 fact of TfUser (user.access_hash, flags.0?long).
 *
 * @property int $account_id
 * @property int $id
 * @property int $access_hash
 */
final class TfUsersAccessHash extends TfChildModel
{
    use AccountScoped;

    protected $table = 'tf_users_access_hash';

    protected $primaryKey = 'id';

    protected $guarded = [];

    protected $casts = [
        'account_id' => 'integer',
        'id' => 'integer',
        'access_hash' => 'integer',
    ];

    /**
     * @return array<string, int>
     */
    public function childKey(): array
    {
        return [
            'account_id' => (int) $this->account_id,
            'id' => (int) $this->id,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(TfUser::class, 'id', 'id');
    }
}
```

### Is a model *required*? — **NO. Four independent proofs.**

**(a) `modelClassFor()` is only called for the TOP-LEVEL entry.**
`src/Laravel/MirrorIngesterFactory.php:89-109`:
```php
                $entry = $ctor === '' ? null : $catalog->tableForCtor($ctor);
                …
                if ($entry === null) {
                    return; // no mirror table for this constructor — nothing to store
                }

                $modelClass = self::modelClassFor($entry->tfName);
```
`$entry->tfName` is `tf_chats` — `TfChat` exists. Child rows never reach `modelClassFor()`; they go straight to `MirrorFactWriter::write()`, which uses `DB::table()` exclusively. The throwing branch:
```php
        return self::$modelIndex[$tfName] ?? throw new \RuntimeException("No curated mirror model for table {$tfName} (curated dial regression).");
```
`src/Laravel/MirrorIngesterFactory.php:380` — unreachable for children.

**(b) The index is built by globbing the models dir** — so an absent class is simply absent, never asserted:
```php
            $dir = dirname(__DIR__, 1).'/Teleframe/Mirror/Models';
            foreach (glob($dir.'/*.php') ?: [] as $file) {
```
(`:367-368`)

**(c) No model-coverage test exists.** I searched exhaustively — `glob`/`scandir`/`RecursiveDirectoryIterator` across `tests/Mirror/` and `tests/Schema/` returns **only** migration globs (`BareDiscriminatorColumnTest.php:500`, `MediaMirrorTest.php:78`, `MiscMirrorTest.php:85`, `MirrorCatalogShipsInMigrationsTest.php:315,395`, `MirrorResolverKeyMatchesShippedDdlTest.php:663`, `MySqlDialPortabilityTest.php:103,180`) plus **temp-dir cleanup** helpers (`MediaMirrorTest.php:399`, `MiscMirrorTest.php:377`). **Nothing enumerates `Mirror/Models/` against the catalog.**

**(d) The generator does NOT produce mirror models.** `ModelGenerator.php:95` emits `Tl`-prefixed classes into `src/Schema/Generated/Models/`:
```php
                'final class ' . $class . ' extends TlAnchorModel',
```
and `tests/Schema/RegenerationGoldenTest.php:132` **actively asserts** the mirror subtree is never generated:
```php
        self::assertDirectoryDoesNotExist(self::PACKAGE_ROOT.'/src/Schema/Generated/Models/Mirror');
```
`tests/Schema/ModelGeneratorTest.php` therefore has **no bearing** on `tf_chats_access_hash`. The 254 classes in `src/Teleframe/Mirror/Models/` are **hand-authored**.

### What `IdentityMirrorTest.php` actually does

`tests/Mirror/IdentityMirrorTest.php:31` declares `IDENTITY_TABLES` — a **hardcoded literal list**, `tf_users_access_hash` at **line 34** exactly as you said, and the chats block:
```php
        // chats (parent + 4 children)
        'tf_chats',
        'tf_chats_photo',
        'tf_chats_migrated_to',
        'tf_chats_admin_rights',
        'tf_chats_default_banned_rights',
```
Consumed at `:102-114`:
```php
    public function test_identity_mirror_schema_is_nf5_clean(): void
    {
        self::assertCount(51, self::IDENTITY_TABLES);

        foreach (self::IDENTITY_TABLES as $tableName) {
            self::assertTrue(Schema::hasTable($tableName), "{$tableName} missing");
            foreach (Schema::getColumns($tableName) as $col) {
                $type = strtolower((string) $col['type']);
                self::assertStringNotContainsString('json', $type, "{$tableName}.{$col['name']} must not be json");
                self::assertStringNotContainsString('blob', $type, "{$tableName}.{$col['name']} must not be blob");
                self::assertFalse((bool) $col['nullable'], "{$tableName}.{$col['name']} must be NOT NULL");
            }
        }
    }
```
**Two hardcoded numbers: the list itself, and `assertCount(51, …)`.** If you add `'tf_chats_access_hash'` you **must** bump to52. It is a *whitelist*, not a completeness check — omitting the new table leaves the test green.

### Verdict for §4

> **Models are OPTIONAL. Adding a catalogued child table forces NO new model class.**
>
> If you *want* one for API ergonomics (idiom parity with `TfUser::accessHash()` at `src/Teleframe/Mirror/Models/TfUser.php:112`), the exact artefacts are:
> - **File:** `src/Teleframe/Mirror/Models/TfChatsAccessHash.php`
> - **Class:** `MeRezaRezaei\Teleframe\Mirror\Models\TfChatsAccessHash` — `final`, `extends TfChildModel`, `use AccountScoped;`, `$table = 'tf_chats_access_hash'`, `$primaryKey = 'id'`, `$guarded = []`, casts for `account_id`/`id`/`access_hash` → `integer`, `childKey()`, `belongsTo(TfChat::class, 'id', 'id')`.
> - Optional relation on `TfChat`:
>   ```php
>   public function accessHash(): HasOne
>   {
>       return $this->hasOne(TfChatsAccessHash::class, 'id', 'id');
>   }
> ```
>   (mirroring `TfChat.php:68-86`'s four `hasOne`s)
>
> Not required — and nothing will fail if you skip it. Also note `bin/standalone-smoke.php` passes **EXIT=0** today without it.

---

## 5. `tests/Store/ShippedStoreSchema.php` — and the two Schema gates

### `capsuleFor()` — full quote
`tests/Store/ShippedStoreSchema.php:88-131`
```php
    public static function capsuleFor(string ...$migrations): Capsule
    {
        if ($migrations === []) {
            throw new RuntimeException('capsuleFor() needs at least one migration file');
        }

        $capsule = new Capsule;
        $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        $app = new Container;
        $app->instance('db', $capsule->getDatabaseManager());
        $app->instance('db.schema', $capsule->getConnection()->getSchemaBuilder());

        Container::setInstance($app);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();

        foreach ($migrations as $path) {
            if (! is_file($path)) {
                throw new RuntimeException("shipped migration not found at {$path}");
            }

            try {
                $migration = require $path;
            } catch (TelegramException $e) {
                throw new RuntimeException("migration {$path} failed to load", 0, $e);
            }

            if (! is_object($migration) || ! method_exists($migration, 'up')) {
                throw new RuntimeException("migration {$path} did not return a migration object");
            }

            $migration->up();
        }

        return $capsule;
    }
```

**Signature:** `public static function capsuleFor(string ...$migrations): Capsule` — **variadic**, absolute paths, applied in argument order.

**How it builds the schema — answers both your sub-questions:**
- ❌ It does **NOT** glob `src/Laravel/Migrations/*.php`.
- ✅ It takes an **explicit list of migration FILE PATHS** and **`require`s + `->up()`s** each one.
- The whole class docblock (`:14-45`) states the rationale: *"a test that re-types the migration's columns is a SECOND copy of the DDL, and a second copy silently drifts… The cure is structural, not editorial."*
- `capsule()` `:68-71` is just `return self::capsuleFor(self::MIGRATION);` with `MIGRATION = __DIR__.'/../../src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php'`.
- FK enforcement is left **OFF** (sqlite default) — `:62-66`.
- Companion: `restoreFacadeApplication(?Container $container): void` `:141-146`.

**For your test:** `ShippedStoreSchema::capsuleFor(dirname(__DIR__, 2).'/src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php')` — or pass both your new migration and `2026_09_14_200002_create_tf_chats_tables.php` if you need the parent.

### `MirrorCatalogShipsInMigrationsTest.php` — header

`tests/Schema/MirrorCatalogShipsInMigrationsTest.php:14-29`
```php
/**
 * Cycle 31 gate: the mirror catalog and the shipped migration set must agree
 * on table NAMES.
 *
 * `src/Schema/schema/mirror-catalog.json` is the curated, hand-owned source
 * of truth for what a TL constructor persists into: `MirrorCatalog::tableForCtor()`
 * resolves a decoded payload ctor straight to a `tf_*` table name, and
 * `MirrorTableResolver` then resolves that name to a DDL graph. Nothing on
 * that path checks that the resolved table is ever CREATED.
 *
 * The failure this catches: a clean `php artisan migrate` returns green, and
 * the first live update carrying a Reaction / ForumTopic / StoryItem /
 * Wallpaper / MessageEntity / MessageMedia / MessageAction / DialogFilter /
 * SavedReactionTag row dies at runtime with a no-such-table error on a host
 * that was told the install succeeded. No migrate-time signal, no startup
 * signal — only the first write.
 *
 * Before this test the catalog declared 36 top-level tables and only 27 had
 * a `Schema::create` anywhere in the shipped set; the nine missing ones were
 * only discoverable by reading both files by hand.
 */
final class MirrorCatalogShipsInMigrationsTest extends TestCase
```
`:37-40` `GAP_TABLES` is a **closed historical list of 9** — *not* a live expected-table list. `:68-70`:
```php
    private const DEEP_UNSHIPPED_CHILD_COUNT = 206;
```

### `MirrorResolverKeyMatchesShippedDdlTest.php` — header

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:18-35`
```php
/**
 * Cycle 31 gate: the key MirrorTableResolver writes must be the key the
 * shipped DDL declares.
 *
 * `MirrorCatalogShipsInMigrationsTest` (added 2026-09-29, commit 380aff82)
 * asserts the catalog and the shipped set agree on table NAMES. Names are not
 * enough: `MirrorIngesterFactory` resolves a decoded constructor to a table,
 * `MirrorFactDecomposer` fills that table's `keyColumns` from the payload, and
 * `MirrorFactWriter` inserts the row. If the resolved key is not the shipped
 * PRIMARY KEY the row cannot place — and nothing in the suite compared the
 * two, so the divergence was invisible.
 *
 * The finding that motivated this test named four tables. Ground truth, read
 * from the resolver, the shipped `Schema::create` blocks and the models, is
 * that only ONE of the four was a key-NAMING divergence. The other three are
 * worse and are not fixable by declaring a key — see
 * `test_three_tables_ship_a_designer_key_the_payload_never_carries`, which
 * pins them as a named, asserted, still-open class rather than a green suite
 * bought by widening scope.
 */
final class MirrorResolverKeyMatchesShippedDdlTest extends TestCase
```
`:63-65` `CONTEXT_KEY_TABLES = ['tf_channel_participants']` — a **narrow allow-list**, not an expected set.

### ✅ DO these two auto-satisfy?

**Both pass, verified:**
```
$ php vendor/bin/phpunit --no-coverage \
 tests/Schema/MirrorCatalogShipsInMigrationsTest.php \
    tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php
OK (11 tests, 37 assertions)
```

Why:
- **Names** — both read the catalog and the shipped set **dynamically** (`MirrorCatalogShipsInMigrationsTest.php:315` globs `SHIP_DIR`, resolver walks the real catalog). No hardcoded table list. Your migration creates the exact derived name → satisfied automatically.
- **Keys** — `tf_chats_access_hash`'s resolver-derived PK is `['account_id','id']` (`makeChildPkCols($parentKeyCols)` off `tf_chats`'s `id` base column) and your migration declares `$table->primary(['account_id','id'])` → matched automatically.
- **`DEEP_UNSHIPPED_CHILD_COUNT = 206`** — counts **UNSHIPPED depth-2+** children. `tf_chats_access_hash` is depth-1 **and** shipped, so it was never in that set. **No change required.** Confirmed green.

> ⚠️ These two gates are **not** where your problem is. See §6.

---

## 6. 🔴 THE ACTUAL BLOCKERS — 3 failures, 2 of them yours

### 6a. `MySqlDialPortabilityTest` — pinned count 32 → must become 33

`tests/Schema/MySqlDialPortabilityTest.php:99-108`
```php
    private const CURATED_DIAL_COUNT = 32;

    public function test_curated_dial_count_is_pinned(): void
    {
        $files = glob(self::MIGRATION_DIR.'/*.php') ?: [];
        self::assertCount(
            self::CURATED_DIAL_COUNT,
            $files,
            'curated dial count drifted from '.self::CURATED_DIAL_COUNT.' files',
        );
    }
```
Failure: `curated dial count drifted from 32 files / Failed asserting that actual size 33 matches expected size 32.`

The file's own comment block `:75-98` is a **ratchet ledger** documenting every prior raise (28→29→30→31→32) and explicitly invites the next one. You must add a `32 -> 33` entry naming `2026_09_29_000400_create_tf_chats_access_hash_table.php`, and confirm the four listed anti-patterns don't apply — they don't: no TEXT column, `account_id` is `unsignedBigInteger`, no `->foreign()`, indexed columns are integer.

### 6b. `ShipDialGoldenTest` — bound 32 → must become 33

`tests/Schema/ShipDialGoldenTest.php:88`
```php
        self::assertLessThanOrEqual(32, $files, 'curated dial must stay under 33 migrations total');
```
Failure: `curated dial must stay under 33 migrations total / Failed asserting that 33 is equal to 32 or is less than 32.`

Its header block is the **same ratchet ledger**, and `:81-83` states the rule:
> *"The bound is a ratchet against unbounded migration growth, not a freeze — a new durable truth table legitimately moves it, and the value must be raised WITH the migration, never by dropping it."*

`MySqlDialPortabilityTest.php:60-62` calls this "Two pins guarding one number is the correct redundancy". **Both must move together.**

### 6c. 🔴 `BackfillCommandTest` — a REAL behaviour regression from the change

`tests/Console/BackfillCommandTest.php:348-362`
```php
    public function test_a_numeric_peer_is_resolved_from_the_shipped_mirror_hash_before_the_wire(): void
    {
        DB::table('tf_channels')->insert([
            'account_id' => 7, 'id' => -1001234567890, 'constructor' => 'channel', 'access_hash' => 998877665544332211,
        ]);
        …
        $this->artisan('teleframe:backfill', ['--account' => 7, '--peer' => ['-1001234567890'], '--budget' => 10])
            ->assertExitCode(0);
```
Failure: `Expected status code 0 but received 1` → the run now emits `peer_without_access_hash`.

**Cause — and this is the change working as designed.** `BackfillCommand::mirrorPeerLookup()` `src/Laravel/Console/BackfillCommand.php:381-402` was retargeted from `tf_channels` to the new table:
```php
            if ($peerId < 0) {
                // `tf_chats_access_hash`, NOT `tf_channels`. A negative peer id
                // is a channel, and the catalog routes the `channel` /
                // `channelForbidden` constructors to `tf_chats`
                // (mirror-catalog.json: `tf_chats.ctors`) — there is no
                // `tf_channels` entry in the catalog at all, and nothing in
                // `src/` writes it, so reading it could only ever find a row
                // nobody puts there. `access_hash` is a flag-gated union fact:
                // `chatEmpty` / `chat` / `chatForbidden` do not carry it on the
                // wire, only `channel` / `channelForbidden` do, so it lives as
                // its own 1:1 child table — exactly as `tf_users_access_hash`
                // mirrors `user.access_hash` …
                $row = $db->table('tf_chats_access_hash')
                    ->where('account_id', $accountId)
                    ->where('id', $peerId)
                    ->first(['id', 'access_hash']);

                $hash = $row === null ? null : self::usableHash($row->access_hash ?? null);

                return $hash === null
                    ? null
                    : ['_' => 'inputPeerChannel', 'channel_id' => $peerId, 'access_hash' => $hash];
            }
```
The test seeds the hash into `tf_channels` — a table the comment explicitly calls *a leftover nothing writes*. **The test fixture must be retargeted to `tf_chats_access_hash`.**

Three sibling fixtures also write `tf_channels` and are worth auditing:
- `tests/Console/BackfillCommandTest.php:442` (`test_a_hash_known_only_to_another_account_is_still_refused`) — passes (expects refusal), but for the **wrong reason now**; worth seeding `tf_chats_access_hash` so it still tests cross-account scoping rather than "table is empty".
- `tests/Mirror/RelationIntegrityTest.php:359`
- `tests/Laravel/TgViewTest.php:378`

### 6d. Full suite status I measured

| Suite | Result |
|---|---|
| `tests/Mirror/` | ✅ **OK (77 tests, 4358 assertions)** |
| `tests/Schema/` | ❌ **2 failures** (§6a, §6b) |
| `tests/Ingest/ + tests/Console/` | ❌ **1 failure** (§6c), 1 skipped |
| `php bin/standalone-smoke.php` | ✅ **EXIT=0** |

---

## 7. Consolidated checklist

**Already correct — do not touch:**
- ✅ `mirror-catalog.json` — `["access_hash","BIGINT NOT NULL"]` present on `tf_chats`
- ✅ `2026_09_29_000400_create_tf_chats_access_hash_table.php` — name, PK `(account_id,id)`, signed `bigInteger`
- ✅ `BackfillCommand::mirrorPeerLookup()` — already reads `tf_chats_access_hash`
- ✅ `MirrorCatalogShipsInMigrationsTest` / `MirrorResolverKeyMatchesShippedDdlTest` — auto-satisfied
- ✅ `DEEP_UNSHIPPED_CHILD_COUNT = 206` — unaffected
- ✅ Write path — verified working for `channel` with `flags.13`, silent for all other ctors

**Required:**
1. `tests/Schema/MySqlDialPortabilityTest.php:99` — `CURATED_DIAL_COUNT` `32 → 33` + ratchet comment entry
2. `tests/Schema/ShipDialGoldenTest.php:88` — `assertLessThanOrEqual(32, …)` → `33`
3. `tests/Console/BackfillCommandTest.php:349` — seed `tf_chats_access_hash` instead of (or in addition to) `tf_channels`; audit `:442`, plus `tests/Mirror/RelationIntegrityTest.php:359` and `tests/Laravel/TgViewTest.php:378`

**Optional:**
4. `src/Teleframe/Mirror/Models/TfChatsAccessHash.php` + `TfChat::accessHash()` — **NOT required**, nothing enforces it
5. `tests/Mirror/IdentityMirrorTest.php:58` — add `'tf_chats_access_hash'` and bump `assertCount(51, …)` at `:105` → 52. Whitelist, not a completeness check; omission stays green.

**Do NOT touch:** `MirrorFactDecomposer.php:279-281` (the guard is correct), `BARE_DISCRIMINATOR_TABLES` (your table has no `constructor` column and needs no entry), `MirrorCtorSplitter` (messages-only), `DEEP_UNSHIPPED_CHILD_COUNT`.

**Modified nothing. All commands time-bounded; no live gates; no `.env`; no Telegram.**
