S1 lane C — RECONCILE TWO DUPLICATE SETS OF RED TESTS. Repo: /home/me/Documents/projects/teleframe. PHP 8.3.

Two lanes independently wrote tests for the same four obligations. Nine files now sit untracked in `tests/Bus/`. Nine files for four obligations is the duplication D-010 exists to prevent — a hand-fixed instance proves the sweep was incomplete. Reconcile to ONE set.

**THE TWO SETS**

Set A (lane `b4b9fb20`), four files plus a support double that only Set A uses:
- `tests/Bus/StreamPublishProbe.php` (183 lines) — wraps `ArrayRedis`, records every `xadd()`, runs an observer inside the publish, can fail the publish
- `tests/Bus/CommitPrecedesStreamPublishTest.php` (204)
- `tests/Bus/StreamEntryCarriesUpdateIdTest.php` (207)
- `tests/Bus/CrashBetweenCommitAndPublishTest.php` (124)
- `tests/Bus/BusPassThroughWriterShapeTest.php` (284)

Set B (lane `6f3bb3be`), self-contained, four files:
- `tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php` (370)
- `tests/Bus/StreamEntryCarriesCommittedKeyTest.php` (196)
- `tests/Bus/PublishFailureLeavesTheCommittedRowIntactTest.php` (300)
- `tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php` (261)

**VERIFIED: only Set A files reference `StreamPublishProbe`** — `grep -ln StreamPublishProbe tests/Bus/*.php` returns exactly those five. Set B is self-contained, so dropping Set A's four tests drops the probe with them and breaks nothing.

**THE ALREADY-MADE CALL: Set B is the survivor.** Its own report gives three concrete reasons you should preserve while you reconcile, and they are the reason it beats Set A:
1. Its ordering test has **two controls that PASS** — the probe sees a row the app connection committed (proving same-file, not a different database), and the probe does **not** see a row inside an open transaction (proving commit, not mere write). Only the real assertion fires.
2. Its crash test reads `tf_updates` through a **fresh `PDO` after `DB::purge('ingest')`**, so it proves durability rather than connection-local visibility.
3. Its v1-refusal test **also asserts the v2 codec accepts the v2 shape**, so the refusal cannot be satisfied by refusing everything.

**WHAT TO PORT FROM SET A BEFORE DELETING IT — two assertions Set B does not have:**
- **The refusal message must never echo the payload.** Set A asserts a refused legacy entry hands the caller no usable update and that the diagnostic never echoes the payload bytes. Set B does not assert the second half. That property matters: the whole point of removing the payload from the wire is that it stops travelling, and a diagnostic that prints it undoes that.
- **The pass-through writers must be driven from the real producer path and their OUTPUT read back**, so the assertion targets what that writer emitted and cannot be satisfied by the producer's own entry. Set B asserts output shape from a v1 input, which is weaker on this point. Port Set A's approach for the three writer sites (`IngestConsumer.php:407` DL replay, `:496` routed forward, `:658` DL publish) — or state plainly why Set B's input-driven form is sufficient and do not port it.

**ALSO WORTH PRESERVING AS A COMMENT, NOT AS CODE:** both lanes independently observed the same PHP warning, `Undefined array key "update"` at `src/Teleframe/Bus/StreamSchema.php:52`. That is the v1 codec reading a v2 array — the defect itself. Record it where a future reader of the failing test will see it, so the warning is not mistaken for test noise.

**ALSO: Set B honestly reported one test it could NOT write** and left out rather than shipping a test green for the wrong reason — the inverse case, "make `ingest()` throw and assert `xadd()` was never called, counter is 0". Its reasoning: there is no ingest on the producer path to fail, so the only simulation substitutes a throwing `UpdateSinkInterface`, which asserts the stub throws rather than that production code does. **Keep that omission, and make sure it is recorded as owed** rather than lost. It becomes writable once the producer gains its ingest seam (plan S1 step 2). Put it in a comment on the relevant test, not in a doc nobody reads.

**HARD RULES**
- Do NOT modify anything under `src/`. Do NOT modify existing (tracked) test files. Do NOT commit.
- `markTestSkipped` is BANNED. No assertion may be weakened. **The surviving set must still be RED** — the failure is the deliverable, not something to fix.
- `timeout -k 5 <secs>` on every command. Your bash tool has its OWN 120s default: keep Bus runs at 60-90s and pass a larger tool timeout only when a run genuinely needs it. The two DB-backed tests cost ~8-25s each because of the 112-migration dial.
- One test class per file. `php -l` every surviving file. Run `vendor/bin/pint --test` on what remains.
- After the reconciliation, run the surviving four files and report that each is still red **for its own defect**.

