Child level L2. Repo /home/me/Documents/projects/teleframe. You may nest (depth 3, disjoint files). WRITE EARLY — 4 lanes were canceled mid-run this session.

You own:
- `src/Schema/Mirror/MirrorFactWriter.php`  (ONLY the row-ordering in `write()`)
- `tests/Mirror/` or `tests/Ingest/` for your test

=== THE DEFECT — silent, permanent loss of message payloads ===

A read-only audit MEASURED this. I independently confirmed the two load-bearing facts:

    grep -c "usort|ksort|array_multisort" MirrorFactWriter.php UpdateIngestor.php MirrorIngesterFactory.php
      -> 0, 0, 0     (nothing orders the rows)

and at `MirrorFactWriter.php:330-334` an FK violation becomes a CLUE with **no rethrow**, and
`$inserted++` sits ABOVE the catch — so a dropped row is not counted and **the watermark
advances past it**.

Meanwhile the repo states the feed order is normal, in its own words:

> `src/Teleframe/Ingest/SafeDelete.php:40-41` — "A mirror is fed out of order, so a child row
> may legitimately be written before its parent exists; promoting 38 of those to enforced FKs
> converts a tolerated out-of-order write into a hard raise on Postgres."

And `2026_09_14_299999_create_tf_foreign_keys.php:65-98` promotes exactly three anyway, with
`cascadeOnDelete`. The audit demonstrated with the real shipped DDL and
`PRAGMA foreign_keys=ON` that a `messageMedia` child, a `MessageEntity` vector child, and a
`reply_markup` button arriving BEFORE their parent are each **REFUSED with a FK violation and
silently dropped** — no exception, `inserted` not incremented.

**The writer's own docblock names the fix and never applies it:**

> `MirrorFactWriter.php:21-22` — "An ingest path that feeds a child before its parent triggers
> an FK clue; **re-ordering to parent-first fixes the path**."

=== WHAT TO CHANGE ===

**Order rows parent-first in `write()` before `placeRow()` runs.** Do not weaken, drop, or defer
any FK constraint — reordering is strictly better because it loses no integrity guarantee.

Requirements:
1. **Derive the order from the ACTUAL relation graph, not a hardcoded table list.** Read the
   shipped FK declarations (`src/Laravel/Migrations/*.php` — note FKs are emitted from shared
   `Blueprint` helpers like `linkChild`/`participantLink`/`differenceLink`, so a naive
   `grep "->foreign("` UNDERCOUNTS them; the audit measured 53 constraints that way) and/or the
   catalog's `children` in `src/Schema/schema/mirror-catalog.json`. A parent-first ordering that
   is hardcoded will rot the moment a table is added — that has been this project's recurring
   failure mode.
2. **Cycles must not hang.** If the derived relation graph has a cycle (A is parent of B and B
   of A), a naive topological sort loops forever. Your ordering must terminate for ANY input,
   including hostile ones. If you use a topological sort, break ties deterministically and make
   the fallback explicit. **An unbounded sort is worse than the bug.**
3. **Preserve the existing behaviour for in-order input.** If rows already arrive parent-first,
   the output must be IDENTICAL — same order, same results. Assert that.
4. **Do not change what `inserted` counts.** A genuinely dropped row (e.g. a real FK violation
   that ordering cannot fix) must still not count, and must still surface as a clue.
5. **Keep `placeRow()`'s per-row semantics and all three clue buckets untouched.**

=== PROOF (verbatim output each) ===
1. **RED** — a test where a child row precedes its parent and is currently DROPPED. Use the real
   shipped DDL via `ShippedStoreSchema::capsuleFor()` (`tests/Store/ShippedStoreSchema.php`).
   **Turn `PRAGMA foreign_keys=ON`** — read that helper first, because it leaves enforcement OFF
   by default, which is precisely why the repo's suite is green while the live path loses data.
   Assert the child is ABSENT before your fix (count 0) and PRESENT after (count 1) — assert on
   what lands, not on an exception.
2. **GREEN** — same input, child present, `inserted` now counts it, no FK clue.
3. **In-order input unchanged** — byte-identical row order and results when the caller already
   feeds parent-first.
4. **Termination** — a test with a CYCLIC or otherwise hostile row set that finishes within the
   test's own bound. A hang must fail, not wedge. (Follow the repo's existing pattern of a
   deadline-enforced test; `VaultMtprotoAnswererHandshakeBudgetTest` SIGKILLs a wedged child.)
5. `timeout -k 10 900 vendor/bin/phpunit tests/Mirror tests/Ingest tests/Schema` — green. If a
   failure is in a file another lane owns, report it, do not fix it.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat`; and state exactly how you derived the parent-first order (which
   source of truth) and what happens on a cycle.

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.** I run live.
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l f` — duration right after the flags.
- `src/Schema/` is regex-allow-listed but the house style is `str_contains`/`in_array`; prefer it.
- Heavy comment style. Explain WHY, since "just order the rows" looks trivial until you know it
  is the difference between keeping and losing message payloads.
- **CONCURRENCY WARNING:** another lane owns `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`,
  `src/Teleframe/Ingest/UpdateIngestor.php` and the NF5 spec. Do not touch those.

=== RETURN ===
How you derived the order and from which source of truth, the cycle behaviour, whether you
weakened any constraint (you must not have), and all 7 proofs with exact command + verbatim
output tail.

I'll start by registering myself per doctrine, then read the actual files.

Now writing the test first (RED) before touching the source.
