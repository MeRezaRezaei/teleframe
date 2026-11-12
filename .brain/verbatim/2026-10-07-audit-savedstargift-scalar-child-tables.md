You are a READ-ONLY investigator, child level L2, in the PHP repo `/home/me/Documents/projects/teleframe`.

## CONTEXT (do not re-derive, but do verify what you use)
A mirror-catalog bug classified 12 plain Telegram SCALAR fields of the `SavedStarGift` TL ctor under the catalog's `children` array instead of `base` in `src/Schema/schema/mirror-catalog.json` (entry `tf_saved_star_gifts`). Because `MirrorTableResolver::resolveTable()` (src/Schema/Mirror/MirrorTableResolver.php:99-107) turns EVERY `children` entry into a child TABLE, each of these 12 became its own fabricated table with a `varchar(255)` key, instead of a correctly-typed column on the parent `tf_saved_star_gifts`:

msg_id, saved_id, convert_stars, upgrade_stars, can_export_at, transfer_stars, can_transfer_at, can_resell_at, prepaid_upgrade_hash, drop_original_details_stars, gift_num, can_craft_at

Those 12 tables will be FOLDED into columns on `tf_saved_star_gifts` and DROPPED. Three siblings stay as tables and are NOT being changed: `collection_id` (a real Vector<int> 1:N), `message` (FK→TextWithEntities), `from_id` (peer pair).

## YOUR EXACT TASK — enumerate every place that will break or must change. READ-ONLY.

For EACH of the following 12 table names (and their CamelCase Eloquent model class names, e.g. `tf_saved_star_gifts_msg_id` -> `TfSavedStarGiftMsgId`, `tf_saved_star_gifts_gift_num` -> `TfSavedStarGiftGiftNum`), find and report EVERY reference anywhere in the repo (excluding `vendor/`, `node_modules/`, `graphify-out/`, `.git/`, and excluding `docs/` prose which does not gate):

1. `src/` — PHP source. Especially: `src/Teleframe/Mirror/Models/TfSavedStarGift.php` (it currently declares 12 `HasOne` relations), `src/Laravel/Migrations/2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php`, `src/Schema/**`.
2. `tests/` — every test file that names one of the 12 tables or model classes. For each, quote the exact line(s) and say in one clause WHAT it asserts about that table (e.g. "asserts the table exists", "asserts a column type", "counts rows", "expects 16 family relations").
3. Any hardcoded COUNT of the family/tables (e.g. "sixteen", "16", "12 children") in src/ or tests/ that would change when 12 tables disappear. Quote file:line and the exact number.
4. `src/Laravel/Mirror/Models` — confirm whether these model classes carry any `@generated` marker, and find the generator that produces them (search for the class/file naming logic and any `teleframe:regenerate` / `bin/regenerate` path that writes `src/Teleframe/Mirror/Models/`). State plainly whether editing/deleting these model files by hand would be overwritten by a regeneration step.

## METHOD
Use grep/ripgrep with precise patterns. Prefer `rg -n` with alternation over many separate calls. Batch your searches. Be exhaustive but do not pad the report.

## HARD RULES
- READ-ONLY. Do NOT edit, create, or delete any file. Do not run migrations. Do not run `composer`, `php artisan`, or the test suite.
- Every shell command MUST be wrapped in `timeout -k 5 <secs>`, with <secs> sized realistically (10-60s for greps). Never run an unbounded command.
- Do not read `.env`. Do not print any credential.

## RETURN FORMAT (be compact and factual, no preamble)
1. **Table of the 12 tables**: table name | model class exists? (path) | referenced in which src files | referenced in which test files (count).
2. **Hardcoded counts** that change: file:line — the number — what it counts.
3. **The 12 HasOne relations** in TfSavedStarGift.php: list method name -> model class, and state whether the parent table keeps them as columns after the fold.
4. **Generated-artifact verdict**: are the model files generated? By what? Quote the generator path/logic that decides.
5. **Risks / surprises**: anything a implementer would be blindsided by. If none, say so plainly.

I have everything I need.

## 1. Table of the 12 tables

Every one of the 12 exists in **both** model layers. `src/Teleframe/Mirror/Models/` = hand-written singular (`TfSavedStarGiftMsgId`), `src/Schema/Generated/Models/` = generated plural (`TfSavedStarGiftsMsgId`).

