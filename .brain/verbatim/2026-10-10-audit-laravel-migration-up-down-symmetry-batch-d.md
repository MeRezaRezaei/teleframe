You are a **read-only migration-audit child (L3)** inside a bug-hunt lane auditing `up()`/`down()` symmetry in Laravel migrations. Repo: `/home/me/Documents/projects/teleframe`, branch `main`, DIRTY (many other lanes editing concurrently).

## ABSOLUTE RULES — violating any of these fails your task
- **NEVER edit, create, write, stage, commit, revert, stash, or check out anything.** You are an auditor. Read + static analysis only. No file may be written — including scratch files — use `/tmp/l2mig/` if you truly need a temp artifact.
- **NEVER run `php artisan migrate`, `migrate:rollback`, `migrate:fresh`, or ANY artisan command that touches a DB.** They MUTATE.
- **NEVER write to a DB.** No `php artisan tinker`, no raw PDO, no seeding.
- **Bound EVERY command**: `timeout -k 5 <secs> <cmd>` with 10–40 seconds. **Exit 124 is a NAMED FAILURE you must report**, not something to silently retry.

## YOUR ASSIGNED SLICE (batch D — the FK-family wave + the folds, 19 files, exactly these)
All in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`:
```
2026_10_04_000800_add_tf_messages_family_foreign_keys.php
2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php
2026_10_04_000820_add_tf_users_family_foreign_keys.php
2026_10_04_000830_add_tf_channels_family_foreign_keys.php
2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php
2026_10_04_000850_add_tf_bot_family_foreign_keys.php
2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php
2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php
2026_10_04_000880_add_tf_chats_family_foreign_keys.php
2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php
2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php
2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php
2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php
2026_10_04_001200_drop_false_sibling_foreign_keys.php
2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php
2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php
2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php      (NEW/UNTRACKED — another lane is editing it)
2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php  (known finding — see below)
2026_10_10_000200_require_tf_todo_lists_title_text.php            (NEW/UNTRACKED — another lane is editing it)
```
The last two are untracked/new and concurrently edited by other lanes — read whatever is on disk at your moment of reading, and say so if content shifts under you.

## WHAT COUNTS AS A DEFECT
For EVERY file, read the WHOLE file and decide: **can this migration's `down()` restore exactly the state that existed before its `up()` ran?**

1. **Constraint name mismatch — YOUR #1 PRIORITY.** Fourteen of your files are pure FK-add migrations following one family pattern. The classic bug is: `up()` creates a constraint under an **AUTO-GENERATED** name (Laravel derives it from table+columns) while `down()` drops it by a **HAND-WRITTEN** name. **Establish the naming convention these files actually use** (read several `up()`s and `down()`s), then mechanically check EVERY constraint added in EVERY `up()` against the name used to drop it in `down()`. A single-character divergence is a rollback failure. Also check `dropConstrained()` / `dropForeign()` — what exact name does Laravel emit, and does it match what was created? Note `2026_10_04_001200_drop_false_sibling_foreign_keys.php` DROPS constraints — its `down()` must RE-CREATE them with the exact same definition, or the rollback is not a true inverse.
2. **Asymmetric guards / provenance.** `up()` guarded by `Schema::hasColumn()`/`hasTable()`/`hasIndex` with `down()` lacking the match → `down()` destroys something `up()` never created. AND the subtler variant: **both** guard, and it is still a bug, because a guard tests *state* ("does it exist?"), never *provenance* ("did MY up() create it?"). If an earlier migration also created that object, a fresh install's `up()` no-ops but `down()` still drops it.
3. **Data-loss-on-down.** A `down()` dropping a column/table holding data `up()` migrated INTO a new shape without restoring the old shape — silently lossy while reporting success. **The three "fold_*" migrations in your slice are exactly this shape** (fold a scalar child table up onto a parent fact row). Their `down()` must fully reconstruct the child table — **including its constraints, its indexes, its column types, defaults, and nullability**. Check each reconstruction field-by-field against what `up()` dropped.
4. **Ordering hazards.** A `down()` deleting something a LATER migration's `up()` depends on. Note the ordering: `000800`–`000900` add family FKs, then `001200` DROPS the "false sibling" FKs, then the folds run later. Does rolling back `001200` (restoring the false FKs) conflict with the folds still in place? Trace this carefully — it is the subtlest hazard in the batch.
5. **`dropIfExists` hiding failure.** A `down()` using `dropIfExists` for something `up()` definitely created — on a partially-migrated host `down()` silently no-ops and the operator believes the rollback succeeded. `000895` and `001100` (widen-to-bigint) drop 0 foreigns but touch indexes — check them specifically.
6. **Raw SQL portability.** `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` has 12 raw statements and `2026_10_08_000100` has several — this is a MAJOR focus. Any MySQL-only syntax that fails on Postgres or SQLite. Note: **SQLite cannot `ALTER TABLE … DROP CONSTRAINT`** and Laravel's SQLite grammar has no such form — flag every `down()` that assumes it can drop a named constraint. Also MySQL-only: `ENGINE=`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER <col>`, inline `KEY`/`PRIMARY KEY` table-constraint syntax, `int(11)` display widths, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, explicit collations like `utf8mb4_unicode_ci`, and `LONGTEXT`/`MEDIUMTEXT`/`BLOB` type names (note `BLOB` has a 64KB cap on MySQL — widening "bytes columns to unbounded text" is exactly the kind of change that silently fails to actually widen). **First establish the repo's ACTUAL supported DB matrix** (check `phpunit.xml*`, `tests/MySql/`, `tests/Pg/`, `composer.json`, `docs/`, CI workflow files) — judge against the real target set, not a guess.
7. **Non-idempotent `up()`.** An `up()` that is NOT idempotent — `migrate` twice, or a host where a previous run half-completed, leaves broken state. The repo prides itself on idempotent ALTERs; find the ones that are not. Raw DDL and `->change()` calls are classic offenders.
8. **Column-definition drift.** An `up()` creating/altering a column with a different type/default/nullability than expected, so a later `->change()` or the fidelity audit (`php bin/audit-fidelity.php` may exist — look for it) sees a mismatch. Compare `up()` definitions against the models' `$casts`/fillable and, where possible, `src/Schema/Generated/` (read-only inspection fine).

