READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Any scratch work in /tmp only. Do not touch the database. Do not print .env contents. No live Telegram, no live gates.

Child level L3 (depth 3). You owe ONE narrow thing: an exhaustive enumeration of the ECHO/DATA MODELS that map to the mirror's `tf_*` tables, and a verdict on whether each model's declared primary key / keyType / casts / table name MATCHES the shipped DDL. You must NOT audit the FK graph itself (another lane owns that), must NOT audit primary-key DESIGN defects, and must NOT audit schema catalog coverage. Do not re-plan. Do not spawn subagents.

CONTEXT: this repo mirrors Telegram's data model into `tf_*` tables. Laravel migrations live in src/Laravel/Migrations/ (33 shipped files). Eloquent models live under src/Laravel/Models/ but ALSO very likely elsewhere — search the WHOLE src/ tree and tests/ for classes extending Illuminate\Database\Eloquent\Model. Note src/Laravel/Models/ only contains TfAccount.php and UpdateRoutingRule.php, so the mirror models may be generated into src/Schema/Generated/ or src/Teleframe/ or elsewhere. FIND THEM ALL. There is also a test tests/Store/StoreModelPrimaryKeyTest.php — read it, it may already assert part of this; if it does, note it and do NOT duplicate it.

WHAT TO DO:
1. Find every class extending `Illuminate\Database\Eloquent\Model` (or using the Model base) in the repo. List them with path. Use grep with a timeout, e.g. `timeout -k 5 20 grep -rn "extends Model" src/ tests/` and also search for `protected $table`, `protected $primaryKey`, `$keyType`, `public $incrementing`.
2. For each model that maps to a `tf_*` (or other mirror) table, extract and quote with file:line: the declared `$table`, `$primaryKey`, `$keyType`, `$incrementing`, and `casts()`.
3. Read the corresponding SHIPPED migration DDL (src/Laravel/Migrations/*.php) and record the table's ACTUAL primary key columns and the actual types of the key columns and of every cast column.
4. VERDICT per model: MATCH or MISMATCH. A mismatch to report loudly: a model declaring a different primary key than the migration; a `$keyType = 'int'` on a table whose key is a 64-bit column (or the reverse); a cast to `int`/`string` on a column that is `bigInteger`/`text`; a `$table` naming a table that no migration creates; a model for a table that has no migration at all.
5. Also check the reverse direction: is there a `tf_*` table with NO model, or a model with no table? Report the list.

PROVING A MISMATCH: if you find one, demonstrate it. You may write a scratch PHP script in /tmp (never in the repo) that uses tests/Store/ShippedStoreSchema.php `capsuleFor('/abs/path/to/migration.php')` to build the real DDL on in-memory sqlite and then reflects the schema, comparing against the model's declarations. Run it with `timeout -k 5 60 php /tmp/yourprobe.php`. Note: ShippedStoreSchema is autoloaded via composer's autoload-dev (namespace MeRezaRezaei\Teleframe\Tests\Store) — require the repo's vendor/autoload.php first. If bootstrapping proves too fiddly, a careful manual comparison quoted side-by-side with file:line is acceptable, but SAY WHICH you did.

RULES: mark EVERY claim MEASURED or INFERRED. Do not pad — a clean negative ("every model matches its DDL") is a valid and valuable result.

RETURN:
1. The full model inventory (path -> table -> declares -> DDL says -> MATCH/MISMATCH).
2. Every MISMATCH, quoted at file:line on both sides, with the specific consequence at runtime (what query breaks or silently misbehaves) and the blast radius.
3. Tables with no model / models with no table.
4. A one-line overall verdict.

I'll start by enumerating every Eloquent model in the repo.

Large inventory. Let me examine the base classes and count the model families.

Now I'll build a probe that reflects the real DDL and introspects every model.

Now let me investigate each finding class. First the primary-key findings.

Let me verify the `keyType` question empirically against the real Laravel source and the shipped DDL.

Now let me prove the runtime consequence of the primary-key and missing-table findings, and measure blast radius.

Now let me measure blast radius and finish the reverse-direction checks.

The sqlite reflection can't distinguish `integer` from `bigInteger`. Let me parse the migration source for true column types.

The parser missed columns added via shared helper methods. Let me inline those.

Repo untouched (those two dirty files predate my run; I wrote nothing). Report below.

---

# ECHO/DATA MODEL ↔ SHIPPED DDL AUDIT

**Method: MEASURED.** All DDL facts were produced by **executing** all 33 shipped migrations on in-memory sqlite via `ShippedStoreSchema::capsuleFor(...)`, then reflecting with `PRAGMA table_info` / `index_list`. Where sqlite collapses types (`integer` vs `bigInteger`), I additionally parsed the **migration source** (including shared `Blueprint` helper methods, inlined). Mismatch claims were then **proven by executing** the failing Eloquent path. Scratch: `/tmp/tf_model_probe.php`, `/tmp/tf_keytype_probe.php`, `/tmp/tf_pk_probe.php`, `/tmp/tf_ddlsrc_probe.php`, `/tmp/tf_census.php`, `/tmp/tf_keyshapes.php`.

## 1. Inventory — 275 models in `src/` (278 incl. 3 test stubs)

`src/Laravel/Models/` holds only 2 of them. The mirror models are in **`src/Teleframe/Mirror/Models/` (254 files)** and **`src/Schema/Generated/Models/` (12 files)**.

| Family | Base | Count | Declares | Verdict |
|---|---|---|---|---|
| `src/Teleframe/Mirror/Models/*` (TfMirrorModel/TfChildModel) | `TfMirrorModel` | 213 | `$primaryKey='id'` (182), `'account_id'` (56-shape), `'link'`(3), `'bot_id'`(3), `'reaction_id'`(1), `'saved_reaction_tag_id'`(2); `keyType` matches DDL; `incrementing=false` | **MATCH** except the 42 `keyType` items below |
| `src/Teleframe/Mirror/Models/*` (MirrorChildModel) | `MirrorChildModel` | 41 | `$primaryKey='account_id'`, `keyType=int`, `incrementing=false` — matches `account_id` DDL type (INTEGER) | **MATCH** |
| `src/Schema/Generated/Models/Tl*` | `TlAnchorModel` | 12 | no `$primaryKey` → Eloquent default `id` | **3 MISMATCH + 1 no-table** (below); other 8 **MATCH** |
| `src/Teleframe/Store/Index/Models/TfStore*` | — | 4 | `$primaryKey='account_id'`, `incrementing=false`; `TfStoreBackupRun` `id`/`incrementing=true`/`AUTOINCREMENT` | **MATCH** (overlaps existing test — see §3) |
| `src/Laravel/Models/{TfAccount,UpdateRoutingRule}` | `Model` | 2 | `TfAccount`: `id`, int, `incrementing=false`, DDL `unsignedBigInteger('id')->primary()` ✅. `UpdateRoutingRule`: `id`, int, `incrementing=true`, DDL `$table->id()` ✅ | **MATCH** |
| `src/Teleframe/Vault/{TelegramAccount,TelegramApp}` | `Model` | 2 | `id`, int, `incrementing=true`, `$table->id()` ✅ | **MATCH** |
| `src/Teleframe/Identity/TlUserBinding` | `Model` | 1 | `id`, int, `incrementing=true`, `$table->id()` ✅ | **MATCH** |
| `tests/Identity/Support/Test{Plain,Contactable,App}User` | `Model` | 3 | `$table='users'` (host app table, no migration in this repo) | **OUT OF SCOPE** |

**Casts: 1 453 cast declarations, 1 439 cross-checked against migration source → 0 mismatches.** Zero cast columns missing from the DDL; zero `int` casts on `text`/`string`/`binary`/`json`; every `array`/`json` cast lands on `text`; every `bool` on `tinyint(1)`; every `float` on `double`. **Zero `$incrementing` mismatches** in either direction. Only the 8 glue columns my parser couldn't see were hand-verified: `$table->id()` (6×) and `$table->timestamp(...)->nullable()` (2×) — both match their `int`/`datetime` casts.

## 2. MISMATCHES

### A. `TlDialog` / `TlUpdate` / `TlChannelParticipant` — declared `$primaryKey` names a column that does not exist

Root cause: `TlAnchorModel` sets `incrementing` and `keyType` but **never sets `$primaryKey`**, so all 12 generated models inherit Eloquent's default `id`. Nine happen to have an `id` column; three do not.

| model | declaration | shipped DDL |
|---|---|---|
| `src/Schema/Generated/Models/TlDialog.php:18` | `protected $table = 'tf_dialogs'`; `$primaryKey` unset → `id` | `src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php:51` → `$table->primary(['account_id','peer_type','peer_id'])`, **no `id` column** |
| `src/Schema/Generated/Models/TlUpdate.php:18` | `$table = 'tf_updates'`; `$primaryKey` → `id` | `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:40` → `$table->primary(['account_id','seq','position'])`, **no `id`** |
| `src/Schema/Generated/Models/TlChannelParticipant.php:18` | `$table = 'tf_channel_participants'`; `$primaryKey` → `id` | `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:72` → `$table->primary(['account_id','channel_id','user_id'])`, **no `id`** |

**MEASURED consequence** — every key-based query throws, it does not silently degrade:
```
TlDialog   find(5)  → QueryException: SQLSTATE[HY000]: no such column: tf_dialogs.id
                   SQL: select * from "tf_dialogs" where "tf_dialogs"."id" = ?
TlUpdate   find(5)  → no such column: tf_updates.id
TlChannelParticipant find(5) → no such column: tf_channel_participants.id
```
Also breaks `findOrFail()`, `findOrNew()`, `Model::resolveRouteBinding()`, relationship `belongsTo`/`hasMany` inverse matching (which routes through `getKeyName()`), and `save()`/`delete()` on a loaded row (`setKeysForSaveQuery` → `where "id" = ?`).

**Blast radius: effectively ZERO in production.** MEASURED — each of the three is referenced *only* by its own generated factory (`src/Schema/Generated/Factories/TlDialogFactory.php:15`, `TlUpdateFactory.php:15`, `TlChannelParticipantFactory.php:15`), and none of those factories is referenced anywhere in `src/`, `tests/`, or `bin/`. The code paths that actually run use the hand-authored siblings `TfDialog` (11 refs), `TfUpdate` (16 refs), `TfChannelParticipant` (3 refs), which all declare a `$primaryKey` present in the DDL. So this is a **landmine, not an outage**: `TlDialog::query()` used bare works fine (no key referenced), but the first `->find()`/`findOrFail()`/relation touch detonates.

### B. `TlStory` — `$table` names a table no migration creates

```
src/Schema/Generated/Models/TlStory.php:18   protected $table = 'tf_stories';
```
MEASURED — the shipped mirror ships **`tf_story_items`**, not `tf_stories`. The docblock at `TlStory.php:13` even names `StoryItem`, and `src/Teleframe/Mirror/Models/TfStoryItem.php:24` documents the same split.

```
TlStory find(5) → QueryException: SQLSTATE[HY000]: no such table: tf_stories
                 SQL: select * from "tf_stories" where "tf_stories"."id" = ?
```
Every single query on this model fails — not just key-based ones. Blast radius: zero today (referenced only by the unused `TlStoryFactory`), but it is the most complete version of the defect: wrong table **and** wrong key.

### C. `MirrorChildModel` — a concrete base class that resolves to a phantom table

```
src/Teleframe/Mirror/Models/MirrorChildModel.php:19    class MirrorChildModel extends TfChildModel
```
Its own docblock (`:14`) says *"Never instantiated directly."* It is **not `abstract`**, so it is instantiable, and with no `$table` it resolves to Eloquent's default `mirror_child_models` — which no migration creates. Its 41 concrete children all override `$table`, so nothing is currently broken; the defect is that the "abstract by convention" contract is not enforced by the language. (Compare the sibling bases, which *are* abstract: `TfMirrorModel.php:14`, `TfChildModel.php:13`, `TlAnchorModel.php:25`, `TgUser.php:22`.)

### D. 42 models — `$keyType='int'` on a **varchar** primary key (LATENT, measured inert)

42 `TfChildModel` children in the stars-business family declare `$primaryKey = 'id'` and inherit `$keyType = 'int'` from `src/Schema/Eloquent/TfMirrorModel.php:17`, while the shipped DDL declares that key as a string:

```
src/Teleframe/Mirror/Models/TfSavedStarGiftCanCraftAt.php:17   protected $primaryKey = 'id';
src/Schema/Eloquent/TfMirrorModel.php:17                        protected $keyType = 'int';
src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:522-526
    private static function factKey(Blueprint $table, string $key): void
    {
        $table->unsignedBigInteger('account_id');
        $table->string($key, 255);      // <-- 'id' is varchar(255)
    }
```

Affected (all 42, one uniform pattern): the 16 `tf_saved_star_gifts_*` fact/vector children, the 5 `tf_stars_subscriptions_*` children, and the 21 `tf_stars_transactions_*` children. Full list in §5.

**MEASURED runtime behaviour — currently HARMLESS.** I inserted a non-numeric key `'str-key-ABC'` through real Eloquent into each of the 42 tables and read `getKey()` back: **42/42 return the string unchanged, identical to the DB value.** The reason is exact and located:

```
vendor/laravel/framework/src/Illuminate/Database/Eloquent/Concerns/HasAttributes.php:1713-1720
    public function getCasts()
    {
        if ($this->getIncrementing()) {                       // <-- gate
            return array_merge([$this->getKeyName() => $this->getKeyType()], $this->casts);
        }
        return $this->casts;                                  // keyType never applied
    }
```
`TfMirrorModel.php:16` sets `public $incrementing = false`, so `$keyType` is dead configuration on every one of these 42 models.

**Why it still matters:** it is one flag flip from silent corruption. Set `$incrementing = true` on any of the 42 and `getKey()` starts returning `(int)'str-key-ABC'` → `0`, and every `find()`/`save()`/`delete()`/`belongsTo` on that model targets the wrong row with no exception. The declaration is a lie that only an accident of a *different* field currently keeps harmless — the same class of latent defect that `TlAnchorModel.php:31-38` documents at length for the mirror surface.

## 3. Existing test overlap — do NOT duplicate

`tests/Store/StoreModelPrimaryKeyTest.php` **already asserts** `getKeyName() === 'account_id'` and `getIncrementing() === false` for `TfStoreBucket`, `TfStoreObject`, `TfStoreMedia` (lines 74-81). I verified those three independently and they **MATCH** the DDL: `$primaryKey='account_id'` (INTEGER, part of the real composite PK), `keyType='int'` (correct — the *declared* key column is an integer; the varchar members `bucket`/`name` are PK *co-parts*, not the declared key, so `keyType` is right), `incrementing=false` against a DDL with no autoincrement. I did **not** re-assert any of that. It does not cover `$keyType`, `TfStoreBackupRun`, or any of §2.

## 4. Reverse direction

**`tf_*` tables with NO model (6)** — all MEASURED, and none is a defect:
- `tf_chats_access_hash` (pk `[account_id,id]`, 3 cols) — written by `src/Laravel/Console/BackfillCommand.php` via raw `DB::table()`, deliberately model-less; covered by `tests/Schema/ChatAccessHashChildPlacesRowTest.php`.
- `tf_message_actions`, `tf_message_actions_users`, `tf_message_entities`, `tf_message_medias`, `tf_message_medias_ttl_seconds` — all created by `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php`, which is by name the deliberate *gap* / placeholder set; tests `MirrorDeclaredSourcesPlaceRowTest`, `MirrorResolverKeyMatchesShippedDdlTest`, `MirrorCatalogShipsInMigrationsTest` reference them as such.

**Models with no table (2 in `src/`)** — `TlStory` (`tf_stories`) and `MirrorChildModel` (`mirror_child_models`). Both in §2.

**Tables with two model classes (10)** — `Tl*` (generated) + `Tf*` (mirror) both map the same table: `tf_channels`, `tf_channel_participants`, `tf_chats`, `tf_dialogs`, `tf_documents`, `tf_messages`, `tf_photos`, `tf_sticker_sets`, `tf_updates`, `tf_users`. In 3 of those 10 the `Tl*` half is broken (§2.A); the `Tf*` half is correct in all 10.

## 5. The 42 `keyType` models (§2.D)

`TfSavedStarGift{CanCraftAt,CanExportAt,CanResellAt,CanTransferAt,CollectionId,ConvertStars,DropOriginalDetailsStars,FromId,Gift,GiftNum,Message,MsgId,PrepaidUpgradeHash,SavedId,TransferStars,UpgradeStars}` (16) · `TfStarsSubscription{ChatInviteHash,InvoiceSlug,Photo,Pricing,Title}` (5) · `TfStarsTransaction{AdsProceedsFromDate,AdsProceedsToDate,Amount,BotPayload,Description,ExtendedMedia,FloodskipNumber,GiveawayPostId,MsgId,PaidMessages,Peer,Photo,PremiumGiftMonths,Stargift,StarrefAmount,StarrefCommissionPermille,StarrefPeer,SubscriptionPeriod,Title,TransactionDate,TransactionUrl}` (21) — all in `src/Teleframe/Mirror/Models/`.

## 6. Overall verdict

**The model layer is in excellent shape — 1 439 casts, 0 cast mismatches, 0 `$incrementing` mismatches, 0 `$table` misspellings, 0 broken writes — with exactly 4 real declaration defects, all confined to the GENERATED `src/Schema/Generated/Models/` + `MirrorChildModel` boundary, all MEASURED to have zero live blast radius, plus 42 measured-inert `$keyType='int'`-on-varchar-key lies that the stars-business children are one `$incrementing = true` away from converting into silent row-targeting corruption.**
