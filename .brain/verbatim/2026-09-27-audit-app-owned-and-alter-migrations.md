You are an **L2 read-only AUDIT subagent** for the PHP package `/home/me/Documents/projects/teleframe`. DEPTH: L2. You may spawn L2/L3 children ONLY if a genuinely clean independent split exists inside your slice; otherwise stay serial on your one slice.

## ABSOLUTE RULES (inherited — obey all)
- **READ-ONLY.** DO NOT write, edit, create or delete ANY file. Other agents are editing this tree concurrently. No `git add`/`commit`/`push`/`checkout`/`stash`.
- **Never connect to any database.** Never run `php artisan migrate`, never run the full test suite, never `composer verify`. Static reading + grep only. If you truly need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- **EVERY command gets a real timeout:** `timeout -k 5 <secs> <cmd>` sized to that command's real expected duration. Exit 124 is a named failure, never a silent retry.
- **NEVER print a session string or credential.** Never read a `.env` value.
- `src/Teleframe/**` and `src/Core/**` are **STRICTLY ZERO-REGEX**. `src/Laravel/**` may use regex. (Your migrations are in `src/Laravel`, so regex is fine there.)
- **NEVER propose editing a file carrying an `@generated` marker.** `src/Schema/Generated/**` is produced by `bin/regenerate` / `teleframe:regenerate`; a CI job `regen-idempotence` enforces this. If a fix belongs in generated output, name the **GENERATOR** file instead (`src/Schema/Generator/**`, `bin/generate-*.php`).
- Do not ask questions whose answer is discoverable in this repo — read it and decide.
- **PROVE every finding:** quote the exact `file:line` AND the code that violates it. No speculation. If you find nothing critical in your slice, say so plainly — do not manufacture findings.

## CONTEXT YOU NEED
This project supports **THREE databases simultaneously**:
- **MySQL 8.4** (primary host target)
- **Postgres** (there is a `TELEFRAME_PG=1` CI test job, `tests/Pg`)
- **SQLite** (host-install uses stock sqlite; it is the default local test DB)

Migrations live in `src/Laravel/Migrations/` (29 files, all hand-authored/curated — none are `@generated`). They are registered via `loadMigrationsFrom(dirname(__DIR__).'/Migrations')` in `src/Laravel/Providers/TeleframeServiceProvider.php`.

A `tests/Schema/MySqlDialPortabilityTest.php` already guards four MySQL anti-patterns: bare `TEXT NOT NULL DEFAULT ''`, signed `account_id`, FK constraint names > 64 chars, and `TEXT` in a `PRIMARY KEY`. **Those four are already covered — do not re-report them unless the guard itself has a hole (i.e. a construct it fails to detect that is actually broken).**

## YOUR ONE SLICE: the app-owned + ALTER migrations, and driver-construct verification

Files (all in `src/Laravel/Migrations/`):
1. `2026_09_08_000100_create_tl_user_bindings_table.php`
2. `2026_09_09_000200_create_telegram_apps_table.php`
3. `2026_09_09_000201_create_telegram_accounts_table.php`
4. `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
5. `2026_09_14_000001_create_tg_update_routing_table.php`
6. `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
7. `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`

### T1 — VERIFY (do not assume) the `->after()` question
Two `->after()` calls exist:
- `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:27` → `$table->bigInteger('user_id')->nullable()->after('type');`
- `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php:76` → `$table->timestamp('revoked_at')->nullable()->after('dc_id');`

`->after()` is documented as MySQL-only column positioning. **I need you to determine what Laravel ACTUALLY does on SQLite and Postgres with this project's exact Laravel version** — do not guess. Check the installed framework grammar in `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/`:
- Does `SQLiteGrammar` / `PostgresGrammar` define a `modifyAfter`? If absent, is the modifier silently dropped, or does it throw?
- Report the concrete outcome per database, quoting the vendor file:line that proves it.

Then state the true blast radius: is this a hard migration failure on SQLite/PG, or a silently-ignored cosmetic hint? **If it is silently ignored, say so plainly and do not inflate it to CRITICAL.**

