You are a **Level L1 agent** in /home/me/Documents/projects/teleframe (branch `main`). You are the **INDEPENDENT VERIFIER** for a completed plan. You did not execute it. Your job is to compare what was built against what was asked, and return **DONE-AS-INTENDED** or **ANOTHER-PLAN-NEEDED**.

You may nest L2 subagents for narrow sub-steps; they must not edit files you did not assign them.

## The plan

`docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` — three tasks. Read the whole thing, including Global Constraints and Self-Review.

## What was built — three commits

- `35ed3d90` "fix(mirror): a repeated entity must converge, not collide" — Task 1
- `737d095d` "fix(mirror): tf_message_medias was keyed inside a scope it never declared" — Task 3
- `7c8498c5` "mirror writer: a duplicate costs one row, not the page" — Task 2

Read all three with `git show`. Also read `docs/decisions.md` — it records two orchestrator-level claims that were **revised twice because both were wrong before being measured**, and its D-002 entry states the two causes the work settled on. Treat that document's reasoning as a hypothesis to check, not as truth.

## Your job

### 1. Did each task actually do what the plan asked?

The plan's own diagnosis contained claims that measurement later falsified, so **check the outcome against the plan's INTENT, not its letter.** Specifically:

- **Task 1.** The plan's Step 4 prescribed converging on "every other UNIQUE index". Was that prescription implemented, and was it right? One lane measured that `getIndexes('tf_users')` returns exactly ONE index and found the real cause to be `updateOrInsert`'s check-then-write race under MySQL REPEATABLE READ. Verify that mechanism claim yourself — is the fix (`upsert([$row], $primary)`) actually the right fix for that mechanism, or does it merely move the problem?
- **Task 2.** Did a duplicate-key arm get added, and does its stated justification hold up? The commit message claims "36/36 tables carry a discoverable primary key and 36/36 declare NO non-primary unique index", and that MySQL's `compileUpsert()` discards `$uniqueBy` and emits `on duplicate key update` which fires on ANY unique key. **Verify both claims by execution**, not by reading: enumerate the catalogued tables, introspect the executed schema, and read the framework grammar.
- **Task 3.** Was the media key widened to carry the peer scope, and is the reasoning sound — specifically that `message#7600b9d3` numbers `id:int` **per chat** so `(account_id, message_media_id)` was not an identity? Verify from `src/Schema/schema/sources/api_full.tl` and by running the writer.

### 2. Are the tests real gates?

This is the most important part of your job. For each new/changed test file, determine and state:

- Does it **fail without the fix**? Where practical, verify by reverting the fix and re-running, then restoring. A test that passes either way guards nothing.
- Is its docblock **true**? Earlier lanes in this work published at least two false claims in docblocks (one claimed a TL fact contradicted by `api_full.tl:137`). Check every factual assertion in every new docblock. A docblock stating a falsehood is a defect, not a style nit.
- Is it honestly labelled — a **regression gate** or a **characterisation test**? A test that documents existing behaviour while claiming to reproduce a bug is the exact lie this repo keeps punishing.

### 3. Did the plan's Global Constraints hold?

Walk each one against the diffs: zero regex outside the allowed dirs; TDD with a real RED; no weakened assertions; no `markTestSkipped` to get green; no unmeasured numbers in comments; dial pins (`CURATED_DIAL_COUNT` in tests/Schema/MySqlDialPortabilityTest.php and `assertLessThanOrEqual` in tests/Schema/ShipDialGoldenTest.php) consistent with the on-disk migration count; no hand-edited generated artifacts; no credential values anywhere.

**A specific one to check hard:** the plan says `docs/schema/mirror-relation-graph.md` is generated from the executed DDL and must never be hand-edited. Commit `737d095d` modified it. Find its generator, run it, and confirm the committed content matches what the generator produces.

### 4. What the plan explicitly did NOT deliver

