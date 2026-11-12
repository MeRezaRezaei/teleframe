You are lane `RESIDUE-RECONCILE`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| RESIDUE-RECONCILE | L1 | audit, verify and land-or-fix the uncommitted residue of the interrupted B lane | see the path list below | <UTC timestamp> | running |`

## THE SITUATION
An earlier lane (`B-residue` in the registry) died mid-task and left **uncommitted work in the shared tree**. Its work is usually GOOD and usually UNTESTED. Your job is to reconcile it, not to re-do it and not to trust it.

**Measure the residue first — do not trust this list, it may have grown:**
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 5 30 git status --short
timeout -k 5 30 git diff --stat
```

As last measured, the residue is:
- `src/Schema/Mirror/MirrorFactWriter.php` (M) — a large docblock correction plus, possibly, logic
- `src/Schema/Mirror/MirrorTableResolver.php` (M) — a docblock correction (a re-measured claim about empty-base entries)
- `tests/Backfill/CrawlReachesMessageIdOneTest.php` (M) — **−701 lines**
- `tests/Backfill/MultiEndpointHistoryLandsTest.php` (M) — **−669 lines**
- `tests/Backfill/CrawlToMessageIdOneCases.php` (?? new)
- `tests/Backfill/MultiEndpointHistoryLandsCases.php` (?? new)
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (M)
- `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php` (?? new)
- `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` (?? new)
- `docs/agent-registry.md` (M — many lanes append here; leave other lanes' rows alone)

**The two Backfill files shrinking by ~700 lines each while two new `*Cases.php` files appear is a REFACTOR: the test bodies were extracted into case files.** That is a dangerous shape — the classic failure is that the extraction silently dropped assertions. **Your first job on those two is to prove nothing was lost**: diff the extracted cases against the removed test bodies and account for every assertion.

## THE RECOVERY SEQUENCE (do these in order)
1. **Build-check every dirty file.** Half-written files are common in a dead agent's residue.
   ```bash
   timeout -k 5 30 php -l src/Schema/Mirror/MirrorFactWriter.php
   timeout -k 5 30 php -l src/Schema/Mirror/MirrorTableResolver.php
   for f in tests/Backfill/*.php tests/Schema/Mirror/FabricatedMediaKeyTest.php tests/Schema/Mirror/RejectedRowCostsOneRowTest.php tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php; do timeout -k 5 30 php -l "$f"; done
   ```
2. **Run the covering checks.** Green means the residue is not a regression; red means decide keep-or-revert per file, never wholesale.
   ```bash
   timeout -k 10 400 vendor/bin/phpunit --no-coverage tests/Backfill
   timeout -k 10 400 vendor/bin/phpunit --no-coverage tests/Schema/Mirror
   ```
   (Measured just now on the untouched tree: `tests/Backfill` is **OK (46 tests, 234 assertions)** with the residue already applied — so that half is already green. Confirm it yourself.)
3. **Hand-check the safety-critical properties BY HAND.** A dead agent wrote no tests, so nothing has proven them. Specifically verify by reading the code:
   - `MirrorFactWriter`'s changed docblock claims a **MEASURED survey**: "270 tables, 7 of which declare a unique index beyond their primary key … and NONE of those 6 tables is named by mirror-catalog.json, whose 36 tables every production caller feeds." **Verify that number yourself** — execute the migrations and count. The comment says a previous version carried an unreproducible number (92) and that the property was re-surveyed. A docblock carrying an unmeasured number is a defect (D-013). If the new number is also wrong, correct it and say so.
   - `MirrorTableResolver`'s comment claims a re-measurement: "It was TWO empty-base entries then (tf_bot_infos, tf_message_medias); the widening gave tf_message_medias a `peer_id` base, so ONE now, and it declares a `key`". Verify the count and the claim that the single remaining entry declares a key.
   - `RejectedRowCostsOneRowTest` is described in `MirrorFactWriter`'s comment as the gate that "executes the migrations and fails the day a catalogued table gains a second unique index". **Prove that gate bites** — temporarily break the premise and watch it fail, then restore.
4. **Report a per-file verdict**: KEEP-AS-IS, KEEP-WITH-FIXES (say what), or REVERT (say why). Do not delete a test to pass. Do not weaken an assertion. Never `markTestSkipped` to reach green.

## THE MySQL FILE
`tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php` is new and unverified. Run it:
```bash
TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=tf_b_residue timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php
```
**You use `tf_b_residue` and nobody else may** — `MySqlTestCase::dropAndCreateMysqlDatabase()` DROPS whatever name it is given and twenty lanes share one scratch server. Scratch account `teleframe_track`@`127.0.0.1`, throwaway password committed in `tests/Concerns/RunsMysqlMigrations.php`; `sudo mysql` works over the socket; MySQL 8.4.11 on 127.0.0.1:3306. **Never read `.env`. Never print a session value or a real credential.**

**A lane named `MYSQL-HARNESS-REPAIR` is concurrently fixing two measured defects in the shared harness** (the dial is applied twice because `UpdateIngestor::migrationPaths()` returns the migrations dir PLUS the two entity files that also live inside it → `1050 Table already exists`; and the scratch grant is database-scoped so a per-lane DB name is refused with `1142 ALTER command denied`). If your MySQL run fails with either, that is the KNOWN concurrent defect, NOT your test: record it, verify the SQLite half, and **retry the MySQL half at the end of your task**. Never work around it by editing `tests/MySql/MySqlTestCase.php` or `tests/Concerns/**`.

## FILES YOU OWN (and only these)
- `src/Schema/Mirror/MirrorFactWriter.php`
- `src/Schema/Mirror/MirrorTableResolver.php`
- `tests/Backfill/**`
- `tests/Schema/Mirror/FabricatedMediaKeyTest.php`
- `tests/Schema/Mirror/RejectedRowCostsOneRowTest.php`
- `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php`
- your own row in `docs/agent-registry.md` (append only — never rewrite other lanes' rows)

**⚠️ A CONCURRENT LANE IS EDITING `MirrorFactWriter.php` AND `MirrorTableResolver.php` RIGHT NOW** — lane `B-residue` was re-dispatched, or the `TEST-FIX-*` lanes touch the same seam. Before you edit either file, re-read it and check `git diff` for changes that appeared while you were working. **If you find another lane's changes in a file you were about to edit, DO NOT overwrite them — report the conflict precisely (file, what changed, whose) and limit your edit to a minimal, surgical change.** Coordinate by report, not by collision.

Do NOT touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — single-file hot spot, integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012 — never regenerate from a dirty tree), `src/Laravel/Migrations/**`, `src/Schema/Mirror/EndpointCoverage.php`, `src/Schema/Mirror/MirrorRelationPlan.php`, or `tests/Ingest/**`. **Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean` — twenty lanes share this worktree and `git checkout --` would destroy a live lane's work.**

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.**
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- D-010: a hand-fixed instance proves the sweep was INCOMPLETE. D-013: every number carries the command that produced it.

## REPORT BACK (paste real output)
- The measured residue as YOU found it (`git status --short` + `git diff --stat`), including anything not in my list.
- `php -l` result for every dirty file.
- `tests/Backfill` and `tests/Schema/Mirror` verbatim summary lines.
- **The assertion-accounting proof for the two Backfill extractions**: how many assertions existed before, how many exist now, and how you established that none were dropped.
- **Your independent verification of the two docblock numbers** (the 270/7/36 survey, and the ONE empty-base entry), with the commands and the real values. If a number is wrong, say so and correct it.
- The `RejectedRowCostsOneRowTest` bite proof (broken premise → red → restored).
- The MySQL result: verbatim summary line, or the exact known-harness error if blocked.
- A per-file verdict table: KEEP-AS-IS / KEEP-WITH-FIXES / REVERT, with reasons.
- Any conflict you found with a concurrent lane, and exactly how you avoided clobbering it.
- Anything that contradicts this task description — say so plainly.

I'll start with the mandatory first action — the registry row — before reading anything else.

Residue measured — matches the brief plus extras. Appending my registry row now (first action):

Registry row done. Now step 1 — build-check every dirty file:

All clean. Now I'll run the covering checks in the background while I do the assertion accounting:

First grep was mangled by shell quoting. Redoing cleanly:

Static assertion counts match exactly per-kind. Now the harder proof — that the *extracted* bodies are byte-equivalent to the removed ones:
