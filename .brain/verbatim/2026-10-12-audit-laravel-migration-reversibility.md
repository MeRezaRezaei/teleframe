READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. PHP/Laravel MTProto library.

ABSOLUTE RULES: Do NOT modify/create/delete any file. Do NOT git add/commit/stash/checkout. Read and grep ONLY. Any scratch/instrumentation goes in /tmp only. Never hand-edit anything under src/Schema/Generated/**, src/{Core,Bot}/Methods/Generated/*, or src/Schema/schema/*.json.

TASK: Audit migration reversibility for these "add column / alter" migrations in src/Laravel/Migrations/:
- 2026_09_14_000001_create_tg_update_routing_table.php
- 2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php
- 2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php
- 2026_09_29_000200_create_tf_messages_rich_message_table.php
- 2026_09_29_000300_create_tf_message_search_table.php
- 2026_09_29_000400_create_tf_chats_access_hash_table.php
- 2026_10_02_000500_create_tf_ingest_clues_table.php
- 2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php
- 2026_10_04_000400_add_star_gift_host_and_availability_columns.php
- 2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php

For EACH file, decide whether down() is GENUINELY reversible. Judge against these defect shapes:
- down() is empty or a no-op while up() added a column/table
- down() drops a column but up() had data/backfill semantics that cannot be undone
- down() drops a column/table that a LATER migration's up() depends on, so reverse-order rollback fails
- down() drops something another migration's down() also references (ordering hazard)
- schema drift: down() drops something the CURRENT schema still needs, or an up() not reflected in down()
- asymmetric: up() adds more than down() drops

Note 2026_10_04_000500 is later "fixed" by 2026_10_10_000200_require_tf_todo_lists_title_text.php — check how that interaction affects reversibility.

CRITICAL: A migration docblock that CLAIMS a behaviour is not evidence. Read the actual executable code. You must quote the real up() and down() bodies you are judging. If a docblock asserts something the code does not do, that is itself a finding.

RULES OF EVIDENCE: A claim you did not verify by reading code is NOT a finding. Mark each conclusion VERIFIED (you read the code) or UNVERIFIED. Never invent a line number — quote real code and give the line number you actually saw it at. Do not run the full test suite. Narrow commands only, always with `timeout -k 5 <secs>`.

RETURN FORMAT: For each of the 10 files: filename, verdict (reversible / NOT reversible / partial), file:line of down(), and the quoted down() code. Then a short DEFECTS section listing each NOT-reversible file with the minimal concrete change that would make it reversible. If there are none, say so plainly.

I'll start by locating the migration files and reading them.

Working tree is on `main` with uncommitted changes present (pre-existing, not mine). Let me read the 10 target files.

No files were modified. All conclusions below are from reading the executable code.

---

# Migration Reversibility Audit — 10 files

**Method:** read each `up()`/`down()` body, then grep `src/Laravel/Migrations/` and `src/` for cross-migration and runtime references to every table/column each file creates or drops. No migration was executed.

All 10 files are shipped and loaded — verified: `src/Laravel/Providers/TeleframeServiceProvider.php:918` → `$this->loadMigrationsFrom(dirname(__DIR__).'/Migrations');`

---

## 1. `2026_09_14_000001_create_tg_update_routing_table.php` — **REVERSIBLE**

`down()` at **:33-36**:
```php
    public function down(): void
    {
        Schema::dropIfExists('tg_update_routing');
    }
```
`up()` (:11-30) is a single `Schema::create` with one table, 2 indexes, 1 unique — all dropped with the table.

Cross-migration: a grep of the whole Migrations dir for `tg_update_routing` returns only this file plus one comment line, `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:64`, which lists it as *"(not mirror; out of scope)"*. No later migration's `up()` or `down()` creates or drops anything on this table. **VERIFIED.**

---

## 2. `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php` — **REVERSIBLE**

`down()` at **:89-105**:
```php
    public function down(): void
    {
        if (! Schema::hasTable('tl_user_bindings')) {
            return;
        }

        Schema::table('tl_user_bindings', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['passport_fields', 'passport_verified_at'],
                static fn (string $column): bool => Schema::hasColumn('tl_user_bindings', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
```
`up()` (:68-87) adds exactly `passport_fields` and `passport_verified_at`, both `nullable()`, and contains **no data write and no backfill** — I read the whole body. The docblock claim at :62-64 ("`down()` removes only what this migration added") is **VERIFIED TRUE** by the code.

Note the guard here is correct *without* a direction argument, because it filters per-column to those **present** and drops exactly that set — the predicate is derived at the point of use, not inverted.

Cross-migration: grep across `src/` for `passport_fields|passport_verified_at` returns this file and `src/Teleframe/Identity/TlUserBinding.php` only. No later migration touches either column. **VERIFIED.**

---

## 3. `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php` — **REVERSIBLE**

`down()` at **:80-93**:
```php
    public function down(): void
    {
        if (! Schema::hasTable('telegram_accounts')) {
            return;
        }

        if (! Schema::hasColumn('telegram_accounts', 'revoked_at')) {
            return;
        }

        Schema::table('telegram_accounts', function (Blueprint $table) {
            $table->dropColumn('revoked_at');
        });
    }
```
`up()` (:62-78) is a single nullable `timestamp` add — no data write.

The docblock at **:31-34** asserts: *"the session blob is deliberately NOT blanked here, so an operator who is not ready to re-login keeps whatever diagnostic value it still has, and so down()/rollback cannot destroy data."* **VERIFIED TRUE** — `up()` contains no `update()`/`DB::` statement; the only mutation in the file is the column add. This is the one docblock claim in the set that specifically asserts a rollback-safety property, and the code backs it.

Cross-migration: grep for `revoked_at` across `src/` returns this file plus model/consumer code (`TelegramAccount.php:137`, `VaultListCommand.php:41`, `TeleframeClient.php:388`). No later migration. **VERIFIED.**

---

## 4. `2026_09_29_000200_create_tf_messages_rich_message_table.php` — **REVERSIBLE**

`down()` at **:95-98**:
```php
    public function down(): void
    {
        Schema::dropIfExists('tf_messages_rich_message');
    }
```

**Ordering coupling found and cleared:** a later migration *does* depend on this table — `2026_10_04_000800_add_tf_messages_family_foreign_keys.php:145` declares `private const FAMILY_PREFIX = 'tf_messages_';` and discovers children by prefix at run time (`familyRelations()`, :314-316), then constrains each with `$blueprint->dropForeign($declared['name'])` in its `down()` (:260-262). So `tf_messages_rich_message` **is** FK-constrained by 000800.

This does **not** break reverse-order rollback: 000800 sorts after 2026_09_29, so its `down()` runs first and drops the constraint before this `down()` drops the table. **VERIFIED.**

One honest caveat, outside this file: 000800's `down()` **throws by design** when the driver records no constraint names (`2026_10_04_000800:240-254`), i.e. on SQLite. So on SQLite a full rollback halts at 000800 and this file's `down()` is never reached. That is a deliberate refusal in a *different* file, not a defect here — on MySQL (named constraints) the rollback is clean.

---

## 5. `2026_09_29_000300_create_tf_message_search_table.php` — **REVERSIBLE**

`down()` at **:165-168**:
```php
    public function down(): void
    {
        Schema::dropIfExists('tf_message_search');
    }
```

The docblock at **:152-162** makes a rollback-relevant claim: *"No data is moved here: a migration that rewrites the largest table in the schema would hold a write lock… The backfill is a separate, resumable, out-of-band step."* **VERIFIED** — `up()` (:82-163) is one `Schema::create` plus comments; no `DB::`/`insert`/`update` anywhere in the body. Both indexes (`tf_message_search_pk`, `tf_message_search_message_idx`, :130/:149) fall with the table. The table is derived and rebuildable, so dropping it loses nothing that `up()` did not also create. **VERIFIED.**

Not a member of any FK family (no `FAMILY_ROOT` in the 8 family migrations matches `tf_message_search`). **VERIFIED.**

---

## 6. `2026_09_29_000400_create_tf_chats_access_hash_table.php` — **REVERSIBLE**

`down()` at **:70-73**:
```php
    public function down(): void
    {
        Schema::dropIfExists('tf_chats_access_hash');
    }
```

**Same ordering coupling as #4:** `2026_10_04_000880_add_tf_chats_family_foreign_keys.php:113` declares `private const FAMILY_PREFIX = 'tf_chats_';` and its own docblock at **:28** lists `tf_chats_access_hash (account_id, id) -> tf_chats legs [account_id, id]` as one of the five relations it constrains, created at :216-219 and dropped at :196-198. 000880 sorts later, so its `down()` runs first. **VERIFIED.**

Same caveat as #4: 000880's `down()` throws on unnamed-constraint drivers (`:178-190`). Not a defect in this file.

---

## 7. `2026_10_02_000500_create_tf_ingest_clues_table.php` — **REVERSIBLE**

`down()` at **:50-53**:
```php
    public function down(): void
    {
        Schema::dropIfExists('tf_ingest_clues');
    }
```
`up()` (:37-48) is one `Schema::create` with 2 indexes, both dropped with the table. The docblock calls this *"a ledger of defects, appended, never upserted"* (:32-33) — i.e. pure append-only data with no update semantics that a drop could leave half-undone. Not a member of any FK family. **VERIFIED.**

---

## 8. `2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php` — **REVERSIBLE**

`down()` at **:154-164**:
```php
    public function down(): void
    {
        // Reverses up() exactly: the same list, dropped. A down() that dropped
        // fewer columns than up() added, or renamed one on the way, would not        // be a down().
        $this->eachOwnedColumn(self::DROP, function (string $column): void {
            Schema::table(self::TABLE, function (Blueprint $table) use ($column): void {
                $table->dropColumn($column);
            });
        });
    }
```

The docblock (:196-202) claims a *previously measured* bug — that `down()` once routed its dropper through an unconditional `hasColumn` guard, so every column `up()` had just added was "found present, skipped, and never dropped: `down()` executed ZERO DDL… `removed: []`". I traced the current helper to check whether that fix is actually in place:

- `self::COLUMNS` (:134-137) = `['recent_repliers_type', 'recent_repliers_id']` — the same list `up()` walks.
- `addColumn()` (:177-186) `match` has a case for **both** names plus a throwing `default` — so `up()` cannot add a column it cannot name.
- `eachOwnedColumn()` derives the predicate from the direction: `:243-253` `$actWhenPresent = match ($direction) { self::ADD => false, self::DROP => true, default => throw … }`, then `:255-257` `if (Schema::hasColumn(self::TABLE, $column) !== $actWhenPresent) { continue; }`.

So on `DROP`, work fires only when the column **is** present — the inversion the docblock describes is genuinely corrected. The docblock's behavioural claim (`removed: []`) is **UNVERIFIED** — I read the code, I did not run it. The code path is correct as written.

Up/down symmetry: 2 columns in, 2 columns dropped, same list object. **VERIFIED.**

---

## 9. `2026_10_04_000400_add_star_gift_host_and_availability_columns.php` — **REVERSIBLE**

`down()` at **:149-158**:
```php
    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->eachOwnedColumn($table, self::DROP, function (string $name) use ($table): void {
                Schema::table($table, function (Blueprint $blueprint) use ($name): void {
                    $blueprint->dropColumn($name);
                });
            });
        }
    }
```

Same fix, same shape, same trace:
- `self::TABLES` (:112-115) = `['tf_stars_transactions_stargift', 'tf_saved_star_gifts_gift']`
- `self::COLUMNS` (:126-130) = `['availability_issued', 'host_id_type', 'host_id_id']`
- `addColumn()` (:168-177) has a case for all three names plus a throwing `default`.
- `eachOwnedColumn()` (:226-253) derives `$actWhenPresent` from `$direction` exactly as in #8; `:246-248` applies the `!==` comparison per table.

Symmetry: 2 tables × 3 columns = 6 added, 6 dropped. `up()` (:138-147) and `down()` (:149-158) are structurally identical over the same two constants. The docblock's claim at :190-193 that all six previously survived `down()` is **UNVERIFIED** behaviourally; the current predicate is correct as written.

Both tables sit under FK families created later — `tf_stars_transactions_stargift` under `tf_stars_transactions` (000810) and `tf_saved_star_gifts_gift` under `tf_saved_star_gifts` (000840). Both sort after 2026_10_04, so both `down()`s run first. **VERIFIED.**

---

## 10. `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php` — **REVERSIBLE**

`down()` at **:153-161**:
```php
    public function down(): void
    {
        // Reverses up() exactly: the same column, dropped.
        $this->eachOwnedColumn(self::DROP, function (string $column): void {
            Schema::table(self::TABLE, function (Blueprint $table) use ($column): void {
                $table->dropColumn($column);
            });
        });
    }
```
`up()` (:136-151) match arm `'text' => $table->text($column)->nullable(),` with a throwing `default`. `self::COLUMNS = ['text']` (:126-128). One column in, one column out, same list. The predicate inversion is corrected the same way as #8/#9 (`:216-226`, `:229-231`). **VERIFIED.**

### The 2026_10_10_000200 interaction — verified, and it is clean

I read `2026_10_10_000200_require_tf_todo_lists_title_text.php` in full. Its `down()` at **:184-200** is:
```php
    public function down(): void
    {
        if (! $this->columnIsPresent()) {
            return;
        }

        // The reverse is unconditionally safe and needs no pre-flight: relaxing a
        // constraint cannot reject, truncate or reinterpret a value. It restores
        // exactly the spelling `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php`
        // shipped — `$table->text($column)->nullable()` — so a rollback lands the
        // column where that migration left it, with no default and no data change.
        Schema::table(self::TABLE, function (Blueprint $blueprint): void {
            $blueprint->text(self::COLUMN)
                ->nullable(true)
                ->change();
        });
    }
```

Two checks:

1. **Ownership is disjoint.** 000200's `down()` **relaxes nullability; it never drops `text`.** So there is no double-drop and no "down() drops something another migration's down() also references." Reverse-order rollback runs 000200 (`nullable(true)->change()`) → then 000500 (`dropColumn('text')`). Sequence is sound.
2. **The claim at :190-194 is TRUE.** 000200 restores `text($column)->nullable()`, and 000500's `up()` at **:141** declares exactly `$table->text($column)->nullable()`. I verified both spellings character-for-character against the two files. **VERIFIED** — this is a docblock assertion about behaviour and the code backs it.

Note also that 000200's `up()` has a pre-flight that **throws** on any NULL rows (:215-238). That refusal is on the forward path only and does not affect this file's reversibility.

---

# DEFECTS

**None.** All10 files are genuinely reversible on code inspection. No file exhibits any of the six listed defect shapes:

| Defect shape | Result |
|---|---|
| `down()` empty/no-op while `up()` added | none |
| `down()` drops data with unundoable backfill semantics | none — no `up()` in this set contains a data write (verified by reading each body) |
| `down()` drops what a later `up()` needs | none — #4/#6 have FK coupling to000800/000880, but reverse ordering clears it |
| `down()` drops something another `down()` references | none — 000200/000500 column ownership is disjoint |
| schema drift, `up()` not reflected in `down()` | none — all six additive files walk one shared `COLUMNS`/`TABLES` constant in both directions |
| asymmetric, `up()` adds more than `down()` drops | none — 1:1 and 6:6 verified |

## Findings outside the 10 files (real, verified, not counted against them)

1. **Stale docblock contradicts shipped schema.** `src/Schema/Mirror/MirrorFactWriter.php:121-128` states: *"`starGiftUnique` carries `availability_issued:int`; the shipped `tf_saved_star_gifts_gift` DDL has `availability_total` but no `availability_issued`."* This is no longer true — file #9's `up()` adds it to both star-gift tables, and the generated casts confirm it (`src/Schema/Generated/Models/TfSavedStarGiftsGift.php:99-101`, `TfStarsTransactionsStargift.php:99-101`). **VERIFIED** by reading both. Not a reversibility defect; it is a comment that misdescribes the current schema and would mislead the next reader.

2. **SQLite full-rollback halts upstream of #4 and #6.** `2026_10_04_000800:240-254` and `2026_10_04_000880:178-190` throw when the driver records no FK constraint names. This is a deliberate, documented refusal rather than an oversight, but it means on SQLite the `down()` of #4 and #6 is unreachable — the rollback stops at the FK migration, not at these files. On MySQL both are clean.

## Honest limits of this audit

- I did not execute any rollback. Every verdict is code-level. Behavioural claims quoted from docblocks (the "measured `removed: []`" notes in #8 and #9) are marked **UNVERIFIED** — I confirmed the *code path* is correct, not the historical measurement.
- I did not check the eight `FAMILY_*` FK migrations against these tables exhaustively beyond the prefix/root constants; I confirmed membership by reading `const FAMILY_ROOT`/`FAMILY_PREFIX` in all 8 (roots: `tf_channels`, `tf_chats`, `tf_stars_transactions`, `tf_dialog_filters`, `tf_stars_subscriptions`, `tf_messages`, `tf_users`, `tf_saved_star_gifts`).
- MySQL-vs-SQLite DDL divergences (e.g. whether `dropColumn` on a TEXT column with no index behaves differently) were not exercised.
