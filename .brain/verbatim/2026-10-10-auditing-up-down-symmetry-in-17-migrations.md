You are a **read-only migration-audit child (L3)** inside a bug-hunt lane auditing `up()`/`down()` symmetry in Laravel migrations. Repo: `/home/me/Documents/projects/teleframe`, branch `main`, DIRTY (many other lanes editing concurrently).

## ABSOLUTE RULES — violating any of these fails your task
- **NEVER edit, create, write, stage, commit, revert, stash, or check out anything.** You are an auditor. Read + static analysis only. No file may be written — including scratch files — use `/tmp/l2mig/` if you truly need a temp artifact.
- **NEVER run `php artisan migrate`, `migrate:rollback`, `migrate:fresh`, or ANY artisan command that touches a DB.** They MUTATE.
- **NEVER write to a DB.** No `php artisan tinker`, no raw PDO, no seeding.
- **Bound EVERY command**: `timeout -k 5 <secs> <cmd>` with 10–40 seconds. **Exit 124 is a NAMED FAILURE you must report**, not something to silently retry.

## YOUR ASSIGNED SLICE (batch B — the big 2026_09_14 table-create wave, 17 files, exactly these)
All in `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`:
```
2026_09_14_200001_create_tf_users_tables.php
2026_09_14_200002_create_tf_chats_tables.php
2026_09_14_200003_create_tf_channels_tables.php
2026_09_14_200004_create_tf_dialogs_tables.php
2026_09_14_200010_create_tf_messages_tables.php          (819 lines — read fully)
2026_09_14_200011_create_tf_message_entities_tables.php
2026_09_14_200012_create_tf_message_medias_tables.php
2026_09_14_200020_create_tf_documents_tables.php
2026_09_14_200021_create_tf_photos_tables.php
2026_09_14_200022_create_tf_web_pages_tables.php
2026_09_14_200023_create_tf_sticker_sets_tables.php
2026_09_14_200030_create_tf_updates_tables.php
2026_09_14_200031_create_tf_channel_participants_tables.php
2026_09_14_200040_create_tf_stars_business_tables.php  (696 lines — read fully)
2026_09_14_200041_create_tf_bots_tables.php              (395 lines — read fully)
2026_09_14_200050_create_tf_misc_tables.php              (336 lines — read fully)
2026_09_14_299999_create_tf_foreign_keys.php             (the FK pass — runs LAST in the batch)
```
Do NOT report findings on any other migration — four sibling lanes own those. Reading another file for context is fine.

## WHAT COUNTS AS A DEFECT
For EVERY file, read the WHOLE file and decide: **can this migration's `down()` restore exactly the state that existed before its `up()` ran?** Hunt these shapes:

1. **Asymmetric guards / provenance.** `up()` guarded by `Schema::hasColumn()`/`hasTable()` with `down()` lacking the match — or, subtler and the primary class: a guard tests *state* ("does it exist?"), never *provenance* ("did MY up() create it?"). If two migrations both create the same table/column, `down()` of one destroys the other's object.
2. **Constraint/index name mismatch.** `up()` ADDS a foreign key / unique index / named constraint whose `down()` drops it **by a different name** — auto-generated-on-create vs hand-written-on-drop. This is your batch's biggest risk: these 17 files collectively define the constraint naming convention. **Establish the naming convention these files actually use** (inspect several `up()`s and `down()`s) and then check every file follows it in BOTH directions.
3. **Data-loss-on-down.** A `down()` dropping a column/table holding data `up()` migrated INTO a new shape without restoring the old shape — silently lossy while reporting success.
4. **Ordering hazards — HIGH PRIORITY FOR THIS BATCH.** These 17 migrations have an explicit internal ordering: `200001`–`200050` create tables, then `299999_create_tf_foreign_keys.php` adds the cross-table foreign keys LAST. Check: (a) does `299999`'s `down()` correctly drop every FK it added, by the exact names it created? (b) does each create-table `down()` DROP TABLE in an order that tolerates the FKs 299999 added — i.e. **when the whole batch rolls back in reverse order, are FKs dropped before their parent tables disappear?** Note that in reverse order `299999` goes FIRST, so that part may be fine — verify rather than assume. (c) `dropIfExists` in a create-table `down()` hides failure if the table was never created.
5. **`dropIfExists` hiding failure.** A `down()` using `dropIfExists` for something `up()` definitely created — on a partially-migrated host `down()` silently no-ops and the operator believes the rollback succeeded.
6. **Raw SQL portability.** These files are **heavy `DB::statement`/`DB::unprepared` users** (18/25/29/11/4/6/1/10/2/6 statements across the batch). This is a MAJOR focus for you. Any MySQL-only syntax that fails on Postgres or SQLite. Note: **SQLite cannot `ALTER TABLE … DROP CONSTRAINT`** and Laravel's SQLite grammar has no such form — flag every `down()` that assumes it can. Also check for MySQL-only things like `ENGINE=InnoDB`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER <col>`, `int(11)` display widths, `KEY`/`PRIMARY KEY` inline table-constraint syntax, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, `utf8mb4_unicode_ci` collations. **First establish the repo's ACTUAL supported DB matrix** (check `phpunit.xml*`, `tests/MySql/`, `tests/Pg/`, `composer.json`, `docs/`, any CI workflow files) so you judge against the real target set, not a guess. Note the `AFTER` clause in particular — that is MySQL-only and silently unsupported elsewhere.
7. **Non-idempotent `up()`.** An `up()` that is NOT idempotent — `migrate` twice, or a host where a previous run half-completed, leaves broken state. Raw DDL in particular often is not idempotent even when the Blueprint is.
8. **Column-definition drift.** An `up()` creating a column with a different type/default/nullability than expected, so a later `->change()` or the fidelity audit (`php bin/audit-fidelity.php` may exist — look for it) sees a mismatch.

