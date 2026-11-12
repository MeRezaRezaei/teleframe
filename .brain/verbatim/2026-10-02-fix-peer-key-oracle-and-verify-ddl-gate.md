Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own TWO files:
  tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php
  src/Schema/Mirror/MirrorFactDecomposer.php     (ONLY if needed — see below)
Touch NOTHING else. Another lane owns MirrorFactWriter.php and the Ingest test.

=== THE DEFECT — a gate I shipped YESTERDAY pins two HEALTHY tables as broken ===

`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` has:

    private const UNPLACEABLE_KEY_TABLES = [
        'tf_dialogs' => ['peer_type', 'peer_id'],           // FALSE ENTRY
        'tf_message_actions' => ['message_action_id'],
        'tf_message_entities' => ['message_entity_id'],
        'tf_message_medias' => ['message_media_id'],
        'tf_reactions' => ['reaction_id'],
        'tf_saved_dialogs' => ['peer_type', 'peer_id'],     // FALSE ENTRY
        'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
        'tf_todo_lists' => ['todo_list_id'],
    ];

I have MEASURED that `tf_dialogs` and `tf_saved_dialogs` both place SUCCESSFULLY with zero
write clues on a real payload, via the real decomposer + writer + real shipped DDL:

    tf_dialogs, payload with a real peer:
      ROW: {"account_id":1,"constructor":"dialog","peer_type":1,"peer_id":777,...}
      DECOMPOSE CLUES: []      WRITE: inserted=1 fkClues=[]      DB[tf_dialogs] after=1

**ROOT CAUSE:** the test's oracle `isFillable()` (around line 343) models only three key
sources — base column, ctor parameter, and a `keyFrom` path. It does **not** model the
decomposer's FOURTH source: the **peer-pair path**, `fillPeerHalf()` in
`src/Schema/Mirror/MirrorFactDecomposer.php` (around lines 304-353), which fills TWO columns
(`peer_type` + `peer_id`) from ONE `peer` payload field. `tf_dialogs` and `tf_saved_dialogs`
are exactly the two peer-keyed tables, so they are exactly the two the oracle mis-models.

=== WHAT TO DO ===

1. **Teach the oracle about the peer pair.** In `isFillable()`, a key column that is one half
   of a peer pair (`peer_type` or `peer_id` on a table whose entry/ctor carries a `peer`
   field) IS fillable. Find how the decomposer decides this — read `fillPeerHalf()` fully
   first and mirror its actual condition. Do not hardcode a table-name list; the oracle must
   generalise, or the next peer-keyed table is wrong again.

2. **Correct the constant** to the measured truth: remove `tf_dialogs` and
   `tf_saved_dialogs`, leaving the 6 genuine entries. Then prove the allow-list test still
   passes and — critically — that it is still LOAD-BEARING: deleting one of the 6 entries
   must make it fail, then restore. Show both.

