You are an L3 measurement agent. Repo: /home/me/Documents/projects/teleframe. Do NOT write any file. Do NOT edit anything. Do NOT commit. Do NOT connect to any database. Do NOT read any .env file or credentials. Do NOT run migrations. Do NOT run the test suite, composer verify, or phpstan.

TASK: Measure the foreign-key graph declared in this repo's migrations and in its Eloquent models. Return precise, cited data.

STEP 1 — FK definitions. Read these files and extract EVERY `foreign(...)` / `foreignId(...)->constrained(...)` / `references(...)` declaration verbatim, with file path and line numbers:
- src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php  (read this COMPLETELY and carefully — it is the backbone)
- Also grep the whole src/Laravel/Migrations/ directory for inline `->constrained(` and `->foreign(` declarations that live in the same file as a `Schema::create` (i.e. inline FKs, not only the dedicated FK file).

Produce a table with one row per declared FK:
| child_table | child_column | parent_table | parent_column | on_delete | file:line |

STEP 2 — The declared-column cross-check (this is the most important part).
For EVERY row in STEP 1, verify the child column ACTUALLY EXISTS in the migration that creates that table, and the parent table+column actually exist in the migration that creates it. Use grep/glob over src/Laravel/Migrations/ to find the `Schema::create('X'` and its `->string('col'` / `->unsignedBigInteger('col'` / `->integer('col'` declarations.
Report explicitly, as a DEFECT LIST:
- Every FK declared on a column that DOES NOT EXIST in the child table's create migration (file:line of the FK, file:line proving the column is absent).
- Every FK whose parent table is never created by any migration (NO SUCH TABLE).
Be rigorous and do not guess. Quote the line numbers you based each verdict on.

STEP 3 — Key tables with no FK at all.
Using the same technique, determine whether ANY migration declares a foreign key pointing AT each of these parent tables: tf_messages, tf_users, tf_chats, tf_channels, tf_dialogs, tf_update. Answer per table: how many FKs point at it (count), or ZERO.

STEP 4 — Eloquent model relations.
Look at src/Teleframe/Mirror/Models/. Read MirrorChildModel.php fully (it is the base class) and TfMessage.php fully. Then grep the whole models directory for `public function ` declarations that are Eloquent relations — i.e. methods named hasOne, hasMany, belongsTo, belongsToMany, morphOne, morphMany, or any method whose body calls `hasOne(`/`hasMany(`/`belongsTo(`.
Report:
- How many models in the directory declare ANY belongsTo/hasOne/hasMany relation. List each model that declares at least one, with the method name and file:line.
- How many models declare NONE.
- Specifically for TfMessage, TfUser, TfChat, TfChannel, TfDialog, TfUpdate: list every relation method they declare with file:line, or state "NO RELATIONS DECLARED".
- What key/primary-key and any `$incrementing`/`$primaryKey` overrides MirrorChildModel sets (quote the file:line).

CONSTRAINTS:
- Bound EVERY command with a timeout, e.g. `timeout -k 5 30 grep ...`. Never run an unbounded command.
- No database, no .env, no credentials, no network, no Telegram.
- Read-only. You produce NUMBERS and CITATIONS, nothing else.

RETURN FORMAT (be exhaustive, cite file:line for every single fact):
A) STEP 1 full FK table.
B) STEP 2 defect list (declared-FK-on-missing-column, and FK-to-nonexistent-table). If a list is empty, say EMPTY and say what you checked.
C) STEP 3 per-parent-table FK inbound counts for the six named tables.
D) STEP 4 model relation inventory + MirrorChildModel key config.
E) Anything you could NOT determine and exactly why.
Do not summarise away the numbers — I need the raw counts and the raw citations.

I'll start by reading the backbone FK migration file completely.

## Objective
- Measure every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exhaustive counts and exact `file:line` citations.
- Cross-check FK child/parent columns, identify defects, count inbound FKs for six named tables, and inventory model relations.

## Important Details
- Read-only task: do not write/edit files, commit, connect to databases, read `.env` or credentials, run migrations, use network/Telegram, or run the test suite, `composer verify`, or `phpstan`.
- Every shell command must be bounded, e.g. `timeout -k 5 30 grep ...`.
- Required final sections: A) full FK table; B) defect list; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, `tf_update`; D) model relation inventory and `MirrorChildModel` key config; E) anything undetermined.
- Required citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Must prove absent child columns from the table-create migration, not infer absence without checking.
- Directory contains 32 migration files.
- No files have been changed.

## Work State
### Completed
- Started reading `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`; displayed content was truncated after line 32, so complete extraction is not yet verified.
- Listed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`; confirmed the backbone migration and table-create migrations exist.

### Active
- Beginning Step 1: exhaustive extraction of dedicated and inline FK declarations with line numbers.
- Need inspect create migrations for every child and parent table.
- Need inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` for relation methods and model key configuration.

### Blocked
- The initial backbone-file tool output was truncated, so its actual FK declarations below line 32 still require a bounded, chunked read.

## Next Move
1. Read the backbone migration completely in bounded numbered chunks, then run bounded searches for `->foreign(`, `->constrained(`, and `->references(` across `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`.
2. Extract every `Schema::create('X'` and relevant column declaration, build Step 1/Step 2 evidence, then inventory `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` and calculate inbound counts.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: backbone dedicated FK migration; must be read completely.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: source for all create-table, column, inline FK, and `references(...)` declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: likely creates `tf_update`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model; must be read fully for key and relation configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: must be read fully and its relations reported.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Measure every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exhaustive counts and exact `file:line` citations.
- Cross-check FK child/parent columns, identify defects, count inbound FKs for six named tables, and inventory model relations.

## Important Details
- Read-only task: do not write/edit files, commit, connect to databases, read `.env` or credentials, run migrations, use network/Telegram, or run the test suite, `composer verify`, or `phpstan`.
- Every shell command must be bounded, e.g. `timeout -k 5 30 grep ...`.
- Required final sections: A) full FK table; B) defect list; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, `tf_update`; D) model relation inventory and `MirrorChildModel` key config; E) anything undetermined.
- Required citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Must prove absent child columns from the table-create migration, not infer absence without checking.
- Directory contains 32 migration files.
- No files have been changed.

