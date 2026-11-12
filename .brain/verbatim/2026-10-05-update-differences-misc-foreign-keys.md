You are lane `FK-F10`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **miscellaneous update-differences family** — the 9 relations spread across `tf_update_differences`, `tf_updates_pts`, `tf_business_chat_links`, `tf_wallpapers`, and `tf_saved_reaction_tags`.

**L1 contract — what you owe and what you must NOT do.** You owe exactly this family, end to end: its SQLite gate, its migration, its MySQL gate, and the verification that proves the gate bites. You must NOT expand into another family's tables, must NOT re-decide the plan, must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the integrator holds those), must NOT touch another family's migration or test. You MAY nest subagents (L2) if a piece splits, and if you do, each child's level is one rung below yours.

## STEP 1 — DERIVE YOUR OWN RELATION LIST (never transcribe it)
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_update_differences$|→ tf_updates_pts$|→ tf_business_chat_links$|→ tf_wallpapers$|→ tf_saved_reaction_tags$"
```
Background it (`nohup … > /tmp/fk-f10-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — the plan, especially "Task 1" and its four rules.
2. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE.** Read it in full, including its docblock, which explains why the legs are the parent's key and why ON DELETE CASCADE is derived.
3. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — the most recently landed sibling; it establishes the per-family link-helper pattern (`transactionLink()`).
4. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — **THE GATE TEMPLATE.** It models the mandatory control half.
5. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL-side pattern, and `tests/MySql/MySqlTestCase.php` for `migratedMysqlConnection()`.

## ⭐⭐ THE HARDEST FAMILY — THE PLAN SAYS SO EXPLICITLY
> **Families 6 and 10** — … family 10 is the **most heterogeneous** (five different join shapes: `(account_id, position)`, `(account_id, seq, position)`, `(account_id, link)`, `(account_id, saved_reaction_tag_id)`, `(account_id, id)`). **Split it further if the helpers do not unify.**

So: **five different join shapes across five parents.** Two consequences you must handle honestly:

1. **The leg-derivation dependency is now satisfied** — `MirrorRelationPlanPrefersParentPositionTest` has landed and is GREEN (measured `OK (4 tests, 120 assertions)`), which is what the `position`-keyed legs needed. **But verify the derivation yourself for your own relations**, especially the four `tf_update_differences_*(account_id, position)` legs: confirm the parent's actual UNIQUE index really covers `(account_id, position)`, read at runtime. The `tf_updates_pts_count(account_id, seq, position)` leg is a three-column join and needs the same proof.
2. **"Split it further if the helpers do not unify"** is a real instruction, not a formality. Attempt the unification first. If the derived legs genuinely do not reduce to one helper shape, **SAY SO and split this lane into sub-lanes (L2 children, one per join shape), reporting the split and why.** A forced single helper that silently coerces different leg sets into one is worse than an honest split — it hides the heterogeneity the plan is warning you about.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside those helpers. **Verify the helper list by reading the migrations that call it — do not trust prose.** The plan flags `differenceLink` and `factKey` as candidate helpers — check whether they exist and cover these shapes; if none covers them, write your own derived helper rather than transcribing legs.
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php`
- `tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php` (MySQL gate)

The stem `000900` is reserved for this family and `000900`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Write the migration through your helper(s).
3. SQLite gate **green**.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY) — and this family's heterogeneous legs are exactly where 6125 hides:
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php 2>&1 | tail -30
   ```
   It must show **all three, per join shape**: a valid child row **lands**; an orphan is **refused with MySQL error 1452 read from `$e->errorInfo[1]`** (the DRIVER slot — never SQLSTATE); and the **control half**: the same orphan with `SET SESSION foreign_key_checks = 0` **lands**. **A family whose MySQL half is missing or vacuous is NOT done.**
