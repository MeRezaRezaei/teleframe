Child level L2, WAVE W1-final. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. Prior lanes at this wave nested and produced nothing for 45 minutes.

Re-measured state: declared 264 tf_* tables, bound 257, gap 8. The 8 are:
  tf_message_actions, tf_message_actions_users, tf_message_entities,
  tf_message_medias, tf_message_medias_ttl_seconds   <- all five are SETTLED DEAD, skip
  tf_messages_reply_markup_rows_buttons               <- blocked behind the migration below
  tf_saved_reaction_tags_title                        <- YOUR JOB
  tf_wallpapers_settings                              <- YOUR JOB

WHY THE FIVE ARE DEAD (already settled, do not revisit): the PLURAL family
(tf_messages_entities, tf_messages_media) is live and already modelled. The five
singular tf_message_* tables have NO WRITER -- mirror-catalog.json gives them an
empty "base", so MirrorTableResolver fabricates a column no payload carries and the
dynamic writer never fires. Do NOT create models for them.

YOUR JOB, three deliverables:

1. src/Teleframe/Mirror/Models/TfSavedReactionTagTitle.php -- binds
   tf_saved_reaction_tags_title. NOTE: TfSavedReactionTag was created in an earlier
   wave and takes $primaryKey = 'saved_reaction_tag_id' (its PK is
   (account_id, synthetic)). Read that file FIRST and match its child shape. The
   title table's own PK decides yours -- read the migration, do not assume.
   Add the title() relation on TfSavedReactionTag ONLY IF that class does not
   already declare it; if it does, do not duplicate it.

2. src/Teleframe/Mirror/Models/TfWallpaperSettings.php -- binds
   tf_wallpapers_settings. TfWallpaper itself is bound at
   Schema/Generated/Models/TlWallpaper (a generated model, different namespace) --
   read it before choosing a namespace for yours, and say in your return whether a
   second model for the same parent table is justified or whether the settings
   table should attach elsewhere.

3. ONE migration that fixes the real PK defect:
   2026_09_14_200010_create_tf_messages_tables.php:398 declares parent_position as a
   plain column while the PK at :412 is ['account_id','id','position']. Two buttons
   in one row with equal `position` and different `parent_position` COLLIDE on the
   primary key. Create a NEW migration (do NOT edit the shipped one -- these are
   generated/dial artefacts) that drops the old PK and re-establishes it including
   parent_position, in the repo's migration style. Read a recent migration first
   for naming and style. Use the down() convention the repo uses.

TEMPLATES: src/Teleframe/Mirror/Models/TfSavedReactionTag.php, TfReaction.php,
TfDialogFilterColor.php. Migrations: a recent one under src/Laravel/Migrations/.

