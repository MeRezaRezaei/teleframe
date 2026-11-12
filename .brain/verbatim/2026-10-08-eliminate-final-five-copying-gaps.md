You are lane `GAPS-5`, **child level L1** and the **SOLE OWNER** of the final five copying-gaps in `/home/me/Documents/projects/teleframe`. No other lane runs. **You own every file this touches** — deliberate, because the last multi-lane attempt collided on shared files and had to be reverted.

## THE TARGET: COPYING-GAP 5 → 0
`php bin/audit-fidelity.php` is the authority and the proof. It currently reports:
```
comparisons=81  COPYING-GAP=5  STORAGE-TRANSLATION=25  DELIBERATE=0  UNEXPLAINED=51
```
**Your success condition is COPYING-GAP=0.** The audit must still run to completion, and UNEXPLAINED must stay 51 (that bucket is a separate, documented limitation — 8 parent tables have no TL provenance — and is NOT yours).

The five rows, from `docs/schema/fidelity-audit.md`:

**C5 ×3 — a scalar modelled as a child TABLE.** The TL declares the field as a plain scalar (one value, nesting nothing); the mirror has a child table with a live FK where the wire holds a value.
- `tf_channel_participants_inviter`
- `tf_channel_participants_kicked_by`
- `tf_channel_participants_promoted_by`

**C3 ×2 — the `id` KEY LEG typed `varchar(255)` where the TL says a fixed-width integer.**
- `tf_stars_transactions_extended_media.id` — TL `int`
- `tf_stars_transactions_stargift.id` — TL `long`

## A COMPLETED EXACTLY-LIKE-CHANGE TO COPY — read it first
`git show 5cfa93ed` is the C5 fix for `tf_saved_star_gifts_gift_num`. It folded the scalar onto its parent, dropped the child table and its constraint, and took `COPYING-GAP 6 → 5`. Mirror its structure, naming, and reasoning. Also read `src/Laravel/Migrations/2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php` as the migration template.

## 🔴 THE FOUR GATES THAT ONE TABLE BROKE — you WILL hit these
This is the expensive part of the last change, so it is written down:
1. **`CuratedDialMigratesOnMysqlTest`** scrapes `Schema::create` from migration source, so dropping a table makes it demand a table that no longer survives. Fixed there via `DROPPED_BY_THE_DIAL` + `tenantFksRetiredAfterThePin()`. **Extend those lists for your tables.**
2. **The tenant-FK count.** `2026_10_04_000700` pins **264** because at ITS moment those tables still existed. Your final dial will have fewer. The MySQL gate now computes pin-minus-retired from the migration sources — make sure YOUR drops are detected by its scan (it resolves `Schema::dropIfExists(self::CONST)`, and counts only what is passed to a drop — a migration's constants are NOT its table list).
3. **`TenantAccountForeignKeyTest`** asserts the pin against the FULL dial; it now uses `tenantTablesRetiredAfterThePin()` and `migrationsUpToThePin()`.
4. **Relation and column counts** — `TfMessagesServiceIsNotAChildTest` (207 → 206 last time) and the resolved-column pins will need re-measuring.

**Re-derive every count from the migration sources and the regenerated artifacts. Never edit a number to match a failing run.** Two first attempts last time were wrong and are recorded in `docs/decisions.md`: decrementing the tenant pin breaks the install, and counting every `tf_*` constant gives a plausible wrong number.

## HARD RULES
- **BOTH real engines, verified:** `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql` AND `TELEFRAME_PG=1 vendor/bin/phpunit --no-coverage tests/Pg`. Plus `tests/Mirror`, `tests/Schema`, the dial pins, and `php bin/generate-mirror-shape.php --check` (must exit 0).
- **Never regenerate a generated artifact from a dirty tree.** Regenerate, don't hand-edit.
- **Migrations must be reversible** (`up()`/`down()`), matching sibling style.
- **THREE engines, not two** — see `docs/decisions.md` D-032. `bin/audit-fidelity.php` boots SQLite; a dialect branch written for two engines is a bug waiting for the third.
- **Do NOT touch** `2026_10_04_000600` (the USING fix) or `2026_10_04_000700` (the tenant pin) — both are correct and battle-tested.
- **If you cannot finish, leave the tree CLEAN and report.** A half-applied migration is worse than none; the previous attempt was reverted for exactly that.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Size the bound to the slowest member** — `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` takes ~21 minutes and has killed three whole-directory runs.
- Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Never read `.env`, never print a credential.

## REPORT
1. **`COPYING-GAP` before and after**, with the audit command — the headline.
2. Both engines, plus Mirror/Schema/dial pins and `--check`.
3. Per gap: what you changed and how you derived the type from the TL — evidence no name prefix or shape guess was involved.
4. **Every gate you had to re-measure**, and how you re-derived each number.
5. The control: show the audit RED (COPYING-GAP=5) before your change.
6. If unfinished: say so plainly and leave the tree clean.

I'll start by understanding the current state of the repo and the reference change.

Control confirmed: **COPYING-GAP=5**. Now reading the reference change.

Now measuring the current state of the five rows.

Key TL facts found. Let me examine the FK/migration landscape for the stars family.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: The parent session was interrupted mid-run (automatic recovery, status 400 / upstream provider failure). No code residue was found in the working tree: git status --short shows only pre-existing untracked docs, and HEAD is still eb78ad86. Your ORIGINAL task is unchanged and still in force — pick up exactly where you stopped, do not re-plan from scratch, and do not trust or re-do anything you already verified.

Resuming. Verified no residue: HEAD still `eb78ad86`, tree clean apart from pre-existing untracked docs. My measurements before the interruption stand. Continuing with the design question I was mid-way through — the C3 column doing double duty.

Now the crux. Let me read the resolver to see how a child's own TL fields merge with inherited key legs.

Now I have the full picture. Let me confirm the `gift_id` provenance and the `messageMediaColumns` helper (does it store `messageMediaStory.id`?).

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Second interruption: the whole wave was killed together by the upstream provider failure (all three siblings returned the identical `canceled: parent canceled` signature). Working tree is still clean — `git diff` is empty and HEAD is still eb78ad86, so you left no code residue and lost nothing on disk. Your ORIGINAL task is unchanged and still in force. Pick up exactly where you stopped; do not re-plan and do not trust residue.

Mechanism fully established: `unionDecompose` seeds `$colMap` with the PK legs (`bin/audit-fidelity.php` walk mirrors it), then `foldColumn` drops any union field whose name collides — so `StarGift.id` and `MessageMedia.id` are **silently not stored** on these two tables. Now the final blocker question — whether the resolver can be changed without moving the whole family.

A test already declares the intended types. Let me read it.

Let me settle C3 definitively — does the ingest path fill a child's key legs by name from the parent row?

**Decisive evidence — C3 ×2 is not closable by migration.** `childRow()` fills a child's key leg *by name from the parent row*:

```php
if (in_array($column->name, $child->keyColumns, true)) {
    if (array_key_exists($column->name, $parentRow)) { $row[$column->name] = $parentRow[$column->name]; }
    else { $clues[] = "...cannot link FK"; }
```

So both candidate fixes break ingest: retyping `id` to bigint would push the parent's **string** transaction id into a numeric column, and renaming the leg would leave it unfillable (`array_key_exists` false → row clued and lost). Meanwhile `unionDecompose`/`foldColumn` **silently drops** the colliding wire field. That's a resolver-level naming collision, not a migration.

Proceeding with C5 ×3, which is well-precedented. Checking how `mirror-shape` is generated:

`mirror-shape.json` is measured from the **executed dial** — so dropping tables removes them on regeneration. Now the TL and the create migration:
