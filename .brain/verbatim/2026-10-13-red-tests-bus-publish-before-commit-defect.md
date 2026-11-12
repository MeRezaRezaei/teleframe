S1 lane A2 — WRITE THE RED TESTS. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, git worktree shared with other agents.

**TOOLING NOTE — read first, a previous lane died on this.** Your bash tool has its OWN timeout that defaults to 120s. If you write `timeout -k 5 300 vendor/bin/phpunit …`, the TOOL kills it at 120s and you will think the suite is slow. Put the duration INSIDE the tool budget: `timeout -k 5 90 vendor/bin/phpunit --no-coverage tests/Bus/YourTest.php` and pass a larger tool timeout only for runs you expect to exceed 120s. `tests/Bus` is fast — target 60-90s. If something looks slow, it is probably mis-configured, not slow.

**YOUR EXCLUSIVE SCOPE:** NEW test file(s) under `tests/Bus/`. Do NOT modify anything under `src/`. Do NOT modify existing test files. You are ADDING tests that prove a defect. Do NOT commit.

**READ FIRST:** `.brain/plans/2026-10-13-v2-end-to-end.md` section S1 (including the migration-order table and the ordering-proof note), then `docs/decisions.md` D-039 through D-044. Also read `tests/Bus/RedisStreamSinkTest.php` and `tests/Bus/IngestConsumerTest.php` for house style and the fake-Redis double, and `tests/Support/ArrayRedis.php`.

**THE DEFECT:**
`UpdatePollerService::processUpdate()` (`src/Laravel/Services/UpdatePollerService.php:723`) hands the raw update straight to `RedisStreamSink::handle()` (`src/Teleframe/Bus/RedisStreamSink.php:39-54`), which `xadd`s to `tg:stream:updates` and returns. **No database is touched on that path.** The commit happens later, in `IngestConsumer::handleEntry` (`:549`). So an update is PUBLISHED BEFORE ITS ROW EXISTS — a crash in between loses it with no trace.

**FOUR TESTS. Each must FAIL against current code, and you must show the exact failure output proving it is red for the RIGHT reason.**

1. **The ordering test.** Drive one update through the producer path. Assert that when the stream entry exists, the `tf_updates` row it names also already exists. Today this is false by construction.
   *The seam:* `RedisConnectionContract::xadd()` (`src/Teleframe/Bus/RedisConnectionContract.php:28`), reached in production via `DaemonCommand::busAdapter()` (`:503-509`) and in tests via `tests/Support/ArrayRedis.php:48`. It is injected, so you can decorate it.
   *HOW TO PROVE IT:* in the `xadd()` decorator, before recording the entry, open a **SECOND INDEPENDENT DB connection** and assert `SELECT 1 FROM tf_updates WHERE account_id=? AND seq=? AND position=?` returns the row. A separate connection is what proves COMMIT rather than a mere write.
   *** THE ONE WAY THIS TEST LIES ***  `tests/Ingest/IngestTestCase.php:17-24` uses `sqlite :memory:`, where a second connection is a **DIFFERENT DATABASE**. On `:memory:` your assertion sees an empty database, passes, and proves nothing. **Your test MUST use a file-backed SQLite database (or `TELEFRAME_PG`/`TELEFRAME_MYSQL` if the harness allows).** State in the test's docblock which backing store it uses and why `:memory:` is insufficient. This is the single most important thing you are doing.

2. **The id-carried test.** Assert the published entry carries the committed `(account_id, seq, position)` and does NOT inline the payload. Assert `StreamSchema` round-trips the 3-tuple. Assert a **v1-shaped entry (`{"account_id":…,"update":…,"ts":…}`) is REFUSED LOUDLY** by a v2 `decode()` rather than silently mis-parsed — a half-migrated fleet must FAIL, not drop updates.

3. **The crash test.** Throw from the publish seam AFTER the row commits. Assert: **the committed row is still there** AND **nothing was published to the stream**. This is the test that would have caught the original defect. (Note the inverse is the sharpest statement: today a Redis outage loses the update outright, because `xadd` is the only thing that happens.)

4. **The pass-through writers test.** `IngestConsumer.php:407` (DL replay), `:496` (routed forward), `:658` (DL publish) all do raw `xadd(…, $fields, …)` and **never call `StreamSchema::encode()`**. Assert that under the v2 shape none of the three can emit an old-shape entry, and that a routed/DL entry is decodable by the new `StreamSchema`. Per D-043 a DL entry carries the composite key in `reason` and does NOT retain the payload — assert the key is recoverable from a DL row.

**HARD RULES**
- One test class per file. Name each file for what it asserts.
- `markTestSkipped` is **BANNED**. No assertion may be weakened to pass. These are RED on purpose — **the failure is the deliverable.**
- Never run the full suite. Never touch `src/`, `tests/Core`, `tests/Ingest`, `.github/`, `.gitlab-ci.yml`.
- If a new `tests/` subdirectory were needed it must be registered in `phpunit.xml.dist` — prefer adding files to the existing `tests/Bus/`.

**RETURN:** for each of the 4 tests — file path, test name, the EXACT current failure output (proving red for the right reason), and one line on what it requires from the producer-path refactor. If a test cannot be made red without touching `src/`, say so and explain rather than weakening it.

I'll start by reading the required context.

Now I have the full picture. Writing the four test files.

Now let me verify the controls pass before the invariant fires.

Controls passed (assertions 1–4), invariant fired on assertion 5. Now test 2.

All four red for the right reasons. Now test 3 — the crash test.

Test 3 red for the right reason. Now test 4 — the pass-through writers.

