S1 STEP 0 — make the daemon's bus path write tf_updates rows. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Laravel/Console/DaemonCommand.php` (lines ~301 and ~970 ONLY), `src/Teleframe/Bus/IngestConsumer.php`, `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`, `tests/Bus/**`. Do NOT touch anything else — other lanes own `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/store-backup.php`, `src/Teleframe/Notify/NoShowWatchdog.php`, `src/Laravel/Providers/StoreBackupServiceProvider.php`, `docs/schema/capability-method-matrix.md`, `bin/prove-host-install.php`. Do NOT commit.

**READ FIRST:** `docs/decisions.md` D-039 through D-044 (D-040 is your decision), then `.brain/plans/2026-10-13-v2-end-to-end.md` section S1 including the migration-order table.

**THE DEFECT.** `IngestConsumer::handleEntry` has two branches. At `:520`:
```php
if ($this->mirrorIngester !== null) {
    ($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);
} else {
    // withinFrame(...) -> $this->client->ingest(...)   ← UpdateIngestor writes tf_updates
}
```
`src/Laravel/Providers/TeleframeServiceProvider.php:362` binds `DaemonCommand::MIRROR_INGESTER_KEY` **unconditionally in every Laravel host**, and `DaemonCommand.php:301` and `:970` both read that binding and pass it in. So **production always takes the mirror branch, and the mirror branch writes NO `tf_updates` row at all.** The repo's own gate proves it — `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:12-50`: *"neither call site reaches `UpdateIngestor` at all"*; `:44-49`: *"a seq-less update payload carries neither column, so the row cannot cover its primary key and the writer SKIPS it."*

**Consequence:** there is no committed row carrying `(account_id, seq, position)` for the bus to name. D-039's whole inversion hangs on that row existing. This step creates it.

**THE CHANGE (D-040).** The daemon's BUS path stops using the mirror seam, so the `else` branch runs `Teleclient::ingest()` → `UpdateIngestor` → writes the row and returns the key. **The provider binding at `:362` STAYS** — it still serves backfill and RPC-response paths (`MirrorIngesterFactory.php:217-300`). Retire it from the BUS PATH ONLY.

**HARD CONSTRAINT — this is the part that must not go wrong.** `$mirrorIngester` must still be reachable for draining entries already on the stream from a pre-migration producer. Gate it on the entry's version discriminator so it is **unreachable for a v2 entry**. Leaving it unconditional is the single easiest way to double-write the mirror, because both writers converge on the same tables. Today `StreamSchema` has no version field — so **add the smallest possible version marker now** (a `v` field on the encoded entry, defaulting such that existing v1 entries are identifiable as v1), and gate the mirror branch on it. Do NOT change the entry shape beyond that in this step — steps 2/3/4 own the full migration and they ship together.

**THE TEST THAT MUST INVERT.** `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` currently asserts the OPPOSITE for the daemon path. Its negative control (`Teleframe::ingest()` reaching `writeUpdate()`) becomes the **asserted production path**; the two zero-assertions stay as the backfill assertions. Read the file fully before editing — do not delete an assertion, and do not weaken one.

**ALSO ADD:** a test that a daemon-published seq-less `update*` produces exactly ONE `tf_updates` row. That is the property every later step depends on.

**HARD RULES**
- `markTestSkipped` is BANNED. No assertion weakened. No test deleted to pass.
- Zero regex in `src/Teleframe/**` and `src/Core/**` — `preg_*` is a phpstan error there.
- Every command needs `timeout -k 5 <secs>`. Your bash tool has its OWN 120s default — keep runs inside it; the DB-backed tests cost ~8-25s each because of the 112-migration dial. `tests/Ingest` is a SLOW directory: run single files, never the directory.
- NEVER run the full suite. `vendor/bin/phpunit --no-coverage <one file>` only.
- Run `php -l` on every file you touch and `vendor/bin/pint --test` on them.

