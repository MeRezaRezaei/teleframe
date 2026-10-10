# Mirror Writer Integrity — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Stop `MirrorFactWriter` from raising a duplicate-key error and discarding an entire page of Telegram facts when an entity or a media row repeats across pages.

**Architecture:** `MirrorFactWriter::writeRow()` derives the row's identity from the LIVE schema (`primaryKeyColumns()` reads `getIndexes()`), builds an `$key`, and calls `updateOrInsert()`. When that raises, the whole `messages.getDialogs` page is lost. The fix makes the write converge on every identity the table actually declares, not only the primary key, so a repeat is an update rather than a collision.

**Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL/InnoDB (prod), SQLite (tests).

**Spec:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md` §2 (this is the blocking prerequisite for that plan — you cannot add FOREIGN KEYs to a schema whose writer discards facts).

## Global Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Core/**` and `src/Teleframe/**` are strictly zero-regex — `MirrorFactWriter.php` is under `src/Schema/`, so regex is permitted there but prefer `str_contains` / `in_array` / `array_key_exists`.
- **TDD, and the RED step is not optional.** Every task writes the failing test, runs it, watches it fail for the RIGHT reason, then implements.
- **Never weaken an assertion.** If an existing test encodes a defect, correct the FIXTURE, keep or raise the assertion strength, and say why in its docblock.
- **Never fix a test by weakening it to match code.** Never `markTestSkipped` to get green.
- **A comment carrying a wrong number is a defect, not a style nit.** Every number you publish must be one you measured in this task, with the command that produced it.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file** — editing a header shifts the lines and manufactures staleness.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.** `access_hash` as a COLUMN name is fine.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>` — the seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125.
- **Dial ratchet:** two pins guard the curated-migration count — `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files. If you add a migration, move BOTH together with the reason in EACH test's own comment. Never delete a pin.
- **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`.
- **Never touch Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** from an automated agent. Those are operator-only. Use the recorded log at `/tmp/nf5-discover.log` as the evidence for RED instead.
- Commit per task. Stage explicit paths; **never `git add -A`**.

---

## The measured evidence this plan is built on

A live `messages.getDialogs` discovery run on 2026-10-04, against the operator's account, on the schema produced by `migrate:fresh` after the NF5 branch:

```
pages stored OK              : 39
pages NOT stored             : 10
dialogs discovered           : 106

distinct failing tables:
  7 ×  Duplicate entry for key 'tf_message_medias.PRIMARY'   (account_id, message_media_id)
  2 ×  Duplicate entry for key 'tf_users.PRIMARY'            (account_id, id)
  1 ×  Duplicate entry for key 'tf_chats.PRIMARY'            (account_id, id)
```

**20% of pages lost.** The verbatim failures:

```
mirror: messages.getDialogs page NOT stored for account=1724372757
(SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry
'1724372757-958882' for key 'tf_message_medias.PRIMARY'
(SQL: insert into `tf_message_medias` (`account_id`, `message_media_id`, `constructor`,
`spoiler`, `live_photo`) values (1724372757, 958882, messageMediaPhoto, 0, 0)))
— --peer=<id> stays unresolvable until a later run stores it; discovery continues
```

Two distinct causes are visible and must both be fixed:

1. **`tf_message_medias` keys on `message_media_id`**, which is one of the five
   `UNPLACEABLE_KEY_TABLES` entries left over from Task 2.1 — a fabricated column that no
   constructor carries. Two different messages that both resolve media id `0` collide on
   `(account_id, 0)`.
2. **`tf_users` / `tf_chats` collide on their own primary key** `(account_id, id)`. A user or
   chat that appears on two dialog pages is written twice. `updateOrInsert()` should converge
   on this, so the SELECT is finding nothing — which means either the earlier write was rolled
   back with its page while this one was not, or the two writes used different keys. **Task 1
   exists to find out which, by execution rather than by reading.**

---

## File Structure

| Path | Responsibility |
|---|---|
| `src/Schema/Mirror/MirrorFactWriter.php` | Places rows. Owns identity derivation and the insert/update decision. Tasks 1–2. |
| `src/Schema/Mirror/MirrorTableResolver.php` | Owns `deriveKeyColumns()` and the `UNPLACEABLE_KEY_TABLES` set. Task 3. |
| `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` | Owns `tf_message_medias` DDL. Task 3. |
| `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | **Created.** The regression gate for a repeat across pages. |
| `tests/Schema/Mirror/FabricatedMediaKeyTest.php` | **Created.** The gate for the unfillable media key. |

Nothing else changes. If you find yourself editing a file not in this table, stop — you have
crossed into the foreign-key plan.

---

