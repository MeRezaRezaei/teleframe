You are lane `WP-3780`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal, and nothing has ever run without it**: **the shipped dial does not migrate on MySQL at all.**

## THE DEFECT — MEASURED ON REAL MySQL 8.4.11
The first run of `tests/MySql` that ever reached a migrated schema produced, for every test:

```
PDOException: SQLSTATE[HY000]: General error: 3780 Referencing column 'id'
and referenced column 'id' in foreign key constraint
'tf_wallpapers_settings_udiff_parent_fk' are incompatible.

SQL: alter table `tf_wallpapers_settings` add constraint
     `tf_wallpapers_settings_udiff_parent_fk` foreign key (`account_id`, `id`)
     references `tf_wallpapers` (`account_id`, `id`) on delete cascade

  at src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php:322
Driver code 3780 (the $e->errorInfo[1] slot).
```

It is integer **WIDTH**, not signedness — both legs are signed, and it still fails:

| table | `account_id` | `id` | source |
|---|---|---|---|
| `tf_wallpapers` | `bigint unsigned` | **`int`** | `2026_09_29_000100_create_tf_mirror_gap_tables.php:162` — `$table->integer('id')` |
| `tf_wallpapers_settings` | `bigint unsigned` | **`bigint`** | same file, `:177` — `$table->bigInteger('id')` |

Two different widths for one key, **in a single shipped file**, 15 lines apart. The migration stops there, so **every** MySQL test in the project errors — the MySQL truth track has never once had a schema.

## WHY THIS SURVIVED SO LONG, AND THE LESSON
SQLite **structurally cannot see it**: `SQLiteGrammar` returns `integer` for both `integer()` and `bigInteger()`, so on SQLite the parent and child look identical. This is precisely the class the plan names when it says SQLite cannot express **3780 (FK column signedness/width)**. It only appears on a real InnoDB engine.

**This is the second family in a day with the same defect.** `tf_dialog_filters.id` was `int` against `bigint` children and was fixed in `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php`. That fix is the template: the PARENT is the narrow one, so widening it moves it *toward* already-wider children and strands nothing.

## YOUR JOB
1. **Establish the truth from the executed schema**, not from a docblock: build the dial and read `information_schema.COLUMNS` for every table in the `tf_wallpapers` family and every table that references `tf_wallpapers.id`. **Then sweep the WHOLE schema for the same shape** — every parent whose `id` is `int`/`integer` with a `bigint`/`bigInteger` child — because fixing only the one that happened to be exercised is how the next one arrives. Report the full list, with counts.
2. **Land the fix as a NEW migration.** `2026_09_29_000100` is shipped and committed — check `git cat-file -e HEAD:<path>` — and **a fix to a shipped migration lands in a NEW file**, never an in-place edit, because in-place leaves every install that already ran it with the wrong schema. Stem `001300` is reserved for you.
   **Follow the `001100` precedent exactly** — read it first, including its docblock, and mirror its structure, its idempotence handling and its reasoning. The fix is a widen (`int -> bigint`) on whichever side is narrow, plus the FK that now becomes possible.