6. Report the anti-rot-gate delta: how many relations in your family the gate stopped reporting, broken down per parent.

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
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 9 you were handed.
- **Your heterogeneity verdict**: did one helper unify all five join shapes, or did you split? If split, the split boundary and the mechanical reason, with the sub-lane ids if you nested.
- **Your parent-key evidence per join shape** — the parent's actual UNIQUE/PRIMARY index read at runtime, and your assertion that the derived legs are a subset of it. Especially the four `(account_id, position)` legs and the `(account_id, seq, position)` leg.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing — per join shape.
- The anti-rot-gate delta per parent.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by orienting myself in the repo and reading the required context.

Tree is live with sibling lanes. Let me kick off relation derivation in the background while I read the required context.

The background job started. Now let me read the required context files.

Now the migration template — read in full.

Now the gate template and MySQL patterns.

The derivation run finished. Let me extract my family's relations.

Measured list matches the 9 handed to me — and note the tree-wide total is **97**, not 128, because sibling lanes already landed families. Now let me understand the leg derivation.

Now let me check the candidate helpers the task names, and the parent key shapes in the shipped DDL.

`differenceLink` already exists and points at `tf_update_differences`. Let me read that region carefully.

Critical finding: `differenceLink()` already ships FKs on all four `tf_update_differences_*` children. Yet the gate reports them missing. Let me read the gate's own check.

Let me check an existing probe pattern, then write my own that gives me both the parent-key proof and the actual FK state.

Now let me write my own probe — it must give me the parent-key runtime proof AND the actual FK state per relation.

Timeout units are milliseconds. Let me re-run properly.

Two decisive findings. Let me pin down **why** the shipped `differenceLink` FKs vanished — that determines whether my migration is the right fix.

Decisive: the `differenceLink` FK **never existed** — right after `2026_09_14_200031` runs, `fkTargets=[]`. Let me verify the mechanism and check whether MySQL behaves differently (that would decide my dedup logic).

`compileCreate` *does* handle inline FKs. So the cause is elsewhere — let me measure it directly with a minimal reproduction.

**Measured defect found.** Inline `->foreign()->...->name()` is silently dropped on SQLite; without `->name()` it materialises. Let me confirm the mechanism in Laravel and — decisively — whether MySQL does the same.

**Root cause identified precisely.** `Blueprint::foreign()` tags the command `name = 'foreign'`; chaining `->name('x')` **overwrites that tag**, so `getCommandsByName($blueprint, 'foreign')` finds nothing. Let me confirm MySQL shares the behaviour.

MySQL's `compileCreateTable` ignores foreign commands **entirely** — so the constraints are absent on both engines. Let me confirm empirically on real MySQL, and check sibling suffixes for collision.

MySQL 8.4.11 reachable; `tests/MySql` registered at phpunit.xml.dist:43-44. Longest child is 31 chars → 33-char suffix budget. Now let me shape the fixtures — I need required columns per table.

Now I have everything needed. Let me write the **RED SQLite gate** first, as TDD demands.

Now the critical TDD step — confirm it goes **RED for the right reason**.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: 2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php (501 lines), tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php (1126 lines). NOTE: your MySQL gate tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php was NOT seen on disk — verify and create it. Pick your ORIGINAL task back up where you stopped — the heterogeneity verdict (one helper vs split), the parent-key evidence per join shape, the bite proof, the MySQL 1452 + control half per shape, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your artifacts are on disk, syntax-clean: 2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php, tests/Schema/Mirror/UpdateDifferencesMiscFamilyForeignKeyTest.php, tests/MySql/UpdateDifferencesMiscFamilyFkOnMysqlTest.php. YOUR MIGRATION HAD VANISHED FROM THE DIAL — you were killed mid-bite-proof with it moved to /tmp/000900.moved.php. I restored it from that copy after verifying md5 ee2699f3… against your recorded /tmp/000900.md5, so it is byte-for-byte intact and the dial is 52 again. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables; it is shared-scratch-DB contention (1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f10. On any future bite proof, RESTORE the migration in the same breath. Pick your ORIGINAL task back up — heterogeneity verdict, parent-key evidence per join shape, bite proof, MySQL 1452 + control half per shape, anti-rot-gate delta.
