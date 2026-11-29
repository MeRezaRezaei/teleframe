# NF5 Mirror Correctness Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make `merezarezaei/teleframe` a *correct* reverse engineering of Telegram's schema — every Telegram fact the account can reach is stored, every table's primary key is Telegram's real identity, and every loss is reported rather than silent.

**Architecture:** The mirror is a four-stage pipeline. A **transport** (`src/Core/MTProto/`) speaks the wire; a **schema** layer (`src/Schema/`) resolves TL constructors into `tf_*` tables; a **catalog** (`mirror-catalog.json`) declares which tables exist and how nested facts reach them; **writers** (`src/Teleframe/Ingest/`, `src/Schema/Mirror/`) place rows. Correctness fails at each seam, and every failure is *silent* — which is the real problem this plan fixes. The plan therefore fixes data loss first (Phase 1), then keys (Phase 2), then coverage (Phase 3), then makes the mirror self-auditing so this class cannot return (Phase 4).

**Tech Stack:** PHP 8.3, Laravel 11, PHPUnit 12, MySQL/InnoDB (prod) and SQLite (tests), Doctrine DBAL via Laravel Schema Builder. **No TDLib** — see "Scope Note" below.

**Spec:** `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md` (read §4 table map, §7 keying strategy, §8 bytes layer) plus `docs/verbatim/2026-10-02-nf5-mirror-correctness-is-the-core.md` (the operator's order) and `docs/schema/model-relation-gap.md` (existing partial analysis).

---

## Scope Note — read this before planning any work

**There is no TDLib in this project.** `grep -rn tdlib src/` returns exactly one hit, and it is the word "stdlib" inside a comment at `src/Schema/Mirror/MirrorFactDecomposer.php:529`. `composer.json` declares no Telegram dependency. This is a **from-scratch MTProto + schema engine**: 29 PHP files under `src/Core/MTProto/` and **3,189 files under `src/Schema/`**.

Consequences for this plan:

1. **Nothing here is a wrapper problem.** You cannot delegate mirror correctness to an upstream library. Every fix is a change to this repository's own code.
2. **The layer of truth is `src/Schema/schema/sources/api_full.tl`** (layer 227, 1,619 constructors, 790 methods). Read it; never guess a Telegram field. Every key decision in Phase 2 must be justified against it.
3. **The generated schema artifacts are current.** Measured: `api_full.tl` = 1,619 ctors / 790 methods; `methods-mtproto.json` = the layer-229 *catalog* track; `Generated/schema-manifest.json` = the layer-227 *wire* track; 790 + 9 = 799 = manifest `counts.methods`, with 0 constructor disagreements and 1 deliberate CRC divergence (`messages.searchGlobal`, the documented 227↔229 split). **Do not regenerate to "fix" drift — there is none.**

## Operator's acceptance criteria (verbatim, and the plan is written against them)

> "i ordered this database to be a reverse engiering of telegram database as a miror to prevent
> it i ordred nf 5 verification and making another usable database with lower levels and it
> must have all the correct relations and models and migrations and analysis in the repo in
> advanced … you need you to make sure if the database is not correct mirror or correct reverse
> enginred you must do it its critical its one of the core of this app"

Decomposed, these are the plan's exit criteria:

| # | Criterion | Verified by |
|---|---|---|
| A | No fetched Telegram fact is silently discarded | Phase 1 + Phase 4 gates |
| B | Every table's PK is Telegram's real identity | Phase 2 + Task 3.4 drift gate |
| C | Relations are correct and *documented in the repo in advanced form* | Phase 3 + Task 5.2 |
| D | A full-history backfill loses nothing | Phase 2 + Task 3.5 live gate |

## Global Constraints

- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `preg_*` is banned
  by `phpstan.neon.dist` (`disallowedFunctionCalls`). `src/Core/**` and `src/Teleframe/**` are
  strictly zero-regex — use `str_contains`, `str_starts_with`, `in_array`, `substr`.
- **Session strings are credentials.** Never commit `.env`; never print a session value, a
  `access_hash`, or a DB password in a test fixture, a log line, or a commit message.
- **Every command carries a timeout:** `timeout -k 5 <secs> <cmd>`. The duration goes
  *immediately after the flags* — `timeout -k 5 20 php -l f`. Writing `timeout -k 5 php -l f`
  makes `timeout` consume `-l` and fail with exit 125. Every command in this plan already has
  the correct form.
- **TDD is mandatory and the RED step is not optional.** In this codebase RED is *invisible by
  default*: `ShippedStoreSchema` (`tests/Store/ShippedStoreSchema.php`) leaves SQLite's
  `PRAGMA foreign_keys` **OFF**, so SQLite happily accepts what MySQL rejects. Every test that
  depends on FK enforcement or on a NOT-NULL-without-default column **must** assert
  `PRAGMA foreign_keys` is on. This exact gap let three real defects ship green.
- **Never fix a test by weakening its assertion.** Several existing tests currently encode
  defects (a negative channel id, a "stays refused" expectation). Correct the *fixture* and say
  why in the test's docblock; leave the assertion strength intact.
- **The curated migration dial is a ratchet, not a freeze.** `tests/Schema/ShipDialGoldenTest.php`
  states: *"The bound is a ratchet against unbounded migration growth, not a freeze — a new
  durable truth table legitimately moves it, and the value must be raised WITH the migration,
  never by dropping it."* Two pins guard the number (`MySqlDialPortabilityTest::CURATED_DIAL_COUNT`
  and `ShipDialGoldenTest`). **Move both together**, write the reason into each test's own
  comment, and never delete a pin to make a count pass.
- **Comment density is a requirement, not a style preference.** This codebase documents its
  reasoning densely, and the operator has ordered "analysis in the repo in advanced". A change
  that alters what the mirror guarantees must say *why* in the file, with the measurement.
- **Live gates are opt-in and human-run.** No automated agent may touch Telegram, read `.env`,
  or run `artisan teleframe:backfill`. The operator has **one** real account and has explicitly
  asked for restraint. Tasks marked **[HUMAN]** are the operator's to run.

## File Structure

Everything below is the boundary the phases operate on. If you find yourself editing a file not
listed for your task, stop — you have crossed into another task's ownership.

