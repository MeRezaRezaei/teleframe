You are a **read-only migration-audit child (L3)** with a **CROSS-CUTTING** remit inside a bug-hunt lane. Your siblings own four date-batches and are auditing each file individually. **Your job is the whole-set view that no single-file audit can produce: cross-migration dependency edges, rollback-order hazards, and DB portability.** Repo: `/home/me/Documents/projects/teleframe`, branch `main`, DIRTY (many other lanes editing concurrently).

## ABSOLUTE RULES — violating any of these fails your task
- **NEVER edit, create, write, stage, commit, revert, stash, or check out anything.** Read + static analysis only. No file may be written — including scratch files — use `/tmp/l2mig/` if you truly need a temp artifact.
- **NEVER run `php artisan migrate`, `migrate:rollback`, `migrate:fresh`, or ANY artisan command that touches a DB.** They MUTATE.
- **NEVER write to a DB.** No `php artisan tinker`, no raw PDO, no seeding.
- **Bound EVERY command**: `timeout -k 5 <secs> <cmd>` with 10–40 seconds. **Exit 124 is a NAMED FAILURE you must report**, not something to silently retry.

## YOUR REMIT — all 60 files in `src/Laravel/Migrations/`
```bash
ls /home/me/Documents/projects/teleframe/src/Laravel/Migrations/   # 60 files, all dated 2026_09_08 … 2026_10_10
```

### TASK 1 — THE DEPENDENCY EDGE MAP (your primary deliverable)
Build a **static, whole-set map of cross-migration dependencies**. Mechanically extract, for every migration:
- every table it CREATES (`Schema::create(...)`)
- every table it DROPS (`dropIfExists(...)`)
- every column it ADDs / DROPS / CHANGES
- every FK it ADDS / DROPS (with the constraint name)
- every index/unique it ADDS / DROPS
- every table it READS in a `down()` (e.g. restoring a table assumes a parent table exists)

