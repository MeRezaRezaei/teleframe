Child level L2. Repo /home/me/Documents/projects/teleframe. You may nest (depth 3, disjoint files). **WRITE EARLY** — 6 lanes have been canceled this session. A PRIOR ATTEMPT at this task returned a truncated result and left NOTHING behind, so land the change and the test before you write your report.

You own:
- `src/Schema/Mirror/MirrorFactWriter.php`  (ONLY the row ordering inside `write()`)
- a test under `tests/Mirror/`

**CONCURRENCY:** another lane is editing `mirror-catalog.json`, `UpdateIngestor.php` and the
messages migration. Stay out of those. I have just edited `UpdateIngestor.php:740` — do not
revert it; it fixes a real bug (see below).

=== THE DEFECT: silent, permanent loss of message payloads ===

I independently confirmed both load-bearing facts:

    grep -c "usort|ksort|array_multisort" MirrorFactWriter.php UpdateIngestor.php MirrorIngesterFactory.php
      -> 0, 0, 0        (nothing anywhere orders the rows)

and at `MirrorFactWriter.php:330-334` an FK violation becomes a CLUE string with **no rethrow**,
while `$inserted++` sits ABOVE the catch — so a dropped row is not counted and **the watermark
advances past it**.

Meanwhile the repo states this feed order is NORMAL, in its own words:

> `src/Teleframe/Ingest/SafeDelete.php:40-41` — "A mirror is fed out of order, so a child row
> may legitimately be written before its parent exists; promoting 38 of those to enforced FKs
> converts a tolerated out-of-order write into a hard raise on Postgres."

and `2026_09_14_299999_create_tf_foreign_keys.php:65-98` promotes exactly three anyway.

MEASURED by the audit with the real shipped DDL and `PRAGMA foreign_keys=ON`: a
`messageMedia` child, a `MessageEntity` vector child, and a `reply_markup` button arriving
BEFORE their parent are each REFUSED with an FK violation and **silently dropped** — no
exception, `inserted` not incremented, watermark advanced.

The writer's own docblock at `:21-22` names the fix and never applies it:
> "An ingest path that feeds a child before its parent triggers an FK clue; **re-ordering to
> parent-first fixes the path**."

=== WHAT TO CHANGE ===

**Order rows parent-first in `write()` before `placeRow()` runs.** Do NOT weaken, drop, or defer
any FK constraint — ordering loses no integrity guarantee and fixes real loss.

