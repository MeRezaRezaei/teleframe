You are an L2 implementer, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow deliverable: exactly ONE new migration file. You must NOT re-plan, MUST NOT widen scope, MUST NOT touch any other file. Every command bounded with `timeout -k 5 <secs>`. Do NOT commit, push, stage, checkout, stash or reset. NO `git add -A`.

## YOU OWN EXACTLY ONE FILE (create it, touch nothing else)
`src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php`

DO NOT edit: `src/Schema/schema/**`, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `tests/**`, `docs/**`, `bin/**`, `composer.json`, `.brain/**`, or any other migration. A concurrent swarm shares this worktree. In particular do NOT touch `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`.

## WHAT THE TABLE IS
Read these first:
- `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php` lines 184-232 (the three tables)
- `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php` around line 159 (the house `->default(DB::raw("('')"))` precedent for a TEXT column)
- `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php` (where the FKs come from — the names are `{child}_bot_parent_fk`)

The three shipped tables, measured on the executed dial:
- `tf_bot_infos` (account_id, id, has_preview_medias) PK(account_id,id)
- `tf_bot_infos_description` (account_id, id, description TEXT) PK(account_id,id), FK `tf_bot_infos_description_bot_parent_fk` -> tf_bot_infos
- `tf_bot_infos_description_photo` (account_id, id, constructor, access_hash, file_reference, date, dc_id, has_stickers) PK(account_id,id), FK `tf_bot_infos_description_photo_bot_parent_fk` -> **tf_bot_infos_description**  (WRONG TARGET)
- `tf_bot_infos_description_document` (account_id, id, constructor, access_hash, file_reference, date, mime_type, size, dc_id) PK(account_id,id), FK `tf_bot_infos_description_document_bot_parent_fk` -> **tf_bot_infos_description**  (WRONG TARGET)

## THE TL EVIDENCE (quote this verbatim in the docblock, with line numbers)
`schema/sources/TL_telegram_v227.tl:697`:
```
botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:flags.1?string description_photo:flags.4?Photo description_document:flags.5?Document commands:flags.2?Vector<BotCommand> menu_button:flags.3?BotMenuButton privacy_policy_url:flags.7?string app_settings:flags.8?BotAppSettings verifier_settings:flags.9?BotVerifierSettings = BotInfo;
```
Verified with the repo's own parser (`MeRezaRezaei\Teleframe\Schema\Generator\TlParser`): `description` -> kind=`scalar` base=`string` cond=`["flags",1]`; `description_photo` -> kind=`ref` base=`Photo` cond=`["flags",4]`; `description_document` -> kind=`ref` base=`Document` cond=`["flags",5]`.

The catalog (`src/Schema/schema/mirror-catalog.json`, entry `tf_bot_infos`, READ ONLY, do not edit) declares in its `children` array: `["description","TEXT NOT NULL"]`, `["description_photo","FK→Photo"]`, `["description_document","FK→Document"]` — i.e. `description_photo`/`description_document` are declared as children of **`tf_bot_infos`**, NOT of any `description` object.

## THE DEFECT, IN ONE LINE
`botInfo.description` is a plain `flags.1?string` SCALAR, so a table that exists only to hold it is a fabricated decomposition of that scalar — and, worse, the two GENUINE unions `description_photo:Photo` / `description_document:Document` were attached to that fabricated table instead of to `tf_bot_infos` where the catalog declares them. The FKs are mis-parented by a NAME-PREFIX COLLISION: `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::reflect()` (see `src/Schema/Mirror/MirrorRelationPlan.php` ~lines 463-481) picks a child parent by LONGEST name prefix, and for `tf_bot_infos_description_photo` the candidate `tf_bot_infos_description` matches before `tf_bot_infos` is ever tried.

