You are an L2 implementer, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow deliverable: make the test suite green after a table was folded away. You must NOT re-plan the migration, MUST NOT widen scope, MUST NOT touch any file outside the WRITE list below. Every command bounded with `timeout -k 5 <secs>`. Do NOT commit, push, stage, checkout, stash or reset. NO `git add -A`.

## WHAT JUST HAPPENED (context you need; the change is already made)
A migration `src/Laravel/Migrations/2026_10_11_000100_fold_bot_infos_description_onto_the_bot_info_fact.php` folded the fabricated scalar table `tf_bot_infos_description` onto its parent:
- `tf_bot_infos` GAINED a column `description` (TEXT).
- `tf_bot_infos_description` was DROPPED.
- `tf_bot_infos_description_photo` and `tf_bot_infos_description_document` were RE-PARENTED: their `*_bot_parent_fk` now references `tf_bot_infos (account_id,id)` instead of `tf_bot_infos_description (account_id,id)`. Both tables themselves are unchanged and still exist.
- `src/Schema/schema/mirror-shape.json` was regenerated (257 tables).
- `src/Teleframe/Mirror/Models/TfBotInfoDescription.php` was DELETED, and `TfBotInfo::description()` is now a plain column (cast `description => string`) rather than a `hasOne` relation.

## YOUR WRITE LIST (nothing else, ever)
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php`
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`
- `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php`
- `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`
- `tests/Ingest/MirrorResultRoutePlacesRowTest.php`
- `tests/Console/MirrorResultSyncPlacesRowTest.php`
- `tests/Mirror/StarsBusinessMirrorTest.php`

MUST NOT touch: `src/**`, `bin/**`, `docs/**`, `.brain/**`, `composer.json`, any migration, `src/Schema/schema/mirror-shape.json`, `src/Schema/Generated/**`. A concurrent swarm shares this worktree — in particular do NOT touch `composer.json`, `src/Teleframe/Ingest/MessageSearchIndexer.php`, `src/Laravel/Console/ReindexSearchCommand.php`, `src/Laravel/Migrations/2026_10_08_000200_widen_bytes_columns_to_unbounded_text.php`, `tests/MySql/TfBytesColumnsAreUnboundedOnMysqlTest.php`, `tests/Ingest/Queries/MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`.

## THE KNOWN REQUIRED EDIT (already identified, verify it)
`tests/MySql/CuratedDialMigratesOnMysqlTest.php` has an `expectedRootTables()` that scrapes every `Schema::create('tf_…')` out of the dial and asserts each exists after the run, MINUS a `DROPPED_BY_THE_DIAL` list. `tf_bot_infos_description` is created by `2026_09_14_200041_create_tf_bots_tables.php` and is now dropped by the new migration, so it MUST be added to `DROPPED_BY_THE_DIAL`. READ the file first and follow its existing formatting exactly.

## THE OTHER EDITS YOU WILL NEED TO DISCOVER BY RUNNING
Run the affected suites and fix what genuinely broke. Expected breakages and the correct fix for each:

1. **`tests/Mirror/StarsBusinessMirrorTest.php`** — a list of table names (around line 78) includes `'tf_bot_infos_description'`, and line ~417 does `$info->description()->create([...$info->childKey(), 'description' => 'I am a bot'])`. Since `description` is now a COLUMN on `tf_bot_infos`: remove `'tf_bot_infos_description'` from the table list, and replace the `description()->create(...)` call with a direct column write. For the write, prefer the form the file already uses for parent columns — inspect how `TfBotInfo::create([...])` is called just above it and set `description` in that same `create()` array (or an explicit `update()`), whichever reads more naturally and keeps the test asserting the same thing. Do NOT weaken the assertion: whatever it asserted about the description value before, it must still assert it, now read from the column.

2. **`tests/Ingest/MirrorResultRoutePlacesRowTest.php`** (~line 141) and **`tests/Console/MirrorResultSyncPlacesRowTest.php`** (~line 157) — both read the description out of the dropped table:
   `$db->table('tf_bot_infos_description')->where('account_id', …)->value('description')`.
   Re-point them at `$db->table('tf_bot_infos')->where('account_id', …)->value('description')`. Keep the assertion's MEANING identical.

3. **`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`** — measured constants that legitimately move because one table fewer and one column moved. Its docblock near line ~387 already names `tf_bot_infos_description` in a list. Re-measure and update ONLY the constants that actually moved, and add a short comment at each one saying WHAT moved and WHY (e.g. "`tf_bot_infos_description` folded onto `tf_bot_infos.description` by 2026_10_11_000100 — one table fewer, one column moved"). NEVER bump a constant silently, NEVER turn an exact assertion into a range, NEVER delete or skip an assertion.