## Work State
### Completed
- Ran a bounded declaration search across `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` for `->foreign(`, `->constrained(`, and `->references(`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares at least:
  - `['account_id', 'id'] -> ['account_id', 'id']` at lines 47–48.
  - `['account_id', 'id'] -> ['account_id', 'id']` at lines 54–55.
  - `['account_id', 'channel_id'] -> ['account_id', 'id']` at lines 61–62.
- Confirmed inline composite FKs in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php` at lines 53–54, 71–72, and 91–92; child-table names still need extraction.
- Confirmed an inline scalar FK in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; output was truncated before all declarations could be catalogued.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` contains a comment stating no `->foreign()` is declared, not an actual declaration.
- Began reading the backbone FK migration; displayed content remained truncated after line 32.

### Active
- Exhaustively extracting dedicated and inline FK declarations with line numbers; the prior grep used `head -100`, so its results are not exhaustive.
- Inspecting create migrations for every child and parent table to verify child columns and parent key shapes.
- Inspecting `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` for relation methods and model key configuration.

### Blocked
- Full content of `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` beyond the displayed portion remains unverified because the read output was truncated.
- The initial grep output was truncated and capped by `head -100`; all migration declarations and line ranges must be recovered with bounded chunked commands.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` completely in bounded numbered chunks, then rerun declaration searches without losing results to truncation.
2. Extract every `Schema::create('X'`, relevant column declaration, FK action, and `references(...)`; inspect the model directory, then calculate inbound counts and compile the required final sections.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: dedicated cross-domain FK migration; partially verified.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline participant FKs beginning at line 84.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: comment at line 66 notes no `->foreign()` declaration.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: source for all create-table, column, inline FK, and `references(...)` declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: likely creates `tf_update`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model; must be read fully for key and relation configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: must be read fully and its relations reported.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only analysis. First, the full backbone migration and the model inventory, in parallel.

## Objective
- Measure every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exhaustive counts and exact `file:line` citations.
- Cross-check FK child/parent columns, identify defects, count inbound FKs for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`, and inventory model relations.

## Important Details
- Read-only task: do not write/edit files, commit, connect to databases, read `.env` or credentials, run migrations, use network/Telegram, or run the test suite, `composer verify`, or `phpstan`.
- Bound every shell command, e.g. `timeout -k 5 30 ...`.
- Required final sections: A) full FK table; B) defect list; C) inbound counts for the six named tables; D) model relation inventory and `MirrorChildModel` key configuration; E) anything undetermined.
- Required FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Prove absent child columns from the relevant table-create migration; do not infer absence without checking.
- The dedicated FK migration deliberately excludes polymorphic `peer_type`/`peer_id` pairs and describes app-level enforcement through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- No files have been changed.

## Work State
### Completed
- Confirmed the migration directory contains 32 files.
- Ran a bounded search for `->foreign(`, `->constrained(`, and `->references(`; results were not exhaustive because the earlier command used `head -100`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `['account_id', 'id'] -> ['account_id', 'id']` at lines 47–48.
  - `['account_id', 'id'] -> ['account_id', 'id']` at lines 54–55.
  - `['account_id', 'channel_id'] -> ['account_id', 'id']` at lines 61–62.
- Confirmed the dedicated migration comments identify the first two children as `tf_messages_media` and `tf_messages_entities`, both cascading from `tf_messages`, and the third as `tf_channel_participants` referencing `tf_channels` with `RESTRICT`.
- Confirmed inline composite FKs in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php` at lines 53–54, 71–72, and 91–92; exact child tables/columns still require extraction.
- Confirmed an inline scalar FK in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; its complete declaration remains uncatalogued.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` is declared; it is not an FK declaration.
- Began rereading the dedicated FK migration; tool output remained truncated after line 32, with line 33 partial.

### Active
- Exhaustively extracting every dedicated and inline FK declaration, action, child column, parent column, and exact line range.
- Inspecting create migrations to verify every child column and parent key shape, including deliberately absent columns.
- Inspecting `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` for all relation methods and model key configuration; this work has not yet begun.
- Calculating inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`.

### Blocked
- Full content of `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` remains unverified beyond the displayed portion because the command output was truncated after line 32.
- The initial declaration search was capped by `head -100`; exact migration-wide counts are not yet available.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` in smaller bounded numbered chunks, then rerun declaration searches without lossy `head` truncation.
2. Extract each `Schema::create` table’s relevant columns and FKs, inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`, then compile inbound counts and the required final report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: source for all migration-declared FKs.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: dedicated cross-domain FK migration; three declarations confirmed.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84; `tf_channel_participants` creation source.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: likely creates `tf_update`/`tf_updates`; must verify exact name.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: line 66 explicitly notes no declared FK.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key and relation configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Exhaustively measure every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exact `file:line` citations.
- Cross-check child/parent columns, defects, inbound FK counts for six named tables, and model relations.

## Important Details
- Read-only investigation: do not edit files, commit, access `.env`/credentials/databases/network/Telegram, run migrations, the test suite, `composer verify`, or `phpstan`.
- Bound shell commands with timeouts, e.g. `timeout -k 5 30 ...`.
- Final report must include: A) full FK table; B) defects; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`; D) Eloquent relation inventory and `MirrorChildModel` key configuration; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Verify absent child columns in the relevant create migration; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is via `MirrorFactWriter fkClues` and `PeerShapeTool`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files.
- Replaced the earlier `head -100`-capped search with a complete bounded search:
  - Broad FK/action-method occurrence count: 372.
  - `->foreign(`, `->constrained(`, and `->references(` line count by file totals 76 across 11 files; this is not yet a validated declaration count.
  - Per-file counts: users 1, documents 6, photos 4, web pages 2, sticker sets 10, updates 11, channel participants 9, misc 22, dedicated FK migration 6, store 4, message search 1.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` is 82 lines and declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed inline composite FK declarations in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php` at lines 53–54, 71–72, and 91–92; full table/column details remain to extract.
- Confirmed an inline scalar FK in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; full declaration remains to extract.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Extracting and validating every dedicated and inline FK declaration, action, child column, parent column, and exact line range.
- Inspecting create migrations to verify all child columns and parent key shapes, including deliberately absent columns.
- Inventorying relation methods and model key configuration under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`; not yet started.
- Calculating inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`.

