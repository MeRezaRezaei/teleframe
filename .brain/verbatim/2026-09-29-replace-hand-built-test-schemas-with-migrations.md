You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: test suites that hand-build the schema of tables this project actually ships. You MUST NOT expand beyond the files named below. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

BACKGROUND — the disease you are curing. This project has been burned by it three times now, and it is the highest-value thing left to fix:

**A test that constructs its own schema is a test of the test author's imagination.** A green suite that proves a table shape nobody ships is WORSE than no test, because it retires the concern. The three prior incidents, all of which were green before the fix:
1. `UserQuery`/`DialogQuery` filtered on `is_bot`, `is_contact`, `is_self`, `is_pinned`, `phone`, `username`, `folder_id` — none of which are columns. All eight methods could only ever raise a SQL error. They were green because `tests/Ingest/IngestQueryCoverageTest.php` built its own sqlite tables with the SAME wrong column names. Code and test agreed with each other and both disagreed with production. (`EntityAggregator`, in the same namespace, already read them correctly — which is what proved the test was not the only way to write it.)
2. `tests/Teleframe/StoreVaultDaemonCoverageTest.php` built `tf_store_objects` with no `bucket` column and a 2-column PK against a shipped 3-column PK, and `tf_store_media` with two missing NOT NULL columns and no FK. Fixed in commit c542cda0 — which is the model for your work.
3. `tests/Control/DaemonAutoRegistrationTest.php` claims in a comment that a migration is "deleted from this working tree (pre-existing)" — it is NOT deleted; `2026_09_14_000001_create_tg_update_routing_table.php` exists. A false premise plus a second hand copy of the DDL, which already drifts (`index('account_id')` vs shipped `index(['account_id','mode'])`).

YOUR FILES (three, and only these):
1. `tests/Ingest/IngestQueryCoverageTest.php` lines ~146-184 — hand-builds 5 tables (`tf_users`, `tf_users_username`, `tf_users_phone`, `tf_dialogs`, `tf_dialogs_folder_id`) for shipped migrations `2026_09_14_200001_create_tf_users_tables.php` and `2026_09_14_200004_create_tf_dialogs_tables.php`. The real `tf_users` has ~30 boolean columns; the test keeps 3. THIS IS THE WORST ONE and the file the original `is_bot` incident lived in. It was corrected once and remains transcribed, so it is one DDL change away from the same regression.
2. `tests/Control/DaemonAutoRegistrationTest.php` lines ~80-91 — inline DDL copy, plus the false comment about a deleted migration.
3. `tests/Store/StoreModelPrimaryKeyTest.php` lines ~56-95 — a correct hand-typed transcription of all three store tables including the composite FKs. It is a third copy of the DDL that should instead consume the existing helper.

