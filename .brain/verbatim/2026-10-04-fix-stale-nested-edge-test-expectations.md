You are an IMPLEMENTER for a NARROW fix in /home/me/Documents/projects/teleframe. One test. HEAD is `800a6f0d`, working tree CLEAN.

## The situation

Commit `c3bb84f9` (mine, landed minutes ago) fixed a real silent row-loss defect: two shipped mirror tables declared a column whose NAME the resolver never emits.

- `tf_todo_items_title` declared `$table->text('title')`, but a `FK→TextWithEntities` child decomposes to the UNION'S OWN scalar field — `textWithEntities#751f3146 text:string` — so the resolver emits `text`. The value was skipped as unmodelled AND the empty NOT NULL column then failed. Measured: `tf_todo_items` parent 1 row, `tf_todo_items_title` child 0 rows.
- `tf_saved_star_gifts_message` declared `$table->text('message')`; same mechanism. Parent 2 rows, child 0.

`c3bb84f9` renamed both columns to `text` and added `tests/Laravel/Migrations/TextWithEntitiesChildCarriesItsTextTest.php`.

**That fix made one existing test stale, and it is the suite's only failure:**

```
tests/Ingest/NestedEdgePlacesRealValuesTest.php
  ::test_the_todo_title_child_is_blocked_by_a_migration_column_name_mismatch
  Failed asserting that 1 is identical to 0.
```

Read it. It asserts the child row count is **0** — it pins the DEFECT as the expected state. Now that the DDL is correct the child places **1** row, which is the whole point of the fix.

## Your job — invert the expectation, do NOT weaken the test

This is the plan's standing rule: **an existing test that encodes a defect must have its FIXTURE corrected and its assertion strength kept or raised, never weakened.** A count assertion is also too weak on its own — a count-only assertion passes with a zero row and proves nothing.

So:
- The test should now assert the child **PLACES**, and assert the **`text` VALUE** it carries — not merely that a row exists.
- Its name says "is_blocked_by_a_migration_column_name_mismatch", which is no longer true. Rename it to describe what it now guarantees, and rewrite its docblock to record: what the defect was, the measured before/after (parent 1 / child 0 → parent 1 / child 1), that the resolver was RIGHT and the migration was the outlier, and that this test previously pinned the defect.
- Check whether the SAME test file has a sibling assertion for `tf_saved_star_gifts_message` in the same "blocked by a column name mismatch" shape. If so, it is stale for the same reason — fix it the same way, or say explicitly why it differs.
- Check whether anything ELSE in the suite still asserts the old defect state for these two tables (grep the old column names `tf_todo_items_title` + `title`, and `tf_saved_star_gifts_message` + `message`). Report anything you find.

## Constraints

- **One file plus anything you must correct alongside it.** Do NOT touch `src/**`, `tests/Laravel/Migrations/**`, `tests/Mirror/**`, `tests/Schema/**`, `tests/Store/**`, or `tests/Console/**`. If a defect lives there, REPORT it; do not fix it.
- **Never weaken an assertion.** The new assertion must be STRONGER: a placed row WITH its value beats a count of 0.
- **Comment density with a CORRECT measurement is a REQUIREMENT.** Every number you state must be one you measured. **If you edit a file's header, RE-RESOLVE every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures staleness.
- **No `access_hash` VALUE, session value, or DB password** in fixtures. `access_hash` as a column name is fine.
- Dial ratchet: both pins 34, 34 migration files. You add no migration.
- Zero regex in `src/` — not applicable to a test file, but keep it regex-free anyway.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- Stage explicit paths; NEVER `git add -A`. Commit on top of `800a6f0d` — do not amend.
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.** Operator-only, never automated.

## Tests you must run and report

- `timeout -k 10 400 vendor/bin/phpunit tests/Ingest/NestedEdgePlacesRealValuesTest.php` — must be green
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must be **0 errors** (this is the gate; it is currently 1 failure)
- `timeout -k 10 1800 vendor/bin/phpunit` — the WHOLE suite. **Note: `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` is a KNOWN pre-existing load-sensitive wall-clock flake** (asserts `elapsed < 2.0`, trips at ~2.02s under parallel load, passes standalone). It is NOT yours and NOT a blocker — report it separately if it fires, and do not try to fix it.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/stale-defect-expectation-report.md
Per test: what it asserted, what it asserts now, the measured before/after, the covering command and output, and anything else you found asserting the old defect state.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, what the test asserts now, and any other stale expectations you found. Under 12 lines.

I'll start by reading the target test and understanding the context.

Measurements done. Now the edits.

Now extend the `ingest()` helper to return the ledger buckets:

Two docblock sentences are ambiguous about which line number belongs to which DDL revision. Fixing:

Now the report:

**Status:** DONE — one file changed, tree clean, commit on top of `800a6f0d` (no amend).

**Commit:** `59d45640`

**Tests:** target file `OK (14 tests, 73 assertions)`; gate `tests/Console tests/Ingest tests/Schema` → 654 tests / 20619 assertions / 0 failures (was 1); whole suite exit 0 → 4030 tests / 44532 assertions / 16 skipped; phpstan `[OK] No errors`. Known `StreamSocketReadTimeoutTest` flake did **not** fire.

**What it asserts now:** `test_a_todo_item_title_child_places_its_text_value_off_the_wire` — renamed, and RAISED from 2 assertions to 8. The child **places** and carries `assertSame('buy milk', $child->text)`, the string that exists in no other fixture, plus `account_id`, exact counts for parent and child, and `assertSame([], unmappedClues/fkClues)` via a widened `ingest()` return (it previously discarded the very ledger this defect wrote into). Measured by executing both DDL revisions: **parent 1 / child 0 → parent 1 / child 1**, columns `account_id,id,title` → `account_id,id,text`.

**Other stale expectations found:**
- `tests/Ingest/EveryCataloguedTableIsReachableTest.php:360` cites `200050:160-167` for the `tf_todo_lists` key; `c3bb84f9`'s comment shifted it to **`:181-188`**. `c3bb84f9` fixed this citation in `docs/verbatim-goals.md` and in the new test, but missed this one. **Reported, not fixed** — second file, and its surrounding claim is correct.
- **No sibling `tf_saved_star_gifts_message` assertion exists in the file** (one prose mention only). Left alone deliberately: this file's `MIGRATIONS` omit the stars migration and `TextWithEntitiesChildCarriesItsTextTest` already proves that side; its lone `assertSame(0)` is about a gift with *no* message and is still correct.
- `StarsBusinessMirrorTest`'s `title`/`message` writes target other tables whose DDL still declares those names — not stale. `TfSavedStarGiftMessage.php` has no `@property` block, so it names no wrong column — no defect.
- Discrepancy: `c3bb84f9`'s message says stars parent **2** before; I measured **1**. Child 0 → 1 identical. Documented as measured.

Report at `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/stale-defect-expectation-report.md`.