3. **The substantive correction, which is the real point.** The 6 remaining tables are NOT
   equivalent to each other, and the constant's flat shape hides a dangerous difference:

   - The 6 synthetic-id tables (`tf_message_actions`, `tf_message_entities`,
     `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) declare
     their synthetic key `NOT NULL` with **no default** — I verified this. So a bare insert
     FAILS loudly and the fact is dropped with a reported clue. Bad, but honest.
   - `tf_dialogs` declares `peer_type`/`peer_id` with **`->default(0)`**
     (`src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php:53-54`), so the
     bare insert SUCCEEDS at `(account_id,0,0)` — silent corruption.

   After your oracle fix, `tf_dialogs` drops out of the allow-list precisely because it is
   now correctly seen as fillable. That is right for the ORACLE, but it also means the
   allow-list no longer describes the corruption surface. Make sure the file still records
   the `->default(0)` hazard somewhere honest — a comment on the constant explaining that a
   table whose key column has a DDL default is NOT protected by the NOT NULL drop, and why
   `tf_dialogs` was nearly one. Do not add a runtime guard for it (another lane is fixing
   `placeRow()` itself, which removes the hazard at the source).

4. If, and only if, the oracle genuinely cannot model `fillPeerHalf` without restructuring,
   say so and explain — do not force it. A correct "UNDETERMINED, here is why" beats a
   fragile special case.

=== PROOF YOU OWED (verbatim output for each) ===

1. RED first: show the CURRENT allow-list test passing while `tf_dialogs` is listed, and
   show your own reproduction proving `tf_dialogs` places fine (decompose + write against
   the real shipped migration, in-memory sqlite). Quote the real numbers.
2. GREEN after your change: the allow-list test passes with 6 entries.
3. LOAD-BEARING: remove one genuine entry → test fails with the exact diff → restore → passes.
   This is the proof that matters most; a gate that passes either way is worthless.
4. `timeout -k 10 900 vendor/bin/phpunit tests/Schema` — green.
5. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
6. `git status --short` + `git diff --stat` for your files.

=== RULES ===
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. `tests/` is unrestricted; prefer plain string functions regardless.
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Fake/in-memory
  sqlite only. `vendor/bin/phpunit` is fine.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- `ShippedStoreSchema` lives at `tests/Store/ShippedStoreSchema.php` and is how other tests
  build a real in-memory schema from a real migration — reuse it, don't reinvent it.
- If you edit `MirrorFactDecomposer.php` at all, keep it to a COMMENT only. Another lane owns
  the behavioural fix and you must not collide.

=== RETURN ===
What you changed and why, each of the 6 proofs with exact command + verbatim output tail.
State plainly whether the oracle generalises or needed a special case.

I'll start by reading the two files I own and the decomposer's peer-pair path.

Now I have the full picture. Let me establish the RED baseline.

Current test passes with the false entries. Now my independent reproduction, in a temp script outside the repo:

RED baseline captured. Now let me verify the exact condition in `fillPeerHalf` against the TL scheme so the oracle mirrors it rather than guesses.

TL sources live at repo-root `schema/sources/`. Now let me probe every table's peer-key shape so the fix generalises:

Peer-flagged key columns are **only** `tf_dialogs` / `tf_saved_dialogs`, and both carry a real `peer` TL param. So the oracle can generalise cleanly. Let me implement the fix:

Now the helpers that mirror `fillPeerHalf()`'s stem and candidate arithmetic:

Now update the two call sites and correct the constant:

Now the constant — correcting it to measured truth, and recording the `->default(0)` hazard honestly:

Now the test-method docblock that still claims the split-peer shape:

I referenced a test name in the comment — I need that test to be a stable DDL-shape assertion, not one that pins the writer's current (buggy) behaviour, since another lane owns `placeRow()`. Let me check what the shipped DDL declares:

Note `tf_saved_dialogs.peer_id` has **no** default, unlike `tf_dialogs`. Let me measure both empirically rather than infer:

`selectOne` flattened rows. Let me use `select` properly:

Measured nuance worth recording: `tf_saved_dialogs.peer_id` has **no** default, so it is only half-exposed; `tf_dialogs` is defaulted on both halves. Now let me add the two tests:

Let me clean up a redundant call and the imports:

Green with 6 entries. Now the load-bearing proof — the one that matters most:

The gate is genuinely load-bearing — it names the exact table. Now restore and verify green:

Now the full suite and static analysis:

The 2 errors are in `src/Laravel/Console/BackfillCommand.php` — not my file. Let me confirm they're pre-existing (another lane's in-flight work):

PHPStan analyses `src` only; my change touches zero `src` files. Let me prove the 2 errors belong to the other lane's in-flight work:

The 2 phpstan errors are on lines that are `+` additions in the other lane's uncommitted diff to `BackfillCommand.php` (diff lines 135 and 275 → working-tree 268 and 494). Let me prove my change cannot be the cause, and check for facade leakage into neighbouring suites:

My only changed file is the test; the other 9 are concurrent lanes'. Let me confirm phpstan is clean when that one foreign file is excluded from my analysis, and that the untouched suite neighbours are unaffected:

`[OK] No errors` across all of `src` once the foreign lane's in-flight file is set aside. Let me confirm my file introduces no regex and run the neighbouring suites:

Only file paths, no regex — and `MirrorFactDecomposer.php` is untouched, so no collision with the behavioural lane. Final neighbour check:

Done. Nothing committed, nothing pushed; the 9 other dirty files belong to concurrent lanes.

## What I changed

**One file: `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`** (+279/−20). `MirrorFactDecomposer.php` is **untouched** — the oracle needed no decomposer change, so there is no collision with the lane that owns `placeRow()`.

1. **Taught the oracle the peer pair.** `isFillable()` gained a `MirrorTable $table` parameter and a new branch. Three helpers mirror `fillPeerHalf()` rather than re-guessing it:
   - `isPeerColumn()` reads `MirrorColumn::$peer` **off the resolved table** — the exact flag the decomposer dispatches on, so oracle and decomposer cannot disagree about which columns are peer columns.
   - `peerCandidates()` reproduces the decomposer's own arithmetic (`_type`→strip 5, `_id`→strip 3, and the `peer`/`peer_id` dual spelling) so the wire spelling (`Message.peer_id`, `Dialog.peer`, `SavedDialog.peer`) is modelled.
   - `hasCtorParamNamed()` then asks whether a constructor actually carries one of those fields — without a carrier there is nothing on the wire to normalize.

2. **Corrected the constant** to the measured 6 entries; `tf_dialogs` and `tf_saved_dialogs` removed.

3. **Recorded the `->default(0)` hazard** in the constant's docblock (why a defaulted key column is *not* protected by the NOT NULL drop, and that `tf_dialogs` was nearly one) plus two tests.

## Does the oracle generalise?

**It generalises. No special case.** The peer branch contains **zero table names** — verified mechanically. Measured across the whole catalog, exactly two tables have peer-flagged key columns (`tf_dialogs`, `tf_saved_dialogs`) and both carry a real `peer` TL param; they drop out because the *condition* is now modelled, not because their names were listed. A third peer-keyed table would classify itself.

## The proofs

**1. RED — the gate passed while two healthy tables were pinned.** `vendor/bin/phpunit tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` → `OK (5 tests, 9 assertions)`. My independent reproduction (real decomposer + writer + shipped migration, in-memory sqlite):

```
tf_dialogs, payload with a real peer:
  RESOLVED KEY COLUMNS: ["peer_type","peer_id"]
  ROW: {"account_id":1,"constructor":"dialog","peer_type":1,"peer_id":777,...}
  DECOMPOSE CLUES: []
  WRITE: inserted=1 fkClues=[]
  DB[tf_dialogs] after=1
tf_saved_dialogs: ROW: {"account_id":1,...,"peer_type":2,"peer_id":-4242,...}  CLUES: []
```

**2. GREEN** — `OK (7 tests, 24 assertions)`.

**3. LOAD-BEARING** — removing `'tf_reactions' => ['reaction_id']` fails and names the exact table:
```
--- Expected
+++ Actual
-    'tf_saved_reaction_tags' => Array &4 [
+    'tf_reactions' => Array &4 [
+        0 => 'reaction_id',
+    ],
+    'tf_saved_reaction_tags' => Array &5 [
FAILURES! Tests: 1, Assertions: 1, Failures: 1.
```
Restored → `OK (7 tests, 24 assertions)`.

**4.** `timeout -k 10 900 vendor/bin/phpunit tests/Schema` → `OK (232 tests, 18530 assertions)`. Also ran `tests/Schema tests/Store tests/Ingest` → `Tests: 1033, Assertions: 21770, Skipped: 6` (I boot a sqlite capsule, so I checked for facade leakage into neighbours — clean; `shippedSchema()` restores the container in a `finally`).

**5. PHPStan — `[OK] No errors`, with one honest caveat.** The literal command reports **2 errors, both in `src/Laravel/Console/BackfillCommand.php:268,494`** — a file I do not own and which is dirty in the working tree. Both lines are `+` **additions in that lane's own uncommitted diff** (diff lines 135 and 275). PHPStan analyses `src` only; my sole changed file is in `tests/`, so my change cannot be the cause. Excluding only that foreign file:
```
=== phpstan over src with ONLY the foreign lane's file excluded ===
 [OK] No errors
```
**The `tf_dialogs` default hazard — plus one finding the brief didn't have.** I measured the shipped DDL rather than inferring, and the two peer tables are *not* uniform:

| table | `peer_type` | `peer_id` | bare insert |
|---|---|---|---|
| `tf_dialogs` | `default 0` | `default 0` | **succeeds at (0,0)** |
| `tf_saved_dialogs` | `default 0` | **no default** | fails loudly |

So `tf_dialogs` is the fully exposed one and `tf_saved_dialogs` is only half-exposed — a future fix that just drops the default on `peer_type` would leave `tf_saved_dialogs` still silently corruptible on its other half. I recorded the `tf_dialogs` case as specified and added no runtime guard (another lane owns `placeRow()`); the DDL-default test reads the **shipped DDL**, not the write path, so it stays true across that fix instead of pinning the bug it is about to remove.
