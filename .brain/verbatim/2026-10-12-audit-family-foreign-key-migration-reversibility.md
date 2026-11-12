READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. PHP/Laravel MTProto library.

ABSOLUTE RULES: Do NOT modify/create/delete any file. Do NOT git add/commit/stash/checkout. Read and grep ONLY. Any scratch/instrumentation goes in /tmp only. Never hand-edit anything under src/Schema/Generated/**, src/{Core,Bot}/Methods/Generated/*, or src/Schema/schema/*.json.

TASK: Audit migration reversibility for these specific files in src/Laravel/Migrations/ — the "family foreign keys" ALTER migrations:
- 2026_10_04_000800_add_tf_messages_family_foreign_keys.php
- 2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php
- 2026_10_04_000820_add_tf_users_family_foreign_keys.php
- 2026_10_04_000830_add_tf_channels_family_foreign_keys.php
- 2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php
- 2026_10_04_000850_add_tf_bot_family_foreign_keys.php
- 2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php
- 2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php
- 2026_10_04_000880_add_tf_chats_family_foreign_keys.php
- 2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php
- 2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php
- 2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php

For EACH file, decide whether down() is GENUINELY reversible. Judge against these defect shapes:
- down() is empty or a no-op while up() added columns/constraints
- down() fails to drop a constraint/column that up() added (asymmetric)
- down() drops a column/table that a LATER migration's up() depends on, so reverse-order rollback fails
- down() drops something another migration's down() also references (ordering hazard)
- schema drift: down() drops something the CURRENT schema still needs
- up() has data/backfill semantics that down() cannot undo (silent data loss)

CRITICAL: A migration docblock that CLAIMS a behaviour is not evidence. Read the actual executable code. You must quote the real up() and down() bodies you are judging. If a docblock asserts something the code does not do, that is itself a finding.

RULES OF EVIDENCE: A claim you did not verify by reading code is NOT a finding. Mark each conclusion VERIFIED (you read the code) or UNVERIFIED. Never invent a line number — quote real code and give the line number you actually saw it at. Do not run the full test suite. Narrow commands only, always with `timeout -k 5 <secs>`.

RETURN FORMAT: For each of the 12 files: filename, verdict (reversible / NOT reversible / partial), file:line of down(), and the quoted down() code (abbreviate only long repeated blocks, but show the actual control flow). Then a short DEFECTS section listing each NOT-reversible file with the minimal concrete change that would make it reversible. If there are none, say so plainly.

I'll audit these 12 migration files. Let me start by reading them.

I have read all 12 files plus their sibling migrations and the derivation class they depend on (`MirrorRelationPlan`), and the Laravel `Builder::getForeignKeys()` contract. Here is the audit. Every conclusion below is marked VERIFIED (I read the actual code at the cited lines) unless flagged otherwise.

---

## Summary

Eleven of the twelve are structurally identical ALTER migrations whose `down()` is genuinely symmetric to `up()`: `up()` only ever **adds** named foreign-key constraints via one `*Link()` helper, and `down()` re-derives the exact same `familyRelations()` set, reads the live constraint name, verifies it equals `<child> + CONSTRAINT_SUFFIX`, and drops exactly those. One file — `001100` — is **partial** because its `up()` also widens a column and its `down()` deliberately does not reverse that. No file has an empty, silent, or asymmetric `down()`.

---

## Per-file verdicts

**Canonical shape** (verbatim from `2026_10_04_000800_add_tf_messages_family_foreign_keys.php`, which I read in full). Every sibling follows this exact control flow; I quote each file's real `down()` and abbreviate only the byte-identical `RuntimeException` sprintf block.

### 1. `2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — **reversible**
`down()` at **file:227**. Guard: `FAMILY_ROOT = 'tf_messages'` (line 142), suffix `_msg_parent_fk` (line 170).
```php
227: public function down(): void
228: {
229:     if (! Schema::hasTable(self::FAMILY_ROOT)) { return; }
233:     foreach ($this->familyRelations() as $relation) {
234:         $declared = $this->existingConstraint($relation);
236:         if ($declared === null) { continue; }
240:         if (! is_string($declared['name'] ?? null) || $declared['name'] === '') {
241:             throw new RuntimeException(sprintf(...));   // REFUSE on unnamed-FK drivers
253:         }
256:         if ($declared['name'] !== $relation['child'].self::CONSTRAINT_SUFFIX) { continue; }
260:         Schema::table($relation['child'], function (Blueprint $blueprint) use ($declared): void {
261:             $blueprint->dropForeign($declared['name']);
262:         });
263:     }
264: }
```
Symmetric with `up()` (206–225): `up()` adds `messageLink()` (278–284) named `<child>_msg_parent_fk` and skips anything already present; `down()` drops only `<child>_msg_parent_fk`. VERIFIED symmetric.

### 2. `2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php` — **reversible**
`down()` at **file:203**. Guard `FAMILY_ROOT='tf_stars_transactions'` (127), suffix `_st_parent_fk` (157). Identical control flow to #1 (read 203–238). `up()` (182–201) adds `transactionLink()` (252–258). VERIFIED symmetric.

### 3. `2026_10_04_000820_add_tf_users_family_foreign_keys.php` — **reversible**
`down()` at **file:202**. Guard `FAMILY_ROOT='tf_users'` (127), suffix `_usr_parent_fk` (156). Same flow (202–236). `up()` (181–200) adds `userLink()` (250–256). VERIFIED symmetric.

### 4. `2026_10_04_000830_add_tf_channels_family_foreign_keys.php` — **reversible**
`down()` at **file:231**. Guard `FAMILY_ROOT='tf_channels'` (154), suffix `_ch_parent_fk` (184). Same flow (231–266). `up()` (210–229) adds `channelLink()` (280–286). VERIFIED symmetric. **Note (observation, not a defect):** its suffix `_ch_parent_fk` is shared with `000860`, but the two families' child table sets are disjoint (channels vs channel_participants/updates), so the name check `<child>+suffix` can never cross-match. Currently safe, structurally fragile.

### 5. `2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php` — **reversible**
`down()` at **file:301**. Guard `FAMILY_ROOT='tf_saved_star_gifts'` (210), suffix `_ssg_parent_fk` (254). Same flow (301–336). `up()` (280–299) adds `savedStarGiftLink()` (354–360). VERIFIED symmetric. Cross-checked against the later `2026_10_05_000100` which drops child `tf_saved_star_gifts_gift_num` and whose `down()` restores it under the same `_ssg_parent_fk` name — reverse-order rollback is consistent (later fold `down()` runs first, restores the table+constraint; then this `down()` drops it).

### 6. `2026_10_04_000850_add_tf_bot_family_foreign_keys.php` — **reversible**
`down()` at **file:257**. Guard is `familyTables() === []` (line 366–381; namespaces `tf_bot_`, `tf_attach_menu_bots` at 182), suffix `_bot_parent_fk` (206). Same flow (257–291). `up()` (229–255) adds `botFactLink()` (311–317). VERIFIED symmetric. `_bot_parent_fk` is later reused by `2026_10_11_000100` (its line 328), but that is a *later* migration whose `down()` runs first on rollback — ordering consistent, no cross-drop.

### 7. `2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php` — **reversible**
`down()` at **file:295**. Guard `familyIsPresent()` (429–438; roots `tf_channel_participants`, `tf_channel_updates` at 212), suffix `_ch_parent_fk` (245). Same flow (295–331). `up()` (274–293) adds `channelFamilyLink()` (351–357). VERIFIED symmetric. Shares `_ch_parent_fk` with `000830` — disjoint child sets, see note in #4.

### 8. `2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php` — **reversible**
`down()` at **file:389**. Guard `FAMILY_ROOT='tf_dialog_filters'` (251), suffix `_df_parent_fk` (281). Flow (389–429) reverses the relation list deepest-first (`array_reverse`, 398) then the same name-checked `dropForeign` (421–427). `up()` (359–387) adds `filterLink()` (450–456) in depth-ascending order via `orderByDepth()` (484–515). VERIFIED symmetric. (I confirmed `familyRelations()` at 536–574 does **not** itself sort by depth, so the docblock line 530–532 "returned order is depth-ascending" is not literally guaranteed — but FK-drop ordering is not load-bearing for correctness, so this does not affect reversibility.)

### 9. `2026_10_04_000880_add_tf_chats_family_foreign_keys.php` — **reversible**
`down()` at **file:165**. Guard `FAMILY_ROOT='tf_chats'` (110), suffix `_chat_parent_fk` (133). Same flow (165–200). `up()` (144–163) adds `chatLink()` (214–220). VERIFIED symmetric.

### 10. `2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php` — **reversible**
`down()` at **file:213**. Guard `FAMILY_ROOT='tf_stars_subscriptions'` (134), suffix `_stars_parent_fk` (163). Same flow (213–248). `up()` (192–211) adds `starsSubscriptionLink()` (262–268). VERIFIED symmetric.

### 11. `2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php` — **reversible**
`down()` at **file:331**. No `hasTable` guard in `down()` itself; the guard lives in `familyRelations()` (403–409, returns `[]` when `FAMILY_ROOTS[0]` absent). Suffix `_udiff_parent_fk` (280). Same flow (331–362). `up()` (309–329) adds `miscLink()` (381–387). VERIFIED symmetric.

### 12. `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php` — **partial**
`down()` at **file:278**. Guard `FAMILY_ROOT='tf_dialog_filters'` (199), suffix `_df_widen_fk` (226).
```php
278: public function down(): void
279: {
280:     if (! Schema::hasTable(self::FAMILY_ROOT)) { return; }
284:     // Reversed discovery order... The parent itself is NOT narrowed —
285:     // see the class docblock: `bigint -> int` is the lossy direction and
286:     // narrowing a key is forbidden, so the column is deliberately left wide.
288:     foreach (array_reverse($this->depthOneRelations()) as $relation) {
289:         $declared = $this->existingConstraint($relation);
290:         if ($declared === null) { continue; }
294:         if (! is_string($declared['name'] ?? null) || $declared['name'] === '') {
295:             throw new RuntimeException(sprintf(...));   // REFUSE on unnamed-FK drivers
305:         }
308:         if ($declared['name'] !== $relation['child'].self::CONSTRAINT_SUFFIX) { continue; }
312:         Schema::table($relation['child'], function (Blueprint $blueprint) use ($declared): void {
313:             $blueprint->dropForeign($declared['name']);
314:         });
315:     }
316: }
```
**Asymmetry:** `up()` (237–276) does TWO things — STEP 1 widens `tf_dialog_filters.id` to `bigint` via `$blueprint->bigInteger(self::KEY_COLUMN)->change()` (256–258), and STEP 2 adds six `_df_widen_fk` constraints (265–275). `down()` reverses only STEP 2 (drops the six constraints). The `int → bigint` column widen is **not** reversed — the code comment at 284–286 states this is deliberate and that `bigint → int` is the lossy direction. VERIFIED: `down()` is asymmetric w.r.t. `up()` by design, leaving a residual `bigint` column after rollback. The change is lossless (int domain ⊂ bigint domain, docblock 84–94) and honestly documented, so it is *partial*, not a data-loss defect.

---

## Cross-cutting properties (all VERIFIED)

- **No empty/no-op `down()`.** All 12 contain real `dropForeign($declared['name'])` control flow.
- **up() adds only constraints (except #12).** No column adds, no backfill, in files 1–11; so no data-loss-on-down shape exists for them.
- **Constraint ownership is name-checked.** Every `down()` reads the *live* name via `existingConstraint()` and drops only `<child>+CONSTRAINT_SUFFIX`, so it never removes a *different* migration's constraint (`_acc_tenant_fk`, `fk_participant_link_*`, etc.). This is the mitigation the docblocks describe.
- **Unnamed-FK drivers deliberately refuse.** On a driver that reports no FK names (sqlite — Laravel's `Builder::getForeignKeys()` returns `name: null` there; verified in `vendor/.../Schema/Builder.php:486`), `down()` throws `RuntimeException` rather than dropping others' constraints or silently no-opping. So on sqlite these `down()`s are **not** executable — by design. On MySQL (the target engine, where constraints are named) they are reversible.

## DEFECTS

**One file is NOT fully reversible:**

- **`2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php` — partial.** `up()` widens `tf_dialog_filters.id` from `int` to `bigint` (line 256–258); `down()` (278–316) drops its six constraints but never narrows the column back. Residual: after rollback the column stays `bigint` while the migration is recorded as reverted. *Minimal change to make it fully reversible:* none is advisable — the docblock's reasoning (284–286) is correct that `bigint → int` is lossy and narrowing a key is forbidden. If strict reversibility were required, `down()` would need a guarded `$blueprint->integer(KEY_COLUMN)->change()` that refuses when any current value exceeds the `int` domain; the authors deliberately declined this. **I classify this as an intentional, documented, lossless partial — not a bug — but it is the one file in the set whose `down()` does not fully undo its `up()`.**

**No other defects found.** Specifically, I found:
- No empty or no-op `down()`.
- No `down()` that fails to drop something its `up()` added (files 1–11 are exactly symmetric; file 12's only gap is the deliberate column widen).
- No `down()` that drops a column/table a later migration's `up()` depends on — I traced the later fold migrations (`2026_10_05_000100`, `2026_10_08_000100`, `2026_10_10_000100`, `2026_10_11_000100`) whose `down()`s restore their dropped tables *with* the matching `<child>+_..._parent_fk` constraint names, so reverse-order rollback is consistent.
- No schema-drift or silent-data-loss shape. The one shared suffix across families (`_ch_parent_fk` in both `000830` and `000860`) is safe only because their child table sets are disjoint — an observation worth a guard comment, not a defect.