**RETURN:** (1) which files survived and which were deleted, (2) the two ported assertions with their file:line, (3) proof each surviving test is still red with the exact failure line, (4) any assertion found in BOTH sets that is duplicated in substance and should exist once, and (5) confirmation the owed inverse test is recorded somewhere a reader will find it.

I'll start by reading both sets in full before touching anything.

Confirmed. Now reading all nine files in full.

Baseline established next — running the four Set B files as they stand, to know each one's red-for-its-own-reason before I edit.

All four red, each for its own defect — and `Warnings: 1` is the documented `StreamSchema.php:52` warning. Now the three DB-backed survivors.

Both controls pass (5 assertions green before the failure) — only the real assertion fires. Next two.

All 10 surviving tests are red for their own defects. Baseline locked. Now deleting Set A — the probe goes with its four tests, and nothing outside Set A references it.

Nine → four, no dangling references. Now **Port 1**: the refusal-never-echoes-payload property, which Set B lacked.

**Port 2**: writer-identity discipline into the pass-through writers file — the half Set A had that Set B's stream-read form does not structurally guarantee.

Expected — the import and the two helpers still need adding.

Now routing the three writer sites through the recorder and adding the per-writer identity assertions.

Now the replay site (`:407`) — the one where Set B's form was only accidentally safe.

Now the two helper methods the port depends on.

`self` in an anonymous class resolves to the anonymous class, not the test. Fixing the type.

The anonymous class can't reach a private method on the outer test. Cleaner: the recorder owns its own recording (exactly as Set A's probe did), typed `object` per Set B's own `probeRedis(): object` precedent.

Now the two comment records. First, the `StreamSchema.php:52` warning at its second site.

Now the owed inverse test — recorded where the producer seam lives.

Pint flags only four **tracked** files I never touched (pre-existing); none of the four survivors appear. Confirming that, then running the survivors.

Pint passes on all four survivors; `git status` shows no tracked file touched. Now the decisive check — each survivor must still be red **for its own defect**.

The new ported test is red for its own defect. Now the file where the recorder port must not have broken the driver.

All four still red for their own defects. But assertions stayed at 11 — my ported `nthWriteTo` assertions sit *after* the pre-existing failures, so they never executed. An unexecuted assertion proves nothing, so I must confirm the recorder actually resolves the right entry.

Same11 assertions as baseline — my ported assertions sit after a failing one and never ran. An unexecuted assertion proves nothing, so I'll temporarily neuter the shared helper's first check to confirm the recorder resolves the right writer, then restore.

Ported assertions executed and independently re-confirmed the same defect (`no version discriminator` at :464), and the `nthWriteTo` count assertion passed — proving the recorder saw exactly one write per target stream, so it resolved the right writer's entry. Restoring the probe.

Restored cleanly (476 lines, probe gone, syntax valid). Final verification of all four survivors:

Reconciled to one set. 11 tests, 11 failures, no `markTestSkipped`, nothing weakened, nothing committed.

## 1. Survivors and deletions

**Survived (Set B, 4 files, 11 tests):**
- `tests/Bus/ProducerPublishesOnlyAfterRowCommitsTest.php`
- `tests/Bus/StreamEntryCarriesCommittedKeyTest.php`
- `tests/Bus/PublishFailureLeavesTheCommittedRowIntactTest.php`
- `tests/Bus/PassThroughWritersEmitNoOldShapeEntriesTest.php`

**Deleted (Set A, 5 files):** `StreamPublishProbe.php`, `CommitPrecedesStreamPublishTest.php`, `StreamEntryCarriesUpdateIdTest.php`, `CrashBetweenCommitAndPublishTest.php`, `BusPassThroughWriterShapeTest.php`. `grep` confirms zero dangling `StreamPublishProbe` references in `tests/` or `src/`.

Set A's three DB-backed tests were strictly weaker: their probe read `DB::table()` on the app connection, so a `:memory:` database makes the ordering proof vacuously satisfiable. Set B's file-backed SQLite with two passing controls is the reason it survives, and I kept both controls intact.

