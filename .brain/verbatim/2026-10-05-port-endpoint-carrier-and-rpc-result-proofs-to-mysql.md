You are lane `MYSQL-CARRIER`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: close the last gap between the SQLite and MySQL endpoint lanes, so the operator's criterion is proven **on the engine that matters**.

## WHY YOU EXIST — the exact remaining gap
The dial now migrates on MySQL (55 files, 271 tables, 476 FKs, `foreign_key_checks=1`) and `tests/MySql` runs **60 tests / 2236 assertions / 2 failures**. Both remaining failures are the same root cause:

`tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` asserts every classified endpoint writes a row **carrying its own constructor name**. But `RPC-UNWRAP`'s classification (`838025af`) introduced two kinds, and **the MySQL mirror has no branch for either**:

- **`update-carrier` (6)** — `updates`, `updatesCombined`, `updateShort`, `updates.difference`, `updates.differenceSlice`, `updates.channelDifference`. Each carries a `Vector<Update>` and, once unwrapped, places rows under the **inner** constructors' names. So "a row named `updates`" is an obligation a carrier **cannot** meet — and must never fake.
- **`rpc-result` (6)** — `updates.state`, `updatesTooLong`, and the `*differenceEmpty` / `*differenceTooLong` / `*channelDifferenceEmpty` / `*channelDifferenceTooLong` variants. These carry **no** `Update` at all and owe **no** row. They should place nothing **and say so**.

**The SQLite gate already has this branch. The MySQL mirror needs it ported.** Read `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` and `tests/Ingest/RpcResultsPlaceNoFakeUpdateRowTest.php` for the per-kind structure, then port that *shape* to the MySQL lane.

## THE OPERATOR'S CRITERION, WHICH IS WHAT THIS PROVES
> *"whatever happens in telegram is ultimately one update that is going to database… whatever comes to the system can't be a surprise of relational data."*

`getDifference` / `getChannelDifference` are exactly "requesting for live missing things". Their response arrives as `updates` / `updatesCombined` / `updates.difference` carrying a `Vector<Update>` — and on MySQL that vector currently reaches nothing. **This is the last known place where the operator's own live-backfill path loses data on the truth engine.**

## WHAT TO DO
1. **Port the per-kind branch** to `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php`, derived from `EndpointCoverage` — **never a transcribed name list**. If the two lanes can share a helper so the SQLite and MySQL proofs cannot drift, that is strictly better than duplicating the branch; a shared seam is the right answer here because the classification is the single source of truth and a copied branch is a second copy of the DDL-independent logic that will rot.
2. **Assert each kind's obligation correctly**, and prove each is non-vacuous:
   - `update-carrier`: a two-member payload places **BOTH** inner updates, each under **its own** constructor name, on distinct `(seq, position)` keys — and **no row names the carrier**.
   - `rpc-result`: places **zero** rows. Vacuous alone, so pair it with the carrier case: remove the unwrap and the carrier case goes red while the rpc-result case stays green. Say so in the test.
3. **Keep the MySQL-only properties MySQL-only.** These are the reason the track exists and SQLite cannot express them: **1452** read from `$e->errorInfo[1]` (the DRIVER slot, never SQLSTATE), **3780** (FK column width), **6125** (parent key not unique), **1059** (name > 64 chars), **1170** (TEXT in a PRIMARY KEY). A round-trip read-back is also MySQL-relevant: a non-strict mode would silently truncate, and SQLite cannot express that either.
4. **A control half per negative assertion** — the same operation on a path where the constraint is absent must behave differently, or the assertion proves nothing.
5. **Report the honest result.** Getting both lanes to agree on the SAME pass/fail counts is the deliverable. **If something still fails, name it with its driver code.** Do not fake green, do not `markTestSkipped`, do not weaken an assertion to reach it.

## ⚠️ YOU ARE THE ONLY LANE THAT MAY TOUCH MySQL
Do not spawn subagents that touch MySQL, and do not run two MySQL suites at once — ten lanes rebuilding a schema against one server is what got a previous wave stopped. Use `TELEFRAME_MYSQL_DATABASE=teleframe_carrier`.

