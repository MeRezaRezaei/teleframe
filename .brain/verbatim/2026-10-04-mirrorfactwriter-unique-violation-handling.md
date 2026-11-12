You are an L2 agent (narrow operations) in the teleframe repo at /home/me/Documents/projects/teleframe, branch `main`. You own EXACTLY the slice below. Do not re-plan it, do not widen it, do not touch any other task's files, do not spawn subagents (you may NOT).

# Your slice: Task 2 of `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md`

## Context you must know before starting (already DONE by a previous lane — do not redo it)

Task 1 of that plan is MERGED as commit `35ed3d90`, and the plan's causal story for it was FALSIFIED by measurement. Read `docs/decisions.md` entries D-001 and D-002 first — they carry the measured evidence and the corrections. Key facts:

- `MirrorFactWriter::placeRow()` (the real method name — the plan's `writeRow()` does not exist) used `$db->table($table)->updateOrInsert($key, $row)`. That is a TOCTOU pair: a non-locking `exists()` followed by a locking `insert()`. Under MySQL REPEATABLE READ, inside the page transaction, a row another writer committed after the snapshot is invisible to `exists()` and visible to the INSERT → duplicate key → whole page lost. Task 1 replaced it with a single atomic `upsert()` reusing the SAME `$primary` as the conflict target.
- `primaryKeyColumns()` returns the CORRECT key. `tf_users`/`tf_chats` declare exactly ONE index (the PRIMARY), so there is no second unique index for a repeat to collide on. Widening the key would have been wrong.
- `write()` ALREADY wraps `placeRow()` in a `try/catch` with four classified arms (FK, NOT NULL, unknown-column, value-not-storable), each recording a clue and continuing; the final `else { throw $e; }` re-raises everything unclassified. The live failure (`SQLSTATE[23000] 1062 Duplicate entry`) was none of the four, so it took the `else` and killed the page.

**So Task 2's real remaining scope is ONE NARROW ARM: a duplicate-key / UNIQUE-violation classification.** It is NOT a blanket catch — the re-raise exists deliberately and a blanket catch would contradict that. Read the existing arms in `src/Schema/Mirror/MirrorFactWriter.php` and match their shape, naming, and driver-code discipline exactly.

Note honestly: Task 1's `upsert()` means a duplicate on the PRIMARY no longer occurs. A duplicate on a SECOND unique index still would — `upsert()` only handles the conflict target it is given. If your measurement shows that, say so; it is the justification for the arm's existence. If you find NO reachable path that still raises a duplicate, report that as a finding and do NOT invent a reason to add dead code.

## Files you own (edit nothing else)
- `src/Schema/Mirror/MirrorFactWriter.php` (modify — the catch chain in `write()`)
- `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (add cases; this file already exists with 3 tests, read it first — its class docblock carries the measured diagnosis and you must not contradict it)

A sibling agent concurrently creates `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` and `tests/Schema/Mirror/RelationConstraintTestCase.php`. DO NOT touch those.

## Steps (follow the plan's Task 2, whose intent is: one bad row costs ONE row)
1. Write the failing test first. RED is not optional — run it and confirm it fails for the RIGHT reason.
2. Implement the narrow duplicate/UNIQUE arm in the catch chain: record a clue, CONTINUE to the next row.
3. Extend the existing clue vocabulary (`{table}: row cannot cover its primary key (…)`) rather than inventing a second shape. Keep `valueClues` distinct from `fkClues` — a constraint rejection is neither. Decide the bucket, and SAY WHY in your report.
4. Prove the test bites: revert the fix, watch it fail, restore.
5. Run the gates and quote real summary lines:
   - `timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest`
   - `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema`
   - `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`
6. Commit with explicit paths. NEVER `git add -A`.

## Hard constraints (binding)
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never weaken an assertion.** Fix the FIXTURE, keep or raise assertion strength. Never `markTestSkipped` to get green. Never delete a test to make it pass.
- **A comment carrying a wrong number is a defect.** Only publish a number you measured, with the command that produced it.
- **If you edit a file's header or shift lines, re-resolve every `file:line` citation pointing into that file.**
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Your file is under `src/Schema/` so regex is permitted, but prefer `str_contains`/`in_array`/`array_key_exists`.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only. Use sqlite fixtures.
- Do not add or remove a migration file, do not touch the dial pin tests, do not add a FOREIGN KEY.

## Registry gate — FIRST ACTION, BEFORE reading anything
Append a line to `docs/agent-registry.md` (it exists; append to the table) with: agent id `open_code/WriterIntegrity-Task2`, LEVEL L2, rung execute, parent L0 orchestrator, artifact `src/Schema/Mirror/MirrorFactWriter.php` + `tests/Schema/Mirror/RepeatedEntityConvergesTest.php`, start time, and the timestamp of that first action.

## Shared worktree etiquette
A sibling agent works in the same repo concurrently. Stage explicit paths only. If you hit `git: index.lock exists`, wait a few seconds and retry (up to 3 times) — never delete a lock you did not create. Never run `git checkout`, `git stash`, `git reset`, or `git clean`.

## Report back (this is your whole deliverable)
1. Your registry line.
2. The RED output.
3. Whether a duplicate/UNIQUE raise is still REACHABLE after Task 1's upsert — measured, with the evidence. If unreachable, say so plainly and explain what you did instead.
4. Which clue bucket you chose and why; the exact clue text shape.
5. GREEN output with real counts.
6. "Prove the test bites" result.
7. Gate results with real summary lines.
8. The commit SHA.
9. Anything in the plan or in D-001/D-002 that is false against the real code — say so plainly.

I'll start with the registry gate — my first action before reading anything else.

Registry line appended. Now reading the decisions and the code.

Now the key measurement — does any shipped mirror table declare a non-primary UNIQUE index?

Now measuring the clue-bucket consumers before choosing a bucket.

Now writing the RED test.

Now the RED run.

Harness defect (my override skipped the grammar init the parent does). Fixing the fixture, not the assertions.

RED confirmed for the right reason. My second test's fixture was wrong — a NOT NULL violation is already classified by an existing arm. Fixing the fixture to use a genuinely unclassifiable whole-batch defect.

Measured on live Postgres: `23505`, `errorInfo[1]` is the **string** `"7"` (so the `is_int` guards exclude it). Now implementing.

Now the catch arm:

Now the predicate, beside its siblings:

GREEN. Now proving the test bites — temporarily reverting the arm.

The test bites. Restoring the arm:

Restored and green. Now correcting the two stale claims my measurement falsified in this same file.

Now re-resolving every `file:line` citation pointing into the file I shifted.

A pre-existing test in `tests/Ingest/` (not mine) now conflicts. Checking how Laravel itself classifies these before deciding.

The framework already ships a per-driver typed verdict. Using **both** signals is more precise than my hand-rolled phrase.

Now the predicate itself:

Pre-existing: the doc records commit `1a282c28`, migrations HEAD is `737d095d` — unrelated to my files. Now re-proving the bite against the **final** implementation.

Only the pre-existing relation-graph failure remains. Running the remaining gates.

Final verification, then commit.

Committed. Report below.

## 1. Registry line

```
| 2026-10-04T08:27:10+02:00 | `open_code/WriterIntegrity-Task2` | L2 | execute | L0 orchestrator | `src/Schema/Mirror/MirrorFactWriter.php`, `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` (Task 2 of mirror-writer-integrity) | 2026-10-04T08:27:10+02:00 | 2026-10-04T08:27:10+02:00 |
```

Appended as the first action, before any read. Note: `docs/agent-registry.md` was **untracked** in the tree, so my commit brought the whole file in, including other lanes' rows — flagging that as a shared-file side effect.

## 2. RED output

```
1) …::test_a_duplicate_key_costs_one_row_not_the_page
Illuminate\Database\UniqueConstraintViolationException: SQLSTATE[23000]: Integrity constraint
violation: 19 UNIQUE constraint failed: tf_users.account_id, tf_users.id
  (SQL: insert into "tf_users" ("account_id","id","constructor","bot") values (1724372757, 5633995061, user, 1))
  src/Schema/Mirror/MirrorFactWriter.php:1126   ← the bare insert on the $primary === null branch
