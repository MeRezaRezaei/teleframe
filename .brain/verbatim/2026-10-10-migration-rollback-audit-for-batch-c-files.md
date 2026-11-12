You are a **read-only migration-audit child (L3)** inside a bug-hunt lane auditing `up()`/`down()` symmetry in Laravel migrations. Repo: `/home/me/Documents/projects/teleframe`, branch `main`, DIRTY (many other lanes editing concurrently).

## ABSOLUTE RULES — violating any of these fails your task
- **NEVER edit, create, write, stage, commit, revert, stash, or check out anything.** You are an auditor. Read + static analysis only. No file may be written — including scratch files — use `/tmp/l2mig/` if you truly need a temp artifact.
- **NEVER run `php artisan migrate`, `migrate:rollback`, `migrate:fresh`, or ANY artisan command that touches a DB.** They MUTATE.
- **NEVER write to a DB.** No `php artisan tinker`, no raw PDO, no seeding.
- **Bound EVERY command**: `timeout -k 5 <secs> <cmd>` with 10–40 seconds. **Exit 124 is a NAMED FAILURE you must report**, not something to silently retry.

## YOUR ASSIGNED SLICE (batch C — 12 files, exactly these)
All in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`:
```
2026_09_29_000100_create_tf_mirror_gap_tables.php        (391 lines)
2026_09_29_000200_create_tf_messages_rich_message_table.php
2026_09_29_000300_create_tf_message_search_table.php
2026_09_29_000400_create_tf_chats_access_hash_table.php
2026_10_02_000500_create_tf_ingest_clues_table.php
2026_10_04_000100_make_user_id_unsigned_unique.php        (234 lines)
2026_10_04_000200_retarget_tenant_foreign_keys.php        (287 lines)
2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php
2026_10_04_000400_add_star_gift_host_and_availability_columns.php
2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php
2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php (348 lines)
2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php (609 lines)
```
Do NOT report findings on any other migration — four sibling lanes own those. Reading another file for context is fine.

## YOUR SLICE IS THE HIGHEST-RISK ONE — THESE ARE THE MUTATING ALTERS
Almost every file here is a **table-altering ALTER migration**, not a simple create. That is exactly where rollback breaks. Prioritise accordingly.

## WHAT COUNTS AS A DEFECT
For EVERY file, read the WHOLE file and decide: **can this migration's `down()` restore exactly the state that existed before its `up()` ran?**

1. **Asymmetric guards / provenance — YOUR TOP PRIORITY.** This slice is full of `Schema::hasColumn()` / `hasTable()` guards (000100 has 3 hasColumn, 000300/000400/000500 each have 2, 000600/000700/etc). Two separate bugs here:
   (a) **`up()` guards but `down()` does not** → `down()` destroys something `up()` never created.
   (b) **BOTH guard, and it is STILL a bug.** A guard tests *state* ("does this column exist?"), never *provenance* ("did MY up() create it?"). If the same column/index was also created by an EARLIER migration, then on a FRESH install `up()` no-ops (already present) but `down()` sees it present and **drops an object owned by a different migration**. Check cross-file: for each guarded object, is it ALSO created by an earlier migration in `src/Laravel/Migrations/`? You may READ other migrations to establish this, even though you do not report on them.
2. **Constraint/index name mismatch — TOP PRIORITY.** `2026_10_04_000100_make_user_id_unsigned_unique.php` makes a column UNIQUE (it has hasIndex/hasForeign/hasConstraint hits) and `000200_retarget_tenant_foreign_keys.php` retargets FKs. **The classic is: `up()` creates a constraint under an AUTO-GENERATED name (Laravel derives it from table+columns) but `down()` drops it by a HAND-WRITTEN name.** Compare, for every constraint added in an `up()`, the exact name string used to drop it in `down()`. Also check `dropConstrained()` — what name does Laravel emit, and does that match what was created?
3. **Data-loss-on-down.** A `down()` dropping a column/table holding data `up()` migrated INTO a new shape without restoring the old shape — silently lossy while reporting success. `000600_retype_saved_star_gift_key_to_bigint` retypes a column: does `down()` retype it back, and is that round-trip actually lossless?
4. **Ordering hazards.** A `down()` deleting something a LATER migration's `up()` depends on. Note `000200_retarget_tenant_foreign_keys` runs BEFORE `000700_add_tenant_foreign_keys_to_mirror_tables` — does rolling back `000200` break `000700`?
5. **`dropIfExists` hiding failure.** A `down()` using `dropIfExists` for something `up()` definitely created.
6. **Raw SQL portability.** Any `DB::statement`/`DB::unprepared`/`DB::raw` with MySQL-only syntax. `000500` (1 stmt) and `000600` (2 stmts) have raw SQL. Note: **SQLite cannot `ALTER TABLE … DROP CONSTRAINT`** and Laravel's SQLite grammar has no such form — flag every `down()` that assumes it can drop a named constraint. Also MySQL-only: `ENGINE=`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER <col>`, inline `KEY`/`PRIMARY KEY` table-constraint syntax, `int(11)` display widths, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, explicit collations. **First establish the repo's ACTUAL supported DB matrix** (check `phpunit.xml*`, `tests/MySql/`, `tests/Pg/`, `composer.json`, `docs/`, CI workflow files) — judge against the real target set, not a guess.
7. **Non-idempotent `up()`.** An `up()` that is NOT idempotent — `migrate` twice, or a host where a previous run half-completed, leaves broken state. The repo prides itself on idempotent ALTERs; find the ones that are not. Raw DDL and `->change()` calls are classic offenders.
8. **Column-definition drift.** An `up()` creating/altering a column with a different type/default/nullability than expected, so a later `->change()` or the fidelity audit (`php bin/audit-fidelity.php` may exist — look for it) sees a mismatch. Compare the `up()` column definition against the model's `$casts`/fillable and, where possible, against the generated schema (`src/Schema/Generated/` — read-only inspection is fine).

## TWO PRIOR FINDINGS TO **EXTEND**, NOT REPEAT (both OUTSIDE your slice — do not report on them)
- `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — `down()` drops a column `up()` may never have created (the provenance bug, category 1b). **Look hard for siblings of this shape in your 12.**
- `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` — `down()` restores 3 tables **without their tenant FK**. **This is the same shape as `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`, which IS in your slice** — check whether `000700`'s `down()` has the same asymmetry. This is a high-value lead; pursue it hard.

## METHOD
- Read every file FULLY — do not sample. Several are 300–600 lines. Use `Read` with a large `limit` and paginate until you have the whole file.
- For each finding: quote BOTH halves (the `up()` lines and the `down()` lines) verbatim with `file:line`.
- Give the **exact rollback sequence that breaks** — e.g. "fresh install `php artisan migrate`, then `php artisan migrate:rollback --step=1` → `SQLSTATE[HY000] … duplicate constraint name`" or "rollback of 000100 on an install where the unique index came from 000200 → index left behind, subsequent migrate fails".
- State **confidence** and, for each finding, an explicit **REFUTATION** — the strongest argument that it is NOT a bug, and why you still think it is. This repo is unusually well-documented; some lossy `down()`s may be **knowingly lossy and documented in the file's own docblock**. **Distinguish clearly between "the down() is WRONG" and "the down() is knowingly lossy and documented".** A docblock saying "down() is deliberately irreversible" makes it documented, not a finding — but note it as residual risk.
- Build a mechanical cross-check to be sure you miss nothing: statically extract, per file, every object added in `up()` (columns, indexes, FKs with their name strings) and every object dropped in `down()`, and diff the two sets. Read-only static analysis is allowed and encouraged.

## RETURN FORMAT (this is the deliverable — be complete and precise)
1. **Numbered findings.** Each: `SEVERITY (critical|high|medium|low)` · `file:line` · one-line defect · quoted up-half + quoted down-half · the exact rollback that breaks · confidence · refutation.
2. **Coverage table — one row per file in your 12, verdict per file**, verdict ∈ `symmetric | asymmetric | lossy-but-documented | unknown`. Every one of your 12 files MUST appear, no gaps. Columns: `file | up-guards | down-guards | constraints/indexes added | dropped in down | name match? | verdict | note`.
3. **RULES OUT** — what you checked and found clean, briefly (this is the proof of negative coverage).

Be skeptical and precise. A false finding costs more than a missed one, but do not soften a real one. Report in markdown.

I'll start by establishing the repo's DB matrix and reading my12 files fully.

DB matrix established: **SQLite + PostgreSQL 17 + MySQL 8.4** (all three are live CI tracks). Now reading my 12 files fully.

Files 1–2 symmetric (19 creates / 19 drops). Continuing.

Files 1–4: pure `Schema::create` + `dropIfExists` — symmetric. (Note: prompt's "2 hasColumn" attribution for 000300/000400 does not match these files — verifying against the 10_04 ones next.)

000300 (10_04) uses a *shared symmetric guard* — up and down share the same predicate, so it's self-consistent. Continuing.

**Critical discovery forming.** The `eachMissingColumn` helper is shared by both directions — `down()` skips any column that EXISTS, which is exactly the column `up()` just added. Let me read the remaining four.

This is the high-value lead. Reading the rest of `down()`.

Now the mechanical cross-check and the specific provenance checks.

Critical finding forming in the 10_04 ALTER family. Verifying against tests and the `factKey()` original definitions.

Found the headline defect. Now verifying it isn't caught by tests, and checking the ordering hazard vs. the prior finding.

The prior finding's shape confirmed as a distinct pattern. Let me verify the guard-inversion is real by checking `hasColumn` semantics precisely, and confirm the 000700 `down()` FK asymmetry concretely.

One more targeted check on the compound rollback ordering.

I have everything I need. Final verification of the coverage counts:

Confirmed — the 20th `Schema::create` in000100 is inside the docblock (line 12), not code. 19 real creates / 19 drops. Writing the report.

---

# Migration Audit — Batch C (12 files, `src/Laravel/Migrations/`)

**Repo DB matrix (established, not guessed):** SQLite (default `composer verify` suite) + PostgreSQL 17 (`tests/Pg`, `pg-tests` CI job) + MySQL 8.4 (`tests/MySql`, `mysql-tests` CI job). All three are live targets. `composer.json` requires `laravel/framework ^13.0`, PHP `^8.3`.

**Read-only compliance:** no file written, no DB touched, no artisan command run. `timeout -k 5` applied to every command; **no exit-124 occurred**.

---

## 1. Findings

### FINDING 1 — **CRITICAL** · `down()` is a guaranteed silent NO-OP (guard predicate is inverted)
**Affects THREE files:** `2026_10_04_000300`, `2026_10_04_000400`, `2026_10_04_000500`

This is the highest-value finding in the slice. All three share one private helper whose guard is correct for `up()` and **exactly backwards for `down()`**.

`2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php:197-210`
```php
private function eachMissingColumn(callable $work): void
{
    if (! Schema::hasTable(self::TABLE)) {
        return;
    }

    foreach (self::COLUMNS as $column) {
        if (Schema::hasColumn(self::TABLE, $column)) {
            continue;          // <-- skips columns that EXIST
        }

        $work($column);        // <-- runs work ONLY when the column is ABSENT
    }
}
```

`up()` half (`:141-145`) passes an **adder**:
```php
$this->eachMissingColumn(function (string $column): void {
    Schema::table(self::TABLE, function (Blueprint $table) use ($column): void {
        $this->addColumn($table, $column);          // adds the MISSING column
    });
});
```

`down()` half (`:148-158`) passes a **dropper** through the *same* helper:
```php
// Reverses up() exactly: the same list, dropped. A down() that dropped
// fewer columns than up() added, or renamed one on the way, would not
// be a down().
$this->eachMissingColumn(function (string $column): void {
    Schema::table(self::TABLE, function (Blueprint $table) use ($column): void {
        $table->dropColumn($column);                // reached ONLY if ABSENT
    });
});
```

**The defect.** The helper runs `$work` only when `hasColumn()` is **false**. In `down()`'s direction that means: *drop a column precisely when it does not exist.* But the columns `up()` just added **do** exist, so `hasColumn()` returns `true`, the loop `continue`s, and `$work` is **never invoked**. `down()` executes zero DDL and returns normally.

The helper's own docblock (`:183-195`) states its intent — *"Run `$work` once per owned column that is not yet in the state `$work` would put it in"* — which is right for the adder and **inverted for the dropper**. The implementation tests *presence*; the stated contract tests *the target state*. The code contradicts its own documentation.

The `down()` comment at `:150` — *"Reverses up() exactly: the same list, dropped"* — is therefore false.

Identical structure and identical defect:
- `2026_10_04_000400:143-152` (`down()`) + `:187-200` (`eachMissingColumn`) — 3 columns × 2 tables = **6 columns never dropped**.
- `2026_10_04_000500:147-155` (`down()`) + `:167-180` (`eachMissingColumn`) — `text` **never dropped**. Its comment at `:149` — *"Reverses up() exactly: the same column, dropped."* — is likewise false.

**Exact rollback that breaks:**
```
php artisan migrate                                  # up() runs;6 columns added
php artisan migrate:rollback --step=1                # for 000300/000400/000500
```
Result: **no error, exit 0, migration row deleted** — and `tf_messages_replies.recent_repliers_type`, `.recent_repliers_id`, `tf_stars_transactions_stargift.{availability_issued,host_id_type,host_id_id}`, `tf_saved_star_gifts_gift.{…}`, `tf_todo_lists_title.text` **all remain in the schema**. A follow-up `php artisan migrate` re-runs `up()`, `hasColumn()` returns `true`, and `up()` skips — recording the migration as applied having done nothing. The rollback contract is silently void while every signal reports success.

This is the *inverse* of the prior finding in `2026_09_14_000000` (whose `down()` destroys what `up()` never created). This one destroys nothing — it is a rollback that never rolls back. Both are the same root cause: **a state guard standing in for a provenance record.**

**Confidence: HIGH.** The control flow is unambiguous and does not depend on driver, dialect, or data. It is provable by inspection alone.

**Refutation (strongest counter-argument):** One could argue the author intended `down()` to be idempotent-by-omission and accepted that rollback is a no-op — i.e. "additive drift-fix migrations are never rolled back in practice, and the helper's job is only to make re-runs safe." That argument fails on three counts: (a) the `down()` comment explicitly claims a true inverse, so it is not a documented one-way, it is a contradicted one; (b) `2026_10_04_000100` and `2026_10_04_000200` in this very slice implement genuine, non-trivial `down()`s and document their one-way limits **explicitly** — so the family's established standard is a real or honestly-flagged `down()`, not a silent no-op; (c) a no-op `down()` is strictly worse than a failing one, because it converts a detectable state error into an invisible one. I do not soften this.

**Scope note:** `grep` across `src/Laravel/Migrations/` confirms these are the **only** `dropColumn` call sites for these six columns anywhere in the migration set — so `down()` is the sole reversal path and there is no compensating migration. Also confirmed: **no test anywhere in `tests/` exercises `down()` for this family** (`grep` for rollback/`down()` against these column names returns nothing). The defect is entirely unguarded.

---

### FINDING 2 — **HIGH** · Compound ordering hazard: `000700.down()` count pin aborts a legitimate full rollback
**File:** `2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:445-458`, `:538-556` (interaction with `2026_10_10_000100`, outside slice)

This is the lead you asked me to pursue hard. **The specific shape of the prior finding does NOT apply to `000700`** — it creates no tables and its `down()` only drops constraints it can prove it owns (see RULES OUT). But there is a **different, real** defect on the same rollback path, surfaced by reading that prior finding's `down()`.

`000700`'s discovery is self-checking (`:455`, inside `tenantTables()`):
```php
$this->refuseOnUnexpectedCount($tables);
```
```php
private function refuseOnUnexpectedCount(array $tables): void
{
    if (count($tables) === self::EXPECTED_TENANT_TABLES) {   // 264
        return;
    }
    throw new RuntimeException(sprintf(
        'discovered %d tf_* tables carrying an account_id column, but this migration was written '
        .'against %d ...', count($tables), self::EXPECTED_TENANT_TABLES,
    ));
}
```
This runs in **both** `up()` (`:298`) and `down()` (`:326`).

Now the later migration's `down()` (`2026_10_10_000100:352-374`, read for context):
```php
Schema::create($child, function (Blueprint $table) use ($child, $column): void {
    $table->unsignedBigInteger('account_id');   // <-- a NEW tf_* table WITH account_id
    ...
});
```
restoring `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`.

`000700` is dated `2026_10_04`; `10_10_000100` is dated `2026_10_10`. On a **forward** migrate, `000700.up()` runs *before* those three tables are dropped, so they were counted in the 264 — meaning the final, fully-migrated schema has **264 tables *excluding*** them. Laravel rolls back in **reverse chronological order**, so on a full rollback `10_10_000100.down()` executes **first**, re-adding 3 `tf_*` tables that carry `account_id`. By the time `000700.down()` runs, discovery returns **267**, not 264.

**Exact rollback that breaks:**
```
php artisan migrate
php artisan migrate:rollback --step=N     # N large enough to reach 000700
```
→ `SQLSTATE` never reached; instead `RuntimeException: discovered 267 tf_* tables carrying an account_id column, but this migration was written against 264 …` — and the rollback **aborts**, leaving the install half-rolled-back.

**Confidence: MEDIUM-HIGH.** The mechanism is certain (reverse order + count pin + 3 restored tenant tables). The residual uncertainty is arithmetic I could not execute read-only: whether sibling folds (`10_05`, `10_08`, `10_10_000200`) restore or remove enough additional tenant tables that the net delta at the `000700` boundary is exactly +3 rather than something else. The *direction* of failure is robust either way — any non-zero delta at that boundary aborts the rollback.

**Refutation:** The strongest counter is that this is the pin **working as designed** — the file states at `:73-79` that the count is a deliberate anti-drift gate, and a rollback failing loudly is preferable to silently constraining an unmeasured set. I agree with the design intent, and this is **not** "the `down()` is wrong" in the asymmetry sense. But the gate was calibrated against a *forward* schema and is being enforced against a *rollback* state it was never measured for, which converts a legitimate rollback into a hard stop. The correct resolution is for `down()` to exempt itself from `refuseOnUnexpectedCount()` (or to measure the set at rollback time), not to weaken the forward pin. Reported as an ordering hazard, not an asymmetry.

**Interaction note:** this compounds the prior finding. Even if `10_10_000100.down()` were repaired to restore the tenant FK, `000700.down()` would still abort on the count delta. **Both defects must be fixed for that rollback to complete.**

---

### FINDING 3 — **LOW** · `down()` restores a constraint under Laravel's *implicit* name, not the name it found
**File:** `2026_10_04_000200_retarget_tenant_foreign_keys.php:202-208`

`down()` reads the actual constraint, drops it, then re-adds **unnamed**:
```php
Schema::table($table, function (Blueprint $blueprint) use ($declared): void {
    $this->dropTenantConstraint($blueprint, $declared);
    $blueprint->foreign(self::TENANT_LEG)          // no explicit name
        ->references(self::WRONG_KEY)
        ->on(self::TENANT_TABLE)
        ->cascadeOnDelete();
});
```
Laravel derives `{table}_account_id_foreign`. For the six shipped constraints this is **exactly right** — the originals are the identical unnamed `$table->foreign('account_id')->references('id')…` (`:23`), per the table at `:26-33`. Name match: **yes**.

The residual: `dropTenantConstraint()` (`:244-255`) is written to cope with a constraint under *any* name, and `tenantConstraintOn()` (`:222-231`) will happily return a hand-renamed one. If an operator hand-named the original, `down()` drops that name and re-creates Laravel's implicit name instead — a name drift on the restored object. Bounded, self-documenting, and only reachable on a hand-edited install. **Not a rollback blocker.** Noted for completeness.

**Confidence: LOW-MEDIUM.** **Refutation:** the migration is a package migration; the shipped constraint name is a known constant of the shipped dial, and no code path in this repo renames it. Reporting as low, not inflating it.

---

### FINDING 4 — **LOW** · `000100.down()` is a hard one-way on any install where the FK wave has landed
**File:** `2026_10_04_000100_make_user_id_unsigned_unique.php:146-165`

```php
if ($schema->hasIndex('telegram_accounts', self::UNIQUE_INDEX)) {
    Schema::table('telegram_accounts', function (Blueprint $table) {
        $table->dropUnique(self::UNIQUE_INDEX);      // name matches up() exactly (:133)
    });
}
Schema::table('telegram_accounts', function (Blueprint $table) {
    $table->bigInteger('user_id')->nullable()->change();
});
```

**The `down()` itself is a correct, lossless inverse** — it restores exactly the `bigInteger('user_id')->nullable()` declared at `2026_09_09_000201_create_telegram_accounts_table.php:28`, and drops the unique by the exact string `up()` created. Name match: **yes**. Provenance: the unique index is created by *no other migration* (verified by grep — the only three hits for `telegram_accounts_user_id_unique` are this file's own constant plus the two files that *assert* it as a prerequisite). So this is **not** a category-1b sibling of the prior finding.

The residual is documented and correct: `:106-111` — *"## down() IS ONE-WAY, AND SAYS SO … Reverting the parent while a tenant FK references `user_id` raises the very ERROR 3780 this migration exists to remove (measured on 8.4.11)."*

**Classification: documented, not a finding.** Recorded as residual risk only — a `migrate:rollback --step=N` that somehow reaches `000100` before `000700`/`000200` unwind will raise MySQL `ERROR 3780`. Reverse-chronological rollback makes that unreachable in normal operation.

---

## 2. Coverage table — all 12 files

| file | up-guards | down-guards | constraints/indexes added | dropped in down | name match? | verdict | note |
|---|---|---|---|---|---|---|---|
| `2026_09_29_000100_create_tf_mirror_gap_tables` | none (pure `create`) | `dropIfExists` ×19 | 19 tables, PKs only, no FK/index | all 19 | n/a | **symmetric** | 20th `Schema::create` grep hit is inside the docblock (`:12`), not code — verified, not a missing drop |
| `2026_09_29_000200_create_tf_messages_rich_message` | none | `dropIfExists` ×1 | 1 table, PK only | 1 | n/a | **symmetric** | |
| `2026_09_29_000300_create_tf_message_search` | none | `dropIfExists` ×1 | `tf_message_search_pk` + `tf_message_search_message_idx` | whole table (carries both) | n/a | **symmetric** | both indexes die with the table |
| `2026_09_29_000400_create_tf_chats_access_hash` | none | `dropIfExists` ×1 | 1 table, PK only | 1 | n/a | **symmetric** | |
| `2026_10_02_000500_create_tf_ingest_clues` | none | `dropIfExists` ×1 | 1 table, 2 indexes (`ix_tf_ingest_clues_account_bucket`, `…_seen`) | whole table | n/a | **symmetric** | |
| `2026_10_04_000100_make_user_id_unsigned_unique` | `hasTable`+`hasColumn`, `hasIndex` | `hasTable`+`hasColumn`, `hasIndex` | `telegram_accounts_user_id_unique` | `dropUnique('telegram_accounts_user_id_unique')` | **yes** (exact) | **symmetric** | one-way is real but **documented** (`:106-111`); see Finding 4 |
| `2026_10_04_000200_retarget_tenant_foreign_keys` | `hasTable` ×2, `refuseWithoutParentKey`, provenance on `foreign_columns` | `hasTable` ×2, provenance on `foreign_columns` | 6 × `{table}_tenant_fk` (explicit) | drops the **read-back** name; restores implicit `{table}_account_id_foreign` | **yes** | **symmetric** | minor implicit-name drift, Finding 3 |
| `2026_10_04_000300_add_recent_repliers_…` | `hasTable`+`hasColumn` (shared helper) | **same helper — inverted** | `recent_repliers_type`, `recent_repliers_id` | **never** | n/a | **asymmetric** | **Finding 1** — silent no-op |
| `2026_10_04_000400_add_star_gift_host_…` | `hasTable`+`hasColumn` (shared helper) | **same helper — inverted** | 6 columns across 2 tables | **never** | n/a | **asymmetric** | **Finding 1** — silent no-op |
| `2026_10_04_000500_add_text_column_…` | `hasTable`+`hasColumn` (shared helper) | **same helper — inverted** | `tf_todo_lists_title.text` | **never** | n/a | **asymmetric** | **Finding 1** — silent no-op |
| `2026_10_04_000600_retype_saved_star_gift_key_…` | `hasTable`+`hasColumn` ×16 | `hasTable`+`hasColumn` ×16 | 16 × `id` retyped varchar(255)→BIGINT | 16 × `->string('id',255)->change()` | n/a | **symmetric** | raw SQL is3-way forked (pgsql `USING` / mysql `MODIFY` / builder fallback); round-trip lossless behind `refuseUnconvertibleKeys()` |
| `2026_10_04_000700_add_tenant_foreign_keys_…` | `hasTable`, `refuseWithoutParentKey`, `tenantConstraintOn` skip | `hasTable`, `tenantConstraintOn`, **name-ownership test** | up to 258 × `{table}_acc_tenant_fk` | only names `=== $table.CONSTRAINT_SUFFIX` | **yes** (exact) | **lossy-but-documented** | `down()` **cannot** run on SQLite: `:353` throws by design (see RULES OUT). Count-pin aborts full rollback — **Finding 2** |

---

## 3. RULES OUT — checked and clean

- **The specific prior-finding shape is NOT present in `000700`.** `2026_10_10_000100` restores three tables *without* their tenant FK; `000700` **creates no tables at all** and its `down()` (`:365-367`) drops only constraints whose name exactly equals `$table . '_acc_tenant_fk'`. It cannot orphan a table. Its ownership test is genuinely sound, and the `_acc_tenant_fk` suffix exists precisely to avoid colliding with `000200`'s `_tenant_fk` (`:268-277` records the measured failure of the shared suffix). Different mechanism — see Finding 2 for the real defect on that path.
- **Category-1b sibling of the `2026_09_14_000000` provenance bug: none in my12.** I cross-checked every guarded object against every earlier migration. `telegram_accounts_user_id_unique` (000100) is created by exactly one migration — itself. All `hasColumn`-guarded columns in `000300`/`000400`/`000500` (10_04) are *newly named* resolver gaps absent from the shipped dial by design, so no earlier migration creates them. The 5 pure-create files create only tables they also drop.
- **Category-2 (auto-generated vs hand-written constraint-name mismatch): clean.** `000100` creates and drops the identical literal `telegram_accounts_user_id_unique`. `000200` and `000700` both **read the name back from the executed schema** via `getForeignKeys()` rather than guessing — the correct pattern, and precisely what defuses the classic bug.
- **`dropConstrained()` misuse:** zero occurrences in all 12 files.
- **`dropIfExists` masking a definite-create:** `dropIfExists` appears only in the 5 pure-create files, where it is exactly right. No `dropIfExists` is used to hide a failure for something `up()` definitely created.
- **MySQL-only raw SQL in `down()`:** none. The only raw DDL in the slice is `000600`, and it is **three-way correct** — `pgsql` emits `ALTER COLUMN … TYPE BIGINT USING id::bigint` (`:221-226`), `mysql` emits `MODIFY` (`:232-236`), and **every other driver falls through to the schema builder** (`:241-244`). The file's own `:200-214` records that a prior two-way branch shipped a `MODIFY` to SQLite and hard-failed; that bug is fixed. No `ENGINE=`, backticks, `AFTER`, `int(11)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, or inline table-constraint syntax appears in any `down()`. (Note: the prompt's "`000500` (1 stmt)" and "`000600` (2 stmts)" counts did not match — `000500` has **zero** raw statements; `000600` has two, both in `up()` only.)
- **SQLite `DROP CONSTRAINT` assumption:** `000700.down()` correctly does **not** assume it — `:353-363` detects the unnamed-driver case and throws a named, actionable error rather than reaching `dropForeign($name)`, which `SQLiteGrammar` rejects outright (verified at `SQLiteGrammar.php:607`: *"This database driver does not support dropping foreign keys by name"*). I confirmed `SQLiteGrammar::compileForeignKeys()` returns no `name` key, so the detection is correct.
- **Non-idempotent `up()` in the create family:** all 5 `Schema::create` files are correct for a fresh install (Laravel never re-runs an applied migration). `000600`, `000100`, `000200`, `000700` all guard or verify-before-altering; `000700.up()` skips any table already constrained (`:299-301`).
- **Column-definition drift (`000600` nullability):** considered and **rejected as a false positive.** Raw `MODIFY id BIGINT` resets the nullable/default attributes, which would be real drift — but all 16 retyped columns sit in a PRIMARY KEY (`(account_id, id)`, or `(account_id, id, position)` for `tf_saved_star_gifts_collection_id`), and MySQL silently re-asserts `NOT NULL` on any PK column. No drift materialises. I verified the original definition is `$table->string($key, 255)` at `2026_09_14_200040:559-563`, matching `down()`'s `->string(self::KEY_COLUMN, 255)->change()` exactly.
- **`000500` (09_29) `tf_message_search`:** the 5-column `tf_message_search_pk` and 4-column `tf_message_search_message_idx` are both created inside `Schema::create`, so `dropIfExists` removes them together — no orphan index.
- **Test coverage:** confirmed **no test anywhere** exercises `down()`/rollback for the `10_04` ALTER family, and `bin/audit-fidelity.php` boots the dial **forward** only — so nothing in the repo can catch Finding 1.
