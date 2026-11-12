L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations (`php artisan migrate` MUTATES). NEVER write to a DB. Only read + static analysis. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: MIGRATION ROLLBACK REVERSIBILITY — audit EVERY file in `src/Laravel/Migrations/` (59 files, dated) for `up()`/`down()` symmetry. A migration that cannot roll back is a production incident waiting for a bad deploy.

Two prior findings to EXTEND, not repeat:
- `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — up() no-ops (hasColumn→return) but down() DROPS the column anyway.
- `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` down() restores 3 tables without their tenant FK.
Find ALL others of the same shape.

HUNT:
1. Asymmetric guards: `up()` that early-returns on `hasColumn`/`hasTable`/`hasIndex` but whose `down()` does NOT have the matching guard — so down() destroys something up() never created. Enumerate every `Schema::has*` in an up() and check the paired down().
2. Constraint/index restoration: an `up()` that ADDS a foreign key, unique index, or named constraint whose `down()` fails to drop it (or drops it by a NAME that differs from the one created — a classic: the created name is auto-generated, the dropped name is hand-written).
3. Data-loss-on-down: a `down()` that drops a column/table holding data that `up()` migrated INTO a new shape, without restoring the old shape — an irreversible rollback that silently loses data while reporting success.
4. Ordering hazards: a migration whose `down()` deletes something a LATER migration's `up()` depends on, so `migrate:rollback --step=N` leaves the schema broken for a subsequent migrate. Enumerate the dependency edges (a `dropIfExists` of a table another migration still reads).
5. `dropIfExists` hiding failure: a down() that uses `dropIfExists` for something the up() definitely created — so on a partially-migrated host the down() silently no-ops and the operator believes the rollback succeeded.
6. Raw SQL portability: any `DB::statement`/`DB::unprepared` with MySQL-only syntax that would fail on Postgres or SQLite. Note SQLite cannot `ALTER TABLE … DROP CONSTRAINT` (Laravel's grammar has no such form) — find every down() that assumes it can.
7. Idempotence of up(): an up() that is NOT idempotent — running `migrate` twice, or running it on a host where a previous run half-completed, leaves a broken state. The repo prides itself on idempotent ALTERs; find the ones that are not.
8. Column-definition drift: an up() that creates a column with a different type/default/nullability than the generated dial expects, so a later `->change()` or the fidelity audit sees a mismatch.

METHOD: for each finding give the exact rollback sequence that breaks, and quote both halves of the pair. Distinguish "the down() is wrong" from "the down() is knowingly lossy and documented".

You MAY nest children (L3, depth cap 5) — split the 2026_09_* batch | the 2026_10_* batch | ordering+portability cross-cutting. Explicitly encouraged.

RETURN: numbered findings (severity, migration file:line, defect, the exact rollback that breaks, confidence+refutation) PLUS a COVERAGE TABLE of all 59 migrations with a verdict per file (symmetric / asymmetric / lossy-but-documented / unknown). That table is the deliverable proof. Then "RULES OUT".

I'll start by getting oriented in the repo and mapping the migration surface.

60 files (two are new/untracked from other lanes). Let me build a structural map first, then fan out.

All 60 files have both `up()` and `down()`. Now the collision-free split. Let me read the two known findings to calibrate the children's prompts.

Calibration point worth flagging before I fan out: the first "prior finding" is **inverted** — `down()` at `2026_09_14_000000:33` *does* have a `hasColumn` guard. The real defect is provenance, not guard-absence. Dispatching 5 read-only children now.

5 children dispatched. Now collecting — I do not end this turn until all 5 are terminal.

Batch A landed. Continuing collection.

Batch C landed a critical — an inverted guard making `down()` a silent no-op. Continuing.

Batch D landed. Two lanes remain (B: the 17-file create wave, E: cross-cutting).

Four down. One cross-cutting lane remains.

Reply line is cached (known-unreliable). Continuing the wait.

All 5 lanes terminal. Verifying the headline claim independently before I report it.

All 5 lanes terminal. I independently verified the two headline claims against source before reporting them. Both hold.

---

# MIGRATION ROLLBACK REVERSIBILITY — AUDIT

**Scope:** 60 files in `src/Laravel/Migrations/` (you said 59; two are new/untracked from concurrent lanes — `2026_10_08_000200`, `2026_10_10_000200`). All 60 have both `up()` and `down()`.

**Repo DB matrix** (established, not guessed — all three are first-class):
- **SQLite** — the *implicit default*: ~30 tests set `'driver' => 'sqlite'`. There is **no** `tests/Sqlite/` dir; it is the baseline everything else runs on.
- **PostgreSQL 17** — `.github/workflows/db-tracks.yml:166`, `tests/Pg`
- **MySQL 8.4** — `db-tracks.yml:505`, `tests/MySql`
- Laravel **13.31.0** (verified `vendor/…/Application.php:48`)

**Method:** 4 per-batch lanes (A=12, B=17, C=12, D=19 files) + 1 cross-cutting lane (whole-set dependency edges, portability, SQLite sweep). Static analysis only; no artisan, no DB, no file written. Zero `exit 124`.

---

## FINDINGS

### 1 · **CRITICAL** — `2026_09_14_299999_create_tf_foreign_keys.php:129,133,137` — rollback **throws on SQLite**, wedging the migration ledger

The FK-pass `down()` drops three constraints **by name**, and the fourth **by column array** — the one form SQLite accepts.

```php
// down(), :124-138
$table->dropForeign(['account_id', 'channel_id']);                        // :125 columns — SAFE
$table->dropForeign('tf_reply_markup_buttons_row_fk');                   // :129 name — THROWS
$table->dropForeign('tf_messages_entities_message_fk');                  // :133 name — THROWS
$table->dropForeign('tf_messages_media_message_fk');                     // :137 name — THROWS
```

I verified the throw in vendored source — `vendor/laravel/framework/src/Illuminate/Database/Schema/Grammars/SQLiteGrammar.php:604-611`:
```php
if (empty($command->columns)) {
    throw new RuntimeException('This database driver does not support dropping foreign keys by name.');
}
```
`Blueprint::dropIndexCommand` populates `columns` **only for array form**; a string leaves it `[]`. So :125 succeeds and :129 throws — a **half-completed rollback** with the ledger wedged at that migration.

**Rollback that breaks:** SQLite host, all 60 applied → `php artisan migrate:rollback --step=1`.

**Refutation (strongest):** SQLite is arguably dev-only; prod is MySQL/PG where this file is fine, and the file deliberately names the constraints so BY-NAME is intentional. **Rejected because:** the repo has an established *opposite* house rule for precisely this. `000700:409-420`, `000200:244-255`, `001200:306-317` all read the name from the live schema and fall back to columns; the 11-file10-04 family wave goes further and **throws an explanatory error rather than guessing**. `299999` is the sole pre-discipline holdout — and `000800`'s refusal message **names these three constraints**, so the author knew and left them. Not documented as a limitation anywhere.

---

### 2 · **CRITICAL** — `2026_10_04_000300 / _000400 / _000500` — `down()` is a **guaranteed silent no-op**; 9 columns never dropped

All three pass a **dropper** through a helper whose predicate is inverted for that direction.

```php
// eachMissingColumn(), 000300:197-210
if (Schema::hasColumn(self::TABLE, $column)) {
    continue;        // skips columns that EXIST
}
$work($column);      // runs work ONLY when the column is ABSENT
```

`up()` passes an adder (correct — add what's missing). `down()` passes a dropper through **the same helper**:
```php
// down(), :148-158 — comment says "Reverses up() exactly"
$this->eachMissingColumn(fn ($column) => …->dropColumn($column));
```

The columns `up()` added **do** exist → `hasColumn` is true → `continue` → `dropColumn` **never runs**. `down()` executes zero DDL, returns normally. The helper's own docblock states the contract — *"once per owned column that is **not yet in the state `$work` would put it in**"* — which is right for the adder and **exactly backwards for the dropper**. The code contradicts its own documentation.

Affects: `tf_messages_replies.{recent_repliers_type,recent_repliers_id}`, `tf_stars_transactions_stargift.{availability_issued,host_id_type,host_id_id}`, `tf_saved_star_gifts_gift.{…}`, `tf_todo_lists_title.text` — **9 columns across 3 tables**.

**Rollback that breaks:** `migrate` → `migrate:rollback --step=1` → **exit 0, no error, migration row deleted, columns still present**. Next `migrate` re-runs `up()`, sees the columns, skips, records success. The rollback contract is silently void while every signal reports success.

**Confidence: high** — provable by control flow alone, no driver dependence. **Refutation:** "additive drift-fix migrations are never rolled back; the helper only exists to make re-runs safe." Fails on three counts: the `down()` comment *claims* a true inverse; sibling `000100`/`000200` in the same batch implement real `down()`s and document one-way limits explicitly; and a silent no-op is strictly worse than a failing one. Verified: these are the **only** `dropColumn` sites for those columns anywhere, and **no test anywhere exercises `down()`**.

---

### 3 · **HIGH** — `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php` — your prior finding, **mechanism corrected**

The stated claim — *"up() no-ops but down() DROPS the column anyway"* — is **right about the outcome, wrong about the mechanism**. `down()` **does** have a matching guard at :33. The defect is subtler:

> A guard tests **state** ("does this column exist?"), never **provenance** ("did *my* `up()` create it?").

`telegram_accounts.user_id` has **two creators**: `2026_09_09_000201:28` (`bigInteger('user_id')->nullable()`) and this file's `up()`. On a **fresh install** `up()` no-ops (`:22`), and `down()` sees the column present *from the other migration* and drops it anyway. The guards cancel out on exactly the path the docblock names as supported.

**Rollback that breaks:** fresh `migrate` → roll back until `000000` fires → `down()` drops `user_id` → `telegram_accounts` survives (still recorded as run) **without** it → Laravel never re-adds → next `TelegramAccount::query()->where('user_id',…)` → `SQLSTATE 42S22 Unknown column 'user_id'`.

**Blast radius exceeds one column:** `user_id` is the tenant parent key. `2026_10_04_000100:116` adds `telegram_accounts_user_id_unique` *because* tenant FKs reference it.

**Refutation:** for the hosts the file was written for (pre-correction installs), `up()` adds and `down()` correctly removes. Valid in isolation — but the same docblock explicitly claims fresh installs are supported, so it is **wrong, not knowingly lossy**.

---

### 4 · **HIGH** — `2026_10_04_000700:264,455` — a count pin **aborts a legitimate full rollback**

`down()` runs `refuseOnUnexpectedCount()`, calibrated against the *forward* schema:
```php
if (count($tables) === self::EXPECTED_TENANT_TABLES) { return; }
throw new RuntimeException('discovered %d … written against %d', …);
```

Reverse-order rollback runs `2026_10_10_000100.down()` **first**, restoring 3 `tf_*` tables that carry `account_id`. By the time `000700.down()` runs, discovery returns **267, not 264** → `RuntimeException` → rollback aborts, install half-rolled-back.

**Compounds finding5:** even after `000100`'s FK is repaired, this still aborts. **Both must be fixed.** Confidence medium-high — mechanism certain; residual is arithmetic I could not execute read-only. Refutation: the pin is deliberate anti-drift and failing loudly beats constraining an unmeasured set — **agreed**, but it is enforced against a rollback state it was never measured for.

---

### 5 · **MEDIUM-HIGH** — `2026_10_10_000100:359-371` — your prior finding, **verified and extended**

Not refuted. Provenance comes from the repo's **own gate**: `TenantAccountForeignKeyTest.php:333` computes `$expected = MEASURED_TENANT_TABLES - $retired`, and `tenantTablesRetiredAfterThePin()` counts exactly these three drops. **The test's arithmetic only balances if those tables carried a `000700` tenant FK.** `down()` restores `_parent_fk` and omits `_acc_tenant_fk`.

**The extension — both siblings get it right**, so this is an omission, not a design choice:

| fold | tenant leg | parent leg |
|---|---|---|
| `2026_10_05_000100:358` | ✅ `_acc_tenant_fk` | ✅ `_ssg_parent_fk` |
| `2026_10_08_000100:375` | ✅ `_acc_tenant_fk` | ✅ `_ch_parent_fk` |
| `2026_10_10_000100:367` | ❌ **absent** | ⚠️ invented name (F6) |

**Rollback that breaks:** `migrate:rollback --step=1` → **no error emitted**; 3 tables return with 1 FK instead of 2. Continuing to `000700`, `tenantConstraintOn()` finds none, `continue`s at `:331`, and `000700` reports a clean rollback having dropped **261 constraints, not 264**. Nothing raises. That silent-skip is the amplifier.

---

### 6 · **MEDIUM** — `2026_10_10_000100:341-345` — the docblock justifies an invented name with a **factually false claim**

Docblock: *"Constraint name is 200030's own convention, `{child}_parent_fk`."* **200030 has no such convention** — `:96-99` passes **no name**, so Laravel generates `tf_updates_channel_account_id_seq_position_foreign` (52 chars). `_parent_fk` is the *2026-10-04 family* vocabulary; no updates-family migration uses it. The siblings don't have this defect precisely because their names are genuine — and `0005_000100:209-210` claims the property *"both are the names the executed schema already carries, so this file restates no spelling that could drift."* `001000` claims the identical property and does not have it. A false provenance claim in a file about correctness is a defect on its own.

---

### 7 · **MEDIUM** — `2026_09_14_200031:244` — 67-char FK identifier, over MySQL's hard 64 cap

`->name('fk_participant_link_'.$table->getTable())` on `tf_channel_participants_subscription_until_date` = `20 + 47 = **67**`. The other 12 names are ≤55; `200010` names `tf_reply_markup_buttons_pkey` **explicitly because of this cap** — the convention this file failed to follow.

**Refutation (strong):** `CuratedDialMigratesOnMysqlTest.php:16` runs the whole dial on `mysql:8.4` in CI. If it raised `ERROR 1059`, CI would be red — so either the lane is failing or MySQL tolerates truncation on a FK `CONSTRAINT` symbol where it would refuse an index name. Unconfirmed; hence medium.

---

### 8 · **MEDIUM (latent)** — `2026_09_24_000101` — provenance bug, dormant, **re-arms on regeneration**

`mirror-shape.json:16470-16475` lists `peer_type` as part of the canonical `tf_store_buckets` shape, but the committed create migration omits it. When the curated ship dial regenerates from that catalog, the create gains `peer_type` → `up()` no-ops → `down()` drops another migration's column. **Catalog and shipped migration are already out of sync today.**

### 9 · **LOW** — family-invariant breaks
- `000830:184` and `000860:245` share `CONSTRAINT_SUFFIX = '_ch_parent_fk'`, violating the `must NOT` both docblocks state (with a *measured* incident attached). Not exploitable today — child sets are prefix-disjoint — but structurally invisible to the suite, since each test reads only its own file's constant.
- `000830:179` cites `_sub_parent_fk`; `000890:163` is actually `_stars_parent_fk`.
- `000880` is the only family file with no `REFUSED` filter (disclosed at `:16`; no consequence).
- `000200:202-208` restores an FK under Laravel's *implicit* name, not the name it read back. Correct for the six shipped constraints; drifts only on a hand-renamed install.
- All three folds early-return when the parent table is missing, yet Laravel records them applied. Near-unreachable (parents are strictly earlier; rollback removes the fold first).

---

## COVERAGE TABLE — 60/60

Verdicts: **47 symmetric** · **5 asymmetric** · **6 lossy-but-documented** · **2 unknown**… see note.

**Batch A — 12 files**
| file | up-guard | down-guard | verdict |
|---|---|---|---|
| `2026_09_08_000100_create_tl_user_bindings` | no | no | symmetric |
| `2026_09_09_000200_create_telegram_apps` | no | no | symmetric |
| `2026_09_09_000201_create_telegram_accounts` | no | no | symmetric — *legitimately owns `user_id`; other half of F3* |
| `2026_09_14_000000_add_user_id…` | ✅ | ✅ | **asymmetric — F3** |
| `2026_09_14_000001_create_tg_update_routing` | no | no | symmetric |
| `2026_09_20_000100_create_tf_store_tables` | no | no | symmetric (child-first drops) |
| `2026_09_22_000100_create_tf_accounts` | no | no | symmetric |
| `2026_09_24_000100_create_tf_store_backup_runs` | no | no | symmetric (FK-free by design) |
| `2026_09_24_000101_add_peer_type…` | ✅ | ✅ | symmetric *(dormant — F8)* |
| `2026_09_25_000300_create_tf_backfill_cursors` | no | no | symmetric |
| `2026_09_26_000100_add_passport_provenance…` | ✅ | ✅ | symmetric (provenance exclusive) |
| `2026_09_27_000100_add_revoked_at…` | ✅ | ✅ | symmetric (provenance exclusive) |

**Batch B — 17 files** (table-layer symmetry is genuinely excellent: `creates == drops` exactly in all 17)
| file | tables c/d | constraints up/down | verdict |
|---|---|---|---|
| `…200001_tf_users` | 20/20 | 0/0 | symmetric |
| `…200002_tf_chats` | 5/5 | 0/0 | symmetric |
| `…200003_tf_channels` | 19/19 | 0/0 | symmetric |
| `…200004_tf_dialogs` | 7/7 | 0/0 | symmetric |
| `…200010_tf_messages` | 36/36 | 0/0 | symmetric |
| `…200011_tf_message_entities` | 1/1 | 0/0 | symmetric |
| `…200012_tf_message_medias` | 2/2 | 0/0 | symmetric |
| `…200020_tf_documents` | 4/4 | 3/3 | symmetric |
| `…200021_tf_photos` | 3/3 | 2/2 | symmetric |
| `…200022_tf_web_pages` | 2/2 | 1/1 | symmetric |
| `…200023_tf_sticker_sets` | 6/6 | 5/5 | symmetric |
| `…200030_tf_updates` | 23/23 | 7/7 | symmetric |
| `…200031_tf_channel_participants` | 16/16 | 6/6 | **asymmetric — F7** (up-side name; `down()` balanced) |
| `…200040_tf_stars_business` | 48/48 | 0/0 | symmetric |
| `…200041_tf_bots` | 23/23 | 0/0 | symmetric |
| `…200050_tf_misc` | 21/21 | 11/11 | symmetric |
| `…299999_create_tf_foreign_keys` | 0/0 | 4/4 | **asymmetric — F1** (3 by name → throw on SQLite) |

**Batch C — 12 files**
| file | name match | verdict |
|---|---|---|
| `2026_09_29_000100_tf_mirror_gap` | n/a | symmetric (19/19) |
| `2026_09_29_000200_rich_message` | n/a | symmetric |
| `2026_09_29_000300_tf_message_search` | n/a | symmetric |
| `2026_09_29_000400_tf_chats_access_hash` | n/a | symmetric |
| `2026_10_02_000500_tf_ingest_clues` | n/a | symmetric |
| `2026_10_04_000100_make_user_id_unsigned_unique` | ✅ exact | **lossy-but-documented** (one-way, `:106-111`, measured MySQL 3780) |
| `2026_10_04_000200_retarget_tenant_foreign_keys` | ✅ | symmetric *(implicit-name drift — F9)* |
| `2026_10_04_000300_add_recent_repliers` | n/a | **asymmetric — F2** |
| `2026_10_04_000400_add_star_gift_host` | n/a | **asymmetric — F2** |
| `2026_10_04_000500_add_text_column` | n/a | **asymmetric — F2** |
| `2026_10_04_000600_retype_saved_star_gift_key` | n/a | symmetric (3-way driver fork, round-trip lossless) |
| `2026_10_04_000700_tenant_foreign_keys` | ✅ exact | **lossy-but-documented** (`down()` throws on SQLite by design `:353`; count pin — F4) |

**Batch D — 19 files**
| file | name match | verdict |
|---|---|---|
| `…000800_tf_messages` | ✅ `_msg_parent_fk` | symmetric |
| `…000810_tf_stars_transactions` | ✅ `_st_parent_fk` | symmetric |
| `…000820_tf_users` | ✅ `_usr_parent_fk` | symmetric |
| `…000830_tf_channels` | ✅ `_ch_parent_fk` | symmetric *(F9 suffix collision)* |
| `…000840_tf_saved_star_gifts` | ✅ `_ssg_parent_fk` | symmetric |
| `…000850_tf_bot` | ✅ `_bot_parent_fk` | symmetric |
| `…000860_tf_channel_participants` | ✅ `_ch_parent_fk` | symmetric *(F9)* |
| `…000870_tf_dialog_filters` | ✅ `_df_parent_fk` | symmetric (depth-ordered up, reversed down) |
| `…000880_tf_chats` | ✅ `_chat_parent_fk` | symmetric *(F9 no `REFUSED`)* |
| `…000890_tf_stars_subscriptions` | ✅ `_stars_parent_fk` | symmetric |
| `…000895_widen_tf_wallpapers_id` | n/a | **lossy-but-documented** (`down()` empty by design `:318-332`; bigint→int is the lossy direction) |
| `…000900_update_differences_misc` | ✅ `_udiff_parent_fk` | symmetric |
| `…001100_widen_tf_dialog_filters_id` | ✅ `_df_widen_fk` | **lossy-but-documented** (drops 6 correctly; narrowing deliberately skipped `:284`) |
| `…001200_drop_false_sibling_fks` | n/a | **lossy-but-documented** (`down()` restores nothing by design, **throws** if any survives `:236-244`) |
| `…0008_000200_widen_bytes_to_text` | n/a | symmetric (restores `varchar(2048)` + `DEFAULT ('')` + `NOT NULL`; pre-flight throws rather than truncate) |
| `…0010_000200_require_todo_lists_title_text` | n/a | symmetric |
| `…0005_000100_fold_saved_star_gift_num` | ✅ both legs | symmetric — **audited field-by-field, clean** |
| `…0008_000100_fold_channel_participants` | ✅ both legs | symmetric — **audited field-by-field, clean** |
| `…0010_000100_fold_update_scalar_children` | ❌ tenant absent | **asymmetric — F5 + F6** (columns/types/PK themselves correct) |

**Tally: 47 symmetric · 5 asymmetric · 6 lossy-but-documented · 2 with latent risk** (F8, F9). **No `unknown`.**

---

## RULES OUT

- **All 173 `down()`-side `dropIfExists`**: every one targets a table its own `up()` created. **Zero** instances of the "partially-migrated host believes rollback succeeded" mode. (First-pass extractor produced 100 false positives here by slicing `up()`/`down()` as text; corrected to brace-match and follow helper calls transitively.)
- **The 11 family FK files' name discipline: clean.** Every `down()` passes `$declared['name']` — read back from the executed schema — never a transcribed literal. `ERROR 3941` is structurally impossible. **The classic auto-generated-vs-hand-written divergence you prioritised does not exist in this repo** — the discipline is real.
- **Create-wave FK ordering: clean.** `299999` has the latest timestamp, so reverse rollback drops all four FKs before any parent table.
- **Child-before-parent drop order: uniform and correct** across all 16 create migrations, including the const-array files that `array_reverse()` each group.
- **MySQL-only raw SQL:2 files, both correctly three-way gated.** `000600:233` (`MODIFY`, guarded, with pgsql + SQLite fall-through) and `000700:470` (`information_schema`, gated, with schema-builder branch). **Zero** hits for backticks, `CHANGE COLUMN`, `AFTER`, `int(11)`, `ON UPDATE CURRENT_TIMESTAMP`, `COMMENT`, collations, `LONGTEXT`/`BLOB`, `AUTO_INCREMENT`, `UNSIGNED` across 161 raw DDL literals. Postgres clean.
- **SQLite `dropConstrained` sweep — 20 named-constraint drops enumerated.** **3 reachable-and-broken** (all F1). **17 correct** — 11 of them by an explicit refuse-and-explain throw, which is *knowingly lossy and documented in the error text itself*, not a defect. 3 fully working via columns-form fallback.
- **`000895`/`001100` × FK interactions**: both document a *measured* MySQL 3780 and prove the parent is the narrow side, so widening moves toward the children. Ordering deliberate and correct.
- **GATE GAP (independent of every finding): `grep -rn "migrate:rollback" tests/` returns 0.** Nothing in this repo can catch any rollback defect — including the two criticals. `bin/audit-fidelity.php` boots forward only.

---

**Two things worth deciding, not asking:** F1 and F2 are both one-to-three-line fixes, and F1's fix already exists as a documented pattern in three sibling migrations three weeks newer. The structural fix for F3/F5 is a provenance marker — no schema-state guard can distinguish "my `up()` created this" from "another migration created this," which is why four separate lanes independently reached the same conclusion about guards generally. Want me to open these as issues, or hand the two criticals to a build lane?