## THE ONE KNOWN FINDING IN YOUR SLICE — **EXTEND IT, DO NOT JUST REPEAT IT**
`2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` — the known defect is: **`down()` restores 3 tables (`tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`) WITHOUT their tenant FK.** Do not merely restate it. **Do ALL of:**
   - Pin it exactly: `file:line` for the `up()` FK drop and the `down()` table restore, quote both halves.
   - **Verify it is actually true** — the file is 373 lines and heavily documented; confirm or refute with precision. A prior auditor may have mis-read it. If you refute it, say so plainly and loudly.
   - **EXTEND it**: the file's own docblock says the constraint name convention is `{child}_parent_fk` and gives lengths. **Check every reconstructed table in the batch's `down()`s against that same convention and against what `up()` actually dropped** — field-by-field: columns, types, nullability, defaults, indexes, and FKs. If `2026_10_05_000100` and `2026_10_08_000100` (the other two folds) reconstruct their child tables, audit those reconstructions just as hard.
   - Give the exact rollback that breaks and the exact error a real host would emit.

## METHOD
- Read every file FULLY — do not sample. Most are 300–635 lines. Use `Read` with a large `limit` and paginate until you have the whole file.
- For each finding: quote BOTH halves (the `up()` lines and the `down()` lines) verbatim with `file:line`.
- Give the **exact rollback sequence that breaks** — e.g. "fresh install `php artisan migrate`, then `php artisan migrate:rollback --step=1` → `SQLSTATE[HY000]: General error: 1 duplicate foreign key constraint name`" or "rollback of 000810 on SQLite → `near "DROP": syntax error`".
- State **confidence** and, for each finding, an explicit **REFUTATION** — the strongest argument that it is NOT a bug, and why you still think it is. This repo is unusually well-documented; some lossy `down()`s may be **knowingly lossy and documented in the file's own docblock**. **Distinguish clearly between "the down() is WRONG" and "the down() is knowingly lossy and documented".** A docblock saying "down() is deliberately irreversible" or "the restored schema is deliberately the defect audit row C5 calls a defect — it is a true inverse" makes it documented, not a finding — but note it as residual risk. This distinction is the single most important judgement in your slice; several of these files RESTORE a schema the project's own audit calls a defect, and doing so CORRECTLY is not a bug.
- **Build a mechanical name-diff cross-check** — for each file, statically extract every constraint/index name string appearing in `up()` and every one in `down()`, and diff the sets. This is read-only static analysis, allowed and strongly encouraged; it is how you catch a one-character divergence across 14 files.

