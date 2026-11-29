# S1 — bus inversion: the test side and the smoke fixture, moved onto the v2 entry

**Lane:** `s1-bus-inversion` (test half) · **Parent node:** board row 7 of
`.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`
**Fence:** `tests/Bus/**`, `tests/Ingest/**`, `bin/standalone-smoke.php`. **No `src/` edit.**
`git status --short src/Teleframe/Bus/ src/Teleframe/Daemon/AccountWorker.php` shows the landed
src as already modified by the src half of this node before this lane opened; this lane did not
touch them.

**What this lane is.** The `src/` half of S1 had already landed: a v2 bus entry
`{v, account_id, seq, position, constructor, ts}` that **names a committed `tf_updates` row and
carries no update** (D-039), with the `-1/-1` sentinels for a constructor that stored nothing
(D-042), a payload-free dead letter carrying the composite key in `reason` (D-043), and a legacy
drain seam for entries a pre-migration producer already published (D-045.2). The tests and the
standalone-smoke fixture still encoded the **old shape**, so every suite that touched the bus was
red. This lane moves them onto the new one.

**Verdict: the fenced gates are green. 2 files outside the fence are owed — named in §6.**

---

## 0. THE MEASURED STARTING STATE (before any edit here)

```
$ timeout -k 5 180 php bin/standalone-smoke.php >/dev/null 2>&1; echo "SMOKE_EXIT=$?"
SMOKE_EXIT=1

$ timeout -k 5 600 vendor/bin/phpunit tests/Bus > /tmp/bus-run.txt 2>&1; echo "EXIT=$?"
EXIT=2
  Tests: 126, Assertions: 346, Errors: 11, Failures: 7, Warnings: 1, Skipped: 6.
```

The single smoke failure, verbatim:

```
  ✗ Bus\StreamSchema encode/decode round-trip — InvalidArgumentException: Bus entry carries the
    v1 "update" payload key; this encoder only emits v2 committed-key entries.
    Encode the row identity instead.
```

**Every one of the 18 `tests/Bus` failures had the same root cause** — a fixture still calling
`StreamSchema::encode()` with an `update` key, or reading `$fields['update']`, which the v2
codec refuses and no v2 writer emits. Nothing else was wrong.

---

## 1. `bin/standalone-smoke.php:546` — THE FIXTURE THAT WAS NAMED IN THE BRIEF

The check built `['account_id' => 42, 'update' => ['_' => 'updateNewMessage', 'seq' => 7], 'ts' => …]`
and round-tripped it. Under v2 that array is precisely what `encode()` refuses.

Replaced with the v2 committed-key round-trip, and **two checks added beside it** because the
smoke file's job is to fail loudly when the codec's central guarantees regress:

- `Bus\StreamSchema encode/decode round-trip` — over `{v, account_id, seq, position, constructor, ts}`.
- `Bus\StreamSchema refuses a payload-carrying entry` — **new**. Asserts `encode()` still throws on
  an `update` key, so a future "helpful" coercion that silently dropped the payload (hiding the
  very migration this slice exists to make visible) turns the smoke red.
- `Bus\StreamSchema reads a v2 entry off the wire field map` — **new**. Asserts `fromFields()`
  reads a **string-typed** Redis field map into the int-typed canonical entry. The old check
  exercised only the JSON path; the consumer's real input is a string map, and nothing in the
  smoke covered it.

---

## 2. `tests/Bus/StreamSchemaTest.php` — rewritten onto v2

Every obligation the file pinned was **moved, not deleted**: stable key order, invalid-UTF-8
substitution, malformed-payload refusal, and the refusal-never-echoes-the-payload rule. The
fixtures changed from an inlined update to a committed key. Because the v2 entry has no free-text
field, the invalid-UTF-8 test now drives the substitution through `constructor` — same property,
a string that can actually carry the bad bytes.

Added, because the v2 codec introduced guarantees that had no test:

| new check | the guarantee it pins |
|---|---|
| `test_the_entry_version_and_sentinels_are_pinned` | `VERSION=2`, `VERSION_PAYLOAD=1`, sentinels are `-1` and **not** `0` |
| `test_the_canonical_key_order_is_declared_once_and_is_the_v2_shape` | `CANONICAL_KEYS` has no `update` member |
| `test_fields_emits_the_canonical_map_as_strings_for_xadd` | the string map `xadd()` receives, i.e. every bus writer's type coercion |
| `test_a_sentinel_entry_round_trips_unchanged` | a no-row entry survives the codec — D-042 |
| `test_fields_and_fromFields_are_inverses` | writer and reader cannot drift |
| `test_fromFields_tolerates_extra_keys_from_a_dead_letter_row` | `reason`/`error` on a DL row is not a version problem |
| `test_encode_refuses_a_payload_carrying_entry` | the refusal is a refusal, not a coercion |
| `test_version_of_reads_absence_as_the_payload_version` | **absence is the discriminator** |
| `test_a_refused_v1_entry_is_named_as_such_not_mis_parsed` | the rolling-upgrade message names v1/v2 and says what to do |
| `test_a_refused_v1_entry_does_not_echo_the_inlined_update` | a v1 refusal still does not print the user's message text |

`24 → 28` tests, all green.

---

## 3. `tests/Bus/RedisStreamSinkTest.php`

The first test asserted `StreamSchema::decode($fields['update'])['update'] === $update`. Rewritten
onto the field map: no `update` key, `v=2`, `account_id`, `constructor` published (D-042), and the
`-1/-1` sentinels — with the assertion spelled out as **sentinel, not zero, because zero is a legal
derived value**.

Added `test_an_update_with_no_constructor_is_published_rather_than_refused`: a constructor-less
update must still reach the stream, because the dead-letter path is built on exactly that payload
arriving and failing to be ingestible. `8 → 10` tests.

---

## 4. `tests/Bus/BusProductionDrainTest.php` — the seeder had to split by shape

One `seedEntries()` helper fed all five failing tests, and under v2 those five need **two different
entries**. This was the one place where the obvious single fix would have been wrong.

- Tests 1 & 2 (the daemon rotation drain) install a route and assert `'drained 3 entries (3
  forwarded)'`. They need a **v2** entry: the codec reads it, `constructor` matches the route, and
  it forwards with no database round-trip — which is what those tests' own docblocks say they
  wanted ("a route is installed so the drain takes the forwarding branch (no DB round-trip…)").
- Tests 3, 4 & 5 (the strikes-hash properties) build their consumer with `successfulConsumer()`,
  whose docblock **already pinned the intent**: *"These entries are v1 — the encoder writes no `v`
  field — so they keep draining through the seam."* That is `IngestConsumer::drainLegacy()`, and
  it is why those three keep succeeding with no DB at all.

So `seedEntries(int $count, bool $legacy = false)`. The legacy fixture is built with
`json_encode`, never `StreamSchema::encode()` — the encoder refusing an `update` key **is the
guarantee under test**, so it cannot be the tool that manufactures one.

`11` tests green.

---

## 5. `tests/Bus/IngestConsumerTest.php` — the largest move, and one assertion that was **wrong**

This file could not be mechanically edited: under v1 the sink published a payload and **the
consumer was the writer**. Under v2 the producer writes and the consumer resolves. So the fixtures
had to be rebuilt around a new helper:

```php
private function commitAndPublish(array $update): array   // COMMIT → then publish the entry
```

Two measurement errors surfaced while building it, both of which had produced a **green test that
proved nothing**:

1. **The helper must call `UpdateIngestor::ingest()`, not `Teleclient::ingest()`.** They are not
   interchangeable: the ingestor returns the `tf_updates` **envelope** (the row whose composite key
   the entry names), while `Teleclient::ingest()` returns the **curated root** — a `tf_messages`
   row, which has no `seq`/`position` columns at all. Reading the key off the curated root yields
   `0/0`, hydrates nothing, and the assertion fails with "processed 0".
2. **The fixture must be an `updateNewMessage` WRAPPER, not a bare `message`.** Same reason:
   ingesting a bare `message` returns the curated row, never the envelope. This is the same payload
   `ProducerPublishesOnlyAfterRowCommitsTest` already commits.

One consequence worth stating plainly, because it is a **behaviour change that the old assertion
actively contradicted**:

> `test_on_stored_fires_for_default_path_only` asserted `TfMessage::class`. It now asserts
> `TfUpdate::class`. Under v1 the consumer re-ingested the payload and handed back the curated row
> it had just created. Under v2 there is nothing left to write, so what it resolves and hands on is
> the committed row. Handing on `TfUpdate` is not a loosened assertion — it is the observable form
> of "the database is the system of record": the consumer reports a row it **read**, never one it
> **made**.