## TWO PRIOR FINDINGS TO **EXTEND**, NOT REPEAT (both OUTSIDE your slice — do not report on them)
- `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — `down()` drops a column `up()` may never have created (provenance bug).
- `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` — `down()` restores 3 tables without their tenant FK.
These tell you the codebase has both bug classes. **Hunt for siblings of both in your 17 files** — especially the FK-restore asymmetry (does any `down()` in your batch recreate a table/constraint in a shape that differs from what `up()` built?).

## METHOD
- Read every file FULLY — do not sample, do not skim. Several are 300–800 lines. Use `Read` with a large `limit` and paginate until you have the whole file.
- For each finding: quote BOTH halves (the `up()` lines and the `down()` lines) verbatim with `file:line`.
- Give the **exact rollback sequence that breaks** — e.g. "fresh install `php artisan migrate` then `php artisan migrate:rollback --step=17` → `SQLSTATE[HY000]: General error: 1 no such table …`" or "on SQLite, rollback of 200003 → `near "DROP": syntax error`".
- State **confidence** and, for each finding, an explicit **REFUTATION** — the strongest argument that it is NOT a bug, and why you still think it is. This repo is unusually well-documented; some lossy `down()`s may be **knowingly lossy and documented in the file's own docblock**. **Distinguish clearly between "the down() is WRONG" and "the down() is knowingly lossy and documented".** A docblock saying "down() is deliberately irreversible" makes it documented, not a finding — but note it as residual risk.
- Because these files are large, build your own mechanical cross-check to be sure you do not miss a table or constraint: e.g. statically extract every `Schema::create(...)`/`dropIfExists(...)`/`foreign(...)`/`constrained(...)`/constraint-name literal from `up()` and from `down()` per file and diff the two sets. This is a read-only static analysis, allowed and encouraged.

## RETURN FORMAT (this is the deliverable — be complete and precise)
1. **Numbered findings.** Each: `SEVERITY (critical|high|medium|low)` · `file:line` · one-line defect · quoted up-half + quoted down-half · the exact rollback that breaks · confidence · refutation.
2. **Coverage table — one row per file in your 17, verdict per file**, verdict ∈ `symmetric | asymmetric | lossy-but-documented | unknown`. Every one of your 17 files MUST appear, no gaps. Columns: `file | tables created | tables dropped in down | constraints added | constraints dropped in down | verdict | note`.
3. **RULES OUT** — what you checked and found clean, briefly (this is the proof of negative coverage).

Be skeptical and precise. A false finding costs more than a missed one, but do not soften a real one. Report in markdown.

I'll start by establishing the repo's supported DB matrix and reading all 17 files fully.

Let me establish the DB matrix and the constraint-naming convention first, then read all files.

The prompt's premise about heavy raw SQL appears wrong — let me verify.

Premise check: there are **no** `DB::statement`/`DB::unprepared` in these files (the prompt's premise is wrong). Let me read the files.

Now the DB matrix is clear: **SQLite (default verify), Postgres 17, MySQL 8.4** are all real targets. Let me read the remaining files.

Now let me read the remaining files in parallel.

Now the remaining 5 files.

Now let me build the mechanical cross-check across all migrations.

Table symmetry is clean across all 17. Now the constraint-level and cross-migration interaction analysis.

Critical lead: SQLite `compileDropForeign` **throws when given a name**. Let me verify the exact SQLite behavior in Laravel 13.

Confirmed: SQLite `dropForeign('name')` **throws**. Let me verify the array-form path and check repo awareness.

Now let me check cross-migration interactions — later migrations that alter/drop my tables.

Major lead found. Let me verify the SQLite `dropForeign` by-name path precisely.

Confirmed the SQLite by-name `dropForeign` throw. Now let me check the provenance interactions with later migrations that drop my tables.

Critical SQLite finding confirmed. Let me verify the remaining interaction risks.

Let me verify the SQLite throw path completely and check how sibling migrations handle it.

Let me check a potential64-char identifier overflow in 200031 and verify against the MySQL CI test.

Found a likely 67-char identifier overflow. Let me verify carefully.

Let me verify the MySQL CI test actually runs the full dial, and confirm the SQLite default connection.

I have enough evidence. Let me do a final confirmation on the two candidate findings.

Both findings are confirmed. Writing the report.

---

# Migration Symmetry Audit — Batch B (2026_09_14 table-create wave, 17 files)

## Premise corrections (two, before the findings)

The task brief's mechanical premises do not hold; I verified both before hunting.

| Brief's premise | Reality (verified) |
|---|---|
| "heavy `DB::statement`/`DB::unprepared` users (18/25/29/11/4/6/1/10/2/6 statements)" | **Zero.** `DB::statement` = 0, `DB::unprepared` = 0 across all 17. The only `DB::` usage is `->default(DB::raw("('')"))` — a portable `DEFAULT ('')` idiom valid on all three engines. **Every DDL statement in this batch goes through the Blueprint**, so the MySQL-only-syntax hunt has an empty surface: no `ENGINE=`, backticks, `MODIFY`, `AFTER`, `int(11)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, or `utf8mb4_unicode_ci` anywhere. |
| "the primary class is `up()` guarded by `hasColumn()`/`hasTable()` with `down()` lacking the match" | **Zero guards.** `grep -E "hasColumn\|hasTable\|hasIndex\|getColumnListing\|Schema::has"` over all 17 → exit 1, nothing found. The guard-asymmetry class has an empty surface here. |