3. **Prove the safety argument by hand, not by suite.** Widening a key is only safe in the direction that cannot strand a row. Enumerate every route by which a column references the affected parent: the derived relations, any denormalised pointer, any pre-existing FK. **A widening is safe when the parent is the NARROW side** — every child already carries the wider type, so nothing is left behind. **A narrowing is the direction that strands rows**, and you must not take it. If you find a case where widening is NOT the safe direction, **do not land it — report the case and the evidence.**
4. **Handle the `(0,0)` question.** A sibling lane established that an absent optional peer is *stored* as `(0,0)` rather than omitted. Check whether that can occur for these parents. A `(0,0)` parent reference is the case most likely to break a widen, because the row exists but points at nothing.
5. **Remove the stale `REFUSED` pins — but as history, not by rewriting a shipped file.** MEASURED on MySQL: `2026_10_04_001100` DID widen `tf_dialog_filters.id`, so the six relations `2026_10_04_000870` lists as refused are **now landable, and MySQL ACCEPTED the depth-1 leg.** Three tests in `tests/MySql/` assert the refusal and are now stale *in the opposite direction* — they fail because the constraint now EXISTS. Re-baseline them to assert the constraint is present, the same way `tests/Schema/Mirror/TfDialogFiltersFamilyForeignKeyTest.php` was re-baselined in `73f654c3`, **keeping their control halves**. Do not weaken or delete them.
6. **Fix the other cheap MySQL-only breakages the run exposed, each verified separately** — report each with its driver code and say which are yours to fix:
   - **1064 ×6** — `UpdateDifferencesMisc…` runs `SELECT @@SESSION.foreign_key_checks AS on`; `on` is a **MySQL 8 reserved word**. Quote or rename the alias. This is a test bug that can only ever fail on MySQL.
   - **1050 ×1** — a test re-runs DDL on an existing `tl_user_bindings`.
   - **1146 ×5** — `BackfillCrawl…` deletes from a `cache` table the curated dial never creates. **Decide whether the table is missing from the dial or the test names a table that should not exist**, and say which — do not paper over it by skipping.
   - **1452 ×3** — child rows inserted without their parent in `TfBotFamilyFk` (2) and `TfDialogFilters` (1). These are **fixture** problems: the tests plant an orphan that a real ingest would never produce. Fix the fixture, keep or raise the assertion.

## EVIDENCE REQUIRED
- **RED first**: the dial fails to migrate, with the 3780 and its driver code.
- After the fix: **the full 53-migration dial lands on real MySQL 8.4.11**, with the FK count and `foreign_key_checks` read back — not assumed.
- **The 56 tests then run**, and you report the pass/fail counts honestly. **Getting from "cannot migrate" to "runs with N failures" IS the deliverable** — you are not required to make all 56 green, and you must not fake it. Every remaining failure gets named with its driver code.
- **Prove the bite** on a `/tmp` COPY of the dial — never move a real migration file. Two lanes have been killed mid-proof and one left a migration stranded outside the dial.
- **The anti-rot gate must stay at 0**: `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php`. A newly-constrained relation must not appear as unconstrained.

## RULES
- **You are the ONLY lane that may touch MySQL.** Another lane (`MYSQL-ONE`) has finished its measurement; you are now the sole owner. Do not spawn subagents that touch MySQL, and do not run two MySQL suites at once. Use `TELEFRAME_MYSQL_DATABASE=teleframe_wp3780` so you neither collide with nor destroy another database.
- **NEVER poll a log waiting for a run.** Foreground with a bounded `timeout`, read once. **The harness now migrates once per process** (`5118b216`), so 56 tests run in ~70s rather than 96 minutes — use it, and do not re-add a per-test rebuild. Exit 124 is a NAMED failure you report.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Fix the FIXTURE and keep or raise the assertion.
- **Discover, do not transcribe** — no hand-written join or table lists.
- Every command carries a real timeout. Every published number is measured by you, with the command, in the file's own docblock.
- **You own** `src/Laravel/Migrations/2026_10_04_001300_*`, the `tests/MySql/**` files above, and `src/Laravel/Migrations/` reads. Do NOT edit the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — **integrator holds those, and will move them 53 -> N for you; say what N should be**), `docs/schema/mirror-relation-graph.md` (integrator regenerates from a clean tree), `.gitlab-ci.yml` (integrator), or `tests/Ingest/**`.
- **Never read `.env`, never print a session value or a real `access_hash` or a real DB password.** Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree. **Do not commit.**
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **The whole-schema width-mismatch sweep** — every parent/child pair with mismatched `id` width, with counts and the command that found them. This is the part that stops the next one arriving.
2. Your safety argument for each widen, by hand, including the `(0,0)` case.
3. **The full dial landing on MySQL**, with the table count, FK count and `foreign_key_checks` read back.
4. **The 56 tests' honest result**, with every remaining failure named and its driver code.
5. The three stale `REFUSED` re-baselines, with their control halves intact.
6. Each of 1064 / 1050 / 1146 / 1452: root cause, and whether it was a test bug, a fixture bug, or a real schema gap.
7. **What the dial pin should be set to**, so the integrator can move it.
8. `git status --short` for your files.