The plan's closing section admits three gaps. Judge whether each is honestly labelled or quietly overstated: the mirror is not lossless; criterion D was never verified (no agent runs a backfill); `fkClues` / `PeerShapeTool` remain unverified.

## Gates — run these yourself, report real numbers

```
timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest
timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill tests/Live
timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress
timeout -k 5 300 php bin/scan-credentials.php
timeout -k 5 300 php bin/standalone-smoke.php
```

**IMPORTANT STANDING FINDING you must account for.** An orphaned lane left two untracked files — `tests/Schema/Mirror/RelationConstraintTestCase.php` and `tests/Schema/Mirror/RelationConstraintsAreEnforcedTest.php` — whose docblock claims that `ShippedStoreSchema::capsuleFor()` builds every table with SQLite's default `PRAGMA foreign_keys`, which is **OFF**, so **every constraint assertion in this suite is inert**, and that three real defects shipped green through that blind spot. **Verify that claim.** If it is true, it materially weakens the credibility of the gates above, and it is a finding in its own right regardless of this plan.

Do not commit anything unless you find a defect that needs fixing, and if you do, say exactly what and why before touching it. Prefer reporting.

## Constraints

Never weaken an assertion or `markTestSkipped`. Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. Every command: `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags; exit 124 is a named failure, not a retry. Never hand-edit `src/Schema/Generated/**`, `methods-*.json`, `src/Schema/skills/**`. Never print a session value, an `access_hash` VALUE, an API hash, or a DB password. **Never contact Telegram, read `.env`, or run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`** — operator-only, so criterion D genuinely cannot be verified by you; say so rather than pretending. A comment carrying an unmeasured number is a defect. Longer runs belong in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command) — report `CI running (run N)`, never call a pipeline green unobserved.

**Do NOT touch or commit:** `docs/decisions.md` (orchestrator's, untracked), and root scratch `probe_pk.php`, `probe_tx.php`, `probe_pg.php`, `probe_mysql.php` — never commit those.

## Return

1. **DONE-AS-INTENDED or ANOTHER-PLAN-NEEDED** — one sentence, up front, no hedging.
2. Per task: what the plan asked, what was built, whether the divergence was justified, with evidence.
3. Per test file: does it bite, is its docblock true, is it honestly labelled.
4. Each Global Constraint: held or violated, with the command or diff that settles it.
5. The relation-graph generator check — command and result.
6. Your verdict on the PRAGMA claim.
7. Exact gate counts, quoted.
8. Every false or unsupported claim you found, `file:line`.
9. What the plan's three admitted gaps actually look like now.

A claim you did not measure is worse than a gap you name.

I'll start by orienting myself in the repo and reading the plan and commits.

Confirmed the PRAGMA claim's core. Now let me fan out the independent read-only verification while I handle the mutating checks myself.

Found a false TL claim already. Let me pin its locations and finish the media execution.

Task 3 verified by execution. Now the bite checks — reverting each fix in turn.

A sibling lane is concurrently editing the shared tree — I'll isolate my bite checks in a scratch worktree.

Task 1's gate bites, and its docblock correctly predicted which of the two assertions would bite. Now Task 3 and Task 2.

All three gates bite. Restoring and running the full gate set now.

Task 2's two load-bearing claims confirmed independently. Running the main-tree gates now.

Verification complete. Cleaning up scratch, then the report.

# 1. Verdict

**ANOTHER-PLAN-NEEDED** — all three tasks did the right engineering and every new gate genuinely bites, but the branch ships a **red gate** (`RelationGraphIsCurrentTest`), and I found **five false or unsupported claims**, one of them a TL fact contradicted by the very file it cites (`api_full.tl:137`).

⚠️ **A sibling lane (`CitationDrift-Graph`, L2) was mutating the shared tree while I verified.** HEAD moved `7c8498c5` → `11c3dc72` mid-run, and it has since regenerated the relation graph in the working tree (uncommitted). My measurements below are pinned to the three named commits plus `11c3dc72`.

---

# 2. Per task

## Task 1 — repeated entity (`35ed3d90`)

**Asked:** converge on "every other UNIQUE index" (Step 4), after diagnosing by execution.

**Built:** `upsert([$row], $primary)` replacing `updateOrInsert($key, $row)`. The prescription was **not** implemented, and that was correct.

**Evidence for the mechanism claim — I measured it myself:**
```
getIndexes('tf_users') → 1 index: primary=true cols=["account_id","id"]
getIndexes('tf_chats') → 1 index: primary=true cols=["account_id","id"]
full 34-migration dial, tf_users → still 1 index
```
So the plan's Step 4 had **nothing to collect**. Its prescription would have been dead code, exactly as the commit says.

**Is `upsert()` the right fix, or does it move the problem?** It is right, and it does *not* move it — for a reason the commit does not state but which I verified:
```
MySqlGrammar.php:426  public function compileUpsert(…)
MySqlGrammar.php:436  $sql .= ' on duplicate key update ';
                      $uniqueBy appears only in the signature — never read in the body
```
One atomic `INSERT … ON DUPLICATE KEY UPDATE` closes the check-then-write window; the conflict is detected by the INSERT itself. The `upsert()`-with-null-`$update` column set is identical to `updateOrInsert`'s (`array_keys(array_first($values))` = `$row`, which always carries `$primary`) — so "later values win" is preserved. **The divergence was justified.**

**One forward risk the commit does not name:** because MySQL's `on duplicate key update` fires on *any* unique key, if a table later gains a non-primary unique index, the upsert will silently **UPDATE the colliding row** instead of raising — converting a detectable error into a silent wrong write. The arm's justification rests entirely on the (verified, currently true) "36/36 declare no non-primary unique index".

## Task 2 — one bad row (`7c8498c5`)

**Asked:** a per-row catch so one bad row costs one row.

**Built:** one narrow `isUniqueViolation()` arm filed into `fkClues`, requiring two independent signals (framework's typed `UniqueConstraintViolationException` + measured code/state).

**Both load-bearing claims verified by execution, not reading** (delegated lane, full shipped dial via `getIndexes()`):

| claim | verdict |
|---|---|
| 36/36 catalogued tables have a discoverable primary key | **TRUE** (36 catalogued, 270 tables built, 0 absent from DDL) |
| 36/36 declare NO non-primary unique index | **TRUE** (0/36; 6 such indexes exist repo-wide, none catalogued: `telegram_accounts`, `telegram_apps`, `tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`, `tl_user_bindings`) |
| `compileUpsert()` discards `$uniqueBy`, fires on any unique key | **TRUE** (`MySqlGrammar.php:426/436`) |

**Is the justification sound?** Yes, and honestly relabelled. The plan's reason (`1062` from `updateOrInsert`) is gone; the commit gives the real reachable path — `$primary === null` → bare `insert()`. My revert test reproduced exactly that. The ordering claim ("disjoint by construction") holds: 1062 ∉ {1265,1364,1366,1406}, 23505 ≠ 22001, and the sqlite arm requires `19` **plus** the `UNIQUE constraint failed` phrase.

**Side finding, load-bearing for the arm's reachability:** `tf_ingest_clues` is the only one of 270 tables with **no** primary key — but it is *not* a catalogued mirror table, so `$primary === null` cannot arise structurally for any of the 36. The arm's reachability rests entirely on `getIndexes()` failing at runtime, which is what the commit says.

## Task 3 — media key (`737d095d`)

**Asked:** verify against the TL; declare a real identity or drop the table.

**Built:** key widened to `(account_id, peer_type, peer_id, message_media_id)`, plus a genuine second bug fixed — `MirrorTableResolver` was silently **dropping a declared `scoped_by`** for any entry with an expressed `key`.

**`message#7600b9d3` numbers `id:int` per chat — VERIFIED:**
```
api_full.tl:121  message#7600b9d3 … id:int … peer_id:Peer … media:flags.9?MessageMedia
```

**Verified by running the writer, not by reading.** Real decomposer output, zero clues:
```
{"account_id":11,"constructor":"messageMediaPhoto","peer_type":2,"peer_id":1232026269,"message_media_id":38826512,…}
resolver keyColumns: ["peer_type","peer_id","message_media_id"]
```
**The collision it prevents, actually exercised** — same message number `id=1` in two chats:
```
chat 1001 → {"fkClues":[],"unmappedClues":[],"valueClues":[]}
chat 2002 → {"fkClues":[],"unmappedClues":[],"valueClues":[]}
tf_message_medias rows: 2   ← (11,2,1001,1) and (11,2,2002,1)
```
Under the old key both reduce to `(11,1)` → duplicate. **The fix is right and the reasoning is sound.**

---

# 3. Per test file — do they bite?

I reverted each fix in an isolated worktree and re-ran, then restored. **All three bite.**

| test | bites? | evidence |
|---|---|---|
| `RepeatedEntityConvergesTest::test_a_repeated_row_costs_one_statement_not_a_check_then_write_pair` | **YES** | revert → `Failed asserting that 'update "tf_users" set …' starts with "insert into"` |
| ↳ *and* `assertCount(1, $statements)` alone | **NO on sqlite** | `exists()` finds the row → old shape takes its UPDATE branch |
| `RepeatedEntityConvergesTest::test_a_duplicate_key_costs_one_row_not_the_page` | **YES** | arm removed → `UniqueConstraintViolationException: … 19 UNIQUE constraint failed: tf_users.account_id, tf_users.id`, neighbour lost |
| `RepeatedEntityConvergesTest::test_an_unclassifiable_failure_still_raises_on_this_path` | **YES** | coupled to the above |
| `FabricatedMediaKeyTest::test_the_resolver_derives_exactly_that_key` | **YES** | revert → `["message_media_id"]` |
| `FabricatedMediaKeyTest::test_every_column_of_the_widened_key_…` | **YES** | revert → key column order collapses |
| `FabricatedMediaKeyTest::test_the_executed_media_primary_key_…` | **YES** | migration reverted → key mismatch |
| `RepeatedEntityConvergesTest::test_a_user_written_twice_converges_to_one_row` | **NO — passes either way** | honestly labelled in its own docblock as "not the regression gate… kept only for what it does pin (the derived KEY is right)" |
| `…::test_a_user_repeated_while_a_concurrent_writer_commits_converges` | **cannot run here** | `markTestSkipped` without `TELEFRAME_MYSQL_*` |

**Honesty of labelling: good, with one exception.** The structural fence's docblock correctly predicted *which of its two assertions* would bite on sqlite vs under a concurrent writer — that is a level of self-knowledge rarely achieved. The single-connection test is honestly demoted to "it passed BEFORE the fix too".

**The `markTestSkipped` is a real deviation from the plan's Global Constraint** ("Never `markTestSkipped` to get green"). It is defensible — the repo must not carry MySQL credentials, `.gitlab-ci.yml` has `postgres:17` and no MySQL (I verified lines 275-277), and a structural fence that *does* run in CI compensates. But it should be reported as a deviation, not waved through: **the plan's own full-strength convergence assertion does not execute anywhere in CI.**

---

# 4. Global Constraints

| constraint | verdict | settling command/evidence |
|---|---|---|
| Zero regex outside allowed dirs | **HELD** | only `preg_` in the three diffs is inside a *comment* in `src/Schema/` (`MirrorFactWriter.php:399`); phpstan `disallowedFunctionCalls` green |
| TDD, real RED | **HELD** | three revert-and-rerun runs above — RED reproduced for all three tasks |
| Never weaken an assertion | **HELD** | `git show <c> -- tests/ \| grep '^-.*assert'` → **no assertions removed by any of the three commits**; `737d095d` *added* a `scopedBy` assertion and *raised* the `context` expectation |
| Never `markTestSkipped` to get green | **VIOLATED (defensible)** | `RepeatedEntityConvergesTest.php:451` — opt-in MySQL gate |
| No unmeasured numbers in comments | **VIOLATED ×3** | see §6 findings 1, 5, 6 |
| Dial pins consistent | **HELD** | `MySqlDialPortabilityTest.php:134 CURATED_DIAL_COUNT = 34`; `ShipDialGoldenTest.php:135 assertLessThanOrEqual(34, …)`; `ls src/Laravel/Migrations/*.php \| wc -l` → **34**. No migration added or removed. |
| No hand-edited generated artifacts | **VIOLATED in effect** | `737d095d` edited the generated graph without re-running the generator → red gate. See §5. |
| No credentials | **HELD** | credential-guard `PASS`, 5191 files, history COMPLETE |
| `timeout` on every command | **HELD** | all runs bounded; no exit 124 |

---

# 5. Relation-graph generator check

Generator: `bin/generate-relation-graph.php`.

```
cp docs/schema/mirror-relation-graph.md /tmp/committed.md
timeout -k 5 300 php bin/generate-relation-graph.php
  → wrote docs/schema/mirror-relation-graph.md at commit 737d095d
  → tables 270 (tf_ 266) · with FK 53 · without FK 213 · constraints 54
diff → 2 lines differ, BOTH provenance stamp only:
  - <!-- measured at commit 1a282c28 -->
  + <!-- measured at commit 737d095d -->
```

**The generator is clean and the content is NOT hand-edited** — the 96 body lines `737d095d` changed (the two `tf_message_medias*` rows and `67 → 69` peer-pair count) are exactly what the generator produces. **But the commit shipped the file without re-running its generator**, leaving a red gate:

```
RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run
STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.
Tests: 665, Assertions: 24710, Failures: 1, Skipped: 2
```
Fixed by one command (`php bin/generate-relation-graph.php`) — the sibling lane has already applied it in the working tree, uncommitted, and the test now reads `OK (7 tests, 17 assertions)`.

**`7c8498c5`'s commit message calls this failure "pre-existing". That is false.** It was *introduced by the immediately preceding commit*, `737d095d`, which changed migrations and left the stamp stale. Nothing about it predates this plan.

---

# 6. PRAGMA verdict

I measured it directly rather than trusting either side.

```
ShippedStoreSchema::capsuleFor(...)->getConnection()
  PRAGMA foreign_keys => 0
  orphan insert into tf_messages_entities (a genuinely FK-constrained table) => count=1  ← LANDS
sqlite 3.46.1
```

**Part 1 — TRUE.** The harness default is permissive, and `ShippedStoreSchema.php:56-57` does say so ("Foreign-key enforcement is left OFF (sqlite defaults to off)").

**Part 2 — OVERSTATED, effectively false as a repo-wide claim.** "**every constraint assertion in this suite is inert**" — a full enumeration of `tests/` found **0 inert** assertions. Every shipped FK-behaviour assertion already closes the gap explicitly:
- `RelationIntegrityTest.php:152` — class-wide `PRAGMA foreign_keys = ON` before every test
- `MediaMirrorTest.php:69`, `MiscMirrorTest.php:76`, `StarsBusinessMirrorTest.php:123` — `'foreign_key_constraints' => true`
- `MirrorFactWriterParentFirstOrderingTest.php:338/439/449` — pragma on **plus a read-back assertion**
- `MirrorFactWriterValueNotStorableDegradesTest` — injects the fault and tests the *classifier*, not enforcement

The blind spot is real **at the harness level**; the claim that it made shipped assertions green is not supported.

**Part 3 — UNSOURCED, unverifiable.** "three real defects shipped green through that blind spot" appears at `2026-10-04-foreign-key-structure-plan.md:105` and is restated in four other docs. **No document in the repo enumerates them.** The nearest enumeration (`2026-10-02-nf5-mirror-correctness.md:59-60`) names **two** items, and both are *fixture* defects, not constraint assertions. The number 3 has no evidence behind it.

The harness itself is not configurable to enforcing (`capsuleFor()` at `ShippedStoreSchema.php:99` sets no `foreign_key_constraints`; repo-wide `enableForeignKeyConstraints` → 0 hits). The harness these two files add is genuinely useful — its read-back assertion is the right pattern — but **two of its three claims are wrong.**

---

# 7. Gate counts, quoted

```
tests/Schema tests/Mirror tests/Ingest
  Tests: 665, Assertions: 24710, Failures: 1, Skipped: 2
  → 1) RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run

tests/Console tests/Backfill tests/Live
  OK (142 tests, 656 assertions)

phpstan -c phpstan.neon.dist --no-progress
  [OK] No errors

php bin/scan-credentials.php
  credential-guard: PASS with 2 receipted exposure(s) still reachable
  5191 files scanned … history scanned (672 of 672 commits present, object set COMPLETE)
  EXIT=0

php bin/standalone-smoke.php
  EXIT=0
```

The 2 skips are the opt-in MySQL live-engine gate and its `RepeatedEntityConvergesTest` sibling.

---

# 8. False or unsupported claims, with locations

**1. `tests/Schema/Mirror/FabricatedMediaKeyTest.php:32-34` — a TL fact contradicted by the file it cites.**
> "`grep -c '^messageMedia#' …` finds 19 constructors and **NOT ONE `id` parameter** between them" … "no per-media `id` in **any TL file in this repo**"

`api_full.tl:137` reads:
```
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```
`messageMediaStory` **does** carry a bare `id:int`. Field-level scan of all 19 constructors confirms it is the only one. The count 19 is right; the "no `id`" claim is **false**, and it is load-bearing — it is the stated reason `message_media_id` must come from the enclosing message. (The fix survives: a message still carries at most one `media`, so the peer coordinate remains a valid identity. The *justification* is what's wrong.)

Also in that docblock: the quoted command `grep -c '^messageMedia#'` returns **0**, not 19 — no constructor is named `messageMedia#<hash>`; the working form is `grep -c '^messageMedia'` → 19.

**2. `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:67-68`** — the same false claim: *"a pure union whose 19 constructors (`api_full.tl:124-142`) carry NO `id` parameter between them"*. Same defect.

**3. `src/Schema/Mirror/MirrorTableResolver.php:183-184`** — same: *"`MessageMedia` itself never carries (all 19 `messageMedia*` constructors in `api_full.tl:124-142` have no `id` parameter)"*. Same defect.

**4. `src/Schema/Mirror/MirrorFactWriter.php:382-386` — a "correction" whose diff does not exist.**
> "Two comments in this file said SQLite's SQLSTATE 'is `HY000` for every error it ever raises'. That is FALSE…"

The two comments were **never changed**. `grep -n HY000` still returns lines **254**, **313** (plus 1060, 1264, 1268, 1287, 1290, 1292), including the exact wording "its SQLSTATE is `HY000` for every error it ever raises" at :313. The file now contradicts itself: it asserts the old statement false while still asserting it.

**5. `src/Schema/Mirror/MirrorFactWriter.php:399-401` — three `file:line` citations off by two.**
```
MySqlConnection.php:80     → actual 82  (80 is the `*/`)
PostgresConnection.php:78  → actual 80
SQLiteConnection.php:60    → actual 62
```
(`Builder.php:4411` → 4411 ✓ `$exists = …->exists()`; `Connection.php:853` → 853 ✓ the `$exceptionType` assignment; `MySqlGrammar.php:426` → 426 ✓.)

