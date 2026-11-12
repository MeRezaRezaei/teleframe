You are lane `MRP-VERIFY`, level L1, in the teleframe repo (/home/me/Documents/projects/teleframe, git branch `main`). Parent: teleframe-L0. Rung: EXECUTE + VERIFY (plan `docs/superpowers/plans/2026-10-05-endpoint-coverage-and-mysql-truth-v2.md`, Task 0.3).

## FIRST ACTION — before reading anything else
Append a registry line to the tail of `docs/agent-registry.md`:
`| MRP-VERIFY | L1 | execute+verify: MirrorRelationPlan parent_position leg derivation fix | src/Schema/Mirror/MirrorRelationPlan.php + tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php | teleframe-L0 | <iso> | <iso> |`
Then work.

## You own EXCLUSIVELY
- `src/Schema/Mirror/MirrorRelationPlan.php` (modify)
- `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php` (new — write it if absent)

READ-ONLY, DO NOT EDIT: `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` — it is the anti-rot gate; never edit its expectations.

NEVER touch dial pins or `docs/schema/mirror-relation-graph.md` — the integrator owns those. NEVER `git add -A` / `git commit`. Other lanes share this worktree.

## CRITICAL — the current state
I measured at HEAD `cda787a9`:
- `git status --short` shows `src/Schema/Mirror/MirrorRelationPlan.php` is NOT modified. A previous session claimed it was "modified, uncommitted"; that claim is FALSE. The tree does not have the fix.
- The gate currently names **129** relations, including the false positive `tf_messages_reply_markup_rows_buttons(...) → tf_messages_reply_markup_rows`.
- So YOUR JOB IS TO WRITE THE FIX AND ITS TEST from scratch, not to "verify" existing work. Start from `git diff src/Schema/Mirror/MirrorRelationPlan.php` (expect empty) and read the file.

## The defect
`tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) → tf_messages_reply_markup_rows` is refused DELIBERATELY by migration `2026_10_04_000800`, and correctly so: `src/Laravel/Migrations/2026_09_14_299999_*` already ships the right constraint (`tf_reply_markup_buttons_row_fk`) and its own comment says the button's `position` "must never be joined here".

`MirrorRelationPlan`'s leg derivation picks the button's index WITHIN the row (i.e. treats the button's own `position` column as the join key) instead of the row it hangs under. So the anti-rot gate reports a relation as missing that is already correctly constrained. A false positive is WORSE than silence because it teaches you to ignore the gate.

`MirrorRelationPlan` lives under `src/Schema/` — regex is allowed there but prefer string functions. Zero-regex is mandatory in `src/Core/**` and `src/Teleframe/**`; this file is under `src/Schema/` so `preg_*` is permitted by the allow-list, but use the simplest thing that works and match the file's existing style.

## Steps
1. Read `src/Schema/Mirror/MirrorRelationPlan.php` in full. Understand how it derives the join legs for a single-parent relation, and how it prefers columns.
2. Write `tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`. RED first — confirm it fails for the RIGHT reason (it must name `tf_messages_reply_markup_rows_buttons`).
3. Implement the fix: when a candidate child column is named `position`, and a sibling column naming a parent (`parent_position`-style) exists on the same child row, PREFER the parent-position leg. Read the sibling/naming conventions actually present in `src/Laravel/Migrations/*` before choosing the exact rule — derive it, do not transcribe.
4. `timeout -k 10 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php 2>&1 | tail -20` — count the tests/assertions YOURSELF from the output; do not report any pre-existing registry claim.
5. PROVE THE CONTROL: back the file up (`cp`), `git checkout -- src/Schema/Mirror/MirrorRelationPlan.php` back to HEAD, confirm the test goes RED naming `tf_messages_reply_markup_rows_buttons`, then restore your fix from the backup and confirm GREEN. Report both.
6. **THE BEFORE/AFTER RELATION DIFF — this is the deliverable.** Produce both files and report both lists:
   - BEFORE: `cp src/Schema/Mirror/MirrorRelationPlan.php /tmp/mrp-fixed.php && git checkout -- src/Schema/Mirror/MirrorRelationPlan.php && timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" | sort -u > /tmp/relations-before.txt; wc -l /tmp/relations-before.txt`
   - AFTER: restore `/tmp/mrp-fixed.php`, re-run the same pipeline into `/tmp/relations-after.txt`.
   - Then `diff` them and report: (i) which relations DISAPPEARED — must be EXACTLY the false positive, nothing else; (ii) whether ANY relation APPEARED — if one appeared that is a REGRESSION, the fix is wrong. Report it rather than shipping a fix that invents obligations. Also record the two counts: BEFORE must be 129, AFTER must be 128.
   - IMPORTANT: back up your fixed file FIRST and restore it reliably — do not leave HEAD's version in the tree.
7. Wider check: `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema 2>&1 | tail -25`. Baseline was 353 tests / 1 failure (the deliberately-red anti-rot gate). Your change must not introduce ANY new failure. If it reduces the gate's failure, say so; if it adds one, fix it.
8. `php -l src/Schema/Mirror/MirrorRelationPlan.php` and `php -l tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`.

## Constraints
- TDD; the RED step is not optional. A test that was supposed to be red and came back green guards nothing — find out why.
- Never weaken an assertion, never skip to reach green, never delete a test.
- Every command carries a real timeout. Exit 124 is a named failure you report.
- An external error is never a stop condition — retry the same call about every 10 seconds.

## Return
Report: (a) your test's own count/assertions as measured, (b) RED-with-HEAD-version and GREEN-with-your-fix verbatim, (c) the FULL before/after relation diff — the exact disappeared relations and any that appeared, (d) the two counts 129/128, (e) the `tests/Schema` totals, (f) `php -l` results, (g) confirmation that the fixed file is what is now in the tree.

I'll start with the registration gate, then work the task.

Note: the test file already exists as untracked (`?? tests/Schema/Mirror/MirrorRelationPlanPrefersParentPositionTest.php`) — I own it and will verify/invert it as needed. Registering first.
