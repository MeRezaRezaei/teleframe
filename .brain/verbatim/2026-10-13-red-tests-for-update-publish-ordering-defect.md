S1 lane A — WRITE THE RED ORDERING TESTS. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

Your exclusive scope: NEW test file(s) under `tests/Bus/`. Do NOT modify any file under `src/`. Do NOT modify existing test files — you are ADDING the tests that prove the defect, not fixing it.

THE DEFECT you are writing tests for, measured and proven:
`UpdatePollerService::processUpdate()` (`src/Laravel/Services/UpdatePollerService.php:723`) hands the raw update straight to `RedisStreamSink::handle()` (`src/Teleframe/Bus/RedisStreamSink.php:39-54`), which `xadd`s to `tg:stream:updates` and returns. **No database is touched on that path.** The commit happens later, in `IngestConsumer::handleEntry` (`:549`) → `UpdateIngestor`. So the update is PUBLISHED BEFORE THE ROW EXISTS — a crash in between loses the update with no trace in Postgres.

The operator's requirement (`.brain/verbatim/2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md:23-28`): "the update from telegram is the incoming data that first comes to database and then its number of update plus other things gets passes to other places for doing the work".

**Read `.brain/plans/2026-10-13-v2-end-to-end.md` S1 first**, then `docs/decisions.md` D-039 (the id is the composite key `(account_id, seq, position)`; `tf_updates` has no surrogate PK).

THE TESTS TO WRITE — each must FAIL against current code, and you must show the failure:

1. **THE ORDERING TEST.** Drive one update through the producer path (mirror whatever
   `tests/Bus/RedisStreamSinkTest.php` and `tests/Bus/IngestConsumerTest.php` already do — read them
   first for the house style and the fake-Redis double). Assert: when the stream entry exists, the
   `tf_updates` row it names ALSO already exists. Today this is false by construction.

2. **THE ID CARRIED TEST.** Assert the published entry carries the committed row's `(account_id,
   seq, position)` and does NOT inline the payload. Assert the key is a 3-tuple, that `StreamSchema`
   round-trips it, and that a decoded entry with the OLD shape is **refused loudly** (the version
   discriminator from the plan's S1) rather than silently mis-parsed. **A half-migrated fleet must
   fail, not drop updates.**

3. **THE CRASH TEST (the real one).** Kill the process between the row write and the stream publish
   — simulate by throwing from the publish seam after commit — and assert that **nothing was
   published to the stream** and the committed row is still there. This is the test that would have
   caught the original defect.

4. **THE PASS-THROUGH WRITERS TEST.** `IngestConsumer.php:407` (DL replay), `:496` (routed forward)
   and `:658` (DL publish) do raw `xadd(..., $fields, ...)` and never call `StreamSchema::encode()`.
   Assert that after the migration **none of the three can emit an entry of the old shape**, and
   that a routed/DL entry is decodable by the new `StreamSchema`.

HARD RULES:
- **One test class per file.** If you add more than one class, they are separate files. Name them for
  what they assert.
- `markTestSkipped` is **BANNED**. No assertion may be weakened. These are RED tests on purpose —
  **they are expected to fail now**, and that failure is the deliverable.
- Every command needs `timeout -k 5 <secs>`. `tests/Bus` is fast enough to iterate on.
- Do NOT run the full suite, and do NOT touch `src/`, `tests/Core`, `tests/Ingest`, or the
  `.github/`/`.gitlab-ci.yml` files. A sibling lane owns the producer-path refactor design.
- Do NOT commit.

Return: for each of the 4 tests — its name, the EXACT current failure output (proving it is red for
the right reason), and one line on what it will require from the producer-path refactor. If any test
cannot be made red without touching `src/`, say so and explain why rather than weakening it.

I'll start by reading the plan, decisions, and existing test style.

Now writing the tests. First the shared publish probe (not a test file):

Now test 1 — the ordering test:

Now test 3 — the crash test:

Now test 4 — the pass-through writers:

Now let's see them fail. Starting with the fast one (test 2):

Now test 3, the crash test:

Two of test 4's methods failed for the wrong reason — an off-by-one in my own helper. Fixing:

All four tests are red, each for its own defect. Files added (nothing under `src/`, nothing existing modified, nothing committed):

| file | what |
|---|---|
| `tests/Bus/StreamPublishProbe.php` | support double (no `Test.php` suffix → not collected); wraps `ArrayRedis`, records every `xadd()`, runs an observer *inside* the publish, can fail the publish |
| `tests/Bus/CommitPrecedesStreamPublishTest.php` | **Test 1** — ordering |
| `tests/Bus/StreamEntryCarriesUpdateIdTest.php` | **Test 2** — id carried + version discriminator |
| `tests/Bus/CrashBetweenCommitAndPublishTest.php` | **Test 3** — crash |
| `tests/Bus/BusPassThroughWriterShapeTest.php` | **Test 4** — the three pass-through writers |

---

## Test 1 — `CommitPrecedesStreamPublishTest`

**`test_the_row_is_committed_before_the_entry_is_published_and_the_entry_names_it`**

```
the update reached tg:stream:updates while NO tf_updates row existed for account 7. The bus entry is published
UPSTREAM of the commit, so a crash between the two loses the update with no trace in the database — the exact
inversion of "the update first comes to database and then its update number gets passed to other places".
Failed asserting that false is true.
/home/me/Documents/projects/teleframe/tests/Bus/CommitPrecedesStreamPublishTest.php:100
```

**`test_the_row_that_must_exist_is_this_update_s_own_row_and_not_another_account_s`**

```
exactly one committed row for account 7 existed at publish time — the row this update created, and not an
unrelated account's or a pre-existing row
Failed asserting that 0 is identical to 1.
tests/Bus/CommitPrecedesStreamPublishTest.php:173
```

The row-existence check is taken **inside** `xadd()` via `StreamPublishProbe::$onPublish`. A post-hoc check would pass on today's code, because today's *later consumer* eventually creates the row — "exists at the end" is not the invariant; "existed when published" is.

**Requires of the refactor:** the commit must happen on the producer path (`UpdatePollerService`/`RedisStreamSink`) *before* the `xadd`, and the entry must name that row's `(account_id, seq, position)`.

---

## Test 2 — `StreamEntryCarriesUpdateIdTest`

```
1) …::test_the_schema_round_trips_the_committed_composite_key_and_carries_no_payload
the encoded entry kept the committed seq
Failed asserting that an array has the key 'seq'.
tests/Bus/StreamEntryCarriesUpdateIdTest.php:70