**6. `7c8498c5` commit message — two unsupported claims.** *"pre-existing"* for a failure introduced by `737d095d`; and *"`…test_a_bare_sqlite_constraint_failure_still_raises` … now asserts something **stronger** than before"* — `7c8498c5` does not touch that file (`git show --name-only` lists 3 files, none of them it; its last commit is `234b1c8b`). Nothing was strengthened here.

**7. `src/Schema/Mirror/MirrorCatalog.php:177-185` — still stale, and D-002 flagged it.** Claims `test_a_table_whose_key_no_payload_can_fill_is_left_undeclared` "pins them as permanently unreachable" for `tf_message_medias` — but that table now *does* carry an edge, asserted by a test that exists (`MirrorDeclaredSourcesPlaceRowTest.php:475`). Not fixed.

**8. `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:469` — unmeasured number, and D-002 flagged it.** Docblock: *"**Two** tables now DO carry an edge"*; the `foreach` at :478 holds **one**. `737d095d` edited this very file and left it.

**9. Out of scope for this plan, found anyway — `tests/Mirror/BareDiscriminatorColumnTest.php:76-78`.** *"a test that waits for a `QueryException` would pass forever"* — inverted (it would **fail** forever). And sqlite *does* enforce `NOT NULL`; it is the **type** that is lax (`''` into `INTEGER NOT NULL` succeeds).

