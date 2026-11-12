You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: a test suite that proves itself against a schema the project does not ship. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE DEFECT (verified by a previous agent this session; re-verify it yourself before fixing):

`tests/Teleframe/StoreVaultDaemonCoverageTest.php` builds its OWN sqlite schema for the store tables instead of using the shipped DDL, and the shape it builds is NOT the shape that ships. Specifically, around lines 97-105 it creates `tf_store_objects` with `primary(['account_id','name'])` and NO `bucket` column at all, and its inserts omit `bucket`.

The shipped DDL is `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, where `tf_store_objects` has a composite primary key `(account_id, bucket, name)` and a foreign key `(account_id, bucket) → tf_store_buckets`.

So the one existing test that claimed to prove the store models round-trip was proving it against a fiction. The code and the test agreed with each other and both disagreed with production — the exact failure class this repo has already been burned by twice (a sibling incident: `UserQuery`/`DialogQuery` filtering on `is_bot` when the column is `bot`, green only because the test built the same wrong columns).

WHY IT MATTERS: a green suite that proves a table shape nobody ships is worse than no test, because it retires the concern. The three store models were dead-untested for exactly this reason until a new test (`tests/Store/StoreModelPrimaryKeyTest.php`, already committed) used the REAL transcribed DDL.

WHAT TO DO:
1. READ `tests/Teleframe/StoreVaultDaemonCoverageTest.php` in full and enumerate EVERY table it creates by hand, with file:line, and compare each against the shipped DDL in `2026_09_20_000100_create_tf_store_tables.php` and `2026_09_24_000100_create_tf_store_backup_runs_table.php`. The `bucket` column is the known instance; there may be more. Report the full drift table, not just the one you were told about.
2. Fix it so the test uses the shipped DDL shape. Strongly prefer making the test READ the real migration files and derive the schema, over transcribing the columns a second time by hand — a hand-transcribed schema is a third copy that will drift again, which is the disease, not the cure. If reading migrations at test time is impractical, transcribe deliberately and say why.
3. Then run the test. If it PASSES after the fix, that is a weak result — a corrected test that still passes has not proven it was wrong. Investigate WHY it passed against the fiction: either the assertions genuinely do not touch the drifted column (in which case say so and consider whether the assertion should), or the fiction masked a real bug. If you find that the code has a latent bug that the fiction was hiding, FIX IT and say so prominently.
4. Look for the SAME disease elsewhere in `tests/` and report every other test file that hand-builds a schema for a table this project ships via a migration. Grep for the patterns (`Schema::create` inside test files, `sqlite:memory`, `Capsule::schema()->create`). Do NOT fix all of them — this goal is the store suite. Report the rest as a list with file:line so the next cycle has them. Ranking which is worst is welcome.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- PHPStan is scoped to `src/` only, level 5 — your changes are in `tests/` so they are not scanned, but do not break the src build.
- Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/**`, `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. Also: do NOT edit any migration file under `src/Laravel/Migrations/` — the shipped DDL is the TRUTH here, not something to change.
- Do NOT touch `src/Teleframe/Bus/**` or `src/Schema/**` — another agent is working in the schema area right now.
- SHARED WORKTREE: another agent is running concurrently. `git status --short` may show files you did not write. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Teleframe/StoreVaultDaemonCoverageTest.php tests/Store 2>&1 | tail -30
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The full drift table: every hand-built table in that test file, its hand-built shape, the shipped shape, and whether they differ. With file:line.
2. What you changed and how the test now gets its schema (read-from-migration, or transcribed — and why).
3. Whether the corrected test PASSES or FAILS. If it FAILS, that is the interesting result: paste the failure verbatim and say what real bug it exposed, and whether you fixed it.
4. If it PASSES: your analysis of why the fiction did not matter, and whether the assertion should have covered the drifted column.
5. The list of OTHER test files that hand-build a shipped table's schema, with file:line and a one-line severity judgement each. Do not fix them.
6. Anything that contradicts this brief — say so plainly rather than working around it.
7. Confirmation you touched no migration, no `src/Schema/**`, no `src/Teleframe/Bus/**`, and staged/committed/pushed nothing.

I'll start by reading the defective test and the shipped migrations.

The drift is wider than briefed. Let me check the models and the existing primary-key test for a derive-from-migration mechanism.

Now let me verify I can execute the real migration against a capsule connection (no transcription at all).

Real migration executes cleanly. Now I'll build a shared helper that derives the schema from the shipped migration, and fix the test.

Now the shared helper that executes the shipped migration.

Now fix the defective test to use it, and make the assertions actually cover the drifted column.

Now run it — I expect the object insert to fail against the real NOT NULL `bucket`.

Confirmed: the fiction was hiding a real failure. Now correct the test data and make the assertion cover the drifted column.

All green. Now the survey for step 5.

Verification already green. The `src/Schema/**` modifications in `git status` are the concurrent agent's — I touched neither.

## 1. Drift table — every hand-built table in `tests/Teleframe/StoreVaultDaemonCoverageTest.php`

| Table | Hand-built (was) | Shipped `2026_09_20_000100` | Differs |
|---|---|---|---|
| `tf_store_buckets` :258-266 | `account_id, bucket(string), channel_id, access_hash, kind, created_at_unix`; `primary(['account_id','bucket'])` | same 6 cols, `bucket(255)`, `kind(16)`; same PK | **No** (only implicit lengths; sqlite ignores) |
| `tf_store_objects` :267-277 | `account_id, name, size, mode, chunks, metadata, created_at_unix, updated_at_unix`; `primary(['account_id','name'])` | + **`bucket(255)`**; `name(255)`, `mode(16)`; `primary(['account_id','bucket','name'])`; **composite FK `(account_id,bucket)→tf_store_buckets` `onDelete cascade`** | **YES — 3 ways**: missing column, wrong PK, missing FK entirely |
| `tf_store_media` :278-289 | `account_id, bucket, msg_id, doc_id, access_hash, file_reference(string), content_sha256(nullable), size, indexed_at_unix`; correct PK | + **`media_type(32)`**, + **`mime(191)`**; `file_reference` is **text** not string; `bucket(255)`; same PK; **composite FK** | **YES — 2 missing columns + 1 wrong type + missing FK**. The brief only warned about `bucket`; media is a second, previously unreported instance. `tf_store_backup_runs` is not touched by this test at all. |

## 2. What I changed

- New `tests/Store/ShippedStoreSchema.php` — `capsule()` `require`s `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, binds a container whose `db.schema` is the in-memory sqlite connection, and calls `up()`. `restoreFacadeApplication()` puts back the Testbench-owned container. **No transcription at all** — it was practical, so I did it rather than re-typing. Verified against live `PRAGMA table_info`/`foreign_key_list` output.
- `withStoreTables()` (now :252-271) delegates to it. All three `Schema::create` blocks deleted.

## 3. It FAILED first — the fiction was hiding a real break

```
Illuminate\Database\QueryException: SQLSTATE[23000]: Integrity constraint violation: 19
NOT NULL constraint failed: tf_store_objects.bucket
(SQL: insert into "tf_store_objects" ("account_id","name","size","mode","chunks","metadata",...) ...)
Caused by: PDOException: ... NOT NULL constraint failed: tf_store_objects.bucket
```

Not a `src/` bug — a **test-data** bug the fiction made unrepresentable: the insert omitted `bucket`, and the hand-built PK `(account_id,name)` made same-name objects in two buckets *impossible to even express*. Against the shipped key that is a legal, expected case. Fixed in the test: insert the bucket row first (FK parent), set `bucket`, address rows by the **full** natural key.

## 4. Assertions now cover the drifted column

Yes, they should have, and now do:
- `test_tf_store_object_round_trips_json_casts` asserts `$fresh->bucket === 'main'` and uses the full `(account_id, bucket, name)` lookup instead of the old key-less `(account_id, name)` one.
- New `test_tf_store_object_natural_key_separates_buckets` inserts `shared/name.bin` into `main` and `backup` under one account and asserts 2 rows. Under the old primary key this was a PK violation — the shipped shape makes it valid, and the test now says so.

`tests/Teleframe/StoreVaultDaemonCoverageTest.php` + `tests/Store` → **579 tests, 2428 assertions, OK (1 pre-existing skip)**.

## 5. Other test files that hand-build a shipped table's schema — NOT fixed

| File:line | Severity |
|---|---|
| `tests/Ingest/IngestQueryCoverageTest.php:146-184` | **WORST.** Hand-builds 5 tables (`tf_users`, `tf_users_username`, `tf_users_phone`, `tf_dialogs`, `tf_dialogs_folder_id`) for shipped migrations `2026_09_14_200001` / `2026_09_14_200004`. This is the file the sibling `is_bot` incident lived in — it was *corrected* but still transcribed, so it is one DDL change away from the same regression. `tf_users` in the real DDL has ~30 boolean columns; the test keeps 3. |
| `tests/Control/DaemonAutoRegistrationTest.php:80-91` | **High.** Comment says the migration is "deleted from this working tree (pre-existing)" — **it is not**; `2026_09_14_000001_create_tg_update_routing_table.php` exists. The inline copy already drifts: `index('account_id')` vs shipped `index(['account_id','mode'])`. A false premise plus a second copy. |
| `tests/Store/StoreModelPrimaryKeyTest.php:56-95` | Medium. Correct transcription of all three store tables incl. the composite FKs, but a hand-typed third copy of the DDL I just removed. Should consume `ShippedStoreSchema::capsule()`. |
| `tests/Schema/MySqlDialPortabilityTest.php:153,161` | Low. Names `tf_contaminated` / a long table name — synthetic, ships nowhere. Intentional. |
| `tests/Schema/MigrationGeneratorTest.php:34,46,56` | None (false positive). Asserts migration *source text* contains `Schema::create(...)`. |
| `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:168,252` | None (false positive). *Reads* the migrations as text — the right pattern. |
| `tests/Schema/Mirror/MirrorCoreCoverageTest.php:240` | None (false positive). Fixture string. |
| `tests/Schema/AccountIsolationTest.php:55-66`, `tests/Schema/PeerResolutionTest.php:90-111` | None. Invented tables (`isolated_*`, `peer_holders`, `fake_tl_*`) that ship nowhere. |
| `tests/Identity/TestCase.php:33`, `tests/Laravel/Http/Dashboard/TestCase.php:36` | None for tables (`users` is host-app, not shipped) — and both already `require` the real migration for the teleframe table. Good pattern, worth copying. |

Note `tests/Ingest/Concerns/RunsMigrations.php` and `tests/Laravel/Store/EloquentStoreIndexTest.php` run the **real** dial via `artisan migrate` — the precedent my helper follows.

## 6. Contradictions to the brief

1. The brief said `bucket` was "the known instance" — `tf_store_media` is a **second** instance with two missing NOT NULL columns and a wrong type, and it was equally unconstrained (no FK). Anyone reading only the brief would have under-fixed.
2. The brief framed the expected outcome as "if it PASSES that's a weak result". It **failed**, which is the stronger result: the fiction was not cosmetic, it made a legal production insert impossible to write in the test. No `src/` bug surfaced — the defect was entirely in the test's data and assertions.
3. The brief asked me to compare against `2026_09_24_000100_create_tf_store_backup_runs_table.php`; that table is **not** built by this test, so it contributes nothing to the drift. Noted for completeness.

## 7. Constraints

Confirmed: I touched **no** migration file, **no** `src/Schema/**`, **no** `src/Teleframe/Bus/**`, **no** `src/` at all. Two files written, both in `tests/`: modified `tests/Teleframe/StoreVaultDaemonCoverageTest.php`, new `tests/Store/ShippedStoreSchema.php`. Nothing staged, committed, reverted, cleaned, or pushed. The `M src/Schema/*` and `M AGENTS.md` entries in `git status` are the concurrent agent's; I left them alone. No `composer verify`, no full suite, no `TELEFRAME_PG=1` — only the targeted bounded run.