**RETURN:** (1) the diff you made, summarised by file:line; (2) the version-discriminator design in one paragraph and why the mirror branch is now unreachable for a v2 entry; (3) proof the inverted test now passes AND that it was genuinely red before your change — paste the before and after; (4) the new one-row test with its output; (5) the exact blast radius: which tests you ran and their results, stated honestly including anything you did not run; (6) anything you found that contradicts D-040 — say it plainly, that is more valuable than a clean report.

I'll start by reading the decisions and plan, then the files I own.

Now I have the full picture. Writing the tests first so I can prove them red before touching `src/`.

Now the docblock inversion:

Now running both tests against **unmodified** `src/` to prove they are genuinely red:

Test 1 is red for exactly the right reason. Test 2's two-pass split was my wrong assumption — one `consumeOnce()` reads all three batches. Fixing the harness, not the assertion:

Red for the right reason: the v2 entry reached the seam too. Now the source change — `IngestConsumer` first:

Now the two `DaemonCommand` sites:

Now the after-run. `DaemonCommand` wiring first:

The one-row test failed for a real reason: I reused the gate test's consumer, which *binds* a mirror seam — not the daemon's shape. Fixing the harness:

Verifying those RED-by-design failures were red *before* my change too, by stashing only the two `src/` files:

phpstan is right — the field map is `array<string,string>`, so my int branch is dead. Simplifying:

## 1. The diff, by file

**`src/Laravel/Console/DaemonCommand.php`** (2 sites, both in the bus path)
- `:301` deleted — `$mirror = app()->bound(self::MIRROR_INGESTER_KEY) ? … : null`
- `:326` `mirrorIngester: null` replaces the positional `$mirror` in `buildBusDrain()`
- `:982` same deletion in `runIngestLoop()`; `:1008` same `mirrorIngester: null`
- Docblocks on both methods now record D-040 and why the binding stays.

**`src/Teleframe/Bus/IngestConsumer.php`**
- `:90` `ENTRY_V1 = 1`, `:96` `ENTRY_V2 = 2` — the discriminator's two named constants
- `:535` the gate: `if ($this->mirrorIngester !== null && self::entryVersion($fields) < self::ENTRY_V2)`
- `:643` `entryVersion()` — reads the entry's `v` field; absent or unrecognisable ⇒ `ENTRY_V1`

**`tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php`** — header docblock inverted (`"WHY THE DIRECT PATH IS NO LONGER EXCLUDED — D-040"`); **no existing assertion deleted, reworded or weakened**; two tests added at `:338` and `:418`; one helper `daemonBusConsumer()` at `:475`.

**`tests/Bus/BusProductionDrainTest.php`** — one test added at `:577`, asserting on the **real `buildBusDrain()`**, plus a note on why that file's other tests still use a seam.

Nothing else touched. The working tree also carries four other lanes' uncommitted changes (`StoreBackupServiceProvider`, `NoShowWatchdog`, `config/store-backup.php`, `TeleframeServiceProvider`, `prove-host-install.php`, `tests/Config/*`) — mine is exactly the four files above, 354 insertions / 12 deletions.

## 2. The version discriminator, and why the mirror branch is unreachable for a v2 entry

The discriminator is a **`v` field on the raw Redis stream entry field map**, read by `IngestConsumer::entryVersion($fields)`. A v1 entry is `{account_id, update, ts}` and carries no `v` at all, so **absence is v1** — which is exactly what makes the entries a pre-migration producer already published drainable rather than dead, and it is why the reader needs no exception path for them. Anything that is not a decimal integer is read as v1 as well, so an entry this consumer cannot *positively* identify as post-migration is never handed to a v1-only writer; the recoverable direction is the one that commits a row. The gate is then `< ENTRY_V2`, so a v2 entry takes the `else` branch: `Teleclient::ingest()` → `UpdateIngestor`, and the seam is never invoked for it. The mirror branch is not *deleted* — for a bound seam it still drains v1 entries exactly as before, which is the pre-migration drain window — it is simply **unreachable from a v2 entry**, and both writers converge on the same tables, so this is the difference between a drain and a silent double-write.

