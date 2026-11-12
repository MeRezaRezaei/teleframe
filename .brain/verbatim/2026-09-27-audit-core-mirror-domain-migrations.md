You are an **L2 read-only AUDIT subagent** for the PHP package `/home/me/Documents/projects/teleframe`. DEPTH: L2. You may spawn L2/L3 children ONLY if a genuinely clean independent split exists inside your slice; otherwise stay serial on your one slice.

## ABSOLUTE RULES (inherited — obey all)
- **READ-ONLY.** DO NOT write, edit, create or delete ANY file. Other agents are editing this tree concurrently. No `git add`/`commit`/`push`/`checkout`/`stash`.
- **Never connect to any database.** Never run `php artisan migrate`, never run the full test suite, never `composer verify`. Static reading + grep only. If you truly need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- **EVERY command gets a real timeout:** `timeout -k 5 <secs> <cmd>` sized to that command's real expected duration. Exit 124 is a named failure, never a silent retry.
- **NEVER print a session string or credential.** Never read a `.env` value.
- `src/Teleframe/**` and `src/Core/**` are **STRICTLY ZERO-REGEX**. `src/Laravel/**` may use regex. (Your migrations are in `src/Laravel`, so regex is fine there.)
- **NEVER propose editing a file carrying an `@generated` marker.** `src/Schema/Generated/**` and the curated ship-dial migrations are produced by `bin/regenerate` / `teleframe:regenerate`; a CI job `regen-idempotence` enforces this. If a fix belongs in generated output, name the **GENERATOR** file instead (`src/Schema/Generator/**`, `bin/generate-*.php`).
- Do not ask questions whose answer is discoverable in this repo — read it and decide.
- **PROVE every finding:** quote the exact `file:line` AND the code that violates it. No speculation. If you find nothing critical in your slice, say so plainly — do not manufacture findings.

## CONTEXT
PHP package supporting **MySQL 8.4 + Postgres (a `TELEFRAME_PG=1` CI job) + SQLite (default local/host-install DB)**. Migrations are all in `src/Laravel/Migrations/` (29 hand-authored curated files, none `@generated`).

A `tests/Schema/MySqlDialPortabilityTest.php` already guards four MySQL anti-patterns: bare `TEXT NOT NULL DEFAULT ''` (MySQL 1101), signed `account_id` (MySQL 3780), FK constraint names > 64 chars (MySQL 1059), and `TEXT` in a `PRIMARY KEY` (MySQL 1170). **Do not re-report those four** unless you find a variant the scanner's *string-matching* would MISS and that is genuinely broken (the scanner is line/regex-based, so a multi-line construct or a different column name can slip past it — that is a valuable finding).

## YOUR ONE SLICE: the core mirror-domain migrations
Files in `src/Laravel/Migrations/`:
- `2026_09_14_200001_create_tf_users_tables.php`
- `2026_09_14_200002_create_tf_chats_tables.php`
- `2026_09_14_200003_create_tf_channels_tables.php`
- `2026_09_14_200004_create_tf_dialogs_tables.php`
- `2026_09_14_200010_create_tf_messages_tables.php`
- `2026_09_14_200011_create_tf_message_entities_tables.php`
- `2026_09_14_200012_create_tf_message_medias_tables.php`
- `2026_09_14_200020_create_tf_documents_tables.php`
- `2026_09_14_200021_create_tf_photos_tables.php`
- `2026_09_14_200022_create_tf_web_pages_tables.php`
- `2026_09_14_200023_create_tf_sticker_sets_tables.php`

### T1 — `->after()` and other MySQL-only constructs
Grep YOUR files for: `->after(`, `->charset(`, `->collation(`, `->engine(`, `->fulltext(`, `->spatialIndex(`, `DB::statement(`, raw SQL, `json` column type spelled as `->json(` vs `->text('..._json')`, `->enum(`, `->boolean()` in a unique index, unsigned ZEROFILL, `->useCurrent()`.
For each hit, determine the ACTUAL Laravel behaviour on SQLite and Postgres. **Verify against the installed framework in `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/`** — quote the vendor `file:line` proving whether the modifier is implemented, silently dropped, or throws. Do not guess from documentation. Report a real CROSS-DB table.

