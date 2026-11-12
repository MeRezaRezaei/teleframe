Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own exactly THREE files. No exceptions.

=== CONTEXT: you are inheriting an UNVERIFIED residue from a lane that died mid-run ===

A previous agent was interrupted while adding a "primary key guard" to
`src/Schema/Mirror/MirrorFactWriter.php`. Its uncommitted work is in the working tree:

  M src/Schema/Mirror/MirrorFactWriter.php
  ?? tests/Ingest/MirrorFactWriterPrimaryKeyGuardTest.php

I (the parent) have MEASURED that this work is BROKEN. Your job is to land the correct
version, not to defend it.

=== WHAT THE GUARD DID, AND WHY IT IS WRONG ===

In `MirrorFactWriter::placeRow()` it replaced the old "bare insert" fallback
(`$db->table($table)->insert($row); return;`) with a call to a new private
`raiseUncoveredPrimaryKey()` which THROWS `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorSchemaException`
whenever a column in the live primary key is absent from the decomposed row.

It false-fires on two HEALTHY tables. Reproduce it:

    timeout -k 5 120 vendor/bin/phpunit --filter "test_bot_info_row_places_under_its_derived_key|test_saved_star_gift_row_places_under_its_nested_derived_key"

Both currently ERROR with, verbatim:

  tf_bot_infos: the shipped DDL primary key is wrong — it declares (account_id, id),
  but the mirror row cannot carry (account_id, has_preview_medias)

  tf_saved_star_gifts: ... the mirror row cannot carry (account_id, date,
  name_hidden, unsaved, refunded, can_upgrade, pinned_to_top, upgrade_separate)

WHY it false-fires: `MirrorFactDecomposer::keyValue()`
(src/Schema/Mirror/MirrorFactDecomposer.php:129) supplies a key column from the catalog
entry's expressed `keyFrom` derivation when the constructor does not carry it under the
key's own name. `tf_bot_infos.id` comes from `user_id`, `tf_saved_star_gifts.id` from
`gift.id`. So a row that legitimately does not carry a PK column under its own name is
NORMAL and already handled — `MirrorDerivedKeyPlacesRowTest` exists precisely to prove
that path works.

Second, independent defect: the throw sits inside `placeRow()`, which is called from
`write()`'s loop guarded only by `catch (QueryException $e)` (see
src/Schema/Mirror/MirrorFactWriter.php around line 205). `MirrorSchemaException` is not a
`QueryException`, so it ESCAPES `write()` entirely and aborts the whole ingest batch,
where the old path degraded to a per-row clue. A guard that kills the batch is strictly
worse than the silent drop it was meant to fix.

Third: the docblock the previous agent wrote into the class (the "## The one thing this
writer refuses to tolerate" section, ~24 lines at the top of the file, plus more at
:~311-340) makes a MEASUREMENT CLAIM THAT IS FALSE. It says widening
`tf_messages_reply_markup_rows_buttons`'s PK to include `parent_position` "lost 100% of
button rows and reported them as clues, with the table left empty." I verified this is
impossible: that table has NO WRITER. It is absent from
`src/Schema/schema/mirror-catalog.json` (36 catalogued tables) and no resolver or
decomposer entry produces rows for it. No row is ever created, so none can be lost.
That fabricated claim is currently in shipped source and must go.

=== THE DECISION YOU ARE IMPLEMENTING (already made — do not re-litigate) ===

The condition "the shipped DDL's PRIMARY KEY under-declares a table's identity" is a
STATIC fact about a table — catalog `keyColumns` vs the migration's `primary([...])` —
NOT a per-row fact about one payload. A runtime guard in the hot write path CANNOT
distinguish "the DDL under-declares this identity" from "this particular payload did not
carry the key", and guessing wrong kills ingest. So the check belongs in the STATIC
cross-check that already exists and already passes:
`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`.

Therefore:

1. REVERT the runtime guard in `src/Schema/Mirror/MirrorFactWriter.php` to its committed
   state — restore the original `placeRow()` "bare insert" fallback, delete
   `raiseUncoveredPrimaryKey()`, and remove ALL the prose the previous agent added
   (both docblock blocks). Use `git diff` first to see exactly what it changed, then
   `git checkout -- src/Schema/Mirror/MirrorFactWriter.php` if that is the cleanest way
   to get back to HEAD. Verify with `git diff` that the file is then unmodified.

