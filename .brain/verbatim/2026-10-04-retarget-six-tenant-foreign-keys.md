You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE slice: **retarget the six wrong tenant foreign keys.** Do not widen it. Do not spawn subagents (you may NOT).

# Read first
`docs/decisions.md` entry **D-005** (around line 386) — it is the measured decision record for this work and it names your slice explicitly. Read the whole entry; it contains verbatim MySQL evidence you must not re-derive.

# The defect you are fixing (measured, not hypothetical)

Six shipped constraints point `account_id` at `telegram_accounts.**id**` (the app row id) instead of `user_id` (the Telegram user id):
`tf_channel_participants`, `tf_channel_updates`, `tf_update_differences`, `tf_update_routing`, `tf_update_state`, `tf_updates`.

The engine writes the **Telegram** user id (`TeleframeClient.php:113` documents `accountId` as the Telegram user ID). So with `telegram_accounts.id = 1` and `user_id = 1724372757`, these six REFUSE every real engine row — measured `ERROR 1452 … REFERENCES telegram_accounts (id)`. They are dormant ONLY because `ShippedStoreSchema` boots sqlite with `PRAGMA foreign_keys` OFF.

**This is more urgent than the 265 missing tenant constraints**, because an absent constraint is a missing net while a wrong one is an active hazard. D-005 says so explicitly and you should hold to that ordering.

# Your deliverable

One new additive migration that retargets these six constraints so they reference `telegram_accounts(user_id)` — or drops them, whichever the measurement in step 3 proves correct. Do not edit any existing migration to do it.

**CRITICAL ORDERING CONSTRAINT from D-005, measured and one-way:** `tf_*.account_id` is `BIGINT UNSIGNED` and `telegram_accounts.user_id` is currently signed `BIGINT`. MySQL refuses that pair with `ERROR 3780 … are incompatible`, and it refuses at **DDL time**, so a retarget cannot land until the parent is unsigned. A separate lane is delivering the parent fix as its own additive migration. **You therefore CANNOT complete a working retarget in this task.**

So scope yourself honestly, in this order of preference:
1. **If the parent fix is already merged when you start** (`grep` the migrations for an unsigned `user_id` change), do the full retarget.
2. **Otherwise**, deliver the RED test that proves the six refuse a real engine row under an enforcing connection, plus a decision-ready analysis of which of the two dispositions (retarget vs drop) is correct and what each costs — and STOP, reporting that the retarget is blocked on the parent migration. A reported blocker with evidence is a SUCCESS. A migration that cannot apply is a FAILURE.

Read D-005's evidence for the disposition question rather than guessing: it measured what a retarget does to a real row, and it names `tf_accounts` as a possible eventual target (note: nothing in `src/` creates a `TfAccount` row today, so it is not usable yet).

# Files you own
- `src/Laravel/Migrations/2026_10_04_000200_retarget_tenant_foreign_keys.php` (create — or do not create it, per the branch above)
- your new test under `tests/Schema/Mirror/` (truthful name, e.g. `TenantForeignKeyTargetTest.php`)
- the two dial pins IF you actually add a migration: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are currently 34 with 34 files on disk. Move BOTH by the same amount, reason in EACH test's OWN comment, never delete a pin, and verify the on-disk count matches. **If you do not add a migration, DO NOT touch the pins.**

**Do NOT edit** any existing migration, any file in `src/Schema/Mirror/`, `docs/decisions.md`, `tests/Schema/Mirror/RelationConstraintTestCase.php`, or `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php`. Use `RelationConstraintTestCase::enforcingConnection()` — read it, use it, do not edit it.

## A standing warning about scope
Three previous lanes on this plan drifted into editing files they did not own, producing work that had to be salvaged and re-verified. Every drift so far turned out to be a genuine finding, so if you find a real defect outside your slice: **REPORT it, do not fix it.** One narrow slice done properly beats three findings plus a mess.

# Hard constraints
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **TDD, RED not optional.** Never weaken an assertion, never `markTestSkipped` to get green, never delete a test to pass.
- **A comment carrying a wrong number is a defect** — only publish numbers you measured, with the command.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. Use sqlite fixtures via `ShippedStoreSchema`, and a scratch MySQL database you create and drop if you need the real engine.
- Zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.

# Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/RetargetSixTenantFks`, LEVEL L2, rung execute, parent L0 orchestrator, your artifacts, start time, timestamp of that first action.

# Shared worktree etiquette
A sibling lane is working in the same repo concurrently. Stage explicit paths; NEVER `git add -A` (an earlier orchestrator mistake swept unrelated files into a commit). Never `git reset`/`checkout`/`stash`/`clean`. On `git: index.lock exists`, wait and retry.

# Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · if you added a migration: `timeout -k 5 120 php bin/generate-relation-graph.php` then `--check`, and commit the regenerated file.

# Report back
Registry line · which branch you took and why · RED output · measured evidence for the disposition you chose (or the blocker, with the verbatim error) · the test and proof it bites · pin values IF you added a migration · all gate lines with failures named · commit SHA · any defect you found outside your slice, reported not fixed.

I'll start with the registry gate, then read D-005.

Registry line appended. Now reading D-005.

MySQL 8.4.11 available (same version D-005 measured). Running one focused scratch probe for the blocker + disposition.

Now writing the RED test.

Fixing the literal-`\n` defect in my own failure message, then proving the gate is green-able.

Gate is green-able (6/6 land, 6/6 fabricated refused). Recording that in the docblock.

Pins untouched (34 files / 34 pins, consistent). Normalizing my registry line to the table format.