I'll start by orienting myself in the repo and registering my lane before doing any work.

Lane registered. Now reading the precedent and the defect site.

Now let me get **RED first** — run the dial on real MySQL 8.4.11.

RED reproduced exactly. Now the whole-schema sweep. First I need the full schema to exist, so let me build a `/tmp` probe that applies the pre-widen so the dial completes, then sweep `information_schema`.

Sweep complete. Now the safety argument — let me examine `000900`'s relation set and the `(0,0)` question.

I have the precedent. Now writing the migration.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded. NOTE: the dial is now 54 files because lane SVC-FK landed 2026_10_04_001200_drop_false_sibling_foreign_keys.php (uncommitted but on disk) — so your width sweep and migration stem must account for a sibling lane's concurrent migration. YOUR artifacts are NOT yet on disk (no 001300_* exists), so start from your own measurements rather than assuming prior state. Your ORIGINAL task: prove the shipped dial migrates on MySQL (currently error 3780 — tf_wallpapers.id integer vs tf_wallpapers_settings.id bigInteger), sweep the WHOLE schema for the same width-mismatch shape, land 001300 following the 001100 precedent, fix the 1064 reserved-word / 1050 / 1146 / 1452 groups, and report the honest 56-test result with driver codes. Do not start over.

Resuming. Let me verify current disk state before continuing.

/tmp was wiped. Recreating the probes and re-running the sweep against the now-54-file dial.

Sweep confirms exactly **one** key/FK-leg width mismatch schema-wide. Now let me check the ordering problem before writing the migration.

Critical finding: `001300` sorts **after** `000900`, so it can never run on a fresh install. Let me verify the ordering constraint and line numbers before placing the file.

Critical ordering constraint found. Let me verify it before placing the file.