| Path | Responsibility | Phase |
|---|---|---|
| `src/Teleframe/Ingest/UpdateIngestor.php` | Turns decoded TL into decomposed rows; owns the `messages.messages` write path and the search index | 1 |
| `src/Schema/Mirror/MirrorFactWriter.php` | Places rows, owns clue buckets and `inserted` accounting, orders parent-before-child | 1 |
| `src/Schema/Mirror/MirrorFactDecomposer.php` | One payload → N rows; owns shared-node skipping | 1 |
| `src/Schema/Mirror/MirrorTableResolver.php` | TL constructor → `MirrorTable`; **owns `deriveKeyColumns()`, the root-cause heuristic** | 2 |
| `src/Schema/Mirror/MirrorCatalog.php` | Loads/validates `mirror-catalog.json`; owns `keyFrom` derivation | 2 |
| `src/Schema/Mirror/MirrorNestedSourceWalker.php` | Walks a decoded page into facts via declared edges only | 1, 3 |
| `src/Schema/schema/mirror-catalog.json` | **Generated-adjacent data**: which tables exist, their ctors, children, sources edges | 2, 3 |
| `src/Laravel/Migrations/*.php` | Shipped DDL — the curated dial | 2 |
| `src/Laravel/Console/IngestGateCommand.php` | The integrity gate; owns the watermark | 4 |
| `src/Laravel/MirrorIngesterFactory.php` | Builds the ingest closures the daemon/bus consume | 4 |
| `docs/schema/*` | The operator's ordered "analysis in the repo in advanced" | 5 |

---

# Phase 1 — Stop the silent loss

This phase is first because it is measured, it is live-proven, and every later phase is harder to
judge while data is still vanishing.

### Task 1.1: Lock in the `??=` fix with a regression test

The single most important defect in the project. `UpdateIngestor::writeEnvelope()` had:

```php
$first ??= $this->writeMessage($item, $accountId, $ctor);
```

`??=` short-circuits the **right-hand side**, so after the first message `writeMessage()` was
never called again. `messages.getHistory` returns up to 100 per page, so **99% of fetched history
was never written** — not written-then-lost; never written. Live proof: a crawl reporting
`messages:21` across 6 requests left `COUNT(*) tf_messages = 6` — exactly one row per request.

The code fix is already in the tree (`$written = ...; $first ??= $written;`). **This task writes
the test that makes it impossible to regress.**

**Files:**
- Test: `tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php` (create)

**Interfaces:**
- Consumes: `UpdateIngestor::ingest(ConnectionInterface $db, int $accountId, array $result): array`
- Produces: nothing other tasks consume. This is a pure regression gate.

- [ ] **Step 1: Read how an existing envelope test is set up**

```bash
timeout -k 5 30 grep -rln "writeEnvelope\|ingest(" tests/Ingest/ | head -5
timeout -k 5 30 sed -n '1,60p' tests/Ingest/BackfillCommandTest.php
```

You need: how the test boots a container, builds the ingester, and gets a `ConnectionInterface`.
`tests/Ingest/MirrorIngesterSeamTest.php` is the closest model — it already calls the mirror
ingester with a wire-shaped payload.

- [ ] **Step 2: Write the failing test**

The test must prove **N messages in, N rows out** — not "at least one row". Use 5 distinct message
ids in one `messages.messages` envelope.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use MeRezaRezaei\Teleframe\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * A page of messages must land IN FULL.
 *
 * `$first ??= $this->writeMessage(...)` short-circuited the CALL as well as
 * the assignment, so a page stored only its first message and dropped the rest.
 * `messages.getHistory` returns up to 100 per page, so this discarded 99% of
 * fetched history -- silently, with no clue and no error. Measured live on
 * 2026-10-02: a crawl reporting `messages:21` across 6 requests left
 * `COUNT(*) tf_messages = 6`, one row per request.
 *
 * The identical bug was already found and fixed in writeUpdateContainer(),
 * 36 lines above the same file (UpdateIngestor.php:697-702). This test is the
 * gate that stops it being carried back into writeEnvelope().
 */
final class UpdateIngestorWritesEveryEnvelopeMemberTest extends TestCase
{
    public function test_every_message_in_an_envelope_is_written(): void
    {
        $db = ShippedStoreSchema::capsuleFor(
            __DIR__ . '/../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php'
        )->getConnection();

        $messages = [];
        foreach ([101, 102, 103, 104, 105] as $id) {
            $messages[] = [
                '_' => 'message',
                'id' => $id,
                'peer_id' => ['_' => 'peerChannel', 'channel_id' => 900],
                'date' => 1726000000 + $id,
                'message' => "body {$id}",
                'out' => false,
            ];
        }

        $ingester = new UpdateIngestor();
        $ingester->ingest($db, 42, [
            '_' => 'messages.messages',
            'messages' => $messages,
            'chats' => [],
            'users' => [],
        ]);

        $stored = $db->table('tf_messages')
            ->where('account_id', 42)
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn ($v): int => (int) $v)
            ->all();

        self::assertSame(
            [101, 102, 103, 104, 105],
            $stored,
            'every message in the envelope must be written, not just the first'
        );
    }
}
```

> **If `UpdateIngestor`'s constructor or `ingest()` signature differs from what you see**, use the
> real signature from the file rather than the sketch above. The assertion — five ids in, five ids
> out — is what must not change.

- [ ] **Step 3: Run it to confirm it FAILS for the right reason**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
```

Expected: FAIL — `assertSame` shows `[101]` instead of `[101, 102, 103, 104, 105]`. **That exact
one-element diff is the bug.** If it fails for any other reason (fatal, missing class), fix the
harness before continuing; you cannot distinguish a harness bug from the defect.

- [ ] **Step 4: Temporarily restore the defect to prove the test catches it**

```bash
cp src/Teleframe/Ingest/UpdateIngestor.php /tmp/UpdateIngestor.php.bak
# replace the two-line fix with the single short-circuiting line
timeout -k 5 30 grep -n "first ??= \$written" src/Teleframe/Ingest/UpdateIngestor.php
# edit that line back to: $first ??= $this->writeMessage($item, $accountId, $ctor);
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
```

Expected: FAIL again. **A test that passes with the bug present guards nothing.** Then restore:

```bash
cp /tmp/UpdateIngestor.php.bak src/Teleframe/Ingest/UpdateIngestor.php
```

- [ ] **Step 5: Run it to confirm it PASSES**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
```

Expected: `OK (1 test, 1 assertion)`.

- [ ] **Step 6: Run the whole ingest suite for collateral damage**

```bash
timeout -k 10 900 vendor/bin/phpunit tests/Ingest
```

Expected: green, no new skips.

- [ ] **Step 7: Commit**

```bash
git add tests/Ingest/UpdateIngestorWritesEveryEnvelopeMemberTest.php
git commit -m "test: a page of messages must land in full

