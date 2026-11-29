# The last red Ingest file: `SeqLessFrameKeyedUpdateTest` — conclusion **(a)**, no `src/` change

**Fence:** `tests/Ingest/SeqLessFrameKeyedUpdateTest.php` only. No `src/` edit, no test deleted or
skipped, no `expectException`, no `sqlite :memory:` introduced. Nothing staged, committed or pushed.

**Conclusion: (a) the test must construct the row identity the contract requires.** The four failing
tests published through the pre-inversion producer call. The seq-less path's representation is
already **defined** — a producer-minted frame (D-041) hashed by `UpdateIngestor::frameKey()` into a
negative `(seq, position)` — so (b) is not needed; and nothing this file pins was removed by the
contract, only relocated from the consumer to the producer, so (c) is wrong.

---

## 0. THE MEASURED STARTING STATE

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php
FFF.FF                                                                   6 / 6 (100%)
There were 4 failures:
1) …::test_a_bus_entry_lands_on_a_negative_seq              Failed asserting that 0 is identical to 1   :93
2) …::test_a_redelivered_bus_entry_upserts_onto_one_row     Failed asserting that 0 is identical to 1   :128
3) …::test_two_bus_entries_carrying_the_same_payload_are_two_rows
   two frames carrying one payload are two facts, not one
                                                       Failed asserting that 0 is identical to 2   :165
4) …::test_a_frame_keyed_row_coexists_with_a_real_delivering_seq
                                            Failed asserting that actual size 0 matches expected size 2  :239
FAILURES!  Tests: 6, Assertions: 12, Failures: 4.
EXIT=1
```

**All four failures are `0 rows`, and all four share one cause.** The other two tests were already
green: they call `UpdateIngestor::ingest($update, $account, $frame)` directly, which the inversion
never touched. The four red ones went through the bus.

## 1. THE ROOT CAUSE, TRACED TO THE LINE

`publish()` published with `RedisStreamSink::handle()` (`tests/…:292` at HEAD). Under the landed src
that face commits **nothing**:

```
src/Teleframe/Bus/RedisStreamSink.php:113  handle()  → handleCommitted($update, $source, null, $this->poller?->getProducerFrame())
src/Teleframe/Bus/RedisStreamSink.php:167  commit()  → if ($committer === null) return null;   ← null committer
src/Teleframe/Bus/RedisStreamSink.php:138  'seq'      => $key['seq']      ?? StreamSchema::NO_ROW_SEQ        ← -1
src/Teleframe/Bus/RedisStreamSink.php:139  'position' => $key['position'] ?? StreamSchema::NO_ROW_POSITION   ← -1
```

So each test appended a `-1/-1` sentinel entry naming no row (D-042). The consumer then did exactly
what the contract says it must — `hydrate()` raised
`bus entry names no committed tf_updates row (-1/-1)`, the entry stayed un-acked, and
`consumeOnce()` returned `['processed' => 0, 'forwarded' => 0]`:

```
src/Teleframe/Bus/IngestConsumer.php:666-684  hydrate(): $stored === null → throw RuntimeException
src/Teleframe/Bus/IngestConsumer.php:625-632  catch → strike() false → return false (stays pending)
```

**The failure was the contract working.** `0 rows` is not a lost write; it is a refusal of an entry
that named nothing. Nothing in `src/` needed repairing to produce it.

## 2. WHY (a), AND WHY NOT (b) OR (c)

**(a) — the test must construct the row identity the contract requires.** ✅

- The contract requires the producer to commit first and publish the key
  (`RedisStreamSink.php:23`, D-039/D-040), and the producer path that does it is
  `UpdatePollerService::processUpdate()` → `CommittedRowSink::handleCommitted()`
  (`UpdatePollerService.php:942-944`).
- The seq-less identity is **defined, not missing**. `UpdatePollerService::mintProducerFrame()`
  (`:281`) mints `producer:<accountId>:<fromPts>:<ordinal>` (D-041) and threads it through
  `handleCommitted()` into `UpdateIngestor::ingest($payload, $accountId, $frameId)`; `frameKey()`
  (`:1261-1295`) turns it into `seq ∈ [-1073741824, -1]`, `position ∈ [0, 32767]`. D-041 exists
  *precisely* so the property this file gates survives the inversion — its own words: *"It also
  preserves D-039's 'two byte-identical payloads are two rows'"*.
- The sibling migration already took this route for the same subject matter:
  `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:365` publishes through
  `handleCommitted()` for the same reason (`2026-10-15-s1-bus-inversion.md` §6).

**(b) — the seq-less path needs an explicit defined representation — NOT needed.** The representation
exists and is reachable for every producer that matters:

| producer | frame it supplies | key it derives |
|---|---|---|
| daemon/user poll (`processUpdate`) | `producer:<acct>:<fromPts>:<ordinal>` | frame-derived, negative |
| a container (`updates`, `seq` present) | irrelevant | its own `(seq, position)`, `>= 0` |
| direct `Teleclient::ingest()` / backfill | none | `contentIdentity()`, negative (`UpdateIngestor.php:1089`) |
| `handle()` with no committer (host writing by hand) | none, and no row is written | `-1/-1` sentinel, by D-042, consumer refuses it |

There is no undefined cell. Nothing needed a new decision to make this file green.

**(c) — the file asserts a behaviour the contract deliberately removed — WRONG.** What moved is
*which side writes*, not *what the key is*. Concretely:

- The derivation, the negative range, re-delivery stability and two-frames-two-rows are all still in
  `src/` and still required (`UpdateIngestor.php:1050-1075`, `:1261`; D-041).
- Two of the six tests (`test_one_frame_key_over_two_updates_collapses_to_a_single_row`,
  `test_the_same_frame_id_under_two_accounts_is_two_rows`) **already pass** against the inverted
  src — the behaviour is not removed, it is only unreachable through the fixture the file used.
- Under (c) the correct action would be to delete four tests. Two of them pin the D-041 property and
  one of them is the only non-vacuous guard against content-identity folding, so that would trade a
  red file for an unpinned contract.

## 3. WHAT CHANGED — THE FIXTURE MOVES ONTO THE PRODUCER CALL

`publish()` is now the daemon's own producer call (`tests/…:392-395`):

```php
(new RedisStreamSink($this->redis, self::ACCOUNT))
    ->handleCommitted($update, (string) self::ACCOUNT, new UpdateIngestor, $frame);