Also re-pointed: the routes in tests 1 and 4. The committed fixture is now an
`updateNewMessage` wrapper, which the old `updateNewMessage*` route **matched** — silently
swallowing the entry under test into the routed branch. Both routes were re-keyed onto
`updateNewChannelMessage*` so the default/routed split is explicit again.

And `test_mirror_ingester_seam_replaces_the_legacy_default_path` was **renamed**, because its old
premise is gone: under v2 the mirror seam is not the "default path", it is the legacy **drain**.
It is now `test_the_mirror_ingester_seam_drains_a_pre_migration_entry`, and its companion
`test_a_v2_entry_naming_no_row_is_refused_not_handed_to_the_mirror_seam` asserts the refusal the
old file could only hope for.

`13` tests green (was 9 failing).

---

## 6. `tests/Ingest/` — one file, and one obligation OUTSIDE the fence

`tests/Ingest/ProducerFrameIdempotencyTest.php` **needed no change**: its `$delivered['update']` is
its own `framingSink` capture structure, not the bus codec. Verified green rather than assumed.

`tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` — two tests moved:

- `test_the_mirror_seam_drains_a_v1_entry_and_is_refused_a_v2_one` built its "v2" entry as **the v1
  payload with a `v` marker bolted on**, and the marker alone gated the branch. That construction
  is no longer expressible — `encode()` refuses an `update` key. Both halves are now real entries.
  Worth recording: the new guarantee is **stronger**. The marker check is no longer what prevents
  the double-write; `drainLegacy()` runs only for an entry the v2 codec **refused**, and a v2
  entry is readable, so the ungated double-write is unreachable even if the marker check were
  deleted tomorrow.
- `test_a_daemon_published_seq_less_update_writes_exactly_one_update_row` proved its property by
  having the sink publish with **no committer** (asserting 0 rows) and the **consumer** commit the
  row. Under S1 that arrangement is dead — an entry naming no row is refused, so the count the file
  exists to pin cannot be produced at all. It now uses the production producer call
  `RedisStreamSink::handleCommitted()`. The count is still exactly one, but it now proves something
  stronger: **the producer wrote and the consumer wrote nothing.** That is the inversion.

### ⛔ OWED — two files outside this fence, RED from this same cause

Found by grepping the whole `tests/` tree, then **measured, not assumed**:

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Console/IngestCommandTest.php   # EXIT=2
  Tests: 8, Assertions: 13, Errors: 3
    InvalidArgumentException: Bus entry carries the v1 "update" payload key  (IngestCommandTest.php:156)

$ timeout -k 5 300 vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php # EXIT=2
  Tests: 35, Assertions: 113, Errors: 1
    InvalidArgumentException: Bus entry carries the v1 "update" payload key  (PlainPhpLoadTest.php:118)