| table | hand-written model | generated model | src refs | test refs (file:lines) |
|---|---|---|---|---|
| `tf_saved_star_gifts_msg_id` | `TfSavedStarGiftMsgId.php` | `TfSavedStarGiftsMsgId.php` | 200040 (2), 000600 (1), 000840 (comment), `TfSavedStarGift.php:57-60`, Generated/Models | StarsBusinessMirrorTest:54; FK test:58,623; MySQL FK test:46 |
| `…_saved_id` | `TfSavedStarGiftSavedId.php` | `TfSavedStarGiftsSavedId.php` | same 3 migrations | StarsBusinessMirrorTest:55; FK test:58,624; MySQL:46 |
| `…_convert_stars` | `TfSavedStarGiftConvertStars.php` | `…ConvertStars.php` | same | StarsBusinessMirrorTest:56; **StarsBusinessMirrorTest:269,275** (`$gift->convertStars()->create()`, `$stored->convertStars->convert_stars`) |
| `…_upgrade_stars` | `TfSavedStarGiftUpgradeStars.php` | `…UpgradeStars.php` | same | StarsBusinessMirrorTest:57 |
| `…_can_export_at` | `TfSavedStarGiftCanExportAt.php` | `…CanExportAt.php` | same | StarsBusinessMirrorTest:58 |
| `…_transfer_stars` | `TfSavedStarGiftTransferStars.php` | `…TransferStars.php` | same | StarsBusinessMirrorTest:59 |
| `…_can_transfer_at` | `TfSavedStarGiftCanTransferAt.php` | `…CanTransferAt.php` | same | StarsBusinessMirrorTest:60 |
| `…_can_resell_at` | `TfSavedStarGiftCanResellAt.php` | `…CanResellAt.php` | same | StarsBusinessMirrorTest:61 |
| `…_prepaid_upgrade_hash` | `TfSavedStarGiftPrepaidUpgradeHash.php` | `…PrepaidUpgradeHash.php` | same | StarsBusinessMirrorTest:63 |
| `…_drop_original_details_stars` | `TfSavedStarGiftDropOriginalDetailsStars.php` | `…DropOriginalDetailsStars.php` | same | StarsBusinessMirrorTest:64; 000840:215 (name-length budget, 47 chars) |
| `…_gift_num` | `TfSavedStarGiftGiftNum.php` | `…GiftNum.php` | same + `Generated/Models/TfSavedStarGiftsGift.php:112-114` (`savedStarGiftsGiftNum()`), `PinsDeclaredForeignKeyLegs.php:293` (two-hop list) | StarsBusinessMirrorTest:65; `EveryRelationConstrainsItsWholeDeclaredKeyTest:81` |
| `…_can_craft_at` | `TfSavedStarGiftCanCraftAt.php` | `…CanCraftAt.php` | same | StarsBusinessMirrorTest:66 |

All 12 also appear in `src/Schema/schema/mirror-shape.json` (measured artifact) and are listed in `src/Schema/schema/mirror-catalog.json:1266` under `children` (lines 1297-1340).

Test files touching them (4 total): `tests/Mirror/StarsBusinessMirrorTest.php` (asserts table exists :193, no json/blob/NOT-NULL :205-209, plus the live `convertStars` round-trip), `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php` (count + same-named-payload-column proof), `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php` (docblock only), `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:81` (docblock naming gift_num).

## 2. Hardcoded counts that change