2) …::test_a_legacy_payload_shape_is_refused_loudly_rather_than_mis_parsed
StreamSchema::decode() ACCEPTED a legacy {account_id, update, ts} payload and returned {"account_id":7,"update":
{"_":"updateNewMessage","message":{"_":"message","id":30}},"ts":1758000000}. A half-migrated fleet must FAIL: a
stale producer's entry has to be refused, not silently mis-parsed into an id-less entry whose update exists
nowhere.
tests/Bus/StreamEntryCarriesUpdateIdTest.php:127

3) …::test_a_refused_legacy_entry_hands_the_caller_no_usable_update
the legacy entry was refused
Failed asserting that null is not null.
tests/Bus/StreamEntryCarriesUpdateIdTest.php:159
```

Also surfaced: `1 test triggered 1 PHP warning — src/Teleframe/Bus/StreamSchema.php:52 Undefined array key "update"` — today's `encode()` reaching for the payload key on a new-shape entry.

The three id column names are D-039's, not an invention here; the discriminator's *field name* is not guessed anywhere — the test asserts the operative property (`decode()` refuses) plus that the refusal is diagnosable and never echoes the payload.

**Requires of the refactor:** `StreamSchema::encode()/decode()` must carry `(account_id, seq, position)` as ints, drop `update`, and reject the legacy shape with an `InvalidArgumentException` whose message names the version.

---

## Test 3 — `CrashBetweenCommitAndPublishTest`

```
the tf_updates row for this update is GONE after the crash. The database is supposed to be the system of record,
so a dead publish must cost at most a re-publish — but on the current path the commit does not exist yet at all:
the row is created later, by the very consumer that would have read the id off the entry, and the update is lost
with no trace anywhere. The row must be committed BEFORE the publish, so the crash window loses a notification,
not data.
Failed asserting that false is true.
tests/Bus/CrashBetweenCommitAndPublishTest.php:97
```

The two preceding assertions passed (3 assertions, then the failure): the publish **was** attempted, and nothing reached the stream. Deliberately **not** asserted: whether the throw propagates — `UpdateSinkInterface` forbids throwing to signal a soft refusal, so that is the refactor's policy and the invariant does not depend on it.

**Requires of the refactor:** commit-before-publish. Nothing else — this test needs no new API at all.

---

## Test 4 — `BusPassThroughWriterShapeTest`

All three red with the same statement, each naming its own writer site:

```
1) …::test_the_dead_letter_replay_cannot_republish_an_entry_of_the_old_shape
DL replay (IngestConsumer:407): the entry is of the OLD shape — it still inlines the entire decoded update
instead of naming the committed (account_id, seq, position) row. This writer does a raw xadd(..., $fields, ...)
pass-through, so it republishes whatever shape it was handed; a migration of RedisStreamSink alone cannot
reach it.                                                   tests/Bus/BusPassThroughWriterShapeTest.php:229

2) …::test_the_routed_forward_cannot_publish_an_entry_of_the_old_shape
routed forward (IngestConsumer:496): … (identical)                                                  …:229

3) …::test_the_dead_letter_publish_cannot_emit_an_entry_of_the_old_shape
DL publish (IngestConsumer:658): … (identical)                                                      …:229
```

Every writer is driven from the **real producer path** first and the entry read out of the probe's `published` log, so the assertion targets what that writer emitted and cannot be satisfied by the producer's own entry. Each test asserts these writers don't *mint* old shape — a poison entry that *arrives* in old shape from a stale producer is preserved on the DL verbatim on purpose, and its loud refusal is Test 2's job.

**Requires of the refactor:** all four writers (`RedisStreamSink:43`, `IngestConsumer:407/496/658`) must go through one encoder. `StreamSchemaTest:30`'s byte-prefix assertion (`{"account_id":42,"update":`) and the 16 assertions across 7 files the plan lists will move with it.

---

Three things to flag:

1. **A concurrent lane wrote `tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php`** (381 lines, mtime 20:04:12 — seconds before my `git status`). It overlaps Test 1's territory. Not mine, untouched, and it should be reconciled by whichever lane owns it; I have not read or run it.
2. **Cost:** 5 boots of the shipped migration dial added to the Bus suite (~28 s each,1:58 for Test 4's three methods). Unavoidable — the claim is about a *committed row*, so no fake substitutes. D-035 rejects paying that to re-prove a fixed defect; this pins an open one. Test 2 boots no database.
3. **Verified green alongside:** `StreamSchemaTest`, `RedisStreamSinkTest`, `ArrayRedisTest`, `RouteTableTest`, `TestSuiteRegistrationTest` (38 tests, 106 assertions). `php -l` clean on all five files. phpstan covers `src` only, which I did not touch.