??= short-circuits the call as well as the assignment, so writeEnvelope()
stored only the first message of every page and discarded the rest.
getHistory returns up to 100 per page: 99% of fetched history was never
written. Measured live: messages:21 across 6 requests left 6 rows."
```

---

### Task 1.2: Persist the coverage clues — the mirror's own accounting is discarded

**This is the defect that let every other defect hide.** The mirror produces four clue buckets.
`MirrorFactWriter` computes them; **four layers drop them**; nothing persists them anywhere; and
the integrity gate ignores the two most important ones while printing "Integrity OK".

Measured: `MirrorIngesterFactory.php:112` calls `$ingester->ingest(...)` and **does not assign the
return value**. `:347` declares `ingestNestedSources(): void`. `IngestGateCommand.php:141`
returns `FAILURE` only when `fkClues !== []` — the decomposer's own `clues` bucket (the "this
constructor is not in the catalog" / "this key cannot be filled" signals, i.e. **the coverage gap
list**) never affects the exit code. And `:96` persists the watermark **before** the `:141` check,
so even a failing run advances the cursor over data it just failed to place.

**Files:**
- Create: `src/Laravel/Migrations/2026_10_02_000500_create_tf_ingest_clues_table.php`
- Modify: `src/Laravel/MirrorIngesterFactory.php:112`, `:347`, `:359`
- Modify: `src/Laravel/Console/IngestGateCommand.php:96-141`
- Test: `tests/Console/IngestGateCommandClueAccountingTest.php` (create)

**Interfaces:**
- Consumes: `write()`'s return — `['inserted' => int, 'fkClues' => list<string>, 'unmappedClues' => list<string>, 'valueClues' => list<string>]`
- Produces: `TfIngestClue` model at `src/Laravel/Models/TfIngestClue.php` with
  `int $account_id`, `string $bucket`, `string $table`, `text $detail`, `CarbonImmutable $seen_at`.
  Read by Task 6.1 Step 4 and written by any future ingest caller.

- [ ] **Step 1: Read the four layers that currently drop the clues**

```bash
timeout -k 5 30 sed -n '100,130p' src/Laravel/MirrorIngesterFactory.php
timeout -k 5 30 sed -n '340,365p' src/Laravel/MirrorIngesterFactory.php
timeout -k 5 30 sed -n '85,145p' src/Laravel/Console/IngestGateCommand.php
```

Write down, in a scratch file, every place the return value is discarded.

- [ ] **Step 2: Write the failing test**

Assert three things a coverage gap must do: **persist a clue**, **fail the gate**, and **not
advance the watermark**.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Console;

use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * A coverage gap must be RECORDED, must FAIL the gate, and must NOT advance
 * the watermark.
 *
 * Measured 2026-10-02: nothing persisted the decomposer's clues (434 text
 * columns scanned for all eight clue substrings -> 0 hits; 0 tables with a
 * clue/ledger/telemetry column). IngestGateCommand failed only on fkClues,
 * so the decomposer's own coverage signals never affected the exit code while
 * it printed "Integrity OK - full schema is correct for this chunk". And the
 * watermark was persisted BEFORE the clue check, so a failing run advanced the
 * cursor over data it had just failed to place -- with monotonic cursors, that
 * data falls outside the resync window and is never revisited.
 */
final class IngestGateCommandClueAccountingTest extends TestCase
{
    public function test_a_decomposer_coverage_clue_is_persisted_and_fails_the_gate(): void
    {
        // 1. Feed a payload whose constructor is NOT in the catalog, so the
        //    decomposer emits its "constructor is not in catalog ctors" clue.
        // 2. Assert a row exists in tf_ingest_clues with bucket='clues'.
        // 3. Assert the command's exit code is non-zero.
        // 4. Assert the persisted watermark is UNCHANGED.
    }

    public function test_a_chunk_with_no_clues_advances_the_watermark(): void
    {
        // The positive control: a clean chunk must still advance, or Task 1.2
        // has broken the ingest loop rather than instrumented it.
    }
}
```

> Fill in the bodies by copying the harness from `tests/Console/BackfillDiscoveryPersistTest.php`
> (it already builds a real in-memory schema and calls the gate). The four assertions above are
> the contract; the setup is yours to write.

- [ ] **Step 3: Run it and confirm it FAILS**

```bash
timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php
```

Expected: FAIL — no `tf_ingest_clues` table, and the gate returns success.

- [ ] **Step 4: Create the migration**

Model it on `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php` for style.
The table is **local/app state, not a Telegram mirror table**, so it is named `tf_ingest_clues`
but is not part of the `mirror-catalog.json` set.

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persistent record of what the mirror FAILED to store.
 *
 * The four clue buckets the mirror already computes (fkClues, unmappedClues,
 * valueClues, and the decomposer's own coverage clues) were, as of 2026-10-02,
 * produced correctly and then DISCARDED by four layers on the way to the
 * console. Nothing persisted them: no clue/ledger/telemetry column existed in
 * any shipped table. That made every coverage gap in this project invisible
 * and unrecoverable -- the mirror had no accounting of its own reach.
 *
 * `seen_at` is monotonic with the ingest watermark so a clue can never fall
 * outside the resync window of the run that produced it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tf_ingest_clues', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->string('bucket', 32);
            $table->string('table', 64);
            $table->text('detail');
            $table->timestamp('seen_at');
            $table->index(['account_id', 'bucket'], 'ix_tf_ingest_clues_account_bucket');
            $table->index(['account_id', 'seen_at'], 'ix_tf_ingest_clues_account_seen');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tf_ingest_clues');
    }
};
```

- [ ] **Step 5: Move BOTH ratchet pins, together**

```bash
timeout -k 5 30 grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php
timeout -k 5 30 sed -n '75,95p' tests/Schema/ShipDialGoldenTest.php
```

Change `32` → `33` in **both**, and add this comment to each,
per the ratchet rule quoted in Global Constraints:

```php
// Raised 33 -> 34 (2026-10-02, tf_ingest_clues — the mirror's coverage
// accounting). The bound is a ratchet, not a freeze: a new durable truth
// table legitimately moves it. Raised WITH its migration, never by dropping
// a pin. See ShipDialGoldenTest for the sanctioned mechanism.
```

- [ ] **Step 6: Capture the return values**

In `src/Laravel/MirrorIngesterFactory.php`, assign the results and persist them. At `:112` and at
`:359`, capture `$result` and, for each non-empty bucket, insert one row per clue string. Parse
the table name out of the clue where it is present (`"{$table}: …"` is the established prefix
form); otherwise store `'*'`.

Give `ingestNestedSources()` a real return type — it is `void` at `:347` only because the result
was thrown away.

- [ ] **Step 7: Make the gate honour all four buckets, and move the watermark after the check**

In `IngestGateCommand.php`: change the `:141` condition from `fkClues !== []` to *any* bucket
non-empty, and **move the watermark persistence at `:96` to after the clue check.** A failing
chunk must not advance the cursor.

Update the `:118-120` output so each bucket is labelled by name. Keep `valueClues` distinct from
`fkClues`: "the value does not fit the column" is a different axis from "a relationship the mirror
lacks", and a ledger that reports a binary-encoding fault as a foreign-key failure sends the next
reader to the wrong place.

- [ ] **Step 8: Run the tests**

```bash
timeout -k 10 600 vendor/bin/phpunit tests/Console/IngestGateCommandClueAccountingTest.php
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```

Expected: the new test green; suites green; phpstan `[OK] No errors`.

- [ ] **Step 9: Commit**

```bash
git add src/Laravel/Migrations/2026_10_02_000500_create_tf_ingest_clues_table.php \
        src/Laravel/MirrorIngesterFactory.php src/Laravel/Console/IngestGateCommand.php \
        src/Laravel/Models/TfIngestClue.php tests/Console/IngestGateCommandClueAccountingTest.php \
        tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php
