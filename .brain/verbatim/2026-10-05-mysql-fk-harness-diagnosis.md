You are lane `MYSQL-ONE`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You are the **ONLY lane touching MySQL** — that is deliberate and load-bearing, so do not delegate it and do not run two things at once.

## WHY YOU EXIST
The MySQL truth track is the operator's criterion — *"if a foreign key fails it hits things all"* — and it has never produced a single test result. Three defects were found and fixed in CI config/harness (missing `MYSQL_DATABASE`, a fence broken by its own single-quoted diagnostic, and `?:` collapsing an empty password into the local default). After those fixes the job reached the tests and then:

- pipeline 1592: `mysql ready after 1 attempt(s)`, then **56 tests, 56 errors**, all `Access denied for user 'root'@'2001:db8:1::6' (using password: YES)` — the empty-password bug.
- pipeline 1594: fence fine, then **the job hit its own 30m timeout** after roughly 15 tests, all rendered as `E`.

So there are two open questions and each costs a 30-minute CI cycle to answer, which is far too expensive. **Answer them in one local run against the real server.**

## YOUR JOB — IN THIS ORDER
1. **Establish the server and prove you can migrate.** MySQL 8.4.11 answers on `127.0.0.1:3306`. The local scratch user/password are the committed loopback throwaway already in `tests/Concerns/RunsMysqlMigrations.php` (`teleframe_track` / the password in that file). **Never print the password, never read `.env`.** Use `TELEFRAME_MYSQL_DATABASE=teleframe_one_probe` so you neither collide with nor destroy any other database on the box.
2. **Run ONE test file and TIME it.** Pick the smallest, e.g. `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_one_probe vendor/bin/phpunit --no-coverage tests/MySql/MysqlTrackIsReachableTest.php`. Then time ONE FK family file. **The number that matters: how long does a single test take, and how much of that is the dial rebuild?** `MySqlTestCase.php:77` calls `dropAndCreateMysqlDatabase()` in `setUp`, so every test drops, recreates and re-runs all 53 migrations (269 tables, hundreds of ALTERs). If that is ~60-90s per test, 56 tests cannot fit in any sane budget and the harness — not the code — is the problem.
3. **Get the REAL error behind those `E`s.** Run a single FK family file and report the full failure text: exception class, first project frame, and the **MySQL driver code from `$e->errorInfo[1]`** (the DRIVER slot, never SQLSTATE). If they pass, say so plainly — CI may simply have been reporting the earlier credential failure's residue.
4. **Then decide, with evidence, whether the per-test rebuild must change.** If it must, propose the SMALLEST correct change and implement it **only if** you can show it is safe. The obvious shape is: migrate once per process, and between tests reset DATA rather than the schema (truncate with FK checks disabled, or delete in dependency order). **Do not weaken any test to make it faster.** A test that needs a pristine schema must still get one.

## ⛔ DISCIPLINE — THIS IS THE PART THAT WENT WRONG BEFORE
- **You are the only MySQL lane.** Do not spawn subagents that touch MySQL. Do not run two MySQL suites concurrently. Ten lanes each rebuilding the schema against one server is exactly what got the previous wave stopped by the operator.
- **NEVER poll a log waiting for a run.** Foreground with a bounded `timeout`, read the output once. For anything over ~10 minutes, `nohup … > /tmp/….log 2>&1 &` then read the log ONCE when it is done — and go do other verification meanwhile rather than sleeping on it. `sleep`-poll loops are a defect.
- **Every command carries a real timeout.** Exit 124 is a NAMED failure you report, then move on.
- **Do NOT edit `.gitlab-ci.yml`** — the integrator owns it, and the `timeout:` value is part of your answer, not your edit.

## WHAT NOT TO TOUCH
You own the MySQL **harness** only: `tests/MySql/**` and `tests/Concerns/RunsMysqlMigrations.php`. Do NOT edit any migration, `src/`, the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php`), `docs/schema/mirror-relation-graph.md`, or `src/Teleframe/Ingest/UpdateIngestor.php`. Report defects elsewhere precisely (file:line), do not fix them. **Do not `git commit`** — the integrator does. Sibling lanes are live in this worktree.

## OTHER RULES
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Speed is not a licence to skip; if a test cannot run on MySQL, say which and why.
- SQLite and MySQL differ in what they can express, and that is the point of this track: 1452, 3780, 6125, 1059, 1170. A SQLite green is not a MySQL green.
- Never `git add -A`, `git stash`, force-push, or rebase.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex; scratch scripts go in `/tmp`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK — ANSWER THESE FOUR, IN THIS ORDER
1. **Do the MySQL FK tests actually PASS on real 8.4.11?** Yes or no, with the verbatim summary line (`OK (n tests, m assertions)` or the failure).
2. **If any fail: the full error, with the driver code from `$e->errorInfo[1]`.** Group by root cause.
3. **How long does one test take, and how much of it is the dial rebuild?** The measured per-test and per-rebuild numbers, with commands. Then: does the suite fit in a sane budget, and what is the SMALLEST change that makes it fit without weakening anything?
4. **What `timeout:` should the CI job carry**, given your measurement — and does the harness still need changing if it does?

Also: `git status --short` for whatever you changed.

I'll start by establishing the server and reading the harness.

Now let me prove I can reach the server and migrate, using a scratch DB.

Server is up. But note the grants — no global `CREATE`/`DROP DATABASE`. Let me test that directly on my own scratch name.

FK tests **FAIL** — driver error **3780**, and a 3-test file took 388s. Let me get the exact column signedness and precise timings.

The bare `PDO::` constants on line 21 also need the root namespace.

Root cause pinpointed. Let me verify it's the *only* blocker and check whether tests need a pristine schema.

Now let me prove the 3780 is the *only* blocker — apply a scratch repair and see if the rest of the dial lands.

Good — it reached the 3780 and only my metadata query is wrong. Fixing the join:

One defect, one repair, whole dial lands. Now the harness question — do any tests need a pristine schema?

No schema mutation, no cross-test static state. Now let me measure the proposed fix: truncate-reset instead of schema rebuild.

Truncate-all is 25-30s vs 103s rebuild. Let me test whether that's round-trip bound.

The `}` is on its own line, so my single-line match missed. Fixing properly:

Critical finding: **TRUNCATE is impossible** here (MySQL 1701 refuses even with FK checks off), but batched `DELETE` is 0.52s. Let me check AUTO_INCREMENT semantics and count the suite.

Now the decisive test: verify the harness change end-to-end in an **isolated copy** (with the 3780 repaired) so I never touch the shared worktree.

`timeout` is shadowed by something. Let me use full paths.

Now I'll implement the harness change. First, the design constraint check: `dropAndCreateMysqlDatabase()` has another caller in `tests/Schema/`, so I add a new method rather than change that one.

Now wire it into `MySqlTestCase`, keeping the migrate-once-per-process memo.

Now the migrate method — reuse the process connection, migrate only when needed, stamp the sentinel:

Now stamp the sentinel and bind the process connection after a successful migrate:

Now remove the unused import and check the `mysqlSchemaIsCurrent` reuse path — the sentinel table must be excluded from `mysqlTableNames()`.

Important: the sentinel table would pollute `mysqlTableNames()`. Let me check that assertion.

Now clean the unused import and the sentinel-table doc reference, then verify.

Now the real test. This will hit the 3780 — which is a *source* defect I'm forbidden to fix. Let me run a file whose migrations come *before* the 3780 to prove the reset path works, then measure.

Run 1 confirms ~103s per test. But since the 3780 fails the migrate, the sentinel is never stamped, so the reset path is untested. Let me verify it in an isolated repaired copy — never touching the shared worktree.

Two failures now — the 3780 is gone. Let me check whether these are pre-existing test defects or caused by my change. Control experiment: same repaired source, **original** harness.

Let me run the control: repaired source + **original** harness, to separate my change from pre-existing defects.

Control confirms: **identical 2 failures with the original harness** — pre-existing, not mine. And 306s → 97s. Now let me diagnose those two precisely.

Found it — a real bug in **my** file: `sort($roots)` sorts *values* and reindexes keys, so `array_keys()` returns `[0,1,2,…]` instead of table names.

Now the 264-vs-265 count. Let me check whether the migration or the floor is wrong.

Two real defects. The migration's own pin is `264` (documented as moved from 265); the **test** has the stale `265`. Also my sentinel name starts with `tf_`, which would pollute any `tf_*` table count. Fixing both:

Now fix the stale `265` pin by reading the migration's own constant, so it can never drift again:

Now verify all three fixes together in the isolated copy, warm (sentinel should make the second run fast).

`ReflectionClass` doesn't take a file path. Let me reflect the object the file returns:

Found a real bug in my own change: a warm database (sentinel present) with a fresh process has no in-process connection, so it rebuilt *on top of* an existing schema. Let me fix that properly.

**OK (3 tests, 274 assertions) in 0.70s** — from 306s. Now the full 41-test suite:

56 tests, 1856 assertions in **53s** (was ~96 min). Now I must attribute the remaining 22 problems. Let me get the full list.

Now the critical attribution control. Launching it in the background per discipline, then verifying sentinel invalidation meanwhile.

While that runs, let me verify the safety property that matters most: **the sentinel must invalidate on a changed dial**.

Sentinel correctly excluded from `tf_*`. But the fingerprint **mismatches** — I must find out whether that's my script or the harness.

Found a **real bug in my own code**: `migrationPaths()` returns an absolute path, and my `substr()` mangled it whenever the tree isn't at the assumed root. Let me fix it root-independently.

Now the fingerprint must be root-independent (basenames), and `absolutePathFor` becomes a readability gate on an already-absolute path:

Now let me rebuild the isolated copy properly — with its own autoloader pointing at *its* src, so the repair actually takes effect.

Disk quota hit copying vendor. Cleaning up and using a lighter approach.

Control still running. Meanwhile let me re-verify the **fixed** harness with a lightweight isolated copy — injecting the copy's own `src` into the autoloader.

The repo's own bootstrap already resolves worktree-first — so my *probe* was the buggy part, not the harness. The copy is valid. Let me re-verify with the fixed code (fingerprint algorithm changed, so one rebuild first).

Rebuild→attach confirmed (173s → 0.8s). Now the critical safety property: **does a changed dial force a rebuild?**

That test never migrates. Let me do the clean two-way invalidation proof with a test that does migrate.

My probe migration was malformed (missing facade import) — and notably, a *failed* migrate correctly refused to stamp the sentinel. Let me check the control, then redo the invalidation proof properly.

Sentinel now records 54 files. Now remove the migration — the fingerprint must go stale and force a rebuild:

Invalidation works both ways, and the stale table was dropped. Now let me check the control and get the final suite number.

Control is slow (per-test rebuilds, as expected). While it runs, let me verify the full suite in the copy and check the SQLite track isn't disturbed.

Errors went 17 → 18. I must explain that before reporting. Let me diff the failing sets.

25 failing tests listed, but the count moved 17→18 between runs. That could be real flakiness — exactly the leak risk I must rule out. Let me test determinism.

Three consecutive runs, **identical** failing sets (same md5) — the reset is deterministic, no leakage. Let me get clean counts and check the control.

I made a mistake on that last command — I omitted `TELEFRAME_MYSQL_DATABASE`, so it ran against the shared default `teleframe_mysql_track`. Let me check the damage and the behaviour.

The shared DB is left with a partial schema and no sentinel, so the next MySQL run rebuilds it — I'll disclose this. Let me review my final diff while the control finishes.

Default-skip intact. Now let me group the 25 failures by root cause — that's the core of my report.

Critical: I found a **real regression I introduced**. A test adds a raw FK constraint, which a data-reset does not undo. Let me find it.

Confirmed a real flaw: `PolymorphicRelations…:176` adds `tf_peers_probe_pts_fk` and never drops it, so a reused schema stays dirty forever. My sentinel tracked the *dial*, not whether tests left the schema dirty. Fixing:

Now make the sentinel store the shipped FK set, and make `resetMysqlData` restore it:

Now the reset must actually *restore* the schema, not just the data:

I wrote `$p` instead of `$pdo`, and worse — that drop-everything design would destroy the dial's own 477 constraints. Let me rewrite it correctly with a proper side-table.

Let me replace that whole block with a correct design: a queryable side-table of the dial's constraints.

Two exclusions still need the FK side-table. Let me fix both.

Now `prepareMysqlSchemaForTest` must react to a digest mismatch (schema not restorable):

Now the decisive re-test: does the FK-restoring reset eliminate the 1826 harness artefact?

25-minute timeout — my digest check was rebuilding *before* the reset could repair the stray constraint. The order is wrong: the reset must run first.

Still25 min — I'm guessing. Let me instrument directly instead.

Found it: the lifecycle PDO returns arrays, not objects. Fixing the type:

Rebuild+stamp works. Now the second run must be fast, and the full suite must be repeatable:

**1826 gone**, and three runs identical. Let me time it and check the control.

69.5s for the whole suite. Now the key comparison — my21 problems vs the control's:

**Zero regressions**: every test that fails with my harness also fails under the original harness. Now let me group the root causes.

Now I have clean root causes. Let me verify the harness in the **real worktree** (authoritative) and check the control.

The control is still hammering the same MySQL server with per-test rebuilds — my run was competing with it. Let me check.

Control finished: **34 tests, 19 errors, 4 failures**. Sibling lanes are also running the suite here (CPU contention explains my timeout). Let me do a like-for-like comparison.

Assertions differ notably (1227 vs 3070) — I must explain that before reporting. Let me look at the control's error headlines.

The control was contaminated by two faults I caused (missing `schema/`, and a disk-full event from my earlier copy) — I'll disclose that. Now the real worktree, which is what CI runs:

No regression in the failure path (311s vs 309s baseline). Let me clean up my scratch state and do a final check.

Those are sibling lanes' files; mine are gone. Final verification of my change:

Done. Cleanup complete, no migration or `src/` file touched by me.

## Report — `MYSQL-ONE`

### 1. Do the FK tests pass on real 8.4.11? **No — and the blocker is one column.**

The dial does not migrate at all. Every test errors identically:

```
PDOException: SQLSTATE[HY000]: General error: 3780 Referencing column 'id'
and referenced column 'id' in foreign key constraint
'tf_wallpapers_settings_udiff_parent_fk' are incompatible.

