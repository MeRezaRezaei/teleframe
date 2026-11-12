READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library). ABSOLUTE RULES: do NOT modify/create/delete any file, do NOT git add/commit/stash/checkout. Read/grep only. Instrument only in /tmp. Never hand-edit generated artifacts under src/Schema/Generated/**, src/{Core,Bot}/Methods/Generated/*, or src/Schema/schema/*.json.

TASK: audit migration reversibility for the DB-dump/backup capability. A prior audit cycle found five migrations whose down() paths were NOT genuinely reversible. Find any that are still not reversible.

METHOD:
1. List all migrations: ls src/Laravel/Migrations/ (and glob for **/migrations/**/*.php and *migration* across src/).
2. Focus on the backup/store-related ones (names containing backup, store, tstore, vault, run, chunk) but scan ALL of them.
3. For each down() method, determine whether it is GENUINELY reversible. The specific defect shapes to look for:
   - down() is empty or a no-op while up() created a table/column (the classic irreversible migration)
   - down() drops a column but the up() had data/backfill semantics that cannot be undone
   - down() drops a table that another migration's down() then references (ordering hazard)
   - down() removes a column that a later migration's up() depends on, so rolling back in reverse order fails
   - schema drift: a down() that drops something the CURRENT schema still needs, or an up() that is not reflected in down()
4. You may run PHP to introspect but MUST NOT write into the repo. If you need scratch space use /tmp only. Do NOT run the full test suite. Narrow commands only, always with `timeout -k 5 <secs>`.

RULES: A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED. Never invent a line number; quote real code (quote the up() and down() bodies you are judging).

RETURN: a table of every backup/store migration -> reversible / NOT reversible / partial, with file:line and quoted down() code. Then list each NOT-reversible one as a defect with the minimal concrete change that would make it reversible. Say so plainly if you find none beyond a header/seed concern.

I'll start by locating all migrations in the repo.

61 migrations, all in one directory. Let me read the backup/store-related ones directly.

Those four are clean. Now a systematic sweep across all 61 for empty/no-op `down()`.

Two empty `down()` bodies surfaced. Let me read both in full.

Two documented one-way no-ops found (neither backup-related). Now let me dump every `down()` body to quote real code and judge each.

Let me examine the `hasDrop=NO` files (they use different drop vocabulary) and check for data-writing up()s.

Now let me check cross-migration ordering hazards and store-table references.

Let me examine the data-folding migrations (the remaining risky shape) and the bytes-widener that explicitly names `tf_store_backup_runs`.

`2026_10_05_000100` re-creates the child table but never restores rows — while `2026_10_11_000100` does restore rows. Let me verify against their `up()`s.

Confirmed data-loss shape. Let me check whether the sibling fold migrations all restore rows.

Three folds confirmed as data-loss. Now the bytes-widener (backup-adjacent columns) and the family-FK `down()`s.

The backup/store set is clean. Let me fan out parallel reviewers for the remaining migrations rather than serially read ~25 more.

Two reviewers dispatched. Meanwhile I'll check the pure `Schema::create` migrations myself for coverage asymmetry (every create has a drop).

Both were regex false positives (docblock text / loop-based drops). Let me collect the two reviewers.

While they run, let me verify the fold data-loss claim is real (i.e., the child tables actually carry rows from the schema).

Both still running. Let me continue my own verification of the store/backup chain while waiting — checking whether any consumer code depends on columns a store migration's `down()` would remove (schema drift check).

Reviewer 2 done — all 10 clean. Collecting the family-FK reviewer.

Both reviewers are back. Let me pin exact line numbers for the three fold defects before reporting.

Audit complete. All 61 migrations reviewed.

## Backup / store migrations — the scope you named

| Migration | Verdict | `down()` |
| --- | --- | --- |
| `2026_09_20_000100_create_tf_store_tables.php` | **reversible** | `:73-78` drops media→objects→buckets, child-first |
| `2026_09_24_000100_create_tf_store_backup_runs_table.php` | **reversible** | `:49-52` `dropIfExists('tf_store_backup_runs')` |
| `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php` | **reversible** | `:36-43` guarded `dropColumn('peer_type')` |
| `2026_09_25_000300_create_tf_backfill_cursors_table.php` | **reversible** | `:51-54` `dropIfExists('tf_backfill_cursors')` |
| `2026_09_22_000100_create_tf_accounts_table.php` | **reversible** | `:38-41` `dropIfExists('tf_accounts')` |
| `2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php` | **reversible** | `:393-469` pre-flights, throws before any destructive ALTER |

**No defect exists in the backup/store set.** The "seed" in `create_tf_accounts_table` is a docblock mention of a legacy config seed (`:12-14`) — not migration data. `2026_10_08_000200` explicitly and *correctly* excludes `tf_store_backup_runs.bytes` (`:173`) because it is an integer byte count, not a hex blob. Each `down()` is the exact inverse of its `up()`, with no backfill semantics to undo.

## Remaining migrations — all reversible except fourEvery other migration verified reversible, including 11 of the 12 FK-family ALTERs (`000800`–`000900`), which are exactly symmetric: `up()` adds `<child>+CONSTRAINT_SUFFIX`, `down()` re-derives the same set and drops only those.

## Defects

**D1–D3 — the fold migrations lose data on rollback (VERIFIED, 3 files)**

These backfill rows child→parent in `up()`, then `DROP` the child table. Their `down()` drops the parent column **and re-creates the child table empty**. Both copies of the value are destroyed.

`2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php` — `up():266` `Schema::dropIfExists(self::CHILD);` (`CHILD = 'tf_saved_star_gifts_gift_num'`, `:233`), `down():329-368` ends at `Schema::create(self::CHILD, …)` with **no `restoreChildRows()`** — `grep -c "function restoreChildRows"` returns `0`.

`2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` — `up():257-259` drops three child tables; `down():329-344` calls `restoreChildTable($child, $column)` (`:355`) only. `restoreChildRows` count `0`.

`2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` — same shape, `up():254-256`, `down():323-338`, `restoreChildTable` `:370`, `restoreChildRows` count `0`.

The sibling `2026_10_11_000100` proves the fix and is the template: `down():389-395` calls `restoreChildRows()` (`:687`, inserting at `:710`) between the `CREATE` and the re-parenting. **Minimal change:** port that method — read the parent column by the same key, re-insert into the freshly created child table, then re-parent — into all three.

**D4 — `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php` — partial (VERIFIED)**

`up()` does two things (widen `tf_dialog_filters.id` to `bigint` at `:256-258`, add six FKs at `:265-275`); `down():278-316` reverses only the FKs and leaves the column wide. Documented and lossless (`int` ⊂ `bigint`), and the refusal to narrow a key is correct — I would not change it. Flagged only because it is the one file whose `down()` does not fully undo its `up()`.

## Two documented one-way no-ops (intentional, not defects)

`2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:68-71` and `2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php:318-332`. Both refuse on data-loss grounds, both explain why, and both are correct. Neither is backup-related.

**Bottom line:** the backup/store capability is clean. Three still-not-reversible migrations remain, all in the `fold_*` data-collapse family — they share a defect that the fourth member of that family was written to fix.