**All `/tmp/nf5-discover.log` citations check out** — line 1 is the `messages.getSavedDialogs, inserted:537` second writer, line 7 the first `page NOT stored`, line 110 the first `stored dialogs page`, line 158 carries the collision id. The "an ordering one sequential writer cannot produce" argument is sound.

---

# 9. The plan's three admitted gaps, as they actually stand

**"Does not make the mirror lossless."** Honestly labelled and, if anything, understated. Measured: **6 tables in the shipped schema carry a non-primary unique index** (`telegram_accounts`, `telegram_apps`, `tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`, `tl_user_bindings`) — none catalogued today, but on MySQL `on duplicate key update` would silently UPDATE the colliding row rather than raise, so the "gate added here is what will find them" hope does not hold on the prod driver. The gap is real; the mitigation named for it is weaker than stated.

**"Does not verify criterion D."** Correctly stated, and I confirm it **cannot** be verified by me: no Telegram contact, no `.env`, no `migrate:fresh`/`backfill`/`daemon`/`regenerate`. The honest substitute is a caveat, not a green light — the fix's own commit message concedes the live-MySQL convergence assertion runs *nowhere* in CI, and on **Postgres REPEATABLE READ the same window raises `40001 could not serialize access` instead of converging** (per D-002; I did not re-measure it and flag it as unverified).