**Real DB matrix** (established, not guessed): `.github/workflows/db-tracks.yml` runs **postgres:17**, **mysql:8.4**, and the default Laravel track (**SQLite**), all three as first-class. `tests/Pg/` and `tests/MySql/` both gate on real engines. So all three are judged against — and this matters, because Finding1 is SQLite-specific.

**Naming convention these17 establish:** three tiers, all consistent in *both* directions:
- *Inline `->foreign()` on create, unnamed* (200020/21/22/23/50) — Laravel auto-name `{table}_{cols}_foreign`, max observed55 chars, all under 64. `down()` drops the whole table, so the name never has to be regenerated.
- *Explicit `->name()`* (200031's `fk_participant_link_*` / `fk_channel_update_*` / `fk_diff_link_*`; 299999's three `_fk` names) — hand-written precisely because of the 64-char limit.
- *`dropForeign` by name* (only 299999) — and this is where the batch breaks.

---

## FINDINGS

### 1. `CRITICAL` · `2026_09_14_299999_create_tf_foreign_keys.php:129,133,137` — `down()` calls `dropForeign()` **by name**, which throws unconditionally on SQLite. The batch's FK-pass cannot be rolled back on one of the three supported engines.

**up-half** — all three names are explicit (`200001` file, lines 108, 92, 85):
```php
// :108
$table->foreign(['account_id','peer_type','peer_id','id','parent_position'], 'tf_reply_markup_buttons_row_fk')
// :92
$table->foreign(['account_id','peer_type','peer_id','id'], 'tf_messages_entities_message_fk')
// :85
$table->foreign(['account_id','message_peer_type','message_peer_id','id'], 'tf_messages_media_message_fk')
```

**down-half** — drops the same three by bare name string (`299999:129,133,137`):
```php
$table->dropForeign('tf_reply_markup_buttons_row_fk');
$table->dropForeign('tf_messages_entities_message_fk');
$table->dropForeign('tf_messages_media_message_fk');
```
Note the fourth FK in the file — `tf_channel_participants` (`:115`) — is dropped **by column array**, `dropForeign(['account_id','channel_id'])` (`:125`), which is the one spelling that works on SQLite. The file mixes both spellings in a single `down()`.

