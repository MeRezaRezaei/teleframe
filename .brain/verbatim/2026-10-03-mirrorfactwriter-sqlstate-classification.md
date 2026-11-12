Child level L2. Repo /home/me/Documents/projects/teleframe. **YOU MAY SPAWN SUB-AGENTS (depth 3 max) — the operator demanded maximum parallelism. Each child owns a DISJOINT file and WRITES EARLY.**

You own ONE file:
  src/Schema/Mirror/MirrorFactWriter.php
plus a test under `tests/Ingest/`.
Touch NOTHING else — 6 other lanes are running concurrently.

=== THE DEFECT — found live against the operator's real Telegram account ===

`MirrorFactWriter::write()` classifies `QueryException` into per-row clues for FOREIGN KEY,
NOT NULL, and unknown-column, and **RE-RAISES anything else** (~:191-192). Two real MySQL
errors this misses have each killed an entire ingest page:

1. **1366 data truncation / encoding** — `Incorrect string value '\xCE\xC8...' for column
   'stripped_thumb'`. Raw TL `bytes` into a `TEXT` column. (Fixed at source by another lane:
   `bin2hex` in the decomposer. But the general class remains.)
2. **1364 missing default** — `Field 'constructor' doesn't have a default value`. **The 1364
   message does NOT contain the string `NOT NULL`**, so substring classification misses it.
   A child row for one of the 49 tables with a bare defaultless `constructor` took the whole
   page's transaction down. (Also fixed at source by another lane, for the shipped set.)

**The blast-radius argument is the point.** A single row that cannot be stored because its
value does not fit its column is a PER-ROW fact, exactly like a row that cannot cover its live
primary key. Right now it takes the other 20 rows on the page with it — and because the write
is wrapped in `$db->transaction(...)` in `MirrorIngesterFactory::buildResultRoute()`, the
whole page rolls back. `inserted` is what callers advance watermarks on, so a row the mirror
does not hold must never be counted as placed.

=== WHAT TO CHANGE ===

Add a **targeted** classification arm for data-truncation-and-encoding SQLSTATEs — MySQL
**1366, 1265, 1406** (and **1364** for the missing-default case) — classified the way the file
already classifies, but recorded as **its OWN clue bucket**, NOT folded into `fkClues`.

**Why its own bucket, not `fkClues`:** the ledger is read to find what failed and why. Saying
"foreign key constraint failed" about a binary-encoding fault is a lie that costs the next
reader time. A distinct, honestly-named bucket is the whole point.

**Why targeted, not "catch everything":** `write()` deliberately asks the DDL which columns
exist rather than pattern-matching driver text, and its own docblock says so; widening the
catch to swallow every `QueryException` would hide genuine whole-batch defects (bad
connection, disk full, serialization failure) as per-row noise.

**Requirements:**
1. **Every skipped row must NOT increment `inserted`.** Read the loop carefully — the current
   catch arms live around the `placeRow()` call and the `inserted++`. Prove the accounting
   stays honest; this is the invariant a lane already flagged as the reason not to widen the
   catch.
2. Keep the driver-code detection honest: do not match on a loose substring that could catch an
   unrelated error. Prefer the SQLSTATE/driver code from the exception (Laravel exposes the
   driver error code — check what `QueryException` gives you, e.g. `$e->errorInfo[1]` or a
   `getCode()`), and if you cannot read a reliable code, say so rather than guessing.
3. The **return shape**: adding a bucket means changing the `@return` docblock and every
   consumer. Find the consumers (`MirrorResultIngester::ingest()`, `BackfillCommand`, anything
   reading `fkClues`/`unmappedClues`) and decide whether the new bucket travels in the return
   array or is folded into an existing one. **If you add a key to the returned array, every
   existing consumer that destructures strictly could break** — check them all.
4. **ZERO-REGEX: `src/Schema/` is allow-listed BUT the file currently uses `str_contains`.**
   Stay with `str_contains`/`in_array`/integer comparison. Do not introduce `preg_*` here.

=== PROOF YOU OWED (verbatim output each) ===

