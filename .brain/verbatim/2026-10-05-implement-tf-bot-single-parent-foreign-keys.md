You are lane `FK-F5`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **`tf_bot_*` family** — the 19 relations spread across FIVE parents (`tf_bot_infos`, `tf_bot_infos_description`, `tf_bot_inline_results`, `tf_bot_apps`, `tf_attach_menu_bots`).

**L1 contract — what you owe and what you must NOT do.** You owe exactly this family, end to end: its SQLite gate, its migration, its MySQL gate, and the verification that proves the gate bites. You must NOT expand into another family's tables, must NOT re-decide the plan, must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the integrator holds those), must NOT touch another family's migration or test. You MAY nest subagents (L2) if a piece splits, and if you do, each child's level is one rung below yours.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — the plan, especially "Task 1" and its four rules and family-specific hazards.
2. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE.** Read it in full, including its docblock, which explains why the legs are the parent's key and why ON DELETE CASCADE is derived.
3. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — the most recently landed sibling; it establishes the per-family link-helper pattern (`transactionLink()`).
4. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — **THE GATE TEMPLATE.** It models the mandatory control half.
5. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL-side pattern, and `tests/MySql/MySqlTestCase.php` for `migratedMysqlConnection()`.

## STEP 1 — DERIVE YOUR OWN RELATION LIST (never transcribe it)
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_bot_infos(_description)?$|→ tf_bot_inline_results$|→ tf_bot_apps$|→ tf_attach_menu_bots$"
```
Background it (`nohup … > /tmp/fk-f5-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## ⭐ FAMILY-SPECIFIC HAZARD — TWO DIFFERENT JOIN SHAPES IN ONE FAMILY
The plan names it and you must verify it yourself:

> **Family 5** — two join shapes: `(account_id, id)` for the `tf_bot_*` parents, `(account_id, bot_id)` for the two `tf_attach_menu_bots_*`. Route each through the helper that matches it; **if none covers `bot_id`, leave those two out with a reason.**

So this family is NOT uniform, and treating it as uniform is the failure mode. Specifically:
- `tf_attach_menu_bots_icons(account_id, bot_id) → tf_attach_menu_bots`
- `tf_attach_menu_bots_peer_types(account_id, bot_id) → tf_attach_menu_bots`

These two join on `bot_id`, not `id`. **Read `MirrorRelationPlan` and the migrations that define `tf_attach_menu_bots` to establish what the parent's actual key is** — do not assume `bot_id` is unique on the parent. If the parent has no UNIQUE index over `(account_id, bot_id)`, MySQL will refuse the DDL with **6125**, and the correct action is to **leave those two relations out, record the mechanical reason, and report it** — NOT to add a unique index (that would be widening/narrowing a key, forbidden by rule 2 below).

Your migration will therefore need helpers for the two shapes, or one helper that dispatches on the derived leg set. Either is fine — what is forbidden is a transcribed leg list.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside those helpers. **Verify the helper list by reading the migrations that call it — do not trust prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php`
- `tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/TfBotFamilyFkOnMysqlTest.php` (MySQL gate)

The stem `000850` is reserved for this family and `000850`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Write the migration through your helper(s).
3. SQLite gate **green**.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY):
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfBotFamilyFkOnMysqlTest.php 2>&1 | tail -30
   ```
   It must show **all three**: a valid child row **lands**; an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot — never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. **A family whose MySQL half is missing or vacuous is NOT done.**
6. Report the anti-rot-gate delta: how many relations in your family the gate stopped reporting.

## HARD CONSTRAINTS
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds immediately after the flags, sized to that command's real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex. `tests/` may use regex.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** If a test encodes a defect, fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock.
- **A gate must prove it can fail.** Every negative assertion ships with its control half.
- **A fix to an already-shipped migration lands in a NEW file.** Check `git cat-file -e <tag>:<path>` first.
- **Stage nothing, commit nothing.** Never `git add -A`, never `git commit`, never `git stash`, never force-push, never rebase. Lanes share one worktree and sibling lanes' in-flight files are in the tree right now.
- **Never read `.env`, never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Never print a session value, a real `access_hash`, or a real DB password.
- **A new `tests/` directory must be registered in `phpunit.xml.dist`** or `tests/Concerns/TestSuiteRegistrationTest.php` fails. You are adding to the EXISTING `tests/MySql/`, which is registered — verify rather than assume.
- An external error (429, quota, dropped stream, tool timeout) is **NOT a stop condition** — retry the same call with the same arguments about every 10 seconds. Only a human or your parent may stop you. A timeout bounds ONE attempt, never the loop around it.