## WHAT `up()` MUST DO, IN THIS ORDER
1. `Schema::hasTable('tf_bot_infos')` guard, return early if absent.
2. Add `description` to `tf_bot_infos` — `Schema::hasColumn` guarded (idempotence), `text` + `default(DB::raw("('')"))` (the house precedent, MySQL 8.0.13+ expression default for TEXT).
3. BACKFILL the value from `tf_bot_infos_description` into `tf_bot_infos` BEFORE the table is dropped. Join on `(account_id, id)` — the two tables share the parent's own PRIMARY KEY byte-for-byte. Do it in PHP through the query builder in chunks (NOT raw SQL — see D-032 below). Skip rows whose parent is gone rather than inventing a parent.
4. Re-parent the two children's FKs onto `tf_bot_infos`: drop `{child}_bot_parent_fk` and re-add it on `['account_id','id']` -> `tf_bot_infos(['account_id','id'])` `cascadeOnDelete()`. Do this BEFORE dropping the parent, because the current FK is CASCADE — dropping `tf_bot_infos_description` first would delete the photo/document rows.
5. `Schema::dropIfExists('tf_bot_infos_description');` — as a SEPARATE LITERAL call. NEVER a loop over a constant: `TenantAccountForeignKeyTest::tenantTablesRetiredAfterThePin()` and `CuratedDialMigratesOnMysqlTest::tenantFksRetiredAfterThePin()` scan the migration TEXT for `Schema::drop…('tf_…')`, so a loop matches neither pattern and would silently leave two floors wrong. This repo has been burned by that twice.

## `down()` MUST RESTORE EXACTLY WHAT WAS THERE
Recreate `tf_bot_infos_description` with its columns/PK, re-point the two children's FKs back onto it, and drop `tf_bot_infos.description` (guarded by `Schema::hasColumn`). Idempotent on re-run. Put a 🔴-marked docblock at the FK-restore site saying the restored constraint is the mis-parented one this migration exists to remove.

## HARD CONSTRAINTS (all are load-bearing; this repo has been burned by each)
- **D-032**: emit NO hand-written dialect-specific DDL. No `if isPostgres() ... else ...` — a two-way branch means SQLite receives MySQL-only SQL. Use `Schema::table()`, `Schema::dropIfExists()`, `Schema::hasColumn()`, `Schema::hasTable()` and query-builder backfill only, so the code is valid on MySQL, PostgreSQL and SQLite alike.
- Wrap every command you run in `timeout -k 5 <secs>`.
- NEVER read `.env` or any credential file; never print a secret.
- NEVER run `php artisan migrate`, `migrate:fresh`, `teleframe:regenerate`, `teleframe:backfill`, `teleframe:daemon`.
- PHP 8.3-compatible, `declare(strict_types=1);`, one class per file, matches the style of `src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` (READ it — match its docblock depth, its `return new class extends Migration` shape, its named constants and its comment voice).

## VERIFY BEFORE YOU REPORT (all three, report output verbatim)
1. `timeout -k 5 30 php -l src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php`
2. Write a scratch harness at `/tmp/g2_botfold.php` that boots the shipped migrations on MySQL (`teleframe_track` / password `TrackLocal!2026`, host 127.0.0.1, port 3306, database `teleframe_g2_botfold` — DROP+CREATE it first), applies your migration's `up()`, and prints: the columns of `tf_bot_infos`, the FK list of both children tables, and `Schema::hasTable('tf_bot_infos_description')`. Then run your `down()` and print the same again to prove it round-trips. Do NOT put this harness in the repo — /tmp only.
3. Confirm `grep -c "Schema::dropIfExists('tf_bot_infos_description')" src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php` is >= 1 and that there is NO loop over a constant performing the drop.

## RETURN
- The full file content you wrote (so the parent can read it).
- `php -l` output verbatim.
- The up()/down() harness output verbatim (both halves).
- The drop-literal grep result.
- Anything you found that contradicts the plan above. Do not silently deviate — if you think part of this is wrong, say so and explain, but still write the file as specified unless the deviation is required for correctness.

I'll start by reading the referenced files.

Now I'll write the migration.

Now the harness.

`up()` passes. `down()` hits a real correctness problem — restoring the FK onto an empty table violates MySQL 1452. Fixing the migration:

Now add the 🔴 marker at the FK-restore site in `down()`, then re-run.

Done. One file created, nothing else touched.