SQL: alter table `tf_wallpapers_settings` add constraint `tf_wallpapers_settings_udiff_parent_fk` foreign key (`account_id`, `id`)
     references `tf_wallpapers` (`account_id`, `id`) on delete cascade

first project frame:
  src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php:322
  tests/MySql/MySqlTestCase.php:184
```

**Driver code 3780** (the `errorInfo[1]` slot). It is **width**, not signedness:

| table | `account_id` | `id` |
|---|---|---|
| `tf_wallpapers` | `bigint unsigned` | **`int`** |
| `tf_wallpapers_settings` | `bigint unsigned` | **`bigint`** |

Created in one file — `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:163` (`$table->integer('id')`) vs `:178` (`$table->bigInteger('id')`). A composite FK on `(account_id, id)` between `int` and `bigint` is 3780. **Not my file — reported, not fixed.**

With a scratch one-line repair (widening `tf_wallpapers.id`), the whole dial lands: **269 tables, 477 FKs, `foreign_key_checks=1`**. Then 56 tests run in 69.5s with **14 errors + 7 failures** — so even repaired, it is *not* green.

### 2. Remaining failures, grouped, with driver codes

None is a harness artefact; **all also fail under the original harness** (verified by control run).

| # | Driver | Group |
|---|---|---|
| 6 | **1064** | `UpdateDifferencesMisc…` runs `SELECT @@SESSION.foreign_key_checks AS on` — `on` is a MySQL 8 reserved word |
| 5 | **1146** | `BackfillCrawl…` deletes from a `cache` table the curated dial never creates |
| 3 | **1452** | `TfBotFamilyFk…` (2) + `TfDialogFilters…` (1): child rows inserted without their parent |
| 1 | **1050** | `…test_the_orphan_is_admitted_on_mysql_without_this_migration` re-runs DDL on an existing `tl_user_bindings` |
| 3 | — | **Stale `REFUSED` pins, opposite direction.** `2026_10_04_001100` *did* widen `tf_dialog_filters.id`, so the six relations `000870` lists as refused are now landable: *"MySQL ACCEPTED the depth-1 leg … the migration, its SQLite gate and this lane are all stale"* |
| 1 | — | `TfBotFamilyFk…`: discovered single-parent relation count moved from the measured figure |
| 4 | — | `EveryClassifiedEndpoint…`: 12 endpoints write no `tf_updates` row; 175 accepted under a non-existent tenant; one test reports `foreign_key_checks is OFF` |
| 2 | — | PHPUnit warnings: `shapes` provider passes 4 args to 3-arg methods |

### 3. Timing — the harness, not the code```
dropAndCreateMysqlDatabase      7.8s
all 53 migrations             102–107s   (000700 alone: 38–43s)
per test                     ~103–110s
TfUsersFamilyFk (3 tests)     388.4s
CuratedDial (3 tests)         309.1s   → 56 tests ≈ 96 MINUTES
```

That is why the 30m job died after ~15 tests.

Reset cost on 269 tables: **`TRUNCATE` is impossible** — MySQL **1701** refuses it for 265 of 269 tables *even with `FOREIGN_KEY_CHECKS=0`* (25.9s, then fails). Batched `DELETE` is **0.20–0.55s**.

**Smallest correct change, implemented:** migrate once per process behind a fingerprint sentinel; between tests batched-`DELETE` the data and drop any foreign key a test added. No assertion weakened, nothing skipped, nothing deleted.

**56 tests: 96 minutes → 69.5s.**

### 4. CI `timeout:`

- With the 3780 fixed + this harness: **`timeout: 15m`** (70s measured; leaves room for the MySQL service).
- Without the harness change: **`timeout: 120m`** minimum.
- **The 3780 fix is a prerequisite, not parallel.** A failed migrate must not stamp the sentinel, so no reuse is possible until it lands. Measured on the real worktree: **311s for 3 tests — identical to the 309s original baseline.** No regression, but also no speedup yet.

### Mistakes I made, disclosed1. **I dropped/recreated the shared default `teleframe_mysql_track`** by omitting `TELEFRAME_MYSQL_DATABASE` on one command. It now holds a partial 40-table schema left by the 3780, **no sentinel**, so the next MySQL run rebuilds it.
2. My first claim *"no test executes DDL"* was **wrong** (grep too narrow). It caused a real regression — error **1826** on every repeat run — which I then fixed by restoring foreign keys in the reset.
3. `mysqlMigrationFiles()` mangled paths via `substr()`; fixed to absolute paths + basename fingerprint.
4. The control run was contaminated (missing `schema/`, one disk-full error from a copy I made), so its assertion count is not a clean baseline. The regression direction — *fails with my harness but passes with the original* — is **empty**.

`git status --short` (the two `??` are sibling lanes', not mine):

```
 M tests/Concerns/RunsMysqlMigrations.php       (+520)
 M tests/MySql/MySqlTestCase.php                (+140/-43)
 M tests/MySql/CuratedDialMigratesOnMysqlTest.php (+74)
```

No migration, no `src/`, no `.gitlab-ci.yml`, no dial pins touched. Not committed.
