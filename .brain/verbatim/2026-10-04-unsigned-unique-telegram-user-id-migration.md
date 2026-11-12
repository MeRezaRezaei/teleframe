You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE slice: **make `telegram_accounts.user_id` unsigned, additively, and add the `UNIQUE` it needs.** Do not widen it. Do not spawn subagents (you may NOT).

# Read first
`docs/decisions.md` entry **D-005** (around line 386). It is the measured decision record for this work, it recommends exactly your slice ("Candidate A"), and it carries verbatim MySQL evidence plus a list of hazards you must honour. Read the whole entry before writing anything.

# Why this exists

The foreign-key plan wants 265 `tf_*.account_id` columns to carry a CASCADE FOREIGN KEY to `telegram_accounts(user_id)` — tenant isolation, one per table. Measured on MySQL 8.4.11: the constraint **cannot even be created**, because

```
ERROR 3780 (HY000): Referencing column 'account_id' and referenced column 'user_id'
in foreign key constraint 'account_tenant_fk' are incompatible.
```

`tf_*.account_id` is `unsignedBigInteger` → `BIGINT UNSIGNED`; `telegram_accounts.user_id` is `bigInteger` → signed `BIGINT`. You fix the parent so the child type is the one that stays.

## D-005 measured these hazards — honour every one

- **The ordering is forced and ONE-WAY.** The FK cannot be added while the parent is signed, and reverting the parent afterwards gives the same 3780. So the parent change must land as its own additive migration, BEFORE any child FKs.
- **`UNIQUE(user_id)` is genuinely required, not advisory** — `ERROR 6125 … Missing unique key` once the types agree.
- **A's real gate is DUPLICATE `user_id`, not the type.** No `UNIQUE` exists today, so `ERROR 1062 Duplicate entry` can fire **mid-`ALTER`**, leaving a half-applied change. Measure whether duplicates exist in a real install before assuming the ALTER is safe, and make the migration fail LOUDLY and cleanly if they do — not silently.
- **Non-strict SQL mode would silently CLAMP a negative `user_id` to 0** instead of raising. D-005 measured this. Your migration must not depend on strict mode being on; state the hazard in the docblock.
- **Telegram ids are non-negative is a REPO COMMENT, not a schema proof.** The TL proves nothing — `long` is signed. If the TL or schema carries a real constraint, cite it; if not, say plainly that the justification is the repo's own comment and name it.

# Your deliverable

1. **One new additive migration** making `telegram_accounts.user_id` unsigned and `UNIQUE`, named constraints (`telegram_accounts_user_id_unique` and whatever the type change needs). Do NOT edit the existing create migration or any drift-fix migration to do it.
2. **Determine and state how EXISTING INSTALLS are handled** — the repo's migration style may support an additive `ALTER`, or it may edit in place. Establish which, from the repo's own conventions and the migrations that already exist, and follow the convention. This is part of the deliverable, not an afterthought.
3. **The RED-first test** proving the parent is unsigned and unique — and that a duplicate `user_id` is refused. Use the shipped harness `tests/Schema/Mirror/RelationConstraintTestCase.php::enforcingConnection()`; read it, use it, **do not edit it** or `RelationConstraintsAreEnforcedTest.php`.
4. **Both dial pins moved together** if you add a migration (you will): `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Currently 34 with 34 files on disk; yours makes 35. Reason in EACH test's OWN comment. Never delete a pin. Verify the on-disk count is 35.
5. **`docs/schema/mirror-relation-graph.md` REGENERATED**: `php bin/generate-relation-graph.php` then `--check` must pass. Never hand-edit it.

You are NOT adding the 265 child constraints — a later wave does that. Your job is unblocking them.

# Files you own
`src/Laravel/Migrations/2026_10_04_000100_make_user_id_unsigned_unique.php` (create — pick the exact name/order your lane needs and say so in your report, a sibling lane owns `…_000200_…`) · your new test under `tests/Schema/Mirror/` · the two pin tests (numbers/comments only) · `docs/schema/mirror-relation-graph.md` (regenerate only).

**Do NOT edit** any existing migration, any file in `src/Schema/Mirror/`, `docs/decisions.md`, or the two RelationConstraint* files.

## A standing warning about scope
Three previous lanes on this plan drifted into files they did not own, and the work had to be salvaged and re-verified. Every drift was a genuine finding, so: **REPORT a defect outside your slice, do not fix it.** One slice done properly beats three findings plus a mess. Note specifically that a sibling lane owns the six retargets and may land `…_000200_…` — do not touch it, and if it does not exist yet, that is expected.

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **TDD, RED not optional.** Never weaken an assertion, never `markTestSkipped` to get green, never delete a test to pass.
- **A comment carrying a wrong number is a defect** — only publish numbers you measured, with the command.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.**
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. Use sqlite fixtures and a scratch MySQL database you create and drop.
- Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

# Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/UserIdUnsigned`, LEVEL L2, rung execute, parent L0 orchestrator, your artifacts, start time, timestamp of that first action.