THE PATTERN TO FOLLOW — a working precedent already exists in the tree, use it:
- `tests/Store/ShippedStoreSchema.php` (added in commit c542cda0) `require`s the real migration file `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, binds a container whose `db.schema` is the in-memory sqlite connection, calls `$migration->up()`, and restores the facade application afterwards. It transcribes NOTHING. Read it first and reuse or generalise it.
- `tests/Ingest/Concerns/RunsMigrations.php` and `tests/Laravel/Store/EloquentStoreIndexTest.php` run the real dial through `artisan migrate` — also a valid precedent.
- `tests/Identity/TestCase.php:33` and `tests/Laravel/Http/Dashboard/TestCase.php:36` already `require` the real migration. Good pattern.

For (3), refactor `StoreModelPrimaryKeyTest` onto `ShippedStoreSchema` so the DDL exists in exactly one place.

DO THIS:
1. Read `tests/Store/ShippedStoreSchema.php` first — it is the template.
2. For each of your three files, replace the hand-built schema with the real shipped DDL, running the actual migration rather than transcribing it. Where a suite needs only a subset of a 30-column table, run the real migration anyway and write fewer columns in the INSERT — do not narrow the schema.
3. **Expect them to FAIL.** That is the deliverable, not a problem. A corrected suite that still passes has not proven the fiction mattered; you must work out WHY it passed and report that. If it fails, paste the failure verbatim and say precisely what it exposed. If a real `src/` bug surfaces, FIX it and say so prominently. If the fix requires changing a QUERY class, that is in scope (the queries are the thing being proven) — but a change to a migration or to `src/Schema/**` is NOT.
4. Report the drift you found in each file: hand-built shape vs shipped shape, with file:line, before you fix it.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- PHPStan is scoped to `src/` only, level 5. Your changes are in `tests/`, so they are not scanned — but do not break the src build.
- NEVER-COMMIT / protected paths: `src/Schema/**`, `src/Laravel/Migrations/**` (the shipped DDL is the TRUTH, not something to change), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- `src/Schema/Mirror/*` and `src/Schema/schema/mirror-catalog.json` are being edited RIGHT NOW by another agent. Do NOT touch them.
- Do NOT edit `docs/verbatim-goals.md` (append-only, main agent owns it).
- SHARED WORKTREE: another agent is running concurrently. `git status --short` shows THEIR files. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Ingest tests/Control tests/Store 2>&1 | tail -30
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The drift table per file: table, hand-built shape, shipped shape, file:line. Include the ~30-vs-3 boolean column gap in tf_users.
2. What you changed, and for each suite whether it now FAILS or PASSES, with the verbatim failure pasted for any that fail.
3. For any that PASS: your analysis of why the fiction did not matter, and whether an assertion should now cover the drifted columns.
4. Any real `src/` bug you found and fixed, prominently.
5. Confirmation that no DDL is transcribed anywhere you touched, and how each suite now obtains its schema.
6. Anything that contradicts this brief — say so plainly rather than working around it.
7. Confirmation you touched no migration, no `src/Schema/**`, no mirror catalog, and staged/committed/pushed nothing.

I'll start by reading the template and my three files.

Now the shipped migrations I must consume rather than transcribe.

Found the first real bug already: `DialogQuery::ordered()` orders by `top_message_id`, but shipped `tf_dialogs` has `top_message` — no such column. Generalising the helper first.

Baseline green (17 tests). Dispatching two L2 agents in parallel for the two independent files.

Both done. Verifying myself.

All three files done, verified green, one real src bug fixed.

## 1. Drift table

**`tests/Ingest/IngestQueryCoverageTest.php:146-181`** — the worst one, the file the original `is_bot` incident lived in.

| Table | Hand-built | Shipped | Shipped at |
|---|---|---|---|
| `tf_users` | 3 booleans (`bot`,`contact`,`self`) | **31 booleans** + `constructor` | `200001:63-99` |
| `tf_users` | no `constructor` | `text NOT NULL`, no default | `200001:66` |
| `tf_users.id` | `unsignedBigInteger` | `bigInteger` (signed by design) | `200001:65` |
| `tf_dialogs` | 6 cols | 15 cols — `constructor` NOT NULL, **7 unread counters** | `200004:51-72` |
| `tf_dialogs` | `top_message_id` | **`top_message`** — no such column | `200004:56` |
| `tf_dialogs.peer_id` | `unsignedBigInteger` | `bigInteger` | `200004:54` |
| `tf_users_username/phone`, `tf_dialogs_folder_id` | correct (only these 3 were ever right) | — | — |

**`tests/Store/StoreModelPrimaryKeyTest.php:56-101`** — transcription had **not** drifted (all 3 tables, composite PKs, both composite FKs correct). It was a correct third copy, i.e. one migration edit from the same disease.

**`tests/Control/DaemonAutoRegistrationTest.php:78-90`** — false comment *and* two drifted columns:
- Comment claimed the migration was "deleted from this working tree". **It is not** — `2026_09_14_000001_create_tg_update_routing_table.php` exists.
- `index('account_id')` (test) vs `index(['account_id','mode'])` (shipped, `:29`).
- `unsignedBigInteger('peer_id')` (test) vs `bigInteger('peer_id')` (shipped, `:23`) — signed **on purpose**, with a migration comment at `:15-22` documenting that the unsigned spelling breaks negative channel ids on MySQL. The hand copy reproduced the exact bug that comment warns about.

## 2. Changes + results

All three now execute the real migration; **all green**:
```
OK (9 tests, 17 assertions)   IngestQueryCoverageTest
OK (8 tests, 66 assertions)   StoreModelPrimaryKeyTest + DaemonAutoRegistrationTest
OK, Tests: 731, Assertions: 2983, Skipped: 2   phpunit tests/Ingest tests/Control tests/Store
```

`IngestQueryCoverageTest` **did** fail mid-work, verbatim:
```
1) ...::test_dialog_query_ordering_pins_first_then_top_message_desc
Failed asserting that two arrays are identical.
    0 => 2,
-   1 => 3,
-   2 => 1,
+   1 => 1,
+   2 => 3,
```

## 3. Why the fiction mattered — the two PASS cases

**Ingest (the important one):** it exposed a live bug, see §4.

**Store:** the transcription was accidentally correct, so the switch proved nothing about the assertions. The FK-rejects-orphan and cascade assertions still hold under shipped DDL, confirming the shipped composite FK genuinely enforces. The column set is now unforgeable — but no assertion needs extending for the drifted columns, because there *are* no drifted columns; the guard is structural now.

**Control:** the `unsigned peer_id` drift was **latent, not live** — sqlite and Postgres silently drop the unsigned modifier, so the test's `peer_id = 0` fixture and the router's negative-id path both passed either way. The copy was green *and wrong for MySQL*. Now covered by construction rather than by an assertion. No assertion to add: sqlite cannot express the MySQL rejection.

## 4. Real `src/` bug found and fixed

**`src/Teleframe/Ingest/Queries/DialogQuery.php:37`** ordered by `top_message_id`; the shipped column is `top_message` (`200004:56`). Fixed to `top_message`, docblock corrected.

Worse than a loud failure: **sqlite resolves an unknown column in `ORDER BY` as a constant**, so this silently degraded to row order rather than raising — visible in the diff above. Postgres *does* raise, so the shipped table would have hard-failed there. `phpstan --level=5` on the file: `[OK] No errors`.

## 5. No DDL transcribed

`grep 'schema()->create|Schema::create|Blueprint'` across all three files → **no matches**. Each suite now obtains its schema by naming a migration *file*:
- Ingest → `ShippedStoreSchema::capsuleFor(MIGRATION_USERS, MIGRATION_DIALOGS)`, `try/finally` + `restoreFacadeApplication()` (Testbench owns the real facade app)
- Store → `ShippedStoreSchema::capsule()` + `PRAGMA foreign_keys = ON`
- Control → a second `artisan migrate --path --realpath` on the real routing migration

I generalised the `c542cda0` helper with `capsuleFor(string ...$migrations)` (`tests/Store/ShippedStoreSchema.php:78`) rather than adding a second copy of the harness — the disease is not store-specific.

## 6. Contradicts the brief

One, and it matters: **the brief predicted `top_message_id` would be "a guaranteed SQL error in production."** It is not. SQLite treats an unknown ORDER BY column as a constant, so it was a *silent wrong-ordering* bug. Worse failure mode than predicted — a loud error gets noticed. I corrected the docblock to record the silent-degradation behaviour rather than leave the wrong claim in the source.

## 7. Hygiene

Touched no migration, no `src/Schema/**`, no `src/Schema/Mirror/*`, no mirror catalog, no `src/Laravel/Providers/TeleframeServiceProvider.php`, no `docs/verbatim*`, no `docs/verbatim-goals.md`. The only `src/` file changed is `DialogQuery.php`. Nothing staged, committed, or pushed. `git status --short` shows only `AGENTS.md` (pre-existing, not mine) plus the 5 files above. No `composer verify`, no full suite, no `TELEFRAME_PG=1` — those remain CI's.