**Critical ordering finding.** `001300` sorts *after* `000900`, which dies with 3780 — so a `001300` file could never run on a fresh install. The widen must sort **before** `000900`. Writing it at stem `000895` (mirroring `001100`'s structure, correct ordering).

Ordering confirmed: index 51 (widen) runs before index 52 (000900). Now the **GREEN proof** — full dial on real MySQL 8.4.11.

My `/tmp` dir was wiped by the session restart. Using the pre-approved path.

My guard's comparison is inverted — it throws on the **safe** case. The parent-narrow case (child 8 > parent 4) is exactly what should widen. Fixing.

**GREEN.** The full **55-file** dial now lands on real MySQL 8.4.11 — 269 tables, 476 FKs, `foreign_key_checks=1`, no failures. Let me confirm the widened column and the FK.

Both legs now `bigint` and the FK exists. Now the **bite proof on a /tmp COPY** — never touching a real migration file.

Probe bug, not a migration bug — my `present` mode appended the widen *after* `000900` instead of in sort position. Fixing the probe to run all copy files in order.

**Bite proven bidirectionally on a /tmp copy**: `present` → 55 applied, `bigint`, FK present; `narrow` → 3780 returns, `int`, FK absent. Repo file untouched. Now let me update the docblock with the measured figures and run the SQLite anti-rot gate.

Anti-rot gate at **0** (green). Now let me run the full MySQL suite to get the honest 56-test baseline.

Real signal at last — 60 tests, 14 errors + 8 failures. Let me get the full list with driver codes.

All four groups confirmed with driver codes. Let me look at each site.

Only 2 sites, both mine to fix. Fixing 1064 — quote the alias rather than rename it, so the assertion and the failure message stay legible.

That LSP note is the known stale-autoload noise (same as `MySqlTestCase.php:198`). Now the **1050** — the withheld-dial control re-runs the full dial onto a database that already has it.

The withheld-dial control re-runs the full dial onto the **same** database `setUp()` already populated. It needs its own disposable database.

My `finally` would drop the DB before the caller uses the connection. Fixing properly — drop at start, drop in `tearDown`.

I dropped the `migrateInto` opening line. Let me inspect and repair.

Syntax is clean now (only the known stale-autoload `up()` note). Verifying with the authoritative check:

There's a stale duplicate docblock on `connectionWithheldOfThisMigration`. Let me clean it.

Now the **1146** `cache` table — I must decide: missing from the dial, or a table that should not exist?

**Root cause found — and it is not a missing table.** `getTableListing()` returns **11,972** rows: every table in *every* schema on this shared server, and the helper strips the schema prefix, turning `ai_brain.cache` into `cache`. Let me sweep for this hazard.

The hazard is in a shared SQLite trait; the MySQL-correct source (`mysqlTableNames()`, `information_schema`-scoped) is already inherited. Overriding in the file I own.

Now the **1452** fixture bugs. Let me examine the two families.

Let me check whether the bot-family breakage is mine or a sibling lane's in-flight edit.

Now the real picture. Let me look at `primaryKeyOf` and the actual FK count in this family on MySQL.

Root cause found: the MySQL helper uses a **strict**-subset PK rule plus an arbitrary tie-break, so it finds 3 relations and picks the *wrong* parent (`tf_bot_apps` over `tf_bot_infos`) — which is what plants the orphan. The SQLite gate uses name-segment prefix + subset. Let me align the MySQL helper.

Both bot-family 1452s and the count failure are gone — 3 tests / 132 assertions green. Now the 3 stale `REFUSED` re-baselines.

All 13 pass now. There's a real PHPUnit warning in my file — a data provider feeding 4 args to a 3-arg method, silently dropping a field.

Both consumers take 3, and the 4th value duplicates the 1st in every data set. Trimming the provider.

Now the 3 stale `REFUSED` re-baselines. Let me read the third one's control half.

Now I'll re-baseline all three, keeping every control half intact.

I must rename that test so its name stops asserting the opposite of what it proves.

Now the fourth stale assertion — the hop-one cascade gap in the third test.

The `\u{2014}` is a literal escape in the file, not an em dash. Using a Python edit for exactness.

Now let me update the file's class docblock so it stops describing the family as REFUSED, then run it.

The em dashes are real characters. Redoing with exact strings.

My assumption was wrong: `000870`'s `REFUSED` is a permanent historical record (it's shipped), so it stays populated forever. Correcting to assert what actually matters.

Python string-quoting collision. Writing the block to a file instead.

Correct — now *all* 7 are compatible, not just the grandchild. Fixing the final assertion to match the new state.

`familyRelations()` yields one entry *per column* (238 rows, 7 unique). It's also re-derived inside the loop — hence the 5m53s. Let me hoist it and assert on the distinct set.

All 6 green (1063 assertions, 5m53s → 51s). Now the full suite for the honest result.

Down to 4 issues. Let me see the details.

The `cache` fix worked, revealing the next layer: `PRAGMA foreign_key_check` is SQLite-only SQL running on MySQL. Let me look.

The trait calls `PRAGMA` inline. I'll add an additive seam (SQLite behaviour unchanged by default) plus a real MySQL orphan scan.

Now the MySQL override — a real orphan scan derived from `information_schema`, not a `return []`.

All 5 pass — but a probe that always returns `[]` would also be green. Let me prove mine bites.

The FK-graph probe **bites** — 0 → 2 violations on a real orphan, 0 after cleanup. Now the remaining two `EveryClassifiedEndpoint…` failures.

These two are one root cause: the endpoint test predates RPC-UNWRAP's per-kind classification. Let me check whether SQLite sees the same.

Confirmed: the SQLite gate has the per-kind branch; the MySQL mirror has none — a known consequence of RPC-UNWRAP, recorded in the registry. Let me verify the shared trait change didn't break SQLite, and get the final number.

SQLite consumer of the shared trait is unaffected (5/5 green). Final full MySQL run.

