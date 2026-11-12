SHALLOW TASK, ~5 minutes. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel). You own EXACTLY ONE file: `tests/Ingest/IngestQueryCoverageTest.php`. Touch no other file except the ONE src query class you are told to fix at the end.

## Goal
Stop this test from hand-building its own schema. It currently transcribes the DDL of `tf_users`, `tf_users_username`, `tf_users_phone`, `tf_dialogs`, `tf_dialogs_folder_id` at lines ~146-181 inside `withMirrorTables()`. Replace that transcription with an EXECUTION of the real shipped migrations.

## The pattern to use (already generalised, read it first)
`tests/Store/ShippedStoreSchema.php` — I just added a general method:
`ShippedStoreSchema::capsuleFor(string ...$absoluteMigrationPaths): Capsule`
It boots an in-memory sqlite Capsule, binds a container whose `db.schema` is that connection, `require`s each migration file, calls `->up()`, and returns the capsule. It transcribes NOTHING.
Pair it with `ShippedStoreSchema::restoreFacadeApplication($previousContainer)` in a `finally`, capturing `Container::getInstance()` before — this suite extends Orchestra Testbench which owns the real facade application. See `tests/Teleframe/StoreVaultDaemonCoverageTest.php` around line 263 for the exact capture/restore idiom.

The two migration files to execute, in this order:
- `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php`
- `src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`

## The real bug this will expose (I already found it — confirm it, do not take it on faith)
`src/Teleframe/Ingest/Queries/DialogQuery.php:37` orders by `top_message_id`. The shipped `tf_dialogs` column is `top_message` (`2026_09_14_200004` line 56). There is no `top_message_id` column. So `ordered()` is a guaranteed SQL error in production, green only because the test invented the column. The other test methods insert `top_message_id` too — rename those to `top_message`.

Also note: shipped `tf_users` has 31 boolean columns (shipped only keeps 3) and BOTH `tf_users` and `tf_dialogs` have a `text('constructor')` column that is NOT NULL with NO default — so your INSERTs must supply `constructor`.

## Rules
- `declare(strict_types=1);` already present; keep the class `final`, one class per file.
- NEVER edit a migration or anything under `src/Schema/**`. The shipped DDL is the TRUTH.
- The ONE src file you may fix is `src/Teleframe/Ingest/Queries/DialogQuery.php` — change `top_message_id` to `top_message` and fix its docblock. That is in scope (the query is the thing being proven). Touch nothing else in `src/`.
- Do NOT commit, do NOT push, do NOT `git add`. Another agent is editing `src/Schema/Mirror/*` concurrently — leave it alone.
- Every shell command wrapped `timeout -k 5 <secs> <cmd>`.
- Zero regex: no `preg_*` in the test file. No comments explaining the fix at length — keep existing docblocks accurate but do not write essays.

## Verify (bounded)
`timeout -k 5 200 vendor/bin/phpunit tests/Ingest/IngestQueryCoverageTest.php 2>&1 | tail -30`
It MUST still be green after the refactor — the whole point is the real DDL now backs the assertions. If it is NOT green, the failure is the deliverable: paste it verbatim and work out what it exposes. Do not weaken an assertion to force green; if an assertion genuinely encoded the invented column name (`top_message_id` inserts), rename it to the shipped column.

## Report back, tight
1. Verbatim output of the test run after your change.
2. Whether `DialogQuery.php` needed the `top_message_id` → `top_message` fix, and the exact diff of it.
3. Any OTHER drift you found between the hand-built shape and the shipped shape, with file:line.
4. Confirmation you committed/pushed nothing and edited no migration.

I'll start by reading the relevant files.

Now the refactor:

Now the imports, constants, and the `constructor` / `top_message` column supplies:

Now the dialog inserts (`top_message_id` → `top_message`, plus `constructor`):

Now run the test to confirm the bug before fixing `DialogQuery`:

Bug confirmed — and it's worse than a SQL error: sqlite silently treats the unknown `top_message_id` in `ORDER BY` as a constant, so the ordering degraded to row order with no error. Fixing:

Done. Green after the refactor, with the real bug fixed.

## 1. Test run (verbatim, after the fix)

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

.........                                                           9 / 9 (100%)

Time: 00:00.154, Memory: 53.00 MB

OK (9 tests, 17 assertions)
```

## 2. `DialogQuery.php` — yes, the fix was needed, and the failure is *worse* than you predicted

Running the real DDL first (before touching `DialogQuery`) produced:

```
1) ...::test_dialog_query_ordering_pins_first_then_top_message_desc
Failed asserting that two arrays are identical.
    0 => 2,
-   1 => 3,
-   2 => 1,
+   1 => 1,
+   2 => 3,
```

No SQL exception. **sqlite resolves an unknown column in `ORDER BY` as a constant**, so `orderByDesc('top_message_id')` didn't error — it silently degraded to row order. So this was not a "guaranteed SQL error in production"; it was a silent wrong-ordering bug, which is a worse failure mode (a loud error gets noticed). Same shape would apply on Postgres, which *does* raise on an unknown ORDER BY column — so the shipped table would have hard-failed there. Exact diff above: `top_message_id` → `top_message`, docblock corrected to record the silent-degradation behaviour.

## 3. Other drift found between the hand-built shape and the shipped shape

- **`constructor` NOT NULL, no default, on both parents** — `2026_09_14_200001:66` (`tf_users`) and `2026_09_14_200004:55` (`tf_dialogs`). Every INSERT in the test now supplies it. The hand-built tables omitted it entirely.
- **`id` / `peer_id` are `bigInteger`, not `unsignedBigInteger`** — `200001:65`, `200004:54`. Signed by design (the migration's docblock says chat/channel ids may be negative). The hand-built tables restricted the sign, so the test would have rejected a legitimate negative peer id.
- **`tf_users` boolean count**: hand-built 3, shipped 31 (`200001:67-96`). Fixed column set now comes from the migration, so no test can drift again.
- **`tf_dialogs` had 7 counters shipped** (`read_inbox_max_id` … `unread_unmuted_messages_count`, `200004:57-66`) vs 1 in the hand-built table — all defaulting to 0, so no INSERT change needed.
- Unused import `Blueprint` removed; added `Container` and `ShippedStoreSchema`. `capsuleFor()` is called with two migration paths via new `MIGRATION_USERS` / `MIGRATION_DIALOGS` class constants, wrapped in `try/finally` with `restoreFacadeApplication()` — Testbench's real facade application is preserved.

## 4. Hygiene

Committed nothing, pushed nothing, ran no `git add`. Edited exactly two files: `tests/Ingest/IngestQueryCoverageTest.php` and `src/Teleframe/Ingest/Queries/DialogQuery.php`. No migration and nothing under `src/Schema/**` touched — `git status` shows those dirty entries (`AGENTS.md`, `tests/Control/DaemonAutoRegistrationTest.php`, `tests/Store/*`) are other agents' pre-existing work, which I left alone. No `preg_*` in the test.