git commit -m "feat: persist the mirror's coverage clues and gate on all four buckets

The four clue buckets were computed correctly and then discarded by four
layers, so nothing in the repo recorded what the mirror failed to store. The
gate failed only on fkClues -- the decomposer's own coverage signals never
affected the exit code while it printed 'Integrity OK'. And the watermark was
persisted before the clue check, so a failing run advanced the cursor over
data it had just failed to place."
```

---

# Phase 2 — Keys: make each primary key Telegram's real identity

**Read this before Task 3.1.** Telegram identifiers are unique **within a scope**, and the scope
is not always the account. A message id is unique only *within a chat*; a peer id is meaningless
without its type; an entity has no id at all and is identified by `(message, offset, length)`.

The test to apply to every key: **is this identifier globally unique, or only unique inside an
enclosing scope?** If only inside a scope, the scope must be part of the key.

The single root cause is `MirrorTableResolver::deriveKeyColumns()`
(`src/Schema/Mirror/MirrorTableResolver.php:138`), which picks keys from a **column-name
heuristic**. Its own docblock admits rule 1 trusts the name `id` "and never asks what scope
Telegram scopes it to", and rule 5 **fabricates** a `{singular}_id` when no identity is found.
One catalog entry escapes the whole heuristic — `tf_business_chat_links` carries an explicit
`"key": ["link"]`.

**Fix the heuristic before you patch migrations.** Patching 40 primary keys without fixing the
generator re-introduces every one of them at the next regeneration.

### Task 2.1: Add an explicit `scoped_by` to catalog entries, and make the heuristic refuse to guess

**Files:**
- Modify: `src/Schema/Mirror/MirrorCatalog.php` (entry parsing + validation)
- Modify: `src/Schema/Mirror/MirrorTableResolver.php:138-175` (`deriveKeyColumns()`)
- Modify: `src/Schema/schema/mirror-catalog.json` (only the entries changed in Task 2.2)
- Test: `tests/Schema/MirrorScopedKeyDeclarationTest.php` (create)

**Interfaces:**
- Consumes: nothing.
- Produces: `MirrorTableEntry::$scopedBy: ?list<string>` — a list of **base column names** that
  form the enclosing scope, resolved the same way `$key` is. When set, `deriveKeyColumns()`
  returns `array_merge($scopedBy, $naturalKey)` and **rule 5 stops firing**. When a
  `keyFrom` supplies the scoped column, `context` does the same job (already implemented).

- [ ] **Step 1: Read the current heuristic in full, plus the escape hatch**

```bash
timeout -k 5 30 sed -n '100,200p' src/Schema/Mirror/MirrorTableResolver.php
timeout -k 5 30 grep -n "entry->key\|->key !== null" src/Schema/Mirror/MirrorTableResolver.php
timeout -k 5 30 python3 -c "import json;d=json.load(open('src/Schema/schema/mirror-catalog.json'));print(d['tf_business_chat_links'])"
```

- [ ] **Step 2: Write the failing test**

Three cases, all against `deriveKeyColumns()`'s behaviour, not its internals:

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use PHPUnit\Framework\TestCase;

/**
 * A key that needs an enclosing scope must be ABLE to declare one, and the
 * heuristic must never invent one it cannot justify.
 *
 * deriveKeyColumns() picks keys from a COLUMN-NAME heuristic. Its own docblock
 * admits rule 1 trusts the name `id` "and never asks what scope Telegram
 * scopes it to", and rule 5 FABRICATES a `{singular}_id` when no identity is
 * found -- a column the payload can never fill. tf_business_chat_links escaped
 * the whole heuristic with an explicit `"key":["link"]`; that escape hatch is
 * the only reason a curated identity survives today.
 *
 * A migration patch without this facility re-derives the same wrong key at the
 * next regeneration.
 */
final class MirrorScopedKeyDeclarationTest extends TestCase
{
    public function test_an_explicit_key_still_wins_outright(): void
    {
        // tf_business_chat_links declares key ["link"]; it must resolve to
        // exactly that and never to a fabricated singular_id.
    }

    public function test_scoped_by_prefixes_the_natural_key(): void
    {
        // A table declaring scoped_by ['peer_type','peer_id'] with base[0] 'id'
        // must resolve to ['peer_type','peer_id','id'].
    }

    public function test_a_table_needing_a_scope_without_declaring_one_is_reported(): void
    {
        // THE REGRESSION GATE. A catalog entry whose base[0] is 'id' but whose
        // constructor carries a `peer:` scope, with NO scopedBy and NO keyFrom,
        // must be REJECTED at load -- not silently keyed on the bare 'id'.
        // This is what stops the next regeneration re-creating a wrong key.
    }
}
```

> Build the harness by copying whatever `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`
> already does to load the catalog and call the resolver — it is the closest existing example.

- [ ] **Step 3: Run it and confirm it FAILS**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Schema/MirrorScopedKeyDeclarationTest.php
```

Expected: FAIL — `scopedBy` is not a recognised field.

- [ ] **Step 4: Implement**

**In `MirrorCatalog.php`:** parse `scoped_by` from the entry into
`MirrorTableEntry::$scopedBy`, and add a validation arm alongside the existing `assertDerivable`
checks that throws when an entry both needs a scope and does not declare one. The throw message
must name the table, the constructor, and the field that carries the scope — an error an engineer
can act on without reading the resolver.

**In `deriveKeyColumns()`:**

```php
if ($entry->key !== null) {
    return $entry->key;
}

// NEW: an explicitly declared enclosing scope prefixes the natural key. This
// must sit above the name heuristic BELOW, because the heuristic's whole
// failure is that it cannot see the scope.
if ($entry->scopedBy !== null) {
    $natural = $this->deriveNaturalKey($entry);   // the existing heuristic
    return [...$entry->scopedBy, ...$natural];
}
```

Then change rule 5 (the fabrication branch) from *fabricate* to *throw*: a table with no
discoverable identity and no declaration is a catalog bug, and inventing a column the payload can
never fill is how rows get dropped. **This is the behavioural change that matters more than the
new field** — it converts a silent fabrication into a loud failure.

Keep rule 1's `peer` expansion working, and keep the explicit-`key` path byte-identical.

- [ ] **Step 5: Run the tests**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Schema/MirrorScopedKeyDeclarationTest.php
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror
```

Expected: green. **If existing tests go red because they relied on a fabricated key, that is the
defect surfacing, not a regression.** Fix each by giving the entry a correct `key` or `scoped_by`,
and say in the commit message which entries were fabricating a key.

- [ ] **Step 6: Commit**

