You are lane `C5-GIFTNUM`, **child level L1** and the **SOLE OWNER** of the C5 change in `/home/me/Documents/projects/teleframe`. No other lane is running. **You own every file this change touches** — that is deliberate: the previous attempt used three lanes, they collided on shared files, and the integrator had to revert a half-applied 23KB migration that turned MySQL red.

## THE DEFECT — audit row C5, verbatim
```
C5  tf_saved_star_gifts_gift_num   fk:tf_saved_star_gifts_gift_num->tf_saved_star_gifts_gift
    the TL: `StarGift` declares `num` as a plain `scalar` — a single int value, so the wire
    nests nothing there
    ours: a live foreign key on [account_id,id] makes `tf_saved_star_gifts_gift` the parent
    of a row, so a child TABLE exists where the wire holds a single value
    move: store the scalar on `tf_saved_star_gifts_gift` as the column the TL names, and drop
    the child table and its constraint — the wire has no object there to store
```

## THE AUTHORITY — read it yourself, do not take my word
- `schema/sources/TL_telegram_v227.tl` — `StarGift` declares `num` as a plain scalar. The wire holds ONE int value and nests nothing.
- `src/Schema/schema/mirror-catalog.json` — already declares this correctly: the `SavedStarGift` subtree lists `gift_num => INTEGER NOT NULL` among its `children`, i.e. **a value, not a 1:N**.
- Contrast with `collection_id => 1:N child` in the same subtree, which IS a genuine `Vector<int>` and must stay a table.

**The catalog already tells the truth. The migration is what fabricates the table.**

## YOUR JOB
1. **Fold `gift_num` onto `tf_saved_star_gifts_gift` as an `INTEGER` column** (nullable or defaulted — the TL makes it a conditional flag field, `flags.19?int`, so match what the sibling flag fields on that table already do rather than inventing a policy).
2. **Drop the child table `tf_saved_star_gifts_gift_num` and its foreign key constraint.**
3. **Make the write path actually write the folded column**, or the fold is inert — a column nothing populates is decoration. Find the writer (likely `MirrorFactWriter` / `MirrorFieldDecomposer`) and prove a row lands.
4. Update anything that enumerates the table — a resolver, a generated model list, a manifest — so nothing still expects the dropped table.

