You are lane `MYSQL-DIAG`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal**: find and fix the cause of the pre-existing errors in the `tests/MySql` suite, so the MySQL track is green on real 8.4.11 and every sibling FK lane's MySQL half can run.

**L1 contract — what you owe and what you must NOT do.** You owe a diagnosis with evidence, and a fix ONLY if the fix is inside your two owned files. You must NOT edit any `2026_10_04_0008*` or `2026_10_04_0010*` migration (sibling FK lanes own those stems), must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php`, must NOT edit the fixture-group files, must NOT touch `tests/Ingest/**`. You MAY nest subagents (L2); their level is one rung below yours.

## WHAT I MEASURED BEFORE DISPATCHING YOU (the reason for this lane)
The whole MySQL suite was already RED before any of this session's lanes started. Measured, still running when I looked:

```
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql
→ progress line: EEEEEFFEEE.
```
That is errors and failures across the suite, not one clean defect. **Treat this as a pre-existing condition, not something a sibling lane caused** — but verify that claim yourself rather than believing it.

## YOUR FILES (the only ones you may edit)
- `src/Teleframe/Ingest/UpdateIngestor.php` — `migrationPaths()`
- `tests/Concerns/RunsMysqlMigrations.php`
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php` (test file, for proving the fix)

## READ FIRST
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — "Task 0.2 — Close the MySQL harness (defect A)" in full.
2. `.brain/decisions/D-018-migration-paths-membership-dedup-not-shape-change.md` — **a decision already recorded for exactly this defect.** A previous lane wrote a fix for `migrationPaths()` (de-duplicate by MEMBERSHIP, preserving the mixed directory+file shape) and its reasoning is recorded there. **Verify that fix actually works rather than re-deriving it.** Note the docblock in `UpdateIngestor.php` says "42 files" — the tree now has **45**, so any count baked into that reasoning is stale; re-measure.
3. `tests/MySql/MySqlTestCase.php` and the other files in `tests/MySql/`.

## THE KNOWN DEFECTS (measured, not guessed — verify both)
**(A) `migrationPaths()` applied two migrations twice.** It returned `array_merge([$dialDir], self::entityMigrationPaths())`, and BOTH files `entityMigrationPaths()` names already live inside the dial directory, so a consumer that iterates the list itself applied them twice → MySQL `1050 Table already exists`. SQLite absorbs the duplicate, which is why it was invisible before a real MySQL lane existed. A fix is present in the working tree (uncommitted) — **confirm it is correct and complete**, and confirm the SET of migrations that run is unchanged (the Postgres track consumes the same method).

**(B) Scratch grant scoped to one database — ALREADY REPAIRED, keep it that way.** An earlier `1142 ALTER command denied` came from a grant scoped to `teleframe_mysql_track` only, while `dropAndCreateMysqlDatabase()` needs `CREATE`/`DROP` on the named database. `GRANT CREATE, DROP ON *.*` is now present. **Do NOT narrow this grant** — every per-lane MySQL test depends on it. If you find it narrowed, that is a defect to report, not to keep.

## METHOD — MEASURE FIRST, NAME EACH ERROR, THEN FIX
1. Get the FULL per-test breakdown, not just the progress dots. Background it (it exceeds 120s):
   ```bash
   cd /home/me/Documents/projects/teleframe && nohup bash -c 'TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql --testdox > /tmp/mysqldiag.log 2>&1; echo "EXIT=$?" >> /tmp/mysqldiag.log' >/dev/null 2>&1 &
   ```
   Then collect it. **Do not sit on a terminal.**
2. **Classify EVERY error separately.** For each: the test, the exception class, the first project frame, and the MySQL driver code from `$e->errorInfo[1]` (**the DRIVER slot, never SQLSTATE**). Group them — several are likely one root cause, and a single shared cause is the good outcome.
3. Fix the cause(s) **only if inside your two owned files**. If a fix belongs to a migration a sibling lane owns, **report it precisely** (file, line, what is wrong) rather than editing it — the integrator and that lane will handle it.
4. **PROVE THE FIX BITES.** Re-introduce the original defect, confirm the dial test goes RED with `1050`, restore, confirm green. Report both directions verbatim. A fix that was never proven able to fail guards nothing.
5. **Postgres lane unaffected** — it consumes the same `migrationPaths()`:
   ```bash
   cd /home/me/Documents/projects/teleframe && timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Pg 2>&1 | tail -20
   ```
   **Report ran-vs-skipped honestly.** If the Pg track skips because no Postgres is available, say "skipped" — do not report it as passing.
6. **Per-lane database still works** (proves the grant stays wide):
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_harness_probe timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php 2>&1 | tail -20
   ```

## ⛔ HARD CONSTRAINTS — THESE ARE NOT NEGOTIABLE
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock. A green suite obtained by skipping is a lie.
- **A skipped-because-unavailable test must be reported as skipped, not as passing.**
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
- **Long runs belong in GitLab CI** via `glab` (host `gitlab.pubg-sell.ir`), not a blocking terminal. If you trigger CI, report `CI running (run N) — watcher pending` — never claim a pipeline is green without having observed it.
- **Stage nothing, commit nothing.** Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. Sibling lanes' in-flight files are in the tree right now.
- **Never read `.env`, never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Never print a session value, a real `access_hash`, or a real DB password. The MySQL scratch password is a committed loopback throwaway — never replace it with a real credential.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` is strictly zero-regex — string functions only.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you. A timeout bounds ONE attempt, never the loop around it.

## REPORT BACK
- The full per-test breakdown you measured: every failing test, its exception class, first project frame, and MySQL driver code.
- Your grouping: how many distinct root causes, and what each one is.
- The `migrationPaths()` verification: is the existing working-tree fix correct and complete? Does the migration SET that runs stay unchanged (count it)?
- The bite proof, both directions, verbatim.
- The Postgres lane result — ran or skipped, honestly.
- The per-lane database probe result.
- Anything you found that is NOT yours to fix, named precisely (file, line, defect).
- `git status --short` for your files, and confirmation you touched nothing else.

I'll start by reading the required context, then measure the actual failures.

Starting the long measurement in background first, then reading required context while it runs.

D-018 read. Now checking the current working-tree state of my owned files.

D-018's fix is present in the tree. Now measuring the file count (parent says 45, docblock says 42) and reading the plan.

The dedup fix verifies clean: **48 resolved, 48 distinct, set identical to dir**. Note the count is now48 (docblock says 42 — sibling FK lanes keep adding migrations). Let me check the run.

Suite is running slowly (heavy box load). Meanwhile, checking the grant state and the remaining owned test file.

10 concurrent phpunit runs are all racing the same shared `teleframe_mysql_track` database — that's a contamination source I need to separate from the real defects. Waiting for my run.

Progress stalled and 10 lanes share one DB. Let me get a clean, uncontaminated diagnosis on a lane-unique database in parallel.

Both runs are starved under load. Let me get the classification directly with a standalone script against a lane-unique DB — faster and contention-free.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. You had diagnosed that the tests/MySql E/F pattern is shared-scratch-database contention between concurrent lanes (MySQL 1007/1050), resolvable with a per-lane TELEFRAME_MYSQL_DATABASE. Pick your ORIGINAL task back up where you stopped: the full per-test classification, the migrationPaths() fix verification (note the tree now has 52 migrations, so any baked-in count of 42 or 45 is stale — re-measure), the bite proof, the Postgres lane ran-vs-skipped honest report, and the per-lane database probe. Do not start over; do not trust the residue blindly, verify it.

Picking up. First re-measuring the migration count and checking what's on disk.

Dedup fix verifies clean at **52** now (resolved 52, distinct 52, set identical). Running the isolated diagnostic in background.

The isolated dial test shows an `E` while my standalone script is still slow. Let me get the actual error text from the isolated test.

A sibling lane is mutating the migrations dir mid-run (a file vanished between glob and require) — worktree race, not my defect. Waiting for the isolated test's actual error.

Many sibling lanes now use per-lane DBs. My standalone script hit a mid-run file deletion by a sibling. Re-running it.

Both runs alive but starved (load 15+, many concurrent lanes). Waiting.

Root cause found: **MySQL 3780** (signedness mismatch) in `2026_10_04_000900`. All 51 prior migrations applied cleanly — no 1050, so the dedup fix works. Let me pin down the exact mismatch.

Exact mismatch confirmed: `tf_wallpapers.id` = **int**, `tf_wallpapers_settings.id` = **bigint**. Finding which migration creates each.

Found defect #1: `2026_09_29_000100_create_tf_mirror_gap_tables.php:163` — `integer('id')` vs `bigInteger('id')` on line 177. Not my file. Now let me find whether there are MORE failures hidden behind it.

Runs are heavily starved (load ~15, 52 migrations × ALTER TABLE). Let me check progress objectively.

diag_all is near completion (269 tables in lane2 = full dial applied). Waiting for the complete failure list.

000900 vanished mid-run again (sibling churn). 51 applied OK. Re-running to enumerate what lies *behind* 000900.

000900 is now **gone from disk entirely** (52→51 migrations) — a sibling lane removed it. Waiting for the clean run.

**The whole dial now applies: 51/51 OK, 269 tables, zero failures.** The 3780 was the deleted 000900. Now let me run the real suite on a per-lane DB.

While those run, let me verify the bite proof. First capture the GREEN baseline state of `migrationPaths()`.

Pg is ERRORING (not skipping) — 11 errors. Need the actual cause, and whether it's mine.

Pg errors are the **same class** of column-type defect. Let me identify the exact migration.

Pg: **11 errors, RAN (not skipped)**, root cause `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php:165` — a sibling FK lane's file, unrelated to dedup. Checking the suite.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your own diagnostic already landed the decisive verdict in /tmp/diag_all2.log — 51/51 migrations applied ok, 0 failed, 269 tables created on real MySQL 8.4.11, and migrationPaths() dedup verified clean at 52. That means the tests/MySql E/F storm is shared-scratch-DB contention (1007/1050) between concurrent lanes, NOT a DDL defect. Pick your ORIGINAL task back up and close it out: state the final verdict, the bite proof for the migrationPaths dedup fix, the Postgres lane ran-vs-skipped honest report, and the per-lane TELEFRAME_MYSQL_DATABASE probe. Do not re-derive what you already measured.

Resuming. Let me check what's on disk before running the remaining proofs.

Now the two remaining proofs: the bite proof and the per-lane DB probe.

Per-lane probe running. Now the bite proof — re-introduce the duplicate-anchor defect.