HARD CONSTRAINTS
- src/Teleframe/** is STRICTLY ZERO-REGEX: no preg_* anywhere you write.
- Create ONLY the 2 models and 1 migration. Do NOT edit existing models, existing
  migrations, tests, or docs. Do NOT touch TfMessage.php, TfDialogFilter.php,
  TfMessageService.php. Sibling lanes may exist.
- Check each class does not already exist anywhere in src before creating.
- Do NOT commit or push. No database, no .env reads, no Telegram.
- Do NOT create TfMessageReplyMarkupRowsButtons unless your migration lands and
  you then re-run phpstan to prove it is correct; if you skip it, say why.

Verify:
- php -l clean on all 3 files
- `timeout -k 5 600 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` -- paste the REAL tail. State explicitly whether it is [OK] or what remains. Note that a phpstan tail taken while a sibling is writing is only valid for that instant.
- git status --short shows your files plus any sibling work; stage or clean nothing of theirs.

Return: 1) the 3 paths 2) base class and namespace per model with the rule used 3) REAL phpstan tail 4) the migration's before/after PK, and why including parent_position is correct 5) anything not done and why 6) any defect (file:line), not fixed

Evidence before assertions.

I'll start by reading the templates and referenced files.

Now writing the three files.

Now the migration:

Now phpstan:

Done. Evidence below.

## 1) The 3 paths

- `src/Teleframe/Mirror/Models/TfSavedReactionTagTitle.php` (new)
- `src/Teleframe/Mirror/Models/TfWallpaperSettings.php` (new)
- `src/Laravel/Migrations/2026_10_02_000100_fix_tf_messages_reply_markup_rows_buttons_primary_key.php` (new)
- plus one **authorized** edit: `src/Teleframe/Mirror/Models/TfSavedReactionTag.php` (+16/−2) — instruction 1 permitted it only if `title()` was absent; it was absent, so I added the `hasOne` plus the `HasOne` import and corrected the one docblock clause at :23 that claimed the relation "belongs with" the companion model and was therefore stale the moment that model existed. No other existing file touched. Nothing staged, nothing committed, nothing of a sibling's (working tree showed only my 4 paths).

## 2) Base class + namespace per model, with the rule used

Both: `namespace MeRezaRezaei\Teleframe\Mirror\Models` — the repo rule is that all `tf_*` mirror tables are hand-authored there (251 models; **zero** referenced `Schema\Generated\Models` before mine), while generated `Tl*` models are a separate set from the TL-schema generator.

| model | table | base | `$primaryKey` | rule |
|---|---|---|---|---|
| `TfSavedReactionTagTitle` | `tf_saved_reaction_tags_title` | `TfChildModel` + `AccountScoped` | `saved_reaction_tag_id` | real PK is `(account_id, saved_reaction_tag_id)` (migration :119); Eloquent has one key slot, so the non-account half is the surrogate — **identical to the parent's own surrogate** (read from `TfSavedReactionTag.php:51`, not assumed), which makes `belongsTo`/`hasOne` a one-column match on both sides. Not `MirrorChildModel`'s `account_id` default: that would be faithful to nothing and would force a 3-column relation. Matches the `TfAttachMenuBotIcon` precedent (`$primaryKey='bot_id'` + `belongsTo(parent,'bot_id','bot_id')`). |
| `TfWallpaperSettings` | `tf_wallpapers_settings` | `TfChildModel` + `AccountScoped` | `id` | real PK `(account_id, id)` (migration :103), `id` is the wallPaper id → scalar key is faithful, same ruling as `TfDialogFilterColor`. |

**Is a second model for `tf_wallpapers` justified? No.** `tf_wallpapers` is already bound by exactly one class, `\MeRezaRezaei\Teleframe\Schema\Generated\Models\TlWallpaper` (`src/Schema/Generated/Models/TlWallpaper.php:13`, `extends TlAnchorModel`, `$table='tf_wallpapers'`, key `id`). A second hand-authored model for the same table would create two roots for one table with no Eloquent way to choose between them, and the generated one is regenerated deterministically, not authored. So the settings child attaches to the existing binding via `belongsTo(TlWallpaper::class, 'id', 'id')`. The price is one cross-namespace `use` — the first in that directory, and I say so in the class docblock rather than hiding it.

## 3) REAL phpstan tail

```
2026-10-02T09:09:20+02:00  →2026-10-02T09:09:47+02:00

 [OK] No errorsEXIT=0
```

`[OK] No errors`, exit 0, run against the whole of `src` per `phpstan.neon.dist`. Validity caveat: that is a 27-second window and `git status --short` during it showed only my 4 paths — no sibling was writing *in this worktree* at that instant. A sibling in another worktree is not covered by this reading.

`php -l`: clean on all 3 new files plus the edited parent. Zero `preg_*` in anything I wrote (`src/Teleframe/**` is strictly zero-regex).

## 4) Migration before/after PK, and why `parent_position` belongs in it

- **before**: `['account_id','id','position']` — `2026_09_14_200010_create_tf_messages_tables.php:412`, with `parent_position` declared as a *plain column* at :398.
- **after**: `['account_id','id','position','parent_position']`, explicitly named `tf_reply_markup_buttons_pkey`.

The table is a **2-dimensional positioned vector**: `position` is the index *within* a row; `parent_position` says *which row* of `tf_messages_reply_markup_rows` the button hangs under. A button's identity is all three coordinates, so the key must carry all three plus the tenant. With only the first three, two buttons sharing a `position` under the same row collide — and Telegram emits exactly that for an ordinary keyboard built one button per row (every row's lone button at `position 0`).

The defect is **silent, and worse than a lost row**: `MirrorFactWriter::placeRow` reads the *live* PK via `getIndexes()` (`MirrorFactWriter.php:283` and `:342`, which `primaryKeyColumns()` serves) precisely so the writer never guesses a key. It asked the broken table, was told `(account_id, id, position)`, and issued `updateOrInsert` for button #2 — **overwriting** button #1's `text`/`data`/`url` rather than inserting. No migrate-time signal, no startup signal, no SQLSTATE; declared DDL and live DDL agreed with each other and were both wrong. I put that chain in the migration docblock as the reason.

Three decisions recorded there with their evidence:
- **drop + re-add**, not add-index: the declared key is not a superset of the wanted one, so no index can be widened into a different PK.
- **explicit key name**: Laravel's auto-name would be 84 chars; MySQL/Postgres silently truncate identifiers at 64. Old and new names truncate to *different* text (`..._position_primary` vs `..._position_parent_position_primary`), so there is no collision — but an unreadable name is undiagnosable later.
- **no driver branch**: MySQL/Postgres alter in place; SQLite lists `dropPrimary` and `primary` as alter commands (`SQLiteGrammar.php:36`) and `BlueprintState` rebuilds the table with the new key (`BlueprintState.php:204`, `:227`). `dropPrimary()` needs no name on any driver — `MySqlGrammar::compileDropPrimary` and `PostgresGrammar::compileDropPrimary` both ignore the argument (`drop primary key` / `drop constraint <table>_pkey`).
- **re-runnable**: `up()` reads the live key and returns early when it already matches, so a regenerated/patched host is a no-op, not an error.
- **down() convention**: the repo's `down()` returns the schema to the state the migration *found* (`2026_09_26_000100_...:89-105`), so this one restores the narrower3-column key. That deliberately re-introduces the defect on rollback, and the docblock says so rather than pretending otherwise.
- **no generator marker**, spelled out rather than quoted, because `SchemaRegenerator::shipMigrations()` greps for that literal *anywhere* in the file, including inside the comment explaining its absence (same trap documented at `2026_09_26_000100_...:44-49`). Marker-free ⇒ `teleframe:regenerate` warns and **leaves the file alone**, with or without `--prune`.

## 5) Not done, and why

- **`TfMessageReplyMarkupRowsButtons` — not created.** My instruction set contradicts itself: "Create ONLY the 2 models and 1 migration" is unconditional, while the buttons model is permitted only "if your migration lands and you then re-run phpstan to prove it is correct". The unconditional constraint wins; and note the conditional's own logic would not have been satisfied anyway — a phpstan run *before* the model exists cannot prove a file that does not yet exist, it would need a second run after. The migration has landed and is lint- and phpstan-clean, so the blocker named at `TfMessageReplyMarkupRows.php:14-15` ("blocked behind its parent_position migration") is now discharged and that model is unblocked for whoever takes it.
- No commit, no push, no DB, no `.env`, no Telegram. No tests, docs, or existing migrations edited.

## 6) Defects found, not fixed (file:line)

1. **`src/Schema/Mirror/MirrorFactWriter.php:283` + `:342`** — the writer derives its upsert key from the live PK, so *any* table whose shipped PK under-declares its real identity silently overwrites rows instead of failing loudly. My migration fixes one table's instance; the **class** of defect is unfixed: a mismatch between catalog-derived identity and shipped DDL PK is undetectable at write time. An assertion at migration time (resolver key ⊆ live PK columns) would catch the next one.
2. **`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:398`** — the declared column is fine; the defect is the key at :412, corrected forward-only. I did not edit it, per the generated-artefact rule and the instruction.
3. **`src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:14-15`** — that docblock now describes a blocker that no longer exists ("blocked behind its parent_position migration"). Left for the lane that creates the buttons model.
4. **`src/Schema/schema/mirror-catalog.json`** — `tf_saved_reaction_tags_title` and `tf_wallpapers_settings` are absent as top-level keys (only their parents are present); the tables exist solely because `2026_09_29_000100` created them. Consistent with how `MirrorTableResolver` works (parents resolved from the catalog, children derived), so not a live bug — but it means nothing in the catalog asserts those two tables exist.