## REPORT BACK
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 19 you were handed.
- **Your verdict on the two `bot_id` relations**: did they land, or were they left out — and if left out, the mechanical reason with the evidence (what the parent's actual key/UNIQUE index is, read at runtime).
- Your link helper(s): names and how each derives its legs.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing.
- The anti-rot-gate delta.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by reading the required context files in order.

Now let me extract my family's relations from the measured gate output.

19 relations, matching the handed count. Two join shapes confirmed. Now the critical question — the parent's actual key for `tf_attach_menu_bots`.

`tf_attach_menu_bots` has `primary(['account_id','bot_id'])` — so `bot_id` IS the parent's own PK column. Let me verify at runtime and read the gate templates.

Now let me probe the runtime facts I need for the report — the parent's actual key and every leg set.

Measured: `tf_attach_menu_bots` PK is `(account_id, bot_id)` **unique** — so `bot_id` IS a parent PK column, not a plain column. No 6125. Let me measure the name budget.

Budget confirmed: longest family table 34 chars, `_bot_parent_fk` → 48, well under 64. Now the SQLite gate **first** (RED step).

Found it — a mismatched quote on the `assertNotContains` message.

Now the **RED step** — the gate must go red naming the absent constraints, before the migration exists.

RED confirmed, but 6 of 10 are "file not found" — red for the *wrong* reason. Let me check the head, then create the migration in stub form so the RED names the absent constraints.

Now the migration — I'll create it in stub form first (constants + helper + discovery, `up()` adding nothing) so the RED names the **absent constraints**, then enable the loop.

Now the **true RED** — migration exists but creates no constraints yet:

The blocker is a **sibling lane's** file, not mine. Let me confirm.

Confirmed: sibling lane FK-F10's file has **zero `use` statements** while referencing `Migration`, `Schema`, etc. — their defect, blocking my shared dial. Let me survey the blast radius and write the MySQL gate meanwhile.

Now the MySQL gate.

Sibling `000900` still broken. I won't edit their file — I'll validate my own logic now via a probe that boots the dial minus that one broken file, so I don't burn a cycle when they land their fix.

My `up()` is still the stub — enabling the loop now (that was the intended next step).

One `foreign(` call, inside the helper. Now re-run the probe to validate the real loop:

Behaviour is correct on both shapes. The "own constraints: 0" is a probe artifact — SQLite records no constraint names (as the templates document). Let me count by parent instead.

The probe count is a red herring; the authoritative check is the gate itself. Let me check the sibling blocker status.

The sibling fixed their `use` statements. The dial is bootable again — running the full SQLite gate.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php (1091 lines), tests/MySql/TfBotFamilyFkOnMysqlTest.php (745 lines). NOTE: your migration file may not have landed yet — check whether src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php exists (442 lines was seen by the parent, so verify). Pick your ORIGINAL task back up where you stopped: the bot_id two-relation verdict, the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

All three artifacts landed and are syntax-clean. Let me verify the migration's `up()` is the real loop (not my earlier stub) and check the interrupted run's log.

The real loop is in place. The interrupted run actually completed green before the cancel: **`OK (10 tests, 159 assertions)`**. Re-running to confirm on the current tree.

GREEN confirmed on the current tree. Now the **bite proof** — move the migration out, expect red naming the absent constraints, restore, expect green.

Bite proof RED confirmed (6 errors + 3 failures). Let me capture the control-half failure text, then restore.

Restored. Confirming green again post-restore:

Bite proof complete in both directions. Now the mandatory MySQL acceptance.

`Unknown database` — the shared track DB was dropped, likely racing sibling lanes. The plan sanctions a per-lane database name; I'll use one and retry.

Still running — the MySQL dial (265+ ALTERs) is slow. Waiting.

First test errored. Letting it finish to see all three.

The loopback throwaway is a committed constant, so I can use it to inspect what the run is actually doing.

It's actively migrating (269 tables, sibling lanes also on the server). Progressing, not hung.

My run hit the 900s timeout (exit 124) — a named failure. The server is contended by 4+ sibling lanes each running a full dial. Let me check the load and get the real error.

The `E` on the first test is a real bug, not just slowness: I call `seedTenant()` once per witness in the loop, and the second insert violates `telegram_accounts`' primary key. Fixing.

Also need the parent deleted before the next shape re-seeds it (both parents share `account_id`+`id` coordinates):

Different parent tables, so no collision. Let me verify syntax and run the MySQL lane with a realistic timeout (load17, 4 sibling dials concurrent).

While that runs, let me measure the anti-rot-gate delta — the count before/after my family.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your artifacts are on disk, syntax-clean: 2026_10_04_000850_add_tf_bot_family_foreign_keys.php, tests/Schema/Mirror/TfBotFamilyForeignKeyTest.php, tests/MySql/TfBotFamilyFkOnMysqlTest.php. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables. It is shared-scratch-DB contention (MySQL 1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f5. WARNING: a sibling was killed mid-bite-proof and left its migration out of the dial; if you move yours out, RESTORE it in the same breath. Dial is 52. Pick your ORIGINAL task back up — the bot_id two-relation verdict is the key open item, plus the bite proof, MySQL 1452 + control half, and anti-rot-gate delta.

All three artifacts present, migration in the dial, stash empty (my bite proof restored cleanly). Checking the interrupted MySQL run.

Both backgrounded runs survived the cascade. The anti-rot gate finished — let me extract my family's delta.

My family's delta is **19 → 0**. The total97→15 includes sibling lanes too. Let me confirm precisely.

Anti-rot delta confirmed: **19 → 0** for my family. The 15 remaining belong to other families (`tf_dialog_filters`, `tf_update_differences`, etc.) — none are mine.