## RETURN FORMAT (this is the deliverable — be complete and precise)
1. **Numbered findings.** Each: `SEVERITY (critical|high|medium|low)` · `file:line` · one-line defect · quoted up-half + quoted down-half · the exact rollback that breaks · confidence · refutation.
2. **Coverage table — one row per file in your 19, verdict per file**, verdict ∈ `symmetric | asymmetric | lossy-but-documented | unknown`. Every one of your 19 files MUST appear, no gaps. Columns: `file | constraints added (count) | dropped in down (count) | name match | guards up/down | verdict | note`.
3. **RULES OUT** — what you checked and found clean, briefly (this is the proof of negative coverage).

Be skeptical and precise. A false finding costs more than a missed one, but do not soften a real one. Report in markdown.

I'll start by establishing the repo's actual DB support matrix and reading my 19 assigned files fully.

DB matrix confirmed: **SQLite + Postgres 17 + MySQL 8.4** (all three are first-class). Now reading my 19 files.

7876 lines total across 19 files. Reading them all fully, starting with the known finding and the family pattern.

Key observation already: the known finding's `down()` **does** restore an FK (line 367). I need to check whether the *tenant* FK is what's missing. Reading the tenant-FK migrations to establish provenance.

`001200`'s `down()` deliberately refuses rather than restores — documented. Now I must verify the known finding's substance: did `tf_updates_*` carry a **tenant** FK from `000700`, and does `down()` restore it?

Critical: `200030`'s `linkChild()` passes **no name** → Laravel auto-generates. The fold's `down()` uses `{child}_parent_fk`. Let me verify the convention and the tenant-FK provenance mechanically.

Both halves confirmed. Now the other two folds and the widen/raw-SQL files.

Decisive: the two sibling folds restore **both** FKs; `001000` restores only one. Now the remaining family files + widen files.

Now the mechanical name-diff across all family files, then full reads.

Candidate spotted: **`000830` and `000860` both use `_ch_parent_fk`** — the exact collision class this repo documents as a past defect. Reading both fully.

All 14 family files confirmed structurally symmetric. Final verification of Laravel's auto-generated FK name and file stability.

Confirmed: Laravel generates `{table}_{cols}_foreign`. One last cross-check on the tenant-FK provenance from the repo's own gate.

All 19 files read; cross-checks complete. Here is the audit.

---

# Batch D — FK-family wave + folds: `up()`/`down()` symmetry audit

**Scope:** 19 files, 7,876 lines. **DB matrix established first** (not assumed): `.github/workflows/db-tracks.yml` runs `pg-tests` (postgres:17) and `mysql-tests` (mysql:8.4); `phpunit.xml.dist` registers `tests/Pg` + `tests/MySql`; SQLite is the default `composer verify` track. **All three are first-class**, so every dialect judgement below is against MySQL + Postgres + SQLite. No file in my slice writes raw DDL dialect, so the portability bar is met by construction — see RULES OUT.

**The family naming convention (established mechanically before judging).** The 11 pure FK-add files share one shape: `up()` creates via a single private helper, `foreign($relation['columns'], $relation['child'].self::CONSTRAINT_SUFFIX)`; `down()` reads the executed schema, refuses to guess when the driver reports no name, and drops only when `$declared['name'] === $child.SUFFIX`. **All 11 suffixes are byte-identical between their create and drop site. I found zero name divergence in the 11.** The name defects are in the folds, not the families — which is the opposite of where the task pointed the #1 priority, so I checked it twice.

---

## 1. Findings

### F1 — `high` · `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:359-371` · `down()` restores 3 tables without their tenant FK — **KNOWN FINDING VERIFIED, NOT REFUTED**

**up-half** (the constraint destroyed), `:245-247`:
```php
Schema::dropIfExists('tf_updates_channel');
Schema::dropIfExists('tf_updates_chat');
Schema::dropIfExists('tf_updates_user');
```

**down-half** (what is put back), `:359-371`:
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
One FK emitted. The tenant leg is absent.

**Provenance proven from the repo's own gate, not inferred.** `2026_10_04_000700:388-391` adds `_acc_tenant_fk` to every `tf_*` table carrying `account_id`; `tf_updates_{channel,chat,user}` qualify. The repo asserts this itself — `tests/Schema/Mirror/TenantAccountForeignKeyTest.php:333`:
```php
$expected = self::MEASURED_TENANT_TABLES - $retired;
```
where `tenantTablesRetiredAfterThePin()` (`:256-290`) counts `Schema::dropIfExists('tf_…')` in later migrations. It counts these three. **The gate's arithmetic only balances if those three carried a 000700 tenant constraint before this `up()` dropped them.**