### Blocked
- Latest display of `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` was truncated around line 32, although its three declarations are already confirmed.
- The complete-search counts include method occurrences/comments and have not yet been converted into a validated FK inventory.

## Next Move
1. Read the dedicated FK migration and every flagged migration in smaller numbered chunks, then correlate each declaration with its `Schema::create` table definition.
2. Inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`, compute the six inbound counts, and compile the required report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK source files.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: dedicated cross-domain FK migration with three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: likely creates `tf_update`; exact table name and FKs require verification.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84 and creates `tf_channel_participants`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: line 66 documents the absence of a declared FK.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Exhaustively inventory every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exact `file:line` citations.
- Validate child/parent columns and actions, identify defects, calculate inbound FK counts for six named tables, and inspect `MirrorChildModel` key configuration.

## Important Details
- Read-only investigation: do not edit files, commit, access `.env`/credentials/databases/network/Telegram, run migrations/tests, `composer verify`, or `phpstan`.
- Bound shell commands with timeouts, e.g. `timeout -k 5 30 ...`.
- Required report: A) full FK table; B) defects; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`; D) Eloquent relation inventory and `MirrorChildModel` key configuration; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Verify child columns in each relevant `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `->foreign(`, `->constrained(`, and `->references(` occur 76 times across 11 files, pending declaration-level validation.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed inline composite FK declarations in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php` at lines 53–54, 71–72, and 91–92; declaration details still require extraction.
- Confirmed inline scalar FK in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; declaration details still require extraction.
- Confirmed `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25` via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.
- The latest broad grep output was truncated and also showed numerous composite `$table->primary(...)` declarations, not FKs.

### Active
- Extract and validate every dedicated and inline FK declaration, action, child column, parent column, and exact line range.
- Inspect create migrations to verify all child columns and parent key shapes, including deliberately absent columns.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`.
- Compile the required final report.

### Blocked
- No hard blocker; truncated command output must be replaced with smaller bounded, numbered reads.

## Next Move
1. Read the dedicated FK migration and every flagged migration in small numbered chunks, then correlate each declaration with its `Schema::create` definition.
2. Inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`, calculate the six inbound counts, and compile the report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible additional relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with requested inbound count for `tf_update`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84 and creates `tf_channel_participants`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: dedicated FK migration with three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: line 66 documents the absence of a declared FK.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Exhaustively inventory every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`, with exact `file:line` citations.
- Validate child/parent columns and actions, identify defects, calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_update`, and inspect `MirrorChildModel` key configuration.

## Important Details
- Read-only investigation: do not edit files, commit, access `.env`/credentials/databases/network/Telegram, run migrations/tests, `composer verify`, or `phpstan`.
- Bound shell commands with timeouts, e.g. `timeout -k 5 30 ...`.
- Required report: A) full FK table; B) defects; C) six inbound counts; D) Eloquent relation inventory and `MirrorChildModel` key configuration; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Verify child columns in each relevant `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested inbound-count identifier `tf_update` means migration table `tf_updates`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `->foreign(`, `->constrained(`, and `->references(` occur 76 times across 11 files, pending declaration-level validation.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite PK `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has `account_id`, `id`, `position`; composite PK at line 52; inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite PK at line 70; inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite PK at line 90; inline composite FK at lines 91–92.
  - Parent tables and `on_delete` actions for these three inline declarations still require extraction.
- Confirmed inline scalar FK in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; declaration details still require extraction.
- Confirmed `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25` via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Extract and validate every dedicated and inline FK declaration, action, child column, parent column, and exact line range.
- Inspect create migrations to verify all child columns and parent key shapes, including deliberately absent columns.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` key configuration.
- Calculate inbound FK counts for the six requested parent tables.
- Compile the required final report.

### Blocked
- No hard blocker; latest broad document-migration output was truncated and must be replaced with smaller bounded, numbered reads.

## Next Move
1. Read the dedicated FK migration and each flagged migration in small numbered chunks, then correlate every FK with its `Schema::create` definition.
2. Inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`, calculate the six inbound counts, and compile the report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with requested `tf_update` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: flagged for FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the investigation.

## Objective
- Produce an exhaustive, citation-exact audit of all migration-declared foreign keys and Eloquent relations in `/home/me/Documents/projects/teleframe`.
- Validate columns/actions, identify defects, calculate inbound FK counts for six tables, inspect `MirrorChildModel`, and report unresolved items.

## Important Details
- Investigation is read-only: do not edit files, commit, access `.env`/credentials/databases/network/Telegram, run migrations/tests, `composer verify`, or `phpstan`.
- Bound shell commands with timeouts, e.g. `timeout -k 5 30 ...`; broad output was truncated, so use small numbered reads.
- Final report must contain: A) full FK table; B) defects; C) six inbound counts; D) Eloquent relations and `MirrorChildModel` keys; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Verify every child column in its `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences.
- Ran `timeout -k 5 30 rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort`: 76 matching lines across 11 files.
- Per-file matching-line counts:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Latest broad search surfaced declaration starts at:
  - `2026_09_14_200021_create_tf_photos_tables.php:39-40,59-60`
  - `2026_09_14_200022_create_tf_web_pages_tables.php:30-31`
  - `2026_09_20_000100_create_tf_store_tables.php:46-47,66-67`
  - `2026_09_14_200050_create_tf_misc_tables.php:45-46,83-84,98` (remainder truncated)
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`: `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite PK `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has `account_id`, `id`, `position`; composite PK at line 52; inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite PK at line 70; inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite PK at line 90; inline composite FK at lines 91–92.
- Confirmed an inline scalar FK call at `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Extract and validate every inline and dedicated FK declaration, including exact child columns, parent columns, actions, and line ranges.
- Inspect create migrations to verify all child and parent key shapes, including deliberately absent columns.
- Extract document FK parents/actions and the scalar channel-participant FK details.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
- Compile the required final report.

### Blocked
- No hard blocker; broad `rg` output was truncated and must be replaced with smaller bounded numbered reads.

## Next Move
1. Read each flagged migration in small numbered chunks and correlate every FK with its `Schema::create` definition and parent key.
2. Inspect `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`, calculate the six inbound counts, and compile the report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with requested `tf_update` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit. Reading the flagged migrations in parallel.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`.
- Validate child/parent columns and actions, identify defects, compute inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`, inspect `MirrorChildModel`, and report unresolved items.

## Important Details
- Continue autonomously while the next steps are clear; ask for clarification only if blocked or uncertain.
- Investigation is read-only: do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Bound shell commands, e.g. `timeout -k 5 30 ...`; use small numbered reads because large outputs were truncated.
- Final report must include: A) full FK table; B) defects; C) six inbound counts; D) Eloquent relations and `MirrorChildModel` keys; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Verify every child column in its `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means the migration table `tf_updates`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort` found 76 matching lines across 11 files.
- Per-file matching-line counts:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- The dedicated migration documents that `tf_messages_media` and `tf_messages_entities` use `(account_id, id)` as an inline parent key, with no separate `message_id`; polymorphic peer pairs and additional media-to-document/photo links are deliberately not declared there.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`: `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite primary key `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has composite primary key at line 52 and an inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite primary key at line 70 and inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite primary key at line 90 and inline composite FK at lines 91–92.
- Partially confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` has composite primary key `['account_id', 'id']` at line 24.
  - `tf_photos_sizes` has composite primary key `['account_id', 'id', 'position']` at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, at lines 39–42.
- Confirmed an inline scalar FK call at `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:84`; exact child/parent/action details remain to extract.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Read and validate every remaining inline and dedicated FK declaration, including exact child columns, parent columns, actions, and line ranges.
- Inspect parent creation migrations and all `Schema::create` definitions to verify key shapes, nullability, unsignedness, and compatibility.
- Finish validating document and photo FK actions, plus the scalar channel-participant FK.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
- Compile the required final report and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Large `Read` results are truncated; continue with small numbered chunks and bounded commands.

## Next Move
1. Read the remaining flagged migrations and parent schemas in small chunks, correlating every FK with its `Schema::create` definition and exact action.
2. Inventory Mirror model relations and `MirrorChildModel` keys, calculate the six inbound counts, then compile the final audit.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed `tf_photos_sizes` FK at lines 39–42; remaining declarations require validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with the requested `tf_update`/`tf_updates` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FK at line 84.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit — extracting exact FK lines with context from the remaining flagged migrations.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`.
- Report all FKs and defects, inbound FK counts for six requested tables, relation/`MirrorChildModel` keys, and unresolved items.

