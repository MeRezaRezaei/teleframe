You are lane `MRP-LEG-FIX`, level **L1**, in the Teleframe repo at `/home/me/Documents/projects/teleframe`.

FIRST ACTION (before reading anything else): append one row to `docs/agent-registry.md` in the existing table format:
`| MRP-LEG-FIX | L1 | fix the MirrorRelationPlan leg-derivation false positive | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | <UTC timestamp> | running |`

## THE GOAL
The plan `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md` Phase 4 Task 4.1 built `src/Schema/Mirror/MirrorRelationPlan.php`, which classifies declared mirror relations by REFLECTION over the executed DDL. `docs/superpowers/plans/2026-10-04-fk-family-worklist.md` records, in its section "THE 129th RELATION — DEFERRED, AND IT IS A DEFECT IN THE PLAN", that the class has a **known false positive**:

> `tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows` — this one is **refused deliberately** by `2026_10_04_000800`, and the refusal is correct: `2026_09_14_299999` already ships the right constraint (`tf_reply_markup_buttons_row_fk`), and its own comment says the button's `position` "must never be joined here". `MirrorRelationPlan`'s leg derivation picks the button's index *within* the row rather than the row it hangs under, because it does not prefer a `parent_position` sibling. **So the remaining work is in `MirrorRelationPlan`, not in a migration.**

**A report that is a false positive is worse than silence, because it teaches you to ignore the gate.** Fix the derivation.

You do NOT commit. The orchestrator's integrator lane commits everything.

## THE REAL PROBLEM, STATED PRECISELY
When deriving a child's FK legs from its parent's key, the class currently picks the parent's positional/index column when one is available. For a `…_rows_buttons` child, the correct join is to the **grandparent key** — the button joins the ROW via the row's own key, and the button's `position` is its index *inside* that row, not its identity. The fix is to prefer a **`parent_position`-style sibling column** on the child: when the child carries a column naming its parent's position/key, that leg wins over the parent's local index column.

**Read the actual code and the actual DDL before deciding.** Read at minimum:
- `src/Schema/Mirror/MirrorRelationPlan.php` — especially `candidateLegs()`, `isPolymorphic()`, `typeColumns()`, `columnsOf()`.
- `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — see how it deliberately REFUSES this relation and what it says about it.
- `2026_09_14_299999` (find it with `ls src/Laravel/Migrations/ | grep 299999`) — the migration that already ships `tf_reply_markup_buttons_row_fk`. Read its comment about `position` "must never be joined here".
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` and the reply-markup table creation migration, to see the real column names.

**A second `MRP-legderivation` attempt already ran on this repo and its row is in the registry. Its residue may still be in the tree.** Check `git status --short` and `git diff src/Schema/Mirror/MirrorRelationPlan.php` before you start — if there is uncommitted work in your files, that is a RESUME, not a fresh start: build-check it (`php -l`), read it, keep what is good, fix what is not, and say in your report what you inherited.

## TDD — THE RED STEP IS NOT OPTIONAL, AND IT MUST BE RED FOR THE RIGHT REASON
1. Write `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` FIRST. It must assert that `tf_messages_reply_markup_rows_buttons` is NOT reported as an unconstrained single-parent relation, AND that the plan still reports the relations that genuinely ARE missing (so the test cannot pass by the class returning nothing at all — assert a non-zero count of real single-parent relations too, or the test is vacuous).
2. Run it. Confirm it is **red**, and that the failure names THIS relation. A test that was supposed to be red and came back green guards nothing — find out why before continuing.
3. Fix `candidateLegs()` (or whatever the real seam is) so a `parent_position`-style sibling leg is preferred.
4. Re-run: green.
5. **Prove the gate bites:** temporarily revert your fix, confirm the new test goes red naming the relation, restore. Paste both outputs.