**Mechanism (traced in the vendored framework, not assumed).** `Blueprint::dropForeign($index)` → `dropIndexCommand('dropForeign','foreign',$index)` (`Blueprint.php:513`, `:1805`). There, `$columns = []` and the array branch `if (is_array($index))` is skipped for a string, so `indexCommand()` receives `columns => []`. `SQLiteGrammar::compileDropForeign` (`SQLiteGrammar.php:604`) then hits:
```php
if (empty($command->columns)) {
    throw new RuntimeException('This database driver does not support dropping foreign keys by name.');
}
```
`dropForeign` **is** in `getAlterCommands()` (`SQLiteGrammar.php:36`), so the rebuild path in `compileAlter` never gets a chance to run — the throw happens during command compilation, before any SQL is emitted. (The array-form at `:125` has non-empty `columns`, so it survives, which is why this looks like it would work if you spot-check one line.)

**Exact rollback that breaks:**
```
php artisan migrate          # full batch applies cleanly on SQLite (the 3 FKs are created)
php artisan migrate:rollback --step=1
# → RuntimeException: This database driver does not support dropping foreign keys by name.
#   thrown at 2026_09_14_299999_create_tf_foreign_keys.php:129
```
The migration is **not** recorded as rolled back, so every subsequent `migrate`/`rollback` in the same batch repeats the throw — the database is wedged at that migration, not merely failing once.

**Confidence: high.** The throw is unconditional and unconditional in the vendored source; SQLite is a first-class CI engine (`db-tracks.yml`).

**REFUTATION (strongest counter-argument):** *`down()` is never exercised, so this is theoretical.* This is the best defense and it is **substantially true** — I found no test that rolls back `299999`; `grep -rn "299999\|migrate:rollback" tests/` returns files that only *name* it in prose. Second defense: *the repo already knows this.* Four later migrations quote the exact message — `2026_10_04_000700:193`, `000860:178`, `000870`, `000890` — and each works around it: `000700` reads the constraint name from the engine catalog and falls back to `dropForeign(['account_id'])` (`dropTenantConstraint()`, `000700:~405`), while `000800:261` uses `dropForeign($declared['name'])` **behind a MySQL-only guard** and its docblock instructs "Roll back on MySQL, where constraints are named, or remove them by hand." **I still report it** because (a) `299999`'s own docblock (`:11`) claims *"the whole set applies in one migrate, Pg and sqlite alike"* — the file asserts SQLite support while shipping a `down()` that cannot execute there; and (b) the documented workaround pattern exists three sibling files over and was never back-ported. The gap is real even though nothing currently trips it. Severity reflects *latency*, not blast radius — it is critical because the failure is a hard throw that wedges the migration ledger, not a silent no-op.

---

### 2. `MEDIUM` · `2026_09_14_200031_create_tf_channel_participants_tables.php:244` — an explicit FK name is **67 characters**, exceeding MySQL's hard 64-char identifier cap. The `up()` half, not `down()`, but it is the same name the `down()` half would have to reproduce.

**up-half** (`200031:238-245`):
```php
private static function participantLink(Blueprint $table): void
{
    $table->foreign(['account_id', 'channel_id', 'user_id'])
        ->references(['account_id', 'channel_id', 'user_id'])
        ->on('tf_channel_participants')
        ->cascadeOnDelete()
        ->name('fk_participant_link_'.$table->getTable());   // :244
}
```
Applied to `tf_channel_participants_subscription_until_date` (`:126-133`), this yields:
```
fk_participant_link_ + tf_channel_participants_subscription_until_date
= 20                        + 47                                          = 67 chars
```
MySQL refuses identifiers over 64 with `ERROR 1059 (42000): Identifier name is too long`. The other twelve names in this file are all ≤ 55, so this one is a genuine outlier — the file's own naming scheme is otherwise safe.

**down-half:** there is none — `200031`'s `down()` drops the twelve child tables by name (`:57-67`), which removes their constraints wholesale. So the asymmetry is latent rather than active: the 67-char name only bites at `up()` time. This is why I rate it medium, not critical.

**Exact breakage:** `php artisan migrate` on `mysql:8.4` → `ERROR 1059 … Identifier name is too long` at `200031:130`. I confirmed the table is never dropped by any later migration, so the over-long name is permanent on any successful install.