**"`fkClues` / `PeerShapeTool` remain unverified."** Still unverified, and I found a concrete reason to doubt the `fkClues` half: the new UNIQUE arm is filed into a bucket **named** `foreign key` for a class of failure that is not one. The commit argues this honestly ("the bucket's NAME says foreign key, and a UNIQUE violation is not one. That wart is pre-existing… the alternative was a clue that exists in this file and nowhere else") — but "eight consumers name each bucket explicitly" also means **nothing distinguishes a duplicate from a genuine missing parent in the ledger**. A reader debugging a collision is directed at the foreign-key relationship. That wart is now load-bearing, not cosmetic.

---

## What I would fix, smallest first

1. `php bin/generate-relation-graph.php` + commit — clears the only red gate (one command).
2. Correct the three `api_full.tl:137` claims (`messageMediaStory#68cb6283` carries `id:int`) and the `grep -c` command that returns 0.
3. Either make the `HY000` correction at `MirrorFactWriter.php:382` real, or delete the section — a file that says "X is false" and then says X is worse than a stale comment.
4. Fix the three off-by-two vendor citations (`:80`→`:82`, `:78`→`:80`, `:60`→`:62`).
5. Re-word `MirrorDeclaredSourcesPlaceRowTest.php:469` "Two" → "One", and refresh `MirrorCatalog.php:177-185`.

I have **committed nothing and edited nothing** in the repository.
