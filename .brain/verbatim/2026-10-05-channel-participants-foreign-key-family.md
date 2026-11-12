You are lane `FK-F6`, **child level L1** of the L0 orchestrator in the repo `/home/me/Documents/projects/teleframe`. You own **ONE goal end to end**: land real single-parent foreign-key constraints for the **`tf_channel_participants` + `tf_channel_updates` family** — the 9 relations across those two parents.

**L1 contract — what you owe and what you must NOT do.** You owe exactly this family, end to end: its SQLite gate, its migration, its MySQL gate, and the verification that proves the gate bites. You must NOT expand into another family's tables, must NOT re-decide the plan, must NOT move the dial pins, must NOT regenerate the relation graph, must NOT `git commit`, must NOT edit `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the integrator holds those), must NOT touch another family's migration or test. You MAY nest subagents (L2) if a piece splits, and if you do, each child's level is one rung below yours.

## STEP 1 — DERIVE YOUR OWN RELATION LIST (never transcribe it)
```bash
cd /home/me/Documents/projects/teleframe && timeout -k 10 900 vendor/bin/phpunit --no-coverage \
  --filter test_every_single_parent_relation_has_a_real_constraint \
  tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u \
  | grep -E "→ tf_channel_participants$|→ tf_channel_updates$"
```
Background it (`nohup … > /tmp/fk-f6-relations.log 2>&1 &`) if it exceeds 120s. If your measured list DIFFERS from the table, **use yours and say so explicitly in your report** — a hand-fixed instance proves the sweep was incomplete, never that the table was right. Note the tree is live: sibling lanes are adding migrations concurrently, so re-measure rather than trusting any number you were handed.

## READ FIRST (in this order — do not skip)
1. `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md` — the plan, especially "Task 1" and its four rules.
2. `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **THE TEMPLATE.** Read it in full, including its docblock, which explains why the legs are the parent's key and why ON DELETE CASCADE is derived.
3. `src/Laravel/Migrations/2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — the most recently landed sibling; it establishes the per-family link-helper pattern (`transactionLink()`).
4. `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` — **THE GATE TEMPLATE.** It models the mandatory control half.
5. `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — the MySQL-side pattern, and `tests/MySql/MySqlTestCase.php` for `migratedMysqlConnection()`.

## ⭐ A NOTE ON A DEPENDENCY THAT IS NOW SATISFIED
The plan originally sequenced this family behind a leg-derivation fix in `MirrorRelationPlan` (`tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`), because both legs key on `position`. **That fix has now landed and its test is GREEN** (measured: `OK (4 tests, 120 assertions)`), and `MirrorRelationPlan::fromConnection()` is what `singleParent()` is built from — so this family is unblocked. **Still verify the derivation yourself for your own relations**: these legs are three-column joins `(account_id, channel_id, user_id)` and `(account_id, channel_id, position)`, so confirm the parent key is genuinely unique over that exact column set. Read the parent tables' definitions rather than assuming.

## THE FOUR RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND
1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through a link helper **you define in your own migration**, which takes the relation `MirrorRelationPlan` produced and derives the legs itself — so join columns and the on-delete rule live in exactly one place. `grep -n 'foreign(' ` your file must find calls ONLY inside that helper. **Verify the helper list by reading the migrations that call it — do not trust prose.** Note the plan flags `participantLink` and `channelUpdateLink` as the family's candidate helpers — check whether they exist and cover your shapes; if none covers them, write your own derived helper rather than transcribing legs.
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with unwidened children produces children whose `id` resolves to no parent — a NEW inconsistency, worse than the uniform state it replaced. If a relation cannot be constrained without a key change, **leave it out, record the mechanical reason, and report it.** Do not ship a key change.
3. **Every negative assertion ships with a control half** — the same operation run through a path where the constraint is absent, required to behave differently. `TfMessagesFamilyForeignKeyTest` is the template; copy its structure.
4. **Discover, do not transcribe.** Derive the relation list from the gate. Never hand-write table names into the migration.

## YOUR ARTIFACTS
- `src/Laravel/Migrations/2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php`
- `tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php` (SQLite gate)
- `tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php` (MySQL gate)

The stem `000860` is reserved for this family and `000860`-range stems are yours alone.

## METHOD — TDD, AND THE RED STEP IS NOT OPTIONAL
1. Write the **SQLite gate first, and confirm it goes RED for the RIGHT reason** — it must name the absent constraints. A test that was supposed to be red and came back green guards nothing; find out why if that happens.
2. Write the migration through your helper.
3. SQLite gate **green**.
4. **PROVE IT BITES** — move the migration file out of the directory, confirm the gate goes red naming the absent constraints, restore, confirm green again. Report BOTH results verbatim.
5. **MySQL acceptance is MANDATORY.** SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), or 1170 (TEXT in a PRIMARY KEY) — and a three-column leg on a parent that lacks a matching UNIQUE index hits 6125, which is the live risk here:
   ```bash
   cd /home/me/Documents/projects/teleframe && TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php 2>&1 | tail -30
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
- Your measured relation list and count, plus the exact command. Say explicitly if it differed from the 9 you were handed.
- **Your parent-key evidence**: for both the three-column `(account_id, channel_id, user_id)` join and the `(account_id, channel_id, position)` join, what the parent's actual UNIQUE/PRIMARY index is, read at runtime — and your assertion that the legs are a subset of it.
- Your link helper's name and how it derives the legs.
- The RED-first evidence, the green evidence, and the **move-it-out bite proof** (both directions, verbatim).
- The MySQL 1452 result with the `$e->errorInfo[1]` value you read, AND the control half landing.
- The anti-rot-gate delta.
- Any relation you deliberately left out, with the mechanical reason.
- `git status --short` for your three files, and confirmation you touched nothing else.

