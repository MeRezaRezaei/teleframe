CHILD LEVEL: L3. You owe ONE narrow thing: report the exact schema of 3 tables. You MUST NOT write, edit, create or delete ANY file. Read-only reporting task. Do not re-plan, do not widen scope, do not nest further children.

Repo: /home/me/Documents/projects/teleframe

All three tables are in ONE file: src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php

(A) table `tf_store_backup_runs` is NOT in that file — it is src/Laravel/Migrations/2026_09_24_000100_create_tf_store_backup_runs_table.php, Schema::create at line 29 (read the whole file).
(B) table `tf_saved_reaction_tags` — gap file, Schema::create at line 106.
(C) table `tf_wallpapers` — gap file, Schema::create at line 76.

For EACH of the three tables report EXACTLY, verbatim from the source:
1. Every column in declaration order: copy the actual source line verbatim (e.g. `$table->bigInteger('account_id');` or `$table->string('saved_reaction_tag_id', 32);`). Do NOT paraphrase or normalise. Note the Blueprint method used since it determines the cast.
2. Whether `$table->primary([...])` or `->primary()` appears INSIDE the closure, and the exact array contents if so. If NO primary is declared, say "NO PRIMARY DECLARED" explicitly — critical fact.
3. Any `$table->foreign(...)->references(...)` lines verbatim.
4. Any index() / unique() calls verbatim.
5. The verbatim comment/docblock immediately above each Schema::create block.

Also answer these with file:line evidence:
6. Does `tf_store_backup_runs` declare ANY primary key? (docs/schema/model-build-order.md defect 6 claims it declares none — verify or refute.)
7. Does `tf_store_backup_runs` have a column literally named `id`? YES/NO + line.
8. For `tf_saved_reaction_tags`: what is the exact declaration of `saved_reaction_tag_id`? Exact line number and Blueprint method. Same question for the `tf_wallpapers` `id` column.
9. Read lines 1-50 of the gap file and report verbatim what its header comment says about the purpose of this migration and about the 'singular vs plural' duplicate family if it mentions it.
10. Report the full verbatim content of the `tf_saved_reaction_tags` and `tf_wallpapers` Schema::create blocks, every line, so I can cast them without guessing.

CONSTRAINTS:
- Every shell command must carry a real timeout: `timeout -k 5 <secs> <cmd>`.
- Prefer the read tool for reading files.

RETURN FORMAT: plain text report, one section per table, items 1-10 answered, every claim with file:line evidence. No preamble, no summary, no offers of further help. Your ONLY output is the schema report.

I'll read both files in full.

SCHEMA REPORT

================================================================TABLE A — `tf_store_backup_runs`
Source: /home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_24_000100_create_tf_store_backup_runs_table.php
Schema::create at line 29. File is 53 lines total.