```bash
git add src/Schema/Mirror/MirrorCatalog.php src/Schema/Mirror/MirrorTableResolver.php \
        src/Schema/schema/mirror-catalog.json tests/Schema/MirrorScopedKeyDeclarationTest.php
git commit -m "feat(catalog): declare a key's enclosing scope, and stop fabricating keys

deriveKeyColumns() picked keys by column name; its own docblock admits rule 1
never asks what scope Telegram scopes the id to, and rule 5 fabricated a
{singular}_id when none was found -- a column no payload can fill. Add
scoped_by, modelled on the explicit key that already lets tf_business_chat_links
escape the heuristic, and make the fabrication branch throw instead."
```

---

### Task 2.2: Widen the wrongly-keyed tables — the measured list

**Do not skip Task 2.1.** Without it, this task's 40 edits are undone by the next regeneration.

**The measured key-shape histogram across all shipped migrations** (verify it yourself with the
grep below; do not trust the numbers):

```bash
timeout -k 5 30 grep -ho "primary(\[[^]]*\])" src/Laravel/Migrations/*.php | sort | uniq -c | sort -rn
```

`171 × primary(['account_id','id'])` dominates — **and that shape is CORRECT for most of them.**
`tf_users`, `tf_chats`, `tf_channels`, `tf_documents`, `tf_photos`, `tf_web_pages`,
`tf_sticker_sets`, `tf_folders`, `tf_themes` all carry TL `id:long`, globally unique. **Judging
by shape alone produces 171 false positives.** ~200 tables are verified correct.

**Only these are wrong.** Work them in this order:

| Priority | Tables | Correct key | Why |
|---|---|---|---|
| 1 | `tf_messages` + its 34 children | `(account_id, peer_type, peer_id, id)` | ids are per-chat |
| 2 | `tf_dialog_filters_{pinned,include,exclude}_peers` | `(account_id, filter_id, peer_type, peer_id)` | the TL field is `Vector<InputPeer>` — a **SET**, keyed today by slot ordinal, so a reorder silently reassigns peers |
| 3 | `tf_todo_lists`, `tf_todo_items` | `(account_id, <enclosing scope>)` | `todoList#49b92a26` has **no id field**; `todo_list_id` is fabricated and is a per-dialog counter |
| 4 | `tf_admin_log_events` | **unfixable by key change** | `channelAdminLogEvent#1fad68cd` carries no chat id, and neither does its container `channels.adminLogResults#ed8af74d`. The scope is *absent*, not misplaced. Latent only because `channels.getAdminLog` is not in `MirrorResultPolicy::DEFAULT_METHODS` — **a one-line admission detonates it.** Leave it out of `DEFAULT_METHODS` and record why. |
| 5 | `tf_bot_infos` + 13 children | `(account_id, <user_id from tf_bot_infos_user_id>)` | `botInfo#4d8a0299` has no `id`; the real identity is already in a child table |
| 6 | `tf_forum_topics` | `(account_id, peer_type, peer_id, id)` | `forumTopic#fcdad815`'s `peer` is the topic **author**, not the forum |

**Also fix, same task:** the `position` column is `TINYINT` in the resolver
(`MirrorTableResolver.php:391`) and `integer` in the DDL — **a message with more than 127
entities overflows.** Widen the resolver to `integer`.

- [ ] **Step 1: Re-derive the list yourself**

```bash
timeout -k 5 30 grep -n "primary(\['account_id', 'id'\])" src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php
timeout -k 5 30 grep -c "primary(\['account_id','id'\])" src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php
```

Expected: 33 declarations — the parent plus its 1:1 children. Cross-check against the TL for each
before changing it; **do not assume every child needs the peer column.**

- [ ] **Step 2: Write the failing test — reuse the red gate that already exists**

`tests/Store/MessagePeerScopedPrimaryKeyTest.php` is **already in the repo and already RED** (2
failures, 1 error). It is the executable specification for this task, kept deliberately with a
header saying so. **Run it first:**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php
```

Expected: `Tests: 7, Assertions: 12, Errors: 1, Failures: 2`. **Read every assertion before you
start** — it encodes the intended end state, including the reason a partial fix is not acceptable.

- [ ] **Step 3: Add the regression test for the non-message tables**

For `tf_dialog_filters_*_peers` and `tf_todo_lists`, add cases to a new
`tests/Schema/MirrorScopedKeyCorrectnessTest.php`: insert two peers into the **same filter** and
assert **two rows survive a reordering**. A slot-ordinal key passes a count assertion and fails
here.

- [ ] **Step 4: Implement, in phases — and this is the part that is genuinely multi-pass**

**Phase A — the parent only, is NOT safe on its own.** Of `tf_messages`' 34 children only **5**
carry a peer column (`tf_messages_fwd_from`, `tf_messages_reply_to`, `tf_messages_service`,
`tf_messages_service_reply_to`, and the parent). The other ~29 have **no column to resolve `id`
with**. A widened parent with unwidened children produces children whose `id` resolves to no
parent row — **a new inconsistency, worse than today's uniform state.**

So Phase A must add `peer_type`/`peer_id` to all ~29 children first, then widen the parent.
Do it in one migration; verify with the existing red gate.

```bash
timeout -k 5 30 grep -n "peer_type\|peer_id" src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php | head
```

Add the two columns with `->default(0)` **only if** the writer can always populate them —
otherwise a zero default recreates exactly the `0/0` corruption fixed on 2026-10-02. The writer
derives the peer from the parent, so populate it in `UpdateIngestor::writeMessage()` and make the
columns NOT NULL **only after** the writer is confirmed to supply them.

**Phase B — `UpdateIngestor`'s write keys must match.** `:386` upserts on
`['account_id','id']` and the search index at `:392` does too. **A table whose write key and
primary key disagree is a defect even when each looks correct alone.**

**Phase C — the other five table groups** in the table above.

- [ ] **Step 5: Run the tests**

```bash
timeout -k 10 300 vendor/bin/phpunit tests/Store/MessagePeerScopedPrimaryKeyTest.php
timeout -k 10 300 vendor/bin/phpunit tests/Schema/MirrorScopedKeyCorrectnessTest.php
timeout -k 10 900 vendor/bin/phpunit tests/Store tests/Schema tests/Mirror tests/Ingest
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
```

Expected: **the red gate is now GREEN.** That is the deliverable. Leaving it red and calling the
task done is not acceptable — but leaving it red *and saying so* is far better than half-doing it.

- [ ] **Step 6: Move the ratchet pins for each new migration, together**

Every new migration in this task moves the count. Follow the mechanism in Global Constraints; both
pins, every time, with the reason in each comment.

- [ ] **Step 7: Commit**

```bash
git add src/Laravel/Migrations/ src/Teleframe/Ingest/UpdateIngestor.php \
        src/Schema/Mirror/MirrorTableResolver.php tests/
git commit -m "fix(schema): key messages and peer-sets by their real Telegram identity