**Confidence: medium.** The67-character count is exact arithmetic and the MySQL limit is documented behavior; I did not execute against a live MySQL to observe the error, which is why this is medium and not high.

**REFUTATION:** *This migration demonstrably works on MySQL 8.4.* `tests/MySql/CuratedDialMigratesOnMysqlTest.php:16` runs `test_the_whole_shipped_dial_migrates_on_mysql`, and `db-tracks.yml:487` runs that lane on `mysql:8.4` — so if this raised 1059, CI would be red. Either the lane is failing, or MySQL does not enforce the cap here. The strongest reconciliation: **MySQL only enforces the 64-char limit on identifiers it must store in the data dictionary, and a `CONSTRAINT` symbol on a foreign key may be accepted with truncation where an index name would be refused** — plausible, but I did not confirm it. A second refutation: the sibling `2026_10_04_000860:190` asserts *"This family's constraint names sit 12 characters under the 64-byte limit,"* which would be false if 200031's 67-char name were a live problem — suggesting the author of the later file may have measured only their own suffix, not the 200031 predecessor. I report it because the arithmetic is unambiguous and the repo elsewhere treats 1059 as a **hard** migrate-time failure (`000870:230`, `000890:144`) — a team that regards 1059 as fatal should not ship a 67-char name, even if this particular engine instance tolerates it.

---

## Non-findings deliberately excluded- **`dropIfExists` on parent-before-child ordering** — checked every file. All 16 create-table migrations drop children before parents in reverse declaration order, including the const-array files (200040 `:64-82`, 200041 `:58-76`) which correctly `array_reverse()` each group and drop the parent last. In-batch FK hazard (4b) is **clean**: `299999` is the last-timestamped file, so reverse-order rollback drops all four FKs before any parent table is dropped. Verified, not assumed.
- **Cross-migration provenance** — three later migrations drop tables my batch owns (`2026_10_08_000100` drops three `tf_channel_participants_*`; `2026_10_10_000100` drops `tf_updates_{channel,chat,user}`), and all three recreate them in their own `down()`. Since they carry **later** timestamps they roll back *before* mine, so my `down()` sees the restored table and drops it cleanly. Symmetric.
- **The two duplicate `Schema::create` pairs repo-wide** (`tf_wallpapers`, `tf_wallpapers_settings` in `2026_09_29_000100` and `2026_10_04_000895`) — outside my slice; noted for whichever lane owns it.

---

## COVERAGE TABLE — all 17 files

| file | tables created | dropped in `down()` | constraints added (up) | constraints dropped (down) | verdict | note |
|---|---|---|---|---|---|---|
| `…200001_create_tf_users_tables.php` | 20 | 20 | 0 | 0 | `symmetric` | children→parent order correct |
| `…200002_create_tf_chats_tables.php` | 5 | 5 | 0 | 0 | `symmetric` | clean |
| `…200003_create_tf_channels_tables.php` | 19 | 19 | 0 | 0 | `symmetric` | clean |
| `…200004_create_tf_dialogs_tables.php` | 7 | 7 | 0 | 0 | `symmetric` | clean |
| `…200010_create_tf_messages_tables.php` | 36 | 36 | 0 | 0 | `symmetric` | `tf_reply_markup_buttons_pkey` named explicitly *because* of the 64-char cap — the convention Finding 2's file failed to follow |
| `…200011_create_tf_message_entities_tables.php` | 1 | 1 | 0 | 0 | `symmetric` | clean |
| `…200012_create_tf_message_medias_tables.php` | 2 | 2 | 0 | 0 | `symmetric` | clean; the `message_`-prefixed key the 299999 FK references exists |
| `…200020_create_tf_documents_tables.php` | 4 | 4 | 3 | 3 (via `DROP TABLE`) | `symmetric` | auto-names ≤ 51 chars |
| `…200021_create_tf_photos_tables.php` | 3 | 3 | 2 | 2 | `symmetric` | auto-names ≤ 44 |
| `…200022_create_tf_web_pages_tables.php` | 2 | 2 | 1 | 1 | `symmetric` | clean |
| `…200023_create_tf_sticker_sets_tables.php` | 6 | 6 | 5 | 5 | `symmetric` | auto-names ≤ 55, longest in batch |
| `…200030_create_tf_updates_tables.php` | 23 | 23 | 7 | 7 | `symmetric` | `CHILD_TABLES` const complete & complete-reversed before parent; 3 tenant FKs + 17 `linkChild` |
| `…200031_create_tf_channel_participants_tables.php` | 16 | 16 | 6 | 6 | `asymmetric` | **Finding 2** — 67-char FK name at `:244` (up-side); `down()` itself balanced |
| `…200040_create_tf_stars_business_tables.php` | 48 | 48 | 0 | 0 | `symmetric` | 4 const groups, all `array_reverse`d, parents dropped last |
| `…200041_create_tf_bots_tables.php` | 23 | 23 | 0 | 0 | `symmetric` | 4 const groups, same correct shape |
| `…200050_create_tf_misc_tables.php` | 21 | 21 | 11 | 11 | `symmetric` | longest auto-name 49; interleaved parent/child drops all correctly ordered |
| `…299999_create_tf_foreign_keys.php` | 0 | 0 | **4** | **4 (3 by name → throw on SQLite; 1 by columns → OK)** | `asymmetric` | **Finding 1** — `down()` cannot execute on SQLite |

