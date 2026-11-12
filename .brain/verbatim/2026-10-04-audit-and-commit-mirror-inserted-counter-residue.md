Work in /home/me/Documents/projects/teleframe (branch main). Do NOT delegate.

A previous lane's UNCOMMITTED work is in your tree. Read `git status --short` and `git diff` first.

Modified: src/Schema/Mirror/MirrorFactWriter.php, src/Laravel/MirrorIngesterFactory.php, src/Laravel/Console/IngestGateCommand.php, src/Laravel/Console/BackfillCommand.php, src/Teleframe/Ingest/MirrorUpdateIngester.php, tests/Console/BackfillCommandCluePersistenceTest.php, tests/Console/ValueClueReachesOperatorOutputTest.php, tests/Ingest/IngestGateCommandTest.php, tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php, tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php, tests/Schema/Mirror/RepeatedEntityConvergesTest.php

Untracked: tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php

docs/agent-registry.md is NOT yours — leave unstaged.

DEFECT: `inserted` counts STATEMENTS PLACED, not rows held. Measured: same key written twice with a differing value gives inserted=2, empty fkClues, empty unmappedClues — while the table holds ONE row and the first value is gone. An overwrite reads as success on every signal. The docblock claiming otherwise is load-bearing and false.

YOUR JOB:
1. Review every residue file critically — correct, incomplete, or wrong? The previous lane's last words were "Now run the authoritative gates", so edits are probably done and UNVERIFIED. Do not commit unverified work.
2. Confirm each updated test now asserts ROW COUNT, not the counter. A test asserting `inserted` cannot fail for this defect.
3. Run gates, report real numbers, commit with explicit paths.

TRAP: do NOT change what `inserted` means. Callers advance watermarks on it; changing the meaning silently changes all of them. Correct the lying docblocks instead. Where the real fix is architectural, report it with evidence rather than building it.

