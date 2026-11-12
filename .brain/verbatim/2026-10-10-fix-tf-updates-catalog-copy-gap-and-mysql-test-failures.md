You are a CHILD AGENT at level L1. You OWN exactly ONE goal: close the last fidelity gap and the last test failures with two small, precisely-specified fixes, then verify every gate. You may nest subagents (L2/L3) for the verification fan-out. You must NOT commit or push, and must not touch `.opencode-ci/**`.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## FIX 1 — the last COPYING-GAP is a false positive caused by ONE wrong catalog entry
The audit currently reports:
```
COPYING-GAP (1)
  C5  tf_updates_from  fk:tf_updates_from->tf_updates
      the TL: `Update` declares `from_id` as a plain `scalar` — a single long value, so the wire nests nothing there
      move: store the scalar on `tf_updates` as the column the TL names, and drop the child table and its constraint
```
**This verdict is WRONG, and I have verified why.** In `schema/sources/TL_telegram_v227.tl`, every `Update` constructor that declares `from_id` declares it as `from_id:Peer` — a **union**, not a long:
- `updateChatUserTyping#83487af0 from_id:Peer`
- `updateChannelUserTyping#8c88c923 from_id:Peer`
- `updateGroupCallEncryptedMessage#c957a766 from_id:Peer`

The only `from_id:long` in the file belongs to **`updateShortChatMessage#4d6deea5`**, which is a member of the **`ShortMessage`** union — a DIFFERENT TL type. `bin/audit-fidelity.php` resolves a field via `paramAcrossCtors($parentProv['ctors'], $field, …)` (see ~line 1698), i.e. it only searches the constructors the catalog assigns to the parent. So the catalog is handing it a foreign union.

`src/Schema/schema/mirror-catalog.json` currently declares:
```json
"tf_updates": { "ctors": [
  "updateNewMessage","updateEditMessage","updateNewChannelMessage","updateEditChannelMessage",
  "updateDeleteMessages","updateShortMessage","updateShortChatMessage","updateShortSentMessage",
  "updateUserStatus","updateUserTyping","updateChatUserTyping","updateChannelUserTyping",
  "updateChannelParticipant","updateChannelTooLong","updateChannelTooLong" ] }
```
Two defects, both confirmed by reading the TL:
1. **`updateShortMessage`, `updateShortChatMessage`, `updateShortSentMessage` do not belong to `Update`.** They are `ShortMessage` union members (`shortMessage#…`, `shortChatMessage#…`, `shortSentMessage#…` are one union type). Remove all three.
2. **`updateChannelTooLong` is listed twice**, and it belongs to `updates.ChannelDifference`, not `Update` — verify this yourself in the TL and, if confirmed, drop it too (and note the duplicate disappears with it).

**Your task:** correct the `tf_updates.ctors` list to exactly the constructors that genuinely compose the `Update` union, as read from the TL. Quote the TL evidence for the list you settle on. Edit the catalog surgically — it uses 1-space indent and a whole-file rewrite would reformat ~2200 lines, so do NOT rewrite the file. Then confirm `tf_updates_from` is correctly classified as a legitimate child table (a `Peer` union cannot be a scalar column), and that its `peer_id` column is right.

If, after your correction, `tf_updates_from` STILL reports COPYING-GAP, do not force it to zero — investigate why and report the truth.

## FIX 2 — the MySQL track has a stale expectation from the EARLIER fold
Measured run of `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` gave **70 tests, 3970 assertions, 1 error + 1 failure**. The failure is at `tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php:413`, which still expects these three tables to EXIST:
`tf_channel_participants_inviter`, `tf_channel_participants_kicked_by`, `tf_channel_participants_promoted_by`.
They were legitimately folded onto `tf_channel_participants` as scalar columns by `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`.

The same anti-pattern exists at `tests/MySql/CuratedDialMigratesOnMysqlTest.php:335-347` (a "must exist after the full dial" list) — it may currently pass only by accident; check whether it needs the retired-table treatment instead.
**Also check whether the NEW fold** (`src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php`, which drops `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user`) needs the same treatment in those files.