## Important Details
- Continue autonomously while next steps are clear; ask for clarification only if blocked or uncertain.
- Read-only audit: do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because large output is truncated.
- Final report must include: A) full FK table; B) defects; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`; D) Eloquent relations and `MirrorChildModel` keys; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Validate every child column in its `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort` found 76 matching lines across 11 files:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed the dedicated migration documents that `tf_messages_media` and `tf_messages_entities` use `(account_id, id)` as an inline parent key, with no separate `message_id`; polymorphic peer pairs and additional media-to-document/photo links are deliberately not declared there.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`: `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite primary key `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has composite primary key at line 52 and an inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite primary key at line 70 and inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite primary key at line 90 and inline composite FK at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` has composite primary key `['account_id', 'id']` at line 24.
  - `tf_photos_sizes` has composite primary key `['account_id', 'id', 'position']` at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, at lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.
- Recent bounded searches located additional declarations:
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite `foreign(['account_id', 'bucket'])`/`references(['account_id', 'bucket'])` at lines 46–47 and 66–67; parent table/action still need extraction.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: scalar `account_id` FKs with `cascadeOnDelete()` at lines 46 and 248; composite `(account_id, seq, position)` FK/reference/action blocks at lines 96–99, 257–260, and 269–272; complete parent tables and actions remain to correlate.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite `foreign(['account_id', 'id'])`/`references(['account_id', 'id'])` blocks beginning at lines 41, 59, 72, 85, and 98; exact parent tables/actions remain to extract.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: scalar `account_id -> telegram_accounts.id` with `cascadeOnDelete()` at lines 84, 157, and 197; another composite FK begins at line 240 but output was truncated.

### Active
- Read and validate every remaining inline and dedicated FK declaration, including exact child columns, parent columns, actions, nullability, unsignedness, and key compatibility.
- Inspect parent creation migrations and all relevant `Schema::create` definitions.
- Finish validating document/photo FK actions and the scalar/composite channel-participant FKs.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
- Compile the required final report and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Large command output is truncated; continue with small numbered chunks and bounded searches.

## Next Move
1. Read the remaining flagged migrations and parent schemas in small chunks, correlating each FK with its `Schema::create` definition and exact action.
2. Inventory Mirror model relations and `MirrorChildModel` keys, calculate the six inbound counts, and compile the final audit.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed `tf_photos_sizes` FK at lines 39–42; remaining declarations require validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite declarations beginning at lines 41, 59, 72, 85, and 98.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with the requested `tf_update`/`tf_updates` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FKs at lines 84, 157, 197, and a composite FK beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue the audit by extracting the exact FK blocks from the remaining flagged migrations.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`.
- Report all FKs and defects, inbound FK counts for six requested tables, relation/`MirrorChildModel` keys, and unresolved items.