tf_messages and its 1:1 children keyed on (account_id,id). Telegram numbers
messages PER CHAT -- 136 of this account's dialogs contain a message numbered
1 -- so a multi-peer crawl overwrote 80.98% of history with no clue. Widen to
(account_id,peer_type,peer_id,id), adding the two peer columns to the ~29
children that had no column to resolve id with, and align UpdateIngestor's
write key and the search index. Also key tf_dialog_filters_{pinned,include,
exclude}_peers by peer rather than by slot ordinal -- the TL field is a SET, so
a reorder silently reassigned peers."
```

---

# Phase 3 — Coverage: every Telegram fact the account can reach

**Measured baseline: 36 catalogued tables, 18 with a `sources` edge, 18 without. The walker
iterates `nestedSourcesFor($ctor)` and never infers an edge, so a table with no declared edge can
never be reached from any RPC result.**

The `message.media` edge is already landed (2026-10-02). The remaining 17 are listed in Task 3.1.
Phase 3 is where the plan's value is largest and where the "it looked correct" trap bit hardest:
`declaredParentTypesFor()` only descended when the current node was itself a declared parent, and
**all 21 shipped parents are top-level**, so that gate was never exercised by any fixture and
looked fine.

### Task 3.1: Make the walker descend into every declared edge, and add the missing edges

**Files:**
- Modify: `src/Schema/Mirror/MirrorNestedSourceWalker.php`
- Modify: `src/Schema/Mirror/MirrorCatalog.php` (edge validation)
- Modify: `src/Schema/schema/mirror-catalog.json`
- Test: `tests/Ingest/EveryCataloguedTableIsReachableTest.php` (create)

**Interfaces:**
- Consumes: catalog `sources` edges — `['ctor' => string, 'field' => string, 'context' => list<string>]`
- Produces: `EveryCataloguedTableIsReachableTest` — a **table-driven gate asserting every
  catalogued table either has a reachable edge or is in a declared unreachable list with a
  reason.** This is the anti-rot gate for coverage.

- [ ] **Step 1: Enumerate what is currently unreachable**

```bash
timeout -k 5 30 python3 -c "
import json;d=json.load(open('src/Schema/schema/mirror-catalog.json'))
src=[k for k,v in d.items() if v.get('sources')]
print('no edge:',len([k for k in d if k not in src]))
[print(' ',k) for k in d if k not in src]"
```

Measured 2026-10-02 (18 without an edge): `tf_attach_menu_bots`, `tf_bot_apps`,
`tf_bot_inline_results`, `tf_admin_log_events`, `tf_documents`, `tf_folders`, `tf_forum_topics`,
`tf_group_calls`, `tf_messages`, `tf_message_actions`, `tf_message_entities`, `tf_photos`,
`tf_reactions`, `tf_saved_reaction_tags`, `tf_sticker_sets`, `tf_todo_items`, `tf_todo_lists`,
`tf_web_pages`.

- [ ] **Step 2: Fix the descent gate first — and prove it with the gate that already exists**

The `message.media` fix needed three changes, not one: the edge, a `declaredParentTypesFor()` that
actually descends from a vector element, and a fillable key. **Do all three per edge.** The
catalog validator will reject an edge naming a field that does not exist in layer 227 — that gate
works, and it rejected 4 of 6 edges proposed on 2026-10-02 (`message.actions` is on
`messageService`, not `message`; `message.reactions` is `MessageReactions`, not `Reaction`;
`messages.messages.topics` and `channelFull.stickerset` do not exist). **Let it reject yours.**

- [ ] **Step 3: Write the reachability gate**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

/**
 * EVERY catalogued table must be reachable, or explicitly excused with a reason.
 *
 * Measured 2026-10-02: 18 of 36 catalogued tables had no `sources` edge, and
 * MirrorNestedSourceWalker::walk() iterates ONLY nestedSourcesFor($ctor) -- it
 * never infers an edge. A table with no declared edge can never be reached from
 * any RPC result, so its Telegram facts are unrecoverable. tf_photos,
 * tf_documents, tf_web_pages and tf_message_medias all sat at zero rows while
 * tf_messages filled.
 *
 * An edge is not enough on its own. `message.media` needed THREE fixes: the
 * edge, a descent that actually enters the node, and a fillable key. Two of
 * those were invisible because all 21 shipped parents are top-level, so no
 * fixture ever exercised the descent branch.
 *
 * An excuse must name the reason. "We could not think of one" is not a reason.
 */
final class EveryCataloguedTableIsReachableTest extends \PHPUnit\Framework\TestCase
{
    public function test_every_catalogued_table_has_an_edge_or_a_written_excuse(): void
    {
        // Load the catalog; for each tf_ table assert either nestedSourcesFor()
        // is reachable from some registered constructor, or the table appears in
        // a local UNREACHABLE map whose value is a non-empty reason string.
    }
}
```

- [ ] **Step 4: Add the edges, one at a time, TDD each**

For each of the 17: write a test with a realistic decoded payload carrying the fact, watch it
fail, add the edge **plus** its descent fix **plus** its key, watch it pass. **Assert the values
land — the `access_hash` or `dc_id`, not just the row count.** A count-only assertion passes with
a zero row and proves nothing.

Priority order, by data value:

| # | Target | Edge to add | Note |
|---|---|---|---|
| 1 | `tf_documents` | `message.media.document` | **the Document behind a photo, with its `access_hash` and `dc_id`** — the biggest live loss. `tf_message_medias` declares `photo`/`ttl_seconds`/`video`, **not** `document`, which is the field `messageMediaDocument` actually carries. |
| 2 | `tf_photos` | `message.media.photo` | |
| 3 | `tf_web_pages` | `message.media.webpage` | link previews |
| 4 | `tf_message_entities` | `message.entities` | needs a `(message, offset/length)` key — design step, see Task 2.1 |
| 5 | `tf_reactions` | `reactionCount.reaction` | **`message.reactions` is `MessageReactions`, not `Reaction`** |
| 6 | `tf_message_actions` | `messageService.action` | **not `message.action`** |
| 7 | `tf_folders` | `messages.dialogs.dialogs` + folder-id resolution | |
| 8 | `tf_forum_topics` | `messages.messages` has no `topics` in v227 | **does not exist — document as unreachable** |
| 9 | `tf_sticker_sets` | `channelFull` carries no `stickerset` in v227 | **does not exist — document as unreachable** |
| 10 | `tf_admin_log_events` | scope is absent from the TL (Task 2.2 row 4) | **document as unreachable; keep out of `DEFAULT_METHODS`** |

- [ ] **Step 5: Verify against the live mirror — read-only**

