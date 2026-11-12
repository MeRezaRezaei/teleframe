You are an L3 child agent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY tree, other agents editing concurrently).

## HARD RULES (non-negotiable)
- NEVER `git add -A`, NEVER commit, NEVER revert/stash/checkout. Other agents are editing this tree right now.
- Touch ONLY the ONE file named below. Nothing else. Other agents own other files.
- Every command bounded: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- ZERO regex: `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*` (phpstan `disallowedFunctionCalls`). Your file is in `src/Laravel/Migrations/` where preg IS allowed, but you do not need it — use string functions.
- Do NOT touch `docs/schema/fidelity-audit.md`, `src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json` — generated artifacts.
- Do NOT retype `tf_stars_transactions_extended_media.id` or `tf_stars_transactions_stargift.id` to int/bigint (proven false positive).

## YOUR EXCLUSIVE FILE (the ONLY file you may create/edit)
`src/Laravel/Migrations/2026_10_08_000200_widen_tf_bytes_columns_to_text.php`

## THE TASK
Three curated migrations declare `string('bytes', 2048)`:
- `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php:68` (table `tf_documents_thumbs`)
- `src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php:36` (table `tf_photos_sizes`)
- `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php:56` (table `tf_sticker_sets_thumbs`)

TL `bytes` is stored as lowercase hex via `bin2hex()` at `src/Schema/Mirror/MirrorFactDecomposer.php:717` (`encodeBytes()`). Hex is 2 ASCII chars per raw byte, so `VARCHAR(2048)` is a HARD CAP OF 1024 RAW BYTES.

Write a migration that widens all three columns to unbounded `TEXT`.

## MEASURED MySQL EVIDENCE (already collected on MySQL 8.4.11, utf8mb4, InnoDB, sql_mode=STRICT_TRANS_TABLES — quote this VERBATIM in the docblock, do not re-derive it):

```
mysql> CREATE TABLE t2048 (id INT PRIMARY KEY, bytes VARCHAR(2048) NOT NULL DEFAULT ('')) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
mysql> INSERT INTO t2048 (id, bytes) VALUES (1, REPEAT('ab', 1024));
mysql> SELECT id, CHAR_LENGTH(bytes) AS chars, LENGTH(bytes)/2 AS raw_bytes FROM t2048;
+-------------+----+-------+-----------+
| id          | chars | raw_bytes |
+-------------+----+-------+-----------+
| 1           | 2048 | 1024.0000 |
+-------------+----+-------+-----------+

-- overflow attempt (1025 raw bytes = 2050 hex chars into the VARCHAR(2048)):
ERROR 1406 (22001) at line 1: Data too long for column 'bytes' at row 1

-- same value into a TEXT column, and 4x that:
mysql> CREATE TABLE ttext (id INT PRIMARY KEY, bytes TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
mysql> INSERT INTO ttext (id, bytes) VALUES (1, REPEAT('ab', 1025));
mysql> INSERT INTO ttext (id, bytes) VALUES (2, REPEAT('ab', 4096));
+------+----+-------+-----------+
| col  | id | chars | raw_bytes |
+------+----+-------+-----------+
| text |  1 |  2050 | 1025.0000 |
| text |  2 |  8192 | 4096.0000 |
+------+----+-------+-----------+

information_schema.COLUMNS after the change:
+------------+-------------+-----------+
| TABLE_NAME | COLUMN_NAME | DATA_TYPE |
+------------+-------------+-----------+
| t2048      | id          | int       |
| t2048      | bytes       | varchar   |
| ttext      | id          | int       |
| ttext      | bytes       | text      |
+------------+-------------+-----------+
```

## HOUSE STYLE — READ THESE FIRST
`src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` is the sibling to match. It carries a long class-level docblock with `##` sections, quoting MEASURED MySQL output and TL line citations. Read it fully before writing.