**This is the extension — the two sibling folds in the same family get it right:**

| fold | tenant leg restored? | parent leg restored? |
|---|---|---|
| `2026_10_05_000100:358` | ✅ `$child.'_acc_tenant_fk'` → `telegram_accounts` | ✅ `_ssg_parent_fk` (000840:254) |
| `2026_10_08_000100:375` | ✅ `$child.'_acc_tenant_fk'` → `telegram_accounts` | ✅ `_ch_parent_fk` (000860:245) |
| `2026_10_10_000100:367` | ❌ **absent** | ⚠️ `_parent_fk` (see F2) |

Both siblings carry an identical docblock header — `0008_000100:149` and `0005_000100:195` both read **"down() RESTORES EXACTLY WHAT WAS THERE"**, and `0008_000100:151-153` spells out the intent: *"recreated with 200031's three key columns, **000700's tenant leg**, 000860's parent leg, and the value column"*. `001000:169-176` claims the same and then enumerates only *"`factColumns()` block, its value column, its PRIMARY KEY and its `linkChild()` foreign key"* — 000700's leg is simply not in the list. **This is an omission, not a design decision.**

**Exact rollback that breaks:**
```
php artisan migrate                      # fresh install, all 57 files
php artisan migrate:rollback --step=1    # rolls back 2026_10_10_000100 only
```
Result — **no error is emitted**, which is what makes it dangerous:
```
tf_updates_channel  FKs: 1  (tf_updates)          <- was 2 pre-migration
tf_updates_chat     FKs: 1  (tf_updates)          <- was 2
tf_updates_user     FKs: 1  (tf_updates)          <- was 2
```
Continue rolling back to `000700` and its `down()` **compounds it silently**: `tenantConstraintOn()` (`:569-578`) finds no FK to `telegram_accounts` on those three, returns `null`, hits `continue` at `:331` — and `000700` reports a clean rollback having dropped **261 constraints, not 264**. Nothing raises. That silent-skip is the amplifier, and it is precisely the outcome `000700:344-352` says it refuses to produce.

**Confidence: high.** Provenance from the repo's own gate; column/PK/type reconstruction verified field-by-field against `2026_09_14_200030:152-171` (all four columns, types, nullability, PK match exactly — the *only* divergence is the missing FK).

**Refutation (strongest available):** *"the tenant FK belongs to `000700`, not to this file; a `down()` must restore what **its own** `up()` destroyed, and `up()` destroyed a whole TABLE, whose constraints go with it by definition."* This is the argument I expected and it is the reason I checked the siblings rather than stopping at the prior auditor's note. It fails twice: (a) dropping a table **does** destroy the tenant FK, and the file's own section header is literally "down() RESTORES EXACTLY WHAT WAS THERE"; (b) the two other folds, written by the same author against the same 000700 leg, **restore it** — so the family convention is established and this file diverges from it. **Refutation rejected.**

---

### F2 — `medium` · `2026_10_10_000100:341-345` (docblock) / `:367` (code) · the restored parent FK is given an **invented** name, and the docblock's justification for it is factually false

`200030`'s helper passes **no name** — `2026_09_14_200030:96-99`:
```php
$table->foreign(['account_id', 'seq', 'position'])
    ->references(['account_id', 'seq', 'position'])
    ->on('tf_updates')
    ->cascadeOnDelete();
```
Laravel therefore generates it (`Blueprint.php:1826-1836`, `createIndexName()`):
```php
$index = strtolower($table.'_'.implode('_', $columns).'_'.$type);
```
→ **`tf_updates_channel_account_id_seq_position_foreign`** (52 chars). The repo confirms this convention independently at `2026_10_04_000200:28-30` (`tf_updates_account_id_foreign`, `tf_update_routing_account_id_foreign`, …) and `000800:163`.

`001000` restores it as `tf_updates_channel_parent_fk` (28 chars) and justifies this at `:341-345`:
> *"Constraint name is 200030's own convention, `{child}_parent_fk`"*