## File`src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php` (664 lines) — full content read back above; it is the complete file. Structure: class docblock (TL quote + parser output + catalog entry + prefix-collision mechanism + D-032 + literal-drop rationale + ordering + the `down()`1452 finding), then `return new class extends Migration` with constants `PARENT`, `CHILD`, `FOLDED`, `KEY`, `REPARENTED`, `CONSTRAINT_SUFFIX`, `CHUNK` and methods `up()`, `down()`, `addFoldedColumn()`, `backfillFromChild()`, `reparentChildren()`, `linkChild()`, `declaredConstraint()`, `restoreChildTable()`, `restoreChildRows()`.

## 1. `php -l` (verbatim)

```
No syntax errors detected in src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php
```

Also `vendor/bin/phpstan` level 5 over `src` reports **0** lines mentioning the file.

## 2. Harness output (verbatim, both halves)

Harness at `/tmp/g2_botfold.php` (not in the repo). It drops+creates `teleframe_g2_botfold`, applies all 61 shipped migrations **except** this one (so the BEFORE state is genuine), seeds data, then runs `up()`, re-runs `up()`, `down()`, re-runs `down()`.

```
== database teleframe_g2_botfold dropped + created ==

dial files: 61
== dial applied (this migration's file EXCLUDED) ==

----- BEFORE up() -----
tf_bot_infos columns:
  account_id bigint NOT NULL
  id bigint NOT NULL
  has_preview_medias tinyint NOT NULL DEFAULT '0'
tf_bot_infos_description_photo FKs:
  tf_bot_infos_description_photo_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_photo_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
tf_bot_infos_description_document FKs:
  tf_bot_infos_description_document_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_document_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
hasTable(tf_bot_infos_description) = true

seeded: 2 parents; 2 description rows; 1 photo row; 1 document row

----- AFTER up() -----
tf_bot_infos columns:
  account_id bigint NOT NULL
  id bigint NOT NULL
  has_preview_medias tinyint NOT NULL DEFAULT '0'
  description text NOT NULL DEFAULT '_utf8mb4\'\''
tf_bot_infos_description_photo FKs:
  tf_bot_infos_description_photo_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_photo_bot_parent_fk (account_id,id) -> tf_bot_infos (account_id,id) on_delete=cascade
tf_bot_infos_description_document FKs:
  tf_bot_infos_description_document_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_document_bot_parent_fk (account_id,id) -> tf_bot_infos (account_id,id) on_delete=cascade
hasTable(tf_bot_infos_description) = false

tf_bot_infos.description values:
  id=100 description='first bot'
  id=200 description=''

photo rows surviving: 1
document rows surviving: 1

== up() re-run completed without error ==

----- AFTER up() RE-RUN -----
tf_bot_infos columns:
  account_id bigint NOT NULL
  id bigint NOT NULL
  has_preview_medias tinyint NOT NULL DEFAULT '0'
  description text NOT NULL DEFAULT '_utf8mb4\'\''
tf_bot_infos_description_photo FKs:
  tf_bot_infos_description_photo_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_photo_bot_parent_fk (account_id,id) -> tf_bot_infos (account_id,id) on_delete=cascade
tf_bot_infos_description_document FKs:
  tf_bot_infos_description_document_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_document_bot_parent_fk (account_id,id) -> tf_bot_infos (account_id,id) on_delete=cascade
hasTable(tf_bot_infos_description) = false

----- AFTER down() -----
tf_bot_infos columns:
  account_id bigint NOT NULL
  id bigint NOT NULL
  has_preview_medias tinyint NOT NULL DEFAULT '0'
tf_bot_infos_description_photo FKs:
  tf_bot_infos_description_photo_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_photo_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
tf_bot_infos_description_document FKs:
  tf_bot_infos_description_document_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_document_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
hasTable(tf_bot_infos_description) = true

== down() re-run completed without error ==

----- AFTER down() RE-RUN -----
tf_bot_infos columns:
  account_id bigint NOT NULL
  id bigint NOT NULL
  has_preview_medias tinyint NOT NULL DEFAULT '0'
tf_bot_infos_description_photo FKs:
  tf_bot_infos_description_photo_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_photo_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
tf_bot_infos_description_document FKs:
  tf_bot_infos_description_document_acc_tenant_fk (account_id) -> telegram_accounts (user_id) on_delete=cascade
  tf_bot_infos_description_document_bot_parent_fk (account_id,id) -> tf_bot_infos_description (account_id,id) on_delete=cascade
hasTable(tf_bot_infos_description) = true

----- RESTORED tf_bot_infos_description -----
  account_id bigint NOT NULL
  id bigint NOT NULL
  description text NOT NULL
  PRIMARY (account_id,id)
  restored rows: id=100 description='first bot'  id=200 description=''```