## THE CRITICAL REGRESSION CHECK — DO NOT SKIP THIS
Run the FULL Phase 4 gate before and after, and diff the relation lists:
```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 600 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 \
  | sed -e 's/\x1b\[[0-9;]*m//g' | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u > /tmp/mrp-before.txt
wc -l /tmp/mrp-before.txt
```
(Do this BEFORE you edit, and again AFTER.) **Your fix must remove the false positive WITHOUT removing a genuine obligation.** If your fix drops real relations from the list, you have silenced the gate — which is the exact failure the work-list warns about. Report the before/after counts and the full set difference (`diff /tmp/mrp-before.txt /tmp/mrp-after.txt`).

Note: nine sibling FK-family lanes are running concurrently and are landing real migrations, so the list will ALSO shrink legitimately from their work. **Distinguish the two causes in your report**: relations that vanished because a sibling landed a migration (expected) versus relations that vanished because of YOUR change (a defect, unless you can justify each one individually).

## FILES YOU OWN (and only these)
- `src/Schema/Mirror/MirrorRelationPlan.php`
- `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` (new)
- your own row in `docs/agent-registry.md`

**Do NOT touch any other file.** In particular do NOT touch `tests/Schema/MySqlDialPortabilityTest.php` or `tests/Schema/ShipDialGoldenTest.php` (the dial pins — single-file hot spot, integrator owns them), `docs/schema/mirror-relation-graph.md` (generated; D-012 — never regenerate from a dirty tree), any file under `src/Laravel/Migrations/`, `tests/MySql/**`, or `tests/Ingest/**`. Do not run `git add`, `git commit`, `git stash`, `git checkout --`, or `git clean` — nine lanes share this worktree.

## GLOBAL CONSTRAINTS
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a NAMED FAILURE you report, never a silent retry.
- **ZERO REGEX in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.** Your file is under `src/Schema/`, so regex IS allowed there — but prefer string functions anyway, and never add a regex to a file under `src/Core/` or `src/Teleframe/`.
- Never `markTestSkipped` to reach green. Never weaken an assertion. Never delete a test.
- Every number you publish carries the command that produced it (D-013: commit messages are not evidence).

## REPORT BACK (paste real output)
- What you inherited from the prior attempt, if anything.
- The exact mechanism of the false positive, in one paragraph, naming the method and the lines.
- Your fix, and why it does not silence any genuine obligation.
- RED before / GREEN after for your new test, verbatim.
- The migration-revert control output.
- `/tmp/mrp-before.txt` and `/tmp/mrp-after.txt` counts plus the full `diff`, with each removed relation attributed either to a sibling lane's landed migration or to your change.
- Anything that contradicts this task description — say so plainly.

I'll start with the registration gate — my first action before reading anything else.

Registry file exists and is being appended to by many lanes. Note: `MirrorRelationPlan.php` is **not** in the dirty list and my new test does not exist — prior attempt left no residue in my files. Registering first.

Registered. Now the **BEFORE baseline** (must precede any edit) plus reading the code.

Baseline captured: **129 relations**. Note already: the task description names `candidateLegs()`, `isPolymorphic()`, `typeColumns()`, `columnsOf()` — **none of those exist**. Reading the migrations now.

The buttons table has a **`parent_position`** column. Reading both migrations' relevant sections and the DDL.

Now let me verify the actual DDL columns and confirm the false positive is in the baseline list.

`parent_position` exists in **exactly one table** across all migrations — so a parent-position-preference fix is narrow by construction. Reading the exact DDL.

Full picture confirmed. Let me check the gate's comparison logic and verify `parent_` columns are globally unique to this one case.

Neither is a mirror DDL column — the rule is safe. Reading the gate test for the connection idiom and conventions.

Now writing the **RED test first**.

Now the **RED step** — it must be red and name this relation.

**RED for the right reason** — the diff shows `parent_position` vs `position` and names the relation. Now the fix.

Now replacing `intersect()` with the parent-named-leg derivation:

Adding the class-docblock record of the correction, then re-running.

**GREEN**: 4 tests, 151 assertions. Now the control — a *true* revert to the committed original, to prove the gate bites.

Control proved: reverted → **3 failures naming the relation**; restored → green. Now the **AFTER** baseline and the critical regression diff.
