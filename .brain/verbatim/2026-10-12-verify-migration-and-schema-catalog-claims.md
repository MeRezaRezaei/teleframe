READ-ONLY verification lane. Repo: /home/me/Documents/projects/teleframe (branch main, HEAD 13898639).

HARD RULES: You are READ-ONLY. NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run `php artisan teleframe:*`. NEVER run any migration. NEVER connect to or write to any database. NEVER run the test suite (no vendor/bin/phpunit). NEVER touch CI. Only read. Bound EVERY command with `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure — report it, do not retry blindly.

GOAL: verify or refute six specific claims about migrations and the schema catalog. For EACH, return: CONFIRMED / REFUTED / PARTLY / UNVERIFIED, with the exact file:line and the verbatim quoted evidence that settles it.

1. In src/Laravel/Migrations/2026_10_04_000300*, 2026_10_04_000400*, 2026_10_04_000500*: does `down()` call the SAME helper `eachMissingColumn()` that `up()` calls? (i.e. the predicate is inverted for the down direction, so down() executes zero DDL). Quote both down() bodies.

2. In src/Laravel/Migrations/2026_10_10_000100*: does its `down()` re-create THREE `tf_updates_*` tables WITHOUT a tenant foreign key, while the sibling src/Laravel/Migrations/2026_10_08_000100* `down()` restores BOTH tenant legs? Quote both. Name the three tables and the exact line numbers.

3. In src/Laravel/Migrations/2026_10_04_000700*: is the `refuseOnUnexpectedCount` / EXPECTED_TENANT_TABLES count pin invoked from `down()` as well as `up()`? Quote the call sites of `tenantTables()` from both directions, and give the pin's constant value.

4. In tests/Schema/Mirror/TenantAccountForeignKeyTest.php: quote the line that computes `$expected` (around :333) and state exactly how it depends on those three restored tables carrying a 2026_10_04_000700 tenant FK.

5. Does `src/Schema/mirror-shape.json` (find the real path) already list ALL NINE columns from those 000300/000400/000500 migrations as canonical columns of the affected tables (recent_repliers_type, recent_repliers_id, availability_issued, host_id_type, host_id_id, tf_todo_lists.title.text)? List which tables and quote the JSON lines. Also state: is `mirror-shape.json` / `mirror-catalog.json` a GENERATED artifact (does anything in src/ or bin/ WRITE it, e.g. a generator/regenerate command) or a hand-maintained input? This decides whether "reconcile the catalog" means editing a generated file.

6. src/Laravel/Migrations/2026_10_04_299999*: confirm it uses the string form `dropForeign(['col'])` for SQLite-incompatible drops, and count its call sites. Also confirm whether src/Laravel/Migrations/2026_10_04_000700* already has a `dropTenantConstraint()` helper reading the name from `$schema->getForeignKeys()` (quote it).

BONUS (cheap, and it decides a sequencing question): list every existing test that calls `->down()` directly on a migration, with file:line. Confirm or refute that `grep -rn "migrate:rollback" tests/` returns zero hits.

RETURN: a compact numbered list, one block per claim: VERDICT, file:line, verbatim quote, and one sentence of consequence. No recommendations — verification only.

I'll verify these read-only. Starting with locating the files.

All six claims verified read-only. No files touched.

---

## 1. `eachMissingColumn()` predicate inverted in `down()` — **CONFIRMED**

All three files call the **same helper with the same inverted predicate**. The helper `continue`s when `Schema::hasColumn(...)` is true — i.e. it runs `$work` only when the column is **absent**. `up()` needs absent; `down()` needs **present**. So `down()` skips every owned column it would need to drop.

`src/Laravel/Migrations/2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php:148-158`
```php
    public function down(): void
    {
        // Reverses up() exactly: the same list, dropped. A down() that dropped
        // fewer columns than up() added, or renamed one on the way, would not
        // be a down().
        $this->eachMissingColumn(function (string $column): void {
            Schema::table(self::TABLE, function (Blueprint $table) use ($column): void {
                $table->dropColumn($column);
            });
        });
    }