I'll start by registering myself, then derive my own relation list.

Registered. Now the derivation (backgrounded, since the box is heavily oversubscribed) and the required reading in parallel.

My measured list matches the 9 handed. Now let me verify the parent keys and the helper situation.

Both candidate helpers exist. Reading the parent create migration in full.

**Parent keys are the PRIMARY keys themselves** — and the helpers already exist. Let me read the gate to see why it still reports these as missing.

Critical question: `participantLink`/`channelUpdateLink` already ship these constraints. Let me measure whether they actually exist after migration.

**Major finding**: the parent keys ARE the derived legs exactly (PRIMARY KEYs), and the 9 constraints are genuinely absent — `participantLink`/`channelUpdateLink` exist in the shipped create migration but their constraints do not survive into the executed schema. Let me understand why.

Let me identify precisely which migration dropped them, and read the plan in parallel.

I have everything. Writing the SQLite gate first (RED step).

Now the RED step — confirm it fails for the RIGHT reason.

While RED runs, writing the migration through its own derived helper.

RED is genuine — and it caught a fixture bug of mine (a TEXT column cast to int). Fixing that.

SQLite gate is **GREEN (10 tests, 122 assertions)**. Reading the rest of the sibling MySQL gate to match its pattern.

Now the MySQL gate, covering both join shapes.

Confirmed: sibling lanes share the default MySQL database — my run was clobbered by a concurrent `DROP DATABASE`. Re-running on a lane-isolated database, as sibling lanes do.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded to this lane. Your artifacts are on disk and syntax-clean: 2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php (469 lines), tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php (1094 lines), tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php (588 lines). Pick your ORIGINAL task back up where you stopped — finish the parent-key evidence for the three-column and position joins, the bite proof, the MySQL 1452 + control half, and the anti-rot-gate delta. Do not start over; do not trust the residue blindly, verify it.

Resuming. Let me assess what's on disk and what the MySQL run produced.

MySQL run still in flight (`E E E` so far). Waiting for it — the bite proof must not move the migration file while a MySQL run is reading the dial.

Diagnosed: my MySQL failures are **not mine** — three *sibling* migrations currently refuse on MySQL with 3780, killing the whole-dial migration before my family is reached. Let me confirm the exclusion set and get my family's acceptance measured in isolation.

Now measuring MY family's MySQL acceptance in isolation (excluding only the three sibling migrations that refuse).

MySQL acceptance is proven (1452 in the DRIVER slot, both shapes). Two probe checks failed — but that's a bug in my **throwaway probe**: it used the server-level `$pdo` (no database selected, so `DATABASE()` is NULL) for two `information_schema` queries. My shipped test correctly uses the Capsule connection everywhere. Fixing the probe and re-running, plus the anti-rot delta concurrently.

Anti-rot delta measured: **0 relations from my family remain**. The probe crashed on a sibling lane's temporary stash file in the migrations dir — tightening the file filter and re-running.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second parent-turn failure (status 400); the cancel cascaded again. Your three artifacts are on disk, syntax-clean: 2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php, tests/Schema/Mirror/TfChannelParticipantsFamilyForeignKeyTest.php, tests/MySql/TfChannelParticipantsFamilyFkOnMysqlTest.php. IMPORTANT NEW FINDING: the tests/MySql E/F storm is NOT a DDL defect — /tmp/diag_all2.log proves 51/51 migrations apply clean on real MySQL 8.4.11, 0 failures, 269 tables. It is shared-scratch-DB contention (MySQL 1007/1050). Use a per-lane TELEFRAME_MYSQL_DATABASE=teleframe_fk_f6. WARNING: a sibling was killed mid-bite-proof and left its migration out of the dial; if you move yours out, RESTORE it in the same breath. Dial is 52. Pick your ORIGINAL task back up — finish the parent-key evidence for the three-column and position joins, the bite proof, MySQL 1452 + control half, and anti-rot-gate delta.

Resuming. Checking the probe result.

My migration is in place; dial clean. Note: `000900` was **already absent** when probe 3 globbed — a sibling left its migration out mid-bite-proof (not my file, not my scope). Waiting for the probe.