Six, confirmed in both files and repo-wide. Committing explicit paths only.

Committed as `4912c00a`. A sibling lane's in-flight file (`2026_09_29_000100_create_tf_mirror_gap_tables.php`) stayed unstaged and out of my commit.

## Registry
`docs/agent-registry.md` — `| 2026-10-04T10:51:45+02:00 | open_code/RetargetSixTenantFks | L2 | execute | L0 orchestrator | tests/Schema/Mirror/TenantForeignKeyTargetTest.php (RED gate; NO migration created — parent fix not merged, ERROR 3780), pins untouched | … |`

## Branch taken: **2 — RED gate + blocker**, because the parent fix is NOT merged
`grep -n "user_id" src/Laravel/Migrations/ | grep -iE "unsigned|change|unique"` → only `tl_user_bindings` lines; no `2026_10_04_000100_add_unique_user_id_and_tenant_fks.php` on disk. `telegram_accounts.user_id` is still `bigInteger('user_id')->nullable()` (signed) at `2026_09_09_000201_create_telegram_accounts_table.php:28`. So **no migration was created** and **pins were not touched** (34 pins / 34 files on disk, consistent).

## RED output (real, current)
```
Tests: 677, Assertions: 24833, Failures: 1, Skipped: 2.
FAILURES!
1) …TenantForeignKeyTargetTest::test_a_real_engine_row_must_land_in_each_of_the_six
+'tf_updates' => 'SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed … values (1724372757, 1, 0, updateNewMessage))',
+'tf_update_routing' => … (1724372757, 1, 0, updateNewMessage, 501558149)
+'tf_update_state' => … (1724372757, 7, 3, 1758000000, 1, 0)
+'tf_channel_participants' => … (1724372757, -1001234567890, 501558149, channelParticipant)
+'tf_channel_updates' => … (1724372757, -1001234567890, 0, updateNewChannelMessage)
+'tf_update_differences' => … (1724372757, 0, updates.differenceEmpty)
```
All six refuse the engine's own value. (A first run showed `Errors: 20` — a sibling lane's uncommitted `2026_09_29_000100` file mid-edit; it cleared on re-run, unrelated to my slice.)

## The blocker, verbatim from MySQL 8.4.11, scratch DB `tf_scratch_retarget` (created + dropped; nothing else opened)
```
=== STEP 3: RETARGET while the parent is signed ===
ERROR 3780 (HY000) at line 27: Referencing column 'account_id' and referenced column 'user_id' in foreign key constraint 'updates_account_fk' are incompatible.
=== STEP 8: reverting the parent while the retargeted FK lives ===
ERROR 3780 (HY000) at line 43: Referencing column 'account_id' and referenced column 'user_id' in foreign key constraint 'updates_account_fk' are incompatible.
```
**Disposition (freshly measured, agreeing with D-005): RETARGET, not drop.**
- shipped shape, real engine row → `ERROR 1452 … REFERENCES telegram_accounts (id) ON DELETE CASCADE`
- after `MODIFY user_id BIGINT UNSIGNED NULL` + `UNIQUE(user_id)` → retarget lands; real engine row **ACCEPTED** (`rows_after_real_engine_row = 1`); fabricated tenant `1234567890` **REFUSED** `ERROR 1452`; `ON DELETE CASCADE` → 1 row to 0.
- Drop is therefore wrong (D-005 measured it admits orphans, including a fabricated tenant); retarget is the only correct *and* enforced disposition. It is blocked purely on the unsigned parent, and the ordering is one-way.

## The test, and proof it bites (not a typo, not unreachable green)
`tests/Schema/Mirror/TenantForeignKeyTargetTest.php` (463 lines), extends `RelationConstraintTestCase` and uses `enforcingConnection()` unedited. Four tests: the RED gate; a control asserting each table declares exactly one `telegram_accounts` FK and that the **app row id 1 is admitted** (so a *dropped* constraint cannot pass the gate); a fabricated-tenant refusal test (6/6 refused, message-matched on `FOREIGN KEY constraint failed`); and a pin on the signed parent column. Proof the green is reachable — scratch probe with the six re-pointed at `user_id` on sqlite at `PRAGMA foreign_keys = 1`: **`6/6` real engine rows LANDED, `6/6` fabricated tenants refused, `0` rows left after parent delete**. So the failure is the wrong column, not an illegal fixture. `grep -n "foreign('account_id')"` over both create migrations → exactly 6, matching the docblock.

## Gates
- `vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` → `Tests: 677, Assertions: 24833, Failures: 1, Skipped: 2` — the single failure is the intended RED gate; nothing else red.
- `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`
- relation-graph regen: **not run** — no migration added and no `src/` file changed.

## Commit
`4912c00aa87359f4c2ccf5243f25485f21e71c1b`

## Defects found outside my slice — reported, not fixed
1. **Blocking:** the retarget cannot be delivered until the parent migration lands. Any lane that writes `2026_10_04_000200` before then ships a migration that **cannot apply on MySQL** (`ERROR 3780`), while passing sqlite — the exact silent hazard D-005 warns about. Order is forced.
2. The sibling lane's `2026_09_29_000100_create_tf_mirror_gap_tables.php` was mid-edit in the shared worktree and made a full-suite run report 20 spurious errors. Not mine; worth a heads-up to whoever owns it.
3. `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php` `down()` (`:54-65`) drops `tf_update_state` and the routing/child tables but not `tf_update_differences`, `tf_channel_participants`, `tf_channel_updates` (those live in the other file) — worth confirming each is dropped by its own owner migration, not by me.