## Important Details
- Continue autonomously while next steps are clear; ask for clarification only if blocked or uncertain.
- Read-only audit: do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because large output is truncated.
- Final report must include: A) full FK table; B) defects; C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`; D) Eloquent relations and `MirrorChildModel` keys; E) undetermined items.
- FK citation format: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
- Validate every child column in its `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort` found 76 matching lines across 11 files:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed the dedicated migration documents that `tf_messages_media` and `tf_messages_entities` use `(account_id, id)` as an inline parent key, with no separate `message_id`; polymorphic peer pairs and additional media-to-document/photo links are deliberately not declared there.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`: `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite primary key `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has composite primary key at line 52 and an inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite primary key at line 70 and inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite primary key at line 90 and inline composite FK at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` has composite primary key `['account_id', 'id']` at line 24.
  - `tf_photos_sizes` has composite primary key `['account_id', 'id', 'position']` at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, at lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.
- Located additional declarations:
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite child/parent columns `['account_id', 'bucket']` at lines 46–47 and 66–67; exact parent tables/actions still need continuation-line validation.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: composite child/parent columns `['account_id', 'id']` begins at lines 30–31; exact parent table/action still need validation.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite `foreign(['account_id', 'id'])`/`references(['account_id', 'id'])` blocks begin at lines 41, 59, 72, 85, and 98; exact parent tables/actions remain to extract.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: scalar `account_id` FKs with `cascadeOnDelete()` at lines 46 and 248; composite `(account_id, seq, position)` FK/reference/action blocks at lines 96–99, 257–260, and 269–272; complete parent tables/actions remain to correlate.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: scalar `account_id -> telegram_accounts.id` with `cascadeOnDelete()` at lines 84, 157, and 197; a composite FK begins at line 240.

### Active
- Read and validate every remaining inline and dedicated FK declaration, including exact child columns, parent columns, actions, nullability, unsignedness, and key compatibility.
- Inspect parent creation migrations and all relevant `Schema::create` definitions.
- Finish validating document/photo FK actions and scalar/composite channel-participant FKs.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
- Compile the required final report and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Large grep/read output ends in `[truncated]`; continue with small numbered chunks and bounded searches.

## Next Move
1. Read the remaining flagged migrations and parent schemas in small chunks, correlating each FK with its `Schema::create` definition and exact action.
2. Inventory Mirror model relations and `MirrorChildModel` keys, calculate the six inbound counts, and compile the final audit.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed `tf_photos_sizes` FK at lines 39–42; remaining declarations require validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: flagged FK at lines 30–31.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite declarations beginning at lines 41, 59, 72, 85, and 98.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with the requested `tf_update`/`tf_updates` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FKs at lines 84, 157, 197, and a composite FK beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of every migration-declared foreign key and Eloquent relation in `/home/me/Documents/projects/teleframe`.
- Report the complete FK table, defects, inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`, Eloquent relation and `MirrorChildModel` keys, and unresolved items.

## Important Details
- Continue autonomously while next steps are clear; ask for clarification only if blocked or unsure.
- Read-only audit only: do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because large output is truncated.
- Final report must include:
  - A) full FK table in format `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
  - B) defects.
  - C) inbound counts for the six requested tables.
  - D) Eloquent relations and `MirrorChildModel` keys.
  - E) undetermined items.
- Validate every FK child column in its `Schema::create`; do not infer absence without checking.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence counts include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- No files have been changed.
- Latest output truncation requires small continuation reads for incomplete files.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files and enumerated them.
- Broad search found 372 FK/action-related method occurrences; `rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort` found 76 matching lines across 11 files:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` declares:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed the dedicated migration documents that `tf_messages_media` and `tf_messages_entities` use `(account_id, id)` as the inline parent key, with no separate `message_id`; polymorphic peer pairs and additional media-to-document/photo links are deliberately not declared there.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`: `telegram_accounts.app_id -> telegram_apps.id`, `SET NULL`, via `nullable()->constrained('telegram_apps')->nullOnDelete()`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite primary key `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` has composite primary key at line 52 and an inline composite FK at lines 53–54.
  - `tf_documents_thumbs` has composite primary key at line 70 and inline composite FK at lines 71–72.
  - `tf_documents_video_thumbs` has composite primary key at line 90 and inline composite FK at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` has composite primary key `['account_id', 'id']` at line 24.
  - `tf_photos_sizes` has composite primary key `['account_id', 'id', 'position']` at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, at lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.
- Validated `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`:
  - `tf_web_pages` defines `account_id` as `unsignedBigInteger`, `id` as `bigInteger`, and composite primary key `['account_id', 'id']` at lines 14–20.
  - `tf_web_pages_url` defines matching `account_id`/`id` columns and composite primary key at lines 23–29.
  - `tf_web_pages_url (account_id, id) -> tf_web_pages (account_id, id)`, `CASCADE`, lines 30–33.
- Partially read `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`:
  - `tf_sticker_sets` defines `account_id` as `unsignedBigInteger`, `id` as `bigInteger`, and composite primary key `['account_id', 'id']` at lines 14–31.
  - `tf_sticker_sets_installed_date` defines matching child columns and composite primary key at lines 34–40; its FK begins at lines 41–44.
  - The tool output truncated before all remaining parent-table/action details could be validated.
- Located additional declarations:
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite child/parent columns `['account_id', 'bucket']` at lines 46–47 and 66–67; exact parent tables/actions still need continuation-line validation.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite `foreign(['account_id', 'id'])`/`references(['account_id', 'id'])` blocks begin at lines 41, 59, 72, 85, and 98; exact parent tables/actions remain to extract.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: scalar `account_id` FKs with `cascadeOnDelete()` at lines 46 and 248; composite `(account_id, seq, position)` FK/reference/action blocks at lines 96–99, 257–260, and 269–272; complete parent tables/actions remain to correlate.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: scalar `account_id -> telegram_accounts.id` with `cascadeOnDelete()` at lines 84, 157, and 197; a composite FK begins at line 240.

### Active
- Read and validate every remaining inline and dedicated FK declaration, including exact child columns, parent columns, actions, nullability, unsignedness, and key compatibility.
- Inspect parent creation migrations and all relevant `Schema::create` definitions.
- Finish validating document/photo FK actions and scalar/composite channel-participant FKs.
- Continue reading the truncated sticker-set migration and extract all five parent tables/actions.
- Inventory relation methods under `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration.
- Calculate inbound FK counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
- Compile the required final report and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Large grep/read output ends in `[truncated]`; continue with small numbered chunks and bounded searches.
- The latest sticker-set read is incomplete after line 44.

## Next Move
1. Read the remaining portions of `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php` and the other flagged migrations in small numbered chunks, correlating each FK with its `Schema::create` definition and exact action.
2. Inspect all parent schemas, then inventory Mirror model relations and `MirrorChildModel` keys, calculate the six inbound counts, and compile the final audit.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: creates the parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed `tf_photos_sizes` FK at lines 39–42; remaining declarations require validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: confirmed `tf_web_pages_url` FK at lines 30–33.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite declarations beginning at lines 41, 59, 72, 85, and 98; latest read truncated at line 44.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates the table associated with the requested `tf_update`/`tf_updates` inbound count.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: inline FKs at lines 84, 157, 197, and a composite FK beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: flagged FK validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of all migration-declared foreign keys and Eloquent relations in `/home/me/Documents/projects/teleframe`.
- Continue autonomously while clear next steps remain and deliver the requested FK, defect, inbound-count, relation, and unresolved-items report.

## Important Details
- Do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because combined output is truncated.
- Validate each FK child column in its `Schema::create`, including type, nullability, unsignedness, primary/composite keys, exact referenced columns, and delete action.
- Final report must include:
  - A) full FK table: `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
  - B) defects.
  - C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
  - D) Eloquent relations and `MirrorChildModel` keys.
  - E) undetermined items.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence totals include comments and unrelated methods such as `primary()`; they are not validated declaration counts.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- Audit is parallel-shaped. Planned wave uses disjoint read-only ownership, folds parent-schema validation and six-table inbound tagging into FK agents, then fans in and reconciles.
