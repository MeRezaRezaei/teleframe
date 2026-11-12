You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent working in /home/me/Documents/projects/teleframe. Absolute paths, no ambiguity.

CHILD LEVEL: L1. You own ONE goal end to end: the three store models whose Eloquent primary key does not exist. You MUST NOT expand into any other area — specifically do NOT touch `src/Schema/**` (another agent owns the schema-generator lane in this same worktree and you WILL collide with it), and do NOT touch migrations, mirror catalog, or TlAnchorModel. You MAY spawn at most TWO nested subagents (they are L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command you run MUST be wrapped in `timeout -k 5 <seconds> <cmd>` with a realistic number. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL:
Three store models set `public $incrementing = false` with NO `$primaryKey`:
  src/Teleframe/Store/Index/Models/TfStoreMedia.php
  src/Teleframe/Store/Index/Models/TfStoreBucket.php
  src/Teleframe/Store/Models/TfStoreObject.php  (verify the exact path — it may be under Store/Index/Models/)
Eloquent therefore resolves a primary key named `id`, which is not a column in the shipped store tables. These models survive only because `EloquentStoreIndex` bypasses Eloquent entirely with raw `DB::table()` — which makes them untested dead models rather than working ones. The first time any real code path touches one through Eloquent (a find, a save, a relation, `->getKey()`), it breaks, and nothing today proves they work.

Do this:
1. Read the three models and the shipped store migrations (`src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php` and `2026_09_24_000100_create_tf_store_backup_runs_table.php`) to find the ACTUAL primary key columns of `tf_store_buckets`, `tf_store_objects`, `tf_store_media`. The composite keys are Telegram-derived, so read the real columns — do not guess and do not assume `id`.
2. Set the correct `$primaryKey` (and the matching `protected $keyType` if the key is not an incrementing int) on each model so Eloquent agrees with the DDL. If a table genuinely has a composite key, decide and state which column Eloquent uses as its key surrogate and why, and say plainly that composite-key behaviour is inherently partial.
3. PROVE each model actually works through Eloquent — do not assert it, exercise it. Write a real test (one test class per file; put it where the repo's store tests live, look at `tests/Store/` for the convention) that inserts a row with a real Eloquent model, reads it back, and round-trips a foreign key (e.g. a `TfStoreObject` pointing at a `TfStoreBucket`) — through Eloquent, not through raw `DB::table()`. A test that only exercises `EloquentStoreIndex` proves nothing, because that is the path that already worked.
4. Check whether any of the three models has relationships defined that are equally untested, and cover the one you find if it is cheap. Do not widen beyond that.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file.
- Zero `preg_*()` in `src/` outside the allow-list: banned in `src/Teleframe/**` and `src/Core/**`; allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths you must NOT edit or stage: `src/Schema/**`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- The repo is a shared worktree with another agent running RIGHT NOW. `git status --short` will show THEIR changes. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create — a dirty file you did not write belongs to the other agent. If you see unrelated dirty files, ignore them and say so in your report.

VERIFICATION — bounded, targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Store 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
Do NOT run the full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not to a blocking terminal.

REPORT BACK (this exact structure, keep it tight):
1. The ACTUAL primary key columns you read from the DDL, per table, with file:line evidence.
2. Exactly which files you changed, one line each.
3. The new test's name and what it proves, plus the PASS summary line pasted.
4. phpstan result pasted.
5. Whether you found a genuinely untested relationship, and what you did about it.
6. Anything you found that contradicts this brief — say so plainly rather than silently working around it.
7. Confirm you did not touch anything under src/Schema/** and did not stage or commit anything.

I'll start by reading the three models and the migrations.

Now the three models.

Now let me prove the test actually catches the original bug (temporarily revert one model, then restore).

## 1. ACTUAL primary keys (from the shipped DDL)

| table | real DDL primary key | evidence |
|---|---|---|
| `tf_store_buckets` | **composite** `(account_id, bucket)` | `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php:31` |
| `tf_store_objects` | **composite** `(account_id, bucket, name)` | same file, `:45`; FK `(account_id,bucket)→tf_store_buckets` `:46-49` |
| `tf_store_media` | **composite** `(account_id, bucket, msg_id)` | same file, `:65`; FK `:66-69` |
| `tf_store_backup_runs` | real autoincrement `id` | `2026_09_24_000100_create_tf_store_backup_runs_table.php:109` — **not** one of the three, already correct |

**Surrogate decision:** all three get `protected $primaryKey = 'account_id'` + `protected $keyType = 'int'`. Eloquent has exactly one key slot and no composite-key concept, so `account_id` — the leading column of all three real keys, non-null, and the tenant discriminator every store query already filters by — is the surrogate. **Stated plainly: composite-key behaviour is inherently partial.** `getKey()` and `find()`/`whereKey()` are ambiguous on these tables (many rows per `account_id`); they are the wrong way to address a row. The natural key is the only unique address.

That made one more thing necessary: Eloquent's *update/delete* path (`setKeysForSaveQuery()`, which backs the update half of `save()` and `Model::delete()`) would otherwise emit `where account_id = ?` and rewrite **every row in the tenant**. So I added a small trait that narrows that one call to the full natural key, and left `whereKey()` alone on purpose (overriding it would corrupt relationship matching, which needs a single-column key).

## 2. Files changed
- `src/Teleframe/Store/Index/Models/HasStoreCompositeKey.php` — **new**: pins `setKeysForSaveQuery()` to the declared natural-key columns.
- `src/Teleframe/Store/Index/Models/TfStoreBucket.php` — `$primaryKey='account_id'`, `$keyType='int'`, `use HasStoreCompositeKey`, `['account_id','bucket']`.
- `src/Teleframe/Store/Index/Models/TfStoreObject.php` — same, `['account_id','bucket','name']`.
- `src/Teleframe/Store/Index/Models/TfStoreMedia.php` — same, `['account_id','bucket','msg_id']`.
- `tests/Store/StoreModelPrimaryKeyTest.php` — **new**.

## 3. Test: `StoreModelPrimaryKeyTest` (6 tests) — real sqlite, DDL transcribed from the shipped migration, `PRAGMA foreign_keys = ON`
Proves, all through Eloquent (never `DB::table()` except the cascade assertion): key surrogate matches the DDL; insert + `getKey()` + read-back on all three; **FK round-trip** — `TfStoreObject` → `TfStoreBucket` read back from both sides, an orphan object *rejected* by the live FK, and bucket delete *cascades*; update-isolation; media cast round-trip + update; `delete()` scoped to the natural key.

```
OK (6 tests, 36 assertions)
```
**I proved the test bites, in both directions:** reverting `TfStoreObject` to `$primaryKey='id'` → `test_key_surrogate...` fails. Removing the trait while keeping the surrogate → 2 failures showing the real damage: `[999, 999]` instead of `[999, 20]` (one object's save rewrote the whole account) and delete wiping both objects. Both reverts restored and re-verified.

Whole area: `timeout -k 5 300 vendor/bin/phpunit tests/Store` → **Tests: 564, Assertions: 2364, Skipped: 1 — OK**. Pre-existing `tests/Teleframe/StoreVaultDaemonCoverageTest.php` (the only other suite touching these models) → **OK (14 tests, 55 assertions)**. `pint --test` on the touched paths → `passed`.

## 4. PHPStan
```
 [OK] No errors
```

## 5. Relationships
**None exist.** Not one of the three models defines a single `hasMany`/`belongsTo` — the `(account_id,bucket)` FK is a database constraint only and has never been expressed or exercised as an Eloquent relation. So there was no untested *defined* relationship to cover. The cheap correct coverage was the FK round-trip at the DB level, which the test does (orphan rejected, cascade observed). I did **not** invent `belongsTo`/`hasMany` methods: that is new `src/` surface beyond this goal, and on a composite FK Eloquent's `belongsTo` cannot express the match anyway. Flagged rather than silently added.

## 6. Contradictions with the brief — three, stated plainly
1. **"Nothing today proves they work" is not quite true.** `tests/Teleframe/StoreVaultDaemonCoverageTest.php:311-360` already inserts and reads back through Eloquent on a real sqlite schema. It just never exercised `getKey()`, the update path, or a relationship — which is the part that was actually broken, so the fix and the new test stand.
2. **That existing test's schema contradicts the shipped DDL.** It builds `tf_store_objects` with `primary(['account_id','name'])` and **no `bucket` column at all**, and its insert omits `bucket` (line 97-105). That is a *different table shape* than the migration. So the one existing "proof" proves round-tripping against a table that is not shipped. I did not touch that file (out of lane); my new test uses the real DDL. **This is a latent trap for the next agent** — the old suite would keep passing against a fiction.
3. **The brief's path was wrong** for `TfStoreObject`: it is `src/Teleframe/Store/Index/Models/TfStoreObject.php`, not `src/Teleframe/Store/Models/`. Confirmed as asked; all three live together in `Store/Index/Models/`.

## 7. Scope confirmation
Nothing under `src/Schema/**` was read-for-edit, edited, or staged — `git status --short` shows no Schema entry. **Nothing staged, nothing committed, nothing pushed, no revert/clean of anything.** The only dirty file I did not create is `AGENTS.md`, which was already modified before I started — it belongs to the other agent and I left it untouched. All six paths above are mine and nothing else is dirty.