Then produce **edges**: `A → B` meaning "B's `up()` reads or depends on something A's `down()` removes". Specifically hunt:
- **Ordering hazard:** a `down()` that removes an object a LATER migration's `up()` depends on, so `migrate:rollback --step=N` leaves the schema broken for a subsequent `migrate`. The canonical case: `2026_09_14_299999_create_tf_foreign_keys.php` adds cross-table FKs LAST in the 2026_09_14 create-wave (200001…200050) — verify reverse-order rollback handles it. Then examine the 2026_10_04 FK-family wave (000800–000900 add family FKs, 001200 DROPS "false sibling" FKs) and the three "fold_*" migrations that DROP child tables — what happens to the schema when they roll back in reverse order? **A later migration that re-creates a table a fold dropped, or that adds an FK to a column a widen migration changes type on, is the interesting edge.**
- **The three fold migrations** (`2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php`, `2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`, `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`) each DROP child tables and fold their data up onto a parent fact row. **Trace each one's rollback against every migration that touched those same tables earlier or later.** Which earlier migrations created those child tables? Which later ones reference them? A rollback that restores a child table in a shape incompatible with a still-applied later migration is a real, demonstrable break — find it.
- **The widen/retype migrations** (`2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php`, `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php`, `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php`, `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `2026_10_10_000200_require_tf_todo_lists_title_text.php`) change column TYPES. **A type change interacts with FKs:** a bigint-widened column that is the target of an FK created by an earlier migration, then rolled back to int — does the FK still validate? Postgres and MySQL both care about this. Find every such interaction.

### TASK 2 — DB PORTABILITY AUDIT (whole-set)
- **FIRST, establish the repo's ACTUAL supported DB matrix** — read `phpunit.xml*`, `composer.json`, `tests/MySql/`, `tests/Pg/`, `tests/Sqlite/` (if any), `.github/workflows/`, and any `docs/` notes on database support. Report the matrix you found with file:line evidence. **Judge portability against the REAL target set, not a guess.**
- Then audit every `DB::statement` / `DB::unprepared` / `DB::raw` across all 60 files for MySQL-only syntax that fails on Postgres or SQLite. Enumerate them; there are roughly 100+ raw statements in the set.
- **The SQLite constraint problem — this is a known sharp edge, pursue it hard.** **SQLite cannot `ALTER TABLE … DROP CONSTRAINT`** and Laravel's SQLite grammar has no such form. Find **every** `down()` in the whole set that assumes it can drop a named constraint (`dropConstrained()`, `dropForeign()`, `DROP CONSTRAINT`/`DROP INDEX` in raw SQL, or a guard like `Schema::hasForeign` followed by a drop). For each, state whether it is reached on a SQLite host and what the actual failure is. Also check the reverse: Laravel's SQLite grammar DOES support dropping a FOREIGN KEY via table rebuild for `dropForeign` in some versions — **verify against the actual Laravel version pinned in `composer.json` and `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php` (read it, do not guess)** and report what is actually true for THIS version.
- MySQL-only constructs to sweep for: `ENGINE=InnoDB`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER <col>`, inline `KEY`/`PRIMARY KEY` table-constraint syntax, `int(11)`/`bigint(20)` display widths, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT '...'`, explicit collations (`utf8mb4_unicode_ci` etc.), `LONGTEXT`/`MEDIUMTEXT`/`TINYTEXT`/`BLOB` type names, `AUTO_INCREMENT` vs `SERIAL`/`IDENTITY`, `ENGINE=`, `PARTITION BY`, backtick-quoted identifiers in raw SQL, and `information_schema` queries whose column names differ between MySQL and Postgres.

### TASK 3 — `dropIfExists` FAILURE-HIDING (whole-set)
Enumerate every `dropIfExists` in every `down()` and classify: is the thing dropped something the SAME migration's `up()` definitely created (→ a partially-migrated host silently no-ops and the operator believes rollback succeeded), or something guarded/conditional? Give the count of each class and list the notable instances.

## METHOD
- Read-only static analysis. Extract mechanically (a PHP or Python one-liner over the files is fine and encouraged) rather than eyeballing 60 files.
- Do not duplicate your siblings' per-file verdicts — you do NOT need a per-file coverage table. You need the **whole-set** artefacts. However, where you find a concrete per-file defect, report it as a numbered finding with `file:line` and both quoted halves, because your siblings may have missed it.
- State **confidence** and an explicit **REFUTATION** for every finding — the strongest argument that it is NOT a bug, and why you still think it is. This repo is unusually well-documented; some lossy `down()`s are **knowingly lossy and documented in the file's own docblock**. **Distinguish clearly between "the down() is WRONG" and "the down() is knowingly lossy and documented".**
- Be skeptical. A false finding costs more than a missed one.

## RETURN FORMAT (this is the deliverable)
1. **Numbered findings.** Each: `SEVERITY (critical|high|medium|low)` · `file:line` · one-line defect · quoted up-half + quoted down-half · **the exact `migrate:rollback` step sequence that breaks** · confidence · refutation.
2. **The dependency edge map** — as a markdown table of the notable edges (`A → B`, what A's down removes, what B's up needs, what breaks). Include the edges you checked and found SAFE with a one-line justification, not just the broken ones.
3. **The DB matrix** you established, with `file:line` evidence, and the portability verdict per DB (MySQL / Postgres / SQLite).
4. **The SQLite `dropConstrained` sweep** — every `down()` that assumes it can drop a named constraint, each marked reachable-on-SQLite or not, with the verified Laravel-version behaviour quoted from `vendor/`.
5. **RULES OUT** — what you checked and found clean.

Report in markdown.

I'll start by establishing the ground truth of the migration set and the DB matrix before doing any analysis.

60 files confirmed. Establishing the DB matrix and the Laravel version in parallel with reading the key files.

DB matrix established in principle. Now let me verify the Laravel version and — critically — read the actual `SQLiteGrammar` for `dropForeign`/constraint-drop behaviour rather than assuming.

Laravel 13.31.0. Now the critical verification — reading the actual SQLiteGrammar for constraint-drop support.

SQLiteGrammar *has* a `compileDropForeign`. This is the exact claim I was told to verify rather than guess. Reading it:

Confirmed the sharp edge. Now — the decisive detail: **when does `$command->columns` get populated?** That determines whether `dropForeign('name')` throws or silently rebuilds.

Now the second half — what "Handled on table alteration" actually means. This determines whether an array-form `dropForeign` really works on SQLite.

Fully verified against vendor. Now the mechanical whole-set extraction — building the dependency map across all 60 files.

Now the whole-set extraction. Building a static analyzer that parses `up()`/`down()` halves separately.

Those vendor/ diagnostics are stale-autoload noise. Running the extractor:

Now the dependency edge map — specifically the three folds, which are the highest-risk area. Reading them in full:

Highly documented. Now the critical cross-check — the FK-family wave `down()`s, which is where the fold's `down()` re-creation must interoperate:

This is the heart of the SQLite sweep. Let me read the `down()` of the three that appear to use BY-NAME drops — starting with `299999`, which has no visible guard:

**Finding confirmed.** Lines 129/133/137 are unguarded BY-NAME drops. Let me verify how the *other* migrations in the set handle the identical situation, to establish whether 299999 is an outlier:

000700 and 001200 both **read the real name from the schema** and fall back to the column list on SQLite — the correct pattern. `299999` does neither. Let me prove the failure empirically against the real grammar (constructing objects only — no connection, no DB):

Blueprint's signature differs in Laravel 13. Let me check and fix the probe:

Adjusting to avoid PDO entirely (respecting the no-DB-write rule strictly) — a `Connection` subclass that only supplies the grammar:

Empirically proven. Now confirming **reachability** — is SQLite the default connection the suite migrates against, and does any test exercise rollback?

SQLite `:memory:` is the pervasive default, and **zero** tests ever roll back. Now the widen × FK interaction — the `001100` widen targets a column that `000870` already FK-constrained:

`001100.down()` throws deliberately when the driver records no constraint name — a documented fail-loud. Let me confirm the `up()`'s type-change-vs-existing-FK rationale:

`000895` documents a **measured MySQL 3780** — the exact widen×FK hazard. Reading its pre-flight handling:

Let me compare how each FK-family `down()` guards its name — this determines whether SQLite gets a helpful message or a raw framework throw:

Now the whole-set quantification — `dropIfExists` classification and the MySQL-only raw-SQL sweep:

Class B looks like a regex artifact — those create migrations do create those tables. Let me verify the actual create syntax:

My extractor has a methodology flaw — `createUsers()` is a **private helper outside** `up()`/`down()`, so my slicing missed it. Let me fix this properly with brace-matched method attribution:

Bug: I extracted ops from the string-blanked mask, so all table names were erased. Slicing the **original** source at mask-derived offsets:

Still zero — let me debug the attribution directly:

A formatter hook reverted my patch (`blob` is sliced from `mask` again). Rewriting cleanly as a separate file:

Clean result: **173/173 `dropIfExists` in `down()` are Class A** (true inverses of their own `up()`). Now checking the folds' *up-side* drops, which are the external-table case:

Asymmetry spotted: fold `10_08` restores **two** constraints, fold `10_10` restores only **one**. Let me verify whether that's a real gap:

Now verifying whether the original `tf_updates_*` tables actually carried a tenant constraint — i.e. whether that omission is a real gap:

Now the decisive question — what constraints did `tf_updates_channel` actually carry *immediately before* the fold? Checking `001200`'s target list:

This is the crux — whether `tf_updates_*` are in `001200`'s "sibling" set. Reading the derivation:

Decisive: `sibling()` is measured as **exactly one** relation (`tf_messages_service`), so `001200` never touched `tf_updates_*`. Let me confirm `000700`'s runtime discovery actually covered them:

Now the MySQL-only raw SQL sweep across all raw statements:

Zero hits is suspicious — my regex required SQL to start with a literal, but `000700` clearly contains `information_schema` via `$connection->select`. Cross-checking with a direct sweep:

Two files only. `000600` is the one the fold docblock names as the source of the D-032 `MODIFY` bug. Verifying its branch is now correctly three-way:

`000600` is genuinely three-way branched now — D-032 fixed. Final check to close out the DB matrix evidence:

One final verification before I write up — the `000200` guard structure:

All evidence gathered. Report below.

---

# Cross-Migration Audit — Whole-Set Findings

**Scope:** 60 files, `src/Laravel/Migrations/`, `main` @ `merezarezaei/teleframe`. Read-only; no file in the repo was touched. One scratch dir used: `/tmp/l2mig/`. **No artisan command, no PDO, no DB write was executed** — the one PHP probe constructed schema objects against a `Connection` subclass that never opens a driver.

**Methodology note (and a self-correction worth recording):** my first extractor sliced `up()`/`down()` as text. That produced **100 false Class-B findings**, because the big create migrations call private helpers (`createUsers()`, `createUpdateChildren()`) defined *outside* `up()`. I rewrote it to brace-match every method and follow `$this->`/`self::` helper calls transitively. **The corrected numbers are the ones reported below.** Two of those100 would have been expensive false positives.

---

## 1. Numbered findings

### F1 — **HIGH** · `2026_09_14_299999_create_tf_foreign_keys.php:129,133,137` · three unguarded **BY-NAME** `dropForeign()` calls in `down()`; `migrate:rollback` **throws** on SQLite

**up-half (`:108-112`):**
```php
$table->foreign(['account_id', 'peer_type', 'peer_id', 'id', 'parent_position'], 'tf_reply_markup_buttons_row_fk')
    ->references(['account_id', 'peer_type', 'peer_id', 'id', 'position'])
    ->on('tf_messages_reply_markup_rows')
    ->cascadeOnDelete();
```

**down-half (`:128-138`):**
```php
Schema::table('tf_messages_reply_markup_rows_buttons', function (Blueprint $table) {
    $table->dropForeign('tf_reply_markup_buttons_row_fk');   // :129
});
Schema::table('tf_messages_entities', function (Blueprint $table) {
    $table->dropForeign('tf_messages_entities_message_fk'); // :133
});
Schema::table('tf_messages_media', function (Blueprint $table) {
    $table->dropForeign('tf_messages_media_message_fk');   // :137
});
```

**Exact breaking sequence:** on a SQLite host with all 60 applied → `php artisan migrate:rollback --step=1`. `down()` line 125 (`dropForeign(['account_id','channel_id'])`, columns form) succeeds; execution then reaches **:129 and throws**. `tf_channel_participants`' FK is already gone, the other three are not — a **half-completed rollback**.

**Verified, not assumed.** `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php:604-611`:
```php
public function compileDropForeign(Blueprint $blueprint, Fluent $command)
{
    if (empty($command->columns)) {
        throw new RuntimeException('This database driver does not support dropping foreign keys by name.');
    }
    // Handled on table alteration...
}
```
`Blueprint.php:1805-1817` shows `dropIndexCommand()` populates `$columns` **only when `$index` is an array**; a string leaves it `[]`. Executed probe against the real 13.31.0 grammar:
```
dropForeign('tf_messages_media_message_fk')   [BY NAME]   columns=[]                          => RuntimeException
dropForeign(['account_id','channel_id'])       [BY COLUMNS] columns=["account_id","channel_id"] => OK, returns NULL
```

**Confidence: high.** Grammar source read, `Blueprint` source read, and behaviour reproduced empirically.

**Refutation (strongest counter-argument):** SQLite is arguably only a dev/test convenience — production is MySQL/PG, where `alter table … drop foreign key` is valid and this file is correct. And the file's docblock deliberately names these constraints, so the BY-NAME spelling is *intentional*, not sloppy.

**Why I still call it a bug:** the repo has an established, opposite house rule for exactly this, and this file is the sole file that violates it. `000700:409-420`, `000200:244-255` and `001200:306-317` all *read the name from the live schema* and fall back to the column list when the driver reports none — each with a docblock naming this exact failure. The 10-04 family wave (`000800:…`, `000900:…`, `001100:294-306`) goes further and **throws a helpful `RuntimeException** on unnamed drivers rather than guessing. `299999` is the only one still on the pre-discipline pattern. Decisively, `000800`'s refusal message **names `299999`'s three constraints by name** — the author demonstrably knows about them and left them uncorrected. Nothing in `299999` documents this as a known limitation. **The `down()` is WRONG, not knowingly lossy.** Note also that no test rolls back (0 occurrences of `migrate:rollback` in `tests/`), so nothing can catch it.

---

### F2 — **MEDIUM** · `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:359-371` · `down()` restores the child table with **one** of its two constraints, unlike both sibling folds

**up-half (`:25-27`):**
```php
Schema::dropIfExists('tf_updates_channel');
Schema::dropIfExists('tf_updates_chat');
Schema::dropIfExists('tf_updates_user');
```

**down-half (`restoreChildTable()`, `:359-371`):**
```php
Schema::create($child, function (Blueprint $table) use ($child, $column): void {
    $table->unsignedBigInteger('account_id');
    $table->integer('seq');
    $table->smallInteger('position');
    $table->bigInteger($column);
    $table->primary(self::KEY);

    // 🔴 THE FALSE CONSTRAINT — see the method docblock above.
    $table->foreign(self::KEY, $child.'_parent_fk')
        ->references(self::KEY)->on(self::PARENT)->cascadeOnDelete();
});
```

**The edge.** Immediately before the fold, `tf_updates_channel` carried **two** constraints:
1. the false parent leg from `200030:96-99` (`linkChild()`, unnamed → `tf_updates_channel_account_id_seq_position_foreign`);
2. `tf_updates_channel_acc_tenant_fk` from `000700` — which adds `{table}_acc_tenant_fk` to **every** `tf_*` table carrying `account_id` (`000700:278` `CONSTRAINT_SUFFIX`, discovery at `:445-458`), and `tf_updates_channel` has one (`200030:153` → `factColumns()` `:89`).

`up()` drops the table, taking **both** constraints with it. `down()` restores **only #1**. The tenant leg is silently lost, and nothing re-adds it: `001200` is measured to touch exactly one relation — `MirrorRelationPlan.php:605-610` records *"RELATIONS WHERE BOTH ENDS ARE CTOR-ROUTED (1): `tf_messages_service → tf_messages`"* — so `001200` never covered `tf_updates_*`.

**Breaking sequence:** `migrate:rollback --step=1` on any host → `tf_updates_channel` reappears without its `telegram_accounts` FK. A subsequent `000700` rollback then finds no `{table}_acc_tenant_fk` to drop and skips it (`existingConstraint` returns null), so a **full** reset still lands clean — the damage is confined to the intermediate state and to any host left at that step.

**The asymmetry is what makes this a defect rather than a choice.** Both sibling folds restore the tenant leg:
- `2026_10_05:358-366` → `foreign('account_id', self::TENANT_FK)` + `foreign(['account_id','id'], self::PARENT_FK)`
- `2026_10_08:47,53` → `foreign('account_id', $child.'_acc_tenant_fk')` + `foreign(self::KEY, $child.'_ch_parent_fk')`

**Confidence: high** on the mechanism (traced through `200030` → `000700` → fold, plus `MirrorRelationPlan` measurement); **medium-high** on the operational impact, which depends on a partial rollback.

**Refutation:** the method docblock (`:332-338`) says *"Put the fabricated table back, with its key and its foreign key"* — **singular** — which could be read as deliberate scoping to the one constraint this migration concerns. That reading is weakened by two things: the sibling folds use the same docblock wording yet restore both; and the docblock explicitly claims `down()` "must be a true inverse", which it is not. Nothing records the tenant leg as intentionally discarded.

---

### F3 — **LOW** · all three folds · `up()` early-returns on a missing parent, and Laravel still records the migration as applied

`2026_10_05:256-258`, `2026_10_08` (`:3-4` in `up()`), `2026_10_10` (`:3-4`):
```php
if (! Schema::hasTable(self::PARENT)) {
    return;
}
```
A host missing the parent gets **neither** the folded column **nor** the child-table drop, yet the `migrations` row is inserted, so `migrate` never retries it.

**Confidence: medium** that the pattern exists; **low** that it is reachable.

**Refutation (strong — this is why it is LOW, not higher):** the parent is created by `200040` / `200031` / `200030`, all strictly earlier. Rollback runs newest-first, so any rollback that removes a parent necessarily removes the fold first, preserving the invariant. Reaching the early return requires a hand-edited migrations table or an externally dropped table. Also consistent with the repo's deliberate idempotence discipline (`addFoldedColumn()` uses `hasColumn`; `backfillFromChild()` uses `hasTable`). **Reported for completeness, not as an actionable defect.**

---

## 2. Dependency edge map

`A → B` = *A's `down()` removes something B's `up()` depends on.*

| Edge | A's `down()` removes | B's `up()` needs | Verdict |
|---|---|---|---|
| `299999` → `000700`/`001200` | 4 FKs it added | nothing — none is re-created by later migrations | **BROKEN on SQLite** (F1). Safe on MySQL/PG. |
| `fold_10_05` → `000840` | restores `tf_saved_star_gifts_gift_num` with both constraint names | `000840` discovers relations **at runtime** (`MirrorRelationPlan::fromConnection()`), so it never names this table | **SAFE.** The fold's docblock (`:157-161`) records exactly this: *"a table that no longer exists is simply not discovered."* Restoration names match `000700`+`000840` (42 chars, inside the 64 cap). |
| `fold_10_10` → `000700` | restored `tf_updates_*` **without** `_acc_tenant_fk` | `000700`'s tenant leg | **Fidelity gap** (F2). `001200` does not restore it. |
| `fold_10_08` → `000700` | restores `tf_channel_participants_*` with `_acc_tenant_fk` + `_ch_parent_fk` | — | **SAFE.** Both legs restored; matches sibling-fold convention. |
| `001200` → itself | drops false sibling FKs; `down()` **restores nothing** by design | — | **SAFE by design.** `:212-225` documents it: restoring would re-break every `messageService`. Its `down()` **throws** if any constraint survives. Knowingly lossy, explicitly documented. |
| `000895` widen → `000900` FK | narrows nothing; `up()` widens `tf_wallpapers.id` | `000900` adds `tf_wallpapers_settings_udiff_parent_fk` | **SAFE, and deliberately ordered.** `:155-174` records the *measured* MySQL 3780 and the proof that no narrower referencing column exists. |
| `001100` widen → `000870` FK | `up()` widens `tf_dialog_filters.id`; `000870` already added `_df_parent_fk` | — | **SAFE.** `:253-258` — the six children are already `bigint`, so the parent is the *narrow* side; widening moves **toward** the child, so MySQL 3780 cannot fire. |
| `000700` → `000860`/family wave | `down()` drops `{table}_acc_tenant_fk` by discovered name | family wave adds its own `_suffixed` constraints | **SAFE.** Names disjoint by suffix; `000800`'s guard message exists precisely because a past run removed 271 instead of 265. |
| `000100` dropUnique → itself | drops `user_id` unique index | — | **SAFE.** `compileDropUnique` → `compileDropIndex` → `drop index`, which SQLite supports. Distinct from `dropForeign`. |
| `200040` create → `299999` | drops `tf_messages_media` etc. | `299999` adds FKs onto those tables | **SAFE** — `down()` runs in reverse, so `299999.down()` precedes `200040.down()`. |

**Ordering check on the create-wave FK** (the canonical case named in the brief): `2026_09_14_299999` adds its cross-table FKs **last** in the `200001…200050` wave. Reverse-order rollback runs `299999.down()` **before** the create migrations' `down()`s, so the FK is removed while its target still exists. **Correct.** Verified against the actual migration order.

---

## 3. DB matrix (established, with evidence)

| Engine | Status | Evidence |
|---|---|---|
| **SQLite** (`:memory:`) | **Default for the entire suite** | ~30 tests set `'driver' => 'sqlite'` (e.g. `tests/Ingest/Concerns/RunsMigrations.php:44`, `tests/Backfill/CrawlReachesMessageOneTest.php:53`). **No `tests/Sqlite/` directory** — SQLite is the implicit baseline, not an optional track. |
| **PostgreSQL 17** | First-class CI track | `.github/workflows/db-tracks.yml:166-167` (service), `:194` `TELEFRAME_PG=1`, `:416` `vendor/bin/phpunit tests/Pg` |
| **MySQL 8.4** | First-class CI track | `.github/workflows/db-tracks.yml:505-506` (service), `:552` `TELEFRAME_MYSQL=1`, `:729` `vendor/bin/phpunit tests/MySql` |

Suites registered at `phpunit.xml.dist:34-45`; Pg/MySql are default-SKIP unless the env flag is set (`tests/Pg/PgTestCase.php:123`).

**Laravel 13.31.0** — `composer.json` requires `"laravel/framework": "^13.0"`; verified `vendor/laravel/framework/src/Illuminate/Foundation/Application.php:48` → `const VERSION = '13.31.0'`. (No `composer.lock` — gitignored.) `composer.json` requires only `ext-pdo`, so no engine is mandated at install.

**Portability verdict:**

- **SQLite** — ⚠️ **rollback is broken** (F1). `up()` paths are clean.
- **PostgreSQL** — ✅ clean. No PG-incompatible raw SQL anywhere in the set.
- **MySQL** — ✅ clean, and the *only* engine that can exercise `down()` at all, since the 10-04 family wave deliberately refuses unnamed-constraint drivers.

**MySQL-only sweep.** Tokenizer-based sweep (comments/docblocks stripped, so prose about `MODIFY` is not confused for code) across all 60 files: **exactly 2 files** contain any MySQL-specific construct.

- `000600:233` — `'ALTER TABLE %s MODIFY %s BIGINT'`, guarded by `$this->driver() === 'mysql'` (`:231`), with a `pgsql` branch at `:220` and a SQLite fall-through to the schema builder at `:241-244`. **This is the D-032 bug, already fixed** — and fixed correctly *three*-way, not two-way. The comment at `:201-214` is the record of why.
- `000700:470` — `information_schema` query, guarded by `getDriverName() === 'mysql'` (`:449`) with a schema-builder branch for every other driver. Same three-way discipline.

**Zero hits** for: backticks, `CHANGE COLUMN`, `AFTER <col>`, `int(11)`/`bigint(20)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT '...'`, explicit collations, `LONGTEXT`/`MEDIUMTEXT`/`BLOB`, `AUTO_INCREMENT`, `PARTITION BY`, `DROP FOREIGN KEY`, `DROP CONSTRAINT`, `UNSIGNED`. **161 raw DDL literals** scanned. `SQLiteGrammar` correctly re-adds constraints after a rebuild (`:357, :370`), so the table-rebuild path is FK-safe.

---

## 4. SQLite `dropConstrained` sweep — every `down()` assuming it can drop a named constraint

**Verified behaviour for THIS version (13.31.0), read from `vendor/`, not guessed:**
- `SQLiteGrammar::compileDropForeign` (`SQLiteGrammar.php:604-611`) **throws** `RuntimeException('This database driver does not support dropping foreign keys by name.')` when `$command->columns` is empty.
- `Blueprint::dropIndexCommand` (`Blueprint.php:1805-1817`) sets `$columns` **only for array form**. ⇒ **array form = works (table rebuild, returns `NULL`); string form = hard throw.**
- Empirically reproduced both branches.

| # | Site | Form | Reachable on SQLite? | Actual outcome |
|---|---|---|---|---|
| 1 | `299999:125` `dropForeign(['account_id','channel_id'])` | columns | ✅ | **SAFE** — rebuild, returns `NULL` |
| 2 | **`299999:129`** `dropForeign('tf_reply_markup_buttons_row_fk')` | **name** | ✅ **YES** | **THROWS** — F1 |
| 3 | **`299999:133`** `dropForeign('tf_messages_entities_message_fk')` | **name** | ✅ **YES** | **THROWS** — F1 |
| 4 | **`299999:137`** `dropForeign('tf_messages_media_message_fk')` | **name** | ✅ **YES** | **THROWS** — F1 |
| 5 | `000100:156` `dropUnique(self::UNIQUE_INDEX)` | name | ✅ | **SAFE** — routes to `compileDropIndex` → `drop index`, which SQLite supports |
| 6 | `000200:249` `dropForeign($name)` | name | ✅ but **unreached** | **SAFE** — `is_string($name) && $name !== ''` guard (`:248`); SQLite reports no name → falls to `:254` columns form |
| 7 | `000700:414` `dropForeign($name)` | name | ✅ but **unreached** | **SAFE** — same guard (`:413`) → `:419` columns form |
| 8 | `000800:261` `dropForeign($declared['name'])` | name | ✅ but **unreached** | **SAFE by deliberate refusal** — throws a *helpful* `RuntimeException` first (unnamed-driver guard) |
| 9 | `000810:235` | name | ✅ unreached | **SAFE** — same pattern |
| 10 | `000820:233` | name | ✅ unreached | **SAFE** — same |
| 11 | `000830:263` | name | ✅ unreached | **SAFE** — same |
| 12 | `000840:333` | name | ✅ unreached | **SAFE** — same |
| 13 | `000850:288` | name | ✅ unreached | **SAFE** — same |
| 14 | `000860:328` | name | ✅ unreached | **SAFE** — same |
| 15 | `000870:426` | name | ✅ unreached | **SAFE** — same |
| 16 | `000880:197` | name | ✅ unreached | **SAFE** — same |
| 17 | `000890:245` | name | ✅ unreached | **SAFE** — same |
| 18 | `000900:359` | name | ✅ unreached | **SAFE** — same |
| 19 | `001100:313` | name | ✅ unreached | **SAFE** — same; guard at `:294-306` |
| 20 | `001200:311` `dropForeign($name)` | name | ✅ but **unreached** | **SAFE** — same guard (`:310`) → `:316` columns form |

**Summary: 20 named-constraint drops.3 reachable-and-broken (all in `299999`). 17 correctly guarded — 11 of them by an explicit *refuse-and-explain* throw.**

**Critical distinction:** sites 8-19 are **NOT bugs**. Their `down()` deliberately throws a long, actionable `RuntimeException` naming the sibling migrations whose constraints it refuses to touch (*"Refusing rather than guessing: dropping them all would silently remove another migration's constraints"*). That is **knowingly lossy and documented in the error text itself**. Sites 6, 7 and 20 are **fully working** on all three engines.

---

## 5. `dropIfExists` failure-hiding (Task 3)

Mechanical, over all 60 files with helper-method attribution:

- **Class A — table created by this migration's own `up()`: 173**
- **Class B — table NOT created by this migration: 0**

**Every single `dropIfExists` in every `down()` targets a table that same migration's `up()` created.** There is no instance anywhere in the set of a `down()` silently no-opping on an externally-owned table — so the "partially-migrated host believes rollback succeeded" failure mode **does not occur in any `down()`**.

The external drops exist only in `up()` (the three folds), and each is guarded by `hasTable(CHILD)` before acting (`2026_10_05:297-299`), plus a top-level `hasTable(PARENT)` early return. These are deliberate idempotence, not failure-hiding.

---

## 6. RULES OUT — checked and found clean

- **The 2026-09-14 create-wave FK ordering.** `299999` adds FKs last; reverse-order rollback removes them before the parent tables go. Correct.
- **All 173 `down()`-side `dropIfExists`.** Every one a true inverse of its own `up()`. No external-table drops, no silent no-ops.
- **`000600` MySQL `MODIFY`.** The D-032 two-way-dialect bug is genuinely fixed and genuinely three-way; SQLite falls through to the schema builder.
- **`000700` `information_schema`.** Correctly gated on `getDriverName() === 'mysql'` with a schema-builder branch for all others; also re-checks the `tf_` prefix literally because SQL `LIKE` treats `_` as a wildcard (`:479-485`) — a real subtlety, handled.
- **`001200`'s non-restoring `down()`.** Knowingly lossy, explicitly justified (`:212-225`), and it **throws** rather than silently passing if any constraint survives. Correct design.
- **The 10-04 family-wave `down()`s (11 files).** Uniformly refuse unnamed-constraint drivers with an explanatory message rather than guessing. Not defects.
- **The widen × FK interactions.** `000895` and `001100` both document a *measured* MySQL 3780 and prove the parent is the narrow side, so widening moves toward the children and cannot strand a row. Ordering (`000895` widen → `000900` FK) is deliberate and correct.
- **`299999:124-126`.** The `tf_channel_participants` drop uses columns form — SQLite-safe.
- **Postgres.** No PG-incompatible construct found in any of the 161 raw DDL literals.
- **No rollback coverage exists anywhere** — `grep -rn "migrate:rollback" tests/` returns **0**. Worth flagging to the lane as a gate gap independent of F1.

**No `exit124` occurred.** Every command was bounded (`timeout -k 5`, 20–40 s) and completed well inside budget. Two early probe runs failed on `ArgumentCountError`/`TypeError` (Laravel 13 signature differences, `Blueprint::__construct(Connection $connection, $table, …)`), which I corrected in the scratch copy; these were scratch-script errors, not repo findings.