```

`tests/Console/**` and `tests/Standalone/**` are **not mine** (`PlainPhpLoadTest.php:118` is the
same round-trip fixture I moved in the smoke file). They are left untouched and named here so the
next lane picks them up rather than discovering them in CI. **`tests/Bus` and `tests/Ingest` are
not sufficient for a green suite.**

### ⛔ PRE-EXISTING, NOT MINE, NOT CAUSED BY S1

```
$ timeout -k 5 500 vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php
  EXIT=2 — Tests: 10, Assertions: 41, Errors: 1
  test_two_mirror_facts_keep_their_own_rows
  Error: Call to undefined method UnmappedEntityPeer::getTable()
    src/Laravel/MirrorIngesterFactory.php:626 ← :146 ← :117
```

This test calls only `mirrorSeam()` — no bus code, no `StreamSchema`. The stack is entirely
`src/Laravel/MirrorIngesterFactory.php` + `Mirror/Models/UnmappedEntityPeer.php`, and
`git status --short` on both is **empty**: untouched by this lane and by S1. Left alone; it
belongs to the Mirror lane.

---

## 7. GATE RESULTS — every command, with its exit code

All run from the repository root, each under `timeout -k 5`.

| # | gate | exit |
|---|---|---|
| 1 | `php bin/standalone-smoke.php` | **0** |
| 2 | `php bin/scan-credentials.php` | **0** |
| 3 | `vendor/bin/phpunit tests/Bus` | **0** — 142 tests, 482 assertions, 6 skipped |
| 4 | `vendor/bin/phpunit tests/Ingest/ProducerFrameIdempotencyTest.php` | **0** — 5 tests, 55 assertions |
| 5 | `vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` | **2** — 10 tests, 41 assertions, 1 error (pre-existing §6) |
| 6 | `vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus` | **1** — 4 errors, all in `src/` (§8) |

Whole-tree `php bin/standalone-smoke.php` after the fix:

```
$ timeout -k 5 180 php bin/standalone-smoke.php >/dev/null 2>&1; echo "SMOKE_EXIT=$?"
SMOKE_EXIT=0
```

`tests/Bus` after the fix — the same command that read `Errors: 11, Failures: 7`:

```
$ timeout -k 5 900 vendor/bin/phpunit tests/Bus > /tmp/f-bus.txt 2>&1; echo "BUS_EXIT=$?"
BUS_EXIT=0
  OK, but some tests were skipped!
  Tests: 142, Assertions: 482, Skipped: 6.
```

**Not run, deliberately:** the full suite, `composer verify`, and any whole `tests/Ingest` run.
`AGENTS.md` forbids the full suite on this machine and names `tests/Ingest` NOT-fast, so only the
individual files touched were run.

---

## 8. PHPSTAN — 4 errors, none in a file this lane owns

`vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus` → **exit 1**, all in
`src/Teleframe/Bus/IngestConsumer.php`, i.e. the landed **src** half:

```
 158  Property IngestConsumer::$client is never read, only written.        🪪 property.onlyWritten
 651  Method IngestConsumer::hydrate() never returns null so it can be
      removed from the return type.                                       🪪 return.unusedType
 714  Dead catch - InvalidArgumentException is never thrown in the try block.
 714  Dead catch - JsonException is never thrown in the try block.
```

**Not fixed, deliberately:** `src/Teleframe/Bus/**` is explicitly outside this lane's fence. They
are recorded because the same node's src half is what `composer verify` will fail on, and 158 is
the sharpest of them — after the inversion the consumer genuinely no longer calls
`Teleclient::ingest()` (`hydrate()` replaced it), so `$client` is now a constructor-only field.

---

## 9. WHAT CHANGED ON DISK

```
M  bin/standalone-smoke.php
M  tests/Bus/BusProductionDrainTest.php
M  tests/Bus/IngestConsumerTest.php
M  tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php   (src half's edit, left as found)
M  tests/Bus/RedisStreamSinkTest.php
M  tests/Bus/StreamEntryCarriesCommittedKeyTest.php            (src half's edit, left as found)
M  tests/Bus/StreamSchemaTest.php
M  tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php
```

No `src/` file, no `.brain/` file other than this one. **Nothing staged, committed or pushed** —
the board's collision analysis assigns staging to the parent.

## 10. NET

The bus is inverted on the wire and this lane made the fenced test surface agree with it: the
codec's guarantees are now asserted rather than assumed, and the fixtures prove the row comes
first instead of assuming a payload can be published. Two files outside the fence stay red from
this same cause (§6) and four phpstan errors sit in the landed `src/` (§8); neither is hidden by
a green run here, and neither was worked around.

---

## 11. THE FALLOUT LANE — (b) CLOSED, (a) 4 → 1

**Fence:** `src/Teleframe/Bus/IngestConsumer.php`, `tests/Console/IngestCommandTest.php`,
`tests/Standalone/PlainPhpLoadTest.php`. No test deleted, skipped or weakened; no ignore,
baseline or `@phpstan-ignore` added; no `sqlite :memory:` used anywhere.

### 11.1 (a) PHPSTAN — the three named errors removed, not silenced

| error | why it existed | the fix |
|---|---|---|
| 651 `return.unusedType` | `hydrate()` declared `?Model`, but its miss branch **throws** — the null was unreachable the moment the entry started naming a row instead of carrying one | `?Model` → `Model`, docblock gained the reason |
| 714 `catch.neverThrown` ×2 | `catch (JsonException\|InvalidArgumentException\|\Throwable)` — `\Throwable` already covers both, so neither could ever be reached alone | `catch (\Throwable)` |

The `?Model` removal forced a second removal, and skipping it would have left the same dead
branch in a different costume: the caller's `if ($this->onStored !== null && $root !== null)`
was a null check on a value that can no longer be null. It is now
`if ($this->onStored !== null)`, with the comment stating the real invariant. **No behaviour
change** — the miss still throws from inside `hydrate()`, so the `onStored` hook still cannot
fire for a row that is not there.

Both `use` lines survive: `InvalidArgumentException` (7 refs) and `JsonException` (4 refs) are
still live at 508/785/796/864/877. Zero-regex rule intact (`grep -c preg_` → 0).

```
$ timeout -k 5 600 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus
[ERROR] Found 1 error   ← was 4
  158  Property IngestConsumer::$client is never read, only written.  🪪 property.onlyWritten
```

### 11.2 The 4th error is LEFT OPEN — it is an API decision, not a lint fix

`$client` is genuinely dead: `hydrate()` replaced `$this->client->ingest(...)`, so the promoted
property is written once and never read. The honest fix is to **delete the constructor
parameter**, and that is a public-API change to a shipped class — `DaemonCommand.php:419`,
`DaemonCommand.php:1450` and twelve test call sites across `tests/Bus`, `tests/Ingest` and
`tests/App`, i.e. files other lanes own. A delegated lane does not make that call, and the brief
named three fixes, which are the three made above.

Two options for the parent, both spelled out rather than decided:

1. **Drop the promotion, keep the parameter** — one line, no call site changes, no BC break,
   phpstan → 0; the cost is that the constructor then accepts a dependency it ignores.
2. **Remove `Teleclient $client` from the constructor** and update all 14 call sites; a
   semver-major break, not this lane's to make.

Nothing ignores it. `composer verify` stays red on this single line until (1) or (2) is chosen.

### 11.3 (b) THE TWO OWED FILES — migrated onto the v2 entry, nothing weakened

**`tests/Console/IngestCommandTest.php:153`** — `seedEntries()` built its entries with
`StreamSchema::encode()` over an inline `update` payload, which the v2 encoder refuses. It now
seeds `StreamSchema::fields()` — the exact string map `RedisStreamSink` hands to `xadd()` — so
the stream this command reads is shaped like production rather than like the old wire.
`8 tests / 13 assertions / 3 errors` → **`OK (8 tests, 22 assertions)`**. The nine extra
assertions are the three erroring tests' bodies finally running: no assertion was deleted, and a
`grep` over the diff confirms no `markTestSkipped`, no `expectException`, no `sqlite :memory:`
was introduced.

**`tests/Standalone/PlainPhpLoadTest.php:114`** — the same round-trip fixture the smoke file
carried, moved onto the canonical v2 key order. `35 tests / 113 assertions / 1 error` →
**`OK (35 tests, 114 assertions)`**. Note: this file also carries an **unrelated** `use`-block
reorder (`FakeS3Gateway` sorted among the `Tests\*` imports) from another lane's formatter run —
present in the working tree before this lane opened, left exactly as found.

### 11.4 (b) `tests/Ingest/MirrorAndBackfill…` — pre-existing, VERIFIED, and the root cause found

Recorded as pre-existing per the brief, but verified rather than asserted. The chain:

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php
ERRORS!  Tests: 10, Assertions: 41, Errors: 1        exit 2
  test_two_mirror_facts_keep_their_own_rows
  Error: Call to undefined method UnmappedEntityPeer::getTable()
    src/Laravel/MirrorIngesterFactory.php:626 ← :146 ← :117 ← test:111

$ timeout -k 5 600 vendor/bin/phpunit <same file> --filter test_two_mirror_facts_keep_their_own_rows
ERRORS!  Tests: 1, Assertions: 1, Errors: 1          exit 2   ← fails in isolation too
```

1. **Both src files are untouched**: `git status --short src/Laravel/MirrorIngesterFactory.php
   src/Teleframe/Mirror/Models/UnmappedEntityPeer.php` is **empty**, and
   `git ls-files --error-unmatch` proves the peer class is tracked, not a stray local file. The
   defect therefore exists at HEAD.
2. **The peer class post-dates S1 and was never touched by it.**
   `git log --diff-filter=A` → `9c628c95` (2026-10-14) **added**
   `src/Teleframe/Mirror/Models/UnmappedEntityPeer.php`. S1's step-0 commit `72520e6b` is
   2026-10-13, and `git show 72520e6b^:src/Teleframe/Mirror/Models/UnmappedEntityPeer.php`
   answers `fatal: path … does not exist` — the file was not in the tree before the unrelated
   commit. `9c628c95` touches **no** bus file (its only `Bus` matches are
   `Generated/Models/TfBusinessChatLinks*`).
3. **The failing method was untouched by S1**:
   `git diff 72520e6b^ 72520e6b -- <that test file>` contains no change to
   `test_two_mirror_facts_keep_their_own_rows` or to its `mirrorSeam()` calls. The test calls
   only the mirror seam — no bus code, no `StreamSchema`.

**Root cause** (`src/Laravel/MirrorIngesterFactory.php:626`): `modelClassFor()` globs
`src/Teleframe/Mirror/Models/*.php`, instantiates *every* class it finds and calls
`$model->getTable()` on it to build a table→model index. `UnmappedEntityPeer` is not a model —
it `extends RuntimeException` — so `new UnmappedEntityPeer()` then `->getTable()` fatals. The
method's own guard comment says "trait/concern files are not models"; `class_exists()` is true
for this one, so the guard never saved the loop.

**Why the file looks "almost green", which is the trap worth recording:** `self::$modelIndex`
is assigned *before* the loop fills it, so the fatal leaves the static cache holding every
`Tf*` model indexed up to `U`. Only the **first** mirror call in a process throws; the next
nine pass. Reading `Tests: 10, Errors: 1` as one flaky test is wrong — it is one
process-global ordering defect that any future non-model class in that directory reproduces.

Left alone, not skipped, as instructed.

### 11.5 GATE RESULTS — every command, with its exit code

| # | gate | exit | summary |
|---|---|---|---|
| A | `timeout -k 5 600 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus` | **1** | 4 errors → **1**; the survivor is §11.2 |
| B | `timeout -k 5 600 vendor/bin/phpunit tests/Console/IngestCommandTest.php` | **0** | `OK (8 tests, 22 assertions)` |
| C | `timeout -k 5 600 vendor/bin/phpunit tests/Standalone/PlainPhpLoadTest.php` | **0** | `OK (35 tests, 114 assertions)` |
| D | `timeout -k 5 600 vendor/bin/phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` | **2** | `Tests: 10, Assertions: 41, Errors: 1` — pre-existing (§11.4) |
| R1 | `timeout -k 5 600 vendor/bin/phpunit tests/Bus` | **0** | `OK, but some tests were skipped! Tests: 142, Assertions: 482, Skipped: 6` — the same 6 skips as before this lane |
| R2 | `timeout -k 5 300 php bin/standalone-smoke.php` | **0** | whole-tree smoke green |

R1 and R2 are the regression check for the §11.1 src edits, not scope creep: `IngestConsumer` is
what `tests/Bus` exercises end-to-end, and the smoke constructs it plain-PHP.

**Not run, deliberately:** the full suite and `composer verify` (`AGENTS.md` forbids them on
this machine) and any whole-`tests/Ingest` run (NOT-fast). Only the four named files were run.

### 11.6 WHAT CHANGED ON DISK IN THIS LANE

```
M  src/Teleframe/Bus/IngestConsumer.php      3 hunks: hydrate() type + docblock, the caller's
                                            null guard, drainLegacy()'s catch
M  tests/Console/IngestCommandTest.php       seedEntries() fixture
M  tests/Standalone/PlainPhpLoadTest.php     codec round-trip fixture
```

Nothing staged, committed or pushed.

**NET.** (b) is closed: both owed files are green on the v2 contract, and the third is recorded
as pre-existing with its root cause located rather than guessed. (a) went 4 → 1 by removal —
the three named errors are gone with no ignore anywhere — and the survivor is a public-API
decision with both options written down for the parent.
---

## 12. §11.2 OPTION 1 TAKEN — AND IT IS **NOT** GREEN. §11.2's COST LINE IS WRONG.

**Fence:** `src/Teleframe/Bus/IngestConsumer.php` only. Nothing staged, committed or pushed.

**Took option 1** — the promotion and its assignment removed, so `$client` is no longer a stored
field. There is no honest read to wire instead: the only read that ever existed was
`UpdateIngestor::withinFrame(fn (): ?Model => $this->client->ingest($entry['update'], …))` (old
line 569) — the SECOND WRITE of an update the producer had already committed. The inversion
deleted that write *and* the payload it fed on, so restoring the read is not merely undesirable,
it is impossible. No read was invented and no ignore was added.

**The finding that matters for the parent: option 1 does not reach phpstan 0.** §11.2 recorded its
cost as "the constructor then accepts a dependency it ignores" and predicted `phpstan → 0`. That
prediction is false on this toolchain (PHPStan 2.2.14). Dropping the promotion moves the error
rather than removing it:

```
before:  158  Property IngestConsumer::$client is never read, only written.   🪪 property.onlyWritten
after :  175  Constructor of class IngestConsumer has an unused parameter $client.  🪪 constructor.unusedParameter
```

`constructor.unusedParameter` is on by default at level 5, and it is NOT exempted by an
underscore prefix — measured, renaming to `$_client` still reports it (plus a second
`parameter.notFound` while the docblock still names `$client`). So there is no way to a green
`src/Teleframe/Bus` from inside this one file except actually deleting the parameter.

**Why the parameter was not deleted here:** option 2 needs 14 call sites, and they bind the five
hooks **positionally** (`DaemonCommand.php:419,1450` + 12 test sites). Deleting the second
parameter alone shifts every later argument one place left and PHP raises
`TypeError: … must be of type ?callable, Teleclient given` at each one — so it converts a red lint
line into a fatal across files this lane does not own. A wrong-but-green fix was available
(remove the param, break the suite, report the breakage); it was not taken.

### 12.1 GATE RESULTS

| gate | exit | summary |
|---|---|---|
| `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus` | **1** | 1 error — still red, now `constructor.unusedParameter` at 175 instead of `property.onlyWritten` at 158 |
| `timeout -k 5 600 vendor/bin/phpunit tests/Bus` | **0** | `OK, but some tests were skipped! Tests: 142, Assertions: 482, Skipped: 6` — the same 6 skips as §11.5 R1; the signature is unchanged, so nothing moved |

`use Teleclient` stays live (it is the parameter's type). Zero-regex intact (`grep -c preg_` → 0).

### 12.2 NET — what the parent is actually deciding

The remaining line is **not** fixable in one file, and option 1 is the furthest a single-file lane
can honestly reach: the property is gone (the real defect), the class is unchanged at every call
site, and `tests/Bus` is green. Closing it needs **option 2 as one cross-file change** — drop
`Teleclient $client` and update all 14 call sites in the same commit — which is a semver-major API
decision, exactly as §11.2 said, and not a delegated lane's to make.

---

## 13. `Teleclient $client` REMOVED — parameter AND all 22 call sites, as one change

§12.2 left this as the only line on the Bus gate and named the precondition: the parameter binds
POSITIONALLY, so it may not be dropped alone. This section is that cross-file change, done. The
property is already gone (§12); what remained was the dead slot-two parameter plus a docblock
rationalising its presence. Both are now removed — no ignore, no underscore-prefixed parameter,
no suppression.

### 13.1 THE CONSTRUCTOR

`src/Teleframe/Bus/IngestConsumer.php:167-174` — `Teleclient $client` is gone; `onStored`,
`onRouted`, `mirrorIngester`, `$logger` and `$consumerName` each shifted up one slot and are now
slots 2-6. The docblock no longer claims the parameter must stay: it records *why* it was dead and
why the two halves had to move together. The now-unused `use ... Teleclient` import is deleted;
`Teleclient` survives in that file only as one historical sentence in prose, which is correct.

### 13.2 EVERY CALL SITE CHANGED — 22, found by `grep -rn "new IngestConsumer" src/ tests/`

| # | file | line | form |
|---|---|---|---|
| 1 | `src/Laravel/Console/DaemonCommand.php` | 419 | `buildBusDrain()` |
| 2 | `src/Laravel/Console/DaemonCommand.php` | 1450 | `runIngestLoop()` |
| 3 | `tests/Bus/BusProductionDrainTest.php` | 618 | 3rd hook positional |
| 4 | `tests/Bus/BusProductionDrainTest.php` | 636 | redis only |
| 5 | `tests/Bus/IngestConsumerTest.php` | 72 | setUp, redis only |
| 6 | `tests/Bus/IngestConsumerTest.php` | 290 | `onStored` positional |
| 7 | `tests/Bus/IngestConsumerTest.php` | 332 | `onStored` positional |
| 8 | `tests/Bus/IngestConsumerTest.php` | 373 | `null, onRouted` — the shift-sensitive one |
| 9 | `tests/Bus/IngestConsumerTest.php` | 392 | `null, null, mirrorIngester` |
| 10 | `tests/Bus/IngestConsumerTest.php` | 430 | `null, null, mirrorIngester` |
| 11 | `tests/Bus/IngestConsumerTest.php` | 584 | redis only |
| 12 | `tests/Bus/IngestConsumerTest.php` | 627 | redis only |
| 13 | `tests/Bus/RouteTableSnapshotCostTest.php` | 55 | setUp, redis only |
| 14 | `tests/Bus/IngestConsumerFleetSafetyTest.php` | 99 | redis only |
| 15 | `tests/Bus/IngestConsumerFleetSafetyTest.php` | 100 | redis only |
| 16 | `tests/Bus/IngestConsumerFleetSafetyTest.php` | 111 | `consumerName:` named |
| 17 | `tests/Bus/IngestConsumerFleetSafetyTest.php` | 182 | 3rd hook positional |
| 18 | `tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php` | 93 | 3rd hook positional |
| 19 | `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` | 540 | 3rd hook positional |
| 20 | `tests/Ingest/SeqLessFrameKeyedUpdateTest.php` | 274 | `onStored` throws — positional |
| 21 | `tests/Ingest/SeqLessFrameKeyedUpdateTest.php` | 286 | redis only |
| 22 | `tests/App/AppReachabilityIntakeTest.php` | 124 | 3rd hook positional |

Sites 1-2 also lost a now-dead `$client = app(Teleclient::class);` local that existed only to
feed the deleted parameter, and `DaemonCommand`'s `use ... Teleclient` import went with them.
Five test files lost an import that went unused with the argument.

**Deliberately NOT touched** — `Teleclient` reads that are genuine, not constructor arguments:
`IngestConsumerTest.php:418` (asserts the legacy P2 write did not happen),
`MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:257,300` (`$direct`),
`TeleclientTest.php` (the whole file). A pattern-based sweep keyed on
`^[[:space:]]*$this->app->make(Teleclient::class),$` cannot touch these, because each carries a
`$var = ` prefix; that is why the sweep is pattern-shaped and the four are named here.

### 13.3 GATE RESULTS

| gate | exit | summary |
|---|---|---|
| `phpstan analyse --level=5 --no-progress src/Teleframe/Bus` | **0** | `[OK] No errors` — the §12.1 line is closed with no suppression |
| `vendor/bin/phpunit tests/Bus` | **0** | `Tests: 142, Assertions: 482, Skipped: 6` — identical to §12.1, so the shift moved nothing |
| `php bin/standalone-smoke.php` | **0** | full sweep of constructibility lines |

The 6 skips are the same 6 as §11.5 R1 and §12.1. Zero-regex intact. No redis key touched, and
D-039..D-044 are untouched — the change is a PHP signature, not a wire contract.

### 13.4 PRE-EXISTING FAILURE, ISOLATED — NOT THIS CHANGE

`tests/Ingest/SeqLessFrameKeyedUpdateTest.php` fails 4 of 6, plus one `getTable()` error in
`MirrorAndBackfillAvoidTheUpdateKeyspaceTest`. **Not attributable to this change.** The obvious
test — stash everything and re-run — is confounded, because the working tree carries several
other lanes' in-flight bus edits (`RedisStreamSink.php`, `StreamSchema.php`, `RouteTable.php`,
untracked `CommittedRowSink.php`) and stashing reverted those too.

The clean experiment is to revert ONLY the two files this change touches
(`IngestConsumer.php`, `SeqLessFrameKeyedUpdateTest.php`) to `HEAD`, holding every other lane's
work constant. Result: **the same 4 tests fail, same names, 4 failures / 12 assertions.** With the
change restored, **the same 4 fail.** Identical failure set with and without the refactor ⇒ the
breakage belongs to the other in-flight bus work, and this lane neither caused nor fixed it. Left
for its owner; not silently absorbed, not silently fixed.

### 13.5 NET

The Bus gate is **green at exit 0**, the only outstanding line on it in §12 is closed, and the
closing argument of §12.2 ("not a delegated lane's to make") is discharged: it was taken as one
change spanning the class and all 22 call sites, with the pre-existing failures above attributed
by experiment rather than by assumption. Not committed.