```

plus `producerFrame(int $fromPts, int $ordinal): string` (`:409-412`), a literal in D-041's exact
shape — the convention `tests/Laravel/ProducerFrameTest.php:214` already uses.

Each of the four red tests got the frame its property depends on:

| test | before | after |
|---|---|---|
| `test_a_bus_entry_lands_on_a_negative_seq` | `publish($update)` | `publish($update, producerFrame(7001, 0))` |
| `test_a_redelivered_bus_entry_upserts_onto_one_row` | `publish($update)` | `publish($update, producerFrame(7002, 0))` |
| `test_two_bus_entries_carrying_the_same_payload_are_two_rows` | two frameless publishes | `producerFrame(7003, 0)` + `producerFrame(7003, 1)` — same payload, two frames |
| `test_a_frame_keyed_row_coexists_with_a_real_delivering_seq` | two frameless publishes | `producerFrame(7005, 0)` + `producerFrame(7005, 1)` |

**No assertion was removed.** Every deleted line in the diff is a docblock sentence, a fixture line
that gained a frame argument, a reworded failure message, or the two `Teleclient` lines §13 of the
S1 evidence had already deleted from this file (they are in the diff against HEAD because that lane
is uncommitted, not because of this change). `grep -c "public function test_"` → **6**, unchanged.

## 4. ⛔ THE GATE MOVED, AND THE OLD GATE WENT VACUOUS — SAID OUT LOUD, NOT PAPERED OVER

The file exists because its gate "fails against a half-applied fix". Under the inversion **that
argument is false for the negative-seq assertion**, and it would have been false in a way that reads
as green:

`contentIdentity()` — the frameless fallback — goes through the **same** `frameKey()`
(`UpdateIngestor.php:1055-1062`: *"a payload identity and a frame identity are indistinguishable
once inside it — same range, same probe, same re-delivery semantics"*). So a dropped frame still
yields a NEGATIVE seq. `test_a_bus_entry_lands_on_a_negative_seq` on its own no longer discriminates.

Two changes make the file non-vacuous again, both assertions **added**, none removed:

1. **`test_two_bus_entries_carrying_the_same_payload_are_two_rows` is the gate now.** Two
   byte-identical payloads under two frames collapse onto **one** row the moment the frame stops
   reaching the derivation. Its docblock and the class docblock say so.
2. **`test_a_bus_entry_lands_on_a_negative_seq` carries its own witness** (`:147-165`): the key the
   bus row carries must equal the key a re-ingest under that same frame derives (one row — an
   upsert), and a frameless re-ingest of the identical payload must land on a **different** row.

### 4.1 THE FALSIFICATION — the frame dropped, red pasted, frame restored

Temporary one-token change to the test fixture only (`$frame` → `null` in `publish()`), run, then
restored from a byte-identical copy (md5 `6799209c2797462e062f66b0613c13cb` before and after):

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php \
    --filter 'test_a_bus_entry_lands_on_a_negative_seq|test_two_bus_entries_carrying_the_same_payload_are_two_rows'
1) …::test_a_bus_entry_lands_on_a_negative_seq
the key the bus row carries IS the frame key: re-ingesting under that frame UPSERTS onto it
--- Expected
+++ Actual
 Array &0 [
+    0 => Array &1 [ 'seq' => -997799901, 'position' => 3056 ],
     1 => Array &2 [ 'seq' => -743766597, 'position' => 7592 ],
 ]
2) …::test_two_bus_entries_carrying_the_same_payload_are_two_rows
two frames carrying one payload are two facts, not one
Failed asserting that 1 is identical to 2.
FAILURES!  Tests: 2, Assertions: 9, Failures: 2.
EXIT=1
```