## 2. The two ported assertions

**Refusal never echoes the payload** — `StreamEntryCarriesCommittedKeyTest.php:238-283` (`test_a_refused_entry_never_echoes_the_payload_it_refused`, from Set A's `StreamEntryCarriesUpdateIdTest`). Deliberately a *separate* method from the refusal test at `:164`, so loudness and safety fail independently — an implementation that refuses loudly while leaking into its own message can't hide behind a passing refusal. Set A folded these into one method; splitting them is a strengthening.

**Writers driven from the producer path, output read back** — a recording `RedisConnectionContract` decorator (`PassThroughWritersEmitNoOldShapeEntriesTest.php:330-441`) plus `nthWriteTo()` at `:300-321`, asserted at `:119`, `:156`, `:221` for `:496`/`:658`/`:407`.

I did port this rather than argue Set B's input-driven form sufficed, and the reason is specific: Set B's stream read is safe by coincidence for `:496` and `:658` (the producer only writes `STREAM`), but **`:407` replays onto `StreamSchema::STREAM` — the same stream the producer writes**. That assertion was safe only because the test happened not to invoke the producer. The recorder removes the coincidence. Stream-state reads are kept alongside, so this is added evidence, not a replacement.

I verified the port actually executes rather than trusting it: since the new assertions sit after failing ones and never ran, I temporarily guarded the helper's first check, confirmed the ported assertions fired on the same defect with `nthWriteTo`'s count assertion passing, then restored from a `/tmp` backup and re-linted.

## 3. Each survivor still red for its own defect

| Test | Line | Failure |
|---|---|---|
| `...carries_the_committed_key_and_not_the_payload` | `StreamEntryCarriesCommittedKeyTest.php:79` | no `seq` key |
| `test_stream_schema_round_trips_the_three_part_key` | `:124` | `encode()` still emits the v1 payload key |
| `test_a_non_storing_constructor...with_sentinels` | `:164` | `null` vs `updates.state` |
| `test_a_v1_shaped_entry_is_refused_loudly...` | `:195` | decoded without complaint |
| `test_a_refused_entry_never_echoes_the_payload...` | `:255` | entry not refused at all |
| `ProducerPublishesOnlyAfterRowCommits` | `:185` | published with ZERO committed rows |
| `PublishFailureLeavesTheCommittedRowIntact` | `:150` | outage took the row with it |
| pass-through ×4 | `:454/:464`, `:156`, `:221`, `:253` | v1 shape / no `v` discriminator / codec accepts v1 |

Both ordering controls still pass (5 and 4 assertions green before failure), so the red is the defect, not a broken harness. `php -l` clean on all four; `pint --test` **passed** on the survivors — it flags only four pre-existing tracked files I never touched. `git status` shows four untracked files, no `src/` or tracked-file modification.

## 4. Duplication found in both sets

One: **the three-writer shape test.** Both sets assert all three sites (`:407`, `:496`, `:658`) are raw pass-throughs. That's the obligation duplicated wholesale; it now exists once, with Set A's identity discipline folded in. Worth noting Set B's `:658` test additionally asserts the D-043 `reason`-names-the-key property, which Set A lacked — so the survivor is strictly broader, not just narrower-but-equal.

Nothing else was duplicated in substance. The refusal/no-echo pair was unique to Set A (ported), and the two Set B crash/ordering tests were unique to Set B (why it wins).

## 5. The owed inverse test

Recorded in full on `ProducerPublishesOnlyAfterRowCommitsTest.php` (class docblock) — the file that owns the producer path it would live on — naming the obligation (failed ingest ⇒ `xadd()` never called, counter 0), why it's unwritable (no ingest on the producer path; the only simulation asserts a substituted stub throws, not production code), and that it becomes writable at plan S1 step 2. A short cross-reference sits on `PublishFailureLeavesTheCommittedRowIntactTest.php` pointing back to it, so someone reading the crash test is told explicitly *not* to fake the failure there.

The `StreamSchema.php:52` warning is documented at both places a reader hits it: the class docblock of `StreamEntryCarriesCommittedKeyTest` (where it fires from two sites, and PHPUnit reports `Warnings: 1`) and inline at the `encode()` call in `PassThroughWritersEmitNoOldShapeEntriesTest`. Both state it is the v1 codec reading a v2 array — the defect — and must not be suppressed.