Round-trips byte-for-byte: the photo/document rows **survive** `up()` (proving re-parenting happened before the CASCADE drop), the restored table's columns and PK match `2026_09_14_200041`, and the data comes back.

## 3. Drop-literal grep

```
$ grep -c "Schema::dropIfExists('tf_bot_infos_description')" … →  1
$ grep -nE "^ *[A-Za-z\$_]*Schema::drop" …
356:        Schema::dropIfExists('tf_bot_infos_description');
```

Exactly one executable drop, a literal, no loop, no `self::CONST` form.

## Deviations and findings

**1. `down()` needed an extra step the plan did not include — REQUIRED for correctness.** The plan's `down()` (recreate table → re-point FKs → drop column) **fails on MySQL** with error 1452:

```
Cannot add or update a child row: a foreign key constraint fails
(`teleframe_g2_botfold`.`#sql-85d_5b7a5`,
 CONSTRAINT `tf_bot_infos_description_photo_bot_parent_fk`
 FOREIGN KEY (`account_id`,`id`) REFERENCES `tf_bot_infos_description` …)
```

`up()` moves the constraint, not the children, so the child rows are still present when the recreated parent table is empty. I added `restoreChildRows()` — a batched PHP copy of `tf_bot_infos.description` back into the recreated table, between the CREATE and the re-parenting. Without it `down()` cannot restore the constraint at all. This also makes `down()` a true data inverse rather than a structural one.

**2. Two of the backfill guards are unreachable on the shipped dial** (kept anyway, documented as defence in depth):
- the child's own `description` is already `TEXT NOT NULL` (Laravel's `text()` is NOT NULL by default), so a NULL never reaches the backfill — MySQL raises 1048 on the insert;
- the `{child}_bot_parent_fk` is enforced, so an **orphan child row cannot be inserted at all** (MySQL raises 1452). I had planned to seed one to exercise the skip branch; the engine refused it.

**3. Path correction in the plan:** the TL file is at `schema/sources/TL_telegram_v227.tl`, **not** `src/Schema/schema/sources/…` (the latter does not exist).

**4. A test the parent must own — NOT mine to touch.** `CuratedDialMigratesOnMysqlTest::expectedRootTables()` scrapes every `Schema::create('tf_…')` out of the dial and asserts each exists after the run, minus `self::DROPPED_BY_THE_DIAL`. `tf_bot_infos_description` is created by `2026_09_14_200041` and dropped by my file, so `test_the_whole_shipped_dial_migrates_on_mysql` will fail with `tf_bot_infos_description must exist on MySQL after the full dial` until `'tf_bot_infos_description'` is added to `DROPPED_BY_THE_DIAL` in `tests/MySql/CuratedDialMigratesOnMysqlTest.php`. My literal drop satisfies `tablesDroppedBy()`, so it is already counted correctly by both reconciliations — only the list entry is missing, and that file is outside my write-set.

**5. Non-blocking:** the SQLite floor `tenantTablesRetiredAfterThePin()` counts generically, so the literal drop is picked up there without a list edit; the MySQL floor uses `assertGreaterThanOrEqual`, so the extra retirement does not by itself break it.

Scratch database `teleframe_g2_botfold` and the scratch harness `/tmp/g2_botfold.php` are left in place as evidence; neither is in the repo. Nothing was staged, committed, or reset.