Both halves of the diagnosis are visible in that red. The bus row's seq is **-743766597 — negative,
and irrelevant**, which is exactly the vacuity named in §4: only the added witness and the
two-frames test catch the dropped frame. The gate was observed failing, then restored.

## 5. GATE RESULTS — the one run, pasted whole

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

......                                                              6 / 6 (100%)

Time: 00:33.318, Memory: 73.00 MB

OK (6 tests, 34 assertions)
EXIT=0
```

**6/6 pass, 0 failures, exit 0** — `Tests: 6, Assertions: 34, Failures: 0` (was `Tests: 6,
Assertions: 12, Failures: 4`). Assertions went **12 → 34**: nothing was dropped, and the count
rises because the four previously-dead test bodies now run to completion plus the two added
witness assertions. The fixture is inherited from `IngestTestCase` (`sqlite :memory:` per test, with
`foreign_key_constraints => true`); it was **not** changed, and nothing added here orders on an
unordered read — every row comparison goes through `keys()`, which sorts by `(seq, position)`.

**Not run, deliberately:** the full suite, `composer verify`, and any whole-`tests/Ingest` run —
`AGENTS.md` forbids all three on this machine and names `tests/Ingest` NOT-fast. This change is one
test file, so the file's own suite is the whole gate; `php bin/standalone-smoke.php` and
`php bin/scan-credentials.php` were also skipped because a test-only diff cannot move either, and
this worktree carries other lanes' in-flight `src/` edits whose result would not be attributable
here.

## 6. ⛔ OWED IN `src/` — DOCBLOCK ONLY, NOT TOUCHED

**No `src/` change is required for behaviour, and none is required to make this suite green.** One
thing is owed, and it is documentation that this very test file is cited by. In
`src/Teleframe/Ingest/UpdateIngestor.php`, the identity descriptions still name the pre-inversion
source:

| line | what it says | what is true since the inversion |
|---|---|---|
| `:531` | *"Supply it as the Redis stream entry id the payload arrived under … `IngestConsumer` supplies it automatically for every bus entry; `withinFrame()` is how it does so"* | the producer supplies it as `handleCommitted()`'s `$frame` (D-041); `withinFrame()` is no longer called from any `src/` bus path — its last production caller was the deleted `IngestConsumer` write. It remains public API and is still exercised by `tests/Ingest/ProducerFrameIdempotencyTest.php:332`. |
| `:1080` | *"`IngestConsumer` supplies the Redis entry id for every entry, so those two rows stay two rows — see `tests/Ingest/SeqLessFrameKeyedUpdateTest::test_two_bus_entries_carrying_the_same_payload_are_two_rows`, which asserts exactly that and must keep passing"* | **this line cites the test fixed here.** The claim is still true and the test still passes; the attribution is what's stale (producer frame, not consumer/entry id). |
| `:1168` | *"a Redis stream entry id — the bus, via `withinFrame()`"* | same correction |
| `:1221` | *"two accounts carrying the SAME Redis entry id"* | same correction; the property holds (`test_the_same_frame_id_under_two_accounts_is_two_rows` is green) |
| `:1323-1324` | *"$frameId is the Redis stream entry id the payload arrived under (see `withinFrame()`)"* | same correction; this is the param doc for `writeUpdate()` |

The fix is one sentence per site: replace "the Redis stream entry id the payload arrived under, fed
by `IngestConsumer` via `withinFrame()`" with "the producer frame the update was minted under
(D-041), threaded by `CommittedRowSink::handleCommitted()`". **Doc lines, no code path, no test
depends on the wording** — and it is not this lane's to make, since `src/` is outside the fence.

## 7. NET

The one remaining red file in `tests/Ingest` is green on the v2 contract with every obligation
**moved rather than deleted**, and the file's own gate argument was re-derived rather than
re-asserted: the negative-seq assertion stopped being able to fail on a dropped frame, so it gained
a witness and the two-frames test was named as the gate — and that gate was then observed failing
with the frame removed and green with it restored. The breakage was a fixture on the pre-inversion
producer call, not a defect in `src/`; `src/` owes five doc lines and no behaviour.