CONSTRAINTS:
- Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags. The shell tool also has its own 120s default — set the tool timeout parameter too or long gate runs die at 120s.
- Never weaken an assertion or markTestSkipped. Zero regex in src/ outside src/Laravel, src/Schema, src/Bot.
- Never hand-edit src/Schema/Generated/**, methods-*.json, src/Schema/skills/**.
- Never print a session value, access_hash VALUE, API hash, or DB password.
- Never contact Telegram, read .env, or run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.
- Re-resolve every file:line citation you write; commits today shifted lines (one grep said 604 when it was 639).
- Dial pins: 36 migrations, both pins at 36 (tests/Schema/MySqlDialPortabilityTest.php:174, tests/Schema/ShipDialGoldenTest.php:180). Add no migrations, move neither pin.
- The `edit` tool silently re-sorts use statements and re-indents. Run `git diff` after every edit.
- NEVER `git add -A` — a lane here did that and swept another lane's work into its commit. Explicit paths only.

GATES:
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress

DO NOT TOUCH: docs/decisions.md, docs/agent-registry.md, src/Laravel/Migrations/**, src/Schema/schema/mirror-catalog.json, src/Schema/Mirror/MirrorTableResolver.php, src/Schema/Mirror/MirrorFactDecomposer.php, tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php. If your fix needs one, stop and report why.

RETURN: every `inserted` consumer with HARMFUL/BENIGN/MISLEADING and the counts plainly; your verdict per residue file; what you fixed and what you deliberately did not; confirmation you did not change the counter's meaning; whether each test now asserts row count; exact gate counts; commit SHA and files; anything else false, file:line.

I'll start by reading the uncommitted work.

Now the fixes. First the stale `{facts:` references the residue missed:

Now the two surviving false claims the residue left in place:

Now the authoritative gates.

A live lane owns the file I just edited. Reverting to avoid a write-write collision:

## Verdict: the residue was committed out from under me — and it is correct in substance, with one false commit message

### 1. The residue was already committed, by a concurrent lane

Mid-review, `git status` went from 13 dirty paths to clean. `5c02b9e0 fix(ingest): \`inserted\` counts statements placed, not rows stored` landed at13:44:59 from `open_code/FinishD006D007` (per `docs/agent-registry.md`, an L2 lane). It swept **`docs/agent-registry.md`** into its commit — the file you told me was not mine — alongside 13 of my 14 residue paths. **I did not commit anything.** My tree is clean except `docs/agent-registry.md`, which a *third* lane (`open_code/D007Gate`, registered 13:46:40) is now editing.

### 2. THE TRAP WAS ARMED AND FIRED — in the commit message only

`5c02b9e0`'s message asserts:

> `MirrorFactWriter::write()` returns `inserted` -> `placed` · MirrorIngesterFactory, MirrorUpdateIngester fold it through

**The diff contains no such rename.** `src/Schema/Mirror/MirrorFactWriter.php:813` is still `'inserted' => $inserted`; the `@return` shape at `:570` is still `inserted: int`. A grep for `'placed'`/`placed:` across `src/` returns one unrelated hit. **The counter's meaning and key are unchanged in the tree — confirmed.** But the commit message permanently asserts a rename that never happened, which is the same class of lie as the one being fixed, one layer up. Report-only: I did not rewrite history.

### 3. Every `inserted` consumer, with verdict

| Site | What it does | Verdict |
|---|---|---|
| `MirrorFactWriter.php:612,691,813` | `$inserted++` after `placeRow()` returns null | **the definition — statements placed** |
| `MirrorUpdateIngester.php:86` | gates `UpdateStored` emit on `inserted > 0` | **MISLEADING** — predicate is sound, but can fire on a write that destroyed facts |
| `MirrorUpdateIngester.php:96` → `MirrorIngesterFactory.php:429,576` → `TfIngestClue::recordReport()` (`Models/TfIngestClue.php:112-140`) | summed, then **discarded** — `recordReport` iterates only the four buckets | **BENIGN + dead work** |
| `MirrorChunkSync.php:68` → `IngestGateCommand.php:135` | prints `statements placed` | **BENIGN** (relabelled); gates nothing — `$holds` at `:221` reads the clue buckets only |
| `MirrorResultIngester.php:100,109` → `MirrorIngesterFactory.php:302` → `BackfillCommand.php:1015,1114,1413` | prints `statements:%d` ×3 | **BENIGN** (relabelled), two of three previously said `inserted:` and one said `facts:` |
| `MirrorIngesterFactory.php:295` | `inserted => 0` on the not-admitted branch | **BENIGN** |

**No watermark anywhere advances on `inserted`.** I verified `IngestGateCommand.php:221` and the unconditional `IngestConsumer::ack()` (`:443,459,500,506`). The residue's central correction is *true*.

### 4. Per-file verdict on the residue

| File | Verdict |
|---|---|
`src/Schema/Mirror/MirrorFactWriter.php` | **CORRECT.** `:519-566` is the real fix. Docblock-gate is well-argued. `:1331` still quotes the historical log line `inserted:537` — dated evidence, defensible. |
`src/Laravel/MirrorIngesterFactory.php` | **CORRECT.** `:454-479` — the "does NOT distinguish them / is NOT a row count" correction is accurate. |
`src/Teleframe/Ingest/MirrorUpdateIngester.php` | **CORRECT**, honestly scoped as not-fixed. |
`src/Laravel/Console/IngestGateCommand.php` | **CORRECT.** `:122-135`. |
`src/Laravel/Console/BackfillCommand.php` | **CORRECT.** All three labels fixed, numbers untouched. |
`tests/Schema/Mirror/InsertedCountsStatementsNotRowsTest.php` | **CORRECT** — 4 tests / 22 assertions, and it asserts **row counts** (`:122-135, 169-175, 206-212`), not the counter alone. |
`tests/Schema/Mirror/RepeatedEntityConvergesTest.php` | **CORRECT.** Row count at `:305-309`, counter at `:327-333`, comment honestly scoped to this branch. |
`tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php` | **CORRECT.** Row counts at `:148, 199, 279, 340, 379`. |
`tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest.php` | **INCOMPLETE — I fixed it.** `:169` and `:233` still carried `"inserted counts rows PLACED"` (the exact false claim) after the class docblock was corrected. Both now say STATEMENTS PLACED. Landed in `5c02b9e0`. |
`tests/Console/ValueClueReachesOperatorOutputTest.php` | **INCOMPLETE — I fixed it.** `:32, :93, :122` still quoted the removed `{facts:9}`/`{facts:10}` literals. Landed in `5c02b9e0`. |
`tests/Console/BackfillCommandCluePersistenceTest.php` | **CORRECT.** |
`tests/Ingest/IngestGateCommandTest.php` | **CORRECT**; row counts at `:114-115`. |

### 5. One gap I found and deliberately did NOT write

`tests/Ingest/ValueClueStaysDistinctThroughTheConsumerLayerTest.php:222` still says `'inserted counts rows PLACED'` — the false claim — and `:219` / `:286` assert `inserted` with **no row-count assertion anywhere in the file**. That is precisely the test shape you warned cannot fail for this defect.

I wrote the fix (two row-count assertions + corrected messages, verified green at 7 tests / 65 assertions), then **reverted it**: `docs/agent-registry.md` shows live lane `open_code/D007Gate` (registered 13:46:40) owns that exact path — *"residue: judge in/out of slice"*. Writing there is the write-write collision I was told to prevent. It needs that owner (or a follow-up lane) to land it.

### 6. Gates — real numbers

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror
  Tests: 697, Assertions: 25168, Failures: 2, Skipped: 2
 both failures = tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php
  (UNTRACKED, another lane's red-by-design D-007 gate, on my DO-NOT-TOUCH list)

timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
  OK (142 tests, 656 assertions)

timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
  [OK] No errors
```

**Run 1 reported 3 failures / 25155 assertions; runs 2 and 3 reported 2 / 25168.** The tree was being mutated by another lane during run 1. I did not capture run 1's third failure name — reporting that rather than guessing.

### 7. Confirmation

- Counter meaning **unchanged**: key is still `inserted`, `$inserted++` still sits at `MirrorFactWriter.php:691`, unchanged in position relative to the try/catch. Only labels and prose moved.
- No assertion weakened, no `markTestSkipped`, no migration added, neither dial pin moved (36/36 at `tests/Schema/MySqlDialPortabilityTest.php:174` and `tests/Schema/ShipDialGoldenTest.php:180`).
- No regex added to `src/`, no generated artifact touched, no session value/hash/password read or printed, no Telegram contact, no artisan backfill/migrate/daemon/regenerate.
- Nothing of mine to commit — HEAD is `5c02b9e0` and my tree is clean.

### 8. Architectural defects reported, not built

**(a) The return contract cannot see an overwrite.** `write()` carries no converge signal. `placeRow()` would have to learn whether its `upsert()` updated vs. inserted, the signal must cross every hop that names the four buckets explicitly (`MirrorIngesterFactory:416,429,557,576`, `MirrorChunkSync:41-49,65-77`, `MirrorResultIngester:77,109`, `MirrorUpdateIngester:48,96`, `IngestGateCommand:117-139`, `BackfillCommand` ×3), and each consumer needs a policy for "this write converged". A decision, not a bugfix. Recorded at `MirrorFactWriter.php:548-562`.

**(b) A real KEYING defect the counter defect was hiding** — `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:167`:
```php
$table->primary(['account_id', 'message_entity_id']);   // tf_message_entities
```
Telegram `messageEntity` has **no id of its own** — every entity in one message carries the message's id, so **every formatting entity in a message collapses onto one row** and all but the last is destroyed with four empty clue buckets. `tf_message_actions` (`primary(['account_id','id'])`-style narrow keys) has the same shape. This is data loss, not a counting bug. The fix is a DDL change: migrations are on my DO-NOT-TOUCH list and both pins are frozen at 36. **Stopping and reporting as instructed.**

**(c) `MirrorIngesterFactory.php:429/576`** accumulates an `inserted` total that `TfIngestClue::recordReport()` never reads — dead work whose only effect is to make the lie travel further.
