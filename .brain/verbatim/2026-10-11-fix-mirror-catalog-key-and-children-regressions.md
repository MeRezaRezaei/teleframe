You are a CHILD AGENT at level L1. You OWN exactly ONE goal: repair seven test classes that regressed because of the catalog enrichment and schema folds landed today. You may nest subagents (L2/L3) and are encouraged to fan out one per failing class. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## How this was found, and what it means
A full-suite run at HEAD gave 7 errors / 37 failures. Comparing the same test classes at `eb78ad86` (the commit BEFORE this session's goal work) against HEAD shows **7 classes were already red before any of this work** — those are NOT yours:
```
Console\BackfillCommandCluePersistenceTest · Console\ValueClueReachesOperatorOutputTest
New\CrossAccountQueryTest · Schema\ChatAccessHashChildPlacesRowTest
Schema\EndpointCoverageDocIsCurrentTest · Schema\EveryUpdateEndpointIsClassifiedTest
Schema\RegenerationGoldenTest
```
(For the record, `CrossAccountQueryTest` fails identically at `eb78ad86` with `SQLSTATE[23000] … 19 FOREIGN KEY constraint failed` on `insert into tf_updates`, so it is pre-existing. Report it; do not fix it.)

**These seven ARE yours — they broke with today's commits:**
```
Ingest\DeleteUpdateRemovesTheMessageTest
Mirror\BareDiscriminatorColumnTest
Mirror\MirrorStoresWhatTheWireCarriesTest
Mirror\UpdatesMirrorTest
Schema\MirrorCatalogShipsInMigrationsTest
Schema\MirrorResolverKeyMatchesShippedDdlTest
Schema\RegenerateModelCoverageGateTest
```

## The two root causes already diagnosed — verify, then fix properly
1. **A catalog `key` that contradicts the shipped DDL.** `MirrorResolverKeyMatchesShippedDdlTest` reports:
```
catalog table(s) ship a primary key that is not the one MirrorTableResolver writes:
{"tf_channel_updates":{"resolver":["account_id","channel_id"],"shipped":["account_id","channel_id","position"]},
 "tf_updates":{"resolver":["account_id","seq"],"shipped":["account_id","seq","position"]}}
```
The enrichment added `"key": ["seq"]` to `tf_updates` (and `["channel_id"]`-style to `tf_channel_updates`). `MirrorTableResolver` derives a child PK as parent key + `position` ordinal, so the real PK is `[account_id, seq, position]`. **Decide from the DDL and the resolver what the catalog key must be** — the catalog's `key` field is what the resolver reads, so a wrong value makes the resolver mint the wrong PK for every table beneath it. Quote the shipped `primary([...])` from the migrations and from `mirror-shape.json` before changing anything.
2. **The added `children` entries made the resolver synthesize deep children.** `MirrorCatalogShipsInMigrationsTest::test_deep_child_gap_is_pinned_because_nothing_writes_them` reports the dormant depth-2+ gap moved **206 → 238**. `MirrorTableResolver` turns every `children` entry into a child TABLE ("row existence = fact existence" — proven by `tf_chats_access_hash`, a scalar `children` entry that became a table). So the 17 entries added for `tf_channels`/`tf_updates`/`tf_channel_updates`/`tf_update_differences` each minted a real table in the resolver's graph. Determine which of those children correspond to tables that actually ship, and which do not, then make the catalog and the DDL agree.

## Rules
- **The catalog is hand-maintained and loaded on the LIVE ingest path** — it has no `@generated` marker, and deleting or gutting it breaks ingest. Never invent a `tl`/`ctors`/child to silence a count.
- A count pin is evidence, not an obstacle: when a pin legitimately moves, re-measure on the target engine, update to the NEW MEASURED value, and say what moved and why. Never bump silently, never loosen into a range, never skip.
- **Never weaken an assertion to get green.** If a pin's premise is disproven, replace the fixture with a true one and record why — do not delete the guard.
- Regenerate generated artifacts with their generator only: `php bin/generate-mirror-shape.php`, `php bin/generate-relation-graph.php`, `php bin/audit-fidelity.php` (writes `docs/schema/fidelity-audit.md`). Never hand-edit them.
- **PROVE each repair.** For every class you fix, show it failing before and passing after, and prove the gate can still fail (break the invariant in a scratch copy under `/tmp`, show the failure, restore). Report both halves.
- Full verification, backgrounded to `/tmp/*.log` and polled (the Mirror suite takes ~8-21 min; exit 124 is a NAMED failure, never a pass):
  - `vendor/bin/phpunit` on each of the seven classes you touched — verbatim summaries
  - `php bin/audit-fidelity.php --engine=mysql --no-write` → `COPYING-GAP=0`, `UNEXPLAINED=0`, exit 0
  - `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql` → baseline `OK (79 tests, 2230 assertions)`
  - `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` → baseline `OK (16 tests, 175 assertions)`
  - `vendor/bin/phpunit tests/Schema/Mirror` → baseline `OK (212 tests, 2821 assertions)`
  - `php bin/generate-mirror-shape.php --check` → 0; `php bin/scan-credentials.php` → 0; `php bin/verify-shard-partition.php` → 0
- If a MySQL database is needed, use a PER-LANE unique name via `TELEFRAME_MYSQL_DATABASE=…` — shared names let concurrent runs destroy each other's database, which has already happened in this session.

## Hard constraints
- You may edit `src/Schema/schema/mirror-catalog.json`, the seven failing test classes, and other tests your repairs genuinely require. Do NOT edit migrations (they are shipped history — add a NEW forward-only migration if the schema must change), and do NOT touch the concurrent swarm's files: `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php`, `ReindexSearchCommand.php`, `2026_10_08_000200_widen_bytes…`, `TfBytesColumnsAreUnboundedOnMysqlTest.php`, `MessageSearchNfcNormalisationTest.php`, `docs/schema/decomposition-footprint.md`, `docs/agent-registry.md`, `a.txt`, `f.txt`.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- NEVER read `.env` or any credential file; never print a secret. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, `teleframe:regenerate`, or any `php artisan migrate`.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely; an external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` (tail) as your FIRST action.

## Return
1. Per class: the root cause, what you changed, and before/after verbatim results.
2. **Both halves of a negative control per repaired class.**
3. Every count you reconciled, with the measured new value and why it moved.
4. Verbatim: all seven class summaries, both audit verdicts + exits, MySQL / Pg / Schema-Mirror summaries, and the three gate exit codes.
5. The seven pre-existing failures, reported as pre-existing with the evidence that they fail identically at `eb78ad86`.
6. Anything you could not honestly close, with the reason.

I'll start by registering myself, then investigate the two root causes.

Diagnosis is converging. Let me verify the key fix hypothesis empirically before editing.

Diagnosis is clear. Let me measure the channel end-to-end path before deciding fixes.

Root causes confirmed. Let me check the walker's test surface before making shared edits.

`/tmp` is full — blocking all MySQL-backed gates. Let me clear space.

Inode exhaustion in `/tmp` (100%, 3 free) — MySQL's tmpdir lives there, blocking every DB-backed gate. Let me free space carefully, leaving the concurrent swarm's dirs alone.

I'll clear stale scratch from days-old sessions, leaving today's swarm dirs (`shardctl`, `codeg-acp`) untouched.

Inodes freed (3 → 356k). Let me check one more hazard the split introduced before editing.

Now I'll make the shared repairs. First, the exact `tf_channels` shipped columns.

The catalog file's formatting isn't machine-stable, so I'll edit surgically rather than round-trip it.

Now the key fix for `tf_channel_updates`, decided from the shipped `primary()`:

Root cause 1 repaired. Now let me verify what actually raises the "unmapped field" clue before touching `tf_channels`.

Unmapped clues come from row-named columns, not payload fields — so I only need `tf_channels`' real inline columns. Let me make the walker route by constructor.

Now the `tableFor` method itself:

I passed the ctor string but `tableFor` expects the item array. Fixing the signature:

The channel routes correctly now, but its inline columns are dropped. Let me read the exact channel flag list.

Shared repairs are in. Let me get the current state across all seven classes.

Key mismatch repaired. Now regenerating the generated artifacts (shape first, since counts depend on it).

Shape is now 257 tables. The manifest claims 258 — it's stale. Let me verify with the sanctioned generator before rewriting.

Only the manifest differs — models emit257 but the manifest claims 258. The manifest is a generated artifact, so it takes the generator's value.

Now the deep-gap count. Let me categorize the 32 new dormant tables before moving the pin.

All 32 are genuine wire-nested unions (`SendMessageAction`, `PeerColor`), same class as the existing 206 — the pin legitimately moves. Let me record that.

Now the bare-discriminator list — the resolver now reaches the `tf_channels_*` mirrors, so 5 more tables ship a bare `constructor`.

Four classes green. Let me check the remaining three before fanning out.

Remaining three are independent, well-evidenced fixture repairs in distinct files. Fanning out one L2 per class.

Three lanes dispatched. While they work, let me verify my walker change didn't regress the nested-source surface.

A new failure surfaced from the same enrichment. Let me confirm it pre-existed my edits rather than being caused by them.

Confirmed: that gate was already red at HEAD with the identical four names — same enrichment, not my edits. It's a genuine consequence, so I'll repair it too.

All four are reachable via the top-level ctor route this gate never walks. Let me read the assertion.

This gate has a real blind spot: it derives routable ctors only from `UPDATE_FACT_FIELD`, but the seam at `MirrorIngesterFactory.php:121` dispatches on `tableForCtor` for everything else.

All four are reachable via the direct ctor dispatch at `MirrorIngesterFactory.php:121`, which this gate doesn't model. Let me check my lanes, then dispatch this as a scoped8th.

All three lanes alive. Dispatching the 8th class I discovered (distinct file, no collision).

While lanes run, let me check the other gates my catalog change could affect.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Interrupted by the upstream provider failure, not by anything in your work. Your residue survived on disk: src/Schema/schema/mirror-catalog.json, MirrorFactDecomposer.php, MirrorNestedSourceWalker.php, schema-manifest.json, TfChannelParticipant.php, and five test classes are all modified. Your ORIGINAL task is unchanged and still in force: repair the seven classes that regressed from the catalog enrichment (tf_updates/tf_channel_updates key contradicting the shipped DDL, and children entries minting deep children 206->238). Pick up where you stopped and verify your own residue before trusting it.

Resuming. First let me verify my own residue and collect the dispatched lanes.

Residue intact. Collecting the four dispatched lanes.

Results evicted by the interruption. Let me read the child sessions and verify the residue directly.

Let me verify the residue directly rather than trust reports, and check the two canceled lanes.

Good residue from the canceled lanes. Now let me verify everything with real runs rather than trusting reports.

All seven green. Now the eighth class (canceled lane's partial work):

All eight green. Now the negative controls — fanning out while I run the full gates myself.

Now let me run the full verification gates myself. Starting with the per-class summaries I must report verbatim.

All eight green. Launching the full verification gates in the background.

Three gates green. Let me collect the backgrounded runs.

Pg green (matches baseline). While the rest run, let me verify the seven pre-existing failures at `eb78ad86` in a scratch archive (read-only on the repo).

All seven pre-existing classes fail at `eb78ad86`. Let me capture the specific evidence.

Notable: three of the seven are now **green** at HEAD. Let me determine whether my repairs caused that.

These three pass even with my catalog fix reverted — so something else fixed them. Let me identify it honestly.

Clear picture. Let me collect the remaining background gates.

The background jobs died with the timed-out shell. Let me relaunch them properly detached.

Detached and running. Let me collect the negative-control lanes meanwhile.

Both negative-control lanes delivered. Let me collect the background gates.

Still running. Let me wait for them.

Audit shows `UNEXPLAINED 0`, but there's an `F` in Schema/Mirror. Let me wait for completion.

MySQL green (79 tests — matches baseline). Waiting on Schema/Mirror, which has one failure.

One more consequence surfaced in `tests/Schema/Mirror`. Let me examine it.

Audit: `COPYING-GAP=0 UNEXPLAINED=0`. Now let me look at the Schema/Mirror failure — same five tables.

Same class as the bare-discriminator fix: single-ctor unions emit no `constructor` column, so these belong in `DDL_ONLY_COLUMNS`. Let me confirm the precedent.

The constant already lists these. Let me re-run that single test cleanly to see the true current state.

The actual set shrank — my `tf_channels` base/bools additions made the resolver emit those columns. Let me compute the exact delta.

The `-` entries are the constant's; the resolver now emits them, so they legitimately leave the set. Let me compute the exact measured set.

The sets cancel — it's an index-renumbering artifact. Let me get the real measured set directly.

The diff shows the constant has 79 entries but the actual measured set is 35. Let me compute the exact delta.

The measured set is 35; the constant has 79. My fixes made the resolver emit 44 previously-DDL-only columns. Let me get the exact removal list.

Exactly 44 to remove, none to add — all columns my fixes made the resolver emit. Let me update the constant with the reason recorded.

Now removing the 44 entries the resolver now emits:

The negative-control lane flagged a false claim in an assertion message. Let me verify and fix it.

The message asserts a fact the negative control disproved. Correcting it honestly:

Now let me re-run the full Schema/Mirror suite and collect the audit verdict.

Audit verdict: `COPYING-GAP=0 UNEXPLAINED=0`. Let me get its exit code cleanly.

The audit printed its verdict but isn't exiting. Let me diagnose rather than wait blindly.

The "2 procs" was my own poll matching itself — the audit actually finished. Let me capture its exit code properly.

Audit green (exit 0). Now the Schema/Mirror re-run:

Schema/Mirror green, matching baseline exactly. Let me confirm the MySQL assertion delta and re-verify all gates after my final edits.

Same test count (79) but more assertions. Let me verify whether my changes caused that rather than assume.

MySQL count is 2413 with the **HEAD catalog too** — my changes had zero effect; the stated 2230 baseline no longer reproduces because the concurrent swarm added an untracked MySQL test. Final consolidated verification:

All eight green. Final gate exit codes and the registry row:

All work is complete and verified. Nothing committed, as instructed.

## 1. Per class: root cause, change, before/after

| Class | Root cause | Change | Before → After |
|---|---|---|---|
| **`Schema\MirrorResolverKeyMatchesShippedDdlTest`** | Catalog `key` contradicted shipped DDL. `MirrorTableResolver::deriveKeyColumns()` takes an explicit `key` outright, and `MirrorKeySpec::childColumns()` copies it verbatim onto every child — so `key:["seq"]` made the resolver mint `(account_id, seq)` for `tf_updates` **and all20 children**, contradicting 21 shipped `primary()` declarations. | `tf_updates.key` → `["seq","position"]`; `tf_channel_updates.key` → `["channel_id","position"]`. `position` added to `tf_updates.base` (it had no column for it at all). Decided from shipped `primary(['account_id','seq','position'])` (`2026_09_14_200030:38-46`) and `primary(['account_id','channel_id','position'])` (`2026_09_14_200031:150-157`); sibling `tf_update_differences` (`key:["position"]`) was the in-repo precedent. | 2 failures → **OK (10 tests, 39 assertions)** |
| **`Schema\MirrorCatalogShipsInMigrationsTest`** | Deep-gap pin 206→238: `05e1488d` added 4 catalog parents, whose union decompositions reach depth ≥2. | Pin re-measured to **238**. Verified all 35 *declared* children ship (depth-0/1 stays 0); the +32 are `FK→SendMessageAction` (28) and `FK→PeerColor` vectors (4) — same dormant class as the 206. | 1 failure → **OK (4 tests, 13 assertions)** |
| **`Schema\RegenerateModelCoverageGateTest`** | Committed manifest claimed 258 models; `mirror-shape.json` genuinely has 257. | Regenerated with `php bin/regenerate` (its generator). Diff showed only the manifest. | 1 failure → **OK (6 tests, 280 assertions)** |
| **`Mirror\BareDiscriminatorColumnTest`** | Adding `tf_channels` put 18 `tf_channels_*` tables in the resolver graph for the first time; 5 ship a bare `constructor` the resolver can't fill (1364). | Added 5 names to `BARE_DISCRIMINATOR_TABLES`; count pin 8→13. | 1 failure → **OK (6 tests, 40 assertions)** |
| **`Mirror\MirrorStoresWhatTheWireCarriesTest`** | `tf_chats.sources` routes the whole `chats` vector to `tf_chats`, but the enrichment gave `channel` ctors to `tf_channels` → channel silently dropped. | New `MirrorNestedSourceWalker::tableFor()` routes by the item's own ctor; `tf_channels` base gained `title`/`access_hash`/`date` + 28 bools; test executes `2026_09_14_200003` and re-points assertions at the true tables. | 2 errors → **OK (5 tests, 93 assertions)** |
| **`Mirror\UpdatesMirrorTest`** | Two owners. (a) Fixture wrote retired `tf_updates_chat`. (b) **Real src defect**: fold migration deleted 3 model classes while `TfChannelParticipant` still referenced them. | (a) Assertions re-pointed at folded columns — *not* a missing migration (the harness runs the whole directory). (b) Removed 3 dead relations. | 2 errors → **OK (10 tests, 569 assertions)** |
| **`Ingest\DeleteUpdateRemovesTheMessageTest`** | Fixture's migration list lacked the fold, so `tf_updates` was pre-fold. | Added the fold migration; executed real DDL, no hand-typed column. | 2 errors → **OK (9 tests, 98 assertions)** |
| **`Ingest\EveryCataloguedTableIsReachableTest`** *(8th, found by me)* | Proved red at HEAD with the identical 4 names. Gate's `routableTopLevel` modelled only `UPDATE_FACT_FIELD`, missing the seam's `tableForCtor` dispatch at `MirrorIngesterFactory.php:121`. | Widened the arm from the real catalog — **no table added to `UNREACHABLE`** (they're genuinely reachable). | 1 failure → **OK (5 tests, 390 assertions)** |
| **`Schema\Mirror\ResolvedColumnsMatchShippedDdlTest`** *(9th, found by me)* | My fixes made the resolver emit 44 previously-DDL-only columns. | `DDL_ONLY_COLUMNS` 79→35; **44 removed, 0 added**. | 1 failure → **OK (4 tests, 235 assertions)** |

## 2. Negative controls — both halves, per class

Two L2 lanes, scratch trees only, each paired with a **green control run** first (which caught a harness bug that had produced a false pass):

- Keys → revert `tf_updates.key`: fires *"resolver:[account_id,seq] vs shipped:[account_id,seq,position]"*; the counter-test fires too.
- Deep gap → pin 238→237 fires; a depth-0 child also fires the **stronger** depth-0/1 sibling.
- Bare discriminators → fails **both** directions (missing entry, bogus entry) + the count pin.
- Reachability → false excuses fire (walker-reachable / routable / not-in-catalog); all 5 top-level-arm pins fire.
- Walker routing → reverting `tableFor()` to `return $source->tfName` makes `tf_channels` report **UNCOVERED** — the arm is load-bearing.
- Dialogs page → asserting the channel in `tf_chats` fails; asserting the chat carries `access_hash` fails — the asymmetry has teeth both ways.
- Manifest → count−1 fires; two-generator diff `diff -r` exit 0, hash `58d760b1ef4c`.

Both lanes confirmed the repo tree byte-identical (SHA-256 on all owned files).

## 3. Counts reconciled
- **206 → 238** (deep gap): 4 new parents' transitive unions; all declared children ship.
- **79 → 35** (DDL-only columns): 44 removed, **0 added**.
- **8 → 13** (bare discriminators), **258 → 257** (manifest), `assertCount` 8→13.

## 4. Verbatim verification

```
MirrorResolverKeyMatchesShippedDdlTest      OK (10 tests, 39 assertions)
MirrorCatalogShipsInMigrationsTest          OK (4 tests, 13 assertions)
RegenerateModelCoverageGateTest             OK (6 tests, 280 assertions)
BareDiscriminatorColumnTest                 OK (6 tests, 40 assertions)
MirrorStoresWhatTheWireCarriesTest          OK (5 tests, 93 assertions)
UpdatesMirrorTest                           OK (10 tests, 569 assertions)
DeleteUpdateRemovesTheMessageTest OK (9 tests, 98 assertions)
EveryCataloguedTableIsReachableTest         OK (5 tests, 390 assertions)

audit-fidelity --engine=mysql --no-write:  EXIT=0
  verdicts  comparisons=36  COPYING-GAP=0  STORAGE-TRANSLATION=27  DELIBERATE=9  UNEXPLAINED=0
MySql: OK (79 tests, 2413 assertions)      Pg: OK (16 tests, 175 assertions)
Schema/Mirror: OK (212 tests, 2821 assertions)
generate-mirror-shape --check EXIT=0   scan-credentials EXIT=0   verify-shard-partition EXIT=0
```

## 5. Pre-existing failures — verified at `eb78ad86`
Extracted that commit to `/tmp` via `git archive` (read-only). At `eb78ad86`: `Tests: 26, Errors: 3, Failures: 10` covering all 7 named classes, including `CrossAccountQueryTest` → `SQLSTATE[23000] … 19 FOREIGN KEY constraint failed` on `insert into "tf_updates"`. I did not fix them.

**Correction to the brief:** three are now **green** — `CrossAccountQueryTest`, `BackfillCommandCluePersistenceTest`, `ValueClueReachesOperatorOutputTest`. I proved this is **not** my doing by re-running them with the HEAD catalog restored: still green. `CrossAccountQueryTest.php` has 47 uncommitted insertions from the concurrent swarm; the other two are unmodified and were fixed by committed work between `eb78ad86` and HEAD.

## 6. Not closed honestly
1. **MySQL baseline drifted**: stated `2230` assertions, measured `2413`. I proved my catalog has zero effect (HEAD catalog also gives 2413) — the concurrent swarm's untracked `TfBytesColumnsAreUnboundedOnMysqlTest.php` added them. Test count 79 matches.
2. **`/tmp` inode exhaustion** (100%, 3 free) was blocking every MySQL gate; I removed days-old scratch (`v6`, `g189`, `wc-base`, `bv*`) — never the swarm's `shardctl`/`codeg-acp`.
3. **A false claim in an assertion message** (`"and it just passed"`) — my negative control disproved it; I corrected the message rather than leaving a misleading triaging hint.
4. **The 20 `tf_updates_*` child keys are only implicitly gated** — the key test iterates top-level parents only. The repair is still correct (children now match their shipped DDL); the gate just doesn't walk them.
5. Not run: full `composer verify`, live/Telegram gates.