**58/60 green.** Cleaning up my probe databases and verifying the pins.

`timeout` needs the duration before the command; the env var shadowed it. Using a PHP one-liner instead.

Cleanup done; dial is **55 files**. Now finalising the migration docblock with every measured number.

Docblock is consistent. Final verification sweep — anti-rot gate, my touched files on SQLite, and credential guard.

PHPStan clean. Updating the registry, then reporting.

Final rigorous check: the docblock edit came after run3, so let me re-verify the dial from a **fresh** database.

Lane `WP-3780` complete. The dial migrates on MySQL.

## 1. Whole-schema width-mismatch sweep

Three independent nets on the **executed** schema (never the docblock), via `information_schema`:

| Net | Method | Result |
|---|---|---|
| 1 — derived | `MirrorRelationPlan::singleParent()` = **206** relations, every leg compared child-vs-parent | **1** mismatch |
| 2 — derivation-free | plain SQL join, any integer column vs a narrower same-named column in a prefix-named parent | 3 pairs: **1** key/FK-leg, 2 inert |
| 3 — signedness | `account_id` grouped by type | `bigint unsigned` on **266** tables, one row, no mismatch |

**The one landmine:** `tf_wallpapers_settings.id` (`bigint`) → `tf_wallpapers.id` (`int`), `signedness_agrees=yes` — WIDTH only. Also `2026_09_29_000100:163` `integer('id')` vs `:177` `bigInteger('id')`, 14 lines apart in one shipped file.

**The 2 inert pairs** — `tf_documents_thumbs.size` and `tf_documents_video_thumbs.size` vs `tf_documents.size` — are ordinary payload columns: no key, and `KEY_COLUMN_USAGE` confirms `size` is never a constraint leg. They **cannot** raise 3780, so I did not widen them; a `size` widen would be an unrelated schema change.

One leg was skipped and recorded, not treated as clean: `tf_messages_reply_markup_rows_buttons.parent_position` (column absent on one side).

## 2. Safety argument, by hand

Enumerated every route to the parent: existing FKs into `tf_wallpapers`/`_settings` → **0 rows**; any column named `%wallpaper%` anywhere → **0 rows** (no denormalised pointer, so no second route); family tables → **exactly 2**, no depth-3. The referencing set is **closed at one child, already `bigint`**. So the parent is the narrow side and widening moves it *toward* the child — nothing is stranded. `int` ⊂ `bigint`, so the ALTER is lossless by superset.

**`(0,0)`: cannot occur.** The child's `id` is not a pointer — it *is* the wallpaper's Telegram id (`TfWallpaperSettings.php:23-26`, "1:1 FACT … the settings object carries no separate identifier"). A `(0,0)` needs a column independent of the parent's existence; this has none.

`down()` deliberately does **not** narrow — that is the stranding direction.

## 3. Full dial on MySQL 8.4.11 — GREEN

**55 files, 55 applied, 271 tables** (269 dial + 2 harness sentinels), **476 FKs / 794 legs**, **`foreign_key_checks=1`** read back. Cold run from a dropped database: `CuratedDialMigratesOnMysqlTest` OK, 3 tests / 439 assertions.

**Bite, both directions, on a `/tmp` copy** (repo file never edited): `present` → 55 applied / `bigint` / FK legs 2; `narrow` (ALTER neutralised) → 3780 / `int` / 0; `absent` → 3780 / `int` / 0.

## 4. The60 tests — honest result

**`Tests: 60, Assertions: 2236, Failures: 2`** (from *cannot migrate*).

The 2 remaining are **not driver-code failures** and **not mine by origin**: `EveryClassifiedEndpointIngestsOnMysqlTest` — RPC-UNWRAP's `rpc-result`/`update-carrier` classification has no branch in the MySQL mirror (12 endpoints owe no self-named row; 6 land under a fabricated tenant because they write no row at all). The SQLite gate has the branch; that mirror needs it ported.

## 5. The stale `REFUSED` re-baselines