**This is false.** `200030` has no such convention. `_parent_fk` is the suffix vocabulary of the **2026-10-04 family migrations** (`_msg_parent_fk`, `_st_parent_fk`, `_ch_parent_fk`, `_ssg_parent_fk`, …). **There is no updates-family migration** — I checked all eleven; none has `tf_updates` as a root or prefix. The children in question got their FK from `200030`'s unnamed `linkChild()` and nothing ever renamed it.

The two sibling folds do **not** have this defect, which is what makes it an error rather than a choice: `0008_000100:381` restores `_ch_parent_fk`, which **genuinely is** the executed name (created by `000860:245`); `0005_000100:363` restores `_ssg_parent_fk`, genuinely created by `000840:254`. Their docblocks say "both are the names the executed schema already carries, so this file restates no spelling that could drift" (`0005_000100:209-210`). **`001000` claims the identical property and does not have it.**

**Exact breakage:** after `--step=1`, `SHOW CREATE TABLE tf_updates_channel` names the constraint `tf_updates_channel_parent_fk`, not `tf_updates_channel_account_id_seq_position_foreign`. Any name-addressed drop (`dropForeign('tf_updates_channel_account_id_seq_position_foreign')`), any operator following `000200`'s own naming table, and any name-keyed tooling all miss. It also defeats the suffix-ownership token the whole family is built on — and note Laravel 12/13's `prefix_indexes` makes even the generated form config-dependent (`Blueprint.php:1830-1834`), so a stable hand-written name would have been *more* robust, not less.