2. REPURPOSE the test file rather than deleting the knowledge. Rewrite
   `tests/Ingest/MirrorFactWriterPrimaryKeyGuardTest.php` into a test that pins the
   CORRECT behaviour, in the file's new true home. Its assertions must be that a row
   which cannot cover its live PK still degrades GRACEFULLY — i.e. the
   `MirrorDerivedKeyPlacesRowTest` contract holds — and that a redelivery of a
   correctly-keyed fact still converges. Keep the parts of the existing file that already
   assert those true things (read it first: it has a test named something like
   `test_it_does_not_fire_for_a_correctly_keyed_table` and
   `test_redelivery_of_a_correctly_keyed_fact_still_converges`, both of which are worth
   keeping). RENAME the file to match what it now tests, e.g.
   `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` (use `git mv` semantics
   is not needed — it is untracked, just remove the old name), and update its class name,
   file-level docblock, and namespace-adjacent references. Grep for the old class name
   anywhere else in `tests/` and fix references if they exist.

3. ADD the static coverage where it belongs, in
   `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`: a test that asserts the
   class this whole episode was about is actually pinned — namely that every table the
   catalog DOES give a writer has shipped DDL whose `primary([...])` is satisfiable by the
   row the resolver writes. Read the existing tests in that file first
   (`test_every_catalog_table_ships_the_key_the_resolver_writes` and
   `test_no_table_ships_a_key_the_payload_can_never_fill` may already cover part of this)
   and ADD only what is genuinely missing — do not duplicate. If it turns out the existing
   tests already fully cover it, say so in your report and do not add a redundant test;
   that is a legitimate finding, not a failure.

=== PROOF YOU OWED (all quoted, verbatim) ===

1. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Schema tests/Mirror`
   — must be green. It is currently RED with 2 errors + 1 failure; all three must be gone.
   (One of those 3 is in `tests/Schema/MySqlDialPortabilityTest.php`, which ANOTHER LANE
   owns and is fixing right now. If it is still failing when you run, that is expected —
   report it as owned-elsewhere, do NOT fix it, do NOT edit that file.)
2. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — must be `[OK] No errors`.
3. `timeout -k 5 15 php -l` on each file you touched.
4. Show `git status --short` and `git diff --stat` for your three files.

RULES:
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. `src/Schema/` IS allowed, but prefer string functions anyway. `tests/` is
  unrestricted.
- Do not commit. Do not push. Leave changes in the working tree.
- Touch ONLY: `src/Schema/Mirror/MirrorFactWriter.php`,
  `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, and the one
  `tests/Ingest/MirrorFactWriter*` test file (old name removed, new name added).
  Do NOT touch `tests/Schema/MySqlDialPortabilityTest.php` or
  `src/Laravel/Migrations/*`.

RETURN: what you changed per file, and each of the four proofs with exact command +
verbatim output tail. Be explicit and honest about proof 1 if the portability failure is
still red — attribute it to the other lane rather than fixing it.

I'll start by reading the residue before touching anything.

Now let me verify the fabricated claim and understand the test wiring.

Confirmed: `buttons` appears **nowhere** in the catalog (36 tables, zero containing `buttons` or `markup`) — the fabricated claim is impossible. Now reproducing the false fire.

Reproduced verbatim. Now reverting the writer to HEAD.

Writer is clean at HEAD. Now reading the committed `placeRow()` and the true contract test before repurposing the file.

Let me verify the buttons PK and probe empirically what the graceful path actually does.

Now let me probe empirically for a real table whose row cannot cover its live PK — `tf_channel_participants` is the candidate.

Real instance found: `tf_channel_participants` genuinely ships a PK the row cannot cover, and it degrades gracefully. Let me read `write()` in full to pin the contract.

Let me check whether the existing static tests genuinely cover what I need to add — the `test_no_table_ships_a_key_the_payload_can_never_fill` loop looks like it may skip every table.

Important finding: the existing `test_no_table_ships_a_key_the_payload_can_never_fill` has **inverted logic** — its context check skips every non-context table, so it can only ever record a table that is *in* the allow-list. Let me check what those 10 unfillable tables actually ship.

Critical question before I write anything: do those 8 unfillable tables actually place at runtime? If they do, `isFillable()` is a false-negative oracle and I must not encode it.

Now let me establish the ground truth for the static test: run it post-revert, and compute the exact shipped-vs-resolver mismatch set.

Let me verify a critical discrepancy I found: the static fillability oracle vs. runtime reality for `tf_channel_participants`.

Let me read the actual runtime oracle — `MirrorFactDecomposer::keyValue()` — before trusting any static fillability claim.

Now let me empirically verify whether the 8 "union store" tables actually place at runtime — so any exemption list I write is measured, not assumed.

Now I have measured ground truth. Let me check what else the channel-participants migration creates, for the batch-survival assertion.

Ground truth is established. Now writing the repurposed Ingest test.

Both my assertions were factually wrong about the environment. Fixing against measured reality: the decomposer *does* emit the row (plus a clue), and `tf_channel_updates` has an FK to `telegram_accounts`.