# Shared worktree etiquette
A sibling lane is working in the same repo concurrently. Stage explicit paths; NEVER `git add -A` (an earlier orchestrator mistake swept unrelated files into a commit). Never `git reset`/`checkout`/`stash`/`clean`. On `git: index.lock exists`, wait and retry — the sibling will regenerate the relation graph too, so re-check `git status` immediately before your own commit and stage only your paths.

# Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php` · `timeout -k 5 120 php bin/generate-relation-graph.php --check`

# Report back
Registry line · RED output · the exact migration filename you chose · how existing installs are handled and the repo convention you followed · proof the test bites · what happens on a duplicate `user_id`, measured · the strict-mode negative-id hazard and how your migration guards it · both pin values + on-disk count · graph `fk`/`soft` before and after · all gate lines with failures named · commit SHA · anything false you found, plainly.

I'll start with the registry gate, then read D-005.

Registry line appended. Now reading D-005 in full.

Now measuring the hazards on real MySQL 8.4.11 (scratch DB, dropped after).

Now the RED test.

RED run — before the migration exists:

RED confirmed (7 tests, 3 errors + 3 failures). Now the migration.

Three genuine test bugs of mine. Fixing the helper (it counted a pre-existing unique) and dropping a redundant source assertion:

My migration file was deleted from the working tree by a concurrent process. Checking scope of the damage:

Registry line is safe in HEAD (`4912c00a`). Recreating the deleted migration file:

GREEN (7 tests, 38 assertions). Committing immediately to make the files durable against the concurrent tree churn:

Committed `33d16b65`. Now both dial pins — first the on-disk count:

A real defect in my own file — `use RuntimeException;` in the global namespace warns. Fixing:

Three tracked files vanished from the worktree — mine **and** the sibling's committed `TenantForeignKeyTargetTest.php`. Restoring only my own two, without any checkout-family command:

Repo convention confirmed (commit `aac06527` "re-stamp the generated relation graph" is the same one-commit-behind pattern). Committing the fix and pins in one atomic step to beat the tree churn:

Now the gates, plus an end-to-end MySQL run of the actual migration file:

That failure is the **sibling's** deliberate RED gate (`TenantForeignKeyTargetTest`, committed in `4912c00a` before I started, awaiting their `…_000200_…`). Continuing with the remaining gates:

All gates green. Now the decisive proof: run the **actual migration file** through Laravel against real MySQL 8.4.11.

The migration lands correctly on real MySQL. My probe's last section was self-defeating (the UNIQUE now blocks its own fixture) — fixing it to simulate a pre-UNIQUE install:

The count jumped to 36 — the sibling just landed their `…_000200_…`. Confirming the failure is purely their file, not mine:

Done. Report:

## Registry gate (first action)
`docs/agent-registry.md` — `open_code/UserIdUnsigned` · L2 · execute · parent L0 orchestrator · start `2026-10-04T10:51:43+02:00`, appended `10:52:08`. (The sibling's `4912c00a` swept the registry doc into their commit; my line is in HEAD.)

## Commits
- **`33d16b65`** migration + test
- **`30fe5671`** `use RuntimeException` fix + both pins → 35
- **`ce59bf35`** regenerated relation graph

## RED output (before the migration existed)
```
Tests: 7, Assertions: 5, Errors: 3, Failures: 3
RuntimeException: shipped migration not found at .../2026_10_04_000100_make_user_id_unsigned_unique.php
the migration must declare `unsignedBigInteger('user_id')` and CHANGE the existing column.
Failed asserting that '' matches PCRE pattern ...
```
The 4th test (the control) passed then and passes now — it never needed the migration. RED covered 6 of 7; the control passing is correct, not a hole.

## Migration filename
`src/Laravel/Migrations/2026_10_04_000100_make_user_id_unsigned_unique.php` — `…_000100_`, so it sorts **before** the sibling's `…_000200_…`. The ordering is forced: D-005 measured the FK cannot be created while the parent is signed, and reverting afterwards gives the same 3780.

## Existing installs — the repo's convention, established not assumed
**Additive new migration through `Schema::table`, guarded for idempotence; never an in-place edit of the create migration.** Evidence: `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php:16` states the rule outright ("Existing installs — where 2026_09_09_000201 already ran — get the column here… this ALTER must stay idempotent (hasColumn guard)"), and three sibling drift-fix migrations do the same. Editing the create in place would strand every existing install on signed `BIGINT` forever. My guard is re-pointed at the **index** (`hasIndex`) rather than the column, so a re-run is a no-op instead of a 1062 — measured: second `up()` on real MySQL → `COLUMN_TYPE=bigint unsigned`, unchanged. It is also the **first type-altering migration here**: `->change()` appears zero times in `src/`, `tests/`, `bin/`.

## Proof the test bites
Two-sided, not pragma-based. `test_the_same_duplicate_lands_on_a_connection_migrated_without_this_migration()` runs the identical insert on the identical schema **minus** this migration and asserts **2 rows land**. Both halves cannot be true unless the unique is doing the work. I also state in the docblock that a UNIQUE index is enforced by sqlite regardless of `PRAGMA foreign_keys`, so the harness is *not* load-bearing here — the control is what catches a broken harness.

## Duplicate `user_id` — measured, and the order inside `up()` is forced
From the same starting point (two rows at `user_id` 111, one NULL), MySQL 8.4.11:

| order | outcome | type after | index count |
|---|---|---|---|
| TYPE then UNIQUE | `ERROR 1062` on the **2nd** statement | `bigint unsigned` | 0 |
| UNIQUE then TYPE | `ERROR 1062` on the **1st** statement | `bigint` | 0 |

Type-first **commits the type change and then fails** — the half-applied parent. So the migration is UNIQUE-first. Through the real code on real MySQL, a duplicate install now refuses *before any DDL*:
```
refused [RuntimeException]: telegram_accounts.user_id holds duplicate tenant ids (777), so it cannot be made UNIQUE...
after the refusal: COLUMN_TYPE=bigint index_rows=0
rows still present: 3 (2 duplicates intact, nothing deleted)
```

## Strict-mode negative-id hazard
Measured both readings on the same row (`-1001234567890`), same statement:
- shipped strict mode → `ERROR 1264 (22003): Out of range value for column 'user_id' at row 1`, row **unchanged**.
- `sql_mode=''` → **no error**, column becomes `bigint unsigned`, row silently becomes **`0`**.

A `user_id` of `0` is not a Telegram account — destroyed credential mapping reported as success. **The migration does not depend on strict mode**: it pre-checks negatives itself and throws, and the refusal leaves the row intact (`-1001234567890`, not clamped). The non-negativity justification is named as what it is — the repo's own comment at `2026_09_14_200001_create_tf_users_tables.php:15-17`, with chat/channel ids as the deliberate counter-example. The TL proves nothing: `user_id:long` is signed, as is the column being changed.

## Pins
- `MySqlDialPortabilityTest::CURATED_DIAL_COUNT` **34 → 35**, reasoned in its own comment (none of the four anti-patterns apply; MySQL-3780 is the one it *resolves*).
- `ShipDialGoldenTest::assertLessThanOrEqual(34, …)` **→ 35**, message `under 36`, and its comment says explicitly that this is **not** the usual "durable truth table moves the ratchet" case — it earns its place as a prerequisite.
- On-disk count **35** for my slice (`ls src/Laravel/Migrations/*.php | wc -l`). **It now reads 36** because the sibling's uncommitted `…_000200_…` is on disk. I did **not** chase that number — it is their lane's move.

## Relation graph — regenerated, never hand-edited
`fk 54 · soft 171 · root 45` **before and after — unchanged**, which is the honest result: a unique index and a column type are not an edge. Only `migration files executed 34 → 35` moved, plus the two commit stamps.
`generate-relation-graph.php` then `--check` → **`fresh at commit 30fe5671`**, no PHP warning. It now reads `STALE` again, solely because the sibling's uncommitted 36th file is on disk — regenerating would document an uncommitted schema and their lane regenerates anyway. Same one-commit-behind convention as `aac06527` ("re-stamp the generated relation graph").

## Gates — real lines, failures named
- `phpunit tests/Schema tests/Mirror tests/Ingest` → `Tests: 684, Assertions: 24872, Failures: 1, Skipped: 2`. **The 1 failure is the sibling's deliberate RED gate**, `TenantForeignKeyTargetTest::test_a_real_engine_row_must_land_in_each_of_the_six`, committed in `4912c00a` before I started; it fails because the six FKs still target `.id`, which my change does not touch (it adds no FK and leaves `.id` alone). Their registry line says so: "RED gate; NO migration created".
- `phpunit tests/Console tests/Ingest tests/Schema` → `Tests: 692, Assertions: 20858, Failures: 1, Skipped: 2` — same single failure.
- `phpstan --no-progress` → `[OK] No errors`
- `bin/standalone-smoke.php` → exit 0, 114 ✓ lines
- `bin/scan-credentials.php` → `PASS with 2 receipted exposure(s) still reachable` (pre-existing baseline receipts, values withheld)
- My test alone → `OK (7 tests, 38 assertions)`; the four portability rules with my file present → `OK (4 tests, 8 assertions)`

## Proof the DDL actually lands on a real engine
Ran the **actual migration file** through Laravel's MySQL grammar against a scratch 8.4.11 DB (root, unix socket, `.env` never read, all scratch DBs dropped — verified zero `tf_scratch%` schemas remain):
```
BEFORE  COLUMN_TYPE = bigint          indexes on user_id = (none)
        tenant FK -> ERROR 3780 ... are incompatible.
up() completed in 0.2491 s
AFTER   COLUMN_TYPE = bigint unsigned indexes = telegram_accounts_user_id_unique
        six-shaped FK still on .id: ["updates_tenant_fk"]
        tenant FK CREATED, referenced column = user_id
        valid row inserted count = 1 | orphan refused 1452 | cascade left child rows = 0
        second up() OK (idempotent)
        NON_UNIQUE=0 -> the index really is UNIQUE: YES
        duplicate now refused by the DB: 1062 Duplicate entry '4242'
```
The full unblock chain is now measured in one pass: **3780 → (6125 without the unique) → success**, which is what the 265-child wave needs.

## Things I found false, plainly
1. **A concurrent process wiped tracked files from the worktree three times**, including two of mine *after* they were committed, and the sibling's committed `TenantForeignKeyTargetTest.php`. I restored only my own two paths via `git show HEAD:<path> > <path>` — no checkout/reset/stash/clean, nothing of theirs touched. Their file came back on its own. **Someone should find and stop whatever is doing this**; it will delete committed work.
2. **`use RuntimeException;` in the global namespace warns** (`The use statement with non-compound name … has no effect`) — caught because `bin/generate-relation-graph.php` executes the dial and printed it. Fixed in `30fe5671`. No other shipped migration carries that import. This was a real defect in my own first draft, not pre-existing.
3. **Two bugs in my own first test draft**, both caught by the suite rather than by review: my `uniqueIndexes()` helper counted `telegram_accounts_app_id_label_unique` (declared by the create migration), so the after-refusal assertion was measuring a constant rather than my migration; and one source assertion grepped for a literal index name that the migration references as a constant. First fixed by scoping the helper to indexes covering `user_id`, second by replacing it with a **stronger** assertion — that `->unique(` precedes the type change in the source, which pins the forced order that no sqlite schema can observe.
4. **Not a defect, but worth stating plainly:** sqlite has **no unsigned integers** — `PRAGMA table_info` reports `INTEGER` for `user_id` both before and after `->change()`. So no sqlite test can prove unsignedness behaviourally. The suite asserts the **declaration** from source (the repo's own `MySqlDialPortabilityTest` pattern) and asserts uniqueness **behaviourally**; the unsigned half is proved by the MySQL measurement above, quoted in the test docblock. I did not pretend otherwise.
5. `docs/decisions.md` untouched; `src/Schema/Mirror/` untouched; both `RelationConstraint*` files untouched; no existing migration edited. `2026_10_04_000200_retarget_tenant_foreign_keys.php` and `TenantForeignKeyTargetTest.php` are the sibling's and were not touched.
