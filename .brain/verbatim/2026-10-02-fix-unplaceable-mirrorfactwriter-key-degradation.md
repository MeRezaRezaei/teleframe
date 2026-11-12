Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo, WRITE EARLY. You own TWO files:
  src/Schema/Mirror/MirrorFactWriter.php
  tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php
Touch NOTHING else. Another lane owns the resolver test file.

=== THE DEFECT — I proved it, you do not need to re-derive it ===

A decomposed row that cannot cover its live primary key falls through `placeRow()` to a
BARE INSERT. Where the missing PK column is NOT NULL **with a `->default(0)`**, that insert
SUCCEEDS and writes the row keyed on ZEROS. Measured against the real shipped migration:

    CLUES: ["tf_dialogs: peer column 'peer' missing from payload — cannot place the fact", x2]
    inserted=1  fkClues=[]
    STORED: peer_type=0 peer_id=0 top_message=5

The clue says "cannot place the fact" while the row places anyway. On the SECOND such row it
raises `UniqueConstraintViolation: tf_dialogs.account_id, peer_type, peer_id`, which
`write()` does not classify (it only catches FK / NOT NULL / unknown-column), so it
re-raises and **aborts the entire ingest transaction**.

Relevant code:
- `src/Schema/Mirror/MirrorFactWriter.php` — `placeRow()` around lines 298-326; the bare
  insert at :307 and :317; `write()`'s catch at ~:185-195.
- `src/Schema/Mirror/MirrorFactDecomposer.php:344-350` — the decomposer EXPLICITLY refuses
  to write 0/0 for a peer "instead of silently writing 0/0 into the mirror". The DDL default
  then does exactly that one layer down. The two halves of the codebase contradict.

=== WHAT TO CHANGE ===

In `placeRow()`, when the row cannot cover every live PK column, **do not bare-insert**.
The row is unaddressable — a later delivery can never find it — so writing it under a
fabricated key is a lie. Make the row SKIP, and let the existing clue mechanism report it.
Keep the `inserted` count honest: a skipped row must NOT increment `inserted`.

Be careful to preserve BOTH existing behaviours that are correct:
1. A table with **no discoverable primary key** (`$primary === null`) still bare-inserts.
   That is legitimate — there is no identity to violate.
2. A row that DOES cover its live PK still uses `updateOrInsert`, unchanged.

Emit a clear clue for the skip — a distinct message from the NOT NULL one, so an operator
reading the ledger can tell "the DDL's key cannot be filled" apart from "the payload lacked
a required field". Something naming the table, the declared PK, and the uncovered columns.
Reuse whatever clue-collection mechanism `write()` already has (`fkClues` /
`unmappedClues`); read `write()` first to see which is right and do not invent a new
return key — the return shape is part of the contract.

=== PROOF YOU OWED (verbatim output for each) ===

1. RED first — a test that fails before your change and passes after. Add it to
   `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` (read it first; it was
   written 2026-10-02 and already covers graceful degradation). The new test must use the
   REAL shipped migration for `tf_dialogs`
   (`src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php`) and the REAL
   decomposer+writer, exactly as the reproduction I ran:

       $fact = (new MirrorFactDecomposer($res,$cat))->decompose('tf_dialogs', 1,
           ['_'=>'dialog','top_message'=>5,'unread_count'=>0]);
       // today: inserted=1, and a row STORED at peer_type=0 peer_id=0
       // after:  inserted=0, COUNT(*)=0, and a clue naming the uncovered columns

   Assert all three: inserted count, row count, and that a clue exists. Prove it was RED
   first by running it against the unmodified writer (stash your src change, run, restore —
   or simply show the pre-change numbers you measured).
2. A test that a SECOND peerless dialog does not raise. Today it dies with
   `UniqueConstraintViolation`. After your change it must degrade like the first.
3. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Schema tests/Mirror`
   — green. If `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` fails, that is
   ANOTHER LANE'S in-flight work: report it, do not fix it, do not edit that file.
4. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
5. `timeout -k 5 120 php bin/scan-credentials.php` — PASS.
6. `php -l` on both files.
7. `git status --short` + `git diff --stat` for your two files.

=== RULES ===
- Repo hard rule: ZERO regex (`preg_*`) in `src/` outside `src/Laravel/`, `src/Schema/`,
  `src/Bot/`. `src/Schema/Mirror/` IS in the allow-list but prefer `str_contains` /
  `instanceof` / `sprintf` anyway — match the file's existing style.
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Fake/in-memory
  sqlite only; `vendor/bin/phpunit` is fine.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Write a docblock on `placeRow()` explaining WHY a bare insert is a lie here, in the style of
  the surrounding comments (this file is heavily and deliberately commented — match it).

=== RETURN ===
What you changed and why, then each of the 7 proofs with exact command + verbatim output tail.
If any proof is not green, say so plainly. Do not claim a measurement you did not take.

I'll start by reading the files I own and the relevant context.

Now I'll write the new tests first (RED against the unmodified writer).

Now the RED run against the **unmodified** writer:

RED confirmed on both — including the exact `UniqueConstraintViolation` reproduction. Now the writer change:

Now the full proof suite.

Done. Two files touched, nothing else.

## What changed and why

**`src/Schema/Mirror/MirrorFactWriter.php`**

- `placeRow()` now **collects** the uncovered live-PK columns instead of falling through to a bare insert on the first miss, and **returns `?string`**: `null` = placed, a string = the skip clue. No insert, no exception, no fabricated key.
- `write()` reads that return: a non-null value is appended to **`fkClues`** and `continue`s **before** `inserted++`, so a skipped row is not counted. Return shape (`inserted`/`fkClues`/`unmappedClues`) is unchanged.
- Clue channel: **`fkClues`**, not `unmappedClues` — nothing is unmapped here (the DDL has every column), and the file's own existing tests already pin the per-row write-clue channel to `fkClues` (`assertSame([], $write['unmappedClues'])` + `assertCount(1, $write['fkClues'])`).
- Preserved: `$primary === null` still bare-inserts (no identity to fabricate); a fully-covered key still `updateOrInsert`s.
- Two docblocks: a class-level pointer to the new arm, and a long `placeRow()` note on **why** the bare insert is a lie — measured against the real migration, plus the point that `tf_channel_participants` only ever got away with it *by accident* (`channel_id` has no default), so the failure mode was a column default, not a decision.

**`tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`** — two new tests using the real `2026_09_14_200004_create_tf_dialogs_tables.php` migration and the real resolver+decomposer+writer: one asserting skip-not-fabricate (inserted, row count, and clue wording, incl. `assertStringNotContainsString('NOT NULL')` to keep the clue a distinct sentence), one asserting the second peerless dialog degrades instead of raising.

Clue emitted, verbatim:

```
tf_dialogs: row cannot cover its primary key (account_id, peer_type, peer_id) — uncovered key columns: peer_type, peer_id — row skipped, not stored under a fabricated key
```

---

## The 7 proofs

**1. RED first** — `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` against the **unmodified** writer:

```
..F.E..                                                              6 / 6 (100%)

1) …::test_a_second_peerless_dialog_degrades_instead_of_raising_a_unique_violation
Illuminate\Database\UniqueConstraintViolationException: SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint failed: tf_dialogs.account_id, tf_dialogs.peer_type, tf_dialogs.peer_id (… SQL: insert into "tf_dialogs" ("account_id", "constructor", "top_message", "unread_count", "pinned", "unread_mark", "view_forum_as_messages") values (7, dialog, 6, 1, 0, 0, 0))
…/src/Schema/Mirror/MirrorFactWriter.php:317

1) …::test_a_dialog_whose_key_columns_carry_a_default_is_skipped_not_stored_under_zeros
a skipped row must not be counted as inserted — inserted is what advances a watermark
Failed asserting that 1 is identical to 0.

ERRORS! Tests: 6, Assertions: 26, Errors: 1, Failures: 1.
```

Note the INSERT statement in the raise carries **no** `peer_type`/`peer_id` — the DDL `->default(0)` supplied them. Same run after the change: `OK (6 tests, 37 assertions)`.

**2. Second peerless dialog** — the RED output above is itself the `UniqueConstraintViolationException` escaping `placeRow()`:317. Post-change: `OK (6 tests, 37 assertions)`, and the test asserts `inserted=0`, `COUNT(*)=0`, `assertCount(2, $write['fkClues'])`.

**3.** `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Schema tests/Mirror` → `OK, but some tests were skipped! Tests: 535, Assertions: 23710, Skipped: 1.` The skip is pre-existing, not from my change (the RED run above also showed `S` in `tests/Ingest`). **`tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` passed** — the other lane's file was green, not in-flight-failing.

**4.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`

**5.** `timeout -k 5 120 php bin/scan-credentials.php` → `credential-guard: PASS with 2 receipted exposure(s) still reachable …` / `clean (5143 files scanned …)`, `EXIT=0`

**6.** `php -l` → `No syntax errors detected` on both files.

**7.**
```
 M docs/verbatim-goals.md      ← pre-existing, NOT mine (present in git status before I started)
 M src/Schema/Mirror/MirrorFactWriter.php
 M tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php

 src/Schema/Mirror/MirrorFactWriter.php             |  98 ++++++++++++--
 .../MirrorFactWriterUnplaceableKeyDegradesTest.php | 150 ++++++++++++++++++++-
 2 files changed, 236 insertions(+), 12 deletions(-)
```

Also ran `php bin/standalone-smoke.php` (green) since `placeRow()`'s signature changed and it is on a plain-PHP construction path.

All seven green. Nothing committed, nothing pushed; no live gate touched, no `.env` read.
