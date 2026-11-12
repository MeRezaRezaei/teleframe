You are an IMPLEMENTER for a NARROW follow-up fix to Task 2.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. HEAD is 14657451, working tree CLEAN.

Read the implementer's report for context:
/home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md

## The problem, exactly

Task 2.1 made `MirrorTableResolver::deriveKeyColumns()` STOP FABRICATING a key. Its rule5 used to invent a `{$singular}_id` column when no identity could be discovered — a column no Telegram payload can ever fill, which is how rows get silently dropped. Rule 5 now THROWS instead, which is the mandated behavioural change.

One existing test still asserts the OLD fabrication and is now RED:
`tests/Ingest/MirrorDerivedKeyPlacesRowTest::test_bot_info_row_places_under_its_derived_key`
It builds a pre-fix catalog and asserts the fabrication (something like `keying column 'bot_info_id' missing`).

That test ENCODES THE DEFECT this task was ordered to remove. It must not be deleted, skipped, or weakened.

## Your scope — this ONE file, plus its report addendum

`tests/Ingest/MirrorDerivedKeyPlacesRowTest.php` only. Nothing else. Do NOT touch `src/**`, `tests/Schema/**`, `tests/Store/**`, or the catalog JSON.

## What to do

Correct the test so it pins the NEW, correct contract: for a catalog entry with no discoverable identity and no `key`/`scoped_by`/`keyFrom` declaration, the resolver now throws a loud, actionable error instead of fabricating a column. Assert on the THROW — the exception type and, importantly, that the message names the table, the constructor, and the field that carries the scope, because the plan requires an error an engineer can act on without reading the resolver.

Keep the assertion strength INCREASED, not traded away. The old test asserted a fabricated column name appeared; the new one must assert the loud failure AND that no row was placed under a fabricated key. If the old test also asserted that a row landed somewhere, preserve an equivalent guarantee in the new form.

State in the test's docblock WHY the expectation changed, with the measurement: the fabricated `{singular}_id` column could never be filled by a payload, so every row routed to it was silently lost; fabricating is how rows get dropped, so the resolver now refuses. Follow the file's existing comment style — this codebase documents its reasoning densely and that is a requirement, not padding.

If the test legitimately needs a different fixture shape now, that is expected: the pre-fix catalog it builds no longer represents a supported state.

## Verify the fix

- `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorDerivedKeyPlacesRowTest.php` — must be green
- `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` — this is the gate. Baseline before your change is 607 tests / 20112 assertions with EXACTLY 1 error (the one you are fixing). Your change must take it to fully green with no new failures.
- `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`

## Constraints

- Every command carries `timeout -k 5 <secs> <cmd>` — seconds IMMEDIATELY after the flags, e.g. `timeout -k 10 900 vendor/bin/phpunit ...`. Wrong order makes timeout eat the flag (exit 125).
- Never delete or skip a test to get green. Never weaken an assertion. If you believe the test SHOULD keep asserting a placed row, say so in your report and explain — do not silently drop the guarantee.
- Never print a session value, `access_hash`, or DB password anywhere.
- Dial ratchet: both pins are 34 with 34 migration files. You add no migration; both must stay 34.
- Stage explicit paths; NEVER `git add -A`. Commit as a NEW commit on top of `14657451` — do not amend.
- Do NOT touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:regenerate`.

APPEND a short "Baseline-red fix" section to the SAME report file, naming what the old test asserted, what it asserts now, and the commands with their output.

YOU MUST NOT DISPATCH ANY SUBAGENT. RETURN ONLY: status, commit sha, one-line test summary. Under 12 lines.

I'll start by reading the report and the test file.

Now I have what I need. Let me write the corrected test.

Now the helper:

A hook stripped the then-unused import. Re-adding it now that it is used:

Green (10 → 23 assertions). Now the gate:

Ratchet holds (both pins 34, 34 migration files, none added). Now the report addendum:

Report is gitignored (as expected). Committing the test file explicitly:

**Status: DONE — green.**

**Commit:** `1876cdbd` (new commit on `14657451`, not an amend; one file, +126/−10)

**Tests:** `MirrorDerivedKeyPlacesRowTest` OK (4 tests, 23 assertions, was 10); gate `tests/Console tests/Ingest tests/Schema` = 607 tests / 20125 assertions / **0 errors** (was 607 / 20112 / 1 error; the 1 skip is pre-existing); phpstan no errors; both dial pins 34 with 34 migrations.

- Old assertion (pinned the fabricated `bot_info_id` clue) replaced by: `MirrorSchemaException` thrown through the real write path via a new `loudFailureOn()` helper that `self::fail()`s if no throw — so a resolver that fabricates again goes red, not green; message asserted to name table, constructor `BotInfo` (case-sensitive, so `tf_bot_infos` can't satisfy it), the invented column, and `"key"`/`keyFrom`/`scoped_by`.
- Strength **increased**: the old "no row placed" guarantee kept verbatim on the shipped schema, plus landed-row and child-keyed-by-derived-value halves untouched and green. Sibling `savedStarGift` test untouched — non-empty `base` is rule 4, still legitimately clueing.
- Report §11 appended to the same file (gitignored, as `.superpowers/` is).