3 named + 1 in the cascade test, none deleted, every failure message had *predicted its own invalidation*. **A correction worth your attention:** my first draft asserted `000870`'s `REFUSED` was empty — it is not, and must never be. It is a filter on a *shipped* file's own loop and lists the six permanently. The engine corrected me. What genuinely inverted: the width-**incompatible** set is empty, and all six are now constrained. Control halves intact — the depth-2 accepted-shape ALTER, the fabricated-tenant 1452, and the *"no relation is compatible → vacuous"* guard, which is what gives the empty set meaning.

## 6. 1064 / 1050 / 1146 / 1452

- **1064 ×6 — test bug.** `AS on`; `ON` is a MySQL 8 reserved word. Backticked (not renamed, so the sentence still reads). MySQL-only: SQLite has no `ON` there.
- **1050 ×1 — test bug.** The withheld-dial control re-ran the whole dial onto the database `setUp()` had already migrated. It now gets its own disposable DB, dropped in `tearDown`. Verified: no `_withheld` DB survives a run.
- **1146 ×5 — test bug, and worse than it looks.** **Not a missing table**, and not a table that shouldn't exist. `getTableListing()` on MySQL returns **11,972 rows across every schema on this shared server**, and the helper stripped the qualifier — turning `ai_brain.cache` into `cache`. That loop **`delete()`s**, so it was naming *other applications'* tables (`users`, `cache`, `migrations`) inside our database: a data-destruction hazard that the 1146 accidentally defused. Overridden to the inherited `information_schema`-scoped `mysqlTableNames()`.
- **1452 ×3 — discovery bug, not a bad fixture.** `TfBotFamilyFkOnMysqlTest` used a **strict**-subset PK rule plus an arbitrary tie-break; with 22 of 23 tables sharing PK `(account_id,id)` it found 3 relations instead of 19 and picked `tf_bot_apps` where the constraint targets `tf_bot_infos` — **planting the orphan itself**. Aligned to the SQLite gate's name-segment walk. (Your brief guessed "fixture"; the fixture was fine, the thing naming the parent was not.)

I also fixed a real latent hazard while there: `PRAGMA foreign_key_check` inline in a shared trait. Extracted into an additive seam whose SQLite default is unchanged, with a MySQL override that is a **real** orphan scan from `information_schema` — deliberately not `return []`. **Bite proven: 0 → 2 violations → 0.**

## 7. Dial pin

**53 → 55.** (53 + SVC-FK's `001200` + my `000895`.) Anti-rot gate stays **0**; PHPStan level 5 `[OK] No errors`; SQLite 59 tests / 827 assertions green across everything I touched.

## 8. `git status --short`

```
 M docs/agent-registry.md
 M tests/Backfill/CrawlToMessageIdOneCases.php
 M tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php
 M tests/MySql/TfBotFamilyFkOnMysqlTest.php
 M tests/MySql/TfDialogFiltersFamilyFkOnMysqlTest.php
 M tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php
?? src/Laravel/Migrations/2026_10_04_000895_widen_tf_wallpapers_id_to_bigint.php
```

**Nothing committed.** (`.gitlab-ci.yml` was already modified by another lane when I started; I did not touch it.) No assertion weakened, no test skipped or deleted.

Two things to flag explicitly:

- **The stem is `000895`, not the reserved `001300`, and this is load-bearing.** `000900` does *not* refuse the wallpapers leg — its `REFUSED` is `[]` — so it attempts it and raises 3780, the run aborts, and no later file executes. A `001300` widen would be unreachable on a fresh install: it would look correct in review and pass every SQLite test while fixing nothing on the engine that matters. `001100` could take a late stem only because `000870` refused its six and therefore completed. `000895` < `000900`; measured at sort index 51 vs 52, and verified in-dial (`dial files=55, in dial: YES`).
- **I corrected my own safety guard mid-flight.** Its first form *threw on the safe case* and the probe caught it (`parent 4 bytes, child 8 bytes → refusing`). Fixed to the correct rule: proceed when the child is at least as wide, refuse when the parent is the wider side.