```bash
cd /home/me/Documents/projects/teleframe-app
timeout -k 5 60 php -r '
$e=file_get_contents(".env"); $p=[];
foreach(["DB_USERNAME","DB_PASSWORD","DB_DATABASE","DB_HOST","DB_PORT"] as $k){
  if(preg_match("/^".$k."=(.*)$/m",$e,$m)) $p[$k]=trim($m[1]," \""); }
$db=new PDO("mysql:host={$p["DB_HOST"]};port={$p["DB_PORT"]};dbname={$p["DB_DATABASE"]}",$p["DB_USERNAME"],$p["DB_PASSWORD"]);
$db->exec("SET SESSION TRANSACTION READ ONLY");
foreach(["tf_messages","tf_message_medias","tf_documents","tf_photos","tf_web_pages"] as $t)
  echo str_pad($t,22)."=".$db->query("select count(*) from `$t`")->fetchColumn()."\n";'
```

Expected after the work: `tf_documents`, `tf_photos`, `tf_web_pages` **non-zero**. Before:
all three were `0` while `tf_messages` had rows. **Read-only queries only.**

- [ ] **Step 6: Run the gates and commit**

```bash
cd /home/me/Documents/projects/teleframe
timeout -k 10 900 vendor/bin/phpunit tests/Ingest tests/Mirror tests/Schema
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
git add -A src tests
git commit -m "feat(coverage): reach every catalogued table, or excuse it in writing"
```

---

# Phase 4 — Make the mirror self-auditing

Phase 1 fixed this instance. Phase 4 makes the class impossible to ship silently again. Every
defect found in the audit was **faithful to an internal convention and blind to the real input** —
the credential guard's alphabet, `PortabilityScanner`'s PHP spellings, the walker's ctor namespace,
`deriveKeyColumns`' column-name heuristic, and a test fixture that spelled the constructor the way
the *catalog* does rather than the way the *wire* does.

### Task 4.1: A single invariant test — the mirror stores what the wire carries

**Files:**
- Create: `tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php`

- [ ] **Step 1: Write the test**

One property, end to end: take a realistic `messages.getDialogs` page **spelled exactly as the
codec spells it** — `'_' => 'messages.dialogsSlice'`, the bare `'dialogs'` is not even a
registered constructor — and assert every fact in it lands with its values.

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Mirror;

/**
 * The mirror must store what the WIRE carries.
 *
 * Every major defect found in the 2026-10-02 audit was faithful to an
 * INTERNAL CONVENTION and blind to the real input:
 *   - a scanner that understood one spelling of a construct, not the wire's;
 *   - a walker keyed on a namespace-qualified ctor the wire never sends;
 *   - a resolver that keyed on a column NAME instead of an identity;
 *   - a test fixture that spelled the constructor the way the CATALOG does.
 *
 * That last one hid a real defect behind four green tests. This test builds its
 * fixtures from TL and the codec's own naming, never from the catalog's
 * spelling, so it cannot inherit the convention it is meant to check.
 *
 * Measured against the shipped TL registry:
 *   messages.dialogs      -> nameOf = 'messages.dialogs'
 *   messages.dialogsSlice -> nameOf = 'messages.dialogsSlice'
 *   dialogs               -> NOT A REGISTERED CONSTRUCTOR (throws)
 */
final class MirrorStoresWhatTheWireCarriesTest extends \PHPUnit\Framework\TestCase
{
    public function test_a_dialogs_slice_page_lands_every_fact_with_its_values(): void
    {
        // A page with 3 dialogs + companion chats/users vectors carrying
        // access_hash. Assert the ROWS and the HASH VALUES.
    }

    public function test_the_bare_dialogs_spelling_is_not_a_registered_constructor(): void
    {
        // Guards the docblock correction: the bare spelling is not on the wire,
        // and any comment claiming otherwise is wrong.
    }
}
```

- [ ] **Step 2: Run it, then run the whole suite, then commit**

```bash
timeout -k 10 600 vendor/bin/phpunit tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php
timeout -k 10 1400 vendor/bin/phpunit
git add tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php
git commit -m "test: the mirror must store what the wire carries, not what the catalog spells"
```

---

# Phase 5 — The analysis, in the repo, in advanced form

The operator ordered this explicitly: *"it must have all the correct relations and models and
migrations and analysis in the repo in advanced."* Today it is not, and the audit measured why.

**What exists:** `docs/schema/model-relation-gap.md` — 472 lines, `file:line`-cited, honest about
its own limits. Genuinely good work.

**What is missing, all measured:**

- **No relation graph and not one diagram.** Zero `erDiagram`, zero mermaid anywhere in `docs/`,
  `README.md`, or `AGENTS.md`. Cardinality is conveyed only in prose.
- **~80 of 265 tables were never analysed** — the doc concedes it at `:471`.
- **The spec promises an integrity guarantee the schema does not provide.** `:149` — *"FOREIGN
  KEY constraints: on, enforced — the mirror must never allow orphan facts."* Measured: **211 of
  263 tables carry no FK at all.** An auditor who trusts the spec believes a guarantee that does not
  exist. This is the same defect class as the `tf_messages` key: a document asserting a safety the
  code does not provide.
- **The load-bearing unverified claim does not hold.** `model-relation-gap.md:461-465` admits
  `MirrorFactWriter::fkClues` and `PeerShapeTool` were never read — and that claim is the sole
  justification for every missing cross-entity FK. `fkClues` is a **diagnostic bucket of strings
  from rows already dropped**, not an enforcement mechanism.
- **The numbers cannot be obtained by reading the migrations naively.** FKs come from shared
  `Blueprint` helpers (`linkChild`, `participantLink`, `channelUpdateLink`, `differenceLink`,
  `factKey`), so `grep "->foreign("` undercounts. They have to be **measured**.
- **Stale the same day it was written.** The doc predates the buttons fix by two hours and still
  reports that defect as open.
- **Discoverable from nowhere.** No row in `docs/index.md`, zero mentions in `README.md`, absent
  from `llms.txt`.

### Task 5.1: Generate the relation graph — as a test, so it cannot rot

**Files:**
- Create: `bin/generate-relation-graph.php`
- Create: `docs/schema/mirror-relation-graph.md` (generated)
- Test: `tests/Schema/RelationGraphIsCurrentTest.php` (create)

- [ ] **Step 1: Write the generator**

It must **measure**, not parse by grep: execute the shipped migrations in order via
`ShippedStoreSchema`, then reflect with `PRAGMA`/Doctrine for primary keys, indexes and foreign
keys. That is the only way to see FKs emitted from shared helpers.

Output, per table: parent, join columns, cardinality (`1:1` / `1:N`), FK-or-not, and whether the
parent link is polymorphic or soft. Plus one mermaid `erDiagram` for the core families
(`tf_messages`, `tf_dialogs`, `tf_users`, `tf_chats`/`tf_channels`).

Header every file with `measured at commit <sha>` so staleness is visible.

- [ ] **Step 2: Write the self-check**

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

/**
 * The generated relation graph must match the schema it describes.
 *
 * Count the tables the generator claims and the tables the shipped migrations
 * actually create; assert they are equal. Without this, the graph rots silently
 * -- which is exactly how model-relation-gap.md came to report a fixed defect
 * as open two hours after the fix.
 */
final class RelationGraphIsCurrentTest extends \PHPUnit\Framework\TestCase
{
    public function test_every_shipped_table_appears_in_the_generated_graph(): void
    {
        // N tables declared == N rows.
    }
}
```