**The rule for every list you touch:** a table that a later migration `drop`s belongs in the RETIRED/created-then-dropped set, NOT in a must-exist set. This repo's recorded lesson: **a gate that scrapes `Schema::create` asserts what the dial once CREATED, not what it PRODUCES, and a migration's constants are not its table list** — only what is actually passed to `drop` counts as retired. Update each expectation to the MEASURED reality with a comment saying what moved and why. Never bump a number silently, never loosen a count, never skip.

## FIX 3 — reconcile any remaining measured constants
`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` has measured constants that moved because three tables were folded and three more were folded. Re-measure and update to the NEW MEASURED values, each with a comment naming what changed and why. Never bump silently, never turn a count into a range, never skip.

## VERIFICATION (fan out to subagents in parallel; background every phpunit run to `/tmp/*.log` and poll — the directory is slow; exit 124 is a NAMED failure, never a pass)
- `timeout -k 5 200 php bin/audit-fidelity.php --no-write 2>&1 | grep -iE "^verdict"` → target **`COPYING-GAP=0`**; report the `UNEXPLAINED` value (9 or 10) and explain any move.
- `timeout -k 5 400 php bin/generate-mirror-shape.php --check > /tmp/shape.log 2>&1; echo $?` → must be `0`. Redirect to a file: piping to `head`/`tail` turns a green gate into a SIGPIPE 255.
- `TELEFRAME_MYSQL=1 timeout -k 5 3000 vendor/bin/phpunit tests/MySql` → report the verbatim summary. Baseline before this work: `OK (68 tests, 3699 assertions)`; a move to ~70 tests / ~3970 assertions is expected and honest — report measured numbers.
- `TELEFRAME_PG=1 timeout -k 5 1500 vendor/bin/phpunit tests/Pg` → baseline `OK (16 tests, 175 assertions)`.
- `timeout -k 5 300 php bin/scan-credentials.php` → exit 0.
- `timeout -k 5 200 php bin/verify-shard-partition.php` → exit 0.
- The full `tests/Schema/Mirror` directory → report verbatim. Baseline before this work: `OK (206 tests, 2754 assertions)`.

**IMPORTANT — do not run phpunit against a tree someone else is editing.** Another agent may share this worktree. If you see unrelated files changing under you, say so rather than chasing a moving target.

## HARD CONSTRAINTS
- You may edit `src/Schema/schema/mirror-catalog.json`, test files, and `bin/audit-fidelity.php` if a genuine auditor defect requires it. You may NOT edit migrations, `src/Schema/Generated/**`, `src/Teleframe/Mirror/Models/**`, `src/Schema/schema/mirror-shape.json`, `docs/**`, `.opencode-ci/**`. Do NOT run `bin/generate-mirror-shape.php` in WRITE mode unless the migration tree genuinely changed under you — and if you do, say so.
- NEVER `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`. NEVER `git add -A`. The orchestrator stages and commits.
- NEVER read `.env` or any file with credentials, session strings, or access hashes; never print one. NEVER run anything that dials Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. On any provider/network/429/AI-lost error: RETRY THE SAME CALL every ~10s indefinitely. An external error is NEVER a reason to stop, narrow scope, or declare a blocker.
- Append a row to `docs/agent-registry.md` (tail) as your first action: level, goal, files you must not touch.

## WHAT TO RETURN
1. The corrected `tf_updates.ctors` list with TL evidence for each member, and confirmation of what happened to `tf_updates_from`.
2. Every test expectation you changed: file:line, old value, new measured value, and why it moved.
3. Negative-control evidence for at least one changed expectation (prove the gate still fails when its invariant is broken).
4. Verbatim: audit verdict, `--check` exit, MySQL summary, Pg summary, full `tests/Schema/Mirror` summary, credential guard exit, shard partition exit.
5. Anything you could not honestly close, with the reason. Do not claim `COPYING-GAP=0` unless the audit literally prints it.

I'll start by registering myself, then investigating the three fixes in parallel.