**THE HARNESS IS ALREADY FIXED — use it, do not undo it.** `5118b216` migrates **once per process** behind a fingerprint sentinel, so the whole suite runs in ~70s instead of 96 minutes. If you find yourself waiting many minutes, something is wrong: check first whether the sentinel stamped. A **failed** migration never stamps it, so every test silently rebuilds — that failure mode is recorded in `docs/agent-registry.md` under the conditional-sentinel entry.

**NEVER poll a log waiting for a run.** Foreground with a bounded `timeout`, read once. Exit 124 is a NAMED failure you report.

## BOUNDARIES
- **You own** `tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php`, plus a shared helper **only if** extracting one genuinely reduces drift. You may **read** `src/Schema/Mirror/EndpointCoverage.php`, `src/Teleframe/Ingest/UpdateIngestor.php` and `tests/Ingest/EveryClassifiedEndpointIngestsTest.php`.
- **Do NOT edit** `src/` (report defects there precisely — file:line, what, what it costs), any migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/Ingest/**` (the SQLite lane's owner).
- **Do not `git commit`** — the integrator does.

## OTHER RULES
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Fix the FIXTURE and keep or raise the assertion, recording why in its docblock.
- **Every published number is measured by you, with the command**, in the file's own docblock. Never transcribe a count from a plan or another lane's report — including the 6/6/12/6 figures above, which are starting points to re-derive.
- Never `git add -A`, `git stash`, force-push, or rebase — lanes share this worktree.
- **Never read `.env`, never print a session value or a real `access_hash` or a real DB password.** Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `tests/` may use regex; scratch scripts go in `/tmp`.
- **The host is under pressure** — `/` was at 93-98% and RAM tight. Keep scratch small and clean up your own `/tmp` artefacts. If a measurement of yours looks impossible, suspect the host before you trust it, and say so.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **The honest result of both endpoint lanes after your change** — SQLite and MySQL counts side by side, with commands.
2. Whether you extracted a shared seam or duplicated the branch, and why.
3. The carrier proof (two inner updates, both placed under their own names, no row naming the carrier) and the rpc-result proof (zero rows), plus **why the pair is non-vacuous**.
4. Any MySQL-only property you newly exercised (1452 / 3780 / 6125 / 1059 / 1170 / truncation), with the driver code read from `$e->errorInfo[1]`.
5. Every control half and what it discriminates.
6. Anything still failing, named, with its driver code.
7. Any defect in `src/`, named precisely.
8. `git status --short` for your files.

I'll start by reading the key files to understand the current state.

Now let me measure the classification directly (no MySQL needed).

Baseline measured: **4 tests / 180 assertions / 2 failures**. Now let me check autoload rules before designing the shared seam.

PHP 8.3, sentinel stamped (55 migrations, 271 tables). Now the shared seam:

Before writing assertions I must **measure** the actual driver codes rather than trusting the prose:

Several prose figures did **not** reproduce. Re-probing 1059/6125/3780 carefully:

My probe had a bug — it returned after the first successful statement, so the two-statement results were meaningless. Redoing:

Now the rewritten MySQL lane file:

Now run the MySQL lane:

Two real findings. Fixing the truncation guard (my own error) and a genuine bug my member walk introduced:

Green. Now let me prove the new assertions actually **bite** — a mutation probe against the live engine (temporary file, deleted after):

All three probes fail as designed — the assertions bite. Cleaning up and running the full MySQL suite:

Full MySQL suite green. Now the SQLite endpoint lanes:

Confirmed a **pre-existing SQLite-lane defect** that my shared seam already fixes. Getting exact locations and verifying I broke nothing else:

`ShardPartitionTest` fails — I need to know whether I caused it:

Pre-existing at HEAD — not mine. Restoring:

Adding the measured receipt and the seam-adoption note to my file's docblock:

Done. Report:

## 1. Both endpoint lanes, honest result

| lane | command | result |
|---|---|---|
| **MySQL endpoint lane** (mine, after) | `TELEFRAME_MYSQL=1 TELEFRAME_MYSQL_DATABASE=teleframe_carrier vendor/bin/phpunit --no-coverage tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` | **OK (12 tests, 806 assertions)** — was `Tests: 4, Assertions: 180, Failures: 2` |
| **Whole MySQL track** | same env + `--testsuite MySql` | **OK (68 tests, 2915 assertions)**, 6m14s — was 60 / 2236 / 2 failures |
| **SQLite rpc-results lane** | `vendor/bin/phpunit --no-coverage tests/Ingest/RpcResultsPlaceNoFakeUpdateRowTest.php` | `OK (5 tests, 30 assertions)` |
| **SQLite endpoint lane** | `vendor/bin/phpunit --no-coverage tests/Ingest/EveryClassifiedEndpointIngestsTest.php` | `Tests: 177, Assertions: 385, Failures: 1` (21m35s) |

Re-derived, not transcribed: `{"update-carrier":6,"rpc-result":6,"root-fact":0,"nested-source":0,"log-only":0,"unmodelled":163}`, sum 175. Sentinel stamped (`55-babe8cc4fe093145`, 271 tables) — the 68-test track finished in 6m14s, not 96 minutes.

**The one remaining failure is in the SQLite lane, not the ingestor** — see §6. The counts do not yet agree because I may not edit `tests/Ingest/**`.

## 2. Shared seam, not a copied branch

New `tests/Concerns/AssertsEndpointInsertObligations.php` — neutral directory, neither lane's. It holds the one copy of the per-kind branch (map kind→obligation, `carrierMembersOf()`, `assertCarrierUnjectionDischarged()`'s three branches). My file supplies only the two engine-specific primitives, `hasEndpointFactRow()` and `countEndpointFactRows()` — the same two queries on both engines.

**The seam found a real bug the duplicated branch would have hidden.** My first member walk filtered on `str_starts_with($name, 'update')`. The sweep reported it faithfully:

> `updates.difference is an update-carrier whose carried vector held updates.state, but no tf_updates row carries that member's constructor.`

`updates.state` *starts with* `update` — it is an `updates.State` RPC result, not a carried update. Fixed by requiring the node to be classified **and not** one of the two RPC-result kinds, read from `EndpointCoverage` rather than a name rule.

## 3. Carrier and rpc-result proofs

**Carrier** (`test_a_two_member_carrier_places_both_under_their_own_constructors_on_mysql`) — carrier, its vector field name, and both members are all *selected by rule*. The field name is read off the fixture because three of six carriers name their vector `other_updates` and three name it `updates`. Two members placed, each under its own constructor; `assertSame(2, count)`; no row names the carrier; and the two land on **distinct `(seq, position)`** read back off the engine — `seq=771`, positions `0` and `1`.

**rpc-result** — derived as "first classified `rpc-result` with a fixture"; asserted to map to the owes-nothing obligation, to name no table, to return a null root, and to place **zero** rows.

**Why the pair is non-vacuous** — proved empirically, not argued. A temporary mutation probe (created, run, deleted) poisoned the real engine after real ingests; all three poisons were caught:

- mint a row naming the carrier → the no-carrier-row half fired
- delete the carried member → *"the carrier was STORED instead of being unwrapped, so the real updates it fetched were dropped"*
- give an rpc-result a row → *"An endpoint owing nothing must place nothing AT ALL, not a mixture"*

→ `Tests: 3, Assertions: 11, Failures: 3`. Remove the unwrap and the populated case goes red while the empty-vector and rpc-result cases stay green. Also: `assertNotEmpty` on the member list runs **before** counting, and the sweep asserts every obligation branch is populated, so a classification that emptied a branch fails loudly instead of going quiet.

## 4. MySQL-only properties newly exercised

Every code measured by me first (`php` probe against a throwaway database), read from `$e->errorInfo[1]` — never SQLSTATE, since 6125/3780 both arrive as generic `HY000`:

| code | shape | in the suite |
|---|---|---|
| **1170** | `constructor TEXT NOT NULL` joined to the PRIMARY KEY | new |
| **1059** | 65-character identifier (boundary: **64 accepted, 65 refused**) | new |
| **6125** | FK onto a non-unique parent column | new |
| **3780** | `BIGINT UNSIGNED` child onto an `INT` parent | new |
| **1406** | over-long value in a strict session | new — **not in any prose figure; found by measuring** |
| **1452** | tenant orphan, every endpoint | extended to the per-obligation partition |

1170 grounds the carrier proof specifically: `tf_updates.constructor` is `text` (measured on the executed dial), which is *why* the fact log is keyed `(account_id, seq, position)` and members are told apart by key position, not by a text key.

## 5. Control halves, and what each discriminates

| control | discriminates |
|---|---|
| 1452 gate ↔ `foreign_key_checks=0` orphan **lands** | session actually enforces, vs. a permanently permissive harness |
| empty carrier vector ↔ two-member vector (same code path) | "the unwrap works" vs. "the unwrap has nothing to do" |
| carrier under a fabricated tenant leaves **0** rows ↔ same payload seeded places **2** | InnoDB rollback of a 2-row write vs. a partial vector kept |
| 1170: numeric PK table **accepted** | one key member changed, not the table's shape |
| 1059: **64**-char identifier **accepted** | a boundary, not "long names are rejected" |
| 6125: parent column made **UNIQUE** — accepted | the unique parent key, not the FK's existence |
| 3780: `BIGINT UNSIGNED` on **both** sides — accepted | signedness, not column presence |
| 1406 strict ↔ same value/same column with strict removed → lands **truncated to 255** | that strictness is the cause — and this is what makes the pre-existing round-trip assertion non-vacuous, which it previously was not |

## 6. Still failing, named

1. **`tests/Ingest/EveryClassifiedEndpointIngestsTest.php::test_every_classified_endpoint_reaches_the_fact_log@updateShort`** — SQLite lane, **no driver code** (a PHPUnit assertion, not an engine refusal). `assertCarrierUnwrapped()` at `:474-477` only inspects `array_is_list($value)` fields; `updateShort` carries a singular `update:Update` **ref** (`EndpointFixtures/GroupS2.php:139-143`, field `update`), so the walk reads zero members and `assertNotEmpty` at `:483` fires. The ingestor is fine — the shared trait reads `updatePtsChanged` from it correctly. Not fixed by me: that file is the SQLite lane's. **The fix is already written** — `use AssertsEndpointInsertObligations`, delete the private methods at `:470`, `:523`, `:544`, delegate to `assertEndpointObligationIsDischarged()`. Recorded in my docblock.
2. **`tests/Concerns/ShardPartitionTest::the_shards_are_a_total_and_disjoint_partition_of_the_suite`** — `FAILURES! Tests: 5, Assertions: 53, Failures: 1`. **Pre-existing, not mine**: I re-ran it with my trait file moved out of the tree and my test file restored from `git show HEAD:` — identical failure. Cause: untracked `tests/Schema/FidelityAuditIsCurrentTest.php` from another lane; its 4 tests are in no CI shard.

## 7. Defects in `src/`

**None found.** No `src/` file was edited. The `EndpointCoverage` classification and `UpdateIngestor` unwrap were correct on both engines for all 12 non-own-row endpoints.

## 8. `git status --short`, my files

```
 M tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php
?? tests/Concerns/AssertsEndpointInsertObligations.php
```

`docs/agent-registry.md` (1 insertion), `bin/audit-fidelity.php`, `docs/schema/fidelity-audit.md`, `tests/Schema/FidelityAuditIsCurrentTest.php` are other lanes'. Nothing touched in `src/`, migrations, `.gitlab-ci.yml`, `phpunit.xml.dist`, `docs/schema/`, or `tests/Ingest/`. Not committed. All 12 DDL probes drop in `finally` — verified 271 tables after the full track, 0 leaked, probe database dropped, `sql_mode` unchanged, `/tmp` scratch removed.