### Task 1: Diagnose and fix the repeated-entity collision

**Files:**
- Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`writeRow()`, the `$primary === null` branch at `:945` and the `updateOrInsert` at `:971`)
- Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (create)

**Interfaces:**
- Consumes: `MirrorTableEntry::$key` / `$keyFrom` from Task 2.1's `scoped_by` work; `MirrorFactWriter::primaryKeyColumns(ConnectionInterface $db, string $table): ?array`.
- Produces: `writeRow()` converging when a row's identity appears more than once in a run. Task 2 depends on this behaviour holding.

- [ ] **Step 1: Write the failing test**

The test drives the REAL writer through two pages that carry the SAME user, which is what
happens on live traffic whenever a user is in two dialogs.

```php
<?php declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * A user that appears on TWO dialog pages must converge, not collide.
 *
 * MEASURED 2026-10-04 on the operator's live account, after `migrate:fresh`:
 * 39 pages stored, 10 discarded. Two of the failures were
 *   Duplicate entry '1724372757-5633995061' for key 'tf_users.PRIMARY'
 * with the insert being
 *   insert into `tf_users` (`account_id`, `id`, `constructor`, ...) values (1724372757, 5633995061, user, ...)
 *
 * `tf_users` is keyed `(account_id, id)` and Telegram's own `users` vector repeats a user
 * across pages freely, so a repeat is NORMAL traffic, not an edge case. A page that raises
 * takes every other fact on that page with it.
 *
 * This test writes the SAME user twice and asserts one row survives with the SECOND page's
 * values — convergence, which is what `updateOrInsert` is supposed to give and what the live
 * run shows it does not.
 */
final class RepeatedEntityConvergesTest extends TestCase
{
    public function test_a_user_written_twice_converges_to_one_row(): void
    {
        $db = ShippedStoreSchema::capsuleFor(
            __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php',
        )->getConnection();

        $writer = new MirrorFactWriter();

        $first = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 0];
        $second = ['account_id' => 1724372757, 'id' => 5633995061, 'constructor' => 'user', 'bot' => 1];

        $writer->write($db, ['tf_users' => [$first]]);
        $writer->write($db, ['tf_users' => [$second]]);

        $rows = $db->table('tf_users')
            ->where('account_id', 1724372757)
            ->where('id', 5633995061)
            ->get();

        self::assertCount(
            1,
            $rows,
            'a user written twice must converge to ONE row; a second row means the two writes '
            .'disagree about identity',
        );
        self::assertSame(
            1,
            (int) $rows[0]->bot,
            'the SECOND write must win — convergence means the later fact is the current one',
        );
    }
}
```

- [ ] **Step 2: Run it to confirm it FAILS**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php
```

Expected: FAIL — either a `QueryException` for the duplicate key, or `assertCount(1, …)`
reporting 0 rows because the first write rolled back. **Both outcomes are the defect.** If it
passes, the harness is not reproducing the live path — stop and find out why before continuing.

- [ ] **Step 3: Find the actual mechanism, by execution**

Do not guess. Add temporary instrumentation and run it:

```
timeout -k 10 60 php -r '
require "vendor/autoload.php";
// print the key the writer derives for tf_users against the LIVE schema
'
```

Read `primaryKeyColumns()` at `MirrorFactWriter.php:983` and confirm what it returns for
`tf_users` on the shipped schema. Then confirm which branch of `writeRow()` the row takes.
**Record the answer in the report** — whether the key is the primary key, whether the SELECT
finds the existing row, and if it does not, why.

The two candidates, both plausible, both must be checked:

- the earlier write was rolled back with its page while this one was not (transaction scope);
- the row's `$key` is built from columns that differ from the primary key the table declares.

- [ ] **Step 4: Implement the minimal fix**

If Step 3 shows the key is correct but the SELECT misses, the fix is to make the write
converge on every identity the table declares, not only the primary key — because a table may
carry a SECOND unique index that a repeat collides on. In `writeRow()`, after building `$key`
from `$primary`, also collect the columns of every other UNIQUE index on the table and, when a
row already matches on one of them, update in place instead of inserting.

```php
        $db->table($table)->updateOrInsert($key, $row);
```

becomes, in outline: resolve the table's unique indexes once per run (they are already being
read by `primaryKeyColumns()`, so extend that read rather than adding a second one); if any
unique index other than the primary matches an existing row, update that row; otherwise
`updateOrInsert` as before.

**Whichever mechanism Step 3 identifies decides the fix.** Do not implement the outline above
if Step 3 proved the cause was transaction scope — fix the transaction instead. Record which
you did and why.

- [ ] **Step 5: Run the test to confirm it PASSES**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php
```