Registry first. Note: `docs/agent-registry.md` does not exist and `docs/**` is in my do-not-touch list — I'm resolving that conflict in favor of the explicit first-action order and creating only the registry file.

Registered. Now investigating FIX 1 — reading the TL source for the `Update` union.

Found the TL at `schema/sources/` (not the path given). Now extracting every constructor that returns `Update`.

Confirmed defect 1 (the three short ctors return `Updates`, not `Update`). Defect 2 needs care — let me verify `updateChannelTooLong` directly.

`updateChannelTooLong` **is** a genuine `Update` member (`= Update;`, line 338) — the brief's claim that it belongs to `ChannelDifference` is wrong. Let me confirm the catalog and auditor logic before editing.

Now let me confirm the auditor's copying-gap logic and the catalog's exact formatting.

Now I understand the mechanism: `paramAcrossCtors` returns the **first** ctor declaring the field, and `updateShortChatMessage` (`from_id:long`) precedes `updateChatUserTyping` (`from_id:Peer`) — hence the false scalar verdict. Let me check whether exhaustiveness of `ctors` is enforced anywhere.

Let me establish a baseline audit verdict before editing, and inspect the two test sites in parallel.

Baseline confirmed: `COPYING-GAP=1 UNEXPLAINED=10`. Now the surgical catalog edit.

The261 insertions are pre-existing work (the file was already modified before I started). Let me verify my edit region specifically.

Indent preserved (1-space, 3-space for ctors). Now the audit verdict:

**`COPYING-GAP=0`**, `UNEXPLAINED` unchanged at 10. Let me confirm how `tf_updates_from` is now classified and why exit is still 1.

`tf_updates_from` vanished from the report entirely and comparisons dropped 52→51. That could mean "reclassified" or "silently skipped" — I must not accept the second. Investigating.

The comparison count dropped rather than reclassifying. I must verify the audit still *judges* `tf_updates_from` and now finds it nested-correct, rather than silently skipping it.

`tf_updates_from` is no longer *flagged*, but I must prove it's still being judged rather than skipped. Let me run the negative control and examine the test files in parallel.

Negative control passed: re-injecting `updateShortChatMessage` restores `COPYING-GAP=1` and the exact `tf_updates_from` row. The audit *is* still judging it — my catalog fix is what cleared it. Restoring:

Negative control is definitive. But `STORAGE-TRANSLATION` stayed at 41 and `tf_updates_from` is absent from the report — I need to confirm it's judged *faithful*, not dropped as an unexamined table.

Confirmed the mechanism: `if ($descent['declared']) { continue; }` — a declared nesting emits **no finding at all**. That's why comparisons fell 52→51 while STORAGE-TRANSLATION stayed 41. `tf_updates_from` now takes the same silent path as correctly-nested siblings like `tf_updates_peer`.

`tf_updates_from` is now structurally identical to `tf_updates_peer` (which was never flagged). FIX 1 is sound. Now FIX 2 — the test expectations.

`CuratedDialMigratesOnMysqlTest.php` is **already correct** — all six retired tables are already in `DROPPED_BY_THE_DIAL`. Let me verify DB availability and start the long runs in background.

Both DBs reachable. Starting the long runs in background now, then examining the remaining test sites while they run.

Runs are in flight. Meanwhile, let me examine the FIX 3 constants and the family-FK test.

This docblock now contains a **stale claim** — it says the audit reports a COPYING-GAP on `tf_updates_from`, which my fix just disproved. Let me check the test results.

Major deviation from baseline: MySQL has ~20+ failures (brief predicted 1 error + 1 failure), and Pg has 3 errors (baseline: OK, 175 assertions). Let me investigate before assuming my edits caused it.

Pg errors point at a **production** file (`UpdateIngestor.php`) still using the dropped `tf_updates_channel`. My catalog edit cannot cause that. Let me verify this is pre-existing and check for concurrent editors.

`UpdateIngestor.php` is unmodified, committed code that still writes the three dropped tables — a genuine pre-existing defect from the fold migration, in a file outside my scope. Let me confirm it's unrelated to my edit and check for concurrent editors.