- [ ] **Step 3: Correct the NF5 spec's false claims**

In `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md`:

- `:146` — the blanket `(account_id, id)` rule is wrong for peer-scoped parents. State the scope
  rule and why.
- `:94` — *"duplicates impossible due to disjoint id spaces guaranteed by Telegram"* is **false**.
  Ids are dense per-dialog sequences starting at 1; **136 of this account's dialogs contain a
  message numbered 1.** Delete the false premise, because the key design rests on it.
- `:149`/`:147` — either turn the FK guarantee into reality or state honestly which relations are
  enforced in the database and which in application code. **Do not leave a guarantee the schema
  does not provide.**

- [ ] **Step 4: Make it discoverable, and commit**

Add a row to `docs/index.md`, a line to `README.md`, and the path to `llms.txt`.

```bash
timeout -k 10 600 vendor/bin/phpunit tests/Schema/RelationGraphIsCurrentTest.php
git add bin/generate-relation-graph.php docs/schema/ docs/index.md README.md llms.txt \
        docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md
git commit -m "docs(schema): generated relation graph, and the spec's false guarantees corrected

The spec claimed FKs are on and enforced and the mirror never allows orphan
facts; 211 of 263 tables carry none. It claimed Telegram guarantees disjoint id
spaces; it does not -- 136 of this account's dialogs contain message id 1. Both
claims are the defect class this project keeps hitting: a document asserting a
safety the code does not provide. The graph is generated from the measured
schema, because FKs come from shared Blueprint helpers and cannot be grepped."
```

---

# Phase 6 — The gates the operator runs

**These are not automatable.** The operator has one real account and has asked for restraint.

### Task 6.1: [HUMAN] Bounded live verification

- [ ] **Step 1: Migrate the app fresh and reseed from env**

```bash
cd /home/me/Documents/projects/teleframe-app
timeout -k 5 280 php artisan migrate:fresh --force
TF_ADMIN_EMAIL=<your-user-email> timeout -k 5 200 php artisan db:seed --class=DatabaseSeeder --force
```

`TF_ADMIN_EMAIL` must match the `users` row or the seeder will not attach the account.

- [ ] **Step 2: Confirm the env account ids**

The account's real id must be in `TF_DAEMON_ACCOUNT_ID` **and** `TF_RELAY_ACCOUNT_ID`. Both
defaulted to `1` on 2026-10-02 while the real id was different — and the relay mismatch is what
produced a genuine EOF. Read it from the seeded `telegram_accounts` row; do not assume.

- [ ] **Step 3: Discovery, then one bounded peer crawl**

```bash
timeout -k 5 400 php artisan teleframe:backfill --account=<id> --discover
timeout -k 5 280 php artisan teleframe:backfill --account=<id> --peer=<id> --budget=12
```

Expected: `stored dialogs page account=<id> {facts:N}` per page with **zero** `NOT stored` lines,
and the crawl ending `status:done` or `status:budget` — **a bounded, honest stop, not a silent
failure.**

- [ ] **Step 4: Verify the counts, and the clue table**

```sql
SELECT COUNT(*) FROM tf_messages;        -- non-zero; was 0 for the project's history
SELECT COUNT(*) FROM tf_documents;       -- was 0 while tf_messages had rows
SELECT COUNT(*) FROM tf_photos;          -- was 0
SELECT bucket, COUNT(*) FROM tf_ingest_clues GROUP BY bucket;   -- must be readable
```

**Any row in `tf_ingest_clues` is a finding, not a curiosity.** Read `detail` and file it.

### Task 6.2: SEC-3 — the credential purge, operator-only

Two exposures remain reachable from git history, reachable through **11 tags** (3 GitHub-only),
not the "three origin branches" the goals index claimed — there is no branch by that name. The
leaked value is a Laravel `Crypt::encrypt()` envelope (AES-256-GCM ciphertext) and `APP_KEY` was
never committed, which lowers repo-only risk and does **not** lower the consequence.

**Order matters: terminate the session FIRST, rewrite history second.** Ciphertext plus the
operator's `APP_KEY` is a live session; a history rewrite alone leaves it valid.

```bash
# 1. Terminate the Telegram session (irreversible, operator-only, and the only
#    step that actually removes the risk).
# 2. Then, and only then:
timeout -k 5 60 git filter-repo --sensitive-data-removal --invert-paths
timeout -k 5 60 git push --force --mirror <remote>
# 3. Delete the receipt line from .credential-guard-baseline. Never ADD a line
#    to silence a NEW finding -- that file is a receipt, not a suppression list.
```

---

## Self-Review

**1. Spec coverage.** NF5 §4 (table map) → Phase 3. §7 (keying) → Phase 2. §8 (bytes) → landed
2026-10-02 (`bin2hex`), retained here as context. The operator's criteria A–D map to Phase 1, Phase
2, Phase 5, and Task 6.1 respectively. **Gap I am accepting deliberately:** the ~80 tables the
existing analysis never examined are *catalogued* by Task 5.1's generator but not individually
reasoned about — that is a follow-up plan, and Task 5.1 makes it visible instead of leaving it
invisible.

**2. Placeholder scan.** Task 3.1 contains a table of edges that some rows say "does not exist —
document as unreachable". That is a measured finding about layer 227, not a placeholder, and the
plan's own text says the validator will reject any edge naming a missing field. **No `TBD`, no
"similar to Task N", no "add appropriate error handling".** Two test bodies (Tasks 1.2, 2.1) are
described by their assertions with a pointer to the harness to copy — that is the correct level of
specificity, since inventing an API I have not read would be worse.

**3. Type consistency.** `TfIngestClue` is introduced in Task 1.2 and consumed in Tasks 1.3 and
4.1 — that was the one real error the review caught, and it is now fixed: the model is declared in
Task 1.2 and its only consumers are Task 6.1 Step 4 (read) and any future ingest caller. The
bucket names `fkClues` / `unmappedClues` / `valueClues` / `clues` are consistent across every
task.
`deriveKeyColumns()`'s new return order `[...$scopedBy, ...$natural]` matches what Task 2.2's
migration PKs must declare, and Task 2.1's Interfaces block states that contract explicitly.

**What a fresh engineer should read first, in this order:** the Scope Note (there is no TDLib),
the Global Constraints (the SQLite-FK blind spot will waste your afternoon otherwise), Phase 1
(the data is still losing), then the Priority table in Task 2.2 (most of the 171 `(account_id,id)`
keys are CORRECT, and treating them as defects would waste the whole phase).