## HARD CONSTRAINTS
- **BOTH engines, verified: `TELEFRAME_MYSQL=1 vendor/bin/phpunit --no-coverage tests/MySql` (real 8.4.11) AND `TELEFRAME_PG=1 vendor/bin/phpunit --no-coverage tests/Pg` (real Postgres).** Also `vendor/bin/phpunit --no-coverage tests/Mirror tests/Schema` for the catalog/DDL gates, and `php bin/audit-fidelity.php` MUST still run to completion — it currently reports 82 comparisons / 6 COPYING-GAP / 51 UNEXPLAINED, and C5 should leave that set.
- **If you cannot finish, leave the tree CLEAN and report.** A half-applied migration is worse than none — the previous attempt was reverted for exactly this. Partial work with a green-sounding report is the worst outcome available.
- **Every migration must be reversible** (`up()`/`down()`), matching sibling migrations in `src/Laravel/Migrations/`.
- **Never regenerate a generated artifact from a dirty tree.**
- **Do NOT touch** `2026_10_04_000600` (the USING fix, committed at 66ed903f) or `2026_10_04_000700`. They are correct and battle-tested; see D-032 for why the dialect handling there matters.
- Every published number measured by you, with the command. Never transcribe from this brief.
- Every command carries a real timeout. Exit 124 is a NAMED failure you report. **Size the bound to the slowest member — `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` takes ~21 minutes and has killed three whole-directory runs.**
- Do not `git commit` — the integrator commits. You MAY nest L2 subagents.
- Never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`. Never read `.env`, never print a credential.

## REPORT
1. What you changed, file by file.
2. **Both engines**, with commands — plus `tests/Mirror`, `tests/Schema`, and the audit's comparison count.
3. **Proof the write path populates the folded column** — a row actually landing, not just the column existing.
4. How you derived `INTEGER` and the nullability, from the TL and the catalog — evidence no shape guess or name prefix was involved.
5. **The control**: show the gate RED before your change.
6. If you could not finish: say so plainly, and leave the tree clean.

I'll start by reading the authority sources and the current state of the tree before touching anything.

Let me read the authority sources in parallel.

Paths differ from the brief. Let me locate the real ones.

Timeout is in ms — my earlier bounds were far too small. Correcting.

Catalog confirms the brief. Now the TL itself.

`num:int` — plain scalar. Let me check whether any variant makes it conditional, since the brief mentioned `flags.19?int`.

Authority confirmed at `src/Schema/schema/sources/api.tl:2028`. Now the current DDL and the gate.

Now the RED control. Running the audit as-is, plus finding tests that reference the table.

RED control captured: `comparisons=82 COPYING-GAP=6 STORAGE-TRANSLATION=25 DELIBERATE=0 UNEXPLAINED=51`, exit 1, C5 gift_num row present. Now the DDL and the write path.

Now the shape manifest — the authority for generated DDL and models.

`gift_num` already exists correctly folded in `tf_message_actions` (int, NOT NULL). Let me trace where the child table is generated.

Critical question: does the generator itself produce the child table, or is the DDL stale? Let me probe the resolver without writing anything.

`mirror-shape.json` is measured by booting the migrations — so the migration hand-fabricates the table while the catalog declares a column. Let me confirm what the resolver itself believes.

Let me measure the actual parent of every table in this family rather than reason about it.

Decisive: every sibling in the family hangs off `tf_saved_star_gifts` — `tf_saved_star_gifts_gift_num` is the sole anomaly. Let me confirm the catalog's children all parent there, and check the model's own belief.

Now the write path. Let me look at the decomposer, then parallelize the two independent investigations.

Now I have the full picture. The decisive finding: the audit's first check is whether **the resolver itself** minted the child under that parent — and it did not. Let me confirm the resolver's belief and base handling, then parallelize.

The picture is complete. `base` entries become parent columns (line 91), `base[0]` decides the natural key — so appending is safe. Now let me parallelize the two independent investigations.

While those run, let me study the migration conventions and D-032 (the dialect lesson).

The conventions are clear. Let me see how the shipped migration drops these tables in `down()`.

Let me collect the L2 investigations.

Both running. Let me keep working — checking the migration timestamp ordering.

`2026_10_04_001200_drop_false_sibling_foreign_keys.php` is a dropping migration — the ideal template.

The template is ideal. One decisive open question — nullability reconciliation between catalog and DDL.

Confirmed: that gate compares only type *family*, not nullability — and the siblings already pair catalog `INTEGER NOT NULL` with a **nullable** DDL column. Let me verify the root `schema/` path.

The brief's TL path was right (`schema/sources/` at root). Let me confirm `savedStarGift` in v227 — the TL the gates actually read.

Both still running. Let me verify the resolver's base handling before editing the catalog.

The resolver's own docblock (lines 84-88) states the contract exactly: **base** + scalar → parent column; **children** + scalar → child table. That is the mechanism, and it needs no shape guess. Let me make the catalog edit.

Now the surgical catalog edit — move `gift_num` from `children` to `base`.

The file uses a literal `\u2192` escape. Let me read the exact region.

Now the two edits — append to `base`, remove from `children`.

Catalog edited and valid. Now let me check the shipped `factKey()` helper so `down()` can restore the table exactly.

Critical: that agent found a `nullable === false` assertion that may block a nullable column. Let me check it.

`test_nf5_schema_clean` asserts every column NOT NULL, and `tf_saved_star_gifts` is listed. Let me check whether that test is currently green — it decides my nullability.

It passes with 1492 assertions — so these columns are NOT NULL somewhere. Let me find out how.

Key correction to that agent's prediction: `migrateStarsBusiness()` globs only `2026_09_14_2000*.php` — the create subset only. Since 200040 is shipped and uneditable, that test never sees my column, so it is unaffected. Now let me write the migration.

Both L2 reports are in, and the probe **already measured** my two key decisions: nullable is mandatory (NOT NULL loses the whole parent row), and a row lands with the real value. But my docblock published wrong constraint lengths — let me re-measure and correct.

Both are **42**, not the 45/43 my docblock claimed. Correcting the measured numbers.

Let me strengthen the nullability section with the now-measured proof.

Now the model layer. Let me look at the two hand-written models.

Now the three model edits: cast, docblock property, and remove the `hasOne`.

No live references — only my docblock's historical citation. Safe to delete.

Now the `PinsDeclaredForeignKeyLegs` docblock, which the inventory flagged as becoming a lie.

I dropped a sentence that carried the trait's purpose. Let me restore it.

That diagnostic is the stale-autoload noise AGENTS.md warns about; `php -l` is the real check. Now the family count gate — the one that predicted failure.

Now the `000840` docblock prose, which asserts sixteen in eight places.

Now let me verify the migration actually runs. First the fast SQLite gate.

Family gate green at 15. Now the shape artifact — it boots both engines, so a generous bound.

Both engines booted and agreed (no exit 2), and the model deltas are exactly the predicted three. Let me confirm the dirty tree is exclusively mine before regenerating.

Every tracked modification is mine (including `fidelity-audit.md`, which the RED-control run rewrote), and the untracked files predate me and aren't generator inputs. Safe to regenerate.

264 tables (was 265), engines agree. Let me verify the fold landed in the shape.

Child table gone; `gift_num` folded as a nullable int; `collection_id` preserved as a real 1:N with `position` in its PK. Now the derived docs.

Now the audit — the gate itself, which must go from 6 to 5 COPYING-GAP.

The gate moved exactly as predicted: **82→81 comparisons, COPYING-GAP 6→5**, STORAGE-TRANSLATION 25 and UNEXPLAINED 51 both unchanged. Let me confirm the remaining 5 are other defects, then run the highest-risk Schema gates.

Remaining 5 are other defects (2×C3, 3×C5 on `channel_participants`) — none mine. Let me locate the real paths.

Both are the predicted count re-measurements. Let me find the manifest.

The manifest is generated. Let me find what writes it so I regenerate rather than hand-edit.

Let me see how the test computes its fresh counts — that tells me the sanctioned regeneration path.

The manifest has a hash, so I must take the whole regenerated manifest rather than hand-editing counts. Let me find the exact call.

Now let me run the same regenerator call the test uses, into a scratch dir, and take its manifest verbatim.

Manifest diff is exactly 3 counts + hash. Now the other re-measurement.

The file documents its own re-measurement protocol (and the `tf_message_entities` precedent). Bumping 191→190 with the reason.

All three green. Now the full `tests/Schema` and `tests/Mirror` gates.

All six are count/pin drift from adding the 56th migration. Let me see the full list.

Many more failures than the isolated run — that suggests order-dependence. Let me get the real summary.

Non-deterministic — run 1 gave 6 failures, run 3 gave 171 errors. Let me diagnose rather than guess.

A guard in `000700` refuses at264 vs 263 expected. Let me read it precisely rather than infer.

The guard's discovery count is the crux. Let me settle whether this is pre-existing by testing a pristine HEAD in a throwaway worktree.

**Found it.** At pristine HEAD the constant is `264`; in my tree it reads `263`. Something modified a file I never edited. Let me check.

Three files were modified that I never edited — a self-healing test wrote counts into my tree. Let me see exactly what it did.

This is a concurrent-writer collision — the exact failure mode the brief warned about. These edits contain prose referencing *my* migration, so another lane wrote them into my tree despite my L2s being read-only. And one is provably wrong:

Decisive: my migration is dated `2026_10_05_000100` — it runs **after** `000700`, so the dropped table still exists when the tenant guard counts. The guard's own error reported "discovered 264". Baseline is 264/264. Restoring:

Now `CuratedDialMigratesOnMysqlTest`: its *mechanism* is genuinely required by my change (the dial now creates-then-drops that table), but it was written by the intruder and its comment names the wrong parent. Let me own it properly.

The mechanism is right; the comment names the wrong parent. Let me correct that claim.

Back to 6 — the 171-error explosion was entirely the intruder's wrong `263`. Now the remaining six. Let me see1-4 and the dial-size cap.

Results differ between identical runs again — `TfSavedStarGiftsFamilyForeignKeyTest` passed 10/10 in isolation earlier. Let me check whether the tree is being mutated again.

The tree was mutated again — `000700` re-modified after I restored it. Let me confirm and look for the writer.

There are **many concurrent agent sessions** on this box, and another writer re-applied the wrong `263` at 16:11:22 — mid-run. Let me restore, then fix the two legitimate pins, then verify in one guarded pass.

The golden test asserts the manifest file's sha256, and the "fresh run reproduces committed" assertion already passed — so only the pin needs re-pinning. Let me verify the hash directly.

Three legitimate re-pins. Applying them together, as the tests themselves instruct.

Now the dial-size cap — the two pins that must move together.

56 files measured, matching the pin. Now the final verification with a tree-integrity guard to detect any concurrent mutation during the run.