```
helper at `:197-210`, predicate at `:204`: `if (Schema::hasColumn(self::TABLE, $column)) { continue; }`

`src/Laravel/Migrations/2026_10_04_000400_add_star_gift_host_and_availability_columns.php:143-152`
```php
    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->eachMissingColumn($table, function (string $name) use ($table): void {
                Schema::table($table, function (Blueprint $blueprint) use ($name): void {
                    $blueprint->dropColumn($name);
                });
            });
        }
    }
```
helper at `:187-200`, predicate at `:194`.

`src/Laravel/Migrations/2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php:147-155` — byte-identical shape to 000300, helper `:167-180`, predicate `:174`.

**Consequence:** on any install where `up()` actually ran, all three `down()`s execute zero DDL while reporting success — the columns are never dropped, and the inline comment at 000300:150 ("Reverses up() exactly") is false.

---

## 2. `10_10_000100` restores 3 tables with no tenant leg; `10_08_000100` restores both — **CONFIRMED**

Three tables: **`tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`** — `src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:198-202`
```php
    private const FOLDS = [
        ['tf_updates_channel', 'channel_id'],
        ['tf_updates_chat', 'chat_id'],
        ['tf_updates_user', 'user_id'],
    ];
```
`down()` `:314-329`; `restoreChildTable()` `:347-372`. Its create declares **exactly one** foreign, the parent leg — `:359-371`:
```php
        Schema::create($child, function (Blueprint $table) use ($child, $column): void {
            $table->unsignedBigInteger('account_id');
            $table->integer('seq');
            $table->smallInteger('position');
            $table->bigInteger($column);
            $table->primary(self::KEY);

            // 🔴 THE FALSE CONSTRAINT — see the method docblock above.
            $table->foreign(self::KEY, $child.'_parent_fk')
                ->references(self::KEY)
                ->on(self::PARENT)
                ->cascadeOnDelete();
        });