## YOUR MIGRATION MUST
1. Class-level docblock (long, house style) covering at minimum:
   - THE DEFECT IN ONE LINE — hex doubles, so 2048 chars = 1024 raw bytes hard cap.
   - THE CONVERSION TABLE: TL `bytes` → lowercase hex → 2 chars per raw byte.
   - WHICH TABLES: exactly the three named above, with the source migration + line of each original declaration.
   - THE MYSQL PROOF — the VERBATIM output above, showing the 1024-byte ceiling measured, the 1406 raised, and the TEXT column storing 1025 and 4096 raw bytes without complaint.
   - WHY IT MATTERS MORE THAN IT LOOKS: both MySQL 1406 and 1265 are in `VALUE_NOT_STORABLE_MYSQL_CODES` at `src/Schema/Mirror/MirrorFactWriter.php:351`, and `isValueNotStorable()` (same file, line ~1578) routes them into the `$valueClues` degradation bucket — the row is SILENTLY SKIPPED, `inserted` is not incremented, and the ingest ledger records a clue. That is DATA LOSS WITH NO ERROR. Quote `src/Schema/Mirror/MirrorFactWriter.php` lines 351 and 732-752 as the mechanism.
   - WHY TEXT AND NOT A LARGER VARCHAR: `hexLengthForBytes()` at `src/Schema/Mirror/MirrorFieldDecomposer.php:70` documents "0 = unlimited TEXT; callers may override for bounded VARCHAR(n) if needed", and `MirrorFieldDecomposer::scalarShape()` maps `'bytes' => 'TEXT NOT NULL'` (line ~125). A bigger number is the same defect with a higher ceiling.
   - NO DOCBLOCK IN THE TREE JUSTIFIES 2048 — state this. `MirrorBytesColumnEncodingTest` (tests/Mirror/) establishes hex encoding but no width rationale was found. Also note `mirror-shape.json` records these as `"type": "varchar(2048)"` and is a MEASURED artifact of the shipped DDL (`bin/generate-mirror-shape.php`) — so it will need regeneration by its own pipeline after this migration lands; do NOT hand-edit it yourself.
   - MYSQL-1170: TEXT is forbidden in an index key without a prefix length. Verified: none of the three `bytes` columns appears in any PRIMARY KEY, UNIQUE, INDEX or FOREIGN KEY in the shipped dial. The PKs are `['account_id','id','position']` and the FKs are on `['account_id','id']`. State this explicitly with the PK/FK column lists you read.
2. `up()`: use `Schema::table(...)` with a `$table->text('bytes')->default(DB::raw("('')"))->change();` per table, OR `DB::statement('ALTER TABLE ... MODIFY bytes TEXT NOT NULL')` if `->change()` cannot carry the `DB::raw` default on this Laravel version. CHECK which one works on this repo's Laravel version — look at how sibling migrations in `src/Laravel/Migrations/` perform column type changes (e.g. `2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php`, `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php`, `2026_10_04_001200_drop_false_sibling_foreign_keys.php`) and FOLLOW THAT PATTERN. Import `Illuminate\Support\Facades\DB` if needed.
   - IMPORTANT: TEXT columns cannot have a literal `DEFAULT ('')` in MySQL (error 1101 — TEXT/BLOB can't have a default value). Verify with a real MySQL probe and choose the approach that actually runs. If `DEFAULT ('')` is impossible on TEXT, say so in the docblock and choose the correct alternative (e.g. leave the column with no default and `NOT NULL`, or make it nullable). MEASURE this — do not guess. Probe with:
     `timeout -k 5 30 mysql -h 127.0.0.1 -u teleframe_track -p'TrackLocal!2026' -e "CREATE DATABASE tf_migprobe_$RANDOM; USE tf_migprobe_$RANDOM; CREATE TABLE p (id INT PRIMARY KEY, b VARCHAR(64) NOT NULL DEFAULT ('')) ENGINE=InnoDB; ALTER TABLE p MODIFY b TEXT NOT NULL DEFAULT ('');"`
     (that user is already granted ALL PRIVILEGES; if `->change()` via Laravel is needed instead, write a tiny throwaway PHP script under /tmp, never in the repo).
3. `down()`: a GENUINE reversal — restore `VARCHAR(2048) NOT NULL DEFAULT ('')` on all three columns. If your `up()` chose nullable/no-default because TEXT forbids the default, `down()` must restore the exact original: `VARCHAR(2048) NOT NULL DEFAULT ('')`. If `down()` would truncate data, state that in the docblock honestly rather than hiding it.

## VERIFY (bounded, and you MUST report the real exit code + output)
Write a THROWAWAY probe script in /tmp (NEVER in the repo) that:
- boots the migration's `up()` against a fresh MySQL db `tf_bytesmig_$RANDOM` using the repo's own autoloader (`vendor/autoload.php`), then
- reads `information_schema.COLUMNS` for the three columns and prints DATA_TYPE + IS_NULLABLE + COLUMN_DEFAULT, then
- inserts a 4096-raw-byte hex value (8192 chars) into `tf_documents_thumbs` and reads `CHAR_LENGTH` back, then
- calls `down()` and prints the restored DATA_TYPE.
Use the same Capsule boot pattern as `tests/MySql/MySqlTestCase.php` (read it — `migratedMysqlConnection()` shows exactly how to register the container so the `DB` facade resolves; note the comment about `setDefaultConnection('mysql')`).
Report VERBATIM output and the exit code. If something fails, report the failure — do NOT claim success you did not observe.

## RETURN
1. The file you created (full path) and the exact line numbers of: the class docblock start, `up()`, `down()`.
2. Your chosen DDL mechanism (change() vs ALTER) and WHY, with the measured proof it works.
3. VERBATIM probe output proving: 1024-byte ceiling, TEXT now unbounded, down() restores varchar(2048).
4. The exact commands you ran with exit codes.
5. Anything UNDETERMINED and what you inspected to reach that verdict.

I'll start by reading the house style sibling and the referenced files.