**Where I deliberately did not put it.** `StreamEntryCarriesCommittedKeyTest:101-102` (already committed, red) asserts `$fields['v'] === '2'` on the **stream field map**, not inside the encoded JSON. I implemented the form the repo has already decided rather than creating a second location for one discriminator. I also did **not** emit `v` from `StreamSchema::encode()`: nothing publishes v2 until step 3, so writing `v:1` today changes the byte shape of every entry for zero functional gain and puts the 16 pinned shape assertions at risk. If the operator wants `v` on the wire in step 0, it is one field in `RedisStreamSink::handle()` (step 3's file) — not in `StreamSchema`.

## 3. The inverted test: genuinely red before, green after

**`BusProductionDrainTest::test_the_daemons_bus_drain_carries_no_mirror_ingester`** — before (`src/` stashed is not even needed; this is the unmodified tree):

```
1) …::test_the_daemons_bus_drain_carries_no_mirror_ingester
D-040: the daemon bus path must run Teleclient::ingest() -> UpdateIngestor, …
Failed asserting that Closure Object #13324 ( 0 => Closure Object #13324, ) is null.
tests/Bus/BusProductionDrainTest.php:594
FAILURES! Tests: 1, Assertions: 3, Failures: 1.
```

after:

```
.                                                                   1 / 1 (100%)
OK (1 test, 3 assertions)
```

The failure is the defect itself: the built drain carried the bound mirror `Closure`.

**`…MirrorAndBackfillAvoidTheUpdateKeyspaceTest::test_a_daemon_published_seq_less_update_writes_exactly_one_update_row`** — before:

```
D-040: the daemon bus path is the UpdateIngestor path, so it commits exactly one tf_updates row
Failed asserting that 0 is identical to 1.
Tests: 2, Assertions: 7, Failures: 2.
```

**`::test_the_mirror_seam_drains_a_v1_entry_and_is_refused_a_v2_one`** — before:

```
EXACTLY ONE entry reached the mirror seam: … Two here is the ungated double-write…
Failed asserting that 2 is identical to 1.
```

after, both:

```
.. 2 / 2 (100%)
OK (2 tests, 14 assertions)
```

The whole inverted file is green with every original assertion intact (run in two halves, 4 + 4 tests, both `OK`).

## 4. The new one-row test

`tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:338` — real `RedisStreamSink` publishes, real DB, consumer built with the exact argument list `buildBusDrain()` now passes:

```
..                                                                  2 / 2 (100%)
Time: 00:28.082, Memory: 73.00 MB
OK (2 tests, 14 assertions)
```

It asserts the count is **1**, not "≥1": publishing commits0 (precondition), one drain commits 1 row carrying `[8001]` in `tf_updates_pts`, nothing is left pending, and a second drain commits 0 more. A `mirror` counter in this test would have read0 vacuously — the seam is not bound — so the double-write evidence lives in the gate test at `:418`, where both entries flow through **one** consumer with **one** seam and the complementary counters (`mirror == 1`, rows `== 1`) cannot both be satisfied by an ungated branch.

## 5. Blast radius — exactly what I ran

| Command | Result |
|---|---|
| `php -l` × 4 files | clean |
| `pint --test` × 4 files | `passed` |
| `phpstan --level=5 src/Teleframe/Bus` | No errors (after fixing 2 it caught) |
| `phpstan --level=5 src/Laravel/Console` | No errors |
| `php bin/standalone-smoke.php` | exit 0 |
| `php bin/scan-credentials.php` | PASS |
| `phpunit tests/Bus/BusProductionDrainTest.php` | OK 11 tests |
| `phpunit tests/Bus/IngestConsumerTest.php` | OK 12 tests (114s — near the bash cap) |
| `phpunit tests/Bus/{ArrayRedis,LaravelRedisAdapter,LaravelRedisAdapterStreamVerbs,RedisStreamSink,RouteTableSnapshotCost,IngestConsumerFleetSafety}Test.php` | OK 62 tests, 6 pre-existing skips |
| `phpunit tests/Bus/{StreamSchema,RouteTable,UpdateDedup,Psubscribe}Test.php` | OK 30 tests |
| `phpunit tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php` (×2 halves) | OK 4 + 4 + 2 = 10 tests |
| `phpunit tests/Ingest/MirrorIngesterSeamTest.php` | OK 8 tests |
| `tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php` | RED (pre-existing, verified identical with `src/` stashed) |
| `tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php` | RED ×4 — stashed and unstashed runs byte-identical |
| `tests/Bus/PublishFailureLeavesTheCommittedRowIntactTest.php` | RED (pre-existing, step 2's job) |
| `tests/Bus/StreamEntryCarriesCommittedKeyTest.php` | RED ×5, baseline only |

**Not run, honestly:** the full suite (forbidden, and CI's job); `tests/Ingest` as a directory; `tests/Console/IngestCommandTest.php`; `tests/App/AppReachabilityIntakeTest.php`; `tests/Control/Daemon*`; `tests/Ingest/MirrorIngesterFactoryRoutingCacheTest.php`, `MirrorBusLedgerSurvivesRollbackTest.php`, `SeqLessFrameKeyedUpdateTest.php`, `LiveUpdatesLandWithoutFkLossTest.php`, `MessageChildSetParityTest.php` (all construct `IngestConsumer`, none bind a mirror, so my gate cannot alter their path — reasoned, not measured). No test is skipped or deleted by me; the 6 skips above pre-date this change and none is in a file I touched.

## 6. Things that contradict D-040 or the brief

1. **A direct, unreconcilable conflict with an already-committed test.** `StreamEntryCarriesCommittedKeyTest:177` (`test_a_v1_shaped_entry_is_refused_loudly_by_a_v2_decode`) demands that a v1-shaped entry be **refused** by decode, while the hard constraint here demands v1 entries stay drainable. Both cannot hold. Mine holds for step 0 and that test stays red; step 3 must close the v1 drain window. The window is real and short — steps 2+3+4+6 ship as one release — but the sequencing depends on this.
2. **D-040's falsifier is unmeasured and cannot be measured by me.** "A live account showing fact rows the mirror produced that `UpdateIngestor` does not" is a live measurement; I did not touch anything live. Step 0 lands with its own stated falsifier unchecked. Independently: retiring the seam from the bus path means the mirror's *fact* rows (`tf_messages` etc.) stop being written by the bus path, and only the bus path wrote them. `UpdateIngestor` writes a different tree. Whether any host loses a fact row is exactly what that live check decides, and `tests/Ingest/MirrorIngesterSeamTest` cannot answer it because the seam still works.
3. **The gate has no production caller today.** With both `DaemonCommand` sites passing `null`, `entryVersion()` only bites a host that binds the seam itself — supported, and documented at `TeleframeServiceProvider:362` ("Hosts override by rebinding `teleclient.ingest.mirror-ingester`"). So the gate is proven by test, not by traffic. That is a deliberate trade, not an oversight, but it is the "green and vacuous" shape the plan warns about and it should be named as such.
4. **`teleframe:ingest` was already inverted, and nothing in the repo said so.** `IngestCommand:36` container-resolves `IngestConsumer` and there is **no explicit binding anywhere** in `src/`, so the `?callable $mirrorIngester = null` default always won — that path was on `UpdateIngestor` already. All three bus paths are now enumerated and correct: `buildBusDrain()`, `runIngestLoop()` (both fixed here), and `teleframe:ingest` (already correct). D-040's inventory of two call sites was incomplete, though harmlessly so.
5. **phpstan rejected my first version of the gate** — `$fields` is `array<string, string>` per the docblock, so an `is_int()` arm is dead code. I simplified to a single `ctype_digit()` check rather than adding a phpstan suppression.