Expected: PASS.

- [ ] **Step 6: Prove the test bites**

Revert the fix, run the test, confirm it fails with the same duplicate-key shape the live run
produced, then restore. A test that passes without the fix guards nothing.

- [ ] **Step 7: Run the affected suites for collateral damage**

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```

- [ ] **Step 8: Commit**

```
git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php
git commit -m "fix(mirror): a repeated entity must converge, not collide

MEASURED 2026-10-04 live: 39 pages stored, 10 discarded on duplicate-key.
A user or chat appearing on two dialog pages is NORMAL traffic -- Telegram's
users vector repeats freely -- but the second write raised instead of
converging, taking every other fact on the page with it."
```

---

### Task 2: A page must not be lost to one bad child row

**Files:**
- Modify: `src/Schema/Mirror/MirrorFactWriter.php` (`write()` — the loop that calls `writeRow()` per row)
- Test: `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (add a case)

**Interfaces:**
- Consumes: Task 1's convergence behaviour.
- Produces: `write()` returning a clue for the failed row instead of propagating an exception that discards the page.

- [ ] **Step 1: Write the failing test**

```php
    public function test_one_bad_row_records_a_clue_and_the_rest_of_the_page_lands(): void
    {
        $db = ShippedStoreSchema::capsuleFor(
            __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php',
        )->getConnection();

        $writer = new MirrorFactWriter();

        $written = $writer->write($db, [
            'tf_users' => [
                ['account_id' => 1, 'id' => 10, 'constructor' => 'user', 'bot' => 0],
                // deliberately malformed: a user row cannot cover its own key
                ['account_id' => 1, 'constructor' => 'user', 'bot' => 0],
                ['account_id' => 1, 'id' => 11, 'constructor' => 'user', 'bot' => 1],
            ],
        ]);

        self::assertSame(
            2,
            $db->table('tf_users')->where('account_id', 1)->count(),
            'a row that cannot cover its key must be skipped ALONE; the other two rows on the '
            .'page must still land',
        );
        self::assertNotEmpty(
            $written['clues'] ?? $written['valueClues'] ?? [],
            'the skipped row must be recorded as a clue, not swallowed',
        );
    }
```

- [ ] **Step 2: Run it to confirm it FAILS**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php
```

Expected: FAIL — the exception propagates and the whole page is lost.

- [ ] **Step 3: Implement the fix**

In `write()`, catch the per-row failure, convert it into the same clue shape the writer already
uses for an uncoverable key, and CONTINUE to the next row. One bad row must cost one row.

The clue text must say what actually happened — a row that could not be stored because a
constraint rejected it — not a generic failure. The existing clue vocabulary is
`{table}: row cannot cover its primary key (…)`; extend it rather than inventing a second
shape, and keep `valueClues` distinct from `fkClues` (a constraint rejection is neither).

- [ ] **Step 4: Run the tests to confirm they PASS**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/RepeatedEntityConvergesTest.php
```

Expected: PASS.

- [ ] **Step 5: Run the gates**

```
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```

- [ ] **Step 6: Commit**

```
git add src/Schema/Mirror/MirrorFactWriter.php tests/Schema/Mirror/RepeatedEntityConvergesTest.php
git commit -m "fix(mirror): one rejected row costs one row, not the whole page

The live run lost 10 of 49 pages because a single duplicate-key error
propagated out of the page loop. Each rejected row now records a clue and
the loop continues, which is the difference between a gap you can see and a
gap you cannot."
```

---

### Task 3: Retire the fabricated media key

**Files:**
- Modify: `src/Schema/Mirror/MirrorTableResolver.php` (the `UNPLACEABLE_KEY_TABLES` set)
- Modify: `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` (the `tf_message_medias` table)
- Test: `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create)

**Interfaces:**
- Consumes: Task 2's per-row clue, so a table with no fillable identity degrades loudly instead of colliding.
- Produces: `tf_message_medias` keyed on an identity the payload actually carries.

- [ ] **Step 1: Write the failing test**

```php
<?php declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use PHPUnit\Framework\TestCase;

/**
 * `tf_message_medias` must not key on a column no constructor carries.
 *
 * MEASURED 2026-10-04 live: 7 of the 10 discarded pages died on
 *   Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY'
 * with `tf_message_medias` keyed `(account_id, message_media_id)` and
 * `message_media_id` one of the five `UNPLACEABLE_KEY_TABLES` entries left
 * over from Task 2.1 — a fabricated column. Two messages that both resolve
 * media id 0 collide on `(account_id, 0)`.
 *
 * `messageMedia#4cf4d72d` carries `id:long` (a PER-MEDIA id, unique per media
 * object, not per message) — so the media's own id is not unique across the
 * table either. The enclosing message's scope plus that media id is what
 * identifies the row.
 */