- If delegation is used, treat `get_delegation_status` as authoritative and do not cancel solely on missing heartbeat; ask children to report their conversation ID if heartbeat is refused for lack of a key.
- No files have been changed.

## Work State
### Completed
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains and enumerates 32 migration files.
- Broad search found 372 FK/action-related method occurrences; `rg -c "foreign\(|constrained\(|references\(" src/Laravel/Migrations/ | sort` found 76 matching lines across 11 files:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`:
  - `telegram_accounts.app_id -> telegram_apps.id`
  - `SET NULL`
  - `nullable()->constrained('telegram_apps')->nullOnDelete()`
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed the dedicated migration intentionally omits polymorphic peer pairs and separate media-to-document/photo links.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite PK `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` composite PK is at line 52; inline composite FK is at lines 53–54.
  - `tf_documents_thumbs` composite PK is at line 70; inline composite FK is at lines 71–72.
  - `tf_documents_video_thumbs` composite PK is at line 90; inline composite FK is at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` composite PK `['account_id', 'id']` is at line 24.
  - `tf_photos_sizes` composite PK `['account_id', 'id', 'position']` is at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`:
  - `tf_web_pages` has matching composite key at lines 14–20.
  - `tf_web_pages_url` has matching composite key at lines 23–29.
  - `tf_web_pages_url (account_id, id) -> tf_web_pages (account_id, id)`, `CASCADE`, lines 30–33.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.
- Partially validated `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`:
  - `tf_sticker_sets` matching composite PK is at lines 14–31.
  - `tf_sticker_sets_installed_date` matching composite PK is at lines 34–40.
  - Five composite FK blocks begin at lines 41, 59, 72, 85, and 98; parent tables/actions remain incomplete.
- Located but not fully validated:
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite child/parent column declarations at lines 46–47 and 66–67.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: scalar `account_id` FKs at lines 46 and 248; composite blocks at lines 96–99, 257–260, and 269–272.
  - `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: scalar `account_id` FKs at lines 84, 157, and 197; composite FK begins at line 240.
- Latest bounded recon ran from `/home/me/Documents/projects/teleframe`:
  - `timeout -k 5 30 ls -1 src/Laravel/Migrations/ | cat -n; echo '=== MODELS ==='; timeout -k 5 20 ls -1 src/Teleframe/Mirror/Models/ 2>/dev/null | cat -n; echo '=== ANCHORS ==='; timeout -k 5 30 rg -n --no-heading -e 'foreign\(' -e 'constrained\(' -e 'references\(' -e 'foreignId' -e 'foreignUuid' -e 'Schema::table' src/Laravel/Migrations/ | cut -c1-160`
  - It reconfirmed the 32 migrations and confirmed the model directory exists; visible entries began with `MirrorChildModel.php`, `TfAdminLogEvent.php`, and `TfAdminLogEventAction.php` before output truncation.

### Active
- Validate every remaining inline and dedicated FK declaration with exact child/parent columns, action, nullability, unsignedness, and key compatibility.
- Planned disjoint read-only wave:
  - A1: documents and photos migrations.
  - A2: web-pages and sticker-sets migrations.
  - A3: updates and channel-participants migrations.
  - A4: misc, store, and telegram-accounts migrations.
  - A5: dedicated FKs plus `2026_09_14_000001_create_tg_update_routing_table.php`, `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`, and message-search migration.
  - A6: verify all 32 migrations are covered and inspect every `Schema::table(...)` alteration or alternate FK syntax.
  - Model agent: inventory Mirror relations and `MirrorChildModel` key configuration.
- Inspect all parent creation migrations before accepting each declaration.
- Finish validating document/photo actions, store/misc FKs, and scalar/composite channel-participant FKs.
- Continue the truncated sticker-set migration from line 45 and extract all five parent tables/actions.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration.
- Calculate and reconcile inbound FK counts for the six requested tables.
- Compile the final audit and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Large combined command output ends in `[truncated]`; use small numbered continuation reads.
- Latest sticker-set read remains incomplete after line 44.
- The requested singular `tf_update` versus migration table `tf_updates` naming remains unresolved.

## Next Move
1. Dispatch the planned seven-part read-only wave, or perform the same disjoint bounded reads if delegation tools are unavailable.
2. Fan in results, verify parent schemas and completeness, inspect Mirror model keys/relations, calculate six inbound counts, and compile the citation-exact final report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all migration-declared FK sources; 32 files.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`; must be checked for hidden FK additions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation/FK source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed `tf_photos_sizes` FK at lines 39–42.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: confirmed `tf_web_pages_url` FK at lines 30–33.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five composite declarations beginning at lines 41, 59, 72, 85, and 98; continuation required after line 44.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates `tf_updates`; FK blocks at lines 46, 96–99, 248, 257–260, and 269–272.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: FKs at lines 84, 157, 197, and beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: 22 matching lines requiring extraction and validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations at lines 47–48, 54–55, and 61–62.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Resuming the audit. First, bounded recon to verify the repo state and reconfirm the inventory before dispatching the parallel wave.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of migration-declared foreign keys and Eloquent relations in `/home/me/Documents/projects/teleframe`.
- Deliver the full FK inventory, defects, six-table inbound counts, model relations/key configuration, and unresolved items.

## Important Details
- Do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because combined output is truncated.
- Validate each FK child column against its `Schema::create`: type, nullability, unsignedness, primary/composite keys, exact referenced columns, and delete action.
- Final report must include:
  - A) `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
  - B) defects.
  - C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
  - D) Eloquent relations and `MirrorChildModel` keys.
  - E) undetermined items.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- Broad method-occurrence totals include comments and unrelated methods such as `primary()`; 76 is only matching `foreign(`/`constrained(`/`references(` lines, not a validated declaration count.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- This is parallel-shaped work. Planned seven-agent read-only wave:
  - A1: documents and photos.
  - A2: web pages and sticker sets.
  - A3: updates and channel participants.
  - A4: misc, store, and telegram accounts.
  - A5: dedicated FKs plus alter migrations and message search.
  - A6: completeness sweep over all 32 migrations and every `Schema::table(...)`.
  - A7: model relation and `MirrorChildModel` inventory.
