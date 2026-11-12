You are a CHILD AGENT at level L2 in the /home/me/Documents/projects/teleframe repo (PHP/Laravel, MTProto mirror library).

YOU OWN EXACTLY ONE THING: repair the file
  tests/Ingest/DeleteUpdateRemovesTheMessageTest.php
You may edit ONLY that one test file. Do NOT edit anything in src/, do NOT edit other tests, do NOT edit migrations, do NOT touch the catalog. Do NOT run git add/commit/push/checkout/stash/reset.

## Context (already measured — verify if cheap)

A forward-only migration landed today:
  src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php
It folded three fabricated scalar child tables — `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`, each holding exactly ONE value column (`channel_id`, `chat_id`, `user_id`) — UP onto the `tf_updates` fact row as columns, and dropped the three tables. `Update` declares each of those fields as a bare `long` (api.tl:395, :318, :320), so the wire nests nothing there. The migration adds `channel_id`, `chat_id`, `user_id` as `bigInteger NOT NULL DEFAULT 0` columns on `tf_updates`, following the house convention already shipped on `tf_channel_participants.date` (`2026_09_14_200031_create_tf_channel_participants_tables.php:77`).

So the production write path `src/Teleframe/Ingest/UpdateIngestor.php` (around line 830) now writes `channel_id` as a COLUMN on `tf_updates`.

## The current failure (verbatim, for reference)

2) …DeleteUpdateRemovesTheMessageTest::test_a_delete_naming_another_peer_leaves_the_message_alone
Illuminate\Database\QueryException: SQLSTATE[HY000]: General error: 1 table tf_updates has no column named channel_id
  (Connection: default, Database: :memory:, SQL: insert into "tf_updates" ("account_id", "seq", "position", "constructor", "channel_id") values (3, 0, 0, updateDeleteChannelMessages, 777))
  at src/Teleframe/Ingest/UpdateIngestor.php:830

(There are 2 such errors in the class, both the same shape.)

## Cause

The class's `MIGRATIONS` constant (near line 69-77) lists the shipped migrations this chain needs — it includes `2026_09_14_200030_create_tf_updates_tables.php` but NOT the fold migration above. So the test's executed schema has a `tf_updates` from BEFORE the fold: no `channel_id` column. The test deliberately executes real shipped migrations rather than transcribing DDL (its own docblock says a test that builds its own tables proves the author's imagination, and this repo has paid for that lesson).

## What to do

1. Read the whole file first.
2. Add `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` to the `MIGRATIONS` constant, in correct apply order (immediately after the migration that creates the `tf_updates` tables). Do NOT hand-build or ALTER any table to add the column — execute the real migration.
3. Verify the class's own `seedEveryChildTable()` / table-discovery helper still works: it DISCOVERS each table's columns from the live schema rather than re-typing them, so removing three tables could change what it seeds. The test asserts `self::assertGreaterThan(30, count($seeded), …)` as a precondition. Check whether that still holds and report the number.
4. Confirm the assertions about the delete side effect (message row gone, tokens gone, child rows gone, the UPDATE'S OWN FACT ROW SURVIVING) are all still true and still strict. Do not weaken any of them — in particular do NOT drop the assertion that `tf_updates` itself survives, which is the whole point of the file.
5. If any assertion referenced the retired `tf_updates_{channel,chat,user}` tables, re-point it at the folded columns and keep it strict (a real value, never a 0 that satisfies a count check).

## Rules
- Never weaken an assertion to get green. If a pin's premise is disproven, replace the fixture with a TRUE one and record why — do not delete the guard.
- Do NOT edit any migration file. Migrations are shipped history.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>`. Use `timeout -k 5 900`.
- Run with: `cd /home/me/Documents/projects/teleframe && timeout -k 5 900 vendor/bin/phpunit tests/Ingest/DeleteUpdateRemovesTheMessageTest.php`
- Do NOT contact Telegram. Do NOT read .env or any credential file. Never print a secret. Never run teleframe:backfill, migrate:fresh, teleframe:daemon, teleframe:regenerate, or any php artisan migrate.

## Return
1. Root cause in one paragraph.
2. Every edit with before/after text, plus the final `MIGRATIONS` constant as it now reads.
3. Verbatim BEFORE (capture by running the class before you edit) and AFTER phpunit summary lines.
4. The value of `count($seeded)` from the precondition assertion, and confirmation the `> 30` bound still holds for the right reason.
5. Anything you could not close honestly, with the reason.

I'll start by reading the test file.

Now let me capture the BEFORE state and read the fold migration.

Now the edit — add the fold migration in apply order, immediately after the one that creates `tf_updates`:

Green. Now the `count($seeded)` value — temporary probe, then revert:

38 child tables, all `tf_messages*`. Reverting the probe:

No assertion referenced the retired tables. One gap worth closing strictly: with the fold now in the chain, nothing proves the folded column carries a **real** value rather than the `NOT NULL DEFAULT 0`.