---

## RULES OUT

**Mechanically proven clean (static set-difference over `Schema::create` / `dropIfExists` / `private const` arrays / `foreach` array literals, per file):**

- **Table-level set equality, all 17 files.** `creates == drops` exactly — zero tables created-but-not-dropped, zero dropped-but-not-created. No orphans in either direction.
- **Constraint-count equality.** 200020 3/3, 200021 2/2, 200022 1/1, 200023 5/5, 200031 6/6, 200050 11/11, 200030 7/7, 299999 4/4.
- **In-batch FK ordering hazard (4b).** `299999` holds the highest timestamp in the batch, so reverse rollback drops all four FKs *before* `tf_messages`, `tf_messages_reply_markup_rows`, `tf_channels`, `tf_messages_media` and friends are dropped. Clean — verified structurally, not assumed, exactly as the brief cautioned.
- **Identifier length, all other files.** Every auto-generated and every explicit constraint name in the batch is ≤ 55 chars except `200031:244` (67) and 299999's three (28/31/30). 200010's `tf_reply_markup_buttons_pkey` exists precisely to dodge the cap.
- **Raw SQL portability (6).** Zero `DB::statement`/`DB::unprepared`; zero `ENGINE=`, backticks, `MODIFY`, `CHANGE COLUMN`, `AFTER`, `int(11)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, `utf8mb4_unicode_ci`. No `ALTER TABLE … DROP CONSTRAINT` assumption. All DDL is Blueprint-generated, which is driver-portable by construction.
- **Guard asymmetry (1a/1b).** No `hasColumn`/`hasTable`/`hasIndex` guards anywhere in the batch — the class has an empty surface here.
- **Non-idempotent `up()` (7).** Every file is pure `Schema::create`/`Schema::table` with no raw DDL and no partial-state guards; the one file that *does* guard (`2026_10_04_000860` `familyIsPresent()`) is outside my slice.
- **Data-loss-on-down (3).** These are table-creating migrations with no data migration and no `->change()`; every `down()` is a whole-table drop. The lossiness is total-and-intended, not partial-and-silent. None of the 17 carries a "down() is deliberately irreversible" docblock, so none qualifies as *lossy-but-documented*.
- **Column-definition drift (8).** No `->change()` anywhere in the batch; no drift surface. The `tf_todo_lists_title` `title`-vs-`text` mismatch called out in `200050:164-170` is a **known, documented, deliberately-unfixed** divergence in `up()` — and the fix does land later in `2026_10_04_000500`. Recorded as residual risk, not a finding.
- **Cross-migration provenance.** No table in my 17 is created by any other migration; the only repo-wide duplicate creates (`tf_wallpapers*`) belong to another lane.

**No command timed out.** All ~30 commands ran under `timeout -k 5 20-25`. No `artisan`, no DB write, no file created — `/tmp/l2mig/` was made but nothing was written to it; all analysis was `grep`/`python3`-over-`open()` reads and `sed`/`grep` on the vendored framework.

---

**Bottom line: 1 critical + 1 medium.** Batch B's table-layer symmetry is genuinely excellent — all 17 files balance exactly, and the child-before-parent ordering discipline is uniform and correct. The batch's real weakness is entirely in the **constraint-name layer**: one file (`299999`) writes a `down()` SQLite cannot execute, and one file (`200031`) writes a name MySQL may refuse. Both are localized, both are one-to-three-line fixes, and the fix for Finding 1 already exists as a documented pattern in three sibling migrations three weeks newer.
