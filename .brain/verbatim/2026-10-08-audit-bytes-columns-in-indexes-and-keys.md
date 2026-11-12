You are an L3 child agent, READ-ONLY. Repo: /home/me/Documents/projects/teleframe (branch main, tree DIRTY — other agents are working; NEVER edit, NEVER stage, NEVER commit, NEVER git checkout/stash/revert).

CHILD LEVEL: L3. You owe ONE narrow answer with quoted evidence. You must NOT re-plan, widen scope, fix anything, or spawn further subagents. Do exactly this one question and report.

Every command MUST be bounded: prefix with `timeout -k 5 <secs>` (10-40s for reads/greps). Exit 124 is a named failure to report, not a retry.

QUESTION — is any `bytes` column referenced by an INDEX or a FOREIGN KEY anywhere?

Context: Telegram TL `bytes` columns currently live in tf_documents, tf_photos, tf_sticker_sets. We are about to widen them from VARCHAR(2048) to unbounded TEXT. MySQL error 1170 ("BLOB/TEXT column used in key specification without a key length") forbids indexing a TEXT column without a prefix length — so if any index or FK leg includes a `bytes` column, the migration would BREAK.

Determine and report, with file:line evidence from the migration files in `src/Laravel/Migrations/` (grep for `index(`, `unique(`, `foreign(`, `primary(` and read the surrounding lines for every migration that creates or alters tf_documents / tf_photos / tf_sticker_sets, plus the three known files:
  - src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php
  - src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php
  - src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php
Answer specifically:
1. Does ANY index (including a composite/compound index where `bytes` is one of several columns) include a `bytes` column? Quote the exact `$table->index(...)` / `unique(...)` call and its columns if so.
2. Does ANY foreign key or primary key include a `bytes` column?
3. Report the exact line numbers where the `bytes` column is declared in each of the three migrations.
4. Also check whether any OTHER migration in src/Laravel/Migrations/ later `->change()`s or alters these `bytes` columns (grep for `'bytes'` across all migrations) — I already know of one unrelated `unsignedBigInteger('bytes')` on a store-backup-runs table; confirm whether there are any others.

RETURN: a compact report answering 1-4 with file:line and quoted lines, plus an explicit UNDETERMINED section if anything could not be established. Quote real command output verbatim — never assert a result you did not observe.

I'll investigate the migrations for `bytes` column index/FK references.

# REPORT — `bytes` columns and index/FK references

## 1. Does ANY index include a `bytes` column?

**NO.** Exhaustive grep across every migration for a key spec whose column list mentions `bytes` returned nothing:

```
$ grep -rnE "(index|unique|primary|foreign)\s*\(.*bytes" src/Laravel/Migrations/
NO MATCHES
```

Also checked repo-wide (`src/`, `tests/`, `bin/`) and for chained modifiers on a `bytes` declaration — no index/unique anywhere on a `bytes` column.

## 2. Does ANY foreign key or primary key include a `bytes` column?

**NO.** Every key spec in the three migrations uses only `account_id` / `id` / `position`. Verbatim, all of them:

```
2026_09_14_200020_create_tf_documents_tables.php:25:            $table->primary(['account_id', 'id']);
2026_09_14_200020_create_tf_documents_tables.php:52:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200020_create_tf_documents_tables.php:53:            $table->foreign(['account_id', 'id'])
2026_09_14_200020_create_tf_documents_tables.php:70:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200020_create_tf_documents_tables.php:71:            $table->foreign(['account_id', 'id'])
2026_09_14_200020_create_tf_documents_tables.php:90:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200020_create_tf_documents_tables.php:91:            $table->foreign(['account_id', 'id'])
2026_09_14_200021_create_tf_photos_tables.php:24:            $table->primary(['account_id', 'id']);
2026_09_14_200021_create_tf_photos_tables.php:38:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200021_create_tf_photos_tables.php:39:            $table->foreign(['account_id', 'id'])
2026_09_14_200021_create_tf_photos_tables.php:58:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200021_create_tf_photos_tables.php:59:            $table->foreign(['account_id', 'id'])
2026_09_14_200023_create_tf_sticker_sets_tables.php:31:            $table->primary(['account_id', 'id']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:40:            $table->primary(['account_id', 'id']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:41:            $table->foreign(['account_id', 'id'])
2026_09_14_200023_create_tf_sticker_sets_tables.php:58:            $table->primary(['account_id', 'id', 'position']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:59:            $table->foreign(['account_id', 'id'])
2026_09_14_200023_create_tf_sticker_sets_tables.php:71:            $table->primary(['account_id', 'id']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:72:            $table->foreign(['account_id', 'id'])
2026_09_14_200023_create_tf_sticker_sets_tables.php:84:            $table->primary(['account_id', 'id']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:85:            $table->foreign(['account_id', 'id'])
2026_09_14_200023_create_tf_sticker_sets_tables.php:97:            $table->primary(['account_id', 'id']);
2026_09_14_200023_create_tf_sticker_sets_tables.php:98:            $table->foreign(['account_id', 'id'])
```

**One important correction to your premise:** the three TL `bytes` columns are **not on `tf_documents` / `tf_photos` / `tf_sticker_sets`** — those parent tables have no `bytes` column at all (I read their full create blocks: documents = `account_id, constructor, id, access_hash, file_reference, date, mime_type, size, dc_id`; photos has no `bytes`; sticker_sets has no `bytes`). The `bytes` columns live on their **child** tables `tf_documents_thumbs`, `tf_photos_sizes`, `tf_sticker_sets_thumbs`. The child keys are `(account_id, id, position)` with an FK leg `(account_id, id)` → parent — neither touches `bytes`.

## 3. Exact declaration lines

| File | Line | Line content |
|---|---|---|
| `src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php` | **68** | `            $table->string('bytes', 2048)->default(DB::raw("('')"));` (in `tf_documents_thumbs`) |
| `src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php` | **36** | `            $table->string('bytes', 2048)->default(DB::raw("('')"));` (in `tf_photos_sizes`) |
| `src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php` | **56** | `            $table->string('bytes', 2048)->default(DB::raw("('')"));` (in `tf_sticker_sets_thumbs`) |

## 4. Any OTHER migration touching these `bytes` columns?

**NO.** Full `grep -rn "bytes" src/Laravel/Migrations/` yields exactly one other *column declaration*:

```
src/Laravel/Migrations/2026_09_24_000100_create_tf_store_backup_runs_table.php:37:            $table->unsignedBigInteger('bytes');
```

Confirmed unindexed — its only keys are:

```
31:            $table->unsignedBigInteger('account_id')->index();
32:            $table->string('bucket', 255)->index();
45:            $table->unique(['account_id', 'object_name']);
```

`bytes` is in none of them. **There are no others.**

Additionally verified:
- **No later `Schema::table()` alters these tables or children:** `grep -rn "Schema::table(" src/Laravel/Migrations/ | grep -iE "tf_documents|tf_photos|tf_sticker"` → `NO MATCHES`.
- **`2026_09_14_299999_create_tf_foreign_keys.php`** (curated media→documents/photos FK migration) mentions these tables only in a comment at line 53, not in any key spec.
- **`2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php`** mentions `tf_documents_thumbs.size` only in comments (lines 126-127), which explicitly state those are "ordinary payload columns — no key, no FK leg".
- **No raw-SQL index/constraint creation** touches these tables: all `DB::statement`/`ALTER TABLE` hits are in unrelated migrations (`000600`, FK-family migrations) and target other tables.

## UNDETERMINED

Nothing outstanding. Two bounds worth naming for honesty:
- This covers `src/Laravel/Migrations/` (the only migration directory; `tests/Laravel/Migrations/` holds one unrelated test file). It does **not** reflect an already-migrated live DB — if a hand-written index was applied outside migrations, this grep cannot see it. A `SHOW INDEX FROM tf_documents_thumbs` on a real schema would be the final confirmation.
- `MirrorFactWriter` comments reference unique indexes on some tables, but no mirror/generated artifact declares one on a `bytes` column (checked `src/Schema/Generated/` — models only carry `protected $primaryKey`, no index definitions).

**Bottom line for your migration: the VARCHAR(2048) → TEXT widening of these three `bytes` columns is safe from MySQL error 1170.** No index, no unique, no primary key, no FK leg includes `bytes` anywhere.