| file:line | number | what it counts |
|---|---|---|
| `tests/Schema/Mirror/TfSavedStarGiftsFamilyForeignKeyTest.php:154` | `MEASURED_RELATIONS = 16` | single-parent relations in the `tf_saved_star_gifts` family (docblock :142-146 explains 15 hang under the parent, 1 under `_gift`) → becomes **4** |
| same file `:156` | `MEASURED_CONSTRAINED = 16` | relations the 000840 migration actually constrains (discovered − refused) → becomes **4** |
| same file `:453` / `:464` | two `assertCount(MEASURED_*, …)` | the assertions themselves; the message at :456-461 explicitly warns *never edit the count to reach green — re-measure* |
| `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php:86` | `MAX_TWO_HOP_SHORTCUTS = 10` | relations matching no declared FK. One of the 5 pairs is `tf_saved_star_gifts_gift_num` → **9** (assert is `assertLessThanOrEqual`, so it stays green but the docblock at :78-85 goes stale) |
| `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php:319` | `191` write-reachable tables | 36 roots / 191 depth-1 tables → **179**. Asserted at `:318` `assertSame(191, …)`. `36` roots at `:317` is unaffected |
| `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:79` | `DEEP_UNSHIPPED_CHILD_COUNT = 206` | depth-2+ tables not shipped. All 12 are depth-1, so this is **unaffected** — but verify, since the walk is a graph walk over the resolver |
| `tests/Schema/MySqlDialPortabilityTest.php:372` | `CURATED_DIAL_COUNT = 55` | migration files in `src/Laravel/Migrations` — moves if you add a drop migration |
| `tests/Schema/ShipDialGoldenTest.php:323` | `assertLessThanOrEqual(55, $files)` | same dial count as a bound; the comment at :320 says the two pins move together |
| `src/Schema/Generated/schema-manifest.json:13-15` | `models: 265`, `model_relations: 422`, `mirror_tables: 265` | pinned by `RegenerateModelCoverageGateTest:164-174` (`assertSame($counts, $committed)`) → **253** models, `model_relations` −12 |
| `tests/Schema/RegenerateModelCoverageGateTest.php:128` | byte-for-byte comparison of the committed `Generated/Models/*.php` against a fresh regeneration | goes red unless the 12 generated model files are deleted AND the shape artifact is re-measured |
| `src/Laravel/Migrations/2026_10_04_000600_…php:131-146` | a 16-entry `TABLES` const | the sixteen child tables it ALTERs; it will `Schema::table()` 12 dropped tables. **Ordering hazard: 000600 runs before a new 0013xx drop migration, so it is fine — but if you drop in a stem that sorts earlier it breaks existing installs** |
| docblocks naming "sixteen" / "16" | `2026_10_04_000600:11,24,123`; `ShipDialGoldenTest:224`; `MySqlDialPortabilityTest:225`; `000840:30-35,142-146` | all go stale; `ShipDialGoldenTest:215-222` records that this count is deliberately repeated in three carriers |

## 3. The 12 HasOne relations in `TfSavedStarGift.php`

| method | model | stays a relation? |
|---|---|---|
| `msgId()` :57 | `TfSavedStarGiftMsgId` | **no** → column `tf_saved_star_gifts.msg_id` |
| `savedId()` :64 | `TfSavedStarGiftSavedId` | no → column |
| `convertStars()` :71 | `TfSavedStarGiftConvertStars` | no → column |
| `upgradeStars()` :78 | `TfSavedStarGiftUpgradeStars` | no → column |
| `canExportAt()` :85 | `TfSavedStarGiftCanExportAt` | no → column |
| `transferStars()` :92 | `TfSavedStarGiftTransferStars` | no → column |
| `canTransferAt()` :99 | `TfSavedStarGiftCanTransferAt` | no → column |
| `canResellAt()` :106 | `TfSavedStarGiftCanResellAt` | no → column |
| `prepaidUpgradeHash()` :120 | `TfSavedStarGiftPrepaidUpgradeHash` | no → column |
| `dropOriginalDetailsStars()` :127 | `TfSavedStarGiftDropOriginalDetailsStars` | no → column |
| `giftNum()` :134 | `TfSavedStarGiftGiftNum` | no → column (it is also the two-hop-shortcut offender) |
| `canCraftAt()` :141 | `TfSavedStarGiftCanCraftAt` | no → column |

Unchanged: `gift()` :46, `fromId()` :51, `message()` :56 (HasOne), `collectionIds()` :113 (HasMany, 1:N).

**Both model layers must change.** The generated layer declares the same 12 as `hasMany` — `src/Schema/Generated/Models/TfSavedStarGifts.php:65,71,77,83,95,101,125,131,137,143,149` — plus `TfSavedStarGiftsGift.php:114` for `giftNum`. The resolver emits these as synthesized children of the parent, so `ResolvedColumnsMatchShippedDdlTest` will go red on `assertArrayHasKey` unless the DDL follows the catalog.

## 4. Generated-artifact verdict

**`src/Teleframe/Mirror/Models/` is HAND-WRITTEN. Zero `@generated` markers in 256 files** (verified: `rg -l "@generated" src/Teleframe/Mirror/Models/` → 0). Nothing generates or overwrites them. Confirmed by the two-layer table in `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:29-30` — `Teleframe\Mirror\Models` (hand-written, 195 pin-carrying / 340 relations) vs `Schema\Generated\Models` (`@generated`, 265 / 422). Deleting the 12 files and the 12 relations by hand **will not be overwritten**.

**`src/Schema/Generated/Models/` IS generated and WILL be overwritten.** Every file starts `// GENERATED — do not edit; run artisan teleframe:regenerate`. The chain:

- `bin/generate-mirror-shape.php:319` → `(new ModelGenerator)->generateFromMirrorShape($mysqlShape)` measured off live MySQL reflection, then writes into `$root.'/src/Schema/Generated/Models'` (`:320`).
- `src/Schema/Generator/SchemaRegenerator.php:112` and `:555` — `wipe()` deletes `src/Schema/Generated/Models` wholesale.
- `SchemaRegenerator::mirrorShape()` (`:100-124`) **refuses to run** without `mirror-shape.json`, precisely because a run would "delete 253 files" (see the note at `:97` — it already names 253, the post-deletion number).
- `gateMirrorCoverage()` (`:550-593`) refuses to wipe when `$onDisk > $emitted`, and `--force` does not bypass the shape precondition.

So: hand-editing the 12 `src/Schema/Generated/Models/*.php` files is futile — the fix is to **re-measure the shape** (`php bin/generate-mirror-shape.php --write-models`, which drops both the artifact entries and the model files in one pass), then commit the regenerated artifact + models, and re-pin `schema-manifest.json` counts. Hand-editing the 12 `src/Teleframe/Mirror/Models/*.php` files is the correct move.

## 5. Risks / surprises

1. **The `000600` retype migration will break at runtime, not just go stale.** It `ALTER`s all 16 child key columns. Drop the 12 tables in a migration that sorts *after* `2026_10_04_000600` and a fresh install is fine; anything earlier and `000600` hits a nonexistent table. Same class of hazard for `2026_10_04_000840` (adds FKs to all 16) and `2026_09_14_200040` (creates all 16) — 200040 is SHIPPED at tags v1.3.0/1/2 per `MySqlDialPortabilityTest:232`, so it cannot be edited in place; the columns must be added by a new `Schema::table()`.

2. **A precedent for exactly this fix already exists and is un-landed.** `tests/Schema/Mirror/StarsSubscriptionScalarsFoldIntoColumnsTest.php` (untracked, `git status`) does the same thing for `StarsSubscription`'s three scalars, and its docblock (lines 48-60) states the root cause you already identified plus one thing you should know: `ResolvedColumnsMatchShippedDdlTest` compares resolver-vs-DDL, so a fabrication present in **both** passes it — that is why three prior sweeps missed this. It asserts against the catalog and the TL instead. The StarsSubscription catalog change has **not** been applied (`mirror-catalog.json:1399-1412` still lists `chat_invite_hash`/`title`/`photo`/`invoice_slug` under `children`, and all 5 child tables still ship). Two lanes are converging on the same shape — check for a collision before starting.

3. **`gift_num` is not a plain sibling — it hangs off `tf_saved_star_gifts_gift`, and it is one of the 5 two-hop shortcuts.** `MAX_TWO_HOP_SHORTCUTS` becomes 9, and `PinsDeclaredForeignKeyLegs.php:293` names it in the shortcut docblock. Removing it also removes a `MAX` bound violation risk in reverse (safe direction) but the docblock in two files goes stale.

4. **Data loss is silent in SQLite and only surfaces on Postgres.** Per `docs/plans/2026-10-06-d031-scalar-keys.md:1-4`, Postgres refuses `varchar → bigint` (42804) while MySQL silently widens. `ResolvedColumnsMatchShippedDdlTest` compares type *families* only — SQLite collapses `BIGINT`/`INTEGER`/`TINYINT` (its own docblock :85-90 admits this). A fold done only against SQLite and MySQL can still be wrong on width.

5. **Two catalog-driven artifacts are measured, not transcribed, and both will need a re-run:** `mirror-shape.json` (2× per run — `MirrorShape.php:310` and `SchemaRegenerator:572` both demand `php bin/generate-mirror-shape.php --write-models`) and the relation graph `docs/schema/mirror-relation-graph.md` (rows 151-166 hold all 17 entries).

6. **`TfSavedStarGift::$casts` (`:32-42`) will need the new columns.** They currently cast only `account_id`/`id`/`date` plus bools; folded `BIGINT`/`TEXT` columns arrive uncast, and `StarsBusinessMirrorTest:275` reads `convert_stars` through the relation today.

7. **`DEEP_UNSHIPPED_CHILD_COUNT = 206` and `191` are measured on the same graph walk.** I reason 191 → 179 and 206 → 206 (all 12 are depth-1), but this is inference from the `$child->parentTf === $root->tfName` filter, not measurement — I could not run the tests. Re-measure both rather than editing them to my predicted numbers; both files explicitly forbid editing a count to reach green.