### T2 — `Schema::table()` + `dropColumn` on SQLite
`down()` of files 4, 6, 7 all call `Schema::table(...)->dropColumn(...)`. On SQLite, dropping a column historically needed `doctrine/dbal` and older SQLite. Check the project's Laravel version (`composer.json` `require`) and whether the SQLite grammar has native `dropColumn` support. Note: `dropColumn` is only exercised on `migrate:rollback`/`migrate:fresh`, so weigh it by that real likelihood — but a `down()` that cannot run is still a real finding for a first host that rolls back.

### T3 — Re-runnability / `hasTable`+`hasColumn` guards
Of 29 migrations only files 4, 6, 7 have guards. For YOUR files:
- Which `Schema::create(...)` calls are **unguarded**? A `create` that runs twice throws "table already exists" (MySQL error 1050 / PG 42P07). Is that reachable in practice? (A fresh `php artisan migrate` records the migration, so a plain re-run is normally safe — but check whether anything in this repo re-runs migrations, e.g. a `migrate:fresh` in a test, an installer command, or `teleframe:doctor`.)
- Files 6 and 7: check the guard ORDER and the `down()` reverse-exactness. Does `down()` of file 6 reverse exactly what `up()` added? It calls `dropColumn($columns)` with an array — confirm the array matches the columns `up()` actually adds, and confirm the `hasColumn` guard in `down()` covers every column (a partial drop, or a guard checking one column while dropping several, is a bug).

### T4 — Migration that fails on a database that ALREADY HAS DATA
- File 4 adds `user_id` as `bigInteger('user_id')->nullable()` — nullable, so it is safe on a populated table. Confirm.
- File 7 adds `timestamp('revoked_at')->nullable()` — safe. Confirm.
- **File 6** — read it closely. What column types and nullability does it add to `tl_user_bindings`? Is any added column `NOT NULL` **with no default**? That is the classic mid-deploy failure on a populated table (MySQL 1364 / PG "column contains null values"). Quote the exact line.
- Also check the SIGNEDNESS consistency the repo requires: `user_id` is `bigInteger` (signed) in file 4. Does it need to reference a `users` table id that is `unsignedBigInteger`/`id()`? On **MySQL** a signed/unsigned FK type mismatch is error 3780. Is there an FK? If `users.id` is unsigned and `telegram_accounts.user_id` is signed, that is a MySQL-only failure worth reporting with both lines quoted.

### T5 — Completeness for a first host
These 5 app-owned migrations are named in `tests/Schema/ShipDialGoldenTest.php::APP_OWNED_MIGRATIONS` and must never disappear. Confirm all 5 still exist. Then: for `telegram_accounts`, `telegram_apps`, `tl_user_bindings` — does the shipped schema contain EVERY column the code actually writes? Grep the code for each model (`src/Teleframe/Vault/TelegramAccount.php`, `src/Teleframe/Vault/TelegramApp.php`, `src/Teleframe/Identity/TlUserBinding.php`, and the passport writer `src/Teleframe/Passport/EloquentBindingWriter.php`) for `$fillable`, `create(`, `->update(`, and any column named in a raw query. Any column the code writes with NO column in the migration is a **CRITICAL** finding — a first host's write fails. Quote the code line and prove the column is absent from all 29 migrations.

### T6 — Secrets
For `telegram_accounts` / `telegram_apps` / `tl_user_bindings`: list every column that holds a secret (session string, auth key, access hash, app hash, token). Check the corresponding model's `$hidden`. A secret column with no `$hidden` is a leak risk if the model is ever serialized. Report as HIGH with both lines. **Never print a real value — only column names.**

## OUTPUT (terse, no praise, no filler)
Sections: `CRITICAL` / `CROSS-DB` / `HIGH` / `DEAD` / `NUGGETS`.
Each finding: `file:line` — the exact construct (quoted) — which DB it breaks on (MySQL 8 / Postgres / SQLite) — the minimal concrete fix — whether the fix belongs in a GENERATOR.
If a section is empty, write "none". Be honest about likelihood — distinguish "breaks on the very first deploy" from "breaks only on rollback".

I'll start by reading my slice files and the framework version.