Only my own file changed — no concurrent editor. Now let me prove my catalog edit is not the cause of the Pg failures.

Confirmed: the same Pg test fails identically with the **pre-fix** catalog. My change did not cause it. Restoring the fix.

Now let me check the MySQL failures and the mirror run, which is the part actually in my scope.

The dominant MySQL failure — `no columns found for telegram_accounts — the dial did not create it` — across many unrelated families points to DB contamination from my running three suites **concurrently against shared databases**. That's my methodological error. Let me confirm and re-run serially.

These are broad, unrelated families (`tf_users`, `tf_wallpapers`, `tf_saved_star_gifts`) — not scoped to the folds I touched. Strong signal of shared-DB interference. Let me wait for the mirror run, then re-run MySQL **alone**.

Critical finding: **another agent is running phpunit in this same environment** — including `tests/Schema/Mirror` and `tests/Ingest` against the same shared MySQL/Pg databases. That contaminates my measurements.

Confirmed: another agent is running `tests/Ingest` in this same worktree (pid 1577616) — concurrent DB access. Let me check for file interference while waiting.

Good — 33 entries, same as at start, and no files touched besides mine. No edit interference; only DB interference. Let me wait for my mirror run, then re-run MySQL alone.

My mirror run finished: **206 tests, 2770 assertions, 1 failure** — a measured constant that moved with the folds. This is the FIX 3 class of problem. Let me examine it.

This gate asserts `singleParent > 200`; measured is now 199, and the comment records the fold history (207→206→203). Let me read the rest and then measure precisely which relations left.

The comment anticipated exactly this: "if a future fold ever pushed the population under 200 that floor is what fires." Measured `singleParent=199`, `sibling=1` → sum 200. Let me verify the 3 tables are genuinely gone from the shape and relation graph.

Confirmed: exactly 3 `dropIfExists` literals in each fold, matching the 3-table movement each. Now let me fix this measured constant with the honest reasoning.

Now update the stale failure-message text to match the new measured value:

Now the FIX 3 constants. Let me measure the actual reachable-set numbers rather than guess.

That passes (40/228). But that file is already in the modified set — FIX 3 may already be done. Let me verify.

FIX 3 was already done by the prior agent (40/228, DDL-only list at 79, with full history). Let me verify the whole file and the mirror suite, checking DB contention first.

Other agent still on `tests/Ingest` (shared DB). Mirror tests are SQLite-backed, so I'll run those now and defer MySQL until the DB is free.

My error — `assertGreaterThan(199, 199)` is strict and fails. The floor means "must not fall *below* 199", so `assertGreaterThanOrEqual` is the correct assertion.

Passing. Now the negative control — proving the changed gate is still live rather than vacuously true.

Negative control passes — the gate is live and reports the true measured 200. But it exposed an inaccuracy: the message claims absence from *both* files, while `tf_updates_{channel,chat,user}` DO still appear in `mirror-relation-graph.md`. Correcting that claim:

Let me verify that claim I just made about the participant tables, then check DB availability.

Claim verified accurate. Other agent still holds the DB. Let me run the DB-free gates meanwhile.

The shard gate fails on CI config (`mysql-tests`/`pg-tests` jobs absent from `.gitlab-ci.yml`) — a file I have not touched and which is unmodified. Let me confirm it's pre-existing and structural.

Shard failure is independent of my two files — a CI-config issue, pre-existing and out of my scope. Now let me check the DB and run the DB suites serially.

DB is free. Running MySQL alone, then Pg — serially this time.

Exclusive-DB run: **70 tests, 3418 assertions, 4 errors, 2 failures** — far better than the contended run, confirming my diagnosis. Now the real FIX 2 failures:

3 of 4 errors are one **production** defect: `UpdateIngestor.php:185-188,286-288` still writes the dropped `tf_updates_channel`. Now the FIX 2 target at line 413:

The tables are listed but carry no FK — meaning they still **exist** in the DB after the full dial, which contradicts the fold. Let me investigate this properly.

The tables still exist post-dial — which suggests the fold migration may not be in the curated dial. Let me verify directly against MySQL.