ERRORS! Tests: 2, Assertions: 2, Errors: 1.
```

Right reason: the duplicate escapes `write()` from the branch Task 1 left untouched. My first fixture attempt was a harness failure (`compileForeignKeys() on null` — my `getSchemaBuilder()` override skipped the parent's grammar init) and my second test's fixture was wrong (a NOT NULL violation is *already* classified into `fkClues`). Both fixtures fixed; no assertion weakened.

## 3. Is a duplicate still reachable? — measured, both ways

**Covered-key path: NO.** Not inferred from `tf_users`. I executed every migration in `src/Laravel/Migrations/` against sqlite and introspected the 36 tables named by `src/Schema/schema/mirror-catalog.json` through the very `getIndexes()` call `primaryKeyColumns()` makes:

```
MIRROR CATALOGUE TABLES: 36   introspected OK: 36
non-primary UNIQUE index (0)  — NONE
no discoverable PRIMARY key (0) — none
```

And MySQL cannot raise one from `upsert()` regardless: `MySqlGrammar::compileUpsert()` (vendor/…/MySqlGrammar.php:426) **discards `$uniqueBy`** and emits `on duplicate key update`, which fires on any unique key. Postgres/sqlite keep the conflict target but have no second index to violate.

**The branch Task 1 did not touch: YES.** `placeRow()`'s `if ($primary === null) { $db->table($table)->insert($row); }` — null whenever `primaryKeyColumns()` cannot introspect, its own documented fallback ("cannot introspect — let the insert raise the real error"). Nothing converges a repeat there; the database enforces the PRIMARY anyway. Reachable by any `QueryException` from `getIndexes()` — a restricted `information_schema`/`pg_catalog` grant, a proxy filtering catalog reads.

So the arm is justified, but **not for the plan's reason**, and I did not invent a second story to justify it.

## 4. Bucket: `fkClues`, and why

- **Not new vocabulary.** The sentence I was told to extend — `{table}: row cannot cover its primary key (…)` — is `placeRow()`'s decline clue, and it already lands in `fkClues` via `$fkClues[] = $declined`. "Cannot have an identity here" is the same fact said by the database instead of the walker.
- **`valueClues` would be a lie**, and an expensive one: filing "two rows claim one identity" as "the value does not fit its column" sends the next reader to the column instead of to identity.
- **A fifth bucket is not available from my one file, and shipping one would be a defect.** Measured: every consumer names each bucket *explicitly* — `MirrorIngesterFactory` (5 sites), `MirrorChunkSync`, `MirrorUpdateIngester`, `MirrorResultIngester`, `UpdateIngestor`, `IngestGateCommand`, `BackfillCommand`, `TfIngestClue::BUCKET_*`. Nothing iterates the keys. A bucket added here and not carried by those eight files is dropped at the **first hop**, and a clue no hop carries is not a report. This file's own docblock states that rule.
- Honest cost recorded in-code: the bucket *name* says foreign key and a UNIQUE violation is not one. Pre-existing and shared — MySQL's 1048 not-null violation is already filed there for the same reason.

Exact text: `{table}: row cannot cover its own identity — the database already holds this key — row skipped, not stored — {message}`

**Design correction I had to make mid-task:** my first cut classified sqlite duplicates by code+phrase alone, which broke `tests/Ingest/MirrorFactWriterValueNotStorableDegradesTest::test_a_bare_sqlite_constraint_failure_still_raises`. Rather than touch a file I don't own, I found the better answer: Laravel already ships a per-driver verdict (`Connection::runQueryCallback`, Connection.php:853) raising `UniqueConstraintViolationException`. The arm now requires **both** signals. That test passes untouched and now asserts something *stronger* — bare code 19 without the driver's own typed verdict still re-raises.

Per-driver, measured: mysql int `1062` (shape follows this file's already-measured codes; **not verified on live MySQL** — no credentials here, flagged in-code); postgres state `23505` with `errorInfo[1]` the **string** `"7"`, measured on live postgres 17 (unix-socket peer auth); sqlite `["23000", 19, "UNIQUE constraint failed: …"]`, measured.

## 5. GREEN

```
Tests: 5, Assertions: 10, Skipped: 1     (RepeatedEntityConvergesTest — the MySQL live gate, correctly skipped)
Tests: 65, Assertions: 315, Skipped: 1   (tests/Schema/Mirror + the two writer/placeRow suites)
```

## 6. Prove the test bites

Reverted the arm (`false && $this->isUniqueViolation($e)`), re-ran, restored — **against the final two-signal implementation**, not the earlier draft:

```
UniqueConstraintViolationException: … 19 UNIQUE constraint failed: tf_users.account_id, tf_users.id
  src/Schema/Mirror/MirrorFactWriter.php:1126 / :562