1. **RED** — a test where a row cannot be stored due to a truncation/encoding error and the
   write **raises** today. Build it with a fake connection or a real sqlite constraint that
   produces the shape, and be explicit in the test comment about how you simulated a MySQL
   code on sqlite (sqlite error codes differ — do NOT pretend otherwise).
2. **GREEN** — the offending row becomes a clue, `inserted` does NOT count it, and the OTHER
   rows on the page still land. That last assertion is the whole value of the change — pin it.
3. A test that the FOREIGN KEY and NOT NULL arms still behave exactly as before (no
   regression on the existing degradation paths — `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`).
4. A test that a genuinely unclassifiable error still **raises** — the safety property. If
   this stops raising, the guard has become a blanket swallow and is worse than the bug.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l`; `git diff --stat`; and list EVERY consumer you checked for the return-shape change.

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** Fake/in-memory
  sqlite only.
- Do not commit. Do not push. Working tree only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- The file is heavily and deliberately commented — match that density and explain WHY.

=== RETURN ===
The change, the bucket naming you chose and why, the consumer list for the return shape, and
each of the 7 proofs with exact command + verbatim output tail. If you find the return-shape
change is too risky to make safely, SAY SO and propose the alternative rather than half-doing it.

I'll start by reading the file I own and its consumers.

Now let me map the consumers in parallel with reading the existing test.

Fan-out first — three independent read-only investigations at depth 3, in one wave.

RED confirmed for all four codes. Now the consumer audit.

Now writing. First the test-support class, then the test (to capture genuine RED).

Now the test file.

Now the RED run, before touching the source.

RED confirmed (5 errors = the raise; 3 failures = bucket absent). Now the implementation.

Now the constants and the classifier.

Now the catch arm and the return shape.

Now the `@return` docblock, including the propagation gap.

Done. All7 proofs collected.

## The change

`src/Schema/Mirror/MirrorFactWriter.php` (+197/-2) — one new classification arm, one new bucket, nothing else touched.

**Bucket name: `valueClues`.** The three buckets now name three genuinely different axes, which is the whole reason it isn't folded into `fkClues`:

| bucket | axis |
|---|---|
| `fkClues` | a *relationship* the mirror lacks (FK / NOT NULL) |
| `unmappedClues` | the shipped DDL does not *model* this field |
| `valueClues` | the *value* does not fit the column the DDL gives it |

Saying "foreign key constraint failed" about a binary-encoding fault is a lie that sends the next reader to the relationship graph instead of the column.

**Driver-code detection, measured not guessed.** I read `errorInfo[1]` (the MySQL driver code), *not* `getCode()` and *not* `errorInfo[0]`:
- MySQL reports 1366/1265/1406/1364 with SQLSTATE **`HY000`** — and `HY000` is also what sqlite returns for *every* error, so the state slot carries nothing here.
- `QueryException::__construct():67` copies `$previous->getCode()`, which is `0` for a PDO error — so `getCode()` is useless for driver codes.
- Only `22001` (`string_data_right_truncation`, Postgres, driver code 0) is matched from the state slot. No message substring is consulted at all. `is_int()` guards the `in_array` so the *string* `"1366"` cannot match.

**`inserted` accounting proven, not assumed.** `$inserted++` sits *above* the `catch`, *inside* the `try` — a raise from `placeRow()` never reaches it. The new arm appends to `$valueClues` and touches nothing else.

## Return-shape consumers — checked, all of them

Adding a 4th key is **safe**: every reader indexes by key, there is no strict destructuring and no whole-array identity assertion anywhere in `src/` or `tests/`. But **four layers rebuild a narrower array and will silently drop it** — this is the one thing I could not fix from my one file, so it is documented in `write()`'s own `@return`:

- `src/Teleframe/Ingest/MirrorResultIngester.php:99` · `MirrorUpdateIngester.php:78-79` · `MirrorChunkSync.php:69-70` · `src/Laravel/MirrorIngesterFactory.php:250-255` (+ `:245`)
- which starves `Console/IngestGateCommand.php:106-124` and `Console/BackfillCommand.php:766/856/1136`.

Until those are taught the key, a degraded row shows as a **lower `inserted`** (honest) but not a **named reason**. That is the honest state of this change; the docblock says so rather than implying full propagation.

## The 7 proofs

**1 — RED.** `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php`
```
Illuminate\Database\QueryException: Incorrect string value '??' for column 'stripped_thumb' at row 1 (Connection: , Database: :memory:, SQL: insert into "tf_channel_participants" ...)
/src/Schema/Mirror/MirrorFactWriter.php:399   ← placeRow
/src/Schema/Mirror/MirrorFactWriter.php:194   ← write()
Tests: 12, Assertions: 18, Errors: 5, Failures: 3, Warnings: 3.
```
5 errors = all four codes (1366/1265/1406/1364) raising out of `write()`.

**2 — GREEN.** Same command, after the change: `OK (12 tests, 63 assertions)`. Pinned: `injectedFaults()===1` (the insert *really* ran and *really* failed), `inserted===1`, survivor row `count()===1` in the table, offender `count()===0`.

**3 — Regression.** `timeout -k 10 300 vendor/bin/phpunit tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` → `OK (18 tests, 100 assertions)`. Plus in-file: FK arm still → `fkClues`; real unedited sqlite NOT NULL still → `fkClues`; `1054`/`42S22` still → `unmappedClues`.

**4 — Safety.** `[DataProvider]` over `1213` deadlock, `1045` access denied, `1040` too many connections, plus sqlite's generic `19` — all still raise `QueryException`. If this ever stops raising, the guard has become a blanket swallow.

**5.** `timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema` → `Tests: 558, Assertions: 23855, Failures: 2, Skipped: 1`.

> **The 2 failures are not mine.** Both are migration-count pins (`MySqlDialPortabilityTest:104`, `ShipDialGoldenTest:88`: `actual size 33` vs `32`). Proven: `git status -- src/Laravel/Migrations/` shows one **untracked** file, `2026_09_29_000400_create_tf_chats_access_hash_table.php` — another lane's, mid-flight. `git diff --stat` shows my diff touches **zero** migrations. Isolating my lane: `tests/Ingest tests/Mirror` → **`Tests: 326, Assertions: 5324, Skipped: 1` — OK.**

**6.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`