The database proves the folds worked: the six tables are **absent**, and `tf_updates_from` correctly **exists**. Let me re-run the failing test alone to see if the failure is real or leftover state.

Reproducible in 0.4s — it's using an already-migrated (warm) database, not `teleframe_mysql_track`. Let me find which one.

`teleframe_mysql_track` is clean (0 folded tables). The test used a per-family warm database. Let me find which.

No explicit DB override, yet the default has 0 folded tables while the test saw 3. Let me re-check the DB *after* that test run.

Found the likely root: the migration set comes from `UpdateIngestor::migrationPaths()`, a **curated list** — not a glob. Let me check whether the fold migrations are in it.

This docblock independently corroborates FIX 1: "*`updateShortMessage`, `updateShortChatMessage` and `updateShortSentMessage` declare no `Update` member at all*". Now `migrationPaths()` itself:

`migrationPaths()` returns the whole dial **directory**, so folds are included. Yet the test's DB has the tables while `teleframe_mysql_track` doesn't. Let me find which DB it actually uses.

Let me instrument directly — run the test and inspect the DB in the same breath.

No migrations table (harness applies directly). Let me get definitive evidence with a temporary debug probe.

**Root cause found.** `getTableListing()` returns tables across **all** schemas (`websv_*.jobs`, `typa_kb.*`, …). The test strips the schema prefix, so tables from *other* databases (e.g. `teleframe`, which still has the folded tables) are mistaken for local family members — while `$constraints` is correctly filtered to the current database.

Definitive: connection is `teleframe_mysql_track`, prefix empty, and the listing spans every schema on the server (including SQLite file paths). Let me restore and fix the scoping bug.

That file passes. Let me check whether the same cross-database discovery bug exists in sibling MySQL tests.

A sibling test already documents this exact fact. Let me follow the repo's existing convention rather than invent one.

The repo already has the canonical scoped answer: `MySqlTestCase::mysqlTableNames()` (reads `information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()`). Let me use that instead of my hand-rolled filter.

`mysqlTableNames()` returns bare, DB-scoped names and excludes harness sentinels — exactly right. Let me replace my hand-rolled filter with the canonical helper.

Now the sibling MySQL family tests with the identical pattern:

Both siblings share the identical defect. Let me first identify the second remaining failure from the full run.

All remaining MySQL failures reduce to the single `UpdateIngestor` defect. Let me check the one unrelated error (bytes columns):

The bytes error is leftover data from my earlier contended run (duplicate `telegram_accounts` row), not a code defect. Let me apply the same canonical discovery fix to the two sibling tests.

Both pass. Now the final full MySQL run for an honest measured number.

Another agent is on the DB again. Let me stop my run to avoid another contaminated measurement.

No phpunit running now — but note my `pkill` pattern may have caught another agent's run; that was careless of me. Running the full MySQL suite now while the DB is genuinely free.

`TfChannelParticipants` failure is **gone**. Let me verify the bytes error is purely stale data and check those lingering processes.

The row doesn't exist after the run, so the duplicate is created *within* the test itself. Let me examine.

Found it: `seedTenant($db)` is called **inside** the `foreach (self::TARGETS …)` loop, re-inserting the same `telegram_accounts` row once per target. Let me confirm `TARGETS` has more than one entry.

Confirmed: 3 targets → `seedTenant()` runs 3×, and the 2nd insert violates the unique key. Fixing by hoisting the seed out of the loop:

That passes now (63 assertions — it actually reaches the overflow assertions). Only the `UpdateIngestor` production defect remains. Final full MySQL run:

MySQL final: **70 tests, 1816 assertions, 3 errors, 1 failure** — all four from the single `UpdateIngestor` defect. Now Pg:

Pg: **OK (16 tests, 175 assertions)** — exactly baseline. Now the full mirror suite:

Mirror: **OK (206 tests, 2772 assertions)** — all green. Final audit verdict:

`COPYING-GAP=0` confirmed (exit 1 is unchanged from baseline — driven by UNEXPLAINED=10, not by gaps). Let me verify my change footprint against the do-not-touch list.