1. COLUMNS IN DECLARATION ORDER (verbatim source lines)
   - line 30: `            $table->id();`                      → Blueprint method `id()` (BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - line 31: `            $table->unsignedBigInteger('account_id')->index();`
   - line 32: `            $table->string('bucket', 255)->index();`
   - line 33: `            $table->string('peer_type', 16)->nullable(); // channel|group (wave 2 surfacing)`
   - line 34: `            $table->string('driver', 32);`
   - line 35: `            $table->string('database', 255);`
   - line 36: `            $table->string('object_name', 255);`
   - line 37: `            $table->unsignedBigInteger('bytes');`
   - line 38: `            $table->unsignedInteger('chunks');`
   - line 39: `            $table->string('sha256', 64);`
   - line 40: `            $table->string('mode', 16); // sealed (the only mode in the slice)`
   - line 41: `            $table->string('status', 16)->default('ok'); // ok|queued`
   - line 42: `            $table->bigInteger('heartbeat_at_unix')->nullable();`
   - line 43: `            $table->timestamps();` → Blueprint method `timestamps()` (created_at, updated_at TIMESTAMP nullable)

   Note for casting: there is NO literal `id` column declaration line. `id()` (line 30) synthesizes a column named `id`. Line 43 `timestamps()` synthesizes `created_at` + `updated_at`.

2. PRIMARY KEY
   NO explicit `$table->primary([...])` and NO explicit `->primary()` call appears inside the closure.
   The primary key is IMPLICIT and comes from `$table->id();` at line 30. In Laravel, `Blueprint::id()` is defined as `$this->bigIncrements('id')` — it creates the `id` column and registers it as the auto-incrementing PRIMARY KEY. So the table DOES have a primary key at the database level (single-column `id`, bigint unsigned, auto-increment), but it is NOT declared via `$table->primary(...)`.

3. FOREIGN KEYS
   NONE. No `$table->foreign(...)->references(...)` anywhere in this file (only 53 lines, read in full). The header comment at lines 18-19 states this explicitly: "No FK — a run row is a ledger fact, not a bucket child".

4. INDEX / UNIQUE CALLS (verbatim)
   - line 31 (inline on column): `            $table->unsignedBigInteger('account_id')->index();`   → single-column index `tf_store_backup_runs_account_id_index`
   - line 32 (inline on column): `            $table->string('bucket', 255)->index();`               → single-column index `tf_store_backup_runs_bucket_index`
   - line 45: `            $table->unique(['account_id', 'object_name']);`           → composite unique `tf_store_backup_runs_account_id_object_name_unique`
   No standalone `$table->index([...])` array calls.

5. VERBATIM COMMENT IMMEDIATELY ABOVE THE Schema::create BLOCK
   Lines 9-24, immediately preceding `return new class extends Migration` (line 25) and the closure:

```
/**
 * tf_store_backup_runs (remainder design §6 index rows): the backup run
 * ledger — one row per {account_id, object_name} recording each dump run's
 * identity (bucket, driver, database), the stored object's observed truth
 * (bytes/chunks/sha256/mode — empty until observed on a queue dispatch),
 * status (ok|queued), and the run heartbeat (heartbeat_at_unix, null until
 * the upload is observed). peer_type is the wave-2 surfacing slot
 * (channel|group). A REAL autoincrement id + timestamps, unlike the
 * composite-key state-projection store tables: this ledger is append-only
 * history. No FK — a run row is a ledger fact, not a bucket child (survives
 * bucket reclassification; prune owns retention).
 *
 * Provenance:
 * docs/superpowers/plans/2026-09-24-backup-store-remainder-design.md §6.
 * Migration 2026_09_24_000100 (curated ship dial via teleframe:regenerate).
 */
```

6. DOES `tf_store_backup_runs` DECLARE ANY PRIMARY KEY?
   REFUTE of defect 6's claim, with nuance. There is NO explicit `$table->primary(...)` declaration anywhere in the file — the closure contains only `id()` (line 30), column declarations, two `->index()` inline modifiers (lines 31-32), `timestamps()` (line 43), and `$table->unique([...])` (line 45). So the *explicit declaration* claim in docs/schema/model-build-order.md is technically accurate as written. HOWEVER the defect's implied conclusion — that the table has no primary key — is WRONG: `$table->id();` at line 30 registers an auto-increment primary key on column `id`. The table has a working single-column PK named `id`. The migration's own header comment (line 16) states "A REAL autoincrement id + timestamps, unlike the composite-key state-projection store tables". Verdict: primary key EXISTS (implicit, from `id()` at line 30); only the explicit `primary()` call is absent.

7. DOES `tf_store_backup_runs` HAVE A COLUMN LITERALLY NAMED `id`?
   YES. The resulting column is named `id`, produced by line 30: `            $table->id();`. There is no `$table->bigIncrements('id')` or `$table->integer('id')` text anywhere in the file — the name `id` only appears inside the `id()` Blueprint method. For a cast, treat it as: bigint unsigned, auto-increment, primary key, NOT nullable.

8. (see TABLE B / TABLE C sections below for the analogous questions)

9. (see TABLE B / TABLE C sections below — gap-file header comment)

10. (see TABLE B / TABLE C sections below — full block content)

================================================================
TABLE B — `tf_saved_reaction_tags`
Source: /home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php
Schema::create at line 106. Block spans lines 106-112.

1. COLUMNS IN DECLARATION ORDER (verbatim source lines)
   - line 107: `            $table->unsignedBigInteger('account_id');`        → Blueprint method `unsignedBigInteger`
   - line 108: `            $table->bigInteger('saved_reaction_tag_id');`   → Blueprint method `bigInteger` (SIGNED, no length arg)
   - line 109: `            $table->integer('count')->default(0);`          → Blueprint method `integer` (SIGNED)

2. PRIMARY KEY
   PRESENT, INSIDE the closure. Line 111, verbatim:
   `            $table->primary(['account_id', 'saved_reaction_tag_id']);`
   Exact array contents: `['account_id', 'saved_reaction_tag_id']` — COMPOSITE primary key on (account_id, saved_reaction_tag_id). Note there is NO bare `id` column in this table and no `$table->id()`.

3. FOREIGN KEYS
   NONE. No `$table->foreign(...)->references(...)` in the block (lines 106-112).

4. INDEX / UNIQUE CALLS
   NONE. No `index()`, no `unique()`, no inline `->index()` modifiers. The composite `primary()` at line 111 is the only index-class declaration in the block.

5. VERBATIM COMMENT IMMEDIATELY ABOVE THE Schema::create BLOCK
   NONE — no docblock or comment sits immediately above line 106. The immediately preceding line 105 is blank; line 104 is the closing `});` of the `tf_wallpapers_settings` block. There is no per-table comment anywhere in this file. The only comment in the whole file is the single file-level docblock at lines 8-46 (reproduced verbatim in item 9 below). Each `Schema::create` in this migration is comment-free.

================================================================
TABLE C — `tf_wallpapers`
Source: /home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php
Schema::create at line 76. Block spans lines 76-88.

1. COLUMNS IN DECLARATION ORDER (verbatim source lines)
   - line 77: `            $table->unsignedBigInteger('account_id');`      → `unsignedBigInteger`
   - line 78: `            $table->integer('id');`                        → `integer` (SIGNED) — this IS the literal `id` column
   - line 79: `            $table->text('constructor');`                 → `text`
   - line 80: `            $table->bigInteger('access_hash')->default(0);` → `bigInteger` (SIGNED), default 0
   - line 81: `            $table->text('slug')->default(DB::raw("('')"));` → `text`, default SQL expression `('')`
   - line 82: `            $table->boolean('creator')->default(false);`   → `boolean`
   - line 83: `            $table->boolean('default')->default(false);`   → `boolean`
   - line 84: `            $table->boolean('pattern')->default(false);`   → `boolean`
   - line 85: `            $table->boolean('dark')->default(false);`      → `boolean`

2. PRIMARY KEY
   PRESENT, INSIDE the closure. Line 87, verbatim:
   `            $table->primary(['account_id', 'id']);`
   Exact array contents: `['account_id', 'id']` — COMPOSITE primary key on (account_id, id).

3. FOREIGN KEYS
   NONE. No `$table->foreign(...)->references(...)` in the block (lines 76-88).

4. INDEX / UNIQUE CALLS
   NONE. No `index()`, no `unique()`, no inline modifiers. Only the composite `primary()` at line 87.

5. VERBATIM COMMENT IMMEDIATELY ABOVE THE Schema::create BLOCK
   NONE — line 75 is blank, line 74 is the closing `});` of `tf_story_items`. No per-table comment. The single file-level docblock (lines 8-46) is the only comment.

================================================================
ITEMS ANSWERED GLOBALLY

8a. `tf_saved_reaction_tags` — `saved_reaction_tag_id` exact declaration:
   Line 108: `            $table->bigInteger('saved_reaction_tag_id');`
   Blueprint method: `bigInteger` — SIGNED 64-bit, no length/precision argument, NOT nullable, NO default. It is NOT an autoincrement and carries no `->autoIncrement()`. It is the second column of the composite PK declared at line 111.

8b. `tf_wallpapers` — `id` column exact declaration:
   Line 78: `            $table->integer('id');`
   Blueprint method: `integer` — SIGNED 32-bit, NOT nullable, NO default, NO auto-increment. It is the second column of the composite PK declared at line 87. Note the width mismatch against `account_id` (unsignedBigInteger, 64-bit) — casting `id` as bigint would overstate the column type; the correct cast for `tf_wallpapers.id` is `integer` /32-bit.

9. GAP-FILE HEADER COMMENT (lines 1-50 read; comment is lines 8-46)
   Verbatim, on the migration's purpose:

```
 * NF5 mirror — the catalog tables no shipped migration created.
 *
 * `src/Schema/schema/mirror-catalog.json` declares 36 top-level tables. Until
 * this migration, 27 of them had a `Schema::create` in the shipped set and
 * nine did not: tf_dialog_filters, tf_forum_topics, tf_message_actions,
 * tf_message_entities, tf_message_medias, tf_reactions,
 * tf_saved_reaction_tags, tf_story_items, tf_wallpapers.
```

 On the singular-vs-plural duplicate family — YES, it mentions it, at lines 28-36:

```
 * These nine are NOT the singular/plural twins of the message-scoped children
 * that already ship. The catalog parents are context-free and keyed on a
 * synthetic id (message_entity_id, message_media_id, message_action_id,
 * reaction_id, saved_reaction_tag_id) because their own first base column is a
 * fact, not a Telegram native id; `tf_messages_entities` / `tf_messages_media` /
 * `tf_messages_service_action` are positioned children of `tf_messages` keyed
 * (account_id, id, position). They are different tables with different keys, so
 * the gap is closed by CREATING the catalog tables — never by renaming one into
 * the other, which would silently repoint the writer at the wrong primary key.
```

   Remaining header lines 17-27 (the outage rationale) and 38-45 (the shape contract) read:
```
 * Why that was a production outage and not a cosmetic gap: `MirrorIngesterFactory`
 * resolves a decoded TL constructor to a table name through
 * `MirrorCatalog::tableForCtor()` and inserts with NO existence check, and
 * `MirrorTableResolver` resolves that name to a DDL graph whose column names and
 * primary key are the contract the write path honours. A clean `php artisan migrate`
 * therefore returned green, and the FIRST live update carrying a MessageEntity,
 * Reaction, ForumTopic, StoryItem, Wallpaper, MessageMedia, MessageAction,
 * DialogFilter or SavedReactionTag row died on insert with a no-such-table
 * error — on a host that had been told the install succeeded. There was no
 * migrate-time signal and no startup-time signal, only the first write.
 *
 * Shape contract, identical to the rest of the curated dial: one row per
 * (account_id, <key>), `constructor` as the ctor-name discriminator on every
 * multi-ctor parent, every non-key column type-defaulted so a partial
 * decomposer write (which emits only the columns a given ctor actually carries)
 * still places, and the positioned children carry `position` in their PK.
 * Child tables mirror the catalog's fact decomposition: a scalar/peer FK→
 * reference that resolves to a catalog parent is a row in THAT parent's table,
 * not a table of its own, so only the synthetic-key children are created here.
```
   Lines 1-7 are the `<?php`, blank, and the five `use` imports. Line 47 begins `return new class extends Migration`.

10. FULL VERBATIM BLOCKS

`tf_saved_reaction_tags` — lines 106-112, every line:
```
        Schema::create('tf_saved_reaction_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->bigInteger('saved_reaction_tag_id');
            $table->integer('count')->default(0);

            $table->primary(['account_id', 'saved_reaction_tag_id']);
        });
```

`tf_wallpapers` — lines 76-88, every line:
```
        Schema::create('tf_wallpapers', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->integer('id');
            $table->text('constructor');
            $table->bigInteger('access_hash')->default(0);
            $table->text('slug')->default(DB::raw("('')"));
            $table->boolean('creator')->default(false);
            $table->boolean('default')->default(false);
            $table->boolean('pattern')->default(false);
            $table->boolean('dark')->default(false);

            $table->primary(['account_id', 'id']);
        });
```

================================================================
CAST SUMMARY (evidence-backed, no guessing)

tf_store_backup_runs — PK: `id`, from `id()` at line 30 → bigint unsigned autoincrement. Cast as `int`/`bigint` with `$incrementing = true`, NOT `$fillable`-guarded. `account_id` unsignedBigInteger (line 31). `bytes` unsignedBigInteger (37), `chunks` unsignedInteger (38), `heartbeat_at_unix` bigInteger nullable (42), `created_at`/`updated_at` from `timestamps()` (43). Unique on (account_id, object_name) at line 45.

tf_saved_reaction_tags — NO `id` column. Composite PK (account_id, saved_reaction_tag_id) at line 111. `saved_reaction_tag_id` = signed bigint (line 108). `count` = signed integer, default 0 (line 109). Not incrementing; key is the declared composite.

tf_wallpapers — Composite PK (account_id, id) at line 87. `id` = SIGNED INTEGER / 32-bit (line 78), NOT autoincrement. `access_hash` = signed bigint default 0 (80), `slug` text default `('')` (81), `creator`/`default`/`pattern`/`dark` = booleans default false (82-85), `constructor` = text non-null (79). Not incrementing.
