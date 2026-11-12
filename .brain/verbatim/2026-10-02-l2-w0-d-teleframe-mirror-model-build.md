Child level L2, WAVE W0-d of the stage-2 model build. Repo /home/me/Documents/projects/teleframe.

You MAY nest children (L3) up to depth 5, and you SHOULD here: you own 12 root models, so nest one child per 3-4 models to read each one's migration columns in parallel, then write them yourself. Nest to go fast. You still own and verify every file.

YOU ARE THE SINGLE OWNER OF THESE 12 NEW FILES THIS WAVE, under src/Teleframe/Mirror/Models/:
TfStoreBucket.php, TfMessageMedia.php, TfMessageAction.php, TfAccount.php, TfBackfillCursor.php, TfStoreBackupRun.php, TfSavedReactionTag.php, TfWallpaper.php, TfReaction.php, TfForumTopic.php, TfStoryItem.php, TfMessageSearch.php

Sibling lanes concurrently own TfMessage.php (W0-a), TfMessageService.php (W0-b) and TfDialogFilter.php (W0-c). Do NOT touch those three.

READ FIRST:
- docs/schema/model-build-order.md — section 1c, 1d, 1e, 1f-bis (the naming rule) and 2b (your row). The naming rule matters most for you.
- THE NAMING WARNING, section 1f-bis: table-to-class derivation is NOT safe. TfMessageMedia, TfMessageEntity and TfMessageAction ALREADY EXIST as classes bound to different tables (tf_messages_media, tf_messages_entities, tf_messages_service_action). You are assigned TfMessageMedia and TfMessageAction — VERIFY by reading those existing files first. If the class already exists, DO NOT create a duplicate: instead extend the EXISTING class with the missing table binding or report the collision. A duplicate class is a fatal redeclare.
- src/Teleframe/Mirror/Models/MirrorChildModel.php, TfMirrorModel.php, TfMessage.php, TfMessageService.php — for base class, traits, table binding, casts, class-level PHPDoc style.

YOUR TASK: for each of your 12, create or extend the model so that its table is bound and its style matches the siblings exactly. For each, determine from the migration: primary key, columns, casts, and which base class fits (root vs child).

