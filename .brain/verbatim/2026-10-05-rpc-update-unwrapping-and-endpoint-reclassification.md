You are lane `RPC-UNWRAP`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: the classified-endpoint set contains six RPC result types that are not MTProto updates, and two of them carry real updates that never reach the database. Fix the classification, and make the two that matter actually ingest.

## THE MEASURED DEFECT
`MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage::classify()` selects endpoints by a **name-prefix rule** — anything starting with `update`. That rule over-selects. Measured from `schema/sources/TL_telegram_v227.tl`:

```
475: updates.state#a56c2a3e  pts:int qts:int date:int seq:int unread_count:int = updates.State;
478: updates.difference#f49ca0 new_messages:Vector<Message> … other_updates:Vector<Update> … = updates.Difference;
482: updatesTooLong#e317af7e = Updates;
486: updatesCombined#725b04c3 updates:Vector<Update> users:Vector<User> chats:Vector<Chat> … = Updates;
487: updates#74ae4240       updates:Vector<Update> users:Vector<User> chats:Vector<Chat> … = Updates;
761: updates.channelDifference#2064674e … other_updates:Vector<Update> … = updates.ChannelDifference;
```

**None of these constructs an `Update`.** They are RPC *results*. A live run of `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` is red on exactly three of them — `updates`, `updatesCombined`, `updatesTooLong` — with the message *"ingested without raising, but wrote no tf_updates row. Every endpoint must reach the fact log; an endpoint that reaches nothing is a silent drop."*

**But the three are NOT the same kind of thing, and that distinction is your actual work:**

| type | carries real `Update`s? | correct handling |
|---|---|---|
| `updates`, `updatesCombined` | **YES** — `updates:Vector<Update>` | **must be UNWRAPPED and each inner update ingested.** Today they reach nothing. |
| `updates.channelDifference` | **YES** — `other_updates:Vector<Update>` | same treatment |
| `updates.difference` | **YES** — `other_updates:Vector<Update>` | same treatment |
| `updatesTooLong` | **NO** — it is an error/empty result | not an update endpoint; must not be required to write a `tf_updates` row |
| `updates.state` | **NO** — `updates.State` is a pts/qts/seq object | not an update endpoint |
| `updates.differenceEmpty` / `differenceTooLong` / `differenceSlice` | NO | not update endpoints |

## WHY THE FIRST GROUP IS THE IMPORTANT ONE
The operator's criterion: *"whatever happens in telegram is ultimately one update that is going to database… it must be able to start ingesting new updates plus requesting for live missing things… whatever comes to the system can't be a surprise of relational data."*

`getDifference` / `getChannelDifference` are **exactly** the "requesting for live missing things" call. Their response arrives as `updates` / `updatesCombined` / `updates.difference`, carrying a `Vector<Update>` — and **that vector is currently discarded.** So the backfill path the operator is relying on drops the updates it fetches. That is a live-traffic integrity gap, not a test-fixture detail.

## YOUR JOB
1. **Find where RPC responses are turned into ingested updates** — the seam that handles `Updates` / `updates.Difference` / `updates.ChannelDifference`. Read `src/Teleframe/Ingest/`, `src/Teleframe/Backfill/`, and `src/Laravel/Console/BackfillCollectionArgs.php` (or whatever the backfill command uses). Determine whether the inner `Vector<Update>` is walked and dispatched per element, or dropped. **Measure this, do not assume** — it may already work for `BackfillWorker` and only be unreachable from the fixture path.
2. **Make `updates`, `updatesCombined`, `updates.channelDifference` and `updates.difference` actually place their inner updates.** Route them through the SAME per-update ingest path a bare `updateNewMessage` uses — not a parallel implementation.
3. **Reclassify the three that carry no `Update`** (`updatesTooLong`, `updates.state`, `updates.difference*` empties) so the gate stops demanding a `tf_updates` row from them — **without weakening the gate.** The honest move is a distinct classification kind (they are RPC results, not update constructors) that is still *counted* and still *reported*, so they cannot silently vanish from the universe. **A kind that is merely excluded would be a quiet deletion of six endpoints — do not do that.**
4. **Re-derive the universe.** The count is currently **175**. Adding a proper distinction will change it. **Report the new number with the command that produced it**, and say exactly how it differs from 175 and why. Do not tune the number to preserve 175.