- If using `codeg-mcp_delegate_to_agent`, treat `get_delegation_status` as authoritative; do not cancel solely for missing heartbeat.

## Work State
### Completed
- Verified repository:
  - Branch: `main`
  - HEAD: `ea613a63 the data-shape map, with its own first-draft error preserved on the record`
  - Latest status is not clean due to existing untracked paths:
    - `docs/schema/capability-method-matrix.md`
    - `docs/schema/ingest-stage-1-record.md`
    - `docs/schema/model-relation-gap.md`
    - `tests/Laravel/Backfill/`
  - No audit edits or commits were made.
- Verified `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/` contains 32 migration files.
- Reconfirmed `rg -c "foreign\(|constrained\(|references\("` found 76 matching lines across 11 files:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` exists and contains a large model inventory; latest numbered listing was truncated after beginning `TfChat.php`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php:25`:
  - `telegram_accounts.app_id -> telegram_apps.id`
  - `SET NULL`
  - `nullable()->constrained('telegram_apps')->nullOnDelete()`
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
- Confirmed the dedicated migration intentionally omits polymorphic peer pairs and separate media-to-document/photo links.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite PK `['account_id', 'id']` is at line 25.
  - `tf_documents_attributes` composite PK is at line 52; inline composite FK is at lines 53–54.
  - `tf_documents_thumbs` composite PK is at line 70; inline composite FK is at lines 71–72.
  - `tf_documents_video_thumbs` composite PK is at line 90; inline composite FK is at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` composite PK `['account_id', 'id']` is at line 24.
  - `tf_photos_sizes` composite PK `['account_id', 'id', 'position']` is at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`:
  - `tf_web_pages` matching composite key is at lines 14–20.
  - `tf_web_pages_url` matching composite key is at lines 23–29.
  - `tf_web_pages_url (account_id, id) -> tf_web_pages (account_id, id)`, `CASCADE`, lines 30–33.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Validate every remaining inline and dedicated FK with exact child/parent columns, action, nullability, unsignedness, and key compatibility.
- Continue `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php` after line 44; five composite FK blocks begin at lines 41, 59, 72, 85, and 98.
- Extract and validate the 22 matching lines in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`.
- Validate composite declarations at lines 46–47 and 66–67 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`.
- Validate FK blocks at lines 46, 96–99, 248, 257–260, and 269–272 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`.
- Validate FKs at lines 84, 157, 197, and beginning at line 240 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`.
- Inspect every parent creation migration before accepting a declaration.
- Inspect all `Schema::table(...)` alterations, including `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` and `2026_09_14_000001_create_tg_update_routing_table.php`.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration; inventory all Mirror model relations.
- Calculate and reconcile inbound FK counts for the six requested tables.
- Compile the final audit and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Combined output ends in `[truncated]`; use small numbered continuation reads.
- Sticker-set parent tables/actions remain incomplete after line 44.
- Requested singular `tf_update` versus actual table `tf_updates` remains unresolved.