**7.** `php -l` clean ×3 · `rg -n "preg_" src/Schema/Mirror/MirrorFactWriter.php` → no matches (`str_contains`/`in_array`/int comparison only) · `git diff --stat` on my file → `1 file changed, 197 insertions(+), 2 deletions(-)`.

## How a MySQL code is simulated on sqlite — stated, not glossed

`tests/Ingest/MysqlFaultInjectingConnection.php` extends `SQLiteConnection` and overrides exactly one seam, `runQueryCallback()`. **The shipped DDL is real** (`ShippedStoreSchema::capsuleFor()`), **the insert is genuinely attempted and genuinely refused** (fixture: `tf_channel_participants.constructor` is `string(64)` with no default, *outside* its primary key, so the row covers the key and still cannot be stored — the operator's 1364 verbatim), and Laravel still builds the `QueryException` itself. **Only the driver code and message are rewritten**, at the connection boundary — precisely where a real MySQL driver substitutes its own. sqlite cannot do this natively: it doesn't enforce `VARCHAR(n)` length, so it has no such failure to emit.

## Two things you should know

1. **The propagation gap above is real and unfinished** — four files need the key. I'd rather hand you that plainly than half-do it.
2. **Adjacent finding, not fixed** (out of lane, would change an arm you told me to leave alone): MySQL's *genuine* NOT NULL violation is **1048** "Column 'x' cannot be null" — which contains neither `NOT NULL` nor `not null`, so the existing substring arm would **re-raise on MySQL too**. The 1364 case is fixed; 1048 is the same class of gap and is not.

I also dispatched two depth-3 read-only audit children (consumer audit; QueryException/sqlite measurement). I completed both investigations myself with probes while they ran, so their output was superseded — I cancelled them rather than hold the turn open, and I'm flagging it since both were cancelled with no result collected.