CRITICAL CONSTRAINTS:
- Do NOT create the 47 child companion classes — W1 lanes do that. You create ROOTS and any attach-point stubs that belong to these 12 files.
- Do NOT edit TfMessage.php, TfMessageService.php, TfDialogFilter.php, src/Core/**, migrations, tests, or docs.
- src/Teleframe/** is strictly ZERO-REGEX: no preg_* anywhere you write.
- The 6 singular tf_message_* tables (section 1d / §4(d)) are an ORPHANED DUPLICATE FAMILY and the plan says HOLD them. Do NOT build models for them on optimism. Report the one grep that settles §4(d): which family does the ingest writer actually populate, the singular or the plural?

Verify before declaring done:
- php -l clean on every file you create or modify.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — real tail. 12 new src/Teleframe files, so phpstan IS the gate. If it is too slow, say so and paste what you got.
- git status --short shows your files plus the other lanes' work; do not stage or clean anything of theirs.
- Read each file you wrote once against 2 siblings.

Return: 1) which of the 12 you created vs which already existed 2) base class per file and why 3) the duplicate-class collisions you found and how you handled each 4) REAL phpstan tail 5) the §4(d) answer with the grep that settles it 6) anything deliberately not done, and why 7) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the required docs and sibling files.

Critical finding already: `TfMessageMedia.php` and `TfMessageAction.php` **already exist**. Reading the plan and siblings.

Both collision classes already exist and are bound. Reading the plan.

Plan read. Both collision classes already exist and are bound to the **plural** tables — so the singular-table work is Group D, which §4(d) holds. Now gathering base classes and migration facts in parallel.

Now nesting 4 L3 children to read the migration blocks in parallel. Collision analysis: each child touches a disjoint migration line-range, zero write-write collision (all read-only anyway).

While they read, I'll study the sibling style myself — the base classes and the two in-flight sibling files.

Style confirmed. Let me check sibling roots with non-`id` primary keys for the override pattern.

Useful precedents. Now checking the no-PK convention and whether any code already references the 12 class names (a missing class referenced by live code is a different failure than a free name).

Three more collisions — same class names in **different namespaces**. Not redeclares, but potential duplicate models on the same table. Reading all three.

Significant: **5 of my 12 already exist on the same table in other namespaces.** The 47-gap was computed namespace-scoped. Verifying that root defect while collecting children.

Child B delivered a decisive finding: the gap migration's own header says the writer resolves tables via `MirrorCatalog::tableForCtor()` and that the nine catalog tables are **not** twins of the plural family. Collecting the remaining two children and verifying the catalog directly.

True gap is **40, not 47**. Six of the "47" are already bound outside Mirror/Models — including `tf_wallpapers`. Locating its existing model.

`tf_wallpapers` is bound by a **generated** `Tl*` model. The NF5 catalog generates `Tl<Ctor>` models — this likely covers my catalog tables too.

Only 12 generated models. Checking `TlAnchorModel` and the catalog, since that decides whether my catalog tables are slated for generated `Tl*` models.

The catalog declares exactly my 4 NF5 tables (`tf_forum_topics`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_story_items`, `tf_wallpapers`) — and not the operational ones. Extracting their ctors.

§4(d) is **SETTLED**, and it refutes the plan. Waiting on the last child for the three catalog tables' columns.

Reading those three blocks myself now rather than idling — the block is short.

I have everything needed. Writing my 6 files — roots only, `TfMirrorModel` per the plan's template table.

Now verifying: `php -l`, no-regex, and phpstan.

php -l clean on all 6, zero-regex clean, and sibling lanes' files (`TfMessage.php`, `TfMessageService.php`, `TfDialogFilter.php`) untouched. Now the phpstan gate.

52 errors — I need to know whether **any** are mine, versus the sibling lanes' forward references to not-yet-built W1 classes.

Zero phpstan errors in my 6 files. All 52 are sibling lanes' stubs forward-referencing the 26 W1 companion classes. Now collecting my last child and reading my files against siblings.

Style matches the siblings exactly. Final gates while the last child finishes.

All 4 children collected. Report below.

## 1) Created vs already existed

**Created (6):**

| File | Table |
|---|---|
| `TfReaction.php` | `tf_reactions` |
| `TfForumTopic.php` | `tf_forum_topics` |
| `TfStoryItem.php` | `tf_story_items` |
| `TfSavedReactionTag.php` | `tf_saved_reaction_tags` |
| `TfMessageSearch.php` | `tf_message_search` |
| `TfBackfillCursor.php` | `tf_backfill_cursors` |

**Not created (6)** — every one already has a live model on the same table:

| Assigned | Existing binding | Verdict |
|---|---|---|
| `TfMessageMedia` | same-ns `Mirror\Models\TfMessageMedia` → `tf_messages_media` | already done |
| `TfMessageAction` | same-ns `Mirror\Models\TfMessageAction` → `tf_messages_service_action` | already done |
| `TfAccount` | `Laravel\Models\TfAccount:40` | live: observer, `KIND_*`, `DaemonCommand:400` |
| `TfStoreBucket` | `Store\Index\Models\TfStoreBucket:29` | live: `HasStoreCompositeKey`, tested |
| `TfStoreBackupRun` | `Store\Index\Models\TfStoreBackupRun:23` | live: `EloquentBackupRunIndex:28` |
| `TfWallpaper` | `Schema\Generated\Models\TlWallpaper:17` | generated; only catalog table in the 12-model generated set |

## 2) Base class per file, and why

All 6 → **`TfMirrorModel`**, per the plan's template table (doc:106): all are root/parent tables. `MirrorChildModel` is excluded for the whole gap (doc:108). `TfChildModel` would be wrong — its virtual `parent_id` doesn't exist on any of these.

Three overrides were forced by the DDL, not chosen:

- **`TfReaction`**, **`TfSavedReactionTag`** → `$primaryKey = 'reaction_id'` / `'saved_reaction_tag_id'`. PK is `(account_id, <synthetic>)`, so the non-account half is the surrogate — same precedent as `TfAttachMenuBot`→`'bot_id'`, `TfBusinessChatLink`→`'link'`.
- **`TfMessageSearch`** → `$primaryKey = 'account_id'`, matching the existing composite-PK roots (`TfDialog`, `TfUpdate`, `TfQuickReply`, `TfSavedDialog`).
- **`TfBackfillCursor`** → overrides **`$incrementing = true`** *and* **`$timestamps = true`**, both back on against `TfMirrorModel`'s inherited `false`. This table really does `$table->id()` + `$table->timestamps()`. Left at the inherited `false`, Eloquent would skip the post-insert `lastInsertId()` read and hand back a model whose `id` disagrees with its own row — the exact hazard `TlAnchorModel:28-36` documents.

## 3) Duplicate-class collisions

**Fatal-class collisions (same FQCN) — the two you flagged:** both confirmed, both already bound to the **plural** tables (`TfMessageMedia.php:19`, `TfMessageAction.php:21`). Created nothing. The plan's disambiguated names (`TfMessageMediaSingular`/`TfMessageActionSingular`, doc:203-206) are Group D, and §4(d) now settles it: **that family has no writer** (§5 below), so those names should never exist.

**Cross-namespace same-table duplicates — 4, none fatal, all pre-existing:** `TfAccount`, `TfStoreBucket`, `TfStoreBackupRun`, `TfWallpaper`. Different namespaces, so no redeclare — but two Eloquent models per table. Not created; a second model would be dead code competing with the tested one.

**Root cause, and it invalidates part of the plan:** the 47-gap set-difference is scoped to `src/Teleframe/Mirror/Models/` only (doc:26-27, 38-44), so a table bound by a model *anywhere else* counts as unbound. Six false positives: `tf_accounts`, `tf_store_buckets`, `tf_store_media`, `tf_store_objects`, `tf_store_backup_runs`, `tf_wallpapers`. Reproduced with the doc's own command:

```
created: 264   bound-in-Mirror: 218   bound-anywhere-in-src: 225
doc's method (Mirror only) → 46          TRUE gap (bound anywhere) → 40
```

The true gap is **40, not 47**. (My run of the doc's exact method gives 46, not the documented 47 — one table was bound by a lane since the doc was written; I did not determine which.)

## 4) Real phpstan tail

```
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
 [ERROR] Found 52 errors      EXIT: 1
```
Per-file: **`TfMessage.php` 36, `TfDialogFilter.php` 14, `TfMessageService.php` 2.**

**Errors in my 6 files: NONE.** All 52 are `class.notFound` + `argument.type` from the three sibling lanes' attach-point stubs forward-referencing the **26** W1 companion classes W1 hasn't built (`TfMessageViaBotId`, `TfDialogFilterColor`, …). They go green when W1 lands. `php -l` clean on all 6; zero-regex clean (no `preg_*`, no delimiters); each FQCN defined exactly once repo-wide.

## 5) §4(d) — SETTLED, and the plan is wrong about it

**The plural family is live. The 5 singular `tf_message_*` tables have no writer.**

The greps that settle it:

```bash
LC_ALL=C timeout 60 grep -rn "tf_message_medias\|tf_message_entities\|tf_message_actions" src/ --include=*.php
```
Hits are only migrations, `mirror-catalog.json`, **comments** (`MirrorTableResolver:135,268`, `MirrorResultPolicy:30`) and tests. Never a write. Corroborated by the name maps, which are all plural — `UpdateIngestor.php:139-141` (`MESSAGE_TABLES`), `MirrorTableResolver.php:256,309` (`"{$parentTf}_{$field}"`), `SafeDelete.php:63-118` (`MESSAGE_CHILD_TABLES`, 38 names).

Mechanism: `mirror-catalog.json:945` gives `tf_message_medias` `"base": []` → `MirrorTableResolver:167-168` fabricates `message_media_id`, which no payload carries → `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:399-421` asserts `sources === null` → the dynamic writer (`MirrorFactWriter:307-325`) never receives it. The singular DDL exists to satisfy `test_every_catalog_table_is_created_by_a_shipped_migration`.

**`tf_message_search` is the exception and the plan misfiles it** (doc:208 lists it with the orphans and calls it "no PK declared"). It is **live** — `MessageSearchIndexer.php:296,314,328`, `MessageSearchQuery.php:149` — and it **does** have a composite PK `(account_id, token, id)` named `tf_message_search_pk` (`2026_09_29_000300:92`). So I built it; treating it as an orphan would have left a live, indexed, written table unmodelled.

## 6) Deliberately not done

- **No relation stubs on any file.** `TfSavedReactionTag::title()` → `TfSavedReactionTagTitle` would be a phpstan `class.notFound` (see §4 — W0-a/b/c stubs are currently red for exactly this reason). W1 owns those classes; the stubs belong with them or in a wave after.
- **No `TfMessageSearch` → `TfMessage` relation.** No FK exists, deliberately: a cascade from the largest table in the schema to a rebuildable index is exactly what `2026_09_29_000300:65-68` refuses. `MessageSearchQuery:169` joins by hand instead.
- **The 6 not-created classes**, per §1/§3.
- **No `tf_message_*Singular` models** — settled dead by §5.

## 7) Real defects found, not fixed

1. **`docs/schema/model-build-order.md:26-27,38-44`** — the gap computation is namespace-scoped, producing 6 false "unbound" tables. Should diff `$table` bindings across all of `src/`. This is what put 6 unnecessary files in my lane's brief.
2. **Same doc, defect 6 (`:537-541`)** — claims 4 tables declare no PK. **All four refuted:** `tf_accounts` `unsignedBigInteger('id')->primary()` (`2026_09_22:25`); `tf_backfill_cursors` `$table->id()` (`2026_09_25_000300:37`); `tf_store_backup_runs` `$table->id()` (`2026_09_24:30`); `tf_message_search` composite PK (`2026_09_29_000300:92`). Not one no-PK table exists.
3. **`TfMessageMedia` / `tf_messages_media` is a live relation over a permanently empty table** — declared, migrated, FK'd, modelled, related at `TfMessage.php:78`, swept by `SafeDelete`, and **no writer populates it** (`mirror-catalog.json:735` routes `media` to the shared catalog node; pinned by `tests/Ingest/NestedIngestTest.php:118-126`, which asserts 0 rows). Pre-existing, outside my lane.
4. **`src/Teleframe/Ingest/TtlJanitor.php:24`** — `TTL_TABLES` is deliberately empty; a second dead seam (it would otherwise sweep `tf_message_medias_ttl_seconds`).
5. **Catalog/DDL divergence** — `mirror-catalog.json` declares `settings` → `FK→WallPaperSettings` as a child of `tf_wallpapers`, but has **no `tf_wallpapers_settings` key** (nor `tf_saved_reaction_tags_title`), while the migration creates both. The catalog child edges cannot resolve to a catalog table.
6. **`:208`** — `tf_message_search` misfiled as an orphan and mis-described as no-PK (§5 above).
