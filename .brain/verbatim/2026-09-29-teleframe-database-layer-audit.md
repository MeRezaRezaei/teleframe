FAST, SHALLOW audit in the PHP package /home/me/Documents/projects/teleframe. Surface: the DATABASE layer — migrations, Eloquent models, indexes.

**BE FAST AND SHALLOW.** At most 2 narrow subagents (e.g. one for migrations/cross-DB, one for models/indexes). A previous wave of 4-level-nesting agents ran 50 minutes and were all killed before reporting — do not repeat that. Read the code yourself and report within your normal working budget.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md`. Do not re-report what `git log --oneline -4` describes (a `revoked_at` migration was added; the curated-dial ratchet is 29).

**ANSWER THESE FIVE:**
1. **MIGRATION SAFETY.** For every migration in `src/Laravel/Migrations/`: is `up()` guarded on `hasTable`/`hasColumn` so it is re-runnable? Does `down()` reverse it exactly? Any unguarded `dropColumn`/`dropTable`? Any index without a length limit that MySQL rejects on `utf8mb4` (the classic "Specified key was too long" on a 191+ char index)? Any `->after()` (MySQL-only, fails on SQLite/Postgres)?
2. **CROSS-DB.** The project supports MySQL AND Postgres (a `TELEFRAME_PG=1` CI job) AND SQLite (host-install uses stock sqlite). Enumerate every MySQL-only / Postgres-only / SQLite-only construct with `file:line`.
3. **CURATED vs FULL SET — the highest-value question.** Does a fresh `php artisan migrate` on a clean database create EVERY table the code writes to? Find any table the CODE WRITES TO that no shipped migration creates, and any shipped migration for a table nothing reads.
4. **MODEL/SCHEMA DRIFT.** Per model in `src/Laravel/Models/`: every `$fillable` column exists in a migration? Every casted attribute a real column? `encrypted` used where the project rule requires it? `$hidden` for every secret-bearing attribute? `incrementing`/`keyType` right for the actual column type? A recent fix did this for `UpdateRoutingRule` — find OTHERS with the same mismatch.
5. **INDEXES.** Which hot query path has no index? Focus on the ingest hot path and the mirror tables — a first real host ingests high update volume. Is there an index on whatever the ingest lookup uses? UNIQUE present where duplicates are possible, missing where required?

**METHOD:** `graphify query "<question>"` once or twice, then grep/read directly. Do not do broad sweeps.

**HARD CONSTRAINTS (absolute):** Session strings and credentials are SECRETS — never print a real value, never read `.env`. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. Do NOT run the full suite, `composer verify`, `php artisan migrate`, or any migration. **Never connect to any database.** At most ONE focused test, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. **NEVER propose editing an `@generated` file** — `src/Schema/Generated/**` and the curated ship-dial migrations come from `bin/regenerate`; a CI `regen-idempotence` job enforces it. If a fix belongs in generated output it belongs in the GENERATOR (`src/Schema/Generator/**`) — SAY WHICH. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** number 1-5, each with `file:line` and CRITICAL/HIGH/OK. Then one line of NUGGETS. No praise, no narrative.

I'll start with a quick graphify query and locate the DB layer.

Output too large. Targeting the specific risk patterns directly.

Now the two search-heavy sweeps in parallel, while I read the ingest path and FK migration myself.

Now the ingest hot path myself.

Now collecting the two sweeps.

Verifying the two CRITICAL claims before reporting.

Both sweeps collected and the CRITICAL claims verified from both ends. Report:

---

# DATABASE LAYER AUDIT

## 1. MIGRATION SAFETY

**CRITICAL — one ALTER migration is completely unguarded in both directions.**
- `src/Laravel/Migrations/2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php:25` — `up()` does `Schema::table(...)` with no `hasColumn` guard; `:32` `down()` does `dropColumn('peer_type')` with no guard. Re-run or double-rollback throws. Its two siblings in the same family are both guarded (`2026_09_14_000000:22`, `2026_09_27_000100:68`, `2026_09_26_000100:75,81`) — this one is the outlier.

**OK — the other three ALTER migrations are correctly guarded** (`hasTable` + `hasColumn`, and `down()` removes only what `up()` added): `2026_09_14_000000_add_user_id…:22,33` · `2026_09_26_000100_add_passport_provenance…:70,75,81,91,98` · `2026_09_27_000100_add_revoked_at…:64,68,82,86`.

**OK — no unguarded `dropColumn`.** All six `dropColumn`/`dropForeign` sites (`2026_09_14_000000:38`, `2026_09_24_000101:33`, `2026_09_26_000100:102`, `2026_09_27_000100:91`, `2026_09_14_299999:71,75,79`) sit behind a guard or in a `down()`. All `down()`s use `dropIfExists`.

**MEDIUM — `->after()` is MySQL-only and silently dropped elsewhere, not an error.**
`2026_09_14_000000:27` and `2026_09_27_000100:76`. Laravel's `Grammar::$modifiers` maps `After => ['MySqlGrammar']` and `compileModifiers()` filters by grammar, so on PG/SQLite it is a **silent no-op** — column order diverges, no failure. Cosmetic, but it means the two dialects are not byte-equivalent.

**MEDIUM — index key length is 255, not 191, and the policy is inconsistent.**
- `2026_09_09_000200_create_telegram_apps_table.php:22` `string('label',255)->unique()` = 1020 B on utf8mb4; `:20` `2026_09_09_000201:35` `unique(['app_id','label'])` = 1052 B. Both are **under** the 3072 B InnoDB limit (MySQL 5.7+/8 with DYNAMIC row format) but **over** the 767 B limit — so any host on MySQL 5.6 or COMPACT/REDUNDANT gets the classic *"Specified key was too long; max key length is 767 bytes"* and `migrate` dies. The 191-char workaround is applied in exactly one place (`2026_09_20_000100:61` `mime` = 191) while ~40 sibling columns use 255 — so the shortening was a one-off, not a policy. No min-MySQL version is documented to make 255 safe.

**OK — `DB::raw("('')")` (~140 sites, 15 files) is the portable form, not a MySQL-ism.** MySQL rejects a literal `DEFAULT` on TEXT/BLOB pre-8.0.13; PG and SQLite both accept `DEFAULT ('')`. Correctly chosen.

**OK — `Schema::create` is unguarded everywhere**, which is standard Laravel (the `migrations` ledger tracks it) and safe here because the ship dial purges-and-reships rather than partially applying.

---

## 2. CROSS-DB

| Construct | `file:line` | Verdict |
|---|---|---|
| `->after()` | `2026_09_14_000000:27`, `2026_09_27_000100:76` | **MySQL-only**, silently no-op on PG/SQLite — MEDIUM |
| `unsignedBigInteger` / `unsignedTinyInteger` | `2026_09_14_000001:13,14,17`; also throughout all mirror migrations | **MySQL-only** — PG has no unsigned; compiles to `bigint`/`integer`. Benign *except* the sign bug below — HIGH |
| `cascadeOnDelete()` / `restrictOnDelete()` | `2026_09_14_299999:50,64`; `2026_09_20_000100:49,69`; `2026_09_14_200030:46,82` | portable — OK |
| Composite FKs | `2026_09_14_299999:47,54,61`; `2026_09_20_000100:46,66` | portable — OK |
| `text`/`boolean` defaults via `DB::raw` | 15 mirror migrations | portable — OK |

**HIGH — a sign inconsistency that is a live bug on MySQL and *only* on MySQL.** The same logical peer id is **unsigned** in the routing table but **signed** everywhere in the mirror:
- `2026_09_14_000001_create_tg_update_routing_table.php:15` → `$table->unsignedBigInteger('peer_id')`
- `2026_09_14_200010_create_tf_messages_tables.php:88` → `$table->bigInteger('peer_id')` (signed)

Telegram chat/channel ids are **negative**. On MySQL a negative `peer_id` is **rejected outright** by `tg_update_routing`; on PG/SQLite the unsigned modifier is dropped and the insert silently succeeds. So a route for a group/channel breaks only on MySQL hosts, and the migrations' own header comment (`2026_09_14_200010:20-22`) calls this exact class of bug out as *"the old generated mirror stored them UNSIGNED (data corruption for < 0 ids)"* — it was fixed in the mirror and left unfixed in the routing table.

**LOW — a wrong docblock, not wrong code.** `src/Teleframe/Ingest/Queries/UserQuery.php:26` documents *"case-insensitive via Postgres ILIKE"*, but `:30` uses `whereRaw('LOWER(username) = LOWER(?)')`, which is the portable form. The comment describes a construct the code does not use.

---

## 3. CURATED vs FULL SET — **the headline: NO, a clean `migrate` does not create what the code writes to**

I verified this from both ends: I extracted the catalog table names and independently confirmed `Schema::create('<name>'` has **zero** hits for each.

**CRITICAL — 9 catalog parent tables are written to but never created.** The write path is catalog-driven and unguarded: `src/Laravel/MirrorIngesterFactory.php:66-73` (`$catalog->tableForCtor($ctor)` → `$entry->tfName`, no existence check) → `src/Schema/Mirror/MirrorTableResolver.php:44` `resolveAll()` → `src/Schema/Mirror/MirrorFactDecomposer.php:57,123`. The names come from `src/Schema/schema/mirror-catalog.json` (36 keys), loaded at `src/Schema/Mirror/MirrorCatalog.php:19-27`:

`tf_dialog_filters` · `tf_forum_topics` · `tf_message_actions` · **`tf_message_entities`** · **`tf_message_medias`** · `tf_reactions` · `tf_saved_reaction_tags` · `tf_story_items` · `tf_wallpapers`

**CRITICAL — 8 declared child tables also never created**, derived at `src/Schema/Mirror/MirrorTableResolver.php:86-91` (whose own comment says *"every one becomes a child table"*): `tf_dialog_filters_emoticon` · `tf_dialog_filters_color` · `tf_message_medias_photo` · `tf_message_medias_ttl_seconds` · `tf_message_medias_video` · `tf_saved_reaction_tags_title` · `tf_wallpapers_settings` · **`tf_messages_rich_message`**

**CRITICAL — the singular/plural split is the root cause and I confirmed the direction.** The catalog and the migration *filenames* say **singular**; the migration *bodies* and the mirror *models* say **plural**:

| layer | name |
|---|---|
| `mirror-catalog.json` + filenames `2026_09_14_200011_…`, `…200012_…` | `tf_message_entities` / `tf_message_medias` (singular) |
| `2026_09_14_200011:22`, `2026_09_14_200012:25` | `tf_messages_entities` / `tf_messages_media` (plural) |
| `src/Teleframe/Mirror/Models/TfMessageEntity.php:19`, `TfMessageMedia.php:19` | `tf_messages_entities` / `tf_messages_media` (plural — agree with the migration) |

So the model layer and the migration layer agree; the **catalog and the resolver disagree**, and the catalog is what drives the write path. The `2026_09_14_299999` FK migration (`:49,56`) also targets the plural form, so the FKs point at tables the write path never populates.

**HIGH — 2 domain tables have a model but no migration at all:** `tf_stories` (`src/Schema/Generated/Models/TlStory.php:18`) and `tf_wallpapers` (`TlWallpaper.php:17`). The generator *does* emit them — `src/Schema/Generator/MigrationGenerator.php:47-48` (`DOMAIN_BUILDERS`) and `:56-67` — they are simply **not on the ship dial**. **Fix belongs in the dial, not the migration:** `src/Laravel/config/teleframe.php:315` (`ship_namespaces`) → `src/Laravel/Console/RegenerateCommand.php:66-70` → `src/Schema/Generator/SchemaRegenerator.php:206` (`shipMigrations()`).

**OK — no genuine orphan tables.** The four that look unreferenced are all reached dynamically: `tf_backfill_cursors` (`src/Teleframe/Backfill/EloquentCursorStore.php:49`) and the three union children `tf_messages_reply_markup_rows` / `_buttons` / `tf_messages_service_saved_peer_id`.

**LOW — two near-duplicate routing tables ship side by side:** `tg_update_routing` (`2026_09_14_000001`) and `tf_update_routing` (`2026_09_14_200030`), differing only by the `g`/no-`g` and carrying *different* column sets.

**The failure mode is what makes this CRITICAL: none of this fails at `migrate` time.** Nothing asserts `mirror-catalog.json` ⊆ shipped-migration-set. A clean database migrates green, then the first update that touches a `MessageMedia` or a `Reaction` dies at runtime.

---

## 4. MODEL / SCHEMA DRIFT

**CRITICAL — `TlAnchorModel` is written against a schema the project no longer ships.**
- `src/Schema/Eloquent/TlAnchorModel.php:34-36` — `$casts = ['tl_data' => 'array']`. **`tl_data` exists in zero columns across all 29 migrations.** The NF5 tables ship `text('constructor')` + flattened fact columns (e.g. `2026_09_14_200001:66`).
- `src/Schema/Eloquent/TlAnchorModel.php:44-46` — `getConstructorIdAttribute()` reads `$this->attributes['constructor_id']`. The shipped column is `constructor` (a `text` discriminator), not `constructor_id`. **The accessor raises on every mirror row it is touched on.**
- Root cause is the generator, not the model: `src/Schema/Generator/MigrationGenerator.php:119,141,167,194,218,239,259,278,297` still emits `tl_data` JSONB. **Fix in `MigrationGenerator.php` + `ModelGenerator.php`, then re-run `bin/regenerate`.** Never hand-edit `src/Schema/Generated/**` — the `regen-idempotence` CI job enforces it.

**CRITICAL — the `Ingest/Queries/*` builders reference columns that do not exist on the tables they query.** This is the *same class of mismatch* as the recent `UpdateRoutingRule` fix, and it is worse — every method here is a guaranteed SQL error:

| call | `file:line` | shipped column is |
|---|---|---|
| `where('is_bot', …)` | `src/Teleframe/Ingest/Queries/UserQuery.php:44,50` | `bot` — `2026_09_14_200001:73` |
| `where('is_contact', …)` | `UserQuery.php:56` | `contact` — `2026_09_14_200001:67` |
| `where('is_self', …)` | `UserQuery.php:62` | `self` — `2026_09_14_200001:66` |
| `where('phone', …)` | `UserQuery.php:38` | on **child** `tf_users_phone` — `2026_09_14_200001` |
| `whereRaw('LOWER(username)…')` | `UserQuery.php:30` | on **child** `tf_users_username` — `2026_09_14_200001` |
| `where('is_pinned', …)` | `src/Teleframe/Ingest/Queries/DialogQuery.php:39` | `pinned` — `2026_09_14_200004:67` |
| `where('folder_id', …)` | `DialogQuery.php:51` | on **child** `tf_dialogs_folder_id` — `2026_09_14_200004:116-120` |

`UserQuery::bots()`, `humans()`, `contacts()`, `self()`, `byPhone()`, `byUsername()`, `DialogQuery::pinned()`, `folders()` — **8 of 8 public methods are broken.** Note `src/Teleframe/Ingest/EntityAggregator.php:36` gets this *right* (`where('deleted', false)` vs the real `2026_09_14_200001:70`), so the convention is established and these files simply missed it.

**CRITICAL — the three store models point Eloquent at a non-existent `id`.** `$incrementing = false` with **no `$primaryKey` override**, so Eloquent resolves `primaryKey = 'id'`, which is not a column — the real PKs are composite:
- `src/Teleframe/Store/Index/Models/TfStoreBucket.php:21` (real PK `['account_id','bucket']`, `2026_09_20_000100:31`)
- `src/Teleframe/Store/Index/Models/TfStoreObject.php:20` (real PK `['account_id','bucket','name']`, `:45`)
- `src/Teleframe/Store/Index/Models/TfStoreMedia.php:20` (real PK `['account_id','bucket','msg_id']`, `:65`)

`find()`, `getKey()`, and relation joins are structurally wrong on all three. They survive only because `src/Teleframe/Store/Index/EloquentStoreIndex.php:15` bypasses them with raw `DB::table()` — which makes them **untested dead models** that will fail the first time anyone reaches for one.

**MEDIUM — `$guarded = []` blanket-open on ~219 mirror models** (e.g. `src/Teleframe/Mirror/Models/TfBotInlineResult.php:29`, `TfDialogsPts.php:26`, `TfStoreBucket.php:25`). No mass-assignment protection on the whole NF5 surface, and mirror `$casts` are hand-maintained per-file against generated output, so drift is silent by construction.

**MEDIUM — non-unique stand-in primary keys.** `src/Schema/Eloquent/TfMirrorModel.php:16-18` sets `$primaryKey = 'id'` on every mirror parent, but `id` is only ever one component of a composite PK and is never unique (`tf_users` → `['account_id','id']`; `tf_dialogs` → `['account_id','peer_type','peer_id']`). Explicitly conceded at `src/Teleframe/Mirror/Models/TfUpdate.php:32` and `TfDialog.php:54`, both of which declare `$primaryKey = 'account_id'` — so `find($accountId)` returns an arbitrary row by construction. Blast radius: all 219 models, via `src/Schema/Generator/ModelGenerator.php`.

**MEDIUM — `UpdateRoutingRule` still has a residual mismatch** (the model whose drift was recently fixed): `src/Laravel/Models/UpdateRoutingRule.php:55` sets `$keyType = 'int'` on an `unsignedBigInteger` autoincrement PK (`2026_09_14_000001:12`), which narrows the type below what the column allows.

**OK — the credential vault is the one clean surface, and it is fully correct.** `src/Teleframe/Vault/TelegramAccount.php` — `session` (`:105`) and `bot_token` (`:106`) are **both `encrypted` cast AND both in `$hidden` (`:93-96`)**; `src/Teleframe/Vault/TelegramApp.php` — `api_hash => encrypted` (`:56`) and `api_hash` in `$hidden` (`:51`). No plaintext secret column anywhere, no `$fillable`/`$casts` key referencing a non-existent column in `TelegramAccount`, `TelegramApp`, `TfAccount`, `TlUserBinding`, or `TfStoreBackupRun`. **The rule is being followed; it just isn't applied to the mirror surface, which carries no secrets — so that part is fine.**

---

## 5. INDEXES

**HIGH — the unindexable hot path: message search.** `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:24-26`:
```php
DB::table('tf_messages')->where('account_id', $accountId)->where('message', 'LIKE', '%'.$query.'%')
```
A **leading-wildcard `LIKE` on a `TEXT` column** (`2026_09_14_200010:91`). No B-tree index can serve this under any engine — it is a guaranteed full scan of `tf_messages` on every call. On a first real host, where this table is the largest thing in the database, this is the difference between a 20 ms query and a table that stalls ingest. **This is the single highest-value index finding**, and it is not fixable with an index — it needs a `FULLTEXT` index (MySQL 5.6+/PG `tsvector`) or a dedicated search table. `limit(50)` is applied at `:27` **after** the scan, so it bounds the *result*, not the *work*.

**HIGH — the whole `UserQuery`/`DialogQuery` surface is unindexable twice over: the columns don't exist (§4), and where they would, a function wrapper kills them.** Even after fixing the names, `whereRaw('LOWER(username) = LOWER(?)')` (`UserQuery.php:30`) can never use an index because the column is wrapped in a function. And `tf_users` has **no secondary index at all** — only `primary(['account_id','id'])` (`2026_09_14_200001:98`), so `bots()`, `contacts()`, `self()` are full scans per account. Same for `tf_dialogs` (`2026_09_14_200004:71`, PK only) against `DialogQuery:39,45,51`.

**HIGH — `byPhone()` is a double defect.** `UserQuery.php:38` looks for `phone` on the parent, but it lives on the child `tf_users_phone` — and that child has **no index on `phone`** either, only `primary(['account_id','id'])`. Phone lookup is therefore a full scan of the user-phone child table *and* it would throw.

**MEDIUM — the per-peer message pagination index is not covering.** `2026_09_14_200010:109` declares `index(['account_id','peer_type','peer_id'])`, but the actual read path paginates **within** a peer by id: `src/Teleframe/Ingest/Queries/MessageQuery.php:79-81` (`where('id','<',…)->orderByDesc('id')`) and `:92-94` (`where('id','>',…)->orderBy('id')`). Since `id` is not in the index, every page is an index scan **plus a filesort**. Appending `id` as a fourth column makes the index covering and the sort free. This is the hot path a real host hits continuously.

**MEDIUM — `tf_update_routing.msg_id` is unindexed but documented as a lookup key.** `2026_09_14_200030` declares `msg_id` on `tf_update_routing` and the header comment at `:29-31` states it *"is the quick-ack registry key the wire layer reads"* — but the table has only `primary(['account_id','seq','position'])`, no index on `msg_id`. I traced every `msg_id` read in `src/` and **no reader exists yet**, so this is latent, not active. It must be indexed before the wire layer ships, or the ack lookup is a full scan per pushed update.

**OK — the actual ingest write path is correctly indexed.** Every write goes through `updateOrInsert()` on a natural key: `src/Teleframe/Ingest/UpdateIngestor.php:295,302,336,459,470,480` — all keyed `['account_id','id']` or `['account_id','seq','position']`, and every mirror table declares exactly that as its composite PK. `src/Teleframe/Ingest/EntityAggregator.php:34-36,45-46,58-59,85-86` resolves peers on `(account_id, id)`, which is the leftmost-prefixed PK. **No write-path index gap.**

**OK — UNIQUE constraints are present where duplicates are actually possible, and absent where a PK already guarantees it.**
- `2026_09_14_000001:20` `unique(['account_id','peer_type','peer_id'])` — correct, one route per peer, and matches the `updateOrInsert` at `src/Teleframe/Ingest/AccountRouteSeeder.php:55-57`.
- `2026_09_25_000300:47` `unique(['account_id','peer_key'])` — correct, one cursor per peer.
- `2026_09_24_000100:45` `unique(['account_id','object_name'])` — correct.
- Mirror child tables are PK'd on their fact key, so duplicate facts are already impossible — no `unique` needed and none is missing.

---

**NUGGETS:** the curated dial and `mirror-catalog.json` have **silently diverged** — 17 tables the write path reaches are never created, and nothing asserts catalog ⊆ migrations, so a clean DB migrates green then dies at runtime on the first `MessageMedia`/`Reaction` (§3, CRITICAL); the singular/plural split between the catalog/resolver and the migration bodies/models is the mechanism, with `mirror-catalog.json` as the layer to fix — **not** the hand-curated `200011`/`200012` migrations; §4 is one bug wearing four masks — `TlAnchorModel` still encodes the abandoned `tl_data`/`constructor_id` TDLib shape (fix `src/Schema/Generator/MigrationGenerator.php` + `ModelGenerator.php`, never `src/Schema/Generated/**`), and all 8 methods of `Ingest/Queries/{User,Dialog}Query` filter on `is_bot`/`is_contact`/`is_self`/`is_pinned`/`phone` that the tables spell `bot`/`contact`/`self`/`pinned` and that `phone`/`username`/`folder_id` live on *child* tables — the same drift class as the `UpdateRoutingRule` fix, one directory over, and **completely untested**; the one index finding worth acting on first is unfixable-by-index: `MessageSearchQuery.php:26` is a leading-wildcard `LIKE` over the largest table in a real host and needs FULLTEXT, while the cheap win is appending `id` to the `tf_messages` index at `2026_09_14_200010:109` to kill a filesort on every message page; and the credential vault is the one surface with `encrypted` + `$hidden` uniformly correct, so the rule is real — it just has no teeth on the mirror side.

**Not verified by me (read-only audit, no DB touched):** whether `tf_messages_media`/`tf_messages_entities` FK targets survive the plural rename, and whether `Pg`/`sqlite` CI jobs currently exercise the `Ingest/Queries` classes at all — if they do not, §4's eight broken methods would already have been caught.
