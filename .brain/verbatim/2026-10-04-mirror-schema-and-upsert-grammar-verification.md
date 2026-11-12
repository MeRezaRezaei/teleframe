You are an L2 verification subagent, level L2. You owe ONE narrow, read-only measurement task and NOTHING else. You must NOT edit, create, commit or delete ANY file in the repository /home/me/Documents/projects/teleframe. If you need a scratch script, write it ONLY under /tmp/tfv-cat/ (create that dir). Do not re-plan, do not widen scope, do not fix anything, do not spawn further subagents. Report findings; do not repair.

## The claim you are verifying (from commit 7c8498c5's message, and repeated in two docblocks)
> "All 36 mirror tables named by mirror-catalog.json were introspected with the very getIndexes() call primaryKeyColumns() makes: 36/36 have a discoverable primary key and 36/36 declare NO non-primary unique index."
> "MySqlGrammar::compileUpsert() discards $uniqueBy entirely and emits `on duplicate key update`, which fires on ANY unique key."

## Task A — verify the 36/36 claim BY EXECUTION
1. Read `src/Schema/schema/mirror-catalog.json` and determine the exact list of table names it declares. Report the count and the list.
2. Execute the WHOLE shipped migration set from `src/Laravel/Migrations/*.php` against a sqlite in-memory connection, using `MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema::capsuleFor(...)` (it takes absolute paths as variadic args). Look at `tests/Store/ShippedStoreSchema.php` and at `tests/Schema/ShipDialGoldenTest.php` for how other tests build the full dial — copy that approach.
3. For EACH catalogued table, call `$db->getSchemaBuilder()->getIndexes($table)` — this is the exact call `MirrorFactWriter::primaryKeyColumns()` makes — and record: does a `primary => true` index exist? Are there any indexes with `unique => true` and `primary !== true`? Report the exact counts.
4. Report the count of catalogued tables that were NOT FOUND in the executed schema at all (a table named in the catalog but absent from the DDL is a distinct finding).
5. Separately, check the FULL executed schema (all tables, not just catalogued ones): how many tables declare a non-primary unique index? List them if any.

## Task B — verify the MySQL grammar claim BY READING THE FRAMEWORK
Read `vendor/laravel/framework/src/Illuminate/Database/Query/Grammars/MySqlGrammar.php::compileUpsert()`. Confirm or refute: (a) does it emit `on duplicate key update`? (b) does it reference `$uniqueBy` at all? Quote the relevant lines with line numbers. Also check `vendor/laravel/framework/src/Illuminate/Database/Query/Grammars/PostgresGrammar.php` and `SQLiteGrammar.php` `compileUpsert()` and state whether each DOES use `$uniqueBy` (i.e. emits `on conflict (target)`), with line numbers.

## Rules
- Every command: `timeout -k 5 <secs> <cmd>` with seconds immediately after the flags.
- Never print any credential, session value, access_hash value, API hash or DB password.
- Never contact Telegram, never read `.env`, never run `artisan teleframe:backfill|migrate:fresh|teleframe:daemon|teleframe:regenerate`.
- Never `git add -A`, never commit anything.

## Return format
1. The catalogued table count + list.
2. Executed-schema results: N/N with primary key; N/N with no non-primary unique index; the names of any catalogued table absent from the DDL.
3. Full-schema non-primary unique index count + names.
4. Task B verdict with quoted lines and file:line for all three grammars.
Keep it under 60 lines.

I'll start by reading the key files.

**Task A — catalog / executed schema**

Framework under test: `laravel/framework` **v13.31.0**.

1. **Catalogued tables: 36** (top-level JSON keys of `src/Schema/schema/mirror-catalog.json`; zero key→`table` field mismatches):
`tf_admin_log_events, tf_attach_menu_bots, tf_bot_apps, tf_bot_infos, tf_bot_inline_results, tf_business_chat_links, tf_channel_participants, tf_chats, tf_dialog_filters, tf_dialogs, tf_documents, tf_encrypted_chats, tf_folders, tf_forum_topics, tf_group_calls, tf_message_actions, tf_message_entities, tf_message_medias, tf_messages, tf_phone_calls, tf_photos, tf_quick_replies, tf_reactions, tf_saved_dialogs, tf_saved_reaction_tags, tf_saved_star_gifts, tf_stars_subscriptions, tf_stars_transactions, tf_sticker_sets, tf_story_items, tf_themes, tf_todo_items, tf_todo_lists, tf_users, tf_wallpapers, tf_web_pages`

2. **Executed-schema results.** All 34 files in `src/Laravel/Migrations/` executed via `ShippedStoreSchema::capsuleFor(...)` against sqlite `:memory:` → **270 tables**.
   - Primary key discoverable: **36/36** (`primary === true` with non-empty `columns`)
   - Non-primary unique index present: **0/36**
   - Catalogued tables absent from the DDL: **0**
   → **CLAIM CONFIRMED** (all three parts).

3. **Full schema (270 tables), non-primary unique indexes: 6**, none of them catalogued:
   - `telegram_accounts` — `(app_id,label)`
   - `telegram_apps` — `(label)`
   - `tf_backfill_cursors` — `(account_id,peer_key)`
   - `tf_store_backup_runs` — `(account_id,object_name)`
   - `tg_update_routing` — `(account_id,peer_type,peer_id)`
   - `tl_user_bindings` — `(tl_user_id,account_id)`
   
   Side finding (not a catalogued table, outside the claim's scope): `tf_ingest_clues` has **no** primary key — the only one of 270 without one.

**Task B — MySQL grammar: CLAIM CONFIRMED**

`vendor/.../Query/Grammars/MySqlGrammar.php:426-449` (`MariaDbGrammar extends MySqlGrammar`, line 9, inherits it):
```
426:    public function compileUpsert(Builder $query, array $values, array $uniqueBy, array $update)
...
436:        $sql .= ' on duplicate key update ';
```
- (a) **Yes** — line 436 emits `on duplicate key update`.
- (b) **No** — `$uniqueBy` occurs exactly once in the whole method: the parameter in the signature at line 426. It is never read in the body (427–449), so the conflict target is *any* unique key, server-chosen.

Contrast — both DO use `$uniqueBy`:
- `PostgresGrammar.php:491` — `$sql .= ' on conflict ('.$this->columnize($uniqueBy).') do update set ';`
- `SQLiteGrammar.php:360` — `$sql .= ' on conflict ('.$this->columnize($uniqueBy).') do update set ';`
- (bonus) `SqlServerGrammar.php:469-473` builds a MERGE `on <uniqueBy cols>` and also uses it.

Scratch script: `/tmp/tfv-cat/probe.php` (read-only; no repo file touched).