Let me remove the now-unused helper and do a final verification.

All four tests written, all red for the right reason, nothing committed, `src/` and the other gated trees untouched.

## 1. The ordering test

**File:** `tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php`
**Test:** `test_the_producer_path_publishes_only_after_the_row_is_committed`

**Backing store:** file-backed SQLite at `sys_get_temp_dir()/*.sqlite`, declared in the class docblock with the reason `:memory:` is insufficient. The `xadd` decorator opens its **own `PDO`** handle to the same file inside the append, before the entry is recorded.

```
RED: the update was published to tg:stream:updates while ZERO tf_updates rows were
committed and visible from a second, independent connection. The producer must ingest
and COMMIT first (D-039/D-040), and only then publish the committed key.
Failed asserting that two arrays are not identical.
tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php:162
Tests: 1, Assertions: 5, Failures: 1.
```

Assertions 1–4 are **two controls that pass**: the probe sees a row the app connection committed (same file, not a different database), and the probe does *not* see a row inside an open transaction (commit, not mere write). Only assertion 5 fires.

**Requires:** ingest moved into the producer path with the commit happening there, before the `xadd`.

## 2. The id-carried test

**File:** `tests/Bus/StreamEntryCarriesCommittedKeyTest.php` — 4 tests, all red.

| Test | Failure |
|---|---|
| `test_the_published_entry_carries_the_committed_key_and_not_the_payload` | `the entry must carry the committed seq` — `Failed asserting that an array has the key 'seq'` (:66) |
| `test_stream_schema_round_trips_the_three_part_key` | `encode() still emits the v1 payload key` — `Failed asserting that '{"account_id":42,"update":[],"ts":1700000030}' does not contain ""update""` (:111) |
| `test_a_non_storing_constructor_still_publishes_its_constructor_with_sentinels` | `routing would break without it` — `Failed asserting that null is identical to 'updates.state'` (:151) |
| `test_a_v1_shaped_entry_is_refused_loudly_by_a_v2_decode` | `RED: a v1-shaped entry decoded without complaint…` — `Failed asserting that false is true` (:182) |

`encode()` on a v2 array emits `"update":[]` — direct evidence the v1 carrier key is hardcoded in `StreamSchema.php:52`. `seq` is asserted as a **negative** int (D-041 hashed frame, not a Telegram sequence).

**Requires:** `StreamSchema::encode/decode` moved to `{v, account_id, seq, position, constructor, ts}`, and `decode()` refusing a non-v2 entry with a message naming the version.

## 3. The crash test

**File:** `tests/Bus/PublishFailureLeavesTheCommittedRowIntactTest.php`
**Test:** `test_a_publish_failure_keeps_the_committed_row_and_publishes_nothing`

```
RED: the publish outage took the update with it. Today xadd is the ONLY thing the
producer path does, so a Redis outage at that moment loses the update outright —
there is no committed row to recover from and no trace of the loss.
Failed asserting that two arrays are not identical.
tests/Bus/PublishFailureLeavesTheCommittedRowIntactTest.php:138
Tests: 1, Assertions: 4, Failures: 1.
```

Assertions 1–3 pass first: the outage is **visible** (not swallowed), and **nothing was published**. Assertion 4 — reading `tf_updates` through a fresh `PDO` *after* `DB::purge('ingest')`, so it is durability rather than connection-local visibility — finds nothing.

**Requires:** commit before publish. Read back durably.

## 4. The pass-through writers

**File:** `tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php` — 4 tests, all red. Each writer is driven with a v1 input and its **output** asserted v2, so a shape-agnostic writer cannot pass.

| Test | Failure |
|---|---|
| `test_the_routed_forward_writer_cannot_emit_an_old_shape_entry` | `:496 … emitted a v1-shaped entry carrying the payload` (:239) |
| `test_the_dead_letter_publish_names_the_committed_key_and_retains_no_payload` | `the dead-letter entry retained the payload (:658 copies $fields verbatim). D-043…` (:119) |
| `test_the_dead_letter_replay_cannot_republish_an_old_shape_entry` | `:407 … emitted a v1-shaped entry carrying the payload` (:239) |
| `test_a_v1_shaped_entry_is_undecodable_by_the_v2_codec_on_every_bus_stream` | `RED: the v2 codec accepts a v1-shaped entry…` (:197) |

The last also asserts the v2 codec accepts the v2 shape, so the refusal can't be satisfied by refusing everything. The DL test additionally asserts the composite key is recoverable from `reason` (D-043).

**Requires:** `:407`, `:496`, `:658` re-specified to call `StreamSchema::encode()`; DL carries the key in `reason` and drops the payload.

## Notes

- **`markTestSkipped` not used anywhere**; no assertion weakened. Nothing committed.
- One PHP **warning** surfaces alongside test 2's failure: `Undefined array key "update"` at `src/Teleframe/Bus/StreamSchema.php:52` — that *is* the defect (v1 codec reading a v2 array), and it goes away when the codec migrates.
- The two DB-backed tests cost ~8–25s each (the full 112-migration dial per test method); the other two are sub-second. Combined all four run in well under the 110s budget.
- **One thing I could not make red without touching `src/`:** the inverse case — "make `ingest()` throw and assert `xadd()` was never called, counter is 0". There is no ingest on the producer path to fail; the only way to simulate it today is to substitute a throwing `UpdateSinkInterface`, which asserts that my own stub throws rather than that production code does. I left it out rather than ship a test that would be green for the wrong reason. It should be added **after** the producer gains its ingest seam, where it becomes meaningful.