ERRORS! Tests: 1, Assertions: 0, Errors: 1.
```

Restored, re-greened, `grep TEMP-REVERT` → no markers.

## 7. Gates

| Gate | Result |
|---|---|
| `phpunit tests/Schema tests/Mirror tests/Ingest` | `Tests: 665, Assertions: 24710, Failures: 1, Skipped: 2` |
| `phpunit tests/Console tests/Ingest tests/Schema` | `Tests: 673, Assertions: 20696, Failures: 1, Skipped: 2` |
| `phpstan -c phpstan.neon.dist` | `[OK] No errors` |
| `php bin/scan-credentials.php` | `PASS` (2 receipted baseline exposures) |

**The 1 failure in both runs is pre-existing and not mine:** `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run`. `docs/schema/mirror-relation-graph.md` records commit `1a282c28`; `git log -1 -- src/Laravel/Migrations/` is `737d095d`. `bin/generate-relation-graph.php:60` reads *only* `src/Laravel/Migrations/*.php` and touches no file I edited. Fix is `php bin/generate-relation-graph.php` — a generated artifact outside my ownership, and the sibling lane is concurrently in `tests/Schema/Mirror/`, so I left it. **This needs an owner.**

## 8. Commit

`7c8498c53a1e0303b4edf59652ef4c5fe51b7888` — 3 files, +455/−5 (`MirrorFactWriter.php`, `RepeatedEntityConvergesTest.php`, `docs/agent-registry.md`). Staged explicit paths; no `git add -A`; no lock contention; no checkout/stash/reset/clean.

## 9. What is false against the real code

- **The plan's Task 2 premise is false.** It asks for a per-row catch so "one bad row costs one row"; `write()` already classified four classes and continued. Also the plan's own `writeRow()` at `:945`/`:971` does not exist (D-001 already caught this).
- **D-002's open question is now answered, and not the way the plan assumed:** a duplicate on the *covered-key* path is unreachable (0/36 tables carry a second unique index; MySQL's upsert ignores the conflict target). The arm survives only via `placeRow()`'s introspection-fallback bare insert — which D-001/D-002 do not mention at all.
- **Two comments inside `MirrorFactWriter.php` claimed SQLite's SQLSTATE "is `HY000` for every error it ever raises".** False for integrity violations — measured `23000`. `isUnknownColumn()` survives only because it additionally requires a phrase an integrity violation never contains. Building a new arm on that claim would have classified *every* sqlite integrity violation; corrected in-code.
- **`updateOrInsert` was still named as `placeRow()`'s current mechanism** in two docblocks after Task 1 replaced it with `upsert()` — corrected.
- **Citation drift I caused and re-resolved:** `MirrorFactWriter.php:387` → `:523` inside my own test file.
- **Citation drift I did NOT cause, for the owning lanes** (I lack the files; reporting rather than editing): `src/Schema/Mirror/MirrorTableResolver.php:479` cites `MirrorFactWriter.php:284` → now **:299**; `MirrorTableResolver.php:481` cites `:472` (`else { throw $e; }`) → now **:651**; `tests/Schema/StarSubscriptionKeyingLeavesNoModellingGapTest.php:81` cites `:410` → now **:546**. All three were correct at `35ed3d90`; my insertions shifted them.
- **`docs/decisions.md` is untracked** — D-001 and D-002 are not committed. Worth an owner before a crash loses them.