## Next Move
1. Dispatch the planned seven-part read-only wave with bounded commands and exact file:line citations.
2. Fan in results, verify parent schemas and completeness, inspect Mirror model keys/relations, calculate six inbound counts, and compile the citation-exact report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all 32 migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`; check for FK additions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation/FK source requiring validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed FK at lines 39–42.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: confirmed FK at lines 30–33.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five declarations beginning at lines 41, 59, 72, 85, and 98.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates `tf_updates`; FK blocks at lines 46, 96–99, 248, 257–260, and 269–272.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: FKs at lines 84, 157, 197, and beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: 22 matching lines requiring extraction and validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: three confirmed declarations at lines 47–48, 54–55, and 61–62.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete an exhaustive, citation-exact, read-only audit of migration-declared foreign keys and Eloquent relations in `/home/me/Documents/projects/teleframe`.
- Deliver the full FK inventory, defects, six-table inbound counts, model relations/key configuration, and unresolved items.

## Important Details
- Do not edit files, commit, access `.env`, credentials, databases, network, or Telegram; do not run migrations, tests, `composer verify`, or `phpstan`.
- Use bounded commands such as `timeout -k 5 30 ...` and small numbered reads because combined output is truncated.
- Validate every FK against its `Schema::create`: child type/nullability/unsignedness, parent exact columns, primary/composite-key compatibility, and delete action.
- Final report must include:
  - A) `| child_table | child_column | parent_table | parent_column | on_delete | file:line |`.
  - B) defects.
  - C) inbound counts for `tf_messages`, `tf_users`, `tf_chats`, `tf_channels`, `tf_dialogs`, and `tf_updates`.
  - D) Eloquent relations and `MirrorChildModel` keys.
  - E) undetermined items.
- Polymorphic `peer_type`/`peer_id` pairs are deliberately not database FKs; enforcement is through `MirrorFactWriter fkClues` and `PeerShapeTool`.
- The 76-count from `rg -c "foreign\(|constrained\(|references\("` is matching lines, not validated declarations.
- Seven-agent read-only wave is collision-free because no agents write:
  - A1: documents and photos.
  - A2: web pages and sticker sets.
  - A3: updates and channel participants.
  - A4: misc, store, and telegram accounts.
  - A5: dedicated FKs, alter migrations, and message search.
  - A6: completeness sweep over all 32 migrations and every `Schema::table(...)`.
  - A7: model relations and `MirrorChildModel`.
- If delegated agents lack `AGENT_LIVENESS_KEY`, they should not invent one; `get_delegation_status` is authoritative, and agents should not be cancelled solely for missing heartbeat.
- Resolve whether requested parent `tf_update` means migration table `tf_updates`.
- `codeg-mcp_check_user_feedback` returned: `No new feedback from the user. Continue with your current plan.`

## Work State
### Completed
- Verified repository:
  - Branch: `main`
  - HEAD: `ea613a63 the data-shape map, with its own first-draft error preserved on the record`
  - Existing untracked paths:
    - `docs/schema/capability-method-matrix.md`
    - `docs/schema/ingest-stage-1-record.md`
    - `docs/schema/model-relation-gap.md`
    - `tests/Laravel/Backfill/`
  - No audit edits or commits were made.
- Verified all 32 migration filenames under `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`; bounded listing completed successfully.
- Verified `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/` contains a large model inventory; combined listing was truncated and requires bounded continuation reads.
- Reconfirmed 76 matching `foreign(`/`constrained(`/`references(` lines across 11 migrations:
  - `2026_09_09_000201_create_telegram_accounts_table.php`: 1
  - `2026_09_14_200020_create_tf_documents_tables.php`: 6
  - `2026_09_14_200021_create_tf_photos_tables.php`: 4
  - `2026_09_14_200022_create_tf_web_pages_tables.php`: 2
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`: 10
  - `2026_09_14_200030_create_tf_updates_tables.php`: 11
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`: 9
  - `2026_09_14_200050_create_tf_misc_tables.php`: 22
  - `2026_09_14_299999_create_tf_foreign_keys.php`: 6
  - `2026_09_20_000100_create_tf_store_tables.php`: 4
  - `2026_09_29_000300_create_tf_message_search_table.php`: 1
- Confirmed `2026_09_09_000201_create_telegram_accounts_table.php:25`:
  - `telegram_accounts.app_id -> telegram_apps.id`
  - Nullable FK with `SET NULL`.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`:
  - `tf_messages_media (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 47–48.
  - `tf_messages_entities (account_id, id) -> tf_messages (account_id, id)`, `CASCADE`, lines 54–55.
  - `tf_channel_participants (account_id, channel_id) -> tf_channels (account_id, id)`, `RESTRICT`, lines 61–62.
  - Polymorphic peer pairs and separate media-to-document/photo links are intentionally omitted.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`:
  - `tf_documents.account_id` is `unsignedBigInteger`; `tf_documents.id` is `bigInteger`; composite PK at line 25.
  - `tf_documents_attributes` composite PK at line 52; FK at lines 53–54.
  - `tf_documents_thumbs` composite PK at line 70; FK at lines 71–72.
  - `tf_documents_video_thumbs` composite PK at line 90; FK at lines 91–92.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`:
  - `tf_photos` composite PK `['account_id', 'id']` at line 24.
  - `tf_photos_sizes` composite PK `['account_id', 'id', 'position']` at line 38.
  - `tf_photos_sizes (account_id, id) -> tf_photos (account_id, id)`, `CASCADE`, lines 39–42.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`:
  - `tf_web_pages` matching composite key at lines 14–20.
  - `tf_web_pages_url` matching composite key at lines 23–29.
  - `tf_web_pages_url (account_id, id) -> tf_web_pages (account_id, id)`, `CASCADE`, lines 30–33.
- Confirmed `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:66` only comments that no `->foreign()` exists; it is not a declaration.

### Active
- Dispatch the planned seven-part read-only wave; no delegated reports have been collected yet.
- Validate every remaining inline and dedicated FK with exact child/parent columns, action, nullability, unsignedness, and key compatibility.
- Continue `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php` after line 44; five composite FK blocks begin at lines 41, 59, 72, 85, and 98.
- Extract and validate the 22 matching lines in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`.
- Validate composite declarations at lines 46–47 and 66–67 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`.
- Validate FK blocks at lines 46, 96–99, 248, 257–260, and 269–272 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`.
- Validate FKs at lines 84, 157, 197, and beginning at line 240 in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`.
- Inspect every parent creation migration before accepting a declaration.
- Inspect all `Schema::table(...)` alterations.
- Determine `MirrorChildModel` primary-key, incrementing, and relation-key configuration; inventory all Mirror model relations.
- Calculate and reconcile inbound FK counts for the six requested tables.
- Compile the final audit and classify defects versus deliberate omissions.

### Blocked
- No hard blocker.
- Combined model-directory output is truncated; use small numbered continuation reads.
- Sticker-set parent tables/actions remain incomplete after line 44.
- Requested singular `tf_update` versus actual table `tf_updates` remains unresolved.

## Next Move
1. Dispatch all seven read-only agents in one wave with bounded-command and exact `file:line` citation requirements.
2. Poll with authoritative `get_delegation_status`, fan in reports, verify parent schemas/completeness, inspect model keys/relations, calculate inbound counts, and compile the final audit.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: all 32 migration-declared FK sources.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php`: parent for `telegram_accounts.app_id`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php`: confirmed scalar FK at line 25.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`: alters `telegram_accounts`; inspect for FK additions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: possible relation/FK source.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`: creates `tf_users`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php`: creates `tf_chats`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php`: creates `tf_channels`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`: creates `tf_dialogs`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: creates `tf_messages`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php`: creates `tf_messages_entities`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php`: creates `tf_messages_media`.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php`: inline composite FKs at lines 53–54, 71–72, and 91–92.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php`: confirmed FK at lines 39–42.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php`: confirmed FK at lines 30–33.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php`: five declarations beginning at lines 41, 59, 72, 85, and 98.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: creates `tf_updates`; FK blocks at lines 46, 96–99, 248, 257–260, and 269–272.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`: FKs at lines 84, 157, 197, and beginning at line 240.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php`: 22 matching lines requiring extraction and validation.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php`: confirmed declarations at lines 47–48, 54–55, and 61–62.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: composite declarations at lines 46–47 and 66–67.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php`: documents absence of a declared FK at line 66.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/MirrorChildModel.php`: base model key configuration.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/TfMessage.php`: message relations.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: complete Eloquent relation inventory source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