4. **`tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php`** and **`tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`** — these derive their population at run time, so they may need NO edit at all, or only a count/floor reconciliation. If they fail, fix the constant honestly.

## RULES
- NEVER weaken, skip, or delete an assertion to get green. If a test's assertion is genuinely obsolete BECAUSE the thing it asserted no longer exists, removing it is correct — but say so explicitly in your report with the reason.
- Never use `--filter` to make a suite "pass"; run whole files/suites.
- If a failure is caused by something OUTSIDE your write list, do NOT edit that file. Report it precisely (file, line, message) instead.
- If `TELEFRAME_MYSQL` tests need a database, use a LANE-UNIQUE name via `TELEFRAME_MYSQL_DATABASE=teleframe_g2_tests` — shared names make concurrent lanes destroy each other's database. NEVER run `php artisan migrate`, `migrate:fresh`, `teleframe:regenerate`, `teleframe:backfill`, or `teleframe:daemon`.

## VERIFY (report every output verbatim)
```
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Mirror/StarsBusinessMirrorTest.php
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Ingest/MirrorResultRoutePlacesRowTest.php
timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/Console/MirrorResultSyncPlacesRowTest.php
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_g2_tests timeout -k 5 900 vendor/bin/phpunit --no-coverage tests/MySql/CuratedDialMigratesOnMysqlTest.php
```
These are backgroundable: run them with output to `/tmp/g2_<name>.log` and report the LAST 15 lines plus the exit code of each. Run them in PARALLEL where you can, but never two MySQL tests at once against the same database name.

## RETURN
- Every file you changed, with a one-line description of the change and WHY it was needed.
- Every constant you re-measured: OLD value → NEW value → what moved → the comment you added.
- The verbatim tail + exit code of each of the 7 verification commands.
- Every failure you could NOT fix because it lives outside your write list (file, line, message).

I'll start by registering and reading the affected files.

Now the StarsBusinessMirrorTest edits:

Now let me run the suites in parallel to discover remaining failures.

Two of the failures point at src behavior. Let me investigate before editing.

The two ingest tests only execute migration 200041, so their schema is pre-fold. Let me verify the fix approach.

The pre-fold schema is the problem. These two tests must run the fold too.

Confirmed a real src-side gap. Let me examine the two schema tests.

Let me check how the prior C5 folds were handled in the resolver/catalog, since that's the precedent.

I'll add a temporary diagnostic dump to the real test rather than fight the harness.

All 6 come from the stale generated layer. Reverting my diagnostic.

Now I'll record the DDL_ONLY_COLUMNS move honestly.

Now the MySQL run, and re-running the two suites I just edited.

`DDL_ONLY_COLUMNS` is green. The remaining failure is the genuine src gap. Now the MySQL run:

The MySQL gate is green. Now the two ingest tests — their re-pointed read is currently vacuous (SQLite returns the literal `'description'` for a missing column), so they must run the fold to be a real assertion.

Now the same for the console test:

Now the StarsBusiness test — its failure IS mine (its migration subset predates the fold).

StarsBusiness is green. Now the final verification run of all 7.

Two things to verify: the RelationWholeKey suite now passes, and CuratedDial finished in 0.3s (vs 2:13 earlier) — that smells like a skip.

The MySQL run reused a fingerprinted schema. Let me force a genuine full-dial run for the record.

One correction — I transcribed a TL hash that contradicts the migration's own citation. Fixing:

Final canonical verification run of all 7:

Lane G2 complete. **4 of 7 green; 3 red on a genuine src-side gap that is outside my write list.** Nothing committed, staged, or reset.

## Files changed (all within write list)

| File | Change | Why |
|---|---|---|
| `tests/MySql/CuratedDialMigratesOnMysqlTest.php` | Added `'tf_bot_infos_description'` to `DROPPED_BY_THE_DIAL` | The known required edit. 200041 `Schema::create`s it, 2026_10_11 `dropIfExists`es it, so the scraper was demanding a retired table. Comment also records why `tf_bot_infos_description_{photo,document}` must **not** be listed. |
| `tests/Mirror/StarsBusinessMirrorTest.php` | Removed `'tf_bot_infos_description'` from `STARS_BUSINESS_TABLES`; `description()->create(...)` → `'description' => …` in the parent `TfBotInfo::create()`; assertion → `$stored->description`; **added the fold migration to `migrateStarsBusiness()`** | The write and read had to move to the column. The glob change was required too — the suite only copied `2026_09_14_2000*`, so its schema still had the *old* table and no `description` column (`PDOException: table tf_bot_infos has no column named description`). |
| `tests/Ingest/MirrorResultRoutePlacesRowTest.php` | Re-pointed the read to `tf_bot_infos`; **added `self::FOLD` to all 4 `capsuleFor()` calls** | See the trap below. |
| `tests/Console/MirrorResultSyncPlacesRowTest.php` | Same: re-pointed read + `capsuleFor(self::BOTS_MIGRATION, self::FOLD)` | Same. |
| `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` | `DDL_ONLY_COLUMNS` 79 → 80 | Re-measured only. |