Now fixing the batch-survival test to use a table with no FK dependency, plus adding the `ownRow` helper.

Green. Now the static coverage. I found the existing `test_no_table_ships_a_key_the_payload_can_never_fill` has inverted logic — let me verify that claim rigorously before touching it.

Both referenced test names are stale (don't exist). Now let me compute the exact measured exemption sets rather than transcribing them.

Now I have the full picture. The existing fillability test has **inverted logic** — let me prove it's a gate that can never fire before I change it.

I have measured ground truth. Now adding the static gate that is genuinely missing — the existing fillability test has inverted logic that makes it vacuous.

Now adding the missing static gate — a closed, measured allow-list of unplaceable-key tables.

Now let me prove the new gate actually fires (a gate that cannot fail is the very defect I was hired to fix).

The gate genuinely fires in both directions. Restoring and running the full proof suite.

Now the four proofs. Proof 3 (`php -l`) first, then the full suite.

Proof 1 green — 533 tests, 0 errors, 0 failures. The portability failure the parent expected is already fixed by the other lane. Now phpstan.

`MySqlDialPortabilityTest.php` and `docs/verbatim-goals.md` are modified — neither is mine. Let me confirm I did not touch them.

Done. All three files landed, all four proofs green.

## What I changed per file

**1. `src/Schema/Mirror/MirrorFactWriter.php` — REVERTED, now byte-identical to HEAD**

`git diff --stat` on it is **empty**. The guard, `raiseUncoveredPrimaryKey()`, and both prose blocks (the ~24-line "one thing this writer refuses to tolerate" docblock and the second at `~:311-340`) are gone. The committed `placeRow()` bare-insert fallback and its original comment are restored.

**2. `tests/Ingest/MirrorFactWriterPrimaryKeyGuardTest.php` → `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`** (old name removed, class renamed)

Repurposed, not deleted. Its docblock now records *why* the raise was wrong (both halves) and points at the static home. Four tests, all measured against the **real** shipped migrations:

- `test_a_row_that_cannot_cover_its_live_primary_key_does_not_abort_the_batch` — uses `tf_channel_participants`, which **genuinely** ships `primary(['account_id','channel_id','user_id'])` while `channelParticipant` carries no `channel_id`. Asserts `write()` **returns**.
- `test_an_unplaceable_row_is_reported_as_a_clue_and_later_rows_still_land` — the batch-survival property the throw destroyed.
- `test_redelivery_of_a_correctly_keyed_fact_still_converges` — kept from the old file.
- `test_a_key_supplied_by_a_derived_path_places_and_reports_nothing` — the exact pair the guard false-fired on.

Two of my initial assertions **failed and I corrected them against measurement, not assumption**: the decomposer *does* emit the row alongside the clue, and `tf_channel_updates` has an FK to `telegram_accounts` (so I moved the survivor to `tf_messages_reply_markup_rows`).

**3. `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` — +105 lines, one new test**

I verified the existing tests do **not** fully cover this. `test_every_catalog_table_ships_the_key_the_resolver_writes` covers catalog-vs-migration *naming* only (measured: 0 mismatches, 0 tables without a shipped migration). The *satisfiability* half was **vacuous**: `test_no_table_ships_a_key_the_payload_can_never_fill` has inverted logic — `if (! in_array(...)) continue;` means it only ever records a table that is **already in** the allow-list, so it can never fire on a new offender. My new test asserts the measured set **equals** a closed allow-list of 8 union stores, and I proved it fires by deleting an entry (it failed with the exact diff), then restored.

## Proofs

1. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Schema tests/Mirror` → `Tests: 533, Assertions: 23690, Skipped: 1` — **OK, but some tests were skipped!** All 3 pre-existing reds are gone. The portability failure is **already fixed by the other lane** — `MySqlDialPortabilityTest.php` is green (6 tests, 16 assertions) and shows `+175/-6` in `git diff --stat`, which is **not my edit**; I never opened it.
2. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`
3. `php -l` on all three files → `No syntax errors detected`, exit 0 each.
4. `git status --short`: ` M tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`, `?? tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` — plus the two other lanes' files. `git diff --stat` for my tracked file: `105 insertions(+)`. Writer diff empty. Nothing committed or pushed.

**Two findings worth your attention.** The fabricated `tf_messages_reply_markup_rows_buttons` claim was impossible, as you said — the table has **no writer at all**: `grep "buttons"` over `mirror-catalog.json` returns nothing across all 36 tables. So "lost 100% of button rows" described rows that are never created. Separately, I did **not** fix the vacuous `test_no_table_ships_a_key_the_payload_can_never_fill`, since correcting its inverted condition is a judgement call about whether those 8 union stores should ship at all — that belongs to you, not to a lane told to land three files.