**Confidence: high** on the factual claim (read from vendor source + the repo's own name table); **medium** on severity.

**Refutation:** *"the constraint still enforces identically — the name is cosmetic."* Enforcement-equivalent, yes, but this repo's entire family discipline exists because the name **is** the ownership token — `000700:269-277` documents a *measured* incident where a shared suffix made `down()` remove 271 constraints instead of 265. A name that silently differs from the pre-migration state is the same hazard in embryo, and here it is accompanied by a docblock asserting a provenance that does not exist — which is the failure mode a future maintainer would act on. **Partially conceded (no enforcement impact), but the untrue docblock is a defect on its own.**

---

### F3 — `low` · `2026_10_04_000830:184` + `2026_10_04_000860:245` · two migrations use the **same** constraint suffix, violating the invariant both of their docblocks state

```php
// 2026_10_04_000830_add_tf_channels_family_foreign_keys.php:184
private const CONSTRAINT_SUFFIX = '_ch_parent_fk';

// 2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php:245
private const CONSTRAINT_SUFFIX = '_ch_parent_fk';
```

`000830:177-182`:
> *"Uniqueness: it must NOT collide with `_acc_tenant_fk` … `_msg_parent_fk` … `_st_parent_fk` … `_chat_parent_fk` or `_sub_parent_fk` — a shared suffix makes `down()` unable to tell whose constraints it holds, which is what made the tenant migration's `down()` remove 271 instead of 265."*

`000860:237-243` states the same rule and likewise omits the other file. **Neither lists the other.** No gate catches it: every family test reads its *own* file's constant via `migrationConstant('CONSTRAINT_SUFFIX')` (`TfChannelsFamilyForeignKeyTest.php:723`, `TfChannelParticipantsFamilyForeignKeyTest.php:992`), so a cross-file collision is structurally invisible to the suite.

**Why it is `low` and not higher — the mitigating factor, stated honestly:** the emitted name is `{child}_{suffix}`, and the two families' child sets are **prefix-disjoint** — `tf_channels_` vs `tf_channel_participants_` / `tf_channel_updates_` (`000830:157`, `000860:219`). A table has exactly one single-parent relation, so no two constraints can collide and `down()`'s `!==` test cannot mis-own. **Not currently exploitable.** It is latent: it breaks a stated invariant, it is the exact shape of the repo's one measured incident, and it is unguarded.

**Secondary, same file:** `000830:179` cites `_sub_parent_fk` (`…_000890`) — **`000890:163` is actually `_stars_parent_fk`**. A second factual docblock error, cited by a file that is not the owner.

**Confidence: high** (read directly); severity **low**.

**Refutation:** *"`_ch_` just means 'channels', and participants are a channel domain — reusing it is intentional and harmless."* Intent is plausible and harmless is right, but it does not survive the file's own rule, which is stated as a hard `must NOT` with a measured incident attached, and the two docblocks are mutually unaware. **Refutation partially conceded on impact, rejected on the invariant.**

---

### F4 — `low` · `2026_10_04_000880:238-265` · the only family file with **no** `REFUSED` filter

Nine of ten family files declare `private const REFUSED = []` **and** apply it, with the reasoning spelled out at `000830:327-333`:
> *"The REFUSED list is a FILTER, not an inventory… keeping the filter only in the family that needs it would mean the filter has never been exercised."*

`000880` declares neither the constant nor the filter — `familyRelations()` appends every discovered relation unfiltered. It is disclosed at `000880:16` (*"Five relations, all the same shape, and no `REFUSED` entry"*), so it is a known omission rather than an oversight, and it has **no rollback consequence** — an empty filter changes nothing today. Recorded as a family-invariant break, not a defect.

**Confidence: high** on the fact, **low** severity. **Refutation:** "five relations, nothing to refuse, the constant would be dead code" — fair, and the other nine keep it *precisely because* they consider dead code worse. **Weakly conceded; noted, not charged.**

---

## 2. Coverage table — all 19 files, no gaps

Counts marked *(file's own)* are that file's documented claim — the families are **runtime-discovered** from `MirrorRelationPlan`, so a static count would be fabrication, not a measurement.

| file | constraints added | dropped in `down()` | name match | guards up/down | verdict | note |
|---|---|---|---|---|---|---|
| `…000800_tf_messages` | 37 *(file's own)* | discovered, same set | ✅ `_msg_parent_fk` both sides | `hasTable(root)` both | **symmetric** | `REFUSED` is non-empty and correctly filtered at `:336`; refuse-on-unnamed-driver at `:241` |
| `…000810_tf_stars_transactions` | 21 *(file's own)* | discovered, same set | ✅ `_st_parent_fk` | `hasTable(root)` both | **symmetric** | 49-char table + 13 suffix = 62, inside 64 |
| `…000820_tf_users` | 19 *(file's own)* | discovered, same set | ✅ `_usr_parent_fk` | `hasTable(root)` both | **symmetric** | clean |
| `…000830_tf_channels` | 18 *(file's own)* | discovered, same set | ✅ `_ch_parent_fk` | `hasTable(root)` both | **symmetric** | **F3** — suffix shared with `000860`; docblock cites non-existent `_sub_parent_fk` |
| `…000840_tf_saved_star_gifts` | 15 *(file's own)* | discovered, same set | ✅ `_ssg_parent_fk` | `hasTable(root)` both | **symmetric** | suffix is genuinely 000840's; the fold restores it correctly |
| `…000850_tf_bot` | 19 *(file's own)* | discovered, same set | ✅ `_bot_parent_fk` | `familyTables()===[]` both | **symmetric** | two name-spaces; guard is family-wide, not root-based — correct for this shape |
| `…000860_tf_channel_participants` | 9 *(file's own)* | discovered, same set | ✅ `_ch_parent_fk` | `familyIsPresent()` both | **symmetric** | **F3**; has the extra `$columns === []` guard `:412` its siblings lack |
| `…000870_tf_dialog_filters` | 7 *(file's own)* | discovered, same set | ✅ `_df_parent_fk` | `hasTable(root)` both | **symmetric** | depth-ordered up `:370`, reverse-ordered down `:398` — correct inverse |
| `…000880_tf_chats` | 5 *(file's own)* | discovered, same set | ✅ `_chat_parent_fk` | `hasTable(root)` both | **symmetric** | **F4** — no `REFUSED` constant or filter |
| `…000890_tf_stars_subscriptions` | discovered *(no count pinned)* | discovered, same set | ✅ `_stars_parent_fk` | `hasTable(root)` both | **symmetric** | refuses-to-guess message at `:231` correctly also cites `_msg_parent_fk` |
| `…000895_widen_tf_wallpapers_id` | **0 constraints** | 0 | n/a — declares none | `hasTable(parent)` + `$relations===[]` up; `down()` is a **no-op** | **lossy-but-documented** | `down()` is empty **by design** (`:318-332`): `bigint→int` is the lossy direction; `000900` owns the constraint. Documented, correct |
| `…000900_update_differences_misc` | 9 *(file's own, `MEASURED_RELATIONS`)* | discovered, same set | ✅ `_udiff_parent_fk` | `$relations===[]` both (guard inside `familyRelations()`) | **symmetric** | five roots, no shared prefix; `down()` inherits the guard — symmetric |
| `…001100_widen_tf_dialog_filters_id` | 6 *(file's own)* | 6, by name | ✅ `_df_widen_fk` both sides | `hasTable(root)` + `$relations===[]` both | **lossy-but-documented** | drops all 6 constraints correctly; deliberately leaves `id` wide (`:284-287`) — narrowing is lossy. Reverse-ordered down `:288` |
| `…001200_drop_false_sibling_foreign_keys` | **0 added** (drops 1) | **0 — deliberately does not restore** | n/a | `hasTable(child)` inside `declaredConstraint()` | **lossy-but-documented** | `down()` **throws** if the false FK is still present (`:236-244`), reasoning at `:212-225`. Restoring would re-break every `messageService`. Documented non-inverse — **correct, not a finding** |
| `…0008_000200_widen_bytes_to_text` | **0 constraints** (3 column retypes) | 0 — 3 column retypes back | n/a | `hasTable` **and** `hasColumn` both directions (`:484-497`) | **symmetric** | `down()` restores `varchar(2048)` + `DB::raw("('')")` + `NOT NULL` — the exact shipped declaration. Pre-flight **throws** rather than truncate. Stronger than symmetric |
| `…0010_000200_require_todo_lists_title_text` | **0 constraints** (1 retype) | 0 — 1 retype back | n/a | `hasTable && hasColumn` both (`:180-183`) | **symmetric** | `up()` NOT NULL / `down()` `nullable(true)`, matching `000500`'s shipped spelling exactly. Pre-flight throws on existing NULLs |
| `…0005_000100_fold_saved_star_gift_num` | 0 | 0 — recreates 1 table | ✅ both FKs, correct names | `hasTable(parent)` / `hasTable(child)` both | **symmetric** | Restores `_acc_tenant_fk` **and** `_ssg_parent_fk`; column set matches `200040`. **Audited field-by-field — clean** |
| `…0008_000100_fold_channel_participants` | 0 | 0 — recreates 3 tables | ✅ both FKs, correct names | `hasTable(parent)` / `hasTable(child)` both | **symmetric** | Restores `_acc_tenant_fk` **and** `_ch_parent_fk`; KEY matches `200031`. **Audited field-by-field — clean** |
| `…0010_000100_fold_update_scalar_children` | 0 | 0 — recreates 3 tables | ❌ tenant leg **absent**; parent leg name invented | `hasTable(parent)` / `hasColumn` / `hasTable(child)` both | **asymmetric** | **F1 + F2**. Columns/types/PK themselves are correct |

**Verdict tally:** 14 `symmetric` · 4 `lossy-but-documented` · 1 `asymmetric` · 0 `unknown`.

---

## 3. RULES OUT — checked and clean (negative coverage)

- **Constraint-name divergence across the 11 family FK files — clean.** I built the name set for each file by extracting every `CONSTRAINT_SUFFIX`, every `foreign(…,$name)` call site and every `dropForeign(…)` call site, then diffed. In all 11 the create name and the drop name are **byte-identical** (`$relation['child'].self::CONSTRAINT_SUFFIX` in both `up()` and `down()`). No one-character divergence. The `dropForeign()` in every `down()` passes `$declared['name']` — read back from the executed schema — never a transcribed literal, so `ERROR 3941` on a renamed constraint is structurally impossible.
- **SQLite `DROP CONSTRAINT` assumption — no file in my slice makes it.** Zero occurrences of `ALTER TABLE … DROP CONSTRAINT` or any hand-written DDL dialect across all 19. Every constraint drop routes through `Blueprint::dropForeign()`, which Laravel dispatches per driver. All **10** name-addressed drops are preceded by an explicit refuse-on-unnamed-driver guard (`000800:240`, `000810:216`, `000820:215`, `000830:244`, `000840:314`, `000850:270`, `000860:308`, `000870:407`, `000890:226`, `001100:294`) — the correct handling, since SQLite reports no constraint names. `001200:306-317` additionally falls back to the leg list on a nameless driver.
- **Raw-SQL portability (`0008_000200`) — clean, and better than the brief assumed.** The brief said "12 raw statements"; the file actually emits **no raw DDL dialect**. The only raw fragments are `MAX(LENGTH(<wrapped>))` and `LENGTH(<wrapped>) > ?` via `selectRaw`/`whereRaw`, with identifiers quoted through `$grammar->wrap()` (`:430`). `LENGTH()` is valid on all three engines and — as the file documents at `:305-309` — byte-count and char-count coincide because the stored form is lowercase hex (pure ASCII). Present and absent: `ENGINE=`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER`, inline `KEY`, `int(11)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, explicit collations, `LONGTEXT`/`MEDIUMTEXT`/`BLOB`. The `text` choice is measured (`CHARACTER_MAXIMUM_LENGTH: 65535`) and deliberately *not* `longtext`, with the reasoning recorded. `0008_000100` uses no raw SQL either.
- **`dropIfExists` hiding failure — none found.** `000895` and `001100` drop **zero foreign keys** (confirmed: no `dropForeign`/`dropIfExists` in `000895` at all). `001100` drops exactly its own 6 by verified name. `dropIfExists` appears only on whole-**table** drops in the three folds, where it is correct and idempotent — and I confirmed the repo's text-scanning gates require the literal form (`TenantAccountForeignKeyTest.php:268`), which is why `001000` writes three literal calls rather than a loop.
- **Non-idempotent `up()` — none found.** All 19 guard on discovered state (`existingConstraint()` / `hasColumn` / `hasTable` / `$relations === []`). The five `->change()` calls (`000895:314`, `001100:257`, `0008_000200:386/464`, `0010_000200:153/171`) are same-type retypes and re-runnable. No raw DDL anywhere, so no half-completed-statement hazard.
- **Data-loss-on-down for the two *correct* folds — none.** I reconstructed `0005_000100` and `0008_000100` field-by-field against `200040`/`200031`: columns, types (`unsignedBigInteger account_id`, `bigInteger` value), nullability, PK composition, and **both** FK legs all match the pre-`up()` state, with correct names. The three folds' nullability choices are internally coherent: `001000` and `0008_000100` use `bigInteger NOT NULL DEFAULT 0` following the `tf_channel_participants.date` precedent, while `0005_000100` uses `nullable` because `gift_num:flags.19?int` is *conditional* — and that one carries a measured justification (`:129-134`) showing `NOT NULL` loses the whole `savedStarGift` fact. Different choice, correct reason in both cases.
- **Ordering hazard: rolling back `001200` while folds are in place — NOT a conflict.** I traced this specifically. `001200`'s `down()` never restores anything; it inspects `siblingRelations()` and throws only if a false FK *survives*. `MirrorRelationPlan::sibling()` is disjoint from `singleParent()`, so the folded `tf_updates_*` tables are not in its set, and `declaredConstraint()` returns `null` for a dropped table (`:275-277`). Rollback of `001200` is therefore a clean no-op with the folds applied. **The real ordering hazard in this batch is the F1 amplifier**, not `001200`: `000700`'s `down()` silently skips the three restored tables.
- **Column-definition drift — none.** `tf_updates.{channel_id,chat_id,user_id}` as `bigInteger NOT NULL DEFAULT 0` is the faithful superset for TL `long` (which is `int` on 2 of the 9 `chat_id`-declaring constructors — `bigint` holds both without truncation, and narrowing would lose 64-bit ids). No value is retyped in either direction across the fold. `0008_000200`'s `text` retains `NOT NULL` and the `DB::raw("('')")` default explicitly, which the file correctly identifies as mandatory because `->change()` re-declares the whole column and would otherwise drop `NOT NULL` on MySQL (measured, `:129-138`).
- **Repo stayed read-only.** No file created, edited, staged, committed, reverted, stashed or checked out. No artisan command, no `tinker`, no PDO, no DB write. Every command bounded with `timeout -k 5` (10–40 s); **no exit-124 occurred**. `/tmp/l2mig/` created but never written.

---

## Notes on the two concurrently-edited files

Both are untracked (`git status` confirms `??` for `2026_10_08_000200` and `2026_10_10_000200`). I captured SHA-256 and mtime at read time and re-checked at the end:

| file | sha256 (first 16) | mtime | verdict |
|---|---|---|---|
| `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` | `cc66a795e57e6664` | `2026-10-10 20:02:46` | **stable** — unchanged across my read |
| `2026_10_10_000200_require_tf_todo_lists_title_text.php` | `2bd1ee72a198938a` | `2026-10-10 23:16:44` | **stable** — ~4 min before my read, unchanged after |

**No content shifted under me.** Both are symmetric and clean as they stand; the only caveat is that they are untracked, so a later lane could still land a change. `2026_10_10_000200`'s `up()` is the stricter of the two — its pre-flight throws on existing NULLs rather than letting a non-strict server rewrite them to `''` (`:190-212`), which is the right call for a NOT NULL tighten.