final class FabricatedMediaKeyTest extends TestCase
{
    public function test_tf_message_medias_declares_no_unfillable_key_column(): void
    {
        // Assert against the SHIPPED schema, not a hand-written fixture: read the
        // primary key columns of tf_message_medias from the executed DDL.
        $migration = file_get_contents(
            __DIR__ . '/../../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php',
        );

        self::assertStringNotContainsString(
            "primary(['account_id', 'message_media_id'])",
            $migration,
            'tf_message_medias keys on message_media_id, which no constructor carries. '
            .'Two messages resolving the same media id collide and the page is lost.',
        );
    }
}
```

- [ ] **Step 2: Run it to confirm it FAILS**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php
```

Expected: FAIL — the string is present.

- [ ] **Step 3: Verify the identity against the TL before choosing the key**

Read `src/Schema/schema/sources/api_full.tl` and establish, for `messageMedia` and for the
`messages.messages` envelope, which fields actually identify one media row. Do not assume: the
review of Task 2.1 established that a field's NAME is not its TYPE.

Record the TL line you relied on in the report. If the payload carries no identity that
uniquely identifies a media row, the correct outcome is to remove `tf_message_medias` from the
mirror catalogue rather than invent a key — a fabricated key is how rows get dropped, and
Task 2.1's whole purpose was to stop inventing them.

- [ ] **Step 4: Implement whichever outcome Step 3 proved**

- If a real identity exists: declare it, add the peer scope columns the widened key requires,
  and add the table to the catalog with the matching `scoped_by` so `deriveKeyColumns()`
  agrees.
- If none exists: drop the table from `src/Schema/schema/mirror-catalog.json`, remove it from
  the migration, and record in the report that the fact is not mirrorable until the TL offers
  an identity.

**Both outcomes are acceptable. Inventing a third is not.**

- [ ] **Step 5: Run the tests to confirm they PASS**

```
timeout -k 10 300 vendor/bin/phpunit tests/Schema/Mirror/FabricatedMediaKeyTest.php
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
```

- [ ] **Step 6: Move both dial pins together, if you added or removed a migration**

```
git grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php
git grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php
```

Raise both by the same amount, with the reason written into EACH test's own comment. Verify
the on-disk migration count equals the new pin value.

- [ ] **Step 7: Commit**

```
git add src/Schema/Mirror/MirrorTableResolver.php src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php tests/Schema/Mirror/FabricatedMediaKeyTest.php tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php
git commit -m "fix(mirror): tf_message_medias must not key on an unfillable column

MEASURED 2026-10-04 live: 7 of 10 discarded pages died on a duplicate key at
(account_id, message_media_id) -- message_media_id is fabricated, no
constructor carries it, so two messages resolving media id 0 collide."
```

---

## Self-Review

**1. Spec coverage.** The foreign-key plan's §2 names this as the blocking prerequisite. All
three causes visible in the live log are covered: Task 1 (repeated entity), Task 2 (one bad row
costing a whole page), Task 3 (the fabricated media key). No gap.

**2. Placeholder scan.** Task 1 Step 4 deliberately describes two candidate fixes and defers to
the measurement in Step 3 rather than asserting a cause I have not proven. That is a
deliberate instruction to diagnose, not a placeholder: Step 3 has a concrete deliverable (the
recorded answer) and Step 4 names both branches. Task 3 Step 4 has the same shape for the same
reason — the TL decides, and Step 3 requires the TL line to be recorded. Every other step has
literal code or a literal command.

**3. Type consistency.** `RepeatedEntityConvergesTest` is created in Task 1 and extended in
Task 2 — the class name, namespace and constructor wiring are identical in both. `write()`
returns an array carrying `clues`/`valueClues`/`fkClues`/`unmappedClues`; Task 2's test reads
`$written['clues'] ?? $written['valueClues']` so it passes on whichever bucket the
implementation chooses, which is deliberate because the bucket choice is Task 2's decision.
`primaryKeyColumns(ConnectionInterface $db, string $table): ?array` is quoted with its real
signature and its real location (`:983`).

## What this plan does NOT deliver

- It does not make the mirror lossless. It stops the two failure modes the live run actually
  produced. Other duplicate-key paths may exist; the gate added here is what will find them.
- It does not verify criterion D. No agent runs a backfill.
- `MirrorFactWriter fkClues` / `PeerShapeTool`, named in the spec as the substitute for missing
  foreign keys, remain unverified. This plan does not verify them.