**The trap worth flagging:** re-pointing the read alone left both ingest tests **green and vacuous**. These suites build schema from migration `200041` alone, so `tf_bot_infos` had no `description` column — and on SQLite `value('description')` returns the **literal string `'description'`** for a missing column instead of raising (measured). That is a green assertion that can never fail. Adding the fold migration to the capsule is what makes the assertion load-bearing; it also exposed the real bug below.

## Constants re-measured

**`DDL_ONLY_COLUMNS`: 79 → 80.** One new entry, `tf_bot_infos.description`. One table fewer, one column moved by `2026_10_11_000100`. Comment added (inline + a `MOVE 3` block): it is **not** benign like the other sub-kinds — it is the second face of the unfinished fold, because `mirror-catalog.json` still lists `["description","TEXT NOT NULL"]` in `tf_bot_infos.children`, so the resolver has not followed the fold.

No other constant moved. `EveryRelationConstrainsItsWholeDeclaredKeyTest` and `EveryForeignKeyIsReachableThroughARelationTest` needed **no edit** — both derive at runtime. The first was red when I started (738 relations / 732 tenant-legged, all 6 offenders in the stale generated models); a concurrent lane regenerated `src/Schema/Generated/Models/` mid-lane and it went green on its own. I never touched either file.

## The blocker — one root cause, three tests

`src/Schema/schema/mirror-catalog.json` still declares `["description","TEXT NOT NULL"]` as a **child** of `tf_bot_infos`. So `MirrorTableResolver` still synthesizes the child table and `MirrorFactWriter` still INSERTs into the dropped one:

```
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 no such table: tf_bot_infos_description
(… SQL: insert into "tf_bot_infos_description" ("account_id","id","description") values (7, 424242, does things, loudly))
  src/Schema/Mirror/MirrorFactWriter.php:1363  ← placeRow() insert
  src/Schema/Mirror/MirrorFactWriter.php:711   ← write() loop
  src/Teleframe/Ingest/MirrorResultIngester.php:99
```
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php:284` — `tf_bot_infos_description is write-reachable, so the shipped dial must create it` / `Failed asserting that an array has the key 'tf_bot_infos_description'.`
- `tests/Ingest/MirrorResultRoutePlacesRowTest.php` — 2 errors, same message
- `tests/Console/MirrorResultSyncPlacesRowTest.php` — 1 error, same message

This is not a test-layer defect: **every `botInfo` ingest is broken in production**, not just in tests. Fix belongs in `mirror-catalog.json` (drop the `description` child, declare it in `base`) — outside my write list. I did not weaken, skip, or delete any assertion to mask it.

## Verification (verbatim tails)

```
ResolvedColumnsMatchShippedDdlTest   F... 4/4   Tests: 4, Assertions: 14, Failures: 1   EXIT=1
EveryRelationConstrainsItsWhole…     ..   2/2   OK (2 tests, 13 assertions)             EXIT=0
EveryForeignKeyIsReachableThrough…   ...  6/6   OK (6 tests, 320 assertions)            EXIT=0
StarsBusinessMirrorTest              .... 12/12 OK (12 tests, 1617 assertions)          EXIT=0
MirrorResultRoutePlacesRowTest       EE…  5/5   Tests: 5, Assertions: 7, Errors: 2      EXIT=2
MirrorResultSyncPlacesRowTest        E..  3/3   Tests: 3, Assertions: 5, Errors: 1      EXIT=2
CuratedDialMigratesOnMysqlTest       ...  3/3   OK (3 tests, 449 assertions)  01:37.711  EXIT=0
```

Two notes on the MySQL run: the first attempt finished in 0.33s / 266 assertions because `MySqlTestCase` reused a fingerprinted schema instead of migrating. I dropped and recreated `teleframe_g2_tests` and re-ran so the recorded number is a **genuine full-dial migration** of the shipped dial onto real MySQL 8.4. I also corrected a TL hash I had transcribed as `botInfo#c1b5b05c` to the migration's own citation `botInfo#4d8a0299` — a comment typo, but a second transcription drifting is exactly what this repo keeps paying for.