1. **Derive the order from the ACTUAL relation graph, never a hardcoded table list.** Read the
   shipped FK declarations AND/OR the catalog's `children` in
   `src/Schema/schema/mirror-catalog.json`. **Warning:** a naive `grep "->foreign("` UNDERCOUNTS
   — the audit measured 53 constraints but FKs are emitted from shared `Blueprint` helpers
   (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`). Also note
   `mirror-catalog.json` is being edited concurrently by another lane — **read it fresh, and if
   your derived order depends on a field that lane is adding, use the migration-derived graph
   instead so you do not couple.**
2. **Cycles must not hang.** If the relation graph has a cycle, a naive topological sort loops
   forever. Your ordering must terminate for ANY input including hostile ones. Break ties
   deterministically and make the fallback explicit. **An unbounded sort is worse than the bug.**
3. **Preserve behaviour for in-order input byte-for-byte.** If rows already arrive parent-first,
   output must be IDENTICAL. Assert that.
4. **Do not change what `inserted` counts.** A genuinely dropped row (a real FK violation that
   ordering cannot fix) must still not count, and must still surface as a clue.
5. Keep `placeRow()`'s per-row semantics and all clue buckets untouched.

=== PROOF (verbatim output each) ===
1. **RED then GREEN**: a child row preceding its parent. Use the real shipped DDL via
   `ShippedStoreSchema::capsuleFor()` (`tests/Store/ShippedStoreSchema.php`) — **and turn
   `PRAGMA foreign_keys=ON`**, because that helper leaves enforcement OFF by default, which is
   exactly why this repo's suite is green while the live path loses data. Assert the child is
   ABSENT before (count 0) and PRESENT after (count 1). **Assert on what lands, not on an
   exception.**
2. **GREEN** — child present, `inserted` now counts it, no FK clue.
3. **In-order input unchanged** — identical row order and results when the caller already feeds
   parent-first.
4. **Termination** — a CYCLIC or hostile row set that finishes within the test's own bound. A
   hang must FAIL, not wedge. Follow the repo's existing deadline pattern
   (`VaultMtprotoAnswererHandshakeBudgetTest` SIGKILLs a wedged child).
5. `timeout -k 10 900 vendor/bin/phpunit tests/Mirror tests/Ingest tests/Schema` — green. If a
   failure is in a file another lane owns, REPORT it, do not fix it. **`MirrorIngesterSeamTest`
   is currently RED from another lane's in-flight work — report, do not revert.**
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat`; and state exactly which source of truth you derived the order
   from, and what happens on a cycle.

=== RULES ===
- **NO live Telegram. NO `.env` reads. NO live gate.** I run live.
- Do not commit/push. Working tree only.
- Timeout syntax: `timeout -k 5 20 php -l f` — duration right after the flags.
- `src/Schema/` is regex-allow-listed but house style is `str_contains`/`in_array`.
- Heavy comment style. Explain WHY — "just order the rows" looks trivial until you know it is
  the difference between keeping and losing message payloads.

=== RETURN ===
How you derived the order and from what source of truth, cycle behaviour, confirmation that no
constraint was weakened, and all 7 proofs with exact command + verbatim output tail.

I'll start by reading the files I own and the surrounding context.

Now let me read the FK source of truth and test helper.

Source of truth confirmed. Now writing the change.

Now the `write()` body and the two new methods.

Now the test file.

Found the bug: I break out before draining the stack. Fixing.

Now the RED proof — revert the fix temporarily and confirm the tests fail.

RED→GREEN proven. Now the full suite and phpstan.

Landed. Both files are in the working tree, uncommitted.

## How the order is derived, and from what source of truth

**The live migrated schema, read per `write()` call** — `Illuminate\Database\Schema\Builder::getForeignKeys($table)`, one query per table, cached in a `write()`-local `$graph` alongside the existing `$columns` / `$keys` caches.

I rejected the two sources you flagged, for measured reasons now recorded in `parentTables()`'s docblock:

- **`grep "->foreign("` undercounts.** Confirmed: the shipped FKs are emitted from shared `Blueprint` helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`, `factKey`), and the only statement of *which table is the child* is the `$table` argument at the call site (e.g. `2026_09_14_200031_create_tf_channel_participants_tables.php:96-141` applies `participantLink` six times from one definition).
- **`mirror-catalog.json` `children` is not a table graph at all.** It is a TL-constructor field map — `["media", "FK→MessageMedia"]`, `["entities", "1:N child"]` — and never names a relational table, so no coupling to that lane's in-flight edit.

`getForeignKeys()` answers on sqlite/MySQL/Postgres from one call each and sees whatever the host actually migrated.

## Cycle behaviour

`parentFirst()` is a Kahn sort shaped as **ascending scan + LIFO drain**, which gives three properties structurally rather than by tie-breaking luck:

- **Termination.** The scan is monotonic, a row is emitted once (scan path *or* stack pop, never both), and a table hands its waiters to the stack only on the `remaining === 0` transition, once per table. The loop runs **at most two turns on any input**.
- **Cycle exit.** Scan exhausted + stack empty + rows still parked ⇒ the graph is cyclic. Those rows are emitted in **ascending caller index order** with unblocking disabled — deterministic for any input, and the disabled pass is what prevents a row being emitted twice when a table empties mid-drain. Whatever the DB then refuses is refused for the real reason and lands in `fkClues` as before.
- **Stability.** Already-parent-first input never parks anything, so every row takes the direct scan path and output is the input array unchanged.

## No constraint weakened

`git diff --stat -- src/Laravel/Migrations/ src/Teleframe/Ingest/SafeDelete.php` → **empty**. The graph is read, never edited; `placeRow()`, `inserted`, and all three clue buckets are byte-identical.

## Proofs

**1 — RED then GREEN** (`PRAGMA foreign_keys = ON` in every test; `shippedConnection()` asserts `foreign_keys == 1`)

RED run — the `parentFirst()` call commented out:
```
1) ...::test_child_before_parent_is_refused_by_the_ddl_then_landed_by_the_writer
GREEN: the child that used to be dropped silently must now be IN the mirror
Failed asserting that 0 is identical to 1.

2) ...::test_all_three_curated_children_survive_being_fed_before_their_parents
+ 0 => 'tf_messages_media: FK constraint failed — SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed (... insert into "tf_messages_media" ...)',
+    1 => 'tf_messages_entities: FK constraint failed — SQLSTATE[23000]: Integrity constraint violation: 19 FOREIGN KEY constraint failed (... insert into "tf_messages_entities" ...)',
Tests: 4, Assertions: 19, Failures: 2.
```
GREEN run: count 0 → **1**, `inserted` 2, all clue buckets empty.

**2 — all three curated children fed before parents:** `inserted` 5/5, `fkClues` `[]`, one row in each of `tf_messages`, `tf_messages_media`, `tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_reply_markup_rows_buttons`.

**3 — in-order input unchanged:** asserted on the **observed INSERT sequence** via a query listener (`['tf_messages','tf_messages_media','tf_messages_entities']`, exactly the caller's order — not a re-grouping), plus byte-identical return arrays for a genuinely unplaceable orphan fed in both orders.

**4 — termination:** forked child, `DEADLINE_S = 20.0`, parent `SIGKILL`s on timeout (repo's `VaultMtprotoAnswererHandshakeBudgetTest` pattern). Hostile set = real FK cycle (`tf_cycle_a` ⇄ `tf_cycle_b`) + 4000-row **self-referencing** table (the quadratic shape) + a shipped orphan. In-process timing: `4000 self-referencing rows: 0.189s, inserted=1, fkClues=3999, landed=1`.

**5 — `timeout -k 10 900 vendor/bin/phpunit tests/Mirror tests/Ingest tests/Schema`**
```
Tests: 577, Assertions: 23961, Failures: 2, Skipped: 1.
```
Both failures are the **other lane's** files, reproduced with my change fully reverted (`git checkout -- src/Schema/Mirror/MirrorFactWriter.php` → same 2 failures):
- `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`
- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest::test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list` — `tf_message_medias => [message_media_id]` missing from the allow-list

Reported, not fixed. `MirrorIngesterSeamTest` was **green** at my run (`OK (8 tests, 30 assertions)`).

**6 — `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`**
```
Line Schema/Mirror/MirrorCatalog.php
117    Offset 'context' on array{parentLabel: string, field: string, ctor?: string, type?: string, context: list<string>} on left side of ?? always exists and is not nullable.
🪪  nullCoalesce.offset
[ERROR] Found 1 error
```
`src/Schema/Mirror/MirrorFactWriter.php` — **0 errors**. The one remaining error is in `MirrorCatalog.php`, which the other lane has in its working set. So the run is **not** `[OK] No errors`, and not because of my change.

**7 — `php -l` both files: `No syntax errors detected`.**
```
 src/Schema/Mirror/MirrorFactWriter.php | 399 ++++++++++++++++++++++++++++++++++++++++-
 1 file changed, 397 insertions(+), 2 deletions(-)
?? tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php
```

One caveat worth recording: the two `tf_cycle_*` tables are the only synthetic DDL here, and deliberately so — the shipped schema is acyclic, so the cycle the sort must survive cannot be expressed by shipped migrations at all.