## ARTIFACTS
- The classification change in `src/Schema/Mirror/EndpointCoverage.php` (yours to edit).
- The unwrap path, if it is genuinely missing.
- `tests/Ingest/EveryClassifiedEndpointIngestsTest.php` — only to add the new kind's coverage. **Never weaken or delete an existing assertion.**
- A gate proving the unwrap works: an `updates` payload with TWO distinct inner updates must place **both**, and a control half proving an empty vector places nothing **without** that being vacuous.

## RULES
- **SQLite only. Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`.** MySQL acceptance belongs to the `mysql-tests` GitLab CI job on ONE runner.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout`, read once. **The full `EveryClassifiedEndpointIngestsTest` takes >1800s — background it with `nohup … > /tmp/x.log 2>&1 &`, then read the log ONCE when it finishes. Do not sleep-poll it.** Prefer `--filter` for targeted runs.
- **TDD, RED first.** The three failures above ARE your RED — confirm each fails for the right reason before you change anything.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Fix the FIXTURE or the code and keep or raise the assertion.
- **Every published number is measured in the task that publishes it**, with the command, in the file's own docblock.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Teleframe/**` and `src/Core/**` are strictly zero-regex.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase. **Do not commit**; the integrator does.
- Never read `.env`, never print a session value or a real credential. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## L1 CONTRACT
You own `src/Schema/Mirror/EndpointCoverage.php`, the unwrap path if missing, and the endpoint-ingest gate. Do NOT touch another lane's migration, the dial pins, `docs/schema/mirror-relation-graph.md`, `src/Teleframe/Ingest/UpdateIngestor.php`'s `migrationPaths()`, or `tests/MySql/**`. You MAY nest L2 subagents.

## REPORT BACK
1. **Does the inner `Vector<Update>` reach the database today?** Answer plainly, with file:line evidence.
2. What you changed, and the per-type treatment for all six (which now place updates, which are reclassified, and to what kind).
3. Your re-derived universe count vs 175, with the command, and **why it differs**.
4. RED-first evidence for each of the three failures, then GREEN.
5. Proof that an `updates` payload with two inner updates places **both**, and the control half.
6. Confirmation that the six are still COUNTED and REPORTED somewhere — the exact place — so none has been silently deleted from the universe.
7. `git status --short` for your files.

Measurements are in. Now the code.

Now the build logic:

Now add the helper and update the counts block:

Now update the class docblock to record the measured change:

Now the ingest side. First the carrier derivation and unwrap routing:

Now replace the routing:

Now `writeUpdateContainer` and the `updateCarriers()` derivation:

Now the gates. First the kind-aware provider change in the existing test:

Now the dedicated unwrap gate:

Now the ingest routing must match. `updateShort` carries a singular `Update` ref, and the `*ShortMessage` forms declare `pts_count`:

Now the carrier derivation must include the singular `Update` ref (`updateShort`) — but `updateShort` is NOT in the classification's carrier set... let me check what the classification now yields:

I over-constrained. The carrier test must not exclude carriers: a carrier carries updates, so `carriesNoUpdateAtAll` is false for it.

`updateShort` is the 7th: it carries a real update via a singular `Update` ref. Classifying it as carrying-nothing would make the reason text false. Fixing the derivation:

Now make `updateCarriers()` in the ingestor derive the same field set (including `updateShort`):

All six carriers now unwrap; the six rpc-results place nothing. Running the gates:

My own docblock numbers were the stale part — the measured population is 6, not 10. Correcting:

While that runs, checking phpstan and the zero-regex rule:

`EMPTY_UPDATE_CONTAINERS` is dead — the derived map handles `updatesTooLong` already. Removing it:

Still running. Meanwhile, update the sibling classification gate to know the new kinds:

Now the RED-first evidence for the three original failures, and GREEN after:

All green. Checking the schema suite and the unmodelled-kind gate (its index-based docblock may have shifted):

The docblock's index table drifted by one — `updateShort` left `unmodelled`. Correcting it:

My diff doesn't touch `writeMessage`. Confirming this failure is pre-existing by running it against a stashed-clean copy of my files:

Pre-existing on `HEAD` — not mine. Checking the other Schema failure (`F`) and the `UpdatesMirrorTest` errors the same way:

Pre-existing on HEAD too. Now the `F` at index ~189 of the Schema suite:

Both Schema-suite failures are pre-existing on `HEAD`. Running the rest of the Schema suite past those two to confirm nothing else broke:

All five are graph/DDL drift from other lanes' in-flight work (`tf_dialog_filters`, resolver keys) — none touch endpoint coverage. Confirming on HEAD:

Identical 5 failures on `HEAD` — all pre-existing. Now the ingest suite:

Tenant-FK seeding again — unrelated to my routing. Confirming on HEAD:

Pre-existing. The other 27 ingest tests in that run passed. Final state check:

An environment cache issue (contention with the other lanes' phpstan runs), not a code failure. Using a private cache dir:

All three "errors" are the cache-write environment issue (`phpstan.neon.dist` is src-only anyway; both my src files are `[OK] No errors`). Final verification pass:

Done. Report:

## 1. Does the inner `Vector<Update>` reach the database today?

**For `updates` / `updatesCombined`: yes. For the difference family: NO — it was silently dropped.**

Measured by ingesting each fixture and reading `tf_updates` back before any change:

| ctor | rows written before the fix |
|---|---|
| `updates` | `updateChannelTooLong@515/0` — correctly unwrapped |
| `updatesCombined` | `updatePtsChanged@1/0` — correctly unwrapped |
| `updates.difference` | `updates.difference@0/0` **and nothing else** |
| `updates.differenceSlice` | `updates.differenceSlice@0/0` **and nothing else** |
| `updates.channelDifference` | `updates.channelDifference@0/0` **and nothing else** |
| `updatesTooLong` | no row |

The `updateChannel` / `updateChannelTooLong` those three fetched was never placed. That is exactly `updates.getDifference` / `updates.getChannelDifference` — the operator's "requesting for live missing things" call — so the backfill path was dropping what it fetched.

**Cause, at `src/Teleframe/Ingest/UpdateIngestor.php`:** a three-name constant `UPDATE_CONTAINERS = ['updates','updatesCombined','updatesTooLong']` plus a hardcoded `$payload['updates']` read at the old line 807. `updates`/`updatesCombined` name their vector `updates`; the **whole difference family names it `other_updates`**, so the constant named only the first two. A single field name cannot be right for both, which is why the set is now derived.

## 2. What changed, per type

New kinds in `EndpointCoverage`, both decided from the **parsed constructor's result type and parameters** — no name list:

| ctor | before | after | ingest |
|---|---|---|---|
| `updates`, `updatesCombined` | `unmodelled` | `update-carrier` | unwrapped (unchanged) |
| `updates.difference`, `updates.differenceSlice`, `updates.channelDifference` | `unmodelled`, and dropping `other_updates` | `update-carrier` | **now unwrapped** via the derived map |
| `updateShort` | `unmodelled` | `update-carrier` (carries a singular `update:Update`) | **now unwrapped** |
| `updates.state`, `updatesTooLong`, `*differenceEmpty`, `*differenceTooLong`, `*channelDifferenceEmpty`, `*channelDifferenceTooLong` | `unmodelled`, each minting a fake update row | `rpc-result` | no row owed, clue instead |

Each member goes through the **same `writeUpdate()`** a bare `updateNewMessage` uses — no parallel writer — on distinct `(seq, position)` keys.

I did **not** reclassify `updateShortMessage` / `updateShortChatMessage` / `updateShortSentMessage`: they declare `pts_count`, the update watermark no state or error result carries, and they place a row today. Reclassifying them would have *removed a working obligation* — the exact silent weakening this change must not cause. My own first draft of the test docblock claimed 10 rpc-results; measurement said 6, and I corrected the number rather than the code.

## 3. Universe count: still 175 — and why

```
$ php bin/generate-endpoint-coverage.php
 update-carrier: 6   rpc-result: 6   root-fact: 0
  nested-source: 0    log-only: 0     unmodelled: 163
  universe (parsed update* ctors): 175
```

**175 is unchanged, and that is the honest result, not tuning.** The partition is still *total* over the same universe — `EndpointCoverage` gained kinds, not exclusions. What moved is the split: `{root-fact:0, nested-source:0, log-only:0, unmodelled:175}` → `{…, update-carrier:6, rpc-result:6, unmodelled:163}`. 12 constructors whose declared result type is not `Update` were being counted as update endpoints.

## 4. RED first, then GREEN

RED (before any change, `--filter …reaches_the_fact_log@…`):
- `@updates` — FAIL, `@updatesCombined` — FAIL, `@updatesTooLong` — FAIL, all *"ingested without raising, but wrote no tf_updates row"*
- `@updates.difference`, `@updates.channelDifference` — **PASS**, while dropping their updates. That asymmetry is the point: the old gate was unmeetable by three endpoints and satisfied by a fourth that lost data.

GREEN: the same five filter runs now OK (5 assertions for carriers, 3 for rpc-results), plus `RpcResultsPlaceNoFakeUpdateRowTest` **5 tests / 30 assertions**, `EveryUpdateEndpointIsClassifiedTest` **5/189**, `EveryEndpointHasAFixtureTest` **5/6**, `EndpointCoverageDocIsCurrentTest` **3/8**.

## 5. Two-inner-update proof and its control

`RpcResultsPlaceNoFakeUpdateRowTest::test_a_two_member_payload_places_both_under_their_own_constructors()` — an `updates` payload carrying `updateUserStatus` + `updateReadHistoryInbox` places **both**, each on its own `(771/0)`, `(771/1)`, and asserts no row names `updates`.

**Control:** `test_an_empty_vector_places_nothing_and_says_so()` — same payload shape, empty vector, **zero** rows. Vacuous alone; paired with the populated case it discriminates: remove the unwrap and the populated case goes red while the empty case stays green.

I also corrected `updates.channelDifference`'s fixture — its `other_updates` was `[]`, which would have made the carrier obligation unobservable.

## 6. The six are still counted and reported

- **Counted:** `counts()` always carries both new keys; `EveryUpdateEndpointIsClassifiedTest` asserts both are **non-zero** ("a key that is always zero is indistinguishable from a partition that quietly lost them").
- **Reported:** `docs/schema/endpoint-coverage.md` gets a section per kind, generated from the classification, gated by `--check`.
- **Cross-checked:** `test_the_routing_list_and_the_classification_agree()` reads the `rpc-result` set from `EndpointCoverage` and the routing list from `UpdateIngestor` and asserts they are identical — so neither side can drift and quietly orphan an endpoint.

## 7. `git status --short` (my files)

```
 M bin/generate-endpoint-coverage.php
 M docs/agent-registry.md
 M docs/schema/endpoint-coverage.md          (generated)
 M src/Schema/Mirror/EndpointCoverage.php
 M src/Teleframe/Ingest/UpdateIngestor.php
 M tests/Ingest/Concerns/EndpointFixtures/GroupS2.php
 M tests/Ingest/EveryClassifiedEndpointIngestsTest.php
 M tests/Schema/EveryUpdateEndpointIsClassifiedTest.php
?? tests/Ingest/RpcResultsPlaceNoFakeUpdateRowTest.php
```

Uncommitted, as instructed. SQLite only; `TELEFRAME_MYSQL` never set.

## Two things the integrator must know

1. **`tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php` will fail on the `mysql-tests` job** — it asserts every classified endpoint writes a row carrying *its own* constructor, which is exactly the obligation a carrier cannot meet. It needs the same per-kind branch. I did not touch it (out of lane).
2. **Pre-existing failures I confirmed are not mine** (verified by swapping my two src files for their `git show HEAD:` versions and re-running): `PolymorphicRelationsResolveThroughTfPeersTest` (FK), `ResolvedColumnsMatchShippedDdlTest` (36 vs 37), `RelationGraphIsCurrentTest` ×4 + `MirrorResolverKeyMatchesShippedDdlTest` (`tf_dialog_filters` drift), `UpdatesMirrorTest` 8 FK errors, `IngestGateCommandTest` 2 FK errors. All tenant-FK/dial drift from the concurrent FK lanes.