```
No `->on('telegram_accounts')` anywhere in the file (grep for `foreign|references|on(` returns only lines 367-369).

Sibling — `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php:367-385` restores **both** legs:
```php
        Schema::create($child, function (Blueprint $table) use ($child, $column): void {
            $table->unsignedBigInteger('account_id');
            $table->bigInteger('channel_id');
            $table->bigInteger('user_id');
            $table->bigInteger($column);
            $table->primary(self::KEY);

            // 2026_10_04_000700's CONSTRAINT_SUFFIX, restated so no name can drift.
            $table->foreign('account_id', $child.'_acc_tenant_fk')
                ->references('user_id')
                ->on('telegram_accounts')
                ->cascadeOnDelete();

            // 🔴 THE FALSE CONSTRAINT — see the method docblock above.
            $table->foreign(self::KEY, $child.'_ch_parent_fk')
                ->references(self::KEY)
                ->on(self::PARENT)
                ->cascadeOnDelete();
        });
```
Table names there: `tf_channel_participants_{inviter,kicked_by,promoted_by}` (`:212-216`).

**Consequence:** the two folds in the same family are asymmetric — rolling back `10_10_000100` re-creates three tenant-bearing tables carrying no `telegram_accounts.user_id` FK, which is precisely what `TenantAccountForeignKeyTest::test_every_tenant_table_declares_the_tenant_foreign_key()` (:369-414) treats as a defect.

---

## 3. `refuseOnUnexpectedCount` reachable from `down()` — **CONFIRMED**

Pin value: **`src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:235`**
```php
    private const EXPECTED_TENANT_TABLES = 264;
```

`tenantTables()` call sites — `up()` at **`:298`**, `down()` at **`:326`**:
```php
        foreach ($this->tenantTables() as $table) {     // :298  (up)
```
```php
        foreach ($this->tenantTables() as $table) {     // :326  (down)
```
and the pin is inside the shared helper, `:445-458`:
```php
    private function tenantTables(): array
    {
        $connection = Schema::getConnection();

        $tables = $connection->getDriverName() === 'mysql'
            ? $this->tenantTablesFromInformationSchema($connection)
            : $this->tenantTablesFromSchemaBuilder($connection);

        sort($tables);

        $this->refuseOnUnexpectedCount($tables);

        return $tables;
    }
```

**Consequence:** the 264 pin is a two-way gate, so `down()` on the full dial throws before dropping anything — which is exactly the failure `tests/Schema/Mirror/TenantAccountForeignKeyTest.php:503-518` documents and works around with `migrationsUpToThePin()`.

---

## 4. `$expected` at TenantAccountForeignKeyTest:333 — **CONFIRMED (and it does NOT depend on the FK)**

`tests/Schema/Mirror/TenantAccountForeignKeyTest.php:332-333`
```php
        $retired = $this->tenantTablesRetiredAfterThePin();
        $expected = self::MEASURED_TENANT_TABLES - $retired;
```
`MEASURED_TENANT_TABLES = 264` at `:119`.

The dependency is on the **table drops**, not on the tenant FK. `tenantTablesRetiredAfterThePin()` (`:256-291`) regex-scans migration source for `Schema::drop…` of `tf_*`, resolving both literal and `self::CONST` forms. Reproducing that scan read-only over this tree:

| migration | retired |
| --- | --- |
| `2026_10_05_000100` (`self::CONST`) | 1 — `tf_saved_star_gifts_gift_num` |
| `2026_10_08_000100` | 3 — `tf_channel_participants_{inviter,kicked_by,promoted_by}` |
| `2026_10_10_000100` | 3 — `tf_updates_{channel,chat,user}` |
| `2026_10_11_000100` | 1 — `tf_bot_infos_description` |

→ `$retired = 8`, `$expected = 264 − 8 = 256`.

`tenantTables()` (`:186-219`) filters on the presence of an `account_id` **column** (`:210`), not on a foreign key. So a `down()` that restores a table without the tenant leg still moves the count; the FK absence is not what this assertion measures.

**Consequence:** `$expected` is a source-derived arithmetic that already accounts for the three `tf_updates_*` tables being absent — the missing tenant FK on their `down()` restore is invisible to this count and is caught instead by the separate declaration proof at `:369-414`.

---

## 5. `mirror-shape.json` / `mirror-catalog.json` — **PARTLY**

Real paths: `src/Schema/schema/mirror-shape.json` (20 523 lines), `src/Schema/schema/mirror-catalog.json` (2 246 lines). Both git-tracked.

**All nine columns are present in `mirror-shape.json`, as measured DDL — not as catalog input.** `mirror-catalog.json` names none of them (grep for `recent_repliers|availability_issued|host_id|tf_todo_lists_title|"text"` returns **zero hits** in that file).

`tf_messages_replies` — `:9177-9188` (table key at `:9115`):
```json
                "recent_repliers_type": {
                    "type": "tinyint",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 11
                },
                "recent_repliers_id": {
                    "type": "bigint",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 12
                }
```
`tf_saved_star_gifts_gift` (key `:12939`) — `:13229-13246`, and `tf_stars_transactions_stargift` (key `:15122`) — `:15412-15429`, each identically:
```json
                "availability_issued": {
                    "type": "int",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 49
                },
                "host_id_type": {
                    "type": "tinyint",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 50
                },
                "host_id_id": {
                    "type": "bigint",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 51
                }
```
`tf_todo_lists_title` (key `:17169`) — `:17189-17194`:
```json
                "text": {
                    "type": "text",
                    "nullable": false,
                    "primary": false,
                    "ordinal": 4
                }
```
(`nullable: false` because the later `2026_10_10_000200_require_tf_todo_lists_title_text.php` tightens it.)

**Generated vs hand-maintained — they differ:**
- `mirror-shape.json` is **GENERATED**. `bin/generate-mirror-shape.php:378`: `file_put_contents($target, $json);`, self-stamped at `:2`:
  > `"_generated": "MirrorShape \u2014 MEASURED from the shipped DDL, not transcribed. Regenerate with: php bin/generate-mirror-shape.php (boots both engines)."`
- `mirror-catalog.json` is a **hand-maintained input**. No `file_put_contents`/`fopen`/`json_encode` writer anywhere in `src/` or `bin/` references it; `MirrorCatalog` exposes only `load()` / `fromEntries()` readers. Its git history is human-authored commits (`4d9dc1ae fix(catalog): the enrichment's 'key' contradicted the shipped DDL, breaking 9 classes`).

**Consequence:** the catalog side of "reconcile" is a hand edit to `mirror-catalog.json`, while the shape side is already correct and must never be hand-edited — reconciling the shape means re-running the generator, not editing `mirror-shape.json`.

---

## 6. `2026_10_04_299999*` — **PARTLY (the named file does not exist)**

`src/Laravel/Migrations/` contains exactly one `299999`: **`2026_09_14_299999_create_tf_foreign_keys.php`**. No file or string matching `10_04_299999` exists anywhere in the repo.

`dropForeign` in that file — **4 call sites**, all in `down()` (`:122-139`):
```php
    public function down(): void
    {
        Schema::table('tf_channel_participants', function (Blueprint $table) {
            $table->dropForeign(['account_id', 'channel_id']);      // :125  array form
        });

        Schema::table('tf_messages_reply_markup_rows_buttons', function (Blueprint $table) {
            $table->dropForeign('tf_reply_markup_buttons_row_fk'); // :129  string form
        });

        Schema::table('tf_messages_entities', function (Blueprint $table) {
            $table->dropForeign('tf_messages_entities_message_fk');// :133  string form
        });

        Schema::table('tf_messages_media', function (Blueprint $table) {
            $table->dropForeign('tf_messages_media_message_fk');   // :137  string form
        });
    }
```
So: **1 array form (`:125`), 3 string forms (`:129`, `:133`, `:137`)** — the claim's premise is inverted, since the SQLite-compatible spelling *is* the array/column form and the string form is the one SQLite refuses.

`000700` **does** have a `dropTenantConstraint()` helper, but it does **not** read the name from `$schema->getForeignKeys()` — that read happens one level up, in `tenantConstraintOn()`. `2026_10_04_000700…php:409-420`:
```php
    private static function dropTenantConstraint(Blueprint $blueprint, array $declared): void
    {
        $name = $declared['name'] ?? null;

        if (is_string($name) && $name !== '') {
            $blueprint->dropForeign($name);

            return;
        }

        $blueprint->dropForeign([self::TENANT_LEG]);
    }
```
the `$schema->getForeignKeys()` read is `:569-578`:
```php
    private function tenantConstraintOn(string $table): ?array
    {
        foreach (Schema::getConnection()->getSchemaBuilder()->getForeignKeys($table) as $foreign) {
            if ((string) ($foreign['foreign_table'] ?? '') === self::TENANT_TABLE) {
                return $foreign;
            }
        }

        return null;
    }
```

**Consequence:** `000700` already implements the exact name-vs-column drop fallback (`409-420`) that the 299999 file's `down()` lacks, so it is the available precedent — and the SQLite-safe spelling to copy is `dropForeign(['col'])`, i.e. `:125`, not the string form.

---

## BONUS

**Tests calling `->down()` directly — 3 total:**

| file:line | migration exercised |
| --- | --- |
| `tests/Schema/Mirror/TenantAccountForeignKeyTest.php:538` | `2026_10_04_000700` (expects it to **refuse** on sqlite) |
| `tests/Schema/Mirror/TfTodoListsTitleTextRequiredTest.php:316` | `2026_10_10_000200` |
| `tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php:429` | a fold migration |

No test calls `->down()` on `2026_10_04_000300`, `000400`, `000500`, `2026_10_08_000100`, or `2026_10_10_000100`.

**`grep -rn "migrate:rollback" tests/` — CONFIRMED zero hits** (grep exit 1, 0 lines).

**Consequence:** no rollback path anywhere exercises the five `down()`s in claims 1 and 2, and rollback is only ever driven in-process, so nothing would catch either defect without a new direct `->down()` test.

**Exit-code note:** every command completed within its `timeout`; no exit 124 occurred. Nothing was edited, staged, committed, reverted, or run — no `artisan`, no migrations, no DB, no suite, no CI.
