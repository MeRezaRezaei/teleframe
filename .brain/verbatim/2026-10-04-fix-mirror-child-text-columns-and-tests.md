You are IMPLEMENTER **Lane B** for a defect fix in /home/me/Documents/projects/teleframe. Work only in your own files (see SCOPE).

## THE DEFECTS — two silent row-loss bugs, found and measured during Task 3.1

Two shipped mirror tables declare a column whose NAME the resolver never emits. The writer's own clue is the proof, reproduced verbatim by Task 3.1:

```
tf_todo_items_title: column 'text' is not in the shipped DDL — field not modelled, skipped
NOT NULL constraint failed: tf_todo_items_title.title
```

and, identically:

```
tf_saved_star_gifts_message: column 'text' is not in the shipped DDL — field not modelled, skipped
NOT NULL constraint failed: ...
```

**Mechanism, measured.** A `TextWithEntities` field decomposes to a `text` column. Two migrations declare the column under a different name, so the value is skipped AND the NOT NULL column then fails:
- `src/Laravel/Migrations/2026_09_14_200050_create_tf_message_entities_tables.php:148-152` — `tf_todo_items_title` declares `$table->text('title')`; the resolver emits `text`. **Parent 1 row, child 0 rows.**
- `src/Laravel/Migrations/2026_09_14_200040_*.php:389-393` — `tf_saved_star_gifts_message` declares `$table->text('message')`. **Parent 2 rows, child 0 rows.**

**The control that proves the resolver is RIGHT and these two are the outliers:** `src/Laravel/Migrations/2026_09_29_000100_*.php:188` — `tf_dialog_filters_title` declares `$table->text('text')` and resolves correctly. So do not "fix" the resolver; fix these two column names.

Caveat you must respect: the `tf_dialog_filters_title` control is **DDL-level evidence, not behavioural** — a bare-string `title` fixture decomposes with no `text` column at all, so nothing yet shows a `TextWithEntities` child placing a `text` value into that table. By contrast the `tf_todo_items` control in Task 3.1's `NestedEdgePlacesRealValuesTest.php:720-721` IS behavioural (`textWithEntities` + `'text' => 'buy milk'`) and does hold. Write your own behavioural test.

## THE FIX

Rename the declared column to what the resolver emits, in both migrations. Then decide and record: does anything else read or write those columns by the old name? Check models, queries, and tests. A rename that leaves a reader pointing at `title`/`message` moves the defect rather than removing it.

Consider also whether the column should keep a DEFAULT. `tf_dialog_filters_title` uses `->default(DB::raw("('')"))` — check whether these two need one, and say why.

## SCOPE — these paths are YOURS

- `src/Laravel/Migrations/2026_09_14_200050_create_tf_message_entities_tables.php`
- `src/Laravel/Migrations/2026_09_14_200040_*.php` (the saved-star-gifts migration)
- the corresponding model files and any query/test that names those columns
- a new test proving the fix, yours alone

**DO NOT TOUCH** `src/Schema/**`, `src/Teleframe/Ingest/**`, `src/Teleframe/Mirror/**`, or `tests/Ingest/**`, `tests/Schema/**`, `tests/Mirror/**`, `tests/Store/**`, `tests/Console/**` — another agent is writing tests concurrently. If a defect lives there, REPORT it; do not fix it.

If you commit, stage explicit paths and use `git commit -- <paths>` (path-limited): another agent shares this git index and an unrestricted commit would sweep its staged files into yours. NEVER `git add -A`.

## MEASURED state

HEAD `e344f134`, tree CLEAN. `tests/Console tests/Ingest tests/Schema` = 654 tests / 20613 assertions / 0 errors. phpstan level 5 clean. One pre-existing load-sensitive wall-clock flake at `tests/Core/MTProto/Transport/StreamSocketReadTimeoutTest.php:148` — not yours.

## Dial ratchet — READ CAREFULLY

You are editing EXISTING migration files, not adding any, so the count stays 34. But there is a second pin and it is easy to get wrong: `tests/Schema/ShipDialGoldenTest.php` also asserts a **ship-set membership list** (`APP_OWNED_MIGRATIONS`) plus assertions about the migration files' content. Renaming a column inside a migration may trip a content assertion. Verify BOTH pins after your change:
- `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php`
- `assertLessThanOrEqual` and the ship-set/content assertions in `tests/Schema/ShipDialGoldenTest.php`
Report what you had to adjust and why. Never delete a pin to make a count pass.

## Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Laravel/Migrations/**` is allow-listed, but you should not need regex.
- **TDD, RED first.** Prove the child row is 0 before the fix and 1 (with the right VALUE) after. Assert the VALUE, not a count — a count-only assertion passes with a zero row.
- **Never weaken an assertion.** If a test names the old column, that test encodes the defect: correct the FIXTURE and say why in its docblock; keep the assertion strength.
- **Comment density with a CORRECT measurement is a REQUIREMENT.** If you edit a migration's header, **RE-RESOLVE every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures the staleness you were dispatched to remove.
- **No `access_hash` VALUE, session value, or DB password** in any fixture.
- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags. Wrong order makes timeout eat the flag (exit 125).
- **Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.** Operator-only, never automated.

## Tests you must run and report

- your new behavioural test — RED before, GREEN after, both outputs
- `timeout -k 10 400 vendor/bin/phpunit tests/Schema/ShipDialGoldenTest.php tests/Schema/MySqlDialPortabilityTest.php`
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — must stay 0 errors
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
- `timeout -k 5 120 php bin/standalone-smoke.php`
- `timeout -k 5 120 php bin/scan-credentials.php`

WRITE YOUR FULL REPORT to:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/defect-child-text-column-report.md
Per defect: the RED evidence, the rename, every other site that referenced the old column and what you did about it, the DEFAULT decision with its reason, both pins' before/after, and the commands with outputs.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary, both defects fixed yes/no, anything else that referenced the old column names, and any defects found outside your scope (reported, not fixed). Under 15 lines.

I'll start by examining the two migrations and understanding the defect.

The exact filename differs. Let me locate the real files.

Both tables are in one file. Let me read the relevant sections.

Now let me look at the existing evidence test and the resolver.

Now let me inspect the catalog entries and find how `tf_saved_star_gifts` is reached.

Now I'll write the RED test.

Now the RED run:

Defect 2 is RED. Defect 1 needs the media tables migration (the walker also collects the `tf_message_medias` fact).

Both RED with parents placing. Let me capture the exact ledger clues as evidence.

RED evidence captured — byte-identical to the reported strings. Removing the debug lines and applying the fix.

Now the fix — rename both columns to `text`:

Now the DEFAULT question. Let me check why `tf_dialog_filters_title` needs one.

`dialogFilterDefault#363293ae` is an EMPTY ctor — that's why its table needs a default. Now let me measure whether my two tables ever materialize a child row with no value.

Adding the third test that pins the DEFAULT decision — the absent-flag case:

GREEN — 3 tests, 19 assertions. Now the stale reader: the model's `@property`.

Now let me re-resolve every `file:line` citation pointing into the two edited migrations, since my edits shifted lines.

Now the required suites. Let me run the pins and the big suite.

Both pins green unchanged. Now the big suite:

Exactly the predicted collision: the test that *pinned* the defect, in the path I must not touch. Running the remaining gates:

All gates green. Now re-resolving the citations my line-shifts made stale.

A reader broke — let me see it.

A writer in `tests/Mirror` names the old column — exactly the "rename moves the defect" trap. Let me pin it precisely.

No `src/` reader names the old columns. Writing the report.