### T2 — Index key length on `utf8mb4` (MySQL "Specified key was too long")
This is the classic first-deploy failure: MySQL's InnoDB index key limit is **3072 bytes**; with `utf8mb4` (4 bytes/char) that caps a single indexed `VARCHAR` at **768 characters**, and an older 767-byte limit caps it at 191.
- Enumerate EVERY `->index()`, `->unique()`, and `->primary()` in your files, with its exact column list and each column's declared `->string('col', N)` length.
- **Compute the worst-case key byte width per index** (sum of declared lengths × 4 for utf8mb4 string columns, ×8 for `bigInteger`).
- Flag any index exceeding 3072 bytes (MySQL 8 hard fail) and note anything near 191/767 (the legacy `utf8mb4` limit — matters if the host's MySQL uses `utf8mb3` defaults or the older row format).
- **Critical subtlety: composite indexes containing a `string()` column are the usual offender.** Check `tf_messages` and `tf_dialogs` composite keys especially.
- Report as CROSS-DB (MySQL) with the arithmetic shown.

### T3 — UNIQUE constraints: present where required, absent where required
- Find every column that is logically a natural key (e.g. `tf_messages` keyed by `(account_id, id)`, `tf_dialogs` by `(account_id, peer_type, peer_id)`, `tf_users` by `(account_id, id)`, `tf_chats`/`tf_channels` likewise, `tf_message_entities` by `(account_id, message_id, offset)` or similar).
- For each: is there a `UNIQUE` / `primary()` covering exactly the natural key? A **missing** unique on the ingest natural key means duplicate rows accumulate silently at high update volume (a real scale bug). An **over-broad** unique (e.g. unique on a column that is legitimately not unique, like a `username` across accounts) causes a runtime failure on real data.
- Prove each claim by quoting the migration's `primary`/`unique` line AND the code that establishes the natural key.

### T4 — Index coverage on the MIRROR HOT PATH (highest value in your slice)
Find what queries the mirror tables at read time. Grep for usages of these models: `src/Teleframe/Mirror/Models/TfMessage.php`, `TfDialog.php`, `TfUser.php`, `TfChat.php`, `TfChannel.php`, `TfMessageEntity.php`, and the read helpers in `src/Teleframe/Repositories/` (esp. `MessagesUnion.php`), plus `src/Teleframe/Handler/Update.php` and anything doing `where('account_id', ...)->where('id', ...)` or ordering by `date`/`id` with `limit()`.
For each concrete hot query, list the columns in its `WHERE`/`ORDER BY` and check whether an index in your migrations covers that exact column SET (a leading-column match; an index on `a` does not serve `WHERE b=.. ORDER BY a`).
**Report any hot query whose filter/ordering columns have NO covering index** — that is the "query silently wrong at scale" finding, i.e. a table scan on a first real host ingesting high update volume. Quote the query-building code and the (absent) index.

### T5 — `down()` reverses `up()` exactly
For each of your 11 files: does `down()` drop every table `up()` creates, and only those? Look for an asymmetry — a table created but never dropped, a table dropped that `up()` never created, or a drop ORDER that would fail on FK constraints (dropping a parent before its child). The FK wiring lives in a separate file `2026_09_14_299999_create_tf_foreign_keys.php` (owned by ANOTHER auditor) — note any dependency on it but do not audit it in depth.
Most of your files use `Schema::dropIfExists(...)`, so the likely bug is a **missing** `dropIfExists` for one created table, or a `down()` that drops in an order violating FKs. Prove it.

### T6 — DEAD
- Any table created in your files that **nothing in the codebase reads or writes**? Prove it: grep the whole `src/` (and `tests/`) for the table name and for its model class; report the grep result showing zero usages outside the migration and the mirror model.
- Any column created that nothing ever reads? (Lower value, but note the worst offenders.)

## OUTPUT (terse, no praise, no filler)
Sections: `CRITICAL` / `CROSS-DB` / `HIGH` / `DEAD` / `NUGGETS`.
Each finding: `file:line` — the exact construct (quoted) — which DB it breaks on (MySQL 8 / Postgres / SQLite) — the minimal concrete fix — whether the fix belongs in a GENERATOR.
If a section is empty, write "none". Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT. Be honest about likelihood.
